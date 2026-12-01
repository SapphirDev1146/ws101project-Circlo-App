<?php
require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_admin();

$q = clean_text($_GET['q'] ?? '', 80);
$type = one_of($_GET['type'] ?? '', array_keys(incident_types()));
$status = one_of($_GET['status'] ?? '', ['reported', 'verified', 'rejected', 'resolved']);
$sql = 'SELECT d.*, u.full_name FROM disaster_incidents d JOIN users u ON u.user_id = d.reported_by WHERE 1 = 1';
$params = [];
if ($q !== '') {
    $sql .= ' AND (u.full_name LIKE ? OR d.description LIKE ?)';
    $like = like_term($q);
    array_push($params, $like, $like);
}
if ($type !== '') {
    $sql .= ' AND d.incident_type = ?';
    $params[] = $type;
}
if ($status !== '') {
    $sql .= ' AND d.status = ?';
    $params[] = $status;
}
$sql .= ' ORDER BY d.created_at DESC';
$stmt = db()->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

html_head('Incidents · Circlo admin', 'Review incident reports from members.', '../');
render_header_admin('admin', '');
begin_admin('incidents');
?>
<div class="page-head"><p class="eyebrow">Admin</p><h1>Incidents</h1><p class="lead">Review incident reports from members.</p></div>
<div class="alert alert--success" role="status" data-flash="saved" hidden><?= success_icon() ?><p>Incident updated.</p></div>
<form class="toolbar" role="search" method="get" data-filter-form="incident-rows">
  <div class="field toolbar__search"><label class="field__label" for="q">Search</label><input class="field__input" type="search" id="q" name="q" value="<?= e($q) ?>" placeholder="e.g. Ana Cruz"></div>
  <div class="field toolbar__filter"><label class="field__label" for="type">Type</label>
    <select class="field__input" id="type" name="type"><option value="">All types</option>
      <?php foreach (incident_types() as $value => $label): ?><option value="<?= e($value) ?>"<?= $type === $value ? ' selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
    </select>
  </div>
  <div class="field toolbar__filter"><label class="field__label" for="status">Status</label>
    <select class="field__input" id="status" name="status"><option value="">All statuses</option>
      <?php foreach (['reported' => 'Reported', 'verified' => 'Verified', 'rejected' => 'Rejected', 'resolved' => 'Resolved'] as $value => $label): ?>
        <option value="<?= e($value) ?>"<?= $status === $value ? ' selected' : '' ?>><?= e($label) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <button class="btn btn--secondary" type="submit">Search</button>
</form>
<p class="visually-hidden" role="status" data-filter-status="incident-rows"></p>
<div class="table-wrap"><table class="table"><thead><tr><th>Incident</th><th>Location</th><th>Reported by</th><th>Date</th><th>Status</th><th>Review</th></tr></thead>
<tbody id="incident-rows" data-filter-list data-filter-noun="report">
<?php foreach ($rows as $row): ?>
  <tr data-type="<?= e($row['incident_type']) ?>" data-status="<?= e($row['status']) ?>">
    <td class="table__primary" data-filter-text><?= e(incident_label((string) $row['incident_type'])) ?></td>
    <td><?= e(zone_label((string) $row['zone'])) ?></td>
    <td data-filter-text><?= e($row['full_name']) ?></td>
    <td><?= e(format_date($row['created_at'], true)) ?></td>
    <td><?= status_badge((string) $row['status'], '../') ?></td>
    <td><a class="link" href="review-incident.php?id=<?= (int) $row['incident_id'] ?>">Review</a></td>
  </tr>
<?php endforeach; ?>
</tbody></table></div>
<div class="empty-state" data-filter-empty="incident-rows"<?= $rows ? ' hidden' : '' ?>><h2 class="empty-state__title">No reports match</h2></div>
<?php end_admin(); html_end(['../js/flash.js', '../js/list-filter.js']); ?>
