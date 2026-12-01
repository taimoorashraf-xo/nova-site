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

<section class="page-intro">
  <div class="container page-intro-grid">
    <div>
      <p class="eyebrow">Checkout / 02</p>
      <h1>Checkout</h1>
      <p class="lede">Delivery details and payment. Orders are paid in cash when they arrive.</p>
    </div>
    <div class="page-intro-meta">
      <strong><?= money($total) ?></strong>
      order total
    </div>
  </div>
</section>

<section class="section section--flush">
  <div class="container">
    <?php if ($error): ?><p class="form-error"><?= e($error) ?></p><?php endif; ?>
    <?php foreach ($notices as $notice): ?>
      <p class="notice"><?= e($notice) ?></p>
    <?php endforeach; ?>

    <div class="checkout-grid">
      <div class="panel checkout-form">
        <h2>Delivery details</h2>
        <form method="post">
          <?= csrf_field() ?>
          <label class="field" for="ship-name"><span>Full name</span>
            <input id="ship-name" name="name" value="<?= e($customer['name']) ?>" required maxlength="120">
          </label>
          <label class="field" for="ship-address"><span>Address</span>
            <input id="ship-address" name="address" value="<?= e($customer['address'] ?? '') ?>" required maxlength="255">
          </label>
          <div class="field-row">
            <label class="field" for="ship-city"><span>City</span>
              <input id="ship-city" name="city" value="<?= e($customer['city'] ?? '') ?>" maxlength="120">
            </label>
            <label class="field" for="ship-phone"><span>Phone</span>
              <input id="ship-phone" name="phone" value="<?= e($customer['phone'] ?? '') ?>" required maxlength="40">
            </label>
          </div>
          <label class="field" for="payment"><span>Payment</span>
            <select id="payment" name="payment">
              <option value="cod">Cash on delivery</option>
            </select>
          </label>
          <p class="form-note">Online payment is not available yet. Orders are paid in cash on delivery.</p>
          <button class="btn btn-dark" type="submit">Place order &rarr;</button>
        </form>
      </div>

      <aside class="order-summary">
        <h2>Order summary</h2>
        <?php foreach ($items as $it): $p = $it['product']; $image = product_image_path($p['image'] ?? null); ?>
          <div class="summary-item">
            <div class="summary-thumb tone-<?= (int) $p['tone'] ?>">
              <?php if ($image): ?>
                <img src="<?= e($image) ?>" alt="<?= e($p['name']) ?>">
              <?php else: ?>
                <span class="letter"><?= e($p['letter']) ?></span>
              <?php endif; ?>
            </div>
            <div>
              <span class="name"><?= e($p['name']) ?></span>
              <span class="qty">Qty <?= (int) $it['qty'] ?> &middot; <?= money($p['price']) ?></span>
            </div>
            <span class="amount"><?= money($it['subtotal']) ?></span>
          </div>
        <?php endforeach; ?>
        <div class="summary-total"><span>Total</span><span><?= money($total) ?></span></div>
        <p class="summary-note">Cash on delivery &middot; no online payment is taken. Your delivery details are saved for next time.</p>
        <a class="text-link" href="cart.php">&larr; Back to cart</a>
      </aside>
    </div>
  </div>
</section>

<?php require __DIR__ . '/partials/footer.php'; ?>
