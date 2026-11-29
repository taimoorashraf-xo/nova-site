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
    <section class="section">
      <div class="container" style="max-width:600px">
        <p class="eyebrow">NOT FOUND</p>
        <h1 style="font-size:40px;letter-spacing:-2px;margin:0 0 12px">Category not found</h1>
        <p style="color:#666">That collection does not exist. Browse everything instead.</p>
        <a class="btn btn-dark" href="products.php">All products</a>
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

<section class="section">
  <div class="container">
    <p class="eyebrow">COLLECTION</p>
    <h1 style="font-size:46px;letter-spacing:-2px;margin:0 0 6px"><?= e($category['name']) ?></h1>
    <p style="color:#777;margin:0 0 26px"><?= count($products) ?> <?= count($products) === 1 ? 'piece' : 'pieces' ?> in this collection</p>

    <?php require __DIR__ . '/partials/category-chips.php'; ?>

    <?php if (!$products): ?>
      <p style="color:#666">Nothing is listed in this collection yet. <a class="text-link" href="products.php">Browse all products &rarr;</a></p>
    <?php else: ?>
      <?php require __DIR__ . '/partials/product-grid.php'; ?>
    <?php endif; ?>
  </div>
</section>

<?php require __DIR__ . '/partials/footer.php'; ?>
