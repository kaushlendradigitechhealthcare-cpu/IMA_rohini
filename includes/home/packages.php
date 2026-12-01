<?php
/* Health Packages – Admin > Home Page > Health Packages (first 4 shown here; all on packages.php). */
$packs = fetch_all('SELECT id,name,tagline,price,old_price,includes,badge,icon FROM health_packages WHERE is_active=1 ORDER BY sort_order, id LIMIT 4');
if (!$packs) return; ?>
<section class="section section--tint hx-packs" id="packages">
  <div class="container">
    <?php section_head($s); ?>
    <div class="hx-packs__grid">
      <?php foreach ($packs as $i => $pk): ?><div class="hx-packs__item" data-reveal style="--i:<?= $i ?>"><?php include __DIR__ . '/../package_card.php'; ?></div><?php endforeach; ?>
    </div>
  </div>
</section>
