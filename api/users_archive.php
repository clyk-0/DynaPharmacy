<?php
require_once __DIR__ . '/api_bootstrap.php';
require_login();
require_permission('users:manage');

$input = read_json_body();
if (!csrf_verify($input['csrf_token'] ?? '')) {
    json_response(['ok' => false, 'message' => 'Invalid token.'], 400);
}

$userId = (int)($input['user_id'] ?? 0);
if ($userId <= 0) {
    json_response(['ok' => false, 'message' => 'Invalid user.'], 422);
}

$db = db();
$stmt = $db->prepare(
    'UPDATE users u '
    . 'JOIN (SELECT ? AS id) x ON u.id = x.id '
    . 'SET u.archived_at = NOW(), u.status = "archived"'
);
$stmt->execute([$userId]);

$user = current_user();
if ($user) {
    log_audit($db, (int)$user['id'], 'archive', 'user', $userId, []);
}

json_response(['ok' => true]);
