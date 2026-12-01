<?php
/* Insurance & Cashless Treatment – partners: Admin > Home Page > Insurance Partners; benefit points: Site Settings > Home page lists. */
$partners = fetch_all('SELECT name,kind,logo,link FROM insurance_partners WHERE is_active=1 ORDER BY sort_order, id LIMIT 20');
if (!$partners) return;
$points = split_list(str_replace('|', "\n", (string) setting('insurance_points')));
$kinds  = ['insurer' => 'Insurance company', 'tpa' => 'TPA', 'government' => 'Government scheme', 'corporate' => 'Corporate tie-up'];
$phone  = trim((string) setting('phone')); ?>
<section class="section hx-ins" id="insurance">
  <div class="container hx-ins__grid">
    <div class="hx-ins__info" data-reveal="left">
      <?php if (trim((string) $s['eyebrow']) !== ''): ?><span class="eyebrow"><?= e($s['eyebrow']) ?></span><?php endif; ?>
      <h2 class="section__title"><?= e($s['title']) ?></h2>
      <?php if (trim((string) $s['subtitle']) !== ''): ?><p class="section__sub"><?= e($s['subtitle']) ?></p><?php endif; ?>
      <?php if ($points): ?><ul class="hx-ticks hx-ticks--lg"><?php foreach ($points as $pt): ?><li><?= icon('check', 16) ?> <?= e($pt) ?></li><?php endforeach; ?></ul><?php endif; ?>
      <div class="hx-ins__btns">
        <a class="btn btn-primary btn-lg" href="<?= e(url('contact.php')) ?>"><?= icon('shield-check', 18) ?> <?= e(t('insurance_btn')) ?></a>
        <?php if ($phone !== ''): ?><a class="btn btn-outline btn-lg" href="<?= e(tel_link($phone)) ?>"><?= icon('phone', 18) ?> <?= e($phone) ?></a><?php endif; ?>
      </div>
    </div>
    <div class="hx-ins__wall" data-reveal="right">
      <ul class="hx-ins__logos">
        <?php foreach ($partners as $p): $has = $p['logo'] && upload_exists($p['logo']); $w = preg_split('/\s+/', trim($p['name']));
              $mono = strtoupper(mb_substr($w[0], 0, 1) . (isset($w[1]) ? mb_substr($w[1], 0, 1) : mb_substr($w[0], 1, 1)));
              $tag = trim((string) $p['link']) !== '' ? 'a' : 'div'; ?>
          <li><<?= $tag ?> class="hx-logo"<?= $tag === 'a' ? ' href="' . e(link_href($p['link'])) . '" target="_blank" rel="noopener"' : '' ?>>
            <?php if ($has): ?><img src="<?= e(upload_url($p['logo'])) ?>" alt="<?= e($p['name']) ?>" loading="lazy"><?php else: ?><span class="hx-logo__mono"><?= e($mono) ?></span><strong><?= e($p['name']) ?></strong><?php endif; ?>
            <small><?= e($kinds[$p['kind']] ?? '') ?></small>
          </<?= $tag ?>></li>
        <?php endforeach; ?>
      </ul>
      <p class="hx-ins__note"><?= icon('shield-check', 16) ?> <?= e(t('insurance_note')) ?></p>
    </div>
  </div>
</section>
