<?php
/* Shown above the footer on every inner page: three quick-help cards + a photo "Book an appointment" banner. */
$xPhone = trim((string) setting('phone')); $xSos = trim((string) setting('emergency_phone')) ?: $xPhone;
$xImg = page_hero_image(); ?>
<section class="hx-help" aria-label="Need help?">
  <div class="container hx-help__grid">
    <a class="hx-help__card" href="<?= e($xSos ? tel_link($xSos) : url('contact.php')) ?>"><span class="hx-help__ic hx-help__ic--red"><?= icon('ambulance', 24) ?></span><span><strong>Emergency 24×7</strong><small><?= e($xSos ?: 'Reach our emergency desk') ?></small></span><?= icon('arrow-right', 18) ?></a>
    <a class="hx-help__card" href="<?= e(url('doctors.php')) ?>"><span class="hx-help__ic"><?= icon('stethoscope', 24) ?></span><span><strong>Find a Doctor</strong><small>Search by name or speciality</small></span><?= icon('arrow-right', 18) ?></a>
   <a class="hx-help__card" href="<?= e(url('contact.php')) ?>">
    <span class="hx-help__ic hx-help__ic--gold">
        <?= icon('heart-pulse', 24) ?>
    </span>
    <span>
        <strong>Contact Us</strong>
        <small>Get in touch for  assistance</small>
    </span>
    <?= icon('arrow-right', 18) ?>
</a>
  </div>
</section>
<section class="hx-cta hx-cta--photo" style="--cta-img:url('<?= e($xImg) ?>')">
  <div class="container">
    <div class="hx-cta__card" data-reveal>
      <div class="hx-cta__txt">
        <span class="hx-cta__tag"><?= icon('calendar-check', 15) ?> Your health matters</span>
        <h2><?= e(setting('cta_title')) ?></h2>
        <p><?= e(setting('cta_text')) ?></p>
      </div>
      <div class="hx-cta__btns">
        <button type="button" class="btn btn-accent btn-lg btn-book" data-book data-doctor-id="" data-doctor-name=""><?= icon('calendar', 18) ?> <?= e(t('header_cta')) ?></button>
        <?php if ($xPhone): ?><a class="btn btn-ghost-light btn-lg" href="<?= e(tel_link($xPhone)) ?>"><?= icon('phone', 18) ?> <?= e($xPhone) ?></a><?php endif; ?>
      </div>
    </div>
  </div>
</section>
