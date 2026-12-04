<?php
// api/cart.php – Server-side cart session handler (backup/sync)

header('Content-Type: application/json');
session_start();

$input  = json_decode(file_get_contents('php://input'), true) ?: $_POST;
$action = $input['action'] ?? $_GET['action'] ?? 'get';

switch ($action) {
    case 'get':
        echo json_encode(['success' => true, 'cart' => $_SESSION['cart'] ?? []]);
        break;

    case 'add':
        $item = [
            'key'   => ($input['id'] ?? '') . '-' . ($input['size'] ?? 'default'),
            'id'    => $input['id'] ?? '',
            'name'  => htmlspecialchars($input['name'] ?? ''),
            'price' => floatval($input['price'] ?? 0),
            'size'  => $input['size'] ?? '',
            'image' => $input['image'] ?? '',
            'qty'   => intval($input['qty'] ?? 1),
        ];

        if (empty($item['id']) || $item['price'] <= 0) {
            echo json_encode(['success' => false, 'message' => 'Invalid item']);
            break;
        }

        if (!isset($_SESSION['cart'])) $_SESSION['cart'] = [];

        $found = false;
        foreach ($_SESSION['cart'] as &$c) {
            if ($c['key'] === $item['key']) {
                $c['qty'] = min($c['qty'] + $item['qty'], 10);
                $found = true;
                break;
            }
        }
        if (!$found) $_SESSION['cart'][] = $item;

        echo json_encode(['success' => true, 'cart' => $_SESSION['cart'], 'count' => array_sum(array_column($_SESSION['cart'], 'qty'))]);
        break;

    case 'remove':
        $key = $input['key'] ?? '';
        $_SESSION['cart'] = array_values(array_filter($_SESSION['cart'] ?? [], fn($i) => $i['key'] !== $key));
        echo json_encode(['success' => true, 'cart' => $_SESSION['cart']]);
        break;

    case 'clear':
        $_SESSION['cart'] = [];
        echo json_encode(['success' => true]);
        break;

    case 'coupon':
        require_once __DIR__ . '/../config/database.php';
        $code     = strtoupper(trim($input['code'] ?? ''));
        $subtotal = floatval($input['subtotal'] ?? 0);

        try {
            $pdo  = db();
            $stmt = $pdo->prepare("SELECT * FROM coupons WHERE code = ? AND is_active = 1 AND (expires_at IS NULL OR expires_at > NOW()) AND used_count < max_uses");
            $stmt->execute([$code]);
            $coupon = $stmt->fetch();

            if (!$coupon || $subtotal < $coupon['min_order']) {
                echo json_encode(['success' => false, 'message' => !$coupon ? 'Invalid coupon.' : "Min order ₹{$coupon['min_order']} required."]);
                break;
            }

            $discount = $coupon['type'] === 'percentage'
                ? round($subtotal * $coupon['value'] / 100, 2)
                : floatval($coupon['value']);
            $discount = min($discount, $subtotal);

            echo json_encode(['success' => true, 'discount' => $discount, 'message' => "Saved ₹{$discount}!"]);
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => 'Error validating coupon.']);
        }
        break;

    default:
        echo json_encode(['success' => false, 'message' => 'Unknown action']);
}
