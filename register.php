<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/mailer.php';

if (is_logged_in()) {
    header('Location: home.php');
    exit;
}

$error = '';
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email      = trim($_POST['email']      ?? '');
    $salutation = trim($_POST['salutation'] ?? '');
    $firstName  = trim($_POST['first_name'] ?? '');
    $lastName   = trim($_POST['last_name']  ?? '');
    $street     = trim($_POST['street']     ?? '');
    $houseNo    = trim($_POST['house_number'] ?? '');
    $zip        = trim($_POST['postal_code'] ?? '');
    $city       = trim($_POST['city']       ?? '');
    $country    = trim($_POST['country']    ?? '');
    $phone      = trim($_POST['phone']      ?? '');

    if (!$email || !$salutation || !$firstName || !$lastName ||
        !$street || !$houseNo || !$zip || !$city || !$country) {
        $error = 'Please fill in all required fields.';
    } elseif (!is_valid_email($email)) {
        $error = 'Please enter a valid e-mail address.';
    } else {

        $check = $pdo->prepare('SELECT 1 FROM users WHERE email = ?');
        $check->execute([$email]);
        if ($check->fetch()) {
            $error = 'This e-mail address is already registered.';
        } else {

            $defaultPassword = generate_default_password(12);
            $hash = sha512_hex($defaultPassword);

            $stmt = $pdo->prepare(
                'INSERT INTO users
                  (email, password_hash, salutation, first_name, last_name,
                   street, house_number, postal_code, city, country, phone,
                   is_first_login)
                 VALUES (?,?,?,?,?,?,?,?,?,?,?,1)'
            );
            $stmt->execute([
                $email, $hash, $salutation, $firstName, $lastName,
                $street, $houseNo, $zip, $city, $country, $phone,
            ]);

            $html = '
                <h2>Welcome to ' . SITE_NAME . '!</h2>
                <p>Hello ' . htmlspecialchars($salutation . ' ' . $firstName . ' ' . $lastName) . ',</p>
                <p>Thank you for registering. Here are your login details:</p>
                <table style="border-collapse:collapse;margin:14px 0;">
                  <tr><td style="padding:6px 12px;background:#f1f3f5;"><b>E-mail</b></td>
                      <td style="padding:6px 12px;">' . htmlspecialchars($email) . '</td></tr>
                  <tr><td style="padding:6px 12px;background:#f1f3f5;"><b>Initial password</b></td>
                      <td style="padding:6px 12px;font-family:monospace;font-size:16px;">' . htmlspecialchars($defaultPassword) . '</td></tr>
                </table>
                <p><b>Important:</b> You must replace this password with your own on your first login.</p>
                <p style="margin-top:24px;">Best regards,<br>The ' . SITE_NAME . ' Team</p>
            ';
            send_email($email, 'Your ' . SITE_NAME . ' account details', $html);
            $success = true;
        }
    }
}

$page_title = 'Create account';
include __DIR__ . '/includes/header.php';
?>
<div class="auth-shell">
    <div class="auth-card" style="max-width:640px;">
        <h1><i class="fa-solid fa-user-plus text-primary me-2"></i>Create account</h1>
        <p class="lead">Open an account at <?= SITE_NAME ?></p>

        <?php if ($success): ?>
            <div class="alert alert-success">
                <h5><i class="fa-solid fa-circle-check me-2"></i>Registration successful!</h5>
                <p class="mb-2">We have sent your initial password by e-mail to
                   <strong><?= htmlspecialchars($_POST['email']) ?></strong>.</p>
                <p class="mb-0 small">
                    <i class="fa-solid fa-info-circle me-1"></i>
                    Note: In this local development setup the e-mail is written
                    as an HTML file into the <code>/mails</code> folder.
                </p>
            </div>
            <a href="index.php" class="btn btn-primary w-100">
                <i class="fa-solid fa-right-to-bracket me-1"></i> Go to sign in
            </a>
        <?php else: ?>

            <?php if ($error): ?>
                <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <form method="post" id="regForm" novalidate>
                <div class="mb-3">
                    <label class="form-label">E-mail address <span class="text-danger">*</span></label>
                    <input type="email" id="email" name="email" class="form-control"
                           value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
                    <div id="emailFeedback" class="form-text"></div>
                </div>

                <div class="row g-2">
                    <div class="col-md-3 mb-3">
                        <label class="form-label">Salutation <span class="text-danger">*</span></label>
                        <select name="salutation" class="form-select" required>
                            <option value="">--</option>
                            <option value="Mr"     <?= (($_POST['salutation'] ?? '')==='Mr')?'selected':'' ?>>Mr</option>
                            <option value="Mrs"    <?= (($_POST['salutation'] ?? '')==='Mrs')?'selected':'' ?>>Mrs</option>
                            <option value="Diverse"<?= (($_POST['salutation'] ?? '')==='Diverse')?'selected':'' ?>>Diverse</option>
                        </select>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label">First name <span class="text-danger">*</span></label>
                        <input name="first_name" class="form-control"
                               value="<?= htmlspecialchars($_POST['first_name'] ?? '') ?>" required>
                    </div>
                    <div class="col-md-5 mb-3">
                        <label class="form-label">Last name <span class="text-danger">*</span></label>
                        <input name="last_name" class="form-control"
                               value="<?= htmlspecialchars($_POST['last_name'] ?? '') ?>" required>
                    </div>
                </div>

                <div class="row g-2">
                    <div class="col-md-8 mb-3">
                        <label class="form-label">Street <span class="text-danger">*</span></label>
                        <input name="street" class="form-control"
                               value="<?= htmlspecialchars($_POST['street'] ?? '') ?>" required>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label">No. <span class="text-danger">*</span></label>
                        <input name="house_number" class="form-control"
                               value="<?= htmlspecialchars($_POST['house_number'] ?? '') ?>" required>
                    </div>
                </div>

                <div class="row g-2">
                    <div class="col-md-4 mb-3">
                        <label class="form-label">ZIP <span class="text-danger">*</span></label>
                        <input name="postal_code" class="form-control"
                               value="<?= htmlspecialchars($_POST['postal_code'] ?? '') ?>" required>
                    </div>
                    <div class="col-md-8 mb-3">
                        <label class="form-label">City <span class="text-danger">*</span></label>
                        <input name="city" class="form-control"
                               value="<?= htmlspecialchars($_POST['city'] ?? '') ?>" required>
                    </div>
                </div>

                <div class="row g-2">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Country <span class="text-danger">*</span></label>
                        <input name="country" class="form-control"
                               value="<?= htmlspecialchars($_POST['country'] ?? 'Germany') ?>" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Phone (optional)</label>
                        <input name="phone" class="form-control"
                               value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>">
                    </div>
                </div>

                <div class="alert alert-info small">
                    <i class="fa-solid fa-info-circle me-1"></i>
                    You do <b>not</b> choose your own password &mdash; we will e-mail you one.
                </div>

                <button type="submit" class="btn btn-primary w-100" id="submitBtn">
                    <i class="fa-solid fa-user-plus me-1"></i> Create account
                </button>
            </form>

            <hr class="my-3">
            <p class="text-center mb-0">
                <a href="index.php" class="small">
                    <i class="fa-solid fa-arrow-left me-1"></i> Back to sign in
                </a>
            </p>
        <?php endif; ?>
    </div>
</div>

<?php if (!$success): ?>
<script>

let emailCheckTimer = null;
$('#email').on('input blur', function () {
    clearTimeout(emailCheckTimer);
    const v = $(this).val().trim();
    const fb = $('#emailFeedback');
    if (!emailLooksValid(v)) {
        fb.removeClass('text-success text-danger').addClass('text-muted')
          .text('Please enter a complete e-mail address.');
        return;
    }
    emailCheckTimer = setTimeout(function () {
        $.getJSON(SHOP.base + '/ajax/check_email.php', { email: v }, function (r) {
            if (r.exists) {
                fb.removeClass('text-success text-muted').addClass('text-danger')
                  .html('<i class="fa-solid fa-circle-xmark me-1"></i>E-mail is already taken');
            } else {
                fb.removeClass('text-danger text-muted').addClass('text-success')
                  .html('<i class="fa-solid fa-circle-check me-1"></i>E-mail is available');
            }
        });
    }, 300);
});

document.getElementById('regForm').addEventListener('submit', function (e) {
    const email = document.getElementById('email').value.trim();
    if (!emailLooksValid(email)) {
        e.preventDefault();
        showError('Please enter a valid e-mail address.');
        return;
    }

});
</script>
<?php endif; ?>

<?php include __DIR__ . '/includes/footer.php'; ?>
