const apiBase = '/DynaPharmacy/api';
let currentPage = 1;
let currentRows = [];
let archiveUserId = null;
let auditPage = 1;

function fetchJson(url, options) {
    return fetch(url, options).then((res) => res.json());
}

function loadRoles() {
    fetchJson(`${apiBase}/roles_list.php`).then((data) => {
        const filter = document.getElementById('roleFilter');
        const select = document.getElementById('roleSelect');
        select.innerHTML = '';
        data.roles.forEach((role) => {
            const opt1 = document.createElement('option');
            opt1.value = role.id;
            opt1.textContent = role.label;
            filter.appendChild(opt1);
            const opt2 = document.createElement('option');
            opt2.value = role.id;
            opt2.textContent = role.label;
            select.appendChild(opt2);
        });
    });
}

function loadBranches() {
    fetchJson(`${apiBase}/branches.php`).then((data) => {
        const filter = document.getElementById('branchFilter');
        const select = document.getElementById('branchId');
        select.innerHTML = '<option value="0">Unassigned</option>';
        data.branches.forEach((branch) => {
            const opt1 = document.createElement('option');
            opt1.value = branch.id;
            opt1.textContent = branch.name;
            filter.appendChild(opt1);
            const opt2 = document.createElement('option');
            opt2.value = branch.id;
            opt2.textContent = branch.name;
            select.appendChild(opt2);
        });
    });
}

function renderRows(rows) {
    currentRows = rows;
    const tbody = document.getElementById('userTable');
    tbody.innerHTML = '';
    if (!rows.length) {
        tbody.innerHTML = '<tr><td colspan="6">No users found.</td></tr>';
        return;
    }
    rows.forEach((row, index) => {
        const roles = row.role_keys ? row.role_keys.split(',').join(', ') : 'None';
        const tr = document.createElement('tr');
        tr.innerHTML = `
            <td>${row.username}</td>
            <td>${row.full_name}</td>
            <td>${roles}</td>
            <td>${row.branch_name || 'Unassigned'}</td>
            <td>${row.status}</td>
            <td>
                <button class="btn btn-ghost" data-action="edit" data-index="${index}">Edit</button>
                <button class="btn btn-ghost" data-action="archive" data-id="${row.user_id}">Archive</button>
            </td>
        `;
        tbody.appendChild(tr);
    });
}

function loadUsers() {
    const search = document.getElementById('searchInput').value.trim();
    const roleId = document.getElementById('roleFilter').value;
    const status = document.getElementById('statusFilter').value;
    const branchId = document.getElementById('branchFilter').value;
    const showArchived = document.getElementById('archiveFilter').value;
    const sort = document.getElementById('sortSelect').value;
    const query = new URLSearchParams({
        search,
        role_id: roleId,
        status,
        branch_id: branchId,
        show_archived: showArchived,
        sort,
        dir: 'asc',
        page: String(currentPage)
    });
    fetchJson(`${apiBase}/users_list.php?${query.toString()}`).then((data) => {
        renderRows(data.rows || []);
        document.getElementById('pageLabel').textContent = `Page ${data.page || 1}`;
    });
}

function renderAudit(rows) {
    const tbody = document.getElementById('auditTable');
    tbody.innerHTML = '';
    if (!rows.length) {
        tbody.innerHTML = '<tr><td colspan="5">No audit logs found.</td></tr>';
        return;
    }
    rows.forEach((row) => {
        const tr = document.createElement('tr');
        tr.innerHTML = `
            <td>${row.created_at}</td>
            <td>${row.user_name || 'System'}</td>
            <td>${row.action}</td>
            <td>${row.entity}</td>
            <td>${row.details}</td>
        `;
        tbody.appendChild(tr);
    });
}

function loadAudit() {
    const search = document.getElementById('auditSearch').value.trim();
    const action = document.getElementById('auditAction').value;
    const query = new URLSearchParams({
        search,
        action,
        page: String(auditPage)
    });
    fetchJson(`${apiBase}/audit_list.php?${query.toString()}`).then((data) => {
        renderAudit(data.rows || []);
        document.getElementById('auditPage').textContent = `Page ${data.page || 1}`;
    });
}

function openModal(row) {
    document.getElementById('userModal').classList.add('active');
    document.getElementById('userModalTitle').textContent = row ? 'Edit User' : 'Add User';
    document.getElementById('userId').value = row ? row.user_id : '';
    document.getElementById('username').value = row ? row.username : '';
    document.getElementById('fullName').value = row ? row.full_name : '';
    document.getElementById('password').value = '';
    document.getElementById('branchId').value = row ? row.branch_id || '0' : '0';
    document.getElementById('userStatus').value = row ? row.status : 'active';

    const roleIds = row && row.role_ids ? row.role_ids.split(',') : [];
    const roleSelect = document.getElementById('roleSelect');
    Array.from(roleSelect.options).forEach((opt) => {
        opt.selected = roleIds.includes(opt.value);
    });
}

function closeModal() {
    document.getElementById('userModal').classList.remove('active');
}

function openArchive(userId) {
    archiveUserId = userId;
    document.getElementById('archiveModal').classList.add('active');
}

function closeArchive() {
    archiveUserId = null;
    document.getElementById('archiveModal').classList.remove('active');
}

function saveUser(event) {
    event.preventDefault();
    const form = event.target;
    const roles = Array.from(form.roles.options)
        .filter((opt) => opt.selected)
        .map((opt) => Number(opt.value));

    const payload = {
        csrf_token: window.CSRF_TOKEN,
        user_id: form.user_id.value,
        username: form.username.value,
        full_name: form.full_name.value,
        password: form.password.value,
        branch_id: form.branch_id.value,
        status: form.status.value,
        roles
    };

    fetchJson(`${apiBase}/users_save.php`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload)
    }).then((data) => {
        if (data.ok) {
            closeModal();
            loadUsers();
        } else {
            window.showAppMessage(data.message || 'Unable to save user.', 'Save Failed');
        }
    });
}

function archiveUser() {
    if (!archiveUserId) {
        return;
    }
    fetchJson(`${apiBase}/users_archive.php`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ csrf_token: window.CSRF_TOKEN, user_id: archiveUserId })
    }).then((data) => {
        if (data.ok) {
            closeArchive();
            loadUsers();
        } else {
            window.showAppMessage(data.message || 'Unable to archive user.', 'Archive Failed');
        }
    });
}

document.getElementById('addUser').addEventListener('click', () => openModal(null));
document.getElementById('closeUserModal').addEventListener('click', closeModal);
document.getElementById('userForm').addEventListener('submit', saveUser);
document.getElementById('cancelArchive').addEventListener('click', closeArchive);
document.getElementById('confirmArchive').addEventListener('click', archiveUser);
document.getElementById('prevPage').addEventListener('click', () => {
    if (currentPage > 1) {
        currentPage -= 1;
        loadUsers();
    }
});
document.getElementById('nextPage').addEventListener('click', () => {
    currentPage += 1;
    loadUsers();
});

['searchInput', 'roleFilter', 'statusFilter', 'branchFilter', 'archiveFilter', 'sortSelect'].forEach((id) => {
    document.getElementById(id).addEventListener('change', () => {
        currentPage = 1;
        loadUsers();
    });
});

document.getElementById('searchInput').addEventListener('input', () => {
    currentPage = 1;
    loadUsers();
});

document.getElementById('auditSearch').addEventListener('input', () => {
    auditPage = 1;
    loadAudit();
});
document.getElementById('auditAction').addEventListener('change', () => {
    auditPage = 1;
    loadAudit();
});
document.getElementById('auditRefresh').addEventListener('click', loadAudit);
document.getElementById('auditPrev').addEventListener('click', () => {
    if (auditPage > 1) {
        auditPage -= 1;
        loadAudit();
    }
});
document.getElementById('auditNext').addEventListener('click', () => {
    auditPage += 1;
    loadAudit();
});

document.getElementById('userTable').addEventListener('click', (event) => {
    const target = event.target;
    if (target.dataset.action === 'edit') {
        const index = Number(target.dataset.index);
        openModal(currentRows[index]);
    }
    if (target.dataset.action === 'archive') {
        openArchive(target.dataset.id);
    }
});

loadRoles();
loadBranches();
loadUsers();
loadAudit();
