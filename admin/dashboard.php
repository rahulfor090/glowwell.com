<?php
/**
 * Glowwell.com — Admin Dashboard Home
 */
require_once __DIR__ . '/includes/admin-header.php';

// Fetch stats counts
try {
    // 1. News
    $countNews = $db->query("SELECT COUNT(*) FROM news")->fetchColumn();
    // 2. Attorneys
    $countAttorneys = $db->query("SELECT COUNT(*) FROM attorneys")->fetchColumn();
    // 3. Practices
    $countPractices = $db->query("SELECT COUNT(*) FROM practices")->fetchColumn();
    // 4. Industries
    $countIndustries = $db->query("SELECT COUNT(*) FROM industries")->fetchColumn();
    // 5. Unread Messages
    $countUnread = $db->query("SELECT COUNT(*) FROM contact_messages WHERE is_read = 0")->fetchColumn();
    // 6. Careers
    $countCareers = $db->query("SELECT COUNT(*) FROM careers WHERE status = 'published'")->fetchColumn();

    // Fetch 5 recent messages
    $stmtMsgs = $db->query("SELECT * FROM contact_messages ORDER BY created_at DESC LIMIT 5");
    $recent_messages = $stmtMsgs->fetchAll();
} catch (PDOException $e) {
    $countNews = $countAttorneys = $countPractices = $countIndustries = $countUnread = $countCareers = 0;
    $recent_messages = [];
}
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h2 text-dark font-weight-bold">Dashboard</h1>
    <span class="text-muted">Welcome back, <?= e($_SESSION['admin_username']) ?></span>
</div>

<!-- Stats Card Row -->
<div class="row g-4 mb-5">
    <!-- Unread Messages -->
    <div class="col-12 col-md-6 col-lg-4">
        <div class="card card-custom p-4 border-start border-5 border-warning">
            <div class="d-flex align-items-center">
                <div class="bg-warning bg-opacity-25 text-warning p-3 rounded-circle me-3">
                    <i class="fa-solid fa-envelope-open-text fs-3"></i>
                </div>
                <div>
                    <h6 class="text-muted mb-1 text-uppercase font-weight-bold" style="font-size:0.75rem; letter-spacing:1px;">Unread Messages</h6>
                    <h2 class="mb-0 fw-bold"><?= $countUnread ?></h2>
                </div>
            </div>
            <a href="messages.php" class="text-warning mt-3 fs-7 text-decoration-none">Open Inbox <i class="fa-solid fa-arrow-right"></i></a>
        </div>
    </div>
    <!-- Practices -->
    <div class="col-12 col-md-6 col-lg-4">
        <div class="card card-custom p-4 border-start border-5 border-primary">
            <div class="d-flex align-items-center">
                <div class="bg-primary bg-opacity-25 text-primary p-3 rounded-circle me-3">
                    <i class="fa-solid fa-briefcase fs-3"></i>
                </div>
                <div>
                    <h6 class="text-muted mb-1 text-uppercase font-weight-bold" style="font-size:0.75rem; letter-spacing:1px;">Practice Areas</h6>
                    <h2 class="mb-0 fw-bold"><?= $countPractices ?></h2>
                </div>
            </div>
            <a href="practices.php" class="text-primary mt-3 fs-7 text-decoration-none">Manage Practices <i class="fa-solid fa-arrow-right"></i></a>
        </div>
    </div>
    <!-- Attorneys -->
    <div class="col-12 col-md-6 col-lg-4">
        <div class="card card-custom p-4 border-start border-5 border-success">
            <div class="d-flex align-items-center">
                <div class="bg-success bg-opacity-25 text-success p-3 rounded-circle me-3">
                    <i class="fa-solid fa-user-tie fs-3"></i>
                </div>
                <div>
                    <h6 class="text-muted mb-1 text-uppercase font-weight-bold" style="font-size:0.75rem; letter-spacing:1px;">Attorneys / Partners</h6>
                    <h2 class="mb-0 fw-bold"><?= $countAttorneys ?></h2>
                </div>
            </div>
            <a href="attorneys.php" class="text-success mt-3 fs-7 text-decoration-none">Attorneys Directory <i class="fa-solid fa-arrow-right"></i></a>
        </div>
    </div>
    <!-- News articles -->
    <div class="col-12 col-md-6 col-lg-4">
        <div class="card card-custom p-4 border-start border-5 border-danger">
            <div class="d-flex align-items-center">
                <div class="bg-danger bg-opacity-25 text-danger p-3 rounded-circle me-3">
                    <i class="fa-solid fa-newspaper fs-3"></i>
                </div>
                <div>
                    <h6 class="text-muted mb-1 text-uppercase font-weight-bold" style="font-size:0.75rem; letter-spacing:1px;">Insights & News</h6>
                    <h2 class="mb-0 fw-bold"><?= $countNews ?></h2>
                </div>
            </div>
            <a href="news.php" class="text-danger mt-3 fs-7 text-decoration-none">Write Article <i class="fa-solid fa-arrow-right"></i></a>
        </div>
    </div>
    <!-- Industries -->
    <div class="col-12 col-md-6 col-lg-4">
        <div class="card card-custom p-4 border-start border-5 border-info">
            <div class="d-flex align-items-center">
                <div class="bg-info bg-opacity-25 text-info p-3 rounded-circle me-3">
                    <i class="fa-solid fa-industry fs-3"></i>
                </div>
                <div>
                    <h6 class="text-muted mb-1 text-uppercase font-weight-bold" style="font-size:0.75rem; letter-spacing:1px;">Industries served</h6>
                    <h2 class="mb-0 fw-bold"><?= $countIndustries ?></h2>
                </div>
            </div>
            <a href="industries.php" class="text-info mt-3 fs-7 text-decoration-none">Manage Industries <i class="fa-solid fa-arrow-right"></i></a>
        </div>
    </div>
    <!-- Open Positions -->
    <div class="col-12 col-md-6 col-lg-4">
        <div class="card card-custom p-4 border-start border-5 border-secondary">
            <div class="d-flex align-items-center">
                <div class="bg-secondary bg-opacity-25 text-secondary p-3 rounded-circle me-3">
                    <i class="fa-solid fa-graduation-cap fs-3"></i>
                </div>
                <div>
                    <h6 class="text-muted mb-1 text-uppercase font-weight-bold" style="font-size:0.75rem; letter-spacing:1px;">Open Jobs</h6>
                    <h2 class="mb-0 fw-bold"><?= $countCareers ?></h2>
                </div>
            </div>
            <a href="careers.php" class="text-secondary mt-3 fs-7 text-decoration-none">Manage Vacancies <i class="fa-solid fa-arrow-right"></i></a>
        </div>
    </div>
</div>

<!-- Recent Messages Section -->
<div class="card card-custom">
    <div class="card-header bg-white py-3">
        <h5 class="mb-0 fw-bold text-dark"><i class="fa-solid fa-inbox me-2 text-primary"></i>Recent Enquiries</h5>
    </div>
    <div class="card-body">
        <?php if (!empty($recent_messages)): ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Sender</th>
                            <th>Email</th>
                            <th>Subject</th>
                            <th>Date Received</th>
                            <th>Status</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recent_messages as $msg): ?>
                            <tr>
                                <td><strong><?= e($msg['name']) ?></strong></td>
                                <td><?= e($msg['email']) ?></td>
                                <td><?= e($msg['subject'] ?: '(No Subject)') ?></td>
                                <td><?= date('M d, Y H:i', strtotime($msg['created_at'])) ?></td>
                                <td>
                                    <?php if ($msg['is_read']): ?>
                                        <span class="badge bg-success-subtle text-success">Read</span>
                                    <?php else: ?>
                                        <span class="badge bg-warning-subtle text-warning">Unread</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end">
                                    <a href="message-view.php?id=<?= $msg['id'] ?>" class="btn btn-sm btn-outline-primary">View Message</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <p class="text-center text-muted my-4">Inbox is clean. No contact messages received.</p>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>
