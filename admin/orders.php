<?php
session_start();
require __DIR__ . '/../inc/db.php';
require __DIR__ . '/../inc/functions.php';
$db = get_db();
require_admin_login();
$admin = current_admin($db);
$active = 'orders';
$pageTitle = 'Orders';
$flash = '';
$error = '';
$statuses = ['pending', 'processing', 'shipped', 'delivered', 'cancelled'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)$_POST['id'];
    $newStatus = $_POST['status'];
    $stmt = $db->prepare("SELECT * FROM orders WHERE id = ?");
    $stmt->execute([$id]);
    $order = $stmt->fetch();

    if ($order) {
        $items = $db->prepare("SELECT * FROM order_items WHERE order_id = ?");
        $items->execute([$id]);
        $items = $items->fetchAll();

        if ($newStatus === 'cancelled' && $order['status'] !== 'cancelled') {
            // Put stock back.
            $upd = $db->prepare("UPDATE products SET stock = stock + ? WHERE id = ?");
            foreach ($items as $it) $upd->execute([$it['quantity'], $it['product_id']]);
            $db->prepare("UPDATE orders SET status = ? WHERE id = ?")->execute([$newStatus, $id]);
            $flash = 'Order cancelled, stock restored.';
        } elseif ($order['status'] === 'cancelled' && $newStatus !== 'cancelled') {
            // Reopening: make sure stock is still there.
            $ok = true;
            foreach ($items as $it) {
                $stmt2 = $db->prepare("SELECT stock FROM products WHERE id = ?");
                $stmt2->execute([$it['product_id']]);
                if ((int)$stmt2->fetchColumn() < $it['quantity']) { $ok = false; break; }
            }
            if ($ok) {
                $upd = $db->prepare("UPDATE products SET stock = stock - ? WHERE id = ?");
                foreach ($items as $it) $upd->execute([$it['quantity'], $it['product_id']]);
                $db->prepare("UPDATE orders SET status = ? WHERE id = ?")->execute([$newStatus, $id]);
                $flash = 'Order reopened.';
            } else {
                $error = "Can't reopen, stock for one of the items is no longer available.";
            }
        } else {
            $db->prepare("UPDATE orders SET status = ? WHERE id = ?")->execute([$newStatus, $id]);
            $flash = 'Order status updated.';
        }
    }
}

$orders = $db->query("SELECT o.*, c.name AS customer_name FROM orders o LEFT JOIN customers c ON c.id = o.customer_id ORDER BY o.id DESC")->fetchAll();

require __DIR__ . '/partials/header.php';
?>

<div class="page-head"><div><p class="eyebrow">FULFILLMENT</p><h1>Orders</h1></div></div>
<?php if ($error): ?><p style="color:#c33"><?= e($error) ?></p><?php endif; ?>

<table style="width:100%;border-collapse:collapse">
  <tr style="text-align:left;border-bottom:1px solid #ddd"><th>#</th><th>Customer</th><th>Total</th><th>Placed</th><th>Status</th></tr>
  <?php foreach ($orders as $o): ?>
    <tr style="border-bottom:1px solid #eee">
      <td style="padding:8px 0"><?= $o['id'] ?></td>
      <td><?= e($o['customer_name'] ?? 'Guest') ?></td>
      <td><?= money($o['total']) ?></td>
      <td><?= e($o['created_at']) ?></td>
      <td>
        <form method="post" style="display:flex;gap:6px">
          <input type="hidden" name="id" value="<?= $o['id'] ?>">
          <select name="status" onchange="this.form.submit()">
            <?php foreach ($statuses as $s): ?>
              <option value="<?= $s ?>" <?= $o['status'] === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option>
            <?php endforeach; ?>
          </select>
        </form>
      </td>
    </tr>
  <?php endforeach; ?>
</table>

<?php require __DIR__ . '/partials/footer.php'; ?>
