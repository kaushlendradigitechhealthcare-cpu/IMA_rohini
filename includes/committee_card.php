<?php
/**
 * Committee card – photo on the left, details on the right.
 * Expects $t = member row (slug, name, image, designation?, term?, organization?, city?).
 */
$sub = trim(($t['organization'] ?? '') . (!empty($t['organization']) && !empty($t['city']) ? ', ' : '') . ($t['city'] ?? ''));
?>
<a class="ccard" href="<?= e(member_url($t)) ?>">
  <span class="ccard__photo"><img src="<?= e(member_img($t['image'])) ?>" alt="<?= e($t['name']) ?>" width="150" height="188" loading="lazy" decoding="async"></span>
  <span class="ccard__body">
    <?php if (!empty($t['designation'])): ?><span class="ccard__role"><?= e($t['designation']) ?></span><?php endif; ?>
    <h3 class="ccard__name"><?= e($t['name']) ?></h3>
    <?php if ($sub !== ''): ?><span class="ccard__sub"><?= icon('building', 13) ?> <span><?= e($sub) ?></span></span><?php endif; ?>
    <?php if (!empty($t['term'])): ?><span class="ccard__term"><?= e($t['term']) ?></span><?php endif; ?>
    <span class="ccard__more"><?= e(t('team_view_profile')) ?> <?= icon('arrow-right', 14) ?></span>
  </span>
</a>
