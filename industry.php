<?php
/**
 * Glowwell.com — Industry Detail Page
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
    // 1. Fetch industry details
    $stmt = $db->prepare("SELECT * FROM industries WHERE slug = ? AND status = 'published' LIMIT 1");
    $stmt->execute([$slug]);
    $industry = $stmt->fetch();
} catch (PDOException $e) {
    $industry = null;
}

if (!$industry) {
    header("Location: 404.php");
    exit;
}

// 2. Fetch other industries for sidebar list
try {
    $stmtOther = $db->prepare("SELECT title, slug FROM industries WHERE status = 'published' AND id != ? ORDER BY sort_order ASC LIMIT 5");
    $stmtOther->execute([$industry['id']]);
    $other_industries = $stmtOther->fetchAll();
} catch (PDOException $e) {
    $other_industries = [];
}

// Pass variables to header
$page_title = $industry['title'];
$meta_title = $industry['meta_title'];
$meta_desc = $industry['meta_description'];

require_once __DIR__ . '/includes/header.php';

$hero_bg = !empty($industry['hero_image'])
    ? BASE_URL . 'admin/uploads/images/' . $industry['hero_image']
    : 'https://images.unsplash.com/photo-1486406146926-c627a92ad1ab?auto=format&fit=crop&w=1200&q=80';
?>

<!-- Industry Hero Header -->
<section class="page-hero" style="background-image: linear-gradient(rgba(7, 21, 38, 0.8), rgba(7, 21, 38, 0.8)), url('<?= e($hero_bg) ?>'); background-size: cover; background-position: center;">
    <div class="container page-hero-container">
        <ul class="breadcrumbs">
            <li><a href="index.php">Home</a></li>
            <li><a href="industries.php">Industries</a></li>
            <li><?= e($industry['title']) ?></li>
        </ul>
        <h1><?= e($industry['title']) ?></h1>
    </div>
</section>

<!-- Industry Detail Layout -->
<section class="section-padding">
    <div class="container detail-layout">
        <!-- Main Content -->
        <div class="detail-main">
            <?php if (!empty($industry['short_description'])): ?>
                <p style="font-size: 1.25rem; font-family: var(--font-heading); color: var(--color-primary); line-height: 1.8; margin-bottom: 2.5rem;">
                    <?= e($industry['short_description']) ?>
                </p>
            <?php endif; ?>

            <div style="line-height: 1.8; font-size: 1.05rem;">
                <?= clean_html($industry['content']) ?>
            </div>
        </div>

        <!-- Sidebar Navigation -->
        <aside class="detail-sidebar">
            <?php if (!empty($other_industries)): ?>
                <div class="sidebar-widget">
                    <h3 class="sidebar-widget-title">Other Industries</h3>
                    <ul style="list-style: none;">
                        <?php foreach ($other_industries as $oi): ?>
                            <li style="margin-bottom: 1rem; border-bottom: 1px solid var(--color-border); padding-bottom: 0.75rem;">
                                <a href="industry.php?slug=<?= e($oi['slug']) ?>" style="font-weight: 500; display: flex; justify-content: space-between; align-items: center;">
                                    <?= e($oi['title']) ?>
                                    <i class="fa-solid fa-chevron-right" style="font-size: 0.8rem; color:var(--color-accent)"></i>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <!-- Contact Box -->
            <div class="sidebar-widget bg-dark">
                <h3 class="sidebar-widget-title" style="color:#FFFFFF;">Sector Guidance</h3>
                <p style="color:#B3C0CE; font-size:0.95rem; margin-bottom:1.5rem;">We provide compliance audits and operational governance tailored to specific industry verticals.</p>
                <a href="contact.php" class="btn btn-accent" style="width:100%; text-align:center;">Request Audit</a>
            </div>
        </aside>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
