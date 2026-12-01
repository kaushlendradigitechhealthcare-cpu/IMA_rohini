<?php
require __DIR__ . '/includes/init.php';
$nav = 'packages';
$page_title = 'Health Packages';
$meta_desc = 'Preventive health check-up and screening packages – book online.';
$packs = fetch_all('SELECT id,name,tagline,price,old_price,includes,badge,icon FROM health_packages WHERE is_active=1 ORDER BY sort_order, id');
require __DIR__ . '/includes/header.php';
page_hero('Health Packages', 'Preventive check-ups and screening plans – book a package in a minute.', ['Health Packages' => null]); ?>
<section class="section section--tint hx-packs">
  <div class="container">
    <?php if (!$packs): ?>
      <div class="empty"><?= icon('heart', 44) ?><h3>No packages available right now</h3><p>Please call us to know about our current health check-up offers.</p></div>
    <?php else: ?>
      <div class="hx-packs__grid hx-packs__grid--all">
        <?php foreach ($packs as $pk): ?><div class="hx-packs__item"><?php include __DIR__ . '/includes/package_card.php'; ?></div><?php endforeach; ?>
      </div>
      <p class="hx-note">Prices are indicative; the final bill depends on the tests and services you actually receive. Our team will confirm everything when they call you back.</p>
    <?php endif; ?>
  </div>
</section>
<?php home_part('steps', ['eyebrow'=>'Simple process','title'=>'How a health check-up works','subtitle'=>'Choose a package, pick a time and we take care of the rest.']); home_part('insurance'); home_part('faq'); ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
