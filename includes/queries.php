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

function item_select_sql(): string
{
    return 'SELECT i.item_id, i.owner_id, i.title, i.description, i.listing_type, i.quantity, i.zone,
                   i.image_path, i.listing_status, i.hidden_reason, i.created_at,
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

function assistance_filters(): array
{
    $q = clean_text($_GET['q'] ?? '', 80);
    $type = one_of($_GET['type'] ?? '', array_keys(incident_types()));
    $urgency = one_of($_GET['urgency'] ?? '', ['high', 'medium', 'low']);
    $location = one_of($_GET['location'] ?? '', array_keys(zones()));
    $status = one_of($_GET['status'] ?? '', ['pending', 'in_progress', 'resolved', 'in-progress']);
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
        $where[] = "a.status <> 'resolved'";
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

function scalar(string $sql, array $params = []): int
{
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return (int) $stmt->fetchColumn();
}
