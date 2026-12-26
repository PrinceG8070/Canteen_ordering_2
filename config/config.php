<?php
/**
 * Application Configuration
 * College Canteen Ordering & Management System
 */

// Safety check to prevent direct access
if (count(get_included_files()) === 1) {
    http_response_code(403);
    exit('Direct access not permitted.');
}

// Configure local session directory for portability and load balancer synchronization
// Note: Overriding session_save_path can lead to write permission failures and security vulnerabilities on local servers (like XAMPP on Windows/OneDrive).
// We rely on PHP's default, secure system session save path instead.
/*
$sessionPath = __DIR__ . '/../sessions';
if (!file_exists($sessionPath)) {
    @mkdir($sessionPath, 0777, true);
}

$isSessionPathWritable = false;
if (is_dir($sessionPath)) {
    $testFile = $sessionPath . '/.session_write_test_' . uniqid();
    if (@file_put_contents($testFile, 'test') !== false) {
        $isSessionPathWritable = true;
        @unlink($testFile);
    }
}

if ($isSessionPathWritable) {
    session_save_path($sessionPath);
}
*/

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Database Configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'canteen_db');

// Base URL Configuration (Adjust as needed for local environment)
define('BASE_URL', '/Canteen_ordering/');

// Mail Configuration (SMTP Settings for PHPMailer)
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USER', 'canteen.alerts@gmail.com');
define('SMTP_PASS', 'canteenapppassword');
define('SMTP_FROM_EMAIL', 'canteen.alerts@gmail.com');
define('SMTP_FROM_NAME', 'College Canteen');

// System settings defaults (if not set in database system_settings)
define('DEFAULT_SLOT_INTERVAL_MINS', 15);
define('DEFAULT_PREP_BUFFER_MINS', 30);
define('DEFAULT_MAX_ORDERS_PER_SLOT', 10);
define('DEFAULT_KITCHEN_CAPACITY', 20);
define('DEFAULT_MAX_QUEUE_SIZE', 50);
define('DEFAULT_TEACHER_PRIORITY_PCT', 70); // 70% priority ratio

// Error reporting: log errors instead of displaying to users
ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
error_reporting(E_ALL);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/../logs/php_errors.log');
