<?php
require __DIR__ . '/inc/bootstrap.php';
require __DIR__ . '/inc/db.php';
require __DIR__ . '/inc/functions.php';
$db = get_db();
$pageTitle = 'Sign Up';
$error = '';
$name = '';
$email = '';
$phone = '';
$address = '';
$city = '';

if (!empty($_SESSION['customer_id']) && current_customer($db)) {
    redirect('index.php');
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    csrf_verify();

    $name = trim((string) ($_POST['name'] ?? ''));
    $email = trim((string) ($_POST['email'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $confirm = (string) ($_POST['password_confirm'] ?? '');
    $phone = trim((string) ($_POST['phone'] ?? ''));
    $address = trim((string) ($_POST['address'] ?? ''));
    $city = trim((string) ($_POST['city'] ?? ''));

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
        try {
            $contact = customer_contact($_POST);

            $stmt = $db->prepare("SELECT id FROM customers WHERE lower(email) = lower(?)");
            $stmt->execute([$email]);
            if ($stmt->fetch()) {
                $error = 'An account with that email already exists.';
            } else {
                $stmt = $db->prepare("INSERT INTO customers (name, email, password, phone, address, city) VALUES (?,?,?,?,?,?)");
                $stmt->execute([
                    $name,
                    $email,
                    password_hash($password, PASSWORD_DEFAULT),
                    $contact['phone'] === '' ? null : $contact['phone'],
                    $contact['address'] === '' ? null : $contact['address'],
                    $contact['city'] === '' ? null : $contact['city'],
                ]);
                session_regenerate_id(true);
                unset($_SESSION['csrf_token']);
                $_SESSION['customer_id'] = $db->lastInsertId();
                $_SESSION['last_activity'] = time();
                redirect('index.php');
            }
        } catch (UserFacingException $ex) {
            $error = $ex->getMessage();
        } catch (PDOException $ex) {
            error_log('[NOVA] Signup failed: ' . $ex->getMessage());
            $error = 'That email address is already registered.';
        } catch (Throwable $ex) {
            error_log('[NOVA] Signup failed: ' . $ex->getMessage());
            $error = 'We could not create your account. Please try again.';
        }
    }
}

require __DIR__ . '/partials/header.php';
?>

<section class="auth">
  <aside class="auth-aside">
    <span class="logo-word">NOVA</span>
    <div>
      <p class="eyebrow" style="color:#8e887b">Members / 02</p>
      <h1>Join the<br><em>catalogue.</em></h1>
      <p>Create an account to save delivery details, keep a record of every order and check out in seconds.</p>
    </div>
    <p class="mono">SS/26 &middot; Cash on delivery</p>
  </aside>

  <div class="auth-main">
    <div class="auth-card">
      <h2>Create account</h2>
      <p class="sub">Delivery details are optional now and can be added later.</p>
      <?php if ($error): ?><p class="form-error"><?= e($error) ?></p><?php endif; ?>
      <form method="post">
        <?= csrf_field() ?>
        <label class="field" for="signup-name"><span>Full name</span>
          <input id="signup-name" name="name" value="<?= e($name) ?>" placeholder="Your full name" required maxlength="120" autocomplete="name">
        </label>
        <label class="field" for="signup-email"><span>Email</span>
          <input id="signup-email" name="email" type="email" value="<?= e($email) ?>" placeholder="you@example.com" required maxlength="190" autocomplete="email">
        </label>
        <div class="field-row">
          <label class="field" for="signup-phone"><span>Phone (optional)</span>
            <input id="signup-phone" name="phone" value="<?= e($phone) ?>" placeholder="03xx xxxxxxx" maxlength="40" autocomplete="tel">
          </label>
          <label class="field" for="signup-city"><span>City (optional)</span>
            <input id="signup-city" name="city" value="<?= e($city) ?>" placeholder="Lahore" maxlength="120" autocomplete="address-level2">
          </label>
        </div>
        <label class="field" for="signup-address"><span>Address (optional)</span>
          <input id="signup-address" name="address" value="<?= e($address) ?>" placeholder="House, street, area" maxlength="255" autocomplete="street-address">
        </label>
        <div class="field-row">
          <label class="field" for="signup-password"><span>Password</span>
            <input id="signup-password" name="password" type="password" placeholder="At least 8 characters" required minlength="8" autocomplete="new-password">
          </label>
          <label class="field" for="signup-confirm"><span>Confirm password</span>
            <input id="signup-confirm" name="password_confirm" type="password" placeholder="Repeat password" required minlength="8" autocomplete="new-password">
          </label>
        </div>
        <button class="btn btn-dark" type="submit">Create account &rarr;</button>
      </form>
      <div class="auth-switch">Already have an account? <a href="login.php">Log in</a></div>
    </div>
  </div>
</section>

<?php require __DIR__ . '/partials/footer.php'; ?>
