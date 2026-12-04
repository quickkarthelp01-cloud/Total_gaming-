<?php
require_once __DIR__ . '/config/site.php';
require_once __DIR__ . '/config/database.php';

$page             = 'achievements';
$page_title       = 'Hall of Glory – Total Gaming Esports | Championship Cabinet';
$page_description = 'Six major championship titles. Twenty-one top-3 finishes. One unstoppable fleet. Explore the Hall of Glory of Total Gaming Esports.';

// ── DB Queries ─────────────────────────────────────────────────
$achievements = [];
$player_awards = [];
$trophy_count  = 0;
$prize_total   = 0;

try {
    $pdo = db();

    // Major trophies
    $stmt = $pdo->query("SELECT * FROM achievements ORDER BY sort_order");
    $achievements = $stmt->fetchAll();
    $trophy_count = count($achievements);

    // Prize total
    $stmt2 = $pdo->query("SELECT SUM(prize_usd) as total FROM achievements");
    $prize_row   = $stmt2->fetch();
    $prize_total = (float)($prize_row['total'] ?? 239000);

    // Player awards joined with game tag
    $stmt3 = $pdo->query(
        "SELECT pa.*, p.ign as game_tag, p.role
         FROM player_awards pa
         LEFT JOIN members p ON pa.player_game_tag = p.ign
         WHERE p.category = 'Player'
         ORDER BY pa.year DESC, pa.player_game_tag"
    );
    $raw_awards = $stmt3->fetchAll();

    // Group by player
    foreach ($raw_awards as $aw) {
        $tag = $aw['player_game_tag'];
        if (!isset($player_awards[$tag])) {
            $player_awards[$tag] = [
                'game_tag' => $tag,
                'role'     => $aw['role'] ?? 'Professional Player',
                'awards'   => [],
            ];
        }
        $player_awards[$tag]['awards'][] = $aw;
    }

} catch (Exception $e) {
    // Silently fallback to placeholders
}

// ── Fallback data if DB empty ───────────────────────────────────
if (empty($achievements)) {
    $achievements = [
        ['tournament' => 'Free Fire India Championship 2020 Fall',  'placement' => '1st Place', 'year' => 2020, 'prize_usd' => 15000, 'category' => 'Major',         'description' => "TG's breakthrough victory that announced their arrival on the Indian esports stage.", 'sort_order' => 1, 'award_image' => null],
        ['tournament' => 'Free Fire Pro League India Summer 2021',  'placement' => '1st Place', 'year' => 2021, 'prize_usd' => 50000, 'category' => 'Major',         'description' => 'Dominant performance across the league stage cementing TG as India\'s top Free Fire org.', 'sort_order' => 2, 'award_image' => null],
        ['tournament' => 'World Esports Cup Grand Finals',          'placement' => '1st Place', 'year' => 2021, 'prize_usd' => 80000, 'category' => 'International', 'description' => 'Historic international title putting Indian Free Fire on the global map.', 'sort_order' => 3, 'award_image' => null],
        ['tournament' => 'Free Fire MAX India Cup 2025',            'placement' => '1st Place', 'year' => 2025, 'prize_usd' => 50000, 'category' => 'Major',         'description' => 'Competitive revival with a new roster claiming championship glory.', 'sort_order' => 4, 'award_image' => null],
        ['tournament' => 'Free Fire MAX India Cup Clash Squad',     'placement' => '1st Place', 'year' => 2025, 'prize_usd' => 25000, 'category' => 'Major',         'description' => 'Domination in the Clash Squad format showcasing tactical brilliance.', 'sort_order' => 5, 'award_image' => null],
        ['tournament' => 'Zee Media Arena of Champions',            'placement' => '1st Place', 'year' => 2021, 'prize_usd' => 19000, 'category' => 'Major',         'description' => "Premier media-backed tournament win adding to TG's growing trophy cabinet.", 'sort_order' => 6, 'award_image' => null],
    ];
    $trophy_count = 6;
    $prize_total  = 239000;
}

if (empty($player_awards)) {
    $player_awards = [
        'Mafia'  => ['game_tag' => 'Mafia',  'role' => 'Professional Player', 'awards' => [
            ['award_name' => 'MVP',            'tournament' => 'Free Fire Pro League India', 'year' => 2021],
            ['award_name' => 'Fan Favourite',  'tournament' => 'Free Fire Pro League India', 'year' => 2021],
            ['award_name' => 'Damage Dealer',  'tournament' => 'Free Fire MAX India Cup',    'year' => 2025],
        ]],
        'DELETE' => ['game_tag' => 'DELETE', 'role' => 'Professional Player', 'awards' => [
            ['award_name' => 'Sharpshooter',   'tournament' => 'Free Fire India Championship', 'year' => 2020],
            ['award_name' => 'Popularity Arena','tournament' => 'Free Fire Pro League India',  'year' => 2021],
        ]],
        'AZTEC'  => ['game_tag' => 'AZTEC',  'role' => 'Captain / IGL', 'awards' => [
            ['award_name' => 'Best IGL',        'tournament' => 'Free Fire MAX India Cup',    'year' => 2025],
        ]],
    ];
}

// ── Award icon map ──────────────────────────────────────────────
$award_icons = [
    'MVP'             => '🥇',
    'Fan Favourite'   => '❤️',
    'Damage Dealer'   => '💥',
    'Sharpshooter'    => '🎯',
    'Popularity Arena'=> '🌟',
    'Best IGL'        => '🧠',
];

// ── Timeline data ───────────────────────────────────────────────
$timeline = [
    2020 => ['Founded The Black Fleet', 'FFIC 2020 Fall Champions', 'Debut on India\'s esports stage'],
    2021 => ['FFPL India Summer Champions', 'World Esports Cup – International Title', 'Zee Media Arena Champions', 'Global recognition achieved'],
    2022 => ['Continued competitive dominance', 'Roster development & expansion', 'Content division growth'],
    2025 => ['New roster assembled', 'FFMAX India Cup Champions', 'FFMAX Clash Squad Champions', 'iQOO title partnership announced'],
    2026 => ['Fleet expansion – TG WOTA joins', 'BGMI division teased', 'Record community milestones'],
];

$category_colors = [
    'Major'         => ['border' => 'rgba(245,197,66,0.5)', 'bg' => 'rgba(245,197,66,0.08)', 'color' => '#F5C542'],
    'International' => ['border' => 'rgba(214,40,40,0.5)',  'bg' => 'rgba(214,40,40,0.08)',  'color' => '#D62828'],
    'Online'        => ['border' => 'rgba(74,222,128,0.4)', 'bg' => 'rgba(74,222,128,0.08)', 'color' => '#4ade80'],
    'LAN'           => ['border' => 'rgba(189,189,189,0.3)','bg' => 'rgba(189,189,189,0.06)','color' => '#BDBDBD'],
    'Minor'         => ['border' => 'rgba(251,191,36,0.3)', 'bg' => 'rgba(251,191,36,0.06)', 'color' => '#fbbf24'],
];

include __DIR__ . '/includes/header.php';
?>

<!-- ════════════════ PAGE-SPECIFIC STYLES ════════════════ -->
<style>
/* ── Trophy Hero decorations ── */
.achievements-hero-bg-trophy {
    position: absolute;
    font-size: clamp(180px, 30vw, 320px);
    opacity: 0.04;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    pointer-events: none;
    user-select: none;
    animation: trophyFloat 6s ease-in-out infinite;
    filter: blur(2px);
    z-index: 0;
}
@keyframes trophyFloat {
    0%,100% { transform: translate(-50%, -50%) scale(1)   rotate(-3deg); }
    50%      { transform: translate(-50%, -54%) scale(1.05) rotate(3deg); }
}

/* ── Trophy card extras ── */
.trophy-year-badge {
    position: absolute;
    top: 16px;
    right: 16px;
    font-family: var(--font-heading);
    font-size: 1rem;
    letter-spacing: 2px;
    color: var(--gold);
    background: rgba(245,197,66,0.1);
    border: 1px solid rgba(245,197,66,0.25);
    padding: 4px 12px;
    border-radius: 20px;
}

.trophy-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 24px;
}
@media (max-width: 1024px) { .trophy-grid { grid-template-columns: repeat(2, 1fr); } }
@media (max-width: 640px)  { .trophy-grid { grid-template-columns: 1fr; } }

/* ── Prize pill ── */
.trophy-prize {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    font-size: 0.85rem;
    font-weight: 700;
    color: #4ade80;
    background: rgba(74,222,128,0.08);
    border: 1px solid rgba(74,222,128,0.2);
    padding: 5px 14px;
    border-radius: 20px;
    margin-top: 12px;
}

/* ── Player Awards ── */
.awards-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 24px;
}
@media (max-width: 1024px) { .awards-grid { grid-template-columns: repeat(2, 1fr); } }
@media (max-width: 640px)  { .awards-grid { grid-template-columns: 1fr; } }

.award-player-card {
    background: var(--glass-bg);
    border: 1px solid var(--glass-border);
    backdrop-filter: var(--glass-blur);
    border-radius: 20px;
    padding: 28px;
    transition: all var(--t-mid);
}
.award-player-card:hover {
    background: var(--glass-bg-md);
    border-color: rgba(245,197,66,0.35);
    transform: translateY(-4px);
    box-shadow: var(--shadow-gold);
}
.award-player-tag {
    font-family: var(--font-heading);
    font-size: 2rem;
    letter-spacing: 3px;
    color: var(--gold);
    margin-bottom: 4px;
}
.award-player-role {
    font-size: 0.75rem;
    letter-spacing: 2px;
    text-transform: uppercase;
    color: var(--gray-mid);
    margin-bottom: 20px;
}
.award-badge-row {
    display: flex;
    flex-direction: column;
    gap: 10px;
}
.award-item {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 12px 14px;
    background: var(--black-3);
    border: 1px solid var(--black-5);
    border-radius: 10px;
    transition: all var(--t-fast);
}
.award-item:hover {
    border-color: var(--gold-border);
    background: var(--black-4);
}
.award-emoji { font-size: 1.4rem; flex-shrink: 0; }
.award-info  { flex: 1; }
.award-name  {
    font-family: var(--font-sub);
    font-size: 1rem;
    font-weight: 600;
    color: var(--white);
    line-height: 1.2;
}
.award-tourney {
    font-size: 0.7rem;
    color: var(--gray-mid);
    margin-top: 2px;
}
.award-year {
    font-family: var(--font-heading);
    font-size: 1rem;
    color: var(--gold);
    opacity: 0.6;
}

/* ── Horizontal Timeline ── */
.h-timeline-wrap {
    overflow-x: auto;
    padding-bottom: 20px;
    scrollbar-width: thin;
    scrollbar-color: var(--gold-dark) var(--black-2);
}
.h-timeline {
    display: flex;
    gap: 0;
    position: relative;
    min-width: max-content;
    padding: 60px 40px 20px;
}
.h-timeline::before {
    content: '';
    position: absolute;
    top: 60px;
    left: 40px;
    right: 40px;
    height: 2px;
    background: linear-gradient(90deg, transparent, var(--gold-border), var(--gold), var(--gold-border), transparent);
}
.h-timeline-node {
    display: flex;
    flex-direction: column;
    align-items: center;
    min-width: 200px;
    position: relative;
}
.h-timeline-dot {
    width: 16px;
    height: 16px;
    border-radius: 50%;
    background: var(--gold);
    border: 3px solid var(--black);
    box-shadow: 0 0 16px rgba(245,197,66,0.6), 0 0 32px rgba(245,197,66,0.2);
    z-index: 2;
    flex-shrink: 0;
    margin-bottom: 16px;
}
.h-timeline-year-label {
    font-family: var(--font-heading);
    font-size: 2.5rem;
    letter-spacing: 3px;
    color: var(--gold);
    line-height: 1;
    margin-bottom: 16px;
}
.h-timeline-events {
    display: flex;
    flex-direction: column;
    gap: 8px;
    width: 100%;
    padding: 0 12px;
}
.h-timeline-event {
    font-size: 0.78rem;
    color: var(--gray);
    padding: 6px 10px;
    background: var(--glass-bg);
    border: 1px solid var(--glass-border);
    border-radius: 6px;
    text-align: center;
    line-height: 1.4;
}

/* ── Stats row ── */
.stats-row {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 24px;
}
@media (max-width: 1024px) { .stats-row { grid-template-columns: repeat(2, 1fr); } }
@media (max-width: 560px)  { .stats-row { grid-template-columns: 1fr 1fr; } }

/* ── Breakdown ── */
.breakdown-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 40px;
    align-items: start;
}
@media (max-width: 768px) { .breakdown-grid { grid-template-columns: 1fr; } }

.breakdown-bar-item {
    display: flex;
    flex-direction: column;
    gap: 8px;
    margin-bottom: 20px;
}
.breakdown-bar-label {
    display: flex;
    justify-content: space-between;
    align-items: center;
}
.breakdown-bar-name {
    font-family: var(--font-sub);
    font-size: 1rem;
    font-weight: 600;
    color: var(--white);
}
.breakdown-bar-count {
    font-family: var(--font-heading);
    font-size: 1.3rem;
    color: var(--gold);
    letter-spacing: 2px;
}
.breakdown-bar-track {
    height: 8px;
    background: var(--black-4);
    border-radius: 4px;
    overflow: hidden;
}
.breakdown-bar-fill {
    height: 100%;
    border-radius: 4px;
    transition: width 1.5s cubic-bezier(0.34,1.56,0.64,1);
}

.breakdown-visual {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 16px;
}
.breakdown-tile {
    background: var(--glass-bg);
    border: 1px solid var(--glass-border);
    border-radius: 16px;
    padding: 24px 16px;
    text-align: center;
    transition: all var(--t-mid);
    cursor: default;
}
.breakdown-tile:hover {
    background: var(--glass-bg-md);
    border-color: rgba(245,197,66,0.35);
    transform: translateY(-4px);
    box-shadow: var(--shadow-gold);
}
.breakdown-tile-num {
    font-family: var(--font-heading);
    font-size: 3.5rem;
    line-height: 1;
    color: var(--gold);
    letter-spacing: 2px;
    margin-bottom: 8px;
}
.breakdown-tile-label {
    font-size: 0.75rem;
    letter-spacing: 2px;
    text-transform: uppercase;
    color: var(--gray-mid);
    line-height: 1.4;
}
/* ── Achievements-page extra mobile overrides ── */
@media (max-width: 640px) {
  .trophy-grid { grid-template-columns: 1fr; gap: 16px; }
  .awards-grid { grid-template-columns: 1fr; gap: 16px; }
}
@media (max-width: 768px) {
  /* Trophy card */
  .trophy-card { padding: 22px 18px !important; }
  .trophy-year-badge { font-size: 0.78rem; padding: 3px 8px; top: 12px; right: 12px; }
  .trophy-icon { font-size: 2.8rem !important; }
  .trophy-name { font-size: 1rem !important; word-break: break-word; }
  .trophy-placement { font-size: 0.85rem; }
  /* Award player card */
  .award-player-card { padding: 20px !important; }
  .award-player-tag { font-size: 1.4rem !important; letter-spacing: 1px !important; }
  /* Breakdown */
  .breakdown-grid { grid-template-columns: 1fr; gap: 28px; }
  .breakdown-visual { grid-template-columns: 1fr 1fr; gap: 12px; }
  .breakdown-tile { padding: 16px 10px !important; }
  .breakdown-tile-num { font-size: 2.5rem; }
  /* Stats row */
  .stats-row { grid-template-columns: 1fr 1fr; gap: 12px; }
  .stat-card { padding: 18px 12px !important; }
  .stat-number { font-size: 1.8rem !important; }
}
@media (max-width: 767px) {
  /* CRITICAL: The timeline section must clip overflow, not show it */
  .h-timeline-wrap {
    overflow: hidden !important;
    overflow-x: hidden !important;
    width: 100% !important;
    max-width: 100% !important;
    padding-bottom: 0 !important;
  }
  /* Vertical layout */
  .h-timeline {
    flex-direction: column !important;
    min-width: 0 !important;
    width: 100% !important;
    max-width: 100% !important;
    padding: 16px 16px 16px 44px !important;
    gap: 28px !important;
  }
  .h-timeline::before {
    top: 0 !important; left: 16px !important; right: auto !important;
    bottom: 0 !important; height: auto !important; width: 2px !important;
    background: linear-gradient(180deg, transparent, rgba(245,197,66,0.4), var(--gold), rgba(245,197,66,0.4), transparent) !important;
  }
  .h-timeline-node {
    min-width: 0 !important;
    width: 100% !important;
    max-width: 100% !important;
    align-items: flex-start !important;
    gap: 8px !important;
    position: relative !important;
  }
  .h-timeline-dot {
    position: absolute !important;
    left: -32px !important;
    top: 6px !important;
    margin-bottom: 0 !important;
    flex-shrink: 0 !important;
  }
  .h-timeline-year-label { font-size: 1.8rem !important; margin-bottom: 6px !important; }
  .h-timeline-events {
    padding: 0 !important;
    width: 100% !important;
    max-width: 100% !important;
    min-width: 0 !important;
  }
  .h-timeline-event {
    text-align: left !important;
    white-space: normal !important;
    word-break: break-word !important;
    width: 100% !important;
    max-width: 100% !important;
    min-width: 0 !important;
    box-sizing: border-box !important;
  }
}
</style>

<!-- ════════════════ HERO ════════════════ -->
<?php
$banner_title = "OUR TROPHIES";
$banner_tag = "HALL OF GLORY";
$banner_desc = "Six major championship titles. Twenty-one top-3 finishes. One unstoppable fleet.";
$breadcrumbs = ["Achievements" => ""];
include __DIR__ . '/includes/banner.php';
?>

<!-- Mini stats strip -->
<div class="achievements-stats-strip" style="background: var(--black-2); border-bottom: 1px solid var(--black-5); padding: 24px 0;">
    <div class="container" style="display:flex;gap:32px;justify-content:center;flex-wrap:wrap;align-items:center;">
        <div style="text-align:center;">
            <div style="font-family:var(--font-heading);font-size:2.5rem;color:var(--gold);letter-spacing:2px;line-height:1;">
                <?= $trophy_count ?>+
            </div>
            <div style="font-size:0.7rem;letter-spacing:3px;text-transform:uppercase;color:var(--gray-mid);margin-top:4px;">Championships</div>
        </div>
        <div style="width:1px;height:50px;background:var(--black-5);"></div>
        <div style="text-align:center;">
            <div style="font-family:var(--font-heading);font-size:2.5rem;color:var(--gold);letter-spacing:2px;line-height:1;">21+</div>
            <div style="font-size:0.7rem;letter-spacing:3px;text-transform:uppercase;color:var(--gray-mid);margin-top:4px;">Top-3 Finishes</div>
        </div>
        <div style="width:1px;height:50px;background:var(--black-5);"></div>
        <div style="text-align:center;">
            <div style="font-family:var(--font-heading);font-size:2.5rem;color:var(--gold);letter-spacing:2px;line-height:1;">
                $<?= number_format($prize_total / 1000, 0) ?>K+
            </div>
            <div style="font-size:0.7rem;letter-spacing:3px;text-transform:uppercase;color:var(--gray-mid);margin-top:4px;">Prize Earned</div>
        </div>
    </div>
</div>

<!-- ════════════════ CHAMPIONSHIP CABINET ════════════════ -->
<section class="section" style="background:var(--black);">
    <div class="container">

        <div class="achievements-section-heading" style="text-align:center;margin-bottom:60px;" data-aos="fade-up">
            <div class="section-label" style="justify-content:center;">MAJOR TITLES</div>
            <h2 class="section-title">CHAMPIONSHIP <span>CABINET</span></h2>
            <p class="section-subtitle" style="margin:0 auto;">
                Every trophy earned through blood, strategy, and relentless dedication to the game.
            </p>
        </div>

        <div class="trophy-grid">
            <?php foreach ($achievements as $i => $ach):
                $cat    = $ach['category'] ?? 'Major';
                $colors = $category_colors[$cat] ?? $category_colors['Major'];
                $prize  = (float)($ach['prize_usd'] ?? 0);

                // Map placement to readable position and achievement title
                $placement_lower = strtolower($ach['placement'] ?? '1st place');
                if (strpos($placement_lower, '1st') !== false || strpos($placement_lower, 'first') !== false || strpos($placement_lower, 'champion') !== false) {
                    $position = 'Champion';
                    $title = 'Championship Gold';
                } elseif (strpos($placement_lower, '2nd') !== false || strpos($placement_lower, 'second') !== false || strpos($placement_lower, 'runner') !== false) {
                    $position = 'Runner-up';
                    $title = 'Podium Finish';
                } elseif (strpos($placement_lower, '3rd') !== false || strpos($placement_lower, 'third') !== false) {
                    $position = 'Second Runner-up';
                    $title = 'Podium Finish';
                } elseif (strpos($placement_lower, 'top 3') !== false || strpos($placement_lower, 'top-3') !== false) {
                    $position = 'Top 3 Finish';
                    $title = 'Podium Finish';
                } else {
                    $position = htmlspecialchars($ach['placement'] ?? 'Winner');
                    $title = 'Competitive Honor';
                }
            ?>
            <div class="trophy-card"
                 style="border-color:<?= $colors['border'] ?>; padding: 24px; display: flex; flex-direction: column; position: relative;"
                 data-aos="fade-up"
                 data-aos-delay="<?= ($i % 3) * 100 ?>">

                <!-- Award Image (at the top of the card) -->
                <div class="trophy-image-wrap" style="width: 100%; height: 160px; margin-bottom: 16px; border-radius: 12px; overflow: hidden; background: rgba(0,0,0,0.15); display: flex; align-items: center; justify-content: center; position: relative;">
                    <?php if (!empty($ach['award_image'])): ?>
                        <img src="<?= BASE_URL . '/' . htmlspecialchars($ach['award_image']) ?>" 
                             alt="<?= htmlspecialchars($ach['tournament']) ?>" 
                             style="width: 100%; height: 100%; object-fit: contain; border-radius: 12px; transition: transform 0.5s ease;"
                             class="trophy-img"
                             onerror="this.src='<?= BASE_URL ?>/assets/images/logo/trophy-placeholder.png';">
                    <?php else: ?>
                        <img src="<?= BASE_URL ?>/assets/images/logo/trophy-placeholder.png" 
                             alt="Default Trophy" 
                             style="width: 100%; height: 100%; object-fit: contain; border-radius: 12px;"
                             class="trophy-img">
                    <?php endif; ?>
                </div>

                <!-- Year badge -->
                <div class="trophy-year-badge" style="position: absolute; top: 12px; right: 12px; z-index: 10;"><?= htmlspecialchars((string)($ach['year'] ?? '')) ?></div>

                <!-- Achievement Title -->
                <div style="font-family: var(--font-heading); font-size: 1.4rem; letter-spacing: 2px; color: var(--gold); margin-bottom: 4px; text-transform: uppercase;">
                    <?= $title ?>
                </div>

                <!-- Tournament/Event Name -->
                <div class="trophy-name" style="font-size: 1.1rem; font-weight: 700; line-height: 1.3; color: var(--white); margin-bottom: 8px;">
                    <?= htmlspecialchars($ach['tournament']) ?>
                </div>

                <!-- Position details -->
                <div style="font-size: 0.75rem; text-transform: uppercase; color: var(--gray-mid); margin-bottom: 4px; display: flex; align-items: center; gap: 6px; flex-wrap: wrap;">
                    <span>Position:</span>
                    <span style="color: var(--white); font-weight: 700;"><?= $position ?></span>
                    <span class="text-xs text-gold-500 font-semibold" style="text-transform: none;">(<?= htmlspecialchars($ach['placement'] ?? '') ?>)</span>
                </div>

                <!-- Achievement Category and Badge -->
                <div style="font-size: 0.75rem; text-transform: uppercase; color: var(--gray-mid); margin-bottom: 12px; display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                    <span>Category:</span>
                    <span class="badge" style="background:<?= $colors['bg'] ?>;color:<?= $colors['color'] ?>;border:1px solid <?= $colors['border'] ?>; padding: 2px 8px; border-radius: 4px; font-size: 0.65rem; font-weight: bold; letter-spacing: 1px;">
                        <?= htmlspecialchars($cat) ?>
                    </span>
                </div>

                <!-- Prize -->
                <?php if ($prize > 0): ?>
                <div class="trophy-prize" style="margin-top: auto; margin-bottom: 10px;">
                    <i class="fas fa-dollar-sign" style="font-size:0.75rem;"></i>
                    <?= number_format($prize) ?>
                </div>
                <?php endif; ?>

                <!-- Description -->
                <?php if (!empty($ach['description'])): ?>
                <p style="font-size:0.8rem;color:var(--gray-mid);line-height:1.6; margin-top: 4px;">
                    <?= htmlspecialchars($ach['description']) ?>
                </p>
                <?php endif; ?>

            </div>
            <?php endforeach; ?>
        </div>

    </div>
</section>

<!-- ════════════════ PLAYER AWARDS ════════════════ -->
<section class="section" style="background:var(--black-2);position:relative;overflow:hidden;">
    <!-- bg deco -->
    <div style="position:absolute;top:0;left:0;right:0;bottom:0;background:radial-gradient(ellipse 60% 40% at 50% 0%,rgba(245,197,66,0.04) 0%,transparent 60%);pointer-events:none;"></div>

    <div class="container" style="position:relative;z-index:1;">

        <div class="achievements-section-heading" style="text-align:center;margin-bottom:60px;" data-aos="fade-up">
            <div class="section-label" style="justify-content:center;">INDIVIDUAL EXCELLENCE</div>
            <h2 class="section-title">PLAYER <span>AWARDS</span></h2>
            <p class="section-subtitle" style="margin:0 auto;">
                Beyond team trophies — individual brilliance recognized on the biggest stages.
            </p>
        </div>

        <div class="awards-grid">
            <?php foreach ($player_awards as $tag => $player):
                $delay = 0;
            ?>
            <div class="award-player-card" data-aos="fade-up" data-aos-delay="<?= $delay ?>">
                <!-- Player header -->
                <div style="display:flex;align-items:center;gap:14px;margin-bottom:20px;">
                    <div style="width:52px;height:52px;border-radius:12px;background:linear-gradient(135deg,rgba(245,197,66,0.15),rgba(245,197,66,0.05));border:1px solid var(--gold-border);display:flex;align-items:center;justify-content:center;">
                        <span style="font-family:var(--font-heading);font-size:1.1rem;color:var(--gold);letter-spacing:1px;">
                            <?= strtoupper(substr($player['game_tag'], 0, 2)) ?>
                        </span>
                    </div>
                    <div>
                        <div class="award-player-tag"><?= htmlspecialchars($player['game_tag']) ?></div>
                        <div class="award-player-role"><?= htmlspecialchars($player['role'] ?? 'Professional Player') ?></div>
                    </div>
                    <div style="margin-left:auto;">
                        <span style="font-family:var(--font-heading);font-size:1.8rem;color:var(--gold);opacity:0.3;"><?= count($player['awards']) ?></span>
                        <div style="font-size:0.6rem;letter-spacing:2px;color:var(--gray-dark);text-transform:uppercase;">Awards</div>
                    </div>
                </div>

                <!-- Awards list -->
                <div class="award-badge-row">
                    <?php foreach ($player['awards'] as $award):
                        $icon = $award_icons[$award['award_name']] ?? '🏅';
                    ?>
                    <div class="award-item">
                        <span class="award-emoji"><?= $icon ?></span>
                        <div class="award-info">
                            <div class="award-name"><?= htmlspecialchars($award['award_name']) ?></div>
                            <div class="award-tourney"><?= htmlspecialchars($award['tournament'] ?? '') ?></div>
                        </div>
                        <div class="award-year"><?= htmlspecialchars((string)($award['year'] ?? '')) ?></div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php $delay += 100; endforeach; ?>
        </div>

    </div>
</section>

<!-- ════════════════ ACHIEVEMENT TIMELINE ════════════════ -->
<section class="section" style="background:var(--black);overflow:hidden;">
    <div class="container" style="overflow:hidden;">

        <div class="achievements-section-heading" style="text-align:center;margin-bottom:48px;" data-aos="fade-up">
            <div class="section-label" style="justify-content:center;">OUR JOURNEY</div>
            <h2 class="section-title">THE <span>TIMELINE</span></h2>
            <p class="section-subtitle" style="margin:0 auto;">
                From inception to dominance — every milestone on the road to glory.
            </p>
        </div>

        <div class="h-timeline-wrap" data-aos="fade-up" data-aos-delay="100" style="max-width:100%;overflow:hidden;">
            <div class="h-timeline">
                <?php foreach ($timeline as $year => $events): ?>
                <div class="h-timeline-node">
                    <div class="h-timeline-dot"></div>
                    <div class="h-timeline-year-label"><?= $year ?></div>
                    <div class="h-timeline-events">
                        <?php foreach ($events as $ev): ?>
                        <div class="h-timeline-event"><?= htmlspecialchars($ev) ?></div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

    </div>
</section>

<!-- ════════════════ TEAM RECORDS ════════════════ -->
<section class="section-sm" style="background:var(--black-2);border-top:1px solid var(--gold-border);border-bottom:1px solid var(--gold-border);">
    <div class="container">

        <div class="achievements-section-heading" style="text-align:center;margin-bottom:48px;" data-aos="fade-up">
            <div class="section-label" style="justify-content:center;">BY THE NUMBERS</div>
            <h2 class="section-title">TEAM <span>RECORDS</span></h2>
        </div>

        <div class="stats-row">
            <div class="stat-card" data-aos="fade-up" data-aos-delay="0">
                <div style="font-size:2rem;margin-bottom:12px;">💰</div>
                <div class="stat-number">$239K+</div>
                <div class="stat-label">Total Prize Money</div>
            </div>
            <div class="stat-card" data-aos="fade-up" data-aos-delay="100">
                <div style="font-size:2rem;margin-bottom:12px;">🏆</div>
                <div class="stat-number">11+</div>
                <div class="stat-label">Championships</div>
            </div>
            <div class="stat-card" data-aos="fade-up" data-aos-delay="200">
                <div style="font-size:2rem;margin-bottom:12px;">🎯</div>
                <div class="stat-number">46+</div>
                <div class="stat-label">Total Placements</div>
            </div>
            <div class="stat-card" data-aos="fade-up" data-aos-delay="300">
                <div style="font-size:2rem;margin-bottom:12px;">🥉</div>
                <div class="stat-number">21+</div>
                <div class="stat-label">Top-3 Finishes</div>
            </div>
        </div>

    </div>
</section>

<!-- ════════════════ CHAMPIONSHIP BREAKDOWN ════════════════ -->
<section class="section" style="background:var(--black);">
    <div class="container">

        <div class="achievements-section-heading" style="text-align:center;margin-bottom:60px;" data-aos="fade-up">
            <div class="section-label" style="justify-content:center;">COMPETITION PROFILE</div>
            <h2 class="section-title">CHAMPIONSHIP <span>BREAKDOWN</span></h2>
        </div>

        <div class="breakdown-grid">

            <!-- Bar chart side -->
            <div data-aos="fade-right">
                <div style="margin-bottom:32px;">
                    <p style="font-size:0.875rem;color:var(--gray);line-height:1.7;margin-bottom:24px;">
                        TG has competed and conquered across every format — from grassroots online tournaments to premier LAN stages and prestigious international events.
                    </p>
                </div>

                <?php
                $breakdown_bars = [
                    ['label' => 'Major Titles',         'count' => 6,  'total' => 11, 'color' => 'linear-gradient(90deg,var(--gold),var(--gold-dark))'],
                    ['label' => 'Online Tournaments',   'count' => 23, 'total' => 46, 'color' => 'linear-gradient(90deg,#4ade80,#22c55e)'],
                    ['label' => 'LAN Events',           'count' => 2,  'total' => 3, 'color' => 'linear-gradient(90deg,#60a5fa,#3b82f6)'],
                    ['label' => 'International Events', 'count' => 2,  'total' => 5,  'color' => 'linear-gradient(90deg,var(--red),var(--red-dark))'],
                ];
                foreach ($breakdown_bars as $bar):
                    $pct = round(($bar['count'] / $bar['total']) * 100);
                ?>
                <div class="breakdown-bar-item">
                    <div class="breakdown-bar-label">
                        <span class="breakdown-bar-name"><?= htmlspecialchars($bar['label']) ?></span>
                        <span class="breakdown-bar-count"><?= $bar['count'] ?>/<?= $bar['total'] ?></span>
                    </div>
                    <div class="breakdown-bar-track">
                        <div class="breakdown-bar-fill" style="width:0%;background:<?= $bar['color'] ?>;" data-width="<?= $pct ?>"></div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <!-- Tile grid side -->
            <div class="breakdown-visual" data-aos="fade-left">
                <div class="breakdown-tile">
                    <div class="breakdown-tile-num">6</div>
                    <div class="breakdown-tile-label">Major<br>Titles</div>
                </div>
                <div class="breakdown-tile">
                    <div class="breakdown-tile-num" style="color:#4ade80;">14</div>
                    <div class="breakdown-tile-label">Online<br>Tournaments</div>
                </div>
                <div class="breakdown-tile">
                    <div class="breakdown-tile-num" style="color:#60a5fa;">2</div>
                    <div class="breakdown-tile-label">LAN<br>Events</div>
                </div>
                <div class="breakdown-tile">
                    <div class="breakdown-tile-num" style="color:var(--red);">2</div>
                    <div class="breakdown-tile-label">International<br>Events</div>
                </div>
            </div>

        </div>

    </div>
</section>

<!-- ════════════════ CTA ════════════════ -->
<section class="section-sm" style="background:var(--black-2);border-top:1px solid var(--gold-border);">
    <div class="container" style="text-align:center;">
        <div data-aos="fade-up">
            <div style="font-size:2.5rem;margin-bottom:16px;">⚓</div>
            <h2 class="section-title" style="font-size:clamp(2rem,4vw,3rem);">JOIN THE <span>FLEET</span></h2>
            <p class="section-subtitle" style="margin:0 auto 32px;max-width:500px;">
                Wear the gold. Support the champions. Become part of The Black Fleet.
            </p>
            <div class="achievements-cta-btns" style="display:flex;gap:16px;justify-content:center;flex-wrap:wrap;">
                <a href="<?= BASE_URL ?>/store" class="btn btn-gold btn-lg">
                    <i class="fas fa-shopping-bag"></i> Captain's Store
                </a>
                <a href="<?= BASE_URL ?>/team" class="btn btn-outline btn-lg">
                    <i class="fas fa-users"></i> Meet The Fleet
                </a>
            </div>
        </div>
    </div>
</section>

<script>
// ── Animated bars on scroll ──────────────────────────────────
(function(){
    const fills = document.querySelectorAll('.breakdown-bar-fill');
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                const el = entry.target;
                const w  = el.dataset.width || '0';
                setTimeout(() => { el.style.width = w + '%'; }, 200);
                observer.unobserve(el);
            }
        });
    }, { threshold: 0.3 });
    fills.forEach(f => observer.observe(f));
})();
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
