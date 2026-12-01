<?php
/**
 * Admin users: create staff logins and choose, page by page, what each person may view / add / edit / delete.
 * Super admins always have full access and are the only ones who can open this page.
 */
require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/layout.php';
$me = require_admin();
if (!admin_is_super()) { http_response_code(403); admin_header('No access', ''); ?>
  <div class="panel noaccess"><div class="noaccess__ic"><?= icon('lock', 34) ?></div><h2>Super admins only</h2><p>Only a super admin can manage admin users and permissions.</p><a class="btn btn--primary" href="<?= e(url('admin/')) ?>">Back to dashboard</a></div>
<?php admin_footer(); exit; }

$self   = url('admin/users.php');
$pages  = admin_pages();
$acts   = ['view' => 'View', 'add' => 'Add', 'edit' => 'Edit', 'delete' => 'Delete'];
$action = (string) ($_GET['action'] ?? 'list');
$id     = (int) ($_GET['id'] ?? 0);
$superCount = fn() => (int) fetch_val("SELECT COUNT(*) FROM admins WHERE role='super' AND is_active=1");

/* ---------------------------------------------------------------- delete / toggle active */
if ($action === 'delete' || $action === 'toggle') {
    require_post_csrf();
    $row = $id ? fetch_one('SELECT * FROM admins WHERE id = ?', [$id]) : null;
    if (!$row) flash('User not found.', 'error');
    elseif ($id === (int) $me['id']) flash('You cannot ' . ($action === 'delete' ? 'delete' : 'disable') . ' your own account.', 'error');
    elseif ($row['role'] === 'super' && (int) $row['is_active'] && $superCount() <= 1) flash('At least one active super admin is required.', 'error');
    elseif ($action === 'delete') { q('DELETE FROM admins WHERE id = ?', [$id]); flash('User deleted.'); }
    else { q('UPDATE admins SET is_active = 1 - is_active WHERE id = ?', [$id]); flash('User updated.'); }
    redirect($self);
}

/* ---------------------------------------------------------------- add / edit */
$errors = []; $row = []; $permRows = [];
if ($action === 'add' || $action === 'edit') {
    if ($action === 'edit') {
        $row = $id ? fetch_one('SELECT * FROM admins WHERE id = ?', [$id]) : null;
        if (!$row) { flash('User not found.', 'error'); redirect($self); }
        foreach (fetch_all('SELECT * FROM admin_permissions WHERE admin_id = ?', [$id]) as $r) $permRows[$r['page']] = $r;
    } else {
        $row = ['name' => '', 'email' => '', 'role' => 'staff', 'is_active' => 1];
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        require_post_csrf();
        $name  = trim((string) ($_POST['name'] ?? ''));
        $email = strtolower(trim((string) ($_POST['email'] ?? '')));
        $pass  = (string) ($_POST['password'] ?? '');
        $role  = ($_POST['role'] ?? '') === 'super' ? 'super' : 'staff';
        $act   = isset($_POST['is_active']) ? 1 : 0;
        if ($id === (int) $me['id']) { $role = $me['role']; $act = 1; }     // can't lock yourself out

        if ($name === '') $errors['name'] = 'Name is required.';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors['email'] = 'A valid email is required.';
        elseif (fetch_one('SELECT id FROM admins WHERE email = ? AND id <> ?', [$email, $id])) $errors['email'] = 'That email is already used.';
        if ($action === 'add' && strlen($pass) < 8) $errors['password'] = 'Password must be at least 8 characters.';
        if ($action === 'edit' && $pass !== '' && strlen($pass) < 8) $errors['password'] = 'New password must be at least 8 characters.';
        if ($action === 'edit' && $row['role'] === 'super' && (int) $row['is_active'] && ($role !== 'super' || !$act) && $superCount() <= 1) $errors['role'] = 'At least one active super admin is required.';

        // permissions from the matrix: add/edit/delete always imply view
        $perm = [];
        if ($role === 'staff') {
            foreach ($pages as $pk => $pg) {
                $p = (array) (($_POST['perm'] ?? [])[$pk] ?? []);
                $flags = [];
                foreach ($acts as $ak => $_) $flags[$ak] = isset($pg['acts'][$ak]) && !empty($p[$ak]) ? 1 : 0;
                if ($flags['add'] || $flags['edit'] || $flags['delete']) $flags['view'] = 1;
                if (array_sum($flags)) $perm[$pk] = $flags;
            }
        }
        $permRows = [];
        foreach ($perm as $pk => $fl) $permRows[$pk] = ['can_view' => $fl['view'], 'can_add' => $fl['add'], 'can_edit' => $fl['edit'], 'can_delete' => $fl['delete']];
        $row = array_merge($row, ['name' => $name, 'email' => $email, 'role' => $role, 'is_active' => $act]);

        if (!$errors) {
            $pdo = db();
            try {
                $pdo->beginTransaction();
                if ($action === 'add') {
                    q('INSERT INTO admins (name, email, password, role, is_active) VALUES (?, ?, ?, ?, ?)', [$name, $email, password_hash($pass, PASSWORD_DEFAULT), $role, $act]);
                    $id = last_id();
                } else {
                    q('UPDATE admins SET name = ?, email = ?, role = ?, is_active = ? WHERE id = ?', [$name, $email, $role, $act, $id]);
                    if ($pass !== '') q('UPDATE admins SET password = ? WHERE id = ?', [password_hash($pass, PASSWORD_DEFAULT), $id]);
                }
                q('DELETE FROM admin_permissions WHERE admin_id = ?', [$id]);
                foreach ($perm as $pk => $fl) q('INSERT INTO admin_permissions (admin_id, page, can_view, can_add, can_edit, can_delete) VALUES (?, ?, ?, ?, ?, ?)', [$id, $pk, $fl['view'], $fl['add'], $fl['edit'], $fl['delete']]);
                $pdo->commit();
                flash($action === 'add' ? 'User created.' : 'User updated.');
                redirect($self);
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                $errors['name'] = 'Could not save: ' . (DEBUG ? $e->getMessage() : 'database error.');
            }
        }
    }

    $grouped = [];
    foreach ($pages as $pk => $pg) $grouped[$pg['group']][$pk] = $pg;
    $isSelf = $id === (int) $me['id'];
    admin_header($action === 'add' ? 'Add Admin User' : 'Edit Admin User', 'users');
    ?>
    <div class="toolbar"><a class="btn btn--ghost" href="<?= e($self) ?>"><?= icon('arrow-left', 16) ?> Back to Admin Users</a></div>
    <?php if ($errors): ?><div class="alert alert--error"><ul class="err-list"><?php foreach ($errors as $x): ?><li><?= e($x) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
    <form class="form" method="post" autocomplete="off" action="<?= e($self . '?action=' . $action . ($id ? '&id=' . $id : '')) ?>">
      <?= csrf_field() ?>
      <div class="form__grid">
        <h2 class="form__heading">Login details</h2>
        <div class="fld"><label>Full name <b class="req">*</b></label><input name="name" value="<?= e($row['name']) ?>" required maxlength="120"></div>
        <div class="fld"><label>Email (login) <b class="req">*</b></label><input type="email" name="email" value="<?= e($row['email']) ?>" required maxlength="190"></div>
        <div class="fld"><label><?= $action === 'add' ? 'Password' : 'New password' ?> <?= $action === 'add' ? '<b class="req">*</b>' : '<small>(leave empty to keep the current one)</small>' ?></label><input type="password" name="password" minlength="8" autocomplete="new-password" <?= $action === 'add' ? 'required' : '' ?>><small class="muted">Minimum 8 characters.</small></div>
        <div class="fld"><label>Role</label>
          <select name="role" id="roleSel"<?= $isSelf ? ' disabled' : '' ?>>
            <option value="staff"<?= $row['role'] === 'staff' ? ' selected' : '' ?>>Staff – only the pages ticked below</option>
            <option value="super"<?= $row['role'] === 'super' ? ' selected' : '' ?>>Super admin – full access incl. users</option>
          </select>
          <?php if ($isSelf): ?><small class="muted">You can’t change your own role.</small><?php endif; ?></div>
        <div class="fld fld--check"><label class="check"><input type="checkbox" name="is_active" value="1"<?= !empty($row['is_active']) ? ' checked' : '' ?><?= $isSelf ? ' disabled' : '' ?>> <span>Account active (can sign in)</span></label></div>

        <div class="fld fld--wide" id="permBox">
          <h2 class="form__heading">Page permissions</h2>
          <div class="perm-tools">
            <button type="button" class="btn btn--ghost btn--sm" data-preset="all">Full access</button>
            <button type="button" class="btn btn--ghost btn--sm" data-preset="view">View only</button>
            <button type="button" class="btn btn--ghost btn--sm" data-preset="none">Clear all</button>
            <span class="muted small">Add / Edit / Delete automatically include View. The Dashboard and My Account are always available.</span>
          </div>
          <div class="tbl-wrap"><table class="tbl perm-tbl">
            <thead><tr><th>Page</th>
              <?php foreach ($acts as $ak => $al): ?><th class="c"><label class="check check--sm"><input type="checkbox" data-col="<?= e($ak) ?>"> <span><?= e($al) ?></span></label></th><?php endforeach; ?>
              <th class="c">All</th></tr></thead>
            <tbody>
            <?php foreach ($grouped as $g => $items): ?>
              <tr class="perm-group"><td colspan="6"><?= e($g) ?></td></tr>
              <?php foreach ($items as $pk => $pg): $pr = $permRows[$pk] ?? []; ?>
                <tr data-prow>
                  <td><?= e($pg['label']) ?></td>
                  <?php foreach ($acts as $ak => $al): ?>
                    <td class="c"><?php if (isset($pg['acts'][$ak])): ?><input type="checkbox" name="perm[<?= e($pk) ?>][<?= e($ak) ?>]" value="1" data-act="<?= e($ak) ?>"<?= !empty($pr['can_' . $ak]) ? ' checked' : '' ?> aria-label="<?= e($pg['label'] . ' – ' . ($pg['acts'][$ak])) ?>" title="<?= e($pg['acts'][$ak]) ?>"><?php else: ?><span class="muted">–</span><?php endif; ?></td>
                  <?php endforeach; ?>
                  <td class="c"><input type="checkbox" data-rowall aria-label="All for <?= e($pg['label']) ?>"></td>
                </tr>
              <?php endforeach; ?>
            <?php endforeach; ?>
            </tbody>
          </table></div>
        </div>
        <div class="alert fld--wide" id="superNote" hidden>Super admins always have full access to every page, including Admin Users – no permissions to choose.</div>
      </div>
      <div class="form__actions form__actions--sticky"><button class="btn btn--primary" type="submit"><?= icon('check', 16) ?> Save user</button><a class="btn btn--ghost" href="<?= e($self) ?>">Cancel</a></div>
    </form>
    <script>
    (function () {
      var box = document.getElementById('permBox'), note = document.getElementById('superNote'), sel = document.getElementById('roleSel');
      var rows = [].slice.call(box.querySelectorAll('[data-prow]'));
      function acts(r) { return [].slice.call(r.querySelectorAll('[data-act]')); }
      function view(r) { return r.querySelector('[data-act="view"]'); }
      function sync() {
        rows.forEach(function (r) { var a = acts(r); r.querySelector('[data-rowall]').checked = a.length && a.every(function (c) { return c.checked; }); });
        ['view', 'add', 'edit', 'delete'].forEach(function (k) {
          var c = box.querySelector('[data-col="' + k + '"]'), l = box.querySelectorAll('[data-act="' + k + '"]');
          c.checked = l.length && [].every.call(l, function (x) { return x.checked; });
        });
      }
      function role() { var s = sel.value === 'super'; box.hidden = s; note.hidden = !s; }
      box.addEventListener('change', function (e) {
        var t = e.target, r = t.closest('[data-prow]');
        if (t.hasAttribute('data-col')) rows.forEach(function (row) { var c = row.querySelector('[data-act="' + t.getAttribute('data-col') + '"]'); if (c) c.checked = t.checked; });
        if (r && t.hasAttribute('data-rowall')) acts(r).forEach(function (c) { c.checked = t.checked; });
        if (r && t.hasAttribute('data-act')) { var v = view(r); if (t.checked && v) v.checked = true; if (!t.checked && t.getAttribute('data-act') === 'view') acts(r).forEach(function (c) { c.checked = false; }); }
        if (t.hasAttribute('data-col')) rows.forEach(function (row) { var v = view(row); var a = row.querySelector('[data-act]:checked'); if (a && v) v.checked = true; });
        sync();
      });
      box.addEventListener('click', function (e) {
        var p = e.target.closest('[data-preset]'); if (!p) return; var m = p.getAttribute('data-preset');
        rows.forEach(function (r) { acts(r).forEach(function (c) { c.checked = m === 'all' || (m === 'view' && c.getAttribute('data-act') === 'view'); }); });
        sync();
      });
      if (sel) sel.addEventListener('change', role);
      sync(); role();
    })();
    </script>
    <?php
    admin_footer();
    exit;
}

/* ---------------------------------------------------------------- list */
$users = fetch_all("SELECT a.*, (SELECT COUNT(*) FROM admin_permissions p WHERE p.admin_id = a.id AND p.can_view = 1) AS pages FROM admins a ORDER BY a.role = 'super' DESC, a.name");
admin_header('Admin Users', 'users');
?>
<div class="toolbar"><span class="muted">Create logins for your team and choose exactly which admin pages each person can use.</span><a class="btn btn--primary" href="<?= e($self . '?action=add') ?>"><?= icon('plus', 16) ?> Add Admin User</a></div>
<div class="panel"><div class="tbl-wrap"><table class="tbl">
  <thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Access</th><th>Last login</th><th>Active</th><th class="r">Actions</th></tr></thead>
  <tbody>
  <?php foreach ($users as $u): $isMe = (int) $u['id'] === (int) $me['id']; ?>
    <tr>
      <td><strong><?= e($u['name']) ?></strong><?= $isMe ? ' <small class="role-tag">You</small>' : '' ?></td>
      <td><?= e($u['email']) ?></td>
      <td><span class="pill pill--<?= $u['role'] === 'super' ? 'confirmed' : 'contacted' ?>"><?= $u['role'] === 'super' ? 'Super admin' : 'Staff' ?></span></td>
      <td><?= $u['role'] === 'super' ? 'All pages' : ((int) $u['pages'] . ' of ' . count($pages) . ' pages') ?></td>
      <td class="nowrap"><?= $u['last_login'] ? e(fmt_date($u['last_login'], 'd M Y, H:i')) : '<span class="muted">Never</span>' ?></td>
      <td>
        <form method="post" action="<?= e($self . '?action=toggle&id=' . (int) $u['id']) ?>" class="inline"><?= csrf_field() ?>
          <button class="switch<?= $u['is_active'] ? ' is-on' : '' ?>" type="submit"<?= $isMe ? ' disabled style="opacity:.55;cursor:not-allowed"' : '' ?> aria-pressed="<?= $u['is_active'] ? 'true' : 'false' ?>" title="<?= $u['is_active'] ? 'Disable login' : 'Enable login' ?>"><i></i></button></form>
      </td>
      <td class="r nowrap">
        <a class="btn btn--sm btn--ghost" href="<?= e($self . '?action=edit&id=' . (int) $u['id']) ?>"><?= icon('edit', 14) ?> Edit</a>
        <?php if (!$isMe): ?><form method="post" action="<?= e($self . '?action=delete&id=' . (int) $u['id']) ?>" class="inline" data-confirm="Delete <?= e($u['name']) ?>? They will no longer be able to sign in."><?= csrf_field() ?><button class="btn btn--sm btn--danger btn--icon" type="submit" title="Delete" aria-label="Delete"><?= icon('trash', 14) ?></button></form><?php endif; ?>
      </td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table></div></div>
<?php admin_footer(); ?>
