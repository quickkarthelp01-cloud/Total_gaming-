// assets/js/cart.js – TG Captain's Store Cart Module

'use strict';

const TGCart = {
    storageKey: 'tg_cart',

    get() {
        try { return JSON.parse(localStorage.getItem(this.storageKey) || '[]'); }
        catch { return []; }
    },

    save(cart) {
        localStorage.setItem(this.storageKey, JSON.stringify(cart));
        this.updateBadge();
        this.updateCartUI();
    },

    add(product) {
        const cart = this.get();
        const key = `${product.id}-${product.size || 'default'}`;
        const idx = cart.findIndex(i => i.key === key);
        if (idx >= 0) {
            cart[idx].qty = Math.min(cart[idx].qty + (product.qty || 1), 10);
        } else {
            cart.push({ ...product, key, qty: product.qty || 1 });
        }
        this.save(cart);
        if (typeof TGToast !== 'undefined') {
            TGToast.show(`${product.name} added to cart!`, 'cart');
        }
    },

    remove(key) {
        const cart = this.get().filter(i => i.key !== key);
        this.save(cart);
    },

    updateQty(key, qty) {
        const cart = this.get();
        const idx = cart.findIndex(i => i.key === key);
        if (idx >= 0) {
            if (qty <= 0) { cart.splice(idx, 1); }
            else { cart[idx].qty = Math.min(qty, 10); }
        }
        this.save(cart);
    },

    clear() {
        localStorage.removeItem(this.storageKey);
        this.updateBadge();
        this.updateCartUI();
    },

    getTotal() {
        return this.get().reduce((sum, i) => sum + (parseFloat(i.price) * i.qty), 0);
    },

    getCount() {
        return this.get().reduce((sum, i) => sum + i.qty, 0);
    },

    updateBadge() {
        const badge = document.getElementById('cart-badge');
        const count = this.getCount();
        if (badge) {
            badge.textContent = count;
            badge.style.display = count > 0 ? 'flex' : 'none';
        }
    },

    updateCartUI() {
        const cartList = document.getElementById('cart-items-list');
        if (!cartList) return;

        const cart = this.get();
        if (cart.length === 0) {
            cartList.innerHTML = this.emptyCartHTML();
            this.updateTotals();
            return;
        }

        cartList.innerHTML = cart.map(item => this.cartItemHTML(item)).join('');

        // Bind qty buttons
        cartList.querySelectorAll('.cart-qty-btn').forEach(btn => {
            btn.addEventListener('click', () => {
                const key = btn.dataset.key;
                const action = btn.dataset.action;
                const item = cart.find(i => i.key === key);
                if (!item) return;
                if (action === 'inc') this.updateQty(key, item.qty + 1);
                if (action === 'dec') this.updateQty(key, item.qty - 1);
            });
        });

        // Bind remove buttons
        cartList.querySelectorAll('.cart-remove-btn').forEach(btn => {
            btn.addEventListener('click', () => this.remove(btn.dataset.key));
        });

        this.updateTotals();
    },

    cartItemHTML(item) {
        const subtotal = (parseFloat(item.price) * item.qty).toFixed(2);
        const imgSrc = item.image || '';

        return `
        <div class="cart-item" data-key="${item.key}">
            <div class="cart-item-img-wrap">
                ${imgSrc
                    ? `<img src="${imgSrc}" alt="${item.name}" class="cart-item-img" loading="lazy">`
                    : `<div class="cart-item-img" style="display:flex;align-items:center;justify-content:center;font-size:2rem;">🏴‍☠️</div>`
                }
            </div>
            <div class="cart-item-details" style="flex:1;">
                <div style="font-weight:600;font-size:0.9rem;color:var(--white);margin-bottom:4px;">${item.name}</div>
                ${item.size ? `<div style="font-size:0.75rem;color:var(--gray-mid);">Size: ${item.size}</div>` : ''}
                <div style="font-size:0.75rem;color:var(--gold);font-weight:700;margin:6px 0;">₹${parseFloat(item.price).toFixed(2)}</div>
                <div style="display:flex;align-items:center;gap:12px;margin-top:8px;">
                    <div class="cart-qty-control">
                        <button class="cart-qty-btn" data-key="${item.key}" data-action="dec">−</button>
                        <div class="cart-qty-num">${item.qty}</div>
                        <button class="cart-qty-btn" data-key="${item.key}" data-action="inc">+</button>
                    </div>
                    <button class="cart-remove-btn" data-key="${item.key}" style="font-size:0.75rem;color:var(--red);cursor:pointer;background:none;border:none;">Remove</button>
                </div>
            </div>
            <div style="font-weight:700;color:var(--gold);font-size:0.95rem;white-space:nowrap;">₹${subtotal}</div>
        </div>`;
    },

    emptyCartHTML() {
        return `
        <div style="text-align:center;padding:80px 0;">
            <div style="font-size:4rem;margin-bottom:16px;">🛍️</div>
            <div style="font-family:var(--font-heading);font-size:2rem;letter-spacing:2px;color:var(--gray-mid);margin-bottom:8px;">YOUR CART IS EMPTY</div>
            <p style="color:var(--gray-dark);margin-bottom:24px;">Visit the Captain's Store to gear up.</p>
            <a href="store" class="btn btn-gold">Explore Store</a>
        </div>`;
    },

    updateTotals() {
        const cart = this.get();
        const subtotal = this.getTotal();
        const couponDiscount = parseFloat(sessionStorage.getItem('tg_coupon_discount') || '0');
        const shipping = subtotal > 0 ? (subtotal >= 999 ? 0 : 99) : 0;
        const total = Math.max(subtotal - couponDiscount + shipping, 0);

        const set = (id, val) => {
            const el = document.getElementById(id);
            if (el) el.textContent = val;
        };

        set('cart-subtotal', `₹${subtotal.toFixed(2)}`);
        set('cart-discount', couponDiscount > 0 ? `-₹${couponDiscount.toFixed(2)}` : '—');
        set('cart-shipping', shipping === 0 ? 'FREE' : `₹${shipping.toFixed(2)}`);
        set('cart-total', `₹${total.toFixed(2)}`);
        set('cart-count-display', cart.length);

        // Enable/disable checkout btn
        const checkoutBtn = document.getElementById('checkout-btn');
        if (checkoutBtn) {
            checkoutBtn.disabled = cart.length === 0;
            checkoutBtn.style.opacity = cart.length === 0 ? '0.5' : '1';
        }
    },

    applyCoupon(code) {
        return fetch('api/cart', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'coupon', code, subtotal: this.getTotal() })
        })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                sessionStorage.setItem('tg_coupon_discount', data.discount);
                sessionStorage.setItem('tg_coupon_code', code);
                this.updateTotals();
                TGToast.show(`Coupon applied! -₹${data.discount}`, 'success');
            } else {
                TGToast.show(data.message || 'Invalid coupon', 'error');
            }
            return data;
        });
    },

    initCartPage() {
        this.updateCartUI();

        // Coupon form
        const couponForm = document.getElementById('coupon-form');
        if (couponForm) {
            couponForm.addEventListener('submit', (e) => {
                e.preventDefault();
                const code = document.getElementById('coupon-input')?.value?.trim();
                if (code) this.applyCoupon(code);
            });
        }

        // Checkout button
        const checkoutBtn = document.getElementById('checkout-btn');
        if (checkoutBtn) {
            checkoutBtn.addEventListener('click', () => {
                if (this.get().length === 0) {
                    TGToast.show('Your cart is empty!', 'error');
                    return;
                }
                window.location.href = 'checkout';
            });
        }
    }
};

// Init on DOM ready
document.addEventListener('DOMContentLoaded', () => {
    TGCart.updateBadge();
    if (document.getElementById('cart-items-list')) {
        TGCart.initCartPage();
    }
});

// Add to cart buttons (on product/store pages)
document.addEventListener('click', (e) => {
    const btn = e.target.closest('[data-add-cart]');
    if (!btn) return;
    e.preventDefault();

    const product = {
        id: btn.dataset.productId,
        name: btn.dataset.productName,
        price: btn.dataset.productPrice,
        image: btn.dataset.productImage || '',
        size: document.getElementById('size-select')?.value || btn.dataset.productSize || '',
        qty: parseInt(btn.dataset.productQty || '1')
    };

    if (!product.id || !product.name || !product.price) return;
    TGCart.add(product);
});
