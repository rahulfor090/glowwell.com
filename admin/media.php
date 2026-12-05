<?php
/**
 * Glowwell.com — Central Media Library Management
 */
require_once __DIR__ . '/includes/admin-header.php';
require_once __DIR__ . '/includes/upload-handler.php';

$success = '';
$error = '';

// ==========================================
// HANDLE UPLOAD SUBMISSION
// ==========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'upload') {
    $csrf = $_POST['csrf_token'] ?? '';
    if (!verify_csrf_token($csrf)) {
        $error = "Security token mismatch.";
    } elseif (empty($_FILES['file']['name'])) {
        $error = "Please select a file to upload.";
    } else {
        $upload = handle_admin_upload($_FILES['file'], 'images/');
        if ($upload['success']) {
            try {
                $alt = trim($_POST['alt_text'] ?? '');
                $stmt = $db->prepare("INSERT INTO media (filename, filepath, alt_text) VALUES (?, ?, ?)");
                $stmt->execute([$upload['filename'], $upload['filepath'], $alt]);
                $success = "File uploaded and added to library successfully.";
            } catch (PDOException $e) {
                $error = "Database error: " . $e->getMessage();
            }
        } else {
            $error = "Upload failed: " . $upload['error'];
        }
    }
}

// ==========================================
// HANDLE ALT-TEXT UPDATE
// ==========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_alt') {
    $csrf = $_POST['csrf_token'] ?? '';
    $id = (int)($_POST['media_id'] ?? 0);
    $alt = trim($_POST['alt_text'] ?? '');

    if (!verify_csrf_token($csrf)) {
        $error = "Security token mismatch.";
    } else {
        try {
            $stmt = $db->prepare("UPDATE media SET alt_text = ? WHERE id = ?");
            $stmt->execute([$alt, $id]);
            $success = "Alternative text updated successfully.";
        } catch (PDOException $e) {
            $error = "Failed to update alt-text: " . $e->getMessage();
        }
    }
}

// ==========================================
// HANDLE DELETE ACTION
// ==========================================
if (isset($_GET['action']) && $_GET['action'] === 'delete') {
    $id = (int)($_GET['id'] ?? 0);
    $token = $_GET['csrf_token'] ?? '';

    if (!verify_csrf_token($token)) {
        $error = "Security token validation failed.";
    } else {
        try {
            // Fetch relative filepath first
            $stmtPath = $db->prepare("SELECT filepath FROM media WHERE id = ?");
            $stmtPath->execute([$id]);
            $filepath = $stmtPath->fetchColumn();

            // Delete database entry
            $stmtDel = $db->prepare("DELETE FROM media WHERE id = ?");
            $stmtDel->execute([$id]);

            // Delete file on disk
            if (!empty($filepath)) {
                $full_path = ROOT_PATH . str_replace('admin/', '', $filepath);
                // Try parent path directly or check existence
                if (file_exists($full_path)) {
                    unlink($full_path);
                } elseif (file_exists(ROOT_PATH . $filepath)) {
                    unlink(ROOT_PATH . $filepath);
                }
            }

            $success = "Media file deleted successfully.";
        } catch (PDOException $e) {
            $error = "Database delete error: " . $e->getMessage();
        }
    }
}

// Fetch all media
try {
    $stmtMedia = $db->query("SELECT * FROM media ORDER BY uploaded_at DESC");
    $media_list = $stmtMedia->fetchAll();
} catch (PDOException $e) {
    $media_list = [];
    $error = "Failed to fetch library: " . $e->getMessage();
}
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h3 mb-0 text-gray-800 font-weight-bold">Media Library</h1>
    <button type="button" class="btn btn-primary" data-bs-toggle="collapse" data-bs-target="#uploadCollapse"><i class="fa-solid fa-cloud-arrow-up me-2"></i>Upload File</button>
</div>

<?php if ($success): ?>
    <div class="alert alert-success"><?= e($success) ?></div>
<?php endif; ?>
<?php if ($error): ?>
    <div class="alert alert-danger"><?= e($error) ?></div>
<?php endif; ?>

<!-- Collapse Uploader Form -->
<div class="collapse mb-4" id="uploadCollapse">
    <div class="card card-custom p-4 bg-light">
        <h5 class="fw-bold mb-3 text-primary">Upload New Media</h5>
        <form action="media.php" method="POST" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="upload">
            
            <div class="row g-3 align-items-end">
                <div class="col-md-5">
                    <label class="form-label fw-semibold">Choose File * (JPG, PNG, GIF, WebP, SVG, PDF up to 5MB)</label>
                    <input type="file" name="file" class="form-control form-control-sm" required>
                </div>
                <div class="col-md-5">
                    <label class="form-label fw-semibold">Alt Text / Description</label>
                    <input type="text" name="alt_text" class="form-control form-control-sm" placeholder="e.g. Attorney Sarah portrait">
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-sm btn-primary w-100 py-2">Start Upload</button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Media Grid -->
<div class="row g-4">
    <?php if (!empty($media_list)): ?>
        <?php foreach ($media_list as $media): 
            $file_url = BASE_URL . $media['filepath'];
            $file_ext = strtolower(pathinfo($media['filename'], PATHINFO_EXTENSION));
            $is_image = in_array($file_ext, ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg']);
        ?>
            <div class="col-6 col-sm-4 col-md-3 col-lg-2">
                <div class="card card-custom h-100 overflow-hidden d-flex flex-column" style="transition:all 0.2s;">
                    <!-- Thumbnail wrapper -->
                    <div style="height: 120px; background-color:#F1F5F9; display:flex; align-items:center; justify-content:center; padding:0.25rem;" class="border-bottom">
                        <?php if ($is_image): ?>
                            <img src="<?= e($file_url) ?>" alt="<?= e($media['alt_text']) ?>" style="max-height:100%; max-width:100%; object-fit:contain;">
                        <?php else: ?>
                            <i class="fa-solid fa-file-pdf text-danger fs-1"></i>
                        <?php endif; ?>
                    </div>
                    <!-- Body info -->
                    <div class="card-body p-2 d-flex flex-column flex-grow-1" style="font-size:0.75rem;">
                        <span class="text-truncate d-block fw-bold text-dark mb-1" title="<?= e($media['filename']) ?>"><?= e($media['filename']) ?></span>
                        <span class="text-muted d-block mb-2"><?= date('M d, Y', strtotime($media['uploaded_at'])) ?></span>
                        
                        <div class="mt-auto d-flex justify-content-between">
                            <button type="button" class="btn btn-sm btn-outline-secondary p-1" onclick="copyToClipboard('<?= e($file_url) ?>')" title="Copy URL"><i class="fa-solid fa-link"></i> Link</button>
                            <button type="button" class="btn btn-sm btn-outline-primary p-1" data-bs-toggle="modal" data-bs-target="#editModal-<?= $media['id'] ?>" title="Edit Alt"><i class="fa-solid fa-tag"></i> Alt</button>
                            <a href="media.php?action=delete&id=<?= $media['id'] ?>&csrf_token=<?= e(generate_csrf_token()) ?>" 
                               class="btn btn-sm btn-outline-danger p-1" 
                               onclick="return confirm('Permanently delete this file from disk? This will break any image links pointing to it.')">
                               <i class="fa-solid fa-trash"></i>
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Alt Modal -->
                <div class="modal fade" id="editModal-<?= $media['id'] ?>" tabindex="-1" aria-hidden="true">
                    <div class="modal-dialog modal-dialog-centered">
                        <div class="modal-content">
                            <form action="media.php" method="POST">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="update_alt">
                                <input type="hidden" name="media_id" value="<?= $media['id'] ?>">

                                <div class="modal-header">
                                    <h5 class="modal-title fw-bold">Edit Alternative Text</h5>
                                    <button type="button" class="btn-close" data-bs-disconnect="modal" data-bs-dismiss="modal" aria-label="Close"></button>
                                </div>
                                <div class="modal-body">
                                    <div class="mb-3">
                                        <label class="form-label">Filename</label>
                                        <input type="text" class="form-control bg-light" value="<?= e($media['filename']) ?>" readonly>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Alt Text (Recommended for SEO & Accessibility)</label>
                                        <input type="text" name="alt_text" class="form-control" value="<?= e($media['alt_text']) ?>" required>
                                    </div>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Close</button>
                                    <button type="submit" class="btn btn-primary btn-sm">Update Alt Text</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    <?php else: ?>
        <div class="col-12 text-center text-muted my-5">
            <i class="fa-solid fa-images fs-1 text-secondary mb-3"></i>
            <p>No media files uploaded yet. Select "Upload File" above to get started.</p>
        </div>
    <?php endif; ?>
</div>

<script>
    // Copy URL helper
    function copyToClipboard(text) {
        navigator.clipboard.writeText(text).then(() => {
            alert('File direct URL copied to clipboard!');
        }).catch(err => {
            console.error('Could not copy link:', err);
        });
    }
</script>

<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>
