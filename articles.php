<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

if (is_logged_in()) {
    touch_activity($pdo);
}

$search = trim($_GET['q'] ?? '');
if ($search !== '') {
    $stmt = $pdo->prepare('SELECT * FROM articles WHERE name LIKE ? ORDER BY article_id');
    $stmt->execute(['%' . $search . '%']);
} else {
    $stmt = $pdo->query('SELECT * FROM articles ORDER BY article_id');
}
$articles = $stmt->fetchAll();

$page_title = 'Articles';
include __DIR__ . '/includes/header.php';
if (is_logged_in()) include __DIR__ . '/includes/navbar.php';
?>

<?php if (!is_logged_in()): ?>
<nav class="navbar navbar-dark bg-dark sticky-top">
    <div class="container">
        <a class="navbar-brand" href="articles.php">
            <i class="fa-solid fa-shoe-prints me-2"></i><?= SITE_NAME ?>
        </a>
        <div>
            <a href="index.php" class="btn btn-outline-light btn-sm me-2">
                <i class="fa-solid fa-right-to-bracket me-1"></i> Sign in
            </a>
            <a href="register.php" class="btn btn-light btn-sm">
                <i class="fa-solid fa-user-plus me-1"></i> Register
            </a>
        </div>
    </div>
</nav>
<?php endif; ?>

<div class="container my-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="mb-0"><i class="fa-solid fa-store me-2 text-primary"></i>Our shoes</h2>

        <form class="d-flex" method="get">
            <input type="search" class="form-control me-2" name="q"
                   value="<?= htmlspecialchars($search) ?>" placeholder="Search...">
            <button class="btn btn-outline-primary" type="submit">
                <i class="fa-solid fa-magnifying-glass"></i>
            </button>
            <?php if ($search): ?>
                <a href="articles.php" class="btn btn-outline-secondary ms-2">
                    <i class="fa-solid fa-xmark"></i>
                </a>
            <?php endif; ?>
        </form>
    </div>

    <?php if (!is_logged_in()): ?>
        <div class="alert alert-info">
            <i class="fa-solid fa-info-circle me-1"></i>
            You can browse the articles without signing in.
            To buy, please <a href="index.php" class="alert-link">sign in</a>.
        </div>
    <?php endif; ?>

    <?php if (empty($articles)): ?>
        <div class="alert alert-warning text-center">
            No articles found.
        </div>
    <?php else: ?>
        <div class="row g-3">
        <?php foreach ($articles as $a): ?>
            <div class="col-sm-6 col-lg-4">
                <div class="card article-card h-100">
                    <div class="article-image">
                        <?php if (!empty($a['image_url'])): ?>
                            <img src="<?= htmlspecialchars(BASE_URL . '/' . $a['image_url']) ?>"
                                 alt="<?= htmlspecialchars($a['name']) ?>">
                        <?php else: ?>
                            <i class="fa-solid fa-shoe-prints fa-3x text-muted"></i>
                        <?php endif; ?>
                    </div>
                    <div class="card-body d-flex flex-column">
                        <h5 class="card-title"><?= htmlspecialchars($a['name']) ?></h5>
                        <p class="card-text text-muted small flex-grow-1">
                            <?= htmlspecialchars($a['description']) ?>
                        </p>
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <span class="price-tag">
                                <?= number_format((float) $a['price'], 2, '.', ',') ?>&nbsp;&euro;
                            </span>
                            <small class="text-muted">Stock: <?= (int) $a['stock'] ?></small>
                        </div>

                        <?php if (is_logged_in()): ?>
                            <div class="input-group input-group-sm mb-2">
                                <button class="btn btn-outline-secondary qty-minus" type="button">
                                    <i class="fa-solid fa-minus"></i>
                                </button>
                                <input type="number" class="form-control qty-input" value="1"
                                       min="1" max="<?= (int) $a['stock'] ?>"
                                       data-stock="<?= (int) $a['stock'] ?>">
                                <button class="btn btn-outline-secondary qty-plus" type="button">
                                    <i class="fa-solid fa-plus"></i>
                                </button>
                            </div>
                            <button class="btn btn-primary btn-add-cart w-100"
                                    data-id="<?= (int) $a['article_id'] ?>"
                                    data-name="<?= htmlspecialchars($a['name'], ENT_QUOTES) ?>">
                                <i class="fa-solid fa-cart-plus me-1"></i>
                                Add to cart
                            </button>
                        <?php else: ?>
                            <a href="index.php" class="btn btn-outline-primary w-100">
                                <i class="fa-solid fa-lock me-1"></i>
                                Sign in to buy
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php if (is_logged_in()): ?>
<script>

$(document).on('click', '.qty-plus', function () {
    const input = $(this).closest('.input-group').find('.qty-input');
    const max = parseInt(input.attr('max') || '999', 10);
    let v = parseInt(input.val(), 10) || 1;
    if (v < max) input.val(v + 1);
});
$(document).on('click', '.qty-minus', function () {
    const input = $(this).closest('.input-group').find('.qty-input');
    let v = parseInt(input.val(), 10) || 1;
    if (v > 1) input.val(v - 1);
});

$(document).on('click', '.btn-add-cart', function () {
    const $btn  = $(this);
    const $card = $btn.closest('.card');
    const $qty  = $card.find('.qty-input');
    let qty     = parseInt($qty.val(), 10) || 1;
    const max   = parseInt($qty.attr('max') || '999', 10);
    if (qty < 1) qty = 1;
    if (qty > max) qty = max;

    $btn.prop('disabled', true);
    $.post(SHOP.base + '/ajax/cart_add.php', {
        article_id: $btn.data('id'),
        quantity:   qty
    }, function (r) {
        $btn.prop('disabled', false);
        if (!r.ok) {
            showError(r.error || 'Adding to cart failed.');
            return;
        }
        $('#cart-badge').text(r.count);
        Swal.fire({
            toast: true, position: 'top-end', icon: 'success',
            title: qty + 'x ' + $btn.data('name') + ' added',
            showConfirmButton: false, timer: 1500
        });
    }, 'json').fail(function () {
        $btn.prop('disabled', false);
        showError('Server error.');
    });
});
</script>
<?php endif; ?>

<?php include __DIR__ . '/includes/footer.php'; ?>
