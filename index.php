<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/totp.php';

if (is_logged_in()) {
    header('Location: home.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email      = trim($_POST['email'] ?? '');
    $hash       = trim($_POST['password_hash'] ?? '');
    $resolution = trim($_POST['resolution']    ?? '');
    $osClient   = trim($_POST['os']            ?? '');

    if (!is_valid_email($email)) {
        $error = 'Please enter a valid e-mail address.';
    } elseif (!looks_like_sha512($hash)) {
        $error = 'Password missing or not correctly hashed.';
    } else {
        $stmt = $pdo->prepare('SELECT * FROM users WHERE email = ?');
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        if (!$user || !password_matches($hash, $user['password_hash'])) {
            $error = 'E-mail or password is incorrect.';
        } else {

            $os = $osClient !== '' ? $osClient : detect_os($_SERVER['HTTP_USER_AGENT'] ?? '');
            $pdo->prepare(
                'INSERT INTO login_history (user_id, screen_resolution, operating_system) VALUES (?, ?, ?)'
            )->execute([$user['user_id'], $resolution, $os]);

            $_SESSION['previous_last_online'] = $user['last_online'];
            $pdo->prepare('UPDATE users SET last_online = NOW(), last_activity = NOW() WHERE user_id = ?')
                ->execute([$user['user_id']]);

            if ($user['twofa_enabled']) {

                $_SESSION['pending_2fa_user_id'] = (int) $user['user_id'];
                header('Location: verify_2fa.php');
                exit;
            }

            $_SESSION['user_id']         = (int) $user['user_id'];
            $_SESSION['user_email']      = $user['email'];
            $_SESSION['user_first_name'] = $user['first_name'];
            $_SESSION['user_last_name']  = $user['last_name'];
            $_SESSION['user_salutation'] = $user['salutation'];
            if ($user['is_first_login']) {
                $_SESSION['must_change_password'] = true;
            }
            if (!$user['twofa_enabled']) {
                $_SESSION['must_setup_2fa'] = true;
            }
            header('Location: home.php');
            exit;
        }
    }
}

$page_title = 'Sign in';
include __DIR__ . '/includes/header.php';
?>
<div class="auth-shell">
    <div class="auth-card">
        <h1><i class="fa-solid fa-shoe-prints text-primary me-2"></i><?= SITE_NAME ?></h1>
        <p class="lead">Sign in</p>

        <?php if ($error): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form id="loginForm" method="post" novalidate>
            <input type="hidden" name="password_hash" id="password_hash">
            <input type="hidden" name="resolution"    id="resolution">
            <input type="hidden" name="os"            id="os">

            <div class="mb-3">
                <label for="email" class="form-label">E-mail address</label>
                <input type="email" class="form-control" id="email" name="email"
                       value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                       placeholder="your.name@example.com" required>
                <div class="invalid-feedback">
                    Please enter at least 5 characters including an @.
                </div>
            </div>

            <div class="mb-3">
                <label for="password" class="form-label">Password</label>
                <input type="password" class="form-control" id="password" required>
                <div class="form-text">
                    At least 9 characters, including 1 uppercase, 1 lowercase and 1 digit.
                </div>
            </div>

            <button type="submit" class="btn btn-primary w-100">
                <i class="fa-solid fa-right-to-bracket me-1"></i> Sign in
            </button>
        </form>

        <hr class="my-4">
        <div class="d-flex justify-content-between small">
            <a href="register.php"><i class="fa-solid fa-user-plus me-1"></i> Create account</a>
            <a href="forgot_password.php"><i class="fa-solid fa-key me-1"></i> Forgot password?</a>
        </div>
    </div>
</div>

<script>
document.getElementById('loginForm').addEventListener('submit', async function (e) {
    e.preventDefault();
    const email = document.getElementById('email').value.trim();
    const pw    = document.getElementById('password').value;

    if (!emailLooksValid(email)) {
        showError('Please enter a valid e-mail address (min. 5 chars + @).');
        return;
    }
    if (!passwordIsStrong(pw)) {
        showError('Password: min. 9 characters, with 1 uppercase, 1 lowercase and 1 digit.');
        return;
    }

    document.getElementById('password_hash').value = await sha512Hex(pw);
    document.getElementById('resolution').value    = window.screen.width + 'x' + window.screen.height;
    document.getElementById('os').value            = detectOS();

    document.getElementById('password').value = '';
    this.submit();
});
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
