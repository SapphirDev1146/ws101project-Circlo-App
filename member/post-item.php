<?php
require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_member();
$user = current_user();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $title = clean_text($_POST['title'] ?? '', 80);
    $category = clean_text($_POST['category'] ?? '', 60);
    $type = one_of($_POST['listing_type'] ?? '', ['give', 'lend']);
    $quantity = (int) ($_POST['quantity'] ?? 0);
    $zone = one_of($_POST['location'] ?? '', array_keys(zones()));
    $pickupSpot = clean_text($_POST['pickup_spot'] ?? '', 120);
    $description = clean_text($_POST['description'] ?? '', 500);
    set_old([
        'title' => $title,
        'category' => $category,
        'listing_type' => $type,
        'quantity' => (string) $quantity,
        'location' => $zone,
        'pickup_spot' => $pickupSpot,
        'description' => $description,
    ]);
    $errors = [];
    if ($title === '') {
        $errors['title'] = 'Enter a name for your item.';
    }
    $categoryRow = category_by_slug($category);
    if (!$categoryRow) {
        $errors['category'] = 'Choose a category.';
    }
    if ($type === '') {
        $errors['listing_type'] = "Choose whether you'll give or lend it.";
    }
    if ($quantity < 1 || $quantity > 99) {
        $errors['quantity'] = 'Enter a number from 1 to 99.';
    }
    if ($zone === '') {
        $errors['location'] = 'Choose your area.';
    }
    if ($pickupSpot === '') {
        $errors['pickup_spot'] = 'Enter where neighbors can pick it up.';
    }
    $photo = upload_photo($_FILES['photo'] ?? [], 'items');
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
            "SELECT 1 FROM items WHERE owner_id = ? AND title = ? AND listing_status IN ('available', 'reserved') LIMIT 1"
        );
        $dup->execute([$uid, $title]);
        if ($dup->fetchColumn()) {
            $errors['title'] = 'You already posted an item with this name. Edit that one instead of posting it again.';
        } elseif (too_many_recent('items', $uid)) {
            $errors['title'] = rate_limit_message();
        }
        if ($errors) {
            $pdo->rollBack();
            discard_upload($photo);
            set_errors($errors);
        } else {
            $stmt = $pdo->prepare(
                'INSERT INTO items (owner_id, category_id, title, description, listing_type, quantity, zone, pickup_spot, image_path)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                $uid,
                (int) $categoryRow['category_id'],
                $title,
                $description !== '' ? $description : null,
                $type,
                $quantity,
                $zone,
                $pickupSpot,
                $photo,
            ]);
            $itemId = (int) $pdo->lastInsertId();
            $pdo->commit();
            log_activity($uid, 'Posted an item', 'items', $itemId, $title);
            redirect_done('my-items.php', 'posted');
        }
    }
}

html_head('Post an item · Circlo', 'Post an item you can give or lend to your neighbors.', '../');
render_header_member('member', '');
?>
<main id="main" class="page"><div class="container">
  <div class="page-head">
    <p class="eyebrow">My activity</p>
    <h1>Post an item</h1>
    <p class="lead">Share something you can give or lend to a neighbor.</p>
  </div>
  <form class="form" action="post-item.php" method="post" enctype="multipart/form-data" data-validate>
    <?= csrf_field() ?>
    <div class="field">
      <label class="field__label" for="title">Item name (required)</label>
      <input class="field__input" type="text" id="title" name="title" required maxlength="80" placeholder="e.g. Study table" value="<?= old('title') ?>" aria-describedby="title-error" data-error-required="Enter a name for your item.">
      <?php error_block('title-error', 'title'); ?>
    </div>
    <div class="field">
      <label class="field__label" for="category">Category (required)</label>
      <select class="field__input" id="category" name="category" required aria-describedby="category-error" data-error-required="Choose a category.">
        <?php category_options('category'); ?>
      </select>
      <?php error_block('category-error', 'category'); ?>
    </div>
    <fieldset class="field field--group" aria-describedby="listing_type-error">
      <legend class="field__legend">Listing type (required)</legend>
      <div class="field__choices">
        <label class="choice" for="type-give"><input type="radio" id="type-give" name="listing_type" value="give" required<?= chosen('listing_type', 'give') ?> data-error-required="Choose whether you'll give or lend it."> To give</label>
        <label class="choice" for="type-lend"><input type="radio" id="type-lend" name="listing_type" value="lend"<?= chosen('listing_type', 'lend') ?>> To lend</label>
      </div>
      <?php error_block('listing_type-error', 'listing_type'); ?>
    </fieldset>
    <div class="field">
      <label class="field__label" for="quantity">Quantity (required)</label>
      <input class="field__input" type="number" id="quantity" name="quantity" required min="1" max="99" value="<?= old('quantity', '1') ?>" inputmode="numeric" aria-describedby="quantity-error" data-error-required="Enter how many you have." data-error-range="Enter a number from 1 to 99.">
      <?php error_block('quantity-error', 'quantity'); ?>
    </div>
    <div class="field">
      <label class="field__label" for="location">Area (required)</label>
      <select class="field__input" id="location" name="location" required aria-describedby="location-help location-error" data-error-required="Choose your area.">
        <?php zone_options('location'); ?>
      </select>
      <p class="field__help" id="location-help">Neighbors see this area on your item card.</p>
      <?php error_block('location-error', 'location'); ?>
    </div>
    <div class="field">
      <label class="field__label" for="pickup_spot">Pick-up spot (required)</label>
      <input class="field__input" type="text" id="pickup_spot" name="pickup_spot" required maxlength="120" placeholder="e.g. Near the barangay hall gate" value="<?= old('pickup_spot') ?>" aria-describedby="pickup_spot-help pickup_spot-error" data-error-required="Enter where neighbors can pick it up.">
      <p class="field__help" id="pickup_spot-help">A landmark, not your full home address. Only a neighbor whose request you accept will see this.</p>
      <?php error_block('pickup_spot-error', 'pickup_spot'); ?>
    </div>
    <div class="field field--long">
      <label class="field__label" for="description">Description</label>
      <textarea class="field__input" id="description" name="description" maxlength="500" aria-describedby="description-help" placeholder="e.g. Wooden table with one drawer. A small scratch on the top."><?= old('description') ?></textarea>
      <p class="field__help" id="description-help">Size, condition and anything a neighbor should know.</p>
    </div>
    <div class="field">
      <label class="field__label" for="photo">Photo</label>
      <input class="field__input" type="file" id="photo" name="photo" accept="image/jpeg,image/png" aria-describedby="photo-help photo-error">
      <p class="field__help" id="photo-help">Optional. A JPG or PNG photo, up to 5 MB.</p>
      <?php error_block('photo-error', 'photo'); ?>
    </div>
    <div class="form__actions">
      <button class="btn btn--primary" type="submit" data-loading-label="Posting…">Post an item</button>
      <a class="btn btn--secondary" href="my-items.php">Cancel</a>
    </div>
  </form>
</div></main>
<?php html_end(['../js/form-validate.js']); ?>
