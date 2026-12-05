<?php
/**
 * Glowwell.com — Admin Pages Directory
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
            $stmt = $db->prepare("DELETE FROM pages WHERE id = ?");
            $stmt->execute([$id]);
            $success = "Page deleted successfully.";
        } catch (PDOException $e) {
            $error = "Database error: " . $e->getMessage();
        }
    }
}

// Fetch all pages
try {
    $stmt = $db->query("SELECT id, title, slug, status, updated_at FROM pages ORDER BY title ASC");
    $pages = $stmt->fetchAll();
} catch (PDOException $e) {
    $pages = [];
    $error = "Failed to load pages: " . $e->getMessage();
}
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h3 mb-0 text-gray-800 font-weight-bold">Static Pages</h1>
    <a href="page-edit.php" class="btn btn-primary"><i class="fa-solid fa-plus me-2"></i>Create New Page</a>
</div>

<?php if ($success): ?>
    <div class="alert alert-success"><?= e($success) ?></div>
<?php endif; ?>
<?php if ($error): ?>
    <div class="alert alert-danger"><?= e($error) ?></div>
<?php endif; ?>

<div class="card card-custom">
    <div class="card-body">
        <?php if (!empty($pages)): ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Page Title</th>
                            <th>Slug / Route</th>
                            <th>Status</th>
                            <th>Last Updated</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($pages as $p): ?>
                            <tr>
                                <td><strong><?= e($p['title']) ?></strong></td>
                                <td><code class="text-secondary">page.php?slug=<?= e($p['slug']) ?></code></td>
                                <td>
                                    <?php if ($p['status'] === 'published'): ?>
                                        <span class="badge bg-success">Published</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">Draft</span>
                                    <?php endif; ?>
                                </td>
                                <td><?= date('M d, Y H:i', strtotime($p['updated_at'])) ?></td>
                                <td class="text-end">
                                    <a href="<?= e(BASE_URL) ?>page.php?slug=<?= e($p['slug']) ?>" target="_blank" class="btn btn-sm btn-outline-secondary me-1"><i class="fa-solid fa-eye"></i> View</a>
                                    <a href="page-edit.php?id=<?= $p['id'] ?>" class="btn btn-sm btn-outline-primary me-1"><i class="fa-solid fa-pen"></i> Edit</a>
                                    
                                    <a href="pages.php?action=delete&id=<?= $p['id'] ?>&csrf_token=<?= e(generate_csrf_token()) ?>" 
                                       class="btn btn-sm btn-outline-danger" 
                                       onclick="return confirm('Are you sure you want to delete this static page? All references in navigation menus will break.')">
                                       <i class="fa-solid fa-trash"></i> Delete
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <p class="text-center text-muted my-4">No static pages created yet. Click "Create New Page" to add one.</p>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>
