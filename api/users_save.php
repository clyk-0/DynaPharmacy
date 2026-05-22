<?php
require_once __DIR__ . '/api_bootstrap.php';
require_login();
require_permission('users:manage');

$input = read_json_body();
if (!csrf_verify($input['csrf_token'] ?? '')) {
    json_response(['ok' => false, 'message' => 'Invalid token.'], 400);
}

$errors = validate_required($input, ['username', 'full_name', 'status']);
if ($errors) {
    json_response(['ok' => false, 'message' => 'Missing required fields.'], 422);
}

$roles = $input['roles'] ?? [];
if (!is_array($roles) || count($roles) === 0) {
    json_response(['ok' => false, 'message' => 'Select at least one role.'], 422);
}

$userId = (int)($input['user_id'] ?? 0);
$password = (string)($input['password'] ?? '');
if ($userId === 0 && $password === '') {
    json_response(['ok' => false, 'message' => 'Password is required for new users.'], 422);
}

$db = db();
$user = current_user();
$branchId = (int)($input['branch_id'] ?? 0);
$branchValue = $branchId > 0 ? $branchId : null;

try {
    $db->beginTransaction();

    if ($userId > 0) {
        $stmt = $db->prepare(
            'UPDATE users u '
            . 'JOIN (SELECT ? AS id) x ON u.id = x.id '
            . 'SET u.username = ?, u.full_name = ?, u.status = ?, u.branch_id = ?, u.updated_at = NOW()'
        );
        $stmt->execute([
            $userId,
            $input['username'],
            $input['full_name'],
            $input['status'],
            $branchValue
        ]);

        if ($password !== '') {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $pwdStmt = $db->prepare(
                'UPDATE users u '
                . 'JOIN (SELECT ? AS id) x ON u.id = x.id '
                . 'SET u.password_hash = ?, u.updated_at = NOW()'
            );
            $pwdStmt->execute([$userId, $hash]);
        }

        $deleteStmt = $db->prepare(
            'DELETE ur FROM user_roles ur '
            . 'JOIN (SELECT ? AS user_id) x ON ur.user_id = x.user_id'
        );
        $deleteStmt->execute([$userId]);

        $action = 'update';
        $entityId = $userId;
    } else {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $db->prepare(
            'INSERT INTO users (username, password_hash, full_name, status, branch_id, created_at) '
            . 'VALUES (?, ?, ?, ?, ?, NOW())'
        );
        $stmt->execute([
            $input['username'],
            $hash,
            $input['full_name'],
            $input['status'],
            $branchValue
        ]);
        $entityId = (int)$db->lastInsertId();
        $action = 'create';
    }

    $roleStmt = $db->prepare(
        'INSERT INTO user_roles (user_id, role_id) '
        . 'VALUES (?, ?)'
    );
    $targetId = $entityId ?? $userId;
    foreach ($roles as $roleId) {
        $roleStmt->execute([$targetId, (int)$roleId]);
    }

    if ($user) {
        log_audit($db, (int)$user['id'], $action, 'user', $targetId, []);
    }

    $db->commit();
    json_response(['ok' => true]);
} catch (Throwable $ex) {
    $db->rollBack();
    log_error('users_save_failed', ['message' => $ex->getMessage()]);
    json_response(['ok' => false, 'message' => 'Save failed.'], 500);
}
