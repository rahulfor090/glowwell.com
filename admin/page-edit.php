<?php
/**
 * Glowwell.com — Create / Edit Static Page
 */
require_once __DIR__ . '/includes/admin-header.php';
require_once __DIR__ . '/includes/upload-handler.php';

$id = (int)($_GET['id'] ?? 0);
$is_edit = ($id > 0);

$error = '';
$success = '';

// Form state
$title = '';
$slug = '';
$content = '';
$hero_image = '';
$meta_title = '';
$meta_description = '';
$status = 'published';

// Fetch record if editing
if ($is_edit) {
    try {
        $stmt = $db->prepare("SELECT * FROM pages WHERE id = ? LIMIT 1");
        $stmt->execute([$id]);
        $record = $stmt->fetch();
        if ($record) {
            $title = $record['title'];
            $slug = $record['slug'];
            $content = $record['content'];
            $hero_image = $record['hero_image'];
            $meta_title = $record['meta_title'];
            $meta_description = $record['meta_description'];
            $status = $record['status'];
        } else {
            $is_edit = false; // Reset to create if record missing
        }
    } catch (PDOException $e) {
        $error = "Error loading record: " . $e->getMessage();
    }
}

// Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf = $_POST['csrf_token'] ?? '';
    if (!verify_csrf_token($csrf)) {
        $error = "Security token validation failed.";
    } else {
        $title = trim($_POST['title'] ?? '');
        $slug = trim($_POST['slug'] ?? '');
        $content = $_POST['content'] ?? ''; // Keep raw editor HTML
        $meta_title = trim($_POST['meta_title'] ?? '');
        $meta_description = trim($_POST['meta_description'] ?? '');
        $status = $_POST['status'] ?? 'published';

        // Auto-generate slug if empty
        if (empty($slug)) {
            $slug = slugify($title);
        } else {
            $slug = slugify($slug);
        }

        if (empty($title)) {
            $error = "Page title is required.";
        } else {
            try {
                // Verify unique slug
                $stmtCheck = $db->prepare("SELECT COUNT(*) FROM pages WHERE slug = ? AND id != ?");
                $stmtCheck->execute([$slug, $id]);
                if ($stmtCheck->fetchColumn() > 0) {
                    $error = "A page with this URL slug already exists. Please choose a different slug.";
                } else {
                    // Handle image upload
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
                                UPDATE pages 
                                SET title = ?, slug = ?, content = ?, hero_image = ?, meta_title = ?, meta_description = ?, status = ? 
                                WHERE id = ?
                            ");
                            $stmtSave->execute([$title, $slug, $content, $hero_image, $meta_title, $meta_description, $status, $id]);
                        } else {
                            $stmtSave = $db->prepare("
                                INSERT INTO pages (title, slug, content, hero_image, meta_title, meta_description, status) 
                                VALUES (?, ?, ?, ?, ?, ?, ?)
                            ");
                            $stmtSave->execute([$title, $slug, $content, $hero_image, $meta_title, $meta_description, $status]);
                        }
                        
                        header("Location: pages.php");
                        exit;
                    }
                }
            } catch (PDOException $e) {
                $error = "Database error saving page: " . $e->getMessage();
            }
        }
    }
}
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h3 mb-0 text-gray-800 font-weight-bold"><?= $is_edit ? 'Edit Page' : 'Create Static Page' ?></h1>
    <a href="pages.php" class="btn btn-outline-secondary"><i class="fa-solid fa-arrow-left me-2"></i>Back to Pages</a>
</div>

<?php if ($error): ?>
    <div class="alert alert-danger"><?= e($error) ?></div>
<?php endif; ?>

<div class="card card-custom">
    <div class="card-body p-4">
        <form action="page-edit.php<?= $is_edit ? '?id=' . $id : '' ?>" method="POST" enctype="multipart/form-data">
            <?= csrf_field() ?>

            <div class="row g-3">
                <!-- Title -->
                <div class="col-md-8">
                    <label class="form-label fw-semibold">Page Title *</label>
                    <input type="text" name="title" id="title-input" class="form-control" value="<?= e($title) ?>" placeholder="e.g. Terms of Service" required>
                </div>
                
                <!-- Status -->
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Status</label>
                    <select name="status" class="form-select">
                        <option value="published" <?= $status === 'published' ? 'selected' : '' ?>>Published</option>
                        <option value="draft" <?= $status === 'draft' ? 'selected' : '' ?>>Draft / Hidden</option>
                    </select>
                </div>

                <!-- Slug -->
                <div class="col-md-6">
                    <label class="form-label fw-semibold">URL Route Slug (autogenerated if empty)</label>
                    <div class="input-group">
                        <span class="input-group-text"><?= e(BASE_URL) ?>page.php?slug=</span>
                        <input type="text" name="slug" id="slug-input" class="form-control" value="<?= e($slug) ?>" placeholder="terms-of-service">
                    </div>
                </div>

                <!-- Hero Image -->
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Hero Banner Image</label>
                    <input type="file" name="hero_image" class="form-control">
                    <?php if ($hero_image): ?>
                        <div class="mt-2 align-items-center d-flex">
                            <img src="<?= e(BASE_URL . 'admin/uploads/images/' . $hero_image) ?>" alt="Preview" class="img-thumbnail me-2" style="max-height: 40px;">
                            <span class="text-muted fs-7"><?= e($hero_image) ?></span>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Content (Rich Text Editor) -->
                <div class="col-12">
                    <label class="form-label fw-semibold">Body Content (Rich Text) *</label>
                    <textarea name="content" class="form-control rich-editor"><?= e($content) ?></textarea>
                </div>

                <!-- SEO Metadata -->
                <div class="col-12 mt-5">
                    <h5 class="fw-bold border-bottom pb-2 mb-3">SEO Metadata (Optional Override)</h5>
                </div>

                <div class="col-md-6">
                    <label class="form-label fw-semibold">Meta Title</label>
                    <input type="text" name="meta_title" class="form-control" value="<?= e($meta_title) ?>" placeholder="e.g. Terms of Service | Glowwell">
                </div>

                <div class="col-md-6">
                    <label class="form-label fw-semibold">Meta Description</label>
                    <textarea name="meta_description" class="form-control" rows="2" placeholder="Brief page summary..."><?= e($meta_description) ?></textarea>
                </div>
            </div>

            <!-- Submit Button -->
            <div class="text-end border-top mt-4 pt-3">
                <a href="pages.php" class="btn btn-outline-secondary me-2">Cancel</a>
                <button type="submit" class="btn btn-primary">Save Page</button>
            </div>
        </form>
    </div>
</div>

<script>
    // Auto slugification JS helper
    const titleInput = document.getElementById('title-input');
    const slugInput = document.getElementById('slug-input');

    if (titleInput && slugInput) {
        titleInput.addEventListener('input', () => {
            if (!slugInput.value) { // Auto slugify only if user hasn't typed anything in slug
                let slug = titleInput.value.toLowerCase()
                    .replace(/[^a-z0-9\s-]/g, '') // remove special characters
                    .replace(/\s+/g, '-')         // replace spaces with -
                    .replace(/-+/g, '-');         // replace double -
                slugInput.placeholder = slug;
            }
        });
    }
</script>

<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>
