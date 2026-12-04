<?php
// games/reflex.php – Reflex Test page
require_once __DIR__ . '/../config/site.php';
require_once __DIR__ . '/../config/database.php';

$page             = 'top-fans';
$page_title       = 'Reflex Test – Total Gaming Esports';
$page_description = 'Test your reflexes and measure your reaction time in milliseconds. Climb the global leaderboard and unlock achievements.';

include __DIR__ . '/../includes/header.php';

$db = db();

// Fetch game info
$stmt = $db->prepare("SELECT * FROM games WHERE slug = 'reflex' LIMIT 1");
$stmt->execute();
$game = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$game || $game['status'] !== 'Enabled') {
    header("Location: " . BASE_URL . "/top-fans.php");
    exit;
}

// Fetch player stats
$fan_logged = isset($_SESSION['fan_user_id']);
$fan_id = $_SESSION['fan_user_id'] ?? 0;
$high_score = 0; // for reflex test, 0 means no score yet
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

.reflex-screen {
    width: 600px;
    height: 400px;
    border-radius: 16px;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    user-select: none;
    transition: background-color 0.1s ease;
    margin: 20px 0;
    text-align: center;
    padding: 20px;
}

.screen-waiting {
    background-color: #ef4444; /* Red waiting screen */
}

.screen-ready {
    background-color: #22c55e; /* Green click screen */
}

.screen-idle {
    background-color: #0c0c0e;
    border: 2px dashed rgba(255, 255, 255, 0.05);
}

.screen-title {
    font-family: 'Bebas Neue', sans-serif;
    font-size: 3rem;
    color: var(--white);
    letter-spacing: 2px;
}

.screen-desc {
    font-size: 0.95rem;
    color: var(--gray-mid);
    margin-top: 10px;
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
    .reflex-screen {
        width: 100%;
        max-width: 100%;
        height: 280px;
    }
    .screen-title {
        font-size: 2rem !important;
    }
    .screen-desc {
        font-size: 0.8rem !important;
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
                <h1 style="font-family:'Bebas Neue',sans-serif;font-size:2.8rem;color:var(--white);margin:0;letter-spacing:1px;">REFLEX <span>TEST</span></h1>
            </div>
            <div style="width: 100px;"></div>
        </div>

        <div class="game-layout">
            <!-- Active Game Screen -->
            <div class="game-area">
                <div id="reflex-box" class="reflex-screen screen-idle" onclick="handleScreenClick()">
                    <div class="screen-title" id="box-title">TAP TO START</div>
                    <div class="screen-desc" id="box-desc">Click anywhere in this box to begin the reaction test.</div>
                </div>
            </div>

            <!-- Game Dashboard Sidebar -->
            <div class="game-dashboard">
                <!-- Stats Dashboard -->
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
                    <div class="game-stat-card">
                        <div class="game-stat-lbl">Reaction Time</div>
                        <div class="game-stat-val highlight" id="stat-score">-</div>
                    </div>
                    <div class="game-stat-card">
                        <div class="game-stat-lbl">Rating</div>
                        <div class="game-stat-val" id="stat-rating">-</div>
                    </div>
                </div>

                <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
                    <div class="game-stat-card">
                        <div class="game-stat-lbl">Personal Best</div>
                        <div class="game-stat-val highlight" id="stat-pb"><?= $high_score > 0 ? $high_score . ' ms' : '-' ?></div>
                    </div>
                    <div class="game-stat-card">
                        <div class="game-stat-lbl">Rank</div>
                        <div class="game-stat-val" id="stat-rank"><?= $rank ?></div>
                    </div>
                </div>

                <div style="border-top:1px solid rgba(255,255,255,0.05);padding-top:20px;">
                    <div class="game-stat-lbl" style="margin-bottom:12px;">Reaction Ratings</div>
                    <ul style="font-size:0.78rem;color:var(--gray-mid);padding-left:16px;line-height:1.6;margin:0;">
                        <li>⚡ **< 120ms**: Incredible (Cheater level)</li>
                        <li>🟢 **120ms - 180ms**: Excellent (Pro)</li>
                        <li>🟡 **180ms - 250ms**: Great (Average)</li>
                        <li>🔴 **> 250ms**: Slow (Gamer lag)</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Game Over / Score Submission Modal -->
<div id="gameover-modal" class="tf-modal">
    <div class="tf-modal-card" style="padding:40px 30px;">
        <i class="fa-solid fa-bolt" style="font-size:4rem;color:var(--gold);margin-bottom:16px;"></i>
        <div class="game-overlay-title" style="font-size:3rem;margin:0;">TEST COMPLETE</div>
        
        <div style="font-size:1.1rem;color:var(--white);margin-top:16px;">Reaction Time: <span id="modal-final-score" style="color:var(--gold);font-weight:800;font-size:1.8rem;">0</span></div>
        <div style="font-size:0.9rem;color:var(--gray-mid);margin-top:4px;">Tier: <span id="modal-final-rating" style="font-weight:700;color:var(--white);">-</span></div>
        <div id="modal-pb-msg" style="display:none;color:#22c55e;font-weight:600;font-size:0.85rem;margin-top:4px;"><i class="fa-solid fa-circle-check"></i> New Reaction Time Personal Best!</div>

        <div id="gamification-rewards-row" style="display:none;background:rgba(245,197,66,0.05);border:1px solid rgba(245,197,66,0.1);padding:12px;border-radius:10px;margin-top:14px;color:var(--white);font-size:0.8rem;text-align:center;"></div>
        <div id="guest-leaderboard-notice" style="display:none;background:rgba(255,255,255,0.02);border:1px dashed rgba(255,255,255,0.1);padding:14px;border-radius:10px;margin-top:14px;font-size:0.78rem;color:var(--gray-mid);text-align:center;">
            Want your score on the leaderboard?<br>
            <button onclick="openGameAuthModal({ game_slug: 'reflex', score: ms })" class="btn btn-gold btn-sm" style="margin-top:8px;padding:4px 12px;font-size:0.7rem;border-radius:6px;"><i class="fa-solid fa-user-plus"></i> Create Profile</button>
        </div>

        <!-- Newly Unlocked Achievements -->
        <div id="achievement-unlocked-section" style="display:none;background:rgba(245,197,66,0.05);border:1px solid rgba(245,197,66,0.15);padding:16px;border-radius:12px;margin:24px 0 10px;text-align:left;">
            <div class="game-stat-lbl" style="color:var(--gold);margin-bottom:10px;"><i class="fa-solid fa-trophy"></i> Achievement Unlocked!</div>
            <div id="achievement-list-box" style="display:flex;flex-direction:column;gap:8px;"></div>
        </div>

        <div style="display:flex;gap:12px;margin-top:30px;justify-content:center;">
            <button onclick="restartTest()" class="btn btn-gold btn-lg"><i class="fa-solid fa-rotate-right"></i> Try Again</button>
            <a href="<?= BASE_URL ?>/top-fans" class="btn btn-outline btn-lg">Hub Menu</a>
        </div>
    </div>
</div>

<script>
// --- REFLEX TEST ENGINE ---
const box = document.getElementById('reflex-box');
const title = document.getElementById('box-title');
const desc = document.getElementById('box-desc');

let state = 'idle'; // idle, waiting, ready, complete
let startTime = 0;
let timeoutId = null;

function handleScreenClick() {
    if (state === 'idle') {
        startTest();
    } else if (state === 'waiting') {
        // Too early!
        tooEarly();
    } else if (state === 'ready') {
        // Clicked on time!
        const endTime = performance.now();
        const reactionTime = Math.round(endTime - startTime);
        completeTest(reactionTime);
    } else if (state === 'complete') {
        startTest();
    }
}

function startTest() {
    state = 'waiting';
    box.className = 'reflex-screen screen-waiting';
    title.innerText = 'WAIT FOR GREEN...';
    desc.innerText = 'Click ONLY when the screen changes color.';
    
    const delay = Math.floor(Math.random() * 3000) + 1500; // 1.5s to 4.5s
    
    clearTimeout(timeoutId);
    timeoutId = setTimeout(() => {
        state = 'ready';
        box.className = 'reflex-screen screen-ready';
        title.innerText = 'CLICK NOW!';
        desc.innerText = 'CLICK FAST!';
        startTime = performance.now();
    }, delay);
}

function tooEarly() {
    clearTimeout(timeoutId);
    state = 'idle';
    box.className = 'reflex-screen screen-idle';
    title.innerText = 'TOO EARLY!';
    desc.innerText = 'You clicked before the screen turned green. Tap to retry.';
}

function completeTest(ms) {
    state = 'complete';
    box.className = 'reflex-screen screen-idle';
    
    let rating = 'Slow';
    let ratingClass = 'text-red-500';
    if (ms < 120) {
        rating = 'Incredible (Pro)';
    } else if (ms < 180) {
        rating = 'Excellent';
    } else if (ms < 250) {
        rating = 'Great (Average)';
    } else {
        rating = 'Average (Slow)';
    }
    
    title.innerText = `${ms} ms`;
    desc.innerText = `Rating: ${rating}. Tap anywhere to restart.`;
    
    document.getElementById('stat-score').innerText = `${ms} ms`;
    document.getElementById('stat-rating').innerText = rating;
    
    submitReflexScore(ms, rating);
}

function submitReflexScore(ms, rating) {
    document.getElementById('modal-final-score').innerText = `${ms} ms`;
    document.getElementById('modal-final-rating').innerText = rating;
    document.getElementById('modal-pb-msg').style.display = 'none';
    document.getElementById('achievement-unlocked-section').style.display = 'none';

    submitScoreAction({
        game_slug: 'reflex',
        score: ms
    });

    document.getElementById('gameover-modal').style.display = 'flex';
}

function restartTest() {
    document.getElementById('gameover-modal').style.display = 'none';
    startTest();
}
</script>

<?php include __DIR__ . '/auth_modal.php'; ?>
<?php include __DIR__ . '/../includes/footer.php'; ?>
