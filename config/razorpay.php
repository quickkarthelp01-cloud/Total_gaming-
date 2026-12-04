<?php
// config/razorpay.php – Dynamic Razorpay Payment Configuration
require_once __DIR__ . '/site.php';
require_once __DIR__ . '/database.php';

$key_id = '';
$key_secret = '';
$mode = 'test';
$is_enabled = 0;

try {
    $db = db();
    $stmt = $db->prepare("SELECT * FROM payment_settings WHERE gateway_name = ? LIMIT 1");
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

if (!defined('BASE_URL')) {
    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $script_dir = dirname($_SERVER['SCRIPT_NAME'] ?? '');
    if (strpos($script_dir, '/TG') !== false) {
        define('BASE_URL', $protocol . '://' . $host . '/TG');
    } else {
        define('BASE_URL', $protocol . '://' . $host);
    }
}
if (!defined('RZP_LOGO')) define('RZP_LOGO', BASE_URL . '/assets/images/logo/tg-logo.png');
if (!defined('RZP_THEME_COLOR')) define('RZP_THEME_COLOR', '#F5C542');
if (!defined('RZP_WEBHOOK_SECRET')) define('RZP_WEBHOOK_SECRET', '');

