<?php
// api/notify.php – BGMI/MOBA Notification Sign-up

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

require_once __DIR__ . '/../config/database.php';

$input    = json_decode(file_get_contents('php://input'), true) ?: $_POST;
$email    = trim($input['email'] ?? '');
$name     = trim($input['name'] ?? '');
$division = trim($input['division'] ?? '');

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['success' => false, 'message' => 'Please enter a valid email.']);
    exit;
}

$allowed = ['BGMI', 'MOBA', 'Other'];
if (!in_array($division, $allowed)) {
    echo json_encode(['success' => false, 'message' => 'Invalid division.']);
    exit;
}

try {
    $pdo = db();

    // Duplicate check per email+division
    $stmt = $pdo->prepare("SELECT id FROM notify_me WHERE email = ? AND division = ?");
    $stmt->execute([$email, $division]);
    if ($stmt->fetch()) {
        echo json_encode(['success' => true, 'message' => "You're already on the {$division} notify list!"]);
        exit;
    }

    $stmt = $pdo->prepare("INSERT INTO notify_me (email, name, division) VALUES (?, ?, ?)");
    $stmt->execute([$email, $name ?: null, $division]);

    echo json_encode([
        'success' => true,
        'message' => "⚡ You'll be the first to know when TG enters {$division}!"
    ]);

} catch (Exception $e) {
    error_log('Notify API error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Server error. Please try again.']);
}
