<?php
require_once __DIR__ . '/partials.php';
require_login();
require_permission('dashboard:view');
admin_header('Admin Dashboard', 'dashboard');
?>
<div class="card-grid" id="dashCards">
    <div class="card">
        <h4>Total Products</h4>
        <strong id="cardProducts">--</strong>
        <div class="category-pills" id="productTypePills"></div>
    </div>
    <div class="card"><h4>Total Batches</h4><strong id="cardBatches">--</strong></div>
    <div class="card"><h4>Low Stock</h4><strong id="cardLowStock">--</strong></div>
    <div class="card"><h4>Sales Today</h4><strong id="cardSales">--</strong></div>
</div>

<div class="card">
    <h3>Sales Trend (Last 7 Days)</h3>
    <div id="trendChart" class="dashboard-trend-chart"></div>
</div>

<div class="card" style="margin-top:24px;">
    <h3>Product Types</h3>
    <div class="table-wrap" style="margin-top:12px;">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Type / Category</th>
                    <th>Products</th>
                    <th>Batches</th>
                    <th>Stock Qty</th>
                </tr>
            </thead>
            <tbody id="productTypesTable">
                <tr><td colspan="4">Loading...</td></tr>
            </tbody>
        </table>
    </div>
</div>

<div class="card" style="margin-top:24px;">
    <h3>Low Stock Items</h3>
    <div class="table-wrap" style="margin-top:12px;">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Product</th>
                    <th>Type</th>
                    <th>Branch</th>
                    <th>Batch</th>
                    <th>Qty</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody id="lowStockTable">
                <tr><td colspan="6">Loading...</td></tr>
            </tbody>
        </table>
    </div>
</div>

<script src="/DynaPharmacy/assets/js/admin-dashboard.js?v=20260511-2"></script>
<?php admin_footer(); ?>
