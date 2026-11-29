<?php
session_start();
require __DIR__ . '/inc/db.php';
require __DIR__ . '/inc/functions.php';
$db = get_db();
$active = 'products';

$id = (int)($_GET['id'] ?? 0);
$stmt = $db->prepare("SELECT * FROM products WHERE id = ?");
$stmt->execute([$id]);
$p = $stmt->fetch();
if (!$p) { redirect('products.php'); }
$pageTitle = $p['name'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $qty = max(1, (int)($_POST['qty'] ?? 1));
    $_SESSION['cart'][$p['id']] = ($_SESSION['cart'][$p['id']] ?? 0) + $qty;
    redirect('cart.php');
}

require __DIR__ . '/partials/header.php';
?>

<section class="section">
  <div class="container" style="display:grid;grid-template-columns:1fr 1fr;gap:50px">
    <div class="product-image tone-<?= $p['tone'] ?>" style="height:460px"><span class="letter" style="font-size:150px"><?= e($p['letter']) ?></span></div>
    <div>
      <h1 style="font-family:'Space Grotesk';letter-spacing:-1px"><?= e($p['name']) ?></h1>
      <p style="font-size:20px;font-weight:700"><?= money($p['price']) ?></p>
      <p style="color:#555"><?= e($p['description']) ?></p>
      <p style="color:<?= $p['stock'] > 0 ? '#2a7' : '#c33' ?>"><?= $p['stock'] > 0 ? $p['stock'] . ' in stock' : 'Sold out' ?></p>

      <?php if ($p['stock'] > 0): ?>
      <form method="post" style="display:flex;gap:10px;margin-top:20px">
        <input type="number" name="qty" value="1" min="1" max="<?= $p['stock'] ?>" style="width:70px;padding:10px;border:1px solid #ccc">
        <button class="btn btn-dark" type="submit">Add to cart</button>
      </form>
      <?php endif; ?>
    </div>
  </div>
</section>

<?php require __DIR__ . '/partials/footer.php'; ?>
