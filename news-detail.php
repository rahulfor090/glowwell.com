<?php
/**
 * Glowwell.com — News Article Detail Page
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
    
    // 1. Fetch news article
    $stmt = $db->prepare("SELECT * FROM news WHERE slug = ? AND status = 'published' LIMIT 1");
    $stmt->execute([$slug]);
    $article = $stmt->fetch();
} catch (PDOException $e) {
    $article = null;
}

if (!$article) {
    header("Location: 404.php");
    exit;
}

// 2. Fetch Author Attorney Link (if linked)
$author_link = '';
if (!empty($article['author_attorney_id'])) {
    try {
        $stmtAuth = $db->prepare("SELECT name, slug FROM attorneys WHERE id = ? AND status = 'published' LIMIT 1");
        $stmtAuth->execute([$article['author_attorney_id']]);
        $author_attorney = $stmtAuth->fetch();
        if ($author_attorney) {
            $author_link = 'attorney.php?slug=' . e($author_attorney['slug']);
            $author_display_name = $author_attorney['name'];
        }
    } catch (PDOException $e) {
        // Fallback
    }
}

if (empty($author_link)) {
    $author_display_name = !empty($article['author_name']) ? $article['author_name'] : 'Glowwell Team';
}

// 3. Fetch latest news for sidebar (excluding current article)
try {
    $stmtLatest = $db->prepare("SELECT title, slug, published_date, cover_image FROM news WHERE status = 'published' AND id != ? ORDER BY published_date DESC, id DESC LIMIT 4");
    $stmtLatest->execute([$article['id']]);
    $latest_articles = $stmtLatest->fetchAll();
} catch (PDOException $e) {
    $latest_articles = [];
}

// Pass variables to header
$page_title = $article['title'];
$meta_title = $article['meta_title'];
$meta_desc = $article['meta_description'];

require_once __DIR__ . '/includes/header.php';

$cover_image_url = !empty($article['cover_image'])
    ? BASE_URL . 'admin/uploads/images/' . $article['cover_image']
    : 'https://images.unsplash.com/photo-1504711434969-e33886168f5c?auto=format&fit=crop&w=1200&q=80';

$pub_date = $article['published_date'] ? date('F d, Y', strtotime($article['published_date'])) : 'Recent';
?>

<!-- News Detail Page Hero -->
<section class="page-hero" style="background-image: linear-gradient(rgba(7, 21, 38, 0.8), rgba(7, 21, 38, 0.8)), url('<?= e($cover_image_url) ?>'); background-size: cover; background-position: center;">
    <div class="container page-hero-container">
        <ul class="breadcrumbs">
            <li><a href="index.php">Home</a></li>
            <li><a href="news.php">News & Insights</a></li>
            <li>Article</li>
        </ul>
        <span class="section-label" style="color: var(--color-accent); margin-bottom: 0.5rem;"><?= e($article['category'] ?: 'Insights') ?></span>
        <h1 style="font-size: 2.8rem; line-height: 1.2; max-width: 900px;"><?= e($article['title']) ?></h1>
    </div>
</section>

<!-- Detail Article layout -->
<section class="section-padding">
    <div class="container detail-layout">
        
        <!-- Main Content -->
        <article class="detail-main">
            <!-- Author Byline / Meta -->
            <div style="background-color: var(--color-bg-light); border: 1px solid var(--color-border); padding: 1.2rem 2rem; border-radius: var(--border-radius); display: flex; justify-content: space-between; align-items: center; margin-bottom: 3rem; flex-wrap: wrap; gap:1rem; font-size: 0.95rem;">
                <div>
                    <span style="color:var(--color-text-muted);">Published:</span> <strong><?= e($pub_date) ?></strong>
                </div>
                <div>
                    <span style="color:var(--color-text-muted);">Author:</span>
                    <?php if (!empty($author_link)): ?>
                        <a href="<?= $author_link ?>" style="font-weight: 600; text-decoration: underline;"><?= e($author_display_name) ?></a>
                    <?php else: ?>
                        <strong><?= e($author_display_name) ?></strong>
                    <?php endif; ?>
                </div>
                <?php if (!empty($article['source_name'])): ?>
                    <div>
                        <span style="color:var(--color-text-muted);">Source:</span>
                        <?php if (!empty($article['source_url'])): ?>
                            <a href="<?= e($article['source_url']) ?>" target="_blank" rel="noopener" style="font-weight: 600; text-decoration: underline;"><?= e($article['source_name']) ?></a>
                        <?php else: ?>
                            <strong><?= e($article['source_name']) ?></strong>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Excerpt -->
            <?php if (!empty($article['excerpt'])): ?>
                <p style="font-size: 1.3rem; font-family: var(--font-heading); color: var(--color-primary); line-height: 1.8; margin-bottom: 2.5rem; font-style: italic;">
                    <?= e($article['excerpt']) ?>
                </p>
            <?php endif; ?>

            <!-- Rich Body Content -->
            <div style="line-height: 1.9; font-size: 1.08rem;">
                <?= clean_html($article['content']) ?>
            </div>

            <div style="margin-top: 4rem; border-top: 1px solid var(--color-border); padding-top: 2rem;">
                <a href="news.php" class="btn btn-outline"><i class="fa-solid fa-arrow-left"></i> Back to News & Insights</a>
            </div>
        </article>

        <!-- Sidebar (Latest Insights) -->
        <aside class="detail-sidebar">
            <?php if (!empty($latest_articles)): ?>
                <div class="sidebar-widget">
                    <h3 class="sidebar-widget-title">Latest Insights</h3>
                    <ul style="list-style: none;">
                        <?php foreach ($latest_articles as $lat): 
                            $lat_image = !empty($lat['cover_image']) 
                                ? BASE_URL . 'admin/uploads/images/' . $lat['cover_image'] 
                                : 'https://images.unsplash.com/photo-1504711434969-e33886168f5c?auto=format&fit=crop&w=150&q=80';
                            $lat_date = $lat['published_date'] ? date('M d, Y', strtotime($lat['published_date'])) : 'Recent';
                        ?>
                            <li style="margin-bottom: 1.5rem; display: flex; gap: 1rem; align-items: flex-start;">
                                <div style="width: 70px; height: 70px; border-radius: 4px; overflow:hidden; flex-shrink: 0;">
                                    <img src="<?= e($lat_image) ?>" alt="<?= e($lat['title']) ?>" style="width:100%; height:100%; object-fit:cover;">
                                </div>
                                <div>
                                    <a href="news-detail.php?slug=<?= e($lat['slug']) ?>" style="font-weight: 600; font-size: 0.9rem; line-height: 1.4; display: block; margin-bottom: 0.25rem;">
                                        <?= e($lat['title']) ?>
                                    </a>
                                    <span style="font-size: 0.8rem; color: var(--color-text-muted);"><?= e($lat_date) ?></span>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <!-- Share widget -->
            <div class="sidebar-widget bg-light" style="text-align: center;">
                <h3 class="sidebar-widget-title" style="border-bottom:none; margin-bottom:1rem;">Share This Article</h3>
                <div style="display:flex; justify-content:center; gap:1rem;">
                    <a href="https://www.linkedin.com/shareArticle?mini=true&url=<?= urlencode($canonical_url) ?>&title=<?= urlencode($article['title']) ?>" target="_blank" class="social-icon" style="background-color: #0077b5;"><i class="fa-brands fa-linkedin-in"></i></a>
                    <a href="https://twitter.com/intent/tweet?url=<?= urlencode($canonical_url) ?>&text=<?= urlencode($article['title']) ?>" target="_blank" class="social-icon" style="background-color: #1da1f2;"><i class="fa-brands fa-twitter"></i></a>
                    <a href="https://www.facebook.com/sharer/sharer.php?u=<?= urlencode($canonical_url) ?>" target="_blank" class="social-icon" style="background-color: #1877f2;"><i class="fa-brands fa-facebook-f"></i></a>
                </div>
            </div>
        </aside>

    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
