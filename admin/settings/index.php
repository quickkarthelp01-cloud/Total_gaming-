<?php
// admin/index.php – Redesigned Website Settings Management System

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../api/upload.php';

// Enforce permission
require_permission('manage_settings');

$success_msg = '';
$error_msg = '';

try {
    $db = db();
    
    // Fetch all current settings (Single Row)
    $settings_stmt = $db->query("SELECT * FROM website_settings WHERE id = 1");
    $settings = $settings_stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$settings) {
        throw new Exception("Default settings record not found. Please run installer first.");
    }
    
    // Save settings if posted
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $db->beginTransaction();
        
        // 1. Process files: logo, logo_dark, logo_light, favicon
        $logo = $settings['logo'];
        $logo_dark = $settings['logo_dark'];
        $logo_light = $settings['logo_light'];
        $favicon = $settings['favicon'];
        
        $files_to_upload = [
            'logo' => 'logo',
            'logo_dark' => 'logo',
            'logo_light' => 'logo',
            'favicon' => 'logo'
        ];
        
        foreach ($files_to_upload as $field => $module) {
            if (isset($_FILES[$field]) && $_FILES[$field]['error'] === UPLOAD_ERR_OK) {
                $old_file = $settings[$field];
                $upload_res = handle_file_upload($_FILES[$field], $module, false);
                if ($upload_res['success']) {
                    $$field = $upload_res['file_url'];
                    // Delete old file if not default asset
                    if (!empty($old_file) && strpos($old_file, 'assets/images/') === false) {
                        delete_uploaded_file($old_file);
                    }
                } else {
                    throw new Exception(ucfirst($field) . " upload failed: " . $upload_res['error']);
                }
            }
        }
        
        // 2. Process OG Image
        $og_image = $settings['og_image'];
        if (isset($_FILES['og_image']) && $_FILES['og_image']['error'] === UPLOAD_ERR_OK) {
            $old_og_file = $settings['og_image'];
            $upload_res = handle_file_upload($_FILES['og_image'], 'seo', false);
            if ($upload_res['success']) {
                $og_image = $upload_res['file_url'];
                if (!empty($old_og_file) && strpos($old_og_file, 'assets/images/') === false) {
                    delete_uploaded_file($old_og_file);
                }
            } else {
                throw new Exception("OG Image upload failed: " . $upload_res['error']);
            }
        }
        
        // 3. Serialize Appearance Colors
        $appearance_data = json_encode([
            'accent_color' => trim($_POST['accent_color'] ?? '#D62828'),
            'header_background' => trim($_POST['header_background'] ?? '#0E0E10'),
            'footer_background' => trim($_POST['footer_background'] ?? '#141416')
        ]);
        
        // 4. Serialize Social Features & Footer Copy
        $socials_enabled = [];
        $social_keys = ['youtube', 'instagram', 'facebook', 'twitter', 'discord', 'telegram', 'linkedin'];
        foreach ($social_keys as $skey) {
            if (isset($_POST["social_enable_$skey"])) {
                $socials_enabled[] = $skey;
            }
        }
        
        $footer_description_data = json_encode([
            'description' => trim($_POST['footer_description'] ?? ''),
            'newsletter_title' => trim($_POST['footer_newsletter_title'] ?? ''),
            'newsletter_description' => trim($_POST['footer_newsletter_description'] ?? ''),
            'socials_enabled' => $socials_enabled,
            'social_open_new_tab' => isset($_POST['social_open_new_tab']) ? 1 : 0,
            'social_display_icons' => isset($_POST['social_display_icons']) ? 1 : 0
        ]);
        
        // 5. Update Database Row
        $sql = "UPDATE website_settings SET
            website_name = ?,
            website_short_name = ?,
            website_tagline = ?,
            website_description = ?,
            logo = ?,
            logo_dark = ?,
            logo_light = ?,
            favicon = ?,
            business_email = ?,
            support_email = ?,
            phone = ?,
            whatsapp = ?,
            address = ?,
            google_maps = ?,
            youtube_url = ?,
            instagram_url = ?,
            facebook_url = ?,
            twitter_url = ?,
            discord_url = ?,
            telegram_url = ?,
            linkedin_url = ?,
            footer_text = ?,
            footer_description = ?,
            seo_title = ?,
            seo_description = ?,
            seo_keywords = ?,
            og_title = ?,
            og_description = ?,
            og_image = ?,
            google_analytics_id = ?,
            google_tag_manager_id = ?,
            meta_pixel_id = ?,
            primary_color = ?,
            secondary_color = ?,
            accent_color = ?,
            tracking_enabled = ?
            WHERE id = 1";
            
        $update_stmt = $db->prepare($sql);
        $update_stmt->execute([
            trim($_POST['website_name'] ?? ''),
            trim($_POST['website_short_name'] ?? ''),
            trim($_POST['website_tagline'] ?? ''),
            trim($_POST['website_description'] ?? ''),
            $logo,
            $logo_dark,
            $logo_light,
            $favicon,
            trim($_POST['business_email'] ?? ''),
            trim($_POST['support_email'] ?? ''),
            trim($_POST['phone'] ?? ''),
            trim($_POST['whatsapp'] ?? ''),
            trim($_POST['address'] ?? ''),
            trim($_POST['google_maps'] ?? ''),
            trim($_POST['youtube_url'] ?? ''),
            trim($_POST['instagram_url'] ?? ''),
            trim($_POST['facebook_url'] ?? ''),
            trim($_POST['twitter_url'] ?? ''),
            trim($_POST['discord_url'] ?? ''),
            trim($_POST['telegram_url'] ?? ''),
            trim($_POST['linkedin_url'] ?? ''),
            trim($_POST['footer_text'] ?? ''),
            $footer_description_data,
            trim($_POST['seo_title'] ?? ''),
            trim($_POST['seo_description'] ?? ''),
            trim($_POST['seo_keywords'] ?? ''),
            trim($_POST['og_title'] ?? ''),
            trim($_POST['og_description'] ?? ''),
            $og_image,
            trim($_POST['google_analytics_id'] ?? ''),
            trim($_POST['google_tag_manager_id'] ?? ''),
            trim($_POST['meta_pixel_id'] ?? ''),
            trim($_POST['primary_color'] ?? ''),
            trim($_POST['secondary_color'] ?? ''),
            $appearance_data,
            isset($_POST['tracking_enabled']) ? 1 : 0
        ]);
        
        $db->commit();
        log_activity('Update Website Settings', 'Website branding configurations and color appearance updated');
        $success_msg = "Website Settings updated successfully!";
        
        // Refresh local array
        $settings_stmt = $db->query("SELECT * FROM website_settings WHERE id = 1");
        $settings = $settings_stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    // Decode stored JSONs
    $footer_data = json_decode($settings['footer_description'] ?? '', true) ?? [];
    $socials_enabled = $footer_data['socials_enabled'] ?? ['youtube', 'instagram', 'facebook', 'twitter', 'discord'];
    $social_open_new_tab = $footer_data['social_open_new_tab'] ?? 1;
    $social_display_icons = $footer_data['social_display_icons'] ?? 1;
    $footer_description = $footer_data['description'] ?? '';
    $footer_newsletter_title = $footer_data['newsletter_title'] ?? '';
    $footer_newsletter_description = $footer_data['newsletter_description'] ?? '';
    
    $colors_data = json_decode($settings['accent_color'] ?? '', true) ?? [];
    $accent_color = $colors_data['accent_color'] ?? '#D62828';
    $header_background = $colors_data['header_background'] ?? '#0E0E10';
    $footer_background = $colors_data['footer_background'] ?? '#141416';
    
} catch (Exception $e) {
    if (isset($db) && $db->inTransaction()) {
        $db->rollBack();
    }
    $error_msg = $e->getMessage();
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="space-y-6">
    <!-- Header -->
    <div>
        <h1 class="text-3xl font-heading text-white tracking-wider">WEBSITE CONFIGURATION</h1>
        <p class="text-xs text-gray-400">Configure global metadata, logos, contact details, social links, footer elements, integrations, and color branding.</p>
    </div>

    <!-- Alert Notifications -->
    <?php if ($success_msg): ?>
        <div class="bg-green-500/10 border border-green-500/30 text-green-400 text-sm rounded-lg p-4 flex items-center gap-3">
            <i class="fa-solid fa-circle-check"></i>
            <span><?= htmlspecialchars($success_msg) ?></span>
        </div>
    <?php endif; ?>
    
    <?php if ($error_msg): ?>
        <div class="bg-red-500/10 border border-red-500/30 text-red-400 text-sm rounded-lg p-4 flex items-center gap-3">
            <i class="fa-solid fa-triangle-exclamation"></i>
            <span><?= htmlspecialchars($error_msg) ?></span>
        </div>
    <?php endif; ?>

    <!-- tabbed form -->
    <div class="flex flex-col lg:flex-row gap-6">
        
        <!-- Left Side Tab Navigators -->
        <div class="w-full lg:w-64 shrink-0">
            <div class="bg-charcoal-800 border border-gold-500/10 rounded-xl p-2 flex flex-col space-y-1">
                <button type="button" onclick="switchSettingsTab('general')" id="tab-btn-general" class="settings-tab-btn active w-full text-left px-4 py-3 rounded-lg text-sm font-semibold transition-all duration-200 flex items-center gap-3">
                    <i class="fa-solid fa-sliders w-5"></i>
                    <span>General Website</span>
                </button>
                <button type="button" onclick="switchSettingsTab('contact')" id="tab-btn-contact" class="settings-tab-btn w-full text-left px-4 py-3 rounded-lg text-sm font-semibold transition-all duration-200 flex items-center gap-3">
                    <i class="fa-solid fa-address-book w-5"></i>
                    <span>Contact Info</span>
                </button>
                <button type="button" onclick="switchSettingsTab('socials')" id="tab-btn-socials" class="settings-tab-btn w-full text-left px-4 py-3 rounded-lg text-sm font-semibold transition-all duration-200 flex items-center gap-3">
                    <i class="fa-solid fa-share-nodes w-5"></i>
                    <span>Social Media</span>
                </button>
                <button type="button" onclick="switchSettingsTab('footer')" id="tab-btn-footer" class="settings-tab-btn w-full text-left px-4 py-3 rounded-lg text-sm font-semibold transition-all duration-200 flex items-center gap-3">
                    <i class="fa-solid fa-window-minimize w-5"></i>
                    <span>Footer Copy</span>
                </button>
                <button type="button" onclick="switchSettingsTab('seo')" id="tab-btn-seo" class="settings-tab-btn w-full text-left px-4 py-3 rounded-lg text-sm font-semibold transition-all duration-200 flex items-center gap-3">
                    <i class="fa-solid fa-magnifying-glass w-5"></i>
                    <span>SEO Setup</span>
                </button>
                <button type="button" onclick="switchSettingsTab('analytics')" id="tab-btn-analytics" class="settings-tab-btn w-full text-left px-4 py-3 rounded-lg text-sm font-semibold transition-all duration-200 flex items-center gap-3">
                    <i class="fa-solid fa-chart-line w-5"></i>
                    <span>Analytics</span>
                </button>
                <button type="button" onclick="switchSettingsTab('appearance')" id="tab-btn-appearance" class="settings-tab-btn w-full text-left px-4 py-3 rounded-lg text-sm font-semibold transition-all duration-200 flex items-center gap-3">
                    <i class="fa-solid fa-palette w-5"></i>
                    <span>Appearance</span>
                </button>
            </div>
        </div>

        <!-- Main Form Container -->
        <form action="" method="POST" enctype="multipart/form-data" class="flex-1 space-y-6">
            
            <!-- General Website Information Tab content -->
            <div id="settings-tab-content-general" class="settings-tab-panel">
                <div class="bg-charcoal-800 border border-gold-500/10 rounded-xl p-6 space-y-5">
                    <h3 class="text-sm font-semibold text-white uppercase tracking-wider border-b border-gray-700/50 pb-2 flex items-center gap-2">
                        <i class="fa-solid fa-sliders text-gold-500"></i> General Website Information
                    </h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                        <div>
                            <label class="block text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">Website Name</label>
                            <input type="text" name="website_name" id="field-website-name" value="<?= htmlspecialchars($settings['website_name'] ?? '') ?>" required
                                class="w-full px-4 py-2.5 bg-charcoal-900 border border-gray-700/50 rounded-lg text-white text-sm focus:outline-none focus:border-gold-500">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">Website Short Name</label>
                            <input type="text" name="website_short_name" value="<?= htmlspecialchars($settings['website_short_name'] ?? '') ?>" required
                                class="w-full px-4 py-2.5 bg-charcoal-900 border border-gray-700/50 rounded-lg text-white text-sm focus:outline-none focus:border-gold-500">
                        </div>
                        <div class="md:col-span-2">
                            <label class="block text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">Website Tagline</label>
                            <input type="text" name="website_tagline" id="field-website-tagline" value="<?= htmlspecialchars($settings['website_tagline'] ?? '') ?>" required
                                class="w-full px-4 py-2.5 bg-charcoal-900 border border-gray-700/50 rounded-lg text-white text-sm focus:outline-none focus:border-gold-500">
                        </div>
                        <div class="md:col-span-2">
                            <label class="block text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">Website Description</label>
                            <textarea name="website_description" rows="3" required
                                class="w-full px-4 py-2.5 bg-charcoal-900 border border-gray-700/50 rounded-lg text-white text-sm focus:outline-none focus:border-gold-500"><?= htmlspecialchars($settings['website_description'] ?? '') ?></textarea>
                        </div>
                    </div>

                    <!-- Logo and Favicon uploads -->
                    <div class="border-t border-gray-700/50 pt-5">
                        <h4 class="text-xs font-semibold text-gray-300 uppercase tracking-wider mb-4">Branding Assets</h4>
                        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-5">
                            <!-- Main Logo -->
                            <div class="border border-gray-700/50 bg-charcoal-900 rounded-xl p-4 text-center">
                                <span class="text-[10px] text-gray-400 font-semibold uppercase block mb-3">Main Logo</span>
                                <div class="h-24 w-full bg-black border border-gold-500/10 rounded-lg flex items-center justify-center p-3 mb-3">
                                    <img src="<?= BASE_URL . '/' . ($settings['logo'] ?? 'assets/images/logo/tg-logo.png') ?>" class="max-h-full max-w-full object-contain">
                                </div>
                                <input type="file" name="logo" accept=".webp, .png, .jpg, .jpeg, .svg"
                                    class="w-full text-xs text-gray-400 file:py-1 file:px-2.5 file:border-0 file:rounded-md file:bg-gold-500 file:text-black file:font-semibold hover:file:bg-gold-400 cursor-pointer">
                            </div>
                            
                            <!-- Logo Dark -->
                            <div class="border border-gray-700/50 bg-charcoal-900 rounded-xl p-4 text-center">
                                <span class="text-[10px] text-gray-400 font-semibold uppercase block mb-3">Logo Dark Version</span>
                                <div class="h-24 w-full bg-black border border-gold-500/10 rounded-lg flex items-center justify-center p-3 mb-3">
                                    <img src="<?= BASE_URL . '/' . ($settings['logo_dark'] ?? 'assets/images/logo/tg-logo.png') ?>" class="max-h-full max-w-full object-contain">
                                </div>
                                <input type="file" name="logo_dark" accept=".webp, .png, .jpg, .jpeg, .svg"
                                    class="w-full text-xs text-gray-400 file:py-1 file:px-2.5 file:border-0 file:rounded-md file:bg-gold-500 file:text-black file:font-semibold hover:file:bg-gold-400 cursor-pointer">
                            </div>

                            <!-- Logo Light -->
                            <div class="border border-gray-700/50 bg-charcoal-900 rounded-xl p-4 text-center">
                                <span class="text-[10px] text-gray-400 font-semibold uppercase block mb-3">Logo Light Version</span>
                                <div class="h-24 w-full bg-white border border-gold-500/10 rounded-lg flex items-center justify-center p-3 mb-3">
                                    <img src="<?= BASE_URL . '/' . ($settings['logo_light'] ?? 'assets/images/logo/tg-logo.png') ?>" class="max-h-full max-w-full object-contain">
                                </div>
                                <input type="file" name="logo_light" accept=".webp, .png, .jpg, .jpeg, .svg"
                                    class="w-full text-xs text-gray-400 file:py-1 file:px-2.5 file:border-0 file:rounded-md file:bg-gold-500 file:text-black file:font-semibold hover:file:bg-gold-400 cursor-pointer">
                            </div>

                            <!-- Favicon -->
                            <div class="border border-gray-700/50 bg-charcoal-900 rounded-xl p-4 text-center">
                                <span class="text-[10px] text-gray-400 font-semibold uppercase block mb-3">Favicon Upload</span>
                                <div class="h-24 w-full bg-black border border-gold-500/10 rounded-lg flex items-center justify-center p-3 mb-3">
                                    <img src="<?= BASE_URL . '/' . ($settings['favicon'] ?? 'assets/images/logo/favicon.ico') ?>" class="h-8 w-8 object-contain">
                                </div>
                                <input type="file" name="favicon" accept=".webp, .png, .jpg, .jpeg, .svg, .ico"
                                    class="w-full text-xs text-gray-400 file:py-1 file:px-2.5 file:border-0 file:rounded-md file:bg-gold-500 file:text-black file:font-semibold hover:file:bg-gold-400 cursor-pointer">
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Contact Information Tab content -->
            <div id="settings-tab-content-contact" class="settings-tab-panel hidden">
                <div class="bg-charcoal-800 border border-gold-500/10 rounded-xl p-6 space-y-5">
                    <h3 class="text-sm font-semibold text-white uppercase tracking-wider border-b border-gray-700/50 pb-2 flex items-center gap-2">
                        <i class="fa-solid fa-address-book text-gold-500"></i> Contact Information
                    </h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                        <div>
                            <label class="block text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">Business Email</label>
                            <input type="email" name="business_email" value="<?= htmlspecialchars($settings['business_email'] ?? '') ?>" required
                                class="w-full px-4 py-2.5 bg-charcoal-900 border border-gray-700/50 rounded-lg text-white text-sm focus:outline-none focus:border-gold-500">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">Support Email</label>
                            <input type="email" name="support_email" value="<?= htmlspecialchars($settings['support_email'] ?? '') ?>" required
                                class="w-full px-4 py-2.5 bg-charcoal-900 border border-gray-700/50 rounded-lg text-white text-sm focus:outline-none focus:border-gold-500">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">Phone Number</label>
                            <input type="text" name="phone" value="<?= htmlspecialchars($settings['phone'] ?? '') ?>"
                                class="w-full px-4 py-2.5 bg-charcoal-900 border border-gray-700/50 rounded-lg text-white text-sm focus:outline-none focus:border-gold-500">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">WhatsApp Number</label>
                            <input type="text" name="whatsapp" value="<?= htmlspecialchars($settings['whatsapp'] ?? '') ?>"
                                class="w-full px-4 py-2.5 bg-charcoal-900 border border-gray-700/50 rounded-lg text-white text-sm focus:outline-none focus:border-gold-500">
                        </div>
                        <div class="md:col-span-2">
                            <label class="block text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">Office Address</label>
                            <textarea name="address" rows="3" required
                                class="w-full px-4 py-2.5 bg-charcoal-900 border border-gray-700/50 rounded-lg text-white text-sm focus:outline-none focus:border-gold-500"><?= htmlspecialchars($settings['address'] ?? '') ?></textarea>
                        </div>
                        <div class="md:col-span-2">
                            <label class="block text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">Google Maps Embed Link (Src attribute only)</label>
                            <input type="text" name="google_maps" value="<?= htmlspecialchars($settings['google_maps'] ?? '') ?>"
                                class="w-full px-4 py-2.5 bg-charcoal-900 border border-gray-700/50 rounded-lg text-white text-sm focus:outline-none focus:border-gold-500"
                                placeholder="https://www.google.com/maps/embed?...">
                        </div>
                    </div>
                </div>
            </div>

            <!-- Social Media Management Tab content -->
            <div id="settings-tab-content-socials" class="settings-tab-panel hidden">
                <div class="bg-charcoal-800 border border-gold-500/10 rounded-xl p-6 space-y-5">
                    <h3 class="text-sm font-semibold text-white uppercase tracking-wider border-b border-gray-700/50 pb-2 flex items-center gap-2">
                        <i class="fa-solid fa-share-nodes text-gold-500"></i> Social Media Links
                    </h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                        
                        <!-- YouTube -->
                        <div class="p-4 border border-gray-700/50 bg-charcoal-900 rounded-lg space-y-3">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-bold text-white flex items-center gap-2">
                                    <i class="fa-brands fa-youtube text-red-500 text-lg"></i> YouTube Channel
                                </span>
                                <label class="relative inline-flex items-center cursor-pointer">
                                    <input type="checkbox" name="social_enable_youtube" value="1" class="sr-only peer" <?= in_array('youtube', $socials_enabled) ? 'checked' : '' ?>>
                                    <div class="w-9 h-5 bg-charcoal-700 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:height-4 after:width-4 after:transition-all peer-checked:bg-gold-500"></div>
                                </label>
                            </div>
                            <input type="url" name="youtube_url" value="<?= htmlspecialchars($settings['youtube_url'] ?? '') ?>"
                                class="w-full px-3 py-2 bg-charcoal-800 border border-gray-700/50 rounded text-white text-xs focus:outline-none focus:border-gold-500" placeholder="https://youtube.com/...">
                        </div>

                        <!-- WhatsApp -->
<div class="p-4 border border-gray-700/50 bg-charcoal-900 rounded-lg space-y-3">
    <div class="flex items-center justify-between">
        <span class="text-xs font-bold text-white flex items-center gap-2">
            <i class="fa-brands fa-whatsapp text-green-500 text-lg"></i> WhatsApp
        </span>
        <label class="relative inline-flex items-center cursor-pointer">
            <input type="checkbox" name="social_enable_whatsapp" value="1" class="sr-only peer" <?= in_array('whatsapp', $socials_enabled) ? 'checked' : '' ?>>
            <div class="w-9 h-5 bg-charcoal-700 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:height-4 after:width-4 after:transition-all peer-checked:bg-gold-500"></div>
        </label>
    </div>
    <input type="url" name="whatsapp_url" value="<?= htmlspecialchars($settings['whatsapp_url'] ?? '') ?>"
        class="w-full px-3 py-2 bg-charcoal-800 border border-gray-700/50 rounded text-white text-xs focus:outline-none focus:border-gold-500"
        placeholder="https://wa.me/919876543210">
</div>

                        <!-- Instagram -->
                        <div class="p-4 border border-gray-700/50 bg-charcoal-900 rounded-lg space-y-3">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-bold text-white flex items-center gap-2">
                                    <i class="fa-brands fa-instagram text-pink-500 text-lg"></i> Instagram Profile
                                </span>
                                <label class="relative inline-flex items-center cursor-pointer">
                                    <input type="checkbox" name="social_enable_instagram" value="1" class="sr-only peer" <?= in_array('instagram', $socials_enabled) ? 'checked' : '' ?>>
                                    <div class="w-9 h-5 bg-charcoal-700 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:height-4 after:width-4 after:transition-all peer-checked:bg-gold-500"></div>
                                </label>
                            </div>
                            <input type="url" name="instagram_url" value="<?= htmlspecialchars($settings['instagram_url'] ?? '') ?>"
                                class="w-full px-3 py-2 bg-charcoal-800 border border-gray-700/50 rounded text-white text-xs focus:outline-none focus:border-gold-500" placeholder="https://instagram.com/...">
                        </div>

                        <!-- Facebook -->
                        <div class="p-4 border border-gray-700/50 bg-charcoal-900 rounded-lg space-y-3">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-bold text-white flex items-center gap-2">
                                    <i class="fa-brands fa-facebook text-blue-600 text-lg"></i> Facebook Page
                                </span>
                                <label class="relative inline-flex items-center cursor-pointer">
                                    <input type="checkbox" name="social_enable_facebook" value="1" class="sr-only peer" <?= in_array('facebook', $socials_enabled) ? 'checked' : '' ?>>
                                    <div class="w-9 h-5 bg-charcoal-700 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:height-4 after:width-4 after:transition-all peer-checked:bg-gold-500"></div>
                                </label>
                            </div>
                            <input type="url" name="facebook_url" value="<?= htmlspecialchars($settings['facebook_url'] ?? '') ?>"
                                class="w-full px-3 py-2 bg-charcoal-800 border border-gray-700/50 rounded text-white text-xs focus:outline-none focus:border-gold-500" placeholder="https://facebook.com/...">
                        </div>

                        <!-- X (Twitter) -->
                        <div class="p-4 border border-gray-700/50 bg-charcoal-900 rounded-lg space-y-3">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-bold text-white flex items-center gap-2">
                                    <i class="fa-brands fa-x-twitter text-white text-lg"></i> X (Twitter) Account
                                </span>
                                <label class="relative inline-flex items-center cursor-pointer">
                                    <input type="checkbox" name="social_enable_twitter" value="1" class="sr-only peer" <?= in_array('twitter', $socials_enabled) ? 'checked' : '' ?>>
                                    <div class="w-9 h-5 bg-charcoal-700 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:height-4 after:width-4 after:transition-all peer-checked:bg-gold-500"></div>
                                </label>
                            </div>
                            <input type="url" name="twitter_url" value="<?= htmlspecialchars($settings['twitter_url'] ?? '') ?>"
                                class="w-full px-3 py-2 bg-charcoal-800 border border-gray-700/50 rounded text-white text-xs focus:outline-none focus:border-gold-500" placeholder="https://twitter.com/...">
                        </div>

                        <!-- Discord -->
                        <div class="p-4 border border-gray-700/50 bg-charcoal-900 rounded-lg space-y-3">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-bold text-white flex items-center gap-2">
                                    <i class="fa-brands fa-discord text-indigo-500 text-lg"></i> Discord Server
                                </span>
                                <label class="relative inline-flex items-center cursor-pointer">
                                    <input type="checkbox" name="social_enable_discord" value="1" class="sr-only peer" <?= in_array('discord', $socials_enabled) ? 'checked' : '' ?>>
                                    <div class="w-9 h-5 bg-charcoal-700 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:height-4 after:width-4 after:transition-all peer-checked:bg-gold-500"></div>
                                </label>
                            </div>
                            <input type="url" name="discord_url" value="<?= htmlspecialchars($settings['discord_url'] ?? '') ?>"
                                class="w-full px-3 py-2 bg-charcoal-800 border border-gray-700/50 rounded text-white text-xs focus:outline-none focus:border-gold-500" placeholder="https://discord.gg/...">
                        </div>

                        <!-- Telegram -->
                        <div class="p-4 border border-gray-700/50 bg-charcoal-900 rounded-lg space-y-3">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-bold text-white flex items-center gap-2">
                                    <i class="fa-brands fa-telegram text-sky-400 text-lg"></i> Telegram Channel
                                </span>
                                <label class="relative inline-flex items-center cursor-pointer">
                                    <input type="checkbox" name="social_enable_telegram" value="1" class="sr-only peer" <?= in_array('telegram', $socials_enabled) ? 'checked' : '' ?>>
                                    <div class="w-9 h-5 bg-charcoal-700 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:height-4 after:width-4 after:transition-all peer-checked:bg-gold-500"></div>
                                </label>
                            </div>
                            <input type="url" name="telegram_url" value="<?= htmlspecialchars($settings['telegram_url'] ?? '') ?>"
                                class="w-full px-3 py-2 bg-charcoal-800 border border-gray-700/50 rounded text-white text-xs focus:outline-none focus:border-gold-500" placeholder="https://t.me/...">
                        </div>

                        <!-- LinkedIn -->
                        <div class="p-4 border border-gray-700/50 bg-charcoal-900 rounded-lg space-y-3">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-bold text-white flex items-center gap-2">
                                    <i class="fa-brands fa-linkedin text-blue-500 text-lg"></i> LinkedIn Page
                                </span>
                                <label class="relative inline-flex items-center cursor-pointer">
                                    <input type="checkbox" name="social_enable_linkedin" value="1" class="sr-only peer" <?= in_array('linkedin', $socials_enabled) ? 'checked' : '' ?>>
                                    <div class="w-9 h-5 bg-charcoal-700 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:height-4 after:width-4 after:transition-all peer-checked:bg-gold-500"></div>
                                </label>
                            </div>
                            <input type="url" name="linkedin_url" value="<?= htmlspecialchars($settings['linkedin_url'] ?? '') ?>"
                                class="w-full px-3 py-2 bg-charcoal-800 border border-gray-700/50 rounded text-white text-xs focus:outline-none focus:border-gold-500" placeholder="https://linkedin.com/company/...">
                        </div>
                    </div>

                    <!-- Extra Social Settings -->
                    <div class="border-t border-gray-700/50 pt-5 space-y-4">
                        <h4 class="text-xs font-semibold text-gray-300 uppercase tracking-wider">Social Interactions Options</h4>
                        <div class="flex flex-wrap gap-6 text-sm">
                            <label class="flex items-center gap-2 cursor-pointer text-gray-400 hover:text-white">
                                <input type="checkbox" name="social_open_new_tab" value="1" class="rounded border-gray-700/50 bg-charcoal-900 text-gold-500 focus:ring-0" <?= $social_open_new_tab ? 'checked' : '' ?>>
                                <span>Open Social Links in New Tab</span>
                            </label>
                            <label class="flex items-center gap-2 cursor-pointer text-gray-400 hover:text-white">
                                <input type="checkbox" name="social_display_icons" value="1" class="rounded border-gray-700/50 bg-charcoal-900 text-gold-500 focus:ring-0" <?= $social_display_icons ? 'checked' : '' ?>>
                                <span>Display Social Icons Automatically</span>
                            </label>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Footer Settings Tab content -->
            <div id="settings-tab-content-footer" class="settings-tab-panel hidden">
                <div class="bg-charcoal-800 border border-gold-500/10 rounded-xl p-6 space-y-5">
                    <h3 class="text-sm font-semibold text-white uppercase tracking-wider border-b border-gray-700/50 pb-2 flex items-center gap-2">
                        <i class="fa-solid fa-window-minimize text-gold-500"></i> Footer Management
                    </h3>
                    <div class="space-y-4">
                        <div>
                            <label class="block text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">Footer Copyright Text</label>
                            <input type="text" name="footer_text" value="<?= htmlspecialchars($settings['footer_text'] ?? '') ?>" required
                                class="w-full px-4 py-2.5 bg-charcoal-900 border border-gray-700/50 rounded-lg text-white text-sm focus:outline-none focus:border-gold-500">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">Footer Organization Description</label>
                            <textarea name="footer_description" rows="3" required
                                class="w-full px-4 py-2.5 bg-charcoal-900 border border-gray-700/50 rounded-lg text-white text-sm focus:outline-none focus:border-gold-500"><?= htmlspecialchars($footer_description) ?></textarea>
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-5 pt-3 border-t border-gray-700/50">
                            <div>
                                <label class="block text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">Footer Newsletter Title</label>
                                <input type="text" name="footer_newsletter_title" value="<?= htmlspecialchars($footer_newsletter_title) ?>" required
                                    class="w-full px-4 py-2.5 bg-charcoal-900 border border-gray-700/50 rounded-lg text-white text-sm focus:outline-none focus:border-gold-500">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">Footer Newsletter Description</label>
                                <input type="text" name="footer_newsletter_description" value="<?= htmlspecialchars($footer_newsletter_description) ?>" required
                                    class="w-full px-4 py-2.5 bg-charcoal-900 border border-gray-700/50 rounded-lg text-white text-sm focus:outline-none focus:border-gold-500">
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- SEO Settings Tab content -->
            <div id="settings-tab-content-seo" class="settings-tab-panel hidden">
                <div class="bg-charcoal-800 border border-gold-500/10 rounded-xl p-6 space-y-6">
                    <div class="flex items-center justify-between border-b border-gray-700/50 pb-2">
                        <h3 class="text-sm font-semibold text-white uppercase tracking-wider flex items-center gap-2">
                            <i class="fa-solid fa-magnifying-glass text-gold-500"></i> SEO &amp; Open Graph Management
                        </h3>
                        <button type="button" onclick="autoGenerateSEOTags()" class="text-xs bg-gold-500/10 border border-gold-500/20 hover:bg-gold-500 text-gold-500 hover:text-black font-semibold py-1.5 px-3 rounded transition-all duration-200 flex items-center gap-1.5">
                            <i class="fa-solid fa-wand-magic-sparkles"></i> Auto Generate Tags
                        </button>
                    </div>

                    <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
                        <!-- Inputs -->
                        <div class="xl:col-span-2 space-y-4">
                            <div>
                                <label class="block text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">Global Meta Title *</label>
                                <input type="text" name="seo_title" id="field-seo-title" value="<?= htmlspecialchars($settings['seo_title'] ?? '') ?>" required
                                    class="w-full px-4 py-2.5 bg-charcoal-900 border border-gray-700/50 rounded-lg text-white text-sm focus:outline-none focus:border-gold-500">
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">Global Meta Description (Recommended under 160 characters) *</label>
                                <textarea name="seo_description" id="field-seo-desc" rows="3" required
                                    class="w-full px-4 py-2.5 bg-charcoal-900 border border-gray-700/50 rounded-lg text-white text-sm focus:outline-none focus:border-gold-500"><?= htmlspecialchars($settings['seo_description'] ?? '') ?></textarea>
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">Global Meta Keywords (Comma-separated)</label>
                                <input type="text" name="seo_keywords" value="<?= htmlspecialchars($settings['seo_keywords'] ?? '') ?>"
                                    class="w-full px-4 py-2.5 bg-charcoal-900 border border-gray-700/50 rounded-lg text-white text-sm focus:outline-none focus:border-gold-500">
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5 pt-3 border-t border-gray-700/50">
                                <div>
                                    <label class="block text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">Open Graph Title</label>
                                    <input type="text" name="og_title" id="field-og-title" value="<?= htmlspecialchars($settings['og_title'] ?? '') ?>"
                                        class="w-full px-4 py-2.5 bg-charcoal-900 border border-gray-700/50 rounded-lg text-white text-sm focus:outline-none focus:border-gold-500">
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">Open Graph Description</label>
                                    <input type="text" name="og_description" id="field-og-desc" value="<?= htmlspecialchars($settings['og_description'] ?? '') ?>"
                                        class="w-full px-4 py-2.5 bg-charcoal-900 border border-gray-700/50 rounded-lg text-white text-sm focus:outline-none focus:border-gold-500">
                                </div>
                            </div>
                            
                            <div>
                                <label class="block text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">Open Graph Image (Upload / Overwrite)</label>
                                <input type="file" name="og_image" id="field-og-image-file" accept=".webp, .png, .jpg, .jpeg, .svg" onchange="previewOgCardImage(this)"
                                    class="w-full text-xs text-gray-400 file:py-2 file:px-3 file:border-0 file:rounded-md file:bg-gold-500 file:text-black file:font-semibold hover:file:bg-gold-400 cursor-pointer bg-charcoal-900 border border-gray-700/50 rounded-lg">
                            </div>
                        </div>

                        <!-- Live Social Sharing Card Preview -->
                        <div class="space-y-4">
                            <span class="text-xs font-semibold text-gray-400 uppercase tracking-wider block">Live Social Preview</span>
                            <div class="bg-[#15161A] border border-[#2A2B30] rounded-xl overflow-hidden shadow-2xl max-w-sm mx-auto">
                                <!-- Facebook Header Bar Mock -->
                                <div class="bg-[#1E1F24] px-4 py-2 border-b border-[#2A2B30] flex items-center gap-2">
                                    <div class="h-5 w-5 rounded-full bg-[#1877f2] flex items-center justify-center text-white text-[10px] font-bold">f</div>
                                    <span class="text-[11px] text-gray-400 font-semibold tracking-wider uppercase">Facebook Preview Mock</span>
                                </div>
                                <!-- Mock Image -->
                                <div class="h-44 bg-[#0A0A0C] border-b border-[#2A2B30] flex items-center justify-center overflow-hidden relative">
                                    <img id="mock-og-image" src="<?= BASE_URL . '/' . ($settings['og_image'] ?? 'assets/images/logo/tg-logo.png') ?>" class="h-full w-full object-cover">
                                </div>
                                <!-- Content text -->
                                <div class="p-3.5 space-y-1">
                                    <span class="text-[10px] text-gray-500 uppercase tracking-wider font-mono">totalgamingesports.com</span>
                                    <h4 id="mock-og-title" class="text-sm font-bold text-white leading-snug truncate"><?= htmlspecialchars($settings['og_title'] ?? $settings['seo_title'] ?? 'Total Gaming Esports') ?></h4>
                                    <p id="mock-og-desc" class="text-xs text-gray-400 line-clamp-2 leading-relaxed"><?= htmlspecialchars($settings['og_description'] ?? $settings['seo_description'] ?? 'India\'s premier esports team card and creator deck.') ?></p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Google Analytics & tracking Tab content -->
            <div id="settings-tab-content-analytics" class="settings-tab-panel hidden">
                <div class="bg-charcoal-800 border border-gold-500/10 rounded-xl p-6 space-y-5">
                    <h3 class="text-sm font-semibold text-white uppercase tracking-wider border-b border-gray-700/50 pb-2 flex items-center gap-2">
                        <i class="fa-solid fa-chart-line text-gold-500"></i> Analytics Integration
                    </h3>
                    
                    <div class="flex items-center justify-between p-4 border border-gray-700/50 bg-charcoal-900 rounded-lg">
                        <div>
                            <h4 class="text-sm font-bold text-white">Enable / Disable Analytics Tracking</h4>
                            <p class="text-xs text-gray-500">Controls the injection of Google Analytics, GTM, and Meta Pixel script tags on public frontend pages.</p>
                        </div>
                        <label class="relative inline-flex items-center cursor-pointer">
                            <input type="checkbox" name="tracking_enabled" value="1" class="sr-only peer" <?= (int)($settings['tracking_enabled'] ?? 1) ? 'checked' : '' ?>>
                            <div class="w-11 h-6 bg-charcoal-700 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:height-5 after:width-5 after:transition-all peer-checked:bg-gold-500"></div>
                        </label>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-5 pt-3">
                        <div>
                            <label class="block text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">Google Analytics Measurement ID</label>
                            <input type="text" name="google_analytics_id" value="<?= htmlspecialchars($settings['google_analytics_id'] ?? '') ?>"
                                class="w-full px-4 py-2.5 bg-charcoal-900 border border-gray-700/50 rounded-lg text-white text-sm focus:outline-none focus:border-gold-500" placeholder="G-XXXXXXXXXX">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">Google Tag Manager Container ID</label>
                            <input type="text" name="google_tag_manager_id" value="<?= htmlspecialchars($settings['google_tag_manager_id'] ?? '') ?>"
                                class="w-full px-4 py-2.5 bg-charcoal-900 border border-gray-700/50 rounded-lg text-white text-sm focus:outline-none focus:border-gold-500" placeholder="GTM-XXXXXXX">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">Meta Pixel ID</label>
                            <input type="text" name="meta_pixel_id" value="<?= htmlspecialchars($settings['meta_pixel_id'] ?? '') ?>"
                                class="w-full px-4 py-2.5 bg-charcoal-900 border border-gray-700/50 rounded-lg text-white text-sm focus:outline-none focus:border-gold-500" placeholder="XXXXXXXXXXXXXXXX">
                        </div>
                    </div>
                </div>
            </div>

            <!-- Appearance Branding & Appearance colors Tab content -->
            <div id="settings-tab-content-appearance" class="settings-tab-panel hidden">
                <div class="bg-charcoal-800 border border-gold-500/10 rounded-xl p-6 space-y-6">
                    <h3 class="text-sm font-semibold text-white uppercase tracking-wider border-b border-gray-700/50 pb-2 flex items-center gap-2">
                        <i class="fa-solid fa-palette text-gold-500"></i> Branding &amp; Appearance Colors
                    </h3>
                    
                    <div class="grid grid-cols-1 xl:grid-cols-2 gap-6">
                        <!-- Color Pickers -->
                        <div class="space-y-4 bg-charcoal-900 p-5 border border-gray-700/50 rounded-xl">
                            <h4 class="text-xs font-semibold text-gray-300 uppercase tracking-wider mb-2">Theme Color Palette</h4>
                            
                            <!-- Primary Color Picker -->
                            <div class="flex items-center gap-4">
                                <input type="color" name="primary_color" id="picker-primary" value="<?= htmlspecialchars($settings['primary_color'] ?? '#F5C542') ?>" oninput="updateLiveColors()" class="w-12 h-10 border border-gray-800 rounded cursor-pointer bg-transparent">
                                <div class="flex-1">
                                    <label class="block text-xs font-bold text-gray-400 uppercase tracking-wider">Primary Color (Gold Highlights)</label>
                                    <span class="text-xs text-gray-500">Used for active tags, dividers, primary buttons, and headings.</span>
                                </div>
                            </div>
                            
                            <!-- Secondary Color Picker -->
                            <div class="flex items-center gap-4">
                                <input type="color" name="secondary_color" id="picker-secondary" value="<?= htmlspecialchars($settings['secondary_color'] ?? '#141416') ?>" oninput="updateLiveColors()" class="w-12 h-10 border border-gray-800 rounded cursor-pointer bg-transparent">
                                <div class="flex-1">
                                    <label class="block text-xs font-bold text-gray-400 uppercase tracking-wider">Secondary Color (Cards &amp; Sub-elements)</label>
                                    <span class="text-xs text-gray-500">Used for cards, border outlines, and secondary panels.</span>
                                </div>
                            </div>

                            <!-- Accent Color Picker -->
                            <div class="flex items-center gap-4">
                                <input type="color" name="accent_color" id="picker-accent" value="<?= htmlspecialchars($accent_color) ?>" oninput="updateLiveColors()" class="w-12 h-10 border border-gray-800 rounded cursor-pointer bg-transparent">
                                <div class="flex-1">
                                    <label class="block text-xs font-bold text-gray-400 uppercase tracking-wider">Accent Color (Trophy / Alt Highlights)</label>
                                    <span class="text-xs text-gray-500">Used for secondary buttons, alert elements, or red tags.</span>
                                </div>
                            </div>

                            <!-- Header Background Color Picker -->
                            <div class="flex items-center gap-4 pt-3 border-t border-gray-800">
                                <input type="color" name="header_background" id="picker-header-bg" value="<?= htmlspecialchars($header_background) ?>" oninput="updateLiveColors()" class="w-12 h-10 border border-gray-800 rounded cursor-pointer bg-transparent">
                                <div class="flex-1">
                                    <label class="block text-xs font-bold text-gray-400 uppercase tracking-wider">Header / Navigation Background</label>
                                    <span class="text-xs text-gray-500">Sets the background styling of the main menu header.</span>
                                </div>
                            </div>

                            <!-- Footer Background Color Picker -->
                            <div class="flex items-center gap-4">
                                <input type="color" name="footer_background" id="picker-footer-bg" value="<?= htmlspecialchars($footer_background) ?>" oninput="updateLiveColors()" class="w-12 h-10 border border-gray-800 rounded cursor-pointer bg-transparent">
                                <div class="flex-1">
                                    <label class="block text-xs font-bold text-gray-400 uppercase tracking-wider">Footer Background</label>
                                    <span class="text-xs text-gray-500">Sets the background styling of the bottom footer block.</span>
                                </div>
                            </div>
                        </div>

                        <!-- Live Theme Interface Preview Mock -->
                        <div class="space-y-4">
                            <span class="text-xs font-semibold text-gray-400 uppercase tracking-wider block">Live UI Theme Preview</span>
                            
                            <div class="border border-gray-800 rounded-xl overflow-hidden shadow-2xl bg-black p-4 space-y-4 font-sans text-xs">
                                
                                <!-- Mock Header -->
                                <div id="mock-ui-header" class="p-3 rounded-lg flex items-center justify-between border border-gold-500/10">
                                    <div class="flex items-center gap-1.5">
                                        <div class="h-4 w-4 bg-gold-500 rounded-full flex items-center justify-center text-[8px] text-black font-bold">⚓</div>
                                        <span class="font-bold text-white text-[10px]">TOTAL GAMING</span>
                                    </div>
                                    <div class="flex gap-2 text-gray-400 text-[9px]">
                                        <span>Home</span>
                                        <span id="mock-ui-nav-active" class="font-semibold">Roster</span>
                                        <span>Store</span>
                                    </div>
                                </div>

                                <!-- Mock Hero / Card -->
                                <div id="mock-ui-card" class="p-4 rounded-lg border border-gray-800 space-y-3">
                                    <div class="flex justify-between items-start">
                                        <div>
                                            <h4 class="font-bold text-white text-[11px] uppercase tracking-wide">AZTEC</h4>
                                            <span class="text-[9px] text-gray-400">Team Captain / IGL</span>
                                        </div>
                                        <span id="mock-ui-badge" class="px-1.5 py-0.5 rounded text-[8px] font-bold text-black uppercase">ACTIVE</span>
                                    </div>
                                    <p class="text-[9px] text-gray-400 leading-normal">Strategic mastermind of The Black Fleet leading Free Fire competitive divisions.</p>
                                    <div class="flex gap-2">
                                        <button type="button" id="mock-ui-btn" class="px-2.5 py-1 rounded text-[9px] font-bold text-black flex items-center gap-1">
                                            <span>Read Profile</span> <i class="fa-solid fa-arrow-right text-[8px]"></i>
                                        </button>
                                        <button type="button" id="mock-ui-btn-alt" class="px-2.5 py-1 rounded text-[9px] font-bold text-white border flex items-center gap-1">
                                            <span>Watch Stream</span>
                                        </button>
                                    </div>
                                </div>

                                <!-- Mock Footer -->
                                <div id="mock-ui-footer" class="p-3 rounded-lg text-center text-gray-500 border border-gold-500/5">
                                    <span class="text-[8px] tracking-wide block">© 2026 Total Gaming Esports. All Rights Reserved.</span>
                                    <span id="mock-ui-footer-highlight" class="text-[8px] font-semibold mt-1 inline-block">⚓ The Black Fleet</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Action Button -->
            <button type="submit"
                class="bg-gradient-to-r from-gold-600 to-gold-500 hover:from-gold-500 hover:to-gold-400 text-black font-bold py-3 px-8 rounded-lg shadow-lg hover:shadow-gold-500/10 transition-all duration-200 flex items-center gap-2 border border-gold-500/30">
                <i class="fa-solid fa-floppy-disk"></i>
                <span>Save Website Settings</span>
            </button>
        </form>
    </div>
</div>

<script>
// Switch settings tab
function switchSettingsTab(tabName) {
    // Hide all panels
    const panels = document.querySelectorAll('.settings-tab-panel');
    panels.forEach(p => p.classList.add('hidden'));
    
    // De-activate all tab buttons
    const buttons = document.querySelectorAll('.settings-tab-btn');
    buttons.forEach(b => {
        b.classList.remove('active', 'bg-gold-500', 'text-black', 'font-semibold');
        b.classList.add('text-gray-400', 'hover:text-white', 'hover:bg-charcoal-800');
    });
    
    // Show current panel
    const currentPanel = document.getElementById('settings-tab-content-' + tabName);
    if (currentPanel) {
        currentPanel.classList.remove('hidden');
    }
    
    // Activate current tab button
    const currentBtn = document.getElementById('tab-btn-' + tabName);
    if (currentBtn) {
        currentBtn.classList.add('active', 'bg-gold-500', 'text-black', 'font-semibold');
        currentBtn.classList.remove('text-gray-400', 'hover:text-white', 'hover:bg-charcoal-800');
    }
    
    // Store active tab in localStorage
    localStorage.setItem('active_settings_tab', tabName);
}

// Auto-generate SEO tags from general inputs
function autoGenerateSEOTags() {
    const siteNameInput = document.getElementById('field-website-name');
    const taglineInput = document.getElementById('field-website-tagline');
    
    const seoTitleInput = document.getElementById('field-seo-title');
    const seoDescInput = document.getElementById('field-seo-desc');
    const ogTitleInput = document.getElementById('field-og-title');
    const ogDescInput = document.getElementById('field-og-desc');
    
    const siteName = siteNameInput ? siteNameInput.value.trim() : '';
    const tagline = taglineInput ? taglineInput.value.trim() : '';
    
    if (!siteName) {
        alert('Please fill in the Website Name first.');
        return;
    }
    
    // Generate Meta Title: Site Name – Tagline or Sub title
    const generatedTitle = siteName + " – The Black Fleet | India's Premier Esports Organization";
    const generatedDesc = siteName + " (" + (siteName.includes('Esports') ? 'TG' : 'Total Gaming Esports') + ") – " + tagline + " Compete, Create, Conquer. Free Fire MAX champions.";
    
    if (seoTitleInput) {
        seoTitleInput.value = generatedTitle;
        seoTitleInput.dispatchEvent(new Event('input'));
    }
    if (seoDescInput) {
        seoDescInput.value = generatedDesc;
        seoDescInput.dispatchEvent(new Event('input'));
    }
    if (ogTitleInput) {
        ogTitleInput.value = siteName + " – The Black Fleet";
        ogTitleInput.dispatchEvent(new Event('input'));
    }
    if (ogDescInput) {
        ogDescInput.value = tagline;
        ogDescInput.dispatchEvent(new Event('input'));
    }
}

// Real-time metadata syncing with mock share preview card
function initMetadataSyncing() {
    const seoTitleInput = document.getElementById('field-seo-title');
    const seoDescInput = document.getElementById('field-seo-desc');
    const ogTitleInput = document.getElementById('field-og-title');
    const ogDescInput = document.getElementById('field-og-desc');
    
    const mockTitle = document.getElementById('mock-og-title');
    const mockDesc = document.getElementById('mock-og-desc');
    
    function updateMockCard() {
        let title = ogTitleInput ? ogTitleInput.value.trim() : '';
        if (!title && seoTitleInput) {
            title = seoTitleInput.value.trim();
        }
        
        let desc = ogDescInput ? ogDescInput.value.trim() : '';
        if (!desc && seoDescInput) {
            desc = seoDescInput.value.trim();
        }
        
        if (mockTitle) {
            mockTitle.textContent = title ? title : 'Total Gaming Esports';
        }
        if (mockDesc) {
            mockDesc.textContent = desc ? desc : "India's premier creator-driven esports organization.";
        }
    }
    
    const inputs = [seoTitleInput, seoDescInput, ogTitleInput, ogDescInput];
    inputs.forEach(input => {
        if (input) {
            input.addEventListener('input', updateMockCard);
        }
    });
}

// Preview file input in mock social preview
function previewOgCardImage(input) {
    const mockOgImage = document.getElementById('mock-og-image');
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            if (mockOgImage) {
                mockOgImage.src = e.target.result;
            }
        }
        reader.readAsDataURL(input.files[0]);
    }
}

// Real-time appearance mock updates
function updateLiveColors() {
    const primary = document.getElementById('picker-primary').value;
    const secondary = document.getElementById('picker-secondary').value;
    const accent = document.getElementById('picker-accent').value;
    const headerBg = document.getElementById('picker-header-bg').value;
    const footerBg = document.getElementById('picker-footer-bg').value;
    
    // Header
    const mockHeader = document.getElementById('mock-ui-header');
    if (mockHeader) {
        mockHeader.style.backgroundColor = headerBg;
    }
    
    // Navbar active page highlight text
    const mockNavActive = document.getElementById('mock-ui-nav-active');
    if (mockNavActive) {
        mockNavActive.style.color = primary;
    }
    
    // Card
    const mockCard = document.getElementById('mock-ui-card');
    if (mockCard) {
        mockCard.style.backgroundColor = secondary;
    }
    
    // Badge active
    const mockBadge = document.getElementById('mock-ui-badge');
    if (mockBadge) {
        mockBadge.style.backgroundColor = primary;
    }
    
    // Button Read Profile
    const mockBtn = document.getElementById('mock-ui-btn');
    if (mockBtn) {
        mockBtn.style.backgroundColor = primary;
    }
    
    // Button Alt
    const mockBtnAlt = document.getElementById('mock-ui-btn-alt');
    if (mockBtnAlt) {
        mockBtnAlt.style.borderColor = accent;
        mockBtnAlt.style.color = accent;
    }
    
    // Footer
    const mockFooter = document.getElementById('mock-ui-footer');
    if (mockFooter) {
        mockFooter.style.backgroundColor = footerBg;
    }
    
    // Footer highlights
    const mockFooterHighlight = document.getElementById('mock-ui-footer-highlight');
    if (mockFooterHighlight) {
        mockFooterHighlight.style.color = primary;
    }
}

// On document load
document.addEventListener('DOMContentLoaded', function() {
    // Read and open saved tab
    const savedTab = localStorage.getItem('active_settings_tab') || 'general';
    switchSettingsTab(savedTab);
    
    // Init preview metadata syncing
    initMetadataSyncing();
    
    // Init appearance colors preview
    updateLiveColors();
});
</script>

<style>
/* Settings Tabs custom styling overrides */
.settings-tab-btn {
    color: #9ca3af;
}
.settings-tab-btn:hover {
    background-color: #1a1a1e;
    color: #ffffff;
}
.settings-tab-btn.active {
    background-color: #F5C542;
    color: #000000;
}
</style>

<?php
require_once __DIR__ . '/../includes/footer.php';
?>
