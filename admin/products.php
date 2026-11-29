<?php
session_start();
require __DIR__ . '/../inc/db.php';
require __DIR__ . '/../inc/functions.php';
$db = get_db();
require_admin_login();
$admin = current_admin($db);
$active = 'products';
$pageTitle = 'Products';
$flash = '';

$categories = $db->query("SELECT * FROM categories ORDER BY name")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'save') {
        $id = (int)($_POST['id'] ?? 0);
        $name = trim($_POST['name'] ?? '');
        $desc = trim($_POST['description'] ?? '');
        $price = (float)($_POST['price'] ?? 0);
        $stock = (int)($_POST['stock'] ?? 0);
        $catId = $_POST['category_id'] ?: null;
        $letter = strtoupper(substr($name, 0, 1)) ?: 'N';
        $tone = (($id ?: rand(1, 8)) % 8) + 1;

        if ($id) {
            $stmt = $db->prepare("UPDATE products SET name=?, description=?, price=?, stock=?, category_id=? WHERE id=?");
            $stmt->execute([$name, $desc, $price, $stock, $catId, $id]);
            $flash = 'Product updated.';
        } else {
            $stmt = $db->prepare("INSERT INTO products (name, description, price, stock, category_id, letter, tone) VALUES (?,?,?,?,?,?,?)");
            $stmt->execute([$name, $desc, $price, $stock, $catId, $letter, $tone]);
            $flash = 'Product added.';
        }
    } elseif ($action === 'delete') {
        $db->prepare("DELETE FROM products WHERE id = ?")->execute([(int)$_POST['id']]);
        $flash = 'Product deleted.';
    } elseif ($action === 'adjust_stock') {
        $id = (int)$_POST['id'];
        $delta = (int)$_POST['delta'];
        $db->prepare("UPDATE products SET stock = MAX(0, stock + ?) WHERE id = ?")->execute([$delta, $id]);
        $flash = 'Stock updated.';
    }
}

$products = $db->query("SELECT p.*, c.name AS category_name FROM products p LEFT JOIN categories c ON c.id = p.category_id ORDER BY p.id DESC")->fetchAll();
$editId = (int)($_GET['edit'] ?? 0);
$editing = null;
if ($editId) {
    $stmt = $db->prepare("SELECT * FROM products WHERE id = ?");
    $stmt->execute([$editId]);
    $editing = $stmt->fetch();
}

require __DIR__ . '/partials/header.php';
?>

<div class="page-head"><div><p class="eyebrow">CATALOG</p><h1>Products</h1></div></div>

<h3><?= $editing ? 'Edit product' : 'Add product' ?></h3>
<form method="post" style="display:grid;grid-template-columns:repeat(3,1fr);gap:10px;max-width:800px;margin-bottom:30px">
  <input type="hidden" name="action" value="save">
  <input type="hidden" name="id" value="<?= $editing['id'] ?? '' ?>">
  <input name="name" placeholder="Name" value="<?= e($editing['name'] ?? '') ?>" required style="padding:10px;border:1px solid #ccc">
  <input name="price" type="number" step="0.01" placeholder="Price" value="<?= e($editing['price'] ?? '') ?>" required style="padding:10px;border:1px solid #ccc">
  <input name="stock" type="number" placeholder="Stock" value="<?= e($editing['stock'] ?? 0) ?>" required style="padding:10px;border:1px solid #ccc">
  <select name="category_id" style="padding:10px;border:1px solid #ccc">
    <option value="">No category</option>
    <?php foreach ($categories as $c): ?>
      <option value="<?= $c['id'] ?>" <?= (($editing['category_id'] ?? null) == $c['id']) ? 'selected' : '' ?>><?= e($c['name']) ?></option>
    <?php endforeach; ?>
  </select>
  <input name="description" placeholder="Description" value="<?= e($editing['description'] ?? '') ?>" style="padding:10px;border:1px solid #ccc;grid-column:span 2">
  <button class="btn" type="submit"><?= $editing ? 'Save changes' : 'Add product' ?></button>
</form>

<table style="width:100%;border-collapse:collapse">
  <tr style="text-align:left;border-bottom:1px solid #ddd"><th>Name</th><th>Category</th><th>Price</th><th>Stock</th><th></th></tr>
  <?php foreach ($products as $p): ?>
    <tr style="border-bottom:1px solid #eee">
      <td style="padding:8px 0"><?= e($p['name']) ?></td>
      <td><?= e($p['category_name'] ?? '—') ?></td>
      <td><?= money($p['price']) ?></td>
      <td>
        <?= $p['stock'] ?>
        <form method="post" style="display:inline">
          <input type="hidden" name="action" value="adjust_stock">
          <input type="hidden" name="id" value="<?= $p['id'] ?>">
          <button class="mini-btn" name="delta" value="-1" style="padding:2px 6px">-</button>
          <button class="mini-btn" name="delta" value="1" style="padding:2px 6px">+</button>
        </form>
        <?php if ($p['stock'] == 0): ?><span style="color:#c33"> out of stock</span><?php elseif ($p['stock'] <= 3): ?><span style="color:#b80"> low</span><?php endif; ?>
      </td>
      <td>
        <a href="products.php?edit=<?= $p['id'] ?>">Edit</a>
        &nbsp;
        <form method="post" style="display:inline" onsubmit="return confirm('Delete this product?')">
          <input type="hidden" name="action" value="delete">
          <input type="hidden" name="id" value="<?= $p['id'] ?>">
          <button class="mini-btn" type="submit">Delete</button>
        </form>
      </td>
    </tr>
  <?php endforeach; ?>
</table>

<?php require __DIR__ . '/partials/footer.php'; ?>
