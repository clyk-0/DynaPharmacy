const apiBase = '/DynaPharmacy/api';

function fetchJson(url) {
    return fetch(url).then((res) => res.json());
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

function renderTrend(container, series) {
    container.innerHTML = '';
    const max = Math.max(...series.map((item) => item.total), 1);
    series.forEach((item) => {
        const bar = document.createElement('div');
        const products = item.products || [];
        const productsHtml = products.length
            ? products.map((product) => `
                <div>
                    <span>${escapeHtml(product.name)}</span>
                    <strong>x${escapeHtml(product.qty)}</strong>
                </div>
            `).join('')
            : '<p>No products sold.</p>';
        bar.className = 'dashboard-trend-bar';
        bar.style.height = `${Math.round((item.total / max) * 140) + 10}px`;
        bar.innerHTML = `
            <div class="trend-tooltip">
                <strong>${escapeHtml(item.label)}</strong>
                <small>Sales: ${Number(item.total || 0).toFixed(2)}</small>
                ${productsHtml}
            </div>
        `;
        container.appendChild(bar);
    });
}

function renderProductTypes(rows) {
    const tbody = document.getElementById('productTypesTable');
    const pills = document.getElementById('productTypePills');
    tbody.innerHTML = '';
    pills.innerHTML = '';

    if (!rows.length) {
        tbody.innerHTML = '<tr><td colspan="4">No product types found.</td></tr>';
        return;
    }

    rows.slice(0, 4).forEach((row) => {
        const pill = document.createElement('span');
        pill.className = 'category-pill';
        pill.textContent = `${row.category}: ${row.product_count}`;
        pills.appendChild(pill);
    });

    rows.forEach((row) => {
        const tr = document.createElement('tr');
        tr.innerHTML = `
            <td>${escapeHtml(row.category)}</td>
            <td>${escapeHtml(row.product_count)}</td>
            <td>${escapeHtml(row.batch_count)}</td>
            <td>${escapeHtml(row.stock_qty)}</td>
        `;
        tbody.appendChild(tr);
    });
}

function renderLowStock(rows) {
    const tbody = document.getElementById('lowStockTable');
    tbody.innerHTML = '';
    if (!rows.length) {
        tbody.innerHTML = '<tr><td colspan="6">No low stock items.</td></tr>';
        return;
    }
    rows.forEach((row) => {
        const tr = document.createElement('tr');
        tr.innerHTML = `
            <td>${escapeHtml(row.product_name)}</td>
            <td>${escapeHtml(row.category || 'Uncategorized')}</td>
            <td>${escapeHtml(row.branch_name)}</td>
            <td>${escapeHtml(row.batch_number)}</td>
            <td>${escapeHtml(row.qty_on_hand)}</td>
            <td><span class="badge low">Low</span></td>
        `;
        tbody.appendChild(tr);
    });
}

function loadDashboard() {
    fetchJson(`${apiBase}/dashboard_stats.php`).then((data) => {
        document.getElementById('cardProducts').textContent = data.products;
        document.getElementById('cardBatches').textContent = data.batches;
        document.getElementById('cardLowStock').textContent = data.low_stock;
        document.getElementById('cardSales').textContent = data.sales_today;
        renderTrend(document.getElementById('trendChart'), data.sales_trend || []);
        renderProductTypes(data.product_categories || []);
    });

    fetchJson(`${apiBase}/low_stock.php`).then((data) => {
        renderLowStock(data.rows || []);
    });
}

loadDashboard();
setInterval(loadDashboard, 30000);
