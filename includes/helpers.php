<?php
/* ------------------------------------------------------------------ */
/*  Basics                                                              */
/* ------------------------------------------------------------------ */
function e($v): string { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); }

function base_url(): string
{
    static $base = null;
    if ($base !== null) return $base;
    if (BASE_URL_OVERRIDE !== null) return $base = rtrim(BASE_URL_OVERRIDE, '/');
    $root = realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: '';
    $proj = realpath(__DIR__ . '/..') ?: '';
    $root = str_replace('\\', '/', $root);
    $proj = str_replace('\\', '/', $proj);
    $base = ($root !== '' && strpos($proj, $root) === 0) ? substr($proj, strlen($root)) : '';
    return $base = rtrim($base, '/');
}

function url(string $path = ''): string { return base_url() . '/' . ltrim($path, '/'); }
function asset(string $path): string
{
    $file = __DIR__ . '/../assets/' . ltrim($path, '/');
    $v = is_file($file) ? filemtime($file) : 1;
    return url('assets/' . ltrim($path, '/')) . '?v=' . $v;
}
function upload_url(?string $path, string $fallback = ''): string
{
    if (!$path) return $fallback ? asset($fallback) : '';
    return url('uploads/' . ltrim($path, '/'));
}
/** Turns a Google Drive share link (file/d/ID, open?id=ID, uc?id=ID) into a direct image URL. Other http(s) links pass through unchanged. */
function drive_img_url(?string $link): string
{
    $link = trim((string) $link);
    if ($link === '' || !preg_match('~^https?://~i', $link)) return '';
    if (preg_match('~drive\.google\.com/(?:file/d/|open\?id=|uc\?(?:[^#]*&)?id=|thumbnail\?(?:[^#]*&)?id=)([A-Za-z0-9_\-]{10,})~i', $link, $m)
        || preg_match('~drive\.google\.com/.*[?&]id=([A-Za-z0-9_\-]{10,})~i', $link, $m)) {
        return 'https://drive.google.com/thumbnail?id=' . $m[1] . '&sz=w900';
    }
    return $link;
}
/** Doctor photo: uploaded file first, then the Google Drive link, then the placeholder. */
function doctor_img(?string $path, ?string $driveLink = null): string
{
    if (!$path && ($u = drive_img_url($driveLink)) !== '') return $u;
    return upload_url($path, 'img/doctor-placeholder.svg');
}
function doctor_url(array $d): string { return url('doctor/' . $d['slug']); }

function redirect(string $to): void { header('Location: ' . $to); exit; }

function slugify(string $text): string
{
    $text = strtolower(trim(preg_replace('~[^\pL\d]+~u', '-', $text), '-'));
    $text = preg_replace('~[^a-z0-9\-]+~', '', @iconv('UTF-8', 'ASCII//TRANSLIT', $text) ?: $text);
    $text = preg_replace('~-+~', '-', trim($text, '-'));
    return $text !== '' ? $text : 'item-' . substr(md5(uniqid('', true)), 0, 6);
}

function unique_slug(string $table, string $text, ?int $ignoreId = null): string
{
    $base = slugify($text);
    $slug = $base; $i = 2;
    while (true) {
        $sql = "SELECT id FROM `$table` WHERE slug = ?" . ($ignoreId ? ' AND id <> ?' : '') . ' LIMIT 1';
        $row = fetch_one($sql, $ignoreId ? [$slug, $ignoreId] : [$slug]);
        if (!$row) return $slug;
        $slug = $base . '-' . $i++;
    }
}

function digits(?string $s): string { return preg_replace('/\D+/', '', (string) $s); }

/* ------------------------------------------------------------------ */
/*  Settings (one query per request) + tiny file cache                  */
/* ------------------------------------------------------------------ */
function setting(string $key, $default = '')
{
    static $all = null;
    if ($key === '__reset') { $all = null; return ''; }      // used after the one-time upgrade so new settings are visible immediately
    if ($all === null) {
        $all = [];
        try { foreach (fetch_all('SELECT skey, svalue FROM settings') as $r) $all[$r['skey']] = $r['svalue']; }
        catch (Throwable $e) {}
    }
    return (isset($all[$key]) && $all[$key] !== '') ? $all[$key] : $default;
}

function cache_get(string $key)
{
    $f = __DIR__ . '/../cache/' . md5($key) . '.cache';
    if (is_file($f) && (time() - filemtime($f)) < CACHE_TTL) {
        $d = @unserialize(file_get_contents($f));
        if ($d !== false) return $d;
    }
    return null;
}
function cache_set(string $key, $val): void
{
    $dir = __DIR__ . '/../cache';
    if (!is_dir($dir)) @mkdir($dir, 0755, true);
    @file_put_contents($dir . '/' . md5($key) . '.cache', serialize($val), LOCK_EX);
}
function cache_clear(): void
{
    foreach (glob(__DIR__ . '/../cache/*.cache') ?: [] as $f) @unlink($f);
}
function cached(string $key, callable $fn)
{
    $v = cache_get($key);
    if ($v === null) { $v = $fn(); cache_set($key, $v); }
    return $v;
}

/** All specialties (id, name, slug, image, is_featured, keywords) - cached. */
function all_specialties(): array
{
    return cached('specialties_all', fn() => fetch_all('SELECT id, name, slug, image, is_featured, keywords FROM specialties ORDER BY name'));
}
function featured_specialties(int $limit = 8): array
{
    return cached('specialties_featured_' . $limit, fn() => fetch_all('SELECT id, name, slug, image FROM specialties WHERE is_featured = 1 ORDER BY sort_order, name LIMIT ' . (int) $limit));
}
function doctor_locations(): array
{
    return cached('doctor_locations', fn() => array_column(fetch_all("SELECT DISTINCT location FROM doctors WHERE is_active = 1 AND location <> '' ORDER BY location"), 'location'));
}

/* ------------------------------------------------------------------ */
/*  CSRF + flash                                                        */
/* ------------------------------------------------------------------ */
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(24));
    return $_SESSION['csrf'];
}
function csrf_field(): string { return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">'; }
function csrf_ok(?string $t = null): bool
{
    $t = $t ?? ($_POST['csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ''));
    return is_string($t) && !empty($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $t);
}
function flash(?string $msg = null, string $type = 'success')
{
    if ($msg !== null) { $_SESSION['flash'] = ['m' => $msg, 't' => $type]; return null; }
    $f = $_SESSION['flash'] ?? null; unset($_SESSION['flash']); return $f;
}

function json_out(array $data, int $code = 200): void
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

/* ------------------------------------------------------------------ */
/*  Pagination                                                          */
/* ------------------------------------------------------------------ */
function current_page(): int { return max(1, (int) ($_GET['page'] ?? 1)); }

function pagination_html(int $total, int $perPage, int $page, ?string $baseUrl = null): string
{
    $pages = (int) ceil($total / $perPage);
    if ($pages <= 1) return '';
    $params = $_GET; unset($params['page'], $params['slug']);
    $baseUrl = $baseUrl ?? strtok($_SERVER['REQUEST_URI'], '?');
    $link = function (int $p) use ($params, $baseUrl) {
        $params['page'] = $p;
        return e($baseUrl . '?' . http_build_query($params));
    };
    $win = [1, $pages];
    for ($i = $page - 2; $i <= $page + 2; $i++) if ($i > 1 && $i < $pages) $win[] = $i;
    $win = array_unique($win); sort($win);

    $h = '<nav class="pagination" aria-label="Pagination"><ul>';
    $h .= $page > 1 ? '<li><a class="pg-nav" href="' . $link($page - 1) . '" rel="prev">' . icon('chevron-left', 16) . ' Prev</a></li>' : '';
    $prev = 0;
    foreach ($win as $p) {
        if ($p - $prev > 1) $h .= '<li class="gap">…</li>';
        $h .= $p === $page
            ? '<li><span class="current" aria-current="page">' . $p . '</span></li>'
            : '<li><a href="' . $link($p) . '">' . $p . '</a></li>';
        $prev = $p;
    }
    $h .= $page < $pages ? '<li><a class="pg-nav" href="' . $link($page + 1) . '" rel="next">Next ' . icon('chevron-right', 16) . '</a></li>' : '';
    return $h . '</ul></nav>';
}

/* ------------------------------------------------------------------ */
/*  Uploads (validated, re-encoded and resized with GD when available)  */
/* ------------------------------------------------------------------ */
function upload_image(array $file, string $folder, int $maxWidth = 1600): array
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return [null, null];
    if ($file['error'] !== UPLOAD_ERR_OK) return [null, 'Upload failed (code ' . $file['error'] . ').'];
    if ($file['size'] > MAX_UPLOAD_MB * 1024 * 1024) return [null, 'Image is larger than ' . MAX_UPLOAD_MB . ' MB.'];

    $info = @getimagesize($file['tmp_name']);
    $map = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_GIF => 'gif', IMAGETYPE_WEBP => 'webp'];
    if (!$info || !isset($map[$info[2]])) return [null, 'Only JPG, PNG, WEBP or GIF images are allowed.'];
    $ext = $map[$info[2]];

    $folder = preg_replace('/[^a-z0-9_\-]/i', '', $folder);
    $dir = __DIR__ . '/../uploads/' . $folder;
    if (!is_dir($dir) && !@mkdir($dir, 0755, true)) return [null, 'Cannot create upload folder.'];

    $name = date('ymd') . '-' . bin2hex(random_bytes(6)) . '.' . $ext;
    $dest = $dir . '/' . $name;
    $done = false;

    if (function_exists('imagecreatetruecolor') && $ext !== 'gif' && $info[0] > $maxWidth) {
        $src = match ($ext) {
            'jpg'  => @imagecreatefromjpeg($file['tmp_name']),
            'png'  => @imagecreatefrompng($file['tmp_name']),
            'webp' => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($file['tmp_name']) : false,
            default => false,
        };
        if ($src) {
            $w = $info[0]; $h = $info[1];
            $nw = $maxWidth; $nh = (int) round($h * $nw / $w);
            $dst = imagecreatetruecolor($nw, $nh);
            if ($ext !== 'jpg') { imagealphablending($dst, false); imagesavealpha($dst, true); }
            imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);
            $done = match ($ext) {
                'jpg'  => imagejpeg($dst, $dest, 82),
                'png'  => imagepng($dst, $dest, 6),
                'webp' => imagewebp($dst, $dest, 82),
            };
            imagedestroy($src); imagedestroy($dst);
        }
    }
    if (!$done && !move_uploaded_file($file['tmp_name'], $dest)) {
        if (!@copy($file['tmp_name'], $dest)) return [null, 'Could not save the image.'];
    }
    @chmod($dest, 0644);
    return [$folder . '/' . $name, null];
}

/** Saves an uploaded MP4 / WebM / OGG video to uploads/<folder>. Returns [path|null, error|null]. */
function upload_video(array $file, string $folder): array
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return [null, null];
    if ($file['error'] === UPLOAD_ERR_INI_SIZE || $file['error'] === UPLOAD_ERR_FORM_SIZE) return [null, 'Video is larger than the server upload limit. Raise upload_max_filesize / post_max_size in php.ini or use a smaller file.'];
    if ($file['error'] !== UPLOAD_ERR_OK) return [null, 'Upload failed (code ' . $file['error'] . ').'];
    if ($file['size'] > MAX_VIDEO_MB * 1024 * 1024) return [null, 'Video is larger than ' . MAX_VIDEO_MB . ' MB.'];
    $ext = strtolower(pathinfo((string) $file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ['mp4', 'webm', 'ogv', 'ogg', 'm4v'], true)) return [null, 'Only MP4, WebM or OGG videos are allowed.'];
    $head = (string) @file_get_contents($file['tmp_name'], false, null, 0, 64);           // real container check, not just the extension
    $isMp4 = strpos(substr($head, 4, 8), 'ftyp') === 0;
    $isWebm = strncmp($head, "\x1A\x45\xDF\xA3", 4) === 0;
    $isOgg = strncmp($head, 'OggS', 4) === 0;
    if (!($isMp4 || $isWebm || $isOgg)) return [null, 'This file is not a valid MP4 / WebM / OGG video.'];
    $ext = $isWebm ? 'webm' : ($isOgg ? 'ogv' : 'mp4');
    $folder = preg_replace('/[^a-z0-9_\-]/i', '', $folder);
    $dir = __DIR__ . '/../uploads/' . $folder;
    if (!is_dir($dir) && !@mkdir($dir, 0755, true)) return [null, 'Cannot create upload folder.'];
    $name = date('ymd') . '-' . bin2hex(random_bytes(6)) . '.' . $ext;
    if (!@move_uploaded_file($file['tmp_name'], $dir . '/' . $name)) return [null, 'Could not save the video.'];
    return [$folder . '/' . $name, null];
}

/** True when a link points straight to a video file (not YouTube). */
function is_video_file_url(?string $u): bool { return (bool) preg_match('~^https?://[^\s?#]+\.(mp4|webm|ogv|m4v)(\?[^\s#]*)?$~i', trim((string) $u)); }

function delete_upload(?string $path): void
{
    if (!$path) return;
    $full = realpath(__DIR__ . '/../uploads/' . $path);
    $root = realpath(__DIR__ . '/../uploads');
    if ($full && $root && strpos($full, $root) === 0 && is_file($full)) @unlink($full);
}

/* ------------------------------------------------------------------ */
/*  Misc content helpers                                                */
/* ------------------------------------------------------------------ */
function whatsapp_link(?string $number, string $text = ''): string
{
    $n = digits($number);
    if ($n === '') return '';
    if (strlen($n) === 10) $n = '91' . $n;              // default country: India
    return 'https://wa.me/' . $n . ($text !== '' ? '?text=' . rawurlencode($text) : '');
}
function tel_link(?string $number): string
{
    $n = preg_replace('/[^\d+]/', '', (string) $number);
    return $n === '' ? '' : 'tel:' . $n;
}
function split_list(?string $text): array
{
    $items = preg_split('/\r\n|\r|\n|\|/', (string) $text);
    return array_values(array_filter(array_map('trim', $items), 'strlen'));
}
function youtube_id(?string $url): string
{
    if (!$url) return '';
    if (preg_match('~(?:youtu\.be/|v=|embed/|shorts/)([A-Za-z0-9_\-]{11})~', $url, $m)) return $m[1];
    return preg_match('/^[A-Za-z0-9_\-]{11}$/', trim($url)) ? trim($url) : '';
}
function excerpt(?string $text, int $len = 140): string
{
    $t = trim(preg_replace('/\s+/', ' ', strip_tags((string) $text)));
    return mb_strlen($t) > $len ? mb_substr($t, 0, $len - 1) . '…' : $t;
}
function nl2p(?string $text): string
{
    $paras = preg_split('/\R{2,}/', trim((string) $text));
    return implode('', array_map(fn($p) => '<p>' . nl2br(e($p)) . '</p>', array_filter($paras, 'strlen')));
}
/**
 * SQL condition: "today (India time) is inside the item's show_from … show_until window".
 * Empty dates mean "no limit". Both days are inclusive. Use inside a WHERE clause.
 */
function live_window(string $prefix = ''): string
{
    $today = db()->quote(date('Y-m-d'));
    return "({$prefix}show_from IS NULL OR {$prefix}show_from <= $today) AND ({$prefix}show_until IS NULL OR {$prefix}show_until >= $today)";
}

/** Whole days from today (India time) until a Y-m-d date: 0 = today, 1 = tomorrow, negative = past. */
function days_until(?string $d): ?int
{
    if (!$d) return null;
    try { return (int) (new DateTime('today'))->diff(new DateTime($d))->format('%r%a'); } catch (Throwable $e) { return null; }
}
function when_label(?int $n): string
{
    if ($n === null) return '';
    return $n < 0 ? 'Ended' : ($n === 0 ? 'Today' : ($n === 1 ? 'Tomorrow' : 'In ' . $n . ' days'));
}

function fmt_date(?string $d, string $f = 'd M Y'): string { return $d ? date($f, strtotime($d)) : ''; }

/** Turns "contact.php" into a base-aware URL; leaves http(s)://, /abs, #, mailto:, tel: untouched. */
function link_href(?string $l): string
{
    $l = trim((string) $l);
    if ($l === '/') return base_url() . '/';
    if ($l === '' || preg_match('~^(https?:|//|/|#|mailto:|tel:)~i', $l)) return $l;
    return url($l);
}
/** Banner / ad media: image is clickable only when a link exists; button shows only with a link. */
function linked_image(array $row, string $imgClass = '', bool $lazy = true): string
{
    $img = '<img src="' . e(upload_url($row['image'])) . '" alt="' . e($row['alt'] ?? $row['title'] ?? '') . '" class="' . e($imgClass) . '"' . ($lazy ? ' loading="lazy"' : '') . '>';
    $link = link_href($row['link'] ?? '');
    if ($link === '') return $img;
    $ext = preg_match('~^https?://~i', $link) && stripos($link, $_SERVER['HTTP_HOST'] ?? '') === false;
    return '<a href="' . e($link) . '"' . ($ext ? ' target="_blank" rel="noopener"' : '') . ' class="img-link">' . $img . '</a>';
}
function link_button(array $row, string $class = 'btn btn-primary'): string
{
    $link = link_href($row['link'] ?? '');
    if ($link === '') return '';
    $text = trim((string) ($row['button_text'] ?? '')) ?: 'Learn More';
    $ext = preg_match('~^https?://~i', $link) && stripos($link, $_SERVER['HTTP_HOST'] ?? '') === false;
    return '<a href="' . e($link) . '"' . ($ext ? ' target="_blank" rel="noopener"' : '') . ' class="' . e($class) . '">' . e($text) . '</a>';
}


/* ------------------------------------------------------------------ */
/*  Editable texts, menus, home sections, rich text, page chrome         */
/* ------------------------------------------------------------------ */
function site_texts(): array { static $r = null; return $r ??= require __DIR__ . '/texts.php'; }

/** Editable text (Admin > Page Texts). Placeholders: {site} {year} + any in $vars. */
function t(string $key, array $vars = []): string
{
    static $defaults = null;
    if ($defaults === null) { $defaults = []; foreach (site_texts() as $items) foreach ($items as $k => $def) $defaults[$k] = $def[1]; }
    return strtr(setting('t_' . $key, $defaults[$key] ?? ''), $vars + ['{site}' => setting('site_name'), '{year}' => date('Y')]);
}

/** Slugs of custom pages (Admin > Pages) that are switched OFF. Cached; cache is cleared whenever a toggle/save happens. */
function inactive_page_slugs(): array
{
    return cached('inactive_page_slugs', fn() => array_column(fetch_all('SELECT slug FROM pages WHERE is_active = 0'), 'slug'));
}
/** False when a link points to a custom page (p/slug or /p/slug) that is deactivated, so menus/footer can hide it. */
function link_is_live(?string $link): bool
{
    if (!preg_match('~^/?(?:[^?#]*/)?p/([a-z0-9\-]+)/?(?:[?#].*)?$~i', trim((string) $link), $m)) return true;
    return !in_array(strtolower($m[1]), inactive_page_slugs(), true);
}

function menu_tree(string $loc): array
{
    return cached('menu_' . $loc, function () use ($loc) {
        $rows = fetch_all('SELECT id, parent_id, label, url, open_new FROM menu_items WHERE location = ? AND is_active = 1 ORDER BY sort_order, id', [$loc]);
        $rows = array_values(array_filter($rows, fn($r) => link_is_live($r['url'])));
        $kids = [];
        foreach ($rows as $r) if ($r['parent_id']) $kids[$r['parent_id']][] = $r;
        $tree = [];
        foreach ($rows as $r) if (!$r['parent_id']) { $r['children'] = $kids[$r['id']] ?? []; $tree[] = $r; }
        return $tree;
    });
}
function current_path(): string
{
    static $p = null;
    if ($p !== null) return $p;
    $uri = (string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
    $b = base_url();
    if ($b !== '' && strpos($uri, $b) === 0) $uri = substr($uri, strlen($b));
    $p = trim(rawurldecode($uri), '/');
    return $p === 'index.php' ? '' : $p;
}
function menu_is_current(string $url): bool
{
    $u = trim(strtok($url, '?#'), '/'); $c = current_path();
    if (preg_match('~^(https?:|mailto:|tel:)~i', $url)) return false;
    if ($u === '') return $c === '';
    if ($u === $c) return true;
    return ($u === 'doctors.php' && strpos($c, 'doctor/') === 0) || ($u === 'blog.php' && strpos($c, 'blog/') === 0);
}
function menu_item_active(array $it): bool
{
    if (menu_is_current($it['url'])) return true;
    foreach ($it['children'] ?? [] as $ch) if (menu_is_current($ch['url'])) return true;
    return false;
}

function home_sections(): array
{
    return cached('home_sections', fn() => fetch_all('SELECT * FROM home_sections WHERE is_active = 1 ORDER BY sort_order, id'));
}

/** Plain text -> paragraphs; text containing HTML -> sanitised HTML (admin authored). */
function render_rich(?string $text): string
{
    $text = trim((string) $text);
    if ($text === '') return '';
    return strip_tags($text) === $text ? nl2p($text) : clean_html($text);
}
function clean_html(string $html): string
{
    $allowed = ['p' => [], 'br' => [], 'strong' => [], 'b' => [], 'em' => [], 'i' => [], 'u' => [], 'ul' => [], 'ol' => [], 'li' => [], 'h2' => [], 'h3' => [], 'h4' => [],
        'blockquote' => [], 'hr' => [], 'span' => [], 'a' => ['href', 'target'], 'img' => ['src', 'alt'], 'table' => [], 'thead' => [], 'tbody' => [], 'tr' => [], 'th' => [], 'td' => []];
    $html = strip_tags($html, '<' . implode('><', array_keys($allowed)) . '>');
    if (!class_exists('DOMDocument')) return $html;
    $d = new DOMDocument();
    @$d->loadHTML('<?xml encoding="UTF-8"><div id="root">' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
    $xp = new DOMXPath($d);
    foreach (iterator_to_array($xp->query('//*[@id="root"]//*')) as $n) {
        $keep = $allowed[strtolower($n->nodeName)] ?? [];
        foreach (iterator_to_array($n->attributes) as $a) {
            $ok = in_array($a->nodeName, $keep, true);
            if ($ok && in_array($a->nodeName, ['href', 'src'], true) && !preg_match('~^(https?://|mailto:|tel:|/|#)~i', trim($a->nodeValue))) $ok = false;
            if (!$ok) $n->removeAttribute($a->nodeName);
        }
        if ($n->nodeName === 'a' && $n->getAttribute('target') === '_blank') $n->setAttribute('rel', 'noopener');
    }
    $root = $d->getElementById('root');
    $out = '';
    foreach ($root ? $root->childNodes : [] as $c) $out .= $d->saveHTML($c);
    return $out;
}

/** Inner-page banner: photo background, breadcrumb, title, sub-text and quick actions. */
function page_hero(string $title, string $sub = '', array $crumbs = []): void
{
    $img = page_hero_image();
    $phone = trim((string) setting('phone'));
    echo '<section class="page-hero page-hero--photo"' . ($img !== '' ? ' style="--hero-img:url(\'' . e($img) . '\')"' : '') . '><div class="container page-hero__in"><div class="page-hero__txt"><nav class="crumbs" aria-label="Breadcrumb"><a href="' . e(url()) . '">Home</a>';
    foreach ($crumbs as $label => $href) {
        echo icon('chevron-right', 14);
        echo $href ? '<a href="' . e($href) . '">' . e($label) . '</a>' : '<span>' . e($label) . '</span>';
    }
    echo '</nav><h1>' . e($title) . '</h1>' . ($sub !== '' ? '<p>' . e($sub) . '</p>' : '');
    echo '<div class="page-hero__acts"><button type="button" class="btn btn-accent btn-book" data-book data-doctor-id="" data-doctor-name="">' . icon('calendar', 16) . ' ' . e(t('header_cta')) . '</button>';
    if ($phone !== '') echo '<a class="btn btn-ghost-light" href="' . e(tel_link($phone)) . '">' . icon('phone', 16) . ' ' . e($phone) . '</a>';
    echo '</div></div></div></section>';
}
/** Photo used behind inner-page banners: Site Settings "page_hero_image" → about image → bundled hospital picture. */
function page_hero_image(): string
{
    foreach (['page_hero_image', 'about_image'] as $k) {
        $v = trim((string) setting($k));
        if ($v !== '' && function_exists('upload_exists') && upload_exists($v)) return upload_url($v);
    }
    return asset('img/about-placeholder.png');
}
/** Section heading block: eyebrow + serif title + optional sub + optional button. */
function section_head(array $s, bool $center = false): void
{
    $eb = trim((string) ($s['eyebrow'] ?? '')); $ti = trim((string) ($s['title'] ?? '')); $su = trim((string) ($s['subtitle'] ?? ''));
    $bt = trim((string) ($s['btn_text'] ?? '')); $bl = trim((string) ($s['btn_link'] ?? ''));
    if ($eb === '' && $ti === '') return;
    echo '<div class="section__head' . ($center ? ' section__head--center' : '') . '" data-reveal><div>';
    if ($eb !== '') echo '<span class="eyebrow">' . e($eb) . '</span>';
    if ($ti !== '') echo '<h2 class="section__title">' . e($ti) . '</h2>';
    if ($su !== '') echo '<p class="section__sub">' . e($su) . '</p>';
    echo '</div>';
    if ($bt !== '' && $bl !== '' && !$center) echo '<a class="btn btn-outline" href="' . e(link_href($bl)) . '">' . e($bt) . ' ' . icon('arrow-right', 16) . '</a>';
    echo '</div>';
}
function render_404(string $title = 'Page not found', string $text = 'The page you are looking for may have been moved or removed.'): void
{
    http_response_code(404);
    $GLOBALS['page_title'] = $title; $GLOBALS['nav'] = '';
    require __DIR__ . '/header.php';
    echo '<section class="section"><div class="container empty">' . icon('search', 44) . '<h1>' . e($title) . '</h1><p>' . e($text) . '</p><a class="btn btn-primary" href="' . e(url()) . '">Back to home</a></div></section>';
    require __DIR__ . '/footer.php';
    exit;
}

/* ------------------------------------------------------------------ */
/*  Team / committee helpers                                            */
/* ------------------------------------------------------------------ */
function member_url(array $m): string { return url('member/' . $m['slug']); }
function group_url(array $g): string { return url('team/' . $g['slug']); }
function member_list_sql(): string
{
    return 'm.id, m.slug, m.name, m.image, m.qualification, m.specialization, m.organization, m.city, r.term, d.name AS designation, d.tier';
}

function member_img(?string $path): string { return upload_url($path, 'img/doctor-placeholder.svg'); }

/** Social icons for a member – only the links that are filled in. */
function member_social(array $m, string $class = 'social'): string
{
    $out = '';
    foreach (['facebook' => 'Facebook', 'instagram' => 'Instagram', 'twitter' => 'X (Twitter)', 'linkedin' => 'LinkedIn'] as $k => $label) {
        $h = trim((string) ($m[$k] ?? ''));
        if ($h !== '' && preg_match('~^https?://~i', $h)) $out .= '<li><a href="' . e($h) . '" aria-label="' . e($label) . '" target="_blank" rel="noopener noreferrer">' . icon($k, 18) . '</a></li>';
    }
    return $out === '' ? '' : '<ul class="' . e($class) . '">' . $out . '</ul>';
}

/** Members shown on the home page (is_featured), each with their most senior role. */
function featured_members(int $limit = 8): array
{
    return cached('featured_members_' . $limit, fn() => fetch_all(
        'SELECT m.id, m.slug, m.name, m.image, m.organization, m.city, d.name AS designation, r.term
           FROM members m
           LEFT JOIN member_roles r ON r.id = (
                SELECT r2.id FROM member_roles r2
                  JOIN member_groups g2 ON g2.id = r2.group_id AND g2.is_active = 1
                  LEFT JOIN designations d2 ON d2.id = r2.designation_id
                 WHERE r2.member_id = m.id
                 ORDER BY g2.sort_order, COALESCE(d2.tier, 99), r2.sort_order, r2.id LIMIT 1)
           LEFT JOIN designations d ON d.id = r.designation_id
          WHERE m.is_active = 1 AND m.is_featured = 1
          ORDER BY m.sort_order, m.id LIMIT ' . (int) $limit));
}
