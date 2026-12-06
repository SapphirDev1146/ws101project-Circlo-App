<?php
require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_member();
$user = current_user();
$id = (int) ($_GET['id'] ?? $_POST['item_id'] ?? 0);
$item = $id > 0 ? fetch_item($id) : null;
if (!$item || (int) $item['owner_id'] !== (int) $user['user_id'] || $item['listing_status'] === 'hidden') {
    show_not_found('../', 'Item not found', 'You can only remove an item you posted.', 'my-items.php', 'Back to My items');
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $stmt = db()->prepare(
        "UPDATE items SET listing_status = 'hidden', hidden_reason = 'removed_by_owner'
         WHERE item_id = ? AND owner_id = ?"
    );
    $stmt->execute([(int) $item['item_id'], (int) $user['user_id']]);
    log_activity((int) $user['user_id'], 'Removed an item', 'items', (int) $item['item_id'], $item['title']);
    redirect_done('my-items.php', 'removed');
}
html_head('Remove item · Circlo', 'Confirm that you want to remove an item you shared.', '../');
render_header_member('member', '');
?>
<main id="main" class="page"><div class="container">
  <section class="confirm-panel" aria-labelledby="remove-title">
    <div class="confirm-panel__head">
      <p class="eyebrow">My activity</p>
      <h1 id="remove-title">Remove this item?</h1>
    </div>
    <div class="confirm-panel__summary">
      <span class="confirm-panel__item"><?= e($item['title']) ?></span>
      <span><?= e(listing_phrase((string) $item['listing_type'])) ?> · <?= e(zone_label((string) $item['zone'])) ?></span>
      <?= status_badge((string) $item['listing_status'], '../') ?>
    </div>
    <p class="lead">It will be hidden from Browse items. Your record is kept.</p>
    <form class="form__actions" action="remove-item.php?id=<?= (int) $item['item_id'] ?>" method="post" data-validate>
      <?= csrf_field() ?>
      <input type="hidden" name="item_id" value="<?= (int) $item['item_id'] ?>">
      <button class="btn btn--danger" type="submit" data-loading-label="Removing…">Remove item</button>
      <a class="btn btn--secondary" href="my-items.php">Cancel</a>
    </form>
  </section>
</div></main>
<?php html_end(['../js/form-validate.js']); ?>
