<?php
$videos = fetch_all('SELECT id,title,youtube_url,thumbnail FROM videos WHERE is_active=1 AND is_pinned=1 ORDER BY sort_order, id DESC LIMIT 12');
if (!$videos) return; ?>
<section class="section section--tint">
  <div class="container">
    <?php section_head($s); ?>
    <div class="slider" data-slider data-per="3" data-reveal>
      <div class="slider__track">
        <?php foreach ($videos as $v): echo '<div class="slide">'; include __DIR__ . '/../video_card.php'; echo '</div>'; endforeach; ?>
      </div>
      <button class="slider__btn slider__prev" type="button" aria-label="Previous"><?= icon('chevron-left', 22) ?></button>
      <button class="slider__btn slider__next" type="button" aria-label="Next"><?= icon('chevron-right', 22) ?></button>
    </div>
  </div>
</section>
