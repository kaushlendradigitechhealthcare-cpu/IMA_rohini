<?php
require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/layout.php';
$u = require_admin();
$err = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post_csrf();
    $row = fetch_one('SELECT * FROM admins WHERE id = ?', [$u['id']]);
    $name = trim((string) ($_POST['name'] ?? '')); $email = strtolower(trim((string) ($_POST['email'] ?? '')));
    $cur = (string) ($_POST['current'] ?? ''); $new = (string) ($_POST['new'] ?? ''); $conf = (string) ($_POST['confirm'] ?? '');
    if ($name === '') $err[] = 'Name is required.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $err[] = 'A valid email is required.';
    elseif (fetch_one('SELECT id FROM admins WHERE email = ? AND id <> ?', [$email, $u['id']])) $err[] = 'That email is already used.';
    if ($new !== '' || $cur !== '' || $conf !== '') {
        if (!password_verify($cur, $row['password'])) $err[] = 'Current password is incorrect.';
        if (strlen($new) < 8) $err[] = 'New password must be at least 8 characters.';
        if ($new !== $conf) $err[] = 'New password and confirmation do not match.';
    }
    if (!$err) {
        q('UPDATE admins SET name = ?, email = ? WHERE id = ?', [$name, $email, $u['id']]);
        if ($new !== '') q('UPDATE admins SET password = ? WHERE id = ?', [password_hash($new, PASSWORD_DEFAULT), $u['id']]);
        $_SESSION['admin'] = ['id' => $u['id'], 'name' => $name, 'email' => $email, 'role' => $u['role']];
        flash('Account updated.');
        redirect(url('admin/account.php'));
    }
}
$cur = fetch_one('SELECT name, email FROM admins WHERE id = ?', [$u['id']]);
admin_header('My Account', 'account');
if ($err): ?><div class="alert alert--error"><ul class="err-list"><?php foreach ($err as $x): ?><li><?= e($x) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<form class="form form--narrow" method="post" autocomplete="off">
  <?= csrf_field() ?>
  <div class="form__grid">
    <div class="fld fld--wide"><label>Name</label><input name="name" value="<?= e($_POST['name'] ?? $cur['name']) ?>" required></div>
    <div class="fld fld--wide"><label>Email (login)</label><input type="email" name="email" value="<?= e($_POST['email'] ?? $cur['email']) ?>" required></div>
    <h2 class="form__heading">Change password (optional)</h2>
    <div class="fld fld--wide"><label>Current password</label><input type="password" name="current" autocomplete="current-password"></div>
    <div class="fld fld--wide"><label>New password (min 8 characters)</label><input type="password" name="new" autocomplete="new-password"></div>
    <div class="fld fld--wide"><label>Confirm new password</label><input type="password" name="confirm" autocomplete="new-password"></div>
  </div>
  <div class="form__actions"><button class="btn btn--primary" type="submit">Save</button></div>
</form>
<?php admin_footer(); ?>
