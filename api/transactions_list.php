<?php
require_once __DIR__ . '/api_bootstrap.php';
require_login();
require_permission('transactions:view');

$input = read_json_body();
if (!csrf_verify($input['csrf_token'] ?? '')) {
    json_response(['ok' => false, 'message' => 'Invalid token.'], 400);
}

$from = $input['from_date'] ?? '';
$to = $input['to_date'] ?? '';
$receiptQuery = trim((string)($input['receipt_query'] ?? ''));
if ($receiptQuery === '' && ($from === '' || $to === '')) {
    $to = date('Y-m-d');
    $from = (new DateTimeImmutable())->modify('-30 days')->format('Y-m-d');
}
$fromDate = $from !== '' ? $from . ' 00:00:00' : '1000-01-01 00:00:00';
$toDate = $to !== '' ? $to . ' 23:59:59' : '9999-12-31 23:59:59';
$receiptLike = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $receiptQuery) . '%';

$db = db();
$user = current_user();
$userId = (int)($user['id'] ?? 0);

$stmt = $db->prepare(
    'SELECT s.receipt_code, DATE_FORMAT(s.sold_at, "%Y-%m-%d %H:%i") AS sold_at, '
    . 'COUNT(si.id) AS item_count, s.total_amount '
    . 'FROM sales s '
    . 'JOIN sales_items si ON si.sale_id = s.id '
    . 'JOIN (SELECT ? AS from_date, ? AS to_date, ? AS receipt_query, ? AS receipt_like) d '
    . 'ON s.sold_at >= d.from_date AND s.sold_at <= d.to_date '
    . 'AND (d.receipt_query = "" OR s.receipt_code LIKE d.receipt_like) '
    . 'JOIN (SELECT ? AS user_id) u ON (u.user_id = 0 OR s.user_id = u.user_id) '
    . 'GROUP BY s.id, s.receipt_code, s.sold_at, s.total_amount '
    . 'ORDER BY s.sold_at DESC '
    . 'LIMIT 100'
);
$stmt->execute([$fromDate, $toDate, $receiptQuery, $receiptLike, $userId]);

json_response(['rows' => $stmt->fetchAll()]);
