<?php
// admin/recruitment.php – Roster Tryout & Recruitment Application Review Center

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/../config/database.php';

// Enforce permission
require_permission('manage_applications');

$db = db();
$success_msg = '';
$error_msg = '';

$id = intval($_GET['id'] ?? 0);
$action = $_GET['action'] ?? 'list';

// Handle recruitment application status updates
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $id > 0) {
    $status = $_POST['status'] ?? 'Pending';
    
    try {
        // Fetch candidate details for log
        $cand_stmt = $db->prepare("SELECT name, role_applied FROM recruitment_applications WHERE id = ?");
        $cand_stmt->execute([$id]);
        $cand = $cand_stmt->fetch();
        
        if ($cand) {
            $name = $cand['name'];
            $role_applied = $cand['role_applied'];
            
            $stmt = $db->prepare("UPDATE recruitment_applications SET status = ? WHERE id = ?");
            $stmt->execute([$status, $id]);
            
            log_activity('Update Recruitment Status', "Updated recruitment status for $name ($role_applied) to $status");
            $success_msg = "Application status updated successfully.";
        }
    } catch (PDOException $e) {
        $error_msg = "Database error: " . $e->getMessage();
    }
}

// Handle Delete
if ($action === 'delete' && $id > 0) {
    try {
        $stmt = $db->prepare("SELECT name, role_applied FROM recruitment_applications WHERE id = ?");
        $stmt->execute([$id]);
        $app = $stmt->fetch();
        
        if ($app) {
            $del_stmt = $db->prepare("DELETE FROM recruitment_applications WHERE id = ?");
            $del_stmt->execute([$id]);
            log_activity('Delete Recruitment Application', "Deleted application from " . $app['name'] . " for " . $app['role_applied']);
            $_SESSION['flash_success'] = "Application from '" . $app['name'] . "' deleted successfully.";
        }
    } catch (PDOException $e) {
        $_SESSION['flash_error'] = "Error deleting application: " . $e->getMessage();
    }
    header("Location: recruitment.php");
    exit;
}

// Fetch single application details
$app = null;
if ($id > 0) {
    try {
        $stmt = $db->prepare("SELECT * FROM recruitment_applications WHERE id = ?");
        $stmt->execute([$id]);
        $app = $stmt->fetch();
        
        if (!$app) {
            $error_msg = "Application record not found.";
            $id = 0;
        } else if ($app['status'] === 'Pending') {
            // Auto mark as Reviewed when opened
            $upd = $db->prepare("UPDATE recruitment_applications SET status = 'Reviewed' WHERE id = ?");
            $upd->execute([$id]);
            $app['status'] = 'Reviewed';
            log_activity('Review Recruitment Application', "Reviewed tryout application from " . $app['name']);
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

// Fetch all tryout applications
$applications = [];
if ($id === 0) {
    try {
        $stmt = $db->query("SELECT * FROM recruitment_applications ORDER BY created_at DESC");
        $applications = $stmt->fetchAll();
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
                <?php if ($id > 0): ?>CANDIDATE: <?= htmlspecialchars($app['name']) ?>
                <?php else: ?>RECRUITMENT APPLICATIONS
                <?php endif; ?>
            </h1>
            <p class="text-xs text-gray-400">Review tryout applications for competitive players, creators, and official staff positions.</p>
        </div>
        <?php if ($id > 0): ?>
            <a href="recruitment.php" class="bg-charcoal-800 border border-gray-700 hover:bg-charcoal-700 text-white text-xs py-2.5 px-4 rounded-lg flex items-center gap-2 transition-colors">
                <i class="fa-solid fa-arrow-left"></i> BACK TO CANDIDATES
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
    <?php if ($id === 0): ?>
        <div class="bg-charcoal-800 border border-gold-500/10 rounded-xl p-6">
            <div class="overflow-x-auto">
                <table class="admin-table w-full text-left border-collapse">
                    <thead>
                        <tr>
                            <th>Candidate</th>
                            <th>Game Tag</th>
                            <th>Target Role</th>
                            <th>Discord Handle</th>
                            <th>Submission Date</th>
                            <th>Status Rank</th>
                            <th class="text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($applications as $a): ?>
                            <tr>
                                <td class="py-3.5 px-4">
                                    <div class="font-bold text-white"><?= htmlspecialchars($a['name']) ?></div>
                                    <div class="text-xs text-gray-500 font-mono"><?= htmlspecialchars($a['email']) ?> | <?= htmlspecialchars($a['phone']) ?></div>
                                </td>
                                <td class="py-3.5 px-4 text-gray-300 font-mono text-sm"><?= htmlspecialchars($a['game_tag'] ?? 'N/A') ?></td>
                                <td class="py-3.5 px-4 text-xs font-semibold text-gold-500">
                                    <span class="bg-charcoal-700 px-2 py-0.5 rounded border border-gold-500/10"><?= htmlspecialchars($a['role_applied']) ?></span>
                                </td>
                                <td class="py-3.5 px-4 text-gray-300 font-mono text-xs"><?= htmlspecialchars($a['discord_handle'] ?? 'N/A') ?></td>
                                <td class="py-3.5 px-4 text-gray-400 text-sm"><?= date('d M Y H:i', strtotime($a['created_at'])) ?></td>
                                <td class="py-3.5 px-4 text-xs">
                                    <span class="inline-block px-2.5 py-0.5 rounded font-semibold uppercase tracking-wider <?= ($a['status'] === 'Accepted') ? 'bg-green-500/10 text-green-400 border border-green-500/20' : (($a['status'] === 'Rejected') ? 'bg-red-500/10 text-red-400 border border-red-500/20' : (($a['status'] === 'Reviewed') ? 'bg-blue-500/10 text-blue-400 border border-blue-500/20' : 'bg-amber-500/10 text-amber-400 border border-amber-500/20 animate-pulse')) ?>">
                                        <?= htmlspecialchars($a['status']) ?>
                                    </span>
                                </td>
                                <td class="py-3.5 px-4 text-right space-x-2">
                                    <a href="recruitment.php?id=<?= $a['id'] ?>" class="text-xs text-blue-400 hover:text-white bg-blue-500/10 border border-blue-500/20 hover:bg-blue-500 px-2.5 py-1 rounded transition-colors inline-block">
                                        <i class="fa-solid fa-folder-open"></i> Inspect
                                    </a>
                                    <a href="recruitment.php?action=delete&id=<?= $a['id'] ?>" onclick="return confirm('Are you sure you want to delete this recruitment application?')" class="text-xs text-red-400 hover:text-white bg-red-500/10 border border-red-500/20 hover:bg-red-500 px-2.5 py-1 rounded transition-colors inline-block">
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

    <!-- APPLICATION DETAIL MODE -->
    <?php if ($id > 0 && $app): ?>
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 max-w-6xl">
            <!-- Details Summary (Left) -->
            <div class="lg:col-span-2 space-y-6">
                <!-- Profile Box -->
                <div class="bg-charcoal-800 border border-gold-500/10 rounded-xl p-6 space-y-6">
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 border-b border-gray-700/50 pb-4">
                        <div>
                            <span class="text-xs text-gold-500 font-semibold uppercase tracking-wider bg-gold-500/10 px-2.5 py-1 rounded border border-gold-500/15">
                                Tryout: <?= htmlspecialchars($app['role_applied']) ?>
                            </span>
                            <h3 class="text-xl font-bold text-white mt-3"><?= htmlspecialchars($app['name']) ?></h3>
                            <p class="text-xs text-gray-500 mt-1">Game Handle: <span class="font-mono text-gray-300 font-semibold"><?= htmlspecialchars($app['game_tag'] ?? 'None') ?></span></p>
                        </div>
                        <div class="text-left sm:text-right text-xs text-gray-500">
                            <p>Submitted On</p>
                            <p class="text-gray-300 font-semibold mt-1"><?= date('d F Y \a\t H:i', strtotime($app['created_at'])) ?></p>
                        </div>
                    </div>

                    <!-- Personal Metrics -->
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-5 text-sm">
                        <div class="space-y-1">
                            <span class="text-[10px] text-gray-500 uppercase font-semibold">Age Metric</span>
                            <p class="text-white font-semibold"><?= $app['age'] ?> Years Old</p>
                        </div>
                        <div class="space-y-1">
                            <span class="text-[10px] text-gray-500 uppercase font-semibold">Discord ID</span>
                            <p class="text-white font-mono font-semibold"><?= htmlspecialchars($app['discord_handle'] ?? 'None') ?></p>
                        </div>
                        <div class="space-y-1">
                            <span class="text-[10px] text-gray-500 uppercase font-semibold">Contact Email</span>
                            <p class="text-white font-semibold truncate"><?= htmlspecialchars($app['email']) ?></p>
                        </div>
                        <div class="space-y-1">
                            <span class="text-[10px] text-gray-500 uppercase font-semibold">Phone Reference</span>
                            <p class="text-white font-semibold"><?= htmlspecialchars($app['phone']) ?></p>
                        </div>
                    </div>

                    <!-- Experience Block -->
                    <div class="border-t border-gray-700/40 pt-5 space-y-2">
                        <span class="text-xs text-gray-500 uppercase font-semibold">Competitive Experience &amp; Accomplishments</span>
                        <div class="bg-charcoal-900 border border-gray-800 p-4 rounded-lg text-gray-300 text-sm leading-relaxed whitespace-pre-wrap">
                            <?= !empty($app['experience']) ? htmlspecialchars($app['experience']) : 'No experience details supplied.' ?>
                        </div>
                    </div>

                    <!-- Statement -->
                    <div class="space-y-2">
                        <span class="text-xs text-gray-500 uppercase font-semibold">Why they wish to board The Black Fleet?</span>
                        <div class="bg-charcoal-900 border border-gray-800 p-4 rounded-lg text-gray-300 text-sm leading-relaxed whitespace-pre-wrap">
                            <?= !empty($app['why_join']) ? htmlspecialchars($app['why_join']) : 'No motivation details supplied.' ?>
                        </div>
                    </div>
                </div>

                <!-- Resumes / Portfolios attachment deck -->
                <div class="bg-charcoal-800 border border-gold-500/10 rounded-xl p-6">
                    <h3 class="text-sm font-semibold text-white uppercase tracking-wider mb-4 border-b border-gray-700/50 pb-2">Attachment Assets</h3>
                    
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <!-- Resume -->
                        <div class="border border-gray-700 bg-charcoal-900 rounded-lg p-4 flex items-center justify-between">
                            <div class="flex items-center gap-3">
                                <i class="fa-solid fa-file-pdf text-red-500 text-2xl"></i>
                                <div>
                                    <h4 class="text-xs font-semibold text-white uppercase">Resume / Curriculum</h4>
                                    <span class="text-[10px] text-gray-500">Candidate background resume</span>
                                </div>
                            </div>
                            <?php if (!empty($app['resume_url'])): ?>
                                <a href="<?= htmlspecialchars($app['resume_url']) ?>" target="_blank" class="bg-gold-500 text-black font-bold text-[10px] py-1.5 px-3 rounded hover:bg-gold-400">
                                    Download
                                </a>
                            <?php else: ?>
                                <span class="text-[10px] text-gray-600 font-semibold uppercase">No File</span>
                            <?php endif; ?>
                        </div>

                        <!-- Portfolio link -->
                        <div class="border border-gray-700 bg-charcoal-900 rounded-lg p-4 flex items-center justify-between">
                            <div class="flex items-center gap-3">
                                <i class="fa-solid fa-link text-blue-400 text-2xl"></i>
                                <div>
                                    <h4 class="text-xs font-semibold text-white uppercase">Portfolio / Channels</h4>
                                    <span class="text-[10px] text-gray-500">Streaming channel or works URL</span>
                                </div>
                            </div>
                            <?php if (!empty($app['portfolio_url'])): ?>
                                <a href="<?= htmlspecialchars($app['portfolio_url']) ?>" target="_blank" class="bg-gold-500 text-black font-bold text-[10px] py-1.5 px-3 rounded hover:bg-gold-400">
                                    Visit Link
                                </a>
                            <?php else: ?>
                                <span class="text-[10px] text-gray-600 font-semibold uppercase">No Link</span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Recruitment Action Panel (Right) -->
            <div class="space-y-6">
                <!-- Status review form -->
                <div class="bg-charcoal-800 border border-gold-500/10 rounded-xl p-6 space-y-4">
                    <h3 class="text-xs font-semibold text-white uppercase tracking-wider border-b border-gray-700/50 pb-2">Status Reviewer</h3>
                    
                    <form action="" method="POST" class="space-y-4">
                        <div>
                            <label class="block text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">Candidate Status</label>
                            <select name="status"
                                class="w-full px-3 py-2 bg-charcoal-900 border border-gray-700/50 rounded-lg text-white text-xs focus:outline-none focus:border-gold-500">
                                <option value="Pending" <?= ($app['status'] === 'Pending') ? 'selected' : '' ?>>Pending Review</option>
                                <option value="Reviewed" <?= ($app['status'] === 'Reviewed') ? 'selected' : '' ?>>Under Review</option>
                                <option value="Accepted" <?= ($app['status'] === 'Accepted') ? 'selected' : '' ?>>Accept Application</option>
                                <option value="Rejected" <?= ($app['status'] === 'Rejected') ? 'selected' : '' ?>>Reject Application</option>
                            </select>
                        </div>

                        <button type="submit"
                            class="w-full bg-gold-500 hover:bg-gold-400 text-black text-xs font-bold py-2.5 rounded-lg shadow-md transition-colors flex items-center justify-center gap-2">
                            <i class="fa-solid fa-floppy-disk"></i>
                            <span>Save Roster Decision</span>
                        </button>
                    </form>
                </div>

                <!-- Quick actions tools -->
                <div class="bg-charcoal-800 border border-gold-500/10 rounded-xl p-6 space-y-3">
                    <h3 class="text-xs font-semibold text-white uppercase tracking-wider border-b border-gray-700/50 pb-2">Actions</h3>
                    
                    <a href="mailto:<?= htmlspecialchars($app['email']) ?>?subject=Tryout Application | Total Gaming Esports"
                        class="w-full text-center text-xs font-semibold text-gray-300 hover:text-white bg-charcoal-750 border border-gray-700 hover:bg-charcoal-650 py-2.5 rounded-lg transition-colors block">
                        Contact via Email
                    </a>
                    
                    <a href="recruitment.php?action=delete&id=<?= $app['id'] ?>" onclick="return confirm('Are you sure you want to delete this recruitment application?')"
                        class="w-full text-center text-xs font-semibold text-red-400 hover:text-white bg-red-500/10 border border-red-500/20 hover:bg-red-500 py-2.5 rounded-lg transition-colors block">
                        Delete Application
                    </a>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php
require_once __DIR__ . '/includes/footer.php';
?>
