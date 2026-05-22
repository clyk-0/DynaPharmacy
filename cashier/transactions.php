<?php
require_once __DIR__ . '/../bootstrap.php';
require_login();
require_permission('transactions:view');
$user = current_user();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transactions | Dynamic Pharmacy</title>
    <link rel="stylesheet" href="/DynaPharmacy/assets/css/app.css?v=20260511-4">
</head>
<body class="app-body">
    <script src="/DynaPharmacy/assets/js/app-theme.js?v=20260511"></script>
    <script src="/DynaPharmacy/assets/js/notify-modal.js?v=20260511"></script>
    <div class="app-shell">
        <aside class="sidebar">
            <h2>POS Terminal</h2>
            <nav>
                <a href="/DynaPharmacy/cashier/pos.php">POS</a>
                <a class="active" href="/DynaPharmacy/cashier/transactions.php">Transaction History</a>
                <a href="/DynaPharmacy/auth/logout.php">Logout</a>
            </nav>
        </aside>
        <main class="app-content">
            <div class="topbar">
                <h1>Transaction History</h1>
                <div>Cashier: <?= htmlspecialchars($user['full_name'] ?? 'User') ?></div>
            </div>

            <div class="filter-bar">
                <input type="text" id="receiptSearch" placeholder="Search receipt number">
                <input type="date" id="fromDate">
                <input type="date" id="toDate">
                <button class="btn btn-primary" id="loadTransactions">Load</button>
            </div>

            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Receipt</th>
                            <th>Date</th>
                            <th>Items</th>
                            <th>Total</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody id="transactionTable">
                        <tr><td colspan="5">Load transactions.</td></tr>
                    </tbody>
                </table>
            </div>
        </main>
    </div>

    <div class="modal" id="transactionModal">
        <div class="modal-card">
            <h3>Transaction Details</h3>
            <div id="transactionReceiptBody" style="margin:12px 0; font-size: 13px;"></div>
            <div style="display:flex;gap:10px;">
                <button class="btn btn-primary" id="printTransactionReceipt">Print</button>
                <button class="btn btn-ghost" id="closeTransactionModal">Close</button>
            </div>
        </div>
    </div>

    <script>
        window.CSRF_TOKEN = "<?= htmlspecialchars(csrf_token()) ?>";
    </script>
    <script src="/DynaPharmacy/assets/js/cashier-transactions.js?v=20260511"></script>
</body>
</html>
