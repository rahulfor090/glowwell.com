<?php
/**
 * Glowwell.com — Awards Page
 */
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';

$page_title = "Awards & Recognitions";
$year_filter = isset($_GET['year']) ? trim($_GET['year']) : '';

try {
    $db = DB::connect();
    
    // Fetch unique years for filters
    $stmtYears = $db->query("SELECT DISTINCT year FROM awards WHERE status = 'published' AND year != '' ORDER BY year DESC");
    $years = $stmtYears->fetchAll(PDO::FETCH_COLUMN) ?: [];

    // Query awards
    if (!empty($year_filter)) {
        $stmt = $db->prepare("SELECT * FROM awards WHERE status = 'published' AND year = ? ORDER BY sort_order ASC, id DESC");
        $stmt->execute([$year_filter]);
    } else {
        $stmt = $db->query("SELECT * FROM awards WHERE status = 'published' ORDER BY sort_order ASC, year DESC, id DESC");
    }
    $awards = $stmt->fetchAll();
} catch (PDOException $e) {
    $years = [];
    $awards = [];
}

require_once __DIR__ . '/includes/header.php';
?>

<!-- Page Hero -->
<section class="page-hero" style="background-image: linear-gradient(rgba(7, 21, 38, 0.85), rgba(7, 21, 38, 0.85)), url('https://images.unsplash.com/photo-1531844251246-9a1bfaae0d76?auto=format&fit=crop&w=1200&q=80'); background-size: cover; background-position: center;">
    <div class="container page-hero-container">
        <ul class="breadcrumbs">
            <li><a href="index.php">Home</a></li>
            <li>Awards</li>
        </ul>
        <h1>Awards & Recognitions</h1>
    </div>
</section>

<!-- Awards Listing -->
<section class="section-padding">
    <div class="container">
        <div class="text-center" style="max-width: 700px; margin: 0 auto 4rem auto;">
            <span class="section-label">Honors</span>
            <h2 style="font-size: 2.2rem; margin-bottom: 1.5rem;">Uncompromising Performance & Global Recognition</h2>
            <p>Glowwell is consistently ranked among leading corporate advisory and intellectual property law firms. We are proud of our milestones recognized by top industry associations.</p>
        </div>

        <!-- Filter Form -->
        <?php if (!empty($years)): ?>
            <div style="background-color: var(--color-bg-light); padding: 1.2rem 2rem; border-radius: var(--border-radius); border: 1px solid var(--color-border); margin-bottom: 3.5rem; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1.5rem;">
                <div>
                    <h3 style="font-size: 1.15rem; font-family: var(--font-body); font-weight:600; color: var(--color-primary);">Filter by Award Year</h3>
                </div>
                <form action="awards.php" method="GET" style="display: flex; gap: 1rem; width: 100%; max-width: 300px;">
                    <select name="year" class="form-control" onchange="this.form.submit()" style="margin-bottom:0;">
                        <option value="">All Years</option>
                        <?php foreach ($years as $yr): ?>
                            <option value="<?= e($yr) ?>" <?= $year_filter === $yr ? 'selected' : '' ?>>
                                <?= e($yr) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <noscript><button type="submit" class="btn btn-primary">Filter</button></noscript>
                </form>
            </div>
        <?php endif; ?>

        <!-- Awards Grid -->
        <div class="cards-grid" style="grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));">
            <?php if (!empty($awards)): ?>
                <?php foreach ($awards as $awd): 
                    $awd_image = !empty($awd['image']) 
                        ? BASE_URL . 'admin/uploads/images/' . $awd['image'] 
                        : 'https://images.unsplash.com/photo-1454165804606-c3d57bc86b40?auto=format&fit=crop&w=300&q=80'; // generic logo placeholder
                ?>
                    <div class="card" style="align-items: center; text-align: center;">
                        <div class="card-image" style="height: 150px; width: 100%; background-color:#F8FAFC; display:flex; align-items:center; justify-content:center; padding: 1rem; border-bottom:1px solid var(--color-border);">
                            <img src="<?= e($awd_image) ?>" alt="<?= e($awd['title']) ?>" style="max-height:100%; max-width:100%; object-fit:contain; width:auto; height:auto;">
                        </div>
                        <div class="card-body">
                            <span class="card-category" style="margin-bottom:0.25rem;">Year: <?= e($awd['year']) ?></span>
                            <h3 class="card-title" style="font-size: 1.3rem; margin-bottom: 1rem;"><?= e($awd['title']) ?></h3>
                            <p class="card-excerpt" style="font-size: 0.95rem; margin-bottom: 0;"><?= e($awd['description']) ?></p>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p class="text-center" style="grid-column: 1/-1;">No awards found.</p>
            <?php endif; ?>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
