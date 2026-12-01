<?php
require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_admin();
$admin = current_user();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $id = (int) ($_POST['id'] ?? 0);
    $stmt = db()->prepare('SELECT * FROM users WHERE user_id = ?');
    $stmt->execute([$id]);
    $target = $stmt->fetch();
    if (!$target) {
        set_form_error('That account could not be found.');
        redirect_to('users.php');
    }
    if (isset($_POST['role'])) {
        $role = one_of($_POST['role'] ?? '', ['member', 'admin']);
        if ($role === '') {
            set_form_error('Choose a role.');
        } else {
            db()->prepare('UPDATE users SET role = ? WHERE user_id = ?')->execute([$role, $id]);
            log_activity((int) $admin['user_id'], 'Changed a role', 'admin', $id, $target['full_name'] . ' → ' . $role);
            redirect_done('users.php', 'saved');
        }
    } else {
        if ((int) $target['user_id'] === (int) $admin['user_id']) {
            set_form_error('You cannot deactivate your own account.');
        } else {
            db()->prepare("UPDATE users SET account_status = 'deactivated' WHERE user_id = ?")->execute([$id]);
            log_activity((int) $admin['user_id'], 'Deactivated an account', 'admin', $id, $target['full_name']);
            redirect_done('users.php', 'deactivated');
        }
    }
    redirect_to('users.php');
}

$q = clean_text($_GET['q'] ?? '', 80);
$role = one_of($_GET['role'] ?? '', ['member', 'admin']);
$status = one_of($_GET['status'] ?? '', ['active', 'deactivated']);
$sql = 'SELECT * FROM users WHERE 1 = 1';
$params = [];
if ($q !== '') {
    $sql .= ' AND (full_name LIKE ? OR email LIKE ?)';
    $like = like_term($q);
    array_push($params, $like, $like);
}
if ($role !== '') {
    $sql .= ' AND role = ?';
    $params[] = $role;
}
if ($status !== '') {
    $sql .= ' AND account_status = ?';
    $params[] = $status;
}
$sql .= ' ORDER BY created_at DESC';
$stmt = db()->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

html_head('Users · Circlo admin', 'Manage member and admin accounts.', '../');
render_header_admin('admin', '');
begin_admin('users');
?>
<div class="page-head"><p class="eyebrow">Admin</p><h1>Users</h1><p class="lead">Change a role or deactivate an account.</p></div>
<div class="alert alert--success" role="status" data-flash="saved" hidden><?= success_icon() ?><p>Changes saved.</p></div>
<div class="alert alert--success" role="status" data-flash="deactivated" hidden><?= success_icon() ?><p>Account deactivated. They can no longer log in.</p></div>
<?php render_form_error(); ?>
<form class="toolbar" role="search" method="get" aria-label="Search users" data-filter-form="users-rows">
  <div class="field toolbar__search"><label class="field__label" for="q">Search</label><input class="field__input" type="search" id="q" name="q" placeholder="e.g. Ana Cruz" value="<?= e($q) ?>"></div>
  <div class="field toolbar__filter"><label class="field__label" for="role">Role</label>
    <select class="field__input" id="role" name="role">
      <option value="">All roles</option>
      <option value="member"<?= $role === 'member' ? ' selected' : '' ?>>Member</option>
      <option value="admin"<?= $role === 'admin' ? ' selected' : '' ?>>Admin</option>
    </select>
  </div>
  <div class="field toolbar__filter"><label class="field__label" for="status">Status</label>
    <select class="field__input" id="status" name="status">
      <option value="">All statuses</option>
      <option value="active"<?= $status === 'active' ? ' selected' : '' ?>>Active</option>
      <option value="deactivated"<?= $status === 'deactivated' ? ' selected' : '' ?>>Deactivated</option>
    </select>
  </div>
  <button class="btn btn--secondary" type="submit">Search</button>
</form>
<p class="visually-hidden" role="status" data-filter-status="users-rows"></p>
<div class="table-wrap"><table class="table"><thead><tr><th scope="col">Name</th><th scope="col">Email</th><th scope="col">Role</th><th scope="col">Joined</th><th scope="col">Status</th><th scope="col">Actions</th></tr></thead>
<tbody id="users-rows" data-filter-list data-filter-noun="user">
<?php foreach ($rows as $row): ?>
  <tr data-role="<?= e($row['role']) ?>" data-status="<?= e($row['account_status']) ?>">
    <td class="table__primary" data-filter-text><?= e($row['full_name']) ?></td>
    <td data-filter-text><?= e($row['email']) ?></td>
    <td><?= e(ucfirst((string) $row['role'])) ?></td>
    <td><?= e(format_date($row['created_at'], true)) ?></td>
    <td><?= status_badge((string) $row['account_status'], '../') ?></td>
    <td>
      <?php if ($row['account_status'] === 'active'): ?>
        <div class="table__actions">
          <button class="link" type="button" data-dialog="role-dialog" data-id="<?= (int) $row['user_id'] ?>" data-name="<?= e($row['full_name']) ?>" data-value="<?= e($row['role']) ?>">Edit</button>
          <?php if ((int) $row['user_id'] !== (int) $admin['user_id']): ?>
            <button class="link link--danger" type="button" data-dialog="deactivate-dialog" data-id="<?= (int) $row['user_id'] ?>" data-name="<?= e($row['full_name']) ?>">Deactivate</button>
          <?php endif; ?>
        </div>
      <?php endif; ?>
    </td>
  </tr>
<?php endforeach; ?>
</tbody></table></div>
<div class="empty-state" data-filter-empty="users-rows"<?= $rows ? ' hidden' : '' ?>><h2 class="empty-state__title">No users match</h2></div>
<dialog class="dialog" id="role-dialog" aria-labelledby="role-title">
  <div class="confirm-panel confirm-panel--edit">
    <h2 id="role-title">Edit <span data-dialog-name></span></h2>
    <form class="form" action="users.php" method="post" data-validate>
      <?= csrf_field() ?>
      <input type="hidden" name="id">
      <div class="field">
        <label class="field__label" for="role-select">Role</label>
        <select class="field__input" id="role-select" name="role" data-dialog-value>
          <option value="member">Member</option>
          <option value="admin">Admin</option>
        </select>
      </div>
      <div class="form__actions">
        <button class="btn btn--primary" type="submit">Save changes</button>
        <button class="btn btn--secondary" type="button" data-dialog-close>Cancel</button>
      </div>
    </form>
  </div>
</dialog>
<dialog class="dialog" id="deactivate-dialog" aria-labelledby="deactivate-title">
  <div class="confirm-panel">
    <h2 id="deactivate-title">Deactivate <span data-dialog-name></span>?</h2>
    <p class="lead">They will not be able to log in. Their posts stay on Circlo.</p>
    <form class="form__actions" action="users.php" method="post">
      <?= csrf_field() ?>
      <input type="hidden" name="id">
      <button class="btn btn--danger" type="submit">Deactivate</button>
      <button class="btn btn--secondary" type="button" data-dialog-close>Cancel</button>
    </form>
  </div>
</dialog>
<?php end_admin(); html_end(['../js/dialog.js', '../js/flash.js', '../js/list-filter.js', '../js/form-validate.js']); ?>
