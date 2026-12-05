<?php
/**
 * Glowwell.com — Practice Areas Listing
 */
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';

$page_title = "Practice Areas";

try {
    $db = DB::connect();
    $stmt = $db->query("SELECT slug, title, short_description, hero_image FROM practices WHERE status = 'published' ORDER BY sort_order ASC");
    $practices = $stmt->fetchAll();
} catch (PDOException $e) {
    $practices = [];
}

require_once __DIR__ . '/includes/header.php';
?>

<!-- Page Hero -->
<section class="page-hero" style="background-image: linear-gradient(rgba(7, 21, 38, 0.8), rgba(7, 21, 38, 0.8)), url('https://images.unsplash.com/photo-1450133064473-71024230f91b?auto=format&fit=crop&w=1200&q=80'); background-size: cover; background-position: center;">
    <div class="container page-hero-container">
        <ul class="breadcrumbs">
            <li><a href="index.php">Home</a></li>
            <li>Practice Areas</li>
        </ul>
        <h1>Our Practice Areas</h1>
    </div>
</section>

<!-- Practices Listing Grid -->
<section class="section-padding">
    <div class="container">
        <div class="text-center" style="max-width: 700px; margin: 0 auto 4rem auto;">
            <span class="section-label">Expertise</span>
            <h2 style="font-size: 2.2rem; margin-bottom: 1.5rem;">Legal & Advisory Expertise Tailored to Your Growth</h2>
            <p>Our dedicated attorneys specialize in complex high-stakes domains including patent law, corporate mergers, cross-border restructuring, and technology compliance.</p>
        </div>

        <div class="cards-grid">
            <?php if (!empty($practices)): ?>
                <?php foreach ($practices as $prac): 
                    $prac_image = !empty($prac['hero_image']) 
                        ? BASE_URL . 'admin/uploads/images/' . $prac['hero_image'] 
                        : 'https://images.unsplash.com/photo-1450133064473-71024230f91b?auto=format&fit=crop&w=600&q=80';
                ?>
                    <div class="card">
                        <div class="card-image">
                            <img src="<?= e($prac_image) ?>" alt="<?= e($prac['title']) ?>">
                        </div>
                        <div class="card-body">
                            <h3 class="card-title"><a href="practice.php?slug=<?= e($prac['slug']) ?>"><?= e($prac['title']) ?></a></h3>
                            <p class="card-excerpt"><?= e($prac['short_description']) ?></p>
                            <a href="practice.php?slug=<?= e($prac['slug']) ?>" class="card-link">Explore Area</a>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p class="text-center" style="grid-column: 1/-1;">No practice areas found.</p>
            <?php endif; ?>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
