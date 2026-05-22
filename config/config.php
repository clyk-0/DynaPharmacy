<?php
return [
    'db' => [
        'host' => '127.0.0.1',
        'name' => 'dyna_pharmacy',
        'user' => 'root',
        'pass' => 'kamenomi0',
        'charset' => 'utf8mb4',
        'ssl' => [
            'enabled' => false,
            'ca' => '',
            'cert' => '',
            'key' => ''
        ]
    ],
    'session' => [
        'name' => 'dp_session',
        'secure' => false,
        'httponly' => true,
        'samesite' => 'Lax',
        'lifetime' => 0
    ],
    'security' => [
        'login_window_minutes' => 5,
        'login_max_attempts' => 5
    ],
    'pagination' => [
        'per_page' => 10
    ]
];
