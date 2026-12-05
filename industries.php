<?php
/**
 * Glowwell.com — Industries Listing
 */
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';

$page_title = "Industries We Serve";

try {
    $db = DB::connect();
    // Fetch all published industries
    $stmt = $db->query("SELECT slug, title, short_description, hero_image, is_featured FROM industries WHERE status = 'published' ORDER BY sort_order ASC");
    $all_industries = $stmt->fetchAll();
} catch (PDOException $e) {
    $all_industries = [];
}

// Extract spotlight and grid lists
$spotlight = null;
$grid_items = [];

foreach ($all_industries as $ind) {
    if ($ind['is_featured'] && !$spotlight) {
        $spotlight = $ind;
    } else {
        $grid_items[] = $ind;
    }
}

// Fallback spotlight if none explicitly marked featured
if (!$spotlight && !empty($all_industries)) {
    $spotlight = array_shift($all_industries);
    $grid_items = $all_industries;
}

require_once __DIR__ . '/includes/header.php';
?>

<!-- Page Hero -->
<section class="page-hero" style="background-image: linear-gradient(rgba(7, 21, 38, 0.8), rgba(7, 21, 38, 0.8)), url('https://images.unsplash.com/photo-1486406146926-c627a92ad1ab?auto=format&fit=crop&w=1200&q=80'); background-size: cover; background-position: center;">
    <div class="container page-hero-container">
        <ul class="breadcrumbs">
            <li><a href="index.php">Home</a></li>
            <li>Industries</li>
        </ul>
        <h1>Industries We Serve</h1>
    </div>
</section>

<!-- Spotlight Featured Industry -->
<?php if ($spotlight): 
    $spot_image = !empty($spotlight['hero_image']) 
        ? BASE_URL . 'admin/uploads/images/' . $spotlight['hero_image'] 
        : 'https://images.unsplash.com/photo-1526374965328-7f61d4dc18c5?auto=format&fit=crop&w=800&q=80';
?>
    <section class="section-padding" style="border-bottom: 1px solid var(--color-border);">
        <div class="container">
            <span class="section-label">Spotlight Sector</span>
            <h2 style="font-size: 2.2rem; margin-bottom: 2rem;">Key Dynamic Focus</h2>
            
            <div style="background-color: var(--color-bg-light); border-radius: var(--border-radius); overflow:hidden; box-shadow:var(--shadow-subtle); display:grid; grid-template-columns: 1fr 1fr; gap:0;">
                <div style="padding: 3rem; display:flex; flex-direction:column; justify-content:center;">
                    <h3 style="font-size: 1.8rem; margin-bottom: 1rem;"><a href="industry.php?slug=<?= e($spotlight['slug']) ?>"><?= e($spotlight['title']) ?></a></h3>
                    <p style="margin-bottom: 2rem;"><?= e($spotlight['short_description']) ?></p>
                    <a href="industry.php?slug=<?= e($spotlight['slug']) ?>" class="btn btn-primary" style="align-self: flex-start;">Explore Insights</a>
                </div>
                <div style="background-image: url('<?= e($spot_image) ?>'); background-size:cover; background-position:center; min-height: 350px;"></div>
            </div>
        </div>
    </section>
<?php endif; ?>

<!-- Remaining Industries Grid -->
<section class="section-padding">
    <div class="container">
        <div class="text-center" style="max-width: 600px; margin: 0 auto 4rem auto;">
            <span class="section-label">Sectors</span>
            <h2 style="font-size: 2rem;">Other Supported Markets</h2>
        </div>

        <div class="cards-grid">
            <?php if (!empty($grid_items)): ?>
                <?php foreach ($grid_items as $item): 
                    $item_image = !empty($item['hero_image']) 
                        ? BASE_URL . 'admin/uploads/images/' . $item['hero_image'] 
                        : 'https://images.unsplash.com/photo-1486406146926-c627a92ad1ab?auto=format&fit=crop&w=600&q=80';
                ?>
                    <div class="card">
                        <div class="card-image">
                            <img src="<?= e($item_image) ?>" alt="<?= e($item['title']) ?>">
                        </div>
                        <div class="card-body">
                            <h3 class="card-title"><a href="industry.php?slug=<?= e($item['slug']) ?>"><?= e($item['title']) ?></a></h3>
                            <p class="card-excerpt"><?= e($item['short_description']) ?></p>
                            <a href="industry.php?slug=<?= e($item['slug']) ?>" class="card-link">Explore Sector</a>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <?php if (!$spotlight): ?>
                    <p class="text-center" style="grid-column: 1/-1;">No industries found.</p>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
