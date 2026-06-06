<?php
/**
 * MySQL (MySQLi) Database Configuration
 * Uses the MySQLi family of functions for database access.
 */

define('DB_MYSQLI_HOST', '127.0.0.1');
define('DB_MYSQLI_USER', 'root');
define('DB_MYSQLI_PASS', '');
define('DB_MYSQLI_NAME', 'pms_project_manager');

/**
 * Get a MySQLi connection object.
 *
 * @return mysqli
 * @throws Exception if connection fails
 */
function getMySQLiConnection(): mysqli {
    $conn = new mysqli(DB_MYSQLI_HOST, DB_MYSQLI_USER, DB_MYSQLI_PASS, DB_MYSQLI_NAME);

    if ($conn->connect_error) {
        throw new Exception('MySQLi connection failed: ' . $conn->connect_error);
    }

    $conn->set_charset('utf8mb4');
    return $conn;
}
