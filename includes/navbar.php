<?php
require_once __DIR__ . '/functions.php';
?>
<nav class="navbar navbar-expand-lg navbar-dark bg-dark sticky-top">
    <div class="container">
        <a class="navbar-brand" href="<?= BASE_URL ?>/home.php">
            <i class="fa-solid fa-shoe-prints me-2"></i><?= SITE_NAME ?>
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="mainNav">
            <ul class="navbar-nav me-auto">
                <li class="nav-item">
                    <a class="nav-link" href="<?= BASE_URL ?>/home.php">
                        <i class="fa-solid fa-house me-1"></i> Home
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="<?= BASE_URL ?>/articles.php">
                        <i class="fa-solid fa-store me-1"></i> Articles
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="<?= BASE_URL ?>/orders.php">
                        <i class="fa-solid fa-receipt me-1"></i> Orders
                    </a>
                </li>
            </ul>
            <ul class="navbar-nav">
                <li class="nav-item d-flex align-items-center me-3">
                    <span class="text-light small">
                        <i class="fa-solid fa-circle text-success me-1"></i>
                        <span id="online-users-count">…</span> online
                    </span>
                </li>
                <li class="nav-item me-3">
                    <a class="btn btn-primary position-relative" href="<?= BASE_URL ?>/cart.php">
                        <i class="fa-solid fa-cart-shopping me-1"></i> Cart
                        <span id="cart-badge"
                              class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">
                            <?= cart_count() ?>
                            <span class="visually-hidden">Items in cart</span>
                        </span>
                    </a>
                </li>
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown">
                        <i class="fa-solid fa-user-circle me-1"></i>
                        <?= htmlspecialchars($_SESSION['user_first_name'] ?? 'Account') ?>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li>
                            <a class="dropdown-item" href="<?= BASE_URL ?>/orders.php">
                                <i class="fa-solid fa-list me-2"></i>My orders
                            </a>
                        </li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <a class="dropdown-item text-danger" href="<?= BASE_URL ?>/logout.php">
                                <i class="fa-solid fa-right-from-bracket me-2"></i>Sign out
                            </a>
                        </li>
                    </ul>
                </li>
            </ul>
        </div>
    </div>
</nav>
