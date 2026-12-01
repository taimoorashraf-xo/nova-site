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
$sql = "SELECT p.*, c.name AS category_name FROM products p LEFT JOIN categories c ON c.id = p.category_id WHERE 1=1";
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

<section class="page-intro">
  <div class="container page-intro-grid">
    <div>
      <p class="eyebrow">The collection</p>
      <h1>All products</h1>
      <p class="lede">Hoodies, tees, outerwear and accessories from the current edit. Every piece is in stock unless marked otherwise.</p>
    </div>
    <div class="page-intro-meta">
      <strong><?= count($products) ?></strong>
      <?= count($products) === 1 ? 'piece shown' : 'pieces shown' ?>
    </div>
  </div>
</section>

<section class="section section--flush">
  <div class="container">
    <form method="get" class="filter-bar">
      <div class="field-inline filter-search">
        <label for="filter-q">Search</label>
        <input id="filter-q" type="text" name="q" value="<?= e($q) ?>" placeholder="Search the catalogue">
      </div>
      <div class="field-inline">
        <label for="filter-category">Category</label>
        <select id="filter-category" name="category">
          <option value="">All categories</option>
          <?php foreach ($categories as $c): ?>
            <option value="<?= (int) $c['id'] ?>" <?= $catId === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="field-inline">
        <label for="filter-sort">Sort</label>
        <select id="filter-sort" name="sort">
          <?php foreach ($sortOptions as $value => $label): ?>
            <option value="<?= e($value) ?>" <?= $sort === $value ? 'selected' : '' ?>><?= e($label) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <button class="btn btn-dark btn-sm" type="submit">Filter</button>
    </form>

    <?php $activeId = $catId; $activeSlug = ''; require __DIR__ . '/partials/category-chips.php'; ?>

    <?php if (!$products): ?>
      <p class="result-note">No products match that search. <a class="text-link" href="products.php">Clear filters</a></p>
    <?php endif; ?>

    <?php require __DIR__ . '/partials/product-grid.php'; ?>
  </div>
</section>

<?php require __DIR__ . '/partials/footer.php'; ?>
