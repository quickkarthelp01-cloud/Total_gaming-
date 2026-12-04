<?php
// api/newsletter.php – Newsletter Subscription Handler

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

require_once __DIR__ . '/../config/database.php';

$input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
$email = trim($input['email'] ?? '');
$name  = trim($input['name'] ?? '');

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['success' => false, 'message' => 'Please enter a valid email address.']);
    exit;
}

try {
    $pdo = db();

    // Check if already subscribed
    $stmt = $pdo->prepare("SELECT id, is_active FROM newsletter WHERE email = ?");
    $stmt->execute([$email]);
    $existing = $stmt->fetch();

    if ($existing) {
        if ($existing['is_active']) {
            echo json_encode(['success' => true, 'message' => 'You\'re already part of the Fleet!']);
        } else {
            // Re-activate
            $pdo->prepare("UPDATE newsletter SET is_active = 1 WHERE email = ?")->execute([$email]);
            echo json_encode(['success' => true, 'message' => 'Welcome back to the Fleet!']);
        }
        exit;
    }

    // New subscription
    $stmt = $pdo->prepare("INSERT INTO newsletter (email, name) VALUES (?, ?)");
    $stmt->execute([$email, $name ?: null]);

    echo json_encode([
        'success' => true,
        'message' => '⚓ Welcome to The Black Fleet! You\'re now subscribed.'
    ]);

} catch (Exception $e) {
    error_log('Newsletter API error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Something went wrong. Please try again.']);
}
