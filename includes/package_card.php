<?php
/** Health package card. Expects $pk: id, name, tagline, price, old_price, includes, badge, icon */
$inc = split_list(str_replace('|', "\n", (string) $pk['includes']));
$save = ((int) $pk['old_price'] > (int) $pk['price'] && (int) $pk['price'] > 0) ? (int) round(((int) $pk['old_price'] - (int) $pk['price']) * 100 / (int) $pk['old_price']) : 0; ?>
<article class="hx-pack<?= $pk['badge'] ? ' is-featured' : '' ?>">
  <?php if ($pk['badge']): ?><span class="hx-pack__badge"><?= icon('sparkles', 13) ?> <?= e($pk['badge']) ?></span><?php endif; ?>
  <span class="hx-pack__ic"><?= icon($pk['icon'] ?: 'heart', 26) ?></span>
  <h3><?= e($pk['name']) ?></h3>
  <?php if ($pk['tagline']): ?><p class="hx-pack__tag"><?= e($pk['tagline']) ?></p><?php endif; ?>
  <p class="hx-pack__price"><strong><?= e(inr($pk['price'])) ?></strong><?php if ($save): ?><s><?= e(inr($pk['old_price'])) ?></s><em>Save <?= $save ?>%</em><?php endif; ?></p>
  <?php if ($inc): ?>
    <ul class="hx-pack__list"><?php foreach (array_slice($inc, 0, 5) as $x): ?><li><?= icon('check', 15) ?> <?= e($x) ?></li><?php endforeach; ?>
      <?php if (count($inc) > 5): ?><li class="more">+ <?= count($inc) - 5 ?> more tests &amp; services</li><?php endif; ?></ul>
  <?php endif; ?>
  <button type="button" class="btn btn-primary btn-block hx-pack__btn btn-book" data-book data-doctor-id="" data-doctor-name="" data-note="<?= e('Health package: ' . $pk['name'] . ' (' . inr($pk['price']) . ')') ?>"><?= icon('calendar', 16) ?> <?= e(t('package_book_btn')) ?></button>
</article>
