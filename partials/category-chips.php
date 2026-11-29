<?php
// Category chips shared by the listing and category pages.
// Expects $categories and optionally $activeSlug / $activeId.
$activeId = isset($activeId) ? (int) $activeId : 0;
$activeSlug = isset($activeSlug) ? (string) $activeSlug : '';
?>
<nav class="chip-row" aria-label="Product categories">
  <a href="products.php" class="<?= ($activeId === 0 && $activeSlug === '') ? 'active' : '' ?>">All products</a>
  <?php foreach ($categories as $category): ?>
    <a href="category.php?slug=<?= e(urlencode($category['slug'])) ?>"
       class="<?= ($activeSlug !== '' && $activeSlug === $category['slug']) ? 'active' : '' ?>"><?= e($category['name']) ?></a>
  <?php endforeach; ?>
</nav>
