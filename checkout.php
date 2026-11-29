<?php
session_start();
require __DIR__ . '/inc/db.php';
require __DIR__ . '/inc/functions.php';
$db = get_db();
require_customer_login();
$active = 'cart';
$pageTitle = 'Checkout';

$customer = current_customer($db);
$items = cart_items($db);
if (!$items) redirect('products.php');
$total = cart_total($db);
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $city = trim($_POST['city'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $payment = $_POST['payment'] ?? 'cod';

    if ($name === '' || $address === '' || $phone === '') {
        $error = 'Please fill in your shipping details.';
    } else {
        try {
            $db->beginTransaction();

            // Re-check stock for every item before committing to the order.
            foreach ($items as $it) {
                $stmt = $db->prepare("SELECT stock FROM products WHERE id = ?");
                $stmt->execute([$it['product']['id']]);
                $stock = (int)$stmt->fetchColumn();
                if ($stock < $it['qty']) {
                    throw new Exception($it['product']['name'] . ' no longer has enough stock.');
                }
            }

            $stmt = $db->prepare("INSERT INTO orders (customer_id, status, total, shipping_name, shipping_address, shipping_city, shipping_phone, payment_method) VALUES (?,?,?,?,?,?,?,?)");
            $stmt->execute([$customer['id'], 'pending', $total, $name, $address, $city, $phone, $payment]);
            $orderId = $db->lastInsertId();

            $itemStmt = $db->prepare("INSERT INTO order_items (order_id, product_id, product_name, price, quantity) VALUES (?,?,?,?,?)");
            $stockStmt = $db->prepare("UPDATE products SET stock = stock - ? WHERE id = ?");
            foreach ($items as $it) {
                $itemStmt->execute([$orderId, $it['product']['id'], $it['product']['name'], $it['product']['price'], $it['qty']]);
                $stockStmt->execute([$it['qty'], $it['product']['id']]);
            }

            $db->commit();
            unset($_SESSION['cart']);
            redirect('orders.php?placed=1');
        } catch (Exception $ex) {
            $db->rollBack();
            $error = $ex->getMessage();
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
      <input name="name" placeholder="Full name" value="<?= e($customer['name']) ?>" required style="padding:10px;border:1px solid #ccc">
      <input name="address" placeholder="Address" value="<?= e($customer['address'] ?? '') ?>" required style="padding:10px;border:1px solid #ccc">
      <input name="city" placeholder="City" value="<?= e($customer['city'] ?? '') ?>" style="padding:10px;border:1px solid #ccc">
      <input name="phone" placeholder="Phone" value="<?= e($customer['phone'] ?? '') ?>" required style="padding:10px;border:1px solid #ccc">
      <select name="payment" style="padding:10px;border:1px solid #ccc">
        <option value="cod">Cash on delivery</option>
        <option value="card">Card (demo, not processed)</option>
      </select>
      <p style="font-weight:700">Total: <?= money($total) ?></p>
      <button class="btn btn-dark" type="submit">Place order</button>
    </form>
  </div>
</section>

<?php require __DIR__ . '/partials/footer.php'; ?>
