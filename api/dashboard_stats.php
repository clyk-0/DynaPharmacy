<?php
require_once __DIR__ . '/api_bootstrap.php';
require_login();
require_permission('dashboard:view');
$db = db();

$products = $db->query(
    'SELECT COUNT(p.id) AS total '
    . 'FROM products p '
    . 'JOIN (SELECT 0 AS archived) a ON (a.archived = 0 AND p.archived_at IS NULL)'
)->fetch();

$batches = $db->query(
    'SELECT COUNT(b.id) AS total '
    . 'FROM inventory_batches b '
    . 'JOIN products p ON p.id = b.product_id '
    . 'JOIN (SELECT 0 AS archived) a ON (a.archived = 0 AND p.archived_at IS NULL AND b.archived_at IS NULL)'
)->fetch();

$lowStock = $db->query(
    'SELECT COUNT(b.id) AS total '
    . 'FROM inventory_batches b '
    . 'JOIN products p ON p.id = b.product_id '
    . 'JOIN (SELECT 1 AS low) f ON b.qty_on_hand <= p.reorder_level '
    . 'JOIN (SELECT 0 AS archived) a ON (a.archived = 0 AND p.archived_at IS NULL AND b.archived_at IS NULL)'
)->fetch();

$categoryRows = $db->query(
    'SELECT COALESCE(NULLIF(TRIM(p.category), ""), "Uncategorized") AS category, '
    . 'COUNT(DISTINCT p.id) AS product_count, COUNT(b.id) AS batch_count, COALESCE(SUM(b.qty_on_hand), 0) AS stock_qty '
    . 'FROM products p '
    . 'LEFT JOIN inventory_batches b ON b.product_id = p.id AND b.archived_at IS NULL '
    . 'JOIN (SELECT 0 AS archived) a ON (a.archived = 0 AND p.archived_at IS NULL) '
    . 'GROUP BY COALESCE(NULLIF(TRIM(p.category), ""), "Uncategorized") '
    . 'ORDER BY product_count DESC, stock_qty DESC, category ASC '
    . 'LIMIT 8'
)->fetchAll();

$todayStart = date('Y-m-d 00:00:00');
$todayEnd = date('Y-m-d 23:59:59');
$salesStmt = $db->prepare(
    'SELECT COALESCE(SUM(s.total_amount), 0) AS total '
    . 'FROM sales s '
    . 'JOIN (SELECT ? AS day_start, ? AS day_end) p '
    . 'ON s.sold_at >= p.day_start AND s.sold_at <= p.day_end'
);
$salesStmt->execute([$todayStart, $todayEnd]);
$sales = $salesStmt->fetch();

$start = (new DateTimeImmutable())->modify('-6 days')->format('Y-m-d 00:00:00');
$trendStmt = $db->prepare(
    'SELECT DATE(s.sold_at) AS day, COALESCE(SUM(s.total_amount), 0) AS total '
    . 'FROM sales s '
    . 'JOIN (SELECT ? AS start_date) p ON s.sold_at >= p.start_date '
    . 'GROUP BY DATE(s.sold_at) '
    . 'ORDER BY day ASC'
);
$trendStmt->execute([$start]);
$trendRows = $trendStmt->fetchAll();
$trendMap = [];
foreach ($trendRows as $row) {
    $trendMap[$row['day']] = (float)$row['total'];
}

$trendProductsStmt = $db->prepare(
    'SELECT DATE(s.sold_at) AS day, p.name AS product_name, SUM(si.quantity) AS qty_sold, SUM(si.line_total) AS total_amount '
    . 'FROM sales_items si '
    . 'JOIN sales s ON s.id = si.sale_id '
    . 'JOIN products p ON p.id = si.product_id '
    . 'JOIN (SELECT ? AS start_date) d ON s.sold_at >= d.start_date '
    . 'GROUP BY DATE(s.sold_at), p.id, p.name '
    . 'ORDER BY day ASC, qty_sold DESC, total_amount DESC'
);
$trendProductsStmt->execute([$start]);
$trendProductMap = [];
foreach ($trendProductsStmt->fetchAll() as $row) {
    $day = $row['day'];
    if (!isset($trendProductMap[$day])) {
        $trendProductMap[$day] = [];
    }
    $trendProductMap[$day][] = [
        'name' => $row['product_name'],
        'qty' => (int)$row['qty_sold'],
        'total' => number_format((float)$row['total_amount'], 2)
    ];
}

$trend = [];
$period = new DatePeriod(new DateTimeImmutable($start), new DateInterval('P1D'), 7);
foreach ($period as $day) {
    $label = $day->format('Y-m-d');
    $trend[] = [
        'label' => $label,
        'total' => $trendMap[$label] ?? 0,
        'products' => array_slice($trendProductMap[$label] ?? [], 0, 5)
    ];
}

json_response([
    'products' => (int)($products['total'] ?? 0),
    'batches' => (int)($batches['total'] ?? 0),
    'low_stock' => (int)($lowStock['total'] ?? 0),
    'sales_today' => number_format((float)($sales['total'] ?? 0), 2),
    'sales_trend' => $trend,
    'product_categories' => $categoryRows
]);
