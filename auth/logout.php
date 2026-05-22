<?php
require_once __DIR__ . '/../bootstrap.php';

$db = db();
$user = current_user();
if ($user) {
    log_security($db, $user['id'], 'logout', get_client_ip(), []);
}
logout_user();
header('Location: ' . url_for('/auth/login.php'));
exit;
