<?php
// 500.php – Custom 500 Page (Server Error)
require_once __DIR__ . '/config/site.php';
$page_title = "500 - Rough Seas | Total Gaming Esports";
include __DIR__ . '/includes/header.php';
?>

<section class="page-hero flex items-center justify-center text-center px-4" style="min-height: 80vh; background: radial-gradient(circle at center, rgba(245,197,66,0.08) 0%, rgba(14,14,16,1) 80%);">
    <div class="page-hero-grid" style="position: absolute; inset: 0; background-image: linear-gradient(var(--black-5) 1px, transparent 1px), linear-gradient(90deg, var(--black-5) 1px, transparent 1px); opacity: 0.12; pointer-events: none;"></div>
    
    <div class="relative z-10 max-w-xl mx-auto" data-aos="zoom-in" data-aos-duration="800">
        <!-- Storm Icon -->
        <div style="width: 110px; height: 110px; border-radius: 50%; background: rgba(245,197,66,0.08); border: 2px solid var(--gold); display: flex; align-items: center; justify-content: center; margin: 0 auto 28px; box-shadow: 0 0 35px rgba(245,197,66,0.25);">
            <i class="fas fa-cloud-showers-water" style="font-size: 3rem; color: var(--gold);"></i>
        </div>

        <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-gold/10 border border-gold/20 text-gold text-xs font-semibold tracking-[4px] uppercase mb-4" style="color:var(--gold); border-color: rgba(245,197,66,0.3); background: rgba(245,197,66,0.1);">
            <span class="w-1.5 h-1.5 rounded-full bg-gold animate-pulse"></span>
            ERROR 500
        </div>

        <h1 class="font-bebas text-5xl md:text-7xl tracking-wide text-white uppercase mb-4">
            ROUGH <span>SEAS</span>
        </h1>

        <p class="text-gray-400 text-sm md:text-base leading-relaxed mb-8 max-w-md mx-auto" style="color:var(--gray-mid); font-family:var(--font-body);">
            We hit an unexpected storm on our server side. The deckhands are already working on securing the sails. Please try again shortly.
        </p>

        <div class="w-20 h-[3px] bg-gradient-to-r from-transparent via-gold to-transparent mx-auto my-6 rounded-full"></div>

        <div class="flex flex-wrap justify-center gap-4">
            <button onclick="window.location.reload();" class="btn btn-gold btn-lg inline-flex items-center gap-2">
                <i class="fas fa-rotate-right"></i> Try Again
            </button>
            <a href="<?= BASE_URL ?>/" class="btn btn-outline btn-lg inline-flex items-center gap-2" style="border: 1px solid rgba(255,255,255,0.1); color:#FFF; padding: 12px 24px;">
                <i class="fas fa-house"></i> Go Home
            </a>
        </div>
    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
