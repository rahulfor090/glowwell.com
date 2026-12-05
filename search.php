<?php
/**
 * Glowwell.com — Dynamic Site-Wide Search
 */
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';

$query = isset($_GET['q']) ? trim($_GET['q']) : '';
$page_title = "Search Results for '" . e($query) . "'";

$results = [
    'pages' => [],
    'practices' => [],
    'industries' => [],
    'attorneys' => [],
    'news' => []
];

$total_results = 0;

if (!empty($query)) {
    $term = "%$query%";
    try {
        $db = DB::connect();

        // 1. Search Pages
        $stmtPage = $db->prepare("SELECT title, slug, content FROM pages WHERE status = 'published' AND (title LIKE ? OR content LIKE ?) LIMIT 10");
        $stmtPage->execute([$term, $term]);
        $results['pages'] = $stmtPage->fetchAll();
        $total_results += count($results['pages']);

        // 2. Search Practices
        $stmtPrac = $db->prepare("SELECT title, slug, short_description FROM practices WHERE status = 'published' AND (title LIKE ? OR short_description LIKE ? OR intro LIKE ?) LIMIT 10");
        $stmtPrac->execute([$term, $term, $term]);
        $results['practices'] = $stmtPrac->fetchAll();
        $total_results += count($results['practices']);

        // 3. Search Industries
        $stmtInd = $db->prepare("SELECT title, slug, short_description FROM industries WHERE status = 'published' AND (title LIKE ? OR short_description LIKE ? OR content LIKE ?) LIMIT 10");
        $stmtInd->execute([$term, $term, $term]);
        $results['industries'] = $stmtInd->fetchAll();
        $total_results += count($results['industries']);

        // 4. Search Attorneys
        $stmtAtt = $db->prepare("SELECT name AS title, slug, designation AS short_description FROM attorneys WHERE status = 'published' AND (name LIKE ? OR designation LIKE ? OR bio LIKE ?) LIMIT 10");
        $stmtAtt->execute([$term, $term, $term]);
        $results['attorneys'] = $stmtAtt->fetchAll();
        $total_results += count($results['attorneys']);

        // 5. Search News
        $stmtNews = $db->prepare("SELECT title, slug, excerpt AS short_description FROM news WHERE status = 'published' AND (title LIKE ? OR excerpt LIKE ? OR content LIKE ?) LIMIT 10");
        $stmtNews->execute([$term, $term, $term]);
        $results['news'] = $stmtNews->fetchAll();
        $total_results += count($results['news']);

    } catch (PDOException $e) {
        // Log error
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<!-- Page Hero -->
<section class="page-hero" style="background-image: linear-gradient(rgba(7, 21, 38, 0.85), rgba(7, 21, 38, 0.85)), url('https://images.unsplash.com/photo-1454165804606-c3d57bc86b40?auto=format&fit=crop&w=1200&q=80'); background-size: cover; background-position: center;">
    <div class="container page-hero-container">
        <ul class="breadcrumbs">
            <li><a href="index.php">Home</a></li>
            <li>Search</li>
        </ul>
        <h1>Search Results</h1>
    </div>
</section>

<!-- Search Results Display -->
<section class="section-padding">
    <div class="container" style="max-width: 900px;">
        <div style="margin-bottom: 3.5rem;">
            <form action="search.php" method="GET" style="display: flex; gap: 1rem; border: 1px solid var(--color-border); padding: 0.5rem; border-radius: var(--border-radius); background:var(--color-bg-light);">
                <input type="text" name="q" class="form-control" placeholder="Search keywords..." value="<?= e($query) ?>" style="margin-bottom:0; border:none; background:transparent;" required>
                <button type="submit" class="btn btn-primary">New Search</button>
            </form>
            <p style="margin-top: 1rem; font-size: 0.95rem; color:var(--color-text-muted);">
                Found <strong><?= $total_results ?></strong> matching items for "<strong><?= e($query) ?></strong>".
            </p>
        </div>

        <?php if ($total_results > 0): ?>
            
            <!-- 1. Practices Results -->
            <?php if (!empty($results['practices'])): ?>
                <h3 style="font-size: 1.5rem; border-bottom: 2px solid var(--color-accent); padding-bottom: 0.5rem; margin-bottom: 1.5rem;">Practice Specialties</h3>
                <div style="margin-bottom: 3rem;">
                    <?php foreach ($results['practices'] as $item): ?>
                        <div style="margin-bottom: 1.5rem;">
                            <h4><a href="practice.php?slug=<?= e($item['slug']) ?>" style="text-decoration: underline;"><?= e($item['title']) ?></a></h4>
                            <p style="font-size:0.95rem; margin-bottom:0.25rem;"><?= e($item['short_description']) ?></p>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <!-- 2. Industries Results -->
            <?php if (!empty($results['industries'])): ?>
                <h3 style="font-size: 1.5rem; border-bottom: 2px solid var(--color-accent); padding-bottom: 0.5rem; margin-bottom: 1.5rem;">Industries We Serve</h3>
                <div style="margin-bottom: 3rem;">
                    <?php foreach ($results['industries'] as $item): ?>
                        <div style="margin-bottom: 1.5rem;">
                            <h4><a href="industry.php?slug=<?= e($item['slug']) ?>" style="text-decoration: underline;"><?= e($item['title']) ?></a></h4>
                            <p style="font-size:0.95rem; margin-bottom:0.25rem;"><?= e($item['short_description']) ?></p>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <!-- 3. Attorneys Results -->
            <?php if (!empty($results['attorneys'])): ?>
                <h3 style="font-size: 1.5rem; border-bottom: 2px solid var(--color-accent); padding-bottom: 0.5rem; margin-bottom: 1.5rem;">Our Professionals</h3>
                <div style="margin-bottom: 3rem;">
                    <?php foreach ($results['attorneys'] as $item): ?>
                        <div style="margin-bottom: 1.5rem;">
                            <h4><a href="attorney.php?slug=<?= e($item['slug']) ?>" style="text-decoration: underline;"><?= e($item['title']) ?></a></h4>
                            <p style="font-size:0.95rem; margin-bottom:0.25rem;"><?= e($item['short_description']) ?></p>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <!-- 4. News Results -->
            <?php if (!empty($results['news'])): ?>
                <h3 style="font-size: 1.5rem; border-bottom: 2px solid var(--color-accent); padding-bottom: 0.5rem; margin-bottom: 1.5rem;">Articles & Insights</h3>
                <div style="margin-bottom: 3rem;">
                    <?php foreach ($results['news'] as $item): ?>
                        <div style="margin-bottom: 1.5rem;">
                            <h4><a href="news-detail.php?slug=<?= e($item['slug']) ?>" style="text-decoration: underline;"><?= e($item['title']) ?></a></h4>
                            <p style="font-size:0.95rem; margin-bottom:0.25rem;"><?= e($item['short_description']) ?></p>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <!-- 5. Static Pages Results -->
            <?php if (!empty($results['pages'])): ?>
                <h3 style="font-size: 1.5rem; border-bottom: 2px solid var(--color-accent); padding-bottom: 0.5rem; margin-bottom: 1.5rem;">Information Pages</h3>
                <div style="margin-bottom: 3rem;">
                    <?php foreach ($results['pages'] as $item): ?>
                        <div style="margin-bottom: 1.5rem;">
                            <h4><a href="page.php?slug=<?= e($item['slug']) ?>" style="text-decoration: underline;"><?= e($item['title']) ?></a></h4>
                            <p style="font-size:0.95rem; margin-bottom:0.25rem;">Static content match.</p>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

        <?php else: ?>
            <div style="text-align: center; padding: 4rem 0;">
                <i class="fa-solid fa-face-frown" style="font-size: 3rem; color: var(--color-accent); margin-bottom: 1.5rem;"></i>
                <p style="font-size:1.15rem;">No results found matching "<strong><?= e($query) ?></strong>". Try searching for "patent" or "merger".</p>
            </div>
        <?php endif; ?>

    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
