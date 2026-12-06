<?php
require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_member();
$user = current_user();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $need = clean_text($_POST['need'] ?? '', 80);
    $quantity = clean_text($_POST['quantity'] ?? '', 40);
    $type = one_of($_POST['incident_type'] ?? '', array_keys(incident_types()));
    $people = (int) ($_POST['people'] ?? 0);
    $zone = one_of($_POST['location'] ?? '', array_keys(zones()));
    $urgency = one_of($_POST['urgency'] ?? '', ['high', 'medium', 'low']);
    $details = clean_text($_POST['details'] ?? '', 500);
    set_old(compact('need', 'quantity') + [
        'incident_type' => $type,
        'people' => (string) $people,
        'location' => $zone,
        'urgency' => $urgency,
        'details' => $details,
    ]);
    $errors = [];
    if ($need === '') {
        $errors['need'] = 'Say what you need.';
    }
    if ($quantity === '') {
        $errors['quantity'] = 'Say how many you need.';
    }
    if ($type === '') {
        $errors['incident_type'] = 'Choose the kind of incident.';
    }
    if ($people < 1 || $people > 99) {
        $errors['people'] = 'Enter a number from 1 to 99.';
    }
    if ($zone === '') {
        $errors['location'] = 'Choose your zone.';
    }
    if ($urgency === '') {
        $errors['urgency'] = 'Choose how urgent this is.';
    }
    if ($errors) {
        set_errors($errors);
    } else {
        $uid = (int) $user['user_id'];
        $pdo = db();
        $pdo->beginTransaction();
        lock_user_row($uid);
        $open = $pdo->prepare(
            "SELECT need FROM assistance_requests WHERE requester_id = ? AND status IN ('pending', 'in_progress')"
        );
        $open->execute([$uid]);
        $openNeeds = array_map('mb_strtolower', $open->fetchAll(PDO::FETCH_COLUMN));
        if (in_array(mb_strtolower($need), $openNeeds, true)) {
            $errors['need'] = 'You already asked for this. You can follow it in Donations and reports.';
        } elseif (count($openNeeds) >= 3) {
            $errors['need'] = 'You already have 3 open requests for help. Wait until one is resolved before asking again.';
        } elseif (too_many_recent('assistance_requests', $uid)) {
            $errors['need'] = rate_limit_message();
        }
        if ($errors) {
            $pdo->rollBack();
            set_errors($errors);
        } else {
            $stmt = $pdo->prepare(
                'INSERT INTO assistance_requests (requester_id, need, quantity_text, incident_type, people, zone, urgency, details)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([$uid, $need, $quantity, $type, $people, $zone, $urgency, $details !== '' ? $details : null]);
            $needId = (int) $pdo->lastInsertId();
            $pdo->commit();
            log_activity($uid, 'Asked for help', 'donations', $needId, $need);
            redirect_done('donations-reports.php', 'help');
        }
    }
}

html_head('Ask for help · Circlo', 'Tell neighbors what your family needs after a disaster.', '../');
render_header_member('member', 'disaster');
?>
<main id="main" class="page"><div class="container">
  <a class="back-link" href="disaster-help.php"><span aria-hidden="true">←</span> Back to Disaster help</a>
  <div class="page-head">
    <p class="eyebrow eyebrow--needs">Disaster help</p>
    <h1>Ask for help</h1>
    <p class="lead">Tell neighbors what your family needs. The most urgent requests are shown first.</p>
  </div>
  <form class="form" action="ask-for-help.php" method="post" data-validate>
    <?= csrf_field() ?>
    <div class="field">
      <label class="field__label" for="need">What you need (required)</label>
      <input class="field__input" type="text" id="need" name="need" required maxlength="80" value="<?= old('need') ?>" placeholder="e.g. Blankets for a family of 8" data-error-required="Say what you need.">
      <?php error_block('need-error', 'need'); ?>
    </div>
    <div class="field">
      <label class="field__label" for="quantity">How many (required)</label>
      <input class="field__input" type="text" id="quantity" name="quantity" required maxlength="40" value="<?= old('quantity') ?>" placeholder="e.g. 10 blankets" data-error-required="Say how many you need.">
      <?php error_block('quantity-error', 'quantity'); ?>
    </div>
    <div class="field">
      <label class="field__label" for="incident-type">Incident (required)</label>
      <select class="field__input" id="incident-type" name="incident_type" required>
        <option value="">Select a type</option>
        <?php foreach (incident_types() as $value => $label): ?>
          <option value="<?= e($value) ?>"<?= picked('incident_type', $value) ?>><?= e($label) ?></option>
        <?php endforeach; ?>
      </select>
      <?php error_block('incident-type-error', 'incident_type'); ?>
    </div>
    <div class="field">
      <label class="field__label" for="people">People affected (required)</label>
      <input class="field__input" type="number" id="people" name="people" required min="1" max="99" value="<?= old('people') ?>" data-error-range="Enter a number from 1 to 99.">
      <?php error_block('people-error', 'people'); ?>
    </div>
    <div class="field">
      <label class="field__label" for="location">Location (required)</label>
      <select class="field__input" id="location" name="location" required>
        <?php zone_options('location'); ?>
      </select>
      <?php error_block('location-error', 'location'); ?>
    </div>
    <fieldset class="field field--group">
      <legend class="field__legend">Urgency (required)</legend>
      <div class="field__choices">
        <label class="choice" for="urgency-high"><input type="radio" id="urgency-high" name="urgency" value="high" required<?= chosen('urgency', 'high') ?>> High</label>
        <label class="choice" for="urgency-medium"><input type="radio" id="urgency-medium" name="urgency" value="medium"<?= chosen('urgency', 'medium') ?>> Medium</label>
        <label class="choice" for="urgency-low"><input type="radio" id="urgency-low" name="urgency" value="low"<?= chosen('urgency', 'low') ?>> Low</label>
      </div>
      <?php error_block('urgency-error', 'urgency'); ?>
    </fieldset>
    <div class="field field--long">
      <label class="field__label" for="details">Details</label>
      <textarea class="field__input" id="details" name="details" maxlength="500"><?= old('details') ?></textarea>
    </div>
    <div class="form__actions">
      <button class="btn btn--amber" type="submit" data-loading-label="Sending…">Send request for help</button>
      <a class="btn btn--secondary" href="disaster-help.php">Cancel</a>
    </div>
  </form>
</div></main>
<?php html_end(['../js/form-validate.js']); ?>
