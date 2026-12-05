<?php
/**
 * Glowwell.com — Create / Edit Attorney Profile
 */
require_once __DIR__ . '/includes/admin-header.php';
require_once __DIR__ . '/includes/upload-handler.php';

$id = (int)($_GET['id'] ?? 0);
$is_edit = ($id > 0);

$error = '';
$success = '';

// Attorney form fields state
$name = '';
$slug = '';
$designation = '';
$photo = '';
$bio = '';
$awards = '';
$landmark_cases = '';
$email = '';
$phone = '';
$sort_order = 0;
$status = 'published';
$meta_title = '';
$meta_description = '';

// Selected practices
$selected_practices = [];

try {
    $db = DB::connect();
    
    // Fetch all practice areas for the multi-select
    $stmtPracList = $db->query("SELECT id, title FROM practices ORDER BY sort_order ASC, title ASC");
    $practices_list = $stmtPracList->fetchAll();
} catch (PDOException $e) {
    $practices_list = [];
}

if ($is_edit) {
    try {
        $stmt = $db->prepare("SELECT * FROM attorneys WHERE id = ? LIMIT 1");
        $stmt->execute([$id]);
        $att = $stmt->fetch();
        if ($att) {
            $name = $att['name'];
            $slug = $att['slug'];
            $designation = $att['designation'];
            $photo = $att['photo'];
            $bio = $att['bio'];
            $awards = $att['awards'];
            $landmark_cases = $att['landmark_cases'];
            $email = $att['email'];
            $phone = $att['phone'];
            $sort_order = (int)$att['sort_order'];
            $status = $att['status'];
            $meta_title = $att['meta_title'];
            $meta_description = $att['meta_description'];

            // Fetch linked practice IDs
            $stmtSelected = $db->prepare("SELECT practice_id FROM attorney_practice WHERE attorney_id = ?");
            $stmtSelected->execute([$id]);
            $selected_practices = $stmtSelected->fetchAll(PDO::FETCH_COLUMN) ?: [];
        } else {
            $is_edit = false;
        }
    } catch (PDOException $e) {
        $error = "Error loading attorney details: " . $e->getMessage();
    }
}

// Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf = $_POST['csrf_token'] ?? '';
    if (!verify_csrf_token($csrf)) {
        $error = "Security validation failed.";
    } else {
        $name = trim($_POST['name'] ?? '');
        $slug = trim($_POST['slug'] ?? '');
        $designation = trim($_POST['designation'] ?? '');
        $bio = $_POST['bio'] ?? '';
        $awards = $_POST['awards'] ?? '';
        $landmark_cases = $_POST['landmark_cases'] ?? '';
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $sort_order = (int)($_POST['sort_order'] ?? 0);
        $status = $_POST['status'] ?? 'published';
        $meta_title = trim($_POST['meta_title'] ?? '');
        $meta_description = trim($_POST['meta_description'] ?? '');

        // Selected practices list from multi-select
        $post_practices = $_POST['practices'] ?? [];

        if (empty($slug)) {
            $slug = slugify($name);
        } else {
            $slug = slugify($slug);
        }

        if (empty($name)) {
            $error = "Attorney name is required.";
        } else {
            try {
                // Verify unique slug
                $stmtCheck = $db->prepare("SELECT COUNT(*) FROM attorneys WHERE slug = ? AND id != ?");
                $stmtCheck->execute([$slug, $id]);
                if ($stmtCheck->fetchColumn() > 0) {
                    $error = "An attorney profile with this slug already exists.";
                } else {
                    // Handle image upload
                    if (!empty($_FILES['photo']['name'])) {
                        $upload = handle_admin_upload($_FILES['photo'], 'images/');
                        if ($upload['success']) {
                            $photo = $upload['filename'];
                        } else {
                            $error = "Photo Error: " . $upload['error'];
                        }
                    }

                    if (empty($error)) {
                        $db->beginTransaction();

                        if ($is_edit) {
                            $stmtSave = $db->prepare("
                                UPDATE attorneys 
                                SET name = ?, slug = ?, designation = ?, photo = ?, bio = ?, awards = ?, 
                                    landmark_cases = ?, email = ?, phone = ?, sort_order = ?, status = ?, 
                                    meta_title = ?, meta_description = ? 
                                WHERE id = ?
                            ");
                            $stmtSave->execute([
                                $name, $slug, $designation, $photo, $bio, $awards, 
                                $landmark_cases, $email, $phone, $sort_order, $status, 
                                $meta_title, $meta_description, $id
                            ]);
                            $attorney_id = $id;
                        } else {
                            $stmtSave = $db->prepare("
                                INSERT INTO attorneys (
                                    name, slug, designation, photo, bio, awards, 
                                    landmark_cases, email, phone, sort_order, status, 
                                    meta_title, meta_description
                                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                            ");
                            $stmtSave->execute([
                                $name, $slug, $designation, $photo, $bio, $awards, 
                                $landmark_cases, $email, $phone, $sort_order, $status, 
                                $meta_title, $meta_description
                            ]);
                            $attorney_id = $db->lastInsertId();
                        }

                        // Save dynamic many-to-many practice mappings:
                        // Delete previous link
                        $stmtDel = $db->prepare("DELETE FROM attorney_practice WHERE attorney_id = ?");
                        $stmtDel->execute([$attorney_id]);

                        // Add new links
                        if (!empty($post_practices)) {
                            $stmtInsLink = $db->prepare("INSERT INTO attorney_practice (attorney_id, practice_id) VALUES (?, ?)");
                            foreach ($post_practices as $pid) {
                                $stmtInsLink->execute([$attorney_id, (int)$pid]);
                            }
                        }

                        $db->commit();
                        header("Location: attorneys.php");
                        exit;
                    }
                }
            } catch (Exception $e) {
                if ($db->inTransaction()) {
                    $db->rollBack();
                }
                $error = "Error saving attorney profile: " . $e->getMessage();
            }
        }
    }
}
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h3 mb-0 text-gray-800 font-weight-bold"><?= $is_edit ? 'Edit Attorney Profile' : 'Add Attorney Profile' ?></h1>
    <a href="attorneys.php" class="btn btn-outline-secondary"><i class="fa-solid fa-arrow-left me-2"></i>Back</a>
</div>

<?php if ($error): ?>
    <div class="alert alert-danger"><?= e($error) ?></div>
<?php endif; ?>

<form action="attorney-edit.php<?= $is_edit ? '?id=' . $id : '' ?>" method="POST" enctype="multipart/form-data">
    <?= csrf_field() ?>

    <div class="row g-4">
        <!-- Main details -->
        <div class="col-lg-8">
            <div class="card card-custom p-4 mb-4">
                <h5 class="fw-bold mb-3 text-primary">Core Profile Details</h5>
                
                <div class="row g-3">
                    <div class="col-md-8">
                        <label class="form-label fw-semibold">Attorney Name *</label>
                        <input type="text" name="name" id="name-input" class="form-control" value="<?= e($name) ?>" required>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Designation / Title (e.g. Senior Partner) *</label>
                        <input type="text" name="designation" class="form-control" value="<?= e($designation) ?>" placeholder="Partner" required>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold">URL Slug (auto-generated if empty)</label>
                        <input type="text" name="slug" id="slug-input" class="form-control" value="<?= e($slug) ?>" placeholder="auto-generated">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Photo Headshot (500x500px suggested)</label>
                        <input type="file" name="photo" class="form-control">
                        <?php if ($photo): ?>
                            <div class="mt-2 d-flex align-items-center">
                                <img src="<?= e(BASE_URL . 'admin/uploads/images/' . $photo) ?>" alt="Headshot Preview" class="img-thumbnail me-2" style="max-height: 40px;">
                                <span class="text-muted fs-7"><?= e($photo) ?></span>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="col-12">
                        <label class="form-label fw-semibold">Biography (Rich Text) *</label>
                        <textarea name="bio" class="form-control rich-editor"><?= e($bio) ?></textarea>
                    </div>

                    <div class="col-12">
                        <label class="form-label fw-semibold">Landmark Cases List (Rich Text or HTML List)</label>
                        <textarea name="landmark_cases" class="form-control rich-editor"><?= e($landmark_cases) ?></textarea>
                    </div>
                </div>
            </div>

            <!-- Awards and Credentials -->
            <div class="card card-custom p-4">
                <h5 class="fw-bold mb-3 text-primary">Awards, Degrees & Credentials</h5>
                <label class="form-label fw-semibold">Awards List (Rich Text or HTML List)</label>
                <textarea name="awards" class="form-control rich-editor"><?= e($awards) ?></textarea>
            </div>
        </div>

        <!-- Sidebar controls -->
        <div class="col-lg-4">
            <!-- Publishing -->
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
            </div>

            <!-- Direct Contact details -->
            <div class="card card-custom p-4 mb-4">
                <h5 class="fw-bold mb-3 text-primary">Direct Contact Details</h5>

                <div class="mb-3">
                    <label class="form-label fw-semibold">Email Address</label>
                    <input type="email" name="email" class="form-control" value="<?= e($email) ?>" placeholder="name@glowwell.com">
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Direct Phone Line</label>
                    <input type="text" name="phone" class="form-control" value="<?= e($phone) ?>" placeholder="+1 (555) 123-4567">
                </div>
            </div>

            <!-- Many-to-many Practice multi-select -->
            <div class="card card-custom p-4 mb-4">
                <h5 class="fw-bold mb-3 text-primary">Associated Practice Areas</h5>
                <p class="text-muted fs-7 mb-2">Select all practice areas this professional operates in.</p>

                <select name="practices[]" class="form-select" multiple style="min-height: 180px;">
                    <?php foreach ($practices_list as $pl): ?>
                        <option value="<?= $pl['id'] ?>" <?= in_array($pl['id'], $selected_practices) ? 'selected' : '' ?>>
                            <?= e($pl['title']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <small class="text-muted mt-2 d-block">Hold Ctrl (Windows) or Cmd (Mac) to select multiple specialties.</small>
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
            <a href="attorneys.php" class="btn btn-outline-secondary me-2">Cancel</a>
            <button type="submit" class="btn btn-primary">Save Profile</button>
        </div>
    </div>
</form>

<script>
    // Auto-slugify
    const nameInput = document.getElementById('name-input');
    const slugInput = document.getElementById('slug-input');
    if (nameInput && slugInput) {
        nameInput.addEventListener('input', () => {
            if (!slugInput.value) {
                let slug = nameInput.value.toLowerCase()
                    .replace(/[^a-z0-9\s-]/g, '')
                    .replace(/\s+/g, '-')
                    .replace(/-+/g, '-');
                slugInput.placeholder = slug;
            }
        });
    }
</script>

<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>
