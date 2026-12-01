<?php
require __DIR__ . '/inc/bootstrap.php';
require __DIR__ . '/inc/db.php';
require __DIR__ . '/inc/functions.php';
$db = get_db();
$active = 'products';

$slug = trim((string) ($_GET['slug'] ?? ''));
$categories = $db->query("SELECT * FROM categories ORDER BY name")->fetchAll();

$stmt = $db->prepare("SELECT * FROM categories WHERE slug = ?");
$stmt->execute([$slug]);
$category = $stmt->fetch();

if (!$category) {
    http_response_code(404);
    $pageTitle = 'Category not found';
    require __DIR__ . '/partials/header.php';
    ?>
    <section class="page-intro">
      <div class="container">
        <p class="eyebrow">404 / Not found</p>
        <h1>Category <em>not found</em></h1>
        <p class="lede">That collection does not exist. Browse the full catalogue instead.</p>
      </div>
    </section>
    <section class="section section--flush">
      <div class="container">
        <a class="btn btn-dark" href="products.php">All products &rarr;</a>
      </div>
    </section>
    <?php
    require __DIR__ . '/partials/footer.php';
    exit;
}

$pageTitle = $category['name'];
$activeSlug = (string) $category['slug'];

$stmt = $db->prepare("SELECT p.* FROM products p WHERE p.category_id = ? ORDER BY p.id");
$stmt->execute([$category['id']]);
$products = $stmt->fetchAll();

require __DIR__ . '/partials/header.php';
?>

<section class="page-intro">
  <div class="container page-intro-grid">
    <div>
      <p class="eyebrow">COLLECTION</p>
      <h1><?= e($category['name']) ?></h1>
      <p class="lede">Everything currently available in <?= e($category['name']) ?>, from the SS/26 edit.</p>
    </div>
    <div class="page-intro-meta">
      <strong><?= count($products) ?></strong>
      <?= count($products) === 1 ? 'piece' : 'pieces' ?> in this collection
    </div>
  </div>
</section>

<section class="section section--flush">
  <div class="container">
    <?php require __DIR__ . '/partials/category-chips.php'; ?>

    <?php if (!$products): ?>
      <div class="empty-state">
        <h2>Nothing here yet.</h2>
        <p>This collection is being prepared. Browse the full catalogue in the meantime.</p>
        <a class="btn btn-dark" href="products.php">All products &rarr;</a>
      </div>
    <?php else: ?>
      <?php require __DIR__ . '/partials/product-grid.php'; ?>
    <?php endif; ?>
  </div>
</section>

<?php require __DIR__ . '/partials/footer.php'; ?>
