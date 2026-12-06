<?php

function html_head(string $title, string $description, string $base): void
{
    echo '<!DOCTYPE html><html lang="en"><head>';
    echo '<meta charset="UTF-8">';
    echo '<meta name="viewport" content="width=device-width, initial-scale=1">';
    echo '<title>' . e($title) . '</title>';
    echo '<meta name="description" content="' . e($description) . '">';
    echo '<link rel="icon" type="image/png" href="' . e($base) . 'assets/logo/icon.png">';
    echo '<link rel="apple-touch-icon" href="' . e($base) . 'assets/logo/icon.png">';
    echo '<link rel="preconnect" href="https://fonts.googleapis.com">';
    echo '<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>';
    echo '<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Atkinson+Hyperlegible:wght@400;700&family=Bricolage+Grotesque:wght@600&display=swap">';
    echo '<link rel="stylesheet" href="' . e($base) . 'css/tokens.css">';
    echo '<link rel="stylesheet" href="' . e($base) . 'css/base.css">';
    echo '<link rel="stylesheet" href="' . e($base) . 'css/layout.css">';
    echo '<link rel="stylesheet" href="' . e($base) . 'css/components.css">';
    echo '</head><body>';
    echo '<a class="skip-link" href="#main">Skip to content</a>';
}

function html_end(array $scripts): void
{
    foreach ($scripts as $script) {
        echo '<script src="' . e($script) . '"></script>';
    }
    echo '</body></html>';
}

function nav_link(string $href, string $label, bool $active): string
{
    $class = $active ? 'site-nav__link is-active' : 'site-nav__link';
    $current = $active ? ' aria-current="page"' : '';
    return '<a class="' . $class . '" href="' . e($href) . '"' . $current . '>' . e($label) . '</a>';
}

function render_header_visitor(string $active): void
{
    echo '<header class="site-header">';
    echo '<a class="logo" href="index.php"><span class="logo__mark"><img src="assets/logo/logo.png" alt="" width="30" height="30"></span><span class="logo__text">Circlo</span></a>';
    echo '<nav class="site-nav" aria-label="Main">';
    echo nav_link('index.php', 'Home', $active === 'home');
    echo nav_link('browse.php', 'Browse items', $active === 'browse');
    echo nav_link('disaster-help.php', 'Disaster help', $active === 'disaster');
    echo '</nav><div class="account-nav">';
    echo '<a class="site-nav__link" href="login.php">Log in</a>';
    echo '<a class="btn btn--primary" href="signup.php">Sign up</a>';
    echo '</div></header>';
}

function render_header_member(string $area, string $active): void
{
    $user = current_user();
    if ($user && $user['role'] === 'admin') {
        render_header_admin($area, $active);
        return;
    }

    $root = $area === 'member' ? '../' : '';
    $home = $area === 'member' ? 'home.php' : 'member/home.php';
    $browse = $area === 'member' ? 'browse.php' : ($area === 'root' ? 'browse.php' : '../member/browse.php');
    $disaster = $area === 'member' ? 'disaster-help.php' : ($area === 'root' ? 'disaster-help.php' : '../member/disaster-help.php');
    $post = $area === 'member' ? 'post-item.php' : 'member/post-item.php';
    $activity = $area === 'member' ? 'my-items.php' : 'member/my-items.php';
    $logout = $root . 'logout.php';
    $logo = $home;
    echo '<header class="site-header">';
    echo '<a class="logo" href="' . e($logo) . '"><span class="logo__mark"><img src="' . e($root) . 'assets/logo/logo.png" alt="" width="30" height="30"></span><span class="logo__text">Circlo</span></a>';
    echo '<nav class="site-nav" aria-label="Main">';
    echo nav_link($home, 'Home', $active === 'home');
    echo nav_link($browse, 'Browse items', $active === 'browse');
    echo nav_link($disaster, 'Disaster help', $active === 'disaster');
    echo '</nav><div class="account-nav">';
    echo '<a class="btn btn--primary" href="' . e($post) . '">Post item</a>';
    echo '<a class="site-nav__link" href="' . e($activity) . '">My activity</a>';
    echo '<form class="account-nav__logout" action="' . e($logout) . '" method="post">' . csrf_field();
    echo '<button class="site-nav__link site-nav__link--strong site-nav__logout" type="submit">Log out</button></form>';
    echo '</div></header>';
}

function render_header_admin(string $area, string $active): void
{
    $root = $area === 'root' ? '' : '../';
    // Admins stay in the admin area: Home is the overview, and Browse items and
    // Disaster help open the public read-only pages. Admins don't post or request.
    $adminHome = $root . 'admin/index.php';
    $browse = $root . 'browse.php';
    $disaster = $root . 'disaster-help.php';
    $logout = $root . 'logout.php';
    echo '<header class="site-header">';
    echo '<a class="logo" href="' . e($adminHome) . '"><span class="logo__mark"><img src="' . e($root) . 'assets/logo/logo.png" alt="" width="30" height="30"></span><span class="logo__text">Circlo</span></a>';
    echo '<nav class="site-nav" aria-label="Main">';
    echo nav_link($adminHome, 'Home', $area === 'admin');
    echo nav_link($browse, 'Browse items', $active === 'browse');
    echo nav_link($disaster, 'Disaster help', $active === 'disaster');
    echo '</nav><div class="account-nav">';
    echo '<form class="account-nav__logout" action="' . e($logout) . '" method="post">' . csrf_field();
    echo '<button class="site-nav__link site-nav__link--strong site-nav__logout" type="submit">Log out</button></form>';
    echo '</div></header>';
}

function render_public_header(string $active): void
{
    $user = current_user();
    if ($user && $user['role'] === 'admin') {
        render_header_admin('root', $active);
        return;
    }
    if ($user) {
        render_header_member('root', $active);
        return;
    }
    render_header_visitor($active);
}

function render_footer(string $base): void
{
    $root = $base;
    echo '<footer class="site-footer">';
    echo '<svg class="site-footer__rings" viewBox="0 0 400 400" aria-hidden="true" focusable="false" fill="none" stroke="currentColor" stroke-width="1.5"><circle cx="200" cy="200" r="70"/><circle cx="200" cy="200" r="115"/><circle cx="200" cy="200" r="158"/><circle cx="200" cy="200" r="198"/></svg>';
    echo '<div class="container"><div class="site-footer__inner"><div class="site-footer__brand">';
    echo '<a class="logo logo--on-dark" href="' . e($root) . 'index.php"><span class="logo__mark"><img src="' . e($root) . 'assets/logo/logo.png" alt="" width="30" height="30"></span><span class="logo__text">Circlo</span></a>';
    echo '<p class="site-footer__tagline">Sharing and disaster help for your neighborhood.</p></div>';
    echo '<nav aria-labelledby="footer-explore"><h2 class="site-footer__heading" id="footer-explore">Explore</h2><ul class="site-footer__nav">';
    echo '<li><a class="site-footer__link" href="' . e($root) . 'index.php">Home</a></li>';
    echo '<li><a class="site-footer__link" href="' . e($root) . 'browse.php">Browse items</a></li>';
    echo '<li><a class="site-footer__link" href="' . e($root) . 'disaster-help.php">Disaster help</a></li>';
    echo '</ul></nav><nav aria-labelledby="footer-account"><h2 class="site-footer__heading" id="footer-account">Your account</h2><ul class="site-footer__nav">';
    echo '<li><a class="site-footer__link" href="' . e($root) . 'login.php">Log in</a></li>';
    echo '<li><a class="site-footer__link" href="' . e($root) . 'signup.php">Sign up</a></li>';
    echo '</ul></nav><div class="site-footer__note">';
    echo '<svg class="site-footer__note-icon" viewBox="0 0 20 20" width="20" height="20" aria-hidden="true" focusable="false" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="10" cy="10" r="8"/><path d="M10 6v4.5M10 13.75v.01"/></svg>';
    echo '<p><strong>Circlo is not an emergency response service.</strong> If someone is in danger, call your local emergency number first.</p></div></div>';
    echo '<div class="site-footer__bar"><p>© 2026 Circlo · A WS 101 community project</p>';
    echo '<a class="site-footer__link" href="#main">Back to top <span aria-hidden="true">↑</span></a></div></div></footer>';
}

function render_admin_sidebar(string $active): void
{
    $items = [
        'overview' => ['index.php', 'Overview', '<rect x="3" y="3" width="6" height="6" rx="1"/><rect x="11" y="3" width="6" height="6" rx="1"/><rect x="3" y="11" width="6" height="6" rx="1"/><rect x="11" y="11" width="6" height="6" rx="1"/>'],
        'users' => ['users.php', 'Users', '<circle cx="10" cy="7" r="3.5"/><path d="M3.5 17a6.5 6.5 0 0 1 13 0"/>'],
        'categories' => ['categories.php', 'Categories', '<path d="M3 3h7l7 7-7 7-7-7V3z"/><circle cx="7" cy="7" r="1"/>'],
        'listings' => ['listings.php', 'Item listings', '<path d="M3 6.5 10 3l7 3.5v7L10 17l-7-3.5v-7z"/><path d="M3 6.5 10 10l7-3.5M10 10v7"/>'],
        'verifications' => ['verifications.php', 'Item verifications', '<path d="M10 2.5 3.5 5v4.5c0 4 2.8 7 6.5 8 3.7-1 6.5-4 6.5-8V5L10 2.5z"/><path d="m7.25 10 2 2 3.5-3.5"/>'],
        'incidents' => ['incidents.php', 'Incidents', '<path d="M10 3 2.5 16.5h15L10 3z"/><path d="M10 8.5v3.5M10 14.25v.01"/>'],
        'assistance' => ['assistance.php', 'Assistance requests', '<path d="M10 16.5S3 12.4 3 7.75A3.75 3.75 0 0 1 10 5.9a3.75 3.75 0 0 1 7 1.85c0 4.65-7 8.75-7 8.75z"/>'],
        'donations' => ['donations.php', 'Donation offers', '<rect x="3" y="8" width="14" height="9" rx="1"/><path d="M2.5 5.5h15V8h-15zM10 5.5V17"/><path d="M10 5.5C8.5 2.5 5.5 3 6.5 5.5M10 5.5c1.5-3 4.5-2.5 3.5 0"/>'],
        'activity' => ['activity-log.php', 'Activity log', '<path d="M3.5 10a6.5 6.5 0 1 0 2-4.7"/><path d="M3 3v3.5h3.5"/><path d="M10 6.5V10l2.5 1.5"/>'],
    ];
    echo '<aside class="admin-sidebar" aria-label="Admin"><nav aria-label="Admin pages"><ul class="admin-sidebar__list">';
    foreach ($items as $key => $item) {
        $current = $key === $active ? ' aria-current="page"' : '';
        echo '<li><a class="admin-sidebar__link" href="' . e($item[0]) . '"' . $current . '>';
        echo '<svg class="admin-sidebar__icon" viewBox="0 0 20 20" width="20" height="20" aria-hidden="true" focusable="false" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">' . $item[2] . '</svg>';
        echo e($item[1]) . '</a></li>';
    }
    echo '</ul></nav></aside>';
}

function render_verified_incident_card(array $incident, string $base): void
{
    $date = (string) $incident['incident_date'];
    echo '<li><article class="need-card">';
    echo status_badge('verified', $base);
    echo '<h3>' . e(incident_label((string) $incident['incident_type'])) . ' · ' . e(zone_label((string) $incident['zone'])) . '</h3>';
    echo '<p class="need-card__details"><time datetime="' . e($date) . '">' . e(format_date($date, true)) . '</time>';
    if ($incident['people_affected'] !== null) {
        echo ' · About ' . (int) $incident['people_affected'] . ' people affected';
    }
    echo '</p><p>' . e((string) $incident['description']) . '</p>';
    echo '</article></li>';
}

function render_verified_incident_cards(array $incidents, string $base): void
{
    if (!$incidents) {
        echo '<p class="lead">No verified incident reports yet.</p>';
        return;
    }
    echo '<ul class="grid-needs" aria-label="Verified incident reports">';
    foreach ($incidents as $incident) {
        render_verified_incident_card($incident, $base);
    }
    echo '</ul>';
}

function begin_admin(string $active): void
{
    echo '<div class="admin-layout">';
    render_admin_sidebar($active);
    echo '<main id="main" class="admin-content">';
}

function end_admin(): void
{
    echo '</main></div>';
}

function member_tabs(string $current): void
{
    $tabs = [
        'items' => ['my-items.php', 'My items'],
        'requests' => ['requests.php', 'Requests'],
        'handover' => ['handover.php', 'Handovers'],
        'donations' => ['donations-reports.php', 'Donations and reports'],
    ];
    echo '<nav class="tabs" aria-label="My activity"><ul class="tabs__list">';
    foreach ($tabs as $key => $tab) {
        $currentAttr = $key === $current ? ' aria-current="page"' : '';
        echo '<li><a class="tabs__link" href="' . e($tab[0]) . '"' . $currentAttr . '>' . e($tab[1]) . '</a></li>';
    }
    echo '</ul></nav>';
}

function zone_options(string $field, bool $placeholder = true): void
{
    if ($placeholder) {
        echo '<option value="">Select a zone</option>';
    } else {
        echo '<option value="">All locations</option>';
    }
    foreach (zones() as $value => $label) {
        echo '<option value="' . e($value) . '"' . picked($field, $value) . '>' . e($label) . '</option>';
    }
}

function category_options(string $field, bool $placeholder = true): void
{
    if ($placeholder) {
        echo '<option value="">Select a category</option>';
    }
    foreach (active_categories() as $category) {
        echo '<option value="' . e($category['slug']) . '"' . picked($field, $category['slug']) . '>' . e($category['category_name']) . '</option>';
    }
}

function filter_category_options(string $selected): void
{
    echo '<option value="">All categories</option>';
    foreach (active_categories() as $category) {
        $picked = $selected === $category['slug'] ? ' selected' : '';
        echo '<option value="' . e($category['slug']) . '"' . $picked . '>' . e($category['category_name']) . '</option>';
    }
}

function render_item_card(array $item, string $base, string $href): void
{
    $icon = (string) ($item['icon'] ?: 'tag');
    echo '<li data-category="' . e($item['slug']) . '" data-type="' . e($item['listing_type']) . '" data-location="' . e($item['zone']) . '" data-status="' . e($item['listing_status']) . '">';
    echo '<a class="item-card" href="' . e($href) . '">';
    if (!empty($item['image_path'])) {
        echo '<img class="item-card__photo item-card__photo--img" src="' . e($base . $item['image_path']) . '" alt="" loading="lazy" decoding="async">';
    } else {
        echo '<div class="item-card__photo" role="img" aria-label="Photo coming soon"><span class="item-card__glyph">' . icon_svg($base, $icon, 'icon icon--lg') . '</span></div>';
    }
    echo '<div class="item-card__body">';
    echo '<span class="chip">' . icon_svg($base, $icon) . e($item['category_name']) . '</span>';
    echo '<h3 class="item-card__title">' . e($item['title']) . '</h3>';
    echo '<p class="item-card__desc">' . e((string) $item['description']) . '</p>';
    echo '<ul class="item-card__meta">';
    echo '<li>' . icon_svg($base, 'map-pin', 'icon icon--sm') . e(zone_label((string) $item['zone'])) . '</li>';
    echo '<li>' . icon_svg($base, listing_icon((string) $item['listing_type']), 'icon icon--sm') . e(listing_phrase((string) $item['listing_type'])) . '</li>';
    echo '<li>' . icon_svg($base, 'clock', 'icon icon--sm') . '<span class="visually-hidden">Posted </span>' . time_tag((string) $item['created_at']) . '</li>';
    echo '</ul><div class="item-card__foot">' . status_badge((string) $item['listing_status'], $base);
    echo '<span class="item-card__cta">View item' . icon_svg($base, 'arrow-right') . '</span></div></div></a></li>';
}

function render_item_carousel(array $items, string $base, string $itemPage, string $id, string $label): void
{
    echo '<div class="carousel" data-carousel>';
    echo '<button class="carousel__btn carousel__btn--prev" type="button" data-carousel-prev aria-controls="' . e($id) . '" aria-label="Show previous items" hidden>' . icon_svg($base, 'arrow-left') . '</button>';
    echo '<ul class="grid-items carousel__track" id="' . e($id) . '" aria-label="' . e($label) . '" data-carousel-track>';
    foreach ($items as $item) {
        render_item_card($item, $base, $itemPage . '?id=' . (int) $item['item_id']);
    }
    echo '</ul>';
    echo '<button class="carousel__btn carousel__btn--next" type="button" data-carousel-next aria-controls="' . e($id) . '" aria-label="Show next items" hidden>' . icon_svg($base, 'arrow-right') . '</button>';
    echo '</div>';
}

function render_need_card(array $need, string $base, string $href, bool $withButton = true, string $state = '', string $activityHref = ''): void
{
    $id = 'need-' . (int) $need['request_id'];
    echo '<li data-type="' . e($need['incident_type']) . '" data-urgency="' . e($need['urgency']) . '" data-date="' . e(iso_date($need['created_at'])) . '" data-location="' . e($need['zone']) . '">';
    echo '<article class="need-card">';
    echo status_badge((string) $need['urgency'], $base);
    echo '<h3 id="' . e($id) . '">' . e($need['need']) . '</h3>';
    echo '<p class="need-card__details">' . e(need_summary($need)) . '</p>';
    echo '<p class="need-card__time">' . icon_svg($base, 'clock', 'icon icon--sm') . ' Asked ' . time_tag((string) $need['created_at'], false, true) . '</p>';
    if ($withButton && $state === 'own') {
        echo '<a class="btn btn--secondary" href="' . e($activityHref) . '" aria-describedby="' . e($id) . '">' . icon_svg($base, 'hand-heart') . 'Your request</a>';
    } elseif ($withButton && $state === 'offered') {
        echo '<a class="btn btn--secondary" href="' . e($activityHref) . '" aria-describedby="' . e($id) . '">' . icon_svg($base, 'circle-check') . 'Offer sent</a>';
    } elseif ($withButton) {
        echo '<a class="btn btn--amber" href="' . e($href) . '" aria-describedby="' . e($id) . '">Offer help</a>';
    }
    echo '</article></li>';
}

/** The eye button that sits inside a .password-field (js/password-toggle.js). */
function password_toggle(string $base, string $inputId): string
{
    return '<button class="password-field__toggle" type="button" data-password-toggle aria-controls="' . e($inputId)
        . '" aria-pressed="false" aria-label="Show password" title="Show password">'
        . icon_svg($base, 'eye') . '</button>';
}

/**
 * A vertical list of events, oldest first (DESIGN.md 7.12 Timeline).
 * Each event: label, detail, at (date-time), tone ('primary' | 'muted' | 'needs' | 'danger').
 */
function render_timeline(array $events, string $label, bool $compact = false): void
{
    if (!$events) {
        echo '<p class="table__note">Nothing has happened yet.</p>';
        return;
    }
    echo '<ol class="timeline' . ($compact ? ' timeline--compact' : '') . '" aria-label="' . e($label) . '">';
    $last = count($events) - 1;
    foreach (array_values($events) as $i => $event) {
        $tone = (string) ($event['tone'] ?? 'primary');
        $class = 'timeline__event timeline__event--' . $tone . ($i === $last ? ' timeline__event--latest' : '');
        echo '<li class="' . e($class) . '">';
        echo '<span class="timeline__dot" aria-hidden="true"></span>';
        echo '<div class="timeline__body">';
        echo '<p class="timeline__label">' . e((string) $event['label']) . '</p>';
        if (($event['detail'] ?? '') !== '') {
            echo '<p class="timeline__detail">' . e((string) $event['detail']) . '</p>';
        }
        echo '<p class="timeline__time">' . time_tag((string) $event['at'], !$compact) . '</p>';
        echo '</div></li>';
    }
    echo '</ol>';
}

/** A request's status history folded into a table cell. */
function render_request_history(array $events): void
{
    if (!$events) {
        return;
    }
    echo '<details class="history-toggle"><summary class="link">History <span class="visually-hidden">of this request</span>(' . count($events) . ')</summary>';
    render_timeline($events, 'Request history', true);
    echo '</details>';
}

/**
 * Admin review: who the member is and how their earlier posts turned out
 * (requirements 9, 11, 12 and 2). $history comes from member_history().
 */
function render_member_history(array $history, string $base, string $heading = 'Member history'): void
{
    $user = $history['user'];
    if (!$user) {
        return;
    }
    $ageDays = (int) floor((time() - (int) strtotime((string) $user['created_at'])) / 86400);
    echo '<section class="info-panel review-panel" aria-labelledby="history-title">';
    echo '<div class="info-panel__head"><p class="eyebrow">' . e($heading) . '</p><h2 id="history-title">' . e((string) $user['full_name']) . '</h2></div>';
    echo '<div class="badge-row">' . status_badge((string) $user['account_status'], $base);
    echo $user['email_verified_at'] ? status_badge('email_verified', $base) : status_badge('email_unverified', $base);
    if ($ageDays < 7) {
        echo status_badge('new_account', $base);
    }
    echo '</div>';
    echo '<dl class="detail-list">';
    echo '<dt>Member since</dt><dd>' . time_tag((string) $user['created_at'], true) . '</dd>';
    echo '<dt>Zone</dt><dd>' . e($user['zone'] ? zone_label((string) $user['zone']) : 'Not given') . '</dd>';
    echo '<dt>Incident reports</dt><dd>' . e(history_counts($history['incidents'], ['verified' => 'verified', 'resolved' => 'resolved', 'rejected' => 'rejected', 'reported' => 'waiting'])) . '</dd>';
    echo '<dt>Help requests</dt><dd>' . e(history_counts($history['help'], ['resolved' => 'resolved', 'in_progress' => 'in progress', 'declined' => 'declined', 'pending' => 'waiting'])) . '</dd>';
    echo '<dt>Donation offers</dt><dd>' . e(history_counts($history['offers'], ['delivered' => 'delivered', 'accepted' => 'accepted', 'declined' => 'declined', 'pending' => 'waiting'])) . '</dd>';
    echo '<dt>Items shared</dt><dd>' . (int) $history['items'] . ' listed · ' . (int) $history['handovers'] . ' handovers completed</dd>';
    echo '</dl>';
    if ($history['recent']) {
        echo '<h3 class="review-panel__subhead">Recent activity</h3>';
        $events = array_map(static fn (array $log): array => [
            'label' => (string) $log['action'],
            'detail' => (string) ($log['details'] ?? ''),
            'at' => (string) $log['created_at'],
            'tone' => 'muted',
        ], array_reverse($history['recent']));
        render_timeline($events, 'Recent activity of ' . $user['full_name'], true);
    }
    echo '</section>';
}

/**
 * Review criteria with their result in words and an icon (never colour alone).
 * Each check: [label, state 'pass' | 'warn' | 'info', detail].
 */
function render_review_checklist(array $checks, string $base, string $title = 'Checks before you decide'): void
{
    $icons = ['pass' => 'circle-check', 'warn' => 'triangle-alert', 'info' => 'circle-alert'];
    $words = ['pass' => 'OK', 'warn' => 'Check this', 'info' => 'Note'];
    echo '<section class="info-panel review-panel" aria-labelledby="checks-title">';
    echo '<div class="info-panel__head"><p class="eyebrow">Review criteria</p><h2 id="checks-title">' . e($title) . '</h2></div>';
    echo '<ul class="checklist">';
    foreach ($checks as [$label, $state, $detail]) {
        echo '<li class="checklist__item checklist__item--' . e($state) . '">' . icon_svg($base, $icons[$state] ?? 'circle-alert', 'icon checklist__icon');
        echo '<div><p class="checklist__label"><span class="visually-hidden">' . e($words[$state] ?? '') . ': </span>' . e($label) . '</p>';
        if ($detail !== '') {
            echo '<p class="checklist__detail">' . e($detail) . '</p>';
        }
        echo '</div></li>';
    }
    echo '</ul></section>';
}
