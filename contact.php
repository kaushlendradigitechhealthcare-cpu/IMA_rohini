<?php
require __DIR__ . '/includes/init.php';
require_once __DIR__ . '/includes/map.php';
$page_title = t('contact_title'); $meta_desc = 'Send an inquiry to our care team, or call / WhatsApp us.'; $nav = 'contact';
$mapSrc  = map_embed_url();
$mapLink = map_link_url();
$phone   = trim((string) setting('phone'));
$email   = trim((string) setting('email'));
$wa      = whatsapp_link(setting('whatsapp'), 'Hello, I would like some help.');
$hours   = split_list(setting('working_hours'));
require __DIR__ . '/includes/header.php';
?>
<?php page_hero(t('contact_title'), t('contact_sub'), ['Contact Us' => null]); ?>

<?php if ($phone || $wa || $email || $mapLink): ?>
<section class="cx-quick" aria-label="Quick contact">
  <div class="container">
    <ul class="cx-cards">
      <?php if ($phone): ?><li><a class="cx-card" href="<?= e(tel_link($phone)) ?>" data-reveal style="--i:0"><span class="mv-ic"><?= icon('phone', 20) ?></span><span><small>Call us</small><strong><?= e($phone) ?></strong></span></a></li><?php endif; ?>
      <?php if ($wa): ?><li><a class="cx-card cx-card--wa" href="<?= e($wa) ?>" target="_blank" rel="noopener" data-reveal style="--i:1"><span class="mv-ic"><?= icon('whatsapp', 20) ?></span><span><small>WhatsApp</small><strong>Chat with us</strong></span></a></li><?php endif; ?>
      <?php if ($email): ?><li><a class="cx-card" href="mailto:<?= e($email) ?>" data-reveal style="--i:2"><span class="mv-ic"><?= icon('mail', 20) ?></span><span><small>Email us</small><strong><?= e($email) ?></strong></span></a></li><?php endif; ?>
      <?php if ($mapLink): ?><li><a class="cx-card" href="<?= e($mapLink) ?>" target="_blank" rel="noopener" data-reveal style="--i:3"><span class="mv-ic"><?= icon('map-pin', 20) ?></span><span><small>Find us</small><strong><?= e(t('contact_directions_btn')) ?></strong></span></a></li><?php endif; ?>
    </ul>
  </div>
</section>
<?php endif; ?>

<section class="section"><div class="container contact-grid cx-grid">
  <div class="cx-info" data-reveal="left">
    <div>
      <h2 class="section__title"><?= e(t('contact_info_title')) ?></h2>
      <p style="margin-top:12px"><?= e(t('contact_info_text')) ?></p>
    </div>
    <?php if (setting('address')): ?>
    <ul class="ilist">
      <li><span class="mv-ic"><?= icon('map-pin', 20) ?></span><div><strong><?= e(t('contact_address_title')) ?></strong><p><?= e(setting('address')) ?></p></div></li>
    </ul>
    <?php endif; ?>
    <?php if ($hours): ?>
    <div class="cx-box">
      <h3><?= e(t('contact_hours_title')) ?></h3>
      <ul class="cx-hours">
        <?php foreach ($hours as $h):
          if (preg_match('~^(.{1,40}?):\s+(.+)$~u', $h, $m)): ?>
            <li><span><?= icon('clock', 14) ?> <?= e($m[1]) ?></span><strong><?= e($m[2]) ?></strong></li>
          <?php else: ?>
            <li><span><?= icon('clock', 14) ?> <?= e($h) ?></span></li>
          <?php endif;
        endforeach; ?>
      </ul>
    </div>
    <?php endif; ?>
    <?= social_icons([], 'social social--dark') ?>
  </div>

  <div class="contact-form-card" data-reveal="right">
    <h3><?= e(t('contact_form_title')) ?></h3>
    <form method="post" id="contactForm" novalidate>
      <?= csrf_field() ?>
      <input type="text" name="website" class="hp" tabindex="-1" autocomplete="off" aria-hidden="true">
      <div class="grid-2">
        <div class="field"><label for="cName">Your Name *</label><input id="cName" name="name" type="text" required maxlength="120" autocomplete="name"></div>
        <div class="field"><label for="cPhone">Mobile Number</label><input id="cPhone" name="phone" type="tel" maxlength="20" autocomplete="tel"></div>
        <div class="field"><label for="cEmail">Email</label><input id="cEmail" name="email" type="email" maxlength="150" autocomplete="email"></div>
        <div class="field"><label for="cSubject">Subject</label><input id="cSubject" name="subject" type="text" maxlength="150"></div>
      </div>
      <div class="field"><label for="cMsg">Message *</label><textarea id="cMsg" name="message" rows="5" required maxlength="1500"></textarea></div>
      <p class="form-error" id="contactError" role="alert" hidden></p>
      <p class="form-ok" id="contactOk" role="status" hidden>
<?= e(t('contact_success')) ?></p>
      <button class="btn btn-primary btn-lg btn-block" type="submit" id="contactSubmit"><?= icon('send', 18) ?> <?= e(t('contact_btn')) ?></button>
      <p class="cx-form-note"><?= icon('shield', 14) ?> <?= e(t('contact_form_note')) ?></p>
    </form>
  </div>
</div></section>

<?php if ($mapSrc): ?>
<section class="cx-map" aria-label="Map">
  <div class="container" data-reveal>
    <div class="cx-map__frame">
      <iframe src="<?= e($mapSrc) ?>" loading="lazy" referrerpolicy="no-referrer-when-downgrade" title="Hospital location on Google Maps" allowfullscreen></iframe>
      <div class="cx-map__card">
        <h3><?= e(t('contact_map_title')) ?></h3>
        <?php if (setting('address')): ?><p><?= e(setting('address')) ?></p><?php endif; ?>
        <?php if ($mapLink): ?><a class="btn btn-primary" href="<?= e($mapLink) ?>" target="_blank" rel="noopener"><?= icon('map-pin', 16) ?> <?= e(t('contact_directions_btn')) ?></a><?php endif; ?>
      </div>
    </div>
  </div>
</section>
<?php endif; ?>
<?php home_part('visit'); home_part('faq'); ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
