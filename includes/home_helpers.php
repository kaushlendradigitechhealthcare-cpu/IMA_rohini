<?php
/**
 * Small helpers used by the modern home page sections.
 */

/** "Question | Answer" (or "Title | Description") lines from a setting -> [[a, b], …] */
function setting_pairs(string $key, int $max = 12, bool $needSecond = false): array
{
    $out = [];
    foreach (preg_split('/\R/', (string) setting($key)) as $line) {
        $line = trim($line); if ($line === '') continue;
        $p = array_map('trim', explode('|', $line));
        if ($needSecond && ($p[1] ?? '') === '') continue;
        $out[] = $p;
        if (count($out) >= $max) break;
    }
    return $out;
}

/** 2499 -> "₹2,499" ; 125000 -> "₹1,25,000" (Indian digit grouping). */
function inr($n): string
{
    $s = (string) (int) $n;
    if (strlen($s) > 3) { $last = substr($s, -3); $rest = substr($s, 0, -3); $s = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', $rest) . ',' . $last; }
    return '₹' . $s;
}

/** Which inline icon suits a speciality (looks at name + keywords). */
function spec_icon_name(array $s): string
{
    $t = strtolower(($s['name'] ?? '') . ' ' . ($s['keywords'] ?? ''));
    $map = [
        'heart-pulse' => '/cardio|heart|cardiac/', 'brain' => '/neuro|brain|nerve|stroke|epilep/', 'bone' => '/ortho|bone|joint|spine|fracture/',
        'ribbon' => '/onco|cancer|tumou?r|chemo/', 'kidney' => '/nephro|kidney|renal|dialysis|urolog/', 'stomach' => '/gastro|digest|liver|hepat|stomach/',
        'baby' => '/paed|pedia|child|neonat|baby|kids/', 'lungs' => '/pulmo|lung|respir|asthma|chest/', 'eye' => '/eye|ophthal|vision/',
        'heart' => '/gyn|obstet|women|maternity/',
    ];
    foreach ($map as $ic => $re) if (preg_match($re, $t)) return $ic;
    return 'stethoscope';
}

/** Availability pill from free-text OPD timings, e.g. "Mon - Sat : 11:00 AM - 4:00 PM". Returns null when the text can't be understood. */
function doctor_availability(?string $opd): ?array
{
    $opd = trim((string) $opd);
    if ($opd === '') return null;
    $days = ['mon' => 1, 'tue' => 2, 'wed' => 3, 'thu' => 4, 'fri' => 5, 'sat' => 6, 'sun' => 7];
    $set = [];
    foreach (preg_split('/\R/', $opd) as $line) {
        $line = strtolower($line);
        if (preg_match('/\b(daily|every\s?day|all\s?days|7\s?days)\b/', $line)) { $set = range(1, 7); break; }
        if (!preg_match_all('/\b(mon|tue|wed|thu|fri|sat|sun)[a-z]*\b(?:\s*(?:-|–|—|to)\s*\b(mon|tue|wed|thu|fri|sat|sun)[a-z]*\b)?/', $line, $m, PREG_SET_ORDER)) continue;
        foreach ($m as $x) {
            $a = $days[$x[1]];
            if (!empty($x[2])) { $b = $days[$x[2]]; for ($d = $a, $guard = 0; $guard < 8; $d = $d % 7 + 1, $guard++) { $set[] = $d; if ($d === $b) break; } }
            else $set[] = $a;
        }
    }
    $set = array_unique($set);
    if (!$set) return null;
    $today = (int) date('N'); $tomorrow = $today % 7 + 1;
    if (in_array($today, $set, true)) return ['Available Today', 'is-today'];
    if (in_array($tomorrow, $set, true)) return ['Available Tomorrow', 'is-soon'];
    for ($i = 2; $i <= 7; $i++) { $d = ($today + $i - 1) % 7 + 1; if (in_array($d, $set, true)) return ['Next: ' . date('D', strtotime("+$i day")), 'is-later']; }
    return null;
}

/** Is a locally uploaded file really on disk? (external URLs are trusted). */
function upload_exists(?string $path): bool
{
    $path = trim((string) $path);
    if ($path === '') return false;
    if (preg_match('~^https?://~i', $path)) return true;
    return is_file(__DIR__ . '/../uploads/' . ltrim($path, '/'));
}

/** True when an administrator is logged in (used to show helpful "fix this" notes on the public page only to them). */
function is_admin_session(): bool { return !empty($_SESSION['admin']); }

/** Main hospital + extra branches for the Locations section: [name, address, phone, embed, directions]. */
function home_locations(): array
{
    require_once __DIR__ . '/map.php';
    $out = [];
    $addr = trim((string) setting('address'));
    if ($addr !== '' || map_embed_url() !== '') {
        $out[] = ['name' => setting('site_name', 'Main Hospital'), 'address' => $addr, 'phone' => setting('phone'), 'embed' => map_embed_url(), 'dir' => map_link_url(), 'main' => true];
    }
    foreach (setting_pairs('home_locations', 8) as $p) {
        $a = $p[1] ?? '';
        if ($p[0] === '' || $a === '') continue;
        $link = $p[3] ?? '';
        $out[] = ['name' => $p[0], 'address' => $a, 'phone' => $p[2] ?? '',
            'embed' => 'https://maps.google.com/maps?q=' . rawurlencode($p[0] . ', ' . $a) . '&z=15&output=embed',
            'dir' => preg_match('~^https?://~i', $link) ? $link : 'https://www.google.com/maps/dir/?api=1&destination=' . rawurlencode($a), 'main' => false];
    }
    return $out;
}

/** Departments for the header dropdown (featured first, then the rest, max $limit). */
function nav_departments(int $limit = 12): array
{
    return cached('nav_departments_' . $limit, fn() => fetch_all('SELECT id, name FROM specialties ORDER BY is_featured DESC, sort_order, name LIMIT ' . (int) $limit));
}

/** First $n paragraphs of a multi-paragraph text (blank line = new paragraph). */
function excerpt_paras(?string $text, int $n = 2): string
{
    $paras = array_values(array_filter(preg_split('/\R{2,}/', trim((string) $text)), 'strlen'));
    return implode("\n\n", array_slice($paras, 0, $n));
}

/** Re-use a home-page section on another page: "home_part('faq', ['title' => 'Packages FAQ'])". Heading texts can be overridden. */
function home_part(string $key, array $over = []): void
{
    if (!preg_match('~^[a-z]+$~', $key) || !is_file(__DIR__ . '/home/' . $key . '.php')) return;
    $s = fetch_one('SELECT * FROM home_sections WHERE skey = ?', [$key]) ?: ['skey' => $key, 'eyebrow' => '', 'title' => '', 'subtitle' => '', 'btn_text' => '', 'btn_link' => ''];
    $s = array_merge($s, $over);
    include __DIR__ . '/home/' . $key . '.php';
}
