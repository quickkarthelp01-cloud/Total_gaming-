<?php
// admin/top-fans/games.php – Top Fans Games Control
require_once __DIR__ . '/../includes/auth.php';
require_permission('manage_top_fans');
require_once __DIR__ . '/../../config/database.php';

$db = db();
$success_msg = '';
$error_msg = '';

// Handle POST updates
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $game_id    = intval($_POST['game_id'] ?? 0);
    $name       = htmlspecialchars(trim($_POST['name'] ?? ''), ENT_QUOTES, 'UTF-8');
    $description= htmlspecialchars(trim($_POST['description'] ?? ''), ENT_QUOTES, 'UTF-8');
    $difficulty = htmlspecialchars(trim($_POST['difficulty'] ?? 'Medium'), ENT_QUOTES, 'UTF-8');
    $time_limit = $_POST['time_limit'] !== '' ? intval($_POST['time_limit']) : null;
    $status     = $_POST['status'] === 'Enabled' ? 'Enabled' : 'Disabled';
    $thumbnail  = htmlspecialchars(trim($_POST['thumbnail'] ?? ''), ENT_QUOTES, 'UTF-8');

    // Handle File Upload for Thumbnail
    if (isset($_FILES['thumbnail_file']) && $_FILES['thumbnail_file']['error'] === UPLOAD_ERR_OK) {
        $file_tmp = $_FILES['thumbnail_file']['tmp_name'];
        $file_name = $_FILES['thumbnail_file']['name'];
        $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
        
        $allowed_exts = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
        if (in_array($file_ext, $allowed_exts)) {
            $upload_dir = __DIR__ . '/../../uploads/games/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            $new_file_name = 'game_' . uniqid() . '.' . $file_ext;
            $dest_path = $upload_dir . $new_file_name;
            
            if (move_uploaded_file($file_tmp, $dest_path)) {
                $thumbnail = 'uploads/games/' . $new_file_name;
            } else {
                $error_msg = "Failed to save uploaded image file.";
            }
        } else {
            $error_msg = "Invalid file type. Allowed formats: " . implode(', ', $allowed_exts);
        }
    }

    if ($game_id > 0 && !empty($name) && empty($error_msg)) {
        try {
            $stmt = $db->prepare("
                UPDATE games 
                SET name = ?, description = ?, difficulty = ?, time_limit = ?, status = ?, thumbnail = ?
                WHERE id = ?
            ");
            $stmt->execute([$name, $description, $difficulty, $time_limit, $status, $thumbnail, $game_id]);
            log_activity('Update Top Fan Game', "Updated game: $name (ID: $game_id)");
            $success_msg = "Game '$name' updated successfully!";
        } catch (PDOException $e) {
            $error_msg = "Failed to update game: " . $e->getMessage();
        }
    } elseif (empty($error_msg)) {
        $error_msg = "Invalid inputs provided.";
    }
}

// Fetch all games
$games = $db->query("SELECT * FROM games ORDER BY id ASC")->fetchAll(PDO::FETCH_ASSOC);

require_once __DIR__ . '/../includes/header.php';
?>

<div class="flex-1 overflow-y-auto bg-charcoal-900 p-6">
    <!-- Header banner -->
    <div class="flex justify-between items-center mb-6">
        <div>
            <h1 class="text-3xl font-heading text-white tracking-wider">TOP FANS GAMES</h1>
            <p class="text-xs text-gray-400">Configure enabled browser games, difficulty settings, and thumbnails.</p>
        </div>
        <div class="flex gap-3">
            <a href="leaderboards.php" class="bg-charcoal-800 border border-gold-500/20 text-gold-500 px-4 py-2 rounded-lg text-sm font-semibold hover:bg-gold-500 hover:text-black transition-colors">
                <i class="fa-solid fa-ranking-star mr-2"></i> Leaderboards
            </a>
            <a href="users.php" class="bg-charcoal-800 border border-gold-500/20 text-gold-500 px-4 py-2 rounded-lg text-sm font-semibold hover:bg-gold-500 hover:text-black transition-colors">
                <i class="fa-solid fa-users mr-2"></i> Users
            </a>
        </div>
    </div>

    <!-- Feedback messages -->
    <?php if (!empty($success_msg)): ?>
        <div class="mb-6 p-4 bg-emerald-500/10 border border-emerald-500/30 text-emerald-400 rounded-lg text-sm">
            <i class="fa-solid fa-circle-check mr-2"></i> <?= $success_msg ?>
        </div>
    <?php endif; ?>
    <?php if (!empty($error_msg)): ?>
        <div class="mb-6 p-4 bg-red-500/10 border border-red-500/30 text-red-400 rounded-lg text-sm">
            <i class="fa-solid fa-triangle-exclamation mr-2"></i> <?= $error_msg ?>
        </div>
    <?php endif; ?>

    <!-- Games table -->
    <div class="bg-charcoal-800 border border-gold-500/10 rounded-xl overflow-hidden">
        <div class="p-6 border-b border-gold-500/10 flex justify-between items-center">
            <h2 class="text-lg font-bold text-gold-500">Configured Games</h2>
        </div>
        
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="border-b border-gold-500/10 text-gold-500 font-heading text-lg">
                    <th class="p-4">Game</th>
                    <th class="p-4">Slug</th>
                    <th class="p-4">Difficulty</th>
                    <th class="p-4">Time Limit</th>
                    <th class="p-4">Status</th>
                    <th class="p-4 text-right">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($games as $g): ?>
                    <tr class="border-b border-white/5 hover:bg-white/5 text-gray-300 text-sm">
                        <td class="p-4 flex items-center gap-3">
                            <div class="h-10 w-16 bg-cover bg-center rounded border border-white/10" style="background-image: url('../../<?= $g['thumbnail'] ?>');"></div>
                            <div>
                                <div class="font-bold text-white"><?= htmlspecialchars($g['name']) ?></div>
                                <div class="text-xs text-gray-500 truncate max-w-xs"><?= htmlspecialchars($g['description']) ?></div>
                            </div>
                        </td>
                        <td class="p-4 font-mono text-xs"><?= htmlspecialchars($g['slug']) ?></td>
                        <td class="p-4">
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-bold uppercase
                                <?= $g['difficulty'] === 'Easy' ? 'bg-emerald-500/10 text-emerald-400 border border-emerald-500/20' : 
                                   ($g['difficulty'] === 'Medium' ? 'bg-amber-500/10 text-amber-400 border border-amber-500/20' : 
                                                                    'bg-red-500/10 text-red-400 border border-red-500/20') ?>">
                                <?= htmlspecialchars($g['difficulty']) ?>
                            </span>
                        </td>
                        <td class="p-4"><?= $g['time_limit'] ? $g['time_limit'] . 's' : 'Unlimited' ?></td>
                        <td class="p-4">
                            <span class="px-2 py-0.5 rounded text-xs font-bold uppercase <?= $g['status'] === 'Enabled' ? 'bg-emerald-500 text-black' : 'bg-charcoal-700 text-gray-400' ?>">
                                <?= htmlspecialchars($g['status']) ?>
                            </span>
                        </td>
                        <td class="p-4 text-right">
                            <button onclick="openEditModal(<?= htmlspecialchars(json_encode($g)) ?>)" class="text-gold-500 hover:text-white font-semibold text-xs border border-gold-500/20 rounded px-3 py-1 hover:bg-gold-500/10 transition-colors">
                                <i class="fa-solid fa-pen-to-square mr-1"></i> Edit
                            </button>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Edit Game Modal -->
<div id="edit-modal" class="fixed inset-0 z-50 bg-black/80 backdrop-blur-sm hidden items-center justify-center p-4">
    <div class="bg-charcoal-800 border border-gold-500/20 rounded-2xl w-full max-w-md overflow-hidden shadow-2xl">
        <div class="p-6 border-b border-gold-500/10 flex justify-between items-center">
            <h3 class="text-xl font-heading text-white tracking-wider">Edit Fan Game Details</h3>
            <button onclick="closeEditModal()" class="text-gray-400 hover:text-white"><i class="fa-solid fa-times text-lg"></i></button>
        </div>
        <form method="POST" action="" enctype="multipart/form-data" class="p-6 space-y-4">
            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?? '' ?>">
            <input type="hidden" id="edit-game-id" name="game_id">
            
            <div>
                <label class="block text-xs font-bold text-gray-400 uppercase tracking-wider mb-2">Game Name</label>
                <input type="text" id="edit-name" name="name" class="w-full bg-charcoal-900 border border-white/10 rounded-lg p-3 text-white text-sm focus:border-gold-500 outline-none" required>
            </div>

            <div>
                <label class="block text-xs font-bold text-gray-400 uppercase tracking-wider mb-2">Description</label>
                <textarea id="edit-description" name="description" rows="3" class="w-full bg-charcoal-900 border border-white/10 rounded-lg p-3 text-white text-sm focus:border-gold-500 outline-none" required></textarea>
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-gray-400 uppercase tracking-wider mb-2">Difficulty</label>
                    <select id="edit-difficulty" name="difficulty" class="w-full bg-charcoal-900 border border-white/10 rounded-lg p-3 text-white text-sm focus:border-gold-500 outline-none">
                        <option value="Easy">Easy</option>
                        <option value="Medium">Medium</option>
                        <option value="Hard">Hard</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-gray-400 uppercase tracking-wider mb-2">Time Limit (s)</label>
                    <input type="number" id="edit-time-limit" name="time_limit" placeholder="e.g. 30" class="w-full bg-charcoal-900 border border-white/10 rounded-lg p-3 text-white text-sm focus:border-gold-500 outline-none">
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold text-gray-400 uppercase tracking-wider mb-2">Game Thumbnail</label>
                <div class="flex items-center gap-3">
                    <div id="thumbnail-preview" class="h-20 w-32 bg-cover bg-center rounded-lg border border-white/10 flex-shrink-0" style="background-image: url('');"></div>
                    <div class="flex-grow space-y-2">
                        <div class="relative">
                            <input type="file" id="thumbnail-file" name="thumbnail_file" accept="image/*" class="hidden" onchange="previewSelectedImage(this)">
                            <button type="button" onclick="document.getElementById('thumbnail-file').click()" class="w-full bg-charcoal-900 border border-white/10 text-white rounded-lg p-2.5 text-sm font-semibold hover:bg-gold-500 hover:text-black transition-colors text-center">
                                <i class="fa-solid fa-image mr-1"></i> Choose Image File
                            </button>
                        </div>
                        <div>
                            <input type="text" id="edit-thumbnail" name="thumbnail" placeholder="Or enter manual path..." class="w-full bg-charcoal-900 border border-white/10 rounded-lg p-2 text-white text-xs focus:border-gold-500 outline-none">
                        </div>
                    </div>
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold text-gray-400 uppercase tracking-wider mb-2">Status</label>
                <select id="edit-status" name="status" class="w-full bg-charcoal-900 border border-white/10 rounded-lg p-3 text-white text-sm focus:border-gold-500 outline-none">
                    <option value="Enabled">Enabled</option>
                    <option value="Disabled">Disabled</option>
                </select>
            </div>

            <button type="submit" class="w-full bg-gold-500 text-black font-semibold p-3 rounded-lg hover:bg-gold-600 transition-colors">
                <i class="fa-solid fa-save mr-2"></i> Save Changes
            </button>
        </form>
    </div>
</div>

<script>
function openEditModal(g) {
    document.getElementById('edit-game-id').value = g.id;
    document.getElementById('edit-name').value = g.name;
    document.getElementById('edit-description').value = g.description;
    document.getElementById('edit-difficulty').value = g.difficulty;
    document.getElementById('edit-time-limit').value = g.time_limit || '';
    document.getElementById('edit-thumbnail').value = g.thumbnail;
    document.getElementById('edit-status').value = g.status;
    
    // Clear selected file input on modal open
    document.getElementById('thumbnail-file').value = '';
    
    // Update thumbnail preview
    const preview = document.getElementById('thumbnail-preview');
    if (preview) {
        preview.style.backgroundImage = g.thumbnail ? `url('../../${g.thumbnail}')` : 'none';
    }
    
    const modal = document.getElementById('edit-modal');
    modal.classList.remove('hidden');
    modal.classList.add('flex');
}

function closeEditModal() {
    const modal = document.getElementById('edit-modal');
    modal.classList.add('hidden');
    modal.classList.remove('flex');
}

function previewSelectedImage(input) {
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            const preview = document.getElementById('thumbnail-preview');
            if (preview) {
                preview.style.backgroundImage = `url('${e.target.result}')`;
            }
        }
        reader.readAsDataURL(input.files[0]);
    }
}

document.addEventListener('DOMContentLoaded', () => {
    const manualInput = document.getElementById('edit-thumbnail');
    if (manualInput) {
        manualInput.addEventListener('input', (e) => {
            const preview = document.getElementById('thumbnail-preview');
            if (preview) {
                preview.style.backgroundImage = e.target.value ? `url('../../${e.target.value}')` : 'none';
            }
        });
    }
});
</script>

<?php
require_once __DIR__ . '/../includes/footer.php';
?>
