const apiBase = '/DynaPharmacy/api';
let currentReceipt = null;

function fetchJson(url, options) {
    return fetch(url, options).then((res) => res.json());
}

function escapeHtml(value) {
    return String(value ?? '').replace(/[&<>"']/g, (char) => ({
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#039;'
    }[char]));
}

function buildReceiptHtml(receipt) {
    const lines = (receipt.lines || []).map((line) => `
        <tr>
            <td>${escapeHtml(line.name)}</td>
            <td style="text-align:right;">${escapeHtml(line.qty)}</td>
            <td style="text-align:right;">${escapeHtml(line.total)}</td>
        </tr>
    `).join('');

    return `
        <div class="receipt-paper">
            <div class="receipt-header">
                <div class="receipt-brand">Dynamic Pharmacy</div>
                <div class="receipt-subtitle">Official Sales Receipt</div>
            </div>
            <div class="receipt-meta">
                <div><span>Receipt #</span><strong>${escapeHtml(receipt.code)}</strong></div>
                <div><span>Date</span><strong>${escapeHtml(receipt.date)}</strong></div>
                <div><span>Cashier</span><strong>${escapeHtml(receipt.cashier_name)}</strong></div>
                <div><span>Customer</span><strong>${escapeHtml(receipt.customer_name || 'Walk-in')}</strong></div>
            </div>
            <table class="receipt-lines">
                <thead>
                    <tr>
                        <th>Item</th>
                        <th style="text-align:right;">Qty</th>
                        <th style="text-align:right;">Amount</th>
                    </tr>
                </thead>
                <tbody>${lines || '<tr><td colspan="3" style="text-align:center;">No items</td></tr>'}</tbody>
            </table>
            <div class="receipt-totals">
                <div><span>Discount Type</span><strong>${escapeHtml(receipt.discount_label || 'None')}</strong></div>
                <div><span>Subtotal</span><strong>${escapeHtml(receipt.subtotal || '0.00')}</strong></div>
                <div><span>Discount</span><strong>${escapeHtml(receipt.discount_amount || '0.00')}</strong></div>
                <div><span>Amount Paid</span><strong>${escapeHtml(receipt.amount_paid || '0.00')}</strong></div>
                <div><span>Change Due</span><strong>${escapeHtml(receipt.change_due || '0.00')}</strong></div>
                <div class="grand-total"><span>Total Due</span><strong>${escapeHtml(receipt.total || '0.00')}</strong></div>
            </div>
            <div class="receipt-footer">
                <p>Thank you for choosing Dynamic Pharmacy.</p>
                <p>Please keep this receipt for your records.</p>
            </div>
        </div>
    `;
}

function receiptPrintDocument(receipt) {
    return `
        <html>
        <head>
            <title>Receipt ${escapeHtml(receipt.code)}</title>
            <style>
                @page { size: 80mm auto; margin: 8mm; }
                body {
                    font-family: Arial, sans-serif;
                    background: #fff;
                    color: #111;
                    margin: 0;
                    padding: 0;
                }
                .receipt-paper {
                    width: 100%;
                    max-width: 72mm;
                    margin: 0 auto;
                    padding: 0;
                }
                .receipt-header {
                    text-align: center;
                    margin-bottom: 12px;
                    border-bottom: 1px dashed #999;
                    padding-bottom: 10px;
                }
                .receipt-brand {
                    font-size: 18px;
                    font-weight: 700;
                    letter-spacing: 0.04em;
                }
                .receipt-subtitle {
                    font-size: 12px;
                    margin-top: 4px;
                }
                .receipt-meta,
                .receipt-totals {
                    display: grid;
                    gap: 6px;
                    margin: 12px 0;
                    font-size: 12px;
                }
                .receipt-meta div,
                .receipt-totals div {
                    display: flex;
                    justify-content: space-between;
                    gap: 12px;
                }
                .receipt-meta span,
                .receipt-totals span {
                    color: #555;
                }
                .receipt-lines {
                    width: 100%;
                    border-collapse: collapse;
                    font-size: 12px;
                    margin-top: 8px;
                }
                .receipt-lines th,
                .receipt-lines td {
                    padding: 4px 0;
                    border-bottom: 1px dotted #ddd;
                    vertical-align: top;
                }
                .receipt-lines th {
                    text-align: left;
                    font-weight: 700;
                }
                .receipt-totals {
                    border-top: 1px dashed #999;
                    padding-top: 8px;
                }
                .receipt-totals .grand-total {
                    font-weight: 700;
                    border-top: 1px solid #111;
                    padding-top: 6px;
                    margin-top: 4px;
                }
                .receipt-footer {
                    text-align: center;
                    margin-top: 14px;
                    font-size: 11px;
                    color: #444;
                    border-top: 1px dashed #999;
                    padding-top: 10px;
                }
            </style>
        </head>
        <body>${buildReceiptHtml(receipt)}</body>
        </html>
    `;
}

function renderRows(rows) {
    const tbody = document.getElementById('transactionTable');
    tbody.innerHTML = '';
    if (!rows.length) {
        tbody.innerHTML = '<tr><td colspan="5">No transactions found.</td></tr>';
        return;
    }
    rows.forEach((row) => {
        const tr = document.createElement('tr');
        tr.innerHTML = `
            <td>${escapeHtml(row.receipt_code)}</td>
            <td>${escapeHtml(row.sold_at)}</td>
            <td>${escapeHtml(row.item_count)}</td>
            <td>${escapeHtml(row.total_amount)}</td>
            <td><button class="btn btn-ghost" data-action="view" data-receipt="${escapeHtml(row.receipt_code)}">View</button></td>
        `;
        tbody.appendChild(tr);
    });
}

function loadTransactions() {
    const payload = {
        csrf_token: window.CSRF_TOKEN,
        receipt_query: document.getElementById('receiptSearch').value.trim(),
        from_date: document.getElementById('fromDate').value,
        to_date: document.getElementById('toDate').value
    };
    fetchJson(`${apiBase}/transactions_list.php`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload)
    }).then((data) => {
        renderRows(data.rows || []);
    });
}

function viewTransaction(receiptCode) {
    fetchJson(`${apiBase}/transaction_detail.php`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
            csrf_token: window.CSRF_TOKEN,
            receipt_code: receiptCode
        })
    }).then((data) => {
        if (!data.ok) {
            window.showAppMessage(data.message || 'Unable to load transaction.', 'Transaction');
            return;
        }
        currentReceipt = data.receipt;
        document.getElementById('transactionReceiptBody').innerHTML = buildReceiptHtml(currentReceipt);
        document.getElementById('transactionModal').classList.add('active');
    });
}

function closeTransactionModal() {
    document.getElementById('transactionModal').classList.remove('active');
}

function printCurrentReceipt() {
    if (!currentReceipt) {
        return;
    }
    const frame = window.open('', 'PRINT');
    frame.document.write(receiptPrintDocument(currentReceipt));
    frame.document.close();
    setTimeout(() => {
        frame.focus();
        frame.print();
        frame.close();
    }, 250);
}

document.getElementById('loadTransactions').addEventListener('click', loadTransactions);
document.getElementById('receiptSearch').addEventListener('input', loadTransactions);
document.getElementById('closeTransactionModal').addEventListener('click', closeTransactionModal);
document.getElementById('printTransactionReceipt').addEventListener('click', printCurrentReceipt);
document.getElementById('transactionTable').addEventListener('click', (event) => {
    const target = event.target;
    if (target.dataset.action === 'view') {
        viewTransaction(target.dataset.receipt);
    }
});

loadTransactions();
