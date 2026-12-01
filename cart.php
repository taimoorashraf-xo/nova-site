<?php
require __DIR__ . '/inc/bootstrap.php';
require __DIR__ . '/inc/db.php';
require __DIR__ . '/inc/functions.php';
$db = get_db();
$active = 'cart';
$pageTitle = 'Cart';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    csrf_verify();

    if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }

    if (isset($_POST['remove'])) {
        unset($_SESSION['cart'][(int) $_POST['remove']]);
    } elseif (isset($_POST['qty']) && is_array($_POST['qty'])) {
        foreach ($_POST['qty'] as $pid => $qty) {
            $pid = (int) $pid;
            if (!isset($_SESSION['cart'][$pid])) continue;
            $qty = (int) $qty;
            if ($qty <= 0) unset($_SESSION['cart'][$pid]);
            else $_SESSION['cart'][$pid] = $qty;
        }
    }
    redirect('cart.php');
}

$notices = cart_notices($db);
$items = cart_items($db);
$total = cart_total($db);
$cartCount = cart_count($db);
require __DIR__ . '/partials/header.php';
?>

<section class="page-intro">
  <div class="container page-intro-grid">
    <div>
      <p class="eyebrow">Bag / 01</p>
      <h1>Your cart</h1>
      <p class="lede">Review your pieces, adjust quantities, then continue to delivery details.</p>
    </div>
    <div class="page-intro-meta">
      <strong><?= (int) $cartCount ?></strong>
      <?= $cartCount === 1 ? 'item' : 'items' ?> selected
    </div>
  </div>
</section>

<section class="section section--flush">
  <div class="container">
    <?php foreach ($notices as $notice): ?>
      <p class="notice"><?= e($notice) ?></p>
    <?php endforeach; ?>

    <?php if (!$items): ?>
      <div class="empty-state">
        <h2>Your cart is empty.</h2>
        <p>Start with the current edit &mdash; hoodies, tees, outerwear and accessories.</p>
        <a class="btn btn-dark" href="products.php">Shop the collection &rarr;</a>
      </div>
    <?php else: ?>
      <div class="cart-layout">
        <div>
          <form method="post">
            <?= csrf_field() ?>
            <div class="cart-list">
              <?php foreach ($items as $it): $p = $it['product']; $image = product_image_path($p['image'] ?? null); ?>
                <div class="cart-row">
                  <a class="cart-thumb tone-<?= (int) $p['tone'] ?>" href="product.php?id=<?= (int) $p['id'] ?>">
                    <?php if ($image): ?>
                      <img src="<?= e($image) ?>" alt="<?= e($p['name']) ?>">
                    <?php else: ?>
                      <span class="letter"><?= e($p['letter']) ?></span>
                    <?php endif; ?>
                  </a>
                  <div class="cart-detail">
                    <p class="cart-cat">NOVA &middot; SS/26</p>
                    <h2 class="cart-name"><a href="product.php?id=<?= (int) $p['id'] ?>"><?= e($p['name']) ?></a></h2>
                    <p class="cart-cat"><?= money($p['price']) ?> each</p>
                  </div>
                  <div class="cart-qty">
                    <label class="mono" for="qty-<?= (int) $p['id'] ?>" style="display:block;margin-bottom:5px;font-size:8px;color:#706a5f">Qty</label>
                    <input id="qty-<?= (int) $p['id'] ?>" type="number" name="qty[<?= (int) $p['id'] ?>]" value="<?= (int) $it['qty'] ?>" min="1" max="<?= (int) $p['stock'] ?>" aria-label="Quantity for <?= e($p['name']) ?>">
                  </div>
                  <div class="cart-line"><?= money($it['subtotal']) ?></div>
                  <button class="cart-remove" type="submit" name="remove" value="<?= (int) $p['id'] ?>">Remove</button>
                </div>
              <?php endforeach; ?>
            </div>
            <div class="cart-actions">
              <button class="btn btn-sm" type="submit">Update quantities</button>
              <a class="text-link" href="products.php">Continue shopping</a>
            </div>
          </form>
        </div>

        <aside class="cart-summary">
          <h2>Summary</h2>
          <div class="summary-line"><span>Subtotal</span><span><?= money($total) ?></span></div>
          <div class="summary-line"><span>Delivery</span><span>Cash on delivery</span></div>
          <div class="summary-total"><span>Total</span><span><?= money($total) ?></span></div>
          <p class="summary-note">No online payment is taken. You pay in cash when your order arrives.</p>
          <a class="btn btn-dark btn-block" href="checkout.php">Checkout &rarr;</a>
          <p style="margin:14px 0 0"><a class="text-link" href="products.php">Keep browsing</a></p>
        </aside>
      </div>
    <?php endif; ?>
  </div>
</section>

<?php require __DIR__ . '/partials/footer.php'; ?>
