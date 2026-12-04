<?php
// admin/index.php – Razorpay Payment Settings Manager
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../../config/database.php';

// Enforce permission
require_permission('manage_settings');

$success_msg = '';
$error_msg = '';

try {
    $db = db();
    
    // Save settings if posted
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $key_id = trim($_POST['key_id'] ?? '');
        $key_secret = trim($_POST['key_secret'] ?? '');
        $mode = trim($_POST['mode'] ?? 'test');
        $is_enabled = isset($_POST['is_enabled']) ? 1 : 0;
        
        $db->beginTransaction();
        
        $update_stmt = $db->prepare("
            UPDATE payment_settings 
            SET key_id = ?, key_secret = ?, mode = ?, is_enabled = ? 
            WHERE gateway_name = 'razorpay'
        ");
        $update_stmt->execute([$key_id, $key_secret, $mode, $is_enabled]);
        
        $db->commit();
        
        log_activity('Update Payment Settings', 'Razorpay API credentials updated');
        $success_msg = "Payment settings updated successfully!";
    }
    
    // Fetch all current settings
    $settings_stmt = $db->prepare("SELECT * FROM payment_settings WHERE gateway_name = ? LIMIT 1");
    $settings_stmt->execute(['razorpay']);
    $settings = $settings_stmt->fetch(PDO::FETCH_ASSOC) ?: [];
    
} catch (Exception $e) {
    if (isset($db) && $db->inTransaction()) {
        $db->rollBack();
    }
    $error_msg = $e->getMessage();
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="space-y-6 max-w-4xl">
    <!-- Header -->
    <div>
        <h1 class="text-3xl font-heading text-white tracking-wider">PAYMENT GATEWAY SETTINGS</h1>
        <p class="text-xs text-gray-400">Configure your official Razorpay API credentials and mode of transaction.</p>
    </div>

    <!-- Alert Notifications -->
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

    <!-- Form -->
    <form action="" method="POST" class="space-y-6">
        
        <!-- Razorpay Credentials Card -->
        <div class="bg-charcoal-800 border border-gold-500/10 rounded-xl p-6 space-y-5">
            <h3 class="text-sm font-semibold text-white uppercase tracking-wider mb-4 border-b border-gray-700/50 pb-2">Razorpay API Credentials</h3>
            
            <!-- Enable Toggle -->
            <div class="pb-2 border-b border-gray-800">
                <label class="block text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">Enable Razorpay Gateway</label>
                <div class="flex items-center">
                    <label class="relative inline-flex items-center cursor-pointer">
                        <input type="checkbox" name="is_enabled" value="1" <?= (intval($settings['is_enabled'] ?? 1) === 1) ? 'checked' : '' ?> class="sr-only peer">
                        <div class="w-11 h-6 bg-charcoal-900 border border-gray-700/50 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-gray-400 after:border-gray-500 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-gold-500"></div>
                        <span class="ml-3 text-sm font-medium text-white">Enable Razorpay Payment Gateway</span>
                    </label>
                </div>
            </div>

            <!-- Keys -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div>
                    <label class="block text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">Razorpay Key ID *</label>
                    <input type="text" name="key_id" value="<?= htmlspecialchars($settings['key_id'] ?? '') ?>" placeholder="e.g. rzp_test_..." 
                        class="w-full px-4 py-2.5 bg-charcoal-900 border border-gray-700/50 rounded-lg text-white text-sm focus:outline-none focus:border-gold-500 font-mono">
                </div>
                
                <div>
                    <label class="block text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">Razorpay Key Secret *</label>
                    <input type="password" name="key_secret" value="<?= htmlspecialchars($settings['key_secret'] ?? '') ?>" placeholder="Key Secret token" 
                        class="w-full px-4 py-2.5 bg-charcoal-900 border border-gray-700/50 rounded-lg text-white text-sm focus:outline-none focus:border-gold-500 font-mono">
                </div>
            </div>

            <!-- Mode -->
            <div>
                <label class="block text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">Transaction Mode</label>
                <div class="flex flex-col sm:flex-row gap-4 sm:gap-8 mt-2">
                    <label class="flex items-center gap-2 text-white text-sm font-medium cursor-pointer">
                        <input type="radio" name="mode" value="test" <?= (($settings['mode'] ?? 'test') === 'test') ? 'checked' : '' ?>
                            class="h-4 w-4 bg-charcoal-900 border-gray-700 text-gold-500 focus:ring-0">
                        Test Mode (Simulated Sandbox transactions)
                    </label>
                    <label class="flex items-center gap-2 text-white text-sm font-medium cursor-pointer">
                        <input type="radio" name="mode" value="live" <?= (($settings['mode'] ?? 'test') === 'live') ? 'checked' : '' ?>
                            class="h-4 w-4 bg-charcoal-900 border-gray-700 text-gold-500 focus:ring-0">
                        Live Mode (Real Customer Payments)
                    </label>
                </div>
            </div>
        </div>
        
        <!-- Action Button -->
        <button type="submit"
            class="bg-gradient-to-r from-gold-600 to-gold-500 hover:from-gold-500 hover:to-gold-400 text-black font-semibold py-3 px-6 rounded-lg shadow-md transition-all duration-200 flex items-center gap-2">
            <i class="fa-solid fa-floppy-disk"></i>
            <span>Save Payment Settings</span>
        </button>
    </form>
</div>

<?php
require_once __DIR__ . '/../includes/footer.php';
?>
