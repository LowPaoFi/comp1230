<?php
declare(strict_types=1);

use App\Config;
use App\DatabaseUnavailable;

/**
 * The one PDO connection. Its four values come from App\Config (config/*.ini);
 * no .php file holds a database name, user or password. A failed connection becomes
 * DatabaseUnavailable (the app answers 503). Later query errors stay PDOException (500).
 */
function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = 'mysql:host=' . Config::get('database', 'host')
        . ';dbname=' . Config::get('database', 'name')
        . ';charset=utf8mb4';

    try {
        $pdo = new PDO($dsn, (string) Config::get('database', 'user'), (string) Config::get('database', 'password'), [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    } catch (PDOException $e) {
        throw new DatabaseUnavailable('The database connection failed', 0, $e);
    }
    return $pdo;
}
