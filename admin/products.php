<?php
require __DIR__ . '/../inc/bootstrap.php';
require __DIR__ . '/../inc/db.php';
require __DIR__ . '/../inc/functions.php';
$db = get_db();
require_admin_login($db);
$admin = current_admin($db);
$active = 'products';
$pageTitle = 'Products';
$error = '';

$categories = $db->query("SELECT * FROM categories ORDER BY name")->fetchAll();

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    csrf_verify();
    $action = (string) ($_POST['action'] ?? '');

    try {
        if ($action === 'save') {
            $id = (int) ($_POST['id'] ?? 0);
            $name = trim((string) ($_POST['name'] ?? ''));
            $desc = trim((string) ($_POST['description'] ?? ''));
            $priceRaw = trim((string) ($_POST['price'] ?? ''));
            $stockRaw = trim((string) ($_POST['stock'] ?? ''));
            $catId = ($_POST['category_id'] ?? '') === '' ? null : (int) $_POST['category_id'];

            if ($name === '' || text_length($name) > 120) {
                throw new UserFacingException('Please enter a product name (120 characters max).');
            }
            if (text_length($desc) > 2000) {
                throw new UserFacingException('Description is too long (2000 characters max).');
            }
            if ($priceRaw === '' || !is_numeric($priceRaw) || (float) $priceRaw < 0) {
                throw new UserFacingException('Price must be a number of 0 or more.');
            }
            $price = round((float) $priceRaw, 2);
            if ($price > 100000000) {
                throw new UserFacingException('Price is too large.');
            }
            if ($stockRaw === '' || !preg_match('/^\d+$/', $stockRaw)) {
                throw new UserFacingException('Stock must be a whole number of 0 or more.');
            }
            $stock = (int) $stockRaw;

            if ($catId !== null) {
                $chk = $db->prepare("SELECT COUNT(*) FROM categories WHERE id = ?");
                $chk->execute([$catId]);
                if ((int) $chk->fetchColumn() === 0) $catId = null;
            }

            $letter = first_letter($name);

            $existing = null;
            if ($id > 0) {
                $find = $db->prepare("SELECT * FROM products WHERE id = ?");
                $find->execute([$id]);
                $existing = $find->fetch() ?: null;
                if (!$existing) {
                    throw new UserFacingException('That product no longer exists.');
                }
            }

            // Validate and store a new upload before touching the database.
            $upload = $_FILES['image'] ?? null;
            $storedImage = null;
            if (is_array($upload) && (int) ($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                $storedImage = store_product_image($upload);
            }

            $image = $existing['image'] ?? null;
            if ($storedImage !== null) {
                $image = $storedImage;
            } elseif (!empty($_POST['remove_image'])) {
                $image = null;
            }

            try {
                if ($id > 0) {
                    $stmt = $db->prepare("UPDATE products SET name=?, description=?, price=?, stock=?, category_id=?, letter=?, image=? WHERE id=?");
                    $stmt->execute([$name, $desc, $price, $stock, $catId, $letter, $image, $id]);
                    set_flash('Product updated.');
                } else {
                    $tone = random_int(1, 8);
                    $stmt = $db->prepare("INSERT INTO products (name, description, price, stock, category_id, letter, tone, image) VALUES (?,?,?,?,?,?,?,?)");
                    $stmt->execute([$name, $desc, $price, $stock, $catId, $letter, $tone, $image]);
                    set_flash('Product added.');
                }
            } catch (Throwable $ex) {
                // Never leave an orphan file behind when the row was not saved.
                if ($storedImage !== null) {
                    delete_product_image($storedImage);
                }
                throw $ex;
            }

            if ($existing && !empty($existing['image']) && $existing['image'] !== $image) {
                delete_product_image($existing['image']);
            }
            redirect('products.php');
        } elseif ($action === 'delete') {
            $id = (int) ($_POST['id'] ?? 0);
            if ($id > 0) {
                $find = $db->prepare("SELECT image FROM products WHERE id = ?");
                $find->execute([$id]);
                $image = $find->fetchColumn();
                $db->prepare("DELETE FROM products WHERE id = ?")->execute([$id]);
                if (is_string($image)) {
                    delete_product_image($image);
                }
                set_flash('Product deleted.');
            }
            redirect('products.php');
        } elseif ($action === 'adjust_stock') {
            $id = (int) ($_POST['id'] ?? 0);
            $delta = (int) ($_POST['delta'] ?? 0);
            if ($id > 0 && in_array($delta, [-1, 1], true)) {
                $db->prepare("UPDATE products SET stock = MAX(0, stock + ?) WHERE id = ?")->execute([$delta, $id]);
                set_flash('Stock updated.');
            }
            redirect('products.php');
        }
        redirect('products.php');
    } catch (UserFacingException $ex) {
        $error = $ex->getMessage();
    } catch (Throwable $ex) {
        error_log('[NOVA] Product save failed: ' . $ex->getMessage());
        $error = 'Could not save the product. Please try again.';
    }
}

// ---------- filtered, paginated product list ----------
$q = trim((string) ($_GET['q'] ?? ''));
$catFilter = (int) ($_GET['category'] ?? 0);
$stockFilter = (string) ($_GET['stock'] ?? '');
if (!in_array($stockFilter, ['low', 'out'], true)) {
    $stockFilter = '';
}
$pageRequest = query_int($_GET['page'] ?? 1);

$where = [];
$params = [];
if ($q !== '') {
    $where[] = '(p.name LIKE ? OR p.description LIKE ? OR c.name LIKE ?)';
    $like = '%' . $q . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}
if ($catFilter > 0) {
    $where[] = 'p.category_id = ?';
    $params[] = $catFilter;
}
if ($stockFilter === 'low') {
    $where[] = 'p.stock <= 3';
} elseif ($stockFilter === 'out') {
    $where[] = 'p.stock = 0';
}
$whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';

$countStmt = $db->prepare("SELECT COUNT(*) FROM products p LEFT JOIN categories c ON c.id = p.category_id" . $whereSql);
$countStmt->execute($params);
$pager = pagination((int) $countStmt->fetchColumn(), 20, $pageRequest);

$listStmt = $db->prepare("
    SELECT p.*, c.name AS category_name
    FROM products p
    LEFT JOIN categories c ON c.id = p.category_id
    " . $whereSql . "
    ORDER BY p.id DESC
    LIMIT " . (int) $pager['per_page'] . " OFFSET " . (int) $pager['offset']);
$listStmt->execute($params);
$products = $listStmt->fetchAll();
$editId = (int) ($_GET['edit'] ?? 0);
$editing = null;
if ($editId > 0) {
    $stmt = $db->prepare("SELECT * FROM products WHERE id = ?");
    $stmt->execute([$editId]);
    $editing = $stmt->fetch() ?: null;
}

$form = [
    'id' => $editing['id'] ?? 0,
    'name' => $editing['name'] ?? '',
    'description' => $editing['description'] ?? '',
    'price' => $editing['price'] ?? '',
    'stock' => $editing['stock'] ?? 0,
    'category_id' => $editing['category_id'] ?? null,
];

if ($error !== '' && ($_POST['action'] ?? '') === 'save') {
    $form = [
        'id' => (int) ($_POST['id'] ?? 0),
        'name' => trim((string) ($_POST['name'] ?? '')),
        'description' => trim((string) ($_POST['description'] ?? '')),
        'price' => trim((string) ($_POST['price'] ?? '')),
        'stock' => trim((string) ($_POST['stock'] ?? '')),
        'category_id' => ($_POST['category_id'] ?? '') === '' ? null : (int) $_POST['category_id'],
    ];
}

// The image shown in the form is whatever the database currently holds.
$form['image'] = $editing['image'] ?? null;

require __DIR__ . '/partials/header.php';
?>

<div class="page-head"><div><p class="eyebrow">CATALOG</p><h1>Products</h1></div></div>

<h3><?= $form['id'] ? 'Edit product' : 'Add product' ?></h3>
<form method="post" enctype="multipart/form-data" class="form-grid" style="max-width:800px;margin-bottom:30px">
  <?= csrf_field() ?>
  <input type="hidden" name="action" value="save">
  <input type="hidden" name="id" value="<?= (int) $form['id'] ?>">
  <label class="field">Name
    <input name="name" value="<?= e($form['name']) ?>" required maxlength="120">
  </label>
  <label class="field">Price
    <input name="price" type="number" step="0.01" min="0" value="<?= e($form['price']) ?>" required>
  </label>
  <label class="field">Stock
    <input name="stock" type="number" min="0" step="1" value="<?= e($form['stock']) ?>" required>
  </label>
  <label class="field">Category
    <select name="category_id">
      <option value="">No category</option>
      <?php foreach ($categories as $c): ?>
        <option value="<?= (int) $c['id'] ?>" <?= ((string) ($form['category_id'] ?? '') === (string) $c['id']) ? 'selected' : '' ?>><?= e($c['name']) ?></option>
      <?php endforeach; ?>
    </select>
  </label>
  <label class="field full">Description
    <input name="description" value="<?= e($form['description']) ?>" maxlength="2000">
  </label>
  <?php $currentImage = product_image_path($form['image'] ?? null); ?>
  <?php if ($currentImage): ?>
    <div class="full">
      <div class="img-preview">
        <span class="thumb"><img src="../<?= e($currentImage) ?>" alt="Current product image"></span>
        <label class="check-row"><input type="checkbox" name="remove_image" value="1"> Remove this image</label>
      </div>
    </div>
  <?php endif; ?>
  <label class="field full">Image (JPEG, PNG or WebP, max 2 MB)
    <input type="file" name="image" accept="image/jpeg,image/png,image/webp">
  </label>
  <div class="full"><button class="btn" type="submit"><?= $form['id'] ? 'Save changes' : 'Add product' ?></button></div>
</form>

<form method="get" class="filters">
  <label class="grow">Search
      <input name="q" value="<?= e($q) ?>" placeholder="Name, description or category">
    </label>
    <label>Category
      <select name="category">
        <option value="">All categories</option>
        <?php foreach ($categories as $c): ?>
          <option value="<?= (int) $c['id'] ?>" <?= $catFilter === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <label>Stock
      <select name="stock">
        <option value="">Any stock</option>
        <option value="low" <?= $stockFilter === 'low' ? 'selected' : '' ?>>Low (3 or fewer)</option>
        <option value="out" <?= $stockFilter === 'out' ? 'selected' : '' ?>>Out of stock</option>
      </select>
    </label>
    <button class="btn btn-sm" type="submit">Filter</button>
    <?php if ($q !== '' || $catFilter > 0 || $stockFilter !== ''): ?><a href="products.php" style="font-size:13px">Clear</a><?php endif; ?>
  </form>

<div class="table-wrap">
  <table>
    <thead>
      <tr><th>Name</th><th>Category</th><th class="num">Price</th><th>Stock</th><th></th></tr>
    </thead>
    <tbody>
      <?php if (!$products): ?>
        <tr class="empty-row"><td colspan="5"><?= ($q !== '' || $catFilter > 0 || $stockFilter !== '') ? 'No products match those filters.' : 'No products yet. Add your first product above.' ?></td></tr>
      <?php endif; ?>
      <?php foreach ($products as $p): ?>
        <tr>
          <td>
            <div style="display:flex;align-items:center;gap:10px">
              <?php $thumb = product_image_path($p['image'] ?? null); ?>
              <?php if ($thumb): ?><span class="thumb"><img src="../<?= e($thumb) ?>" alt=""></span><?php endif; ?>
              <span><?= e($p['name']) ?></span>
            </div>
          </td>
          <td><?= e($p['category_name'] ?? '—') ?></td>
          <td class="num"><?= money($p['price']) ?></td>
          <td>
            <?= (int) $p['stock'] ?>
            <form method="post" class="stock-ctl">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="adjust_stock">
              <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
              <button name="delta" value="-1" aria-label="Decrease stock" <?= $p['stock'] <= 0 ? 'disabled' : '' ?>>-</button>
              <button name="delta" value="1" aria-label="Increase stock">+</button>
            </form>
            <?php if ($p['stock'] == 0): ?><span style="color:#c33"> out of stock</span><?php elseif ($p['stock'] <= 3): ?><span style="color:#b80"> low</span><?php endif; ?>
          </td>
          <td>
            <div class="row-actions">
              <a href="products.php?edit=<?= (int) $p['id'] ?>">Edit</a>
              <form method="post" onsubmit="return confirm('Delete this product?')">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
                <button class="mini-btn" type="submit">Delete</button>
              </form>
            </div>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<?php require __DIR__ . '/partials/pagination.php'; ?>

<?php require __DIR__ . '/partials/footer.php'; ?>
