<?php
require_once __DIR__ . '/../bootstrap.php';

$db = db();
$config = require __DIR__ . '/../config/config.php';
$flash = get_flash();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? '')) {
        $errors['csrf'] = 'Invalid session token.';
    }

    $username = trim((string)($_POST['username'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    $errors = array_merge($errors, validate_required($_POST, ['username', 'password']));

    if (!$errors) {
        $window = (int)$config['security']['login_window_minutes'];
        $maxAttempts = (int)$config['security']['login_max_attempts'];
        if (login_limit_exceeded($db, $username, $window, $maxAttempts)) {
            record_login_attempt($db, $username, false, get_client_ip());
            log_security($db, null, 'login_lockout', get_client_ip(), ['username' => $username]);
            $errors['limit'] = 'Too many attempts. Try again later.';
        } else {
            $user = authenticate($db, $username, $password);
            if ($user) {
                record_login_attempt($db, $username, true, get_client_ip());
                login_user($user);
                log_security($db, $user['id'], 'login_success', get_client_ip(), ['username' => $username]);

                if (in_array('admin', $user['roles'], true)) {
                    header('Location: ' . url_for('/admin/index.php'));
                } else {
                    header('Location: ' . url_for('/cashier/pos.php'));
                }
                exit;
            }

            record_login_attempt($db, $username, false, get_client_ip());
            log_security($db, null, 'login_failed', get_client_ip(), ['username' => $username]);
            $errors['auth'] = 'Invalid username or password.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | Dynamic Pharmacy</title>
    <link rel="stylesheet" href="/DynaPharmacy/assets/css/app.css">
</head>
<body class="app-body">
    <div class="auth-wrapper">
        <div class="auth-card">
            <h1>Welcome Back</h1>
            <p>Secure login for administrators and cashiers.</p>

            <?php if ($flash): ?>
                <div class="alert <?= htmlspecialchars($flash['type']) ?>"><?= htmlspecialchars($flash['message']) ?></div>
            <?php endif; ?>

            <?php if ($errors): ?>
                <div class="alert error">Please check your credentials and try again.</div>
            <?php endif; ?>

            <form method="POST">
                <?= csrf_field() ?>
                <label>Username
                    <input type="text" name="username" value="<?= htmlspecialchars($username ?? '') ?>" required>
                </label>
                <label>Password
                    <input type="password" name="password" required>
                </label>
                <button class="btn btn-primary" type="submit">Login</button>
                <a class="btn btn-ghost" href="/DynaPharmacy/index.html">Back to Landing</a>
            </form>
        </div>
        <div class="auth-panel">
            <h2>Inventory and Availability</h2>
            <ul>
                <li>Role-based access with audit logging.</li>
                <li>POS with FIFO batch release.</li>
                <li>Real-time analytics and reports.</li>
            </ul>
        </div>
    </div>
</body>
</html>
