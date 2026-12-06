<?php
require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_member();
$user = current_user();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $id = (int) ($_POST['item_id'] ?? 0);
    $status = one_of($_POST['status'] ?? '', ['available', 'reserved', 'given', 'lent']);
    $item = $id > 0 ? fetch_item($id) : null;
    if (!$item || (int) $item['owner_id'] !== (int) $user['user_id']) {
        set_form_error('That item could not be updated.');
    } elseif ($status === '') {
        set_form_error('Choose a status.');
    } elseif ($item['listing_type'] === 'give' && $status === 'lent') {
        set_form_error('A give listing cannot be marked lent.');
    } elseif ($item['listing_type'] === 'lend' && $status === 'given') {
        set_form_error('A lend listing cannot be marked given.');
    } elseif ($status === 'available' && scalar("SELECT COUNT(*) FROM item_requests WHERE item_id = ? AND status = 'accepted'", [$id]) > 0) {
        set_form_error('This item has an accepted request. Record the handover before marking it available again.');
    } else {
        $stmt = db()->prepare('UPDATE items SET listing_status = ? WHERE item_id = ? AND owner_id = ?');
        $stmt->execute([$status, $id, (int) $user['user_id']]);
        log_activity((int) $user['user_id'], 'Updated an item status', 'items', $id, $item['title'] . ' → ' . $status);
        redirect_done('my-items.php', 'saved');
    }
    redirect_to('my-items.php');
}

$q = clean_text($_GET['q'] ?? '', 80);
$status = one_of($_GET['status'] ?? '', ['available', 'reserved', 'given', 'lent']);
$sql = item_select_sql() . " WHERE i.owner_id = ? AND i.listing_status <> 'hidden'";
$params = [(int) $user['user_id']];
if ($q !== '') {
    $sql .= ' AND (i.title LIKE ? OR i.description LIKE ?)';
    $like = like_term($q);
    array_push($params, $like, $like);
}
if ($status !== '') {
    $sql .= ' AND i.listing_status = ?';
    $params[] = $status;
}
$sql .= ' ORDER BY i.created_at DESC';
$stmt = db()->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

html_head('My items · Circlo', 'See and manage the items you shared.', '../');
render_header_member('member', '');
?>
<main id="main" class="page"><div class="container">
  <div class="page-head">
    <p class="eyebrow">My activity</p>
    <h1>My activity</h1>
    <p class="lead">See and manage the items you shared.</p>
  </div>
  <div class="alert alert--success" role="status" data-flash="posted" hidden><?= success_icon() ?><p>Your item is posted.</p></div>
  <div class="alert alert--success" role="status" data-flash="saved" hidden><?= success_icon() ?><p>Changes saved.</p></div>
  <div class="alert alert--success" role="status" data-flash="removed" hidden><?= success_icon() ?><p>Item removed. It's hidden from Browse items, and the record is kept.</p></div>
  <?php render_form_error(); ?>
  <?php member_tabs('items'); ?>
  <form class="toolbar toolbar--panel" role="search" action="my-items.php" method="get" aria-label="Search my items" data-filter-form="my-items-rows" data-filter-live>
    <div class="field toolbar__search">
      <label class="field__label" for="q">Search my items</label>
      <div class="search-input">
        <?= icon_svg('../', 'search', 'icon search-input__icon') ?>
        <input class="field__input search-input__control" type="search" id="q" name="q" placeholder="e.g. Electric fan" value="<?= e($q) ?>">
        <button class="search-input__clear" type="button" aria-label="Clear search" data-search-clear hidden><?= icon_svg('../', 'x') ?></button>
      </div>
    </div>
    <div class="field toolbar__filter">
      <label class="field__label" for="status">Status</label>
      <select class="field__input" id="status" name="status">
        <option value="">All statuses</option>
        <?php foreach (['available' => 'Available', 'reserved' => 'Reserved', 'given' => 'Given', 'lent' => 'Lent'] as $value => $label): ?>
          <option value="<?= e($value) ?>"<?= $status === $value ? ' selected' : '' ?>><?= e($label) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <button class="btn btn--secondary" type="submit">Search</button>
    <a class="btn btn--primary toolbar__action" href="post-item.php"><?= icon_svg('../', 'plus') ?>Post an item</a>
  </form>
  <p class="visually-hidden" role="status" data-filter-status="my-items-rows"></p>
  <div class="results-bar">
    <p class="results-bar__count" data-filter-count="my-items-rows"><?= e(count_label(count($rows), 'item', 'items')) ?></p>
    <ul class="results-bar__chips" aria-label="Active filters" data-filter-chips="my-items-rows" data-icon-href="../assets/icons/icons.svg#x"></ul>
    <button class="link" type="button" data-filter-clear="my-items-rows" hidden>Clear all</button>
  </div>
  <div class="table-wrap">
    <table class="table">
      <caption class="visually-hidden">Items you shared</caption>
      <thead>
        <tr><th scope="col">Item</th><th scope="col">Listing type</th><th scope="col">Qty</th><th scope="col">Status</th><th scope="col">Actions</th></tr>
      </thead>
      <tbody id="my-items-rows" data-filter-list data-filter-noun="item">
        <?php foreach ($rows as $item): ?>
          <?php $options = $item['listing_type'] === 'lend' ? ['available' => 'Available', 'reserved' => 'Reserved', 'lent' => 'Lent'] : ['available' => 'Available', 'reserved' => 'Reserved', 'given' => 'Given']; ?>
          <tr data-status="<?= e($item['listing_status']) ?>" data-type="<?= e($item['listing_type']) ?>">
            <td><div class="table-item"><span class="table-item__tile"><?= icon_svg('../', (string) $item['icon']) ?></span><span class="table-item__text"><span class="table-item__name" data-filter-text><?= e($item['title']) ?></span><span class="table-item__meta"><?= e($item['category_name']) ?></span></span></div></td>
            <td><span class="icon-text"><?= icon_svg('../', listing_icon((string) $item['listing_type']), 'icon icon--sm') ?><?= e(listing_phrase((string) $item['listing_type'])) ?></span></td>
            <td><?= (int) $item['quantity'] ?></td>
            <td>
              <form class="table__actions" action="my-items.php" method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="item_id" value="<?= (int) $item['item_id'] ?>">
                <label class="visually-hidden" for="status-<?= (int) $item['item_id'] ?>">Status of <?= e($item['title']) ?></label>
                <select class="field__input" id="status-<?= (int) $item['item_id'] ?>" name="status">
                  <?php foreach ($options as $value => $label): ?>
                    <option value="<?= e($value) ?>"<?= $item['listing_status'] === $value ? ' selected' : '' ?>><?= e($label) ?></option>
                  <?php endforeach; ?>
                </select>
                <button class="link" type="submit">Save</button>
              </form>
            </td>
            <td>
              <div class="table__actions">
                <?php if ($item['listing_status'] === 'available'): ?>
                  <a class="link" href="edit-item.php?id=<?= (int) $item['item_id'] ?>" aria-label="Edit <?= e($item['title']) ?>"><?= icon_svg('../', 'pencil') ?>Edit</a>
                <?php endif; ?>
                <a class="link link--danger" href="remove-item.php?id=<?= (int) $item['item_id'] ?>" aria-label="Remove <?= e($item['title']) ?>"><?= icon_svg('../', 'trash') ?>Remove</a>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <div class="empty-state" data-filter-empty="my-items-rows"<?= $rows ? ' hidden' : '' ?>>
    <span class="empty-state__icon"><?= icon_svg('../', 'search-x', 'icon icon--lg') ?></span>
    <h2 class="empty-state__title">None of your items match</h2>
    <p class="empty-state__text">Try another name, or pick a different status.</p>
    <a class="btn btn--secondary" href="my-items.php">Clear filters</a>
  </div>
</div></main>
<?php html_end(['../js/flash.js', '../js/list-filter.js']); ?>
