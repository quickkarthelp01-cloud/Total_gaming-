<?php
// admin/staff/index.php – Fleet Staff CRUD Manager

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../api/upload.php';

// Enforce permission
require_permission('manage_rosters');

$db = db();
$success_msg = '';
$error_msg = '';

$action = $_GET['action'] ?? 'list';
$id = intval($_GET['id'] ?? 0);

// Helper function to create URL slugs
if (!function_exists('slugify')) {
    function slugify(string $text): string {
        $text = preg_replace('~[^\pL\d]+~u', '-', $text);
        $text = iconv('utf-8', 'us-ascii//TRANSLIT', $text);
        $text = preg_replace('~[^-\w]+~', '', $text);
        $text = trim($text, '-');
        $text = preg_replace('~-+~', '-', $text);
        $text = strtolower($text);
        return empty($text) ? 'n-a' : $text;
    }
}

// Handle Delete Action
if ($action === 'delete' && $id > 0) {
    try {
        $stmt = $db->prepare("SELECT real_name as name, profile_image as image_url FROM members WHERE id = ? AND category = 'Command Center'");
        $stmt->execute([$id]);
        $staff = $stmt->fetch();
        
        if ($staff) {
            $name = $staff['name'];
            delete_uploaded_file($staff['image_url']);
            
            $del_stmt = $db->prepare("DELETE FROM members WHERE id = ? AND category = 'Command Center'");
            $del_stmt->execute([$id]);
            
            log_activity('Delete Staff', "Deleted staff member entry: $name");
            $_SESSION['flash_success'] = "Staff member '$name' deleted successfully.";
        }
    } catch (PDOException $e) {
        $_SESSION['flash_error'] = "Error deleting staff member: " . $e->getMessage();
    }
    header("Location: index.php");
    exit;
}

// Handle Form Submission (Create / Edit)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($action === 'create' || $action === 'edit')) {
    $name = trim($_POST['name'] ?? '');
    $game_tag = trim($_POST['game_tag'] ?? '');
    $role = trim($_POST['role'] ?? '');
    $type = $_POST['type'] ?? 'Other';
    $bio = trim($_POST['bio'] ?? '');
    $social_twitter = trim($_POST['social_twitter'] ?? '');
    $social_instagram = trim($_POST['social_instagram'] ?? '');
    $sort_order = intval($_POST['sort_order'] ?? 0);
    
    if (empty($name) || empty($role)) {
        $error_msg = "Name and Role are required fields.";
    } else {
        try {
            $image_url = $_POST['current_image'] ?? '';
            
            // Handle file upload
            if (isset($_FILES['staff_image']) && $_FILES['staff_image']['error'] === UPLOAD_ERR_OK) {
                if (!empty($image_url)) {
                    delete_uploaded_file($image_url);
                }
                
                $upload_res = handle_file_upload($_FILES['staff_image'], 'staff', true);
                if ($upload_res['success']) {
                    $image_url = $upload_res['file_url'];
                } else {
                    throw new Exception("Image upload failed: " . $upload_res['error']);
                }
            }
            
            // Generate slug
            $slug_source = !empty($game_tag) ? $game_tag : $name;
            $slug = slugify($slug_source);
            
            // Check unique slug
            $slug_stmt = $db->prepare("SELECT COUNT(*) FROM members WHERE slug = ? AND id != ?");
            $slug_stmt->execute([$slug, $id]);
            if ($slug_stmt->fetchColumn() > 0) {
                throw new Exception("A staff member with the slug '" . htmlspecialchars($slug) . "' already exists.");
            }
            
            $socials = [
                'youtube' => '',
                'instagram' => $social_instagram,
                'twitter' => $social_twitter,
                'facebook' => '',
                'discord' => ''
            ];
            $social_links_json = json_encode($socials);
            
            if ($action === 'create') {
                $stmt = $db->prepare("
                    INSERT INTO members (category, member_type, staff_role, game_title_id, game_title, ign, real_name, role, experience, biography, profile_image, sort_order, slug, social_links, status)
                    VALUES ('Command Center', 'Staff', ?, NULL, NULL, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Active')
                ");
                $stmt->execute([$type, $game_tag, $name, $role, $type, $bio, $image_url, $sort_order, $slug, $social_links_json]);
                
                log_activity('Create Staff', "Added staff member: $name ($role)");
                $_SESSION['flash_success'] = "Staff member '$name' added successfully.";
            } else {
                $stmt = $db->prepare("
                    UPDATE members SET 
                        ign = ?, real_name = ?, role = ?, experience = ?, staff_role = ?, biography = ?, profile_image = ?, 
                        sort_order = ?, slug = ?, social_links = ?, member_type = 'Staff', game_title_id = NULL, game_title = NULL
                    WHERE id = ? AND category = 'Command Center'
                ");
                $stmt->execute([$game_tag, $name, $role, $type, $type, $bio, $image_url, $sort_order, $slug, $social_links_json, $id]);
                
                log_activity('Update Staff', "Updated staff member: $name");
                $_SESSION['flash_success'] = "Staff member '$name' details updated.";
            }
            header("Location: index.php");
            exit;
            
        } catch (Exception $e) {
            $error_msg = $e->getMessage();
        }
    }
}

// Flash messages
if (isset($_SESSION['flash_success'])) {
    $success_msg = $_SESSION['flash_success'];
    unset($_SESSION['flash_success']);
}
if (isset($_SESSION['flash_error'])) {
    $error_msg = $_SESSION['flash_error'];
    unset($_SESSION['flash_error']);
}

// Fetch edit data
$staff_data = null;
if ($action === 'edit' && $id > 0) {
    $stmt = $db->prepare("SELECT * FROM members WHERE id = ? AND category = 'Command Center'");
    $stmt->execute([$id]);
    $staff_data = $stmt->fetch();
    if ($staff_data) {
        $staff_data['name'] = $staff_data['real_name'];
        $staff_data['game_tag'] = $staff_data['ign'];
        $staff_data['image_url'] = $staff_data['profile_image'];
        $staff_data['bio'] = $staff_data['biography'];
        $staff_data['type'] = $staff_data['experience'] ?? 'Other';
        
        $socials = json_decode($staff_data['social_links'] ?? '{}', true);
        $staff_data['social_twitter'] = $socials['twitter'] ?? '';
        $staff_data['social_instagram'] = $socials['instagram'] ?? '';
    } else {
        $error_msg = "Staff member record not found.";
        $action = 'list';
    }
}

// Fetch all staff members
$staff_members = [];
if ($action === 'list') {
    $stmt = $db->query("SELECT *, real_name as name, ign as game_tag, profile_image as image_url, experience as type FROM members WHERE category = 'Command Center' ORDER BY sort_order, real_name ASC");
    $staff_members = $stmt->fetchAll();
}
require_once __DIR__ . '/../includes/header.php';
?>

<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-3xl font-heading text-white tracking-wider">
                <?php if ($action === 'create'): ?>ADD STAFF MEMBER
                <?php elseif ($action === 'edit'): ?>EDIT STAFF MEMBER DETAILS
                <?php else: ?>FLEET STAFF / OFFICERS
                <?php endif; ?>
            </h1>
            <p class="text-xs text-gray-400">Manage founders, managers, coaches, and structural staff members.</p>
        </div>
        <?php if ($action === 'list'): ?>
            <a href="index.php?action=create" class="bg-gold-500 hover:bg-gold-400 text-black font-semibold text-xs py-2.5 px-4 rounded-lg flex items-center gap-2 transition-colors">
                <i class="fa-solid fa-plus"></i> ADD STAFF
            </a>
        <?php else: ?>
            <a href="index.php" class="bg-charcoal-800 border border-gray-700 hover:bg-charcoal-700 text-white text-xs py-2.5 px-4 rounded-lg flex items-center gap-2 transition-colors">
                <i class="fa-solid fa-arrow-left"></i> BACK TO STAFF
            </a>
        <?php endif; ?>
    </div>

    <!-- Feedback Alerts -->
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
                            <th>Avatar</th>
                            <th>Full Name</th>
                            <th>Game Tag</th>
                            <th>Role Title</th>
                            <th>Type Badge</th>
                            <th>Sort Order</th>
                            <th class="text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($staff_members as $s): ?>
                            <tr>
                                <td class="py-3 px-4">
                                    <div class="h-10 w-10 bg-charcoal-900 border border-gold-500/20 rounded-full flex items-center justify-center overflow-hidden">
                                        <?php if (!empty($s['image_url'])): ?>
                                            <img src="<?= BASE_URL . '/' . $s['image_url'] ?>" alt="" class="h-full w-full object-cover">
                                        <?php else: ?>
                                            <span class="text-xs text-gold-500 font-bold"><?= substr($s['name'], 0, 2) ?></span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td class="py-3 px-4 font-bold text-white"><?= htmlspecialchars($s['name']) ?></td>
                                <td class="py-3 px-4 text-gray-300"><?= htmlspecialchars($s['game_tag'] ?? '') ?></td>
                                <td class="py-3 px-4 text-gray-400 text-sm"><span class="bg-charcoal-700 px-2 py-0.5 rounded text-xs text-gold-400 font-medium"><?= htmlspecialchars($s['role']) ?></span></td>
                                <td class="py-3 px-4 text-gray-300">
                                    <span class="inline-block px-2 py-0.5 text-xs rounded bg-charcoal-900 border border-gray-700/50 text-gray-300">
                                        <?= htmlspecialchars($s['type']) ?>
                                    </span>
                                </td>
                                <td class="py-3 px-4 text-gray-400"><?= $s['sort_order'] ?></td>
                                <td class="py-3 px-4 text-right space-x-2">
                                    <a href="index.php?action=edit&id=<?= $s['id'] ?>" class="text-xs text-blue-400 hover:text-white bg-blue-500/10 border border-blue-500/20 hover:bg-blue-500 px-2.5 py-1 rounded transition-colors inline-block">
                                        <i class="fa-solid fa-pen-to-square"></i> Edit
                                    </a>
                                    <a href="index.php?action=delete&id=<?= $s['id'] ?>" onclick="return confirm('Are you sure you want to delete staff member <?= htmlspecialchars($s['name']) ?>? This action is irreversible.')" class="text-xs text-red-400 hover:text-white bg-red-500/10 border border-red-500/20 hover:bg-red-500 px-2.5 py-1 rounded transition-colors inline-block">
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
                    <input type="hidden" name="current_image" value="<?= htmlspecialchars($staff_data['image_url'] ?? '') ?>">
                <?php endif; ?>
                
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                    <!-- Text fields -->
                    <div class="md:col-span-2 space-y-5">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                            <div>
                                <label class="block text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">Full Name *</label>
                                <input type="text" name="name" value="<?= htmlspecialchars($staff_data['name'] ?? '') ?>" required
                                    class="w-full px-4 py-2.5 bg-charcoal-900 border border-gray-700/50 rounded-lg text-white text-sm focus:outline-none focus:border-gold-500">
                            </div>
                            
                            <div>
                                <label class="block text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">Game Tag (if applicable)</label>
                                <input type="text" name="game_tag" value="<?= htmlspecialchars($staff_data['game_tag'] ?? '') ?>"
                                    class="w-full px-4 py-2.5 bg-charcoal-900 border border-gray-700/50 rounded-lg text-white text-sm focus:outline-none focus:border-gold-500">
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">Role Title (e.g. Manager) *</label>
                                <input type="text" name="role" value="<?= htmlspecialchars($staff_data['role'] ?? '') ?>" required
                                    class="w-full px-4 py-2.5 bg-charcoal-900 border border-gray-700/50 rounded-lg text-white text-sm focus:outline-none focus:border-gold-500"
                                    placeholder="e.g. Co-Founder">
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">Staff Type *</label>
                                <select name="type" required
                                    class="w-full px-4 py-2.5 bg-charcoal-900 border border-gray-700/50 rounded-lg text-white text-sm focus:outline-none focus:border-gold-500">
                                    <option value="Founder" <?= (($staff_data['type'] ?? '') === 'Founder') ? 'selected' : '' ?>>Founder / Owner</option>
                                    <option value="Manager" <?= (($staff_data['type'] ?? '') === 'Manager') ? 'selected' : '' ?>>Manager</option>
                                    <option value="Coach" <?= (($staff_data['type'] ?? '') === 'Coach') ? 'selected' : '' ?>>Coach</option>
                                    <option value="Analyst" <?= (($staff_data['type'] ?? '') === 'Analyst') ? 'selected' : '' ?>>Analyst</option>
                                    <option value="Designer" <?= (($staff_data['type'] ?? '') === 'Designer') ? 'selected' : '' ?>>Graphic Designer</option>
                                    <option value="Editor" <?= (($staff_data['type'] ?? '') === 'Editor') ? 'selected' : '' ?>>Video Editor</option>
                                    <option value="Community" <?= (($staff_data['type'] ?? '') === 'Community') ? 'selected' : '' ?>>Community Manager</option>
                                    <option value="Social" <?= (($staff_data['type'] ?? '') === 'Social') ? 'selected' : '' ?>>Social Media Manager</option>
                                    <option value="Other" <?= (($staff_data['type'] ?? '') === 'Other') ? 'selected' : '' ?>>Other Roles</option>
                                </select>
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">Display Sort Priority</label>
                                <input type="number" name="sort_order" value="<?= htmlspecialchars($staff_data['sort_order'] ?? '0') ?>"
                                    class="w-full px-4 py-2.5 bg-charcoal-900 border border-gray-700/50 rounded-lg text-white text-sm focus:outline-none focus:border-gold-500">
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">Short Biography</label>
                            <textarea name="bio" rows="4"
                                class="w-full px-4 py-2.5 bg-charcoal-900 border border-gray-700/50 rounded-lg text-white text-sm focus:outline-none focus:border-gold-500"><?= htmlspecialchars($staff_data['bio'] ?? '') ?></textarea>
                        </div>

                        <!-- Socials -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                            <div>
                                <label class="block text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2"><i class="fab fa-twitter text-blue-400 mr-1"></i> Twitter Profile URL</label>
                                <input type="url" name="social_twitter" value="<?= htmlspecialchars($staff_data['social_twitter'] ?? '') ?>"
                                    class="w-full px-4 py-2.5 bg-charcoal-900 border border-gray-700/50 rounded-lg text-white text-sm focus:outline-none focus:border-gold-500">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2"><i class="fab fa-instagram text-pink-500 mr-1"></i> Instagram Profile URL</label>
                                <input type="url" name="social_instagram" value="<?= htmlspecialchars($staff_data['social_instagram'] ?? '') ?>"
                                    class="w-full px-4 py-2.5 bg-charcoal-900 border border-gray-700/50 rounded-lg text-white text-sm focus:outline-none focus:border-gold-500">
                            </div>
                        </div>
                    </div>

                    <!-- Image Upload -->
                    <div class="space-y-5">
                        <div class="border border-gray-700/50 bg-charcoal-900 rounded-xl p-5 text-center flex flex-col items-center justify-center">
                            <span class="text-xs text-gray-400 font-semibold mb-3 uppercase tracking-wider">Staff Photo</span>
                            
                            <div class="h-48 w-48 bg-black border border-gold-500/20 rounded-xl flex items-center justify-center overflow-hidden mb-4 relative group">
                                <?php if ($action === 'edit' && !empty($staff_data['image_url'])): ?>
                                    <img id="staff-preview" src="<?= BASE_URL . '/' . $staff_data['image_url'] ?>" alt="" class="h-full w-full object-cover">
                                <?php else: ?>
                                    <div id="staff-placeholder" class="text-center text-gray-600">
                                        <i class="fa-solid fa-user-gear text-5xl"></i>
                                        <p class="text-[10px] mt-1.5">No Photo Uploaded</p>
                                    </div>
                                    <img id="staff-preview" src="" alt="" class="h-full w-full object-cover hidden">
                                <?php endif; ?>
                            </div>

                            <input type="file" name="staff_image" id="staff_image" accept=".webp, .png, .jpg, .jpeg" onchange="previewImage(this)"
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
                        <span>Save Staff Record</span>
                    </button>
                </div>
            </form>
        </div>
    <?php endif; ?>
</div>

<script>
function previewImage(input) {
    const preview = document.getElementById('staff-preview');
    const placeholder = document.getElementById('staff-placeholder');
    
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
