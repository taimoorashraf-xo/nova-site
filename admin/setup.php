<?php
require __DIR__ . '/../inc/bootstrap.php';
require __DIR__ . '/../inc/db.php';
require __DIR__ . '/../inc/functions.php';
$db = get_db();

// First-run only: once an administrator exists this page is permanently disabled.
if (admin_count($db) > 0) {
    redirect('login.php');
}

$error = '';
$name = '';
$email = '';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    csrf_verify();

    $name = trim((string) ($_POST['name'] ?? ''));
    $email = trim((string) ($_POST['email'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $confirm = (string) ($_POST['password_confirm'] ?? '');

    if (admin_count($db) > 0) {
        redirect('login.php');
    } elseif ($name === '' || $email === '' || $password === '') {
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
        try {
            $stmt = $db->prepare("INSERT INTO admins (name, email, password) VALUES (?,?,?)");
            $stmt->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT)]);
            session_regenerate_id(true);
            unset($_SESSION['csrf_token']);
            $_SESSION['admin_id'] = $db->lastInsertId();
            $_SESSION['last_activity'] = time();
            redirect('dashboard.php');
        } catch (PDOException $ex) {
            error_log('[NOVA] Admin setup failed: ' . $ex->getMessage());
            $error = 'Could not create the administrator account. Please try again.';
        } catch (Throwable $ex) {
            error_log('[NOVA] Admin setup failed: ' . $ex->getMessage());
            $error = 'Could not create the administrator account. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Set up administrator | NOVA Admin</title>
<link rel="icon" href="../assets/favicon.svg" type="image/svg+xml">
<link rel="stylesheet" href="css/admin.css">
</head>
<body>
<div class="admin-auth">
  <aside class="admin-auth-brand">
    <a class="brand" href="../index.php">
      <span class="brand-word">NOVA</span>
      <small>First-run setup</small>
    </a>
    <div>
      <p class="eyebrow" style="color:#8e887b">Operations / Setup</p>
      <h1>Open the<br><em>back office.</em></h1>
      <p>This one-time step creates the first administrator account. It disappears as soon as one exists.</p>
    </div>
    <p class="mono" style="color:#8e887b">SS/26 &middot; Demo administration</p>
  </aside>

  <div class="admin-auth-main">
    <div class="login-card">
      <h1>Create administrator</h1>
      <p class="sub">This page is only available before the first administrator exists.</p>
      <?php if ($error): ?><p class="form-error"><?= e($error) ?></p><?php endif; ?>
      <form method="post">
        <?= csrf_field() ?>
        <label class="field" for="setup-name"><span>Name</span>
          <input id="setup-name" name="name" value="<?= e($name) ?>" placeholder="Your name" required maxlength="120">
        </label>
        <label class="field" for="setup-email"><span>Email</span>
          <input id="setup-email" name="email" type="email" value="<?= e($email) ?>" placeholder="you@example.com" required maxlength="190">
        </label>
        <label class="field" for="setup-password"><span>Password</span>
          <input id="setup-password" name="password" type="password" placeholder="At least 8 characters" required minlength="8">
        </label>
        <label class="field" for="setup-confirm"><span>Confirm password</span>
          <input id="setup-confirm" name="password_confirm" type="password" placeholder="Repeat password" required minlength="8">
        </label>
        <button class="btn btn-dark" type="submit">Create account &rarr;</button>
      </form>
      <p class="muted-note">First administrator &middot; <a href="../index.php">Back to the store</a></p>
    </div>
  </div>
</div>
</body>
</html>
