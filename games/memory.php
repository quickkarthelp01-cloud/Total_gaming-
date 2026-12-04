<?php
// games/memory.php – Memory Match page
require_once __DIR__ . '/../config/site.php';
require_once __DIR__ . '/../config/database.php';

$page             = 'top-fans';
$page_title       = 'Memory Match Challenge – Total Gaming Esports';
$page_description = 'Match identical gaming icons in the shortest time. Challenge yourself with Easy, Medium, or Hard difficulties.';

include __DIR__ . '/../includes/header.php';

$db = db();

// Fetch game info
$stmt = $db->prepare("SELECT * FROM games WHERE slug = 'memory' LIMIT 1");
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

/* Memory board grids */
.memory-board {
    display: grid;
    gap: 12px;
    margin: 20px 0;
}

.grid-easy {
    grid-template-columns: repeat(4, 75px);
    grid-template-rows: repeat(4, 75px);
}

.grid-medium {
    grid-template-columns: repeat(6, 70px);
    grid-template-rows: repeat(4, 70px);
}

.grid-hard {
    grid-template-columns: repeat(6, 65px);
    grid-template-rows: repeat(6, 65px);
}

/* Card flip style */
.memory-card {
    position: relative;
    width: 100%;
    height: 100%;
    transform-style: preserve-3d;
    transition: transform 0.4s;
    cursor: pointer;
}

.memory-card.flipped {
    transform: rotateY(180deg);
}

.card-face {
    position: absolute;
    width: 100%;
    height: 100%;
    backface-visibility: hidden;
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
}

.card-front {
    background: rgba(14, 14, 16, 0.9);
    border: 1px solid rgba(245, 197, 66, 0.1);
    color: var(--gold);
    font-family: 'Bebas Neue', sans-serif;
    font-size: 1.5rem;
}

.card-front:hover {
    border-color: var(--gold);
    background: rgba(245, 197, 66, 0.03);
}

.card-back {
    background: rgba(245, 197, 66, 0.08);
    border: 2px solid var(--gold);
    transform: rotateY(180deg);
    color: var(--gold);
    font-size: 1.5rem;
    box-shadow: 0 0 10px rgba(245, 197, 66, 0.2);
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
    .memory-board {
        width: 100%;
        max-width: 360px;
        margin: 20px auto;
        gap: 8px !important;
    }
    .grid-easy {
        grid-template-columns: repeat(4, 1fr) !important;
        grid-template-rows: repeat(4, auto) !important;
    }
    .grid-medium {
        grid-template-columns: repeat(6, 1fr) !important;
        grid-template-rows: repeat(4, auto) !important;
    }
    .grid-hard {
        grid-template-columns: repeat(6, 1fr) !important;
        grid-template-rows: repeat(6, auto) !important;
    }
    .memory-card {
        aspect-ratio: 1;
    }
    .card-front, .card-back {
        font-size: 1.25rem !important;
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
                <h1 style="font-family:'Bebas Neue',sans-serif;font-size:2.8rem;color:var(--white);margin:0;letter-spacing:1px;">MEMORY <span>MATCH</span></h1>
            </div>
            <div style="width: 100px;"></div>
        </div>

        <div class="game-layout">
            <!-- Active Game Arena -->
            <div class="game-area">
                <div class="game-screen-wrapper" style="width: auto; height: auto; min-width: 320px; min-height: 320px; border:none; display:flex; justify-content:center;">
                    <div id="board" class="memory-board grid-easy">
                        <!-- Spawns dynamically -->
                    </div>
                    
                    <!-- Overlay Screens -->
                    <div id="screen-start" class="game-overlay" style="border-radius:16px;">
                        <div class="game-overlay-title">MEMORY MATCH</div>
                        <p style="color:var(--gray-mid);max-width:320px;font-size:0.85rem;margin-bottom:20px;">Match identical gaming item badges. Finish fast in fewest moves to score high.</p>
                        <button onclick="startGame()" class="btn btn-gold btn-lg"><i class="fa-solid fa-play"></i> Start Challenge</button>
                    </div>
                </div>
            </div>

            <!-- Game Dashboard Sidebar -->
            <div class="game-dashboard">
                <!-- Modes & Settings -->
                <div class="settings-box">
                    <div class="settings-label">Grid Difficulty</div>
                    <select id="setting-difficulty" class="settings-select" onchange="changeDifficulty()">
                        <option value="easy">Easy (4x4 Grid)</option>
                        <option value="medium">Medium (6x4 Grid)</option>
                        <option value="hard">Hard (6x6 Grid)</option>
                    </select>
                </div>

                <!-- Stats Dashboard -->
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
                    <div class="game-stat-card">
                        <div class="game-stat-lbl">Score</div>
                        <div class="game-stat-val highlight" id="stat-score">0</div>
                    </div>
                    <div class="game-stat-card">
                        <div class="game-stat-lbl">Time Taken</div>
                        <div class="game-stat-val" id="stat-timer">0s</div>
                    </div>
                    <div class="game-stat-card">
                        <div class="game-stat-lbl">Moves Made</div>
                        <div class="game-stat-val highlight" id="stat-moves">0</div>
                    </div>
                    <div class="game-stat-card">
                        <div class="game-stat-lbl">Matches</div>
                        <div class="game-stat-val" id="stat-matches">0/8</div>
                    </div>
                </div>

                <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
                    <div class="game-stat-card">
                        <div class="game-stat-lbl">Personal Best</div>
                        <div class="game-stat-val highlight" id="stat-pb"><?= $high_score ?></div>
                    </div>
                    <div class="game-stat-card">
                        <div class="game-stat-lbl">Rank</div>
                        <div class="game-stat-val" id="stat-rank"><?= $rank ?></div>
                    </div>
                </div>

                <div style="border-top:1px solid rgba(255,255,255,0.05);padding-top:20px;">
                    <div class="game-stat-lbl" style="margin-bottom:12px;">Scoring Rules</div>
                    <ul style="font-size:0.78rem;color:var(--gray-mid);padding-left:16px;line-height:1.6;margin:0;">
                        <li>Completed matches award **100 pts**.</li>
                        <li>Fewer Moves yields **Moves Bonus**.</li>
                        <li>Faster Completion yields **Time Bonus**.</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Game Over / Score Submission Modal -->
<div id="gameover-modal" class="tf-modal">
    <div class="tf-modal-card" style="padding:40px 30px;">
        <i class="fa-solid fa-brain" style="font-size:4rem;color:var(--gold);margin-bottom:16px;"></i>
        <div class="game-overlay-title" style="font-size:3rem;margin:0;">BOARD CLEARED</div>
        
        <div style="font-size:1.1rem;color:var(--white);margin-top:16px;">Final Score: <span id="modal-final-score" style="color:var(--gold);font-weight:800;font-size:1.5rem;">0</span></div>
        <div style="font-size:0.9rem;color:var(--gray-mid);margin-top:4px;">Time: <span id="modal-final-time" style="font-weight:700;color:var(--white);">0s</span> | Moves: <span id="modal-final-moves" style="font-weight:700;color:var(--white);">0</span></div>
        <div id="modal-pb-msg" style="display:none;color:#22c55e;font-weight:600;font-size:0.85rem;margin-top:4px;"><i class="fa-solid fa-circle-check"></i> New Personal Best!</div>

        <div id="gamification-rewards-row" style="display:none;background:rgba(245,197,66,0.05);border:1px solid rgba(245,197,66,0.1);padding:12px;border-radius:10px;margin-top:14px;color:var(--white);font-size:0.8rem;text-align:center;"></div>
        <div id="guest-leaderboard-notice" style="display:none;background:rgba(255,255,255,0.02);border:1px dashed rgba(255,255,255,0.1);padding:14px;border-radius:10px;margin-top:14px;font-size:0.78rem;color:var(--gray-mid);text-align:center;">
            Want your score on the leaderboard?<br>
            <button onclick="openGameAuthModal({ game_slug: 'memory', score: score, time_taken: timeTaken })" class="btn btn-gold btn-sm" style="margin-top:8px;padding:4px 12px;font-size:0.7rem;border-radius:6px;"><i class="fa-solid fa-user-plus"></i> Create Profile</button>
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
// --- MEMORY MATCH ENGINE ---
const boardEl = document.getElementById('board');

// 18 unique FontAwesome symbols to use
const icons = [
    'fa-shirt', 'fa-trophy', 'fa-gamepad', 'fa-headphones', 
    'fa-crosshairs', 'fa-ghost', 'fa-mask', 'fa-shield-halved', 
    'fa-rocket', 'fa-bolt', 'fa-bomb', 'fa-crown',
    'fa-medal', 'fa-user-ninja', 'fa-fire', 'fa-gem', 
    'fa-wallet', 'fa-handshake'
];

let difficulty = 'easy'; // easy, medium, hard
let cards = [];
let flippedCards = [];
let matchedCount = 0;
let moves = 0;
let timeTaken = 0;
let score = 0;

let timerInterval = null;
let isStarted = false;
let lockBoard = false;

function changeDifficulty() {
    difficulty = document.getElementById('setting-difficulty').value;
    
    // Update grid classes
    boardEl.className = 'memory-board';
    if (difficulty === 'easy') boardEl.classList.add('grid-easy');
    else if (difficulty === 'medium') boardEl.classList.add('grid-medium');
    else if (difficulty === 'hard') boardEl.classList.add('grid-hard');
    
    resetGame();
}

function resetGame() {
    clearInterval(timerInterval);
    isStarted = false;
    lockBoard = false;
    
    boardEl.innerHTML = '';
    document.getElementById('screen-start').style.display = 'flex';
    
    document.getElementById('stat-score').innerText = 0;
    document.getElementById('stat-timer').innerText = '0s';
    document.getElementById('stat-moves').innerText = 0;
    
    const pairCount = difficulty === 'easy' ? 8 : (difficulty === 'medium' ? 12 : 18);
    document.getElementById('stat-matches').innerText = `0/${pairCount}`;
}

function startGame() {
    document.getElementById('screen-start').style.display = 'none';
    
    moves = 0;
    timeTaken = 0;
    matchedCount = 0;
    flippedCards = [];
    lockBoard = false;
    isStarted = true;
    
    updateDashboard();
    
    // Start countdown timer
    clearInterval(timerInterval);
    timerInterval = setInterval(() => {
        timeTaken++;
        document.getElementById('stat-timer').innerText = `${timeTaken}s`;
    }, 1000);
    
    buildBoard();
}

function buildBoard() {
    boardEl.innerHTML = '';
    const pairCount = difficulty === 'easy' ? 8 : (difficulty === 'medium' ? 12 : 18);
    
    // Select subset of icons
    const selectedIcons = icons.slice(0, pairCount);
    
    // Duplicate to make matches
    const gameIcons = [...selectedIcons, ...selectedIcons];
    
    // Shuffle
    gameIcons.sort(() => Math.random() - 0.5);
    
    gameIcons.forEach((icon, idx) => {
        const card = document.createElement('div');
        card.className = 'memory-card';
        card.setAttribute('data-icon', icon);
        card.setAttribute('data-index', idx);
        
        card.innerHTML = `
            <div class="card-face card-front">TG</div>
            <div class="card-face card-back"><i class="fa-solid ${icon}"></i></div>
        `;
        
        card.addEventListener('click', flipCard);
        
        boardEl.appendChild(card);
    });
}

function flipCard() {
    if (lockBoard || !isStarted) return;
    const card = this;
    
    // Avoid clicking same card twice
    if (flippedCards.length > 0 && flippedCards[0].getAttribute('data-index') === card.getAttribute('data-index')) {
        return;
    }
    
    card.classList.add('flipped');
    flippedCards.push(card);
    
    if (flippedCards.length === 2) {
        moves++;
        updateDashboard();
        checkMatch();
    }
}

function checkMatch() {
    lockBoard = true;
    const [c1, c2] = flippedCards;
    
    const icon1 = c1.getAttribute('data-icon');
    const icon2 = c2.getAttribute('data-icon');
    
    if (icon1 === icon2) {
        // Match!
        matchedCount++;
        updateDashboard();
        
        c1.removeEventListener('click', flipCard);
        c2.removeEventListener('click', flipCard);
        
        flippedCards = [];
        lockBoard = false;
        
        const pairCount = difficulty === 'easy' ? 8 : (difficulty === 'medium' ? 12 : 18);
        if (matchedCount === pairCount) {
            gameOver();
        }
    } else {
        // Not a match
        setTimeout(() => {
            c1.classList.remove('flipped');
            c2.classList.remove('flipped');
            flippedCards = [];
            lockBoard = false;
        }, 800);
    }
}

function updateDashboard() {
    const pairCount = difficulty === 'easy' ? 8 : (difficulty === 'medium' ? 12 : 18);
    document.getElementById('stat-moves').innerText = moves;
    document.getElementById('stat-matches').innerText = `${matchedCount}/${pairCount}`;
    
    // Calculate live score
    if (matchedCount > 0) {
        score = matchedCount * 50;
        document.getElementById('stat-score').innerText = score;
    }
}

function gameOver() {
    clearInterval(timerInterval);
    isStarted = false;
    
    // Calculate final scores
    // Base complete: 100
    // Moves bonus: 1000 - moves * 12
    // Time bonus: max(0, 1000 - timeTaken * 15)
    const baseVal = 100;
    const movesBonus = Math.max(0, 1000 - moves * 15);
    const timeBonus = Math.max(0, 1000 - timeTaken * 12);
    
    const finalScore = baseVal + movesBonus + timeBonus;
    score = finalScore;
    
    document.getElementById('stat-score').innerText = score;
    document.getElementById('modal-final-score').innerText = score;
    document.getElementById('modal-final-time').innerText = `${timeTaken}s`;
    document.getElementById('modal-final-moves').innerText = moves;
    document.getElementById('modal-pb-msg').style.display = 'none';
    document.getElementById('achievement-unlocked-section').style.display = 'none';
    
    submitScoreAction({
        game_slug: 'memory',
        score: score,
        time_taken: timeTaken
    });

    document.getElementById('gameover-modal').style.display = 'flex';
}

function restartGame() {
    document.getElementById('gameover-modal').style.display = 'none';
    startGame();
}
</script>

<?php include __DIR__ . '/auth_modal.php'; ?>
<?php include __DIR__ . '/../includes/footer.php'; ?>
