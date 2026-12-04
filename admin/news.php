<?php
// admin/news.php – Rich News & Blog Post Manager

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../api/upload.php';

// Enforce permission
require_permission('manage_news');

$db = db();
$success_msg = '';
$error_msg = '';

$action = $_GET['action'] ?? 'list';
$id = intval($_GET['id'] ?? 0);

// Helper function to create URL slugs
function slugify(string $text): string {
    $text = preg_replace('~[^\pL\d]+~u', '-', $text);
    $text = iconv('utf-8', 'us-ascii//TRANSLIT', $text);
    $text = preg_replace('~[^-\w]+~', '', $text);
    $text = trim($text, '-');
    $text = preg_replace('~-+~', '-', $text);
    $text = strtolower($text);
    return empty($text) ? 'n-a' : $text;
}

// Handle Delete
if ($action === 'delete' && $id > 0) {
    try {
        $stmt = $db->prepare("SELECT title, image_url FROM news WHERE id = ?");
        $stmt->execute([$id]);
        $post = $stmt->fetch();
        if ($post) {
            delete_uploaded_file($post['image_url']);
            $del_stmt = $db->prepare("DELETE FROM news WHERE id = ?");
            $del_stmt->execute([$id]);
            log_activity('Delete News', "Deleted news article: " . $post['title']);
            $_SESSION['flash_success'] = "News post deleted successfully.";
        }
    } catch (PDOException $e) {
        $_SESSION['flash_error'] = "Error deleting news article: " . $e->getMessage();
    }
    header("Location: news.php");
    exit;
}

// Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($action === 'create' || $action === 'edit')) {
    $title = trim($_POST['title'] ?? '');
    $excerpt = trim($_POST['excerpt'] ?? '');
    $content = trim($_POST['content'] ?? '');
    $status = $_POST['status'] ?? 'Draft';
    
    if (empty($title) || empty($content)) {
        $error_msg = "Title and Content are required fields.";
    } else {
        try {
            $image_url = $_POST['current_image'] ?? '';
            
            // Handle featured image upload
            if (isset($_FILES['featured_image']) && $_FILES['featured_image']['error'] === UPLOAD_ERR_OK) {
                if (!empty($image_url)) {
                    delete_uploaded_file($image_url);
                }
                $upload_res = handle_file_upload($_FILES['featured_image'], 'news', true);
                if ($upload_res['success']) {
                    $image_url = $upload_res['file_url'];
                } else {
                    throw new Exception("Featured image upload failed: " . $upload_res['error']);
                }
            }
            
            $slug = slugify($title);
            
            // Ensure unique slug
            $slug_stmt = $db->prepare("SELECT COUNT(*) FROM news WHERE slug = ? AND id != ?");
            $slug_stmt->execute([$slug, $id]);
            if ($slug_stmt->fetchColumn() > 0) {
                $slug .= '-' . time();
            }
            
            $published_at = null;
            if ($status === 'Published') {
                if ($action === 'edit') {
                    // Check if already published
                    $pub_check = $db->prepare("SELECT published_at FROM news WHERE id = ?");
                    $pub_check->execute([$id]);
                    $curr_pub = $pub_check->fetchColumn();
                    $published_at = $curr_pub ? $curr_pub : date('Y-m-d H:i:s');
                } else {
                    $published_at = date('Y-m-d H:i:s');
                }
            }
            
            if ($action === 'create') {
                $stmt = $db->prepare("
                    INSERT INTO news (title, slug, excerpt, content, image_url, author_id, status, published_at)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([$title, $slug, $excerpt, $content, $image_url, $_SESSION['admin_id'], $status, $published_at]);
                log_activity('Create News', "Published news article: $title");
                $_SESSION['flash_success'] = "Article posted successfully!";
            } else {
                $stmt = $db->prepare("
                    UPDATE news SET 
                        title = ?, slug = ?, excerpt = ?, content = ?, image_url = ?, status = ?, published_at = ?
                    WHERE id = ?
                ");
                $stmt->execute([$title, $slug, $excerpt, $content, $image_url, $status, $published_at, $id]);
                log_activity('Update News', "Updated news article details: $title");
                $_SESSION['flash_success'] = "Article details updated.";
            }
            header("Location: news.php");
            exit;
            
        } catch (Exception $e) {
            $error_msg = $e->getMessage();
        }
    }
}

// Session flashes
if (isset($_SESSION['flash_success'])) {
    $success_msg = $_SESSION['flash_success'];
    unset($_SESSION['flash_success']);
}
if (isset($_SESSION['flash_error'])) {
    $error_msg = $_SESSION['flash_error'];
    unset($_SESSION['flash_error']);
}

// Fetch edit data
$post_data = null;
if ($action === 'edit' && $id > 0) {
    $stmt = $db->prepare("SELECT * FROM news WHERE id = ?");
    $stmt->execute([$id]);
    $post_data = $stmt->fetch();
    if (!$post_data) {
        $error_msg = "Article not found.";
        $action = 'list';
    }
}

// Fetch all posts
$posts = [];
if ($action === 'list') {
    $stmt = $db->query("
        SELECT n.*, a.username as author_name 
        FROM news n
        LEFT JOIN admins a ON n.author_id = a.id
        ORDER BY n.created_at DESC
    ");
    $posts = $stmt->fetchAll();
}
require_once __DIR__ . '/includes/header.php';
?>

<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-3xl font-heading text-white tracking-wider">
                <?php if ($action === 'create'): ?>PUBLISH NEW ARTICLE
                <?php elseif ($action === 'edit'): ?>EDIT NEWS POST
                <?php else: ?>NEWS &amp; BLOG ARTICLES
                <?php endif; ?>
            </h1>
            <p class="text-xs text-gray-400">Post tournament updates, sponsor announcements, and news updates.</p>
        </div>
        <?php if ($action === 'list'): ?>
            <a href="news.php?action=create" class="bg-gold-500 hover:bg-gold-400 text-black font-semibold text-xs py-2.5 px-4 rounded-lg flex items-center gap-2 transition-colors">
                <i class="fa-solid fa-plus"></i> NEW ARTICLE
            </a>
        <?php else: ?>
            <a href="news.php" class="bg-charcoal-800 border border-gray-700 hover:bg-charcoal-700 text-white text-xs py-2.5 px-4 rounded-lg flex items-center gap-2 transition-colors">
                <i class="fa-solid fa-arrow-left"></i> BACK TO ARTICLES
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
        <div class="bg-charcoal-800 border border-gold-500/10 rounded-xl p-6">
            <div class="overflow-x-auto">
                <table class="admin-table w-full text-left border-collapse">
                    <thead>
                        <tr>
                            <th>Cover</th>
                            <th>Article Title</th>
                            <th>Author</th>
                            <th>Status</th>
                            <th>Published Date</th>
                            <th class="text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($posts as $post): ?>
                            <tr>
                                <td class="py-3 px-4">
                                    <div class="h-10 w-16 bg-charcoal-900 border border-gold-500/20 rounded flex items-center justify-center overflow-hidden">
                                        <?php if (!empty($post['image_url'])): ?>
                                            <img src="<?= BASE_URL . '/' . $post['image_url'] ?>" alt="" class="h-full w-full object-cover">
                                        <?php else: ?>
                                            <i class="fa-solid fa-newspaper text-gray-700"></i>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td class="py-3 px-4 font-bold text-white max-w-xs truncate" title="<?= htmlspecialchars($post['title']) ?>">
                                    <?= htmlspecialchars($post['title']) ?>
                                </td>
                                <td class="py-3 px-4 text-gray-300"><?= htmlspecialchars($post['author_name'] ?? 'System') ?></td>
                                <td class="py-3 px-4 text-xs">
                                    <span class="inline-block px-2 py-0.5 rounded font-semibold uppercase tracking-wider <?= ($post['status'] === 'Published') ? 'bg-green-500/10 text-green-400 border border-green-500/20' : 'bg-amber-500/10 text-amber-400 border border-amber-500/20' ?>">
                                        <?= htmlspecialchars($post['status']) ?>
                                    </span>
                                </td>
                                <td class="py-3 px-4 text-gray-400 text-sm">
                                    <?= $post['published_at'] ? date('d M Y H:i', strtotime($post['published_at'])) : '<span class="text-gray-600">Unpublished</span>' ?>
                                </td>
                                <td class="py-3 px-4 text-right space-x-2">
                                    <a href="news.php?action=edit&id=<?= $post['id'] ?>" class="text-xs text-blue-400 hover:text-white bg-blue-500/10 border border-blue-500/20 hover:bg-blue-500 px-2.5 py-1 rounded transition-colors inline-block">
                                        <i class="fa-solid fa-pen-to-square"></i> Edit
                                    </a>
                                    <a href="news.php?action=delete&id=<?= $post['id'] ?>" onclick="return confirm('Are you sure you want to delete this article? This cannot be undone.')" class="text-xs text-red-400 hover:text-white bg-red-500/10 border border-red-500/20 hover:bg-red-500 px-2.5 py-1 rounded transition-colors inline-block">
                                        <i class="fa-solid fa-trash-can"></i> Delete
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>

    <!-- CREATE / EDIT MODE -->
    <?php if ($action === 'create' || $action === 'edit'): ?>
        <div class="bg-charcoal-800 border border-gold-500/10 rounded-xl p-6">
            <form action="" method="POST" enctype="multipart/form-data" class="space-y-6">
                <?php if ($action === 'edit'): ?>
                    <input type="hidden" name="current_image" value="<?= htmlspecialchars($post_data['image_url'] ?? '') ?>">
                <?php endif; ?>
                
                <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                    <!-- Title and content (Left) -->
                    <div class="lg:col-span-2 space-y-5">
                        <div>
                            <label class="block text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">Article Title *</label>
                            <input type="text" name="title" value="<?= htmlspecialchars($post_data['title'] ?? '') ?>" required
                                class="w-full px-4 py-2.5 bg-charcoal-900 border border-gray-700/50 rounded-lg text-white text-sm focus:outline-none focus:border-gold-500">
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">Short Excerpt / Summary</label>
                            <input type="text" name="excerpt" value="<?= htmlspecialchars($post_data['excerpt'] ?? '') ?>"
                                class="w-full px-4 py-2.5 bg-charcoal-900 border border-gray-700/50 rounded-lg text-white text-sm focus:outline-none focus:border-gold-500"
                                placeholder="A brief one-sentence hook for the article card.">
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">Article Body Content * (HTML Allowed)</label>
                            <textarea name="content" rows="12" required
                                class="w-full px-4 py-3 bg-charcoal-900 border border-gray-700/50 rounded-lg text-white text-sm font-mono focus:outline-none focus:border-gold-500"><?= htmlspecialchars($post_data['content'] ?? '') ?></textarea>
                            <p class="text-[10px] text-gray-500 mt-1">Write body content. You can write paragraphs, headings, list tags, and standard HTML blocks.</p>
                        </div>
                    </div>

                    <!-- Meta and image (Right) -->
                    <div class="space-y-6">
                        <!-- Publishing Panel -->
                        <div class="border border-gray-700/50 bg-charcoal-900 rounded-xl p-5 space-y-4">
                            <h3 class="text-xs font-semibold text-white uppercase tracking-wider border-b border-gray-700/50 pb-2">Publish Console</h3>
                            
                            <div>
                                <label class="block text-[10px] font-semibold text-gray-400 uppercase tracking-wider mb-1.5">Ranks &amp; Status</label>
                                <select name="status"
                                    class="w-full px-3 py-2 bg-charcoal-800 border border-gray-700/50 rounded text-white text-xs focus:outline-none focus:border-gold-500">
                                    <option value="Draft" <?= (($post_data['status'] ?? '') === 'Draft') ? 'selected' : '' ?>>Draft Mode</option>
                                    <option value="Published" <?= (($post_data['status'] ?? '') === 'Published') ? 'selected' : '' ?>>Published / Live</option>
                                </select>
                            </div>
                        </div>

                        <!-- Cover Image Uploader -->
                        <div class="border border-gray-700/50 bg-charcoal-900 rounded-xl p-5 text-center flex flex-col items-center justify-center">
                            <span class="text-xs text-gray-400 font-semibold mb-3 uppercase tracking-wider">Featured Image Cover</span>
                            
                            <div class="w-full h-36 bg-black border border-gold-500/20 rounded flex items-center justify-center overflow-hidden mb-4 relative group">
                                <?php if ($action === 'edit' && !empty($post_data['image_url'])): ?>
                                    <img id="cover-preview" src="<?= BASE_URL . '/' . $post_data['image_url'] ?>" alt="" class="h-full w-full object-cover">
                                <?php else: ?>
                                    <div id="cover-placeholder" class="text-center text-gray-600">
                                        <i class="fa-solid fa-images text-4xl"></i>
                                        <p class="text-[10px] mt-1.5">No Cover Uploaded</p>
                                    </div>
                                    <img id="cover-preview" src="" alt="" class="h-full w-full object-cover hidden">
                                <?php endif; ?>
                            </div>

                            <input type="file" name="featured_image" id="featured_image" accept=".webp, .png, .jpg, .jpeg" onchange="previewImage(this)"
                                class="w-full bg-charcoal-800 border border-gray-700/50 rounded-lg text-xs text-gray-400 file:py-1.5 file:px-3 file:border-0 file:rounded-l-lg file:bg-gold-500 file:text-black file:font-semibold hover:file:bg-gold-400 cursor-pointer">
                            <p class="text-[9px] text-gray-500 mt-2">WebP, PNG, JPG (Max 20MB). Auto compressed.</p>
                        </div>
                    </div>
                </div>

                <div class="border-t border-gray-700/50 pt-5 flex justify-end gap-3">
                    <a href="news.php" class="bg-charcoal-700 border border-gray-700 text-white text-xs font-semibold py-2.5 px-5 rounded-lg hover:bg-charcoal-600 transition-colors">
                        Cancel
                    </a>
                    <button type="submit" class="bg-gold-500 hover:bg-gold-400 text-black text-xs font-bold py-2.5 px-6 rounded-lg shadow-md transition-colors flex items-center gap-2">
                        <i class="fa-solid fa-circle-check"></i>
                        <span>Save Article</span>
                    </button>
                </div>
            </form>
        </div>
    <?php endif; ?>
</div>

<script>
function previewImage(input) {
    const preview = document.getElementById('cover-preview');
    const placeholder = document.getElementById('cover-placeholder');
    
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
require_once __DIR__ . '/includes/footer.php';
?>
