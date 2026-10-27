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
        $password = $password === false ? '' : trim($password);
    }
    $pdo = new PDO(
        sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
            getenv('AIRPORT_DB_HOST') ?: 'localhost',
            getenv('AIRPORT_DB_PORT') ?: '3306',
            getenv('AIRPORT_DB_NAME') ?: 'airport_portal'),
        getenv('AIRPORT_DB_USER') ?: 'airport_app',
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
    $pdo->exec("SET time_zone = '+09:00'");

    return $pdo;
}
