<?php
require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_admin();
$admin = current_user();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $id = (int) ($_POST['id'] ?? 0);
    $status = one_of(str_replace('-', '_', (string) ($_POST['status'] ?? '')), ['pending', 'in_progress', 'resolved']);
    $need = $id > 0 ? fetch_need($id) : null;
    if (!$need || $status === '') {
        set_form_error('That request could not be updated.');
        redirect_to('assistance.php');
    }
    db()->prepare('UPDATE assistance_requests SET status = ? WHERE request_id = ?')->execute([$status, $id]);
    log_activity((int) $admin['user_id'], 'Changed a status', 'donations', $id, $need['need'] . ' → ' . str_replace('_', ' ', $status));
    redirect_done('assistance.php', 'saved');
}

$filters = assistance_filters();
$result = fetch_needs($filters, false, 50);
$rows = $result['rows'];
$tallies = $result['tallies'];

html_head('Assistance requests · Circlo admin', 'Follow requests for help and update their status.', '../');
render_header_admin('admin', '');
begin_admin('assistance');
?>
<div class="page-head"><p class="eyebrow">Admin</p><h1>Assistance requests</h1><p class="lead">High urgency is listed first. Resolved requests stay at the bottom.</p></div>
<div class="alert alert--success" role="status" data-flash="saved" hidden><?= success_icon() ?><p>Status saved.</p></div>
<?php render_form_error(); ?>
<form class="toolbar toolbar--panel" method="get" data-filter-form="assist-rows" data-filter-live>
  <fieldset class="segmented toolbar__segmented">
    <legend class="field__legend">Urgency</legend>
    <div class="segmented__options">
      <?php foreach (['' => 'All', 'high' => 'High', 'medium' => 'Medium', 'low' => 'Low'] as $value => $label): ?>
        <label class="segmented__option"><input class="segmented__input" type="radio" name="urgency" value="<?= e($value) ?>"<?= $filters['urgency'] === $value ? ' checked' : '' ?>> <?= e($label) ?> <span class="segmented__count" data-filter-tally><?= (int) ($value === '' ? $tallies['all'] : $tallies[$value]) ?></span></label>
      <?php endforeach; ?>
    </div>
  </fieldset>
  <div class="field toolbar__search"><label class="field__label" for="q">Search</label><input class="field__input" type="search" id="q" name="q" value="<?= e($filters['q']) ?>"></div>
  <div class="field toolbar__filter"><label class="field__label" for="status">Status</label>
    <select class="field__input" id="status" name="status">
      <option value="">All statuses</option>
      <option value="pending"<?= $filters['status'] === 'pending' ? ' selected' : '' ?>>Pending</option>
      <option value="in_progress"<?= $filters['status'] === 'in_progress' ? ' selected' : '' ?>>In progress</option>
      <option value="resolved"<?= $filters['status'] === 'resolved' ? ' selected' : '' ?>>Resolved</option>
    </select>
  </div>
  <button class="btn btn--secondary" type="submit">Search</button>
</form>
<div class="table-wrap"><table class="table"><thead><tr><th>Need</th><th>From</th><th>Location</th><th>Urgency</th><th>Date</th><th>Status</th></tr></thead>
<tbody id="assist-rows" data-filter-list data-filter-noun="request">
<?php foreach ($rows as $row): ?>
  <tr data-status="<?= e(str_replace('_', '-', (string) $row['status'])) ?>" data-urgency="<?= e($row['urgency']) ?>" data-date="<?= e(iso_date($row['created_at'])) ?>">
    <td class="table__primary" data-filter-text><?= e($row['need']) ?></td>
    <td data-filter-text><?= e($row['requester_name']) ?></td>
    <td><?= e(zone_label((string) $row['zone'])) ?></td>
    <td><?= status_badge((string) $row['urgency'], '../') ?></td>
    <td><?= e(format_date($row['created_at'], true)) ?></td>
    <td>
      <form class="table__actions" action="assistance.php" method="post"><?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= (int) $row['request_id'] ?>">
        <label class="visually-hidden" for="assist-status-<?= (int) $row['request_id'] ?>">Status of <?= e($row['need']) ?></label>
        <select class="field__input" id="assist-status-<?= (int) $row['request_id'] ?>" name="status">
          <option value="pending"<?= $row['status'] === 'pending' ? ' selected' : '' ?>>Pending</option>
          <option value="in-progress"<?= $row['status'] === 'in_progress' ? ' selected' : '' ?>>In progress</option>
          <option value="resolved"<?= $row['status'] === 'resolved' ? ' selected' : '' ?>>Resolved</option>
        </select>
        <button class="link" type="submit">Save</button>
      </form>
    </td>
  </tr>
<?php endforeach; ?>
</tbody></table></div>
<?php end_admin(); html_end(['../js/flash.js', '../js/list-filter.js']); ?>
