<?php
require_once __DIR__ . '/constants.php';
require_once __DIR__ . '/../helpers/functions.php';

try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET,
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES " . DB_CHARSET
        ]
    );
} catch(PDOException $e) {
    if (is_development()) {
        die("Database Connection Failed: " . $e->getMessage());
    } else {
        log_error('Database connection failed', ['error' => $e->getMessage()]);
        die("Database connection failed. Please try again later.");
    }
}

// Set timezone
date_default_timezone_set('America/New_York');

// Set error reporting based on environment
if (is_development()) {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
}
?>