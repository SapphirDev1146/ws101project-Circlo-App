<?php
require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_member();
$user = current_user();
$uid = (int) $user['user_id'];

$incidents = db()->prepare('SELECT * FROM disaster_incidents WHERE reported_by = ? ORDER BY created_at DESC');
$incidents->execute([$uid]);
$reports = $incidents->fetchAll();

$help = db()->prepare('SELECT * FROM assistance_requests WHERE requester_id = ? ORDER BY created_at DESC');
$help->execute([$uid]);
$needs = $help->fetchAll();

$offers = db()->prepare(
    'SELECT o.*, a.need
     FROM donation_offers o
     JOIN assistance_requests a ON a.request_id = o.request_id
     WHERE o.donor_id = ?
     ORDER BY o.created_at DESC'
);
$offers->execute([$uid]);
$myOffers = $offers->fetchAll();

html_head('Donations and reports · Circlo', 'Follow your incident reports, requests for help and donation offers.', '../');
render_header_member('member', '');
?>
<main id="main" class="page"><div class="container">
  <div class="page-head">
    <p class="eyebrow">My activity</p>
    <h1>My activity</h1>
    <p class="lead">Follow your incident reports, requests for help and donation offers.</p>
  </div>
  <div class="alert alert--success" role="status" data-flash="reported" hidden><?= success_icon() ?><p>Your report is sent. Its status is Reported until an admin checks it.</p></div>
  <div class="alert alert--success" role="status" data-flash="help" hidden><?= success_icon() ?><p>Your request for help is sent. Its status is Pending.</p></div>
  <div class="alert alert--success" role="status" data-flash="offered" hidden><?= success_icon() ?><p>Thank you. Your donation offer is sent. Its status is Pending.</p></div>
  <?php member_tabs('donations'); ?>
  <div class="page-head"><h2 id="reports-title">Your incident reports</h2><p class="lead">An admin checks each report before it's shared.</p></div>
  <div class="table-wrap"><table class="table" aria-labelledby="reports-title">
    <thead><tr><th scope="col">Incident</th><th scope="col">Location</th><th scope="col">Date reported</th><th scope="col">Status</th></tr></thead>
    <tbody>
      <?php if (!$reports): ?><tr><td class="table__empty" colspan="4"><p>You have not reported an incident.</p></td></tr><?php endif; ?>
      <?php foreach ($reports as $row): ?>
        <tr>
          <td class="table__primary"><?= e(incident_label((string) $row['incident_type'])) ?></td>
          <td><?= e(zone_label((string) $row['zone'])) ?></td>
          <td><?= time_tag((string) $row['created_at']) ?></td>
          <td><?= status_badge((string) $row['status'], '../') ?><?php if (!empty($row['review_note'])): ?><p class="table__note">Admin note: <?= e((string) $row['review_note']) ?></p><?php endif; ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table></div>
  <div class="page-head"><h2 id="help-title">Your requests for help</h2><p class="lead">What you asked neighbors for after a disaster.</p></div>
  <div class="table-wrap"><table class="table" aria-labelledby="help-title">
    <thead><tr><th scope="col">What you need</th><th scope="col">Incident</th><th scope="col">Date asked</th><th scope="col">Status</th></tr></thead>
    <tbody>
      <?php if (!$needs): ?><tr><td class="table__empty" colspan="4"><p>You have not asked for help yet.</p></td></tr><?php endif; ?>
      <?php foreach ($needs as $row): ?>
        <tr>
          <td class="table__primary"><?= e($row['need']) ?></td>
          <td><?= e(incident_label((string) $row['incident_type'])) ?></td>
          <td><?= time_tag((string) $row['created_at']) ?></td>
          <td><?= status_badge((string) $row['status'], '../') ?><?php if (!empty($row['review_note'])): ?><p class="table__note">Admin note: <?= e((string) $row['review_note']) ?></p><?php endif; ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table></div>
  <div class="page-head"><h2 id="offers-title">Your donation offers</h2><p class="lead">What you offered to families in need.</p></div>
  <div class="table-wrap"><table class="table" aria-labelledby="offers-title">
    <thead><tr><th scope="col">What you offered</th><th scope="col">For</th><th scope="col">Date offered</th><th scope="col">Status</th></tr></thead>
    <tbody>
      <?php if (!$myOffers): ?><tr><td class="table__empty" colspan="4"><p>You have not offered a donation yet.</p></td></tr><?php endif; ?>
      <?php foreach ($myOffers as $row): ?>
        <tr>
          <td class="table__primary"><?= (int) $row['quantity'] ?> <?= e($row['offer']) ?></td>
          <td><?= e($row['need']) ?></td>
          <td><?= time_tag((string) $row['created_at']) ?></td>
          <td><?= status_badge((string) $row['status'], '../') ?><?php if (!empty($row['review_note'])): ?><p class="table__note">Admin note: <?= e((string) $row['review_note']) ?></p><?php endif; ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table></div>
  <p class="section-note">Circlo is not an emergency response service. If someone is in danger, call your local emergency number first.</p>
</div></main>
<?php html_end(['../js/flash.js']); ?>
