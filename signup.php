<?php
require __DIR__ . '/inc/bootstrap.php';
require __DIR__ . '/inc/db.php';
require __DIR__ . '/inc/functions.php';
$db = get_db();
$pageTitle = 'Sign Up';
$error = '';
$name = '';
$email = '';

if (!empty($_SESSION['customer_id']) && current_customer($db)) {
    redirect('index.php');
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    csrf_verify();

    $name = trim((string) ($_POST['name'] ?? ''));
    $email = trim((string) ($_POST['email'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $confirm = (string) ($_POST['password_confirm'] ?? '');

    if ($name === '' || $email === '' || $password === '') {
        $error = 'Please fill in your name, email, and password.';
    } elseif (text_length($name) > 120) {
        $error = 'Your name is too long (120 characters max).';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || text_length($email) > 190) {
        $error = 'Please enter a valid email address.';
    } elseif (strlen($password) < 8) {
        $error = 'Choose a password of at least 8 characters.';
    } elseif (!hash_equals($password, $confirm)) {
        $error = 'The passwords do not match.';
    } else {
        $stmt = $db->prepare("SELECT id FROM customers WHERE lower(email) = lower(?)");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $error = 'An account with that email already exists.';
        } else {
            try {
                $stmt = $db->prepare("INSERT INTO customers (name, email, password) VALUES (?,?,?)");
                $stmt->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT)]);
                session_regenerate_id(true);
                unset($_SESSION['csrf_token']);
                $_SESSION['customer_id'] = $db->lastInsertId();
                $_SESSION['last_activity'] = time();
                redirect('index.php');
            } catch (PDOException $ex) {
                error_log('[NOVA] Signup failed: ' . $ex->getMessage());
                $error = 'That email address is already registered.';
            } catch (Throwable $ex) {
                error_log('[NOVA] Signup failed: ' . $ex->getMessage());
                $error = 'We could not create your account. Please try again.';
            }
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
      <?= csrf_field() ?>
      <label for="signup-name">Full name</label>
      <input id="signup-name" name="name" value="<?= e($name) ?>" required maxlength="120" style="padding:10px;border:1px solid #ccc">
      <label for="signup-email">Email</label>
      <input id="signup-email" name="email" type="email" value="<?= e($email) ?>" required maxlength="190" style="padding:10px;border:1px solid #ccc">
      <label for="signup-password">Password</label>
      <input id="signup-password" name="password" type="password" required minlength="8" style="padding:10px;border:1px solid #ccc">
      <label for="signup-confirm">Confirm password</label>
      <input id="signup-confirm" name="password_confirm" type="password" required minlength="8" style="padding:10px;border:1px solid #ccc">
      <button class="btn btn-dark" type="submit">Sign up</button>
    </form>
    <p style="margin-top:16px;font-size:14px">Already have an account? <a class="text-link" href="login.php">Log in</a></p>
  </div>
</section>
<?php require __DIR__ . '/partials/footer.php'; ?>
