<?php
session_start();
require __DIR__ . '/inc/db.php';
require __DIR__ . '/inc/functions.php';
$db = get_db();
$active = 'cart';
$pageTitle = 'Cart';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['remove'])) {
        unset($_SESSION['cart'][(int)$_POST['remove']]);
    } elseif (isset($_POST['qty'])) {
        foreach ($_POST['qty'] as $pid => $qty) {
            $qty = (int)$qty;
            if ($qty <= 0) unset($_SESSION['cart'][$pid]);
            else $_SESSION['cart'][$pid] = $qty;
        }
    }
    redirect('cart.php');
}

$items = cart_items($db);
$total = cart_total($db);
require __DIR__ . '/partials/header.php';
?>

<section class="section">
  <div class="container">
    <h2 style="font-family:'Space Grotesk'">Your cart</h2>

    <?php if (!$items): ?>
      <p>Your cart is empty. <a class="text-link" href="products.php">Go shop &rarr;</a></p>
    <?php else: ?>
      <form method="post">
        <table style="width:100%;border-collapse:collapse;margin:20px 0">
          <?php foreach ($items as $it): $p = $it['product']; ?>
            <tr style="border-bottom:1px solid #eee">
              <td style="padding:12px 0"><?= e($p['name']) ?></td>
              <td style="padding:12px 0"><?= money($p['price']) ?></td>
              <td style="padding:12px 0"><input type="number" name="qty[<?= $p['id'] ?>]" value="<?= $it['qty'] ?>" min="1" max="<?= $p['stock'] ?>" style="width:60px;padding:6px;border:1px solid #ccc"></td>
              <td style="padding:12px 0"><?= money($it['subtotal']) ?></td>
              <td style="padding:12px 0"><button class="mini-btn" type="submit" name="remove" value="<?= $p['id'] ?>">Remove</button></td>
            </tr>
          <?php endforeach; ?>
        </table>
        <button class="btn btn-light" type="submit">Update quantities</button>
      </form>

      <p style="font-size:18px;font-weight:700;margin-top:24px">Total: <?= money($total) ?></p>
      <a class="btn btn-dark" href="checkout.php">Checkout</a>
    <?php endif; ?>
  </div>
</section>

<?php require __DIR__ . '/partials/footer.php'; ?>
