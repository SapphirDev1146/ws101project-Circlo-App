<?php
require_once __DIR__ . '/includes/bootstrap.php';
$sharedCount = 0;
$neighborCount = 0;
$openNeedCount = 0;
$homeItems = [];
$homeNeeds = [];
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
          <p class="hero__kicker">
            <span class="hero__dot" aria-hidden="true"></span>Everyday sharing
            <span class="hero__dot hero__dot--needs" aria-hidden="true"></span>Disaster help
          </p>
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
            <li class="hero__stat"><span class="hero__stat-number"><?= e((string) $sharedCount) ?></span>items shared</li>
            <li class="hero__stat"><span class="hero__stat-number"><?= e((string) $neighborCount) ?></span>neighbors</li>
            <li class="hero__stat"><span class="hero__stat-number"><?= e((string) $openNeedCount) ?></span>open needs</li>
          </ul>
        </div>

        <div class="hero__visual">
          <svg class="hero__rings" viewBox="0 0 400 400" aria-hidden="true" focusable="false" fill="none" stroke="currentColor" stroke-width="1.5"><circle cx="200" cy="200" r="90"/><circle cx="200" cy="200" r="130"/><circle cx="200" cy="200" r="168"/><circle cx="200" cy="200" r="198"/></svg>
          <img class="hero__photo" src="assets/images/people-home.png" width="736" height="488"
               alt="A group of smiling children huddled together, looking down at the camera">

          <!-- Decorative previews of the cards below -->
          <div class="hero-preview hero-preview--need" aria-hidden="true">
            <span class="hero-preview__thumb">
              <svg viewBox="0 0 20 20" width="22" height="22" focusable="false" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M3 5h11a3 3 0 0 1 3 3v7H6a3 3 0 0 1-3-3V5z"/><path d="M3 9h14"/></svg>
            </span>
            <span class="hero-preview__text">
              <span class="hero-preview__title">Blankets for a family of 8</span>
              <span class="hero-preview__meta">Fire · Needs 10 blankets</span>
            </span>
          </div>
          <div class="hero-preview hero-preview--item" aria-hidden="true">
            <span class="hero-preview__thumb">
              <svg viewBox="0 0 20 20" width="22" height="22" focusable="false" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M2.5 7.5h15M4.5 7.5v8M15.5 7.5v8M6 11h8"/></svg>
            </span>
            <span class="hero-preview__text">
              <span class="hero-preview__title">Study table</span>
              <span class="hero-preview__meta">To give · Zone 3</span>
            </span>
            <span class="badge badge--success"><svg class="icon" aria-hidden="true" focusable="false"><use href="assets/icons/icons.svg#circle-check"></use></svg>Available</span>
          </div>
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
              <ul class="feature-card__list" aria-label="Examples of shared items">
                <li class="feature-card__row">
                  <span class="feature-card__glyph" aria-hidden="true"><svg viewBox="0 0 20 20" width="20" height="20" focusable="false" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M2.5 7.5h15M4.5 7.5v8M15.5 7.5v8M6 11h8"/></svg></span>
                  <span class="feature-card__text"><span class="feature-card__name">Study table</span><span class="feature-card__meta">To give · Zone 3</span></span>
                  <span class="badge badge--success"><svg class="icon" aria-hidden="true" focusable="false"><use href="assets/icons/icons.svg#circle-check"></use></svg>Available</span>
                </li>
                <li class="feature-card__row">
                  <span class="feature-card__glyph" aria-hidden="true"><svg viewBox="0 0 20 20" width="20" height="20" focusable="false" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="10" cy="8.5" r="5.5"/><circle cx="10" cy="8.5" r="1"/><path d="M10 14v3.5M6.5 17.5h7"/></svg></span>
                  <span class="feature-card__text"><span class="feature-card__name">Electric fan</span><span class="feature-card__meta">To lend · Zone 1</span></span>
                  <span class="badge badge--warning"><svg class="icon" aria-hidden="true" focusable="false"><use href="assets/icons/icons.svg#clock"></use></svg>Reserved</span>
                </li>
                <li class="feature-card__row">
                  <span class="feature-card__glyph" aria-hidden="true"><svg viewBox="0 0 20 20" width="20" height="20" focusable="false" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M4 8h12v6a3 3 0 0 1-3 3H7a3 3 0 0 1-3-3V8z"/><path d="M3 8h14M8 5.5h4"/></svg></span>
                  <span class="feature-card__text"><span class="feature-card__name">Rice cooker</span><span class="feature-card__meta">To give · Zone 2</span></span>
                  <span class="badge badge--success"><svg class="icon" aria-hidden="true" focusable="false"><use href="assets/icons/icons.svg#circle-check"></use></svg>Available</span>
                </li>
              </ul>
              <a class="link" href="browse.php">Browse items <span class="link__arrow" aria-hidden="true">→</span></a>
            </article>
          </li>
          <li>
            <article class="feature-card feature-card--needs">
              <p class="eyebrow eyebrow--needs">Disaster help</p>
              <h3>Help after a disaster</h3>
              <p>See what families need after a flood or fire, and offer what you can. The most urgent needs are marked so they're answered first.</p>
              <ul class="feature-card__list" aria-label="Examples of needs">
                <li class="feature-card__row">
                  <span class="feature-card__glyph" aria-hidden="true"><svg viewBox="0 0 20 20" width="20" height="20" focusable="false" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><rect x="3.5" y="8" width="13" height="8.5" rx="1.5"/><path d="M2.5 5.5h15V8h-15zM8 11h4"/></svg></span>
                  <span class="feature-card__text"><span class="feature-card__name">Food containers</span><span class="feature-card__meta">Flood · Needs 40</span></span>
                  <span class="badge badge--danger"><svg class="icon" aria-hidden="true" focusable="false"><use href="assets/icons/icons.svg#triangle-alert"></use></svg>High urgency</span>
                </li>
                <li class="feature-card__row">
                  <span class="feature-card__glyph" aria-hidden="true"><svg viewBox="0 0 20 20" width="20" height="20" focusable="false" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M3 5h11a3 3 0 0 1 3 3v7H6a3 3 0 0 1-3-3V5z"/><path d="M3 9h14"/></svg></span>
                  <span class="feature-card__text"><span class="feature-card__name">Blankets</span><span class="feature-card__meta">Fire · Needs 10</span></span>
                  <span class="badge badge--warning"><svg class="icon" aria-hidden="true" focusable="false"><use href="assets/icons/icons.svg#circle-alert"></use></svg>Medium urgency</span>
                </li>
                <li class="feature-card__row">
                  <span class="feature-card__glyph" aria-hidden="true"><svg viewBox="0 0 20 20" width="20" height="20" focusable="false" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M4 4.5h9.5a2 2 0 0 1 2 2V16H6a2 2 0 0 1-2-2V4.5z"/><path d="M4 13.5a2 2 0 0 1 2-2h9.5"/></svg></span>
                  <span class="feature-card__text"><span class="feature-card__name">School kits</span><span class="feature-card__meta">Flood · Needs 12</span></span>
                  <span class="badge badge--neutral"><svg class="icon" aria-hidden="true" focusable="false"><use href="assets/icons/icons.svg#arrow-down"></use></svg>Low urgency</span>
                </li>
              </ul>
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
        <ul class="grid-items">
          <?php foreach ($homeItems as $item): ?>
            <?php render_item_card($item, '', 'item.php?id=' . (int) $item['item_id']); ?>
          <?php endforeach; ?>
          <?php if (!$homeItems): ?>
            <li><p class="lead">No items have been posted yet.</p></li>
          <?php endif; ?>
        </ul>
                <div class="item-card__foot">
                  <span class="badge badge--success"><svg class="icon" aria-hidden="true" focusable="false"><use href="assets/icons/icons.svg#circle-check"></use></svg>Available</span>
                  <span class="item-card__cta">View item<svg class="icon" aria-hidden="true" focusable="false"><use href="assets/icons/icons.svg#arrow-right"></use></svg></span>
                </div>
              </div>
            </a>
          </li>
          <li data-category="appliances" data-type="lend" data-location="zone-1">
            <a class="item-card" href="item.php">
              <div class="item-card__photo" role="img" aria-label="Photo coming soon">
                <span class="item-card__glyph"><svg class="icon icon--lg" aria-hidden="true" focusable="false"><use href="assets/icons/icons.svg#plug"></use></svg></span>
              </div>
              <div class="item-card__body">
                <span class="chip"><svg class="icon" aria-hidden="true" focusable="false"><use href="assets/icons/icons.svg#plug"></use></svg>Appliances</span>
                <h3 class="item-card__title">Electric fan</h3>
                <p class="item-card__desc">Stand fan with three speeds. Works well.</p>
                <ul class="item-card__meta">
                  <li><svg class="icon icon--sm" aria-hidden="true" focusable="false"><use href="assets/icons/icons.svg#map-pin"></use></svg>Zone 1</li>
                  <li><svg class="icon icon--sm" aria-hidden="true" focusable="false"><use href="assets/icons/icons.svg#arrow-left-right"></use></svg>To lend</li>
                  <li><svg class="icon icon--sm" aria-hidden="true" focusable="false"><use href="assets/icons/icons.svg#calendar"></use></svg><time datetime="2026-11-24">24 Nov</time></li>
                </ul>
                <div class="item-card__foot">
                  <span class="badge badge--warning"><svg class="icon" aria-hidden="true" focusable="false"><use href="assets/icons/icons.svg#clock"></use></svg>Reserved</span>
                  <span class="item-card__cta">View item<svg class="icon" aria-hidden="true" focusable="false"><use href="assets/icons/icons.svg#arrow-right"></use></svg></span>
                </div>
              </div>
            </a>
          </li>
          <li data-category="kitchen" data-type="give" data-location="zone-2">
            <a class="item-card" href="item.php">
              <div class="item-card__photo" role="img" aria-label="Photo coming soon">
                <span class="item-card__glyph"><svg class="icon icon--lg" aria-hidden="true" focusable="false"><use href="assets/icons/icons.svg#cooking-pot"></use></svg></span>
              </div>
              <div class="item-card__body">
                <span class="chip"><svg class="icon" aria-hidden="true" focusable="false"><use href="assets/icons/icons.svg#cooking-pot"></use></svg>Kitchen</span>
                <h3 class="item-card__title">Rice cooker</h3>
                <p class="item-card__desc">Cooks up to 5 cups. Inner pot included.</p>
                <ul class="item-card__meta">
                  <li><svg class="icon icon--sm" aria-hidden="true" focusable="false"><use href="assets/icons/icons.svg#map-pin"></use></svg>Zone 2</li>
                  <li><svg class="icon icon--sm" aria-hidden="true" focusable="false"><use href="assets/icons/icons.svg#gift"></use></svg>To give</li>
                  <li><svg class="icon icon--sm" aria-hidden="true" focusable="false"><use href="assets/icons/icons.svg#calendar"></use></svg><time datetime="2026-11-23">23 Nov</time></li>
                </ul>
                <div class="item-card__foot">
                  <span class="badge badge--success"><svg class="icon" aria-hidden="true" focusable="false"><use href="assets/icons/icons.svg#circle-check"></use></svg>Available</span>
                  <span class="item-card__cta">View item<svg class="icon" aria-hidden="true" focusable="false"><use href="assets/icons/icons.svg#arrow-right"></use></svg></span>
                </div>
              </div>
            </a>
          </li>
          <li data-category="clothing" data-type="give" data-location="zone-5">
            <a class="item-card" href="item.php">
              <div class="item-card__photo" role="img" aria-label="Photo coming soon">
                <span class="item-card__glyph"><svg class="icon icon--lg" aria-hidden="true" focusable="false"><use href="assets/icons/icons.svg#shirt"></use></svg></span>
              </div>
              <div class="item-card__body">
                <span class="chip"><svg class="icon" aria-hidden="true" focusable="false"><use href="assets/icons/icons.svg#shirt"></use></svg>Clothing</span>
                <h3 class="item-card__title">Kids' raincoats, set of 3</h3>
                <p class="item-card__desc">Sizes 4 to 8, yellow and blue.</p>
                <ul class="item-card__meta">
                  <li><svg class="icon icon--sm" aria-hidden="true" focusable="false"><use href="assets/icons/icons.svg#map-pin"></use></svg>Zone 5</li>
                  <li><svg class="icon icon--sm" aria-hidden="true" focusable="false"><use href="assets/icons/icons.svg#gift"></use></svg>To give</li>
                  <li><svg class="icon icon--sm" aria-hidden="true" focusable="false"><use href="assets/icons/icons.svg#calendar"></use></svg><time datetime="2026-11-22">22 Nov</time></li>
                </ul>
                <div class="item-card__foot">
                  <span class="badge badge--success"><svg class="icon" aria-hidden="true" focusable="false"><use href="assets/icons/icons.svg#circle-check"></use></svg>Available</span>
                  <span class="item-card__cta">View item<svg class="icon" aria-hidden="true" focusable="false"><use href="assets/icons/icons.svg#arrow-right"></use></svg></span>
                </div>
              </div>
            </a>
          </li>
        </ul>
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
          <?php foreach ($homeNeeds as $need): ?>
            <?php
              $offer = current_user()
                ? 'member/offer-donation.php?need=' . (int) $need['request_id']
                : 'login.php?next=' . rawurlencode('member/offer-donation.php?need=' . (int) $need['request_id']);
              render_need_card($need, '', $offer);
            ?>
          <?php endforeach; ?>
        </ul>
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

  <?php render_footer(''); html_end([]); ?>

