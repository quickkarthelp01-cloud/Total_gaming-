<?php
// admin/index.php – Battle Archives Gallery Media Manager

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../api/upload.php';

// Enforce permission
require_permission('manage_gallery');

$db = db();
$success_msg = '';
$error_msg = '';

$action = $_GET['action'] ?? 'list';
$id = intval($_GET['id'] ?? 0);

// Handle Toggle Active Status (Quick Action)
if ($action === 'toggle' && $id > 0) {
    try {
        $stmt = $db->prepare("UPDATE gallery SET is_active = 1 - is_active WHERE id = ?");
        $stmt->execute([$id]);
        
        $info_stmt = $db->prepare("SELECT title, is_active FROM gallery WHERE id = ?");
        $info_stmt->execute([$id]);
        $row = $info_stmt->fetch();
        $status_text = $row['is_active'] ? 'enabled' : 'disabled';
        
        log_activity('Toggle Gallery Active', "Toggled media item '" . $row['title'] . "' to $status_text");
        $_SESSION['flash_success'] = "Media status updated successfully.";
    } catch (PDOException $e) {
        $_SESSION['flash_error'] = "Error updating media status: " . $e->getMessage();
    }
    header("Location: index.php");
    exit;
}

// Handle Delete Action
if ($action === 'delete' && $id > 0) {
    try {
        $stmt = $db->prepare("SELECT title, file_url FROM gallery WHERE id = ?");
        $stmt->execute([$id]);
        $item = $stmt->fetch();
        
        if ($item) {
            delete_uploaded_file($item['file_url']);
            
            $del_stmt = $db->prepare("DELETE FROM gallery WHERE id = ?");
            $del_stmt->execute([$id]);
            
            log_activity('Delete Gallery Media', "Deleted media entry: " . $item['title']);
            $_SESSION['flash_success'] = "Media item deleted successfully.";
        }
    } catch (PDOException $e) {
        $_SESSION['flash_error'] = "Error deleting media item: " . $e->getMessage();
    }
    header("Location: index.php");
    exit;
}

// Handle Form Submission (Create / Edit)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($action === 'create' || $action === 'edit')) {
    $title = trim($_POST['title'] ?? '');
    $category = trim($_POST['category'] ?? '');
    $type = $_POST['type'] ?? 'image';
    $video_embed = trim($_POST['video_embed'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $sort_order = intval($_POST['sort_order'] ?? 0);
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    
    if (empty($title) || empty($category)) {
        $error_msg = "Title and Category are required.";
    } else {
        try {
            $file_url = $_POST['current_file'] ?? '';
            $thumbnail_url = $_POST['current_thumbnail'] ?? '';
            
            // Handle image upload if type is image
            if ($type === 'image' && isset($_FILES['media_file']) && $_FILES['media_file']['error'] === UPLOAD_ERR_OK) {
                if (!empty($file_url)) {
                    delete_uploaded_file($file_url);
                }
                
                $upload_res = handle_file_upload($_FILES['media_file'], 'gallery', true);
                if ($upload_res['success']) {
                    $file_url = $upload_res['file_url'];
                    $thumbnail_url = $upload_res['thumbnail_url'];
                } else {
                    throw new Exception("Media upload failed: " . $upload_res['error']);
                }
            }
            
            if ($action === 'create') {
                $stmt = $db->prepare("
                    INSERT INTO gallery (title, category, file_url, thumbnail_url, type, video_embed, description, sort_order, is_active)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([$title, $category, $file_url, $thumbnail_url, $type, $video_embed, $description, $sort_order, $is_active]);
                
                log_activity('Create Gallery Media', "Added media to gallery: $title ($category)");
                $_SESSION['flash_success'] = "Media asset added to gallery successfully.";
            } else {
                $stmt = $db->prepare("
                    UPDATE gallery SET 
                        title = ?, category = ?, file_url = ?, thumbnail_url = ?, type = ?, 
                        video_embed = ?, description = ?, sort_order = ?, is_active = ?
                    WHERE id = ?
                ");
                $stmt->execute([$title, $category, $file_url, $thumbnail_url, $type, $video_embed, $description, $sort_order, $is_active, $id]);
                
                log_activity('Update Gallery Media', "Updated gallery media: $title");
                $_SESSION['flash_success'] = "Gallery media details updated.";
            }
            header("Location: index.php");
            exit;
            
        } catch (Exception $e) {
            $error_msg = $e->getMessage();
        }
    }
}

// Session flash
if (isset($_SESSION['flash_success'])) {
    $success_msg = $_SESSION['flash_success'];
    unset($_SESSION['flash_success']);
}
if (isset($_SESSION['flash_error'])) {
    $error_msg = $_SESSION['flash_error'];
    unset($_SESSION['flash_error']);
}

// Fetch edit data
$media_data = null;
if ($action === 'edit' && $id > 0) {
    $stmt = $db->prepare("SELECT * FROM gallery WHERE id = ?");
    $stmt->execute([$id]);
    $media_data = $stmt->fetch();
    if (!$media_data) {
        $error_msg = "Media asset record not found.";
        $action = 'list';
    }
}

// Fetch categories
$categories = [];
try {
    $stmt = $db->query("SELECT name FROM gallery_categories ORDER BY name ASC");
    $categories = $stmt->fetchAll(PDO::FETCH_COLUMN);
} catch (PDOException $e) {
    // Fail silently
}

// Fetch all gallery items
$gallery_items = [];
if ($action === 'list') {
    $stmt = $db->query("SELECT * FROM gallery ORDER BY sort_order, created_at DESC");
    $gallery_items = $stmt->fetchAll();
}
require_once __DIR__ . '/../includes/header.php';
?>

<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-3xl font-heading text-white tracking-wider">
                <?php if ($action === 'create'): ?>ADD GALLERY ASSET
                <?php elseif ($action === 'edit'): ?>EDIT GALLERY ASSET
                <?php else: ?>GALLERY MANAGER
                <?php endif; ?>
            </h1>
            <p class="text-xs text-gray-400">Manage wallpapers, tournament highlights, matches photos, and video embeds.</p>
        </div>
        <?php if ($action === 'list'): ?>
            <a href="index.php?action=create" class="bg-gold-500 hover:bg-gold-400 text-black font-semibold text-xs py-2.5 px-4 rounded-lg flex items-center gap-2 transition-colors">
                <i class="fa-solid fa-plus"></i> ADD ASSET
            </a>
        <?php else: ?>
            <a href="index.php" class="bg-charcoal-800 border border-gray-700 hover:bg-charcoal-700 text-white text-xs py-2.5 px-4 rounded-lg flex items-center gap-2 transition-colors">
                <i class="fa-solid fa-arrow-left"></i> BACK TO GALLERY
            </a>
        <?php endif; ?>
    </div>

    <!-- Alert notifications -->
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

    <!-- LIST MODE -->
    <?php if ($action === 'list'): ?>
        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-5">
            <?php if (empty($gallery_items)): ?>
                <div class="col-span-full bg-charcoal-800 border border-gold-500/10 rounded-xl p-8 text-center text-gray-500 text-sm">
                    No gallery assets uploaded yet. Click "Add Asset" to start.
                </div>
            <?php else: ?>
                <?php foreach ($gallery_items as $item): ?>
                    <div class="bg-charcoal-800 border border-gold-500/10 rounded-xl overflow-hidden relative group hover:border-gold-500/30 transition-all duration-200">
                        <!-- Media Preview -->
                        <div class="h-40 bg-black flex items-center justify-center overflow-hidden relative">
                            <?php if ($item['type'] === 'video'): ?>
                                <div class="absolute inset-0 bg-black/60 flex items-center justify-center text-white z-10">
                                    <i class="fa-solid fa-circle-play text-4xl text-gold-500"></i>
                                </div>
                                <img src="https://img.youtube.com/vi/<?= htmlspecialchars($item['video_embed']) ?>/hqdefault.jpg" alt="" class="h-full w-full object-cover">
                            <?php elseif (!empty($item['thumbnail_url'])): ?>
                                <img src="<?= BASE_URL . '/' . $item['thumbnail_url'] ?>" alt="" class="h-full w-full object-cover group-hover:scale-105 transition-transform duration-300">
                            <?php else: ?>
                                <i class="fa-solid fa-image text-gray-700 text-3xl"></i>
                            <?php endif; ?>
                            
                            <!-- Badges -->
                            <div class="absolute top-2.5 left-2.5 z-20">
                                <span class="px-2 py-0.5 text-[9px] font-bold text-black bg-gold-500 rounded uppercase tracking-wider">
                                    <?= htmlspecialchars($item['category']) ?>
                                </span>
                            </div>
                            <div class="absolute top-2.5 right-2.5 z-20">
                                <a href="index.php?action=toggle&id=<?= $item['id'] ?>" class="px-2 py-0.5 text-[9px] font-bold rounded uppercase tracking-wider <?= $item['is_active'] ? 'bg-green-500/10 text-green-400 border border-green-500/20' : 'bg-red-500/10 text-red-400 border border-red-500/20' ?>">
                                    <?= $item['is_active'] ? 'Active' : 'Hidden' ?>
                                </a>
                            </div>
                        </div>

                        <!-- Card Body -->
                        <div class="p-4 space-y-2">
                            <h3 class="text-sm font-semibold text-white truncate" title="<?= htmlspecialchars($item['title']) ?>">
                                <?= htmlspecialchars($item['title']) ?>
                            </h3>
                            <p class="text-[10px] text-gray-500 line-clamp-2 leading-relaxed">
                                <?= htmlspecialchars($item['description'] ?? 'No description.') ?>
                            </p>
                        </div>

                        <!-- Hover Action Bar -->
                        <div class="border-t border-gray-700/40 p-3 bg-charcoal-900/60 flex justify-between items-center">
                            <span class="text-[10px] text-gray-500">Order: <?= $item['sort_order'] ?></span>
                            <div class="space-x-1.5">
                                <a href="index.php?action=edit&id=<?= $item['id'] ?>" class="text-[10px] font-semibold text-blue-400 hover:text-white bg-blue-500/10 border border-blue-500/25 px-2 py-1 rounded transition-colors inline-block">
                                    <i class="fa-solid fa-pen"></i> Edit
                                </a>
                                <a href="index.php?action=delete&id=<?= $item['id'] ?>" onclick="return confirm('Are you sure you want to delete this media?')" class="text-[10px] font-semibold text-red-400 hover:text-white bg-red-500/10 border border-red-500/25 px-2 py-1 rounded transition-colors inline-block">
                                    <i class="fa-solid fa-trash-can"></i> Delete
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <!-- CREATE / EDIT FORM -->
    <?php if ($action === 'create' || $action === 'edit'): ?>
        <div class="bg-charcoal-800 border border-gold-500/10 rounded-xl p-6">
            <form action="" method="POST" enctype="multipart/form-data" class="space-y-6">
                <?php if ($action === 'edit'): ?>
                    <input type="hidden" name="current_file" value="<?= htmlspecialchars($media_data['file_url'] ?? '') ?>">
                    <input type="hidden" name="current_thumbnail" value="<?= htmlspecialchars($media_data['thumbnail_url'] ?? '') ?>">
                <?php endif; ?>
                
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                    <div class="md:col-span-2 space-y-5">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                            <div class="sm:col-span-2">
                                <label class="block text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">Asset Title *</label>
                                <input type="text" name="title" value="<?= htmlspecialchars($media_data['title'] ?? '') ?>" required
                                    class="w-full px-4 py-2.5 bg-charcoal-900 border border-gray-700/50 rounded-lg text-white text-sm focus:outline-none focus:border-gold-500">
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">Media Category *</label>
                                <select name="category" required
                                    class="w-full px-4 py-2.5 bg-charcoal-900 border border-gray-700/50 rounded-lg text-white text-sm focus:outline-none focus:border-gold-500">
                                    <option value="">-- Select Category --</option>
                                    <?php foreach ($categories as $cat): ?>
                                        <option value="<?= htmlspecialchars($cat) ?>" <?= (($media_data['category'] ?? '') === $cat) ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($cat) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">Media Type *</label>
                                <select name="type" id="media-type-select" required onchange="toggleMediaType(this.value)"
                                    class="w-full px-4 py-2.5 bg-charcoal-900 border border-gray-700/50 rounded-lg text-white text-sm focus:outline-none focus:border-gold-500">
                                    <option value="image" <?= (($media_data['type'] ?? 'image') === 'image') ? 'selected' : '' ?>>Image File</option>
                                    <option value="video" <?= (($media_data['type'] ?? '') === 'video') ? 'selected' : '' ?>>Video Embed</option>
                                </select>
                            </div>

                            <div id="video-embed-group" class="sm:col-span-2 <?= (($media_data['type'] ?? 'image') === 'image') ? 'hidden' : '' ?>">
                                <label class="block text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">YouTube Video ID *</label>
                                <input type="text" name="video_embed" id="video_embed_input" value="<?= htmlspecialchars($media_data['video_embed'] ?? '') ?>"
                                    class="w-full px-4 py-2.5 bg-charcoal-900 border border-gray-700/50 rounded-lg text-white text-sm focus:outline-none focus:border-gold-500"
                                    placeholder="e.g. dQw4w9WgXcQ (The letters after v= in the YouTube URL)">
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">Sort Order</label>
                                <input type="number" name="sort_order" value="<?= htmlspecialchars($media_data['sort_order'] ?? '0') ?>"
                                    class="w-full px-4 py-2.5 bg-charcoal-900 border border-gray-700/50 rounded-lg text-white text-sm focus:outline-none focus:border-gold-500">
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">Publish Settings</label>
                                <label class="flex items-center gap-2 cursor-pointer pt-2">
                                    <input type="checkbox" name="is_active" value="1" <?= ($action === 'create' || !empty($media_data['is_active'])) ? 'checked' : '' ?>
                                        class="h-4 w-4 rounded border-gray-700 bg-charcoal-900 text-gold-500 focus:ring-0">
                                    <span class="text-xs font-semibold text-gray-300 uppercase tracking-wider">Publish immediately (Visible in Gallery)</span>
                                </label>
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">Brief Caption / Description</label>
                            <textarea name="description" rows="4"
                                class="w-full px-4 py-2.5 bg-charcoal-900 border border-gray-700/50 rounded-lg text-white text-sm focus:outline-none focus:border-gold-500"><?= htmlspecialchars($media_data['description'] ?? '') ?></textarea>
                        </div>
                    </div>

                    <!-- Image Upload Preview (Hidden if type is Video) -->
                    <div id="image-upload-panel" class="space-y-5 <?= (($media_data['type'] ?? 'image') === 'video') ? 'hidden' : '' ?>">
                        <div class="border border-gray-700/50 bg-charcoal-900 rounded-xl p-5 text-center flex flex-col items-center justify-center">
                            <span class="text-xs text-gray-400 font-semibold mb-3 uppercase tracking-wider">Gallery Image File</span>
                            
                            <div class="w-full h-36 bg-black border border-gold-500/20 rounded flex items-center justify-center overflow-hidden mb-4 relative group">
                                <?php if ($action === 'edit' && !empty($media_data['file_url']) && $media_data['type'] === 'image'): ?>
                                    <img id="media-preview" src="<?= BASE_URL . '/' . $media_data['file_url'] ?>" alt="" class="h-full w-full object-cover">
                                <?php else: ?>
                                    <div id="media-placeholder" class="text-center text-gray-600">
                                        <i class="fa-solid fa-cloud-arrow-up text-4xl"></i>
                                        <p class="text-[10px] mt-1.5">No File Chosen</p>
                                    </div>
                                    <img id="media-preview" src="" alt="" class="h-full w-full object-cover hidden">
                                <?php endif; ?>
                            </div>

                            <input type="file" name="media_file" id="media_file" accept=".webp, .png, .jpg, .jpeg" onchange="previewImage(this)"
                                class="w-full bg-charcoal-800 border border-gray-700/50 rounded-lg text-xs text-gray-400 file:py-1.5 file:px-3 file:border-0 file:rounded-l-lg file:bg-gold-500 file:text-black file:font-semibold hover:file:bg-gold-400 cursor-pointer">
                            <p class="text-[9px] text-gray-500 mt-2">WebP, PNG, JPG (Max 20MB). Auto compressed.</p>
                        </div>
                    </div>
                </div>

                <div class="border-t border-gray-700/50 pt-5 flex justify-end gap-3">
                    <a href="index.php" class="bg-charcoal-700 border border-gray-700 text-white text-xs font-semibold py-2.5 px-5 rounded-lg hover:bg-charcoal-600 transition-colors">
                        Cancel
                    </a>
                    <button type="submit" class="bg-gold-500 hover:bg-gold-400 text-black text-xs font-bold py-2.5 px-6 rounded-lg shadow-md transition-colors flex items-center gap-2">
                        <i class="fa-solid fa-circle-check"></i>
                        <span>Save Gallery Asset</span>
                    </button>
                </div>
            </form>
        </div>
    <?php endif; ?>
</div>

<script>
function toggleMediaType(val) {
    const videoGroup = document.getElementById('video-embed-group');
    const imagePanel = document.getElementById('image-upload-panel');
    const videoInput = document.getElementById('video_embed_input');
    
    if (val === 'video') {
        videoGroup.classList.remove('hidden');
        imagePanel.classList.add('hidden');
        videoInput.setAttribute('required', 'required');
    } else {
        videoGroup.classList.add('hidden');
        imagePanel.classList.remove('hidden');
        videoInput.removeAttribute('required');
    }
}

function previewImage(input) {
    const preview = document.getElementById('media-preview');
    const placeholder = document.getElementById('media-placeholder');
    
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            preview.src = e.target.result;
            preview.classList.remove('hidden');
            if (placeholder) {
                placeholder.classList.add('hidden');
            }
        }
        reader.readAsDataURL(input.files[0]);
    }
}
</script>

<?php
require_once __DIR__ . '/../includes/footer.php';
?>
