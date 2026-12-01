<?php
require __DIR__ . '/includes/init.php';
$page = current_page(); $per = PER_PAGE_GALLERY;
$total = (int) fetch_val('SELECT COUNT(*) FROM gallery WHERE is_active=1');
$page = min($page, max(1, (int) ceil($total / $per)));
$rows = fetch_all('SELECT id,title,image,alt FROM gallery WHERE is_active=1 ORDER BY sort_order, id DESC LIMIT ? OFFSET ?', [$per, ($page - 1) * $per]);

$rows = array_values(array_filter($rows, fn($g) => upload_exists($g['image'])));
$page_title = 'Gallery' . ($page > 1 ? " (Page $page)" : ''); $nav = 'pages';
require __DIR__ . '/includes/header.php';
?>
<?php page_hero(t('gallery_title'), t('gallery_sub'), ['Gallery' => null]); ?>
<section class="section"><div class="container">
<?php if ($rows): ?>
  <div class="gallery-grid">
    <?php foreach ($rows as $g): ?>
      <a class="gallery-item" href="<?= e(upload_url($g['image'])) ?>" data-lightbox="page" data-caption="<?= e($g['alt']) ?>">
        <img src="<?= e(upload_url($g['image'])) ?>" alt="<?= e($g['alt']) ?>" loading="lazy" width="600" height="420">
      </a>
    <?php endforeach; ?>
  </div>
  <?= pagination_html($total, $per, $page) ?>
<?php else: ?><div class="empty"><?= icon('image', 40) ?><h3>No photos yet</h3></div><?php endif; ?>
</div></section>
<style>
.gallery-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:18px}
@media(max-width:1100px){.gallery-grid{grid-template-columns:repeat(3,1fr)}}
@media(max-width:720px){.gallery-grid{grid-template-columns:repeat(2,1fr);gap:12px}}
.gallery-grid .gallery-item{margin:0;aspect-ratio:10/7}
.gallery-grid .gallery-item img{width:100%;height:100%;aspect-ratio:auto;object-fit:cover}
</style>
<?php home_part('facilities'); home_part('testimonials'); ?>
<?php require __DIR__ . '/includes/footer.php'; ?>