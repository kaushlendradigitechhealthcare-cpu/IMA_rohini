<?php
/* Advanced Facilities – Admin > Home Page > Facilities. With a photo = big photo card, without = icon tile. */
$all = fetch_all('SELECT id,title,description,image,icon,link FROM facilities WHERE is_active=1 ORDER BY sort_order, id LIMIT 16');
if (!$all) return;
$photos = []; $tiles = [];
foreach ($all as $f) { if ($f['image'] && upload_exists($f['image'])) $photos[] = $f; else $tiles[] = $f; }
$photos = array_slice($photos, 0, 4); $tiles = array_slice($tiles, 0, 4); ?>
<section class="hx-fac" id="facilities">
  <div class="container">
    <div class="hx-fac__panel">
      <div class="hx-fac__head" data-reveal>
        <?php if (trim((string) $s['eyebrow']) !== ''): ?><span class="eyebrow eyebrow--light"><?= e($s['eyebrow']) ?></span><?php endif; ?>
       
        <?php if (trim((string) $s['subtitle']) !== ''): ?><p><?= e($s['subtitle']) ?></p><?php endif; ?>
        <?php if (trim((string) $s['btn_text']) !== '' && trim((string) $s['btn_link']) !== ''): ?><a class="btn btn-light btn-lg" href="<?= e(link_href($s['btn_link'])) ?>"><?= e($s['btn_text']) ?> <?= icon('arrow-right', 16) ?></a><?php endif; ?>
      </div>
      <?php if ($photos): ?>
      <div class="hx-fac__photos">
        <?php foreach ($photos as $i => $f): $tag = trim((string) $f['link']) !== '' ? 'a' : 'div'; ?>
          <<?= $tag ?> class="hx-fac__card" data-reveal style="--i:<?= $i ?>"<?= $tag === 'a' ? ' href="' . e(link_href($f['link'])) . '"' : '' ?>>
            <img src="<?= e(upload_url($f['image'])) ?>" alt="<?= e($f['title']) ?>" loading="lazy">
            <span class="hx-fac__cap"><strong><?= e($f['title']) ?></strong><?php if ($f['description']): ?><small><?= e($f['description']) ?></small><?php endif; ?></span>
          </<?= $tag ?>>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
      <?php if ($tiles): ?>
      <ul class="hx-fac__tiles<?= $photos ? '' : ' hx-fac__tiles--solo' ?>">
        <?php foreach ($tiles as $i => $f): ?>
          <li data-reveal style="--i:<?= $i ?>"><span class="hx-fac__ic"><?= icon($f['icon'] ?: 'activity', 22) ?></span><div><strong><?= e($f['title']) ?></strong><?php if ($f['description']): ?><small><?= e($f['description']) ?></small><?php endif; ?></div></li>
        <?php endforeach; ?>
      </ul>
      <?php endif; ?>
    </div>
  </div>
</section>
