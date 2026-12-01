<?php
/* Hospital Gallery / Video Tour – pinned photos (Admin > Media > Gallery) + pinned videos (Admin > Media > Videos). */
$photos = fetch_all('SELECT id,title,image,alt FROM gallery WHERE is_active=1 AND is_pinned=1 ORDER BY sort_order, id DESC LIMIT 8');
$photos = array_values(array_filter($photos, fn($g) => upload_exists($g['image'])));
$videos = fetch_all('SELECT id,title,youtube_url,thumbnail FROM videos WHERE is_active=1 ORDER BY is_pinned DESC, sort_order, id DESC LIMIT 3');
$cells = [];
foreach ($videos as $v) { $vid = youtube_id($v['youtube_url']); if ($vid === '') continue;
    $cells[] = ['video', $vid, !empty($v['thumbnail']) ? upload_url($v['thumbnail']) : 'https://i.ytimg.com/vi/' . $vid . '/hqdefault.jpg', $v['title']]; }
$vcount = count($cells);
foreach ($photos as $g) $cells[] = ['photo', upload_url($g['image']), upload_url($g['image']), $g['alt'] ?: $g['title']];
if (!$cells) return;
$cells = array_slice($cells, 0, 5);
$extra = max(0, count($photos) + $vcount - 5); ?>
<section class="section hx-gal" id="gallery">
  <div class="container">
    <?php section_head($s); ?>
    <div class="hx-gal__grid hx-gal__grid--<?= count($cells) ?>" data-reveal>
      <?php foreach ($cells as $i => $c): $big = $i === 0; $last = $i === count($cells) - 1 && $extra > 0; ?>
        <?php if ($c[0] === 'video'): ?>
          <button type="button" class="hx-gal__cell is-video<?= $big ? ' is-big' : '' ?>" data-video="<?= e($c[1]) ?>" aria-label="Play video: <?= e($c[3]) ?>">
            <img src="<?= e($c[2]) ?>" alt="<?= e($c[3]) ?>" loading="lazy">
            <span class="hx-gal__play"><?= icon('play', $big ? 30 : 22) ?></span>
            <span class="hx-gal__label"><?= icon('film', 14) ?> <?= e(t('gallery_video_tab')) ?><?php if ($big && $c[3]): ?> · <?= e($c[3]) ?><?php endif; ?></span>
          </button>
        <?php else: ?>
          <a class="hx-gal__cell<?= $big ? ' is-big' : '' ?>" href="<?= e($c[1]) ?>" data-lightbox="home" data-caption="<?= e($c[3]) ?>">
            <img src="<?= e($c[2]) ?>" alt="<?= e($c[3]) ?>" loading="lazy">
            <?php if ($last): ?><span class="hx-gal__more">+<?= $extra ?> <small>more</small></span><?php endif; ?>
          </a>
        <?php endif; ?>
      <?php endforeach; ?>
    </div>
  </div>
</section>
