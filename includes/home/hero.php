<?php
/**
 * Hero + doctor search.
 * Text  : Admin > Home Sections > “Hero & doctor search” (small label, heading, sub-text, secondary button). *Words in stars* are highlighted.
 * Media : Admin > Home Page > Hero Banners – each slide is a picture OR a video (MP4/WebM upload, YouTube or .mp4 link). The hospital photo is always first.  Counters / ticks: Site Settings (stats, accreditations).
 */
$banners = fetch_all('SELECT id,title,media_type,image,video_file,video_url,alt,link,button_text FROM banners WHERE is_active=1 ORDER BY sort_order, id DESC LIMIT 6');
$banners = array_values(array_filter($banners, function ($b) {
    if (($b['media_type'] ?? 'image') === 'video') return ($b['video_file'] && upload_exists($b['video_file'])) || youtube_id($b['video_url']) !== '' || is_video_file_url($b['video_url']);
    return upload_exists($b['image']);
}));
/* Option A: the hospital photo comes first, then any real banners (demo placeholder graphics are skipped). */
$heroPhoto = null;
foreach (['hero_image', 'about_image'] as $hk) { $hv = trim((string) setting($hk)); if ($hv !== '' && upload_exists($hv)) { $heroPhoto = $hv; break; } }
if ($heroPhoto === null) $heroPhoto = '__bundled__';
$banners = array_values(array_filter($banners, fn($b) => ($b['media_type'] ?? 'image') === 'video' || !preg_match('~^demo/~', (string) $b['image'])));
$departments = all_specialties();
$conditions  = split_list(str_replace('|', "\n", (string) setting('hero_conditions')));
$chips = featured_specialties(6);
$ticks = array_slice(split_list(setting('accreditations')), 0, 3);
$sos   = trim((string) setting('emergency_phone')) ?: trim((string) setting('phone'));
$eyebrow = trim((string) $s['eyebrow']) ?: 'Your Health, Our Priority';
$title   = trim((string) $s['title']) ?: 'Advanced Care Today for a *Healthier Tomorrow*';
$lead    = trim((string) $s['subtitle']) ?: setting('meta_description');
$titleHtml = preg_replace('/\*(.+?)\*/u', '<em>$1</em>', e($title));
$tagline = trim((string) setting('hero_tagline', 'Caring Heals Faster'));
?>
<section class="hx-hero" aria-label="Welcome">
  <div class="hx-hero__bg" aria-hidden="true"><span></span><span></span></div>
  <div class="container hx-hero__grid">
    <div class="hx-hero__copy">
      <span class="hx-pill"><?= icon('sparkles', 14) ?> <?= e($eyebrow) ?></span>
      <h1 class="hx-hero__title"><?= $titleHtml ?></h1>
      <?php if ($lead !== ''): ?><p class="hx-hero__lead"><?= e($lead) ?></p><?php endif; ?>
      <div class="hx-hero__cta">
        <button type="button" class="btn btn-accent btn-lg btn-book" data-book data-doctor-id="" data-doctor-name=""><?= icon('calendar', 18) ?> <?= e(t('header_cta')) ?></button>
        <?php if (trim((string) $s['btn_text']) !== '' && trim((string) $s['btn_link']) !== ''): ?><a class="btn btn-outline btn-lg" href="<?= e(link_href($s['btn_link'])) ?>"><?= e($s['btn_text']) ?> <?= icon('arrow-right', 16) ?></a><?php endif; ?>
      </div>
    </div>

    <div class="hx-hero__media">
      <div class="hx-frame" data-fader data-interval="<?= (int) setting('hero_interval', 5000) ?>" aria-roledescription="carousel" aria-label="Featured pictures">
        <figure class="hx-frame__slide is-active"><img src="<?= e($heroPhoto === '__bundled__' ? asset('img/about-placeholder.png') : upload_url($heroPhoto)) ?>" alt="<?= e(setting('site_name')) ?>" fetchpriority="high"></figure>
        <?php if ($banners): foreach ($banners as $i => $b): $href = link_href($b['link'] ?? '');
          $isVideo = ($b['media_type'] ?? 'image') === 'video';
          $poster = !empty($b['image']) && upload_exists($b['image']) ? upload_url($b['image']) : '';
          $label = $b['alt'] ?: $b['title'];
          $capText = trim((string) $b['button_text']) ?: 'Learn More';
          $ext = $href !== '' && preg_match('~^https?://~i', $href) && stripos($href, $_SERVER['HTTP_HOST'] ?? '') === false ? ' target="_blank" rel="noopener"' : '';
          if ($isVideo):
            $yt = $b['video_file'] ? '' : youtube_id($b['video_url']);
            $src = $b['video_file'] ? upload_url($b['video_file']) : (is_video_file_url($b['video_url']) ? trim($b['video_url']) : '');
            $mime = ['webm' => 'video/webm', 'ogv' => 'video/ogg', 'ogg' => 'video/ogg'][strtolower(pathinfo(parse_url($src, PHP_URL_PATH) ?: '', PATHINFO_EXTENSION))] ?? 'video/mp4'; ?>
          <figure class="hx-frame__slide is-video" data-video-slide>
            <?php if ($src !== ''): ?>
              <video class="hx-video" muted playsinline preload="metadata" aria-label="<?= e($label) ?>"<?= $poster !== '' ? ' poster="' . e($poster) . '"' : '' ?> data-hxvideo>
                <source src="<?= e($src) ?>#t=0.1" type="<?= e($mime) ?>">
              </video>
              <div class="hx-vctl">
                <button type="button" class="is-paused" data-vplay aria-label="Play video"><?= icon('play', 16) ?></button>
                <button type="button" data-vmute aria-label="Unmute video" aria-pressed="false"><svg class="icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M11 5 6 9H2v6h4l5 4z"/><g data-on hidden><path d="M15.5 8.5a5 5 0 0 1 0 7"/><path d="M19 5a10 10 0 0 1 0 14"/></g><g data-off><path d="m22 9-6 6"/><path d="m16 9 6 6"/></g></svg></button>
              </div>
            <?php else: ?>
              <button type="button" class="hx-yt" data-yt="<?= e($yt) ?>" aria-label="Play video: <?= e($label) ?>">
                <img src="<?= e($poster !== '' ? $poster : 'https://i.ytimg.com/vi/' . $yt . '/hqdefault.jpg') ?>" alt="<?= e($label) ?>"<?= $i === 0 ? '' : ' loading="lazy"' ?>>
                <span class="hx-yt__play"><?= icon('play', 30) ?></span>
              </button>
            <?php endif; ?>
            <?php if ($href !== ''): ?><a class="hx-frame__cap" href="<?= e($href) ?>"<?= $ext ?> tabindex="-1"><?= e($capText) ?> <?= icon('arrow-right', 14) ?></a><?php endif; ?>
          </figure>
          <?php else:
          $wide = false; $bf = __DIR__ . '/../../uploads/' . ltrim((string) $b['image'], '/');
          if (is_file($bf) && ($sz = @getimagesize($bf)) && $sz[1] > 0) $wide = ($sz[0] / $sz[1]) > 1.6; elseif (is_file($bf) && preg_match('~\.svg$~i', $bf)) $wide = true; ?>
          <figure class="hx-frame__slide<?= $wide ? ' is-wide' : '' ?>"<?= $wide ? ' style="--bg:url(\'' . e(upload_url($b['image'])) . '\')"' : '' ?>>
            <?php if ($href !== ''): ?><a href="<?= e($href) ?>"<?= $ext ?> tabindex="-1"><?php endif; ?>
              <img src="<?= e(upload_url($b['image'])) ?>" alt="<?= e($label) ?>" loading="lazy">
            <?php if ($href !== ''): ?></a><figcaption><?= e($capText) ?> <?= icon('arrow-right', 14) ?></figcaption><?php endif; ?>
          </figure>
          <?php endif; ?>
        <?php endforeach; endif; ?>
        <?php if ($banners): ?><div class="hx-frame__dots"><button type="button" class="is-active" aria-label="Show picture 1"></button><?php foreach ($banners as $i => $b): ?><button type="button" class="" aria-label="Show picture <?= $i + 2 ?>"></button><?php endforeach; ?></div><?php endif; ?>
      </div>
      <?php if ($tagline !== ''): ?><span class="hx-hero__script" aria-hidden="true"><?= e($tagline) ?> <?= icon('heart', 18) ?></span><?php endif; ?>
    </div>
  </div>

  <div class="container hx-search-wrap">
    <form class="hx-search" action="<?= e(url('doctors.php')) ?>" method="get" role="search" data-herosearch>
      <div class="hx-search__field hx-search__field--grow suggest-wrap">
        <?= icon('search', 20) ?>
        <input type="search" name="q" placeholder="<?= e(t('search_placeholder')) ?>" autocomplete="off" data-suggest aria-label="Search doctors by name or speciality">
        <div class="suggest" hidden></div>
      </div>
      <label class="hx-search__field"><?= icon('layers', 20) ?>
        <select name="spec[]" aria-label="Department"><option value=""><?= e(t('hero_dept_ph')) ?></option>
          <?php foreach ($departments as $d): ?><option value="<?= (int) $d['id'] ?>"><?= e($d['name']) ?></option><?php endforeach; ?></select>
      </label>
      <?php if ($conditions): ?>
      <label class="hx-search__field"><?= icon('activity', 20) ?>
        <select name="cond" aria-label="Condition"><option value=""><?= e(t('hero_cond_ph')) ?></option>
          <?php foreach ($conditions as $c): ?><option value="<?= e($c) ?>"><?= e($c) ?></option><?php endforeach; ?></select>
      </label>
      <?php endif; ?>
      <button class="btn btn-primary hx-search__btn" type="submit"><?= icon('search', 18) ?> <?= e(t('search_btn')) ?></button>
    </form>
  </div>
  <?php if (basename($_SERVER['SCRIPT_NAME']) === 'index.php') { $s_hero = $s; include __DIR__ . '/stats.php'; $s = $s_hero; } ?>
</section>
