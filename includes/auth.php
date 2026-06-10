<?php
require_once __DIR__ . '/../config/config.php';

function is_logged_in(): bool {
    return isset($_SESSION['user_id']) && $_SESSION['user_id'] > 0;
}

function require_login(): void {
    if (!is_logged_in()) {
        header('Location: ' . BASE_URL . '/index.php');
        exit;
    }

    if (!empty($_SESSION['must_change_password'])) {
        $self = basename($_SERVER['SCRIPT_NAME']);
        if ($self !== 'change_password.php' && $self !== 'logout.php') {
            header('Location: ' . BASE_URL . '/change_password.php');
            exit;
        }
    }

    if (!empty($_SESSION['must_setup_2fa'])) {
        $self = basename($_SERVER['SCRIPT_NAME']);
        if ($self !== 'setup_2fa.php' && $self !== 'logout.php') {
            header('Location: ' . BASE_URL . '/setup_2fa.php');
            exit;
        }
    }
}

function current_user_id(): ?int {
    return $_SESSION['user_id'] ?? null;
}

function get_current_user_row(PDO $pdo): ?array {
    if (!is_logged_in()) return null;
    $stmt = $pdo->prepare('SELECT * FROM users WHERE user_id = ?');
    $stmt->execute([current_user_id()]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function touch_activity(PDO $pdo): void {
    if (is_logged_in()) {
        $stmt = $pdo->prepare('UPDATE users SET last_activity = NOW() WHERE user_id = ?');
        $stmt->execute([current_user_id()]);
    }
}
