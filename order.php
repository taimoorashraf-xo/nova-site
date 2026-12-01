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
    <section class="page-intro">
      <div class="container">
        <p class="eyebrow">404 / Order not found</p>
        <h1>We couldn't find <em>that order</em></h1>
        <p class="lede">It may belong to another account, or the link may be out of date.</p>
      </div>
    </section>
    <section class="section section--flush">
      <div class="container"><a class="btn btn-dark" href="orders.php">Back to your orders &rarr;</a></div>
    </section>
    <?php
    require __DIR__ . '/partials/footer.php';
    exit;
}

$itemsStmt = $db->prepare("SELECT * FROM order_items WHERE order_id = ? ORDER BY id");
$itemsStmt->execute([$order['id']]);
$items = $itemsStmt->fetchAll();

$status = (string) $order['status'];
$knownStatuses = ['pending', 'processing', 'shipped', 'delivered', 'cancelled'];
$statusClass = 'status-tag status-tag--' . (in_array($status, $knownStatuses, true) ? $status : 'pending');
?>

<section class="page-intro">
  <div class="container page-intro-grid">
    <div>
      <p class="eyebrow">Order #<?= (int) $order['id'] ?> / <?= e(format_datetime($order['created_at'], 'Y')) ?></p>
      <h1>Order details</h1>
      <p class="lede">Placed <?= e(format_datetime($order['created_at'])) ?> &middot; <?= e(payment_label($order['payment_method'])) ?></p>
    </div>
    <div class="page-intro-meta">
      <span class="<?= e($statusClass) ?>"><?= e(ucfirst($status)) ?></span>
      <strong style="margin-top:10px"><?= money($order['total']) ?></strong>
    </div>
  </div>
</section>

<section class="section section--flush">
  <div class="container">
    <div class="order-detail-grid">
      <div class="panel">
        <h2>Items</h2>
        <div class="table-wrap">
          <table class="order-table">
            <thead>
              <tr>
                <th>Product</th>
                <th class="num">Qty</th>
                <th class="num">Price</th>
                <th class="num">Subtotal</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($items as $it): ?>
                <tr>
                  <td><?= e($it['product_name']) ?></td>
                  <td class="num"><?= (int) $it['quantity'] ?></td>
                  <td class="num"><?= money($it['price']) ?></td>
                  <td class="num"><?= money(line_total($it['price'], (int) $it['quantity'])) ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <div class="order-total-row"><span>Total</span><span><?= money($order['total']) ?></span></div>
      </div>

      <aside class="panel delivery-block">
        <h2>Delivery</h2>
        <p class="name"><?= e($order['shipping_name'] ?? '—') ?></p>
        <p><?= e($order['shipping_address'] ?? '') ?></p>
        <p><?= e($order['shipping_city'] ?? '') ?></p>
        <dl style="margin:18px 0 0">
          <dt>Phone</dt>
          <dd><?= e($order['shipping_phone'] ?? '—') ?></dd>
          <dt>Payment</dt>
          <dd><?= e(payment_label($order['payment_method'])) ?></dd>
          <dt>Status</dt>
          <dd><?= e(ucfirst($status)) ?></dd>
        </dl>
        <p style="margin:22px 0 0"><a class="text-link" href="orders.php">&larr; Back to your orders</a></p>
      </aside>
    </div>
  </div>
</section>

<?php require __DIR__ . '/partials/footer.php'; ?>
