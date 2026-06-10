<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/totp.php';

if (is_logged_in()) {
    header('Location: home.php');
    exit;
}
if (empty($_SESSION['pending_2fa_user_id'])) {
    header('Location: index.php');
    exit;
}

$error = '';

$stmt = $pdo->prepare('SELECT * FROM users WHERE user_id = ?');
$stmt->execute([(int) $_SESSION['pending_2fa_user_id']]);
$user = $stmt->fetch();

if (!$user || !$user['twofa_enabled'] || !$user['twofa_secret']) {

    unset($_SESSION['pending_2fa_user_id']);
    header('Location: index.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $code = preg_replace('/\D/', '', $_POST['code'] ?? '');
    if (strlen($code) !== 6) {
        $error = 'Please enter the 6-digit code from your app.';
    } elseif (!totp_verify_code($user['twofa_secret'], $code)) {
        $error = 'Code is incorrect. Please try again.';
    } else {

        unset($_SESSION['pending_2fa_user_id']);
        $_SESSION['user_id']         = (int) $user['user_id'];
        $_SESSION['user_email']      = $user['email'];
        $_SESSION['user_first_name'] = $user['first_name'];
        $_SESSION['user_last_name']  = $user['last_name'];
        $_SESSION['user_salutation'] = $user['salutation'];
        if ($user['is_first_login']) {
            $_SESSION['must_change_password'] = true;
        }
        header('Location: home.php');
        exit;
    }
}

$page_title = 'Two-factor authentication';
include __DIR__ . '/includes/header.php';
?>
<div class="auth-shell">
    <div class="auth-card">
        <h1><i class="fa-solid fa-shield-halved text-primary me-2"></i>Verification code</h1>
        <p class="lead">Please enter the 6-digit code from your authenticator app.</p>

        <?php if ($error): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="post" novalidate>
            <div class="mb-3">
                <input type="text" name="code" class="form-control form-control-lg text-center"
                       style="letter-spacing:8px;font-size:1.8rem;"
                       maxlength="6" pattern="\d{6}" inputmode="numeric"
                       autocomplete="one-time-code" autofocus required placeholder="123456">
            </div>
            <button type="submit" class="btn btn-primary w-100 btn-lg">
                <i class="fa-solid fa-unlock-keyhole me-1"></i> Confirm
            </button>
        </form>

        <hr class="my-3">
        <p class="text-center mb-0">
            <a href="logout.php" class="small text-muted">
                <i class="fa-solid fa-arrow-left me-1"></i> Cancel
            </a>
        </p>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
