<?php
require __DIR__ . '/includes/init.php';

/* ---------- read & sanitise filters ---------- */
$q     = trim(mb_substr((string) ($_GET['q'] ?? ''), 0, 80));
$loc   = trim((string) ($_GET['loc'] ?? ''));
$sort  = in_array($_GET['sort'] ?? '', ['name', 'exp'], true) ? $_GET['sort'] : 'name';
$spec  = array_values(array_unique(array_filter(array_map('intval', (array) ($_GET['spec'] ?? [])))));
$spec  = array_slice($spec, 0, 30);
$expOpts = [5, 10, 15, 20, 25, 30];
$minExp  = in_array((int) ($_GET['exp'] ?? 0), $expOpts, true) ? (int) $_GET['exp'] : 0;
$page  = current_page();
$per   = PER_PAGE_DOCTORS;

function like_escape(string $s): string { return str_replace(['\\', '%', '_'], ['\\\\', '\%', '\_'], $s); }

/* ---------- WHERE builder ---------- */
$where = ['d.is_active = 1'];
$p = [];
if ($q !== '') {
    $tokens = array_slice(preg_split('/\s+/', $q), 0, 4);
    foreach ($tokens as $tk) {
        $like = '%' . like_escape($tk) . '%';
        $where[] = '(d.name LIKE ? OR d.designation LIKE ? OR d.expertise LIKE ? OR d.qualifications LIKE ?
            OR EXISTS (SELECT 1 FROM doctor_specialties ds JOIN specialties s ON s.id = ds.specialty_id
                       WHERE ds.doctor_id = d.id AND (s.name LIKE ? OR s.keywords LIKE ?)))';
        array_push($p, $like, $like, $like, $like, $like, $like);
    }
}
if ($spec) {
    $in = implode(',', array_fill(0, count($spec), '?'));
    $where[] = "EXISTS (SELECT 1 FROM doctor_specialties ds2 WHERE ds2.doctor_id = d.id AND ds2.specialty_id IN ($in))";
    foreach ($spec as $sid) $p[] = $sid;
}
if ($loc !== '') { $where[] = 'd.location = ?'; $p[] = $loc; }
if ($minExp) { $where[] = 'd.experience_years >= ?'; $p[] = $minExp; }
$W = implode(' AND ', $where);

/* ---------- count + one page only (20 rows) ---------- */
$total = (int) fetch_val("SELECT COUNT(*) FROM doctors d WHERE $W", $p);
$pages = max(1, (int) ceil($total / $per));
if ($page > $pages) $page = $pages;
$offset = ($page - 1) * $per;
$order = $sort === 'exp' ? 'd.experience_years DESC, d.name' : 'd.name';
$rows  = $total ? fetch_all('SELECT ' . DOCTOR_CARD_COLS . " FROM doctors d WHERE $W ORDER BY $order LIMIT ? OFFSET ?", array_merge($p, [$per, $offset])) : [];

/* ---------- helper data ---------- */
$allSpec  = all_specialties();
$featured = featured_specialties(8);
$locs     = doctor_locations();
$selNames = [];
foreach ($allSpec as $s) if (in_array((int) $s['id'], $spec, true)) $selNames[(int) $s['id']] = $s['name'];

$related = [];                       // "I typed cancer" => show every cancer-related speciality
if ($q !== '') {
    $rw = []; $rp = [];
    foreach (array_slice(preg_split('/\s+/', $q), 0, 4) as $tk) { $l = '%' . like_escape($tk) . '%'; $rw[] = '(name LIKE ? OR keywords LIKE ?)'; array_push($rp, $l, $l); }
    $related = fetch_all('SELECT id, name FROM specialties WHERE ' . implode(' OR ', $rw) . ' ORDER BY is_featured DESC, name LIMIT 16', $rp);
}

/** URL that keeps current filters but changes some */
function filter_url(array $override = [], array $drop = []): string
{
    $params = $_GET; unset($params['page'], $params['slug']);
    foreach ($drop as $d) unset($params[$d]);
    foreach ($override as $k => $v) $params[$k] = $v;
    return url('doctors.php') . ($params ? '?' . http_build_query($params) : '');
}

$page_title = 'Find a Doctor' . ($q ? ' – ' . $q : '') . ($page > 1 ? ' (Page ' . $page . ')' : '');
$meta_desc  = 'Search and book appointments with ' . number_format($total) . ' specialist doctors. Filter by speciality, hospital or name.';
$nav = 'doctors';
require __DIR__ . '/includes/header.php';
?>

<?php page_hero(t('doctors_title'), t('doctors_sub'), ['Our Doctors' => null]); ?>

<form id="filterForm" action="<?= e(url('doctors.php')) ?>" method="get" class="finder" role="search">
  <div class="container">

    <!-- Speciality icon row (click one to filter) -->
    <ul class="spec-row">
      <?php foreach ($featured as $s): $on = in_array((int) $s['id'], $spec, true);
        $href = $on ? filter_url([], ['spec']) : filter_url(['spec' => [(int) $s['id']]]); ?>
        <li>
          <a href="<?= e($href) ?>" class="spec-item<?= $on ? ' is-on' : '' ?>">
            <span class="spec-ic"><?php if ($s['image']): ?><img src="<?= e(upload_url($s['image'])) ?>" alt="" width="80" height="80" loading="lazy"><?php else: ?><?= icon('activity', 30) ?><?php endif; ?></span>
            <span class="spec-name"><?= e($s['name']) ?></span>
          </a>
        </li>
      <?php endforeach; ?>
      <li>
        <button type="button" class="spec-item spec-more" data-modal-open="specModal">
          <span class="spec-ic spec-ic--more"><?= icon('user', 28) ?></span><span class="spec-name">See More</span>
        </button>
      </li>
    </ul>

    <!-- Filter bar -->
    <div class="filter-bar">
      <div class="fld">
        <label for="fLoc">Location</label>
        <select id="fLoc" name="loc" data-autosubmit>
          <option value="">All locations</option>
          <?php foreach ($locs as $l): ?><option value="<?= e($l) ?>"<?= $l === $loc ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?>
        </select>
      </div>
      <div class="fld">
        <label for="fExp">Experience (in years)</label>
        <select id="fExp" name="exp" data-autosubmit>
          <option value="">Any experience</option>
          <?php foreach ($expOpts as $ey): ?><option value="<?= $ey ?>"<?= $ey === $minExp ? ' selected' : '' ?>><?= $ey ?>+ years</option><?php endforeach; ?>
        </select>
      </div>
      <div class="fld fld--grow suggest-wrap">
        <label for="fQ">Search by name, speciality or condition</label>
        <div class="input-ic">
          <?= icon('search', 18) ?>
          <input id="fQ" type="search" name="q" value="<?= e($q) ?>" placeholder="e.g. cancer, heart, Dr. Sharma…" autocomplete="off" data-suggest>
        </div>
        <div class="suggest" hidden></div>
      </div>
      <div class="fld">
        <label for="fSort">Sort by</label>
        <select id="fSort" name="sort" data-autosubmit><option value="name"<?= $sort === 'name' ? ' selected' : '' ?>>Name (A–Z)</option><option value="exp"<?= $sort === 'exp' ? ' selected' : '' ?>>Most experienced</option></select>
      </div>
      <button type="submit" class="btn btn-primary filter-bar__go">Apply</button>
    </div>

    <!-- Active filters -->
    <?php if ($selNames || $q !== '' || $loc !== '' || $minExp): ?>
    <div class="active-filters">
      <span>Filters:</span>
      <?php foreach ($selNames as $id => $nm): $rest = array_values(array_diff($spec, [$id])); ?>
        <a class="chip" href="<?= e($rest ? filter_url(['spec' => $rest]) : filter_url([], ['spec'])) ?>"><?= e($nm) ?> <?= icon('x', 12) ?></a>
      <?php endforeach; ?>
      <?php if ($q !== ''): ?><a class="chip" href="<?= e(filter_url([], ['q'])) ?>">“<?= e($q) ?>” <?= icon('x', 12) ?></a><?php endif; ?>
      <?php if ($loc !== ''): ?><a class="chip" href="<?= e(filter_url([], ['loc'])) ?>"><?= icon('map-pin', 12) ?> <?= e($loc) ?> <?= icon('x', 12) ?></a><?php endif; ?>
      <?php if ($minExp): ?><a class="chip" href="<?= e(filter_url([], ['exp'])) ?>"><?= icon('briefcase', 12) ?> <?= $minExp ?>+ years <?= icon('x', 12) ?></a><?php endif; ?>
      <a class="chip chip--clear" href="<?= e(url('doctors.php')) ?>">Clear all</a>
    </div>
    <?php endif; ?>

    <?php if ($related): ?>
    <div class="related">
      <strong>Related specialities for “<?= e($q) ?>”:</strong>
      <?php foreach ($related as $r): ?><a class="chip chip--soft" href="<?= e(filter_url(['spec' => [(int) $r['id']]], ['q'])) ?>"><?= e($r['name']) ?></a><?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>

  <!-- Specialities modal: A–Z checkbox list with its own search -->
  <div class="modal" id="specModal" role="dialog" aria-modal="true" aria-labelledby="specTitle" hidden>
    <div class="modal__box modal__box--wide">
      <button class="modal__close" type="button" data-close aria-label="Close"><?= icon('x', 22) ?></button>
      <div class="spec-modal__head">
        <h3 id="specTitle">Specialities</h3>
        <div class="input-ic"><input type="search" id="specSearch" placeholder="Search for Specialities" autocomplete="off" aria-label="Search specialities"><?= icon('search', 18) ?></div>
      </div>
      <div class="spec-modal__list" id="specList">
        <?php
        $groups = [];
        foreach ($allSpec as $s) $groups[strtoupper(mb_substr($s['name'], 0, 1))][] = $s;
        ksort($groups);
        foreach ($groups as $letter => $items): ?>
          <div class="spec-group" data-group>
            <div class="spec-group__letter"><?= e($letter) ?></div>
            <div class="spec-group__items">
              <?php foreach ($items as $s): ?>
                <label class="check" data-name="<?= e(mb_strtolower($s['name'] . ' ' . $s['keywords'])) ?>">
                  <input type="checkbox" name="spec[]" value="<?= (int) $s['id'] ?>"<?= in_array((int) $s['id'], $spec, true) ? ' checked' : '' ?>>
                  <span><?= e($s['name']) ?></span>
                </label>
              <?php endforeach; ?>
            </div>
          </div>
        <?php endforeach; ?>
        <p class="spec-empty" hidden>No speciality found.</p>
      </div>
      <div class="spec-modal__foot"><button type="submit" class="btn btn-primary">Apply Filter(s)</button></div>
    </div>
  </div>
</form>

<section class="section section--results">
  <div class="container">
    <p class="results-count">
      <?php if ($total): ?>
        Showing <strong><?= number_format($offset + 1) ?>–<?= number_format(min($offset + $per, $total)) ?></strong> of <strong><?= number_format($total) ?></strong> doctors
      <?php else: ?>No doctors found<?php endif; ?>
    </p>

    <?php if ($rows): ?>
      <div class="doc-grid">
        <?php foreach ($rows as $d) echo render_doctor_card($d); ?>
      </div>
      <?= pagination_html($total, $per, $page) ?>
    <?php else: ?>
      <div class="empty">
        <?= icon('search', 40) ?>
        <h3><?= e(t('doctors_empty_title')) ?></h3>
        <p><?= e(t('doctors_empty_text')) ?></p>
        <a class="btn btn-primary" href="<?= e(url('doctors.php')) ?>">Show all doctors</a>
      </div>
    <?php endif; ?>
  </div>
</section>

<?php home_part('steps'); home_part('testimonials'); home_part('faq'); ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
