<?php
/**
 * Time labels, timelines and review history (requirements 1, 3, 6, 9, 10, 11).
 */

/**
 * "Just now", "5 minutes ago", "3 hours ago", "Yesterday", "2 days ago",
 * "Last week", "3 weeks ago"; after 30 days the date itself ("25 Nov 2026").
 */
function time_ago(?string $value, ?int $now = null): string
{
    if ($value === null || $value === '') {
        return '';
    }
    $time = strtotime($value);
    if ($time === false) {
        return '';
    }
    $now = $now ?? time();
    $seconds = $now - $time;
    if ($seconds < 60) {
        return 'Just now';
    }
    $minutes = intdiv($seconds, 60);
    if ($minutes < 60) {
        return $minutes === 1 ? '1 minute ago' : $minutes . ' minutes ago';
    }
    $hours = intdiv($minutes, 60);
    // Calendar days, so 11 pm yesterday is "Yesterday" at 8 am today.
    $days = (int) round((strtotime(date('Y-m-d', $now)) - strtotime(date('Y-m-d', $time))) / 86400);
    if ($hours < 24 && $days === 0) {
        return $hours === 1 ? '1 hour ago' : $hours . ' hours ago';
    }
    if ($days <= 1) {
        return 'Yesterday';
    }
    if ($days < 7) {
        return $days . ' days ago';
    }
    if ($days < 14) {
        return 'Last week';
    }
    if ($days < 30) {
        return intdiv($days, 7) . ' weeks ago';
    }
    return format_date($value, true);
}

/** ISO 8601 with the offset, for <time datetime>. */
function iso_datetime(?string $value): string
{
    if ($value === null || $value === '') {
        return '';
    }
    $time = strtotime($value);
    return $time === false ? '' : date('c', $time);
}

/**
 * <time> showing "5 hours ago", with the exact date and time as its tooltip
 * and, when $withExact is true, after it in muted text.
 */
function time_tag(?string $value, bool $withExact = false, bool $inSentence = false): string
{
    if ($value === null || $value === '') {
        return '';
    }
    $exact = format_datetime($value);
    $label = time_ago($value);
    // "You asked just now", but "Just now" when it starts a cell.
    if ($inSentence && !preg_match('/^\d/', $label) && $label !== format_date($value, true)) {
        $label = lcfirst($label);
    }
    $html = '<time class="time-ago" datetime="' . e(iso_datetime($value)) . '" title="' . e($exact) . '">' . e($label) . '</time>';
    if ($withExact && time_ago($value) !== format_date($value, true)) {
        $html .= ' <span class="time-exact">(' . e($exact) . ')</span>';
    }
    return $html;
}

// ---------------------------------------------------------------------------
// Item requests: every status change is kept (requirement 6).
// ---------------------------------------------------------------------------

function record_request_event(int $requestId, string $status, ?int $actorId, ?string $note = null): void
{
    db()->prepare(
        'INSERT INTO item_request_events (request_id, status, actor_id, note) VALUES (?, ?, ?, ?)'
    )->execute([$requestId, $status, $actorId, $note === null ? null : clean_text($note, 160)]);
}

/** Words for each request status in a history list. */
function request_event_label(string $status): string
{
    return [
        'pending' => 'Request sent',
        'accepted' => 'Accepted by the owner',
        'declined' => 'Declined',
        'completed' => 'Handed over',
        'cancelled' => 'Cancelled by the requester',
    ][$status] ?? ucfirst($status);
}

/**
 * The history of many requests at once: [request_id => [events…]], oldest first.
 */
function request_histories(array $requestIds): array
{
    $ids = array_values(array_unique(array_map('intval', $requestIds)));
    if (!$ids) {
        return [];
    }
    $marks = implode(',', array_fill(0, count($ids), '?'));
    $stmt = db()->prepare(
        "SELECT request_id, status, note, created_at FROM item_request_events
         WHERE request_id IN ($marks) ORDER BY created_at ASC, event_id ASC"
    );
    $stmt->execute($ids);
    $out = [];
    foreach ($stmt->fetchAll() as $row) {
        $out[(int) $row['request_id']][] = [
            'label' => request_event_label((string) $row['status']),
            'detail' => (string) ($row['note'] ?? ''),
            'at' => (string) $row['created_at'],
            'tone' => in_array($row['status'], ['declined', 'cancelled'], true) ? 'muted' : 'primary',
        ];
    }
    return $out;
}

// ---------------------------------------------------------------------------
// Item timeline (requirements 1 and 10).
// ---------------------------------------------------------------------------

/**
 * What happened to an item, oldest first. Names are left out unless
 * $forOwner, because the item page is public.
 */
function item_timeline(array $item, bool $forOwner): array
{
    $itemId = (int) $item['item_id'];
    $events = [[
        'label' => 'Posted',
        'detail' => $forOwner ? 'You shared this item.' : 'Shared by ' . first_name((string) ($item['owner_name'] ?? 'a neighbor')) . '.',
        'at' => (string) $item['created_at'],
        'tone' => 'primary',
    ]];

    $logs = db()->prepare(
        "SELECT action, details, created_at FROM activity_logs
         WHERE entity_type = 'items' AND entity_id = ?
           AND action IN ('Updated an item', 'Updated an item status', 'Hid a listing', 'Showed a listing', 'Removed an item')
         ORDER BY created_at ASC, activity_log_id ASC"
    );
    $logs->execute([$itemId]);
    foreach ($logs->fetchAll() as $log) {
        $action = (string) $log['action'];
        if ($action === 'Updated an item') {
            $events[] = ['label' => 'Details edited', 'detail' => '', 'at' => $log['created_at'], 'tone' => 'muted'];
        } elseif ($action === 'Updated an item status') {
            $parts = explode('→', (string) $log['details']);
            $status = trim((string) end($parts));
            $events[] = ['label' => 'Marked ' . ucfirst($status), 'detail' => '', 'at' => $log['created_at'], 'tone' => 'muted'];
        } elseif ($forOwner || $action === 'Showed a listing') {
            $labels = ['Hid a listing' => 'Hidden by an admin', 'Showed a listing' => 'Shown again', 'Removed an item' => 'Removed by you'];
            $events[] = ['label' => $labels[$action], 'detail' => '', 'at' => $log['created_at'], 'tone' => 'muted'];
        }
    }

    $requests = db()->prepare(
        "SELECT e.status, e.created_at, u.full_name
         FROM item_request_events e
         JOIN item_requests r ON r.request_id = e.request_id
         JOIN users u ON u.user_id = r.requester_id
         WHERE r.item_id = ? AND e.status IN ('pending', 'accepted', 'completed')
         ORDER BY e.created_at ASC, e.event_id ASC"
    );
    $requests->execute([$itemId]);
    foreach ($requests->fetchAll() as $row) {
        $who = $forOwner ? first_name((string) $row['full_name']) : 'A neighbor';
        $map = [
            'pending' => ['Requested', $who . ' asked for this item.'],
            'accepted' => ['Reserved', $forOwner ? 'You accepted ' . $who . "'s request." : 'The owner accepted a request.'],
            'completed' => ['Handed over', $forOwner ? 'You handed it to ' . $who . '.' : 'The item went to its new user.'],
        ];
        [$label, $detail] = $map[(string) $row['status']];
        $events[] = ['label' => $label, 'detail' => $detail, 'at' => (string) $row['created_at'], 'tone' => 'primary'];
    }

    if (!empty($item['verified_at'])) {
        $events[] = ['label' => 'Verified by Circlo', 'detail' => 'An admin checked this item.', 'at' => (string) $item['verified_at'], 'tone' => 'primary'];
    }

    usort($events, static fn (array $a, array $b): int => strtotime((string) $a['at']) <=> strtotime((string) $b['at']));
    return $events;
}

// ---------------------------------------------------------------------------
// Member history for admin reviews (requirements 9, 11, 12).
// ---------------------------------------------------------------------------

/**
 * What an admin needs to judge a member: account age, email check, and the
 * outcome of their earlier reports, help requests and offers.
 */
function member_history(int $userId): array
{
    $stmt = db()->prepare('SELECT user_id, full_name, email, zone, role, account_status, email_verified_at, created_at FROM users WHERE user_id = ?');
    $stmt->execute([$userId]);
    $user = $stmt->fetch() ?: [];

    $count = static function (string $sql) use ($userId): array {
        $q = db()->prepare($sql);
        $q->execute([$userId]);
        $out = [];
        foreach ($q->fetchAll() as $row) {
            $out[(string) $row['status']] = (int) $row['n'];
        }
        return $out;
    };

    return [
        'user' => $user,
        'incidents' => $count('SELECT status, COUNT(*) n FROM disaster_incidents WHERE reported_by = ? GROUP BY status'),
        'help' => $count('SELECT status, COUNT(*) n FROM assistance_requests WHERE requester_id = ? GROUP BY status'),
        'offers' => $count('SELECT status, COUNT(*) n FROM donation_offers WHERE donor_id = ? GROUP BY status'),
        'items' => scalar("SELECT COUNT(*) FROM items WHERE owner_id = ? AND listing_status <> 'hidden'", [$userId]),
        'handovers' => scalar(
            "SELECT COUNT(*) FROM item_requests r JOIN items i ON i.item_id = r.item_id
             WHERE r.status = 'completed' AND (i.owner_id = ? OR r.requester_id = ?)",
            [$userId, $userId]
        ),
        'recent' => (static function () use ($userId): array {
            $q = db()->prepare('SELECT action, details, created_at FROM activity_logs WHERE actor_id = ? ORDER BY created_at DESC, activity_log_id DESC LIMIT 6');
            $q->execute([$userId]);
            return $q->fetchAll();
        })(),
    ];
}

/** "3 total · 2 verified · 1 rejected" from a status → count map. */
function history_counts(array $counts, array $labels): string
{
    $total = array_sum($counts);
    if ($total === 0) {
        return 'None yet';
    }
    $parts = [$total . ' total'];
    foreach ($labels as $status => $label) {
        if (!empty($counts[$status])) {
            $parts[] = $counts[$status] . ' ' . $label;
        }
    }
    return implode(' · ', $parts);
}

// ---------------------------------------------------------------------------
// Item verification (requirement 2). Owners ask; admins approve or reject.
// ---------------------------------------------------------------------------

/** reason => [short label, why it matters]. */
function verification_reasons(): array
{
    return [
        'authenticity' => ['The item is genuine', 'Shows neighbors it is the real thing and matches the photo and description, not a copy or a fake.'],
        'condition' => ['It works and is in good condition', 'Confirms it works and is in the condition you described, so nobody travels for a broken item.'],
        'safety' => ['It is safe to use', 'Important for appliances, baby and kids items and tools: confirms nothing is damaged or recalled.'],
        'ownership' => ['It is mine to give or lend', 'Confirms the item belongs to you, which protects everyone against stolen or fraudulent listings.'],
    ];
}

function verification_reason_label(string $reason): string
{
    return verification_reasons()[$reason][0] ?? ucfirst($reason);
}

function latest_item_verification(int $itemId): ?array
{
    $stmt = db()->prepare('SELECT * FROM item_verifications WHERE item_id = ? ORDER BY created_at DESC, verification_id DESC LIMIT 1');
    $stmt->execute([$itemId]);
    return $stmt->fetch() ?: null;
}

/** The owner's line about verification on the item page. */
function render_item_verification_note(array $item, bool $isOwner, ?array $verification, string $base): void
{
    if (!empty($item['verified_at'])) {
        echo '<p class="info-panel__note">' . icon_svg($base, 'shield-check', 'icon icon--sm') . ' A Circlo admin checked this item ' . time_tag((string) $item['verified_at'], false, true) . '.</p>';
        return;
    }
    if (!$isOwner || $item['listing_status'] === 'hidden') {
        return;
    }
    if ($verification && $verification['status'] === 'pending') {
        echo '<p class="info-panel__note">' . icon_svg($base, 'hourglass', 'icon icon--sm') . ' You asked for verification ' . time_tag((string) $verification['created_at'], false, true) . '. An admin will check it soon.</p>';
        return;
    }
    if ($verification && $verification['status'] === 'rejected') {
        $note = trim((string) ($verification['review_note'] ?? ''));
        echo '<p class="info-panel__note">' . icon_svg($base, 'circle-x', 'icon icon--sm') . ' Not verified' . ($note !== '' ? ': ' . e($note) : '.') . '</p>';
    }
    echo '<a class="link" href="verify-item.php?id=' . (int) $item['item_id'] . '">' . icon_svg($base, 'shield-check', 'icon icon--sm') . ' Request verification</a>';
}
