<?php
require_once __DIR__ . '/config/site.php';

$page = 'cart';
$page_title = 'Shopping Cart – ' . SITE_NAME;
$page_description = 'Manage your items in the Captain\'s Store cart before proceeding to checkout.';

include __DIR__ . '/includes/header.php';
?>

<?php
$banner_title = "SHOPPING CART";
$banner_tag = "CAPTAIN'S STORE";
$banner_desc = "Review your items before setting sail to checkout.";
$breadcrumbs = [
    "Store" => BASE_URL . "/store",
    "Cart" => ""
];
include __DIR__ . '/includes/banner.php';
?>

<section class="section" style="background:var(--black-2);">
    <div class="container">
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            <!-- Left Side: Cart Items List -->
            <div class="lg:col-span-2 flex flex-col gap-6" data-aos="fade-right">
                <div class="glass-card" style="padding:32px;">
                    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:24px;border-bottom:1px solid var(--black-5);padding-bottom:16px;">
                        <h2 style="font-family:var(--font-heading);font-size:1.8rem;letter-spacing:2px;" class="text-white">CART ITEMS (<span id="cart-count-display">0</span>)</h2>
                        <a href="store" class="text-gold hover:underline text-sm"><i class="fas fa-arrow-left mr-2"></i> Continue Shopping</a>
                    </div>
                    <div id="cart-items-list" class="flex flex-col gap-6">
                        <!-- Populated by cart.js -->
                    </div>
                </div>
            </div>

            <!-- Right Side: Order Summary -->
            <div data-aos="fade-left">
                <div class="glass-card flex flex-col gap-6" style="padding:32px;position:sticky;top:100px;">
                    <h2 style="font-family:var(--font-heading);font-size:1.8rem;letter-spacing:2px;border-bottom:1px solid var(--black-5);padding-bottom:16px;" class="text-white">ORDER SUMMARY</h2>
                    
                    <div class="flex justify-between text-sm text-gray-400">
                        <span>Subtotal</span>
                        <span id="cart-subtotal" class="text-white font-semibold">₹0.00</span>
                    </div>
                    <div class="flex justify-between text-sm text-gray-400">
                        <span>Discount</span>
                        <span id="cart-discount" class="text-green-400 font-semibold">—</span>
                    </div>
                    <div class="flex justify-between text-sm text-gray-400">
                        <span>Shipping</span>
                        <span id="cart-shipping" class="text-white font-semibold">—</span>
                    </div>
                    <div class="border-t border-[#222] my-2"></div>
                    <div class="flex justify-between text-base font-bold">
                        <span>Order Total</span>
                        <span id="cart-total" class="text-gold text-lg">₹0.00</span>
                    </div>

                    <!-- Coupon Code Form -->
                    <form id="coupon-form" class="mt-4">
                        <div class="flex gap-2">
                            <input type="text" id="coupon-input" placeholder="Coupon Code" class="flex-1 bg-[#141414] border border-[#222] px-4 py-2 rounded-lg text-sm focus:border-gold outline-none text-white uppercase">
                            <button type="submit" class="bg-gold text-black hover:bg-yellow-500 px-4 py-2 rounded-lg font-bold text-xs uppercase tracking-wider transition-all duration-200">Apply</button>
                        </div>
                    </form>

                    <!-- Checkout Button -->
                    <button id="checkout-btn" class="w-full bg-gold text-black hover:bg-yellow-500 py-3 rounded-lg font-bold text-sm tracking-wider uppercase transition-all duration-200 mt-4 flex items-center justify-center gap-2">
                        <i class="fas fa-shopping-bag"></i> Proceed to Checkout
                    </button>

                    <!-- Trust Badges -->
                    <div class="mt-6 flex flex-col gap-3 border-t border-[#222] pt-6">
                        <div class="flex items-center gap-3 text-xs text-gray-400">
                            <i class="fas fa-shield-halved text-gold text-sm"></i>
                            <span>Secure checkout powered by Razorpay</span>
                        </div>
                        <div class="flex items-center gap-3 text-xs text-gray-400">
                            <i class="fas fa-truck text-gold text-sm"></i>
                            <span>Free shipping on orders above ₹999</span>
                        </div>
                        <div class="flex items-center gap-3 text-xs text-gray-400">
                            <i class="fas fa-rotate text-gold text-sm"></i>
                            <span>Easy returns & replacements</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
