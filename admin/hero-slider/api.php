<?php
/**
 * admin/hero-slider/api.php
 * AJAX API Handler for Hero Slider Admin Actions
 * Actions: reorder, toggle, duplicate
 */

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../../config/database.php';

check_auth();
require_permission('manage_settings');

header('Content-Type: application/json');

$action = $_POST['action'] ?? $_GET['action'] ?? '';
$db     = db();

try {
    switch ($action) {

        /* ── Reorder: accepts JSON array of {id, sort_order} ── */
        case 'reorder':
            $raw   = $_POST['order'] ?? '';
            $items = json_decode($raw, true);
            if (!is_array($items)) {
                echo json_encode(['success' => false, 'message' => 'Invalid order data.']);
                exit;
            }
            $stmt = $db->prepare("UPDATE hero_sliders SET sort_order = ? WHERE id = ?");
            $db->beginTransaction();
            foreach ($items as $item) {
                $stmt->execute([(int)$item['sort_order'], (int)$item['id']]);
            }
            $db->commit();
            log_activity('Reorder Hero Slides', 'Drag-and-drop reorder of ' . count($items) . ' slides');
            echo json_encode(['success' => true, 'message' => 'Slides reordered.']);
            break;

        /* ── Toggle Status ── */
        case 'toggle':
            $id = (int)($_POST['id'] ?? 0);
            if (!$id) { echo json_encode(['success' => false, 'message' => 'Invalid ID.']); exit; }
            $stmt = $db->prepare("SELECT id, title, status FROM hero_sliders WHERE id = ?");
            $stmt->execute([$id]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$row) { echo json_encode(['success' => false, 'message' => 'Slide not found.']); exit; }
            $new_status = $row['status'] === 'active' ? 'inactive' : 'active';
            $db->prepare("UPDATE hero_sliders SET status = ? WHERE id = ?")->execute([$new_status, $id]);
            log_activity('Toggle Hero Slide', "Slide '{$row['title']}' set to $new_status");
            echo json_encode(['success' => true, 'status' => $new_status]);
            break;

        /* ── Duplicate ── */
        case 'duplicate':
            $id = (int)($_POST['id'] ?? 0);
            if (!$id) { echo json_encode(['success' => false, 'message' => 'Invalid ID.']); exit; }
            $stmt = $db->prepare("SELECT * FROM hero_sliders WHERE id = ?");
            $stmt->execute([$id]);
            $orig = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$orig) { echo json_encode(['success' => false, 'message' => 'Slide not found.']); exit; }

            // Get max sort_order
            $max = $db->query("SELECT MAX(sort_order) FROM hero_sliders")->fetchColumn();

            $ins = $db->prepare("
                INSERT INTO hero_sliders
                    (title, subtitle, description, desktop_image, mobile_image, player_image,
                     player_position, badge, button1_text, button1_link, button2_text, button2_link,
                     overlay_opacity, text_position, animation_type, sort_order, status,
                     publish_date, expiry_date, alt_text, image_title, meta_description)
                VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)
            ");
            $ins->execute([
                $orig['title'] . ' (Copy)',
                $orig['subtitle'],
                $orig['description'],
                $orig['desktop_image'],
                $orig['mobile_image'],
                $orig['player_image'],
                $orig['player_position'],
                $orig['badge'],
                $orig['button1_text'],
                $orig['button1_link'],
                $orig['button2_text'],
                $orig['button2_link'],
                $orig['overlay_opacity'],
                $orig['text_position'],
                $orig['animation_type'],
                (int)$max + 1,
                'inactive', // duplicates start as inactive
                $orig['publish_date'],
                $orig['expiry_date'],
                $orig['alt_text'],
                $orig['image_title'],
                $orig['meta_description'],
            ]);
            $new_id = $db->lastInsertId();
            log_activity('Duplicate Hero Slide', "Duplicated slide '{$orig['title']}' → new ID $new_id");
            echo json_encode(['success' => true, 'new_id' => $new_id, 'message' => 'Slide duplicated. Edit to activate.']);
            break;

        default:
            echo json_encode(['success' => false, 'message' => 'Unknown action.']);
    }
} catch (Throwable $e) {
    if ($db->inTransaction()) $db->rollBack();
    error_log('Hero Slider API Error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Server error: ' . $e->getMessage()]);
}
