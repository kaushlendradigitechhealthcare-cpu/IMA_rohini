<?php
/* FAQs come from Admin > Site Settings > Home page lists: one per line, "Question | Answer". */
$faqs = array_map(fn($p) => ['q' => $p[0], 'a' => $p[1]], setting_pairs('home_faq', 12, true));
if (!$faqs) return;
$phone = trim((string) setting('phone')); $wa = whatsapp_link(setting('whatsapp'), 'Hello, I have a question.');
$ld = ['@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => array_map(fn($f) => ['@type' => 'Question', 'name' => $f['q'], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f['a']]], $faqs)]; ?>
<section class="section hx-faq" id="faq">
  <div class="container hx-faq__grid">
    <div class="hx-faq__side" data-reveal="left">
      <?php if (trim((string) $s['eyebrow']) !== ''): ?><span class="eyebrow"><?= e($s['eyebrow']) ?></span><?php endif; ?>
      <h2 class="section__title"><?= e($s['title']) ?></h2>
      <?php if (trim((string) $s['subtitle']) !== ''): ?><p class="section__sub"><?= e($s['subtitle']) ?></p><?php endif; ?>
      <div class="hx-faq__help">
        <span class="hx-faq__help-ic"><?= icon('message', 22) ?></span>
        <h3><?= e(t('faq_help_title')) ?></h3>
        <p><?= e(t('faq_help_text')) ?></p>
        <div class="hx-faq__help-btns">
          <?php if ($phone !== ''): ?><a class="btn btn-primary" href="<?= e(tel_link($phone)) ?>"><?= icon('phone', 16) ?> <?= e($phone) ?></a><?php endif; ?>
          <?php if ($wa): ?><a class="btn btn-outline" href="<?= e($wa) ?>" target="_blank" rel="noopener"><?= icon('whatsapp', 16) ?> WhatsApp</a><?php endif; ?>
        </div>
      </div>
    </div>
    <div class="hx-acc" data-accordion data-reveal="right">
      <?php foreach ($faqs as $i => $f): ?>
        <details class="hx-acc__item"<?= $i === 0 ? ' open' : '' ?>>
          <summary><span><?= e($f['q']) ?></span><span class="hx-acc__ic"><?= icon('plus', 18) ?></span></summary>
          <div class="hx-acc__a"><p><?= e($f['a']) ?></p></div>
        </details>
      <?php endforeach; ?>
    </div>
  </div>
  <script type="application/ld+json"><?= json_encode($ld, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
</section>
