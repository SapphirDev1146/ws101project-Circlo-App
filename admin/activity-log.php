<?php
require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_admin();

$areas = [
    'account' => 'Sign-in and accounts',
    'items' => 'Items',
    'requests' => 'Requests',
    'verifications' => 'Item verifications',
    'incidents' => 'Incidents',
    'donations' => 'Help and donations',
    'admin' => 'Admin actions',
];
$periods = ['today' => 'Today', '7d' => 'Last 7 days', '30d' => 'Last 30 days'];

$q = clean_text($_GET['q'] ?? '', 80);
$area = one_of($_GET['area'] ?? '', array_keys($areas));
$actions = db()->query('SELECT DISTINCT action FROM activity_logs ORDER BY action')->fetchAll(PDO::FETCH_COLUMN);
$action = one_of($_GET['action'] ?? '', $actions);
$period = one_of($_GET['period'] ?? '', array_keys($periods));
$from = clean_text($_GET['from'] ?? '', 10);
$to = clean_text($_GET['to'] ?? '', 10);
$from = valid_date($from) ? $from : '';
$to = valid_date($to) ? $to : '';
$dateError = $from !== '' && $to !== '' && $from > $to ? 'The "From" date must be before the "To" date.' : '';

$where = ' WHERE 1 = 1';
$params = [];
if ($q !== '') {
    $where .= ' AND (u.full_name LIKE ? OR l.action LIKE ? OR l.details LIKE ? OR l.ip_address LIKE ?)';
    $like = like_term($q);
    array_push($params, $like, $like, $like, $like);
}
if ($area !== '') {
    $where .= ' AND l.entity_type = ?';
    $params[] = $area;
}
if ($action !== '') {
    $where .= ' AND l.action = ?';
    $params[] = $action;
}
if ($period === 'today') {
    $where .= ' AND l.created_at >= CURDATE()';
} elseif ($period === '7d') {
    $where .= ' AND l.created_at >= NOW() - INTERVAL 7 DAY';
} elseif ($period === '30d') {
    $where .= ' AND l.created_at >= NOW() - INTERVAL 30 DAY';
}
if ($dateError === '') {
    if ($from !== '') {
        $where .= ' AND l.created_at >= ?';
        $params[] = $from . ' 00:00:00';
    }
    if ($to !== '') {
        $where .= ' AND l.created_at < ? + INTERVAL 1 DAY';
        $params[] = $to;
    }
}
$base = ' FROM activity_logs l LEFT JOIN users u ON u.user_id = l.actor_id';

if (($_GET['export'] ?? '') === 'csv') {
    $stmt = db()->prepare('SELECT l.*, u.full_name' . $base . $where . ' ORDER BY l.created_at DESC, l.activity_log_id DESC LIMIT 5000');
    $stmt->execute($params);
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="circlo-activity-' . date('Y-m-d') . '.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['Date and time', 'Who', 'Action', 'Area', 'Details', 'IP address'], ',', '"', '');
    foreach ($stmt as $row) {
        // A leading = + - @ would run as a formula in Excel.
        $cell = static fn (?string $v): string => preg_match('/^[=+\-@]/', (string) $v) ? "'" . $v : (string) $v;
        fputcsv($out, [
            date('Y-m-d H:i:s', (int) strtotime((string) $row['created_at'])),
            $cell($row['full_name'] ?: 'Not signed in'),
            $cell($row['action']),
            $areas[$row['entity_type']] ?? $row['entity_type'],
            $cell($row['details']),
            $row['ip_address'],
        ], ',', '"', '');
    }
    fclose($out);
    exit;
}

$count = db()->prepare('SELECT COUNT(*)' . $base . $where);
$count->execute($params);
$page = paginate((int) $count->fetchColumn(), max(1, (int) ($_GET['page'] ?? 1)), 25);
$stmt = db()->prepare('SELECT l.*, u.full_name' . $base . $where . ' ORDER BY l.created_at DESC, l.activity_log_id DESC LIMIT ' . 25 . ' OFFSET ' . (int) $page['offset']);
$stmt->execute($params);
$rows = $stmt->fetchAll();

// Things that may need a closer look (requirement 3: irregularities).
$flags = [];
foreach (db()->query(
    "SELECT ip_address, COUNT(*) n, MAX(created_at) last_at FROM activity_logs
     WHERE action = 'Failed login' AND created_at >= NOW() - INTERVAL 1 DAY
     GROUP BY ip_address HAVING n >= 5 ORDER BY n DESC LIMIT 5"
) as $row) {
    $flags[] = ['Many failed logins from ' . ($row['ip_address'] ?: 'an unknown address'), 'warn',
        $row['n'] . ' in the last 24 hours, latest ' . time_ago((string) $row['last_at']) . '. Someone may be guessing passwords.',
        ['q' => (string) $row['ip_address'], 'action' => 'Failed login']];
}
foreach (db()->query(
    "SELECT u.full_name, COUNT(*) n FROM activity_logs l JOIN users u ON u.user_id = l.actor_id
     WHERE l.created_at >= NOW() - INTERVAL 1 HOUR AND l.action NOT IN ('Logged in', 'Logged out')
     GROUP BY l.actor_id, u.full_name HAVING n >= 15 ORDER BY n DESC LIMIT 5"
) as $row) {
    $flags[] = [$row['full_name'] . ' was very active in the last hour', 'warn',
        $row['n'] . ' actions in 60 minutes. Check for spam or copied posts.', ['q' => (string) $row['full_name'], 'period' => 'today']];
}
foreach (db()->query(
    "SELECT u.full_name, SUM(x.n) n FROM (
        SELECT reported_by uid, COUNT(*) n FROM disaster_incidents WHERE status = 'rejected' GROUP BY reported_by
        UNION ALL SELECT requester_id, COUNT(*) FROM assistance_requests WHERE status = 'declined' GROUP BY requester_id
        UNION ALL SELECT donor_id, COUNT(*) FROM donation_offers WHERE status = 'declined' GROUP BY donor_id
     ) x JOIN users u ON u.user_id = x.uid GROUP BY x.uid, u.full_name HAVING n >= 2 ORDER BY n DESC LIMIT 5"
) as $row) {
    $flags[] = [$row['full_name'] . ' has ' . $row['n'] . ' rejected or declined posts', 'warn',
        'Rejected reports, declined help requests or declined offers. Look closer at their next post.', ['q' => (string) $row['full_name']]];
}

html_head('Activity log · Circlo admin', 'See what members and admins did on Circlo, and when.', '../');
render_header_admin('admin', '');
begin_admin('activity');
$query = array_filter(['q' => $q, 'area' => $area, 'action' => $action, 'period' => $period, 'from' => $from, 'to' => $to]);
?>
<div class="page-head page-head--split">
  <div class="page-head__text">
    <p class="eyebrow">Admin</p>
    <h1>Activity log</h1>
    <p class="lead">Every action on Circlo with its date and time, newest first.</p>
  </div>
  <a class="link" href="activity-log.php?<?= e(http_build_query($query + ['export' => 'csv'])) ?>">Download CSV</a>
</div>

<section class="info-panel review-panel log-flags" aria-labelledby="flags-title">
  <div class="info-panel__head"><p class="eyebrow">Irregular activity</p><h2 id="flags-title">Things to look at</h2></div>
  <?php if (!$flags): ?>
    <p class="checklist__item checklist__item--pass"><?= icon_svg('../', 'circle-check', 'icon checklist__icon') ?><span>Nothing unusual right now. Circlo checks for repeated failed logins, very busy accounts and members with several rejected posts.</span></p>
  <?php else: ?>
    <ul class="checklist">
      <?php foreach ($flags as [$label, $state, $detail, $link]): ?>
        <li class="checklist__item checklist__item--<?= e($state) ?>"><?= icon_svg('../', 'triangle-alert', 'icon checklist__icon') ?>
          <div><p class="checklist__label"><span class="visually-hidden">Check this: </span><?= e($label) ?></p><p class="checklist__detail"><?= e($detail) ?> <a class="link" href="activity-log.php?<?= e(http_build_query($link)) ?>">Show entries</a></p></div>
        </li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>
</section>

<form class="toolbar toolbar--panel log-filters" role="search" method="get" action="activity-log.php" aria-label="Filter the activity log">
  <div class="field toolbar__search"><label class="field__label" for="q">Search</label><input class="field__input" type="search" id="q" name="q" value="<?= e($q) ?>" placeholder="Name, action, details or IP"></div>
  <div class="field toolbar__filter"><label class="field__label" for="area">Area</label>
    <select class="field__input" id="area" name="area">
      <option value="">All areas</option>
      <?php foreach ($areas as $value => $label): ?>
        <option value="<?= e($value) ?>"<?= $area === $value ? ' selected' : '' ?>><?= e($label) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="field toolbar__filter"><label class="field__label" for="action">Action</label>
    <select class="field__input" id="action" name="action">
      <option value="">All actions</option>
      <?php foreach ($actions as $value): ?>
        <option value="<?= e($value) ?>"<?= $action === $value ? ' selected' : '' ?>><?= e($value) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="field toolbar__filter"><label class="field__label" for="period">When</label>
    <select class="field__input" id="period" name="period">
      <option value="">Any time</option>
      <?php foreach ($periods as $value => $label): ?>
        <option value="<?= e($value) ?>"<?= $period === $value ? ' selected' : '' ?>><?= e($label) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="field toolbar__filter toolbar__filter--date"><label class="field__label" for="from">From</label><input class="field__input" type="date" id="from" name="from" value="<?= e($from) ?>" max="<?= e(date('Y-m-d')) ?>"<?= $dateError !== '' ? ' aria-invalid="true" aria-describedby="date-error"' : '' ?>></div>
  <div class="field toolbar__filter toolbar__filter--date"><label class="field__label" for="to">To</label><input class="field__input" type="date" id="to" name="to" value="<?= e($to) ?>" max="<?= e(date('Y-m-d')) ?>"></div>
  <button class="btn btn--secondary" type="submit">Filter</button>
  <?php if ($query): ?><a class="link" href="activity-log.php">Clear filters</a><?php endif; ?>
</form>
<?php if ($dateError !== ''): ?>
  <p class="field__error" id="date-error"><?= icon_svg('../', 'circle-alert', 'field__error-icon') ?><span class="field__error-text"><?= e($dateError) ?></span></p>
<?php endif; ?>

<div class="results-bar"><p class="results-bar__count" role="status"><?= e(count_label($page['total'], 'entry', 'entries')) ?></p></div>
<div class="table-wrap"><table class="table">
  <caption class="visually-hidden">Activity log entries, newest first</caption>
  <thead><tr><th scope="col">When</th><th scope="col">Who</th><th scope="col">Action</th><th scope="col">Area</th><th scope="col">Details</th><th scope="col">IP address</th></tr></thead>
  <tbody>
  <?php foreach ($rows as $row): ?>
    <tr<?= $row['action'] === 'Failed login' ? ' class="table__row--flag"' : '' ?>>
      <td><span class="table__primary"><?= e(format_datetime((string) $row['created_at'])) ?></span><br><span class="table__note"><?= time_tag((string) $row['created_at']) ?></span></td>
      <td class="table__primary"><?= e($row['full_name'] ?: 'Not signed in') ?></td>
      <td><?php if ($row['action'] === 'Failed login'): ?><?= icon_svg('../', 'triangle-alert', 'icon icon--sm') ?> <?php endif; ?><?= e($row['action']) ?></td>
      <td><?= e($areas[$row['entity_type']] ?? $row['entity_type']) ?></td>
      <td class="table__note"><?= e((string) $row['details']) ?></td>
      <td class="table__note"><?= e((string) $row['ip_address']) ?></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table></div>
<?php if (!$rows): ?>
  <div class="empty-state">
    <span class="empty-state__icon"><?= icon_svg('../', 'search-x', 'icon icon--lg') ?></span>
    <h2 class="empty-state__title">No log entries match</h2>
    <p class="empty-state__text">Try another word, a longer period, or clear the filters.</p>
    <a class="btn btn--secondary" href="activity-log.php">Clear filters</a>
  </div>
<?php endif; ?>
<?php render_pagination('activity-log.php', $page['page'], $page['pages']); ?>
<?php end_admin(); html_end([]); ?>
