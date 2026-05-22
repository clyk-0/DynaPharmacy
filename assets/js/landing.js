const apiBase = '/DynaPharmacy/api';
let landingSettings = {};
let announcementItems = [];
let availabilityPage = 1;
let availabilityTotalPages = 1;
const availabilityPerPage = 10;
let selectedLandingBranchId = Number(new URLSearchParams(window.location.search).get('branch_id') || 0);

function fetchJson(url, options) {
    return fetch(url, options).then((res) => res.json());
}

function debounce(fn, delay) {
    let timer = null;
    return (...args) => {
        clearTimeout(timer);
        timer = setTimeout(() => fn(...args), delay);
    };
}

function revealOnLoad() {
    const items = document.querySelectorAll('.reveal');
    items.forEach((item, index) => {
        setTimeout(() => item.classList.add('is-visible'), 120 * index);
    });
}

function renderAnnouncements(items) {
    const grid = document.getElementById('announcementGrid');
    grid.innerHTML = '';
    const highlightCards = [];
    if (landingSettings.announcement_1_title && landingSettings.announcement_1_body) {
        highlightCards.push({
            title: landingSettings.announcement_1_title,
            body: landingSettings.announcement_1_body,
            published_at: 'Featured'
        });
    }
    if (landingSettings.announcement_2_title && landingSettings.announcement_2_body) {
        highlightCards.push({
            title: landingSettings.announcement_2_title,
            body: landingSettings.announcement_2_body,
            published_at: 'Featured'
        });
    }
    const combined = [...highlightCards, ...items];
    if (!combined.length) {
        grid.innerHTML = '<div class="announcement-card"><h4>No announcements</h4><p>Check back soon for updates.</p></div>';
        return;
    }
    combined.forEach((item) => {
        const card = document.createElement('div');
        card.className = 'announcement-card';
        card.innerHTML = `<h4>${item.title}</h4><p>${item.body}</p><small>${item.published_at}</small>`;
        grid.appendChild(card);
    });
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

function renderAvailabilityPagination(data, rows) {
    const apiTotal = Number(data.total);
    const total = Number.isFinite(apiTotal) ? apiTotal : rows.length;
    const page = Number(data.page || 1);
    const perPage = Number(data.per_page || availabilityPerPage);
    availabilityPage = page;
    availabilityTotalPages = Math.max(1, Number(data.total_pages || Math.ceil(total / perPage) || 1));

    const summary = document.getElementById('availabilityPageSummary');
    const prev = document.getElementById('availabilityPrev');
    const next = document.getElementById('availabilityNext');
    const buttons = document.getElementById('availabilityPageButtons');
    const start = total ? ((page - 1) * perPage) + 1 : 0;
    const end = Math.min(page * perPage, total);

    summary.textContent = total ? `${start}-${end} of ${total}` : '0 results';
    prev.disabled = page <= 1;
    next.disabled = page >= availabilityTotalPages;
    buttons.innerHTML = '';

    getVisiblePageNumbers(page, availabilityTotalPages).forEach((pageNumber) => {
        const button = document.createElement('button');
        button.type = 'button';
        button.className = pageNumber === page ? 'page-button active' : 'page-button';
        button.textContent = pageNumber;
        button.setAttribute('aria-label', `Go to page ${pageNumber}`);
        if (pageNumber === page) {
            button.setAttribute('aria-current', 'page');
        }
        button.addEventListener('click', () => {
            if (availabilityPage !== pageNumber) {
                availabilityPage = pageNumber;
                searchAvailability();
            }
        });
        buttons.appendChild(button);
    });
}

function renderAvailability(rows) {
    const tbody = document.getElementById('availabilityResults');
    tbody.innerHTML = '';
    if (!rows.length) {
        tbody.innerHTML = '<tr><td colspan="7" class="empty">No matching products.</td></tr>';
        return;
    }
    rows.forEach((row) => {
        const tr = document.createElement('tr');
        tr.innerHTML = `
            <td>${escapeHtml(row.product_name)}</td>
            <td>${escapeHtml(row.category)}</td>
            <td>${escapeHtml(row.batch_number)}</td>
            <td>${escapeHtml(row.expiry_date)}</td>
            <td>${escapeHtml(row.qty_on_hand)}</td>
            <td>${escapeHtml(row.branch_name)}</td>
            <td>${escapeHtml(row.status)}</td>
        `;
        tbody.appendChild(tr);
    });
}

function loadSnapshot() {
    fetchJson(`${apiBase}/public_snapshot.php`).then((data) => {
        document.getElementById('branchCount').textContent = data.branches;
        document.getElementById('productCount').textContent = data.products;
        document.getElementById('lowStockCount').textContent = data.low_stock;
    });
}

function loadBranches() {
    fetchJson(`${apiBase}/public_branches.php`).then((data) => {
        const select = document.getElementById('branchSelect');
        data.branches.forEach((branch) => {
            const option = document.createElement('option');
            option.value = branch.id;
            option.textContent = branch.name;
            select.appendChild(option);
        });
        if (selectedLandingBranchId > 0) {
            select.value = String(selectedLandingBranchId);
        }
    });
}

function loadAnnouncements() {
    fetchJson(`${apiBase}/public_content.php`).then((data) => {
        announcementItems = data.items || [];
        renderAnnouncements(announcementItems);
    });
}

function applyLandingSettings() {
    const storeName = landingSettings.store_name || 'Dynamic Pharmacy';

    if (landingSettings.logo_url) {
        const logo = document.getElementById('brandLogo');
        const mark = document.getElementById('brandMark');
        logo.src = landingSettings.logo_url;
        logo.style.display = 'block';
        mark.style.display = 'none';
    }
    document.getElementById('brandName').textContent = storeName;
    document.getElementById('brandSubtitle').textContent = landingSettings.header_subtitle || 'Inventory and Availability System';
    document.getElementById('footerName').textContent = storeName;
    document.title = `${storeName} Inventory and Availability`;
    if (landingSettings.hero_title) {
        document.getElementById('heroTitle').textContent = landingSettings.hero_title;
    }
    if (landingSettings.hero_subtitle) {
        document.getElementById('heroSubtitle').textContent = landingSettings.hero_subtitle;
    }
    if (landingSettings.hero_tagline) {
        document.getElementById('heroTagline').textContent = landingSettings.hero_tagline;
    }
    if (landingSettings.contact_phone) {
        document.getElementById('contactPhone').textContent = landingSettings.contact_phone;
    }
    if (landingSettings.contact_email) {
        document.getElementById('contactEmail').textContent = landingSettings.contact_email;
    }
    if (landingSettings.contact_address) {
        document.getElementById('contactAddress').textContent = landingSettings.contact_address;
    }
    if (landingSettings.store_hours) {
        document.getElementById('storeHours').textContent = landingSettings.store_hours;
    }
    renderAnnouncements(announcementItems);
}

function applyTheme(theme) {
    const root = document.documentElement;
    const map = {
        accent: '--accent',
        accent_warm: '--accent-2',
        button_text: '--button-text',
        accent_soft: '--panel-2',
        secondary_surface: '--panel-2',
        card_surface: '--panel',
        background_paper: '--bg',
        text_ink: '--text',
        muted_text: '--muted',
        border_color: '--border'
    };
    Object.entries(map).forEach(([key, cssVar]) => {
        if (theme[key]) {
            root.style.setProperty(cssVar, theme[key]);
        }
    });
}

function loadSettings() {
    const query = new URLSearchParams({ branch_id: String(selectedLandingBranchId) });
    fetchJson(`${apiBase}/public_settings.php?${query.toString()}`).then((data) => {
        landingSettings = data.landing || {};
        applyTheme(data.theme || {});
        applyLandingSettings();
    });
}

function searchAvailability() {
    const query = document.getElementById('searchQuery').value.trim();
    const branchId = document.getElementById('branchSelect').value;
    fetchJson(`${apiBase}/availability_search.php`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
            query,
            branch_id: branchId,
            page: availabilityPage,
            per_page: availabilityPerPage
        })
    }).then((data) => {
        const rows = data.rows || [];
        renderAvailability(rows);
        renderAvailabilityPagination(data, rows);
    });
}

const debouncedSearch = debounce(searchAvailability, 400);
document.getElementById('searchBtn').addEventListener('click', searchAvailability);
document.getElementById('searchQuery').addEventListener('input', () => {
    availabilityPage = 1;
    debouncedSearch();
});
document.getElementById('branchSelect').addEventListener('change', () => {
    availabilityPage = 1;
    selectedLandingBranchId = Number(document.getElementById('branchSelect').value || 0);
    loadSettings();
    debouncedSearch();
});
document.getElementById('availabilityPrev').addEventListener('click', () => {
    if (availabilityPage > 1) {
        availabilityPage -= 1;
        searchAvailability();
    }
});
document.getElementById('availabilityNext').addEventListener('click', () => {
    if (availabilityPage < availabilityTotalPages) {
        availabilityPage += 1;
        searchAvailability();
    }
});

revealOnLoad();
loadSnapshot();
loadBranches();
loadAnnouncements();
loadSettings();
searchAvailability();
