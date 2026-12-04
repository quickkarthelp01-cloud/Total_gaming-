<?php
// includes/banner.php – Master Reusable Page Banner
// Required variables: $banner_title, $banner_tag (optional), $banner_desc (optional), $breadcrumbs (array of Name => Link)

$banner_title = $banner_title ?? $page_title ?? 'Total Gaming';
$banner_tag = $banner_tag ?? 'THE BLACK FLEET';
$banner_desc = $banner_desc ?? '';
$breadcrumbs = $breadcrumbs ?? [];

// Unify Title styling: split last word and wrap in gold span
$title_parts = explode(' ', $banner_title);
$last_word = '';
if (count($title_parts) > 1) {
    $last_word = array_pop($title_parts);
    $main_title = implode(' ', $title_parts) . ' <span>' . htmlspecialchars($last_word) . '</span>';
} else {
    $main_title = htmlspecialchars($banner_title);
}
?>
<!-- ════════════════ MASTER PAGE HERO BANNER ════════════════ -->
<section class="page-hero" style="min-height:360px; padding: 120px 20px 40px; display: flex; align-items: center; justify-content: center; position: relative; overflow: hidden; background: var(--black);">
    <!-- Unified Visual Grid Overlay -->
    <div class="page-hero-grid" style="position: absolute; inset: 0; background-image: linear-gradient(var(--black-5) 1px, transparent 1px), linear-gradient(90deg, var(--black-5) 1px, transparent 1px); opacity: 0.15; pointer-events: none;"></div>
    
    <!-- Cinematic light shafts and color overlays -->
    <div style="position:absolute;inset:0;background:
        radial-gradient(ellipse 60% 80% at 50% 0%,rgba(245,197,66,0.08) 0%,transparent 60%),
        radial-gradient(ellipse 40% 40% at 10% 100%,rgba(214,40,40,0.04) 0%,transparent 50%),
        radial-gradient(ellipse 30% 30% at 90% 80%,rgba(245,197,66,0.03) 0%,transparent 50%);
        pointer-events:none;"></div>
    
    <div class="page-hero-content text-center" data-aos="fade-up" style="position: relative; z-index: 2; width: 100%;">
        <!-- Standardized Gold Tag Accent -->
        <div class="page-hero-tag" style="color: var(--gold); font-size: 0.75rem; font-weight: 600; letter-spacing: 5px; text-transform: uppercase; margin-bottom: 8px; font-family: var(--font-body);">
            ⚓ <?= htmlspecialchars($banner_tag) ?>
        </div>
        
        <!-- Standardized Typography -->
        <h1 class="page-hero-title text-white" style="font-family: 'Bebas Neue', sans-serif; font-size: clamp(3rem, 7vw, 5.5rem); letter-spacing: 4px; line-height: 1.0; text-transform: uppercase;">
            <?= $main_title ?>
        </h1>
        
        <?php if (!empty($banner_desc)): ?>
            <p class="page-hero-desc" style="max-width: 600px; margin: 15px auto 0; color: var(--gray-mid); font-size: 0.95rem; line-height: 1.6; font-family: var(--font-body);">
                <?= htmlspecialchars($banner_desc) ?>
            </p>
        <?php endif; ?>
        
        <!-- Gold Accents and Border Spacing -->
        <div class="page-hero-line" style="width: 80px; height: 3px; background: linear-gradient(90deg, var(--gold), var(--gold-dark)); margin: 25px auto; border-radius: 2px;"></div>
        
        <!-- Unified Breadcrumbs -->
        <nav class="breadcrumbs" style="display: flex; align-items: center; justify-content: center; gap: 10px; font-size: 0.75rem; text-transform: uppercase; letter-spacing: 2px; color: var(--gray-mid); margin-top: 15px; font-family: var(--font-body);">
            <a href="<?= BASE_URL ?>/" style="color: var(--gray-mid); transition: color 0.3s; text-decoration: none;" onmouseover="this.style.color='var(--gold)'" onmouseout="this.style.color='var(--gray-mid)'">Home</a>
            <?php foreach ($breadcrumbs as $name => $link): ?>
                <span style="color: var(--gold); opacity: 0.6;"><i class="fas fa-chevron-right" style="font-size: 0.65rem;"></i></span>
                <?php if ($link): ?>
                    <a href="<?= htmlspecialchars($link) ?>" style="color: var(--gray-mid); transition: color 0.3s; text-decoration: none;" onmouseover="this.style.color='var(--gold)'" onmouseout="this.style.color='var(--gray-mid)'"><?= htmlspecialchars($name) ?></a>
                <?php else: ?>
                    <span style="color: var(--white); font-weight: 700;"><?= htmlspecialchars($name) ?></span>
                <?php endif; ?>
            <?php endforeach; ?>
        </nav>
    </div>
</section>
