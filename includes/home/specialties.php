<?php
/* Centers of Excellence – specialities ticked “Icon row” in Admin > Doctors > Specialities (tagline + optional icon image). */
$specs = featured_specialties(6);
if (!$specs) return;
$counts = cached('specialty_doctor_counts', function () {
    $out = [];
    foreach (fetch_all('SELECT ds.specialty_id AS sid, COUNT(*) AS c FROM doctor_specialties ds JOIN doctors d ON d.id = ds.doctor_id AND d.is_active = 1 GROUP BY ds.specialty_id') as $r) $out[(int) $r['sid']] = (int) $r['c'];
    return $out;
});
$tags = cached('specialty_taglines', function () {
    $out = [];
    try { foreach (fetch_all('SELECT id, tagline, keywords FROM specialties') as $r) $out[(int) $r['id']] = $r; } catch (Throwable $e) {}
    return $out;
}); ?>
<section class="section hx-centers" id="departments">
  <div class="container">
    <?php section_head($s); ?>
    <div class="hx-centers__grid">
      <?php foreach ($specs as $i => $x): $c = $counts[(int) $x['id']] ?? 0; $meta = $tags[(int) $x['id']] ?? []; $ic = spec_icon_name($x + ['keywords' => $meta['keywords'] ?? '']); ?>
        <a class="hx-center hx-tone-<?= ($i % 6) + 1 ?>" href="<?= e(url('doctors.php?spec[]=' . (int) $x['id'])) ?>" data-reveal style="--i:<?= $i % 6 ?>">
          <span class="hx-center__ic"><?php if ($x['image']): ?><img src="<?= e(upload_url($x['image'])) ?>" alt="" width="40" height="40" loading="lazy"><?php else: ?><?= icon($ic, 30) ?><?php endif; ?></span>
          <strong><?= e($x['name']) ?></strong>
          <small><?= e(trim((string) ($meta['tagline'] ?? '')) ?: ($c > 0 ? $c . ' doctor' . ($c === 1 ? '' : 's') : 'Find a doctor')) ?></small>
          <span class="hx-center__go"><?= icon('arrow-right', 15) ?></span>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>
