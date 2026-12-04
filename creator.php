<?php
// creator.php – Dedicated Esports Creator Profile Page
require_once __DIR__ . '/config/site.php';
require_once __DIR__ . '/config/database.php';

$slug = trim($_GET['slug'] ?? '');
if (empty($slug)) {
    header("Location: " . BASE_URL . "/team");
    exit;
}

try {
    $pdo = db();
    
    // 1. Fetch Creator Details
    $stmt = $pdo->prepare("SELECT * FROM members WHERE slug = ? AND category = 'Content Crew'");
    $stmt->execute([$slug]);
    $creator = $stmt->fetch();
    
    if (!$creator) {
        header("Location: " . BASE_URL . "/team");
        exit;
    }

    // Map member fields to old variable names for template compatibility
    $creator['name'] = $creator['real_name'];
    $creator['game_tag'] = $creator['ign'];
    $creator['image_url'] = $creator['profile_image'];
    $creator['bio'] = $creator['biography'];
    $creator['speciality'] = $creator['description'];
    $creator['subscribers'] = $creator['experience'];
    
    $socials = json_decode($creator['social_links'] ?? '{}', true);
    $creator['youtube_url'] = $socials['youtube'] ?? '';
    $creator['instagram_url'] = $socials['instagram'] ?? '';
    $creator['twitter_url'] = $socials['twitter'] ?? '';
} catch (Exception $e) {
    die("Database Connection failed. Please complete installation first.");
}

$page = 'team';
$page_title = htmlspecialchars($creator['game_tag'] ?: $creator['name']) . ' – Content Creator | TG Roster';
$page_description = htmlspecialchars($creator['bio'] ?? 'Total Gaming Esports Professional Content Creator.');

include __DIR__ . '/includes/header.php';
?>

<!-- ══════════════════════════════════════════════════════
     CREATOR HERO SECTION
══════════════════════════════════════════════════════ -->
<div style="position: relative; width: 100%; min-height: 480px; overflow: hidden; background: #000;">
    <!-- Cover Banner Background -->
    <div style="position: absolute; top: 0; left: 0; width: 100%; height: 100%; background: linear-gradient(135deg, #111 0%, #000 100%) center/cover no-repeat; opacity: 0.45; filter: blur(3px); z-index: 1;"></div>
    
    <!-- Gradient Overlay -->
    <div style="position: absolute; top: 0; left: 0; width: 100%; height: 100%; background: linear-gradient(to bottom, rgba(0,0,0,0.2) 0%, rgba(10,10,10,0.95) 100%); z-index: 2;"></div>
    
    <!-- Hero Content -->
    <div class="container" style="position: relative; z-index: 3; padding-top: 140px; padding-bottom: 40px; display: flex; flex-wrap: wrap; gap: 40px; align-items: flex-end;">
        
        <!-- Creator Avatar -->
        <div data-aos="fade-right" style="position: relative; width: 280px; height: 320px; border-radius: 16px; border: 1px solid rgba(245, 197, 66, 0.35); background: rgba(20, 20, 20, 0.7); backdrop-filter: blur(10px); -webkit-backdrop-filter: blur(10px); display: flex; align-items: flex-end; justify-content: center; overflow: hidden; box-shadow: 0 20px 50px rgba(0,0,0,0.6); margin: 0 auto lg:margin-0;">
            <?php 
            $avatar_img_path = resolve_project_image($creator['image_url'] ?? null, "creator avatar: game_tag={$creator['game_tag']}");
            if ($avatar_img_path): ?>
                <img src="<?= BASE_URL ?>/<?= htmlspecialchars($avatar_img_path) ?>" alt="<?= htmlspecialchars($creator['name']) ?>" style="width: 100%; height: 100%; object-fit: cover; object-position: center top;">
            <?php else: ?>
                <!-- Stylised initials placeholder -->
                <div style="width:100%;height:100%;display:flex;flex-direction:column;align-items:center;justify-content:center;background:linear-gradient(135deg,var(--black-3) 0%,var(--black-4) 50%,var(--black-3) 100%);position:relative;">
                    <div style="position:absolute;inset:0;background-image:linear-gradient(var(--black-5) 1px,transparent 1px),linear-gradient(90deg,var(--black-5) 1px,transparent 1px);background-size:30px 30px;opacity:0.4;"></div>
                    <div style="position:relative;z-index:2;font-family:var(--font-heading);font-size:6rem;color:var(--gold);line-height:1;letter-spacing:-4px;opacity:0.85;text-shadow:0 0 40px rgba(245,197,66,0.4);">
                        <?= strtoupper(implode('', array_map(fn($w) => $w[0], array_slice(explode(' ', $creator['name']), 0, 2)))) ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- Creator Titles -->
        <div data-aos="fade-up" style="flex: 1; min-width: 280px; text-align: center; lg:text-align: left;">
            <div style="display: inline-flex; align-items: center; gap: 8px; background: rgba(245, 197, 66, 0.1); border: 1px solid rgba(245, 197, 66, 0.2); padding: 6px 16px; border-radius: 30px; margin-bottom: 16px;">
                <span style="width: 8px; height: 8px; border-radius: 50%; background: #4ade80; display: inline-block; box-shadow: 0 0 8px #4ade80;"></span>
                <span style="font-size: 0.65rem; font-weight: 700; letter-spacing: 2px; text-transform: uppercase; color: #FFF;">CONTENT CREW</span>
            </div>
            
            <h1 style="font-family: var(--font-heading); font-size: clamp(3.5rem, 8vw, 5.5rem); line-height: 0.95; letter-spacing: 3px; text-shadow: 0 5px 25px rgba(0,0,0,0.5);" class="text-white mb-2">
                <?= htmlspecialchars($creator['name']) ?>
            </h1>
            
            <div style="display: flex; align-items: center; justify-content: center; lg:justify-content: flex-start; gap: 12px; margin-bottom: 24px;">
                <span style="font-size: 1.1rem; color: var(--gray-mid); font-weight: 300;">IG: @<?= htmlspecialchars($creator['game_tag'] ?: 'ajjubhai') ?></span>
                <div style="width: 1px; height: 16px; background: rgba(255,255,255,0.2);"></div>
                <div style="display: flex; align-items: center; gap: 6px;">
                    <i class="fas fa-location-dot" style="color: var(--gold); font-size: 0.85rem;"></i>
                    <span style="font-size: 0.95rem; color: #FFF; font-weight: 600;">India</span>
                </div>
            </div>
            
            <div class="grid grid-cols-2 md:grid-cols-3 gap-4" style="max-width: 500px;">
                <div style="background: var(--glass-bg); border: 1px solid var(--gold-border); border-radius: 12px; padding: 14px 20px;">
                    <span style="font-size: 0.65rem; color: var(--gray-dark); display: block; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 2px;">Role</span>
                    <span style="font-size: 0.85rem; color: #FFF; font-weight: 700;"><?= htmlspecialchars($creator['role'] ?? 'Content Creator') ?></span>
                </div>
                <div style="background: var(--glass-bg); border: 1px solid var(--gold-border); border-radius: 12px; padding: 14px 20px;">
                    <span style="font-size: 0.65rem; color: var(--gray-dark); display: block; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 2px;">Speciality</span>
                    <span style="font-size: 0.85rem; color: #FFF; font-weight: 700;"><?= htmlspecialchars($creator['speciality'] ?? 'Gaming streams') ?></span>
                </div>
                <div style="background: var(--glass-bg); border: 1px solid var(--gold-border); border-radius: 12px; padding: 14px 20px;">
                    <span style="font-size: 0.65rem; color: var(--gray-dark); display: block; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 2px;">Audience</span>
                    <span style="font-size: 0.85rem; color: var(--gold); font-weight: 700;"><?= htmlspecialchars($creator['subscribers'] ?: '30M+') ?> Fans</span>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ══════════════════════════════════════════════════════
     PROFILE BODY SECTION
══════════════════════════════════════════════════════ -->
<section class="section" style="background: var(--black-2); padding-top: 60px;">
    <div class="container">
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            
            <!-- Left Panel: Biography & Details -->
            <div class="lg:col-span-2 space-y-8">
                <!-- Bio Panel -->
                <div class="glass-card" style="padding: 32px;" data-aos="fade-up">
                    <h2 style="font-family: var(--font-heading); font-size: 1.8rem; letter-spacing: 2px; border-bottom: 1px solid var(--black-5); padding-bottom: 12px; margin-bottom: 16px;" class="text-white">CREATOR BIO</h2>
                    <p style="color: var(--gray-mid); font-size: 0.95rem; line-height: 1.8; margin-bottom: 0;">
                        <?= nl2br(htmlspecialchars($creator['bio'] ?: 'No biography details provided.')) ?>
                    </p>
                </div>
                
                <!-- Responsibilities Grid -->
                <div class="glass-card" style="padding: 32px;" data-aos="fade-up">
                    <h2 style="font-family: var(--font-heading); font-size: 1.8rem; letter-spacing: 2px; border-bottom: 1px solid var(--black-5); padding-bottom: 12px; margin-bottom: 20px;" class="text-white">MISSION & RESPONSIBILITIES</h2>
                    <div style="display: grid; grid-template-columns: 1fr; md:grid-template-columns: 1fr 1fr; gap: 20px;">
                        <?php
                        $responsibilities = [
                            ['Live Streaming', 'Broadcasting high-tier gaming content and competitive Free FireMAX lobbies live to millions of fans.'],
                            ['Community Hub', 'Fostering a strong positive gaming culture across digital message boards, Discord, and chat lobbies.'],
                            ['Esports Ambassadorship', 'Representing The Black Fleet at physical tournaments, fan conventions, and commercial events.'],
                            ['Cross-Platform Content', 'Producing short-form vertical shorts, lifestyle vlogs, and gameplay tutorials for YouTube/Instagram.']
                        ];
                        foreach ($responsibilities as $res): ?>
                            <div style="padding: 16px; background: rgba(0,0,0,0.3); border: 1px solid rgba(255,255,255,0.05); border-radius: 10px;">
                                <h4 style="font-size: 0.95rem; font-weight: bold; color: var(--gold); margin-bottom: 6px;">
                                    <i class="fas fa-check-circle" style="margin-right: 8px;"></i><?= $res[0] ?>
                                </h4>
                                <p style="font-size: 0.8rem; color: var(--gray-mid); line-height: 1.5; margin: 0;"><?= $res[1] ?></p>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
            
            <!-- Right Panel: Info Sheet & Socials -->
            <div class="space-y-8">
                <!-- Creator File -->
                <div class="glass-card" style="padding: 32px;" data-aos="fade-left">
                    <h3 style="font-family: var(--font-heading); font-size: 1.5rem; letter-spacing: 1px; border-bottom: 1px solid var(--black-5); padding-bottom: 10px; margin-bottom: 16px;" class="text-white">CREATOR PROFILE</h3>
                    
                    <div style="display: flex; flex-direction: column; gap: 14px; font-size: 0.85rem;">
                        <div style="display: flex; justify-content: space-between; border-bottom: 1px solid #1c1c1c; padding-bottom: 8px;">
                            <span style="color: var(--gray-dark); font-weight: 500;">Name</span>
                            <span style="color: #FFF; font-weight: bold;"><?= htmlspecialchars($creator['name']) ?></span>
                        </div>
                        <div style="display: flex; justify-content: space-between; border-bottom: 1px solid #1c1c1c; padding-bottom: 8px;">
                            <span style="color: var(--gray-dark); font-weight: 500;">Alias / Game Tag</span>
                            <span style="color: #FFF; font-weight: bold;"><?= htmlspecialchars($creator['game_tag'] ?: 'N/A') ?></span>
                        </div>
                        <div style="display: flex; justify-content: space-between; border-bottom: 1px solid #1c1c1c; padding-bottom: 8px;">
                            <span style="color: var(--gray-dark); font-weight: 500;">Role</span>
                            <span style="color: #FFF; font-weight: bold;"><?= htmlspecialchars($creator['role'] ?? 'Content Creator') ?></span>
                        </div>
                        <div style="display: flex; justify-content: space-between; border-bottom: 1px solid #1c1c1c; padding-bottom: 8px;">
                            <span style="color: var(--gray-dark); font-weight: 500;">Speciality</span>
                            <span style="color: #FFF; font-weight: bold;"><?= htmlspecialchars($creator['speciality'] ?? 'Live Streams') ?></span>
                        </div>
                        <div style="display: flex; justify-content: space-between; border-bottom: 1px solid #1c1c1c; padding-bottom: 8px;">
                            <span style="color: var(--gray-dark); font-weight: 500;">Joined Fleet</span>
                            <span style="color: #FFF; font-weight: bold;"><?= $creator['created_at'] ? date('d M Y', strtotime($creator['created_at'])) : 'N/A' ?></span>
                        </div>
                        <div style="display: flex; justify-content: space-between; padding-bottom: 2px;">
                            <span style="color: var(--gray-dark); font-weight: 500;">Organization</span>
                            <span style="color: var(--gold); font-weight: bold;">Total Gaming Esports</span>
                        </div>
                    </div>
                </div>

                <!-- Social Panel -->
                <div class="glass-card" style="padding: 32px;" data-aos="fade-left">
                    <h3 style="font-family: var(--font-heading); font-size: 1.5rem; letter-spacing: 1px; border-bottom: 1px solid var(--black-5); padding-bottom: 10px; margin-bottom: 20px;" class="text-white">SOCIAL CHANNELS</h3>
                    
                    <div style="display: flex; flex-direction: column; gap: 12px;">
                        <?php if (!empty($creator['youtube_url'])): ?>
                            <a href="<?= htmlspecialchars($creator['youtube_url']) ?>" target="_blank" class="btn btn-outline" style="padding: 12px; font-size: 0.85rem; display: flex; align-items: center; justify-content: center; gap: 8px; color: #FFF; border: 1px solid rgba(255,255,255,0.1);">
                                <i class="fab fa-youtube" style="color:#ff0000;"></i> Subscribe on YouTube
                            </a>
                        <?php endif; ?>
                        
                        <?php if (!empty($creator['instagram_url'])): ?>
                            <a href="<?= htmlspecialchars($creator['instagram_url']) ?>" target="_blank" class="btn btn-outline" style="padding: 12px; font-size: 0.85rem; display: flex; align-items: center; justify-content: center; gap: 8px; color: #FFF; border: 1px solid rgba(255,255,255,0.1);">
                                <i class="fab fa-instagram" style="color:#e1306c;"></i> Follow on Instagram
                            </a>
                        <?php endif; ?>

                        <?php if (!empty($creator['twitter_url'])): ?>
                            <a href="<?= htmlspecialchars($creator['twitter_url']) ?>" target="_blank" class="btn btn-outline" style="padding: 12px; font-size: 0.85rem; display: flex; align-items: center; justify-content: center; gap: 8px; color: #FFF; border: 1px solid rgba(255,255,255,0.1);">
                                <i class="fab fa-x-twitter" style="color:#FFF;"></i> Follow on Twitter
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
