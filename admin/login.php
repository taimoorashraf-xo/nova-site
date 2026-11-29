<?php
session_start();
require __DIR__ . '/../inc/db.php';
require __DIR__ . '/../inc/functions.php';
$db = get_db();
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $stmt = $db->prepare("SELECT * FROM admins WHERE email = ?");
    $stmt->execute([$email]);
    $a = $stmt->fetch();
    if ($a && password_verify($password, $a['password'])) {
        $_SESSION['admin_id'] = $a['id'];
        redirect('dashboard.php');
    } else {
        $error = 'Wrong email or password.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Login | NOVA Admin</title>
<link rel="stylesheet" href="css/admin.css">
</head>
<body>
<div style="max-width:380px;margin:120px auto;padding:30px;border:1px solid #e3e1da">
  <h2 style="font-family:'Space Grotesk'">NOVA Admin</h2>
  <?php if ($error): ?><p style="color:#c33"><?= e($error) ?></p><?php endif; ?>
  <p style="color:#888;font-size:13px">Demo login: admin@nova.com / admin123</p>
  <form method="post" style="display:flex;flex-direction:column;gap:12px">
    <input name="email" type="email" placeholder="Email" required style="padding:10px;border:1px solid #ccc">
    <input name="password" type="password" placeholder="Password" required style="padding:10px;border:1px solid #ccc">
    <button class="btn" type="submit">Log in</button>
  </form>
</div>
</body>
</html>
