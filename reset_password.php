<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

if (is_logged_in()) { header('Location: home.php'); exit; }

$token = trim($_GET['token'] ?? $_POST['token'] ?? '');
$error = '';
$success = false;

if ($token === '') {
    $error = 'Invalid reset link.';
} else {
    $stmt = $pdo->prepare(
        'SELECT pr.*, u.email FROM password_resets pr
         JOIN users u ON u.user_id = pr.user_id
         WHERE pr.token = ? AND pr.used = 0 AND pr.expires_at >= NOW()'
    );
    $stmt->execute([$token]);
    $resetRow = $stmt->fetch();
    if (!$resetRow) {
        $error = 'The reset link is invalid or has expired.';
    } elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $newHash = trim($_POST['new_password_hash'] ?? '');
        if (!looks_like_sha512($newHash)) {
            $error = 'Please enter a valid password.';
        } else {
            $pdo->prepare('UPDATE users SET password_hash = ?, is_first_login = 0 WHERE user_id = ?')
                ->execute([$newHash, $resetRow['user_id']]);
            $pdo->prepare('UPDATE password_resets SET used = 1 WHERE reset_id = ?')
                ->execute([$resetRow['reset_id']]);
            $success = true;
        }
    }
}

$page_title = 'Reset password';
include __DIR__ . '/includes/header.php';
?>
<div class="auth-shell">
    <div class="auth-card">
        <h1><i class="fa-solid fa-key text-success me-2"></i>Reset password</h1>

        <?php if ($success): ?>
            <div class="alert alert-success">
                Password has been changed successfully.
            </div>
            <a href="index.php" class="btn btn-primary w-100">Go to sign in</a>
        <?php elseif ($error): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
            <a href="forgot_password.php" class="btn btn-primary w-100">Request again</a>
        <?php else: ?>
            <form id="resetForm" method="post" novalidate>
                <input type="hidden" name="token" value="<?= htmlspecialchars($token) ?>">
                <input type="hidden" name="new_password_hash" id="new_password_hash">

                <div class="mb-3">
                    <label class="form-label">New password</label>
                    <input type="password" id="new_pw" class="form-control" required>
                    <div class="form-text">
                        At least 9 characters, 1 uppercase, 1 lowercase and 1 digit.
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label">Repeat</label>
                    <input type="password" id="new_pw2" class="form-control" required>
                </div>

                <button type="submit" class="btn btn-primary w-100">
                    <i class="fa-solid fa-floppy-disk me-1"></i> Save password
                </button>
            </form>
            <script>
            document.getElementById('resetForm').addEventListener('submit', async function (e) {
                e.preventDefault();
                const pw  = document.getElementById('new_pw').value;
                const pw2 = document.getElementById('new_pw2').value;
                if (!passwordIsStrong(pw)) {
                    showError('Password: min. 9 characters, with 1 uppercase, 1 lowercase and 1 digit.');
                    return;
                }
                if (pw !== pw2) {
                    showError('The passwords do not match.');
                    return;
                }
                document.getElementById('new_password_hash').value = await sha512Hex(pw);
                document.getElementById('new_pw').value  = '';
                document.getElementById('new_pw2').value = '';
                this.submit();
            });
            </script>
        <?php endif; ?>
    </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
