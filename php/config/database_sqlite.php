<?php
/**
 * SQLite Database Configuration (Secondary Database via PDO)
 * The application connects to at least one additional database besides MySQL/MariaDB.
 */

define('DB_SQLITE_PATH', __DIR__ . '/../data/pms_logs.db');

/**
 * Get a PDO connection to the SQLite database.
 * Creates the database file and tables if they do not exist.
 *
 * @return PDO
 * @throws PDOException if connection fails
 */
function getSQLiteConnection(): PDO {
    static $pdo = null;

    if ($pdo === null) {
        // Ensure the data directory exists
        $dataDir = dirname(DB_SQLITE_PATH);
        if (!is_dir($dataDir)) {
            mkdir($dataDir, 0755, true);
        }

        $pdo = new PDO('sqlite:' . DB_SQLITE_PATH, null, null, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);

        // Enable WAL mode for better concurrency
        $pdo->exec('PRAGMA journal_mode=WAL');

        // Create tables if they don't exist
        $pdo->exec('
            CREATE TABLE IF NOT EXISTS activity_log (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                user_id INTEGER,
                action TEXT NOT NULL,
                details TEXT,
                ip_address TEXT,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP
            )
        ');

        $pdo->exec('
            CREATE TABLE IF NOT EXISTS uploaded_files (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                user_id INTEGER NOT NULL,
                file_name TEXT NOT NULL,
                file_path TEXT NOT NULL,
                mime_type TEXT,
                file_size INTEGER,
                uploaded_at DATETIME DEFAULT CURRENT_TIMESTAMP
            )
        ');
    }

    return $pdo;
}
