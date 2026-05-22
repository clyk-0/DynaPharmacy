<?php
declare(strict_types=1);

require_once __DIR__ . '/lib/util.php';
$config = require __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/lib/logger.php';
require_once __DIR__ . '/lib/response.php';
require_once __DIR__ . '/lib/validation.php';
require_once __DIR__ . '/lib/csrf.php';
require_once __DIR__ . '/lib/pagination.php';
require_once __DIR__ . '/lib/auth.php';

date_default_timezone_set('Asia/Manila');

$isCli = (php_sapi_name() === 'cli');

ini_set('log_errors', '1');
ini_set('error_log', __DIR__ . '/storage/logs/php.log');

session_name($config['session']['name']);
session_set_cookie_params([
    'lifetime' => $config['session']['lifetime'],
    'path' => '/',
    'secure' => $config['session']['secure'],
    'httponly' => $config['session']['httponly'],
    'samesite' => $config['session']['samesite']
]);
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
if (empty($_SESSION['initiated'])) {
    session_regenerate_id(true);
    $_SESSION['initiated'] = time();
}

if ($isCli) {
    ini_set('display_errors', '1');
} else {
    set_error_handler(function (int $severity, string $message, string $file, int $line): bool {
        log_error('php_error', [
            'severity' => $severity,
            'message' => $message,
            'file' => $file,
            'line' => $line
        ]);
        return false;
    });

    set_exception_handler(function (Throwable $ex): void {
        log_error('uncaught_exception', [
            'message' => $ex->getMessage(),
            'file' => $ex->getFile(),
            'line' => $ex->getLine()
        ]);
        http_response_code(500);
        
        // Check if this is an API request
        if (strpos($_SERVER['REQUEST_URI'] ?? '', '/api/') !== false) {
            header('Content-Type: application/json');
            echo json_encode(['ok' => false, 'message' => 'Internal server error.']);
        } else {
            echo 'System error. Please try again later.';
        }
    });
}
