<?php
require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_member();
$user = current_user();
$requestId = (int) ($_GET['request'] ?? $_POST['request_id'] ?? 0);

$load = db()->prepare(
    'SELECT r.*, i.title, i.owner_id, i.listing_type, u.full_name AS requester_name, h.handover_id
     FROM item_requests r
     JOIN items i ON i.item_id = r.item_id
     JOIN users u ON u.user_id = r.requester_id
     LEFT JOIN handovers h ON h.request_id = r.request_id
     WHERE r.request_id = ?'
);
$load->execute([$requestId]);
$request = $requestId > 0 ? $load->fetch() : null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $date = clean_text($_POST['handover_date'] ?? '', 10);
    $outcome = one_of($_POST['outcome'] ?? '', ['given', 'lent']);
    $return = clean_text($_POST['return_date'] ?? '', 10);
    $place = clean_text($_POST['place'] ?? '', 80);
    $notes = clean_text($_POST['notes'] ?? '', 300);
    set_old([
        'handover_date' => $date,
        'outcome' => $outcome,
        'return_date' => $return,
        'place' => $place,
        'notes' => $notes,
    ]);
    $errors = [];
    if (!$request || (int) $request['owner_id'] !== (int) $user['user_id']) {
        $errors['handover_date'] = 'That request could not be found.';
    } elseif ($request['status'] !== 'accepted' || $request['handover_id']) {
        $errors['handover_date'] = 'This request is not waiting for a handover.';
    }
    if (!valid_date($date)) {
        $errors['handover_date'] = 'Enter the day you handed it over.';
    }
    if ($outcome === '') {
        $errors['outcome'] = 'Choose given or lent.';
    }
    if ($outcome === 'lent' && !valid_date($return)) {
        $errors['return_date'] = 'Enter the day it should come back.';
    }
    if ($errors) {
        set_errors($errors);
    } else {
        $pdo = db();
        $pdo->beginTransaction();
        try {
            $pdo->prepare(
                'INSERT INTO handovers (request_id, handover_date, outcome, return_date, place, notes) VALUES (?, ?, ?, ?, ?, ?)'
            )->execute([$requestId, $date, $outcome, $outcome === 'lent' ? $return : null, $place !== '' ? $place : null, $notes !== '' ? $notes : null]);
            $pdo->prepare("UPDATE item_requests SET status = 'completed' WHERE request_id = ?")->execute([$requestId]);
            record_request_event($requestId, 'completed', (int) $user['user_id'], $outcome === 'lent' ? 'Lent' : 'Given');
            $pdo->prepare('UPDATE items SET listing_status = ? WHERE item_id = ? AND owner_id = ?')
                ->execute([$outcome, (int) $request['item_id'], (int) $user['user_id']]);
            $pdo->commit();
            log_activity((int) $user['user_id'], 'Recorded a handover', 'requests', $requestId, $request['title'] . ' ' . $outcome);
            redirect_done('requests.php', 'handover');
        } catch (Throwable $error) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            log_error($error->getMessage());
            set_form_error('The handover could not be saved. Please try again.');
        }
    }
}

$records = db()->prepare(
    'SELECT h.*, i.title, requester.full_name AS requester_name
     FROM handovers h
     JOIN item_requests r ON r.request_id = h.request_id
     JOIN items i ON i.item_id = r.item_id
     JOIN users requester ON requester.user_id = r.requester_id
     WHERE i.owner_id = ? OR r.requester_id = ?
     ORDER BY h.handover_date DESC'
);
$records->execute([(int) $user['user_id'], (int) $user['user_id']]);
$handovers = $records->fetchAll();

html_head('Handover · Circlo', 'Record when you handed an item over to a neighbor.', '../');
render_header_member('member', '');
?>
<main id="main" class="page"><div class="container">
  <a class="back-link" href="requests.php"><span aria-hidden="true">←</span> Back to Requests</a>
  <div class="page-head">
    <p class="eyebrow">My activity</p>
    <h1><?= $request && (int) $request['owner_id'] === (int) $user['user_id'] && $request['status'] === 'accepted' && !$request['handover_id'] ? 'Record a handover' : 'Handovers' ?></h1>
    <p class="lead"><?php if ($request && (int) $request['owner_id'] === (int) $user['user_id'] && $request['status'] === 'accepted' && !$request['handover_id']): ?>Note when you handed over your <?= e($request['title']) ?> to <?= e($request['requester_name']) ?>.<?php else: ?>Handovers you recorded, and ones still waiting.<?php endif; ?></p>
  </div>
  <?php member_tabs('handover'); ?>
  <?php render_form_error(); ?>
  <?php if ($request && (int) $request['owner_id'] === (int) $user['user_id'] && $request['status'] === 'accepted' && !$request['handover_id']): ?>
  <form class="form" action="handover.php?request=<?= (int) $request['request_id'] ?>" method="post" data-validate>
    <?= csrf_field() ?>
    <input type="hidden" name="request_id" value="<?= (int) $request['request_id'] ?>">
    <div class="field">
      <label class="field__label" for="handover-date">Handover date (required)</label>
      <input class="field__input" type="date" id="handover-date" name="handover_date" required value="<?= old('handover_date') ?>" data-error-required="Enter the day you handed it over.">
      <?php error_block('handover-date-error', 'handover_date'); ?>
    </div>
    <fieldset class="field field--group">
      <legend class="field__legend">What happened (required)</legend>
      <div class="field__choices">
        <label class="choice" for="outcome-given"><input type="radio" id="outcome-given" name="outcome" value="given" required<?= chosen('outcome', 'given', 'given') ?>> Given</label>
        <label class="choice" for="outcome-lent"><input type="radio" id="outcome-lent" name="outcome" value="lent"<?= chosen('outcome', 'lent') ?>> Lent</label>
      </div>
      <?php error_block('outcome-error', 'outcome'); ?>
    </fieldset>
    <div class="field">
      <label class="field__label" for="return-date">Return by</label>
      <input class="field__input" type="date" id="return-date" name="return_date" value="<?= old('return_date') ?>" aria-describedby="return-date-help">
      <p class="field__help" id="return-date-help">Required when the item is lent.</p>
      <?php error_block('return-date-error', 'return_date'); ?>
    </div>
    <div class="field">
      <label class="field__label" for="place">Place</label>
      <input class="field__input" type="text" id="place" name="place" maxlength="80" value="<?= old('place') ?>" placeholder="e.g. Barangay hall">
    </div>
    <div class="field field--long">
      <label class="field__label" for="notes">Notes</label>
      <textarea class="field__input" id="notes" name="notes" maxlength="300"><?= old('notes') ?></textarea>
    </div>
    <div class="form__actions">
      <button class="btn btn--primary" type="submit" data-loading-label="Saving…">Save handover</button>
      <a class="btn btn--secondary" href="requests.php">Cancel</a>
    </div>
  </form>
  <?php endif; ?>
  <div class="table-wrap">
    <table class="table">
      <caption class="visually-hidden">Handover records</caption>
      <thead><tr><th scope="col">Item</th><th scope="col">With</th><th scope="col">Date</th><th scope="col">Outcome</th></tr></thead>
      <tbody>
        <?php if (!$handovers): ?><tr><td class="table__empty" colspan="4"><p>No handovers recorded yet.</p></td></tr><?php endif; ?>
        <?php foreach ($handovers as $row): ?>
          <tr>
            <td class="table__primary"><?= e($row['title']) ?></td>
            <td><?= e($row['requester_name']) ?></td>
            <td><?= e(format_date($row['handover_date'], true)) ?></td>
            <td><?= status_badge((string) $row['outcome'], '../') ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div></main>
<?php html_end(['../js/form-validate.js']); ?>
