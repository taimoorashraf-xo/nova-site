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

<section class="section">
  <div class="container detail-grid">
    <div class="detail-image tone-<?= (int) $p['tone'] ?>">
      <?php if ($detailImage): ?>
        <img src="<?= e($detailImage) ?>" alt="<?= e($p['name']) ?>">
      <?php else: ?>
        <span class="letter"><?= e($p['letter']) ?></span>
      <?php endif; ?>
    </div>
    <div class="detail-info">
      <h1><?= e($p['name']) ?></h1>
      <?php if ($category): ?>
        <p style="font-size:13px;margin:-6px 0 12px"><a class="text-link" href="category.php?slug=<?= e(urlencode($category['slug'])) ?>"><?= e($category['name']) ?></a></p>
      <?php endif; ?>
      <p class="price"><?= money($p['price']) ?></p>
      <p><?= e($p['description']) ?></p>
      <p style="color:<?= $p['stock'] > 0 ? '#2a7' : '#c33' ?>"><?= $p['stock'] > 0 ? (int) $p['stock'] . ' in stock' : 'Sold out' ?></p>

      <?php if ($p['stock'] > 0): ?>
      <form method="post" class="add-form">
        <?= csrf_field() ?>
        <div class="quantity">
          <label for="qty">Qty</label>
          <input id="qty" type="number" name="qty" value="1" min="1" max="<?= (int) $p['stock'] ?>">
        </div>
        <button class="btn btn-dark" type="submit">Add to cart</button>
      </form>
      <?php endif; ?>
    </div>
  </div>
</section>

<?php require __DIR__ . '/partials/footer.php'; ?>
