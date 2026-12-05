<?php
/**
 * Glowwell.com — Admin Enquiry Messages Inbox
 */
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/functions.php';

// Auth Guard Check
if (empty($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: " . BASE_URL . "admin/index.php");
    exit;
}

$success = '';
$error = '';

try {
    $db = DB::connect();
} catch (Exception $e) {
    die("Database Connection failed.");
}

// ==========================================
// CSV EXPORT HANDLER
// ==========================================
if (isset($_GET['action']) && $_GET['action'] === 'export') {
    $token = $_GET['csrf_token'] ?? '';
    if (!verify_csrf_token($token)) {
        die("Security token validation failed. Please refresh the inbox page.");
    }

    // Set download headers
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=glowwell_enquiries_' . date('Y-m-d_H-i') . '.csv');
    
    $output = fopen('php://output', 'w');
    // Column headings
    fputcsv($output, ['ID', 'Sender Name', 'Email', 'Phone', 'Subject', 'Target Office', 'Message Body', 'Read Status', 'Date Received']);

    try {
        $stmtExport = $db->query("SELECT id, name, email, phone, subject, office, message, is_read, created_at FROM contact_messages ORDER BY created_at DESC");
        while ($row = $stmtExport->fetch()) {
            $status = $row['is_read'] ? 'Read' : 'Unread';
            fputcsv($output, [
                $row['id'],
                $row['name'],
                $row['email'],
                $row['phone'],
                $row['subject'],
                $row['office'],
                $row['message'],
                $status,
                $row['created_at']
            ]);
        }
    } catch (PDOException $e) {
        // Silence errors inside stream
    }
    fclose($output);
    exit;
}

// ==========================================
// ACTIONS (Read / Delete)
// ==========================================
if (isset($_GET['action'])) {
    $id = (int)($_GET['id'] ?? 0);
    $token = $_GET['csrf_token'] ?? '';

    if (!verify_csrf_token($token)) {
        $error = "Security validation failed. Reload page.";
    } else {
        if ($_GET['action'] === 'delete') {
            try {
                $stmt = $db->prepare("DELETE FROM contact_messages WHERE id = ?");
                $stmt->execute([$id]);
                $success = "Message deleted successfully.";
            } catch (PDOException $e) {
                $error = "Failed to delete: " . $e->getMessage();
            }
        } elseif ($_GET['action'] === 'mark_read') {
            try {
                $stmt = $db->prepare("UPDATE contact_messages SET is_read = 1 WHERE id = ?");
                $stmt->execute([$id]);
                $success = "Message marked as read.";
            } catch (PDOException $e) {
                $error = "Database error: " . $e->getMessage();
            }
        } elseif ($_GET['action'] === 'mark_unread') {
            try {
                $stmt = $db->prepare("UPDATE contact_messages SET is_read = 0 WHERE id = ?");
                $stmt->execute([$id]);
                $success = "Message marked as unread.";
            } catch (PDOException $e) {
                $error = "Database error: " . $e->getMessage();
            }
        }
    }
}

// Fetch messages list
try {
    $stmtMsgs = $db->query("SELECT * FROM contact_messages ORDER BY created_at DESC");
    $messages = $stmtMsgs->fetchAll();
} catch (PDOException $e) {
    $messages = [];
    $error = "Failed to load messages: " . $e->getMessage();
}

// Import header layout since we didn't require it at the very top (due to CSV stream exit logic)
require_once __DIR__ . '/includes/admin-header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h3 mb-0 text-gray-800 font-weight-bold">Messages Inbox</h1>
    <?php if (!empty($messages)): ?>
        <a href="messages.php?action=export&csrf_token=<?= e(generate_csrf_token()) ?>" class="btn btn-outline-success">
            <i class="fa-solid fa-file-csv me-2"></i>Export Inbox CSV
        </a>
    <?php endif; ?>
</div>

<?php if ($success): ?>
    <div class="alert alert-success"><?= e($success) ?></div>
<?php endif; ?>
<?php if ($error): ?>
    <div class="alert alert-danger"><?= e($error) ?></div>
<?php endif; ?>

<div class="card card-custom">
    <div class="card-body">
        <?php if (!empty($messages)): ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Sender</th>
                            <th>Email / Phone</th>
                            <th>Subject</th>
                            <th>Office Location</th>
                            <th>Received At</th>
                            <th>Status</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($messages as $msg): ?>
                            <tr class="<?= $msg['is_read'] ? '' : 'table-warning fw-bold' ?>" style="transition: background-color 0.2s;">
                                <td><?= e($msg['name']) ?></td>
                                <td>
                                    <span style="font-size:0.85rem;"><a href="mailto:<?= e($msg['email']) ?>"><?= e($msg['email']) ?></a></span><br>
                                    <span style="font-size:0.85rem;" class="text-muted"><?= e($msg['phone']) ?></span>
                                </td>
                                <td><?= e($msg['subject'] ?: '(No Subject)') ?></td>
                                <td><span class="badge bg-secondary"><?= e($msg['office'] ?: 'General') ?></span></td>
                                <td><?= date('M d, Y H:i', strtotime($msg['created_at'])) ?></td>
                                <td>
                                    <?php if ($msg['is_read']): ?>
                                        <span class="badge bg-success-subtle text-success">Read</span>
                                    <?php else: ?>
                                        <span class="badge bg-warning text-dark">Unread</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end">
                                    <div class="btn-group">
                                        <a href="message-view.php?id=<?= $msg['id'] ?>" class="btn btn-sm btn-outline-primary"><i class="fa-solid fa-envelope-open"></i> Read</a>
                                        
                                        <?php if ($msg['is_read']): ?>
                                            <a href="messages.php?action=mark_unread&id=<?= $msg['id'] ?>&csrf_token=<?= e(generate_csrf_token()) ?>" 
                                               class="btn btn-sm btn-outline-warning" title="Mark Unread">
                                               <i class="fa-solid fa-envelope"></i>
                                            </a>
                                        <?php else: ?>
                                            <a href="messages.php?action=mark_read&id=<?= $msg['id'] ?>&csrf_token=<?= e(generate_csrf_token()) ?>" 
                                               class="btn btn-sm btn-outline-success" title="Mark Read">
                                               <i class="fa-solid fa-envelope-circle-check"></i>
                                            </a>
                                        <?php endif; ?>

                                        <a href="messages.php?action=delete&id=<?= $msg['id'] ?>&csrf_token=<?= e(generate_csrf_token()) ?>" 
                                           class="btn btn-sm btn-outline-danger" 
                                           onclick="return confirm('Are you sure you want to delete this message?')">
                                           <i class="fa-solid fa-trash"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <p class="text-center text-muted my-4">Inbox is empty. No enquiries received yet.</p>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>
