<?php
/* Steps come from Admin > Site Settings > Home page lists: one per line, "Title | Short description" (first 3 are shown). */
$steps = array_map(fn($p) => ['t' => $p[0], 'd' => $p[1] ?? ''], setting_pairs('home_steps', 3));
if (!$steps) return;
$stepIcons = ['stethoscope', 'calendar', 'badge-check']; ?>
<section class="section hx-steps">
  <div class="container">
    <?php section_head($s, true); ?>
    <div class="hx-steps__panel">
      <ol class="hx-steps__grid">
        <?php foreach ($steps as $i => $st): ?>
          <li class="hx-step<?= $i === count($steps) - 1 ? ' is-last' : '' ?>" data-reveal style="--i:<?= $i ?>">
            <span class="hx-step__node">
              <span class="hx-step__ic"><?= icon($stepIcons[$i % 3], 30) ?></span>
              <span class="hx-step__n"><?= $i + 1 ?></span>
            </span>
            <div class="hx-step__body">
              <h3><?= e($st['t']) ?></h3>
              <?php if ($st['d'] !== ''): ?><p><?= e($st['d']) ?></p><?php endif; ?>
            </div>
          </li>
        <?php endforeach; ?>
      </ol>
      <div class="hx-steps__bar">
        <div class="hx-steps__bar-txt">
          <strong>Ready when you are</strong>
          <span>Quick, free and confirmed instantly.</span>
        </div>
        <button type="button" class="btn btn-accent btn-lg btn-book" data-book data-doctor-id="" data-doctor-name=""><?= icon('calendar', 18) ?> <?= e(t('header_cta')) ?></button>
      </div>
    </div>
  </div>
</section>
