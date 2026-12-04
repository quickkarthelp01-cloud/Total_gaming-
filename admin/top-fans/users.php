<?php
// admin/top-fans/users.php – Fan User Management Console
require_once __DIR__ . '/../includes/auth.php';
require_permission('manage_top_fans');
require_once __DIR__ . '/../../config/database.php';

$db = db();
$success_msg = '';
$error_msg = '';

// AJAX Handler for fetching user profile details
if (isset($_GET['action']) && $_GET['action'] === 'get_profile') {
    header('Content-Type: application/json');
    $user_id = intval($_GET['user_id']);
    
    try {
        // User Main details
        $stmt = $db->prepare("SELECT * FROM fan_users WHERE id = ?");
        $stmt->execute([$user_id]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$user) {
            echo json_encode(['success' => false, 'error' => 'User not found']);
            exit;
        }
        
        // Best scores per game
        $stmt = $db->prepare("
            SELECT g.title, g.slug, MAX(gs.score) as best_score, MIN(gs.score) as best_time_reflex
            FROM games g
            LEFT JOIN game_scores gs ON gs.game_id = g.id AND gs.user_id = ?
            GROUP BY g.id
        ");
        $stmt->execute([$user_id]);
        $game_stats = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Recent activity timeline
        $stmt = $db->prepare("
            SELECT gs.score, gs.time_taken, gs.created_at, g.title as game_title, g.slug as game_slug
            FROM game_scores gs
            JOIN games g ON gs.game_id = g.id
            WHERE gs.user_id = ?
            ORDER BY gs.created_at DESC
            LIMIT 5
        ");
        $stmt->execute([$user_id]);
        $timeline = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo json_encode([
            'success' => true,
            'user' => $user,
            'game_stats' => $game_stats,
            'timeline' => $timeline
        ]);
        exit;
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        exit;
    }
}

// Handle Ban/Unban toggle
if (isset($_POST['toggle_ban_id'])) {
    $user_id = intval($_POST['toggle_ban_id']);
    try {
        $stmt = $db->prepare("SELECT status, username FROM fan_users WHERE id = ?");
        $stmt->execute([$user_id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row) {
            $new_status = ($row['status'] === 'Banned') ? 'Active' : 'Banned';
            $upd = $db->prepare("UPDATE fan_users SET status = ? WHERE id = ?");
            $upd->execute([$new_status, $user_id]);
            log_activity('Toggle Fan Ban', "Toggled ban state for: {$row['username']} (ID: $user_id) to $new_status");
            $success_msg = "User '{$row['username']}' status changed to $new_status.";
        }
    } catch (PDOException $e) {
        $error_msg = "Operation failed: " . $e->getMessage();
    }
}

// Handle Profile Editing
if (isset($_POST['edit_user_id'])) {
    $user_id = intval($_POST['edit_user_id']);
    $display_name = trim($_POST['display_name']);
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $country = trim($_POST['country']);
    $avatar = trim($_POST['avatar']);
    $level = intval($_POST['level']);
    $xp = intval($_POST['xp']);
    $coins = intval($_POST['coins']);
    $status = $_POST['status'];

    if (!preg_match('/^[a-zA-Z0-9_]{3,20}$/', $username)) {
        $error_msg = "Invalid username. 3-20 characters, letters, numbers, and underscores allowed.";
    } else {
        try {
            // Check if username is taken by another user
            $stmt = $db->prepare("SELECT id FROM fan_users WHERE username = ? AND id != ?");
            $stmt->execute([$username, $user_id]);
            if ($stmt->fetch()) {
                $error_msg = "Username '$username' is already taken by another gamer.";
            } else {
                $stmt = $db->prepare("UPDATE fan_users SET display_name = ?, username = ?, email = ?, country = ?, avatar = ?, level = ?, xp = ?, coins = ?, status = ?, updated_at = NOW() WHERE id = ?");
                $stmt->execute([$display_name, $username, $email ?: null, $country, $avatar, $level, $xp, $coins, $status, $user_id]);
                log_activity('Edit Fan Details', "Updated profile details for $username (ID: $user_id)");
                $success_msg = "Gamer profile for '$username' updated successfully.";
            }
        } catch (PDOException $e) {
            $error_msg = "Failed to update profile: " . $e->getMessage();
        }
    }
}

// Handle Stats Reset
if (isset($_POST['reset_stats_id'])) {
    $user_id = intval($_POST['reset_stats_id']);
    try {
        $stmt = $db->prepare("SELECT username FROM fan_users WHERE id = ?");
        $stmt->execute([$user_id]);
        $username = $stmt->fetchColumn();
        if ($username) {
            // Reset XP, Coins, highest_score in fan_users
            $stmt = $db->prepare("UPDATE fan_users SET level = 1, xp = 0, coins = 0, highest_score = 0, favorite_game = NULL WHERE id = ?");
            $stmt->execute([$user_id]);
            // Delete scores
            $stmt = $db->prepare("DELETE FROM game_scores WHERE user_id = ?");
            $stmt->execute([$user_id]);
            // Delete achievements
            $stmt = $db->prepare("DELETE FROM fan_user_achievements WHERE user_id = ?");
            $stmt->execute([$user_id]);

            log_activity('Reset Fan Stats', "Reset stats, scores, and badges for: $username (ID: $user_id)");
            $success_msg = "All scores, achievements, XP, and Coins have been reset to 0 for '$username'.";
        }
    } catch (PDOException $e) {
        $error_msg = "Stats reset failed: " . $e->getMessage();
    }
}

// Handle Delete User Profile
if (isset($_POST['delete_user_id'])) {
    $user_id = intval($_POST['delete_user_id']);
    try {
        $stmt = $db->prepare("SELECT username FROM fan_users WHERE id = ?");
        $stmt->execute([$user_id]);
        $username = $stmt->fetchColumn();
        if ($username) {
            $db->beginTransaction();
            // Delete from game_scores
            $stmt = $db->prepare("DELETE FROM game_scores WHERE user_id = ?");
            $stmt->execute([$user_id]);
            // Delete from achievements
            $stmt = $db->prepare("DELETE FROM fan_user_achievements WHERE user_id = ?");
            $stmt->execute([$user_id]);
            // Delete user
            $stmt = $db->prepare("DELETE FROM fan_users WHERE id = ?");
            $stmt->execute([$user_id]);
            $db->commit();

            log_activity('Delete Fan Profile', "Permanently deleted fan user: $username (ID: $user_id)");
            $success_msg = "Gamer profile '$username' has been permanently deleted.";
        }
    } catch (PDOException $e) {
        if ($db->inTransaction()) $db->rollBack();
        $error_msg = "Failed to delete user profile: " . $e->getMessage();
    }
}

// Handle Reset badges only
if (isset($_POST['reset_ach_id'])) {
    $user_id = intval($_POST['reset_ach_id']);
    try {
        $stmt = $db->prepare("SELECT username FROM fan_users WHERE id = ?");
        $stmt->execute([$user_id]);
        $username = $stmt->fetchColumn();
        if ($username) {
            $del = $db->prepare("DELETE FROM fan_user_achievements WHERE user_id = ?");
            $del->execute([$user_id]);
            log_activity('Reset Fan Achievements', "Reset achievements for user: $username (ID: $user_id)");
            $success_msg = "Achievements reset for user '$username' successfully.";
        }
    } catch (PDOException $e) {
        $error_msg = "Failed to reset achievements: " . $e->getMessage();
    }
}

$search = isset($_GET['search']) ? htmlspecialchars(trim($_GET['search']), ENT_QUOTES, 'UTF-8') : '';

// Fetch users
$params = [];
$q = "
    SELECT 
        fu.*,
        (SELECT COUNT(*) FROM game_scores WHERE user_id = fu.id) as total_games
    FROM fan_users fu
";

if (!empty($search)) {
    $q .= " WHERE fu.username LIKE ? OR fu.email LIKE ? OR fu.display_name LIKE ?";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$q .= " ORDER BY fu.created_at DESC";
$stmt = $db->prepare($q);
$stmt->execute($params);
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);

require_once __DIR__ . '/../includes/header.php';
?>

<div class="space-y-6">
    <!-- Header banner -->
    <div class="flex flex-col sm:flex-row sm:justify-between sm:items-center gap-4">
        <div>
            <h1 class="text-3xl font-heading text-white tracking-wider">FAN USER MANAGEMENT</h1>
            <p class="text-xs text-gray-400">Search registered fans, check statistics, audit profiles, adjust rewards, or apply bans.</p>
        </div>
        <div class="flex flex-wrap gap-2.5">
            <a href="dashboard.php" class="bg-charcoal-800 border border-gold-500/20 text-gold-500 px-4 py-2 rounded-lg text-xs font-semibold hover:bg-gold-500 hover:text-black transition-colors flex items-center gap-1.5">
                <i class="fa-solid fa-chart-line"></i> Dashboard
            </a>
            <a href="games.php" class="bg-charcoal-800 border border-gold-500/20 text-gold-500 px-4 py-2 rounded-lg text-xs font-semibold hover:bg-gold-500 hover:text-black transition-colors flex items-center gap-1.5">
                <i class="fa-solid fa-gamepad"></i> Games
            </a>
            <a href="leaderboards.php" class="bg-charcoal-800 border border-gold-500/20 text-gold-500 px-4 py-2 rounded-lg text-xs font-semibold hover:bg-gold-500 hover:text-black transition-colors flex items-center gap-1.5">
                <i class="fa-solid fa-ranking-star"></i> Leaderboards
            </a>
        </div>
    </div>

    <!-- Alert feeds -->
    <?php if (!empty($success_msg)): ?>
        <div class="p-4 bg-emerald-500/10 border border-emerald-500/30 text-emerald-400 rounded-lg text-sm">
            <i class="fa-solid fa-circle-check mr-2"></i> <?= $success_msg ?>
        </div>
    <?php endif; ?>
    <?php if (!empty($error_msg)): ?>
        <div class="p-4 bg-red-500/10 border border-red-500/30 text-red-400 rounded-lg text-sm">
            <i class="fa-solid fa-triangle-exclamation mr-2"></i> <?= $error_msg ?>
        </div>
    <?php endif; ?>

    <!-- Search bar -->
    <div class="bg-charcoal-800 border border-gold-500/10 rounded-xl p-6">
        <form method="GET" action="" class="flex flex-col sm:flex-row gap-4">
            <div class="flex-1">
                <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="Search by Display Name, Username, or Email..." class="w-full bg-charcoal-900 border border-white/10 rounded-lg p-3 text-white text-sm focus:border-gold-500 outline-none">
            </div>
            <div class="flex gap-2">
                <button type="submit" class="bg-gold-500 text-black px-6 py-3 rounded-lg text-sm font-semibold hover:bg-gold-600 transition-colors flex items-center gap-2 justify-center w-full sm:w-auto">
                    <i class="fa-solid fa-magnifying-glass"></i> Search
                </button>
                <?php if (!empty($search)): ?>
                    <a href="users.php" class="bg-charcoal-700 border border-white/10 text-white px-6 py-3 rounded-lg text-sm font-semibold hover:bg-charcoal-600 transition-colors flex items-center justify-center">
                        Reset
                    </a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <!-- Users table -->
    <div class="bg-charcoal-800 border border-gold-500/10 rounded-xl overflow-hidden">
        <div class="p-6 border-b border-gold-500/10">
            <h2 class="text-lg font-bold text-gold-500">Registered Fan Base</h2>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse min-w-[800px]">
                <thead>
                    <tr class="border-b border-gold-500/10 text-gold-500 font-heading text-lg bg-charcoal-900/50">
                        <th class="p-4">User Details</th>
                        <th class="p-4">Level / Rewards</th>
                        <th class="p-4">Matches Played</th>
                        <th class="p-4">High Score (All-Time)</th>
                        <th class="p-4">Status</th>
                        <th class="p-4 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($users)): ?>
                        <tr>
                            <td colspan="6" class="p-8 text-center text-gray-500">No registered fans found matching the search.</td>
                        </tr>
                    <?php endif; ?>
                    <?php foreach ($users as $u): ?>
                        <tr class="border-b border-white/5 hover:bg-white/5 text-gray-300 text-sm">
                            <td class="p-4">
                                <div class="flex items-center gap-3">
                                    <div class="h-10 w-10 rounded-full flex items-center justify-center border border-gold-500/30 text-white font-bold uppercase text-sm" 
                                         style="background: linear-gradient(135deg, #141416, #27272a);">
                                        <i class="fa-solid <?= $u['avatar'] === 'ninja' ? 'fa-user-ninja' : ($u['avatar'] === 'samurai' ? 'fa-shield-halved' : ($u['avatar'] === 'cyborg' ? 'fa-user-astronaut' : ($u['avatar'] === 'soldier' ? 'fa-person-military-pointing' : ($u['avatar'] === 'sniper' ? 'fa-crosshairs' : ($u['avatar'] === 'rebel' ? 'fa-mask' : ($u['avatar'] === 'phantom' ? 'fa-ghost' : 'fa-crown')))))) ?> text-gold-500"></i>
                                    </div>
                                    <div>
                                        <div class="font-bold text-white flex items-center gap-1.5">
                                            <?= htmlspecialchars($u['display_name'] ?: $u['username']) ?> 
                                            <span class="text-xs text-gray-500 font-normal">(@<?= htmlspecialchars($u['username']) ?>)</span>
                                        </div>
                                        <div class="text-[10px] text-gray-500">Country: <?= htmlspecialchars($u['country']) ?> | Joined: <?= date('Y-m-d', strtotime($u['created_at'])) ?></div>
                                    </div>
                                </div>
                            </td>
                            <td class="p-4">
                                <div class="flex items-center gap-2">
                                    <span class="px-2 py-0.5 bg-gold-500 text-black text-[10px] font-bold rounded">Lvl <?= $u['level'] ?></span>
                                    <span class="text-xs text-gray-400 font-mono"><?= number_format($u['xp']) ?> XP / 🪙 <?= number_format($u['coins']) ?> Coins</span>
                                </div>
                            </td>
                            <td class="p-4 font-mono text-xs"><?= number_format($u['total_games']) ?> matches</td>
                            <td class="p-4 font-bold text-gold-500 font-mono"><?= number_format($u['highest_score'] ?: 0) ?></td>
                            <td class="p-4">
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase border
                                    <?= $u['status'] === 'Active' ? 'bg-emerald-500/10 text-emerald-400 border-emerald-500/20' : 'bg-red-500/10 text-red-400 border-red-500/20' ?>">
                                    <?= htmlspecialchars($u['status']) ?>
                                </span>
                            </td>
                            <td class="p-4">
                                <div class="flex justify-end gap-2">
                                    <!-- View/Edit Profile -->
                                    <button onclick="openProfileAudit(<?= $u['id'] ?>)" class="text-gold-500 hover:text-white border border-gold-500/20 hover:bg-gold-500/15 font-semibold text-xs rounded px-3 py-1.5 transition-colors">
                                        <i class="fa-solid fa-user-gear mr-1"></i> Audit Profile
                                    </button>

                                    <!-- Toggle ban -->
                                    <form method="POST" action="" onsubmit="return confirm('Toggle status for this user?')">
                                        <input type="hidden" name="toggle_ban_id" value="<?= $u['id'] ?>">
                                        <button type="submit" class="font-semibold text-xs border rounded px-3 py-1.5 hover:bg-white/10 transition-colors
                                            <?= $u['status'] === 'Active' ? 'text-red-400 border-red-500/20 hover:text-white' : 'text-emerald-400 border-emerald-500/20 hover:text-black hover:bg-emerald-500' ?>">
                                            <?= $u['status'] === 'Active' ? '<i class="fa-solid fa-user-slash mr-1"></i> Ban' : '<i class="fa-solid fa-user-check mr-1"></i> Unban' ?>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Profile Audit & Edit Modal -->
<div id="profile-audit-modal" class="fixed inset-0 z-50 bg-black/80 backdrop-blur-sm hidden items-center justify-center p-4">
    <div class="bg-charcoal-800 border border-gold-500/20 rounded-2xl w-full max-w-2xl overflow-hidden shadow-2xl animate-zoomIn flex flex-col max-h-[90vh]">
        <div class="px-6 py-4 border-b border-gold-500/10 bg-charcoal-900 flex justify-between items-center">
            <h3 class="text-xl font-heading text-white tracking-wider" id="modal-header-title">AUDIT PLAYER PROFILE</h3>
            <button onclick="closeProfileAudit()" class="text-gray-400 hover:text-white"><i class="fa-solid fa-times text-lg"></i></button>
        </div>

        <div class="p-6 overflow-y-auto flex-1 space-y-6" id="modal-loading-state">
            <div class="flex items-center justify-center py-12">
                <i class="fa-solid fa-spinner fa-spin text-3xl text-gold-500"></i>
                <span class="ml-3 text-gray-400 text-sm">Loading player data...</span>
            </div>
        </div>

        <div class="p-6 overflow-y-auto flex-1 space-y-6 hidden" id="modal-audit-body">
            <!-- Summary Profile Row -->
            <div class="flex items-center gap-4 bg-charcoal-900/50 p-4 rounded-xl border border-white/5">
                <div class="h-16 w-16 rounded-full flex items-center justify-center text-3xl border-2 border-gold-500/50" id="audit-avatar-box"></div>
                <div>
                    <h4 class="text-lg font-bold text-white" id="audit-display-name">Vivek Kumar</h4>
                    <p class="text-xs text-gray-400" id="audit-username-line">@username</p>
                    <p class="text-[10px] text-gray-500 font-mono mt-1" id="audit-uuid-line">UUID: -</p>
                </div>
            </div>

            <!-- Tabs: Audit Info vs Edit details -->
            <div class="flex border-b border-white/10">
                <button onclick="switchTab('stats')" id="tab-btn-stats" class="px-4 py-2 text-sm font-semibold border-b-2 border-gold-500 text-gold-500 focus:outline-none">Performance Stats</button>
                <button onclick="switchTab('edit')" id="tab-btn-edit" class="px-4 py-2 text-sm font-semibold border-b-2 border-transparent text-gray-400 hover:text-white focus:outline-none">Edit Profile Details</button>
            </div>

            <!-- Stats Tab Content -->
            <div id="tab-content-stats" class="space-y-6">
                <!-- Scores per game grid -->
                <div>
                    <h5 class="text-xs font-bold text-gold-500 uppercase tracking-widest mb-3">Highest Score Per Game</h5>
                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-3" id="audit-scores-grid"></div>
                </div>

                <!-- Recent match timeline -->
                <div>
                    <h5 class="text-xs font-bold text-gold-500 uppercase tracking-widest mb-3">Recent Performance Log</h5>
                    <div class="bg-charcoal-900 rounded-xl overflow-hidden border border-white/5">
                        <table class="w-full text-left border-collapse text-xs">
                            <thead>
                                <tr class="bg-white/5 text-gray-400 font-semibold border-b border-white/5">
                                    <th class="p-3">Game</th>
                                    <th class="p-3">Score Achieved</th>
                                    <th class="p-3">Timestamp</th>
                                </tr>
                            </thead>
                            <tbody id="audit-timeline-body"></tbody>
                        </table>
                    </div>
                </div>

                <!-- Quick actions section -->
                <div class="bg-amber-500/5 border border-amber-500/10 p-4 rounded-xl flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                    <div>
                        <h6 class="text-sm font-bold text-amber-400">Danger Zone Operations</h6>
                        <p class="text-[11px] text-gray-400">Reset this player's scores, coin balance, and unlock badges, or delete this profile.</p>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <form method="POST" action="" onsubmit="return confirm('Wipe out all stats, levels, coins, and match scores for this player? This cannot be undone.')">
                            <input type="hidden" name="reset_stats_id" id="danger-reset-id" value="">
                            <button type="submit" class="bg-amber-600/10 border border-amber-600/30 text-amber-400 px-3 py-1.5 rounded text-xs font-semibold hover:bg-amber-600 hover:text-black transition-colors">
                                <i class="fa-solid fa-rotate mr-1"></i> Reset Stats
                            </button>
                        </form>
                        <form method="POST" action="" onsubmit="return confirm('Permanently delete this gamer profile, all achievements, and leaderboard entries? This action is absolute.')">
                            <input type="hidden" name="delete_user_id" id="danger-delete-id" value="">
                            <button type="submit" class="bg-red-600/10 border border-red-600/30 text-red-400 px-3 py-1.5 rounded text-xs font-semibold hover:bg-red-600 hover:text-white transition-colors">
                                <i class="fa-solid fa-trash mr-1"></i> Delete Player
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Edit Details Tab Content -->
            <div id="tab-content-edit" class="hidden">
                <form id="audit-edit-form" method="POST" action="" class="space-y-4">
                    <input type="hidden" name="edit_user_id" id="edit-form-user-id" value="">
                    
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-gray-400 uppercase mb-2">Display Name</label>
                            <input type="text" name="display_name" id="edit-display-name" class="w-full bg-charcoal-900 border border-white/10 rounded-lg p-2.5 text-white text-sm focus:border-gold-500 outline-none" required>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-400 uppercase mb-2">Unique Username</label>
                            <input type="text" name="username" id="edit-username" class="w-full bg-charcoal-900 border border-white/10 rounded-lg p-2.5 text-white text-sm focus:border-gold-500 outline-none" required pattern="^[a-zA-Z0-9_]{3,20}$">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-gray-400 uppercase mb-2">Email Address</label>
                            <input type="email" name="email" id="edit-email" class="w-full bg-charcoal-900 border border-white/10 rounded-lg p-2.5 text-white text-sm focus:border-gold-500 outline-none">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-400 uppercase mb-2">Country</label>
                            <input type="text" name="country" id="edit-country" class="w-full bg-charcoal-900 border border-white/10 rounded-lg p-2.5 text-white text-sm focus:border-gold-500 outline-none">
                        </div>
                    </div>

                    <div class="grid grid-cols-3 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-gray-400 uppercase mb-2">Level</label>
                            <input type="number" name="level" id="edit-level" class="w-full bg-charcoal-900 border border-white/10 rounded-lg p-2.5 text-white text-sm focus:border-gold-500 outline-none" required min="1">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-400 uppercase mb-2">XP</label>
                            <input type="number" name="xp" id="edit-xp" class="w-full bg-charcoal-900 border border-white/10 rounded-lg p-2.5 text-white text-sm focus:border-gold-500 outline-none" required min="0">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-400 uppercase mb-2">TG Coins</label>
                            <input type="number" name="coins" id="edit-coins" class="w-full bg-charcoal-900 border border-white/10 rounded-lg p-2.5 text-white text-sm focus:border-gold-500 outline-none" required min="0">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-gray-400 uppercase mb-2">Avatar Icon</label>
                            <select name="avatar" id="edit-avatar" class="w-full bg-charcoal-900 border border-white/10 rounded-lg p-2.5 text-white text-sm focus:border-gold-500 outline-none">
                                <option value="ninja">Ninja</option>
                                <option value="samurai">Samurai</option>
                                <option value="cyborg">Cyborg</option>
                                <option value="soldier">Soldier</option>
                                <option value="sniper">Sniper</option>
                                <option value="rebel">Rebel</option>
                                <option value="phantom">Phantom</option>
                                <option value="warlord">Warlord</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-400 uppercase mb-2">Status</label>
                            <select name="status" id="edit-status" class="w-full bg-charcoal-900 border border-white/10 rounded-lg p-2.5 text-white text-sm focus:border-gold-500 outline-none">
                                <option value="Active">Active</option>
                                <option value="Banned">Banned</option>
                            </select>
                        </div>
                    </div>

                    <div class="flex justify-end gap-3 pt-4 border-t border-white/10">
                        <button type="button" onclick="closeProfileAudit()" class="bg-charcoal-900 border border-white/10 text-white px-5 py-2.5 rounded-lg text-sm font-semibold hover:bg-charcoal-700 transition-colors">Cancel</button>
                        <button type="submit" class="bg-gold-500 text-black px-6 py-2.5 rounded-lg text-sm font-semibold hover:bg-gold-600 transition-colors">Save Profile Changes</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
function openProfileAudit(userId) {
    const modal = document.getElementById('profile-audit-modal');
    const loader = document.getElementById('modal-loading-state');
    const body = document.getElementById('modal-audit-body');
    
    modal.style.display = 'flex';
    loader.classList.remove('hidden');
    body.classList.add('hidden');
    
    switchTab('stats'); // Reset tab state
    
    fetch(`users.php?action=get_profile&user_id=${userId}`)
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            const u = data.user;
            
            // Set basic info
            document.getElementById('danger-reset-id').value = u.id;
            document.getElementById('danger-delete-id').value = u.id;
            document.getElementById('edit-form-user-id').value = u.id;
            
            document.getElementById('audit-display-name').innerText = u.display_name || u.username;
            document.getElementById('audit-username-line').innerText = `@${u.username} (${u.status})`;
            document.getElementById('audit-uuid-line').innerText = `UUID: ${u.fan_uuid}`;
            
            // Set Avatar Box
            const avIcons = {
                ninja: 'fa-user-ninja',
                samurai: 'fa-shield-halved',
                cyborg: 'fa-user-astronaut',
                soldier: 'fa-person-military-pointing',
                sniper: 'fa-crosshairs',
                rebel: 'fa-mask',
                phantom: 'fa-ghost',
                warlord: 'fa-crown'
            };
            const icon = avIcons[u.avatar] || 'fa-crown';
            document.getElementById('audit-avatar-box').innerHTML = `<i class="fa-solid ${icon} text-gold-500"></i>`;
            
            // Populate best scores grid
            const scoresGrid = document.getElementById('audit-scores-grid');
            scoresGrid.innerHTML = data.game_stats.map(g => {
                let scoreText = '-';
                if (g.best_score !== null) {
                    scoreText = g.slug === 'reflex' ? `${g.best_time_reflex} ms` : parseInt(g.best_score).toLocaleString();
                } else if (g.slug === 'reflex' && g.best_time_reflex !== null) {
                    scoreText = `${g.best_time_reflex} ms`;
                }
                return `
                    <div class="bg-charcoal-900 border border-white/5 p-3 rounded-lg text-center">
                        <div class="text-[10px] text-gray-500 font-bold uppercase tracking-wider">${g.title}</div>
                        <div class="text-sm font-bold text-gold-500 mt-1 font-mono">${scoreText}</div>
                    </div>
                `;
            }).join('');
            
            // Populate Timeline
            const timelineBody = document.getElementById('audit-timeline-body');
            if (data.timeline.length === 0) {
                timelineBody.innerHTML = `<tr><td colspan="3" class="p-4 text-center text-gray-500">No match records logged.</td></tr>`;
            } else {
                timelineBody.innerHTML = data.timeline.map(t => {
                    const dispScore = t.game_slug === 'reflex' ? `${t.score} ms` : parseInt(t.score).toLocaleString();
                    return `
                        <tr class="border-b border-white/5">
                            <td class="p-3 text-gray-300 font-semibold">${t.game_title}</td>
                            <td class="p-3 text-gold-500 font-bold font-mono">${dispScore}</td>
                            <td class="p-3 text-gray-500 font-mono text-[10px]">${t.created_at}</td>
                        </tr>
                    `;
                }).join('');
            }
            
            // Populate Edit Form fields
            document.getElementById('edit-display-name').value = u.display_name || '';
            document.getElementById('edit-username').value = u.username;
            document.getElementById('edit-email').value = u.email || '';
            document.getElementById('edit-country').value = u.country || '';
            document.getElementById('edit-level').value = u.level;
            document.getElementById('edit-xp').value = u.xp;
            document.getElementById('edit-coins').value = u.coins;
            document.getElementById('edit-avatar').value = u.avatar;
            document.getElementById('edit-status').value = u.status;
            
            loader.classList.add('hidden');
            body.classList.remove('hidden');
        } else {
            alert('Failed to load user profile details: ' + (data.error || 'Unknown error'));
            closeProfileAudit();
        }
    })
    .catch(err => {
        alert('Network error. Failed to query player database.');
        closeProfileAudit();
    });
}

function closeProfileAudit() {
    document.getElementById('profile-audit-modal').style.display = 'none';
}

function switchTab(tab) {
    const statsTab = document.getElementById('tab-content-stats');
    const editTab = document.getElementById('tab-content-edit');
    const statsBtn = document.getElementById('tab-btn-stats');
    const editBtn = document.getElementById('tab-btn-edit');
    
    if (tab === 'stats') {
        statsTab.classList.remove('hidden');
        editTab.classList.add('hidden');
        statsBtn.className = "px-4 py-2 text-sm font-semibold border-b-2 border-gold-500 text-gold-500 focus:outline-none";
        editBtn.className = "px-4 py-2 text-sm font-semibold border-b-2 border-transparent text-gray-400 hover:text-white focus:outline-none";
    } else {
        statsTab.classList.add('hidden');
        editTab.classList.remove('hidden');
        statsBtn.className = "px-4 py-2 text-sm font-semibold border-b-2 border-transparent text-gray-400 hover:text-white focus:outline-none";
        editBtn.className = "px-4 py-2 text-sm font-semibold border-b-2 border-gold-500 text-gold-500 focus:outline-none";
    }
}
</script>

<?php
require_once __DIR__ . '/../includes/footer.php';
?>
