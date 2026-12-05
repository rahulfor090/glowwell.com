<?php
/**
 * Glowwell.com — Site Settings Panel
 */
require_once __DIR__ . '/includes/admin-header.php';
require_once __DIR__ . '/includes/upload-handler.php';

$error = '';
$success = '';

// Handle POST submit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf = $_POST['csrf_token'] ?? '';
    if (!verify_csrf_token($csrf)) {
        $error = "Security validation failed. Please reload the page.";
    } else {
        // Collect single key-value settings
        $simple_settings = [
            'site_name', 'tagline', 'contact_address', 'contact_phone', 'contact_email',
            'footer_about', 'copyright', 'facebook', 'twitter', 'linkedin', 'instagram', 'youtube',
            'cta_title', 'cta_text', 'cta_btn_label', 'cta_btn_link'
        ];

        try {
            $db = DB::connect();

            // Save single keys
            foreach ($simple_settings as $key) {
                $val = trim($_POST[$key] ?? '');
                $stmt = $db->prepare("INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = ?");
                $stmt->execute([$key, $val, $val]);
            }

            // Save Stats (4 statistics)
            $stats_data = [];
            for ($i = 0; $i < 4; $i++) {
                $num = trim($_POST['stat_num'][$i] ?? '');
                $lbl = trim($_POST['stat_lbl'][$i] ?? '');
                if ($num || $lbl) {
                    $stats_data[] = ['number' => $num, 'label' => $lbl];
                }
            }
            $stats_json = json_encode($stats_data);
            $stmt = $db->prepare("INSERT INTO settings (setting_key, setting_value) VALUES ('stats', ?) ON DUPLICATE KEY UPDATE setting_value = ?");
            $stmt->execute([$stats_json, $stats_json]);

            // Save Hero Slides
            $slides_data = [];
            $existing_slides_json = get_setting('hero_slides', '[]');
            $existing_slides = json_decode($existing_slides_json, true) ?: [];

            for ($i = 0; $i < 3; $i++) {
                $title = trim($_POST['slide_title'][$i] ?? '');
                $sub = trim($_POST['slide_subtitle'][$i] ?? '');
                $btn_lbl = trim($_POST['slide_btn_lbl'][$i] ?? '');
                $btn_lnk = trim($_POST['slide_btn_lnk'][$i] ?? '');
                $slide_img = $existing_slides[$i]['image'] ?? '';

                // Handle file upload per slide
                if (!empty($_FILES['slide_img']['name'][$i])) {
                    $slide_file = [
                        'name' => $_FILES['slide_img']['name'][$i],
                        'type' => $_FILES['slide_img']['type'][$i],
                        'tmp_name' => $_FILES['slide_img']['tmp_name'][$i],
                        'error' => $_FILES['slide_img']['error'][$i],
                        'size' => $_FILES['slide_img']['size'][$i]
                    ];
                    $upload = handle_admin_upload($slide_file, 'images/');
                    if ($upload['success']) {
                        $slide_img = $upload['filename'];
                    } else {
                        $error .= "Slide " . ($i + 1) . " image error: " . $upload['error'] . " ";
                    }
                }

                if ($title || $sub || $slide_img) {
                    $slides_data[] = [
                        'title' => $title,
                        'subtitle' => $sub,
                        'btn_label' => $btn_lbl,
                        'btn_link' => $btn_lnk,
                        'image' => $slide_img
                    ];
                }
            }
            $slides_json = json_encode($slides_data);
            $stmt = $db->prepare("INSERT INTO settings (setting_key, setting_value) VALUES ('hero_slides', ?) ON DUPLICATE KEY UPDATE setting_value = ?");
            $stmt->execute([$slides_json, $slides_json]);

            // Handle Logo Upload
            if (!empty($_FILES['logo']['name'])) {
                $upload = handle_admin_upload($_FILES['logo'], 'images/');
                if ($upload['success']) {
                    $logo_val = $upload['filename'];
                    $stmt = $db->prepare("INSERT INTO settings (setting_key, setting_value) VALUES ('logo', ?) ON DUPLICATE KEY UPDATE setting_value = ?");
                    $stmt->execute([$logo_val, $logo_val]);
                } else {
                    $error .= "Logo error: " . $upload['error'] . " ";
                }
            }

            // Handle Favicon Upload
            if (!empty($_FILES['favicon']['name'])) {
                $upload = handle_admin_upload($_FILES['favicon'], 'images/');
                if ($upload['success']) {
                    $fav_val = $upload['filename'];
                    $stmt = $db->prepare("INSERT INTO settings (setting_key, setting_value) VALUES ('favicon', ?) ON DUPLICATE KEY UPDATE setting_value = ?");
                    $stmt->execute([$fav_val, $fav_val]);
                } else {
                    $error .= "Favicon error: " . $upload['error'] . " ";
                }
            }

            if (empty($error)) {
                $success = "Settings updated successfully!";
            }
        } catch (PDOException $e) {
            $error = "Error updating settings: " . $e->getMessage();
        }
    }
}

// Decode arrays for display
$slides = json_decode(get_setting('hero_slides', '[]'), true) ?: [];
$stats = json_decode(get_setting('stats', '[]'), true) ?: [];
$logo = get_setting('logo');
$favicon = get_setting('favicon');
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h3 mb-0 text-gray-800 font-weight-bold">Site Settings</h1>
</div>

<?php if ($success): ?>
    <div class="alert alert-success"><?= e($success) ?></div>
<?php endif; ?>
<?php if ($error): ?>
    <div class="alert alert-danger"><?= e($error) ?></div>
<?php endif; ?>

<div class="card card-custom">
    <div class="card-body p-0">
        <form action="settings.php" method="POST" enctype="multipart/form-data">
            <?= csrf_field() ?>

            <!-- Navigation Tabs -->
            <ul class="nav nav-tabs px-4 pt-3 border-bottom-0" id="settingsTab" role="tablist">
                <li class="nav-item"><button class="nav-link active fw-semibold" id="general-tab" data-bs-toggle="tab" data-bs-target="#general" type="button" role="tab">General</button></li>
                <li class="nav-item"><button class="nav-link fw-semibold" id="contact-tab" data-bs-toggle="tab" data-bs-target="#contact" type="button" role="tab">Contact Info</button></li>
                <li class="nav-item"><button class="nav-link fw-semibold" id="social-tab" data-bs-toggle="tab" data-bs-target="#social" type="button" role="tab">Social Links</button></li>
                <li class="nav-item"><button class="nav-link fw-semibold" id="footer-tab" data-bs-toggle="tab" data-bs-target="#footer" type="button" role="tab">Footer</button></li>
                <li class="nav-item"><button class="nav-link fw-semibold" id="hero-tab" data-bs-toggle="tab" data-bs-target="#hero" type="button" role="tab">Hero Slider</button></li>
                <li class="nav-item"><button class="nav-link fw-semibold" id="stats-tab" data-bs-toggle="tab" data-bs-target="#stats" type="button" role="tab">Stats Strip</button></li>
                <li class="nav-item"><button class="nav-link fw-semibold" id="cta-tab" data-bs-toggle="tab" data-bs-target="#cta" type="button" role="tab">Call to Action</button></li>
            </ul>

            <div class="tab-content p-4 border-top">
                <!-- 1. GENERAL -->
                <div class="tab-pane fade show active" id="general" role="tabpanel">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Site Name</label>
                            <input type="text" name="site_name" class="form-control" value="<?= e(get_setting('site_name')) ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Tagline</label>
                            <input type="text" name="tagline" class="form-control" value="<?= e(get_setting('tagline')) ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Logo (Image)</label>
                            <input type="file" name="logo" class="form-control">
                            <?php if ($logo): ?>
                                <img src="<?= e(BASE_URL . 'admin/uploads/images/' . $logo) ?>" alt="Logo Preview" class="mt-2 img-thumbnail" style="max-height: 60px;">
                            <?php endif; ?>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Favicon (Image)</label>
                            <input type="file" name="favicon" class="form-control">
                            <?php if ($favicon): ?>
                                <img src="<?= e(BASE_URL . 'admin/uploads/images/' . $favicon) ?>" alt="Favicon Preview" class="mt-2 img-thumbnail" style="max-height: 40px;">
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- 2. CONTACT INFO -->
                <div class="tab-pane fade" id="contact" role="tabpanel">
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label fw-bold">Corporate Address</label>
                            <textarea name="contact_address" class="form-control" rows="2"><?= e(get_setting('contact_address')) ?></textarea>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Primary Phone</label>
                            <input type="text" name="contact_phone" class="form-control" value="<?= e(get_setting('contact_phone')) ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Primary Email</label>
                            <input type="email" name="contact_email" class="form-control" value="<?= e(get_setting('contact_email')) ?>">
                        </div>
                    </div>
                </div>

                <!-- 3. SOCIAL LINKS -->
                <div class="tab-pane fade" id="social" role="tabpanel">
                    <div class="row g-3">
                        <?php foreach (['facebook', 'twitter', 'linkedin', 'instagram', 'youtube'] as $network): ?>
                            <div class="col-md-6">
                                <label class="form-label fw-bold"><?= ucfirst($network) ?> URL</label>
                                <input type="url" name="<?= $network ?>" class="form-control" value="<?= e(get_setting($network)) ?>" placeholder="https://">
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- 4. FOOTER -->
                <div class="tab-pane fade" id="footer" role="tabpanel">
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label fw-bold">Footer About Snippet</label>
                            <textarea name="footer_about" class="form-control" rows="3"><?= e(get_setting('footer_about')) ?></textarea>
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-bold">Copyright Statement</label>
                            <input type="text" name="copyright" class="form-control" value="<?= e(get_setting('copyright')) ?>">
                        </div>
                    </div>
                </div>

                <!-- 5. HERO SLIDER -->
                <div class="tab-pane fade" id="hero" role="tabpanel">
                    <?php for ($i = 0; $i < 3; $i++): 
                        $slide = $slides[$i] ?? [];
                    ?>
                        <div class="border rounded p-3 mb-4 bg-light">
                            <h5 class="fw-bold border-bottom pb-2 mb-3">Slide <?= ($i + 1) ?></h5>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold">Headline</label>
                                    <input type="text" name="slide_title[<?= $i ?>]" class="form-control" value="<?= e($slide['title'] ?? '') ?>">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold">Subtext</label>
                                    <input type="text" name="slide_subtitle[<?= $i ?>]" class="form-control" value="<?= e($slide['subtitle'] ?? '') ?>">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label fw-semibold">CTA Button Label</label>
                                    <input type="text" name="slide_btn_lbl[<?= $i ?>]" class="form-control" value="<?= e($slide['btn_label'] ?? '') ?>">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label fw-semibold">CTA Button Link</label>
                                    <input type="text" name="slide_btn_lnk[<?= $i ?>]" class="form-control" value="<?= e($slide['btn_link'] ?? '') ?>">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label fw-semibold">Background Image</label>
                                    <input type="file" name="slide_img[<?= $i ?>]" class="form-control">
                                    <?php if (!empty($slide['image'])): ?>
                                        <div class="mt-2">
                                            <img src="<?= e(BASE_URL . 'admin/uploads/images/' . $slide['image']) ?>" alt="Slide Preview" class="img-thumbnail" style="max-height: 50px;">
                                            <span class="text-muted fs-7 d-block"><?= e($slide['image']) ?></span>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endfor; ?>
                </div>

                <!-- 6. STATS STRIP -->
                <div class="tab-pane fade" id="stats" role="tabpanel">
                    <p class="text-muted mb-3">Enter up to 4 key statistics to showcase in the milestone grid on the homepage.</p>
                    <div class="row g-3">
                        <?php for ($i = 0; $i < 4; $i++): 
                            $stat = $stats[$i] ?? [];
                        ?>
                            <div class="col-md-6">
                                <div class="border rounded p-3 bg-light">
                                    <h6 class="fw-bold mb-3">Stat Block <?= ($i + 1) ?></h6>
                                    <div class="row g-2">
                                        <div class="col-4">
                                            <input type="text" name="stat_num[<?= $i ?>]" class="form-control" placeholder="e.g. 150+" value="<?= e($stat['number'] ?? '') ?>">
                                        </div>
                                        <div class="col-8">
                                            <input type="text" name="stat_lbl[<?= $i ?>]" class="form-control" placeholder="e.g. Years of experience" value="<?= e($stat['label'] ?? '') ?>">
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endfor; ?>
                    </div>
                </div>

                <!-- 7. CALL TO ACTION -->
                <div class="tab-pane fade" id="cta" role="tabpanel">
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label fw-bold">CTA Block Title</label>
                            <input type="text" name="cta_title" class="form-control" value="<?= e(get_setting('cta_title')) ?>">
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-bold">CTA Brief Body Text</label>
                            <textarea name="cta_text" class="form-control" rows="2"><?= e(get_setting('cta_text')) ?></textarea>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">CTA Button Label</label>
                            <input type="text" name="cta_btn_label" class="form-control" value="<?= e(get_setting('cta_btn_label')) ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">CTA Button Link</label>
                            <input type="text" name="cta_btn_link" class="form-control" value="<?= e(get_setting('cta_btn_link')) ?>">
                        </div>
                    </div>
                </div>
            </div>

            <!-- Footer Save buttons -->
            <div class="card-footer bg-white text-end border-top p-4">
                <button type="reset" class="btn btn-outline-secondary me-2">Cancel Changes</button>
                <button type="submit" class="btn btn-primary">Save Settings</button>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>
