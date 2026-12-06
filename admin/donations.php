<?php
require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_admin();

$statuses = ['pending' => 'Pending', 'accepted' => 'Accepted', 'delivered' => 'Delivered', 'declined' => 'Declined'];
$q = clean_text($_GET['q'] ?? '', 80);
$status = one_of($_GET['status'] ?? '', array_keys($statuses));
$sql = 'SELECT o.*, u.full_name, a.need FROM donation_offers o JOIN users u ON u.user_id = o.donor_id JOIN assistance_requests a ON a.request_id = o.request_id WHERE 1 = 1';
$params = [];
if ($q !== '') {
    $sql .= ' AND (o.offer LIKE ? OR u.full_name LIKE ? OR a.need LIKE ?)';
    $like = like_term($q);
    array_push($params, $like, $like, $like);
}
if ($status !== '') {
    $sql .= ' AND o.status = ?';
    $params[] = $status;
}
$sql .= " ORDER BY o.status = 'pending' DESC, o.created_at DESC";
$stmt = db()->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

html_head('Donation offers · Circlo admin', 'Check donation offers and their photos, then accept, decline or mark them delivered.', '../');
render_header_admin('admin', '');
begin_admin('donations');
?>
<div class="page-head"><p class="eyebrow">Admin</p><h1>Donation offers</h1><p class="lead">Open an offer to see its photo and the donor's history, then accept, decline or mark it delivered.</p></div>
<div class="alert alert--success" role="status" data-flash="saved" hidden><?= success_icon() ?><p>Review saved.</p></div>
<?php render_form_error(); ?>
<form class="toolbar" method="get" data-filter-form="offer-rows">
  <div class="field toolbar__search"><label class="field__label" for="q">Search</label><input class="field__input" type="search" id="q" name="q" value="<?= e($q) ?>" placeholder="e.g. blankets"></div>
  <div class="field toolbar__filter"><label class="field__label" for="status">Status</label>
    <select class="field__input" id="status" name="status">
      <option value="">All statuses</option>
      <?php foreach ($statuses as $value => $label): ?>
        <option value="<?= e($value) ?>"<?= $status === $value ? ' selected' : '' ?>><?= e($label) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <button class="btn btn--secondary" type="submit">Search</button>
</form>
<div class="table-wrap"><table class="table"><thead><tr><th>Photo</th><th>Offer</th><th>From</th><th>For</th><th>Offered</th><th>Status</th><th>Review</th></tr></thead>
<tbody id="offer-rows" data-filter-list data-filter-noun="offer">
<?php foreach ($rows as $row): ?>
  <tr data-status="<?= e($row['status']) ?>">
    <td>
      <?php if (!empty($row['photo_path'])): ?>
        <img class="table__thumb" src="../<?= e($row['photo_path']) ?>" alt="Photo of <?= e($row['offer']) ?>" width="56" height="56" loading="lazy">
      <?php else: ?>
        <span class="table__note">No photo</span>
      <?php endif; ?>
    </td>
    <td class="table__primary" data-filter-text><?= (int) $row['quantity'] ?> <?= e($row['offer']) ?></td>
    <td data-filter-text><?= e($row['full_name']) ?></td>
    <td data-filter-text><?= e($row['need']) ?></td>
    <td><?= time_tag((string) $row['created_at']) ?></td>
    <td><?= status_badge((string) $row['status'], '../') ?></td>
    <td><a class="link" href="review-donation.php?id=<?= (int) $row['offer_id'] ?>"><?= $row['status'] === 'pending' ? 'Review' : 'Open' ?></a></td>
  </tr>
<?php endforeach; ?>
</tbody></table></div>
<div class="empty-state" data-filter-empty="offer-rows"<?= $rows ? ' hidden' : '' ?>><h2 class="empty-state__title">No offers match</h2></div>
<?php end_admin(); html_end(['../js/flash.js', '../js/list-filter.js']); ?>
