<?php
/**
 * Unified SQLite Database Configuration
 * 
 * Migrated from MySQL + separate SQLite to a single SQLite database (pms.db)
 * for compatibility with www.scs.ubbcluj.ro hosting.
 *
 * All 7 tables live in one database: users, projects, resource_requests,
 * feedback, remember_tokens, activity_log, uploaded_files.
 */

define('DB_SQLITE_PATH', __DIR__ . '/../data/pms.db');

// ============================================================
// Security mode: controls all 5 web vulnerabilities
// 'vulnerable' = vulnerabilities active (for Part 2 demo)
// 'secure'     = all vulnerabilities patched (final submission)
// ============================================================
define('SECURITY_MODE', 'vulnerable');

/**
 * Get a PDO connection to the SQLite database (singleton).
 *
 * @return PDO
 * @throws PDOException if connection fails
 */
function getDatabase(): PDO {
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
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);

        // Enable WAL mode for better concurrency
        $pdo->exec('PRAGMA journal_mode=WAL');
        // Enable foreign key enforcement
        $pdo->exec('PRAGMA foreign_keys=ON');
    }

    return $pdo;
}

/**
 * Backward-compatible alias for code that used getPDOConnection().
 *
 * @return PDO
 */
function getPDOConnection(): PDO {
    return getDatabase();
}

/**
 * Backward-compatible alias for code that used getSQLiteConnection().
 *
 * @return PDO
 */
function getSQLiteConnection(): PDO {
    return getDatabase();
}

/**
 * Backward-compatible wrapper for code that used getMySQLiConnection().
 * Returns a PDO instance to the same SQLite database.
 *
 * @return PDO
 */
function getMySQLiConnection(): PDO {
    return getDatabase();
}

/**
 * MySQLi-compatible helper: prepare/execute/fetch for code that used mysqli.
 *
 * Usage: $result = mysqli_query_pdo("SELECT * FROM users WHERE id = ?", [$id]);
 *
 * @param string $sql   SQL query with ? placeholders
 * @param array  $params
 * @return array
 */
function mysqli_query_pdo(string $sql, array $params = []): array {
    $pdo = getDatabase();
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * MySQLi-compatible: execute a non-SELECT statement.
 */
function mysqli_exec_pdo(string $sql, array $params = []): int {
    $pdo = getDatabase();
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->rowCount();
}
