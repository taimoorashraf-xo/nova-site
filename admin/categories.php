<?php
require __DIR__ . '/../inc/bootstrap.php';
require __DIR__ . '/../inc/db.php';
require __DIR__ . '/../inc/functions.php';
$db = get_db();
require_admin_login($db);
$admin = current_admin($db);
$active = 'categories';
$pageTitle = 'Categories';
$error = '';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    csrf_verify();
    $action = (string) ($_POST['action'] ?? '');

    try {
        if ($action === 'save') {
            $id = (int) ($_POST['id'] ?? 0);
            $name = trim((string) ($_POST['name'] ?? ''));

            if ($name === '' || text_length($name) > 120) {
                throw new UserFacingException('Please enter a category name (120 characters max).');
            }

            $slug = strtolower(preg_replace('/[^a-z0-9]+/i', '-', $name));
            $slug = trim($slug, '-');
            if ($slug === '') {
                throw new UserFacingException('Category names must contain at least one letter or number.');
            }

            $dup = $db->prepare("SELECT id FROM categories WHERE slug = ? AND id != ?");
            $dup->execute([$slug, $id]);
            if ($dup->fetch()) {
                throw new UserFacingException('A category with a similar name already exists.');
            }

            if ($id > 0) {
                $db->prepare("UPDATE categories SET name=?, slug=? WHERE id=?")->execute([$name, $slug, $id]);
                set_flash('Category updated.');
            } else {
                $db->prepare("INSERT INTO categories (name, slug) VALUES (?,?)")->execute([$name, $slug]);
                set_flash('Category added.');
            }
            redirect('categories.php');
        } elseif ($action === 'delete') {
            $id = (int) ($_POST['id'] ?? 0);
            if ($id <= 0) {
                throw new UserFacingException('Category not found.');
            }
            $stmt = $db->prepare("SELECT COUNT(*) FROM products WHERE category_id = ?");
            $stmt->execute([$id]);
            $productCount = (int) $stmt->fetchColumn();
            if ($productCount > 0) {
                throw new UserFacingException("Can't delete this category, it still has $productCount product(s) in it.");
            }
            $db->prepare("DELETE FROM categories WHERE id = ?")->execute([$id]);
            set_flash('Category deleted.');
            redirect('categories.php');
        }
        redirect('categories.php');
    } catch (UserFacingException $ex) {
        $error = $ex->getMessage();
    } catch (Throwable $ex) {
        error_log('[NOVA] Category save failed: ' . $ex->getMessage());
        $error = 'Could not save the category. Please try again.';
    }
}

$categories = $db->query("SELECT c.*, (SELECT COUNT(*) FROM products p WHERE p.category_id = c.id) AS product_count FROM categories c ORDER BY c.name")->fetchAll();
$editId = (int) ($_GET['edit'] ?? 0);
$editing = null;
if ($editId > 0) {
    $stmt = $db->prepare("SELECT * FROM categories WHERE id = ?");
    $stmt->execute([$editId]);
    $editing = $stmt->fetch() ?: null;
}

$form = [
    'id' => $editing['id'] ?? 0,
    'name' => $editing['name'] ?? '',
];
if ($error !== '' && ($_POST['action'] ?? '') === 'save') {
    $form = [
        'id' => (int) ($_POST['id'] ?? 0),
        'name' => trim((string) ($_POST['name'] ?? '')),
    ];
}

require __DIR__ . '/partials/header.php';
?>

<div class="page-head"><div><p class="eyebrow">Catalogue / 04</p><h1>Categories</h1></div><div class="head-actions"><a class="btn btn-sm" href="products.php">Manage products</a></div></div>

<form method="post" class="filters" style="max-width:560px">
  <?= csrf_field() ?>
  <input type="hidden" name="action" value="save">
  <input type="hidden" name="id" value="<?= (int) $form['id'] ?>">
  <label class="grow">Category name
    <input name="name" placeholder="e.g. Knitwear" value="<?= e($form['name']) ?>" required maxlength="120">
  </label>
  <button class="btn btn-sm" type="submit"><?= $form['id'] ? 'Save' : 'Add category' ?></button>
</form>

<div class="table-wrap">
  <table>
    <thead>
      <tr><th>Name</th><th class="num">Products</th><th></th></tr>
    </thead>
    <tbody>
      <?php if (!$categories): ?>
        <tr class="empty-row"><td colspan="3">No categories yet. Add your first category above.</td></tr>
      <?php endif; ?>
      <?php foreach ($categories as $c): ?>
        <tr>
          <td><?= e($c['name']) ?></td>
          <td class="num"><?= (int) $c['product_count'] ?></td>
          <td>
            <div class="row-actions">
              <a href="categories.php?edit=<?= (int) $c['id'] ?>">Edit</a>
              <form method="post" data-confirm="Delete this category?">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
                <button class="mini-btn" type="submit">Delete</button>
              </form>
            </div>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<?php require __DIR__ . '/partials/footer.php'; ?>
