<?php
require_once __DIR__ . '/api_bootstrap.php';
require_login();
require_permission('dashboard:view');
$db = db();

$stmt = $db->query(
    'SELECT p.id AS product_id, p.name AS product_name, p.category, b.batch_number, b.qty_on_hand, br.name AS branch_name '
    . 'FROM inventory_batches b '
    . 'JOIN products p ON p.id = b.product_id '
    . 'JOIN branches br ON br.id = p.branch_id '
    . 'JOIN (SELECT 1 AS low) f ON b.qty_on_hand <= p.reorder_level '
    . 'JOIN (SELECT 0 AS archived) a ON (a.archived = 0 AND p.archived_at IS NULL AND b.archived_at IS NULL) '
    . 'ORDER BY b.qty_on_hand ASC '
    . 'LIMIT 10'
);

json_response(['rows' => $stmt->fetchAll()]);
