<?php
// Shared admin pagination footer.
// Expects $pager from pagination(); preserves the current query string.
if (empty($pager) || $pager['total'] === 0) {
    return;
}

$baseQuery = $_GET;
unset($baseQuery['page']);
$pageLink = static function (int $page) use ($baseQuery): string {
    $baseQuery['page'] = $page;
    return '?' . http_build_query($baseQuery);
};
?>
<nav class="pager" aria-label="Pagination">
  <span>Showing <?= (int) $pager['from'] ?>–<?= (int) $pager['to'] ?> of <?= (int) $pager['total'] ?></span>
  <div>
    <?php if ($pager['has_prev']): ?>
      <a class="btn btn-sm" href="<?= e($pageLink($pager['page'] - 1)) ?>">&larr; Previous</a>
    <?php endif; ?>
    <span>Page <?= (int) $pager['page'] ?> of <?= (int) $pager['pages'] ?></span>
    <?php if ($pager['has_next']): ?>
      <a class="btn btn-sm" href="<?= e($pageLink($pager['page'] + 1)) ?>">Next &rarr;</a>
    <?php endif; ?>
  </div>
</nav>
