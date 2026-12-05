<?php
/**
 * Glowwell.com — Create / Edit Industry Sector
 */
require_once __DIR__ . '/includes/admin-header.php';
require_once __DIR__ . '/includes/upload-handler.php';

$id = (int)($_GET['id'] ?? 0);
$is_edit = ($id > 0);

$error = '';
$success = '';

// Industry fields state
$title = '';
$slug = '';
$hero_image = '';
$short_description = '';
$content = '';
$is_featured = 0;
$sort_order = 0;
$status = 'published';
$meta_title = '';
$meta_description = '';

if ($is_edit) {
    try {
        $stmt = $db->prepare("SELECT * FROM industries WHERE id = ? LIMIT 1");
        $stmt->execute([$id]);
        $record = $stmt->fetch();
        if ($record) {
            $title = $record['title'];
            $slug = $record['slug'];
            $hero_image = $record['hero_image'];
            $short_description = $record['short_description'];
            $content = $record['content'];
            $is_featured = (int)$record['is_featured'];
            $sort_order = (int)$record['sort_order'];
            $status = $record['status'];
            $meta_title = $record['meta_title'];
            $meta_description = $record['meta_description'];
        } else {
            $is_edit = false;
        }
    } catch (PDOException $e) {
        $error = "Error loading sector details: " . $e->getMessage();
    }
}

// Handle POST submit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf = $_POST['csrf_token'] ?? '';
    if (!verify_csrf_token($csrf)) {
        $error = "Security token validation failed.";
    } else {
        $title = trim($_POST['title'] ?? '');
        $slug = trim($_POST['slug'] ?? '');
        $short_description = trim($_POST['short_description'] ?? '');
        $content = $_POST['content'] ?? '';
        $is_featured = isset($_POST['is_featured']) ? 1 : 0;
        $sort_order = (int)($_POST['sort_order'] ?? 0);
        $status = $_POST['status'] ?? 'published';
        $meta_title = trim($_POST['meta_title'] ?? '');
        $meta_description = trim($_POST['meta_description'] ?? '');

        if (empty($slug)) {
            $slug = slugify($title);
        } else {
            $slug = slugify($slug);
        }

        if (empty($title)) {
            $error = "Industry title is required.";
        } else {
            try {
                // Check slug uniqueness
                $stmtCheck = $db->prepare("SELECT COUNT(*) FROM industries WHERE slug = ? AND id != ?");
                $stmtCheck->execute([$slug, $id]);
                if ($stmtCheck->fetchColumn() > 0) {
                    $error = "An industry sector with this URL slug already exists.";
                } else {
                    // Upload hero image
                    if (!empty($_FILES['hero_image']['name'])) {
                        $upload = handle_admin_upload($_FILES['hero_image'], 'images/');
                        if ($upload['success']) {
                            $hero_image = $upload['filename'];
                        } else {
                            $error = "Hero Image Error: " . $upload['error'];
                        }
                    }

                    if (empty($error)) {
                        if ($is_edit) {
                            $stmtSave = $db->prepare("
                                UPDATE industries 
                                SET title = ?, slug = ?, hero_image = ?, short_description = ?, content = ?, 
                                    is_featured = ?, sort_order = ?, status = ?, meta_title = ?, meta_description = ? 
                                WHERE id = ?
                            ");
                            $stmtSave->execute([
                                $title, $slug, $hero_image, $short_description, $content, 
                                $is_featured, $sort_order, $status, $meta_title, $meta_description, $id
                            ]);
                        } else {
                            $stmtSave = $db->prepare("
                                INSERT INTO industries (
                                    title, slug, hero_image, short_description, content, 
                                    is_featured, sort_order, status, meta_title, meta_description
                                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                            ");
                            $stmtSave->execute([
                                $title, $slug, $hero_image, $short_description, $content, 
                                $is_featured, $sort_order, $status, $meta_title, $meta_description
                            ]);
                        }
                        
                        header("Location: industries.php");
                        exit;
                    }
                }
            } catch (PDOException $e) {
                $error = "Database error saving sector details: " . $e->getMessage();
            }
        }
    }
}
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h3 mb-0 text-gray-800 font-weight-bold"><?= $is_edit ? 'Edit Industry Sector' : 'Add Industry Sector' ?></h1>
    <a href="industries.php" class="btn btn-outline-secondary"><i class="fa-solid fa-arrow-left me-2"></i>Back</a>
</div>

<?php if ($error): ?>
    <div class="alert alert-danger"><?= e($error) ?></div>
<?php endif; ?>

<form action="industry-edit.php<?= $is_edit ? '?id=' . $id : '' ?>" method="POST" enctype="multipart/form-data">
    <?= csrf_field() ?>

    <div class="row g-4">
        <!-- Main Form Content -->
        <div class="col-lg-8">
            <div class="card card-custom p-4">
                <h5 class="fw-bold mb-3 text-primary">Core Details</h5>
                
                <div class="row g-3">
                    <div class="col-12">
                        <label class="form-label fw-semibold">Sector Title *</label>
                        <input type="text" name="title" id="title-input" class="form-control" value="<?= e($title) ?>" required>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold">URL Route Slug</label>
                        <input type="text" name="slug" id="slug-input" class="form-control" value="<?= e($slug) ?>" placeholder="auto-generated">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Hero / Showcase Image</label>
                        <input type="file" name="hero_image" class="form-control">
                        <?php if ($hero_image): ?>
                            <div class="mt-2 d-flex align-items-center">
                                <img src="<?= e(BASE_URL . 'admin/uploads/images/' . $hero_image) ?>" alt="Hero Preview" class="img-thumbnail me-2" style="max-height: 40px;">
                                <span class="text-muted fs-7"><?= e($hero_image) ?></span>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="col-12">
                        <label class="form-label fw-semibold">Short Excerpt / Listing Description * (Max 300 chars)</label>
                        <textarea name="short_description" class="form-control" rows="2" maxlength="300" required><?= e($short_description) ?></textarea>
                    </div>

                    <div class="col-12">
                        <label class="form-label fw-semibold">Full Insights & Service Detail (Rich Text) *</label>
                        <textarea name="content" class="form-control rich-editor"><?= e($content) ?></textarea>
                    </div>
                </div>
            </div>
        </div>

        <!-- Sidebar form settings -->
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
                    <label class="form-label fw-semibold">Sort Order Weight</label>
                    <input type="number" name="sort_order" class="form-control" value="<?= $sort_order ?>">
                </div>

                <div class="form-check mb-3">
                    <input class="form-check-input" type="checkbox" name="is_featured" id="is_featured" value="1" <?= $is_featured ? 'checked' : '' ?>>
                    <label class="form-check-label fw-semibold" for="is_featured">
                        Featured spotlight
                    </label>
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
            <a href="industries.php" class="btn btn-outline-secondary me-2">Cancel</a>
            <button type="submit" class="btn btn-primary">Save Industry Sector</button>
        </div>
    </div>
</form>

<script>
    // Auto slugify helper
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
