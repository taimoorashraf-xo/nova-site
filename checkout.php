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

$notices = cart_notices($db);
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
  <div class="container">
    <p class="eyebrow">CHECKOUT</p>
    <h2 style="font-family:'Space Grotesk';font-size:40px;margin:0 0 24px">Checkout</h2>
    <?php if ($error): ?><p style="color:#c33"><?= e($error) ?></p><?php endif; ?>
    <?php foreach ($notices as $notice): ?>
      <p style="background:#fff8e1;border:1px solid #f0e0b0;padding:10px 14px;margin:0 0 16px"><?= e($notice) ?></p>
    <?php endforeach; ?>

    <div class="checkout-grid">
      <div class="form-card">
        <h2>Delivery details</h2>
        <form method="post">
          <?= csrf_field() ?>
          <label for="ship-name">Full name</label>
          <input id="ship-name" name="name" value="<?= e($customer['name']) ?>" required maxlength="120">
          <label for="ship-address">Address</label>
          <input id="ship-address" name="address" value="<?= e($customer['address'] ?? '') ?>" required maxlength="255">
          <label for="ship-city">City</label>
          <input id="ship-city" name="city" value="<?= e($customer['city'] ?? '') ?>" maxlength="120">
          <label for="ship-phone">Phone</label>
          <input id="ship-phone" name="phone" value="<?= e($customer['phone'] ?? '') ?>" required maxlength="40">
          <label for="payment">Payment</label>
          <select id="payment" name="payment">
            <option value="cod">Cash on delivery</option>
          </select>
          <p style="color:#777;font-size:13px;margin:4px 0 18px">Online payment is not available yet. Orders are paid in cash on delivery.</p>
          <button class="btn btn-dark" type="submit">Place order</button>
        </form>
      </div>

      <div class="summary-card">
        <h2>Order summary</h2>
        <?php foreach ($items as $it): ?>
          <div class="summary-line">
            <span><?= e($it['product']['name']) ?> &times; <?= (int) $it['qty'] ?></span>
            <span><?= money($it['subtotal']) ?></span>
          </div>
        <?php endforeach; ?>
        <div class="summary-total" style="display:flex;justify-content:space-between">
          <span>Total</span><span><?= money($total) ?></span>
        </div>
      </div>
    </div>
  </div>
</section>

<?php require __DIR__ . '/partials/footer.php'; ?>
