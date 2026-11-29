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

$itemStmt = $db->prepare("SELECT * FROM order_items WHERE order_id = ?");

require __DIR__ . '/partials/header.php';
?>

<section class="section">
  <div class="container">
    <h2 style="font-family:'Space Grotesk'">Your orders</h2>
    <?php if (!empty($_GET['placed'])): ?><p style="color:#2a7">Order placed.</p><?php endif; ?>

    <?php if (!$orders): ?>
      <p>No orders yet. <a class="text-link" href="products.php">Go shop &rarr;</a></p>
    <?php endif; ?>

    <?php foreach ($orders as $o): $itemStmt->execute([$o['id']]); $items = $itemStmt->fetchAll(); ?>
      <div style="border:1px solid #eee;padding:18px;margin-bottom:14px">
        <div style="display:flex;justify-content:space-between;font-weight:700">
          <span>Order #<?= (int) $o['id'] ?> &middot; <?= e(ucfirst($o['status'])) ?></span>
          <span><?= money($o['total']) ?></span>
        </div>
        <p style="color:#888;font-size:13px;margin:4px 0 10px"><?= e(format_datetime($o['created_at'])) ?></p>
        <ul style="margin:0;padding-left:18px;color:#555;font-size:14px">
          <?php foreach ($items as $it): ?>
            <li><?= e($it['product_name']) ?> &times; <?= (int) $it['quantity'] ?></li>
          <?php endforeach; ?>
        </ul>
        <p style="margin:12px 0 0"><a class="text-link" href="order.php?id=<?= (int) $o['id'] ?>">View order details &rarr;</a></p>
      </div>
    <?php endforeach; ?>
  </div>
</section>

<?php require __DIR__ . '/partials/footer.php'; ?>
