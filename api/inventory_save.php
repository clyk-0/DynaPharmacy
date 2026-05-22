<?php
require_once __DIR__ . '/api_bootstrap.php';
require_login();
require_permission('inventory:write');

$input = read_json_body();
if (!csrf_verify($input['csrf_token'] ?? '')) {
    json_response(['ok' => false, 'message' => 'Invalid token.'], 400);
}

$errors = validate_required($input, ['name', 'branch_id', 'batch_number', 'expiry_date', 'qty_on_hand', 'received_at', 'unit_price']);
if ($errors) {
    json_response(['ok' => false, 'message' => 'Missing required fields.'], 422);
}

$db = db();
$user = current_user();
$productId = (int)($input['product_id'] ?? 0);
$batchId = (int)($input['batch_id'] ?? 0);
$reorderLevel = isset($input['reorder_level']) ? (int)$input['reorder_level'] : 10;
$unitPrice = max(0, (float)($input['unit_price'] ?? 0));

try {
    $db->beginTransaction();

    if ($productId > 0) {
        $stmt = $db->prepare(
            'UPDATE products p '
            . 'JOIN (SELECT ? AS id) x ON p.id = x.id '
            . 'SET p.name = ?, p.generic_name = ?, p.sku = ?, p.category = ?, p.unit = ?, '
            . 'p.unit_price = ?, p.branch_id = ?, p.reorder_level = ?, p.updated_at = NOW()'
        );
        $stmt->execute([
            $productId,
            $input['name'],
            $input['generic_name'] ?? '',
            $input['sku'] ?? '',
            $input['category'] ?? '',
            $input['unit'] ?? '',
            $unitPrice,
            (int)$input['branch_id'],
            $reorderLevel
        ]);

        if ($batchId > 0) {
            $batchStmt = $db->prepare(
                'UPDATE inventory_batches b '
                . 'JOIN (SELECT ? AS id) x ON b.id = x.id '
                . 'SET b.batch_number = ?, b.expiry_date = ?, b.qty_on_hand = ?, b.received_at = ?, b.updated_at = NOW()'
            );
            $batchStmt->execute([
                $batchId,
                $input['batch_number'],
                $input['expiry_date'],
                (int)$input['qty_on_hand'],
                $input['received_at']
            ]);
        } else {
            $batchStmt = $db->prepare(
                'INSERT INTO inventory_batches (product_id, batch_number, expiry_date, qty_on_hand, received_at, created_at) '
                . 'VALUES (?, ?, ?, ?, ?, NOW())'
            );
            $batchStmt->execute([
                $productId,
                $input['batch_number'],
                $input['expiry_date'],
                (int)$input['qty_on_hand'],
                $input['received_at']
            ]);
        }

        if ($user) {
            log_audit($db, (int)$user['id'], 'update', 'product', $productId, ['batch_id' => $batchId]);
        }
    } else {
        $stmt = $db->prepare(
            'INSERT INTO products (name, generic_name, sku, category, unit, unit_price, branch_id, reorder_level, status, created_at) '
            . 'VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())'
        );
        $stmt->execute([
            $input['name'],
            $input['generic_name'] ?? '',
            $input['sku'] ?? '',
            $input['category'] ?? '',
            $input['unit'] ?? '',
            $unitPrice,
            (int)$input['branch_id'],
            $reorderLevel,
            'active'
        ]);
        $newProductId = (int)$db->lastInsertId();

        $batchStmt = $db->prepare(
            'INSERT INTO inventory_batches (product_id, batch_number, expiry_date, qty_on_hand, received_at, created_at) '
            . 'VALUES (?, ?, ?, ?, ?, NOW())'
        );
        $batchStmt->execute([
            $newProductId,
            $input['batch_number'],
            $input['expiry_date'],
            (int)$input['qty_on_hand'],
            $input['received_at']
        ]);

        if ($user) {
            log_audit($db, (int)$user['id'], 'create', 'product', $newProductId, []);
        }
    }

    $db->commit();
    json_response(['ok' => true]);
} catch (Throwable $ex) {
    $db->rollBack();
    log_error('inventory_save_failed', ['message' => $ex->getMessage()]);
    json_response(['ok' => false, 'message' => 'Save failed.'], 500);
}
