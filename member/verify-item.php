<?php
require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_member();
$user = current_user();
$uid = (int) $user['user_id'];
$id = (int) ($_GET['id'] ?? $_POST['item_id'] ?? 0);
$item = $id > 0 ? fetch_item($id) : null;
if (!$item || (int) $item['owner_id'] !== $uid || $item['listing_status'] === 'hidden') {
    show_not_found('../', 'Item not found', 'You can ask to verify only your own items.', 'my-items.php', 'Back to My items');
}

$latest = latest_item_verification((int) $item['item_id']);
$notice = '';
if (!empty($item['verified_at'])) {
    $notice = 'This item is already verified.';
} elseif ($latest && $latest['status'] === 'pending') {
    $notice = 'You already asked to verify this item. An admin will check it soon.';
}
$reasons = verification_reasons();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $notice === '') {
    csrf_check();
    $reason = one_of($_POST['reason'] ?? '', array_keys($reasons));
    $details = clean_text($_POST['details'] ?? '', 500);
    set_old(['reason' => $reason, 'details' => $details]);
    $errors = [];
    if ($reason === '') {
        $errors['reason'] = 'Choose what you want an admin to check.';
    }
    if (mb_strlen($details) < 20) {
        $errors['details'] = 'Write at least 20 characters so the admin knows what to check.';
    }
    if (!$errors && scalar('SELECT COUNT(*) FROM item_verifications WHERE requested_by = ? AND created_at >= NOW() - INTERVAL 1 HOUR', [$uid]) >= 5) {
        $errors['details'] = rate_limit_message();
    }
    if ($errors) {
        set_errors($errors);
    } else {
        $pdo = db();
        $pdo->beginTransaction();
        lock_user_row($uid);
        $open = scalar("SELECT COUNT(*) FROM item_verifications WHERE item_id = ? AND status = 'pending'", [(int) $item['item_id']]);
        if ($open > 0) {
            $pdo->rollBack();
            redirect_done('item.php?id=' . (int) $item['item_id'], 'verify-requested');
        }
        $pdo->prepare('INSERT INTO item_verifications (item_id, requested_by, reason, details) VALUES (?, ?, ?, ?)')
            ->execute([(int) $item['item_id'], $uid, $reason, $details]);
        $verificationId = (int) $pdo->lastInsertId();
        $pdo->commit();
        log_activity($uid, 'Requested item verification', 'verifications', $verificationId, $item['title'] . ' · ' . verification_reason_label($reason));
        redirect_done('item.php?id=' . (int) $item['item_id'], 'verify-requested');
    }
}

html_head('Request verification · Circlo', 'Ask a Circlo admin to check one of your items.', '../');
render_header_member('member', '');
?>
<main id="main" class="page"><div class="container">
  <a class="back-link" href="item.php?id=<?= (int) $item['item_id'] ?>"><span aria-hidden="true">←</span> Back to <?= e($item['title']) ?></a>
  <div class="page-head">
    <p class="eyebrow">Everyday sharing</p>
    <h1>Request verification</h1>
    <p class="lead">Ask a Circlo admin to check this item. Verified items show a badge that neighbors can trust.</p>
  </div>
  <section class="form-context" aria-labelledby="item-title">
    <h2 class="visually-hidden" id="item-title">The item to verify</h2>
    <a class="item-card item-card--row" href="item.php?id=<?= (int) $item['item_id'] ?>">
      <?php if (!empty($item['image_path'])): ?>
        <img class="item-card__photo item-card__photo--img" src="../<?= e($item['image_path']) ?>" alt="" loading="lazy" decoding="async">
      <?php else: ?>
        <div class="item-card__photo" role="img" aria-label="Photo coming soon"></div>
      <?php endif; ?>
      <div class="item-card__body">
        <h3 class="item-card__title"><?= e($item['title']) ?></h3>
        <p class="item-card__meta"><?= e(listing_phrase((string) $item['listing_type'])) ?> · <?= e(zone_label((string) $item['zone'])) ?> · Posted <?= time_tag((string) $item['created_at'], false, true) ?></p>
        <?= status_badge((string) $item['listing_status'], '../') ?>
      </div>
    </a>
  </section>

  <section class="alert why-panel" aria-labelledby="why-title">
    <?= icon_svg('../', 'shield-check', 'icon alert__icon') ?>
    <div class="alert__body">
      <h2 class="alert__title" id="why-title">Why verify an item?</h2>
      <ul class="alert__list">
        <li><strong>Trust:</strong> neighbors can see an admin checked that the item is real and as described.</li>
        <li><strong>Safety:</strong> it catches broken, unsafe or recalled items before someone picks them up.</li>
        <li><strong>Protection against fraud:</strong> fake, stolen or misleading listings are stopped early, which keeps Circlo safe for everyone.</li>
      </ul>
      <p class="table__note">If you edit the item after it is verified, the badge is removed until an admin checks it again.</p>
    </div>
  </section>

  <?php if ($notice !== ''): ?>
  <section class="message-panel">
    <p class="lead"><?= e($notice) ?></p>
    <a class="btn btn--primary" href="item.php?id=<?= (int) $item['item_id'] ?>">Back to the item</a>
  </section>
  <?php else: ?>
  <?php render_form_error(); ?>
  <form class="form" action="verify-item.php?id=<?= (int) $item['item_id'] ?>" method="post" data-validate>
    <?= csrf_field() ?>
    <input type="hidden" name="item_id" value="<?= (int) $item['item_id'] ?>">
    <fieldset class="field field--group">
      <legend class="field__legend">What should the admin check? (required)</legend>
      <div class="field__choices field__choices--stacked">
        <?php foreach ($reasons as $value => [$label, $why]): ?>
          <label class="choice choice--described" for="reason-<?= e($value) ?>">
            <input type="radio" id="reason-<?= e($value) ?>" name="reason" value="<?= e($value) ?>" required<?= chosen('reason', $value) ?> aria-describedby="reason-<?= e($value) ?>-why">
            <span><strong><?= e($label) ?></strong><span class="choice__hint" id="reason-<?= e($value) ?>-why"><?= e($why) ?></span></span>
          </label>
        <?php endforeach; ?>
      </div>
      <?php error_block('reason-error', 'reason'); ?>
    </fieldset>
    <div class="field field--long">
      <label class="field__label" for="details">Tell the admin more (required)</label>
      <textarea class="field__input" id="details" name="details" required minlength="20" maxlength="500" aria-describedby="details-help details-error" data-error-required="Say what the admin should check." data-error-minlength="Write at least 20 characters so the admin knows what to check."><?= old('details') ?></textarea>
      <p class="field__help" id="details-help">For example: brand and model, where you got it, receipts or serial numbers you can show, and any marks or wear.</p>
      <?php error_block('details-error', 'details'); ?>
    </div>
    <div class="form__actions">
      <button class="btn btn--primary" type="submit" data-loading-label="Sending…">Request verification</button>
      <a class="btn btn--secondary" href="item.php?id=<?= (int) $item['item_id'] ?>">Cancel</a>
    </div>
  </form>
  <?php endif; ?>
</div></main>
<?php html_end(['../js/form-validate.js']); ?>
