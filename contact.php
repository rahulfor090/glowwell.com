<?php
/**
 * Glowwell.com — Contact & Enquiry Page
 */
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';

$page_title = "Contact Us";

$error = '';
$success = '';

try {
    $db = DB::connect();
    
    // Fetch offices for list and form dropdown
    $stmtOffices = $db->query("SELECT * FROM offices WHERE status = 'published' ORDER BY sort_order ASC");
    $offices = $stmtOffices->fetchAll();
} catch (PDOException $e) {
    $offices = [];
}

// Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf = $_POST['csrf_token'] ?? '';
    if (!verify_csrf_token($csrf)) {
        $error = "Security token mismatch. Please reload the page and try again.";
    } else {
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $subject = trim($_POST['subject'] ?? '');
        $office_choice = trim($_POST['office'] ?? '');
        $message = trim($_POST['message'] ?? '');

        if (empty($name) || empty($email) || empty($message)) {
            $error = "Please fill out all required fields (Name, Email, Message).";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = "The email address you entered is invalid.";
        } else {
            try {
                $stmtInsert = $db->prepare("
                    INSERT INTO contact_messages (name, email, phone, subject, office, message, is_read) 
                    VALUES (?, ?, ?, ?, ?, ?, 0)
                ");
                $stmtInsert->execute([$name, $email, $phone, $subject, $office_choice, $message]);
                $success = "Thank you! Your message has been sent successfully. An advisor will contact you shortly.";
                
                // Clear post variables to empty form
                $_POST = [];
            } catch (PDOException $e) {
                $error = "Database error: Could not submit your request. Please try again later.";
            }
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<!-- Page Hero -->
<section class="page-hero" style="background-image: linear-gradient(rgba(7, 21, 38, 0.85), rgba(7, 21, 38, 0.85)), url('https://images.unsplash.com/photo-1497366216548-37526070297c?auto=format&fit=crop&w=1200&q=80'); background-size: cover; background-position: center;">
    <div class="container page-hero-container">
        <ul class="breadcrumbs">
            <li><a href="index.php">Home</a></li>
            <li>Contact</li>
        </ul>
        <h1>Contact Our Offices</h1>
    </div>
</section>

<!-- Contact Form and Office Details -->
<section class="section-padding">
    <div class="container detail-layout" style="grid-template-columns: 7fr 5fr;">
        
        <!-- Form Block -->
        <div>
            <span class="section-label">Enquiry Form</span>
            <h2 style="font-size: 2.2rem; margin-bottom: 2rem;">Send Us a Message</h2>

            <?php if (!empty($error)): ?>
                <div class="alert alert-error"><?= e($error) ?></div>
            <?php endif; ?>
            <?php if (!empty($success)): ?>
                <div class="alert alert-success"><?= e($success) ?></div>
            <?php endif; ?>

            <form action="contact.php" method="POST" data-validate style="background-color: var(--color-bg-light); padding: 3rem; border-radius: var(--border-radius); border: 1px solid var(--color-border);">
                <?= csrf_field() ?>
                
                <div class="form-group">
                    <label class="form-label" for="name">Your Name *</label>
                    <input type="text" name="name" id="name" class="form-control" required value="<?= e($_POST['name'] ?? '') ?>">
                </div>

                <div class="form-group" style="display:grid; grid-template-columns: 1fr 1fr; gap:1.5rem;">
                    <div>
                        <label class="form-label" for="email">Email Address *</label>
                        <input type="email" name="email" id="email" class="form-control" required value="<?= e($_POST['email'] ?? '') ?>">
                    </div>
                    <div>
                        <label class="form-label" for="phone">Phone Number</label>
                        <input type="text" name="phone" id="phone" class="form-control" value="<?= e($_POST['phone'] ?? '') ?>">
                    </div>
                </div>

                <div class="form-group" style="display:grid; grid-template-columns: 1fr 1fr; gap:1.5rem;">
                    <div>
                        <label class="form-label" for="subject">Subject</label>
                        <input type="text" name="subject" id="subject" class="form-control" value="<?= e($_POST['subject'] ?? '') ?>">
                    </div>
                    <div>
                        <label class="form-label" for="office">Target Office Location</label>
                        <select name="office" id="office" class="form-control">
                            <option value="General">General Enquiry</option>
                            <?php foreach ($offices as $ofc): ?>
                                <option value="<?= e($ofc['city']) ?>" <?= (($_POST['office'] ?? '') === $ofc['city']) ? 'selected' : '' ?>>
                                    <?= e($ofc['city']) ?> Office
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label" for="message">Your Message *</label>
                    <textarea name="message" id="message" class="form-control" required><?= e($_POST['message'] ?? '') ?></textarea>
                </div>

                <button type="submit" class="btn btn-primary" style="margin-top: 1rem;">Send Message</button>
            </form>
        </div>

        <!-- Office Cards Block -->
        <aside>
            <span class="section-label">Our Locations</span>
            <h2 style="font-size: 2.2rem; margin-bottom: 2rem;">Global Presence</h2>

            <?php if (!empty($offices)): ?>
                <?php foreach ($offices as $ofc): 
                    $ofc_image = !empty($ofc['image']) 
                        ? BASE_URL . 'admin/uploads/images/' . $ofc['image'] 
                        : 'https://images.unsplash.com/photo-1486406146926-c627a92ad1ab?auto=format&fit=crop&w=400&q=80';
                ?>
                    <div class="office-card">
                        <div class="office-info">
                            <h3 style="font-size: 1.4rem; margin-bottom: 1rem; color:var(--color-primary);"><?= e($ofc['city']) ?> Office</h3>
                            <p style="font-size:0.95rem; margin-bottom:0.75rem;"><i class="fa-solid fa-location-dot" style="color:var(--color-accent); width:20px;"></i> <?= e($ofc['address']) ?></p>
                            <?php if (!empty($ofc['phone'])): ?>
                                <p style="font-size:0.95rem; margin-bottom:0.75rem;"><i class="fa-solid fa-phone" style="color:var(--color-accent); width:20px;"></i> <a href="tel:<?= e($ofc['phone']) ?>"><?= e($ofc['phone']) ?></a></p>
                            <?php endif; ?>
                            <?php if (!empty($ofc['email'])): ?>
                                <p style="font-size:0.95rem; margin-bottom:0;"><i class="fa-solid fa-envelope" style="color:var(--color-accent); width:20px;"></i> <a href="mailto:<?= e($ofc['email']) ?>"><?= e($ofc['email']) ?></a></p>
                            <?php endif; ?>
                        </div>

                        <!-- Embed Google Maps If Present -->
                        <?php if (!empty($ofc['map_embed'])): ?>
                            <div class="map-container">
                                <iframe src="<?= e($ofc['map_embed']) ?>" allowfullscreen="" loading="lazy"></iframe>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p>No locations registered.</p>
            <?php endif; ?>
        </aside>

    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
