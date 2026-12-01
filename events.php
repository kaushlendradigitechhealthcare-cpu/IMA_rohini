<?php
require __DIR__ . '/includes/init.php';
$page = current_page(); $per = PER_PAGE_EVENTS;
$total = (int) fetch_val('SELECT COUNT(*) FROM events WHERE is_active=1');
$page = min($page, max(1, (int) ceil($total / $per)));
$rows = fetch_all('SELECT id,title,image,alt,event_date,location,description,link FROM events WHERE is_active=1 ORDER BY (event_date IS NULL), event_date DESC, id DESC LIMIT ? OFFSET ?', [$per, ($page - 1) * $per]);

$rows = array_values(array_filter($rows, fn($g) => upload_exists($g['image'])));
$page_title = 'Events' . ($page > 1 ? " (Page $page)" : ''); $nav = 'pages';
require __DIR__ . '/includes/header.php';
?>
<?php page_hero(t('events_title'), t('events_sub'), ['Events' => null]); ?>
<section class="section"><div class="container">
<?php if ($rows): ?>
  <div class="event-grid">
    <?php foreach ($rows as $ev): ?>
      <article class="event-card">
        <a class="event-card__img gallery-item" href="<?= e(upload_url($ev['image'])) ?>" data-lightbox="events" data-caption="<?= e($ev['title']) ?>">
          <img src="<?= e(upload_url($ev['image'])) ?>" alt="<?= e($ev['alt'] ?: $ev['title']) ?>" loading="lazy" width="640" height="400">
        </a>
        <div class="event-card__body">
          <?php if ($ev['event_date']): ?><p class="event-card__date"><?= icon('calendar', 14) ?> <?= e(fmt_date($ev['event_date'], 'd M Y')) ?></p><?php endif; ?>
          <h3><?= e($ev['title']) ?></h3>
          <?php if ($ev['location']): ?><p class="muted"><?= icon('map-pin', 14) ?> <?= e($ev['location']) ?></p><?php endif; ?>
          <?php if ($ev['description']): ?><p class="clamp-3"><?= e($ev['description']) ?></p><?php endif; ?>
          <?php if ($ev['link']): ?><a class="read-more" href="<?= e(link_href($ev['link'])) ?>">More details <?= icon('arrow-right', 14) ?></a><?php endif; ?>
        </div>
      </article>
    <?php endforeach; ?>
  </div>
  <?= pagination_html($total, $per, $page) ?>
<?php else: ?><div class="empty"><?= icon('calendar', 40) ?><h3>No events right now</h3></div><?php endif; ?>
</div></section>
<?php home_part('blogs'); ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
