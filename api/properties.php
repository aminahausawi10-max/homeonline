<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/Database.php';
require_once __DIR__ . '/../app/Helpers.php';
require_once __DIR__ . '/../app/Auth.php';

$pdo = Database::pdo();
$user = Auth::user();

// Optional fetch by comma-separated IDs (for Saved & Compare pages)
if (!empty($_GET['ids'])) {
    $rawIds = array_filter(array_map('intval', explode(',', (string)$_GET['ids'])));
    if (empty($rawIds)) {
        json_response(['ok' => true, 'properties' => []]);
    }
    $placeholders = implode(',', array_fill(0, count($rawIds), '?'));
    $stmt = $pdo->prepare(
        "SELECT p.*, l.full_name AS landlord_name, l.verification_status AS landlord_verified,
                COALESCE((SELECT file_path FROM property_photos WHERE property_id = p.id ORDER BY is_primary DESC, sort_order ASC LIMIT 1), '/assets/images/properties/prop-101.jpg') AS primary_photo
         FROM properties p
         JOIN landlords l ON l.id = p.landlord_id
         WHERE p.id IN ($placeholders) AND p.verification_status = 'verified'"
    );
    $stmt->execute(array_values($rawIds));
    json_response(['ok' => true, 'properties' => $stmt->fetchAll()]);
}

$where = ["p.verification_status = 'verified'", "p.listing_status = 'active'"];
$params = [];

if (!empty($_GET['state'])) {
    $where[] = 'p.state = ?';
    $params[] = trim((string)$_GET['state']);
}
if (!empty($_GET['lga'])) {
    $where[] = 'p.lga = ?';
    $params[] = trim((string)$_GET['lga']);
}
if (!empty($_GET['town'])) {
    $town = '%' . trim((string)$_GET['town']) . '%';
    $where[] = '(p.town LIKE ? OR p.neighborhood LIKE ? OR p.street_address LIKE ?)';
    array_push($params, $town, $town, $town);
}
if (!empty($_GET['neighborhood'])) {
    $where[] = 'p.neighborhood = ?';
    $params[] = trim((string)$_GET['neighborhood']);
}
if (!empty($_GET['property_type'])) {
    $where[] = 'p.property_type = ?';
    $params[] = trim((string)$_GET['property_type']);
}
if (!empty($_GET['listing_option'])) {
    $where[] = 'p.listing_option = ?';
    $params[] = trim((string)$_GET['listing_option']);
}
if (!empty($_GET['bedrooms'])) {
    $where[] = 'p.bedrooms >= ?';
    $params[] = (int)$_GET['bedrooms'];
}
if (!empty($_GET['bathrooms'])) {
    $where[] = 'p.bathrooms >= ?';
    $params[] = (int)$_GET['bathrooms'];
}
if (!empty($_GET['condition'])) {
    $where[] = 'p.condition_type = ?';
    $params[] = trim((string)$_GET['condition']);
}
if (!empty($_GET['min_rent'])) {
    $where[] = 'p.annual_rent >= ?';
    $params[] = (int)$_GET['min_rent'];
}
if (!empty($_GET['max_rent'])) {
    $where[] = 'p.annual_rent <= ?';
    $params[] = (int)$_GET['max_rent'];
}
if (!empty($_GET['q'])) {
    $q = '%' . trim((string)$_GET['q']) . '%';
    $where[] = '(p.title LIKE ? OR p.neighborhood LIKE ? OR p.town LIKE ? OR p.registry_code LIKE ? OR p.description LIKE ? OR p.amenities_json LIKE ?)';
    array_push($params, $q, $q, $q, $q, $q, $q);
}

$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = min(24, max(6, (int)($_GET['per_page'] ?? 9)));
$offset = ($page - 1) * $perPage;
$whereSql = implode(' AND ', $where);

$countStmt = $pdo->prepare("SELECT COUNT(*) FROM properties p WHERE $whereSql");
$countStmt->execute($params);
$total = (int)$countStmt->fetchColumn();

$sort = match ($_GET['sort'] ?? 'featured') {
    'rent_asc'  => 'p.annual_rent ASC',
    'rent_desc' => 'p.annual_rent DESC',
    'newest'    => 'p.created_at DESC',
    default     => 'p.is_featured DESC, p.created_at DESC',
};

$stmt = $pdo->prepare(
    "SELECT p.*, l.full_name AS landlord_name, l.phone AS landlord_phone, l.verification_status AS landlord_verified,
            COALESCE((SELECT file_path FROM property_photos WHERE property_id = p.id ORDER BY is_primary DESC, sort_order ASC LIMIT 1), '/assets/images/properties/prop-101.jpg') AS primary_photo
     FROM properties p
     JOIN landlords l ON l.id = p.landlord_id
     WHERE $whereSql
     ORDER BY $sort
     LIMIT $perPage OFFSET $offset"
);
$stmt->execute($params);
$results = $stmt->fetchAll();

// Save search history to user account if requested
if ($user && !empty($_GET['save_search'])) {
    $trackedFilters = array_filter([
        'state'          => $_GET['state'] ?? '',
        'lga'            => $_GET['lga'] ?? '',
        'town'           => $_GET['town'] ?? '',
        'property_type'  => $_GET['property_type'] ?? '',
        'listing_option' => $_GET['listing_option'] ?? '',
        'bedrooms'       => $_GET['bedrooms'] ?? '',
        'bathrooms'      => $_GET['bathrooms'] ?? '',
        'min_rent'       => $_GET['min_rent'] ?? '',
        'max_rent'       => $_GET['max_rent'] ?? '',
        'q'              => $_GET['q'] ?? '',
    ], fn($v) => $v !== '');
    if (!empty($trackedFilters)) {
        $pdo->prepare('INSERT INTO user_searches (user_id, filters_json, results_count) VALUES (?, ?, ?)')
            ->execute([(int)$user['id'], json_encode($trackedFilters, JSON_UNESCAPED_UNICODE), $total]);
    }
}

json_response([
    'ok'          => true,
    'total'       => $total,
    'page'        => $page,
    'per_page'    => $perPage,
    'total_pages' => (int)max(1, ceil($total / $perPage)),
    'properties'  => $results,
]);
