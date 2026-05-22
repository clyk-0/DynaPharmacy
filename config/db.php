<?php
function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $config = require __DIR__ . '/config.php';
    $db = $config['db'];
    $dsn = 'mysql:host=' . $db['host'] . ';dbname=' . $db['name'] . ';charset=' . $db['charset'];

    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];

    if (!empty($db['ssl']['enabled'])) {
        $options[PDO::MYSQL_ATTR_SSL_CA] = $db['ssl']['ca'];
        $options[PDO::MYSQL_ATTR_SSL_CERT] = $db['ssl']['cert'];
        $options[PDO::MYSQL_ATTR_SSL_KEY] = $db['ssl']['key'];
    }

    $pdo = new PDO($dsn, $db['user'], $db['pass'], $options);
    return $pdo;
}
