<?php
/** Doctor profile page – /doctor/<slug>. Fully responsive: on phones the layout becomes one column with a sticky Book / Call / WhatsApp bar. */
require __DIR__ . '/includes/init.php';

$slug = preg_replace('/[^a-z0-9\-]/', '', strtolower((string) ($_GET['slug'] ?? '')));
$d = $slug ? fetch_one('SELECT * FROM doctors WHERE slug = ? AND is_active = 1 LIMIT 1', [$slug]) : null;
if (!$d) render_404('Doctor not found', 'This profile may have been moved or removed.');

$specs = fetch_all('SELECT s.id, s.name FROM specialties s JOIN doctor_specialties ds ON ds.specialty_id = s.id WHERE ds.doctor_id = ? ORDER BY s.name', [(int) $d['id']]);

$related = [];
if ($specs) {
    $ids = array_map(fn($x) => (int) $x['id'], $specs);
    $in  = implode(',', array_fill(0, count($ids), '?'));
    $related = fetch_all('SELECT ' . DOCTOR_CARD_COLS . " FROM doctors d
                           WHERE d.is_active = 1 AND d.id <> ? AND d.id IN (SELECT ds.doctor_id FROM doctor_specialties ds WHERE ds.specialty_id IN ($in))
                           ORDER BY d.is_pinned DESC, d.name LIMIT 3", array_merge([(int) $d['id']], $ids));
}

$tel   = tel_link($d['phone'] ?: setting('phone'));
$wa    = whatsapp_link($d['whatsapp'], 'Hello ' . $d['name'] . ', I would like to know more about consultation.');
$exp   = (int) $d['experience_years'];
$areas = split_list(str_replace(',', '|', (string) $d['expertise']));
$edu   = split_list($d['education']);
$work  = split_list($d['work_experience']);
$treat = split_list($d['treatments']);
$award = split_list($d['awards']);
$memb  = split_list($d['memberships']);
$langs = split_list(str_replace(',', '|', (string) $d['languages']));
$opd   = split_list($d['opd_timings']);
$social = member_social($d, 'social');
$about = trim((string) $d['about']);
$dmc   = trim((string) ($d['dmc_reg_no'] ?? ''));
$addr  = trim((string) ($d['address'] ?? ''));
$showSpouse = !empty($d['show_spouse']) && trim((string) ($d['spouse_name'] ?? '')) !== '';

/* Tabs – only for sections that have content */
$tabs = [];
if ($about !== '' || $areas)      $tabs['about']     = 'About';
if ($edu || $work)                $tabs['education'] = 'Education & Experience';
if ($treat)                       $tabs['treatments'] = 'Treatments';
if ($award || $memb)              $tabs['awards']    = 'Awards & Memberships';
if ($related)                     $tabs['related']   = 'Related Doctors';

$page_title = $d['name'] . ($d['designation'] ? ' – ' . $d['designation'] : '');
$meta_desc  = excerpt($about !== '' ? $about : ($d['name'] . ', ' . ($d['designation'] ?: 'Doctor') . ' at ' . setting('site_name') . '. Book an appointment online.'), 155);
$og_image   = $d['image'] ? (isset($_SERVER['HTTP_HOST']) ? ((!empty($_SERVER['HTTPS']) ? 'https://' : 'http://') . $_SERVER['HTTP_HOST']) : '') . upload_url($d['image']) : '';
$nav = 'doctors';
require __DIR__ . '/includes/header.php';
page_hero('Doctor Profile', '', ['Our Doctors' => url('doctors.php'), $d['name'] => null]);

$bookAttrs = 'data-book data-doctor-id="' . (int) $d['id'] . '" data-doctor-name="' . e($d['name']) . '" data-has-wa="' . ($wa ? 1 : 0) . '"';
?>
<section class="doc-profile">
  <div class="container doc-profile__grid">

    <aside class="doc-profile__side">
      <div class="profile-card" data-reveal="left">
        <img class="profile-card__photo" src="<?= e(doctor_img($d['image'], $d['photo_url'] ?? null)) ?>" alt="<?= e($d['name']) ?>" width="290" height="290" fetchpriority="high" referrerpolicy="no-referrer">
        <div class="profile-card__actions">
          <button type="button" class="btn btn-primary btn-block" <?= $bookAttrs ?>><?= icon('calendar', 16) ?> <?= e(t('doctor_book_btn')) ?></button>
          <?php if ($tel || $wa): ?>
          <div class="profile-card__row">
            <?php if ($tel): ?><a class="btn btn-outline" href="<?= e($tel) ?>"><?= icon('phone', 16) ?> Call</a><?php endif; ?>
            <?php if ($wa): ?><a class="btn btn-wa" href="<?= e($wa) ?>" target="_blank" rel="noopener"><?= icon('whatsapp', 16) ?> WhatsApp</a><?php endif; ?>
          </div>
          <?php endif; ?>
        </div>
        <?php if ($social): ?><div class="profile-card__social"><span>Follow</span><?= $social ?></div><?php endif; ?>
      </div>

      <?php if ($opd): ?>
      <div class="side-card" data-reveal="left">
        <h3><?= icon('clock', 18) ?> OPD Timings</h3>
        <ul class="timings"><?php foreach ($opd as $line): ?><li><?= e($line) ?></li><?php endforeach; ?></ul>
      </div>
      <?php endif; ?>

      <?php if ($d['location'] || $addr || $d['email']): ?>
      <div class="side-card" data-reveal="left">
        <h3><?= icon('map-pin', 18) ?> Consultation</h3>
        <?php if ($d['location']): ?><p><strong><?= e($d['location']) ?></strong></p><?php endif; ?>
        <?php if ($addr): ?><p><?= nl2br(e($addr)) ?></p><?php endif; ?>
        <?php if ($d['email']): ?><p><a href="mailto:<?= e($d['email']) ?>"><?= e($d['email']) ?></a></p><?php endif; ?>
      </div>
      <?php endif; ?>

      <?php if ($showSpouse): ?>
      <div class="side-card spouse-card" data-reveal="left">
        <h3><?= icon('users', 18) ?> Spouse</h3>
        <div class="spouse-card__row">
          <img class="spouse-card__photo" src="<?= e(doctor_img($d['spouse_image'] ?? null, $d['spouse_photo_url'] ?? null)) ?>" alt="<?= e($d['spouse_name']) ?>" width="72" height="72" loading="lazy" referrerpolicy="no-referrer">
          <div>
            <strong class="spouse-card__name"><?= e($d['spouse_name']) ?></strong>
            <?php if (!empty($d['spouse_speciality'])): ?><span class="spouse-card__spec"><?= e($d['spouse_speciality']) ?></span><?php endif; ?>
            <?php if (!empty($d['spouse_dmc_reg_no'])): ?><small class="spouse-card__dmc">DMC Reg. No.: <?= e($d['spouse_dmc_reg_no']) ?></small><?php endif; ?>
          </div>
        </div>
      </div>
      <?php endif; ?>
    </aside>

    <div class="doc-profile__main">
      <header class="doc-head" data-reveal="right">
        <h1><?= e($d['name']) ?></h1>
        <?php if ($d['designation']): ?><p class="doc-head__desig"><?= e($d['designation']) ?></p><?php endif; ?>
        <ul class="doc-head__meta">
          <?php if ($exp > 0): ?><li><?= icon('briefcase', 18) ?><span><?= $exp ?>+ years of experience</span></li><?php endif; ?>
          <?php if ($d['qualifications']): ?><li><?= icon('award', 18) ?><span><?= e($d['qualifications']) ?></span></li><?php endif; ?>
          <?php if ($dmc !== ''): ?><li><?= icon('check', 18) ?><span>DMC Reg. No.: <strong><?= e($dmc) ?></strong></span></li><?php endif; ?>
          <?php if ($d['location']): ?><li><?= icon('map-pin', 18) ?><span><?= e($d['location']) ?></span></li><?php endif; ?>
          <?php if ($langs): ?><li><?= icon('globe', 18) ?><span>Speaks <?= e(implode(', ', $langs)) ?></span></li><?php endif; ?>
        </ul>
        <?php if ($specs): ?>
        <div class="doc-head__specs"><?php foreach ($specs as $sp): ?><a class="chip" href="<?= e(url('doctors.php?spec[]=' . (int) $sp['id'])) ?>"><?= e($sp['name']) ?></a><?php endforeach; ?></div>
        <?php endif; ?>
      </header>

      <?php if (count($tabs) > 1): ?>
      <nav class="doc-tabs" aria-label="Profile sections"><?php foreach ($tabs as $id => $label): ?><a href="#sec-<?= e($id) ?>"><?= e($label) ?></a><?php endforeach; ?></nav>
      <?php endif; ?>

      <?php if (isset($tabs['about'])): ?>
      <section class="doc-sec" id="sec-about" data-reveal>
        <h2>About <?= e($d['name']) ?></h2>
        <?php if ($about !== ''): ?><div class="prose"><?= render_rich($about) ?></div><?php endif; ?>
        <?php if ($areas): ?>
          <h3 style="margin:22px 0 12px;font-size:1.05rem">Areas of expertise</h3>
          <ul class="tag-list"><?php foreach ($areas as $a): ?><li><?= e($a) ?></li><?php endforeach; ?></ul>
        <?php endif; ?>
      </section>
      <?php endif; ?>

      <?php if (isset($tabs['education'])): ?>
      <section class="doc-sec" id="sec-education" data-reveal>
        <h2>Education &amp; Experience</h2>
        <div class="<?= $edu && $work ? 'doc-grid-2' : '' ?>">
          <?php if ($edu): ?><div><h3 style="margin-bottom:12px;font-size:1.05rem">Education</h3><ul class="bullet-list"><?php foreach ($edu as $x): ?><li><?= e($x) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
          <?php if ($work): ?><div><h3 style="margin-bottom:12px;font-size:1.05rem">Work experience</h3><ul class="bullet-list"><?php foreach ($work as $x): ?><li><?= e($x) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
        </div>
      </section>
      <?php endif; ?>

      <?php if (isset($tabs['treatments'])): ?>
      <section class="doc-sec" id="sec-treatments" data-reveal>
        <h2>Treatments &amp; Procedures</h2>
        <ul class="tag-list"><?php foreach ($treat as $x): ?><li><?= e($x) ?></li><?php endforeach; ?></ul>
      </section>
      <?php endif; ?>

      <?php if (isset($tabs['awards'])): ?>
      <section class="doc-sec" id="sec-awards" data-reveal>
        <h2>Awards &amp; Memberships</h2>
        <div class="<?= $award && $memb ? 'doc-grid-2' : '' ?>">
          <?php if ($award): ?><div><h3 style="margin-bottom:12px;font-size:1.05rem">Awards</h3><ul class="bullet-list"><?php foreach ($award as $x): ?><li><?= e($x) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
          <?php if ($memb): ?><div><h3 style="margin-bottom:12px;font-size:1.05rem">Memberships</h3><ul class="bullet-list"><?php foreach ($memb as $x): ?><li><?= e($x) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
        </div>
      </section>
      <?php endif; ?>

      <section class="doc-sec doc-sec--cta" data-reveal>
        <h2 style="border:0;padding-bottom:0"><?= e(t('doctor_cta_title', ['{name}' => $d['name']])) ?></h2>
        <p style="margin:6px 0 18px"><?= e(t('doctor_cta_text')) ?></p>
        <button type="button" class="btn btn-primary btn-lg" <?= $bookAttrs ?>><?= icon('calendar', 18) ?> <?= e(t('doctor_book_btn')) ?></button>
      </section>

      <?php if ($related): ?>
      <div class="doc-related-wrap" id="sec-related">
        <div class="section__head" data-reveal style="margin:10px 0 18px"><div><span class="eyebrow"><?= e(t('doctor_related_eyebrow')) ?></span><h2 class="section__title" style="font-size:1.6rem"><?= e(t('doctor_related_title')) ?></h2></div></div>
        <div class="doc-related"><?php foreach ($related as $r) echo render_doctor_card($r); ?></div>
      </div>
      <?php endif; ?>
    </div>
  </div>

  <!-- Sticky action bar (phones / tablets only) -->
  <div class="doc-mbar">
    <button type="button" class="btn btn-primary" <?= $bookAttrs ?>><?= icon('calendar', 16) ?> <?= e(t('doctor_book_btn')) ?></button>
    <?php if ($tel): ?><a class="btn btn-call" href="<?= e($tel) ?>" aria-label="Call <?= e($d['name']) ?>"><?= icon('phone', 18) ?></a><?php endif; ?>
    <?php if ($wa): ?><a class="btn btn-wa" href="<?= e($wa) ?>" target="_blank" rel="noopener" aria-label="WhatsApp <?= e($d['name']) ?>"><?= icon('whatsapp', 18) ?></a><?php endif; ?>
  </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
