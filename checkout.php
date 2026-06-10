<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/mailer.php';

require_login();
touch_activity($pdo);

$user_id = current_user_id();
$user    = get_current_user_row($pdo);

$view     = build_cart_view($pdo);
$items    = $view['items'];
$subtotal = $view['subtotal'];
$ships    = shipping_methods();

if (empty($items)) {
    header('Location: ' . BASE_URL . '/cart.php');
    exit;
}

$errors = [];

$COUPONS = [
    'WELCOME5' => 5,
    'SHOE10'   => 10,
    'SUMMER15' => 15,
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $shippingKey = $_POST['shipping_method'] ?? '';
    $accept      = isset($_POST['accept_dsgvo']);
    $couponInput = strtoupper(trim($_POST['coupon'] ?? ''));

    if (!isset($ships[$shippingKey])) {
        $errors[] = 'Please choose a shipping method.';
    }
    if (!$accept) {
        $errors[] = 'Please confirm the privacy policy to place your order.';
    }

    $couponDiscountPercent = 0;
    if ($couponInput !== '') {
        if (isset($COUPONS[$couponInput])) {
            $couponDiscountPercent = $COUPONS[$couponInput];
        } else {
            $errors[] = 'Invalid coupon code: ' . htmlspecialchars($couponInput);
        }
    }

    if (empty($errors)) {
        $shippingCost = (float) $ships[$shippingKey]['cost'];

        $afterCoupon = round($subtotal * (100 - $couponDiscountPercent) / 100, 2);
        $total = round($afterCoupon + $shippingCost, 2);

        $orderNumber = generate_order_number();

        try {
            $pdo->beginTransaction();

            $attempts = 0;
            while ($attempts < 5) {
                $check = $pdo->prepare('SELECT 1 FROM orders WHERE order_number = ?');
                $check->execute([$orderNumber]);
                if (!$check->fetch()) break;
                $orderNumber = generate_order_number();
                $attempts++;
            }

            $stmt = $pdo->prepare(
                'INSERT INTO orders
                   (order_number, user_id, shipping_method, shipping_cost, subtotal, total)
                 VALUES (?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                $orderNumber,
                $user_id,
                $ships[$shippingKey]['label'],
                $shippingCost,
                $afterCoupon,
                $total,
            ]);
            $orderId = (int) $pdo->lastInsertId();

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
            foreach ($items as $it) {
                $insItem->execute([
                    $orderId,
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
        } catch (Throwable $e) {
            $pdo->rollBack();
            $errors[] = 'Error creating the order: ' . $e->getMessage();
        }

        if (empty($errors)) {

            send_invoice_email(
                $user,
                $orderNumber,
                $items,
                $ships[$shippingKey]['label'],
                $shippingCost,
                $subtotal,
                $couponInput,
                $couponDiscountPercent,
                $afterCoupon,
                $total
            );

            cart_clear();
            header('Location: ' . BASE_URL . '/thank_you.php?order=' . urlencode($orderNumber));
            exit;
        }
    }
}

function send_invoice_email(array $user, string $orderNumber, array $items,
                            string $shipLabel, float $shipCost,
                            float $subtotal, string $couponCode, int $couponPct,
                            float $afterCoupon, float $total): void
{
    $rows = '';
    foreach ($items as $i => $it) {
        $bg = $i % 2 ? '#fafafa' : '#ffffff';
        $rows .=
            '<tr style="background:' . $bg . ';">'
          . '  <td style="padding:8px;border:1px solid #ddd;">' . ($i + 1) . '</td>'
          . '  <td style="padding:8px;border:1px solid #ddd;">'
                . htmlspecialchars($it['name']) . '</td>'
          . '  <td style="padding:8px;border:1px solid #ddd;text-align:center;">'
                . (int) $it['quantity'] . '</td>'
          . '  <td style="padding:8px;border:1px solid #ddd;text-align:right;">'
                . number_format($it['unit_price'], 2, '.', ',') . ' €</td>'
          . '  <td style="padding:8px;border:1px solid #ddd;text-align:right;">'
                . (int) $it['discount_percent'] . '%</td>'
          . '  <td style="padding:8px;border:1px solid #ddd;text-align:right;">'
                . number_format($it['line_total'], 2, '.', ',') . ' €</td>'
          . '</tr>';
    }

    $couponBlock = '';
    if ($couponCode !== '' && $couponPct > 0) {
        $couponBlock =
            '<tr><td colspan="5" style="padding:6px 8px;text-align:right;">Coupon '
          . '<b>' . htmlspecialchars($couponCode) . '</b> (-' . $couponPct . '%):</td>'
          . '<td style="padding:6px 8px;text-align:right;color:#28a745;">'
          . '-' . number_format($subtotal - $afterCoupon, 2, '.', ',') . ' €</td></tr>';
    }

    $html =
'<div style="font-family:Arial,sans-serif;max-width:680px;margin:0 auto;color:#222;">'
. '<div style="background:#0d6efd;color:#fff;padding:18px 22px;border-radius:6px 6px 0 0;">'
. '<h2 style="margin:0;">ShoeShop &mdash; Your invoice</h2>'
. '<p style="margin:6px 0 0 0;font-size:14px;">Order number: <b>' . htmlspecialchars($orderNumber) . '</b></p>'
. '</div>'
. '<div style="border:1px solid #ddd;border-top:0;padding:22px;border-radius:0 0 6px 6px;">'
. '<p>Hello ' . htmlspecialchars($user['first_name'] . ' ' . $user['last_name']) . ',</p>'
. '<p>Thank you for your order. Here is your invoice:</p>'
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
. $couponBlock
. '<tr><td colspan="5" style="padding:6px 8px;text-align:right;">Shipping (' . htmlspecialchars($shipLabel) . '):</td>'
. '<td style="padding:6px 8px;text-align:right;">' . number_format($shipCost, 2, '.', ',') . ' €</td></tr>'
. '<tr><td colspan="5" style="padding:10px 8px;text-align:right;font-weight:bold;font-size:16px;border-top:2px solid #333;">Grand total:</td>'
. '<td style="padding:10px 8px;text-align:right;font-weight:bold;font-size:16px;border-top:2px solid #333;color:#0d6efd;">'
. number_format($total, 2, '.', ',') . ' €</td></tr>'
. '</tfoot></table>'
. '<p style="margin-top:18px;font-size:13px;color:#555;">'
. 'This invoice was generated automatically. Please keep it for your records.'
. '</p>'
. '<p style="margin-top:18px;">Best regards,<br><b>Your ShoeShop team</b></p>'
. '</div></div>';

    send_email($user['email'], 'Your invoice – Order ' . $orderNumber, $html);
}

$page_title = 'Checkout';
include __DIR__ . '/includes/header.php';
include __DIR__ . '/includes/navbar.php';
?>
<div class="container my-4">
    <h2 class="mb-4">
        <i class="fa-solid fa-credit-card me-2 text-primary"></i>Checkout
    </h2>

    <?php if ($errors): ?>
        <div class="alert alert-danger">
            <?php foreach ($errors as $e): ?>
                <div><?= htmlspecialchars($e) ?></div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <form method="post" novalidate>
        <div class="row g-4">

            <div class="col-lg-7">
                <div class="card shadow-sm mb-3">
                    <div class="card-header bg-light">
                        <i class="fa-solid fa-list-check me-2"></i>Your order
                    </div>
                    <div class="table-responsive">
                        <table class="table mb-0 align-middle">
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
                            <?php foreach ($items as $it): ?>
                                <tr>
                                    <td><?= htmlspecialchars($it['name']) ?></td>
                                    <td class="text-center"><?= (int) $it['quantity'] ?></td>
                                    <td class="text-end">
                                        <?= number_format($it['unit_price'], 2, '.', ',') ?>&nbsp;&euro;
                                    </td>
                                    <td class="text-end">
                                        <span class="badge bg-success">
                                            <?= (int) $it['discount_percent'] ?>%
                                        </span>
                                    </td>
                                    <td class="text-end">
                                        <?= number_format($it['line_total'], 2, '.', ',') ?>&nbsp;&euro;
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                            <tfoot class="table-light">
                                <tr>
                                    <td colspan="4" class="text-end">Subtotal:</td>
                                    <td class="text-end fw-bold" id="sumSubtotal"
                                        data-value="<?= $subtotal ?>">
                                        <?= number_format($subtotal, 2, '.', ',') ?>&nbsp;&euro;
                                    </td>
                                </tr>
                                <tr>
                                    <td colspan="4" class="text-end">Shipping:</td>
                                    <td class="text-end" id="sumShipping" data-value="0">0.00&nbsp;&euro;</td>
                                </tr>
                                <tr id="rowCoupon" class="d-none">
                                    <td colspan="4" class="text-end">Coupon:</td>
                                    <td class="text-end text-success" id="sumCoupon">0.00&nbsp;&euro;</td>
                                </tr>
                                <tr>
                                    <td colspan="4" class="text-end fw-bold fs-5">Grand total:</td>
                                    <td class="text-end fw-bold fs-5 text-primary" id="sumTotal">
                                        <?= number_format($subtotal, 2, '.', ',') ?>&nbsp;&euro;
                                    </td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>

                <div class="card shadow-sm">
                    <div class="card-header bg-light">
                        <i class="fa-solid fa-tag me-2"></i>Coupon code (optional)
                    </div>
                    <div class="card-body">
                        <input type="text" name="coupon" class="form-control"
                               value="<?= htmlspecialchars($_POST['coupon'] ?? '') ?>"
                               placeholder="e.g. WELCOME5">
                        <small class="text-muted">
                            Try e.g. <code>WELCOME5</code>, <code>SHOE10</code> or <code>SUMMER15</code>.
                        </small>
                    </div>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="card shadow-sm mb-3">
                    <div class="card-header bg-light">
                        <i class="fa-solid fa-truck me-2"></i>Shipping method
                    </div>
                    <div class="card-body">
                        <?php foreach ($ships as $key => $m): ?>
                            <div class="form-check d-flex justify-content-between align-items-center border rounded p-2 mb-2">
                                <div>
                                    <input class="form-check-input ship-radio" type="radio"
                                           name="shipping_method" id="ship_<?= $key ?>"
                                           value="<?= $key ?>"
                                           data-cost="<?= $m['cost'] ?>"
                                           <?= $key === 'dhl' ? 'checked' : '' ?>>
                                    <label class="form-check-label ms-2" for="ship_<?= $key ?>">
                                        <strong><?= htmlspecialchars($m['label']) ?></strong>
                                    </label>
                                </div>
                                <span class="badge bg-secondary">
                                    <?= number_format($m['cost'], 2, '.', ',') ?>&nbsp;&euro;
                                </span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="card shadow-sm mb-3">
                    <div class="card-header bg-light">
                        <i class="fa-solid fa-address-card me-2"></i>Shipping address
                    </div>
                    <div class="card-body small">
                        <?= htmlspecialchars($user['first_name'] . ' ' . $user['last_name']) ?><br>
                        <?= htmlspecialchars($user['street'] . ' ' . $user['house_number']) ?><br>
                        <?= htmlspecialchars($user['postal_code'] . ' ' . $user['city']) ?><br>
                        <?= htmlspecialchars($user['country']) ?>
                    </div>
                </div>

                <div class="card shadow-sm mb-3">
                    <div class="card-body">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox"
                                   id="accept_dsgvo" name="accept_dsgvo" required>
                            <label class="form-check-label" for="accept_dsgvo">
                                I have read the <a href="#" onclick="return false;">privacy policy</a>
                                and accept it. <span class="text-danger">*</span>
                            </label>
                        </div>
                    </div>
                </div>

                <button type="submit" class="btn btn-success btn-lg w-100">
                    <i class="fa-solid fa-credit-card me-2"></i>Place order (pay now)
                </button>
                <a href="cart.php" class="btn btn-outline-secondary w-100 mt-2">
                    <i class="fa-solid fa-arrow-left me-1"></i>Back to cart
                </a>
            </div>
        </div>
    </form>
</div>

<script>

(function () {
    const subtotal = parseFloat($('#sumSubtotal').data('value'));
    const COUPONS = { WELCOME5: 5, SHOE10: 10, SUMMER15: 15 };

    function eur(v) { return Number(v).toFixed(2) + ' €'; }

    function recalc() {
        const shipCost = parseFloat($('input[name=shipping_method]:checked').data('cost')) || 0;
        const code = $('input[name=coupon]').val().trim().toUpperCase();
        const pct  = COUPONS[code] || 0;
        const couponSaving = +(subtotal * pct / 100).toFixed(2);
        const afterCoupon  = +(subtotal - couponSaving).toFixed(2);
        const total = +(afterCoupon + shipCost).toFixed(2);

        $('#sumShipping').text(eur(shipCost));
        if (pct > 0) {
            $('#rowCoupon').removeClass('d-none');
            $('#sumCoupon').text('-' + eur(couponSaving));
        } else {
            $('#rowCoupon').addClass('d-none');
        }
        $('#sumTotal').text(eur(total));
    }

    $(document).on('change', '.ship-radio', recalc);
    $(document).on('input',  'input[name=coupon]', recalc);
    recalc();
})();
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
