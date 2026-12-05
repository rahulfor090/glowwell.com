<?php
/**
 * Glowwell.com — Admin Job Applications Directory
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
            // Fetch resume file path first to delete file on disk
            $stmtPath = $db->prepare("SELECT resume_path FROM job_applications WHERE id = ?");
            $stmtPath->execute([$id]);
            $resume_path = $stmtPath->fetchColumn();

            // Delete record
            $stmt = $db->prepare("DELETE FROM job_applications WHERE id = ?");
            $stmt->execute([$id]);

            // Unlink file if it exists
            if (!empty($resume_path)) {
                $full_file_path = ROOT_PATH . $resume_path;
                if (file_exists($full_file_path)) {
                    unlink($full_file_path);
                }
            }

            $success = "Job application and resume file deleted successfully.";
        } catch (PDOException $e) {
            $error = "Database error: " . $e->getMessage();
        }
    }
}

// Fetch applications
try {
    $stmtApps = $db->query("
        SELECT ja.*, c.title AS job_title, c.location AS job_location 
        FROM job_applications ja 
        LEFT JOIN careers c ON ja.career_id = c.id 
        ORDER BY ja.applied_at DESC
    ");
    $applications = $stmtApps->fetchAll();
} catch (PDOException $e) {
    $applications = [];
    $error = "Failed to load applications: " . $e->getMessage();
}
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h3 mb-0 text-gray-800 font-weight-bold">Candidate Applications</h1>
    <a href="careers.php" class="btn btn-outline-secondary"><i class="fa-solid fa-graduation-cap me-2"></i>Manage Vacancies</a>
</div>

<?php if ($success): ?>
    <div class="alert alert-success"><?= e($success) ?></div>
<?php endif; ?>
<?php if ($error): ?>
    <div class="alert alert-danger"><?= e($error) ?></div>
<?php endif; ?>

<div class="card card-custom">
    <div class="card-body">
        <?php if (!empty($applications)): ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Candidate</th>
                            <th>Contact Info</th>
                            <th>Applied For</th>
                            <th>Applied At</th>
                            <th>Resume</th>
                            <th>Cover Note / Pitch</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($applications as $app): 
                            $job_display = ($app['career_id'] == -1) 
                                ? 'Speculative Application' 
                                : ($app['job_title'] ? $app['job_title'] . ' (' . $app['job_location'] . ')' : '(Vacancy Deleted)');
                        ?>
                            <tr>
                                <td><strong><?= e($app['name']) ?></strong></td>
                                <td>
                                    <span style="font-size:0.85rem;"><i class="fa-solid fa-envelope me-1"></i> <a href="mailto:<?= e($app['email']) ?>"><?= e($app['email']) ?></a></span><br>
                                    <?php if (!empty($app['phone'])): ?>
                                        <span style="font-size:0.85rem;" class="text-muted"><i class="fa-solid fa-phone me-1"></i> <?= e($app['phone']) ?></span>
                                    <?php endif; ?>
                                </td>
                                <td><span class="badge bg-primary bg-opacity-10 text-primary py-2 px-3 fw-semibold"><?= e($job_display) ?></span></td>
                                <td><?= date('M d, Y H:i', strtotime($app['applied_at'])) ?></td>
                                <td>
                                    <?php if (!empty($app['resume_path'])): ?>
                                        <a href="<?= e(BASE_URL . $app['resume_path']) ?>" target="_blank" class="btn btn-sm btn-light text-primary fw-semibold border"><i class="fa-solid fa-file-pdf text-danger me-1"></i> Download CV</a>
                                    <?php else: ?>
                                        <span class="text-muted">No File</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if (!empty($app['cover_note'])): ?>
                                        <button type="button" class="btn btn-sm btn-link p-0 text-decoration-underline" data-bs-toggle="collapse" data-bs-target="#note-<?= $app['id'] ?>">View Pitch</button>
                                        <div class="collapse mt-2" id="note-<?= $app['id'] ?>">
                                            <div class="bg-light p-3 border rounded font-monospace" style="font-size:0.8rem; max-width:300px; white-space:pre-wrap;"><?= e($app['cover_note']) ?></div>
                                        </div>
                                    <?php else: ?>
                                        <span class="text-muted">—</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end">
                                    <a href="applications.php?action=delete&id=<?= $app['id'] ?>&csrf_token=<?= e(generate_csrf_token()) ?>" 
                                       class="btn btn-sm btn-outline-danger" 
                                       onclick="return confirm('Are you sure you want to delete this job application? The uploaded resume will be permanently unlinked on disk.')">
                                       <i class="fa-solid fa-trash"></i> Delete
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <p class="text-center text-muted my-4">No job applications received yet.</p>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>
