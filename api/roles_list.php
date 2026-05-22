<?php
require_once __DIR__ . '/api_bootstrap.php';
require_login();
require_permission('users:manage');
$db = db();

$stmt = $db->query(
    'SELECT r.id, r.role_key, r.label '
    . 'FROM roles r '
    . 'ORDER BY r.label ASC'
);

json_response(['roles' => $stmt->fetchAll()]);
