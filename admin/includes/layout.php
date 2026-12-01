<?php

function admin_header(string $title, string $active = ''): void
{
    $u = admin_user();
    $mods = admin_modules();
    $newAppt = admin_can('appointments') ? (int) fetch_val("SELECT COUNT(*) FROM appointments WHERE status='new'") : 0;
    $newInq  = admin_can('inquiries') ? (int) fetch_val("SELECT COUNT(*) FROM inquiries WHERE status='new'") : 0;
    $icons = ['banners' => 'image', 'ads' => 'image', 'gallery' => 'image', 'videos' => 'play', 'testimonials' => 'quote', 'blogs' => 'book', 'events' => 'calendar',
              'popups' => 'message', 'about_sections' => 'file-text', 'bot_faqs' => 'bot', 'doctors' => 'heart', 'specialties' => 'activity'];
    $groupIcons = ['Committee' => 'users', 'Website' => 'globe', 'Home Page' => 'home', 'Doctors' => 'heart', 'Media' => 'film', 'Content' => 'folder'];
    $groups = [];
    foreach ($mods as $key => $m) if (admin_can($key)) $groups[$m['group']][$key] = $m;
    $flash = flash();
    $a = fn($k) => $active === $k ? ' class="is-active"' : '';
    $site = setting('site_name', 'DoctorHub');
    ?><!DOCTYPE html>
<html lang="en"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<title><?= e($title) ?> · Admin · <?= e($site) ?></title>
<link rel="icon" href="<?= e(asset('img/favicon.svg')) ?>">
<link rel="stylesheet" href="<?= e(url('admin/assets/admin.css') . '?v=' . @filemtime(__DIR__ . '/../assets/admin.css')) ?>">
<meta name="csrf" content="<?= e(csrf_token()) ?>">
</head>
<body>
<div class="shell">
  <aside class="side" id="side">
    <a class="side__brand" href="<?= e(url('admin/')) ?>"><span class="side__mark<?= setting('logo') ? ' has-logo' : '' ?>"><?php if (setting('logo')): ?><img src="<?= e(upload_url(setting('logo'))) ?>" alt=""><?php else: ?><?= icon('heart', 20) ?><?php endif; ?></span><span><?= e($site) ?><small>Admin Panel</small></span></a>
    <nav aria-label="Admin">
      <a href="<?= e(url('admin/')) ?>"<?= $a('dashboard') ?>><?= icon('grid', 18) ?> Dashboard</a>
      <?php if (admin_can('appointments') || admin_can('inquiries')): ?><div class="side__label">Inbox</div><?php endif; ?>
      <?php if (admin_can('appointments')): ?><a href="<?= e(url('admin/inbox.php?t=appointments')) ?>"<?= $a('appointments') ?>><?= icon('calendar', 18) ?> Appointments <?= $newAppt ? '<b class="badge">' . $newAppt . '</b>' : '' ?></a><?php endif; ?>
      <?php if (admin_can('inquiries')): ?><a href="<?= e(url('admin/inbox.php?t=inquiries')) ?>"<?= $a('inquiries') ?>><?= icon('mail', 18) ?> Inquiries <?= $newInq ? '<b class="badge">' . $newInq . '</b>' : '' ?></a><?php endif; ?>
      <?php foreach ($groups as $g => $items):
          $open = isset($items[$active]) || ($g === 'Doctors' && $active === 'import') || ($g === 'Media' && $active === 'gallery-bulk'); ?>
        <details class="side__group"<?= $open ? ' open' : '' ?>>
          <summary><?= icon($groupIcons[$g] ?? 'folder', 18) ?> <?= e($g) ?> <?= icon('chevron-down', 14) ?></summary>
          <?php foreach ($items as $key => $m): ?>
            <a href="<?= e(url('admin/crud.php?m=' . $key)) ?>"<?= $a($key) ?>><?= icon($m['icon'] ?? ($icons[$key] ?? 'file-text'), 16) ?> <?= e($m['label']) ?></a>
          <?php endforeach; ?>
          <?php if ($g === 'Doctors' && admin_can('import')): ?><a href="<?= e(url('admin/import.php')) ?>"<?= $a('import') ?>><?= icon('upload', 16) ?> Import (CSV)</a><?php endif; ?>
          <?php if ($g === 'Media' && admin_can('gallery-bulk')): ?><a href="<?= e(url('admin/gallery-bulk.php')) ?>"<?= $a('gallery-bulk') ?>><?= icon('upload', 16) ?> Bulk photo upload</a><?php endif; ?>
        </details>
      <?php endforeach; ?>
      <div class="side__label">Site</div>
      <?php if (admin_can('texts')): ?><a href="<?= e(url('admin/texts.php')) ?>"<?= $a('texts') ?>><?= icon('type', 18) ?> Page Texts</a><?php endif; ?>
      <?php if (admin_can('settings')): ?><a href="<?= e(url('admin/settings.php')) ?>"<?= $a('settings') ?>><?= icon('settings', 18) ?> Site Settings</a><?php endif; ?>
      <?php if (admin_is_super()): ?><a href="<?= e(url('admin/users.php')) ?>"<?= $a('users') ?>><?= icon('shield', 18) ?> Admin Users</a><?php endif; ?>
      <a href="<?= e(url('admin/account.php')) ?>"<?= $a('account') ?>><?= icon('user', 18) ?> My Account</a>
    </nav>
    <div class="side__foot">
      <a href="<?= e(url()) ?>" target="_blank" rel="noopener"><?= icon('external', 16) ?> View website</a>
      <a href="<?= e(url('admin/logout.php')) ?>" class="logout"><?= icon('logout', 16) ?> Logout</a>
    </div>
  </aside>
  <div class="main">
    <header class="top">
      <button class="menu-btn" id="menuBtn" type="button" aria-label="Menu"><?= icon('menu', 24) ?></button>
      <h1><?= e($title) ?></h1>
      <a class="btn btn--ghost btn--sm top__site" href="<?= e(url()) ?>" target="_blank" rel="noopener"><?= icon('eye', 15) ?> <span>View site</span></a>
      <span class="top__user"><span class="avatar"><?= e(mb_strtoupper(mb_substr($u['name'] ?? 'A', 0, 1))) ?></span><span class="top__name"><?= e($u['name'] ?? '') ?><?= ($u['role'] ?? '') === 'super' ? ' <small class="role-tag">Super admin</small>' : '' ?></span></span>
    </header>
    <div class="content">
      <?php if ($flash): ?><div class="toast toast--<?= e($flash['t']) ?>" role="status" data-toast><?= icon($flash['t'] === 'error' ? 'x' : 'check', 18) ?> <span><?= e($flash['m']) ?></span></div><?php endif; ?>
<?php
}

function admin_footer(): void
{ ?>
    </div>
  </div>
</div>
<div class="dlg" id="dlg" hidden role="dialog" aria-modal="true" aria-labelledby="dlgTitle">
  <div class="dlg__box">
    <h3 id="dlgTitle">Are you sure?</h3>
    <p id="dlgMsg"></p>
    <div class="dlg__actions"><button type="button" class="btn btn--ghost" data-dlg-no>Cancel</button><button type="button" class="btn btn--danger-solid" data-dlg-yes>Yes, continue</button></div>
  </div>
</div>
<script src="<?= e(url('admin/assets/admin.js') . '?v=' . @filemtime(__DIR__ . '/../assets/admin.js')) ?>" defer></script>
</body></html>
<?php
}

/** Upload helper that returns web path or shows nothing */
function admin_img(?string $p, int $h = 44): string
{
    if (!$p) return '<span class="noimg">–</span>';
    return '<img src="' . e(upload_url($p)) . '" alt="" height="' . $h . '" loading="lazy" class="thumb">';
}
