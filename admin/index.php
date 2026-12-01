<?php
require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/layout.php';
require_admin();

$stat = fn($sql) => (int) fetch_val($sql);
$cards = [
    ['Doctors', $stat('SELECT COUNT(*) FROM doctors'), 'crud.php?m=doctors', $stat('SELECT COUNT(*) FROM doctors WHERE is_pinned=1') . ' pinned on home', 'heart', 'doctors'],
    ['Committee members', $stat('SELECT COUNT(*) FROM members'), 'crud.php?m=members', $stat('SELECT COUNT(*) FROM member_groups') . ' groups · ' . $stat('SELECT COUNT(*) FROM designations') . ' designations', 'users', 'members'],
    ['New appointments', $stat("SELECT COUNT(*) FROM appointments WHERE status='new'"), 'inbox.php?t=appointments&status=new', $stat('SELECT COUNT(*) FROM appointments') . ' total', 'calendar', 'appointments'],
    ['New inquiries', $stat("SELECT COUNT(*) FROM inquiries WHERE status='new'"), 'inbox.php?t=inquiries&status=new', $stat('SELECT COUNT(*) FROM inquiries') . ' total', 'mail', 'inquiries'],
    ['Pages & menus', $stat('SELECT COUNT(*) FROM pages'), 'crud.php?m=pages', $stat('SELECT COUNT(*) FROM menu_items') . ' menu links', 'file-text', 'pages'],
    ['Gallery photos', $stat('SELECT COUNT(*) FROM gallery'), 'crud.php?m=gallery', $stat('SELECT COUNT(*) FROM gallery WHERE is_pinned=1') . ' pinned', 'image', 'gallery'],
    ['Videos', $stat('SELECT COUNT(*) FROM videos'), 'crud.php?m=videos', $stat('SELECT COUNT(*) FROM videos WHERE is_pinned=1') . ' pinned', 'play', 'videos'],
    ['Blog articles', $stat('SELECT COUNT(*) FROM blogs'), 'crud.php?m=blogs', $stat('SELECT COUNT(*) FROM events') . ' events', 'book', 'blogs'],
];
$cards = array_values(array_filter($cards, fn($c) => admin_can($c[5])));
$canAppt = admin_can('appointments'); $canInq = admin_can('inquiries');
$appts = $canAppt ? fetch_all('SELECT id, name, phone, doctor_name, status, created_at FROM appointments ORDER BY id DESC LIMIT 8') : [];
$inqs  = $canInq ? fetch_all('SELECT id, name, subject, status, created_at FROM inquiries ORDER BY id DESC LIMIT 6') : [];

/* 14-day activity chart (appointments + inquiries) */
$days = [];
for ($i = 13; $i >= 0; $i--) $days[date('Y-m-d', strtotime("-$i day"))] = [0, 0];
foreach (fetch_all('SELECT DATE(created_at) d, COUNT(*) c FROM appointments WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 13 DAY) GROUP BY d') as $r) if (isset($days[$r['d']])) $days[$r['d']][0] = (int) $r['c'];
foreach (fetch_all('SELECT DATE(created_at) d, COUNT(*) c FROM inquiries WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 13 DAY) GROUP BY d') as $r) if (isset($days[$r['d']])) $days[$r['d']][1] = (int) $r['c'];
$maxV = max(4, ...array_map(fn($v) => $v[0] + $v[1], array_values($days)));
$sumA = array_sum(array_column($days, 0)); $sumI = array_sum(array_column($days, 1));
$hour = (int) date('G'); $greet = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');

admin_header('Dashboard', 'dashboard');
?>
<section class="welcome">
  <div><h2><?= e($greet) ?>, <?= e(explode(' ', trim(admin_user()['name'] ?? 'Admin'))[0]) ?> 👋</h2><p>Here is what’s happening on <?= e(setting('site_name')) ?> today.</p></div>
  <div class="welcome__btns">
    <?php if (admin_can('members', 'add')): ?><a class="btn btn--gold" href="<?= e(url('admin/crud.php?m=members&action=add')) ?>"><?= icon('plus', 16) ?> Add member</a><?php endif; ?>
    <?php if (admin_can('doctors', 'add')): ?><a class="btn btn--light" href="<?= e(url('admin/crud.php?m=doctors&action=add')) ?>"><?= icon('plus', 16) ?> Add doctor</a><?php endif; ?>
    <?php if (admin_can('pages', 'add')): ?><a class="btn btn--light" href="<?= e(url('admin/crud.php?m=pages&action=add')) ?>"><?= icon('plus', 16) ?> New page</a><?php endif; ?>
  </div>
</section>

<div class="cards">
  <?php foreach ($cards as $i => [$label, $n, $href, $sub, $ic]): ?>
    <a class="stat-card c<?= $i % 4 ?>" href="<?= e(url('admin/' . $href)) ?>"><span class="stat-card__ic"><?= icon($ic, 22) ?></span><div><span><?= e($label) ?></span><strong><?= number_format($n) ?></strong><small><?= e($sub) ?></small></div></a>
  <?php endforeach; ?>
</div>

<?php if (!$cards && !$canAppt && !$canInq && !admin_can_any()): ?>
  <div class="panel noaccess"><div class="noaccess__ic"><?= icon('lock', 34) ?></div><h2>No pages assigned yet</h2><p>Your account is active but has no page access. Ask a super admin to grant permissions in <em>Admin Users</em>.</p></div>
<?php endif; ?>
<?php if ($canAppt || $canInq): ?>
<div class="two-col two-col--wide">
  <section class="panel"><div class="panel__head"><h2>Requests – last 14 days</h2><span class="legend"><i class="lg lg--a"></i> Appointments (<?= $sumA ?>) <i class="lg lg--b"></i> Inquiries (<?= $sumI ?>)</span></div>
    <svg class="chart" viewBox="0 0 560 200" role="img" aria-label="Appointments and inquiries over the last 14 days" preserveAspectRatio="none">
      <?php for ($g = 0; $g <= 4; $g++): $y = 170 - $g * 36; ?><line x1="0" x2="560" y1="<?= $y ?>" y2="<?= $y ?>" class="grid"/><text x="0" y="<?= $y - 4 ?>" class="tick"><?= (int) round($maxV * $g / 4) ?></text><?php endfor; ?>
      <?php $i = 0; foreach ($days as $d => [$ca, $ci]): $x = 30 + $i * 38; $ha = $ca / $maxV * 144; $hi = $ci / $maxV * 144; ?>
        <rect x="<?= $x ?>" y="<?= 170 - $ha ?>" width="26" height="<?= $ha ?>" rx="4" class="bar bar--a"><title><?= e(date('d M', strtotime($d))) ?>: <?= $ca ?> appointments</title></rect>
        <rect x="<?= $x ?>" y="<?= 170 - $ha - $hi ?>" width="26" height="<?= $hi ?>" rx="4" class="bar bar--b"><title><?= e(date('d M', strtotime($d))) ?>: <?= $ci ?> inquiries</title></rect>
        <text x="<?= $x + 13 ?>" y="190" class="tick tick--c"><?= e(date('j', strtotime($d))) ?></text>
      <?php $i++; endforeach; ?>
    </svg>
  </section>
  <section class="panel"><div class="panel__head"><h2>Manage your site</h2></div>
    <div class="shortcuts">
      <?php if (admin_can('members')): ?><a href="<?= e(url('admin/crud.php?m=members')) ?>"><?= icon('users', 20) ?><b>Committee members</b><small>Profiles &amp; positions</small></a><?php endif; ?>
      <?php if (admin_can('designations')): ?><a href="<?= e(url('admin/crud.php?m=designations')) ?>"><?= icon('award', 20) ?><b>Designations</b><small>Chairman, Directors…</small></a><?php endif; ?>
      <?php if (admin_can('menu_items')): ?><a href="<?= e(url('admin/crud.php?m=menu_items')) ?>"><?= icon('list', 20) ?><b>Menus</b><small>Header &amp; footer</small></a><?php endif; ?>
      <?php if (admin_can('home_sections')): ?><a href="<?= e(url('admin/crud.php?m=home_sections')) ?>"><?= icon('sliders', 20) ?><b>Home sections</b><small>Order &amp; headings</small></a><?php endif; ?>
      <?php if (admin_can('texts')): ?><a href="<?= e(url('admin/texts.php')) ?>"><?= icon('type', 20) ?><b>Page texts</b><small>Edit any wording</small></a><?php endif; ?>
      <?php if (admin_can('import')): ?><a href="<?= e(url('admin/import.php')) ?>"><?= icon('upload', 20) ?><b>Import doctors</b><small>CSV upload</small></a><?php endif; ?>
    </div>
  </section>
</div>

<?php endif; ?>
<div class="two-col">
  <?php if ($canAppt): ?><section class="panel"><div class="panel__head"><h2>Latest appointment requests</h2><a href="<?= e(url('admin/inbox.php?t=appointments')) ?>">View all →</a></div>
    <div class="tbl-wrap"><table class="tbl"><thead><tr><th>Patient</th><th>Doctor</th><th>Status</th><th>Date</th></tr></thead><tbody>
    <?php foreach ($appts as $r): ?><tr><td><strong><?= e($r['name']) ?></strong><br><small><?= e($r['phone']) ?></small></td><td><?= e($r['doctor_name'] ?: '—') ?></td><td><span class="pill pill--<?= e($r['status']) ?>"><?= e($r['status']) ?></span></td><td class="nowrap"><?= e(fmt_date($r['created_at'], 'd M, H:i')) ?></td></tr><?php endforeach; ?>
    <?php if (!$appts): ?><tr><td colspan="4" class="empty">No requests yet.</td></tr><?php endif; ?>
    </tbody></table></div>
  </section><?php endif; ?>
  <?php if ($canInq): ?><section class="panel"><div class="panel__head"><h2>Latest inquiries</h2><a href="<?= e(url('admin/inbox.php?t=inquiries')) ?>">View all →</a></div>
    <div class="tbl-wrap"><table class="tbl"><thead><tr><th>Name</th><th>Subject</th><th>Status</th><th>Date</th></tr></thead><tbody>
    <?php foreach ($inqs as $r): ?><tr><td><strong><?= e($r['name']) ?></strong></td><td><?= e($r['subject'] ?: '—') ?></td><td><span class="pill pill--<?= e($r['status']) ?>"><?= e($r['status']) ?></span></td><td class="nowrap"><?= e(fmt_date($r['created_at'], 'd M, H:i')) ?></td></tr><?php endforeach; ?>
    <?php if (!$inqs): ?><tr><td colspan="4" class="empty">No inquiries yet.</td></tr><?php endif; ?>
    </tbody></table></div>
  </section><?php endif; ?>
</div>
<?php admin_footer(); ?>
