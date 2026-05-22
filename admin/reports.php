<?php
require_once __DIR__ . '/partials.php';
require_login();
require_permission('reports:view');
admin_header('Reports and Analytics', 'reports');
?>
<div class="filter-bar">
    <select id="periodFilter">
        <option value="today">Today</option>
        <option value="week">This Week</option>
        <option value="month">This Month</option>
        <option value="year">This Year</option>
        <option value="custom">Custom Range</option>
    </select>
    <input type="number" id="yearFilter" min="2000" max="2100" step="1" placeholder="Year">
    <input type="date" id="fromDate">
    <input type="date" id="toDate">
    <select id="branchFilter">
        <option value="0">All branches</option>
    </select>
    <button class="btn btn-primary" id="runReport">Generate</button>
    <button class="btn btn-ghost" id="printReport">Print</button>
</div>

<div class="card sales-trend-card" style="margin-bottom:24px;">
    <div class="report-card-head">
        <div>
            <h3>Sales Trend</h3>
            <p id="trendRange">Select a period to review sales movement.</p>
        </div>
        <strong id="trendPeak">Peak: --</strong>
    </div>
    <div class="trend-chart" id="salesTrendChart"></div>
</div>

<div class="card" id="reportSummary">
    <h3>Summary</h3>
    <div class="card-grid" style="margin-top:16px;">
        <div class="card"><h4>Total Sales</h4><strong id="sumSales">--</strong></div>
        <div class="card"><h4>Transactions</h4><strong id="sumTransactions">--</strong></div>
        <div class="card"><h4>Top Product</h4><strong id="sumTopProduct">--</strong></div>
        <div class="card"><h4>Expired Items</h4><strong id="sumExpired">--</strong></div>
    </div>
</div>

<div class="card" style="margin-top:24px;">
    <h3 id="periodSummaryTitle">Period Summary</h3>
    <div class="table-wrap" style="margin-top:12px;">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Period</th>
                    <th>Sales</th>
                    <th>Transactions</th>
                </tr>
            </thead>
            <tbody id="yearlySummary">
                <tr><td colspan="3">Run report.</td></tr>
            </tbody>
        </table>
    </div>
</div>

<div class="card" style="margin-top:24px;">
    <h3>Booming Products</h3>
    <div class="table-wrap" style="margin-top:12px;">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Product</th>
                    <th>Qty Sold</th>
                    <th>Sales</th>
                    <th>Previous Sales</th>
                    <th>Trend</th>
                </tr>
            </thead>
            <tbody id="boomingProducts">
                <tr><td colspan="5">Run report.</td></tr>
            </tbody>
        </table>
    </div>
</div>

<div class="card" style="margin-top:24px;">
    <h3>Top Products</h3>
    <div class="table-wrap" style="margin-top:12px;">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Product</th>
                    <th>Qty Sold</th>
                    <th>Total Amount</th>
                </tr>
            </thead>
            <tbody id="topProducts">
                <tr><td colspan="3">Run report.</td></tr>
            </tbody>
        </table>
    </div>
</div>

<style>
.report-card-head {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 16px;
}

.report-card-head p {
    color: var(--muted);
    font-size: 13px;
    margin-top: 6px;
}

.trend-chart {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(48px, 1fr));
    gap: 10px;
    min-height: 240px;
    margin-top: 18px;
    align-items: end;
}

.trend-bar {
    display: grid;
    grid-template-rows: 1fr auto;
    gap: 8px;
    min-width: 0;
    height: 220px;
}

.trend-bar-fill {
    align-self: end;
    min-height: 4px;
    border-radius: 8px 8px 3px 3px;
    background: linear-gradient(180deg, var(--accent), var(--accent-2));
}

.trend-bar-label {
    color: var(--muted);
    font-size: 11px;
    text-align: center;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.trend-badge {
    display: inline-flex;
    align-items: center;
    border-radius: 999px;
    padding: 4px 8px;
    background: rgba(34, 197, 94, 0.16);
    color: var(--success);
    font-size: 12px;
}

.trend-badge.flat {
    background: rgba(249, 115, 22, 0.16);
    color: var(--warning);
}

@media print {
    .sidebar, .filter-bar, #printReport { display: none; }
    .app-content { padding: 0; }
    body { background: #fff; color: #000; }
}
</style>

<script>
    window.CSRF_TOKEN = "<?= htmlspecialchars(csrf_token()) ?>";
</script>
<script src="/DynaPharmacy/assets/js/admin-reports.js?v=20260511"></script>
<?php admin_footer(); ?>
