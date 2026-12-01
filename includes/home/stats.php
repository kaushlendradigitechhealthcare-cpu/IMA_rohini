<?php
/* Trust indicators – numbers come from Admin > Site Settings > About page (Number 1-4 + Label 1-4). */
$stats = []; $icons = ['users', 'building', 'heart-pulse', 'award'];
for ($i = 1; $i <= 4; $i++) if (setting("stat{$i}_num")) $stats[] = [setting("stat{$i}_num"), setting("stat{$i}_label"), $icons[$i - 1]];
if (!$stats) return; ?>
<section class="hx-stats" aria-label="Hospital at a glance">
  <div class="container">
    <div class="hx-stats__grid" data-reveal>
      <?php foreach ($stats as $st): ?>
        <div class="hx-stat"><span class="hx-stat__ic"><?= icon($st[2], 22) ?></span><div class="stat"><strong><?= e($st[0]) ?></strong><span><?= e($st[1]) ?></span></div></div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
