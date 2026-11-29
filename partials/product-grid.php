<?php
// Shared product grid. Expects $products, keeps the established card design.
if (empty($products)) {
    $products = [];
}
?>
<div class="product-grid">
  <?php foreach ($products as $p): ?>
    <?php $image = product_image_path($p['image'] ?? null); ?>
    <div class="product-card">
      <a href="product.php?id=<?= (int) $p['id'] ?>">
        <div class="product-image tone-<?= (int) $p['tone'] ?>">
          <?php if ($image): ?>
            <img src="<?= e($image) ?>" alt="<?= e($p['name']) ?>" loading="lazy">
          <?php else: ?>
            <span class="letter"><?= e($p['letter']) ?></span>
          <?php endif; ?>
        </div>
      </a>
      <div class="product-info">
        <h3><a href="product.php?id=<?= (int) $p['id'] ?>"><?= e($p['name']) ?></a></h3>
        <div class="product-meta"><span><?= money($p['price']) ?></span><span><?= $p['stock'] > 0 ? 'In stock' : 'Sold out' ?></span></div>
      </div>
    </div>
  <?php endforeach; ?>
</div>
