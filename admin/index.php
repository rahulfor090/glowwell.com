<?php
/**
 * Glowwell.com — Admin Login Page
 */
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';

// Redirect to dashboard if already logged in
if (isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true) {
    header("Location: " . BASE_URL . "admin/dashboard.php");
    exit;
}

$error = '';
$notice = $_GET['error'] ?? '';

if ($notice === 'session_expired') {
    $error = "Your session expired. Please log in again.";
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf = $_POST['csrf_token'] ?? '';
    if (!verify_csrf_token($csrf)) {
        $error = "Security verification failed. Please reload the page.";
    } else {
        $username = trim($_POST['username'] ?? '');
        $password = trim($_POST['password'] ?? '');

        if (empty($username) || empty($password)) {
            $error = "Please enter both username and password.";
        } else {
            // Check lockout status
            if (check_login_lockout($username)) {
                $error = "This account is locked for 15 minutes due to 5 consecutive failed login attempts.";
            } else {
                try {
                    $db = DB::connect();
                    $stmt = $db->prepare("SELECT * FROM admins WHERE username = ? LIMIT 1");
                    $stmt->execute([$username]);
                    $admin = $stmt->fetch();

                    if ($admin && password_verify($password, $admin['password_hash'])) {
                        // Success! Reset login attempts
                        reset_failed_logins($username);

                        // Save session values
                        $_SESSION['admin_logged_in'] = true;
                        $_SESSION['admin_user_id'] = $admin['id'];
                        $_SESSION['admin_username'] = $admin['username'];
                        $_SESSION['admin_role'] = $admin['role'];
                        $_SESSION['admin_last_activity'] = time();
                        $_SESSION['admin_session_regenerated'] = time();

                        header("Location: " . BASE_URL . "admin/dashboard.php");
                        exit;
                    } else {
                        // Failed login attempt
                        $remaining = record_failed_login($username);
                        if ($remaining <= 0) {
                            $error = "Too many failed attempts. This account is now locked for 15 minutes.";
                        } else {
                            $error = "Invalid username or password. $remaining attempts remaining before lockout.";
                        }
                    }
                } catch (PDOException $e) {
                    $error = "Database error. Please configure DB credentials.";
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Glowwell Admin — Login</title>
    <!-- Bootstrap 5 CDN -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #071526 0%, #0B1F3A 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Inter', sans-serif;
            color: #1E2A38;
        }
        .login-card {
            background: #FFFFFF;
            border-radius: 12px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
            width: 100%;
            max-width: 420px;
            padding: 2.5rem;
            border-top: 5px solid #C9A227;
        }
        .login-title {
            font-size: 1.8rem;
            font-weight: 700;
            text-align: center;
            color: #0B1F3A;
            margin-bottom: 1.5rem;
        }
        .btn-primary {
            background-color: #0B1F3A;
            border-color: #0B1F3A;
        }
        .btn-primary:hover {
            background-color: #C9A227;
            border-color: #C9A227;
        }
    </style>
</head>
<body>

<div class="login-card">
    <h1 class="login-title">Glowwell Backoffice</h1>
    <p class="text-muted text-center mb-4">Please log in to manage your site</p>

    <?php if (!empty($error)): ?>
        <div class="alert alert-danger" role="alert" style="font-size: 0.9rem;">
            <?= e($error) ?>
        </div>
    <?php endif; ?>

    <form action="index.php" method="POST">
        <?= csrf_field() ?>
        
        <div class="mb-3">
            <label for="username" class="form-label font-weight-bold">Username</label>
            <input type="text" name="username" id="username" class="form-control" placeholder="admin" required autofocus>
        </div>

        <div class="mb-4">
            <label for="password" class="form-label">Password</label>
            <input type="password" name="password" id="password" class="form-control" placeholder="••••••••" required>
        </div>

        <button type="submit" class="btn btn-primary w-100 py-2 font-weight-bold">Sign In</button>
    </form>
</div>

</body>
</html>
