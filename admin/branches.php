<?php
require_once __DIR__ . '/partials.php';
require_login();
require_permission('branches:manage');
admin_header('Branch Management', 'branches');
?>
<div class="filter-bar">
    <input type="text" id="searchInput" placeholder="Search name or location">
    <select id="statusFilter">
        <option value="all">All status</option>
        <option value="active">Active</option>
        <option value="inactive">Inactive</option>
        <option value="archived">Archived</option>
    </select>
    <select id="archiveFilter">
        <option value="0">Active only</option>
        <option value="1">Include archived</option>
    </select>
    <select id="sortSelect">
        <option value="name">Name</option>
        <option value="status">Status</option>
        <option value="created_at">Created</option>
    </select>
    <button class="btn btn-primary" id="addBranch">Add Branch</button>
</div>

<div class="table-wrap">
    <table class="data-table">
        <thead>
            <tr>
                <th>Name</th>
                <th>Location</th>
                <th>Contact</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody id="branchTable">
            <tr><td colspan="5">Loading...</td></tr>
        </tbody>
    </table>
</div>

<div class="filter-bar" style="margin-top:16px;">
    <button class="btn btn-ghost" id="prevPage">Prev</button>
    <span id="pageLabel">Page 1</span>
    <button class="btn btn-ghost" id="nextPage">Next</button>
</div>

<div class="modal" id="branchModal">
    <div class="modal-card">
        <h3 id="branchModalTitle">Add Branch</h3>
        <form id="branchForm">
            <?= csrf_field() ?>
            <input type="hidden" name="branch_id" id="branchId">
            <label>Branch Name
                <input type="text" name="name" id="branchName" required>
            </label>
            <label>Location
                <input type="text" name="location" id="branchLocation" required>
            </label>
            <label>Contact
                <input type="text" name="contact" id="branchContact" required>
            </label>
            <label>Status
                <select name="status" id="branchStatus">
                    <option value="active">Active</option>
                    <option value="inactive">Inactive</option>
                    <option value="archived">Archived</option>
                </select>
            </label>
            <div style="display:flex;gap:10px;">
                <button class="btn btn-primary" type="submit">Save</button>
                <button class="btn btn-ghost" type="button" id="closeBranchModal">Cancel</button>
            </div>
        </form>
    </div>
</div>

<div class="modal" id="archiveModal">
    <div class="modal-card">
        <h3>Archive Branch</h3>
        <p style="color:var(--muted);margin:10px 0;">This will soft delete the branch and keep historical data.</p>
        <div style="display:flex;gap:10px;">
            <button class="btn btn-danger" id="confirmArchive">Archive</button>
            <button class="btn btn-ghost" id="cancelArchive">Cancel</button>
        </div>
    </div>
</div>

<script>
    window.CSRF_TOKEN = "<?= htmlspecialchars(csrf_token()) ?>";
</script>
<script src="/DynaPharmacy/assets/js/admin-branches.js"></script>
<?php admin_footer(); ?>
