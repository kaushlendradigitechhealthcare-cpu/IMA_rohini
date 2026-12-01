<?php
require __DIR__ . '/../includes/init.php';
$q = trim(mb_substr((string) ($_GET['q'] ?? ''), 0, 60));
$only = $_GET['type'] ?? '';
if (mb_strlen($q) < 2) json_out(['specialties' => [], 'doctors' => []]);

$like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\%', '\_'], $q) . '%';
$starts = str_replace('%', '', $like) . '%';
$out = ['specialties' => [], 'doctors' => []];

if ($only !== 'doctor') {
    // "cancer" -> Cancer Care, Medical Oncology, Liver/GI oncology ... (name OR related keywords)
    $out['specialties'] = fetch_all('SELECT id, name FROM specialties WHERE name LIKE ? OR keywords LIKE ?
        ORDER BY (name LIKE ?) DESC, is_featured DESC, name LIMIT 10', [$like, $like, $starts]);
}
$out['doctors'] = fetch_all('SELECT id, slug, name, designation, image, photo_url FROM doctors
    WHERE is_active = 1 AND (name LIKE ? OR designation LIKE ?) ORDER BY (name LIKE ?) DESC, name LIMIT 6', [$like, $like, $starts]);
foreach ($out['doctors'] as &$d) { $d['url'] = doctor_url($d); $d['img'] = doctor_img($d['image'], $d['photo_url']); unset($d['image'], $d['photo_url']); }
header('Cache-Control: private, max-age=60');
json_out($out);
