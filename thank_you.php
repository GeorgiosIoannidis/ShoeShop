<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

require_login();
touch_activity($pdo);

$user_id      = current_user_id();
$orderNumber  = trim($_GET['order'] ?? '');

$order = null;
$items = [];
if ($orderNumber !== '') {
    $stmt = $pdo->prepare('SELECT * FROM orders WHERE order_number = ? AND user_id = ?');
    $stmt->execute([$orderNumber, $user_id]);
    $order = $stmt->fetch();

    if ($order) {
        $stmt = $pdo->prepare('SELECT * FROM order_items WHERE order_id = ?');
        $stmt->execute([$order['order_id']]);
        $items = $stmt->fetchAll();
    }
}

$page_title = 'Thank you';
include __DIR__ . '/includes/header.php';
include __DIR__ . '/includes/navbar.php';
?>
<div class="container my-5">
    <?php if (!$order): ?>
        <div class="alert alert-warning text-center">
            This order was not found.
            <a href="home.php" class="alert-link ms-2">Go to home</a>
        </div>
    <?php else: ?>
        <div class="text-center mb-4">
            <div class="display-1 text-success">
                <i class="fa-solid fa-circle-check"></i>
            </div>
            <h1 class="mt-2">Thank you for your order!</h1>
            <p class="lead">
                Your order number:
                <strong class="text-primary"><?= htmlspecialchars($order['order_number']) ?></strong>
            </p>
            <p class="text-muted">
                An invoice has been sent to you by e-mail
                <small>(in demo mode it is saved as an HTML file in the <code>mails/</code> folder)</small>.
            </p>
        </div>

        <div class="card shadow-sm order-receipt mx-auto" style="max-width: 760px;">
            <div class="card-header bg-light">
                <i class="fa-solid fa-receipt me-2"></i>Order summary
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
                            <td><?= htmlspecialchars($it['article_name']) ?></td>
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
                            <td class="text-end">
                                <?= number_format($order['subtotal'], 2, '.', ',') ?>&nbsp;&euro;
                            </td>
                        </tr>
                        <tr>
                            <td colspan="4" class="text-end">
                                Shipping (<?= htmlspecialchars($order['shipping_method']) ?>):
                            </td>
                            <td class="text-end">
                                <?= number_format($order['shipping_cost'], 2, '.', ',') ?>&nbsp;&euro;
                            </td>
                        </tr>
                        <tr>
                            <td colspan="4" class="text-end fw-bold fs-5">Grand total:</td>
                            <td class="text-end fw-bold fs-5 text-primary">
                                <?= number_format($order['total'], 2, '.', ',') ?>&nbsp;&euro;
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        <div class="text-center mt-4">
            <a href="orders.php" class="btn btn-outline-primary me-2">
                <i class="fa-solid fa-list me-1"></i>My orders
            </a>
            <a href="articles.php" class="btn btn-primary">
                <i class="fa-solid fa-store me-1"></i>Continue shopping
            </a>
        </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
