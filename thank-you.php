<?php
require_once __DIR__ . '/config/site.php';

// Validate order number parameter
$order_number = trim($_GET['order_number'] ?? '');
if (empty($order_number)) {
    header("Location: " . BASE_URL . "/store");
    exit;
}

$page = 'checkout';
$page_title = 'Thank You – Total Gaming Esports';
$page_description = 'Order placed successfully. Thank you for your support!';

include __DIR__ . '/includes/header.php';
?>

<?php
$banner_title = "THANK YOU";
$banner_tag = "ORDER COMPLETE";
$banner_desc = "Your order has been placed successfully.";
$breadcrumbs = [
    "Store" => BASE_URL . "/store",
    "Order Complete" => ""
];
include __DIR__ . '/includes/banner.php';
?>

<section class="section" style="background:var(--black-2); padding-bottom:120px;">
    <div class="container">
        <div class="max-w-xl mx-auto" data-aos="zoom-in">
            <div class="glass-card text-center" style="padding:48px; border: 1px solid rgba(245, 197, 66, 0.25); background: rgba(15, 15, 15, 0.65); backdrop-filter: blur(12px); -webkit-backdrop-filter: blur(12px); border-radius: 20px; box-shadow: 0 10px 40px rgba(0, 0, 0, 0.5);">
                <div style="width:80px;height:80px;border-radius:50%;background:rgba(74,222,128,0.1);border:2px solid #4ade80;display:flex;align-items:center;justify-content:center;margin:0 auto 24px;box-shadow: 0 0 20px rgba(74,222,128,0.15);">
                    <i class="fas fa-check text-green-400 text-3xl"></i>
                </div>
                <h2 style="font-family:var(--font-heading);font-size:2.4rem;letter-spacing:2px;color:var(--white);margin-bottom:16px;">ORDER PLACED SUCCESSFULLY!</h2>
                <p class="text-gray-400 text-sm mb-8 leading-relaxed" style="color:var(--gray-mid); font-size: 0.95rem; line-height: 1.7; max-width: 440px; margin-left: auto; margin-right: auto;">
                    Thank you for supporting Total Gaming Esports! Your payment was verified, and our crew is now preparing your cargo. ⚓
                </p>
                
                <div class="bg-[#101010] border border-[#222] rounded-lg p-5 mb-8" style="background: rgba(10,10,10,0.8); border: 1px solid rgba(245, 197, 66, 0.15);">
                    <span class="text-gray-500 text-xs block uppercase tracking-wider mb-2" style="color:var(--gray-dark); font-weight: 600;">Your Order Number</span>
                    <span class="text-gold font-mono font-bold text-xl" style="color:var(--gold); text-shadow: 0 0 10px rgba(245,197,66,0.2);"><?= htmlspecialchars($order_number) ?></span>
                </div>

                <div class="flex flex-col sm:flex-row gap-4 justify-center">
                    <a href="<?= BASE_URL ?>/order-tracking" class="btn btn-gold flex-1" style="font-family: var(--font-heading); padding: 14px; font-weight: 700; border-radius: 8px; text-decoration:none; text-align:center;">
                        <i class="fas fa-truck mr-2"></i> Track Order
                    </a>
                    <a href="<?= BASE_URL ?>/store" class="btn btn-outline flex-1" style="font-family: var(--font-heading); padding: 14px; font-weight: 700; border-radius: 8px; text-decoration:none; text-align:center; color: var(--white); border: 1px solid var(--white);">
                        <i class="fas fa-store mr-2"></i> Back to Store
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
