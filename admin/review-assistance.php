<?php
require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_admin();
$admin = current_user();
$id = (int) ($_GET['id'] ?? $_POST['request_id'] ?? 0);
$stmt = db()->prepare(
    'SELECT a.*, u.full_name AS requester_name, r.full_name AS reviewer_name,
            d.status AS incident_status, d.zone AS incident_zone, d.incident_type AS incident_kind, d.incident_date
     FROM assistance_requests a
     JOIN users u ON u.user_id = a.requester_id
     LEFT JOIN users r ON r.user_id = a.reviewed_by
     LEFT JOIN disaster_incidents d ON d.incident_id = a.incident_id
     WHERE a.request_id = ?'
);
$stmt->execute([$id]);
$need = $stmt->fetch();
if (!$need) {
    show_not_found('../', 'Request not found', 'That request for help is not in Circlo.', 'assistance.php', 'Back to Assistance requests');
}

$decisions = [
    'in_progress' => ['Approve: help is being arranged', 'The request stays on Disaster help and is marked In progress.'],
    'resolved' => ['Resolved', 'The family got what they needed. It moves to the bottom and takes no new offers.'],
    'declined' => ['Decline', 'It is removed from Disaster help. Say why in the note.'],
    'pending' => ['Back to Pending', 'Use this if you need more information first.'],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $status = one_of($_POST['status'] ?? '', array_keys($decisions));
    $note = clean_text($_POST['note'] ?? '', 300);
    set_old(['status' => $status, 'note' => $note]);
    $errors = [];
    if ($status === '') {
        $errors['status'] = 'Choose a decision.';
    }
    if ($status === 'declined' && $note === '') {
        $errors['note'] = 'Say why you decline, so the member knows what to do next.';
    }
    if ($errors) {
        set_errors($errors);
    } else {
        db()->prepare(
            'UPDATE assistance_requests SET status = ?, review_note = ?, reviewed_by = ?, reviewed_at = NOW() WHERE request_id = ?'
        )->execute([$status, $note !== '' ? $note : null, (int) $admin['user_id'], $id]);
        log_activity((int) $admin['user_id'], 'Reviewed a help request', 'donations', $id, $need['need'] . ' → ' . str_replace('_', ' ', $status));
        redirect_done('assistance.php', 'saved');
    }
} else {
    set_old(['status' => (string) $need['status'], 'note' => (string) ($need['review_note'] ?? '')]);
}

$history = member_history((int) $need['requester_id']);
$uid = (int) $need['requester_id'];
$otherOpen = scalar("SELECT COUNT(*) FROM assistance_requests WHERE requester_id = ? AND request_id <> ? AND status IN ('pending', 'in_progress')", [$uid, $id]);
$declinedBefore = (int) ($history['help']['declined'] ?? 0) - ($need['status'] === 'declined' ? 1 : 0);
$offers = db()->prepare(
    'SELECT o.offer, o.quantity, o.status, o.created_at, u.full_name FROM donation_offers o
     JOIN users u ON u.user_id = o.donor_id WHERE o.request_id = ? ORDER BY o.created_at DESC'
);
$offers->execute([$id]);
$offers = $offers->fetchAll();
$ageDays = (int) floor((time() - (int) strtotime((string) $history['user']['created_at'])) / 86400);

if (!$need['incident_id']) {
    $incidentCheck = ['Linked to an incident report', 'warn', 'Not linked to any report. Ask what happened, or check Incidents for this zone.'];
} elseif (in_array($need['incident_status'], ['verified', 'resolved'], true)) {
    $incidentCheck = ['Linked to a verified incident report', 'pass', incident_label((string) $need['incident_kind']) . ' in ' . zone_label((string) $need['incident_zone']) . ', ' . format_date($need['incident_date'], true) . '.'];
} else {
    $incidentCheck = ['Linked to an incident report', 'warn', 'The report is ' . ucfirst((string) $need['incident_status']) . ', not verified yet. Review the report first.'];
}
$checks = [
    $incidentCheck,
    ['Same zone as the incident', !$need['incident_id'] || $need['incident_zone'] === $need['zone'] ? ($need['incident_id'] ? 'pass' : 'info') : 'warn',
        $need['incident_id'] && $need['incident_zone'] !== $need['zone'] ? 'The request is for ' . zone_label((string) $need['zone']) . ' but the incident was in ' . zone_label((string) $need['incident_zone']) . '.' : ''],
    ['No other open request from this member', $otherOpen === 0 ? 'pass' : 'warn', $otherOpen === 0 ? '' : $otherOpen . ' other open request(s). Check it is not a duplicate.'],
    ['Amount fits the household', (int) $need['people'] <= 15 ? 'pass' : 'warn', 'For ' . (int) $need['people'] . ' people: ' . $need['quantity_text'] . '.'],
    ['No other requests declined', $declinedBefore === 0 ? 'pass' : 'warn', $declinedBefore === 0 ? '' : $declinedBefore . ' other request(s) were declined.'],
    ['The member\'s email is verified', $history['user']['email_verified_at'] ? 'pass' : 'warn', ''],
    ['The account is not brand new', $ageDays >= 7 ? 'pass' : 'info', 'Joined ' . time_ago((string) $history['user']['created_at']) . '. New accounts are normal right after a disaster.'],
];

html_head('Review help request · Circlo admin', 'Decide whether a request for help should be granted.', '../');
render_header_admin('admin', '');
begin_admin('assistance');
?>
<a class="back-link" href="assistance.php"><span aria-hidden="true">←</span> Back to Assistance requests</a>
<div class="page-head"><p class="eyebrow eyebrow--needs">Admin</p><h1>Review help request</h1><p class="lead">Check the request against the criteria and the member's history, then decide.</p></div>
<?php render_form_error(); ?>
<section class="info-panel form-context" aria-labelledby="need-title">
  <div class="info-panel__head"><h2 id="need-title"><?= e($need['need']) ?></h2></div>
  <div class="badge-row"><?= status_badge((string) $need['status'], '../') ?><?= status_badge((string) $need['urgency'], '../') ?></div>
  <dl class="detail-list">
    <dt>Asked by</dt><dd><?= e($need['requester_name']) ?></dd>
    <dt>Asked</dt><dd><?= time_tag((string) $need['created_at'], true) ?></dd>
    <dt>How much</dt><dd><?= e($need['quantity_text']) ?> for <?= (int) $need['people'] ?> people</dd>
    <dt>Incident type</dt><dd><?= e(incident_label((string) $need['incident_type'])) ?></dd>
    <dt>Location</dt><dd><?= e(zone_label((string) $need['zone'])) ?></dd>
    <dt>Incident report</dt><dd><?php if ($need['incident_id']): ?><a class="link" href="review-incident.php?id=<?= (int) $need['incident_id'] ?>">Open the report</a> · <?= e(ucfirst((string) $need['incident_status'])) ?><?php else: ?>Not linked<?php endif; ?></dd>
    <?php if (!empty($need['reviewed_at'])): ?><dt>Last review</dt><dd><?= e((string) ($need['reviewer_name'] ?? 'An admin')) ?> · <?= time_tag((string) $need['reviewed_at'], true) ?></dd><?php endif; ?>
  </dl>
  <?php if (!empty($need['details'])): ?><p><strong>Details:</strong> <?= e((string) $need['details']) ?></p><?php endif; ?>
</section>
<div class="review-grid">
  <?php render_review_checklist($checks, '../', 'Should help be granted?'); ?>
  <?php render_member_history($history, '../', 'Requester history'); ?>
</div>
<section class="review-related" aria-labelledby="offers-title">
  <div class="page-head"><h2 id="offers-title">Offers for this request</h2><p class="lead">What neighbors offered so far.</p></div>
  <div class="table-wrap"><table class="table">
    <thead><tr><th scope="col">Offer</th><th scope="col">From</th><th scope="col">Offered</th><th scope="col">Status</th></tr></thead>
    <tbody>
      <?php if (!$offers): ?><tr><td class="table__empty" colspan="4"><p>No offers yet.</p></td></tr><?php endif; ?>
      <?php foreach ($offers as $row): ?>
        <tr><td class="table__primary"><?= (int) $row['quantity'] ?> <?= e($row['offer']) ?></td><td><?= e($row['full_name']) ?></td><td><?= time_tag((string) $row['created_at']) ?></td><td><?= status_badge((string) $row['status'], '../') ?></td></tr>
      <?php endforeach; ?>
    </tbody>
  </table></div>
</section>
<form class="form" action="review-assistance.php?id=<?= $id ?>" method="post" data-validate>
  <?= csrf_field() ?>
  <input type="hidden" name="request_id" value="<?= $id ?>">
  <fieldset class="field field--group">
    <legend class="field__legend">Decision (required)</legend>
    <div class="field__choices field__choices--stacked">
      <?php foreach ($decisions as $value => [$label, $hint]): ?>
        <label class="choice choice--described" for="status-<?= e($value) ?>">
          <input type="radio" id="status-<?= e($value) ?>" name="status" value="<?= e($value) ?>" required<?= chosen('status', $value) ?>>
          <span><strong><?= e($label) ?></strong><span class="choice__hint"><?= e($hint) ?></span></span>
        </label>
      <?php endforeach; ?>
    </div>
    <?php error_block('status-error', 'status'); ?>
  </fieldset>
  <div class="field field--long">
    <label class="field__label" for="note">Note to the member</label>
    <textarea class="field__input" id="note" name="note" maxlength="300" aria-describedby="note-help note-error"><?= old('note') ?></textarea>
    <p class="field__help" id="note-help">Required if you decline. The member sees it in My activity.</p>
    <?php error_block('note-error', 'note'); ?>
  </div>
  <div class="form__actions">
    <button class="btn btn--primary" type="submit">Save decision</button>
    <a class="btn btn--secondary" href="assistance.php">Cancel</a>
  </div>
</form>
<?php end_admin(); html_end(['../js/form-validate.js']); ?>
