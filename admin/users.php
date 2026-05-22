<?php
require_once __DIR__ . '/partials.php';
require_login();
require_permission('users:manage');
admin_header('User Management', 'users');
?>
<div class="filter-bar">
    <input type="text" id="searchInput" placeholder="Search username or full name">
    <select id="roleFilter">
        <option value="0">All roles</option>
    </select>
    <select id="statusFilter">
        <option value="all">All status</option>
        <option value="active">Active</option>
        <option value="inactive">Inactive</option>
        <option value="archived">Archived</option>
    </select>
    <select id="branchFilter">
        <option value="0">All branches</option>
    </select>
    <select id="archiveFilter">
        <option value="0">Active only</option>
        <option value="1">Include archived</option>
    </select>
    <select id="sortSelect">
        <option value="full_name">Full name</option>
        <option value="username">Username</option>
        <option value="status">Status</option>
        <option value="branch_name">Branch</option>
    </select>
    <button class="btn btn-primary" id="addUser">Add User</button>
</div>

<div class="table-wrap">
    <table class="data-table">
        <thead>
            <tr>
                <th>Username</th>
                <th>Full Name</th>
                <th>Roles</th>
                <th>Branch</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody id="userTable">
            <tr><td colspan="6">Loading...</td></tr>
        </tbody>
    </table>
</div>

<div class="filter-bar" style="margin-top:16px;">
    <button class="btn btn-ghost" id="prevPage">Prev</button>
    <span id="pageLabel">Page 1</span>
    <button class="btn btn-ghost" id="nextPage">Next</button>
</div>

<div class="section-card" style="margin-top:24px;">
    <h2>Audit Log</h2>
    <div class="filter-bar">
        <input type="text" id="auditSearch" placeholder="Search user, action, or entity">
        <select id="auditAction">
            <option value="all">All actions</option>
            <option value="create">create</option>
            <option value="update">update</option>
            <option value="archive">archive</option>
            <option value="sale">sale</option>
        </select>
        <button class="btn btn-primary" id="auditRefresh">Refresh</button>
    </div>
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>User</th>
                    <th>Action</th>
                    <th>Entity</th>
                    <th>Details</th>
                </tr>
            </thead>
            <tbody id="auditTable">
                <tr><td colspan="5">Loading...</td></tr>
            </tbody>
        </table>
    </div>
    <div class="filter-bar" style="margin-top:16px;">
        <button class="btn btn-ghost" id="auditPrev">Prev</button>
        <span id="auditPage">Page 1</span>
        <button class="btn btn-ghost" id="auditNext">Next</button>
    </div>
</div>

<div class="modal" id="userModal">
    <div class="modal-card">
        <h3 id="userModalTitle">Add User</h3>
        <form id="userForm">
            <?= csrf_field() ?>
            <input type="hidden" name="user_id" id="userId">
            <label>Username
                <input type="text" name="username" id="username" required>
            </label>
            <label>Full Name
                <input type="text" name="full_name" id="fullName" required>
            </label>
            <label>Password
                <input type="password" name="password" id="password" placeholder="Leave blank to keep">
            </label>
            <label>Branch
                <select name="branch_id" id="branchId"></select>
            </label>
            <label>Roles
                <select name="roles" id="roleSelect" class="multi-select" multiple></select>
            </label>
            <label>Status
                <select name="status" id="userStatus">
                    <option value="active">Active</option>
                    <option value="inactive">Inactive</option>
                    <option value="archived">Archived</option>
                </select>
            </label>
            <div style="display:flex;gap:10px;">
                <button class="btn btn-primary" type="submit">Save</button>
                <button class="btn btn-ghost" type="button" id="closeUserModal">Cancel</button>
            </div>
        </form>
    </div>
</div>

<div class="modal" id="archiveModal">
    <div class="modal-card">
        <h3>Archive User</h3>
        <p style="color:var(--muted);margin:10px 0;">This will soft delete the user and keep audit history.</p>
        <div style="display:flex;gap:10px;">
            <button class="btn btn-danger" id="confirmArchive">Archive</button>
            <button class="btn btn-ghost" id="cancelArchive">Cancel</button>
        </div>
    </div>
</div>

<script>
    window.CSRF_TOKEN = "<?= htmlspecialchars(csrf_token()) ?>";
</script>
<script src="/DynaPharmacy/assets/js/admin-users.js"></script>
<?php admin_footer(); ?>
