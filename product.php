<?php
require_once __DIR__ . '/config/site.php';
require_once __DIR__ . '/config/database.php';

$slug = $_GET['slug'] ?? '';
$id = intval($_GET['id'] ?? 0);
$product = null;
$related = [];

try {
    $pdo = db();
    if (!empty($slug)) {
        $stmt = $pdo->prepare("SELECT * FROM products WHERE slug = ? AND is_active = 1 LIMIT 1");
        $stmt->execute([$slug]);
        $product = $stmt->fetch();
    } elseif ($id > 0) {
        $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ? AND is_active = 1 LIMIT 1");
        $stmt->execute([$id]);
        $product = $stmt->fetch();
    }

    if ($product) {
        // Fetch related products (remaining official merchandise, up to 4 items)
        $stmt2 = $pdo->prepare("SELECT * FROM products WHERE id != ? AND is_active = 1 ORDER BY sort_order ASC LIMIT 4");
        $stmt2->execute([$product['id']]);
        $related = $stmt2->fetchAll();
    }
} catch (Exception $e) {
    $product = null;
}

// Redirect if product not found
if (!$product) {
    header("Location: " . BASE_URL . "/store");
    exit;
}

$product_images = explode(',', $product['images'] ?? '');
$main_img = !empty($product_images[0]) ? BASE_URL . '/' . trim($product_images[0]) : '';
$has_sale = !empty($product['sale_price']) && $product['sale_price'] < $product['price'];
$display_price = $has_sale ? $product['sale_price'] : $product['price'];
$discount_pct = $has_sale ? round((1 - $product['sale_price']/$product['price']) * 100) : 0;

$page = 'store';
$page_title = htmlspecialchars($product['name']) . " – Captain's Store | TG Esports";
$page_description = htmlspecialchars($product['description']);

// Determine if we show apparel sizes (Jersey and Pant)
$show_sizes = in_array($product['slug'], ['official-jersey', 'official-pant']);
$features = array_filter(explode(';', $product['features'] ?? ''));

include __DIR__ . '/includes/header.php';
?>

<?php
$banner_title = $product['name'];
$banner_tag = "PRODUCT DETAILS";
$banner_desc = $product['description'];
$breadcrumbs = [
    "Store" => BASE_URL . "/store",
    $product['name'] => ""
];
include __DIR__ . '/includes/banner.php';
?>

<!-- ════ PRODUCT DETAIL ════ -->
<section class="section" style="padding-top:20px;padding-bottom:80px;background:var(--black-2);">
    <div class="container">
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:56px;align-items:start;" class="product-detail-grid">

            <!-- LEFT: Image Gallery with Interactive Zoom -->
            <div data-aos="fade-right" class="product-image-sticky">
                <!-- Main Zoom Container -->
                <div class="zoom-container" style="background:linear-gradient(135deg,#121212 0%,#1a1a1a 100%);border:1px solid rgba(245,197,66,0.18);border-radius:20px;overflow:hidden;aspect-ratio:1.1;display:flex;align-items:center;justify-content:center;position:relative;margin-bottom:16px;cursor:zoom-in;box-shadow:0 15px 45px rgba(0,0,0,0.4);">
                    <?php if (!empty($main_img)): ?>
                    <img id="main-product-img" src="<?= $main_img ?>" alt="<?= htmlspecialchars($product['name']) ?>" style="width:100%;height:100%;object-fit:cover;transition:transform 0.1s ease-out;transform-origin:center center;">
                    <?php else: ?>
                    <div style="font-size:6rem;opacity:0.3;">👕</div>
                    <?php endif; ?>
                    
                    <?php if ($has_sale): ?>
                    <div class="badge badge-red" style="position:absolute;top:20px;left:20px;font-size:0.78rem;padding:6px 14px;font-family:var(--font-heading);letter-spacing:1px;font-weight:700;box-shadow:0 4px 10px rgba(214,40,40,0.35);">SALE –<?= $discount_pct ?>%</div>
                    <?php endif; ?>
                </div>
                
                <!-- Thumbnails Showcase -->
                <div style="display:grid;grid-template-columns:repeat(4,1fr);gap:12px;">
                    <?php foreach ($product_images as $index => $img): 
                        $clean_img = trim($img);
                        if (empty($clean_img)) continue;
                        $full_img_url = BASE_URL . '/' . $clean_img;
                    ?>
                    <div class="product-thumb <?= $index === 0 ? 'active' : '' ?>"
                         data-src="<?= $full_img_url ?>"
                         style="aspect-ratio:1.1;background:#141414;border:1px solid <?= $index === 0 ? 'var(--gold)' : 'rgba(255,255,255,0.06)' ?>;border-radius:12px;display:flex;align-items:center;justify-content:center;cursor:pointer;transition:all 0.2s;overflow:hidden;box-shadow:0 4px 10px rgba(0,0,0,0.2);">
                        <img src="<?= $full_img_url ?>" alt="" style="width:100%;height:100%;object-fit:cover;">
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- RIGHT: Product Info Section -->
            <div data-aos="fade-left">
                <!-- Tag -->
                <div style="font-size:0.75rem;letter-spacing:3px;color:var(--gold);font-weight:700;text-transform:uppercase;margin-bottom:12px;">
                    <i class="fas fa-shield-alt"></i> TG OFFICIAL MERCHANDISE
                </div>

                <!-- Name -->
                <h1 style="font-family:'Bebas Neue',sans-serif;font-size:clamp(2.2rem,4vw,3.2rem);letter-spacing:2px;color:var(--white);line-height:1.05;margin-bottom:16px;">
                    <?= htmlspecialchars($product['name']) ?>
                </h1>

                <!-- Rating Placeholder -->
                <div style="display:flex;align-items:center;gap:12px;margin-bottom:24px;">
                    <div style="color:#FFD700;font-size:0.9rem;">
                        <i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i>
                    </div>
                    <span style="color:var(--gray-mid);font-size:0.85rem;font-weight:600;">5.0 / 5.0 Rating</span>
                    <span style="color:rgba(255,255,255,0.15)">|</span>
                    <span style="color:var(--gold);font-size:0.82rem;letter-spacing:1px;font-weight:700;text-transform:uppercase;"><i class="fas fa-bolt"></i> In Stock</span>
                </div>

                <!-- Price Block -->
                <div style="display:flex;align-items:baseline;gap:16px;margin-bottom:28px;padding:20px 24px;background:rgba(245,197,66,0.04);border:1px solid rgba(245,197,66,0.15);border-radius:16px;box-shadow:inset 0 1px 4px rgba(245,197,66,0.02);">
                    <div style="font-size:2.2rem;font-weight:900;color:var(--gold);font-family:'Bebas Neue',sans-serif;letter-spacing:1px;">₹<?= number_format($display_price) ?></div>
                    <?php if ($has_sale): ?>
                    <div style="font-size:1.15rem;text-decoration:line-through;color:var(--gray-dark);font-weight:500;">₹<?= number_format($product['price']) ?></div>
                    <div class="badge badge-red" style="font-size:0.7rem;padding:3px 8px;font-weight:700;"><?= $discount_pct ?>% OFF</div>
                    <?php endif; ?>
                </div>

                <!-- Description -->
                <p style="color:var(--gray);font-size:0.95rem;line-height:1.7;margin-bottom:28px;">
                    <?= htmlspecialchars($product['description']) ?>
                </p>

                <!-- Size Selector (Conditional) -->
                <?php if ($show_sizes): ?>
                <div style="margin-bottom:28px;">
                    <div style="font-size:0.82rem;font-weight:700;color:var(--white);letter-spacing:1px;margin-bottom:12px;display:flex;justify-content:space-between;">
                        <span>SELECT SIZE</span>
                        <span style="color:var(--gold);font-weight:500;">Size Guide</span>
                    </div>
                    <div style="display:flex;gap:10px;flex-wrap:wrap;" id="size-options">
                        <?php foreach (['XS','S','M','L','XL','XXL'] as $sz): ?>
                        <button class="size-btn" data-size="<?= $sz ?>"
                                style="min-width:54px;height:48px;border:1px solid rgba(255,255,255,0.08);border-radius:10px;background:rgba(255,255,255,0.03);color:var(--white);cursor:pointer;font-family:var(--font-sub);font-size:0.92rem;font-weight:600;transition:all 0.2s;">
                            <?= $sz ?>
                        </button>
                        <?php endforeach; ?>
                    </div>
                    <input type="hidden" id="size-select" value="">
                </div>
                <?php endif; ?>

                <!-- Quantity Selector -->
                <div style="margin-bottom:32px;">
                    <div style="font-size:0.82rem;font-weight:700;color:var(--white);letter-spacing:1px;margin-bottom:12px;">QUANTITY</div>
                    <div style="display:flex;align-items:center;background:rgba(255,255,255,0.03);border:1px solid rgba(255,255,255,0.08);border-radius:12px;overflow:hidden;width:fit-content;">
                        <button id="qty-dec" style="width:48px;height:48px;background:transparent;border:none;color:var(--white);cursor:pointer;font-size:1.2rem;transition:background 0.2s;" onmouseover="this.style.background='rgba(255,255,255,0.05)'" onmouseout="this.style.background='transparent'">−</button>
                        <div id="qty-display" style="width:56px;text-align:center;font-weight:700;font-size:1.05rem;color:var(--white);">1</div>
                        <button id="qty-inc" style="width:48px;height:48px;background:transparent;border:none;color:var(--white);cursor:pointer;font-size:1.2rem;transition:background 0.2s;" onmouseover="this.style.background='rgba(255,255,255,0.05)'" onmouseout="this.style.background='transparent'">+</button>
                    </div>
                </div>

                <!-- Action Buttons -->
                <div style="display:flex;gap:16px;margin-bottom:40px;flex-wrap:wrap;">
                    <!-- Add To Cart -->
                    <button class="btn btn-gold btn-lg" style="flex:1.4;min-width:200px;"
                            data-add-cart
                            data-product-id="<?= $product['id'] ?>"
                            data-product-name="<?= htmlspecialchars($product['name']) ?>"
                            data-product-price="<?= $display_price ?>"
                            data-product-image="<?= htmlspecialchars(explode(',', $product['images'])[0]) ?>"
                            data-product-qty="1"
                            id="add-to-cart-btn">
                        <i class="fas fa-shopping-bag" style="margin-right:8px;"></i> Add to Cart
                    </button>
                    
                    <!-- Buy Now -->
                    <a href="#" class="btn btn-outline btn-lg" style="flex:1;min-width:150px;text-align:center;display:flex;align-items:center;justify-content:center;" id="buy-now-btn">
                        <i class="fas fa-bolt" style="margin-right:8px;"></i> Buy Now
                    </a>
                </div>

                <!-- Product Features Highlights -->
                <?php if (!empty($features)): ?>
                <div style="padding:22px 24px;background:rgba(255,255,255,0.02);border-radius:16px;border:1px solid rgba(255,255,255,0.05);margin-bottom:24px;box-shadow:inset 0 1px 4px rgba(0,0,0,0.15);">
                    <div style="font-family:'Bebas Neue',sans-serif;font-size:1rem;letter-spacing:2px;color:var(--gold);margin-bottom:14px;">PRODUCT HIGHLIGHTS</div>
                    <ul style="list-style:none;padding:0;margin:0;display:flex;flex-direction:column;gap:10px;">
                        <?php foreach ($features as $f): ?>
                        <li style="display:flex;align-items:flex-start;gap:12px;font-size:0.875rem;color:var(--gray);line-height:1.4;">
                            <i class="fas fa-check-circle" style="color:var(--gold);font-size:0.85rem;margin-top:3px;flex-shrink:0;"></i>
                            <span><?= htmlspecialchars(trim($f)) ?></span>
                        </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
                <?php endif; ?>

                <!-- Specifications Accordion Block -->
                <div style="display:flex;flex-direction:column;gap:10px;margin-bottom:30px;">
                    <!-- Material Info Accordion -->
                    <?php if (!empty($product['material'])): ?>
                    <div class="accordion-item" style="border:1px solid rgba(255,255,255,0.08);border-radius:12px;overflow:hidden;background:rgba(255,255,255,0.015);">
                        <button class="accordion-trigger" style="width:100%;padding:16px 20px;background:transparent;border:none;color:var(--white);display:flex;justify-content:space-between;align-items:center;cursor:pointer;font-family:var(--font-sub);font-size:0.95rem;font-weight:600;">
                            Material Information
                            <i class="fas fa-chevron-down" style="color:var(--gold);transition:transform 0.3s;font-size:0.8rem;"></i>
                        </button>
                        <div class="accordion-body" style="padding:0 20px 20px;color:var(--gray);font-size:0.88rem;line-height:1.6;display:none;">
                            <?= htmlspecialchars($product['material']) ?>
                        </div>
                    </div>
                    <?php endif; ?>

                    <!-- Care Instructions Accordion -->
                    <?php if (!empty($product['care_instructions'])): ?>
                    <div class="accordion-item" style="border:1px solid rgba(255,255,255,0.08);border-radius:12px;overflow:hidden;background:rgba(255,255,255,0.015);">
                        <button class="accordion-trigger" style="width:100%;padding:16px 20px;background:transparent;border:none;color:var(--white);display:flex;justify-content:space-between;align-items:center;cursor:pointer;font-family:var(--font-sub);font-size:0.95rem;font-weight:600;">
                            Care Instructions
                            <i class="fas fa-chevron-down" style="color:var(--gold);transition:transform 0.3s;font-size:0.8rem;"></i>
                        </button>
                        <div class="accordion-body" style="padding:0 20px 20px;color:var(--gray);font-size:0.88rem;line-height:1.6;display:none;">
                            <?= htmlspecialchars($product['care_instructions']) ?>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- SKU Info -->
                <div style="font-size:0.78rem;color:var(--gray-dark);margin-top:16px;letter-spacing:1px;font-weight:500;">
                    SKU ID: <span style="color:var(--gray-mid);"><?= htmlspecialchars($product['sku'] ?? 'TG-PROD-OFFICIAL') ?></span>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ════ RELATED PRODUCTS SHOWCASE ════ -->
<?php if (!empty($related)): ?>
<section class="section" style="border-top:1px solid rgba(245,197,66,0.12);background:var(--black);padding-top:70px;padding-bottom:90px;">
    <div class="container">
        <div style="text-align:center;margin-bottom:50px;">
            <div class="section-label" data-aos="fade-up" style="justify-content:center;color:var(--gold);">MORE GEAR FROM THE FLEET</div>
            <h2 class="section-title" data-aos="fade-up" data-aos-delay="60" style="font-family:'Bebas Neue',sans-serif;font-size:2.8rem;letter-spacing:2px;color:var(--white);margin-top:8px;">
                RELATED <span style="color:var(--gold);">PRODUCTS</span>
            </h2>
        </div>

        <div style="display:grid;grid-template-columns:repeat(auto-fit, minmax(250px, 1fr));gap:24px;">
            <?php foreach ($related as $index => $rp):
                $rp_images = explode(',', $rp['images'] ?? '');
                $rp_img = !empty($rp_images[0]) ? BASE_URL . '/' . trim($rp_images[0]) : '';
                $rp_sale = !empty($rp['sale_price']) && $rp['sale_price'] < $rp['price'];
                $rp_display_price = $rp_sale ? $rp['sale_price'] : $rp['price'];
            ?>
            <div class="product-card" data-aos="fade-up" data-aos-delay="<?= $index * 80 ?>"
                 style="background:rgba(25,25,25,0.45);backdrop-filter:blur(12px);-webkit-backdrop-filter:blur(12px);border:1px solid rgba(255,255,255,0.06);border-radius:16px;overflow:hidden;transition:all 0.3s ease;display:flex;flex-direction:column;justify-content:space-between;height:100%;">
                
                <div>
                    <!-- Link wrapping image -->
                    <a href="<?= BASE_URL ?>/store/<?= htmlspecialchars($rp['slug']) ?>" style="display:block;background:linear-gradient(135deg,#121212 0%,#1a1a1a 100%);overflow:hidden;aspect-ratio:1.15;display:flex;align-items:center;justify-content:center;position:relative;">
                        <?php if (!empty($rp_img)): ?>
                        <img src="<?= $rp_img ?>" alt="<?= htmlspecialchars($rp['name']) ?>" loading="lazy" style="width:100%;height:100%;object-fit:cover;transition:transform 0.4s ease;" class="rel-product-img">
                        <?php else: ?>
                        <div style="font-size:3.5rem;opacity:0.35;">👕</div>
                        <?php endif; ?>
                        
                        <?php if ($rp_sale): ?>
                        <div class="badge badge-red" style="position:absolute;top:10px;left:10px;font-size:0.65rem;padding:3px 8px;font-family:var(--font-heading);">SALE</div>
                        <?php endif; ?>
                    </a>

                    <!-- Body -->
                    <div style="padding:18px;">
                        <div style="font-size:0.7rem;color:var(--gold);letter-spacing:2px;font-weight:700;margin-bottom:6px;text-transform:uppercase;">TG GEAR</div>
                        <a href="<?= BASE_URL ?>/store/<?= htmlspecialchars($rp['slug']) ?>" style="text-decoration:none;">
                            <h3 style="font-family:var(--font-sub);font-size:1.05rem;font-weight:700;color:var(--white);margin-bottom:8px;line-height:1.3;transition:color 0.2s;" class="product-title"><?= htmlspecialchars($rp['name']) ?></h3>
                        </a>
                    </div>
                </div>

                <!-- Price Row -->
                <div style="padding:0 18px 18px;">
                    <div style="font-size:1.25rem;font-weight:800;color:var(--gold);font-family:'Bebas Neue',sans-serif;letter-spacing:0.5px;">₹<?= number_format($rp_display_price) ?></div>
                    <a href="<?= BASE_URL ?>/store/<?= htmlspecialchars($rp['slug']) ?>" class="btn btn-outline btn-sm btn-full" style="margin-top:12px;font-size:0.75rem;padding:8px 12px;text-align:center;">
                        View Details
                    </a>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- PAGE INTERACTION SCRIPT -->
<script>
document.addEventListener('DOMContentLoaded', () => {
    // Quantity Controls
    let qty = 1;
    const qtyDisplay = document.getElementById('qty-display');
    const addCartBtn = document.getElementById('add-to-cart-btn');

    document.getElementById('qty-dec')?.addEventListener('click', () => {
        if (qty > 1) {
            qty--;
            qtyDisplay.textContent = qty;
            if (addCartBtn) addCartBtn.dataset.productQty = qty;
        }
    });

    document.getElementById('qty-inc')?.addEventListener('click', () => {
        if (qty < 10) {
            qty++;
            qtyDisplay.textContent = qty;
            if (addCartBtn) addCartBtn.dataset.productQty = qty;
        }
    });

    // Size Selection toggles
    const sizeSelect = document.getElementById('size-select');
    const sizeBtns = document.querySelectorAll('.size-btn');

    sizeBtns.forEach(btn => {
        btn.addEventListener('click', () => {
            sizeBtns.forEach(b => {
                b.style.background = 'rgba(255,255,255,0.03)';
                b.style.color = 'var(--white)';
                b.style.borderColor = 'rgba(255,255,255,0.08)';
            });
            btn.style.background = 'rgba(245,197,66,0.15)';
            btn.style.color = 'var(--gold)';
            btn.style.borderColor = 'var(--gold)';
            if (sizeSelect) sizeSelect.value = btn.dataset.size;
        });
    });

    // Add to Cart Validation
    if (addCartBtn) {
        addCartBtn.addEventListener('click', (e) => {
            const showSizes = <?= $show_sizes ? 'true' : 'false' ?>;
            if (showSizes && (!sizeSelect || !sizeSelect.value)) {
                e.preventDefault();
                e.stopPropagation();
                if (typeof TGToast !== 'undefined') {
                    TGToast.show('Please select a size before adding to cart!', 'error');
                } else {
                    alert('Please select a size before adding to cart!');
                }
            }
        });
    }

    // Buy Now Handler
    document.getElementById('buy-now-btn')?.addEventListener('click', (e) => {
        e.preventDefault();
        const showSizes = <?= $show_sizes ? 'true' : 'false' ?>;
        if (showSizes && (!sizeSelect || !sizeSelect.value)) {
            if (typeof TGToast !== 'undefined') {
                TGToast.show('Please select a size before checkout!', 'error');
            } else {
                alert('Please select a size!');
            }
            return;
        }

        // Trigger Add to Cart first, then redirect to checkout after small delay
        if (addCartBtn) addCartBtn.click();
        setTimeout(() => {
            window.location.href = '<?= BASE_URL ?>/checkout';
        }, 350);
    });

    // Accordion Toggle
    document.querySelectorAll('.accordion-trigger').forEach(trigger => {
        trigger.addEventListener('click', () => {
            const body = trigger.nextElementSibling;
            const icon = trigger.querySelector('i');
            const isOpen = body.style.display !== 'none';
            body.style.display = isOpen ? 'none' : 'block';
            if (icon) icon.style.transform = isOpen ? '' : 'rotate(180deg)';
        });
    });

    // Image Gallery Thumbnail Switching
    document.querySelectorAll('.product-thumb').forEach(thumb => {
        thumb.addEventListener('click', () => {
            document.querySelectorAll('.product-thumb').forEach(t => t.style.borderColor = 'rgba(255,255,255,0.06)');
            thumb.style.borderColor = 'var(--gold)';
            const mainImg = document.getElementById('main-product-img');
            if (mainImg) mainImg.src = thumb.dataset.src;
        });
    });

    // Zoom-on-Hover Engine
    const zoomContainer = document.querySelector('.zoom-container');
    const zoomImg = document.getElementById('main-product-img');

    if (zoomContainer && zoomImg) {
        zoomContainer.addEventListener('mousemove', (e) => {
            const rect = zoomContainer.getBoundingClientRect();
            const x = ((e.clientX - rect.left) / rect.width) * 100;
            const y = ((e.clientY - rect.top) / rect.height) * 100;
            zoomImg.style.transformOrigin = `${x}% ${y}%`;
            zoomImg.style.transform = 'scale(1.75)';
        });

        zoomContainer.addEventListener('mouseleave', () => {
            zoomImg.style.transform = 'scale(1)';
            zoomImg.style.transformOrigin = 'center center';
        });
    }
});
</script>

<style>
/* CSS Styles */
.zoom-container {
    box-shadow: 0 12px 30px rgba(0,0,0,0.5);
}
.product-card:hover {
    border-color: rgba(245,197,66,0.3) !important;
    box-shadow: 0 12px 25px rgba(245,197,66,0.08) !important;
}
.product-card:hover .rel-product-img {
    transform: scale(1.05);
}
.product-title:hover {
    color: var(--gold) !important;
}
.product-image-sticky {
    position: sticky;
    top: 100px;
    z-index: 10;
}
@media (max-width: 1024px) {
    .product-image-sticky {
        position: relative !important;
        top: 0 !important;
        z-index: 1 !important;
    }
    .product-detail-grid {
        grid-template-columns: 1fr !important;
        gap: 32px !important;
    }
}
</style>

<?php include __DIR__ . '/includes/footer.php'; ?>
