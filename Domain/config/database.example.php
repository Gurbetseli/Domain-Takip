<?php
declare(strict_types=1);
require_once __DIR__ . '/session.php';

// Copy this file to database.php and enter the credentials from your hosting provider.
define('DB_HOST', 'localhost');
define('DB_NAME', 'your_database_name');
define('DB_USER', 'your_database_user');
define('DB_PASS', 'replace_with_a_strong_database_password');
define('DB_CHARSET', 'utf8mb4');

try {
    $db = new PDO(
        'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET,
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
} catch (PDOException $exception) {
    error_log('Domain tracker database connection failed: ' . $exception->getMessage());
    http_response_code(500);
    exit('The application is temporarily unavailable.');
}
