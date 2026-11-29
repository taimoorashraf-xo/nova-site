<?php
require __DIR__ . '/inc/bootstrap.php';
require __DIR__ . '/inc/db.php';
require __DIR__ . '/inc/functions.php';
$db = get_db();
require_customer_login();
$active = 'cart';
$pageTitle = 'Checkout';

$customer = current_customer($db);
if (!$customer) {
    unset($_SESSION['customer_id']);
    redirect('login.php');
}

$items = cart_items($db);
if (!$items) redirect('products.php');
$total = round(cart_total($db), 2);
$error = '';
$allowedPayments = ['cod'];

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    csrf_verify();

    $name = trim((string) ($_POST['name'] ?? ''));
    $address = trim((string) ($_POST['address'] ?? ''));
    $city = trim((string) ($_POST['city'] ?? ''));
    $phone = trim((string) ($_POST['phone'] ?? ''));
    $payment = (string) ($_POST['payment'] ?? 'cod');

    if ($name === '' || $address === '' || $phone === '') {
        $error = 'Please fill in your shipping details.';
    } elseif (text_length($name) > 120 || text_length($address) > 255
        || text_length($city) > 120 || text_length($phone) > 40) {
        $error = 'One of your shipping details is too long.';
    } elseif (!in_array($payment, $allowedPayments, true)) {
        $error = 'Please choose a valid payment method.';
    } else {
        try {
            $db->beginTransaction();

            // Deduct stock with a guarded update so two checkouts cannot oversell.
            $stockStmt = $db->prepare("UPDATE products SET stock = stock - ? WHERE id = ? AND stock >= ?");
            foreach ($items as $it) {
                $stockStmt->execute([$it['qty'], $it['product']['id'], $it['qty']]);
                if ($stockStmt->rowCount() !== 1) {
                    throw new UserFacingException($it['product']['name'] . ' no longer has enough stock.');
                }
            }

            $stmt = $db->prepare("INSERT INTO orders (customer_id, status, total, shipping_name, shipping_address, shipping_city, shipping_phone, payment_method) VALUES (?,?,?,?,?,?,?,?)");
            $stmt->execute([$customer['id'], 'pending', $total, $name, $address, $city, $phone, $payment]);
            $orderId = $db->lastInsertId();

            $itemStmt = $db->prepare("INSERT INTO order_items (order_id, product_id, product_name, price, quantity) VALUES (?,?,?,?,?)");
            foreach ($items as $it) {
                $itemStmt->execute([$orderId, $it['product']['id'], $it['product']['name'], round((float) $it['product']['price'], 2), $it['qty']]);
            }

            // Remember the delivery details so the next checkout is pre-filled.
            save_customer_contact($db, (int) $customer['id'], [
                'phone' => $phone,
                'address' => $address,
                'city' => $city,
            ]);

            $db->commit();
            unset($_SESSION['cart']);
            redirect('orders.php?placed=1');
        } catch (UserFacingException $ex) {
            if ($db->inTransaction()) $db->rollBack();
            $error = $ex->getMessage();
        } catch (Throwable $ex) {
            if ($db->inTransaction()) $db->rollBack();
            error_log('[NOVA] Checkout failed: ' . $ex->getMessage());
            $error = 'We could not place your order. Please try again.';
        }
    }
}

require __DIR__ . '/partials/header.php';
?>

<section class="section">
  <div class="container" style="max-width:600px">
    <h2 style="font-family:'Space Grotesk'">Checkout</h2>
    <?php if ($error): ?><p style="color:#c33"><?= e($error) ?></p><?php endif; ?>

    <form method="post" style="display:flex;flex-direction:column;gap:12px">
      <?= csrf_field() ?>
      <label for="ship-name">Full name</label>
      <input id="ship-name" name="name" value="<?= e($customer['name']) ?>" required maxlength="120" style="padding:10px;border:1px solid #ccc">
      <label for="ship-address">Address</label>
      <input id="ship-address" name="address" value="<?= e($customer['address'] ?? '') ?>" required maxlength="255" style="padding:10px;border:1px solid #ccc">
      <label for="ship-city">City</label>
      <input id="ship-city" name="city" value="<?= e($customer['city'] ?? '') ?>" maxlength="120" style="padding:10px;border:1px solid #ccc">
      <label for="ship-phone">Phone</label>
      <input id="ship-phone" name="phone" value="<?= e($customer['phone'] ?? '') ?>" required maxlength="40" style="padding:10px;border:1px solid #ccc">
      <label for="payment">Payment</label>
      <select id="payment" name="payment" style="padding:10px;border:1px solid #ccc">
        <option value="cod">Cash on delivery</option>
      </select>
      <p style="font-weight:700">Total: <?= money($total) ?></p>
      <button class="btn btn-dark" type="submit">Place order</button>
    </form>
  </div>
</section>

<?php require __DIR__ . '/partials/footer.php'; ?>
