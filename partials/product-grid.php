<?php
// Shared product grid. Expects $products, keeps the established card design.
if (empty($products)) {
    $products = [];
}
?>
<div class="product-grid">
  <?php foreach ($products as $p): ?>
    <?php
    $image = product_image_path($p['image'] ?? null);
    $cardCategory = $p['category_name'] ?? (isset($category['name']) ? $category['name'] : '');
    $stock = (int) $p['stock'];
    if ($stock < 1) {
        $stockLabel = 'Sold out';
        $stockClass = 'stock--out';
    } elseif ($stock <= 3) {
        $stockLabel = 'Low stock';
        $stockClass = 'stock--low';
    } else {
        $stockLabel = 'In stock';
        $stockClass = '';
    }
    ?>
    <article class="product-card">
      <a class="product-image tone-<?= (int) $p['tone'] ?>" href="product.php?id=<?= (int) $p['id'] ?>" aria-label="<?= e($p['name']) ?>">
        <?php if ($image): ?>
          <img src="<?= e($image) ?>" alt="<?= e($p['name']) ?>" loading="lazy">
        <?php else: ?>
          <span class="letter"><?= e($p['letter']) ?></span>
        <?php endif; ?>
        <?php if ($stock < 1): ?><span class="product-tag product-tag--out">Sold out</span><?php endif; ?>
      </a>
      <div class="product-info">
        <?php if ($cardCategory !== ''): ?><p class="product-cat"><?= e($cardCategory) ?></p><?php endif; ?>
        <h3><a href="product.php?id=<?= (int) $p['id'] ?>"><?= e($p['name']) ?></a></h3>
        <div class="product-meta">
          <span><?= money($p['price']) ?></span>
          <span class="stock <?= e($stockClass) ?>"><?= e($stockLabel) ?></span>
        </div>
      </div>
    </article>
  <?php endforeach; ?>
</div>
