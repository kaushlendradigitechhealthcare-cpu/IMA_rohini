<?php
/**
 * Bootstrap: config, session, database, helpers.
 */
require_once __DIR__ . '/../config.php';

if (DEBUG) { ini_set('display_errors', '1'); error_reporting(E_ALL); }
else { ini_set('display_errors', '0'); error_reporting(E_ALL & ~E_NOTICE & ~E_DEPRECATED); }

date_default_timezone_set('Asia/Kolkata');

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax', 'path' => '/']);
    session_name('DOCHUBSESS');
    session_start();
}

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/icons.php';
require_once __DIR__ . '/doctor_card.php';
require_once __DIR__ . '/home_helpers.php';
require_once __DIR__ . '/upgrade.php';

/* One-time self-upgrade for the modern home page (new tables, sections and sample content). Skipped as soon as the flag is stored. */
if (setting('modern_home_v1') !== '1') { modern_home_upgrade(); setting('__reset'); }

/* One-time upgrade: hero banners may be pictures or videos (adds columns, shows Videos + Events sections). */
if (setting('hero_video_v1') !== '1') { hero_video_upgrade(); setting('__reset'); }
if (setting('brand_logo_v1') !== '1') { brand_logo_upgrade(); setting('__reset'); }

/* One-time upgrade: show-from / show-until dates for the event popup, promo popup and advertisements. */
if (setting('popup_dates_v1') !== '1') { popup_dates_upgrade(); setting('__reset'); }

/* One-time upgrade: announcement bar, special-offer tickets and the "What's happening" events section. */
if (setting('promo_suite_v1') !== '1') { promo_suite_upgrade(); setting('__reset'); }
