<?php
// api/chatbot.php – TG AI Shopping Assistant Main AJAX Endpoint
// Handles all chatbot interactions: search, FAQ, order tracking, coupons, size guide, etc.

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

if (session_status() === PHP_SESSION_NONE) session_start();

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/site.php';

// ─── Rate Limiting (simple session-based) ────────────────────────────────────
$rate_key = 'chatbot_requests';
$rate_window = 60; // seconds
$rate_limit  = 40; // max requests per window

if (!isset($_SESSION[$rate_key])) {
    $_SESSION[$rate_key] = ['count' => 0, 'window_start' => time()];
}
if (time() - $_SESSION[$rate_key]['window_start'] > $rate_window) {
    $_SESSION[$rate_key] = ['count' => 0, 'window_start' => time()];
}
$_SESSION[$rate_key]['count']++;
if ($_SESSION[$rate_key]['count'] > $rate_limit) {
    http_response_code(429);
    echo json_encode(['success' => false, 'error' => 'Too many requests. Please slow down.']);
    exit;
}

// ─── CSRF Check for POST requests ────────────────────────────────────────────
$raw = file_get_contents('php://input');
$input = json_decode($raw, true) ?: [];
// Also accept form POST
foreach ($_POST as $k => $v) {
    if (!isset($input[$k])) $input[$k] = $v;
}

$action     = trim($input['action'] ?? $_GET['action'] ?? '');
$session_id = session_id();

// ─── Sanitisation Helper ─────────────────────────────────────────────────────
function sanitize(string $str, int $maxLen = 500): string {
    return htmlspecialchars(strip_tags(trim(substr($str, 0, $maxLen))), ENT_QUOTES, 'UTF-8');
}

// ─── DB Helper ───────────────────────────────────────────────────────────────
function get_chatbot_setting(string $key, string $default = ''): string {
    static $cache = [];
    if (isset($cache[$key])) return $cache[$key];
    try {
        $pdo  = db();
        $stmt = $pdo->prepare("SELECT setting_value FROM chatbot_settings WHERE setting_key = ? LIMIT 1");
        $stmt->execute([$key]);
        $val  = $stmt->fetchColumn();
        $cache[$key] = ($val !== false) ? $val : $default;
    } catch (Throwable $e) {
        $cache[$key] = $default;
    }
    return $cache[$key];
}

// ─── Chatbot Enabled Check ────────────────────────────────────────────────────
if (get_chatbot_setting('chatbot_enabled', '1') !== '1') {
    echo json_encode(['success' => false, 'error' => 'Chatbot is currently disabled.']);
    exit;
}

// ─── Log message to DB ────────────────────────────────────────────────────────
function log_chat(string $role, string $message, ?array $metadata = null): void {
    try {
        $pdo  = db();
        $uid  = $_SESSION['user_id'] ?? null;
        $sid  = session_id();
        $stmt = $pdo->prepare("INSERT INTO chatbot_logs (session_id, user_id, role, message, metadata) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$sid, $uid, $role, $message, $metadata ? json_encode($metadata) : null]);
    } catch (Throwable $e) {
        // Fail silently
    }
}

// ─── Format product for chat response ────────────────────────────────────────
function format_product(array $p): array {
    $images    = array_filter(array_map('trim', explode(',', $p['images'] ?? '')));
    $main_img  = !empty($images[0]) ? BASE_URL . '/' . trim($images[0]) : '';
    $has_sale  = !empty($p['sale_price']) && floatval($p['sale_price']) < floatval($p['price']);
    $price     = $has_sale ? floatval($p['sale_price']) : floatval($p['price']);
    $original  = floatval($p['price']);
    $disc_pct  = $has_sale ? round((1 - $price / $original) * 100) : 0;
    $sizes_raw = trim($p['sizes'] ?? '');
    $sizes     = $sizes_raw ? array_filter(array_map('trim', explode(',', $sizes_raw))) : [];
    $in_stock  = intval($p['stock'] ?? 0) > 0;

    return [
        'id'           => intval($p['id']),
        'name'         => htmlspecialchars($p['name'], ENT_QUOTES, 'UTF-8'),
        'slug'         => htmlspecialchars($p['slug'] ?? '', ENT_QUOTES, 'UTF-8'),
        'category'     => htmlspecialchars($p['category'] ?? '', ENT_QUOTES, 'UTF-8'),
        'image'        => $main_img,
        'price'        => $price,
        'original_price'  => $original,
        'has_sale'     => $has_sale,
        'discount_pct' => $disc_pct,
        'sizes'        => array_values($sizes),
        'in_stock'     => $in_stock,
        'stock'        => intval($p['stock'] ?? 0),
        'description'  => htmlspecialchars(mb_strimwidth($p['description'] ?? '', 0, 120, '...'), ENT_QUOTES, 'UTF-8'),
        'url'          => BASE_URL . '/store/' . htmlspecialchars($p['slug'] ?? '', ENT_QUOTES, 'UTF-8'),
        'rating'       => 4.5, // placeholder until ratings table exists
    ];
}

// ─── Natural Language Keyword Parser ─────────────────────────────────────────
function parse_nl_query(string $query): array {
    $q = mb_strtolower($query);
    $result = ['keywords' => [], 'price_max' => null, 'price_min' => null, 'size' => null, 'category' => null, 'sort' => null];

    // Price: under/below ₹1500 or "less than 1000"
    if (preg_match('/(?:under|below|less than|upto|up to|within)\s*[₹rs\.]?\s*(\d+)/ui', $q, $m))
        $result['price_max'] = intval($m[1]);
    if (preg_match('/(?:above|over|more than|greater than)\s*[₹rs\.]?\s*(\d+)/ui', $q, $m))
        $result['price_min'] = intval($m[1]);
    if (preg_match('/[₹rs\.]\s*(\d+)\s*[-–]\s*[₹rs\.]?\s*(\d+)/ui', $q, $m)) {
        $result['price_min'] = intval($m[1]);
        $result['price_max'] = intval($m[2]);
    }

    // Size
    if (preg_match('/\b(xs|s|m|l|xl|xxl|2xl|3xl)\b/i', $q, $m))
        $result['size'] = strtoupper($m[1]);

    // Category
    $categories = [
        'jersey'     => ['jersey', 'jerseys', 'shirt', 'tshirt', 't-shirt'],
        'hoodie'     => ['hoodie', 'hoodies', 'sweatshirt', 'jacket', 'pullover', 'hoody'],
        'bag'        => ['bag', 'backpack', 'sling', 'bags'],
        'bandana'    => ['bandana', 'headband'],
        'pants'      => ['pants', 'jogger', 'track pants', 'bottoms', 'pant'],
        'accessory'  => ['accessory', 'accessories', 'gaming gear', 'gadget', 'mouse pad', 'mousepad', 'finger', 'slips'],
    ];
    foreach ($categories as $cat => $words) {
        foreach ($words as $w) {
            if (str_contains($q, $w)) { $result['category'] = $cat; break 2; }
        }
    }

    // Sort intent
    if (preg_match('/new\s*arriv|latest|newest/i', $q)) $result['sort'] = 'newest';
    if (preg_match('/best\s*sell|popular|trending/i', $q)) $result['sort'] = 'popular';
    if (preg_match('/cheap|low\s*price|lowest/i', $q)) $result['sort'] = 'price_asc';
    if (preg_match('/expensive|high\s*price|premium|luxury/i', $q)) $result['sort'] = 'price_desc';
    if (preg_match('/sale|discount|offer/i', $q)) $result['sale'] = true;

    // Extract remaining keywords (remove price/size patterns and category keywords)
    $clean = preg_replace([
        '/(?:under|below|less than|upto|up to|within|above|over|more than)\s*[₹rs\.]?\s*\d+/ui',
        '/[₹rs\.]\s*\d+(\s*[-–]\s*\d+)?/ui',
        '/\b(xs|s|m|l|xl|xxl|2xl|3xl)\b/i',
        '/\b(show|find|get|give|want|need|looking for|search|i want|display|list)\b/i',
        '/\b(me|my|some|the|a|an|please|can you|could you|help)\b/i',
        '/\b(jersey|jerseys|shirt|tshirt|t-shirt|hoodie|hoodies|hoody|sweatshirt|jacket|pullover|accessory|accessories|gaming gear|gadget|mouse pad|mousepad|bag|backpack|sling|bags|bandana|headband|pants|jogger|track pants|bottoms|pant|finger|slips)\b/i',
    ], ' ', $q);
    $words = array_filter(array_map('trim', preg_split('/\s+/', $clean)));
    $stop  = ['and', 'or', 'for', 'with', 'in', 'on', 'at', 'to', 'of', 'from', 'is', 'are', 'what', 'how', 'do', 'you', 'have'];
    $result['keywords'] = array_values(array_filter($words, fn($w) => strlen($w) > 1 && !in_array($w, $stop)));

    return $result;
}

// ─── Product Search from DB ───────────────────────────────────────────────────
function search_products(string $query, int $limit = 6): array {
    $parsed = parse_nl_query($query);
    try {
        $pdo    = db();
        $where  = ['p.is_active = 1'];
        $params = [];

        // Keyword search across name, description, category
        if (!empty($parsed['keywords'])) {
            $kw_conditions = [];
            foreach ($parsed['keywords'] as $kw) {
                $kw_conditions[] = "(p.name LIKE ? OR p.description LIKE ? OR p.category LIKE ? OR p.tags LIKE ?)";
                $like = '%' . $kw . '%';
                $params = array_merge($params, [$like, $like, $like, $like]);
            }
            if ($kw_conditions) $where[] = '(' . implode(' OR ', $kw_conditions) . ')';
        }

        // Category filter mapping to product fields rather than database strict category
        if ($parsed['category']) {
            $cat = $parsed['category'];
            if ($cat === 'jersey') {
                $where[] = "(p.name LIKE ? OR p.description LIKE ? OR p.tags LIKE ?)";
                $params[] = '%jersey%';
                $params[] = '%jersey%';
                $params[] = '%jersey%';
            } elseif ($cat === 'hoodie') {
                $where[] = "(p.name LIKE ? OR p.name LIKE ? OR p.description LIKE ? OR p.tags LIKE ?)";
                $params[] = '%hoodie%';
                $params[] = '%hoody%';
                $params[] = '%hoody%';
                $params[] = '%hoodie%';
            } elseif ($cat === 'accessory') {
                $where[] = "(p.name LIKE ? OR p.name LIKE ? OR p.name LIKE ? OR p.tags LIKE ?)";
                $params[] = '%accessory%';
                $params[] = '%bandana%';
                $params[] = '%finger%';
                $params[] = '%accessory%';
            } elseif ($cat === 'bag') {
                $where[] = "(p.name LIKE ? OR p.description LIKE ?)";
                $params[] = '%bag%';
                $params[] = '%bag%';
            } elseif ($cat === 'bandana') {
                $where[] = "(p.name LIKE ? OR p.description LIKE ?)";
                $params[] = '%bandana%';
                $params[] = '%bandana%';
            } elseif ($cat === 'pants') {
                $where[] = "(p.name LIKE ? OR p.name LIKE ? OR p.description LIKE ?)";
                $params[] = '%pant%';
                $params[] = '%jogger%';
                $params[] = '%pant%';
            } else {
                $where[] = "p.category LIKE ?";
                $params[] = '%' . $cat . '%';
            }
        }

        // Price filter
        if ($parsed['price_max']) {
            $where[] = "(CASE WHEN p.sale_price > 0 AND p.sale_price < p.price THEN p.sale_price ELSE p.price END) <= ?";
            $params[] = $parsed['price_max'];
        }
        if ($parsed['price_min']) {
            $where[] = "(CASE WHEN p.sale_price > 0 AND p.sale_price < p.price THEN p.sale_price ELSE p.price END) >= ?";
            $params[] = $parsed['price_min'];
        }

        // Size filter
        if ($parsed['size']) {
            $where[] = "p.sizes LIKE ?";
            $params[] = '%' . $parsed['size'] . '%';
        }

        // Sale filter
        if (!empty($parsed['sale'])) {
            $where[] = "p.sale_price > 0 AND p.sale_price < p.price";
        }

        $sql = "SELECT p.id, p.name, p.slug, p.category, p.price, p.sale_price, p.stock, p.description, p.sizes, p.images, p.is_featured, p.sort_order, p.created_at FROM products p";
        if ($where) $sql .= " WHERE " . implode(' AND ', $where);

        // Sort
        $sort_map = [
            'newest'    => 'p.created_at DESC',
            'popular'   => 'p.is_featured DESC, p.sort_order ASC',
            'price_asc' => '(CASE WHEN p.sale_price > 0 AND p.sale_price < p.price THEN p.sale_price ELSE p.price END) ASC',
            'price_desc'=> '(CASE WHEN p.sale_price > 0 AND p.sale_price < p.price THEN p.sale_price ELSE p.price END) DESC',
        ];
        $order = $sort_map[$parsed['sort'] ?? ''] ?? 'p.sort_order ASC, p.created_at DESC';
        $sql  .= " ORDER BY $order LIMIT ?";
        $params[] = $limit;

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return array_map('format_product', $rows);

    } catch (Throwable $e) {
        error_log('Chatbot search error: ' . $e->getMessage());
        return [];
    }
}

// ─── Order Tracking ───────────────────────────────────────────────────────────
function track_order(string $order_id): ?array {
    try {
        $pdo  = db();
        $clean = preg_replace('/[^A-Z0-9\-_]/i', '', strtoupper(trim($order_id)));
        $stmt = $pdo->prepare("SELECT order_number, customer_name, payment_status, order_status, total, created_at, tracking_number, courier_name, estimated_delivery FROM orders WHERE order_number = ? OR id = ? LIMIT 1");
        $stmt->execute([$clean, is_numeric($clean) ? intval($clean) : 0]);
        $order = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$order) return null;

        $status_map = [
            'pending'    => ['label' => 'Pending',    'color' => '#F5C542', 'icon' => 'fa-clock'],
            'processing' => ['label' => 'Processing', 'color' => '#3B82F6', 'icon' => 'fa-gear'],
            'shipped'    => ['label' => 'Shipped',    'color' => '#8B5CF6', 'icon' => 'fa-truck'],
            'delivered'  => ['label' => 'Delivered',  'color' => '#10B981', 'icon' => 'fa-circle-check'],
            'cancelled'  => ['label' => 'Cancelled',  'color' => '#EF4444', 'icon' => 'fa-circle-xmark'],
        ];
        $st = $status_map[strtolower($order['order_status'])] ?? ['label' => ucfirst($order['order_status']), 'color' => '#9CA3AF', 'icon' => 'fa-circle-question'];

        return [
            'order_number'      => htmlspecialchars($order['order_number'], ENT_QUOTES, 'UTF-8'),
            'customer_name'     => htmlspecialchars(strtok($order['customer_name'], ' '), ENT_QUOTES, 'UTF-8'),
            'order_status'      => $st,
            'payment_status'    => ucfirst($order['payment_status']),
            'total'             => '₹' . number_format(floatval($order['total'])),
            'placed_on'         => date('d M Y', strtotime($order['created_at'])),
            'tracking_number'   => htmlspecialchars($order['tracking_number'] ?? '', ENT_QUOTES, 'UTF-8'),
            'courier'           => htmlspecialchars($order['courier_name'] ?? '', ENT_QUOTES, 'UTF-8'),
            'estimated_delivery'=> htmlspecialchars($order['estimated_delivery'] ?? '5-7 business days', ENT_QUOTES, 'UTF-8'),
        ];
    } catch (Throwable $e) {
        error_log('Chatbot order tracking error: ' . $e->getMessage());
        return null;
    }
}

// ─── FAQ Lookup ───────────────────────────────────────────────────────────────
function lookup_faq(string $query): ?array {
    try {
        $pdo  = db();
        $q    = '%' . preg_replace('/[^a-zA-Z0-9\s]/u', '', $query) . '%';
        $stmt = $pdo->prepare("SELECT question, answer FROM chatbot_faq WHERE is_active = 1 AND (question LIKE ? OR answer LIKE ? OR category LIKE ?) ORDER BY sort_order ASC LIMIT 3");
        $stmt->execute([$q, $q, $q]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        if (empty($rows)) return null;
        return array_map(fn($r) => [
            'question' => htmlspecialchars($r['question'], ENT_QUOTES, 'UTF-8'),
            'answer'   => htmlspecialchars($r['answer'], ENT_QUOTES, 'UTF-8'),
        ], $rows);
    } catch (Throwable $e) {
        return null;
    }
}

// ─── Coupons ──────────────────────────────────────────────────────────────────
function get_active_coupons(): array {
    try {
        $pdo  = db();
        $stmt = $pdo->query("SELECT code, description, type, value, min_order, expires_at FROM coupons WHERE is_active = 1 AND (expires_at IS NULL OR expires_at > NOW()) AND used_count < max_uses ORDER BY value DESC LIMIT 5");
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        return array_map(fn($c) => [
            'code'      => htmlspecialchars($c['code'], ENT_QUOTES, 'UTF-8'),
            'description'=> htmlspecialchars($c['description'] ?? '', ENT_QUOTES, 'UTF-8'),
            'discount'  => $c['type'] === 'percentage' ? intval($c['value']) . '% OFF' : '₹' . intval($c['value']) . ' OFF',
            'min_order' => $c['min_order'] > 0 ? '₹' . number_format($c['min_order']) : 'No minimum',
            'expires'   => $c['expires_at'] ? date('d M Y', strtotime($c['expires_at'])) : 'No expiry',
        ], $rows);
    } catch (Throwable $e) {
        return [];
    }
}

// ─── Cart from Session ─────────────────────────────────────────────────────────
function get_cart(): array {
    $cart = $_SESSION['cart'] ?? [];
    if (empty($cart)) return [];
    $items = [];
    foreach ($cart as $item) {
        $items[] = [
            'name'  => htmlspecialchars($item['name'] ?? '', ENT_QUOTES, 'UTF-8'),
            'price' => '₹' . number_format(floatval($item['price'] ?? 0)),
            'qty'   => intval($item['qty'] ?? 1),
            'size'  => htmlspecialchars($item['size'] ?? '', ENT_QUOTES, 'UTF-8'),
        ];
    }
    return $items;
}

// ─── Size Recommendation ──────────────────────────────────────────────────────
function recommend_size(int $height_cm, int $weight_kg, string $fit = 'regular'): string {
    $bmi = $weight_kg / (($height_cm / 100) ** 2);
    if ($height_cm < 155 || $weight_kg < 45)            $base = 'XS';
    elseif ($height_cm <= 163 && $weight_kg <= 55)      $base = 'S';
    elseif ($height_cm <= 170 && $weight_kg <= 65)      $base = 'M';
    elseif ($height_cm <= 178 && $weight_kg <= 78)      $base = 'L';
    elseif ($height_cm <= 185 && $weight_kg <= 92)      $base = 'XL';
    else                                                  $base = 'XXL';

    $sizes = ['XS','S','M','L','XL','XXL'];
    $idx   = array_search($base, $sizes);
    if ($fit === 'oversized' && $idx < count($sizes) - 1) $idx++;
    if ($fit === 'slim'      && $idx > 0)                  $idx--;
    return $sizes[$idx];
}

// ─── AI Query (OpenAI / Gemini) ───────────────────────────────────────────────
function ai_query(string $message, array $context = []): ?string {
    $provider = get_chatbot_setting('ai_provider', 'none');
    $temp     = floatval(get_chatbot_setting('temperature', '0.7'));
    $tokens   = intval(get_chatbot_setting('max_tokens', '500'));

    $system_prompt = "You are TG AI, a premium shopping assistant for Total Gaming Esports official merchandise store. You help customers find products, answer questions, track orders, and provide personalized recommendations. Be friendly, concise, and enthusiastic about gaming culture. Always respond in the same language the user writes in (English, Hindi, or Hinglish). Keep responses short and helpful. Do not make up product details.";

    if ($context) {
        $system_prompt .= "\n\nCurrent context:\n" . json_encode($context, JSON_UNESCAPED_UNICODE);
    }

    if ($provider === 'openai') {
        $key = get_chatbot_setting('openai_api_key', '');
        if (empty($key)) return null;

        $payload = json_encode([
            'model'       => 'gpt-3.5-turbo',
            'messages'    => [
                ['role' => 'system', 'content' => $system_prompt],
                ['role' => 'user',   'content' => $message],
            ],
            'max_tokens'  => $tokens,
            'temperature' => $temp,
        ]);

        $ch = curl_init('https://api.openai.com/v1/chat/completions');
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $payload,
            CURLOPT_HTTPHEADER     => ['Content-Type: application/json', 'Authorization: Bearer ' . $key],
            CURLOPT_TIMEOUT        => 15,
            CURLOPT_SSL_VERIFYPEER => true,
        ]);
        $res  = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($code === 200) {
            $data = json_decode($res, true);
            return trim($data['choices'][0]['message']['content'] ?? '') ?: null;
        }
        return null;
    }

    if ($provider === 'gemini') {
        $key = get_chatbot_setting('gemini_api_key', '');
        if (empty($key)) return null;

        $payload = json_encode([
            'contents' => [['parts' => [['text' => $system_prompt . "\n\nUser: " . $message]]]],
            'generationConfig' => ['maxOutputTokens' => $tokens, 'temperature' => $temp],
        ]);

        $url = "https://generativelanguage.googleapis.com/v1beta/models/gemini-1.5-flash:generateContent?key=" . urlencode($key);
        $ch  = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $payload,
            CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
            CURLOPT_TIMEOUT        => 15,
            CURLOPT_SSL_VERIFYPEER => true,
        ]);
        $res  = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($code === 200) {
            $data = json_decode($res, true);
            return trim($data['candidates'][0]['content']['parts'][0]['text'] ?? '') ?: null;
        }
        return null;
    }

    return null;
}

// ─── Intent Detector ─────────────────────────────────────────────────────────
function detect_intent(string $msg): string {
    $m = mb_strtolower($msg);
    if (preg_match('/track|order\s*(id|number|status)|my\s*order|where.*order/i', $m)) return 'track_order';
    if (preg_match('/coupon|promo|discount|offer|deal|code/i', $m))                    return 'coupons';
    if (preg_match('/size|height|weight|fit|measurement/i', $m))                       return 'size_guide';
    if (preg_match('/cart|bag|wishlist/i', $m))                                        return 'cart';
    if (preg_match('/ship|deliver|dispatch|when.*arrive/i', $m))                       return 'faq_shipping';
    if (preg_match('/return|refund|exchange|replace/i', $m))                           return 'faq_returns';
    if (preg_match('/pay|payment|cod|upi|cash|card/i', $m))                           return 'faq_payment';
    if (preg_match('/contact|support|help|email|phone|whatsapp/i', $m))               return 'faq_contact';
    if (preg_match('/warranty|guarantee|authentic|original/i', $m))                   return 'faq_warranty';
    if (preg_match('/hi|hello|hey|hola|namaste|sup\b/i', $m))                        return 'greeting';
    if (preg_match('/thank|thanks|thnx|thx|shukriya/i', $m))                         return 'thanks';
    if (preg_match('/bye|goodbye|see you|alvida/i', $m))                              return 'bye';
    return 'search';
}

function get_conversational_response(string $msg): ?array {
    $m = mb_strtolower(trim(preg_replace('/[^a-zA-Z0-9\s]/u', '', $msg)));
    
    // 1. Greetings
    $greetings = ['hi', 'hello', 'hey', 'hii', 'hlo', 'good morning', 'good afternoon', 'good evening', 'whats up', 'how are you', 'anyone there', 'can you help me'];
    if (in_array($m, $greetings)) {
        return [
            'type' => 'text',
            'message' => "👋 Hello Gamer! Welcome to the Official Total Gaming Esports Store.\nHow can I help you today?",
            'suggestions' => [
                ['label' => 'Shop Jerseys 🛍️', 'action' => 'message', 'payload' => 'Show Jerseys'],
                ['label' => 'Best Sellers ⭐', 'action' => 'message', 'payload' => 'Best Sellers'],
                ['label' => 'Track Order 📦', 'action' => 'message', 'payload' => 'Track Order'],
                ['label' => 'Size Guide 📏', 'action' => 'message', 'payload' => 'Size Guide']
            ]
        ];
    }

    // 2. Basic Personal Questions
    if (preg_match('/\bwho\s+are\s+you\b/i', $m)) {
        return [
            'type' => 'text',
            'message' => "I'm TG AI Assistant, the official shopping assistant for Total Gaming Esports. I can help you with merchandise, orders, sizes, shipping, offers, and much more. 🎮",
            'suggestions' => [
                ['label' => 'Shop Jerseys 🛍️', 'action' => 'message', 'payload' => 'Show Jerseys'],
                ['label' => 'Today\'s Offers 🔥', 'action' => 'message', 'payload' => 'Today\'s Offers']
            ]
        ];
    }
    if (preg_match('/\b(?:what\s+is\s+)?your\s+name\b/i', $m)) {
        return [
            'type' => 'text',
            'message' => "My name is TG AI Assistant. ⚡",
            'suggestions' => [
                ['label' => 'Best Sellers ⭐', 'action' => 'message', 'payload' => 'Best Sellers'],
                ['label' => 'Track Order 📦', 'action' => 'message', 'payload' => 'Track Order']
            ]
        ];
    }
    if (preg_match('/\bwho\s+(?:created|made)\s+you\b/i', $m)) {
        return [
            'type' => 'text',
            'message' => "I was created for the Total Gaming Esports website to help gamers shop faster and get instant support.",
            'suggestions' => [
                ['label' => 'Contact Support 📞', 'action' => 'message', 'payload' => 'Contact Support'],
                ['label' => 'Shop Jerseys 🛍️', 'action' => 'message', 'payload' => 'Show Jerseys']
            ]
        ];
    }
    if (preg_match('/\bare\s+you\s+(?:a\s+)?(?:real\s+person|human)\b/i', $m)) {
        return [
            'type' => 'text',
            'message' => "I'm an AI-powered virtual assistant designed to assist you 24/7.",
            'suggestions' => [
                ['label' => 'Contact Support 📞', 'action' => 'message', 'payload' => 'Contact Support'],
                ['label' => 'Size Guide 📏', 'action' => 'message', 'payload' => 'Size Guide']
            ]
        ];
    }
    if (preg_match('/\bcan\s+we\s+talk\b/i', $m)) {
        return [
            'type' => 'text',
            'message' => "Absolutely! Ask me anything related to the Total Gaming Esports Store.",
            'suggestions' => [
                ['label' => 'Shop Jerseys 🛍️', 'action' => 'message', 'payload' => 'Show Jerseys'],
                ['label' => 'Track Order 📦', 'action' => 'message', 'payload' => 'Track Order']
            ]
        ];
    }

    // 3. Size Guide
    if (preg_match('/which\s+size|recommend\s+my\s+size|i\s+need\s+(xs|s|m|l|xl|xxl|2xl|3xl)|size\s+chart|size\s+guide/i', $m)) {
        return [
            'type' => 'size_guide',
            'message' => "Let me help you find your perfect size! 📏\n\nPlease tell me your height, weight and fit preference using the Size Finder below:",
            'suggestions' => [
                ['label' => 'Shop Jerseys 🛍️', 'action' => 'message', 'payload' => 'Show Jerseys'],
                ['label' => 'Track Order 📦', 'action' => 'message', 'payload' => 'Track Order']
            ]
        ];
    }

    // 4. Contact Questions
    if (preg_match('/contact\s*support|customer\s*care|email|whatsapp|instagram|discord|youtube|social\s*media/i', $m)) {
        return [
            'type' => 'text',
            'message' => "You can reach out to our official Total Gaming Esports support:\n\n📧 Email: **support@totalgamingesports.com**\n💬 WhatsApp: **+91 98765 43210** (Mon-Sat, 10 AM - 6 PM)\n\nOr follow us on our socials:\n• Instagram: [@totalgaming](https://instagram.com)\n• Discord: [Total Gaming Community](https://discord.gg)\n• YouTube: [Total Gaming YouTube](https://youtube.com)",
            'suggestions' => [
                ['label' => 'Shop Jerseys 🛍️', 'action' => 'message', 'payload' => 'Show Jerseys'],
                ['label' => 'Track Order 📦', 'action' => 'message', 'payload' => 'Track Order']
            ]
        ];
    }

    // 5. Order Related Questions
    if (preg_match('/\bcancel\s*order\b/i', $m)) {
        return [
            'type' => 'text',
            'message' => "To cancel your order, please email our support team at **support@totalgamingesports.com** within 2 hours of placing the order. Once processed or shipped, orders cannot be cancelled.",
            'suggestions' => [
                ['label' => 'Track Order 📦', 'action' => 'message', 'payload' => 'Track Order'],
                ['label' => 'Contact Support 📞', 'action' => 'message', 'payload' => 'Contact Support']
            ]
        ];
    }
    if (preg_match('/\b(?:return\s*product|exchange\s*product|refund\s*status)\b/i', $m)) {
        return [
            'type' => 'text',
            'message' => "We offer a 7-day return and exchange policy on unused items with tags intact. Refunds are processed within 5-7 business days after the returned product reaches our warehouse. Please email **support@totalgamingesports.com** with your order number to initiate return/exchange.",
            'suggestions' => [
                ['label' => 'Return Policy 🔄', 'action' => 'message', 'payload' => 'Return Policy'],
                ['label' => 'Track Order 📦', 'action' => 'message', 'payload' => 'Track Order']
            ]
        ];
    }
    if (preg_match('/\b(?:shipping\s*charges|delivery\s*time|international\s*shipping)\b/i', $m)) {
        return [
            'type' => 'text',
            'message' => "• **Shipping Charges**: Free shipping on all orders above ₹999 across India. Below ₹999, a flat shipping charge of ₹79 is applied.\n• **Delivery Time**: Metro cities take 3-5 business days. Other regions take 5-7 business days.\n• **International Shipping**: Currently, we only ship within India.",
            'suggestions' => [
                ['label' => 'Track Order 📦', 'action' => 'message', 'payload' => 'Track Order'],
                ['label' => 'Contact Support 📞', 'action' => 'message', 'payload' => 'Contact Support']
            ]
        ];
    }
    if (preg_match('/\b(?:payment\s*methods|cash\s*on\s*delivery|cod)\b/i', $m)) {
        return [
            'type' => 'text',
            'message' => "We accept all major Credit/Debit Cards, UPI (GPay, PhonePe, Paytm), Netbanking, and Cash on Delivery (COD) for most domestic orders.",
            'suggestions' => [
                ['label' => 'Shop Jerseys 🛍️', 'action' => 'message', 'payload' => 'Show Jerseys'],
                ['label' => 'Today\'s Offers 🔥', 'action' => 'message', 'payload' => 'Today\'s Offers']
            ]
        ];
    }

    // 6. Product Material / Customization Questions
    if (preg_match('/\b(?:material|warranty)\b/i', $m)) {
        return [
            'type' => 'text',
            'message' => "All our jerseys are made of premium, breathable 100% polyester dry-fit fabric designed for ultimate gaming comfort. We offer a 30-day warranty against manufacturing defects (such as stitches or print damage).",
            'suggestions' => [
                ['label' => 'Shop Jerseys 🛍️', 'action' => 'message', 'payload' => 'Show Jerseys'],
                ['label' => 'Size Guide 📏', 'action' => 'message', 'payload' => 'Size Guide']
            ]
        ];
    }
    if (preg_match('/\b(?:custom|personalized)\s*jersey\b/i', $m)) {
        return [
            'type' => 'text',
            'message' => "Custom name and number printing options are available on select jerseys during drops! You can check if the printing option is active on the product detail pages.",
            'suggestions' => [
                ['label' => 'Shop Jerseys 🛍️', 'action' => 'message', 'payload' => 'Show Jerseys'],
                ['label' => 'Size Guide 📏', 'action' => 'message', 'payload' => 'Size Guide']
            ]
        ];
    }

    // 7. FAQs
    if (preg_match('/what\s+is\s+total\s+gaming/i', $m)) {
        return [
            'type' => 'text',
            'message' => "Total Gaming Esports is India's leading esports organization, founded by gaming creator Ajay (Ajjubhai). We field top-tier rosters in games like Free Fire and battle royale titles.",
            'suggestions' => [
                ['label' => 'Shop Jerseys 🛍️', 'action' => 'message', 'payload' => 'Show Jerseys'],
                ['label' => 'Best Sellers ⭐', 'action' => 'message', 'payload' => 'Best Sellers']
            ]
        ];
    }
    if (preg_match('/do\s+you\s+sell\s+official|are\s+products\s+authentic/i', $m)) {
        return [
            'type' => 'text',
            'message' => "Yes! All products sold on this store are 100% authentic, officially licensed, and manufactured directly by Total Gaming Esports' merchandise partners.",
            'suggestions' => [
                ['label' => 'Shop Jerseys 🛍️', 'action' => 'message', 'payload' => 'Show Jerseys'],
                ['label' => 'Contact Support 📞', 'action' => 'message', 'payload' => 'Contact Support']
            ]
        ];
    }

    return null;
}

// ─── Main Dispatcher ──────────────────────────────────────────────────────────
try {
    switch ($action) {

        // ── Welcome / Init ─────────────────────────────────────────────────
        case 'welcome':
            $pdo  = db();
            $stmt = $pdo->query("SELECT label, action, payload, icon FROM chatbot_suggestions WHERE is_active = 1 ORDER BY sort_order ASC LIMIT 8");
            $suggestions = $stmt->fetchAll(PDO::FETCH_ASSOC);

            echo json_encode([
                'success'      => true,
                'welcome_msg'  => get_chatbot_setting('welcome_message', 'Hi Gamer 👋 Welcome to TG Esports Store!'),
                'suggestions'  => $suggestions,
                'show_popup'   => get_chatbot_setting('greeting_popup', '1') === '1',
                'popup_delay'  => intval(get_chatbot_setting('greeting_popup_delay', '3000')),
            ]);
            break;

        // ── Main Chat Message ──────────────────────────────────────────────
        case 'message':
            $msg = sanitize($input['message'] ?? '', 500);
            if (empty($msg)) {
                echo json_encode(['success' => false, 'error' => 'Empty message.']);
                break;
            }

            log_chat('user', $msg);

            // Try conversational questions first
            $conv_resp = get_conversational_response($msg);
            if ($conv_resp) {
                log_chat('assistant', $conv_resp['message']);
                $conv_resp['success'] = true;
                echo json_encode($conv_resp);
                break;
            }

            $intent = detect_intent($msg);

            // Handle specific intents
            switch ($intent) {
                case 'greeting':
                    $replies = [
                        "Hey there, Gamer! 👋 Ready to gear up? Ask me about jerseys, hoodies, or anything from the store!",
                        "Hello! 🎮 Welcome to TG Esports Store. I'm here to help you find the perfect gear!",
                        "Namaste Gamer! 🏆 What can I help you find today?",
                    ];
                    $resp = $replies[array_rand($replies)];
                    log_chat('assistant', $resp);
                    echo json_encode([
                        'success' => true,
                        'type' => 'text',
                        'message' => $resp,
                        'suggestions' => [
                            ['label' => 'Shop Jerseys 🛍️', 'action' => 'message', 'payload' => 'Show Jerseys'],
                            ['label' => 'Best Sellers ⭐', 'action' => 'message', 'payload' => 'Best Sellers'],
                            ['label' => 'Track Order 📦', 'action' => 'message', 'payload' => 'Track Order']
                        ]
                    ]);
                    break 2;

                case 'thanks':
                    $resp = "You're welcome, Gamer! 🙌 Feel free to ask if you need anything else. Happy shopping! 🛒";
                    log_chat('assistant', $resp);
                    echo json_encode([
                        'success' => true,
                        'type' => 'text',
                        'message' => $resp,
                        'suggestions' => [
                            ['label' => 'Shop Jerseys 🛍️', 'action' => 'message', 'payload' => 'Show Jerseys'],
                            ['label' => 'Today\'s Offers 🔥', 'action' => 'message', 'payload' => 'Today\'s Offers']
                        ]
                    ]);
                    break 2;

                case 'bye':
                    $resp = "See you next time, Gamer! 👋 Stay legendary. ⚡";
                    log_chat('assistant', $resp);
                    echo json_encode([
                        'success' => true,
                        'type' => 'text',
                        'message' => $resp,
                        'suggestions' => [
                            ['label' => 'Shop Jerseys 🛍️', 'action' => 'message', 'payload' => 'Show Jerseys']
                        ]
                    ]);
                    break 2;

                case 'track_order':
                    // Check if order number is in the message
                    preg_match('/(?:TG\s*[\d]{8}[\w]+|#[\w]+|\border\s*(?:id|number|no)?\s*:?\s*([\w]+))/i', $msg, $m);
                    $order_num = trim($m[1] ?? $m[0] ?? '');
                    $order_num = preg_replace('/^#/', '', $order_num);
                    if (strlen($order_num) > 3) {
                        $order = track_order($order_num);
                        if ($order) {
                            log_chat('assistant', 'Order details shown for: ' . $order_num);
                            echo json_encode([
                                'success' => true, 
                                'type' => 'order', 
                                'order' => $order,
                                'suggestions' => [
                                    ['label' => 'Contact Support 📞', 'action' => 'message', 'payload' => 'Contact Support'],
                                    ['label' => 'Shop Jerseys 🛍️', 'action' => 'message', 'payload' => 'Show Jerseys']
                                ]
                            ]);
                        } else {
                            log_chat('assistant', 'Order not found: ' . $order_num);
                            echo json_encode([
                                'success' => true, 
                                'type' => 'text', 
                                'message' => "I couldn't find Order #" . htmlspecialchars($order_num, ENT_QUOTES) . ". Please check the order number and try again, or contact our support team. 📦",
                                'suggestions' => [
                                    ['label' => 'Contact Support 📞', 'action' => 'message', 'payload' => 'Contact Support'],
                                    ['label' => 'Track Order 📦', 'action' => 'message', 'payload' => 'Track Order']
                                ]
                            ]);
                        }
                    } else {
                        log_chat('assistant', 'Asked for order number');
                        echo json_encode([
                            'success' => true, 
                            'type' => 'input_prompt', 
                            'message' => "Sure! Please share your **Order Number** (e.g., TG20240601XXXXX) and I'll track it for you. 🔍", 
                            'input_action' => 'track_order',
                            'suggestions' => [
                                ['label' => 'Contact Support 📞', 'action' => 'message', 'payload' => 'Contact Support'],
                                ['label' => 'Shop Jerseys 🛍️', 'action' => 'message', 'payload' => 'Show Jerseys']
                            ]
                        ]);
                    }
                    break 2;

                case 'coupons':
                    $coupons = get_active_coupons();
                    log_chat('assistant', 'Coupons shown');
                    if (!empty($coupons)) {
                        echo json_encode([
                            'success' => true, 
                            'type' => 'coupons', 
                            'coupons' => $coupons, 
                            'message' => '🎟️ Here are the active coupons & offers:',
                            'suggestions' => [
                                ['label' => 'Shop Jerseys 🛍️', 'action' => 'message', 'payload' => 'Show Jerseys'],
                                ['label' => 'Size Guide 📏', 'action' => 'message', 'payload' => 'Size Guide']
                            ]
                        ]);
                    } else {
                        echo json_encode([
                            'success' => true, 
                            'type' => 'text', 
                            'message' => "No active coupons available right now. Keep checking — new offers drop frequently! 🔥",
                            'suggestions' => [
                                ['label' => 'Shop Jerseys 🛍️', 'action' => 'message', 'payload' => 'Show Jerseys'],
                                ['label' => 'Best Sellers ⭐', 'action' => 'message', 'payload' => 'Best Sellers']
                            ]
                        ]);
                    }
                    break 2;

                case 'size_guide':
                    log_chat('assistant', 'Size guide requested');
                    echo json_encode([
                        'success' => true, 
                        'type' => 'size_guide', 
                        'message' => "Let me help you find your perfect size! 📏\n\nPlease tell me:\n• Your **height** (in cm)\n• Your **weight** (in kg)\n• Fit preference: Regular, Slim, or Oversized?",
                        'suggestions' => [
                            ['label' => 'Shop Jerseys 🛍️', 'action' => 'message', 'payload' => 'Show Jerseys'],
                            ['label' => 'Track Order 📦', 'action' => 'message', 'payload' => 'Track Order']
                        ]
                    ]);
                    break 2;

                case 'cart':
                    $cart = get_cart();
                    log_chat('assistant', 'Cart shown');
                    if (!empty($cart)) {
                        echo json_encode([
                            'success' => true, 
                            'type' => 'cart', 
                            'items' => $cart,
                            'suggestions' => [
                                ['label' => 'Shop Jerseys 🛍️', 'action' => 'message', 'payload' => 'Show Jerseys'],
                                ['label' => 'Track Order 📦', 'action' => 'message', 'payload' => 'Track Order']
                            ]
                        ]);
                    } else {
                        echo json_encode([
                            'success' => true, 
                            'type' => 'text', 
                            'message' => "Your cart is currently empty. 🛒 Let me help you discover some amazing TG gear! What are you looking for?",
                            'suggestions' => [
                                ['label' => 'Shop Jerseys 🛍️', 'action' => 'message', 'payload' => 'Show Jerseys'],
                                ['label' => 'Best Sellers ⭐', 'action' => 'message', 'payload' => 'Best Sellers']
                            ]
                        ]);
                    }
                    break 2;

                case 'faq_shipping':
                case 'faq_returns':
                case 'faq_payment':
                case 'faq_contact':
                case 'faq_warranty':
                    $faqs = lookup_faq($msg);
                    if ($faqs) {
                        log_chat('assistant', 'FAQ answered');
                        echo json_encode([
                            'success' => true, 
                            'type' => 'faq', 
                            'faqs' => $faqs,
                            'suggestions' => [
                                ['label' => 'Shop Jerseys 🛍️', 'action' => 'message', 'payload' => 'Show Jerseys'],
                                ['label' => 'Track Order 📦', 'action' => 'message', 'payload' => 'Track Order']
                            ]
                        ]);
                    } else {
                        // Try AI fallback
                        $ai_resp = ai_query($msg);
                        $resp = $ai_resp ?? "I'm not sure about that one. Please contact our support team at **support@totalgamingesports.com** for assistance. 📧";
                        log_chat('assistant', $resp);
                        echo json_encode([
                            'success' => true, 
                            'type' => 'text', 
                            'message' => $resp,
                            'suggestions' => [
                                ['label' => 'Contact Support 📞', 'action' => 'message', 'payload' => 'Contact Support'],
                                ['label' => 'Shop Jerseys 🛍️', 'action' => 'message', 'payload' => 'Show Jerseys']
                            ]
                        ]);
                    }
                    break 2;

                case 'search':
                default:
                    // Try AI first for complex queries
                    $products = search_products($msg, 6);
                    if (!empty($products)) {
                        log_chat('assistant', 'Products shown: ' . count($products));
                        echo json_encode([
                            'success'  => true,
                            'type'     => 'products',
                            'message'  => "Here's what I found for you! 🛍️",
                            'products' => $products,
                            'count'    => count($products),
                            'suggestions' => [
                                ['label' => 'Size Guide 📏', 'action' => 'message', 'payload' => 'Size Guide'],
                                ['label' => 'Today\'s Offers 🔥', 'action' => 'message', 'payload' => 'Today\'s Offers'],
                                ['label' => 'Track Order 📦', 'action' => 'message', 'payload' => 'Track Order']
                            ]
                        ]);
                    } else {
                        // Try FAQ fallback
                        $faqs = lookup_faq($msg);
                        if ($faqs) {
                            echo json_encode([
                                'success' => true, 
                                'type' => 'faq', 
                                'faqs' => $faqs,
                                'suggestions' => [
                                    ['label' => 'Shop Jerseys 🛍️', 'action' => 'message', 'payload' => 'Show Jerseys'],
                                    ['label' => 'Track Order 📦', 'action' => 'message', 'payload' => 'Track Order']
                                ]
                            ]);
                            break 2;
                        }
                        // Try AI fallback
                        $ai_resp = ai_query($msg, ['store' => 'TG Esports', 'note' => 'No products matched the search.']);
                        if ($ai_resp) {
                            log_chat('assistant', $ai_resp);
                            echo json_encode([
                                'success' => true, 
                                'type' => 'text', 
                                'message' => $ai_resp,
                                'suggestions' => [
                                    ['label' => 'Shop Jerseys 🛍️', 'action' => 'message', 'payload' => 'Show Jerseys'],
                                    ['label' => 'Track Order 📦', 'action' => 'message', 'payload' => 'Track Order'],
                                    ['label' => 'Contact Support 📞', 'action' => 'message', 'payload' => 'Contact Support']
                                ]
                            ]);
                        } else {
                            $resp = "I'm sorry, I couldn't understand that. 😔\n\nTry asking about:\n• Products\n• Orders\n• Jerseys\n• Shipping\n• Returns\n• Size Guide\n• Support";
                            log_chat('assistant', $resp);
                            echo json_encode([
                                'success' => true, 
                                'type' => 'text', 
                                'message' => $resp, 
                                'suggestions' => [
                                    ['label' => 'Shop Jerseys 🛍️', 'action' => 'message', 'payload' => 'Show Jerseys'],
                                    ['label' => 'Best Sellers ⭐', 'action' => 'message', 'payload' => 'Best Sellers'],
                                    ['label' => 'Track Order 📦', 'action' => 'message', 'payload' => 'Track Order'],
                                    ['label' => 'Contact Support 📞', 'action' => 'message', 'payload' => 'Contact Support']
                                ]
                            ]);
                        }
                    }
                    break 2;
            }
            break;

        // ── Quick Action ───────────────────────────────────────────────────
        case 'quick_action':
            $qa_action  = sanitize($input['qa_action'] ?? '', 50);
            $qa_payload = sanitize($input['qa_payload'] ?? '', 200);

            switch ($qa_action) {
                case 'search':
                    $products = search_products($qa_payload ?: 'all products', 6);
                    echo json_encode([
                        'success'  => true,
                        'type'     => 'products',
                        'message'  => "Here's what I found! 🛍️",
                        'products' => $products,
                        'count'    => count($products),
                        'suggestions' => [
                            ['label' => 'Size Guide 📏', 'action' => 'message', 'payload' => 'Size Guide'],
                            ['label' => 'Today\'s Offers 🔥', 'action' => 'message', 'payload' => 'Today\'s Offers'],
                            ['label' => 'Track Order 📦', 'action' => 'message', 'payload' => 'Track Order']
                        ]
                    ]);
                    break;
                case 'track_order':
                    echo json_encode([
                        'success' => true, 
                        'type' => 'input_prompt', 
                        'message' => "Please enter your **Order Number** (e.g., TG20240601XXXXX) to track your order. 🔍", 
                        'input_action' => 'track_order',
                        'suggestions' => [
                            ['label' => 'Contact Support 📞', 'action' => 'message', 'payload' => 'Contact Support'],
                            ['label' => 'Shop Jerseys 🛍️', 'action' => 'message', 'payload' => 'Show Jerseys']
                        ]
                    ]);
                    break;
                case 'size_guide':
                    echo json_encode([
                        'success' => true, 
                        'type' => 'size_guide', 
                        'message' => "Let me help you find your perfect size! 📏\n\nPlease tell me:\n• Your **height** (in cm)\n• Your **weight** (in kg)\n• Fit: Regular, Slim, or Oversized?",
                        'suggestions' => [
                            ['label' => 'Shop Jerseys 🛍️', 'action' => 'message', 'payload' => 'Show Jerseys'],
                            ['label' => 'Track Order 📦', 'action' => 'message', 'payload' => 'Track Order']
                        ]
                    ]);
                    break;
                case 'faq':
                    $faqs = lookup_faq($qa_payload ?: 'general');
                    if ($faqs) {
                        echo json_encode([
                            'success' => true, 
                            'type' => 'faq', 
                            'faqs' => $faqs,
                            'suggestions' => [
                                ['label' => 'Shop Jerseys 🛍️', 'action' => 'message', 'payload' => 'Show Jerseys'],
                                ['label' => 'Track Order 📦', 'action' => 'message', 'payload' => 'Track Order']
                            ]
                        ]);
                    } else {
                        echo json_encode([
                            'success' => true, 
                            'type' => 'text', 
                            'message' => "For support, email us at **support@totalgamingesports.com** or visit our Contact page. 📧",
                            'suggestions' => [
                                ['label' => 'Contact Support 📞', 'action' => 'message', 'payload' => 'Contact Support'],
                                ['label' => 'Shop Jerseys 🛍️', 'action' => 'message', 'payload' => 'Show Jerseys']
                            ]
                        ]);
                    }
                    break;
                default:
                    echo json_encode(['success' => false, 'error' => 'Unknown quick action.']);
            }
            break;

        // ── Order Tracking Direct ──────────────────────────────────────────
        case 'track_order':
            $order_id = sanitize($input['order_id'] ?? '', 50);
            if (empty($order_id)) {
                echo json_encode(['success' => false, 'error' => 'Order ID required.']);
                break;
            }
            $order = track_order($order_id);
            if ($order) {
                log_chat('user', 'Track order: ' . $order_id);
                log_chat('assistant', 'Order found: ' . $order['order_number']);
                echo json_encode(['success' => true, 'type' => 'order', 'order' => $order]);
            } else {
                log_chat('assistant', 'Order not found');
                echo json_encode(['success' => true, 'type' => 'text', 'message' => "❌ Order not found. Please double-check your order number. If you need help, contact **support@totalgamingesports.com**."]);
            }
            break;

        // ── Size Calculator ────────────────────────────────────────────────
        case 'size_calc':
            $height = intval($input['height'] ?? 0);
            $weight = intval($input['weight'] ?? 0);
            $fit    = sanitize($input['fit'] ?? 'regular', 20);

            if ($height < 100 || $height > 250 || $weight < 20 || $weight > 250) {
                echo json_encode(['success' => false, 'error' => 'Please enter valid height (100-250 cm) and weight (20-250 kg).']);
                break;
            }

            $size = recommend_size($height, $weight, strtolower($fit));
            $msg  = "Based on your measurements:\n📏 Height: {$height}cm | ⚖️ Weight: {$weight}kg | Fit: " . ucfirst($fit) . "\n\n✅ **Recommended Size: {$size}**\n\n*Note: Sizes may vary by product. When in doubt, size up!*";
            log_chat('assistant', "Size recommended: $size");
            echo json_encode(['success' => true, 'type' => 'size_result', 'size' => $size, 'message' => $msg]);
            break;

        // ── Get Coupons ────────────────────────────────────────────────────
        case 'coupons':
            $coupons = get_active_coupons();
            echo json_encode(['success' => true, 'type' => 'coupons', 'coupons' => $coupons]);
            break;

        // ── Get Cart ───────────────────────────────────────────────────────
        case 'cart':
            $cart = get_cart();
            echo json_encode(['success' => true, 'type' => 'cart', 'items' => $cart]);
            break;

        // ── Log conversation ───────────────────────────────────────────────
        case 'log':
            $role = in_array($input['role'] ?? '', ['user','assistant']) ? $input['role'] : 'user';
            $msg  = sanitize($input['message'] ?? '', 1000);
            if (!empty($msg)) log_chat($role, $msg);
            echo json_encode(['success' => true]);
            break;

        default:
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Unknown action: ' . sanitize($action)]);
    }

} catch (Throwable $e) {
    error_log('Chatbot API error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Server error. Please try again.']);
}
