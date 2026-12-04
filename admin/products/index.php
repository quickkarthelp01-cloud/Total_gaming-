<?php
// admin/index.php – Merch Catalog Products Manager

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../api/upload.php';

// Enforce permission
require_permission('manage_store');

$db = db();
$success_msg = '';
$error_msg = '';

$action = $_GET['action'] ?? 'list';
$id = intval($_GET['id'] ?? 0);

// Helper function to create URL slugs
if (!function_exists('slugify')) {
    function slugify(string $text): string {
        $text = preg_replace('~[^\pL\d]+~u', '-', $text);
        $text = iconv('utf-8', 'us-ascii//TRANSLIT', $text);
        $text = preg_replace('~[^-\w]+~', '', $text);
        $text = trim($text, '-');
        $text = preg_replace('~-+~', '-', $text);
        $text = strtolower($text);
        return empty($text) ? 'n-a' : $text;
    }
}

// Handle Delete
if ($action === 'delete' && $id > 0) {
    try {
        $stmt = $db->prepare("SELECT name, images FROM products WHERE id = ?");
        $stmt->execute([$id]);
        $prod = $stmt->fetch();
        
        if ($prod) {
            delete_uploaded_file($prod['images']);
            $del_stmt = $db->prepare("DELETE FROM products WHERE id = ?");
            $del_stmt->execute([$id]);
            
            log_activity('Delete Product', "Deleted store product catalog item: " . $prod['name']);
            $_SESSION['flash_success'] = "Product deleted successfully.";
        }
    } catch (PDOException $e) {
        $_SESSION['flash_error'] = "Error deleting product: " . $e->getMessage();
    }
    header("Location: index.php");
    exit;
}

// Handle Form Submission (Create / Edit)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($action === 'create' || $action === 'edit')) {
    $name = trim($_POST['name'] ?? '');
    $category = trim($_POST['category'] ?? '');
    $price = floatval($_POST['price'] ?? 0);
    $sale_price = !empty($_POST['sale_price']) ? floatval($_POST['sale_price']) : null;
    $stock = intval($_POST['stock'] ?? 0);
    $sku = trim($_POST['sku'] ?? '');
    $sizes = isset($_POST['sizes_array']) ? implode(',', $_POST['sizes_array']) : 'XS,S,M,L,XL,XXL';
    $tags = trim($_POST['tags'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $is_featured = isset($_POST['is_featured']) ? 1 : 0;
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    $sort_order = intval($_POST['sort_order'] ?? 0);
    
    if (empty($name) || empty($category) || $price <= 0) {
        $error_msg = "Name, Category, and positive Base Price are required.";
    } else {
        try {
            // Check unique name
            $name_check = $db->prepare("SELECT COUNT(*) FROM products WHERE name = ? AND id != ?");
            $name_check->execute([$name, $id]);
            if ($name_check->fetchColumn() > 0) {
                throw new Exception("A product with the name '" . htmlspecialchars($name) . "' already exists.");
            }

            // Check unique SKU
            if (!empty($sku)) {
                $sku_check = $db->prepare("SELECT COUNT(*) FROM products WHERE sku = ? AND id != ?");
                $sku_check->execute([$sku, $id]);
                if ($sku_check->fetchColumn() > 0) {
                    throw new Exception("A product with the SKU '" . htmlspecialchars($sku) . "' already exists.");
                }
            }

            $images = $_POST['current_image'] ?? '';
            
            // Handle image uploader
            if (isset($_FILES['product_image']) && $_FILES['product_image']['error'] === UPLOAD_ERR_OK) {
                if (!empty($images)) {
                    delete_uploaded_file($images);
                }
                
                $upload_res = handle_file_upload($_FILES['product_image'], 'products', true);
                if ($upload_res['success']) {
                    $images = $upload_res['file_url'];
                } else {
                    throw new Exception("Product image upload failed: " . $upload_res['error']);
                }
            }
            
            $slug = slugify($name);
            
            // Ensure unique slug
            $slug_stmt = $db->prepare("SELECT COUNT(*) FROM products WHERE slug = ? AND id != ?");
            $slug_stmt->execute([$slug, $id]);
            if ($slug_stmt->fetchColumn() > 0) {
                $slug .= '-' . time();
            }
            
            if ($action === 'create') {
                $stmt = $db->prepare("
                    INSERT INTO products (name, slug, category, price, sale_price, stock, description, sizes, images, is_featured, is_active, tags, sku, sort_order)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([$name, $slug, $category, $price, $sale_price, $stock, $description, $sizes, $images, $is_featured, $is_active, $tags, $sku, $sort_order]);
                
                log_activity('Create Product', "Created product catalog item: $name");
                $_SESSION['flash_success'] = "Product '$name' added successfully.";
            } else {
                $stmt = $db->prepare("
                    UPDATE products SET 
                        name = ?, slug = ?, category = ?, price = ?, sale_price = ?, stock = ?, 
                        description = ?, sizes = ?, images = ?, is_featured = ?, is_active = ?, 
                        tags = ?, sku = ?, sort_order = ?
                    WHERE id = ?
                ");
                $stmt->execute([$name, $slug, $category, $price, $sale_price, $stock, $description, $sizes, $images, $is_featured, $is_active, $tags, $sku, $sort_order, $id]);
                
                log_activity('Update Product', "Updated product details: $name");
                $_SESSION['flash_success'] = "Product '$name' details updated.";
            }
            header("Location: index.php");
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

// Fetch edit details
$prod_data = null;
if ($action === 'edit' && $id > 0) {
    $stmt = $db->prepare("SELECT * FROM products WHERE id = ?");
    $stmt->execute([$id]);
    $prod_data = $stmt->fetch();
    if (!$prod_data) {
        $error_msg = "Product record not found.";
        $action = 'list';
    }
}

// Fetch categories list
$categories = [];
try {
    $stmt = $db->query("SELECT name FROM product_categories ORDER BY name ASC");
    $categories = $stmt->fetchAll(PDO::FETCH_COLUMN);
} catch (PDOException $e) {
    // Fail silently
}

// Fetch all products
$products = [];
if ($action === 'list') {
    $stmt = $db->query("SELECT * FROM products ORDER BY sort_order, name ASC");
    $products = $stmt->fetchAll();
}
require_once __DIR__ . '/../includes/header.php';
?>

<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-3xl font-heading text-white tracking-wider">
                <?php if ($action === 'create'): ?>ADD STORE PRODUCT
                <?php elseif ($action === 'edit'): ?>EDIT PRODUCT DETAILS
                <?php else: ?>MERCHANDISE CATALOG
                <?php endif; ?>
            </h1>
            <p class="text-xs text-gray-400">Manage apparel sizing, inventories, stock tracking, and pricing.</p>
        </div>
        <?php if ($action === 'list'): ?>
            <a href="index.php?action=create" class="bg-gold-500 hover:bg-gold-400 text-black font-semibold text-xs py-2.5 px-4 rounded-lg flex items-center gap-2 transition-colors">
                <i class="fa-solid fa-plus"></i> ADD PRODUCT
            </a>
        <?php else: ?>
            <a href="index.php" class="bg-charcoal-800 border border-gray-700 hover:bg-charcoal-700 text-white text-xs py-2.5 px-4 rounded-lg flex items-center gap-2 transition-colors">
                <i class="fa-solid fa-arrow-left"></i> BACK TO CATALOG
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
                            <th>Product Name</th>
                            <th>SKU</th>
                            <th>Category</th>
                            <th>Price</th>
                            <th>Sale Price</th>
                            <th>Stock</th>
                            <th>Featured</th>
                            <th>Status</th>
                            <th class="text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($products as $p): ?>
                            <tr>
                                <td class="py-3 px-4">
                                    <div class="h-10 w-10 bg-charcoal-900 border border-gold-500/20 rounded flex items-center justify-center overflow-hidden">
                                        <?php if (!empty($p['images'])): ?>
                                            <img src="<?= BASE_URL . '/' . $p['images'] ?>" alt="" class="h-full w-full object-cover">
                                        <?php else: ?>
                                            <span class="text-lg">👕</span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td class="py-3 px-4 font-bold text-white"><?= htmlspecialchars($p['name']) ?></td>
                                <td class="py-3 px-4 text-gray-300 font-mono text-xs"><?= htmlspecialchars($p['sku'] ?? 'N/A') ?></td>
                                <td class="py-3 px-4 text-gray-300"><?= htmlspecialchars($p['category']) ?></td>
                                <td class="py-3 px-4 font-semibold text-white">₹<?= number_format($p['price'], 2) ?></td>
                                <td class="py-3 px-4 text-gold-500 font-semibold">
                                    <?= $p['sale_price'] ? '₹' . number_format($p['sale_price'], 2) : '<span class="text-gray-600">None</span>' ?>
                                </td>
                                <td class="py-3 px-4">
                                    <span class="font-bold <?= ($p['stock'] <= 5) ? 'text-red-400' : 'text-gray-300' ?>">
                                        <?= $p['stock'] ?> pcs
                                    </span>
                                </td>
                                <td class="py-3 px-4 text-sm">
                                    <?= $p['is_featured'] ? '⭐️ Yes' : 'No' ?>
                                </td>
                                <td class="py-3 px-4 text-xs">
                                    <span class="inline-block px-2 py-0.5 rounded font-semibold uppercase tracking-wider <?= ($p['is_active']) ? 'bg-green-500/10 text-green-400 border border-green-500/20' : 'bg-red-500/10 text-red-400 border border-red-500/20' ?>">
                                        <?= $p['is_active'] ? 'Active' : 'Hidden' ?>
                                    </span>
                                </td>
                                <td class="py-3 px-4 text-right space-x-2">
                                    <a href="index.php?action=edit&id=<?= $p['id'] ?>" class="text-xs text-blue-400 hover:text-white bg-blue-500/10 border border-blue-500/20 hover:bg-blue-500 px-2.5 py-1 rounded transition-colors inline-block">
                                        <i class="fa-solid fa-pen-to-square"></i> Edit
                                    </a>
                                    <a href="index.php?action=delete&id=<?= $p['id'] ?>" onclick="return confirm('Are you sure you want to delete product <?= htmlspecialchars($p['name']) ?>?')" class="text-xs text-red-400 hover:text-white bg-red-500/10 border border-red-500/20 hover:bg-red-500 px-2.5 py-1 rounded transition-colors inline-block">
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
                    <input type="hidden" name="current_image" value="<?= htmlspecialchars($prod_data['images'] ?? '') ?>">
                <?php endif; ?>
                
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                    <!-- Text Details -->
                    <div class="md:col-span-2 space-y-5">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                            <div class="sm:col-span-2">
                                <label class="block text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">Product Name *</label>
                                <input type="text" name="name" value="<?= htmlspecialchars($prod_data['name'] ?? '') ?>" required
                                    class="w-full px-4 py-2.5 bg-charcoal-900 border border-gray-700/50 rounded-lg text-white text-sm focus:outline-none focus:border-gold-500">
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">Category *</label>
                                <select name="category" required
                                    class="w-full px-4 py-2.5 bg-charcoal-900 border border-gray-700/50 rounded-lg text-white text-sm focus:outline-none focus:border-gold-500">
                                    <option value="">-- Select Category --</option>
                                    <?php foreach ($categories as $cat): ?>
                                        <option value="<?= htmlspecialchars($cat) ?>" <?= (($prod_data['category'] ?? '') === $cat) ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($cat) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">SKU Code (Stock Keeping Unit)</label>
                                <input type="text" name="sku" value="<?= htmlspecialchars($prod_data['sku'] ?? '') ?>"
                                    class="w-full px-4 py-2.5 bg-charcoal-900 border border-gray-700/50 rounded-lg text-white text-sm focus:outline-none focus:border-gold-500 font-mono"
                                    placeholder="e.g. TG-JER-BLK-XL">
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">Base Price (INR) *</label>
                                <input type="number" step="0.01" name="price" value="<?= htmlspecialchars($prod_data['price'] ?? '0.00') ?>" required
                                    class="w-full px-4 py-2.5 bg-charcoal-900 border border-gray-700/50 rounded-lg text-white text-sm focus:outline-none focus:border-gold-500">
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">Sale Price (INR, Leave blank if none)</label>
                                <input type="number" step="0.01" name="sale_price" value="<?= htmlspecialchars($prod_data['sale_price'] ?? '') ?>"
                                    class="w-full px-4 py-2.5 bg-charcoal-900 border border-gray-700/50 rounded-lg text-white text-sm focus:outline-none focus:border-gold-500">
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">Stock Inventory count *</label>
                                <input type="number" name="stock" value="<?= htmlspecialchars($prod_data['stock'] ?? '100') ?>" required
                                    class="w-full px-4 py-2.5 bg-charcoal-900 border border-gray-700/50 rounded-lg text-white text-sm focus:outline-none focus:border-gold-500">
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">Display Sort Priority</label>
                                <input type="number" name="sort_order" value="<?= htmlspecialchars($prod_data['sort_order'] ?? '0') ?>"
                                    class="w-full px-4 py-2.5 bg-charcoal-900 border border-gray-700/50 rounded-lg text-white text-sm focus:outline-none focus:border-gold-500">
                            </div>

                            <div class="sm:col-span-2">
                                <label class="block text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">Available Sizes</label>
                                <div class="flex flex-wrap gap-4 pt-1">
                                    <?php 
                                    $current_sizes = explode(',', $prod_data['sizes'] ?? 'XS,S,M,L,XL,XXL');
                                    $size_options = ['XS', 'S', 'M', 'L', 'XL', 'XXL', 'OS (One Size)'];
                                    foreach ($size_options as $sz):
                                    ?>
                                        <label class="flex items-center gap-1.5 cursor-pointer text-sm text-gray-300">
                                            <input type="checkbox" name="sizes_array[]" value="<?= $sz ?>" <?= in_array($sz, $current_sizes) ? 'checked' : '' ?>
                                                class="h-4 w-4 rounded border-gray-700 bg-charcoal-900 text-gold-500 focus:ring-0">
                                            <span><?= $sz ?></span>
                                        </label>
                                    <?php endforeach; ?>
                                </div>
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">Tags / Keywords (Comma-separated)</label>
                                <input type="text" name="tags" value="<?= htmlspecialchars($prod_data['tags'] ?? '') ?>"
                                    class="w-full px-4 py-2.5 bg-charcoal-900 border border-gray-700/50 rounded-lg text-white text-sm focus:outline-none focus:border-gold-500"
                                    placeholder="e.g. jersey, official, black fleet">
                            </div>

                            <div class="grid grid-cols-2 gap-4 pt-2">
                                <label class="flex items-center gap-2 cursor-pointer">
                                    <input type="checkbox" name="is_featured" value="1" <?= (!empty($prod_data['is_featured'])) ? 'checked' : '' ?>
                                        class="h-4 w-4 rounded border-gray-700 bg-charcoal-900 text-gold-500 focus:ring-0">
                                    <span class="text-xs font-semibold text-gray-300 uppercase tracking-wider">Is Featured Item</span>
                                </label>

                                <label class="flex items-center gap-2 cursor-pointer">
                                    <input type="checkbox" name="is_active" value="1" <?= ($action === 'create' || !empty($prod_data['is_active'])) ? 'checked' : '' ?>
                                        class="h-4 w-4 rounded border-gray-700 bg-charcoal-900 text-gold-500 focus:ring-0">
                                    <span class="text-xs font-semibold text-gray-300 uppercase tracking-wider">Product Visibility</span>
                                </label>
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">Product Description / Specifications</label>
                            <textarea name="description" rows="4"
                                class="w-full px-4 py-2.5 bg-charcoal-900 border border-gray-700/50 rounded-lg text-white text-sm focus:outline-none focus:border-gold-500"><?= htmlspecialchars($prod_data['description'] ?? '') ?></textarea>
                        </div>
                    </div>

                    <!-- Image upload -->
                    <div class="space-y-5">
                        <div class="border border-gray-700/50 bg-charcoal-900 rounded-xl p-5 text-center flex flex-col items-center justify-center">
                            <span class="text-xs text-gray-400 font-semibold mb-3 uppercase tracking-wider">Product Photo Cover</span>
                            
                            <div class="w-full h-48 bg-black border border-gold-500/20 rounded flex items-center justify-center overflow-hidden mb-4 relative group">
                                <?php if ($action === 'edit' && !empty($prod_data['images'])): ?>
                                    <img id="prod-preview" src="<?= BASE_URL . '/' . $prod_data['images'] ?>" alt="" class="h-full w-full object-cover">
                                <?php else: ?>
                                    <div id="prod-placeholder" class="text-center text-gray-600">
                                        <i class="fa-solid fa-shirt text-5xl"></i>
                                        <p class="text-[10px] mt-1.5">No File Uploaded</p>
                                    </div>
                                    <img id="prod-preview" src="" alt="" class="h-full w-full object-cover hidden">
                                <?php endif; ?>
                            </div>

                            <input type="file" name="product_image" id="product_image" accept=".webp, .png, .jpg, .jpeg" onchange="previewImage(this)"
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
                        <span>Save Product</span>
                    </button>
                </div>
            </form>
        </div>
    <?php endif; ?>
</div>

<script>
function previewImage(input) {
    const preview = document.getElementById('prod-preview');
    const placeholder = document.getElementById('prod-placeholder');
    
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
