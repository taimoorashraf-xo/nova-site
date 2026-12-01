<?php
require __DIR__ . '/inc/bootstrap.php';
require __DIR__ . '/inc/db.php';
require __DIR__ . '/inc/functions.php';
$db = get_db();
$active = 'products';

$id = (int) ($_GET['id'] ?? 0);
$stmt = $db->prepare("SELECT * FROM products WHERE id = ?");
$stmt->execute([$id]);
$p = $stmt->fetch();
if (!$p) { redirect('products.php'); }
$pageTitle = $p['name'];

$category = null;
if (!empty($p['category_id'])) {
    $catStmt = $db->prepare("SELECT * FROM categories WHERE id = ?");
    $catStmt->execute([(int) $p['category_id']]);
    $category = $catStmt->fetch() ?: null;
}
$detailImage = product_image_path($p['image'] ?? null);
$stock = (int) $p['stock'];
$reference = 'NOVA-' . str_pad((string) $p['id'], 3, '0', STR_PAD_LEFT);
if ($stock < 1) {
    $stockLabel = 'Sold out';
    $stockClass = 'stock-state--out';
} elseif ($stock <= 3) {
    $stockLabel = 'Low stock — ' . $stock . ' left';
    $stockClass = 'stock-state--low';
} else {
    $stockLabel = $stock . ' in stock';
    $stockClass = '';
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    csrf_verify();

    $qty = (int) ($_POST['qty'] ?? 1);
    if ($qty < 1) $qty = 1;
    if ($qty > (int) $p['stock']) $qty = (int) $p['stock'];

    if ($qty > 0) {
        if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
            $_SESSION['cart'] = [];
        }
        $_SESSION['cart'][$p['id']] = (int) ($_SESSION['cart'][$p['id']] ?? 0) + $qty;
    }
    redirect('cart.php');
}

require __DIR__ . '/partials/header.php';
?>

<div class="breadcrumb">
  <div class="container">
    <a href="index.php">Home</a><span class="sep">/</span>
    <a href="products.php">Products</a>
    <?php if ($category): ?><span class="sep">/</span><a href="category.php?slug=<?= e(urlencode($category['slug'])) ?>"><?= e($category['name']) ?></a><?php endif; ?>
    <span class="sep">/</span><span class="current"><?= e($p['name']) ?></span>
  </div>
</div>

<section class="detail-grid container">
  <div>
    <div class="detail-image tone-<?= (int) $p['tone'] ?>">
      <?php if ($detailImage): ?>
        <img src="<?= e($detailImage) ?>" alt="<?= e($p['name']) ?>">
      <?php else: ?>
        <span class="letter"><?= e($p['letter']) ?></span>
      <?php endif; ?>
      <span class="detail-stamp"><?= e($reference) ?> &mdash; SS/26</span>
    </div>
  </div>

  <div class="detail-info">
    <?php if ($category): ?>
      <p class="product-cat"><a href="category.php?slug=<?= e(urlencode($category['slug'])) ?>"><?= e($category['name']) ?></a></p>
    <?php endif; ?>
    <h1><?= e($p['name']) ?></h1>

    <div class="detail-price">
      <span><?= money($p['price']) ?></span>
      <span class="tax">PKR &middot; cash on delivery</span>
    </div>

    <p class="detail-desc"><?= e($p['description']) ?></p>

    <dl class="spec-list">
      <div><dt>Availability</dt><dd><span class="stock-state <?= e($stockClass) ?>"><?= e($stockLabel) ?></span></dd></div>
      <div><dt>Reference</dt><dd><?= e($reference) ?></dd></div>
      <div><dt>Season</dt><dd>SS / 2026</dd></div>
      <div><dt>Payment</dt><dd>Cash on delivery</dd></div>
    </dl>

    <?php if ($stock > 0): ?>
      <form method="post" class="add-form">
        <?= csrf_field() ?>
        <div class="quantity">
          <label for="qty">Quantity</label>
          <input id="qty" type="number" name="qty" value="1" min="1" max="<?= $stock ?>">
        </div>
        <button class="btn btn-dark" type="submit">Add to cart &rarr;</button>
      </form>
    <?php else: ?>
      <p class="mono muted" style="margin:0 0 18px">This piece is sold out. Browse the rest of the collection.</p>
      <a class="btn" href="products.php">Back to the collection</a>
    <?php endif; ?>

    <p class="detail-note">
      <span>Cash on delivery &middot; nationwide delivery<br>Orders are confirmed when you place them &mdash; no online payment is taken.</span>
    </p>
  </div>
</section>

<?php require __DIR__ . '/partials/footer.php'; ?>
