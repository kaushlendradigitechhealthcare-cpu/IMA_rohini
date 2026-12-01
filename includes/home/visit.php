<?php
/* Locations & Contact – main hospital from Site Settings (address, phone, map); more branches: Site Settings > “Other locations”. */
$locs = home_locations();
if (!$locs) return;
$hours = split_list(setting('working_hours'));
$main = $locs[0]; ?>
<section class="section hx-visit" id="locations">
  <div class="container">
    <?php section_head($s); ?>
    <div class="hx-visit__grid">
      <div class="hx-visit__side" data-reveal="left">
        <ul class="hx-locs" role="list">
          <?php foreach ($locs as $i => $l): ?>
            <li><button type="button" class="hx-loc<?= $i === 0 ? ' is-active' : '' ?>" data-map="<?= e($l['embed']) ?>" data-dir="<?= e($l['dir']) ?>" data-name="<?= e($l['name']) ?>">
              <span class="hx-loc__ic"><?= icon('map-pin', 18) ?></span>
              <span class="hx-loc__t"><strong><?= e($l['name']) ?><?php if (!empty($l['main'])): ?> <em>Main</em><?php endif; ?></strong><small><?= e($l['address']) ?></small><?php if ($l['phone']): ?><small class="hx-loc__ph"><?= icon('phone', 12) ?> <?= e($l['phone']) ?></small><?php endif; ?></span>
            </button></li>
          <?php endforeach; ?>
        </ul>
        <ul class="hx-contact">
          <?php if (setting('phone')): ?><li><?= icon('phone', 18) ?><span><small>Call us</small><a href="<?= e(tel_link(setting('phone'))) ?>"><?= e(setting('phone')) ?></a></span></li><?php endif; ?>
          <?php if (setting('email')): ?><li><?= icon('mail', 18) ?><span><small>Email</small><a href="mailto:<?= e(setting('email')) ?>"><?= e(setting('email')) ?></a></span></li><?php endif; ?>
          <?php if ($hours): ?><li><?= icon('clock', 18) ?><span><small><?= e(t('visit_hours_title')) ?></small><?php foreach ($hours as $h): ?><b><?= e($h) ?></b><?php endforeach; ?></span></li><?php endif; ?>
        </ul>
        <div class="hx-visit__btns">
          <?php if ($main['dir']): ?><a class="btn btn-outline btn-lg" id="hxDirections" href="<?= e($main['dir']) ?>" target="_blank" rel="noopener"><?= icon('navigation', 17) ?> <?= e(t('contact_directions_btn')) ?></a><?php endif; ?>
          <button type="button" class="btn btn-accent btn-lg btn-book" data-book data-doctor-id="" data-doctor-name=""><?= icon('calendar', 18) ?> <?= e(t('header_cta')) ?></button>
        </div>
      </div>
      <div class="hx-visit__map" data-reveal="right">
        <?php if ($main['embed']): ?><iframe id="hxMap" src="<?= e($main['embed']) ?>" loading="lazy" referrerpolicy="no-referrer-when-downgrade" title="Hospital location on Google Maps" allowfullscreen></iframe><?php endif; ?>
      </div>
    </div>
  </div>
</section>
