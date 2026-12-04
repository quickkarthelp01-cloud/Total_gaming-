<?php
// includes/footer.php – Master footer template
if (!defined('BASE_URL')) require_once __DIR__ . '/../config/site.php';

// Fetch dynamic footer values
$footer_settings = get_footer_settings();
$footer_copyright = $footer_settings['footer_text'];
$footer_desc_copy = $footer_settings['description'];
$newsletter_title_copy = $footer_settings['newsletter_title'];
$newsletter_desc_copy = $footer_settings['newsletter_description'];

// Fetch contact info
$support_email_val = get_site_setting('support_email', 'contact@totalgamingesports.com');
$business_email_val = get_site_setting('business_email', 'business@totalgamingesports.com');
$phone_val = get_site_setting('phone', '+91 98765 43210');
$whatsapp_val = get_site_setting('whatsapp', '+91 98765 43210');
$address_val = get_site_setting('address', 'Total Gaming Command Center, Mumbai, India');

// Fetch social media parameters
$social_data_raw = json_decode($db_settings['footer_description'] ?? '', true) ?? [];
$socials_enabled_list = $social_data_raw['socials_enabled'] ?? ['youtube', 'instagram', 'facebook', 'twitter', 'discord'];
$social_open_new_tab = $social_data_raw['social_open_new_tab'] ?? 1;
$social_display_icons = $social_data_raw['social_display_icons'] ?? 1;
$social_target = $social_open_new_tab ? ' target="_blank"' : '';
?>

</main><!-- /#main-content -->

<!-- ════════════════ SCROLL TO TOP ════════════════ -->
<button id="scroll-top" aria-label="Scroll to top"
        style="position:fixed;bottom:30px;right:30px;z-index:500;width:48px;height:48px;border-radius:50%;background:var(--gold);color:var(--black);border:none;cursor:pointer;display:flex;align-items:center;justify-content:center;font-size:1rem;box-shadow:0 4px 20px rgba(245,197,66,0.4);opacity:0;pointer-events:none;transition:all 0.3s;font-family:inherit;">
    <i class="fas fa-chevron-up"></i>
</button>

<!-- ════════════════ TOAST CONTAINER ════════════════ -->
<div id="toast-container"></div>

<!-- ════════════════ FOOTER ════════════════ -->
<footer id="footer" role="contentinfo">
    <div class="container">

        <!-- Footer Main Grid -->
        <div class="footer-grid">

            <!-- Brand Column -->
            <div class="footer-brand">
                <?= tg_img(get_site_setting('logo', 'assets/images/logo/tg-logo.png'), SITE_NAME, '', 'loading="lazy"') ?>
                <div class="footer-brand-name"><?= htmlspecialchars(SITE_SHORT) ?></div>
                <div class="footer-brand-sub"><?= htmlspecialchars(get_site_setting('website_tagline', 'Esports – The Black Fleet')) ?></div>
                <p class="footer-brand-desc">
                    <?= htmlspecialchars($footer_desc_copy) ?>
                </p>

                <!-- Social Icons -->
                <?php if ($social_display_icons): ?>
                <div class="footer-socials">
                    <?php if (in_array('youtube', $socials_enabled_list) && !empty(SOCIAL_YOUTUBE)): ?>
                    <a href="<?= SOCIAL_YOUTUBE ?>"<?= $social_target ?> rel="noopener noreferrer"
                       class="footer-social-link" aria-label="YouTube">
                        <i class="fab fa-youtube"></i>
                    </a>
                    <?php endif; ?>
                    <?php if (in_array('instagram', $socials_enabled_list) && !empty(SOCIAL_INSTAGRAM)): ?>
                    <a href="<?= SOCIAL_INSTAGRAM ?>"<?= $social_target ?> rel="noopener noreferrer"
                       class="footer-social-link" aria-label="Instagram">
                        <i class="fab fa-instagram"></i>
                    </a>
                    <?php endif; ?>
                    <?php if (in_array('whatsapp', $socials_enabled_list) && !empty(SOCIAL_WHATSAPP)): ?>
<a href="<?= SOCIAL_WHATSAPP ?>"<?= $social_target ?> rel="noopener noreferrer"
   class="footer-social-link" aria-label="WhatsApp">
    <i class="fab fa-whatsapp"></i>
</a>
                    <?php endif; ?>

                    <?php if (in_array('twitter', $socials_enabled_list) && !empty(SOCIAL_TWITTER)): ?>
                    <a href="<?= SOCIAL_TWITTER ?>"<?= $social_target ?> rel="noopener noreferrer"
                       class="footer-social-link" aria-label="Twitter / X">
                        <i class="fab fa-x-twitter"></i>
                    </a>
                    <?php endif; ?>
                    <?php if (in_array('discord', $socials_enabled_list) && !empty(SOCIAL_DISCORD)): ?>
                    <a href="<?= SOCIAL_DISCORD ?>"<?= $social_target ?> rel="noopener noreferrer"
                       class="footer-social-link" aria-label="Discord">
                        <i class="fab fa-discord"></i>
                    </a>
                    <?php endif; ?>
                    <?php if (in_array('facebook', $socials_enabled_list) && !empty(SOCIAL_FACEBOOK)): ?>
                    <a href="<?= SOCIAL_FACEBOOK ?>"<?= $social_target ?> rel="noopener noreferrer"
                       class="footer-social-link" aria-label="Facebook">
                        <i class="fab fa-facebook-f"></i>
                    </a>
                    <?php endif; ?>
                    <?php if (in_array('telegram', $socials_enabled_list) && !empty(get_site_setting('telegram_url', ''))): ?>
                    <a href="<?= get_site_setting('telegram_url', '') ?>"<?= $social_target ?> rel="noopener noreferrer"
                       class="footer-social-link" aria-label="Telegram">
                        <i class="fab fa-telegram"></i>
                    </a>
                    <?php endif; ?>
                    <?php if (in_array('linkedin', $socials_enabled_list) && !empty(get_site_setting('linkedin_url', ''))): ?>
                    <a href="<?= get_site_setting('linkedin_url', '') ?>"<?= $social_target ?> rel="noopener noreferrer"
                       class="footer-social-link" aria-label="LinkedIn">
                        <i class="fab fa-linkedin"></i>
                    </a>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
            </div>

            <!-- Quick Links -->
            <div>
                <div class="footer-col-title">Navigate</div>
                <ul class="footer-links">
                    <li><a href="<?= BASE_URL ?>/" class="footer-link"><i class="fas fa-chevron-right" style="font-size:0.6rem;color:var(--gold);"></i> Home</a></li>
                    <li><a href="<?= BASE_URL ?>/about" class="footer-link"><i class="fas fa-chevron-right" style="font-size:0.6rem;color:var(--gold);"></i> About</a></li>
                    <li><a href="<?= BASE_URL ?>/team" class="footer-link"><i class="fas fa-chevron-right" style="font-size:0.6rem;color:var(--gold);"></i> Meet The Roster</a></li>
                    <li><a href="<?= BASE_URL ?>/achievements" class="footer-link"><i class="fas fa-chevron-right" style="font-size:0.6rem;color:var(--gold);"></i> Achievements</a></li>
                    <li><a href="<?= BASE_URL ?>/gallery" class="footer-link"><i class="fas fa-chevron-right" style="font-size:0.6rem;color:var(--gold);"></i> Gallery</a></li>
                    <li><a href="<?= BASE_URL ?>/partners" class="footer-link"><i class="fas fa-chevron-right" style="font-size:0.6rem;color:var(--gold);"></i> Partners</a></li>
                    <li><a href="<?= BASE_URL ?>/contact" class="footer-link"><i class="fas fa-chevron-right" style="font-size:0.6rem;color:var(--gold);"></i> Contact</a></li>
                    <li><a href="<?= BASE_URL ?>/order-tracking" class="footer-link"><i class="fas fa-chevron-right" style="font-size:0.6rem;color:var(--gold);"></i> Track Order</a></li>
                    <li><a href="<?= BASE_URL ?>/top-fans" class="footer-link"><i class="fas fa-chevron-right" style="font-size:0.6rem;color:var(--gold);"></i>Top Fans</a></li>
                </ul>
            </div>

            <!-- Divisions -->
            <div>
                <div class="footer-col-title">Divisions</div>
                <ul class="footer-links">
                    <li>
                        <a href="<?= BASE_URL ?>/team?game=freefire" class="footer-link">
                            <span style="color:#4ade80;font-size:0.5rem;">●</span> Free Fire MAX
                        </a>
                    </li>
                    <li>
                        <a href="<?= BASE_URL ?>/team?game=bgmi" class="footer-link">
                            <span style="color:#f5c542;font-size:0.5rem;">●</span> BGMI
                            <span style="font-size:0.6rem;color:var(--gold);font-weight:700;margin-left:4px;">SOON</span>
                        </a>
                    </li>
                    <li>
                        <a href="<?= BASE_URL ?>/team?game=moba" class="footer-link">
                            <span style="color:#f5c542;font-size:0.5rem;">●</span> MOBA
                            <span style="font-size:0.6rem;color:var(--gold);font-weight:700;margin-left:4px;">SOON</span>
                        </a>
                    </li>
                    <li><a href="<?= BASE_URL ?>/store" class="footer-link"><i class="fas fa-chevron-right" style="font-size:0.6rem;color:var(--gold);"></i> Captain's Store</a></li>
                    <li><a href="<?= BASE_URL ?>/privacy" class="footer-link"><i class="fas fa-chevron-right" style="font-size:0.6rem;color:var(--gold);"></i> Privacy Policy</a></li>
                    <li><a href="<?= BASE_URL ?>/terms" class="footer-link"><i class="fas fa-chevron-right" style="font-size:0.6rem;color:var(--gold);"></i> Terms of Service</a></li>
                </ul>
            </div>

            <!-- Newsletter -->
            <div>
                <div class="footer-col-title"><?= htmlspecialchars($newsletter_title_copy) ?></div>
                <p style="font-size:0.85rem;color:var(--gray-mid);line-height:1.6;margin-bottom:16px;">
                    <?= htmlspecialchars($newsletter_desc_copy) ?>
                </p>
                <form class="newsletter-form" novalidate>
                    <input type="email"
                           placeholder="your@email.com"
                           required
                           class="footer-newsletter-input"
                           aria-label="Email for newsletter">
                    <div style="margin-top:8px;">
                        <button type="submit" class="btn btn-gold btn-full btn-sm">
                            <i class="fas fa-paper-plane"></i> Subscribe
                        </button>
                    </div>
                </form>
                <p style="font-size:0.7rem;color:var(--gray-dark);margin-top:10px;">
                    No spam. Unsubscribe anytime.
                </p>

                <!-- Contact Info -->
                <div style="margin-top:24px;display:flex;flex-direction:column;gap:10px;">
                    <a href="mailto:<?= htmlspecialchars($support_email_val) ?>" class="footer-link" style="font-size:0.8rem;">
                        <i class="fas fa-envelope" style="color:var(--gold);width:16px;"></i>
                        <?= htmlspecialchars($support_email_val) ?>
                    </a>
                    <a href="mailto:<?= htmlspecialchars($business_email_val) ?>" class="footer-link" style="font-size:0.8rem;">
                        <i class="fas fa-briefcase" style="color:var(--gold);width:16px;"></i>
                        <?= htmlspecialchars($business_email_val) ?>
                    </a>
                </div>
            </div>
        </div>

        <!-- Gold Divider -->
        <div class="gold-divider"></div>

        <!-- Footer Bottom -->
        <div class="footer-bottom">
            <div class="footer-copyright">
                <?= htmlspecialchars($footer_copyright) ?>
            </div>
            <div class="footer-legal-links">
                <a href="<?= BASE_URL ?>/privacy" class="footer-legal-link">Privacy Policy</a>
                <a href="<?= BASE_URL ?>/terms" class="footer-legal-link">Terms of Service</a>
                <a href="<?= BASE_URL ?>/contact" class="footer-legal-link">Contact</a>
            </div>
        </div>
    </div>
</footer>

<!-- ════════════════ SCRIPTS ════════════════ -->
<!-- GSAP -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.4/gsap.min.js" crossorigin="anonymous"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.4/ScrollTrigger.min.js" crossorigin="anonymous"></script>

<!-- AOS -->
<script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>

<!-- Swiper JS -->
<script src="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.js"></script>

<!-- Custom JS -->
<script src="<?= ASSETS_URL ?>/js/cart.js" defer></script>
<script src="<?= ASSETS_URL ?>/js/main.js" defer></script>

<?= $extra_scripts ?? '' ?>
</body>
</html>
