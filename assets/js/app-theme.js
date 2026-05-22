function applyStoredTheme(theme) {
    if (!theme) {
        return;
    }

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
        if (theme[key]) {
            document.documentElement.style.setProperty(cssVar, theme[key]);
        }
    });
}

fetch('/DynaPharmacy/api/public_settings.php')
    .then((res) => res.json())
    .then((data) => applyStoredTheme(data.theme || {}))
    .catch(() => {});
