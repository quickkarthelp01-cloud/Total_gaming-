<?php
// admin/index.php – Customer E-Commerce Order Manager

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../../config/database.php';

// Enforce permission
require_permission('manage_orders');

$db = db();
$success_msg = '';
$error_msg = '';

$id = intval($_GET['id'] ?? 0);
$action = $_GET['action'] ?? 'list';

// Handle Order Status Updates
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $id > 0) {
    $order_status = $_POST['order_status'] ?? 'pending';
    $payment_status = $_POST['payment_status'] ?? 'pending';
    $tracking_id = trim($_POST['tracking_id'] ?? '');
    $notes = trim($_POST['notes'] ?? '');
    
    try {
        // Fetch order number for logs
        $ord_stmt = $db->prepare("SELECT order_number FROM orders WHERE id = ?");
        $ord_stmt->execute([$id]);
        $order_number = $ord_stmt->fetchColumn();
        
        if ($order_number) {
            $stmt = $db->prepare("
                UPDATE orders 
                SET order_status = ?, payment_status = ?, tracking_id = ?, notes = ? 
                WHERE id = ?
            ");
            $stmt->execute([$order_status, $payment_status, $tracking_id, $notes, $id]);
            
            log_activity('Update Order Status', "Updated status for order $order_number: Payment=$payment_status, Order=$order_status");
            $success_msg = "Order status updated successfully.";
        }
    } catch (PDOException $e) {
        $error_msg = "Database error: " . $e->getMessage();
    }
}

// Fetch single order details
$order = null;
$order_items = [];
if ($id > 0) {
    try {
        $stmt = $db->prepare("SELECT * FROM orders WHERE id = ?");
        $stmt->execute([$id]);
        $order = $stmt->fetch();
        
        if ($order) {
            // Load normalized order items
            $items_stmt = $db->prepare("SELECT * FROM order_items WHERE order_id = ?");
            $items_stmt->execute([$id]);
            $order_items = $items_stmt->fetchAll();
            
            // Fallback: If normalized table is empty, parse JSON
            if (empty($order_items) && !empty($order['items_json'])) {
                $decoded = json_decode($order['items_json'], true);
                if (is_array($decoded)) {
                    foreach ($decoded as $item) {
                        $order_items[] = [
                            'product_name' => $item['name'] ?? 'Unknown Item',
                            'price' => $item['price'] ?? 0.00,
                            'quantity' => $item['qty'] ?? 1,
                            'size' => $item['size'] ?? 'N/A'
                        ];
                    }
                }
            }
        } else {
            $error_msg = "Order record not found.";
            $id = 0; // Return to list
        }
    } catch (PDOException $e) {
        $error_msg = "Database error: " . $e->getMessage();
    }
}

// Fetch list of orders
$orders = [];
if ($id === 0) {
    try {
        $stmt = $db->query("SELECT * FROM orders ORDER BY created_at DESC");
        $orders = $stmt->fetchAll();
    } catch (PDOException $e) {
        $error_msg = "Database error: " . $e->getMessage();
    }
}
require_once __DIR__ . '/../includes/header.php';
?>

<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-3xl font-heading text-white tracking-wider">
                <?php if ($id > 0): ?>ORDER DETAILS: <?= htmlspecialchars($order['order_number']) ?>
                <?php else: ?>CUSTOMER ORDERS
                <?php endif; ?>
            </h1>
            <p class="text-xs text-gray-400">Review sales revenue invoices, dispatch, tracking logistics, and payments status.</p>
        </div>
        <?php if ($id > 0): ?>
            <div class="flex gap-2">
                <button onclick="window.print()" class="bg-charcoal-700 hover:bg-charcoal-600 border border-gray-700 text-white text-xs font-semibold py-2.5 px-4 rounded-lg flex items-center gap-2 transition-colors">
                    <i class="fa-solid fa-print"></i> PRINT INVOICE
                </button>
                <a href="index.php" class="bg-charcoal-800 border border-gray-700 hover:bg-charcoal-700 text-white text-xs py-2.5 px-4 rounded-lg flex items-center gap-2 transition-colors">
                    <i class="fa-solid fa-arrow-left"></i> BACK TO ORDERS
                </a>
            </div>
        <?php endif; ?>
    </div>

    <!-- Feedback Alerts -->
    <?php if ($success_msg): ?>
        <div class="bg-green-500/10 border border-green-500/30 text-green-400 text-sm rounded-lg p-4 flex items-center gap-3">
            <i class="fa-solid fa-circle-check"></i>
            <span><?= htmlspecialchars($success_msg) ?></span>
        </div>
    <?php endif; ?>
    <?php if ($error_msg): ?>
        <div class="bg-red-500/10 border border-red-500/30 text-red-400 text-sm rounded-lg p-4 flex items-center gap-3">
            <i class="fa-solid fa-triangle-exclamation"></i>
            <span><?= htmlspecialchars($error_msg) ?></span>
        </div>
    <?php endif; ?>

    <!-- LIST MODE -->
    <?php if ($id === 0): ?>
        <div class="bg-charcoal-800 border border-gold-500/10 rounded-xl p-6">
            <div class="overflow-x-auto">
                <table class="admin-table w-full text-left border-collapse">
                    <thead>
                        <tr>
                            <th>Order No.</th>
                            <th>Customer Name</th>
                            <th>Transaction Date</th>
                            <th>Total Amount</th>
                            <th>Razorpay Payment ID</th>
                            <th>Payment Status</th>
                            <th>Order Status</th>
                            <th>Tracking Reference</th>
                            <th class="text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($orders as $ord): ?>
                            <tr>
                                <td class="py-3 px-4 font-mono font-bold text-white"><?= htmlspecialchars($ord['order_number']) ?></td>
                                <td class="py-3 px-4 text-gray-300"><?= htmlspecialchars($ord['customer_name'] ?? 'Unknown') ?></td>
                                <td class="py-3 px-4 text-gray-400 text-sm"><?= date('d M Y H:i', strtotime($ord['created_at'])) ?></td>
                                <td class="py-3 px-4 font-semibold text-white">₹<?= number_format($ord['total'], 2) ?></td>
                                <td class="py-3 px-4 text-gray-300 text-xs font-mono"><?= htmlspecialchars($ord['razorpay_payment_id'] ?? 'N/A') ?></td>
                                <td class="py-3 px-4 text-xs">
                                    <span class="inline-block px-2 py-0.5 rounded font-semibold uppercase tracking-wider <?= (strtolower($ord['payment_status']) === 'paid') ? 'bg-green-500/10 text-green-400 border border-green-500/20' : ((strtolower($ord['payment_status']) === 'pending') ? 'bg-amber-500/10 text-amber-400 border border-amber-500/20' : 'bg-red-500/10 text-red-400 border border-red-500/20') ?>">
                                        <?= htmlspecialchars($ord['payment_status']) ?>
                                    </span>
                                </td>
                                <td class="py-3 px-4 text-xs">
                                    <span class="inline-block px-2 py-0.5 rounded font-semibold uppercase tracking-wider <?= (strtolower($ord['order_status']) === 'completed' || strtolower($ord['order_status']) === 'delivered') ? 'bg-green-500/10 text-green-400 border border-green-500/20' : ((strtolower($ord['order_status']) === 'processing' || strtolower($ord['order_status']) === 'shipped') ? 'bg-blue-500/10 text-blue-400 border border-blue-500/20' : 'bg-gray-500/10 text-gray-400 border border-gray-500/20') ?>">
                                         <?= htmlspecialchars($ord['order_status']) ?>
                                    </span>
                                </td>
                                <td class="py-3 px-4 text-gray-300 text-xs font-mono"><?= htmlspecialchars($ord['tracking_id'] ?? 'Pending') ?></td>
                                <td class="py-3 px-4 text-right">
                                    <a href="index.php?id=<?= $ord['id'] ?>" class="text-xs text-gold-500 font-bold bg-gold-500/10 border border-gold-500/20 px-2.5 py-1 rounded hover:bg-gold-500 hover:text-black transition-all">
                                        Inspect Order
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>

    <!-- DETAIL VIEW MODE -->
    <?php if ($id > 0 && $order): ?>
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 print:block">
            <!-- Order summary & invoice (Left) -->
            <div class="lg:col-span-2 space-y-6 print:w-full">
                <!-- Customer Details & Summary -->
                <div class="bg-charcoal-800 border border-gold-500/10 rounded-xl p-6 print:border-0 print:p-0">
                    <div class="flex justify-between items-start mb-6 border-b border-gray-700/50 pb-4">
                        <div>
                            <h3 class="text-sm font-semibold text-white uppercase tracking-wider print:text-black">Billing &amp; Delivery</h3>
                            <p class="text-xs text-gray-400 mt-1">Details supplied during checkout checkout</p>
                        </div>
                        <div class="text-right">
                            <span class="text-xs text-gray-400">Order Placed</span>
                            <p class="text-sm font-bold text-white mt-1 print:text-black"><?= date('d M Y H:i', strtotime($order['created_at'])) ?></p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-6 text-sm">
                        <div class="space-y-1">
                            <span class="text-xs text-gray-500 uppercase font-semibold">Consignee Name</span>
                            <p class="text-white font-semibold print:text-black"><?= htmlspecialchars($order['customer_name'] ?? '') ?></p>
                        </div>
                        <div class="space-y-1">
                            <span class="text-xs text-gray-500 uppercase font-semibold">Contact Details</span>
                            <p class="text-white print:text-black"><?= htmlspecialchars($order['customer_email'] ?? '') ?></p>
                            <p class="text-gray-400 text-xs print:text-black"><?= htmlspecialchars($order['customer_phone'] ?? '') ?></p>
                        </div>
                        <div class="sm:col-span-2 space-y-1">
                            <span class="text-xs text-gray-500 uppercase font-semibold">Delivery Address</span>
                            <p class="text-white leading-relaxed print:text-black"><?= nl2br(htmlspecialchars($order['shipping_address'] ?? '')) ?></p>
                        </div>
                    </div>
                </div>

                <!-- Line items invoice details -->
                <div class="bg-charcoal-800 border border-gold-500/10 rounded-xl p-6 print:border-0 print:p-0">
                    <h3 class="text-sm font-semibold text-white uppercase tracking-wider mb-4 border-b border-gray-700/50 pb-2 print:text-black">Manifest Summary</h3>
                    
                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse">
                            <thead>
                                <tr class="border-b border-gray-700/40 text-xs font-semibold text-gold-500 print:text-black">
                                    <th class="py-3 px-2">Line Item description</th>
                                    <th class="py-3 px-2">Size</th>
                                    <th class="py-3 px-2 text-center">Qty</th>
                                    <th class="py-3 px-2 text-right">Unit Price</th>
                                    <th class="py-3 px-2 text-right">Ext. Price</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-800/40 text-sm">
                                <?php foreach ($order_items as $item): ?>
                                    <tr class="text-white print:text-black">
                                        <td class="py-3 px-2 font-medium"><?= htmlspecialchars($item['product_name']) ?></td>
                                        <td class="py-3 px-2 font-mono text-xs"><?= htmlspecialchars($item['size']) ?></td>
                                        <td class="py-3 px-2 text-center font-semibold"><?= $item['quantity'] ?></td>
                                        <td class="py-3 px-2 text-right">₹<?= number_format($item['price'], 2) ?></td>
                                        <td class="py-3 px-2 text-right font-semibold">₹<?= number_format($item['price'] * $item['quantity'], 2) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <!-- Pricing Breakdown -->
                    <div class="border-t border-gray-700/40 mt-6 pt-4 flex justify-end">
                        <div class="w-64 space-y-2.5 text-sm text-gray-300 print:text-black">
                            <div class="flex justify-between">
                                <span class="text-gray-500">Subtotal</span>
                                <span class="font-medium text-white print:text-black">₹<?= number_format($order['subtotal'], 2) ?></span>
                            </div>
                            <?php if ($order['discount'] > 0): ?>
                                <div class="flex justify-between text-gold-500 print:text-black">
                                    <span>Discount (<?= htmlspecialchars($order['coupon_code'] ?? 'Promo') ?>)</span>
                                    <span>-₹<?= number_format($order['discount'], 2) ?></span>
                                </div>
                            <?php endif; ?>
                            <div class="flex justify-between">
                                <span class="text-gray-500">Shipping</span>
                                <span class="font-medium text-white print:text-black">₹<?= number_format($order['shipping'], 2) ?></span>
                            </div>
                            <div class="flex justify-between border-t border-gray-700/40 pt-2.5 text-base font-bold text-white print:text-black">
                                <span>Grand Total</span>
                                <span class="text-gold-500 print:text-black">₹<?= number_format($order['total'], 2) ?></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Ranks and Status Panel (Right) -->
            <div class="space-y-6 print:hidden">
                <div class="bg-charcoal-800 border border-gold-500/10 rounded-xl p-6 space-y-5">
                    <h3 class="text-sm font-semibold text-white uppercase tracking-wider border-b border-gray-700/50 pb-2">Order Dispatcher</h3>
                    
                    <form action="" method="POST" class="space-y-4">
                        <!-- Order status -->
                        <div>
                            <label class="block text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">Fulfillment Status</label>
                            <select name="order_status"
                                class="w-full px-3 py-2.5 bg-charcoal-900 border border-gray-700/50 rounded-lg text-white text-xs focus:outline-none focus:border-gold-500">
                                <option value="pending" <?= (strtolower($order['order_status']) === 'pending') ? 'selected' : '' ?>>Pending Review</option>
                                <option value="processing" <?= (strtolower($order['order_status']) === 'processing') ? 'selected' : '' ?>>Processing / Packing</option>
                                <option value="completed" <?= (strtolower($order['order_status']) === 'completed') ? 'selected' : '' ?>>Completed</option>
                                <option value="shipped" <?= (strtolower($order['order_status']) === 'shipped') ? 'selected' : '' ?>>Dispatched / Shipped</option>
                                <option value="delivered" <?= (strtolower($order['order_status']) === 'delivered') ? 'selected' : '' ?>>Delivered successfully</option>
                                <option value="cancelled" <?= (strtolower($order['order_status']) === 'cancelled') ? 'selected' : '' ?>>Cancelled / Voided</option>
                            </select>
                        </div>

                        <!-- Payment status -->
                        <div>
                            <label class="block text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">Payment Status</label>
                            <select name="payment_status"
                                class="w-full px-3 py-2.5 bg-charcoal-900 border border-gray-700/50 rounded-lg text-white text-xs focus:outline-none focus:border-gold-500">
                                <option value="pending" <?= (strtolower($order['payment_status']) === 'pending') ? 'selected' : '' ?>>Pending</option>
                                <option value="paid" <?= (strtolower($order['payment_status']) === 'paid') ? 'selected' : '' ?>>Paid / Captured</option>
                                <option value="failed" <?= (strtolower($order['payment_status']) === 'failed') ? 'selected' : '' ?>>Failed</option>
                                <option value="cancelled" <?= (strtolower($order['payment_status']) === 'cancelled') ? 'selected' : '' ?>>Cancelled</option>
                            </select>
                        </div>

                        <!-- Tracking Code -->
                        <div>
                            <label class="block text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">Tracking Code / Reference</label>
                            <input type="text" name="tracking_id" value="<?= htmlspecialchars($order['tracking_id'] ?? '') ?>"
                                class="w-full px-3 py-2 bg-charcoal-900 border border-gray-700/50 rounded-lg text-white text-xs focus:outline-none focus:border-gold-500 font-mono"
                                placeholder="Tracking reference number">
                        </div>

                        <!-- Notes -->
                        <div>
                            <label class="block text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">Order Action Notes</label>
                            <textarea name="notes" rows="3"
                                class="w-full px-3 py-2 bg-charcoal-900 border border-gray-700/50 rounded-lg text-white text-xs focus:outline-none focus:border-gold-500"
                                placeholder="Add comments regarding fulfillment, shipping partner, delays..."><?= htmlspecialchars($order['notes'] ?? '') ?></textarea>
                        </div>

                        <!-- Action Submit -->
                        <button type="submit"
                            class="w-full bg-gold-500 hover:bg-gold-400 text-black text-xs font-bold py-3 rounded-lg shadow-md transition-colors flex items-center justify-center gap-2">
                            <i class="fa-solid fa-floppy-disk"></i>
                            <span>Save Order Status</span>
                        </button>
                    </form>
                </div>

                <!-- Transaction identifiers -->
                <div class="bg-charcoal-800 border border-gold-500/10 rounded-xl p-6 space-y-4">
                    <h3 class="text-xs font-semibold text-white uppercase tracking-wider border-b border-gray-700/50 pb-2">Razorpay Details</h3>
                    <div class="space-y-3.5 text-xs">
                        <div class="space-y-1">
                            <span class="text-gray-500">Razorpay Order ID</span>
                            <p class="text-gray-300 font-mono select-all truncate" title="<?= htmlspecialchars($order['razorpay_order_id'] ?? 'N/A') ?>">
                                <?= htmlspecialchars($order['razorpay_order_id'] ?? 'N/A') ?>
                            </p>
                        </div>
                        <div class="space-y-1">
                            <span class="text-gray-500">Razorpay Payment ID</span>
                            <p class="text-gray-300 font-mono select-all truncate" title="<?= htmlspecialchars($order['razorpay_payment_id'] ?? 'N/A') ?>">
                                <?= htmlspecialchars($order['razorpay_payment_id'] ?? 'N/A') ?>
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php
require_once __DIR__ . '/../includes/footer.php';
?>
