<?php
/** Usage: $page_title, $meta_desc (optional), $nav ('home' on the home page), $og_image (optional). Menus come from Admin > Menus. */
$site   = setting('site_name', 'DoctorHub');
$siteTitle = $site;
$title  = isset($page_title) && $page_title ? $page_title . ' | ' . $site : $site . ' – ' . setting('tagline');
$desc   = $meta_desc ?? setting('meta_description');
$nav    = $nav ?? '';
$logo   = setting('logo');
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?></title>
<meta name="description" content="<?= e($desc) ?>">
<meta name="csrf" content="<?= e(csrf_token()) ?>">
<meta property="og:title" content="<?= e($title) ?>">
<meta property="og:description" content="<?= e($desc) ?>">
<?php if (!empty($og_image)): ?><meta property="og:image" content="<?= e($og_image) ?>"><?php endif; ?>
<?php if (!empty($canonical)): ?><link rel="canonical" href="<?= e($canonical) ?>"><?php endif; ?>
<link rel="icon" href="<?= e($logo ? upload_url($logo) : asset('img/favicon.svg')) ?>">
<script>document.documentElement.className+=" js";</script>
<link rel="stylesheet" href="<?= e(asset('css/style.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('css/ui-upgrade.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('css/modern.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('css/promo.css')) ?>">
<?= $head_extra ?? '' ?>
<script>window.APP={base:<?= json_encode(base_url()) ?>,whatsapp:<?= json_encode(digits(setting('whatsapp'))) ?>,phone:<?= json_encode(setting('phone')) ?>};</script>
</head>
<body class="page-<?= e($nav ?: 'inner') ?>">
<a class="skip-link" href="#main">Skip to content</a>

<?php
$sos   = trim((string) setting('emergency_phone')) ?: trim((string) setting('phone'));
$hours = split_list(setting('working_hours'));
$soc   = ['facebook' => 'Facebook', 'instagram' => 'Instagram', 'linkedin' => 'LinkedIn', 'youtube' => 'YouTube', 'twitter' => 'X (Twitter)'];
?>
<?php require_once __DIR__ . '/announce_bar.php'; render_announce_bar(); ?>
<div class="topbar">
  <div class="container topbar__in">
    <div class="topbar__left">
      <?php if ($sos !== ''): ?><a class="topbar__sos" href="<?= e(tel_link($sos)) ?>"><span class="topbar__pulse" aria-hidden="true"></span><?= icon('phone', 14) ?> <?= e(t('topbar_emergency')) ?>: <strong><?= e($sos) ?></strong></a><?php endif; ?>
      <?php if ($hours): ?><span class="topbar__hours"><?= icon('clock', 14) ?> <?= e($hours[0]) ?></span><?php endif; ?>
    </div>
    <div class="topbar__right">
      <?php if (setting('email')): ?><a class="topbar__mail" href="mailto:<?= e(setting('email')) ?>"><?= icon('mail', 14) ?> <?= e(setting('email')) ?></a><?php endif; ?>
      <?php if (setting('phone') && setting('phone') !== $sos): ?><a class="topbar__tel" href="<?= e(tel_link(setting('phone'))) ?>"><?= icon('phone', 14) ?> <?= e(setting('phone')) ?></a><?php endif; ?>
      <span class="topbar__social"><?php foreach ($soc as $k => $label): if (trim((string) setting($k)) === '') continue; ?><a href="<?= e(setting($k)) ?>" target="_blank" rel="noopener noreferrer" aria-label="<?= e($label) ?>"><?= icon($k, 14) ?></a><?php endforeach; ?></span>
    </div>
  </div>
</div>

<header class="site-header" id="siteHeader">
  <div class="container header__in">
    <a class="brand" href="<?= e(url()) ?>">
      <?php if ($logo): ?><img src="<?= e(upload_url($logo)) ?>" alt="<?= e($site) ?>" height="56" class="brand__logo"><?php else: ?>
        <span class="brand__mark"><?= icon('heart', 22) ?></span><span class="brand__txt"><span class="brand__name"><?= e($site) ?></span><?php if (setting('tagline')): ?><span class="brand__tag"><?= e(setting('tagline')) ?></span><?php endif; ?></span>
      <?php endif; ?>
    </a>

    <button type="button" class="btn btn-accent header-book" data-book data-doctor-id="" data-doctor-name=""><?= icon('calendar', 16) ?> <span><?= e(t('header_cta')) ?></span></button>

    <button class="nav-toggle" type="button" aria-label="Open menu" aria-expanded="false" aria-controls="mainNav"><span class="icon-open"><?= icon('menu', 26) ?></span><span class="icon-close"><?= icon('x', 26) ?></span></button>

    <nav class="main-nav" id="mainNav" aria-label="Main">
      <ul>
        <?php foreach (menu_tree('header') as $it): $kids = $it['children']; $act = menu_item_active($it);
          $tgt = $it['open_new'] ? ' target="_blank" rel="noopener"' : ''; ?>
          <?php if ($it['url'] === '@departments'): $deps = nav_departments(12); if (!$deps) continue; $onDocs = basename($_SERVER['SCRIPT_NAME'] ?? '') === 'doctors.php'; ?>
            <li class="has-sub has-mega<?= $onDocs ? ' is-current' : '' ?>">
              <button type="button" class="sub-toggle" aria-expanded="false"><?= e($it['label']) ?> <?= icon('chevron-down', 16) ?></button>
              <ul class="sub sub--mega">
                <?php foreach ($deps as $dp): ?><li><a href="<?= e(url('doctors.php?spec[]=' . (int) $dp['id'])) ?>"><?= e($dp['name']) ?></a></li><?php endforeach; ?>
                <li class="sub__all"><a href="<?= e(url('doctors.php')) ?>">All departments &amp; doctors <?= icon('arrow-right', 14) ?></a></li>
              </ul>
            </li>
          <?php elseif ($it['url'] === '@book'): ?>
            <li><button type="button" class="sub-toggle nav-linkbtn" data-book data-doctor-id="" data-doctor-name=""><?= e($it['label']) ?></button></li>
          <?php elseif ($kids): ?>
            <li class="has-sub<?= $act ? ' is-current' : '' ?>">
              <button type="button" class="sub-toggle" aria-expanded="false"><?= e($it['label']) ?> <?= icon('chevron-down', 16) ?></button>
              <ul class="sub">
                <?php foreach ($kids as $k): ?><li><a href="<?= e(link_href($k['url'])) ?>"<?= $k['open_new'] ? ' target="_blank" rel="noopener"' : '' ?> class="<?= menu_is_current($k['url']) ? 'active' : '' ?>"><?= e($k['label']) ?></a></li><?php endforeach; ?>
              </ul>
            </li>
          <?php else: ?>
            <li><a href="<?= e(link_href($it['url'])) ?>"<?= $tgt ?> class="<?= $act ? 'active' : '' ?>"><?= e($it['label']) ?></a></li>
          <?php endif; ?>
        <?php endforeach; ?>
      </ul>
      <button type="button" class="btn btn-accent nav-cta" data-book data-doctor-id="" data-doctor-name=""><?= icon('calendar', 16) ?> <?= e(t('header_cta')) ?></button>
    </nav>
  </div>
</header>
<main id="main">
