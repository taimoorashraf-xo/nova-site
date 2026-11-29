<?php
$flashData = function_exists('take_flash') ? take_flash() : null;
$errorMsg = isset($error) ? (string) $error : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($pageTitle ?? 'Admin') ?> | NOVA Admin</title>
<link rel="icon" href="../assets/favicon.svg" type="image/svg+xml">
<link rel="stylesheet" href="css/admin.css">
</head>
<body>
<div class="app">
  <aside class="sidebar">
    <a class="brand" href="dashboard.php">NOVA<span>.</span><small>Admin Panel</small></a>
    <nav class="side-nav">
      <a href="dashboard.php" <?= ($active ?? '') === 'dashboard' ? 'class="active"' : '' ?>><span>01</span>Dashboard</a>
      <a href="orders.php" <?= ($active ?? '') === 'orders' ? 'class="active"' : '' ?>><span>02</span>Orders</a>
      <a href="products.php" <?= ($active ?? '') === 'products' ? 'class="active"' : '' ?>><span>03</span>Products</a>
      <a href="categories.php" <?= ($active ?? '') === 'categories' ? 'class="active"' : '' ?>><span>04</span>Categories</a>
      <a href="customers.php" <?= ($active ?? '') === 'customers' ? 'class="active"' : '' ?>><span>05</span>Customers</a>
      <a href="profile.php" <?= ($active ?? '') === 'account' ? 'class="active"' : '' ?>><span>06</span>Account</a>
    </nav>
    <div class="side-foot"><a class="btn" href="logout.php?token=<?= e(logout_token('admin')) ?>">Log out</a></div>
  </aside>

  <div class="main-col">
    <header class="topbar">
      <button class="menu-toggle" type="button" data-nav-toggle aria-label="Toggle menu" aria-expanded="false">Menu</button>
      <p class="topbar-title"><?= e($pageTitle ?? 'Admin') ?></p>
      <p class="who">Signed in as <strong><?= e($admin['name'] ?? '') ?></strong></p>
    </header>
    <main class="content">
      <?php if ($errorMsg !== ''): ?><p class="flash" style="background:#fdecea;color:#8a2a1c;padding:10px 14px;border-radius:4px"><?= e($errorMsg) ?></p><?php endif; ?>
      <?php if ($flashData && !empty($flashData['message'])): ?>
        <p class="flash" style="background:<?= ($flashData['type'] ?? 'success') === 'error' ? '#fdecea;color:#8a2a1c' : '#eef7ee;color:#217a3c' ?>;padding:10px 14px;border-radius:4px"><?= e($flashData['message']) ?></p>
      <?php endif; ?>
