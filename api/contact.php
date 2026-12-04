<?php
// api/contact.php – Contact Form Handler

header('Content-Type: application/json');
header('Access-Control-Allow-Methods: POST');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

require_once __DIR__ . '/../config/database.php';

$input = json_decode(file_get_contents('php://input'), true) ?: $_POST;

$name       = trim($input['name'] ?? '');
$email      = trim($input['email'] ?? '');
$department = trim($input['department'] ?? 'General');
$subject    = trim($input['subject'] ?? '');
$message    = trim($input['message'] ?? '');

// Validate
$errors = [];
if (empty($name) || strlen($name) < 2)     $errors[] = 'Name must be at least 2 characters.';
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Invalid email address.';
if (empty($subject)) $errors[] = 'Subject is required.';
if (empty($message) || strlen($message) < 10) $errors[] = 'Message must be at least 10 characters.';

$allowed_depts = ['Business', 'Sponsorship', 'Recruitment', 'Media', 'Support', 'General'];
if (!in_array($department, $allowed_depts)) $department = 'General';

if ($errors) {
    echo json_encode(['success' => false, 'message' => implode(' ', $errors)]);
    exit;
}

// Rate limit (simple IP check)
$ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';

try {
    $pdo = db();

    // Check last submission from IP (max 3 per hour)
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM contact_messages WHERE ip_address = ? AND created_at > DATE_SUB(NOW(), INTERVAL 1 HOUR)");
    $stmt->execute([$ip]);
    if ($stmt->fetchColumn() >= 5) {
        echo json_encode(['success' => false, 'message' => 'Too many submissions. Please try again later.']);
        exit;
    }

    // Insert
    $stmt = $pdo->prepare("INSERT INTO contact_messages (name, email, department, subject, message, ip_address) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->execute([$name, $email, $department, $subject, $message, $ip]);

    // Optional: Send email via PHPMailer (requires vendor/autoload.php)
    // $mailer = new TGMailer(); $mailer->sendContactNotification(...);

    echo json_encode([
        'success' => true,
        'message' => 'Message received! We\'ll respond within 24-48 hours. ⚓'
    ]);

} catch (Exception $e) {
    error_log('Contact API error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Server error. Please try again.']);
}
