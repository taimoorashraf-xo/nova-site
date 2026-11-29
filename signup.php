<?php
session_start();
require __DIR__ . '/inc/db.php';
require __DIR__ . '/inc/functions.php';
$db = get_db();
$pageTitle = 'Sign Up';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($name === '' || $email === '' || strlen($password) < 6) {
        $error = 'Fill in your name, email, and a password of at least 6 characters.';
    } else {
        $stmt = $db->prepare("SELECT id FROM customers WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $error = 'An account with that email already exists.';
        } else {
            $stmt = $db->prepare("INSERT INTO customers (name, email, password) VALUES (?,?,?)");
            $stmt->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT)]);
            $_SESSION['customer_id'] = $db->lastInsertId();
            redirect('index.php');
        }
    }
}

require __DIR__ . '/partials/header.php';
?>
<section class="section">
  <div class="container" style="max-width:420px">
    <h2 style="font-family:'Space Grotesk'">Create account</h2>
    <?php if ($error): ?><p style="color:#c33"><?= e($error) ?></p><?php endif; ?>
    <form method="post" style="display:flex;flex-direction:column;gap:12px">
      <input name="name" placeholder="Full name" required style="padding:10px;border:1px solid #ccc">
      <input name="email" type="email" placeholder="Email" required style="padding:10px;border:1px solid #ccc">
      <input name="password" type="password" placeholder="Password" required style="padding:10px;border:1px solid #ccc">
      <button class="btn btn-dark" type="submit">Sign up</button>
    </form>
    <p style="margin-top:16px;font-size:14px">Already have an account? <a class="text-link" href="login.php">Log in</a></p>
  </div>
</section>
<?php require __DIR__ . '/partials/footer.php'; ?>
