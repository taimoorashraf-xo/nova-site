<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($pageTitle ?? 'Admin') ?> | NOVA Admin</title>
<link rel="stylesheet" href="css/admin.css">
</head>
<body>
<div class="app">
  <aside class="sidebar">
    <a class="brand" href="dashboard.php">NOVA<span>.</span><small>Admin Panel</small></a>
    <nav class="side-nav">
      <a href="dashboard.php" <?= ($active ?? '') === 'dashboard' ? 'class=on' : '' ?>><span>01</span>Dashboard</a>
      <a href="orders.php" <?= ($active ?? '') === 'orders' ? 'class=on' : '' ?>><span>02</span>Orders</a>
      <a href="products.php" <?= ($active ?? '') === 'products' ? 'class=on' : '' ?>><span>03</span>Products</a>
      <a href="categories.php" <?= ($active ?? '') === 'categories' ? 'class=on' : '' ?>><span>04</span>Categories</a>
      <a href="customers.php" <?= ($active ?? '') === 'customers' ? 'class=on' : '' ?>><span>05</span>Customers</a>
    </nav>
    <div class="side-foot"><a class="btn" href="logout.php">Log out</a></div>
  </aside>

  <div class="main-col">
    <header class="topbar">
      <p class="topbar-title"><?= e($pageTitle ?? 'Admin') ?></p>
      <p class="who">Signed in as <strong><?= e($admin['name'] ?? '') ?></strong></p>
    </header>
    <main class="content">
      <?php if (!empty($flash)): ?><p class="flash" style="background:#eef7ee;padding:10px 14px;border-radius:4px"><?= e($flash) ?></p><?php endif; ?>
