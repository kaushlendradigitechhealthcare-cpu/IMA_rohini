<?php
/**
 * Home page advertisement banner (auto-sliding).
 * Ads are managed in Admin > Home Page > Advertisements; position / visibility / heading in Admin > Home Sections.
 *
 * Why this section could stay invisible before (all fixed here):
 *   1. it waited for the scroll-reveal script (opacity 0) – it is now always visible,
 *   2. ads whose image file is missing on the server rendered as an empty box – they are now skipped
 *      (and logged-in admins get a clear note telling them which ad needs its image re-uploaded),
 *   3. the box was a fixed 16:5 crop – it now follows the real proportions of the uploaded banner.
 */
$rows = fetch_all('SELECT id,title,image,alt,link,button_text FROM ads WHERE is_active=1 AND ' . live_window() . ' ORDER BY sort_order, id DESC LIMIT 10');
if (!$rows) return;
$ads = []; $missing = []; $ratio = 99.0;
foreach ($rows as $a) {
    if (!upload_exists($a['image'])) { $missing[] = $a; continue; }
    $ads[] = $a;
    $file = __DIR__ . '/../../uploads/' . ltrim($a['image'], '/');
    $sz = is_file($file) ? @getimagesize($file) : false;
    if ($sz && $sz[1] > 0) $ratio = min($ratio, $sz[0] / $sz[1]);
}
if (!$ads) {
    if (is_admin_session() && $missing): ?>
<section class="hx-ads"><div class="container"><div class="hx-adnote"><?= icon('x-circle', 20) ?> <div><strong>Advertisement not shown</strong><span>The image file of “<?= e($missing[0]['title']) ?>” is missing on the server. Re-upload it in Admin &rsaquo; Home Page &rsaquo; Advertisements. (Only you see this note.)</span></div></div></div></section>
<?php endif;
    return;
}
$ratio = $ratio === 99.0 ? 3.0 : max(1.9, min(3.8, $ratio));
$multi = count($ads) > 1; ?>
<section class="hx-ads" aria-label="Advertisements">
  <div class="container">
    <?php section_head($s); ?>
    <div class="hx-adslider" data-adslider data-interval="5000" style="--ar:<?= round($ratio, 3) ?>" aria-roledescription="carousel">
      <div class="hx-adslider__viewport">
        <div class="hx-adslider__track">
          <?php foreach ($ads as $i => $a): $has = trim((string) $a['link']) !== ''; ?>
            <div class="hx-adslider__slide" aria-roledescription="slide" aria-label="<?= $i + 1 ?> of <?= count($ads) ?>">
              <?= linked_image($a, 'hx-adslider__img', $i > 0) ?>
              <?php if ($has): ?><span class="hx-adslider__cta"><?= link_button($a, 'btn btn-accent') ?></span><?php endif; ?>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
      <?php if ($multi): ?>
        <button class="hx-adslider__nav hx-adslider__prev" type="button" aria-label="Previous advertisement"><?= icon('chevron-left', 22) ?></button>
        <button class="hx-adslider__nav hx-adslider__next" type="button" aria-label="Next advertisement"><?= icon('chevron-right', 22) ?></button>
        <div class="hx-adslider__dots"><?php foreach ($ads as $i => $a): ?><button type="button" class="<?= $i === 0 ? 'is-active' : '' ?>" aria-label="Show advertisement <?= $i + 1 ?>"></button><?php endforeach; ?></div>
      <?php endif; ?>
    </div>
  </div>
</section>
