<?php
require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/layout.php';
require_perm('settings', 'view');
$canEdit = admin_can('settings', 'edit');

if (!function_exists('f')) { function f($n, $l, $t = 'text', $o = []) { return ['name' => $n, 'label' => $l, 'type' => $t] + $o; } }

$fields = [
    f('', 'General', 'heading'),
    f('site_name', 'Hospital / site name'), f('tagline', 'Tagline'),
    f('logo', 'Logo (optional – name is shown if empty)', 'image', ['width' => 500]),
    f('meta_description', 'Default SEO description', 'textarea', ['rows' => 2]),
    f('', 'Contact', 'heading'),
    f('phone', 'Phone (Call button)'), f('whatsapp', 'WhatsApp number (floating button) – with country code'), f('email', 'Email'),
    f('address', 'Address', 'textarea', ['rows' => 2]), f('working_hours', 'Working hours'),
    f('emergency_phone', 'Emergency helpline number (home page strip – uses main phone if empty)'),
    f('map_embed', 'Google Map embed (paste the whole <iframe> code OR just its src URL – Google Maps > Share > Embed a map)', 'textarea', ['rows' => 3]),
    f('map_link', 'Google Map link for “Get Directions” button (Google Maps > Share > Copy link)', 'text', ['wide' => true]),
    f('', 'Social media', 'heading'),
    f('facebook', 'Facebook'), f('instagram', 'Instagram'), f('twitter', 'X (Twitter)'), f('linkedin', 'LinkedIn'), f('youtube', 'YouTube'),
    f('', 'Home about', 'heading'),
    f('about_title', 'Heading'), f('about_image', 'Image', 'image', ['width' => 1200]),
    f('about_text', 'Text (blank line = new paragraph)', 'textarea', ['rows' => 5]),
    f('about_points', 'Tick-list points (one per line)', 'textarea', ['rows' => 4]),
    f('', 'Home page lists', 'heading'),
    f('home_steps', 'How it works – one step per line:  Title | Short description', 'textarea', ['rows' => 5]),
    f('home_faq', 'FAQs – one per line:  Question | Answer', 'textarea', ['rows' => 7]),
    f('hero_conditions', 'Hero search – “Select Condition” list (one per line)', 'textarea', ['rows' => 5]),
    f('insurance_points', 'Insurance section – benefit points (one per line)', 'textarea', ['rows' => 4]),
    f('home_locations', 'Other locations / branches – one per line:  Name | Address | Phone | Google Maps link (optional)', 'textarea', ['rows' => 4]),
    f('footer_legal', 'Footer legal links – one per line:  Label | link  (e.g. Privacy Policy | p/privacy-policy)', 'textarea', ['rows' => 3]),
    f('', 'Call to action', 'heading'),
    f('cta_title', 'CTA heading'), f('cta_text', 'CTA text', 'textarea', ['rows' => 2]), f('cta_button', 'CTA button text'),
    f('', 'About page', 'heading'),
    f('story', 'Our story', 'textarea', ['rows' => 6]), f('mission', 'Mission', 'textarea', ['rows' => 3]), f('vision', 'Vision', 'textarea', ['rows' => 3]),
    f('stat1_num', 'Number 1'), f('stat1_label', 'Label 1'), f('stat2_num', 'Number 2'), f('stat2_label', 'Label 2'),
    f('stat3_num', 'Number 3 (also on home page badge)'), f('stat3_label', 'Label 3'), f('stat4_num', 'Number 4'), f('stat4_label', 'Label 4'),
    f('accreditations', 'Accreditations (one per line)', 'textarea', ['rows' => 4]),
    f('', 'Behaviour', 'heading'),
    f('hero_image', 'Home hero photo (hospital building)', 'image', ['width' => 1200, 'help' => 'Main picture in the home hero frame (recommended 1200 × 1050 px). Hero Banners are shown after it. Also used behind inner-page banners when no page photo is set.']),
    f('page_hero_image', 'Inner-page banner photo', 'image', ['width' => 1920, 'help' => 'Background photo for About, Doctors, Contact… banners. Leave empty to use the About image.']),
    f('hero_tagline', 'Hero handwritten tagline', 'text', ['help' => 'Small handwritten words on the hero photo (e.g. “Caring Heals Faster”). Leave empty to hide.']),
    f('hero_interval', 'Hero slider speed (milliseconds)', 'number'),
    f('event_popup_delay', 'Event popup timer (seconds)', 'number'),
    f('show_chatbot', 'Show chat-bot button', 'checkbox'),
];

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_perm('settings', 'edit');
    require_post_csrf();
    $save = [];
    foreach ($fields as $fl) {
        $n = $fl['name']; $t = $fl['type'];
        if ($t === 'heading') continue;
        if ($t === 'image') {
            if (!empty($_FILES[$n]['name'])) {
                [$path, $err] = upload_image($_FILES[$n], 'site', $fl['width'] ?? 1200);
                if ($err) $errors[$n] = $err; elseif ($path) { delete_upload(setting($n)); $save[$n] = $path; }
            } elseif (!empty($_POST['remove_' . $n])) { delete_upload(setting($n)); $save[$n] = ''; }
            continue;
        }
        if ($t === 'checkbox') { $save[$n] = isset($_POST[$n]) ? '1' : '0'; continue; }
        $v = trim((string) ($_POST[$n] ?? ''));
        if ($t === 'number') $v = (string) max(0, (int) $v);
        if ($n === 'whatsapp') $v = digits($v);
        if ($n === 'map_embed' && $v !== '') {
            if (stripos($v, '<iframe') !== false && preg_match('~src\s*=\s*["\']([^"\']+)["\']~i', $v, $mm)) $v = html_entity_decode(trim($mm[1]), ENT_QUOTES);   // whole iframe pasted
            if (!preg_match('~^https://www\.google\.com/maps/embed~', $v)) { $errors[$n] = 'Paste the embed code from Google Maps > Share > Embed a map (the link must start with https://www.google.com/maps/embed).'; continue; }
        }
        if ($n === 'map_link' && $v !== '') {
            if (!preg_match('~^https?://~i', $v)) $v = 'https://' . $v;
            if (!preg_match('~^https?://([a-z0-9\-]+\.)*(google\.[a-z.]+|goo\.gl|g\.page|maps\.app\.goo\.gl)(/|$)~i', $v)) { $errors[$n] = 'Use a Google Maps link (maps.app.goo.gl/…, google.com/maps/…, g.page/…).'; continue; }
        }
        if (in_array($n, ['facebook', 'instagram', 'twitter', 'linkedin', 'youtube'], true) && $v !== '' && !preg_match('~^https?://~i', $v)) $v = 'https://' . $v;
        $save[$n] = mb_substr($v, 0, 8000);
    }
    if (!$errors) {
        foreach ($save as $k => $v) q('INSERT INTO settings (skey, svalue) VALUES (?, ?) ON DUPLICATE KEY UPDATE svalue = VALUES(svalue)', [$k, $v]);
        cache_clear();
        flash('Settings saved.');
        redirect(url('admin/settings.php'));
    }
}

// fresh values (bypass per-request cache)
$vals = [];
foreach (fetch_all('SELECT skey, svalue FROM settings') as $r) $vals[$r['skey']] = $r['svalue'];

admin_header('Site Settings', 'settings');
if ($errors): ?><div class="alert alert--error">Please fix the highlighted fields.</div><?php endif; ?>
<form class="form" method="post" enctype="multipart/form-data">
  <?= csrf_field() ?>
  <div class="tabs" data-tabs></div>
  <div class="form__grid" data-tab-grid>
  <?php foreach ($fields as $fl):
      $n = $fl['name']; $t = $fl['type']; $val = $_SERVER['REQUEST_METHOD'] === 'POST' ? ($_POST[$n] ?? '') : ($vals[$n] ?? ''); $err = $errors[$n] ?? '';
      if ($t === 'heading'): ?><h2 class="form__heading" data-tab-title><?= e($fl['label']) ?></h2><?php continue; endif;
      $wide = in_array($t, ['textarea', 'image'], true) || !empty($fl['wide']); ?>
    <div class="fld<?= $wide ? ' fld--wide' : '' ?><?= $err ? ' has-error' : '' ?><?= $t === 'checkbox' ? ' fld--check' : '' ?>">
      <?php if ($t === 'checkbox'): ?>
        <label class="check"><input type="checkbox" name="<?= e($n) ?>" value="1"<?= ($vals[$n] ?? '1') === '1' ? ' checked' : '' ?>> <span><?= e($fl['label']) ?></span></label>
      <?php else: ?>
        <label for="s_<?= e($n) ?>"><?= e($fl['label']) ?></label>
        <?php if ($t === 'textarea'): ?><textarea id="s_<?= e($n) ?>" name="<?= e($n) ?>" rows="<?= (int) ($fl['rows'] ?? 3) ?>"><?= e($val) ?></textarea>
        <?php elseif ($t === 'image'): $cur = $vals[$n] ?? ''; ?>
          <div class="img-field">
            <img class="img-field__cur" src="<?= e($cur ? upload_url($cur) : '') ?>" alt="" data-current<?= $cur ? '' : ' hidden' ?>>
            <div><input type="file" id="s_<?= e($n) ?>" name="<?= e($n) ?>" accept="image/jpeg,image/png,image/webp,image/gif" data-preview>
            <?php if ($cur): ?><label class="check check--sm"><input type="checkbox" name="remove_<?= e($n) ?>" value="1"> <span>Remove current image</span></label><?php endif; ?></div>
          </div>
        <?php else: ?><input type="<?= $t === 'number' ? 'number' : 'text' ?>" id="s_<?= e($n) ?>" name="<?= e($n) ?>" value="<?= e($val) ?>"><?php endif; ?>
      <?php endif; ?>
      <?php if ($err): ?><small class="err"><?= e($err) ?></small><?php endif; ?>
    </div>
  <?php endforeach; ?>
  </div>
  <?php if ($canEdit): ?><div class="form__actions form__actions--sticky"><button class="btn btn--primary" type="submit"><?= icon('check', 16) ?> Save settings</button></div><?php else: ?><div class="alert alert--error">View only – you don’t have permission to save changes here.</div><?php endif; ?>
</form>
<?php admin_footer(); ?>
