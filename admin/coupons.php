<?php
// admin/coupons.php – Discount Coupon Codes Manager

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/../config/database.php';

// Enforce permission
require_permission('manage_store');

$db = db();
$success_msg = '';
$error_msg = '';

$action = $_GET['action'] ?? 'list';
$id = intval($_GET['id'] ?? 0);

// Handle Toggle Active Status
if ($action === 'toggle' && $id > 0) {
    try {
        $stmt = $db->prepare("UPDATE coupons SET is_active = 1 - is_active WHERE id = ?");
        $stmt->execute([$id]);
        
        $info_stmt = $db->prepare("SELECT code, is_active FROM coupons WHERE id = ?");
        $info_stmt->execute([$id]);
        $row = $info_stmt->fetch();
        $status_text = $row['is_active'] ? 'enabled' : 'disabled';
        
        log_activity('Toggle Coupon Status', "Toggled discount coupon '" . $row['code'] . "' to $status_text");
        $_SESSION['flash_success'] = "Coupon code status updated.";
    } catch (PDOException $e) {
        $_SESSION['flash_error'] = "Error toggling coupon: " . $e->getMessage();
    }
    header("Location: coupons.php");
    exit;
}

// Handle Delete
if ($action === 'delete' && $id > 0) {
    try {
        $stmt = $db->prepare("SELECT code FROM coupons WHERE id = ?");
        $stmt->execute([$id]);
        $code = $stmt->fetchColumn();
        
        if ($code) {
            $del_stmt = $db->prepare("DELETE FROM coupons WHERE id = ?");
            $del_stmt->execute([$id]);
            log_activity('Delete Coupon', "Deleted discount coupon code: $code");
            $_SESSION['flash_success'] = "Coupon code '$code' deleted successfully.";
        }
    } catch (PDOException $e) {
        $_SESSION['flash_error'] = "Error deleting coupon code: " . $e->getMessage();
    }
    header("Location: coupons.php");
    exit;
}

// Handle Form Submission (Create / Edit)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($action === 'create' || $action === 'edit')) {
    $code = strtoupper(trim($_POST['code'] ?? ''));
    $type = $_POST['type'] ?? 'percentage';
    $value = floatval($_POST['value'] ?? 0);
    $min_order = floatval($_POST['min_order'] ?? 0);
    $max_uses = intval($_POST['max_uses'] ?? 100);
    $expires_at = !empty($_POST['expires_at']) ? $_POST['expires_at'] : null;
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    
    if (empty($code) || $value <= 0) {
        $error_msg = "Coupon code and positive discount value are required.";
    } else {
        try {
            // Check unique code
            $chk_stmt = $db->prepare("SELECT COUNT(*) FROM coupons WHERE code = ? AND id != ?");
            $chk_stmt->execute([$code, $id]);
            if ($chk_stmt->fetchColumn() > 0) {
                throw new Exception("Coupon code '$code' already exists.");
            }
            
            if ($action === 'create') {
                $stmt = $db->prepare("
                    INSERT INTO coupons (code, type, value, min_order, max_uses, expires_at, is_active)
                    VALUES (?, ?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([$code, $type, $value, $min_order, $max_uses, $expires_at, $is_active]);
                
                log_activity('Create Coupon', "Added discount coupon code: $code ($value discount)");
                $_SESSION['flash_success'] = "Coupon '$code' created successfully.";
            } else {
                $stmt = $db->prepare("
                    UPDATE coupons SET 
                        code = ?, type = ?, value = ?, min_order = ?, max_uses = ?, 
                        expires_at = ?, is_active = ?
                    WHERE id = ?
                ");
                $stmt->execute([$code, $type, $value, $min_order, $max_uses, $expires_at, $is_active, $id]);
                
                log_activity('Update Coupon', "Updated details for coupon code: $code");
                $_SESSION['flash_success'] = "Coupon '$code' details updated.";
            }
            header("Location: coupons.php");
            exit;
            
        } catch (Exception $e) {
            $error_msg = $e->getMessage();
        }
    }
}

// Session flashes
if (isset($_SESSION['flash_success'])) {
    $success_msg = $_SESSION['flash_success'];
    unset($_SESSION['flash_success']);
}
if (isset($_SESSION['flash_error'])) {
    $error_msg = $_SESSION['flash_error'];
    unset($_SESSION['flash_error']);
}

// Fetch edit data
$coupon_data = null;
if ($action === 'edit' && $id > 0) {
    $stmt = $db->prepare("SELECT * FROM coupons WHERE id = ?");
    $stmt->execute([$id]);
    $coupon_data = $stmt->fetch();
    if (!$coupon_data) {
        $error_msg = "Coupon record not found.";
        $action = 'list';
    }
}

// Fetch all coupons
$coupons = [];
if ($action === 'list') {
    $stmt = $db->query("SELECT * FROM coupons ORDER BY expires_at DESC, created_at DESC");
    $coupons = $stmt->fetchAll();
}
require_once __DIR__ . '/includes/header.php';
?>

<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-3xl font-heading text-white tracking-wider">
                <?php if ($action === 'create'): ?>CREATE STORE COUPON
                <?php elseif ($action === 'edit'): ?>EDIT DISCOUNT COUPON
                <?php else: ?>DISCOUNT COUPONS
                <?php endif; ?>
            </h1>
            <p class="text-xs text-gray-400">Configure client checkout coupons, percentage/fixed discounts, and limits.</p>
        </div>
        <?php if ($action === 'list'): ?>
            <a href="coupons.php?action=create" class="bg-gold-500 hover:bg-gold-400 text-black font-semibold text-xs py-2.5 px-4 rounded-lg flex items-center gap-2 transition-colors">
                <i class="fa-solid fa-plus"></i> CREATE COUPON
            </a>
        <?php else: ?>
            <a href="coupons.php" class="bg-charcoal-800 border border-gray-700 hover:bg-charcoal-700 text-white text-xs py-2.5 px-4 rounded-lg flex items-center gap-2 transition-colors">
                <i class="fa-solid fa-arrow-left"></i> BACK TO COUPONS
            </a>
        <?php endif; ?>
    </div>

    <!-- Alerts -->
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
    <?php if ($action === 'list'): ?>
        <div class="bg-charcoal-800 border border-gold-500/10 rounded-xl p-6">
            <div class="overflow-x-auto">
                <table class="admin-table w-full text-left border-collapse">
                    <thead>
                        <tr>
                            <th>Coupon Code</th>
                            <th>Discount Type</th>
                            <th>Discount Value</th>
                            <th>Min. Order Requirement</th>
                            <th>Usage Capacity</th>
                            <th>Expiry Date</th>
                            <th>Visibility Status</th>
                            <th class="text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($coupons as $c): ?>
                            <tr>
                                <td class="py-3 px-4 font-mono font-bold text-gold-500 uppercase tracking-wider"><?= htmlspecialchars($c['code']) ?></td>
                                <td class="py-3 px-4 text-gray-300 font-medium uppercase text-xs"><?= htmlspecialchars($c['type']) ?></td>
                                <td class="py-3 px-4 font-semibold text-white">
                                    <?= ($c['type'] === 'percentage') ? number_format($c['value'], 0) . '%' : '₹' . number_format($c['value'], 2) ?>
                                </td>
                                <td class="py-3 px-4 text-gray-300">₹<?= number_format($c['min_order'], 2) ?></td>
                                <td class="py-3 px-4 text-gray-300">
                                    <span class="font-bold"><?= $c['used_count'] ?></span> / <?= $c['max_uses'] ?> uses
                                </td>
                                <td class="py-3 px-4 text-gray-400 text-sm">
                                    <?= $c['expires_at'] ? date('d M Y', strtotime($c['expires_at'])) : '<span class="text-gray-600">No Expiry</span>' ?>
                                </td>
                                <td class="py-3 px-4 text-xs">
                                    <a href="coupons.php?action=toggle&id=<?= $c['id'] ?>" class="inline-block px-2.5 py-0.5 rounded font-semibold uppercase tracking-wider <?= ($c['is_active']) ? 'bg-green-500/10 text-green-400 border border-green-500/20' : 'bg-red-500/10 text-red-400 border border-red-500/20' ?>">
                                        <?= $c['is_active'] ? 'Active' : 'Disabled' ?>
                                    </a>
                                </td>
                                <td class="py-3 px-4 text-right space-x-2">
                                    <a href="coupons.php?action=edit&id=<?= $c['id'] ?>" class="text-xs text-blue-400 hover:text-white bg-blue-500/10 border border-blue-500/20 hover:bg-blue-500 px-2.5 py-1 rounded transition-colors inline-block">
                                        <i class="fa-solid fa-pen-to-square"></i> Edit
                                    </a>
                                    <a href="coupons.php?action=delete&id=<?= $c['id'] ?>" onclick="return confirm('Are you sure you want to delete coupon code <?= htmlspecialchars($c['code']) ?>?')" class="text-xs text-red-400 hover:text-white bg-red-500/10 border border-red-500/20 hover:bg-red-500 px-2.5 py-1 rounded transition-colors inline-block">
                                        <i class="fa-solid fa-trash-can"></i> Delete
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>

    <!-- CREATE / EDIT MODE -->
    <?php if ($action === 'create' || $action === 'edit'): ?>
        <div class="bg-charcoal-800 border border-gold-500/10 rounded-xl p-6 max-w-2xl">
            <form action="" method="POST" class="space-y-5">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                    <div>
                        <label class="block text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">Coupon Code *</label>
                        <input type="text" name="code" value="<?= htmlspecialchars($coupon_data['code'] ?? '') ?>" required
                            class="w-full px-4 py-2.5 bg-charcoal-900 border border-gray-700/50 rounded-lg text-white text-sm focus:outline-none focus:border-gold-500 font-mono uppercase"
                            placeholder="e.g. SHIP20">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">Discount Type</label>
                        <select name="type" required
                            class="w-full px-4 py-2.5 bg-charcoal-900 border border-gray-700/50 rounded-lg text-white text-sm focus:outline-none focus:border-gold-500">
                            <option value="percentage" <?= (($coupon_data['type'] ?? 'percentage') === 'percentage') ? 'selected' : '' ?>>Percentage (%)</option>
                            <option value="fixed" <?= (($coupon_data['type'] ?? '') === 'fixed') ? 'selected' : '' ?>>Fixed Amount (INR)</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">Discount Value *</label>
                        <input type="number" step="0.01" name="value" value="<?= htmlspecialchars($coupon_data['value'] ?? '0.00') ?>" required
                            class="w-full px-4 py-2.5 bg-charcoal-900 border border-gray-700/50 rounded-lg text-white text-sm focus:outline-none focus:border-gold-500">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">Minimum Order Requirement (INR)</label>
                        <input type="number" step="0.01" name="min_order" value="<?= htmlspecialchars($coupon_data['min_order'] ?? '0.00') ?>"
                            class="w-full px-4 py-2.5 bg-charcoal-900 border border-gray-700/50 rounded-lg text-white text-sm focus:outline-none focus:border-gold-500">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">Maximum Uses Cap</label>
                        <input type="number" name="max_uses" value="<?= htmlspecialchars($coupon_data['max_uses'] ?? '100') ?>" required
                            class="w-full px-4 py-2.5 bg-charcoal-900 border border-gray-700/50 rounded-lg text-white text-sm focus:outline-none focus:border-gold-500">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">Expiration Date</label>
                        <input type="date" name="expires_at" value="<?= $coupon_data['expires_at'] ? date('Y-m-d', strtotime($coupon_data['expires_at'])) : '' ?>"
                            class="w-full px-4 py-2.5 bg-charcoal-900 border border-gray-700/50 rounded-lg text-white text-sm focus:outline-none focus:border-gold-500">
                    </div>

                    <div class="sm:col-span-2 pt-2">
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" name="is_active" value="1" <?= ($action === 'create' || !empty($coupon_data['is_active'])) ? 'checked' : '' ?>
                                class="h-4 w-4 rounded border-gray-700 bg-charcoal-900 text-gold-500 focus:ring-0">
                            <span class="text-xs font-semibold text-gray-300 uppercase tracking-wider">Coupon Code Active &amp; Valid</span>
                        </label>
                    </div>
                </div>

                <div class="border-t border-gray-700/50 pt-5 flex justify-end gap-3">
                    <a href="coupons.php" class="bg-charcoal-700 border border-gray-700 text-white text-xs font-semibold py-2.5 px-5 rounded-lg hover:bg-charcoal-600 transition-colors">
                        Cancel
                    </a>
                    <button type="submit" class="bg-gold-500 hover:bg-gold-400 text-black text-xs font-bold py-2.5 px-6 rounded-lg shadow-md transition-colors flex items-center gap-2">
                        <i class="fa-solid fa-circle-check"></i>
                        <span>Save Coupon</span>
                    </button>
                </div>
            </form>
        </div>
    <?php endif; ?>
</div>

<?php
require_once __DIR__ . '/includes/footer.php';
?>
