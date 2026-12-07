<?php
require __DIR__ . '/../inc/bootstrap.php';
require __DIR__ . '/../inc/db.php';
require __DIR__ . '/../inc/functions.php';
$db = get_db();
$error = '';

if (admin_count($db) === 0) {
    redirect('setup.php');
}

if (!empty($_SESSION['admin_id']) && current_admin($db)) {
    redirect('dashboard.php');
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    csrf_verify();

    $email = trim((string) ($_POST['email'] ?? ''));
    // Trim accidental copy/paste whitespace around the password.
    $password = trim((string) ($_POST['password'] ?? ''));

    if ($email === '' || $password === '') {
        $error = 'Please enter your email and password.';
    } else {
        $stmt = $db->prepare("SELECT * FROM admins WHERE lower(email) = lower(?)");
        $stmt->execute([$email]);
        $a = $stmt->fetch();
        if ($a && password_verify($password, $a['password'])) {
            session_regenerate_id(true);
            unset($_SESSION['csrf_token']);
            $_SESSION['admin_id'] = $a['id'];
            $_SESSION['last_activity'] = time();
            redirect('dashboard.php');
        } else {
            $error = 'Wrong email or password.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Login | NOVA Admin</title>
<link rel="icon" href="../assets/favicon.svg" type="image/svg+xml">
<link rel="stylesheet" href="css/admin.css">
</head>
<body>
<div class="admin-auth">
  <aside class="admin-auth-brand">
    <a class="brand" href="../index.php">
      <span class="brand-word">NOVA</span>
      <small>Admin panel</small>
    </a>
    <div>
      <p class="eyebrow" style="color:#8e887b">Operations / Access</p>
      <h1>The store,<br><em>in order.</em></h1>
      <p>Manage the catalogue, follow orders and keep the shelves accurate &mdash; all from one place.</p>
    </div>
    <p class="mono" style="color:#8e887b">SS/26 &middot; Demo administration</p>
  </aside>

  <div class="admin-auth-main">
    <div class="login-card">
      <h1>Log in</h1>
      <p class="sub">Administrator access to the NOVA catalogue and orders.</p>
      <?php if ($error): ?><p class="form-error"><?= e($error) ?></p><?php endif; ?>
      <form method="post">
        <?= csrf_field() ?>
        <label class="field" for="admin-email"><span>Email</span>
          <input id="admin-email" name="email" type="email" placeholder="you@example.com" required maxlength="190" autocomplete="username">
        </label>
        <label class="field" for="admin-password"><span>Password</span>
          <input id="admin-password" name="password" type="password" placeholder="Your password" required autocomplete="off">
        </label>
        <label class="check-row" style="margin:-6px 0 16px"><input type="checkbox" data-toggle-password="admin-password"> Show password</label>
        <button class="btn btn-dark" type="submit">Log in &rarr;</button>
      </form>
      <p class="muted-note">Demo administration &middot; <a href="../login.php">Customer sign in</a> &middot; <a href="../index.php">Back to the store</a></p>
    </div>
  </div>
</div>
<script src="../js/app.js"></script>
</body>
</html>
