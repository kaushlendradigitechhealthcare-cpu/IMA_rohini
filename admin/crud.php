<?php
/**
 * Generic list / add / edit / delete / pin-toggle screen driven by admin/includes/modules.php
 */
require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/layout.php';
require_admin();

$mods = admin_modules();
$key  = (string) ($_GET['m'] ?? '');
if (!isset($mods[$key])) { http_response_code(404); exit('Unknown module.'); }
$mod    = $mods[$key];
$table  = $mod['table'];
$action = (string) ($_GET['action'] ?? 'list');
$id     = (int) ($_GET['id'] ?? 0);
$self   = url('admin/crud.php?m=' . $key);
require_perm($key, 'view');
$canAdd = admin_can($key, 'add'); $canEdit = admin_can($key, 'edit'); $canDel = admin_can($key, 'delete');

/** columns that can be toggled from the list (is_active, is_pinned...) */
$toggles = [];
foreach ($mod['list'] as $c) if ($c[2] === 'toggle') $toggles[] = $c[0];

/* ------------------------------------------------------------------ POST: toggle / delete */
if ($action === 'toggle') {
    require_perm($key, 'edit');
    require_post_csrf();
    $col = (string) ($_POST['col'] ?? '');
    if ($id && in_array($col, $toggles, true)) {
        q("UPDATE `$table` SET `$col` = 1 - `$col` WHERE id = ?", [$id]);
        cache_clear();
    }
    redirect($_POST['back'] ?? $self);
}
if ($action === 'delete' && empty($mod['no_delete'])) {
    require_perm($key, 'delete');
    require_post_csrf();
    $row = $id ? fetch_one("SELECT * FROM `$table` WHERE id = ?", [$id]) : null;
    if ($row) {
        foreach ($mod['fields'] as $fl) if (in_array($fl['type'], ['image', 'video'], true) && !empty($row[$fl['name']])) delete_upload($row[$fl['name']]);
        q("DELETE FROM `$table` WHERE id = ?", [$id]);
        cache_clear();
        flash($mod['singular'] . ' deleted.');
    }
    redirect($_POST['back'] ?? $self);
}

/* ------------------------------------------------------------------ POST: save */
$errors = [];
$row = [];
$manyVals = [];
$rolesRows = [];
if ($action === 'add' && !empty($mod['no_add'])) redirect($self);
if ($action === 'add') require_perm($key, 'add');
if ($action === 'edit') require_perm($key, 'edit');
if ($action === 'add' || $action === 'edit') {
    if ($action === 'edit') {
        $row = $id ? fetch_one("SELECT * FROM `$table` WHERE id = ?", [$id]) : null;
        if (!$row) { flash('Record not found.', 'error'); redirect($self); }
    } else {
        foreach ($mod['fields'] as $fl) if (isset($fl['default'])) $row[$fl['name']] = $fl['default'];
        if ($key === 'doctors' && isset($_GET['pin'])) $row['is_pinned'] = 1;
    }

    if ($key === 'members') {
        $rolesRows = $action === 'edit' ? fetch_all('SELECT group_id, designation_id, term FROM member_roles WHERE member_id = ? ORDER BY sort_order, id', [$id]) : [];
    }

    // current "many" selections
    foreach ($mod['fields'] as $fl) {
        if ($fl['type'] !== 'many') continue;
        $p = $fl['pivot'];
        $manyVals[$fl['name']] = $action === 'edit'
            ? array_map('intval', array_column(fetch_all("SELECT `{$p['rel']}` AS v FROM `{$p['table']}` WHERE `{$p['fk']}` = ?", [$id]), 'v')) : [];
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        require_post_csrf();
        $data = []; $newUploads = []; $oldToDelete = []; $manyPost = []; $rolesPost = null;

        foreach ($mod['fields'] as $fl) {
            $n = $fl['name']; $t = $fl['type'];
            if ($t === 'heading' || $t === 'static') continue;
            $max = $fl['max'] ?? 255;

            switch ($t) {
                case 'roles':
                    $rp = (array) ($_POST['roles'] ?? []); $rolesPost = []; $rolesRows = [];
                    $gs = (array) ($rp['group'] ?? []); $ds = (array) ($rp['desig'] ?? []); $ts = (array) ($rp['term'] ?? []);
                    foreach ($gs as $i => $gid) {
                        $gid = (int) $gid; if (!$gid || !fetch_val('SELECT id FROM member_groups WHERE id = ?', [$gid])) continue;
                        $did = (int) ($ds[$i] ?? 0); if ($did && !fetch_val('SELECT id FROM designations WHERE id = ?', [$did])) $did = 0;
                        $term = mb_substr(trim((string) ($ts[$i] ?? '')), 0, 80);
                        $rolesPost[] = [$gid, $did ?: null, $term !== '' ? $term : null];
                        $rolesRows[] = ['group_id' => $gid, 'designation_id' => $did, 'term' => $term];
                    }
                    break;

                case 'ref':
                    $v = (int) ($_POST[$n] ?? 0); $src = $fl['source'];
                    $okRef = $v && $v !== $id && fetch_val("SELECT id FROM `{$src['table']}` WHERE id = ?" . (!empty($src['where']) ? " AND ({$src['where']})" : ''), [$v]);
                    $data[$n] = $okRef ? $v : null;
                    break;

                case 'many':
                    $manyPost[$n] = array_values(array_unique(array_filter(array_map('intval', (array) ($_POST[$n] ?? [])))));
                    $manyVals[$n] = $manyPost[$n];
                    if (!empty($fl['required']) && !$manyPost[$n]) $errors[$n] = 'Please select at least one ' . strtolower($fl['label']) . '.';
                    break;

                case 'checkbox':
                    $data[$n] = isset($_POST[$n]) ? 1 : 0;
                    break;

                case 'number':
                    $v = (int) ($_POST[$n] ?? 0);
                    if (isset($fl['min'])) $v = max($fl['min'], $v);
                    if (isset($fl['max'])) $v = min($fl['max'], $v);
                    $data[$n] = max(0, $v);
                    break;

                case 'date':
                    $v = trim((string) ($_POST[$n] ?? ''));
                    $d = $v !== '' ? DateTime::createFromFormat('Y-m-d', $v) : null;
                    $data[$n] = ($d && $d->format('Y-m-d') === $v) ? $v : null;
                    break;

                case 'select':
                    $v = (string) ($_POST[$n] ?? '');
                    $data[$n] = array_key_exists($v, $fl['options']) ? $v : array_key_first($fl['options']);
                    break;

                case 'whatsapp':
                    $v = digits($_POST[$n] ?? '');
                    if (strlen($v) === 10) $v = '91' . $v;
                    $data[$n] = $v !== '' ? substr($v, 0, 20) : null;
                    break;

                case 'image':
                    $current = $row[$n] ?? null;
                    if (!empty($_FILES[$n]['name'])) {
                        [$path, $err] = upload_image($_FILES[$n], $fl['folder'] ?? $key, $fl['width'] ?? 1600);
                        if ($err) $errors[$n] = $err;
                        elseif ($path) { $data[$n] = $path; $newUploads[] = $path; if ($current) $oldToDelete[] = $current; }
                    } elseif (!empty($_POST['remove_' . $n]) && empty($fl['required'])) {
                        $data[$n] = null; if ($current) $oldToDelete[] = $current;
                    } elseif (!$current && !empty($fl['required'])) {
                        $errors[$n] = $fl['label'] . ' is required.';
                    }
                    break;

                case 'video':
                    $current = $row[$n] ?? null;
                    if (!empty($_FILES[$n]['name'])) {
                        [$path, $err] = upload_video($_FILES[$n], $fl['folder'] ?? $key);
                        if ($err) $errors[$n] = $err;
                        elseif ($path) { $data[$n] = $path; $newUploads[] = $path; if ($current) $oldToDelete[] = $current; }
                    } elseif (!empty($_POST['remove_' . $n])) {
                        $data[$n] = null; if ($current) $oldToDelete[] = $current;
                    }
                    break;

                default: // text, textarea
                    $v = trim((string) ($_POST[$n] ?? ''));
                    $limit = in_array($t, ['textarea', 'rich'], true) ? ($fl['max'] ?? 20000) : $max;
                    $v = mb_substr($v, 0, $limit);
                    if (!empty($fl['required']) && $v === '') $errors[$n] = $fl['label'] . ' is required.';
                    if ($v !== '' && in_array($n, ['facebook', 'instagram', 'twitter', 'linkedin', 'youtube'], true) && !preg_match('~^https?://~i', $v)) {
                        $v = 'https://' . $v;                 // forgiving: "facebook.com/x" -> https://facebook.com/x
                    }
                    if ($v !== '' && in_array($n, ['link', 'btn_link', 'url'], true) && !preg_match('~^(https?:|mailto:|tel:|/|#)~i', $v)) {
                        $first = preg_split('~[/?#]~', $v)[0];       // "example.com" -> https://example.com, but "about.php" / "team/patrons" stay internal
                        if (strpos($first, '.') !== false && !preg_match('~\.(php|html?)$~i', $first)) $v = 'https://' . $v;
                    }
                    if ($v !== '' && preg_match('~^\s*(javascript|data):~i', $v)) $errors[$n] = 'Invalid link.';
                    if ($n === 'youtube_url' && $v !== '' && youtube_id($v) === '') $errors[$n] = 'Please paste a valid YouTube link.';
                    if ($n === 'video_url' && $v !== '' && youtube_id($v) === '' && !is_video_file_url($v)) $errors[$n] = 'Paste a YouTube link or a direct link to an .mp4 / .webm file.';
                    if ($v !== '' && in_array($n, ['photo_url', 'spouse_photo_url'], true) && !preg_match('~^https?://~i', $v)) $errors[$n] = 'Please paste the full link (starting with https://).';
                    if ($n === 'email' && $v !== '' && !filter_var($v, FILTER_VALIDATE_EMAIL)) $errors[$n] = 'Invalid email address.';
                    $data[$n] = $v === '' ? null : $v;
                    // required textual columns that are NOT NULL in DB must not be null
                    if ($v === '' && !empty($fl['required'])) $data[$n] = '';
            }
        }

        if ($table === 'banners' && !$errors) {            // a banner needs a picture, or a video (file / link)
            $mt = $data['media_type'] ?? 'image';
            $hasImg = array_key_exists('image', $data) ? !empty($data['image']) : !empty($row['image']);
            $hasVid = (array_key_exists('video_file', $data) ? !empty($data['video_file']) : !empty($row['video_file'])) || !empty($data['video_url']);
            if ($mt === 'video' && !$hasVid) $errors['video_file'] = 'Upload a video file or paste a YouTube / .mp4 link.';
            if ($mt === 'image' && !$hasImg) $errors['image'] = 'Banner image is required for a picture banner.';
        }

        if (array_key_exists('show_from', $data) && array_key_exists('show_until', $data) && $data['show_from'] && $data['show_until'] && $data['show_until'] < $data['show_from']) {
            $errors['show_until'] = 'The end date cannot be before the start date.';
        }

        if (!$errors) {
            if (!empty($mod['slug_from'])) {
                $src = $mod['slug_from'];
                if (empty($row['slug'])) $data['slug'] = unique_slug($table, (string) $data[$src], $id ?: null);
            }
            $pdo = db();
            try {
                $pdo->beginTransaction();
                if ($action === 'add') {
                    $cols = array_keys($data);
                    q('INSERT INTO `' . $table . '` (`' . implode('`,`', $cols) . '`) VALUES (' . implode(',', array_fill(0, count($cols), '?')) . ')', array_values($data));
                    $id = last_id();
                } else {
                    $set = implode(', ', array_map(fn($c) => "`$c` = ?", array_keys($data)));
                    q("UPDATE `$table` SET $set WHERE id = ?", array_merge(array_values($data), [$id]));
                }
                foreach ($mod['fields'] as $fl) {
                    if ($fl['type'] !== 'many') continue;
                    $p = $fl['pivot'];
                    q("DELETE FROM `{$p['table']}` WHERE `{$p['fk']}` = ?", [$id]);
                    foreach ($manyPost[$fl['name']] ?? [] as $rid) q("INSERT IGNORE INTO `{$p['table']}` (`{$p['fk']}`, `{$p['rel']}`) VALUES (?, ?)", [$id, $rid]);
                }
                if ($rolesPost !== null) {
                    q('DELETE FROM member_roles WHERE member_id = ?', [$id]);
                    foreach ($rolesPost as $i => [$gid, $did, $term]) q('INSERT INTO member_roles (member_id, group_id, designation_id, term, sort_order) VALUES (?, ?, ?, ?, ?)', [$id, $gid, $did, $term, $i]);
                }
                $pdo->commit();
                foreach ($oldToDelete as $old) delete_upload($old);
                cache_clear();
                flash($mod['singular'] . ($action === 'add' ? ' added.' : ' updated.'));
                redirect(isset($_POST['save_new']) ? $self . '&action=add' : $self);
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                foreach ($newUploads as $nu) delete_upload($nu);
                $errors['_'] = 'Could not save: ' . (DEBUG ? $e->getMessage() : 'database error.');
            }
        } else {
            foreach ($newUploads as $nu) delete_upload($nu);
        }
        $row = array_merge($row, array_map(fn($v) => $v, $data));   // keep what the user typed
        if ($action === 'edit') $row = array_merge(fetch_one("SELECT * FROM `$table` WHERE id = ?", [$id]) ?: [], $row);
    }
}

/* ------------------------------------------------------------------ RENDER: form */
if ($action === 'add' || $action === 'edit') {
    admin_header(($action === 'add' ? 'Add ' : 'Edit ') . $mod['singular'], $key);
    ?>
    <div class="toolbar"><a class="btn btn--ghost" href="<?= e($self) ?>"><?= icon('arrow-left', 16) ?> Back to <?= e($mod['label']) ?></a></div>
    <?php if (!empty($errors['_'])): ?><div class="alert alert--error"><?= e($errors['_']) ?></div><?php endif; ?>
    <?php if ($errors && count($errors) > (isset($errors['_']) ? 1 : 0)): ?><div class="alert alert--error">Please fix the highlighted fields.</div><?php endif; ?>

    <form class="form" method="post" enctype="multipart/form-data" action="<?= e($self . '&action=' . $action . ($id ? '&id=' . $id : '')) ?>">
      <?= csrf_field() ?>
      <div class="form__grid">
      <?php foreach ($mod['fields'] as $fl):
          $n = $fl['name']; $t = $fl['type']; $val = $row[$n] ?? ($fl['default'] ?? '');
          $err = $errors[$n] ?? '';
          if ($t === 'heading'): ?>
            <h2 class="form__heading"><?= e($fl['label']) ?></h2>
          <?php continue; endif;
          $wide = in_array($t, ['textarea', 'rich', 'many', 'image', 'video', 'roles'], true) || ($fl['wide'] ?? false);
          $fid = 'f_' . $n; ?>
          <div class="fld<?= $wide ? ' fld--wide' : '' ?><?= $err ? ' has-error' : '' ?><?= $t === 'checkbox' ? ' fld--check' : '' ?>">
            <?php if ($t === 'checkbox'): ?>
              <label class="check"><input type="checkbox" name="<?= e($n) ?>" value="1"<?= !empty($val) ? ' checked' : '' ?>> <span><?= e($fl['label']) ?></span></label>

            <?php else: ?>
              <label for="<?= e($fid) ?>"><?= e($fl['label']) ?><?= !empty($fl['required']) ? ' <b class="req">*</b>' : '' ?></label>

              <?php if ($t === 'static'): ?>
                <div class="static"><?= e($val) ?></div>

              <?php elseif ($t === 'roles'):
                  $gOpts = fetch_all('SELECT id, name FROM member_groups ORDER BY sort_order, id');
                  $dOpts = fetch_all('SELECT id, name FROM designations ORDER BY tier, sort_order, name');
                  $rr = $rolesRows ?: [['group_id' => 0, 'designation_id' => 0, 'term' => '']];
                  $rowHtml = function ($r) use ($gOpts, $dOpts) { ob_start(); ?>
                  <div class="role-row" data-row>
                    <select name="roles[group][]" aria-label="Group"><option value="">Group…</option><?php foreach ($gOpts as $o): ?><option value="<?= (int) $o['id'] ?>"<?= (int) $r['group_id'] === (int) $o['id'] ? ' selected' : '' ?>><?= e($o['name']) ?></option><?php endforeach; ?></select>
                    <select name="roles[desig][]" aria-label="Designation"><option value="">Designation (none)</option><?php foreach ($dOpts as $o): ?><option value="<?= (int) $o['id'] ?>"<?= (int) $r['designation_id'] === (int) $o['id'] ? ' selected' : '' ?>><?= e($o['name']) ?></option><?php endforeach; ?></select>
                    <input type="text" name="roles[term][]" value="<?= e($r['term'] ?? '') ?>" placeholder="Term, e.g. 2007-2008 (optional)" maxlength="80" aria-label="Term">
                    <button type="button" class="icon-x" data-remove-role aria-label="Remove position"><?= icon('trash', 16) ?></button>
                  </div>
                  <?php return ob_get_clean(); }; ?>
                <div class="roles-ed" data-roles>
                  <div data-rows><?php foreach ($rr as $r) echo $rowHtml($r); ?></div>
                  <template data-row-tpl><?= $rowHtml(['group_id' => 0, 'designation_id' => 0, 'term' => '']) ?></template>
                  <div class="roles-ed__bar"><button type="button" class="btn btn--ghost btn--sm" data-add-role><?= icon('plus', 14) ?> Add another position</button>
                    <span class="muted small">Need a new title or group? <a href="<?= e(url('admin/crud.php?m=designations&action=add')) ?>" target="_blank" rel="noopener">Add designation</a> · <a href="<?= e(url('admin/crud.php?m=member_groups&action=add')) ?>" target="_blank" rel="noopener">Add group</a> (then reload this page)</span></div>
                </div>

              <?php elseif ($t === 'ref'):
                  $src = $fl['source'];
                  $ro = fetch_all("SELECT id, `{$src['label']}` AS label FROM `{$src['table']}`" . (!empty($src['where']) ? " WHERE {$src['where']}" : '') . ' ORDER BY label'); ?>
                <select id="<?= e($fid) ?>" name="<?= e($n) ?>"><option value=""><?= e($fl['empty'] ?? '— None —') ?></option><?php foreach ($ro as $o): if ((int) $o['id'] === $id) continue; ?><option value="<?= (int) $o['id'] ?>"<?= (int) $val === (int) $o['id'] ? ' selected' : '' ?>><?= e($o['label']) ?></option><?php endforeach; ?></select>

              <?php elseif ($t === 'rich'): ?>
                <div class="rich" data-rich>
                  <div class="rich__bar" role="toolbar" aria-label="Formatting">
                    <button type="button" data-tag="strong" title="Bold"><b>B</b></button><button type="button" data-tag="em" title="Italic"><i>I</i></button>
                    <button type="button" data-tag="h2" title="Heading">H2</button><button type="button" data-tag="h3" title="Sub-heading">H3</button>
                    <button type="button" data-tag="ul" title="Bullet list">• List</button><button type="button" data-tag="blockquote" title="Quote">❝</button>
                    <button type="button" data-tag="a" title="Link"><?= icon('link', 14) ?></button>
                  </div>
                  <textarea id="<?= e($fid) ?>" name="<?= e($n) ?>" rows="<?= (int) ($fl['rows'] ?? 8) ?>"><?= e($val) ?></textarea>
                </div>

              <?php elseif ($t === 'textarea'): ?>
                <textarea id="<?= e($fid) ?>" name="<?= e($n) ?>" rows="<?= (int) ($fl['rows'] ?? 4) ?>"><?= e($val) ?></textarea>

              <?php elseif ($t === 'select'): ?>
                <select id="<?= e($fid) ?>" name="<?= e($n) ?>"><?php foreach ($fl['options'] as $ov => $ol): ?><option value="<?= e($ov) ?>"<?= (string) $val === (string) $ov ? ' selected' : '' ?>><?= e($ol) ?></option><?php endforeach; ?></select>

              <?php elseif ($t === 'image'): ?>
                <div class="img-field">
                  <?php if (!empty($val)): ?><img class="img-field__cur" src="<?= e(upload_url($val)) ?>" alt="" data-current><?php else: ?><img class="img-field__cur" src="" alt="" hidden data-current><?php endif; ?>
                  <div>
                    <input type="file" id="<?= e($fid) ?>" name="<?= e($n) ?>" accept="image/jpeg,image/png,image/webp,image/gif" data-preview>
                    <?php if (!empty($val) && empty($fl['required'])): ?><label class="check check--sm"><input type="checkbox" name="remove_<?= e($n) ?>" value="1"> <span>Remove current image</span></label><?php endif; ?>
                  </div>
                </div>

              <?php elseif ($t === 'video'): ?>
                <div class="img-field">
                  <div>
                    <?php if (!empty($val)): ?><video class="img-field__cur" src="<?= e(upload_url($val)) ?>" controls muted preload="metadata" style="max-width:260px;border-radius:10px"></video><?php endif; ?>
                    <input type="file" id="<?= e($fid) ?>" name="<?= e($n) ?>" accept="video/mp4,video/webm,video/ogg">
                    <?php if (!empty($val)): ?><label class="check check--sm"><input type="checkbox" name="remove_<?= e($n) ?>" value="1"> <span>Remove current video</span></label><?php endif; ?>
                  </div>
                </div>

              <?php elseif ($t === 'many'):
                  $opts = fetch_all("SELECT id, `{$fl['source']['label']}` AS label FROM `{$fl['source']['table']}` ORDER BY label");
                  $sel = $manyVals[$n] ?? []; ?>
                <?php if (!empty($fl['quick_add'])): ?>
                <div class="picker" data-picker data-add-url="<?= e(url('admin/api-speciality.php')) ?>" data-field="<?= e($n) ?>[]">
                  <div class="picker__selected"><span class="picker__title">Selected <b data-count>0</b></span><div class="picker__chips" data-chips></div></div>
                  <div class="picker__bar">
                    <label class="picker__search"><?= icon('search', 16) ?><input type="text" data-picker-search placeholder="Search or type a new speciality…" autocomplete="off"></label>
                    <button type="button" class="btn btn--primary" data-picker-add>+ Add Speciality</button>
                  </div>
                  <div class="picker__new" data-picker-new hidden>
                    <strong>New speciality</strong>
                    <div class="picker__new-grid">
                      <input type="text" data-new-name placeholder="Speciality name (e.g. Liver Cancer)" maxlength="150">
                      <input type="text" data-new-keywords placeholder="Related search words (optional): cancer, oncology, tumor" maxlength="600">
                    </div>
                    <label class="picker__img">Icon image <small>(optional – shown in the round icon row on the Doctors page)</small><input type="file" data-new-image accept="image/jpeg,image/png,image/webp"></label>
                    <div class="picker__new-actions"><button type="button" class="btn btn--primary btn--sm" data-new-save>Save &amp; select</button><button type="button" class="btn btn--ghost btn--sm" data-new-cancel>Cancel</button><small data-new-msg></small></div>
                  </div>
                  <div class="many" id="<?= e($fid) ?>" data-list>
                    <?php foreach ($opts as $o): ?>
                      <label class="check check--sm" data-label="<?= e(mb_strtolower($o['label'])) ?>"><input type="checkbox" name="<?= e($n) ?>[]" value="<?= (int) $o['id'] ?>"<?= in_array((int) $o['id'], $sel, true) ? ' checked' : '' ?>> <span><?= e($o['label']) ?></span></label>
                    <?php endforeach; ?>
                    <p class="muted picker__empty" data-empty hidden>No match – click “+ Add Speciality” to create it.</p>
                  </div>
                </div>
                <?php else: ?>
                <input type="search" class="many-search" placeholder="Search <?= e(strtolower($fl['label'])) ?>…" data-many-search="<?= e($fid) ?>">
                <div class="many" id="<?= e($fid) ?>">
                  <?php foreach ($opts as $o): ?>
                    <label class="check check--sm" data-label="<?= e(mb_strtolower($o['label'])) ?>"><input type="checkbox" name="<?= e($n) ?>[]" value="<?= (int) $o['id'] ?>"<?= in_array((int) $o['id'], $sel, true) ? ' checked' : '' ?>> <span><?= e($o['label']) ?></span></label>
                  <?php endforeach; ?>
                  <?php if (!$opts): ?><p class="muted">No specialities yet – add some first.</p><?php endif; ?>
                </div>
                <?php endif; ?>

              <?php else:
                  $type = ['number' => 'number', 'date' => 'date'][$t] ?? 'text'; ?>
                <input type="<?= $type ?>" id="<?= e($fid) ?>" name="<?= e($n) ?>" value="<?= e($val) ?>"
                  <?= !empty($fl['placeholder']) ? 'placeholder="' . e($fl['placeholder']) . '"' : '' ?>
                  <?= isset($fl['min']) && $t === 'number' ? 'min="' . (int) $fl['min'] . '"' : '' ?>
                  <?= isset($fl['max']) && $t === 'number' ? 'max="' . (int) $fl['max'] . '"' : '' ?>>
              <?php endif; ?>
            <?php endif; ?>
            <?php if (!empty($fl['help'])): ?><small class="help"><?= e($fl['help']) ?></small><?php endif; ?>
            <?php if ($err): ?><small class="err"><?= e($err) ?></small><?php endif; ?>
          </div>
      <?php endforeach; ?>
      </div>
      <div class="form__actions form__actions--sticky">
        <button class="btn btn--primary" type="submit"><?= icon('check', 16) ?> Save</button>
        <?php if ($action === 'add'): ?><button class="btn btn--ghost" type="submit" name="save_new" value="1">Save &amp; add another</button><?php endif; ?>
        <a class="btn btn--ghost" href="<?= e($self) ?>">Cancel</a>
      </div>
    </form>
    <?php
    admin_footer();
    exit;
}

/* ------------------------------------------------------------------ RENDER: list */
$per   = ADMIN_PER_PAGE;
$page  = current_page();
$qstr  = trim((string) ($_GET['q'] ?? ''));
$fcol  = (string) ($_GET['f'] ?? '');
if (!in_array($fcol, $toggles, true)) $fcol = '';
$where = ['1=1']; $p = [];
if ($qstr !== '' && !empty($mod['search'])) {
    $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\%', '\_'], $qstr) . '%';
    $or = [];
    foreach ($mod['search'] as $sc) { $or[] = "`$sc` LIKE ?"; $p[] = $like; }
    $where[] = '(' . implode(' OR ', $or) . ')';
}
if ($fcol) $where[] = "`$fcol` = 1";
$filterVals = [];
foreach ($mod['filters'] ?? [] as $fk => $fd) {
    $fv = (string) ($_GET[$fk] ?? '');
    if ($fv === '') continue;
    if (isset($fd['options'])) { if (!array_key_exists($fv, $fd['options'])) continue; $where[] = "`{$fd['col']}` = ?"; $p[] = $fv; }
    else { $where[] = $fd['sql']; $p[] = (int) $fv; }
    $filterVals[$fk] = $fv;
}
$W = implode(' AND ', $where);

$total = (int) fetch_val("SELECT COUNT(*) FROM `$table` WHERE $W", $p);
$page  = min($page, max(1, (int) ceil($total / $per)));
$extraSel = $mod['select_extra'] ?? '';
$alias = $extraSel !== '' && preg_match('/\sAS\s+(\w+)\s*$/', $extraSel, $am) ? $am[1] : '';
$cols  = array_values(array_diff(array_unique(array_merge(['id'], array_column($mod['list'], 0), !empty($mod['view']) ? ['slug'] : [])), [$alias]));
$rows  = fetch_all('SELECT `' . implode('`,`', $cols) . '`' . ($extraSel !== '' ? ', ' . $extraSel : '') . " FROM `$table` WHERE $W ORDER BY {$mod['order']} LIMIT ? OFFSET ?", array_merge($p, [$per, ($page - 1) * $per]));

admin_header($mod['label'], $key);
$back = $_SERVER['REQUEST_URI'];
?>
<?php if (!empty($mod['help'])): ?><p class="help-top"><?= e($mod['help']) ?></p><?php endif; ?>
<div class="toolbar">
  <form class="search" method="get"><input type="hidden" name="m" value="<?= e($key) ?>"><?php if ($fcol): ?><input type="hidden" name="f" value="<?= e($fcol) ?>"><?php endif; ?>
    <input type="search" name="q" value="<?= e($qstr) ?>" placeholder="Search <?= e(strtolower($mod['label'])) ?>…">
    <?php foreach ($mod['filters'] ?? [] as $fk => $fd):
        $fo = isset($fd['options']) ? $fd['options'] : array_column(fetch_all("SELECT id, name FROM `{$fd['table']}` ORDER BY sort_order, id"), 'name', 'id'); ?>
      <select name="<?= e($fk) ?>" onchange="this.form.submit()" aria-label="Filter"><option value=""><?= e($fd['label']) ?></option><?php foreach ($fo as $ov => $ol): ?><option value="<?= e($ov) ?>"<?= (string) ($filterVals[$fk] ?? '') === (string) $ov ? ' selected' : '' ?>><?= e($ol) ?></option><?php endforeach; ?></select>
    <?php endforeach; ?>
    <button class="btn btn--ghost" type="submit"><?= icon('search', 16) ?></button></form>
  <?php foreach ($toggles as $tc): if ($tc === 'is_active') continue; ?>
    <a class="btn btn--ghost<?= $fcol === $tc ? ' is-on' : '' ?>" href="<?= e($self . ($fcol === $tc ? '' : '&f=' . $tc)) ?>"><?= $fcol === $tc ? '✓ ' : '' ?><?= e(ucfirst(str_replace(['is_', '_'], ['', ' '], $tc))) ?> only</a>
  <?php endforeach; ?>
  <span class="grow"></span>
  <?php foreach ($mod['extra_buttons'] ?? [] as [$href, $lbl]): ?><a class="btn btn--ghost" href="<?= e(url('admin/' . $href)) ?>"><?= e($lbl) ?></a><?php endforeach; ?>
  <?php if (empty($mod['no_add']) && $canAdd): ?><a class="btn btn--primary" href="<?= e($self . '&action=add') ?>"><?= icon('plus', 16) ?> Add <?= e($mod['singular']) ?></a><?php endif; ?>
</div>

<div class="panel panel--flush">
<div class="tbl-wrap">
<table class="tbl tbl--hover">
  <thead><tr>
    <?php foreach ($mod['list'] as $c): ?><th><?= e($c[1]) ?></th><?php endforeach; ?><th class="r">Actions</th>
  </tr></thead>
  <tbody>
  <?php foreach ($rows as $r): ?>
    <tr>
      <?php foreach ($mod['list'] as [$col, $lbl, $kind]): $v = $r[$col] ?? ''; ?>
        <td>
        <?php if ($kind === 'img'): echo ($v || empty($r['media_type']) || $r['media_type'] !== 'video') ? admin_img($v) : '<span class="noimg" title="Video">▶ video</span>';
          elseif ($kind === 'toggle'): ?>
            <form method="post" action="<?= e($self . '&action=toggle&id=' . (int) $r['id']) ?>" class="inline">
              <?= csrf_field() ?><input type="hidden" name="col" value="<?= e($col) ?>"><input type="hidden" name="back" value="<?= e($back) ?>">
              <button class="switch<?= $v ? ' is-on' : '' ?>" type="submit"<?= $canEdit ? '' : ' disabled style="opacity:.55;cursor:not-allowed"' ?> title="<?= $canEdit ? 'Click to ' . ($v ? 'turn off' : 'turn on') : 'You can only view this' ?>" aria-pressed="<?= $v ? 'true' : 'false' ?>"><i></i></button>
            </form>
        <?php elseif ($kind === 'link'): echo $v ? '<a href="' . e($v) . '" target="_blank" rel="noopener" class="trunc">' . e(excerpt($v, 38)) . '</a>' : '<span class="muted">—</span>';
          elseif ($kind === 'date'): echo e(fmt_date($v));
          else: echo '<span class="trunc">' . e(excerpt((string) $v, 70)) . '</span>'; endif; ?>
        </td>
      <?php endforeach; ?>
      <td class="r nowrap">
        <?php if (!empty($mod['view']) && !empty($r['slug'])): ?><a class="btn btn--sm btn--ghost btn--icon" href="<?= e(url(str_replace('{slug}', $r['slug'], $mod['view']))) ?>" target="_blank" rel="noopener" title="View on website" aria-label="View on website"><?= icon('external', 14) ?></a><?php endif; ?>
        <?php if ($canEdit): ?><a class="btn btn--sm btn--ghost" href="<?= e($self . '&action=edit&id=' . (int) $r['id']) ?>"><?= icon('edit', 14) ?> Edit</a><?php endif; ?>
        <?php if (empty($mod['no_delete']) && $canDel): ?>
        <form method="post" action="<?= e($self . '&action=delete&id=' . (int) $r['id']) ?>" class="inline" data-confirm="Delete this <?= e(strtolower($mod['singular'])) ?>? <?= e($mod['delete_warn'] ?? 'This cannot be undone.') ?>">
          <?= csrf_field() ?><input type="hidden" name="back" value="<?= e($back) ?>"><button class="btn btn--sm btn--danger btn--icon" type="submit" title="Delete" aria-label="Delete"><?= icon('trash', 14) ?></button>
        </form>
        <?php endif; ?>
      </td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$rows): ?><tr><td colspan="<?= count($mod['list']) + 1 ?>" class="empty">Nothing here yet.<?php if (empty($mod['no_add']) && $canAdd): ?> <a href="<?= e($self . '&action=add') ?>">Add the first <?= e(strtolower($mod['singular'])) ?></a>.<?php endif; ?></td></tr><?php endif; ?>
  </tbody>
</table>
</div>
</div>
<p class="muted small"><?= number_format($total) ?> record<?= $total === 1 ? '' : 's' ?></p>
<?= pagination_html($total, $per, $page, url('admin/crud.php')) ?>
<?php admin_footer(); ?>
