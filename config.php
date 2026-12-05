<?php
/**
 * Glowwell.com — Configuration File
 */

// Timezone Setup
date_default_timezone_set('UTC');

// Database Credentials
define('DB_HOST', 'localhost');
define('DB_NAME', 'glowwell');
define('DB_USER', 'root');
define('DB_PASS', '');

// Development Mode Selector (Set to false for production)
define('DEV_MODE', true);

// Dynamic Base URL Auto-Detection
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? "https://" : "http://";
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
// Clean base path logic
$uri = $_SERVER['REQUEST_URI'] ?? '';
$script = $_SERVER['SCRIPT_NAME'] ?? '';
$path = str_replace('\\', '/', dirname($script));
if ($path === '/' || $path === '\\') {
    $path = '';
}
// Strip admin subdirectory if inside admin
if (str_contains($path, '/admin')) {
    $path = str_replace('/admin', '', $path);
}
$path = rtrim($path, '/');
define('BASE_URL', $protocol . $host . $path . '/');

// Base Paths
define('ROOT_PATH', __DIR__ . '/');
define('UPLOAD_DIR', ROOT_PATH . 'admin/uploads/');
define('UPLOAD_URL', BASE_URL . 'admin/uploads/');

// Session Configuration & Initialization
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_only_cookies', 1);
    ini_set('session.use_strict_mode', 1);

    // Apply secure flags if running on HTTPS
    $isSecure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    session_set_cookie_params([
        'lifetime' => 1800, // 30 minutes
        'path' => '/',
        'domain' => $_SERVER['HTTP_HOST'] ?? '',
        'secure' => $isSecure,
        'httponly' => true,
        'samesite' => 'Lax'
    ]);

    session_start();
}

// Error Handling Configuration
if (DEV_MODE) {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
    ini_set('display_startup_errors', 1);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
    ini_set('display_startup_errors', 0);
    ini_set('log_errors', 1);
    ini_set('error_log', ROOT_PATH . 'error.log');
}
