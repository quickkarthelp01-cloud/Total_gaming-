<?php
// api/order.php – Order Creation (Strictly post-payment) & Verification

header('Content-Type: application/json');

$raw_input = file_get_contents('php://input');
if (empty($raw_input) && php_sapi_name() === 'cli') {
    $raw_input = file_get_contents('php://stdin');
}
$input  = json_decode($raw_input, true) ?: $_POST;

if (!empty($input['session_id'])) {
    session_id($input['session_id']);
}

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/razorpay.php';

$action = $input['action'] ?? 'create';

// ─── ACTION: CREATE PENDING ORDER (INITIALIZATION) ──────────────────────────
if ($action === 'create') {
    $client_items = $input['items'] ?? [];
    $name         = trim($input['name'] ?? '');
    $email        = trim($input['email'] ?? '');
    $phone        = trim($input['phone'] ?? '');
    $address      = $input['address'] ?? [];
    $coupon_code  = strtoupper(trim($input['coupon_code'] ?? ''));

    if (empty($client_items)) {
        echo json_encode(['success' => false, 'message' => 'Your cart is empty.']);
        exit;
    }

    $errors = [];
    if (empty($name) || strlen($name) < 2) {
        $errors[] = 'Full Name is required and must be at least 2 characters.';
    }
    if (!preg_match('/^[6-9]\d{9}$/', $phone)) {
        $errors[] = 'Phone number must be a valid 10-digit mobile number.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }
    
    $line1 = trim($address['line1'] ?? '');
    $city = trim($address['city'] ?? '');
    $state = trim($address['state'] ?? '');
    $pincode = trim($address['pincode'] ?? '');

    if (empty($line1) || strlen($line1) < 5) {
        $errors[] = 'Street Address is required and must be at least 5 characters.';
    }
    if (empty($city)) {
        $errors[] = 'City is required.';
    }
    if (empty($state)) {
        $errors[] = 'State is required.';
    }
    if (!preg_match('/^\d{6}$/', $pincode)) {
        $errors[] = 'Pincode must be a valid 6-digit pincode.';
    }

    if (!empty($errors)) {
        echo json_encode(['success' => false, 'message' => implode(' ', $errors)]);
        exit;
    }

    try {
        $pdo = db();
        
        // Dynamic Server-Side Re-validation of Cart Items and Prices (to prevent tampering)
        $subtotal = 0;
        $items_data = [];
        foreach ($client_items as $item) {
            $pid = intval($item['id']);
            $stmt = $pdo->prepare("SELECT id, name, price, sale_price, stock, images FROM products WHERE id = ? AND is_active = 1");
            $stmt->execute([$pid]);
            $prod = $stmt->fetch();
            
            if (!$prod) {
                echo json_encode(['success' => false, 'message' => 'One of the items in your cart is no longer available.']);
                exit;
            }

            $price = (!empty($prod['sale_price']) && $prod['sale_price'] < $prod['price']) ? floatval($prod['sale_price']) : floatval($prod['price']);
            $qty = intval($item['qty'] ?? 1);
            if ($qty < 1) $qty = 1;
            if ($qty > 10) $qty = 10;

            $subtotal += $price * $qty;
            $product_images = explode(',', $prod['images'] ?? '');
            $main_img = !empty($product_images[0]) ? trim($product_images[0]) : '';

            $items_data[] = [
                'id' => $prod['id'],
                'name' => $prod['name'],
                'price' => $price,
                'qty' => $qty,
                'size' => $item['size'] ?? '',
                'image' => $main_img
            ];
        }

        // Validate Coupon
        $discount = 0;
        if (!empty($coupon_code)) {
            $stmt = $pdo->prepare("SELECT * FROM coupons WHERE code = ? AND is_active = 1 AND (expires_at IS NULL OR expires_at > NOW()) AND used_count < max_uses");
            $stmt->execute([$coupon_code]);
            $coupon = $stmt->fetch();
            if ($coupon && $subtotal >= $coupon['min_order']) {
                $discount = $coupon['type'] === 'percentage'
                    ? round($subtotal * $coupon['value'] / 100, 2)
                    : floatval($coupon['value']);
                $discount = min($discount, $subtotal);
            }
        }

        // Shipping Calculation
        $shipping = $subtotal >= 999 ? 0 : 99;
        $total    = max($subtotal - $discount + $shipping, 0);
        $amount_paise = intval($total * 100);

        if ($amount_paise <= 0) {
            echo json_encode(['success' => false, 'message' => 'Invalid checkout amount.']);
            exit;
        }

        if (!defined('RZP_IS_ENABLED') || !RZP_IS_ENABLED || empty(RZP_KEY_ID) || empty(RZP_KEY_SECRET)) {
            echo json_encode(['success' => false, 'message' => 'Payment Gateway Not Configured']);
            exit;
        }

        $orderNumber = 'TG' . date('Ymd') . strtoupper(substr(uniqid(), -6));
        $is_mock_mode = (defined('RZP_KEY_ID') && RZP_KEY_ID === 'rzp_test_mockkey123');

        if ($is_mock_mode) {
            $rzpOrderId = 'order_mock_' . uniqid();
        } else {
            // Create Razorpay Order
            $rzpData = [
                'amount'          => $amount_paise,
                'currency'        => RZP_CURRENCY,
                'receipt'         => $orderNumber,
                'payment_capture' => 1
            ];

            $ch = curl_init('https://api.razorpay.com/v1/orders');
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_POST           => true,
                CURLOPT_POSTFIELDS     => json_encode($rzpData),
                CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
                CURLOPT_USERPWD        => RZP_KEY_ID . ':' . RZP_KEY_SECRET,
                CURLOPT_SSL_VERIFYPEER => true,
            ]);

            $rzpResponse = curl_exec($ch);
            $httpCode    = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            if ($httpCode !== 200) {
                echo json_encode(['success' => false, 'message' => 'Payment gateway failed to initialize. Please try again.']);
                exit;
            }

            $rzpOrder = json_decode($rzpResponse, true);
            $rzpOrderId = $rzpOrder['id'] ?? null;

            if (empty($rzpOrderId)) {
                echo json_encode(['success' => false, 'message' => 'Failed to initialize payment gateway order.']);
                exit;
            }
        }

        // Store Pending Order details in Session (do NOT save to database yet!)
        $_SESSION['pending_orders'][$rzpOrderId] = [
            'order_number'     => $orderNumber,
            'customer_name'    => $name,
            'customer_email'   => $email,
            'customer_phone'   => $phone,
            'shipping_address' => $address,
            'items'            => $items_data,
            'subtotal'         => $subtotal,
            'discount'         => $discount,
            'shipping'         => $shipping,
            'total'            => $total,
            'coupon_code'      => !empty($coupon_code) ? $coupon_code : null
        ];

        echo json_encode([
            'success'      => true,
            'is_mock'      => $is_mock_mode,
            'order_number' => $orderNumber,
            'rzp_order_id' => $rzpOrderId,
            'key_id'       => RZP_KEY_ID,
            'amount'       => $amount_paise,
            'currency'     => RZP_CURRENCY,
            'name'         => RZP_COMPANY_NAME,
            'description'  => RZP_DESCRIPTION,
            'prefill'      => ['name' => $name, 'email' => $email, 'contact' => $phone],
            'theme'        => ['color' => RZP_THEME_COLOR],
        ]);

    } catch (Exception $e) {
        error_log('Order creation initialization error: ' . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'Error initializing payment. Please try again.']);
    }
    exit;
}

// ─── ACTION: VERIFY PAYMENT AND PLACE ORDER ──────────────────────────────────
if ($action === 'verify') {
    $rzpPaymentId  = $input['razorpay_payment_id'] ?? '';
    $rzpOrderId    = $input['razorpay_order_id'] ?? '';
    $rzpSignature  = $input['razorpay_signature'] ?? '';

    if (empty($rzpPaymentId) || empty($rzpOrderId) || empty($rzpSignature)) {
        echo json_encode(['success' => false, 'message' => 'Invalid payment callback details.']);
        exit;
    }

    // Retrieve pending order metadata from session
    $pending = $_SESSION['pending_orders'][$rzpOrderId] ?? null;
    if (!$pending) {
        echo json_encode(['success' => false, 'message' => 'Session expired or order checkout not initialized.']);
        exit;
    }

    // Signature Verification
    $is_mock_mode = (defined('RZP_KEY_ID') && RZP_KEY_ID === 'rzp_test_mockkey123');

    if ($is_mock_mode) {
        $isSignatureValid = true;
    } else {
        if (empty(RZP_KEY_SECRET)) {
            echo json_encode(['success' => false, 'message' => 'Gateway misconfigured. Secret missing.']);
            exit;
        }
        $expectedSignature = hash_hmac('sha256', $rzpOrderId . '|' . $rzpPaymentId, RZP_KEY_SECRET);
        $isSignatureValid = hash_equals($expectedSignature, $rzpSignature);
    }
    
    if (!$isSignatureValid) {
        echo json_encode(['success' => false, 'message' => 'Payment verification failed. Security mismatch.']);
        exit;
    }

    // Placement logic - Write to Database, Deduct Stock, and Send Confirmation
    try {
        $pdo = db();
        $pdo->beginTransaction();

        $orderNumber = $pending['order_number'];

        // Double check stock levels for all items before saving order
        foreach ($pending['items'] as $item) {
            $stmt = $pdo->prepare("SELECT stock FROM products WHERE id = ? FOR UPDATE");
            $stmt->execute([$item['id']]);
            $current_stock = intval($stmt->fetchColumn());
            if ($current_stock < $item['qty']) {
                $pdo->rollBack();
                echo json_encode(['success' => false, 'message' => "Insufficient stock for product: " . $item['name']]);
                exit;
            }
        }

        // 1. Create Order
        $stmt = $pdo->prepare("
            INSERT INTO orders (
                order_number, customer_name, customer_email, customer_phone, 
                shipping_address, items_json, subtotal, discount, 
                shipping, total, coupon_code, razorpay_order_id, 
                razorpay_payment_id, razorpay_signature, payment_gateway, 
                payment_status, order_status, transaction_date
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'razorpay', 'paid', 'processing', ?)
        ");
        
        $stmt->execute([
            $orderNumber,
            $pending['customer_name'],
            $pending['customer_email'],
            $pending['customer_phone'],
            json_encode($pending['shipping_address']),
            json_encode($pending['items']),
            $pending['subtotal'],
            $pending['discount'],
            $pending['shipping'],
            $pending['total'],
            $pending['coupon_code'],
            $rzpOrderId,
            $rzpPaymentId,
            $rzpSignature,
            date('Y-m-d H:i:s')
        ]);

        $orderId = $pdo->lastInsertId();

        // 2. Save Order Items
        $itemStmt = $pdo->prepare("INSERT INTO order_items (order_id, product_id, product_name, price, quantity, size) VALUES (?, ?, ?, ?, ?, ?)");
        
        // 3. Reduce Product Stock
        $stockStmt = $pdo->prepare("UPDATE products SET stock = stock - ? WHERE id = ?");

        foreach ($pending['items'] as $item) {
            // Save Item
            $itemStmt->execute([
                $orderId,
                $item['id'],
                $item['name'],
                $item['price'],
                $item['qty'],
                $item['size']
            ]);

            // Deduct Stock
            $stockStmt->execute([
                $item['qty'],
                $item['id']
            ]);
        }

        // 4. Update Coupon uses if applicable
        if (!empty($pending['coupon_code'])) {
            $couponStmt = $pdo->prepare("UPDATE coupons SET used_count = used_count + 1 WHERE code = ?");
            $couponStmt->execute([$pending['coupon_code']]);
        }

        $pdo->commit();

        // Clear session pending order
        unset($_SESSION['pending_orders'][$rzpOrderId]);

        // 5. Send Confirmation Email
        send_confirmation_email(
            $pending['customer_name'],
            $pending['customer_email'],
            $orderNumber,
            $pending['total'],
            $pending['items']
        );

        echo json_encode([
            'success'      => true,
            'message'      => 'Payment verified successfully. Order has been placed.',
            'order_number' => $orderNumber
        ]);

    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('Payment complete transaction error: ' . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'An error occurred while placing your order. Please contact support.']);
    }
    exit;
}

echo json_encode(['success' => false, 'message' => 'Unknown action.']);


/**
 * Helper to simulate sending email confirmations
 */
function send_confirmation_email($name, $email, $orderNumber, $total, $items) {
    $subject = "Order Confirmation - Captain's Store #$orderNumber";
    
    $items_html = "";
    foreach ($items as $item) {
        $size_str = !empty($item['size']) ? " (Size: {$item['size']})" : "";
        $items_html .= "<li>{$item['qty']}x {$item['name']}{$size_str} - ₹" . number_format($item['price'], 2) . "</li>";
    }
    
    $message = "
    <html>
    <head>
        <title>Thank You for your Order!</title>
    </head>
    <body style='font-family: Arial, sans-serif; background: #0a0a0a; color: #ffffff; padding: 40px;'>
        <div style='max-width: 600px; margin: 0 auto; background: #141414; border: 1px solid #F5C542; border-radius: 12px; padding: 30px;'>
            <h1 style='color: #F5C542;'>⚓ Order Confirmed!</h1>
            <p>Hello $name,</p>
            <p>Thank you for shopping at the Captain's Store. Your order <strong>#$orderNumber</strong> has been successfully placed and is now being prepared for shipping.</p>
            <hr style='border-color: #222;'>
            <h3>Items Ordered:</h3>
            <ul>$items_html</ul>
            <p><strong>Total Amount Paid:</strong> ₹" . number_format($total, 2) . "</p>
            <hr style='border-color: #222;'>
            <p style='font-size: 0.8rem; color: #888;'>This is a simulated order confirmation email for Total Gaming Esports.</p>
        </div>
    </body>
    </html>
    ";
    
    // Write mock email html log into scratch folder
    $log_dir = __DIR__ . '/../scratch';
    if (!file_exists($log_dir)) {
        @mkdir($log_dir, 0777, true);
    }
    @file_put_contents($log_dir . "/email_" . $orderNumber . ".html", $message);
    
    // Also try standard PHP mail()
    $headers = "MIME-Version: 1.0" . "\r\n";
    $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
    $headers .= "From: noreply@totalgamingesports.com" . "\r\n";
    @mail($email, $subject, $message, $headers);
}
