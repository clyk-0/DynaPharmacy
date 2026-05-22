<?php
require_once __DIR__ . '/api_bootstrap.php';
require_login();
require_permission('users:manage');
$db = db();
$config = require __DIR__ . '/../config/config.php';

$search = trim((string)($_GET['search'] ?? ''));
$roleId = (int)($_GET['role_id'] ?? 0);
$status = (string)($_GET['status'] ?? 'all');
$branchId = (int)($_GET['branch_id'] ?? 0);
$showArchived = (int)($_GET['show_archived'] ?? 0);
$sort = (string)($_GET['sort'] ?? 'full_name');
$dir = strtolower((string)($_GET['dir'] ?? 'asc')) === 'desc' ? 'DESC' : 'ASC';

[$page, $perPage, $offset] = pagination_params((int)$config['pagination']['per_page']);

$sortMap = [
    'username' => 'u.username',
    'full_name' => 'u.full_name',
    'status' => 'u.status',
    'branch_name' => 'br.name'
];
$orderBy = $sortMap[$sort] ?? 'u.full_name';

$joinSearch = '';
$params = [$roleId, $status, $branchId, $showArchived];
if ($search !== '') {
    $joinSearch = 'JOIN (SELECT ? AS q) fq ON (MATCH(u.username, u.full_name) AGAINST (fq.q IN BOOLEAN MODE)) ';
    $params[] = $search . '*';
}

$base = 'FROM users u '
    . 'LEFT JOIN branches br ON br.id = u.branch_id '
    . 'LEFT JOIN user_roles ur ON ur.user_id = u.id '
    . 'LEFT JOIN roles r ON r.id = ur.role_id '
    . 'JOIN (SELECT ? AS role_id) fr ON (fr.role_id = 0 OR r.id = fr.role_id) '
    . 'JOIN (SELECT ? AS status) fs ON (fs.status = "all" OR u.status = fs.status) '
    . 'JOIN (SELECT ? AS branch_id) fb ON (fb.branch_id = 0 OR u.branch_id = fb.branch_id) '
    . 'JOIN (SELECT ? AS show_archived) fa ON (fa.show_archived = 1 OR u.archived_at IS NULL) '
    . $joinSearch;

$countStmt = $db->prepare('SELECT COUNT(DISTINCT u.id) AS total ' . $base);
$countStmt->execute($params);
$totalRow = $countStmt->fetch();

$listSql = 'SELECT u.id AS user_id, u.username, u.full_name, u.status, u.branch_id, br.name AS branch_name, '
    . 'GROUP_CONCAT(r.role_key ORDER BY r.role_key SEPARATOR ",") AS role_keys, '
    . 'GROUP_CONCAT(r.id ORDER BY r.id SEPARATOR ",") AS role_ids '
    . $base
    . 'GROUP BY u.id, u.username, u.full_name, u.status, u.branch_id, br.name '
    . 'ORDER BY ' . $orderBy . ' ' . $dir . ' '
    . 'LIMIT ' . (int)$perPage . ' OFFSET ' . (int)$offset;

$listStmt = $db->prepare($listSql);
$listStmt->execute($params);

json_response([
    'rows' => $listStmt->fetchAll(),
    'page' => $page,
    'total' => (int)($totalRow['total'] ?? 0)
]);
