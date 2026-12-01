<?php
require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/layout.php';
require_perm('import', 'view');
@set_time_limit(300);

$report = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post_csrf();
    $file = $_FILES['csv'] ?? null;
    if (!$file || $file['error'] !== UPLOAD_ERR_OK) { flash('Please choose a CSV file.', 'error'); redirect(url('admin/import.php')); }
    if ($file['size'] > 10 * 1024 * 1024) { flash('CSV is larger than 10 MB.', 'error'); redirect(url('admin/import.php')); }

    // ---- read the file and make it UTF-8 whatever program saved it (Excel, Google Sheets, Notepad...) ----
    $raw = (string) file_get_contents($file['tmp_name']);
    if ($raw === '') { flash('The CSV is empty.', 'error'); redirect(url('admin/import.php')); }
    if (strncmp($raw, "\xFF\xFE", 2) === 0)       $raw = mb_convert_encoding(substr($raw, 2), 'UTF-8', 'UTF-16LE');
    elseif (strncmp($raw, "\xFE\xFF", 2) === 0)   $raw = mb_convert_encoding(substr($raw, 2), 'UTF-8', 'UTF-16BE');
    elseif (strncmp($raw, "\xEF\xBB\xBF", 3) === 0) $raw = substr($raw, 3);
    elseif (!mb_check_encoding($raw, 'UTF-8'))    $raw = mb_convert_encoding($raw, 'UTF-8', 'Windows-1252'); // Excel "CSV" on Windows
    $raw = str_replace("\xEF\xBB\xBF", '', $raw);

    // ---- detect the separator (comma, semicolon, tab or pipe) from the first lines ----
    $sample = implode("\n", array_slice(preg_split('/\r\n|\r|\n/', $raw, 6), 0, 5));
    $delim = ','; $best = -1;
    foreach ([',', ';', "\t", '|'] as $d) { $n = substr_count($sample, $d); if ($n > $best) { $best = $n; $delim = $d; } }

    $fh = fopen('php://temp', 'r+');
    fwrite($fh, $raw); rewind($fh);
    unset($raw);

    // normalise a heading: "Dr. Name *" -> "dr._name"
    $norm = function ($h) {
        $h = str_replace(["\xC2\xA0", "\xE2\x80\x8B", "\xEF\xBB\xBF", '*'], [' ', '', '', ''], (string) $h);
        $h = strtolower(trim($h));
        $h = preg_replace('/[\s\-]+/', '_', $h);
        return preg_replace('/_+/', '_', trim($h, '_'));
    };
    $alias = ['experience' => 'experience_years', 'years_of_experience' => 'experience_years', 'experience_(years)' => 'experience_years', 'doctor_name' => 'name', 'name_of_doctor' => 'name', 'name_of_the_doctor' => 'name', 'full_name' => 'name', 'doctor' => 'name', 'dr_name' => 'name', 'dr._name' => 'name', 'dr.name' => 'name', 'dr_name.' => 'name',
        'hospital' => 'location', 'speciality' => 'specialties', 'specialities' => 'specialties', 'specialty' => 'specialties', 'whatsapp_number' => 'whatsapp', 'whatsapp_no.' => 'whatsapp', 'whatsapp_no' => 'whatsapp', 'mobile' => 'phone', 'mobile_no.' => 'phone', 'mobile_no' => 'phone', 'areas_of_expertise' => 'expertise', 'timings' => 'opd_timings',
        // headings of the registration form
        'dmc_registration_no.' => 'dmc_reg_no', 'dmc_registration_no' => 'dmc_reg_no', 'dmc_reg_no.' => 'dmc_reg_no', 'dmc_no' => 'dmc_reg_no',
        'department_/_speciality' => 'specialties', 'department_/_specialty' => 'specialties', 'department' => 'specialties',
        'degree' => 'qualifications', 'phone_no.' => 'phone', 'phone_no' => 'phone', 'hospital_/_clinic' => 'location', 'clinic' => 'location',
        'doctor_photo_(google_drive_link)' => 'photo_url', 'doctor_photo' => 'photo_url',
        'spouse_department_/_speciality' => 'spouse_speciality', 'spouse_department' => 'spouse_speciality', 'spouse_dmc_registration_no.' => 'spouse_dmc_reg_no', 'spouse_dmc_registration_no' => 'spouse_dmc_reg_no',
        'spouse_phone_no.' => 'spouse_phone', 'spouse_phone_no' => 'spouse_phone', 'spouse_photo' => 'spouse_photo_url'];

    // build heading -> column map; returns [] if no usable "name" column
    $buildMap = function (array $head) use ($norm, $alias) {
        $map = [];
        foreach ($head as $i => $h) { $k = $norm($h); if ($k !== '' && !isset($map[$k])) $map[$k] = $i; }
        foreach ($alias as $a => $real) if (isset($map[$a]) && !isset($map[$real])) $map[$real] = $map[$a];
        if (!isset($map['name'])) { // last resort: first heading that contains "name" but is not a spouse heading
            foreach ($map as $k => $i) if (strpos($k, 'name') !== false && strpos($k, 'spouse') === false) { $map['name'] = $i; break; }
        }
        return $map;
    };

    // the heading row may not be the very first row (title / blank rows above it) – look in the first 15 rows
    $map = []; $line = 0; $seen = [];
    while ($line < 15 && ($head = fgetcsv($fh, 0, $delim)) !== false) {
        $line++;
        if (!$head || (count($head) === 1 && trim((string) $head[0]) === '')) continue;
        if (!$seen) $seen = $head;
        $map = $buildMap($head);
        if (isset($map['name'])) break;
        $map = [];
    }
    if (!isset($map['name'])) {
        $found = implode(', ', array_slice(array_filter(array_map(function ($h) { return trim(preg_replace('/\s+/', ' ', (string) $h)); }, $seen), 'strlen'), 0, 8));
        flash('The CSV must have a "name" column (or "Dr. Name" / "Doctor Name"). ' . ($found !== '' ? 'Headings found in your file: ' . $found . '. ' : '') . 'Please save the file as "CSV UTF-8 (comma delimited)" and keep the headings in the first row. See the sample file.', 'error');
        redirect(url('admin/import.php'));
    }

    $skipDup = !empty($_POST['skip_dup']);
    $get = function (array $r, string $c) use ($map) { return isset($map[$c], $r[$map[$c]]) ? trim((string) $r[$map[$c]]) : ''; };

    $urlOnly = function (string $v) { return preg_match('~^https?://~i', $v) ? mb_substr($v, 0, 500) : null; };

    // preload lookups once => no per-row queries
    $specMap = []; foreach (fetch_all('SELECT id, name FROM specialties') as $s) $specMap[mb_strtolower($s['name'])] = (int) $s['id'];
    $slugs = array_flip(array_column(fetch_all('SELECT slug FROM doctors'), 'slug'));
    $existing = [];                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                             
    if ($skipDup) foreach (fetch_all('SELECT name, location FROM doctors') as $d) $existing[mb_strtolower($d['name'] . '|' . $d['location'])] = 1;
    $specSlugs = array_flip(array_column(fetch_all('SELECT slug FROM specialties'), 'slug'));

    $ins = db()->prepare('INSERT INTO doctors (slug,name,designation,experience_years,qualifications,expertise,location,about,languages,opd_timings,phone,whatsapp,email,is_active,dmc_reg_no,address,photo_url,spouse_name,spouse_speciality,spouse_dmc_reg_no,spouse_phone,spouse_address,spouse_photo_url,show_spouse) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
    $linkSpec = db()->prepare('INSERT IGNORE INTO doctor_specialties (doctor_id, specialty_id) VALUES (?, ?)');
    $insSpec = db()->prepare('INSERT INTO specialties (name, slug) VALUES (?, ?)');

    $report = ['added' => 0, 'skipped' => 0, 'errors' => [], 'newSpec' => 0];
    db()->beginTransaction();
    try {
        while (($r = fgetcsv($fh, 0, $delim)) !== false) {
            $line++;
            if (count($r) === 1 && trim((string) $r[0]) === '') continue;
            $name = mb_substr($get($r, 'name'), 0, 190);
            if ($name === '') { $report['errors'][] = "Line $line: name is empty."; continue; }
            $loc = mb_substr($get($r, 'location'), 0, 190);
            if ($skipDup && isset($existing[mb_strtolower($name . '|' . $loc)])) { $report['skipped']++; continue; }

            $base = slugify($name); $slug = $base; $i = 2;
            while (isset($slugs[$slug])) $slug = $base . '-' . $i++;
            $slugs[$slug] = 1;

            $wa = digits($get($r, 'whatsapp')); if (strlen($wa) === 10) $wa = '91' . $wa;
            $email = $get($r, 'email'); if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) $email = '';
            $active = $get($r, 'is_active'); $active = ($active === '' || !in_array(strtolower($active), ['0', 'no', 'false', 'inactive'], true)) ? 1 : 0;
            $timings = str_replace(['\n', ';;'], "\n", $get($r, 'opd_timings'));

            $ins->execute([$slug, $name, mb_substr($get($r, 'designation'), 0, 190) ?: null, min(80, (int) $get($r, 'experience_years')),
                mb_substr($get($r, 'qualifications'), 0, 500) ?: null, mb_substr($get($r, 'expertise'), 0, 1000) ?: null, $loc ?: null,
                $get($r, 'about') ?: null, mb_substr($get($r, 'languages'), 0, 255) ?: null, $timings ?: null,
                mb_substr($get($r, 'phone'), 0, 30) ?: null, $wa ?: null, $email ?: null, $active,
                mb_substr($get($r, 'dmc_reg_no'), 0, 60) ?: null, mb_substr($get($r, 'address'), 0, 500) ?: null, $urlOnly($get($r, 'photo_url')),
                mb_substr($get($r, 'spouse_name'), 0, 190) ?: null, mb_substr($get($r, 'spouse_speciality'), 0, 190) ?: null, mb_substr($get($r, 'spouse_dmc_reg_no'), 0, 60) ?: null,
                mb_substr($get($r, 'spouse_phone'), 0, 30) ?: null, mb_substr($get($r, 'spouse_address'), 0, 500) ?: null, $urlOnly($get($r, 'spouse_photo_url')),
                $get($r, 'spouse_name') !== '' ? 1 : 0]);
            $docId = (int) db()->lastInsertId();

            foreach (preg_split('/[;|]/', $get($r, 'specialties')) as $sn) {
                $sn = trim($sn); if ($sn === '') continue;
                $k = mb_strtolower($sn);
                if (!isset($specMap[$k])) {
                    $b = slugify($sn); $ss = $b; $j = 2; while (isset($specSlugs[$ss])) $ss = $b . '-' . $j++;
                    $specSlugs[$ss] = 1; $insSpec->execute([mb_substr($sn, 0, 150), $ss]); $specMap[$k] = (int) db()->lastInsertId(); $report['newSpec']++;
                }
                $linkSpec->execute([$docId, $specMap[$k]]);
            }
            $report['added']++;
        }
        db()->commit();
        cache_clear();
    } catch (Throwable $e) {
        if (db()->inTransaction()) db()->rollBack();
        $report['errors'][] = 'Import stopped and rolled back: ' . (DEBUG ? $e->getMessage() : 'database error at line ' . $line . '.');
        $report['added'] = 0;
    }
    fclose($fh);
}

admin_header('Import Doctors (CSV)', 'import');
?>
<?php if ($report): ?>
  <div class="alert alert--<?= $report['errors'] && !$report['added'] ? 'error' : 'success' ?>">
    <strong>Import finished.</strong> Added <?= number_format($report['added']) ?> doctors<?= $report['skipped'] ? ', skipped ' . number_format($report['skipped']) . ' duplicates' : '' ?><?= $report['newSpec'] ? ', created ' . $report['newSpec'] . ' new specialities' : '' ?>.
    <?php if ($report['errors']): ?><ul class="err-list"><?php foreach (array_slice($report['errors'], 0, 20) as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul><?php endif; ?>
  </div>
<?php endif; ?>

<div class="panel">
  <h2>Upload a CSV with all your doctors</h2>
  <p>Ideal for adding hundreds or thousands of doctors in one go. Photos can be added afterwards from <a href="<?= e(url('admin/crud.php?m=doctors')) ?>">Doctors</a>.</p>
  <form method="post" enctype="multipart/form-data" class="form form--inline">
    <?= csrf_field() ?>
    <div class="fld fld--wide"><label for="csv">CSV file (UTF-8)</label><input type="file" id="csv" name="csv" accept=".csv,text/csv" required></div>
    <div class="fld fld--wide fld--check"><label class="check"><input type="checkbox" name="skip_dup" value="1" checked> <span>Skip doctors whose name + hospital already exist (safe to re-run)</span></label></div>
    <div class="form__actions"><button class="btn btn--primary" type="submit">Import</button> <a class="btn btn--ghost" href="<?= e(url('admin/sample-doctors.csv')) ?>" download>Download sample CSV</a></div>
  </form>
</div>

<div class="panel">
  <h2>Column guide</h2>
  <table class="tbl"><thead><tr><th>Column</th><th>Notes</th></tr></thead><tbody>
    <tr><td><code>name</code></td><td><strong>Required.</strong> e.g. Dr. Anil Sharma</td></tr>
    <tr><td><code>designation</code></td><td>Senior Consultant, Cardiology</td></tr>
    <tr><td><code>experience_years</code></td><td>Number, e.g. 22</td></tr>
    <tr><td><code>qualifications</code></td><td>MBBS, MD, DM (Cardiology)</td></tr>
    <tr><td><code>expertise</code></td><td>Areas of expertise separated by | e.g. Angioplasty | Pacemaker</td></tr>
    <tr><td><code>specialties</code></td><td>One or more, separated by ; e.g. Cardiology;Cancer Care. New ones are created automatically.</td></tr>
    <tr><td><code>location</code></td><td>Hospital / branch (powers the Hospital filter)</td></tr>
    <tr><td><code>phone</code>, <code>whatsapp</code>, <code>email</code></td><td>WhatsApp with country code (10-digit numbers get 91 added)</td></tr>
    <tr><td><code>about</code>, <code>languages</code>, <code>opd_timings</code></td><td>Optional. For several OPD lines separate with ;;</td></tr>
    <tr><td><code>dmc_reg_no</code>, <code>address</code></td><td>DMC registration number and hospital / clinic address</td></tr>
    <tr><td><code>photo_url</code></td><td>Google Drive share link of the photo (sharing must be “Anyone with the link”)</td></tr>
    <tr><td><code>spouse_name</code>, <code>spouse_speciality</code>, <code>spouse_dmc_reg_no</code>, <code>spouse_phone</code>, <code>spouse_address</code>, <code>spouse_photo_url</code></td><td>Optional spouse details. Spouse phone / address stay admin-only. When a spouse name is given the spouse is shown on the profile (change per doctor later in Doctors).</td></tr>
    <tr><td colspan="2" class="muted">Your Google Form / Sheet headings work as they are (Dr. Name, DMC Registration No., Department / Speciality, Degree, Phone No., Hospital / Clinic, Doctor Photo (Google Drive Link), Spouse …) – just export the sheet as CSV.</td></tr>
    <tr><td><code>is_active</code></td><td>Optional. 0 / no to hide</td></tr>
  </tbody></table>
</div>
<?php admin_footer(); ?>