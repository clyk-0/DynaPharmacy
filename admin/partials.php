<?php
require_once __DIR__ . '/../bootstrap.php';

function admin_header(string $title, string $active): void
{
    $user = current_user();
    $name = $user ? $user['full_name'] : 'User';
    echo '<!DOCTYPE html><html lang="en"><head>';
    echo '<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">';
    echo '<title>' . htmlspecialchars($title) . '</title>';
    echo '<link rel="stylesheet" href="/DynaPharmacy/assets/css/app.css?v=20260511-6">';
    echo '</head><body class="app-body">';
    echo '<script src="/DynaPharmacy/assets/js/app-theme.js?v=20260511"></script>';
    echo '<script src="/DynaPharmacy/assets/js/notify-modal.js?v=20260511"></script>';
    echo '<div class="app-shell">';
    echo '<aside class="sidebar">';
    echo '<h2>Dynamic Pharmacy</h2>';
    echo '<nav>';
    echo '<a class="' . ($active === 'dashboard' ? 'active' : '') . '" href="' . url_for('/admin/index.php') . '">Dashboard</a>';
    echo '<a class="' . ($active === 'inventory' ? 'active' : '') . '" href="' . url_for('/admin/inventory.php') . '">Inventory</a>';
    echo '<a class="' . ($active === 'content' ? 'active' : '') . '" href="' . url_for('/admin/content.php') . '">Landing Content</a>';
    echo '<a class="' . ($active === 'users' ? 'active' : '') . '" href="' . url_for('/admin/users.php') . '">Users</a>';
    echo '<a class="' . ($active === 'branches' ? 'active' : '') . '" href="' . url_for('/admin/branches.php') . '">Branches</a>';
    echo '<a class="' . ($active === 'reports' ? 'active' : '') . '" href="' . url_for('/admin/reports.php') . '">Reports</a>';
    echo '<a href="' . url_for('/auth/logout.php') . '">Logout</a>';
    echo '</nav>';
    echo '</aside>';
    echo '<main class="app-content">';
    echo '<div class="topbar"><h1>' . htmlspecialchars($title) . '</h1>';
    echo '<div>Signed in as ' . htmlspecialchars($name) . '</div></div>';
}

function admin_footer(): void
{
    echo '</main></div></body></html>';
}
