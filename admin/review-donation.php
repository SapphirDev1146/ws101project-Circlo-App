<?php
require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_admin();
$admin = current_user();
$id = (int) ($_GET['id'] ?? $_POST['offer_id'] ?? 0);
$stmt = db()->prepare(
    'SELECT o.*, u.full_name, r.full_name AS reviewer_name,
            a.need, a.quantity_text, a.people, a.zone AS need_zone, a.urgency, a.status AS need_status, a.requester_id
     FROM donation_offers o
     JOIN users u ON u.user_id = o.donor_id
     JOIN assistance_requests a ON a.request_id = o.request_id
     LEFT JOIN users r ON r.user_id = o.reviewed_by
     WHERE o.offer_id = ?'
);
$stmt->execute([$id]);
$offer = $stmt->fetch();
if (!$offer) {
    show_not_found('../', 'Offer not found', 'That donation offer is not in Circlo.', 'donations.php', 'Back to Donation offers');
}

$decisions = [
    'accepted' => ['Accept', 'The offer looks real. The family can expect it on the ready date.'],
    'delivered' => ['Delivered', 'The family received it.'],
    'declined' => ['Decline', 'The offer is not suitable or not believable. Say why in the note.'],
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
        $errors['note'] = 'Say why you decline, so the donor understands.';
    }
    if ($errors) {
        set_errors($errors);
    } else {
        db()->prepare(
            'UPDATE donation_offers SET status = ?, review_note = ?, reviewed_by = ?, reviewed_at = NOW() WHERE offer_id = ?'
        )->execute([$status, $note !== '' ? $note : null, (int) $admin['user_id'], $id]);
        log_activity((int) $admin['user_id'], 'Reviewed a donation offer', 'donations', $id, $offer['quantity'] . ' ' . $offer['offer'] . ' → ' . $status);
        redirect_done('donations.php', 'saved');
    }
} else {
    set_old(['status' => (string) $offer['status'], 'note' => (string) ($offer['review_note'] ?? '')]);
}

$history = member_history((int) $offer['donor_id']);
$delivered = (int) ($history['offers']['delivered'] ?? 0) - ($offer['status'] === 'delivered' ? 1 : 0);
$declined = (int) ($history['offers']['declined'] ?? 0) - ($offer['status'] === 'declined' ? 1 : 0);
$ageDays = (int) floor((time() - (int) strtotime((string) $history['user']['created_at'])) / 86400);
$daysToReady = (int) floor(((int) strtotime((string) $offer['ready_date']) - (int) strtotime(date('Y-m-d'))) / 86400);
$checks = [
    ['A photo of the item is attached', !empty($offer['photo_path']) ? 'pass' : 'warn',
        !empty($offer['photo_path']) ? 'Check that the photo shows what is offered, in the amount offered.' : 'Sent before photos were required. Ask the donor for one.'],
    ['The offer fits the need', 'info', 'The family asked for ' . $offer['need'] . ' (' . $offer['quantity_text'] . ') for ' . (int) $offer['people'] . ' people. The offer is ' . (int) $offer['quantity'] . ' ' . $offer['offer'] . '.'],
    ['The need is still open', in_array($offer['need_status'], ['pending', 'in_progress'], true) ? 'pass' : 'warn', 'The request is ' . str_replace('_', ' ', (string) $offer['need_status']) . '.'],
    ['Ready soon', $daysToReady <= 3 ? 'pass' : 'warn', $daysToReady <= 0 ? 'Ready now.' : 'Ready in ' . $daysToReady . ' day(s), on ' . format_date($offer['ready_date'], true) . '.'],
    ['Donor delivered other offers', $delivered > 0 ? 'pass' : 'info', $delivered > 0 ? $delivered . ' other offer(s) delivered.' : 'First offer, or none delivered yet.'],
    ['No other offers declined', $declined === 0 ? 'pass' : 'warn', $declined === 0 ? '' : $declined . ' other offer(s) were declined.'],
    ['The account is not brand new', $ageDays >= 7 ? 'pass' : 'info', 'Joined ' . time_ago((string) $history['user']['created_at']) . '.'],
];

html_head('Review donation offer · Circlo admin', 'Check a donation offer and its photo.', '../');
render_header_admin('admin', '');
begin_admin('donations');
?>
<a class="back-link" href="donations.php"><span aria-hidden="true">←</span> Back to Donation offers</a>
<div class="page-head"><p class="eyebrow eyebrow--needs">Admin</p><h1>Review donation offer</h1><p class="lead">Check the photo, the need it answers and the donor's history, then decide.</p></div>
<?php render_form_error(); ?>
<div class="detail review-detail">
  <?php if (!empty($offer['photo_path'])): ?>
    <a href="../<?= e($offer['photo_path']) ?>" target="_blank" rel="noopener"><img class="detail-photo" src="../<?= e($offer['photo_path']) ?>" alt="Photo of <?= e($offer['offer']) ?> from <?= e($offer['full_name']) ?>"></a>
  <?php else: ?>
    <div class="detail-photo" role="img" aria-label="No photo"><p class="detail-photo__empty"><?= icon_svg('../', 'camera', 'icon icon--lg') ?><br>No photo (sent before photos were required)</p></div>
  <?php endif; ?>
  <section class="info-panel" aria-labelledby="offer-title">
    <div class="info-panel__head"><h2 id="offer-title"><?= (int) $offer['quantity'] ?> <?= e($offer['offer']) ?></h2></div>
    <?= status_badge((string) $offer['status'], '../') ?>
    <dl class="detail-list">
      <dt>From</dt><dd><?= e($offer['full_name']) ?></dd>
      <dt>Offered</dt><dd><?= time_tag((string) $offer['created_at'], true) ?></dd>
      <dt>For the need</dt><dd><a class="link" href="review-assistance.php?id=<?= (int) $offer['request_id'] ?>"><?= e($offer['need']) ?></a> · <?= e(zone_label((string) $offer['need_zone'])) ?></dd>
      <dt>How it gets there</dt><dd><?= e(ucfirst((string) $offer['delivery'])) ?></dd>
      <dt>Ready</dt><dd><?= e(format_date($offer['ready_date'], true)) ?></dd>
      <?php if (!empty($offer['reviewed_at'])): ?><dt>Last review</dt><dd><?= e((string) ($offer['reviewer_name'] ?? 'An admin')) ?> · <?= time_tag((string) $offer['reviewed_at'], true) ?></dd><?php endif; ?>
    </dl>
    <?php if (!empty($offer['note'])): ?><p><strong>Donor's note:</strong> <?= e((string) $offer['note']) ?></p><?php endif; ?>
  </section>
</div>
<div class="review-grid">
  <?php render_review_checklist($checks, '../'); ?>
  <?php render_member_history($history, '../', 'Donor history'); ?>
</div>
<form class="form" action="review-donation.php?id=<?= $id ?>" method="post" data-validate>
  <?= csrf_field() ?>
  <input type="hidden" name="offer_id" value="<?= $id ?>">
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
    <label class="field__label" for="note">Note to the donor</label>
    <textarea class="field__input" id="note" name="note" maxlength="300" aria-describedby="note-help note-error"><?= old('note') ?></textarea>
    <p class="field__help" id="note-help">Required if you decline. The donor sees it in My activity.</p>
    <?php error_block('note-error', 'note'); ?>
  </div>
  <div class="form__actions">
    <button class="btn btn--primary" type="submit">Save decision</button>
    <a class="btn btn--secondary" href="donations.php">Cancel</a>
  </div>
</form>
<?php end_admin(); html_end(['../js/form-validate.js']); ?>
