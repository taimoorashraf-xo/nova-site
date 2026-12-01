<?php
require __DIR__ . '/../inc/bootstrap.php';
require __DIR__ . '/../inc/db.php';
require __DIR__ . '/../inc/functions.php';
$db = get_db();
require_admin_login($db);
$admin = current_admin($db);
$active = 'customers';
$pageTitle = 'Customers';

$q = trim((string) ($_GET['q'] ?? ''));
$pageRequest = query_int($_GET['page'] ?? 1);

$where = [];
$params = [];
if ($q !== '') {
    $where[] = '(c.name LIKE ? OR c.email LIKE ? OR c.phone LIKE ? OR c.city LIKE ?)';
    $like = '%' . $q . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}
$whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';

$countStmt = $db->prepare("SELECT COUNT(*) FROM customers c" . $whereSql);
$countStmt->execute($params);
$pager = pagination((int) $countStmt->fetchColumn(), 20, $pageRequest);

$listStmt = $db->prepare("
    SELECT c.*, COUNT(o.id) AS order_count, COALESCE(SUM(o.total),0) AS total_spent
    FROM customers c
    LEFT JOIN orders o ON o.customer_id = c.id AND o.status != 'cancelled'
    " . $whereSql . "
    GROUP BY c.id ORDER BY c.id DESC
    LIMIT " . (int) $pager['per_page'] . " OFFSET " . (int) $pager['offset']);
$listStmt->execute($params);
$customers = $listStmt->fetchAll();

require __DIR__ . '/partials/header.php';
?>

<div class="page-head"><div><p class="eyebrow">People / 05</p><h1>Customers</h1></div></div>

<form method="get" class="filters">
  <label class="grow">Search
    <input name="q" value="<?= e($q) ?>" placeholder="Name, email, phone or city">
  </label>
  <button class="btn btn-sm" type="submit">Search</button>
  <?php if ($q !== ''): ?><a href="customers.php" style="font-size:13px">Clear</a><?php endif; ?>
</form>

<div class="table-wrap">
  <table>
    <thead>
      <tr><th>Name</th><th>Email</th><th>Phone</th><th>City</th><th class="num">Orders</th><th class="num">Total spent</th></tr>
    </thead>
    <tbody>
      <?php if (!$customers): ?>
        <tr class="empty-row"><td colspan="6"><?= $q !== '' ? 'No customers match that search.' : 'No customers yet. New signups will appear here.' ?></td></tr>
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

<?php require __DIR__ . '/partials/pagination.php'; ?>

<?php require __DIR__ . '/partials/footer.php'; ?>
