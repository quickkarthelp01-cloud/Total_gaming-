<?php
require_once __DIR__ . '/config/site.php';
require_once __DIR__ . '/config/database.php';

$page             = 'about';
$page_title       = 'About – Total Gaming Esports | The Black Fleet Story';
$page_description = 'India\'s premier creator-driven esports organization, redefining competitive gaming since 2020. Meet the team behind the Black Fleet.';

$staff = [];
try {
    $pdo = db();
    $stmt = $pdo->prepare("SELECT *, real_name as name, ign as game_tag, profile_image as image_url, experience as type, biography as bio FROM members WHERE category = 'Command Center' ORDER BY sort_order ASC");
    $stmt->execute();
    $staff = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {}

include __DIR__ . '/includes/header.php';
?>

<?php
$banner_title = "ABOUT TOTAL GAMING ESPORTS";
$banner_tag = "OUR STORY";
$banner_desc = "India's premier creator-driven esports organization, redefining competitive gaming since 2020.";
$breadcrumbs = ["About" => ""];
include __DIR__ . '/includes/banner.php';
?>

<style>
/* About Page – Mobile Responsive Overrides */
@media (max-width: 480px) {
  .about-stats-strip {
    gap: 16px !important;
    padding: 16px 0 !important;
  }
  .about-stats-strip > div[style*="width:1px"],
  .about-stats-strip > div[style*="width: 1px"] {
    display: none !important;
  }
}
@media (max-width: 480px) {
  .three-pillars-grid > div { padding: 24px 16px !important; }
  .three-pillars-grid > div h3 { font-size: 1.4rem !important; }
}
@media (max-width: 640px) {
  .mission-vision-grid > div { padding: 28px 18px !important; }
}
@media (max-width: 768px) {
  .leadership-grid > div { padding: 28px 20px !important; }
}
/* Identity & Culture */
@media (max-width: 768px) {
  .identity-culture-section { padding-top: 48px !important; padding-bottom: 48px !important; }
  .identity-intro-text { max-width: 100% !important; margin-bottom: 28px !important; }
  .identity-intro-text p:first-child { font-size: 0.9rem !important; }
  .identity-intro-text p:last-child { font-size: 0.85rem !important; }
}
@media (max-width: 640px) {
  .brand-map-grid {
    grid-template-columns: 1fr !important;
    gap: 10px !important;
    max-width: 100% !important;
  }
  .brand-map-grid > div { padding: 16px !important; gap: 12px !important; min-width: 0; }
  .brand-map-grid > div > div:first-child { width: 42px !important; height: 42px !important; flex-shrink: 0 !important; }
  .brand-map-grid > div > div:last-child > div:first-child { font-size: 0.95rem !important; letter-spacing: 1px !important; }
  .brand-map-grid > div > div:last-child > div:last-child { font-size: 0.78rem !important; }
  .identity-cta-btns {
    flex-direction: column !important;
    gap: 12px !important;
    align-items: stretch !important;
    margin-top: 28px !important;
  }
  .identity-cta-btns a { width: 100% !important; justify-content: center !important; }
}
@media (max-width: 360px) {
  .brand-map-grid > div { padding: 14px !important; }
}
</style>

<!-- Quick stats row -->
<div class="about-stats-strip" style="background: var(--black-2); border-bottom: 1px solid var(--black-5); padding: 24px 0;">
    <div class="container" style="display:flex;gap:36px;justify-content:center;flex-wrap:wrap;align-items:center;">
        <div style="text-align:center;">
            <div style="font-family:'Bebas Neue',sans-serif;font-size:1.8rem;color:var(--gold);">2020</div>
            <div style="font-size:0.65rem;letter-spacing:3px;text-transform:uppercase;color:var(--gray-mid);">Founded</div>
        </div>
        <div style="width:1px;height:24px;background:var(--black-5);"></div>
        <div style="text-align:center;">
            <div style="font-family:'Bebas Neue',sans-serif;font-size:1.8rem;color:var(--gold);">11+</div>
            <div style="font-size:0.65rem;letter-spacing:3px;text-transform:uppercase;color:var(--gray-mid);">Championships</div>
        </div>
        <div style="width:1px;height:24px;background:var(--black-5);"></div>
        <div style="text-align:center;">
            <div style="font-family:'Bebas Neue',sans-serif;font-size:1.8rem;color:var(--gold);">3+</div>
            <div style="font-size:0.65rem;letter-spacing:3px;text-transform:uppercase;color:var(--gray-mid);">Divisions</div>
        </div>
    </div>
</div>


<!-- ════════════════════════════════════════════════════
     ORG OVERVIEW – 3 Pillars
════════════════════════════════════════════════════ -->
<section class="section" style="background:var(--black-2);position:relative;overflow:hidden;">
    <div class="section-grid-bg"></div>

    <div class="container" style="position:relative;z-index:1;">
        <div style="text-align:center;margin-bottom:56px;" data-aos="fade-up">
            <div class="section-label" style="justify-content:center;">WHO WE ARE</div>
            <h2 class="section-title">BUILT ON THREE <span>PILLARS</span></h2>
        </div>

        <div class="three-pillars-grid" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:28px;">

            <!-- Pillar 1 -->
            <div class="glass-card-sm" data-aos="fade-up" data-aos-delay="80"
                 style="border-top:3px solid var(--gold);padding:36px 28px;text-align:center;">
                <div style="width:64px;height:64px;background:var(--gold-glow-sm);border:1px solid var(--gold-border);border-radius:16px;display:flex;align-items:center;justify-content:center;margin:0 auto 20px;">
                    <i class="fas fa-trophy" style="font-size:1.5rem;color:var(--gold);"></i>
                </div>
                <h3 style="font-family:'Bebas Neue',sans-serif;font-size:1.6rem;letter-spacing:2px;color:var(--white);margin-bottom:12px;">Competitive Excellence</h3>
                <p style="font-size:0.875rem;color:var(--gray-mid);line-height:1.7;">
                    We compete at the highest level across India's esports ecosystem. Every roster is built for championships, every strategy crafted to dominate.
                </p>
            </div>

            <!-- Pillar 2 -->
            <div class="glass-card-sm" data-aos="fade-up" data-aos-delay="160"
                 style="border-top:3px solid var(--red);padding:36px 28px;text-align:center;">
                <div style="width:64px;height:64px;background:var(--red-glow);border:1px solid rgba(214,40,40,0.3);border-radius:16px;display:flex;align-items:center;justify-content:center;margin:0 auto 20px;">
                    <i class="fas fa-video" style="font-size:1.5rem;color:var(--red);"></i>
                </div>
                <h3 style="font-family:'Bebas Neue',sans-serif;font-size:1.6rem;letter-spacing:2px;color:var(--white);margin-bottom:12px;">Content Creation</h3>
                <p style="font-size:0.875rem;color:var(--gray-mid);line-height:1.7;">
                    Gaming isn't just played — it's told. Our Content Crew transforms every match, every moment into stories that inspire millions of fans.
                </p>
            </div>

            <!-- Pillar 3 -->
            <div class="glass-card-sm" data-aos="fade-up" data-aos-delay="240"
                 style="border-top:3px solid var(--gold-dark);padding:36px 28px;text-align:center;">
                <div style="width:64px;height:64px;background:var(--gold-glow-sm);border:1px solid var(--gold-border);border-radius:16px;display:flex;align-items:center;justify-content:center;margin:0 auto 20px;">
                    <i class="fas fa-users" style="font-size:1.5rem;color:var(--gold);"></i>
                </div>
                <h3 style="font-family:'Bebas Neue',sans-serif;font-size:1.6rem;letter-spacing:2px;color:var(--white);margin-bottom:12px;">Community First</h3>
                <p style="font-size:0.875rem;color:var(--gray-mid);line-height:1.7;">
                    The Fleet is nothing without its Fleet Members. We build, nurture and celebrate a community that fuels our fire every single day.
                </p>
            </div>

        </div>
    </div>
</section>


<!-- ════════════════════════════════════════════════════
     SECTION 02 – COMMAND CENTER / THE LEADERSHIP
════════════════════════════════════════════════════ -->
<section class="cmd-leadership-section">
    <div class="section-number">02</div>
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
                            $staff_img_path    = resolve_project_image($m_img, "staff: name={$m_name}");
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
     MISSION & VISION
════════════════════════════════════════════════════ -->
<section class="section" style="background:var(--black);position:relative;overflow:hidden;">
    <div style="position:absolute;inset:0;background:radial-gradient(ellipse 70% 50% at 50% 50%,rgba(245,197,66,0.03) 0%,transparent 70%);pointer-events:none;"></div>
    <div class="section-number">02</div>

    <div class="container" style="position:relative;z-index:1;">
        <div style="text-align:center;margin-bottom:56px;" data-aos="fade-up">
            <div class="section-label" style="justify-content:center;">PURPOSE & DIRECTION</div>
            <h2 class="section-title">MISSION & <span>VISION</span></h2>
        </div>

        <div class="mission-vision-grid" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(300px,1fr));gap:32px;">

            <!-- Mission -->
            <div class="glass-card" data-aos="fade-right" data-aos-delay="80"
                 style="border-left:4px solid var(--red);border-radius:0 16px 16px 0;padding:40px 36px;">
                <div style="display:flex;align-items:center;gap:14px;margin-bottom:24px;">
                    <div style="width:48px;height:48px;background:var(--red-glow);border:1px solid rgba(214,40,40,0.3);border-radius:12px;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                        <i class="fas fa-crosshairs" style="color:var(--red);font-size:1.1rem;"></i>
                    </div>
                    <h3 style="font-family:'Bebas Neue',sans-serif;font-size:1.8rem;letter-spacing:3px;color:var(--white);">OUR MISSION</h3>
                </div>
                <p style="font-size:0.9rem;color:var(--gray);line-height:1.8;margin-bottom:20px;">
                    To build India's most formidable and respected esports organization by empowering world-class players, creating extraordinary content, and fostering a passionate gaming community.
                </p>
                <p style="font-size:0.875rem;color:var(--gray-mid);line-height:1.7;">
                    We believe esports is a legitimate career path. We provide the infrastructure, coaching, and platform for Indian talent to compete and win on the global stage.
                </p>
                <div style="margin-top:28px;display:flex;flex-wrap:wrap;gap:8px;">
                    <span class="badge badge-red">Compete</span>
                    <span class="badge badge-red">Create</span>
                    <span class="badge badge-red">Conquer</span>
                </div>
            </div>

            <!-- Vision -->
            <div class="glass-card" data-aos="fade-left" data-aos-delay="160"
                 style="border-left:4px solid var(--gold);border-radius:0 16px 16px 0;padding:40px 36px;">
                <div style="display:flex;align-items:center;gap:14px;margin-bottom:24px;">
                    <div style="width:48px;height:48px;background:var(--gold-glow-sm);border:1px solid var(--gold-border);border-radius:12px;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                        <i class="fas fa-eye" style="color:var(--gold);font-size:1.1rem;"></i>
                    </div>
                    <h3 style="font-family:'Bebas Neue',sans-serif;font-size:1.8rem;letter-spacing:3px;color:var(--white);">OUR VISION</h3>
                </div>
                <p style="font-size:0.9rem;color:var(--gray);line-height:1.8;margin-bottom:20px;">
                    To be the defining esports organization of South Asia — a name synonymous with excellence, integrity, and innovation in competitive gaming.
                </p>
                <p style="font-size:0.875rem;color:var(--gray-mid);line-height:1.7;">
                    We envision a future where Indian esports athletes stand on international podiums, where TG-branded content reaches every corner of the gaming world, and where our community becomes the gold standard for esports culture.
                </p>
                <div style="margin-top:28px;display:flex;flex-wrap:wrap;gap:8px;">
                    <span class="badge badge-gold">South Asia</span>
                    <span class="badge badge-gold">Global Stage</span>
                    <span class="badge badge-gold">2026+</span>
                </div>
            </div>

        </div>
    </div>
</section>


<!-- ════════════════════════════════════════════════════
     ORG STATS – 4 Numbers
════════════════════════════════════════════════════ -->
<section class="section-sm" style="background:var(--black-2);position:relative;overflow:hidden;">
    <div class="section-grid-bg" style="opacity:0.15;"></div>

    <div class="container" style="position:relative;z-index:1;">
        <div style="display:grid;grid-template-columns:repeat(2,1fr);gap:20px;max-width:860px;margin:0 auto;"
             class="md:grid-cols-4">

            <div style="display:grid;grid-template-columns:repeat(2,1fr);gap:20px;grid-column:1/-1;"
                 id="about-stats-grid">
                <div class="stat-card" data-aos="fade-up" data-aos-delay="60">
                    <div class="stat-number">2020</div>
                    <div class="stat-label">Founded</div>
                </div>
                <div class="stat-card" data-aos="fade-up" data-aos-delay="120">
                    <div class="stat-number" style="font-size:clamp(1.3rem,3vw,2.2rem);">South Asia</div>
                    <div class="stat-label">Region</div>
                </div>
                <div class="stat-card" data-aos="fade-up" data-aos-delay="180">
                    <div class="stat-number">1 <span style="font-size:1.2rem;opacity:0.5;">(soon 3+)</span></div>
                    <div class="stat-label">Active Divisions</div>
                </div>
                <div class="stat-card" data-aos="fade-up" data-aos-delay="240">
                    <div class="stat-number" data-counter="11" data-suffix="+">11+</div>
                    <div class="stat-label">Championships</div>
                </div>
            </div>

        </div>
    </div>
</section>

<style>
@media (min-width: 640px) {
    #about-stats-grid {
        grid-template-columns: repeat(4, 1fr) !important;
    }
}
</style>





<!-- ════════════════════════════════════════════════════
     INTERACTIVE TIMELINE – OUR JOURNEY
════════════════════════════════════════════════════ -->
<section class="section" style="background:var(--black-2);position:relative;overflow:hidden;">
    <div class="section-grid-bg" style="opacity:0.12;"></div>
    <div class="section-number">05</div>

    <div class="container" style="position:relative;z-index:1;">
        <div style="text-align:center;margin-bottom:72px;" data-aos="fade-up">
            <div class="section-label" style="justify-content:center;">SINCE 2020</div>
            <h2 class="section-title">OUR <span>JOURNEY</span></h2>
            <p class="section-subtitle" style="margin:0 auto;">
                Five years of relentless growth, undeniable victories, and a fleet that grows stronger every year.
            </p>
        </div>

        <div class="timeline">

            <!-- 2020 – Founded -->
            <div class="timeline-item" data-aos="fade-right" data-aos-delay="80">
                <div class="timeline-year">
                    <div class="timeline-year-num">2020</div>
                </div>
                <div class="timeline-dot"></div>
                <div class="timeline-content">
                    <div class="timeline-title">⚓ The Fleet Is Born</div>
                    <div class="timeline-text">
                        On August 20, 2020, Ajjubhai94 officially launches Total Gaming Esports in India. A bold vision takes shape — a creator-driven esports organization built to compete, inspire and conquer. The first roster is assembled and the Black Fleet sets sail.
                    </div>
                    <div style="margin-top:12px;">
                        <span class="badge badge-gold">Founded</span>
                        <span class="badge badge-gray" style="margin-left:6px;">Free Fire MAX</span>
                    </div>
                </div>
            </div>

            <!-- 2021 – Championships -->
            <div class="timeline-item" data-aos="fade-left" data-aos-delay="80">
                <div class="timeline-year">
                    <div class="timeline-year-num">2021</div>
                </div>
                <div class="timeline-dot"></div>
                <div class="timeline-content">
                    <div class="timeline-title">🏆 Championship Glory</div>
                    <div class="timeline-text">
                        TG dominates the Indian Free Fire MAX scene, clinching multiple regional and national titles. The Black Fleet proves it isn't just a content brand — it's a genuine championship-calibre esports organization that can stand against any competition.
                    </div>
                    <div style="margin-top:12px;">
                        <span class="badge badge-gold">Champions</span>
                        <span class="badge badge-red" style="margin-left:6px;">Multiple Titles</span>
                    </div>
                </div>
            </div>

            <!-- 2022 – Expansion -->
            <div class="timeline-item" data-aos="fade-right" data-aos-delay="80">
                <div class="timeline-year">
                    <div class="timeline-year-num">2022</div>
                </div>
                <div class="timeline-dot"></div>
                <div class="timeline-content">
                    <div class="timeline-title">🚀 The Fleet Expands</div>
                    <div class="timeline-text">
                        Building on championship success, TG grows its roster depth, expands its content operations and begins planning for multi-game divisions. Partnerships are formed, community events roll out, and the Fleet's fanbase — the Fleet Members — grows rapidly across India.
                    </div>
                    <div style="margin-top:12px;">
                        <span class="badge badge-gold">Expansion</span>
                        <span class="badge badge-gray" style="margin-left:6px;">Partnerships</span>
                    </div>
                </div>
            </div>

            <!-- 2025 – Revival -->
            <div class="timeline-item" data-aos="fade-left" data-aos-delay="80">
                <div class="timeline-year">
                    <div class="timeline-year-num">2025</div>
                </div>
                <div class="timeline-dot" style="box-shadow:0 0 20px var(--gold-glow);"></div>
                <div class="timeline-content">
                    <div class="timeline-title">🔥 The Revival</div>
                    <div class="timeline-text">
                        After strategic restructuring, TG Esports relaunches with renewed purpose and a rebuilt roster. The website, brand identity and competitive strategy are overhauled. The Black Fleet returns stronger, sharper and hungrier than ever before.
                    </div>
                    <div style="margin-top:12px;">
                        <span class="badge badge-gold">Revival</span>
                        <span class="badge badge-green" style="margin-left:6px;">Rebuilt</span>
                    </div>
                </div>
            </div>

            <!-- 2026 – Creator Expansion + New Roster -->
            <div class="timeline-item" data-aos="fade-right" data-aos-delay="80">
                <div class="timeline-year">
                    <div class="timeline-year-num">2026</div>
                </div>
                <div class="timeline-dot" style="background:var(--gold);box-shadow:0 0 24px var(--gold-glow),0 0 48px rgba(245,197,66,0.15);width:18px;height:18px;left:calc(50% - 2px);"></div>
                <div class="timeline-content">
                    <div class="timeline-title">⚡ New Era Begins</div>
                    <div class="timeline-text">
                        Creator Expansion and a brand-new roster marks the dawn of TG's most ambitious chapter yet. New divisions (BGMI, MOBA) are on the horizon, content reaches new heights, and the community-first approach cements TG as India's defining esports brand.
                    </div>
                    <div style="margin-top:12px;">
                        <span class="badge badge-gold">2026</span>
                        <span class="badge badge-red" style="margin-left:6px;">New Roster</span>
                        <span class="badge badge-green" style="margin-left:6px;">BGMI Soon</span>
                    </div>
                </div>
            </div>

        </div>
    </div>
</section>


<!-- ════════════════════════════════════════════════════
     BRAND STORY – THE BLACK FLEET
════════════════════════════════════════════════════ -->
<section class="section identity-culture-section" style="background:var(--black);position:relative;overflow:hidden;text-align:center;">
    <!-- Massive background anchor -->
    <div style="position:absolute;left:50%;top:50%;transform:translate(-50%,-50%);font-size:clamp(200px,30vw,400px);color:var(--white);opacity:0.012;pointer-events:none;user-select:none;line-height:1;">⚓</div>

    <!-- Gold radial -->
    <div style="position:absolute;inset:0;background:radial-gradient(ellipse 80% 60% at 50% 50%,rgba(245,197,66,0.05) 0%,transparent 65%);pointer-events:none;"></div>

    <div class="section-number">06</div>

    <div class="container" style="position:relative;z-index:1;">

        <div data-aos="fade-up">
            <div class="section-label" style="justify-content:center;">IDENTITY & CULTURE</div>
            <h2 class="section-title">THE BLACK <span>FLEET</span></h2>
        </div>

        <div class="identity-intro-text" style="max-width:700px;margin:0 auto 60px;" data-aos="fade-up" data-aos-delay="100">
            <p style="font-size:1rem;color:var(--gray);line-height:1.9;margin-bottom:20px;">
                We are not just an organization. We are a fleet — a brotherhood of elite players, passionate creators, and loyal fans sailing together toward victory. The name <strong style="color:var(--gold);">"The Black Fleet"</strong> is our identity, our attitude, our war cry.
            </p>
            <p style="font-size:0.9rem;color:var(--gray-mid);line-height:1.8;">
                Every element of our brand is intentional. Our colors reflect power and gold-standard excellence. Our terminology reflects unity — because in the Black Fleet, nobody sails alone.
            </p>
        </div>

        <!-- Brand Mapping Grid -->
        <div class="brand-map-grid" style="display:grid;grid-template-columns:repeat(2,1fr);gap:20px;max-width:900px;margin:0 auto;" data-aos="fade-up" data-aos-delay="150">

            <?php
            $brand_map = [
                ['icon' => 'fa-ship',         'term' => 'The Fleet',       'desc' => 'Our Organization – Total Gaming Esports',      'color' => 'var(--gold)'],
                ['icon' => 'fa-users',         'term' => 'The Crew',        'desc' => 'Our Players – Elite competitors & athletes',    'color' => 'var(--gold)'],
                ['icon' => 'fa-video',         'term' => 'Content Crew',    'desc' => 'Our Creators – The storytellers of the Fleet',  'color' => 'var(--red)'],
                ['icon' => 'fa-chess-king',    'term' => 'Command Center',  'desc' => 'Our Staff – Leaders steering the ship',        'color' => 'var(--gold)'],
                ['icon' => 'fa-trophy',        'term' => 'Hall of Glory',   'desc' => 'Our Achievements – Every title we\'ve claimed', 'color' => '#FFD700'],
                ['icon' => 'fa-store',         'term' => "Captain's Store", 'desc' => 'Our Merch – Official Fleet gear & apparel',    'color' => 'var(--gold)'],
            ];
            foreach ($brand_map as $i => $item):
            ?>
            <div class="glass-card-sm" data-aos="fade-up" data-aos-delay="<?= 80 + ($i * 50) ?>"
                 style="display:flex;align-items:center;gap:20px;text-align:left;padding:24px;">
                <div style="width:52px;height:52px;border-radius:12px;background:var(--glass-bg-md);border:1px solid var(--gold-border);display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                    <i class="fas <?= $item['icon'] ?>" style="color:<?= $item['color'] ?>;font-size:1.2rem;"></i>
                </div>
                <div>
                    <div style="font-family:'Bebas Neue',sans-serif;font-size:1.2rem;letter-spacing:2px;color:var(--white);margin-bottom:4px;"><?= $item['term'] ?></div>
                    <div style="font-size:0.8rem;color:var(--gray-mid);line-height:1.5;"><?= $item['desc'] ?></div>
                </div>
            </div>
            <?php endforeach; ?>

        </div>

        <!-- CTA -->
        <div class="identity-cta-btns" style="margin-top:60px;display:flex;gap:16px;justify-content:center;flex-wrap:wrap;" data-aos="fade-up" data-aos-delay="200">
            <a href="<?= BASE_URL ?>/team" class="btn btn-gold btn-lg">
                <i class="fas fa-users"></i> Meet The Crew
            </a>
            <a href="<?= BASE_URL ?>/achievements" class="btn btn-outline btn-lg">
                <i class="fas fa-trophy"></i> Hall of Glory
            </a>
        </div>

    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
