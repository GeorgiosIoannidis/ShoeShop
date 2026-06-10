<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/mailer.php';

require_login();
touch_activity($pdo);

$user_id = current_user_id();
$user    = get_current_user_row($pdo);
$ships   = shipping_methods();

$flash = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'reorder') {
    $sourceOrderId = (int) ($_POST['order_id'] ?? 0);

    $stmt = $pdo->prepare('SELECT * FROM orders WHERE order_id = ? AND user_id = ?');
    $stmt->execute([$sourceOrderId, $user_id]);
    $source = $stmt->fetch();

    if (!$source) {
        $flash = ['type' => 'danger', 'msg' => 'Order not found.'];
    } else {
        $stmt = $pdo->prepare('SELECT * FROM order_items WHERE order_id = ?');
        $stmt->execute([$source['order_id']]);
        $oldItems = $stmt->fetchAll();

        $newItems = [];
        $subtotal = 0.0;
        foreach ($oldItems as $oi) {
            $aStmt = $pdo->prepare('SELECT * FROM articles WHERE article_id = ?');
            $aStmt->execute([$oi['article_id']]);
            $article = $aStmt->fetch();

            $unit = $article ? (float) $article['price'] : (float) $oi['unit_price'];
            $name = $article ? $article['name']          : $oi['article_name'];

            $qty   = (int) $oi['quantity'];
            $disc  = quantity_discount_percent($qty);
            $line  = round($unit * $qty * (100 - $disc) / 100, 2);
            $subtotal += $line;

            $newItems[] = [
                'article_id'       => (int) $oi['article_id'],
                'name'             => $name,
                'unit_price'       => $unit,
                'quantity'         => $qty,
                'discount_percent' => $disc,
                'line_total'       => $line,
            ];
        }
        $subtotal = round($subtotal, 2);
        $shipCost = (float) $source['shipping_cost'];
        $total    = round($subtotal + $shipCost, 2);

        try {
            $pdo->beginTransaction();

            $newNumber = generate_order_number();
            $attempts = 0;
            while ($attempts < 5) {
                $check = $pdo->prepare('SELECT 1 FROM orders WHERE order_number = ?');
                $check->execute([$newNumber]);
                if (!$check->fetch()) break;
                $newNumber = generate_order_number();
                $attempts++;
            }

            $ins = $pdo->prepare(
                'INSERT INTO orders
                   (order_number, user_id, shipping_method, shipping_cost, subtotal, total)
                 VALUES (?, ?, ?, ?, ?, ?)'
            );
            $ins->execute([
                $newNumber,
                $user_id,
                $source['shipping_method'],
                $shipCost,
                $subtotal,
                $total,
            ]);
            $newOrderId = (int) $pdo->lastInsertId();

            $insItem = $pdo->prepare(
                'INSERT INTO order_items
                   (order_id, article_id, article_name, quantity, unit_price, discount_percent, line_total)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            );

            $decStock = $pdo->prepare(
                'UPDATE articles
                    SET stock = CASE WHEN stock - ? < 0 THEN 0 ELSE stock - ? END
                  WHERE article_id = ?'
            );
            foreach ($newItems as $it) {
                $insItem->execute([
                    $newOrderId,
                    $it['article_id'],
                    $it['name'],
                    $it['quantity'],
                    $it['unit_price'],
                    $it['discount_percent'],
                    $it['line_total'],
                ]);
                $decStock->execute([
                    $it['quantity'],
                    $it['quantity'],
                    $it['article_id'],
                ]);
            }
            $pdo->commit();

            send_reorder_invoice_email(
                $user,
                $newNumber,
                $newItems,
                $source['shipping_method'],
                $shipCost,
                $subtotal,
                $total
            );

            $flash = [
                'type' => 'success',
                'msg'  => 'Your order has been placed again. New order number: '
                        . $newNumber . '. An invoice has been sent by e-mail.'
            ];
        } catch (Throwable $e) {
            $pdo->rollBack();
            $flash = ['type' => 'danger', 'msg' => 'Reorder failed: ' . $e->getMessage()];
        }
    }
}

function send_reorder_invoice_email(array $user, string $orderNumber, array $items,
                                    string $shipLabel, float $shipCost,
                                    float $subtotal, float $total): void
{
    $rows = '';
    foreach ($items as $i => $it) {
        $bg = $i % 2 ? '#fafafa' : '#ffffff';
        $rows .=
            '<tr style="background:' . $bg . ';">'
          . '<td style="padding:8px;border:1px solid #ddd;">' . ($i + 1) . '</td>'
          . '<td style="padding:8px;border:1px solid #ddd;">' . htmlspecialchars($it['name']) . '</td>'
          . '<td style="padding:8px;border:1px solid #ddd;text-align:center;">' . (int) $it['quantity'] . '</td>'
          . '<td style="padding:8px;border:1px solid #ddd;text-align:right;">'
                . number_format($it['unit_price'], 2, '.', ',') . ' €</td>'
          . '<td style="padding:8px;border:1px solid #ddd;text-align:right;">'
                . (int) $it['discount_percent'] . '%</td>'
          . '<td style="padding:8px;border:1px solid #ddd;text-align:right;">'
                . number_format($it['line_total'], 2, '.', ',') . ' €</td>'
          . '</tr>';
    }

    $html =
'<div style="font-family:Arial,sans-serif;max-width:680px;margin:0 auto;color:#222;">'
. '<div style="background:#198754;color:#fff;padding:18px 22px;border-radius:6px 6px 0 0;">'
. '<h2 style="margin:0;">ShoeShop &mdash; Reorder</h2>'
. '<p style="margin:6px 0 0 0;font-size:14px;">New order number: <b>' . htmlspecialchars($orderNumber) . '</b></p>'
. '</div>'
. '<div style="border:1px solid #ddd;border-top:0;padding:22px;border-radius:0 0 6px 6px;">'
. '<p>Hello ' . htmlspecialchars($user['first_name'] . ' ' . $user['last_name']) . ',</p>'
. '<p>You have placed a previous order again with a single click. Here is the invoice:</p>'
. '<table style="width:100%;border-collapse:collapse;font-size:14px;">'
. '<thead><tr style="background:#e9ecef;">'
. '<th style="padding:8px;border:1px solid #ddd;">#</th>'
. '<th style="padding:8px;border:1px solid #ddd;text-align:left;">Article</th>'
. '<th style="padding:8px;border:1px solid #ddd;">Qty</th>'
. '<th style="padding:8px;border:1px solid #ddd;">Unit price</th>'
. '<th style="padding:8px;border:1px solid #ddd;">Discount</th>'
. '<th style="padding:8px;border:1px solid #ddd;">Total</th>'
. '</tr></thead><tbody>' . $rows . '</tbody>'
. '<tfoot>'
. '<tr><td colspan="5" style="padding:6px 8px;text-align:right;">Subtotal:</td>'
. '<td style="padding:6px 8px;text-align:right;">' . number_format($subtotal, 2, '.', ',') . ' €</td></tr>'
. '<tr><td colspan="5" style="padding:6px 8px;text-align:right;">Shipping (' . htmlspecialchars($shipLabel) . '):</td>'
. '<td style="padding:6px 8px;text-align:right;">' . number_format($shipCost, 2, '.', ',') . ' €</td></tr>'
. '<tr><td colspan="5" style="padding:10px 8px;text-align:right;font-weight:bold;font-size:16px;border-top:2px solid #333;">Grand total:</td>'
. '<td style="padding:10px 8px;text-align:right;font-weight:bold;font-size:16px;border-top:2px solid #333;color:#198754;">'
. number_format($total, 2, '.', ',') . ' €</td></tr>'
. '</tfoot></table>'
. '<p style="margin-top:18px;">Best regards,<br><b>Your ShoeShop team</b></p>'
. '</div></div>';

    send_email(
        $user['email'],
        'Your reorder – ' . $orderNumber,
        $html
    );
}

$stmt = $pdo->prepare(
    'SELECT * FROM orders WHERE user_id = ? ORDER BY order_date DESC, order_id DESC'
);
$stmt->execute([$user_id]);
$orders = $stmt->fetchAll();

$itemsByOrder = [];
if (!empty($orders)) {
    $ids = array_column($orders, 'order_id');
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $pdo->prepare("SELECT * FROM order_items WHERE order_id IN ($placeholders)");
    $stmt->execute($ids);
    foreach ($stmt->fetchAll() as $row) {
        $itemsByOrder[$row['order_id']][] = $row;
    }
}

$page_title = 'My orders';
include __DIR__ . '/includes/header.php';
include __DIR__ . '/includes/navbar.php';
?>
<div class="container my-4">
    <h2 class="mb-3">
        <i class="fa-solid fa-receipt me-2 text-primary"></i>My orders
    </h2>

    <?php if ($flash): ?>
        <div class="alert alert-<?= htmlspecialchars($flash['type']) ?>">
            <?= htmlspecialchars($flash['msg']) ?>
        </div>
    <?php endif; ?>

    <?php if (empty($orders)): ?>
        <div class="alert alert-info">
            <i class="fa-solid fa-info-circle me-1"></i>
            You have no orders yet.
            <a href="articles.php" class="alert-link ms-2">Start shopping</a>
        </div>
    <?php else: ?>
        <?php foreach ($orders as $o): ?>
            <div class="card shadow-sm mb-3">
                <div class="card-header bg-light d-flex flex-wrap justify-content-between align-items-center">
                    <div>
                        <strong>Order number:</strong>
                        <span class="text-primary"><?= htmlspecialchars($o['order_number']) ?></span>
                        <span class="text-muted ms-3">
                            <i class="fa-regular fa-calendar me-1"></i>
                            <?= htmlspecialchars(date('Y-m-d H:i', strtotime($o['order_date']))) ?>
                        </span>
                    </div>
                    <div>
                        <span class="badge bg-secondary me-2">
                            <?= htmlspecialchars($o['shipping_method']) ?>
                        </span>
                        <span class="fw-bold">
                            <?= number_format($o['total'], 2, '.', ',') ?>&nbsp;&euro;
                        </span>
                    </div>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table mb-0 align-middle small">
                            <thead class="table-light">
                                <tr>
                                    <th>Article</th>
                                    <th class="text-center">Qty</th>
                                    <th class="text-end">Unit price</th>
                                    <th class="text-end">Discount</th>
                                    <th class="text-end">Total</th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php foreach ($itemsByOrder[$o['order_id']] ?? [] as $it): ?>
                                <tr>
                                    <td><?= htmlspecialchars($it['article_name']) ?></td>
                                    <td class="text-center"><?= (int) $it['quantity'] ?></td>
                                    <td class="text-end">
                                        <?= number_format($it['unit_price'], 2, '.', ',') ?>&nbsp;&euro;
                                    </td>
                                    <td class="text-end">
                                        <?= (int) $it['discount_percent'] ?>%
                                    </td>
                                    <td class="text-end">
                                        <?= number_format($it['line_total'], 2, '.', ',') ?>&nbsp;&euro;
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="card-footer text-end bg-white">

                    <form method="post" class="d-inline reorder-form">
                        <input type="hidden" name="action"   value="reorder">
                        <input type="hidden" name="order_id" value="<?= (int) $o['order_id'] ?>">
                        <button type="submit" class="btn btn-success">
                            <i class="fa-solid fa-rotate-right me-1"></i>Reorder
                        </button>
                    </form>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<script>

$(document).on('submit', '.reorder-form', function () {
    $(this).find('button[type=submit]')
           .prop('disabled', true)
           .html('<i class="fa-solid fa-spinner fa-spin me-1"></i>Processing …');
});
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
