<?php
/**
 * Glowwell.com — 404 Page Not Found
 */
require_once __DIR__ . '/includes/functions.php';

$page_title = "404 Page Not Found";
require_once __DIR__ . '/includes/header.php';
?>

<section class="section-padding text-center" style="min-height: 60vh; display: flex; align-items: center; justify-content: center; background-color: var(--color-bg-light);">
    <div class="container" style="max-width: 600px;">
        <span class="section-label" style="font-size: 1.2rem; letter-spacing: 5px;">Error 404</span>
        <h2 style="font-size: 3.5rem; margin-top: 1rem; margin-bottom: 1.5rem; color: var(--color-primary);">Page Not Found</h2>
        <p style="font-size: 1.15rem; margin-bottom: 2.5rem; line-height: 1.7;">The page you are looking for might have been removed, had its name changed, or is temporarily unavailable. Please verify the URL or return to our homepage.</p>
        <a href="index.php" class="btn btn-primary">Return to Homepage</a>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
