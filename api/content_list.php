<?php
require_once __DIR__ . '/api_bootstrap.php';
require_login();
require_permission('content:manage');
$db = db();

$type = (string)($_GET['type'] ?? 'announcement');
$stmt = $db->prepare(
    'SELECT c.id, c.type, c.title, c.body, c.status, '
    . 'DATE_FORMAT(c.publish_date, "%Y-%m-%d") AS publish_date, '
    . 'DATE_FORMAT(c.publish_date, "%Y-%m-%d") AS publish_date_raw '
    . 'FROM content c '
    . 'JOIN (SELECT ? AS type) t ON c.type = t.type '
    . 'JOIN (SELECT 0 AS archived) a ON (a.archived = 0 AND c.archived_at IS NULL) '
    . 'ORDER BY c.publish_date DESC'
);
$stmt->execute([$type]);

json_response(['rows' => $stmt->fetchAll()]);
