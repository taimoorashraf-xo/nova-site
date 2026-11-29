<?php
require __DIR__ . '/inc/bootstrap.php';
require __DIR__ . '/inc/db.php';
require __DIR__ . '/inc/functions.php';
$db = get_db();
$pageTitle = 'Login';
$error = '';

if (!empty($_SESSION['customer_id']) && current_customer($db)) {
    redirect('index.php');
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    csrf_verify();

    $email = trim((string) ($_POST['email'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    if ($email === '' || $password === '') {
        $error = 'Please enter your email and password.';
    } else {
        $stmt = $db->prepare("SELECT * FROM customers WHERE lower(email) = lower(?)");
        $stmt->execute([$email]);
        $c = $stmt->fetch();
        if ($c && password_verify($password, $c['password'])) {
            session_regenerate_id(true);
            unset($_SESSION['csrf_token']);
            $_SESSION['customer_id'] = $c['id'];
            $_SESSION['last_activity'] = time();
            redirect('index.php');
        } else {
            $error = 'Wrong email or password.';
        }
    }
}

require __DIR__ . '/partials/header.php';
?>
<section class="section">
  <div class="container" style="max-width:420px">
    <h2 style="font-family:'Space Grotesk'">Log in</h2>
    <?php if ($error): ?><p style="color:#c33"><?= e($error) ?></p><?php endif; ?>
    <form method="post" style="display:flex;flex-direction:column;gap:12px">
      <?= csrf_field() ?>
      <label for="login-email">Email</label>
      <input id="login-email" name="email" type="email" required maxlength="190" style="padding:10px;border:1px solid #ccc">
      <label for="login-password">Password</label>
      <input id="login-password" name="password" type="password" required style="padding:10px;border:1px solid #ccc">
      <button class="btn btn-dark" type="submit">Log in</button>
    </form>
    <p style="margin-top:16px;font-size:14px">No account? <a class="text-link" href="signup.php">Sign up</a></p>
  </div>
</section>
<?php require __DIR__ . '/partials/footer.php'; ?>
