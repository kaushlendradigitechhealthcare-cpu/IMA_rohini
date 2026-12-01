<?php
require __DIR__ . '/includes/init.php';

$groups = fetch_all('SELECT g.*, (SELECT COUNT(*) FROM member_roles r JOIN members m ON m.id = r.member_id AND m.is_active = 1 WHERE r.group_id = g.id) AS cnt
                       FROM member_groups g WHERE g.is_active = 1 ORDER BY g.sort_order, g.id');
if (!$groups) render_404('No team pages yet', 'Groups can be added from Admin > Committee > Groups.');

$slug = preg_replace('/[^a-z0-9\-]/', '', strtolower((string) ($_GET['slug'] ?? '')));
$g = null;
foreach ($groups as $row) if ($row['slug'] === $slug) $g = $row;
if (!$g && $slug === '') $g = $groups[0];
if (!$g) render_404('Group not found');

$rows = fetch_all('SELECT ' . member_list_sql() . ', r.sort_order AS rs
                     FROM member_roles r
                     JOIN members m ON m.id = r.member_id AND m.is_active = 1
                     LEFT JOIN designations d ON d.id = r.designation_id
                    WHERE r.group_id = ?
                    ORDER BY COALESCE(d.tier, 99), r.sort_order, m.sort_order, r.id', [(int) $g['id']]);

/* org layout: one row per tier, so the hierarchy reads top to bottom */
$tiers = [];
foreach ($rows as $r) $tiers[$r['tier'] ?? 99][] = $r;

$page_title = $g['name'];
$meta_desc  = $g['intro'] ?: ($g['name'] . ' of ' . setting('site_name'));
$nav = '';
require __DIR__ . '/includes/header.php';
page_hero($g['name'], (string) $g['intro'], ['Our Team' => null, $g['name'] => null]);
?>
<section class="section"><div class="container">
  <?php if (count($groups) > 1): ?>
  <nav class="group-tabs" aria-label="Team groups" data-reveal>
    <?php foreach ($groups as $x): ?><a href="<?= e(group_url($x)) ?>" class="<?= $x['id'] === $g['id'] ? 'is-on' : '' ?>"><?= e($x['name']) ?> <span class="group-count"><?= (int) $x['cnt'] ?></span></a><?php endforeach; ?>
  </nav>
  <?php endif; ?>

  <?php if (!$rows): ?>
    <div class="empty"><?= icon('users', 44) ?><h3>No members added yet</h3><p>Add members from Admin &rsaquo; Committee &rsaquo; Members.</p></div>
  <?php elseif ($g['layout'] === 'org'): ?>
    <div class="org">
      <?php $n = 0; foreach ($tiers as $tier => $list): $n++; ?>
        <div class="org__row org__row--t<?= min((int) $tier, 3) ?>">
          <?php foreach ($list as $i => $t): $big = $tier == 1; if (!$g['show_term']) $t['term'] = ''; ?>
            <div data-reveal="zoom" style="--i:<?= $i ?>"><?php include __DIR__ . '/includes/person_card.php'; ?></div>
          <?php endforeach; ?>
        </div>
      <?php endforeach; ?>
    </div>
  <?php else: ?>
    <div class="people-grid">
      <?php foreach ($rows as $i => $t): if (!$g['show_term']) $t['term'] = ''; $t['designation'] = $g['show_term'] ? '' : $t['designation']; ?>
        <div data-reveal="zoom" style="--i:<?= $i % 5 ?>;width:100%"><?php include __DIR__ . '/includes/person_card.php'; ?></div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
