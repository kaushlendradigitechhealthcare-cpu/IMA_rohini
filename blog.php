<?php
require __DIR__ . '/includes/init.php';
$page = current_page(); $per = PER_PAGE_BLOGS;
$total = (int) fetch_val('SELECT COUNT(*) FROM blogs WHERE is_active=1');
$page = min($page, max(1, (int) ceil($total / $per)));
$rows = fetch_all('SELECT slug,title,excerpt,image,author,created_at FROM blogs WHERE is_active=1 ORDER BY created_at DESC LIMIT ? OFFSET ?', [$per, ($page - 1) * $per]);

$page_title = 'Health Blog' . ($page > 1 ? " (Page $page)" : ''); $nav = 'pages';
require __DIR__ . '/includes/header.php';
?>
<?php page_hero(t('blog_title'), t('blog_sub'), ['Blog' => null]); ?>
<section class="section"><div class="container">
<?php if ($rows): ?>
  <?php if ($page === 1 && count($rows) >= 3): $f = array_shift($rows); ?>
  <a class="hx-feat" href="<?= e(url('blog/' . $f['slug'])) ?>">
    <span class="hx-feat__img"><img src="<?= e($f['image'] ? upload_url($f['image']) : asset('img/blog-placeholder.svg')) ?>" alt="" width="900" height="560"></span>
    <span class="hx-feat__body"><em>Featured article</em><strong><?= e($f['title']) ?></strong><span><?= e(excerpt((string) $f['excerpt'], 190)) ?></span><small><?= e(fmt_date($f['created_at'])) ?><?= $f['author'] ? ' · ' . e($f['author']) : '' ?></small><b>Read article <?= icon('arrow-right', 16) ?></b></span>
  </a>
  <?php endif; ?>
  <div class="blog-grid"><?php foreach ($rows as $b) include __DIR__ . '/includes/blog_card.php'; ?></div>
  <?= pagination_html($total, $per, $page) ?>
<?php else: ?><div class="empty"><?= icon('book', 40) ?><h3>No articles yet</h3></div><?php endif; ?>
</div></section>
<?php home_part('packages'); home_part('faq'); ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
