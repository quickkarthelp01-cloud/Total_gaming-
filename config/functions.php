<?php
// config/functions.php – Global Helper Functions

/**
 * Fetch a website setting from the global array loaded in config.php.
 */
function get_site_setting(string $key, string $default): string {
    global $db_settings;
    if (empty($db_settings)) {
        return $default;
    }
    
    // Key mapping for legacy keys
    $mapping = [
        'site_name' => 'website_name',
        'site_short' => 'website_short_name',
        'site_tagline' => 'website_tagline',
        'logo_url' => 'logo',
        'site_email' => 'support_email',
        'site_business_email' => 'business_email',
        'social_youtube' => 'youtube_url',
        'social_instagram' => 'instagram_url',
        'social_twitter' => 'twitter_url',
        'social_discord' => 'discord_url',
        'social_facebook' => 'facebook_url',
        'social_telegram' => 'telegram_url',
        'social_linkedin' => 'linkedin_url',
    ];
    
    $mapped_key = $mapping[$key] ?? $key;
    
    if (array_key_exists($mapped_key, $db_settings)) {
        return (string)($db_settings[$mapped_key] ?? $default);
    }
    
    // Fallbacks for missing/unmapped legacy properties
    $fallbacks = [
        'site_theme' => 'The Black Fleet',
        'site_country' => 'India',
        'site_region' => 'South Asia',
        'site_founded' => '20 August 2020',
    ];
    
    return $fallbacks[$key] ?? $default;
}

/**
 * Get visual branding appearance settings.
 */
function get_appearance_settings(): array {
    global $db_settings;
    $raw = $db_settings['accent_color'] ?? '';
    $data = json_decode($raw, true) ?? [];
    return [
        'primary_color' => $db_settings['primary_color'] ?? '#F5C542',
        'secondary_color' => $db_settings['secondary_color'] ?? '#141416',
        'accent_color' => $data['accent_color'] ?? '#D62828',
        'header_background' => $data['header_background'] ?? '#0E0E10',
        'footer_background' => $data['footer_background'] ?? '#141416'
    ];
}

/**
 * Get dynamic footer settings.
 */
function get_footer_settings(): array {
    global $db_settings;
    $raw = $db_settings['footer_description'] ?? '';
    $data = json_decode($raw, true) ?? [];
    return [
        'footer_text' => $db_settings['footer_text'] ?? '© 2026 Total Gaming Esports. All Rights Reserved.',
        'description' => $data['description'] ?? 'India\'s premier creator-driven esports organization. Founded in 2020, competing at the highest level of Free Fire MAX while building the country\'s strongest gaming community.',
        'newsletter_title' => $data['newsletter_title'] ?? 'Join The Fleet',
        'newsletter_description' => $data['newsletter_description'] ?? 'Get exclusive updates on tournaments, new roster announcements, store drops, and community events.'
    ];
}

/**
 * Get tracking and analytics configurations.
 */
function get_tracking_settings(): array {
    global $db_settings;
    return [
        'google_analytics_id' => $db_settings['google_analytics_id'] ?? '',
        'google_tag_manager_id' => $db_settings['google_tag_manager_id'] ?? '',
        'meta_pixel_id' => $db_settings['meta_pixel_id'] ?? '',
        'tracking_enabled' => (int)($db_settings['tracking_enabled'] ?? 1)
    ];
}

/**
 * Reusable helper to generate HTML image tag with local-only fallback.
 */
function tg_img($path, $alt = '', $class = '', $extra = '') {
    $cleanPath = ltrim($path, '/');
    if (str_starts_with($cleanPath, 'assets/')) {
        $cleanPath = substr($cleanPath, 7);
    }
    
    $src = BASE_URL . '/assets/' . $cleanPath;
    $fallback = BASE_URL . '/assets/images/logo/logo-placeholder.png';
    
    $classAttr = $class ? ' class="' . htmlspecialchars($class) . '"' : '';
    $altAttr = ' alt="' . htmlspecialchars($alt) . '"';
    
    return '<img src="' . htmlspecialchars($src) . '"' . $altAttr . $classAttr . ($extra ? ' ' . $extra : '') . ' onerror="this.src=\'' . htmlspecialchars($fallback) . '\'">';
}

/**
 * Reusable helper to load the official TG logo with fallback.
 */
function tg_logo($class = '', $extra = '') {
    return tg_img('images/logo/tg-logo.png', 'Total Gaming Esports Logo', $class, $extra);
}

/**
 * Logger for dynamic image lookup diagnostics.
 */
function log_image_debug($message) {
    $log_dir = __DIR__ . '/../scratch';
    if (!file_exists($log_dir)) {
        @mkdir($log_dir, 0777, true);
    }
    $log_file = $log_dir . '/image_debug.log';
    $timestamp = date('Y-m-d H:i:s');
    @file_put_contents($log_file, "[$timestamp] $message\n", FILE_APPEND);
}

/**
 * Normalizes an image path and checks if it exists physically in the project directory.
 */
function resolve_project_image(?string $db_path, string $context = 'general'): ?string {
    if (empty($db_path)) {
        log_image_debug("Missing image detection ($context): empty database path");
        return null;
    }
    
    // Normalize path: replace backslashes with forward slashes and trim slashes
    $clean_path = ltrim(str_replace('\\', '/', $db_path), '/');
    
    // Physical path check (root directory is config/../)
    $physical_path = dirname(__DIR__) . '/' . $clean_path;
    if (file_exists($physical_path) && is_file($physical_path)) {
        return $clean_path;
    }
    
    log_image_debug("Missing image detection ($context): path=$db_path (file not found: $physical_path)");
    
    return null;
}
