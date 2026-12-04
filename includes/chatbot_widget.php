<?php
// includes/chatbot_widget.php – TG AI Shopping Assistant Widget
// Only loaded on store.php — injects the chatbot HTML root + all assets

if (!defined('BASE_URL')) require_once __DIR__ . '/../config/site.php';
if (session_status() === PHP_SESSION_NONE) session_start();

// Check if chatbot is enabled
$chatbot_enabled = true;
try {
    $pdo_cb  = db();
    $stmt_cb = $pdo_cb->prepare("SELECT setting_value FROM chatbot_settings WHERE setting_key = 'chatbot_enabled' LIMIT 1");
    $stmt_cb->execute();
    $cb_val  = $stmt_cb->fetchColumn();
    $chatbot_enabled = ($cb_val === false || $cb_val === '1' || $cb_val === null);
} catch (Throwable $e) {
    // Tables don't exist yet — run setup first, allow widget to show
    $chatbot_enabled = true;
}

if (!$chatbot_enabled) return;
?>

<!-- ════ TG AI Shopping Assistant Widget ════ -->
<link rel="stylesheet" href="<?= ASSETS_URL ?>/css/chatbot.css?v=<?= time() ?>">

<!-- Chatbot Root Element — placed here, then immediately moved to <body> level
     so that position:fixed on the launcher is always relative to the viewport,
     never trapped inside a parent stacking context (transform / overflow / AOS). -->
<div id="tg-chatbot-root"></div>

<!-- Chatbot Config + body-level hoist (runs synchronously, before defer scripts) -->
<script>
const TG_CHATBOT_CONFIG = {
    apiUrl:     "<?= BASE_URL ?>/api/chatbot.php",
    baseUrl:    "<?= BASE_URL ?>",
    isLoggedIn: <?= isset($_SESSION['user_id']) ? 'true' : 'false' ?>,
    csrfToken:  "<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8') ?>",
};
// Move root to <body> immediately so fixed positioning always works correctly
(function () {
    var r = document.getElementById('tg-chatbot-root');
    if (r && r.parentElement !== document.body) {
        document.body.appendChild(r);
    }
})();
</script>

<script src="<?= ASSETS_URL ?>/js/chatbot.js?v=<?= time() ?>" defer></script>
