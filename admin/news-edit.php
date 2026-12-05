<?php
/**
 * Glowwell.com — Create / Edit News Article
 */
require_once __DIR__ . '/includes/admin-header.php';
require_once __DIR__ . '/includes/upload-handler.php';

$id = (int)($_GET['id'] ?? 0);
$is_edit = ($id > 0);

$error = '';
$success = '';

// News fields state
$title = '';
$slug = '';
$category = '';
$is_featured = 0;
$cover_image = '';
$excerpt = '';
$content = '';
$author_name = '';
$author_attorney_id = null;
$source_name = '';
$source_url = '';
$published_date = date('Y-m-d');
$status = 'published';
$meta_title = '';
$meta_description = '';

try {
    $db = DB::connect();
    // Fetch attorneys for author dropdown
    $stmtAtt = $db->query("SELECT id, name FROM attorneys WHERE status = 'published' ORDER BY name ASC");
    $attorneys = $stmtAtt->fetchAll();
} catch (PDOException $e) {
    $attorneys = [];
}

if ($is_edit) {
    try {
        $stmt = $db->prepare("SELECT * FROM news WHERE id = ? LIMIT 1");
        $stmt->execute([$id]);
        $art = $stmt->fetch();
        if ($art) {
            $title = $art['title'];
            $slug = $art['slug'];
            $category = $art['category'];
            $is_featured = (int)$art['is_featured'];
            $cover_image = $art['cover_image'];
            $excerpt = $art['excerpt'];
            $content = $art['content'];
            $author_name = $art['author_name'];
            $author_attorney_id = $art['author_attorney_id'];
            $source_name = $art['source_name'];
            $source_url = $art['source_url'];
            $published_date = $art['published_date'] ?: date('Y-m-d');
            $status = $art['status'];
            $meta_title = $art['meta_title'];
            $meta_description = $art['meta_description'];
        } else {
            $is_edit = false;
        }
    } catch (PDOException $e) {
        $error = "Error loading article details: " . $e->getMessage();
    }
}

// Handle POST submit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf = $_POST['csrf_token'] ?? '';
    if (!verify_csrf_token($csrf)) {
        $error = "Security token verification failed.";
    } else {
        $title = trim($_POST['title'] ?? '');
        $slug = trim($_POST['slug'] ?? '');
        $category = trim($_POST['category'] ?? '');
        $is_featured = isset($_POST['is_featured']) ? 1 : 0;
        $excerpt = trim($_POST['excerpt'] ?? '');
        $content = $_POST['content'] ?? '';
        $author_name = trim($_POST['author_name'] ?? '');
        $author_attorney_id = !empty($_POST['author_attorney_id']) ? (int)$_POST['author_attorney_id'] : null;
        $source_name = trim($_POST['source_name'] ?? '');
        $source_url = trim($_POST['source_url'] ?? '');
        $published_date = trim($_POST['published_date'] ?? date('Y-m-d'));
        $status = $_POST['status'] ?? 'published';
        $meta_title = trim($_POST['meta_title'] ?? '');
        $meta_description = trim($_POST['meta_description'] ?? '');

        if (empty($slug)) {
            $slug = slugify($title);
        } else {
            $slug = slugify($slug);
        }

        if (empty($title)) {
            $error = "Article title is required.";
        } else {
            try {
                // Verify unique slug
                $stmtCheck = $db->prepare("SELECT COUNT(*) FROM news WHERE slug = ? AND id != ?");
                $stmtCheck->execute([$slug, $id]);
                if ($stmtCheck->fetchColumn() > 0) {
                    $error = "An article with this URL slug already exists.";
                } else {
                    // Upload cover image
                    if (!empty($_FILES['cover_image']['name'])) {
                        $upload = handle_admin_upload($_FILES['cover_image'], 'images/');
                        if ($upload['success']) {
                            $cover_image = $upload['filename'];
                        } else {
                            $error = "Cover Image Error: " . $upload['error'];
                        }
                    }

                    if (empty($error)) {
                        if ($is_edit) {
                            $stmtSave = $db->prepare("
                                UPDATE news 
                                SET title = ?, slug = ?, category = ?, is_featured = ?, cover_image = ?, excerpt = ?, 
                                    content = ?, author_name = ?, author_attorney_id = ?, source_name = ?, source_url = ?, 
                                    published_date = ?, status = ?, meta_title = ?, meta_description = ? 
                                WHERE id = ?
                            ");
                            $stmtSave->execute([
                                $title, $slug, $category, $is_featured, $cover_image, $excerpt, 
                                $content, $author_name, $author_attorney_id, $source_name, $source_url, 
                                $published_date, $status, $meta_title, $meta_description, $id
                            ]);
                        } else {
                            $stmtSave = $db->prepare("
                                INSERT INTO news (
                                    title, slug, category, is_featured, cover_image, excerpt, 
                                    content, author_name, author_attorney_id, source_name, source_url, 
                                    published_date, status, meta_title, meta_description
                                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                            ");
                            $stmtSave->execute([
                                $title, $slug, $category, $is_featured, $cover_image, $excerpt, 
                                $content, $author_name, $author_attorney_id, $source_name, $source_url, 
                                $published_date, $status, $meta_title, $meta_description
                            ]);
                        }
                        
                        header("Location: news.php");
                        exit;
                    }
                }
            } catch (PDOException $e) {
                $error = "Database error saving news article: " . $e->getMessage();
            }
        }
    }
}
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h3 mb-0 text-gray-800 font-weight-bold"><?= $is_edit ? 'Edit Article' : 'Write New Article' ?></h1>
    <a href="news.php" class="btn btn-outline-secondary"><i class="fa-solid fa-arrow-left me-2"></i>Back</a>
</div>

<?php if ($error): ?>
    <div class="alert alert-danger"><?= e($error) ?></div>
<?php endif; ?>

<form action="news-edit.php<?= $is_edit ? '?id=' . $id : '' ?>" method="POST" enctype="multipart/form-data">
    <?= csrf_field() ?>

    <div class="row g-4">
        <!-- Main editor fields -->
        <div class="col-lg-8">
            <div class="card card-custom p-4">
                <h5 class="fw-bold mb-3 text-primary">Article Content</h5>
                
                <div class="row g-3">
                    <div class="col-12">
                        <label class="form-label fw-semibold">Article Title *</label>
                        <input type="text" name="title" id="title-input" class="form-control" value="<?= e($title) ?>" required>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold">URL Route Slug</label>
                        <input type="text" name="slug" id="slug-input" class="form-control" value="<?= e($slug) ?>" placeholder="auto-generated">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Cover Image</label>
                        <input type="file" name="cover_image" class="form-control">
                        <?php if ($cover_image): ?>
                            <div class="mt-2 d-flex align-items-center">
                                <img src="<?= e(BASE_URL . 'admin/uploads/images/' . $cover_image) ?>" alt="Cover Preview" class="img-thumbnail me-2" style="max-height: 40px;">
                                <span class="text-muted fs-7"><?= e($cover_image) ?></span>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="col-12">
                        <label class="form-label fw-semibold">Excerpt / Summary Description * (Displays in news feed list cards)</label>
                        <textarea name="excerpt" class="form-control" rows="3" required><?= e($excerpt) ?></textarea>
                    </div>

                    <div class="col-12">
                        <label class="form-label fw-semibold">Full Article Body Content (Rich Text) *</label>
                        <textarea name="content" class="form-control rich-editor"><?= e($content) ?></textarea>
                    </div>
                </div>
            </div>
        </div>

        <!-- Sidebar publishing controls -->
        <div class="col-lg-4">
            <div class="card card-custom p-4 mb-4">
                <h5 class="fw-bold mb-3 text-primary">Publish Controls</h5>

                <div class="mb-3">
                    <label class="form-label fw-semibold">Publish Status</label>
                    <select name="status" class="form-select">
                        <option value="published" <?= $status === 'published' ? 'selected' : '' ?>>Published</option>
                        <option value="draft" <?= $status === 'draft' ? 'selected' : '' ?>>Draft</option>
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-semibold">Published Date</label>
                    <input type="date" name="published_date" class="form-control" value="<?= e($published_date) ?>">
                </div>

                <div class="mb-3">
                    <label class="form-label fw-semibold">Category (e.g. Insights, Guides, News)</label>
                    <input type="text" name="category" class="form-control" value="<?= e($category) ?>" placeholder="Insights" list="category-options">
                    <datalist id="category-options">
                        <option value="Insights">
                        <option value="News">
                        <option value="Press Releases">
                        <option value="Guides">
                    </datalist>
                </div>

                <div class="form-check mb-3">
                    <input class="form-check-input" type="checkbox" name="is_featured" id="is_featured" value="1" <?= $is_featured ? 'checked' : '' ?>>
                    <label class="form-check-label fw-semibold" for="is_featured">
                        Featured / Spotlight card
                    </label>
                </div>
            </div>

            <!-- Bylines and Sources -->
            <div class="card card-custom p-4 mb-4">
                <h5 class="fw-bold mb-3 text-primary">Byline & References</h5>

                <div class="mb-3">
                    <label class="form-label fw-semibold">Author Attorney Link (Optional)</label>
                    <select name="author_attorney_id" class="form-select">
                        <option value="">-- No Attorney profile (Plain Text Byline) --</option>
                        <?php foreach ($attorneys as $att): ?>
                            <option value="<?= $att['id'] ?>" <?= $author_attorney_id == $att['id'] ? 'selected' : '' ?>>
                                <?= e($att['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-semibold">Author Name Byline (Plain Text)</label>
                    <input type="text" name="author_name" class="form-control" value="<?= e($author_name) ?>" placeholder="e.g. Sarah Jenkins">
                </div>

                <div class="mb-3">
                    <label class="form-label fw-semibold">External Press Reference Name (Optional)</label>
                    <input type="text" name="source_name" class="form-control" value="<?= e($source_name) ?>" placeholder="e.g. Financial Times">
                </div>

                <div class="mb-3">
                    <label class="form-label fw-semibold">External Press Reference URL (Optional)</label>
                    <input type="url" name="source_url" class="form-control" value="<?= e($source_url) ?>" placeholder="https://">
                </div>
            </div>

            <!-- SEO settings -->
            <div class="card card-custom p-4">
                <h5 class="fw-bold mb-3 text-primary">SEO Settings</h5>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Meta Title</label>
                    <input type="text" name="meta_title" class="form-control" value="<?= e($meta_title) ?>">
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Meta Description</label>
                    <textarea name="meta_description" class="form-control" rows="3"><?= e($meta_description) ?></textarea>
                </div>
            </div>
        </div>
    </div>

    <!-- Actions -->
    <div class="row mt-4">
        <div class="col-12 text-end">
            <a href="news.php" class="btn btn-outline-secondary me-2">Cancel</a>
            <button type="submit" class="btn btn-primary">Save Article</button>
        </div>
    </div>
</form>

<script>
    // Auto-slugify
    const titleInput = document.getElementById('title-input');
    const slugInput = document.getElementById('slug-input');
    if (titleInput && slugInput) {
        titleInput.addEventListener('input', () => {
            if (!slugInput.value) {
                let slug = titleInput.value.toLowerCase()
                    .replace(/[^a-z0-9\s-]/g, '')
                    .replace(/\s+/g, '-')
                    .replace(/-+/g, '-');
                slugInput.placeholder = slug;
            }
        });
    }
</script>

<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>
