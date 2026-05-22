<?php
function app_base(): string
{
    $scriptName = $_SERVER['SCRIPT_NAME'] ?? '';
    $parts = explode('/', trim($scriptName, '/'));
    if (count($parts) === 0 || $parts[0] === '') {
        return '';
    }
    return '/' . $parts[0];
}

function url_for(string $path): string
{
    $base = app_base();
    if ($base === '') {
        return $path;
    }
    return rtrim($base, '/') . '/' . ltrim($path, '/');
}

function get_client_ip(): string
{
    $keys = ['HTTP_X_FORWARDED_FOR', 'HTTP_CLIENT_IP', 'REMOTE_ADDR'];
    foreach ($keys as $key) {
        if (!empty($_SERVER[$key])) {
            $raw = explode(',', (string)$_SERVER[$key]);
            return trim($raw[0]);
        }
    }
    return '0.0.0.0';
}
