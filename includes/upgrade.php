<?php
/**
 * One-time, self-running upgrade for the "modern home page" release.
 *
 * What it does (only once – it stores the flag `modern_home_v1` in the settings table):
 *   - creates the tables behind the new dynamic sections  (facilities, health_packages, insurance_partners)
 *   - adds a short "tagline" to specialities (shown on the Centers of Excellence cards)
 *   - registers the new home sections and puts every section in the requested 19-step order
 *   - fills sample content (editable / deletable in the admin) – existing content is never overwritten
 *   - adds the "Departments" menu entry and the legal pages
 *
 * Nothing needs to be imported by hand: open the website (or the admin) once and it upgrades itself.
 * If your MySQL user may not CREATE tables, run the same statements manually (see README).
 */

/** Run once per database. Safe to call on every request (a flag short-circuits it). */
function modern_home_upgrade(): void
{
    try {
        if (fetch_val("SELECT svalue FROM settings WHERE skey = 'modern_home_v1'") === '1') return;
    } catch (Throwable $e) { return; }                // settings table missing => schema not imported yet

    try {
        modern_home_tables();
        modern_home_seed();
        q("INSERT INTO settings (skey, svalue) VALUES ('modern_home_v1', '1') ON DUPLICATE KEY UPDATE svalue = '1'");
        if (function_exists('cache_clear')) cache_clear();
    } catch (Throwable $e) {
        if (defined('DEBUG') && DEBUG) echo '<pre>Upgrade failed: ' . htmlspecialchars($e->getMessage()) . '</pre>';
        error_log('[doctor-hub] modern home upgrade failed: ' . $e->getMessage());
    }
}

function modern_home_tables(): void
{
    $opt = 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';
    q("CREATE TABLE IF NOT EXISTS facilities (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        title VARCHAR(150) NOT NULL,
        description VARCHAR(400) NULL,
        image VARCHAR(255) NULL,
        icon VARCHAR(30) NULL,
        link VARCHAR(300) NULL,
        sort_order INT NOT NULL DEFAULT 0,
        is_active TINYINT(1) NOT NULL DEFAULT 1,
        KEY idx_active_sort (is_active, sort_order)
    ) $opt");
    q("CREATE TABLE IF NOT EXISTS health_packages (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(150) NOT NULL,
        tagline VARCHAR(220) NULL,
        price INT UNSIGNED NOT NULL DEFAULT 0,
        old_price INT UNSIGNED NULL,
        includes TEXT NULL,
        badge VARCHAR(40) NULL,
        icon VARCHAR(30) NULL,
        sort_order INT NOT NULL DEFAULT 0,
        is_active TINYINT(1) NOT NULL DEFAULT 1,
        KEY idx_active_sort (is_active, sort_order)
    ) $opt");
    q("CREATE TABLE IF NOT EXISTS insurance_partners (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(150) NOT NULL,
        kind VARCHAR(20) NOT NULL DEFAULT 'insurer',
        logo VARCHAR(255) NULL,
        link VARCHAR(300) NULL,
        sort_order INT NOT NULL DEFAULT 0,
        is_active TINYINT(1) NOT NULL DEFAULT 1,
        KEY idx_active_sort (is_active, sort_order)
    ) $opt");

    // specialties.tagline (added only when missing – works on MySQL and MariaDB)
    if (!fetch_one("SHOW COLUMNS FROM specialties LIKE 'tagline'")) q('ALTER TABLE specialties ADD COLUMN tagline VARCHAR(160) NULL AFTER keywords');
}

function modern_home_seed(): void
{
    /* ---------- sample content (only into empty tables) ---------- */
    if (!(int) fetch_val('SELECT COUNT(*) FROM facilities')) {
        $rows = [
            ['Diagnostics & Imaging', 'Digital X-ray, ultrasound, CT and MRI with same-day reporting.', 'facilities/diagnostics-imaging.jpg', 'scan'],
            ['Advanced Pathology Lab', 'Automated analysers, 24x7 sample processing and rapid, accurate reports.', 'facilities/pathology-lab.jpg', 'flask'],
            ['Molecular & Research Lab', 'Specialised testing and microscopy for precise, early diagnosis.', 'facilities/molecular-research.jpg', 'flask'],
            ['Sample Collection Centre', 'Comfortable, hygienic sample collection at the centre or at home.', 'facilities/sample-collection.jpg', 'droplet'],
            ['ICU & Critical Care', 'Fully equipped ICU with ventilators and round-the-clock intensivists.', null, 'activity'],
            ['Modular Operation Theatres', 'Laminar-flow modular theatres for safe, advanced surgeries.', null, 'shield-check'],
            ['24x7 Emergency & Trauma', 'Ambulance, resuscitation bay and trauma team always on standby.', null, 'ambulance'],
            ['Pharmacy & Blood Bank', 'In-house pharmacy and blood bank open every hour of the day.', null, 'pill'],
        ];
        foreach ($rows as $i => $r) q('INSERT INTO facilities (title, description, image, icon, sort_order) VALUES (?,?,?,?,?)', [$r[0], $r[1], $r[2], $r[3], $i + 1]);
    }
    if (!(int) fetch_val('SELECT COUNT(*) FROM health_packages')) {
        $rows = [
            ['Basic Health Checkup', 'Essential screening for everyday wellness', 2499, 3199, "Complete Blood Count (CBC)\nFasting Blood Sugar\nLipid Profile\nLiver Function Test\nKidney Function Test\nUrine Routine\nPhysician Consultation", null, 'heart'],
            ['Heart Care Package', 'Know your heart health before it speaks', 4999, 6499, "ECG\nLipid Profile\n2D Echo\nTreadmill Test (TMT)\nHbA1c\nCardiologist Consultation\nDiet Counselling", 'Most Popular', 'heart-pulse'],
            ['Diabetes Care Package', 'Track, control and prevent complications', 3499, 4499, "HbA1c\nFasting & Post-meal Sugar\nKidney Function Test\nUrine Micro-albumin\nLipid Profile\nEndocrinologist Consultation\nDiet Counselling", null, 'droplet'],
            ["Women's Wellness Package", 'Complete preventive care for women', 5999, 7499, "Complete Blood Count (CBC)\nThyroid Profile\nVitamin D & B12\nBreast Ultrasound\nPap Smear\nGynaecologist Consultation\nDiet Counselling", null, 'users'],
        ];
        foreach ($rows as $i => $r) q('INSERT INTO health_packages (name, tagline, price, old_price, includes, badge, icon, sort_order) VALUES (?,?,?,?,?,?,?,?)', [$r[0], $r[1], $r[2], $r[3], $r[4], $r[5], $r[6], $i + 1]);
    }
    if (!(int) fetch_val('SELECT COUNT(*) FROM insurance_partners')) {
        $rows = [
            ['Star Health', 'insurer'], ['HDFC ERGO', 'insurer'], ['Bajaj Allianz', 'insurer'], ['ICICI Lombard', 'insurer'], ['Niva Bupa', 'insurer'],
            ['Care Health', 'insurer'], ['Medi Assist', 'tpa'], ['Paramount Health', 'tpa'], ['Ayushman Bharat', 'government'], ['CGHS', 'government'],
        ];
        foreach ($rows as $i => $r) q('INSERT INTO insurance_partners (name, kind, sort_order) VALUES (?,?,?)', [$r[0], $r[1], $i + 1]);
    }

    /* ---------- speciality taglines (only where empty) ---------- */
    foreach ([
        'cardiology' => 'Heart Care', 'neurology' => 'Brain & Nerve Care', 'orthopaedics' => 'Bone & Joint Care', 'nephrology' => 'Kidney Care',
        'gastro-sciences' => 'Digestive Health', 'cancer-care' => 'Advanced Oncology', 'paediatric-medicine' => 'Child Health', 'urology' => 'Urinary & Kidney Health',
    ] as $slug => $tag) q("UPDATE specialties SET tagline = ? WHERE slug = ? AND (tagline IS NULL OR tagline = '')", [$tag, $slug]);

    /* ---------- home sections: register + headings ---------- */
    $defs = [   // skey => [label, eyebrow, title, subtitle, btn_text, btn_link]
        'hero'         => ['Hero & doctor search', 'Your Health, Our Priority', 'Advanced Care Today for a *Healthier Tomorrow*', 'Multi-speciality hospital with world-class facilities, experienced doctors and compassionate care for you and your family.', 'Find a Doctor', 'doctors.php'],
        'search'       => ['Quick doctor search (now part of Hero)', null, null, null, null, null],
        'stats'        => ['Trust indicators (counters)', null, null, null, null, null],
        'emergency'    => ['Emergency helpline strip', '24/7 Emergency', 'Emergency Care, Always', 'Round the clock emergency services with advanced trauma care, ICU support and a dedicated medical team.', null, null],
        'specialties'  => ['Centers of Excellence', 'Our Specialities', 'Centers of Excellence', 'Advanced treatment and expert care across multiple specialities.', 'View All Departments', 'doctors.php'],
        'about'        => ['About our hospital', 'About Our Hospital', null, null, 'Learn More', 'about.php'],
        'doctors'      => ['Meet our doctors (pinned doctors)', 'Meet Our Doctors', 'Experienced Doctors. Better Care.', 'Our team of skilled and compassionate doctors is here for your good health.', 'View All Doctors', 'doctors.php'],
        'facilities'   => ['Advanced facilities', 'Advanced Facilities', 'World-Class Infrastructure & Modern Technology', 'From advanced diagnostics to specialised ICUs, we have everything you need for complete care.', 'Explore Facilities', 'gallery.php'],
        'steps'        => ['How to book an appointment', 'Simple Steps', 'How to Book an Appointment', 'Get quality healthcare in just a few clicks.', 'Book Appointment', null],
        'packages'     => ['Health packages', 'Preventive Care', 'Health Packages', 'Stay healthy with our preventive health checkup and screening packages.', 'View All Packages', 'packages.php'],
        'ads'          => ['Advertisement strip', null, null, null, null, null],
        'gallery'      => ['Hospital gallery / video tour', 'Hospital Gallery', 'A Glimpse of Our Facilities', 'Take a virtual tour of our modern infrastructure and patient-friendly environment.', 'View Gallery', 'gallery.php'],
        'committee'    => ['Our leadership', 'Our Leadership', 'Guided by Experience. Driven by Care.', 'The management and medical leadership team behind our hospital.', 'View All Leadership', 'team/directory-committee'],
        'testimonials' => ['Patient testimonials', 'Patient Testimonials', 'What Our Patients Say', 'Real stories. Real care. Trusted by thousands of families.', null, null],
        'insurance'    => ['Insurance & cashless treatment', 'Partner With Top Insurers', 'Insurance & Cashless Treatment', 'We work with leading insurance companies and TPAs so you can focus on getting better, not on paperwork.', null, null],
        'blogs'        => ['Health blog (latest 3)', 'Health & Wellness', 'Latest Health Articles', 'Read our latest articles on health, wellness and preventive care.', 'View All Articles', 'blog.php'],
        'faq'          => ['FAQ accordion', 'Quick Answers', 'Frequently Asked Questions', 'Everything patients usually ask before they visit.', null, null],
        'visit'        => ['Locations & contact (map)', 'Our Locations', 'Find Care Near You', 'Visit our hospital at your nearest location. We are always close to you when you need us.', null, null],
        'cta'          => ['Final appointment call-to-action', null, null, null, null, null],
        'why'          => ['Why choose us (now shown inside About)', null, null, null, null, null],
        'videos'       => ['Video slider (now part of Gallery / Video Tour)', null, null, null, null, null],
        'events'       => ['Events & health camps', null, null, null, null, null],
    ];
    // order of the page (lower = higher). Sections not in the 19-step list are kept but hidden: search (merged into hero), why (merged into about), videos (merged into gallery), events.
    $order = ['hero' => 1, 'stats' => 2, 'emergency' => 3, 'specialties' => 4, 'about' => 5, 'doctors' => 6, 'facilities' => 7, 'steps' => 8, 'packages' => 9, 'ads' => 10,
              'gallery' => 11, 'committee' => 12, 'testimonials' => 13, 'insurance' => 14, 'blogs' => 15, 'faq' => 16, 'visit' => 17, 'cta' => 18,
              'search' => 19, 'why' => 20, 'videos' => 21, 'events' => 22];
    $hidden = ['search', 'why', 'videos', 'events'];

    foreach ($defs as $key => $d) {
        if (!fetch_one('SELECT id FROM home_sections WHERE skey = ?', [$key])) {
            q('INSERT INTO home_sections (skey, label, eyebrow, title, subtitle, btn_text, btn_link, sort_order, is_active) VALUES (?,?,?,?,?,?,?,?,?)',
                [$key, $d[0], $d[1], $d[2], $d[3], $d[4], $d[5], $order[$key], in_array($key, $hidden, true) ? 0 : 1]);
            continue;
        }
        // existing row: refresh the label, fill empty headings (never overwrite text the admin already wrote) and apply the new order / visibility once
        q('UPDATE home_sections SET label = ?, sort_order = ?, is_active = ? WHERE skey = ?', [$d[0], $order[$key], in_array($key, $hidden, true) ? 0 : (int) fetch_val('SELECT is_active FROM home_sections WHERE skey = ?', [$key]), $key]);
        foreach (['eyebrow' => 1, 'title' => 2, 'subtitle' => 3, 'btn_text' => 4, 'btn_link' => 5] as $col => $ix) {
            if ($d[$ix] !== null) q("UPDATE home_sections SET $col = ? WHERE skey = ? AND ($col IS NULL OR $col = '')", [$d[$ix], $key]);
        }
    }
    // headings that still hold the ORIGINAL shipped defaults are modernised (anything the admin edited is left alone)
    $old = [
        ['specialties', 'title', 'Our Specialities', 'Centers of Excellence'], ['specialties', 'eyebrow', 'Departments', 'Our Specialities'],
        ['specialties', 'subtitle', 'Expert care across every discipline – pick one to find your doctor.', 'Advanced treatment and expert care across multiple specialities.'],
        ['about', 'eyebrow', 'About Us', 'About Our Hospital'], ['about', 'btn_text', 'Know More', 'Learn More'],
        ['doctors', 'eyebrow', 'Our Specialists', 'Meet Our Doctors'], ['doctors', 'title', 'Meet Our Doctors', 'Experienced Doctors. Better Care.'],
        ['doctors', 'subtitle', 'Consult experienced specialists across every discipline.', 'Our team of skilled and compassionate doctors is here for your good health.'],
        ['steps', 'eyebrow', 'Simple Process', 'Simple Steps'], ['steps', 'title', 'How to Book Your Visit', 'How to Book an Appointment'],
        ['steps', 'subtitle', 'Four easy steps from search to consultation.', 'Get quality healthcare in just a few clicks.'],
        ['gallery', 'eyebrow', 'Gallery', 'Hospital Gallery'], ['gallery', 'title', 'Inside Our Hospital', 'A Glimpse of Our Facilities'],
        ['gallery', 'subtitle', 'A glimpse of our facilities and community.', 'Take a virtual tour of our modern infrastructure and patient-friendly environment.'],
        ['committee', 'title', 'Our Committee', 'Our Leadership'], ['committee', 'subtitle', 'Meet the people who guide the association.', 'The management and medical leadership team behind our hospital.'],
        ['committee', 'btn_text', 'Full Committee', 'View All Leadership'],
        ['testimonials', 'eyebrow', 'Testimonials', 'Patient Testimonials'], ['testimonials', 'title', 'What People Say', 'What Our Patients Say'],
        ['testimonials', 'subtitle', 'Kind words from the people we serve.', 'Real stories. Real care. Trusted by thousands of families.'],
        ['blogs', 'eyebrow', 'Health Blog', 'Health & Wellness'], ['blogs', 'title', 'Latest From Our Blog', 'Latest Health Articles'],
        ['blogs', 'subtitle', 'Health advice and news from our doctors.', 'Read our latest articles on health, wellness and preventive care.'],
        ['faq', 'eyebrow', 'FAQ', 'Quick Answers'], ['faq', 'subtitle', 'Quick answers before you visit.', 'Everything patients usually ask before they visit.'],
        ['visit', 'eyebrow', 'Find Us', 'Our Locations'], ['visit', 'title', 'Visit Our Hospital', 'Find Care Near You'],
        ['visit', 'subtitle', 'Easy to reach – get directions in one tap.', 'Visit our hospital at your nearest location. We are always close to you when you need us.'],
        ['emergency', 'title', 'Medical emergency? We are here 24x7', 'Emergency Care, Always'],
        ['emergency', 'subtitle', 'Call our helpline any time – ambulance, ICU and emergency doctors on standby.', 'Round the clock emergency services with advanced trauma care, ICU support and a dedicated medical team.'],
    ];
    foreach ($old as [$k, $col, $from, $to]) q("UPDATE home_sections SET $col = ? WHERE skey = ? AND $col = ?", [$to, $k, $from]);

    /* ---------- settings (INSERT IGNORE = never overwrite) ---------- */
    $faq = "How do I book an appointment? | Click “Book Appointment”, choose your doctor or department and share your details. Our care team confirms your slot by call or WhatsApp. You can also call us directly.\n"
         . "Is emergency care available 24x7? | Yes. Our emergency department, ICU and ambulance service work round the clock. Call the emergency number shown at the top of this page.\n"
         . "Do you accept health insurance and offer cashless treatment? | Yes, we work with leading insurers and TPAs for cashless admission. Keep your insurance card and ID handy and our insurance desk will help with pre-authorisation.\n"
         . "What should I carry for my first visit? | A photo ID, previous reports and prescriptions, a list of your current medicines and your insurance card if you have one.\n"
         . "How do I get my test reports? | Reports are shared on WhatsApp or email as soon as they are ready, and printed copies can be collected from the reports counter.\n"
         . "Can I consult a doctor online? | Teleconsultation is available with many of our specialists. Mention it when you book and our team will arrange a slot.\n"
         . "What are your OPD timings? | General OPD runs Monday to Saturday, 8:00 AM to 8:00 PM. Individual doctor timings are shown on every doctor’s profile.\n"
         . "Is parking available? | Yes, patient and visitor parking is available at the campus, with wheelchair assistance at the entrance.";
    $steps = "Choose Doctor | Select your preferred specialist or department.\nPick a Time | Choose a convenient date and time slot.\nConfirm | Get instant confirmation on your mobile and email.";
    $seed = [
        'hero_conditions'  => "Heart Disease\nDiabetes\nCancer\nKidney Stones\nJoint & Back Pain\nMigraine\nHigh Blood Pressure\nPregnancy Care\nThyroid\nLiver Disease",
        'insurance_points' => "Cashless treatment at our network partners\nDedicated insurance & TPA help desk\nFast pre-authorisation and claim support\nTransparent billing with no hidden charges\nCorporate and government health schemes accepted",
        'home_locations'   => "CarePlus Cancer Institute | Plot 8, Institutional Area, Sector 39, Noida, Uttar Pradesh 201303 | +91 98765 00002\nCarePlus Women & Child Centre | B-14, Sector 18, Noida, Uttar Pradesh 201301 | +91 98765 00003",
        'footer_legal'     => "Privacy Policy | p/privacy-policy\nTerms & Conditions | p/terms-and-conditions\nDisclaimer | p/disclaimer",
        'home_faq'         => $faq,
        'home_steps'       => $steps,
    ];
    foreach ($seed as $k => $v) q('INSERT IGNORE INTO settings (skey, svalue) VALUES (?, ?)', [$k, $v]);
    // the previous 4-line defaults are replaced by the new copy; edited text stays
    $oldSteps = "Find your doctor | Search by name, speciality or condition.\nBook an appointment | Choose a doctor and send your request in a minute.\nWe confirm your slot | Our care team calls or WhatsApps you to confirm the time.\nVisit & get treated | Come at your slot and meet your doctor without the long wait.";
    q("UPDATE settings SET svalue = ? WHERE skey = 'home_steps' AND REPLACE(svalue, '\r', '') = ?", [$steps, $oldSteps]);
    q("UPDATE settings SET svalue = ? WHERE skey = 'cta_title' AND svalue = 'Need to consult a specialist?'", ['Book Your Appointment Today']);
    q("UPDATE settings SET svalue = ? WHERE skey = 'cta_text' AND svalue LIKE 'Book an appointment in under a minute.%'", ['Get expert care from the best specialists. Your health is just a click away.']);

    /* ---------- menu: dynamic "Departments" dropdown (listed after About Us) ---------- */
    if (!fetch_one("SELECT id FROM menu_items WHERE location = 'header' AND url = '@departments'")) {
        q("INSERT INTO menu_items (location, parent_id, label, url, open_new, sort_order, is_active) VALUES ('header', NULL, 'Departments', '@departments', 0, 2, 1)");
    }

    /* ---------- legal pages ---------- */
    $pages = [
        ['terms-and-conditions', 'Terms & Conditions', 'The rules for using this website and our online services',
         "These terms explain how you may use this website and the online appointment service.\n\nAppointments: an appointment request is not a confirmed booking until our care team confirms the slot by phone, WhatsApp or email. Timings may change because of emergencies or the doctor’s availability.\n\nMedical information: content on this website is for general awareness and is not a substitute for a consultation with a qualified doctor.\n\nPackages and prices: health-package prices are indicative and may change. The final bill is based on the tests and services you actually receive.\n\nYour responsibilities: please give accurate details when you book and do not misuse the website.\n\nNote for the site owner: this is sample text. Replace it with terms reviewed by your legal adviser (Admin > Pages)."],
        ['disclaimer', 'Disclaimer', 'Important information about the content on this website',
         "The information on this website is provided for general education and awareness only. It is not medical advice and must not be used to diagnose or treat any condition.\n\nIn a medical emergency do not wait for an online reply – call our emergency number or the national ambulance number immediately.\n\nNames of insurers and schemes are shown to help patients and do not imply endorsement. Please confirm cashless eligibility with our insurance desk before admission.\n\nNote for the site owner: this is sample text. Edit it in Admin > Pages."],
    ];
    foreach ($pages as $p) q('INSERT IGNORE INTO pages (slug, title, subtitle, content, meta_description) VALUES (?,?,?,?,?)', [$p[0], $p[1], $p[2], $p[3], $p[2]]);
}


/**
 * Hero video upgrade (flag `hero_video_v1`): banners can now be a picture OR a video.
 * Adds media_type / video_file / video_url to `banners` and lets `image` be empty (a video may have no poster).
 * Also switches on the Videos + Events sections of the home page. Safe to run many times.
 */
function hero_video_upgrade(): void
{
    try {
        if (fetch_val("SELECT svalue FROM settings WHERE skey = 'hero_video_v1'") === '1') return;
        $has = fn(string $c) => (bool) fetch_val("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'banners' AND COLUMN_NAME = ?", [$c]);
        if (!$has('media_type')) q("ALTER TABLE banners ADD COLUMN media_type ENUM('image','video') NOT NULL DEFAULT 'image' AFTER title");
        if (!$has('video_file'))  q("ALTER TABLE banners ADD COLUMN video_file VARCHAR(255) NULL AFTER image");
        if (!$has('video_url'))   q("ALTER TABLE banners ADD COLUMN video_url VARCHAR(500) NULL AFTER video_file");
        q("ALTER TABLE banners MODIFY image VARCHAR(255) NULL");
        q("UPDATE home_sections SET is_active = 1 WHERE skey IN ('videos','events')");
        // page order: ... testimonials, videos, events, then the insurance | blog | faq row and the locations | CTA row last
        foreach (['testimonials' => 13, 'videos' => 14, 'events' => 15, 'insurance' => 16, 'blogs' => 17, 'faq' => 18, 'visit' => 19, 'cta' => 20] as $k => $o) q('UPDATE home_sections SET sort_order = ? WHERE skey = ?', [$o, $k]);
        q("UPDATE home_sections SET btn_text = 'View All Departments' WHERE skey = 'specialties' AND btn_text IN ('All Doctors', '')");
        // sample video slide so the new hero shows picture + video straight away (edit or delete it in Admin > Hero Banners)
        if (!(int) fetch_val("SELECT COUNT(*) FROM banners WHERE media_type = 'video'") && is_file(__DIR__ . '/../uploads/banners/hero-demo-tour.mp4')) {
            q("INSERT INTO banners (title, media_type, image, video_file, alt, sort_order, is_active) VALUES (?,?,?,?,?,?,1)",
              ['Hospital video tour (sample – replace with your own)', 'video', 'banners/hero-demo-tour-poster.jpg', 'banners/hero-demo-tour.mp4', 'Take a tour of our hospital facilities', 1]);
        }
        q("INSERT INTO settings (skey, svalue) VALUES ('hero_video_v1', '1') ON DUPLICATE KEY UPDATE svalue = '1'");
        if (function_exists('cache_clear')) cache_clear();
    } catch (Throwable $e) {
        if (defined('DEBUG') && DEBUG) echo '<pre>Hero video upgrade failed: ' . htmlspecialchars($e->getMessage()) . '</pre>';
        error_log('[doctor-hub] hero video upgrade failed: ' . $e->getMessage());
    }
}


/**
 * Show-from / show-until dates for the event popup, promo popup and advertisements.
 * Adds two nullable DATE columns (show_from, show_until) to events, popups and ads. Runs once, safe to repeat.
 */
function popup_dates_upgrade(): void
{
    try {
        if (fetch_val("SELECT svalue FROM settings WHERE skey = 'popup_dates_v1'") === '1') return;
        foreach (['events' => 'is_active', 'popups' => 'is_active', 'ads' => 'is_active'] as $t => $after) {
            $has = fn(string $c) => (bool) fetch_val("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?", [$t, $c]);
            if (!$has('show_from'))  q("ALTER TABLE `$t` ADD COLUMN show_from DATE NULL AFTER `$after`");
            if (!$has('show_until')) q("ALTER TABLE `$t` ADD COLUMN show_until DATE NULL AFTER show_from");
        }
        q("INSERT INTO settings (skey, svalue) VALUES ('popup_dates_v1', '1') ON DUPLICATE KEY UPDATE svalue = '1'");
        if (function_exists('cache_clear')) cache_clear();
    } catch (Throwable $e) {
        if (defined('DEBUG') && DEBUG) echo '<pre>Popup dates upgrade failed: ' . htmlspecialchars($e->getMessage()) . '</pre>';
        error_log('[doctor-hub] popup dates upgrade failed: ' . $e->getMessage());
    }
}

/**
 * Promotions suite (runs once):
 *   - announcements table  -> rotating bar above the header
 *   - show_from / show_until on health_packages -> "Special offers" ticket section
 *   - home sections "offers" (tickets) and "happening" (upcoming events); the older plain "events" section is switched off
 */
function promo_suite_upgrade(): void
{
    try {
        if (fetch_val("SELECT svalue FROM settings WHERE skey = 'promo_suite_v1'") === '1') return;
        q("CREATE TABLE IF NOT EXISTS announcements (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            message VARCHAR(255) NOT NULL,
            link VARCHAR(500) NULL,
            button_text VARCHAR(60) NULL,
            sort_order INT NOT NULL DEFAULT 0,
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            show_from DATE NULL,
            show_until DATE NULL,
            KEY idx_active_sort (is_active, sort_order)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $has = fn(string $t, string $c) => (bool) fetch_val("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?", [$t, $c]);
        if (!$has('health_packages', 'show_from'))  q('ALTER TABLE health_packages ADD COLUMN show_from DATE NULL AFTER is_active');
        if (!$has('health_packages', 'show_until')) q('ALTER TABLE health_packages ADD COLUMN show_until DATE NULL AFTER show_from');

        // sample content (only when nothing exists yet) – edit or delete it in the admin
        if (!(int) fetch_val('SELECT COUNT(*) FROM announcements')) {
            q('INSERT INTO announcements (message, link, button_text, sort_order) VALUES (?,?,?,1)', ['Master health check-up packages starting at just ₹1,999', 'packages.php', 'View Packages']);
            q('INSERT INTO announcements (message, link, button_text, sort_order) VALUES (?,?,?,2)', ['Free health camps and awareness events – see what is coming up', 'events.php', 'See Events']);
        }
        if (!(int) fetch_val('SELECT COUNT(*) FROM health_packages WHERE show_until IS NOT NULL')) {
            $end = date('Y-m-d', strtotime('+30 days'));
            q('UPDATE health_packages SET show_until = ? WHERE is_active = 1 AND old_price > price ORDER BY sort_order, id LIMIT 2', [$end]);
        }

        // home sections
        $reg = [
            'offers'    => ['Special offers (coupon tickets)', 'Limited-time offers', 'Special Health Offers', 'Valid for a limited time only – book before the offer ends.', 'All Packages', 'packages.php'],
            'happening' => ["What's happening (upcoming events)", "What's Happening", 'Upcoming Events & Health Camps', 'Join our free camps, awareness drives and workshops.', 'All Events', 'events.php'],
        ];
        q('UPDATE home_sections SET sort_order = sort_order + 2 WHERE sort_order >= 10 AND skey NOT IN (\'offers\', \'happening\')');
        $order = ['offers' => 10, 'happening' => 11];
        foreach ($reg as $k => $r) {
            if (fetch_one('SELECT id FROM home_sections WHERE skey = ?', [$k])) continue;
            q('INSERT INTO home_sections (skey, label, eyebrow, title, subtitle, btn_text, btn_link, sort_order, is_active) VALUES (?,?,?,?,?,?,?,?,1)', [$k, $r[0], $r[1], $r[2], $r[3], $r[4], $r[5], $order[$k]]);
        }
        q("UPDATE home_sections SET is_active = 0 WHERE skey = 'events'");   // replaced by "happening" (switch back on in Admin > Home Sections if you prefer)
        q("INSERT INTO settings (skey, svalue) VALUES ('promo_suite_v1', '1') ON DUPLICATE KEY UPDATE svalue = '1'");
        if (function_exists('cache_clear')) cache_clear();
    } catch (Throwable $e) {
        if (defined('DEBUG') && DEBUG) echo '<pre>Promo upgrade failed: ' . htmlspecialchars($e->getMessage()) . '</pre>';
        error_log('[doctor-hub] promo suite upgrade failed: ' . $e->getMessage());
    }
}

/** Brand logo: the supplied logo becomes the site logo (header, footer, favicon, admin) unless one was already uploaded. Runs once. */
function brand_logo_upgrade(): void
{
    try {
        if (fetch_val("SELECT svalue FROM settings WHERE skey = 'brand_logo_v1'") === '1') return;
        if (is_file(__DIR__ . '/../uploads/branding/ima-logo.png') && trim((string) fetch_val("SELECT svalue FROM settings WHERE skey = 'logo'")) === '') {
            q("INSERT INTO settings (skey, svalue) VALUES ('logo', 'branding/ima-logo.png') ON DUPLICATE KEY UPDATE svalue = 'branding/ima-logo.png'");
        }
        q("INSERT INTO settings (skey, svalue) VALUES ('brand_logo_v1', '1') ON DUPLICATE KEY UPDATE svalue = '1'");
        if (function_exists('cache_clear')) cache_clear();
    } catch (Throwable $e) { error_log('[doctor-hub] brand logo upgrade failed: ' . $e->getMessage()); }
}
