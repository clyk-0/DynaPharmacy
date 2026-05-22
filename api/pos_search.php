<?php
require_once __DIR__ . '/api_bootstrap.php';
require_login();
require_permission('pos:use');
$db = db();
$user = current_user();
$branchId = (int)($user['branch_id'] ?? 0);
if ($branchId <= 0) {
    json_response(['ok' => false, 'message' => 'Branch not assigned for this account.'], 403);
}

$input = read_json_body();
$query = trim((string)($input['query'] ?? ''));
$page = max(1, (int)($input['page'] ?? 1));
$perPage = (int)($input['per_page'] ?? 11);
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
    . 'JOIN (SELECT ? AS branch_id) br ON p.branch_id = br.branch_id '
    . $joinSearch
    . 'JOIN (SELECT 1 AS positive) q ON b.qty_on_hand > 0 '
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
    'SELECT p.id AS product_id, p.name AS product_name, p.category, b.batch_number, '
    . 'DATE_FORMAT(b.expiry_date, "%Y-%m-%d") AS expiry_date, b.qty_on_hand, '
    . 'p.unit_price '
    . $base
    . 'ORDER BY b.received_at ASC, b.expiry_date ASC '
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
