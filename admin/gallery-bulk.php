<?php
require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/layout.php';
require_perm('gallery-bulk', 'view');

$msg = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post_csrf();
    $ok = 0; $fail = [];
    $f = $_FILES['images'] ?? null;
    if ($f && is_array($f['name'])) {
        $n = min(count($f['name']), 40);
        $pin = !empty($_POST['pin']) ? 1 : 0;
        for ($i = 0; $i < $n; $i++) {
            if ($f['error'][$i] === UPLOAD_ERR_NO_FILE) continue;
            $file = ['name' => $f['name'][$i], 'type' => $f['type'][$i], 'tmp_name' => $f['tmp_name'][$i], 'error' => $f['error'][$i], 'size' => $f['size'][$i]];
            [$path, $err] = upload_image($file, 'gallery', 1600);
            if ($err || !$path) { $fail[] = $f['name'][$i] . ': ' . ($err ?: 'failed'); continue; }
            $alt = ucfirst(trim(preg_replace('/[\s_\-]+/', ' ', pathinfo($f['name'][$i], PATHINFO_FILENAME))));
            q('INSERT INTO gallery (image, alt, is_pinned) VALUES (?, ?, ?)', [$path, mb_substr($alt ?: 'Gallery photo', 0, 255), $pin]);
            $ok++;
        }
    }
    cache_clear();
    $msg = ['ok' => $ok, 'fail' => $fail];
}

admin_header('Bulk upload gallery photos', 'gallery');
?>
<?php if ($msg): ?>
  <div class="alert alert--<?= $msg['ok'] ? 'success' : 'error' ?>"><?= (int) $msg['ok'] ?> photo(s) uploaded.
  <?php if ($msg['fail']): ?><ul class="err-list"><?php foreach ($msg['fail'] as $x): ?><li><?= e($x) ?></li><?php endforeach; ?></ul><?php endif; ?></div>
<?php endif; ?>
<div class="panel">
  <p>Select up to 40 images at once. The alt text is created from each file name – you can edit it afterwards in <a href="<?= e(url('admin/crud.php?m=gallery')) ?>">Gallery</a> (rename files to descriptive names first for best SEO).</p>
  <form method="post" enctype="multipart/form-data" class="form form--inline">
    <?= csrf_field() ?>
    <div class="fld fld--wide"><label for="imgs">Images</label><input type="file" id="imgs" name="images[]" accept="image/jpeg,image/png,image/webp,image/gif" multiple required></div>
    <div class="fld fld--wide fld--check"><label class="check"><input type="checkbox" name="pin" value="1"> <span>Pin all to the home page slider</span></label></div>
    <div class="form__actions"><button class="btn btn--primary" type="submit">Upload</button> <a class="btn btn--ghost" href="<?= e(url('admin/crud.php?m=gallery')) ?>">Back to Gallery</a></div>
  </form>
</div>
<?php admin_footer(); ?>
