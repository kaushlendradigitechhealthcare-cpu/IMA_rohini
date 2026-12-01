<?php
$events = fetch_all('SELECT id,title,image,alt,event_date,location,description,link FROM events WHERE is_active=1
                      ORDER BY (event_date IS NULL), (event_date < CURDATE()), CASE WHEN event_date >= CURDATE() THEN event_date END ASC, event_date DESC, id DESC LIMIT 3');
if (!$events) return; ?>
<section class="section">
  <div class="container">
    <?php section_head($s); ?>
    <div class="event-grid">
      <?php foreach ($events as $i => $ev): ?>
        <article class="event-card" data-reveal style="--i:<?= $i ?>">
          <a class="event-card__img gallery-item" href="<?= e(upload_url($ev['image'])) ?>" data-lightbox="home-events" data-caption="<?= e($ev['title']) ?>">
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
  </div>
</section>
