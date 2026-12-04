<?php
// scratch/test_razorpay.php – Payment Gateway Verification Harness

@session_start();

require_once __DIR__ . '/../config/database.php';

function run_test($name, $fn) {
    echo "Testing: $name ... ";
    try {
        $fn();
        echo "\033[32mPASSED\033[0m\n";
    } catch (Exception $e) {
        echo "\033[31mFAILED: " . $e->getMessage() . "\033[0m\n";
    }
}

function run_order_api($input) {
    $json = json_encode($input);
    $cmd = 'C:\xampp\php\php.exe ' . escapeshellarg(__DIR__ . '/../api/order.php');
    $descriptors = [
        0 => ['pipe', 'r'], // stdin
        1 => ['pipe', 'w'], // stdout
        2 => ['pipe', 'w']  // stderr
    ];
    // Copy parent env variables filtering out arrays (prevents warnings on conversion)
    $env = [];
    foreach ($_SERVER as $k => $v) {
        if (is_string($v)) {
            $env[$k] = $v;
        }
    }
    $env['REQUEST_METHOD'] = 'POST';
    
    $process = proc_open($cmd, $descriptors, $pipes, null, $env);
    $stdout = '';
    $stderr = '';
    if (is_resource($process)) {
        fwrite($pipes[0], $json);
        fclose($pipes[0]);
        $stdout = stream_get_contents($pipes[1]);
        fclose($pipes[1]);
        $stderr = stream_get_contents($pipes[2]);
        fclose($pipes[2]);
        proc_close($process);
    }
    return $stdout ?: $stderr;
}

// Ensure database has payment_settings table
run_test("Database payment_settings table exists", function() {
    $db = db();
    $stmt = $db->query("SHOW TABLES LIKE 'payment_settings'");
    $table = $stmt->fetchColumn();
    if (!$table) {
        throw new Exception("Table payment_settings does not exist.");
    }
});

// Seed mock configurations and test loader
run_test("Loader reads settings from custom table", function() {
    $db = db();
    
    // Clear and insert mock gateway details
    $db->exec("DELETE FROM payment_settings WHERE gateway_name = 'razorpay'");
    $stmt = $db->prepare("INSERT INTO payment_settings (gateway_name, key_id, key_secret, mode, is_enabled) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute(['razorpay', 'test_key_123', 'test_secret_456', 'test', 1]);
    
    // Load config file
    require_once __DIR__ . '/../config/razorpay.php';
    
    if (RZP_KEY_ID !== 'test_key_123') {
        throw new Exception("Expected Key ID 'test_key_123', got '" . RZP_KEY_ID . "'");
    }
    if (RZP_KEY_SECRET !== 'test_secret_456') {
        throw new Exception("Expected Key Secret 'test_secret_456', got '" . RZP_KEY_SECRET . "'");
    }
    if (RZP_MODE !== 'test') {
        throw new Exception("Expected Mode 'test', got '" . RZP_MODE . "'");
    }
    if (RZP_IS_ENABLED !== 1) {
        throw new Exception("Expected Enabled status 1, got '" . RZP_IS_ENABLED . "'");
    }
});

// Test order verification API action
run_test("Order placement signature verification and insertion", function() {
    $db = db();
    
    $rzpOrderId = 'order_test_' . uniqid();
    $orderNumber = 'TG' . date('Ymd') . 'TEST';
    
    // Verify product exists for stock check (let's use the first active product)
    $prod = $db->query("SELECT id, name, stock FROM products LIMIT 1")->fetch();
    if (!$prod) {
        throw new Exception("No products found in DB to test order creation.");
    }
    
    $initial_stock = intval($prod['stock']);
    
    $session_id = session_id();
    $_SESSION['pending_orders'][$rzpOrderId] = [
        'order_number'     => $orderNumber,
        'customer_name'    => 'Test User',
        'customer_email'   => 'test@example.com',
        'customer_phone'   => '9999999999',
        'shipping_address' => [
            'line1' => 'Test Street',
            'city' => 'Test City',
            'state' => 'Test State',
            'pincode' => '123456'
        ],
        'items' => [
            [
                'id' => $prod['id'],
                'name' => $prod['name'],
                'price' => 100.00,
                'qty' => 1,
                'size' => 'M'
            ]
        ],
        'subtotal' => 100.00,
        'discount' => 0.00,
        'shipping' => 99.00,
        'total' => 199.00,
        'coupon_code' => null
    ];
    session_write_close();
    
    // Generate valid signature matching mock config keys (Key Secret: test_secret_456)
    $paymentId = 'pay_test_payment_999';
    $secret = 'test_secret_456';
    $signature = hash_hmac('sha256', $rzpOrderId . '|' . $paymentId, $secret);
    
    // Mock the post request payload structure
    $input = [
        'action' => 'verify',
        'razorpay_payment_id' => $paymentId,
        'razorpay_order_id' => $rzpOrderId,
        'razorpay_signature' => $signature,
        'session_id' => $session_id
    ];
    
    // Execute API action in subprocess
    $response_raw = run_order_api($input);
    $response = json_decode($response_raw, true);
    
    if (!$response || !isset($response['success']) || !$response['success']) {
        throw new Exception("Order verification failed: " . ($response['message'] ?? $response_raw));
    }
    
    // Check if order was created in DB
    $stmt = $db->prepare("SELECT * FROM orders WHERE order_number = ?");
    $stmt->execute([$orderNumber]);
    $order = $stmt->fetch();
    
    if (!$order) {
        throw new Exception("Order was not saved in database.");
    }
    
    if ($order['payment_gateway'] !== 'razorpay') {
        throw new Exception("Expected payment_gateway 'razorpay', got '" . $order['payment_gateway'] . "'");
    }
    
    if ($order['payment_status'] !== 'paid') {
        throw new Exception("Expected payment_status 'paid', got '" . $order['payment_status'] . "'");
    }
    
    if (empty($order['transaction_date'])) {
        throw new Exception("Expected transaction_date to be populated.");
    }
    
    // Check stock was decremented
    $updated_stock = intval($db->query("SELECT stock FROM products WHERE id = " . $prod['id'])->fetchColumn());
    if ($updated_stock !== $initial_stock - 1) {
        throw new Exception("Stock was not decremented. Expected " . ($initial_stock - 1) . ", got " . $updated_stock);
    }
    
    // Cleanup order and reset stock
    $db->prepare("DELETE FROM order_items WHERE order_id = ?")->execute([$order['id']]);
    $db->prepare("DELETE FROM orders WHERE id = ?")->execute([$order['id']]);
    $db->prepare("UPDATE products SET stock = ? WHERE id = ?")->execute([$initial_stock, $prod['id']]);
});

// Run verification with corrupted signature
run_test("Corrupted payment signature is rejected", function() {
    $db = db();
    
    // Restart session for write
    @session_start();
    
    $rzpOrderId = 'order_test_' . uniqid();
    $orderNumber = 'TG' . date('Ymd') . 'TEST2';
    
    $_SESSION['pending_orders'][$rzpOrderId] = [
        'order_number'     => $orderNumber,
        'customer_name'    => 'Test User 2',
        'customer_email'   => 'test2@example.com',
        'customer_phone'   => '9999999999',
        'shipping_address' => ['line1' => 'Test Street', 'city' => 'Test City', 'state' => 'Test State', 'pincode' => '123456'],
        'items' => [['id' => 1, 'name' => 'Test Item', 'price' => 100.00, 'qty' => 1, 'size' => 'M']],
        'subtotal' => 100.00,
        'discount' => 0.00,
        'shipping' => 99.00,
        'total' => 199.00,
        'coupon_code' => null
    ];
    session_write_close();
    
    // Corrupted signature
    $input = [
        'action' => 'verify',
        'razorpay_payment_id' => 'pay_test_payment_111',
        'razorpay_order_id' => $rzpOrderId,
        'razorpay_signature' => 'corrupted_sig_value_abc',
        'session_id' => session_id()
    ];
    
    $response_raw = run_order_api($input);
    $response = json_decode($response_raw, true);
    
    if ($response && isset($response['success']) && $response['success']) {
        throw new Exception("Invalid signature was accepted!");
    }
    
    // Check order was NOT created in DB
    $stmt = $db->prepare("SELECT COUNT(*) FROM orders WHERE order_number = ?");
    $stmt->execute([$orderNumber]);
    $count = intval($stmt->fetchColumn());
    if ($count > 0) {
        throw new Exception("Order record was saved in DB despite invalid signature.");
    }
});

// Clean up
$db = db();
$db->exec("DELETE FROM payment_settings WHERE gateway_name = 'razorpay'");
$stmt = $db->prepare("INSERT INTO payment_settings (gateway_name, key_id, key_secret, mode, is_enabled) VALUES (?, ?, ?, ?, ?)");
$stmt->execute(['razorpay', '', '', 'test', 1]);

echo "\nAll Tests Completed.\n";
