<?php
require_once __DIR__ . '/api_bootstrap.php';
require_login();
require_permission('content:manage');

$input = read_json_body();
if (!csrf_verify($input['csrf_token'] ?? '')) {
    json_response(['ok' => false, 'message' => 'Invalid token.'], 400);
}

$errors = validate_required($input, ['type', 'title', 'body', 'publish_date', 'status']);
if ($errors) {
    json_response(['ok' => false, 'message' => 'Missing required fields.'], 422);
}

$db = db();
$contentId = (int)($input['content_id'] ?? 0);

if ($contentId > 0) {
    $stmt = $db->prepare(
        'UPDATE content c '
        . 'JOIN (SELECT ? AS id) x ON c.id = x.id '
        . 'SET c.type = ?, c.title = ?, c.body = ?, c.publish_date = ?, c.status = ?, c.updated_at = NOW()'
    );
    $stmt->execute([
        $contentId,
        $input['type'],
        $input['title'],
        $input['body'],
        $input['publish_date'],
        $input['status']
    ]);
    $entityId = $contentId;
    $action = 'update';
} else {
    $stmt = $db->prepare(
        'INSERT INTO content (type, title, body, publish_date, status, created_at) '
        . 'VALUES (?, ?, ?, ?, ?, NOW())'
    );
    $stmt->execute([
        $input['type'],
        $input['title'],
        $input['body'],
        $input['publish_date'],
        $input['status']
    ]);
    $entityId = (int)$db->lastInsertId();
    $action = 'create';
}

$user = current_user();
if ($user) {
    log_audit($db, (int)$user['id'], $action, 'content', $entityId, []);
}

json_response(['ok' => true]);
