<?php
// admin/top-fans/achievements.php – Fan Achievements Badge Console
require_once __DIR__ . '/../includes/auth.php';
require_permission('manage_top_fans');
require_once __DIR__ . '/../../config/database.php';

$db = db();
$success_msg = '';
$error_msg = '';

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action_type = $_POST['action_type'] ?? '';
    
    if ($action_type === 'create') {
        $title       = htmlspecialchars(trim($_POST['title'] ?? ''), ENT_QUOTES, 'UTF-8');
        $icon        = htmlspecialchars(trim($_POST['icon'] ?? ''), ENT_QUOTES, 'UTF-8');
        $description = htmlspecialchars(trim($_POST['description'] ?? ''), ENT_QUOTES, 'UTF-8');
        $condition   = htmlspecialchars(trim($_POST['condition'] ?? ''), ENT_QUOTES, 'UTF-8');

        if (!empty($title) && !empty($condition)) {
            try {
                $ins = $db->prepare("INSERT INTO fan_achievements (title, icon, description, `condition`) VALUES (?, ?, ?, ?)");
                $ins->execute([$title, $icon, $description, $condition]);
                log_activity('Create Fan Achievement', "Created badge: $title ($condition)");
                $success_msg = "Achievement Badge '$title' created successfully!";
            } catch (PDOException $e) {
                $error_msg = "Failed to create achievement: " . $e->getMessage();
            }
        } else {
            $error_msg = "Please fill in all required fields.";
        }
    } elseif ($action_type === 'update') {
        $id          = intval($_POST['ach_id'] ?? 0);
        $title       = htmlspecialchars(trim($_POST['title'] ?? ''), ENT_QUOTES, 'UTF-8');
        $icon        = htmlspecialchars(trim($_POST['icon'] ?? ''), ENT_QUOTES, 'UTF-8');
        $description = htmlspecialchars(trim($_POST['description'] ?? ''), ENT_QUOTES, 'UTF-8');
        $condition   = htmlspecialchars(trim($_POST['condition'] ?? ''), ENT_QUOTES, 'UTF-8');

        if ($id > 0 && !empty($title)) {
            try {
                $upd = $db->prepare("UPDATE fan_achievements SET title = ?, icon = ?, description = ?, `condition` = ? WHERE id = ?");
                $upd->execute([$title, $icon, $description, $condition, $id]);
                log_activity('Update Fan Achievement', "Updated badge: $title (ID: $id)");
                $success_msg = "Achievement Badge '$title' updated successfully!";
            } catch (PDOException $e) {
                $error_msg = "Failed to update achievement: " . $e->getMessage();
            }
        }
    } elseif ($action_type === 'delete') {
        $id = intval($_POST['ach_id'] ?? 0);
        if ($id > 0) {
            try {
                $stmt = $db->prepare("SELECT title FROM fan_achievements WHERE id = ?");
                $stmt->execute([$id]);
                $title = $stmt->fetchColumn();

                $del = $db->prepare("DELETE FROM fan_achievements WHERE id = ?");
                $del->execute([$id]);
                log_activity('Delete Fan Achievement', "Deleted badge: $title (ID: $id)");
                $success_msg = "Achievement Badge '$title' deleted successfully.";
            } catch (PDOException $e) {
                $error_msg = "Failed to delete: " . $e->getMessage();
            }
        }
    }
}

// Fetch achievements
$achievements = $db->query("SELECT * FROM fan_achievements ORDER BY id ASC")->fetchAll(PDO::FETCH_ASSOC);

require_once __DIR__ . '/../includes/header.php';
?>

<div class="flex-1 overflow-y-auto bg-charcoal-900 p-6">
    <!-- Header banner -->
    <div class="flex justify-between items-center mb-6">
        <div>
            <h1 class="text-3xl font-heading text-white tracking-wider">FAN ACHIEVEMENTS &amp; BADGES</h1>
            <p class="text-xs text-gray-400">Design unlockable reward badges, configure rule conditions, and upload icons.</p>
        </div>
        <div class="flex gap-3">
            <button onclick="openCreateModal()" class="bg-gold-500 text-black px-4 py-2 rounded-lg text-sm font-semibold hover:bg-gold-600 transition-colors">
                <i class="fa-solid fa-plus mr-2"></i> Create Badge
            </button>
        </div>
    </div>

    <!-- Alert feeds -->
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

    <!-- Achievements grid list -->
    <div class="bg-charcoal-800 border border-gold-500/10 rounded-xl overflow-hidden">
        <div class="p-6 border-b border-gold-500/10">
            <h2 class="text-lg font-bold text-gold-500 font-heading tracking-wide">Available Badges</h2>
        </div>
        
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="border-b border-gold-500/10 text-gold-500 font-heading text-lg bg-charcoal-900/50">
                    <th class="p-4">Badge Detail</th>
                    <th class="p-4">Icon CSS</th>
                    <th class="p-4">Rule Condition Trigger</th>
                    <th class="p-4 text-right">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($achievements as $a): ?>
                    <tr class="border-b border-white/5 hover:bg-white/5 text-gray-300 text-sm">
                        <td class="p-4 flex items-center gap-3">
                            <div class="h-10 w-10 rounded-full bg-charcoal-900 flex items-center justify-center border border-white/5 text-lg">
                                <i class="<?= htmlspecialchars($a['icon']) ?>"></i>
                            </div>
                            <div>
                                <div class="font-bold text-white"><?= htmlspecialchars($a['title']) ?></div>
                                <div class="text-xs text-gray-500"><?= htmlspecialchars($a['description']) ?></div>
                            </div>
                        </td>
                        <td class="p-4 font-mono text-xs text-gray-400"><?= htmlspecialchars($a['icon']) ?></td>
                        <td class="p-4 font-mono text-xs text-gold-500"><?= htmlspecialchars($a['condition']) ?></td>
                        <td class="p-4 text-right flex justify-end gap-2">
                            <button onclick="openEditModal(<?= htmlspecialchars(json_encode($a)) ?>)" class="text-gold-500 hover:text-white font-semibold text-xs border border-gold-500/20 rounded px-3 py-1 hover:bg-gold-500/10 transition-colors">
                                <i class="fa-solid fa-pen-to-square mr-1"></i> Edit
                            </button>
                            <form method="POST" action="" onsubmit="return confirm('Wipe out achievement badge?')">
                                <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?? '' ?>">
                                <input type="hidden" name="action_type" value="delete">
                                <input type="hidden" name="ach_id" value="<?= $a['id'] ?>">
                                <button type="submit" class="text-red-400 hover:text-white font-semibold text-xs border border-red-500/20 rounded px-3 py-1 hover:bg-red-500/10 transition-colors">
                                    <i class="fa-solid fa-trash mr-1"></i> Delete
                                </button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Create / Edit Achievement -->
<div id="ach-modal" class="fixed inset-0 z-50 bg-black/80 backdrop-blur-sm hidden items-center justify-center p-4">
    <div class="bg-charcoal-800 border border-gold-500/20 rounded-2xl w-full max-w-md overflow-hidden shadow-2xl">
        <div class="p-6 border-b border-gold-500/10 flex justify-between items-center">
            <h3 class="text-xl font-heading text-white tracking-wider" id="modal-title-text">Create New Fan Badge</h3>
            <button onclick="closeModal()" class="text-gray-400 hover:text-white"><i class="fa-solid fa-times text-lg"></i></button>
        </div>
        <form method="POST" action="" class="p-6 space-y-4">
            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?? '' ?>">
            <input type="hidden" id="modal-action-type" name="action_type" value="create">
            <input type="hidden" id="modal-ach-id" name="ach_id">
            
            <div>
                <label class="block text-xs font-bold text-gray-400 uppercase tracking-wider mb-2">Badge Title</label>
                <input type="text" id="modal-title" name="title" placeholder="e.g. 🥇 Godlike Ref" class="w-full bg-charcoal-900 border border-white/10 rounded-lg p-3 text-white text-sm focus:border-gold-500 outline-none" required>
            </div>

            <div>
                <label class="block text-xs font-bold text-gray-400 uppercase tracking-wider mb-2">Icon Class CSS (FontAwesome)</label>
                <input type="text" id="modal-icon" name="icon" placeholder="fa-solid fa-crown text-yellow-500" class="w-full bg-charcoal-900 border border-white/10 rounded-lg p-3 text-white text-sm focus:border-gold-500 outline-none" required>
            </div>

            <div>
                <label class="block text-xs font-bold text-gray-400 uppercase tracking-wider mb-2">Description</label>
                <textarea id="modal-description" name="description" rows="3" placeholder="Achieve a win streak of 5..." class="w-full bg-charcoal-900 border border-white/10 rounded-lg p-3 text-white text-sm focus:border-gold-500 outline-none" required></textarea>
            </div>

            <div>
                <label class="block text-xs font-bold text-gray-400 uppercase tracking-wider mb-2">Condition Trigger Identifier</label>
                <input type="text" id="modal-condition" name="condition" placeholder="e.g. first_game, score_2000" class="w-full bg-charcoal-900 border border-white/10 rounded-lg p-3 text-white text-sm focus:border-gold-500 outline-none" required>
            </div>

            <button type="submit" class="w-full bg-gold-500 text-black font-semibold p-3 rounded-lg hover:bg-gold-600 transition-colors">
                <i class="fa-solid fa-save mr-2"></i> Save Badge
            </button>
        </form>
    </div>
</div>

<script>
function openCreateModal() {
    document.getElementById('modal-action-type').value = 'create';
    document.getElementById('modal-title-text').innerText = 'Create New Fan Badge';
    document.getElementById('modal-ach-id').value = '';
    document.getElementById('modal-title').value = '';
    document.getElementById('modal-icon').value = 'fa-solid fa-trophy text-yellow-500';
    document.getElementById('modal-description').value = '';
    document.getElementById('modal-condition').value = '';
    
    showModal();
}

function openEditModal(a) {
    document.getElementById('modal-action-type').value = 'update';
    document.getElementById('modal-title-text').innerText = 'Edit Fan Badge';
    document.getElementById('modal-ach-id').value = a.id;
    document.getElementById('modal-title').value = a.title;
    document.getElementById('modal-icon').value = a.icon;
    document.getElementById('modal-description').value = a.description;
    document.getElementById('modal-condition').value = a.condition;
    
    showModal();
}

function showModal() {
    const modal = document.getElementById('ach-modal');
    modal.classList.remove('hidden');
    modal.classList.add('flex');
}

function closeModal() {
    const modal = document.getElementById('ach-modal');
    modal.classList.add('hidden');
    modal.classList.remove('flex');
}
</script>

<?php
require_once __DIR__ . '/../includes/footer.php';
?>
