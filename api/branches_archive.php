<?php
require_once __DIR__ . '/api_bootstrap.php';
require_login();
require_permission('branches:manage');

$input = read_json_body();
if (!csrf_verify($input['csrf_token'] ?? '')) {
    json_response(['ok' => false, 'message' => 'Invalid token.'], 400);
}

$branchId = (int)($input['branch_id'] ?? 0);
if ($branchId <= 0) {
    json_response(['ok' => false, 'message' => 'Invalid branch.'], 422);
}

$db = db();
$stmt = $db->prepare(
    'UPDATE branches b '
    . 'JOIN (SELECT ? AS id) x ON b.id = x.id '
    . 'SET b.archived_at = NOW(), b.status = "archived"'
);
$stmt->execute([$branchId]);

$user = current_user();
if ($user) {
    log_audit($db, (int)$user['id'], 'archive', 'branch', $branchId, []);
}

json_response(['ok' => true]);
