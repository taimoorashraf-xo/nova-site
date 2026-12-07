<?php
require __DIR__ . '/inc/bootstrap.php';
require __DIR__ . '/inc/db.php';
require __DIR__ . '/inc/functions.php';
$db = get_db();
require_customer_login();
$active = 'orders';
$pageTitle = 'Your Orders';

$stmt = $db->prepare("SELECT * FROM orders WHERE customer_id = ? ORDER BY id DESC");
$stmt->execute([$_SESSION['customer_id']]);
$orders = $stmt->fetchAll();

$orderItems = [];
if ($orders) {
    $ids = array_column($orders, 'id');
    $in = implode(',', array_fill(0, count($ids), '?'));
    $itemStmt = $db->prepare("SELECT * FROM order_items WHERE order_id IN ($in) ORDER BY id");
    $itemStmt->execute($ids);
    foreach ($itemStmt->fetchAll() as $it) {
        $orderItems[(int) $it['order_id']][] = $it;
    }
}

require __DIR__ . '/partials/header.php';
?>

<section class="page-intro">
  <div class="container page-intro-grid">
    <div>
      <p class="eyebrow">Account / Orders</p>
      <h1>Your orders</h1>
      <p class="lede">Every order you have placed with NOVA, newest first.</p>
    </div>
    <div class="page-intro-meta">
      <strong><?= count($orders) ?></strong>
      <?= count($orders) === 1 ? 'order' : 'orders' ?> placed
    </div>
  </div>
</section>

<section class="section section--flush">
  <div class="container">
    <?php if (!empty($_GET['placed'])): ?><p class="form-success">Order placed. Thank you &mdash; we will confirm it shortly.</p><?php endif; ?>

    <?php if (!$orders): ?>
      <div class="empty-state">
        <h2>No orders yet.</h2>
        <p>When you place an order it will appear here with its delivery details and status.</p>
        <a class="btn btn-dark" href="products.php">Shop the collection &rarr;</a>
      </div>
    <?php else: ?>
      <div class="order-list">
        <?php foreach ($orders as $o): $items = $orderItems[(int) $o['id']] ?? []; ?>
          <article class="order-card">
            <div>
              <h2 class="order-number">Order #<?= (int) $o['id'] ?></h2>
              <p class="order-date"><?= e(format_datetime($o['created_at'])) ?></p>
              <ul class="order-items">
                <?php foreach ($items as $it): ?>
                  <li><?= e($it['product_name']) ?> <span class="qty">&times; <?= (int) $it['quantity'] ?></span></li>
                <?php endforeach; ?>
              </ul>
            </div>
            <div class="order-side">
              <span class="<?= e(order_status_class((string) $o['status'])) ?>"><?= e(ucfirst($o['status'])) ?></span>
              <p class="order-total" style="margin:0"><?= money($o['total']) ?></p>
              <span class="mono muted"><?= count($items) ?> <?= count($items) === 1 ? 'piece' : 'pieces' ?></span>
              <a class="text-link" href="order.php?id=<?= (int) $o['id'] ?>">View order details &rarr;</a>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>

<?php require __DIR__ . '/partials/footer.php'; ?>
