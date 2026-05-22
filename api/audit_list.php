<?php
require_once __DIR__ . '/api_bootstrap.php';
require_login();
require_permission('users:manage');
$db = db();
$config = require __DIR__ . '/../config/config.php';

$search = trim((string)($_GET['search'] ?? ''));
$action = (string)($_GET['action'] ?? 'all');

[$page, $perPage, $offset] = pagination_params((int)$config['pagination']['per_page']);

$params = [$action];
$joinSearch = '';
if ($search !== '') {
    $joinSearch = 'JOIN (SELECT ? AS q) fq ON (MATCH(u.username, u.full_name) AGAINST (fq.q IN BOOLEAN MODE) '
        . 'OR MATCH(a.entity) AGAINST (fq.q IN BOOLEAN MODE) '
        . 'OR MATCH(a.action) AGAINST (fq.q IN BOOLEAN MODE)) ';
    $params[] = $search . '*';
}

$base = 'FROM audit_logs a '
    . 'LEFT JOIN users u ON u.id = a.user_id '
    . 'JOIN (SELECT ? AS action) fa ON (fa.action = "all" OR a.action = fa.action) '
    . $joinSearch;

$countStmt = $db->prepare('SELECT COUNT(a.id) AS total ' . $base);
$countStmt->execute($params);
$totalRow = $countStmt->fetch();

$listSql = 'SELECT DATE_FORMAT(a.created_at, "%Y-%m-%d %H:%i") AS created_at, '
    . 'a.action, a.entity, a.entity_id, u.full_name AS user_name, '
    . 'JSON_UNQUOTE(JSON_EXTRACT(a.meta_json, "$")) AS details '
    . $base
    . 'ORDER BY a.created_at DESC '
    . 'LIMIT ' . (int)$perPage . ' OFFSET ' . (int)$offset;

$listStmt = $db->prepare($listSql);
$listStmt->execute($params);

json_response([
    'rows' => $listStmt->fetchAll(),
    'page' => $page,
    'total' => (int)($totalRow['total'] ?? 0)
]);
