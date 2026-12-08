<?php

require_once __DIR__ . '/config.php';

function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }
    $db = config()['db'];
    $dsn = 'mysql:host=' . $db['host'] . ';port=' . $db['port'] . ';dbname=' . $db['name'] . ';charset=utf8mb4';
    $pdo = new PDO($dsn, $db['user'], $db['pass'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::MYSQL_ATTR_FOUND_ROWS => true,
    ]);
    return $pdo;
}

function db_server(): PDO
{
    $db = config()['db'];
    $dsn = 'mysql:host=' . $db['host'] . ';port=' . $db['port'] . ';charset=utf8mb4';
    return new PDO($dsn, $db['user'], $db['pass'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
}

function now(): string
{
    return (new DateTimeImmutable('now'))->format('Y-m-d H:i:s');
}

function db_bootstrap(): void
{
    require_once __DIR__ . '/install.php';
    try {
        $count = (int) db()->query('SELECT COUNT(*) FROM settings')->fetchColumn();
    } catch (PDOException $error) {
        $code = $error->errorInfo[1] ?? 0;
        if ($code === 1146) {
            install_schema();
            seed_database();
            return;
        }
        throw $error;
    }
    if ($count === 0) {
        seed_database();
    }
}
