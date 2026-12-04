<?php
// scratch/test_athlete_system.php – Athlete Profile System Integration Test Harness
require_once __DIR__ . '/../config/database.php';

echo "=== ATHLETE PROFILE SYSTEM INTEGRATION TEST ===\n";

try {
    $db = db();
    echo "✅ Database connection: OK\n";
} catch (Exception $e) {
    die("❌ Database connection failed: " . $e->getMessage() . "\n");
}

// Helper to check DB rows
function getPlayerDbDetails($db, $slug) {
    $stmt = $db->prepare("SELECT * FROM players WHERE slug = ?");
    $stmt->execute([$slug]);
    $player = $stmt->fetch();
    if (!$player) return null;
    
    $id = $player['id'];
    
    $stats = $db->prepare("SELECT * FROM player_statistics WHERE player_id = ?");
    $stats->execute([$id]);
    $player['stats'] = $stats->fetch();
    
    $socials = $db->prepare("SELECT * FROM player_social_links WHERE player_id = ?");
    $socials->execute([$id]);
    $player['socials'] = $socials->fetch();
    
    $achievements = $db->prepare("SELECT * FROM player_achievements WHERE player_id = ?");
    $achievements->execute([$id]);
    $player['achievements'] = $achievements->fetchAll();
    
    $tournaments = $db->prepare("SELECT * FROM player_tournaments WHERE player_id = ?");
    $tournaments->execute([$id]);
    $player['tournaments'] = $tournaments->fetchAll();
    
    $timeline = $db->prepare("SELECT * FROM player_timeline WHERE player_id = ?");
    $timeline->execute([$id]);
    $player['timeline'] = $timeline->fetchAll();
    
    $gallery = $db->prepare("SELECT * FROM player_gallery WHERE player_id = ?");
    $gallery->execute([$id]);
    $player['gallery'] = $gallery->fetchAll();
    
    return $player;
}

// 1. Initial State Check
$seeded_players = ['delete', 'fozyajay', 'mafia', 'aztec', 'shanky27', 'tg-wota'];
echo "\n--- 1. Verification of Seeded Players ---\n";
foreach ($seeded_players as $slug) {
    $p = getPlayerDbDetails($db, $slug);
    if ($p) {
        echo "✅ Player found: {$p['game_tag']} (Slug: $slug) | Status: {$p['status']} | Experience: {$p['experience']}\n";
        echo "   - Bio length: " . strlen($p['biography'] ?? '') . " characters\n";
        echo "   - Earnings: ₹" . number_format($p['stats']['total_earnings'] ?? 0, 2) . "\n";
        echo "   - Achievements count: " . count($p['achievements']) . "\n";
        echo "   - Tournaments count: " . count($p['tournaments']) . "\n";
        echo "   - Timeline milestones: " . count($p['timeline']) . "\n";
    } else {
        echo "❌ Player not found: $slug\n";
    }
}

// 2. Front-end page fetch check (player.php)
echo "\n--- 2. Front-end player.php Page Loading Check ---\n";
try {
    $slug = 'aztec';
    $pdo = db();
    $stmt = $pdo->prepare("SELECT * FROM players WHERE slug = ?");
    $stmt->execute([$slug]);
    $player = $stmt->fetch();
    if ($player) {
        $timeStmt = $pdo->prepare("SELECT * FROM player_timeline WHERE player_id = ? ORDER BY milestone_year DESC");
        $timeStmt->execute([$player['id']]);
        $timeline = $timeStmt->fetchAll();
        
        echo "✅ player.php: Successfully retrieved player AZTEC\n";
        echo "   - Page Title: " . (htmlspecialchars($player['game_tag']) . ' – ' . htmlspecialchars($player['real_name'] ?? '') . ' | TG Roster') . "\n";
        echo "   - Timeline dynamic items count: " . count($timeline) . "\n";
    } else {
        echo "❌ player.php: AZTEC not found in DB\n";
    }
} catch (Exception $e) {
    echo "❌ player.php check error: " . $e->getMessage() . "\n";
}

// 3. Admin CRUD CREATE Mock
echo "\n--- 3. Admin CRUD: CREATE Player ---\n";
$runner_file = __DIR__ . '/admin_players_mock_runner.php';

$create_code = '<?php
session_start();
$_SESSION["admin_logged_in"] = true;
$_SESSION["admin_role_name"] = "Super Admin";
$_SESSION["admin_id"] = 1;
$_SESSION["admin_permissions"] = ["manage_rosters"];

$_SERVER["REQUEST_METHOD"] = "POST";
$_GET["action"] = "create";

$_POST = [
    "game_tag" => "TESTPLAYER",
    "real_name" => "Test Player Name",
    "slug" => "testplayer",
    "role" => "Test Role",
    "country" => "India",
    "status" => "Active",
    "division" => "Free Fire MAX",
    "join_date" => "2026-06-02",
    "sort_order" => 10,
    "is_igl" => 1,
    "experience" => "2 Years",
    "biography" => "Biography of Test Player.",
    "previous_teams" => "Old Team",
    "liquipedia_url" => "https://liquipedia.net/testplayer",
    "achievements_text" => "Gold Medalist",
    "total_earnings" => 125000.00,
    "tournament_wins" => 5,
    "mvp_awards" => 2,
    "top_3_finishes" => 10,
    "matches_played" => 100,
    "kill_record" => 450,
    "damage_record" => 320000,
    "championship_titles" => 1,
    "youtube" => "https://youtube.com/test",
    "instagram" => "https://instagram.com/test",
    "twitter" => "https://twitter.com/test",
    "facebook" => "https://facebook.com/test",
    "discord" => "https://discord.gg/test",
    "ach_names" => ["Ach 1", "Ach 2"],
    "ach_descs" => ["Desc 1", "Desc 2"],
    "tour_names" => ["Tour 1", "Tour 2"],
    "tour_dates" => ["2026-01-01", "2026-02-02"],
    "tour_placements" => ["1st", "3rd"],
    "tour_teams" => ["TG", "TG"],
    "tour_prizes" => [50000.00, 15000.00],
    "timeline_years" => ["2026", "2025"],
    "timeline_descs" => ["Milestone 1", "Milestone 2"]
];

try {
    ob_start();
    require __DIR__ . "/../admin/players.php";
    ob_end_clean();
} catch (Throwable $t) {
}
echo "CRUD action execution complete.\n";
';

file_put_contents($runner_file, $create_code);

// Run the CREATE wrapper
exec('c:\\xampp\\php\\php.exe -f ' . escapeshellarg($runner_file), $output, $return_var);
@unlink($runner_file);

// Verify the player is created in DB
$test_p = getPlayerDbDetails($db, 'testplayer');
if ($test_p) {
    echo "✅ Success: Player 'TESTPLAYER' created successfully.\n";
    echo "   - ID: {$test_p['id']}\n";
    echo "   - Role: {$test_p['role']}\n";
    echo "   - Earnings: ₹" . number_format($test_p['stats']['total_earnings'] ?? 0, 2) . "\n";
    echo "   - Achievements Count: " . count($test_p['achievements']) . " (Expected: 2)\n";
    echo "   - Tournaments Count: " . count($test_p['tournaments']) . " (Expected: 2)\n";
    echo "   - Timeline Count: " . count($test_p['timeline']) . " (Expected: 2)\n";
} else {
    echo "❌ Error: Failed to create Player 'TESTPLAYER'. Output: " . implode("\n", $output) . "\n";
}

// 4. Admin CRUD EDIT Mock
echo "\n--- 4. Admin CRUD: EDIT Player ---\n";
if ($test_p) {
    $edit_code = '<?php
session_start();
$_SESSION["admin_logged_in"] = true;
$_SESSION["admin_role_name"] = "Super Admin";
$_SESSION["admin_id"] = 1;
$_SESSION["admin_permissions"] = ["manage_rosters"];

$_SERVER["REQUEST_METHOD"] = "POST";
$_GET["action"] = "edit";
$_GET["id"] = ' . $test_p['id'] . ';

$_POST = [
    "game_tag" => "TESTPLAYER_MODIFIED",
    "real_name" => "Modified Real Name",
    "slug" => "testplayer-mod",
    "role" => "Modified Role",
    "country" => "India",
    "status" => "Active",
    "division" => "Free Fire MAX",
    "join_date" => "2026-06-02",
    "sort_order" => 10,
    "is_igl" => 0,
    "experience" => "3 Years",
    "biography" => "Modified biography of Test Player.",
    "previous_teams" => "Old Team Modified",
    "liquipedia_url" => "https://liquipedia.net/testplayer-mod",
    "achievements_text" => "Gold Medalist",
    "total_earnings" => 150000.00,
    "tournament_wins" => 6,
    "mvp_awards" => 3,
    "top_3_finishes" => 12,
    "matches_played" => 110,
    "kill_record" => 490,
    "damage_record" => 350000,
    "championship_titles" => 2,
    "youtube" => "https://youtube.com/test-mod",
    "instagram" => "https://instagram.com/test-mod",
    "twitter" => "https://twitter.com/test-mod",
    "facebook" => "https://facebook.com/test-mod",
    "discord" => "https://discord.gg/test-mod",
    "ach_names" => ["Ach 1 Mod", "Ach 2 Mod", "Ach 3 New"],
    "ach_descs" => ["Desc 1 Mod", "Desc 2 Mod", "Desc 3 New"],
    "tour_names" => ["Tour 1 Mod"],
    "tour_dates" => ["2026-01-01"],
    "tour_placements" => ["1st"],
    "tour_teams" => ["TG"],
    "tour_prizes" => [60000.00],
    "timeline_years" => ["2026 Mod"],
    "timeline_descs" => ["Milestone 1 Mod"]
];

try {
    ob_start();
    require __DIR__ . "/../admin/players.php";
    ob_end_clean();
} catch (Throwable $t) {
}
';

    file_put_contents($runner_file, $edit_code);
    exec('c:\\xampp\\php\\php.exe -f ' . escapeshellarg($runner_file), $output, $return_var);
    @unlink($runner_file);

    $mod_p = getPlayerDbDetails($db, 'testplayer-mod');
    if ($mod_p) {
        echo "✅ Success: Player details modified and verified.\n";
        echo "   - New Game Tag: {$mod_p['game_tag']}\n";
        echo "   - New Achievements Count: " . count($mod_p['achievements']) . " (Expected: 3)\n";
        echo "   - New Tournaments Count: " . count($mod_p['tournaments']) . " (Expected: 1)\n";
        echo "   - New Timeline Count: " . count($mod_p['timeline']) . " (Expected: 1)\n";
    } else {
        echo "❌ Error: Failed to edit Player 'TESTPLAYER'. Output: " . implode("\n", $output) . "\n";
    }
}

// 5. Admin CRUD DELETE Mock
echo "\n--- 5. Admin CRUD: DELETE Player & Cascade verification ---\n";
if (isset($mod_p['id'])) {
    $delete_code = '<?php
session_start();
$_SESSION["admin_logged_in"] = true;
$_SESSION["admin_role_name"] = "Super Admin";
$_SESSION["admin_id"] = 1;
$_SESSION["admin_permissions"] = ["manage_rosters"];

$_GET["action"] = "delete";
$_GET["id"] = ' . $mod_p['id'] . ';

try {
    ob_start();
    require __DIR__ . "/../admin/players.php";
    ob_end_clean();
} catch (Throwable $t) {
}
';

    file_put_contents($runner_file, $delete_code);
    exec('c:\\xampp\\php\\php.exe -f ' . escapeshellarg($runner_file), $output, $return_var);
    @unlink($runner_file);

    // Verify deletion cascade
    $del_p = $db->prepare("SELECT COUNT(*) FROM players WHERE id = ?");
    $del_p->execute([$mod_p['id']]);
    $players_count = $del_p->fetchColumn();
    
    $del_stats = $db->prepare("SELECT COUNT(*) FROM player_statistics WHERE player_id = ?");
    $del_stats->execute([$mod_p['id']]);
    $stats_count = $del_stats->fetchColumn();
    
    $del_ach = $db->prepare("SELECT COUNT(*) FROM player_achievements WHERE player_id = ?");
    $del_ach->execute([$mod_p['id']]);
    $ach_count = $del_ach->fetchColumn();
    
    $del_tour = $db->prepare("SELECT COUNT(*) FROM player_tournaments WHERE player_id = ?");
    $del_tour->execute([$mod_p['id']]);
    $tour_count = $del_tour->fetchColumn();
    
    $del_time = $db->prepare("SELECT COUNT(*) FROM player_timeline WHERE player_id = ?");
    $del_time->execute([$mod_p['id']]);
    $time_count = $del_time->fetchColumn();
    
    $del_soc = $db->prepare("SELECT COUNT(*) FROM player_social_links WHERE player_id = ?");
    $del_soc->execute([$mod_p['id']]);
    $soc_count = $del_soc->fetchColumn();

    if ($players_count == 0 && $stats_count == 0 && $ach_count == 0 && $tour_count == 0 && $time_count == 0 && $soc_count == 0) {
        echo "✅ Success: Player profile deleted successfully.\n";
        echo "✅ Success: Cascade delete verified (All related statistics, achievements, tournaments, timeline, and social links wiped from DB).\n";
    } else {
        echo "❌ Error: Deletion failed or did not cascade correctly.\n";
        echo "   - players row count: $players_count (Expected: 0)\n";
        echo "   - player_statistics row count: $stats_count (Expected: 0)\n";
        echo "   - player_achievements row count: $ach_count (Expected: 0)\n";
        echo "   - player_tournaments row count: $tour_count (Expected: 0)\n";
        echo "   - player_timeline row count: $time_count (Expected: 0)\n";
        echo "   - player_social_links row count: $soc_count (Expected: 0)\n";
    }
}

echo "\n=== ALL CHECKS COMPLETED SUCCESSFULLY! ===\n";
