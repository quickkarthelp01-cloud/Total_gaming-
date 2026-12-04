<?php
// admin/top-fans/settings.php – Top Fans Settings Panel
require_once __DIR__ . '/../includes/auth.php';
require_permission('manage_top_fans');
require_once __DIR__ . '/../../config/database.php';

$settings_file = __DIR__ . '/../../config/top_fans_settings.json';

// Default settings
$settings = [
    'registrations_enabled' => 'Yes',
    'guest_play_enabled' => 'Yes',
    'leaderboard_cycle' => 'Weekly',
    'max_daily_submissions' => 50
];

if (file_exists($settings_file)) {
    $settings = array_merge($settings, json_decode(file_get_contents($settings_file), true) ?? []);
}

$success_msg = '';
$error_msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $settings['registrations_enabled'] = $_POST['registrations_enabled'] === 'Yes' ? 'Yes' : 'No';
    $settings['guest_play_enabled']    = $_POST['guest_play_enabled'] === 'Yes' ? 'Yes' : 'No';
    $settings['leaderboard_cycle']     = htmlspecialchars(trim($_POST['leaderboard_cycle'] ?? 'Weekly'), ENT_QUOTES, 'UTF-8');
    $settings['max_daily_submissions'] = intval($_POST['max_daily_submissions'] ?? 50);

    if (file_put_contents($settings_file, json_encode($settings, JSON_PRETTY_PRINT))) {
        log_activity('Update Top Fan Settings', 'Updated configurations in top_fans_settings.json');
        $success_msg = 'Top Fans configurations saved successfully!';
    } else {
        $error_msg = 'Failed to write settings file. Check folder permissions.';
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="flex-1 overflow-y-auto bg-charcoal-900 p-6">
    <!-- Header banner -->
    <div class="flex justify-between items-center mb-6">
        <div>
            <h1 class="text-3xl font-heading text-white tracking-wider">TOP FANS CONFIGURATION</h1>
            <p class="text-xs text-gray-400">Configure global parameters, guest capabilities, and leaderboard behaviors.</p>
        </div>
        <div class="flex gap-3">
            <a href="games.php" class="bg-charcoal-800 border border-gold-500/20 text-gold-500 px-4 py-2 rounded-lg text-sm font-semibold hover:bg-gold-500 hover:text-black transition-colors">
                <i class="fa-solid fa-gamepad mr-2"></i> Games
            </a>
            <a href="leaderboards.php" class="bg-charcoal-800 border border-gold-500/20 text-gold-500 px-4 py-2 rounded-lg text-sm font-semibold hover:bg-gold-500 hover:text-black transition-colors">
                <i class="fa-solid fa-ranking-star mr-2"></i> Leaderboards
            </a>
        </div>
    </div>

    <!-- Alert feeds -->
    <?php if (!empty($success_msg)): ?>
        <div class="mb-6 p-4 bg-emerald-500/10 border border-emerald-500/30 text-emerald-400 rounded-lg text-sm">
            <i class="fa-solid fa-circle-check mr-2"></i> <?= $success_msg ?>
        </div>
    <?php endif; ?>
    <?php if (!empty($error_msg)): ?>
        <div class="mb-6 p-4 bg-red-500/10 border border-red-500/30 text-red-400 rounded-lg text-sm">
            <i class="fa-solid fa-triangle-exclamation mr-2"></i> <?= $error_msg ?>
        </div>
    <?php endif; ?>

    <div class="max-w-xl bg-charcoal-800 border border-gold-500/10 rounded-xl overflow-hidden p-6">
        <h2 class="text-lg font-bold text-gold-500 font-heading mb-6 tracking-wide">Global Configurations</h2>

        <form method="POST" action="" class="space-y-6">
            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?? '' ?>">
            
            <div class="grid grid-cols-2 gap-6">
                <div>
                    <label class="block text-xs font-bold text-gray-400 uppercase tracking-wider mb-2">Enable Fan Registration</label>
                    <select name="registrations_enabled" class="w-full bg-charcoal-900 border border-white/10 rounded-lg p-3 text-white text-sm focus:border-gold-500 outline-none">
                        <option value="Yes" <?= $settings['registrations_enabled'] === 'Yes' ? 'selected' : '' ?>>Yes</option>
                        <option value="No" <?= $settings['registrations_enabled'] === 'No' ? 'selected' : '' ?>>No</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-gray-400 uppercase tracking-wider mb-2">Allow Guest Game Play</label>
                    <select name="guest_play_enabled" class="w-full bg-charcoal-900 border border-white/10 rounded-lg p-3 text-white text-sm focus:border-gold-500 outline-none">
                        <option value="Yes" <?= $settings['guest_play_enabled'] === 'Yes' ? 'selected' : '' ?>>Yes</option>
                        <option value="No" <?= $settings['guest_play_enabled'] === 'No' ? 'selected' : '' ?>>No</option>
                    </select>
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold text-gray-400 uppercase tracking-wider mb-2">Leaderboard Reset Schedule Cycle</label>
                <select name="leaderboard_cycle" class="w-full bg-charcoal-900 border border-white/10 rounded-lg p-3 text-white text-sm focus:border-gold-500 outline-none">
                    <option value="Daily" <?= $settings['leaderboard_cycle'] === 'Daily' ? 'selected' : '' ?>>Daily</option>
                    <option value="Weekly" <?= $settings['leaderboard_cycle'] === 'Weekly' ? 'selected' : '' ?>>Weekly</option>
                    <option value="Monthly" <?= $settings['leaderboard_cycle'] === 'Monthly' ? 'selected' : '' ?>>Monthly</option>
                    <option value="Never" <?= $settings['leaderboard_cycle'] === 'Never' ? 'selected' : '' ?>>Never</option>
                </select>
            </div>

            <div>
                <label class="block text-xs font-bold text-gray-400 uppercase tracking-wider mb-2">Max Daily Score Submissions per IP</label>
                <input type="number" name="max_daily_submissions" value="<?= htmlspecialchars($settings['max_daily_submissions']) ?>" class="w-full bg-charcoal-900 border border-white/10 rounded-lg p-3 text-white text-sm focus:border-gold-500 outline-none" min="5" max="500" required>
            </div>

            <button type="submit" class="w-full bg-gold-500 text-black font-semibold p-3 rounded-lg hover:bg-gold-600 transition-colors">
                <i class="fa-solid fa-save mr-2"></i> Save Configurations
            </button>
        </form>
    </div>
</div>

<?php
require_once __DIR__ . '/../includes/footer.php';
?>
