<?php
/**
 * Glowwell.com — Admin Offices Directory
 */
require_once __DIR__ . '/includes/admin-header.php';

$success = '';
$error = '';

// Handle Delete Request
if (isset($_GET['action']) && $_GET['action'] === 'delete') {
    $id = (int)($_GET['id'] ?? 0);
    $token = $_GET['csrf_token'] ?? '';

    if (!verify_csrf_token($token)) {
        $error = "Security token mismatch.";
    } else {
        try {
            $stmt = $db->prepare("DELETE FROM offices WHERE id = ?");
            $stmt->execute([$id]);
            $success = "Office location deleted successfully.";
        } catch (PDOException $e) {
            $error = "Database error: " . $e->getMessage();
        }
    }
}

// Fetch offices
try {
    $stmt = $db->query("SELECT * FROM offices ORDER BY sort_order ASC");
    $offices = $stmt->fetchAll();
} catch (PDOException $e) {
    $offices = [];
    $error = "Failed to load offices: " . $e->getMessage();
}
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h3 mb-0 text-gray-800 font-weight-bold">Office Locations</h1>
    <a href="office-edit.php" class="btn btn-primary"><i class="fa-solid fa-plus me-2"></i>Add Office Branch</a>
</div>

<?php if ($success): ?>
    <div class="alert alert-success"><?= e($success) ?></div>
<?php endif; ?>
<?php if ($error): ?>
    <div class="alert alert-danger"><?= e($error) ?></div>
<?php endif; ?>

<div class="card card-custom">
    <div class="card-body">
        <?php if (!empty($offices)): ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Branch image</th>
                            <th>City / Location</th>
                            <th>Address</th>
                            <th>Phone / Email</th>
                            <th>Map Status</th>
                            <th>Sort Order</th>
                            <th>Status</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($offices as $ofc): 
                            $img_url = !empty($ofc['image']) 
                                ? BASE_URL . 'admin/uploads/images/' . $ofc['image'] 
                                : 'https://images.unsplash.com/photo-1497366216548-37526070297c?auto=format&fit=crop&w=100&q=80';
                        ?>
                            <tr>
                                <td>
                                    <img src="<?= e($img_url) ?>" alt="<?= e($ofc['city']) ?>" class="img-thumbnail" style="max-height: 40px; max-width: 60px; object-fit: cover;">
                                </td>
                                <td><strong><?= e($ofc['city']) ?></strong></td>
                                <td><span style="font-size:0.85rem;"><?= e($ofc['address']) ?></span></td>
                                <td>
                                    <span style="font-size:0.85rem;"><?= e($ofc['phone']) ?></span><br>
                                    <span style="font-size:0.85rem;" class="text-muted"><?= e($ofc['email']) ?></span>
                                </td>
                                <td>
                                    <?php if (!empty($ofc['map_embed'])): ?>
                                        <span class="badge bg-success"><i class="fa-solid fa-map-pin"></i> Embedded</span>
                                    <?php else: ?>
                                        <span class="text-muted">None</span>
                                    <?php endif; ?>
                                </td>
                                <td><?= (int)$ofc['sort_order'] ?></td>
                                <td>
                                    <?php if ($ofc['status'] === 'published'): ?>
                                        <span class="badge bg-success">Published</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">Draft</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end">
                                    <a href="office-edit.php?id=<?= $ofc['id'] ?>" class="btn btn-sm btn-outline-primary me-1"><i class="fa-solid fa-pen"></i> Edit</a>
                                    <a href="offices.php?action=delete&id=<?= $ofc['id'] ?>&csrf_token=<?= e(generate_csrf_token()) ?>" 
                                       class="btn btn-sm btn-outline-danger" 
                                       onclick="return confirm('Are you sure you want to delete this office branch?')">
                                       <i class="fa-solid fa-trash"></i> Delete
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <p class="text-center text-muted my-4">No office branches registered yet. Click "Add Office Branch" to add one.</p>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>
