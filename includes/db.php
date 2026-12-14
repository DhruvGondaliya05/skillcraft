<?php
/**
 * Database Connection - db.php
 * SkillCraft - Personal Skill Development Platform
 * 
 * Creates and exposes a secure PDO database connection.
 */
require_once __DIR__ . '/config.php';

$pdo = null;

try {
    // Data Source Name (DSN)
    $port = (defined('DB_PORT') && DB_PORT !== '') ? ";port=" . DB_PORT : "";
    $dsn = "mysql:host=" . DB_HOST . $port . ";dbname=" . DB_NAME . ";charset=utf8mb4";
    
    // PDO Connection Options
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    if (defined('DB_SSL_CA') && DB_SSL_CA !== '' && file_exists(DB_SSL_CA)) {
        $options[PDO::MYSQL_ATTR_SSL_CA] = DB_SSL_CA;
    }
    
    // Initialize PDO instance
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);

} catch (PDOException $e) {
    // If the database does not exist or MySQL is not running, log error
    error_log("Database Connection Error: " . $e->getMessage());
    $dbError = $e->getMessage();
}

/**
 * Helper function to retrieve the active PDO database instance
 * 
 * @return PDO|null
 */
function getDBConnection() {
    global $pdo;
    return $pdo;
}
