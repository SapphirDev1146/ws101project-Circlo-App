<?php
require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_login();
$user = current_user();
$id = (int) ($_GET['id'] ?? $_POST['item_id'] ?? 0);
$item = $id > 0 ? fetch_item($id) : null;
if (!$item || $item['listing_status'] === 'hidden') {
    show_not_found('../', 'Item not found', 'That item is not available.', 'browse.php', 'Back to Browse items');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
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
    if ($pickup !== '' && !valid_date($pickup)) {
        $errors['pickup_date'] = 'Enter a real date.';
    }
    $dup = db()->prepare(
        "SELECT request_id FROM item_requests WHERE item_id = ? AND requester_id = ? AND status = 'pending'"
    );
    $dup->execute([(int) $item['item_id'], (int) $user['user_id']]);
    if ($dup->fetch()) {
        $errors['message'] = 'You already have a pending request for this item.';
    }
    if ($errors) {
        set_errors($errors);
    } else {
        $stmt = db()->prepare(
            'INSERT INTO item_requests (item_id, requester_id, message, pickup_date) VALUES (?, ?, ?, ?)'
        );
        $stmt->execute([
            (int) $item['item_id'],
            (int) $user['user_id'],
            $message,
            $pickup !== '' ? $pickup : null,
        ]);
        log_activity((int) $user['user_id'], 'Requested an item', 'requests', (int) db()->lastInsertId(), $item['title']);
        redirect_done('requests.php', 'requested');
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
      <div class="item-card__photo" role="img" aria-label="Photo coming soon"></div>
      <div class="item-card__body">
        <h3 class="item-card__title"><?= e($item['title']) ?></h3>
        <p class="item-card__meta"><?= e(listing_phrase((string) $item['listing_type'])) ?> · <?= e(zone_label((string) $item['zone'])) ?> · Posted by <?= e($item['owner_name']) ?></p>
        <?= status_badge((string) $item['listing_status'], '../') ?>
      </div>
    </a>
  </section>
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
      <input class="field__input" type="date" id="pickup-date" name="pickup_date" value="<?= old('pickup_date') ?>" aria-describedby="pickup-date-help">
      <p class="field__help" id="pickup-date-help">Optional. A day you could collect it.</p>
      <?php error_block('pickup-date-error', 'pickup_date'); ?>
    </div>
    <div class="form__actions">
      <button class="btn btn--primary" type="submit" data-loading-label="Sending…">Send request</button>
      <a class="btn btn--secondary" href="item.php?id=<?= (int) $item['item_id'] ?>">Cancel</a>
    </div>
  </form>
</div></main>
<?php html_end(['../js/form-validate.js']); ?>
