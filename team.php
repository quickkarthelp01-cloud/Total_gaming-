<?php
// team.php – Restructured Roster and Command Center Viewer
require_once __DIR__ . '/config/site.php';
require_once __DIR__ . '/config/database.php';

$page = 'team';

try {
    $pdo = db();

    // Fetch all active game titles
    $game_titles = $pdo->query("SELECT * FROM game_titles WHERE status = 'Enabled' ORDER BY id ASC")->fetchAll();

    // Determine what we are viewing
    $active_slug = trim($_GET['game'] ?? '');
    
    // Normalize redirect/shortcut names
    if (strtolower($active_slug) === 'freefire') {
        $active_slug = 'free-fire-max';
    }

    $is_command_center = (strtolower($active_slug) === 'command-center');
    $active_game = null;

    if ($is_command_center) {
        $page_title = 'Command Center – Total Gaming Esports | TG Roster';
        $page_description = 'The tactical command and management guiding Total Gaming Esports from behind the scenes.';
    } else {
        // Find corresponding game
        foreach ($game_titles as $gt) {
            if (strtolower($gt['slug']) === strtolower($active_slug)) {
                $active_game = $gt;
                break;
            }
        }
        // Fallback: If no valid game/command center slug is provided, default to the first active game title (Free Fire MAX)
        if (!$active_game && !empty($game_titles)) {
            $active_game = $game_titles[0];
            $active_slug = $active_game['slug'];
        }
        
        if ($active_game) {
            $page_title = $active_game['name'] . ' Division – Total Gaming Esports | TG Roster';
            $page_description = 'Meet the elite players and creators representing Total Gaming Esports in ' . $active_game['name'] . '.';
        } else {
            $page_title = 'Meet The Fleet – Total Gaming Esports';
            $page_description = 'The elite players and creators representing Total Gaming Esports.';
        }
    }

    $db_ok = true;
} catch (Exception $e) {
    $db_ok = false;
    $game_titles = [];
    $is_command_center = false;
    $active_game = null;
}

// Fetch Roster Data based on View Mode
$players = [];
$creators = [];
$staff = [];
$division_stats = [
    'earnings' => 0.00,
    'wins' => 0,
    'championships' => 0,
    'players_count' => 0,
    'creators_count' => 0
];

if ($db_ok) {
    if ($is_command_center) {
        // Fetch only Staff
        $stmt = $pdo->prepare("SELECT * FROM members WHERE member_type = 'Staff' AND status != 'Former' ORDER BY sort_order ASC, real_name ASC");
        $stmt->execute();
        $staff = $stmt->fetchAll();
    } elseif ($active_game) {
        // Fetch players for active game title
        $stmt = $pdo->prepare("SELECT * FROM members WHERE member_type = 'Player' AND game_title_id = ? AND status != 'Former' ORDER BY sort_order ASC, real_name ASC");
        $stmt->execute([$active_game['id']]);
        $players = $stmt->fetchAll();

        // Fetch creators for active game title
        $stmt = $pdo->prepare("SELECT * FROM members WHERE member_type = 'Creator' AND game_title_id = ? AND status != 'Former' ORDER BY sort_order ASC, real_name ASC");
        $stmt->execute([$active_game['id']]);
        $creators = $stmt->fetchAll();

        // Calculate Stats
        $division_stats['players_count'] = count($players);
        $division_stats['creators_count'] = count($creators);

        foreach ($players as $p) {
            $division_stats['earnings'] += floatval($p['earnings'] ?? 0);
            
            // Look up player statistics
            $stat_stmt = $pdo->prepare("SELECT tournament_wins, championship_titles FROM player_statistics WHERE player_id = ?");
            $stat_stmt->execute([$p['id']]);
            $stats = $stat_stmt->fetch();
            if ($stats) {
                $division_stats['wins'] += intval($stats['tournament_wins'] ?? 0);
                $division_stats['championships'] += intval($stats['championship_titles'] ?? 0);
            }
        }
    }
}

// Helper for status badge
if (!function_exists('getStatusBadge')) {
    function getStatusBadge(string $status, int $is_igl = 0): string {
        if ($is_igl) return '<span class="player-card-status status-igl"><i class="fas fa-crown" style="font-size:0.55rem;margin-right:3px;"></i>IGL</span>';
        return match ($status) {
            'Active'   => '<span class="player-card-status status-active">● Active</span>',
            'Inactive' => '<span class="player-card-status status-inactive">● Inactive</span>',
            default    => '<span class="player-card-status status-inactive">● ' . htmlspecialchars($status) . '</span>',
        };
    }
}

// Helper for coming soon layout
if (!function_exists('renderComingSoonPlaceholder')) {
    function renderComingSoonPlaceholder(string $title) {
        $api_division = $title;
        ?>
        <div style="max-width: 900px; margin: 40px auto; padding: 60px 24px; text-align: center; background: rgba(26,26,26,0.4); border: 1px solid var(--gold-border); border-radius: 20px; backdrop-filter: blur(15px); -webkit-backdrop-filter: blur(15px); position: relative; overflow: hidden;" data-aos="fade-up">
            
            <!-- Premium Radial Glow -->
            <div style="position: absolute; inset: 0; background: radial-gradient(circle at center, rgba(245,197,66,0.08) 0%, transparent 70%); pointer-events: none; z-index: 1;"></div>
            <div style="position: absolute; inset: 0; background-image: linear-gradient(rgba(255,255,255,0.015) 1px, transparent 1px), linear-gradient(90deg, rgba(255,255,255,0.015) 1px, transparent 1px); background-size: 30px 30px; opacity: 0.3; pointer-events: none; z-index: 1;"></div>

            <div style="position: relative; z-index: 2; display: flex; flex-direction: column; align-items: center; justify-content: center;">
                <!-- Premium Esports Icon/Visual -->
                <div style="position: relative; width: 120px; height: 120px; display: flex; align-items: center; justify-content: center; margin-bottom: 30px;">
                    <div class="coming-soon-ring" style="position: absolute; width: 100%; height: 100%; border: 2px dashed rgba(245, 197, 66, 0.4); border-radius: 50%; animation: spin 20s linear infinite;"></div>
                    <div class="coming-soon-ring-inner" style="position: absolute; width: 80%; height: 80%; border: 1px solid rgba(245, 197, 66, 0.2); border-radius: 50%; background: rgba(10,10,10,0.6); display: flex; align-items: center; justify-content: center;">
                        <i class="fas fa-circle-nodes text-gold" style="font-size: 2.2rem; color: var(--gold); filter: drop-shadow(0 0 10px rgba(245,197,66,0.6));"></i>
                    </div>
                </div>

                <span style="font-size: 0.75rem; font-weight: 700; letter-spacing: 4px; text-transform: uppercase; color: var(--gold); margin-bottom: 12px; background: rgba(245,197,66,0.1); border: 1px solid rgba(245,197,66,0.25); padding: 4px 16px; border-radius: 20px;">
                    <?= htmlspecialchars(strtoupper($title)) ?> DIVISION
                </span>
                
                <h2 style="font-family: var(--font-heading); font-size: clamp(2rem, 5vw, 3.5rem); letter-spacing: 2px; color: #FFF; margin-bottom: 16px; text-transform: uppercase;">
                    Roster Announcement <span style="color: var(--gold);">Coming Soon</span>
                </h2>
                
                <p style="font-size: 0.95rem; color: var(--gray-mid); max-width: 550px; margin: 0 auto 32px; line-height: 1.8;">
                    The war room is active. Strategy boards are set. We are assembling an elite force to represent The Black Fleet in <?= htmlspecialchars($title) ?>. Sign up to get notified the second they drop!
                </p>

                <!-- Notify Form -->
                <form class="notify-soon-form" style="width: 100%; max-width: 480px; display: flex; flex-direction: column; sm:flex-row gap: 12px; background: rgba(10,10,10,0.5); border: 1px solid rgba(255,255,255,0.05); padding: 8px; border-radius: 12px;">
                    <input type="hidden" name="division" value="<?= htmlspecialchars($api_division) ?>">
                    <div style="display: flex; flex: 1; flex-direction: column; sm:flex-row gap: 8px; width: 100%;">
                        <input type="text" name="name" placeholder="Your Name" required style="flex: 1; background: rgba(20,20,20,0.8); border: 1px solid rgba(255,255,255,0.08); padding: 12px 16px; border-radius: 8px; font-size: 0.85rem; color: #FFF; outline: none; transition: border-color 0.25s;" onfocus="this.style.borderColor='var(--gold)';" onblur="this.style.borderColor='rgba(255,255,255,0.08)';">
                        <input type="email" name="email" placeholder="your@email.com" required style="flex: 1; background: rgba(20,20,20,0.8); border: 1px solid rgba(255,255,255,0.08); padding: 12px 16px; border-radius: 8px; font-size: 0.85rem; color: #FFF; outline: none; transition: border-color 0.25s;" onfocus="this.style.borderColor='var(--gold)';" onblur="this.style.borderColor='rgba(255,255,255,0.08)';">
                    </div>
                    <button type="submit" class="btn btn-gold btn-sm" style="padding: 12px 24px; font-weight: bold; border-radius: 8px; text-transform: uppercase; letter-spacing: 1px; white-space: nowrap; transition: all 0.25s; cursor: pointer; border: none; font-size: 0.8rem; display: flex; align-items: center; justify-content: center;">
                        Notify Me
                    </button>
                </form>
                <div class="notify-status-msg" style="margin-top: 16px; font-size: 0.8rem; font-weight: bold; display: none;"></div>
            </div>
        </div>
        <?php
    }
}

include __DIR__ . '/includes/header.php';
?>

<style>
.tabs-container::-webkit-scrollbar {
    display: none;
}
.game-tab-btn {
    position: relative;
    outline: none;
}
.game-tab-btn::after {
    content: '';
    position: absolute;
    bottom: -2px;
    left: 0;
    width: 100%;
    height: 2px;
    background: var(--gold);
    transform: scaleX(0);
    transition: transform 0.3s ease;
}
.game-tab-btn.tab-active::after {
    transform: scaleX(1);
}

/* Image Crop Fixes */
.player-card-image-wrap {
    width: 100%;
    position: relative;
    background: radial-gradient(circle at center, rgba(30, 30, 30, 0.4) 0%, rgba(10, 10, 10, 0.9) 100%);
    display: flex;
    align-items: flex-start;
    justify-content: center;
    overflow: hidden;
    cursor: pointer;
}
.player-card-image-wrap::after {
    content: '';
    position: absolute;
    bottom: 0;
    left: 0;
    right: 0;
    height: 40%;
    background: linear-gradient(to top, var(--black-2), transparent);
    pointer-events: none;
    z-index: 1;
}
.player-card-img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    object-position: center top;
    transition: transform 0.4s cubic-bezier(0.165, 0.84, 0.44, 1);
    z-index: 0;
}
.player-card:hover .player-card-img {
    transform: scale(1.04);
}

@media (min-width: 1024px) {
    .player-card-image-wrap {
        height: 380px;
    }
}
@media (min-width: 768px) and (max-width: 1023px) {
    .player-card-image-wrap {
        height: 320px;
    }
}
@media (max-width: 767px) {
    .player-card-image-wrap {
        height: 280px;
    }
}

/* Creators / Crew image wrap */
.creator-card-image-wrap {
    width: 100%;
    height: 420px;
    overflow: hidden;
    background: var(--black-3);
    display: flex;
    align-items: flex-start;
    justify-content: center;
    position: relative;
}
.creator-card-image-wrap::after {
    content: '';
    position: absolute;
    bottom: 0;
    left: 0;
    right: 0;
    height: 40%;
    background: linear-gradient(to top, var(--black-2), transparent);
    pointer-events: none;
    z-index: 1;
}
.creator-card-img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    object-position: center top;
    z-index: 0;
}

/* Staff image wrap */
.staff-card-image-wrap {
    width: 100%;
    height: 320px;
    overflow: hidden;
    background: var(--black-3);
    display: flex;
    align-items: flex-start;
    justify-content: center;
    position: relative;
}
.staff-card-image-wrap::after {
    content: '';
    position: absolute;
    bottom: 0;
    left: 0;
    right: 0;
    height: 40%;
    background: linear-gradient(to top, var(--black-2), transparent);
    pointer-events: none;
    z-index: 1;
}
.staff-card-img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    object-position: center top;
    z-index: 0;
}
@keyframes spin {
    100% {
        transform: rotate(360deg);
    }
}
</style>

<?php
if ($is_command_center) {
    $banner_title = "Command Center";
    $banner_tag = "THE STRATEGISTS";
    $banner_desc = "The tactical command guiding Total Gaming Esports from behind the scenes.";
    $breadcrumbs = ["The Fleet" => "", "Command Center" => ""];
} elseif ($active_game) {
    $banner_title = $active_game['name'];
    $banner_tag = "THE BLACK FLEET";
    $banner_desc = $active_game['description'] ?: "The elite squads representing Total Gaming Esports.";
    $breadcrumbs = ["The Fleet" => "", $active_game['name'] => ""];
} else {
    $banner_title = "Meet The Fleet";
    $banner_tag = "THE BLACK FLEET";
    $banner_desc = "The elite players and creators representing Total Gaming Esports.";
    $breadcrumbs = ["The Fleet" => ""];
}
include __DIR__ . '/includes/banner.php';
?>

<!-- ════════════════ DIVISION TAB NAV ════════════════ -->
<div id="game-tabs-section" style="background:var(--black-2);border-bottom:1px solid var(--gold-border);position:sticky;top:80px;z-index:50;" data-aos="fade-down">
    <div class="container">
        <div class="tabs-container" style="display:flex;gap:0;overflow-x:auto;scrollbar-width:none;-ms-overflow-style:none;">
            <?php foreach ($game_titles as $gt): 
                $is_active = ($active_game && $active_game['id'] == $gt['id']);
            ?>
                <a class="game-tab-btn <?= $is_active ? 'tab-active' : '' ?>" 
                   href="<?= BASE_URL ?>/team.php?game=<?= htmlspecialchars($gt['slug']) ?>" 
                   style="padding:20px 32px;font-family:var(--font-body);font-size:0.8rem;font-weight:700;letter-spacing:2px;text-transform:uppercase;color:<?= $is_active ? 'var(--gold)' : 'var(--gray-mid)' ?>;border-bottom:2px solid <?= $is_active ? 'var(--gold)' : 'transparent' ?>;white-space:nowrap;background:none;cursor:pointer;transition:all 0.25s;text-decoration:none;border-top:none;border-left:none;border-right:none;display:inline-block;">
                    <i class="fas fa-crosshairs" style="margin-right:8px;"></i><?= htmlspecialchars($gt['name']) ?>
                </a>
            <?php endforeach; ?>
            
            <a class="game-tab-btn <?= $is_command_center ? 'tab-active' : '' ?>" 
               href="<?= BASE_URL ?>/team.php?game=command-center" 
               style="padding:20px 32px;font-family:var(--font-body);font-size:0.8rem;font-weight:700;letter-spacing:2px;text-transform:uppercase;color:<?= $is_command_center ? 'var(--gold)' : 'var(--gray-mid)' ?>;border-bottom:2px solid <?= $is_command_center ? 'var(--gold)' : 'transparent' ?>;white-space:nowrap;background:none;cursor:pointer;transition:all 0.25s;text-decoration:none;border-top:none;border-left:none;border-right:none;display:inline-block;">
                <i class="fas fa-shield-halved" style="margin-right:8px;"></i>Command Center
            </a>
        </div>
    </div>
</div>

<?php if (!$is_command_center && $active_game): ?>
    <!-- ════════════════ DIVISION STATISTICS ════════════════ -->
    <div class="container" style="margin-top: 40px; margin-bottom: 20px;">
        <div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 20px;" class="stats-grid" data-aos="fade-up">
            <!-- Winnings -->
            <div style="background: rgba(18, 18, 18, 0.4); border: 1px solid var(--gold-border); border-radius: 16px; padding: 24px; text-align: center; backdrop-filter: blur(12px);" class="stat-card">
                <span style="font-size: 0.65rem; color: var(--gray-dark); text-transform: uppercase; letter-spacing: 2px; font-weight: 600; display: block; margin-bottom: 6px;">Total Winnings</span>
                <span style="font-family: var(--font-heading); font-size: clamp(1.8rem, 4vw, 2.5rem); color: var(--gold); font-weight: bold; letter-spacing: 1px;">
                    $239000+
                </span>
            </div>
            <!-- Championships -->
            <div style="background: rgba(18, 18, 18, 0.4); border: 1px solid var(--gold-border); border-radius: 16px; padding: 24px; text-align: center; backdrop-filter: blur(12px);" class="stat-card">
                <span style="font-size: 0.65rem; color: var(--gray-dark); text-transform: uppercase; letter-spacing: 2px; font-weight: 600; display: block; margin-bottom: 6px;">Championships</span>
                <span style="font-family: var(--font-heading); font-size: clamp(1.8rem, 4vw, 2.5rem); color: #FFF; font-weight: bold; letter-spacing: 1px;">
                    <?= $division_stats['championships'] ?> Titles
                </span>
            </div>
            <!-- Active Athletes -->
            <div style="background: rgba(18, 18, 18, 0.4); border: 1px solid var(--gold-border); border-radius: 16px; padding: 24px; text-align: center; backdrop-filter: blur(12px);" class="stat-card">
                <span style="font-size: 0.65rem; color: var(--gray-dark); text-transform: uppercase; letter-spacing: 2px; font-weight: 600; display: block; margin-bottom: 6px;">Active Athletes</span>
                <span style="font-family: var(--font-heading); font-size: clamp(1.8rem, 4vw, 2.5rem); color: #FFF; font-weight: bold; letter-spacing: 1px;">
                    <?= $division_stats['players_count'] ?> Active
                </span>
            </div>
            <!-- Assigned Creators -->
            <div style="background: rgba(18, 18, 18, 0.4); border: 1px solid var(--gold-border); border-radius: 16px; padding: 24px; text-align: center; backdrop-filter: blur(12px);" class="stat-card">
                <span style="font-size: 0.65rem; color: var(--gray-dark); text-transform: uppercase; letter-spacing: 2px; font-weight: 600; display: block; margin-bottom: 6px;">Content Crew</span>
                <span style="font-family: var(--font-heading); font-size: clamp(1.8rem, 4vw, 2.5rem); color: #FFF; font-weight: bold; letter-spacing: 1px;">
                    <?= $division_stats['creators_count'] ?> Creators
                </span>
            </div>
        </div>
    </div>

    <!-- ════════════════ PLAYERS SECTION ════════════════ -->
    <div id="players-section" class="container py-8">
        <div class="game-division-panel active" style="display: block; opacity: 1;">
            <?php if (!empty($players)): ?>
                <!-- Roster Count Banner -->
                <div style="display:flex;align-items:center;gap:16px;margin-bottom:40px;padding:16px 24px;background:var(--glass-bg);border:1px solid var(--gold-border);border-radius:12px;" data-aos="fade-up">
                    <div style="display:flex;align-items:center;gap:8px;">
                        <span style="width:10px;height:10px;border-radius:50%;background:#4ade80;display:inline-block;box-shadow:0 0 8px rgba(74,222,128,0.6);"></span>
                        <span style="font-size:0.75rem;font-weight:700;letter-spacing:2px;text-transform:uppercase;color:#4ade80;">ACTIVE DIVISION</span>
                    </div>
                    <div style="width:1px;height:20px;background:var(--black-5);"></div>
                    <span style="font-size:0.8rem;color:var(--gray-mid);"><?= count($players) ?> Players</span>
                </div>

                <!-- Player Grid -->
                <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:28px;" class="roster-grid">
                    <?php foreach ($players as $i => $player):
                        $delay = ($i % 3) * 100;
                        $is_igl = (int)($player['is_igl'] ?? 0);
                        $achiev = array_filter(array_map('trim', explode(',', $player['achievements'] ?? '')));
                    ?>
                        <div class="player-card glass-card hover-glow" data-aos="fade-up" data-aos-delay="<?= $delay ?>" style="border: 1px solid var(--gold-border); border-radius: 16px; overflow: hidden; display: flex; flex-direction: column; background: rgba(18, 18, 18, 0.4); backdrop-filter: blur(12px); -webkit-backdrop-filter: blur(12px); transition: all 0.3s ease;">
                            
                            <!-- Image Container -->
                            <div class="player-card-image-wrap" onclick="window.location.href='<?= BASE_URL ?>/player/<?= htmlspecialchars($player['slug']) ?>';">
                                <?= getStatusBadge($player['status'] ?? 'Active', $is_igl) ?>
                                <?php if (!empty($player['profile_image'])): ?>
                                    <img src="<?= BASE_URL . '/' . htmlspecialchars($player['profile_image']) ?>" alt="<?= htmlspecialchars($player['ign']) ?>" class="player-card-img">
                                <?php else: ?>
                                    <div class="player-img-placeholder" style="padding: 40px; text-align: center; color: var(--gray-mid); width: 100%; height: 100%; display: flex; flex-direction: column; align-items: center; justify-content: center;">
                                        <div style="position:relative;margin-bottom:12px;">
                                            <div style="width:80px;height:80px;border-radius:50%;border:2px solid var(--gold-border);display:flex;align-items:center;justify-content:center;background:var(--glass-bg-md); margin: 0 auto;">
                                                <i class="fas fa-user-secret" style="font-size:2rem;color:var(--gold);opacity:0.4;"></i>
                                            </div>
                                        </div>
                                        <span style="font-size: 0.75rem; text-transform: uppercase; letter-spacing: 1px; color: var(--gray-dark);">Image Coming Soon</span>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <!-- Info Body -->
                            <div class="player-card-body" style="padding: 24px; display: flex; flex-direction: column; flex-grow: 1;">
                                <div style="display: flex; align-items: baseline; justify-content: space-between; margin-bottom: 4px;">
                                    <h3 style="font-family: var(--font-heading); font-size: 1.8rem; letter-spacing: 2px; color: var(--white); margin: 0; cursor: pointer;" onclick="window.location.href='<?= BASE_URL ?>/player/<?= htmlspecialchars($player['slug']) ?>';">
                                        <?= htmlspecialchars($player['ign']) ?>
                                    </h3>
                                    <div style="display: flex; align-items: center; gap: 4px; font-size: 0.75rem; color: var(--gray-mid);">
                                        <i class="fas fa-location-dot" style="color: var(--gold); font-size: 0.7rem;"></i>
                                        <span><?= htmlspecialchars($player['country'] ?? 'India') ?></span>
                                    </div>
                                </div>
                                
                                <?php if (!empty($player['real_name'])): ?>
                                    <p style="font-size: 0.85rem; color: var(--gray-mid); margin: 0 0 12px 0; font-weight: 300;"><?= htmlspecialchars($player['real_name']) ?></p>
                                <?php endif; ?>

                                <div style="display: flex; flex-direction: column; gap: 8px; margin-bottom: 20px;">
                                    <div style="font-size: 0.75rem; color: var(--gray-dark);">
                                        <span style="color: var(--gold); font-weight: bold; text-transform: uppercase; letter-spacing: 1px; display: block; margin-bottom: 2px;">Role</span>
                                        <span style="color: #FFF; font-weight: 600;"><?= htmlspecialchars($player['role'] ?? 'Professional Player') ?></span>
                                    </div>

                                    <?php if (!empty($player['join_date'])): ?>
                                        <div style="font-size: 0.75rem; color: var(--gray-dark);">
                                            <span style="color: var(--gold); font-weight: bold; text-transform: uppercase; letter-spacing: 1px; display: block; margin-bottom: 2px;">Join Date</span>
                                            <span style="color: #FFF;"><?= date('d M Y', strtotime($player['join_date'])) ?></span>
                                        </div>
                                    <?php endif; ?>

                                    <?php if (!empty($achiev)): ?>
                                        <div style="font-size: 0.75rem; color: var(--gray-dark);">
                                            <span style="color: var(--gold); font-weight: bold; text-transform: uppercase; letter-spacing: 1px; display: block; margin-bottom: 4px;">Key Achievements</span>
                                            <div style="display: flex; flex-wrap: wrap; gap: 6px;">
                                                <?php foreach ($achiev as $badge): ?>
                                                    <span class="achievement-badge" style="background: rgba(245,197,66,0.08); border: 1px solid rgba(245,197,66,0.15); border-radius: 4px; padding: 2px 8px; font-size: 0.65rem; color: var(--gold); display: inline-flex; align-items: center; gap: 4px;">
                                                        <i class="fas fa-star" style="font-size: 0.5rem;"></i>
                                                        <?= htmlspecialchars($badge) ?>
                                                    </span>
                                                <?php endforeach; ?>
                                            </div>
                                        </div>
                                    <?php endif; ?>
                                </div>

                                <a href="<?= BASE_URL ?>/player/<?= htmlspecialchars($player['slug']) ?>" class="btn btn-gold btn-sm w-full text-center mt-auto" style="display: block; text-decoration: none;">
                                    View Profile
                                </a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <?php renderComingSoonPlaceholder($active_game['name']); ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- ════════════════ CONTENT CREW (CREATORS) ════════════════ -->
    <?php if (!empty($creators)): ?>
    <section id="creators-section" class="section" style="border-top: 1px solid var(--black-5); padding: 80px 0;">
        <div class="container">

            <!-- Section Header -->
            <div style="text-align:center;margin-bottom:64px;" data-aos="fade-up">
                <div class="section-label" style="justify-content:center;"><span>CONTENT CREW</span></div>
                <h2 class="section-title">THE <span>CREATORS</span></h2>
                <p class="section-subtitle" style="margin:0 auto;">The voices, faces, and energy that bring Total Gaming Esports to millions of fans.</p>
            </div>

            <!-- Creator Cards -->
            <?php foreach ($creators as $ci => $creator): 
                $socials = json_decode($creator['social_links'] ?? '{}', true);
            ?>
                <div class="gold-card" style="margin-bottom:40px;display:grid;grid-template-columns:340px 1fr;min-height:420px;overflow:hidden; border: 1px solid var(--gold-border); border-radius: 16px;" data-aos="fade-up" data-aos-delay="<?= $ci * 100 ?>">

                    <!-- Left: Creator Image -->
                    <div class="creator-card-image-wrap" style="cursor:pointer;" onclick="window.location.href='<?= BASE_URL ?>/creator/<?= htmlspecialchars($creator['slug']) ?>';">
                        <?php if (!empty($creator['profile_image'])): ?>
                            <img src="<?= BASE_URL . '/' . htmlspecialchars($creator['profile_image']) ?>" alt="<?= htmlspecialchars($creator['real_name']) ?>" class="creator-card-img">
                        <?php else: ?>
                            <div style="width:100%;height:100%;display:flex;flex-direction:column;align-items:center;justify-content:center;background:linear-gradient(135deg,var(--black-3) 0%,var(--black-4) 50%,var(--black-3) 100%);position:relative;">
                                <div style="position:absolute;inset:0;background-image:linear-gradient(var(--black-5) 1px,transparent 1px),linear-gradient(90deg,var(--black-5) 1px,transparent 1px);background-size:30px 30px;opacity:0.4;"></div>
                                <div style="position:absolute;inset:0;background:radial-gradient(ellipse 80% 60% at 50% 50%,rgba(245,197,66,0.08) 0%,transparent 70%);"></div>
                                <i class="fas fa-clapperboard" style="font-size:3rem;color:var(--gold);opacity:0.3;"></i>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Right: Content -->
                    <div style="padding:40px;display:flex;flex-direction:column;justify-content:center;background:var(--black-2);position:relative;">
                        <span style="font-size:0.75rem;font-weight:700;letter-spacing:3px;text-transform:uppercase;color:var(--gold);margin-bottom:8px;display:block;">
                            <?= htmlspecialchars($creator['role'] ?? 'Content Creator') ?>
                        </span>
                        
                        <h3 style="font-family:var(--font-heading);font-size: clamp(2rem, 4vw, 3rem);letter-spacing:1px;color:#FFF;margin-bottom:4px;text-transform:uppercase;cursor:pointer;" onclick="window.location.href='<?= BASE_URL ?>/creator/<?= htmlspecialchars($creator['slug']) ?>';">
                            <?= htmlspecialchars($creator['real_name']) ?>
                        </h3>
                        
                        <?php if (!empty($creator['ign'])): ?>
                            <span style="font-size:0.9rem;color:var(--gray-mid);margin-bottom:20px;display:block;font-weight:300;">Also known as <strong style="color:var(--gold);font-weight:600;"><?= htmlspecialchars($creator['ign']) ?></strong></span>
                        <?php endif; ?>

                        <div style="width:40px;height:2px;background:var(--gold);margin-bottom:24px;"></div>
                        
                        <p style="font-size:0.95rem;color:var(--gray-mid);line-height:1.7;margin-bottom:28px;max-width:650px;">
                            <?= htmlspecialchars($creator['biography'] ?? $creator['description'] ?? 'Total Gaming official Content Crew influencer.') ?>
                        </p>

                        <!-- Stats Row -->
                        <div style="display:flex;gap:40px;margin-bottom:32px;">
                            <div>
                                <span style="font-size:0.65rem;color:var(--gray-dark);text-transform:uppercase;letter-spacing:1px;display:block;margin-bottom:4px;font-weight:600;">Reach / Audience</span>
                                <span style="font-size:1.6rem;font-family:var(--font-heading);color:#FFF;font-weight:bold;letter-spacing:1px;"><?= htmlspecialchars($creator['experience'] ?? '0') ?> Subscribers</span>
                            </div>
                        </div>

                        <!-- Action & Socials Row -->
                        <div style="display:flex;align-items:center;gap:20px;flex-wrap:wrap;margin-top:10px;padding-top:20px;border-top:1px solid rgba(255,255,255,0.05);">
                            <a href="<?= BASE_URL ?>/creator/<?= htmlspecialchars($creator['slug']) ?>" class="btn btn-gold btn-sm" style="text-decoration: none;">
                                View Profile
                            </a>
                            
                            <div style="display:flex;gap:16px;">
                                <?php if (!empty($socials['youtube'])): ?>
                                    <a href="<?= htmlspecialchars($socials['youtube']) ?>" target="_blank" class="btn btn-outline btn-circle" style="color: #ff0000; border-color: rgba(255,0,0,0.2);"><i class="fab fa-youtube"></i></a>
                                <?php endif; ?>
                                <?php if (!empty($socials['instagram'])): ?>
                                    <a href="<?= htmlspecialchars($socials['instagram']) ?>" target="_blank" class="btn btn-outline btn-circle" style="color: #e1306c; border-color: rgba(225,48,108,0.2);"><i class="fab fa-instagram"></i></a>
                                <?php endif; ?>
                                <?php if (!empty($socials['twitter'])): ?>
                                    <a href="<?= htmlspecialchars($socials['twitter']) ?>" target="_blank" class="btn btn-outline btn-circle" style="color: #1da1f2; border-color: rgba(29,161,242,0.2);"><i class="fab fa-twitter"></i></a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </section>
    <?php endif; ?>

<?php elseif ($is_command_center): ?>
    <!-- ════════════════ COMMAND CENTER (STAFF) ════════════════ -->
    <section id="staff-section" class="section bg-black-2" style="border-top:1px solid var(--black-5); padding: 80px 0;">
        <div class="container">

            <!-- Section Header -->
            <div style="text-align:center;margin-bottom:64px;" data-aos="fade-up">
                <div class="section-label" style="justify-content:center;"><span>COMMAND CENTER</span></div>
                <h2 class="section-title">THE <span>STRATEGISTS</span></h2>
                <p class="section-subtitle" style="margin:0 auto;">The tactical command guiding Total Gaming Esports from behind the scenes.</p>
            </div>

            <!-- Staff Grid -->
            <?php if (empty($staff)): ?>
                <div style="text-align:center;padding:60px;color:var(--gray-mid);">
                    <i class="fas fa-user-tie" style="font-size:3rem;opacity:0.2;margin-bottom:16px;display:block;"></i>
                    <p>No staff members found in database.</p>
                </div>
            <?php else: ?>
                <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:28px;" class="roster-grid">
                    <?php foreach ($staff as $si => $s): 
                        $s_socials = json_decode($s['social_links'] ?? '{}', true);
                        $s_type = $s['staff_role'] ?? $s['experience'] ?? 'Other';
                    ?>
                        <div class="glass-card hover-glow" data-aos="fade-up" data-aos-delay="<?= $si * 80 ?>" style="border: 1px solid var(--gold-border); border-radius: 16px; overflow: hidden; display: flex; flex-direction: column; background: rgba(18, 18, 18, 0.4); backdrop-filter: blur(12px); transition: all 0.3s ease;">
                            
                            <!-- Staff Image -->
                            <div class="staff-card-image-wrap" style="cursor:pointer;" onclick="window.location.href='<?= BASE_URL ?>/staff/<?= htmlspecialchars($s['slug']) ?>';">
                                <?php if (!empty($s['profile_image'])): ?>
                                    <img src="<?= BASE_URL . '/' . htmlspecialchars($s['profile_image']) ?>" alt="<?= htmlspecialchars($s['real_name']) ?>" class="staff-card-img">
                                <?php else: ?>
                                    <div style="width:100%;height:100%;display:flex;align-items:center;justify-content:center;background:var(--black-3);color:var(--gray-mid);">
                                        <i class="fas fa-user-gear" style="font-size:2.5rem;opacity:0.2;"></i>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <!-- Staff Body -->
                            <div style="padding:24px;display:flex;flex-direction:column;flex-grow:1;">
                                <span style="font-size:10px; font-weight:700;letter-spacing:2px;text-transform:uppercase;color:var(--gold);margin-bottom:6px;display:block;">
                                    <?= htmlspecialchars($s_type) ?>
                                </span>
                                
                                <h3 style="font-family:var(--font-heading);font-size:1.6rem;letter-spacing:1px;color:#FFF;margin-bottom:4px;text-transform:uppercase;cursor:pointer;" onclick="window.location.href='<?= BASE_URL ?>/staff/<?= htmlspecialchars($s['slug']) ?>';">
                                    <?= htmlspecialchars($s['real_name']) ?>
                                </h3>
                                
                                <p style="font-size:0.8rem;color:var(--gray-mid);font-weight:600;margin-bottom:12px;"><?= htmlspecialchars($s['role'] ?? 'Staff') ?></p>
                                
                                <p style="font-size:0.8rem;color:var(--gray-mid);line-height:1.6;margin-bottom:20px;">
                                    <?= htmlspecialchars($s['biography'] ?? 'Total Gaming Management Team.') ?>
                                </p>

                                <a href="<?= BASE_URL ?>/staff/<?= htmlspecialchars($s['slug']) ?>" class="btn btn-gold btn-sm w-full text-center" style="display: block; text-decoration: none; margin-bottom: 15px; margin-top: auto;">
                                    View Profile
                                </a>

                                <!-- Social Links -->
                                <div style="display:flex;gap:12px;padding-top:14px;border-top:1px solid rgba(255,255,255,0.05);">
                                    <?php if (!empty($s_socials['twitter'])): ?>
                                        <a href="<?= htmlspecialchars($s_socials['twitter']) ?>" target="_blank" style="color:var(--gray-mid);font-size:0.9rem;transition:color 0.25s;" onmouseenter="this.style.color='var(--gold)';" onmouseleave="this.style.color='var(--gray-mid)';">
                                            <i class="fab fa-twitter"></i>
                                        </a>
                                    <?php endif; ?>
                                    <?php if (!empty($s_socials['instagram'])): ?>
                                        <a href="<?= htmlspecialchars($s_socials['instagram']) ?>" target="_blank" style="color:var(--gray-mid);font-size:0.9rem;transition:color 0.25s;" onmouseenter="this.style.color='var(--gold)';" onmouseleave="this.style.color='var(--gray-mid)';">
                                            <i class="fab fa-instagram"></i>
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

        </div>
    </section>
<?php endif; ?>



<!-- ════════════════ JAVASCRIPT FILTERS & AJAX SUBSCRIPTION ════════════════ -->
<?php
$extra_scripts = <<<JS
<script>
// AOS Init
AOS.init({ duration: 700, once: true, offset: 60 });

// On DOM load
document.addEventListener('DOMContentLoaded', () => {
    // Dynamic grid layout adjustments
    function applyGridBreakpoints() {
        const grids = document.querySelectorAll('.roster-grid');
        const w = window.innerWidth;
        grids.forEach(grid => {
            if (w < 640)       grid.style.gridTemplateColumns = '1fr';
            else if (w < 1024) grid.style.gridTemplateColumns = 'repeat(2,1fr)';
            else               grid.style.gridTemplateColumns = 'repeat(3,1fr)';
        });

        const openRoles = document.querySelector('.open-roles-grid');
        if (openRoles) {
            if (w < 640)       openRoles.style.gridTemplateColumns = '1fr';
            else if (w < 1024) openRoles.style.gridTemplateColumns = 'repeat(2,1fr)';
            else               openRoles.style.gridTemplateColumns = 'repeat(3,1fr)';
        }

        document.querySelectorAll('.gold-card').forEach(creatorCard => {
            if (w < 768) {
                creatorCard.style.gridTemplateColumns = '1fr';
            } else {
                creatorCard.style.gridTemplateColumns = '340px 1fr';
            }
        });

        const statsGrid = document.querySelector('.stats-grid');
        if (statsGrid) {
            if (w < 480)       statsGrid.style.gridTemplateColumns = '1fr';
            else if (w < 820)  statsGrid.style.gridTemplateColumns = 'repeat(2,1fr)';
            else               statsGrid.style.gridTemplateColumns = 'repeat(4,1fr)';
        }
    }
    applyGridBreakpoints();
    window.addEventListener('resize', applyGridBreakpoints);

    // AJAX Form submission for Coming Soon notify buttons
    document.querySelectorAll('.notify-soon-form').forEach(form => {
        form.addEventListener('submit', function(e) {
            e.preventDefault();
            const currentForm = this;
            const statusDiv = currentForm.nextElementSibling;
            const submitBtn = currentForm.querySelector('button[type="submit"]');
            
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Subscribing...';
            
            const formData = new FormData(currentForm);
            const data = {};
            formData.forEach((value, key) => data[key] = value);
            
            fetch('api/notify.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify(data)
            })
            .then(res => res.json())
            .then(res => {
                statusDiv.style.display = 'block';
                if (res.success) {
                    statusDiv.style.color = '#4ade80';
                    statusDiv.innerHTML = '<i class="fas fa-check-circle"></i> ' + res.message;
                    currentForm.reset();
                } else {
                    statusDiv.style.color = '#ff4444';
                    statusDiv.innerHTML = '<i class="fas fa-exclamation-triangle"></i> ' + res.message;
                }
            })
            .catch(err => {
                statusDiv.style.display = 'block';
                statusDiv.style.color = '#ff4444';
                statusDiv.innerHTML = '<i class="fas fa-exclamation-triangle"></i> Subscription failed. Please try again.';
            })
            .finally(() => {
                submitBtn.disabled = false;
                submitBtn.innerHTML = 'Notify Me';
            });
        });
    });
});
</script>
JS;

include __DIR__ . '/includes/footer.php';
?>
