<?php
/**
 * Glowwell.com — Create / Edit Office Location
 */
require_once __DIR__ . '/includes/admin-header.php';
require_once __DIR__ . '/includes/upload-handler.php';

$id = (int)($_GET['id'] ?? 0);
$is_edit = ($id > 0);

$error = '';
$success = '';

// Office fields state
$city = '';
$address = '';
$phone = '';
$email = '';
$image = '';
$map_embed = '';
$sort_order = 0;
$status = 'published';

if ($is_edit) {
    try {
        $stmt = $db->prepare("SELECT * FROM offices WHERE id = ? LIMIT 1");
        $stmt->execute([$id]);
        $record = $stmt->fetch();
        if ($record) {
            $city = $record['city'];
            $address = $record['address'];
            $phone = $record['phone'];
            $email = $record['email'];
            $image = $record['image'];
            $map_embed = $record['map_embed'];
            $sort_order = (int)$record['sort_order'];
            $status = $record['status'];
        } else {
            $is_edit = false;
        }
    } catch (PDOException $e) {
        $error = "Error loading office details: " . $e->getMessage();
    }
}

// Handle POST submit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf = $_POST['csrf_token'] ?? '';
    if (!verify_csrf_token($csrf)) {
        $error = "Security validation failed.";
    } else {
        $city = trim($_POST['city'] ?? '');
        $address = trim($_POST['address'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $map_embed = trim($_POST['map_embed'] ?? '');
        $sort_order = (int)($_POST['sort_order'] ?? 0);
        $status = $_POST['status'] ?? 'published';

        if (empty($city)) {
            $error = "City name is required.";
        } else {
            try {
                // Handle image upload
                if (!empty($_FILES['image']['name'])) {
                    $upload = handle_admin_upload($_FILES['image'], 'images/');
                    if ($upload['success']) {
                        $image = $upload['filename'];
                    } else {
                        $error = "Image Upload Error: " . $upload['error'];
                    }
                }

                if (empty($error)) {
                    if ($is_edit) {
                        $stmtSave = $db->prepare("
                            UPDATE offices 
                            SET city = ?, address = ?, phone = ?, email = ?, image = ?, map_embed = ?, sort_order = ?, status = ? 
                            WHERE id = ?
                        ");
                        $stmtSave->execute([$city, $address, $phone, $email, $image, $map_embed, $sort_order, $status, $id]);
                    } else {
                        $stmtSave = $db->prepare("
                            INSERT INTO offices (city, address, phone, email, image, map_embed, sort_order, status) 
                            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                        ");
                        $stmtSave->execute([$city, $address, $phone, $email, $image, $map_embed, $sort_order, $status]);
                    }
                    
                    header("Location: offices.php");
                    exit;
                }
            } catch (PDOException $e) {
                $error = "Database error saving office branch: " . $e->getMessage();
            }
        }
    }
}
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h3 mb-0 text-gray-800 font-weight-bold"><?= $is_edit ? 'Edit Office Location' : 'Add Office Location' ?></h1>
    <a href="offices.php" class="btn btn-outline-secondary"><i class="fa-solid fa-arrow-left me-2"></i>Back</a>
</div>

<?php if ($error): ?>
    <div class="alert alert-danger"><?= e($error) ?></div>
<?php endif; ?>

<div class="card card-custom">
    <div class="card-body p-4">
        <form action="office-edit.php<?= $is_edit ? '?id=' . $id : '' ?>" method="POST" enctype="multipart/form-data">
            <?= csrf_field() ?>

            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label fw-semibold">City Name * (displays in title, e.g. New York)</label>
                    <input type="text" name="city" class="form-control" value="<?= e($city) ?>" required placeholder="e.g. New York">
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
                    <label class="form-label fw-semibold">Address Details *</label>
                    <textarea name="address" class="form-control" rows="2" required placeholder="Full street address..."><?= e($address) ?></textarea>
                </div>

                <div class="col-md-6">
                    <label class="form-label fw-semibold">Branch Phone Line</label>
                    <input type="text" name="phone" class="form-control" value="<?= e($phone) ?>" placeholder="e.g. +1 (555) 123-4567">
                </div>

                <div class="col-md-6">
                    <label class="form-label fw-semibold">Branch Email Address</label>
                    <input type="email" name="email" class="form-control" value="<?= e($email) ?>" placeholder="e.g. ny@glowwell.com">
                </div>

                <div class="col-md-6">
                    <label class="form-label fw-semibold">Office Exterior Photo (Optional)</label>
                    <input type="file" name="image" class="form-control">
                    <?php if ($image): ?>
                        <div class="mt-2 d-flex align-items-center">
                            <img src="<?= e(BASE_URL . 'admin/uploads/images/' . $image) ?>" alt="Branch Preview" class="img-thumbnail me-2" style="max-height: 40px;">
                            <span class="text-muted fs-7"><?= e($image) ?></span>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="col-md-6">
                    <label class="form-label fw-semibold">Google Maps Embed URL (Iframe Source URL only)</label>
                    <input type="url" name="map_embed" class="form-control" value="<?= e($map_embed) ?>" placeholder="https://www.google.com/maps/embed?pb=...">
                    <small class="text-muted">Copy ONLY the <code>src="..."</code> attribute value from Google Maps HTML iframe embed code.</small>
                </div>
            </div>

            <!-- Submit Button -->
            <div class="text-end border-top mt-4 pt-3">
                <a href="offices.php" class="btn btn-outline-secondary me-2">Cancel</a>
                <button type="submit" class="btn btn-primary">Save Office</button>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>
