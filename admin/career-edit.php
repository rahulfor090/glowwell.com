<?php
/**
 * Glowwell.com — Create / Edit Career Vacancy
 */
require_once __DIR__ . '/includes/admin-header.php';

$id = (int)($_GET['id'] ?? 0);
$is_edit = ($id > 0);

$error = '';
$success = '';

// Career fields state
$title = '';
$job_type = 'Full-time';
$location = '';
$description = '';
$posted_date = date('Y-m-d');
$status = 'published';
$sort_order = 0;

if ($is_edit) {
    try {
        $stmt = $db->prepare("SELECT * FROM careers WHERE id = ? LIMIT 1");
        $stmt->execute([$id]);
        $record = $stmt->fetch();
        if ($record) {
            $title = $record['title'];
            $job_type = $record['job_type'];
            $location = $record['location'];
            $description = $record['description'];
            $posted_date = $record['posted_date'] ?: date('Y-m-d');
            $status = $record['status'];
            $sort_order = (int)$record['sort_order'];
        } else {
            $is_edit = false;
        }
    } catch (PDOException $e) {
        $error = "Error loading job listing details: " . $e->getMessage();
    }
}

// Handle POST submit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf = $_POST['csrf_token'] ?? '';
    if (!verify_csrf_token($csrf)) {
        $error = "Security validation failed.";
    } else {
        $title = trim($_POST['title'] ?? '');
        $job_type = trim($_POST['job_type'] ?? 'Full-time');
        $location = trim($_POST['location'] ?? '');
        $description = $_POST['description'] ?? '';
        $posted_date = trim($_POST['posted_date'] ?? date('Y-m-d'));
        $status = $_POST['status'] ?? 'published';
        $sort_order = (int)($_POST['sort_order'] ?? 0);

        if (empty($title)) {
            $error = "Job vacancy title is required.";
        } else {
            try {
                if ($is_edit) {
                    $stmtSave = $db->prepare("
                        UPDATE careers 
                        SET title = ?, job_type = ?, location = ?, description = ?, posted_date = ?, status = ?, sort_order = ? 
                        WHERE id = ?
                    ");
                    $stmtSave->execute([$title, $job_type, $location, $description, $posted_date, $status, $sort_order, $id]);
                } else {
                    $stmtSave = $db->prepare("
                        INSERT INTO careers (title, job_type, location, description, posted_date, status, sort_order) 
                        VALUES (?, ?, ?, ?, ?, ?, ?)
                    ");
                    $stmtSave->execute([$title, $job_type, $location, $description, $posted_date, $status, $sort_order]);
                }
                
                header("Location: careers.php");
                exit;
            } catch (PDOException $e) {
                $error = "Database error saving job vacancy: " . $e->getMessage();
            }
        }
    }
}
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h3 mb-0 text-gray-800 font-weight-bold"><?= $is_edit ? 'Edit Job Opening' : 'Add Job Opening' ?></h1>
    <a href="careers.php" class="btn btn-outline-secondary"><i class="fa-solid fa-arrow-left me-2"></i>Back</a>
</div>

<?php if ($error): ?>
    <div class="alert alert-danger"><?= e($error) ?></div>
<?php endif; ?>

<div class="card card-custom">
    <div class="card-body p-4">
        <form action="career-edit.php<?= $is_edit ? '?id=' . $id : '' ?>" method="POST">
            <?= csrf_field() ?>

            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Job Title *</label>
                    <input type="text" name="title" class="form-control" value="<?= e($title) ?>" required placeholder="e.g. Intellectual Property Associate">
                </div>

                <div class="col-md-3">
                    <label class="form-label fw-semibold">Job Type</label>
                    <select name="job_type" class="form-select">
                        <option value="Full-time" <?= $job_type === 'Full-time' ? 'selected' : '' ?>>Full-time</option>
                        <option value="Part-time" <?= $job_type === 'Part-time' ? 'selected' : '' ?>>Part-time</option>
                        <option value="Contract" <?= $job_type === 'Contract' ? 'selected' : '' ?>>Contract</option>
                        <option value="Internship" <?= $job_type === 'Internship' ? 'selected' : '' ?>>Internship</option>
                    </select>
                </div>

                <div class="col-md-3">
                    <label class="form-label fw-semibold">Location / Office Branch</label>
                    <input type="text" name="location" class="form-control" value="<?= e($location) ?>" placeholder="e.g. New York, NY">
                </div>

                <div class="col-md-4">
                    <label class="form-label fw-semibold">Date Posted</label>
                    <input type="date" name="posted_date" class="form-control" value="<?= e($posted_date) ?>">
                </div>

                <div class="col-md-4">
                    <label class="form-label fw-semibold">Sort Order Weight</label>
                    <input type="number" name="sort_order" class="form-control" value="<?= $sort_order ?>">
                </div>

                <div class="col-md-4">
                    <label class="form-label fw-semibold">Status</label>
                    <select name="status" class="form-select">
                        <option value="published" <?= $status === 'published' ? 'selected' : '' ?>>Published</option>
                        <option value="draft" <?= $status === 'draft' ? 'selected' : '' ?>>Draft</option>
                    </select>
                </div>

                <div class="col-12">
                    <label class="form-label fw-semibold">Job Description / Responsibilities & Requirements * (Rich Text)</label>
                    <textarea name="description" class="form-control rich-editor"><?= e($description) ?></textarea>
                </div>
            </div>

            <!-- Submit Button -->
            <div class="text-end border-top mt-4 pt-3">
                <a href="careers.php" class="btn btn-outline-secondary me-2">Cancel</a>
                <button type="submit" class="btn btn-primary">Save Job opening</button>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>
