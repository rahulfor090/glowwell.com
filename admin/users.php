<?php
/**
 * Glowwell.com — Admin Users & Accounts Management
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
    } elseif ($id === (int)$_SESSION['admin_user_id']) {
        $error = "You cannot delete your own admin account while logged in.";
    } else {
        try {
            $stmt = $db->prepare("DELETE FROM admins WHERE id = ?");
            $stmt->execute([$id]);
            $success = "Admin account removed successfully.";
        } catch (PDOException $e) {
            $error = "Database error: " . $e->getMessage();
        }
    }
}

// Handle Add New User Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_user') {
    $csrf = $_POST['csrf_token'] ?? '';
    if (!verify_csrf_token($csrf)) {
        $error = "Security validation failed.";
    } else {
        $username = trim($_POST['username'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = trim($_POST['password'] ?? '');
        $role = $_POST['role'] ?? 'editor';

        if (empty($username) || empty($email) || empty($password)) {
            $error = "Please fill out all required fields (Username, Email, Password).";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = "Please enter a valid email address.";
        } else {
            try {
                // Check if username already exists
                $stmtCheck = $db->prepare("SELECT COUNT(*) FROM admins WHERE username = ?");
                $stmtCheck->execute([$username]);
                if ($stmtCheck->fetchColumn() > 0) {
                    $error = "Username already taken.";
                } else {
                    $hash = password_hash($password, PASSWORD_DEFAULT);
                    $stmtIns = $db->prepare("INSERT INTO admins (username, email, password_hash, role) VALUES (?, ?, ?, ?)");
                    $stmtIns->execute([$username, $email, $hash, $role]);
                    $success = "New administrator '$username' added successfully.";
                }
            } catch (PDOException $e) {
                $error = "Database error adding user: " . $e->getMessage();
            }
        }
    }
}

// Handle Change Own Password Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'change_pass') {
    $csrf = $_POST['csrf_token'] ?? '';
    if (!verify_csrf_token($csrf)) {
        $error = "Security token validation failed.";
    } else {
        $current_pass = $_POST['current_password'] ?? '';
        $new_pass = $_POST['new_password'] ?? '';
        $confirm_pass = $_POST['confirm_password'] ?? '';

        if (empty($current_pass) || empty($new_pass) || empty($confirm_pass)) {
            $error = "All password fields are required.";
        } elseif ($new_pass !== $confirm_pass) {
            $error = "New password and confirmation do not match.";
        } elseif (strlen($new_pass) < 6) {
            $error = "New password must be at least 6 characters long.";
        } else {
            try {
                // Fetch current hash
                $stmtHash = $db->prepare("SELECT password_hash FROM admins WHERE id = ? LIMIT 1");
                $stmtHash->execute([$_SESSION['admin_user_id']]);
                $hash = $stmtHash->fetchColumn();

                if ($hash && password_verify($current_pass, $hash)) {
                    $new_hash = password_hash($new_pass, PASSWORD_DEFAULT);
                    $stmtUpdate = $db->prepare("UPDATE admins SET password_hash = ? WHERE id = ?");
                    $stmtUpdate->execute([$new_hash, $_SESSION['admin_user_id']]);
                    $success = "Your password has been changed successfully.";
                } else {
                    $error = "The current password you entered is incorrect.";
                }
            } catch (PDOException $e) {
                $error = "Database error changing password: " . $e->getMessage();
            }
        }
    }
}

// Fetch all admin users
try {
    $stmtUsers = $db->query("SELECT id, username, email, role, created_at, last_login FROM admins ORDER BY username ASC");
    $admins = $stmtUsers->fetchAll();
} catch (PDOException $e) {
    $admins = [];
}
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h3 mb-0 text-gray-800 font-weight-bold">Admin User Accounts</h1>
</div>

<?php if ($success): ?>
    <div class="alert alert-success"><?= e($success) ?></div>
<?php endif; ?>
<?php if ($error): ?>
    <div class="alert alert-danger"><?= e($error) ?></div>
<?php endif; ?>

<div class="row g-4">
    <!-- Left Column: Users list -->
    <div class="col-lg-7">
        <div class="card card-custom">
            <div class="card-header bg-white py-3">
                <h5 class="mb-0 fw-bold text-dark"><i class="fa-solid fa-users me-2 text-primary"></i>Admin Users Directory</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0" style="font-size:0.9rem;">
                        <thead class="table-light">
                            <tr>
                                <th>Username</th>
                                <th>Email</th>
                                <th>Role</th>
                                <th>Created</th>
                                <th>Last Login</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($admins as $u): ?>
                                <tr>
                                    <td><strong><?= e($u['username']) ?></strong></td>
                                    <td><?= e($u['email']) ?></td>
                                    <td>
                                        <span class="badge <?= $u['role'] === 'superadmin' ? 'bg-danger' : 'bg-secondary' ?>">
                                            <?= e($u['role']) ?>
                                        </span>
                                    </td>
                                    <td><?= date('Y-m-d', strtotime($u['created_at'])) ?></td>
                                    <td><?= $u['last_login'] ? date('M d, H:i', strtotime($u['last_login'])) : '<span class="text-muted">Never</span>' ?></td>
                                    <td class="text-end">
                                        <?php if ($u['id'] !== (int)$_SESSION['admin_user_id']): ?>
                                            <a href="users.php?action=delete&id=<?= $u['id'] ?>&csrf_token=<?= e(generate_csrf_token()) ?>" 
                                               class="btn btn-sm btn-outline-danger" 
                                               onclick="return confirm('Are you sure you want to delete this administrator account?')">
                                               <i class="fa-solid fa-trash"></i> Delete
                                            </a>
                                        <?php else: ?>
                                            <span class="badge bg-success-subtle text-success">You</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Right Column: Add User & Change Password Forms -->
    <div class="col-lg-5">
        
        <!-- Form 1: Add User (only visible/manageable by superadmin ideally, but available in backoffice) -->
        <div class="card card-custom p-4 mb-4">
            <h5 class="fw-bold mb-3 text-primary"><i class="fa-solid fa-user-plus me-2"></i>Create New Account</h5>
            
            <form action="users.php" method="POST">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="add_user">

                <div class="mb-3">
                    <label class="form-label fw-semibold">Username *</label>
                    <input type="text" name="username" class="form-control form-control-sm" required placeholder="e.g. jdoe">
                </div>

                <div class="mb-3">
                    <label class="form-label fw-semibold">Email Address *</label>
                    <input type="email" name="email" class="form-control form-control-sm" required placeholder="jdoe@glowwell.com">
                </div>

                <div class="mb-3">
                    <label class="form-label fw-semibold">Initial Password *</label>
                    <input type="password" name="password" class="form-control form-control-sm" required placeholder="••••••••">
                </div>

                <div class="mb-4">
                    <label class="form-label fw-semibold">Permission Role</label>
                    <select name="role" class="form-select form-select-sm">
                        <option value="editor">Editor (Create/Edit content only)</option>
                        <option value="superadmin">Superadmin (Full settings + user access)</option>
                    </select>
                </div>

                <button type="submit" class="btn btn-sm btn-primary w-100">Create Account</button>
            </form>
        </div>

        <!-- Form 2: Change Own Password -->
        <div class="card card-custom p-4">
            <h5 class="fw-bold mb-3 text-primary"><i class="fa-solid fa-key me-2"></i>Change Your Password</h5>
            
            <form action="users.php" method="POST">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="change_pass">

                <div class="mb-3">
                    <label class="form-label fw-semibold">Current Password *</label>
                    <input type="password" name="current_password" class="form-control form-control-sm" required placeholder="••••••••">
                </div>

                <div class="mb-3">
                    <label class="form-label fw-semibold">New Password * (Min 6 characters)</label>
                    <input type="password" name="new_password" class="form-control form-control-sm" required placeholder="••••••••">
                </div>

                <div class="mb-4">
                    <label class="form-label fw-semibold">Confirm New Password *</label>
                    <input type="password" name="confirm_password" class="form-control form-control-sm" required placeholder="••••••••">
                </div>

                <button type="submit" class="btn btn-sm btn-outline-primary w-100">Change Password</button>
            </form>
        </div>

    </div>
</div>

<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>
