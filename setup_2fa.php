<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/totp.php';

if (!is_logged_in()) {
    header('Location: index.php');
    exit;
}

$stmt = $pdo->prepare('SELECT email, twofa_secret, twofa_enabled FROM users WHERE user_id = ?');
$stmt->execute([current_user_id()]);
$user = $stmt->fetch();

if ($user && $user['twofa_enabled']) {
    unset($_SESSION['must_setup_2fa']);
    header('Location: home.php');
    exit;
}

if (!$user['twofa_secret']) {
    $tries = 0;
    do {
        $secret = totp_generate_secret(16);
        $check = $pdo->prepare('SELECT 1 FROM users WHERE twofa_secret = ?');
        $check->execute([$secret]);
        $clash = $check->fetch();
        $tries++;
    } while ($clash && $tries < 10);

    $upd = $pdo->prepare('UPDATE users SET twofa_secret = ? WHERE user_id = ?');
    $upd->execute([$secret, current_user_id()]);
    $user['twofa_secret'] = $secret;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $code = preg_replace('/\D/', '', $_POST['code'] ?? '');
    if (strlen($code) !== 6) {
        $error = 'Please enter the 6-digit code from your authenticator app.';
    } elseif (!totp_verify_code($user['twofa_secret'], $code)) {
        $error = 'Code is incorrect. Please check your app clock and try again.';
    } else {
        $u = $pdo->prepare('UPDATE users SET twofa_enabled = 1 WHERE user_id = ?');
        $u->execute([current_user_id()]);
        unset($_SESSION['must_setup_2fa']);
        header('Location: home.php');
        exit;
    }
}

$otpauth = totp_build_uri($user['twofa_secret'], $user['email'], SITE_NAME);
$qrUrl   = totp_qr_url($otpauth, 220);

$page_title = 'Set up two-factor authentication';
include __DIR__ . '/includes/header.php';
?>
<div class="auth-shell">
    <div class="auth-card" style="max-width:560px;">
        <h1><i class="fa-solid fa-shield-halved text-success me-2"></i>Set up 2FA</h1>
        <p class="lead">One-time step &mdash; the QR code will not be shown again afterwards.</p>

        <?php if ($error): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <ol class="small">
            <li>Open an authenticator app (e.g. <em>Google Authenticator</em>, <em>Microsoft Authenticator</em>, <em>Authy</em>).</li>
            <li>Scan the QR code <strong>or</strong> enter the key manually.</li>
            <li>Enter the 6-digit code below to confirm the setup.</li>
        </ol>

        <div class="qr-box my-3">
            <img src="<?= htmlspecialchars($qrUrl) ?>" alt="2FA QR Code" class="mb-2">
            <div>
                <small class="text-muted">Manual entry:</small><br>
                <span class="secret-key"><?= htmlspecialchars($user['twofa_secret']) ?></span>
            </div>
        </div>

        <div class="alert alert-warning small">
            <i class="fa-solid fa-triangle-exclamation me-1"></i>
            <strong>Important:</strong> This QR code is shown only now.
            Once setup is complete, it cannot be retrieved again.
        </div>

        <form method="post" novalidate>
            <div class="mb-3">
                <label class="form-label">Confirmation code</label>
                <input type="text" name="code" class="form-control text-center"
                       style="letter-spacing:6px;font-size:1.4rem;"
                       maxlength="6" pattern="\d{6}" inputmode="numeric"
                       autocomplete="off" autofocus required placeholder="123456">
            </div>
            <button type="submit" class="btn btn-success w-100">
                <i class="fa-solid fa-circle-check me-1"></i> Confirm &amp; activate
            </button>
        </form>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
