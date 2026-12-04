<?php
// 404.php – Custom 404 Page (Page Not Found)
require_once __DIR__ . '/config/site.php';
$page_title = "404 - Shipwrecked | Total Gaming Esports";
include __DIR__ . '/includes/header.php';
?>

<section class="page-hero flex items-center justify-center text-center px-4" style="min-height: 80vh; background: radial-gradient(circle at center, rgba(214,40,40,0.12) 0%, rgba(14,14,16,1) 80%);">
    <div class="page-hero-grid" style="position: absolute; inset: 0; background-image: linear-gradient(var(--black-5) 1px, transparent 1px), linear-gradient(90deg, var(--black-5) 1px, transparent 1px); opacity: 0.12; pointer-events: none;"></div>
    
    <div class="relative z-10 max-w-xl mx-auto" data-aos="zoom-in" data-aos-duration="800">
        <!-- Shipwreck Icon -->
        <div style="width: 110px; height: 110px; border-radius: 50%; background: rgba(214,40,40,0.08); border: 2px solid var(--red); display: flex; align-items: center; justify-content: center; margin: 0 auto 28px; box-shadow: 0 0 35px rgba(214,40,40,0.25);">
            <i class="fas fa-anchor-slash" style="font-size: 3rem; color: var(--red);"></i>
        </div>

        <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-red/10 border border-red/20 text-red-500 text-xs font-semibold tracking-[4px] uppercase mb-4" style="color:var(--red); border-color: rgba(214,40,40,0.3); background: rgba(214,40,40,0.1);">
            <span class="w-1.5 h-1.5 rounded-full bg-red-500 animate-ping"></span>
            ERROR 404
        </div>

        <h1 class="font-bebas text-5xl md:text-7xl tracking-wide text-white uppercase mb-4">
            SHIP<span>WRECKED</span>
        </h1>

        <p class="text-gray-400 text-sm md:text-base leading-relaxed mb-8 max-w-md mx-auto" style="color:var(--gray-mid);">
            The coordinates you followed led into a rocky reef. The page you are looking for has been sunk or moved to another harbor.
        </p>

        <div class="w-20 h-[3px] bg-gradient-to-r from-transparent via-red-500 to-transparent mx-auto my-6 rounded-full" style="background: linear-gradient(90deg, transparent, var(--red), transparent);"></div>

        <a href="<?= BASE_URL ?>/" class="btn btn-gold btn-lg inline-flex items-center gap-2">
            <i class="fas fa-compass"></i> Return To Port
        </a>
    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
