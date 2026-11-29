<?php
session_start();
require __DIR__ . '/../inc/db.php';
require __DIR__ . '/../inc/functions.php';
$db = get_db();
require_admin_login();
$admin = current_admin($db);
$active = 'customers';
$pageTitle = 'Customers';

$customers = $db->query("
    SELECT c.*, COUNT(o.id) AS order_count, COALESCE(SUM(o.total),0) AS total_spent
    FROM customers c
    LEFT JOIN orders o ON o.customer_id = c.id AND o.status != 'cancelled'
    GROUP BY c.id ORDER BY c.id DESC
")->fetchAll();

require __DIR__ . '/partials/header.php';
?>

<div class="page-head"><div><p class="eyebrow">PEOPLE</p><h1>Customers</h1></div></div>

<table style="width:100%;border-collapse:collapse">
  <tr style="text-align:left;border-bottom:1px solid #ddd"><th>Name</th><th>Email</th><th>City</th><th>Orders</th><th>Total spent</th></tr>
  <?php foreach ($customers as $c): ?>
    <tr style="border-bottom:1px solid #eee">
      <td style="padding:8px 0"><?= e($c['name']) ?></td>
      <td><?= e($c['email']) ?></td>
      <td><?= e($c['city'] ?? '—') ?></td>
      <td><?= $c['order_count'] ?></td>
      <td><?= money($c['total_spent']) ?></td>
    </tr>
  <?php endforeach; ?>
</table>

<?php require __DIR__ . '/partials/footer.php'; ?>
