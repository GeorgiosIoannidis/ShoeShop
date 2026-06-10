<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

require_login();
touch_activity($pdo);

$prev = $_SESSION['previous_last_online'] ?? null;
$prefix = salutation_prefix($_SESSION['user_salutation'] ?? '');
$displayName = trim($prefix . ' ' . ($_SESSION['user_last_name'] ?? ''));

$page_title = 'Home';
include __DIR__ . '/includes/header.php';
include __DIR__ . '/includes/navbar.php';
?>
<div class="container my-4">

    <div class="card shadow-sm mb-4">
        <div class="card-body">
            <h2 class="card-title mb-1">
                <i class="fa-solid fa-hand-wave text-warning me-2"></i>
                Welcome <?= htmlspecialchars($displayName) ?>!
            </h2>
            <p class="card-text text-muted mb-0">
                <?php if ($prev): ?>
                    You were last online on
                    <strong><?= english_weekday($prev) ?>
                    &mdash; <?= date('Y-m-d - H:i', strtotime($prev)) ?></strong>.
                <?php else: ?>
                    This is your first sign-in &mdash; welcome aboard!
                <?php endif; ?>
            </p>
        </div>
    </div>

    <div id="heroCarousel" class="carousel slide mb-4 shadow-sm" data-bs-ride="carousel">
        <div class="carousel-indicators">
            <button type="button" data-bs-target="#heroCarousel" data-bs-slide-to="0" class="active"></button>
            <button type="button" data-bs-target="#heroCarousel" data-bs-slide-to="1"></button>
            <button type="button" data-bs-target="#heroCarousel" data-bs-slide-to="2"></button>
        </div>
        <div class="carousel-inner rounded">
            <div class="carousel-item active">
                <div class="carousel-slide slide-1">
                    <div class="text-center">
                        <div><i class="fa-solid fa-shoe-prints fa-3x mb-3"></i></div>
                        New spring collection
                    </div>
                </div>
            </div>
            <div class="carousel-item">
                <div class="carousel-slide slide-2">
                    <div class="text-center">
                        <div><i class="fa-solid fa-tag fa-3x mb-3"></i></div>
                        Quantity discounts up to 50&nbsp;%
                    </div>
                </div>
            </div>
            <div class="carousel-item">
                <div class="carousel-slide slide-3">
                    <div class="text-center">
                        <div><i class="fa-solid fa-truck-fast fa-3x mb-3"></i></div>
                        Express shipping available
                    </div>
                </div>
            </div>
        </div>
        <button class="carousel-control-prev" type="button" data-bs-target="#heroCarousel" data-bs-slide="prev">
            <span class="carousel-control-prev-icon"></span>
        </button>
        <button class="carousel-control-next" type="button" data-bs-target="#heroCarousel" data-bs-slide="next">
            <span class="carousel-control-next-icon"></span>
        </button>
    </div>

    <div class="row g-3">
        <div class="col-md-4">
            <a href="articles.php" class="card text-decoration-none h-100">
                <div class="card-body text-center">
                    <i class="fa-solid fa-store fa-2x text-primary mb-2"></i>
                    <h5 class="card-title">Browse the shop</h5>
                    <p class="card-text text-muted small">All shoes at a glance</p>
                </div>
            </a>
        </div>
        <div class="col-md-4">
            <a href="cart.php" class="card text-decoration-none h-100">
                <div class="card-body text-center">
                    <i class="fa-solid fa-cart-shopping fa-2x text-primary mb-2"></i>
                    <h5 class="card-title">Shopping cart</h5>
                    <p class="card-text text-muted small">With quantity discounts</p>
                </div>
            </a>
        </div>
        <div class="col-md-4">
            <a href="orders.php" class="card text-decoration-none h-100">
                <div class="card-body text-center">
                    <i class="fa-solid fa-receipt fa-2x text-primary mb-2"></i>
                    <h5 class="card-title">My orders</h5>
                    <p class="card-text text-muted small">Order history &amp; 1-click reorder</p>
                </div>
            </a>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
