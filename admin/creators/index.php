<?php
// admin/creators/index.php – Content Creators CRUD Manager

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
        $stmt = $db->prepare("SELECT real_name as name, profile_image as image_url FROM members WHERE id = ? AND category = 'Content Crew'");
        $stmt->execute([$id]);
        $creator = $stmt->fetch();
        
        if ($creator) {
            $name = $creator['name'];
            delete_uploaded_file($creator['image_url']);
            
            $del_stmt = $db->prepare("DELETE FROM members WHERE id = ? AND category = 'Content Crew'");
            $del_stmt->execute([$id]);
            
            log_activity('Delete Creator', "Deleted creator entry: $name");
            $_SESSION['flash_success'] = "Creator '$name' deleted successfully.";
        }
    } catch (PDOException $e) {
        $_SESSION['flash_error'] = "Error deleting creator: " . $e->getMessage();
    }
    header("Location: index.php");
    exit;
}

// Handle Form Submission (Create / Edit)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($action === 'create' || $action === 'edit')) {
    $name = trim($_POST['name'] ?? '');
    $game_tag = trim($_POST['game_tag'] ?? '');
    $role = trim($_POST['role'] ?? 'Content Creator');
    $speciality = trim($_POST['speciality'] ?? '');
    $bio = trim($_POST['bio'] ?? '');
    $youtube_url = trim($_POST['youtube_url'] ?? '');
    $instagram_url = trim($_POST['instagram_url'] ?? '');
    $twitter_url = trim($_POST['twitter_url'] ?? '');
    $subscribers = trim($_POST['subscribers'] ?? '');
    $sort_order = intval($_POST['sort_order'] ?? 0);
    $game_title_id = intval($_POST['game_title_id'] ?? 0);
    
    if (empty($name)) {
        $error_msg = "Name is a required field.";
    } elseif ($game_title_id <= 0) {
        $error_msg = "Please select a Game Title.";
    } else {
        try {
            // Fetch game title name
            $gt_stmt = $db->prepare("SELECT name FROM game_titles WHERE id = ?");
            $gt_stmt->execute([$game_title_id]);
            $game_title_name = $gt_stmt->fetchColumn() ?: null;
            if (!$game_title_name) {
                throw new Exception("Invalid game title selected.");
            }

            $image_url = $_POST['current_image'] ?? '';
            
            // Handle image upload
            if (isset($_FILES['creator_image']) && $_FILES['creator_image']['error'] === UPLOAD_ERR_OK) {
                if (!empty($image_url)) {
                    delete_uploaded_file($image_url);
                }
                
                $upload_res = handle_file_upload($_FILES['creator_image'], 'creators', true);
                if ($upload_res['success']) {
                    $image_url = $upload_res['file_url'];
                } else {
                    throw new Exception("Image upload failed: " . $upload_res['error']);
                }
            }
            
            // Generate slug
            $slug_source = !empty($game_tag) ? $game_tag : $name;
            $slug = slugify($slug_source);
            
            // Check unique Game Tag (IGN) if provided
            if (!empty($game_tag)) {
                $ign_stmt = $db->prepare("SELECT COUNT(*) FROM members WHERE ign = ? AND id != ?");
                $ign_stmt->execute([$game_tag, $id]);
                if ($ign_stmt->fetchColumn() > 0) {
                    throw new Exception("A crew member with the Game Tag/Handle '" . htmlspecialchars($game_tag) . "' already exists.");
                }
            }

            // Check unique slug
            $slug_stmt = $db->prepare("SELECT COUNT(*) FROM members WHERE slug = ? AND id != ?");
            $slug_stmt->execute([$slug, $id]);
            if ($slug_stmt->fetchColumn() > 0) {
                throw new Exception("A crew member with the slug '" . htmlspecialchars($slug) . "' already exists.");
            }
            
            $socials = [
                'youtube' => $youtube_url,
                'instagram' => $instagram_url,
                'twitter' => $twitter_url,
                'facebook' => '',
                'discord' => ''
            ];
            $social_links_json = json_encode($socials);
            
            if ($action === 'create') {
                $stmt = $db->prepare("
                    INSERT INTO members (category, member_type, game_title_id, game_title, staff_role, ign, real_name, role, description, biography, profile_image, experience, sort_order, slug, social_links, status)
                    VALUES ('Content Crew', 'Creator', ?, ?, NULL, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Active')
                ");
                $stmt->execute([$game_title_id, $game_title_name, $game_tag, $name, $role, $speciality, $bio, $image_url, $subscribers, $sort_order, $slug, $social_links_json]);
                
                log_activity('Create Creator', "Added content creator: $name");
                $_SESSION['flash_success'] = "Creator '$name' added successfully.";
            } else {
                $stmt = $db->prepare("
                    UPDATE members SET 
                        ign = ?, real_name = ?, role = ?, description = ?, biography = ?, profile_image = ?, 
                        experience = ?, sort_order = ?, slug = ?, social_links = ?, game_title_id = ?, game_title = ?,
                        member_type = 'Creator', staff_role = NULL
                    WHERE id = ? AND category = 'Content Crew'
                ");
                $stmt->execute([$game_tag, $name, $role, $speciality, $bio, $image_url, $subscribers, $sort_order, $slug, $social_links_json, $game_title_id, $game_title_name, $id]);
                
                log_activity('Update Creator', "Updated creator details: $name");
                $_SESSION['flash_success'] = "Creator '$name' details updated.";
            }
            header("Location: index.php");
            exit;
            
        } catch (Exception $e) {
            $error_msg = $e->getMessage();
        }
    }
}

// Flash notifications
if (isset($_SESSION['flash_success'])) {
    $success_msg = $_SESSION['flash_success'];
    unset($_SESSION['flash_success']);
}
if (isset($_SESSION['flash_error'])) {
    $error_msg = $_SESSION['flash_error'];
    unset($_SESSION['flash_error']);
}

// Fetch edit details
$creator_data = null;
if ($action === 'edit' && $id > 0) {
    $stmt = $db->prepare("SELECT * FROM members WHERE id = ? AND category = 'Content Crew'");
    $stmt->execute([$id]);
    $creator_data = $stmt->fetch();
    if ($creator_data) {
        $creator_data['name'] = $creator_data['real_name'];
        $creator_data['game_tag'] = $creator_data['ign'];
        $creator_data['image_url'] = $creator_data['profile_image'];
        $creator_data['bio'] = $creator_data['biography'];
        $creator_data['speciality'] = $creator_data['description'];
        $creator_data['subscribers'] = $creator_data['experience'];
        
        $socials = json_decode($creator_data['social_links'] ?? '{}', true);
        $creator_data['youtube_url'] = $socials['youtube'] ?? '';
        $creator_data['instagram_url'] = $socials['instagram'] ?? '';
        $creator_data['twitter_url'] = $socials['twitter'] ?? '';
    } else {
        $error_msg = "Creator record not found.";
        $action = 'list';
    }
}

// Fetch game titles for assignment dropdown
$game_titles = $db->query("SELECT * FROM game_titles WHERE status = 'Enabled' ORDER BY name ASC")->fetchAll();

// Fetch all creators
$creators = [];
if ($action === 'list') {
    $stmt = $db->query("SELECT *, real_name as name, ign as game_tag, profile_image as image_url, experience as subscribers, description as speciality FROM members WHERE category = 'Content Crew' ORDER BY sort_order, real_name ASC");
    $creators = $stmt->fetchAll();
}
require_once __DIR__ . '/../includes/header.php';
?>

<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-3xl font-heading text-white tracking-wider">
                <?php if ($action === 'create'): ?>ADD CONTENT CREATOR
                <?php elseif ($action === 'edit'): ?>EDIT CREATOR DETAILS
                <?php else: ?>CONTENT CREATORS
                <?php endif; ?>
            </h1>
            <p class="text-xs text-gray-400">Manage official streaming crew, influencers, and channel reach credentials.</p>
        </div>
        <?php if ($action === 'list'): ?>
            <a href="index.php?action=create" class="bg-gold-500 hover:bg-gold-400 text-black font-semibold text-xs py-2.5 px-4 rounded-lg flex items-center gap-2 transition-colors">
                <i class="fa-solid fa-plus"></i> ADD CREATOR
            </a>
        <?php else: ?>
            <a href="index.php" class="bg-charcoal-800 border border-gray-700 hover:bg-charcoal-700 text-white text-xs py-2.5 px-4 rounded-lg flex items-center gap-2 transition-colors">
                <i class="fa-solid fa-arrow-left"></i> BACK TO CREATORS
            </a>
        <?php endif; ?>
    </div>

    <!-- Alerts -->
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
                            <th>Creator Name</th>
                            <th>Game Tag</th>
                            <th>Game Title</th>
                            <th>Subscribers</th>
                            <th>Speciality</th>
                            <th>Sort Order</th>
                            <th class="text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($creators as $c): ?>
                            <tr>
                                <td class="py-3 px-4">
                                    <div class="h-10 w-10 bg-charcoal-900 border border-gold-500/20 rounded-full flex items-center justify-center overflow-hidden">
                                        <?php if (!empty($c['image_url'])): ?>
                                            <img src="<?= BASE_URL . '/' . $c['image_url'] ?>" alt="" class="h-full w-full object-cover">
                                        <?php else: ?>
                                            <span class="text-xs text-gold-500 font-bold"><?= substr($c['name'], 0, 2) ?></span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td class="py-3 px-4 font-bold text-white"><?= htmlspecialchars($c['name']) ?></td>
                                <td class="py-3 px-4 text-gray-300"><?= htmlspecialchars($c['game_tag'] ?? '') ?></td>
                                <td class="py-3 px-4 text-gray-300 font-semibold"><?= htmlspecialchars($c['game_title'] ?? 'Unassigned') ?></td>
                                <td class="py-3 px-4 font-semibold text-gold-500"><?= htmlspecialchars($c['subscribers'] ?? '0') ?></td>
                                <td class="py-3 px-4 text-gray-400 text-sm"><?= htmlspecialchars($c['speciality'] ?? '') ?></td>
                                <td class="py-3 px-4 text-gray-400"><?= $c['sort_order'] ?></td>
                                <td class="py-3 px-4 text-right space-x-2">
                                    <a href="index.php?action=edit&id=<?= $c['id'] ?>" class="text-xs text-blue-400 hover:text-white bg-blue-500/10 border border-blue-500/20 hover:bg-blue-500 px-2.5 py-1 rounded transition-colors inline-block">
                                        <i class="fa-solid fa-pen-to-square"></i> Edit
                                    </a>
                                    <a href="index.php?action=delete&id=<?= $c['id'] ?>" onclick="return confirm('Are you sure you want to delete content creator <?= htmlspecialchars($c['name']) ?>? This action is irreversible.')" class="text-xs text-red-400 hover:text-white bg-red-500/10 border border-red-500/20 hover:bg-red-500 px-2.5 py-1 rounded transition-colors inline-block">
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
                    <input type="hidden" name="current_image" value="<?= htmlspecialchars($creator_data['image_url'] ?? '') ?>">
                <?php endif; ?>
                
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                    <!-- Text Inputs -->
                    <div class="md:col-span-2 space-y-5">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                            <div>
                                <label class="block text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">Creator Name *</label>
                                <input type="text" name="name" value="<?= htmlspecialchars($creator_data['name'] ?? '') ?>" required
                                    class="w-full px-4 py-2.5 bg-charcoal-900 border border-gray-700/50 rounded-lg text-white text-sm focus:outline-none focus:border-gold-500">
                            </div>
                            
                            <div>
                                <label class="block text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">Game Tag / Handle</label>
                                <input type="text" name="game_tag" value="<?= htmlspecialchars($creator_data['game_tag'] ?? '') ?>"
                                    class="w-full px-4 py-2.5 bg-charcoal-900 border border-gray-700/50 rounded-lg text-white text-sm focus:outline-none focus:border-gold-500">
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">Role Label</label>
                                <input type="text" name="role" value="<?= htmlspecialchars($creator_data['role'] ?? 'Content Creator') ?>"
                                    class="w-full px-4 py-2.5 bg-charcoal-900 border border-gray-700/50 rounded-lg text-white text-sm focus:outline-none focus:border-gold-500">
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">Subscriber Count (e.g. 5M+)</label>
                                <input type="text" name="subscribers" value="<?= htmlspecialchars($creator_data['subscribers'] ?? '') ?>"
                                    class="w-full px-4 py-2.5 bg-charcoal-900 border border-gray-700/50 rounded-lg text-white text-sm focus:outline-none focus:border-gold-500"
                                    placeholder="e.g. 10M+">
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">Speciality / Focus (Comma-separated)</label>
                                <input type="text" name="speciality" value="<?= htmlspecialchars($creator_data['speciality'] ?? '') ?>"
                                    class="w-full px-4 py-2.5 bg-charcoal-900 border border-gray-700/50 rounded-lg text-white text-sm focus:outline-none focus:border-gold-500"
                                    placeholder="e.g. Vlogging, Free Fire Live Streams">
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">Display Sort Priority</label>
                                <input type="number" name="sort_order" value="<?= htmlspecialchars($creator_data['sort_order'] ?? '0') ?>"
                                    class="w-full px-4 py-2.5 bg-charcoal-900 border border-gray-700/50 rounded-lg text-white text-sm focus:outline-none focus:border-gold-500">
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">Game Title Assignment *</label>
                                <select name="game_title_id" required
                                    class="w-full px-4 py-2.5 bg-charcoal-900 border border-gray-700/50 rounded-lg text-white text-sm focus:outline-none focus:border-gold-500">
                                    <option value="">-- Select Game Title --</option>
                                    <?php foreach ($game_titles as $gt): ?>
                                        <option value="<?= $gt['id'] ?>" <?= (($creator_data['game_title_id'] ?? '') == $gt['id']) ? 'selected' : '' ?>><?= htmlspecialchars($gt['name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">Biography</label>
                            <textarea name="bio" rows="4"
                                class="w-full px-4 py-2.5 bg-charcoal-900 border border-gray-700/50 rounded-lg text-white text-sm focus:outline-none focus:border-gold-500"><?= htmlspecialchars($creator_data['bio'] ?? '') ?></textarea>
                        </div>

                        <!-- Socials -->
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-5">
                            <div>
                                <label class="block text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2"><i class="fab fa-youtube text-red-500 mr-1"></i> YouTube URL</label>
                                <input type="url" name="youtube_url" value="<?= htmlspecialchars($creator_data['youtube_url'] ?? '') ?>"
                                    class="w-full px-4 py-2.5 bg-charcoal-900 border border-gray-700/50 rounded-lg text-white text-sm focus:outline-none focus:border-gold-500">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2"><i class="fab fa-instagram text-pink-500 mr-1"></i> Instagram URL</label>
                                <input type="url" name="instagram_url" value="<?= htmlspecialchars($creator_data['instagram_url'] ?? '') ?>"
                                    class="w-full px-4 py-2.5 bg-charcoal-900 border border-gray-700/50 rounded-lg text-white text-sm focus:outline-none focus:border-gold-500">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2"><i class="fab fa-twitter text-blue-400 mr-1"></i> Twitter URL</label>
                                <input type="url" name="twitter_url" value="<?= htmlspecialchars($creator_data['twitter_url'] ?? '') ?>"
                                    class="w-full px-4 py-2.5 bg-charcoal-900 border border-gray-700/50 rounded-lg text-white text-sm focus:outline-none focus:border-gold-500">
                            </div>
                        </div>
                    </div>

                    <!-- Image Upload Preview -->
                    <div class="space-y-5">
                        <div class="border border-gray-700/50 bg-charcoal-900 rounded-xl p-5 text-center flex flex-col items-center justify-center">
                            <span class="text-xs text-gray-400 font-semibold mb-3 uppercase tracking-wider">Creator Banner/Avatar</span>
                            
                            <div class="h-48 w-48 bg-black border border-gold-500/20 rounded-xl flex items-center justify-center overflow-hidden mb-4 relative group">
                                <?php if ($action === 'edit' && !empty($creator_data['image_url'])): ?>
                                    <img id="creator-preview" src="<?= BASE_URL . '/' . $creator_data['image_url'] ?>" alt="" class="h-full w-full object-cover">
                                <?php else: ?>
                                    <div id="creator-placeholder" class="text-center text-gray-600">
                                        <i class="fa-solid fa-clapperboard text-5xl"></i>
                                        <p class="text-[10px] mt-1.5">No Banner Uploaded</p>
                                    </div>
                                    <img id="creator-preview" src="" alt="" class="h-full w-full object-cover hidden">
                                <?php endif; ?>
                            </div>

                            <input type="file" name="creator_image" id="creator_image" accept=".webp, .png, .jpg, .jpeg" onchange="previewImage(this)"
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
                        <span>Save Creator Record</span>
                    </button>
                </div>
            </form>
        </div>
    <?php endif; ?>
</div>

<script>
function previewImage(input) {
    const preview = document.getElementById('creator-preview');
    const placeholder = document.getElementById('creator-placeholder');
    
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
