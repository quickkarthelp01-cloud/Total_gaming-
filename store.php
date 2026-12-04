<?php
require_once __DIR__ . '/config/site.php';
require_once __DIR__ . '/config/database.php';
$page = 'store';
$page_title = "Captain's Store – Official TG Esports Merchandise";
$page_description = "Gear up with the official Total Gaming Esports merchandise. Explore premium jerseys, bags, bandanas, pants, and finger slips from The Black Fleet.";
$extra_head = '<link rel="stylesheet" href="' . ASSETS_URL . '/css/store.css">';
$extra_scripts = '<script src="' . ASSETS_URL . '/js/store.js" defer></script>';

// Fetch all active products
try {
    $pdo = db();
    $stmt = $pdo->query("SELECT * FROM products WHERE is_active = 1 ORDER BY sort_order ASC, created_at DESC");
    $products = $stmt->fetchAll();
} catch (Exception $e) {
    $products = [];
}

include __DIR__ . '/includes/header.php';
?>

<?php
$banner_title = "CAPTAIN'S STORE";
$banner_tag = "OFFICIAL MERCHANDISE";
$banner_desc = "Wear your allegiance. Gear up with official Total Gaming Esports merchandise. Premium gear for the crew of The Black Fleet.";
$breadcrumbs = ["Store" => ""];
include __DIR__ . '/includes/banner.php';
?>

<!-- ════ STORE LAYOUT ════ -->
<section class="section" style="padding-top:50px;padding-bottom:100px;background:var(--black-2);">
    <div class="container">
        
        <!-- Premium Horizontal Filter Toolbar -->
        <div class="filter-toolbar glass-card" data-aos="fade-up" style="display:flex;align-items:center;justify-content:space-between;gap:20px;padding:20px 28px;border-radius:18px;border:1px solid rgba(245,197,66,0.18);background:rgba(20,20,20,0.65);backdrop-filter:blur(12px);-webkit-backdrop-filter:blur(12px);margin-bottom:44px;flex-wrap:wrap;">
            
            <!-- Search Bar -->
            <div style="position:relative;flex:1;min-width:280px;">
                <i class="fas fa-search" style="position:absolute;left:18px;top:50%;transform:translateY(-50%);color:var(--gold);font-size:0.9rem;opacity:0.85;"></i>
                <input type="text" id="store-search" placeholder="Search official gear..."
                       style="width:100%;padding:12px 18px 12px 46px;background:rgba(255,255,255,0.04);border:1px solid rgba(255,255,255,0.08);border-radius:30px;color:var(--white);font-family:var(--font-body);font-size:0.92rem;outline:none;transition:all 0.3s;box-shadow:inset 0 1px 4px rgba(0,0,0,0.3);"
                       onfocus="this.style.borderColor='var(--gold)';this.style.boxShadow='0 0 10px rgba(245,197,66,0.15)'" onblur="this.style.borderColor='rgba(255,255,255,0.08)';this.style.boxShadow='none'">
            </div>
            
            <!-- Controls Group -->
            <div style="display:flex;align-items:center;gap:16px;flex-wrap:wrap;justify-content:flex-end;">
                <!-- Price Range Filter Dropdown -->
                <div style="display:flex;align-items:center;gap:10px;">
                    <span style="font-size:0.82rem;color:var(--gray-mid);letter-spacing:1px;font-weight:600;">PRICE:</span>
                    <select id="price-filter"
                            style="padding:10px 16px;background:rgba(255,255,255,0.05);border:1px solid rgba(245,197,66,0.15);border-radius:10px;color:var(--white);font-family:var(--font-body);font-size:0.88rem;outline:none;cursor:pointer;min-width:160px;transition:border 0.3s;">
                        <option value="all" style="background:#141414;">All Prices</option>
                        <option value="under-500" style="background:#141414;">Under ₹500</option>
                        <option value="500-1000" style="background:#141414;">₹500 – ₹1,000</option>
                        <option value="1000-2000" style="background:#141414;">₹1,000 – ₹2,000</option>
                        <option value="above-2000" style="background:#141414;">₹2,000+</option>
                    </select>
                </div>

                <!-- Sort By Dropdown -->
                <div style="display:flex;align-items:center;gap:10px;">
                    <span style="font-size:0.82rem;color:var(--gray-mid);letter-spacing:1px;font-weight:600;">SORT:</span>
                    <select id="store-sort"
                            style="padding:10px 16px;background:rgba(255,255,255,0.05);border:1px solid rgba(245,197,66,0.15);border-radius:10px;color:var(--white);font-family:var(--font-body);font-size:0.88rem;outline:none;cursor:pointer;min-width:160px;transition:border 0.3s;">
                        <option value="default" style="background:#141414;">Default Order</option>
                        <option value="price-low" style="background:#141414;">Price: Low → High</option>
                        <option value="price-high" style="background:#141414;">Price: High → Low</option>
                    </select>
                </div>
            </div>
        </div>

        <!-- Info Count Strip -->
        <div data-aos="fade-up" style="display:flex;align-items:center;justify-content:space-between;margin-bottom:28px;flex-wrap:wrap;gap:12px;padding:0 8px;">
            <div style="font-size:0.92rem;color:var(--gray-mid);font-weight:500;">
                Showing <span id="product-count" style="color:var(--gold);font-weight:700;"><?= count($products) ?></span> premium merchandise items
            </div>
            <div style="display:flex;align-items:center;gap:16px;font-size:0.85rem;color:var(--gray-mid);">
                <span><i class="fas fa-shield-alt" style="color:var(--gold);margin-right:6px;"></i> Official TG Merch</span>
                <span style="color:rgba(255,255,255,0.15)">|</span>
                <span><i class="fas fa-truck" style="color:var(--gold);margin-right:6px;"></i> Free Shipping ₹999+</span>
            </div>
        </div>

        <!-- Premium Showcase Products Grid -->
        <div id="products-grid" style="display:grid;grid-template-columns:repeat(auto-fit, minmax(320px, 1fr));gap:32px;">
            <?php foreach ($products as $i => $product):
                $product_images = explode(',', $product['images'] ?? '');
                $main_img = !empty($product_images[0]) ? BASE_URL . '/' . trim($product_images[0]) : '';
                $has_sale = !empty($product['sale_price']) && $product['sale_price'] < $product['price'];
                $display_price = $has_sale ? $product['sale_price'] : $product['price'];
                $discount_pct = $has_sale ? round((1 - $product['sale_price']/$product['price']) * 100) : 0;
            ?>
            <div class="product-card"
                 data-price="<?= $display_price ?>"
                 data-name="<?= htmlspecialchars(strtolower($product['name'])) ?>"
                 data-id="<?= $product['id'] ?>"
                 data-order="<?= $product['sort_order'] ?>"
                 data-aos="fade-up" data-aos-delay="<?= ($i % 3) * 100 ?>"
                 style="background:rgba(25,25,25,0.45);backdrop-filter:blur(16px);-webkit-backdrop-filter:blur(16px);border:1px solid rgba(245,197,66,0.15);border-radius:20px;overflow:hidden;transition:all 0.4s cubic-bezier(0.165, 0.84, 0.44, 1);display:flex;flex-direction:column;justify-content:space-between;height:100%;position:relative;">
                
                <div>
                    <!-- Product Image Section -->
                    <a href="<?= BASE_URL ?>/store/<?= htmlspecialchars($product['slug']) ?>" class="product-img-link" style="display:block;position:relative;background:linear-gradient(135deg,#121212 0%,#1a1a1a 100%);overflow:hidden;aspect-ratio:1.15;display:flex;align-items:center;justify-content:center;">
                        <?php if (!empty($main_img)): ?>
                        <img src="<?= $main_img ?>" alt="<?= htmlspecialchars($product['name']) ?>" loading="lazy" class="store-product-img" style="width:100%;height:100%;object-fit:cover;transition:transform 0.5s ease;">
                        <?php else: ?>
                        <div style="font-size:4.5rem;opacity:0.35;">👕</div>
                        <?php endif; ?>
                        
                        <!-- Sale Badge -->
                        <?php if ($has_sale): ?>
                        <div class="badge badge-red" style="position:absolute;top:16px;left:16px;font-size:0.75rem;padding:5px 12px;font-family:var(--font-heading);letter-spacing:1px;font-weight:700;box-shadow:0 4px 10px rgba(214,40,40,0.3);">SALE –<?= $discount_pct ?>%</div>
                        <?php endif; ?>
                    </a>

                    <!-- Product Body -->
                    <div class="product-body" style="padding:24px;">
                        <!-- Tag/Category -->
                        <div style="font-size:0.72rem;color:var(--gold);letter-spacing:3px;font-weight:700;text-transform:uppercase;margin-bottom:8px;">TG OFFICIAL GEAR</div>
                        
                        <!-- Title Link -->
                        <a href="<?= BASE_URL ?>/store/<?= htmlspecialchars($product['slug']) ?>" style="text-decoration:none;">
                            <h3 class="product-title" style="font-family:var(--font-sub);font-size:1.35rem;font-weight:700;color:var(--white);margin-bottom:10px;line-height:1.3;transition:color 0.2s;"><?= htmlspecialchars($product['name']) ?></h3>
                        </a>

                        <!-- Short Description -->
                        <p style="color:var(--gray);font-size:0.875rem;line-height:1.6;margin-bottom:18px;">
                            <?= htmlspecialchars(mb_strimwidth($product['description'], 0, 95, "...")) ?>
                        </p>
                    </div>
                </div>

                <!-- Footer Section (Price + Action Buttons) -->
                <div style="padding:0 24px 24px;">
                    <!-- Price Row -->
                    <div style="display:flex;align-items:center;gap:12px;margin-bottom:18px;flex-wrap:wrap;">
                        <div style="font-size:1.45rem;font-weight:800;color:var(--gold);font-family:var(--font-heading);">₹<?= number_format($display_price) ?></div>
                        <?php if ($has_sale): ?>
                        <div style="font-size:0.95rem;text-decoration:line-through;color:var(--gray-dark);font-weight:500;">₹<?= number_format($product['price']) ?></div>
                        <div style="font-size:0.75rem;background:rgba(214,40,40,0.12);color:var(--red);padding:2px 8px;border-radius:4px;font-weight:700;"><?= $discount_pct ?>% OFF</div>
                        <?php endif; ?>
                    </div>

                    <!-- Button Controls -->
                    <div style="display:flex;gap:10px;align-items:center;">
                        <!-- View Details -->
                        <a href="<?= BASE_URL ?>/store/<?= htmlspecialchars($product['slug']) ?>" class="btn btn-outline btn-sm" style="flex:1;text-align:center;font-size:0.8rem;letter-spacing:1px;padding:10px 14px;">
                            View Details
                        </a>
                        
                        <!-- Quick Add Cart -->
                        <button class="btn btn-gold btn-sm" style="flex-shrink:0;width:42px;height:42px;display:flex;align-items:center;justify-content:center;border-radius:10px;padding:0;"
                                data-add-cart
                                data-product-id="<?= $product['id'] ?>"
                                data-product-name="<?= htmlspecialchars($product['name']) ?>"
                                data-product-price="<?= $display_price ?>"
                                data-product-image="<?= htmlspecialchars($main_img) ?>">
                            <i class="fas fa-shopping-bag" style="font-size:0.95rem;"></i>
                        </button>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <!-- No results message -->
        <div id="no-products-msg" style="display:none;text-align:center;padding:100px 0;">
            <div style="font-size:4rem;margin-bottom:20px;opacity:0.6;">🔍</div>
            <div style="font-family:'Bebas Neue',sans-serif;font-size:2.5rem;letter-spacing:3px;color:var(--gray-mid);">NO MERCHANDISE FOUND</div>
            <p style="color:var(--gray-dark);margin-top:10px;font-size:1rem;">We couldn't find any products matching your search criteria.</p>
        </div>

    </div>
</section>

<!-- ════ TRUST STRIP ════ -->
<section class="section-sm" style="border-top:1px solid rgba(245,197,66,0.1);background:var(--black);">
    <div class="container">
        <div style="display:grid;grid-template-columns:repeat(auto-fit, minmax(220px, 1fr));gap:24px;text-align:center;">
            <?php
            $trust = [
                ['icon'=>'fa-shield-alt','title'=>'Secure Payment','sub'=>'256-bit SSL encrypted'],
                ['icon'=>'fa-truck','title'=>'Free Shipping','sub'=>'On orders above ₹999'],
                ['icon'=>'fa-undo','title'=>'Easy Returns','sub'=>'7-day hassle-free returns'],
                ['icon'=>'fa-medal','title'=>'Official Merch','sub'=>'100% authentic TG gear'],
            ];
            foreach ($trust as $t): ?>
            <div data-aos="fade-up" style="padding:24px;border-radius:16px;background:rgba(255,255,255,0.02);border:1px solid rgba(245,197,66,0.08);backdrop-filter:blur(8px);-webkit-backdrop-filter:blur(8px);">
                <i class="fas <?= $t['icon'] ?>" style="font-size:1.8rem;color:var(--gold);margin-bottom:12px;display:block;"></i>
                <div style="font-family:var(--font-sub);font-size:1.05rem;color:var(--white);margin-bottom:4px;font-weight:600;"><?= $t['title'] ?></div>
                <div style="font-size:0.8rem;color:var(--gray-mid);"><?= $t['sub'] ?></div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- CSS Styles Embedded -->
<style>
/* Product Cards styling */
.product-card:hover {
    transform: translateY(-8px);
    border-color: rgba(245, 197, 66, 0.48) !important;
    box-shadow: 0 20px 40px rgba(245, 197, 66, 0.12), inset 0 0 15px rgba(245, 197, 66, 0.05) !important;
}
.product-card:hover .store-product-img {
    transform: scale(1.06);
}
.product-title:hover {
    color: var(--gold) !important;
}
/* Responsive toolbar adjustments */
@media (max-width: 768px) {
    .filter-toolbar {
        flex-direction: column !important;
        align-items: stretch !important;
    }
    .filter-toolbar div {
        justify-content: space-between !important;
    }
}
</style>

<?php include __DIR__ . '/includes/chatbot_widget.php'; ?>
<?php include __DIR__ . '/includes/footer.php'; ?>
