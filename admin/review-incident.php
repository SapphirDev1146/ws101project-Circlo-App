<?php
require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_admin();
$admin = current_user();
$id = (int) ($_GET['id'] ?? $_POST['incident_id'] ?? 0);
$stmt = db()->prepare(
    'SELECT d.*, u.full_name FROM disaster_incidents d JOIN users u ON u.user_id = d.reported_by WHERE d.incident_id = ?'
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
    <dt>Date</dt><dd><?= e(format_date($incident['incident_date'], true)) ?></dd>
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
    <textarea class="field__input" id="note" name="note" maxlength="300"><?= old('note') ?></textarea>
    <p class="field__help">Optional. Say why, especially if you reject the report.</p>
  </div>
  <div class="form__actions">
    <button class="btn btn--primary" type="submit">Save status</button>
    <a class="btn btn--secondary" href="incidents.php">Cancel</a>
  </div>
</form>
<?php end_admin(); html_end(['../js/form-validate.js']); ?>
