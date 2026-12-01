<?php
/**
 * Doctor card - top: image left + name & speciality right, below: all other details.
 * Used by listing page, home slider and related doctors.
 * Needs: id, slug, name, designation, experience_years, qualifications, expertise, image, phone, whatsapp
 */
function render_doctor_card(array $d, bool $slide = false): string
{
    static $css_done = false;
    $url   = doctor_url($d);
    $exp   = (int) $d['experience_years'];
    $areas = array_slice(split_list(str_replace(',', '|', $d['expertise'] ?? '')), 0, 3);
    $tel   = tel_link($d['phone'] ?: setting('phone'));
    $wa    = whatsapp_link($d['whatsapp'], 'Hello ' . $d['name'] . ', I would like to know more about consultation.');

    ob_start();
    if (!$css_done) { $css_done = true; ?>
<style>
/* ---- Doctor card: [image | name + speciality] on top, details below ---- */
.dcard{display:grid;grid-template-columns:104px 1fr;grid-template-rows:auto 1fr;grid-template-areas:"photo head" "info info";gap:12px 14px;height:100%;background:#fff;border:1px solid #dff6ea;border-radius:18px;padding:12px;box-shadow:0 2px 10px rgba(5,46,25,.06);transition:box-shadow .3s,transform .3s cubic-bezier(.22,.61,.36,1),border-color .3s}
.dcard:hover{box-shadow:0 16px 40px rgba(6,92,45,.16);transform:translateY(-5px);border-color:rgba(34,184,102,.4)}
.dcard__photo{grid-area:photo;position:relative;display:block;aspect-ratio:4/5;border-radius:12px;overflow:hidden;background:#ecfcf3}
.dcard__photo img{position:absolute;inset:0;width:100%;height:100%;object-fit:contain;object-position:center;transition:transform .5s cubic-bezier(.22,.61,.36,1)}
.dcard:hover .dcard__photo img{transform:scale(1.04)}
.dcard__head{grid-area:head;align-self:center;min-width:0}
.dcard__name{font-size:1.06rem;line-height:1.3;margin:0 0 4px}
.dcard__name a{color:#0f2418}
.dcard__name a:hover{color:#0b8a45}
.dcard__desig{margin:0;color:#0b8a45;font-weight:700;font-size:.84rem;line-height:1.35}
.dcard__info{grid-area:info;display:flex;flex-direction:column;min-width:0;padding-top:12px;border-top:1px solid #e7faf0}
.dcard__exp{align-self:flex-start;display:inline-flex;align-items:center;gap:6px;margin:0 0 8px;background:#fff6c9;color:#8a5d06;font-size:.74rem;font-weight:700;padding:3px 11px;border-radius:999px}
.dcard__qual{margin:0 0 8px;color:#66796d;font-size:.8rem;line-height:1.4;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden}
.dcard__tags{margin:0 0 12px;display:flex;flex-wrap:wrap;gap:5px}
.dcard__tags span{background:#e6f6ec;color:#0b8a45;border-radius:999px;padding:3px 10px;font-size:.7rem;font-weight:700}
.dcard__foot{margin-top:auto;display:flex;align-items:center;gap:7px}
.dcard__book{flex:1;display:inline-flex;align-items:center;justify-content:center;gap:6px;padding:10px 8px;font-size:.82rem;white-space:nowrap}
.dcard__foot .icon-btn{width:36px;height:36px;flex:none}

/* grids that hold doctor cards */
.doc-grid{grid-template-columns:repeat(3,1fr);gap:18px}
@media(max-width:1180px){.doc-grid{grid-template-columns:repeat(2,1fr)}}
@media(max-width:700px){.doc-grid{grid-template-columns:1fr}}
/* home doctors slider */
.slider:has(.dcard){--per:3}
@media(max-width:1180px){.slider:has(.dcard){--per:2}}
@media(max-width:700px){.slider:has(.dcard){--per:1}}
</style>
<?php } ?>
<article class="dcard<?= $slide ? ' is-slide' : '' ?>">
  <a class="dcard__photo" href="<?= e($url) ?>" tabindex="-1" aria-hidden="true">
    <img src="<?= e(doctor_img($d['image'], $d['photo_url'] ?? null)) ?>" alt="<?= e($d['name']) ?>" width="300" height="375" loading="lazy" decoding="async" referrerpolicy="no-referrer">
  </a>
  <div class="dcard__head">
    <h3 class="dcard__name"><a href="<?= e($url) ?>"><?= e($d['name']) ?></a></h3>
    <?php if ($d['designation']): ?><p class="dcard__desig"><?= e($d['designation']) ?></p><?php endif; ?>
  </div>
  <div class="dcard__info">
    <?php if ($exp > 0): ?><p class="dcard__exp"><?= icon('briefcase', 13) ?> <?= $exp ?>+ years experience</p><?php endif; ?>
    <?php if ($av = doctor_availability($d['opd_timings'] ?? '')): ?><p class="dcard__avail <?= e($av[1]) ?>"><span class="dot" aria-hidden="true"></span><?= e($av[0]) ?></p><?php endif; ?>
    <?php if ($d['qualifications']): ?><p class="dcard__qual"><?= e($d['qualifications']) ?></p><?php endif; ?>
    <?php if ($areas): ?><p class="dcard__tags"><?php foreach ($areas as $a): ?><span><?= e($a) ?></span><?php endforeach; ?></p><?php endif; ?>
    <div class="dcard__foot">
      <button type="button" class="btn btn-primary dcard__book" data-book data-doctor-id="<?= (int) $d['id'] ?>" data-doctor-name="<?= e($d['name']) ?>" data-has-wa="<?= $wa ? 1 : 0 ?>"><?= icon('calendar', 15) ?> <?= e(t('doctor_book_btn')) ?></button>
      <?php if ($tel): ?><a class="icon-btn icon-btn--call" href="<?= e($tel) ?>" aria-label="Call <?= e($d['name']) ?>"><?= icon('phone', 16) ?></a><?php endif; ?>
      <?php if ($wa): ?><a class="icon-btn icon-btn--wa" href="<?= e($wa) ?>" target="_blank" rel="noopener" aria-label="WhatsApp <?= e($d['name']) ?>"><?= icon('whatsapp', 16) ?></a><?php endif; ?>
    </div>
  </div>
</article>
<?php
    return ob_get_clean();
}

/** Columns needed for cards - never SELECT * on the listing (keeps queries light). */
const DOCTOR_CARD_COLS = 'd.id, d.slug, d.name, d.designation, d.experience_years, d.qualifications, d.expertise, d.image, d.photo_url, d.phone, d.whatsapp, d.location, d.opd_timings';