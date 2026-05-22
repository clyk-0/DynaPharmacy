<?php
require_once __DIR__ . '/api_bootstrap.php';
require_login();
require_permission('reports:view');

function sales_report_period(array $input): array
{
    $period = (string)($input['period'] ?? 'month');
    $today = new DateTimeImmutable('today');
    $year = (int)($input['year'] ?? (int)$today->format('Y'));
    if ($year < 2000 || $year > 2100) {
        $year = (int)$today->format('Y');
    }

    if ($period === 'custom') {
        $from = (string)($input['from_date'] ?? '');
        $to = (string)($input['to_date'] ?? '');
        if ($from !== '' && $to !== '') {
            $fromDate = new DateTimeImmutable($from);
            $toDate = new DateTimeImmutable($to);
            return [$period, $fromDate, $toDate];
        }
        $period = 'month';
    }

    if ($period === 'today') {
        return [$period, $today, $today];
    }

    if ($period === 'week') {
        $start = $today->modify('monday this week');
        return [$period, $start, $start->modify('+6 days')];
    }

    if ($period === 'year') {
        $start = new DateTimeImmutable($year . '-01-01');
        return [$period, $start, $start->modify('last day of December')];
    }

    $period = 'month';
    $start = $today->modify('first day of this month');
    return [$period, $start, $start->modify('last day of this month')];
}

function previous_period(DateTimeImmutable $from, DateTimeImmutable $to): array
{
    $days = $from->diff($to)->days + 1;
    $prevTo = $from->modify('-1 day');
    $prevFrom = $prevTo->modify('-' . ($days - 1) . ' days');
    return [$prevFrom, $prevTo];
}

function money_value(float $value): string
{
    return number_format($value, 2);
}

$input = read_json_body();
if (!csrf_verify($input['csrf_token'] ?? '')) {
    json_response(['ok' => false, 'message' => 'Invalid token.'], 400);
}

[$period, $fromDay, $toDay] = sales_report_period($input);
[$prevFromDay, $prevToDay] = previous_period($fromDay, $toDay);

$fromDate = $fromDay->format('Y-m-d 00:00:00');
$toDate = $toDay->format('Y-m-d 23:59:59');
$prevFromDate = $prevFromDay->format('Y-m-d 00:00:00');
$prevToDate = $prevToDay->format('Y-m-d 23:59:59');
$branchId = (int)($input['branch_id'] ?? 0);
$db = db();

$salesStmt = $db->prepare(
    'SELECT COALESCE(SUM(s.total_amount), 0) AS total, COUNT(s.id) AS transactions '
    . 'FROM sales s '
    . 'JOIN (SELECT ? AS from_date, ? AS to_date) d '
    . 'ON s.sold_at >= d.from_date AND s.sold_at <= d.to_date '
    . 'JOIN (SELECT ? AS branch_id) fb ON (fb.branch_id = 0 OR s.branch_id = fb.branch_id)'
);
$salesStmt->execute([$fromDate, $toDate, $branchId]);
$salesRow = $salesStmt->fetch();

$topStmt = $db->prepare(
    'SELECT p.name AS product_name, SUM(si.quantity) AS qty_sold, SUM(si.line_total) AS total_amount '
    . 'FROM sales_items si '
    . 'JOIN sales s ON s.id = si.sale_id '
    . 'JOIN products p ON p.id = si.product_id '
    . 'JOIN (SELECT ? AS from_date, ? AS to_date) d '
    . 'ON s.sold_at >= d.from_date AND s.sold_at <= d.to_date '
    . 'JOIN (SELECT ? AS branch_id) fb ON (fb.branch_id = 0 OR s.branch_id = fb.branch_id) '
    . 'GROUP BY p.id, p.name '
    . 'ORDER BY qty_sold DESC '
    . 'LIMIT 5'
);
$topStmt->execute([$fromDate, $toDate, $branchId]);
$topProducts = $topStmt->fetchAll();

$boomingStmt = $db->prepare(
    'SELECT current_sales.product_id, current_sales.product_name, current_sales.qty_sold, '
    . 'current_sales.total_amount, COALESCE(previous_sales.previous_amount, 0) AS previous_amount '
    . 'FROM ('
    . 'SELECT p.id AS product_id, p.name AS product_name, SUM(si.quantity) AS qty_sold, SUM(si.line_total) AS total_amount '
    . 'FROM sales_items si '
    . 'JOIN sales s ON s.id = si.sale_id '
    . 'JOIN products p ON p.id = si.product_id '
    . 'JOIN (SELECT ? AS from_date, ? AS to_date) d ON s.sold_at >= d.from_date AND s.sold_at <= d.to_date '
    . 'JOIN (SELECT ? AS branch_id) fb ON (fb.branch_id = 0 OR s.branch_id = fb.branch_id) '
    . 'GROUP BY p.id, p.name'
    . ') current_sales '
    . 'LEFT JOIN ('
    . 'SELECT p.id AS product_id, SUM(si.line_total) AS previous_amount '
    . 'FROM sales_items si '
    . 'JOIN sales s ON s.id = si.sale_id '
    . 'JOIN products p ON p.id = si.product_id '
    . 'JOIN (SELECT ? AS from_date, ? AS to_date) d ON s.sold_at >= d.from_date AND s.sold_at <= d.to_date '
    . 'JOIN (SELECT ? AS branch_id) fb ON (fb.branch_id = 0 OR s.branch_id = fb.branch_id) '
    . 'GROUP BY p.id'
    . ') previous_sales ON previous_sales.product_id = current_sales.product_id '
    . 'ORDER BY (current_sales.total_amount - COALESCE(previous_sales.previous_amount, 0)) DESC, current_sales.total_amount DESC '
    . 'LIMIT 5'
);
$boomingStmt->execute([$fromDate, $toDate, $branchId, $prevFromDate, $prevToDate, $branchId]);
$boomingRows = $boomingStmt->fetchAll();

$boomingProducts = [];
foreach ($boomingRows as $row) {
    $current = (float)$row['total_amount'];
    $previous = (float)$row['previous_amount'];
    $growth = $previous > 0 ? (($current - $previous) / $previous) * 100 : ($current > 0 ? 100 : 0);
    $boomingProducts[] = [
        'product_name' => $row['product_name'],
        'qty_sold' => (int)$row['qty_sold'],
        'total_amount' => money_value($current),
        'previous_amount' => money_value($previous),
        'growth_percent' => round($growth, 1),
        'label' => $growth > 0 ? 'Booming' : 'Steady'
    ];
}

$groupExpr = 'DATE(s.sold_at)';
$labelFormat = 'Y-m-d';
$trend = [];
if ($period === 'today') {
    $groupExpr = 'HOUR(s.sold_at)';
    for ($hour = 0; $hour < 24; $hour += 1) {
        $trend[(string)$hour] = [
            'label' => str_pad((string)$hour, 2, '0', STR_PAD_LEFT) . ':00',
            'total' => 0,
            'transactions' => 0
        ];
    }
} elseif ($period === 'year') {
    $groupExpr = 'MONTH(s.sold_at)';
    for ($month = 1; $month <= 12; $month += 1) {
        $date = DateTimeImmutable::createFromFormat('!m', (string)$month);
        $trend[(string)$month] = [
            'label' => $date ? $date->format('M') : (string)$month,
            'total' => 0,
            'transactions' => 0
        ];
    }
} else {
    $cursor = $fromDay;
    while ($cursor <= $toDay) {
        $key = $cursor->format('Y-m-d');
        $trend[$key] = [
            'label' => $cursor->format($period === 'week' ? 'D' : $labelFormat),
            'total' => 0,
            'transactions' => 0
        ];
        $cursor = $cursor->modify('+1 day');
    }
}

$trendStmt = $db->prepare(
    'SELECT ' . $groupExpr . ' AS trend_key, COALESCE(SUM(s.total_amount), 0) AS total, COUNT(s.id) AS transactions '
    . 'FROM sales s '
    . 'JOIN (SELECT ? AS from_date, ? AS to_date) d '
    . 'ON s.sold_at >= d.from_date AND s.sold_at <= d.to_date '
    . 'JOIN (SELECT ? AS branch_id) fb ON (fb.branch_id = 0 OR s.branch_id = fb.branch_id) '
    . 'GROUP BY ' . $groupExpr . ' '
    . 'ORDER BY trend_key ASC'
);
$trendStmt->execute([$fromDate, $toDate, $branchId]);
foreach ($trendStmt->fetchAll() as $row) {
    $key = (string)$row['trend_key'];
    if (isset($trend[$key])) {
        $trend[$key]['total'] = (float)$row['total'];
        $trend[$key]['transactions'] = (int)$row['transactions'];
    }
}
$trendRows = array_values($trend);

$peakLabel = 'N/A';
$peakAmount = 0;
foreach ($trendRows as $row) {
    if ((float)$row['total'] >= $peakAmount) {
        $peakAmount = (float)$row['total'];
        $peakLabel = $row['label'];
    }
}

$expiredStmt = $db->prepare(
    'SELECT COUNT(b.id) AS total '
    . 'FROM inventory_batches b '
    . 'JOIN products p ON p.id = b.product_id '
    . 'JOIN (SELECT ? AS today) t ON b.expiry_date < t.today '
    . 'JOIN (SELECT ? AS branch_id) fb ON (fb.branch_id = 0 OR p.branch_id = fb.branch_id) '
    . 'JOIN (SELECT 0 AS archived) a ON (a.archived = 0 AND p.archived_at IS NULL AND b.archived_at IS NULL)'
);
$expiredStmt->execute([date('Y-m-d'), $branchId]);
$expiredRow = $expiredStmt->fetch();

$availableYears = $db->query(
    'SELECT DISTINCT YEAR(sold_at) AS sales_year FROM sales ORDER BY sales_year DESC'
)->fetchAll();

json_response([
    'ok' => true,
    'period' => $period,
    'from_date' => $fromDay->format('Y-m-d'),
    'to_date' => $toDay->format('Y-m-d'),
    'previous_from_date' => $prevFromDay->format('Y-m-d'),
    'previous_to_date' => $prevToDay->format('Y-m-d'),
    'total_sales' => money_value((float)($salesRow['total'] ?? 0)),
    'transactions' => (int)($salesRow['transactions'] ?? 0),
    'top_product' => $topProducts[0]['product_name'] ?? 'N/A',
    'expired_items' => (int)($expiredRow['total'] ?? 0),
    'top_products' => $topProducts,
    'booming_products' => $boomingProducts,
    'sales_trend' => $trendRows,
    'yearly_summary' => $trendRows,
    'peak_label' => $peakLabel,
    'peak_amount' => money_value($peakAmount),
    'available_years' => array_map(static fn(array $row): int => (int)$row['sales_year'], $availableYears)
]);
