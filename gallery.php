<?php
require_once __DIR__ . '/config/site.php';
require_once __DIR__ . '/config/database.php';

$page             = 'gallery';
$page_title       = 'Battle Archives – Total Gaming Esports | The Gallery';
$page_description = 'Browse the official TG Esports Battle Archives — team photos, tournament victories, creator moments, event highlights, and wallpapers.';

// ── DB Query ────────────────────────────────────────────────────
$gallery_items = [];
try {
    $pdo = db();
    $stmt = $pdo->query("SELECT * FROM gallery WHERE is_active=1 ORDER BY sort_order, created_at DESC");
    $gallery_items = $stmt->fetchAll();
} catch (Exception $e) {
    // fallback to placeholders
}

// ── Category config ─────────────────────────────────────────────
$categories = [
    'all'              => ['label' => 'All',              'icon' => 'fa-border-all'],
    'Team Photos'      => ['label' => 'Team Photos',      'icon' => 'fa-users'],
    'Tournament Photos'=> ['label' => 'Tournament',       'icon' => 'fa-trophy'],
    'Creator Photos'   => ['label' => 'Creator Photos',   'icon' => 'fa-video'],
    'Event Photos'     => ['label' => 'Event Photos',     'icon' => 'fa-calendar-star'],
    'Wallpapers'       => ['label' => 'Wallpapers',       'icon' => 'fa-image'],
    'Videos'           => ['label' => 'Videos',           'icon' => 'fa-play-circle'],
];

// ── Placeholder builder (if no real items) ──────────────────────
$placeholders = [
    ['title' => 'TG Black Fleet 2025', 'category' => 'Team Photos',       'icon' => '👥', 'gradient' => 'linear-gradient(135deg,#141414,#1e1a0a)'],
    ['title' => 'FFMAX India Cup Victory', 'category' => 'Tournament Photos', 'icon' => '🏆', 'gradient' => 'linear-gradient(135deg,#141414,#1a0a0a)'],
    ['title' => 'Manish Live – Stream',  'category' => 'Creator Photos',   'icon' => '🎬', 'gradient' => 'linear-gradient(135deg,#0d1117,#141414)'],
    ['title' => 'TG Launch Event 2025',  'category' => 'Event Photos',     'icon' => '🎪', 'gradient' => 'linear-gradient(135deg,#0a0f14,#141414)'],
    ['title' => 'The Black Fleet Wall',  'category' => 'Wallpapers',       'icon' => '🖼️', 'gradient' => 'linear-gradient(135deg,#0a0a14,#1a0a0a)'],
    ['title' => 'Squad Ranked Session',  'category' => 'Team Photos',      'icon' => '👥', 'gradient' => 'linear-gradient(135deg,#141414,#1e1a0a)'],
    ['title' => 'Championship Podium',   'category' => 'Tournament Photos', 'icon' => '🏆', 'gradient' => 'linear-gradient(135deg,#141414,#1a0a0a)'],
    ['title' => 'Creator Collab Event',  'category' => 'Creator Photos',   'icon' => '🎬', 'gradient' => 'linear-gradient(135deg,#0d1117,#141414)'],
    ['title' => 'FFMAX Finals Stage',    'category' => 'Event Photos',     'icon' => '🎪', 'gradient' => 'linear-gradient(135deg,#0a0f14,#141414)'],
    ['title' => 'Black Fleet Cinematic', 'category' => 'Wallpapers',       'icon' => '🖼️', 'gradient' => 'linear-gradient(135deg,#0a0a14,#1a0a0a)'],
    ['title' => 'Training Session',      'category' => 'Team Photos',      'icon' => '👥', 'gradient' => 'linear-gradient(135deg,#141414,#1e1a0a)'],
    ['title' => 'Trophy Ceremony 2021',  'category' => 'Tournament Photos', 'icon' => '🏆', 'gradient' => 'linear-gradient(135deg,#141414,#1a0a0a)'],
];

$use_placeholders = empty($gallery_items);

include __DIR__ . '/includes/header.php';
?>

<!-- ════════════════ PAGE-SPECIFIC STYLES ════════════════ -->
<style>
/* ── Filter Tabs ── */
.gallery-filters {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
    justify-content: center;
    margin-bottom: 48px;
}
.gallery-filter-btn {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 10px 22px;
    font-family: var(--font-body);
    font-size: 0.8rem;
    font-weight: 600;
    letter-spacing: 1px;
    text-transform: uppercase;
    color: var(--gray-mid);
    background: var(--glass-bg);
    border: 1px solid var(--black-5);
    border-radius: 30px;
    cursor: pointer;
    transition: all var(--t-mid);
    white-space: nowrap;
}
.gallery-filter-btn:hover {
    color: var(--gold);
    border-color: var(--gold-border);
    background: var(--gold-glow-sm);
}
.gallery-filter-btn.active {
    color: var(--black);
    background: var(--gold);
    border-color: var(--gold);
    box-shadow: 0 4px 20px rgba(245,197,66,0.35);
}
.gallery-filter-btn .filter-count {
    font-size: 0.65rem;
    background: rgba(255,255,255,0.1);
    padding: 2px 8px;
    border-radius: 10px;
}
.gallery-filter-btn.active .filter-count {
    background: rgba(0,0,0,0.2);
}

/* ── Masonry Grid ── */
.gallery-masonry {
    columns: 3 300px;
    column-gap: 16px;
}
@media (max-width: 768px) { .gallery-masonry { columns: 2 200px; } }
@media (max-width: 480px) { .gallery-masonry { columns: 1; } }

.gallery-item {
    break-inside: avoid;
    margin-bottom: 16px;
    border-radius: 12px;
    overflow: hidden;
    cursor: pointer;
    position: relative;
    display: block;
    transition: transform var(--t-mid), box-shadow var(--t-mid);
}
.gallery-item:hover {
    transform: scale(1.02);
    box-shadow: 0 12px 40px rgba(0,0,0,0.6), 0 0 0 1px var(--gold-border);
    z-index: 5;
}
.gallery-item.hidden {
    display: none;
}

/* ── Placeholder card ── */
.gallery-placeholder-card {
    width: 100%;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 12px;
    padding: 40px 20px;
    border: 1px solid var(--black-5);
}
.gallery-item:nth-child(3n+1) .gallery-placeholder-card { padding: 60px 20px; }
.gallery-item:nth-child(3n+2) .gallery-placeholder-card { padding: 40px 20px; }
.gallery-item:nth-child(3n)   .gallery-placeholder-card { padding: 80px 20px; }

.gallery-placeholder-icon { font-size: 3rem; opacity: 0.4; }
.gallery-placeholder-text {
    font-size: 0.75rem;
    letter-spacing: 2px;
    text-transform: uppercase;
    color: var(--gray-dark);
}
.gallery-placeholder-title {
    font-family: var(--font-sub);
    font-size: 0.95rem;
    font-weight: 600;
    color: var(--gray-mid);
    text-align: center;
}

/* ── Gallery item overlay ── */
.gallery-img-wrap {
    position: relative;
    overflow: hidden;
}
.gallery-img-wrap img {
    width: 100%;
    height: auto;
    display: block;
    transition: transform 0.5s ease;
    object-fit: cover;
}
.gallery-item:hover .gallery-img-wrap img {
    transform: scale(1.06);
}
.gallery-overlay {
    position: absolute;
    inset: 0;
    background: rgba(10,10,10,0);
    display: flex;
    align-items: center;
    justify-content: center;
    opacity: 0;
    transition: all var(--t-mid);
}
.gallery-item:hover .gallery-overlay {
    background: rgba(10,10,10,0.55);
    opacity: 1;
}
.gallery-view-icon {
    width: 52px;
    height: 52px;
    border-radius: 50%;
    background: var(--gold);
    color: var(--black);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.1rem;
    transform: scale(0.7);
    transition: transform var(--t-spring);
    box-shadow: 0 4px 20px rgba(245,197,66,0.5);
}
.gallery-item:hover .gallery-view-icon {
    transform: scale(1);
}

/* Category label on item */
.gallery-item-cat {
    position: absolute;
    bottom: 10px;
    left: 10px;
    font-size: 0.65rem;
    font-weight: 700;
    letter-spacing: 1.5px;
    text-transform: uppercase;
    color: var(--gold);
    background: rgba(10,10,10,0.8);
    backdrop-filter: blur(6px);
    border: 1px solid var(--gold-border);
    padding: 4px 10px;
    border-radius: 4px;
    pointer-events: none;
}

/* ── Lightbox ── */
#lightbox {
    position: fixed;
    inset: 0;
    z-index: var(--z-modal);
    background: rgba(0,0,0,0.96);
    backdrop-filter: blur(20px);
    display: none;
    align-items: center;
    justify-content: center;
    flex-direction: column;
    padding: 20px;
}
#lightbox.open {
    display: flex;
}
.lightbox-close {
    position: absolute;
    top: 24px;
    right: 24px;
    width: 48px;
    height: 48px;
    border-radius: 50%;
    background: var(--glass-bg-md);
    border: 1px solid var(--black-5);
    color: var(--white);
    font-size: 1.1rem;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: all var(--t-fast);
    z-index: 10;
}
.lightbox-close:hover {
    background: var(--red);
    border-color: var(--red);
}
.lightbox-img-wrap {
    max-width: 90vw;
    max-height: 80vh;
    display: flex;
    align-items: center;
    justify-content: center;
}
.lightbox-img-wrap img {
    max-width: 100%;
    max-height: 80vh;
    object-fit: contain;
    border-radius: 12px;
    box-shadow: 0 30px 80px rgba(0,0,0,0.8);
}
.lightbox-nav {
    position: absolute;
    top: 50%;
    transform: translateY(-50%);
    width: 52px;
    height: 52px;
    border-radius: 50%;
    background: var(--glass-bg-md);
    border: 1px solid var(--glass-border);
    color: var(--white);
    font-size: 1rem;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: all var(--t-fast);
    z-index: 10;
}
.lightbox-nav:hover {
    background: var(--gold-glow-sm);
    border-color: var(--gold-border);
    color: var(--gold);
}
#lightbox-prev { left: 20px; }
#lightbox-next { right: 20px; }

.lightbox-caption {
    margin-top: 16px;
    text-align: center;
}
.lightbox-caption-title {
    font-family: var(--font-sub);
    font-size: 1.2rem;
    font-weight: 600;
    color: var(--white);
    margin-bottom: 4px;
}
.lightbox-caption-cat {
    font-size: 0.75rem;
    letter-spacing: 2px;
    text-transform: uppercase;
    color: var(--gold);
}
.lightbox-counter {
    position: absolute;
    bottom: 24px;
    left: 50%;
    transform: translateX(-50%);
    font-size: 0.8rem;
    color: var(--gray-mid);
    letter-spacing: 2px;
}

/* ── Load More ── */
.load-more-wrap {
    text-align: center;
    margin-top: 40px;
}

/* ── Video cards ── */
.video-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 24px;
}
@media (max-width: 1024px) { .video-grid { grid-template-columns: repeat(2, 1fr); } }
@media (max-width: 640px)  { .video-grid { grid-template-columns: 1fr; } }

.video-card {
    background: var(--black-2);
    border: 1px solid var(--black-5);
    border-radius: 16px;
    overflow: hidden;
    cursor: pointer;
    transition: all var(--t-mid);
}
.video-card:hover {
    border-color: var(--gold-border);
    box-shadow: var(--shadow-gold);
    transform: translateY(-4px);
}
.video-thumb {
    position: relative;
    aspect-ratio: 16/9;
    background: var(--black-3);
    overflow: hidden;
}
.video-thumb-bg {
    width: 100%;
    height: 100%;
    background: linear-gradient(135deg,#141414,#0d0d0d);
    display: flex;
    align-items: center;
    justify-content: center;
}
.video-play-btn {
    width: 60px;
    height: 60px;
    border-radius: 50%;
    background: rgba(245,197,66,0.9);
    color: var(--black);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.3rem;
    box-shadow: 0 0 30px rgba(245,197,66,0.4);
    transition: all var(--t-mid);
    padding-left: 4px;
}
.video-card:hover .video-play-btn {
    transform: scale(1.15);
    background: var(--gold);
    box-shadow: 0 0 50px rgba(245,197,66,0.6);
}
.video-card-body { padding: 16px 20px; }
.video-card-title {
    font-family: var(--font-sub);
    font-size: 1.05rem;
    font-weight: 600;
    color: var(--white);
    margin-bottom: 4px;
}
.video-card-sub {
    font-size: 0.75rem;
    color: var(--gray-mid);
}

/* ── Video Popup ── */
#video-popup {
    position: fixed;
    inset: 0;
    z-index: var(--z-modal);
    background: rgba(0,0,0,0.97);
    display: none;
    align-items: center;
    justify-content: center;
    padding: 20px;
}
#video-popup.open { display: flex; }
.video-popup-inner {
    width: 100%;
    max-width: 900px;
    position: relative;
}
.video-popup-close {
    position: absolute;
    top: -52px;
    right: 0;
    width: 44px;
    height: 44px;
    border-radius: 50%;
    background: var(--glass-bg-md);
    border: 1px solid var(--black-5);
    color: var(--white);
    font-size: 1rem;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: all var(--t-fast);
}
.video-popup-close:hover { background: var(--red); border-color: var(--red); }
.video-popup-inner iframe {
    width: 100%;
    aspect-ratio: 16/9;
    border: none;
    border-radius: 12px;
}

/* ── Upload CTA ── */
.upload-cta {
    background: linear-gradient(135deg, var(--black-2), var(--black-3));
    border: 1px solid var(--gold-border);
    border-radius: 24px;
    padding: 60px 40px;
    text-align: center;
    position: relative;
    overflow: hidden;
}
.upload-cta::before {
    content: '';
    position: absolute;
    inset: 0;
    background: radial-gradient(ellipse 80% 60% at 50% 0%, rgba(245,197,66,0.06) 0%, transparent 60%);
}
</style>

<?php
$banner_title = "THE GALLERY";
$banner_tag = "BATTLE ARCHIVES";
$banner_desc = "Every moment captured. Every victory immortalized. The visual story of The Black Fleet.";
$breadcrumbs = ["Gallery" => ""];
include __DIR__ . '/includes/banner.php';
?>

<!-- ════════════════ GALLERY SECTION ════════════════ -->
<section class="section" style="background:var(--black);">
    <div class="container">

        <!-- Filter Tabs -->
        <div class="gallery-filters" data-aos="fade-up">
            <?php foreach ($categories as $key => $cat): ?>
            <button class="gallery-filter-btn <?= $key === 'all' ? 'active' : '' ?>"
                    data-filter="<?= htmlspecialchars($key) ?>">
                <i class="fas <?= $cat['icon'] ?>"></i>
                <?= htmlspecialchars($cat['label']) ?>
            </button>
            <?php endforeach; ?>
        </div>

        <!-- Masonry Grid -->
        <div class="gallery-masonry" id="gallery-grid" data-aos="fade-up" data-aos-delay="100">

            <?php if ($use_placeholders): ?>
                <!-- Placeholder cards -->
                <?php foreach ($placeholders as $i => $ph): ?>
                <div class="gallery-item"
                     data-category="<?= htmlspecialchars($ph['category']) ?>"
                     data-title="<?= htmlspecialchars($ph['title']) ?>"
                     data-src=""
                     data-index="<?= $i ?>"
                     onclick="TGGallery.openPlaceholder(this)">
                    <div class="gallery-img-wrap">
                        <div class="gallery-placeholder-card" style="background:<?= $ph['gradient'] ?>;">
                            <div class="gallery-placeholder-icon"><?= $ph['icon'] ?></div>
                            <div class="gallery-placeholder-title"><?= htmlspecialchars($ph['title']) ?></div>
                            <div class="gallery-placeholder-text">Photo Coming Soon</div>
                        </div>
                        <div class="gallery-overlay">
                            <div class="gallery-view-icon"><i class="fas fa-expand"></i></div>
                        </div>
                        <div class="gallery-item-cat"><?= htmlspecialchars($ph['category']) ?></div>
                    </div>
                </div>
                <?php endforeach; ?>

            <?php else: ?>
                <!-- Real DB gallery items -->
                <?php foreach ($gallery_items as $i => $item): ?>
                <?php if ($item['type'] === 'video'): ?>
                    <!-- Skip videos here, shown in video section below -->
                <?php else: ?>
                <div class="gallery-item"
                     data-category="<?= htmlspecialchars($item['category']) ?>"
                     data-title="<?= htmlspecialchars($item['title'] ?? '') ?>"
                     data-src="<?= htmlspecialchars($item['file_url']) ?>"
                     data-index="<?= $i ?>">
                    <div class="gallery-img-wrap">
                        <img src="<?= htmlspecialchars($item['file_url']) ?>"
                             alt="<?= htmlspecialchars($item['title'] ?? $item['category']) ?>"
                             loading="lazy"
                             onerror="this.parentElement.innerHTML='<div class=\'gallery-placeholder-card\' style=\'background:linear-gradient(135deg,#141414,#1e1a0a);min-height:200px\'><div class=\'gallery-placeholder-icon\'>🖼️</div><div class=\'gallery-placeholder-text\'>Photo Coming Soon</div></div>'">
                        <div class="gallery-overlay">
                            <div class="gallery-view-icon"><i class="fas fa-expand"></i></div>
                        </div>
                        <div class="gallery-item-cat"><?= htmlspecialchars($item['category']) ?></div>
                    </div>
                </div>
                <?php endif; ?>
                <?php endforeach; ?>
            <?php endif; ?>

        </div>

        <!-- Load More -->
        <div class="load-more-wrap" id="load-more-wrap">
            <button class="btn btn-outline" id="load-more-btn" onclick="TGGallery.loadMore()">
                <i class="fas fa-plus"></i> Load More Photos
            </button>
        </div>

        <!-- Results count -->
        <div style="text-align:center;margin-top:16px;">
            <span id="gallery-count-text" style="font-size:0.8rem;color:var(--gray-mid);letter-spacing:1px;"></span>
        </div>

    </div>
</section>

<!-- ════════════════ FEATURED VIDEOS ════════════════ -->
<section class="section" style="background:var(--black-2);border-top:1px solid var(--black-5);">
    <div class="container">

        <div style="text-align:center;margin-bottom:48px;" data-aos="fade-up">
            <div class="section-label" style="justify-content:center;">WATCH</div>
            <h2 class="section-title">FEATURED <span>VIDEOS</span></h2>
            <p class="section-subtitle" style="margin:0 auto;">
                Highlights, match replays, and behind-the-scenes content from The Black Fleet.
            </p>
        </div>

        <div class="video-grid">
            <!-- Video 1 -->
            <div class="video-card" data-aos="fade-up" data-aos-delay="0"
                 onclick="TGGallery.openVideo('AjjuBhai94', 'TG Season Highlights 2025')">
                <div class="video-thumb">
                    <div class="video-thumb-bg" style="background:linear-gradient(135deg,#1a0a00,#0d0d0d);">
                        <div class="video-play-btn"><i class="fab fa-youtube"></i></div>
                    </div>
                    <div style="position:absolute;top:10px;left:10px;">
                        <span class="badge badge-red">YouTube</span>
                    </div>
                </div>
                <div class="video-card-body">
                    <div class="video-card-title">TG Season Highlights 2025</div>
                    <div class="video-card-sub"><i class="fas fa-clock" style="color:var(--gold);font-size:0.65rem;"></i> Full Season Recap • FFMAX India Cup</div>
                </div>
            </div>

            <!-- Video 2 -->
            <div class="video-card" data-aos="fade-up" data-aos-delay="100"
                 onclick="TGGallery.openVideo('AjjuBhai94', 'Championship Match — Grand Finals')">
                <div class="video-thumb">
                    <div class="video-thumb-bg" style="background:linear-gradient(135deg,#0a1a0a,#0d0d0d);">
                        <div class="video-play-btn"><i class="fas fa-play"></i></div>
                    </div>
                    <div style="position:absolute;top:10px;left:10px;">
                        <span class="badge badge-gold">LIVE VOD</span>
                    </div>
                </div>
                <div class="video-card-body">
                    <div class="video-card-title">Championship Match — Grand Finals</div>
                    <div class="video-card-sub"><i class="fas fa-trophy" style="color:var(--gold);font-size:0.65rem;"></i> FFMAX India Cup 2025 • Finals</div>
                </div>
            </div>

            <!-- Video 3 -->
            <div class="video-card" data-aos="fade-up" data-aos-delay="200"
                 onclick="TGGallery.openVideo('AjjuBhai94', 'Behind The Fleet — Team Documentary')">
                <div class="video-thumb">
                    <div class="video-thumb-bg" style="background:linear-gradient(135deg,#0a0a1a,#0d0d0d);">
                        <div class="video-play-btn"><i class="fas fa-film"></i></div>
                    </div>
                    <div style="position:absolute;top:10px;left:10px;">
                        <span class="badge" style="background:rgba(96,165,250,0.15);color:#60a5fa;border:1px solid rgba(96,165,250,0.3);">DOCUMENTARY</span>
                    </div>
                </div>
                <div class="video-card-body">
                    <div class="video-card-title">Behind The Fleet — Team Documentary</div>
                    <div class="video-card-sub"><i class="fas fa-camera" style="color:var(--gold);font-size:0.65rem;"></i> Inside TG Esports • Season Story</div>
                </div>
            </div>
        </div>

    </div>
</section>

<!-- ════════════════ SUBMIT YOUR MOMENTS ════════════════ -->
<section class="section-sm" style="background:var(--black);">
    <div class="container">
        <div class="upload-cta" data-aos="fade-up">
            <div style="position:relative;z-index:1;">
                <div style="font-size:3rem;margin-bottom:16px;">📤</div>
                <h2 class="section-title" style="font-size:clamp(1.8rem,3.5vw,2.8rem);">
                    SUBMIT YOUR <span>TG MOMENTS</span>
                </h2>
                <p class="section-subtitle" style="margin:0 auto 32px;max-width:520px;">
                    Captured an epic TG moment? Share your fan photos, screenshots, and art with The Black Fleet community.
                </p>
                <div style="display:flex;gap:16px;justify-content:center;flex-wrap:wrap;">
                    <a href="<?= BASE_URL ?>/contact?dept=Media" class="btn btn-gold btn-lg">
                        <i class="fas fa-paper-plane"></i> Submit a Photo
                    </a>
                    <a href="<?= SOCIAL_INSTAGRAM ?>" target="_blank" rel="noopener" class="btn btn-outline btn-lg">
                        <i class="fab fa-instagram"></i> Tag @totalgamingesports
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ════════════════ LIGHTBOX ════════════════ -->
<div id="lightbox" role="dialog" aria-modal="true" aria-label="Image lightbox">
    <button class="lightbox-close" onclick="TGGallery.closeLightbox()" aria-label="Close">
        <i class="fas fa-times"></i>
    </button>
    <button class="lightbox-nav" id="lightbox-prev" onclick="TGGallery.prevImage()" aria-label="Previous">
        <i class="fas fa-chevron-left"></i>
    </button>
    <div class="lightbox-img-wrap">
        <img id="lightbox-img" src="" alt="">
    </div>
    <div class="lightbox-caption">
        <div class="lightbox-caption-title" id="lightbox-title"></div>
        <div class="lightbox-caption-cat" id="lightbox-cat"></div>
    </div>
    <button class="lightbox-nav" id="lightbox-next" onclick="TGGallery.nextImage()" aria-label="Next">
        <i class="fas fa-chevron-right"></i>
    </button>
    <div class="lightbox-counter" id="lightbox-counter"></div>
</div>

<!-- ════════════════ VIDEO POPUP ════════════════ -->
<div id="video-popup" role="dialog" aria-modal="true" aria-label="Video popup">
    <div class="video-popup-inner">
        <button class="video-popup-close" onclick="TGGallery.closeVideo()" aria-label="Close video">
            <i class="fas fa-times"></i>
        </button>
        <iframe id="video-iframe"
                src=""
                allowfullscreen
                allow="autoplay; encrypted-media"
                title="TG Esports Video"></iframe>
    </div>
</div>

<!-- ════════════════ GALLERY JS ════════════════ -->
<script src="<?= ASSETS_URL ?>/js/gallery.js" defer></script>

<?php include __DIR__ . '/includes/footer.php'; ?>
