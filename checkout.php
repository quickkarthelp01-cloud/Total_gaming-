<?php
require_once __DIR__ . '/config/site.php';
require_once __DIR__ . '/config/razorpay.php';

$gateway_configured = defined('RZP_IS_ENABLED') && RZP_IS_ENABLED && !empty(RZP_KEY_ID) && !empty(RZP_KEY_SECRET);

$page = 'checkout';
$page_title = 'Checkout – ' . SITE_NAME;
$page_description = 'Secure checkout using Razorpay for your Captain\'s Store order.';

include __DIR__ . '/includes/header.php';
?>

<?php
$banner_title = "CHECKOUT";
$banner_tag = "SECURE CHECKOUT";
$banner_desc = "Secure payment and shipping details.";
$breadcrumbs = [
    "Store" => BASE_URL . "/store",
    "Cart" => BASE_URL . "/cart",
    "Checkout" => ""
];
include __DIR__ . '/includes/banner.php';
?>

<section class="section" style="background:var(--black-2);">
    <div class="container">
        <!-- checkout container -->
        <div id="checkout-container" class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            <!-- Left Side: Shipping Form -->
            <div class="lg:col-span-2" data-aos="fade-right">
                <div class="glass-card" style="padding:32px;">
                    <h2 style="font-family:var(--font-heading);font-size:1.8rem;letter-spacing:2px;border-bottom:1px solid var(--black-5);padding-bottom:16px;" class="text-white mb-6">SHIPPING ADDRESS</h2>
                    
                    <form id="shipping-form" class="flex flex-col gap-5">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs uppercase tracking-wider text-gray-400 mb-2">Full Name *</label>
                                <input type="text" id="cust-name" required class="w-full bg-[#141414] border border-[#222] px-4 py-3 rounded-lg text-sm focus:border-gold outline-none text-white">
                            </div>
                            <div>
                                <label class="block text-xs uppercase tracking-wider text-gray-400 mb-2">Phone Number *</label>
                                <input type="tel" id="cust-phone" required class="w-full bg-[#141414] border border-[#222] px-4 py-3 rounded-lg text-sm focus:border-gold outline-none text-white">
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs uppercase tracking-wider text-gray-400 mb-2">Email Address *</label>
                            <input type="email" id="cust-email" required class="w-full bg-[#141414] border border-[#222] px-4 py-3 rounded-lg text-sm focus:border-gold outline-none text-white">
                        </div>

                        <div>
                            <label class="block text-xs uppercase tracking-wider text-gray-400 mb-2">Street Address *</label>
                            <input type="text" id="cust-address" placeholder="House number and street name" required class="w-full bg-[#141414] border border-[#222] px-4 py-3 rounded-lg text-sm focus:border-gold outline-none text-white">
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <div>
                                <label class="block text-xs uppercase tracking-wider text-gray-400 mb-2">City *</label>
                                <input type="text" id="cust-city" required class="w-full bg-[#141414] border border-[#222] px-4 py-3 rounded-lg text-sm focus:border-gold outline-none text-white">
                            </div>
                            <div>
                                <label class="block text-xs uppercase tracking-wider text-gray-400 mb-2">State *</label>
                                <input type="text" id="cust-state" required class="w-full bg-[#141414] border border-[#222] px-4 py-3 rounded-lg text-sm focus:border-gold outline-none text-white">
                            </div>
                            <div>
                                <label class="block text-xs uppercase tracking-wider text-gray-400 mb-2">Pincode *</label>
                                <input type="text" id="cust-pincode" required class="w-full bg-[#141414] border border-[#222] px-4 py-3 rounded-lg text-sm focus:border-gold outline-none text-white">
                            </div>
                        </div>

                        <div class="mt-4">
                            <?php if ($gateway_configured): ?>
                                <button type="submit" class="w-full bg-gold text-black hover:bg-yellow-500 py-3 rounded-lg font-bold text-sm tracking-wider uppercase transition-all duration-200">
                                    <i class="fas fa-lock mr-2"></i> Proceed To Pay
                                </button>
                            <?php else: ?>
                                <button type="button" disabled class="w-full bg-[#222] text-[#555] py-3 rounded-lg font-bold text-sm tracking-wider uppercase cursor-not-allowed" style="border: 1px solid #333;">
                                    <i class="fas fa-ban mr-2"></i> Checkout Disabled
                                </button>
                                <p style="color: var(--red); font-size: 0.8rem; text-align: center; margin-top: 10px; font-weight: 600;">
                                    <i class="fas fa-triangle-exclamation mr-1"></i> Payment Gateway Not Configured
                                </p>
                            <?php endif; ?>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Right Side: Order Summary -->
            <div data-aos="fade-left">
                <div class="glass-card flex flex-col gap-6" style="padding:32px;position:sticky;top:100px;">
                    <h2 style="font-family:var(--font-heading);font-size:1.8rem;letter-spacing:2px;border-bottom:1px solid var(--black-5);padding-bottom:16px;" class="text-white">ORDER SUMMARY</h2>
                    
                    <div id="checkout-summary-items" class="flex flex-col gap-4 max-h-60 overflow-y-auto pr-2">
                        <!-- Populated dynamically -->
                    </div>

                    <div class="border-t border-[#222] pt-4">
                        <div class="flex justify-between text-xs text-gray-400 mb-2">
                            <span>Subtotal</span>
                            <span id="summary-subtotal" class="text-white">₹0.00</span>
                        </div>
                        <div class="flex justify-between text-xs text-gray-400 mb-2">
                            <span>Discount</span>
                            <span id="summary-discount" class="text-green-400">—</span>
                        </div>
                        <div class="flex justify-between text-xs text-gray-400 mb-2">
                            <span>Shipping</span>
                            <span id="summary-shipping" class="text-white">FREE</span>
                        </div>
                        <div class="border-t border-[#222] my-2"></div>
                        <div class="flex justify-between text-sm font-bold">
                            <span>Total Amount</span>
                            <span id="summary-total" class="text-gold text-base">₹0.00</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

    </div>
</section>

<!-- Razorpay Integration -->
<script src="https://checkout.razorpay.com/v1/checkout.js"></script>

<script>
document.addEventListener('DOMContentLoaded', () => {
    // 1. Check if cart is empty
    const cart = TGCart.get();
    if (cart.length === 0) {
        window.location.href = 'store';
        return;
    }

    // 2. Populate Order Summary
    const summaryItems = document.getElementById('checkout-summary-items');
    summaryItems.innerHTML = cart.map(item => `
        <div class="flex justify-between items-center gap-4 text-sm">
            <div class="flex-1">
                <div class="font-semibold text-white">${item.name}</div>
                <div class="text-xs text-gray-500">${item.size ? 'Size: ' + item.size + ' | ' : ''}Qty: ${item.qty}</div>
            </div>
            <div class="font-bold text-gold">₹${(parseFloat(item.price) * item.qty).toFixed(2)}</div>
        </div>
    `).join('');

    const subtotal = TGCart.getTotal();
    const couponDiscount = parseFloat(sessionStorage.getItem('tg_coupon_discount') || '0');
    const shipping = subtotal >= 999 ? 0 : 99;
    const total = Math.max(subtotal - couponDiscount + shipping, 0);

    document.getElementById('summary-subtotal').textContent = `₹${subtotal.toFixed(2)}`;
    document.getElementById('summary-discount').textContent = couponDiscount > 0 ? `-₹${couponDiscount.toFixed(2)}` : '—';
    document.getElementById('summary-shipping').textContent = shipping === 0 ? 'FREE' : `₹${shipping.toFixed(2)}`;
    document.getElementById('summary-total').textContent = `₹${total.toFixed(2)}`;

    // 3. Handle Form Submit -> Create Order -> Razorpay Modal
    const form = document.getElementById('shipping-form');
    form.addEventListener('submit', (e) => {
        e.preventDefault();

        const name = document.getElementById('cust-name').value.trim();
        const email = document.getElementById('cust-email').value.trim();
        const phone = document.getElementById('cust-phone').value.trim();
        const address_line = document.getElementById('cust-address').value.trim();
        const city = document.getElementById('cust-city').value.trim();
        const state = document.getElementById('cust-state').value.trim();
        const pincode = document.getElementById('cust-pincode').value.trim();

        if (name.length < 2) {
            TGToast.show('Full Name must be at least 2 characters.', 'error');
            return;
        }
        if (!/^[6-9]\d{9}$/.test(phone)) {
            TGToast.show('Please enter a valid 10-digit mobile number starting with 6-9.', 'error');
            return;
        }
        if (!/^[^@\s]+@[^@\s]+\.[^@\s]+$/.test(email)) {
            TGToast.show('Please enter a valid email address.', 'error');
            return;
        }
        if (address_line.length < 5) {
            TGToast.show('Street Address must be at least 5 characters.', 'error');
            return;
        }
        if (city.length === 0) {
            TGToast.show('City is required.', 'error');
            return;
        }
        if (state.length === 0) {
            TGToast.show('State is required.', 'error');
            return;
        }
        if (!/^\d{6}$/.test(pincode)) {
            TGToast.show('Please enter a valid 6-digit pincode.', 'error');
            return;
        }

        const address = {
            line1: address_line,
            city: city,
            state: state,
            pincode: pincode
        };

        const payload = {
            action: 'create',
            amount: total,
            items: cart,
            name: name,
            email: email,
            phone: phone,
            address: address,
            coupon_code: sessionStorage.getItem('tg_coupon_code') || '',
            coupon_discount: couponDiscount
        };

        // Create Pending Order (Initialization)
        fetch('api/order.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(payload)
        })
        .then(res => res.json())
        .then(res => {
            if (!res.success) {
                TGToast.show(res.message || 'Failed to initialize order.', 'error');
                return;
            }

            const orderNumber = res.order_number;

            if (res.is_mock) {
                showMockPaymentModal(res, orderNumber);
                return;
            }

            // Open Razorpay Checkout Modal
            const options = {
                key: res.key_id,
                amount: res.amount,
                currency: res.currency,
                name: res.name,
                description: res.description,
                image: '<?= RZP_LOGO ?>',
                order_id: res.rzp_order_id,
                prefill: res.prefill,
                theme: res.theme,
                handler: function (response) {
                    verifyPayment({
                        razorpay_payment_id: response.razorpay_payment_id,
                        razorpay_order_id: response.razorpay_order_id,
                        razorpay_signature: response.razorpay_signature,
                        order_number: orderNumber
                    });
                },
                modal: {
                    ondismiss: function() {
                        window.location.href = 'payment-failed';
                    }
                }
            };
            const rzp = new Razorpay(options);
            rzp.open();
        })
        .catch(() => {
            window.location.href = 'payment-failed';
        });
    });

    function verifyPayment(paymentDetails) {
        paymentDetails.action = 'verify';
        
        fetch('api/order.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(paymentDetails)
        })
        .then(res => res.json())
        .then(res => {
            if (res.success) {
                // Clear Cart
                TGCart.clear();
                sessionStorage.removeItem('tg_coupon_code');
                sessionStorage.removeItem('tg_coupon_discount');
                window.location.href = 'thank-you?order_number=' + paymentDetails.order_number;
            } else {
                window.location.href = 'payment-failed';
            }
        })
        .catch(() => {
            window.location.href = 'payment-failed';
        });
    }

    function showMockPaymentModal(res, orderNumber) {
        const modalId = 'tg-mock-payment-overlay';
        let modal = document.getElementById(modalId);
        if (!modal) {
            modal = document.createElement('div');
            modal.id = modalId;
            modal.style.cssText = 'position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(5,5,5,0.85);display:flex;align-items:center;justify-content:center;z-index:99999;backdrop-filter:blur(10px);font-family:sans-serif;opacity:0;transition:opacity 0.3s ease;';
            document.body.appendChild(modal);
        }

        const formattedAmount = (res.amount / 100).toFixed(2);

        modal.innerHTML = `
            <div style="background:#121214;border:1px solid rgba(245, 197, 66, 0.2);border-radius:20px;padding:36px;max-width:440px;width:90%;box-shadow:0 15px 40px rgba(0,0,0,0.8);transform:scale(0.9);transition:transform 0.3s ease;position:relative;text-align:center;">
                
                <!-- Gold Badge -->
                <div style="background:rgba(245, 197, 66, 0.1);color:#F5C542;border:1px solid rgba(245, 197, 66, 0.3);padding:6px 14px;border-radius:20px;display:inline-block;font-size:0.75rem;font-weight:700;letter-spacing:1.5px;text-transform:uppercase;margin-bottom:20px;">
                    <i class="fas fa-flask mr-1"></i> Sandbox Mode
                </div>

                <h3 style="font-size:1.6rem;font-weight:800;color:#fff;margin:0 0 10px 0;letter-spacing:1px;font-family:var(--font-heading, inherit);">SIMULATED CHECKOUT</h3>
                <p style="font-size:0.85rem;color:#8a8a93;line-height:1.5;margin:0 0 24px 0;">This gateway simulates a secure payment verification. No real transaction will take place.</p>
                
                <!-- Details Box -->
                <div style="background:#1a1a1e;border:1px solid #28282c;border-radius:12px;padding:18px;text-align:left;margin-bottom:28px;">
                    <div style="display:flex;justify-content:space-between;margin-bottom:8px;font-size:0.8rem;color:#8a8a93;">
                        <span>Merchant:</span>
                        <span style="font-weight:600;color:#fff;margin-left:auto;">${res.name}</span>
                    </div>
                    <div style="display:flex;justify-content:space-between;margin-bottom:8px;font-size:0.8rem;color:#8a8a93;">
                        <span>Order No:</span>
                        <span style="font-weight:600;color:#fff;margin-left:auto;font-family:monospace;">${orderNumber}</span>
                    </div>
                    <div style="height:1px;background:#28282c;margin:12px 0;"></div>
                    <div style="display:flex;justify-content:space-between;font-size:0.95rem;font-weight:700;color:#fff;">
                        <span>Amount:</span>
                        <span style="color:#F5C542;margin-left:auto;">₹${formattedAmount}</span>
                    </div>
                </div>

                <!-- Action Buttons -->
                <div style="display:flex;flex-direction:column;gap:12px;">
                    <button id="mock-success-btn" style="background:#F5C542;color:#000;font-weight:700;font-size:0.85rem;letter-spacing:1px;border:none;padding:14px;border-radius:10px;cursor:pointer;text-transform:uppercase;transition:all 0.2s;box-shadow:0 4px 12px rgba(245, 197, 66, 0.25);">
                        <i class="fas fa-circle-check mr-1"></i> Simulate Successful Payment
                    </button>
                    
                    <button id="mock-fail-btn" style="background:#2b1618;color:#f87171;border:1px solid rgba(248, 113, 113, 0.2);font-weight:700;font-size:0.85rem;letter-spacing:1px;padding:14px;border-radius:10px;cursor:pointer;text-transform:uppercase;transition:all 0.2s;">
                        <i class="fas fa-circle-xmark mr-1"></i> Simulate Failed Payment
                    </button>

                    <button id="mock-cancel-btn" style="background:transparent;color:#8a8a93;border:1px solid #28282c;font-weight:600;font-size:0.85rem;padding:12px;border-radius:10px;cursor:pointer;transition:all 0.2s;margin-top:4px;">
                        Cancel
                    </button>
                </div>
            </div>
        `;

        // Trigger animations
        setTimeout(() => {
            modal.style.opacity = '1';
            modal.querySelector('div').style.transform = 'scale(1)';
        }, 10);

        // Bind events
        document.getElementById('mock-success-btn').onclick = function() {
            this.disabled = true;
            this.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i> Processing...';
            
            // Call verification endpoint with simulated details
            verifyPayment({
                razorpay_payment_id: 'pay_mock_' + Math.random().toString(36).substring(2, 12),
                razorpay_order_id: res.rzp_order_id,
                razorpay_signature: 'mock_sig_' + Math.random().toString(36).substring(2, 12),
                order_number: orderNumber
            });
        };

        document.getElementById('mock-fail-btn').onclick = function() {
            this.disabled = true;
            this.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i> Processing...';
            window.location.href = 'payment-failed';
        };

        document.getElementById('mock-cancel-btn').onclick = function() {
            modal.style.opacity = '0';
            modal.querySelector('div').style.transform = 'scale(0.9)';
            setTimeout(() => {
                modal.remove();
            }, 300);
        };
    }
});
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
