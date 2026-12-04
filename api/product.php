<?php
// api/product.php – Retrieve product details in JSON format
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/site.php'; // sets up functions and PDO

try {
    $pdo = db();
    
    // Check if slug or id is provided
    if (isset($_GET['slug']) && !empty(trim($_GET['slug']))) {
        $slug = trim($_GET['slug']);
        $stmt = $pdo->prepare("SELECT * FROM products WHERE slug = ? AND is_active = 1 LIMIT 1");
        $stmt->execute([$slug]);
        $product = $stmt->fetch(PDO::FETCH_ASSOC);
    } elseif (isset($_GET['id']) && intval($_GET['id']) > 0) {
        $id = intval($_GET['id']);
        $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ? AND is_active = 1 LIMIT 1");
        $stmt->execute([$id]);
        $product = $stmt->fetch(PDO::FETCH_ASSOC);
    } else {
        // Retrieve all active products
        $category = $_GET['category'] ?? null;
        $featured = $_GET['featured'] ?? null;
        
        $sql = "SELECT id, name, slug, category, price, sale_price, stock, description, sizes, images, is_featured, sort_order FROM products WHERE is_active = 1";
        $params = [];
        
        if ($category) {
            $sql .= " AND category = ?";
            $params[] = $category;
        }
        if ($featured !== null) {
            $sql .= " AND is_featured = ?";
            $params[] = intval($featured);
        }
        
        $sql .= " ORDER BY sort_order ASC, id DESC";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Format the products images list as array
        foreach ($products as &$p) {
            $p['images_list'] = array_filter(array_map('trim', explode(',', $p['images'] ?? '')));
        }
        
        echo json_encode(['success' => true, 'data' => $products]);
        exit;
    }
    
    if ($product) {
        // Fetch related products (remaining official merchandise, up to 4 items)
        $stmt2 = $pdo->prepare("SELECT id, name, slug, category, price, sale_price, images FROM products WHERE id != ? AND is_active = 1 ORDER BY sort_order ASC LIMIT 4");
        $stmt2->execute([$product['id']]);
        $related = $stmt2->fetchAll(PDO::FETCH_ASSOC);
        
        // Parse sizes & features
        $product['images_list'] = array_filter(array_map('trim', explode(',', $product['images'] ?? '')));
        $product['features_list'] = array_filter(array_map('trim', explode(';', $product['features'] ?? '')));
        
        foreach ($related as &$rel) {
            $rel['images_list'] = array_filter(array_map('trim', explode(',', $rel['images'] ?? '')));
        }
        
        echo json_encode([
            'success' => true,
            'data' => $product,
            'related' => $related
        ]);
    } else {
        http_response_code(404);
        echo json_encode(['success' => false, 'error' => 'Product not found']);
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Server error: ' . $e->getMessage()]);
}
