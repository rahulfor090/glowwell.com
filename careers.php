<?php
/**
 * Glowwell.com — Careers / Job Openings Page
 */
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';

$page_title = "Careers";

$error = '';
$success = '';

try {
    $db = DB::connect();
    
    // Fetch published careers list
    $stmtJobs = $db->query("SELECT * FROM careers WHERE status = 'published' ORDER BY sort_order ASC, posted_date DESC");
    $jobs = $stmtJobs->fetchAll();
} catch (PDOException $e) {
    $jobs = [];
}

// Handle application submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf = $_POST['csrf_token'] ?? '';
    if (!verify_csrf_token($csrf)) {
        $error = "Security validation failed. Please refresh and try again.";
    } else {
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $career_id = (int)($_POST['career_id'] ?? 0);
        $cover_note = trim($_POST['cover_note'] ?? '');

        // Validation checks
        if (empty($name) || empty($email) || $career_id <= 0) {
            $error = "Please fill out all required fields (Name, Email, Job Choice).";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = "The email address you entered is invalid.";
        } elseif (empty($_FILES['resume']['name'])) {
            $error = "You must upload a resume to submit your application.";
        } else {
            $file = $_FILES['resume'];
            $filename = $file['name'];
            $filetmp = $file['tmp_name'];
            $filesize = $file['size'];
            $fileerr = $file['error'];

            // Validate Extensions & Mime Types
            $allowed_exts = ['pdf', 'doc', 'docx'];
            $allowed_mimes = [
                'application/pdf',
                'application/msword',
                'application/vnd.openxmlformats-officedocument.wordprocessingml.document'
            ];

            $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

            if ($fileerr !== 0) {
                $error = "An error occurred during upload. Please try a different file.";
            } elseif (!in_array($ext, $allowed_exts)) {
                $error = "Only PDF, DOC, and DOCX resumes are accepted.";
            } elseif ($filesize > 5 * 1024 * 1024) { // 5MB limit
                $error = "The resume file size must be smaller than 5MB.";
            } else {
                // Verify actual MIME type using Fileinfo if available
                $mime_valid = true;
                if (function_exists('finfo_open')) {
                    $finfo = finfo_open(FILEINFO_MIME_TYPE);
                    $detected_mime = finfo_file($finfo, $filetmp);
                    finfo_close($finfo);
                    if (!in_array($detected_mime, $allowed_mimes)) {
                        $mime_valid = false;
                    }
                }

                if (!$mime_valid) {
                    $error = "Invalid file type detected. Please upload a authentic Word or PDF document.";
                } else {
                    // Generate unique safe name
                    $unique_name = 'resume_' . bin2hex(random_bytes(10)) . '_' . time() . '.' . $ext;
                    $upload_folder = ROOT_PATH . 'admin/uploads/resumes/';
                    
                    // Create directory recursively if it doesn't exist
                    if (!is_dir($upload_folder)) {
                        mkdir($upload_folder, 0755, true);
                    }

                    // Move file
                    if (move_uploaded_file($filetmp, $upload_folder . $unique_name)) {
                        try {
                            $stmtApp = $db->prepare("
                                INSERT INTO job_applications (career_id, name, email, phone, resume_path, cover_note) 
                                VALUES (?, ?, ?, ?, ?, ?)
                            ");
                            $relative_path = 'admin/uploads/resumes/' . $unique_name;
                            $stmtApp->execute([$career_id, $name, $email, $phone, $relative_path, $cover_note]);
                            $success = "Application submitted successfully! Our talent acquisition team will review your application.";
                            $_POST = [];
                        } catch (PDOException $e) {
                            $error = "Could not insert application record. Please try again.";
                        }
                    } else {
                        $error = "Could not store upload files on the server. Check permissions.";
                    }
                }
            }
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<!-- Page Hero -->
<section class="page-hero" style="background-image: linear-gradient(rgba(7, 21, 38, 0.85), rgba(7, 21, 38, 0.85)), url('https://images.unsplash.com/photo-1521791136368-1a8b27477d53?auto=format&fit=crop&w=1200&q=80'); background-size: cover; background-position: center;">
    <div class="container page-hero-container">
        <ul class="breadcrumbs">
            <li><a href="index.php">Home</a></li>
            <li>Careers</li>
        </ul>
        <h1>Career Opportunities</h1>
    </div>
</section>

<!-- Careers Section -->
<section class="section-padding">
    <div class="container detail-layout" style="grid-template-columns: 7fr 5fr;">
        
        <!-- Job Openings List -->
        <div>
            <span class="section-label">Positions</span>
            <h2 style="font-size: 2.2rem; margin-bottom: 2rem;">Open Positions</h2>

            <?php if (!empty($jobs)): ?>
                <?php foreach ($jobs as $job): 
                    $post_date = $job['posted_date'] ? date('M d, Y', strtotime($job['posted_date'])) : 'Recent';
                ?>
                    <div style="background-color: var(--color-bg-light); border: 1px solid var(--color-border); border-radius: var(--border-radius); padding: 2.5rem; margin-bottom: 2rem;">
                        <span style="font-size: 0.8rem; font-weight:700; color:var(--color-accent); text-transform:uppercase; display:block; margin-bottom:0.5rem;">
                            <?= e($job['job_type']) ?> — <?= e($job['location']) ?>
                        </span>
                        <h3 style="font-size: 1.5rem; margin-bottom: 1rem; color:var(--color-primary);"><?= e($job['title']) ?></h3>
                        <div style="font-size: 0.95rem; line-height: 1.7; margin-bottom: 1.5rem; color: var(--color-text-muted);">
                            <?= clean_html($job['description']) ?>
                        </div>
                        <span style="font-size: 0.8rem; color: var(--color-text-muted); display:block;">Posted: <?= e($post_date) ?></span>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p>There are currently no active job vacancies. Please check back later or submit a speculative application below.</p>
            <?php endif; ?>
        </div>

        <!-- Application Form -->
        <aside>
            <div class="sidebar-widget bg-light" style="position: sticky; top: 120px;">
                <h3 class="sidebar-widget-title" style="margin-bottom:1.5rem;">Apply Online</h3>

                <?php if (!empty($error)): ?>
                    <div class="alert alert-error" style="padding:0.75rem 1rem; margin-bottom:1.5rem; font-size:0.85rem;"><?= e($error) ?></div>
                <?php endif; ?>
                <?php if (!empty($success)): ?>
                    <div class="alert alert-success" style="padding:0.75rem 1rem; margin-bottom:1.5rem; font-size:0.85rem;"><?= e($success) ?></div>
                <?php endif; ?>

                <form action="careers.php" method="POST" enctype="multipart/form-data" data-validate>
                    <?= csrf_field() ?>

                    <div class="form-group">
                        <label class="form-label" for="name">Your Name *</label>
                        <input type="text" name="name" id="name" class="form-control" required value="<?= e($_POST['name'] ?? '') ?>">
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="email">Email Address *</label>
                        <input type="email" name="email" id="email" class="form-control" required value="<?= e($_POST['email'] ?? '') ?>">
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="phone">Phone Number</label>
                        <input type="text" name="phone" id="phone" class="form-control" value="<?= e($_POST['phone'] ?? '') ?>">
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="career_id">Select Position *</label>
                        <select name="career_id" id="career_id" class="form-control" required>
                            <option value="">-- Choose Position --</option>
                            <option value="-1" <?= (($_POST['career_id'] ?? '') == -1) ? 'selected' : '' ?>>Speculative / General Application</option>
                            <?php foreach ($jobs as $jb): ?>
                                <option value="<?= e($jb['id']) ?>" <?= (($_POST['career_id'] ?? 0) == $jb['id']) ? 'selected' : '' ?>>
                                    <?= e($jb['title']) ?> (<?= e($jb['location']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="resume">Upload Resume * (PDF/DOCX max 5MB)</label>
                        <input type="file" name="resume" id="resume" class="form-control" required style="padding: 0.5rem 0.75rem;">
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="cover_note">Cover Note / Brief Pitch</label>
                        <textarea name="cover_note" id="cover_note" class="form-control" style="min-height: 100px;"><?= e($_POST['cover_note'] ?? '') ?></textarea>
                    </div>

                    <button type="submit" class="btn btn-primary" style="width: 100%; text-align:center;">Submit Application</button>
                </form>
            </div>
        </aside>

    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
