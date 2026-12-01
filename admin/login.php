<?php
require __DIR__ . '/includes/auth.php';
if (admin_user()) redirect(url('admin/'));

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $locked = ($_SESSION['login_lock'] ?? 0) > time();
    if (!csrf_ok()) $error = 'Session expired. Please try again.';
    elseif ($locked) $error = 'Too many attempts. Wait a few minutes and try again.';
    else {
        $email = strtolower(trim((string) ($_POST['email'] ?? '')));
        $row = fetch_one('SELECT * FROM admins WHERE email = ? LIMIT 1', [$email]);
        $pwOk = $row && password_verify((string) ($_POST['password'] ?? ''), $row['password']);
        if ($pwOk && !(int) $row['is_active']) $error = 'This account is disabled. Contact the super admin.';
        elseif ($pwOk) {
            session_regenerate_id(true);
            $_SESSION['admin'] = ['id' => (int) $row['id'], 'name' => $row['name'], 'email' => $row['email'], 'role' => $row['role']];
            $_SESSION['admin_seen'] = time(); $_SESSION['login_fail'] = 0;
            q('UPDATE admins SET last_login = NOW() WHERE id = ?', [(int) $row['id']]);
            if (password_needs_rehash($row['password'], PASSWORD_DEFAULT)) q('UPDATE admins SET password=? WHERE id=?', [password_hash($_POST['password'], PASSWORD_DEFAULT), (int) $row['id']]);
            redirect(url('admin/'));
        }
        if (!$error) {
            usleep(400000);
            $_SESSION['login_fail'] = ($_SESSION['login_fail'] ?? 0) + 1;
            if ($_SESSION['login_fail'] >= 5) { $_SESSION['login_lock'] = time() + 300; $_SESSION['login_fail'] = 0; }
            $error = 'Invalid email or password.';
        }
    }
}
?><!DOCTYPE html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex">
<title>Admin Login</title><link rel="icon" href="<?= e(asset('img/favicon.svg')) ?>">
<link rel="stylesheet" href="<?= e(url('admin/assets/admin.css')) ?>"></head>
<body class="login-body">
  <div class="login-wrap">
    <aside class="login-art">
      <?php $aLogo = setting('logo'); ?><span class="login-art__mark<?= $aLogo ? ' has-logo' : '' ?>"><?php if ($aLogo): ?><img src="<?= e(upload_url($aLogo)) ?>" alt=""><?php else: ?><?= icon('heart', 28) ?><?php endif; ?></span>
      <h2><?= e(setting('site_name', 'DoctorHub')) ?></h2>
      <p>Manage doctors, committee members, pages, menus and every piece of content from one place.</p>
      <ul><li><?= icon('check', 16) ?> Fully dynamic website</li><li><?= icon('check', 16) ?> Committee &amp; designations</li><li><?= icon('check', 16) ?> Menus, pages &amp; texts</li></ul>
    </aside>
    <form class="login-card" method="post" autocomplete="on">
      <h1>Welcome back</h1>
      <p>Sign in to the admin panel</p>
      <?php if ($error): ?><div class="alert alert--error" role="alert"><?= e($error) ?></div><?php endif; ?>
      <?= csrf_field() ?>
      <label>Email<input type="email" name="email" required autofocus autocomplete="username"></label>
      <label>Password<input type="password" name="password" required autocomplete="current-password"></label>
      <button class="btn btn--primary btn--block" type="submit">Sign in</button>
      <a class="login-card__back" href="<?= e(url()) ?>"><?= icon('arrow-left', 14) ?> Back to website</a>
    </form>
  </div>
</body></html>
