<?php
require_once __DIR__ . '/util.php';
require_once __DIR__ . '/../config/permissions.php';

function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function is_logged_in(): bool
{
    return !empty($_SESSION['user']);
}

function has_permission(string $permission): bool
{
    $user = current_user();
    if (!$user) {
        return false;
    }
    $roles = $user['roles'] ?? [];
    $map = require __DIR__ . '/../config/permissions.php';
    foreach ($roles as $role) {
        $perms = $map[$role] ?? [];
        if (in_array($permission, $perms, true)) {
            return true;
        }
    }
    return false;
}

function require_login(): void
{
    if (!is_logged_in()) {
        header('Location: ' . url_for('/auth/login.php'));
        exit;
    }
}

function require_permission(string $permission): void
{
    if (!has_permission($permission)) {
        http_response_code(403);
        echo 'Access denied.';
        exit;
    }
}

function record_login_attempt(PDO $db, string $username, bool $success, string $ip): void
{
    $stmt = $db->prepare(
        'INSERT INTO login_attempts (username, success, ip_address, created_at) '
        . 'VALUES (?, ?, ?, NOW())'
    );
    $stmt->execute([$username, $success ? 1 : 0, $ip]);
}

function login_limit_exceeded(PDO $db, string $username, int $windowMinutes, int $maxAttempts): bool
{
    $windowStart = (new DateTimeImmutable())->modify('-' . $windowMinutes . ' minutes')->format('Y-m-d H:i:s');
    $stmt = $db->prepare(
        'SELECT COUNT(la.id) AS attempts '
        . 'FROM login_attempts la '
        . 'JOIN (SELECT ? AS username, ? AS window_start) p '
        . 'ON la.username = p.username AND la.created_at >= p.window_start AND la.success = 0'
    );
    $stmt->execute([$username, $windowStart]);
    $row = $stmt->fetch();
    $attempts = $row ? (int)$row['attempts'] : 0;
    return $attempts >= $maxAttempts;
}

function authenticate(PDO $db, string $username, string $password): ?array
{
    $stmt = $db->prepare(
        'SELECT u.id, u.username, u.password_hash, u.full_name, u.status, u.branch_id, r.role_key '
        . 'FROM users u '
        . 'JOIN user_roles ur ON ur.user_id = u.id '
        . 'JOIN roles r ON r.id = ur.role_id '
        . 'JOIN (SELECT ? AS username) q ON u.username = q.username '
        . 'JOIN (SELECT 0 AS archived) a ON (a.archived = 0 AND u.archived_at IS NULL)'
    );
    $stmt->execute([$username]);
    $rows = $stmt->fetchAll();
    if (!$rows) {
        return null;
    }

    $first = $rows[0];
    if ($first['status'] !== 'active') {
        return null;
    }
    if (!password_verify($password, $first['password_hash'])) {
        return null;
    }

    $roles = [];
    foreach ($rows as $row) {
        $roles[] = $row['role_key'];
    }

    return [
        'id' => (int)$first['id'],
        'username' => $first['username'],
        'full_name' => $first['full_name'],
        'branch_id' => (int)($first['branch_id'] ?? 0),
        'roles' => $roles
    ];
}

function login_user(array $user): void
{
    session_regenerate_id(true);
    $_SESSION['user'] = $user;
}

function logout_user(): void
{
    $_SESSION = [];
    if (session_id() !== '') {
        session_destroy();
    }
}
