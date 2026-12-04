<?php
require_once __DIR__ . '/config/site.php';
require_once __DIR__ . '/config/database.php';

$page = 'order-tracking';
$page_title = 'Track Order – ' . SITE_NAME;
$page_description = 'Track your Captain\'s Store order delivery status and shipment details.';

$order_number = trim($_GET['order_number'] ?? '');
$customer_email = trim($_GET['email'] ?? '');
$order = null;
$error = '';

if (!empty($order_number) && !empty($customer_email)) {
    if (!filter_var($customer_email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } else {
        try {
            $pdo = db();
            $stmt = $pdo->prepare("SELECT * FROM orders WHERE order_number = ? AND customer_email = ?");
            $stmt->execute([$order_number, $customer_email]);
            $order = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$order) {
                $error = 'No order found with those details. Please check your order number and email.';
            }
        } catch (Exception $e) {
            $error = 'Error querying the database. Please try again later.';
        }
    }
}

include __DIR__ . '/includes/header.php';
?>

<?php
$banner_title = "TRACK ORDER";
$banner_tag = "CARGO STATUS";
$banner_desc = "Check the progress of your Fleet gear shipment.";
$breadcrumbs = [
    "Store" => BASE_URL . "/store",
    "Track Order" => ""
];
include __DIR__ . '/includes/banner.php';
?>

<section class="section" style="background:var(--black-2);">
    <div class="container max-w-4xl">
        
        <!-- Tracking Form -->
        <div class="glass-card mb-8" style="padding:32px;" data-aos="fade-up">
            <h2 style="font-family:var(--font-heading);font-size:1.8rem;letter-spacing:2px;border-bottom:1px solid var(--black-5);padding-bottom:16px;" class="text-white mb-6">FIND YOUR ORDER</h2>
            
            <?php if (!empty($error)): ?>
                <div class="mb-6 p-4 bg-red-900/20 border border-red-500/30 text-red-400 text-sm rounded-lg">
                    <i class="fas fa-circle-exclamation mr-2"></i> <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>

            <form method="GET" action="order-tracking" class="grid grid-cols-1 md:grid-cols-3 gap-4 items-end">
                <div>
                    <label class="block text-xs uppercase tracking-wider text-gray-400 mb-2">Order Number *</label>
                    <input type="text" name="order_number" value="<?= htmlspecialchars($order_number) ?>" placeholder="e.g. TG2026XXXXXXXX" required class="w-full bg-[#141414] border border-[#222] px-4 py-3 rounded-lg text-sm focus:border-gold outline-none text-white">
                </div>
                <div>
                    <label class="block text-xs uppercase tracking-wider text-gray-400 mb-2">Email Address *</label>
                    <input type="email" name="email" value="<?= htmlspecialchars($customer_email) ?>" placeholder="your@email.com" required class="w-full bg-[#141414] border border-[#222] px-4 py-3 rounded-lg text-sm focus:border-gold outline-none text-white">
                </div>
                <div>
                    <button type="submit" class="w-full bg-gold text-black hover:bg-yellow-500 py-3 rounded-lg font-bold text-sm tracking-wider uppercase transition-all duration-200">
                        <i class="fas fa-search mr-2"></i> Search Cargo
                    </button>
                </div>
            </form>
        </div>

        <?php if ($order): 
            $items = json_decode($order['items_json'], true) ?: [];
            $address = json_decode($order['shipping_address'], true) ?: [];
            $status = $order['order_status'];

            // Timeline status config
            $statuses = ['Pending', 'Processing', 'Shipped', 'Delivered'];
            $currentIdx = array_search($status, $statuses);
            if ($currentIdx === false && $status === 'Cancelled') {
                $currentIdx = -1;
            }
        ?>
            <!-- Order Tracking Details -->
            <div class="glass-card" style="padding:32px;" data-aos="fade-up">
                <div class="flex flex-col sm:flex-row justify-between sm:items-center border-b border-[#222] pb-6 mb-8 gap-4">
                    <div>
                        <span class="text-xs text-gray-500 uppercase tracking-widest block">ORDER NUMBER</span>
                        <h3 class="text-gold font-mono font-bold text-lg"><?= htmlspecialchars($order['order_number']) ?></h3>
                    </div>
                    <div>
                        <span class="text-xs text-gray-500 uppercase tracking-widest block text-left sm:text-right">PLACED ON</span>
                        <span class="text-white text-sm font-semibold"><?= date('F j, Y', strtotime($order['created_at'])) ?></span>
                    </div>
                </div>

                <!-- Status Timeline -->
                <?php if ($status === 'Cancelled'): ?>
                    <div class="p-4 bg-red-900/10 border border-red-500/20 text-red-400 rounded-lg text-center mb-8">
                        <i class="fas fa-circle-xmark text-lg mr-2"></i> This order has been cancelled.
                    </div>
                <?php else: ?>
                    <div class="mb-12">
                        <div class="flex items-center justify-between relative">
                            <!-- Progress Bar line -->
                            <div class="absolute left-0 right-0 h-1 bg-[#222] top-1/2 -translate-y-1/2 z-0"></div>
                            <div class="absolute left-0 h-1 bg-gold top-1/2 -translate-y-1/2 z-0 transition-all duration-500" style="width: <?= $currentIdx * 33.33 ?>%;"></div>
                            
                            <?php foreach ($statuses as $i => $s): 
                                $isCompleted = $i <= $currentIdx;
                                $isActive = $i === $currentIdx;
                                $icon = match($s) {
                                    'Pending' => 'fa-receipt',
                                    'Processing' => 'fa-gears',
                                    'Shipped' => 'fa-truck-fast',
                                    'Delivered' => 'fa-box-open',
                                };
                            ?>
                                <div class="flex flex-col items-center z-10 relative">
                                    <div class="w-10 h-10 rounded-50% flex items-center justify-center border-2 transition-all duration-300 <?= $isActive ? 'bg-gold border-gold text-black scale-110 shadow-[0_0_15px_rgba(245,197,66,0.4)]' : ($isCompleted ? 'bg-black border-gold text-gold' : 'bg-black border-[#222] text-gray-600') ?>" style="border-radius: 50%;">
                                        <i class="fas <?= $icon ?> text-sm"></i>
                                    </div>
                                    <span class="text-[10px] md:text-xs uppercase tracking-wider mt-2 font-bold <?= $isActive ? 'text-gold' : ($isCompleted ? 'text-white' : 'text-gray-500') ?>"><?= $s ?></span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Order Content & Details Grid -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-8 pt-6 border-t border-[#222]">
                    <!-- Items Purchased -->
                    <div>
                        <h4 style="font-family:var(--font-heading);font-size:1.3rem;letter-spacing:1px;" class="text-white mb-4">ITEMS ORDERED</h4>
                        <div class="flex flex-col gap-4">
                            <?php foreach ($items as $item): ?>
                                <div class="flex justify-between items-center text-sm border-b border-[#141414] pb-3 last:border-b-0">
                                    <div>
                                        <span class="font-semibold text-white block"><?= htmlspecialchars($item['name']) ?></span>
                                        <span class="text-xs text-gray-500"><?= !empty($item['size']) ? 'Size: ' . htmlspecialchars($item['size']) . ' | ' : '' ?>Qty: <?= intval($item['qty']) ?></span>
                                    </div>
                                    <span class="font-bold text-gold">₹<?= number_format(floatval($item['price']) * intval($item['qty']), 2) ?></span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <!-- Shipping Address & Delivery Details -->
                    <div class="flex flex-col gap-6">
                        <div>
                            <h4 style="font-family:var(--font-heading);font-size:1.3rem;letter-spacing:1px;" class="text-white mb-2">SHIPPING ADDRESS</h4>
                            <p class="text-sm text-gray-400 leading-relaxed">
                                <strong class="text-white"><?= htmlspecialchars($order['customer_name']) ?></strong><br>
                                <?= htmlspecialchars($address['line1'] ?? '') ?><br>
                                <?= htmlspecialchars($address['city'] ?? '') ?>, <?= htmlspecialchars($address['state'] ?? '') ?> - <?= htmlspecialchars($address['pincode'] ?? '') ?><br>
                                <span class="text-xs text-gray-500">Phone: <?= htmlspecialchars($order['customer_phone']) ?></span>
                            </p>
                        </div>

                        <?php if (!empty($order['tracking_id'])): ?>
                            <div>
                                <h4 style="font-family:var(--font-heading);font-size:1.3rem;letter-spacing:1px;" class="text-white mb-2">TRACKING ID</h4>
                                <span class="font-mono text-white text-sm bg-[#141414] border border-[#222] px-3 py-1.5 rounded-lg inline-block"><?= htmlspecialchars($order['tracking_id']) ?></span>
                            </div>
                        <?php endif; ?>

                        <div>
                            <h4 style="font-family:var(--font-heading);font-size:1.3rem;letter-spacing:1px;" class="text-white mb-2">PAYMENT SUMMARY</h4>
                            <div class="text-sm text-gray-400 flex flex-col gap-1.5">
                                <div class="flex justify-between">
                                    <span>Payment Status</span>
                                    <span class="font-bold text-white"><?= htmlspecialchars($order['payment_status']) ?></span>
                                </div>
                                <div class="flex justify-between">
                                    <span>Order Total</span>
                                    <span class="font-bold text-gold">₹<?= number_format(floatval($order['total']), 2) ?></span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>

    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
