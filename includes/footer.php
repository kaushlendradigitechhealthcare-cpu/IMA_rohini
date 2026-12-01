</main>
<?php if (($nav ?? '') !== 'home' && empty($no_extras)) require __DIR__ . '/page_extras.php'; ?>

<?php
$fLogo  = setting('logo');
$fHours = split_list(setting('working_hours'));
$fSos   = trim((string) setting('emergency_phone')) ?: trim((string) setting('phone'));
$fLegal = array_values(array_filter(setting_pairs('footer_legal', 6, true), fn($l) => link_is_live($l[1])));
$fDeps  = nav_departments(7);
?>
<footer class="site-footer">
  <div class="container footer__grid">
    <div class="footer__brand">
      <a class="brand brand--light" href="<?= e(url()) ?>">
        <?php if ($fLogo): ?><span class="footer__logo"><img src="<?= e(upload_url($fLogo)) ?>" alt="<?= e(setting('site_name')) ?>" height="64"></span><?php else: ?>
        <span class="brand__mark"><?= icon('heart', 22) ?></span><span class="brand__txt"><span class="brand__name"><?= e(setting('site_name')) ?></span></span><?php endif; ?>
      </a>
      <p class="footer__about"><?= e(setting('tagline')) ?></p>
      <?= social_icons([], 'social social--light') ?>
      <button type="button" class="btn btn-accent footer__book" data-book data-doctor-id="" data-doctor-name=""><?= icon('calendar', 16) ?> <?= e(t('header_cta')) ?></button>
    </div>
    <div>
      <h4><?= e(t('footer_links_title')) ?></h4>
      <ul class="footer__links">
        <?php foreach (menu_tree('footer') as $it): ?><li><a href="<?= e(link_href($it['url'])) ?>"<?= $it['open_new'] ? ' target="_blank" rel="noopener"' : '' ?>><?= e($it['label']) ?></a></li><?php endforeach; ?>
      </ul>
    </div>
    <div>
      <h4><?= e(t('footer_specs_title')) ?></h4>
      <ul class="footer__links">
        <?php foreach ($fDeps as $s): ?><li><a href="<?= e(url('doctors.php?spec[]=' . (int) $s['id'])) ?>"><?= e($s['name']) ?></a></li><?php endforeach; ?>
        <li><a href="<?= e(url('doctors.php')) ?>">View all <?= icon('arrow-right', 13) ?></a></li>
      </ul>
    </div>
    <div>
      <h4><?= e(t('footer_contact_title')) ?></h4>
      <ul class="footer__contact">
        <?php if (setting('address')): ?><li><?= icon('map-pin', 16) ?> <span><?= e(setting('address')) ?></span></li><?php endif; ?>
        <?php if ($fSos !== ''): ?><li><?= icon('ambulance', 16) ?> <span><?= e(t('topbar_emergency')) ?>: <a href="<?= e(tel_link($fSos)) ?>"><?= e($fSos) ?></a></span></li><?php endif; ?>
        <?php if (setting('phone') && setting('phone') !== $fSos): ?><li><?= icon('phone', 16) ?> <a href="<?= e(tel_link(setting('phone'))) ?>"><?= e(setting('phone')) ?></a></li><?php endif; ?>
        <?php if (setting('email')): ?><li><?= icon('mail', 16) ?> <a href="mailto:<?= e(setting('email')) ?>"><?= e(setting('email')) ?></a></li><?php endif; ?>
        <?php if ($fHours): ?><li><?= icon('clock', 16) ?> <span><?php foreach ($fHours as $h): ?><?= e($h) ?><br><?php endforeach; ?></span></li><?php endif; ?>
      </ul>
    </div>
  </div>
  <div class="footer__bar"><div class="container footer__bar-in">
    <span><?= e(t('footer_copyright')) ?></span>
    <?php if ($fLegal): ?><nav class="footer__legal" aria-label="Legal"><?php foreach ($fLegal as $l): ?><a href="<?= e(link_href($l[1])) ?>"><?= e($l[0]) ?></a><?php endforeach; ?></nav><?php endif; ?>
  </div></div>
</footer>

<!-- Floating buttons (right side, stacked bottom to top) -->
<div class="float-stack" id="floatStack">
  <button type="button" class="float-btn float-top" id="toTop" aria-label="Back to top" hidden><?= icon('arrow-up', 22) ?></button>
  <?php if (setting('show_chatbot', '1') === '1'): ?>
    <button type="button" class="float-btn float-bot" id="botOpen" aria-label="Chat with us"><?= icon('bot', 24) ?></button>
  <?php endif; ?>
  <?php if (setting('phone')): ?><a class="float-btn float-call" href="<?= e(tel_link(setting('phone'))) ?>" aria-label="Call us"><?= icon('phone', 24) ?></a><?php endif; ?>
  <?php if (setting('whatsapp')): ?><a class="float-btn float-wa" href="<?= e(whatsapp_link(setting('whatsapp'), 'Hello, I need some help.')) ?>" target="_blank" rel="noopener" aria-label="WhatsApp us"><?= icon('whatsapp', 26) ?></a><?php endif; ?>
</div>

<?php if (($nav ?? '') !== 'home') include __DIR__ . '/ad_float.php'; /* on the home page the ads are a section (includes/home/ads.php) */ ?>

<!-- Chat bot -->
<?php if (setting('show_chatbot', '1') === '1'): ?>
<section class="bot" id="bot" hidden aria-label="Chat assistant">
  <header class="bot__head"><span><?= icon('bot', 20) ?> Ask <?= e(setting('site_name')) ?></span><button type="button" id="botClose" aria-label="Close chat"><?= icon('x', 18) ?></button></header>
  <div class="bot__msgs" id="botMsgs" aria-live="polite"></div>
  <div class="bot__quick" id="botQuick">
    <button type="button" data-q="appointment">Book appointment</button>
    <button type="button" data-q="timing">Timings</button>
    <button type="button" data-q="cancer">Cancer care</button>
    <button type="button" data-q="address">Address</button>
  </div>
  <form class="bot__form" id="botForm" autocomplete="off">
    <input type="text" id="botInput" placeholder="Type your question…" maxlength="120" aria-label="Your question">
    <button type="submit" aria-label="Send"><?= icon('send', 18) ?></button>
  </form>
</section>
<?php endif; ?>

<!-- Appointment modal (doctor card + detail page + header button) -->
<div class="modal" id="apptModal" role="dialog" aria-modal="true" aria-labelledby="apptTitle" hidden>
  <div class="modal__box">
    <button class="modal__close" type="button" data-close aria-label="Close"><?= icon('x', 22) ?></button>
    <div id="apptFormWrap">
      <h3 id="apptTitle"><?= e(t('appt_title')) ?></h3>
      <p class="modal__sub" id="apptSub"><?= e(t('appt_sub')) ?></p>
      <form id="apptForm" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="doctor_id" id="apptDoctorId">
        <input type="text" name="website" class="hp" tabindex="-1" autocomplete="off" aria-hidden="true">
        <div class="field" id="apptDoctorPick" hidden>
          <label for="apptDoctorSearch">Choose Doctor <small>(optional)</small></label>
          <div class="suggest-wrap">
            <input type="text" id="apptDoctorSearch" placeholder="Type doctor name…" autocomplete="off">
            <div class="suggest" id="apptDoctorList" hidden></div>
          </div>
        </div>
        <div class="field is-doc" id="apptDoctorShown" hidden><label>Doctor</label><div class="doc-chip"><span id="apptDoctorName"></span> <button type="button" id="apptDoctorClear" aria-label="Change doctor"><?= icon('x', 14) ?></button></div></div>
        <div class="grid-2">
          <div class="field"><label for="apptName">Your Name *</label><input type="text" id="apptName" name="name" required maxlength="120"></div>
          <div class="field"><label for="apptPhone">Mobile Number *</label><input type="tel" id="apptPhone" name="phone" required maxlength="20" inputmode="tel"></div>
          <div class="field"><label for="apptEmail">Email</label><input type="email" id="apptEmail" name="email" maxlength="150"></div>
          <div class="field"><label for="apptDate">Preferred Date</label><input type="date" id="apptDate" name="preferred_date" min="<?= date('Y-m-d') ?>"></div>
        </div>
        <div class="field"><label for="apptMsg">Message / Problem</label><textarea id="apptMsg" name="message" rows="3" maxlength="800"></textarea></div>
        <p class="form-error" id="apptError" role="alert" hidden></p>
        <button type="submit" class="btn btn-primary btn-block" id="apptSubmit">Submit Request</button>
      </form>
    </div>
    <div id="apptDone" hidden>
      <div class="done-icon"><?= icon('check', 34) ?></div>
      <h3><?= e(t('appt_done_title')) ?></h3>
      <p id="apptDoneMsg">Thank you. Our team will contact you shortly.</p>
      <a class="btn btn-wa btn-block" id="apptWaBtn" href="#" target="_blank" rel="noopener" hidden><?= icon('whatsapp', 18) ?> Send details to doctor on WhatsApp</a>
      <button type="button" class="btn btn-ghost btn-block" data-close>Close</button>
    </div>
  </div>
</div>

<!-- Video modal -->
<div class="modal modal--dark" id="videoModal" role="dialog" aria-modal="true" aria-label="Video player" hidden>
  <div class="modal__box modal__box--video">
    <button class="modal__close" type="button" data-close aria-label="Close"><?= icon('x', 22) ?></button>
    <div class="video-frame" id="videoFrame"></div>
  </div>
</div>

<!-- Lightbox -->
<div class="modal modal--dark" id="lightbox" role="dialog" aria-modal="true" aria-label="Image viewer" hidden>
  <button class="modal__close" type="button" data-close aria-label="Close"><?= icon('x', 26) ?></button>
  <button class="lb-nav lb-prev" type="button" aria-label="Previous"><?= icon('chevron-left', 30) ?></button>
  <figure class="lb-fig"><img id="lbImg" src="" alt=""><figcaption id="lbCap"></figcaption></figure>
  <button class="lb-nav lb-next" type="button" aria-label="Next"><?= icon('chevron-right', 30) ?></button>
</div>

<?php
// Promo + event popups (home page only; timers are set from the admin panel)
if (($nav ?? '') === 'home' && !empty($popups_data)): ?>
<script id="popupData" type="application/json"><?= json_encode($popups_data, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
<div class="modal modal--popup" id="promoModal" role="dialog" aria-modal="true" aria-label="Announcement" hidden>
  <div class="modal__box modal__box--popup">
    <button class="modal__close" type="button" data-close aria-label="Close"><?= icon('x', 22) ?></button>
    <div id="promoBody"></div>
  </div>
</div>
<?php endif; ?>

<script src="<?= e(asset('js/main.js')) ?>" defer></script>
<?= $foot_extra ?? '' ?>
</body>
</html>
