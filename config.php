<?php
/**
 * Database & application configuration.
 * Edit the values below to match your MySQL setup.
 */
session_start();

define('DB_HOST', 'localhost');
define('DB_NAME', 'toilet_monitor');
define('DB_USER', 'root');
define('DB_PASS', '');

// Base URL of the app relative to web root, e.g. '/toilet-monitor'. No trailing slash.
define('BASE_URL', '/toilet-monitor');

define('UPLOAD_DIR', __DIR__ . '/uploads/');
define('UPLOAD_URL', BASE_URL . '/uploads/');
define('MAX_PHOTO_SIZE', 5 * 1024 * 1024); // 5MB per photo

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
if ($conn->connect_error) {
    die('Database connection failed: ' . $conn->connect_error);
}
$conn->set_charset('utf8mb4');
