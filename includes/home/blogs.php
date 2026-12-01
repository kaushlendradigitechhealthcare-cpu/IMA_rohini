<?php
$blogs = fetch_all('SELECT slug,title,excerpt,image,author,created_at FROM blogs WHERE is_active=1 ORDER BY created_at DESC LIMIT 3');
if (!$blogs) return; ?>
<section class="section section--tint hx-blog" id="blog">
  <div class="container">
    <?php section_head($s); ?>
    <div class="hx-blog__grid">
      <?php foreach ($blogs as $i => $b): ?><div data-reveal style="--i:<?= $i ?>;display:flex"><?php include __DIR__ . '/../blog_card.php'; ?></div><?php endforeach; ?>
    </div>
  </div>
</section>
