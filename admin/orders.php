<?php
require __DIR__ . '/../inc/bootstrap.php';
require __DIR__ . '/../inc/db.php';
require __DIR__ . '/../inc/functions.php';
$db = get_db();
require_admin_login($db);
$admin = current_admin($db);
$active = 'orders';
$pageTitle = 'Orders';
$statuses = ['pending', 'processing', 'shipped', 'delivered', 'cancelled'];
$statusFilter = (string) ($_GET['status'] ?? '');
if (!in_array($statusFilter, $statuses, true)) {
    $statusFilter = '';
}
$q = trim((string) ($_GET['q'] ?? ''));
$pageRequest = query_int($_GET['page'] ?? 1);

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    csrf_verify();

    $id = (int) ($_POST['id'] ?? 0);
    $newStatus = (string) ($_POST['status'] ?? '');

    try {
        if ($id <= 0) {
            throw new UserFacingException('Order not found.');
        }
        if (!in_array($newStatus, $statuses, true)) {
            throw new UserFacingException('Invalid order status.');
        }

        $db->beginTransaction();

        $stmt = $db->prepare("SELECT * FROM orders WHERE id = ?");
        $stmt->execute([$id]);
        $order = $stmt->fetch();
        if (!$order) {
            throw new UserFacingException('Order not found.');
        }

        $itemsStmt = $db->prepare("SELECT * FROM order_items WHERE order_id = ?");
        $itemsStmt->execute([$id]);
        $items = $itemsStmt->fetchAll();

        if ($newStatus === 'cancelled' && $order['status'] !== 'cancelled') {
            $upd = $db->prepare("UPDATE products SET stock = stock + ? WHERE id = ?");
            foreach ($items as $it) {
                if ($it['product_id'] !== null) {
                    $upd->execute([(int) $it['quantity'], (int) $it['product_id']]);
                }
            }
            $db->prepare("UPDATE orders SET status = ? WHERE id = ?")->execute([$newStatus, $id]);
            $message = 'Order cancelled, stock restored.';
        } elseif ($order['status'] === 'cancelled' && $newStatus !== 'cancelled') {
            $check = $db->prepare("SELECT stock FROM products WHERE id = ?");
            foreach ($items as $it) {
                if ($it['product_id'] === null) continue;
                $check->execute([(int) $it['product_id']]);
                $stock = $check->fetchColumn();
                if ($stock === false || (int) $stock < (int) $it['quantity']) {
                    throw new UserFacingException("Can't reopen, stock for one of the items is no longer available.");
                }
            }

            $upd = $db->prepare("UPDATE products SET stock = stock - ? WHERE id = ? AND stock >= ?");
            foreach ($items as $it) {
                if ($it['product_id'] === null) continue;
                $upd->execute([(int) $it['quantity'], (int) $it['product_id'], (int) $it['quantity']]);
                if ($upd->rowCount() !== 1) {
                    throw new UserFacingException("Can't reopen, stock for one of the items is no longer available.");
                }
            }
            $db->prepare("UPDATE orders SET status = ? WHERE id = ?")->execute([$newStatus, $id]);
            $message = 'Order reopened.';
        } else {
            $db->prepare("UPDATE orders SET status = ? WHERE id = ?")->execute([$newStatus, $id]);
            $message = 'Order status updated.';
        }

        $db->commit();
        set_flash($message);
        redirect('orders.php');
    } catch (UserFacingException $ex) {
        if ($db->inTransaction()) $db->rollBack();
        set_flash($ex->getMessage(), 'error');
        redirect('orders.php');
    } catch (Throwable $ex) {
        if ($db->inTransaction()) $db->rollBack();
        error_log('[NOVA] Order update failed: ' . $ex->getMessage());
        set_flash('Could not update the order. Please try again.', 'error');
        redirect('orders.php');
    }
}

// ---------- filtered, paginated order list ----------
$where = [];
$params = [];
if ($q !== '') {
    $where[] = '(c.name LIKE ? OR c.email LIKE ? OR CAST(o.id AS TEXT) = ?)';
    $like = '%' . $q . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $q;
}
if ($statusFilter !== '') {
    $where[] = 'o.status = ?';
    $params[] = $statusFilter;
}
$whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';

$countStmt = $db->prepare("SELECT COUNT(*) FROM orders o LEFT JOIN customers c ON c.id = o.customer_id" . $whereSql);
$countStmt->execute($params);
$pager = pagination((int) $countStmt->fetchColumn(), 10, $pageRequest);

$listStmt = $db->prepare("
    SELECT o.*, c.name AS customer_name, c.email AS customer_email
    FROM orders o
    LEFT JOIN customers c ON c.id = o.customer_id
    " . $whereSql . "
    ORDER BY o.id DESC
    LIMIT " . (int) $pager['per_page'] . " OFFSET " . (int) $pager['offset']);
$listStmt->execute($params);
$orders = $listStmt->fetchAll();

$orderItems = [];
if ($orders) {
    $ids = array_column($orders, 'id');
    $in = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $db->prepare("SELECT * FROM order_items WHERE order_id IN ($in) ORDER BY id");
    $stmt->execute($ids);
    foreach ($stmt->fetchAll() as $it) {
        $orderItems[(int) $it['order_id']][] = $it;
    }
}

require __DIR__ . '/partials/header.php';
?>

<div class="page-head"><div><p class="eyebrow">Fulfilment / 02</p><h1>Orders</h1></div></div>

<form method="get" class="filters">
  <label class="grow">Search
    <input name="q" value="<?= e($q) ?>" placeholder="Order number, customer name or email">
  </label>
  <label>Status
    <select name="status">
      <option value="">All statuses</option>
      <?php foreach ($statuses as $s): ?>
        <option value="<?= e($s) ?>" <?= $statusFilter === $s ? 'selected' : '' ?>><?= e(ucfirst($s)) ?></option>
      <?php endforeach; ?>
    </select>
  </label>
  <button class="btn btn-sm" type="submit">Search</button>
  <?php if ($q !== '' || $statusFilter !== ''): ?><a href="orders.php" style="font-size:13px">Clear</a><?php endif; ?>
</form>

<?php if (!$orders): ?>
  <div class="card"><p class="muted" style="margin:0">
    <?= ($q !== '' || $statusFilter !== '') ? 'No orders match those filters.' : 'No orders yet. New orders will appear here.' ?>
  </p></div>
<?php endif; ?>

<?php foreach ($orders as $o): ?>
  <?php
    $status = in_array($o['status'], $statuses, true) ? $o['status'] : 'pending';
    $items = $orderItems[(int) $o['id']] ?? [];
    $orderTotal = 0;
    foreach ($items as $it) { $orderTotal += line_total($it['price'], (int) $it['quantity']); }
  ?>
  <div class="card">
    <div style="display:flex;justify-content:space-between;gap:16px;flex-wrap:wrap;align-items:flex-start">
      <div>
        <h2 style="margin-bottom:4px">Order #<?= (int) $o['id'] ?></h2>
        <p class="muted" style="margin:0;font-size:13px">Placed <?= e(format_datetime($o['created_at'])) ?></p>
      </div>
      <div style="text-align:right">
        <span class="badge status-<?= e($status) ?>"><?= e(ucfirst($status)) ?></span>
        <p style="margin:8px 0 0;font-weight:700"><?= money($o['total']) ?></p>
      </div>
    </div>

    <div class="grid-eq" style="margin-top:18px">
      <div>
        <h3 style="font-size:11px;letter-spacing:1px;text-transform:uppercase;color:#74736e;margin-bottom:6px">Customer</h3>
        <p style="margin:0 0 2px"><?= e($o['customer_name'] ?? 'Guest') ?></p>
        <p class="muted" style="margin:0;font-size:13px"><?= e($o['customer_email'] ?? '') ?></p>
        <p class="muted" style="margin:8px 0 0;font-size:13px"><strong>Phone:</strong> <?= e($o['shipping_phone'] ?? '—') ?></p>
        <p class="muted" style="margin:4px 0 0;font-size:13px"><strong>Payment:</strong> <?= e(payment_label($o['payment_method'])) ?></p>
      </div>
      <div>
        <h3 style="font-size:11px;letter-spacing:1px;text-transform:uppercase;color:#74736e;margin-bottom:6px">Shipping address</h3>
        <p style="margin:0"><?= e($o['shipping_name'] ?? '—') ?></p>
        <p class="muted" style="margin:2px 0 0;font-size:13px;line-height:1.5">
          <?= e($o['shipping_address'] ?? '') ?><br>
          <?= e($o['shipping_city'] ?? '') ?>
        </p>
      </div>
    </div>

    <div class="table-wrap" style="margin-top:18px">
      <table>
        <thead>
          <tr><th>Product</th><th class="num">Qty</th><th class="num">Unit price</th><th class="num">Subtotal</th></tr>
        </thead>
        <tbody>
          <?php if (!$items): ?>
            <tr class="empty-row"><td colspan="4">No line items recorded for this order.</td></tr>
          <?php endif; ?>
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

    <form method="post" style="display:flex;gap:10px;align-items:center;flex-wrap:wrap;margin-top:16px">
      <?= csrf_field() ?>
      <input type="hidden" name="id" value="<?= (int) $o['id'] ?>">
      <label for="status-<?= (int) $o['id'] ?>" style="font-size:12px;font-weight:700;text-transform:uppercase;letter-spacing:1px;color:#74736e">Status</label>
      <select id="status-<?= (int) $o['id'] ?>" name="status" class="status-select">
        <?php foreach ($statuses as $s): ?>
          <option value="<?= e($s) ?>" <?= $status === $s ? 'selected' : '' ?>><?= e(ucfirst($s)) ?></option>
        <?php endforeach; ?>
      </select>
      <button class="btn btn-sm" type="submit">Update status</button>
      <span class="muted" style="font-size:13px">Line total: <?= money($orderTotal) ?></span>
    </form>
  </div>
<?php endforeach; ?>

<?php require __DIR__ . '/partials/pagination.php'; ?>

<?php require __DIR__ . '/partials/footer.php'; ?>
