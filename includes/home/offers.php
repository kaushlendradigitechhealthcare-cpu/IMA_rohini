<?php
/* Special offers as coupon tickets. A health package becomes an offer when it has an "Offer valid till" date
   (Admin > Home Page > Health Packages). Only offers inside their start / end dates are shown. */
try {
    $offers = fetch_all('SELECT id,name,tagline,price,old_price,includes,show_until FROM health_packages
                         WHERE is_active=1 AND show_until IS NOT NULL AND ' . live_window() . ' ORDER BY show_until ASC, sort_order, id LIMIT 3');
} catch (Throwable $e) { $offers = []; }
if (!$offers) return; ?>
<section class="section hx-offers" id="offers">
  <div class="container">
    <?php section_head($s); ?>
    <div class="offer-grid">
      <?php foreach ($offers as $i => $of):
          $n = days_until($of['show_until']);
          $save = ((int) $of['old_price'] > (int) $of['price'] && (int) $of['price'] > 0) ? (int) round(((int) $of['old_price'] - (int) $of['price']) * 100 / (int) $of['old_price']) : 0;
          $inc = array_slice(split_list(str_replace('|', "\n", (string) $of['includes'])), 0, 3);
          $ends = $n === null ? '' : ($n === 0 ? 'Ends today' : ($n === 1 ? 'Ends tomorrow' : ($n <= 7 ? 'Ends in ' . $n . ' days' : ''))); ?>
        <article class="ticket" data-reveal style="--i:<?= $i ?>">
          <div class="ticket__stub">
            <?php if ($save): ?><span class="ticket__save">Save <?= $save ?>%</span><?php endif; ?>
            <strong class="ticket__price"><?= e(inr($of['price'])) ?></strong>
            <?php if ($save): ?><s class="ticket__old"><?= e(inr($of['old_price'])) ?></s><?php endif; ?>
          </div>
          <div class="ticket__main">
            <h3><?= e($of['name']) ?></h3>
            <?php if ($of['tagline']): ?><p class="ticket__tag"><?= e($of['tagline']) ?></p><?php endif; ?>
            <?php if ($inc): ?><ul class="ticket__list"><?php foreach ($inc as $x): ?><li><?= icon('check', 13) ?> <?= e($x) ?></li><?php endforeach; ?></ul><?php endif; ?>
            <p class="ticket__valid"><?= icon('clock', 14) ?> Valid till <strong><?= e(fmt_date($of['show_until'], 'd M Y')) ?></strong><?php if ($ends): ?><em class="ticket__ends"><?= e($ends) ?></em><?php endif; ?></p>
            <button type="button" class="btn btn-accent ticket__btn btn-book" data-book data-doctor-id="" data-doctor-name="" data-note="<?= e('Offer: ' . $of['name'] . ' (' . inr($of['price']) . ', valid till ' . fmt_date($of['show_until'], 'd M Y') . ')') ?>"><?= icon('calendar', 15) ?> Book this offer</button>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>
