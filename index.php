<?php
require __DIR__ . '/inc/bootstrap.php';
require __DIR__ . '/inc/db.php';
require __DIR__ . '/inc/functions.php';
$db = get_db();
$active = 'home';

$products = $db->query("
    SELECT p.*, c.name AS category_name
    FROM products p LEFT JOIN categories c ON c.id = p.category_id
    ORDER BY p.id LIMIT 4
")->fetchAll();

$productCount = (int) $db->query("SELECT COUNT(*) FROM products")->fetchColumn();
$heroMain = $db->query("SELECT * FROM products WHERE image IS NOT NULL AND image <> '' ORDER BY id LIMIT 1")->fetch();
$heroSecond = $db->query("SELECT * FROM products WHERE image IS NOT NULL AND image <> '' ORDER BY id DESC LIMIT 1")->fetch();
$heroMainImage = $heroMain ? product_image_path($heroMain['image']) : null;
$heroSecondImage = $heroSecond ? product_image_path($heroSecond['image']) : null;

$categoryIndex = $db->query("
    SELECT c.*, COUNT(p.id) AS product_count
    FROM categories c LEFT JOIN products p ON p.category_id = c.id
    GROUP BY c.id ORDER BY c.name
")->fetchAll();

require __DIR__ . '/partials/header.php';
?>

<section class="hero">
  <div class="container hero-grid">
    <div class="hero-copy-col">
      <p class="hero-kicker">New season / SS26 &mdash; Issue 01</p>
      <h1 class="hero-title">Wear the<br><em>unordinary.</em></h1>
      <p class="hero-lede">A tight edit of heavyweight hoodies, structured tees and utility outerwear &mdash; cut for everyday wear, not the runway.</p>
      <div class="hero-actions">
        <a class="btn btn-dark" href="products.php">Shop the collection &rarr;</a>
        <a class="btn" href="#featured">Featured pieces</a>
      </div>
      <dl class="hero-meta">
        <div><dt>Season</dt><dd>SS / 2026</dd></div>
        <div><dt>Catalogue</dt><dd><?= $productCount ?> pieces</dd></div>
        <div><dt>Payment</dt><dd>Cash on delivery</dd></div>
      </dl>
    </div>
    <div class="hero-media">
      <figure class="hero-frame">
        <span class="hero-stamp">Fig. 01 &mdash; The Nova edit</span>
        <?php if ($heroMainImage): ?>
          <img src="<?= e($heroMainImage) ?>" alt="<?= e($heroMain['name']) ?>">
        <?php else: ?>
          <span class="letter">N</span>
        <?php endif; ?>
      </figure>
      <?php if ($heroSecondImage): ?>
        <div class="hero-secondary" aria-hidden="true"><img src="<?= e($heroSecondImage) ?>" alt=""></div>
      <?php endif; ?>
      <?php if ($heroMain): ?>
        <div class="hero-caption">
          <span><?= e($heroMain['name']) ?></span>
          <span><?= money($heroMain['price']) ?></span>
        </div>
      <?php endif; ?>
    </div>
  </div>
</section>

<div class="ticker">
  <div class="container ticker-grid">
    <a class="ticker-item" href="products.php">Free-form layering</a>
    <a class="ticker-item" href="products.php">Heavyweight cotton</a>
    <a class="ticker-item" href="products.php">Small-batch drops</a>
    <a class="ticker-item" href="checkout.php">Cash on delivery</a>
  </div>
</div>

<section class="section" id="featured">
  <div class="container">
    <div class="section-head">
      <div>
        <p class="eyebrow">01 / Curated for you</p>
        <h2>Featured pieces</h2>
        <p class="section-note">Four pieces from the current edit, photographed and ready to ship.</p>
      </div>
      <a class="text-link" href="products.php">View all products &rarr;</a>
    </div>
    <?php require __DIR__ . '/partials/product-grid.php'; ?>
  </div>
</section>

<section class="section section--divided">
  <div class="container">
    <div class="section-head">
      <div>
        <p class="eyebrow">02 / The index</p>
        <h2>Shop by <em>category</em></h2>
      </div>
      <span class="mono muted"><?= count($categoryIndex) ?> categories</span>
    </div>
    <div class="index-list">
      <?php foreach ($categoryIndex as $i => $category): ?>
        <a class="index-row" href="category.php?slug=<?= e(urlencode($category['slug'])) ?>">
          <span class="idx"><?= str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) ?></span>
          <span class="idx-name"><?= e($category['name']) ?></span>
          <span class="idx-count"><?= (int) $category['product_count'] ?> <?= (int) $category['product_count'] === 1 ? 'piece' : 'pieces' ?></span>
          <span class="idx-arrow" aria-hidden="true">&rarr;</span>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="manifesto">
  <div class="container manifesto-grid">
    <div>
      <p class="eyebrow" style="color:#8e887b">The NOVA position</p>
      <h2>Fewer pieces.<br><em>Better made.</em></h2>
    </div>
    <div>
      <p>NOVA is a small streetwear catalogue built around a simple idea: clothes should be considered, not disposable. Each drop is limited, each piece is worn often.</p>
      <p class="mono" style="color:#8e887b">Designed as a university demonstration &mdash; real PHP, real SQLite, real orders.</p>
      <div class="manifesto-facts">
        <div><span>Established</span><strong>2026</strong></div>
        <div><span>Payment</span><strong>Cash on delivery</strong></div>
        <div><span>Production</span><strong>Small batch</strong></div>
      </div>
    </div>
  </div>
</section>

<?php require __DIR__ . '/partials/footer.php'; ?>
