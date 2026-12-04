<?php
// admin/game_titles/index.php – Game Titles Management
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
function slugify(string $text): string {
    $text = preg_replace('~[^\pL\d]+~u', '-', $text);
    $text = iconv('utf-8', 'us-ascii//TRANSLIT', $text);
    $text = preg_replace('~[^-\w]+~', '', $text);
    $text = trim($text, '-');
    $text = preg_replace('~-+~', '-', $text);
    $text = strtolower($text);
    return empty($text) ? 'n-a' : $text;
}

// --- ACTION HANDLERS ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($action === 'create' || $action === 'edit')) {
    $name = trim($_POST['name'] ?? '');
    $slug = trim($_POST['slug'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $status = $_POST['status'] ?? 'Enabled';

    if (empty($name)) {
        $error_msg = "Game Name is required.";
    } else {
        try {
            // Check unique name
            $name_check = $db->prepare("SELECT COUNT(*) FROM game_titles WHERE name = ? AND id != ?");
            $name_check->execute([$name, $id]);
            if ($name_check->fetchColumn() > 0) {
                throw new Exception("A game title with the name '" . htmlspecialchars($name) . "' already exists.");
            }

            if (empty($slug)) {
                $slug = slugify($name);
            } else {
                $slug = slugify($slug);
            }

            // Check slug uniqueness
            $slug_check = $db->prepare("SELECT COUNT(*) FROM game_titles WHERE slug = ? AND id != ?");
            $slug_check->execute([$slug, $id]);
            if ($slug_check->fetchColumn() > 0) {
                $slug .= '-' . time();
            }

            // Handle Icon Upload
            $icon_url = $_POST['current_icon'] ?? '';
            if (isset($_FILES['icon']) && $_FILES['icon']['error'] === UPLOAD_ERR_OK) {
                if (!empty($icon_url)) {
                    delete_uploaded_file($icon_url);
                }
                $upload_res = handle_file_upload($_FILES['icon'], 'games/icons', true);
                if ($upload_res['success']) {
                    $icon_url = $upload_res['file_url'];
                } else {
                    throw new Exception("Icon upload failed: " . $upload_res['error']);
                }
            }

            // Handle Banner Upload
            $banner_url = $_POST['current_banner'] ?? '';
            if (isset($_FILES['banner']) && $_FILES['banner']['error'] === UPLOAD_ERR_OK) {
                if (!empty($banner_url)) {
                    delete_uploaded_file($banner_url);
                }
                $upload_res = handle_file_upload($_FILES['banner'], 'games/banners', true);
                if ($upload_res['success']) {
                    $banner_url = $upload_res['file_url'];
                } else {
                    throw new Exception("Banner upload failed: " . $upload_res['error']);
                }
            }

            if ($action === 'create') {
                $stmt = $db->prepare("INSERT INTO game_titles (name, slug, icon, banner, description, status) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->execute([$name, $slug, $icon_url, $banner_url, $description, $status]);
                log_activity('Create Game Title', "Created game title: $name");
                $_SESSION['flash_success'] = "Game title added successfully.";
            } else {
                $stmt = $db->prepare("UPDATE game_titles SET name = ?, slug = ?, icon = ?, banner = ?, description = ?, status = ? WHERE id = ?");
                $stmt->execute([$name, $slug, $icon_url, $banner_url, $description, $status, $id]);
                log_activity('Update Game Title', "Updated game title details: $name");
                $_SESSION['flash_success'] = "Game title details updated.";
            }
            header("Location: index.php");
            exit;
        } catch (Exception $e) {
            $error_msg = $e->getMessage();
        }
    }
}

// Handle Delete
if ($action === 'delete' && $id > 0) {
    try {
        $stmt = $db->prepare("SELECT name, icon, banner FROM game_titles WHERE id = ?");
        $stmt->execute([$id]);
        $game = $stmt->fetch();
        if ($game) {
            if (!empty($game['icon'])) delete_uploaded_file($game['icon']);
            if (!empty($game['banner'])) delete_uploaded_file($game['banner']);

            $del_stmt = $db->prepare("DELETE FROM game_titles WHERE id = ?");
            $del_stmt->execute([$id]);
            log_activity('Delete Game Title', "Deleted game title: " . $game['name']);
            $_SESSION['flash_success'] = "Game title deleted successfully.";
        }
    } catch (PDOException $e) {
        $_SESSION['flash_error'] = "Error deleting game title: " . $e->getMessage();
    }
    header("Location: index.php");
    exit;
}

// Flash Notifications
if (isset($_SESSION['flash_success'])) {
    $success_msg = $_SESSION['flash_success'];
    unset($_SESSION['flash_success']);
}
if (isset($_SESSION['flash_error'])) {
    $error_msg = $_SESSION['flash_error'];
    unset($_SESSION['flash_error']);
}

// Fetch game data for editing
$game_data = null;
if ($action === 'edit' && $id > 0) {
    $stmt = $db->prepare("SELECT * FROM game_titles WHERE id = ?");
    $stmt->execute([$id]);
    $game_data = $stmt->fetch();
    if (!$game_data) {
        $error_msg = "Game title not found.";
        $action = 'list';
    }
}

// Fetch game titles list
$games_list = [];
if ($action === 'list') {
    $games_list = $db->query("SELECT * FROM game_titles ORDER BY id ASC")->fetchAll();
}

$page_title = 'Game Titles Manager – Total Gaming Esports';
include __DIR__ . '/../includes/header.php';
?>

<div class="p-6 sm:p-10 max-w-7xl mx-auto">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 mb-8">
        <div>
            <h1 class="text-3xl font-bold text-white tracking-wide font-bebas">Game Titles Manager</h1>
            <p class="text-sm text-gray-400">Configure esports divisions and titles displayed on the Roster page.</p>
        </div>
        <?php if ($action === 'list'): ?>
            <a href="index.php?action=create" class="bg-gold-500 hover:bg-yellow-500 text-black px-5 py-2.5 rounded-lg text-sm font-semibold flex items-center gap-2 transition-all shadow-lg shadow-gold-500/10">
                <i class="fa-solid fa-plus"></i> Add Game Title
            </a>
        <?php else: ?>
            <a href="index.php" class="bg-charcoal-800 hover:bg-charcoal-700 text-white px-5 py-2.5 rounded-lg text-sm font-semibold transition-all">
                Back to List
            </a>
        <?php endif; ?>
    </div>

    <!-- Alert Signals -->
    <?php if (!empty($success_msg)): ?>
        <div class="mb-6 px-4 py-3 bg-green-500/10 border border-green-500/30 rounded-lg text-green-400 text-sm font-medium flex items-center gap-3">
            <i class="fa-solid fa-circle-check text-base"></i> <?= htmlspecialchars($success_msg) ?>
        </div>
    <?php endif; ?>
    <?php if (!empty($error_msg)): ?>
        <div class="mb-6 px-4 py-3 bg-red-500/10 border border-red-500/30 rounded-lg text-red-400 text-sm font-medium flex items-center gap-3">
            <i class="fa-solid fa-triangle-exclamation text-base"></i> <?= htmlspecialchars($error_msg) ?>
        </div>
    <?php endif; ?>

    <!-- LIST MODE -->
    <?php if ($action === 'list'): ?>
        <div class="bg-charcoal-900 border border-gray-800/80 rounded-xl overflow-hidden shadow-2xl">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-gray-800 text-[11px] font-semibold text-gray-500 uppercase tracking-wider bg-charcoal-950">
                            <th class="py-4 px-6">Logo/Icon</th>
                            <th class="py-4 px-6">Name</th>
                            <th class="py-4 px-6">Slug</th>
                            <th class="py-4 px-6">Description</th>
                            <th class="py-4 px-6">Status</th>
                            <th class="py-4 px-6 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-800/50">
                        <?php if (empty($games_list)): ?>
                            <tr>
                                <td colspan="6" class="py-8 text-center text-gray-500 text-sm">No game titles found. Click "Add Game Title" to get started.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($games_list as $g): ?>
                                <tr class="hover:bg-charcoal-800/20 transition-colors">
                                    <td class="py-4 px-6">
                                        <div class="h-10 w-10 bg-charcoal-950 border border-gold-500/20 rounded-lg flex items-center justify-center overflow-hidden">
                                            <?php if (!empty($g['icon'])): ?>
                                                <img src="<?= BASE_URL . '/' . htmlspecialchars($g['icon']) ?>" alt="" class="h-full w-full object-cover">
                                            <?php else: ?>
                                                <i class="fa-solid fa-gamepad text-gold-500 opacity-40"></i>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td class="py-4 px-6 font-semibold text-white"><?= htmlspecialchars($g['name']) ?></td>
                                    <td class="py-4 px-6 text-gray-400 font-mono text-xs"><?= htmlspecialchars($g['slug']) ?></td>
                                    <td class="py-4 px-6 text-gray-400 text-xs max-w-xs truncate"><?= htmlspecialchars($g['description'] ?? '') ?></td>
                                    <td class="py-4 px-6">
                                        <span class="inline-block px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider <?= ($g['status'] === 'Enabled') ? 'bg-green-500/10 text-green-400 border border-green-500/20' : 'bg-gray-500/10 text-gray-400 border border-gray-500/20' ?>">
                                            <?= $g['status'] ?>
                                        </span>
                                    </td>
                                    <td class="py-4 px-6 text-right text-sm font-medium">
                                        <div class="flex items-center justify-end gap-3">
                                            <a href="index.php?action=edit&id=<?= $g['id'] ?>" class="text-gold-500 hover:text-white transition-colors" title="Edit">
                                                <i class="fa-solid fa-pen-to-square"></i>
                                            </a>
                                            <a href="index.php?action=delete&id=<?= $g['id'] ?>" onclick="return confirm('Are you sure you want to delete this game title? This will unassign all players from this title.')" class="text-red-500 hover:text-white transition-colors" title="Delete">
                                                <i class="fa-solid fa-trash-can"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    <!-- CREATE / EDIT MODE -->
    <?php else: ?>
        <div class="bg-charcoal-900 border border-gray-800/80 rounded-xl p-6 sm:p-8 max-w-3xl mx-auto shadow-2xl">
            <h2 class="text-xl font-bold text-white mb-6 font-bebas tracking-wide"><?= ($action === 'create') ? 'Create New Title' : 'Edit Game Title' ?></h2>
            
            <form action="index.php?action=<?= $action ?>&id=<?= $id ?>" method="POST" enctype="multipart/form-data" class="space-y-6">
                <input type="hidden" name="current_icon" value="<?= htmlspecialchars($game_data['icon'] ?? '') ?>">
                <input type="hidden" name="current_banner" value="<?= htmlspecialchars($game_data['banner'] ?? '') ?>">

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                    <div>
                        <label class="block text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">Game Name</label>
                        <input type="text" name="name" value="<?= htmlspecialchars($game_data['name'] ?? '') ?>" placeholder="e.g. VALORANT" required
                            class="w-full px-4 py-2.5 bg-charcoal-950 border border-gray-700/50 rounded-lg text-white text-sm focus:outline-none focus:border-gold-500">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">Slug (Optional)</label>
                        <input type="text" name="slug" value="<?= htmlspecialchars($game_data['slug'] ?? '') ?>" placeholder="e.g. valorant"
                            class="w-full px-4 py-2.5 bg-charcoal-950 border border-gray-700/50 rounded-lg text-white text-sm focus:outline-none focus:border-gold-500 font-mono">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">Description / Tagline</label>
                    <textarea name="description" rows="3" placeholder="Short description of this gaming division..."
                        class="w-full px-4 py-2.5 bg-charcoal-950 border border-gray-700/50 rounded-lg text-white text-sm focus:outline-none focus:border-gold-500"><?= htmlspecialchars($game_data['description'] ?? '') ?></textarea>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                    <div>
                        <label class="block text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">Game Icon / Logo</label>
                        <input type="file" name="icon" accept="image/*"
                            class="w-full text-sm text-gray-400 file:mr-4 file:py-2.5 file:px-4 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-gold-500 file:text-black hover:file:bg-yellow-500 file:cursor-pointer">
                        <?php if (!empty($game_data['icon'])): ?>
                            <div class="mt-2 flex items-center gap-2">
                                <span class="text-[10px] text-gray-500">Current:</span>
                                <img src="<?= BASE_URL . '/' . htmlspecialchars($game_data['icon']) ?>" class="h-6 w-6 object-cover rounded bg-charcoal-950">
                            </div>
                        <?php endif; ?>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">Cover Banner</label>
                        <input type="file" name="banner" accept="image/*"
                            class="w-full text-sm text-gray-400 file:mr-4 file:py-2.5 file:px-4 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-gold-500 file:text-black hover:file:bg-yellow-500 file:cursor-pointer">
                        <?php if (!empty($game_data['banner'])): ?>
                            <div class="mt-2 flex items-center gap-2">
                                <span class="text-[10px] text-gray-500">Current:</span>
                                <img src="<?= BASE_URL . '/' . htmlspecialchars($game_data['banner']) ?>" class="h-6 w-12 object-cover rounded bg-charcoal-950">
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">Status</label>
                    <select name="status" class="w-full px-4 py-2.5 bg-charcoal-950 border border-gray-700/50 rounded-lg text-white text-sm focus:outline-none focus:border-gold-500">
                        <option value="Enabled" <?= (($game_data['status'] ?? 'Enabled') === 'Enabled') ? 'selected' : '' ?>>Enabled</option>
                        <option value="Disabled" <?= (($game_data['status'] ?? 'Enabled') === 'Disabled') ? 'selected' : '' ?>>Disabled</option>
                    </select>
                </div>

                <div class="flex items-center justify-end gap-3 pt-4 border-t border-gray-800">
                    <a href="index.php" class="bg-charcoal-800 hover:bg-charcoal-700 text-white px-5 py-2.5 rounded-lg text-sm font-semibold transition-all">Cancel</a>
                    <button type="submit" class="bg-gold-500 hover:bg-yellow-500 text-black px-6 py-2.5 rounded-lg text-sm font-semibold transition-all shadow-lg shadow-gold-500/10">Save</button>
                </div>
            </form>
        </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
