<?php
require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_admin();

$q = clean_text($_GET['q'] ?? '', 80);
$status = one_of($_GET['status'] ?? '', ['pending', 'approved', 'rejected']);
$sql = 'SELECT v.*, i.title, u.full_name
        FROM item_verifications v
        JOIN items i ON i.item_id = v.item_id
        JOIN users u ON u.user_id = v.requested_by
        WHERE 1 = 1';
$params = [];
if ($q !== '') {
    $sql .= ' AND (u.full_name LIKE ? OR i.title LIKE ?)';
    $like = like_term($q);
    array_push($params, $like, $like);
}
if ($status !== '') {
    $sql .= ' AND v.status = ?';
    $params[] = $status;
}
// Waiting requests first, oldest first, so nothing is left behind.
$sql .= " ORDER BY v.status = 'pending' DESC, CASE WHEN v.status = 'pending' THEN v.created_at END ASC, v.created_at DESC";
$stmt = db()->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

html_head('Item verifications · Circlo admin', 'Check items whose owners asked for verification.', '../');
render_header_admin('admin', '');
begin_admin('verifications');
?>
<div class="page-head"><p class="eyebrow">Admin</p><h1>Item verifications</h1><p class="lead">Owners ask you to check that an item is genuine, safe and theirs. Waiting requests come first.</p></div>
<div class="alert alert--success" role="status" data-flash="saved" hidden><?= success_icon() ?><p>Verification saved.</p></div>
<form class="toolbar" role="search" method="get" data-filter-form="verification-rows">
  <div class="field toolbar__search"><label class="field__label" for="q">Search</label><input class="field__input" type="search" id="q" name="q" value="<?= e($q) ?>" placeholder="e.g. Study table or Maria"></div>
  <div class="field toolbar__filter"><label class="field__label" for="status">Status</label>
    <select class="field__input" id="status" name="status"><option value="">All statuses</option>
      <?php foreach (['pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected'] as $value => $label): ?>
        <option value="<?= e($value) ?>"<?= $status === $value ? ' selected' : '' ?>><?= e($label) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <button class="btn btn--secondary" type="submit">Search</button>
</form>
<p class="visually-hidden" role="status" data-filter-status="verification-rows"></p>
<div class="table-wrap"><table class="table"><thead><tr><th>Item</th><th>Owner</th><th>Check</th><th>Requested</th><th>Status</th><th>Review</th></tr></thead>
<tbody id="verification-rows" data-filter-list data-filter-noun="request">
<?php foreach ($rows as $row): ?>
  <tr data-status="<?= e($row['status']) ?>">
    <td class="table__primary" data-filter-text><?= e($row['title']) ?></td>
    <td data-filter-text><?= e($row['full_name']) ?></td>
    <td><?= e(verification_reason_label((string) $row['reason'])) ?></td>
    <td><?= time_tag((string) $row['created_at']) ?></td>
    <td><?= status_badge((string) $row['status'], '../') ?></td>
    <td><a class="link" href="review-verification.php?id=<?= (int) $row['verification_id'] ?>"><?= $row['status'] === 'pending' ? 'Review' : 'View' ?></a></td>
  </tr>
<?php endforeach; ?>
</tbody></table></div>
<div class="empty-state" data-filter-empty="verification-rows"<?= $rows ? ' hidden' : '' ?>><h2 class="empty-state__title">No verification requests match</h2></div>
<?php end_admin(); html_end(['../js/flash.js', '../js/list-filter.js']); ?>
