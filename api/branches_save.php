<?php
require_once __DIR__ . '/api_bootstrap.php';
require_login();
require_permission('branches:manage');

$input = read_json_body();
if (!csrf_verify($input['csrf_token'] ?? '')) {
    json_response(['ok' => false, 'message' => 'Invalid token.'], 400);
}

$errors = validate_required($input, ['name', 'location', 'contact', 'status']);
if ($errors) {
    json_response(['ok' => false, 'message' => 'Missing required fields.'], 422);
}

$db = db();
$user = current_user();
$branchId = (int)($input['branch_id'] ?? 0);

if ($branchId > 0) {
    $stmt = $db->prepare(
        'UPDATE branches b '
        . 'JOIN (SELECT ? AS id) x ON b.id = x.id '
        . 'SET b.name = ?, b.location = ?, b.contact = ?, b.status = ?, b.updated_at = NOW()'
    );
    $stmt->execute([
        $branchId,
        $input['name'],
        $input['location'],
        $input['contact'],
        $input['status']
    ]);
    $action = 'update';
    $entityId = $branchId;
} else {
    $stmt = $db->prepare(
        'INSERT INTO branches (name, location, contact, status, created_at) '
        . 'VALUES (?, ?, ?, ?, NOW())'
    );
    $stmt->execute([
        $input['name'],
        $input['location'],
        $input['contact'],
        $input['status']
    ]);
    $entityId = (int)$db->lastInsertId();
    $action = 'create';
}

if ($user) {
    log_audit($db, (int)$user['id'], $action, 'branch', $entityId, []);
}

json_response(['ok' => true]);
