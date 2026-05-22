<?php
require_once __DIR__ . '/partials.php';
require_login();
require_permission('inventory:read');
admin_header('Inventory Management', 'inventory');
?>
<div class="filter-bar">
    <input type="text" id="searchInput" placeholder="Search product or batch">
    <select id="branchFilter">
        <option value="0">All branches</option>
    </select>
    <select id="archiveFilter">
        <option value="0">Active only</option>
        <option value="1">Include archived</option>
        <option value="2">Archived only</option>
    </select>
    <select id="sortSelect">
        <option value="expiry_date">Expiry date</option>
        <option value="product_name">Product name</option>
        <option value="qty_on_hand">Quantity</option>
        <option value="branch_name">Branch</option>
    </select>
    <button class="btn btn-primary" id="addBtn">Add Item</button>
</div>

<div class="table-wrap">
    <table class="data-table">
        <thead>
            <tr>
                <th>Product</th>
                <th>Category</th>
                <th>Batch</th>
                <th>Expiry</th>
                <th>Qty</th>
                <th>Price</th>
                <th>Branch</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody id="inventoryTable">
            <tr><td colspan="9">Loading...</td></tr>
        </tbody>
    </table>
</div>

<div class="filter-bar" style="margin-top:16px;">
    <button class="btn btn-ghost" id="prevPage">Prev</button>
    <span id="pageLabel">Page 1</span>
    <button class="btn btn-ghost" id="nextPage">Next</button>
</div>

<div class="modal" id="inventoryModal">
    <div class="modal-card">
        <h3 id="modalTitle">Add Inventory</h3>
        <form id="inventoryForm">
            <?= csrf_field() ?>
            <input type="hidden" name="product_id" id="productId">
            <input type="hidden" name="batch_id" id="batchId">
            <label>Product Name
                <input type="text" name="name" id="productName" required>
            </label>
            <label>Generic Name
                <input type="text" name="generic_name" id="genericName">
            </label>
            <label>SKU
                <input type="text" name="sku" id="sku">
            </label>
            <label>Category
                <input type="text" name="category" id="category">
            </label>
            <label>Unit
                <input type="text" name="unit" id="unit" placeholder="tablet, bottle, box">
            </label>
            <label>Unit Price
                <input type="number" name="unit_price" id="unitPrice" min="0" step="0.01" required>
            </label>
            <label>Branch
                <select name="branch_id" id="branchId" required></select>
            </label>
            <label>Batch Number
                <input type="text" name="batch_number" id="batchNumber" required>
            </label>
            <label>Expiry Date
                <input type="date" name="expiry_date" id="expiryDate" required>
            </label>
            <label>Quantity On Hand
                <input type="number" name="qty_on_hand" id="qtyOnHand" min="0" required>
            </label>
            <label>Received Date
                <input type="date" name="received_at" id="receivedAt" required>
            </label>
            <div style="display:flex;gap:10px;">
                <button class="btn btn-primary" type="submit">Save</button>
                <button class="btn btn-ghost" type="button" id="closeModal">Cancel</button>
            </div>
        </form>
    </div>
</div>

<div class="modal" id="archiveModal">
    <div class="modal-card">
        <h3>Archive Batch</h3>
        <p style="color:var(--muted);margin:10px 0;">This will hide only this batch from inventory availability and POS while keeping historical data.</p>
        <div style="display:flex;gap:10px;">
            <button class="btn btn-danger" id="confirmArchive">Archive</button>
            <button class="btn btn-ghost" id="cancelArchive">Cancel</button>
        </div>
    </div>
</div>

<div class="modal" id="restoreModal">
    <div class="modal-card">
        <h3>Restore Batch</h3>
        <p style="color:var(--muted);margin:10px 0;">This will return this batch to active inventory lists and POS availability if it has stock.</p>
        <div style="display:flex;gap:10px;">
            <button class="btn btn-primary" id="confirmRestore">Restore</button>
            <button class="btn btn-ghost" id="cancelRestore">Cancel</button>
        </div>
    </div>
</div>

<script>
    window.CSRF_TOKEN = "<?= htmlspecialchars(csrf_token()) ?>";
</script>
<script src="/DynaPharmacy/assets/js/admin-inventory.js?v=20260511-3"></script>
<?php admin_footer(); ?>
