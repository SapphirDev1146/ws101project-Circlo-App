<?php
require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_admin();

$q = clean_text($_GET['q'] ?? '', 80);
$area = one_of($_GET['area'] ?? '', ['items', 'requests', 'incidents', 'donations', 'admin']);
$sql = 'SELECT l.*, u.full_name FROM activity_logs l LEFT JOIN users u ON u.user_id = l.actor_id WHERE 1 = 1';
$params = [];
if ($q !== '') {
    $sql .= ' AND (u.full_name LIKE ? OR l.action LIKE ? OR l.details LIKE ?)';
    $like = like_term($q);
    array_push($params, $like, $like, $like);
}
if ($area !== '') {
    $sql .= ' AND l.entity_type = ?';
    $params[] = $area;
}
$sql .= ' ORDER BY l.created_at DESC LIMIT 200';
$stmt = db()->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

if (($_GET['export'] ?? '') === 'csv') {
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="circlo-activity.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['When', 'Who', 'Action', 'Area', 'Details']);
    foreach ($rows as $row) {
        fputcsv($out, [
            $row['created_at'],
            $row['full_name'] ?: 'Unknown',
            $row['action'],
            $row['entity_type'],
            $row['details'],
        ]);
    }
    fclose($out);
    exit;
}

html_head('Activity log · Circlo admin', 'See what members and admins did on Circlo.', '../');
render_header_admin('admin', '');
begin_admin('activity');
?>
<div class="page-head page-head--split">
  <div class="page-head__text">
    <p class="eyebrow">Admin</p>
    <h1>Activity log</h1>
    <p class="lead">See what members and admins did on Circlo, newest first.</p>
  </div>
  <a class="link" href="activity-log.php?<?= e(http_build_query(array_filter(['q' => $q, 'area' => $area, 'export' => 'csv']))) ?>">Download CSV</a>
</div>
<form class="toolbar" role="search" method="get" data-filter-form="log-rows">
  <div class="field toolbar__search"><label class="field__label" for="q">Search the log</label><input class="field__input" type="search" id="q" name="q" value="<?= e($q) ?>" placeholder="e.g. Maria or Deactivated"></div>
  <div class="field toolbar__filter"><label class="field__label" for="area">Area</label>
    <select class="field__input" id="area" name="area">
      <option value="">All areas</option>
      <?php foreach (['items' => 'Items', 'requests' => 'Requests', 'incidents' => 'Incidents', 'donations' => 'Donations', 'admin' => 'Admin actions'] as $value => $label): ?>
        <option value="<?= e($value) ?>"<?= $area === $value ? ' selected' : '' ?>><?= e($label) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <button class="btn btn--secondary" type="submit">Search</button>
</form>
<p class="visually-hidden" role="status" data-filter-status="log-rows"></p>
<div class="table-wrap"><table class="table"><thead><tr><th>When</th><th>Who</th><th>Action</th><th>Details</th></tr></thead>
<tbody id="log-rows" data-filter-list data-filter-noun="entry">
<?php foreach ($rows as $row): ?>
  <tr data-area="<?= e($row['entity_type']) ?>">
    <td><?= e(format_datetime($row['created_at'])) ?></td>
    <td class="table__primary" data-filter-text><?= e($row['full_name'] ?: 'Unknown') ?></td>
    <td data-filter-text><?= e($row['action']) ?></td>
    <td class="table__note" data-filter-text><?= e((string) $row['details']) ?></td>
  </tr>
<?php endforeach; ?>
</tbody></table></div>
<div class="empty-state" data-filter-empty="log-rows"<?= $rows ? ' hidden' : '' ?>><h2 class="empty-state__title">No log entries match</h2></div>
<?php end_admin(); html_end(['../js/list-filter.js']); ?>
