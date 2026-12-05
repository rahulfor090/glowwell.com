<?php
/**
 * Glowwell.com — Read Enquiry Message Details
 */
require_once __DIR__ . '/includes/admin-header.php';

$id = (int)($_GET['id'] ?? 0);

if ($id <= 0) {
    header("Location: messages.php");
    exit;
}

try {
    // 1. Fetch message details
    $stmt = $db->prepare("SELECT * FROM contact_messages WHERE id = ? LIMIT 1");
    $stmt->execute([$id]);
    $msg = $stmt->fetch();
    
    if (!$msg) {
        header("Location: messages.php");
        exit;
    }

    // 2. Mark as read immediately on display
    if (!$msg['is_read']) {
        $stmtUpdate = $db->prepare("UPDATE contact_messages SET is_read = 1 WHERE id = ?");
        $stmtUpdate->execute([$id]);
        // Update local variable
        $msg['is_read'] = 1;
    }
} catch (PDOException $e) {
    die("Database error loading message: " . $e->getMessage());
}
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h3 mb-0 text-gray-800 font-weight-bold">Read Enquiry</h1>
    <div class="d-flex gap-2">
        <a href="messages.php?action=mark_unread&id=<?= $msg['id'] ?>&csrf_token=<?= e(generate_csrf_token()) ?>" class="btn btn-outline-warning btn-sm"><i class="fa-solid fa-envelope me-1"></i> Mark as Unread</a>
        <a href="messages.php?action=delete&id=<?= $msg['id'] ?>&csrf_token=<?= e(generate_csrf_token()) ?>" 
           class="btn btn-danger btn-sm" 
           onclick="return confirm('Are you sure you want to delete this enquiry?')">
           <i class="fa-solid fa-trash me-1"></i> Delete
        </a>
        <a href="messages.php" class="btn btn-outline-secondary btn-sm"><i class="fa-solid fa-arrow-left me-1"></i> Back to Inbox</a>
    </div>
</div>

<div class="card card-custom">
    <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center">
        <h5 class="mb-0 fw-bold text-primary">Sender Details</h5>
        <span class="text-muted" style="font-size:0.9rem;">Received: <?= date('M d, Y H:i:s', strtotime($msg['created_at'])) ?></span>
    </div>
    
    <div class="card-body p-4">
        <!-- Metadata Info -->
        <div class="row g-3 mb-4 bg-light p-3 border rounded">
            <div class="col-md-4">
                <span class="text-muted d-block fs-7">Sender Name</span>
                <strong><?= e($msg['name']) ?></strong>
            </div>
            <div class="col-md-4">
                <span class="text-muted d-block fs-7">Email Address</span>
                <strong><a href="mailto:<?= e($msg['email']) ?>"><?= e($msg['email']) ?></a></strong>
            </div>
            <div class="col-md-4">
                <span class="text-muted d-block fs-7">Phone Number</span>
                <strong><?= e($msg['phone'] ?: 'N/A') ?></strong>
            </div>
            <div class="col-md-6 mt-3">
                <span class="text-muted d-block fs-7">Subject / Area of Interest</span>
                <strong><?= e($msg['subject'] ?: '(No Subject)') ?></strong>
            </div>
            <div class="col-md-6 mt-3">
                <span class="text-muted d-block fs-7">Target Office location</span>
                <span class="badge bg-secondary"><?= e($msg['office'] ?: 'General') ?></span>
            </div>
        </div>

        <!-- Message Body Content -->
        <div class="mb-3">
            <label class="form-label fw-semibold border-bottom pb-2 w-100 mb-3 text-secondary">Message Body</label>
            <div class="border rounded p-4 font-monospace bg-white" style="white-space: pre-wrap; line-height: 1.8; font-size: 0.95rem; min-height: 200px;">
                <?= e($msg['message']) ?>
            </div>
        </div>
        
        <!-- Quick Reply helper -->
        <div class="mt-4 text-end">
            <a href="mailto:<?= e($msg['email']) ?>?subject=Re: <?= urlencode($msg['subject'] ?: 'Inquiry Reply') ?>" class="btn btn-primary"><i class="fa-solid fa-reply me-2"></i>Compose Email Reply</a>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>
