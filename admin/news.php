<?php
/**
 * Glowwell.com — Admin News Directory
 */
require_once __DIR__ . '/includes/admin-header.php';

$success = '';
$error = '';

// Handle Delete Request
if (isset($_GET['action']) && $_GET['action'] === 'delete') {
    $id = (int)($_GET['id'] ?? 0);
    $token = $_GET['csrf_token'] ?? '';

    if (!verify_csrf_token($token)) {
        $error = "Security token mismatch.";
    } else {
        try {
            $stmt = $db->prepare("DELETE FROM news WHERE id = ?");
            $stmt->execute([$id]);
            $success = "News article deleted successfully.";
        } catch (PDOException $e) {
            $error = "Database error: " . $e->getMessage();
        }
    }
}

// Filters
$category_filter = isset($_GET['category']) ? trim($_GET['category']) : '';
$status_filter = isset($_GET['status']) ? trim($_GET['status']) : '';
$search_query = isset($_GET['search']) ? trim($_GET['search']) : '';

try {
    // Fetch unique categories for dropdown filter
    $stmtCats = $db->query("SELECT DISTINCT category FROM news WHERE category != '' ORDER BY category ASC");
    $categories = $stmtCats->fetchAll(PDO::FETCH_COLUMN) ?: [];

    // Build filtered query
    $where_clauses = ["1=1"];
    $params = [];

    if (!empty($category_filter)) {
        $where_clauses[] = "category = ?";
        $params[] = $category_filter;
    }

    if (!empty($status_filter)) {
        $where_clauses[] = "status = ?";
        $params[] = $status_filter;
    }

    if (!empty($search_query)) {
        $where_clauses[] = "title LIKE ?";
        $params[] = "%$search_query%";
    }

    $where_sql = implode(" AND ", $where_clauses);
    $stmtNews = $db->prepare("
        SELECT id, title, category, is_featured, published_date, status, cover_image, slug 
        FROM news 
        WHERE $where_sql 
        ORDER BY published_date DESC, id DESC
    ");
    $stmtNews->execute($params);
    $articles = $stmtNews->fetchAll();
} catch (PDOException $e) {
    $categories = [];
    $articles = [];
    $error = "Failed to load directory: " . $e->getMessage();
}
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h3 mb-0 text-gray-800 font-weight-bold">News & Insights Directory</h1>
    <a href="news-edit.php" class="btn btn-primary"><i class="fa-solid fa-plus me-2"></i>Write New Article</a>
</div>

<?php if ($success): ?>
    <div class="alert alert-success"><?= e($success) ?></div>
<?php endif; ?>
<?php if ($error): ?>
    <div class="alert alert-danger"><?= e($error) ?></div>
<?php endif; ?>

<!-- Filters Form -->
<div class="card card-custom mb-4 p-3 bg-light">
    <form action="news.php" method="GET" class="row g-3 align-items-end">
        <div class="col-md-4">
            <label class="form-label fs-7 fw-bold">Search Title</label>
            <input type="text" name="search" class="form-control form-control-sm" placeholder="Title keywords..." value="<?= e($search_query) ?>">
        </div>
        <div class="col-md-3">
            <label class="form-label fs-7 fw-bold">Category</label>
            <select name="category" class="form-select form-select-sm">
                <option value="">All Categories</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?= e($cat) ?>" <?= $category_filter === $cat ? 'selected' : '' ?>><?= e($cat) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label fs-7 fw-bold">Publish State</label>
            <select name="status" class="form-select form-select-sm">
                <option value="">All Statuses</option>
                <option value="published" <?= $status_filter === 'published' ? 'selected' : '' ?>>Published</option>
                <option value="draft" <?= $status_filter === 'draft' ? 'selected' : '' ?>>Draft</option>
            </select>
        </div>
        <div class="col-md-2">
            <button type="submit" class="btn btn-sm btn-primary w-100"><i class="fa-solid fa-filter me-1"></i> Filter</button>
        </div>
    </form>
</div>

<!-- Articles Table -->
<div class="card card-custom">
    <div class="card-body">
        <?php if (!empty($articles)): ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Cover Image</th>
                            <th>Article Title</th>
                            <th>Category</th>
                            <th>Published Date</th>
                            <th>Featured</th>
                            <th>Status</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($articles as $art): 
                            $cover_url = !empty($art['cover_image']) 
                                ? BASE_URL . 'admin/uploads/images/' . $art['cover_image'] 
                                : 'https://images.unsplash.com/photo-1504711434969-e33886168f5c?auto=format&fit=crop&w=100&q=80';
                            $pub_date = $art['published_date'] ? date('M d, Y', strtotime($art['published_date'])) : 'Recent';
                        ?>
                            <tr>
                                <td>
                                    <img src="<?= e($cover_url) ?>" alt="<?= e($art['title']) ?>" class="img-thumbnail" style="max-height: 40px; max-width: 60px; object-fit: cover;">
                                </td>
                                <td><strong><?= e($art['title']) ?></strong><br><small class="text-muted">Slug: <?= e($art['slug']) ?></small></td>
                                <td><span class="badge bg-secondary"><?= e($art['category'] ?: 'Uncategorized') ?></span></td>
                                <td><?= e($pub_date) ?></td>
                                <td>
                                    <?php if ($art['is_featured']): ?>
                                        <span class="badge bg-warning text-dark"><i class="fa-solid fa-star"></i> Featured</span>
                                    <?php else: ?>
                                        <span class="text-muted">—</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($art['status'] === 'published'): ?>
                                        <span class="badge bg-success">Published</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">Draft</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end">
                                    <a href="<?= e(BASE_URL) ?>news-detail.php?slug=<?= e($art['slug']) ?>" target="_blank" class="btn btn-sm btn-outline-secondary me-1"><i class="fa-solid fa-eye"></i> View</a>
                                    <a href="news-edit.php?id=<?= $art['id'] ?>" class="btn btn-sm btn-outline-primary me-1"><i class="fa-solid fa-pen"></i> Edit</a>
                                    <a href="news.php?action=delete&id=<?= $art['id'] ?>&csrf_token=<?= e(generate_csrf_token()) ?>" 
                                       class="btn btn-sm btn-outline-danger" 
                                       onclick="return confirm('Are you sure you want to delete this article?')">
                                       <i class="fa-solid fa-trash"></i> Delete
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <p class="text-center text-muted my-4">No articles matches your query filters. Click "Write New Article" to post one.</p>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>
