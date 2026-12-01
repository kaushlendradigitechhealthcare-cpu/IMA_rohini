<?php
$why = fetch_all("SELECT title, content FROM about_sections WHERE section_type='why' AND is_active=1 ORDER BY sort_order, id LIMIT 6");
if (!$why) return; ?>
<section class="section">
  <div class="container">
    <?php section_head($s); ?>
    <div class="why-grid">
      <?php foreach ($why as $i => $w): ?>
        <div class="why-card" data-reveal style="--i:<?= $i % 4 ?>"><span class="why-num"><?= str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) ?></span><h3><?= e($w['title']) ?></h3><p><?= e($w['content']) ?></p></div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
