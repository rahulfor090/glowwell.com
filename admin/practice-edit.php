<?php
/**
 * Glowwell.com — Create / Edit Practice Area
 */
require_once __DIR__ . '/includes/admin-header.php';
require_once __DIR__ . '/includes/upload-handler.php';

$id = (int)($_GET['id'] ?? 0);
$is_edit = ($id > 0);

$error = '';
$success = '';

// Practice fields state
$title = '';
$slug = '';
$short_description = '';
$hero_image = '';
$intro = '';
$awards_content = '';
$cta_title = '';
$cta_text = '';
$cta_btn_label = '';
$cta_btn_link = '';
$is_featured = 0;
$sort_order = 0;
$status = 'published';
$meta_title = '';
$meta_description = '';

// Sub-services sections list
$sections = [];

if ($is_edit) {
    try {
        $stmt = $db->prepare("SELECT * FROM practices WHERE id = ? LIMIT 1");
        $stmt->execute([$id]);
        $prac = $stmt->fetch();
        if ($prac) {
            $title = $prac['title'];
            $slug = $prac['slug'];
            $short_description = $prac['short_description'];
            $hero_image = $prac['hero_image'];
            $intro = $prac['intro'];
            $awards_content = $prac['awards_content'];
            $cta_title = $prac['cta_title'];
            $cta_text = $prac['cta_text'];
            $cta_btn_label = $prac['cta_btn_label'];
            $cta_btn_link = $prac['cta_btn_link'];
            $is_featured = (int)$prac['is_featured'];
            $sort_order = (int)$prac['sort_order'];
            $status = $prac['status'];
            $meta_title = $prac['meta_title'];
            $meta_description = $prac['meta_description'];

            // Fetch repeatable sections
            $stmtSec = $db->prepare("SELECT heading, content FROM practice_sections WHERE practice_id = ? ORDER BY sort_order ASC");
            $stmtSec->execute([$id]);
            $sections = $stmtSec->fetchAll();
        } else {
            $is_edit = false;
        }
    } catch (PDOException $e) {
        $error = "Error loading practice details: " . $e->getMessage();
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
        $intro = $_POST['intro'] ?? '';
        $awards_content = $_POST['awards_content'] ?? '';
        $cta_title = trim($_POST['cta_title'] ?? '');
        $cta_text = trim($_POST['cta_text'] ?? '');
        $cta_btn_label = trim($_POST['cta_btn_label'] ?? '');
        $cta_btn_link = trim($_POST['cta_btn_link'] ?? '');
        $is_featured = isset($_POST['is_featured']) ? 1 : 0;
        $sort_order = (int)($_POST['sort_order'] ?? 0);
        $status = $_POST['status'] ?? 'published';
        $meta_title = trim($_POST['meta_title'] ?? '');
        $meta_description = trim($_POST['meta_description'] ?? '');

        // Repeatable sub-services arrays
        $sec_headings = $_POST['sec_heading'] ?? [];
        $sec_contents = $_POST['sec_content'] ?? [];

        if (empty($slug)) {
            $slug = slugify($title);
        } else {
            $slug = slugify($slug);
        }

        if (empty($title)) {
            $error = "Practice title is required.";
        } else {
            try {
                // Check slug uniqueness
                $stmtCheck = $db->prepare("SELECT COUNT(*) FROM practices WHERE slug = ? AND id != ?");
                $stmtCheck->execute([$slug, $id]);
                if ($stmtCheck->fetchColumn() > 0) {
                    $error = "A practice area with this slug already exists.";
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
                        $db->beginTransaction();

                        if ($is_edit) {
                            $stmtSave = $db->prepare("
                                UPDATE practices 
                                SET title = ?, slug = ?, short_description = ?, hero_image = ?, intro = ?, awards_content = ?, 
                                    cta_title = ?, cta_text = ?, cta_btn_label = ?, cta_btn_link = ?, is_featured = ?, 
                                    sort_order = ?, status = ?, meta_title = ?, meta_description = ? 
                                WHERE id = ?
                            ");
                            $stmtSave->execute([
                                $title, $slug, $short_description, $hero_image, $intro, $awards_content, 
                                $cta_title, $cta_text, $cta_btn_label, $cta_btn_link, $is_featured, 
                                $sort_order, $status, $meta_title, $meta_description, $id
                            ]);
                            $practice_id = $id;
                        } else {
                            $stmtSave = $db->prepare("
                                INSERT INTO practices (
                                    title, slug, short_description, hero_image, intro, awards_content, 
                                    cta_title, cta_text, cta_btn_label, cta_btn_link, is_featured, 
                                    sort_order, status, meta_title, meta_description
                                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                            ");
                            $stmtSave->execute([
                                $title, $slug, $short_description, $hero_image, $intro, $awards_content, 
                                $cta_title, $cta_text, $cta_btn_label, $cta_btn_link, $is_featured, 
                                $sort_order, $status, $meta_title, $meta_description
                            ]);
                            $practice_id = $db->lastInsertId();
                        }

                        // Save repeatable sub-service sections:
                        // Delete previous
                        $stmtDel = $db->prepare("DELETE FROM practice_sections WHERE practice_id = ?");
                        $stmtDel->execute([$practice_id]);

                        // Re-insert new
                        $stmtInsSec = $db->prepare("INSERT INTO practice_sections (practice_id, heading, content, sort_order) VALUES (?, ?, ?, ?)");
                        $order = 1;
                        for ($i = 0; $i < count($sec_headings); $i++) {
                            $head = trim($sec_headings[$i] ?? '');
                            $cont = trim($sec_contents[$i] ?? '');
                            if (!empty($head)) {
                                $stmtInsSec->execute([$practice_id, $head, $cont, $order++]);
                            }
                        }

                        $db->commit();
                        header("Location: practices.php");
                        exit;
                    }
                }
            } catch (Exception $e) {
                if ($db->inTransaction()) {
                    $db->rollBack();
                }
                $error = "Error saving practice details: " . $e->getMessage();
            }
        }
    }
}
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h3 mb-0 text-gray-800 font-weight-bold"><?= $is_edit ? 'Edit Practice Area' : 'Add Practice Area' ?></h1>
    <a href="practices.php" class="btn btn-outline-secondary"><i class="fa-solid fa-arrow-left me-2"></i>Back</a>
</div>

<?php if ($error): ?>
    <div class="alert alert-danger"><?= e($error) ?></div>
<?php endif; ?>

<form action="practice-edit.php<?= $is_edit ? '?id=' . $id : '' ?>" method="POST" enctype="multipart/form-data">
    <?= csrf_field() ?>

    <div class="row g-4">
        <!-- Main details -->
        <div class="col-lg-8">
            <div class="card card-custom p-4 mb-4">
                <h5 class="fw-bold mb-3 text-primary">Core Details</h5>
                
                <div class="row g-3">
                    <div class="col-12">
                        <label class="form-label fw-semibold">Practice Area Title *</label>
                        <input type="text" name="title" id="title-input" class="form-control" value="<?= e($title) ?>" required>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold">URL Slug</label>
                        <input type="text" name="slug" id="slug-input" class="form-control" value="<?= e($slug) ?>" placeholder="auto-generated">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Hero Image</label>
                        <input type="file" name="hero_image" class="form-control">
                        <?php if ($hero_image): ?>
                            <div class="mt-2 d-flex align-items-center">
                                <img src="<?= e(BASE_URL . 'admin/uploads/images/' . $hero_image) ?>" alt="Hero Preview" class="img-thumbnail me-2" style="max-height: 40px;">
                                <span class="text-muted fs-7"><?= e($hero_image) ?></span>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="col-12">
                        <label class="form-label fw-semibold">Short Excerpt / Card Description * (Max 300 chars)</label>
                        <textarea name="short_description" class="form-control" rows="2" maxlength="300" required><?= e($short_description) ?></textarea>
                    </div>

                    <div class="col-12">
                        <label class="form-label fw-semibold">Introductory Paragraph (Rich Text)</label>
                        <textarea name="intro" class="form-control rich-editor"><?= e($intro) ?></textarea>
                    </div>
                </div>
            </div>

            <!-- Repeatable Subservices Section -->
            <div class="card card-custom p-4 mb-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="fw-bold mb-0 text-primary">Core Divisions & Sub-Services</h5>
                    <button type="button" class="btn btn-sm btn-outline-primary" id="add-section-btn"><i class="fa-solid fa-plus me-1"></i> Add Division</button>
                </div>
                
                <div id="sections-wrapper">
                    <?php if (!empty($sections)): ?>
                        <?php foreach ($sections as $index => $sec): ?>
                            <div class="border rounded p-3 mb-3 bg-light subservice-row">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <span class="badge bg-secondary fw-semibold">Division</span>
                                    <button type="button" class="btn btn-sm btn-link text-danger p-0 remove-row-btn"><i class="fa-solid fa-trash"></i> Remove</button>
                                </div>
                                <div class="mb-2">
                                    <input type="text" name="sec_heading[]" class="form-control mb-2" placeholder="Division Heading (e.g. Litigation / Advisory)" value="<?= e($sec['heading']) ?>" required>
                                    <textarea name="sec_content[]" class="form-control" rows="2" placeholder="Division details..."><?= e($sec['content']) ?></textarea>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <!-- Initial blank row -->
                        <div class="border rounded p-3 mb-3 bg-light subservice-row">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="badge bg-secondary fw-semibold">Division</span>
                                <button type="button" class="btn btn-sm btn-link text-danger p-0 remove-row-btn"><i class="fa-solid fa-trash"></i> Remove</button>
                            </div>
                            <div class="mb-2">
                                <input type="text" name="sec_heading[]" class="form-control mb-2" placeholder="Division Heading (e.g. Litigation / Advisory)">
                                <textarea name="sec_content[]" class="form-control" rows="2" placeholder="Division details..."></textarea>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Rankings and Recognitions -->
            <div class="card card-custom p-4">
                <h5 class="fw-bold mb-3 text-primary">Rankings & Recognitions</h5>
                <label class="form-label fw-semibold">Awards content specific to this practice (Rich Text)</label>
                <textarea name="awards_content" class="form-control rich-editor"><?= e($awards_content) ?></textarea>
            </div>
        </div>

        <!-- Right Side Settings sidebar -->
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

            <!-- Call to Action Override -->
            <div class="card card-custom p-4 mb-4">
                <h5 class="fw-bold mb-3 text-primary">CTA Widget Override</h5>
                <p class="text-muted fs-7 mb-3">Overrides the global homepage Call to Action block specifically on this practice page.</p>

                <div class="mb-3">
                    <label class="form-label fw-semibold">CTA Title</label>
                    <input type="text" name="cta_title" class="form-control" value="<?= e($cta_title) ?>" placeholder="e.g. Planning a Merger?">
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">CTA Body Text</label>
                    <textarea name="cta_text" class="form-control" rows="2" placeholder="e.g. Talk to corporate partners..."><?= e($cta_text) ?></textarea>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Button Label</label>
                    <input type="text" name="cta_btn_label" class="form-control" value="<?= e($cta_btn_label) ?>" placeholder="e.g. Schedule Call">
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Button Link URL</label>
                    <input type="text" name="cta_btn_link" class="form-control" value="<?= e($cta_btn_link) ?>" placeholder="e.g. contact.php">
                </div>
            </div>

            <!-- SEO Block -->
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

    <!-- Bottom Actions bar -->
    <div class="row mt-4">
        <div class="col-12 text-end">
            <a href="practices.php" class="btn btn-outline-secondary me-2">Cancel</a>
            <button type="submit" class="btn btn-primary">Save Practice Area</button>
        </div>
    </div>
</form>

<!-- Repeater Row Template (Hidden) -->
<template id="row-template">
    <div class="border rounded p-3 mb-3 bg-light subservice-row">
        <div class="d-flex justify-content-between align-items-center mb-2">
            <span class="badge bg-secondary fw-semibold">Division</span>
            <button type="button" class="btn btn-sm btn-link text-danger p-0 remove-row-btn"><i class="fa-solid fa-trash"></i> Remove</button>
        </div>
        <div class="mb-2">
            <input type="text" name="sec_heading[]" class="form-control mb-2" placeholder="Division Heading (e.g. Litigation / Advisory)" required>
            <textarea name="sec_content[]" class="form-control" rows="2" placeholder="Division details..."></textarea>
        </div>
    </div>
</template>

<script>
    // 1. Auto-Slugify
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

    // 2. Repeatable Sections DOM Actions
    const wrapper = document.getElementById('sections-wrapper');
    const addBtn = document.getElementById('add-section-btn');
    const template = document.getElementById('row-template');

    if (addBtn && wrapper && template) {
        addBtn.addEventListener('click', () => {
            const clone = template.content.cloneNode(true);
            wrapper.appendChild(clone);
        });

        // Event delegation for removals
        wrapper.addEventListener('click', (e) => {
            if (e.target.closest('.remove-row-btn')) {
                const row = e.target.closest('.subservice-row');
                if (wrapper.querySelectorAll('.subservice-row').length > 1) {
                    row.remove();
                } else {
                    alert('At least one division section is required.');
                }
            }
        });
    }
</script>

<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>
