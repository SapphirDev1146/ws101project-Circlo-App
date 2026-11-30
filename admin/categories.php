<?php
require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_admin();
$admin = current_user();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $id = (int) ($_POST['id'] ?? 0);
    $name = clean_text($_POST['name'] ?? '', 40);
    if ($id > 0 && $name === '' && !isset($_POST['name'])) {
        db()->prepare('UPDATE categories SET is_active = 0 WHERE category_id = ?')->execute([$id]);
        log_activity((int) $admin['user_id'], 'Removed a category', 'admin', $id, 'Category hidden');
        redirect_done('categories.php', 'removed');
    }
    if ($name === '') {
        set_form_error('Enter a name for the category.');
        redirect_to('categories.php');
    }
    $slug = slugify($name);
    if ($slug === '') {
        set_form_error('Use letters or numbers in the category name.');
        redirect_to('categories.php');
    }
    try {
        if ($id > 0) {
            db()->prepare('UPDATE categories SET category_name = ?, slug = ? WHERE category_id = ?')->execute([$name, $slug, $id]);
            log_activity((int) $admin['user_id'], 'Renamed a category', 'admin', $id, $name);
            redirect_done('categories.php', 'saved');
        }
        db()->prepare('INSERT INTO categories (category_name, slug, icon) VALUES (?, ?, ?)')->execute([$name, $slug, 'tag']);
        log_activity((int) $admin['user_id'], 'Added a category', 'admin', (int) db()->lastInsertId(), $name);
        redirect_done('categories.php', 'added');
    } catch (PDOException $error) {
        log_error($error->getMessage());
        set_form_error('That category name is already used.');
        redirect_to('categories.php');
    }
}

$rows = db()->query(
    'SELECT c.*, (SELECT COUNT(*) FROM items i WHERE i.category_id = c.category_id) AS item_count
     FROM categories c WHERE c.is_active = 1 ORDER BY c.category_name'
)->fetchAll();

html_head('Categories · Circlo admin', 'Add, rename and remove item categories.', '../');
render_header_admin('admin', '');
begin_admin('categories');
?>
<div class="page-head"><p class="eyebrow">Admin</p><h1>Categories</h1><p class="lead">Add, rename and remove the categories members choose from.</p></div>
<div class="alert alert--success" role="status" data-flash="added" hidden><?= success_icon() ?><p>Category added.</p></div>
<div class="alert alert--success" role="status" data-flash="saved" hidden><?= success_icon() ?><p>Changes saved.</p></div>
<div class="alert alert--success" role="status" data-flash="removed" hidden><?= success_icon() ?><p>Category removed.</p></div>
<?php render_form_error(); ?>
<form class="toolbar" action="categories.php" method="post" data-validate>
  <?= csrf_field() ?>
  <div class="field toolbar__search">
    <label class="field__label" for="new-category">New category (required)</label>
    <input class="field__input" type="text" id="new-category" name="name" required maxlength="40" placeholder="e.g. Sports" data-error-required="Enter a name for the category.">
  </div>
  <button class="btn btn--primary" type="submit"><?= icon_svg('../', 'plus') ?>Add category</button>
</form>
<div class="table-wrap"><table class="table"><thead><tr><th scope="col">Category</th><th scope="col">Items</th><th scope="col">Actions</th></tr></thead><tbody>
<?php foreach ($rows as $row): ?>
  <tr>
    <td><div class="table-item"><span class="table-item__tile"><?= icon_svg('../', (string) ($row['icon'] ?: 'tag')) ?></span><span class="table-item__text"><span class="table-item__name"><?= e($row['category_name']) ?></span></span></div></td>
    <td><?= (int) $row['item_count'] ?></td>
    <td><div class="table__actions">
      <button class="link" type="button" data-dialog="rename-dialog" data-id="<?= (int) $row['category_id'] ?>" data-name="<?= e($row['category_name']) ?>" data-value="<?= e($row['category_name']) ?>"><?= icon_svg('../', 'pencil') ?>Edit</button>
      <button class="link link--danger" type="button" data-dialog="remove-dialog" data-id="<?= (int) $row['category_id'] ?>" data-name="<?= e($row['category_name']) ?>"><?= icon_svg('../', 'trash') ?>Remove</button>
    </div></td>
  </tr>
<?php endforeach; ?>
</tbody></table></div>
<dialog class="dialog" id="rename-dialog" aria-labelledby="rename-title">
  <div class="confirm-panel confirm-panel--edit">
    <h2 id="rename-title">Rename <span data-dialog-name></span></h2>
    <form class="form" action="categories.php" method="post" data-validate>
      <?= csrf_field() ?>
      <input type="hidden" name="id">
      <div class="field">
        <label class="field__label" for="rename-input">Category name (required)</label>
        <input class="field__input" type="text" id="rename-input" name="name" required maxlength="40" data-dialog-value>
      </div>
      <div class="form__actions">
        <button class="btn btn--primary" type="submit">Save changes</button>
        <button class="btn btn--secondary" type="button" data-dialog-close>Cancel</button>
      </div>
    </form>
  </div>
</dialog>
<dialog class="dialog" id="remove-dialog" aria-labelledby="remove-title">
  <div class="confirm-panel">
    <h2 id="remove-title">Remove <span data-dialog-name></span>?</h2>
    <p class="lead">Members won't be able to choose it for new items. Items already in it keep it.</p>
    <form class="form__actions" action="categories.php" method="post">
      <?= csrf_field() ?>
      <input type="hidden" name="id">
      <button class="btn btn--danger" type="submit">Remove category</button>
      <button class="btn btn--secondary" type="button" data-dialog-close autofocus>Cancel</button>
    </form>
  </div>
</dialog>
<?php end_admin(); html_end(['../js/form-validate.js', '../js/dialog.js', '../js/flash.js']); ?>
