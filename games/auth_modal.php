<?php
// games/auth_modal.php – Shared Gamer Profile Registration Modal for Mini-Games
$avatar_styles_auth = [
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
/* Modal CSS */
.tf-modal {
    position: fixed;
    top: 0; left: 0; right: 0; bottom: 0;
    background: rgba(0, 0, 0, 0.85);
    backdrop-filter: blur(8px);
    z-index: 1100;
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
    box-shadow: 0 20px 50px rgba(0, 0, 0, 0.8), 0 0 30px rgba(245, 197, 66, 0.15);
    animation: zoomIn 0.3s ease;
}

.tf-modal-header {
    background: rgba(0, 0, 0, 0.3);
    padding: 20px 24px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    border-bottom: 1px solid rgba(255, 255, 255, 0.05);
}

.tf-modal-title {
    font-family: 'Bebas Neue', sans-serif;
    font-size: 1.5rem;
    color: var(--white);
    letter-spacing: 1px;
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
    padding: 24px;
    max-height: 80vh;
    overflow-y: auto;
    text-align: left;
}

.tf-form-group {
    margin-bottom: 18px;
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
    transition: border-color 0.2s;
}

.tf-form-input:focus {
    border-color: var(--gold);
}

.tf-avatar-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 10px;
}

.tf-avatar-option {
    aspect-ratio: 1;
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.25rem;
    color: #000;
    cursor: pointer;
    border: 2px solid transparent;
    transition: border-color 0.2s;
}

.tf-avatar-option.selected {
    border-color: var(--white);
    box-shadow: 0 0 10px rgba(255, 255, 255, 0.4);
}

/* ─── RESPONSIVE MOBILE REDESIGN OVERRIDES ─── */
@media (max-width: 768px) {
    .tf-modal-card {
        width: 92% !important;
        margin: 0 auto !important;
        max-height: 90vh !important;
    }
    .tf-modal-body {
        padding: 16px 20px 20px !important;
        max-height: calc(90vh - 70px) !important;
        overflow-y: auto !important;
    }
    .tf-avatar-grid {
        grid-template-columns: repeat(4, 1fr) !important;
        gap: 10px !important;
    }
}

@media (max-width: 480px) {
    #tf-game-auth-form button[type="submit"] {
        width: 100% !important;
    }
    #tf-game-auth-form .tf-form-group {
        margin-bottom: 12px;
    }
}
</style>

<div id="game-auth-modal" class="tf-modal">
    <div class="tf-modal-card">
        <div class="tf-modal-header" style="border:none;">
            <div class="tf-modal-title" style="font-size: 1.6rem; letter-spacing: 0.5px; font-family:'Bebas Neue',sans-serif;">Create Gamer Profile</div>
            <button onclick="closeGameAuthModal()" class="tf-modal-close"><i class="fa-solid fa-times text-lg"></i></button>
        </div>
        <div class="tf-modal-body" style="padding-top:0;">
            <p style="color:var(--gray-mid);font-size:0.8rem;margin-bottom:20px;line-height:1.5;">Save your scores, earn XP, level up, and unlock total gaming achievements!</p>
            
            <div id="game-auth-error-msg" style="display:none;background:rgba(239,68,68,0.1);color:#ef4444;border:1px solid rgba(239,68,68,0.2);padding:10px 14px;border-radius:8px;font-size:0.8rem;margin-bottom:20px;"></div>
            
            <form id="tf-game-auth-form" onsubmit="submitGameAuthForm(event)">
                <div class="tf-form-group">
                    <label class="tf-form-label">Display Name</label>
                    <input type="text" id="game-auth-display-name" class="tf-form-input" placeholder="e.g. Vivek Kumar" required minlength="2" maxlength="50">
                </div>

                <div class="tf-form-group">
                    <label class="tf-form-label">Unique Username</label>
                    <input type="text" id="game-auth-username" class="tf-form-input" placeholder="e.g. TG_Vivek" required minlength="3" maxlength="20" pattern="^[a-zA-Z0-9_]{3,20}$" title="Only letters, numbers, and underscores allowed. Max 20 characters.">
                </div>

                <div class="tf-form-group">
                    <label class="tf-form-label">Email Address (Optional)</label>
                    <input type="email" id="game-auth-email" class="tf-form-input" placeholder="e.g. user@domain.com">
                </div>

                <div class="tf-form-group">
                    <label class="tf-form-label">Country</label>
                    <select id="game-auth-country" class="tf-form-input" style="appearance: none;">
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

                <div class="tf-form-group">
                    <label class="tf-form-label">Select Avatar Icon</label>
                    <div class="tf-avatar-grid">
                        <?php foreach ($avatar_styles_auth as $slug => $av): ?>
                            <div class="tf-avatar-option game-av-opt" id="game-av-<?= $slug ?>" style="background: <?= $av['bg'] ?>;" onclick="selectGameAvatar('<?= $slug ?>')" title="<?= $av['label'] ?>">
                                <i class="fa-solid <?= $av['icon'] ?>"></i>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <input type="hidden" id="game-auth-avatar" value="ninja">
                </div>

                <div class="tf-form-group" style="display:flex;align-items:center;gap:8px;margin-top:10px;">
                    <input type="checkbox" id="game-auth-remember" checked style="cursor:pointer;accent-color:var(--gold);">
                    <label for="game-auth-remember" style="font-size:0.75rem;color:var(--gray-mid);cursor:pointer;margin:0;user-select:none;">Remember this device</label>
                </div>

                <button type="submit" class="btn btn-gold btn-full btn-lg" style="margin-top:10px;"><i class="fa-solid fa-user-check"></i> Register &amp; Submit Score</button>
            </form>
        </div>
    </div>
</div>

<script>
// Pending score payload to submit upon successful registration
let pendingScorePayload = null;
let clientIsLoggedIn = <?php echo isset($_SESSION['fan_user_id']) ? 'true' : 'false'; ?>;

function selectGameAvatar(slug) {
    document.querySelectorAll('.game-av-opt').forEach(el => el.classList.remove('selected'));
    const target = document.getElementById(`game-av-${slug}`);
    if (target) {
        target.classList.add('selected');
        document.getElementById('game-auth-avatar').value = slug;
    }
}

function openGameAuthModal(payload) {
    pendingScorePayload = payload;
    document.getElementById('game-auth-modal').style.display = 'flex';
    selectGameAvatar('ninja');
}

function closeGameAuthModal() {
    document.getElementById('game-auth-modal').style.display = 'none';
}

function submitGameAuthForm(e) {
    e.preventDefault();
    const displayName = document.getElementById('game-auth-display-name').value;
    const username = document.getElementById('game-auth-username').value;
    const email = document.getElementById('game-auth-email').value;
    const country = document.getElementById('game-auth-country').value;
    const avatar = document.getElementById('game-auth-avatar').value;
    const remember = document.getElementById('game-auth-remember').checked;
    
    const errDiv = document.getElementById('game-auth-error-msg');
    errDiv.style.display = 'none';

    fetch('<?= BASE_URL ?>/api/top_fans.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ action: 'auth', display_name: displayName, username, email, country, avatar })
    })
    .then(r => r.json())
    .then(data => {
        if (data.success && data.user) {
            if (remember) {
                localStorage.setItem('tg_fan_profile', JSON.stringify(data.user));
            }
            closeGameAuthModal();
            clientIsLoggedIn = true;
            
            // Re-submit the pending score now that user session is active!
            if (pendingScorePayload) {
                submitScoreAction(pendingScorePayload);
            } else {
                window.location.reload();
            }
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

function submitScoreAction(payload) {
    const rewardsRow = document.getElementById('gamification-rewards-row');
    const guestNotice = document.getElementById('guest-leaderboard-notice');
    const pbMsg = document.getElementById('modal-pb-msg');
    const pbStat = document.getElementById('stat-pb');
    const rankStat = document.getElementById('stat-rank');
    const achSection = document.getElementById('achievement-unlocked-section');
    const achBox = document.getElementById('achievement-list-box');

    if (rewardsRow) rewardsRow.style.display = 'none';
    if (guestNotice) guestNotice.style.display = 'none';
    if (pbMsg) pbMsg.style.display = 'none';
    if (achSection) achSection.style.display = 'none';

    if (clientIsLoggedIn) {
        fetch('<?= BASE_URL ?>/api/top_fans.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(Object.assign({ action: 'submit_score' }, payload))
        })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                // Personal Best updated?
                if (data.is_new_pb && pbMsg) {
                    pbMsg.style.display = 'block';
                }
                if (pbStat && data.best_score) {
                    pbStat.innerText = payload.game_slug === 'reflex' ? `${data.best_score} ms` : parseInt(data.best_score).toLocaleString();
                }
                
                // Rank updated?
                if (rankStat && data.rank) {
                    rankStat.innerText = data.rank;
                }

                // Show XP/Coins earned
                if (rewardsRow) {
                    let lvlUpText = data.level_up ? ` <span style="color:#22c55e;font-weight:bold;margin-left:4px;">LEVEL UP!</span>` : '';
                    rewardsRow.innerHTML = `
                        <div style="font-weight:700;color:var(--gold);text-transform:uppercase;font-size:0.75rem;letter-spacing:0.5px;">🎉 Match Rewards</div>
                        <div style="margin-top:6px;font-size:1.1rem;font-weight:800;color:var(--white);">+${data.xp_earned} XP | 🪙 +${data.coins_earned} Coins</div>
                        <div style="font-size:0.7rem;color:var(--gray-mid);margin-top:4px;">Gamer Level: ${data.new_level}${lvlUpText}</div>
                    `;
                    rewardsRow.style.display = 'block';
                }

                // Achievements unlocked?
                if (data.unlocked_achievements && data.unlocked_achievements.length > 0 && achSection && achBox) {
                    achBox.innerHTML = data.unlocked_achievements.map(a => `
                        <div style="display:flex;align-items:center;gap:10px;font-size:0.8rem;color:var(--white);margin-top:4px;">
                            <span style="font-size:1.25rem;"><i class="${a.icon}"></i></span>
                            <div>
                                <div style="font-weight:700;">${a.title}</div>
                                <div style="font-size:0.68rem;color:var(--gray-mid);">${a.description}</div>
                            </div>
                        </div>
                    `).join('');
                    achSection.style.display = 'block';
                }
            }
        })
        .catch(err => {
            console.error('Score submission error:', err);
        });
    } else {
        // Guest mode notice
        if (guestNotice) {
            guestNotice.style.display = 'block';
        }
    }
}
</script>
