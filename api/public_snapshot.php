<?php
require_once __DIR__ . '/api_bootstrap.php';
$db = db();

$branches = $db->query(
    'SELECT COUNT(b.id) AS total '
    . 'FROM branches b '
    . 'JOIN (SELECT 0 AS archived) a ON (a.archived = 0 AND b.archived_at IS NULL)'
)->fetch();

$products = $db->query(
    'SELECT COUNT(p.id) AS total '
    . 'FROM products p '
    . 'JOIN (SELECT 0 AS archived) a ON (a.archived = 0 AND p.archived_at IS NULL)'
)->fetch();

$lowStockStmt = $db->query(
    'SELECT COUNT(b.id) AS total '
    . 'FROM inventory_batches b '
    . 'JOIN products p ON p.id = b.product_id '
    . 'JOIN (SELECT 1 AS low) f ON b.qty_on_hand <= p.reorder_level '
    . 'JOIN (SELECT 0 AS archived) a ON (a.archived = 0 AND p.archived_at IS NULL AND b.archived_at IS NULL)'
);
$lowStock = $lowStockStmt->fetch();

json_response([
    'branches' => (int)($branches['total'] ?? 0),
    'products' => (int)($products['total'] ?? 0),
    'low_stock' => (int)($lowStock['total'] ?? 0)
]);
