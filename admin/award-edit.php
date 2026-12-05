<?php
/**
 * Glowwell.com — Create / Edit Award Entry
 */
require_once __DIR__ . '/includes/admin-header.php';
require_once __DIR__ . '/includes/upload-handler.php';

$id = (int)($_GET['id'] ?? 0);
$is_edit = ($id > 0);

$error = '';
$success = '';

// Award fields state
$title = '';
$year = date('Y');
$image = '';
$description = '';
$sort_order = 0;
$status = 'published';

if ($is_edit) {
    try {
        $stmt = $db->prepare("SELECT * FROM awards WHERE id = ? LIMIT 1");
        $stmt->execute([$id]);
        $record = $stmt->fetch();
        if ($record) {
            $title = $record['title'];
            $year = $record['year'];
            $image = $record['image'];
            $description = $record['description'];
            $sort_order = (int)$record['sort_order'];
            $status = $record['status'];
        } else {
            $is_edit = false;
        }
    } catch (PDOException $e) {
        $error = "Error loading award details: " . $e->getMessage();
    }
}

// Handle POST submit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf = $_POST['csrf_token'] ?? '';
    if (!verify_csrf_token($csrf)) {
        $error = "Security token validation failed.";
    } else {
        $title = trim($_POST['title'] ?? '');
        $year = trim($_POST['year'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $sort_order = (int)($_POST['sort_order'] ?? 0);
        $status = $_POST['status'] ?? 'published';

        if (empty($title)) {
            $error = "Award title is required.";
        } else {
            try {
                // Handle image upload
                if (!empty($_FILES['image']['name'])) {
                    $upload = handle_admin_upload($_FILES['image'], 'images/');
                    if ($upload['success']) {
                        $image = $upload['filename'];
                    } else {
                        $error = "Logo Upload Error: " . $upload['error'];
                    }
                }

                if (empty($error)) {
                    if ($is_edit) {
                        $stmtSave = $db->prepare("
                            UPDATE awards 
                            SET title = ?, year = ?, image = ?, description = ?, sort_order = ?, status = ? 
                            WHERE id = ?
                        ");
                        $stmtSave->execute([$title, $year, $image, $description, $sort_order, $status, $id]);
                    } else {
                        $stmtSave = $db->prepare("
                            INSERT INTO awards (title, year, image, description, sort_order, status) 
                            VALUES (?, ?, ?, ?, ?, ?)
                        ");
                        $stmtSave->execute([$title, $year, $image, $description, $sort_order, $status]);
                    }
                    
                    header("Location: awards.php");
                    exit;
                }
            } catch (PDOException $e) {
                $error = "Database error saving award: " . $e->getMessage();
            }
        }
    }
}
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h3 mb-0 text-gray-800 font-weight-bold"><?= $is_edit ? 'Edit Award Entry' : 'Add Award Entry' ?></h1>
    <a href="awards.php" class="btn btn-outline-secondary"><i class="fa-solid fa-arrow-left me-2"></i>Back</a>
</div>

<?php if ($error): ?>
    <div class="alert alert-danger"><?= e($error) ?></div>
<?php endif; ?>

<div class="card card-custom">
    <div class="card-body p-4">
        <form action="award-edit.php<?= $is_edit ? '?id=' . $id : '' ?>" method="POST" enctype="multipart/form-data">
            <?= csrf_field() ?>

            <div class="row g-3">
                <div class="col-md-8">
                    <label class="form-label fw-semibold">Award / Distinction Title *</label>
                    <input type="text" name="title" class="form-control" value="<?= e($title) ?>" required placeholder="e.g. Best Corporate Firm of the Year">
                </div>

                <div class="col-md-4">
                    <label class="form-label fw-semibold">Award Year</label>
                    <input type="text" name="year" class="form-control" value="<?= e($year) ?>" placeholder="e.g. 2026">
                </div>

                <div class="col-md-6">
                    <label class="form-label fw-semibold">Awarding Body Logo</label>
                    <input type="file" name="image" class="form-control">
                    <?php if ($image): ?>
                        <div class="mt-2 d-flex align-items-center">
                            <img src="<?= e(BASE_URL . 'admin/uploads/images/' . $image) ?>" alt="Logo Preview" class="img-thumbnail me-2" style="max-height: 40px; background-color:#f8fafc;">
                            <span class="text-muted fs-7"><?= e($image) ?></span>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="col-md-3">
                    <label class="form-label fw-semibold">Sort Order Weight</label>
                    <input type="number" name="sort_order" class="form-control" value="<?= $sort_order ?>">
                </div>

                <div class="col-md-3">
                    <label class="form-label fw-semibold">Status</label>
                    <select name="status" class="form-select">
                        <option value="published" <?= $status === 'published' ? 'selected' : '' ?>>Published</option>
                        <option value="draft" <?= $status === 'draft' ? 'selected' : '' ?>>Draft</option>
                    </select>
                </div>

                <div class="col-12">
                    <label class="form-label fw-semibold">Description / Categories Won</label>
                    <textarea name="description" class="form-control" rows="4" placeholder="Detail which categories or M&A counts won this award..."><?= e($description) ?></textarea>
                </div>
            </div>

            <!-- Submit Button -->
            <div class="text-end border-top mt-4 pt-3">
                <a href="awards.php" class="btn btn-outline-secondary me-2">Cancel</a>
                <button type="submit" class="btn btn-primary">Save Award</button>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>
