<?php
declare(strict_types=1);

function db(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $password = getenv('AIRPORT_DB_PASSWORD');

if ($password === false || $password === '') {
    $password = @file_get_contents('/etc/airport-portal/db-password');
    if ($password !== false) {
        $password = trim($password);
    }
}

    $pdo = new PDO(
        'mysql:host=localhost;dbname=airport_portal;charset=utf8mb4',
        'airport_app',
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );

    return $pdo;
}