<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

require_login();
touch_activity($pdo);

$view  = build_cart_view($pdo);
$items = $view['items'];
$subtotal = $view['subtotal'];

$page_title = 'Shopping cart';
include __DIR__ . '/includes/header.php';
include __DIR__ . '/includes/navbar.php';
?>
<div class="container my-4">
    <h2 class="mb-3"><i class="fa-solid fa-cart-shopping me-2 text-primary"></i>Shopping cart</h2>

    <?php if (empty($items)): ?>
        <div class="alert alert-info">
            <i class="fa-solid fa-info-circle me-1"></i>
            Your shopping cart is empty.
            <a href="articles.php" class="alert-link ms-2">Go to the shop</a>
        </div>
    <?php else: ?>
        <div class="card shadow-sm">
            <div class="table-responsive">
                <table class="table cart-table align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Image</th>
                            <th>Article</th>
                            <th class="text-end">Unit price</th>
                            <th style="width:170px;">Quantity</th>
                            <th class="text-end">Discount</th>
                            <th class="text-end">Total</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody id="cartBody">
                    <?php foreach ($items as $it): ?>
                        <tr data-id="<?= (int) $it['article_id'] ?>"
                            data-unit="<?= number_format($it['unit_price'], 2, '.', '') ?>">
                            <td>
                                <?php if (!empty($it['image_url'])): ?>
                                    <img src="<?= htmlspecialchars(BASE_URL . '/' . $it['image_url']) ?>"
                                         alt="<?= htmlspecialchars($it['name']) ?>">
                                <?php else: ?>
                                    <i class="fa-solid fa-shoe-prints fa-2x text-muted"></i>
                                <?php endif; ?>
                            </td>
                            <td><?= htmlspecialchars($it['name']) ?></td>
                            <td class="text-end">
                                <?= number_format($it['unit_price'], 2, '.', ',') ?>&nbsp;&euro;
                            </td>
                            <td>
                                <div class="input-group input-group-sm">
                                    <button class="btn btn-outline-secondary qty-step" data-dir="-1" type="button">
                                        <i class="fa-solid fa-minus"></i>
                                    </button>
                                    <input type="number" class="form-control qty-input cart-qty text-center"
                                           value="<?= (int) $it['quantity'] ?>" min="0">
                                    <button class="btn btn-outline-secondary qty-step" data-dir="1" type="button">
                                        <i class="fa-solid fa-plus"></i>
                                    </button>
                                </div>
                            </td>
                            <td class="text-end">
                                <span class="badge bg-success line-discount">
                                    <?= (int) $it['discount_percent'] ?>%
                                </span>
                            </td>
                            <td class="text-end">
                                <strong class="line-total">
                                    <?= number_format($it['line_total'], 2, '.', ',') ?>&nbsp;&euro;
                                </strong>
                            </td>
                            <td>

                                <button class="btn btn-sm btn-outline-danger btn-remove" type="button"
                                        title="Remove">
                                    <i class="fa-solid fa-xmark"></i>
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                        <tr>
                            <td colspan="5" class="text-end fw-bold">Subtotal:</td>
                            <td class="text-end fw-bold" id="cartSubtotal">
                                <?= number_format($subtotal, 2, '.', ',') ?>&nbsp;&euro;
                            </td>
                            <td></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        <div class="alert alert-success small mt-3">
            <i class="fa-solid fa-tag me-1"></i>
            <strong>Quantity discount:</strong> from 2 units of the same article you get a
            discount percentage equal to the quantity (2 units = 2&nbsp;%, 8 units = 8&nbsp;%,
            16 units = 16&nbsp;%, ...). A single unit gets no discount.
        </div>

        <div class="d-flex justify-content-between mt-3">
            <a href="articles.php" class="btn btn-outline-secondary">
                <i class="fa-solid fa-arrow-left me-1"></i> Continue shopping
            </a>
            <a href="checkout.php" class="btn btn-success">
                Go to checkout <i class="fa-solid fa-arrow-right ms-1"></i>
            </a>
        </div>
    <?php endif; ?>
</div>

<script>
function updateCartLine($row, newQty) {
    const articleId = parseInt($row.data('id'), 10);
    return $.post(SHOP.base + '/ajax/cart_update.php', {
        article_id: articleId,
        quantity:   newQty
    }, function (r) {
        if (!r.ok) {
            showError(r.error || 'Update failed.');
            return;
        }
        $('#cart-badge').text(r.count);
        if (!r.line) {

            $row.fadeOut(150, function () { $row.remove(); checkEmpty(); });
        } else {
            $row.find('.line-discount').text(r.line.discount_percent + '%');
            $row.find('.line-total').text(formatEUR(r.line.line_total));
            $row.find('.cart-qty').val(r.line.quantity);
        }
        $('#cartSubtotal').text(formatEUR(r.subtotal));
    }, 'json');
}

function formatEUR(v) {
    return Number(v).toFixed(2) + ' €';
}

function checkEmpty() {
    if ($('#cartBody tr').length === 0) {
        location.reload();
    }
}

$(document).on('click', '.qty-step', function () {
    const $row  = $(this).closest('tr');
    const $inp  = $row.find('.cart-qty');
    const dir   = parseInt($(this).data('dir'), 10);
    let v       = parseInt($inp.val(), 10) || 0;
    v += dir;
    if (v < 0) v = 0;
    $inp.val(v);
    updateCartLine($row, v);
});

$(document).on('change', '.cart-qty', function () {
    const $row = $(this).closest('tr');
    let v = parseInt($(this).val(), 10);
    if (isNaN(v) || v < 0) v = 0;
    $(this).val(v);
    updateCartLine($row, v);
});

$(document).on('click', '.btn-remove', function () {
    const $row = $(this).closest('tr');
    updateCartLine($row, 0);
});
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
