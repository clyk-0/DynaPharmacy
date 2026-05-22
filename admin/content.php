<?php
require_once __DIR__ . '/partials.php';
require_login();
require_permission('content:manage');
admin_header('Landing Page Content', 'content');
?>
<div class="section-card">
    <h2>Landing Page Content</h2>
    <div class="filter-bar">
        <select id="landingBranchScope">
            <option value="0">Global default - all branches</option>
        </select>
    </div>
    <form id="landingSettingsForm" class="content-grid">
        <div>
            <label>Store Name
                <input type="text" id="storeName" placeholder="Dynamic Pharmacy">
            </label>
            <label>Header Subtitle
                <input type="text" id="headerSubtitle" placeholder="Inventory and Availability System">
            </label>
            <label>Logo URL
                <input type="text" id="logoUrl" placeholder="https://example.com/logo.png">
            </label>
            <label>Upload Logo
                <input type="file" id="logoUpload" accept="image/*">
            </label>
            <button class="btn btn-ghost" type="button" id="uploadLogoBtn">Upload Logo</button>
            <div class="logo-preview">
                <img id="logoPreview" alt="Logo preview" />
                <small id="logoHint">Preview loaded</small>
            </div>

            <label>Hero Title
                <input type="text" id="heroTitle">
            </label>
            <label>Hero Subtitle
                <input type="text" id="heroSubtitle">
            </label>
            <label>Hero Tagline
                <input type="text" id="heroTagline">
            </label>

            <label>Announcement 1 Title
                <input type="text" id="announcementOneTitle">
            </label>
            <label>Announcement 1 Message
                <input type="text" id="announcementOneBody">
            </label>
            <label>Announcement 2 Title
                <input type="text" id="announcementTwoTitle">
            </label>
            <label>Announcement 2 Message
                <input type="text" id="announcementTwoBody">
            </label>
        </div>
        <div>
            <label>Contact Phone
                <input type="text" id="contactPhone">
            </label>
            <label>Contact Email
                <input type="email" id="contactEmail">
            </label>
            <label>Contact Address
                <input type="text" id="contactAddress">
            </label>
            <label>Store Hours
                <input type="text" id="storeHours">
            </label>
        </div>
        <div class="content-actions">
            <button class="btn btn-primary" type="submit">Save Landing Content</button>
        </div>
    </form>
</div>

<div class="section-card">
    <h2>Theme Editor</h2>
    <div class="theme-pills">
        <button class="theme-pill" type="button" data-theme="coastal">Coastal Mint</button>
        <button class="theme-pill" type="button" data-theme="sunrise">Sunrise Clinic</button>
        <button class="theme-pill" type="button" data-theme="midnight">Midnight Herb</button>
    </div>
    <form id="themeForm" class="theme-editor">
        <div class="theme-grid">
            <label class="theme-control">Accent
                <span>
                    <input type="color" id="themeAccent">
                    <input type="text" id="themeAccentHex" maxlength="7">
                </span>
            </label>
            <label class="theme-control">Accent Warm
                <span>
                    <input type="color" id="themeAccentWarm">
                    <input type="text" id="themeAccentWarmHex" maxlength="7">
                </span>
            </label>
            <label class="theme-control">Accent Soft
                <span>
                    <input type="color" id="themeAccentSoft">
                    <input type="text" id="themeAccentSoftHex" maxlength="7">
                </span>
            </label>
            <label class="theme-control">Button Text
                <span>
                    <input type="color" id="themeButtonText">
                    <input type="text" id="themeButtonTextHex" maxlength="7">
                </span>
            </label>
            <label class="theme-control">Text
                <span>
                    <input type="color" id="themeTextInk">
                    <input type="text" id="themeTextInkHex" maxlength="7">
                </span>
            </label>
            <label class="theme-control">Muted Text
                <span>
                    <input type="color" id="themeMutedText">
                    <input type="text" id="themeMutedTextHex" maxlength="7">
                </span>
            </label>
            <label class="theme-control">Background
                <span>
                    <input type="color" id="themeBackground">
                    <input type="text" id="themeBackgroundHex" maxlength="7">
                </span>
            </label>
            <label class="theme-control">Card Surface
                <span>
                    <input type="color" id="themeCardSurface">
                    <input type="text" id="themeCardSurfaceHex" maxlength="7">
                </span>
            </label>
            <label class="theme-control">Secondary Surface
                <span>
                    <input type="color" id="themeSecondarySurface">
                    <input type="text" id="themeSecondarySurfaceHex" maxlength="7">
                </span>
            </label>
            <label class="theme-control">Border
                <span>
                    <input type="color" id="themeBorder">
                    <input type="text" id="themeBorderHex" maxlength="7">
                </span>
            </label>
            <label class="theme-control">Sidebar Background
                <span>
                    <input type="color" id="themeSidebarBg">
                    <input type="text" id="themeSidebarBgHex" maxlength="7">
                </span>
            </label>
            <label class="theme-control">Sidebar Text
                <span>
                    <input type="color" id="themeSidebarText">
                    <input type="text" id="themeSidebarTextHex" maxlength="7">
                </span>
            </label>
            <label class="theme-control">Success
                <span>
                    <input type="color" id="themeSuccess">
                    <input type="text" id="themeSuccessHex" maxlength="7">
                </span>
            </label>
            <label class="theme-control">Warning
                <span>
                    <input type="color" id="themeWarning">
                    <input type="text" id="themeWarningHex" maxlength="7">
                </span>
            </label>
            <label class="theme-control">Danger
                <span>
                    <input type="color" id="themeDanger">
                    <input type="text" id="themeDangerHex" maxlength="7">
                </span>
            </label>
        </div>
        <div class="theme-preview" id="themePreview">
            <div>
                <small>Preview</small>
                <strong>Inventory Card</strong>
                <p>Muted helper text and table details.</p>
            </div>
            <button class="btn btn-primary" type="button">Primary Action</button>
            <span class="badge ok">OK</span>
            <span class="badge low">Low</span>
        </div>
        <div class="content-actions">
            <button class="btn btn-primary" type="submit">Save Theme</button>
        </div>
    </form>
</div>

<div class="section-card">
    <h2>Announcements, Promos, and FAQs</h2>
    <div class="filter-bar">
        <select id="contentType">
            <option value="announcement">Announcements</option>
            <option value="promo">Promos</option>
            <option value="faq">FAQs</option>
        </select>
        <button class="btn btn-primary" id="addContent">Add Content</button>
    </div>

    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Title</th>
                    <th>Type</th>
                    <th>Status</th>
                    <th>Publish Date</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody id="contentTable">
                <tr><td colspan="5">Loading...</td></tr>
            </tbody>
        </table>
    </div>
</div>

<div class="modal" id="contentModal">
    <div class="modal-card">
        <h3 id="contentTitle">Add Content</h3>
        <form id="contentForm">
            <?= csrf_field() ?>
            <input type="hidden" name="content_id" id="contentId">
            <label>Type
                <select name="type" id="contentTypeSelect">
                    <option value="announcement">Announcement</option>
                    <option value="promo">Promo</option>
                    <option value="faq">FAQ</option>
                </select>
            </label>
            <label>Title
                <input type="text" name="title" id="contentTitleInput" required>
            </label>
            <label>Body
                <textarea name="body" id="contentBody" rows="5" required></textarea>
            </label>
            <label>Publish Date
                <input type="date" name="publish_date" id="publishDate" required>
            </label>
            <label>Status
                <select name="status" id="contentStatus">
                    <option value="draft">Draft</option>
                    <option value="published">Published</option>
                </select>
            </label>
            <div style="display:flex;gap:10px;">
                <button class="btn btn-primary" type="submit">Save</button>
                <button class="btn btn-ghost" type="button" id="closeContentModal">Cancel</button>
            </div>
        </form>
    </div>
</div>

<script>
    window.CSRF_TOKEN = "<?= htmlspecialchars(csrf_token()) ?>";
</script>
<script src="/DynaPharmacy/assets/js/admin-content.js?v=20260511-4"></script>
<?php admin_footer(); ?>
