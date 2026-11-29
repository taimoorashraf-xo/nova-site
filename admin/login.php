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
    $password = (string) ($_POST['password'] ?? '');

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
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Login | NOVA Admin</title>
<link rel="icon" href="../assets/favicon.svg" type="image/svg+xml">
<link rel="stylesheet" href="css/admin.css">
</head>
<body>
<div style="max-width:380px;margin:120px auto;padding:30px;border:1px solid #e3e1da">
  <h2 style="font-family:'Space Grotesk'">NOVA Admin</h2>
  <?php if ($error): ?><p style="color:#c33"><?= e($error) ?></p><?php endif; ?>
  <form method="post" style="display:flex;flex-direction:column;gap:12px">
    <?= csrf_field() ?>
    <label for="admin-email">Email</label>
    <input id="admin-email" name="email" type="email" required maxlength="190" style="padding:10px;border:1px solid #ccc">
    <label for="admin-password">Password</label>
    <input id="admin-password" name="password" type="password" required style="padding:10px;border:1px solid #ccc">
    <button class="btn" type="submit">Log in</button>
  </form>
</div>
</body>
</html>
