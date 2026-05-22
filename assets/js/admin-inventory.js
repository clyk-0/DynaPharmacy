const apiBase = '/DynaPharmacy/api';
let currentPage = 1;
let currentRows = [];
let archiveBatchId = null;
let restoreBatchId = null;

function fetchJson(url, options) {
    return fetch(url, options).then((res) => res.json());
}

function loadBranches() {
    fetchJson(`${apiBase}/branches.php`).then((data) => {
        const filter = document.getElementById('branchFilter');
        const modalSelect = document.getElementById('branchId');
        data.branches.forEach((branch) => {
            const opt1 = document.createElement('option');
            opt1.value = branch.id;
            opt1.textContent = branch.name;
            filter.appendChild(opt1);
            const opt2 = document.createElement('option');
            opt2.value = branch.id;
            opt2.textContent = branch.name;
            modalSelect.appendChild(opt2);
        });
    });
}

function renderRows(rows) {
    currentRows = rows;
    const tbody = document.getElementById('inventoryTable');
    tbody.innerHTML = '';
    if (!rows.length) {
        tbody.innerHTML = '<tr><td colspan="9">No records found.</td></tr>';
        return;
    }
    rows.forEach((row, index) => {
        const tr = document.createElement('tr');
        const isArchived = Boolean(row.archived_at) || Boolean(row.product_archived_at) || row.status === 'archived';
        const statusClass = isArchived ? 'archived' : (row.qty_on_hand <= row.reorder_level ? 'low' : 'ok');
        const statusLabel = isArchived ? 'Archived' : (row.qty_on_hand <= row.reorder_level ? 'Low' : 'OK');
        const archiveAction = isArchived
            ? `<button class="btn btn-ghost" data-action="restore" data-id="${row.batch_id}">Restore</button>`
            : `<button class="btn btn-ghost" data-action="archive" data-id="${row.batch_id}">Archive</button>`;
        tr.innerHTML = `
            <td>${row.product_name}</td>
            <td>${row.category || ''}</td>
            <td>${row.batch_number}</td>
            <td>${row.expiry_date}</td>
            <td>${row.qty_on_hand}</td>
            <td>${Number(row.unit_price || 0).toFixed(2)}</td>
            <td>${row.branch_name}</td>
            <td><span class="badge ${statusClass}">${statusLabel}</span></td>
            <td>
                <button class="btn btn-ghost" data-action="edit" data-index="${index}">Edit</button>
                ${archiveAction}
            </td>
        `;
        tbody.appendChild(tr);
    });
}

function loadInventory() {
    const search = document.getElementById('searchInput').value.trim();
    const branchId = document.getElementById('branchFilter').value;
    const showArchived = document.getElementById('archiveFilter').value;
    const sort = document.getElementById('sortSelect').value;
    const query = new URLSearchParams({
        search,
        branch_id: branchId,
        show_archived: showArchived,
        sort,
        dir: 'desc',
        page: String(currentPage)
    });
    fetchJson(`${apiBase}/inventory_list.php?${query.toString()}`).then((data) => {
        renderRows(data.rows || []);
        document.getElementById('pageLabel').textContent = `Page ${data.page || 1}`;
    });
}

function openModal(row) {
    document.getElementById('inventoryModal').classList.add('active');
    document.getElementById('modalTitle').textContent = row ? 'Edit Inventory' : 'Add Inventory';
    document.getElementById('productId').value = row ? row.product_id : '';
    document.getElementById('batchId').value = row ? row.batch_id : '';
    document.getElementById('productName').value = row ? row.product_name : '';
    document.getElementById('genericName').value = row ? row.generic_name : '';
    document.getElementById('sku').value = row ? row.sku : '';
    document.getElementById('category').value = row ? row.category : '';
    document.getElementById('unit').value = row ? row.unit : '';
    document.getElementById('unitPrice').value = row ? Number(row.unit_price || 0).toFixed(2) : '0.00';
    document.getElementById('branchId').value = row ? row.branch_id : '';
    document.getElementById('batchNumber').value = row ? row.batch_number : '';
    document.getElementById('expiryDate').value = row ? row.expiry_date_raw : '';
    document.getElementById('qtyOnHand').value = row ? row.qty_on_hand : '';
    document.getElementById('receivedAt').value = row ? row.received_at_raw : '';
}

function closeModal() {
    document.getElementById('inventoryModal').classList.remove('active');
}

function openArchive(batchId) {
    archiveBatchId = batchId;
    document.getElementById('archiveModal').classList.add('active');
}

function closeArchive() {
    archiveBatchId = null;
    document.getElementById('archiveModal').classList.remove('active');
}

function openRestore(batchId) {
    restoreBatchId = batchId;
    document.getElementById('restoreModal').classList.add('active');
}

function closeRestore() {
    restoreBatchId = null;
    document.getElementById('restoreModal').classList.remove('active');
}

function saveInventory(event) {
    event.preventDefault();
    const form = event.target;
    const data = {
        csrf_token: window.CSRF_TOKEN,
        product_id: form.product_id.value,
        batch_id: form.batch_id.value,
        name: form.name.value,
        generic_name: form.generic_name.value,
        sku: form.sku.value,
        category: form.category.value,
        unit: form.unit.value,
        unit_price: form.unit_price.value,
        branch_id: form.branch_id.value,
        batch_number: form.batch_number.value,
        expiry_date: form.expiry_date.value,
        qty_on_hand: form.qty_on_hand.value,
        received_at: form.received_at.value
    };
    fetchJson(`${apiBase}/inventory_save.php`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(data)
    }).then((result) => {
        if (result.ok) {
            closeModal();
            loadInventory();
        } else {
            window.showAppMessage(result.message || 'Unable to save.', 'Save Failed');
        }
    });
}

function archiveProduct() {
    if (!archiveBatchId) {
        return;
    }
    fetchJson(`${apiBase}/inventory_archive.php`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ csrf_token: window.CSRF_TOKEN, batch_id: archiveBatchId })
    }).then((result) => {
        if (result.ok) {
            closeArchive();
            loadInventory();
        } else {
            window.showAppMessage(result.message || 'Unable to archive.', 'Archive Failed');
        }
    });
}

function restoreProduct() {
    if (!restoreBatchId) {
        return;
    }
    fetchJson(`${apiBase}/inventory_restore.php`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ csrf_token: window.CSRF_TOKEN, batch_id: restoreBatchId })
    }).then((result) => {
        if (result.ok) {
            closeRestore();
            loadInventory();
        } else {
            window.showAppMessage(result.message || 'Unable to restore.', 'Restore Failed');
        }
    });
}

document.getElementById('addBtn').addEventListener('click', () => openModal(null));
document.getElementById('closeModal').addEventListener('click', closeModal);
document.getElementById('inventoryForm').addEventListener('submit', saveInventory);
document.getElementById('cancelArchive').addEventListener('click', closeArchive);
document.getElementById('confirmArchive').addEventListener('click', archiveProduct);
document.getElementById('cancelRestore').addEventListener('click', closeRestore);
document.getElementById('confirmRestore').addEventListener('click', restoreProduct);
document.getElementById('prevPage').addEventListener('click', () => {
    if (currentPage > 1) {
        currentPage -= 1;
        loadInventory();
    }
});
document.getElementById('nextPage').addEventListener('click', () => {
    currentPage += 1;
    loadInventory();
});

['branchFilter', 'archiveFilter', 'sortSelect'].forEach((id) => {
    document.getElementById(id).addEventListener('change', () => {
        currentPage = 1;
        loadInventory();
    });
});

document.getElementById('searchInput').addEventListener('input', () => {
    currentPage = 1;
    loadInventory();
});

const table = document.getElementById('inventoryTable');
table.addEventListener('click', (event) => {
    const target = event.target;
    if (target.dataset.action === 'edit') {
        const index = Number(target.dataset.index);
        openModal(currentRows[index]);
    }
    if (target.dataset.action === 'archive') {
        openArchive(target.dataset.id);
    }
    if (target.dataset.action === 'restore') {
        openRestore(target.dataset.id);
    }
});

loadBranches();
loadInventory();
