<?php
/**
 * Read queries. Every user value is bound. Sort fragments come from fixed strings.
 */

function active_categories(): array
{
    return db()->query(
        'SELECT category_id, category_name, slug, icon FROM categories WHERE is_active = 1 ORDER BY category_name'
    )->fetchAll();
}

function category_by_slug(string $slug): ?array
{
    $stmt = db()->prepare('SELECT * FROM categories WHERE slug = ? AND is_active = 1');
    $stmt->execute([$slug]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function lock_user_row(int $userId): void
{
    db()->prepare('SELECT user_id FROM users WHERE user_id = ? FOR UPDATE')->execute([$userId]);
}

function too_many_recent(string $kind, int $userId): bool
{
    $sources = [
        'items' => ['items', 'owner_id', 10],
        'item_requests' => ['item_requests', 'requester_id', 10],
        'donation_offers' => ['donation_offers', 'donor_id', 10],
        'assistance_requests' => ['assistance_requests', 'requester_id', 5],
        'disaster_incidents' => ['disaster_incidents', 'reported_by', 5],
    ];
    if (!isset($sources[$kind])) {
        return false;
    }
    [$table, $column, $max] = $sources[$kind];
    $stmt = db()->prepare(
        "SELECT COUNT(*) FROM {$table} WHERE {$column} = ? AND created_at >= NOW() - INTERVAL 1 HOUR"
    );
    $stmt->execute([$userId]);
    return (int) $stmt->fetchColumn() >= $max;
}

function rate_limit_message(): string
{
    return 'You have sent a lot in the last hour. Please wait a while and try again.';
}

function open_offer_exists(int $needId, int $donorId): bool
{
    $stmt = db()->prepare(
        "SELECT 1 FROM donation_offers WHERE request_id = ? AND donor_id = ? AND status IN ('pending', 'accepted') LIMIT 1"
    );
    $stmt->execute([$needId, $donorId]);
    return (bool) $stmt->fetchColumn();
}

function open_offer_need_ids(int $donorId): array
{
    $stmt = db()->prepare(
        "SELECT DISTINCT request_id FROM donation_offers WHERE donor_id = ? AND status IN ('pending', 'accepted')"
    );
    $stmt->execute([$donorId]);
    return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
}

function need_card_state(array $need, ?array $viewer, array $offeredIds): string
{
    if (!$viewer) {
        return '';
    }
    if ((int) $need['requester_id'] === (int) $viewer['user_id']) {
        return 'own';
    }
    if (in_array((int) $need['request_id'], $offeredIds, true)) {
        return 'offered';
    }
    return '';
}

function item_request_block_message(int $itemId, int $requesterId): string
{
    $stmt = db()->prepare(
        "SELECT status FROM item_requests WHERE item_id = ? AND requester_id = ? AND status IN ('pending', 'accepted', 'declined')"
    );
    $stmt->execute([$itemId, $requesterId]);
    $statuses = $stmt->fetchAll(PDO::FETCH_COLUMN);
    if (in_array('pending', $statuses, true)) {
        return 'You already have a pending request for this item.';
    }
    if (in_array('accepted', $statuses, true)) {
        return 'The owner already accepted your request for this item.';
    }
    if (in_array('declined', $statuses, true)) {
        return 'The owner already declined your request for this item.';
    }
    return '';
}

function item_select_sql(): string
{
    return 'SELECT i.item_id, i.owner_id, i.title, i.description, i.listing_type, i.quantity, i.zone,
                   i.image_path, i.listing_status, i.hidden_reason, i.verified_at, i.created_at,
                   c.category_name, c.slug, c.icon, u.full_name AS owner_name
            FROM items i
            JOIN categories c ON c.category_id = i.category_id
            JOIN users u ON u.user_id = i.owner_id';
}

function browse_filters(): array
{
    $q = clean_text($_GET['q'] ?? '', 80);
    $category = one_of($_GET['category'] ?? '', array_column(active_categories(), 'slug'));
    $type = one_of($_GET['type'] ?? '', ['give', 'lend']);
    $location = one_of($_GET['location'] ?? '', array_keys(zones()));
    $page = max(1, (int) ($_GET['page'] ?? 1));
    return compact('q', 'category', 'type', 'location', 'page');
}

function fetch_browse(array $filters, int $perPage = 12): array
{
    $where = ["i.listing_status IN ('available', 'reserved')"];
    $params = [];
    if ($filters['q'] !== '') {
        $where[] = '(i.title LIKE ? OR i.description LIKE ? OR u.full_name LIKE ?)';
        $like = like_term($filters['q']);
        array_push($params, $like, $like, $like);
    }
    if ($filters['category'] !== '') {
        $where[] = 'c.slug = ?';
        $params[] = $filters['category'];
    }
    if ($filters['type'] !== '') {
        $where[] = 'i.listing_type = ?';
        $params[] = $filters['type'];
    }
    if ($filters['location'] !== '') {
        $where[] = 'i.zone = ?';
        $params[] = $filters['location'];
    }
    $sqlWhere = ' WHERE ' . implode(' AND ', $where);
    $count = db()->prepare('SELECT COUNT(*) FROM items i JOIN categories c ON c.category_id = i.category_id JOIN users u ON u.user_id = i.owner_id' . $sqlWhere);
    $count->execute($params);
    $total = (int) $count->fetchColumn();
    $page = paginate($total, $filters['page'], $perPage);
    $stmt = db()->prepare(item_select_sql() . $sqlWhere . ' ORDER BY i.created_at DESC LIMIT ' . (int) $perPage . ' OFFSET ' . (int) $page['offset']);
    $stmt->execute($params);
    return ['rows' => $stmt->fetchAll(), 'page' => $page];
}

function fetch_item(int $id): ?array
{
    $stmt = db()->prepare(item_select_sql() . ' WHERE i.item_id = ?');
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function item_pickup_spot(int $itemId): string
{
    $stmt = db()->prepare('SELECT pickup_spot FROM items WHERE item_id = ?');
    $stmt->execute([$itemId]);
    return (string) $stmt->fetchColumn();
}

function can_see_pickup_spot(array $item, int $viewerId): bool
{
    if ((int) $item['owner_id'] === $viewerId) {
        return true;
    }
    $stmt = db()->prepare(
        "SELECT 1 FROM item_requests WHERE item_id = ? AND requester_id = ? AND status IN ('accepted', 'completed') LIMIT 1"
    );
    $stmt->execute([(int) $item['item_id'], $viewerId]);
    return (bool) $stmt->fetchColumn();
}

function assistance_filters(): array
{
    $q = clean_text($_GET['q'] ?? '', 80);
    $type = one_of($_GET['type'] ?? '', array_keys(incident_types()));
    $urgency = one_of($_GET['urgency'] ?? '', ['high', 'medium', 'low']);
    $location = one_of($_GET['location'] ?? '', array_keys(zones()));
    $status = one_of($_GET['status'] ?? '', ['pending', 'in_progress', 'resolved', 'declined', 'in-progress']);
    if ($status === 'in-progress') {
        $status = 'in_progress';
    }
    $page = max(1, (int) ($_GET['page'] ?? 1));
    return compact('q', 'type', 'urgency', 'location', 'status', 'page');
}

function assistance_where(array $filters, bool $openOnly): array
{
    $where = [];
    $params = [];
    if ($openOnly) {
        // Declined requests never show to members; resolved ones are done.
        $where[] = "a.status IN ('pending', 'in_progress')";
    }
    if ($filters['q'] !== '') {
        $where[] = '(a.need LIKE ? OR a.quantity_text LIKE ? OR a.details LIKE ? OR u.full_name LIKE ?)';
        $like = like_term($filters['q']);
        array_push($params, $like, $like, $like, $like);
    }
    if ($filters['type'] !== '') {
        $where[] = 'a.incident_type = ?';
        $params[] = $filters['type'];
    }
    if ($filters['urgency'] !== '') {
        $where[] = 'a.urgency = ?';
        $params[] = $filters['urgency'];
    }
    if ($filters['location'] !== '') {
        $where[] = 'a.zone = ?';
        $params[] = $filters['location'];
    }
    if (!$openOnly && $filters['status'] !== '') {
        $where[] = 'a.status = ?';
        $params[] = $filters['status'];
    }
    return [$where, $params];
}

function fetch_needs(array $filters, bool $openOnly, int $perPage): array
{
    [$where, $params] = assistance_where($filters, $openOnly);
    $sqlWhere = $where ? ' WHERE ' . implode(' AND ', $where) : '';
    $from = ' FROM assistance_requests a JOIN users u ON u.user_id = a.requester_id';
    $count = db()->prepare('SELECT COUNT(*)' . $from . $sqlWhere);
    $count->execute($params);
    $total = (int) $count->fetchColumn();
    $page = paginate($total, $filters['page'], $perPage);
    $order = urgency_order_sql();
    $stmt = db()->prepare(
        'SELECT a.*, u.full_name AS requester_name' . $from . $sqlWhere
        . ' ORDER BY ' . $order . ' LIMIT ' . (int) $perPage . ' OFFSET ' . (int) $page['offset']
    );
    $stmt->execute($params);
    $tallies = ['high' => 0, 'medium' => 0, 'low' => 0];
    $tallyFilters = $filters;
    $tallyFilters['urgency'] = '';
    [$tWhere, $tParams] = assistance_where($tallyFilters, $openOnly);
    $tSql = $tWhere ? ' WHERE ' . implode(' AND ', $tWhere) : '';
    $tally = db()->prepare('SELECT a.urgency, COUNT(*) AS total' . $from . $tSql . ' GROUP BY a.urgency');
    $tally->execute($tParams);
    foreach ($tally->fetchAll() as $row) {
        $tallies[$row['urgency']] = (int) $row['total'];
    }
    $tallies['all'] = $tallies['high'] + $tallies['medium'] + $tallies['low'];
    return ['rows' => $stmt->fetchAll(), 'page' => $page, 'tallies' => $tallies];
}

function fetch_need(int $id): ?array
{
    $stmt = db()->prepare(
        'SELECT a.*, u.full_name AS requester_name
         FROM assistance_requests a
         JOIN users u ON u.user_id = a.requester_id
         WHERE a.request_id = ?'
    );
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function fetch_verified_incidents(int $pageNumber = 1, int $perPage = 6): array
{
    $perPage = max(1, $perPage);
    $total = scalar("SELECT COUNT(*) FROM disaster_incidents WHERE status = 'verified'");
    $page = paginate($total, max(1, $pageNumber), $perPage);
    $stmt = db()->prepare(
        "SELECT incident_id, incident_type, zone, incident_date, people_affected, description
         FROM disaster_incidents
         WHERE status = 'verified'
         ORDER BY reviewed_at DESC, incident_date DESC, incident_id DESC
         LIMIT {$perPage} OFFSET " . (int) $page['offset']
    );
    $stmt->execute();
    return ['rows' => $stmt->fetchAll(), 'page' => $page];
}

function scalar(string $sql, array $params = []): int
{
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return (int) $stmt->fetchColumn();
}
