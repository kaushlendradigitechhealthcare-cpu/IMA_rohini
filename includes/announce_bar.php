<?php
/**
 * Announcement bar (slim strip above the header, every public page).
 * Items come from Admin > Home Page > Announcement Bar; only items inside their start/end dates are shown.
 * Several items rotate every 5 s; the ✕ hides the bar for the rest of the visit.
 */
function render_announce_bar(): void
{
try { $bars = fetch_all('SELECT id,message,link,button_text FROM announcements WHERE is_active=1 AND ' . live_window() . ' ORDER BY sort_order, id LIMIT 6'); }
catch (Throwable $e) { $bars = []; }
if (!$bars) return;
$barKey = md5(implode('|', array_map(fn($b) => $b['id'] . $b['message'], $bars)));
?>
<div class="annbar" id="annBar" data-key="<?= e($barKey) ?>" role="region" aria-label="Announcements" hidden>
  <div class="container annbar__in">
    <span class="annbar__ic" aria-hidden="true"><?= icon('sparkles', 16) ?></span>
    <div class="annbar__items" aria-live="polite">
      <?php foreach ($bars as $i => $b): $href = trim((string) $b['link']) !== '' ? link_href($b['link']) : ''; ?>
        <p class="annbar__item<?= $i === 0 ? ' is-active' : '' ?>"><span><?= e($b['message']) ?></span>
          <?php if ($href): ?><a class="annbar__btn" href="<?= e($href) ?>"><?= e($b['button_text'] ?: 'Learn More') ?> <?= icon('arrow-right', 13) ?></a><?php endif; ?></p>
      <?php endforeach; ?>
    </div>
    <?php if (count($bars) > 1): ?><span class="annbar__dots" aria-hidden="true"><?php foreach ($bars as $i => $b): ?><i class="<?= $i === 0 ? 'is-active' : '' ?>"></i><?php endforeach; ?></span><?php endif; ?>
    <button type="button" class="annbar__x" id="annClose" aria-label="Close announcement" title="Close"><?= icon('x', 15) ?></button>
  </div>
</div>
<script>
(function () {
  var bar = document.getElementById('annBar'); if (!bar) return;
  var key = bar.getAttribute('data-key');
  try { if (sessionStorage.getItem('annbar_closed') === key) return; } catch (e) {}
  bar.hidden = false;
  var items = bar.querySelectorAll('.annbar__item'), dots = bar.querySelectorAll('.annbar__dots i'), n = 0, t;
  function show(k) { n = (k + items.length) % items.length; items.forEach(function (x, j) { x.classList.toggle('is-active', j === n); }); dots.forEach(function (d, j) { d.classList.toggle('is-active', j === n); }); }
  function play() { clearInterval(t); if (items.length > 1) t = setInterval(function () { show(n + 1); }, 5000); }
  bar.addEventListener('mouseenter', function () { clearInterval(t); }); bar.addEventListener('mouseleave', play); play();
  document.getElementById('annClose').addEventListener('click', function () {
    clearInterval(t); bar.hidden = true;
    try { sessionStorage.setItem('annbar_closed', key); } catch (e) {}
  });
})();
</script>
<?php
}
