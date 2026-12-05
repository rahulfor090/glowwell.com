<?php
/**
 * Glowwell.com — Dynamic Pages Handler
 */
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';

$slug = isset($_GET['slug']) ? trim($_GET['slug']) : '';

if (empty($slug)) {
    header("Location: 404.php");
    exit;
}

try {
    $db = DB::connect();
    $stmt = $db->prepare("SELECT * FROM pages WHERE slug = ? AND status = 'published' LIMIT 1");
    $stmt->execute([$slug]);
    $page = $stmt->fetch();
} catch (PDOException $e) {
    $page = null;
}

if (!$page) {
    header("Location: 404.php");
    exit;
}

// Pass variables to header
$page_title = $page['title'];
$meta_title = $page['meta_title'];
$meta_desc = $page['meta_description'];

require_once __DIR__ . '/includes/header.php';

$hero_bg = !empty($page['hero_image'])
    ? BASE_URL . 'admin/uploads/images/' . $page['hero_image']
    : 'https://images.unsplash.com/photo-1454165804606-c3d57bc86b40?auto=format&fit=crop&w=1200&q=80';
?>

<!-- Page Hero Header -->
<section class="page-hero" style="background-image: linear-gradient(rgba(7, 21, 38, 0.8), rgba(7, 21, 38, 0.8)), url('<?= e($hero_bg) ?>'); background-size: cover; background-position: center;">
    <div class="container page-hero-container">
        <ul class="breadcrumbs">
            <li><a href="index.php">Home</a></li>
            <li><?= e($page['title']) ?></li>
        </ul>
        <h1><?= e($page['title']) ?></h1>
    </div>
</section>

<!-- Page Content Block -->
<section class="section-padding">
    <div class="container" style="max-width: 900px; line-height: 1.8;">
        <div class="detail-main">
            <?= clean_html($page['content']) ?>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
