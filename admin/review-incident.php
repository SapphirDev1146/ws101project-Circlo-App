<?php
require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_admin();
$admin = current_user();
$id = (int) ($_GET['id'] ?? $_POST['incident_id'] ?? 0);
$stmt = db()->prepare(
    'SELECT d.*, u.full_name, r.full_name AS reviewer_name FROM disaster_incidents d
     JOIN users u ON u.user_id = d.reported_by
     LEFT JOIN users r ON r.user_id = d.reviewed_by
     WHERE d.incident_id = ?'
);
$stmt->execute([$id]);
$incident = $stmt->fetch();
if (!$incident) {
    show_not_found('../', 'Report not found', 'That incident report is not in Circlo.', 'incidents.php', 'Back to Incidents');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $status = one_of($_POST['status'] ?? '', ['verified', 'rejected', 'resolved']);
    $note = clean_text($_POST['note'] ?? '', 300);
    set_old(['status' => $status, 'note' => $note]);
    if ($status === '') {
        set_errors(['status' => 'Choose a status for this report.']);
    } elseif ($status === 'rejected' && $note === '') {
        set_errors(['note' => 'Say why you reject the report, so the reporter understands.']);
    } else {
        db()->prepare(
            'UPDATE disaster_incidents SET status = ?, review_note = ?, reviewed_by = ?, reviewed_at = NOW() WHERE incident_id = ?'
        )->execute([$status, $note !== '' ? $note : null, (int) $admin['user_id'], $id]);
        log_activity((int) $admin['user_id'], ucfirst($status) . ' an incident', 'incidents', $id, incident_label((string) $incident['incident_type']) . ' · ' . zone_label((string) $incident['zone']));
        redirect_done('incidents.php', 'saved');
    }
} else {
    set_old(['note' => (string) $incident['review_note'], 'status' => in_array($incident['status'], ['verified', 'rejected', 'resolved'], true) ? $incident['status'] : '']);
}

$phone = format_ph_mobile((string) $incident['contact_number']);
$history = member_history((int) $incident['reported_by']);
$similar = db()->prepare(
    "SELECT d.incident_id, d.incident_type, d.incident_date, d.status, d.created_at, u.full_name
     FROM disaster_incidents d JOIN users u ON u.user_id = d.reported_by
     WHERE d.zone = ? AND d.incident_id <> ? AND d.reported_by <> ?
       AND d.incident_date BETWEEN ? - INTERVAL 2 DAY AND ? + INTERVAL 2 DAY
     ORDER BY d.created_at DESC LIMIT 10"
);
$similar->execute([$incident['zone'], $id, (int) $incident['reported_by'], $incident['incident_date'], $incident['incident_date']]);
$similar = $similar->fetchAll();
$sameType = count(array_filter($similar, static fn (array $r): bool => $r['incident_type'] === $incident['incident_type']));
$rejected = (int) ($history['incidents']['rejected'] ?? 0) - ($incident['status'] === 'rejected' ? 1 : 0);
$verifiedBefore = (int) ($history['incidents']['verified'] ?? 0) + (int) ($history['incidents']['resolved'] ?? 0)
    - (in_array($incident['status'], ['verified', 'resolved'], true) ? 1 : 0);
$ageDays = (int) floor((time() - (int) strtotime((string) $history['user']['created_at'])) / 86400);
$daysBeforeReport = (int) floor(((int) strtotime((string) $incident['created_at']) - (int) strtotime((string) $incident['incident_date'])) / 86400);
$linkedHelp = scalar('SELECT COUNT(*) FROM assistance_requests WHERE incident_id = ?', [$id]);
$checks = [
    ['Other neighbors reported the same area', $sameType > 0 ? 'pass' : 'info',
        $sameType > 0 ? $sameType . ' other ' . ($sameType === 1 ? 'report' : 'reports') . ' of a ' . strtolower(incident_label((string) $incident['incident_type'])) . ' in this zone within 2 days.' : 'No other report of this type nearby yet. That is normal for a first report.'],
    ['A photo is attached', !empty($incident['photo_path']) ? 'pass' : 'warn', !empty($incident['photo_path']) ? 'Check that the photo matches the place and the type.' : 'No photo. Call the reporter before you verify.'],
    ['Reported soon after it happened', $daysBeforeReport <= 3 ? 'pass' : 'warn', 'Reported ' . ($daysBeforeReport <= 0 ? 'the same day' : $daysBeforeReport . ' day(s) after the incident date') . '.'],
    ['The reporter\'s email is verified', $history['user']['email_verified_at'] ? 'pass' : 'warn', ''],
    ['The account is not brand new', $ageDays >= 7 ? 'pass' : 'warn', 'Joined ' . time_ago((string) $history['user']['created_at']) . '.'],
    ['No other reports rejected', $rejected === 0 ? 'pass' : 'warn', $rejected === 0 ? ($verifiedBefore > 0 ? $verifiedBefore . ' other report(s) were verified.' : 'No other reports from this member.') : $rejected . ' other report(s) were rejected.'],
    ['Help requests linked to it', 'info', $linkedHelp . ' help ' . ($linkedHelp === 1 ? 'request is' : 'requests are') . ' linked to this report.'],
];
html_head('Review incident · Circlo admin', 'Check a member incident report.', '../');
render_header_admin('admin', '');
begin_admin('incidents');
?>
<a class="back-link" href="incidents.php"><span aria-hidden="true">←</span> Back to Incidents</a>
<div class="page-head"><p class="eyebrow">Admin</p><h1>Review incident</h1><p class="lead">Check the report, then set its status so members see the right information.</p></div>
<section class="info-panel form-context" aria-labelledby="report-title">
  <div class="info-panel__head"><h2 id="report-title"><?= e(incident_label((string) $incident['incident_type'])) ?> in <?= e(zone_label((string) $incident['zone'])) ?></h2></div>
  <?= status_badge((string) $incident['status'], '../') ?>
  <dl class="detail-list">
    <dt>Reported by</dt><dd><?= e($incident['full_name']) ?></dd>
    <dt>Incident date</dt><dd><?= e(format_date($incident['incident_date'], true)) ?></dd>
    <dt>Submitted</dt><dd><?= time_tag((string) $incident['created_at'], true) ?></dd>
    <?php if (!empty($incident['reviewed_at'])): ?><dt>Last review</dt><dd><?= e((string) ($incident['reviewer_name'] ?? 'An admin')) ?> · <?= time_tag((string) $incident['reviewed_at'], true) ?></dd><?php endif; ?>
    <dt>Location</dt><dd><?= e(zone_label((string) $incident['zone'])) ?></dd>
    <dt>People affected</dt><dd><?= $incident['people_affected'] !== null ? 'About ' . (int) $incident['people_affected'] : 'Not given' ?></dd>
    <dt>Contact number</dt>
    <dd><a class="link" href="tel:<?= e($incident['contact_number']) ?>"> <?= e($phone) ?></a></dd>
  </dl>
  <p><?= e($incident['description']) ?></p>
  <?php if (!empty($incident['photo_path'])): ?>
    <img class="detail-photo" src="../<?= e($incident['photo_path']) ?>" alt="Photo attached to the report">
  <?php else: ?>
    <p class="info-panel__note">Photo: none added.</p>
  <?php endif; ?>
  <p class="info-panel__note">Only admins see the contact number. If you're not sure the report is real, call the reporter before you verify it.</p>
</section>
<div class="review-grid">
  <?php render_review_checklist($checks, '../'); ?>
  <?php render_member_history($history, '../', 'Reporter history'); ?>
</div>
<section class="review-related" aria-labelledby="similar-title">
  <div class="page-head"><h2 id="similar-title">Other reports from <?= e(zone_label((string) $incident['zone'])) ?></h2><p class="lead">Reports by other members within 2 days of this incident date.</p></div>
  <div class="table-wrap"><table class="table">
    <thead><tr><th scope="col">Incident</th><th scope="col">Reported by</th><th scope="col">Incident date</th><th scope="col">Submitted</th><th scope="col">Status</th><th scope="col">Review</th></tr></thead>
    <tbody>
      <?php if (!$similar): ?><tr><td class="table__empty" colspan="6"><p>No other reports from this area around that date.</p></td></tr><?php endif; ?>
      <?php foreach ($similar as $row): ?>
        <tr>
          <td class="table__primary"><?= e(incident_label((string) $row['incident_type'])) ?></td>
          <td><?= e($row['full_name']) ?></td>
          <td><?= e(format_date($row['incident_date'], true)) ?></td>
          <td><?= time_tag((string) $row['created_at']) ?></td>
          <td><?= status_badge((string) $row['status'], '../') ?></td>
          <td><a class="link" href="review-incident.php?id=<?= (int) $row['incident_id'] ?>">Open</a></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table></div>
</section>
<form class="form" action="review-incident.php?id=<?= (int) $incident['incident_id'] ?>" method="post" data-validate>
  <?= csrf_field() ?>
  <input type="hidden" name="incident_id" value="<?= (int) $incident['incident_id'] ?>">
  <fieldset class="field field--group">
    <legend class="field__legend">New status (required)</legend>
    <div class="field__choices">
      <label class="choice" for="status-verified"><input type="radio" id="status-verified" name="status" value="verified" required<?= chosen('status', 'verified') ?>> Verified</label>
      <label class="choice" for="status-rejected"><input type="radio" id="status-rejected" name="status" value="rejected"<?= chosen('status', 'rejected') ?>> Rejected</label>
      <label class="choice" for="status-resolved"><input type="radio" id="status-resolved" name="status" value="resolved"<?= chosen('status', 'resolved') ?>> Resolved</label>
    </div>
    <p class="field__help">Verified reports stay on file. Contact numbers are never shown on Disaster help.</p>
    <?php error_block('status-error', 'status'); ?>
  </fieldset>
  <div class="field field--long">
    <label class="field__label" for="note">Note to the reporter</label>
    <textarea class="field__input" id="note" name="note" maxlength="300" aria-describedby="note-help note-error"><?= old('note') ?></textarea>
    <p class="field__help" id="note-help">Required if you reject the report. Say why, so the reporter understands.</p>
    <?php error_block('note-error', 'note'); ?>
  </div>
  <div class="form__actions">
    <button class="btn btn--primary" type="submit">Save status</button>
    <a class="btn btn--secondary" href="incidents.php">Cancel</a>
  </div>
</form>
<?php end_admin(); html_end(['../js/form-validate.js']); ?>
