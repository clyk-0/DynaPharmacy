<?php
require_once __DIR__ . '/api_bootstrap.php';
require_login();
require_permission('inventory:write');

$input = read_json_body();
if (!csrf_verify($input['csrf_token'] ?? '')) {
    json_response(['ok' => false, 'message' => 'Invalid token.'], 400);
}

$batchId = (int)($input['batch_id'] ?? 0);
if ($batchId <= 0) {
    json_response(['ok' => false, 'message' => 'Invalid batch.'], 422);
}

$db = db();
$stmt = $db->prepare(
    'UPDATE inventory_batches b '
    . 'JOIN (SELECT ? AS id) x ON b.id = x.id '
    . 'JOIN products p ON p.id = b.product_id '
    . 'SET b.archived_at = NULL, b.updated_at = NOW(), p.archived_at = NULL, p.status = "active", p.updated_at = NOW()'
);
$stmt->execute([$batchId]);

$user = current_user();
if ($user) {
    log_audit($db, (int)$user['id'], 'restore', 'inventory_batch', $batchId, []);
}

json_response(['ok' => true]);
