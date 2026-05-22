<?php
require_once __DIR__ . '/../bootstrap.php';
require_login();
require_permission('pos:use');
$user = current_user();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>POS Terminal | Dynamic Pharmacy</title>
    <link rel="stylesheet" href="/DynaPharmacy/assets/css/app.css?v=20260511-4">
</head>
<body class="app-body">
    <script src="/DynaPharmacy/assets/js/app-theme.js?v=20260511"></script>
    <script src="/DynaPharmacy/assets/js/notify-modal.js?v=20260511"></script>
    <div class="app-shell">
        <aside class="sidebar">
            <h2>POS Terminal</h2>
            <nav>
                <a class="active" href="/DynaPharmacy/cashier/pos.php">POS</a>
                <a href="/DynaPharmacy/cashier/transactions.php">Transaction History</a>
                <a href="/DynaPharmacy/auth/logout.php">Logout</a>
            </nav>
        </aside>
        <main class="app-content">
            <div class="topbar">
                <h1>Point of Sale</h1>
                <div>Cashier: <?= htmlspecialchars($user['full_name'] ?? 'User') ?></div>
            </div>

            <div class="filter-bar">
                <input type="text" id="posSearch" placeholder="Search product or batch or category">
                <input type="text" id="customerName" placeholder="Customer name (optional)">
                <select id="discountType">
                    <option value="none">No Discount</option>
                    <option value="pwd">PWD (20%)</option>
                    <option value="senior">Senior Citizen (20%)</option>
                </select>
                <button class="btn btn-primary" id="posSearchBtn">Search</button>
            </div>

            <div class="pos-workspace">
                <section class="pos-results-panel">
                    <div class="table-wrap pos-results-table">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Product</th>
                                    <th>Category</th>
                                    <th>Batch</th>
                                    <th>Expiry</th>
                                    <th>Qty</th>
                                    <th>Price</th>
                                    <th>Add</th>
                                </tr>
                            </thead>
                            <tbody id="posResults">
                                <tr><td colspan="7">Search for products.</td></tr>
                            </tbody>
                        </table>
                        <div class="data-table-footer" id="posPagination" aria-label="POS product pagination">
                            <p id="posPageSummary">Showing 0 results</p>
                            <div class="pagination-controls">
                                <button class="page-nav" id="posPrev" type="button">Prev</button>
                                <div class="page-buttons" id="posPageButtons"></div>
                                <button class="page-nav" id="posNext" type="button">Next</button>
                            </div>
                        </div>
                    </div>
                </section>

                <aside class="pos-cart-panel card">
                    <h3>Cart</h3>
                    <div class="table-wrap pos-cart-table">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Product</th>
                                    <th>Category</th>
                                    <th>Qty</th>
                                    <th>Price</th>
                                    <th>Total</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody id="cartTable">
                                <tr><td colspan="6">Cart is empty.</td></tr>
                            </tbody>
                        </table>
                    </div>
                    <div class="checkout-summary">
                        <div class="checkout-metrics">
                            <div class="metric-row">
                                <span>Subtotal</span>
                                <strong id="cartSubtotal">0.00</strong>
                            </div>
                            <div class="metric-row">
                                <span>Discount</span>
                                <strong id="cartDiscount">0.00</strong>
                            </div>
                            <div class="metric-row total-row">
                                <span>Total Due</span>
                                <strong id="cartTotal">0.00</strong>
                            </div>
                        </div>

                        <div class="payment-entry">
                            <div class="payment-entry-head">
                                <label for="amountPaid">Amount Paid</label>
                                <span class="payment-hint">Enter cash received</span>
                            </div>
                            <input type="number" id="amountPaid" min="0" step="0.01" placeholder="0.00">
                            <div class="change-strip">
                                <span>Change Due</span>
                                <strong id="changeDue">0.00</strong>
                            </div>
                        </div>

                        <div class="checkout-actions">
                            <button class="btn btn-primary" id="checkoutBtn">Process Sale</button>
                        </div>
                    </div>
                </aside>
            </div>
        </main>
    </div>

    <div class="modal" id="receiptModal">
        <div class="modal-card">
            <h3>Receipt</h3>
            <div id="receiptBody" style="margin:12px 0; font-size: 13px;"></div>
            <div style="display:flex;gap:10px;">
                <button class="btn btn-primary" id="printReceipt">Print</button>
                <button class="btn btn-ghost" id="closeReceipt">Close</button>
            </div>
        </div>
    </div>

    <script>
        window.CSRF_TOKEN = "<?= htmlspecialchars(csrf_token()) ?>";
        window.CASHIER_NAME = "<?= htmlspecialchars($user['full_name'] ?? 'User') ?>";
        window.DISCOUNT_RATE = 0.20;
    </script>
    <script src="/DynaPharmacy/assets/js/cashier-pos.js?v=20260511"></script>
</body>
</html>
