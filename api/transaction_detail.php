<?php
require_once __DIR__ . '/api_bootstrap.php';
require_login();
require_permission('transactions:view');

$input = read_json_body();
if (!csrf_verify($input['csrf_token'] ?? '')) {
    json_response(['ok' => false, 'message' => 'Invalid token.'], 400);
}

$receiptCode = trim((string)($input['receipt_code'] ?? ''));
if ($receiptCode === '') {
    json_response(['ok' => false, 'message' => 'Missing receipt number.'], 422);
}

$db = db();
$user = current_user();
$userId = (int)($user['id'] ?? 0);

$saleStmt = $db->prepare(
    'SELECT s.id, s.receipt_code, DATE_FORMAT(s.sold_at, "%Y-%m-%d %H:%i") AS sold_at, '
    . 's.customer_name, s.discount_type, s.discount_amount, s.amount_paid, s.change_due, s.total_amount, '
    . 'u.full_name AS cashier_name '
    . 'FROM sales s '
    . 'JOIN users u ON u.id = s.user_id '
    . 'JOIN (SELECT ? AS receipt_code, ? AS user_id) f '
    . 'ON s.receipt_code = f.receipt_code AND (f.user_id = 0 OR s.user_id = f.user_id) '
    . 'LIMIT 1'
);
$saleStmt->execute([$receiptCode, $userId]);
$sale = $saleStmt->fetch();
if (!$sale) {
    json_response(['ok' => false, 'message' => 'Receipt not found.'], 404);
}

$linesStmt = $db->prepare(
    'SELECT p.name, si.quantity, si.unit_price, si.line_total '
    . 'FROM sales_items si '
    . 'JOIN products p ON p.id = si.product_id '
    . 'JOIN (SELECT ? AS sale_id) s ON si.sale_id = s.sale_id '
    . 'ORDER BY si.id ASC'
);
$linesStmt->execute([(int)$sale['id']]);
$lines = [];
$subtotal = 0.0;
foreach ($linesStmt->fetchAll() as $line) {
    $subtotal += (float)$line['line_total'];
    $lines[] = [
        'name' => $line['name'],
        'qty' => (int)$line['quantity'],
        'unit_price' => number_format((float)$line['unit_price'], 2),
        'total' => number_format((float)$line['line_total'], 2)
    ];
}

$discountLabels = [
    'none' => 'None',
    'pwd' => 'PWD 20%',
    'senior' => 'Senior Citizen 20%'
];

json_response([
    'ok' => true,
    'receipt' => [
        'code' => $sale['receipt_code'],
        'date' => $sale['sold_at'],
        'cashier_name' => $sale['cashier_name'],
        'customer_name' => $sale['customer_name'] ?: 'Walk-in',
        'discount_label' => $discountLabels[$sale['discount_type']] ?? ucfirst((string)$sale['discount_type']),
        'discount_amount' => number_format((float)$sale['discount_amount'], 2),
        'subtotal' => number_format($subtotal, 2),
        'amount_paid' => number_format((float)$sale['amount_paid'], 2),
        'change_due' => number_format((float)$sale['change_due'], 2),
        'total' => number_format((float)$sale['total_amount'], 2),
        'lines' => $lines
    ]
]);
