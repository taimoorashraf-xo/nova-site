<?php
// Shared product grid. Expects $products, keeps the established card design.
if (empty($products)) {
    $products = [];
}
?>
<div class="product-grid">
  <?php foreach ($products as $p): ?>
    <div class="product-card">
      <a href="product.php?id=<?= (int) $p['id'] ?>">
        <div class="product-image tone-<?= (int) $p['tone'] ?>"><span class="letter"><?= e($p['letter']) ?></span></div>
      </a>
      <div class="product-info">
        <h3><a href="product.php?id=<?= (int) $p['id'] ?>"><?= e($p['name']) ?></a></h3>
        <div class="product-meta"><span><?= money($p['price']) ?></span><span><?= $p['stock'] > 0 ? 'In stock' : 'Sold out' ?></span></div>
      </div>
    </div>
  <?php endforeach; ?>
</div>
