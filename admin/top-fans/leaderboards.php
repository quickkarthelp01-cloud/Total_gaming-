<?php
// admin/top-fans/leaderboards.php – Leaderboard Management Console
require_once __DIR__ . '/../includes/auth.php';
require_permission('manage_top_fans');
require_once __DIR__ . '/../../config/database.php';

$db = db();
$success_msg = '';
$error_msg = '';

$game_filter = isset($_GET['game_id']) ? intval($_GET['game_id']) : 0;

// Handle CSV export request
if (isset($_GET['export']) && $_GET['export'] === 'true') {
    // Fetch game name
    $game_name = "All Games";
    $game_slug = "all";
    if ($game_filter > 0) {
        $stmt = $db->prepare("SELECT name, slug FROM games WHERE id = ?");
        $stmt->execute([$game_filter]);
        $game_info = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($game_info) {
            $game_name = $game_info['name'];
            $game_slug = $game_info['slug'];
        }
    }
    
    // Set headers for download
    $filename = "leaderboard_export_" . $game_slug . "_" . date('Ymd_His') . ".csv";
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    
    $output = fopen('php://output', 'w');
    
    // Output headers
    fputcsv($output, ['Score ID', 'Username', 'Country', 'Game Name', 'Score', 'Accuracy (%)', 'Time Taken (s)', 'Timestamp']);
    
    // Fetch matching logs (not limited to 100 for export!)
    $export_params = [];
    $export_q = "
        SELECT 
            gs.id as score_id,
            fu.username,
            fu.country,
            g.name as game_name,
            gs.score,
            gs.accuracy,
            gs.time_taken,
            gs.created_at
        FROM game_scores gs
        JOIN fan_users fu ON gs.user_id = fu.id
        JOIN games g ON gs.game_id = g.id
    ";
    
    if ($game_filter > 0) {
        $export_q .= " WHERE gs.game_id = ?";
        $export_params[] = $game_filter;
    }
    
    $export_q .= " ORDER BY gs.created_at DESC";
    $stmt = $db->prepare($export_q);
    $stmt->execute($export_params);
    
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        fputcsv($output, [
            $row['score_id'],
            $row['username'],
            $row['country'],
            $row['game_name'],
            $row['score'],
            $row['accuracy'] !== null ? $row['accuracy'] : '',
            $row['time_taken'] !== null ? $row['time_taken'] : '',
            $row['created_at']
        ]);
    }
    
    fclose($output);
    exit;
}

// Handle score deletion
if (isset($_POST['delete_score_id'])) {
    $score_id = intval($_POST['delete_score_id']);
    try {
        // Find which game it belongs to first
        $stmt = $db->prepare("SELECT game_id, user_id FROM game_scores WHERE id = ?");
        $stmt->execute([$score_id]);
        $score_info = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($score_info) {
            $game_id = $score_info['game_id'];
            $user_id = $score_info['user_id'];

            // Delete score
            $del = $db->prepare("DELETE FROM game_scores WHERE id = ?");
            $del->execute([$score_id]);

            // Re-evaluate personal best in leaderboards
            $game_slug = $db->query("SELECT slug FROM games WHERE id = $game_id")->fetchColumn();
            $sort = ($game_slug === 'reflex') ? "ASC" : "DESC";

            $best = $db->prepare("SELECT score FROM game_scores WHERE game_id = ? AND user_id = ? ORDER BY score $sort LIMIT 1");
            $best->execute([$game_id, $user_id]);
            $new_pb = $best->fetchColumn();

            if ($new_pb === false) {
                // Delete leaderboard row
                $db->prepare("DELETE FROM leaderboards WHERE game_id = ? AND user_id = ?")->execute([$game_id, $user_id]);
            } else {
                // Update leaderboard best score
                $db->prepare("UPDATE leaderboards SET best_score = ? WHERE game_id = ? AND user_id = ?")->execute([$new_pb, $game_id, $user_id]);
            }

            // Re-rank leaderboard
            $all_ranks_stmt = $db->prepare("SELECT id FROM leaderboards WHERE game_id = ? ORDER BY best_score $sort");
            $all_ranks_stmt->execute([$game_id]);
            $rows = $all_ranks_stmt->fetchAll(PDO::FETCH_COLUMN);
            $rank_upd = $db->prepare("UPDATE leaderboards SET rank = ? WHERE id = ?");
            foreach ($rows as $idx => $lid) {
                $rank_upd->execute([$idx + 1, $lid]);
            }

            log_activity('Delete Fan Score', "Deleted score ID: $score_id of User ID: $user_id");
            $success_msg = "Score deleted and leaderboard rankings recalculated.";
        }
    } catch (PDOException $e) {
        $error_msg = "Failed to delete score: " . $e->getMessage();
    }
}

// Handle leaderboard resets
if (isset($_POST['reset_action'])) {
    $game_id = intval($_POST['reset_game_id']);
    $timeframe = $_POST['reset_timeframe'] ?? ''; // today, weekly, monthly, alltime

    if ($game_id > 0 && !empty($timeframe)) {
        try {
            $db->exec("SET FOREIGN_KEY_CHECKS = 0;");
            
            $game_slug = $db->query("SELECT slug FROM games WHERE id = $game_id")->fetchColumn();
            $sort = ($game_slug === 'reflex') ? "ASC" : "DESC";

            if ($timeframe === 'today') {
                $db->prepare("DELETE FROM game_scores WHERE game_id = ? AND created_at >= DATE_SUB(NOW(), INTERVAL 1 DAY)")->execute([$game_id]);
                $success_msg = "Daily scores reset completed.";
            } elseif ($timeframe === 'weekly') {
                $db->prepare("DELETE FROM game_scores WHERE game_id = ? AND created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)")->execute([$game_id]);
                $success_msg = "Weekly scores reset completed.";
            } elseif ($timeframe === 'monthly') {
                $db->prepare("DELETE FROM game_scores WHERE game_id = ? AND created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)")->execute([$game_id]);
                $success_msg = "Monthly scores reset completed.";
            } elseif ($timeframe === 'alltime') {
                $db->prepare("DELETE FROM game_scores WHERE game_id = ?")->execute([$game_id]);
                $db->prepare("DELETE FROM leaderboards WHERE game_id = ?")->execute([$game_id]);
                $success_msg = "All-time scores and leaderboards cleared.";
            }

            // Re-sync leaderboards for today/weekly/monthly
            if ($timeframe !== 'alltime') {
                // Clear and re-populate leaderboards table based on remaining scores
                $db->prepare("DELETE FROM leaderboards WHERE game_id = ?")->execute([$game_id]);
                
                $pbs_stmt = $db->prepare("
                    SELECT user_id, " . ($game_slug === 'reflex' ? "MIN(score)" : "MAX(score)") . " as pb 
                    FROM game_scores 
                    WHERE game_id = ? 
                    GROUP BY user_id
                ");
                $pbs_stmt->execute([$game_id]);
                $pbs = $pbs_stmt->fetchAll(PDO::FETCH_ASSOC);

                $ins_lb = $db->prepare("INSERT INTO leaderboards (game_id, user_id, best_score) VALUES (?, ?, ?)");
                foreach ($pbs as $row) {
                    $ins_lb->execute([$game_id, $row['user_id'], $row['pb']]);
                }

                // Re-rank
                $all_ranks_stmt = $db->prepare("SELECT id FROM leaderboards WHERE game_id = ? ORDER BY best_score $sort");
                $all_ranks_stmt->execute([$game_id]);
                $rows = $all_ranks_stmt->fetchAll(PDO::FETCH_COLUMN);
                $rank_upd = $db->prepare("UPDATE leaderboards SET rank = ? WHERE id = ?");
                foreach ($rows as $idx => $lid) {
                    $rank_upd->execute([$idx + 1, $lid]);
                }
            }

            $db->exec("SET FOREIGN_KEY_CHECKS = 1;");
            log_activity('Reset Leaderboard', "Reset timeframe: $timeframe for game ID: $game_id");
        } catch (PDOException $e) {
            $error_msg = "Reset operation failed: " . $e->getMessage();
        }
    }
}

// Fetch games list for filters
$games = $db->query("SELECT id, name FROM games ORDER BY id ASC")->fetchAll(PDO::FETCH_ASSOC);

// Query logged scores
$params = [];
$q = "
    SELECT 
        gs.id as score_id,
        gs.score,
        gs.accuracy,
        gs.time_taken,
        gs.created_at,
        fu.username,
        fu.avatar,
        fu.country,
        g.name as game_name,
        g.slug as game_slug
    FROM game_scores gs
    JOIN fan_users fu ON gs.user_id = fu.id
    JOIN games g ON gs.game_id = g.id
";

if ($game_filter > 0) {
    $q .= " WHERE gs.game_id = ?";
    $params[] = $game_filter;
}

$q .= " ORDER BY gs.created_at DESC LIMIT 100";
$stmt = $db->prepare($q);
$stmt->execute($params);
$scores = $stmt->fetchAll(PDO::FETCH_ASSOC);

require_once __DIR__ . '/../includes/header.php';
?>

<div class="flex-1 overflow-y-auto bg-charcoal-900 p-6">
    <!-- Header banner -->
    <div class="flex justify-between items-center mb-6">
        <div>
            <h1 class="text-3xl font-heading text-white tracking-wider">LEADERBOARD MANAGEMENT</h1>
            <p class="text-xs text-gray-400">View logged scores, clear timeframes, and eliminate suspicious entries.</p>
        </div>
        <div class="flex gap-3">
            <a href="games.php" class="bg-charcoal-800 border border-gold-500/20 text-gold-500 px-4 py-2 rounded-lg text-sm font-semibold hover:bg-gold-500 hover:text-black transition-colors">
                <i class="fa-solid fa-gamepad mr-2"></i> Games
            </a>
            <a href="users.php" class="bg-charcoal-800 border border-gold-500/20 text-gold-500 px-4 py-2 rounded-lg text-sm font-semibold hover:bg-gold-500 hover:text-black transition-colors">
                <i class="fa-solid fa-users mr-2"></i> Users
            </a>
        </div>
    </div>

    <!-- Alert feeds -->
    <?php if (!empty($success_msg)): ?>
        <div class="mb-6 p-4 bg-emerald-500/10 border border-emerald-500/30 text-emerald-400 rounded-lg text-sm">
            <i class="fa-solid fa-circle-check mr-2"></i> <?= $success_msg ?>
        </div>
    <?php endif; ?>
    <?php if (!empty($error_msg)): ?>
        <div class="mb-6 p-4 bg-red-500/10 border border-red-500/30 text-red-400 rounded-lg text-sm">
            <i class="fa-solid fa-triangle-exclamation mr-2"></i> <?= $error_msg ?>
        </div>
    <?php endif; ?>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Scores list panel (Left) -->
        <div class="lg:col-span-2 bg-charcoal-800 border border-gold-500/10 rounded-xl overflow-hidden">
            <div class="p-6 border-b border-gold-500/10 flex justify-between items-center flex-wrap gap-4">
                <h2 class="text-lg font-bold text-gold-500">Recent Match Logs (Last 100)</h2>
                
                <form method="GET" action="">
                    <select name="game_id" class="bg-charcoal-900 border border-white/10 rounded px-3 py-1.5 text-xs text-white outline-none" onchange="this.form.submit()">
                        <option value="0">All Games</option>
                        <?php foreach ($games as $gm): ?>
                            <option value="<?= $gm['id'] ?>" <?= $game_filter === $gm['id'] ? 'selected' : '' ?>><?= htmlspecialchars($gm['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </form>
            </div>

            <div class="overflow-x-auto max-h-[600px] overflow-y-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-gold-500/10 text-gold-500 font-heading text-base bg-charcoal-900/50">
                            <th class="p-4">Player</th>
                            <th class="p-4">Game</th>
                            <th class="p-4">Score</th>
                            <th class="p-4">Accuracy / Time</th>
                            <th class="p-4">Date</th>
                            <th class="p-4 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($scores)): ?>
                            <tr>
                                <td colspan="6" class="p-8 text-center text-gray-500">No match records logged for this filter.</td>
                            </tr>
                        <?php endif; ?>
                        <?php foreach ($scores as $s): ?>
                            <tr class="border-b border-white/5 hover:bg-white/5 text-gray-300 text-sm">
                                <td class="p-4">
                                    <div class="font-semibold text-white"><?= htmlspecialchars($s['username']) ?></div>
                                    <div class="text-[10px] text-gray-500"><?= htmlspecialchars($s['country']) ?></div>
                                </td>
                                <td class="p-4 text-xs font-mono"><?= htmlspecialchars($s['game_name']) ?></td>
                                <td class="p-4 font-bold text-white">
                                    <?= $s['game_slug'] === 'reflex' ? $s['score'] . ' ms' : number_format($s['score']) ?>
                                </td>
                                <td class="p-4 text-xs">
                                    <?php if ($s['accuracy'] !== null): ?>Acc: <?= $s['accuracy'] ?>%<?php endif; ?>
                                    <?php if ($s['time_taken'] !== null): ?><?= $s['accuracy'] ? ' | ' : '' ?>Time: <?= $s['time_taken'] ?>s<?php endif; ?>
                                    <?php if ($s['accuracy'] === null && $s['time_taken'] === null): ?>-<?php endif; ?>
                                </td>
                                <td class="p-4 text-xs text-gray-500"><?= date('M d, H:i', strtotime($s['created_at'])) ?></td>
                                <td class="p-4 text-right">
                                    <form method="POST" action="" onsubmit="return confirm('Delete score log? Leaderboards will be automatically re-ranked.')">
                                        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?? '' ?>">
                                        <input type="hidden" name="delete_score_id" value="<?= $s['score_id'] ?>">
                                        <button type="submit" class="text-red-400 hover:text-white font-semibold text-xs border border-red-500/20 rounded px-2.5 py-1 hover:bg-red-500/10 transition-colors">
                                            <i class="fa-solid fa-trash-can mr-1"></i> Delete
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Leaderboard Resetter Panel (Right) -->
        <div class="space-y-6">
            <div class="bg-charcoal-800 border border-gold-500/10 rounded-xl p-6">
                <h2 class="text-lg font-bold text-gold-500 mb-4 font-heading tracking-wide">LEADERBOARD RESET CONTROL</h2>
                <p class="text-xs text-gray-400 mb-6">Wipe out score logs within timeframes to refresh competitive cycles.</p>

                <form method="POST" action="" class="space-y-4" onsubmit="return confirm('Wipe selected scores? This action CANNOT be undone.')">
                    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?? '' ?>">
                    <input type="hidden" name="reset_action" value="1">
                    
                    <div>
                        <label class="block text-xs font-bold text-gray-400 uppercase tracking-wider mb-2">Target Game</label>
                        <select name="reset_game_id" class="w-full bg-charcoal-900 border border-white/10 rounded-lg p-3 text-white text-sm focus:border-gold-500 outline-none" required>
                            <option value="">-- Choose Game --</option>
                            <?php foreach ($games as $gm): ?>
                                <option value="<?= $gm['id'] ?>"><?= htmlspecialchars($gm['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-gray-400 uppercase tracking-wider mb-2">Wipe Scope</label>
                        <select name="reset_timeframe" class="w-full bg-charcoal-900 border border-white/10 rounded-lg p-3 text-white text-sm focus:border-gold-500 outline-none" required>
                            <option value="today">Daily Reset (Last 24 Hours)</option>
                            <option value="weekly">Weekly Reset (Last 7 Days)</option>
                            <option value="monthly">Monthly Reset (Last 30 Days)</option>
                            <option value="alltime">Clear All Time (Complete Wipeout)</option>
                        </select>
                    </div>

                    <button type="submit" class="w-full bg-red-500 text-black font-semibold p-3 rounded-lg hover:bg-red-600 transition-colors">
                        <i class="fa-solid fa-triangle-exclamation mr-2"></i> Execute Reset
                    </button>
                </form>
            </div>

            <!-- Stats reminder -->
            <div class="bg-charcoal-800 border border-gold-500/10 rounded-xl p-6">
                <h3 class="text-xs font-bold text-gray-400 uppercase tracking-wider mb-4">Anti-Cheat Notice</h3>
                <p class="text-xs text-gray-500 leading-relaxed">
                    Score submissions are checked server-side for limits:
                    <br><br>
                    • **Snake**: max 10,000 pts.
                    <br>
                    • **Aim**: max 3,000 pts (acc <= 100%).
                    <br>
                    • **Reflex**: minimum 50ms click delay.
                    <br>
                    • **Memory**: minimum 5 seconds completion time.
                </p>
            </div>
        </div>
    </div>
</div>

<?php
require_once __DIR__ . '/../includes/footer.php';
?>
