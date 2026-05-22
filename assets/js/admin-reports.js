const apiBase = '/DynaPharmacy/api';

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

function formatMoney(value) {
    const number = Number(value || 0);
    return number.toLocaleString(undefined, {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2
    });
}

function todayIso() {
    return new Date().toISOString().slice(0, 10);
}

function setInitialFilters() {
    const today = new Date();
    document.getElementById('yearFilter').value = String(today.getFullYear());
    document.getElementById('toDate').value = todayIso();
    today.setDate(today.getDate() - 30);
    document.getElementById('fromDate').value = today.toISOString().slice(0, 10);
    updateFilterState();
}

function updateFilterState() {
    const period = document.getElementById('periodFilter').value;
    const isCustom = period === 'custom';
    const isYear = period === 'year';
    document.getElementById('fromDate').disabled = !isCustom;
    document.getElementById('toDate').disabled = !isCustom;
    document.getElementById('yearFilter').disabled = !isYear;
}

function loadBranches() {
    fetchJson(`${apiBase}/branches.php`).then((data) => {
        const select = document.getElementById('branchFilter');
        data.branches.forEach((branch) => {
            const opt = document.createElement('option');
            opt.value = branch.id;
            opt.textContent = branch.name;
            select.appendChild(opt);
        });
    });
}

function renderTopProducts(rows) {
    const tbody = document.getElementById('topProducts');
    tbody.innerHTML = '';
    if (!rows.length) {
        tbody.innerHTML = '<tr><td colspan="3">No data.</td></tr>';
        return;
    }
    rows.forEach((row) => {
        const tr = document.createElement('tr');
        tr.innerHTML = `
            <td>${escapeHtml(row.product_name)}</td>
            <td>${escapeHtml(row.qty_sold)}</td>
            <td>${formatMoney(row.total_amount)}</td>
        `;
        tbody.appendChild(tr);
    });
}

function renderBoomingProducts(rows) {
    const tbody = document.getElementById('boomingProducts');
    tbody.innerHTML = '';
    if (!rows.length) {
        tbody.innerHTML = '<tr><td colspan="5">No booming sales yet.</td></tr>';
        return;
    }
    rows.forEach((row) => {
        const growth = Number(row.growth_percent || 0);
        const badgeClass = growth > 0 ? 'trend-badge' : 'trend-badge flat';
        const label = growth > 0 ? `${row.label} +${growth}%` : `${row.label} ${growth}%`;
        const tr = document.createElement('tr');
        tr.innerHTML = `
            <td>${escapeHtml(row.product_name)}</td>
            <td>${escapeHtml(row.qty_sold)}</td>
            <td>${formatMoney(row.total_amount)}</td>
            <td>${formatMoney(row.previous_amount)}</td>
            <td><span class="${badgeClass}">${escapeHtml(label)}</span></td>
        `;
        tbody.appendChild(tr);
    });
}

function renderYearlySummary(rows) {
    const tbody = document.getElementById('yearlySummary');
    tbody.innerHTML = '';
    if (!rows.length) {
        tbody.innerHTML = '<tr><td colspan="3">No sales summary.</td></tr>';
        return;
    }
    rows.forEach((row) => {
        const tr = document.createElement('tr');
        tr.innerHTML = `
            <td>${escapeHtml(row.label)}</td>
            <td>${formatMoney(row.total)}</td>
            <td>${escapeHtml(row.transactions)}</td>
        `;
        tbody.appendChild(tr);
    });
}

function renderTrend(rows) {
    const chart = document.getElementById('salesTrendChart');
    chart.innerHTML = '';
    if (!rows.length) {
        chart.innerHTML = '<p style="color:var(--muted);">No trend data.</p>';
        return;
    }

    const maxValue = Math.max(...rows.map((row) => Number(row.total || 0)), 1);
    rows.forEach((row) => {
        const total = Number(row.total || 0);
        const height = Math.max(4, Math.round((total / maxValue) * 170));
        const item = document.createElement('div');
        item.className = 'trend-bar';
        item.title = `${row.label}: ${formatMoney(total)}`;
        item.innerHTML = `
            <div class="trend-bar-fill" style="height:${height}px;"></div>
            <div class="trend-bar-label">${escapeHtml(row.label)}</div>
        `;
        chart.appendChild(item);
    });
}

function applyAvailableYears(years) {
    if (!years || !years.length) {
        return;
    }
    const current = document.getElementById('yearFilter').value;
    if (!current) {
        document.getElementById('yearFilter').value = String(years[0]);
    }
}

function runReport() {
    const period = document.getElementById('periodFilter').value;
    const payload = {
        csrf_token: window.CSRF_TOKEN,
        period,
        year: document.getElementById('yearFilter').value,
        from_date: document.getElementById('fromDate').value,
        to_date: document.getElementById('toDate').value,
        branch_id: document.getElementById('branchFilter').value
    };
    fetchJson(`${apiBase}/report_summary.php`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload)
    }).then((data) => {
        if (!data.ok) {
            window.showAppMessage(data.message || 'Unable to generate report.', 'Report Failed');
            return;
        }
        document.getElementById('sumSales').textContent = data.total_sales;
        document.getElementById('sumTransactions').textContent = data.transactions;
        document.getElementById('sumTopProduct').textContent = data.top_product;
        document.getElementById('sumExpired').textContent = data.expired_items;
        document.getElementById('trendRange').textContent = `${data.from_date} to ${data.to_date}`;
        document.getElementById('trendPeak').textContent = `Peak: ${data.peak_label} (${data.peak_amount})`;
        document.getElementById('periodSummaryTitle').textContent = data.period === 'year' ? 'Yearly Summary' : 'Period Summary';
        renderTrend(data.sales_trend || []);
        renderYearlySummary(data.yearly_summary || []);
        renderBoomingProducts(data.booming_products || []);
        renderTopProducts(data.top_products || []);
        applyAvailableYears(data.available_years || []);
    });
}

document.getElementById('periodFilter').addEventListener('change', () => {
    updateFilterState();
    runReport();
});
document.getElementById('yearFilter').addEventListener('change', runReport);
document.getElementById('branchFilter').addEventListener('change', runReport);
document.getElementById('runReport').addEventListener('click', runReport);
document.getElementById('printReport').addEventListener('click', () => window.print());

setInitialFilters();
loadBranches();
runReport();
