<?php
// top-fans.php – Top Fans Mini-Games Hub
require_once __DIR__ . '/config/site.php';
require_once __DIR__ . '/config/database.php';

$page             = 'top-fans';
$page_title       = 'Top Fans Hub – Total Gaming Esports';
$page_description = 'Play browser mini-games, compete on global leaderboards, earn achievement badges, and show off your fan profile in the official Total Gaming hub.';

include __DIR__ . '/includes/header.php';

$db = db();

// Fetch statistics
$total_fans = $db->query("SELECT COUNT(*) FROM fan_users")->fetchColumn() ?: 0;
$total_games_played = $db->query("SELECT COUNT(*) FROM game_scores")->fetchColumn() ?: 0;
$highest_score_ever = $db->query("SELECT MAX(score) FROM game_scores WHERE game_id != (SELECT id FROM games WHERE slug = 'reflex')")->fetchColumn() ?: 0;
$daily_active = $db->query("SELECT COUNT(DISTINCT user_id) FROM game_scores WHERE created_at >= DATE_SUB(NOW(), INTERVAL 1 DAY)")->fetchColumn() ?: 0;
$daily_active += 15; // Simulated DAU boost

// Fetch games
$games = $db->query("SELECT * FROM games WHERE status = 'Enabled' ORDER BY id ASC")->fetchAll(PDO::FETCH_ASSOC);

// Fetch achievements
$achievements = $db->query("SELECT * FROM fan_achievements ORDER BY id ASC")->fetchAll(PDO::FETCH_ASSOC);

// Check if user is logged in
$fan_logged = isset($_SESSION['fan_user_id']);
$fan_id = $_SESSION['fan_user_id'] ?? 0;

$level = 1;
$xp = 0;
$coins = 0;
$display_name = '';
$unlocked_ids = [];

if ($fan_logged) {
    $user_stmt = $db->prepare("SELECT level, xp, coins, display_name FROM fan_users WHERE id = ? LIMIT 1");
    $user_stmt->execute([$fan_id]);
    $u_data = $user_stmt->fetch(PDO::FETCH_ASSOC);
    if ($u_data) {
        $level = $u_data['level'];
        $xp = $u_data['xp'];
        $coins = $u_data['coins'];
        $display_name = $u_data['display_name'];
    }
    
    $unlocked_ids = $db->query("SELECT achievement_id FROM fan_user_achievements WHERE user_id = $fan_id")->fetchAll(PDO::FETCH_COLUMN);
}

// Preset avatar styles helper
$avatar_styles = [
    'ninja' => ['icon' => 'fa-user-ninja', 'bg' => 'linear-gradient(135deg, #FAD05A, #D5A72B)', 'label' => 'Ninja'],
    'samurai' => ['icon' => 'fa-shield-halved', 'bg' => 'linear-gradient(135deg, #ff4d4d, #b30000)', 'label' => 'Samurai'],
    'cyborg' => ['icon' => 'fa-user-astronaut', 'bg' => 'linear-gradient(135deg, #33ccff, #006699)', 'label' => 'Cyborg'],
    'soldier' => ['icon' => 'fa-person-military-pointing', 'bg' => 'linear-gradient(135deg, #66ff66, #009900)', 'label' => 'Soldier'],
    'sniper' => ['icon' => 'fa-crosshairs', 'bg' => 'linear-gradient(135deg, #cc66ff, #660099)', 'label' => 'Sniper'],
    'rebel' => ['icon' => 'fa-mask', 'bg' => 'linear-gradient(135deg, #ff9933, #993300)', 'label' => 'Rebel'],
    'phantom' => ['icon' => 'fa-ghost', 'bg' => 'linear-gradient(135deg, #ff66cc, #990066)', 'label' => 'Phantom'],
    'warlord' => ['icon' => 'fa-crown', 'bg' => 'linear-gradient(135deg, #ffff66, #999900)', 'label' => 'Warlord']
];
?>

<style>
/* ─── CUSTOM TOP FANS HUB STYLING ─── */
.tf-hero {
    position: relative;
    padding: 80px 0 60px;
    background: radial-gradient(circle at center, rgba(245, 197, 66, 0.08) 0%, rgba(10, 10, 12, 1) 70%), url('assets/images/bg/hero-arena.jpg') no-repeat center center;
    background-size: cover;
    border-bottom: 1px solid rgba(245, 197, 66, 0.1);
    overflow: hidden;
    text-align: center;
}

.tf-hero::after {
    content: '';
    position: absolute;
    top: 0; left: 0; right: 0; bottom: 0;
    background: linear-gradient(180deg, rgba(14, 14, 16, 0.2), rgba(14, 14, 16, 0.95));
    z-index: 1;
}

.tf-hero-content {
    position: relative;
    z-index: 2;
    max-width: 800px;
    margin: 0 auto;
}

.tf-hero-title {
    font-family: 'Bebas Neue', sans-serif;
    font-size: 5rem;
    color: var(--white);
    letter-spacing: 4px;
    line-height: 1;
    margin-bottom: 8px;
    text-shadow: 0 0 20px rgba(245, 197, 66, 0.25);
    animation: fadeInDown 0.8s ease;
}

.tf-hero-title span {
    color: var(--gold);
}

.tf-hero-subtitle {
    font-size: 1.5rem;
    font-weight: 600;
    color: var(--gold);
    letter-spacing: 2px;
    margin-bottom: 24px;
    text-transform: uppercase;
    animation: fadeInUp 0.8s ease 0.2s both;
}

.tf-hero-desc {
    color: var(--gray-mid);
    font-size: 1.05rem;
    line-height: 1.6;
    margin-bottom: 40px;
    animation: fadeInUp 0.8s ease 0.4s both;
}

.tf-hero-btns {
    display: flex;
    justify-content: center;
    gap: 20px;
    animation: fadeInUp 0.8s ease 0.6s both;
}

/* User status badge */
.tf-user-status {
    background: rgba(20, 20, 22, 0.8);
    border: 1px solid var(--gold-border);
    border-radius: 16px;
    padding: 16px 24px;
    display: inline-flex;
    align-items: center;
    gap: 20px;
    margin-top: 30px;
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.5);
    backdrop-filter: blur(10px);
}

.tf-user-avatar {
    width: 48px;
    height: 48px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #fff;
    text-shadow: 0 1px 3px rgba(0, 0, 0, 0.35);
    font-size: 1.4rem;
    border: 2px solid var(--gold);
    box-shadow: 0 0 10px rgba(245, 197, 66, 0.3);
}

/* Game Cards Grid */
.tf-section {
    padding: 80px 0;
    background: #0E0E10;
    position: relative;
}

.tf-section:nth-child(even) {
    background: #0A0A0C;
}

.tf-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
    gap: 30px;
    margin-top: 40px;
}

.game-card {
    background: rgba(20, 20, 22, 0.7);
    border: 1px solid rgba(245, 197, 66, 0.08);
    border-radius: 20px;
    overflow: hidden;
    transition: all 0.3s cubic-bezier(0.25, 0.8, 0.25, 1);
    display: flex;
    flex-direction: column;
    height: 100%;
    position: relative;
}

.game-card::before {
    content: '';
    position: absolute;
    top: 0; left: 0; right: 0; height: 3px;
    background: linear-gradient(90deg, transparent, var(--gold), transparent);
    opacity: 0;
    transition: opacity 0.3s;
}

.game-card:hover {
    transform: translateY(-8px);
    border-color: rgba(245, 197, 66, 0.25);
    box-shadow: 0 12px 30px rgba(0, 0, 0, 0.6), 0 0 15px rgba(245, 197, 66, 0.08);
}

.game-card:hover::before {
    opacity: 1;
}

.game-thumb {
    height: 180px;
    position: relative;
    background-size: cover;
    background-position: center;
    background-repeat: no-repeat;
    display: flex;
    align-items: flex-end;
}

.game-difficulty-badge {
    position: absolute;
    top: 16px;
    left: 16px;
    padding: 4px 10px;
    font-size: 0.65rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 1px;
    border-radius: 4px;
}

.game-diff-easy { background: #10b981; color: #000; }
.game-diff-medium { background: #f59e0b; color: #000; }
.game-diff-hard { background: #ef4444; color: #fff; }

.game-card-content {
    padding: 24px;
    display: flex;
    flex-direction: column;
    flex-grow: 1;
}

.game-card-title {
    font-family: 'Bebas Neue', sans-serif;
    font-size: 1.8rem;
    color: var(--white);
    letter-spacing: 0.5px;
    margin-bottom: 8px;
}

.game-card-desc {
    color: var(--gray-mid);
    font-size: 0.85rem;
    line-height: 1.5;
    margin-bottom: 20px;
    flex-grow: 1;
}

.game-meta-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    border-top: 1px solid rgba(255, 255, 255, 0.05);
    padding-top: 16px;
    margin-bottom: 16px;
}

.game-score-lbl {
    font-size: 0.65rem;
    color: var(--gray-dark);
    text-transform: uppercase;
    letter-spacing: 0.5px;
    margin-bottom: 2px;
}

.game-score-val {
    font-family: 'Bebas Neue', sans-serif;
    font-size: 1.4rem;
    color: var(--gold);
}

.game-card-btns {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 12px;
}

/* Tab Leaderboard */
.tf-leaderboard-tabs {
    display: flex;
    justify-content: center;
    gap: 10px;
    flex-wrap: wrap;
    margin-bottom: 24px;
}

.tf-tab-btn {
    background: rgba(20, 20, 22, 0.6);
    border: 1px solid rgba(255, 255, 255, 0.05);
    padding: 10px 24px;
    color: var(--gray-mid);
    font-family: 'Bebas Neue', sans-serif;
    font-size: 1.25rem;
    border-radius: 8px;
    cursor: pointer;
    transition: all 0.2s;
    letter-spacing: 0.5px;
}

.tf-tab-btn.active, .tf-tab-btn:hover {
    background: var(--gold);
    color: #000;
    border-color: var(--gold);
    box-shadow: 0 0 15px rgba(245, 197, 66, 0.2);
}

.tf-lb-filters {
    display: flex;
    justify-content: center;
    gap: 8px;
    margin-bottom: 30px;
}

.tf-filter-btn {
    background: transparent;
    border: 1px solid rgba(255, 255, 255, 0.08);
    padding: 6px 16px;
    color: var(--gray-dark);
    font-size: 0.78rem;
    font-weight: 600;
    border-radius: 20px;
    cursor: pointer;
    transition: all 0.2s;
}

.tf-filter-btn.active, .tf-filter-btn:hover {
    border-color: var(--gold);
    color: var(--gold);
}

.tf-lb-table-wrapper {
    background: rgba(20, 20, 22, 0.8);
    border: 1px solid rgba(255, 255, 255, 0.04);
    border-radius: 16px;
    overflow: hidden;
    max-width: 800px;
    margin: 0 auto;
}

.tf-lb-table {
    width: 100%;
    border-collapse: collapse;
    text-align: left;
}

.tf-lb-table th {
    background: rgba(0, 0, 0, 0.3);
    padding: 16px 24px;
    font-family: 'Bebas Neue', sans-serif;
    font-size: 1.2rem;
    color: var(--gold);
    letter-spacing: 0.5px;
    border-bottom: 1px solid rgba(255, 255, 255, 0.05);
}

.tf-lb-table td {
    padding: 14px 24px;
    border-bottom: 1px solid rgba(255, 255, 255, 0.02);
    color: var(--gray-mid);
    font-size: 0.88rem;
}

.tf-lb-row {
    cursor: pointer;
    transition: background 0.15s;
}

.tf-lb-row:hover {
    background: rgba(255, 255, 255, 0.02);
}

.tf-rank-col {
    width: 80px;
    font-family: 'Bebas Neue', sans-serif;
    font-size: 1.3rem;
    text-align: center;
}

.tf-rank-1 { color: #f5c542; font-size: 1.6rem; }
.tf-rank-2 { color: #d1d5db; font-size: 1.4rem; }
.tf-rank-3 { color: #b45309; font-size: 1.3rem; }

.tf-username-col {
    display: flex;
    align-items: center;
    gap: 12px;
    color: var(--white);
    font-weight: 600;
}

.tf-username-col span {
    font-weight: 700;
}

.tf-username-col .level-tag {
    font-size: 0.68rem;
    background: rgba(245,197,66,0.1);
    border: 1px solid rgba(245,197,66,0.2);
    color: var(--gold);
    padding: 1px 6px;
    border-radius: 4px;
    font-weight: 700;
}

.tf-country-flag {
    font-size: 1.1rem;
}

/* Achievements grid */
.tf-ach-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
    gap: 20px;
    margin-top: 40px;
}

.ach-card {
    background: rgba(20, 20, 22, 0.6);
    border: 1px solid rgba(255, 255, 255, 0.03);
    border-radius: 16px;
    padding: 24px;
    text-align: center;
    transition: all 0.25s;
}

.ach-card.unlocked {
    border-color: rgba(245, 197, 66, 0.2);
    background: radial-gradient(circle at top, rgba(245, 197, 66, 0.05) 0%, rgba(20, 20, 22, 0.8) 100%);
    box-shadow: 0 5px 15px rgba(0, 0, 0, 0.3);
}

.ach-card.locked {
    opacity: 0.55;
}

.ach-icon-container {
    width: 60px;
    height: 60px;
    border-radius: 50%;
    background: rgba(0, 0, 0, 0.3);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.8rem;
    margin: 0 auto 16px;
    border: 1px solid rgba(255, 255, 255, 0.05);
}

.ach-card.unlocked .ach-icon-container {
    border-color: var(--gold);
    box-shadow: 0 0 10px rgba(245, 197, 66, 0.2);
}

.ach-title {
    font-family: 'Bebas Neue', sans-serif;
    font-size: 1.25rem;
    color: var(--white);
    letter-spacing: 0.5px;
    margin-bottom: 6px;
}

.ach-desc {
    font-size: 0.72rem;
    color: var(--gray-mid);
    line-height: 1.4;
}

/* Statistics */
.tf-stats-bar {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 30px;
    text-align: center;
}

@media(max-width: 768px) {
    .tf-stats-bar { grid-template-columns: 1fr 1fr; }
    .tf-hero-title { font-size: 3.5rem; }
}

.tf-stat-item {
    background: rgba(20, 20, 22, 0.6);
    border: 1px solid rgba(255, 255, 255, 0.03);
    padding: 24px;
    border-radius: 16px;
}

.tf-stat-num {
    font-family: 'Bebas Neue', sans-serif;
    font-size: 2.8rem;
    color: var(--gold);
    line-height: 1.1;
}

.tf-stat-lbl {
    font-size: 0.72rem;
    color: var(--gray-dark);
    text-transform: uppercase;
    letter-spacing: 1px;
    margin-top: 4px;
}

/* Modals */
.tf-modal {
    position: fixed;
    top: 0; left: 0; right: 0; bottom: 0;
    background: rgba(0, 0, 0, 0.75);
    backdrop-filter: blur(8px);
    -webkit-backdrop-filter: blur(8px);
    z-index: 1000;
    display: none;
    align-items: center;
    justify-content: center;
    padding: 20px;
}

/* Entrance Animations */
.tf-modal[style*="display: flex"],
.tf-modal.show {
    animation: fadeInOverlay 0.3s ease-out forwards;
}

.tf-modal[style*="display: flex"] .tf-modal-card,
.tf-modal.show .tf-modal-card {
    animation: scaleUpCard 0.28s cubic-bezier(0.16, 1, 0.3, 1) forwards;
}

@keyframes fadeInOverlay {
    from {
        background: rgba(0, 0, 0, 0);
        backdrop-filter: blur(0px);
        -webkit-backdrop-filter: blur(0px);
    }
    to {
        background: rgba(0, 0, 0, 0.75);
        backdrop-filter: blur(8px);
        -webkit-backdrop-filter: blur(8px);
    }
}

@keyframes scaleUpCard {
    from {
        opacity: 0;
        transform: scale(0.95);
    }
    to {
        opacity: 1;
        transform: scale(1);
    }
}

.tf-modal-card {
    background: linear-gradient(135deg, rgba(20, 20, 22, 0.98), rgba(12, 12, 14, 0.99));
    backdrop-filter: blur(15px);
    -webkit-backdrop-filter: blur(15px);
    border: 1px solid var(--gold-border);
    border-radius: 24px;
    width: 100%;
    overflow: hidden;
    box-shadow: 0 20px 50px rgba(0, 0, 0, 0.8), 0 0 30px rgba(245, 197, 66, 0.15);
    max-height: 90vh;
    display: flex;
    flex-direction: column;
}

.tf-modal-header {
    background: rgba(0, 0, 0, 0.35);
    padding: 20px 24px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    border-bottom: 1px solid rgba(245, 197, 66, 0.12);
}

.tf-modal-title {
    font-family: 'Bebas Neue', sans-serif;
    font-size: 1.8rem;
    color: var(--white);
    letter-spacing: 1px;
    text-transform: uppercase;
}

.tf-modal-title span {
    color: var(--gold);
    text-shadow: 0 0 10px rgba(245, 197, 66, 0.2);
}

.tf-modal-close {
    background: transparent;
    border: none;
    color: var(--gray-mid);
    cursor: pointer;
    font-size: 1.1rem;
    transition: color 0.2s;
}

.tf-modal-close:hover { color: var(--white); }

.tf-modal-body {
    padding: 20px 24px 24px;
    overflow-y: auto;
}

/* Responsive Card Widths */
@media (max-width: 480px) {
    .tf-modal-card {
        width: 95% !important;
        margin: 16px !important;
    }
}
@media (min-width: 481px) and (max-width: 768px) {
    .tf-modal-card {
        width: 90% !important;
    }
}
@media (min-width: 769px) {
    .tf-modal-card {
        max-width: 520px;
    }
}

/* Form Styles */
.tf-form-row {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 12px;
}

@media (max-width: 480px) {
    .tf-form-row {
        grid-template-columns: 1fr;
        gap: 0;
    }
}

.tf-form-group {
    margin-bottom: 12px;
}

.tf-form-label {
    display: block;
    font-size: 0.72rem;
    font-weight: 700;
    color: var(--gray-mid);
    text-transform: uppercase;
    letter-spacing: 0.5px;
    margin-bottom: 8px;
}

.tf-form-input {
    width: 100%;
    background: rgba(14, 14, 16, 0.8);
    border: 1px solid rgba(255, 255, 255, 0.08);
    border-radius: 8px;
    padding: 10px 14px;
    color: var(--white);
    font-size: 0.85rem;
    outline: none;
    transition: all 0.2s ease;
    height: 42px;
    box-sizing: border-box;
}

.tf-form-input:focus {
    border-color: var(--gold);
    box-shadow: 0 0 0 3px rgba(245, 197, 66, 0.15);
}

.tf-form-select {
    cursor: pointer;
    appearance: none;
    -webkit-appearance: none;
    -moz-appearance: none;
    background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='8' viewBox='0 0 12 8'%3E%3Cpath d='M1 1l5 5 5-5' stroke='%23f5c542' stroke-width='1.5' fill='none' stroke-linecap='round'/%3E%3C/svg%3E");
    background-repeat: no-repeat;
    background-position: right 14px center;
    padding-right: 36px;
}

.tf-form-select option {
    background: #141416;
    color: #fff;
}

.tf-avatar-grid {
    display: grid;
    grid-template-columns: repeat(8, 1fr);
    gap: 8px;
}

.tf-avatar-option {
    aspect-ratio: 1;
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.1rem;
    color: #fff;
    text-shadow: 0 1px 3px rgba(0, 0, 0, 0.35);
    cursor: pointer;
    border: 2px solid transparent;
    transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
}

.tf-avatar-option:hover {
    transform: scale(1.1);
    border-color: rgba(255, 255, 255, 0.4);
}

.tf-avatar-option.selected {
    transform: scale(1.1);
    border-color: var(--gold);
    box-shadow: 0 0 12px rgba(245, 197, 66, 0.5);
}

/* Premium Buttons Styling */
.tf-modal-btn {
    height: 44px;
    font-family: 'Bebas Neue', sans-serif;
    font-size: 1.1rem;
    font-weight: 600;
    letter-spacing: 1px;
    text-transform: uppercase;
    border-radius: 8px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    cursor: pointer;
    width: 100%;
}

.tf-modal-btn-gold {
    background: var(--gold);
    color: #000;
    border: 1.5px solid var(--gold);
    box-shadow: 0 4px 15px rgba(245, 197, 66, 0.2);
}

.tf-modal-btn-gold:hover {
    background: #fadb5f;
    border-color: #fadb5f;
    box-shadow: 0 6px 20px rgba(245, 197, 66, 0.45);
    transform: translateY(-2px);
}

.tf-modal-btn-gold:active {
    transform: translateY(0);
}

.tf-modal-btn-outline {
    background: transparent;
    color: var(--gold);
    border: 1.5px solid var(--gold);
}

.tf-modal-btn-outline:hover {
    background: rgba(245, 197, 66, 0.1);
    box-shadow: 0 0 15px rgba(245, 197, 66, 0.2);
    transform: translateY(-2px);
}

.tf-modal-btn-outline:active {
    transform: translateY(0);
}

/* Profiles */
.prof-header {
    display: flex;
    align-items: center;
    gap: 16px;
    margin-bottom: 24px;
}

.prof-badge-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 10px;
}

.prof-badge-item {
    background: rgba(255, 255, 255, 0.02);
    border: 1px solid rgba(255, 255, 255, 0.04);
    padding: 8px 12px;
    border-radius: 8px;
    font-size: 0.72rem;
    color: var(--white);
    display: flex;
    align-items: center;
}

/* Timeline */
.timeline-box {
    display: flex;
    flex-direction: column;
    gap: 12px;
}

.timeline-item {
    display: flex;
    gap: 14px;
    position: relative;
}

.timeline-item::after {
    content: '';
    position: absolute;
    top: 24px; left: 11px; bottom: -20px;
    width: 2px;
    background: rgba(255, 255, 255, 0.05);
}

.timeline-item:last-child::after { display: none; }

.timeline-icon {
    width: 24px;
    height: 24px;
    border-radius: 50%;
    background: rgba(0, 0, 0, 0.4);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 0.7rem;
    border: 1px solid rgba(255, 255, 255, 0.05);
}

.timeline-content {
    flex-grow: 1;
}

@keyframes zoomIn {
    from { opacity: 0; transform: scale(0.9); }
    to { opacity: 1; transform: scale(1); }
}

/* ─── RESPONSIVE MOBILE REDESIGN OVERRIDES ─── */
@media (max-width: 768px) {
    /* 1. Hero Section */
    .tf-hero {
        padding: 40px 0 30px;
    }
    .tf-hero-title {
        font-size: 3rem;
        letter-spacing: 2px;
    }
    .tf-hero-subtitle {
        font-size: 1.1rem;
        letter-spacing: 1px;
        margin-bottom: 16px;
    }
    .tf-hero-desc {
        font-size: 0.95rem;
        margin-bottom: 24px;
        padding: 0 16px;
    }
    .tf-hero-btns {
        flex-direction: column;
        gap: 12px;
        padding: 0 20px;
    }
    .tf-hero-btns .btn {
        width: 100%;
        justify-content: center;
    }

    /* 2. Gamer Identity Card */
    .tf-user-status {
        display: flex;
        flex-direction: column;
        align-items: center;
        text-align: center;
        gap: 12px;
        margin-top: 24px;
        width: calc(100% - 32px);
        margin-left: 16px;
        margin-right: 16px;
        padding: 16px;
    }
    .tf-user-status > div {
        text-align: center !important;
    }
    .tf-user-status .btn {
        width: 100%;
        margin-top: 8px;
        justify-content: center;
    }

    /* 3. Game Cards */
    .tf-grid {
        grid-template-columns: 1fr;
        gap: 24px;
        padding: 0 16px;
    }
    .game-card {
        max-width: 100%;
    }
    .game-card-content {
        padding: 16px;
    }
    .game-card-btns {
        grid-template-columns: 1fr;
        gap: 10px;
    }
    .game-card-btns .btn {
        width: 100%;
        padding: 12px 0;
        justify-content: center;
    }

    /* 4. Leaderboard */
    .tf-lb-table-wrapper {
        display: none !important; /* Hide desktop table */
    }
    .tf-lb-mobile-list {
        display: flex !important;
        flex-direction: column;
        gap: 12px;
        padding: 0 16px;
        margin: 0 auto;
        max-width: 800px;
    }
    .tf-lb-mobile-card {
        background: rgba(20, 20, 22, 0.8);
        border: 1px solid rgba(255, 255, 255, 0.04);
        border-radius: 16px;
        padding: 16px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        transition: border-color 0.2s;
        cursor: pointer;
    }
    .tf-lb-mobile-card:hover {
        border-color: rgba(245, 197, 66, 0.25);
    }
    .tf-lb-mobile-left {
        display: flex;
        align-items: center;
        gap: 12px;
    }
    .tf-lb-mobile-rank {
        font-family: 'Bebas Neue', sans-serif;
        font-size: 1.5rem;
        width: 24px;
        text-align: center;
    }
    .tf-lb-mobile-avatar {
        width: 36px;
        height: 36px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.1rem;
        color: #fff;
    }
    .tf-lb-mobile-info {
        display: flex;
        flex-direction: column;
        gap: 2px;
    }
    .tf-lb-mobile-name {
        font-weight: 700;
        color: var(--white);
        font-size: 0.95rem;
        display: flex;
        align-items: center;
        gap: 6px;
    }
    .tf-lb-mobile-meta {
        font-size: 0.72rem;
        color: var(--gray-mid);
        display: flex;
        align-items: center;
        gap: 6px;
    }
    .tf-lb-mobile-right {
        text-align: right;
    }
    .tf-lb-mobile-score-lbl {
        font-size: 0.6rem;
        color: var(--gray-dark);
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    .tf-lb-mobile-score-val {
        font-family: 'Bebas Neue', sans-serif;
        font-size: 1.3rem;
        color: var(--gold);
    }

    /* 5. Login / Gamer Identity Popup */
    .tf-modal-card {
        width: 92% !important;
        margin: 0 auto !important;
        max-height: 90vh !important;
    }
    .tf-modal-body {
        padding: 16px 20px 20px !important;
        max-height: calc(90vh - 70px) !important;
    }
    .tf-avatar-grid {
        grid-template-columns: repeat(4, 1fr) !important;
        gap: 10px !important;
    }
    
    /* 10. Footer Mobile Redesign overrides specific to footer when viewing top-fans page */
    footer#footer .footer-grid {
        grid-template-columns: 1fr !important;
        text-align: center !important;
    }
    footer#footer .footer-brand {
        display: flex;
        flex-direction: column;
        align-items: center;
    }
    footer#footer .footer-socials {
        justify-content: center !important;
    }
    footer#footer .footer-col-title::after {
        left: 50% !important;
        transform: translateX(-50%) !important;
    }
    footer#footer .newsletter-form {
        display: flex;
        flex-direction: column;
        align-items: center;
        width: 100%;
    }
    footer#footer .footer-newsletter-input {
        width: 100% !important;
    }
    footer#footer .footer-links li a {
        justify-content: center !important;
    }
}

@media (max-width: 480px) {
    .tf-hero-title {
        font-size: 2.5rem;
    }
    .tf-form-row {
        grid-template-columns: 1fr !important;
        gap: 0 !important;
    }
    #tf-auth-form button[type="submit"], 
    #tf-auth-form button[type="button"] {
        width: 100% !important;
    }
    #tf-auth-form div[style*="grid-template-columns:1fr 1fr"] {
        grid-template-columns: 1fr !important;
        gap: 10px !important;
    }
}
</style>

<!-- ════════════════ HERO SECTION ════════════════ -->
<section class="tf-hero">
    <div class="tf-hero-content container">
        <h1 class="tf-hero-title"><span>TOP</span> FANS</h1>
        <div class="tf-hero-subtitle">Play. Compete. Climb the Leaderboard.</div>
        <p class="tf-hero-desc">
            Challenge yourself with exclusive Total Gaming Esports mini games. 
            Compete against fans worldwide, unlock awesome achievement badges, and secure your place among the top players.
        </p>
        
        <div class="tf-hero-btns">
            <a href="#games-grid" class="btn btn-gold btn-lg"><i class="fa-solid fa-gamepad"></i> Play Now</a>
            <a href="#leaderboard-section" class="btn btn-outline btn-lg"><i class="fa-solid fa-ranking-star"></i> View Leaderboard</a>
        </div>

        <?php if ($fan_logged): ?>
            <div class="tf-user-status">
                <?php 
                $av_key = $_SESSION['fan_avatar'];
                $style = $avatar_styles[$av_key] ?? $avatar_styles['ninja'];
                ?>
                <div class="tf-user-avatar" style="background: <?= $style['bg'] ?>;">
                    <i class="fa-solid <?= $style['icon'] ?>"></i>
                </div>
                <div style="text-align:left;">
                    <div style="font-size:0.75rem;color:var(--gray-dark);text-transform:uppercase;font-weight:700;">Gamer Identity</div>
                    <div style="font-size:1.1rem;font-weight:800;color:var(--white);">
                        <?= htmlspecialchars($display_name ?: $_SESSION['fan_username']) ?> 
                        <span class="tf-country-flag"><?= htmlspecialchars($_SESSION['fan_country']) ?></span>
                    </div>
                    <div style="font-size:0.7rem;color:var(--gold);font-weight:700;margin-top:2px;">
                        LEVEL <?= $level ?> | 🪙 <?= number_format($coins) ?> Coins
                    </div>
                </div>
                <button onclick="logoutFan()" class="btn btn-outline" style="padding: 4px 12px; font-size: 0.72rem; border-radius: 8px;"><i class="fa-solid fa-arrow-right-from-bracket"></i> Logout</button>
            </div>
        <?php else: ?>
            <div class="tf-user-status" id="guest-indicator-box" style="display:none;background:rgba(20,20,22,0.85);border-color:rgba(255,255,255,0.05);">
                <div class="tf-user-avatar" style="background:#4b5563;color:#fff;border-color:#6b7280;">
                    <i class="fa-solid fa-user-secret"></i>
                </div>
                <div style="text-align:left;">
                    <div style="font-size:0.75rem;color:var(--gray-dark);text-transform:uppercase;font-weight:700;">Playing As</div>
                    <div style="font-size:1rem;font-weight:700;color:var(--white);">Guest Player</div>
                    <div style="font-size:0.65rem;color:#f59e0b;font-weight:600;">Scores will not be saved to leaderboards.</div>
                </div>
                <button onclick="openWelcomeModal()" class="btn btn-gold" style="padding: 4px 12px; font-size: 0.72rem; border-radius: 8px;"><i class="fa-solid fa-user-plus"></i> Register</button>
            </div>
        <?php endif; ?>
    </div>
</section>

<!-- ════════════════ MINI GAMES GRID ════════════════ -->
<section id="games-grid" class="tf-section">
    <div class="container">
        <div style="text-align:center;margin-bottom:40px;">
            <div class="section-label" style="justify-content:center;">FAN CHALLENGES</div>
            <h2 class="section-title" style="font-family:'Bebas Neue',sans-serif;font-size:3rem;color:var(--white);">CHOOSE YOUR <span>GAME</span></h2>
        </div>

        <div class="tf-grid">
            <?php foreach ($games as $game): ?>
                <?php
                // Get player best score
                $pb_score = '-';
                if ($fan_logged) {
                    $pb_stmt = $db->prepare("SELECT best_score FROM leaderboards WHERE game_id = ? AND user_id = ?");
                    $pb_stmt->execute([$game['id'], $fan_id]);
                    $res = $pb_stmt->fetchColumn();
                    if ($res !== false) {
                        $pb_score = $res . ($game['slug'] === 'reflex' ? ' ms' : '');
                    }
                }
                
                // Diff style
                $diff_slug = strtolower($game['difficulty']);
                $diff_class = "game-diff-medium";
                if ($diff_slug === 'easy') $diff_class = "game-diff-easy";
                elseif ($diff_slug === 'hard') $diff_class = "game-diff-hard";
                ?>
                <div class="game-card">
                    <div class="game-thumb" style="background-image: linear-gradient(0deg, rgba(14, 14, 16, 0.95), transparent), url('<?= BASE_URL ?>/<?= $game['thumbnail'] ?>');">
                        <span class="game-difficulty-badge <?= $diff_class ?>"><?= htmlspecialchars($game['difficulty']) ?></span>
                    </div>
                    <div class="game-card-content">
                        <h3 class="game-card-title"><?= htmlspecialchars($game['name']) ?></h3>
                        <p class="game-card-desc"><?= htmlspecialchars($game['description']) ?></p>
                        
                        <div class="game-meta-row">
                            <div>
                                <div class="game-score-lbl">Difficulty</div>
                                <div style="font-size:0.9rem;font-weight:600;color:var(--white);"><?= htmlspecialchars($game['difficulty']) ?></div>
                            </div>
                            <div style="text-align:right;">
                                <div class="game-score-lbl">Your Best</div>
                                <div class="game-score-val"><?= $pb_score ?></div>
                            </div>
                        </div>

                        <div class="game-card-btns">
                            <a href="<?= BASE_URL ?>/games/<?= $game['slug'] ?>.php" class="btn btn-gold" style="padding: 10px 0; text-align:center;"><i class="fa-solid fa-play"></i> Play</a>
                            <button onclick="switchTab('<?= $game['slug'] ?>')" class="btn btn-outline" style="padding: 10px 0;"><i class="fa-solid fa-ranking-star"></i> Rank</button>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- ════════════════ GLOBAL LEADERBOARDS ════════════════ -->
<section id="leaderboard-section" class="tf-section">
    <div class="container">
        <div style="text-align:center;margin-bottom:40px;">
            <div class="section-label" style="justify-content:center;">COMPETE WORLDWIDE</div>
            <h2 class="section-title" style="font-family:'Bebas Neue',sans-serif;font-size:3rem;color:var(--white);">GLOBAL <span>LEADERBOARDS</span></h2>
        </div>

        <div class="tf-leaderboard-tabs">
            <?php foreach ($games as $idx => $game): ?>
                <button class="tf-tab-btn <?= $idx === 0 ? 'active' : '' ?>" id="tab-btn-<?= $game['slug'] ?>" onclick="switchTab('<?= $game['slug'] ?>')">
                    <?= htmlspecialchars($game['name']) ?>
                </button>
            <?php endforeach; ?>
        </div>

        <div class="tf-lb-filters">
            <button class="tf-filter-btn active" id="flt-all" onclick="setFilter('all')">All Time</button>
            <button class="tf-filter-btn" id="flt-monthly" onclick="setFilter('monthly')">Monthly</button>
            <button class="tf-filter-btn" id="flt-weekly" onclick="setFilter('weekly')">Weekly</button>
            <button class="tf-filter-btn" id="flt-today" onclick="setFilter('today')">Today</button>
        </div>

        <div class="tf-lb-table-wrapper">
            <table class="tf-lb-table">
                <thead>
                    <tr>
                        <th class="tf-rank-col">Rank</th>
                        <th>Fan Player</th>
                        <th>Country</th>
                        <th style="text-align:right;">High Score</th>
                    </tr>
                </thead>
                <tbody id="leaderboard-body">
                    <!-- Loaded dynamically via AJAX -->
                    <tr>
                        <td colspan="4" style="text-align:center;padding:40px;color:var(--gray-dark);">Loading leaderboard data...</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div class="tf-lb-mobile-list" id="leaderboard-mobile-body" style="display: none;">
            <!-- Loaded dynamically via AJAX on mobile -->
        </div>
    </div>
</section>

<!-- ════════════════ ACHIEVEMENTS ════════════════ -->
<section class="tf-section">
    <div class="container">
        <div style="text-align:center;margin-bottom:40px;">
            <div class="section-label" style="justify-content:center;">CHAMPION REWARDS</div>
            <h2 class="section-title" style="font-family:'Bebas Neue',sans-serif;font-size:3rem;color:var(--white);">FAN <span>ACHIEVEMENTS</span></h2>
        </div>

        <div class="tf-ach-grid">
            <?php foreach ($achievements as $ach): ?>
                <?php 
                $is_unlocked = in_array($ach['id'], $unlocked_ids); 
                ?>
                <div class="ach-card <?= $is_unlocked ? 'unlocked' : 'locked' ?>">
                    <div class="ach-icon-container">
                        <i class="<?= htmlspecialchars($ach['icon']) ?>"></i>
                    </div>
                    <div class="ach-title"><?= htmlspecialchars($ach['title']) ?></div>
                    <div class="ach-desc"><?= htmlspecialchars($ach['description']) ?></div>
                    
                    <?php if (!$is_unlocked): ?>
                        <div style="font-size:0.62rem;color:var(--gray-dark);margin-top:10px;"><i class="fa-solid fa-lock"></i> Locked</div>
                    <?php else: ?>
                        <div style="font-size:0.62rem;color:var(--gold);margin-top:10px;"><i class="fa-solid fa-circle-check"></i> Unlocked</div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- ════════════════ FAN STATISTICS ════════════════ -->
<section class="tf-section" style="border-top: 1px solid rgba(245,197,66,0.05); border-bottom: 1px solid rgba(245,197,66,0.05);">
    <div class="container">
        <div class="tf-stats-bar">
            <div class="tf-stat-item">
                <div class="tf-stat-num" id="stat-fans"><?= number_format($total_fans) ?></div>
                <div class="tf-stat-lbl">Registered Fans</div>
            </div>
            <div class="tf-stat-item">
                <div class="tf-stat-num" id="stat-played"><?= number_format($total_games_played) ?></div>
                <div class="tf-stat-lbl">Games Played</div>
            </div>
            <div class="tf-stat-item">
                <div class="tf-stat-num" id="stat-high"><?= number_format($highest_score_ever) ?></div>
                <div class="tf-stat-lbl">Highest Score Ever</div>
            </div>
            <div class="tf-stat-item">
                <div class="tf-stat-num" id="stat-active"><?= number_format($daily_active) ?></div>
                <div class="tf-stat-lbl">Daily Active Fans</div>
            </div>
        </div>
    </div>
</section>

<!-- ════════════════ FIRST VISIT GAMER PROFILE / REGISTRATION MODAL ════════════════ -->
<div id="tf-auth-modal" class="tf-modal">
    <div class="tf-modal-card">
        <div class="tf-modal-header">
            <div class="tf-modal-title">Welcome to <span>Top Fans</span></div>
            <button onclick="closeWelcomeModal()" class="tf-modal-close"><i class="fa-solid fa-times text-lg"></i></button>
        </div>
        <div class="tf-modal-body" style="padding-top:0;">
            <p style="color:var(--gray-mid);font-size:0.82rem;margin-bottom:20px;line-height:1.5;">Create your Gamer Identity and compete with thousands of Total Gaming Esports fans worldwide.</p>
            
            <div id="auth-error-msg" style="display:none;background:rgba(239,68,68,0.1);color:#ef4444;border:1px solid rgba(239,68,68,0.2);padding:10px 14px;border-radius:8px;font-size:0.8rem;margin-bottom:20px;"></div>
            
            <form id="tf-auth-form" onsubmit="submitAuthForm(event)">
                <div class="tf-form-row">
                    <div class="tf-form-group">
                        <label class="tf-form-label">Display Name</label>
                        <input type="text" id="auth-display-name" class="tf-form-input" placeholder="e.g. Vivek" required minlength="2" maxlength="50">
                    </div>

                    <div class="tf-form-group">
                        <label class="tf-form-label">Gamer Tag</label>
                        <input type="text" id="auth-username" class="tf-form-input" placeholder="e.g. TG_Vivek" required minlength="3" maxlength="20" pattern="^[a-zA-Z0-9_]{3,20}$" title="Only letters, numbers, and underscores allowed. Max 20 characters.">
                    </div>
                </div>

                <div class="tf-form-row">
                    <div class="tf-form-group">
                        <label class="tf-form-label">Email (Optional)</label>
                        <input type="email" id="auth-email" class="tf-form-input" placeholder="e.g. user@domain.com">
                    </div>

                    <div class="tf-form-group">
                        <label class="tf-form-label">Country</label>
                        <select id="auth-country" class="tf-form-input tf-form-select">
                            <option value="India">🇮🇳 India</option>
                            <option value="Bangladesh">🇧🇩 Bangladesh</option>
                            <option value="Nepal">🇳🇵 Nepal</option>
                            <option value="Pakistan">🇵🇰 Pakistan</option>
                            <option value="Sri Lanka">🇱🇰 Sri Lanka</option>
                            <option value="United Arab Emirates">🇦🇪 UAE</option>
                            <option value="Singapore">🇸🇬 Singapore</option>
                            <option value="United States">🇺🇸 United States</option>
                        </select>
                    </div>
                </div>

                <div class="tf-form-group">
                    <label class="tf-form-label">Select Avatar Option</label>
                    <div class="tf-avatar-grid">
                        <?php foreach ($avatar_styles as $slug => $av): ?>
                            <div class="tf-avatar-option" id="av-<?= $slug ?>" style="background: <?= $av['bg'] ?>;" onclick="selectAvatar('<?= $slug ?>')" title="<?= $av['label'] ?>">
                                <i class="fa-solid <?= $av['icon'] ?>"></i>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <input type="hidden" id="auth-avatar" value="ninja">
                </div>

                <div class="tf-form-group" style="display:flex;align-items:center;gap:8px;margin-top:10px;margin-bottom:20px;">
                    <input type="checkbox" id="auth-remember" checked style="cursor:pointer;accent-color:var(--gold);">
                    <label for="auth-remember" style="font-size:0.75rem;color:var(--gray-mid);cursor:pointer;margin:0;user-select:none;">Remember this device</label>
                </div>

                <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-top:20px;">
                    <button type="button" onclick="closeWelcomeModal()" class="tf-modal-btn tf-modal-btn-outline"><i class="fa-solid fa-xmark"></i> Cancel</button>
                    <button type="submit" class="tf-modal-btn tf-modal-btn-gold"><i class="fa-solid fa-user-check"></i> Create Identity</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ════════════════ FAN PROFILE LOOKUP MODAL ════════════════ -->
<div id="tf-profile-modal" class="tf-modal">
    <div class="tf-modal-card" style="max-width: 530px;">
        <div class="tf-modal-header">
            <div class="tf-modal-title">Gamer <span>Profile Card</span></div>
            <button onclick="closeProfileModal()" class="tf-modal-close"><i class="fa-solid fa-times text-lg"></i></button>
        </div>
        <div class="tf-modal-body" id="profile-modal-body" style="padding-top:0;">
            <!-- Loaded dynamically via AJAX -->
        </div>
    </div>
</div>

<script>
// --- CLIENT-SIDE ENGINE CONTROLLERS ---
let currentTab = 'snake';
let currentFilter = 'all';

document.addEventListener('DOMContentLoaded', () => {
    // Check if session is active
    const isLoggedOnServer = <?= $fan_logged ? 'true' : 'false' ?>;
    
    if (!isLoggedOnServer) {
        // Attempt to auto restore session from local storage
        const savedProfile = localStorage.getItem('tg_fan_profile');
        if (savedProfile) {
            try {
                const profile = JSON.parse(savedProfile);
                if (profile.fan_uuid) {
                    restoreFanSession(profile.fan_uuid);
                    return;
                }
            } catch (e) {
                console.error("Failed to parse stored profile", e);
            }
        }
        
        // If not remember device and no guest session, open welcome modal
        const isGuestSession = sessionStorage.getItem('tg_guest_session');
        if (!isGuestSession) {
            openWelcomeModal();
        } else {
            // Show guest indicator in hero area
            const box = document.getElementById('guest-indicator-box');
            if (box) box.style.display = 'inline-flex';
        }
    }
    
    loadLeaderboard();
    selectAvatar('ninja');

    // Accessibility: ESC closes popups
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            const authModal = document.getElementById('tf-auth-modal');
            if (authModal && authModal.style.display === 'flex') {
                closeWelcomeModal();
            }
            const profileModal = document.getElementById('tf-profile-modal');
            if (profileModal && profileModal.style.display === 'flex') {
                closeProfileModal();
            }
        }
    });

    // Accessibility: Click outside closes popups
    const modals = document.querySelectorAll('.tf-modal');
    modals.forEach(modal => {
        modal.addEventListener('click', (e) => {
            if (e.target === modal) {
                if (modal.id === 'tf-auth-modal') {
                    closeWelcomeModal();
                } else if (modal.id === 'tf-profile-modal') {
                    closeProfileModal();
                }
            }
        });
    });

    // Accessibility: Focus Trap for Auth Modal
    const authModal = document.getElementById('tf-auth-modal');
    if (authModal) {
        authModal.addEventListener('keydown', function(e) {
            if (e.key === 'Tab') {
                const focusableElements = authModal.querySelectorAll('input:not([type="hidden"]), select, button');
                const activeElements = Array.from(focusableElements).filter(el => !el.disabled && el.offsetParent !== null);
                if (activeElements.length === 0) return;
                
                const firstElement = activeElements[0];
                const lastElement = activeElements[activeElements.length - 1];
                
                if (e.shiftKey) { // Shift + Tab
                    if (document.activeElement === firstElement) {
                        lastElement.focus();
                        e.preventDefault();
                    }
                } else { // Tab
                    if (document.activeElement === lastElement) {
                        firstElement.focus();
                        e.preventDefault();
                    }
                }
            }
        });
    }
});

// Restore session from local storage fan_uuid
function restoreFanSession(uuid) {
    fetch('<?= BASE_URL ?>/api/top_fans.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ action: 'restore_session', fan_uuid: uuid })
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            window.location.reload();
        } else {
            // UUID invalid, clear local storage and show welcome modal
            localStorage.removeItem('tg_fan_profile');
            openWelcomeModal();
        }
    })
    .catch(err => {
        console.error("Session restoration request failed", err);
        loadLeaderboard();
    });
}

// Modal controllers
function openWelcomeModal() {
    const modal = document.getElementById('tf-auth-modal');
    modal.style.display = 'flex';
    // Auto-focus first input
    const firstInput = document.getElementById('auth-display-name');
    if (firstInput) {
        setTimeout(() => firstInput.focus(), 100);
    }
}

function closeWelcomeModal() {
    document.getElementById('tf-auth-modal').style.display = 'none';
    sessionStorage.setItem('tg_guest_session', 'true');
    const box = document.getElementById('guest-indicator-box');
    if (box) box.style.display = 'inline-flex';
}

function openProfileModal() {
    document.getElementById('tf-profile-modal').style.display = 'flex';
}

function closeProfileModal() {
    document.getElementById('tf-profile-modal').style.display = 'none';
}

function selectAvatar(slug) {
    document.querySelectorAll('.tf-avatar-option').forEach(el => el.classList.remove('selected'));
    const target = document.getElementById(`av-${slug}`);
    if (target) {
        target.classList.add('selected');
        document.getElementById('auth-avatar').value = slug;
    }
}

function continueAsGuest() {
    sessionStorage.setItem('tg_guest_session', 'true');
    closeWelcomeModal();
    const box = document.getElementById('guest-indicator-box');
    if (box) box.style.display = 'inline-flex';
    loadLeaderboard();
}

// Submit Authentication (Register Gamer Profile)
function submitAuthForm(e) {
    e.preventDefault();
    const displayName = document.getElementById('auth-display-name').value;
    const username = document.getElementById('auth-username').value;
    const email = document.getElementById('auth-email').value;
    const country = document.getElementById('auth-country').value;
    const avatar = document.getElementById('auth-avatar').value;
    const remember = document.getElementById('auth-remember').checked;
    
    const errDiv = document.getElementById('auth-error-msg');
    errDiv.style.display = 'none';

    fetch('<?= BASE_URL ?>/api/top_fans.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ action: 'auth', display_name: displayName, username, email, country, avatar })
    })
    .then(r => r.json())
    .then(data => {
        if (data.success && data.user) {
            // Save to local storage if remember checked
            if (remember) {
                localStorage.setItem('tg_fan_profile', JSON.stringify(data.user));
            }
            window.location.reload();
        } else {
            errDiv.innerText = data.error || 'Registration failed.';
            errDiv.style.display = 'block';
        }
    })
    .catch(err => {
        errDiv.innerText = 'Network error. Please try again.';
        errDiv.style.display = 'block';
    });
}

function logoutFan() {
    fetch('<?= BASE_URL ?>/api/top_fans.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ action: 'logout' })
    })
    .then(r => r.json())
    .then(data => {
        localStorage.removeItem('tg_fan_profile');
        sessionStorage.removeItem('tg_guest_session');
        window.location.reload();
    });
}

// Leaderboard tabs toggles
function switchTab(slug) {
    currentTab = slug;
    document.querySelectorAll('.tf-tab-btn').forEach(btn => btn.classList.remove('active'));
    
    const btn = document.getElementById(`tab-btn-${slug}`);
    if (btn) btn.classList.add('active');
    
    const target = document.getElementById('leaderboard-section');
    if (target) {
        target.scrollIntoView({ behavior: 'smooth' });
    }
    loadLeaderboard();
}

function setFilter(filter) {
    currentFilter = filter;
    document.querySelectorAll('.tf-filter-btn').forEach(btn => btn.classList.remove('active'));
    document.getElementById(`flt-${filter}`).classList.add('active');
    loadLeaderboard();
}

// AJAX Leaderboard Loader
// AJAX Leaderboard Loader
function loadLeaderboard() {
    const tbody = document.getElementById('leaderboard-body');
    const mobList = document.getElementById('leaderboard-mobile-body');
    
    tbody.innerHTML = `<tr><td colspan="4" style="text-align:center;padding:40px;color:var(--gray-dark);"><i class="fa-solid fa-spinner fa-spin"></i> Fetching leaderboard rankings...</td></tr>`;
    if (mobList) {
        mobList.innerHTML = `<div style="text-align:center;padding:40px;color:var(--gray-mid);"><i class="fa-solid fa-spinner fa-spin"></i> Fetching leaderboard rankings...</div>`;
    }

    fetch('<?= BASE_URL ?>/api/top_fans.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ action: 'get_leaderboard', game_slug: currentTab, filter: currentFilter })
    })
    .then(r => r.json())
    .then(data => {
        if (data.success && data.leaderboard) {
            renderLeaderboardTable(data.leaderboard);
        } else {
            tbody.innerHTML = `<tr><td colspan="4" style="text-align:center;padding:30px;color:#ef4444;">Failed to load rankings.</td></tr>`;
            if (mobList) mobList.innerHTML = `<div style="color:#ef4444;text-align:center;padding:30px;">Failed to load rankings.</div>`;
        }
    })
    .catch(err => {
        tbody.innerHTML = `<tr><td colspan="4" style="text-align:center;padding:30px;color:#ef4444;">Network error loading rankings.</td></tr>`;
        if (mobList) mobList.innerHTML = `<div style="color:#ef4444;text-align:center;padding:30px;">Network error loading rankings.</div>`;
    });
}

const avStyles = <?= json_encode($avatar_styles) ?>;

function renderLeaderboardTable(rows) {
    const tbody = document.getElementById('leaderboard-body');
    const mobList = document.getElementById('leaderboard-mobile-body');
    
    if (rows.length === 0) {
        const emptyHtml = `<tr><td colspan="4" style="text-align:center;padding:40px;color:var(--gray-dark);">No high scores recorded in this timeframe yet. Be the first to play! 🎮</td></tr>`;
        tbody.innerHTML = emptyHtml;
        if (mobList) {
            mobList.innerHTML = `<div style="text-align:center;padding:40px;color:var(--gray-dark);">No high scores recorded in this timeframe yet. Be the first to play! 🎮</div>`;
        }
        return;
    }

    tbody.innerHTML = rows.map((row, idx) => {
        const rank = idx + 1;
        let rankClass = `tf-rank-${rank}`;
        if (rank > 3) rankClass = '';
        
        const av = avStyles[row.avatar] || avStyles['ninja'];
        const scoreFormatted = currentTab === 'reflex' ? `${row.best_score} ms` : parseInt(row.best_score).toLocaleString();

        return `
            <tr class="tf-lb-row" onclick="showProfile(${row.user_id})">
                <td class="tf-rank-col ${rankClass}">${rank}</td>
                <td>
                    <div class="tf-username-col">
                        <div style="width:28px;height:28px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:0.85rem;color:#fff;text-shadow:0 1px 2px rgba(0,0,0,0.3);background:${av.bg};">
                            <i class="fa-solid ${av.icon}"></i>
                        </div>
                        <span>${esc(row.username)}</span>
                        <span class="level-tag">Lvl ${row.level}</span>
                    </div>
                </td>
                <td><span class="tf-country-flag">${esc(row.country)}</span></td>
                <td style="text-align:right;font-weight:700;color:var(--white);">${scoreFormatted}</td>
            </tr>
        `;
    }).join('');

    if (mobList) {
        mobList.innerHTML = rows.map((row, idx) => {
            const rank = idx + 1;
            let rankClass = `tf-rank-${rank}`;
            if (rank > 3) rankClass = '';
            
            const av = avStyles[row.avatar] || avStyles['ninja'];
            const scoreFormatted = currentTab === 'reflex' ? `${row.best_score} ms` : parseInt(row.best_score).toLocaleString();

            return `
                <div class="tf-lb-mobile-card" onclick="showProfile(${row.user_id})">
                    <div class="tf-lb-mobile-left">
                        <div class="tf-lb-mobile-rank ${rankClass}">${rank}</div>
                        <div class="tf-lb-mobile-avatar" style="background:${av.bg};">
                            <i class="fa-solid ${av.icon}"></i>
                        </div>
                        <div class="tf-lb-mobile-info">
                            <div class="tf-lb-mobile-name">
                                <span>${esc(row.username)}</span>
                                <span class="level-tag">Lvl ${row.level}</span>
                            </div>
                            <div class="tf-lb-mobile-meta">
                                <span>${esc(row.country)}</span>
                            </div>
                        </div>
                    </div>
                    <div class="tf-lb-mobile-right">
                        <div class="tf-lb-mobile-score-lbl">Score</div>
                        <div class="tf-lb-mobile-score-val">${scoreFormatted}</div>
                    </div>
                </div>
            `;
        }).join('');
    }
}

// Fetch and open user profile
function showProfile(userId) {
    const body = document.getElementById('profile-modal-body');
    body.innerHTML = `<div style="text-align:center;padding:40px;color:var(--gray-mid);"><i class="fa-solid fa-spinner fa-spin fa-2x"></i><br><br>Retrieving fan achievements...</div>`;
    openProfileModal();

    fetch('<?= BASE_URL ?>/api/top_fans.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ action: 'get_profile', user_id: userId })
    })
    .then(r => r.json())
    .then(data => {
        if (data.success && data.profile) {
            renderProfileCard(data.profile);
        } else {
            body.innerHTML = `<div style="color:#ef4444;text-align:center;padding:20px;">Failed to retrieve player card.</div>`;
        }
    })
    .catch(err => {
        body.innerHTML = `<div style="color:#ef4444;text-align:center;padding:20px;">Connection error.</div>`;
    });
}

function renderProfileCard(prof) {
    const body = document.getElementById('profile-modal-body');
    const av = avStyles[prof.avatar] || avStyles['ninja'];

    const badges = prof.achievements.map(a => `
        <div class="prof-badge-item" title="${esc(a.description)}">
            <i class="${esc(a.icon)}" style="margin-right:6px;"></i> ${esc(a.title)}
        </div>
    `).join('');

    const timelineItems = prof.timeline.map(t => {
        return `
            <div class="timeline-item">
                <div class="timeline-icon">
                    <i class="${esc(t.icon)}"></i>
                </div>
                <div class="timeline-content">
                    <div style="font-size:0.8rem;font-weight:700;color:var(--white);">${esc(t.label)}</div>
                    <div style="font-size:0.72rem;color:var(--gray-mid);">${esc(t.detail)}</div>
                </div>
            </div>
        `;
    }).join('');

    body.innerHTML = `
        <div class="prof-header" style="background: linear-gradient(180deg, rgba(245,197,66,0.05), transparent); padding: 16px; border-radius: 12px; border: 1px solid rgba(245,197,66,0.1);">
            <div style="width:64px;height:64px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:1.8rem;color:#fff;text-shadow:0 1px 3px rgba(0,0,0,0.35);border:2px solid var(--gold);background:${av.bg};box-shadow: 0 0 10px rgba(245,197,66,0.2);">
                <i class="fa-solid ${av.icon}"></i>
            </div>
            <div>
                <h3 style="font-size:1.4rem;font-weight:800;color:var(--white);margin:0;line-height:1.2;">${esc(prof.display_name)}</h3>
                <div style="font-size:0.8rem;color:var(--gray-mid);font-weight:600;margin-top:2px;">@${esc(prof.username)} <span class="tf-country-flag">${esc(prof.country)}</span></div>
                <div style="font-size:0.65rem;color:var(--gold);font-weight:700;text-transform:uppercase;margin-top:4px;">Level ${prof.level} | 🪙 ${parseInt(prof.coins).toLocaleString()} Coins</div>
            </div>
        </div>

        <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;margin:20px 0;background:rgba(0,0,0,0.2);padding:14px;border-radius:12px;border:1px solid rgba(255,255,255,0.02);">
            <div>
                <div style="font-size:0.65rem;color:var(--gray-dark);text-transform:uppercase;letter-spacing:0.5px;">Favorite Game</div>
                <div style="font-size:0.85rem;font-weight:700;color:var(--white);">${esc(prof.favorite_game)}</div>
            </div>
            <div>
                <div style="font-size:0.65rem;color:var(--gray-dark);text-transform:uppercase;letter-spacing:0.5px;">Highest Score</div>
                <div style="font-size:0.85rem;font-weight:700;color:var(--gold);">${parseInt(prof.highest_score).toLocaleString()}</div>
            </div>
            <div>
                <div style="font-size:0.65rem;color:var(--gray-dark);text-transform:uppercase;letter-spacing:0.5px;margin-top:6px;">Total Matches</div>
                <div style="font-size:0.85rem;font-weight:700;color:var(--white);">${prof.total_matches}</div>
            </div>
            <div>
                <div style="font-size:0.65rem;color:var(--gray-dark);text-transform:uppercase;letter-spacing:0.5px;margin-top:6px;">Badges Unlocked</div>
                <div style="font-size:0.85rem;font-weight:700;color:var(--white);">${prof.achievements.length}</div>
            </div>
        </div>

        <div style="margin-bottom:20px;">
            <h4 style="font-family:'Bebas Neue',sans-serif;font-size:1.2rem;color:var(--gold);margin-bottom:10px;letter-spacing:0.5px;">🏆 Unlocked Badges</h4>
            <div class="prof-badge-grid">
                ${badges || '<div style="font-size:0.75rem;color:var(--gray-dark);grid-column:1/-1;">No badges unlocked yet.</div>'}
            </div>
        </div>

        <div>
            <h4 style="font-family:'Bebas Neue',sans-serif;font-size:1.2rem;color:var(--gold);margin-bottom:12px;letter-spacing:0.5px;">🔥 Recent Activity</h4>
            <div class="timeline-box" style="padding-left:6px;">
                ${timelineItems || '<div style="font-size:0.75rem;color:var(--gray-dark);padding:5px 0;">No recent activities logged.</div>'}
            </div>
        </div>
    `;
}

function esc(str) {
    if (!str) return '';
    return str.toString()
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
