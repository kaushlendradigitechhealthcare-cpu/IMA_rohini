<?php
require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/layout.php';
require_admin();

$t = ($_GET['t'] ?? 'appointments') === 'inquiries' ? 'inquiries' : 'appointments';
require_perm($t, 'view');
$canEdit = admin_can($t, 'edit'); $canDel = admin_can($t, 'delete');
$statuses = $t === 'appointments' ? ['new', 'contacted', 'confirmed', 'cancelled'] : ['new', 'contacted', 'closed'];
$self = url('admin/inbox.php?t=' . $t);

if (isset($_GET['action'])) {
    require_post_csrf();
    $id = (int) ($_GET['id'] ?? 0);
    if ($_GET['action'] === 'status') require_perm($t, 'edit');
    if ($_GET['action'] === 'delete') require_perm($t, 'delete');
    if ($_GET['action'] === 'status' && in_array($_POST['status'] ?? '', $statuses, true)) q("UPDATE `$t` SET status = ? WHERE id = ?", [$_POST['status'], $id]);
    if ($_GET['action'] === 'delete') { q("DELETE FROM `$t` WHERE id = ?", [$id]); flash('Deleted.'); }
    redirect($_POST['back'] ?? $self);
}

$status = in_array($_GET['status'] ?? '', $statuses, true) ? $_GET['status'] : '';
$qs = trim((string) ($_GET['q'] ?? ''));
$where = ['1=1']; $p = [];
if ($status) { $where[] = 'status = ?'; $p[] = $status; }
if ($qs !== '') { $l = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\%', '\_'], $qs) . '%'; $where[] = '(name LIKE ? OR phone LIKE ? OR email LIKE ?' . ($t === 'appointments' ? ' OR doctor_name LIKE ?' : '') . ')'; array_push($p, $l, $l, $l); if ($t === 'appointments') $p[] = $l; }
$W = implode(' AND ', $where);

if (($_GET['export'] ?? '') === '1') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $t . '-' . date('Y-m-d') . '.csv"');
    $out = fopen('php://output', 'w'); fwrite($out, "\xEF\xBB\xBF");
    $rs = q("SELECT * FROM `$t` WHERE $W ORDER BY id DESC", $p);
    $first = true;
    while ($r = $rs->fetch()) { if ($first) { fputcsv($out, array_keys($r)); $first = false; } fputcsv($out, array_map(fn($v) => preg_match('/^[=+\-@]/', (string) $v) ? "'" . $v : $v, $r)); }
    exit;
}

$per = ADMIN_PER_PAGE; $page = current_page();
$total = (int) fetch_val("SELECT COUNT(*) FROM `$t` WHERE $W", $p);
$page = min($page, max(1, (int) ceil($total / $per)));
$rows = fetch_all("SELECT * FROM `$t` WHERE $W ORDER BY id DESC LIMIT ? OFFSET ?", array_merge($p, [$per, ($page - 1) * $per]));

admin_header($t === 'appointments' ? 'Appointment Requests' : 'Inquiries', $t);
$back = $_SERVER['REQUEST_URI'];
?>
<div class="toolbar">
  <form class="search" method="get"><input type="hidden" name="t" value="<?= e($t) ?>">
    <input type="search" name="q" value="<?= e($qs) ?>" placeholder="Search name / phone / email…">
    <select name="status" onchange="this.form.submit()"><option value="">All statuses</option><?php foreach ($statuses as $s): ?><option value="<?= e($s) ?>"<?= $s === $status ? ' selected' : '' ?>><?= e(ucfirst($s)) ?></option><?php endforeach; ?></select>
    <button class="btn btn--ghost" type="submit"><?= icon('search', 16) ?></button></form>
  <span class="grow"></span>
  <a class="btn btn--ghost" href="<?= e($self . '&export=1' . ($status ? '&status=' . $status : '') . ($qs !== '' ? '&q=' . urlencode($qs) : '')) ?>">Export CSV</a>
</div>
<div class="panel panel--flush"><div class="tbl-wrap">
<table class="tbl tbl--hover">
  <thead><tr><th>Date</th><th>Name / Contact</th><?php if ($t === 'appointments'): ?><th>Doctor</th><th>Pref. date</th><?php else: ?><th>Subject</th><?php endif; ?><th>Message</th><th>Status</th><th class="r">Actions</th></tr></thead>
  <tbody>
  <?php foreach ($rows as $r): ?>
    <tr>
      <td class="nowrap"><?= e(fmt_date($r['created_at'], 'd M Y')) ?><br><small><?= e(fmt_date($r['created_at'], 'H:i')) ?></small></td>
      <td><strong><?= e($r['name']) ?></strong><br>
        <?php if ($r['phone']): ?><a href="<?= e(tel_link($r['phone'])) ?>"><?= e($r['phone']) ?></a> · <a href="<?= e(whatsapp_link($r['phone'])) ?>" target="_blank" rel="noopener">WhatsApp</a><br><?php endif; ?>
        <?php if ($r['email']): ?><a href="mailto:<?= e($r['email']) ?>"><?= e($r['email']) ?></a><?php endif; ?></td>
      <?php if ($t === 'appointments'): ?><td><?= e($r['doctor_name'] ?: '—') ?></td><td class="nowrap"><?= $r['preferred_date'] ? e(fmt_date($r['preferred_date'])) : '—' ?></td>
      <?php else: ?><td><?= e($r['subject'] ?: '—') ?></td><?php endif; ?>
      <td class="msg"><?= nl2br(e($r['message'] ?: '—')) ?></td>
      <td>
        <form method="post" action="<?= e($self . '&action=status&id=' . (int) $r['id']) ?>" class="inline"><?= csrf_field() ?><input type="hidden" name="back" value="<?= e($back) ?>">
          <select name="status" class="pill-select pill--<?= e($r['status']) ?>"<?= $canEdit ? '' : ' disabled' ?> onchange="this.form.submit()"><?php foreach ($statuses as $s): ?><option value="<?= e($s) ?>"<?= $s === $r['status'] ? ' selected' : '' ?>><?= e(ucfirst($s)) ?></option><?php endforeach; ?></select></form>
      </td>
      <td class="r"><?php if ($canDel): ?><form method="post" action="<?= e($self . '&action=delete&id=' . (int) $r['id']) ?>" class="inline" data-confirm="Delete this entry?"><?= csrf_field() ?><input type="hidden" name="back" value="<?= e($back) ?>"><button class="btn btn--sm btn--danger" type="submit">Delete</button></form><?php endif; ?></td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$rows): ?><tr><td colspan="7" class="empty">Nothing here yet.</td></tr><?php endif; ?>
  </tbody>
</table></div></div>
<p class="muted small"><?= number_format($total) ?> record<?= $total === 1 ? '' : 's' ?></p>
<?= pagination_html($total, $per, $page, url('admin/inbox.php')) ?>
<?php admin_footer(); ?>
