<?php
/**
 * admin/hero-slider/index.php
 * Hero Slider Management panel for Total Gaming Esports command console.
 * Fully controlled slider administration with add, edit, delete, toggle, duplicate, and drag-and-drop ordering.
 */

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../api/upload.php';

// Enforce administrative permissions
require_permission('manage_settings');

$db = db();
$success_msg = '';
$error_msg = '';

$action = $_GET['action'] ?? 'list';
$id = intval($_GET['id'] ?? 0);

// CSRF check
$csrf_token = get_csrf_token();

// Handle Delete Action
if ($action === 'delete' && $id > 0) {
    try {
        $stmt = $db->prepare("SELECT title, desktop_image, mobile_image, player_image FROM hero_sliders WHERE id = ?");
        $stmt->execute([$id]);
        $slide = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($slide) {
            // Delete actual uploaded files if they are in uploads/
            if (!empty($slide['desktop_image']) && strpos($slide['desktop_image'], 'uploads/') !== false) {
                @unlink(dirname(dirname(__DIR__)) . '/' . ltrim($slide['desktop_image'], '/'));
            }
            if (!empty($slide['mobile_image']) && strpos($slide['mobile_image'], 'uploads/') !== false) {
                @unlink(dirname(dirname(__DIR__)) . '/' . ltrim($slide['mobile_image'], '/'));
            }
            if (!empty($slide['player_image']) && strpos($slide['player_image'], 'uploads/') !== false) {
                @unlink(dirname(dirname(__DIR__)) . '/' . ltrim($slide['player_image'], '/'));
            }
            
            $del_stmt = $db->prepare("DELETE FROM hero_sliders WHERE id = ?");
            $del_stmt->execute([$id]);
            
            log_activity('Delete Hero Slide', "Deleted hero slide: " . $slide['title']);
            $_SESSION['flash_success'] = "Hero slide deleted successfully.";
        }
    } catch (PDOException $e) {
        $_SESSION['flash_error'] = "Error deleting hero slide: " . $e->getMessage();
    }
    header("Location: index.php");
    exit;
}

// Handle Form Submission (Create / Edit)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($action === 'create' || $action === 'edit')) {
    // Basic verification
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        die("CSRF verification failed. Refresh and try again.");
    }

    $title            = trim($_POST['title'] ?? '');
    $subtitle         = trim($_POST['subtitle'] ?? '');
    $description      = trim($_POST['description'] ?? '');
    $player_position  = $_POST['player_position'] ?? 'right';
    $badge            = $_POST['badge'] ?? '';
    $button1_text     = trim($_POST['button1_text'] ?? '');
    $button1_link     = trim($_POST['button1_link'] ?? '');
    $button2_text     = trim($_POST['button2_text'] ?? '');
    $button2_link     = trim($_POST['button2_link'] ?? '');
    $overlay_opacity  = floatval($_POST['overlay_opacity'] ?? 0.55);
    $text_position    = $_POST['text_position'] ?? 'left';
    $animation_type   = $_POST['animation_type'] ?? 'fade-up';
    $sort_order       = intval($_POST['sort_order'] ?? 0);
    $status           = $_POST['status'] ?? 'active';
    
    // Scheduled dates
    $publish_date     = !empty($_POST['publish_date']) ? $_POST['publish_date'] : null;
    $expiry_date      = !empty($_POST['expiry_date']) ? $_POST['expiry_date'] : null;
    
    // SEO fields
    $alt_text         = trim($_POST['alt_text'] ?? '');
    $image_title      = trim($_POST['image_title'] ?? '');
    $meta_description = trim($_POST['meta_description'] ?? '');

    // Auto-generate Alt Text if empty
    if (empty($alt_text)) {
        $alt_text = $title . ' - ' . ($subtitle ?: 'Total Gaming Esports');
    }

    if (empty($title)) {
        $error_msg = "Slide Title is required.";
    } else {
        try {
            $desktop_image = $_POST['current_desktop_image'] ?? '';
            $mobile_image  = $_POST['current_mobile_image'] ?? '';
            $player_image  = $_POST['current_player_image'] ?? '';

            // Handle Desktop Image Upload
            if (isset($_FILES['desktop_image']) && $_FILES['desktop_image']['error'] === UPLOAD_ERR_OK) {
                // Delete old desktop image if it was uploaded
                if (!empty($desktop_image) && strpos($desktop_image, 'uploads/') !== false) {
                    @unlink(dirname(dirname(__DIR__)) . '/' . ltrim($desktop_image, '/'));
                }
                $upload_res = handle_file_upload($_FILES['desktop_image'], 'hero-slider', false);
                if ($upload_res['success']) {
                    $desktop_image = $upload_res['file_url'];
                } else {
                    throw new Exception("Desktop image upload failed: " . $upload_res['error']);
                }
            }

            // Handle Mobile Image Upload
            if (isset($_FILES['mobile_image']) && $_FILES['mobile_image']['error'] === UPLOAD_ERR_OK) {
                // Delete old mobile image if it was uploaded
                if (!empty($mobile_image) && strpos($mobile_image, 'uploads/') !== false) {
                    @unlink(dirname(dirname(__DIR__)) . '/' . ltrim($mobile_image, '/'));
                }
                $upload_res = handle_file_upload($_FILES['mobile_image'], 'hero-slider', false);
                if ($upload_res['success']) {
                    $mobile_image = $upload_res['file_url'];
                } else {
                    throw new Exception("Mobile image upload failed: " . $upload_res['error']);
                }
            }

            // Handle Player PNG Upload
            if (isset($_FILES['player_image']) && $_FILES['player_image']['error'] === UPLOAD_ERR_OK) {
                // Delete old player image if it was uploaded
                if (!empty($player_image) && strpos($player_image, 'uploads/') !== false) {
                    @unlink(dirname(dirname(__DIR__)) . '/' . ltrim($player_image, '/'));
                }
                $upload_res = handle_file_upload($_FILES['player_image'], 'hero-slider', false);
                if ($upload_res['success']) {
                    $player_image = $upload_res['file_url'];
                } else {
                    throw new Exception("Player overlay image upload failed: " . $upload_res['error']);
                }
            }

            // If action is edit and clear_player_image checkbox is checked
            if (isset($_POST['clear_player_image']) && $_POST['clear_player_image'] === '1') {
                if (!empty($player_image) && strpos($player_image, 'uploads/') !== false) {
                    @unlink(dirname(dirname(__DIR__)) . '/' . ltrim($player_image, '/'));
                }
                $player_image = null;
            }

            // Validate that we have a desktop image
            if (empty($desktop_image)) {
                throw new Exception("Desktop image is required.");
            }

            if ($action === 'create') {
                // Automatically assign sort_order if 0
                if ($sort_order === 0) {
                    $max = $db->query("SELECT MAX(sort_order) FROM hero_sliders")->fetchColumn();
                    $sort_order = intval($max) + 1;
                }

                $stmt = $db->prepare("
                    INSERT INTO hero_sliders (
                        title, subtitle, description, desktop_image, mobile_image, player_image, player_position,
                        badge, button1_text, button1_link, button2_text, button2_link, overlay_opacity,
                        text_position, animation_type, sort_order, status, publish_date, expiry_date,
                        alt_text, image_title, meta_description
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([
                    $title, $subtitle, $description, $desktop_image, $mobile_image, $player_image, $player_position,
                    $badge, $button1_text, $button1_link, $button2_text, $button2_link, $overlay_opacity,
                    $text_position, $animation_type, $sort_order, $status, $publish_date, $expiry_date,
                    $alt_text, $image_title, $meta_description
                ]);
                
                log_activity('Create Hero Slide', "Added hero slide: $title");
                $_SESSION['flash_success'] = "Hero slide added successfully.";
            } else {
                $stmt = $db->prepare("
                    UPDATE hero_sliders SET 
                        title = ?, subtitle = ?, description = ?, desktop_image = ?, mobile_image = ?, player_image = ?, player_position = ?,
                        badge = ?, button1_text = ?, button1_link = ?, button2_text = ?, button2_link = ?, overlay_opacity = ?,
                        text_position = ?, animation_type = ?, sort_order = ?, status = ?, publish_date = ?, expiry_date = ?,
                        alt_text = ?, image_title = ?, meta_description = ?
                    WHERE id = ?
                ");
                $stmt->execute([
                    $title, $subtitle, $description, $desktop_image, $mobile_image, $player_image, $player_position,
                    $badge, $button1_text, $button1_link, $button2_text, $button2_link, $overlay_opacity,
                    $text_position, $animation_type, $sort_order, $status, $publish_date, $expiry_date,
                    $alt_text, $image_title, $meta_description, $id
                ]);
                
                log_activity('Update Hero Slide', "Updated hero slide: $title");
                $_SESSION['flash_success'] = "Hero slide updated successfully.";
            }
            header("Location: index.php");
            exit;
            
        } catch (Exception $e) {
            $error_msg = $e->getMessage();
        }
    }
}

// Session flash messages
if (isset($_SESSION['flash_success'])) {
    $success_msg = $_SESSION['flash_success'];
    unset($_SESSION['flash_success']);
}
if (isset($_SESSION['flash_error'])) {
    $error_msg = $_SESSION['flash_error'];
    unset($_SESSION['flash_error']);
}

// Fetch edit data
$slide_data = null;
if ($action === 'edit' && $id > 0) {
    $stmt = $db->prepare("SELECT * FROM hero_sliders WHERE id = ?");
    $stmt->execute([$id]);
    $slide_data = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$slide_data) {
        $error_msg = "Hero slide record not found.";
        $action = 'list';
    }
}

// Fetch all slides
$slides = [];
if ($action === 'list') {
    $stmt = $db->query("SELECT * FROM hero_sliders ORDER BY sort_order ASC, created_at DESC");
    $slides = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-3xl font-heading text-white tracking-wider">
                <?php if ($action === 'create'): ?>ADD NEW HERO SLIDE
                <?php elseif ($action === 'edit'): ?>EDIT HERO SLIDE
                <?php else: ?>HERO SLIDER CONFIGURATOR
                <?php endif; ?>
            </h1>
            <p class="text-xs text-gray-400">Manage modern, cinematic, full-screen homepage slides with badges, video overlays, and custom CTAs.</p>
        </div>
        <?php if ($action === 'list'): ?>
            <a href="index.php?action=create" class="bg-gold-500 hover:bg-gold-400 text-black font-semibold text-xs py-2.5 px-4 rounded-lg flex items-center gap-2 transition-colors">
                <i class="fa-solid fa-plus"></i> ADD SLIDE
            </a>
        <?php else: ?>
            <a href="index.php" class="bg-charcoal-800 border border-gray-700 hover:bg-charcoal-700 text-white text-xs py-2.5 px-4 rounded-lg flex items-center gap-2 transition-colors">
                <i class="fa-solid fa-arrow-left"></i> BACK TO SLIDES
            </a>
        <?php endif; ?>
    </div>

    <!-- Notifications -->
    <?php if ($success_msg): ?>
        <div class="bg-green-500/10 border border-green-500/30 text-green-400 text-sm rounded-lg p-4 flex items-center gap-3">
            <i class="fa-solid fa-circle-check"></i>
            <span><?= htmlspecialchars($success_msg) ?></span>
        </div>
    <?php endif; ?>
    <?php if ($error_msg): ?>
        <div class="bg-red-500/10 border border-red-500/30 text-red-400 text-sm rounded-lg p-4 flex items-center gap-3">
            <i class="fa-solid fa-triangle-exclamation"></i>
            <span><?= htmlspecialchars($error_msg) ?></span>
        </div>
    <?php endif; ?>

    <!-- LIST SLIDES MODE -->
    <?php if ($action === 'list'): ?>
        <div class="bg-charcoal-800 border border-gold-500/10 rounded-xl p-6">
            <div class="flex items-center justify-between mb-4 border-b border-gray-700/40 pb-4">
                <h3 class="text-md font-semibold text-gold-500 uppercase tracking-wider">Active Slider Queue</h3>
                <span class="text-xs text-gray-500"><i class="fa-solid fa-up-down-left-right mr-1"></i> Drag rows to reorder instantly</span>
            </div>

            <?php if (empty($slides)): ?>
                <div class="py-12 text-center text-gray-500 text-sm space-y-3">
                    <i class="fa-solid fa-film text-4xl text-gray-700"></i>
                    <p>No slides configured. Add your first slide to start presenting the Black Fleet!</p>
                </div>
            <?php else: ?>
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse" id="slides-table">
                        <thead>
                            <tr class="border-b border-gray-700/60 text-xs text-gray-400 uppercase">
                                <th class="py-3 px-4 w-12 text-center">Drag</th>
                                <th class="py-3 px-4 w-28">Preview</th>
                                <th class="py-3 px-4">Slide Info</th>
                                <th class="py-3 px-4 w-32">Badge & Animation</th>
                                <th class="py-3 px-4 w-40">Schedule</th>
                                <th class="py-3 px-4 w-24 text-center">Status</th>
                                <th class="py-3 px-4 w-48 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-800" id="sortable-slides">
                            <?php foreach ($slides as $slide): 
                                $is_active = $slide['status'] === 'active';
                                // Determine scheduling status
                                $sched_status = '';
                                $now = new DateTime();
                                if ($slide['status'] === 'scheduled') {
                                    $sched_status = 'bg-yellow-500/10 text-yellow-400 border border-yellow-500/20';
                                    if ($slide['publish_date'] && new DateTime($slide['publish_date']) > $now) {
                                        $sched_status .= ' (Upcoming)';
                                    } elseif ($slide['expiry_date'] && new DateTime($slide['expiry_date']) < $now) {
                                        $sched_status = 'bg-purple-500/10 text-purple-400 border border-purple-500/20 (Expired)';
                                    } else {
                                        $sched_status = 'bg-green-500/10 text-green-400 border border-green-500/20 (Active)';
                                    }
                                }
                            ?>
                                <tr class="hover:bg-charcoal-700/20 transition-colors group cursor-grab active:cursor-grabbing" data-id="<?= $slide['id'] ?>" draggable="true">
                                    <!-- Drag Handle -->
                                    <td class="py-4 px-4 text-center text-gray-600 group-hover:text-gold-500 transition-colors drag-handle">
                                        <i class="fa-solid fa-bars"></i>
                                    </td>
                                    
                                    <!-- Preview Image -->
                                    <td class="py-4 px-4">
                                        <div class="h-14 w-24 bg-black rounded-lg overflow-hidden border border-gray-700 relative">
                                            <img src="<?= BASE_URL . '/' . htmlspecialchars($slide['desktop_image']) ?>" alt="" class="h-full w-full object-cover">
                                            <?php if ($slide['mobile_image']): ?>
                                                <div class="absolute bottom-0 right-0 w-6 h-10 border-l border-t border-gray-700 bg-black overflow-hidden" title="Mobile version included">
                                                    <img src="<?= BASE_URL . '/' . htmlspecialchars($slide['mobile_image']) ?>" alt="" class="h-full w-full object-cover">
                                                </div>
                                            <?php endif; ?>
                                            <?php if ($slide['player_image']): ?>
                                                <div class="absolute top-0 left-0 bg-gold-500/80 p-0.5 rounded-br text-[8px] text-black font-bold" title="Player PNG included">
                                                    PNG
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </td>

                                    <!-- Info -->
                                    <td class="py-4 px-4">
                                        <div class="font-semibold text-sm text-white"><?= htmlspecialchars($slide['title']) ?></div>
                                        <div class="text-[10px] text-gray-500 mt-0.5">
                                            <?php if ($slide['subtitle']): ?>
                                                <span class="text-gold-500 mr-2"><?= htmlspecialchars($slide['subtitle']) ?></span>
                                            <?php endif; ?>
                                            <?= htmlspecialchars(substr($slide['description'] ?? '', 0, 80)) ?><?= strlen($slide['description'] ?? '') > 80 ? '...' : '' ?>
                                        </div>
                                        <div class="text-[9px] text-gray-400 flex gap-2 mt-1">
                                            <?php if ($slide['button1_text']): ?>
                                                <span class="bg-charcoal-600 px-1.5 py-0.5 rounded text-gray-300">CTA 1: <?= htmlspecialchars($slide['button1_text']) ?></span>
                                            <?php endif; ?>
                                            <?php if ($slide['button2_text']): ?>
                                                <span class="bg-charcoal-600 px-1.5 py-0.5 rounded text-gray-300">CTA 2: <?= htmlspecialchars($slide['button2_text']) ?></span>
                                            <?php endif; ?>
                                        </div>
                                    </td>

                                    <!-- Badge & Animation -->
                                    <td class="py-4 px-4 text-xs">
                                        <div>
                                            <?php if ($slide['badge']): ?>
                                                <span class="inline-block px-1.5 py-0.5 text-[9px] font-semibold bg-gold-500/10 text-gold-500 border border-gold-500/30 rounded uppercase tracking-wider mb-1">
                                                    <?= htmlspecialchars($slide['badge']) ?>
                                                </span>
                                            <?php else: ?>
                                                <span class="text-gray-600 font-italic text-[10px]">None</span>
                                            <?php endif; ?>
                                        </div>
                                        <div class="text-[10px] text-gray-500 flex items-center gap-1">
                                            <i class="fa-solid fa-wand-magic-sparkles text-[9px]"></i> <?= ucfirst($slide['animation_type'] ?? 'fade-up') ?>
                                        </div>
                                    </td>

                                    <!-- Schedule -->
                                    <td class="py-4 px-4 text-[10px] text-gray-400 space-y-0.5">
                                        <?php if ($slide['publish_date']): ?>
                                            <div><span class="text-gray-500 font-semibold uppercase">Start:</span> <?= htmlspecialchars($slide['publish_date']) ?></div>
                                        <?php endif; ?>
                                        <?php if ($slide['expiry_date']): ?>
                                            <div><span class="text-gray-500 font-semibold uppercase">End:</span> <?= htmlspecialchars($slide['expiry_date']) ?></div>
                                        <?php endif; ?>
                                        <?php if (!$slide['publish_date'] && !$slide['expiry_date']): ?>
                                            <div class="text-gray-600 italic">Always Published</div>
                                        <?php endif; ?>
                                    </td>

                                    <!-- Status Toggle -->
                                    <td class="py-4 px-4 text-center">
                                        <button onclick="toggleSlideStatus(<?= $slide['id'] ?>, this)" class="px-2.5 py-1 text-[10px] font-bold rounded uppercase tracking-wider cursor-pointer border transition-all duration-200 <?= $is_active ? 'bg-green-500/15 text-green-400 border-green-500/30 hover:bg-green-500/25' : 'bg-red-500/15 text-red-400 border-red-500/30 hover:bg-red-500/25' ?>">
                                            <?= $is_active ? 'Active' : 'Inactive' ?>
                                        </button>
                                        <?php if ($sched_status): ?>
                                            <div class="text-[8px] font-medium uppercase mt-1 px-1 py-0.5 rounded <?= $sched_status ?>">
                                                Scheduled
                                            </div>
                                        <?php endif; ?>
                                    </td>

                                    <!-- Actions -->
                                    <td class="py-4 px-4 text-right space-x-1.5">
                                        <button onclick="duplicateSlide(<?= $slide['id'] ?>)" class="text-[10px] font-semibold text-teal-400 hover:text-white bg-teal-500/10 border border-teal-500/20 hover:bg-teal-500/20 px-2 py-1.5 rounded transition-all duration-150" title="Duplicate Slide">
                                            <i class="fa-solid fa-copy"></i>
                                        </button>
                                        <a href="index.php?action=edit&id=<?= $slide['id'] ?>" class="text-[10px] font-semibold text-blue-400 hover:text-white bg-blue-500/10 border border-blue-500/20 hover:bg-blue-500/20 px-2 py-1.5 rounded transition-all duration-150 inline-block" title="Edit Slide">
                                            <i class="fa-solid fa-pen"></i>
                                        </a>
                                        <a href="index.php?action=delete&id=<?= $slide['id'] ?>" onclick="return confirm('Are you sure you want to permanently delete this hero slide and its assets?');" class="text-[10px] font-semibold text-red-400 hover:text-white bg-red-500/10 border border-red-500/20 hover:bg-red-500/20 px-2 py-1.5 rounded transition-all duration-150 inline-block" title="Delete Slide">
                                            <i class="fa-solid fa-trash"></i>
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

    <!-- FORM MODE (CREATE OR EDIT) -->
    <?php else: ?>
        <form method="POST" action="index.php?action=<?= $action ?>&id=<?= $id ?>" enctype="multipart/form-data" class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
            
            <?php if ($action === 'edit' && $slide_data): ?>
                <input type="hidden" name="current_desktop_image" value="<?= htmlspecialchars($slide_data['desktop_image']) ?>">
                <input type="hidden" name="current_mobile_image" value="<?= htmlspecialchars($slide_data['mobile_image'] ?? '') ?>">
                <input type="hidden" name="current_player_image" value="<?= htmlspecialchars($slide_data['player_image'] ?? '') ?>">
            <?php endif; ?>

            <!-- LEFT: Slider Content Info (2 columns span) -->
            <div class="lg:col-span-2 space-y-6">
                <div class="bg-charcoal-800 border border-gold-500/10 rounded-xl p-6 space-y-4">
                    <h3 class="text-md font-semibold text-gold-500 uppercase tracking-wider border-b border-gray-700/40 pb-3">Slide Content & Branding</h3>
                    
                    <!-- Title -->
                    <div>
                        <label class="block text-xs font-semibold text-gray-300 uppercase mb-1.5">Slide Title <span class="text-red-500">*</span></label>
                        <input type="text" name="title" required value="<?= htmlspecialchars($slide_data['title'] ?? '') ?>" class="w-full bg-charcoal-900 border border-gray-700 rounded-lg py-2 px-3 text-white text-sm focus:border-gold-500 focus:outline-none" placeholder="e.g. TOTAL GAMING ESPORTS">
                        <p class="text-[10px] text-gray-500 mt-1">To colorize words, enclose them in HTML spans or the template engine will target standard text.</p>
                    </div>

                    <!-- Subtitle & Description -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-gray-300 uppercase mb-1.5">Subtitle</label>
                            <input type="text" name="subtitle" value="<?= htmlspecialchars($slide_data['subtitle'] ?? '') ?>" class="w-full bg-charcoal-900 border border-gray-700 rounded-lg py-2 px-3 text-white text-sm focus:border-gold-500 focus:outline-none" placeholder="e.g. The Black Fleet">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-300 uppercase mb-1.5">Badge</label>
                            <select name="badge" class="w-full bg-charcoal-900 border border-gray-700 rounded-lg py-2 px-3 text-white text-sm focus:border-gold-500 focus:outline-none">
                                <option value="">No Badge</option>
                                <?php foreach (['NEW', 'LIVE', 'CHAMPION', 'TOURNAMENT', 'MERCH', 'EVENT'] as $b_opt): ?>
                                    <option value="<?= $b_opt ?>" <?= (($slide_data['badge'] ?? '') === $b_opt) ? 'selected' : '' ?>><?= $b_opt ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-300 uppercase mb-1.5">Short Description</label>
                        <textarea name="description" rows="3" class="w-full bg-charcoal-900 border border-gray-700 rounded-lg py-2 px-3 text-white text-sm focus:border-gold-500 focus:outline-none" placeholder="Enter secondary slide description text..."><?= htmlspecialchars($slide_data['description'] ?? '') ?></textarea>
                    </div>

                    <!-- Button 1 (Primary) -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 border-t border-gray-700/30 pt-4">
                        <div>
                            <label class="block text-xs font-semibold text-gray-300 uppercase mb-1.5">Primary Button Text (Gold filled)</label>
                            <input type="text" name="button1_text" value="<?= htmlspecialchars($slide_data['button1_text'] ?? '') ?>" class="w-full bg-charcoal-900 border border-gray-700 rounded-lg py-2 px-3 text-white text-sm focus:border-gold-500 focus:outline-none" placeholder="e.g. View Team">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-300 uppercase mb-1.5">Primary Button Link</label>
                            <input type="text" name="button1_link" value="<?= htmlspecialchars($slide_data['button1_link'] ?? '') ?>" class="w-full bg-charcoal-900 border border-gray-700 rounded-lg py-2 px-3 text-white text-sm focus:border-gold-500 focus:outline-none" placeholder="e.g. /team">
                        </div>
                    </div>

                    <!-- Button 2 (Secondary) -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-gray-300 uppercase mb-1.5">Secondary Button Text (Gold outline)</label>
                            <input type="text" name="button2_text" value="<?= htmlspecialchars($slide_data['button2_text'] ?? '') ?>" class="w-full bg-charcoal-900 border border-gray-700 rounded-lg py-2 px-3 text-white text-sm focus:border-gold-500 focus:outline-none" placeholder="e.g. Shop Now">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-300 uppercase mb-1.5">Secondary Button Link</label>
                            <input type="text" name="button2_link" value="<?= htmlspecialchars($slide_data['button2_link'] ?? '') ?>" class="w-full bg-charcoal-900 border border-gray-700 rounded-lg py-2 px-3 text-white text-sm focus:border-gold-500 focus:outline-none" placeholder="e.g. /store">
                        </div>
                    </div>
                </div>

                <!-- Asset File Uploads -->
                <div class="bg-charcoal-800 border border-gold-500/10 rounded-xl p-6 space-y-4">
                    <h3 class="text-md font-semibold text-gold-500 uppercase tracking-wider border-b border-gray-700/40 pb-3">Slide Media Banners</h3>

                    <!-- Desktop & Mobile Image Inputs -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <!-- Desktop Banner -->
                        <div class="space-y-2">
                            <label class="block text-xs font-semibold text-gray-300 uppercase">Desktop Banner <span class="text-red-500">*</span></label>
                            <div class="relative bg-charcoal-900 border border-dashed border-gray-700 rounded-lg p-3 text-center hover:border-gold-500 transition-colors">
                                <input type="file" name="desktop_image" id="desktop_image_input" class="absolute inset-0 opacity-0 cursor-pointer" onchange="previewUpload(this, 'desktop-preview')">
                                <div class="space-y-1 text-xs">
                                    <i class="fa-solid fa-cloud-arrow-up text-xl text-gray-500"></i>
                                    <p class="text-gray-400">Click to upload image</p>
                                    <p class="text-gray-600 font-medium">1920 × 850 px (JPG, PNG, WEBP)</p>
                                </div>
                            </div>
                            
                            <!-- Preview Box -->
                            <div id="desktop-preview" class="h-28 bg-black/60 rounded-lg overflow-hidden border border-gray-800 flex items-center justify-center relative">
                                <?php if (!empty($slide_data['desktop_image'])): ?>
                                    <img src="<?= BASE_URL . '/' . htmlspecialchars($slide_data['desktop_image']) ?>" alt="" class="w-full h-full object-cover">
                                <?php else: ?>
                                    <span class="text-xs text-gray-600 italic">No file selected</span>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Mobile Banner -->
                        <div class="space-y-2">
                            <label class="block text-xs font-semibold text-gray-300 uppercase">Mobile Banner (Optional)</label>
                            <div class="relative bg-charcoal-900 border border-dashed border-gray-700 rounded-lg p-3 text-center hover:border-gold-500 transition-colors">
                                <input type="file" name="mobile_image" id="mobile_image_input" class="absolute inset-0 opacity-0 cursor-pointer" onchange="previewUpload(this, 'mobile-preview')">
                                <div class="space-y-1 text-xs">
                                    <i class="fa-solid fa-mobile-screen text-xl text-gray-500"></i>
                                    <p class="text-gray-400">Click to upload image</p>
                                    <p class="text-gray-600 font-medium">1080 × 1600 px (JPG, PNG, WEBP)</p>
                                </div>
                            </div>
                            
                            <!-- Preview Box -->
                            <div id="mobile-preview" class="h-28 bg-black/60 rounded-lg overflow-hidden border border-gray-800 flex items-center justify-center relative">
                                <?php if (!empty($slide_data['mobile_image'])): ?>
                                    <img src="<?= BASE_URL . '/' . htmlspecialchars($slide_data['mobile_image']) ?>" alt="" class="w-full h-full object-cover">
                                <?php else: ?>
                                    <span class="text-xs text-gray-600 italic">No file selected</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Player PNG overlay -->
                    <div class="border-t border-gray-700/30 pt-4 grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="space-y-2">
                            <label class="block text-xs font-semibold text-gray-300 uppercase">Transparent Player PNG (Optional)</label>
                            <div class="relative bg-charcoal-900 border border-dashed border-gray-700 rounded-lg p-3 text-center hover:border-gold-500 transition-colors">
                                <input type="file" name="player_image" class="absolute inset-0 opacity-0 cursor-pointer" onchange="previewUpload(this, 'player-preview')">
                                <div class="space-y-1 text-xs">
                                    <i class="fa-solid fa-user-ninja text-xl text-gray-500"></i>
                                    <p class="text-gray-400">Click to upload overlay</p>
                                    <p class="text-gray-600 font-medium">Transparent PNG</p>
                                </div>
                            </div>
                            
                            <?php if (!empty($slide_data['player_image'])): ?>
                                <label class="inline-flex items-center gap-2 mt-1 text-[11px] text-red-400 cursor-pointer">
                                    <input type="checkbox" name="clear_player_image" value="1" class="rounded border-gray-700 bg-charcoal-900 text-red-500 focus:ring-0 focus:ring-offset-0">
                                    Remove Current Player PNG
                                </label>
                            <?php endif; ?>
                        </div>

                        <div class="space-y-2">
                            <label class="block text-xs font-semibold text-gray-300 uppercase">Player Placement & Preview</label>
                            <div class="grid grid-cols-2 gap-3">
                                <div>
                                    <select name="player_position" class="w-full bg-charcoal-900 border border-gray-700 rounded-lg py-2 px-3 text-white text-xs focus:border-gold-500 focus:outline-none">
                                        <option value="right" <?= (($slide_data['player_position'] ?? 'right') === 'right') ? 'selected' : '' ?>>Right Side</option>
                                        <option value="center" <?= (($slide_data['player_position'] ?? '') === 'center') ? 'selected' : '' ?>>Center</option>
                                        <option value="left" <?= (($slide_data['player_position'] ?? '') === 'left') ? 'selected' : '' ?>>Left Side</option>
                                    </select>
                                </div>
                                <div id="player-preview" class="h-10 bg-black/60 rounded-lg overflow-hidden border border-gray-800 flex items-center justify-center">
                                    <?php if (!empty($slide_data['player_image'])): ?>
                                        <img src="<?= BASE_URL . '/' . htmlspecialchars($slide_data['player_image']) ?>" alt="" class="h-full object-contain">
                                    <?php else: ?>
                                        <span class="text-[10px] text-gray-600 italic">None</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- RIGHT: Config settings & SEO -->
            <div class="space-y-6">
                <div class="bg-charcoal-800 border border-gold-500/10 rounded-xl p-6 space-y-4">
                    <h3 class="text-md font-semibold text-gold-500 uppercase tracking-wider border-b border-gray-700/40 pb-3">Slide Preferences</h3>

                    <!-- Status -->
                    <div>
                        <label class="block text-xs font-semibold text-gray-300 uppercase mb-1.5">Slide Status</label>
                        <select name="status" class="w-full bg-charcoal-900 border border-gray-700 rounded-lg py-2 px-3 text-white text-sm focus:border-gold-500 focus:outline-none">
                            <option value="active" <?= (($slide_data['status'] ?? 'active') === 'active') ? 'selected' : '' ?>>Active (Visible)</option>
                            <option value="inactive" <?= (($slide_data['status'] ?? '') === 'inactive') ? 'selected' : '' ?>>Inactive (Hidden)</option>
                            <option value="scheduled" <?= (($slide_data['status'] ?? '') === 'scheduled') ? 'selected' : '' ?>>Scheduled (Strict Dates)</option>
                        </select>
                    </div>

                    <!-- Alignment & Animation -->
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-gray-300 uppercase mb-1.5">Text Align</label>
                            <select name="text_position" class="w-full bg-charcoal-900 border border-gray-700 rounded-lg py-2 px-3 text-white text-xs focus:border-gold-500 focus:outline-none">
                                <option value="left" <?= (($slide_data['text_position'] ?? 'left') === 'left') ? 'selected' : '' ?>>Left</option>
                                <option value="center" <?= (($slide_data['text_position'] ?? '') === 'center') ? 'selected' : '' ?>>Center</option>
                                <option value="right" <?= (($slide_data['text_position'] ?? '') === 'right') ? 'selected' : '' ?>>Right</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-300 uppercase mb-1.5">Animation</label>
                            <select name="animation_type" class="w-full bg-charcoal-900 border border-gray-700 rounded-lg py-2 px-3 text-white text-xs focus:border-gold-500 focus:outline-none">
                                <option value="fade-up" <?= (($slide_data['animation_type'] ?? 'fade-up') === 'fade-up') ? 'selected' : '' ?>>Fade Up</option>
                                <option value="slide-left" <?= (($slide_data['animation_type'] ?? '') === 'slide-left') ? 'selected' : '' ?>>Slide Left</option>
                                <option value="slide-right" <?= (($slide_data['animation_type'] ?? '') === 'slide-right') ? 'selected' : '' ?>>Slide Right</option>
                                <option value="zoom" <?= (($slide_data['animation_type'] ?? '') === 'zoom') ? 'selected' : '' ?>>Zoom</option>
                                <option value="typewriter" <?= (($slide_data['animation_type'] ?? '') === 'typewriter') ? 'selected' : '' ?>>Typewriter</option>
                            </select>
                        </div>
                    </div>

                    <!-- Sort Order & Overlay Opacity -->
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-gray-300 uppercase mb-1.5">Overlay (0-1)</label>
                            <input type="number" name="overlay_opacity" step="0.05" min="0" max="1" value="<?= htmlspecialchars($slide_data['overlay_opacity'] ?? 0.55) ?>" class="w-full bg-charcoal-900 border border-gray-700 rounded-lg py-2 px-3 text-white text-xs focus:border-gold-500 focus:outline-none">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-300 uppercase mb-1.5">Slide Order</label>
                            <input type="number" name="sort_order" min="0" value="<?= htmlspecialchars($slide_data['sort_order'] ?? 0) ?>" class="w-full bg-charcoal-900 border border-gray-700 rounded-lg py-2 px-3 text-white text-xs focus:border-gold-500 focus:outline-none">
                        </div>
                    </div>

                    <!-- Scheduled dates -->
                    <div class="border-t border-gray-700/30 pt-3 space-y-3">
                        <span class="block text-xs font-bold text-gold-500 uppercase">Scheduling Settings</span>
                        <div>
                            <label class="block text-[10px] font-semibold text-gray-400 uppercase mb-1">Publish Date & Time (Start)</label>
                            <input type="datetime-local" name="publish_date" value="<?= $slide_data['publish_date'] ? date('Y-m-d\TH:i', strtotime($slide_data['publish_date'])) : '' ?>" class="w-full bg-charcoal-900 border border-gray-700 rounded-lg py-2 px-3 text-white text-xs focus:border-gold-500 focus:outline-none">
                        </div>
                        <div>
                            <label class="block text-[10px] font-semibold text-gray-400 uppercase mb-1">Expiry Date & Time (End)</label>
                            <input type="datetime-local" name="expiry_date" value="<?= $slide_data['expiry_date'] ? date('Y-m-d\TH:i', strtotime($slide_data['expiry_date'])) : '' ?>" class="w-full bg-charcoal-900 border border-gray-700 rounded-lg py-2 px-3 text-white text-xs focus:border-gold-500 focus:outline-none">
                        </div>
                    </div>
                </div>

                <!-- SEO Panel -->
                <div class="bg-charcoal-800 border border-gold-500/10 rounded-xl p-6 space-y-4">
                    <h3 class="text-md font-semibold text-gold-500 uppercase tracking-wider border-b border-gray-700/40 pb-3">SEO Banners Configuration</h3>
                    
                    <div>
                        <label class="block text-xs font-semibold text-gray-300 uppercase mb-1.5">Banners Alt Text (SEO)</label>
                        <input type="text" name="alt_text" value="<?= htmlspecialchars($slide_data['alt_text'] ?? '') ?>" class="w-full bg-charcoal-900 border border-gray-700 rounded-lg py-2.5 px-3 text-white text-xs focus:border-gold-500 focus:outline-none" placeholder="e.g. Total Gaming Esports Championship Roster Banner">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-300 uppercase mb-1.5">Banners Image Title</label>
                        <input type="text" name="image_title" value="<?= htmlspecialchars($slide_data['image_title'] ?? '') ?>" class="w-full bg-charcoal-900 border border-gray-700 rounded-lg py-2.5 px-3 text-white text-xs focus:border-gold-500 focus:outline-none" placeholder="e.g. TG Esports Black Fleet">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-300 uppercase mb-1.5">Meta Description (Slide Specific)</label>
                        <textarea name="meta_description" rows="2" class="w-full bg-charcoal-900 border border-gray-700 rounded-lg py-2 px-3 text-white text-xs focus:border-gold-500 focus:outline-none" placeholder="Enter meta description for search engines..."><?= htmlspecialchars($slide_data['meta_description'] ?? '') ?></textarea>
                    </div>
                </div>

                <!-- Action Button Block -->
                <div class="bg-charcoal-800 border border-gold-500/10 rounded-xl p-4 flex gap-3">
                    <button type="submit" class="flex-1 bg-gold-500 hover:bg-gold-400 text-black font-bold text-xs py-3 rounded-lg cursor-pointer text-center uppercase transition-all duration-150 shadow-md">
                        <?= $action === 'create' ? 'Create Slide' : 'Save Changes' ?>
                    </button>
                    <a href="index.php" class="bg-charcoal-900 border border-gray-700 hover:bg-charcoal-700 text-white font-bold text-xs py-3 px-6 rounded-lg text-center uppercase transition-all duration-150">
                        Cancel
                    </a>
                </div>
            </div>
        </form>
    <?php endif; ?>
</div>

<!-- AJAX and Reordering scripts -->
<script>
function previewUpload(input, previewId) {
    const previewBox = document.getElementById(previewId);
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            previewBox.innerHTML = `<img src="${e.target.result}" class="w-full h-full object-cover">`;
        }
        reader.readAsDataURL(input.files[0]);
    }
}

function toggleSlideStatus(slideId, button) {
    const data = new FormData();
    data.append('action', 'toggle');
    data.append('id', slideId);
    
    fetch('api.php', {
        method: 'POST',
        body: data
    })
    .then(response => response.json())
    .then(res => {
        if (res.success) {
            if (res.status === 'active') {
                button.textContent = 'Active';
                button.className = 'px-2.5 py-1 text-[10px] font-bold rounded uppercase tracking-wider cursor-pointer border transition-all duration-200 bg-green-500/15 text-green-400 border-green-500/30 hover:bg-green-500/25';
            } else {
                button.textContent = 'Inactive';
                button.className = 'px-2.5 py-1 text-[10px] font-bold rounded uppercase tracking-wider cursor-pointer border transition-all duration-200 bg-red-500/15 text-red-400 border-red-500/30 hover:bg-red-500/25';
            }
        } else {
            alert('Failed to update status: ' + res.message);
        }
    })
    .catch(err => {
        console.error(err);
        alert('Network error occurred.');
    });
}

function duplicateSlide(slideId) {
    if (!confirm('Are you sure you want to duplicate this slide? It will be created as inactive.')) {
        return;
    }
    
    const data = new FormData();
    data.append('action', 'duplicate');
    data.append('id', slideId);
    
    fetch('api.php', {
        method: 'POST',
        body: data
    })
    .then(response => response.json())
    .then(res => {
        if (res.success) {
            window.location.reload();
        } else {
            alert('Failed to duplicate: ' + res.message);
        }
    })
    .catch(err => {
        console.error(err);
        alert('Network error occurred.');
    });
}

// HTML5 Drag and Drop Sorting Implementation
document.addEventListener('DOMContentLoaded', () => {
    const sortableList = document.getElementById('sortable-slides');
    if (!sortableList) return;

    let dragEl = null;

    sortableList.addEventListener('dragstart', (e) => {
        // Only trigger drag if clicked on the drag handle bar icon
        if (!e.target.closest('.drag-handle')) {
            e.preventDefault();
            return;
        }
        dragEl = e.target.closest('tr');
        e.dataTransfer.effectAllowed = 'move';
        e.dataTransfer.setData('text/html', dragEl.innerHTML);
        dragEl.classList.add('bg-charcoal-700/50');
    });

    sortableList.addEventListener('dragover', (e) => {
        e.preventDefault();
        e.dataTransfer.dropEffect = 'move';
        const target = e.target.closest('tr');
        if (target && target !== dragEl) {
            const rect = target.getBoundingClientRect();
            const next = (e.clientY - rect.top) / (rect.bottom - rect.top) > 0.5;
            sortableList.insertBefore(dragEl, next ? target.nextSibling : target);
        }
    });

    sortableList.addEventListener('dragend', () => {
        if (dragEl) {
            dragEl.classList.remove('bg-charcoal-700/50');
            saveOrder();
        }
    });

    function saveOrder() {
        const rows = Array.from(sortableList.querySelectorAll('tr'));
        const orderData = rows.map((row, idx) => {
            return {
                id: row.dataset.id,
                sort_order: idx + 1
            };
        });

        const data = new FormData();
        data.append('action', 'reorder');
        data.append('order', JSON.stringify(orderData));

        fetch('api.php', {
            method: 'POST',
            body: data
        })
        .then(response => response.json())
        .then(res => {
            if (!res.success) {
                alert('Failed to save reorder: ' + res.message);
            }
        })
        .catch(err => {
            console.error(err);
            alert('Reorder sync error.');
        });
    }
});
</script>

<?php
require_once __DIR__ . '/../includes/footer.php';
?>
