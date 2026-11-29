<?php
session_start();
require __DIR__ . '/inc/db.php';
require __DIR__ . '/inc/functions.php';
$db = get_db();
$pageTitle = 'Login';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $stmt = $db->prepare("SELECT * FROM customers WHERE email = ?");
    $stmt->execute([$email]);
    $c = $stmt->fetch();
    if ($c && password_verify($password, $c['password'])) {
        $_SESSION['customer_id'] = $c['id'];
        redirect('index.php');
    } else {
        $error = 'Wrong email or password.';
    }
}

require __DIR__ . '/partials/header.php';
?>
<section class="section">
  <div class="container" style="max-width:420px">
    <h2 style="font-family:'Space Grotesk'">Log in</h2>
    <?php if ($error): ?><p style="color:#c33"><?= e($error) ?></p><?php endif; ?>
    <p style="color:#888;font-size:13px">Demo account: ali@mail.test / password123</p>
    <form method="post" style="display:flex;flex-direction:column;gap:12px">
      <input name="email" type="email" placeholder="Email" required style="padding:10px;border:1px solid #ccc">
      <input name="password" type="password" placeholder="Password" required style="padding:10px;border:1px solid #ccc">
      <button class="btn btn-dark" type="submit">Log in</button>
    </form>
    <p style="margin-top:16px;font-size:14px">No account? <a class="text-link" href="signup.php">Sign up</a></p>
  </div>
</section>
<?php require __DIR__ . '/partials/footer.php'; ?>
