<?php
require_once __DIR__ . '/api_bootstrap.php';
$db = db();
$input = read_json_body();
$query = trim((string)($input['query'] ?? ''));
$branchId = (int)($input['branch_id'] ?? 0);
$page = max(1, (int)($input['page'] ?? 1));
$perPage = (int)($input['per_page'] ?? 10);
if ($perPage < 1 || $perPage > 50) {
    $perPage = 10;
}
$offset = ($page - 1) * $perPage;

$params = [$branchId];
$joinSearch = '';
if ($query !== '') {
    $joinSearch = 'JOIN (SELECT 1 AS search_join) sj ON ('
        . 'p.name LIKE ? OR p.generic_name LIKE ? OR p.sku LIKE ? OR p.category LIKE ? OR b.batch_number LIKE ?) ';
    $likeSearch = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $query) . '%';
    $params[] = $likeSearch;
    $params[] = $likeSearch;
    $params[] = $likeSearch;
    $params[] = $likeSearch;
    $params[] = $likeSearch;
}

$base = 'FROM inventory_batches b '
    . 'JOIN products p ON p.id = b.product_id '
    . 'JOIN branches br ON br.id = p.branch_id '
    . 'JOIN (SELECT ? AS branch_id) fb ON (fb.branch_id = 0 OR p.branch_id = fb.branch_id) '
    . $joinSearch
    . 'JOIN (SELECT 0 AS archived) a ON (a.archived = 0 AND p.archived_at IS NULL AND b.archived_at IS NULL) ';

$countStmt = $db->prepare('SELECT COUNT(b.id) AS total ' . $base);
$countStmt->execute($params);
$totalRow = $countStmt->fetch();
$total = (int)($totalRow['total'] ?? 0);
$totalPages = max(1, (int)ceil($total / $perPage));
if ($page > $totalPages) {
    $page = $totalPages;
    $offset = ($page - 1) * $perPage;
}

$stmt = $db->prepare(
    'SELECT p.name AS product_name, p.category, b.batch_number, DATE_FORMAT(b.expiry_date, "%Y-%m-%d") AS expiry_date, '
    . 'b.qty_on_hand, br.name AS branch_name, '
    . 'CASE WHEN b.qty_on_hand <= p.reorder_level THEN "Low" ELSE "Available" END AS status '
    . $base
    . 'ORDER BY b.expiry_date ASC '
    . 'LIMIT ' . (int)$perPage . ' OFFSET ' . (int)$offset
);
$stmt->execute($params);

json_response([
    'rows' => $stmt->fetchAll(),
    'page' => $page,
    'per_page' => $perPage,
    'total' => $total,
    'total_pages' => $totalPages
]);
