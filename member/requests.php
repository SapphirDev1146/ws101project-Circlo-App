<?php
require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_member();
$user = current_user();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $decision = (string) ($_POST['decision'] ?? '');
    $message = $decision === 'cancel'
        ? cancel_item_request((int) ($_POST['request_id'] ?? 0), (int) $user['user_id'])
        : decide_item_request((int) ($_POST['request_id'] ?? 0), $decision, (int) $user['user_id']);
    if ($message !== '') {
        set_form_error($message);
        redirect_to('requests.php');
    }
    redirect_done('requests.php', $decision === 'accept' ? 'accepted' : ($decision === 'cancel' ? 'cancelled' : 'declined'));
}

$incoming = db()->prepare(
    'SELECT r.*, i.title, i.quantity, u.full_name AS requester_name
     FROM item_requests r
     JOIN items i ON i.item_id = r.item_id
     JOIN users u ON u.user_id = r.requester_id
     WHERE i.owner_id = ?
     ORDER BY r.created_at DESC'
);
$incoming->execute([(int) $user['user_id']]);
$received = $incoming->fetchAll();

$outgoing = db()->prepare(
    'SELECT r.*, i.title, i.item_id, i.pickup_spot, u.full_name AS owner_name
     FROM item_requests r
     JOIN items i ON i.item_id = r.item_id
     JOIN users u ON u.user_id = i.owner_id
     WHERE r.requester_id = ?
     ORDER BY r.created_at DESC'
);
$outgoing->execute([(int) $user['user_id']]);
$sent = $outgoing->fetchAll();
$histories = request_histories(array_merge(array_column($received, 'request_id'), array_column($sent, 'request_id')));

html_head('Requests · Circlo', 'Answer requests for your items and follow the requests you sent.', '../');
render_header_member('member', '');
?>
<main id="main" class="page"><div class="container">
  <div class="page-head">
    <p class="eyebrow">My activity</p>
    <h1>My activity</h1>
    <p class="lead">Answer requests for your items and follow the ones you sent.</p>
  </div>
  <div class="alert alert--success" role="status" data-flash="accepted" hidden><?= success_icon() ?><p>Request accepted. The item is now reserved.</p></div>
  <div class="alert alert--success" role="status" data-flash="declined" hidden><?= success_icon() ?><p>Request declined.</p></div>
  <div class="alert alert--success" role="status" data-flash="cancelled" hidden><?= success_icon() ?><p>Your request is cancelled.</p></div>
  <div class="alert alert--success" role="status" data-flash="handover" hidden><?= success_icon() ?><p>Handover saved.</p></div>
  <div class="alert alert--success" role="status" data-flash="requested" hidden><?= success_icon() ?><p>Your request is sent. Its status is Pending.</p></div>
  <?php render_form_error(); ?>
  <?php member_tabs('requests'); ?>
  <div class="page-head"><h2 id="received-title">Requests for your items</h2><p class="lead">Accept to reserve the item, or decline.</p></div>
  <div class="table-wrap">
    <table class="table" aria-labelledby="received-title">
      <thead><tr><th scope="col">Item</th><th scope="col">Requested by</th><th scope="col">Message</th><th scope="col">Sent</th><th scope="col">Status</th><th scope="col">Actions</th></tr></thead>
      <tbody>
        <?php if (!$received): ?>
          <tr><td class="table__empty" colspan="6"><p>No one has requested your items yet.</p></td></tr>
        <?php endif; ?>
        <?php foreach ($received as $row): ?>
          <tr>
            <td class="table__primary"><?= e($row['title']) ?></td>
            <td><?= e($row['requester_name']) ?></td>
            <td class="table__note"><?= e($row['message']) ?></td>
            <td><?= time_tag((string) $row['created_at']) ?><br><span class="table__note"><?= e(format_datetime((string) $row['created_at'])) ?></span></td>
            <td><?= status_badge((string) $row['status'], '../') ?><?php render_request_history($histories[(int) $row['request_id']] ?? []); ?></td>
            <td>
              <?php if ($row['status'] === 'pending'): ?>
                <div class="table__actions">
                  <form action="requests.php" method="post"><?= csrf_field() ?><input type="hidden" name="request_id" value="<?= (int) $row['request_id'] ?>"><input type="hidden" name="decision" value="accept"><button class="link" type="submit">Accept</button></form>
                  <form action="requests.php" method="post"><?= csrf_field() ?><input type="hidden" name="request_id" value="<?= (int) $row['request_id'] ?>"><input type="hidden" name="decision" value="decline"><button class="link" type="submit">Decline</button></form>
                </div>
              <?php elseif ($row['status'] === 'accepted'): ?>
                <a class="link" href="handover.php?request=<?= (int) $row['request_id'] ?>">Record handover</a>
              <?php else: ?>
                <span class="table__note">No action needed</span>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <div class="page-head"><h2 id="sent-title">Your requests</h2><p class="lead">Items you asked for, and what the owner said.</p></div>
  <div class="table-wrap">
    <table class="table" aria-labelledby="sent-title">
      <thead><tr><th scope="col">Item</th><th scope="col">Owner</th><th scope="col">Sent</th><th scope="col">Status</th><th scope="col">Actions</th></tr></thead>
      <tbody>
        <?php if (!$sent): ?>
          <tr><td class="table__empty" colspan="5"><p>You haven't requested any items yet.</p><a class="btn btn--secondary" href="browse.php">Browse items</a></td></tr>
        <?php endif; ?>
        <?php foreach ($sent as $row): ?>
          <tr>
            <td class="table__primary"><?= e($row['title']) ?><?php if (in_array($row['status'], ['accepted', 'completed'], true)): ?><br><span class="table__note">Pick-up spot: <?= e((string) $row['pickup_spot']) ?></span><?php endif; ?></td>
            <td><?= e($row['owner_name']) ?></td>
            <td><?= time_tag((string) $row['created_at']) ?><br><span class="table__note"><?= e(format_datetime((string) $row['created_at'])) ?></span></td>
            <td><?= status_badge((string) $row['status'], '../') ?><?php render_request_history($histories[(int) $row['request_id']] ?? []); ?></td>
            <td>
              <div class="table__actions">
                <a class="link" href="item.php?id=<?= (int) $row['item_id'] ?>">View item</a>
                <?php if ($row['status'] === 'pending'): ?>
                  <form action="requests.php" method="post"><?= csrf_field() ?><input type="hidden" name="request_id" value="<?= (int) $row['request_id'] ?>"><input type="hidden" name="decision" value="cancel"><button class="link link--danger" type="submit">Cancel request</button></form>
                <?php endif; ?>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div></main>
<?php html_end(['../js/flash.js']); ?>
