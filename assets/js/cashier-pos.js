const apiBase = '/DynaPharmacy/api';
let searchResults = [];
let cart = [];
let posPage = 1;
let posTotalPages = 1;
const posPerPage = 10;

function getDiscountType() {
    return document.getElementById('discountType').value;
}

function getDiscountRate(type) {
    if (type === 'pwd' || type === 'senior') {
        return Number(window.DISCOUNT_RATE || 0.2);
    }
    return 0;
}

function getAmountPaid() {
    const amountPaid = Number(document.getElementById('amountPaid').value || 0);
    return Number.isFinite(amountPaid) && amountPaid > 0 ? amountPaid : 0;
}

function debounce(fn, delay) {
    let timer = null;
    return (...args) => {
        clearTimeout(timer);
        timer = setTimeout(() => fn(...args), delay);
    };
}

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

function getVisiblePageNumbers(current, total) {
    const pages = [];
    const start = Math.max(1, current - 2);
    const end = Math.min(total, current + 2);
    for (let page = start; page <= end; page += 1) {
        pages.push(page);
    }
    return pages;
}

function renderPagination(data, rows) {
    const apiTotal = Number(data.total);
    const total = Number.isFinite(apiTotal) ? apiTotal : rows.length;
    const page = Number(data.page || 1);
    const perPage = Number(data.per_page || posPerPage);
    posPage = page;
    posTotalPages = Math.max(1, Number(data.total_pages || Math.ceil(total / perPage) || 1));

    const summary = document.getElementById('posPageSummary');
    const prev = document.getElementById('posPrev');
    const next = document.getElementById('posNext');
    const buttons = document.getElementById('posPageButtons');
    const start = total ? ((page - 1) * perPage) + 1 : 0;
    const end = Math.min(page * perPage, total);

    summary.textContent = total ? `${start}-${end} of ${total}` : '0 results';
    prev.disabled = page <= 1;
    next.disabled = page >= posTotalPages;
    buttons.innerHTML = '';

    getVisiblePageNumbers(page, posTotalPages).forEach((pageNumber) => {
        const button = document.createElement('button');
        button.type = 'button';
        button.className = pageNumber === page ? 'page-button active' : 'page-button';
        button.textContent = pageNumber;
        button.setAttribute('aria-label', `Go to page ${pageNumber}`);
        if (pageNumber === page) {
            button.setAttribute('aria-current', 'page');
        }
        button.addEventListener('click', () => {
            if (posPage !== pageNumber) {
                posPage = pageNumber;
                searchProducts();
            }
        });
        buttons.appendChild(button);
    });
}

function renderResults(rows) {
    searchResults = rows;
    const tbody = document.getElementById('posResults');
    tbody.innerHTML = '';
    if (!rows.length) {
        tbody.innerHTML = '<tr><td colspan="7">No results.</td></tr>';
        return;
    }
    rows.forEach((row, index) => {
        const tr = document.createElement('tr');
        tr.innerHTML = `
            <td>${escapeHtml(row.product_name)}</td>
            <td>${escapeHtml(row.category)}</td>
            <td>${escapeHtml(row.batch_number)}</td>
            <td>${escapeHtml(row.expiry_date)}</td>
            <td>${escapeHtml(row.qty_on_hand)}</td>
            <td>${escapeHtml(row.unit_price)}</td>
            <td><button class="btn btn-ghost" data-action="add" data-index="${index}">Add</button></td>
        `;
        tbody.appendChild(tr);
    });
}

function renderCart() {
    const tbody = document.getElementById('cartTable');
    tbody.innerHTML = '';
    if (!cart.length) {
        tbody.innerHTML = '<tr><td colspan="6">Cart is empty.</td></tr>';
        document.getElementById('cartSubtotal').textContent = '0.00';
        document.getElementById('cartDiscount').textContent = '0.00';
        document.getElementById('cartTotal').textContent = '0.00';
        return;
    }
    let subtotal = 0;
    cart.forEach((item, index) => {
        const lineTotal = item.qty * item.unit_price;
        subtotal += lineTotal;
        const tr = document.createElement('tr');
        tr.innerHTML = `
            <td>${item.product_name}</td>
            <td>${item.category || ''}</td>
            <td>${item.qty}</td>
            <td>${item.unit_price.toFixed(2)}</td>
            <td>${lineTotal.toFixed(2)}</td>
            <td><button class="btn btn-ghost" data-action="remove" data-index="${index}">Remove</button></td>
        `;
        tbody.appendChild(tr);
    });
    const discountRate = getDiscountRate(getDiscountType());
    const discountAmount = subtotal * discountRate;
    const total = subtotal - discountAmount;
    document.getElementById('cartSubtotal').textContent = subtotal.toFixed(2);
    document.getElementById('cartDiscount').textContent = discountAmount.toFixed(2);
    document.getElementById('cartTotal').textContent = total.toFixed(2);

    const amountPaid = getAmountPaid();
    const changeDue = amountPaid > total ? amountPaid - total : 0;
    document.getElementById('changeDue').textContent = changeDue.toFixed(2);
}

function buildReceiptHtml(receipt) {
    const lines = (receipt.lines || []).map((line) => `
        <tr>
            <td>${line.name}</td>
            <td style="text-align:right;">${line.qty}</td>
            <td style="text-align:right;">${line.total}</td>
        </tr>
    `).join('');

    return `
        <div class="receipt-paper">
            <div class="receipt-header">
                <div class="receipt-brand">Dynamic Pharmacy</div>
                <div class="receipt-subtitle">Official Sales Receipt</div>
            </div>

            <div class="receipt-meta">
                <div><span>Receipt #</span><strong>${receipt.code}</strong></div>
                <div><span>Date</span><strong>${receipt.date}</strong></div>
                <div><span>Cashier</span><strong>${receipt.cashier_name || window.CASHIER_NAME}</strong></div>
                <div><span>Customer</span><strong>${receipt.customer_name || 'Walk-in'}</strong></div>
            </div>

            <table class="receipt-lines">
                <thead>
                    <tr>
                        <th>Item</th>
                        <th style="text-align:right;">Qty</th>
                        <th style="text-align:right;">Amount</th>
                    </tr>
                </thead>
                <tbody>
                    ${lines || '<tr><td colspan="3" style="text-align:center;">No items</td></tr>'}
                </tbody>
            </table>

            <div class="receipt-totals">
                <div><span>Discount Type</span><strong>${receipt.discount_label || 'None'}</strong></div>
                <div><span>Subtotal</span><strong>${receipt.subtotal || '0.00'}</strong></div>
                <div><span>Discount</span><strong>${receipt.discount_amount || '0.00'}</strong></div>
                <div><span>Amount Paid</span><strong>${receipt.amount_paid || '0.00'}</strong></div>
                <div><span>Change Due</span><strong>${receipt.change_due || '0.00'}</strong></div>
                <div class="grand-total"><span>Total Due</span><strong>${receipt.total}</strong></div>
            </div>

            <div class="receipt-footer">
                <p>Thank you for choosing Dynamic Pharmacy.</p>
                <p>Please keep this receipt for your records.</p>
            </div>
        </div>
    `;
}

function searchProducts() {
    const query = document.getElementById('posSearch').value.trim();
    fetchJson(`${apiBase}/pos_search.php`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
            query,
            page: posPage,
            per_page: posPerPage
        })
    }).then((data) => {
        const rows = data.rows || [];
        renderResults(rows);
        renderPagination(data, rows);
    });
}

async function addToCart(item) {
    const qtyValue = await window.showAppPrompt(`Quantity for ${item.product_name}`, 'Enter Quantity', '1');
    if (qtyValue === null) {
        return;
    }
    const qty = Number(qtyValue);
    if (!qty || qty <= 0) {
        window.showAppMessage('Enter a valid quantity greater than zero.', 'Invalid Quantity');
        return;
    }
    const existing = cart.find((c) => c.product_id === item.product_id);
    if (existing) {
        existing.qty += qty;
    } else {
        cart.push({
            product_id: item.product_id,
            product_name: item.product_name,
            category: item.category || '',
            unit_price: Number(item.unit_price),
            qty
        });
    }
    renderCart();
}

function processSale() {
    if (!cart.length) {
        window.showAppMessage('Cart is empty.', 'Process Sale');
        return;
    }
    const customerName = document.getElementById('customerName').value.trim();
    const discountType = getDiscountType();
    const amountPaid = getAmountPaid();
    fetchJson(`${apiBase}/sales_process.php`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ csrf_token: window.CSRF_TOKEN, items: cart, customer_name: customerName, discount_type: discountType, amount_paid: amountPaid })
    }).then((data) => {
        if (!data.ok) {
            window.showAppMessage(data.message || 'Unable to process sale.', 'Sale Failed');
            return;
        }
        cart = [];
        renderCart();
        window.LAST_RECEIPT = data.receipt;
        showReceipt(data.receipt);
    });
}

function showReceipt(receipt) {
    const modal = document.getElementById('receiptModal');
    const body = document.getElementById('receiptBody');
    body.innerHTML = buildReceiptHtml(receipt);
    modal.classList.add('active');
}

function closeReceipt() {
    document.getElementById('receiptModal').classList.remove('active');
}

function printReceipt() {
    const receipt = window.LAST_RECEIPT || {
        code: 'N/A',
        date: '',
        cashier_name: window.CASHIER_NAME,
        customer_name: 'Walk-in',
        subtotal: '0.00',
        discount_amount: '0.00',
        amount_paid: '0.00',
        change_due: '0.00',
        total: '0.00',
        lines: []
    };
    const content = buildReceiptHtml(receipt);
    const frame = window.open('', 'PRINT');
    frame.document.write(`
        <html>
        <head>
            <title>Receipt ${receipt.code}</title>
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
        <body>${content}</body>
        </html>
    `);
    frame.document.close();
    setTimeout(() => {
        frame.focus();
        frame.print();
        frame.close();
    }, 250);
}

const debouncedSearch = debounce(searchProducts, 350);
document.getElementById('posSearchBtn').addEventListener('click', () => {
    posPage = 1;
    searchProducts();
});
document.getElementById('posSearch').addEventListener('input', () => {
    posPage = 1;
    debouncedSearch();
});
document.getElementById('discountType').addEventListener('change', renderCart);
document.getElementById('posPrev').addEventListener('click', () => {
    if (posPage > 1) {
        posPage -= 1;
        searchProducts();
    }
});
document.getElementById('posNext').addEventListener('click', () => {
    if (posPage < posTotalPages) {
        posPage += 1;
        searchProducts();
    }
});

document.getElementById('posResults').addEventListener('click', (event) => {
    const target = event.target;
    if (target.dataset.action === 'add') {
        const index = Number(target.dataset.index);
        addToCart(searchResults[index]);
    }
});

const cartTable = document.getElementById('cartTable');
cartTable.addEventListener('click', (event) => {
    const target = event.target;
    if (target.dataset.action === 'remove') {
        const index = Number(target.dataset.index);
        cart.splice(index, 1);
        renderCart();
    }
});

document.getElementById('checkoutBtn').addEventListener('click', processSale);
document.getElementById('closeReceipt').addEventListener('click', closeReceipt);
document.getElementById('printReceipt').addEventListener('click', printReceipt);
document.getElementById('amountPaid').addEventListener('input', renderCart);

renderCart();
searchProducts();
