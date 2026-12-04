<?php
// games/aim.php – Aim Challenge page
require_once __DIR__ . '/../config/site.php';
require_once __DIR__ . '/../config/database.php';

$page             = 'top-fans';
$page_title       = 'Aim Challenge – Total Gaming Esports';
$page_description = 'Test your FPS aiming skills in the browser. Click targets before they disappear, achieve high accuracy, and climb ranks.';

include __DIR__ . '/../includes/header.php';

$db = db();

// Fetch game info
$stmt = $db->prepare("SELECT * FROM games WHERE slug = 'aim' LIMIT 1");
$stmt->execute();
$game = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$game || $game['status'] !== 'Enabled') {
    header("Location: " . BASE_URL . "/top-fans.php");
    exit;
}

// Fetch player stats
$fan_logged = isset($_SESSION['fan_user_id']);
$fan_id = $_SESSION['fan_user_id'] ?? 0;
$high_score = 0;
$rank = '-';

if ($fan_logged) {
    $stmt = $db->prepare("SELECT best_score, rank FROM leaderboards WHERE game_id = ? AND user_id = ? LIMIT 1");
    $stmt->execute([$game['id'], $fan_id]);
    $lb = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($lb) {
        $high_score = $lb['best_score'];
        $rank = $lb['rank'];
    }
}
?>

<style>
.game-container {
    background: #0E0E10;
    padding: 60px 0 100px;
    min-height: calc(100vh - 250px);
}

.game-layout {
    display: grid;
    grid-template-columns: 1fr 340px;
    gap: 30px;
    max-width: 1100px;
    margin: 0 auto;
}

.game-area {
    background: rgba(20, 20, 22, 0.8);
    border: 1px solid var(--gold-border);
    border-radius: 24px;
    padding: 30px;
    display: flex;
    flex-direction: column;
    align-items: center;
    box-shadow: 0 15px 40px rgba(0,0,0,0.6);
}

.aim-arena {
    position: relative;
    width: 600px;
    height: 400px;
    background: #050507;
    border: 2px solid rgba(255,255,255,0.05);
    border-radius: 16px;
    overflow: hidden;
    cursor: crosshair;
    margin: 20px 0;
}

/* Dynamic Targets */
.aim-target {
    position: absolute;
    border-radius: 50%;
    transform: translate(-50%, -50%);
    display: flex;
    align-items: center;
    justify-content: center;
    user-select: none;
    animation: shrinkTarget 2s linear forwards;
}

.target-inner {
    border-radius: 50%;
    width: 60%;
    height: 60%;
}

.target-center {
    border-radius: 50%;
    width: 30%;
    height: 30%;
    background: #fff;
}

.target-normal {
    width: 50px;
    height: 50px;
    background: radial-gradient(circle, #ef4444 0%, #b30000 100%);
    border: 2px solid #ff9999;
}
.target-normal .target-inner { background: #b30000; }

.target-small {
    width: 30px;
    height: 30px;
    background: radial-gradient(circle, #33ccff 0%, #006699 100%);
    border: 1px solid #99ebff;
    animation-duration: 1.3s; /* shrinks faster */
}
.target-small .target-inner { background: #006699; }

.target-golden {
    width: 40px;
    height: 40px;
    background: radial-gradient(circle, #ffff66 0%, #ccaa00 100%);
    border: 2px solid #ffffcc;
    box-shadow: 0 0 10px #ffff33;
    animation-duration: 1.6s;
}
.target-golden .target-inner { background: #ccaa00; }

@keyframes shrinkTarget {
    0% { transform: translate(-50%, -50%) scale(1); }
    100% { transform: translate(-50%, -50%) scale(0); opacity: 0; }
}

.game-dashboard {
    background: rgba(20, 20, 22, 0.8);
    border: 1px solid rgba(255, 255, 255, 0.05);
    border-radius: 24px;
    padding: 24px;
    display: flex;
    flex-direction: column;
    gap: 20px;
    height: fit-content;
}

.game-header-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    width: 100%;
    margin-bottom: 20px;
}

.game-stat-card {
    background: rgba(0,0,0,0.3);
    border: 1px solid rgba(255,255,255,0.02);
    border-radius: 12px;
    padding: 12px 16px;
    text-align: center;
}

.game-stat-lbl {
    font-size: 0.65rem;
    color: var(--gray-dark);
    text-transform: uppercase;
    letter-spacing: 1px;
}

.game-stat-val {
    font-family: 'Bebas Neue', sans-serif;
    font-size: 1.8rem;
    color: var(--white);
    line-height: 1.1;
    margin-top: 4px;
}

.game-stat-val.highlight {
    color: var(--gold);
}

.settings-box {
    background: rgba(0, 0, 0, 0.2);
    padding: 16px;
    border-radius: 12px;
    border: 1px solid rgba(255,255,255,0.02);
}

.settings-label {
    font-size: 0.72rem;
    color: var(--gray-dark);
    text-transform: uppercase;
    font-weight: 700;
    margin-bottom: 8px;
    letter-spacing: 0.5px;
}

.settings-select {
    width: 100%;
    background: rgba(14, 14, 16, 0.8);
    border: 1px solid rgba(255, 255, 255, 0.08);
    border-radius: 8px;
    padding: 8px 12px;
    color: var(--white);
    font-size: 0.82rem;
    outline: none;
}

/* Modals */
.tf-modal {
    position: fixed;
    top: 0; left: 0; right: 0; bottom: 0;
    background: rgba(0, 0, 0, 0.85);
    backdrop-filter: blur(8px);
    z-index: 1000;
    display: none;
    align-items: center;
    justify-content: center;
    padding: 20px;
}

.tf-modal-card {
    background: rgba(20, 20, 22, 0.95);
    border: 1px solid var(--gold-border);
    border-radius: 24px;
    width: 100%;
    max-width: 450px;
    overflow: hidden;
    position: relative;
    box-shadow: 0 20px 50px rgba(0, 0, 0, 0.8), 0 0 30px rgba(245, 197, 66, 0.1);
    animation: zoomIn 0.3s ease;
    text-align: center;
}

/* Overlay screen */
.game-overlay {
    position: absolute;
    top: 0; left: 0; right: 0; bottom: 0;
    background: rgba(0, 0, 0, 0.85);
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    z-index: 10;
    padding: 20px;
    text-align: center;
}

.game-overlay-title {
    font-family: 'Bebas Neue', sans-serif;
    font-size: 3.5rem;
    color: var(--white);
    letter-spacing: 2px;
    margin-bottom: 10px;
}

@keyframes zoomIn {
    from { opacity: 0; transform: scale(0.9); }
    to { opacity: 1; transform: scale(1); }
}

/* ─── RESPONSIVE MOBILE REDESIGN OVERRIDES ─── */
@media (max-width: 768px) {
    .game-container {
        padding: 30px 0 60px;
    }
    .game-header-row {
        flex-direction: column;
        gap: 16px;
        text-align: center;
    }
    .game-header-row > div {
        width: 100% !important;
        text-align: center !important;
    }
    .game-header-row h1 {
        font-size: 2.2rem !important;
    }
    .game-layout {
        grid-template-columns: 1fr;
        gap: 20px;
        padding: 0 16px;
    }
    .game-area {
        padding: 20px;
        width: 100%;
    }
    .aim-arena {
        width: 100%;
        max-width: 100%;
        height: 280px;
    }
    .game-overlay-title {
        font-size: 2.2rem !important;
    }
    .game-dashboard {
        padding: 20px;
    }
    
    /* Hide floating chatbot on mobile games to prevent overlap */
    #tg-chatbot-launcher, #tg-chat-popup {
        display: none !important;
    }
}
</style>

<div class="game-container">
    <div class="container">
        <!-- Game Header -->
        <div class="game-header-row">
            <div>
                <a href="<?= BASE_URL ?>/top-fans" class="btn btn-outline" style="padding: 8px 16px; border-radius: 8px; font-size: 0.78rem;">
                    <i class="fa-solid fa-chevron-left"></i> Back to Hub
                </a>
            </div>
            <div style="text-align:center;">
                <h1 style="font-family:'Bebas Neue',sans-serif;font-size:2.8rem;color:var(--white);margin:0;letter-spacing:1px;">AIM <span>CHALLENGE</span></h1>
            </div>
            <div style="width: 100px;"></div>
        </div>

        <div class="game-layout">
            <!-- Active Game Arena -->
            <div class="game-area">
                <div class="aim-arena" id="arena" onclick="handleArenaMiss(event)">
                    <!-- Overlay Screens -->
                    <div id="screen-start" class="game-overlay">
                        <div class="game-overlay-title">AIM CHALLENGE</div>
                        <p style="color:var(--gray-mid);max-width:320px;font-size:0.85rem;margin-bottom:20px;">Click the targets before they shrink away. Aim precisely and build high scores.</p>
                        <button onclick="startGame()" class="btn btn-gold btn-lg"><i class="fa-solid fa-play"></i> Start Challenge</button>
                    </div>
                </div>
            </div>

            <!-- Game Dashboard Sidebar -->
            <div class="game-dashboard">
                <!-- Modes & Settings -->
                <div class="settings-box">
                    <div class="settings-label">Select Mode</div>
                    <select id="setting-mode" class="settings-select" onchange="changeMode()">
                        <option value="30">30 Seconds</option>
                        <option value="60">60 Seconds</option>
                        <option value="practice">Practice (Freeplay)</option>
                    </select>
                </div>

                <!-- Stats Dashboard -->
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
                    <div class="game-stat-card">
                        <div class="game-stat-lbl">Score</div>
                        <div class="game-stat-val highlight" id="stat-score">0</div>
                    </div>
                    <div class="game-stat-card">
                        <div class="game-stat-lbl">Time Left</div>
                        <div class="game-stat-val" id="stat-timer">30s</div>
                    </div>
                    <div class="game-stat-card">
                        <div class="game-stat-lbl">Accuracy</div>
                        <div class="game-stat-val highlight" id="stat-accuracy">100%</div>
                    </div>
                    <div class="game-stat-card">
                        <div class="game-stat-lbl">Hits / Clicks</div>
                        <div class="game-stat-val" id="stat-hits">0/0</div>
                    </div>
                </div>

                <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
                    <div class="game-stat-card">
                        <div class="game-stat-lbl">Personal Best</div>
                        <div class="game-stat-val" id="stat-pb"><?= $high_score ?></div>
                    </div>
                    <div class="game-stat-card">
                        <div class="game-stat-lbl">Rank</div>
                        <div class="game-stat-val highlight" id="stat-rank"><?= $rank ?></div>
                    </div>
                </div>

                <div style="border-top:1px solid rgba(255,255,255,0.05);padding-top:20px;">
                    <div class="game-stat-lbl" style="margin-bottom:12px;">Target Legend</div>
                    <ul style="font-size:0.78rem;color:var(--gray-mid);padding-left:16px;line-height:1.6;margin:0;">
                        <li>🔴 **Normal**: size 50px (10 pts)</li>
                        <li>🔵 **Small**: size 30px (20 pts)</li>
                        <li>🟡 **Golden**: size 40px (50 pts)</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Game Over / Score Submission Modal -->
<div id="gameover-modal" class="tf-modal">
    <div class="tf-modal-card" style="padding:40px 30px;">
        <i class="fa-solid fa-crosshairs" style="font-size:4rem;color:var(--gold);margin-bottom:16px;"></i>
        <div class="game-overlay-title" style="font-size:3rem;margin:0;">CHALLENGE COMPLETE</div>
        
        <div style="font-size:1.1rem;color:var(--white);margin-top:16px;">Final Score: <span id="modal-final-score" style="color:var(--gold);font-weight:800;font-size:1.5rem;">0</span></div>
        <div style="font-size:0.9rem;color:var(--gray-mid);margin-top:4px;">Accuracy: <span id="modal-final-accuracy" style="font-weight:700;color:var(--white);">100%</span></div>
        <div id="modal-pb-msg" style="display:none;color:#22c55e;font-weight:600;font-size:0.85rem;margin-top:4px;"><i class="fa-solid fa-circle-check"></i> New Personal Best!</div>

        <div id="gamification-rewards-row" style="display:none;background:rgba(245,197,66,0.05);border:1px solid rgba(245,197,66,0.1);padding:12px;border-radius:10px;margin-top:14px;color:var(--white);font-size:0.8rem;text-align:center;"></div>
        <div id="guest-leaderboard-notice" style="display:none;background:rgba(255,255,255,0.02);border:1px dashed rgba(255,255,255,0.1);padding:14px;border-radius:10px;margin-top:14px;font-size:0.78rem;color:var(--gray-mid);text-align:center;">
            Want your score on the leaderboard?<br>
            <button onclick="openGameAuthModal({ game_slug: 'aim', score: score, accuracy: (totalClicks > 0 ? Math.round((hits / totalClicks) * 100) : 100) })" class="btn btn-gold btn-sm" style="margin-top:8px;padding:4px 12px;font-size:0.7rem;border-radius:6px;"><i class="fa-solid fa-user-plus"></i> Create Profile</button>
        </div>

        <!-- Newly Unlocked Achievements -->
        <div id="achievement-unlocked-section" style="display:none;background:rgba(245,197,66,0.05);border:1px solid rgba(245,197,66,0.15);padding:16px;border-radius:12px;margin:24px 0 10px;text-align:left;">
            <div class="game-stat-lbl" style="color:var(--gold);margin-bottom:10px;"><i class="fa-solid fa-trophy"></i> Achievement Unlocked!</div>
            <div id="achievement-list-box" style="display:flex;flex-direction:column;gap:8px;"></div>
        </div>

        <div style="display:flex;gap:12px;margin-top:30px;justify-content:center;">
            <button onclick="restartGame()" class="btn btn-gold btn-lg"><i class="fa-solid fa-rotate-right"></i> Play Again</button>
            <a href="<?= BASE_URL ?>/top-fans" class="btn btn-outline btn-lg">Hub Menu</a>
        </div>
    </div>
</div>

<script>
// --- AIM CHALLENGE ENGINE ---
const arena = document.getElementById('arena');

let score = 0;
let hits = 0;
let totalClicks = 0;
let timeLeft = 30; // seconds

let gameTimer = null;
let spawnTimer = null;
let isStarted = false;
let gameMode = '30'; // 30, 60, practice

function changeMode() {
    gameMode = document.getElementById('setting-mode').value;
    if (gameMode === 'practice') {
        document.getElementById('stat-timer').innerText = '∞';
        timeLeft = 99999;
    } else {
        timeLeft = parseInt(gameMode);
        document.getElementById('stat-timer').innerText = `${timeLeft}s`;
    }
}

function startGame() {
    document.getElementById('screen-start').style.display = 'none';
    
    // Clear arena
    document.querySelectorAll('.aim-target').forEach(el => el.remove());
    
    score = 0;
    hits = 0;
    totalClicks = 0;
    
    if (gameMode === 'practice') {
        timeLeft = 99999;
        document.getElementById('stat-timer').innerText = '∞';
    } else {
        timeLeft = parseInt(gameMode);
        document.getElementById('stat-timer').innerText = `${timeLeft}s`;
    }
    
    updateStats();
    isStarted = true;
    
    // Spawns
    spawnTarget();
    spawnTimer = setInterval(spawnTarget, 750);
    
    // Countdown
    clearInterval(gameTimer);
    if (gameMode !== 'practice') {
        gameTimer = setInterval(() => {
            timeLeft--;
            document.getElementById('stat-timer').innerText = `${timeLeft}s`;
            if (timeLeft <= 0) {
                gameOver();
            }
        }, 1000);
    }
}

function spawnTarget() {
    if (!isStarted) return;
    
    // Random target type: Normal (75%), Small (18%), Golden (7%)
    const rand = Math.random();
    let type = 'normal';
    let pts = 10;
    let typeClass = 'target-normal';
    
    if (rand < 0.07) {
        type = 'golden';
        pts = 50;
        typeClass = 'target-golden';
    } else if (rand < 0.25) {
        type = 'small';
        pts = 20;
        typeClass = 'target-small';
    }
    
    const target = document.createElement('div');
    target.className = `aim-target ${typeClass}`;
    
    // Positioning (keep inside container padding)
    const margin = 40;
    const x = Math.floor(Math.random() * (arena.clientWidth - margin * 2)) + margin;
    const y = Math.floor(Math.random() * (arena.clientHeight - margin * 2)) + margin;
    
    target.style.left = `${x}px`;
    target.style.top = `${y}px`;
    
    target.innerHTML = `<div class="target-inner"><div class="target-center"></div></div>`;
    
    // Click event
    target.addEventListener('mousedown', (e) => {
        e.stopPropagation(); // stop triggering arena miss click
        if (!isStarted) return;
        
        hits++;
        totalClicks++;
        score += pts;
        
        updateStats();
        target.remove();
    });
    
    // Remove if animation finishes (shrinks)
    target.addEventListener('animationend', () => {
        target.remove();
    });
    
    arena.appendChild(target);
}

function handleArenaMiss(e) {
    if (!isStarted) return;
    totalClicks++;
    updateStats();
}

function updateStats() {
    const accuracy = totalClicks > 0 ? Math.round((hits / totalClicks) * 100) : 100;
    
    document.getElementById('stat-score').innerText = score;
    document.getElementById('stat-accuracy').innerText = `${accuracy}%`;
    document.getElementById('stat-hits').innerText = `${hits}/${totalClicks}`;
}

function gameOver() {
    isStarted = false;
    clearInterval(gameTimer);
    clearInterval(spawnTimer);
    
    document.querySelectorAll('.aim-target').forEach(el => el.remove());
    
    const finalAccuracy = totalClicks > 0 ? Math.round((hits / totalClicks) * 100) : 100;
    
    document.getElementById('modal-final-score').innerText = score;
    document.getElementById('modal-final-accuracy').innerText = `${finalAccuracy}%`;
    document.getElementById('modal-pb-msg').style.display = 'none';
    document.getElementById('achievement-unlocked-section').style.display = 'none';
    
    if (gameMode !== 'practice') {
        submitScoreAction({
            game_slug: 'aim',
            score: score,
            accuracy: finalAccuracy
        });
    }

    document.getElementById('gameover-modal').style.display = 'flex';
}

function restartGame() {
    document.getElementById('gameover-modal').style.display = 'none';
    startGame();
}
</script>

<?php include __DIR__ . '/auth_modal.php'; ?>
<?php include __DIR__ . '/../includes/footer.php'; ?>
