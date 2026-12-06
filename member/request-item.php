<?php
require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_member();
$user = current_user();
$today = date('Y-m-d');
$id = (int) ($_GET['id'] ?? $_POST['item_id'] ?? 0);
$item = $id > 0 ? fetch_item($id) : null;
if (!$item || $item['listing_status'] === 'hidden') {
    show_not_found('../', 'Item not found', 'That item is not available.', 'browse.php', 'Back to Browse items');
}
$notice = '';
if ((int) $item['owner_id'] === (int) $user['user_id']) {
    $notice = 'You cannot request your own item.';
} else {
    $notice = item_request_block_message((int) $item['item_id'], (int) $user['user_id']);
    if ($notice === '' && $item['listing_status'] !== 'available') {
        $notice = 'This item is no longer available.';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $notice === '') {
    csrf_check();
    $message = clean_text($_POST['message'] ?? '', 300);
    $pickup = clean_text($_POST['pickup_date'] ?? '', 10);
    set_old(['message' => $message, 'pickup_date' => $pickup]);
    $errors = [];
    if ((int) $item['owner_id'] === (int) $user['user_id']) {
        $errors['message'] = 'You cannot request your own item.';
    } elseif ($item['listing_status'] !== 'available') {
        $errors['message'] = 'This item is no longer available.';
    }
    if (strlen($message) < 10) {
        $errors['message'] = 'Write at least 10 characters.';
    }
    if ($pickup !== '') {
        if (!valid_date($pickup)) {
            $errors['pickup_date'] = 'Enter a real date.';
        } elseif ($pickup < $today) {
            $errors['pickup_date'] = 'Pick-up date cannot be in the past. Choose today or a future date.';
        }
    }
    if ($errors) {
        set_errors($errors);
    } else {
        $uid = (int) $user['user_id'];
        $pdo = db();
        $pdo->beginTransaction();
        lock_user_row($uid);
        $status = $pdo->prepare('SELECT listing_status FROM items WHERE item_id = ? FOR UPDATE');
        $status->execute([(int) $item['item_id']]);
        $blocked = item_request_block_message((int) $item['item_id'], $uid);
        if ($status->fetchColumn() !== 'available') {
            $errors['message'] = 'This item is no longer available.';
        } elseif ($blocked !== '') {
            $errors['message'] = $blocked;
        } elseif (too_many_recent('item_requests', $uid)) {
            $errors['message'] = rate_limit_message();
        }
        if ($errors) {
            $pdo->rollBack();
            set_errors($errors);
        } else {
            $stmt = $pdo->prepare(
                'INSERT INTO item_requests (item_id, requester_id, message, pickup_date) VALUES (?, ?, ?, ?)'
            );
            $stmt->execute([
                (int) $item['item_id'],
                $uid,
                $message,
                $pickup !== '' ? $pickup : null,
            ]);
            $requestId = (int) $pdo->lastInsertId();
            record_request_event($requestId, 'pending', $uid);
            $pdo->commit();
            log_activity($uid, 'Requested an item', 'requests', $requestId, $item['title']);
            redirect_done('requests.php', 'requested');
        }
    }
}

html_head('Request an item · Circlo', 'Ask a neighbor for an item they are giving or lending.', '../');
render_header_member('member', 'browse');
?>
<main id="main" class="page"><div class="container">
  <a class="back-link" href="item.php?id=<?= (int) $item['item_id'] ?>"><span aria-hidden="true">←</span> Back to <?= e($item['title']) ?></a>
  <div class="page-head">
    <p class="eyebrow">Everyday sharing</p>
    <h1>Request this item</h1>
    <p class="lead">Send <?= e(first_name((string) $item['owner_name'])) ?> a short message to ask for it.</p>
  </div>
  <section class="form-context" aria-labelledby="item-title">
    <h2 class="visually-hidden" id="item-title">The item you're requesting</h2>
    <a class="item-card item-card--row" href="item.php?id=<?= (int) $item['item_id'] ?>">
      <?php if (!empty($item['image_path'])): ?>
        <img class="item-card__photo item-card__photo--img" src="../<?= e($item['image_path']) ?>" alt="" loading="lazy" decoding="async">
      <?php else: ?>
        <div class="item-card__photo" role="img" aria-label="Photo coming soon"></div>
      <?php endif; ?>
      <div class="item-card__body">
        <h3 class="item-card__title"><?= e($item['title']) ?></h3>
        <p class="item-card__meta"><?= e(listing_phrase((string) $item['listing_type'])) ?> · <?= e(zone_label((string) $item['zone'])) ?> · Posted by <?= e($item['owner_name']) ?></p>
        <?= status_badge((string) $item['listing_status'], '../') ?>
      </div>
    </a>
  </section>
  <?php if ($notice !== ''): ?>
  <section class="message-panel">
    <p class="lead"><?= e($notice) ?></p>
    <a class="btn btn--primary" href="requests.php">Go to Requests</a>
    <a class="btn btn--secondary" href="browse.php">Back to Browse items</a>
  </section>
  <?php else: ?>
  <form class="form" action="request-item.php?id=<?= (int) $item['item_id'] ?>" method="post" data-validate>
    <?= csrf_field() ?>
    <input type="hidden" name="item_id" value="<?= (int) $item['item_id'] ?>">
    <div class="field field--long">
      <label class="field__label" for="message">Message to <?= e(first_name((string) $item['owner_name'])) ?> (required)</label>
      <textarea class="field__input" id="message" name="message" required minlength="10" maxlength="300" aria-describedby="message-help message-error" data-error-required="Write a short message to the owner." data-error-minlength="Write at least 10 characters."><?= old('message') ?></textarea>
      <p class="field__help" id="message-help">Say why you need it and when you could pick it up.</p>
      <?php error_block('message-error', 'message'); ?>
    </div>
    <div class="field">
      <label class="field__label" for="pickup-date">Pick-up date</label>
      <input class="field__input" type="date" id="pickup-date" name="pickup_date" min="<?= e($today) ?>" value="<?= old('pickup_date') ?>" aria-describedby="pickup-date-help pickup-date-error" data-error-min="Pick-up date cannot be in the past. Choose today or a future date.">
      <p class="field__help" id="pickup-date-help">Optional. Choose today or a future day you could collect it.</p>
      <?php error_block('pickup-date-error', 'pickup_date'); ?>
    </div>
    <div class="form__actions">
      <button class="btn btn--primary" type="submit" data-loading-label="Sending…">Send request</button>
      <a class="btn btn--secondary" href="item.php?id=<?= (int) $item['item_id'] ?>">Cancel</a>
    </div>
  </form>
  <?php endif; ?>
</div></main>
<?php html_end(['../js/form-validate.js']); ?>
