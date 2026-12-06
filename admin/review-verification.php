<?php
require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_admin();
$admin = current_user();
$id = (int) ($_GET['id'] ?? $_POST['verification_id'] ?? 0);
$stmt = db()->prepare(
    'SELECT v.*, u.full_name, r.full_name AS reviewer_name
     FROM item_verifications v
     JOIN users u ON u.user_id = v.requested_by
     LEFT JOIN users r ON r.user_id = v.reviewed_by
     WHERE v.verification_id = ?'
);
$stmt->execute([$id]);
$request = $stmt->fetch();
$item = $request ? fetch_item((int) $request['item_id']) : null;
if (!$request || !$item) {
    show_not_found('../', 'Request not found', 'That verification request is not in Circlo.', 'verifications.php', 'Back to Item verifications');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $decision = one_of($_POST['status'] ?? '', ['approved', 'rejected']);
    $note = clean_text($_POST['note'] ?? '', 300);
    set_old(['status' => $decision, 'note' => $note]);
    if ($request['status'] !== 'pending') {
        set_form_error('This request was already reviewed.');
        redirect_to('review-verification.php?id=' . $id);
    }
    $errors = [];
    if ($decision === '') {
        $errors['status'] = 'Choose Approve or Reject.';
    }
    if ($decision === 'rejected' && $note === '') {
        $errors['note'] = 'Tell the owner why, so they can fix it and ask again.';
    }
    if ($errors) {
        set_errors($errors);
    } else {
        $pdo = db();
        $pdo->beginTransaction();
        $pdo->prepare(
            "UPDATE item_verifications SET status = ?, review_note = ?, reviewed_by = ?, reviewed_at = NOW()
             WHERE verification_id = ? AND status = 'pending'"
        )->execute([$decision, $note !== '' ? $note : null, (int) $admin['user_id'], $id]);
        if ($decision === 'approved') {
            $pdo->prepare('UPDATE items SET verified_at = NOW() WHERE item_id = ?')->execute([(int) $item['item_id']]);
        }
        $pdo->commit();
        log_activity((int) $admin['user_id'], $decision === 'approved' ? 'Verified an item' : 'Rejected an item verification', 'verifications', $id, $item['title']);
        redirect_done('verifications.php', 'saved');
    }
}

$history = member_history((int) $request['requested_by']);
$otherRequests = scalar('SELECT COUNT(*) FROM item_verifications WHERE requested_by = ? AND verification_id <> ?', [(int) $request['requested_by'], $id]);
$rejectedBefore = scalar("SELECT COUNT(*) FROM item_verifications WHERE item_id = ? AND status = 'rejected' AND verification_id <> ?", [(int) $item['item_id'], $id]);
$hiddenItems = scalar("SELECT COUNT(*) FROM items WHERE owner_id = ? AND hidden_reason = 'hidden_by_admin'", [(int) $request['requested_by']]);
$ageDays = (int) floor((time() - (int) strtotime((string) $history['user']['created_at'])) / 86400);
$checks = [
    ['The item has a photo', !empty($item['image_path']) ? 'pass' : 'warn', !empty($item['image_path']) ? 'Compare the photo with the description.' : 'No photo. Ask the owner for one before you approve.'],
    ['The owner\'s email is verified', $history['user']['email_verified_at'] ? 'pass' : 'warn', ''],
    ['The account is not brand new', $ageDays >= 7 ? 'pass' : 'warn', 'Joined ' . time_ago((string) $history['user']['created_at']) . '.'],
    ['No listings hidden by admins', $hiddenItems === 0 ? 'pass' : 'warn', $hiddenItems === 0 ? '' : $hiddenItems . ' of their listings were hidden before.'],
    ['Not rejected before', $rejectedBefore === 0 ? 'pass' : 'warn', $rejectedBefore === 0 ? '' : 'This item was rejected ' . $rejectedBefore . ' time(s) before.'],
    ['The details answer the reason', 'info', 'Read the owner\'s details above. Ask for receipts, a serial number or a video call if unsure.'],
];

html_head('Review verification · Circlo admin', 'Check an item whose owner asked for verification.', '../');
render_header_admin('admin', '');
begin_admin('verifications');
?>
<a class="back-link" href="verifications.php"><span aria-hidden="true">←</span> Back to Item verifications</a>
<div class="page-head"><p class="eyebrow">Admin</p><h1>Review verification</h1><p class="lead">Check the item and its owner, then approve or reject. Approved items show a Verified badge.</p></div>
<?php render_form_error(); ?>
<section class="info-panel form-context" aria-labelledby="request-title">
  <div class="info-panel__head"><h2 id="request-title"><?= e($item['title']) ?></h2></div>
  <div class="badge-row"><?= status_badge((string) $request['status'], '../') ?><?= status_badge((string) $item['listing_status'], '../') ?></div>
  <dl class="detail-list">
    <dt>Owner asks to check</dt><dd><?= e(verification_reason_label((string) $request['reason'])) ?></dd>
    <dt>Requested</dt><dd><?= time_tag((string) $request['created_at'], true) ?></dd>
    <dt>Item posted</dt><dd><?= time_tag((string) $item['created_at'], true) ?></dd>
    <dt>Category</dt><dd><?= e($item['category_name']) ?> · <?= e(listing_phrase((string) $item['listing_type'])) ?> · Qty <?= (int) $item['quantity'] ?></dd>
    <dt>Location</dt><dd><?= e(zone_label((string) $item['zone'])) ?></dd>
    <dt>Other requests</dt><dd><?= $otherRequests ?> from this owner</dd>
    <?php if ($request['status'] !== 'pending'): ?>
      <dt>Reviewed</dt><dd><?= e((string) ($request['reviewer_name'] ?? 'An admin')) ?> · <?= time_tag((string) $request['reviewed_at'], true) ?></dd>
    <?php endif; ?>
  </dl>
  <p><strong>Owner's details:</strong> <?= e($request['details']) ?></p>
  <p><strong>Item description:</strong> <?= e((string) $item['description']) ?></p>
  <?php if (!empty($item['image_path'])): ?>
    <img class="detail-photo" src="../<?= e($item['image_path']) ?>" alt="Photo of <?= e($item['title']) ?>">
  <?php endif; ?>
  <a class="link" href="../item.php?id=<?= (int) $item['item_id'] ?>">Open the item page</a>
</section>
<div class="review-grid">
  <?php render_review_checklist($checks, '../'); ?>
  <?php render_member_history($history, '../', 'Owner history'); ?>
</div>
<?php if ($request['status'] === 'pending'): ?>
<form class="form" action="review-verification.php?id=<?= $id ?>" method="post" data-validate>
  <?= csrf_field() ?>
  <input type="hidden" name="verification_id" value="<?= $id ?>">
  <fieldset class="field field--group">
    <legend class="field__legend">Decision (required)</legend>
    <div class="field__choices">
      <label class="choice" for="status-approved"><input type="radio" id="status-approved" name="status" value="approved" required<?= chosen('status', 'approved') ?>> Approve</label>
      <label class="choice" for="status-rejected"><input type="radio" id="status-rejected" name="status" value="rejected"<?= chosen('status', 'rejected') ?>> Reject</label>
    </div>
    <?php error_block('status-error', 'status'); ?>
  </fieldset>
  <div class="field field--long">
    <label class="field__label" for="note">Note to the owner</label>
    <textarea class="field__input" id="note" name="note" maxlength="300" aria-describedby="note-help note-error"><?= old('note') ?></textarea>
    <p class="field__help" id="note-help">Required if you reject. Say what is missing, so they can fix it and ask again.</p>
    <?php error_block('note-error', 'note'); ?>
  </div>
  <div class="form__actions">
    <button class="btn btn--primary" type="submit">Save decision</button>
    <a class="btn btn--secondary" href="verifications.php">Cancel</a>
  </div>
</form>
<?php elseif (!empty($request['review_note'])): ?>
  <p class="info-panel__note">Note to the owner: <?= e($request['review_note']) ?></p>
<?php endif; ?>
<?php end_admin(); html_end(['../js/form-validate.js']); ?>
