<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/mailer.php';

if (is_logged_in()) { header('Location: home.php'); exit; }

$msg = '';
$msgClass = 'info';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    if (!is_valid_email($email)) {
        $msg = 'Please enter a valid e-mail address.';
        $msgClass = 'danger';
    } else {
        $stmt = $pdo->prepare('SELECT user_id FROM users WHERE email = ?');
        $stmt->execute([$email]);
        $u = $stmt->fetch();

        if ($u) {
            $token = bin2hex(random_bytes(32));
            $exp   = date('Y-m-d H:i:s', time() + 3600);
            $ins = $pdo->prepare('INSERT INTO password_resets (user_id, token, expires_at) VALUES (?,?,?)');
            $ins->execute([$u['user_id'], $token, $exp]);

            $resetUrl = BASE_URL . '/reset_password.php?token=' . urlencode($token);
            $html = '
                <h2>Reset your password</h2>
                <p>You have requested to reset your password at ' . SITE_NAME . '.</p>
                <p>Click the following link &mdash; it is valid for 1 hour:</p>
                <p><a href="' . htmlspecialchars($resetUrl) . '">' . htmlspecialchars($resetUrl) . '</a></p>
                <p>If you did not request this, you can safely ignore this e-mail.</p>
            ';
            send_email($email, 'Reset your password - ' . SITE_NAME, $html);
        }
        $msg = 'If the address is registered with us, an e-mail with further instructions has been sent.';
        $msgClass = 'success';
    }
}

$page_title = 'Forgot password';
include __DIR__ . '/includes/header.php';
?>
<div class="auth-shell">
    <div class="auth-card">
        <h1><i class="fa-solid fa-key text-warning me-2"></i>Forgot password?</h1>
        <p class="lead">We will send you a reset link by e-mail.</p>

        <?php if ($msg): ?>
            <div class="alert alert-<?= $msgClass ?>"><?= htmlspecialchars($msg) ?></div>
        <?php endif; ?>

        <form method="post" novalidate>
            <div class="mb-3">
                <label class="form-label">E-mail address</label>
                <input type="email" name="email" class="form-control" required>
            </div>
            <button type="submit" class="btn btn-primary w-100">
                <i class="fa-solid fa-paper-plane me-1"></i> Send reset link
            </button>
        </form>

        <hr class="my-3">
        <p class="text-center mb-0">
            <a href="index.php" class="small">
                <i class="fa-solid fa-arrow-left me-1"></i> Back to sign in
            </a>
        </p>
    </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
