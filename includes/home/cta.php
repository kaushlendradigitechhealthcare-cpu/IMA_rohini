<section class="hx-cta" id="book">
  <div class="container">
    <div class="hx-cta__card" data-reveal>
      <div class="hx-cta__txt">
        <span class="hx-cta__tag"><?= icon('calendar-check', 15) ?> <?= e($s['eyebrow'] ?: 'Your health matters') ?></span>
        <h2><?= e($s['title'] ?: setting('cta_title')) ?></h2>
        <p><?= e($s['subtitle'] ?: setting('cta_text')) ?></p>
      </div>
      <div class="hx-cta__btns">
        <button type="button" class="btn btn-accent btn-lg btn-book" data-book data-doctor-id="" data-doctor-name=""><?= icon('calendar', 18) ?> <?= e($s['btn_text'] ?: t('header_cta')) ?></button>
        <?php if (setting('phone')): ?><a class="btn btn-ghost-light btn-lg" href="<?= e(tel_link(setting('phone'))) ?>"><?= icon('phone', 18) ?> <?= e(t('cta_call_btn')) ?> · <?= e(setting('phone')) ?></a><?php endif; ?>
      </div>
    </div>
  </div>
</section>
