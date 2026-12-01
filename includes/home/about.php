<?php
/* About Our Hospital – text/points: Admin > Site Settings > Home about. Strengths: Admin > Content > About Page Blocks (“Why choose us”). */
$why = fetch_all("SELECT title, content FROM about_sections WHERE section_type='why' AND is_active=1 ORDER BY sort_order, id LIMIT 4");
$whyIcons = ['shield-check', 'heart-pulse', 'users', 'award'];
$img = setting('about_image') ? upload_url(setting('about_image')) : asset('img/about-placeholder.png');
$points = split_list(str_replace('|', "\n", (string) setting('about_points'))); ?>
<section class="section hx-about">
  <div class="container hx-about__grid">
    <div class="hx-about__media" data-reveal="left">
      <div class="hx-about__photo"><img src="<?= e($img) ?>" alt="<?= e(setting('about_title')) ?>" loading="lazy"></div>
      <div class="hx-about__badge"><strong><?= e(setting('stat3_num', '25+')) ?></strong><span><?= e(setting('stat3_label', 'Years of Care')) ?></span></div>
      <div class="hx-about__chip"><?= icon('shield-check', 18) ?> <span><?= e(split_list(setting('accreditations'))[0] ?? 'Trusted Care') ?></span></div>
    </div>
    <div class="hx-about__body" data-reveal="right">
      <?php if (trim((string) $s['eyebrow']) !== ''): ?><span class="eyebrow"><?= e($s['eyebrow']) ?></span><?php endif; ?>
      <h2 class="section__title"><?= e($s['title'] ?: setting('about_title')) ?></h2>
      <?php if (trim((string) $s['subtitle']) !== ''): ?><p class="section__sub"><?= e($s['subtitle']) ?></p><?php endif; ?>
      <div class="prose hx-about__text"><?= nl2p(excerpt_paras(setting('about_text'), 2)) ?></div>
      <?php if ($points): ?><ul class="hx-ticks"><?php foreach (array_slice($points, 0, 4) as $pt): ?><li><?= icon('check', 16) ?> <?= e($pt) ?></li><?php endforeach; ?></ul><?php endif; ?>
      <?php if ($why): ?>
        <div class="hx-strengths">
          <?php foreach ($why as $i => $w): ?><div class="hx-strength"><span class="hx-strength__ic"><?= icon($whyIcons[$i % 4], 20) ?></span><div><strong><?= e($w['title']) ?></strong><small><?= e($w['content']) ?></small></div></div><?php endforeach; ?>
        </div>
      <?php endif; ?>
      <?php if ($s['btn_text'] && $s['btn_link']): ?><a class="btn btn-primary btn-lg" href="<?= e(link_href($s['btn_link'])) ?>"><?= e($s['btn_text']) ?> <?= icon('arrow-right', 16) ?></a><?php endif; ?>
    </div>
  </div>
</section>
