<?php
require __DIR__ . '/inc/bootstrap.php';
require __DIR__ . '/inc/db.php';
require __DIR__ . '/inc/functions.php';
$db = get_db();
$active = 'products';
$pageTitle = 'Products';

$categories = $db->query("SELECT * FROM categories ORDER BY name")->fetchAll();
$catId = (int) ($_GET['category'] ?? 0);
$q = trim((string) ($_GET['q'] ?? ''));

$sql = "SELECT * FROM products WHERE 1=1";
$params = [];
if ($catId > 0) { $sql .= " AND category_id = ?"; $params[] = $catId; }
if ($q !== '') { $sql .= " AND name LIKE ?"; $params[] = "%$q%"; }
$sql .= " ORDER BY id";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

require __DIR__ . '/partials/header.php';
?>

<section class="section">
  <div class="container">
    <div class="section-heading">
      <div><p class="eyebrow">THE COLLECTION</p><h2>All products</h2></div>
    </div>

    <form method="get" style="display:flex;gap:10px;margin-bottom:28px;flex-wrap:wrap">
      <input type="text" name="q" value="<?= e($q) ?>" placeholder="Search products" style="padding:10px;border:1px solid #ccc;flex:1;min-width:200px">
      <select name="category" style="padding:10px;border:1px solid #ccc">
        <option value="">All categories</option>
        <?php foreach ($categories as $c): ?>
          <option value="<?= $c['id'] ?>" <?= (string)$catId === (string)$c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
        <?php endforeach; ?>
      </select>
      <button class="btn btn-dark" type="submit">Filter</button>
    </form>

    <?php if (!$products): ?>
      <p>No products match that search.</p>
    <?php endif; ?>

    <div class="product-grid">
      <?php foreach ($products as $p): ?>
        <div class="product-card">
          <a href="product.php?id=<?= $p['id'] ?>">
            <div class="product-image tone-<?= $p['tone'] ?>"><span class="letter"><?= e($p['letter']) ?></span></div>
          </a>
          <div class="product-info">
            <h3><a href="product.php?id=<?= $p['id'] ?>"><?= e($p['name']) ?></a></h3>
            <div class="product-meta"><span><?= money($p['price']) ?></span><span><?= $p['stock'] > 0 ? 'In stock' : 'Sold out' ?></span></div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<?php require __DIR__ . '/partials/footer.php'; ?>
