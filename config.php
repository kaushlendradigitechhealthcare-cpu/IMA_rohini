<?php
/**
 * DoctorHub configuration - edit these values for your XAMPP setup.
 */
define('DB_HOST', 'localhost');
define('DB_NAME', 'doctor_hub');
define('DB_USER', 'root');
define('DB_PASS', '');            // XAMPP default is an empty password

// Leave empty to auto-detect (e.g. "/doctor-hub" when the folder is htdocs/doctor-hub).
// If you run it on a virtual host at the domain root, set it to ''.
define('BASE_URL_OVERRIDE', null);

define('PER_PAGE_DOCTORS', 20);   // doctor cards per page (keeps the server light)
define('PER_PAGE_GALLERY', 24);
define('PER_PAGE_VIDEOS', 12);
define('PER_PAGE_EVENTS', 12);
define('PER_PAGE_BLOGS', 9);
define('ADMIN_PER_PAGE', 20);

define('MAX_UPLOAD_MB', 5);
define('MAX_VIDEO_MB', 40);       // hero video upload limit (also raise upload_max_filesize / post_max_size in php.ini if needed)
define('CACHE_TTL', 300);         // seconds for cached lookups (specialties, locations)
define('DEBUG', false);           // true shows PHP errors while developing
