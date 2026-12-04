<?php
// admin/index.php – Roster Players CRUD Console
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

// ─── ACTION: DELETE PLAYER ──────────────────────────────────────────────────
if ($action === 'delete' && $id > 0) {
    try {
        $stmt = $db->prepare("SELECT ign as game_tag, profile_image as image_url, banner_image as cover_banner FROM members WHERE id = ?");
        $stmt->execute([$id]);
        $player = $stmt->fetch();
        
        if ($player) {
            $game_tag = $player['game_tag'];
            
            // Delete files
            delete_uploaded_file($player['image_url']);
            delete_uploaded_file($player['cover_banner']);
            
            // Delete gallery images files
            $gal_stmt = $db->prepare("SELECT image_url FROM player_gallery WHERE player_id = ?");
            $gal_stmt->execute([$id]);
            while ($img = $gal_stmt->fetchColumn()) {
                delete_uploaded_file($img);
            }
            
            // Delete from DB (cascades automatically via foreign keys)
            $del_stmt = $db->prepare("DELETE FROM members WHERE id = ?");
            $del_stmt->execute([$id]);
            
            log_activity('Delete Player', "Deleted player profile: $game_tag");
            $_SESSION['flash_success'] = "Player '$game_tag' profile deleted successfully.";
        }
    } catch (PDOException $e) {
        $_SESSION['flash_error'] = "Error deleting player: " . $e->getMessage();
    }
    header("Location: index.php");
    exit;
}

// ─── ACTION: POST SAVE (CREATE / EDIT) ──────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($action === 'create' || $action === 'edit')) {
    $game_tag = trim($_POST['game_tag'] ?? '');
    $real_name = trim($_POST['real_name'] ?? '');
    $slug = trim($_POST['slug'] ?? '');
    $role = trim($_POST['role'] ?? '');
    $country = trim($_POST['country'] ?? 'India');
    $status = $_POST['status'] ?? 'Active';
    $game_title_id = intval($_POST['game_title_id'] ?? $_POST['division'] ?? 0);
    $join_date = !empty($_POST['join_date']) ? $_POST['join_date'] : null;
    $sort_order = intval($_POST['sort_order'] ?? 0);
    $is_igl        = isset($_POST['is_igl']) ? 1 : 0;
    $show_on_home  = isset($_POST['show_on_home']) ? 1 : 0;
    
    $experience = trim($_POST['experience'] ?? '');
    $biography = trim($_POST['biography'] ?? '');
    $previous_teams = trim($_POST['previous_teams'] ?? '');
    $liquipedia_url = trim($_POST['liquipedia_url'] ?? '');
    $achievements_text = trim($_POST['achievements_text'] ?? '');
    
    if (empty($game_tag)) {
        $error_msg = "Game Tag is required.";
    } else {
        try {
            $db->beginTransaction();
            
            // Format slug
            if (empty($slug)) {
                $slug = slugify($game_tag);
            } else {
                $slug = slugify($slug);
            }
            
            // Check unique slug
            $slug_stmt = $db->prepare("SELECT COUNT(*) FROM members WHERE slug = ? AND id != ?");
            $slug_stmt->execute([$slug, $id]);
            if ($slug_stmt->fetchColumn() > 0) {
                $slug .= '-' . time();
            }

            // Check unique IGN (ign / game_tag)
            $ign_stmt = $db->prepare("SELECT COUNT(*) FROM members WHERE ign = ? AND id != ?");
            $ign_stmt->execute([$game_tag, $id]);
            if ($ign_stmt->fetchColumn() > 0) {
                throw new Exception("A player with the Game Tag '" . htmlspecialchars($game_tag) . "' already exists.");
            }
            
            $image_url = $_POST['current_image'] ?? '';
            $cover_banner = $_POST['current_cover'] ?? '';
            
            // Handle Profile Image Upload
            if (isset($_FILES['player_image']) && $_FILES['player_image']['error'] === UPLOAD_ERR_OK) {
                if (!empty($image_url)) {
                    delete_uploaded_file($image_url);
                }
                $upload_res = handle_file_upload($_FILES['player_image'], 'players', true);
                if ($upload_res['success']) {
                    $image_url = $upload_res['file_url'];
                } else {
                    throw new Exception("Profile image upload failed: " . $upload_res['error']);
                }
            }
            
            // Handle Cover Banner Upload
            if (isset($_FILES['cover_banner_image']) && $_FILES['cover_banner_image']['error'] === UPLOAD_ERR_OK) {
                if (!empty($cover_banner)) {
                    delete_uploaded_file($cover_banner);
                }
                $upload_res = handle_file_upload($_FILES['cover_banner_image'], 'players/banners', true);
                if ($upload_res['success']) {
                    $cover_banner = $upload_res['file_url'];
                } else {
                    throw new Exception("Cover banner upload failed: " . $upload_res['error']);
                }
            }
            
            // 1. SAVE MAIN PLAYER RECORD
            $yt = trim($_POST['youtube'] ?? '');
            $ig = trim($_POST['instagram'] ?? '');
            $tw = trim($_POST['twitter'] ?? '');
            $fb = trim($_POST['facebook'] ?? '');
            $dc = trim($_POST['discord'] ?? '');
            $socials = [
                'youtube' => $yt,
                'instagram' => $ig,
                'twitter' => $tw,
                'facebook' => $fb,
                'discord' => $dc
            ];
            $social_links_json = json_encode($socials);
            $total_earnings = floatval($_POST['total_earnings'] ?? 0.00);

            // Fetch game title name
            $game_title_name = null;
            if ($game_title_id > 0) {
                $gt_stmt = $db->prepare("SELECT name FROM game_titles WHERE id = ?");
                $gt_stmt->execute([$game_title_id]);
                $game_title_name = $gt_stmt->fetchColumn() ?: null;
            }

            if ($action === 'create') {
                $stmt = $db->prepare("
                    INSERT INTO members (slug, ign, real_name, role, country, status, game_title_id, game_title, join_date, achievements, description, experience, biography, profile_image, banner_image, liquipedia_url, previous_teams, is_igl, sort_order, show_on_home, category, member_type, staff_role, earnings, social_links)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Player', 'Player', NULL, ?, ?)
                ");
                $stmt->execute([
                    $slug, $game_tag, $real_name, $role, $country, $status, $game_title_id, $game_title_name, $join_date, 
                    $achievements_text, $biography, $experience, $biography, $image_url, $cover_banner, 
                    $liquipedia_url, $previous_teams, $is_igl, $sort_order, $show_on_home, $total_earnings, $social_links_json
                ]);
                $player_id = $db->lastInsertId();
            } else {
                $stmt = $db->prepare("
                    UPDATE members SET 
                        slug = ?, ign = ?, real_name = ?, role = ?, country = ?, status = ?, game_title_id = ?, game_title = ?,
                        join_date = ?, achievements = ?, description = ?, experience = ?, biography = ?, 
                        profile_image = ?, banner_image = ?, liquipedia_url = ?, previous_teams = ?, is_igl = ?, sort_order = ?,
                        show_on_home = ?, member_type = 'Player', staff_role = NULL, earnings = ?, social_links = ?
                    WHERE id = ?
                ");
                $stmt->execute([
                    $slug, $game_tag, $real_name, $role, $country, $status, $game_title_id, $game_title_name, $join_date, 
                    $achievements_text, $biography, $experience, $biography, $image_url, $cover_banner, 
                    $liquipedia_url, $previous_teams, $is_igl, $sort_order, $show_on_home, $total_earnings, $social_links_json, $id
                ]);
                $player_id = $id;
            }
            
            // 2. SAVE CAREER STATISTICS
            $tournament_wins = intval($_POST['tournament_wins'] ?? 0);
            $mvp_awards = intval($_POST['mvp_awards'] ?? 0);
            $top_3_finishes = intval($_POST['top_3_finishes'] ?? 0);
            $matches_played = intval($_POST['matches_played'] ?? 0);
            $kill_record = intval($_POST['kill_record'] ?? 0);
            $damage_record = intval($_POST['damage_record'] ?? 0);
            $championship_titles = intval($_POST['championship_titles'] ?? 0);
            
            $stats_stmt = $db->prepare("
                INSERT INTO player_statistics (player_id, total_earnings, tournament_wins, mvp_awards, top_3_finishes, matches_played, kill_record, damage_record, championship_titles)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE 
                    total_earnings = VALUES(total_earnings), tournament_wins = VALUES(tournament_wins), 
                    mvp_awards = VALUES(mvp_awards), top_3_finishes = VALUES(top_3_finishes), 
                    matches_played = VALUES(matches_played), kill_record = VALUES(kill_record), 
                    damage_record = VALUES(damage_record), championship_titles = VALUES(championship_titles)
            ");
            $stats_stmt->execute([$player_id, $total_earnings, $tournament_wins, $mvp_awards, $top_3_finishes, $matches_played, $kill_record, $damage_record, $championship_titles]);
            
            // 3. SAVE SOCIAL LINKS
            $soc_stmt = $db->prepare("
                INSERT INTO player_social_links (player_id, youtube, instagram, twitter, facebook, discord)
                VALUES (?, ?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE 
                    youtube = VALUES(youtube), instagram = VALUES(instagram), 
                    twitter = VALUES(twitter), facebook = VALUES(facebook), discord = VALUES(discord)
            ");
            $soc_stmt->execute([$player_id, $yt, $ig, $tw, $fb, $dc]);
            
            // 4. SAVE RELATIONAL ACHIEVEMENTS
            $db->prepare("DELETE FROM player_achievements WHERE player_id = ?")->execute([$player_id]);
            if (!empty($_POST['ach_names'])) {
                $ach_insert = $db->prepare("INSERT INTO player_achievements (player_id, achievement_name, description) VALUES (?, ?, ?)");
                foreach ($_POST['ach_names'] as $idx => $ach_name) {
                    $ach_name = trim($ach_name);
                    $ach_desc = trim($_POST['ach_descs'][$idx] ?? '');
                    if (!empty($ach_name)) {
                        $ach_insert->execute([$player_id, $ach_name, $ach_desc]);
                    }
                }
            }
            
            // 5. SAVE RELATIONAL TOURNAMENTS
            $db->prepare("DELETE FROM player_tournaments WHERE player_id = ?")->execute([$player_id]);
            if (!empty($_POST['tour_names'])) {
                $tour_insert = $db->prepare("INSERT INTO player_tournaments (player_id, tournament_name, tournament_date, placement, team_name, prize_money) VALUES (?, ?, ?, ?, ?, ?)");
                foreach ($_POST['tour_names'] as $idx => $tour_name) {
                    $tour_name = trim($tour_name);
                    $tour_date = $_POST['tour_dates'][$idx] ?? '';
                    $tour_placement = trim($_POST['tour_placements'][$idx] ?? '1st');
                    $tour_team = trim($_POST['tour_teams'][$idx] ?? 'Total Gaming Esports');
                    $tour_prize = floatval($_POST['tour_prizes'][$idx] ?? 0.00);
                    if (!empty($tour_name) && !empty($tour_date)) {
                        $tour_insert->execute([$player_id, $tour_name, $tour_date, $tour_placement, $tour_team, $tour_prize]);
                    }
                }
            }
            
            // 5.5 SAVE RELATIONAL TIMELINE
            $db->prepare("DELETE FROM player_timeline WHERE player_id = ?")->execute([$player_id]);
            if (!empty($_POST['timeline_years'])) {
                $time_insert = $db->prepare("INSERT INTO player_timeline (player_id, milestone_year, description) VALUES (?, ?, ?)");
                foreach ($_POST['timeline_years'] as $idx => $t_year) {
                    $t_year = trim($t_year);
                    $t_desc = trim($_POST['timeline_descs'][$idx] ?? '');
                    if (!empty($t_year) && !empty($t_desc)) {
                        $time_insert->execute([$player_id, $t_year, $t_desc]);
                    }
                }
            }
            
            // 6. DELETE SELECTED GALLERY IMAGES
            if (!empty($_POST['delete_gallery'])) {
                $get_gal = $db->prepare("SELECT image_url FROM player_gallery WHERE id = ?");
                $del_gal = $db->prepare("DELETE FROM player_gallery WHERE id = ?");
                foreach ($_POST['delete_gallery'] as $gal_id) {
                    $get_gal->execute([$gal_id]);
                    $gal_file = $get_gal->fetchColumn();
                    if ($gal_file) {
                        delete_uploaded_file($gal_file);
                    }
                    $del_gal->execute([$gal_id]);
                }
            }
            
            // 7. UPLOAD NEW GALLERY IMAGES
            if (isset($_FILES['gallery_images'])) {
                $files = $_FILES['gallery_images'];
                $count = count($files['name']);
                $gal_insert = $db->prepare("INSERT INTO player_gallery (player_id, image_url) VALUES (?, ?)");
                for ($i = 0; $i < $count; $i++) {
                    if ($files['error'][$i] === UPLOAD_ERR_OK) {
                        $file_arr = [
                            'name' => $files['name'][$i],
                            'type' => $files['type'][$i],
                            'tmp_name' => $files['tmp_name'][$i],
                            'error' => $files['error'][$i],
                            'size' => $files['size'][$i]
                        ];
                        $upload_res = handle_file_upload($file_arr, 'players/gallery', true);
                        if ($upload_res['success']) {
                            $gal_insert->execute([$player_id, $upload_res['file_url']]);
                        }
                    }
                }
            }
            
            $db->commit();
            log_activity('Save Player', "Saved roster player details: $game_tag");
            $_SESSION['flash_success'] = "Athlete profile saved successfully!";
            header("Location: index.php");
            exit;
            
        } catch (Exception $e) {
            $db->rollBack();
            $error_msg = "Error: " . $e->getMessage();
        }
    }
}

// Ranks / Flash Messages loading
if (isset($_SESSION['flash_success'])) {
    $success_msg = $_SESSION['flash_success'];
    unset($_SESSION['flash_success']);
}
if (isset($_SESSION['flash_error'])) {
    $error_msg = $_SESSION['flash_error'];
    unset($_SESSION['flash_error']);
}

// Fetch player edit profiles
$player_data = null;
$player_stats = [];
$player_socials = [];
$player_achievements = [];
$player_tournaments = [];
$player_timeline = [];
$player_gallery = [];

if ($action === 'edit' && $id > 0) {
    $stmt = $db->prepare("SELECT * FROM members WHERE id = ?");
    $stmt->execute([$id]);
    $player_data = $stmt->fetch();
    if ($player_data) {
        // Map members table columns to view expected variables
        $player_data['game_tag'] = $player_data['ign'];
        $player_data['image_url'] = $player_data['profile_image'];
        $player_data['cover_banner'] = $player_data['banner_image'];

        // stats
        $stats_stmt = $db->prepare("SELECT * FROM player_statistics WHERE player_id = ?");
        $stats_stmt->execute([$id]);
        $player_stats = $stats_stmt->fetch() ?: [];
        
        // socials
        $soc_stmt = $db->prepare("SELECT * FROM player_social_links WHERE player_id = ?");
        $soc_stmt->execute([$id]);
        $player_socials = $soc_stmt->fetch() ?: [];
        
        // achievements
        $ach_stmt = $db->prepare("SELECT * FROM player_achievements WHERE player_id = ? ORDER BY id ASC");
        $ach_stmt->execute([$id]);
        $player_achievements = $ach_stmt->fetchAll();
        
        // tournaments
        $tour_stmt = $db->prepare("SELECT * FROM player_tournaments WHERE player_id = ? ORDER BY tournament_date DESC");
        $tour_stmt->execute([$id]);
        $player_tournaments = $tour_stmt->fetchAll();
        
        // timeline
        $time_stmt = $db->prepare("SELECT * FROM player_timeline WHERE player_id = ? ORDER BY milestone_year DESC, id ASC");
        $time_stmt->execute([$id]);
        $player_timeline = $time_stmt->fetchAll();
        
        // gallery
        $gal_stmt = $db->prepare("SELECT * FROM player_gallery WHERE player_id = ? ORDER BY id ASC");
        $gal_stmt->execute([$id]);
        $player_gallery = $gal_stmt->fetchAll();
    } else {
        $error_msg = "Player profile not found.";
        $action = 'list';
    }
}

// Fetch list roster
$players_list = [];
$game_titles = $db->query("SELECT * FROM game_titles ORDER BY name ASC")->fetchAll();
if ($action === 'list') {
    $players_list = $db->query("SELECT m.*, g.name as game_name FROM members m LEFT JOIN game_titles g ON m.game_title_id = g.id WHERE m.category = 'Player' ORDER BY m.game_title_id, m.sort_order ASC")->fetchAll();
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-3xl font-heading text-white tracking-wider">
                <?php if ($action === 'create'): ?>ADD ATHLETE PROFILE
                <?php elseif ($action === 'edit'): ?>EDIT ATHLETE: <?= htmlspecialchars($player_data['game_tag']) ?>
                <?php else: ?>ESPORTS ATHLETE ROSTER
                <?php endif; ?>
            </h1>
            <p class="text-xs text-gray-400">Manage competitive team players, earnings, tournaments, achievements, and gallery assets.</p>
        </div>
        <?php if ($action === 'list'): ?>
            <a href="index.php?action=create" class="bg-gold-500 hover:bg-gold-400 text-black font-semibold text-xs py-2.5 px-4 rounded-lg flex items-center gap-2 transition-colors">
                <i class="fa-solid fa-plus"></i> ADD ATHLETE
            </a>
        <?php else: ?>
            <a href="index.php" class="bg-charcoal-800 border border-gray-700 hover:bg-charcoal-700 text-white text-xs py-2.5 px-4 rounded-lg flex items-center gap-2 transition-colors">
                <i class="fa-solid fa-arrow-left"></i> BACK TO ROSTER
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
                            <th>Avatar</th>
                            <th>Game Tag / IGN</th>
                            <th>Real Name</th>
                            <th>Role / Title</th>
                            <th>Game Title</th>
                            <th>Status</th>
                            <th>Sort Order</th>
                            <th class="text-center">Show on Home</th>
                            <th class="text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($players_list as $p): ?>
                            <tr>
                                <td class="py-3 px-4">
                                    <div class="h-10 w-10 bg-charcoal-900 border border-gold-500/20 rounded-full flex items-center justify-center overflow-hidden">
                                        <?php if (!empty($p['profile_image'])): ?>
                                            <img src="<?= BASE_URL . '/' . $p['profile_image'] ?>" alt="" class="h-full w-full object-cover">
                                        <?php else: ?>
                                            <span class="text-xs text-gold-500 font-bold font-mono"><?= substr($p['ign'], 0, 2) ?></span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td class="py-3 px-4 font-bold text-white">
                                    <?= htmlspecialchars($p['ign']) ?>
                                    <?php if ($p['is_igl']): ?>
                                        <span class="text-gold-500 ml-1.5" title="Captain / IGL"><i class="fa-solid fa-crown text-xs"></i></span>
                                    <?php endif; ?>
                                </td>
                                <td class="py-3 px-4 text-gray-300"><?= htmlspecialchars($p['real_name'] ?? '') ?></td>
                                <td class="py-3 px-4 text-gray-400 text-sm"><span class="bg-charcoal-700 px-2 py-0.5 rounded text-xs text-gold-400 font-medium"><?= htmlspecialchars($p['role'] ?? 'Player') ?></span></td>
                                <td class="py-3 px-4 text-gray-300 font-semibold"><?= htmlspecialchars($p['game_name'] ?? 'None') ?></td>
                                <td class="py-3 px-4 text-xs">
                                    <span class="inline-block px-2 py-0.5 rounded font-semibold uppercase tracking-wider <?= ($p['status'] === 'Active') ? 'bg-green-500/10 text-green-400 border border-green-500/20' : 'bg-gray-500/10 text-gray-400 border border-gray-500/20' ?>">
                                        <?= htmlspecialchars($p['status']) ?>
                                    </span>
                                </td>
                                <td class="py-3 px-4 text-gray-400"><?= $p['sort_order'] ?></td>
                                <td class="py-3 px-4 text-center">
                                    <button
                                        type="button"
                                        class="home-toggle-btn inline-flex items-center gap-1.5 px-2.5 py-1 rounded text-xs font-semibold border transition-all duration-200 <?= $p['show_on_home'] ? 'bg-gold-500/15 text-gold-400 border-gold-500/30 hover:bg-gold-500/25' : 'bg-gray-700/30 text-gray-500 border-gray-600/30 hover:bg-gray-600/30' ?>"
                                        data-id="<?= $p['id'] ?>"
                                        data-state="<?= $p['show_on_home'] ? '1' : '0' ?>"
                                        title="<?= $p['show_on_home'] ? 'Shown on Home – click to hide' : 'Hidden from Home – click to show' ?>">
                                        <i class="fa-solid <?= $p['show_on_home'] ? 'fa-house-circle-check' : 'fa-house-circle-xmark' ?> text-[11px]"></i>
                                        <span><?= $p['show_on_home'] ? 'Visible' : 'Hidden' ?></span>
                                    </button>
                                </td>
                                <td class="py-3 px-4 text-right space-x-2">
                                    <a href="<?= BASE_URL ?>/player/<?= htmlspecialchars($p['slug']) ?>" target="_blank" class="text-xs text-gold-500 hover:text-white bg-gold-500/10 border border-gold-500/20 hover:bg-gold-500 px-2.5 py-1 rounded transition-colors inline-block">
                                        <i class="fa-solid fa-eye"></i> View Profile
                                    </a>
                                    <a href="index.php?action=edit&id=<?= $p['id'] ?>" class="text-xs text-blue-400 hover:text-white bg-blue-500/10 border border-blue-500/20 hover:bg-blue-500 px-2.5 py-1 rounded transition-colors inline-block">
                                        <i class="fa-solid fa-pen-to-square"></i> Edit
                                    </a>
                                    <a href="index.php?action=delete&id=<?= $p['id'] ?>" onclick="return confirm('Are you sure you want to delete athlete profile <?= htmlspecialchars($p['ign']) ?>? This cannot be undone.')" class="text-xs text-red-400 hover:text-white bg-red-500/10 border border-red-500/20 hover:bg-red-500 px-2.5 py-1 rounded transition-colors inline-block">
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

    <!-- CREATE / EDIT MODE (TABBED FORM) -->
    <?php if ($action === 'create' || $action === 'edit'): ?>
        <div class="bg-charcoal-800 border border-gold-500/10 rounded-xl p-6">
            
            <form action="" method="POST" enctype="multipart/form-data" class="space-y-6">
                <?php if ($action === 'edit'): ?>
                    <input type="hidden" name="current_image" value="<?= htmlspecialchars($player_data['image_url'] ?? '') ?>">
                    <input type="hidden" name="current_cover" value="<?= htmlspecialchars($player_data['cover_banner'] ?? '') ?>">
                <?php endif; ?>

                <!-- Form Tabs Navigation -->
                <div class="border-b border-gray-700/50 mb-6 flex gap-4 overflow-x-auto pb-1.5 scrollbar-thin">
                    <button type="button" onclick="switchFormTab('basic')" class="tab-form-btn border-b-2 border-gold-500 text-gold-500 font-bold pb-2 text-xs uppercase tracking-wider shrink-0 transition-all duration-150">Basic Info</button>
                    <button type="button" onclick="switchFormTab('media')" class="tab-form-btn border-b-2 border-transparent text-gray-400 pb-2 text-xs uppercase tracking-wider shrink-0 transition-all duration-150">Media Assets</button>
                    <button type="button" onclick="switchFormTab('stats')" class="tab-form-btn border-b-2 border-transparent text-gray-400 pb-2 text-xs uppercase tracking-wider shrink-0 transition-all duration-150">Career Stats</button>
                    <button type="button" onclick="switchFormTab('socials')" class="tab-form-btn border-b-2 border-transparent text-gray-400 pb-2 text-xs uppercase tracking-wider shrink-0 transition-all duration-150">Social Links</button>
                    <button type="button" onclick="switchFormTab('achievements')" class="tab-form-btn border-b-2 border-transparent text-gray-400 pb-2 text-xs uppercase tracking-wider shrink-0 transition-all duration-150">Achievements</button>
                    <button type="button" onclick="switchFormTab('tournaments')" class="tab-form-btn border-b-2 border-transparent text-gray-400 pb-2 text-xs uppercase tracking-wider shrink-0 transition-all duration-150">Tournaments</button>
                    <button type="button" onclick="switchFormTab('timeline')" class="tab-form-btn border-b-2 border-transparent text-gray-400 pb-2 text-xs uppercase tracking-wider shrink-0 transition-all duration-150">Timeline</button>
                    <button type="button" onclick="switchFormTab('gallery')" class="tab-form-btn border-b-2 border-transparent text-gray-400 pb-2 text-xs uppercase tracking-wider shrink-0 transition-all duration-150">Gallery</button>
                </div>

                <!-- ─── TAB 1: BASIC INFO ──────────────────────────────────── -->
                <div id="tab-content-basic" class="tab-content-pane space-y-5">
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                        <div>
                            <label class="block text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">Game Tag (IGN) *</label>
                            <input type="text" name="game_tag" value="<?= htmlspecialchars($player_data['game_tag'] ?? '') ?>" required
                                class="w-full px-4 py-2.5 bg-charcoal-900 border border-gray-700/50 rounded-lg text-white text-sm focus:outline-none focus:border-gold-500">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">Real Name</label>
                            <input type="text" name="real_name" value="<?= htmlspecialchars($player_data['real_name'] ?? '') ?>"
                                class="w-full px-4 py-2.5 bg-charcoal-900 border border-gray-700/50 rounded-lg text-white text-sm focus:outline-none focus:border-gold-500">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">SEO Profile Slug (Unique, e.g. 'aztec')</label>
                            <input type="text" name="slug" value="<?= htmlspecialchars($player_data['slug'] ?? '') ?>" placeholder="leave blank to auto-generate"
                                class="w-full px-4 py-2.5 bg-charcoal-900 border border-gray-700/50 rounded-lg text-white text-sm focus:outline-none focus:border-gold-500 font-mono">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">Role / Title</label>
                            <input type="text" name="role" value="<?= htmlspecialchars($player_data['role'] ?? '') ?>" placeholder="e.g. Captain / IGL"
                                class="w-full px-4 py-2.5 bg-charcoal-900 border border-gray-700/50 rounded-lg text-white text-sm focus:outline-none focus:border-gold-500">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">Country / Nationality</label>
                            <input type="text" name="country" value="<?= htmlspecialchars($player_data['country'] ?? 'India') ?>"
                                class="w-full px-4 py-2.5 bg-charcoal-900 border border-gray-700/50 rounded-lg text-white text-sm focus:outline-none focus:border-gold-500">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">Status</label>
                            <select name="status" class="w-full px-4 py-2.5 bg-charcoal-900 border border-gray-700/50 rounded-lg text-white text-sm focus:outline-none focus:border-gold-500">
                                <option value="Active" <?= (($player_data['status'] ?? '') === 'Active') ? 'selected' : '' ?>>Active</option>
                                <option value="Substitute" <?= (($player_data['status'] ?? '') === 'Substitute') ? 'selected' : '' ?>>Substitute</option>
                                <option value="Inactive" <?= (($player_data['status'] ?? '') === 'Inactive') ? 'selected' : '' ?>>Inactive</option>
                                <option value="Former" <?= (($player_data['status'] ?? '') === 'Former') ? 'selected' : '' ?>>Former</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">Game Title</label>
                            <select name="game_title_id" class="w-full px-4 py-2.5 bg-charcoal-900 border border-gray-700/50 rounded-lg text-white text-sm focus:outline-none focus:border-gold-500">
                                <?php foreach ($game_titles as $gt): ?>
                                    <option value="<?= $gt['id'] ?>" <?= (($player_data['game_title_id'] ?? '') == $gt['id']) ? 'selected' : '' ?>><?= htmlspecialchars($gt['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">Join Date</label>
                            <input type="date" name="join_date" value="<?= htmlspecialchars($player_data['join_date'] ?? '') ?>"
                                class="w-full px-4 py-2.5 bg-charcoal-900 border border-gray-700/50 rounded-lg text-white text-sm focus:outline-none focus:border-gold-500">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">Sort Priority (Sort Order)</label>
                            <input type="number" name="sort_order" value="<?= htmlspecialchars($player_data['sort_order'] ?? '0') ?>"
                                class="w-full px-4 py-2.5 bg-charcoal-900 border border-gray-700/50 rounded-lg text-white text-sm focus:outline-none focus:border-gold-500 font-mono">
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-x-8 gap-y-3 pt-2">
                        <div class="flex items-center gap-2">
                            <input type="checkbox" name="is_igl" id="is_igl" value="1" <?= (!empty($player_data['is_igl'])) ? 'checked' : '' ?>
                                class="h-4 w-4 rounded border-gray-700 bg-charcoal-900 text-gold-500 focus:ring-0">
                            <label for="is_igl" class="text-xs font-semibold text-gray-300 uppercase tracking-wider cursor-pointer">Mark as In-Game Leader (IGL) / Captain</label>
                        </div>
                        <div class="flex items-center gap-2">
                            <input type="checkbox" name="show_on_home" id="show_on_home" value="1"
                                <?= (isset($player_data['show_on_home']) ? (int)$player_data['show_on_home'] : 1) ? 'checked' : '' ?>
                                class="h-4 w-4 rounded border-gray-700 bg-charcoal-900 text-gold-500 focus:ring-0">
                            <label for="show_on_home" class="text-xs font-semibold text-gray-300 uppercase tracking-wider cursor-pointer">
                                <i class="fa-solid fa-house text-gold-500 mr-1"></i> Show on Home Page (Meet the Fleet section)
                            </label>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                        <div>
                            <label class="block text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">Years of Experience / Tagline</label>
                            <input type="text" name="experience" value="<?= htmlspecialchars($player_data['experience'] ?? '3 Years Pro') ?>" placeholder="e.g. 5 Years Pro"
                                class="w-full px-4 py-2.5 bg-charcoal-900 border border-gray-700/50 rounded-lg text-white text-sm focus:outline-none focus:border-gold-500">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">Previous Teams / History (Comma-separated)</label>
                            <input type="text" name="previous_teams" value="<?= htmlspecialchars($player_data['previous_teams'] ?? '') ?>" placeholder="e.g. S8UL, GodLike, Chemin"
                                class="w-full px-4 py-2.5 bg-charcoal-900 border border-gray-700/50 rounded-lg text-white text-sm focus:outline-none focus:border-gold-500">
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">Liquipedia URL Reference</label>
                        <input type="url" name="liquipedia_url" value="<?= htmlspecialchars($player_data['liquipedia_url'] ?? '') ?>" placeholder="https://liquipedia.net/freefire/Player"
                            class="w-full px-4 py-2.5 bg-charcoal-900 border border-gray-700/50 rounded-lg text-white text-sm focus:outline-none focus:border-gold-500 font-mono">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">Achievements Highlights (Comma-separated, visible on preview cards)</label>
                        <input type="text" name="achievements_text" value="<?= htmlspecialchars($player_data['achievements'] ?? '') ?>" placeholder="e.g. MVP, Best IGL, Damage Dealer"
                            class="w-full px-4 py-2.5 bg-charcoal-900 border border-gray-700/50 rounded-lg text-white text-sm focus:outline-none focus:border-gold-500">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">Full Biography Description</label>
                        <textarea name="biography" rows="6" placeholder="Write full details about the athlete's gaming career, playstyle and journey..."
                            class="w-full px-4 py-3 bg-charcoal-900 border border-gray-700/50 rounded-lg text-white text-sm focus:outline-none focus:border-gold-500"><?= htmlspecialchars($player_data['biography'] ?? '') ?></textarea>
                    </div>
                </div>

                <!-- ─── TAB 2: MEDIA ASSETS ────────────────────────────────── -->
                <div id="tab-content-media" class="tab-content-pane hidden space-y-5">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <!-- Profile Image Avatar -->
                        <div class="border border-gray-700/50 bg-charcoal-900 rounded-xl p-5 text-center flex flex-col items-center justify-center">
                            <span class="text-xs text-gray-400 font-semibold mb-3 uppercase tracking-wider">Athlete Portrait Image</span>
                            
                            <div class="h-44 w-44 bg-black border border-gold-500/20 rounded-full flex items-center justify-center overflow-hidden mb-4 relative group">
                                <?php if ($action === 'edit' && !empty($player_data['image_url'])): ?>
                                    <img id="avatar-preview" src="<?= BASE_URL . '/' . $player_data['image_url'] ?>" alt="" class="h-full w-full object-cover">
                                <?php else: ?>
                                    <div id="avatar-placeholder" class="text-center text-gray-600">
                                        <i class="fa-solid fa-user-secret text-5xl"></i>
                                        <p class="text-[10px] mt-1.5">No Portrait</p>
                                    </div>
                                    <img id="avatar-preview" src="" alt="" class="h-full w-full object-cover hidden">
                                <?php endif; ?>
                            </div>

                            <input type="file" name="player_image" accept=".webp, .png, .jpg, .jpeg" onchange="previewAvatar(this)"
                                class="w-full bg-charcoal-800 border border-gray-700/50 rounded-lg text-xs text-gray-400 file:py-1.5 file:px-3 file:border-0 file:rounded-l-lg file:bg-gold-500 file:text-black file:font-semibold hover:file:bg-gold-400 cursor-pointer">
                            <p class="text-[9px] text-gray-500 mt-2">Translucent/Cutout portrait (PNG/WebP recommended).</p>
                        </div>

                        <!-- Cover Banner -->
                        <div class="border border-gray-700/50 bg-charcoal-900 rounded-xl p-5 text-center flex flex-col items-center justify-center">
                            <span class="text-xs text-gray-400 font-semibold mb-3 uppercase tracking-wider">Cover Banner Wallpaper</span>
                            
                            <div class="w-full h-44 bg-black border border-gold-500/20 rounded-lg flex items-center justify-center overflow-hidden mb-4 relative group">
                                <?php if ($action === 'edit' && !empty($player_data['cover_banner'])): ?>
                                    <img id="banner-preview" src="<?= BASE_URL . '/' . $player_data['cover_banner'] ?>" alt="" class="h-full w-full object-cover">
                                <?php else: ?>
                                    <div id="banner-placeholder" class="text-center text-gray-600">
                                        <i class="fa-solid fa-images text-5xl"></i>
                                        <p class="text-[10px] mt-1.5">No Cover Banner</p>
                                    </div>
                                    <img id="banner-preview" src="" alt="" class="h-full w-full object-cover hidden">
                                <?php endif; ?>
                            </div>

                            <input type="file" name="cover_banner_image" accept=".webp, .png, .jpg, .jpeg" onchange="previewBanner(this)"
                                class="w-full bg-charcoal-800 border border-gray-700/50 rounded-lg text-xs text-gray-400 file:py-1.5 file:px-3 file:border-0 file:rounded-l-lg file:bg-gold-500 file:text-black file:font-semibold hover:file:bg-gold-400 cursor-pointer">
                            <p class="text-[9px] text-gray-500 mt-2">Wide wallpaper background (1200x500 WebP recommended).</p>
                        </div>
                    </div>
                </div>

                <!-- ─── TAB 3: CAREER METRICS ──────────────────────────────── -->
                <div id="tab-content-stats" class="tab-content-pane hidden space-y-5">
                    <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-5">
                        <div>
                            <label class="block text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">Total Career Earnings (₹)</label>
                            <input type="number" step="0.01" name="total_earnings" value="<?= htmlspecialchars($player_stats['total_earnings'] ?? '0.00') ?>" required
                                class="w-full px-4 py-2.5 bg-charcoal-900 border border-gold-500/20 rounded-lg text-gold-500 font-bold text-sm focus:outline-none focus:border-gold-500 font-mono">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">Tournament Wins Count</label>
                            <input type="number" name="tournament_wins" value="<?= htmlspecialchars($player_stats['tournament_wins'] ?? '0') ?>" required
                                class="w-full px-4 py-2.5 bg-charcoal-900 border border-gray-700/50 rounded-lg text-white text-sm focus:outline-none focus:border-gold-500 font-mono">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">MVP Medals Count</label>
                            <input type="number" name="mvp_awards" value="<?= htmlspecialchars($player_stats['mvp_awards'] ?? '0') ?>" required
                                class="w-full px-4 py-2.5 bg-charcoal-900 border border-gray-700/50 rounded-lg text-white text-sm focus:outline-none focus:border-gold-500 font-mono">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">Top 3 Finishes Count</label>
                            <input type="number" name="top_3_finishes" value="<?= htmlspecialchars($player_stats['top_3_finishes'] ?? '0') ?>" required
                                class="w-full px-4 py-2.5 bg-charcoal-900 border border-gray-700/50 rounded-lg text-white text-sm focus:outline-none focus:border-gold-500 font-mono">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">Matches Played Count</label>
                            <input type="number" name="matches_played" value="<?= htmlspecialchars($player_stats['matches_played'] ?? '0') ?>" required
                                class="w-full px-4 py-2.5 bg-charcoal-900 border border-gray-700/50 rounded-lg text-white text-sm focus:outline-none focus:border-gold-500 font-mono">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">Kill Record Count</label>
                            <input type="number" name="kill_record" value="<?= htmlspecialchars($player_stats['kill_record'] ?? '0') ?>" required
                                class="w-full px-4 py-2.5 bg-charcoal-900 border border-gray-700/50 rounded-lg text-white text-sm focus:outline-none focus:border-gold-500 font-mono">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">Damage Record Count</label>
                            <input type="number" name="damage_record" value="<?= htmlspecialchars($player_stats['damage_record'] ?? '0') ?>" required
                                class="w-full px-4 py-2.5 bg-charcoal-900 border border-gray-700/50 rounded-lg text-white text-sm focus:outline-none focus:border-gold-500 font-mono">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">Championship Titles Count</label>
                            <input type="number" name="championship_titles" value="<?= htmlspecialchars($player_stats['championship_titles'] ?? '0') ?>" required
                                class="w-full px-4 py-2.5 bg-charcoal-900 border border-gray-700/50 rounded-lg text-white text-sm focus:outline-none focus:border-gold-500 font-mono">
                        </div>
                    </div>
                </div>

                <!-- ─── TAB 4: SOCIAL CHANNELS ─────────────────────────────── -->
                <div id="tab-content-socials" class="tab-content-pane hidden space-y-5">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                        <div>
                            <label class="block text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2"><i class="fab fa-youtube text-red-500 mr-1.5"></i> YouTube Channel Link</label>
                            <input type="url" name="youtube" value="<?= htmlspecialchars($player_socials['youtube'] ?? '') ?>" placeholder="https://youtube.com/@channel"
                                class="w-full px-4 py-2.5 bg-charcoal-900 border border-gray-700/50 rounded-lg text-white text-sm focus:outline-none focus:border-gold-500 font-mono">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2"><i class="fab fa-instagram text-pink-500 mr-1.5"></i> Instagram Profile Link</label>
                            <input type="url" name="instagram" value="<?= htmlspecialchars($player_socials['instagram'] ?? '') ?>" placeholder="https://instagram.com/profile"
                                class="w-full px-4 py-2.5 bg-charcoal-900 border border-gray-700/50 rounded-lg text-white text-sm focus:outline-none focus:border-gold-500 font-mono">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2"><i class="fab fa-twitter text-blue-400 mr-1.5"></i> X (Twitter) Profile Link</label>
                            <input type="url" name="twitter" value="<?= htmlspecialchars($player_socials['twitter'] ?? '') ?>" placeholder="https://twitter.com/username"
                                class="w-full px-4 py-2.5 bg-charcoal-900 border border-gray-700/50 rounded-lg text-white text-sm focus:outline-none focus:border-gold-500 font-mono">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2"><i class="fab fa-facebook text-blue-600 mr-1.5"></i> Facebook Page Link</label>
                            <input type="url" name="facebook" value="<?= htmlspecialchars($player_socials['facebook'] ?? '') ?>" placeholder="https://facebook.com/page"
                                class="w-full px-4 py-2.5 bg-charcoal-900 border border-gray-700/50 rounded-lg text-white text-sm focus:outline-none focus:border-gold-500 font-mono">
                        </div>
                        <div class="md:col-span-2">
                            <label class="block text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2"><i class="fab fa-discord text-indigo-500 mr-1.5"></i> Discord Community Invite Link</label>
                            <input type="url" name="discord" value="<?= htmlspecialchars($player_socials['discord'] ?? '') ?>" placeholder="https://discord.gg/invite"
                                class="w-full px-4 py-2.5 bg-charcoal-900 border border-gray-700/50 rounded-lg text-white text-sm focus:outline-none focus:border-gold-500 font-mono">
                        </div>
                    </div>
                </div>

                <!-- ─── TAB 5: INDIVIDUAL ACHIEVEMENTS (REPEATER) ───────────── -->
                <div id="tab-content-achievements" class="tab-content-pane hidden space-y-5">
                    <div class="flex justify-between items-center border-b border-gray-700/30 pb-2">
                        <span class="text-xs text-gray-400 uppercase font-semibold">Trophies &amp; Honour Roll achievements list</span>
                        <button type="button" onclick="addAchievementRow()" class="bg-gold-500 hover:bg-gold-400 text-black font-semibold text-xs py-1.5 px-3 rounded flex items-center gap-1.5 transition-colors">
                            <i class="fa-solid fa-plus"></i> ADD ROW
                        </button>
                    </div>

                    <div id="achievements-container" class="space-y-3">
                        <?php foreach ($player_achievements as $ach): ?>
                            <div class="flex gap-3 achievement-row">
                                <input type="text" name="ach_names[]" value="<?= htmlspecialchars($ach['achievement_name']) ?>" placeholder="e.g. Best Sniper" required
                                    class="w-1/3 px-4 py-2 bg-charcoal-900 border border-gray-700/50 rounded-lg text-white text-sm focus:outline-none focus:border-gold-500">
                                <input type="text" name="ach_descs[]" value="<?= htmlspecialchars($ach['description']) ?>" placeholder="e.g. Free Fire Championship 2025"
                                    class="w-2/3 px-4 py-2 bg-charcoal-900 border border-gray-700/50 rounded-lg text-white text-sm focus:outline-none focus:border-gold-500">
                                <button type="button" onclick="this.parentElement.remove()" class="bg-red-500/10 text-red-400 border border-red-500/20 hover:bg-red-500 hover:text-white p-2.5 rounded transition-colors">
                                    <i class="fa-solid fa-trash"></i>
                                </button>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- ─── TAB 6: TOURNAMENTS (REPEATER) ──────────────────────── -->
                <div id="tab-content-tournaments" class="tab-content-pane hidden space-y-5">
                    <div class="flex justify-between items-center border-b border-gray-700/30 pb-2">
                        <span class="text-xs text-gray-400 uppercase font-semibold">Athlete Tournament Placement History</span>
                        <button type="button" onclick="addTournamentRow()" class="bg-gold-500 hover:bg-gold-400 text-black font-semibold text-xs py-1.5 px-3 rounded flex items-center gap-1.5 transition-colors">
                            <i class="fa-solid fa-plus"></i> ADD TOURNAMENT
                        </button>
                    </div>

                    <div id="tournaments-container" class="space-y-4">
                        <?php foreach ($player_tournaments as $t): ?>
                            <div class="grid grid-cols-1 sm:grid-cols-5 gap-3 tournament-row bg-charcoal-950 p-4 border border-gray-700/20 rounded-lg relative">
                                <div class="sm:col-span-2">
                                    <label class="block text-[10px] text-gray-500 uppercase tracking-wider mb-1">Tournament Name</label>
                                    <input type="text" name="tour_names[]" value="<?= htmlspecialchars($t['tournament_name']) ?>" required
                                        class="w-full px-3 py-1.5 bg-charcoal-900 border border-gray-700/50 rounded text-white text-xs focus:outline-none focus:border-gold-500">
                                </div>
                                <div>
                                    <label class="block text-[10px] text-gray-500 uppercase tracking-wider mb-1">Placement</label>
                                    <input type="text" name="tour_placements[]" value="<?= htmlspecialchars($t['placement']) ?>" required
                                        class="w-full px-3 py-1.5 bg-charcoal-900 border border-gray-700/50 rounded text-white text-xs focus:outline-none focus:border-gold-500">
                                </div>
                                <div>
                                    <label class="block text-[10px] text-gray-500 uppercase tracking-wider mb-1">Date</label>
                                    <input type="date" name="tour_dates[]" value="<?= htmlspecialchars($t['tournament_date']) ?>" required
                                        class="w-full px-3 py-1.5 bg-charcoal-900 border border-gray-700/50 rounded text-white text-xs focus:outline-none focus:border-gold-500 font-mono">
                                </div>
                                <div>
                                    <label class="block text-[10px] text-gray-500 uppercase tracking-wider mb-1">Prize Money (₹)</label>
                                    <input type="number" step="0.01" name="tour_prizes[]" value="<?= htmlspecialchars($t['prize_money']) ?>" required
                                        class="w-full px-3 py-1.5 bg-charcoal-900 border border-gray-700/50 rounded text-gold-500 text-xs focus:outline-none focus:border-gold-500 font-mono">
                                </div>
                                <input type="hidden" name="tour_teams[]" value="<?= htmlspecialchars($t['team_name'] ?: 'Total Gaming Esports') ?>">
                                <button type="button" onclick="this.parentElement.remove()" style="position: absolute; top: 12px; right: 12px;" class="text-red-400 hover:text-red-500 transition-colors">
                                    <i class="fa-solid fa-circle-xmark text-lg"></i>
                                </button>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- ─── TAB 6.5: CAREER TIMELINE ────────────────────────────── -->
                <div id="tab-content-timeline" class="tab-content-pane hidden space-y-5">
                    <div class="flex items-center justify-between pb-3 border-b border-gray-700/30">
                        <span class="block text-xs font-semibold text-gray-400 uppercase tracking-wider text-white">Timeline Milestones</span>
                        <button type="button" onclick="addTimelineRow()" class="bg-gold-500/10 hover:bg-gold-500 hover:text-black border border-gold-500/20 text-gold-400 text-xs font-semibold py-1.5 px-3 rounded transition-all">
                            + Add Milestone
                        </button>
                    </div>

                    <div id="timeline-container" class="space-y-4">
                        <?php foreach ($player_timeline as $m): ?>
                            <div class="flex gap-3 timeline-row items-center">
                                <input type="text" name="timeline_years[]" value="<?= htmlspecialchars($m['milestone_year']) ?>" placeholder="e.g. 2026" required
                                    class="w-1/4 px-4 py-2.5 bg-charcoal-900 border border-gray-700/50 rounded-lg text-white text-sm focus:outline-none focus:border-gold-500">
                                <input type="text" name="timeline_descs[]" value="<?= htmlspecialchars($m['description']) ?>" placeholder="Milestone description..." required
                                    class="w-3/4 px-4 py-2.5 bg-charcoal-900 border border-gray-700/50 rounded-lg text-white text-sm focus:outline-none focus:border-gold-500">
                                <button type="button" onclick="this.parentElement.remove()" class="bg-red-500/10 text-red-400 border border-red-500/20 hover:bg-red-500 hover:text-white p-2.5 rounded transition-colors">
                                    <i class="fa-solid fa-trash"></i>
                                </button>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- ─── TAB 7: GALLERY IMAGES ──────────────────────────────── -->
                <div id="tab-content-gallery" class="tab-content-pane hidden space-y-5">
                    <div>
                        <label class="block text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">Upload Lightbox Gallery Images</label>
                        <input type="file" name="gallery_images[]" multiple accept="image/*"
                            class="w-full bg-charcoal-900 border border-gray-700/50 rounded-lg text-xs text-gray-400 file:py-2 file:px-4 file:border-0 file:rounded-l-lg file:bg-gold-500 file:text-black file:font-semibold hover:file:bg-gold-400 cursor-pointer">
                        <p class="text-[10px] text-gray-500 mt-1">Select multiple images at once. WebP, PNG, JPG accepted.</p>
                    </div>

                    <?php if (!empty($player_gallery)): ?>
                        <div class="pt-4 border-t border-gray-700/30">
                            <span class="block text-xs font-semibold text-gray-400 uppercase tracking-wider mb-3">Active Lightbox Images (Select to delete)</span>
                            <div class="grid grid-cols-2 sm:grid-cols-4 md:grid-cols-6 gap-4">
                                <?php foreach ($player_gallery as $img): ?>
                                    <div class="relative group border border-gray-700/40 rounded-lg overflow-hidden h-24 bg-black">
                                        <img src="<?= BASE_URL . '/' . $img['image_url'] ?>" class="h-full w-full object-cover">
                                        <label class="absolute inset-0 bg-black/75 opacity-0 group-hover:opacity-100 flex flex-col items-center justify-center cursor-pointer transition-opacity text-center duration-150">
                                            <input type="checkbox" name="delete_gallery[]" value="<?= $img['id'] ?>" class="h-4 w-4 rounded border-gray-700 bg-charcoal-900 text-red-500 focus:ring-0 mb-1.5">
                                            <span class="text-[9px] text-red-400 font-bold uppercase tracking-wider">Delete</span>
                                        </label>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Footer Save actions -->
                <div class="border-t border-gray-700/50 pt-5 flex justify-end gap-3">
                    <a href="index.php" class="bg-charcoal-700 border border-gray-700 text-white text-xs font-semibold py-2.5 px-5 rounded-lg hover:bg-charcoal-600 transition-colors">
                        Cancel
                    </a>
                    <button type="submit" class="bg-gold-500 hover:bg-gold-400 text-black text-xs font-bold py-2.5 px-6 rounded-lg shadow-md transition-colors flex items-center gap-2">
                        <i class="fa-solid fa-circle-check"></i>
                        <span>Save Player Record</span>
                    </button>
                </div>
            </form>
        </div>
    <?php endif; ?>
</div>

<script>
function switchFormTab(tabName) {
    // Hide all panes
    document.querySelectorAll('.tab-content-pane').forEach(el => el.classList.add('hidden'));
    // Show active pane
    document.getElementById('tab-content-' + tabName).classList.remove('hidden');
    
    // Reset buttons border and color
    document.querySelectorAll('.tab-form-btn').forEach(btn => {
        btn.classList.remove('border-gold-500', 'text-gold-500', 'font-bold');
        btn.classList.add('border-transparent', 'text-gray-400');
    });
    // Highlight active button
    event.currentTarget.classList.add('border-gold-500', 'text-gold-500', 'font-bold');
    event.currentTarget.classList.remove('border-transparent', 'text-gray-400');
}

function previewAvatar(input) {
    const preview = document.getElementById('avatar-preview');
    const placeholder = document.getElementById('avatar-placeholder');
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            preview.src = e.target.result;
            preview.classList.remove('hidden');
            if (placeholder) placeholder.classList.add('hidden');
        }
        reader.readAsDataURL(input.files[0]);
    }
}

function previewBanner(input) {
    const preview = document.getElementById('banner-preview');
    const placeholder = document.getElementById('banner-placeholder');
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            preview.src = e.target.result;
            preview.classList.remove('hidden');
            if (placeholder) placeholder.classList.add('hidden');
        }
        reader.readAsDataURL(input.files[0]);
    }
}

function addAchievementRow() {
    const container = document.getElementById('achievements-container');
    const row = document.createElement('div');
    row.className = 'flex gap-3 achievement-row';
    row.innerHTML = `
        <input type="text" name="ach_names[]" value="" placeholder="e.g. Best Sniper" required
            class="w-1/3 px-4 py-2 bg-charcoal-900 border border-gray-700/50 rounded-lg text-white text-sm focus:outline-none focus:border-gold-500">
        <input type="text" name="ach_descs[]" value="" placeholder="e.g. Pro League Summer 2021"
            class="w-2/3 px-4 py-2 bg-charcoal-900 border border-gray-700/50 rounded-lg text-white text-sm focus:outline-none focus:border-gold-500">
        <button type="button" onclick="this.parentElement.remove()" class="bg-red-500/10 text-red-400 border border-red-500/20 hover:bg-red-500 hover:text-white p-2.5 rounded transition-colors">
            <i class="fa-solid fa-trash"></i>
        </button>
    `;
    container.appendChild(row);
}

function addTournamentRow() {
    const container = document.getElementById('tournaments-container');
    const row = document.createElement('div');
    row.className = 'grid grid-cols-1 sm:grid-cols-5 gap-3 tournament-row bg-charcoal-950 p-4 border border-gray-700/20 rounded-lg relative';
    row.innerHTML = `
        <div class="sm:col-span-2">
            <label class="block text-[10px] text-gray-500 uppercase tracking-wider mb-1">Tournament Name</label>
            <input type="text" name="tour_names[]" value="" required
                class="w-full px-3 py-1.5 bg-charcoal-900 border border-gray-700/50 rounded text-white text-xs focus:outline-none focus:border-gold-500">
        </div>
        <div>
            <label class="block text-[10px] text-gray-500 uppercase tracking-wider mb-1">Placement</label>
            <input type="text" name="tour_placements[]" value="1st" required
                class="w-full px-3 py-1.5 bg-charcoal-900 border border-gray-700/50 rounded text-white text-xs focus:outline-none focus:border-gold-500">
        </div>
        <div>
            <label class="block text-[10px] text-gray-500 uppercase tracking-wider mb-1">Date</label>
            <input type="date" name="tour_dates[]" value="" required
                class="w-full px-3 py-1.5 bg-charcoal-900 border border-gray-700/50 rounded text-white text-xs focus:outline-none focus:border-gold-500 font-mono">
        </div>
        <div>
            <label class="block text-[10px] text-gray-500 uppercase tracking-wider mb-1">Prize Money (₹)</label>
            <input type="number" step="0.01" name="tour_prizes[]" value="0.00" required
                class="w-full px-3 py-1.5 bg-charcoal-900 border border-gray-700/50 rounded text-gold-500 text-xs focus:outline-none focus:border-gold-500 font-mono">
        </div>
        <input type="hidden" name="tour_teams[]" value="Total Gaming Esports">
        <button type="button" onclick="this.parentElement.remove()" style="position: absolute; top: 12px; right: 12px;" class="text-red-400 hover:text-red-500 transition-colors">
            <i class="fa-solid fa-circle-xmark text-lg"></i>
        </button>
    `;
    container.appendChild(row);
}

function addTimelineRow() {
    const container = document.getElementById('timeline-container');
    const row = document.createElement('div');
    row.className = 'flex gap-3 timeline-row items-center';
    row.innerHTML = `
        <input type="text" name="timeline_years[]" value="" placeholder="e.g. 2026" required
            class="w-1/4 px-4 py-2.5 bg-charcoal-900 border border-gray-700/50 rounded-lg text-white text-sm focus:outline-none focus:border-gold-500 font-mono">
        <input type="text" name="timeline_descs[]" value="" placeholder="Milestone description..." required
            class="w-3/4 px-4 py-2.5 bg-charcoal-900 border border-gray-700/50 rounded-lg text-white text-sm focus:outline-none focus:border-gold-500">
        <button type="button" onclick="this.parentElement.remove()" class="bg-red-500/10 text-red-400 border border-red-500/20 hover:bg-red-500 hover:text-white p-2.5 rounded transition-colors">
            <i class="fa-solid fa-trash"></i>
        </button>
    `;
    container.appendChild(row);
}

// ─── Home-page visibility quick-toggle ──────────────────────────────────────
document.addEventListener('click', function(e) {
    const btn = e.target.closest('.home-toggle-btn');
    if (!btn) return;

    const id    = btn.dataset.id;
    const state = btn.dataset.state === '1' ? 0 : 1; // flip

    btn.disabled = true;
    btn.style.opacity = '0.5';

    fetch('<?= BASE_URL ?>/admin/api/toggle_home.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `id=${encodeURIComponent(id)}&value=${state}`
    })
    .then(r => r.json())
    .then(res => {
        if (res.success) {
            btn.dataset.state = String(state);
            if (state === 1) {
                btn.className = btn.className.replace(/bg-gray-700\/30 text-gray-500 border-gray-600\/30 hover:bg-gray-600\/30/g,
                    'bg-gold-500/15 text-gold-400 border-gold-500/30 hover:bg-gold-500/25');
                btn.querySelector('i').className = 'fa-solid fa-house-circle-check text-[11px]';
                btn.querySelector('span').textContent = 'Visible';
                btn.title = 'Shown on Home – click to hide';
            } else {
                btn.className = btn.className.replace(/bg-gold-500\/15 text-gold-400 border-gold-500\/30 hover:bg-gold-500\/25/g,
                    'bg-gray-700/30 text-gray-500 border-gray-600/30 hover:bg-gray-600/30');
                btn.querySelector('i').className = 'fa-solid fa-house-circle-xmark text-[11px]';
                btn.querySelector('span').textContent = 'Hidden';
                btn.title = 'Hidden from Home – click to show';
            }
        } else {
            alert('Toggle failed: ' + (res.message || 'Unknown error'));
        }
    })
    .catch(() => alert('Network error – could not update visibility.'))
    .finally(() => {
        btn.disabled = false;
        btn.style.opacity = '';
    });
});
</script>

<?php
require_once __DIR__ . '/../includes/footer.php';
?>
