<?php
require_once __DIR__ . '/api_bootstrap.php';
require_login();
require_permission('inventory:read');
$db = db();
$config = require __DIR__ . '/../config/config.php';

$search = trim((string)($_GET['search'] ?? ''));
$branchId = (int)($_GET['branch_id'] ?? 0);
$archiveFilter = (int)($_GET['show_archived'] ?? 0);
$sort = (string)($_GET['sort'] ?? 'expiry_date');
$dir = strtolower((string)($_GET['dir'] ?? 'desc')) === 'asc' ? 'ASC' : 'DESC';

[$page, $perPage, $offset] = pagination_params((int)$config['pagination']['per_page']);

$sortMap = [
    'product_name' => 'p.name',
    'expiry_date' => 'b.expiry_date',
    'qty_on_hand' => 'b.qty_on_hand',
    'branch_name' => 'br.name'
];
$orderBy = $sortMap[$sort] ?? 'b.expiry_date';

$joinSearch = '';
$params = [$branchId, $archiveFilter];
if ($search !== '') {
    $joinSearch = 'JOIN (SELECT 1 AS search_join) sj ON ('
        . 'p.name LIKE ? OR p.generic_name LIKE ? OR p.sku LIKE ? OR p.category LIKE ? OR b.batch_number LIKE ?) ';
    $likeSearch = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search) . '%';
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
    . 'JOIN (SELECT ? AS archive_filter) fa ON ('
    . '(fa.archive_filter = 0 AND p.archived_at IS NULL AND b.archived_at IS NULL) '
    . 'OR fa.archive_filter = 1 '
    . 'OR (fa.archive_filter = 2 AND (p.archived_at IS NOT NULL OR b.archived_at IS NOT NULL))) '
    . $joinSearch;

$countStmt = $db->prepare('SELECT COUNT(b.id) AS total ' . $base);
$countStmt->execute($params);
$totalRow = $countStmt->fetch();

$listSql = 'SELECT p.id AS product_id, b.id AS batch_id, p.name AS product_name, p.generic_name, p.sku, '
    . 'p.category, p.unit, p.unit_price, p.reorder_level, p.branch_id, br.name AS branch_name, '
    . 'p.status, DATE_FORMAT(p.archived_at, "%Y-%m-%d %H:%i:%s") AS product_archived_at, '
    . 'DATE_FORMAT(b.archived_at, "%Y-%m-%d %H:%i:%s") AS archived_at, '
    . 'b.batch_number, DATE_FORMAT(b.expiry_date, "%Y-%m-%d") AS expiry_date, '
    . 'DATE_FORMAT(b.expiry_date, "%Y-%m-%d") AS expiry_date_raw, '
    . 'b.qty_on_hand, DATE_FORMAT(b.received_at, "%Y-%m-%d") AS received_at_raw '
    . $base
    . 'ORDER BY ' . $orderBy . ' ' . $dir . ' '
    . 'LIMIT ' . (int)$perPage . ' OFFSET ' . (int)$offset;

$listStmt = $db->prepare($listSql);
$listStmt->execute($params);

json_response([
    'rows' => $listStmt->fetchAll(),
    'page' => $page,
    'total' => (int)($totalRow['total'] ?? 0)
]);
