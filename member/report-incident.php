<?php
require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_login();
$user = current_user();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $type = one_of($_POST['incident_type'] ?? '', array_keys(incident_types()));
    $zone = one_of($_POST['location'] ?? '', array_keys(zones()));
    $date = clean_text($_POST['incident_date'] ?? '', 10);
    $peopleRaw = trim((string) ($_POST['people_affected'] ?? ''));
    $description = clean_text($_POST['description'] ?? '', 1000);
    $mobile = normalize_ph_mobile((string) ($_POST['contact_number'] ?? ''));
    set_old([
        'incident_type' => $type,
        'location' => $zone,
        'incident_date' => $date,
        'people_affected' => $peopleRaw,
        'description' => $description,
        'contact_number' => (string) ($_POST['contact_number'] ?? ''),
    ]);
    $errors = [];
    if ($type === '') {
        $errors['incident_type'] = 'Choose what kind of incident it is.';
    }
    if ($zone === '') {
        $errors['location'] = 'Choose where it happened.';
    }
    if (!valid_date($date) || $date > date('Y-m-d')) {
        $errors['incident_date'] = 'Enter the date it happened.';
    }
    $people = null;
    if ($peopleRaw !== '') {
        if (!ctype_digit($peopleRaw) || (int) $peopleRaw < 1 || (int) $peopleRaw > 9999) {
            $errors['people_affected'] = 'Enter a number from 1 to 9999.';
        } else {
            $people = (int) $peopleRaw;
        }
    }
    if ($description === '') {
        $errors['description'] = 'Describe what happened.';
    }
    if ($mobile === null) {
        $errors['contact_number'] = 'Enter a mobile number like 0917 123 4567.';
    }
    $photo = upload_photo($_FILES['photo'] ?? [], 'incidents');
    if (upload_error() !== '') {
        $errors['photo'] = upload_error();
    }
    if ($errors) {
        discard_upload($photo);
        set_errors($errors);
    } else {
        $uid = (int) $user['user_id'];
        $pdo = db();
        $pdo->beginTransaction();
        lock_user_row($uid);
        $dup = $pdo->prepare(
            "SELECT 1 FROM disaster_incidents
             WHERE reported_by = ? AND incident_type = ? AND zone = ? AND incident_date = ? AND status IN ('reported', 'verified')
             LIMIT 1"
        );
        $dup->execute([$uid, $type, $zone, $date]);
        if ($dup->fetchColumn()) {
            $errors['incident_type'] = 'You already reported this incident. You can follow it in Donations and reports.';
        } elseif (too_many_recent('disaster_incidents', $uid)) {
            $errors['incident_type'] = rate_limit_message();
        }
        if ($errors) {
            $pdo->rollBack();
            discard_upload($photo);
            set_errors($errors);
        } else {
            $stmt = $pdo->prepare(
                'INSERT INTO disaster_incidents (reported_by, incident_type, zone, incident_date, people_affected, description, contact_number, photo_path)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([$uid, $type, $zone, $date, $people, $description, $mobile, $photo]);
            $incidentId = (int) $pdo->lastInsertId();
            $pdo->commit();
            log_activity($uid, 'Reported an incident', 'incidents', $incidentId, incident_label($type) . ' · ' . zone_label($zone));
            redirect_done('donations-reports.php', 'reported');
        }
    }
}

html_head('Report an incident · Circlo', 'Tell your neighbors about a flood, fire or other disaster nearby.', '../');
render_header_member('member', 'disaster');
?>
<main id="main" class="page"><div class="container">
  <a class="back-link" href="disaster-help.php"><span aria-hidden="true">←</span> Back to Disaster help</a>
  <div class="page-head">
    <p class="eyebrow eyebrow--needs">Disaster help</p>
    <h1>Report an incident</h1>
    <p class="lead">Tell Circlo what happened so an admin can check it.</p>
  </div>
  <form class="form" action="report-incident.php" method="post" enctype="multipart/form-data" data-validate>
    <?= csrf_field() ?>
    <div class="field">
      <label class="field__label" for="incident-type">Type of incident (required)</label>
      <select class="field__input" id="incident-type" name="incident_type" required data-error-required="Choose what kind of incident it is.">
        <option value="">Select a type</option>
        <?php foreach (incident_types() as $value => $label): ?>
          <option value="<?= e($value) ?>"<?= picked('incident_type', $value) ?>><?= e($label) ?></option>
        <?php endforeach; ?>
      </select>
      <?php error_block('incident-type-error', 'incident_type'); ?>
    </div>
    <div class="field">
      <label class="field__label" for="location">Location (required)</label>
      <select class="field__input" id="location" name="location" required data-error-required="Choose where it happened.">
        <?php zone_options('location'); ?>
      </select>
      <?php error_block('location-error', 'location'); ?>
    </div>
    <div class="field">
      <label class="field__label" for="incident-date">When it happened (required)</label>
      <input class="field__input" type="date" id="incident-date" name="incident_date" required value="<?= old('incident_date') ?>" data-error-required="Enter the date it happened.">
      <?php error_block('incident-date-error', 'incident_date'); ?>
    </div>
    <div class="field">
      <label class="field__label" for="people-affected">People affected</label>
      <input class="field__input" type="number" id="people-affected" name="people_affected" min="1" max="9999" value="<?= old('people_affected') ?>" data-error-range="Enter a number from 1 to 9999.">
      <p class="field__help" id="people-affected-help">Optional. Your best guess is fine.</p>
      <?php error_block('people-affected-error', 'people_affected'); ?>
    </div>
    <div class="field field--long">
      <label class="field__label" for="description">What happened (required)</label>
      <textarea class="field__input" id="description" name="description" required maxlength="1000" data-error-required="Describe what happened."><?= old('description') ?></textarea>
      <p class="field__help">Say what you saw, where exactly, and what people need most.</p>
      <?php error_block('description-error', 'description'); ?>
    </div>
    <div class="field">
      <label class="field__label" for="contact-number">Contact number (required)</label>
      <input class="field__input" type="tel" id="contact-number" name="contact_number" required maxlength="17" value="<?= old('contact_number') ?>" placeholder="0917 123 4567" data-error-required="Enter a mobile number so an admin can call you." data-error-tel="Enter a mobile number like 0917 123 4567.">
      <p class="field__help">An admin may call to check the report is real. Only Circlo admins see this number.</p>
      <?php error_block('contact-number-error', 'contact_number'); ?>
    </div>
    <div class="field">
      <label class="field__label" for="photo">Photo</label>
      <input class="field__input" type="file" id="photo" name="photo" accept="image/jpeg,image/png">
      <p class="field__help">Optional. A JPG or PNG photo, up to 5 MB.</p>
      <?php error_block('photo-error', 'photo'); ?>
    </div>
    <div class="form__actions">
      <button class="btn btn--amber" type="submit" data-loading-label="Sending report…">Report incident</button>
      <a class="btn btn--secondary" href="disaster-help.php">Cancel</a>
    </div>
  </form>
</div></main>
<?php html_end(['../js/form-validate.js']); ?>
