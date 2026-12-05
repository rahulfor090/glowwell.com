<?php
/**
 * Glowwell.com — Homepage
 */
$page_title = "Home";
require_once __DIR__ . '/includes/header.php';

// Fetch home intro from settings (with fallbacks)
$intro_title = get_setting('home_intro_title', 'Who We Are');
$intro_text = get_setting('home_intro_text', 'Glowwell is a premium professional services firm modeling stellar corporate advisory, compliance, and IP solutions. Founded by leading specialists, we help global firms and high-growth innovators navigate complex operating environments.');
$intro_btn_label = get_setting('home_intro_btn_label', 'Learn More About Us');
$intro_btn_link = get_setting('home_intro_btn_link', 'about.php');

// Fetch practices for grid (limit 6)
try {
    $db = DB::connect();
    $stmtPrac = $db->query("SELECT slug, title, short_description, hero_image FROM practices WHERE status = 'published' ORDER BY sort_order ASC LIMIT 6");
    $practices = $stmtPrac->fetchAll();
} catch (PDOException $e) {
    $practices = [];
}

// Fetch stats (JSON)
$stats_json = get_setting('stats', '[]');
$stats = json_decode($stats_json, true) ?: [];

// Fetch latest news articles (limit 4)
try {
    $stmtNews = $db->query("SELECT slug, title, category, cover_image, excerpt, published_date FROM news WHERE status = 'published' ORDER BY published_date DESC, id DESC LIMIT 4");
    $latest_news = $stmtNews->fetchAll();
} catch (PDOException $e) {
    $latest_news = [];
}

// Fetch featured spotlight practice
try {
    $stmtSpot = $db->query("SELECT slug, title, short_description, hero_image FROM practices WHERE status = 'published' AND is_featured = 1 ORDER BY sort_order ASC LIMIT 1");
    $spotlight = $stmtSpot->fetch();
} catch (PDOException $e) {
    $spotlight = null;
}

// Fetch hero slides (JSON)
$slides_json = get_setting('hero_slides', '[]');
$slides = json_decode($slides_json, true) ?: [];
?>

<!-- 1. Hero Slider Section -->
<section class="hero-slider">
    <?php if (!empty($slides)): ?>
        <?php foreach ($slides as $index => $slide): 
            $bg_style = '';
            if (!empty($slide['image'])) {
                $bg_style = 'style="background-image: url(\'' . e(BASE_URL . 'admin/uploads/images/' . $slide['image']) . '\');"';
            }
        ?>
            <div class="hero-slide" <?= $bg_style ?>>
                <div class="container">
                    <div class="hero-content">
                        <h2><?= e($slide['title']) ?></h2>
                        <p><?= e($slide['subtitle']) ?></p>
                        <?php if (!empty($slide['btn_label'])): ?>
                            <a href="<?= e($slide['btn_link']) ?>" class="btn btn-accent"><?= e($slide['btn_label']) ?></a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    <?php else: ?>
        <div class="hero-slide active">
            <div class="container">
                <div class="hero-content">
                    <h2>Glowwell</h2>
                    <p>Excellence. Integrity. Innovation. Premium legal advisory and professional corporate services.</p>
                    <a href="contact.php" class="btn btn-accent">Get Started</a>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <?php if (count($slides) > 1): ?>
        <div class="slider-arrows">
            <button class="slider-arrow prev" aria-label="Previous Slide"><i class="fa-solid fa-chevron-left"></i></button>
            <button class="slider-arrow next" aria-label="Next Slide"><i class="fa-solid fa-chevron-right"></i></button>
        </div>
    <?php endif; ?>
</section>

<!-- 2. Who We Are Intro Section -->
<section class="section-padding">
    <div class="container intro-grid">
        <div>
            <span class="section-label">Introduction</span>
            <h2 class="section-title" style="margin-bottom: 1.5rem; font-size: 2.8rem;"><?= e($intro_title) ?></h2>
            <p style="font-size: 1.15rem; line-height: 1.8; margin-bottom: 2rem;"><?= e($intro_text) ?></p>
            <a href="<?= e($intro_btn_link) ?>" class="btn btn-outline"><?= e($intro_btn_label) ?></a>
        </div>
        <div class="intro-right-image">
            <!-- Dynamic placeholder if logo/image empty, or styled graphic -->
            <img src="https://images.unsplash.com/photo-1507679799987-c73779587ccf?auto=format&fit=crop&w=800&q=80" alt="Glowwell Office" style="border-radius: var(--border-radius);">
        </div>
    </div>
</section>

<!-- 3. What We Do: Practice Area Cards Grid -->
<section class="section-padding bg-light">
    <div class="container">
        <div class="text-center">
            <span class="section-label">Expertise</span>
            <h2 class="section-title">Our Practice Areas</h2>
        </div>

        <div class="cards-grid">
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
                        <a href="practice.php?slug=<?= e($prac['slug']) ?>" class="card-link">Explore Details</a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="text-center" style="margin-top: 4rem;">
            <a href="practices.php" class="btn btn-primary">View All Practices</a>
        </div>
    </div>
</section>

<!-- 4. Stats Milestone Strip -->
<?php if (!empty($stats)): ?>
    <section class="stats-strip">
        <div class="container stats-grid">
            <?php foreach ($stats as $stat): ?>
                <div class="stat-item">
                    <div class="stat-number"><?= e($stat['number']) ?></div>
                    <div class="stat-label"><?= e($stat['label']) ?></div>
                </div>
            <?php endforeach; ?>
        </div>
    </section>
<?php endif; ?>

<!-- 5. Featured Practice Spotlight -->
<?php if ($spotlight): 
    $spot_image = !empty($spotlight['hero_image']) 
        ? BASE_URL . 'admin/uploads/images/' . $spotlight['hero_image'] 
        : 'https://images.unsplash.com/photo-1521791136368-1a8b27477d53?auto=format&fit=crop&w=800&q=80';
?>
    <section class="section-padding">
        <div class="container">
            <div class="featured-cta-block">
                <div class="featured-cta-content">
                    <span class="section-label" style="color:var(--color-accent);">Practice Spotlight</span>
                    <h3><?= e($spotlight['title']) ?></h3>
                    <p><?= e($spotlight['short_description']) ?></p>
                </div>
                <div>
                    <a href="practice.php?slug=<?= e($spotlight['slug']) ?>" class="btn btn-accent">Learn More</a>
                </div>
            </div>
        </div>
    </section>
<?php endif; ?>

<!-- 6. Most Recent News Feed -->
<section class="section-padding bg-light">
    <div class="container">
        <div class="text-center">
            <span class="section-label">Insights</span>
            <h2 class="section-title">Latest News & Articles</h2>
        </div>

        <div class="cards-grid">
            <?php foreach ($latest_news as $art): 
                $art_image = !empty($art['cover_image']) 
                    ? BASE_URL . 'admin/uploads/images/' . $art['cover_image'] 
                    : 'https://images.unsplash.com/photo-1504711434969-e33886168f5c?auto=format&fit=crop&w=600&q=80';
                $art_date = $art['published_date'] ? date('M d, Y', strtotime($art['published_date'])) : 'Recent';
            ?>
                <div class="card">
                    <div class="card-image">
                        <img src="<?= e($art_image) ?>" alt="<?= e($art['title']) ?>">
                    </div>
                    <div class="card-body">
                        <span class="card-category"><?= e($art['category'] ?: 'Insights') ?> — <?= e($art_date) ?></span>
                        <h3 class="card-title"><a href="news-detail.php?slug=<?= e($art['slug']) ?>"><?= e($art['title']) ?></a></h3>
                        <p class="card-excerpt"><?= e($art['excerpt']) ?></p>
                        <a href="news-detail.php?slug=<?= e($art['slug']) ?>" class="card-link">Read Article</a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="text-center" style="margin-top: 4rem;">
            <a href="news.php" class="btn btn-primary">Browse All News</a>
        </div>
    </div>
</section>

<!-- 7. Dynamic Call to Action -->
<section class="section-padding bg-dark text-center" style="background-image: linear-gradient(rgba(7, 21, 38, 0.95), rgba(7, 21, 38, 0.95)), url('https://images.unsplash.com/photo-1486406146926-c627a92ad1ab?auto=format&fit=crop&w=1200&q=80'); background-size: cover; background-position: center;">
    <div class="container" style="max-width: 800px;">
        <span class="section-label"><?= e(get_setting('cta_label', 'Get in Touch')) ?></span>
        <h2 style="color:#FFFFFF; font-size: 2.8rem; margin-bottom: 1.5rem;"><?= e(get_setting('cta_title', 'Ready to discuss your challenges?')) ?></h2>
        <p style="color:#E2E8F0; font-size: 1.2rem; margin-bottom: 2.5rem;"><?= e(get_setting('cta_text', 'Contact our experts today for a confidential consultation tailored to your needs.')) ?></p>
        <a href="<?= e(get_setting('cta_btn_link', 'contact.php')) ?>" class="btn btn-accent"><?= e(get_setting('cta_btn_label', 'Get in Touch')) ?></a>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
