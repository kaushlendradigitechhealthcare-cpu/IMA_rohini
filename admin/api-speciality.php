<?php
/** AJAX: create a speciality on the fly (used by the doctor form). Returns the new (or already existing) speciality. */
require __DIR__ . '/includes/auth.php';
if (!admin_user()) json_out(['ok' => false, 'error' => 'Please log in again.'], 401);
if (!admin_can('specialties', 'add')) json_out(['ok' => false, 'error' => 'You do not have permission to add specialities.'], 403);
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_ok()) json_out(['ok' => false, 'error' => 'Session expired. Refresh the page and try again.'], 419);

$name = trim(preg_replace('/\s+/', ' ', mb_substr((string) ($_POST['name'] ?? ''), 0, 150)));
$kw   = trim(mb_substr((string) ($_POST['keywords'] ?? ''), 0, 600));
if (mb_strlen($name) < 2) json_out(['ok' => false, 'error' => 'Please type the speciality name.'], 422);

$ex = fetch_one('SELECT id, name FROM specialties WHERE LOWER(name) = LOWER(?) LIMIT 1', [$name]);
if ($ex) json_out(['ok' => true, 'id' => (int) $ex['id'], 'name' => $ex['name'], 'existing' => true]);

$img = null;
if (!empty($_FILES['image']['name'])) {
    [$img, $err] = upload_image($_FILES['image'], 'specialties', 300);
    if ($err) json_out(['ok' => false, 'error' => $err], 422);
}
q('INSERT INTO specialties (name, slug, keywords, image) VALUES (?, ?, ?, ?)', [$name, unique_slug('specialties', $name), $kw !== '' ? $kw : null, $img]);
$id = last_id();
cache_clear();
json_out(['ok' => true, 'id' => $id, 'name' => $name, 'existing' => false]);
