<?php
// admin/index.php – Sponsor & Alliance Partners Manager

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../api/upload.php';

// Enforce permission
require_permission('manage_partners');

$db = db();
$success_msg = '';
$error_msg = '';

$action = $_GET['action'] ?? 'list';
$id = intval($_GET['id'] ?? 0);

// Handle Delete
if ($action === 'delete' && $id > 0) {
    try {
        $stmt = $db->prepare("SELECT name, logo_url FROM partners WHERE id = ?");
        $stmt->execute([$id]);
        $part = $stmt->fetch();
        
        if ($part) {
            delete_uploaded_file($part['logo_url']);
            $del_stmt = $db->prepare("DELETE FROM partners WHERE id = ?");
            $del_stmt->execute([$id]);
            
            log_activity('Delete Partner', "Deleted strategic sponsor: " . $part['name']);
            $_SESSION['flash_success'] = "Sponsor alliance deleted successfully.";
        }
    } catch (PDOException $e) {
        $_SESSION['flash_error'] = "Error deleting sponsor alliance: " . $e->getMessage();
    }
    header("Location: index.php");
    exit;
}

// Handle Form Submission (Create / Edit)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($action === 'create' || $action === 'edit')) {
    $name = trim($_POST['name'] ?? '');
    $website = trim($_POST['website'] ?? '');
    $category = $_POST['category'] ?? 'Gaming Partner';
    $description = trim($_POST['description'] ?? '');
    $is_featured = isset($_POST['is_featured']) ? 1 : 0;
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    $sort_order = intval($_POST['sort_order'] ?? 0);
    
    if (empty($name)) {
        $error_msg = "Sponsor Name is a required field.";
    } else {
        try {
            // Check unique name
            $name_check = $db->prepare("SELECT COUNT(*) FROM partners WHERE name = ? AND id != ?");
            $name_check->execute([$name, $id]);
            if ($name_check->fetchColumn() > 0) {
                throw new Exception("A partner with the name '" . htmlspecialchars($name) . "' already exists.");
            }

            $logo_url = $_POST['current_logo'] ?? '';
            
            // Handle logo file uploader
            if (isset($_FILES['partner_logo']) && $_FILES['partner_logo']['error'] === UPLOAD_ERR_OK) {
                if (!empty($logo_url)) {
                    delete_uploaded_file($logo_url);
                }
                
                // Logo file doesn't need to generate wide thumbnails, standard upload is enough
                $upload_res = handle_file_upload($_FILES['partner_logo'], 'partners', false);
                if ($upload_res['success']) {
                    $logo_url = $upload_res['file_url'];
                } else {
                    throw new Exception("Logo upload failed: " . $upload_res['error']);
                }
            }
            
            if ($action === 'create') {
                $stmt = $db->prepare("
                    INSERT INTO partners (name, logo_url, website, category, description, is_featured, is_active, sort_order)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([$name, $logo_url, $website, $category, $description, $is_featured, $is_active, $sort_order]);
                
                log_activity('Create Partner', "Added strategic alliance sponsor: $name");
                $_SESSION['flash_success'] = "Sponsor '$name' added successfully.";
            } else {
                $stmt = $db->prepare("
                    UPDATE partners SET 
                        name = ?, logo_url = ?, website = ?, category = ?, description = ?, 
                        is_featured = ?, is_active = ?, sort_order = ?
                    WHERE id = ?
                ");
                $stmt->execute([$name, $logo_url, $website, $category, $description, $is_featured, $is_active, $sort_order, $id]);
                
                log_activity('Update Partner', "Updated sponsor details: $name");
                $_SESSION['flash_success'] = "Sponsor '$name' details updated.";
            }
            header("Location: index.php");
            exit;
            
        } catch (Exception $e) {
            $error_msg = $e->getMessage();
        }
    }
}

// Flash responses
if (isset($_SESSION['flash_success'])) {
    $success_msg = $_SESSION['flash_success'];
    unset($_SESSION['flash_success']);
}
if (isset($_SESSION['flash_error'])) {
    $error_msg = $_SESSION['flash_error'];
    unset($_SESSION['flash_error']);
}

// Fetch edit data
$partner_data = null;
if ($action === 'edit' && $id > 0) {
    $stmt = $db->prepare("SELECT * FROM partners WHERE id = ?");
    $stmt->execute([$id]);
    $partner_data = $stmt->fetch();
    if (!$partner_data) {
        $error_msg = "Sponsor record not found.";
        $action = 'list';
    }
}

// Fetch all partners
$partners = [];
if ($action === 'list') {
    $stmt = $db->query("SELECT * FROM partners ORDER BY sort_order, name ASC");
    $partners = $stmt->fetchAll();
}
require_once __DIR__ . '/../includes/header.php';
?>

<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-3xl font-heading text-white tracking-wider">
                <?php if ($action === 'create'): ?>ADD SPONSOR ALLY
                <?php elseif ($action === 'edit'): ?>EDIT SPONSOR ALLY
                <?php else: ?>SPONSORS &amp; ALLIANCES
                <?php endif; ?>
            </h1>
            <p class="text-xs text-gray-400">Manage brand sponsorships, title partners, and hardware sponsors.</p>
        </div>
        <?php if ($action === 'list'): ?>
            <a href="index.php?action=create" class="bg-gold-500 hover:bg-gold-400 text-black font-semibold text-xs py-2.5 px-4 rounded-lg flex items-center gap-2 transition-colors">
                <i class="fa-solid fa-plus"></i> ADD ALLY
            </a>
        <?php else: ?>
            <a href="index.php" class="bg-charcoal-800 border border-gray-700 hover:bg-charcoal-700 text-white text-xs py-2.5 px-4 rounded-lg flex items-center gap-2 transition-colors">
                <i class="fa-solid fa-arrow-left"></i> BACK TO ALLIES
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
                            <th>Logo</th>
                            <th>Partner Name</th>
                            <th>Tier Category</th>
                            <th>Website Address</th>
                            <th>Featured Status</th>
                            <th>Visibility</th>
                            <th>Sort Order</th>
                            <th class="text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($partners as $part): ?>
                            <tr>
                                <td class="py-3 px-4">
                                    <div class="h-10 w-24 bg-charcoal-900 border border-gold-500/20 rounded p-1 flex items-center justify-center overflow-hidden">
                                        <?php if (!empty($part['logo_url'])): ?>
                                            <img src="<?= BASE_URL . '/' . $part['logo_url'] ?>" alt="" class="max-h-full max-w-full object-contain">
                                        <?php else: ?>
                                            <span class="text-xs text-gray-600 font-bold">No Logo</span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td class="py-3 px-4 font-bold text-white"><?= htmlspecialchars($part['name']) ?></td>
                                <td class="py-3 px-4 text-xs font-semibold text-gold-500"><span class="bg-charcoal-700 px-2 py-0.5 rounded border border-gold-500/10"><?= htmlspecialchars($part['category']) ?></span></td>
                                <td class="py-3 px-4 text-gray-300 text-sm">
                                    <?php if (!empty($part['website'])): ?>
                                        <a href="<?= htmlspecialchars($part['website']) ?>" target="_blank" class="hover:underline text-blue-400">
                                            <?= htmlspecialchars($part['website']) ?>
                                        </a>
                                    <?php else: ?>
                                        <span class="text-gray-600">N/A</span>
                                    <?php endif; ?>
                                </td>
                                <td class="py-3 px-4 text-gray-300 font-medium">
                                    <?= $part['is_featured'] ? '⭐️ Featured' : 'Standard' ?>
                                </td>
                                <td class="py-3 px-4 text-xs">
                                    <span class="inline-block px-2 py-0.5 rounded font-semibold uppercase tracking-wider <?= ($part['is_active']) ? 'bg-green-500/10 text-green-400 border border-green-500/20' : 'bg-red-500/10 text-red-400 border border-red-500/20' ?>">
                                        <?= $part['is_active'] ? 'Visible' : 'Hidden' ?>
                                    </span>
                                </td>
                                <td class="py-3 px-4 text-gray-400"><?= $part['sort_order'] ?></td>
                                <td class="py-3 px-4 text-right space-x-2">
                                    <a href="index.php?action=edit&id=<?= $part['id'] ?>" class="text-xs text-blue-400 hover:text-white bg-blue-500/10 border border-blue-500/20 hover:bg-blue-500 px-2.5 py-1 rounded transition-colors inline-block">
                                        <i class="fa-solid fa-pen-to-square"></i> Edit
                                    </a>
                                    <a href="index.php?action=delete&id=<?= $part['id'] ?>" onclick="return confirm('Are you sure you want to delete sponsor alliance for <?= htmlspecialchars($part['name']) ?>?')" class="text-xs text-red-400 hover:text-white bg-red-500/10 border border-red-500/20 hover:bg-red-500 px-2.5 py-1 rounded transition-colors inline-block">
                                        <i class="fa-solid fa-trash-can"></i> Delete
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
                    <input type="hidden" name="current_logo" value="<?= htmlspecialchars($partner_data['logo_url'] ?? '') ?>">
                <?php endif; ?>
                
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                    <!-- Text Details -->
                    <div class="md:col-span-2 space-y-5">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                            <div>
                                <label class="block text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">Partner / Sponsor Name *</label>
                                <input type="text" name="name" value="<?= htmlspecialchars($partner_data['name'] ?? '') ?>" required
                                    class="w-full px-4 py-2.5 bg-charcoal-900 border border-gray-700/50 rounded-lg text-white text-sm focus:outline-none focus:border-gold-500">
                            </div>
                            
                            <div>
                                <label class="block text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">Partner Web Address (URL)</label>
                                <input type="url" name="website" value="<?= htmlspecialchars($partner_data['website'] ?? '') ?>"
                                    class="w-full px-4 py-2.5 bg-charcoal-900 border border-gray-700/50 rounded-lg text-white text-sm focus:outline-none focus:border-gold-500"
                                    placeholder="https://">
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">Partnership Tier Category *</label>
                                <select name="category" required
                                    class="w-full px-4 py-2.5 bg-charcoal-900 border border-gray-700/50 rounded-lg text-white text-sm focus:outline-none focus:border-gold-500">
                                    <option value="Title Partner" <?= (($partner_data['category'] ?? '') === 'Title Partner') ? 'selected' : '' ?>>Title Partner</option>
                                    <option value="Gaming Partner" <?= (($partner_data['category'] ?? '') === 'Gaming Partner') ? 'selected' : '' ?>>Gaming Partner</option>
                                    <option value="Hardware Partner" <?= (($partner_data['category'] ?? '') === 'Hardware Partner') ? 'selected' : '' ?>>Hardware Partner</option>
                                    <option value="Media Partner" <?= (($partner_data['category'] ?? '') === 'Media Partner') ? 'selected' : '' ?>>Media Partner</option>
                                    <option value="Community Partner" <?= (($partner_data['category'] ?? '') === 'Community Partner') ? 'selected' : '' ?>>Community Partner</option>
                                    <option value="Technology Partner" <?= (($partner_data['category'] ?? '') === 'Technology Partner') ? 'selected' : '' ?>>Technology Partner</option>
                                </select>
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">Display Sort Priority</label>
                                <input type="number" name="sort_order" value="<?= htmlspecialchars($partner_data['sort_order'] ?? '0') ?>"
                                    class="w-full px-4 py-2.5 bg-charcoal-900 border border-gray-700/50 rounded-lg text-white text-sm focus:outline-none focus:border-gold-500">
                            </div>

                            <div class="sm:col-span-2 grid grid-cols-2 gap-4 pt-2">
                                <label class="flex items-center gap-2 cursor-pointer">
                                    <input type="checkbox" name="is_featured" value="1" <?= (!empty($partner_data['is_featured'])) ? 'checked' : '' ?>
                                        class="h-4 w-4 rounded border-gray-700 bg-charcoal-900 text-gold-500 focus:ring-0">
                                    <span class="text-xs font-semibold text-gray-300 uppercase tracking-wider">Is Featured Partner (Large Card)</span>
                                </label>

                                <label class="flex items-center gap-2 cursor-pointer">
                                    <input type="checkbox" name="is_active" value="1" <?= ($action === 'create' || !empty($partner_data['is_active'])) ? 'checked' : '' ?>
                                        class="h-4 w-4 rounded border-gray-700 bg-charcoal-900 text-gold-500 focus:ring-0">
                                    <span class="text-xs font-semibold text-gray-300 uppercase tracking-wider">Active Sponsor Visibility</span>
                                </label>
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">Partnership Description / Details</label>
                            <textarea name="description" rows="4"
                                class="w-full px-4 py-2.5 bg-charcoal-900 border border-gray-700/50 rounded-lg text-white text-sm focus:outline-none focus:border-gold-500"><?= htmlspecialchars($partner_data['description'] ?? '') ?></textarea>
                        </div>
                    </div>

                    <!-- Logo Upload Preview -->
                    <div class="space-y-5">
                        <div class="border border-gray-700/50 bg-charcoal-900 rounded-xl p-5 text-center flex flex-col items-center justify-center">
                            <span class="text-xs text-gray-400 font-semibold mb-3 uppercase tracking-wider">Partner Brand Logo</span>
                            
                            <div class="w-full h-36 bg-black border border-gold-500/20 rounded flex items-center justify-center overflow-hidden mb-4 relative group p-2">
                                <?php if ($action === 'edit' && !empty($partner_data['logo_url'])): ?>
                                    <img id="logo-preview" src="<?= BASE_URL . '/' . $partner_data['logo_url'] ?>" alt="" class="max-h-full max-w-full object-contain">
                                <?php else: ?>
                                    <div id="logo-placeholder" class="text-center text-gray-600">
                                        <i class="fa-solid fa-handshake-simple text-4xl"></i>
                                        <p class="text-[10px] mt-1.5">No Logo Chosen</p>
                                    </div>
                                    <img id="logo-preview" src="" alt="" class="max-h-full max-w-full object-contain hidden">
                                <?php endif; ?>
                            </div>

                            <input type="file" name="partner_logo" id="partner_logo" accept=".webp, .png, .jpg, .jpeg" onchange="previewImage(this)"
                                class="w-full bg-charcoal-800 border border-gray-700/50 rounded-lg text-xs text-gray-400 file:py-1.5 file:px-3 file:border-0 file:rounded-l-lg file:bg-gold-500 file:text-black file:font-semibold hover:file:bg-gold-400 cursor-pointer">
                            <p class="text-[9px] text-gray-500 mt-2">WebP, PNG, JPG (Max 20MB). Auto compressed.</p>
                        </div>
                    </div>
                </div>

                <div class="border-t border-gray-700/50 pt-5 flex justify-end gap-3">
                    <a href="index.php" class="bg-charcoal-700 border border-gray-700 text-white text-xs font-semibold py-2.5 px-5 rounded-lg hover:bg-charcoal-600 transition-colors">
                        Cancel
                    </a>
                    <button type="submit" class="bg-gold-500 hover:bg-gold-400 text-black text-xs font-bold py-2.5 px-6 rounded-lg shadow-md transition-colors flex items-center gap-2">
                        <i class="fa-solid fa-circle-check"></i>
                        <span>Save Sponsor Alliance</span>
                    </button>
                </div>
            </form>
        </div>
    <?php endif; ?>
</div>

<script>
function previewImage(input) {
    const preview = document.getElementById('logo-preview');
    const placeholder = document.getElementById('logo-placeholder');
    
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
require_once __DIR__ . '/../includes/footer.php';
?>
