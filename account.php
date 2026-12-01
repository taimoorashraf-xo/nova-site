<?php
require __DIR__ . '/inc/bootstrap.php';
require __DIR__ . '/inc/db.php';
require __DIR__ . '/inc/functions.php';
$db = get_db();
require_customer_login();
$active = 'account';
$pageTitle = 'Your Account';

$customer = current_customer($db);
if (!$customer) {
    unset($_SESSION['customer_id']);
    redirect('login.php');
}

$profile = [
    'name' => (string) $customer['name'],
    'email' => (string) $customer['email'],
    'phone' => (string) ($customer['phone'] ?? ''),
    'address' => (string) ($customer['address'] ?? ''),
    'city' => (string) ($customer['city'] ?? ''),
];
$profileError = '';
$passwordError = '';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    csrf_verify();
    $form = (string) ($_POST['form'] ?? '');

    if ($form === 'profile') {
        $profile = [
            'name' => trim((string) ($_POST['name'] ?? '')),
            'email' => trim((string) ($_POST['email'] ?? '')),
            'phone' => trim((string) ($_POST['phone'] ?? '')),
            'address' => trim((string) ($_POST['address'] ?? '')),
            'city' => trim((string) ($_POST['city'] ?? '')),
        ];

        try {
            if ($profile['name'] === '') {
                throw new UserFacingException('Please enter your name.');
            }
            if (text_length($profile['name']) > 120) {
                throw new UserFacingException('Your name is too long (120 characters max).');
            }
            if (!filter_var($profile['email'], FILTER_VALIDATE_EMAIL) || text_length($profile['email']) > 190) {
                throw new UserFacingException('Please enter a valid email address.');
            }
            $contact = customer_contact($profile);

            $check = $db->prepare("SELECT id FROM customers WHERE lower(email) = lower(?) AND id != ?");
            $check->execute([$profile['email'], $customer['id']]);
            if ($check->fetch()) {
                throw new UserFacingException('Another account already uses that email address.');
            }

            $stmt = $db->prepare("UPDATE customers SET name = ?, email = ?, phone = ?, address = ?, city = ? WHERE id = ?");
            $stmt->execute([
                $profile['name'],
                $profile['email'],
                $contact['phone'] === '' ? null : $contact['phone'],
                $contact['address'] === '' ? null : $contact['address'],
                $contact['city'] === '' ? null : $contact['city'],
                $customer['id'],
            ]);
            set_flash('Your details have been updated.');
            redirect('account.php');
        } catch (UserFacingException $ex) {
            $profileError = $ex->getMessage();
        } catch (Throwable $ex) {
            error_log('[NOVA] Account update failed: ' . $ex->getMessage());
            $profileError = 'Could not save your details. Please try again.';
        }
    } elseif ($form === 'password') {
        $current = (string) ($_POST['current_password'] ?? '');
        $password = (string) ($_POST['password'] ?? '');
        $confirm = (string) ($_POST['password_confirm'] ?? '');

        if ($current === '' || $password === '') {
            $passwordError = 'Please fill in all password fields.';
        } elseif (!password_verify($current, $customer['password'])) {
            $passwordError = 'Your current password is incorrect.';
        } elseif (strlen($password) < 8) {
            $passwordError = 'Choose a new password of at least 8 characters.';
        } elseif (!hash_equals($password, $confirm)) {
            $passwordError = 'The new passwords do not match.';
        } else {
            try {
                $stmt = $db->prepare("UPDATE customers SET password = ? WHERE id = ?");
                $stmt->execute([password_hash($password, PASSWORD_DEFAULT), $customer['id']]);
                session_regenerate_id(true);
                unset($_SESSION['csrf_token']);
                set_flash('Your password has been updated.');
                redirect('account.php');
            } catch (Throwable $ex) {
                error_log('[NOVA] Password change failed: ' . $ex->getMessage());
                $passwordError = 'Could not update your password. Please try again.';
            }
        }
    }
}

$flash = take_flash();
require __DIR__ . '/partials/header.php';
?>

<section class="page-intro">
  <div class="container page-intro-grid">
    <div>
      <p class="eyebrow">Account / 06</p>
      <h1>Hello, <?= e($profile['name']) ?></h1>
      <p class="lede">Keep your contact details current &mdash; they are used to pre-fill checkout.</p>
      <div class="account-meta">
        <span><strong><?= e(format_datetime($customer['created_at'], 'M Y')) ?></strong> member since</span>
        <span><strong><?= e($profile['email']) ?></strong></span>
      </div>
    </div>
    <div class="page-intro-meta">
      <strong>06</strong>
      account settings
    </div>
  </div>
</section>

<section class="section section--flush">
  <div class="container">
    <?php if ($flash): ?>
      <p class="form-success" style="margin:0 0 20px"><?= e($flash['message']) ?></p>
    <?php endif; ?>

    <div class="account-grid">
      <div class="panel">
        <h2>Personal details</h2>
        <?php if ($profileError !== ''): ?><p class="form-error"><?= e($profileError) ?></p><?php endif; ?>
        <form method="post">
          <?= csrf_field() ?>
          <input type="hidden" name="form" value="profile">
          <div class="field-grid">
            <label class="field" for="account-name"><span>Full name</span>
              <input id="account-name" name="name" value="<?= e($profile['name']) ?>" required maxlength="120">
            </label>
            <label class="field" for="account-email"><span>Email</span>
              <input id="account-email" name="email" type="email" value="<?= e($profile['email']) ?>" required maxlength="190">
            </label>
            <label class="field" for="account-phone"><span>Phone</span>
              <input id="account-phone" name="phone" value="<?= e($profile['phone']) ?>" maxlength="40">
            </label>
            <label class="field" for="account-city"><span>City</span>
              <input id="account-city" name="city" value="<?= e($profile['city']) ?>" maxlength="120">
            </label>
            <label class="field full" for="account-address"><span>Address</span>
              <input id="account-address" name="address" value="<?= e($profile['address']) ?>" maxlength="255">
            </label>
          </div>
          <button class="btn btn-dark" type="submit">Save details</button>
        </form>
      </div>

      <div class="panel">
        <h2>Password</h2>
        <p class="form-note">Use at least 8 characters. Changing it signs out other sessions.</p>
        <?php if ($passwordError !== ''): ?><p class="form-error"><?= e($passwordError) ?></p><?php endif; ?>
        <form method="post">
          <?= csrf_field() ?>
          <input type="hidden" name="form" value="password">
          <label class="field" for="account-current"><span>Current password</span>
            <input id="account-current" name="current_password" type="password" required>
          </label>
          <label class="field" for="account-new"><span>New password</span>
            <input id="account-new" name="password" type="password" required minlength="8">
          </label>
          <label class="field" for="account-confirm"><span>Confirm new password</span>
            <input id="account-confirm" name="password_confirm" type="password" required minlength="8">
          </label>
          <button class="btn" type="submit">Update password</button>
        </form>
      </div>
    </div>
  </div>
</section>

<?php require __DIR__ . '/partials/footer.php'; ?>
