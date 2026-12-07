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
    // Trim accidental copy/paste whitespace around the password.
    $password = trim((string) ($_POST['password'] ?? ''));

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

<section class="auth">
  <aside class="auth-aside">
    <span class="logo-word">NOVA</span>
    <div>
      <p class="eyebrow" style="color:#8e887b">Members / 01</p>
      <h1>Good to see<br><em>you again.</em></h1>
      <p>Sign in to keep your delivery details, follow your orders and move through checkout faster.</p>
    </div>
    <p class="mono">SS/26 &middot; Cash on delivery</p>
  </aside>

  <div class="auth-main">
    <div class="auth-card">
      <h2>Log in</h2>
      <p class="sub">Enter the email and password you signed up with.</p>
      <?php if ($error): ?><p class="form-error"><?= e($error) ?></p><?php endif; ?>
      <form method="post">
        <?= csrf_field() ?>
        <label class="field" for="login-email"><span>Email</span>
          <input id="login-email" name="email" type="email" placeholder="you@example.com" required maxlength="190" autocomplete="email">
        </label>
        <label class="field" for="login-password"><span>Password</span>
          <input id="login-password" name="password" type="password" placeholder="Your password" required autocomplete="off">
        </label>
        <label class="form-check"><input type="checkbox" data-toggle-password="login-password"> Show password</label>
        <button class="btn btn-dark" type="submit">Log in &rarr;</button>
      </form>
      <div class="auth-switch">No account? <a href="signup.php">Create one</a> &middot; <a href="admin/login.php">Administrator sign in</a></div>
    </div>
  </div>
</section>

<?php require __DIR__ . '/partials/footer.php'; ?>
