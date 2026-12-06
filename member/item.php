<?php
require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_member();

$id = (int) ($_GET['id'] ?? 0);
$item = $id > 0 ? fetch_item($id) : null;
$viewer = current_user();
$canSeeHidden = $item && ((int) $item['owner_id'] === (int) $viewer['user_id'] || $viewer['role'] === 'admin');
if (!$item || ($item['listing_status'] === 'hidden' && !$canSeeHidden)) {
    show_not_found('../', 'Item not found', 'That item is not available.', 'browse.php', 'Back to Browse items');
}
$isOwner = (int) $item['owner_id'] === (int) $viewer['user_id'];
$requestNotice = $isOwner ? '' : item_request_block_message((int) $item['item_id'], (int) $viewer['user_id']);
$canRequest = $item['listing_status'] === 'available' && !$isOwner && $requestNotice === '';
$pickupSpot = can_see_pickup_spot($item, (int) $viewer['user_id']) ? item_pickup_spot((int) $item['item_id']) : '';
$verification = $isOwner ? latest_item_verification((int) $item['item_id']) : null;
html_head($item['title'] . ' · Circlo', 'An item a neighbor is sharing on Circlo.', '../');
render_header_member('member', 'browse');
?>
<main id="main" class="page"><div class="container">
  <a class="back-link" href="browse.php"><span aria-hidden="true">←</span> Back to Browse items</a>
  <div class="alert alert--success" role="status" data-flash="verify-requested" hidden><?= success_icon() ?><p><strong>Verification requested.</strong> An admin will check your item soon.</p></div>
  <div class="detail">
    <?php if (!empty($item['image_path'])): ?>
      <img class="detail-photo" src="../<?= e($item['image_path']) ?>" alt="">
    <?php else: ?>
      <div class="detail-photo" role="img" aria-label="Photo coming soon"></div>
    <?php endif; ?>
    <section class="info-panel" aria-labelledby="item-title">
      <div class="info-panel__head">
        <p class="eyebrow">Everyday sharing</p>
        <h1 id="item-title"><?= e($item['title']) ?></h1>
      </div>
      <div class="badge-row">
        <?= status_badge((string) $item['listing_status'], '../') ?>
        <?php if (!empty($item['verified_at'])): ?><?= status_badge('item_verified', '../') ?><?php endif; ?>
      </div>
      <p><?= e(listing_phrase((string) $item['listing_type'])) ?> · <?= e(zone_label((string) $item['zone'])) ?> · Qty <?= (int) $item['quantity'] ?></p>
      <p class="lead"><?= e((string) $item['description']) ?></p>
      <?php if ($pickupSpot !== ''): ?>
        <p><?= icon_svg('../', 'map-pin', 'icon icon--sm') ?> Pick-up spot: <?= e($pickupSpot) ?></p>
      <?php elseif (!$isOwner): ?>
        <p class="info-panel__note">The owner shares the exact pick-up spot once they accept your request.</p>
      <?php endif; ?>
      <p class="info-panel__note"><?= icon_svg('../', 'clock', 'icon icon--sm') ?> Posted by <?= e(first_name((string) $item['owner_name'])) ?> · <?= time_tag((string) $item['created_at'], true) ?></p>
      <?php if ($canRequest): ?>
        <a class="btn btn--primary" href="request-item.php?id=<?= (int) $item['item_id'] ?>"><?= icon_svg('../', 'hand-heart') ?>Request this item</a>
      <?php elseif ($isOwner && $item['listing_status'] === 'available'): ?>
        <a class="btn btn--secondary" href="edit-item.php?id=<?= (int) $item['item_id'] ?>">Edit this item</a>
      <?php elseif ($isOwner): ?>
        <p class="info-panel__note">You can edit an item only while it is available.</p>
      <?php elseif ($requestNotice !== ''): ?>
        <a class="btn btn--secondary" href="requests.php"><?= icon_svg('../', 'circle-check') ?>Request sent</a>
        <p class="info-panel__note"><?= e($requestNotice) ?></p>
      <?php else: ?>
        <a class="btn btn--primary" aria-disabled="true"><?= icon_svg('../', 'hand-heart') ?>Request this item</a>
        <p class="info-panel__note">This item is already <?= e(strtolower(str_replace('_', ' ', (string) $item['listing_status']))) ?>.</p>
      <?php endif; ?>
      <?php render_item_verification_note($item, $isOwner, $verification, '../'); ?>
    </section>
    <section class="panel item-timeline" aria-labelledby="timeline-title">
      <div class="page-head">
        <h2 id="timeline-title">Item timeline</h2>
        <p class="lead">When this item was posted and what has happened since.</p>
      </div>
      <?php render_timeline(item_timeline($item, $isOwner), 'Item timeline'); ?>
    </section>
  </div>
</div></main>
<?php html_end(['../js/flash.js']); ?>
