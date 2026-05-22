const apiBase = '/DynaPharmacy/api';
let currentPage = 1;
let currentRows = [];
let archiveBranchId = null;

function fetchJson(url, options) {
    return fetch(url, options).then((res) => res.json());
}

function renderRows(rows) {
    currentRows = rows;
    const tbody = document.getElementById('branchTable');
    tbody.innerHTML = '';
    if (!rows.length) {
        tbody.innerHTML = '<tr><td colspan="5">No branches found.</td></tr>';
        return;
    }
    rows.forEach((row, index) => {
        const tr = document.createElement('tr');
        tr.innerHTML = `
            <td>${row.name}</td>
            <td>${row.location}</td>
            <td>${row.contact}</td>
            <td>${row.status}</td>
            <td>
                <button class="btn btn-ghost" data-action="edit" data-index="${index}">Edit</button>
                <button class="btn btn-ghost" data-action="archive" data-id="${row.branch_id}">Archive</button>
            </td>
        `;
        tbody.appendChild(tr);
    });
}

function loadBranches() {
    const search = document.getElementById('searchInput').value.trim();
    const status = document.getElementById('statusFilter').value;
    const showArchived = document.getElementById('archiveFilter').value;
    const sort = document.getElementById('sortSelect').value;
    const query = new URLSearchParams({
        search,
        status,
        show_archived: showArchived,
        sort,
        dir: 'asc',
        page: String(currentPage)
    });
    fetchJson(`${apiBase}/branches_manage_list.php?${query.toString()}`).then((data) => {
        renderRows(data.rows || []);
        document.getElementById('pageLabel').textContent = `Page ${data.page || 1}`;
    });
}

function openModal(row) {
    document.getElementById('branchModal').classList.add('active');
    document.getElementById('branchModalTitle').textContent = row ? 'Edit Branch' : 'Add Branch';
    document.getElementById('branchId').value = row ? row.branch_id : '';
    document.getElementById('branchName').value = row ? row.name : '';
    document.getElementById('branchLocation').value = row ? row.location : '';
    document.getElementById('branchContact').value = row ? row.contact : '';
    document.getElementById('branchStatus').value = row ? row.status : 'active';
}

function closeModal() {
    document.getElementById('branchModal').classList.remove('active');
}

function openArchive(branchId) {
    archiveBranchId = branchId;
    document.getElementById('archiveModal').classList.add('active');
}

function closeArchive() {
    archiveBranchId = null;
    document.getElementById('archiveModal').classList.remove('active');
}

function saveBranch(event) {
    event.preventDefault();
    const form = event.target;
    const payload = {
        csrf_token: window.CSRF_TOKEN,
        branch_id: form.branch_id.value,
        name: form.name.value,
        location: form.location.value,
        contact: form.contact.value,
        status: form.status.value
    };
    fetchJson(`${apiBase}/branches_save.php`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload)
    }).then((data) => {
        if (data.ok) {
            closeModal();
            loadBranches();
        } else {
            window.showAppMessage(data.message || 'Unable to save branch.', 'Save Failed');
        }
    });
}

function archiveBranch() {
    if (!archiveBranchId) {
        return;
    }
    fetchJson(`${apiBase}/branches_archive.php`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ csrf_token: window.CSRF_TOKEN, branch_id: archiveBranchId })
    }).then((data) => {
        if (data.ok) {
            closeArchive();
            loadBranches();
        } else {
            window.showAppMessage(data.message || 'Unable to archive branch.', 'Archive Failed');
        }
    });
}

document.getElementById('addBranch').addEventListener('click', () => openModal(null));
document.getElementById('closeBranchModal').addEventListener('click', closeModal);
document.getElementById('branchForm').addEventListener('submit', saveBranch);
document.getElementById('cancelArchive').addEventListener('click', closeArchive);
document.getElementById('confirmArchive').addEventListener('click', archiveBranch);
document.getElementById('prevPage').addEventListener('click', () => {
    if (currentPage > 1) {
        currentPage -= 1;
        loadBranches();
    }
});
document.getElementById('nextPage').addEventListener('click', () => {
    currentPage += 1;
    loadBranches();
});

['statusFilter', 'archiveFilter', 'sortSelect'].forEach((id) => {
    document.getElementById(id).addEventListener('change', () => {
        currentPage = 1;
        loadBranches();
    });
});

document.getElementById('searchInput').addEventListener('input', () => {
    currentPage = 1;
    loadBranches();
});

document.getElementById('branchTable').addEventListener('click', (event) => {
    const target = event.target;
    if (target.dataset.action === 'edit') {
        const index = Number(target.dataset.index);
        openModal(currentRows[index]);
    }
    if (target.dataset.action === 'archive') {
        openArchive(target.dataset.id);
    }
});

loadBranches();
