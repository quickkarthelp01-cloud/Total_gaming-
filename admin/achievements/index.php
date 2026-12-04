<?php
// admin/index.php – Achievements & Player Awards Manager

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../api/upload.php';

// Enforce permission
require_permission('manage_achievements');

$db = db();
$success_msg = '';
$error_msg = '';

$tab = $_GET['tab'] ?? 'tournaments';
$action = $_GET['action'] ?? 'list';
$id = intval($_GET['id'] ?? 0);

// --- 1. TOURNAMENT ACHIEVEMENTS ACTION HANDLERS ---
if ($tab === 'tournaments') {
    if ($action === 'delete' && $id > 0) {
        try {
            $stmt = $db->prepare("SELECT tournament, image_url, award_image FROM achievements WHERE id = ?");
            $stmt->execute([$id]);
            $ach = $stmt->fetch();
            if ($ach) {
                delete_uploaded_file($ach['image_url']);
                delete_uploaded_file($ach['award_image']);
                $del_stmt = $db->prepare("DELETE FROM achievements WHERE id = ?");
                $del_stmt->execute([$id]);
                log_activity('Delete Achievement', "Deleted tournament achievement: " . $ach['tournament']);
                $_SESSION['flash_success'] = "Achievement deleted successfully.";
            }
        } catch (PDOException $e) {
            $_SESSION['flash_error'] = "Error deleting achievement: " . $e->getMessage();
        }
        header("Location: index.php?tab=tournaments");
        exit;
    }
    
    // Toggle Home Visibility (Quick Action)
    if ($action === 'toggle_home' && $id > 0) {
        try {
            $stmt = $db->prepare("UPDATE achievements SET show_on_home = 1 - show_on_home WHERE id = ?");
            $stmt->execute([$id]);
            
            $info_stmt = $db->prepare("SELECT tournament, show_on_home FROM achievements WHERE id = ?");
            $info_stmt->execute([$id]);
            $row = $info_stmt->fetch();
            $status_text = $row['show_on_home'] ? 'visible on homepage' : 'hidden from homepage';
            
            log_activity('Toggle Achievement Home Visibility', "Toggled achievement '" . $row['tournament'] . "' visibility to $status_text");
            $_SESSION['flash_success'] = "Achievement home visibility updated successfully.";
        } catch (PDOException $e) {
            $_SESSION['flash_error'] = "Error updating achievement visibility: " . $e->getMessage();
        }
        header("Location: index.php?tab=tournaments");
        exit;
    }

    // Bulk Actions (Show / Hide Selected on Home Page)
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'bulk') {
        $bulk_action = $_POST['bulk_action'] ?? '';
        $ids = $_POST['ids'] ?? [];
        if (!empty($bulk_action) && !empty($ids)) {
            $ids = array_map('intval', $ids);
            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            
            try {
                if ($bulk_action === 'show_home') {
                    $stmt = $db->prepare("UPDATE achievements SET show_on_home = 1 WHERE id IN ($placeholders)");
                    $stmt->execute($ids);
                    log_activity('Bulk Update Achievements', "Set show_on_home=1 for achievements: " . implode(',', $ids));
                    $_SESSION['flash_success'] = "Selected achievements are now visible on the home page.";
                } elseif ($bulk_action === 'hide_home') {
                    $stmt = $db->prepare("UPDATE achievements SET show_on_home = 0 WHERE id IN ($placeholders)");
                    $stmt->execute($ids);
                    log_activity('Bulk Update Achievements', "Set show_on_home=0 for achievements: " . implode(',', $ids));
                    $_SESSION['flash_success'] = "Selected achievements are now hidden from the home page.";
                }
            } catch (PDOException $e) {
                $_SESSION['flash_error'] = "Error applying bulk action: " . $e->getMessage();
            }
        } else {
            $_SESSION['flash_error'] = "Please select achievements and a bulk action.";
        }
        header("Location: index.php?tab=tournaments");
        exit;
    }
    
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($action === 'create' || $action === 'edit')) {
        $tournament = trim($_POST['tournament'] ?? '');
        $placement = trim($_POST['placement'] ?? '1st Place');
        $year = intval($_POST['year'] ?? date('Y'));
        $prize_usd = floatval($_POST['prize_usd'] ?? 0);
        $category = $_POST['category'] ?? 'Major';
        $description = trim($_POST['description'] ?? '');
        $sort_order = intval($_POST['sort_order'] ?? 0);
        $show_on_home = isset($_POST['show_on_home']) ? 1 : 0;
        
        if (empty($tournament)) {
            $error_msg = "Tournament name is required.";
        } else {
            try {
                // Check duplicate tournament/placement/year
                $dup_check = $db->prepare("SELECT COUNT(*) FROM achievements WHERE tournament = ? AND placement = ? AND year = ? AND id != ?");
                $dup_check->execute([$tournament, $placement, $year, $id]);
                if ($dup_check->fetchColumn() > 0) {
                    throw new Exception("An achievement for this tournament, placement, and year already exists.");
                }

                $image_url = $_POST['current_image'] ?? '';
                $award_image = $_POST['current_award_image'] ?? '';
                
                // Process image_url (Tournament Trophy / Banner)
                if (isset($_FILES['achievement_image']) && $_FILES['achievement_image']['error'] === UPLOAD_ERR_OK) {
                    if (!empty($image_url)) {
                        delete_uploaded_file($image_url);
                    }
                    $upload_res = handle_file_upload($_FILES['achievement_image'], 'achievements', true);
                    if ($upload_res['success']) {
                        $image_url = $upload_res['file_url'];
                    } else {
                        throw new Exception("Image upload failed: " . $upload_res['error']);
                    }
                }

                // Process remove option for award_image
                if (isset($_POST['remove_award_image']) && $_POST['remove_award_image'] == 1) {
                    if (!empty($award_image)) {
                        delete_uploaded_file($award_image);
                        $award_image = null;
                    }
                }
                
                // Process award_image file upload
                if (isset($_FILES['award_image']) && $_FILES['award_image']['error'] === UPLOAD_ERR_OK) {
                    // Enforce 2 MB limit
                    if ($_FILES['award_image']['size'] > 2 * 1024 * 1024) {
                        throw new Exception("Award image size exceeds the 2MB limit. Please upload a smaller image.");
                    }
                    
                    // Validate extension format
                    $ext = strtolower(pathinfo($_FILES['award_image']['name'], PATHINFO_EXTENSION));
                    if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'])) {
                        throw new Exception("Invalid file extension (." . $ext . "). Only jpg, jpeg, png, and webp are allowed for the award image.");
                    }

                    // Delete existing
                    if (!empty($award_image)) {
                        delete_uploaded_file($award_image);
                    }
                    
                    $upload_res = handle_file_upload($_FILES['award_image'], 'achievements', true);
                    if ($upload_res['success']) {
                        $award_image = $upload_res['file_url'];
                    } else {
                        throw new Exception("Award image upload failed: " . $upload_res['error']);
                    }
                }
                
                if ($action === 'create') {
                    $stmt = $db->prepare("
                        INSERT INTO achievements (tournament, placement, year, prize_usd, category, description, image_url, award_image, sort_order, show_on_home)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                    ");
                    $stmt->execute([$tournament, $placement, $year, $prize_usd, $category, $description, $image_url, $award_image, $sort_order, $show_on_home]);
                    log_activity('Create Achievement', "Added achievement: $tournament ($placement)");
                    $_SESSION['flash_success'] = "Achievement added successfully.";
                } else {
                    $stmt = $db->prepare("
                        UPDATE achievements SET 
                            tournament = ?, placement = ?, year = ?, prize_usd = ?, category = ?, 
                            description = ?, image_url = ?, award_image = ?, sort_order = ?, show_on_home = ?
                        WHERE id = ?
                    ");
                    $stmt->execute([$tournament, $placement, $year, $prize_usd, $category, $description, $image_url, $award_image, $sort_order, $show_on_home, $id]);
                    log_activity('Update Achievement', "Updated achievement details: $tournament");
                    $_SESSION['flash_success'] = "Achievement details updated.";
                }
                header("Location: index.php?tab=tournaments");
                exit;
            } catch (Exception $e) {
                $error_msg = $e->getMessage();
            }
        }
    }
}

// --- 2. PLAYER AWARDS ACTION HANDLERS ---
if ($tab === 'awards') {
    if ($action === 'delete' && $id > 0) {
        try {
            $stmt = $db->prepare("SELECT award_name, player_game_tag FROM player_awards WHERE id = ?");
            $stmt->execute([$id]);
            $awd = $stmt->fetch();
            if ($awd) {
                $del_stmt = $db->prepare("DELETE FROM player_awards WHERE id = ?");
                $del_stmt->execute([$id]);
                log_activity('Delete Player Award', "Deleted award '" . $awd['award_name'] . "' for player " . $awd['player_game_tag']);
                $_SESSION['flash_success'] = "Player award deleted successfully.";
            }
        } catch (PDOException $e) {
            $_SESSION['flash_error'] = "Error deleting player award: " . $e->getMessage();
        }
        header("Location: index.php?tab=awards");
        exit;
    }
    
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($action === 'create' || $action === 'edit')) {
        $player_game_tag = trim($_POST['player_game_tag'] ?? '');
        $award_name = trim($_POST['award_name'] ?? '');
        $tournament = trim($_POST['tournament'] ?? '');
        $year = intval($_POST['year'] ?? date('Y'));
        
        if (empty($player_game_tag) || empty($award_name)) {
            $error_msg = "Player Game Tag and Award Name are required fields.";
        } else {
            try {
                if ($action === 'create') {
                    $stmt = $db->prepare("INSERT INTO player_awards (player_game_tag, award_name, tournament, year) VALUES (?, ?, ?, ?)");
                    $stmt->execute([$player_game_tag, $award_name, $tournament, $year]);
                    log_activity('Create Player Award', "Added award '$award_name' to player $player_game_tag");
                    $_SESSION['flash_success'] = "Player award added successfully.";
                } else {
                    $stmt = $db->prepare("UPDATE player_awards SET player_game_tag = ?, award_name = ?, tournament = ?, year = ? WHERE id = ?");
                    $stmt->execute([$player_game_tag, $award_name, $tournament, $year, $id]);
                    log_activity('Update Player Award', "Updated award details: $award_name ($player_game_tag)");
                    $_SESSION['flash_success'] = "Player award details updated.";
                }
                header("Location: index.php?tab=awards");
                exit;
            } catch (PDOException $e) {
                $error_msg = "Database error: " . $e->getMessage();
            }
        }
    }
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

// Fetch edit data for tournaments
$ach_data = null;
if ($tab === 'tournaments' && $action === 'edit' && $id > 0) {
    $stmt = $db->prepare("SELECT * FROM achievements WHERE id = ?");
    $stmt->execute([$id]);
    $ach_data = $stmt->fetch();
}

// Fetch edit data for awards
$awd_data = null;
if ($tab === 'awards' && $action === 'edit' && $id > 0) {
    $stmt = $db->prepare("SELECT * FROM player_awards WHERE id = ?");
    $stmt->execute([$id]);
    $awd_data = $stmt->fetch();
}

// Fetch list data
$achievements = [];
$awards = [];
$players_list = [];

if ($action === 'list') {
    if ($tab === 'tournaments') {
        $stmt = $db->query("SELECT * FROM achievements ORDER BY sort_order, year DESC");
        $achievements = $stmt->fetchAll();
    } else {
        $stmt = $db->query("SELECT * FROM player_awards ORDER BY year DESC, player_game_tag ASC");
        $awards = $stmt->fetchAll();
    }
}

// Fetch active players list for dropdowns
try {
    $stmt = $db->query("SELECT ign as game_tag FROM members WHERE category = 'Player' ORDER BY ign ASC");
    $players_list = $stmt->fetchAll(PDO::FETCH_COLUMN);
} catch (PDOException $e) {
    // Fail silently
}
require_once __DIR__ . '/../includes/header.php';
?>

<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-3xl font-heading text-white tracking-wider">HALL OF GLORY</h1>
            <p class="text-xs text-gray-400">Manage competitive tournament podium finishes and individual player accolades.</p>
        </div>
        
        <?php if ($action === 'list'): ?>
            <?php if ($tab === 'tournaments'): ?>
                <a href="index.php?tab=tournaments&action=create" class="bg-gold-500 hover:bg-gold-400 text-black font-semibold text-xs py-2.5 px-4 rounded-lg flex items-center gap-2 transition-colors">
                    <i class="fa-solid fa-plus"></i> ADD ACHIEVEMENT
                </a>
            <?php else: ?>
                <a href="index.php?tab=awards&action=create" class="bg-gold-500 hover:bg-gold-400 text-black font-semibold text-xs py-2.5 px-4 rounded-lg flex items-center gap-2 transition-colors">
                    <i class="fa-solid fa-plus"></i> ADD PLAYER AWARD
                </a>
            <?php endif; ?>
        <?php else: ?>
            <a href="index.php?tab=<?= $tab ?>" class="bg-charcoal-800 border border-gray-700 hover:bg-charcoal-700 text-white text-xs py-2.5 px-4 rounded-lg flex items-center gap-2 transition-colors">
                <i class="fa-solid fa-arrow-left"></i> BACK TO LIST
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

    <!-- Tabs (Only show in List mode) -->
    <?php if ($action === 'list'): ?>
        <div class="flex border-b border-gray-700/50 space-x-6">
            <a href="index.php?tab=tournaments" class="pb-3 text-sm font-semibold tracking-wider uppercase border-b-2 transition-colors <?= ($tab === 'tournaments') ? 'border-gold-500 text-gold-500' : 'border-transparent text-gray-500 hover:text-white' ?>">
                Tournament Trophies
            </a>
            <a href="index.php?tab=awards" class="pb-3 text-sm font-semibold tracking-wider uppercase border-b-2 transition-colors <?= ($tab === 'awards') ? 'border-gold-500 text-gold-500' : 'border-transparent text-gray-500 hover:text-white' ?>">
                Individual Player Awards
            </a>
        </div>
    <?php endif; ?>

    <!-- 1. TOURNAMENTS LIST -->
    <?php if ($tab === 'tournaments' && $action === 'list'): ?>
        <div class="bg-charcoal-800 border border-gold-500/10 rounded-xl p-6">
            <!-- Bulk Actions Control -->
            <form id="bulk-form" method="POST" action="index.php?tab=tournaments&action=bulk" class="space-y-4">
                <div class="flex flex-wrap items-center gap-3 bg-charcoal-900/50 p-4 rounded-lg border border-gray-700/40">
                    <span class="text-xs font-semibold text-gray-400 uppercase tracking-wider">Bulk Actions:</span>
                    <select name="bulk_action" id="bulk_action" class="bg-charcoal-800 border border-gray-700/50 rounded-lg px-3 py-1.5 text-xs text-white focus:outline-none focus:border-gold-500">
                        <option value="">-- Choose Action --</option>
                        <option value="show_home">Show Selected on Home Page</option>
                        <option value="hide_home">Hide Selected from Home Page</option>
                    </select>
                    <button type="submit" onclick="return confirmBulkAction()" class="bg-gold-500 hover:bg-gold-400 text-black text-xs font-bold py-1.5 px-4 rounded-lg transition-colors cursor-pointer">
                        Apply
                    </button>
                </div>

                <div class="overflow-x-auto">
                    <table class="admin-table w-full text-left border-collapse">
                        <thead>
                            <tr>
                                <th class="w-8 py-3 px-4 text-center">
                                    <input type="checkbox" id="select-all" class="rounded border-gray-700 bg-charcoal-900 text-gold-500 focus:ring-0">
                                </th>
                                <th>Trophy/Award Image</th>
                                <th>Tournament</th>
                                <th>Placement</th>
                                <th>Year</th>
                                <th>Prize (USD)</th>
                                <th>Category</th>
                                <th>Home Page</th>
                                <th>Sort Order</th>
                                <th class="text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($achievements as $ach): ?>
                                <tr>
                                    <td class="py-3 px-4 text-center">
                                        <input type="checkbox" name="ids[]" value="<?= $ach['id'] ?>" class="ach-checkbox rounded border-gray-700 bg-charcoal-900 text-gold-500 focus:ring-0">
                                    </td>
                                    <td class="py-3 px-4">
                                        <div class="h-10 w-10 bg-charcoal-900 border border-gold-500/20 rounded flex items-center justify-center overflow-hidden">
                                            <?php if (!empty($ach['award_image'])): ?>
                                                <img src="<?= BASE_URL . '/' . $ach['award_image'] ?>" alt="" class="h-full w-full object-cover">
                                            <?php else: ?>
                                                <img src="<?= BASE_URL ?>/assets/images/logo/trophy-placeholder.png" alt="" class="h-full w-full object-cover opacity-50">
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td class="py-3 px-4 font-bold text-white"><?= htmlspecialchars($ach['tournament']) ?></td>
                                    <td class="py-3 px-4 text-gold-500 font-semibold uppercase tracking-wider"><?= htmlspecialchars($ach['placement']) ?></td>
                                    <td class="py-3 px-4 text-gray-300"><?= $ach['year'] ?></td>
                                    <td class="py-3 px-4 text-gray-300 font-medium">$<?= number_format($ach['prize_usd'] ?? 0, 2) ?></td>
                                    <td class="py-3 px-4 text-gray-400 text-sm"><span class="bg-charcoal-700 px-2.5 py-0.5 rounded text-xs border border-gray-600/50 text-gray-300"><?= $ach['category'] ?></span></td>
                                    
                                    <!-- Home Page Visibility & Toggle -->
                                    <td class="py-3 px-4">
                                        <div class="flex flex-col gap-1 items-start">
                                            <span class="text-xs font-semibold flex items-center gap-1.5 <?= $ach['show_on_home'] ? 'text-green-400' : 'text-red-400' ?>">
                                                <?= $ach['show_on_home'] ? '✅ Visible' : '❌ Hidden' ?>
                                            </span>
                                            <a href="index.php?tab=tournaments&action=toggle_home&id=<?= $ach['id'] ?>" class="text-[10px] text-gold-500 hover:text-gold-400 font-semibold flex items-center gap-1">
                                                <i class="fa-solid <?= $ach['show_on_home'] ? 'fa-toggle-on text-green-500 text-sm' : 'fa-toggle-off text-gray-500 text-sm' ?>"></i>
                                                <span><?= $ach['show_on_home'] ? 'Hide' : 'Show' ?></span>
                                            </a>
                                        </div>
                                    </td>

                                    <td class="py-3 px-4 text-gray-400"><?= $ach['sort_order'] ?></td>
                                    <td class="py-3 px-4 text-right space-x-2">
                                        <a href="index.php?tab=tournaments&action=edit&id=<?= $ach['id'] ?>" class="text-xs text-blue-400 hover:text-white bg-blue-500/10 border border-blue-500/20 hover:bg-blue-500 px-2.5 py-1 rounded transition-colors inline-block">
                                            <i class="fa-solid fa-pen-to-square"></i> Edit
                                        </a>
                                        <a href="index.php?tab=tournaments&action=delete&id=<?= $ach['id'] ?>" onclick="return confirm('Are you sure you want to delete this achievement?')" class="text-xs text-red-400 hover:text-white bg-red-500/10 border border-red-500/20 hover:bg-red-500 px-2.5 py-1 rounded transition-colors inline-block">
                                            <i class="fa-solid fa-trash-can"></i> Delete
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </form>
        </div>
    <?php endif; ?>

    <!-- 2. PLAYER AWARDS LIST -->
    <?php if ($tab === 'awards' && $action === 'list'): ?>
        <div class="bg-charcoal-800 border border-gold-500/10 rounded-xl p-6">
            <div class="overflow-x-auto">
                <table class="admin-table w-full text-left border-collapse">
                    <thead>
                        <tr>
                            <th>Player Game Tag</th>
                            <th>Award Name</th>
                            <th>Tournament</th>
                            <th>Year</th>
                            <th class="text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($awards as $awd): ?>
                            <tr>
                                <td class="py-3 px-4 font-bold text-white"><?= htmlspecialchars($awd['player_game_tag']) ?></td>
                                <td class="py-3.5 px-4 font-semibold text-gold-500 flex items-center gap-1.5">
                                    <i class="fa-solid fa-medal"></i>
                                    <span><?= htmlspecialchars($awd['award_name']) ?></span>
                                </td>
                                <td class="py-3 px-4 text-gray-300"><?= htmlspecialchars($awd['tournament'] ?? '') ?></td>
                                <td class="py-3 px-4 text-gray-400"><?= $awd['year'] ?></td>
                                <td class="py-3 px-4 text-right space-x-2">
                                    <a href="index.php?tab=awards&action=edit&id=<?= $awd['id'] ?>" class="text-xs text-blue-400 hover:text-white bg-blue-500/10 border border-blue-500/20 hover:bg-blue-500 px-2.5 py-1 rounded transition-colors inline-block">
                                        <i class="fa-solid fa-pen-to-square"></i> Edit
                                    </a>
                                    <a href="index.php?tab=awards&action=delete&id=<?= $awd['id'] ?>" onclick="return confirm('Are you sure you want to delete this player award?')" class="text-xs text-red-400 hover:text-white bg-red-500/10 border border-red-500/20 hover:bg-red-500 px-2.5 py-1 rounded transition-colors inline-block">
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

    <!-- 3. TOURNAMENT FORM (Create/Edit) -->
    <?php if ($tab === 'tournaments' && ($action === 'create' || $action === 'edit')): ?>
        <div class="bg-charcoal-800 border border-gold-500/10 rounded-xl p-6">
            <form action="" method="POST" enctype="multipart/form-data" class="space-y-6">
                <?php if ($action === 'edit'): ?>
                    <input type="hidden" name="current_image" value="<?= htmlspecialchars($ach_data['image_url'] ?? '') ?>">
                    <input type="hidden" name="current_award_image" value="<?= htmlspecialchars($ach_data['award_image'] ?? '') ?>">
                <?php endif; ?>
                
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                    <div class="md:col-span-2 space-y-5">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                            <div class="sm:col-span-2">
                                <label class="block text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">Tournament Name *</label>
                                <input type="text" name="tournament" value="<?= htmlspecialchars($ach_data['tournament'] ?? '') ?>" required
                                    class="w-full px-4 py-2.5 bg-charcoal-900 border border-gray-700/50 rounded-lg text-white text-sm focus:outline-none focus:border-gold-500">
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">Placement (e.g. 1st Place) *</label>
                                <input type="text" name="placement" value="<?= htmlspecialchars($ach_data['placement'] ?? '1st Place') ?>" required
                                    class="w-full px-4 py-2.5 bg-charcoal-900 border border-gray-700/50 rounded-lg text-white text-sm focus:outline-none focus:border-gold-500">
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">Championship Year *</label>
                                <input type="number" name="year" value="<?= htmlspecialchars($ach_data['year'] ?? date('Y')) ?>" required
                                    class="w-full px-4 py-2.5 bg-charcoal-900 border border-gray-700/50 rounded-lg text-white text-sm focus:outline-none focus:border-gold-500">
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">Prize Pool Claimed (USD)</label>
                                <input type="number" step="0.01" name="prize_usd" value="<?= htmlspecialchars($ach_data['prize_usd'] ?? '0.00') ?>"
                                    class="w-full px-4 py-2.5 bg-charcoal-900 border border-gray-700/50 rounded-lg text-white text-sm focus:outline-none focus:border-gold-500">
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">Tournament Category</label>
                                <select name="category"
                                    class="w-full px-4 py-2.5 bg-charcoal-900 border border-gray-700/50 rounded-lg text-white text-sm focus:outline-none focus:border-gold-500">
                                    <option value="Major" <?= (($ach_data['category'] ?? '') === 'Major') ? 'selected' : '' ?>>Major</option>
                                    <option value="Minor" <?= (($ach_data['category'] ?? '') === 'Minor') ? 'selected' : '' ?>>Minor</option>
                                    <option value="Online" <?= (($ach_data['category'] ?? '') === 'Online') ? 'selected' : '' ?>>Online</option>
                                    <option value="LAN" <?= (($ach_data['category'] ?? '') === 'LAN') ? 'selected' : '' ?>>LAN Event</option>
                                    <option value="International" <?= (($ach_data['category'] ?? '') === 'International') ? 'selected' : '' ?>>International</option>
                                </select>
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">Display Sort Priority</label>
                                <input type="number" name="sort_order" value="<?= htmlspecialchars($ach_data['sort_order'] ?? '0') ?>"
                                    class="w-full px-4 py-2.5 bg-charcoal-900 border border-gray-700/50 rounded-lg text-white text-sm focus:outline-none focus:border-gold-500">
                            </div>

                            <div class="sm:col-span-2 flex items-center gap-2.5 pt-2">
                                <?php
                                $checked = true; // Default to checked for create
                                if ($action === 'edit' && isset($ach_data)) {
                                    $checked = intval($ach_data['show_on_home'] ?? 1) === 1;
                                }
                                ?>
                                <input type="checkbox" name="show_on_home" id="show_on_home" value="1" <?= $checked ? 'checked' : '' ?>
                                    class="rounded border-gray-700 text-gold-500 focus:ring-gold-500/20 bg-charcoal-900 w-4 h-4 cursor-pointer">
                                <label for="show_on_home" class="text-xs font-semibold text-gray-300 cursor-pointer select-none">Show this Achievement on Home Page</label>
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">Brief Summary / Campaign Details</label>
                            <textarea name="description" rows="4"
                                class="w-full px-4 py-2.5 bg-charcoal-900 border border-gray-700/50 rounded-lg text-white text-sm focus:outline-none focus:border-gold-500"><?= htmlspecialchars($ach_data['description'] ?? '') ?></textarea>
                        </div>
                    </div>

                    <!-- Image upload -->
                    <div class="space-y-5">
                        <!-- Trophy / Banner Image -->
                        <div class="border border-gray-700/50 bg-charcoal-900 rounded-xl p-5 text-center flex flex-col items-center justify-center">
                            <span class="text-xs text-gray-400 font-semibold mb-3 uppercase tracking-wider">Tournament Trophy / Banner</span>
                            
                            <div class="h-48 w-48 bg-black border border-gold-500/20 rounded-xl flex items-center justify-center overflow-hidden mb-4 relative group">
                                <?php if ($action === 'edit' && !empty($ach_data['image_url'])): ?>
                                    <img id="ach-preview" src="<?= BASE_URL . '/' . $ach_data['image_url'] ?>" alt="" class="h-full w-full object-cover">
                                <?php else: ?>
                                    <div id="ach-placeholder" class="text-center text-gray-600">
                                        <i class="fa-solid fa-trophy text-5xl"></i>
                                        <p class="text-[10px] mt-1.5">No Logo Uploaded</p>
                                    </div>
                                    <img id="ach-preview" src="" alt="" class="h-full w-full object-cover hidden">
                                <?php endif; ?>
                            </div>

                            <input type="file" name="achievement_image" id="achievement_image" accept=".webp, .png, .jpg, .jpeg" onchange="previewImage(this)"
                                class="w-full bg-charcoal-800 border border-gray-700/50 rounded-lg text-xs text-gray-400 file:py-1.5 file:px-3 file:border-0 file:rounded-l-lg file:bg-gold-500 file:text-black file:font-semibold hover:file:bg-gold-400 cursor-pointer">
                            <p class="text-[9px] text-gray-500 mt-2">WebP, PNG, JPG (Max 20MB). Auto compressed.</p>
                        </div>

                        <!-- Award Image -->
                        <div class="border border-gray-700/50 bg-charcoal-900 rounded-xl p-5 text-center flex flex-col items-center justify-center">
                            <span class="text-xs text-gray-400 font-semibold mb-3 uppercase tracking-wider">Award / Trophy Image *</span>
                            
                            <div class="h-48 w-48 bg-black border border-gold-500/20 rounded-xl flex items-center justify-center overflow-hidden mb-4 relative group">
                                <?php if ($action === 'edit' && !empty($ach_data['award_image'])): ?>
                                    <img id="award-preview" src="<?= BASE_URL . '/' . $ach_data['award_image'] ?>" alt="" class="h-full w-full object-cover">
                                <?php else: ?>
                                    <div id="award-placeholder" class="text-center text-gray-600">
                                        <img src="<?= BASE_URL ?>/assets/images/logo/trophy-placeholder.png" alt="" class="h-full w-full object-cover opacity-40">
                                        <p class="text-[10px] mt-1.5">Default Trophy Image</p>
                                    </div>
                                    <img id="award-preview" src="" alt="" class="h-full w-full object-cover hidden">
                                <?php endif; ?>
                            </div>

                            <input type="file" name="award_image" id="award_image" accept=".webp, .png, .jpg, .jpeg" onchange="previewAwardImage(this)"
                                class="w-full bg-charcoal-800 border border-gray-700/50 rounded-lg text-xs text-gray-400 file:py-1.5 file:px-3 file:border-0 file:rounded-l-lg file:bg-gold-500 file:text-black file:font-semibold hover:file:bg-gold-400 cursor-pointer">
                            <p class="text-[9px] text-gray-500 mt-2">WebP, PNG, JPG (Max 2MB). Auto compressed.</p>

                            <?php if ($action === 'edit' && !empty($ach_data['award_image'])): ?>
                                <div class="mt-3 flex items-center gap-2">
                                    <input type="checkbox" name="remove_award_image" id="remove_award_image" value="1" class="rounded border-gray-700 text-gold-500 focus:ring-gold-500/20 bg-charcoal-800">
                                    <label for="remove_award_image" class="text-xs text-red-400 cursor-pointer select-none">Remove award image</label>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <div class="border-t border-gray-700/50 pt-5 flex justify-end gap-3">
                    <a href="index.php?tab=tournaments" class="bg-charcoal-700 border border-gray-700 text-white text-xs font-semibold py-2.5 px-5 rounded-lg hover:bg-charcoal-600 transition-colors">
                        Cancel
                    </a>
                    <button type="submit" class="bg-gold-500 hover:bg-gold-400 text-black text-xs font-bold py-2.5 px-6 rounded-lg shadow-md transition-colors flex items-center gap-2">
                        <i class="fa-solid fa-circle-check"></i>
                        <span>Save Achievement</span>
                    </button>
                </div>
            </form>
        </div>
    <?php endif; ?>

    <!-- 4. PLAYER AWARDS FORM (Create/Edit) -->
    <?php if ($tab === 'awards' && ($action === 'create' || $action === 'edit')): ?>
        <div class="bg-charcoal-800 border border-gold-500/10 rounded-xl p-6 max-w-2xl">
            <form action="" method="POST" class="space-y-5">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                    <div>
                        <label class="block text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">Award Winner (Player Tag) *</label>
                        <select name="player_game_tag" required
                            class="w-full px-4 py-2.5 bg-charcoal-900 border border-gray-700/50 rounded-lg text-white text-sm focus:outline-none focus:border-gold-500">
                            <option value="">-- Select Player --</option>
                            <?php foreach ($players_list as $tag): ?>
                                <option value="<?= htmlspecialchars($tag) ?>" <?= (($awd_data['player_game_tag'] ?? '') === $tag) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($tag) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">Award / Title Name (e.g. MVP) *</label>
                        <input type="text" name="award_name" value="<?= htmlspecialchars($awd_data['award_name'] ?? '') ?>" required
                            class="w-full px-4 py-2.5 bg-charcoal-900 border border-gray-700/50 rounded-lg text-white text-sm focus:outline-none focus:border-gold-500"
                            placeholder="e.g. Sharpshooter">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">Earned in Tournament</label>
                        <input type="text" name="tournament" value="<?= htmlspecialchars($awd_data['tournament'] ?? '') ?>"
                            class="w-full px-4 py-2.5 bg-charcoal-900 border border-gray-700/50 rounded-lg text-white text-sm focus:outline-none focus:border-gold-500"
                            placeholder="e.g. Free Fire India Championship">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">Award Year *</label>
                        <input type="number" name="year" value="<?= htmlspecialchars($awd_data['year'] ?? date('Y')) ?>" required
                            class="w-full px-4 py-2.5 bg-charcoal-900 border border-gray-700/50 rounded-lg text-white text-sm focus:outline-none focus:border-gold-500">
                    </div>
                </div>

                <div class="border-t border-gray-700/50 pt-5 flex justify-end gap-3">
                    <a href="index.php?tab=awards" class="bg-charcoal-700 border border-gray-700 text-white text-xs font-semibold py-2.5 px-5 rounded-lg hover:bg-charcoal-600 transition-colors">
                        Cancel
                    </a>
                    <button type="submit" class="bg-gold-500 hover:bg-gold-400 text-black text-xs font-bold py-2.5 px-6 rounded-lg shadow-md transition-colors flex items-center gap-2">
                        <i class="fa-solid fa-circle-check"></i>
                        <span>Save Player Award</span>
                    </button>
                </div>
            </form>
        </div>
    <?php endif; ?>
</div>

<script>
function previewImage(input) {
    const preview = document.getElementById('ach-preview');
    const placeholder = document.getElementById('ach-placeholder');
    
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

function previewAwardImage(input) {
    const preview = document.getElementById('award-preview');
    const placeholder = document.getElementById('award-placeholder');
    
    if (input.files && input.files[0]) {
        // Enforce 2MB client side check
        if (input.files[0].size > 2 * 1024 * 1024) {
            alert('File size exceeds the 2MB limit. Please upload a smaller image.');
            input.value = '';
            return;
        }

        const reader = new FileReader();
        reader.onload = function(e) {
            preview.src = e.target.result;
            preview.classList.remove('hidden');
            if (placeholder) {
                placeholder.classList.add('hidden');
            }
        }
    }
}

function confirmBulkAction() {
    const action = document.getElementById('bulk_action').value;
    if (!action) {
        alert('Please select a bulk action.');
        return false;
    }
    
    const checkboxes = document.querySelectorAll('.ach-checkbox:checked');
    if (checkboxes.length === 0) {
        alert('Please select at least one achievement.');
        return false;
    }
    
    return confirm(`Are you sure you want to perform this action on the ${checkboxes.length} selected achievements?`);
}

// Select/Deselect All Checkboxes
document.addEventListener('DOMContentLoaded', function() {
    document.getElementById('select-all')?.addEventListener('change', function() {
        const isChecked = this.checked;
        document.querySelectorAll('.ach-checkbox').forEach(cb => {
            cb.checked = isChecked;
        });
    });
});
</script>

<?php
require_once __DIR__ . '/../includes/footer.php';
?>
