<?php
/**
 * Glowwell.com — Global Public Header
 */
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/functions.php';

// Dynamic SEO tags configuration
$site_name = get_setting('site_name', 'Glowwell');
$tagline = get_setting('tagline', 'Excellence. Integrity. Innovation.');

$seo_title = isset($page_title) ? $page_title . ' | ' . $site_name : $site_name . ' | ' . $tagline;
if (!empty($meta_title)) {
    $seo_title = $meta_title;
}

$seo_desc = !empty($meta_desc) ? $meta_desc : $tagline;
$logo_path = get_setting('logo', '');
$favicon_path = get_setting('favicon', '');

// Canonical URL
$canonical_url = BASE_URL . ltrim(basename($_SERVER['PHP_SELF']) . ($_SERVER['QUERY_STRING'] ? '?' . $_SERVER['QUERY_STRING'] : ''), '/');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    
    <!-- SEO Meta Tags -->
    <title><?= e($seo_title) ?></title>
    <meta name="description" content="<?= e($seo_desc) ?>">
    <link rel="canonical" href="<?= e($canonical_url) ?>">

    <!-- Open Graph (Facebook / LinkedIn) -->
    <meta property="og:type" content="website">
    <meta property="og:title" content="<?= e($seo_title) ?>">
    <meta property="og:description" content="<?= e($seo_desc) ?>">
    <meta property="og:url" content="<?= e($canonical_url) ?>">
    <meta property="og:site_name" content="<?= e($site_name) ?>">
    <?php if (!empty($logo_path)): ?>
        <meta property="og:image" content="<?= e(BASE_URL . 'admin/uploads/images/' . $logo_path) ?>">
    <?php endif; ?>

    <!-- Favicon -->
    <?php if (!empty($favicon_path)): ?>
        <link rel="shortcut icon" href="<?= e(BASE_URL . 'admin/uploads/images/' . $favicon_path) ?>" type="image/x-icon">
    <?php endif; ?>

    <!-- Style Assets -->
    <link rel="stylesheet" href="<?= e(BASE_URL) ?>assets/css/style.css">
    
    <!-- FontAwesome CDN for Menu/Social Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>

    <!-- Main Navigation Header -->
    <header>
        <div class="container header-container">
            <div class="logo">
                <a href="<?= e(BASE_URL) ?>index.php">
                    <?php if (!empty($logo_path)): ?>
                        <img src="<?= e(BASE_URL . 'admin/uploads/images/' . $logo_path) ?>" alt="<?= e($site_name) ?>">
                    <?php else: ?>
                        <?= e($site_name) ?>
                    <?php endif; ?>
                </a>
            </div>

            <!-- Dynamic Header Menu Items -->
            <nav>
                <ul class="nav-menu">
                    <?php 
                    $header_menu = get_menu('header'); 
                    foreach ($header_menu as $item): 
                        $has_children = !empty($item['children']);
                    ?>
                        <li class="nav-item <?= $has_children ? 'has-dropdown' : '' ?>">
                            <a href="<?= e(BASE_URL . $item['url']) ?>" class="nav-link">
                                <?= e($item['label']) ?>
                                <?php if ($has_children): ?>
                                    <i class="fa-solid fa-chevron-down" style="font-size:0.75rem; margin-left:2px;"></i>
                                <?php endif; ?>
                            </a>
                            
                            <?php if ($has_children): ?>
                                <ul class="dropdown-menu">
                                    <?php foreach ($item['children'] as $child): ?>
                                        <li>
                                            <a href="<?= e(BASE_URL . $child['url']) ?>" class="dropdown-link">
                                                <?= e($child['label']) ?>
                                            </a>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </nav>

            <!-- Actions Sidebar / Drawer Trigger -->
            <div class="header-actions">
                <button class="search-toggle-btn" aria-label="Open Search">
                    <i class="fa-solid fa-magnifying-glass"></i>
                </button>
                
                <a href="<?= e(BASE_URL) ?>contact.php" class="btn btn-primary" style="padding: 0.6rem 1.2rem; font-size: 0.85rem;">Contact Us</a>

                <button class="hamburger" aria-label="Toggle Navigation">
                    <span></span>
                    <span></span>
                    <span></span>
                </button>
            </div>
        </div>

        <!-- Search Bar Dropdown Drawer -->
        <div class="search-overlay-bar" id="search-overlay-bar">
            <div class="container">
                <form action="<?= e(BASE_URL) ?>search.php" method="GET" class="search-form-container">
                    <input type="text" name="q" placeholder="Search website content (e.g. patent, corporate)..." required>
                    <button type="submit">Search</button>
                </form>
            </div>
        </div>
    </header>
