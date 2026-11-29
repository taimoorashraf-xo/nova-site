<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= isset($pageTitle) ? e($pageTitle) . ' | NOVA' : 'NOVA | Contemporary Streetwear' ?></title>
<link rel="icon" href="assets/favicon.svg" type="image/svg+xml">
<link rel="stylesheet" href="css/style.css">
</head>
<body>
<header class="site-header">
  <div class="container nav">
    <a class="logo" href="index.php">NOVA<span>.</span></a>
    <button class="nav-toggle" type="button" data-nav-toggle aria-label="Toggle navigation" aria-expanded="false">Menu</button>
    <nav>
      <a href="index.php" class="<?= ($active ?? '') === 'home' ? 'active' : '' ?>">Home</a>
      <a href="products.php" class="<?= ($active ?? '') === 'products' ? 'active' : '' ?>">Products</a>
      <a href="orders.php" class="<?= ($active ?? '') === 'orders' ? 'active' : '' ?>">Orders</a>
    </nav>
    <div class="nav-actions">
      <?php if (current_customer($db)): ?>
        <a href="account.php">Account</a>
        <a href="logout.php?token=<?= e(logout_token()) ?>">Logout</a>
      <?php else: ?>
        <a href="login.php">Login</a>
      <?php endif; ?>
      <a class="cart-link" href="cart.php">Cart <span id="cart-count"><?= cart_count($db) ?></span></a>
    </div>
  </div>
</header>
<main>
