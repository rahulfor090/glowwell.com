<?php
/**
 * Glowwell.com — Attorney Profile Page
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
    
    // 1. Fetch attorney record
    $stmt = $db->prepare("SELECT * FROM attorneys WHERE slug = ? AND status = 'published' LIMIT 1");
    $stmt->execute([$slug]);
    $attorney = $stmt->fetch();
} catch (PDOException $e) {
    $attorney = null;
}

if (!$attorney) {
    header("Location: 404.php");
    exit;
}

// 2. Fetch associated practice areas
try {
    $stmtPrac = $db->prepare("
        SELECT p.title, p.slug 
        FROM practices p 
        JOIN attorney_practice ap ON p.id = ap.practice_id 
        WHERE ap.attorney_id = ? AND p.status = 'published'
        ORDER BY p.sort_order ASC
    ");
    $stmtPrac->execute([$attorney['id']]);
    $practices = $stmtPrac->fetchAll();
} catch (PDOException $e) {
    $practices = [];
}

// Pass variables to header
$page_title = $attorney['name'] . ' - ' . ($attorney['designation'] ?? 'Attorney Profile');
$meta_title = $attorney['meta_title'];
$meta_desc = $attorney['meta_description'];

require_once __DIR__ . '/includes/header.php';
?>

<!-- Page Hero -->
<section class="page-hero" style="background-image: linear-gradient(rgba(7, 21, 38, 0.85), rgba(7, 21, 38, 0.85)), url('https://images.unsplash.com/photo-1436450412740-6b988f486c6b?auto=format&fit=crop&w=1200&q=80'); background-size: cover; background-position: center;">
    <div class="container page-hero-container">
        <ul class="breadcrumbs">
            <li><a href="index.php">Home</a></li>
            <li><a href="team.php">Our Team</a></li>
            <li><?= e($attorney['name']) ?></li>
        </ul>
        <h1><?= e($attorney['name']) ?></h1>
    </div>
</section>

<!-- Profile Layout -->
<section class="section-padding">
    <div class="container">
        
        <!-- Header Info block -->
        <div class="attorney-profile-header">
            <div class="attorney-photo">
                <?php 
                $photo_url = !empty($attorney['photo']) 
                    ? BASE_URL . 'admin/uploads/images/' . $attorney['photo'] 
                    : 'https://images.unsplash.com/photo-1560250097-0b93528c311a?auto=format&fit=crop&w=400&q=80';
                ?>
                <img src="<?= e($photo_url) ?>" alt="<?= e($attorney['name']) ?>">
            </div>
            
            <div>
                <span class="section-label"><?= e($attorney['designation']) ?></span>
                <h2 style="font-size: 2.5rem; color: var(--color-primary); margin-bottom: 1.5rem;"><?= e($attorney['name']) ?></h2>
                
                <!-- Contact info list -->
                <ul class="attorney-meta-list">
                    <?php if (!empty($attorney['email'])): ?>
                        <li><strong>Email:</strong> <a href="mailto:<?= e($attorney['email']) ?>"><?= e($attorney['email']) ?></a></li>
                    <?php endif; ?>
                    <?php if (!empty($attorney['phone'])): ?>
                        <li><strong>Phone:</strong> <a href="tel:<?= e($attorney['phone']) ?>"><?= e($attorney['phone']) ?></a></li>
                    <?php endif; ?>
                    
                    <?php if (!empty($practices)): ?>
                        <li style="margin-top: 1.5rem;">
                            <strong>Practice Areas:</strong>
                            <div style="display:flex; flex-wrap:wrap; gap:0.5rem; margin-top:0.5rem;">
                                <?php foreach ($practices as $p): ?>
                                    <a href="practice.php?slug=<?= e($p['slug']) ?>" class="btn btn-outline" style="padding: 0.35rem 0.75rem; font-size: 0.75rem; border-width:1px; border-radius: 4px;">
                                        <?= e($p['title']) ?>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>

        <!-- Bio & Tabs sections -->
        <div class="detail-layout" style="grid-template-columns: 8fr 4fr; gap: 4rem; margin-top: 4rem;">
            <div class="detail-main">
                <!-- Biography -->
                <h3 style="font-size: 1.8rem; margin-bottom: 1.5rem; border-bottom: 2px solid var(--color-border); padding-bottom: 0.5rem;">Biography</h3>
                <div style="line-height: 1.8; font-size: 1.05rem; margin-bottom: 3.5rem;">
                    <?= clean_html($attorney['bio']) ?>
                </div>

                <!-- Landmark Cases -->
                <?php if (!empty($attorney['landmark_cases'])): ?>
                    <h3 style="font-size: 1.8rem; margin-bottom: 1.5rem; border-bottom: 2px solid var(--color-border); padding-bottom: 0.5rem;">Landmark Cases</h3>
                    <div style="line-height: 1.8; font-size: 1.05rem; margin-bottom: 3.5rem;">
                        <?= clean_html($attorney['landmark_cases']) ?>
                    </div>
                <?php endif; ?>
            </div>

            <aside class="detail-sidebar">
                <!-- Awards Sidebar block -->
                <?php if (!empty($attorney['awards'])): ?>
                    <div class="sidebar-widget" style="background-color: var(--color-bg-light); border-left: 3px solid var(--color-accent);">
                        <h3 class="sidebar-widget-title" style="font-size: 1.25rem;"><i class="fa-solid fa-medal" style="color:var(--color-accent); margin-right:6px;"></i> Credentials & Awards</h3>
                        <div style="font-size: 0.95rem; line-height: 1.7;">
                            <?= clean_html($attorney['awards']) ?>
                        </div>
                    </div>
                <?php endif; ?>

                <div class="sidebar-widget bg-dark" style="text-align: center;">
                    <h3 class="sidebar-widget-title" style="color:#FFFFFF; border-bottom:none; margin-bottom:0.5rem;">Consultation</h3>
                    <p style="color:#B3C0CE; font-size:0.9rem; margin-bottom:1.5rem;">Book a session directly with <?= e($attorney['name']) ?>.</p>
                    <a href="contact.php" class="btn btn-accent" style="width:100%; text-align:center;">Request Booking</a>
                </div>
            </aside>
        </div>

    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
