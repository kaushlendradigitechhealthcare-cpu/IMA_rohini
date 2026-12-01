<?php
/** Expects $v: title, youtube_url, thumbnail */
$vid = youtube_id($v['youtube_url']);
if ($vid === '') return;
$thumb = !empty($v['thumbnail']) ? upload_url($v['thumbnail']) : 'https://i.ytimg.com/vi/' . $vid . '/hqdefault.jpg';
?>
<button type="button" class="video-card" data-video="<?= e($vid) ?>" aria-label="Play video: <?= e($v['title']) ?>">
  <span class="video-card__thumb">
    <img src="<?= e($thumb) ?>" alt="<?= e($v['title']) ?>" loading="lazy" width="480" height="360">
    <span class="video-card__play"><?= icon('play', 26) ?></span>
  </span>
  <span class="video-card__title"><?= e($v['title']) ?></span>
</button>
