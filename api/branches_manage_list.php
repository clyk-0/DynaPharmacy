<?php
require_once __DIR__ . '/api_bootstrap.php';
require_login();
require_permission('branches:manage');
$db = db();
$config = require __DIR__ . '/../config/config.php';

$search = trim((string)($_GET['search'] ?? ''));
$status = (string)($_GET['status'] ?? 'all');
$showArchived = (int)($_GET['show_archived'] ?? 0);
$sort = (string)($_GET['sort'] ?? 'name');
$dir = strtolower((string)($_GET['dir'] ?? 'asc')) === 'desc' ? 'DESC' : 'ASC';

[$page, $perPage, $offset] = pagination_params((int)$config['pagination']['per_page']);

$sortMap = [
    'name' => 'b.name',
    'status' => 'b.status',
    'created_at' => 'b.created_at'
];
$orderBy = $sortMap[$sort] ?? 'b.name';

$joinSearch = '';
$params = [$status, $showArchived];
if ($search !== '') {
    $joinSearch = 'JOIN (SELECT ? AS q) fq ON (MATCH(b.name, b.location, b.contact) AGAINST (fq.q IN BOOLEAN MODE)) ';
    $params[] = $search . '*';
}

$base = 'FROM branches b '
    . 'JOIN (SELECT ? AS status) fs ON (fs.status = "all" OR b.status = fs.status) '
    . 'JOIN (SELECT ? AS show_archived) fa ON (fa.show_archived = 1 OR b.archived_at IS NULL) '
    . $joinSearch;

$countStmt = $db->prepare('SELECT COUNT(b.id) AS total ' . $base);
$countStmt->execute($params);
$totalRow = $countStmt->fetch();

$listSql = 'SELECT b.id AS branch_id, b.name, b.location, b.contact, b.status, '
    . 'DATE_FORMAT(b.created_at, "%Y-%m-%d") AS created_at '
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
