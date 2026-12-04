<?php
/**
 * admin/api/toggle_home.php
 * Quick-toggle a member's show_on_home flag via AJAX.
 * Requires: manage_rosters permission.
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../../config/database.php';

header('Content-Type: application/json');

require_permission('manage_rosters');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$id    = intval($_POST['id']   ?? 0);
$value = intval($_POST['value'] ?? 0);
$value = $value ? 1 : 0; // sanitize to boolean

if ($id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid player ID']);
    exit;
}

try {
    $db   = db();
    $stmt = $db->prepare("UPDATE members SET show_on_home = ? WHERE id = ? AND category = 'Player'");
    $stmt->execute([$value, $id]);

    if ($stmt->rowCount() === 0) {
        echo json_encode(['success' => false, 'message' => 'Player not found']);
        exit;
    }

    log_activity('Toggle Home Visibility', "Player ID $id – show_on_home set to $value");
    echo json_encode(['success' => true, 'value' => $value]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
