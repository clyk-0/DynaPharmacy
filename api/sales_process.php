<?php
require_once __DIR__ . '/api_bootstrap.php';
require_login();
require_permission('pos:use');

$input = read_json_body();
if (!csrf_verify($input['csrf_token'] ?? '')) {
    json_response(['ok' => false, 'message' => 'Invalid token.'], 400);
}

$items = $input['items'] ?? [];
if (!is_array($items) || count($items) === 0) {
    json_response(['ok' => false, 'message' => 'No items provided.'], 422);
}

$customerName = trim((string)($input['customer_name'] ?? ''));
$discountType = trim((string)($input['discount_type'] ?? 'none'));
$amountPaid = (float)($input['amount_paid'] ?? 0);
$discountRates = [
    'none' => 0.0,
    'pwd' => 0.20,
    'senior' => 0.20,
];
$discountRate = $discountRates[$discountType] ?? 0.0;
$discountLabel = [
    'pwd' => 'PWD',
    'senior' => 'Senior Citizen',
][$discountType] ?? 'None';

$db = db();
$user = current_user();
$branchId = (int)($user['branch_id'] ?? 0);
if ($branchId <= 0) {
    json_response(['ok' => false, 'message' => 'Branch not assigned for this account.'], 403);
}

try {
    $db->beginTransaction();
    $soldAt = new DateTimeImmutable('now', new DateTimeZone(date_default_timezone_get()));
    $soldAtSql = $soldAt->format('Y-m-d H:i:s');
    $receiptCode = 'R' . $soldAt->format('YmdHis') . rand(100, 999);

    $saleStmt = $db->prepare(
        'INSERT INTO sales (receipt_code, user_id, branch_id, customer_name, discount_type, discount_amount, total_amount, sold_at) '
        . 'VALUES (?, ?, ?, ?, ?, 0, 0, ?)'
    );
    $saleStmt->execute([$receiptCode, (int)$user['id'], $branchId, $customerName, $discountType, $soldAtSql]);
    $saleId = (int)$db->lastInsertId();

    $receiptLines = [];
    $subtotalAmount = 0.0;

    foreach ($items as $item) {
        $productId = (int)($item['product_id'] ?? 0);
        $qtyNeeded = (int)($item['qty'] ?? 0);
        if ($productId <= 0 || $qtyNeeded <= 0) {
            continue;
        }

        $productStmt = $db->prepare(
            'SELECT p.id, p.name, p.unit_price '
            . 'FROM products p '
            . 'JOIN (SELECT ? AS id, ? AS branch_id) x ON p.id = x.id AND p.branch_id = x.branch_id '
            . 'JOIN (SELECT 0 AS archived) a ON (a.archived = 0 AND p.archived_at IS NULL)'
        );
        $productStmt->execute([$productId, $branchId]);
        $product = $productStmt->fetch();
        if (!$product) {
            throw new RuntimeException('Product not found for this branch.');
        }

        $batchStmt = $db->prepare(
            'SELECT b.id, b.qty_on_hand '
            . 'FROM inventory_batches b '
            . 'JOIN (SELECT ? AS product_id) p ON b.product_id = p.product_id '
            . 'JOIN (SELECT 0 AS archived) a ON (a.archived = 0 AND b.archived_at IS NULL) '
            . 'JOIN (SELECT 1 AS positive) q ON b.qty_on_hand > 0 '
            . 'ORDER BY b.received_at ASC, b.expiry_date ASC'
        );
        $batchStmt->execute([$productId]);
        $batches = $batchStmt->fetchAll();

        foreach ($batches as $batch) {
            if ($qtyNeeded <= 0) {
                break;
            }
            $available = (int)$batch['qty_on_hand'];
            if ($available <= 0) {
                continue;
            }
            $take = $available >= $qtyNeeded ? $qtyNeeded : $available;

            $updateStmt = $db->prepare(
                'UPDATE inventory_batches b '
                . 'JOIN (SELECT ? AS id) x ON b.id = x.id '
                . 'SET b.qty_on_hand = b.qty_on_hand - ?, b.updated_at = NOW()'
            );
            $updateStmt->execute([(int)$batch['id'], $take]);

            $lineTotal = $take * (float)$product['unit_price'];
            $itemStmt = $db->prepare(
                'INSERT INTO sales_items (sale_id, product_id, batch_id, quantity, unit_price, line_total) '
                . 'VALUES (?, ?, ?, ?, ?, ?)'
            );
            $itemStmt->execute([
                $saleId,
                $productId,
                (int)$batch['id'],
                $take,
                (float)$product['unit_price'],
                $lineTotal
            ]);

            $qtyNeeded -= $take;
            $subtotalAmount += $lineTotal;
        }

        if ($qtyNeeded > 0) {
            throw new RuntimeException('Insufficient stock for ' . $product['name']);
        }

        $receiptLines[] = [
            'name' => $product['name'],
            'qty' => (int)($item['qty'] ?? 0),
            'total' => number_format((float)($item['qty'] ?? 0) * (float)$product['unit_price'], 2)
        ];
    }

    $discountAmount = $subtotalAmount * $discountRate;
    $totalAmount = $subtotalAmount - $discountAmount;
    if ($amountPaid <= 0) {
        throw new RuntimeException('Enter the amount paid before processing the sale.');
    }
    if ($amountPaid < $totalAmount) {
        throw new RuntimeException('Amount paid is less than the total due.');
    }
    $changeDue = $amountPaid > $totalAmount ? $amountPaid - $totalAmount : 0.0;

    $updateSale = $db->prepare(
        'UPDATE sales s '
        . 'JOIN (SELECT ? AS id) x ON s.id = x.id '
        . 'SET s.discount_type = ?, s.discount_amount = ?, s.amount_paid = ?, s.change_due = ?, s.total_amount = ?'
    );
    $updateSale->execute([$saleId, $discountType, $discountAmount, $amountPaid, $changeDue, $totalAmount]);

    if ($user) {
        log_audit($db, (int)$user['id'], 'sale', 'sales', $saleId, ['receipt' => $receiptCode]);
    }

    $db->commit();

    json_response([
        'ok' => true,
        'receipt' => [
            'code' => $receiptCode,
            'date' => $soldAt->format('Y-m-d H:i'),
            'cashier_name' => $user['full_name'] ?? 'User',
            'customer_name' => $customerName,
            'discount_label' => $discountLabel,
            'discount_amount' => number_format($discountAmount, 2),
            'subtotal' => number_format($subtotalAmount, 2),
            'amount_paid' => number_format($amountPaid, 2),
            'change_due' => number_format($changeDue, 2),
            'total' => number_format($totalAmount, 2),
            'lines' => $receiptLines
        ]
    ]);
} catch (Throwable $ex) {
    $db->rollBack();
    log_error('sale_failed', ['message' => $ex->getMessage()]);
    json_response(['ok' => false, 'message' => $ex->getMessage()], 500);
}
