<?php
/* Our Leadership – members ticked “On home” in Admin > Committee > Members (most senior role is shown). */
$members = featured_members(8);
if (!$members) return; ?>
<section class="section section--tint hx-lead" id="leadership">
  <div class="container">
    <?php section_head($s); ?>
    <div class="hx-lead__grid hx-lead__grid--<?= min(count($members), 4) ?>">
      <?php foreach ($members as $i => $t): $sub = trim(($t['organization'] ?? '') . (!empty($t['organization']) && !empty($t['city']) ? ', ' : '') . ($t['city'] ?? '')); ?>
        <a class="hx-leader" href="<?= e(member_url($t)) ?>" data-reveal style="--i:<?= $i % 4 ?>">
          <span class="hx-leader__photo"><img src="<?= e(member_img($t['image'])) ?>" alt="<?= e($t['name']) ?>" width="300" height="375" loading="lazy" decoding="async"></span>
          <span class="hx-leader__body">
            <?php if (!empty($t['designation'])): ?><em><?= e($t['designation']) ?></em><?php endif; ?>
            <strong><?= e($t['name']) ?></strong>
            <?php if ($sub !== ''): ?><small><?= e($sub) ?></small><?php endif; ?>
          </span>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>
