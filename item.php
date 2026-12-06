<?php
require_once __DIR__ . '/includes/bootstrap.php';

$id = (int) ($_GET['id'] ?? 0);
$item = $id > 0 ? fetch_item($id) : null;
$viewer = current_user();
$canSeeHidden = $item && $viewer && ((int) $item['owner_id'] === (int) $viewer['user_id'] || $viewer['role'] === 'admin');
if (!$item || ($item['listing_status'] === 'hidden' && !$canSeeHidden)) {
    show_not_found('', 'Item not found', 'That item is not available.', 'browse.php', 'Back to Browse items');
}

$base = '';
$ownerFirst = first_name((string) $item['owner_name']);
$next = 'member/request-item.php?id=' . (int) $item['item_id'];
$requestHref = $viewer ? 'member/request-item.php?id=' . (int) $item['item_id'] : 'login.php?next=' . rawurlencode($next);
$isAdmin = $viewer && $viewer['role'] === 'admin';
$canRequest = !$isAdmin && $item['listing_status'] === 'available' && (!$viewer || (int) $item['owner_id'] !== (int) $viewer['user_id']);

html_head($item['title'] . ' · Circlo', 'An item a neighbor is sharing on Circlo.', '');
render_public_header('browse');
?>
<main id="main" class="page"><div class="container">
  <a class="back-link" href="browse.php"><span aria-hidden="true">←</span> Back to Browse items</a>
  <div class="detail">
    <?php if (!empty($item['image_path'])): ?>
      <img class="detail-photo" src="<?= e($item['image_path']) ?>" alt="">
    <?php else: ?>
      <div class="detail-photo" role="img" aria-label="Photo coming soon"></div>
    <?php endif; ?>
    <section class="info-panel" aria-labelledby="item-title">
      <div class="info-panel__head">
        <p class="eyebrow">Everyday sharing</p>
        <h1 id="item-title"><?= e($item['title']) ?></h1>
      </div>
      <div class="badge-row">
        <?= status_badge((string) $item['listing_status'], $base) ?>
        <?php if (!empty($item['verified_at'])): ?><?= status_badge('item_verified', $base) ?><?php endif; ?>
      </div>
      <p><?= e(listing_phrase((string) $item['listing_type'])) ?> · <?= e(zone_label((string) $item['zone'])) ?> · Qty <?= (int) $item['quantity'] ?></p>
      <p class="lead"><?= e((string) $item['description']) ?></p>
      <p class="info-panel__note"><?= icon_svg($base, 'clock', 'icon icon--sm') ?> Posted by <?= e($ownerFirst) ?> · <?= time_tag((string) $item['created_at'], true) ?></p>
      <?php if ($isAdmin): ?>
        <a class="btn btn--secondary" href="admin/listings.php">Manage in Listings</a>
        <p class="info-panel__note">Admins can't request items. This is what members see.</p>
      <?php elseif ($canRequest): ?>
        <a class="btn btn--primary" href="<?= e($requestHref) ?>"><?= icon_svg($base, 'hand-heart') ?>Request this item</a>
        <?php if (!$viewer): ?><p class="info-panel__note">You'll be asked to log in first.</p><?php endif; ?>
      <?php elseif ($viewer && (int) $item['owner_id'] === (int) $viewer['user_id']): ?>
        <a class="btn btn--secondary" href="member/edit-item.php?id=<?= (int) $item['item_id'] ?>">Edit this item</a>
      <?php else: ?>
        <a class="btn btn--primary" aria-disabled="true"><?= icon_svg($base, 'hand-heart') ?>Request this item</a>
        <p class="info-panel__note">This item is already <?= e(strtolower(str_replace('_', ' ', (string) $item['listing_status']))) ?>.</p>
      <?php endif; ?>
      <?php if (!empty($item['verified_at'])): ?>
        <p class="info-panel__note"><?= icon_svg($base, 'shield-check', 'icon icon--sm') ?> A Circlo admin checked this item and its owner.</p>
      <?php endif; ?>
    </section>
    <section class="panel item-timeline" aria-labelledby="timeline-title">
      <div class="page-head">
        <h2 id="timeline-title">Item timeline</h2>
        <p class="lead">When this item was posted and what has happened since.</p>
      </div>
      <?php render_timeline(item_timeline($item, false), 'Item timeline'); ?>
    </section>
  </div>
</div></main>
<?php
render_footer('');
html_end([]);
