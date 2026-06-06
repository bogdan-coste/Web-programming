<?php
/**
 * PDO (PHP Data Objects) Database Configuration
 * Uses PDO for interaction with the MySQL/MariaDB database.
 */

define('DB_PDO_HOST', '127.0.0.1');
define('DB_PDO_NAME', 'pms_project_manager');
define('DB_PDO_USER', 'root');
define('DB_PDO_PASS', '');

/**
 * Get a PDO connection to the MySQL/MariaDB database.
 *
 * @return PDO
 * @throws PDOException if connection fails
 */
function getPDOConnection(): PDO {
    static $pdo = null;

    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_PDO_HOST . ';dbname=' . DB_PDO_NAME . ';charset=utf8mb4';
        $pdo = new PDO($dsn, DB_PDO_USER, DB_PDO_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    }

    return $pdo;
}
