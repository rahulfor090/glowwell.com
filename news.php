<?php
/**
 * Glowwell.com — News & Insights Listing
 */
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';

$page_title = "News & Insights";

// Filters & Pagination Settings
$category = isset($_GET['category']) ? trim($_GET['category']) : '';
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$limit = 8;
$offset = ($page - 1) * $limit;

try {
    $db = DB::connect();

    // Fetch unique categories for sidebar filter
    $stmtCats = $db->query("SELECT DISTINCT category FROM news WHERE status = 'published' AND category != '' ORDER BY category ASC");
    $categories = $stmtCats->fetchAll(PDO::FETCH_COLUMN) ?: [];

    // Base queries for dynamic filtering
    $where_clauses = ["status = 'published'"];
    $params = [];

    if (!empty($category)) {
        $where_clauses[] = "category = ?";
        $params[] = $category;
    }

    if (!empty($search)) {
        $where_clauses[] = "(title LIKE ? OR excerpt LIKE ? OR content LIKE ?)";
        $search_term = "%$search%";
        $params[] = $search_term;
        $params[] = $search_term;
        $params[] = $search_term;
    }

    $where_sql = implode(" AND ", $where_clauses);

    // Count query for pagination calculation
    $stmtCount = $db->prepare("SELECT COUNT(*) FROM news WHERE $where_sql");
    $stmtCount->execute($params);
    $total_articles = $stmtCount->fetchColumn();
    $total_pages = ceil($total_articles / $limit);

    // Select articles query
    $stmtNews = $db->prepare("
        SELECT slug, title, category, cover_image, excerpt, published_date 
        FROM news 
        WHERE $where_sql 
        ORDER BY published_date DESC, id DESC 
        LIMIT $limit OFFSET $offset
    ");
    $stmtNews->execute($params);
    $articles = $stmtNews->fetchAll();

    // If page 1 and no search/category active, grab the most featured/recent article as a banner spotlight
    $featured_article = null;
    if ($page === 1 && empty($category) && empty($search) && !empty($articles)) {
        $featured_article = array_shift($articles); // extract first
    }
} catch (PDOException $e) {
    $categories = [];
    $articles = [];
    $total_pages = 1;
    $featured_article = null;
}

require_once __DIR__ . '/includes/header.php';
?>

<!-- Page Hero -->
<section class="page-hero" style="background-image: linear-gradient(rgba(7, 21, 38, 0.85), rgba(7, 21, 38, 0.85)), url('https://images.unsplash.com/photo-1504711434969-e33886168f5c?auto=format&fit=crop&w=1200&q=80'); background-size: cover; background-position: center;">
    <div class="container page-hero-container">
        <ul class="breadcrumbs">
            <li><a href="index.php">Home</a></li>
            <li>News & Insights</li>
        </ul>
        <h1>News & Insights</h1>
    </div>
</section>

<!-- News Listing Layout -->
<section class="section-padding">
    <div class="container detail-layout">
        
        <!-- Main News Block -->
        <div class="detail-main" style="margin-top: 0;">
            
            <!-- Featured Banner (Spotlight) -->
            <?php if ($featured_article): 
                $feat_image = !empty($featured_article['cover_image']) 
                    ? BASE_URL . 'admin/uploads/images/' . $featured_article['cover_image'] 
                    : 'https://images.unsplash.com/photo-1504711434969-e33886168f5c?auto=format&fit=crop&w=800&q=80';
                $feat_date = $featured_article['published_date'] ? date('M d, Y', strtotime($featured_article['published_date'])) : 'Recent';
            ?>
                <div style="background-color: var(--color-bg-light); border-radius: var(--border-radius); overflow:hidden; box-shadow: var(--shadow-subtle); margin-bottom: 4rem; display: grid; grid-template-columns: 1fr; gap:0;">
                    <div style="height: 380px; overflow:hidden;">
                        <img src="<?= e($feat_image) ?>" alt="<?= e($featured_article['title']) ?>" style="width:100%; height:100%; object-fit:cover;">
                    </div>
                    <div style="padding: 2.5rem;">
                        <span class="card-category" style="font-size: 0.85rem;"><?= e($featured_article['category'] ?: 'Insights') ?> — <?= e($feat_date) ?></span>
                        <h2 style="font-size: 2rem; margin-top: 0.5rem; margin-bottom: 1rem;">
                            <a href="news-detail.php?slug=<?= e($featured_article['slug']) ?>"><?= e($featured_article['title']) ?></a>
                        </h2>
                        <p style="font-size: 1.05rem; margin-bottom: 2rem;"><?= e($featured_article['excerpt']) ?></p>
                        <a href="news-detail.php?slug=<?= e($featured_article['slug']) ?>" class="btn btn-primary">Read Full Insight</a>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Articles Grid -->
            <div class="cards-grid" style="grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 2rem;">
                <?php if (!empty($articles)): ?>
                    <?php foreach ($articles as $art): 
                        $art_image = !empty($art['cover_image']) 
                            ? BASE_URL . 'admin/uploads/images/' . $art['cover_image'] 
                            : 'https://images.unsplash.com/photo-1504711434969-e33886168f5c?auto=format&fit=crop&w=600&q=80';
                        $art_date = $art['published_date'] ? date('M d, Y', strtotime($art['published_date'])) : 'Recent';
                    ?>
                        <div class="card">
                            <div class="card-image" style="height: 180px;">
                                <img src="<?= e($art_image) ?>" alt="<?= e($art['title']) ?>">
                            </div>
                            <div class="card-body" style="padding: 1.5rem;">
                                <span class="card-category"><?= e($art['category'] ?: 'Insights') ?> — <?= e($art_date) ?></span>
                                <h3 class="card-title" style="font-size: 1.25rem; margin-bottom: 0.75rem;">
                                    <a href="news-detail.php?slug=<?= e($art['slug']) ?>"><?= e($art['title']) ?></a>
                                </h3>
                                <p class="card-excerpt" style="font-size: 0.9rem; margin-bottom: 1.5rem;"><?= e($art['excerpt']) ?></p>
                                <a href="news-detail.php?slug=<?= e($art['slug']) ?>" class="card-link" style="font-size:0.8rem;">Read Article</a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <?php if (!$featured_article): ?>
                        <p>No insights found matching your filters.</p>
                    <?php endif; ?>
                <?php endif; ?>
            </div>

            <!-- Pagination list -->
            <?php if ($total_pages > 1): ?>
                <ul class="pagination">
                    <?php for ($i = 1; $i <= $total_pages; $i++): 
                        $query_args = $_GET;
                        $query_args['page'] = $i;
                        $page_url = 'news.php?' . http_build_query($query_args);
                    ?>
                        <li>
                            <a href="<?= e($page_url) ?>" class="page-num <?= $page === $i ? 'active' : '' ?>">
                                <?= $i ?>
                            </a>
                        </li>
                    <?php endfor; ?>
                </ul>
            <?php endif; ?>

        </div>

        <!-- Sidebar Widgets -->
        <aside class="detail-sidebar">
            
            <!-- Search Widget -->
            <div class="sidebar-widget">
                <h3 class="sidebar-widget-title">Search Insights</h3>
                <form action="news.php" method="GET" style="display: flex;">
                    <input type="text" name="search" class="form-control" placeholder="Type keyword..." value="<?= e($search) ?>" style="border-radius: 4px 0 0 4px; margin-bottom: 0;">
                    <?php if (!empty($category)): ?>
                        <input type="hidden" name="category" value="<?= e($category) ?>">
                    <?php endif; ?>
                    <button type="submit" class="btn btn-primary" style="border-radius: 0 4px 4px 0; padding: 0.5rem 1rem;"><i class="fa-solid fa-magnifying-glass"></i></button>
                </form>
                <?php if (!empty($search) || !empty($category)): ?>
                    <a href="news.php" style="display: block; margin-top: 1rem; font-size: 0.85rem; color: var(--color-accent); font-weight:600;"><i class="fa-solid fa-xmark"></i> Clear Filters</a>
                <?php endif; ?>
            </div>

            <!-- Categories Widget -->
            <?php if (!empty($categories)): ?>
                <div class="sidebar-widget">
                    <h3 class="sidebar-widget-title">Categories</h3>
                    <ul style="list-style: none;">
                        <li style="margin-bottom: 0.5rem; border-bottom: 1px solid var(--color-border); padding-bottom: 0.5rem;">
                            <a href="news.php<?= !empty($search) ? '?search='.e($search) : '' ?>" style="font-weight: <?= empty($category) ? '600; color:var(--color-accent);' : '500;' ?>">
                                All Categories
                            </a>
                        </li>
                        <?php foreach ($categories as $cat): 
                            $cat_url = 'news.php?category=' . urlencode($cat) . (!empty($search) ? '&search='.urlencode($search) : '');
                        ?>
                            <li style="margin-bottom: 0.5rem; border-bottom: 1px solid var(--color-border); padding-bottom: 0.5rem;">
                                <a href="<?= e($cat_url) ?>" style="font-weight: <?= $category === $cat ? '600; color:var(--color-accent);' : '500;' ?>">
                                    <?= e($cat) ?>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

        </aside>

    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
