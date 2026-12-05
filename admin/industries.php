<?php
/**
 * Glowwell.com — Admin Industries Directory
 */
require_once __DIR__ . '/includes/admin-header.php';

$success = '';
$error = '';

// Handle Delete Request
if (isset($_GET['action']) && $_GET['action'] === 'delete') {
    $id = (int)($_GET['id'] ?? 0);
    $token = $_GET['csrf_token'] ?? '';

    if (!verify_csrf_token($token)) {
        $error = "Security validation failed. Please refresh the page.";
    } else {
        try {
            $stmt = $db->prepare("DELETE FROM industries WHERE id = ?");
            $stmt->execute([$id]);
            $success = "Industry deleted successfully.";
        } catch (PDOException $e) {
            $error = "Database error: " . $e->getMessage();
        }
    }
}

// Fetch all industries
try {
    $stmt = $db->query("SELECT id, title, slug, is_featured, sort_order, status, hero_image FROM industries ORDER BY sort_order ASC, title ASC");
    $industries = $stmt->fetchAll();
} catch (PDOException $e) {
    $industries = [];
    $error = "Failed to load industries: " . $e->getMessage();
}
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h3 mb-0 text-gray-800 font-weight-bold">Industries</h1>
    <a href="industry-edit.php" class="btn btn-primary"><i class="fa-solid fa-plus me-2"></i>Add Industry Sector</a>
</div>

<?php if ($success): ?>
    <div class="alert alert-success"><?= e($success) ?></div>
<?php endif; ?>
<?php if ($error): ?>
    <div class="alert alert-danger"><?= e($error) ?></div>
<?php endif; ?>

<div class="card card-custom">
    <div class="card-body">
        <?php if (!empty($industries)): ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Image</th>
                            <th>Industry Title</th>
                            <th>Featured Spotlight</th>
                            <th>Sort Order</th>
                            <th>Status</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($industries as $ind): 
                            $img_url = !empty($ind['hero_image']) 
                                ? BASE_URL . 'admin/uploads/images/' . $ind['hero_image'] 
                                : 'https://images.unsplash.com/photo-1526374965328-7f61d4dc18c5?auto=format&fit=crop&w=100&q=80';
                        ?>
                            <tr>
                                <td>
                                    <img src="<?= e($img_url) ?>" alt="<?= e($ind['title']) ?>" class="img-thumbnail" style="max-height: 40px; max-width: 60px; object-fit: cover;">
                                </td>
                                <td><strong><?= e($ind['title']) ?></strong><br><small class="text-muted">Slug: <?= e($ind['slug']) ?></small></td>
                                <td>
                                    <?php if ($ind['is_featured']): ?>
                                        <span class="badge bg-warning text-dark"><i class="fa-solid fa-star"></i> Spotlight</span>
                                    <?php else: ?>
                                        <span class="text-muted">—</span>
                                    <?php endif; ?>
                                </td>
                                <td><?= (int)$ind['sort_order'] ?></td>
                                <td>
                                    <?php if ($ind['status'] === 'published'): ?>
                                        <span class="badge bg-success">Published</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">Draft</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end">
                                    <a href="<?= e(BASE_URL) ?>industry.php?slug=<?= e($ind['slug']) ?>" target="_blank" class="btn btn-sm btn-outline-secondary me-1"><i class="fa-solid fa-eye"></i> View</a>
                                    <a href="industry-edit.php?id=<?= $ind['id'] ?>" class="btn btn-sm btn-outline-primary me-1"><i class="fa-solid fa-pen"></i> Edit</a>
                                    <a href="industries.php?action=delete&id=<?= $ind['id'] ?>&csrf_token=<?= e(generate_csrf_token()) ?>" 
                                       class="btn btn-sm btn-outline-danger" 
                                       onclick="return confirm('Are you sure you want to delete this industry sector? All references will be removed.')">
                                       <i class="fa-solid fa-trash"></i> Delete
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <p class="text-center text-muted my-4">No industry sectors added yet. Click "Add Industry Sector" to add one.</p>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>
