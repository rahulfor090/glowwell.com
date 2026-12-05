<?php
/**
 * Glowwell.com — Admin Attorneys Directory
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
            $stmt = $db->prepare("DELETE FROM attorneys WHERE id = ?");
            $stmt->execute([$id]);
            $success = "Attorney profile deleted successfully.";
        } catch (PDOException $e) {
            $error = "Database error: " . $e->getMessage();
        }
    }
}

// Fetch all attorneys
try {
    $stmt = $db->query("SELECT id, name, designation, photo, sort_order, status, slug FROM attorneys ORDER BY sort_order ASC, name ASC");
    $attorneys = $stmt->fetchAll();
} catch (PDOException $e) {
    $attorneys = [];
    $error = "Failed to load attorneys: " . $e->getMessage();
}
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h3 mb-0 text-gray-800 font-weight-bold">Attorneys & Partners</h1>
    <a href="attorney-edit.php" class="btn btn-primary"><i class="fa-solid fa-plus me-2"></i>Add Attorney Profile</a>
</div>

<?php if ($success): ?>
    <div class="alert alert-success"><?= e($success) ?></div>
<?php endif; ?>
<?php if ($error): ?>
    <div class="alert alert-danger"><?= e($error) ?></div>
<?php endif; ?>

<div class="card card-custom">
    <div class="card-body">
        <?php if (!empty($attorneys)): ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Photo</th>
                            <th>Name</th>
                            <th>Designation</th>
                            <th>Sort Order</th>
                            <th>Status</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($attorneys as $att): 
                            $photo_url = !empty($att['photo']) 
                                ? BASE_URL . 'admin/uploads/images/' . $att['photo'] 
                                : 'https://images.unsplash.com/photo-1560250097-0b93528c311a?auto=format&fit=crop&w=100&q=80';
                        ?>
                            <tr>
                                <td>
                                    <img src="<?= e($photo_url) ?>" alt="<?= e($att['name']) ?>" class="img-thumbnail rounded-circle" style="height: 45px; width: 45px; object-fit: cover;">
                                </td>
                                <td><strong><?= e($att['name']) ?></strong><br><small class="text-muted">Slug: <?= e($att['slug']) ?></small></td>
                                <td><?= e($att['designation'] ?: 'Attorney') ?></td>
                                <td><?= (int)$att['sort_order'] ?></td>
                                <td>
                                    <?php if ($att['status'] === 'published'): ?>
                                        <span class="badge bg-success">Published</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">Draft</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end">
                                    <a href="<?= e(BASE_URL) ?>attorney.php?slug=<?= e($att['slug']) ?>" target="_blank" class="btn btn-sm btn-outline-secondary me-1"><i class="fa-solid fa-eye"></i> View</a>
                                    <a href="attorney-edit.php?id=<?= $att['id'] ?>" class="btn btn-sm btn-outline-primary me-1"><i class="fa-solid fa-pen"></i> Edit</a>
                                    <a href="attorneys.php?action=delete&id=<?= $att['id'] ?>&csrf_token=<?= e(generate_csrf_token()) ?>" 
                                       class="btn btn-sm btn-outline-danger" 
                                       onclick="return confirm('Are you sure you want to delete this attorney profile?')">
                                       <i class="fa-solid fa-trash"></i> Delete
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <p class="text-center text-muted my-4">No attorney profiles registered yet. Click "Add Attorney Profile" to add one.</p>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>
