<?php
require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_admin();

$users = scalar('SELECT COUNT(*) FROM users');
$items = scalar('SELECT COUNT(*) FROM items');
$waitingHelp = scalar("SELECT COUNT(*) FROM assistance_requests WHERE status = 'pending'");
$offers = scalar('SELECT COUNT(*) FROM donation_offers');
$incidents = db()->query(
    "SELECT d.*, u.full_name FROM disaster_incidents d
     JOIN users u ON u.user_id = d.reported_by
     WHERE d.status = 'reported' ORDER BY d.created_at DESC LIMIT 8"
)->fetchAll();

html_head('Overview · Circlo admin', 'Check what needs your attention on Circlo.', '../');
render_header_admin('admin', '');
begin_admin('overview');
?>
<div class="page-head">
  <p class="eyebrow">Admin</p>
  <h1>Admin overview</h1>
  <p class="lead">Check what needs your attention.</p>
</div>
<h2 class="visually-hidden">Totals</h2>
<ul class="grid-stats">
  <li><div class="stat-card"><span class="stat-card__number"><?= (int) $users ?></span><span class="stat-card__label">User accounts</span></div></li>
  <li><div class="stat-card"><span class="stat-card__number"><?= (int) $items ?></span><span class="stat-card__label">Item listings</span></div></li>
  <li><div class="stat-card"><span class="stat-card__number"><?= (int) $waitingHelp ?></span><span class="stat-card__label">Help requests waiting</span></div></li>
  <li><div class="stat-card"><span class="stat-card__number"><?= (int) $offers ?></span><span class="stat-card__label">Donation offers</span></div></li>
</ul>
<div class="page-head page-head--split">
  <div class="page-head__text">
    <h2 id="waiting-title">Incidents waiting for review</h2>
    <p class="lead">New reports from members. Check each one before it's shared.</p>
  </div>
  <a class="link" href="incidents.php">See all incidents</a>
</div>
<div class="table-wrap">
  <table class="table">
    <caption class="visually-hidden">Incidents waiting for review</caption>
    <thead><tr><th scope="col">Incident</th><th scope="col">Location</th><th scope="col">Reported by</th><th scope="col">Date</th><th scope="col">Status</th><th scope="col">Review</th></tr></thead>
    <tbody>
      <?php if (!$incidents): ?><tr><td class="table__empty" colspan="6"><p>No reports are waiting.</p></td></tr><?php endif; ?>
      <?php foreach ($incidents as $row): ?>
        <tr>
          <td class="table__primary"><?= e(incident_label((string) $row['incident_type'])) ?></td>
          <td><?= e(zone_label((string) $row['zone'])) ?></td>
          <td><?= e($row['full_name']) ?></td>
          <td><?= e(format_date($row['created_at'], true)) ?></td>
          <td><?= status_badge((string) $row['status'], '../') ?></td>
          <td><a class="link" href="review-incident.php?id=<?= (int) $row['incident_id'] ?>">Review</a></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php end_admin(); html_end([]); ?>
