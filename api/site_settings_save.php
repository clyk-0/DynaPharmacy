<?php
require_once __DIR__ . '/api_bootstrap.php';
require_login();
require_permission('content:manage');

$input = read_json_body();
if (!csrf_verify($input['csrf_token'] ?? '')) {
    json_response(['ok' => false, 'message' => 'Invalid token.'], 400);
}

$group = (string)($input['setting_group'] ?? '');
$settings = $input['settings'] ?? [];
$branchId = (int)($input['branch_id'] ?? 0);
if ($group === '' || !is_array($settings)) {
    json_response(['ok' => false, 'message' => 'Invalid settings payload.'], 422);
}
if ($group === 'landing' && $branchId > 0) {
    $group = 'landing_branch_' . $branchId;
}

$db = db();
$user = current_user();

$stmt = $db->prepare(
    'INSERT INTO site_settings (setting_group, setting_key, setting_value, updated_at) '
    . 'VALUES (?, ?, ?, NOW()) '
    . 'ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), updated_at = NOW()'
);

foreach ($settings as $key => $value) {
    $stmt->execute([$group, (string)$key, (string)$value]);
}

if ($user) {
    log_audit($db, (int)$user['id'], 'update', 'site_settings', 0, ['group' => $group]);
}

json_response(['ok' => true]);
