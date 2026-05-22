<?php
function log_error(string $message, array $context = []): void
{
    $path = __DIR__ . '/../storage/logs/app.log';
    $entry = [
        'time' => date('c'),
        'message' => $message,
        'context' => $context
    ];
    @file_put_contents($path, json_encode($entry) . PHP_EOL, FILE_APPEND | LOCK_EX);
}

function log_audit(PDO $db, int $userId, string $action, string $entity, int $entityId, array $meta = []): void
{
    $stmt = $db->prepare(
        'INSERT INTO audit_logs (user_id, action, entity, entity_id, meta_json, created_at) '
        . 'VALUES (?, ?, ?, ?, ?, NOW())'
    );
    $stmt->execute([
        $userId,
        $action,
        $entity,
        $entityId,
        json_encode($meta)
    ]);
}

function log_security(PDO $db, ?int $userId, string $event, string $ip, array $meta = []): void
{
    $stmt = $db->prepare(
        'INSERT INTO security_logs (user_id, event, ip_address, meta_json, created_at) '
        . 'VALUES (?, ?, ?, ?, NOW())'
    );
    $stmt->execute([
        $userId,
        $event,
        $ip,
        json_encode($meta)
    ]);
}
