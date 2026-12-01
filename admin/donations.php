<?php
require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_admin();
$admin = current_user();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $id = (int) ($_POST['id'] ?? 0);
    $status = one_of($_POST['status'] ?? '', ['pending', 'accepted', 'delivered']);
    $stmt = db()->prepare('SELECT o.*, a.need FROM donation_offers o JOIN assistance_requests a ON a.request_id = o.request_id WHERE o.offer_id = ?');
    $stmt->execute([$id]);
    $offer = $stmt->fetch();
    if (!$offer || $status === '') {
        set_form_error('That offer could not be updated.');
        redirect_to('donations.php');
    }
    db()->prepare('UPDATE donation_offers SET status = ? WHERE offer_id = ?')->execute([$status, $id]);
    log_activity((int) $admin['user_id'], 'Updated a donation', 'donations', $id, $offer['need'] . ' → ' . $status);
    redirect_done('donations.php', 'saved');
}

$q = clean_text($_GET['q'] ?? '', 80);
$status = one_of($_GET['status'] ?? '', ['pending', 'accepted', 'delivered']);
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
$sql .= ' ORDER BY o.created_at DESC';
$stmt = db()->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

html_head('Donation offers · Circlo admin', 'Follow donation offers and update their status.', '../');
render_header_admin('admin', '');
begin_admin('donations');
?>
<div class="page-head"><p class="eyebrow">Admin</p><h1>Donation offers</h1><p class="lead">Follow offers and mark them accepted or delivered.</p></div>
<div class="alert alert--success" role="status" data-flash="saved" hidden><?= success_icon() ?><p>Status saved.</p></div>
<?php render_form_error(); ?>
<form class="toolbar" method="get" data-filter-form="offer-rows">
  <div class="field toolbar__search"><label class="field__label" for="q">Search</label><input class="field__input" type="search" id="q" name="q" value="<?= e($q) ?>" placeholder="e.g. blankets"></div>
  <div class="field toolbar__filter"><label class="field__label" for="status">Status</label>
    <select class="field__input" id="status" name="status">
      <option value="">All statuses</option>
      <?php foreach (['pending' => 'Pending', 'accepted' => 'Accepted', 'delivered' => 'Delivered'] as $value => $label): ?>
        <option value="<?= e($value) ?>"<?= $status === $value ? ' selected' : '' ?>><?= e($label) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <button class="btn btn--secondary" type="submit">Search</button>
</form>
<div class="table-wrap"><table class="table"><thead><tr><th>Offer</th><th>From</th><th>For</th><th>Date</th><th>Status</th></tr></thead>
<tbody id="offer-rows" data-filter-list data-filter-noun="offer">
<?php foreach ($rows as $row): ?>
  <tr data-status="<?= e($row['status']) ?>">
    <td class="table__primary" data-filter-text><?= (int) $row['quantity'] ?> <?= e($row['offer']) ?></td>
    <td data-filter-text><?= e($row['full_name']) ?></td>
    <td data-filter-text><?= e($row['need']) ?></td>
    <td><?= e(format_date($row['created_at'], true)) ?></td>
    <td>
      <form class="table__actions" action="donations.php" method="post"><?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= (int) $row['offer_id'] ?>">
        <label class="visually-hidden" for="offer-status-<?= (int) $row['offer_id'] ?>">Status</label>
        <select class="field__input" id="offer-status-<?= (int) $row['offer_id'] ?>" name="status">
          <?php foreach (['pending' => 'Pending', 'accepted' => 'Accepted', 'delivered' => 'Delivered'] as $value => $label): ?>
            <option value="<?= e($value) ?>"<?= $row['status'] === $value ? ' selected' : '' ?>><?= e($label) ?></option>
          <?php endforeach; ?>
        </select>
        <button class="link" type="submit">Save</button>
      </form>
    </td>
  </tr>
<?php endforeach; ?>
</tbody></table></div>
<div class="empty-state" data-filter-empty="offer-rows"<?= $rows ? ' hidden' : '' ?>><h2 class="empty-state__title">No offers match</h2></div>
<?php end_admin(); html_end(['../js/flash.js', '../js/list-filter.js']); ?>
