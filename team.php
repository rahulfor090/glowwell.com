<?php
/**
 * Glowwell.com — Team Listing
 */
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';

$page_title = "Our Team";

$practice_filter = isset($_GET['practice']) ? trim($_GET['practice']) : '';

try {
    $db = DB::connect();
    
    // Fetch active practices for dropdown filter
    $stmtPrac = $db->query("SELECT id, title, slug FROM practices WHERE status = 'published' ORDER BY sort_order ASC");
    $all_practices = $stmtPrac->fetchAll();

    // Query attorneys based on selected practice filter
    if (!empty($practice_filter)) {
        // Get practice ID from slug
        $stmtP = $db->prepare("SELECT id, title FROM practices WHERE slug = ? AND status = 'published' LIMIT 1");
        $stmtP->execute([$practice_filter]);
        $practice_rec = $stmtP->fetch();
        
        if ($practice_rec) {
            $stmtAtt = $db->prepare("
                SELECT DISTINCT a.slug, a.name, a.designation, a.photo 
                FROM attorneys a 
                JOIN attorney_practice ap ON a.id = ap.attorney_id 
                WHERE ap.practice_id = ? AND a.status = 'published' 
                ORDER BY a.sort_order ASC
            ");
            $stmtAtt->execute([$practice_rec['id']]);
            $attorneys = $stmtAtt->fetchAll();
            $page_title = "Our Team — " . $practice_rec['title'];
        } else {
            $attorneys = [];
        }
    } else {
        $stmtAtt = $db->query("SELECT slug, name, designation, photo FROM attorneys WHERE status = 'published' ORDER BY sort_order ASC");
        $attorneys = $stmtAtt->fetchAll();
    }
} catch (PDOException $e) {
    $all_practices = [];
    $attorneys = [];
}

require_once __DIR__ . '/includes/header.php';
?>

<!-- Page Hero -->
<section class="page-hero" style="background-image: linear-gradient(rgba(7, 21, 38, 0.85), rgba(7, 21, 38, 0.85)), url('https://images.unsplash.com/photo-1436450412740-6b988f486c6b?auto=format&fit=crop&w=1200&q=80'); background-size: cover; background-position: center;">
    <div class="container page-hero-container">
        <ul class="breadcrumbs">
            <li><a href="index.php">Home</a></li>
            <li>Our Team</li>
        </ul>
        <h1>Meet Our Professionals</h1>
    </div>
</section>

<!-- Team Section -->
<section class="section-padding">
    <div class="container">
        
        <!-- Filter Form -->
        <div style="background-color: var(--color-bg-light); padding: 1.5rem 2rem; border-radius: var(--border-radius); border: 1px solid var(--color-border); margin-bottom: 4rem; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1.5rem;">
            <div>
                <h3 style="font-size: 1.25rem; font-family: var(--font-body); font-weight:600; color: var(--color-primary);">Filter by Practice Specialty</h3>
            </div>
            <form action="team.php" method="GET" style="display: flex; gap: 1rem; width: 100%; max-width: 400px;">
                <select name="practice" class="form-control" onchange="this.form.submit()" style="margin-bottom:0;">
                    <option value="">All Practices</option>
                    <?php foreach ($all_practices as $pr): ?>
                        <option value="<?= e($pr['slug']) ?>" <?= $practice_filter === $pr['slug'] ? 'selected' : '' ?>>
                            <?= e($pr['title']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <noscript><button type="submit" class="btn btn-primary">Filter</button></noscript>
            </form>
        </div>

        <!-- Attorneys Grid -->
        <div class="cards-grid" style="grid-template-columns: repeat(auto-fill, minmax(260px, 1fr));">
            <?php if (!empty($attorneys)): ?>
                <?php foreach ($attorneys as $att): 
                    $photo_url = !empty($att['photo']) 
                        ? BASE_URL . 'admin/uploads/images/' . $att['photo'] 
                        : 'https://images.unsplash.com/photo-1560250097-0b93528c311a?auto=format&fit=crop&w=350&q=80'; // professional default
                ?>
                    <div class="card" style="text-align: center;">
                        <div class="card-image" style="height: 280px;">
                            <img src="<?= e($photo_url) ?>" alt="<?= e($att['name']) ?>" style="object-position: top;">
                        </div>
                        <div class="card-body" style="padding: 1.5rem;">
                            <h3 class="card-title" style="font-size: 1.3rem; margin-bottom: 0.25rem;">
                                <a href="attorney.php?slug=<?= e($att['slug']) ?>"><?= e($att['name']) ?></a>
                            </h3>
                            <span style="font-size: 0.85rem; text-transform: uppercase; font-weight:600; color: var(--color-accent); display: block; margin-bottom: 1.5rem;">
                                <?= e($att['designation']) ?>
                            </span>
                            <a href="attorney.php?slug=<?= e($att['slug']) ?>" class="btn btn-outline" style="padding: 0.5rem 1rem; font-size: 0.8rem; width: 100%;">View Profile</a>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p class="text-center" style="grid-column: 1/-1;">No attorneys found for the selected specialty.</p>
            <?php endif; ?>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
