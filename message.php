<?php
require __DIR__ . '/includes/init.php';

/* Everyone who has a message written in Admin > Committee > Members */
$authors = fetch_all('SELECT m.id, m.slug, m.name, m.image, m.message, m.qualification,
                             (SELECT d.name FROM member_roles r JOIN designations d ON d.id = r.designation_id WHERE r.member_id = m.id ORDER BY d.tier, r.sort_order LIMIT 1) AS designation
                        FROM members m WHERE m.is_active = 1 AND m.message IS NOT NULL AND m.message <> \'\'
                       ORDER BY m.is_featured DESC, m.sort_order, m.id LIMIT 12');
$pick = preg_replace('/[^a-z0-9\-]/', '', strtolower((string) ($_GET['m'] ?? '')));
$a = $authors[0] ?? null;
foreach ($authors as $x) if ($x['slug'] === $pick) $a = $x;

$page_title = $a ? 'Message from ' . $a['name'] : t('message_title');
$meta_desc  = $a ? excerpt($a['message'], 155) : '';
$nav = '';
require __DIR__ . '/includes/header.php';
page_hero(t('message_title'), t('message_sub'), ['Message' => null]);
?>
<section class="section"><div class="container">
<?php if (!$a): ?>
  <div class="empty"><?= icon('quote', 44) ?><h3>No message added yet</h3><p>Write one in Admin &rsaquo; Committee &rsaquo; Members &rsaquo; Message.</p></div>
<?php else: ?>
  <?php if (count($authors) > 1): ?>
  <nav class="msg-tabs" aria-label="Messages"><?php foreach ($authors as $x): ?><a href="<?= e(url('message.php?m=' . $x['slug'])) ?>" class="<?= $x['id'] === $a['id'] ? 'is-on' : '' ?>"><?= e($x['name']) ?><?= $x['designation'] ? ' · ' . e($x['designation']) : '' ?></a><?php endforeach; ?></nav>
  <?php endif; ?>
  <div class="message">
    <article class="message__body" data-reveal="left">
      <span class="message__quote-mark" aria-hidden="true">&ldquo;</span>
      <div class="prose prose--lg"><?= render_rich($a['message']) ?></div>
      <p class="message__sign"><strong><?= e($a['name']) ?></strong><?php if ($a['designation']): ?><span><?= e($a['designation']) ?></span><?php endif; ?></p>
    </article>
    <aside class="message__card" data-reveal="right">
      <img src="<?= e(member_img($a['image'])) ?>" alt="<?= e($a['name']) ?>" width="360" height="450" loading="eager">
      <h2><?= e($a['name']) ?></h2>
      <?php if ($a['designation']): ?><p><?= e($a['designation']) ?></p><?php endif; ?>
      <?php if ($a['qualification']): ?><small><?= e($a['qualification']) ?></small><?php endif; ?>
      <a class="btn btn-outline btn-block" style="margin-top:16px" href="<?= e(url('member/' . $a['slug'])) ?>">View full profile</a>
    </aside>
  </div>
<?php endif; ?>
</div></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
