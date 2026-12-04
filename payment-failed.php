<?php
require_once __DIR__ . '/config/site.php';

$page = 'checkout';
$page_title = 'Payment Failed – Total Gaming Esports';
$page_description = 'Payment was not completed. No order has been placed.';

include __DIR__ . '/includes/header.php';
?>

<?php
$banner_title = "PAYMENT FAILED";
$banner_tag = "SECURE CHECKOUT";
$banner_desc = "Your payment could not be processed.";
$breadcrumbs = [
    "Store" => BASE_URL . "/store",
    "Cart" => BASE_URL . "/cart",
    "Payment Failed" => ""
];
include __DIR__ . '/includes/banner.php';
?>

<section class="section" style="background:var(--black-2); padding-bottom:120px;">
    <div class="container">
        <div class="max-w-xl mx-auto" data-aos="zoom-in">
            <div class="glass-card text-center" style="padding:48px; border: 1px solid rgba(214, 40, 40, 0.25); background: rgba(25, 20, 20, 0.55); backdrop-filter: blur(12px); -webkit-backdrop-filter: blur(12px); border-radius: 20px;">
                <div style="width:80px;height:80px;border-radius:50%;background:rgba(214,40,40,0.1);border:2px solid var(--red);display:flex;align-items:center;justify-content:center;margin:0 auto 24px;box-shadow: 0 0 20px rgba(214,40,40,0.15);">
                    <i class="fas fa-times text-red-500 text-3xl" style="color:var(--red);"></i>
                </div>
                <h2 style="font-family:var(--font-heading);font-size:2.4rem;letter-spacing:2px;color:var(--white);margin-bottom:16px;">PAYMENT NOT COMPLETED</h2>
                <p class="text-gray-400 text-sm mb-8 leading-relaxed" style="color:var(--gray-mid); font-size: 1.05rem; line-height: 1.7; max-width: 440px; margin-left: auto; margin-right: auto; font-weight: 500;">
                    Your payment was not completed. No order has been placed.
                </p>
                <div class="flex flex-col sm:flex-row gap-4 justify-center">
                    <a href="<?= BASE_URL ?>/checkout" class="btn btn-gold flex-1" style="font-family: var(--font-heading); padding: 15px; font-weight: 700; border-radius: 8px; text-decoration:none; text-align:center;">
                        <i class="fas fa-rotate-left mr-2"></i> Try Again
                    </a>
                    <a href="<?= BASE_URL ?>/store" class="btn btn-outline flex-1" style="font-family: var(--font-heading); padding: 14px; font-weight: 700; border-radius: 8px; text-decoration:none; text-align:center;">
                        <i class="fas fa-store mr-2"></i> Back to Store
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
