<?php
require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/layout.php';
require_perm('texts', 'view');
$canEdit = admin_can('texts', 'edit');

$registry = site_texts();
$defaults = [];
foreach ($registry as $items) foreach ($items as $k => $d) $defaults[$k] = $d;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_perm('texts', 'edit');
    require_post_csrf();
    foreach ($defaults as $k => $d) {
        if (!array_key_exists('t_' . $k, $_POST)) continue;
        $v = trim((string) $_POST['t_' . $k]);
        if (isset($_POST['reset_' . $k]) || $v === $d[1]) q('DELETE FROM settings WHERE skey = ?', ['t_' . $k]);   // back to default wording
        else q('INSERT INTO settings (skey, svalue) VALUES (?, ?) ON DUPLICATE KEY UPDATE svalue = VALUES(svalue)', ['t_' . $k, mb_substr($v, 0, 1000)]);
    }
    cache_clear();
    flash('Page texts saved.');
    redirect(url('admin/texts.php' . (isset($_GET['tab']) ? '?tab=' . urlencode((string) $_GET['tab']) : '')));
}

$vals = [];
foreach (fetch_all("SELECT skey, svalue FROM settings WHERE skey LIKE 't\\_%'") as $r) $vals[$r['skey']] = $r['svalue'];

admin_header('Page Texts', 'texts');
?>
<p class="help-top">Every heading, sub-text, button and message used on the public pages. Change the wording here and it updates instantly. Clear a box (or tick “reset”) to go back to the original wording. Placeholders such as <code>{site}</code>, <code>{year}</code> and <code>{name}</code> are filled in automatically.</p>
<form class="form" method="post">
  <?= csrf_field() ?>
  <div class="tabs" data-tabs></div>
  <div class="form__grid" data-tab-grid>
  <?php foreach ($registry as $group => $items): ?>
    <h2 class="form__heading" data-tab-title><?= e($group) ?></h2>
    <?php foreach ($items as $k => $d): $v = $vals['t_' . $k] ?? $d[1]; $area = ($d[2] ?? '') === 'area'; ?>
      <div class="fld<?= $area ? ' fld--wide' : '' ?>">
        <label for="t_<?= e($k) ?>"><?= e($d[0]) ?><?php if (isset($vals['t_' . $k])): ?> <span class="tag">edited</span><?php endif; ?></label>
        <?php if ($area): ?><textarea id="t_<?= e($k) ?>" name="t_<?= e($k) ?>" rows="2"><?= e($v) ?></textarea>
        <?php else: ?><input type="text" id="t_<?= e($k) ?>" name="t_<?= e($k) ?>" value="<?= e($v) ?>" maxlength="1000"><?php endif; ?>
        <?php if (isset($vals['t_' . $k])): ?><label class="check check--sm"><input type="checkbox" name="reset_<?= e($k) ?>" value="1"> <span>Reset to original: “<?= e(excerpt($d[1], 60)) ?>”</span></label><?php endif; ?>
      </div>
    <?php endforeach; ?>
  <?php endforeach; ?>
  </div>
  <?php if ($canEdit): ?><div class="form__actions form__actions--sticky"><button class="btn btn--primary" type="submit"><?= icon('check', 16) ?> Save texts</button></div><?php else: ?><div class="alert alert--error">View only – you don’t have permission to save changes here.</div><?php endif; ?>
</form>
<?php admin_footer(); ?>
