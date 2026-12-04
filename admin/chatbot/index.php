<?php
// admin/chatbot/index.php – Store AI Assistant Admin Panel
$page_title = 'Store AI Assistant';
require_once __DIR__ . '/../includes/header.php';

// Ensure chatbot tables exist before loading settings
$settings  = [];
$faqs      = [];
$suggestions = [];

try {
    $pdo = db();

    // Run setup if tables missing
    try {
        $pdo->query("SELECT 1 FROM chatbot_settings LIMIT 1");
    } catch (PDOException $e) {
        // Tables don't exist, run setup
        $sql_file = __DIR__ . '/../../database/chatbot_setup.sql';
        if (file_exists($sql_file)) {
            $sql = file_get_contents($sql_file);
            $statements = array_filter(array_map('trim', explode(';', $sql)));
            foreach ($statements as $stmt_sql) {
                if (!empty($stmt_sql) && !str_starts_with($stmt_sql, '--'))
                    $pdo->exec($stmt_sql);
            }
        }
    }

    // Load settings
    $stmt = $pdo->query("SELECT setting_key, setting_value FROM chatbot_settings");
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
        $settings[$r['setting_key']] = $r['setting_value'];
    }

    // Load FAQs
    $faqs = $pdo->query("SELECT * FROM chatbot_faq ORDER BY sort_order ASC, id ASC")->fetchAll(PDO::FETCH_ASSOC);

    // Load suggestions
    $suggestions = $pdo->query("SELECT * FROM chatbot_suggestions ORDER BY sort_order ASC")->fetchAll(PDO::FETCH_ASSOC);

    // Stats
    $total_logs    = $pdo->query("SELECT COUNT(*) FROM chatbot_logs")->fetchColumn();
    $today_logs    = $pdo->query("SELECT COUNT(*) FROM chatbot_logs WHERE DATE(created_at) = CURDATE()")->fetchColumn();
    $total_sessions= $pdo->query("SELECT COUNT(DISTINCT session_id) FROM chatbot_logs")->fetchColumn();

} catch (Throwable $e) {
    $total_logs = $today_logs = $total_sessions = 0;
}

// Helper to get setting value
function cs(string $key, string $default = ''): string {
    global $settings;
    return htmlspecialchars($settings[$key] ?? $default, ENT_QUOTES, 'UTF-8');
}

$csrf_token = get_csrf_token();
?>

<div class="mb-6 flex items-center justify-between flex-wrap gap-4">
    <div>
        <h1 class="text-2xl font-heading text-white tracking-widest">⚡ STORE AI ASSISTANT</h1>
        <p class="text-gray-400 text-sm mt-1">Configure the TG AI Shopping Assistant chatbot for your store.</p>
    </div>
    <div class="flex gap-3 flex-wrap">
        <a href="<?= BASE_URL ?>/store.php" target="_blank" class="flex items-center gap-2 px-4 py-2 rounded-lg bg-gold-500/10 border border-gold-500/20 text-gold-500 text-sm font-semibold hover:bg-gold-500/20 transition-colors">
            <i class="fa-solid fa-eye"></i> Preview Store
        </a>
        <button onclick="runSetup()" class="flex items-center gap-2 px-4 py-2 rounded-lg bg-blue-500/10 border border-blue-500/20 text-blue-400 text-sm font-semibold hover:bg-blue-500/20 transition-colors">
            <i class="fa-solid fa-database"></i> Setup DB Tables
        </button>
    </div>
</div>

<!-- Stats Cards -->
<div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
    <?php $stats = [
        ['icon' => 'fa-message', 'label' => 'Total Messages', 'value' => number_format($total_logs), 'color' => 'gold'],
        ['icon' => 'fa-calendar-day', 'label' => 'Today\'s Chats', 'value' => number_format($today_logs), 'color' => 'blue'],
        ['icon' => 'fa-users', 'label' => 'Unique Sessions', 'value' => number_format($total_sessions), 'color' => 'purple'],
    ];
    foreach ($stats as $s): ?>
    <div class="bg-charcoal-800 border border-gold-500/10 rounded-xl p-5 flex items-center gap-4">
        <div class="w-12 h-12 rounded-xl bg-<?= $s['color'] === 'gold' ? 'gold-500/15' : ($s['color'] === 'blue' ? 'blue-500/15' : 'purple-500/15') ?> flex items-center justify-center">
            <i class="fa-solid <?= $s['icon'] ?> text-<?= $s['color'] === 'gold' ? 'gold-500' : ($s['color'] === 'blue' ? 'blue-400' : 'purple-400') ?> text-xl"></i>
        </div>
        <div>
            <div class="text-2xl font-bold text-white"><?= $s['value'] ?></div>
            <div class="text-gray-400 text-xs"><?= $s['label'] ?></div>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<!-- Tabs -->
<div class="bg-charcoal-800 border border-gold-500/10 rounded-2xl overflow-hidden">
    <!-- Tab Nav -->
    <div class="flex border-b border-gold-500/10 overflow-x-auto">
        <?php $tabs = [
            ['id' => 'general',     'label' => 'General',      'icon' => 'fa-sliders'],
            ['id' => 'ai',          'label' => 'AI Engine',    'icon' => 'fa-robot'],
            ['id' => 'faq',         'label' => 'FAQs',         'icon' => 'fa-circle-question'],
            ['id' => 'suggestions', 'label' => 'Quick Actions','icon' => 'fa-bolt'],
            ['id' => 'policies',    'label' => 'Policies',     'icon' => 'fa-file-lines'],
            ['id' => 'logs',        'label' => 'Chat Logs',    'icon' => 'fa-list-check'],
        ];
        foreach ($tabs as $i => $tab): ?>
        <button onclick="switchTab('<?= $tab['id'] ?>')" id="tab-btn-<?= $tab['id'] ?>"
            class="tab-btn flex items-center gap-2 px-5 py-3.5 text-sm font-semibold whitespace-nowrap transition-all <?= $i === 0 ? 'text-gold-500 border-b-2 border-gold-500 bg-gold-500/5' : 'text-gray-400 hover:text-white border-b-2 border-transparent' ?>">
            <i class="fa-solid <?= $tab['icon'] ?>"></i> <?= $tab['label'] ?>
        </button>
        <?php endforeach; ?>
    </div>

    <!-- Tab Content -->
    <div class="p-6">

        <!-- ── General Settings ────────────────────────────────────────── -->
        <div id="tab-general" class="tab-pane">
            <form onsubmit="saveSettings(event, 'general')">
                <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                <input type="hidden" name="action" value="save_settings">

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <!-- Enable/Disable -->
                    <div class="md:col-span-2">
                        <label class="flex items-center justify-between p-4 bg-charcoal-700 rounded-xl border border-gold-500/10 cursor-pointer group hover:border-gold-500/30 transition-colors">
                            <div>
                                <div class="font-semibold text-white">Enable AI Shopping Assistant</div>
                                <div class="text-gray-400 text-xs mt-1">Show the chatbot on the Store page for all visitors</div>
                            </div>
                            <div class="relative">
                                <input type="checkbox" name="chatbot_enabled" value="1" <?= cs('chatbot_enabled', '1') === '1' ? 'checked' : '' ?> class="peer sr-only">
                                <div class="w-12 h-6 bg-charcoal-600 rounded-full peer-checked:bg-gold-500 transition-colors"></div>
                                <div class="absolute top-0.5 left-0.5 w-5 h-5 bg-white rounded-full transition-all peer-checked:translate-x-6 shadow"></div>
                            </div>
                        </label>
                    </div>

                    <!-- Welcome Message -->
                    <div class="md:col-span-2">
                        <label class="block text-sm font-semibold text-gray-300 mb-2">Welcome Message</label>
                        <textarea name="welcome_message" rows="3" class="w-full bg-charcoal-700 border border-gold-500/10 rounded-xl px-4 py-3 text-white text-sm focus:outline-none focus:border-gold-500/50 resize-none transition-colors"><?= cs('welcome_message', 'Hi Gamer 👋 Welcome to TG Esports Store!') ?></textarea>
                        <p class="text-gray-500 text-xs mt-1">Shown as the first message when user opens the chat.</p>
                    </div>

                    <!-- Greeting Popup -->
                    <div>
                        <label class="block text-sm font-semibold text-gray-300 mb-2">Greeting Popup</label>
                        <label class="flex items-center gap-3 cursor-pointer">
                            <input type="checkbox" name="show_greeting_popup" value="1" <?= cs('show_greeting_popup', '1') === '1' ? 'checked' : '' ?> class="w-4 h-4 accent-yellow-400">
                            <span class="text-sm text-gray-300">Show greeting popup after page load</span>
                        </label>
                    </div>

                    <!-- Popup Delay -->
                    <div>
                        <label class="block text-sm font-semibold text-gray-300 mb-2">Popup Delay (ms)</label>
                        <input type="number" name="greeting_popup_delay" value="<?= cs('greeting_popup_delay', '3000') ?>" min="0" max="30000" step="500"
                            class="w-full bg-charcoal-700 border border-gold-500/10 rounded-xl px-4 py-2.5 text-white text-sm focus:outline-none focus:border-gold-500/50 transition-colors">
                        <p class="text-gray-500 text-xs mt-1">Milliseconds before popup appears (3000 = 3 seconds)</p>
                    </div>

                    <!-- Chat Position -->
                    <div>
                        <label class="block text-sm font-semibold text-gray-300 mb-2">Chat Position</label>
                        <select name="chat_position" class="w-full bg-charcoal-700 border border-gold-500/10 rounded-xl px-4 py-2.5 text-white text-sm focus:outline-none focus:border-gold-500/50 transition-colors">
                            <option value="bottom-right" <?= cs('chat_position') === 'bottom-right' ? 'selected' : '' ?>>Bottom Right (Default)</option>
                            <option value="bottom-left"  <?= cs('chat_position') === 'bottom-left'  ? 'selected' : '' ?>>Bottom Left</option>
                        </select>
                    </div>

                    <!-- Typing Speed -->
                    <div>
                        <label class="block text-sm font-semibold text-gray-300 mb-2">Typing Speed</label>
                        <select name="typing_speed" class="w-full bg-charcoal-700 border border-gold-500/10 rounded-xl px-4 py-2.5 text-white text-sm focus:outline-none focus:border-gold-500/50 transition-colors">
                            <option value="fast"   <?= cs('typing_speed') === 'fast'   ? 'selected' : '' ?>>Fast</option>
                            <option value="normal" <?= cs('typing_speed') === 'normal' ? 'selected' : '' ?>>Normal (Default)</option>
                            <option value="slow"   <?= cs('typing_speed') === 'slow'   ? 'selected' : '' ?>>Slow</option>
                        </select>
                    </div>

                    <!-- Primary Color -->
                    <div>
                        <label class="block text-sm font-semibold text-gray-300 mb-2">Theme Color</label>
                        <div class="flex gap-3 items-center">
                            <input type="color" name="primary_color" value="<?= cs('primary_color', '#F5C542') ?>"
                                class="w-12 h-10 rounded-lg border border-gold-500/20 bg-charcoal-700 cursor-pointer">
                            <input type="text" value="<?= cs('primary_color', '#F5C542') ?>" readonly
                                class="flex-1 bg-charcoal-700 border border-gold-500/10 rounded-xl px-4 py-2.5 text-white text-sm focus:outline-none">
                        </div>
                    </div>
                </div>

                <div class="mt-6 flex justify-end">
                    <button type="submit" class="flex items-center gap-2 px-6 py-2.5 bg-gold-500 text-black font-bold rounded-xl hover:bg-gold-400 transition-colors text-sm">
                        <i class="fa-solid fa-floppy-disk"></i> Save General Settings
                    </button>
                </div>
            </form>
        </div>

        <!-- ── AI Engine ────────────────────────────────────────────────── -->
        <div id="tab-ai" class="tab-pane hidden">
            <form onsubmit="saveSettings(event, 'ai')">
                <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                <input type="hidden" name="action" value="save_settings">

                <div class="bg-blue-500/10 border border-blue-500/20 rounded-xl p-4 mb-6">
                    <div class="flex items-start gap-3">
                        <i class="fa-solid fa-circle-info text-blue-400 mt-0.5"></i>
                        <div>
                            <div class="text-sm font-semibold text-blue-300">AI is Optional</div>
                            <div class="text-xs text-blue-400/80 mt-1">Without an API key, the chatbot works perfectly using smart keyword matching for products, FAQ lookup, and order tracking. Add an API key to enable full conversational AI.</div>
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <!-- AI Provider -->
                    <div class="md:col-span-2">
                        <label class="block text-sm font-semibold text-gray-300 mb-2">AI Provider</label>
                        <div class="grid grid-cols-3 gap-3">
                            <?php $providers = [
                                ['value' => 'none',    'label' => 'None (Keyword Matching)', 'icon' => 'fa-brain'],
                                ['value' => 'openai',  'label' => 'OpenAI (GPT)',            'icon' => 'fa-microchip-ai'],
                                ['value' => 'gemini',  'label' => 'Google Gemini',           'icon' => 'fa-gem'],
                            ];
                            foreach ($providers as $p): ?>
                            <label class="flex flex-col items-center gap-2 p-4 rounded-xl border cursor-pointer transition-all <?= cs('ai_provider', 'none') === $p['value'] ? 'border-gold-500 bg-gold-500/10' : 'border-charcoal-600 bg-charcoal-700 hover:border-gold-500/30' ?>">
                                <input type="radio" name="ai_provider" value="<?= $p['value'] ?>" <?= cs('ai_provider', 'none') === $p['value'] ? 'checked' : '' ?> class="sr-only" onchange="document.querySelectorAll('[name=ai_provider]').forEach(r => r.parentElement.className = r.parentElement.className.replace('border-gold-500 bg-gold-500/10', 'border-charcoal-600 bg-charcoal-700')); this.parentElement.className = this.parentElement.className.replace('border-charcoal-600 bg-charcoal-700', 'border-gold-500 bg-gold-500/10')">
                                <i class="fa-solid <?= $p['icon'] ?> text-gold-500 text-xl"></i>
                                <span class="text-xs text-center text-gray-300"><?= $p['label'] ?></span>
                            </label>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <!-- OpenAI Key -->
                    <div>
                        <label class="block text-sm font-semibold text-gray-300 mb-2">OpenAI API Key</label>
                        <div class="flex gap-2">
                            <input type="password" name="openai_api_key" value="<?= cs('openai_api_key') ?>" placeholder="sk-..." autocomplete="new-password"
                                class="flex-1 bg-charcoal-700 border border-gold-500/10 rounded-xl px-4 py-2.5 text-white text-sm focus:outline-none focus:border-gold-500/50 transition-colors font-mono">
                            <button type="button" onclick="testAI('openai')" class="px-3 py-2.5 bg-green-500/10 border border-green-500/20 text-green-400 text-xs font-semibold rounded-xl hover:bg-green-500/20 transition-colors whitespace-nowrap">
                                Test
                            </button>
                        </div>
                    </div>

                    <!-- Gemini Key -->
                    <div>
                        <label class="block text-sm font-semibold text-gray-300 mb-2">Gemini API Key</label>
                        <div class="flex gap-2">
                            <input type="password" name="gemini_api_key" value="<?= cs('gemini_api_key') ?>" placeholder="AIza..." autocomplete="new-password"
                                class="flex-1 bg-charcoal-700 border border-gold-500/10 rounded-xl px-4 py-2.5 text-white text-sm focus:outline-none focus:border-gold-500/50 transition-colors font-mono">
                            <button type="button" onclick="testAI('gemini')" class="px-3 py-2.5 bg-green-500/10 border border-green-500/20 text-green-400 text-xs font-semibold rounded-xl hover:bg-green-500/20 transition-colors whitespace-nowrap">
                                Test
                            </button>
                        </div>
                    </div>

                    <!-- Max Tokens -->
                    <div>
                        <label class="block text-sm font-semibold text-gray-300 mb-2">Max Tokens: <span id="token-val"><?= cs('max_tokens', '500') ?></span></label>
                        <input type="range" name="max_tokens" min="100" max="2000" step="50" value="<?= cs('max_tokens', '500') ?>"
                            oninput="document.getElementById('token-val').textContent = this.value"
                            class="w-full accent-yellow-400">
                        <div class="flex justify-between text-xs text-gray-500 mt-1"><span>100</span><span>2000</span></div>
                    </div>

                    <!-- Temperature -->
                    <div>
                        <label class="block text-sm font-semibold text-gray-300 mb-2">Temperature: <span id="temp-val"><?= cs('temperature', '0.7') ?></span></label>
                        <input type="range" name="temperature" min="0" max="1" step="0.1" value="<?= cs('temperature', '0.7') ?>"
                            oninput="document.getElementById('temp-val').textContent = parseFloat(this.value).toFixed(1)"
                            class="w-full accent-yellow-400">
                        <div class="flex justify-between text-xs text-gray-500 mt-1"><span>0 (Precise)</span><span>1 (Creative)</span></div>
                    </div>
                </div>

                <div id="ai-test-result" class="mt-4 hidden"></div>

                <div class="mt-6 flex justify-end">
                    <button type="submit" class="flex items-center gap-2 px-6 py-2.5 bg-gold-500 text-black font-bold rounded-xl hover:bg-gold-400 transition-colors text-sm">
                        <i class="fa-solid fa-floppy-disk"></i> Save AI Settings
                    </button>
                </div>
            </form>
        </div>

        <!-- ── FAQs ─────────────────────────────────────────────────────── -->
        <div id="tab-faq" class="tab-pane hidden">
            <div class="flex items-center justify-between mb-4">
                <h3 class="font-semibold text-white">Frequently Asked Questions</h3>
                <button onclick="openFaqModal()" class="flex items-center gap-2 px-4 py-2 bg-gold-500 text-black text-sm font-bold rounded-xl hover:bg-gold-400 transition-colors">
                    <i class="fa-solid fa-plus"></i> Add FAQ
                </button>
            </div>
            <div id="faq-list" class="space-y-3">
                <?php foreach ($faqs as $faq): ?>
                <div class="faq-item bg-charcoal-700 border border-gold-500/10 rounded-xl p-4 flex items-start gap-4" data-id="<?= $faq['id'] ?>">
                    <div class="flex-1 min-w-0">
                        <div class="text-sm font-semibold text-white mb-1"><?= htmlspecialchars($faq['question'], ENT_QUOTES, 'UTF-8') ?></div>
                        <div class="text-xs text-gray-400 line-clamp-2"><?= htmlspecialchars($faq['answer'], ENT_QUOTES, 'UTF-8') ?></div>
                        <div class="flex gap-2 mt-2">
                            <span class="text-xs bg-charcoal-600 text-gray-400 px-2 py-0.5 rounded"><?= htmlspecialchars($faq['category'], ENT_QUOTES, 'UTF-8') ?></span>
                            <span class="text-xs <?= $faq['is_active'] ? 'bg-green-500/15 text-green-400' : 'bg-red-500/15 text-red-400' ?> px-2 py-0.5 rounded"><?= $faq['is_active'] ? 'Active' : 'Inactive' ?></span>
                        </div>
                    </div>
                    <div class="flex gap-2 shrink-0">
                        <button onclick="editFaq(<?= $faq['id'] ?>, <?= htmlspecialchars(json_encode($faq), ENT_QUOTES, 'UTF-8') ?>)" class="w-8 h-8 flex items-center justify-center rounded-lg bg-blue-500/10 text-blue-400 hover:bg-blue-500/20 transition-colors text-xs">
                            <i class="fa-solid fa-pen"></i>
                        </button>
                        <button onclick="deleteFaq(<?= $faq['id'] ?>)" class="w-8 h-8 flex items-center justify-center rounded-lg bg-red-500/10 text-red-400 hover:bg-red-500/20 transition-colors text-xs">
                            <i class="fa-solid fa-trash"></i>
                        </button>
                    </div>
                </div>
                <?php endforeach; ?>
                <?php if (empty($faqs)): ?>
                <div class="text-center py-8 text-gray-500 text-sm">No FAQs yet. Click "Add FAQ" to create your first one.</div>
                <?php endif; ?>
            </div>
        </div>

        <!-- ── Quick Actions (Suggestions) ──────────────────────────────── -->
        <div id="tab-suggestions" class="tab-pane hidden">
            <div class="flex items-center justify-between mb-4">
                <h3 class="font-semibold text-white">Quick Action Buttons</h3>
                <button onclick="openSuggModal()" class="flex items-center gap-2 px-4 py-2 bg-gold-500 text-black text-sm font-bold rounded-xl hover:bg-gold-400 transition-colors">
                    <i class="fa-solid fa-plus"></i> Add Button
                </button>
            </div>
            <div id="sugg-list" class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <?php foreach ($suggestions as $s): ?>
                <div class="bg-charcoal-700 border border-gold-500/10 rounded-xl p-4 flex items-center gap-3" data-id="<?= $s['id'] ?>">
                    <div class="w-10 h-10 rounded-xl bg-gold-500/15 flex items-center justify-center text-gold-500">
                        <i class="fa-solid <?= htmlspecialchars($s['icon'] ?? 'fa-bolt', ENT_QUOTES, 'UTF-8') ?>"></i>
                    </div>
                    <div class="flex-1 min-w-0">
                        <div class="text-sm font-semibold text-white"><?= htmlspecialchars($s['label'], ENT_QUOTES, 'UTF-8') ?></div>
                        <div class="text-xs text-gray-500"><?= htmlspecialchars($s['action'], ENT_QUOTES, 'UTF-8') ?><?= $s['payload'] ? ' → ' . htmlspecialchars($s['payload'], ENT_QUOTES, 'UTF-8') : '' ?></div>
                    </div>
                    <div class="flex gap-2 shrink-0">
                        <button onclick="editSugg(<?= $s['id'] ?>, <?= htmlspecialchars(json_encode($s), ENT_QUOTES, 'UTF-8') ?>)" class="w-8 h-8 flex items-center justify-center rounded-lg bg-blue-500/10 text-blue-400 hover:bg-blue-500/20 transition-colors text-xs">
                            <i class="fa-solid fa-pen"></i>
                        </button>
                        <button onclick="deleteSugg(<?= $s['id'] ?>)" class="w-8 h-8 flex items-center justify-center rounded-lg bg-red-500/10 text-red-400 hover:bg-red-500/20 transition-colors text-xs">
                            <i class="fa-solid fa-trash"></i>
                        </button>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- ── Policies ──────────────────────────────────────────────────── -->
        <div id="tab-policies" class="tab-pane hidden">
            <form onsubmit="saveSettings(event, 'policies')">
                <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                <input type="hidden" name="action" value="save_settings">

                <div class="grid grid-cols-1 gap-6">
                    <div>
                        <label class="block text-sm font-semibold text-gray-300 mb-2">Shipping Rules</label>
                        <textarea name="shipping_rules" rows="5" class="w-full bg-charcoal-700 border border-gold-500/10 rounded-xl px-4 py-3 text-white text-sm focus:outline-none focus:border-gold-500/50 resize-none transition-colors"><?= cs('shipping_rules', 'Free shipping on orders above ₹999. Standard delivery in 5-7 business days.') ?></textarea>
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-gray-300 mb-2">Return Policy</label>
                        <textarea name="return_policy" rows="5" class="w-full bg-charcoal-700 border border-gold-500/10 rounded-xl px-4 py-3 text-white text-sm focus:outline-none focus:border-gold-500/50 resize-none transition-colors"><?= cs('return_policy', '7-day hassle-free returns. Product must be unused and in original packaging.') ?></textarea>
                    </div>
                </div>

                <div class="mt-6 flex justify-end">
                    <button type="submit" class="flex items-center gap-2 px-6 py-2.5 bg-gold-500 text-black font-bold rounded-xl hover:bg-gold-400 transition-colors text-sm">
                        <i class="fa-solid fa-floppy-disk"></i> Save Policies
                    </button>
                </div>
            </form>
        </div>

        <!-- ── Chat Logs ─────────────────────────────────────────────────── -->
        <div id="tab-logs" class="tab-pane hidden">
            <div class="flex items-center justify-between mb-4">
                <h3 class="font-semibold text-white">Recent Conversations</h3>
                <button onclick="clearLogs()" class="flex items-center gap-2 px-4 py-2 bg-red-500/10 border border-red-500/20 text-red-400 text-sm font-semibold rounded-xl hover:bg-red-500/20 transition-colors">
                    <i class="fa-solid fa-trash"></i> Clear Old Logs
                </button>
            </div>
            <div class="overflow-x-auto rounded-xl border border-gold-500/10">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="bg-charcoal-700 border-b border-gold-500/10">
                            <th class="text-left px-4 py-3 text-gray-400 font-semibold text-xs">ID</th>
                            <th class="text-left px-4 py-3 text-gray-400 font-semibold text-xs">Role</th>
                            <th class="text-left px-4 py-3 text-gray-400 font-semibold text-xs">Message</th>
                            <th class="text-left px-4 py-3 text-gray-400 font-semibold text-xs">Session</th>
                            <th class="text-left px-4 py-3 text-gray-400 font-semibold text-xs">Time</th>
                        </tr>
                    </thead>
                    <tbody id="logs-tbody">
                        <?php
                        try {
                            $log_rows = $pdo->query("SELECT * FROM chatbot_logs ORDER BY created_at DESC LIMIT 50")->fetchAll(PDO::FETCH_ASSOC);
                        } catch (Throwable $e) {
                            $log_rows = [];
                        }
                        foreach ($log_rows as $log): ?>
                        <tr class="border-b border-gold-500/5 hover:bg-charcoal-700/50 transition-colors">
                            <td class="px-4 py-3 text-gray-500 text-xs"><?= $log['id'] ?></td>
                            <td class="px-4 py-3">
                                <span class="px-2 py-0.5 rounded text-xs font-semibold <?= $log['role'] === 'user' ? 'bg-blue-500/15 text-blue-400' : 'bg-gold-500/15 text-gold-500' ?>">
                                    <?= $log['role'] === 'user' ? '👤 User' : '🤖 Bot' ?>
                                </span>
                            </td>
                            <td class="px-4 py-3 text-gray-300 max-w-xs truncate"><?= htmlspecialchars(mb_strimwidth($log['message'], 0, 80, '...'), ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="px-4 py-3 text-gray-500 text-xs font-mono"><?= htmlspecialchars(substr($log['session_id'], 0, 12), ENT_QUOTES, 'UTF-8') ?>...</td>
                            <td class="px-4 py-3 text-gray-500 text-xs whitespace-nowrap"><?= date('d M H:i', strtotime($log['created_at'])) ?></td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($log_rows)): ?>
                        <tr><td colspan="5" class="text-center py-8 text-gray-500 text-sm">No conversation logs yet.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div><!-- /tab content -->
</div><!-- /card -->

<!-- ── FAQ Modal ──────────────────────────────────────────────────────────── -->
<div id="faq-modal" class="fixed inset-0 z-50 flex items-center justify-center p-4 hidden">
    <div class="absolute inset-0 bg-black/70 backdrop-blur-sm" onclick="closeFaqModal()"></div>
    <div class="relative bg-charcoal-800 border border-gold-500/20 rounded-2xl p-6 w-full max-w-lg z-10 shadow-2xl">
        <div class="flex items-center justify-between mb-5">
            <h3 class="font-semibold text-white text-lg" id="faq-modal-title">Add FAQ</h3>
            <button onclick="closeFaqModal()" class="text-gray-400 hover:text-white"><i class="fa-solid fa-xmark text-xl"></i></button>
        </div>
        <form onsubmit="saveFaq(event)">
            <input type="hidden" id="faq-id" value="0">
            <div class="space-y-4">
                <div>
                    <label class="block text-sm font-semibold text-gray-300 mb-1.5">Question</label>
                    <input type="text" id="faq-question" maxlength="500" placeholder="e.g. What is the return policy?" required
                        class="w-full bg-charcoal-700 border border-gold-500/10 rounded-xl px-4 py-2.5 text-white text-sm focus:outline-none focus:border-gold-500/50 transition-colors">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-gray-300 mb-1.5">Answer</label>
                    <textarea id="faq-answer" rows="4" maxlength="2000" placeholder="Provide a detailed answer..." required
                        class="w-full bg-charcoal-700 border border-gold-500/10 rounded-xl px-4 py-3 text-white text-sm focus:outline-none focus:border-gold-500/50 resize-none transition-colors"></textarea>
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-semibold text-gray-300 mb-1.5">Category</label>
                        <select id="faq-category" class="w-full bg-charcoal-700 border border-gold-500/10 rounded-xl px-4 py-2.5 text-white text-sm focus:outline-none focus:border-gold-500/50 transition-colors">
                            <option value="general">General</option>
                            <option value="shipping">Shipping</option>
                            <option value="returns">Returns</option>
                            <option value="refund">Refund</option>
                            <option value="payment">Payment</option>
                            <option value="size">Size</option>
                            <option value="tracking">Tracking</option>
                            <option value="warranty">Warranty</option>
                            <option value="contact">Contact</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-gray-300 mb-1.5">Status</label>
                        <select id="faq-status" class="w-full bg-charcoal-700 border border-gold-500/10 rounded-xl px-4 py-2.5 text-white text-sm focus:outline-none focus:border-gold-500/50 transition-colors">
                            <option value="1">Active</option>
                            <option value="0">Inactive</option>
                        </select>
                    </div>
                </div>
            </div>
            <div class="flex gap-3 mt-6">
                <button type="button" onclick="closeFaqModal()" class="flex-1 py-2.5 rounded-xl border border-gold-500/20 text-gray-400 text-sm font-semibold hover:border-gold-500/40 transition-colors">Cancel</button>
                <button type="submit" class="flex-1 py-2.5 rounded-xl bg-gold-500 text-black text-sm font-bold hover:bg-gold-400 transition-colors">Save FAQ</button>
            </div>
        </form>
    </div>
</div>

<!-- ── Suggestion Modal ──────────────────────────────────────────────────── -->
<div id="sugg-modal" class="fixed inset-0 z-50 flex items-center justify-center p-4 hidden">
    <div class="absolute inset-0 bg-black/70 backdrop-blur-sm" onclick="closeSuggModal()"></div>
    <div class="relative bg-charcoal-800 border border-gold-500/20 rounded-2xl p-6 w-full max-w-md z-10 shadow-2xl">
        <div class="flex items-center justify-between mb-5">
            <h3 class="font-semibold text-white text-lg" id="sugg-modal-title">Add Quick Action</h3>
            <button onclick="closeSuggModal()" class="text-gray-400 hover:text-white"><i class="fa-solid fa-xmark text-xl"></i></button>
        </div>
        <form onsubmit="saveSugg(event)">
            <input type="hidden" id="sugg-id" value="0">
            <div class="space-y-4">
                <div>
                    <label class="block text-sm font-semibold text-gray-300 mb-1.5">Button Label</label>
                    <input type="text" id="sugg-label" maxlength="200" placeholder="e.g. View Jerseys" required
                        class="w-full bg-charcoal-700 border border-gold-500/10 rounded-xl px-4 py-2.5 text-white text-sm focus:outline-none focus:border-gold-500/50 transition-colors">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-gray-300 mb-1.5">Action Type</label>
                    <select id="sugg-action" class="w-full bg-charcoal-700 border border-gold-500/10 rounded-xl px-4 py-2.5 text-white text-sm focus:outline-none focus:border-gold-500/50 transition-colors">
                        <option value="search">Product Search</option>
                        <option value="track_order">Track Order</option>
                        <option value="size_guide">Size Guide</option>
                        <option value="faq">FAQ / Help</option>
                        <option value="coupons">Show Coupons</option>
                        <option value="cart">View Cart</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-semibold text-gray-300 mb-1.5">Payload (search keyword, faq topic, etc.)</label>
                    <input type="text" id="sugg-payload" maxlength="500" placeholder="e.g. jerseys"
                        class="w-full bg-charcoal-700 border border-gold-500/10 rounded-xl px-4 py-2.5 text-white text-sm focus:outline-none focus:border-gold-500/50 transition-colors">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-gray-300 mb-1.5">Icon (Font Awesome class)</label>
                    <input type="text" id="sugg-icon" maxlength="50" placeholder="e.g. fa-shirt"
                        class="w-full bg-charcoal-700 border border-gold-500/10 rounded-xl px-4 py-2.5 text-white text-sm focus:outline-none focus:border-gold-500/50 transition-colors">
                </div>
            </div>
            <div class="flex gap-3 mt-6">
                <button type="button" onclick="closeSuggModal()" class="flex-1 py-2.5 rounded-xl border border-gold-500/20 text-gray-400 text-sm font-semibold hover:border-gold-500/40 transition-colors">Cancel</button>
                <button type="submit" class="flex-1 py-2.5 rounded-xl bg-gold-500 text-black text-sm font-bold hover:bg-gold-400 transition-colors">Save</button>
            </div>
        </form>
    </div>
</div>

<!-- Toast -->
<div id="admin-toast" class="fixed top-6 right-6 z-[9999] hidden">
    <div id="admin-toast-inner" class="flex items-center gap-3 px-5 py-3 rounded-xl shadow-2xl text-sm font-semibold min-w-[280px]"></div>
</div>

<script>
const ADMIN_AJAX = '<?= BASE_URL ?>/admin/chatbot/ajax.php';
const CSRF = '<?= $csrf_token ?>';

// ── Toast ──────────────────────────────────────────────────────────────────
function showToast(msg, type = 'success') {
    const toast = document.getElementById('admin-toast');
    const inner = document.getElementById('admin-toast-inner');
    const isOk  = type === 'success';
    inner.className = `flex items-center gap-3 px-5 py-3 rounded-xl shadow-2xl text-sm font-semibold min-w-[280px] ${isOk ? 'bg-green-500 text-white' : 'bg-red-500 text-white'}`;
    inner.innerHTML = `<i class="fa-solid ${isOk ? 'fa-check-circle' : 'fa-triangle-exclamation'}"></i> ${msg}`;
    toast.classList.remove('hidden');
    clearTimeout(window._toastTimer);
    window._toastTimer = setTimeout(() => toast.classList.add('hidden'), 3500);
}

// ── Tab switching ──────────────────────────────────────────────────────────
function switchTab(id) {
    document.querySelectorAll('.tab-pane').forEach(p => p.classList.add('hidden'));
    document.querySelectorAll('.tab-btn').forEach(b => {
        b.classList.remove('text-gold-500','border-gold-500','bg-gold-500/5');
        b.classList.add('text-gray-400','border-transparent');
    });
    document.getElementById('tab-' + id).classList.remove('hidden');
    const btn = document.getElementById('tab-btn-' + id);
    btn.classList.add('text-gold-500','border-gold-500','bg-gold-500/5');
    btn.classList.remove('text-gray-400','border-transparent');
}

// ── Save Settings ──────────────────────────────────────────────────────────
async function saveSettings(e, section) {
    e.preventDefault();
    const form = e.target;
    const fd   = new FormData(form);
    const data = { action: 'save_settings', csrf_token: CSRF };
    fd.forEach((v, k) => data[k] = v);
    // Handle unchecked checkboxes
    if (!data['chatbot_enabled']) data['chatbot_enabled'] = '0';
    if (!data['show_greeting_popup']) data['show_greeting_popup'] = '0';

    try {
        const resp = await fetch(ADMIN_AJAX, { method: 'POST', headers: {'Content-Type':'application/json'}, body: JSON.stringify(data) });
        const json = await resp.json();
        showToast(json.message || json.error, json.success ? 'success' : 'error');
    } catch (err) {
        showToast('Connection error', 'error');
    }
}

// ── Run DB Setup ───────────────────────────────────────────────────────────
async function runSetup() {
    if (!confirm('This will create or update chatbot database tables. Continue?')) return;
    try {
        const resp = await fetch(ADMIN_AJAX, { method: 'POST', headers: {'Content-Type':'application/json'}, body: JSON.stringify({ action: 'run_setup', csrf_token: CSRF }) });
        const json = await resp.json();
        showToast(json.message || json.error, json.success ? 'success' : 'error');
        if (json.success) setTimeout(() => location.reload(), 1500);
    } catch (err) {
        showToast('Connection error', 'error');
    }
}

// ── Test AI Connection ─────────────────────────────────────────────────────
async function testAI(provider) {
    const keyField = document.querySelector(`[name="${provider}_api_key"]`);
    const key = keyField ? keyField.value.trim() : '';
    const res = document.getElementById('ai-test-result');
    res.classList.remove('hidden');
    res.innerHTML = '<div class="bg-charcoal-700 border border-gold-500/10 rounded-xl p-3 text-sm text-gray-400"><i class="fa-solid fa-spinner fa-spin mr-2"></i> Testing connection...</div>';
    try {
        const resp = await fetch(ADMIN_AJAX, { method: 'POST', headers: {'Content-Type':'application/json'}, body: JSON.stringify({ action: 'test_ai', provider, api_key: key, csrf_token: CSRF }) });
        const json = await resp.json();
        const ok   = json.success;
        res.innerHTML = `<div class="border rounded-xl p-3 text-sm ${ok ? 'bg-green-500/10 border-green-500/20 text-green-400' : 'bg-red-500/10 border-red-500/20 text-red-400'}">${json.message || json.error}</div>`;
    } catch (err) {
        res.innerHTML = '<div class="bg-red-500/10 border border-red-500/20 rounded-xl p-3 text-sm text-red-400">Connection error while testing.</div>';
    }
}

// ── FAQ Modal ──────────────────────────────────────────────────────────────
function openFaqModal() {
    document.getElementById('faq-modal-title').textContent = 'Add FAQ';
    document.getElementById('faq-id').value = 0;
    document.getElementById('faq-question').value = '';
    document.getElementById('faq-answer').value = '';
    document.getElementById('faq-category').value = 'general';
    document.getElementById('faq-status').value = '1';
    document.getElementById('faq-modal').classList.remove('hidden');
}
function closeFaqModal() { document.getElementById('faq-modal').classList.add('hidden'); }
function editFaq(id, data) {
    document.getElementById('faq-modal-title').textContent = 'Edit FAQ';
    document.getElementById('faq-id').value = id;
    document.getElementById('faq-question').value = data.question || '';
    document.getElementById('faq-answer').value = data.answer || '';
    document.getElementById('faq-category').value = data.category || 'general';
    document.getElementById('faq-status').value = data.is_active ? '1' : '0';
    document.getElementById('faq-modal').classList.remove('hidden');
}
async function saveFaq(e) {
    e.preventDefault();
    const data = {
        action: 'save_faq', csrf_token: CSRF,
        id: document.getElementById('faq-id').value,
        question: document.getElementById('faq-question').value,
        answer: document.getElementById('faq-answer').value,
        category: document.getElementById('faq-category').value,
        is_active: document.getElementById('faq-status').value,
    };
    try {
        const resp = await fetch(ADMIN_AJAX, { method: 'POST', headers: {'Content-Type':'application/json'}, body: JSON.stringify(data) });
        const json = await resp.json();
        showToast(json.message || json.error, json.success ? 'success' : 'error');
        if (json.success) { closeFaqModal(); setTimeout(() => location.reload(), 800); }
    } catch (err) { showToast('Connection error', 'error'); }
}
async function deleteFaq(id) {
    if (!confirm('Delete this FAQ?')) return;
    try {
        const resp = await fetch(ADMIN_AJAX, { method: 'POST', headers: {'Content-Type':'application/json'}, body: JSON.stringify({ action: 'delete_faq', id, csrf_token: CSRF }) });
        const json = await resp.json();
        showToast(json.message || json.error, json.success ? 'success' : 'error');
        if (json.success) document.querySelector(`.faq-item[data-id="${id}"]`)?.remove();
    } catch (err) { showToast('Connection error', 'error'); }
}

// ── Suggestion Modal ───────────────────────────────────────────────────────
function openSuggModal() {
    document.getElementById('sugg-modal-title').textContent = 'Add Quick Action';
    document.getElementById('sugg-id').value = 0;
    ['label','payload','icon'].forEach(f => document.getElementById('sugg-' + f).value = '');
    document.getElementById('sugg-action').value = 'search';
    document.getElementById('sugg-modal').classList.remove('hidden');
}
function closeSuggModal() { document.getElementById('sugg-modal').classList.add('hidden'); }
function editSugg(id, data) {
    document.getElementById('sugg-modal-title').textContent = 'Edit Quick Action';
    document.getElementById('sugg-id').value = id;
    document.getElementById('sugg-label').value = data.label || '';
    document.getElementById('sugg-action').value = data.action || 'search';
    document.getElementById('sugg-payload').value = data.payload || '';
    document.getElementById('sugg-icon').value = data.icon || '';
    document.getElementById('sugg-modal').classList.remove('hidden');
}
async function saveSugg(e) {
    e.preventDefault();
    const data = {
        action: 'save_suggestion', csrf_token: CSRF,
        id: document.getElementById('sugg-id').value,
        label: document.getElementById('sugg-label').value,
        action: document.getElementById('sugg-action').value,
        payload: document.getElementById('sugg-payload').value,
        icon: document.getElementById('sugg-icon').value,
        is_active: '1',
    };
    try {
        const resp = await fetch(ADMIN_AJAX, { method: 'POST', headers: {'Content-Type':'application/json'}, body: JSON.stringify(data) });
        const json = await resp.json();
        showToast(json.message || json.error, json.success ? 'success' : 'error');
        if (json.success) { closeSuggModal(); setTimeout(() => location.reload(), 800); }
    } catch (err) { showToast('Connection error', 'error'); }
}
async function deleteSugg(id) {
    if (!confirm('Delete this quick action?')) return;
    try {
        const resp = await fetch(ADMIN_AJAX, { method: 'POST', headers: {'Content-Type':'application/json'}, body: JSON.stringify({ action: 'delete_suggestion', id, csrf_token: CSRF }) });
        const json = await resp.json();
        showToast(json.message || json.error, json.success ? 'success' : 'error');
        if (json.success) document.querySelector(`[data-id="${id}"]`)?.remove();
    } catch (err) { showToast('Connection error', 'error'); }
}

// ── Clear Logs ─────────────────────────────────────────────────────────────
async function clearLogs() {
    if (!confirm('Clear all conversation logs older than 30 days?')) return;
    try {
        const resp = await fetch(ADMIN_AJAX, { method: 'POST', headers: {'Content-Type':'application/json'}, body: JSON.stringify({ action: 'clear_logs', csrf_token: CSRF }) });
        const json = await resp.json();
        showToast(json.message || json.error, json.success ? 'success' : 'error');
    } catch (err) { showToast('Connection error', 'error'); }
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
