<?php
require_once __DIR__ . '/api_bootstrap.php';
require_login();

$db = db();
$stmt = $db->query(
    'SELECT b.id, b.name '
    . 'FROM branches b '
    . 'JOIN (SELECT 0 AS archived) a ON (a.archived = 0 AND b.archived_at IS NULL) '
    . 'ORDER BY b.name ASC'
);

json_response(['branches' => $stmt->fetchAll()]);
