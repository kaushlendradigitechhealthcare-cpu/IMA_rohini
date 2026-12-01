<?php
require __DIR__ . '/includes/init.php';
$slug = preg_replace('/[^a-z0-9\-]/', '', strtolower((string) ($_GET['slug'] ?? '')));
$b = $slug ? fetch_one('SELECT * FROM blogs WHERE slug=? AND is_active=1 LIMIT 1', [$slug]) : null;
$nav = '';
if (!$b) {
    render_404('Article not found');
}
$more = fetch_all('SELECT slug,title,excerpt,image,author,created_at FROM blogs WHERE is_active=1 AND id<>? ORDER BY created_at DESC LIMIT 3', [(int) $b['id']]);
$page_title = $b['title']; $meta_desc = $b['excerpt'] ?: excerpt($b['content'], 155);
require __DIR__ . '/includes/header.php';
?>
<?php page_hero('Health Blog', '', ['Blog' => url('blog.php'), 'Article' => null]); ?>
<article class="section"><div class="container container--narrow">
  <h1 class="article-title"><?= e($b['title']) ?></h1>
  <p class="blog-card__meta"><?= e(fmt_date($b['created_at'], 'd M Y')) ?><?= $b['author'] ? ' · By ' . e($b['author']) : '' ?></p>
  <?php if ($b['image']): ?><img class="article-img" src="<?= e(upload_url($b['image'])) ?>" alt="<?= e($b['title']) ?>" fetchpriority="high"><?php endif; ?>
  <div class="prose prose--lg"><?= render_rich($b['content']) ?></div>
  <div class="article-share"><span>Share:</span>
    <a class="btn btn-wa btn-sm" target="_blank" rel="noopener" href="https://wa.me/?text=<?= rawurlencode($b['title'] . ' ' . (isset($_SERVER['HTTP_HOST']) ? 'http://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI'] : '')) ?>"><?= icon('whatsapp', 16) ?> WhatsApp</a>
  </div>
</div></article>
<?php if ($more): ?><section class="section section--tint"><div class="container">
  <div class="section__head"><div><h2 class="section__title"><?= e(t('blog_more_title')) ?></h2></div></div>
  <div class="blog-grid"><?php foreach ($more as $b) include __DIR__ . '/includes/blog_card.php'; ?></div>
</div></section><?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
