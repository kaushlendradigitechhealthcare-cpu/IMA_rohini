# DoctorHub – dynamic multi-doctor / association website (PHP + MySQL + SCSS + JS, XAMPP)

Purple (primary) + orchid (secondary) + gold (accent) design. Every page, menu, heading and list is managed from the admin panel.

## Install (XAMPP)
1. Copy this folder to `C:\xampp\htdocs\doctor-hub`.
2. Start Apache + MySQL, open phpMyAdmin → Import `database/schema.sql` (creates DB `doctor_hub` with demo data).
   **Already running the previous version?** Import `database/upgrade.sql` instead (run it ONCE – it rebuilds the committee tables and copies the Chairman's message into the new Members module).
3. Check `config.php` (default XAMPP: user `root`, empty password).
4. Website: http://localhost/doctor-hub/  Admin: http://localhost/doctor-hub/admin/
   Login `admin@example.com` / `Admin@123` – change it in **My Account** immediately.
5. Enable `mod_rewrite` (default in XAMPP; `AllowOverride All` for htdocs) for the pretty URLs `/doctor/name`, `/team/group`, `/member/name`, `/p/page`. PHP extensions: pdo_mysql, gd, mbstring, fileinfo.

## What is managed in the admin
| Admin menu | Controls |
|---|---|
| Committee → Members | Every person: photo, qualification, speciality, organisation, bio, message, contact/social, and **several positions** (group + designation + term). |
| Committee → Groups | The team pages (Directory Committee, Patrons, Past Presidents… add as many as you like), layout (org chart / grid), intro, show-term. Public URL `/team/<slug>`. |
| Committee → Designations | Chairman, Co-Chairman, Director Finance… with a *level* (same level = same row of the org chart). |
| Website → Menus | Header + footer links, dropdowns, order, new-tab. |
| Website → Pages | Any extra page at `/p/<slug>` (rich-text editor). |
| Website → Home Sections | Order, visibility, headings and buttons of every home section. |
| Home Page / Doctors / Media / Content | Banners, ads, popups, testimonials, doctors, specialities, gallery, videos, blogs, events, About blocks, chat-bot answers. |
| Site → Page Texts | Every heading / button / message used on the public pages. |
| Site → Site Settings | Name, logo, contact, social, About story, stats, behaviour. |

## 2000 doctors
Admin → Doctors → Import (CSV) (sample file included). Listing shows 20 cards per page, indexed queries, lazy images.

## Edit styles
`npm install` then `npm run build` (or `npm run watch`). Sources: `assets/scss`, `admin/assets/admin.scss`. Compiled CSS is already included. Fonts (Plus Jakarta Sans, Playfair Display) are self-hosted.

## Make another text editable
Add a line to `includes/texts.php` and use `t('your_key')` in the template.


## Home page redesign (modern home v1)
- The database upgrades itself on the first page load (no SQL import needed) – it adds the tables Facilities, Health Packages and Insurance Partners, and re-orders the home sections.
- Manage everything in Admin: Home Page → Home Sections (order/visibility/headings), Facilities, Health Packages, Insurance Partners, Hero Banners, Advertisements, FAQs/steps/locations/legal links in Site Settings.
- Hero title: wrap words in `*asterisks*` to highlight them. Menu item URL `@departments` shows the dynamic Departments dropdown.
- Search, "Why us", Videos and Events sections are hidden by default (re-enable in Home Sections).
- Styles: edit `assets/scss/modern.scss`, then `npm install && npm run build`.

### Inner pages
- Every inner page has a photo banner (Site Settings → `page_hero_image`, falls back to the About image), plus quick-help cards and a Book Appointment banner above the footer (`includes/page_extras.php`).
- Home sections (facilities, gallery, insurance, FAQ, steps, packages, testimonials, blog) are reused on About, Doctors, Packages, Contact, Gallery, Events, Videos and Blog with `home_part('key')`; their text and items are managed in the same admin screens.

- Home hero (design Option A): the hospital photo is set in Site Settings → Home hero photo; Hero Banners rotate after it.


## Hero with pictures AND videos
- Admin → Home Page → **Hero Banners**: choose *Slide type* = Picture or Video. For video upload an MP4/WebM (≤ 40 MB, 10–30 s works best) or paste a YouTube / direct .mp4 link; the image field then acts as the poster.
- The hospital photo (Site Settings → Home hero photo) is always the first slide; banners follow. Uploaded videos play muted, advance to the next slide when finished, and have pause / mute buttons. YouTube slides show a play button (the player loads only when clicked).
- The database upgrades itself on first page load (or import `database/upgrade-hero-video.sql`). A sample video slide is added – delete or replace it.
- Videos and Events sections of the home page are switched on (Admin → Home Sections to hide).
- Large uploads: in XAMPP set `upload_max_filesize` and `post_max_size` in php.ini (≥ 48M / 52M).


## Show-from / show-until dates (event popup, promo popup, advertisements)
- Admin → Events, Promo Popup and Advertisements now have **Start date** and **End date** fields. Both days are included; empty = no limit. The end date cannot be before the start date.
- The item is shown on the website only while today's date (India time) is inside that window. Outside the window it is simply not shown (nothing is deleted).
- The database upgrades itself on the first page load (or import `database/upgrade-popup-dates.sql` once).


## Promotions (announcement bar, popup countdown, event cards, offer tickets)
- **Announcement bar** – Admin → Home Page → *Announcement Bar*. One short line + optional button above the header on every page; several rotate; start/end dates; visitors can close it.
- **Event popup** – Admin → Content → Events → tick *Show as popup*. Shows image, live countdown, date and venue, *View Event Details* and *Maybe later*. Use the popup start/end dates to schedule it.
- **What's happening** (home section) – upcoming events as cards with date chip and "In N days" tag. Past events disappear automatically. (The older plain *Events* home section is switched off; re-enable it in Home Sections if you prefer.)
- **Special offers** (home section) – a health package becomes a coupon ticket when you fill *Special offer – valid till* in Admin → Health Packages. It disappears after that date (the package stays on the Packages page).
- Styles are in `assets/css/promo.css` (plain CSS, no build step). The database upgrades itself on the first page load, or import `database/upgrade-promo-suite.sql` once.
