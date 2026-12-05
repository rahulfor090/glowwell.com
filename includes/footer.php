<?php
/**
 * Glowwell.com — Global Public Footer
 */

$footer_about = get_setting('footer_about', 'Glowwell is a premium professional services firm committed to delivering stellar results with uncompromising integrity.');
$contact_address = get_setting('contact_address', '');
$contact_phone = get_setting('contact_phone', '');
$contact_email = get_setting('contact_email', '');
$copyright = get_setting('copyright', '© 2026 Glowwell. All rights reserved.');

// Social Handles
$fb = get_setting('facebook');
$tw = get_setting('twitter');
$li = get_setting('linkedin');
$ig = get_setting('instagram');
$yt = get_setting('youtube');
?>

    <!-- Footer Section -->
    <footer>
        <div class="container footer-grid">
            <!-- Col 1: About -->
            <div class="footer-column">
                <h4>About Glowwell</h4>
                <p><?= e($footer_about) ?></p>
            </div>

            <!-- Col 2: Quick Links (Footer Menu) -->
            <div class="footer-column">
                <h4>Quick Links</h4>
                <ul class="footer-links">
                    <?php 
                    $footer_menu = get_menu('footer');
                    foreach ($footer_menu as $item): 
                    ?>
                        <li>
                            <a href="<?= e(BASE_URL . $item['url']) ?>">
                                <?= e($item['label']) ?>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>

            <!-- Col 3: Contact Info -->
            <div class="footer-column">
                <h4>Contact Us</h4>
                <div class="footer-info">
                    <?php if (!empty($contact_address)): ?>
                        <p><i class="fa-solid fa-location-dot" style="color:var(--color-accent)"></i> <?= e($contact_address) ?></p>
                    <?php endif; ?>
                    <?php if (!empty($contact_phone)): ?>
                        <p><i class="fa-solid fa-phone" style="color:var(--color-accent)"></i> <?= e($contact_phone) ?></p>
                    <?php endif; ?>
                    <?php if (!empty($contact_email)): ?>
                        <p><i class="fa-solid fa-envelope" style="color:var(--color-accent)"></i> <a href="mailto:<?= e($contact_email) ?>" style="color:#B3C0CE"><?= e($contact_email) ?></a></p>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Col 4: Social Connections -->
            <div class="footer-column">
                <h4>Follow Us</h4>
                <p>Stay updated with our latest industry insights and legal announcements.</p>
                <div class="social-links">
                    <?php if (!empty($fb)): ?>
                        <a href="<?= e($fb) ?>" class="social-icon" target="_blank" aria-label="Facebook"><i class="fa-brands fa-facebook-f"></i></a>
                    <?php endif; ?>
                    <?php if (!empty($tw)): ?>
                        <a href="<?= e($tw) ?>" class="social-icon" target="_blank" aria-label="Twitter"><i class="fa-brands fa-twitter"></i></a>
                    <?php endif; ?>
                    <?php if (!empty($li)): ?>
                        <a href="<?= e($li) ?>" class="social-icon" target="_blank" aria-label="LinkedIn"><i class="fa-brands fa-linkedin-in"></i></a>
                    <?php endif; ?>
                    <?php if (!empty($ig)): ?>
                        <a href="<?= e($ig) ?>" class="social-icon" target="_blank" aria-label="Instagram"><i class="fa-brands fa-instagram"></i></a>
                    <?php endif; ?>
                    <?php if (!empty($yt)): ?>
                        <a href="<?= e($yt) ?>" class="social-icon" target="_blank" aria-label="YouTube"><i class="fa-brands fa-youtube"></i></a>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Copyright Bar -->
        <div class="footer-bottom">
            <div class="container">
                <p><?= e($copyright) ?></p>
            </div>
        </div>
    </footer>

    <!-- Caution Notice Popup Modal -->
    <div id="caution-modal" class="caution-modal-overlay" style="display: none;">
        <div class="caution-modal-card">
            <!-- Orange close button on top-right of the card container -->
            <button type="button" class="caution-modal-close-btn" id="caution-close-x" aria-label="Close Caution Notice">
                <i class="fa-solid fa-xmark"></i>
            </button>
            <div class="caution-modal-inner">
                <h2 class="caution-modal-title">CAUTION NOTICE TO WHOMSOEVER IT MAY CONCERN</h2>
                <div class="caution-modal-body">
                    <p>This caution notice is being addressed on behalf of the law firm Glowwell, having its registered office at 201, 2nd Floor, Mohini Market, Near Hai Complex, Opp. Hotel GargeeGrand, Exhibition Road, Patna-800001. Bihar, India.</p>
                    
                    <p>The general public is hereby cautioned that certain unknown individuals and agencies have been trying to mislead the public by issuing legal notices and other statement/correspondence unauthorisedly using our identity GLOWWELL etc. whilst wrongfully claiming to be part of our firm and making false claims and allegations.</p>
                    
                    <p>Please be advised that any person willingly corresponding with such individuals and agencies in any manner whatsoever will be doing so at their own risk, as to costs and consequences. We strongly recommend that no one should respond to such solicitations, and we will not accept any liability whatsoever for any loss that the general public may incur owing to transactions made with such unknown individuals and agencies making false claims.</p>
                    
                    <p>In case you come across any such fraudulent activity, you may kindly contact our team at <a href="mailto:info@glowwell.com" class="caution-email-link">info@glowwell.com</a> so that appropriate action may be taken.</p>
                </div>
                
                <div class="caution-modal-footer">
                    <div class="caution-signature">
                        <strong>Glowwell</strong><br>
                        <span class="caution-address">Regd. Off:<br>201, 2nd Floor, Mohini Market, Near Hai Complex,<br>Opp. Hotel GargeeGrand, Exhibition Road,<br>Patna-800001. Bihar, India</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Main JS Asset -->
    <script src="<?= e(BASE_URL) ?>assets/js/main.js"></script>
</body>
</html>
