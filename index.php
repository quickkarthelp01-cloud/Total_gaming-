<?php
require_once __DIR__ . '/config/site.php';
require_once __DIR__ . '/config/database.php';

$page             = 'home';
$page_title       = 'Total Gaming Esports – The Black Fleet | India\'s Premier Esports Organization';
$page_description = 'Total Gaming Esports (TG) – India\'s premier creator-driven esports organization. Dominate, Create, Conquer. Free Fire MAX champions since 2020.';

// ── DB Queries ──────────────────────────────────────────────
$players      = [];
$achievements = [];
$products     = [];
$staff        = [];
$creators     = [];

try {
    $pdo = db();
} catch (Exception $e) {
    // Database connection failure handled gracefully
}

if (isset($pdo)) {
    // Players
    try {
        $stmt = $pdo->prepare("
            SELECT m.*, g.name as game_name 
            FROM members m 
            LEFT JOIN game_titles g ON m.game_title_id = g.id 
            WHERE g.name = 'Free Fire MAX' AND m.category = 'Player' AND m.status != 'Former'
              AND m.show_on_home = 1
            ORDER BY m.sort_order 
            LIMIT 12
        ");
        $stmt->execute();
        $players = $stmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($players as &$p) {
            $p['game_tag'] = $p['ign'];
            $p['image_url'] = $p['profile_image'];
            $p['division'] = $p['game_name'];
        }
        unset($p);
    } catch (Exception $e) {}

    // Achievements
    try {
        $stmt = $pdo->prepare("SELECT * FROM achievements WHERE show_on_home = 1 ORDER BY sort_order");
        $stmt->execute();
        $achievements = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {}

    if (empty($achievements)) {
        $achievements = [
            ['tournament' => 'Free Fire India Championship 2020 Fall',  'placement' => '1st Place', 'year' => 2020, 'prize_usd' => 15000, 'category' => 'Major',         'description' => "TG's breakthrough victory that announced their arrival on the Indian esports stage.", 'sort_order' => 1, 'award_image' => null],
            ['tournament' => 'Free Fire Pro League India Summer 2021',  'placement' => '1st Place', 'year' => 2021, 'prize_usd' => 50000, 'category' => 'Major',         'description' => 'Dominant performance across the league stage cementing TG as India\'s top Free Fire org.', 'sort_order' => 2, 'award_image' => null],
            ['tournament' => 'World Esports Cup Grand Finals',          'placement' => '1st Place', 'year' => 2021, 'prize_usd' => 80000, 'category' => 'International', 'description' => 'Historic international title putting Indian Free Fire on the global map.', 'sort_order' => 3, 'award_image' => null],
        ];
    }

    // Products
    try {
        $stmt = $pdo->prepare("SELECT * FROM products WHERE is_featured=1 LIMIT 4");
        $stmt->execute();
        $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {}

    // Staff
    try {
        $stmt = $pdo->prepare("SELECT *, real_name as name, ign as game_tag, profile_image as image_url, experience as type, biography as bio FROM members WHERE category = 'Command Center' ORDER BY sort_order ASC");
        $stmt->execute();
        $staff = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {}

    // Creators
    try {
        $stmt = $pdo->prepare("SELECT *, real_name as name, ign as game_tag, profile_image as image_url, experience as subscribers, biography as bio, description as speciality FROM members WHERE category = 'Content Crew' ORDER BY sort_order ASC");
        $stmt->execute();
        $creators = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {}

    // Hero Slides
    try {
        $now = date('Y-m-d H:i:s');
        $stmt = $pdo->prepare("
            SELECT * FROM hero_sliders 
            WHERE status = 'active' 
               OR (status = 'scheduled' AND (publish_date IS NULL OR publish_date <= ?) AND (expiry_date IS NULL OR expiry_date >= ?))
            ORDER BY sort_order ASC, created_at DESC
        ");
        $stmt->execute([$now, $now]);
        $hero_slides = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {}
}

$extra_head = '<link rel="stylesheet" href="' . ASSETS_URL . '/css/hero-slider.css">';
$extra_scripts = '<script src="' . ASSETS_URL . '/js/particles.js"></script>' .
                 '<script src="' . ASSETS_URL . '/js/hero-slider.js" defer></script>';

include __DIR__ . '/includes/header.php';
?>

<!-- ════════════════════════════════════════════════════
     SECTION 1 – HERO DYNAMIC SLIDER
════════════════════════════════════════════════════ -->
<section id="hero-slider" data-interval="5000">
    <!-- Particle Canvas (Preserved for floating background aesthetic) -->
    <canvas id="hero-canvas" style="position: absolute; inset: 0; z-index: 3; pointer-events: none;"></canvas>

    <div class="hs-track">
        <?php if (empty($hero_slides)): ?>
            <!-- Fallback when no slides are configured -->
            <div class="hs-empty">
                <i class="fa-solid fa-film text-3xl"></i>
                <h3>Command Deck Notice</h3>
                <p>No active hero slides found in the database. Please add slides via the Admin Panel under Hero Slider Settings.</p>
                <div style="margin-top: 10px;">
                    <a href="<?= BASE_URL ?>/admin/hero-slider/" class="hs-btn hs-btn-primary" style="padding: 10px 24px; font-size: 0.75rem;">Go to Admin</a>
                </div>
            </div>
        <?php else: ?>
            <?php foreach ($hero_slides as $index => $slide): 
                $is_first = ($index === 0);
                $overlay_pct = $slide['overlay_opacity'] ?? 0.55;
                $anim = $slide['animation_type'] ?? 'fade-up';
                $text_pos = $slide['text_position'] ?? 'left';
                $player_pos = $slide['player_position'] ?? 'right';
            ?>
                <div class="hs-slide hs-anim-<?= $anim ?> hs-align-<?= $text_pos ?> <?= $is_first ? 'hs-active' : '' ?>" id="hs-slide-<?= $slide['id'] ?>" style="--hs-overlay: <?= $overlay_pct ?>;">
                    
                    <!-- Background Banner -->
                    <?php if (!empty($slide['desktop_image'])): ?>
                        <picture>
                            <?php if (!empty($slide['mobile_image'])): ?>
                                <source media="(max-width: 768px)" <?= $is_first ? 'srcset="' . BASE_URL . '/' . htmlspecialchars($slide['mobile_image']) . '"' : 'data-srcset="' . BASE_URL . '/' . htmlspecialchars($slide['mobile_image']) . '"' ?>>
                            <?php endif; ?>
                            <img src="<?= $is_first ? BASE_URL . '/' . htmlspecialchars($slide['desktop_image']) : 'data:image/svg+xml,%3Csvg xmlns=\'http://www.w3.org/2000/svg\' viewBox=\'0 0 1920 850\'%3E%3C/svg%3E' ?>" 
                                 <?= !$is_first ? 'data-src="' . BASE_URL . '/' . htmlspecialchars($slide['desktop_image']) . '"' : '' ?> 
                                 class="hs-bg" 
                                 alt="<?= htmlspecialchars($slide['alt_text'] ?: $slide['title']) ?>" 
                                 title="<?= htmlspecialchars($slide['image_title'] ?: $slide['title']) ?>">
                        </picture>
                    <?php else: ?>
                        <!-- Fallback visual gradient -->
                        <div class="hs-bg-placeholder"></div>
                    <?php endif; ?>

                    <!-- Dark Tint Overlay -->
                    <div class="hs-overlay"></div>

                    <!-- Transparent Player PNG Overlay (Optional) -->
                    <?php if (!empty($slide['player_image'])): ?>
                        <img src="<?= BASE_URL . '/' . htmlspecialchars($slide['player_image']) ?>" 
                             alt="Player Overlay" 
                             class="hs-player hs-player-<?= $player_pos ?>"
                             loading="lazy">
                    <?php endif; ?>

                    <!-- Text & CTA Content -->
                    <div class="hs-content">
                        <div class="hs-content-inner">
                            
                            <!-- Optional Badge -->
                            <?php if (!empty($slide['badge'])): ?>
                                <span class="hs-badge hs-badge-<?= $slide['badge'] ?>">
                                    <?php if ($slide['badge'] === 'LIVE'): ?><span class="hs-badge-dot"></span><?php endif; ?>
                                    <?= htmlspecialchars($slide['badge']) ?>
                                </span>
                            <?php endif; ?>

                            <!-- Subtitle -->
                            <?php if (!empty($slide['subtitle'])): ?>
                                <div class="hs-subtitle"><?= htmlspecialchars($slide['subtitle']) ?></div>
                            <?php endif; ?>

                            <!-- Main Title (Support Typewriter) -->
                            <?php if ($anim === 'typewriter'): ?>
                                <h1 class="hs-title hs-typewriter"><span><?= htmlspecialchars($slide['title']) ?></span></h1>
                            <?php else: ?>
                                <h1 class="hs-title"><?= htmlspecialchars($slide['title']) ?></h1>
                            <?php endif; ?>

                            <!-- Description -->
                            <?php if (!empty($slide['description'])): ?>
                                <p class="hs-desc"><?= htmlspecialchars($slide['description']) ?></p>
                            <?php endif; ?>

                            <!-- CTA Button Groups -->
                            <?php if (!empty($slide['button1_text']) || !empty($slide['button2_text'])): ?>
                                <div class="hs-btns">
                                    <?php if (!empty($slide['button1_text'])): 
                                        $btn1_url = !empty($slide['button1_link']) ? (str_starts_with($slide['button1_link'], 'http') ? $slide['button1_link'] : BASE_URL . $slide['button1_link']) : '#';
                                    ?>
                                        <a href="<?= htmlspecialchars($btn1_url) ?>" class="hs-btn hs-btn-primary">
                                            <?= htmlspecialchars($slide['button1_text']) ?>
                                        </a>
                                    <?php endif; ?>

                                    <?php if (!empty($slide['button2_text'])): 
                                        $btn2_url = !empty($slide['button2_link']) ? (str_starts_with($slide['button2_link'], 'http') ? $slide['button2_link'] : BASE_URL . $slide['button2_link']) : '#';
                                    ?>
                                        <a href="<?= htmlspecialchars($btn2_url) ?>" class="hs-btn hs-btn-secondary">
                                            <?= htmlspecialchars($slide['button2_text']) ?>
                                        </a>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>

                        </div>
                    </div>

                </div>
            <?php endforeach; ?>

            <!-- Navigation Controls (Only if multiple slides) -->
            <?php if (count($hero_slides) > 1): ?>
                <!-- Prev / Next Arrows -->
                <button class="hs-arrow hs-arrow-prev" aria-label="Previous Slide"><i class="fas fa-chevron-left"></i></button>
                <button class="hs-arrow hs-arrow-next" aria-label="Next Slide"><i class="fas fa-chevron-right"></i></button>

                <!-- Navigation Dots -->
                <div class="hs-dots">
                    <?php foreach ($hero_slides as $index => $slide): ?>
                        <button class="hs-dot <?= ($index === 0) ? 'hs-dot-active' : '' ?>" aria-label="Slide <?= $index + 1 ?>"></button>
                    <?php endforeach; ?>
                </div>

                <!-- Slide Counter -->
                <div class="hs-counter">
                    <span class="hs-counter-current">01</span> / <span class="hs-counter-total"><?= sprintf('%02d', count($hero_slides)) ?></span>
                </div>

                <!-- Auto Play Progress Bar -->
                <div class="hs-progress"></div>
            <?php endif; ?>
        <?php endif; ?>

        <!-- Mouse Scroll Indicator -->
        <div class="hs-scroll">
            <div class="hs-scroll-mouse"></div>
            <span>SCROLL</span>
        </div>
    </div>
</section>


<!-- ════════════════════════════════════════════════════
     SECTION 2 – STATS
════════════════════════════════════════════════════ -->
<section id="stats">
    <div class="section-grid-bg" style="opacity:0.15;"></div>
    <div class="container" style="position:relative;z-index:1;">

        <div style="text-align:center;margin-bottom:48px;" data-aos="fade-up">
            <div class="section-label" style="justify-content:center;">THE BLACK FLEET BY NUMBERS</div>
        </div>

        <div class="stats-grid">

            <!-- Founded -->
            <div class="stat-card" data-aos="fade-up" data-aos-delay="50">
                <div class="stat-number" data-counter="2020">2020</div>
                <div class="stat-label">Founded</div>
            </div>

            <!-- Region (static) -->
            <div class="stat-card" data-aos="fade-up" data-aos-delay="100">
                <div class="stat-number" style="font-size:clamp(1.4rem,3vw,2rem);letter-spacing:1px;">South Asia</div>
                <div class="stat-label">Region</div>
            </div>

            <!-- Total Winnings -->
            <div class="stat-card" data-aos="fade-up" data-aos-delay="150">
                <div class="stat-number" data-counter="239000" data-prefix="$" data-suffix="+">$0+</div>
                <div class="stat-label">Total Winnings</div>
            </div>

            <!-- Championship Titles -->
            <div class="stat-card" data-aos="fade-up" data-aos-delay="200">
                <div class="stat-number" data-counter="11" data-suffix="+">0+</div>
                <div class="stat-label">Championship Titles</div>
            </div>

            <!-- Tournament Placements -->
            <div class="stat-card" data-aos="fade-up" data-aos-delay="250">
                <div class="stat-number" data-counter="46" data-suffix="+">0+</div>
                <div class="stat-label">Tournament Placements</div>
            </div>

            <!-- Top 3 Finishes -->
            <div class="stat-card" data-aos="fade-up" data-aos-delay="300">
                <div class="stat-number" data-counter="21" data-suffix="+">0+</div>
                <div class="stat-label">Top 3 Finishes</div>
            </div>

        </div>
    </div>
</section>


<!-- ════════════════════════════════════════════════════
     SECTION 3 – FEATURED TEAM
════════════════════════════════════════════════════ -->
<section class="section" style="background:var(--black);position:relative;overflow:hidden;">
    <div class="section-number">03</div>

    <div class="container" style="position:relative;z-index:1;">
        <div style="text-align:center;margin-bottom:60px;" data-aos="fade-up">
            <div class="section-label" style="justify-content:center;">MEET THE FLEET</div>
            <h2 class="section-title">FREE FIRE MAX <span>ROSTER</span></h2>
            <p class="section-subtitle" style="margin:0 auto;">
                Elite players forged in competition. Every member of the Fleet brings world-class skill and relentless determination to the battlefield.
            </p>
        </div>

        <?php if (!empty($players)): ?>
        <div class="player-grid" data-aos="fade-up" data-aos-delay="100">
            <?php foreach ($players as $i => $player):
                $statusClass = match(strtolower($player['status'] ?? '')) {
                    'active' => 'status-active',
                    'igl'    => 'status-igl',
                    default  => 'status-inactive'
                };
                $statusLabel = strtolower($player['status'] ?? '') === 'igl' ? 'IGL' : ucfirst($player['status'] ?? 'Active');
                $achievements_list = !empty($player['achievements']) ? explode(',', $player['achievements']) : [];
            ?>
            <div class="player-card" data-aos="fade-up" data-aos-delay="<?= 80 + ($i * 60) ?>">
                <div class="player-card-image">
                    <?php 
                    $player_img_path = resolve_project_image($player['image_url'], "players - index: game_tag={$player['game_tag']}");
                    if ($player_img_path): ?>
                        <img src="<?= BASE_URL . '/' . htmlspecialchars($player_img_path) ?>"
                             alt="<?= htmlspecialchars($player['game_tag'] ?? '') ?>"
                             loading="lazy">
                    <?php else: ?>
                        <div class="player-img-placeholder">
                            <i class="fas fa-user-secret"></i>
                            <span>Official Image Coming Soon</span>
                        </div>
                    <?php endif; ?>
                    <span class="player-card-status <?= $statusClass ?>"><?= $statusLabel ?></span>
                </div>
                <div class="player-card-body">
                    <div class="player-card-tag"><?= htmlspecialchars($player['game_tag'] ?? '') ?></div>
                    <div class="player-card-name"><?= htmlspecialchars($player['real_name'] ?? '') ?></div>
                    <?php if (!empty($player['role'])): ?>
                    <span class="player-card-role"><?= htmlspecialchars($player['role']) ?></span>
                    <?php endif; ?>
                    <?php if (!empty($achievements_list)): ?>
                    <div class="player-card-achievements">
                        <?php foreach (array_slice($achievements_list, 0, 3) as $ach): ?>
                        <span class="achievement-badge"><?= htmlspecialchars(trim($ach)) ?></span>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php else: ?>
        <!-- Empty State -->
        <div style="text-align:center;padding:60px 24px;" data-aos="fade-up">
            <div style="width:80px;height:80px;border-radius:50%;background:var(--glass-bg-md);border:1px solid var(--gold-border);display:flex;align-items:center;justify-content:center;margin:0 auto 20px;font-size:2rem;">⚓</div>
            <p style="color:var(--gray-mid);font-size:0.9rem;">The crew is assembling. Check back soon.</p>
        </div>
        <?php endif; ?>

        <div style="text-align:center;margin-top:48px;" data-aos="fade-up" data-aos-delay="200">
            <a href="<?= BASE_URL ?>/team" class="btn btn-gold btn-lg">
                <i class="fas fa-users"></i> View Full Roster
            </a>
        </div>
    </div>
</section>


<?php if (false): ?>
<!-- ════════════════════════════════════════════════════
     SECTION 4 – CONTENT CREW (FEATURED CREATOR)
════════════════════════════════════════════════════ -->
<section id="content-crew-section" class="section" style="background:var(--black);position:relative;overflow:hidden;">

    <!-- Ambient background layers -->
    <div class="cc-bg-grid"></div>
    <div class="cc-bg-glow-left"></div>
    <div class="cc-bg-glow-right"></div>
    <div class="section-number" style="opacity:0.025;">04</div>

    <!-- Scrolling ticker strip -->
    <div class="cc-ticker-strip" aria-hidden="true">
        <div class="cc-ticker-track">
            <?php for ($t = 0; $t < 6; $t++): ?>
            <span>CONTENT CREW</span><span class="cc-ticker-dot">✦</span>
            <span>OFFICIAL CREATOR</span><span class="cc-ticker-dot">✦</span>
            <span>THE BLACK FLEET</span><span class="cc-ticker-dot">✦</span>
            <span>FREE FIRE MAX</span><span class="cc-ticker-dot">✦</span>
            <?php endfor; ?>
        </div>
    </div>

    <div class="container" style="position:relative;z-index:2;">

        <?php
        $featured_creator  = $creators[0] ?? null;
        $creator_img_path  = null;
        if ($featured_creator) {
            $creator_img_path = resolve_project_image($featured_creator['image_url'], "creators - index: name={$featured_creator['name']}");
        }
        $cr_name    = $featured_creator ? strtoupper($featured_creator['game_tag'] ?? $featured_creator['name']) : 'MANISH LIVE';
        $cr_bio     = $featured_creator['bio'] ?? 'Official TG content creator known for high-energy Free Fire streams and community-driven content. Representing The Black Fleet across all digital platforms.';
        $cr_yt      = $featured_creator['youtube_url']  ?? SOCIAL_YOUTUBE;
        $cr_ig      = $featured_creator['instagram_url'] ?? SOCIAL_INSTAGRAM;
        $cr_tw      = $featured_creator['twitter_url']  ?? '';
        ?>

        <div class="cc-layout">

            <!-- ── LEFT: Cinematic Creator Card ── -->
            <div class="cc-visual">

                <!-- Corner accent lines -->
                <span class="cc-corner cc-corner-tl" aria-hidden="true"></span>
                <span class="cc-corner cc-corner-br" aria-hidden="true"></span>

                <!-- Creator image / placeholder -->
                <div class="cc-visual-inner" data-aos="fade-right" data-aos-duration="900">
                    <?php if ($creator_img_path): ?>
                        <img
                            src="<?= BASE_URL . '/' . htmlspecialchars($creator_img_path) ?>"
                            alt="<?= htmlspecialchars($cr_name) ?>"
                            class="cc-creator-img"
                            loading="lazy">
                        <!-- Overlay only when real image exists -->
                        <div class="cc-visual-overlay">
                            <div class="cc-overlay-name"><?= htmlspecialchars($cr_name) ?></div>
                            <div class="cc-overlay-sub">OFFICIAL TG CONTENT CREATOR</div>
                        </div>
                    <?php else: ?>
                        <!-- Stylised placeholder -->
                        <div class="cc-placeholder-inner">
                            <div class="cc-placeholder-glow"></div>
                            <i class="fas fa-video cc-placeholder-icon"></i>
                            <div class="cc-placeholder-name"><?= htmlspecialchars($cr_name) ?></div>
                            <div class="cc-placeholder-role">OFFICIAL TG CONTENT CREATOR</div>
                        </div>
                    <?php endif; ?>

                    <!-- YouTube pill (top-right) -->
                    <?php if (!empty($cr_yt)): ?>
                    <a href="<?= htmlspecialchars($cr_yt) ?>" target="_blank" rel="noopener" class="cc-yt-pill" title="Watch on YouTube">
                        <i class="fab fa-youtube"></i>
                        <span>YouTube</span>
                    </a>
                    <?php endif; ?>
                </div>

                <!-- Floating stat badges (outside inner so they overflow the card edge) -->
                <div class="cc-badge cc-badge-tl">
                    <i class="fas fa-broadcast-tower"></i>
                    <span>LIVE STREAMS</span>
                </div>
                <div class="cc-badge cc-badge-br">
                    <i class="fas fa-users"></i>
                    <span>COMMUNITY</span>
                </div>
            </div>

            <!-- ── RIGHT: Creator Info Panel ── -->
            <div class="cc-info" data-aos="fade-left" data-aos-duration="900" data-aos-delay="120">

                <!-- Section eyebrow -->
                <div class="section-label cc-section-label">CONTENT CREW</div>

                <!-- Creator name -->
                <h2 class="cc-title">
                    <?php
                    $parts = explode(' ', $cr_name, 2);
                    echo htmlspecialchars($parts[0]);
                    if (!empty($parts[1])) echo ' <span>' . htmlspecialchars($parts[1]) . '</span>';
                    ?>
                </h2>

                <!-- Accent divider -->
                <div class="cc-divider"></div>

                <!-- Bio text -->
                <p class="cc-bio"><?= htmlspecialchars($cr_bio) ?></p>

                <!-- Creator stat pills -->
                <div class="cc-stats-row">
                    <div class="cc-stat-pill">
                        <i class="fas fa-fire" style="color:var(--gold);"></i>
                        <span>Free Fire MAX</span>
                    </div>
                    <div class="cc-stat-pill">
                        <i class="fas fa-anchor" style="color:var(--gold);"></i>
                        <span>The Black Fleet</span>
                    </div>
                    <div class="cc-stat-pill">
                        <i class="fas fa-star" style="color:var(--gold);"></i>
                        <span>Official Creator</span>
                    </div>
                </div>

                <!-- Platform badges -->
                <div class="creator-platform-badges cc-platform-badges">
                    <?php if (!empty($cr_yt)): ?>
                    <a href="<?= htmlspecialchars($cr_yt) ?>" target="_blank" rel="noopener" class="creator-platform-badge cc-platform-yt">
                        <i class="fab fa-youtube" style="color:#FF0000;"></i>
                        <span>YouTube</span>
                    </a>
                    <?php endif; ?>
                    <?php if (!empty($cr_ig)): ?>
                    <a href="<?= htmlspecialchars($cr_ig) ?>" target="_blank" rel="noopener" class="creator-platform-badge">
                        <i class="fab fa-instagram" style="color:#E4405F;"></i>
                        <span>Instagram</span>
                    </a>
                    <?php endif; ?>
                    <?php if (!empty($cr_tw)): ?>
                    <a href="<?= htmlspecialchars($cr_tw) ?>" target="_blank" rel="noopener" class="creator-platform-badge">
                        <i class="fab fa-x-twitter" style="color:#fff;"></i>
                        <span>Twitter / X</span>
                    </a>
                    <?php endif; ?>
                </div>

                <!-- CTA buttons -->
                <div class="cc-cta-group">
                    <?php if (!empty($cr_yt)): ?>
                    <a href="<?= htmlspecialchars($cr_yt) ?>" target="_blank" rel="noopener" class="btn btn-red cc-btn-watch">
                        <i class="fab fa-youtube"></i> Watch Now
                    </a>
                    <?php endif; ?>
                    <a href="<?= BASE_URL ?>/team" class="btn btn-ghost cc-btn-meet">
                        <i class="fas fa-arrow-right"></i> Meet All Creators
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>
<?php endif; ?>


<!-- ════════════════════════════════════════════════════
     SECTION 5 – HALL OF GLORY PREVIEW
════════════════════════════════════════════════════ -->
<section class="section" style="background:var(--black);position:relative;overflow:hidden;">
    <div class="section-number">04</div>

    <!-- Gold radial glow -->
    <div style="position:absolute;inset:0;background:radial-gradient(ellipse 70% 50% at 50% 50%,rgba(245,197,66,0.04) 0%,transparent 70%);pointer-events:none;"></div>

    <div class="container" style="position:relative;z-index:1;">
        <div style="text-align:center;margin-bottom:60px;" data-aos="fade-up">
            <div class="section-label" style="justify-content:center;">HALL OF GLORY</div>
            <h2 class="section-title">OUR <span>CHAMPIONSHIPS</span></h2>
            <p class="section-subtitle" style="margin:0 auto;">
                Proof that the Black Fleet conquers every ocean it sails. A legacy built on sweat, strategy, and sheer dominance.
            </p>
        </div>

        <?php if (!empty($achievements)): 
            $category_colors = [
                'Major'         => ['border' => 'rgba(245,197,66,0.5)', 'bg' => 'rgba(245,197,66,0.08)', 'color' => '#F5C542'],
                'International' => ['border' => 'rgba(214,40,40,0.5)',  'bg' => 'rgba(214,40,40,0.08)',  'color' => '#D62828'],
                'Online'        => ['border' => 'rgba(74,222,128,0.4)', 'bg' => 'rgba(74,222,128,0.08)', 'color' => '#4ade80'],
                'LAN'           => ['border' => 'rgba(189,189,189,0.3)','bg' => 'rgba(189,189,189,0.06)','color' => '#BDBDBD'],
                'Minor'         => ['border' => 'rgba(251,191,36,0.3)', 'bg' => 'rgba(251,191,36,0.06)', 'color' => '#fbbf24'],
            ];
        ?>
        <div class="glory-grid" style="display:grid; grid-template-columns:repeat(auto-fit, minmax(280px, 360px)); justify-content:center; gap:24px;">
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
                 style="border-color:<?= $colors['border'] ?>; padding: 24px; display: flex; flex-direction: column; position: relative; text-align: left;"
                 data-aos="fade-up"
                 data-aos-delay="<?= 80 + ($i * 100) ?>">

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
        <?php endif; ?>

        <div style="text-align:center;margin-top:48px;" data-aos="fade-up" data-aos-delay="200">
            <a href="<?= BASE_URL ?>/achievements" class="btn btn-outline btn-lg">
                <i class="fas fa-trophy"></i> View All Titles
            </a>
        </div>
    </div>
</section>


<!-- ════════════════════════════════════════════════════
     SECTION 6 – CAPTAIN'S STORE PREVIEW
════════════════════════════════════════════════════ -->
<section class="section" style="background:var(--black-2);position:relative;overflow:hidden;">
    <div class="section-grid-bg"></div>
    <div class="section-number">05</div>

    <div class="container" style="position:relative;z-index:1;">
        <div style="text-align:center;margin-bottom:60px;" data-aos="fade-up">
            <div class="section-label" style="justify-content:center;">CAPTAIN'S STORE</div>
            <h2 class="section-title">GEAR UP <span>FLEET</span></h2>
            <p class="section-subtitle" style="margin:0 auto;">
                Represent the Black Fleet in style. Official TG merchandise crafted for champions and fans who live the esports life.
            </p>
        </div>

        <?php if (!empty($products)): ?>
        <div class="store-grid" style="display:grid; grid-template-columns:repeat(auto-fit, minmax(220px, 280px)); justify-content:center; gap:24px;">
            <?php foreach ($products as $i => $product):
                $salePrice   = !empty($product['sale_price']) ? floatval($product['sale_price']) : null;
                $price       = floatval($product['price'] ?? 0);
                $discount    = ($salePrice && $price > 0) ? round((($price - $salePrice) / $price) * 100) : 0;
                $product_images = explode(',', $product['images'] ?? '');
                $main_img = !empty($product_images[0]) ? BASE_URL . '/' . trim($product_images[0]) : '';
            ?>
            <div class="product-card" data-aos="fade-up" data-aos-delay="<?= 60 + ($i * 80) ?>" style="background:rgba(25,25,25,0.45);backdrop-filter:blur(12px);-webkit-backdrop-filter:blur(12px);border:1px solid rgba(245,197,66,0.15);border-radius:20px;overflow:hidden;transition:all 0.3s;display:flex;flex-direction:column;justify-content:space-between;height:100%;">
                <div>
                    <!-- Product Image Link -->
                    <a href="<?= BASE_URL ?>/store/<?= htmlspecialchars($product['slug']) ?>" style="display:block;background:linear-gradient(135deg,#121212 0%,#1a1a1a 100%);overflow:hidden;aspect-ratio:1.1;display:flex;align-items:center;justify-content:center;position:relative;">
                        <?php if (!empty($main_img)): ?>
                        <img src="<?= $main_img ?>" alt="<?= htmlspecialchars($product['name']) ?>" loading="lazy" style="width:100%;height:100%;object-fit:cover;transition:transform 0.4s ease;" class="store-product-img">
                        <?php else: ?>
                        <span style="font-size:3.5rem;">👕</span>
                        <?php endif; ?>
                        
                        <?php if ($salePrice): ?>
                        <span class="product-badge" style="position:absolute;top:12px;left:12px;font-size:0.7rem;padding:4px 10px;"><?= $discount ?>% OFF</span>
                        <?php endif; ?>
                    </a>
                    
                    <!-- Product Title/Category -->
                    <div class="product-card-body" style="padding:20px;">
                        <div class="product-category" style="font-size:0.7rem;color:var(--gold);letter-spacing:2px;font-weight:700;margin-bottom:6px;text-transform:uppercase;">TG OFFICIAL GEAR</div>
                        <a href="<?= BASE_URL ?>/store/<?= htmlspecialchars($product['slug']) ?>" style="text-decoration:none;">
                            <h3 class="product-name" style="font-family:var(--font-sub);font-size:1.15rem;font-weight:700;color:var(--white);margin-bottom:8px;line-height:1.3;transition:color 0.2s;" onmouseover="this.style.color='var(--gold)'" onmouseout="this.style.color='var(--white)'"><?= htmlspecialchars($product['name']) ?></h3>
                        </a>
                        <div class="product-price" style="font-size:1.25rem;font-weight:800;color:var(--gold);font-family:'Bebas Neue',sans-serif;letter-spacing:0.5px;margin-top:10px;">
                            <?php if ($salePrice): ?>
                                <span class="price-current">₹<?= number_format($salePrice, 0) ?></span>
                                <span class="price-original" style="font-size:0.85rem;text-decoration:line-through;color:var(--gray-dark);margin-left:8px;">₹<?= number_format($price, 0) ?></span>
                            <?php else: ?>
                                <span class="price-current">₹<?= number_format($price, 0) ?></span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <div style="padding:0 20px 20px;">
                    <!-- Action Buttons -->
                    <div style="display:flex;gap:8px;align-items:center;">
                        <a href="<?= BASE_URL ?>/store/<?= htmlspecialchars($product['slug']) ?>" class="btn btn-outline btn-sm" style="flex:1;text-align:center;font-size:0.75rem;padding:8px 10px;">
                            Details
                        </a>
                        <button class="btn btn-gold btn-sm" style="flex-shrink:0;width:38px;height:38px;display:flex;align-items:center;justify-content:center;border-radius:8px;padding:0;"
                                data-add-cart
                                data-product-id="<?= (int)($product['id'] ?? 0) ?>"
                                data-product-name="<?= htmlspecialchars($product['name'] ?? '') ?>"
                                data-product-price="<?= $salePrice ?? $price ?>"
                                data-product-image="<?= htmlspecialchars($main_img) ?>">
                            <i class="fas fa-shopping-bag" style="font-size:0.85rem;"></i>
                        </button>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php else: ?>
        <!-- Placeholder Products -->
        <div class="store-grid" style="display:grid; grid-template-columns:repeat(auto-fit, minmax(220px, 280px)); justify-content:center; gap:24px;">
            <?php
            $placeholder_products = [
                ['name' => 'TG Jersey – Season 2026', 'category' => 'Apparel',  'price' => '1299', 'emoji' => '👕'],
                ['name' => 'Black Fleet Hoodie',       'category' => 'Apparel',  'price' => '1899', 'emoji' => '🧥'],
                ['name' => 'TG Mousepad XL',           'category' => 'Gear',     'price' => '699',  'emoji' => '🖱️'],
                ['name' => 'Fleet Cap – Gold Edition', 'category' => 'Headwear', 'price' => '599',  'emoji' => '🧢'],
            ];
            foreach ($placeholder_products as $i => $p):
            ?>
            <div class="product-card" data-aos="fade-up" data-aos-delay="<?= 60 + ($i * 80) ?>">
                <div class="product-card-image">
                    <div style="aspect-ratio:1/1;background:linear-gradient(135deg,var(--black-3),var(--black-4));display:flex;flex-direction:column;align-items:center;justify-content:center;gap:12px;">
                        <span style="font-size:3.5rem;"><?= $p['emoji'] ?></span>
                        <span style="font-size:0.65rem;letter-spacing:3px;text-transform:uppercase;color:var(--gray-dark);">TG Official</span>
                    </div>
                </div>
                <div class="product-card-body">
                    <div class="product-category"><?= $p['category'] ?></div>
                    <div class="product-name"><?= $p['name'] ?></div>
                    <div class="product-price">
                        <span class="price-current">₹<?= $p['price'] ?></span>
                    </div>
                    <button class="btn btn-gold btn-full btn-sm" style="margin-top:16px;">
                        <i class="fas fa-shopping-bag"></i> Add to Cart
                    </button>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <div style="text-align:center;margin-top:48px;" data-aos="fade-up" data-aos-delay="200">
            <a href="<?= BASE_URL ?>/store" class="btn btn-gold btn-lg">
                <i class="fas fa-store"></i> Visit Store
            </a>
        </div>
    </div>
</section>


<!-- ════════════════════════════════════════════════════
     COMMAND CENTER – THE LEADERSHIP
════════════════════════════════════════════════════ -->
<section class="cmd-leadership-section">
    <div class="container" style="position:relative;z-index:1;">

        <!-- Header -->
        <div style="text-align:center;margin-bottom:60px;" data-aos="fade-up">
            <div class="section-label" style="justify-content:center;">COMMAND CENTER</div>
            <h2 class="section-title">THE <span>LEADERSHIP</span></h2>
            <p class="section-subtitle" style="margin:0 auto;max-width:680px;">
                The minds behind Total Gaming Esports — driving our vision, strategy, competitive success, and community growth.
            </p>
        </div>

        <?php
        if (empty($staff)) {
            $staff = [
                [
                    'name'             => 'Ajendra Variya',
                    'game_tag'         => 'AJJUBHAI94',
                    'role'             => 'Founder & Owner',
                    'image_url'        => '',
                    'bio'              => 'Founder of Total Gaming Esports and one of India\'s most influential gaming creators. Leads the organization\'s vision, competitive growth, and long-term strategy.',
                    'social_instagram' => 'https://www.instagram.com/totalgaming_official/',
                    'social_youtube'   => 'https://www.youtube.com/@TotalGaming00',
                ],
                [
                    'name'             => 'Ajay Sharma',
                    'game_tag'         => 'FOZYAJAY',
                    'role'             => 'Co-Founder',
                    'image_url'        => '',
                    'bio'              => 'Co-Founder of Total Gaming Esports and active professional player. Supports organizational development, roster growth, community engagement, and competitive operations.',
                    'social_instagram' => 'https://www.instagram.com/fozyajay/',
                ],
                [
                    'name'      => 'Satish Raj',
                    'game_tag'  => 'SATTY',
                    'role'      => 'Manager',
                    'image_url' => '',
                    'bio'       => 'Oversees daily operations, team management, partnerships, and organizational coordination.',
                ],
            ];
        }
        ?>

        <!-- Executive Cards Grid -->
        <div class="cmd-grid">
            <?php foreach ($staff as $si => $member):
                $m_name = $member['name'] ?? $member['real_name'] ?? '';
                $m_tag  = $member['game_tag'] ?? $member['ign'] ?? $m_name;
                $m_role = $member['role'] ?? 'Leadership';
                $m_bio  = $member['bio'] ?? $member['biography'] ?? '';
                $m_img  = $member['image_url'] ?? $member['profile_image'] ?? '';

                $socials = [];
                if (!empty($member['social_links'])) {
                    $socials = is_array($member['social_links']) ? $member['social_links'] : json_decode($member['social_links'], true);
                }
                $yt_url = $member['social_youtube'] ?? $socials['youtube'] ?? '';
                $ig_url = $member['social_instagram'] ?? $socials['instagram'] ?? '';
                $tw_url = $member['social_twitter'] ?? $socials['twitter'] ?? '';

                $initials = implode('', array_map(fn($w) => $w[0], array_slice(explode(' ', $m_name ?: $m_tag), 0, 2)));

                $badgeIcon = match($m_role) {
                    'Founder & Owner' => 'fa-crown',
                    'Co-Founder'      => 'fa-shield-halved',
                    'Manager'         => 'fa-chart-line',
                    default           => 'fa-star',
                };

                $badges = match($m_role) {
                    'Founder & Owner' => ['Founder', 'Leadership', 'Verified'],
                    'Co-Founder'      => ['Management', 'Leadership', 'Verified'],
                    default           => ['Management', 'Operations'],
                };

                $roleExtras = match($m_role) {
                    'Founder & Owner' => [
                        ['icon' => 'fa-crown',     'label' => 'Founder'],
                        ['icon' => 'fa-gamepad',   'label' => 'Player'],
                        ['icon' => 'fa-video',     'label' => 'Creator'],
                    ],
                    'Co-Founder' => [
                        ['icon' => 'fa-handshake',  'label' => 'Co-Founder'],
                        ['icon' => 'fa-crosshairs', 'label' => 'Pro Player'],
                        ['icon' => 'fa-users-gear', 'label' => 'Growth'],
                    ],
                    default => [
                        ['icon' => 'fa-chart-line', 'label' => 'Strategy'],
                        ['icon' => 'fa-cogs',       'label' => 'Ops'],
                        ['icon' => 'fa-shield-alt', 'label' => 'Guard'],
                    ],
                };
            ?>
            <div class="cmd-card" data-aos="fade-up" data-aos-delay="<?= $si * 100 ?>">
                <div>
                    <!-- Avatar -->
                    <div class="cmd-avatar-container">
                        <div class="cmd-avatar-inner">
                            <?php
                            $staff_img_path   = resolve_project_image($m_img, "staff: name={$m_name}");
                            $is_personal_photo = !empty($staff_img_path)
                                && !str_contains(strtolower($staff_img_path), 'logo')
                                && !str_contains(strtolower($staff_img_path), 'placeholder');
                            if ($is_personal_photo): ?>
                                <img src="<?= BASE_URL . '/' . htmlspecialchars($staff_img_path) ?>"
                                     alt="<?= htmlspecialchars($m_name) ?>"
                                     loading="lazy">
                            <?php else: ?>
                                <span class="cmd-avatar-initials"><?= strtoupper($initials) ?></span>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Badges -->
                    <div class="cmd-badges-strip">
                        <span class="cmd-tag-badge">
                            <i class="fas <?= $badgeIcon ?>"></i> <?= htmlspecialchars($m_role) ?>
                        </span>
                        <?php foreach ($badges as $bg): ?>
                        <span class="cmd-tag-badge <?= $bg === 'Verified' ? 'cmd-tag-verified' : '' ?>">
                            <?= $bg === 'Verified' ? '<i class="fas fa-check-circle"></i>' : '' ?> <?= $bg ?>
                        </span>
                        <?php endforeach; ?>
                    </div>

                    <!-- Name -->
                    <h3 class="cmd-name-alias"><?= htmlspecialchars(strtoupper($m_tag)) ?></h3>
                    <div class="cmd-real-name"><?= htmlspecialchars($m_name) ?></div>
                    <div class="cmd-divider"></div>

                    <!-- Bio -->
                    <p class="cmd-bio"><?= htmlspecialchars($m_bio) ?></p>
                </div>

                <!-- Socials & Role Extras -->
                <div>
                    <?php if (!empty($yt_url) || !empty($ig_url) || !empty($tw_url)): ?>
                    <div style="display:flex;justify-content:center;gap:12px;margin-bottom:14px;">
                        <?php if ($yt_url): ?>
                            <a href="<?= htmlspecialchars($yt_url) ?>" target="_blank" rel="noopener" aria-label="YouTube"
                               style="width:36px;height:36px;border-radius:50%;background:rgba(255,255,255,0.05);border:1px solid rgba(245,197,66,0.2);display:flex;align-items:center;justify-content:center;color:#F5C542;transition:all 0.3s;"
                               onmouseover="this.style.background='#FF0000';this.style.color='#FFF';"
                               onmouseout="this.style.background='rgba(255,255,255,0.05)';this.style.color='#F5C542';">
                                <i class="fab fa-youtube"></i>
                            </a>
                        <?php endif; ?>
                        <?php if ($ig_url): ?>
                            <a href="<?= htmlspecialchars($ig_url) ?>" target="_blank" rel="noopener" aria-label="Instagram"
                               style="width:36px;height:36px;border-radius:50%;background:rgba(255,255,255,0.05);border:1px solid rgba(245,197,66,0.2);display:flex;align-items:center;justify-content:center;color:#F5C542;transition:all 0.3s;"
                               onmouseover="this.style.background='#E4405F';this.style.color='#FFF';"
                               onmouseout="this.style.background='rgba(255,255,255,0.05)';this.style.color='#F5C542';">
                                <i class="fab fa-instagram"></i>
                            </a>
                        <?php endif; ?>
                        <?php if ($tw_url): ?>
                            <a href="<?= htmlspecialchars($tw_url) ?>" target="_blank" rel="noopener" aria-label="Twitter/X"
                               style="width:36px;height:36px;border-radius:50%;background:rgba(255,255,255,0.05);border:1px solid rgba(245,197,66,0.2);display:flex;align-items:center;justify-content:center;color:#F5C542;transition:all 0.3s;"
                               onmouseover="this.style.background='#FFFFFF';this.style.color='#000';"
                               onmouseout="this.style.background='rgba(255,255,255,0.05)';this.style.color='#F5C542';">
                                <i class="fab fa-x-twitter"></i>
                            </a>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>

                    <div class="cmd-extras-row">
                        <?php foreach ($roleExtras as $extra): ?>
                        <div class="cmd-extra-item">
                            <i class="fas <?= $extra['icon'] ?>"></i>
                            <span><?= $extra['label'] ?></span>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <!-- Stats Strip -->
        <div class="cmd-stats-container" data-aos="fade-up" data-aos-delay="200">
            <div class="cmd-stat-box">
                <div class="cmd-stat-number">5+</div>
                <div class="cmd-stat-label">Command Members</div>
            </div>
            <div class="cmd-stat-box">
                <div class="cmd-stat-number">2020</div>
                <div class="cmd-stat-label">Established</div>
            </div>
            <div class="cmd-stat-box">
                <div class="cmd-stat-number">11+</div>
                <div class="cmd-stat-label">Championship Titles</div>
            </div>
            <div class="cmd-stat-box">
                <div class="cmd-stat-number">3+</div>
                <div class="cmd-stat-label">Active Divisions</div>
            </div>
        </div>

    </div>
</section>




<!-- ════════════════════════════════════════════════════
     SECTION 7 – PARTNER SHOWCASE
════════════════════════════════════════════════════ -->
<section class="section" style="background:var(--black);position:relative;overflow:hidden;">
    <div style="position:absolute;inset:0;background:radial-gradient(ellipse 60% 50% at 50% 50%,rgba(245,197,66,0.03) 0%,transparent 70%);pointer-events:none;"></div>
    <div class="section-number">06</div>

    <div class="container" style="position:relative;z-index:1;">
        <div style="text-align:center;margin-bottom:60px;" data-aos="fade-up">
            <div class="section-label" style="justify-content:center;">ALLIES</div>
            <h2 class="section-title">OUR <span>PARTNERS</span></h2>
            <p class="section-subtitle" style="margin:0 auto;">
                The allies who power the Fleet. World-class brands standing alongside India's premier esports organization.
            </p>
        </div>

        <!-- Featured Partner -->
        <div style="max-width:480px;margin:0 auto 48px;" data-aos="zoom-in" data-aos-delay="100">
            <div style="background:var(--glass-bg);border:2px solid var(--gold-border);border-radius:24px;padding:48px 40px;text-align:center;position:relative;overflow:hidden;box-shadow:var(--shadow-gold);">
                <!-- Gold glow top -->
                <div style="position:absolute;top:-1px;left:50%;transform:translateX(-50%);width:60%;height:2px;background:linear-gradient(90deg,transparent,var(--gold),transparent);"></div>
                <div class="badge badge-gold" style="margin-bottom:20px;">Title Partner</div>
                <div style="font-family:'Bebas Neue',sans-serif;font-size:4rem;letter-spacing:6px;color:var(--white);line-height:1;text-shadow:0 0 40px rgba(245,197,66,0.2);margin-bottom:16px;">iQOO</div>
                <div style="font-size:0.75rem;letter-spacing:3px;text-transform:uppercase;color:var(--gold);opacity:0.8;margin-bottom:24px;">Official Gaming Partner</div>
                <p style="font-size:0.85rem;color:var(--gray-mid);line-height:1.6;">
                    Powering the Fleet with next-gen gaming technology. iQOO and Total Gaming Esports – pushing the limits together.
                </p>
            </div>
        </div>

        <!-- Partner Swiper -->
        <div class="swiper partner-swiper" data-aos="fade-up" data-aos-delay="150">
            <div class="swiper-wrapper">
                <!-- Slide: iQOO -->
                <div class="swiper-slide">
                    <div class="partner-logo-wrap" style="border-color:var(--gold-border);">
                        <div style="font-family:'Bebas Neue',sans-serif;font-size:2rem;letter-spacing:4px;color:var(--gold);">iQOO</div>
                    </div>
                </div>
                <!-- Additional partner placeholder slides -->
                <div class="swiper-slide">
                    <div class="partner-logo-wrap">
                        <div style="text-align:center;">
                            <i class="fas fa-handshake" style="font-size:1.5rem;color:var(--gray-dark);display:block;margin-bottom:8px;"></i>
                            <div style="font-size:0.7rem;letter-spacing:2px;text-transform:uppercase;color:var(--gray-dark);">Partner Slot</div>
                        </div>
                    </div>
                </div>
                <div class="swiper-slide">
                    <div class="partner-logo-wrap">
                        <div style="text-align:center;">
                            <i class="fas fa-handshake" style="font-size:1.5rem;color:var(--gray-dark);display:block;margin-bottom:8px;"></i>
                            <div style="font-size:0.7rem;letter-spacing:2px;text-transform:uppercase;color:var(--gray-dark);">Partner Slot</div>
                        </div>
                    </div>
                </div>
                <div class="swiper-slide">
                    <div class="partner-logo-wrap">
                        <div style="text-align:center;">
                            <i class="fas fa-handshake" style="font-size:1.5rem;color:var(--gray-dark);display:block;margin-bottom:8px;"></i>
                            <div style="font-size:0.7rem;letter-spacing:2px;text-transform:uppercase;color:var(--gray-dark);">Partner Slot</div>
                        </div>
                    </div>
                </div>
                <div class="swiper-slide">
                    <div class="partner-logo-wrap">
                        <div style="text-align:center;">
                            <i class="fas fa-handshake" style="font-size:1.5rem;color:var(--gray-dark);display:block;margin-bottom:8px;"></i>
                            <div style="font-size:0.7rem;letter-spacing:2px;text-transform:uppercase;color:var(--gray-dark);">Partner Slot</div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="swiper-pagination" style="margin-top:24px;position:relative;"></div>
        </div>

        <div style="text-align:center;margin-top:48px;" data-aos="fade-up" data-aos-delay="200">
            <a href="<?= BASE_URL ?>/partners" class="btn btn-outline btn-lg">
                <i class="fas fa-handshake"></i> Become an Ally
            </a>
        </div>
    </div>
</section>


<!-- ════════════════════════════════════════════════════
     SECTION 8 – JOIN THE FLEET CTA
════════════════════════════════════════════════════ -->
<section id="fleet-cta">
    <!-- Decorative grid -->
    <div class="section-grid-bg" style="opacity:0.1;"></div>

    <!-- Corner accent lines -->
    <div style="position:absolute;top:40px;left:40px;width:60px;height:60px;border-top:2px solid var(--gold-border);border-left:2px solid var(--gold-border);"></div>
    <div style="position:absolute;top:40px;right:40px;width:60px;height:60px;border-top:2px solid var(--gold-border);border-right:2px solid var(--gold-border);"></div>
    <div style="position:absolute;bottom:40px;left:40px;width:60px;height:60px;border-bottom:2px solid var(--gold-border);border-left:2px solid var(--gold-border);"></div>
    <div style="position:absolute;bottom:40px;right:40px;width:60px;height:60px;border-bottom:2px solid var(--gold-border);border-right:2px solid var(--gold-border);"></div>

    <div class="container" style="position:relative;z-index:1;">

        <!-- Anchor icon -->
        <div style="text-align:center;margin-bottom:24px;" data-aos="zoom-in">
            <span style="font-size:3rem;display:block;opacity:0.15;">⚓</span>
        </div>

        <div class="section-label" style="justify-content:center;margin-bottom:24px;" data-aos="fade-up">
            THE BLACK FLEET
        </div>

        <h2 class="fleet-cta-title" data-aos="fade-up" data-aos-delay="100">
            JOIN THE <span>FLEET</span>
        </h2>

        <p class="fleet-cta-subtitle" data-aos="fade-up" data-aos-delay="200">
            Be part of India's most ambitious esports community
        </p>

        <!-- Stat mini-bar -->
        <div style="display:flex;justify-content:center;gap:48px;margin-bottom:48px;flex-wrap:wrap;" data-aos="fade-up" data-aos-delay="280">
            <div style="text-align:center;">
                <div style="font-family:'Bebas Neue',sans-serif;font-size:2rem;color:var(--gold);">10K+</div>
                <div style="font-size:0.65rem;letter-spacing:3px;text-transform:uppercase;color:var(--gray-mid);">Community</div>
            </div>
            <div style="width:1px;background:var(--black-5);"></div>
            <div style="text-align:center;">
                <div style="font-family:'Bebas Neue',sans-serif;font-size:2rem;color:var(--gold);">50+</div>
                <div style="font-size:0.65rem;letter-spacing:3px;text-transform:uppercase;color:var(--gray-mid);">Tournaments</div>
            </div>
            <div style="width:1px;background:var(--black-5);"></div>
            <div style="text-align:center;">
                <div style="font-family:'Bebas Neue',sans-serif;font-size:2rem;color:var(--gold);">2020</div>
                <div style="font-size:0.65rem;letter-spacing:3px;text-transform:uppercase;color:var(--gray-mid);">Founded</div>
            </div>
        </div>

        <div class="fleet-cta-buttons" data-aos="fade-up" data-aos-delay="320">
            <a href="<?= SOCIAL_DISCORD ?>" target="_blank" rel="noopener" class="btn btn-gold btn-lg">
                <i class="fab fa-discord"></i> Join Community
            </a>
            <a href="<?= SOCIAL_INSTAGRAM ?>" target="_blank" rel="noopener" class="btn btn-outline btn-lg">
                <i class="fab fa-instagram"></i> Follow Us
            </a>
            <a href="<?= SOCIAL_YOUTUBE ?>" target="_blank" rel="noopener" class="btn btn-ghost btn-lg">
                <i class="fab fa-youtube"></i> Watch Content
            </a>
        </div>

    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
