<?php
require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_member();
$user = current_user();
$needId = (int) ($_GET['need'] ?? $_POST['need_id'] ?? 0);
$need = $needId > 0 ? fetch_need($needId) : null;
if (!$need || in_array($need['status'], ['resolved', 'declined'], true)) {
    show_not_found('../', 'Need not found', 'That request is not open.', 'disaster-help.php', 'Back to Disaster help');
}
$uid = (int) $user['user_id'];
$blocked = '';
if ((int) $need['requester_id'] === $uid) {
    $blocked = 'This is your own request for help, so you cannot offer a donation to it.';
} elseif (open_offer_exists($needId, $uid)) {
    $blocked = 'You already offered help for this need. You can follow your offer in Donations and reports.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $blocked === '') {
    csrf_check();
    $offer = clean_text($_POST['offer'] ?? '', 80);
    $quantity = (int) ($_POST['quantity'] ?? 0);
    $delivery = one_of($_POST['delivery'] ?? '', ['drop-off', 'pick-up']);
    $ready = clean_text($_POST['ready_date'] ?? '', 10);
    $note = clean_text($_POST['note'] ?? '', 300);
    set_old([
        'offer' => $offer,
        'quantity' => (string) $quantity,
        'delivery' => $delivery,
        'ready_date' => $ready,
        'note' => $note,
    ]);
    $errors = [];
    if ($offer === '') {
        $errors['offer'] = 'Say what you are offering.';
    }
    if ($quantity < 1 || $quantity > 999) {
        $errors['quantity'] = 'Enter a number from 1 to 999.';
    }
    if ($delivery === '') {
        $errors['delivery'] = 'Choose drop-off or pick-up.';
    }
    if (!valid_date($ready)) {
        $errors['ready_date'] = 'Enter the day it will be ready.';
    } elseif ($ready < date('Y-m-d')) {
        $errors['ready_date'] = 'The ready date cannot be in the past.';
    }
    // A photo is required: it shows the offer is real and lets the admin check it.
    $photo = upload_photo($_FILES['photo'] ?? [], 'donations');
    if (upload_error() !== '') {
        $errors['photo'] = upload_error();
    } elseif ($photo === null) {
        $errors['photo'] = 'Add a photo of what you are offering.';
    }
    if ($errors) {
        discard_upload($photo);
        set_errors($errors);
    } else {
        $pdo = db();
        $pdo->beginTransaction();
        lock_user_row($uid);
        $status = $pdo->prepare('SELECT status FROM assistance_requests WHERE request_id = ? FOR UPDATE');
        $status->execute([$needId]);
        if (in_array($status->fetchColumn(), ['resolved', 'declined'], true)) {
            $errors['offer'] = 'This need is closed, so it no longer takes offers.';
        } elseif (open_offer_exists($needId, $uid)) {
            $errors['offer'] = 'You already offered help for this need.';
        } elseif (too_many_recent('donation_offers', $uid)) {
            $errors['offer'] = rate_limit_message();
        }
        if ($errors) {
            $pdo->rollBack();
            discard_upload($photo);
            set_errors($errors);
        } else {
            $stmt = $pdo->prepare(
                'INSERT INTO donation_offers (request_id, donor_id, offer, quantity, delivery, ready_date, note, photo_path)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([$needId, $uid, $offer, $quantity, $delivery, $ready, $note !== '' ? $note : null, $photo]);
            $offerId = (int) $pdo->lastInsertId();
            $pdo->commit();
            log_activity($uid, 'Offered a donation', 'donations', $offerId, $quantity . ' ' . $offer);
            redirect_done('donations-reports.php', 'offered');
        }
    }
}

html_head('Offer a donation · Circlo', 'Offer what you can to a family in need after a disaster.', '../');
render_header_member('member', 'disaster');
?>
<main id="main" class="page"><div class="container">
  <a class="back-link" href="disaster-help.php"><span aria-hidden="true">←</span> Back to Disaster help</a>
  <div class="page-head">
    <p class="eyebrow eyebrow--needs">Disaster help</p>
    <h1>Offer a donation</h1>
    <p class="lead">Say what you can give. The family and an admin will see your offer.</p>
  </div>
  <section class="form-context" aria-labelledby="need-title">
    <h2 class="visually-hidden" id="need-title">The need you're helping with</h2>
    <article class="need-card">
      <?= status_badge((string) $need['urgency'], '../') ?>
      <h3><?= e($need['need']) ?></h3>
      <p class="need-card__details"><?= e(need_summary($need)) ?></p>
    </article>
  </section>
  <div class="alert" role="note">
    <svg class="alert__icon" viewBox="0 0 20 20" width="20" height="20" aria-hidden="true" focusable="false" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"><circle cx="10" cy="10" r="8"/><path d="M10 9v5M10 6h.01"/></svg>
    <p>Circlo is not an emergency response service. If someone is in danger, call your local emergency number first.</p>
  </div>
  <?php if ($blocked !== ''): ?>
  <section class="message-panel">
    <p class="lead"><?= e($blocked) ?></p>
    <a class="btn btn--primary" href="donations-reports.php">Go to Donations and reports</a>
    <a class="btn btn--secondary" href="disaster-help.php">Back to Disaster help</a>
  </section>
  <?php else: ?>
  <form class="form" action="offer-donation.php?need=<?= (int) $need['request_id'] ?>" method="post" enctype="multipart/form-data" data-validate>
    <?= csrf_field() ?>
    <input type="hidden" name="need_id" value="<?= (int) $need['request_id'] ?>">
    <div class="field">
      <label class="field__label" for="offer">What you're offering (required)</label>
      <input class="field__input" type="text" id="offer" name="offer" required maxlength="80" value="<?= old('offer') ?>" data-error-required="Say what you are offering.">
      <?php error_block('offer-error', 'offer'); ?>
    </div>
    <div class="field">
      <label class="field__label" for="quantity">Quantity (required)</label>
      <input class="field__input" type="number" id="quantity" name="quantity" required min="1" max="999" value="<?= old('quantity') ?>" data-error-range="Enter a number from 1 to 999.">
      <?php error_block('quantity-error', 'quantity'); ?>
    </div>
    <div class="field">
      <label class="field__label" for="photo">Photo of the item (required)</label>
      <input class="field__input" type="file" id="photo" name="photo" required accept="image/jpeg,image/png" aria-describedby="photo-help photo-error" data-error-required="Add a photo of what you are offering.">
      <p class="field__help" id="photo-help">
        <?= icon_svg('../', 'camera', 'icon icon--sm') ?> A JPG or PNG photo, up to 5 MB. It shows the family and the admin that your offer is real and in good condition, and helps the admin approve it faster.
      </p>
      <?php error_block('photo-error', 'photo'); ?>
    </div>
    <fieldset class="field field--group">
      <legend class="field__legend">How it gets there (required)</legend>
      <div class="field__choices">
        <label class="choice" for="delivery-drop"><input type="radio" id="delivery-drop" name="delivery" value="drop-off" required<?= chosen('delivery', 'drop-off') ?>> Drop-off</label>
        <label class="choice" for="delivery-pickup"><input type="radio" id="delivery-pickup" name="delivery" value="pick-up"<?= chosen('delivery', 'pick-up') ?>> Pick-up</label>
      </div>
      <?php error_block('delivery-error', 'delivery'); ?>
    </fieldset>
    <div class="field">
      <label class="field__label" for="ready-date">Ready date (required)</label>
      <input class="field__input" type="date" id="ready-date" name="ready_date" required min="<?= e(date('Y-m-d')) ?>" value="<?= old('ready_date') ?>">
      <?php error_block('ready-date-error', 'ready_date'); ?>
    </div>
    <div class="field field--long">
      <label class="field__label" for="note">Note</label>
      <textarea class="field__input" id="note" name="note" maxlength="300"><?= old('note') ?></textarea>
    </div>
    <div class="form__actions">
      <button class="btn btn--amber" type="submit" data-loading-label="Sending…">Offer donation</button>
      <a class="btn btn--secondary" href="disaster-help.php">Cancel</a>
    </div>
  </form>
  <?php endif; ?>
</div></main>
<?php html_end(['../js/form-validate.js']); ?>
