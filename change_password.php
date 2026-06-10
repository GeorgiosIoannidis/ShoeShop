<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

if (!is_logged_in()) {
    header('Location: index.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $oldHash = trim($_POST['old_password_hash'] ?? '');
    $newHash = trim($_POST['new_password_hash'] ?? '');

    if (!looks_like_sha512($oldHash) || !looks_like_sha512($newHash)) {
        $error = 'Please enter both your old and new passwords.';
    } elseif ($oldHash === $newHash) {
        $error = 'The new password must be different from the old one.';
    } else {
        $stmt = $pdo->prepare('SELECT password_hash FROM users WHERE user_id = ?');
        $stmt->execute([current_user_id()]);
        $row = $stmt->fetch();
        if (!$row || !password_matches($oldHash, $row['password_hash'])) {
            $error = 'The old password is incorrect.';
        } else {

            $u = $pdo->prepare(
                'UPDATE users SET password_hash = ?, is_first_login = 0 WHERE user_id = ?'
            );
            $u->execute([$newHash, current_user_id()]);

            unset($_SESSION['must_change_password']);

            $stmt = $pdo->prepare('SELECT twofa_enabled FROM users WHERE user_id = ?');
            $stmt->execute([current_user_id()]);
            $tw = $stmt->fetch();
            if ($tw && !$tw['twofa_enabled']) {
                $_SESSION['must_setup_2fa'] = true;
                header('Location: setup_2fa.php');
            } else {
                header('Location: home.php');
            }
            exit;
        }
    }
}

$page_title = 'Change password';
include __DIR__ . '/includes/header.php';
?>
<div class="auth-shell">
    <div class="auth-card">
        <h1><i class="fa-solid fa-key text-warning me-2"></i>Change password</h1>
        <p class="lead">Please choose your own password.</p>

        <?php if ($error): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form id="changeForm" method="post" novalidate>
            <input type="hidden" name="old_password_hash" id="old_password_hash">
            <input type="hidden" name="new_password_hash" id="new_password_hash">

            <div class="mb-3">
                <label class="form-label">Current password (from the e-mail)</label>
                <input type="password" id="old_pw" class="form-control" required>
            </div>

            <div class="mb-3">
                <label class="form-label">New password</label>
                <input type="password" id="new_pw" class="form-control" required>
                <div class="form-text">
                    At least 9 characters, 1 uppercase, 1 lowercase and 1 digit.
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label">New password (repeat)</label>
                <input type="password" id="new_pw2" class="form-control" required>
            </div>

            <button type="submit" class="btn btn-primary w-100">
                <i class="fa-solid fa-floppy-disk me-1"></i> Save
            </button>
        </form>
    </div>
</div>

<script>
document.getElementById('changeForm').addEventListener('submit', async function (e) {
    e.preventDefault();
    const oldPw = document.getElementById('old_pw').value;
    const newPw = document.getElementById('new_pw').value;
    const new2  = document.getElementById('new_pw2').value;

    if (oldPw.length === 0) {
        showError('Please enter your current password.');
        return;
    }
    if (!passwordIsStrong(newPw)) {
        showError('New password: min. 9 characters, 1 uppercase, 1 lowercase and 1 digit.');
        return;
    }
    if (newPw !== new2) {
        showError('The passwords do not match.');
        return;
    }

    document.getElementById('old_password_hash').value = await sha512Hex(oldPw);
    document.getElementById('new_password_hash').value = await sha512Hex(newPw);

    document.getElementById('old_pw').value = '';
    document.getElementById('new_pw').value = '';
    document.getElementById('new_pw2').value = '';
    this.submit();
});
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
