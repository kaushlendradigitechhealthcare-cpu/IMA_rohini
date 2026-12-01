<?php
require __DIR__ . '/includes/init.php';

$values     = fetch_all("SELECT title, content, image FROM about_sections WHERE section_type='value' AND is_active=1 ORDER BY sort_order, id LIMIT 12");
$why        = fetch_all("SELECT title, content FROM about_sections WHERE section_type='why' AND is_active=1 ORDER BY sort_order, id LIMIT 12");
$milestones = fetch_all("SELECT title, content FROM about_sections WHERE section_type='milestone' AND is_active=1 ORDER BY sort_order, id LIMIT 12");
$team       = featured_members(8);
$testis     = fetch_all('SELECT name, subtitle, message, rating FROM testimonials WHERE is_active=1 ORDER BY sort_order, id DESC LIMIT 3');
$accr       = split_list(setting('accreditations'));
$valueIcons = ['heart', 'award', 'shield', 'star', 'check', 'user'];

$page_title = t('about_hero_title');
$meta_desc  = excerpt(setting('story'), 155);
$nav = '';
require __DIR__ . '/includes/header.php';
page_hero(t('about_hero_title') . ' ' . setting('site_name'), t('about_hero_sub') ?: setting('tagline'), ['About Us' => null]);
?>

<section class="section">
  <div class="container about-home__grid">
    <div class="about-home__media" data-reveal="left"><img src="<?= e(setting('about_image') ? upload_url(setting('about_image')) : asset('img/about-placeholder.png')) ?>" alt="Our hospital" loading="lazy"></div>
    <div data-reveal="right">
      <span class="eyebrow"><?= e(t('about_story_eyebrow')) ?></span>
      <h2 class="section__title"><?= e(setting('about_title')) ?></h2>
      <div class="prose" style="margin-top:18px"><?= render_rich(setting('story')) ?></div>
    </div>
  </div>
</section>

<section class="stats">
  <div class="container stats__grid">
    <?php for ($i = 1; $i <= 4; $i++): if (!setting("stat{$i}_num")) continue; ?>
      <div class="stat" data-reveal style="--i:<?= $i ?>"><strong><?= e(setting("stat{$i}_num")) ?></strong><span><?= e(setting("stat{$i}_label")) ?></span></div>
    <?php endfor; ?>
  </div>
</section>

<section class="section">
  <div class="container mv-grid">
    <div class="mv-card" data-reveal="left"><span class="mv-ic"><?= icon('target', 26) ?></span><h3><?= e(t('about_mission_title')) ?></h3><p><?= e(setting('mission')) ?></p></div>
    <div class="mv-card" data-reveal="right"><span class="mv-ic"><?= icon('compass', 26) ?></span><h3><?= e(t('about_vision_title')) ?></h3><p><?= e(setting('vision')) ?></p></div>
  </div>
</section>

<?php if ($values): ?>
<section class="section section--tint">
  <div class="container">
    <div class="section__head section__head--center" data-reveal><div><span class="eyebrow"><?= e(t('about_values_eyebrow')) ?></span><h2 class="section__title"><?= e(t('about_values_title')) ?></h2></div></div>
    <div class="value-grid">
      <?php foreach ($values as $i => $v): ?>
        <div class="value-card" data-reveal style="--i:<?= $i % 4 ?>"><span class="mv-ic"><?= icon($valueIcons[$i % count($valueIcons)], 24) ?></span><h3><?= e($v['title']) ?></h3><p><?= e($v['content']) ?></p></div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<?php if ($why): ?>
<section class="section">
  <div class="container">
    <div class="section__head section__head--center" data-reveal><div><span class="eyebrow"><?= e(t('about_why_eyebrow')) ?></span><h2 class="section__title"><?= e(t('about_why_title')) ?></h2></div></div>
    <div class="why-grid">
      <?php foreach ($why as $i => $w): ?>
        <div class="why-card" data-reveal style="--i:<?= $i % 4 ?>"><span class="why-num"><?= str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) ?></span><h3><?= e($w['title']) ?></h3><p><?= e($w['content']) ?></p></div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<?php if ($milestones): ?>
<section class="section section--tint">
  <div class="container">
    <div class="section__head section__head--center" data-reveal><div><span class="eyebrow"><?= e(t('about_miles_eyebrow')) ?></span><h2 class="section__title"><?= e(t('about_miles_title')) ?></h2></div></div>
    <ol class="timeline">
      <?php foreach ($milestones as $i => $m): ?><li data-reveal style="--i:<?= $i % 3 ?>"><span class="timeline__year"><?= e($m['title']) ?></span><p><?= e($m['content']) ?></p></li><?php endforeach; ?>
    </ol>
  </div>
</section>
<?php endif; ?>

<?php if ($team): ?>
<section class="section">
  <div class="container">
    <div class="section__head section__head--center" data-reveal><div><span class="eyebrow"><?= e(t('about_team_eyebrow')) ?></span><h2 class="section__title"><?= e(t('about_team_title')) ?></h2></div></div>
    <div class="team-grid">
      <?php foreach ($team as $i => $t): ?><div data-reveal style="--i:<?= $i % 4 ?>"><?php include __DIR__ . '/includes/person_card.php'; ?></div><?php endforeach; ?>
    </div>
    <p style="text-align:center;margin-top:36px"><a class="btn btn-outline" href="<?= e(url('team/directory-committee')) ?>">View the full committee <?= icon('arrow-right', 16) ?></a></p>
  </div>
</section>
<?php endif; ?>

<?php if ($accr): ?>
<section class="section section--tint section--tight">
  <div class="container">
    <div class="section__head section__head--center" data-reveal><div><span class="eyebrow"><?= e(t('about_accr_eyebrow')) ?></span><h2 class="section__title"><?= e(t('about_accr_title')) ?></h2></div></div>
    <ul class="accr"><?php foreach ($accr as $i => $a): ?><li data-reveal="zoom" style="--i:<?= $i % 5 ?>"><?= icon('shield', 20) ?> <?= e($a) ?></li><?php endforeach; ?></ul>
  </div>
</section>
<?php endif; ?>

<?php if ($testis): ?>
<section class="section">
  <div class="container">
    <div class="section__head section__head--center" data-reveal><div><span class="eyebrow"><?= e(t('about_testi_eyebrow')) ?></span><h2 class="section__title"><?= e(t('about_testi_title')) ?></h2></div></div>
    <div class="testi-grid">
      <?php foreach ($testis as $i => $t): ?>
        <blockquote class="testi" data-reveal style="--i:<?= $i ?>"><div class="stars"><?php for ($k = 0; $k < (int) $t['rating']; $k++) echo icon('star', 16); ?></div><p><?= e($t['message']) ?></p><footer><div><strong><?= e($t['name']) ?></strong><span><?= e($t['subtitle']) ?></span></div></footer></blockquote>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<?php home_part('facilities'); home_part('gallery'); home_part('insurance'); home_part('faq'); ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
