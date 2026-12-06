<?php
/**
 * Shared list screens so the visitor and member pages use the same markup.
 */

function render_browse_screen(string $base, string $self, string $itemPage): void
{
    $filters = browse_filters();
    $result = fetch_browse($filters);
    $rows = $result['rows'];
    $page = $result['page'];
    ?>
    <main id="main" class="page"><div class="container">
      <div class="page-head">
        <p class="eyebrow">Everyday sharing</p>
        <h1>Browse items</h1>
        <p class="lead">Find things your neighbors are ready to give or lend.</p>
      </div>
      <form class="toolbar toolbar--panel" role="search" action="<?= e($self) ?>" method="get" aria-label="Search items" data-filter-form="items-list" data-filter-live>
        <div class="field toolbar__search">
          <label class="field__label" for="q">Search items</label>
          <div class="search-input">
            <?= icon_svg($base, 'search', 'icon search-input__icon') ?>
            <input class="field__input search-input__control" type="search" id="q" name="q" placeholder="e.g. Study table" value="<?= e($filters['q']) ?>">
            <button class="search-input__clear" type="button" aria-label="Clear search" data-search-clear hidden><?= icon_svg($base, 'x') ?></button>
          </div>
        </div>
        <div class="field toolbar__filter">
          <label class="field__label" for="category">Category</label>
          <select class="field__input" id="category" name="category"><?php filter_category_options($filters['category']); ?></select>
        </div>
        <div class="field toolbar__filter">
          <label class="field__label" for="type">Type</label>
          <select class="field__input" id="type" name="type">
            <option value="">To give or lend</option>
            <option value="give"<?= $filters['type'] === 'give' ? ' selected' : '' ?>>To give</option>
            <option value="lend"<?= $filters['type'] === 'lend' ? ' selected' : '' ?>>To lend</option>
          </select>
        </div>
        <div class="field toolbar__filter">
          <label class="field__label" for="location">Location</label>
          <select class="field__input" id="location" name="location">
            <option value="">All locations</option>
            <?php foreach (zones() as $value => $label): ?>
              <option value="<?= e($value) ?>"<?= $filters['location'] === $value ? ' selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <button class="btn btn--secondary" type="submit">Search</button>
      </form>
      <h2 class="visually-hidden" id="items-title">Items</h2>
      <p class="visually-hidden" role="status" data-filter-status="items-list"></p>
      <div class="results-bar">
        <p class="results-bar__count" data-filter-count="items-list"><?= e(count_label($page['total'], 'item', 'items')) ?></p>
        <ul class="results-bar__chips" aria-label="Active filters" data-filter-chips="items-list" data-icon-href="<?= e($base) ?>assets/icons/icons.svg#x"></ul>
        <button class="link" type="button" data-filter-clear="items-list" hidden>Clear all</button>
      </div>
      <ul class="grid-items" id="items-list" aria-labelledby="items-title" data-filter-list data-filter-noun="item">
        <?php foreach ($rows as $item): ?>
          <?php render_item_card($item, $base, $itemPage . '?id=' . (int) $item['item_id']); ?>
        <?php endforeach; ?>
      </ul>
      <div class="empty-state" data-filter-empty="items-list"<?= $rows ? ' hidden' : '' ?>>
        <span class="empty-state__icon"><?= icon_svg($base, 'search-x', 'icon icon--lg') ?></span>
        <h2 class="empty-state__title">No items match your search</h2>
        <p class="empty-state__text">Try another word, or remove a filter to see more items.</p>
        <a class="btn btn--secondary" href="<?= e($self) ?>">Clear filters</a>
      </div>
      <?php render_pagination($self, $page['page'], $page['pages']); ?>
    </div></main>
    <?php
}

function render_disaster_screen(string $base, string $self, bool $member): void
{
    $view = one_of($_GET['view'] ?? '', ['needs', 'reports']);
    if ($view === 'reports') {
        $result = fetch_verified_incidents(max(1, (int) ($_GET['page'] ?? 1)));
        $rows = $result['rows'];
        $page = $result['page'];
    } else {
        $view = 'needs';
        $filters = assistance_filters();
        $result = fetch_needs($filters, true, 6);
        $rows = $result['rows'];
        $tallies = $result['tallies'];
        $page = $result['page'];
    }
    $report = $member ? 'report-incident.php' : 'login.php?next=' . rawurlencode('member/report-incident.php');
    $ask = $member ? 'ask-for-help.php' : 'login.php?next=' . rawurlencode('member/ask-for-help.php');
    // Admins see this page read-only: no report, ask or offer buttons, only links to their review queues.
    $viewer = current_user();
    $isAdmin = $viewer !== null && $viewer['role'] === 'admin';
    ?>
    <main id="main" class="page"><div class="container">
      <div class="page-head">
        <p class="eyebrow eyebrow--needs">Disaster help</p>
        <h1>Disaster help</h1>
        <p class="lead"><?= $isAdmin
          ? 'What members see on Disaster help. Reports and requests are reviewed in the admin area.'
          : ($member
            ? 'See what families nearby need, or tell neighbors what happened.'
            : 'See what families nearby need after a disaster, and log in to offer what you can.') ?></p>
      </div>
      <?php if ($isAdmin): ?>
      <section class="panel panel--needs help-panel" aria-labelledby="get-help-title">
        <div class="help-panel__head">
          <p class="eyebrow eyebrow--needs">Admin</p>
          <h2 id="get-help-title">Review what members sent</h2>
          <p class="lead">Members report incidents and ask for help here. You check them in the admin area.</p>
        </div>
        <ul class="action-list help-panel__actions">
          <li>
            <a class="action-list__link action-list__link--needs" href="<?= e($base) ?>admin/incidents.php">
              <?= icon_svg($base, 'flag', 'icon action-list__icon') ?>
              <span class="action-list__text">
                <span class="action-list__title">Review incidents</span>
                <span class="action-list__desc">Check new reports before they are shared.</span>
              </span>
            </a>
          </li>
          <li>
            <a class="action-list__link action-list__link--needs" href="<?= e($base) ?>admin/assistance.php">
              <?= icon_svg($base, 'life-buoy', 'icon action-list__icon') ?>
              <span class="action-list__text">
                <span class="action-list__title">Review help requests</span>
                <span class="action-list__desc">Approve, resolve or decline what families asked for.</span>
              </span>
            </a>
          </li>
        </ul>
      </section>
      <?php else: ?>
      <section class="panel panel--needs help-panel" aria-labelledby="get-help-title">
        <div class="help-panel__head">
          <p class="eyebrow eyebrow--needs">Get help</p>
          <h2 id="get-help-title">Something happened, or do you need help?</h2>
          <p class="lead">Tell admins and neighbors about an incident, or ask for what your family needs.<?= $member ? '' : ' You will be asked to log in first.' ?></p>
        </div>
        <ul class="action-list help-panel__actions">
          <li>
            <a class="action-list__link action-list__link--needs" href="<?= e($report) ?>">
              <?= icon_svg($base, 'flag', 'icon action-list__icon') ?>
              <span class="action-list__text">
                <span class="action-list__title">Report an incident</span>
                <span class="action-list__desc">A flood, fire, typhoon, earthquake or accident in your area. An admin checks it before it is shared.</span>
              </span>
            </a>
          </li>
          <li>
            <a class="action-list__link action-list__link--needs" href="<?= e($ask) ?>">
              <?= icon_svg($base, 'life-buoy', 'icon action-list__icon') ?>
              <span class="action-list__text">
                <span class="action-list__title">Ask for help</span>
                <span class="action-list__desc">Food, water, blankets, clothes or other things your family needs. Neighbors can offer what they have.</span>
              </span>
            </a>
          </li>
        </ul>
        <p class="help-panel__emergency"><?= icon_svg($base, 'triangle-alert', 'icon icon--sm') ?> <span><strong>In danger right now?</strong> Call 911 or your barangay first. Circlo is not an emergency response service.</span></p>
      </section>
      <?php endif; ?>
      <nav class="tabs" aria-label="Disaster help sections">
        <ul class="tabs__list">
          <li><a class="tabs__link" href="<?= e($self) ?>"<?= $view === 'needs' ? ' aria-current="page"' : '' ?>>Help requests</a></li>
          <li><a class="tabs__link" href="<?= e($self . '?view=reports') ?>"<?= $view === 'reports' ? ' aria-current="page"' : '' ?>>Verified reports</a></li>
        </ul>
      </nav>
      <?php if ($view === 'reports'): ?>
        <section aria-labelledby="verified-reports-title">
          <div class="page-head">
            <h2 id="verified-reports-title">Verified incident reports</h2>
            <p class="lead">Incident reports reviewed and verified by Circlo admins.</p>
          </div>
          <div class="results-bar">
            <p class="results-bar__count"><?= e(count_label($page['total'], 'report', 'reports')) ?></p>
          </div>
          <?php render_verified_incident_cards($rows, $base); ?>
          <?php render_pagination($self, $page['page'], $page['pages']); ?>
        </section>
      <?php else: ?>
      <form class="toolbar toolbar--panel" role="search" action="<?= e($self) ?>" method="get" aria-label="Search needs" data-filter-form="needs-list" data-filter-live>
        <fieldset class="segmented toolbar__segmented">
          <legend class="field__legend">Urgency</legend>
          <div class="segmented__options">
            <?php
            $levels = [
                '' => ['All', ''],
                'high' => ['High', 'segmented__option--high'],
                'medium' => ['Medium', 'segmented__option--medium'],
                'low' => ['Low', 'segmented__option--low'],
            ];
            $icons = ['high' => 'triangle-alert', 'medium' => 'circle-alert', 'low' => 'arrow-down'];
            foreach ($levels as $value => $meta):
                $count = $value === '' ? $tallies['all'] : $tallies[$value];
                $checked = $filters['urgency'] === $value ? ' checked' : '';
                $class = 'segmented__option' . ($meta[1] !== '' ? ' ' . $meta[1] : '');
            ?>
            <label class="<?= e($class) ?>">
              <input class="segmented__input" type="radio" name="urgency" value="<?= e($value) ?>"<?= $checked ?><?= $value !== '' ? ' data-chip-label="' . e($meta[0] . ' urgency') . '"' : '' ?>>
              <?php if ($value !== ''): ?><?= icon_svg($base, $icons[$value]) ?><?php endif; ?>
              <?= e($meta[0]) ?><?php if ($value !== ''): ?><span class="visually-hidden"> urgency</span><?php endif; ?>
              <span class="segmented__count" data-filter-tally><?= (int) $count ?></span>
            </label>
            <?php endforeach; ?>
          </div>
        </fieldset>
        <div class="field toolbar__search">
          <label class="field__label" for="q">Search needs</label>
          <div class="search-input">
            <?= icon_svg($base, 'search', 'icon search-input__icon') ?>
            <input class="field__input search-input__control" type="search" id="q" name="q" placeholder="e.g. Blankets" value="<?= e($filters['q']) ?>">
            <button class="search-input__clear" type="button" aria-label="Clear search" data-search-clear hidden><?= icon_svg($base, 'x') ?></button>
          </div>
        </div>
        <div class="field toolbar__filter">
          <label class="field__label" for="type">Type</label>
          <select class="field__input" id="type" name="type">
            <option value="">All types</option>
            <?php foreach (incident_types() as $value => $label): if ($value === 'other') continue; ?>
              <option value="<?= e($value) ?>"<?= $filters['type'] === $value ? ' selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="field toolbar__filter">
          <label class="field__label" for="location">Location</label>
          <select class="field__input" id="location" name="location">
            <option value="">All locations</option>
            <?php foreach (zones() as $value => $label): ?>
              <option value="<?= e($value) ?>"<?= $filters['location'] === $value ? ' selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <button class="btn btn--secondary" type="submit">Search</button>
      </form>
      <h2 class="visually-hidden" id="needs-title">Open needs</h2>
      <p class="visually-hidden" role="status" data-filter-status="needs-list"></p>
      <div class="results-bar">
        <p class="results-bar__count" data-filter-count="needs-list"><?= e(count_label($page['total'], 'need', 'needs')) ?></p>
        <ul class="results-bar__chips" aria-label="Active filters" data-filter-chips="needs-list" data-icon-href="<?= e($base) ?>assets/icons/icons.svg#x"></ul>
        <button class="link" type="button" data-filter-clear="needs-list" hidden>Clear all</button>
      </div>
      <ul class="grid-needs" id="needs-list" data-sort="urgency" aria-labelledby="needs-title" data-filter-list data-filter-noun="need">
        <?php
          $offeredIds = $viewer && !$isAdmin ? open_offer_need_ids((int) $viewer['user_id']) : [];
          $activity = $member ? 'donations-reports.php' : 'member/donations-reports.php';
        ?>
        <?php foreach ($rows as $need): ?>
          <?php
            $offer = $member
                ? 'offer-donation.php?need=' . (int) $need['request_id']
                : ($viewer
                    ? 'member/offer-donation.php?need=' . (int) $need['request_id']
                    : 'login.php?next=' . rawurlencode('member/offer-donation.php?need=' . (int) $need['request_id']));
            render_need_card($need, $base, $offer, !$isAdmin, need_card_state($need, $viewer, $offeredIds), $activity);
          ?>
        <?php endforeach; ?>
      </ul>
      <div class="empty-state" data-filter-empty="needs-list"<?= $rows ? ' hidden' : '' ?>>
        <span class="empty-state__icon"><?= icon_svg($base, 'search-x', 'icon icon--lg') ?></span>
        <h2 class="empty-state__title">No needs match your search</h2>
        <p class="empty-state__text">Try another word, or remove a filter.</p>
        <a class="btn btn--secondary" href="<?= e($self) ?>">Clear filters</a>
      </div>
      <?php render_pagination($self, $page['page'], $page['pages']); ?>
      <?php endif; ?>
    </div></main>
    <?php
}
