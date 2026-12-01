<?php
require __DIR__ . '/includes/init.php';
$slug = preg_replace('/[^a-z0-9\-]/', '', strtolower((string) ($_GET['slug'] ?? '')));
$p = $slug ? fetch_one('SELECT * FROM pages WHERE slug = ? AND is_active = 1 LIMIT 1', [$slug]) : null;
if (!$p) render_404();

$page_title = $p['title'];
$meta_desc  = $p['meta_description'] ?: excerpt($p['content'], 155);
$nav = '';
require __DIR__ . '/includes/header.php';
page_hero($p['title'], (string) $p['subtitle'], [$p['title'] => null]);
?>
<section class="section"><div class="container container--narrow" data-reveal>
  <?php if ($p['image']): ?><img class="article-img" src="<?= e(upload_url($p['image'])) ?>" alt="<?= e($p['title']) ?>" style="margin-top:0"><?php endif; ?>
  <div class="prose prose--lg"><?= render_rich($p['content']) ?></div>
</div></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
