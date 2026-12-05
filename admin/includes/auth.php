<?php
/**
 * Glowwell.com — Admin Authentication Guard & Helpers
 */
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/functions.php';

// Verify admin login status
if (empty($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: " . BASE_URL . "admin/index.php");
    exit;
}

// Check session timeout (30 minutes inactivity limit)
if (isset($_SESSION['admin_last_activity'])) {
    $elapsed = time() - $_SESSION['admin_last_activity'];
    if ($elapsed > 1800) {
        // Clear session and redirect
        unset($_SESSION['admin_logged_in']);
        unset($_SESSION['admin_user_id']);
        unset($_SESSION['admin_username']);
        unset($_SESSION['admin_role']);
        unset($_SESSION['admin_last_activity']);
        header("Location: " . BASE_URL . "admin/index.php?error=session_expired");
        exit;
    }
}
$_SESSION['admin_last_activity'] = time();

// Regenerate Session ID every 15 minutes to prevent session hijacking
if (!isset($_SESSION['admin_session_regenerated']) || (time() - $_SESSION['admin_session_regenerated'] > 900)) {
    session_regenerate_id(true);
    $_SESSION['admin_session_regenerated'] = time();
}
