<?php
require __DIR__ . '/includes/init.php';

$slug = preg_replace('/[^a-z0-9\-]/', '', strtolower((string) ($_GET['slug'] ?? '')));
$m = $slug ? fetch_one('SELECT * FROM members WHERE slug = ? AND is_active = 1 LIMIT 1', [$slug]) : null;
if (!$m) render_404('Member not found', 'This profile may have been moved or removed.');

$roles = fetch_all('SELECT r.term, g.id AS gid, g.name AS grp, g.slug AS gslug, g.show_term, d.name AS designation
                      FROM member_roles r
                      JOIN member_groups g ON g.id = r.group_id AND g.is_active = 1
                      LEFT JOIN designations d ON d.id = r.designation_id
                     WHERE r.member_id = ?
                     ORDER BY g.sort_order, COALESCE(d.tier, 99), r.sort_order, r.id', [(int) $m['id']]);

$related = [];
if ($roles) {
    $related = fetch_all('SELECT ' . member_list_sql() . '
                            FROM member_roles r
                            JOIN members m ON m.id = r.member_id AND m.is_active = 1
                            LEFT JOIN designations d ON d.id = r.designation_id
                           WHERE r.group_id = ? AND m.id <> ?
                           ORDER BY COALESCE(d.tier, 99), r.sort_order, m.sort_order LIMIT 5', [(int) $roles[0]['gid'], (int) $m['id']]);
}

$wa  = whatsapp_link($m['whatsapp'], 'Hello ' . $m['name']);
$tel = tel_link($m['phone']);
$org = trim($m['organization'] . ($m['organization'] && $m['city'] ? ', ' : '') . $m['city']);
$social = member_social($m, 'social');
$hasContact = $tel || $m['email'] || $wa || $org || $social;

$page_title = $m['name'] . ($roles && $roles[0]['designation'] ? ' – ' . $roles[0]['designation'] : '');
$meta_desc  = excerpt($m['bio'] ?: ($m['message'] ?: ($m['name'] . ', ' . ($roles[0]['designation'] ?? 'member') . ' – ' . setting('site_name'))), 155);
$og_image   = $m['image'] ? (isset($_SERVER['HTTP_HOST']) ? ((!empty($_SERVER['HTTPS']) ? 'https://' : 'http://') . $_SERVER['HTTP_HOST']) : '') . upload_url($m['image']) : '';
$nav = '';
require __DIR__ . '/includes/header.php';
$crumbs = ['Our Team' => null];
if ($roles) $crumbs[$roles[0]['grp']] = url('team/' . $roles[0]['gslug']);
$crumbs[$m['name']] = null;
page_hero('Member Profile', '', $crumbs);
?>
<section class="section"><div class="container member">
  <aside class="member__side" data-reveal="left">
    <img class="member__photo" src="<?= e(member_img($m['image'])) ?>" alt="<?= e($m['name']) ?>" width="360" height="450" fetchpriority="high">
    <?php if ($hasContact): ?>
    <div class="member__card">
      <h3><?= icon('user', 18) ?> <?= e(t('member_details_title')) ?></h3>
      <ul class="info-list">
        <?php if ($org): ?><li><?= icon('building', 18) ?><div><small><?= $m['organization'] ? 'Organisation' : 'City' ?></small><span><?= e($org) ?></span></div></li><?php endif; ?>
        <?php if ($tel): ?><li><?= icon('phone', 18) ?><div><small>Phone</small><a href="<?= e($tel) ?>"><?= e($m['phone']) ?></a></div></li><?php endif; ?>
        <?php if ($m['email']): ?><li><?= icon('mail', 18) ?><div><small>Email</small><a href="mailto:<?= e($m['email']) ?>"><?= e($m['email']) ?></a></div></li><?php endif; ?>
      </ul>
      <?php if ($wa): ?><a class="btn btn-wa btn-block" style="margin-top:16px" href="<?= e($wa) ?>" target="_blank" rel="noopener"><?= icon('whatsapp', 16) ?> WhatsApp</a><?php endif; ?>
      <?php if ($social): ?><div style="margin-top:16px"><?= $social ?></div><?php endif; ?>
    </div>
    <?php endif; ?>
  </aside>

  <div class="member__main" data-reveal="right">
    <header class="member__head">
      <?php if ($roles): ?><div class="member__badges"><?php foreach ($roles as $r): if (!$r['designation']) continue; ?><span class="member__badge"><?= icon('award', 14) ?> <?= e($r['designation']) ?></span><?php endforeach; ?></div><?php endif; ?>
      <h1><?= e($m['name']) ?></h1>
      <?php $line = trim($m['qualification'] . ($m['qualification'] && $m['specialization'] ? ' · ' : '') . $m['specialization']); if ($line !== ''): ?><p class="member__qual"><?= e($line) ?></p><?php endif; ?>
    </header>

    <?php if (trim((string) $m['bio']) !== ''): ?>
    <section class="member__sec"><h2><?= e(t('member_about_title')) ?></h2><div class="prose"><?= render_rich($m['bio']) ?></div></section>
    <?php endif; ?>

    <?php if (trim((string) $m['message']) !== ''): ?>
    <section class="member__sec"><h2><?= e(t('member_message_title')) ?></h2><div class="prose"><?= render_rich($m['message']) ?></div></section>
    <?php endif; ?>

    <?php if ($roles): ?>
    <section class="member__sec"><h2><?= e(t('member_roles_title')) ?></h2>
      <ul class="roles">
        <?php foreach ($roles as $r): ?>
          <li><div><strong><?= e($r['designation'] ?: 'Member') ?></strong><span><a href="<?= e(url('team/' . $r['gslug'])) ?>"><?= e($r['grp']) ?></a></span></div><?php if ($r['term'] && $r['show_term']): ?><em><?= e($r['term']) ?></em><?php endif; ?></li>
        <?php endforeach; ?>
      </ul>
    </section>
    <?php endif; ?>
  </div>
</div></section>

<?php if ($related): ?>
<section class="section section--tint"><div class="container">
  <div class="section__head"><div><h2 class="section__title"><?= e(t('member_related_title')) ?></h2></div><a class="btn btn-outline" href="<?= e(url('team/' . $roles[0]['gslug'])) ?>"><?= e($roles[0]['grp']) ?> <?= icon('arrow-right', 16) ?></a></div>
  <div class="team-grid"><?php foreach ($related as $i => $t): ?><div data-reveal style="--i:<?= $i ?>"><?php include __DIR__ . '/includes/person_card.php'; ?></div><?php endforeach; ?></div>
</div></section>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
