<?php
require __DIR__ . '/../inc/bootstrap.php';
require __DIR__ . '/../inc/db.php';
require __DIR__ . '/../inc/functions.php';
$db = get_db();
require_admin_login($db);
$admin = current_admin($db);
$active = 'dashboard';
$pageTitle = 'Dashboard';

$totalSales = (float)$db->query("SELECT COALESCE(SUM(total),0) FROM orders WHERE status != 'cancelled'")->fetchColumn();
$totalOrders = (int)$db->query("SELECT COUNT(*) FROM orders")->fetchColumn();
$totalProducts = (int)$db->query("SELECT COUNT(*) FROM products")->fetchColumn();
$totalCustomers = (int)$db->query("SELECT COUNT(*) FROM customers")->fetchColumn();
$lowStock = $db->query("SELECT * FROM products WHERE stock <= 3 ORDER BY stock ASC")->fetchAll();
$recentOrders = $db->query("SELECT o.*, c.name AS customer_name FROM orders o LEFT JOIN customers c ON c.id = o.customer_id ORDER BY o.id DESC LIMIT 5")->fetchAll();

require __DIR__ . '/partials/header.php';
?>

<div class="page-head">
  <div><p class="eyebrow">Overview / 01</p><h1>Dashboard</h1></div>
  <div class="head-actions">
    <a class="btn btn-sm" href="products.php">Manage catalogue</a>
    <a class="btn btn-dark btn-sm" href="orders.php">View orders</a>
  </div>
</div>

<div class="stat-grid">
  <div class="stat">
    <p class="stat-label">Total sales</p>
    <p class="stat-value"><?= money($totalSales) ?></p>
    <p class="stat-note">Excluding cancelled</p>
  </div>
  <div class="stat">
    <p class="stat-label">Orders</p>
    <p class="stat-value"><?= $totalOrders ?></p>
    <p class="stat-note">All statuses</p>
  </div>
  <div class="stat">
    <p class="stat-label">Products</p>
    <p class="stat-value"><?= $totalProducts ?></p>
    <p class="stat-note">In the catalogue</p>
  </div>
  <div class="stat">
    <p class="stat-label">Customers</p>
    <p class="stat-value"><?= $totalCustomers ?></p>
    <p class="stat-note">Registered accounts</p>
  </div>
</div>

<div class="grid-eq">
  <section class="card">
    <h2>Needs attention</h2>
    <p class="mono muted" style="margin:-8px 0 14px">Low stock &mdash; 3 or fewer</p>
    <?php if (!$lowStock): ?>
      <p class="muted" style="margin:0">Nothing low on stock.</p>
    <?php else: ?>
      <ul class="attention-list">
        <?php foreach ($lowStock as $p): ?>
          <li>
            <span><?= e($p['name']) ?></span>
            <span class="count"><?= (int) $p['stock'] === 0 ? 'Out of stock' : (int) $p['stock'] . ' left' ?></span>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </section>

  <section class="card">
    <h2>Recent orders</h2>
    <div class="table-wrap">
      <table class="recent-orders">
        <thead>
          <tr><th>#</th><th>Customer</th><th>Status</th><th class="num">Total</th></tr>
        </thead>
        <tbody>
          <?php if (!$recentOrders): ?>
            <tr class="empty-row"><td colspan="4">No orders yet.</td></tr>
          <?php endif; ?>
          <?php foreach ($recentOrders as $o): ?>
            <tr>
              <td class="mono">#<?= (int) $o['id'] ?></td>
              <td><?= e($o['customer_name'] ?? 'Guest') ?></td>
              <td><span class="badge status-<?= e((string) $o['status']) ?>"><?= e(ucfirst($o['status'])) ?></span></td>
              <td class="num"><?= money($o['total']) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </section>
</div>

<?php require __DIR__ . '/partials/footer.php'; ?>
