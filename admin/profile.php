<?php
require __DIR__ . '/../inc/bootstrap.php';
require __DIR__ . '/../inc/db.php';
require __DIR__ . '/../inc/functions.php';
$db = get_db();
require_admin_login($db);
$admin = current_admin($db);
if (!$admin) {
    unset($_SESSION['admin_id']);
    redirect('login.php');
}
$active = 'account';
$pageTitle = 'Account';
$error = '';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    csrf_verify();

    $current = (string) ($_POST['current_password'] ?? '');
    $password = (string) ($_POST['password'] ?? '');
    $confirm = (string) ($_POST['password_confirm'] ?? '');

    if ($current === '' || $password === '') {
        $error = 'Please fill in all password fields.';
    } elseif (!password_verify($current, $admin['password'])) {
        $error = 'Your current password is incorrect.';
    } elseif (strlen($password) < 8) {
        $error = 'Choose a new password of at least 8 characters.';
    } elseif (!hash_equals($password, $confirm)) {
        $error = 'The new passwords do not match.';
    } else {
        try {
            $stmt = $db->prepare("UPDATE admins SET password = ? WHERE id = ?");
            $stmt->execute([password_hash($password, PASSWORD_DEFAULT), $admin['id']]);
            session_regenerate_id(true);
            unset($_SESSION['csrf_token']);
            set_flash('Your password has been updated.');
            redirect('profile.php');
        } catch (Throwable $ex) {
            error_log('[NOVA] Admin password change failed: ' . $ex->getMessage());
            $error = 'Could not update your password. Please try again.';
        }
    }
}

require __DIR__ . '/partials/header.php';
?>

<div class="page-head"><div><p class="eyebrow">Account / 06</p><h1>Account</h1></div></div>

<div class="grid-eq">
  <div class="card">
    <h2>Administrator</h2>
    <dl class="detail-list">
      <dt>Name</dt><dd><?= e($admin['name']) ?></dd>
      <dt>Email</dt><dd><?= e($admin['email']) ?></dd>
    </dl>
  </div>

  <div class="card">
    <h2>Change password</h2>
    <?php if ($error): ?><p class="form-error"><?= e($error) ?></p><?php endif; ?>
    <form method="post" class="form-grid">
      <?= csrf_field() ?>
      <label class="field full">Current password
        <input name="current_password" type="password" required>
      </label>
      <label class="field">New password
        <input name="password" type="password" required minlength="8">
      </label>
      <label class="field">Confirm new password
        <input name="password_confirm" type="password" required minlength="8">
      </label>
      <div class="full"><button class="btn" type="submit">Update password</button></div>
    </form>
  </div>
</div>

<?php require __DIR__ . '/partials/footer.php'; ?>
