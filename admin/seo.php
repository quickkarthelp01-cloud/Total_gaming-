<?php
// admin/seo.php – Search Engine Optimization (SEO) & Metadata Manager

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../api/upload.php';

// Enforce permission
require_permission('manage_settings');

$db = db();
$success_msg = '';
$error_msg = '';

$action = $_GET['action'] ?? 'list';
$id = intval($_GET['id'] ?? 0);

// Default pages to seed or show if table is empty
$default_pages = [
    '/' => 'Home Page',
    '/about' => 'About Organization',
    '/team' => 'Fleet Roster',
    '/freefire' => 'Free Fire MAX Division',
    '/bgmi' => 'BGMI Launch Countdown',
    '/moba' => 'MOBA Launch Countdown',
    '/achievements' => 'Hall of Glory Achievements',
    '/gallery' => 'Battle Archives Gallery',
    '/store' => 'Captains Merch Store',
    '/partners' => 'Sponsor Alliances',
    '/contact' => 'Contact Signal Hub'
];

// Seed default SEO pages if empty
try {
    $count = $db->query("SELECT COUNT(*) FROM seo_settings")->fetchColumn();
    if ($count == 0) {
        $stmt = $db->prepare("INSERT INTO seo_settings (page_path, meta_title, meta_description) VALUES (?, ?, ?)");
        foreach ($default_pages as $path => $name) {
            $stmt->execute([
                $path, 
                "Total Gaming Esports – " . $name, 
                "Total Gaming Esports (TG) official command deck page for " . $name
            ]);
        }
    }
} catch (PDOException $e) {
    // Fail silently
}

// Handle Form Submission (Create / Edit)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($action === 'create' || $action === 'edit')) {
    $page_path = trim($_POST['page_path'] ?? '');
    $meta_title = trim($_POST['meta_title'] ?? '');
    $meta_description = trim($_POST['meta_description'] ?? '');
    $meta_keywords = trim($_POST['meta_keywords'] ?? '');
    
    if (empty($page_path) || empty($meta_title)) {
        $error_msg = "Page Path and Meta Title are required.";
    } else {
        try {
            $og_image = $_POST['current_image'] ?? '';
            
            // Handle OG image upload
            if (isset($_FILES['og_image_file']) && $_FILES['og_image_file']['error'] === UPLOAD_ERR_OK) {
                if (!empty($og_image) && strpos($og_image, 'assets/') === false) {
                    delete_uploaded_file($og_image);
                }
                
                $upload_res = handle_file_upload($_FILES['og_image_file'], 'seo', false);
                if ($upload_res['success']) {
                    $og_image = $upload_res['file_url'];
                } else {
                    throw new Exception("OG image upload failed: " . $upload_res['error']);
                }
            }
            
            if ($action === 'create') {
                // Check unique path
                $chk = $db->prepare("SELECT COUNT(*) FROM seo_settings WHERE page_path = ?");
                $chk->execute([$page_path]);
                if ($chk->fetchColumn() > 0) {
                    throw new Exception("SEO configuration for page path '$page_path' already exists.");
                }
                
                $stmt = $db->prepare("
                    INSERT INTO seo_settings (page_path, meta_title, meta_description, meta_keywords, og_image)
                    VALUES (?, ?, ?, ?, ?)
                ");
                $stmt->execute([$page_path, $meta_title, $meta_description, $meta_keywords, $og_image]);
                
                log_activity('Create SEO Metadata', "Configured SEO metadata for page path: $page_path");
                $_SESSION['flash_success'] = "SEO metadata configured successfully.";
            } else {
                $stmt = $db->prepare("
                    UPDATE seo_settings SET 
                        page_path = ?, meta_title = ?, meta_description = ?, 
                        meta_keywords = ?, og_image = ?
                    WHERE id = ?
                ");
                $stmt->execute([$page_path, $meta_title, $meta_description, $meta_keywords, $og_image, $id]);
                
                log_activity('Update SEO Metadata', "Updated SEO metadata for page path: $page_path");
                $_SESSION['flash_success'] = "SEO metadata updated successfully.";
            }
            header("Location: seo.php");
            exit;
            
        } catch (Exception $e) {
            $error_msg = $e->getMessage();
        }
    }
}

// Session flashes
if (isset($_SESSION['flash_success'])) {
    $success_msg = $_SESSION['flash_success'];
    unset($_SESSION['flash_success']);
}

// Fetch edit data
$seo_data = null;
if ($action === 'edit' && $id > 0) {
    $stmt = $db->prepare("SELECT * FROM seo_settings WHERE id = ?");
    $stmt->execute([$id]);
    $seo_data = $stmt->fetch();
    if (!$seo_data) {
        $error_msg = "SEO record not found.";
        $action = 'list';
    }
}

// Fetch all seo pages
$seo_pages = [];
if ($action === 'list') {
    try {
        $stmt = $db->query("SELECT * FROM seo_settings ORDER BY page_path ASC");
        $seo_pages = $stmt->fetchAll();
    } catch (PDOException $e) {
        $error_msg = "Database error: " . $e->getMessage();
    }
}
require_once __DIR__ . '/includes/header.php';
?>

<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-3xl font-heading text-white tracking-wider">
                <?php if ($action === 'create'): ?>CONFIGURE PAGE METADATA
                <?php elseif ($action === 'edit'): ?>EDIT PAGE METADATA
                <?php else: ?>SEO MANAGEMENT
                <?php endif; ?>
            </h1>
            <p class="text-xs text-gray-400">Manage search engine crawler metadata, keywords, and preview images per page.</p>
        </div>
        <?php if ($action === 'list'): ?>
            <a href="seo.php?action=create" class="bg-gold-500 hover:bg-gold-400 text-black font-semibold text-xs py-2.5 px-4 rounded-lg flex items-center gap-2 transition-colors">
                <i class="fa-solid fa-plus"></i> CONFIGURE PAGE
            </a>
        <?php else: ?>
            <a href="seo.php" class="bg-charcoal-800 border border-gray-700 hover:bg-charcoal-700 text-white text-xs py-2.5 px-4 rounded-lg flex items-center gap-2 transition-colors">
                <i class="fa-solid fa-arrow-left"></i> BACK TO PAGES
            </a>
        <?php endif; ?>
    </div>

    <!-- Alert notifications -->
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

    <!-- LIST MODE -->
    <?php if ($action === 'list'): ?>
        <div class="bg-charcoal-800 border border-gold-500/10 rounded-xl p-6">
            <div class="overflow-x-auto">
                <table class="admin-table w-full text-left border-collapse">
                    <thead>
                        <tr>
                            <th>Page Path</th>
                            <th>Meta Title</th>
                            <th>Meta Description</th>
                            <th>OG Preview</th>
                            <th class="text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($seo_pages as $page): ?>
                            <tr>
                                <td class="py-3.5 px-4 font-mono text-xs font-bold text-gold-500"><?= htmlspecialchars($page['page_path']) ?></td>
                                <td class="py-3.5 px-4 font-semibold text-white max-w-xs truncate" title="<?= htmlspecialchars($page['meta_title']) ?>"><?= htmlspecialchars($page['meta_title']) ?></td>
                                <td class="py-3.5 px-4 text-gray-400 text-sm max-w-sm truncate" title="<?= htmlspecialchars($page['meta_description'] ?? '') ?>"><?= htmlspecialchars($page['meta_description'] ?? 'None') ?></td>
                                <td class="py-3.5 px-4">
                                    <div class="h-8 w-16 bg-charcoal-900 border border-gray-700/50 rounded flex items-center justify-center overflow-hidden">
                                        <?php if (!empty($page['og_image'])): ?>
                                            <img src="<?= BASE_URL . '/' . $page['og_image'] ?>" alt="" class="h-full w-full object-cover">
                                        <?php else: ?>
                                            <span class="text-[9px] text-gray-600 font-semibold uppercase">No Image</span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td class="py-3.5 px-4 text-right">
                                    <a href="seo.php?action=edit&id=<?= $page['id'] ?>" class="text-xs text-blue-400 hover:text-white bg-blue-500/10 border border-blue-500/20 hover:bg-blue-500 px-2.5 py-1 rounded transition-colors inline-block">
                                        <i class="fa-solid fa-pen-to-square"></i> Configure
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>

    <!-- CREATE / EDIT MODE -->
    <?php if ($action === 'create' || $action === 'edit'): ?>
        <div class="bg-charcoal-800 border border-gold-500/10 rounded-xl p-6">
            <form action="" method="POST" enctype="multipart/form-data" class="space-y-6">
                <?php if ($action === 'edit'): ?>
                    <input type="hidden" name="current_image" value="<?= htmlspecialchars($seo_data['og_image'] ?? '') ?>">
                <?php endif; ?>
                
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                    <!-- Inputs -->
                    <div class="md:col-span-2 space-y-5">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                            <div>
                                <label class="block text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">Page Path (e.g. /about) *</label>
                                <input type="text" name="page_path" value="<?= htmlspecialchars($seo_data['page_path'] ?? '') ?>" required
                                    <?= ($action === 'edit') ? 'readonly class="w-full px-4 py-2.5 bg-charcoal-900 border border-gray-800 text-gray-500 text-sm focus:outline-none rounded-lg font-mono"' : 'class="w-full px-4 py-2.5 bg-charcoal-900 border border-gray-700/50 rounded-lg text-white text-sm focus:outline-none focus:border-gold-500 font-mono"' ?>>
                                <p class="text-[9px] text-gray-500 mt-1">Specify relative routing path, like `/about` or `/team` or `/` for home.</p>
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">Meta Title *</label>
                                <input type="text" name="meta_title" value="<?= htmlspecialchars($seo_data['meta_title'] ?? '') ?>" required
                                    class="w-full px-4 py-2.5 bg-charcoal-900 border border-gray-700/50 rounded-lg text-white text-sm focus:outline-none focus:border-gold-500">
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">Meta Description (Recommended under 160 characters)</label>
                            <textarea name="meta_description" rows="3"
                                class="w-full px-4 py-2.5 bg-charcoal-900 border border-gray-700/50 rounded-lg text-white text-sm focus:outline-none focus:border-gold-500"><?= htmlspecialchars($seo_data['meta_description'] ?? '') ?></textarea>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">Meta Keywords (Comma-separated)</label>
                            <input type="text" name="meta_keywords" value="<?= htmlspecialchars($seo_data['meta_keywords'] ?? '') ?>"
                                class="w-full px-4 py-2.5 bg-charcoal-900 border border-gray-700/50 rounded-lg text-white text-sm focus:outline-none focus:border-gold-500"
                                placeholder="esports, roster, free fire">
                        </div>
                    </div>

                    <!-- Image Upload -->
                    <div class="space-y-5">
                        <div class="border border-gray-700/50 bg-charcoal-900 rounded-xl p-5 text-center flex flex-col items-center justify-center">
                            <span class="text-xs text-gray-400 font-semibold mb-3 uppercase tracking-wider">Social Open Graph Image</span>
                            
                            <div class="w-full h-36 bg-black border border-gold-500/20 rounded flex items-center justify-center overflow-hidden mb-4 relative group p-2">
                                <?php if ($action === 'edit' && !empty($seo_data['og_image'])): ?>
                                    <img id="og-preview" src="<?= BASE_URL . '/' . $seo_data['og_image'] ?>" alt="" class="h-full w-full object-cover">
                                <?php else: ?>
                                    <div id="og-placeholder" class="text-center text-gray-600">
                                        <i class="fa-solid fa-image text-4xl"></i>
                                        <p class="text-[10px] mt-1.5">No File Chosen</p>
                                    </div>
                                    <img id="og-preview" src="" alt="" class="h-full w-full object-cover hidden">
                                <?php endif; ?>
                            </div>

                            <input type="file" name="og_image_file" id="og_image_file" accept=".webp, .png, .jpg, .jpeg" onchange="previewImage(this)"
                                class="w-full bg-charcoal-800 border border-gray-700/50 rounded-lg text-xs text-gray-400 file:py-1.5 file:px-3 file:border-0 file:rounded-l-lg file:bg-gold-500 file:text-black file:font-semibold hover:file:bg-gold-400 cursor-pointer">
                            <p class="text-[9px] text-gray-500 mt-2">WebP, PNG, JPG (Max 20MB). Auto compressed.</p>
                        </div>
                    </div>
                </div>

                <div class="border-t border-gray-700/50 pt-5 flex justify-end gap-3">
                    <a href="seo.php" class="bg-charcoal-700 border border-gray-700 text-white text-xs font-semibold py-2.5 px-5 rounded-lg hover:bg-charcoal-600 transition-colors">
                        Cancel
                    </a>
                    <button type="submit" class="bg-gold-500 hover:bg-gold-400 text-black text-xs font-bold py-2.5 px-6 rounded-lg shadow-md transition-colors flex items-center gap-2">
                        <i class="fa-solid fa-circle-check"></i>
                        <span>Save SEO Config</span>
                    </button>
                </div>
            </form>
        </div>
    <?php endif; ?>
</div>

<script>
function previewImage(input) {
    const preview = document.getElementById('og-preview');
    const placeholder = document.getElementById('og-placeholder');
    
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            preview.src = e.target.result;
            preview.classList.remove('hidden');
            if (placeholder) {
                placeholder.classList.add('hidden');
            }
        }
        reader.readAsDataURL(input.files[0]);
    }
}
</script>

<?php
require_once __DIR__ . '/includes/footer.php';
?>
