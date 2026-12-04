<?php
// games/snake.php – Snake game page
require_once __DIR__ . '/../config/site.php';
require_once __DIR__ . '/../config/database.php';

$page             = 'top-fans';
$page_title       = 'Snake Challenge – Total Gaming Esports';
$page_description = 'Play classic Snake game with Total Gaming styling. Eat golden food, grab power-ups, and top the global leaderboard.';

include __DIR__ . '/../includes/header.php';

$db = db();

// Fetch game info
$stmt = $db->prepare("SELECT * FROM games WHERE slug = 'snake' LIMIT 1");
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

.game-screen-wrapper {
    position: relative;
    width: 480px;
    height: 480px;
    background: #08080a;
    border: 2px solid rgba(255,255,255,0.05);
    border-radius: 12px;
    overflow: hidden;
}

#gameCanvas {
    background: #050507;
    display: block;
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

.btn-group-game {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 12px;
}

.power-up-row {
    display: flex;
    align-items: center;
    gap: 12px;
    font-size: 0.78rem;
    color: var(--gray-mid);
    padding: 8px 12px;
    background: rgba(255,255,255,0.02);
    border-radius: 8px;
    border: 1px solid rgba(255,255,255,0.03);
}

.power-up-icon {
    width: 24px;
    height: 24px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 0.72rem;
    color: #000;
}

.pi-shield { background: #33ccff; }
.pi-slow { background: #f59e0b; }
.pi-double { background: #cc66ff; }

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

.game-overlay-title.gameover {
    color: #ef4444;
}

.game-overlay-subtitle {
    color: var(--gold);
    font-weight: 700;
    margin-bottom: 24px;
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

@keyframes zoomIn {
    from { opacity: 0; transform: scale(0.9); }
    to { opacity: 1; transform: scale(1); }
}

/* ─── RESPONSIVE MOBILE REDESIGN OVERRIDES ─── */
@media (max-width: 768px) {
    .game-container {
        padding: calc(30px + env(safe-area-inset-top)) env(safe-area-inset-right) calc(60px + env(safe-area-inset-bottom)) env(safe-area-inset-left) !important;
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
    .game-screen-wrapper {
        width: 100%;
        max-width: min(400px, calc(100vh - 270px), calc(100dvh - 270px)) !important;
        height: auto !important;
        aspect-ratio: 1 !important;
        margin: 0 auto !important;
    }
    #gameCanvas {
        width: 100%;
        height: auto;
    }
    .mobile-dpad {
        display: flex;
    }
    .game-dashboard {
        padding: 20px;
    }
    
    /* Hide floating chatbot on mobile games to prevent overlap */
    #tg-chatbot-launcher, #tg-chat-popup {
        display: none !important;
    }
}

.mobile-dpad {
    display: none;
    flex-direction: column;
    align-items: center;
    gap: 8px;
    margin-top: 20px;
    user-select: none;
}
.dpad-btn {
    width: 60px;
    height: 60px;
    border-radius: 50%;
    background: rgba(245, 197, 66, 0.15);
    border: 2px solid var(--gold);
    color: var(--gold);
    font-size: 1.8rem;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    touch-action: manipulation;
    transition: background 0.15s, transform 0.1s;
}
.dpad-btn:active {
    background: var(--gold);
    color: #000;
    transform: scale(0.92);
}
.dpad-middle-row {
    display: flex;
    align-items: center;
    gap: 32px;
}
.dpad-center {
    width: 60px;
    height: 60px;
}
</style>

<div class="game-container">
    <div class="container">
        <!-- Game Header Navigation -->
        <div class="game-header-row">
            <div>
                <a href="<?= BASE_URL ?>/top-fans" class="btn btn-outline" style="padding: 8px 16px; border-radius: 8px; font-size: 0.78rem;">
                    <i class="fa-solid fa-chevron-left"></i> Back to Hub
                </a>
            </div>
            <div style="text-align:center;">
                <h1 style="font-family:'Bebas Neue',sans-serif;font-size:2.8rem;color:var(--white);margin:0;letter-spacing:1px;">SNAKE <span>CHALLENGE</span></h1>
            </div>
            <div style="width: 100px;"></div>
        </div>

        <div class="game-layout">
            <!-- Active Game Board -->
            <div class="game-area">
                <div class="game-screen-wrapper">
                    <canvas id="gameCanvas" width="480" height="480"></canvas>
                    
                    <!-- Overlay Screens -->
                    <div id="screen-start" class="game-overlay">
                        <div class="game-overlay-title">SNAKE GAME</div>
                        <p style="color:var(--gray-mid);max-width:320px;font-size:0.85rem;margin-bottom:20px;">Grow as long as possible. Avoid walls and your own tail. Grab powerups to boost your score.</p>
                        <button onclick="startGame()" class="btn btn-gold btn-lg"><i class="fa-solid fa-play"></i> Start Match</button>
                    </div>

                    <div id="screen-paused" class="game-overlay" style="display:none;">
                        <div class="game-overlay-title">MATCH PAUSED</div>
                        <button onclick="resumeGame()" class="btn btn-gold btn-lg" style="margin-bottom:12px;"><i class="fa-solid fa-play"></i> Resume</button>
                        <button onclick="exitGame()" class="btn btn-outline btn-lg">Exit Match</button>
                    </div>
                </div>

                <!-- On-Screen D-pad for mobile -->
                <div class="mobile-dpad" id="mobile-dpad">
                    <button class="dpad-btn dpad-up" onclick="handleDpadClick('up')"><i class="fa-solid fa-caret-up"></i></button>
                    <div class="dpad-middle-row">
                        <button class="dpad-btn dpad-left" onclick="handleDpadClick('left')"><i class="fa-solid fa-caret-left"></i></button>
                        <div class="dpad-center"></div>
                        <button class="dpad-btn dpad-right" onclick="handleDpadClick('right')"><i class="fa-solid fa-caret-right"></i></button>
                    </div>
                    <button class="dpad-btn dpad-down" onclick="handleDpadClick('down')"><i class="fa-solid fa-caret-down"></i></button>
                </div>
            </div>

            <!-- Game Dashboard Sidebar -->
            <div class="game-dashboard">
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
                    <div class="game-stat-card">
                        <div class="game-stat-lbl">Score</div>
                        <div class="game-stat-val highlight" id="stat-score">0</div>
                    </div>
                    <div class="game-stat-card">
                        <div class="game-stat-lbl">Length</div>
                        <div class="game-stat-val" id="stat-length">3</div>
                    </div>
                    <div class="game-stat-card">
                        <div class="game-stat-lbl">Personal Best</div>
                        <div class="game-stat-val" id="stat-pb"><?= $high_score ?></div>
                    </div>
                    <div class="game-stat-card">
                        <div class="game-stat-lbl">Leaderboard Rank</div>
                        <div class="game-stat-val highlight" id="stat-rank"><?= $rank ?></div>
                    </div>
                </div>

                <!-- Game Active Buffs -->
                <div style="background:rgba(0,0,0,0.2);padding:16px;border-radius:12px;border:1px solid rgba(255,255,255,0.02);" id="active-buffs-box">
                    <div class="game-stat-lbl" style="margin-bottom:8px;">Active Buffs</div>
                    <div id="buff-active-list" style="font-size:0.75rem;color:var(--gray-dark);text-align:center;padding:6px 0;">No active buffs.</div>
                </div>

                <div class="btn-group-game">
                    <button id="btn-pause" onclick="pauseGame()" class="btn btn-gold" disabled><i class="fa-solid fa-pause"></i> Pause</button>
                    <button onclick="resetGame()" class="btn btn-outline"><i class="fa-solid fa-rotate-right"></i> Reset</button>
                </div>

                <!-- Instructions -->
                <div style="border-top:1px solid rgba(255,255,255,0.05);padding-top:20px;">
                    <div class="game-stat-lbl" style="margin-bottom:12px;">How to Play</div>
                    <ul style="font-size:0.78rem;color:var(--gray-mid);padding-left:16px;line-height:1.6;margin:0;">
                        <li>Use **Arrow Keys** or **WASD** to control.</li>
                        <li>Normal Food (Yellow) = **10 pts**.</li>
                        <li>Golden Food (Sparkling) = **50 pts**.</li>
                    </ul>
                </div>

                <!-- Powerups Legend -->
                <div>
                    <div class="game-stat-lbl" style="margin-bottom:12px;">Power-ups</div>
                    <div style="display:flex;flex-direction:column;gap:8px;">
                        <div class="power-up-row">
                            <span class="power-up-icon pi-shield"><i class="fa-solid fa-shield-halved"></i></span>
                            <span>**Shield**: Survives 1 wall or tail crash</span>
                        </div>
                        <div class="power-up-row">
                            <span class="power-up-icon pi-slow"><i class="fa-solid fa-clock"></i></span>
                            <span>**Slow-Mo**: Reduces speed for 5 seconds</span>
                        </div>
                        <div class="power-up-row">
                            <span class="power-up-icon pi-double"><i class="fa-solid fa-xmark"></i></span>
                            <span>**Double Score**: Double points for 8 seconds</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Game Over / Score Submission Modal -->
<div id="gameover-modal" class="tf-modal">
    <div class="tf-modal-card" style="padding:40px 30px;">
        <i class="fa-solid fa-circle-exclamation" style="font-size:4rem;color:#ef4444;margin-bottom:16px;"></i>
        <div class="game-overlay-title gameover" style="font-size:3rem;margin:0;">GAME OVER</div>
        
        <div style="font-size:1.1rem;color:var(--white);margin-top:16px;">Final Score: <span id="modal-final-score" style="color:var(--gold);font-weight:800;font-size:1.5rem;">0</span></div>
        <div id="modal-pb-msg" style="display:none;color:#22c55e;font-weight:600;font-size:0.85rem;margin-top:4px;"><i class="fa-solid fa-circle-check"></i> New Personal Best!</div>

        <div id="gamification-rewards-row" style="display:none;background:rgba(245,197,66,0.05);border:1px solid rgba(245,197,66,0.1);padding:12px;border-radius:10px;margin-top:14px;color:var(--white);font-size:0.8rem;text-align:center;"></div>
        <div id="guest-leaderboard-notice" style="display:none;background:rgba(255,255,255,0.02);border:1px dashed rgba(255,255,255,0.1);padding:14px;border-radius:10px;margin-top:14px;font-size:0.78rem;color:var(--gray-mid);text-align:center;">
            Want your score on the leaderboard?<br>
            <button onclick="openGameAuthModal({ game_slug: 'snake', score: score })" class="btn btn-gold btn-sm" style="margin-top:8px;padding:4px 12px;font-size:0.7rem;border-radius:6px;"><i class="fa-solid fa-user-plus"></i> Create Profile</button>
        </div>

        <!-- Newly Unlocked Achievements -->
        <div id="achievement-unlocked-section" style="display:none;background:rgba(245,197,66,0.05);border:1px solid rgba(245,197,66,0.15);padding:16px;border-radius:12px;margin:24px 0 10px;text-align:left;">
            <div class="game-stat-lbl" style="color:var(--gold);margin-bottom:10px;"><i class="fa-solid fa-trophy"></i> Achievement Unlocked!</div>
            <div id="achievement-list-box" style="display:flex;flex-direction:column;gap:8px;"></div>
        </div>

        <div style="display:flex;gap:12px;margin-top:30px;justify-content:center;">
            <button onclick="restartGameFromModal()" class="btn btn-gold btn-lg"><i class="fa-solid fa-rotate-right"></i> Play Again</button>
            <a href="<?= BASE_URL ?>/top-fans" class="btn btn-outline btn-lg">Hub Menu</a>
        </div>
    </div>
</div>

<script>
// --- SNAKE GAME ENGINE ---
const canvas = document.getElementById('gameCanvas');
const ctx = canvas.getContext('2d');

const grid = 20;
let score = 0;
let snake = [];
let dir = 'right';
let nextDir = 'right';
let food = null;
let goldenFood = null;
let powerup = null; // type, x, y

let gameInterval = null;
let gameSpeed = 100; // ms
let isPaused = false;
let isStarted = false;

// Active Buff Timers
let activeBuffs = {
    shield: 0, // timer
    slow: 0,
    double: 0
};

// Start Match
function startGame() {
    document.getElementById('screen-start').style.display = 'none';
    document.getElementById('btn-pause').disabled = false;
    
    // Init state
    score = 0;
    dir = 'right';
    nextDir = 'right';
    snake = [
        { x: 160, y: 160 },
        { x: 140, y: 160 },
        { x: 120, y: 160 }
    ];
    activeBuffs = { shield: 0, slow: 0, double: 0 };
    
    spawnFood();
    spawnPowerup();
    
    isStarted = true;
    isPaused = false;
    
    // Disable document scrolling and pull-to-refresh
    document.body.style.overflow = 'hidden';
    document.body.style.overscrollBehavior = 'none';
    document.documentElement.style.overflow = 'hidden';
    document.documentElement.style.overscrollBehavior = 'none';
    
    clearInterval(gameInterval);
    gameInterval = setInterval(gameLoop, gameSpeed);
    
    document.addEventListener('keydown', handleKeypress);
}

function gameLoop() {
    if (isPaused || !isStarted) return;
    
    // Update active buffs countdowns
    updateBuffs();
    
    // Move snake
    dir = nextDir;
    let headX = snake[0].x;
    let headY = snake[0].y;
    
    if (dir === 'right') headX += grid;
    else if (dir === 'left') headX -= grid;
    else if (dir === 'up') headY -= grid;
    else if (dir === 'down') headY += grid;
    
    // Wall Collision
    if (headX < 0 || headX >= canvas.width || headY < 0 || headY >= canvas.height) {
        if (activeBuffs.shield > 0) {
            // Absorb crash
            activeBuffs.shield = 0;
            playSound('shield-break');
            // Bounce back one grid step to prevent getting stuck
            if (dir === 'right') headX -= grid;
            else if (dir === 'left') headX += grid;
            else if (dir === 'up') headY += grid;
            else if (dir === 'down') headY -= grid;
        } else {
            gameOver();
            return;
        }
    }
    
    // Tail Collision
    for (let i = 0; i < snake.length; i++) {
        if (snake[i].x === headX && snake[i].y === headY) {
            if (activeBuffs.shield > 0) {
                // Absorb tail crash
                activeBuffs.shield = 0;
                playSound('shield-break');
                // Alter head slightly or skip
                return;
            } else {
                gameOver();
                return;
            }
        }
    }
    
    const newHead = { x: headX, y: headY };
    snake.unshift(newHead);
    
    // Eat Food
    let eaten = false;
    if (headX === food.x && headY === food.y) {
        let pts = 10;
        if (activeBuffs.double > 0) pts *= 2;
        score += pts;
        eaten = true;
        spawnFood();
    } else if (goldenFood && headX === goldenFood.x && headY === goldenFood.y) {
        let pts = 50;
        if (activeBuffs.double > 0) pts *= 2;
        score += pts;
        eaten = true;
        goldenFood = null;
    }
    
    // Eat Powerup
    if (powerup && headX === powerup.x && headY === powerup.y) {
        applyPowerup(powerup.type);
        powerup = null;
        setTimeout(spawnPowerup, 12000); // respawn after 12s
    }
    
    if (!eaten) {
        snake.pop();
    }
    
    // Stats update
    document.getElementById('stat-score').innerText = score;
    document.getElementById('stat-length').innerText = snake.length;
    
    draw();
}

function handleKeypress(e) {
    if (!isStarted || isPaused) return;
    
    const k = e.key;
    if ((k === 'ArrowUp' || k.toLowerCase() === 'w') && dir !== 'down') nextDir = 'up';
    else if ((k === 'ArrowDown' || k.toLowerCase() === 's') && dir !== 'up') nextDir = 'down';
    else if ((k === 'ArrowLeft' || k.toLowerCase() === 'a') && dir !== 'right') nextDir = 'left';
    else if ((k === 'ArrowRight' || k.toLowerCase() === 'd') && dir !== 'left') nextDir = 'right';
    
    if (['ArrowUp', 'ArrowDown', 'ArrowLeft', 'ArrowRight', ' '].indexOf(k) > -1) {
        e.preventDefault(); // stop browser scroll
    }
}

// Draw Canvas elements
function draw() {
    // Clear canvas
    ctx.fillStyle = '#050507';
    ctx.fillRect(0, 0, canvas.width, canvas.height);
    
    // Draw Grid Lines (subtle)
    ctx.strokeStyle = 'rgba(255, 255, 255, 0.015)';
    for (let x = 0; x < canvas.width; x += grid) {
        ctx.beginPath();
        ctx.moveTo(x, 0);
        ctx.lineTo(x, canvas.height);
        ctx.stroke();
    }
    for (let y = 0; y < canvas.height; y += grid) {
        ctx.beginPath();
        ctx.moveTo(0, y);
        ctx.lineTo(canvas.width, y);
        ctx.stroke();
    }
    
    // Draw Snake
    snake.forEach((part, idx) => {
        const isHead = idx === 0;
        if (isHead) {
            ctx.fillStyle = '#F5C542'; // Gold head
            ctx.fillRect(part.x, part.y, grid, grid);
            
            // Draw eyes
            ctx.fillStyle = '#000';
            ctx.fillRect(part.x + 4, part.y + 4, 3, 3);
            ctx.fillRect(part.x + 12, part.y + 4, 3, 3);
        } else {
            // Shield active glows body light blue, double score purple, else dark grey/gold body
            if (activeBuffs.shield > 0) {
                ctx.fillStyle = 'rgba(51, 204, 255, 0.8)';
            } else if (activeBuffs.double > 0) {
                ctx.fillStyle = 'rgba(204, 102, 255, 0.8)';
            } else {
                ctx.fillStyle = 'rgba(245, 197, 66, 0.35)';
            }
            ctx.fillRect(part.x + 1, part.y + 1, grid - 2, grid - 2);
        }
    });
    
    // Draw Food
    ctx.fillStyle = '#f59e0b'; // Amber normal food
    ctx.beginPath();
    ctx.arc(food.x + grid/2, food.y + grid/2, 6, 0, Math.PI * 2);
    ctx.fill();
    
    // Draw Golden Food
    if (goldenFood) {
        // Sparkling yellow/gold food
        ctx.fillStyle = '#ffff33';
        ctx.shadowColor = '#ffff33';
        ctx.shadowBlur = 10;
        ctx.beginPath();
        ctx.arc(goldenFood.x + grid/2, goldenFood.y + grid/2, 7, 0, Math.PI * 2);
        ctx.fill();
        ctx.shadowBlur = 0; // reset
    }
    
    // Draw Powerup
    if (powerup) {
        if (powerup.type === 'shield') ctx.fillStyle = '#33ccff';
        else if (powerup.type === 'slow') ctx.fillStyle = '#f59e0b';
        else if (powerup.type === 'double') ctx.fillStyle = '#cc66ff';
        
        ctx.fillRect(powerup.x + 3, powerup.y + 3, grid - 6, grid - 6);
    }
}

function spawnFood() {
    food = {
        x: Math.floor(Math.random() * (canvas.width / grid)) * grid,
        y: Math.floor(Math.random() * (canvas.height / grid)) * grid
    };
    
    // Make sure food is not on snake body
    for (let part of snake) {
        if (part.x === food.x && part.y === food.y) {
            spawnFood();
            return;
        }
    }
    
    // 15% chance to spawn golden food alongside
    if (Math.random() < 0.15 && !goldenFood) {
        spawnGoldenFood();
    }
}

function spawnGoldenFood() {
    goldenFood = {
        x: Math.floor(Math.random() * (canvas.width / grid)) * grid,
        y: Math.floor(Math.random() * (canvas.height / grid)) * grid
    };
    
    // Make sure not overlapping snake or normal food
    if (goldenFood.x === food.x && goldenFood.y === food.y) {
        goldenFood = null;
        return;
    }
    for (let part of snake) {
        if (part.x === goldenFood.x && part.y === goldenFood.y) {
            goldenFood = null;
            return;
        }
    }
    
    // Golden food disappears after 6 seconds if not eaten
    setTimeout(() => {
        goldenFood = null;
    }, 6000);
}

function spawnPowerup() {
    if (!isStarted || isPaused) return;
    
    const types = ['shield', 'slow', 'double'];
    const chosen = types[Math.floor(Math.random() * types.length)];
    
    powerup = {
        type: chosen,
        x: Math.floor(Math.random() * (canvas.width / grid)) * grid,
        y: Math.floor(Math.random() * (canvas.height / grid)) * grid
    };
    
    // Ensure no body overlap
    for (let part of snake) {
        if (part.x === powerup.x && part.y === powerup.y) {
            powerup = null;
            return;
        }
    }
}

function applyPowerup(type) {
    if (type === 'shield') {
        activeBuffs.shield = 10000; // Shield has no timer, but we keep active flag
    } else if (type === 'slow') {
        activeBuffs.slow = 5000; // 5s slow mo
        adjustSpeed(160);
    } else if (type === 'double') {
        activeBuffs.double = 8000; // 8s double score
    }
    
    renderBuffsUI();
}

function adjustSpeed(newSpeed) {
    clearInterval(gameInterval);
    gameInterval = setInterval(gameLoop, newSpeed);
}

function updateBuffs() {
    // Tick down buffs
    if (activeBuffs.slow > 0) {
        activeBuffs.slow -= gameSpeed;
        if (activeBuffs.slow <= 0) {
            activeBuffs.slow = 0;
            adjustSpeed(gameSpeed); // revert speed
        }
    }
    
    if (activeBuffs.double > 0) {
        activeBuffs.double -= gameSpeed;
        if (activeBuffs.double <= 0) activeBuffs.double = 0;
    }
    
    renderBuffsUI();
}

function renderBuffsUI() {
    const box = document.getElementById('buff-active-list');
    let html = '';
    
    if (activeBuffs.shield > 0) {
        html += `<span class="power-up-row" style="margin-top:6px;"><span class="power-up-icon pi-shield"><i class="fa-solid fa-shield-halved"></i></span> Shield Active</span>`;
    }
    if (activeBuffs.slow > 0) {
        const sec = Math.ceil(activeBuffs.slow / 1000);
        html += `<span class="power-up-row" style="margin-top:6px;"><span class="power-up-icon pi-slow"><i class="fa-solid fa-clock"></i></span> Slow-Mo: ${sec}s</span>`;
    }
    if (activeBuffs.double > 0) {
        const sec = Math.ceil(activeBuffs.double / 1000);
        html += `<span class="power-up-row" style="margin-top:6px;"><span class="power-up-icon pi-double"><i class="fa-solid fa-xmark"></i></span> Double Pts: ${sec}s</span>`;
    }
    
    box.innerHTML = html || 'No active buffs.';
}

// Pause match
function pauseGame() {
    if (!isStarted || isPaused) return;
    isPaused = true;
    document.getElementById('screen-paused').style.display = 'flex';
}

function resumeGame() {
    isPaused = false;
    document.getElementById('screen-paused').style.display = 'none';
}

function resetGame() {
    clearInterval(gameInterval);
    isStarted = false;
    isPaused = false;
    
    restoreScrolling();
    
    ctx.fillStyle = '#050507';
    ctx.fillRect(0, 0, canvas.width, canvas.height);
    
    document.getElementById('screen-start').style.display = 'flex';
    document.getElementById('screen-paused').style.display = 'none';
    document.getElementById('btn-pause').disabled = true;
    document.getElementById('stat-score').innerText = 0;
    document.getElementById('stat-length').innerText = 3;
}

function exitGame() {
    restoreScrolling();
    window.location.href = '<?= BASE_URL ?>/top-fans';
}

// Game Over handler & score API submissions
function gameOver() {
    clearInterval(gameInterval);
    isStarted = false;
    
    restoreScrolling();
    
    document.getElementById('modal-final-score').innerText = score;
    document.getElementById('modal-pb-msg').style.display = 'none';
    document.getElementById('achievement-unlocked-section').style.display = 'none';
    document.getElementById('achievement-list-box').innerHTML = '';
    
    // Call unified score submission action
    submitScoreAction({
        game_slug: 'snake',
        score: score
    });

    document.getElementById('gameover-modal').style.display = 'flex';
}

function restartGameFromModal() {
    document.getElementById('gameover-modal').style.display = 'none';
    startGame();
}

function playSound(type) {
    // Optional client sound effects representation
    console.log(`[TG Sound] Playing sound: ${type}`);
}

function restoreScrolling() {
    document.body.style.overflow = '';
    document.body.style.overscrollBehavior = '';
    document.documentElement.style.overflow = '';
    document.documentElement.style.overscrollBehavior = '';
}

// Register Touch/Swipe Controls for mobile playability
document.addEventListener('DOMContentLoaded', () => {
    const gameWrapper = document.querySelector('.game-screen-wrapper');
    if (!gameWrapper) return;

    let touchStartX = 0;
    let touchStartY = 0;
    const minSwipeDistance = 25; // threshold in pixels

    // Prevent pinch-to-zoom and double-tap zoom on the game area
    gameWrapper.addEventListener('gesturestart', (e) => {
        if (isStarted && !isPaused) e.preventDefault();
    }, { passive: false });

    // Block touch scrolling on the canvas while playing
    gameWrapper.addEventListener('touchmove', (e) => {
        if (isStarted && !isPaused) {
            e.preventDefault(); // blocks page scroll/swipe gestures
        }
    }, { passive: false });

    gameWrapper.addEventListener('touchstart', (e) => {
        if (!isStarted || isPaused) return;
        const touch = e.touches[0];
        touchStartX = touch.clientX;
        touchStartY = touch.clientY;
    }, { passive: true });

    gameWrapper.addEventListener('touchend', (e) => {
        if (!isStarted || isPaused) return;
        const touch = e.changedTouches[0];
        const diffX = touch.clientX - touchStartX;
        const diffY = touch.clientY - touchStartY;

        // Determine swipe direction with threshold
        if (Math.abs(diffX) > Math.abs(diffY)) {
            // Horizontal Swipe
            if (Math.abs(diffX) > minSwipeDistance) {
                if (diffX > 0 && dir !== 'left') {
                    nextDir = 'right';
                } else if (diffX < 0 && dir !== 'right') {
                    nextDir = 'left';
                }
            }
        } else {
            // Vertical Swipe
            if (Math.abs(diffY) > minSwipeDistance) {
                if (diffY > 0 && dir !== 'up') {
                    nextDir = 'down';
                } else if (diffY < 0 && dir !== 'down') {
                    nextDir = 'up';
                }
            }
        }
    }, { passive: true });

    // Prevent D-pad touch movement from scrolling window
    const dpad = document.getElementById('mobile-dpad');
    if (dpad) {
        dpad.addEventListener('touchmove', (e) => {
            e.preventDefault();
        }, { passive: false });
    }

    // Prevent space and arrow keys scrolling the whole window when playing
    window.addEventListener('keydown', (e) => {
        if (isStarted && !isPaused && ['Space', 'ArrowUp', 'ArrowDown', 'ArrowLeft', 'ArrowRight'].indexOf(e.code) > -1) {
            e.preventDefault();
        }
    }, { passive: false });
});

function handleDpadClick(direction) {
    if (!isStarted || isPaused) return;
    
    if (direction === 'up' && dir !== 'down') nextDir = 'up';
    else if (direction === 'down' && dir !== 'up') nextDir = 'down';
    else if (direction === 'left' && dir !== 'right') nextDir = 'left';
    else if (direction === 'right' && dir !== 'left') nextDir = 'right';
}
</script>

<?php include __DIR__ . '/auth_modal.php'; ?>
<?php include __DIR__ . '/../includes/footer.php'; ?>
