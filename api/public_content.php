<?php
require_once __DIR__ . '/api_bootstrap.php';
$db = db();
$today = date('Y-m-d');

$stmt = $db->prepare(
    'SELECT c.id, c.type, c.title, c.body, DATE_FORMAT(c.publish_date, "%Y-%m-%d") AS published_at '
    . 'FROM content c '
    . 'JOIN (SELECT ? AS status, ? AS now_date, ? AS type1, ? AS type2, ? AS type3) p '
    . 'ON c.status = p.status AND c.publish_date <= p.now_date '
    . 'AND (c.type = p.type1 OR c.type = p.type2 OR c.type = p.type3) '
    . 'JOIN (SELECT 0 AS archived) a ON (a.archived = 0 AND c.archived_at IS NULL) '
    . 'ORDER BY c.publish_date DESC '
    . 'LIMIT 6'
);
$stmt->execute(['published', $today, 'announcement', 'promo', 'faq']);

json_response(['items' => $stmt->fetchAll()]);
