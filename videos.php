<?php
require __DIR__ . '/includes/init.php';
$page = current_page(); $per = PER_PAGE_VIDEOS;
$total = (int) fetch_val('SELECT COUNT(*) FROM videos WHERE is_active=1');
$page = min($page, max(1, (int) ceil($total / $per)));
$rows = fetch_all('SELECT id,title,youtube_url,thumbnail FROM videos WHERE is_active=1 ORDER BY sort_order, id DESC LIMIT ? OFFSET ?', [$per, ($page - 1) * $per]);

$page_title = 'Videos' . ($page > 1 ? " (Page $page)" : ''); $nav = 'pages';
require __DIR__ . '/includes/header.php';
?>
<?php page_hero(t('videos_title'), t('videos_sub'), ['Videos' => null]); ?>
<section class="section"><div class="container">
<?php if ($rows): ?>
  <div class="video-grid"><?php foreach ($rows as $v) include __DIR__ . '/includes/video_card.php'; ?></div>
  <?= pagination_html($total, $per, $page) ?>
<?php else: ?><div class="empty"><?= icon('play', 40) ?><h3>No videos yet</h3></div><?php endif; ?>
</div></section>
<!-- < ?php home_part('facilities'); home_part('packages'); ?> -->
<?php require __DIR__ . '/includes/footer.php'; ?>
