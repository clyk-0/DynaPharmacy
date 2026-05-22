<?php
require_once __DIR__ . '/../bootstrap.php';

if (php_sapi_name() !== 'cli') {
    echo "Run this script from the command line." . PHP_EOL;
    exit(1);
}

$username = $argv[1] ?? 'admin';
$password = $argv[2] ?? 'Admin123';
$fullName = $argv[3] ?? 'System Admin';

try {
    $db = db();

    $check = $db->prepare(
        'SELECT u.id FROM users u JOIN (SELECT ? AS username) x ON u.username = x.username'
    );
    $check->execute([$username]);
    $existing = $check->fetch();
    if ($existing) {
        echo "User already exists." . PHP_EOL;
        exit(0);
    }

    $roleCheck = $db->prepare(
        'SELECT r.id FROM roles r JOIN (SELECT ? AS role_key) x ON r.role_key = x.role_key'
    );
    $roleCheck->execute(['admin']);
    $roleRow = $roleCheck->fetch();
    if (!$roleRow) {
        echo "Role 'admin' not found. Import database/seed.sql first." . PHP_EOL;
        exit(1);
    }

    $hash = password_hash($password, PASSWORD_DEFAULT);

    $branchStmt = $db->query('SELECT b.id FROM branches b ORDER BY b.id ASC LIMIT 1');
    $branchRow = $branchStmt->fetch();
    $branchId = $branchRow ? (int)$branchRow['id'] : null;

    $userStmt = $db->prepare(
        'INSERT INTO users (username, password_hash, full_name, status, branch_id, created_at) '
        . 'VALUES (?, ?, ?, ?, ?, NOW())'
    );
    $userStmt->execute([$username, $hash, $fullName, 'active', $branchId]);
    $userId = (int)$db->lastInsertId();

    $roleStmt = $db->prepare(
        'INSERT INTO user_roles (user_id, role_id) '
        . 'SELECT ?, r.id FROM roles r JOIN (SELECT ? AS role_key) x ON r.role_key = x.role_key'
    );
    $roleStmt->execute([$userId, 'admin']);

    log_security($db, $userId, 'admin_created', '127.0.0.1', ['username' => $username]);

    echo "Admin created: " . $username . PHP_EOL;
} catch (Throwable $ex) {
    echo "Error: " . $ex->getMessage() . PHP_EOL;
    echo "Check DB connection and import database/schema.sql and database/seed.sql." . PHP_EOL;
    exit(1);
}
