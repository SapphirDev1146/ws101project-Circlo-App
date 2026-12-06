<?php
require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_admin();

$filters = assistance_filters();
$result = fetch_needs($filters, false, 50);
$rows = $result['rows'];
$tallies = $result['tallies'];

html_head('Assistance requests · Circlo admin', 'Follow requests for help and update their status.', '../');
render_header_admin('admin', '');
begin_admin('assistance');
?>
<div class="page-head"><p class="eyebrow">Admin</p><h1>Assistance requests</h1><p class="lead">High urgency is listed first. Open each request to check the member's history before you decide.</p></div>
<div class="alert alert--success" role="status" data-flash="saved" hidden><?= success_icon() ?><p>Review saved.</p></div>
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
      <option value="in-progress"<?= $filters['status'] === 'in_progress' ? ' selected' : '' ?>>In progress</option>
      <option value="resolved"<?= $filters['status'] === 'resolved' ? ' selected' : '' ?>>Resolved</option>
      <option value="declined"<?= $filters['status'] === 'declined' ? ' selected' : '' ?>>Declined</option>
    </select>
  </div>
  <button class="btn btn--secondary" type="submit">Search</button>
</form>
<div class="table-wrap"><table class="table"><thead><tr><th>Need</th><th>From</th><th>Location</th><th>Urgency</th><th>Asked</th><th>Status</th><th>Review</th></tr></thead>
<tbody id="assist-rows" data-filter-list data-filter-noun="request">
<?php foreach ($rows as $row): ?>
  <tr data-status="<?= e(str_replace('_', '-', (string) $row['status'])) ?>" data-urgency="<?= e($row['urgency']) ?>" data-date="<?= e(iso_date($row['created_at'])) ?>">
    <td class="table__primary" data-filter-text><?= e($row['need']) ?></td>
    <td data-filter-text><?= e($row['requester_name']) ?></td>
    <td><?= e(zone_label((string) $row['zone'])) ?></td>
    <td><?= status_badge((string) $row['urgency'], '../') ?></td>
    <td><?= time_tag((string) $row['created_at']) ?></td>
    <td><?= status_badge((string) $row['status'], '../') ?></td>
    <td><a class="link" href="review-assistance.php?id=<?= (int) $row['request_id'] ?>"><?= $row['status'] === 'pending' ? 'Review' : 'Open' ?></a></td>
  </tr>
<?php endforeach; ?>
</tbody></table></div>
<?php end_admin(); html_end(['../js/flash.js', '../js/list-filter.js']); ?>
