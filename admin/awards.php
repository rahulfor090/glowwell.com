<?php
/**
 * Glowwell.com — Admin Awards Directory
 */
require_once __DIR__ . '/includes/admin-header.php';

$success = '';
$error = '';

// Handle Delete Request
if (isset($_GET['action']) && $_GET['action'] === 'delete') {
    $id = (int)($_GET['id'] ?? 0);
    $token = $_GET['csrf_token'] ?? '';

    if (!verify_csrf_token($token)) {
        $error = "Security validation failed.";
    } else {
        try {
            $stmt = $db->prepare("DELETE FROM awards WHERE id = ?");
            $stmt->execute([$id]);
            $success = "Award entry deleted successfully.";
        } catch (PDOException $e) {
            $error = "Database error: " . $e->getMessage();
        }
    }
}

// Fetch awards
try {
    $stmt = $db->query("SELECT * FROM awards ORDER BY sort_order ASC, year DESC");
    $awards = $stmt->fetchAll();
} catch (PDOException $e) {
    $awards = [];
    $error = "Failed to load awards: " . $e->getMessage();
}
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h3 mb-0 text-gray-800 font-weight-bold">Firm Awards</h1>
    <a href="award-edit.php" class="btn btn-primary"><i class="fa-solid fa-plus me-2"></i>Add Award Entry</a>
</div>

<?php if ($success): ?>
    <div class="alert alert-success"><?= e($success) ?></div>
<?php endif; ?>
<?php if ($error): ?>
    <div class="alert alert-danger"><?= e($error) ?></div>
<?php endif; ?>

<div class="card card-custom">
    <div class="card-body">
        <?php if (!empty($awards)): ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Award Logo</th>
                            <th>Award Title</th>
                            <th>Year</th>
                            <th>Sort Order</th>
                            <th>Status</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($awards as $awd): 
                            $logo_url = !empty($awd['image']) 
                                ? BASE_URL . 'admin/uploads/images/' . $awd['image'] 
                                : 'https://images.unsplash.com/photo-1454165804606-c3d57bc86b40?auto=format&fit=crop&w=100&q=80';
                        ?>
                            <tr>
                                <td>
                                    <img src="<?= e($logo_url) ?>" alt="<?= e($awd['title']) ?>" class="img-thumbnail" style="max-height: 40px; max-width: 60px; object-fit: contain; background-color:#f8fafc;">
                                </td>
                                <td><strong><?= e($awd['title']) ?></strong><br><small class="text-muted"><?= e(substr($awd['description'], 0, 80)) ?>...</small></td>
                                <td><span class="badge bg-secondary"><?= e($awd['year']) ?></span></td>
                                <td><?= (int)$awd['sort_order'] ?></td>
                                <td>
                                    <?php if ($awd['status'] === 'published'): ?>
                                        <span class="badge bg-success">Published</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">Draft</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end">
                                    <a href="award-edit.php?id=<?= $awd['id'] ?>" class="btn btn-sm btn-outline-primary me-1"><i class="fa-solid fa-pen"></i> Edit</a>
                                    <a href="awards.php?action=delete&id=<?= $awd['id'] ?>&csrf_token=<?= e(generate_csrf_token()) ?>" 
                                       class="btn btn-sm btn-outline-danger" 
                                       onclick="return confirm('Are you sure you want to delete this award entry?')">
                                       <i class="fa-solid fa-trash"></i> Delete
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <p class="text-center text-muted my-4">No awards registered. Click "Add Award Entry" to add one.</p>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>
