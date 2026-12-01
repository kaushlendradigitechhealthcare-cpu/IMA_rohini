<?php
require __DIR__ . '/includes/init.php';

/* Popups: promo (timer from admin) + pinned event banner */
$popups_data = [];
$ev = fetch_one('SELECT id,title,image,alt,link,event_date,location,updated_key FROM (SELECT id,title,image,alt,link,event_date,location,CONCAT(id,"-",UNIX_TIMESTAMP(created_at)) AS updated_key FROM events WHERE is_active=1 AND is_popup=1 AND ' . live_window() . ' ORDER BY id DESC LIMIT 1) x');
if ($ev) {
    $popups_data[] = [
        'type' => 'event',
        'key' => 'ev' . $ev['updated_key'],
        'title' => $ev['title'],
        'image' => upload_url($ev['image']),
        'alt' => $ev['alt'] ?: $ev['title'],
        'link' => link_href($ev['link']) ?: url('events.php'),
        'button' => 'View Event Details',
        'date' => $ev['event_date'] ? fmt_date($ev['event_date'], 'D, d M Y') : '',
        'place' => (string) $ev['location'],
        'ts' => $ev['event_date'] ? $ev['event_date'] . 'T00:00:00+05:30' : '',
        'delay' => max(0, (int) setting('event_popup_delay', 4))
    ];
}
$pp = fetch_one('SELECT id,title,description,image,link,button_text,delay_seconds,UNIX_TIMESTAMP(updated_at) AS ts FROM popups WHERE is_active=1 AND ' . live_window() . ' ORDER BY id DESC LIMIT 1');
if ($pp) {
    $popups_data[] = [
        'type' => 'promo',
        'key' => 'pp' . $pp['id'] . '-' . $pp['ts'],
        'title' => $pp['title'],
        'text' => $pp['description'],
        'image' => upload_url($pp['image']),
        'alt' => $pp['title'] ?: 'Offer',
        'link' => link_href($pp['link']),
        'button' => $pp['button_text'] ?: 'Learn More',
        'delay' => (int) $pp['delay_seconds']
    ];
}

$nav = 'home';
$page_title = '';
require __DIR__ . '/includes/header.php';

/* The home page is built from Admin > Home Page Sections (order, titles and visibility). */
$known = ['hero', 'search', 'stats', 'emergency', 'specialties', 'about', 'doctors', 'facilities', 'why', 'steps', 'happening', 'ads', 'gallery', 'videos', 'committee', 'events', 'testimonials', 'insurance', 'blogs', 'faq', 'visit', 'cta'];

/* Compact "side-by-side" rows (like the reference design): the group appears where its first section sits in the admin order. */
$groups = [];   // every section is shown full width. To put neighbours side by side again use e.g. [['steps', 'packages'], ['gallery', 'committee']]
$active = [];
foreach (home_sections() as $s) if (in_array($s['skey'], $known, true)) $active[$s['skey']] = $s;
$done = [];
$heroOn = isset($active['hero']);
foreach ($active as $key => $s) {

    if (isset($done[$key])) continue;
    if ($key === 'stats' && $heroOn) continue;                    // the numbers sit inside the hero
    $members = null;
    foreach ($groups as $g) if (in_array($key, $g, true)) {
        $members = array_values(array_filter($g, fn($k) => isset($active[$k])));
        break;
    }
    if ($members && count($members) > 1) {
        $cols = [];
        foreach ($members as $mk) {
            $done[$mk] = true;
            $s = $active[$mk];
            ob_start();
            include __DIR__ . '/includes/home/' . $mk . '.php';
            $html = trim(ob_get_clean());
            if ($html !== '') $cols[$mk] = $html;
        }
        if (count($cols) > 1) {
            echo '<section class="hx-row hx-row--' . count($cols) . ' hx-row--' . implode('-', array_keys($cols)) . '"><div class="container hx-row__grid">';
            foreach ($cols as $mk => $html) echo '<div class="hx-col hx-col--' . $mk . '">' . $html . '</div>';
            echo '</div></section>';
        } else foreach ($cols as $html) echo $html;
        continue;
    }
    $done[$key] = true;
    include __DIR__ . '/includes/home/' . $key . '.php';
}

require __DIR__ . '/includes/footer.php';
