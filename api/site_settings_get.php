<?php
require_once __DIR__ . '/api_bootstrap.php';
require_login();
require_permission('content:manage');
$db = db();
$branchId = (int)($_GET['branch_id'] ?? 0);
$branchGroup = $branchId > 0 ? 'landing_branch_' . $branchId : '';

$stmt = $db->query(
    'SELECT s.setting_group, s.setting_key, s.setting_value '
    . 'FROM site_settings s '
    . 'ORDER BY s.setting_group, s.setting_key'
);
$rows = $stmt->fetchAll();
$result = [];
foreach ($rows as $row) {
    $group = $row['setting_group'];
    if (!isset($result[$group])) {
        $result[$group] = [];
    }
    $result[$group][$row['setting_key']] = $row['setting_value'];
}

if ($branchGroup !== '') {
    $globalLanding = $result['landing'] ?? [];
    $branchLanding = $result[$branchGroup] ?? [];
    $result['landing'] = array_merge($globalLanding, $branchLanding);
    $result['landing_scope'] = [
        'branch_id' => $branchId,
        'setting_group' => $branchGroup,
        'has_overrides' => !empty($branchLanding)
    ];
}

json_response($result);
