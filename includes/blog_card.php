<?php

/** Expects $b: slug,title,excerpt,image,author,created_at */ ?>
<article class="blog-card">
  <a class="blog-card__img" href="<?= e(url('blog/' . $b['slug'])) ?>" tabindex="-1" aria-hidden="true">
    <img src="<?= e($b['image'] ? upload_url($b['image']) : asset('img/blog-placeholder.svg')) ?>" alt="" loading="lazy" width="480" height="300">
  </a>
  <div class="blog-card__body">
    <p class="blog-card__meta"><?= e(fmt_date($b['created_at'])) ?><?= $b['author'] ? ' · ' . e($b['author']) : '' ?></p>
    <h3><a href="<?= e(url('blog/' . $b['slug'])) ?>"><?= e($b['title']) ?></a></h3>
    <p class="clamp-3"><?= e($b['excerpt'] ?: '') ?></p>
    <a class="read-more" href="<?= e(url('blog/' . $b['slug'])) ?>">Read more <?= icon('arrow-right', 14) ?></a>
  </div>
</article>