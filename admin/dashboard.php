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
  <div><p class="eyebrow">OVERVIEW</p><h1>Dashboard</h1></div>
</div>

<div style="display:grid;grid-template-columns:repeat(4,1fr);gap:16px;margin:20px 0">
  <div style="border:1px solid #e3e1da;padding:18px"><p style="color:#888;font-size:13px">Total sales</p><p style="font-size:24px;font-weight:700"><?= money($totalSales) ?></p></div>
  <div style="border:1px solid #e3e1da;padding:18px"><p style="color:#888;font-size:13px">Orders</p><p style="font-size:24px;font-weight:700"><?= $totalOrders ?></p></div>
  <div style="border:1px solid #e3e1da;padding:18px"><p style="color:#888;font-size:13px">Products</p><p style="font-size:24px;font-weight:700"><?= $totalProducts ?></p></div>
  <div style="border:1px solid #e3e1da;padding:18px"><p style="color:#888;font-size:13px">Customers</p><p style="font-size:24px;font-weight:700"><?= $totalCustomers ?></p></div>
</div>
<p class="muted" style="font-size:12px;margin:-10px 0 24px">Sales exclude cancelled orders; the order count includes every order, cancelled or not.</p>

<h3>Needs attention (low stock)</h3>
<?php if (!$lowStock): ?><p style="color:#888">Nothing low on stock.</p><?php endif; ?>
<ul>
  <?php foreach ($lowStock as $p): ?>
    <li><?= e($p['name']) ?> &mdash; <?= $p['stock'] ?> left</li>
  <?php endforeach; ?>
</ul>

<h3>Recent orders</h3>
<div class="table-wrap">
  <table>
    <thead>
      <tr><th>#</th><th>Customer</th><th>Status</th><th class="num">Total</th></tr>
    </thead>
    <tbody>
      <?php if (!$recentOrders): ?>
        <tr class="empty-row"><td colspan="4">No orders yet.</td></tr>
      <?php endif; ?>
      <?php foreach ($recentOrders as $o): ?>
        <tr>
          <td>#<?= (int) $o['id'] ?></td>
          <td><?= e($o['customer_name'] ?? 'Guest') ?></td>
          <td><?= e(ucfirst($o['status'])) ?></td>
          <td class="num"><?= money($o['total']) ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<?php require __DIR__ . '/partials/footer.php'; ?>
