<?php
/**
 * Glowwell.com — Admin Panel Header
 */
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/../../includes/db.php';

// Fetch unread messages count for sidebar badge
try {
    $db = DB::connect();
    $stmtCount = $db->query("SELECT COUNT(*) FROM contact_messages WHERE is_read = 0");
    $unread_count = $stmtCount->fetchColumn();
} catch (Exception $e) {
    $unread_count = 0;
}

// Current page basename for active menu item highlighting
$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Glowwell Admin — Dashboard</title>
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- FontAwesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Custom styling inside stylesheet or inline style block for layouts -->
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background-color: #F8FAFC;
        }
        .sidebar {
            width: 250px;
            height: 100vh;
            position: fixed;
            top: 0;
            left: 0;
            background-color: #071526;
            color: #FFFFFF;
            overflow-y: auto;
            z-index: 1000;
            border-right: 1px solid #1E2A38;
        }
        .sidebar-brand {
            padding: 1.5rem;
            font-size: 1.3rem;
            font-weight: 700;
            color: #C9A227;
            text-decoration: none;
            display: block;
            border-bottom: 1px solid #1E2A38;
        }
        .sidebar-menu {
            list-style: none;
            padding: 0;
            margin: 0;
        }
        .sidebar-item a {
            display: flex;
            align-items: center;
            padding: 0.8rem 1.5rem;
            color: #B3C0CE;
            text-decoration: none;
            font-weight: 500;
            transition: all 0.2s ease-in-out;
            font-size: 0.95rem;
        }
        .sidebar-item a i {
            margin-right: 0.75rem;
            width: 20px;
            text-align: center;
        }
        .sidebar-item a:hover, .sidebar-item.active a {
            background-color: #0B1F3A;
            color: #FFFFFF;
            border-left: 4px solid #C9A227;
        }
        .main-content {
            margin-left: 250px;
            padding: 2.5rem;
            min-height: 100vh;
        }
        .navbar-admin {
            background-color: #FFFFFF;
            box-shadow: 0 2px 4px rgba(0,0,0,0.04);
            padding: 1rem 2.5rem;
            margin-bottom: 2rem;
            margin-left: 250px;
        }
        .card-custom {
            border: 1px solid #E2E8F0;
            border-radius: 8px;
            box-shadow: 0 4px 6px -1px rgba(0,0,0,0.02);
            background-color: #FFFFFF;
        }
        .wysiwyg-editor {
            min-height: 250px;
            background: #FFFFFF;
        }
        /* Mobile adjustment helper */
        @media (max-width: 992px) {
            .sidebar {
                left: -250px;
                transition: transform 0.3s ease-in-out;
            }
            .sidebar.active {
                left: 0;
                transform: translateX(250px);
            }
            .main-content, .navbar-admin {
                margin-left: 0;
            }
        }
    </style>
</head>
<body>

    <!-- Sidebar Admin Menu -->
    <div class="sidebar">
        <a href="<?= e(BASE_URL) ?>admin/dashboard.php" class="sidebar-brand">
            <i class="fa-solid fa-crown me-2"></i>Glowwell Admin
        </a>
        <ul class="sidebar-menu mt-3">
            <li class="sidebar-item <?= $current_page === 'dashboard.php' ? 'active' : '' ?>">
                <a href="dashboard.php"><i class="fa-solid fa-chart-line"></i>Dashboard</a>
            </li>
            <li class="sidebar-item <?= $current_page === 'settings.php' ? 'active' : '' ?>">
                <a href="settings.php"><i class="fa-solid fa-sliders"></i>Site Settings</a>
            </li>
            <li class="sidebar-item <?= in_array($current_page, ['pages.php', 'page-edit.php']) ? 'active' : '' ?>">
                <a href="pages.php"><i class="fa-solid fa-file-invoice"></i>Static Pages</a>
            </li>
            <li class="sidebar-item <?= in_array($current_page, ['practices.php', 'practice-edit.php']) ? 'active' : '' ?>">
                <a href="practices.php"><i class="fa-solid fa-briefcase"></i>Practices</a>
            </li>
            <li class="sidebar-item <?= in_array($current_page, ['industries.php', 'industry-edit.php']) ? 'active' : '' ?>">
                <a href="industries.php"><i class="fa-solid fa-industry"></i>Industries</a>
            </li>
            <li class="sidebar-item <?= in_array($current_page, ['attorneys.php', 'attorney-edit.php']) ? 'active' : '' ?>">
                <a href="attorneys.php"><i class="fa-solid fa-user-tie"></i>Attorneys</a>
            </li>
            <li class="sidebar-item <?= in_array($current_page, ['news.php', 'news-edit.php']) ? 'active' : '' ?>">
                <a href="news.php"><i class="fa-solid fa-newspaper"></i>News Articles</a>
            </li>
            <li class="sidebar-item <?= in_array($current_page, ['awards.php', 'award-edit.php']) ? 'active' : '' ?>">
                <a href="awards.php"><i class="fa-solid fa-trophy"></i>Awards</a>
            </li>
            <li class="sidebar-item <?= in_array($current_page, ['offices.php', 'office-edit.php']) ? 'active' : '' ?>">
                <a href="offices.php"><i class="fa-solid fa-map-location-dot"></i>Offices</a>
            </li>
            <li class="sidebar-item <?= in_array($current_page, ['careers.php', 'career-edit.php']) ? 'active' : '' ?>">
                <a href="careers.php"><i class="fa-solid fa-graduation-cap"></i>Careers</a>
            </li>
            <li class="sidebar-item <?= $current_page === 'applications.php' ? 'active' : '' ?>">
                <a href="applications.php"><i class="fa-solid fa-file-user"></i>Job Applications</a>
            </li>
            <li class="sidebar-item <?= in_array($current_page, ['messages.php', 'message-view.php']) ? 'active' : '' ?>">
                <a href="messages.php">
                    <i class="fa-solid fa-envelope"></i>Messages
                    <?php if ($unread_count > 0): ?>
                        <span class="badge bg-warning text-dark ms-auto"><?= $unread_count ?></span>
                    <?php endif; ?>
                </a>
            </li>
            <li class="sidebar-item <?= $current_page === 'media.php' ? 'active' : '' ?>">
                <a href="media.php"><i class="fa-solid fa-photo-film"></i>Media Library</a>
            </li>
            <li class="sidebar-item <?= $current_page === 'menus.php' ? 'active' : '' ?>">
                <a href="menus.php"><i class="fa-solid fa-bars-staggered"></i>Menu Manager</a>
            </li>
            <li class="sidebar-item <?= $current_page === 'users.php' ? 'active' : '' ?>">
                <a href="users.php"><i class="fa-solid fa-user-shield"></i>Admin Users</a>
            </li>
            <li class="sidebar-item border-top border-secondary mt-3">
                <a href="<?= e(BASE_URL) ?>index.php" target="_blank"><i class="fa-solid fa-globe"></i>View Site</a>
            </li>
            <li class="sidebar-item">
                <a href="logout.php" class="text-danger"><i class="fa-solid fa-right-from-bracket"></i>Log Out</a>
            </li>
        </ul>
    </div>

    <!-- Top Admin Header Navbar -->
    <nav class="navbar navbar-expand-lg navbar-admin sticky-top">
        <div class="container-fluid p-0">
            <button class="btn btn-outline-dark d-lg-none me-2" id="mobile-toggle-btn">
                <i class="fa-solid fa-bars"></i>
            </button>
            <span class="navbar-text fw-bold text-dark fs-5">
                Backoffice System
            </span>
            <div class="ms-auto d-flex align-items-center">
                <i class="fa-solid fa-circle-user text-primary fs-4 me-2"></i>
                <span class="fw-semibold text-dark me-2"><?= e($_SESSION['admin_username']) ?></span>
                <span class="badge bg-secondary"><?= e(ucfirst($_SESSION['admin_role'])) ?></span>
            </div>
        </div>
    </nav>

    <!-- Content Area Container -->
    <div class="main-content">
