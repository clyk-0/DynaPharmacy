<?php
require_once __DIR__ . '/api_bootstrap.php';
$db = db();
$branchId = (int)($_GET['branch_id'] ?? 0);
$branchGroup = $branchId > 0 ? 'landing_branch_' . $branchId : '';

$stmt = $db->query(
    'SELECT s.setting_group, s.setting_key, s.setting_value '
    . 'FROM site_settings s '
    . 'ORDER BY s.setting_group, s.setting_key'
);
$rows = $stmt->fetchAll();
$result = ['landing' => [], 'theme' => []];
$branchLanding = [];
foreach ($rows as $row) {
    if ($row['setting_group'] === 'landing' || $row['setting_group'] === 'theme') {
        $result[$row['setting_group']][$row['setting_key']] = $row['setting_value'];
    }
    if ($branchGroup !== '' && $row['setting_group'] === $branchGroup) {
        $branchLanding[$row['setting_key']] = $row['setting_value'];
    }
}
if ($branchGroup !== '') {
    $result['landing'] = array_merge($result['landing'], $branchLanding);
    $result['landing_scope'] = [
        'branch_id' => $branchId,
        'setting_group' => $branchGroup,
        'has_overrides' => !empty($branchLanding)
    ];
}

json_response($result);
