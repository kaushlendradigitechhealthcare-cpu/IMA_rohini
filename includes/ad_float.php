<?php
/**
 * Floating advertisement (bottom-right corner on every public page).
 * Ads come from Admin > Home Page > Advertisements. Hover the ad to reveal the ✕ close button;
 * once closed it stays hidden for the rest of the visit (until a different set of ads is published).
 */
$floatAds = fetch_all('SELECT id,title,image,alt,link,button_text FROM ads WHERE is_active=1 AND ' . live_window() . ' ORDER BY sort_order, id DESC LIMIT 10');
if (!$floatAds) return;
$adKey = md5(implode(',', array_column($floatAds, 'id')) . '|' . implode(',', array_column($floatAds, 'image')));
$multi = count($floatAds) > 1; ?>
<aside class="adfloat" id="adFloat" data-key="<?= e($adKey) ?>" data-interval="5000" hidden aria-label="Advertisement">
  <button type="button" class="adfloat__close" id="adClose" aria-label="Close advertisement" title="Close"><?= icon('x', 15) ?></button>
  <div class="adfloat__viewport">
    <div class="adfloat__track">
      <?php foreach ($floatAds as $i => $a): $has = trim((string) $a['link']) !== ''; ?>
        <div class="adfloat__slide<?= $i === 0 ? ' is-active' : '' ?>">
          <?= linked_image($a, 'adfloat__img', $i > 0) ?>
          <?php if ($has): ?><span class="adfloat__cta"><?= link_button($a, 'btn btn-accent') ?></span><?php endif; ?>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
  <?php if ($multi): ?><div class="adfloat__dots"><?php foreach ($floatAds as $i => $a): ?><button type="button" class="<?= $i === 0 ? 'is-active' : '' ?>" aria-label="Show ad <?= $i + 1 ?>"></button><?php endforeach; ?></div><?php endif; ?>
</aside>

<style>
.adfloat{position:fixed;right:84px;bottom:18px;z-index:88;width:min(340px,calc(100vw - 100px));border-radius:16px;background:#fff;box-shadow:0 12px 34px rgba(5,46,25,.28);transform:translateY(24px) scale(.96);opacity:0;transition:transform .45s cubic-bezier(.22,.61,.36,1),opacity .35s,box-shadow .3s}
.adfloat.is-in{transform:none;opacity:1}
.adfloat.is-in:hover{transform:translateY(-4px);box-shadow:0 20px 46px rgba(5,46,25,.36)}
.adfloat.is-out{transform:translateY(24px) scale(.9);opacity:0;pointer-events:none}
body:has(#bot:not([hidden])) .adfloat{opacity:0;pointer-events:none}
.adfloat__viewport{overflow:hidden;border-radius:16px}
.adfloat__track{display:flex;transition:transform .6s cubic-bezier(.22,.61,.36,1)}
.adfloat__slide{position:relative;flex:0 0 100%;min-width:0;line-height:0;background:#f2faf5}
.adfloat__slide .img-link{display:block}
.adfloat__img{display:block;width:100%;height:auto;max-height:260px;object-fit:cover;transition:transform .5s}
.adfloat:hover .adfloat__img{transform:scale(1.04)}
.adfloat__cta{position:absolute;right:10px;bottom:10px;line-height:1}
.adfloat__cta .btn{padding:7px 14px;font-size:.8rem}
.adfloat__dots{position:absolute;left:0;right:0;top:8px;display:flex;justify-content:center;gap:5px;pointer-events:none}
.adfloat__dots button{pointer-events:auto;width:7px;height:7px;padding:0;border:0;border-radius:50%;background:rgba(255,255,255,.7);box-shadow:0 1px 3px rgba(0,0,0,.35);transition:all .25s}
.adfloat__dots button.is-active{width:18px;border-radius:5px;background:#f0b400}
/* the ✕ "cut" button: hidden until you hover the ad (always visible on touch screens) */
.adfloat__close{position:absolute;top:-11px;right:-11px;z-index:3;width:30px;height:30px;border-radius:50%;border:2px solid #fff;background:#0a3d20;color:#fff;display:flex;align-items:center;justify-content:center;padding:0;cursor:pointer;box-shadow:0 4px 12px rgba(0,0,0,.35);opacity:0;transform:scale(.4) rotate(-90deg);transition:opacity .22s,transform .3s cubic-bezier(.34,1.56,.64,1),background .2s}
.adfloat:hover .adfloat__close,.adfloat:focus-within .adfloat__close{opacity:1;transform:none}
.adfloat__close:hover{background:#d93b3b;transform:rotate(90deg) scale(1.1)!important}
@media(hover:none){.adfloat__close{opacity:1;transform:none}}
@media(max-width:560px){.adfloat{right:70px;bottom:14px;width:min(250px,calc(100vw - 84px))}.adfloat__img{max-height:130px}.adfloat__cta .btn{padding:6px 11px;font-size:.74rem}}
body:has(.doc-mbar) .adfloat{bottom:84px}
@media(prefers-reduced-motion:reduce){.adfloat,.adfloat__img,.adfloat__track,.adfloat__close{transition:none}}
@media print{.adfloat{display:none}}
</style>

<script>
(function () {
  var box = document.getElementById('adFloat'); if (!box) return;
  var key = box.getAttribute('data-key'), store = 'adfloat_closed';
  try { if (sessionStorage.getItem(store) === key) return; } catch (e) {}
  var slides = box.querySelectorAll('.adfloat__slide'), track = box.querySelector('.adfloat__track'), dots = box.querySelectorAll('.adfloat__dots button');
  var i = 0, timer, delay = parseInt(box.getAttribute('data-interval'), 10) || 5000;
  function go(n) {
    i = (n + slides.length) % slides.length;
    track.style.transform = 'translateX(' + (-i * 100) + '%)';
    slides.forEach(function (s, k) { s.querySelectorAll('a').forEach(function (a) { a.tabIndex = k === i ? 0 : -1; }); });
    dots.forEach(function (d, k) { d.classList.toggle('is-active', k === i); });
  }
  function stop() { clearInterval(timer); }
  function play() { stop(); if (slides.length > 1) timer = setInterval(function () { go(i + 1); }, delay); }
  dots.forEach(function (d, k) { d.addEventListener('click', function () { go(k); play(); }); });
  box.addEventListener('mouseenter', stop); box.addEventListener('mouseleave', play);
  document.getElementById('adClose').addEventListener('click', function () {
    stop(); box.classList.remove('is-in'); box.classList.add('is-out');
    try { sessionStorage.setItem(store, key); } catch (e) {}
    setTimeout(function () { box.hidden = true; }, 400);
  });
  setTimeout(function () { box.hidden = false; requestAnimationFrame(function () { requestAnimationFrame(function () { box.classList.add('is-in'); }); }); play(); }, 1200);
})();
</script>
