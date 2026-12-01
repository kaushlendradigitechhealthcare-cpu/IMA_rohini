<?php
require_once __DIR__ . '/../../includes/init.php';

const ADMIN_IDLE_SECONDS = 7200;

function admin_modules(): array { static $m = null; return $m ??= require __DIR__ . '/modules.php'; }

/** Pages that can be given to an admin user. Module pages come from modules.php, the rest are listed here. */
function admin_pages(): array
{
    static $p = null;
    if ($p !== null) return $p;
    $p = [];
    foreach (admin_modules() as $key => $m) $p[$key] = ['label' => $m['label'], 'group' => $m['group'], 'crud' => true];
    $p['appointments'] = ['label' => 'Appointments', 'group' => 'Inbox', 'crud' => false, 'acts' => ['view' => 'View', 'edit' => 'Change status', 'delete' => 'Delete']];
    $p['inquiries']    = ['label' => 'Inquiries',    'group' => 'Inbox', 'crud' => false, 'acts' => ['view' => 'View', 'edit' => 'Change status', 'delete' => 'Delete']];
    $p['import']       = ['label' => 'Import doctors (CSV)', 'group' => 'Doctors', 'crud' => false, 'acts' => ['view' => 'Use']];
    $p['gallery-bulk'] = ['label' => 'Bulk photo upload',    'group' => 'Media',   'crud' => false, 'acts' => ['view' => 'Use']];
    $p['texts']        = ['label' => 'Page Texts',    'group' => 'Site', 'crud' => false, 'acts' => ['view' => 'View', 'edit' => 'Edit']];
    $p['settings']     = ['label' => 'Site Settings', 'group' => 'Site', 'crud' => false, 'acts' => ['view' => 'View', 'edit' => 'Edit']];
    foreach ($p as $k => &$v) {
        if ($v['crud']) $v['acts'] = ['view' => 'View', 'add' => 'Add', 'edit' => 'Edit', 'delete' => 'Delete'];
        if (!empty(admin_modules()[$k]['no_add']))    unset($v['acts']['add']);
        if (!empty(admin_modules()[$k]['no_delete'])) unset($v['acts']['delete']);
    }
    unset($v);
    return $p;
}

/** Logged-in admin from the session (also re-checks that the account still exists and is active). */
function admin_user(): ?array
{
    static $checked = false;
    if (empty($_SESSION['admin'])) return null;
    if (time() - ($_SESSION['admin_seen'] ?? 0) > ADMIN_IDLE_SECONDS) { unset($_SESSION['admin'], $_SESSION['admin_seen']); return null; }
    $_SESSION['admin_seen'] = time();
    if (!$checked) {
        $checked = true;
        $row = fetch_one('SELECT id, name, email, role, is_active FROM admins WHERE id = ?', [(int) $_SESSION['admin']['id']]);
        if (!$row || !(int) $row['is_active']) { unset($_SESSION['admin'], $_SESSION['admin_seen']); return null; }
        $_SESSION['admin'] = ['id' => (int) $row['id'], 'name' => $row['name'], 'email' => $row['email'], 'role' => $row['role']];   // role changes apply immediately
    }
    return $_SESSION['admin'];
}
function admin_is_super(): bool { return (admin_user()['role'] ?? '') === 'super'; }

/** Permission check. $act = view | add | edit | delete. Super admins can do everything. */
function admin_can(string $page, string $act = 'view'): bool
{
    static $map = null;
    $u = admin_user();
    if (!$u) return false;
    if ($u['role'] === 'super') return true;
    if (!in_array($act, ['view', 'add', 'edit', 'delete'], true)) return false;
    if ($map === null) {
        $map = [];
        foreach (fetch_all('SELECT page, can_view, can_add, can_edit, can_delete FROM admin_permissions WHERE admin_id = ?', [$u['id']]) as $r) $map[$r['page']] = $r;
    }
    return !empty($map[$page]['can_view']) && !empty($map[$page]['can_' . $act]);   // anything beyond "view" also needs view
}
/** First page this user may open (used for the landing link when the dashboard has nothing for them). */
function admin_can_any(): bool
{
    foreach (array_keys(admin_pages()) as $k) if (admin_can($k)) return true;
    return false;
}

function require_admin(): array
{
    $u = admin_user();
    if (!$u) redirect(url('admin/login.php'));
    header('Cache-Control: no-store');
    return $u;
}
/** Stop with a friendly "no access" screen (or JSON for AJAX) unless the user has the permission. */
function require_perm(string $page, string $act = 'view'): void
{
    require_admin();
    if (admin_can($page, $act)) return;
    http_response_code(403);
    if (!function_exists('admin_header')) require_once __DIR__ . '/layout.php';
    $what = admin_pages()[$page]['label'] ?? $page;
    admin_header('No access', '');
    ?>
    <div class="panel noaccess"><div class="noaccess__ic"><?= icon('lock', 34) ?></div>
      <h2>You don’t have permission</h2>
      <p>Your account can’t <strong><?= e($act === 'view' ? 'open' : $act) ?></strong> <strong><?= e($what) ?></strong>. Ask a super admin to update your access in <em>Admin Users</em>.</p>
      <a class="btn btn--primary" href="<?= e(url('admin/')) ?>">Back to dashboard</a></div>
    <?php
    admin_footer();
    exit;
}
function require_post_csrf(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_ok()) {
        http_response_code(400);
        exit('Invalid or expired request. Go back, refresh the page and try again.');
    }
}
