<?php
// admin/logs.php – Administrator System Activity & Audit Trail Logs Browser

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/../config/database.php';

// Enforce permission
require_permission('manage_settings');

$db = db();
$error_msg = '';

// Fetch all activity logs joined with admin usernames
$logs = [];
try {
    $stmt = $db->query("
        SELECT l.*, a.username as admin_user, r.name as admin_role
        FROM activity_logs l
        LEFT JOIN admins a ON l.admin_id = a.id
        LEFT JOIN roles r ON a.role_id = r.id
        ORDER BY l.created_at DESC
    ");
    $logs = $stmt->fetchAll();
} catch (PDOException $e) {
    $error_msg = "Database error: " . $e->getMessage();
}
require_once __DIR__ . '/includes/header.php';
?>

<div class="space-y-6">
    <!-- Header -->
    <div>
        <h1 class="text-3xl font-heading text-white tracking-wider">SYSTEM AUDIT TRAIL LOGS</h1>
        <p class="text-xs text-gray-400">Track and review administrative actions, session changes, and security events.</p>
    </div>

    <!-- Alert notifications -->
    <?php if ($error_msg): ?>
        <div class="bg-red-500/10 border border-red-500/30 text-red-400 text-sm rounded-lg p-4 flex items-center gap-3">
            <i class="fa-solid fa-triangle-exclamation"></i>
            <span><?= htmlspecialchars($error_msg) ?></span>
        </div>
    <?php endif; ?>

    <!-- Logs Table Panel -->
    <div class="bg-charcoal-800 border border-gold-500/10 rounded-xl p-6">
        <div class="overflow-x-auto">
            <table class="admin-table w-full text-left border-collapse">
                <thead>
                    <tr>
                        <th>Date &amp; Time (UTC)</th>
                        <th>Administrator</th>
                        <th>Role Assigned</th>
                        <th>Action Logged</th>
                        <th>Specific Details</th>
                        <th>Origin IP Address</th>
                        <th>User-Agent Metadata</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($logs as $log): ?>
                        <tr>
                            <td class="py-3 px-4 text-gray-400 font-mono text-xs whitespace-nowrap">
                                <?= date('Y-m-d H:i:s', strtotime($log['created_at'])) ?>
                            </td>
                            <td class="py-3 px-4 font-bold text-white">
                                <?= htmlspecialchars($log['admin_user'] ?? 'System / Anonymous') ?>
                            </td>
                            <td class="py-3 px-4 text-xs font-semibold">
                                <?php if ($log['admin_role']): ?>
                                    <span class="bg-gold-500/10 border border-gold-500/20 text-gold-500 px-2 py-0.5 rounded">
                                        <?= htmlspecialchars($log['admin_role']) ?>
                                    </span>
                                <?php else: ?>
                                    <span class="text-gray-600">N/A</span>
                                <?php endif; ?>
                            </td>
                            <td class="py-3 px-4 text-gray-200 text-sm font-semibold">
                                <?= htmlspecialchars($log['action']) ?>
                            </td>
                            <td class="py-3 px-4 text-gray-400 text-xs max-w-xs truncate" title="<?= htmlspecialchars($log['details'] ?? '') ?>">
                                <?= htmlspecialchars($log['details'] ?? '') ?>
                            </td>
                            <td class="py-3 px-4 text-gray-400 font-mono text-xs select-all"><?= htmlspecialchars($log['ip_address']) ?></td>
                            <td class="py-3 px-4 text-gray-500 text-[10px] max-w-xs truncate" title="<?= htmlspecialchars($log['user_agent'] ?? '') ?>">
                                <?= htmlspecialchars($log['user_agent'] ?? '') ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php
require_once __DIR__ . '/includes/footer.php';
?>
