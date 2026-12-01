<?php
/* "What's happening" – upcoming events as cards (date chip, "In N days" tag, venue). Manage in Admin > Content > Events. */
try {
    $evs = fetch_all('SELECT id,title,image,alt,event_date,location,description,link FROM events
                      WHERE is_active=1 AND (event_date IS NULL OR event_date >= ?)
                      ORDER BY (event_date IS NULL), event_date ASC, id DESC LIMIT 4', [date('Y-m-d')]);
} catch (Throwable $e) { $evs = []; }
if (!$evs) return; ?>
<section class="section section--tint hx-happen" id="happening">
  <div class="container">
    <?php section_head($s); ?>
    <div class="happen-grid">
      <?php foreach ($evs as $i => $ev):
          $n = days_until($ev['event_date']); $href = trim((string) $ev['link']) !== '' ? link_href($ev['link']) : url('events.php'); ?>
        <article class="happen-card" data-reveal style="--i:<?= $i ?>">
          <a class="happen-card__media" href="<?= e($href) ?>" tabindex="-1" aria-hidden="true">
            <img src="<?= e(upload_url($ev['image'])) ?>" alt="" loading="lazy" width="640" height="400">
            <span class="happen-badge"><?= icon('calendar-check', 13) ?> Event</span>
            <?php if ($ev['event_date']): ?><span class="happen-date"><b><?= e(fmt_date($ev['event_date'], 'd')) ?></b><small><?= e(fmt_date($ev['event_date'], 'M')) ?></small></span><?php endif; ?>
          </a>
          <div class="happen-card__body">
            <?php if ($n !== null && $n >= 0): ?><span class="happen-when<?= $n <= 1 ? ' is-soon' : '' ?>"><?= icon('clock', 13) ?> <?= e(when_label($n)) ?></span><?php endif; ?>
            <h3><a href="<?= e($href) ?>"><?= e($ev['title']) ?></a></h3>
            <?php if ($ev['location']): ?><p class="happen-card__where"><?= icon('map-pin', 14) ?> <?= e($ev['location']) ?></p><?php endif; ?>
            <?php if ($ev['description']): ?><p class="happen-card__txt clamp-3"><?= e($ev['description']) ?></p><?php endif; ?>
            <a class="btn btn-primary happen-card__btn" href="<?= e($href) ?>">View details <?= icon('arrow-right', 15) ?></a>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>
