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
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Set up administrator | NOVA Admin</title>
<link rel="icon" href="../assets/favicon.svg" type="image/svg+xml">
<link rel="stylesheet" href="css/admin.css">
</head>
<body>
<div class="login-page">
  <div class="login-card">
    <p class="brand">NOVA<span>.</span><small>Admin Panel</small></p>
    <h1>Create administrator</h1>
    <p class="muted">This one-time setup is only available before the first administrator account exists.</p>
    <?php if ($error): ?><p class="form-error"><?= e($error) ?></p><?php endif; ?>
    <form method="post">
      <?= csrf_field() ?>
      <label class="field">Name
        <input name="name" value="<?= e($name) ?>" required maxlength="120">
      </label>
      <label class="field">Email
        <input name="email" type="email" value="<?= e($email) ?>" required maxlength="190">
      </label>
      <label class="field">Password
        <input name="password" type="password" required minlength="8">
      </label>
      <label class="field">Confirm password
        <input name="password_confirm" type="password" required minlength="8">
      </label>
      <button class="btn" type="submit">Create account</button>
    </form>
  </div>
</div>
</body>
</html>
