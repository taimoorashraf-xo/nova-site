<?php
session_start();
require __DIR__ . '/../inc/db.php';
require __DIR__ . '/../inc/functions.php';
$db = get_db();
require_admin_login();
$admin = current_admin($db);
$active = 'categories';
$pageTitle = 'Categories';
$flash = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'save') {
        $id = (int)($_POST['id'] ?? 0);
        $name = trim($_POST['name'] ?? '');
        $slug = strtolower(preg_replace('/[^a-z0-9]+/i', '-', $name));
        if ($id) {
            $db->prepare("UPDATE categories SET name=?, slug=? WHERE id=?")->execute([$name, $slug, $id]);
            $flash = 'Category updated (products keep the new name automatically).';
        } else {
            $db->prepare("INSERT INTO categories (name, slug) VALUES (?,?)")->execute([$name, $slug]);
            $flash = 'Category added.';
        }
    } elseif ($action === 'delete') {
        $id = (int)$_POST['id'];
        $stmt = $db->prepare("SELECT COUNT(*) FROM products WHERE category_id = ?");
        $stmt->execute([$id]);
        $productCount = (int)$stmt->fetchColumn();
        if ($productCount > 0) {
            $error = "Can't delete this category, it still has $productCount product(s) in it.";
        } else {
            $db->prepare("DELETE FROM categories WHERE id = ?")->execute([$id]);
            $flash = 'Category deleted.';
        }
    }
}

$categories = $db->query("SELECT c.*, (SELECT COUNT(*) FROM products p WHERE p.category_id = c.id) AS product_count FROM categories c ORDER BY c.name")->fetchAll();
$editId = (int)($_GET['edit'] ?? 0);
$editing = null;
if ($editId) {
    $stmt = $db->prepare("SELECT * FROM categories WHERE id = ?");
    $stmt->execute([$editId]);
    $editing = $stmt->fetch();
}

require __DIR__ . '/partials/header.php';
?>

<div class="page-head"><div><p class="eyebrow">CATALOG</p><h1>Categories</h1></div></div>
<?php if ($error): ?><p style="color:#c33"><?= e($error) ?></p><?php endif; ?>

<form method="post" style="display:flex;gap:10px;max-width:500px;margin-bottom:30px">
  <input type="hidden" name="action" value="save">
  <input type="hidden" name="id" value="<?= $editing['id'] ?? '' ?>">
  <input name="name" placeholder="Category name" value="<?= e($editing['name'] ?? '') ?>" required style="padding:10px;border:1px solid #ccc;flex:1">
  <button class="btn" type="submit"><?= $editing ? 'Save' : 'Add' ?></button>
</form>

<table style="width:100%;border-collapse:collapse">
  <tr style="text-align:left;border-bottom:1px solid #ddd"><th>Name</th><th>Products</th><th></th></tr>
  <?php foreach ($categories as $c): ?>
    <tr style="border-bottom:1px solid #eee">
      <td style="padding:8px 0"><?= e($c['name']) ?></td>
      <td><?= $c['product_count'] ?></td>
      <td>
        <a href="categories.php?edit=<?= $c['id'] ?>">Edit</a>
        &nbsp;
        <form method="post" style="display:inline" onsubmit="return confirm('Delete this category?')">
          <input type="hidden" name="action" value="delete">
          <input type="hidden" name="id" value="<?= $c['id'] ?>">
          <button class="mini-btn" type="submit">Delete</button>
        </form>
      </td>
    </tr>
  <?php endforeach; ?>
</table>

<?php require __DIR__ . '/partials/footer.php'; ?>
