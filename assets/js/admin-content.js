const apiBase = '/DynaPharmacy/api';
let contentRows = [];
let landingBranchId = 0;

const themePresets = {
    coastal: {
        accent: '#14b8a6',
        accent_warm: '#22c55e',
        accent_soft: '#ccfbf1',
        button_text: '#ffffff',
        text_ink: '#0f172a',
        muted_text: '#475569',
        card_surface: '#ffffff',
        secondary_surface: '#e6fffb',
        background_paper: '#f0fdfa',
        border_color: '#99f6e4',
        sidebar_background: '#0f172a',
        sidebar_text: '#e2e8f0',
        success: '#16a34a',
        warning: '#d97706',
        danger: '#dc2626'
    },
    sunrise: {
        accent: '#f59e0b',
        accent_warm: '#f97316',
        accent_soft: '#fff7ed',
        button_text: '#111827',
        text_ink: '#1f2937',
        muted_text: '#6b7280',
        card_surface: '#ffffff',
        secondary_surface: '#ffedd5',
        background_paper: '#fffbeb',
        border_color: '#fed7aa',
        sidebar_background: '#1f2937',
        sidebar_text: '#f9fafb',
        success: '#22c55e',
        warning: '#f97316',
        danger: '#ef4444'
    },
    midnight: {
        accent: '#3b82f6',
        accent_warm: '#6366f1',
        accent_soft: '#e0f2fe',
        button_text: '#ffffff',
        text_ink: '#e2e8f0',
        muted_text: '#94a3b8',
        card_surface: '#1e293b',
        secondary_surface: '#273449',
        background_paper: '#0f172a',
        border_color: '#334155',
        sidebar_background: '#0f172a',
        sidebar_text: '#e2e8f0',
        success: '#22c55e',
        warning: '#f59e0b',
        danger: '#f43f5e'
    }
};

const themeFields = [
    ['accent', 'themeAccent', '#ff2d95'],
    ['accent_warm', 'themeAccentWarm', '#ff1744'],
    ['accent_soft', 'themeAccentSoft', '#272733'],
    ['button_text', 'themeButtonText', '#ffffff'],
    ['text_ink', 'themeTextInk', '#f4f4f7'],
    ['muted_text', 'themeMutedText', '#a9a9b6'],
    ['background_paper', 'themeBackground', '#111114'],
    ['card_surface', 'themeCardSurface', '#1d1d24'],
    ['secondary_surface', 'themeSecondarySurface', '#272733'],
    ['border_color', 'themeBorder', '#3a3a46'],
    ['sidebar_background', 'themeSidebarBg', '#1d1d24'],
    ['sidebar_text', 'themeSidebarText', '#f4f4f7'],
    ['success', 'themeSuccess', '#22c55e'],
    ['warning', 'themeWarning', '#f97316'],
    ['danger', 'themeDanger', '#ef4444']
];

function fetchJson(url, options) {
    return fetch(url, options).then((res) => res.json());
}

function normalizeHex(value, fallback) {
    const trimmed = String(value || '').trim();
    return /^#[0-9a-fA-F]{6}$/.test(trimmed) ? trimmed.toLowerCase() : fallback;
}

function getHexInputId(colorInputId) {
    return `${colorInputId}Hex`;
}

function setThemeField(colorInputId, value) {
    const color = document.getElementById(colorInputId);
    const hex = document.getElementById(getHexInputId(colorInputId));
    if (!color || !hex) {
        return;
    }
    color.value = value;
    hex.value = value;
}

function collectThemeSettings() {
    return themeFields.reduce((settings, [key, inputId, fallback]) => {
        settings[key] = normalizeHex(document.getElementById(inputId).value, fallback);
        return settings;
    }, {});
}

function applyThemePreview(settings = collectThemeSettings()) {
    const root = document.documentElement;
    const preview = document.getElementById('themePreview');
    const map = {
        accent: '--accent',
        accent_warm: '--accent-2',
        button_text: '--button-text',
        text_ink: '--text',
        muted_text: '--muted',
        background_paper: '--bg',
        card_surface: '--panel',
        secondary_surface: '--panel-2',
        border_color: '--border',
        sidebar_background: '--sidebar-bg',
        sidebar_text: '--sidebar-text',
        success: '--success',
        warning: '--warning',
        danger: '--danger'
    };

    Object.entries(map).forEach(([key, cssVar]) => {
        if (settings[key]) {
            root.style.setProperty(cssVar, settings[key]);
            if (preview) {
                preview.style.setProperty(cssVar, settings[key]);
            }
        }
    });
}

function renderRows(rows) {
    contentRows = rows;
    const tbody = document.getElementById('contentTable');
    tbody.innerHTML = '';
    if (!rows.length) {
        tbody.innerHTML = '<tr><td colspan="5">No content found.</td></tr>';
        return;
    }
    rows.forEach((row, index) => {
        const tr = document.createElement('tr');
        tr.innerHTML = `
            <td>${row.title}</td>
            <td>${row.type}</td>
            <td>${row.status}</td>
            <td>${row.publish_date}</td>
            <td><button class="btn btn-ghost" data-action="edit" data-index="${index}">Edit</button></td>
        `;
        tbody.appendChild(tr);
    });
}

function loadContent() {
    const type = document.getElementById('contentType').value;
    fetchJson(`${apiBase}/content_list.php?type=${encodeURIComponent(type)}`).then((data) => {
        renderRows(data.rows || []);
    });
}

function loadLandingBranches() {
    fetchJson(`${apiBase}/branches.php`).then((data) => {
        const select = document.getElementById('landingBranchScope');
        (data.branches || []).forEach((branch) => {
            const option = document.createElement('option');
            option.value = branch.id;
            option.textContent = branch.name;
            select.appendChild(option);
        });
    });
}

function openModal(row) {
    document.getElementById('contentModal').classList.add('active');
    document.getElementById('contentTitle').textContent = row ? 'Edit Content' : 'Add Content';
    document.getElementById('contentId').value = row ? row.id : '';
    document.getElementById('contentTypeSelect').value = row ? row.type : document.getElementById('contentType').value;
    document.getElementById('contentTitleInput').value = row ? row.title : '';
    document.getElementById('contentBody').value = row ? row.body : '';
    document.getElementById('publishDate').value = row ? row.publish_date_raw : '';
    document.getElementById('contentStatus').value = row ? row.status : 'draft';
}

function closeModal() {
    document.getElementById('contentModal').classList.remove('active');
}

function saveContent(event) {
    event.preventDefault();
    const form = event.target;
    const payload = {
        csrf_token: window.CSRF_TOKEN,
        content_id: form.content_id.value,
        type: form.type.value,
        title: form.title.value,
        body: form.body.value,
        publish_date: form.publish_date.value,
        status: form.status.value
    };
    fetchJson(`${apiBase}/content_save.php`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload)
    }).then((result) => {
        if (result.ok) {
            closeModal();
            loadContent();
        } else {
            window.showAppMessage(result.message || 'Unable to save.', 'Save Failed');
        }
    });
}

function setLogoPreview(url) {
    const img = document.getElementById('logoPreview');
    if (!url) {
        img.style.display = 'none';
        return;
    }
    img.src = url;
    img.style.display = 'block';
}

function loadSettings() {
    const query = new URLSearchParams({ branch_id: String(landingBranchId) });
    fetchJson(`${apiBase}/site_settings_get.php?${query.toString()}`).then((data) => {
        const landing = data.landing || {};
        const theme = data.theme || {};

        document.getElementById('storeName').value = landing.store_name || 'Dynamic Pharmacy';
        document.getElementById('headerSubtitle').value = landing.header_subtitle || 'Inventory and Availability System';
        document.getElementById('logoUrl').value = landing.logo_url || '';
        document.getElementById('contactPhone').value = landing.contact_phone || '';
        document.getElementById('contactEmail').value = landing.contact_email || '';
        document.getElementById('contactAddress').value = landing.contact_address || '';
        document.getElementById('storeHours').value = landing.store_hours || '';
        document.getElementById('heroTitle').value = landing.hero_title || '';
        document.getElementById('heroSubtitle').value = landing.hero_subtitle || '';
        document.getElementById('heroTagline').value = landing.hero_tagline || '';
        document.getElementById('announcementOneTitle').value = landing.announcement_1_title || '';
        document.getElementById('announcementOneBody').value = landing.announcement_1_body || '';
        document.getElementById('announcementTwoTitle').value = landing.announcement_2_title || '';
        document.getElementById('announcementTwoBody').value = landing.announcement_2_body || '';
        setLogoPreview(landing.logo_url || '');

        themeFields.forEach(([key, inputId, fallback]) => {
            setThemeField(inputId, normalizeHex(theme[key], fallback));
        });
        applyThemePreview();
    });
}

async function saveLandingSettings(event) {
    event.preventDefault();
    const confirmed = await window.showAppConfirm(
        landingBranchId > 0
            ? 'Save these changes only for the selected branch landing page?'
            : 'Save these changes as the global default landing page?',
        'Save Landing Content',
        'Save Changes'
    );
    if (!confirmed) {
        return;
    }

    const payload = {
        csrf_token: window.CSRF_TOKEN,
        setting_group: 'landing',
        branch_id: landingBranchId,
        settings: {
            store_name: document.getElementById('storeName').value.trim(),
            header_subtitle: document.getElementById('headerSubtitle').value.trim(),
            logo_url: document.getElementById('logoUrl').value.trim(),
            contact_phone: document.getElementById('contactPhone').value.trim(),
            contact_email: document.getElementById('contactEmail').value.trim(),
            contact_address: document.getElementById('contactAddress').value.trim(),
            store_hours: document.getElementById('storeHours').value.trim(),
            hero_title: document.getElementById('heroTitle').value.trim(),
            hero_subtitle: document.getElementById('heroSubtitle').value.trim(),
            hero_tagline: document.getElementById('heroTagline').value.trim(),
            announcement_1_title: document.getElementById('announcementOneTitle').value.trim(),
            announcement_1_body: document.getElementById('announcementOneBody').value.trim(),
            announcement_2_title: document.getElementById('announcementTwoTitle').value.trim(),
            announcement_2_body: document.getElementById('announcementTwoBody').value.trim()
        }
    };
    fetchJson(`${apiBase}/site_settings_save.php`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload)
    }).then((result) => {
        if (!result.ok) {
            window.showAppMessage(result.message || 'Unable to save landing settings.', 'Save Failed');
            return;
        }
        window.showAppMessage('Landing page content has been saved.', 'Saved');
    });
}

function saveThemeSettings(event) {
    event.preventDefault();
    const settings = collectThemeSettings();
    const payload = {
        csrf_token: window.CSRF_TOKEN,
        setting_group: 'theme',
        settings
    };
    fetchJson(`${apiBase}/site_settings_save.php`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload)
    }).then((result) => {
        if (!result.ok) {
            window.showAppMessage(result.message || 'Unable to save theme.', 'Save Failed');
            return;
        }
        applyThemePreview(settings);
        window.showAppMessage('Theme has been saved.', 'Saved');
    });
}

function uploadLogo() {
    const input = document.getElementById('logoUpload');
    if (!input.files.length) {
        window.showAppMessage('Choose a logo file first.', 'Upload Logo');
        return;
    }
    const formData = new FormData();
    formData.append('csrf_token', window.CSRF_TOKEN);
    formData.append('logo', input.files[0]);
    fetch(`${apiBase}/logo_upload.php`, {
        method: 'POST',
        body: formData
    }).then((res) => res.json()).then((data) => {
        if (!data.ok) {
            window.showAppMessage(data.message || 'Upload failed.', 'Upload Failed');
            return;
        }
        document.getElementById('logoUrl').value = data.url;
        setLogoPreview(data.url);
    });
}

function applyPreset(themeKey) {
    const preset = themePresets[themeKey];
    if (!preset) {
        return;
    }
    themeFields.forEach(([key, inputId, fallback]) => {
        setThemeField(inputId, normalizeHex(preset[key], fallback));
    });
    applyThemePreview();
}

document.getElementById('addContent').addEventListener('click', () => openModal(null));
document.getElementById('closeContentModal').addEventListener('click', closeModal);
document.getElementById('contentForm').addEventListener('submit', saveContent);
document.getElementById('contentType').addEventListener('change', loadContent);
document.getElementById('landingSettingsForm').addEventListener('submit', saveLandingSettings);
document.getElementById('landingBranchScope').addEventListener('change', (event) => {
    landingBranchId = Number(event.target.value || 0);
    loadSettings();
});
document.getElementById('themeForm').addEventListener('submit', saveThemeSettings);
document.getElementById('uploadLogoBtn').addEventListener('click', uploadLogo);
document.getElementById('logoUrl').addEventListener('blur', (event) => setLogoPreview(event.target.value.trim()));

themeFields.forEach(([, inputId, fallback]) => {
    const color = document.getElementById(inputId);
    const hex = document.getElementById(getHexInputId(inputId));
    color.addEventListener('input', () => {
        hex.value = color.value;
        applyThemePreview();
    });
    hex.addEventListener('input', () => {
        const value = normalizeHex(hex.value, '');
        if (value) {
            color.value = value;
            applyThemePreview();
        }
    });
    hex.addEventListener('blur', () => {
        setThemeField(inputId, normalizeHex(hex.value, fallback));
        applyThemePreview();
    });
});

document.querySelectorAll('.theme-pill').forEach((btn) => {
    btn.addEventListener('click', () => applyPreset(btn.dataset.theme));
});

document.getElementById('contentTable').addEventListener('click', (event) => {
    const target = event.target;
    if (target.dataset.action === 'edit') {
        const index = Number(target.dataset.index);
        openModal(contentRows[index]);
    }
});

loadSettings();
loadLandingBranches();
loadContent();
