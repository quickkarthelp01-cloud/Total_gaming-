<?php
// scratch/test_settings_bridge.php – Validate Website Settings compatibility bridge

error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "🧪 Starting Website Settings Compatibility Bridge Tests...\n\n";

// Load configuration
require_once __DIR__ . '/../config/site.php';

$errors = 0;

function assert_equals($actual, $expected, $label) {
    global $errors;
    if ($actual === $expected) {
        echo "✅ [PASS] $label\n";
    } else {
        echo "❌ [FAIL] $label\n";
        echo "   Expected: '$expected'\n";
        echo "   Actual:   '$actual'\n";
        $errors++;
    }
}

// 1. Assert Site Constants are defined properly
assert_equals(SITE_NAME, 'Total Gaming Esports', "SITE_NAME Constant matches seeded value");
assert_equals(SITE_SHORT, 'TG', "SITE_SHORT Constant matches seeded value");
assert_equals(SITE_TAGLINE, 'TG – Mange Kya – Booyah! Booyah! Booyah!', "SITE_TAGLINE Constant matches seeded value");
assert_equals(SITE_EMAIL, 'contact@totalgamingesports.com', "SITE_EMAIL (mapped from support_email) Constant matches seeded value");
assert_equals(SITE_BUSINESS_EMAIL, 'business@totalgamingesports.com', "SITE_BUSINESS_EMAIL Constant matches seeded value");

// 2. Test get_site_setting legacy key mapper directly
assert_equals(get_site_setting('site_name', ''), 'Total Gaming Esports', "site_name legacy key mapped to website_name");
assert_equals(get_site_setting('logo_url', ''), 'assets/images/logo/tg-logo.png', "logo_url legacy key mapped to logo");
assert_equals(get_site_setting('social_youtube', ''), 'https://www.youtube.com/@AjjuBhai94', "social_youtube legacy key mapped to youtube_url");
assert_equals(get_site_setting('site_theme', 'Default'), 'The Black Fleet', "site_theme unmapped legacy key returns fallback");
assert_equals(get_site_setting('non_existent_key', 'Fallback'), 'Fallback', "non-existent key returns default parameter");

// 3. Test get_appearance_settings
$appearance = get_appearance_settings();
assert_equals($appearance['primary_color'], '#F5C542', "primary_color matches seeded value");
assert_equals($appearance['secondary_color'], '#141416', "secondary_color matches seeded value");
assert_equals($appearance['accent_color'], '#D62828', "accent_color decoded matches seeded value");
assert_equals($appearance['header_background'], '#0E0E10', "header_background decoded matches seeded value");
assert_equals($appearance['footer_background'], '#141416', "footer_background decoded matches seeded value");

// 4. Test get_footer_settings
$footer = get_footer_settings();
assert_equals($footer['footer_text'], '© 2026 Total Gaming Esports. All Rights Reserved.', "footer_text matches seeded value");
assert_equals($footer['newsletter_title'], 'Join The Fleet', "newsletter_title decoded matches seeded value");
assert_equals($footer['newsletter_description'], 'Get exclusive updates on tournaments, new roster announcements, store drops, and community events.', "newsletter_description decoded matches seeded value");

// 5. Test get_tracking_settings
$tracking = get_tracking_settings();
assert_equals($tracking['tracking_enabled'], 1, "tracking_enabled matches seeded value");
assert_equals($tracking['google_analytics_id'], '', "google_analytics_id matches seeded value");

echo "\n🏁 Tests finished. ";
if ($errors === 0) {
    echo "All tests passed successfully! 🎉\n";
    exit(0);
} else {
    echo "$errors test(s) failed. ❌\n";
    exit(1);
}
