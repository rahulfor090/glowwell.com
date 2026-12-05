<?php
/**
 * Glowwell.com — Admin Careers Directory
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
            $stmt = $db->prepare("DELETE FROM careers WHERE id = ?");
            $stmt->execute([$id]);
            $success = "Job vacancy deleted successfully.";
        } catch (PDOException $e) {
            $error = "Database error: " . $e->getMessage();
        }
    }
}

// Fetch all careers
try {
    $stmt = $db->query("SELECT * FROM careers ORDER BY sort_order ASC, posted_date DESC");
    $careers = $stmt->fetchAll();
} catch (PDOException $e) {
    $careers = [];
    $error = "Failed to load job listings: " . $e->getMessage();
}
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h3 mb-0 text-gray-800 font-weight-bold">Career Vacancies</h1>
    <div class="d-flex gap-2">
        <a href="applications.php" class="btn btn-outline-primary"><i class="fa-solid fa-file-user me-2"></i>View Applications</a>
        <a href="career-edit.php" class="btn btn-primary"><i class="fa-solid fa-plus me-2"></i>Add Job Opening</a>
    </div>
</div>

<?php if ($success): ?>
    <div class="alert alert-success"><?= e($success) ?></div>
<?php endif; ?>
<?php if ($error): ?>
    <div class="alert alert-danger"><?= e($error) ?></div>
<?php endif; ?>

<div class="card card-custom">
    <div class="card-body">
        <?php if (!empty($careers)): ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Job Title</th>
                            <th>Job Type</th>
                            <th>Location</th>
                            <th>Date Posted</th>
                            <th>Sort Order</th>
                            <th>Status</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($careers as $job): 
                            $post_date = $job['posted_date'] ? date('M d, Y', strtotime($job['posted_date'])) : 'Recent';
                        ?>
                            <tr>
                                <td><strong><?= e($job['title']) ?></strong></td>
                                <td><span class="badge bg-primary"><?= e($job['job_type']) ?></span></td>
                                <td><?= e($job['location']) ?></td>
                                <td><?= e($post_date) ?></td>
                                <td><?= (int)$job['sort_order'] ?></td>
                                <td>
                                    <?php if ($job['status'] === 'published'): ?>
                                        <span class="badge bg-success">Published</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">Draft</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end">
                                    <a href="career-edit.php?id=<?= $job['id'] ?>" class="btn btn-sm btn-outline-primary me-1"><i class="fa-solid fa-pen"></i> Edit</a>
                                    <a href="careers.php?action=delete&id=<?= $job['id'] ?>&csrf_token=<?= e(generate_csrf_token()) ?>" 
                                       class="btn btn-sm btn-outline-danger" 
                                       onclick="return confirm('Are you sure you want to delete this job vacancy? Related candidate applications will have nullified links.')">
                                       <i class="fa-solid fa-trash"></i> Delete
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <p class="text-center text-muted my-4">No job openings registered yet. Click "Add Job Opening" to add one.</p>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>
