<?php
// admin/contacts.php – Contact Form Response Center

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/../config/database.php';

// Enforce permission
require_permission('manage_applications');

$db = db();
$success_msg = '';
$error_msg = '';

$id = intval($_GET['id'] ?? 0);
$action = $_GET['action'] ?? 'list';

// Handle Toggle Read/Unread Status
if ($action === 'toggle' && $id > 0) {
    try {
        $stmt = $db->prepare("UPDATE contact_messages SET is_read = 1 - is_read WHERE id = ?");
        $stmt->execute([$id]);
        
        $info_stmt = $db->prepare("SELECT name, is_read FROM contact_messages WHERE id = ?");
        $info_stmt->execute([$id]);
        $row = $info_stmt->fetch();
        $status_text = $row['is_read'] ? 'read' : 'unread';
        
        log_activity('Toggle Contact Read Status', "Marked message from '" . $row['name'] . "' as $status_text");
        $_SESSION['flash_success'] = "Message status marked as $status_text.";
    } catch (PDOException $e) {
        $_SESSION['flash_error'] = "Error updating message status: " . $e->getMessage();
    }
    header("Location: contacts.php");
    exit;
}

// Handle Delete
if ($action === 'delete' && $id > 0) {
    try {
        $stmt = $db->prepare("SELECT name, subject FROM contact_messages WHERE id = ?");
        $stmt->execute([$id]);
        $msg = $stmt->fetch();
        
        if ($msg) {
            $del_stmt = $db->prepare("DELETE FROM contact_messages WHERE id = ?");
            $del_stmt->execute([$id]);
            log_activity('Delete Contact Message', "Deleted contact message from " . $msg['name'] . ": " . $msg['subject']);
            $_SESSION['flash_success'] = "Message from '" . $msg['name'] . "' deleted successfully.";
        }
    } catch (PDOException $e) {
        $_SESSION['flash_error'] = "Error deleting message: " . $e->getMessage();
    }
    header("Location: contacts.php");
    exit;
}

// Auto-mark as read if viewing a single message
if ($id > 0) {
    try {
        $stmt = $db->prepare("SELECT * FROM contact_messages WHERE id = ?");
        $stmt->execute([$id]);
        $message = $stmt->fetch();
        
        if ($message) {
            if (!$message['is_read']) {
                $upd = $db->prepare("UPDATE contact_messages SET is_read = 1 WHERE id = ?");
                $upd->execute([$id]);
                // Log action
                log_activity('Read Contact Message', "Opened message from " . $message['name'] . ": " . $message['subject']);
            }
        } else {
            $error_msg = "Contact message not found.";
            $id = 0; // Return to list
        }
    } catch (PDOException $e) {
        $error_msg = "Database error: " . $e->getMessage();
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

// Fetch all messages
$messages = [];
if ($id === 0) {
    try {
        $stmt = $db->query("SELECT * FROM contact_messages ORDER BY created_at DESC");
        $messages = $stmt->fetchAll();
    } catch (PDOException $e) {
        $error_msg = "Database error: " . $e->getMessage();
    }
}
require_once __DIR__ . '/includes/header.php';
?>

<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-3xl font-heading text-white tracking-wider">
                <?php if ($id > 0): ?>CONTACT SIGNAL INSPECT
                <?php else: ?>CONTACT MESSAGES
                <?php endif; ?>
            </h1>
            <p class="text-xs text-gray-400">Receive and respond to business inquiries, alliances, and support messages.</p>
        </div>
        <?php if ($id > 0): ?>
            <a href="contacts.php" class="bg-charcoal-800 border border-gray-700 hover:bg-charcoal-700 text-white text-xs py-2.5 px-4 rounded-lg flex items-center gap-2 transition-colors">
                <i class="fa-solid fa-arrow-left"></i> BACK TO INBOX
            </a>
        <?php endif; ?>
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

    <!-- LIST INBOX MODE -->
    <?php if ($id === 0): ?>
        <div class="bg-charcoal-800 border border-gold-500/10 rounded-xl p-6">
            <div class="overflow-x-auto">
                <table class="admin-table w-full text-left border-collapse">
                    <thead>
                        <tr>
                            <th>Sender</th>
                            <th>Department</th>
                            <th>Subject line</th>
                            <th>Date Received</th>
                            <th>Status</th>
                            <th class="text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($messages as $msg): ?>
                            <tr class="<?= $msg['is_read'] ? 'opacity-70' : 'font-semibold text-white' ?>">
                                <td class="py-3.5 px-4">
                                    <div class="font-bold text-white"><?= htmlspecialchars($msg['name']) ?></div>
                                    <div class="text-xs text-gray-500 font-mono"><?= htmlspecialchars($msg['email']) ?></div>
                                </td>
                                <td class="py-3.5 px-4 text-xs font-semibold text-gold-500">
                                    <span class="bg-charcoal-700 px-2 py-0.5 rounded border border-gold-500/10"><?= htmlspecialchars($msg['department']) ?></span>
                                </td>
                                <td class="py-3.5 px-4 text-gray-300 max-w-xs truncate" title="<?= htmlspecialchars($msg['subject'] ?? '') ?>">
                                    <?= htmlspecialchars($msg['subject'] ?? 'No Subject') ?>
                                </td>
                                <td class="py-3.5 px-4 text-gray-400 text-sm"><?= date('d M Y H:i', strtotime($msg['created_at'])) ?></td>
                                <td class="py-3.5 px-4 text-xs">
                                    <a href="contacts.php?action=toggle&id=<?= $msg['id'] ?>" class="inline-block px-2.5 py-0.5 rounded font-semibold uppercase tracking-wider <?= ($msg['is_read']) ? 'bg-gray-500/10 text-gray-400 border border-gray-500/20' : 'bg-gold-500/10 text-gold-500 border border-gold-500/20 animate-pulse' ?>">
                                        <?= $msg['is_read'] ? 'Read' : 'New Unread' ?>
                                    </a>
                                </td>
                                <td class="py-3.5 px-4 text-right space-x-2">
                                    <a href="contacts.php?id=<?= $msg['id'] ?>" class="text-xs text-blue-400 hover:text-white bg-blue-500/10 border border-blue-500/20 hover:bg-blue-500 px-2.5 py-1 rounded transition-colors inline-block">
                                        <i class="fa-solid fa-envelope-open"></i> Read
                                    </a>
                                    <a href="contacts.php?action=delete&id=<?= $msg['id'] ?>" onclick="return confirm('Are you sure you want to delete this message?')" class="text-xs text-red-400 hover:text-white bg-red-500/10 border border-red-500/20 hover:bg-red-500 px-2.5 py-1 rounded transition-colors inline-block">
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

    <!-- MESSAGE INSPECTOR DETAIL -->
    <?php if ($id > 0 && $message): ?>
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 max-w-5xl">
            <!-- Message Body (Left) -->
            <div class="lg:col-span-2 space-y-6">
                <!-- Message Detail Box -->
                <div class="bg-charcoal-800 border border-gold-500/10 rounded-xl p-6 space-y-5">
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 border-b border-gray-700/50 pb-4">
                        <div>
                            <span class="text-xs text-gold-500 font-semibold uppercase tracking-wider bg-gold-500/10 px-2.5 py-1 rounded border border-gold-500/15">
                                <?= htmlspecialchars($message['department']) ?> Dept.
                            </span>
                            <h3 class="text-lg font-bold text-white mt-3"><?= htmlspecialchars($message['subject'] ?? 'No Subject') ?></h3>
                        </div>
                        <div class="text-left sm:text-right text-xs text-gray-500">
                            <p>Received On</p>
                            <p class="text-gray-300 font-semibold mt-1"><?= date('d F Y \a\t H:i', strtotime($message['created_at'])) ?></p>
                        </div>
                    </div>

                    <div class="space-y-4">
                        <span class="text-xs text-gray-500 uppercase font-semibold">Signal Message Body</span>
                        <div class="bg-charcoal-900 border border-gray-800 p-5 rounded-lg text-gray-300 text-sm leading-relaxed whitespace-pre-wrap font-sans">
                            <?= htmlspecialchars($message['message']) ?>
                        </div>
                    </div>
                </div>

                <!-- Quick Action reply box -->
                <div class="bg-charcoal-800 border border-gold-500/10 rounded-xl p-6">
                    <h3 class="text-sm font-semibold text-white uppercase tracking-wider mb-4 border-b border-gray-700/50 pb-2">Direct Reply Action</h3>
                    <p class="text-xs text-gray-400 mb-4">Click below to draft an email reply to the sender using your system client.</p>
                    <a href="mailto:<?= htmlspecialchars($message['email']) ?>?subject=Re: <?= rawurlencode($message['subject'] ?? '') ?>"
                        class="inline-flex items-center gap-2 bg-gold-500 hover:bg-gold-400 text-black font-bold text-xs py-3 px-5 rounded-lg shadow-md transition-colors">
                        <i class="fa-solid fa-paper-plane"></i>
                        <span>Draft Mail to <?= htmlspecialchars($message['email']) ?></span>
                    </a>
                </div>
            </div>

            <!-- Sender Meta Details Panel (Right) -->
            <div class="space-y-6">
                <!-- Meta data info card -->
                <div class="bg-charcoal-800 border border-gold-500/10 rounded-xl p-6 space-y-4">
                    <h3 class="text-xs font-semibold text-white uppercase tracking-wider border-b border-gray-700/50 pb-2">Sender Metadata</h3>
                    
                    <div class="space-y-3.5 text-xs">
                        <div class="space-y-1">
                            <span class="text-gray-500">Sender Full Name</span>
                            <p class="text-white font-semibold"><?= htmlspecialchars($message['name']) ?></p>
                        </div>
                        <div class="space-y-1">
                            <span class="text-gray-500">Reply Email Address</span>
                            <p class="text-blue-400 font-medium font-mono hover:underline select-all"><?= htmlspecialchars($message['email']) ?></p>
                        </div>
                        <div class="space-y-1">
                            <span class="text-gray-500">Origin IP Address</span>
                            <p class="text-gray-300 font-mono select-all"><?= htmlspecialchars($message['ip_address'] ?? 'Unknown') ?></p>
                        </div>
                    </div>
                </div>

                <!-- Inbox action toolbar -->
                <div class="bg-charcoal-800 border border-gold-500/10 rounded-xl p-6 space-y-3">
                    <h3 class="text-xs font-semibold text-white uppercase tracking-wider border-b border-gray-700/50 pb-2">Deck Actions</h3>
                    
                    <a href="contacts.php?action=toggle&id=<?= $message['id'] ?>"
                        class="w-full text-center text-xs font-semibold text-gray-300 hover:text-white bg-charcoal-700 border border-gray-700 hover:bg-charcoal-600 py-2.5 rounded-lg transition-colors block">
                        Mark as Unread
                    </a>
                    
                    <a href="contacts.php?action=delete&id=<?= $message['id'] ?>" onclick="return confirm('Are you sure you want to delete this message?')"
                        class="w-full text-center text-xs font-semibold text-red-400 hover:text-white bg-red-500/10 border border-red-500/20 hover:bg-red-500 py-2.5 rounded-lg transition-colors block">
                        Delete Message
                    </a>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php
require_once __DIR__ . '/includes/footer.php';
?>
