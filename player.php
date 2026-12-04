<?php
// player.php – Dedicated Esports Athlete Profile Page
require_once __DIR__ . '/config/site.php';
require_once __DIR__ . '/config/database.php';

$id = intval($_GET['id'] ?? 0);
$slug = trim($_GET['slug'] ?? '');

if (empty($id) && empty($slug)) {
    header("Location: " . BASE_URL . "/team");
    exit;
}

try {
    $pdo = db();
    
    // 1. Fetch Player Details
    if ($id > 0) {
        $stmt = $pdo->prepare("SELECT m.*, g.name as game_name, g.slug as game_slug FROM members m LEFT JOIN game_titles g ON m.game_title_id = g.id WHERE m.id = ?");
        $stmt->execute([$id]);
    } else {
        $stmt = $pdo->prepare("SELECT m.*, g.name as game_name, g.slug as game_slug FROM members m LEFT JOIN game_titles g ON m.game_title_id = g.id WHERE m.slug = ?");
        $stmt->execute([$slug]);
    }
    $player = $stmt->fetch();
    
    if (!$player) {
        // Fallback: Redirect to roster if player doesn't exist
        header("Location: " . BASE_URL . "/team");
        exit;
    }

    // Map member fields to old variable names for template compatibility
    $player['game_tag'] = $player['ign'];
    $player['image_url'] = $player['profile_image'];
    $player['cover_banner'] = $player['banner_image'];
    $player['division'] = $player['game_name'];
    
    $playerId = $player['id'];
    
    // 2. Fetch Career Statistics
    $statsStmt = $pdo->prepare("SELECT * FROM player_statistics WHERE player_id = ?");
    $statsStmt->execute([$playerId]);
    $stats = $statsStmt->fetch();
    
    // If stats not found in relational table, fall back to direct columns
    if (!$stats) {
        $stats = [
            'total_earnings' => $player['earnings'] ?? 0.00,
            'tournament_wins' => 0,
            'mvp_awards' => 0,
            'top_3_finishes' => 0,
            'matches_played' => 0,
            'kill_record' => 0,
            'damage_record' => 0,
            'championship_titles' => 0
        ];
    } else {
        // Ensure total_earnings uses the direct column if it has a value
        if (isset($player['earnings']) && floatval($player['earnings']) > 0) {
            $stats['total_earnings'] = $player['earnings'];
        }
    }
    
    // 3. Fetch Achievements
    $achStmt = $pdo->prepare("SELECT * FROM player_achievements WHERE player_id = ? ORDER BY id ASC");
    $achStmt->execute([$playerId]);
    $achievements = $achStmt->fetchAll();
    
    // 4. Fetch Tournament History
    $tourStmt = $pdo->prepare("SELECT * FROM player_tournaments WHERE player_id = ? ORDER BY tournament_date DESC");
    $tourStmt->execute([$playerId]);
    $tournaments = $tourStmt->fetchAll();
    
    // 5. Fetch Gallery
    $galStmt = $pdo->prepare("SELECT * FROM player_gallery WHERE player_id = ? ORDER BY id ASC");
    $galStmt->execute([$playerId]);
    $gallery = $galStmt->fetchAll();
    
    // 6. Fetch Social Links
    $socials = json_decode($player['social_links'] ?? '{}', true);
    if (empty($socials) || !isset($socials['youtube'])) {
        $socStmt = $pdo->prepare("SELECT * FROM player_social_links WHERE player_id = ?");
        $socStmt->execute([$playerId]);
        $socials = $socStmt->fetch() ?: [
            'youtube' => '', 'instagram' => '', 'twitter' => '', 'facebook' => '', 'discord' => ''
        ];
    }
    
    // 7. Fetch Related Players
    $relStmt = $pdo->prepare("SELECT m.*, g.name as game_name, g.slug as game_slug FROM members m LEFT JOIN game_titles g ON m.game_title_id = g.id WHERE m.id != ? AND m.game_title_id = ? AND m.category = 'Player' AND m.status = 'Active' ORDER BY m.sort_order ASC LIMIT 3");
    $relStmt->execute([$playerId, $player['game_title_id']]);
    $related = $relStmt->fetchAll();

    foreach ($related as &$rel) {
        $rel['game_tag'] = $rel['ign'];
        $rel['image_url'] = $rel['profile_image'];
        $rel['division'] = $rel['game_name'];
    }
    unset($rel);
    
    // 8. Fetch Career Timeline
    $timeStmt = $pdo->prepare("SELECT * FROM player_timeline WHERE player_id = ? ORDER BY milestone_year DESC, id DESC");
    $timeStmt->execute([$playerId]);
    $timeline = $timeStmt->fetchAll();
    
    // 9. Fetch Player Awards
    $awdStmt = $pdo->prepare("SELECT * FROM player_awards WHERE player_game_tag = ? ORDER BY year DESC, id DESC");
    $awdStmt->execute([$player['game_tag']]);
    $awards = $awdStmt->fetchAll();
    
} catch (Exception $e) {
    // If DB fails, output safe message
    die("Database Connection failed. Please complete installation first.");
}

$page = 'team';
$page_title = htmlspecialchars($player['game_tag']) . ' – ' . htmlspecialchars($player['real_name'] ?? '') . ' | TG Roster';
$page_description = htmlspecialchars($player['description'] ?? 'Total Gaming Esports Professional Roster Athlete.');

include __DIR__ . '/includes/header.php';
?>

<!-- ══════════════════════════════════════════════════════
     PLAYER COVER BANNER & HERO SECTION
     Glassmorphism Overlay & Neon Accents
══════════════════════════════════════════════════════ -->
<?php
$cover_banner_path = resolve_project_image($player['cover_banner'] ?? null, "player cover: game_tag={$player['game_tag']}");
$avatar_img_path = resolve_project_image($player['image_url'] ?? null, "player avatar: game_tag={$player['game_tag']}");

$banner_title = $player['game_tag'];
$banner_tag = "PLAYER PROFILE";
$banner_desc = $player['real_name'] . " — " . ($player['role'] ?? 'Professional Player') . " representing Total Gaming Esports.";
$breadcrumbs = [
    "The Fleet" => BASE_URL . "/team",
    $player['game_tag'] => ""
];
include __DIR__ . '/includes/banner.php';
?>

<!-- ══════════════════════════════════════════════════════
     PROFILE BODY SECTION
══════════════════════════════════════════════════════ -->
<style>
/* ── Player Profile – Mobile-first grid control ── */
.player-profile-grid {
  display: grid;
  grid-template-columns: 1fr;
  gap: 24px;
  width: 100%;
  max-width: 100%;
  overflow: hidden;
}
.player-main-panel  { order: 2; min-width: 0; width: 100%; max-width: 100%; }
.player-sidebar-panel { order: 1; min-width: 0; width: 100%; max-width: 100%; }

@media (min-width: 1024px) {
  .player-profile-grid {
    grid-template-columns: 1fr 1fr 1fr;
    gap: 2rem;
    overflow: visible;
  }
  .player-main-panel  { order: 1; grid-column: span 2; }
  .player-sidebar-panel { order: 2; grid-column: span 1; }
}

/* Responsive card padding */
@media (max-width: 640px) {
  .player-page .glass-card {
    padding: 20px !important;
    width: 100% !important;
    max-width: 100% !important;
    min-width: 0 !important;
    box-sizing: border-box !important;
    overflow: hidden;
  }
  .player-page .glass-card h2 { font-size: 1.35rem !important; letter-spacing: 1px !important; }
  .player-page .glass-card h3 { font-size: 1.15rem !important; }
}
@media (max-width: 380px) {
  .player-page .glass-card { padding: 14px !important; }
}

/* Avatar card height control */
@media (max-width: 1023px) {
  .player-avatar-card > div { height: 360px !important; border-radius: 16px !important; overflow: hidden; }
  .player-avatar-card img {
    object-fit: cover !important;
    object-position: center top !important;
    max-width: 100% !important;
    width: 100% !important;
  }
}
@media (max-width: 480px) {
  .player-avatar-card > div { height: 300px !important; }
}

/* Athlete info rows – stack on 360px */
@media (max-width: 380px) {
  .athlete-info-row {
    flex-direction: column !important;
    align-items: flex-start !important;
    gap: 2px !important;
  }
  .athlete-info-row span:last-child {
    text-align: left !important;
    max-width: 100% !important;
    word-break: break-word !important;
  }
}

/* Career Metrics – always 2 col on mobile */
@media (max-width: 639px) {
  .career-metrics-grid {
    grid-template-columns: repeat(2, 1fr) !important;
    gap: 12px !important;
    width: 100% !important;
    max-width: 100% !important;
  }
  .career-metrics-grid > div {
    min-width: 0 !important;
    overflow: hidden !important;
    word-break: break-word !important;
  }
  .career-metrics-grid > div.col-span-2,
  .career-metrics-grid > div[class*="col-span"] {
    grid-column: span 1 !important;
  }
}

/* Tournament table –
   Wrap clips overflow; inner scroller allows horizontal scroll ONLY within the card */
.tournament-table-wrap {
  width: 100%;
  max-width: 100%;
  box-sizing: border-box;
  border-radius: 8px;
  overflow: hidden; /* Clip the outer boundary */
}
.tournament-table-inner {
  overflow-x: auto;
  -webkit-overflow-scrolling: touch;
  width: 100%;
}
.tournament-table-wrap table,
.tournament-table-inner table {
  min-width: 460px;
  border-collapse: collapse;
  text-align: left;
}
@media (max-width: 480px) {
  .tournament-table-wrap table,
  .tournament-table-inner table {
    min-width: 400px;
    font-size: 0.76rem !important;
  }
  .tournament-table-wrap th, .tournament-table-wrap td,
  .tournament-table-inner th, .tournament-table-inner td {
    padding: 10px 5px !important;
    word-break: break-word !important;
  }
}

/* Social links – full width on mobile */
@media (max-width: 640px) {
  .social-links-grid {
    grid-template-columns: 1fr !important;
    width: 100% !important;
  }
  .social-links-grid a {
    min-height: 48px !important;
    grid-column: span 1 !important;
    min-width: 0 !important;
    width: 100% !important;
    box-sizing: border-box !important;
  }
}

/* Achievements + Timeline 2-col grid – single col on mobile */
@media (max-width: 767px) {
  .achievements-awards-timeline-grid {
    grid-template-columns: 1fr !important;
    gap: 20px !important;
    width: 100% !important;
  }
  .achievements-awards-timeline-grid > div {
    min-width: 0 !important;
    width: 100% !important;
    max-width: 100% !important;
  }
}

/* Player career timeline – left-rail version */
@media (max-width: 768px) {
  .player-career-timeline {
    margin-left: 4px !important;
    padding-left: 16px !important;
    max-width: 100% !important;
    overflow: hidden !important;
  }
  .player-career-timeline > div {
    min-width: 0 !important;
    word-break: break-word !important;
    max-width: 100% !important;
  }
}

/* Honour roll & award items */
@media (max-width: 640px) {
  .honour-roll-item {
    flex-wrap: wrap !important;
    min-width: 0 !important;
    width: 100% !important;
    max-width: 100% !important;
  }
  .honour-roll-item > div {
    min-width: 0 !important;
    flex-shrink: 1 !important;
  }
}

/* Space-y-8 stacks – ensure children don’t overflow */
@media (max-width: 768px) {
  .player-main-panel > *,
  .player-sidebar-panel > * {
    max-width: 100% !important;
    overflow: hidden;
  }
  /* But the tournament table wrap should allow inner scroll */
  .player-main-panel .tournament-table-wrap,
  .player-main-panel .tournament-table-inner {
    overflow-x: auto !important;
  }
}
</style>

<section class="section player-page-section" style="background: var(--black-2); padding-top: 60px; overflow-x: hidden;">
    <div class="container player-page" style="overflow-x: hidden;">
        
        <!-- player-profile-grid: sidebar floats above on mobile via CSS order -->
        <div class="player-profile-grid">
            
            <!-- Left Panel: Biography & Quick Stats Relational (spans 2 cols on desktop) -->
            <div class="player-main-panel space-y-8">
                
                <!-- Bio Panel -->
                <div class="glass-card" style="padding: 32px;" data-aos="fade-up">
                    <h2 style="font-family: var(--font-heading); font-size: 1.8rem; letter-spacing: 2px; border-bottom: 1px solid var(--black-5); padding-bottom: 12px; margin-bottom: 16px;" class="text-white">ATHLETE BIOGRAPHY</h2>
                    <p style="color: var(--gray-mid); font-size: 0.95rem; line-height: 1.8; margin-bottom: 0;">
                        <?= nl2br(htmlspecialchars($player['biography'] ?: ($player['description'] ?: 'No biography details provided.'))) ?>
                    </p>
                </div>
                
                <!-- Career Statistics Animated Counters Grid -->
                <div class="glass-card" style="padding: 32px;" data-aos="fade-up">
                    <h2 style="font-family: var(--font-heading); font-size: 1.8rem; letter-spacing: 2px; border-bottom: 1px solid var(--black-5); padding-bottom: 12px; margin-bottom: 24px;" class="text-white">CAREER METRICS</h2>
                    
                    <div class="career-metrics-grid grid grid-cols-2 sm:grid-cols-4 gap-6">
                        
                        <!-- earnings counter -->
                        <div class="text-center">
                            <div style="font-size: 2.2rem; font-family: var(--font-heading); color: var(--gold); font-weight: bold; margin-bottom: 2px;">
                                ₹<span class="animated-counter" data-target="<?= intval($stats['total_earnings']) ?>">0</span>
                            </div>
                            <span style="font-size: 0.65rem; color: var(--gray-dark); text-transform: uppercase; letter-spacing: 1px; font-weight: 600;">Total Earnings</span>
                        </div>
                        
                        <!-- wins counter -->
                        <div class="text-center">
                            <div style="font-size: 2.2rem; font-family: var(--font-heading); color: #FFF; font-weight: bold; margin-bottom: 2px;">
                                <span class="animated-counter" data-target="<?= intval($stats['tournament_wins']) ?>">0</span>
                            </div>
                            <span style="font-size: 0.65rem; color: var(--gray-dark); text-transform: uppercase; letter-spacing: 1px; font-weight: 600;">Tournament Wins</span>
                        </div>
                        
                        <!-- mvp awards counter -->
                        <div class="text-center">
                            <div style="font-size: 2.2rem; font-family: var(--font-heading); color: #FFF; font-weight: bold; margin-bottom: 2px;">
                                <span class="animated-counter" data-target="<?= intval($stats['mvp_awards']) ?>">0</span>
                            </div>
                            <span style="font-size: 0.65rem; color: var(--gray-dark); text-transform: uppercase; letter-spacing: 1px; font-weight: 600;">MVP Awards</span>
                        </div>
                        
                        <!-- Top 3 finishes counter -->
                        <div class="text-center">
                            <div style="font-size: 2.2rem; font-family: var(--font-heading); color: #FFF; font-weight: bold; margin-bottom: 2px;">
                                <span class="animated-counter" data-target="<?= intval($stats['top_3_finishes']) ?>">0</span>
                            </div>
                            <span style="font-size: 0.65rem; color: var(--gray-dark); text-transform: uppercase; letter-spacing: 1px; font-weight: 600;">Top 3 Finishes</span>
                        </div>
                        
                        <!-- matches played -->
                        <div class="text-center border-t border-[#222] pt-4">
                            <div style="font-size: 2.0rem; font-family: var(--font-heading); color: #FFF; font-weight: bold; margin-bottom: 2px;">
                                <span class="animated-counter" data-target="<?= intval($stats['matches_played']) ?>">0</span>
                            </div>
                            <span style="font-size: 0.65rem; color: var(--gray-dark); text-transform: uppercase; letter-spacing: 1px; font-weight: 600;">Matches Played</span>
                        </div>
                        
                        <!-- kill record -->
                        <div class="text-center border-t border-[#222] pt-4">
                            <div style="font-size: 2.0rem; font-family: var(--font-heading); color: #FFF; font-weight: bold; margin-bottom: 2px;">
                                <span class="animated-counter" data-target="<?= intval($stats['kill_record']) ?>">0</span>
                            </div>
                            <span style="font-size: 0.65rem; color: var(--gray-dark); text-transform: uppercase; letter-spacing: 1px; font-weight: 600;">Kills Recorded</span>
                        </div>
                        
                        <!-- damage record -->
                        <div class="text-center border-t border-[#222] pt-4 col-span-2 sm:col-span-1">
                            <div style="font-size: 2.0rem; font-family: var(--font-heading); color: #FFF; font-weight: bold; margin-bottom: 2px;">
                                <span class="animated-counter" data-target="<?= intval($stats['damage_record']) ?>">0</span>
                            </div>
                            <span style="font-size: 0.65rem; color: var(--gray-dark); text-transform: uppercase; letter-spacing: 1px; font-weight: 600;">Damage Recorded</span>
                        </div>
                        
                        <!-- championship titles -->
                        <div class="text-center border-t border-[#222] pt-4">
                            <div style="font-size: 2.0rem; font-family: var(--font-heading); color: var(--gold); font-weight: bold; margin-bottom: 2px;">
                                <span class="animated-counter" data-target="<?= intval($stats['championship_titles']) ?>">0</span>
                            </div>
                            <span style="font-size: 0.65rem; color: var(--gray-dark); text-transform: uppercase; letter-spacing: 1px; font-weight: 600;">Titles Held</span>
                        </div>
                        
                    </div>
                </div>

                <!-- Tournament History -->
                <div class="glass-card" style="padding: 32px;" data-aos="fade-up">
                    <h2 style="font-family: var(--font-heading); font-size: 1.8rem; letter-spacing: 2px; border-bottom: 1px solid var(--black-5); padding-bottom: 12px; margin-bottom: 20px;" class="text-white">TOURNAMENT HISTORY</h2>
                    
                    <?php if (empty($tournaments)): ?>
                        <p style="color: var(--gray-dark); font-size: 0.85rem; text-align: center; padding: 20px 0;">No competitive tournament records found.</p>
                    <?php else: ?>
                        <div class="tournament-table-wrap">
                            <div class="tournament-table-inner">
                            <table style="width: 100%; min-width: 400px; border-collapse: collapse; text-align: left; font-size: 0.85rem;" class="text-white">
                                <thead>
                                    <tr style="border-bottom: 1px solid rgba(255,255,255,0.1); color: var(--gold); font-weight: bold; text-transform: uppercase; font-size: 0.75rem; letter-spacing: 1px;">
                                        <th style="padding: 12px 8px; white-space: nowrap;">Tournament</th>
                                        <th style="padding: 12px 8px; white-space: nowrap;">Date</th>
                                        <th style="padding: 12px 8px; text-align: center; white-space: nowrap;">Placement</th>
                                        <th style="padding: 12px 8px; white-space: nowrap;">Team</th>
                                        <th style="padding: 12px 8px; text-align: right; white-space: nowrap;">Prize Won</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($tournaments as $t): ?>
                                        <tr style="border-bottom: 1px solid rgba(255,255,255,0.05);">
                                            <td style="padding: 14px 8px; font-weight: 600; word-break: break-word; max-width: 140px;"><?= htmlspecialchars($t['tournament_name']) ?></td>
                                            <td style="padding: 14px 8px; color: var(--gray-mid); white-space: nowrap;"><?= date('M Y', strtotime($t['tournament_date'])) ?></td>
                                            <td style="padding: 14px 8px; text-align: center;">
                                                <span style="display: inline-block; padding: 2px 8px; border-radius: 4px; font-weight: bold; font-size: 0.75rem; white-space: nowrap;
                                                    background: <?= (strtolower($t['placement']) === '1st') ? 'rgba(74,222,128,0.1)' : ((strtolower($t['placement']) === '2nd') ? 'rgba(59,130,246,0.1)' : 'rgba(255,255,255,0.05)') ?>; 
                                                    border: 1px solid <?= (strtolower($t['placement']) === '1st') ? '#4ade80' : ((strtolower($t['placement']) === '2nd') ? '#3b82f6' : 'rgba(255,255,255,0.1)') ?>;
                                                    color: <?= (strtolower($t['placement']) === '1st') ? '#4ade80' : ((strtolower($t['placement']) === '2nd') ? '#3b82f6' : '#FFF') ?>;">
                                                    <?= htmlspecialchars($t['placement']) ?>
                                                </span>
                                            </td>
                                            <td style="padding: 14px 8px; color: var(--gray-mid); word-break: break-word; max-width: 100px;"><?= htmlspecialchars($t['team_name']) ?></td>
                                            <td style="padding: 14px 8px; text-align: right; color: var(--gold); font-weight: bold; white-space: nowrap;">₹<?= number_format($t['prize_money'] ?? 0) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                            </div><!-- /.tournament-table-inner -->
                        </div><!-- /.tournament-table-wrap -->
                    <?php endif; ?>
                </div>

                <!-- Narrative Section: Honour Roll, Awards & Timeline Side-by-Side -->
                <?php if (!empty($achievements) || !empty($awards) || !empty($timeline)): ?>
                    <div class="achievements-awards-timeline-grid grid grid-cols-1 md:grid-cols-2 gap-8">
                        
                        <!-- Left Column: Achievements & Awards -->
                        <div class="space-y-8">
                            <!-- Trophies & Achievements (RELATIONAL) -->
                            <?php if (!empty($achievements)): ?>
                            <div class="glass-card" style="padding: 32px;" data-aos="fade-up">
                                <h3 style="font-family: var(--font-heading); font-size: 1.5rem; letter-spacing: 1px; border-bottom: 1px solid var(--black-5); padding-bottom: 10px; margin-bottom: 20px;" class="text-white">HONOUR ROLL</h3>
                                <div style="display: flex; flex-direction: column; gap: 12px;">
                                    <?php foreach ($achievements as $ach): ?>
                                        <div class="honour-roll-item" style="display: flex; gap: 14px; align-items: flex-start; padding: 12px 16px; background: rgba(0,0,0,0.3); border: 1px solid rgba(245, 197, 66, 0.1); border-radius: 8px;">
                                            <div style="width: 32px; height: 32px; border-radius: 50%; background: rgba(245,197,66,0.1); border: 1px solid var(--gold); display: flex; align-items: center; justify-content: center; shrink: 0;">
                                                <i class="fas fa-trophy text-gold text-sm" style="color:var(--gold);"></i>
                                            </div>
                                            <div>
                                                <h4 style="font-size: 0.85rem; font-weight: bold; color: #FFF; margin-bottom: 2px;"><?= htmlspecialchars($ach['achievement_name']) ?></h4>
                                                <span style="font-size: 0.72rem; color: var(--gray-dark);"><?= htmlspecialchars($ach['description']) ?></span>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                            <?php endif; ?>

                            <!-- Individual Awards -->
                            <?php if (!empty($awards)): ?>
                            <div class="glass-card" style="padding: 32px;" data-aos="fade-up">
                                <h3 style="font-family: var(--font-heading); font-size: 1.5rem; letter-spacing: 1px; border-bottom: 1px solid var(--black-5); padding-bottom: 10px; margin-bottom: 20px;" class="text-white">AWARDS</h3>
                                <div style="display: flex; flex-direction: column; gap: 12px;">
                                    <?php foreach ($awards as $aw): ?>
                                        <div style="display: flex; gap: 14px; align-items: flex-start; padding: 12px 16px; background: rgba(0,0,0,0.3); border: 1px solid rgba(245, 197, 66, 0.1); border-radius: 8px;">
                                            <div style="width: 32px; height: 32px; border-radius: 50%; background: rgba(245,197,66,0.1); border: 1px solid var(--gold); display: flex; align-items: center; justify-content: center; shrink: 0;">
                                                <i class="fas fa-medal text-gold text-sm" style="color:var(--gold);"></i>
                                            </div>
                                            <div>
                                                <h4 style="font-size: 0.85rem; font-weight: bold; color: #FFF; margin-bottom: 2px;"><?= htmlspecialchars($aw['award_name']) ?></h4>
                                                <span style="font-size: 0.72rem; color: var(--gray-dark);"><?= htmlspecialchars($aw['tournament']) ?> (<?= htmlspecialchars($aw['year']) ?>)</span>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                            <?php endif; ?>
                        </div>

                        <!-- Right Column: Career Timeline -->
                        <?php if (!empty($timeline)): ?>
                        <div class="glass-card" style="padding: 32px; height: fit-content;" data-aos="fade-up">
                            <h3 style="font-family: var(--font-heading); font-size: 1.5rem; letter-spacing: 1px; border-bottom: 1px solid var(--black-5); padding-bottom: 10px; margin-bottom: 20px;" class="text-white">CAREER TIMELINE</h3>
                            <div class="player-career-timeline" style="position: relative; border-left: 2px solid rgba(245,197,66,0.15); margin-left: 10px; padding-left: 20px; display: flex; flex-direction: column; gap: 24px; font-size: 0.85rem;">
                                <?php foreach ($timeline as $idx => $item): 
                                    $isLatest = ($idx === 0);
                                ?>
                                    <div style="position: relative;">
                                        <div style="position: absolute; left: -27px; top: 4px; width: 12px; height: 12px; border-radius: 50%; background: <?= $isLatest ? 'var(--gold)' : '#FFF' ?>; border: 2px solid #000; <?= $isLatest ? 'box-shadow: 0 0 6px var(--gold);' : '' ?>"></div>
                                        <span style="font-family: var(--font-heading); font-size: 1.1rem; color: <?= $isLatest ? 'var(--gold)' : '#FFF' ?>; display: block; font-weight: bold; margin-bottom: 2px;"><?= htmlspecialchars($item['milestone_year']) ?></span>
                                        <span style="color: #FFF; font-weight: 500;"><?= htmlspecialchars($item['description']) ?></span>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

            </div>
            
            <!-- Right Panel: Information Sheet, Trophies & Social Links (appears FIRST on mobile via CSS order) -->
            <div class="player-sidebar-panel space-y-8">
                
                <!-- Player Avatar Card -->
                <div class="player-avatar-card glass-card" style="padding: 16px; display: flex; justify-content: center; align-items: center; border: 1px solid rgba(245, 197, 66, 0.35);" data-aos="fade-left">
                    <div style="position: relative; width: 100%; height: 320px; border-radius: 12px; overflow: hidden; background: rgba(0,0,0,0.2);">
                        <?php if ($avatar_img_path): ?>
                            <img src="<?= BASE_URL ?>/<?= htmlspecialchars($avatar_img_path) ?>" alt="<?= htmlspecialchars($player['game_tag']) ?>" style="width: 100%; height: 100%; object-fit: cover; object-position: center top;">
                            <div style="position: absolute; bottom: 0; left: 0; right: 0; height: 40%; background: linear-gradient(to top, rgba(10,10,10,0.95), transparent); pointer-events: none; z-index: 1;"></div>
                        <?php else: ?>
                            <div style="padding: 40px; text-align: center; color: var(--gray-mid); height: 100%; display: flex; flex-direction: column; justify-content: center; align-items: center;">
                                <i class="fas fa-user-secret" style="font-size: 4rem; color: var(--gold); opacity: 0.3; margin-bottom: 12px;"></i>
                                <p style="font-size: 0.8rem; text-transform: uppercase; letter-spacing: 1px;">No Avatar</p>
                            </div>
                        <?php endif; ?>
                        <?php if ($player['is_igl']): ?>
                            <div style="position: absolute; top: 12px; left: 12px; background: var(--gold); color: #000; padding: 4px 10px; border-radius: 4px; font-size: 0.65rem; font-weight: 800; letter-spacing: 1px; display: flex; align-items: center; gap: 4px; box-shadow: 0 0 10px rgba(245,197,66,0.4); z-index: 2;">
                                <i class="fas fa-crown"></i> IGL
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Quick Info Sheet -->
                <div class="glass-card" style="padding: 32px;" data-aos="fade-left">
                    <h3 style="font-family: var(--font-heading); font-size: 1.5rem; letter-spacing: 1px; border-bottom: 1px solid var(--black-5); padding-bottom: 10px; margin-bottom: 16px;" class="text-white">ATHLETE FILE</h3>
                    
                    <div style="display: flex; flex-direction: column; gap: 14px; font-size: 0.85rem;">
                        <div class="athlete-info-row" style="display: flex; justify-content: space-between; border-bottom: 1px solid #1c1c1c; padding-bottom: 8px;">
                            <span style="color: var(--gray-dark); font-weight: 500;">In Game Name</span>
                            <span style="color: #FFF; font-weight: bold;"><?= htmlspecialchars($player['game_tag']) ?></span>
                        </div>
                        <div class="athlete-info-row" style="display: flex; justify-content: space-between; border-bottom: 1px solid #1c1c1c; padding-bottom: 8px;">
                            <span style="color: var(--gray-dark); font-weight: 500;">Real Name</span>
                            <span style="color: #FFF; font-weight: bold;"><?= htmlspecialchars($player['real_name'] ?? 'N/A') ?></span>
                        </div>
                        <div class="athlete-info-row" style="display: flex; justify-content: space-between; border-bottom: 1px solid #1c1c1c; padding-bottom: 8px;">
                            <span style="color: var(--gray-dark); font-weight: 500;">Nationality</span>
                            <span style="color: #FFF; font-weight: bold;"><?= htmlspecialchars($player['country'] ?? 'India') ?></span>
                        </div>
                        <div class="athlete-info-row" style="display: flex; justify-content: space-between; border-bottom: 1px solid #1c1c1c; padding-bottom: 8px;">
                            <span style="color: var(--gray-dark); font-weight: 500;">Role</span>
                            <span style="color: #FFF; font-weight: bold;"><?= htmlspecialchars($player['role'] ?? 'Player') ?></span>
                        </div>
                        <div class="athlete-info-row" style="display: flex; justify-content: space-between; border-bottom: 1px solid #1c1c1c; padding-bottom: 8px;">
                            <span style="color: var(--gray-dark); font-weight: 500;">Join Date</span>
                            <span style="color: #FFF; font-weight: bold;"><?= $player['join_date'] ? date('d M Y', strtotime($player['join_date'])) : 'N/A' ?></span>
                        </div>
                        <div class="athlete-info-row" style="display: flex; justify-content: space-between; border-bottom: 1px solid #1c1c1c; padding-bottom: 8px;">
                            <span style="color: var(--gray-dark); font-weight: 500;">Status</span>
                            <span style="color: #FFF; font-weight: bold;"><?= htmlspecialchars($player['status']) ?></span>
                        </div>
                        <div class="athlete-info-row" style="display: flex; justify-content: space-between; border-bottom: 1px solid #1c1c1c; padding-bottom: 8px;">
                            <span style="color: var(--gray-dark); font-weight: 500;">Previous Teams</span>
                            <span style="color: #FFF; font-weight: bold; text-align: right; max-width: 180px; word-break: break-word;"><?= htmlspecialchars($player['previous_teams'] ?: 'None') ?></span>
                        </div>
                        <div class="athlete-info-row" style="display: flex; justify-content: space-between; padding-bottom: 2px;">
                            <span style="color: var(--gray-dark); font-weight: 500;">Current Team</span>
                            <span style="color: var(--gold); font-weight: bold;">Total Gaming Esports</span>
                        </div>
                    </div>
                </div>

                <!-- Social Panel -->
                <div class="glass-card" style="padding: 32px;" data-aos="fade-left">
                    <h3 style="font-family: var(--font-heading); font-size: 1.5rem; letter-spacing: 1px; border-bottom: 1px solid var(--black-5); padding-bottom: 10px; margin-bottom: 20px;" class="text-white">SOCIAL CHANNELS</h3>
                    
                    <div class="social-links-grid" style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 12px;">
                        <?php if (!empty($socials['youtube'])): ?>
                            <a href="<?= htmlspecialchars($socials['youtube']) ?>" target="_blank" class="btn btn-outline" style="text-align: center; padding: 10px; font-size: 0.8rem; display: flex; align-items: center; justify-content: center; gap: 8px; color: #FFF; border: 1px solid rgba(255,255,255,0.1);">
                                <i class="fab fa-youtube text-red-500" style="color:#ff0000;"></i> YouTube
                            </a>
                        <?php endif; ?>
                        
                        <?php if (!empty($socials['instagram'])): ?>
                            <a href="<?= htmlspecialchars($socials['instagram']) ?>" target="_blank" class="btn btn-outline" style="text-align: center; padding: 10px; font-size: 0.8rem; display: flex; align-items: center; justify-content: center; gap: 8px; color: #FFF; border: 1px solid rgba(255,255,255,0.1);">
                                <i class="fab fa-instagram text-pink-500" style="color:#e1306c;"></i> Instagram
                            </a>
                        <?php endif; ?>

                        <?php if (!empty($socials['twitter'])): ?>
                            <a href="<?= htmlspecialchars($socials['twitter']) ?>" target="_blank" class="btn btn-outline" style="text-align: center; padding: 10px; font-size: 0.8rem; display: flex; align-items: center; justify-content: center; gap: 8px; color: #FFF; border: 1px solid rgba(255,255,255,0.1);">
                                <i class="fab fa-twitter text-blue-400" style="color:#1da1f2;"></i> X (Twitter)
                            </a>
                        <?php endif; ?>

                        <?php if (!empty($socials['facebook'])): ?>
                            <a href="<?= htmlspecialchars($socials['facebook']) ?>" target="_blank" class="btn btn-outline" style="text-align: center; padding: 10px; font-size: 0.8rem; display: flex; align-items: center; justify-content: center; gap: 8px; color: #FFF; border: 1px solid rgba(255,255,255,0.1);">
                                <i class="fab fa-facebook text-blue-600" style="color:#1877f2;"></i> Facebook
                            </a>
                        <?php endif; ?>

                        <?php if (!empty($socials['discord'])): ?>
                            <a href="<?= htmlspecialchars($socials['discord']) ?>" target="_blank" class="btn btn-outline" style="text-align: center; padding: 10px; font-size: 0.8rem; display: flex; align-items: center; justify-content: center; gap: 8px; color: #FFF; border: 1px solid rgba(255,255,255,0.1); grid-column: span 2;">
                                <i class="fab fa-discord text-indigo-500" style="color:#5865f2;"></i> Join Community Discord
                            </a>
                        <?php endif; ?>
                    </div>
                </div>

            </div>
            
        </div>
        

    </div>
</section>

<script>
// Career Stats count up animation
document.addEventListener('DOMContentLoaded', () => {
    const counters = document.querySelectorAll('.animated-counter');
    
    const countUp = (counter) => {
        const target = parseInt(counter.getAttribute('data-target'));
        const speed = 60; // smaller values = faster
        const increment = Math.ceil(target / speed);
        
        let count = 0;
        const updateCount = () => {
            count += increment;
            if (count >= target) {
                counter.textContent = target.toLocaleString();
            } else {
                counter.textContent = count.toLocaleString();
                setTimeout(updateCount, 15);
            }
        };
        
        updateCount();
    };

    // IntersectionObserver to trigger counting only when stats card is visible
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                const countersToAnimate = entry.target.querySelectorAll('.animated-counter');
                countersToAnimate.forEach(counter => countUp(counter));
                observer.unobserve(entry.target);
            }
        });
    }, { threshold: 0.15 });

    const statsCard = document.querySelector('.animated-counter')?.closest('.glass-card');
    if (statsCard) {
        observer.observe(statsCard);
    }
});
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
