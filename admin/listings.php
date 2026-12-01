<?php
require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_admin();
$admin = current_user();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $id = (int) ($_POST['id'] ?? 0);
    $action = one_of($_POST['action'] ?? '', ['hide', 'show']);
    $item = $id > 0 ? fetch_item($id) : null;
    if (!$item || $action === '') {
        set_form_error('That listing could not be updated.');
        redirect_to('listings.php');
    }
    if ($action === 'hide') {
        db()->prepare("UPDATE items SET listing_status = 'hidden', hidden_reason = 'hidden_by_admin' WHERE item_id = ?")->execute([$id]);
        log_activity((int) $admin['user_id'], 'Hid a listing', 'items', $id, $item['title']);
        redirect_done('listings.php', 'hidden');
    }
    db()->prepare("UPDATE items SET listing_status = 'available', hidden_reason = NULL WHERE item_id = ?")->execute([$id]);
    log_activity((int) $admin['user_id'], 'Showed a listing', 'items', $id, $item['title']);
    redirect_done('listings.php', 'shown');
}

$q = clean_text($_GET['q'] ?? '', 80);
$category = one_of($_GET['category'] ?? '', array_column(active_categories(), 'slug'));
$status = one_of($_GET['status'] ?? '', ['available', 'reserved', 'given', 'lent', 'hidden']);
$sql = item_select_sql() . ' WHERE 1 = 1';
$params = [];
if ($q !== '') {
    $sql .= ' AND (i.title LIKE ? OR u.full_name LIKE ?)';
    $like = like_term($q);
    array_push($params, $like, $like);
}
if ($category !== '') {
    $sql .= ' AND c.slug = ?';
    $params[] = $category;
}
if ($status !== '') {
    $sql .= ' AND i.listing_status = ?';
    $params[] = $status;
}
$sql .= ' ORDER BY i.created_at DESC';
$stmt = db()->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

html_head('Item listings · Circlo admin', 'Check item listings and hide ones that break the rules.', '../');
render_header_admin('admin', '');
begin_admin('listings');
?>
<div class="page-head"><p class="eyebrow">Admin</p><h1>Item listings</h1><p class="lead">Hide a listing that breaks the rules, or show it again.</p></div>
<div class="alert alert--success" role="status" data-flash="hidden" hidden><?= success_icon() ?><p>Listing hidden.</p></div>
<div class="alert alert--success" role="status" data-flash="shown" hidden><?= success_icon() ?><p>Listing is visible again.</p></div>
<?php render_form_error(); ?>
<form class="toolbar toolbar--panel" role="search" method="get" data-filter-form="listing-rows" data-filter-live>
  <div class="field toolbar__search"><label class="field__label" for="q">Search</label>
    <div class="search-input"><?= icon_svg('../', 'search', 'icon search-input__icon') ?><input class="field__input search-input__control" type="search" id="q" name="q" value="<?= e($q) ?>" placeholder="e.g. Study table or Maria"></div>
  </div>
  <div class="field toolbar__filter"><label class="field__label" for="category">Category</label><select class="field__input" id="category" name="category"><?php filter_category_options($category); ?></select></div>
  <div class="field toolbar__filter"><label class="field__label" for="status">Status</label>
    <select class="field__input" id="status" name="status">
      <option value="">All statuses</option>
      <?php foreach (['available' => 'Available', 'reserved' => 'Reserved', 'given' => 'Given', 'lent' => 'Lent', 'hidden' => 'Hidden'] as $value => $label): ?>
        <option value="<?= e($value) ?>"<?= $status === $value ? ' selected' : '' ?>><?= e($label) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <button class="btn btn--secondary" type="submit">Search</button>
</form>
<p class="visually-hidden" role="status" data-filter-status="listing-rows"></p>
<div class="results-bar"><p class="results-bar__count" data-filter-count="listing-rows"><?= e(count_label(count($rows), 'listing', 'listings')) ?></p></div>
<div class="table-wrap"><table class="table"><thead><tr><th>Item</th><th>Owner</th><th>Category</th><th>Type</th><th>Posted</th><th>Status</th><th>Actions</th></tr></thead>
<tbody id="listing-rows" data-filter-list data-filter-noun="listing">
<?php foreach ($rows as $item): ?>
  <tr data-status="<?= e($item['listing_status']) ?>" data-category="<?= e($item['slug']) ?>">
    <td><div class="table-item"><span class="table-item__tile"><?= icon_svg('../', (string) $item['icon']) ?></span><span class="table-item__text"><span class="table-item__name" data-filter-text><?= e($item['title']) ?></span></span></div></td>
    <td><span class="person"><span class="person__avatar" aria-hidden="true"><?= e(initials((string) $item['owner_name'])) ?></span><span data-filter-text><?= e($item['owner_name']) ?></span></span></td>
    <td><?= e($item['category_name']) ?></td>
    <td><span class="icon-text"><?= icon_svg('../', listing_icon((string) $item['listing_type']), 'icon icon--sm') ?><?= e(listing_phrase((string) $item['listing_type'])) ?></span></td>
    <td><?= e(format_date($item['created_at'], true)) ?></td>
    <td><?= status_badge((string) $item['listing_status'], '../') ?></td>
    <td><div class="table__actions">
      <a class="link" href="../member/item.php?id=<?= (int) $item['item_id'] ?>"><?= icon_svg('../', 'eye') ?>View</a>
      <form action="listings.php" method="post"><?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= (int) $item['item_id'] ?>">
        <input type="hidden" name="action" value="<?= $item['listing_status'] === 'hidden' ? 'show' : 'hide' ?>">
        <button class="link" type="submit"><?= $item['listing_status'] === 'hidden' ? 'Show' : 'Hide' ?></button>
      </form>
    </div></td>
  </tr>
<?php endforeach; ?>
</tbody></table></div>
<?php end_admin(); html_end(['../js/flash.js', '../js/list-filter.js']); ?>
