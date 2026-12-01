<?php
$num = trim((string) setting('emergency_phone')) ?: trim((string) setting('phone'));
if ($num === '') return;
$wa = whatsapp_link(setting('whatsapp'), 'Hello, I need urgent help.'); ?>
<section class="hx-sos" aria-label="Emergency care">
  <div class="container">
    <div class="hx-sos__card" data-reveal>
      <div class="hx-sos__art" aria-hidden="true">
        <svg viewBox="0 0 240 120" width="240" height="120"><defs><linearGradient id="amb" x1="0" x2="0" y1="0" y2="1"><stop offset="0" stop-color="#fff"/><stop offset="1" stop-color="#e0f8eb"/></linearGradient></defs>
          <ellipse cx="120" cy="108" rx="104" ry="7" fill="#0b8a45" opacity=".14"/>
          <path d="M22 96V50a10 10 0 0 1 10-10h104a8 8 0 0 1 8 8v48z" fill="url(#amb)" stroke="#caf1dc" stroke-width="2"/>
          <path d="M144 56h34c5 0 9 2 12 6l16 20c2 3 3 6 3 10v4h-65z" fill="url(#amb)" stroke="#caf1dc" stroke-width="2"/>
          <path d="M154 62h22c3 0 5 1 7 3l11 14h-40z" fill="#bfdcf5"/>
          <rect x="22" y="76" width="168" height="8" fill="#e3242b"/>
          <rect x="22" y="84" width="168" height="3" fill="#0b8a45"/>
          <rect x="66" y="48" width="9" height="30" rx="2" fill="#e3242b"/><rect x="55.5" y="58.5" width="30" height="9" rx="2" fill="#e3242b"/>
          <rect x="116" y="30" width="26" height="10" rx="3" fill="#e3242b"/><rect x="118" y="25" width="22" height="6" rx="3" fill="#ff7a7a"/>
          <circle cx="58" cy="98" r="14" fill="#0a3d20"/><circle cx="58" cy="98" r="6" fill="#c1e9d4"/>
          <circle cx="170" cy="98" r="14" fill="#0a3d20"/><circle cx="170" cy="98" r="6" fill="#c1e9d4"/></svg>
      </div>
      <div class="hx-sos__txt">
        <span class="hx-sos__tag"><span class="hx-sos__dot"></span> <?= e($s['eyebrow'] ?: '24/7 Emergency') ?></span>
        <h2><?= e($s['title'] ?: 'Emergency Care, Always') ?></h2>
        <p><?= e($s['subtitle'] ?: 'Round the clock emergency services with advanced trauma care, ICU support and a dedicated medical team.') ?></p>
      </div>
      <div class="hx-sos__call">
        <a class="hx-sos__num" href="<?= e(tel_link($num)) ?>"><span class="hx-sos__ic"><?= icon('phone', 22) ?></span><span><small><?= e(t('emergency_label')) ?></small><strong><?= e($num) ?></strong></span></a>
        <a class="btn btn-outline" href="<?= e(url('contact.php')) ?>"><?= e(t('emergency_btn')) ?> <?= icon('arrow-right', 16) ?></a>
      </div>
    </div>
  </div>
</section>
