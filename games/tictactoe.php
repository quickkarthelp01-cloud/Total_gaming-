<?php
// games/tictactoe.php – Tic Tac Toe page
require_once __DIR__ . '/../config/site.php';
require_once __DIR__ . '/../config/database.php';

$page             = 'top-fans';
$page_title       = 'Tic Tac Toe Challenge – Total Gaming Esports';
$page_description = 'Play Tic Tac Toe vs AI or a friend. Choose Easy, Medium, or invincible Hard modes and climb the scoreboard.';

include __DIR__ . '/../includes/header.php';

$db = db();

// Fetch game info
$stmt = $db->prepare("SELECT * FROM games WHERE slug = 'tictactoe' LIMIT 1");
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

.ttt-board {
    display: grid;
    grid-template-columns: repeat(3, 100px);
    grid-template-rows: repeat(3, 100px);
    gap: 12px;
    margin: 30px 0;
}

.ttt-cell {
    background: rgba(14, 14, 16, 0.8);
    border: 1px solid rgba(245, 197, 66, 0.1);
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-family: 'Bebas Neue', sans-serif;
    font-size: 3rem;
    cursor: pointer;
    transition: all 0.2s;
    user-select: none;
}

.ttt-cell:hover {
    background: rgba(245, 197, 66, 0.05);
    border-color: var(--gold);
}

.ttt-cell.x {
    color: var(--gold);
    text-shadow: 0 0 10px rgba(245, 197, 66, 0.4);
}

.ttt-cell.o {
    color: #33ccff;
    text-shadow: 0 0 10px rgba(51, 204, 255, 0.4);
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
    grid-template-columns: 1fr;
    gap: 12px;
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
    margin-bottom: 12px;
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

.turn-banner {
    background: rgba(245, 197, 66, 0.05);
    border: 1px solid rgba(245, 197, 66, 0.1);
    color: var(--white);
    padding: 10px 30px;
    border-radius: 12px;
    font-weight: 700;
    font-size: 0.88rem;
    text-transform: uppercase;
    letter-spacing: 1px;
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
    }
    .ttt-board {
        grid-template-columns: repeat(3, minmax(80px, 90px));
        grid-template-rows: repeat(3, minmax(80px, 90px));
        gap: 8px;
        margin: 20px auto;
    }
    .ttt-cell {
        font-size: 2.2rem;
    }
    .game-dashboard {
        padding: 20px;
    }
    
    /* 8. Floating chatbot hiding override specifically on game page on mobile */
    #tg-chatbot-launcher, #tg-chat-popup {
        display: none !important;
    }
}

@media (max-width: 480px) {
    .ttt-board {
        grid-template-columns: repeat(3, 1fr);
        grid-template-rows: repeat(3, auto);
        width: 100%;
        max-width: 270px;
        aspect-ratio: 1;
    }
    .ttt-cell {
        aspect-ratio: 1;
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
                <h1 style="font-family:'Bebas Neue',sans-serif;font-size:2.8rem;color:var(--white);margin:0;letter-spacing:1px;">TIC TAC TOE <span>CHALLENGE</span></h1>
            </div>
            <div style="width: 100px;"></div>
        </div>

        <div class="game-layout">
            <!-- Active Game Board -->
            <div class="game-area">
                <div id="status-turn" class="turn-banner">Player X's Turn</div>

                <div class="ttt-board" id="board">
                    <div class="ttt-cell" data-index="0"></div>
                    <div class="ttt-cell" data-index="1"></div>
                    <div class="ttt-cell" data-index="2"></div>
                    <div class="ttt-cell" data-index="3"></div>
                    <div class="ttt-cell" data-index="4"></div>
                    <div class="ttt-cell" data-index="5"></div>
                    <div class="ttt-cell" data-index="6"></div>
                    <div class="ttt-cell" data-index="7"></div>
                    <div class="ttt-cell" data-index="8"></div>
                </div>

                <button onclick="resetBoard()" class="btn btn-outline btn-lg"><i class="fa-solid fa-rotate-right"></i> Reset Board</button>
            </div>

            <!-- Game Dashboard Sidebar -->
            <div class="game-dashboard">
                <!-- Modes & Settings -->
                <div class="settings-box">
                    <div class="settings-label">Game Mode</div>
                    <select id="setting-mode" class="settings-select" onchange="changeMode()">
                        <option value="ai">Player vs AI</option>
                        <option value="pvp">Player vs Player (Local)</option>
                    </select>

                    <div class="settings-label" id="lbl-difficulty">AI Difficulty</div>
                    <select id="setting-difficulty" class="settings-select" onchange="changeDifficulty()">
                        <option value="easy">Easy</option>
                        <option value="medium">Medium</option>
                        <option value="hard">Hard (Invincible)</option>
                    </select>
                </div>

                <!-- Stats Dashboard -->
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
                    <div class="game-stat-card">
                        <div class="game-stat-lbl">Wins</div>
                        <div class="game-stat-val highlight" id="stat-wins">0</div>
                    </div>
                    <div class="game-stat-card">
                        <div class="game-stat-lbl">Streak</div>
                        <div class="game-stat-val highlight" id="stat-streak">0</div>
                    </div>
                    <div class="game-stat-card">
                        <div class="game-stat-lbl">Losses</div>
                        <div class="game-stat-val" id="stat-losses">0</div>
                    </div>
                    <div class="game-stat-card">
                        <div class="game-stat-lbl">Draws</div>
                        <div class="game-stat-val" id="stat-draws">0</div>
                    </div>
                </div>

                <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
                    <div class="game-stat-card">
                        <div class="game-stat-lbl">Highest Streak</div>
                        <div class="game-stat-val highlight" id="stat-pb"><?= $high_score ?></div>
                    </div>
                    <div class="game-stat-card">
                        <div class="game-stat-lbl">Rank</div>
                        <div class="game-stat-val" id="stat-rank"><?= $rank ?></div>
                    </div>
                </div>

                <!-- Instructions -->
                <div style="border-top:1px solid rgba(255,255,255,0.05);padding-top:20px;">
                    <div class="game-stat-lbl" style="margin-bottom:12px;">Scoring & Ranks</div>
                    <ul style="font-size:0.78rem;color:var(--gray-mid);padding-left:16px;line-height:1.6;margin:0;">
                        <li>Scores submitted based on winning streaks!</li>
                        <li>Beat **Hard AI** to rack up streaks faster.</li>
                        <li>Win points: Easy (100), Med (250), Hard (500).</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Game Over modal -->
<div id="gameover-modal" class="tf-modal">
    <div class="tf-modal-card" style="padding:40px 30px;">
        <i class="fa-solid fa-trophy" id="modal-icon" style="font-size:4rem;color:var(--gold);margin-bottom:16px;"></i>
        <div class="game-overlay-title" id="modal-outcome" style="font-size:3rem;margin:0;">YOU WIN!</div>
        
        <div style="font-size:1.1rem;color:var(--white);margin-top:16px;">Current Streak: <span id="modal-final-score" style="color:var(--gold);font-weight:800;font-size:1.5rem;">0</span></div>
        <div id="modal-pb-msg" style="display:none;color:#22c55e;font-weight:600;font-size:0.85rem;margin-top:4px;"><i class="fa-solid fa-circle-check"></i> New Best Winning Streak!</div>

        <div id="gamification-rewards-row" style="display:none;background:rgba(245,197,66,0.05);border:1px solid rgba(245,197,66,0.1);padding:12px;border-radius:10px;margin-top:14px;color:var(--white);font-size:0.8rem;text-align:center;"></div>
        <div id="guest-leaderboard-notice" style="display:none;background:rgba(255,255,255,0.02);border:1px dashed rgba(255,255,255,0.1);padding:14px;border-radius:10px;margin-top:14px;font-size:0.78rem;color:var(--gray-mid);text-align:center;">
            Want your score on the leaderboard?<br>
            <button onclick="openGameAuthModal({ game_slug: 'tictactoe', score: stats.streak })" class="btn btn-gold btn-sm" style="margin-top:8px;padding:4px 12px;font-size:0.7rem;border-radius:6px;"><i class="fa-solid fa-user-plus"></i> Create Profile</button>
        </div>

        <!-- Newly Unlocked Achievements -->
        <div id="achievement-unlocked-section" style="display:none;background:rgba(245,197,66,0.05);border:1px solid rgba(245,197,66,0.15);padding:16px;border-radius:12px;margin:24px 0 10px;text-align:left;">
            <div class="game-stat-lbl" style="color:var(--gold);margin-bottom:10px;"><i class="fa-solid fa-trophy"></i> Achievement Unlocked!</div>
            <div id="achievement-list-box" style="display:flex;flex-direction:column;gap:8px;"></div>
        </div>

        <div style="display:flex;gap:12px;margin-top:30px;justify-content:center;">
            <button onclick="restartMatch()" class="btn btn-gold btn-lg"><i class="fa-solid fa-rotate-right"></i> Next Round</button>
            <a href="<?= BASE_URL ?>/top-fans" class="btn btn-outline btn-lg">Hub Menu</a>
        </div>
    </div>
</div>

<script>
// --- TIC TAC TOE ENGINE ---
const cells = document.querySelectorAll('.ttt-cell');
const statusTurn = document.getElementById('status-turn');

let board = ['', '', '', '', '', '', '', '', ''];
let isGameActive = true;
let currentPlayer = 'X'; // X is User, O is AI / Opponent

let gameMode = 'ai';
let aiDifficulty = 'medium';

// Stats
let stats = {
    wins: 0,
    losses: 0,
    draws: 0,
    streak: 0,
    maxStreak: <?= $high_score ?>
};

const winningConditions = [
    [0, 1, 2], [3, 4, 5], [6, 7, 8], // Rows
    [0, 3, 6], [1, 4, 7], [2, 5, 8], // Cols
    [0, 4, 8], [2, 4, 6]             // Diagonals
];

document.addEventListener('DOMContentLoaded', () => {
    cells.forEach(cell => cell.addEventListener('click', handleCellClick));
    resetBoard();
});

function changeMode() {
    gameMode = document.getElementById('setting-mode').value;
    const diffSelect = document.getElementById('setting-difficulty');
    const diffLbl = document.getElementById('lbl-difficulty');
    
    if (gameMode === 'pvp') {
        diffSelect.style.display = 'none';
        diffLbl.style.display = 'none';
    } else {
        diffSelect.style.display = 'block';
        diffLbl.style.display = 'block';
    }
    resetBoard();
}

function changeDifficulty() {
    aiDifficulty = document.getElementById('setting-difficulty').value;
    resetBoard();
}

function handleCellClick(e) {
    const cell = e.target;
    const idx = parseInt(cell.getAttribute('data-index'));

    if (board[idx] !== '' || !isGameActive) return;

    makeMove(idx, currentPlayer);

    if (checkResult(currentPlayer)) {
        handleGameOver(currentPlayer);
        return;
    }

    if (checkDraw()) {
        handleGameOver('draw');
        return;
    }

    // Switch turns
    if (gameMode === 'ai') {
        currentPlayer = 'O';
        statusTurn.innerText = 'AI thinking...';
        isGameActive = false;
        setTimeout(makeAIMove, 600);
    } else {
        currentPlayer = currentPlayer === 'X' ? 'O' : 'X';
        statusTurn.innerText = `Player ${currentPlayer}'s Turn`;
    }
}

function makeMove(idx, player) {
    board[idx] = player;
    cells[idx].innerText = player;
    cells[idx].classList.add(player.toLowerCase());
}

function makeAIMove() {
    let bestMove;
    
    if (aiDifficulty === 'easy') {
        bestMove = getRandomMove();
    } else if (aiDifficulty === 'medium') {
        // 50% optimal, 50% random
        if (Math.random() < 0.5) {
            bestMove = getOptimalMove();
        } else {
            bestMove = getRandomMove();
        }
    } else {
        // Hard mode (Minimax - Impossible to beat!)
        bestMove = getMinimaxMove();
    }

    if (bestMove !== undefined && bestMove !== null) {
        makeMove(bestMove, 'O');
    }

    if (checkResult('O')) {
        handleGameOver('O');
        return;
    }

    if (checkDraw()) {
        handleGameOver('draw');
        return;
    }

    currentPlayer = 'X';
    statusTurn.innerText = "Player X's Turn";
    isGameActive = true;
}

// Check if a player won
function checkResult(player) {
    return winningConditions.some(cond => {
        return cond.every(idx => board[idx] === player);
    });
}

function checkDraw() {
    return board.every(cell => cell !== '');
}

// AI Movement Algorithms
function getRandomMove() {
    const emptyCells = [];
    board.forEach((cell, idx) => {
        if (cell === '') emptyCells.push(idx);
    });
    return emptyCells[Math.floor(Math.random() * emptyCells.length)];
}

function getOptimalMove() {
    // 1. Try to win
    for (let cond of winningConditions) {
        let countO = 0;
        let countEmpty = 0;
        let emptyIdx = -1;
        
        cond.forEach(idx => {
            if (board[idx] === 'O') countO++;
            else if (board[idx] === '') { countEmpty++; emptyIdx = idx; }
        });
        
        if (countO === 2 && countEmpty === 1) return emptyIdx;
    }
    
    // 2. Block player X
    for (let cond of winningConditions) {
        let countX = 0;
        let countEmpty = 0;
        let emptyIdx = -1;
        
        cond.forEach(idx => {
            if (board[idx] === 'X') countX++;
            else if (board[idx] === '') { countEmpty++; emptyIdx = idx; }
        });
        
        if (countX === 2 && countEmpty === 1) return emptyIdx;
    }
    
    // Center cell
    if (board[4] === '') return 4;
    
    return getRandomMove();
}

function getMinimaxMove() {
    let bestScore = -Infinity;
    let move;
    
    for (let i = 0; i < 9; i++) {
        if (board[i] === '') {
            board[i] = 'O';
            let score = minimax(board, 0, false);
            board[i] = '';
            if (score > bestScore) {
                bestScore = score;
                move = i;
            }
        }
    }
    return move;
}

function minimax(boardState, depth, isMaximizing) {
    if (checkResult('O')) return 10 - depth;
    if (checkResult('X')) return depth - 10;
    if (boardState.every(c => c !== '')) return 0;
    
    if (isMaximizing) {
        let bestScore = -Infinity;
        for (let i = 0; i < 9; i++) {
            if (boardState[i] === '') {
                boardState[i] = 'O';
                let score = minimax(boardState, depth + 1, false);
                boardState[i] = '';
                bestScore = Math.max(score, bestScore);
            }
        }
        return bestScore;
    } else {
        let bestScore = Infinity;
        for (let i = 0; i < 9; i++) {
            if (boardState[i] === '') {
                boardState[i] = 'X';
                let score = minimax(boardState, depth + 1, true);
                boardState[i] = '';
                bestScore = Math.min(score, bestScore);
            }
        }
        return bestScore;
    }
}

// Game Over handlers
function handleGameOver(outcome) {
    isGameActive = false;
    
    const icon = document.getElementById('modal-icon');
    const title = document.getElementById('modal-outcome');
    
    document.getElementById('modal-pb-msg').style.display = 'none';
    document.getElementById('achievement-unlocked-section').style.display = 'none';

    if (outcome === 'X') {
        // Player X wins
        stats.wins++;
        stats.streak++;
        
        icon.className = 'fa-solid fa-trophy';
        icon.style.color = 'var(--gold)';
        title.innerText = gameMode === 'ai' ? 'YOU WIN!' : 'PLAYER X WINS!';
        title.style.color = 'var(--gold)';
        
        // Calculate Win Score based on difficulty
        let baseWinPoints = 100;
        if (aiDifficulty === 'medium') baseWinPoints = 250;
        else if (aiDifficulty === 'hard') baseWinPoints = 500;
        
        // Score submitted is based on current streak points multiplier
        const submitScore = baseWinPoints * stats.streak;
        submitScoreToApi(submitScore);
        
    } else if (outcome === 'O') {
        // Player O wins (AI wins)
        stats.losses++;
        stats.streak = 0;
        
        icon.className = 'fa-solid fa-face-frown';
        icon.style.color = '#ef4444';
        title.innerText = gameMode === 'ai' ? 'AI WINS!' : 'PLAYER O WINS!';
        title.style.color = '#ef4444';
        
        submitScoreToApi(0);
        
    } else {
        // Draw
        stats.draws++;
        
        icon.className = 'fa-solid fa-handshake';
        icon.style.color = '#33ccff';
        title.innerText = 'ROUND DRAW!';
        title.style.color = '#33ccff';
        
        submitScoreToApi(50);
    }
    
    // Update stats dashboard
    document.getElementById('stat-wins').innerText = stats.wins;
    document.getElementById('stat-streak').innerText = stats.streak;
    document.getElementById('stat-losses').innerText = stats.losses;
    document.getElementById('stat-draws').innerText = stats.draws;
    
    document.getElementById('modal-final-score').innerText = stats.streak;
    document.getElementById('gameover-modal').style.display = 'flex';
}

function submitScoreToApi(score) {
    if (gameMode === 'ai') {
        submitScoreAction({
            game_slug: 'tictactoe',
            score: score
        });
    }
}

function resetBoard() {
    board = ['', '', '', '', '', '', '', '', ''];
    currentPlayer = 'X';
    isGameActive = true;
    statusTurn.innerText = "Player X's Turn";
    
    cells.forEach(cell => {
        cell.innerText = '';
        cell.className = 'ttt-cell';
    });
}

function restartMatch() {
    document.getElementById('gameover-modal').style.display = 'none';
    resetBoard();
}
</script>

<?php include __DIR__ . '/auth_modal.php'; ?>
<?php include __DIR__ . '/../includes/footer.php'; ?>
