<?php
require_once __DIR__ . '/api_bootstrap.php';
require_login();
require_permission('content:manage');

if (!csrf_verify($_POST['csrf_token'] ?? '')) {
    json_response(['ok' => false, 'message' => 'Invalid token.'], 400);
}

if (empty($_FILES['logo']) || $_FILES['logo']['error'] !== UPLOAD_ERR_OK) {
    json_response(['ok' => false, 'message' => 'Upload failed.'], 400);
}

$allowed = ['image/png', 'image/jpeg', 'image/webp', 'image/gif'];
$tmp = $_FILES['logo']['tmp_name'];
$mime = mime_content_type($tmp);
if (!in_array($mime, $allowed, true)) {
    json_response(['ok' => false, 'message' => 'Unsupported file type.'], 422);
}

$ext = pathinfo($_FILES['logo']['name'], PATHINFO_EXTENSION);
$ext = $ext ? strtolower($ext) : 'png';
$filename = 'logo_' . date('YmdHis') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
$targetDir = __DIR__ . '/../storage/uploads';
$target = $targetDir . '/' . $filename;

if (!move_uploaded_file($tmp, $target)) {
    json_response(['ok' => false, 'message' => 'Unable to save file.'], 500);
}

$url = url_for('/storage/uploads/' . $filename);
json_response(['ok' => true, 'url' => $url]);
