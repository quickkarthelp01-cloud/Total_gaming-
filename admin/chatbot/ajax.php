<?php
// admin/chatbot/ajax.php – Admin Chatbot Settings AJAX Handler
header('Content-Type: application/json; charset=utf-8');

if (session_status() === PHP_SESSION_NONE) session_start();

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/site.php';
require_once __DIR__ . '/../includes/auth.php';

check_auth();

// CSRF verification
$raw   = file_get_contents('php://input');
$input = json_decode($raw, true) ?: $_POST;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($input['csrf_token'] ?? $_POST['csrf_token'] ?? '')) {
        http_response_code(403);
        echo json_encode(['success' => false, 'error' => 'CSRF verification failed.']);
        exit;
    }
}

function sanitize_setting(string $val, int $max = 2000): string {
    return htmlspecialchars(strip_tags(trim(substr($val, 0, $max))), ENT_QUOTES, 'UTF-8');
}

function upsert_setting(PDO $pdo, string $key, string $value): void {
    $stmt = $pdo->prepare("INSERT INTO chatbot_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
    $stmt->execute([$key, $value]);
}

$action = $input['action'] ?? $_GET['action'] ?? '';
$pdo    = db();

try {
    switch ($action) {

        // ── Save General Settings ──────────────────────────────────────────
        case 'save_settings':
            $allowed_keys = [
                'chatbot_enabled', 'welcome_message', 'ai_provider',
                'openai_api_key', 'gemini_api_key', 'max_tokens', 'temperature',
                'primary_color', 'chat_position', 'greeting_popup',
                'typing_speed', 'shipping_rules', 'return_policy',
                'show_greeting_popup', 'greeting_popup_delay',
            ];

            $pdo->beginTransaction();
            foreach ($allowed_keys as $key) {
                if (isset($input[$key])) {
                    $val = $key === 'welcome_message' || $key === 'shipping_rules' || $key === 'return_policy'
                        ? strip_tags(trim(substr($input[$key], 0, 5000)))
                        : sanitize_setting($input[$key]);
                    upsert_setting($pdo, $key, $val);
                }
            }
            $pdo->commit();
            log_activity('Chatbot Settings Updated', 'General settings saved.');
            echo json_encode(['success' => true, 'message' => 'Settings saved successfully!']);
            break;

        // ── Get All Settings ───────────────────────────────────────────────
        case 'get_settings':
            $stmt = $pdo->query("SELECT setting_key, setting_value FROM chatbot_settings");
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $settings = [];
            foreach ($rows as $r) $settings[$r['setting_key']] = $r['setting_value'];
            echo json_encode(['success' => true, 'settings' => $settings]);
            break;

        // ── FAQ CRUD ───────────────────────────────────────────────────────
        case 'get_faqs':
            $stmt = $pdo->query("SELECT * FROM chatbot_faq ORDER BY sort_order ASC, id ASC");
            echo json_encode(['success' => true, 'faqs' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
            break;

        case 'save_faq':
            $id       = intval($input['id'] ?? 0);
            $question = sanitize_setting($input['question'] ?? '', 500);
            $answer   = strip_tags(trim(substr($input['answer'] ?? '', 0, 2000)));
            $category = sanitize_setting($input['category'] ?? 'general', 100);
            $is_active= intval($input['is_active'] ?? 1) ? 1 : 0;
            $sort     = intval($input['sort_order'] ?? 0);

            if (empty($question) || empty($answer)) {
                echo json_encode(['success' => false, 'error' => 'Question and answer are required.']);
                break;
            }

            if ($id > 0) {
                $stmt = $pdo->prepare("UPDATE chatbot_faq SET question=?, answer=?, category=?, is_active=?, sort_order=? WHERE id=?");
                $stmt->execute([$question, $answer, $category, $is_active, $sort, $id]);
                log_activity('Chatbot FAQ Updated', "FAQ #$id updated.");
            } else {
                $stmt = $pdo->prepare("INSERT INTO chatbot_faq (question, answer, category, is_active, sort_order) VALUES (?, ?, ?, ?, ?)");
                $stmt->execute([$question, $answer, $category, $is_active, $sort]);
                $id = $pdo->lastInsertId();
                log_activity('Chatbot FAQ Added', "New FAQ added: $question");
            }
            echo json_encode(['success' => true, 'id' => $id, 'message' => 'FAQ saved!']);
            break;

        case 'delete_faq':
            $id = intval($input['id'] ?? 0);
            if ($id <= 0) { echo json_encode(['success' => false, 'error' => 'Invalid ID.']); break; }
            $stmt = $pdo->prepare("DELETE FROM chatbot_faq WHERE id = ?");
            $stmt->execute([$id]);
            log_activity('Chatbot FAQ Deleted', "FAQ #$id deleted.");
            echo json_encode(['success' => true, 'message' => 'FAQ deleted!']);
            break;

        // ── Suggestions CRUD ───────────────────────────────────────────────
        case 'get_suggestions':
            $stmt = $pdo->query("SELECT * FROM chatbot_suggestions ORDER BY sort_order ASC");
            echo json_encode(['success' => true, 'suggestions' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
            break;

        case 'save_suggestion':
            $id      = intval($input['id'] ?? 0);
            $label   = sanitize_setting($input['label'] ?? '', 200);
            $action_ = sanitize_setting($input['action'] ?? '', 100);
            $payload = sanitize_setting($input['payload'] ?? '', 500);
            $icon    = sanitize_setting($input['icon'] ?? '', 50);
            $active  = intval($input['is_active'] ?? 1) ? 1 : 0;
            $sort    = intval($input['sort_order'] ?? 0);

            if (empty($label) || empty($action_)) {
                echo json_encode(['success' => false, 'error' => 'Label and action are required.']);
                break;
            }

            if ($id > 0) {
                $stmt = $pdo->prepare("UPDATE chatbot_suggestions SET label=?, action=?, payload=?, icon=?, is_active=?, sort_order=? WHERE id=?");
                $stmt->execute([$label, $action_, $payload, $icon, $active, $sort, $id]);
            } else {
                $stmt = $pdo->prepare("INSERT INTO chatbot_suggestions (label, action, payload, icon, is_active, sort_order) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->execute([$label, $action_, $payload, $icon, $active, $sort]);
                $id = $pdo->lastInsertId();
            }
            echo json_encode(['success' => true, 'id' => $id, 'message' => 'Suggestion saved!']);
            break;

        case 'delete_suggestion':
            $id = intval($input['id'] ?? 0);
            if ($id <= 0) { echo json_encode(['success' => false, 'error' => 'Invalid ID.']); break; }
            $pdo->prepare("DELETE FROM chatbot_suggestions WHERE id = ?")->execute([$id]);
            echo json_encode(['success' => true, 'message' => 'Suggestion deleted!']);
            break;

        // ── Logs ──────────────────────────────────────────────────────────
        case 'get_logs':
            $page  = max(1, intval($input['page'] ?? 1));
            $limit = 50;
            $offset= ($page - 1) * $limit;
            $stmt  = $pdo->prepare("SELECT * FROM chatbot_logs ORDER BY created_at DESC LIMIT ? OFFSET ?");
            $stmt->execute([$limit, $offset]);
            $logs  = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $total = $pdo->query("SELECT COUNT(*) FROM chatbot_logs")->fetchColumn();
            echo json_encode(['success' => true, 'logs' => $logs, 'total' => $total, 'page' => $page]);
            break;

        case 'clear_logs':
            $pdo->exec("DELETE FROM chatbot_logs WHERE created_at < DATE_SUB(NOW(), INTERVAL 30 DAY)");
            log_activity('Chatbot Logs Cleared', 'Old logs (30+ days) cleared.');
            echo json_encode(['success' => true, 'message' => 'Old logs cleared!']);
            break;

        // ── Run DB Setup ───────────────────────────────────────────────────
        case 'run_setup':
            $sql_file = __DIR__ . '/../../database/chatbot_setup.sql';
            if (!file_exists($sql_file)) {
                echo json_encode(['success' => false, 'error' => 'Setup SQL file not found.']);
                break;
            }
            $sql = file_get_contents($sql_file);
            // Split by semicolons and execute each statement
            $statements = array_filter(array_map('trim', explode(';', $sql)));
            $pdo->beginTransaction();
            foreach ($statements as $stmt_sql) {
                if (!empty($stmt_sql) && !str_starts_with($stmt_sql, '--')) {
                    $pdo->exec($stmt_sql);
                }
            }
            $pdo->commit();
            log_activity('Chatbot DB Setup Run', 'Chatbot tables created/updated.');
            echo json_encode(['success' => true, 'message' => 'Database setup completed! All chatbot tables ready.']);
            break;

        // ── Test AI Connection ─────────────────────────────────────────────
        case 'test_ai':
            $provider = sanitize_setting($input['provider'] ?? '', 20);
            $key      = trim($input['api_key'] ?? '');

            if ($provider === 'openai' && !empty($key)) {
                $ch = curl_init('https://api.openai.com/v1/models');
                curl_setopt_array($ch, [
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $key],
                    CURLOPT_TIMEOUT => 10,
                    CURLOPT_SSL_VERIFYPEER => true,
                ]);
                $res  = curl_exec($ch);
                $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                curl_close($ch);
                if ($code === 200) {
                    echo json_encode(['success' => true, 'message' => '✅ OpenAI connection successful!']);
                } else {
                    echo json_encode(['success' => false, 'error' => '❌ Invalid OpenAI API key or connection failed.']);
                }
            } elseif ($provider === 'gemini' && !empty($key)) {
                $url = "https://generativelanguage.googleapis.com/v1beta/models?key=" . urlencode($key);
                $ch  = curl_init($url);
                curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 10, CURLOPT_SSL_VERIFYPEER => true]);
                $res  = curl_exec($ch);
                $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                curl_close($ch);
                if ($code === 200) {
                    echo json_encode(['success' => true, 'message' => '✅ Gemini connection successful!']);
                } else {
                    echo json_encode(['success' => false, 'error' => '❌ Invalid Gemini API key or connection failed.']);
                }
            } else {
                echo json_encode(['success' => false, 'error' => 'Please select a provider and enter an API key.']);
            }
            break;

        default:
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Unknown action.']);
    }
} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
    error_log('Admin Chatbot AJAX error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'error' => 'Server error: ' . $e->getMessage()]);
}
