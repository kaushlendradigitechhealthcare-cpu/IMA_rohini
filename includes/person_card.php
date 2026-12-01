<?php
/**
 * Portrait card. Expects $t = member row (slug, name, image, designation?, term?, organization?).
 * Optional: $big (featured size), $show_sub (show organisation / city line).
 */
$big = $big ?? false; $show_sub = $show_sub ?? false;
$sub = trim(($t['organization'] ?? '') . (!empty($t['organization']) && !empty($t['city']) ? ', ' : '') . ($t['city'] ?? ''));
?>
<a class="person<?= $big ? ' person--big' : '' ?>" href="<?= e(member_url($t)) ?>">
  <span class="person__photo"><img src="<?= e(member_img($t['image'])) ?>" alt="<?= e($t['name'] . (!empty($t['designation']) ? ' – ' . $t['designation'] : '')) ?>" width="360" height="450" loading="<?= $big ? 'eager' : 'lazy' ?>" decoding="async"></span>
  <h3 class="person__name"><?= e($t['name']) ?></h3>
  <?php if (!empty($t['designation'])): ?><p class="person__role"><?= e($t['designation']) ?></p><?php endif; ?>
  <?php if (!empty($t['term'])): ?><p class="person__term"><?= e($t['term']) ?></p><?php endif; ?>
  <?php if ($show_sub && $sub !== ''): ?><p class="person__sub"><?= e($sub) ?></p><?php endif; ?>
</a>
