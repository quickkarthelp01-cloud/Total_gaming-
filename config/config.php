<?php
// config/config.php – Global Site Configuration

require_once __DIR__ . '/database.php';
require_once __DIR__ . '/functions.php';

// 1. Fetch Dynamic Database Settings Bridge (Single Row structure)
$db_settings = [];
try {
    $pdo = db();
    $stmt = $pdo->query("SELECT * FROM website_settings LIMIT 1");
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($row) {
        $db_settings = $row;
    }
} catch (Throwable $e) {
    // Fail silently and use defaults
}

// 2. Base Configuration Constants
define('SITE_NAME', get_site_setting('site_name', 'Total Gaming Esports'));
define('SITE_SHORT', get_site_setting('site_short', 'TG'));
define('SITE_TAGLINE', get_site_setting('site_tagline', 'TG Mange Kya? Booyah! Booyah! Booyah!'));
define('SITE_THEME', get_site_setting('site_theme', 'The Black Fleet'));
define('SITE_COUNTRY', get_site_setting('site_country', 'India'));
define('SITE_REGION', get_site_setting('site_region', 'South Asia'));
define('SITE_FOUNDED', get_site_setting('site_founded', '20 August 2020'));
define('SITE_EMAIL', get_site_setting('site_email', 'contact@totalgamingesports.com'));
define('SITE_BUSINESS_EMAIL', get_site_setting('site_business_email', 'business@totalgamingesports.com'));

// 3. Detect Base URL Dynamically
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$script_dir = dirname($_SERVER['SCRIPT_NAME'] ?? '');

if (strpos($script_dir, '/TG') !== false) {
    define('BASE_URL', $protocol . '://' . $host . '/TG');
} else {
    define('BASE_URL', $protocol . '://' . $host);
}

define('SITE_URL', BASE_URL);
define('ASSETS_URL', BASE_URL . '/assets');

// 4. Logo Settings
$db_logo_url = get_site_setting('logo_url', 'assets/images/logo/tg-logo.png');
if (!str_starts_with($db_logo_url, 'http') && !str_starts_with($db_logo_url, '/')) {
    $db_logo_url = BASE_URL . '/' . $db_logo_url;
}
define('LOGO_URL', $db_logo_url);
define('LOGO_FALLBACK', BASE_URL . '/assets/images/logo/tg-logo.png');

// 5. Social Links
define('SOCIAL_YOUTUBE', get_site_setting('social_youtube', 'https://www.youtube.com/@AjjuBhai94'));
define('SOCIAL_INSTAGRAM', get_site_setting('social_instagram', 'https://www.instagram.com/totalgamingesports/'));
define('SOCIAL_TWITTER', get_site_setting('social_twitter', 'https://twitter.com/TGEsportsIndia'));
define('SOCIAL_DISCORD', get_site_setting('social_discord', 'https://discord.gg/totalgaming'));
define('SOCIAL_FACEBOOK', get_site_setting('social_facebook', 'https://facebook.com/totalgamingesports'));

// 6. Default Meta SEO Setup
define('DEFAULT_META_TITLE', get_site_setting('seo_title', 'Total Gaming Esports – The Black Fleet | India\'s Premier Esports Organization'));
define('DEFAULT_META_DESC', get_site_setting('seo_description', 'Total Gaming Esports (TG) – India\'s premier creator-driven esports organization. Compete, Create, Conquer. Free Fire MAX champions.'));

$db_og_image = get_site_setting('og_image', 'assets/images/logo/tg-logo.png');
if (!str_starts_with($db_og_image, 'http') && !str_starts_with($db_og_image, '/')) {
    $db_og_image = BASE_URL . '/' . $db_og_image;
}
define('DEFAULT_OG_IMAGE', $db_og_image);

// 7. Division Pages Target Dates
define('BGMI_COUNTDOWN_DATE', get_site_setting('bgmi_countdown_date', '2026-12-31 00:00:00'));
define('MOBA_COUNTDOWN_DATE', get_site_setting('moba_countdown_date', '2027-03-31 00:00:00'));

// 8. Divisions Definitions
define('ACTIVE_DIVISIONS', ['Free Fire MAX']);
define('COMING_SOON_DIVISIONS', ['BGMI', 'MOBA']);

// 9. SMTP Mail Settings
define('MAIL_HOST', 'smtp.gmail.com');
define('MAIL_PORT', 587);
define('MAIL_SECURE', 'tls');
define('MAIL_USERNAME', 'your@gmail.com');
define('MAIL_PASSWORD', 'your_app_password');
define('MAIL_FROM', 'noreply@totalgamingesports.com');
define('MAIL_FROM_NAME', 'Total Gaming Esports');
define('MAIL_REPLY_TO', 'contact@totalgamingesports.com');
define('MAIL_ADMIN', 'admin@totalgamingesports.com');
define('MAIL_DEBUG', 0);

// 10. Dynamic Razorpay Settings
$key_id = '';
$key_secret = '';
$mode = 'test';
$is_enabled = 0;

try {
    $stmt = $pdo->prepare("SELECT * FROM payment_settings WHERE gateway_name = ? LIMIT 1");
    $stmt->execute(['razorpay']);
    $settings = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($settings) {
        $key_id = $settings['key_id'] ?? '';
        $key_secret = $settings['key_secret'] ?? '';
        $mode = $settings['mode'] ?? 'test';
        $is_enabled = isset($settings['is_enabled']) ? intval($settings['is_enabled']) : 0;
    }
} catch (Throwable $e) {
    // Silent fallback
}

if (!defined('RZP_KEY_ID')) define('RZP_KEY_ID', $key_id);
if (!defined('RZP_KEY_SECRET')) define('RZP_KEY_SECRET', $key_secret);
if (!defined('RZP_MODE')) define('RZP_MODE', $mode);
if (!defined('RZP_IS_ENABLED')) define('RZP_IS_ENABLED', $is_enabled);
if (!defined('RZP_CURRENCY')) define('RZP_CURRENCY', 'INR');
if (!defined('RZP_COMPANY_NAME')) define('RZP_COMPANY_NAME', SITE_NAME);
if (!defined('RZP_DESCRIPTION')) define('RZP_DESCRIPTION', 'Captain\'s Store Purchase');
if (!defined('RZP_LOGO')) define('RZP_LOGO', BASE_URL . '/assets/images/logo/tg-logo.png');
if (!defined('RZP_THEME_COLOR')) define('RZP_THEME_COLOR', '#F5C542');
if (!defined('RZP_WEBHOOK_SECRET')) define('RZP_WEBHOOK_SECRET', '');
