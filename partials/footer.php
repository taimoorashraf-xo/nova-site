</main>
<?php
$footerCategories = [];
try {
    $footerCategories = $db->query("SELECT * FROM categories ORDER BY name LIMIT 4")->fetchAll();
} catch (Throwable $ex) {
    $footerCategories = [];
}
$footerCustomer = current_customer($db);
?>
<footer class="site-footer">
  <div class="container">
    <div class="footer-top">
      <div class="footer-brand">
        <span class="logo-word">NOVA</span>
        <p>Contemporary streetwear for people who refuse to blend in. A small catalogue, made deliberately.</p>
      </div>
      <div class="footer-col">
        <h3>Shop</h3>
        <ul>
          <li><a href="products.php">All products</a></li>
          <?php foreach ($footerCategories as $footerCategory): ?>
            <li><a href="category.php?slug=<?= e(urlencode($footerCategory['slug'])) ?>"><?= e($footerCategory['name']) ?></a></li>
          <?php endforeach; ?>
        </ul>
      </div>
      <div class="footer-col">
        <h3>Account</h3>
        <ul>
          <?php if ($footerCustomer): ?>
            <li><a href="account.php">Your details</a></li>
            <li><a href="orders.php">Your orders</a></li>
            <li><a href="logout.php?token=<?= e(logout_token()) ?>">Log out</a></li>
          <?php else: ?>
            <li><a href="login.php">Log in</a></li>
            <li><a href="signup.php">Create account</a></li>
            <li><a href="cart.php">Your cart</a></li>
          <?php endif; ?>
        </ul>
      </div>
      <div class="footer-col">
        <h3>Good to know</h3>
        <ul>
          <li><a href="products.php">Cash on delivery</a></li>
          <li><a href="products.php">Nationwide delivery</a></li>
          <li><a href="checkout.php">Secure checkout</a></li>
        </ul>
      </div>
    </div>
    <div class="footer-wordmark">NOVA<span>.</span></div>
    <div class="footer-bottom">
      <span>&copy; 2026 NOVA &mdash; university demonstration</span>
      <span>PHP &middot; SQLite &middot; no frameworks</span>
    </div>
  </div>
</footer>
<script src="js/app.js"></script>
</body>
</html>
