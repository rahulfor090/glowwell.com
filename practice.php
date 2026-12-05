<?php
/**
 * Glowwell.com — Practice Area Detail Page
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
    // 1. Fetch practice details
    $stmt = $db->prepare("SELECT * FROM practices WHERE slug = ? AND status = 'published' LIMIT 1");
    $stmt->execute([$slug]);
    $practice = $stmt->fetch();
} catch (PDOException $e) {
    $practice = null;
}

if (!$practice) {
    header("Location: 404.php");
    exit;
}

// 2. Fetch repeatable sub-service sections
try {
    $stmtSections = $db->prepare("SELECT * FROM practice_sections WHERE practice_id = ? ORDER BY sort_order ASC");
    $stmtSections->execute([$practice['id']]);
    $sections = $stmtSections->fetchAll();
} catch (PDOException $e) {
    $sections = [];
}

// 3. Fetch other practices for sidebar
try {
    $stmtOther = $db->prepare("SELECT title, slug FROM practices WHERE status = 'published' AND id != ? ORDER BY sort_order ASC LIMIT 5");
    $stmtOther->execute([$practice['id']]);
    $other_practices = $stmtOther->fetchAll();
} catch (PDOException $e) {
    $other_practices = [];
}

// Pass variables to header
$page_title = $practice['title'];
$meta_title = $practice['meta_title'];
$meta_desc = $practice['meta_description'];

require_once __DIR__ . '/includes/header.php';

$hero_bg = !empty($practice['hero_image'])
    ? BASE_URL . 'admin/uploads/images/' . $practice['hero_image']
    : 'https://images.unsplash.com/photo-1450133064473-71024230f91b?auto=format&fit=crop&w=1200&q=80';

// Fallbacks for M&A / legal CTA
$cta_title = !empty($practice['cta_title']) ? $practice['cta_title'] : get_setting('cta_title', 'Need Assistance?');
$cta_text = !empty($practice['cta_text']) ? $practice['cta_text'] : get_setting('cta_text', 'Reach out to our specialists today.');
$cta_btn_label = !empty($practice['cta_btn_label']) ? $practice['cta_btn_label'] : get_setting('cta_btn_label', 'Contact Us');
$cta_btn_link = !empty($practice['cta_btn_link']) ? $practice['cta_btn_link'] : get_setting('cta_btn_link', 'contact.php');
?>

<!-- Practice Hero Banner -->
<section class="page-hero" style="background-image: linear-gradient(rgba(7, 21, 38, 0.8), rgba(7, 21, 38, 0.8)), url('<?= e($hero_bg) ?>'); background-size: cover; background-position: center;">
    <div class="container page-hero-container">
        <ul class="breadcrumbs">
            <li><a href="index.php">Home</a></li>
            <li><a href="practices.php">Practice Areas</a></li>
            <li><?= e($practice['title']) ?></li>
        </ul>
        <h1><?= e($practice['title']) ?></h1>
    </div>
</section>

<!-- Practice Detail Layout -->
<section class="section-padding">
    <div class="container detail-layout">
        <!-- Main Content -->
        <div class="detail-main">
            <!-- Intro Paragraph -->
            <div style="font-size: 1.25rem; line-height: 1.8; color: var(--color-primary); font-family: var(--font-heading); margin-bottom: 3rem;">
                <?= clean_html($practice['intro']) ?>
            </div>

            <!-- Repeatable Sub-services -->
            <?php if (!empty($sections)): ?>
                <h2 style="font-size: 2rem; margin-bottom: 2rem; border-bottom: 2px solid var(--color-border); padding-bottom: 0.5rem;">Core Services</h2>
                <?php foreach ($sections as $sec): ?>
                    <div class="sub-service-block">
                        <h3><?= e($sec['heading']) ?></h3>
                        <div><?= clean_html($sec['content']) ?></div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>

            <!-- Awards / Rankings Content -->
            <?php if (!empty($practice['awards_content'])): ?>
                <div style="background-color: var(--color-bg-light); border-left: 4px solid var(--color-accent); padding: 2.5rem; border-radius: var(--border-radius); margin: 4rem 0;">
                    <h3 style="margin-bottom: 1rem;"><i class="fa-solid fa-trophy" style="color:var(--color-accent); margin-right:8px;"></i> Rankings & Recognitions</h3>
                    <div><?= clean_html($practice['awards_content']) ?></div>
                </div>
            <?php endif; ?>

            <!-- CTA block -->
            <div style="background-color: var(--color-primary); color: #FFFFFF; padding: 3rem; border-radius: var(--border-radius); display: flex; justify-content: space-between; align-items: center; gap: 2rem; margin-top: 4rem; flex-wrap: wrap;">
                <div style="max-width: 70%;">
                    <h3 style="color:#FFFFFF; margin-bottom: 0.5rem; font-size: 1.8rem;"><?= e($cta_title) ?></h3>
                    <p style="color:#B3C0CE; margin-bottom: 0; font-size: 0.95rem;"><?= e($cta_text) ?></p>
                </div>
                <div>
                    <a href="<?= e($cta_btn_link) ?>" class="btn btn-accent"><?= e($cta_btn_label) ?></a>
                </div>
            </div>
        </div>

        <!-- Sidebar Navigation -->
        <aside class="detail-sidebar">
            <?php if (!empty($other_practices)): ?>
                <div class="sidebar-widget">
                    <h3 class="sidebar-widget-title">Other Practices</h3>
                    <ul style="list-style: none;">
                        <?php foreach ($other_practices as $op): ?>
                            <li style="margin-bottom: 1rem; border-bottom: 1px solid var(--color-border); padding-bottom: 0.75rem;">
                                <a href="practice.php?slug=<?= e($op['slug']) ?>" style="font-weight: 500; display: flex; justify-content: space-between; align-items: center;">
                                    <?= e($op['title']) ?>
                                    <i class="fa-solid fa-angle-right" style="font-size: 0.8rem; color:var(--color-accent)"></i>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <!-- Quick Contact Widget -->
            <div class="sidebar-widget bg-dark" style="background-color: var(--color-bg-dark); color: #FFFFFF;">
                <h3 class="sidebar-widget-title" style="color:#FFFFFF;">Have a Question?</h3>
                <p style="color:#B3C0CE; font-size: 0.95rem; margin-bottom: 1.5rem;">Speak with one of our specialized advisors today for general counsel or specific litigation advice.</p>
                <a href="contact.php" class="btn btn-accent" style="width:100%; text-align:center;">Contact Our Offices</a>
            </div>
        </aside>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
