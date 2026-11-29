<?php
require __DIR__ . '/inc/bootstrap.php';
require __DIR__ . '/inc/db.php';
require __DIR__ . '/inc/functions.php';
$db = get_db();
require_customer_login();
$active = 'orders';
$pageTitle = 'Order Details';

$id = (int) ($_GET['id'] ?? 0);

// Ownership is part of the query: a customer can never read another order.
$stmt = $db->prepare("SELECT * FROM orders WHERE id = ? AND customer_id = ?");
$stmt->execute([$id, $_SESSION['customer_id']]);
$order = $stmt->fetch();

require __DIR__ . '/partials/header.php';

if (!$order) {
    http_response_code(404);
    ?>
    <section class="section">
      <div class="container" style="max-width:600px">
        <p class="eyebrow">ORDER NOT FOUND</p>
        <h2 style="font-family:'Space Grotesk'">We couldn't find that order</h2>
        <p style="color:#666">It may belong to another account, or the link may be out of date.</p>
        <a class="btn btn-dark" href="orders.php">Back to your orders</a>
      </div>
    </section>
    <?php
    require __DIR__ . '/partials/footer.php';
    exit;
}

$itemsStmt = $db->prepare("SELECT * FROM order_items WHERE order_id = ? ORDER BY id");
$itemsStmt->execute([$order['id']]);
$items = $itemsStmt->fetchAll();

$status = (string) $order['status'];
?>

<section class="section">
  <div class="container" style="max-width:900px">
    <p class="eyebrow">ORDER #<?= (int) $order['id'] ?></p>
    <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:20px;flex-wrap:wrap;margin-bottom:8px">
      <h1 style="font-size:38px;letter-spacing:-1.5px;margin:0">Order details</h1>
      <span style="display:inline-block;padding:6px 12px;border:1px solid #deddd8;font-size:12px;font-weight:700;text-transform:uppercase;letter-spacing:1px">
        <?= e(ucfirst($status)) ?>
      </span>
    </div>
    <p style="color:#777;margin:0 0 28px">Placed <?= e(format_datetime($order['created_at'])) ?></p>

    <div class="checkout-grid">
      <div class="form-card">
        <h2>Items</h2>
        <div class="table-wrap">
          <table style="width:100%;border-collapse:collapse">
            <thead>
              <tr>
                <th style="text-align:left;padding:8px 0;border-bottom:1px solid #eee">Product</th>
                <th style="text-align:right;padding:8px 0;border-bottom:1px solid #eee">Qty</th>
                <th style="text-align:right;padding:8px 0;border-bottom:1px solid #eee">Price</th>
                <th style="text-align:right;padding:8px 0;border-bottom:1px solid #eee">Subtotal</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($items as $it): ?>
                <tr>
                  <td style="padding:10px 0;border-bottom:1px solid #f1efe9"><?= e($it['product_name']) ?></td>
                  <td style="padding:10px 0;border-bottom:1px solid #f1efe9;text-align:right"><?= (int) $it['quantity'] ?></td>
                  <td style="padding:10px 0;border-bottom:1px solid #f1efe9;text-align:right"><?= money($it['price']) ?></td>
                  <td style="padding:10px 0;border-bottom:1px solid #f1efe9;text-align:right"><?= money(line_total($it['price'], (int) $it['quantity'])) ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <p style="display:flex;justify-content:space-between;font-size:18px;font-weight:700;margin:20px 0 0">
          <span>Total</span><span><?= money($order['total']) ?></span>
        </p>
      </div>

      <div class="form-card">
        <h2>Delivery</h2>
        <p style="margin:0 0 4px;font-weight:700"><?= e($order['shipping_name'] ?? '—') ?></p>
        <p style="margin:0 0 4px;color:#555"><?= e($order['shipping_address'] ?? '') ?></p>
        <p style="margin:0 0 18px;color:#555"><?= e($order['shipping_city'] ?? '') ?></p>
        <p style="margin:0 0 4px;color:#555"><strong>Phone:</strong> <?= e($order['shipping_phone'] ?? '—') ?></p>
        <p style="margin:0;color:#555"><strong>Payment:</strong> <?= e(payment_label($order['payment_method'])) ?></p>
      </div>
    </div>

    <p style="margin-top:28px"><a class="text-link" href="orders.php">&larr; Back to your orders</a></p>
  </div>
</section>

<?php require __DIR__ . '/partials/footer.php'; ?>
