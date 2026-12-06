<?php
require_once __DIR__ . '/includes/bootstrap.php';
$sharedCount = 0;
$neighborCount = 0;
$openNeedCount = 0;
$homeItems = [];
$homeNeeds = [];
$homeReports = [];
try {
    $sharedCount = scalar("SELECT COUNT(*) FROM items WHERE listing_status <> 'hidden'");
    $neighborCount = scalar("SELECT COUNT(*) FROM users WHERE account_status = 'active' AND email_verified_at IS NOT NULL");
    $openNeedCount = scalar("SELECT COUNT(*) FROM assistance_requests WHERE status <> 'resolved'");
    $homeItems = db()->query(item_select_sql() . " WHERE i.listing_status = 'available' ORDER BY i.created_at DESC LIMIT 4")->fetchAll();
    $homeNeeds = db()->query(
        "SELECT a.*, u.full_name AS requester_name
         FROM assistance_requests a
         JOIN users u ON u.user_id = a.requester_id
         WHERE a.status <> 'resolved'
         ORDER BY " . urgency_order_sql() . " LIMIT 3"
    )->fetchAll();
    $homeReports = fetch_verified_incidents(1, 3)['rows'];
} catch (Throwable $error) {
    log_error($error->getMessage());
}
?>
<?php html_head('Circlo · Share what you can, find what you need', 'Circlo helps neighbors give, lend and borrow reusable items, and organize donations after a disaster.', ''); render_public_header('home'); ?>

  <main id="main">

    <!-- V1 Home — Marketing template (DESIGN.md 6.2, 8.2) -->
    <section class="hero" aria-labelledby="hero-title">
      <div class="container hero__inner">
        <div class="hero__content" data-enter>
          <h1 id="hero-title" class="hero__title">Share what you can.<br>Find what you
            <span class="hero__title-accent">need.<svg class="hero__scribble" viewBox="0 0 200 16" preserveAspectRatio="none" aria-hidden="true" focusable="false"><path pathLength="1" d="M3 11C52 4 126 2 197 8" fill="none" stroke="currentColor" stroke-width="4" stroke-linecap="round"/></svg></span>
          </h1>
          <p class="lead">Give, lend and borrow reusable things with the people on your street, and help each other when a flood or fire hits.</p>
          <div class="hero__actions">
            <a class="btn btn--primary" href="signup.php">Create an account</a>
            <a class="btn btn--secondary" href="browse.php">Browse items</a>
          </div>
          <!-- Sample numbers (DESIGN.md 12.4 #4) -->
          <ul class="hero__stats" aria-label="Circlo so far">
            <li class="hero__stat"><span class="hero__stat-number"><?= e((string) $sharedCount) ?></span>Items shared</li>
            <li class="hero__stat"><span class="hero__stat-number"><?= e((string) $neighborCount) ?></span>Neighbors</li>
            <li class="hero__stat"><span class="hero__stat-number"><?= e((string) $openNeedCount) ?></span>Open needs</li>
          </ul>
        </div>

        <div class="hero__visual">
          <svg class="hero__rings" viewBox="0 0 400 400" aria-hidden="true" focusable="false" fill="none" stroke="currentColor" stroke-width="1.5"><circle cx="200" cy="200" r="90"/><circle cx="200" cy="200" r="130"/><circle cx="200" cy="200" r="168"/><circle cx="200" cy="200" r="198"/></svg>
          <img class="hero__photo" src="assets/images/people-home.png" width="736" height="488"
               alt="A group of smiling children huddled together, looking down at the camera">
        </div>
      </div>
    </section>

    <section class="section" aria-labelledby="ways-title">
      <div class="container">
        <div class="page-head">
          <p class="eyebrow">About Circlo</p>
          <h2 id="ways-title">Two ways to help your circle</h2>
          <p class="lead">Share everyday things, or step in when a disaster hits.</p>
        </div>
        <ul class="grid-features">
          <li>
            <article class="feature-card">
              <p class="eyebrow">Everyday sharing</p>
              <h3>Give, lend and borrow</h3>
              <p>Post things you no longer use, or find what you need from people nearby. Every item shows its status, so you know what's free.</p>
              <a class="link" href="browse.php">Browse items <span class="link__arrow" aria-hidden="true">→</span></a>
            </article>
          </li>
          <li>
            <article class="feature-card feature-card--needs">
              <p class="eyebrow eyebrow--needs">Disaster help</p>
              <h3>Help after a disaster</h3>
              <p>See what families need after a flood or fire, and offer what you can. The most urgent needs are marked so they're answered first.</p>
              <a class="link link--needs" href="disaster-help.php">See disaster help <span class="link__arrow" aria-hidden="true">→</span></a>
            </article>
          </li>
        </ul>
      </div>
    </section>

    <section class="section" aria-labelledby="items-title">
      <div class="container">
        <div class="page-head page-head--split">
          <div class="page-head__text">
            <p class="eyebrow">Everyday sharing</p>
            <h2 id="items-title">New from your neighbors</h2>
            <p class="lead">Things your neighbors are ready to give or lend.</p>
          </div>
          <a class="link" href="browse.php">Browse all items <span class="link__arrow" aria-hidden="true">→</span></a>
        </div>
        <?php if ($homeItems): ?>
          <?php render_item_carousel($homeItems, '', 'item.php', 'home-items', 'New items from your neighbors'); ?>
        <?php else: ?>
          <p class="lead">No items have been posted yet.</p>
        <?php endif; ?>
      </div>
    </section>

    <section class="section section--needs" aria-labelledby="needs-title">
      <div class="container">
        <div class="page-head page-head--split">
          <div class="page-head__text">
            <p class="eyebrow eyebrow--needs">Disaster help</p>
            <h2 id="needs-title">Neighbors need help now</h2>
            <p class="lead">Families nearby need these items. Log in to offer help.</p>
          </div>
          <a class="link link--needs" href="disaster-help.php">See all needs <span class="link__arrow" aria-hidden="true">→</span></a>
        </div>
        <ul class="grid-needs">
          <?php
            $viewer = current_user();
            $offeredIds = $viewer && $homeNeeds ? open_offer_need_ids((int) $viewer['user_id']) : [];
          ?>
          <?php foreach ($homeNeeds as $need): ?>
            <?php
              $offer = $viewer
                ? 'member/offer-donation.php?need=' . (int) $need['request_id']
                : 'login.php?next=' . rawurlencode('member/offer-donation.php?need=' . (int) $need['request_id']);
              render_need_card($need, '', $offer, !$viewer || $viewer['role'] !== 'admin', need_card_state($need, $viewer, $offeredIds), 'member/donations-reports.php');
            ?>
          <?php endforeach; ?>
        </ul>
      </div>
    </section>

    <section class="section" aria-labelledby="verified-reports-title">
      <div class="container">
        <div class="page-head page-head--split">
          <div class="page-head__text">
            <p class="eyebrow eyebrow--needs">Disaster help</p>
            <h2 id="verified-reports-title">Verified incident reports</h2>
            <p class="lead">Recent reports reviewed and verified by Circlo admins.</p>
          </div>
          <a class="link link--needs" href="disaster-help.php?view=reports">See all verified reports <span class="link__arrow" aria-hidden="true">→</span></a>
        </div>
        <?php render_verified_incident_cards($homeReports, ''); ?>
      </div>
    </section>

    <section class="section" aria-labelledby="how-title">
      <div class="container">
        <div class="page-head">
          <p class="eyebrow">Getting started</p>
          <h2 id="how-title">How it works</h2>
          <p class="lead">Three steps from sign-up to handover.</p>
        </div>
        <ol class="steps">
          <li class="step">
            <span class="step__number" aria-hidden="true">1</span>
            <h3>Sign up</h3>
            <p>Create a free account with your email. It takes a minute.</p>
          </li>
          <li class="step">
            <span class="step__number" aria-hidden="true">2</span>
            <h3>Post or request</h3>
            <p>Share something you don't use, or ask for an item you need.</p>
          </li>
          <li class="step">
            <span class="step__number" aria-hidden="true">3</span>
            <h3>Meet and hand over</h3>
            <p>Agree on a time and place, then record the handover.</p>
          </li>
        </ol>
      </div>
    </section>

    <section class="section" aria-labelledby="join-title">
      <div class="container">
        <div class="cta-band">
          <svg class="cta-band__rings" viewBox="0 0 400 400" aria-hidden="true" focusable="false" fill="none" stroke="currentColor" stroke-width="1.5"><circle cx="200" cy="200" r="70"/><circle cx="200" cy="200" r="115"/><circle cx="200" cy="200" r="158"/><circle cx="200" cy="200" r="198"/></svg>
          <div class="cta-band__text">
            <h2 id="join-title">Ready to join your circle?</h2>
            <p class="lead">Sign up to share, borrow and help your neighbors. It's free.</p>
          </div>
          <a class="btn btn--light" href="signup.php">Sign up <span class="btn__arrow" aria-hidden="true">→</span></a>
        </div>
      </div>
    </section>

  </main>

  <?php render_footer(''); html_end(['js/carousel.js']); ?>

