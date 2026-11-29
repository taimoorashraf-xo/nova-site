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
$sort = (string) ($_GET['sort'] ?? '');

// Search covers the product name, its description and its category name.
$sql = "SELECT p.* FROM products p LEFT JOIN categories c ON c.id = p.category_id WHERE 1=1";
$params = [];
if ($catId > 0) {
    $sql .= " AND p.category_id = ?";
    $params[] = $catId;
}
if ($q !== '') {
    $sql .= " AND (p.name LIKE ? OR p.description LIKE ? OR c.name LIKE ?)";
    $like = '%' . $q . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

$sortOptions = [
    '' => 'Default order',
    'price_asc' => 'Price: low to high',
    'price_desc' => 'Price: high to low',
    'name' => 'Name: A to Z',
    'newest' => 'Newest first',
];
$orderBy = [
    '' => 'p.id',
    'price_asc' => 'p.price ASC, p.id',
    'price_desc' => 'p.price DESC, p.id',
    'name' => 'p.name ASC, p.id',
    'newest' => 'p.id DESC',
][$sort] ?? 'p.id';

$stmt = $db->prepare($sql . ' ORDER BY ' . $orderBy);
$stmt->execute($params);
$products = $stmt->fetchAll();

require __DIR__ . '/partials/header.php';
?>

<section class="section">
  <div class="container">
    <div class="section-heading">
      <div><p class="eyebrow">THE COLLECTION</p><h2>All products</h2></div>
    </div>

    <form method="get" style="display:flex;gap:10px;margin-bottom:20px;flex-wrap:wrap">
      <input type="text" name="q" value="<?= e($q) ?>" placeholder="Search products" style="padding:10px;border:1px solid #ccc;flex:1;min-width:200px">
      <select name="category" style="padding:10px;border:1px solid #ccc" aria-label="Filter by category">
        <option value="">All categories</option>
        <?php foreach ($categories as $c): ?>
          <option value="<?= (int) $c['id'] ?>" <?= $catId === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
        <?php endforeach; ?>
      </select>
      <select name="sort" style="padding:10px;border:1px solid #ccc" aria-label="Sort products">
        <?php foreach ($sortOptions as $value => $label): ?>
          <option value="<?= e($value) ?>" <?= $sort === $value ? 'selected' : '' ?>><?= e($label) ?></option>
        <?php endforeach; ?>
      </select>
      <button class="btn btn-dark" type="submit">Filter</button>
    </form>

    <?php $activeId = $catId; $activeSlug = ''; require __DIR__ . '/partials/category-chips.php'; ?>

    <?php if (!$products): ?>
      <p>No products match that search.</p>
    <?php endif; ?>

    <?php require __DIR__ . '/partials/product-grid.php'; ?>
  </div>
</section>

<?php require __DIR__ . '/partials/footer.php'; ?>
