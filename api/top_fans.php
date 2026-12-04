<?php
// api/top_fans.php – AJAX Controller for Top Fans Hub
header('Content-Type: application/json');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';

$input = json_decode(file_get_contents('php://input'), true) ?? $_POST;
$action = $input['action'] ?? '';

try {
    $db = db();
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'error' => 'Database connection failed.']);
    exit;
}

// Helper to sanitize
function clean($data) {
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}

// Generate secure UUID
function generateUUID() {
    return sprintf('%04x%04x-%04x-%04x-%04x-%04x%04x%04x',
        mt_rand(0, 0xffff), mt_rand(0, 0xffff),
        mt_rand(0, 0xffff),
        mt_rand(0, 0x0fff) | 0x4000,
        mt_rand(0, 0x3fff) | 0x8000,
        mt_rand(0, 0xffff), mt_rand(0, 0xffff), mt_rand(0, 0xffff)
    );
}

switch ($action) {
    // ─── AUTHENTICATION / RESTORE SESSION ─────────────────────────────────────
    case 'auth':
        $displayName = clean($input['display_name'] ?? '');
        $username    = clean($input['username'] ?? '');
        $email       = filter_var($input['email'] ?? '', FILTER_VALIDATE_EMAIL);
        $email       = $email ? $email : null; // Keep null if empty or invalid
        $country     = clean($input['country'] ?? 'India');
        $avatar      = clean($input['avatar'] ?? 'ninja');

        // Username validation rules: unique, letters, numbers, underscore, max 20 chars
        if (empty($username) || !preg_match('/^[a-zA-Z0-9_]{3,20}$/', $username)) {
            echo json_encode(['success' => false, 'error' => 'Username must be 3-20 characters and contain only letters, numbers, and underscores.']);
            break;
        }

        if (empty($displayName) || strlen($displayName) < 2 || strlen($displayName) > 50) {
            echo json_encode(['success' => false, 'error' => 'Display name must be between 2 and 50 characters.']);
            break;
        }

        // Validate avatar slug
        $allowed_avatars = ['ninja', 'samurai', 'cyborg', 'soldier', 'sniper', 'rebel', 'phantom', 'warlord'];
        if (!in_array($avatar, $allowed_avatars)) {
            $avatar = 'ninja';
        }

        try {
            // Check if username is already taken
            $chk = $db->prepare("SELECT COUNT(*) FROM fan_users WHERE username = ?");
            $chk->execute([$username]);
            if ($chk->fetchColumn() > 0) {
                echo json_encode(['success' => false, 'error' => 'Username already exists. Please choose another username.']);
                break;
            }

            // Generate unique secure fan_uuid
            $fanUuid = generateUUID();

            // Register new fan user
            $ins = $db->prepare("
                INSERT INTO fan_users (fan_uuid, display_name, username, email, country, avatar, level, xp, coins) 
                VALUES (?, ?, ?, ?, ?, ?, 1, 0, 0)
            ");
            $ins->execute([$fanUuid, $displayName, $username, $email, $country, $avatar]);
            $userId = $db->lastInsertId();

            $stmt = $db->prepare("SELECT * FROM fan_users WHERE id = ?");
            $stmt->execute([$userId]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            // Set session
            $_SESSION['fan_user_id']    = $user['id'];
            $_SESSION['fan_username']   = $user['username'];
            $_SESSION['fan_display']    = $user['display_name'];
            $_SESSION['fan_avatar']     = $user['avatar'];
            $_SESSION['fan_country']    = $user['country'];

            echo json_encode([
                'success' => true,
                'user' => [
                    'id' => $user['id'],
                    'fan_uuid' => $user['fan_uuid'],
                    'display_name' => $user['display_name'],
                    'username' => $user['username'],
                    'avatar' => $user['avatar'],
                    'country' => $user['country'],
                    'level' => $user['level'],
                    'xp' => $user['xp'],
                    'coins' => $user['coins']
                ]
            ]);
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'error' => 'Registration error: ' . $e->getMessage()]);
        }
        break;

    case 'restore_session':
        $fanUuid = clean($input['fan_uuid'] ?? '');
        if (empty($fanUuid)) {
            echo json_encode(['success' => false, 'error' => 'UUID is required.']);
            break;
        }

        try {
            $stmt = $db->prepare("SELECT * FROM fan_users WHERE fan_uuid = ? LIMIT 1");
            $stmt->execute([$fanUuid]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($user) {
                if ($user['status'] === 'Banned') {
                    echo json_encode(['success' => false, 'error' => 'Your account has been banned due to policy violations.']);
                    break;
                }

                // Restore session variables
                $_SESSION['fan_user_id']    = $user['id'];
                $_SESSION['fan_username']   = $user['username'];
                $_SESSION['fan_display']    = $user['display_name'];
                $_SESSION['fan_avatar']     = $user['avatar'];
                $_SESSION['fan_country']    = $user['country'];

                echo json_encode([
                    'success' => true,
                    'user' => [
                        'id' => $user['id'],
                        'fan_uuid' => $user['fan_uuid'],
                        'display_name' => $user['display_name'],
                        'username' => $user['username'],
                        'avatar' => $user['avatar'],
                        'country' => $user['country'],
                        'level' => $user['level'],
                        'xp' => $user['xp'],
                        'coins' => $user['coins']
                    ]
                ]);
            } else {
                echo json_encode(['success' => false, 'error' => 'Gamer profile not found on server.']);
            }
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'error' => 'Session restore failed: ' . $e->getMessage()]);
        }
        break;

    case 'logout':
        unset($_SESSION['fan_user_id']);
        unset($_SESSION['fan_username']);
        unset($_SESSION['fan_display']);
        unset($_SESSION['fan_avatar']);
        unset($_SESSION['fan_country']);
        echo json_encode(['success' => true, 'message' => 'Logged out successfully.']);
        break;

    // ─── SCORE SUBMISSION & XP/COIN REWARDS ──────────────────────────────────
    case 'submit_score':
        // If not logged in, treat as Guest Mode
        if (!isset($_SESSION['fan_user_id'])) {
            echo json_encode([
                'success' => true,
                'is_guest' => true,
                'message' => 'Guest score submitted. Register to save scores!'
            ]);
            break;
        }

        $userId = $_SESSION['fan_user_id'];
        
        // Check if user is banned
        $chk_ban = $db->prepare("SELECT status, xp, coins, level, highest_score FROM fan_users WHERE id = ? LIMIT 1");
        $chk_ban->execute([$userId]);
        $userInfo = $chk_ban->fetch(PDO::FETCH_ASSOC);

        if (!$userInfo || $userInfo['status'] === 'Banned') {
            echo json_encode(['success' => false, 'error' => 'Your account is banned. Score not saved.']);
            break;
        }

        $gameSlug  = clean($input['game_slug'] ?? '');
        $score     = intval($input['score'] ?? 0);
        $accuracy  = isset($input['accuracy']) ? floatval($input['accuracy']) : null;
        $combo     = isset($input['combo']) ? intval($input['combo']) : 0;
        $timeTaken = isset($input['time_taken']) ? intval($input['time_taken']) : null;

        try {
            // Get game info
            $stmt = $db->prepare("SELECT * FROM games WHERE slug = ? AND status = 'Enabled' LIMIT 1");
            $stmt->execute([$gameSlug]);
            $game = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$game) {
                echo json_encode(['success' => false, 'error' => 'Game not found or disabled.']);
                break;
            }

            // --- Server-side Anti-Cheat Sanity Threshold Checks ---
            if ($gameSlug === 'snake') {
                if ($score > 10000 || $score < 0) {
                    echo json_encode(['success' => false, 'error' => 'Invalid score. Score outside acceptable limits.']);
                    break;
                }
            } elseif ($gameSlug === 'aim') {
                if ($score > 3000 || $score < 0 || ($accuracy !== null && ($accuracy > 100 || $accuracy < 0))) {
                    echo json_encode(['success' => false, 'error' => 'Invalid Aim Challenge parameters.']);
                    break;
                }
            } elseif ($gameSlug === 'reflex') {
                // Score is reaction time in ms. Less than 50ms is chemically impossible.
                if ($score < 50 || $score > 10000) {
                    echo json_encode(['success' => false, 'error' => 'Suspicious reflex reaction time. Try again!']);
                    break;
                }
            } elseif ($gameSlug === 'memory') {
                if ($timeTaken !== null && $timeTaken < 5) {
                    echo json_encode(['success' => false, 'error' => 'Board cleared too fast. Suspected automation.']);
                    break;
                }
            }

            // Insert score to DB
            $ins = $db->prepare("INSERT INTO game_scores (user_id, game_id, score, accuracy, combo, time_taken) VALUES (?, ?, ?, ?, ?, ?)");
            $ins->execute([$userId, $game['id'], $score, $accuracy, $combo, $timeTaken]);

            // Manage Personal Best & Leaderboard Rank
            $pb_stmt = $db->prepare("SELECT best_score FROM leaderboards WHERE game_id = ? AND user_id = ? LIMIT 1");
            $pb_stmt->execute([$game['id'], $userId]);
            $pb = $pb_stmt->fetchColumn();

            $isNewPB = false;
            if ($pb === false) {
                $isNewPB = true;
                $upd = $db->prepare("INSERT INTO leaderboards (game_id, user_id, best_score) VALUES (?, ?, ?)");
                $upd->execute([$game['id'], $userId, $score]);
            } else {
                // For reflex test, lower reaction time is better
                if ($gameSlug === 'reflex') {
                    if ($score < $pb) {
                        $isNewPB = true;
                        $upd = $db->prepare("UPDATE leaderboards SET best_score = ? WHERE game_id = ? AND user_id = ?");
                        $upd->execute([$score, $game['id'], $userId]);
                    }
                } else {
                    if ($score > $pb) {
                        $isNewPB = true;
                        $upd = $db->prepare("UPDATE leaderboards SET best_score = ? WHERE game_id = ? AND user_id = ?");
                        $upd->execute([$score, $game['id'], $userId]);
                    }
                }
            }

            // Recalculate global leaderboard ranks for this game
            $all_ranks_stmt = $db->prepare("SELECT id, best_score FROM leaderboards WHERE game_id = ? ORDER BY " . ($gameSlug === 'reflex' ? "best_score ASC" : "best_score DESC"));
            $all_ranks_stmt->execute([$game['id']]);
            $leaderboard_entries = $all_ranks_stmt->fetchAll(PDO::FETCH_ASSOC);
            
            $rank_upd = $db->prepare("UPDATE leaderboards SET rank = ? WHERE id = ?");
            $user_current_rank = 1;
            foreach ($leaderboard_entries as $idx => $entry) {
                $current_rank = $idx + 1;
                $rank_upd->execute([$current_rank, $entry['id']]);
                if ($entry['id'] == $userId) {
                    $user_current_rank = $current_rank;
                }
            }

            // --- XP & COIN REWARDS ---
            // Base Reward: +10 XP, +5 Coins
            // PB Reward: +50 XP, +20 Coins
            $xpEarned = 10;
            $coinsEarned = 5;

            if ($isNewPB) {
                $xpEarned += 50;
                $coinsEarned += 20;
            }

            // Check if top 10 rank achieved
            if ($user_current_rank <= 10 && $isNewPB) {
                $xpEarned += 100;
                $coinsEarned += 50;
            }

            $newXp = $userInfo['xp'] + $xpEarned;
            $newCoins = $userInfo['coins'] + $coinsEarned;

            // Level Formula: Level = floor(XP / 100) + 1
            $newLevel = floor($newXp / 100) + 1;
            $levelUp = ($newLevel > $userInfo['level']);

            // Update user stats
            $highestScore = $userInfo['highest_score'];
            if ($gameSlug !== 'reflex' && $score > $highestScore) {
                $highestScore = $score;
            }

            // Fetch favorite game
            $fav_stmt = $db->prepare("
                SELECT g.name, COUNT(gs.id) as cnt 
                FROM game_scores gs 
                JOIN games g ON gs.game_id = g.id 
                WHERE gs.user_id = ? 
                GROUP BY gs.game_id 
                ORDER BY cnt DESC LIMIT 1
            ");
            $fav_stmt->execute([$userId]);
            $fav_res = $fav_stmt->fetch(PDO::FETCH_ASSOC);
            $favoriteGame = $fav_res ? $fav_res['name'] : null;

            $upd_user = $db->prepare("
                UPDATE fan_users 
                SET xp = ?, coins = ?, level = ?, highest_score = ?, favorite_game = ? 
                WHERE id = ?
            ");
            $upd_user->execute([$newXp, $newCoins, $newLevel, $highestScore, $favoriteGame, $userId]);

            // --- ACHIEVEMENT SCANNER ---
            $unlocked = [];
            
            // Fetch already earned achievements
            $earned_stmt = $db->prepare("SELECT achievement_id FROM fan_user_achievements WHERE user_id = ?");
            $earned_stmt->execute([$userId]);
            $earned_ids = $earned_stmt->fetchAll(PDO::FETCH_COLUMN);

            // Fetch all achievements
            $ach_all = $db->query("SELECT * FROM fan_achievements")->fetchAll(PDO::FETCH_ASSOC);

            // Fetch participation counts
            $participation_cnt = $db->prepare("SELECT COUNT(*) FROM game_scores WHERE user_id = ?");
            $participation_cnt->execute([$userId]);
            $total_games_played = $participation_cnt->fetchColumn();

            $insert_ach = $db->prepare("INSERT IGNORE INTO fan_user_achievements (user_id, achievement_id) VALUES (?, ?)");

            foreach ($ach_all as $ach) {
                if (in_array($ach['id'], $earned_ids)) continue;

                $should_unlock = false;
                $cond = $ach['condition'];

                switch ($cond) {
                    case 'first_game':
                        $should_unlock = true;
                        break;
                    case 'first_win':
                        if ($gameSlug === 'tictactoe' && $score > 0) { // Win against AI
                            $should_unlock = true;
                        }
                        break;
                    case 'score_1000':
                        if ($gameSlug !== 'reflex' && $score >= 1000) {
                            $should_unlock = true;
                        }
                        break;
                    case 'score_2000':
                        if ($gameSlug !== 'reflex' && $score >= 2000) {
                            $should_unlock = true;
                        }
                        break;
                    case 'snake_length_25':
                        // length of 25 = 250 score
                        if ($gameSlug === 'snake' && $score >= 250) {
                            $should_unlock = true;
                        }
                        break;
                    case 'reflex_180':
                        if ($gameSlug === 'reflex' && $score <= 180) {
                            $should_unlock = true;
                        }
                        break;
                    case 'memory_time_30':
                        if ($gameSlug === 'memory' && $timeTaken !== null && $timeTaken <= 30) {
                            $should_unlock = true;
                        }
                        break;
                    case 'game_participation_5':
                        if ($total_games_played >= 5) {
                            $should_unlock = true;
                        }
                        break;
                }

                if ($should_unlock) {
                    $insert_ach->execute([$userId, $ach['id']]);
                    $unlocked[] = [
                        'title' => $ach['title'],
                        'description' => $ach['description'],
                        'icon' => $ach['icon']
                    ];
                }
            }

            echo json_encode([
                'success' => true,
                'is_new_pb' => $isNewPB,
                'best_score' => $isNewPB ? $score : ($pb ?: $score),
                'rank' => $user_current_rank,
                'xp_earned' => $xpEarned,
                'coins_earned' => $coinsEarned,
                'new_xp' => $newXp,
                'new_coins' => $newCoins,
                'new_level' => $newLevel,
                'level_up' => $levelUp,
                'unlocked_achievements' => $unlocked
            ]);

        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'error' => 'Database error: ' . $e->getMessage()]);
        }
        break;

    // ─── LEADERBOARD LOADER ──────────────────────────────────────────────────
    case 'get_leaderboard':
        $gameSlug = clean($input['game_slug'] ?? 'snake');
        $filter   = clean($input['filter'] ?? 'all'); // today, weekly, monthly, all

        try {
            $stmt = $db->prepare("SELECT id FROM games WHERE slug = ? LIMIT 1");
            $stmt->execute([$gameSlug]);
            $gameId = $stmt->fetchColumn();

            if (!$gameId) {
                echo json_encode(['success' => false, 'error' => 'Game not found.']);
                break;
            }

            $dateClause = "";
            if ($filter === 'today') {
                $dateClause = "AND gs.created_at >= DATE_SUB(NOW(), INTERVAL 1 DAY)";
            } elseif ($filter === 'weekly') {
                $dateClause = "AND gs.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)";
            } elseif ($filter === 'monthly') {
                $dateClause = "AND gs.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)";
            }

            // Reflex test leaderboard sorting (lowest millisecond time is best!)
            $sortOrder = ($gameSlug === 'reflex') ? "ASC" : "DESC";

            if (!empty($dateClause)) {
                $q = "
                    SELECT 
                        fu.id as user_id,
                        fu.username,
                        fu.avatar,
                        fu.country,
                        fu.level,
                        " . ($gameSlug === 'reflex' ? "MIN(gs.score)" : "MAX(gs.score)") . " as best_score,
                        MIN(gs.created_at) as earned_at
                    FROM game_scores gs
                    JOIN fan_users fu ON gs.user_id = fu.id
                    WHERE gs.game_id = :game_id $dateClause
                    GROUP BY fu.id
                    ORDER BY best_score $sortOrder, earned_at ASC
                    LIMIT 100
                ";
                $stmt = $db->prepare($q);
                $stmt->execute(['game_id' => $gameId]);
            } else {
                $q = "
                    SELECT 
                        fu.id as user_id,
                        fu.username,
                        fu.avatar,
                        fu.country,
                        fu.level,
                        lb.best_score,
                        lb.updated_at as earned_at
                    FROM leaderboards lb
                    JOIN fan_users fu ON lb.user_id = fu.id
                    WHERE lb.game_id = :game_id
                    ORDER BY lb.best_score $sortOrder, earned_at ASC
                    LIMIT 100
                ";
                $stmt = $db->prepare($q);
                $stmt->execute(['game_id' => $gameId]);
            }

            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

            echo json_encode([
                'success' => true,
                'leaderboard' => $rows
            ]);
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'error' => 'Database error: ' . $e->getMessage()]);
        }
        break;

    // ─── PLAYER PROFILE DETAILED LOOKUP ──────────────────────────────────────
    case 'get_profile':
        $userId = intval($input['user_id'] ?? 0);
        if ($userId <= 0) {
            echo json_encode(['success' => false, 'error' => 'Valid user ID is required.']);
            break;
        }

        try {
            $stmt = $db->prepare("
                SELECT id, display_name, username, avatar, country, level, xp, coins, highest_score, favorite_game, created_at 
                FROM fan_users 
                WHERE id = ? LIMIT 1
            ");
            $stmt->execute([$userId]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$user) {
                echo json_encode(['success' => false, 'error' => 'Fan profile not found.']);
                break;
            }

            // Games played count
            $games_stmt = $db->prepare("SELECT COUNT(DISTINCT game_id) FROM game_scores WHERE user_id = ?");
            $games_stmt->execute([$userId]);
            $games_played = $games_stmt->fetchColumn();

            // Total matches count
            $matches_stmt = $db->prepare("SELECT COUNT(*) FROM game_scores WHERE user_id = ?");
            $matches_stmt->execute([$userId]);
            $total_matches = $matches_stmt->fetchColumn();

            // Achievements list
            $ach_stmt = $db->prepare("
                SELECT a.title, a.description, a.icon, ua.earned_at
                FROM fan_user_achievements ua
                JOIN fan_achievements a ON ua.achievement_id = a.id
                WHERE ua.user_id = ?
                ORDER BY ua.earned_at DESC
            ");
            $ach_stmt->execute([$userId]);
            $achievements = $ach_stmt->fetchAll(PDO::FETCH_ASSOC);

            // Recent activity timeline (Last 5 scores or badge unlocks)
            $timeline = [];

            // Fetch recent games played
            $recent_stmt = $db->prepare("
                SELECT g.name as game_name, gs.score, gs.created_at, 'game' as type 
                FROM game_scores gs
                JOIN games g ON gs.game_id = g.id
                WHERE gs.user_id = ?
                ORDER BY gs.created_at DESC
                LIMIT 5
            ");
            $recent_stmt->execute([$userId]);
            $recent_scores = $recent_stmt->fetchAll(PDO::FETCH_ASSOC);

            foreach ($recent_scores as $score_row) {
                $timeline[] = [
                    'label' => "Played {$score_row['game_name']}",
                    'detail' => "Score: " . number_format($score_row['score']),
                    'date' => $score_row['created_at'],
                    'timestamp' => strtotime($score_row['created_at']),
                    'icon' => 'fa-solid fa-gamepad text-gold'
                ];
            }

            // Fetch badges earned
            foreach ($achievements as $ach_row) {
                $timeline[] = [
                    'label' => "Unlocked {$ach_row['title']}",
                    'detail' => $ach_row['description'],
                    'date' => $ach_row['earned_at'],
                    'timestamp' => strtotime($ach_row['earned_at']),
                    'icon' => 'fa-solid fa-trophy text-yellow-500'
                ];
            }

            // Sort timeline descending
            usort($timeline, function($a, $b) {
                return $b['timestamp'] <=> $a['timestamp'];
            });
            $timeline = array_slice($timeline, 0, 8); // top 8 activities

            echo json_encode([
                'success' => true,
                'profile' => [
                    'display_name' => $user['display_name'],
                    'username' => $user['username'],
                    'avatar' => $user['avatar'],
                    'country' => $user['country'],
                    'level' => $user['level'],
                    'xp' => $user['xp'],
                    'coins' => $user['coins'],
                    'created_at' => date('F Y', strtotime($user['created_at'])),
                    'games_played' => $games_played,
                    'total_matches' => $total_matches,
                    'highest_score' => $user['highest_score'],
                    'favorite_game' => $user['favorite_game'] ?: 'None yet',
                    'achievements' => $achievements,
                    'timeline' => $timeline
                ]
            ]);
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'error' => 'Database error: ' . $e->getMessage()]);
        }
        break;

    default:
        echo json_encode(['success' => false, 'error' => 'Invalid action.']);
        break;
}
