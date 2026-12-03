<?php
require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_login();
$user = current_user();
$uid = (int) $user['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $message = decide_item_request((int) ($_POST['request_id'] ?? 0), (string) ($_POST['decision'] ?? ''), $uid);
    if ($message !== '') {
        set_form_error($message);
        redirect_to('home.php');
    }
    redirect_done('requests.php', ($_POST['decision'] ?? '') === 'accept' ? 'accepted' : 'declined');
}

$listings = scalar('SELECT COUNT(*) FROM items WHERE owner_id = ? AND listing_status <> ?', [$uid, 'hidden']);
$pending = scalar("SELECT COUNT(*) FROM item_requests r JOIN items i ON i.item_id = r.item_id WHERE i.owner_id = ? AND r.status = 'pending'", [$uid]);
$handoverCount = scalar(
    'SELECT COUNT(*) FROM handovers h JOIN item_requests r ON r.request_id = h.request_id JOIN items i ON i.item_id = r.item_id WHERE i.owner_id = ? OR r.requester_id = ?',
    [$uid, $uid]
);
$offerCount = scalar('SELECT COUNT(*) FROM donation_offers WHERE donor_id = ?', [$uid]);
$updates = scalar("SELECT COUNT(*) FROM disaster_incidents WHERE reported_by = ? AND status <> 'reported'", [$uid]);

$incoming = db()->prepare(
    "SELECT r.*, i.title, i.quantity, u.full_name
     FROM item_requests r
     JOIN items i ON i.item_id = r.item_id
     JOIN users u ON u.user_id = r.requester_id
     WHERE i.owner_id = ? AND r.status IN ('pending', 'accepted')
     ORDER BY r.created_at DESC LIMIT 5"
);
$incoming->execute([$uid]);
$requests = $incoming->fetchAll();

$needs = db()->query(
    "SELECT a.*, u.full_name AS requester_name FROM assistance_requests a
     JOIN users u ON u.user_id = a.requester_id
     WHERE a.status <> 'resolved' ORDER BY " . urgency_order_sql() . ' LIMIT 3'
)->fetchAll();
$verifiedReports = fetch_verified_incidents(1, 3)['rows'];

$logs = db()->prepare(
    'SELECT * FROM activity_logs WHERE actor_id = ? ORDER BY created_at DESC LIMIT 3'
);
$logs->execute([$uid]);
$recent = $logs->fetchAll();

$newItems = db()->query(item_select_sql() . " WHERE i.listing_status = 'available' ORDER BY i.created_at DESC LIMIT 4")->fetchAll();

html_head('Home · Circlo', 'Your Circlo home: your numbers, requests to answer, needs nearby and new items.', '../');
render_header_member('member', 'home');
?>
<main id="main">
  <div class="container">
    <section class="welcome" aria-labelledby="welcome-title">
      <p class="eyebrow">My activity</p>
      <h1 id="welcome-title" class="welcome__title">Welcome back, <?= e(first_name((string) $user['full_name'])) ?>.</h1>
      <p class="welcome__summary">You have <a href="requests.php"><?= (int) $pending ?> <?= $pending === 1 ? 'request' : 'requests' ?> to answer</a><?php if ($updates): ?> and <a href="donations-reports.php"><?= (int) $updates ?> report <?= $updates === 1 ? 'update' : 'updates' ?></a><?php endif; ?>.</p>
    </section>
    <?php render_form_error(); ?>
    <div class="member-layout">
      <aside class="member-sidebar" aria-label="Your account">
        <div class="profile">
          <span class="profile__avatar" aria-hidden="true"><?= e(initials((string) $user['full_name'])) ?></span>
          <div class="profile__text">
            <p class="profile__name"><?= e($user['full_name']) ?></p>
            <p class="profile__role"><?= e(ucfirst((string) $user['role'])) ?><?= $user['zone'] ? ' · ' . e(zone_label((string) $user['zone'])) : '' ?> <?= status_badge('active', '../') ?></p>
          </div>
        </div>
        <nav aria-labelledby="member-nav-activity">
          <p class="member-nav__label" id="member-nav-activity">My activity</p>
          <ul class="member-nav__list">
            <li><a class="member-nav__link" href="home.php" aria-current="page"><svg class="member-nav__icon" viewBox="0 0 20 20" width="20" height="20" aria-hidden="true" focusable="false" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="6" height="6" rx="1.5"/><rect x="11" y="3" width="6" height="6" rx="1.5"/><rect x="3" y="11" width="6" height="6" rx="1.5"/><rect x="11" y="11" width="6" height="6" rx="1.5"/></svg><span class="member-nav__text">Overview</span></a></li>
            <li><a class="member-nav__link" href="requests.php"><svg class="member-nav__icon" viewBox="0 0 20 20" width="20" height="20" aria-hidden="true" focusable="false" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M3 11.5V15a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2v-3.5"/><path d="M10 3v9M6.5 8.5 10 12l3.5-3.5"/></svg><span class="member-nav__text">Incoming requests</span><?php if ($pending): ?><span class="member-nav__count"><?= (int) $pending ?></span><?php endif; ?></a></li>
            <li><a class="member-nav__link" href="requests.php#sent-title"><svg class="member-nav__icon" viewBox="0 0 20 20" width="20" height="20" aria-hidden="true" focusable="false" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M3 11.5V15a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2v-3.5"/><path d="M10 12V3M6.5 6.5 10 3l3.5 3.5"/></svg><span class="member-nav__text">My outgoing requests</span></a></li>
            <li><a class="member-nav__link" href="handover.php"><svg class="member-nav__icon" viewBox="0 0 20 20" width="20" height="20" aria-hidden="true" focusable="false" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M3 7h11l-3-3M17 13H6l3 3"/></svg><span class="member-nav__text">Handovers</span></a></li>
            <li><a class="member-nav__link" href="my-items.php"><svg class="member-nav__icon" viewBox="0 0 20 20" width="20" height="20" aria-hidden="true" focusable="false" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M10 2.5 17 6v8l-7 3.5L3 14V6l7-3.5z"/><path d="M3 6l7 3.5L17 6M10 9.5v8"/></svg><span class="member-nav__text">My items</span></a></li>
            <li><a class="member-nav__link" href="donations-reports.php"><svg class="member-nav__icon" viewBox="0 0 20 20" width="20" height="20" aria-hidden="true" focusable="false" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M10 16.5S3 12.4 3 7.75A3.75 3.75 0 0 1 10 5.9a3.75 3.75 0 0 1 7 1.85c0 4.65-7 8.75-7 8.75z"/></svg><span class="member-nav__text">Donations and reports</span></a></li>
          </ul>
        </nav>
        <nav aria-labelledby="member-nav-quick">
          <p class="member-nav__label" id="member-nav-quick">Quick links</p>
          <ul class="member-nav__list">
            <li><a class="member-nav__link" href="post-item.php"><span class="member-nav__text">Post an item</span></a></li>
            <li><a class="member-nav__link member-nav__link--needs" href="report-incident.php"><span class="member-nav__text">Report an incident</span></a></li>
            <li><a class="member-nav__link member-nav__link--needs" href="ask-for-help.php"><span class="member-nav__text">Ask for help</span></a></li>
          </ul>
        </nav>
      </aside>
      <div class="member-main">
        <section aria-labelledby="numbers-title">
          <h2 id="numbers-title" class="visually-hidden">Your numbers</h2>
          <ul class="grid-stats">
            <li><a class="stat-card stat-card--edge" href="my-items.php"><span class="stat-card__label">My listings</span><span class="stat-card__number"><?= (int) $listings ?></span><span class="stat-card__note">See my items <span class="link__arrow" aria-hidden="true">→</span></span></a></li>
            <li><a class="stat-card stat-card--edge" href="requests.php"><span class="stat-card__label">Pending requests</span><span class="stat-card__number"><?= (int) $pending ?></span><span class="stat-card__note">Waiting on you <span class="link__arrow" aria-hidden="true">→</span></span></a></li>
            <li><a class="stat-card stat-card--edge" href="handover.php"><span class="stat-card__label">Handover records</span><span class="stat-card__number"><?= (int) $handoverCount ?></span><span class="stat-card__note">See handovers <span class="link__arrow" aria-hidden="true">→</span></span></a></li>
            <li><a class="stat-card stat-card--edge stat-card--needs" href="donations-reports.php"><span class="stat-card__label">Donation offers</span><span class="stat-card__number"><?= (int) $offerCount ?></span><span class="stat-card__note">See donations <span class="link__arrow" aria-hidden="true">→</span></span></a></li>
          </ul>
        </section>
        <section class="panel" aria-labelledby="incoming-title">
          <div class="page-head page-head--split">
            <div class="page-head__text"><h2 id="incoming-title">Incoming item requests</h2><p class="lead">Accept to reserve the item for that neighbor, or decline.</p></div>
            <a class="link" href="requests.php">See all requests <span class="link__arrow" aria-hidden="true">→</span></a>
          </div>
          <div class="table-wrap">
            <table class="table" aria-labelledby="incoming-title">
              <thead><tr><th scope="col">Item</th><th scope="col">Requested by</th><th scope="col">Qty</th><th scope="col">Message</th><th scope="col">Status</th><th scope="col">Action</th></tr></thead>
              <tbody>
                <?php if (!$requests): ?><tr><td class="table__empty" colspan="6"><p>No requests are waiting.</p></td></tr><?php endif; ?>
                <?php foreach ($requests as $row): ?>
                  <tr>
                    <td class="table__primary"><?= e($row['title']) ?></td>
                    <td><span class="person"><span class="person__avatar" aria-hidden="true"><?= e(initials((string) $row['full_name'])) ?></span><?= e($row['full_name']) ?></span></td>
                    <td><?= (int) $row['quantity'] ?></td>
                    <td class="table__note">“<?= e($row['message']) ?>”</td>
                    <td><?= status_badge((string) $row['status'], '../') ?></td>
                    <td>
                      <?php if ($row['status'] === 'pending'): ?>
                        <div class="table__actions">
                          <form action="home.php" method="post"><?= csrf_field() ?><input type="hidden" name="request_id" value="<?= (int) $row['request_id'] ?>"><input type="hidden" name="decision" value="accept"><button class="btn btn--primary btn--sm" type="submit">Accept</button></form>
                          <form action="home.php" method="post"><?= csrf_field() ?><input type="hidden" name="request_id" value="<?= (int) $row['request_id'] ?>"><input type="hidden" name="decision" value="decline"><button class="btn btn--secondary btn--sm" type="submit">Decline</button></form>
                        </div>
                      <?php else: ?>
                        <a class="btn btn--secondary btn--sm" href="handover.php?request=<?= (int) $row['request_id'] ?>">Record handover</a>
                      <?php endif; ?>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </section>
        <div class="member-split">
          <section class="panel panel--needs" aria-labelledby="needs-title">
            <div class="page-head page-head--split">
              <div class="page-head__text"><p class="eyebrow eyebrow--needs">Disaster help</p><h2 id="needs-title">Neighbors need help now</h2></div>
              <a class="link link--needs" href="disaster-help.php">See all <span class="link__arrow" aria-hidden="true">→</span></a>
            </div>
            <ul class="attention-list">
              <?php foreach ($needs as $need): ?>
                <li class="attention-list__row">
                  <p class="attention-list__text">
                    <?= status_badge((string) $need['urgency'], '../') ?>
                    <span><?= e($need['need']) ?></span>
                    <span class="attention-list__meta"><?= e(incident_label((string) $need['incident_type'])) ?> · Needs <?= e($need['quantity_text']) ?></span>
                  </p>
                  <a class="link link--needs" href="offer-donation.php?need=<?= (int) $need['request_id'] ?>">Offer help</a>
                </li>
              <?php endforeach; ?>
            </ul>
            <p class="section-note">Circlo is not an emergency response service. If someone is in danger, call your local emergency number first.</p>
          </section>
          <section class="panel" aria-labelledby="updates-title">
            <div class="page-head page-head--split">
              <div class="page-head__text"><p class="eyebrow">My activity</p><h2 id="updates-title">Recent updates</h2></div>
              <a class="link" href="donations-reports.php">See all <span class="link__arrow" aria-hidden="true">→</span></a>
            </div>
            <ul class="attention-list">
              <?php if (!$recent): ?><li class="attention-list__row"><p class="attention-list__text"><span>No updates yet.</span></p></li><?php endif; ?>
              <?php foreach ($recent as $log): ?>
                <li class="attention-list__row">
                  <p class="attention-list__text">
                    <span><?= e($log['action']) ?><?= $log['details'] ? ': ' . e($log['details']) : '' ?></span>
                    <span class="attention-list__meta"><?= e(format_date($log['created_at'], true)) ?></span>
                  </p>
                </li>
              <?php endforeach; ?>
            </ul>
          </section>
        </div>
        <section class="panel" aria-labelledby="verified-reports-title">
          <div class="page-head page-head--split">
            <div class="page-head__text">
              <p class="eyebrow eyebrow--needs">Disaster help</p>
              <h2 id="verified-reports-title">Verified incident reports</h2>
              <p class="lead">Recent reports reviewed and verified by Circlo admins.</p>
            </div>
            <a class="link link--needs" href="disaster-help.php?view=reports">See all verified reports <span class="link__arrow" aria-hidden="true">→</span></a>
          </div>
          <?php render_verified_incident_cards($verifiedReports, '../'); ?>
        </section>
      </div>
    </div>
  </div>
  <section class="section section--soft" aria-labelledby="items-title">
    <div class="container">
      <div class="page-head page-head--split">
        <div class="page-head__text">
          <p class="eyebrow">Everyday sharing</p>
          <h2 id="items-title">New from your neighbors</h2>
          <p class="lead">Things your neighbors are ready to give or lend.</p>
        </div>
        <a class="link" href="browse.php">Browse items <span class="link__arrow" aria-hidden="true">→</span></a>
      </div>
      <?php if ($newItems): ?>
        <?php render_item_carousel($newItems, '../', 'item.php', 'member-new-items', 'New items from your neighbors'); ?>
      <?php else: ?>
        <p class="lead">No items have been posted yet.</p>
      <?php endif; ?>
    </div>
  </section>
</main>
<?php html_end(['../js/form-validate.js', '../js/carousel.js']); ?>
