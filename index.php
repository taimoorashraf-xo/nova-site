<?php
require __DIR__ . '/inc/bootstrap.php';
require __DIR__ . '/inc/db.php';
require __DIR__ . '/inc/functions.php';
$db = get_db();
$active = 'home';

$featured = $db->query("SELECT * FROM products ORDER BY id LIMIT 4")->fetchAll();
require __DIR__ . '/partials/header.php';
?>

<section class="hero">
  <div class="container hero-content">
    <div>
      <p class="eyebrow">NEW SEASON / 2026</p>
      <h1>Wear the<br><span>unordinary.</span></h1>
      <p class="hero-copy">Contemporary streetwear designed for people who refuse to blend in.</p>
      <div class="hero-buttons">
        <a class="btn btn-dark" href="products.php">Shop collection</a>
      </div>
    </div>
    <div class="hero-card">
      <div class="hero-product">N</div>
      <div class="hero-label"><span>01</span><strong>THE NOVA EDIT</strong></div>
    </div>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="section-heading">
      <div><p class="eyebrow">CURATED FOR YOU</p><h2>Featured pieces</h2></div>
      <a class="text-link" href="products.php">View all products &rarr;</a>
    </div>
    <div class="product-grid">
      <?php foreach ($featured as $p): ?>
        <div class="product-card">
          <a href="product.php?id=<?= $p['id'] ?>">
            <div class="product-image tone-<?= $p['tone'] ?>"><span class="letter"><?= e($p['letter']) ?></span></div>
          </a>
          <div class="product-info">
            <h3><a href="product.php?id=<?= $p['id'] ?>"><?= e($p['name']) ?></a></h3>
            <div class="product-meta"><span><?= money($p['price']) ?></span><span><?= $p['stock'] > 0 ? 'In stock' : 'Sold out' ?></span></div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<?php require __DIR__ . '/partials/footer.php'; ?>
