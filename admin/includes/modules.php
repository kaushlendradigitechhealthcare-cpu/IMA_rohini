<?php
/**
 * Admin module definitions. Each module becomes a full list / add / edit / delete screen
 * (see admin/crud.php). Add a new array entry here to add a new module.
 */
if (!function_exists('f')) {
    function f(string $name, string $label, string $type = 'text', array $o = []): array
    {
        return ['name' => $name, 'label' => $label, 'type' => $type] + $o;
    }
}

$yes = ['default' => 1];

return [

/* ====================== COMMITTEE ====================== */
'members' => [
    'label' => 'Members', 'singular' => 'Member', 'table' => 'members', 'group' => 'Committee', 'icon' => 'users', 'slug_from' => 'name', 'view' => 'member/{slug}',
    'help'  => 'One profile per person. Give each person one or more positions (group + designation + term) – the same person can be e.g. a Co-Chairman and a Past President without a duplicate profile.',
    'order' => 'sort_order ASC, id ASC', 'search' => ['name', 'qualification', 'specialization', 'organization', 'city'],
    'select_extra' => "(SELECT GROUP_CONCAT(CONCAT(COALESCE(d.name, 'Member'), ' · ', g.name) ORDER BY g.sort_order SEPARATOR ',  ') FROM member_roles r JOIN member_groups g ON g.id = r.group_id LEFT JOIN designations d ON d.id = r.designation_id WHERE r.member_id = members.id) AS roles_txt",
    'filters' => ['g' => ['label' => 'All groups', 'table' => 'member_groups', 'sql' => 'id IN (SELECT member_id FROM member_roles WHERE group_id = ?)']],
    'list'  => [['image', 'Photo', 'img'], ['name', 'Name', 'text'], ['roles_txt', 'Positions', 'text'], ['is_featured', 'On home', 'toggle'], ['is_active', 'Active', 'toggle']],
    'fields' => [
        f('', 'Identity', 'heading'),
        f('name', 'Full name', 'text', ['required' => true, 'placeholder' => 'Dr. Full Name', 'max' => 190]),
        f('qualification', 'Qualification', 'text', ['placeholder' => 'MBBS, MS (Orthopaedics)']),
        f('specialization', 'Speciality', 'text'),
        f('organization', 'Hospital / organisation', 'text', ['max' => 190]),
        f('city', 'City', 'text', ['max' => 120]),
        f('image', 'Photo', 'image', ['width' => 700, 'help' => 'Portrait photo, 4:5 ratio works best (e.g. 600 × 750 px).']),
        f('', 'Positions held', 'heading'),
        f('roles', 'Positions', 'roles'),
        f('', 'Profile', 'heading'),
        f('bio', 'About / profile', 'rich', ['rows' => 7, 'help' => 'Shown on the member’s profile page. Leave empty to hide the section.']),
        f('message', 'Message (optional)', 'rich', ['rows' => 9, 'help' => 'A personal message, e.g. the Chairman’s message. Members with a message appear on the “Messages” page.']),
        f('', 'Contact details (optional – each is shown publicly only when filled)', 'heading'),
        f('phone', 'Phone', 'text', ['max' => 30]),
        f('email', 'Email', 'text', ['max' => 190]),
        f('whatsapp', 'WhatsApp number', 'whatsapp', ['help' => 'With country code, e.g. 919876543210.']),
        f('facebook', 'Facebook URL', 'text', ['max' => 500]), f('instagram', 'Instagram URL', 'text', ['max' => 500]),
        f('twitter', 'X (Twitter) URL', 'text', ['max' => 500]), f('linkedin', 'LinkedIn URL', 'text', ['max' => 500]),
        f('', 'Visibility', 'heading'),
        f('is_featured', 'Show on the home page “Our Committee” section', 'checkbox'),
        f('sort_order', 'Display order (lower = first)', 'number', ['default' => 0]),
        f('is_active', 'Active (visible on website)', 'checkbox', $yes),
    ],
],

'member_groups' => [
    'label' => 'Groups (pages)', 'singular' => 'Group', 'table' => 'member_groups', 'group' => 'Committee', 'icon' => 'layers', 'slug_from' => 'name', 'view' => 'team/{slug}',
    'help'  => 'Each group is its own page under “Our Team” (e.g. Directory Committee, Patrons, Past Presidents). Add it to the website menu from Menus.',
    'order' => 'sort_order ASC, id ASC', 'search' => ['name'],
    'select_extra' => '(SELECT COUNT(*) FROM member_roles r WHERE r.group_id = member_groups.id) AS member_count',
    'list'  => [['name', 'Group name', 'text'], ['layout', 'Layout', 'text'], ['member_count', 'Members', 'text'], ['sort_order', 'Order', 'text'], ['is_active', 'Active', 'toggle']],
    'delete_warn' => 'All position assignments in this group will be removed (the member profiles themselves stay).',
    'fields' => [
        f('name', 'Group name', 'text', ['required' => true, 'max' => 150, 'placeholder' => 'Directory Committee']),
        f('layout', 'Page layout', 'select', ['options' => ['org' => 'Organisation chart (one row per designation level)', 'grid' => 'Simple grid (all members)'], 'help' => 'Organisation chart suits committees: Chairman on top, then Co-Chairmen, then directors. Grid suits long lists such as past presidents.']),
        f('intro', 'Intro text', 'text', ['max' => 500, 'wide' => true, 'help' => 'Shown under the page title.']),
        f('show_term', 'Show term of office on cards (e.g. 2007-2008)', 'checkbox'),
        f('sort_order', 'Display order', 'number', ['default' => 0]),
        f('is_active', 'Active', 'checkbox', $yes),
    ],
],

'designations' => [
    'label' => 'Designations', 'singular' => 'Designation', 'table' => 'designations', 'group' => 'Committee', 'icon' => 'award',
    'help'  => 'Titles such as Chairman, Co-Chairman, Director Finance. Designations with the same level appear in the same row of an organisation chart (1 = top row).',
    'order' => 'tier ASC, sort_order ASC, name ASC', 'search' => ['name'],
    'select_extra' => '(SELECT COUNT(*) FROM member_roles r WHERE r.designation_id = designations.id) AS used',
    'list'  => [['name', 'Designation', 'text'], ['tier', 'Level', 'text'], ['used', 'Used by', 'text'], ['sort_order', 'Order', 'text']],
    'delete_warn' => 'Members holding this designation will keep their position but show no title.',
    'fields' => [
        f('name', 'Designation', 'text', ['required' => true, 'max' => 120, 'placeholder' => 'Director Finance']),
        f('tier', 'Level (1 = top row of the chart)', 'number', ['default' => 3, 'min' => 1, 'max' => 20, 'help' => 'Chairman = 1, Co-Chairman = 2, Directors = 3, Patron = 4, President = 5 …']),
        f('sort_order', 'Order within the level', 'number', ['default' => 0]),
    ],
],

/* ====================== WEBSITE STRUCTURE ====================== */
'menu_items' => [
    'label' => 'Menus', 'singular' => 'Menu item', 'table' => 'menu_items', 'group' => 'Website', 'icon' => 'list',
    'help'  => 'Everything in the header and footer navigation. Choose a parent to make a dropdown item. Links: use pages like “about.php”, “team/patrons”, “p/privacy-policy” or a full https:// address.',
    'order' => "location ASC, COALESCE(parent_id, id) ASC, parent_id IS NOT NULL, sort_order ASC, id ASC", 'search' => ['label', 'url'],
    'select_extra' => '(SELECT p.label FROM menu_items p WHERE p.id = menu_items.parent_id) AS parent_label',
    'filters' => ['loc' => ['label' => 'All menus', 'options' => ['header' => 'Header menu', 'footer' => 'Footer links'], 'col' => 'location']],
    'list'  => [['location', 'Menu', 'text'], ['label', 'Label', 'text'], ['parent_label', 'Under', 'text'], ['url', 'Link', 'text'], ['sort_order', 'Order', 'text'], ['is_active', 'Active', 'toggle']],
    'delete_warn' => 'Any dropdown items under it are deleted too.',
    'fields' => [
        f('location', 'Menu', 'select', ['options' => ['header' => 'Header (top navigation)', 'footer' => 'Footer (quick links)']]),
        f('parent_id', 'Parent item (for a dropdown)', 'ref', ['source' => ['table' => 'menu_items', 'label' => 'label', 'where' => "parent_id IS NULL AND location = 'header'"], 'empty' => '— Top level —', 'help' => 'Only header items can have a dropdown. Leave “Top level” for a normal link.']),
        f('label', 'Label', 'text', ['required' => true, 'max' => 80]),
        f('url', 'Link', 'text', ['required' => true, 'max' => 300, 'help' => 'Examples: about.php · doctors.php · team/directory-committee · p/privacy-policy · https://example.com']),
        f('open_new', 'Open in a new tab', 'checkbox'),
        f('sort_order', 'Display order', 'number', ['default' => 0]),
        f('is_active', 'Active', 'checkbox', $yes),
    ],
],

'pages' => [
    'label' => 'Pages', 'singular' => 'Page', 'table' => 'pages', 'group' => 'Website', 'icon' => 'file-text', 'slug_from' => 'title', 'view' => 'p/{slug}',
    'help'  => 'Create any extra page (Privacy Policy, Terms, Facilities…). It is published at /p/your-page and can be added to the menu from Menus.',
    'order' => 'title ASC', 'search' => ['title', 'subtitle'],
    'list'  => [['title', 'Title', 'text'], ['slug', 'Address', 'text'], ['updated_at', 'Updated', 'date'], ['is_active', 'Active', 'toggle']],
    'fields' => [
        f('title', 'Page title', 'text', ['required' => true, 'max' => 190]),
        f('subtitle', 'Sub-title (under the banner)', 'text', ['max' => 300, 'wide' => true]),
        f('content', 'Content', 'rich', ['rows' => 16, 'max' => 200000, 'help' => 'Use the toolbar for headings, bold, lists and links. A blank line starts a new paragraph.']),
        f('image', 'Top image (optional)', 'image', ['width' => 1400]),
        f('meta_description', 'SEO description (optional)', 'text', ['max' => 300, 'wide' => true]),
        f('is_active', 'Published', 'checkbox', $yes),
    ],
],

'home_sections' => [
    'label' => 'Home Sections', 'singular' => 'Section', 'table' => 'home_sections', 'group' => 'Website', 'icon' => 'sliders', 'no_add' => true, 'no_delete' => true,
    'help'  => 'Control the home page: turn sections on/off, change their order (lower = higher on the page) and edit their headings and buttons. Content inside sections comes from its own menu (e.g. Doctors → pinned, Hero Banners).',
    'order' => 'sort_order ASC, id ASC', 'search' => ['label', 'title'],
    'list'  => [['label', 'Section', 'text'], ['title', 'Heading', 'text'], ['btn_text', 'Button', 'text'], ['sort_order', 'Order', 'text'], ['is_active', 'Visible', 'toggle']],
    'fields' => [
        f('label', 'Section', 'static'),
        f('eyebrow', 'Small label above the heading', 'text', ['max' => 80]),
        f('title', 'Heading', 'text', ['max' => 190]),
        f('subtitle', 'Sub-text', 'text', ['max' => 400, 'wide' => true]),
        f('btn_text', 'Button text', 'text', ['max' => 60, 'help' => 'The button is shown only when both text and link are filled.']),
        f('btn_link', 'Button link', 'text', ['max' => 300]),
        f('sort_order', 'Display order', 'number', ['default' => 0]),
        f('is_active', 'Visible on home page', 'checkbox', $yes),
    ],
],

/* ====================== HOME PAGE CONTENT ====================== */
'banners' => [
    'label' => 'Hero Banners', 'singular' => 'Banner', 'table' => 'banners', 'group' => 'Home Page',
    'help'  => 'Slides of the home-page hero. Each slide is a PICTURE or a VIDEO (upload an MP4/WebM, or paste a YouTube / .mp4 link). A slide is clickable (and shows a button) only when you add a Link.',
    'order' => 'sort_order ASC, id DESC', 'search' => ['title'],
    'list'  => [['image', 'Image / poster', 'img'], ['media_type', 'Type', 'text'], ['title', 'Title', 'text'], ['link', 'Link', 'link'], ['sort_order', 'Order', 'text'], ['is_active', 'Active', 'toggle']],
    'fields' => [
        f('title', 'Title (for your reference)', 'text', ['required' => true]),
        f('media_type', 'Slide type', 'select', ['options' => ['image' => 'Picture', 'video' => 'Video'], 'help' => 'Picture: fill “Banner image”. Video: fill “Video file” or “Video link”; the image then becomes the poster shown before the video plays.']),
        f('image', 'Banner image / video poster', 'image', ['width' => 1600, 'help' => 'Picture slides: required. Video slides: optional poster. Recommended 1200 × 1050 px (same shape as the hero frame). JPG / PNG / WEBP, max 5 MB.']),
        f('video_file', 'Video file (MP4 / WebM)', 'video', ['help' => 'Upload a short silent-friendly clip (10–30 s, H.264 MP4, under 40 MB). It plays muted and loops automatically; visitors can unmute.']),
        f('video_url', 'OR video link', 'text', ['max' => 500, 'help' => 'YouTube link (opens with a play button) or a direct .mp4 / .webm link. Used only when no video file is uploaded.']),
        f('alt', 'Alt text', 'text', ['help' => 'Describe the picture / video – good for SEO and accessibility.']),
        f('link', 'Link URL (optional)', 'text', ['help' => 'Add a link to make the slide clickable and show the button. Leave empty to show only the media.']),
        f('button_text', 'Button text', 'text', ['help' => 'Shown only when a link is added. Default: “Learn More”.']),
        f('sort_order', 'Display order', 'number', ['default' => 0]),
        f('is_active', 'Active', 'checkbox', $yes),
    ],
],

'announcements' => [
    'label' => 'Announcement Bar', 'singular' => 'Announcement', 'table' => 'announcements', 'group' => 'Home Page', 'icon' => 'sparkles',
    'help'  => 'A slim bar above the header on every page: one short line plus an optional button. With several announcements they rotate every 5 seconds. Use the start / end dates to schedule them; visitors can close the bar with the ✕.',
    'order' => 'sort_order ASC, id DESC', 'search' => ['message'],
    'list'  => [['message', 'Message', 'text'], ['link', 'Link', 'link'], ['show_from', 'Show from', 'date'], ['show_until', 'Show until', 'date'], ['sort_order', 'Order', 'text'], ['is_active', 'Active', 'toggle']],
    'fields' => [
        f('message', 'Message (one short line)', 'text', ['required' => true, 'max' => 255, 'wide' => true, 'placeholder' => 'Free Heart Check-up Camp on 10 Nov – register now']),
        f('link', 'Link (optional)', 'text', ['help' => 'When filled, a button is shown after the message.']),
        f('button_text', 'Button text', 'text', ['max' => 60, 'help' => 'Default: “Learn More”.']),
        f('sort_order', 'Display order', 'number', ['default' => 0]),
        f('show_from', 'Start date', 'date', ['help' => 'Shown from this day (included). Empty = starts immediately.']),
        f('show_until', 'End date', 'date', ['help' => 'Hidden after this day (included). Empty = no end date.']),
        f('is_active', 'Active', 'checkbox', $yes),
    ],
],

'ads' => [
    'label' => 'Advertisements', 'singular' => 'Advertisement', 'table' => 'ads', 'group' => 'Home Page',
    'help'  => 'Shown as a wide, auto-sliding banner strip on the home page (and as a small floating card on the other pages – visitors can close it with the ✕ that appears on hover). Add a link to make it clickable and show a button; with several ads they rotate automatically.',
    'order' => 'sort_order ASC, id DESC', 'search' => ['title'],
    'list'  => [['image', 'Image', 'img'], ['title', 'Title', 'text'], ['show_from', 'Show from', 'date'], ['show_until', 'Show until', 'date'], ['is_active', 'Active', 'toggle']],
    'fields' => [
        f('title', 'Title (for your reference)', 'text', ['required' => true]),
        f('image', 'Advertisement image', 'image', ['required' => true, 'width' => 1920, 'help' => 'Wide banner, recommended 1920 × 600 px (about 3:1). The same image is also used for the small floating card, so keep the important part in the centre.']),
        f('alt', 'Image alt text'),
        f('link', 'Link URL (optional)', 'text', ['help' => 'When filled, the image becomes clickable and a button appears automatically.']),
        f('button_text', 'Button text', 'text', ['help' => 'Default: “Learn More”.']),
        f('sort_order', 'Display order', 'number', ['default' => 0]),
        f('show_from', 'Start date', 'date', ['help' => 'The ad appears from this day (included). Leave empty = starts immediately.']),
        f('show_until', 'End date', 'date', ['help' => 'The ad stops after this day (included). Leave empty = no end date.']),
        f('is_active', 'Active', 'checkbox', $yes),
    ],
],

'facilities' => [
    'label' => 'Facilities', 'singular' => 'Facility', 'table' => 'facilities', 'group' => 'Home Page', 'icon' => 'building',
    'help'  => 'The “Advanced Facilities” home section. Facilities WITH a photo are shown as large photo cards (first 4); facilities without a photo are shown as icon tiles below them (first 4).',
    'order' => 'sort_order ASC, id ASC', 'search' => ['title', 'description'],
    'list'  => [['image', 'Photo', 'img'], ['title', 'Facility', 'text'], ['description', 'Description', 'text'], ['sort_order', 'Order', 'text'], ['is_active', 'Active', 'toggle']],
    'fields' => [
        f('title', 'Facility name', 'text', ['required' => true, 'max' => 150, 'placeholder' => 'MRI & CT Scan']),
        f('description', 'Short description', 'textarea', ['rows' => 2, 'max' => 400]),
        f('image', 'Photo (optional)', 'image', ['width' => 1000, 'help' => 'Landscape photo, 3:2 ratio works best (e.g. 900 × 600 px). Leave empty to show an icon tile instead.']),
        f('icon', 'Icon (used when there is no photo)', 'select', ['options' => ['scan' => 'Scanner / imaging', 'flask' => 'Laboratory', 'droplet' => 'Blood / samples', 'activity' => 'ICU / monitoring', 'shield-check' => 'Safety / operation theatre', 'ambulance' => 'Ambulance / emergency', 'pill' => 'Pharmacy', 'bed' => 'Beds / wards', 'stethoscope' => 'Consultation', 'heart-pulse' => 'Cardiac care']]),
        f('link', 'Link (optional)', 'text', ['help' => 'Makes the card clickable, e.g. gallery.php or doctors.php?q=cardiology']),
        f('sort_order', 'Display order', 'number', ['default' => 0]),
        f('is_active', 'Active', 'checkbox', $yes),
    ],
],

'health_packages' => [
    'label' => 'Health Packages', 'singular' => 'Package', 'table' => 'health_packages', 'group' => 'Home Page', 'icon' => 'heart',
    'help'  => 'Preventive check-up and screening plans shown on the home page and on the Health Packages page (packages.php). “Book Package” opens the appointment form with the package name already filled in.',
    'order' => 'sort_order ASC, id ASC', 'search' => ['name', 'tagline'],
    'list'  => [['name', 'Package', 'text'], ['price', 'Price (₹)', 'text'], ['badge', 'Badge', 'text'], ['show_until', 'Offer till', 'date'], ['sort_order', 'Order', 'text'], ['is_active', 'Active', 'toggle']],
    'fields' => [
        f('name', 'Package name', 'text', ['required' => true, 'max' => 150, 'placeholder' => 'Heart Care Package']),
        f('tagline', 'One-line description', 'text', ['max' => 220, 'wide' => true]),
        f('price', 'Price (₹)', 'number', ['required' => true, 'default' => 0, 'min' => 0]),
        f('old_price', 'Old / MRP price (₹) – optional', 'number', ['min' => 0, 'help' => 'When higher than the price, a strike-through price and the saving are shown.']),
        f('includes', 'What is included', 'textarea', ['rows' => 7, 'wide' => true, 'help' => 'One test / service per line. The first 5 are shown on the card, the rest as “+ more”.']),
        f('badge', 'Badge (optional)', 'text', ['max' => 40, 'placeholder' => 'Most Popular']),
        f('icon', 'Icon', 'select', ['options' => ['heart' => 'Heart', 'heart-pulse' => 'Heart pulse', 'droplet' => 'Blood / sugar', 'users' => 'Family / women', 'shield-check' => 'Shield', 'activity' => 'Activity', 'stethoscope' => 'Stethoscope']]),
        f('sort_order', 'Display order', 'number', ['default' => 0]),
        f('show_from', 'Special offer – start date (optional)', 'date', ['help' => 'To feature this package as a coupon ticket in the “Special Health Offers” section, fill the “Offer valid till” date below. The package itself always stays on the Packages page.']),
        f('show_until', 'Special offer – valid till', 'date', ['help' => 'Last day of the offer (included). Empty = not shown as a special offer.']),
        f('is_active', 'Active', 'checkbox', $yes),
    ],
],

'insurance_partners' => [
    'label' => 'Insurance Partners', 'singular' => 'Partner', 'table' => 'insurance_partners', 'group' => 'Home Page', 'icon' => 'shield',
    'help'  => 'Insurance companies, TPAs and schemes shown in “Insurance & Cashless Treatment”. Upload a logo, or leave it empty to show the name as a neat text tile. Only list partners that really accept cashless claims at your hospital.',
    'order' => 'sort_order ASC, id ASC', 'search' => ['name'],
    'list'  => [['logo', 'Logo', 'img'], ['name', 'Name', 'text'], ['kind', 'Type', 'text'], ['sort_order', 'Order', 'text'], ['is_active', 'Active', 'toggle']],
    'fields' => [
        f('name', 'Name', 'text', ['required' => true, 'max' => 150]),
        f('kind', 'Type', 'select', ['options' => ['insurer' => 'Insurance company', 'tpa' => 'TPA', 'government' => 'Government scheme', 'corporate' => 'Corporate tie-up']]),
        f('logo', 'Logo (optional)', 'image', ['width' => 600, 'folder' => 'insurance', 'help' => 'PNG with a transparent or white background, about 300 × 120 px.']),
        f('link', 'Website (optional)', 'text', ['max' => 300]),
        f('sort_order', 'Display order', 'number', ['default' => 0]),
        f('is_active', 'Active', 'checkbox', $yes),
    ],
],

'doctors' => [
    'label' => 'Doctors', 'singular' => 'Doctor', 'table' => 'doctors', 'group' => 'Doctors', 'icon' => 'heart', 'view' => 'doctor/{slug}', 'slug_from' => 'name',
    'help'  => 'Add, edit and pin doctors. Pinned doctors appear in the home page slider. Tip: for 2000 doctors use Import CSV.',
    'order' => 'name ASC', 'search' => ['name', 'dmc_reg_no', 'designation', 'location', 'expertise', 'spouse_name'],
    'list'  => [['image', 'Photo', 'img'], ['name', 'Name', 'text'], ['dmc_reg_no', 'DMC No.', 'text'], ['designation', 'Designation', 'text'], ['location', 'Hospital', 'text'], ['phone', 'Phone', 'text'], ['is_pinned', 'Pinned', 'toggle'], ['is_active', 'Active', 'toggle']],
    'fields' => [
        f('', 'Doctor details', 'heading'),
        f('name', 'Dr. Name', 'text', ['required' => true, 'placeholder' => 'Dr. Full Name']),
        f('dmc_reg_no', 'DMC Registration No.', 'text', ['required' => true, 'max' => 60, 'placeholder' => 'DMC-12345']),
        f('specialties', 'Department / Speciality', 'many', [
            'required' => true,
            'pivot' => ['table' => 'doctor_specialties', 'fk' => 'doctor_id', 'rel' => 'specialty_id'],
            'source' => ['table' => 'specialties', 'label' => 'name'],
            'quick_add' => true,
            'help' => 'Pick one or more. Missing one? Type it in the box and add it. Used for search & filters.',
        ]),
        f('qualifications', 'Degree', 'text', ['placeholder' => 'MBBS, MD, DM (Cardiology)', 'max' => 500]),
        f('phone', 'Phone No.', 'text', ['required' => true, 'placeholder' => '+91 98765 43210', 'max' => 30, 'help' => 'Used for the Call button on the website.']),
        f('location', 'Hospital / Clinic', 'text', ['required' => true, 'help' => 'Used by the Hospital filter on the Doctors page. Keep the spelling identical for doctors of the same hospital.']),
        f('designation', 'Designation', 'text', ['placeholder' => 'Senior Consultant, Cardiology']),
        f('address', 'Address', 'textarea', ['rows' => 3, 'max' => 500, 'wide' => true, 'help' => 'Hospital / clinic address. Shown on the profile page under “Consultation”.']),
        f('image', 'Doctor Photo – Upload from computer', 'image', ['width' => 700, 'help' => 'Choose a file from your computer (JPG / PNG / WEBP, square works best, min 400 × 400 px). Or use a Google Drive link below – if both are given, the uploaded photo is used.']),
        f('photo_url', 'OR Doctor Photo – Google Drive link', 'text', ['max' => 500, 'wide' => true, 'placeholder' => 'https://drive.google.com/file/d/…/view?usp=sharing', 'help' => 'Paste the share link. In Google Drive set sharing to “Anyone with the link – Viewer”, otherwise the photo will not show.']),
        f('experience_years', 'Experience (years)', 'number', ['default' => 0]),
        f('expertise', 'Areas of expertise', 'text', ['help' => 'Separate with | or comma. Example: Heart Failure | Angioplasty | Pacemaker', 'max' => 1000]),

        f('', 'Spouse details (optional)', 'heading'),
        f('spouse_name', 'Spouse Name', 'text', ['max' => 190, 'placeholder' => 'Dr. Full Name']),
        f('spouse_speciality', 'Spouse Department / Speciality', 'text', ['max' => 190]),
        f('spouse_dmc_reg_no', 'Spouse DMC Registration No.', 'text', ['max' => 60]),
        f('spouse_phone', 'Spouse Phone No.', 'text', ['max' => 30, 'help' => 'Kept in the admin panel only – never shown on the website.']),
        f('spouse_address', 'Spouse Address', 'textarea', ['rows' => 3, 'max' => 500, 'wide' => true, 'help' => 'Kept in the admin panel only – never shown on the website.']),
        f('spouse_image', 'Spouse Photo – Upload from computer', 'image', ['width' => 700, 'folder' => 'doctors', 'help' => 'Choose a file from your computer. If a Google Drive link is also given below, the uploaded photo is used.']),
        f('spouse_photo_url', 'OR Spouse Photo – Google Drive link', 'text', ['max' => 500, 'wide' => true, 'placeholder' => 'https://drive.google.com/file/d/…/view?usp=sharing', 'help' => 'Sharing must be “Anyone with the link – Viewer”.']),
        f('show_spouse', 'Show spouse on the doctor’s public profile (name, speciality, DMC no. and photo only)', 'checkbox'),

        f('', 'Profile page content', 'heading'),
        f('about', 'About / biography', 'textarea', ['rows' => 6, 'help' => 'Blank line = new paragraph.']),
        f('education', 'Education & training', 'textarea', ['rows' => 4, 'help' => 'One item per line.']),
        f('work_experience', 'Work experience', 'textarea', ['rows' => 4, 'help' => 'One item per line.']),
        f('treatments', 'Treatments & procedures', 'textarea', ['rows' => 4, 'help' => 'One item per line.']),
        f('awards', 'Awards & recognitions', 'textarea', ['rows' => 3, 'help' => 'One item per line.']),
        f('memberships', 'Professional memberships', 'textarea', ['rows' => 3, 'help' => 'One item per line.']),
        f('languages', 'Languages spoken', 'text', ['placeholder' => 'English, Hindi']),
        f('opd_timings', 'OPD timings', 'textarea', ['rows' => 3, 'help' => 'One per line. Example: Mon - Fri : 10:00 AM - 2:00 PM']),
        f('', 'Contact (appointments are sent ONLY to the doctor’s WhatsApp)', 'heading'),
        f('phone', 'Phone (for the Call button)', 'text', ['placeholder' => '+91 98765 43210']),
        f('whatsapp', 'Doctor’s WhatsApp number', 'whatsapp', ['help' => 'With country code, e.g. 919876543210 (10-digit numbers get 91 added automatically).']),
        f('email', 'Email', 'text'),
        f('', 'Social media (shown on the profile; hospital links are used when empty)', 'heading'),
        f('facebook', 'Facebook URL'), f('instagram', 'Instagram URL'), f('twitter', 'X (Twitter) URL'), f('linkedin', 'LinkedIn URL'), f('youtube', 'YouTube URL'),
        f('', 'Visibility', 'heading'),
        f('is_pinned', 'Pin to home page slider', 'checkbox'),
        f('pin_order', 'Pin order (lower = first)', 'number', ['default' => 0]),
        f('is_active', 'Active (visible on website)', 'checkbox', $yes),
    ],
],

'specialties' => [
    'label' => 'Specialities', 'singular' => 'Speciality', 'table' => 'specialties', 'group' => 'Doctors', 'icon' => 'activity', 'slug_from' => 'name',
    'help'  => 'Specialities power the filters and the home page “Centers of Excellence” cards (tick “Icon row” to show one there). Add Related keywords so a search like “cancer” also finds Oncology, Liver Cancer etc.',
    'order' => 'name ASC', 'search' => ['name', 'keywords'],
    'list'  => [['image', 'Icon', 'img'], ['name', 'Speciality', 'text'], ['keywords', 'Related keywords', 'text'], ['is_featured', 'Icon row', 'toggle']],
    'fields' => [
        f('name', 'Speciality name', 'text', ['required' => true]),
        f('keywords', 'Related search keywords', 'text', ['max' => 600, 'help' => 'Comma separated. Example for Medical Oncology: cancer, oncology, chemotherapy, tumor, liver cancer']),
        f('tagline', 'Short tagline (home page card)', 'text', ['max' => 160, 'placeholder' => 'Heart Care', 'help' => 'Shown under the name on the “Centers of Excellence” cards.']),
        f('image', 'Icon image (optional)', 'image', ['width' => 300, 'help' => 'Optional. Shown in the round icon row on the Doctors page (square image, e.g. 300 × 300). Without an image a neutral medical icon is shown.']),
        f('is_featured', 'Show in the icon row (first 8 are shown)', 'checkbox'),
        f('sort_order', 'Icon row order', 'number', ['default' => 0]),
    ],
],

'gallery' => [
    'label' => 'Gallery', 'singular' => 'Photo', 'table' => 'gallery', 'group' => 'Media',
    'help'  => 'Gallery photos. Pinned photos appear in the home page slider. Use “Bulk upload” to add many photos at once.',
    'order' => 'sort_order ASC, id DESC', 'search' => ['title', 'alt'],
    'list'  => [['image', 'Photo', 'img'], ['alt', 'Alt text', 'text'], ['is_pinned', 'Pinned', 'toggle'], ['is_active', 'Active', 'toggle']],
    'fields' => [
        f('image', 'Image', 'image', ['required' => true, 'width' => 1600]),
        f('alt', 'Alt text', 'text', ['required' => true, 'help' => 'Short description of the photo (SEO + accessibility).']),
        f('title', 'Title (optional)'),
        f('is_pinned', 'Pin to home page slider', 'checkbox'),
        f('sort_order', 'Display order', 'number', ['default' => 0]),
        f('is_active', 'Active', 'checkbox', $yes),
    ],
    'extra_buttons' => [['gallery-bulk.php', 'Bulk upload']],
],

'videos' => [
    'label' => 'Videos', 'singular' => 'Video', 'table' => 'videos', 'group' => 'Media',
    'help'  => 'YouTube videos. Pinned videos appear in the home page slider.',
    'order' => 'sort_order ASC, id DESC', 'search' => ['title'],
    'list'  => [['title', 'Title', 'text'], ['youtube_url', 'YouTube link', 'link'], ['is_pinned', 'Pinned', 'toggle'], ['is_active', 'Active', 'toggle']],
    'fields' => [
        f('title', 'Video title', 'text', ['required' => true]),
        f('youtube_url', 'YouTube URL', 'text', ['required' => true, 'help' => 'Paste any YouTube link, e.g. https://www.youtube.com/watch?v=XXXXXXXXXXX']),
        f('thumbnail', 'Custom thumbnail (optional)', 'image', ['width' => 960, 'help' => 'If empty, the YouTube thumbnail is used.']),
        f('is_pinned', 'Pin to home page slider', 'checkbox'),
        f('sort_order', 'Display order', 'number', ['default' => 0]),
        f('is_active', 'Active', 'checkbox', $yes),
    ],
],

'testimonials' => [
    'label' => 'Testimonials', 'singular' => 'Testimonial', 'table' => 'testimonials', 'group' => 'Home Page',
    'order' => 'sort_order ASC, id DESC', 'search' => ['name', 'message'],
    'list'  => [['name', 'Name', 'text'], ['subtitle', 'Subtitle', 'text'], ['rating', 'Rating', 'text'], ['is_active', 'Active', 'toggle']],
    'fields' => [
        f('name', 'Patient name', 'text', ['required' => true]),
        f('subtitle', 'Subtitle', 'text', ['placeholder' => 'Cardiology patient']),
        f('message', 'Testimonial', 'textarea', ['required' => true, 'rows' => 5]),
        f('image', 'Photo (optional)', 'image', ['width' => 300]),
        f('rating', 'Rating (1–5)', 'number', ['default' => 5, 'min' => 1, 'max' => 5]),
        f('sort_order', 'Display order', 'number', ['default' => 0]),
        f('is_active', 'Active', 'checkbox', $yes),
    ],
],

'blogs' => [
    'label' => 'Blogs', 'singular' => 'Blog', 'table' => 'blogs', 'group' => 'Content', 'slug_from' => 'title',
    'help'  => 'The home page shows the latest 4 active blogs automatically.',
    'order' => 'created_at DESC', 'search' => ['title', 'author'],
    'list'  => [['image', 'Image', 'img'], ['title', 'Title', 'text'], ['author', 'Author', 'text'], ['created_at', 'Date', 'date'], ['is_active', 'Active', 'toggle']],
    'fields' => [
        f('title', 'Title', 'text', ['required' => true, 'max' => 220]),
        f('excerpt', 'Short summary', 'textarea', ['rows' => 2, 'max' => 400]),
        f('content', 'Article content', 'rich', ['rows' => 14, 'help' => 'Blank line = new paragraph. Use the toolbar for headings, bold, lists and links.', 'max' => 60000]),
        f('image', 'Featured image', 'image', ['width' => 1200]),
        f('author', 'Author'),
        f('is_active', 'Published', 'checkbox', $yes),
    ],
],

'events' => [
    'label' => 'Events', 'singular' => 'Event', 'table' => 'events', 'group' => 'Content',
    'help'  => 'Event banners. Tick “Show as popup” to pin one event banner as the popup on the home page.',
    'order' => 'event_date DESC, id DESC', 'search' => ['title', 'location'],
    'list'  => [['image', 'Banner', 'img'], ['title', 'Title', 'text'], ['event_date', 'Date', 'date'], ['is_popup', 'Popup', 'toggle'], ['show_from', 'Popup from', 'date'], ['show_until', 'Popup until', 'date'], ['is_active', 'Active', 'toggle']],
    'fields' => [
        f('title', 'Event title', 'text', ['required' => true]),
        f('image', 'Event banner image', 'image', ['required' => true, 'width' => 1400]),
        f('alt', 'Alt text'),
        f('event_date', 'Event date', 'date'),
        f('location', 'Location'),
        f('description', 'Description', 'textarea', ['rows' => 4]),
        f('link', 'Link (optional)', 'text', ['help' => 'The popup and the card link here. Empty = Events page.']),
        f('is_popup', 'Show as popup on home page (the latest ticked event is shown)', 'checkbox'),
        f('show_from', 'Popup start date', 'date', ['help' => 'Popup appears from this day (included). Leave empty = starts immediately.']),
        f('show_until', 'Popup end date', 'date', ['help' => 'Popup stops after this day (included). Leave empty = no end date.']),
        f('is_active', 'Active', 'checkbox', $yes),
    ],
],

'popups' => [
    'label' => 'Promo Popup', 'singular' => 'Popup', 'table' => 'popups', 'group' => 'Home Page',
    'help'  => 'Popup card shown on the home page after the timer. Add a link to make the image clickable and show the button. Only the latest active popup is shown (once per visit).',
    'order' => 'id DESC', 'search' => ['title'],
    'list'  => [['image', 'Image', 'img'], ['title', 'Title', 'text'], ['delay_seconds', 'Timer (sec)', 'text'], ['show_from', 'Show from', 'date'], ['show_until', 'Show until', 'date'], ['is_active', 'Active', 'toggle']],
    'fields' => [
        f('image', 'Popup image', 'image', ['required' => true, 'width' => 1000]),
        f('title', 'Title (optional)'),
        f('description', 'Description (optional)', 'textarea', ['rows' => 2, 'max' => 500]),
        f('link', 'Link URL (optional)', 'text', ['help' => 'Image becomes clickable and the button is shown only if a link is added.']),
        f('button_text', 'Button text', 'text', ['help' => 'Default: “Learn More”.']),
        f('delay_seconds', 'Show after (seconds)', 'number', ['default' => 5, 'min' => 0, 'max' => 600]),
        f('show_from', 'Start date', 'date', ['help' => 'Popup appears from this day (included). Leave empty = starts immediately.']),
        f('show_until', 'End date', 'date', ['help' => 'Popup stops after this day (included). Leave empty = no end date.']),
        f('is_active', 'Active', 'checkbox', $yes),
    ],
],

'about_sections' => [
    'label' => 'About Page Blocks', 'singular' => 'Block', 'table' => 'about_sections', 'group' => 'Content',
    'help'  => 'Core values, “Why choose us” cards and milestones shown on the About page. (Story, mission, vision and numbers are in Settings.)',
    'order' => 'section_type, sort_order, id', 'search' => ['title'],
    'list'  => [['section_type', 'Type', 'text'], ['title', 'Title', 'text'], ['sort_order', 'Order', 'text'], ['is_active', 'Active', 'toggle']],
    'fields' => [
        f('section_type', 'Block type', 'select', ['options' => ['value' => 'Core value', 'why' => 'Why choose us', 'milestone' => 'Milestone (title = year)']]),
        f('title', 'Title', 'text', ['required' => true]),
        f('content', 'Text', 'textarea', ['rows' => 3]),
        f('sort_order', 'Display order', 'number', ['default' => 0]),
        f('is_active', 'Active', 'checkbox', $yes),
    ],
],

'bot_faqs' => [
    'label' => 'Chat-bot Answers', 'singular' => 'Answer', 'table' => 'bot_faqs', 'group' => 'Content',
    'help'  => 'The website chat bot replies using these. Add comma-separated keywords the visitor might type.',
    'order' => 'id DESC', 'search' => ['question', 'keywords'],
    'list'  => [['question', 'Topic', 'text'], ['keywords', 'Keywords', 'text'], ['is_active', 'Active', 'toggle']],
    'fields' => [
        f('question', 'Topic (for your reference)', 'text', ['required' => true]),
        f('keywords', 'Keywords (comma separated)', 'text', ['required' => true, 'placeholder' => 'timing, hours, open']),
        f('answer', 'Bot answer', 'textarea', ['required' => true, 'rows' => 4, 'help' => 'Simple HTML allowed, e.g. <a href="doctors.php">Our Doctors</a>', 'raw' => true]),
        f('is_active', 'Active', 'checkbox', $yes),
    ],
],

];
