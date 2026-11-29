<?php
require __DIR__ . '/../inc/bootstrap.php';
require __DIR__ . '/../inc/db.php';
require __DIR__ . '/../inc/functions.php';
$db = get_db();
require_admin_login($db);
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

<div class="table-wrap">
  <table>
    <thead>
      <tr><th>Name</th><th>Email</th><th>Phone</th><th>City</th><th class="num">Orders</th><th class="num">Total spent</th></tr>
    </thead>
    <tbody>
      <?php if (!$customers): ?>
        <tr class="empty-row"><td colspan="6">No customers yet. New signups will appear here.</td></tr>
      <?php endif; ?>
      <?php foreach ($customers as $c): ?>
        <tr>
          <td><?= e($c['name']) ?></td>
          <td><?= e($c['email']) ?></td>
          <td><?= e($c['phone'] ?? '—') ?></td>
          <td><?= e($c['city'] ?? '—') ?></td>
          <td class="num"><?= (int) $c['order_count'] ?></td>
          <td class="num"><?= money($c['total_spent']) ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<?php require __DIR__ . '/partials/footer.php'; ?>
