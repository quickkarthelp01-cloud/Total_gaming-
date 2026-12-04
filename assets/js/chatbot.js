/**
 * TG AI Shopping Assistant – Premium Chatbot JS
 * Ultra-premium floating chatbot for TG Esports Store
 */
(function () {
    'use strict';

    // ─── Config ──────────────────────────────────────────────────────────────
    const CB = {
        apiUrl:     TG_CHATBOT_CONFIG.apiUrl,
        baseUrl:    TG_CHATBOT_CONFIG.baseUrl,
        isLoggedIn: TG_CHATBOT_CONFIG.isLoggedIn,
        csrfToken:  TG_CHATBOT_CONFIG.csrfToken,
        storageKey: 'tg_chatbot_session',
        unreadCount: 0,
        isOpen: false,
        isTyping: false,
        voiceActive: false,
        selectedFit: 'regular',
        pendingAction: null,
        history: [],
        recognition: null,
    };

    // ─── DOM Elements ─────────────────────────────────────────────────────────
    let launcher, window_, messages, input, sendBtn, voiceBtn, badge, popup;

    // ─── Helpers ──────────────────────────────────────────────────────────────
    const qs  = (sel, ctx = document) => ctx.querySelector(sel);
    const now = () => new Date().toLocaleTimeString('en-IN', { hour: '2-digit', minute: '2-digit' });

    function escHtml(str) {
        const d = document.createElement('div');
        d.textContent = str;
        return d.innerHTML;
    }

    function formatMsg(text) {
        // Bold: **text**
        return escHtml(String(text))
            .replace(/\*\*(.*?)\*\*/g, '<strong>$1</strong>')
            .replace(/\n/g, '<br>');
    }

    function storeHistory(role, content) {
        CB.history.push({ role, content, time: now() });
        try { localStorage.setItem(CB.storageKey + '_hist', JSON.stringify(CB.history.slice(-40))); }
        catch (_) {}
    }

    function loadHistory() {
        try {
            const h = localStorage.getItem(CB.storageKey + '_hist');
            if (h) CB.history = JSON.parse(h);
        } catch (_) {}
    }

    function playSound() {
        try {
            const ctx = new (window.AudioContext || window.webkitAudioContext)();
            const osc = ctx.createOscillator();
            const gain = ctx.createGain();
            osc.connect(gain); gain.connect(ctx.destination);
            osc.type = 'sine';
            osc.frequency.setValueAtTime(880, ctx.currentTime);
            osc.frequency.exponentialRampToValueAtTime(440, ctx.currentTime + 0.15);
            gain.gain.setValueAtTime(0.15, ctx.currentTime);
            gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + 0.2);
            osc.start(ctx.currentTime);
            osc.stop(ctx.currentTime + 0.2);
        } catch (_) {}
    }

    // ─── Scroll to bottom ────────────────────────────────────────────────────
    function scrollBottom() {
        if (messages) {
            requestAnimationFrame(() => {
                messages.scrollTo({ top: messages.scrollHeight, behavior: 'smooth' });
            });
        }
    }

    // ─── Badge ────────────────────────────────────────────────────────────────
    function incrementBadge() {
        if (CB.isOpen) return;
        CB.unreadCount++;
        if (badge) {
            badge.textContent = CB.unreadCount > 9 ? '9+' : CB.unreadCount;
            badge.classList.remove('hidden');
        }
    }

    function clearBadge() {
        CB.unreadCount = 0;
        if (badge) badge.classList.add('hidden');
    }

    // ─── Typing Indicator ─────────────────────────────────────────────────────
    function showTyping() {
        if (CB.isTyping) return;
        CB.isTyping = true;
        const row = document.createElement('div');
        row.className = 'tg-msg-row bot';
        row.id = 'tg-typing-row';
        row.innerHTML = `
            <div class="tg-msg-icon"><i class="fa-solid fa-robot"></i></div>
            <div id="tg-typing-indicator">
                <div class="tg-typing-dots">
                    <div class="tg-typing-dot"></div>
                    <div class="tg-typing-dot"></div>
                    <div class="tg-typing-dot"></div>
                </div>
            </div>`;
        messages.appendChild(row);
        scrollBottom();
    }

    function hideTyping() {
        CB.isTyping = false;
        const row = document.getElementById('tg-typing-row');
        if (row) row.remove();
    }

    // ─── Append Messages ──────────────────────────────────────────────────────
    function appendUserMsg(text) {
        const row = document.createElement('div');
        row.className = 'tg-msg-row user';
        row.innerHTML = `
            <div>
                <div class="tg-msg-bubble">${formatMsg(text)}</div>
                <div class="tg-msg-time">${now()}</div>
            </div>`;
        messages.appendChild(row);
        storeHistory('user', text);
        scrollBottom();
    }

    function appendBotMsg(html, asHtml = false) {
        hideTyping();
        const row = document.createElement('div');
        row.className = 'tg-msg-row bot';
        if (!asHtml) {
            row.innerHTML = `
                <div class="tg-msg-icon"><i class="fa-solid fa-robot"></i></div>
                <div>
                    <div class="tg-msg-bubble">${formatMsg(html)}</div>
                    <div class="tg-msg-time">${now()}</div>
                </div>`;
        } else {
            row.innerHTML = `
                <div class="tg-msg-icon"><i class="fa-solid fa-robot"></i></div>
                <div style="flex:1;min-width:0;">${html}</div>`;
        }
        messages.appendChild(row);
        scrollBottom();
        playSound();
        incrementBadge();
    }

    function appendError(text) {
        hideTyping();
        const row = document.createElement('div');
        row.className = 'tg-msg-row bot';
        row.innerHTML = `
            <div class="tg-msg-icon"><i class="fa-solid fa-robot"></i></div>
            <div>
                <div class="tg-error-msg"><i class="fa-solid fa-triangle-exclamation"></i> ${escHtml(text)}</div>
            </div>`;
        messages.appendChild(row);
        scrollBottom();
    }

    // ─── Product Card Renderer ────────────────────────────────────────────────
    function renderProductCard(p) {
        const discBadge = p.has_sale ? `<span class="tg-price-badge">${p.discount_pct}% OFF</span>` : '';
        const sale = p.has_sale ? `<span class="tg-price-original">₹${fmtNum(p.original_price)}</span>${discBadge}` : '';
        const img = p.image ? `<img src="${escHtml(p.image)}" alt="${escHtml(p.name)}" loading="lazy">` : `<span style="font-size:2rem;opacity:0.3;">👕</span>`;
        const stock = p.in_stock ? `<span class="tg-stock-badge tg-in-stock">In Stock</span>` : `<span class="tg-stock-badge tg-out-stock">Out of Stock</span>`;
        const sizes = p.sizes.length ? `<div class="tg-product-sizes">${p.sizes.map(s => `<span class="tg-size-tag">${escHtml(s)}</span>`).join('')}</div>` : '';
        const stars = renderStars(p.rating);

        return `<div class="tg-product-card" onclick="window.open('${escHtml(p.url)}','_blank')">
            <div class="tg-product-top-row">
                <div class="tg-product-img-wrap">${img}</div>
                <div class="tg-product-info-wrap">
                    <div class="tg-product-name">${escHtml(p.name)}</div>
                    <div class="tg-product-meta-row">${stars}${stock}</div>
                    <div class="tg-product-price-row">
                        <span class="tg-price-main">₹${fmtNum(p.price)}</span>${sale}
                    </div>
                    ${sizes}
                </div>
            </div>
            <div class="tg-product-btns">
                <a href="${escHtml(p.url)}" target="_blank" class="tg-btn-view" onclick="event.stopPropagation()">
                    <i class="fa-solid fa-eye"></i> View Details
                </a>
                <button class="tg-btn-cart" onclick="event.stopPropagation(); tgChatAddToCart(${p.id}, '${escHtml(p.name).replace(/'/g,"\\'")}', ${p.price}, '${escHtml(p.image)}')">
                    <i class="fa-solid fa-cart-shopping"></i> Add to Cart
                </button>
            </div>
        </div>`;
    }

    function renderStars(rating = 4.5) {
        const full  = Math.floor(rating);
        const half  = rating % 1 >= 0.5 ? 1 : 0;
        let html = '<div class="tg-stars">';
        for (let i = 0; i < full; i++) html += '<i class="fa-solid fa-star"></i>';
        if (half) html += '<i class="fa-solid fa-star-half-stroke"></i>';
        html += `<span style="color:var(--cb-gray);font-size:0.6rem;margin-left:3px;">${rating}</span></div>`;
        return html;
    }

    function fmtNum(n) {
        return Number(n).toLocaleString('en-IN');
    }

    // ─── Render Helpers ───────────────────────────────────────────────────────
    function renderProducts(data) {
        if (!data.products || !data.products.length) {
            appendBotMsg("I couldn't find products matching that. Try: \"Show jerseys\" or \"Hoodies under ₹1500\" 🛍️");
            return;
        }

        const msg = data.message || `Here are the best products for you 👇`;
        hideTyping();
        appendBotMsg(msg);
        
        data.products.forEach(p => {
            const row = document.createElement('div');
            row.className = 'tg-msg-row bot product-recommendation-row';
            row.innerHTML = `
                <div class="tg-msg-icon"><i class="fa-solid fa-robot"></i></div>
                <div style="flex:1;min-width:0;">
                    ${renderProductCard(p)}
                    <div class="tg-msg-time">${now()}</div>
                </div>`;
            messages.appendChild(row);
        });

        scrollBottom();
        playSound();
        incrementBadge();
    }

    function renderOrder(order) {
        const st = order.order_status;
        const html = `<div class="tg-order-card">
            <div class="tg-order-header">
                <div>
                    <div class="tg-order-num">#${escHtml(order.order_number)}</div>
                    <div style="font-size:0.68rem;color:var(--cb-gray);margin-top:2px;">Hi, ${escHtml(order.customer_name)}!</div>
                </div>
                <div class="tg-order-status-pill" style="color:${escHtml(st.color)}">
                    <i class="fa-solid ${escHtml(st.icon)}"></i> ${escHtml(st.label)}
                </div>
            </div>
            <div class="tg-order-row"><span class="tg-order-label">Payment</span><span class="tg-order-value">${escHtml(order.payment_status)}</span></div>
            <div class="tg-order-row"><span class="tg-order-label">Total</span><span class="tg-order-value" style="color:var(--cb-gold)">${escHtml(order.total)}</span></div>
            <div class="tg-order-row"><span class="tg-order-label">Placed On</span><span class="tg-order-value">${escHtml(order.placed_on)}</span></div>
            ${order.courier ? `<div class="tg-order-row"><span class="tg-order-label">Courier</span><span class="tg-order-value">${escHtml(order.courier)}</span></div>` : ''}
            ${order.tracking_number ? `<div class="tg-order-row"><span class="tg-order-label">Tracking #</span><span class="tg-order-value" style="color:var(--cb-blue)">${escHtml(order.tracking_number)}</span></div>` : ''}
            <div class="tg-order-row"><span class="tg-order-label">Est. Delivery</span><span class="tg-order-value">${escHtml(order.estimated_delivery)}</span></div>
        </div>`;
        appendBotMsg(html, true);
    }

    function renderCoupons(coupons, msg) {
        if (!coupons || !coupons.length) {
            appendBotMsg("No active coupons right now. Check back soon for exclusive deals! 🔥");
            return;
        }
        appendBotMsg(msg || '🎟️ Active coupons & offers:');
        const list = document.createElement('div');
        list.style.cssText = 'display:flex;flex-direction:column;gap:8px;width:100%;';
        coupons.forEach(c => {
            const card = document.createElement('div');
            card.className = 'tg-coupon-card';
            card.innerHTML = `
                <div class="tg-coupon-code">${escHtml(c.code)}</div>
                <div class="tg-coupon-info">
                    <div class="tg-coupon-discount">${escHtml(c.discount)}</div>
                    <div class="tg-coupon-desc">Min: ${escHtml(c.min_order)} | Exp: ${escHtml(c.expires)}</div>
                </div>
                <button class="tg-coupon-copy" onclick="navigator.clipboard.writeText('${escHtml(c.code).replace(/'/g,"\\'")}').then(()=>{this.textContent='Copied!';setTimeout(()=>this.textContent='Copy',2000)}).catch(()=>this.textContent='Copy'); event.stopPropagation()">Copy</button>`;
            list.appendChild(card);
        });
        const row = document.createElement('div');
        row.className = 'tg-msg-row bot';
        row.innerHTML = `<div style="width:8px;flex-shrink:0;"></div><div style="flex:1;min-width:0;"></div>`;
        row.children[1].appendChild(list);
        messages.appendChild(row);
        scrollBottom();
    }

    function renderFAQs(faqs) {
        if (!faqs || !faqs.length) return;
        faqs.forEach(faq => {
            const row = document.createElement('div');
            row.className = 'tg-msg-row bot';
            row.innerHTML = `
                <div class="tg-msg-icon"><i class="fa-solid fa-robot"></i></div>
                <div style="flex:1;min-width:0;">
                    <div class="tg-faq-item">
                        <div class="tg-faq-question"><i class="fa-solid fa-circle-question"></i> ${escHtml(faq.question)}</div>
                        <div class="tg-faq-answer">${escHtml(faq.answer)}</div>
                    </div>
                    <div class="tg-msg-time">${now()}</div>
                </div>`;
            messages.appendChild(row);
        });
        scrollBottom();
        playSound();
        incrementBadge();
    }

    function renderSizeGuide() {
        hideTyping();
        const row = document.createElement('div');
        row.className = 'tg-msg-row bot';
        row.innerHTML = `
            <div class="tg-msg-icon"><i class="fa-solid fa-robot"></i></div>
            <div style="flex:1;min-width:0;">
                <div class="tg-size-card collapsible">
                    <div class="tg-size-header" onclick="tgToggleSizeCard(this)">
                        <span class="tg-size-title"><i class="fa-solid fa-ruler-combined"></i> Size Finder</span>
                        <span class="tg-size-toggle-arrow">Show Guide ▾</span>
                    </div>
                    <div class="tg-size-inputs-wrapper collapsed">
                        <div class="tg-size-inputs">
                            <div class="tg-size-input-row">
                                <input class="tg-size-input" type="number" id="tg-height-input" placeholder="Height (cm)" min="100" max="250">
                                <input class="tg-size-input" type="number" id="tg-weight-input" placeholder="Weight (kg)" min="20" max="250">
                            </div>
                            <div class="tg-fit-options">
                                <button class="tg-fit-option selected" data-fit="regular" onclick="tgSelectFit(this,'regular')">Regular</button>
                                <button class="tg-fit-option" data-fit="slim" onclick="tgSelectFit(this,'slim')">Slim</button>
                                <button class="tg-fit-option" data-fit="oversized" onclick="tgSelectFit(this,'oversized')">Oversized</button>
                            </div>
                            <button class="tg-size-submit" onclick="tgSubmitSize()">
                                <i class="fa-solid fa-magnifying-glass"></i> Find My Size
                            </button>
                        </div>
                    </div>
                </div>
            </div>`;
        messages.appendChild(row);
        scrollBottom();
        playSound();
        incrementBadge();
    }

    function renderSizeResult(size, msg) {
        const row = document.createElement('div');
        row.className = 'tg-msg-row bot';
        row.innerHTML = `
            <div class="tg-msg-icon"><i class="fa-solid fa-robot"></i></div>
            <div style="flex:1;min-width:0;">
                <div class="tg-size-result">
                    <div class="tg-size-result-label">Recommended Size</div>
                    <div class="tg-size-result-value">${escHtml(size)}</div>
                    <div class="tg-size-result-note">${formatMsg(msg)}</div>
                </div>
            </div>`;
        messages.appendChild(row);
        scrollBottom();
        playSound();
        incrementBadge();
    }

    function renderCart(items) {
        if (!items || !items.length) {
            appendBotMsg("Your cart is empty. 🛒 Let me help you find something amazing!");
            return;
        }
        const list = items.map(item => `
            <div class="tg-cart-item">
                <div>
                    <div class="tg-cart-name">${escHtml(item.name)}</div>
                    <div class="tg-cart-meta">Qty: ${item.qty}${item.size ? ' | Size: ' + escHtml(item.size) : ''}</div>
                </div>
                <div class="tg-cart-price">${escHtml(item.price)}</div>
            </div>`).join('');

        appendBotMsg('🛒 Your current cart:');
        const row = document.createElement('div');
        row.className = 'tg-msg-row bot';
        row.innerHTML = `<div style="width:8px;flex-shrink:0;"></div>
            <div style="flex:1;min-width:0;">${list}
            <a href="${CB.baseUrl}/cart.php" style="display:block;text-align:center;padding:8px;background:var(--cb-gold);color:#000;border-radius:8px;font-size:0.78rem;font-weight:700;text-decoration:none;margin-top:8px;">
                <i class="fa-solid fa-bag-shopping"></i> Go to Cart
            </a></div>`;
        messages.appendChild(row);
        scrollBottom();
    }

    function renderInputPrompt(msg) {
        const row = document.createElement('div');
        row.className = 'tg-msg-row bot';
        row.innerHTML = `
            <div class="tg-msg-icon"><i class="fa-solid fa-robot"></i></div>
            <div style="flex:1;min-width:0;">
                <div class="tg-input-prompt">${formatMsg(msg)}</div>
                <div class="tg-msg-time">${now()}</div>
            </div>`;
        messages.appendChild(row);
        scrollBottom();
        playSound();
        incrementBadge();
    }

    function renderSuggestedQuestions(suggestions) {
        if (!suggestions || !suggestions.length) return;
        const container = document.createElement('div');
        container.className = 'tg-suggested-questions-row';
        
        const title = document.createElement('div');
        title.className = 'tg-suggested-title';
        title.innerText = 'You may also ask:';
        container.appendChild(title);

        const grid = document.createElement('div');
        grid.className = 'tg-suggested-grid';
        suggestions.forEach(item => {
            const btn = document.createElement('button');
            btn.className = 'tg-suggested-chip';
            btn.innerHTML = escHtml(item.label || item);
            btn.onclick = () => {
                const query = item.payload || item.label || item;
                sendMessage(query);
            };
            grid.appendChild(btn);
        });
        container.appendChild(grid);
        messages.appendChild(container);
        scrollBottom();
    }

    // ─── Handle API Response ──────────────────────────────────────────────────
    function handleResponse(data) {
        if (!data || !data.success) {
            appendError(data?.error || 'Something went wrong. Please try again.');
            return;
        }

        switch (data.type) {
            case 'text':
                appendBotMsg(data.message);
                if (data.show_suggestions) renderQuickChips();
                break;
            case 'products':
                renderProducts(data);
                break;
            case 'order':
                renderOrder(data.order);
                break;
            case 'coupons':
                renderCoupons(data.coupons, data.message);
                break;
            case 'faq':
                renderFAQs(data.faqs);
                break;
            case 'size_guide':
                renderSizeGuide();
                break;
            case 'size_result':
                renderSizeResult(data.size, data.message);
                break;
            case 'cart':
                renderCart(data.items);
                break;
            case 'input_prompt':
                renderInputPrompt(data.message);
                if (data.input_action) CB.pendingAction = data.input_action;
                break;
            default:
                if (data.message) appendBotMsg(data.message);
        }

        if (data.suggestions && data.suggestions.length) {
            renderSuggestedQuestions(data.suggestions);
        }
    }

    // ─── API Calls ────────────────────────────────────────────────────────────
    async function sendMessage(msg) {
        if (!msg.trim()) return;
        appendUserMsg(msg);
        input.value = '';
        input.style.height = 'auto';
        sendBtn.disabled = true;
        showTyping();

        // Handle pending actions (e.g., waiting for order number)
        if (CB.pendingAction === 'track_order') {
            CB.pendingAction = null;
            await callApi('track_order', { order_id: msg });
            return;
        }

        await callApi('message', { message: msg });
    }

    async function callApi(action, extra = {}) {
        showTyping();
        sendBtn.disabled = true;
        try {
            const resp = await fetch(CB.apiUrl, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ action, ...extra }),
            });
            if (!resp.ok) throw new Error('HTTP ' + resp.status);
            const data = await resp.json();
            handleResponse(data);
        } catch (err) {
            appendError('Connection error. Please check your internet and try again.');
            console.error('[TG Chatbot]', err);
        } finally {
            hideTyping();
            sendBtn.disabled = false;
            if (input) input.focus();
        }
    }

    async function sendQuickAction(action, payload) {
        const labelMap = {
            'search': payload || 'Search',
            'track_order': 'Track Order',
            'size_guide': 'Size Guide',
            'faq': payload || 'Help',
        };
        appendUserMsg(labelMap[action] || payload || action);
        showTyping();
        sendBtn.disabled = true;
        try {
            const resp = await fetch(CB.apiUrl, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ action: 'quick_action', qa_action: action, qa_payload: payload }),
            });
            if (!resp.ok) throw new Error('HTTP ' + resp.status);
            const data = await resp.json();
            handleResponse(data);
        } catch (err) {
            appendError('Connection error. Please try again.');
        } finally {
            hideTyping();
            sendBtn.disabled = false;
        }
    }

    // ─── Trending Slider Renderer ──────────────────────────────────────────────
    function renderTrendingSlider(products) {
        const slider = document.getElementById('tg-trending-slider');
        if (!slider) return;
        slider.innerHTML = '';
        products.forEach(p => {
            const stars = renderStars(p.rating || 4.5);
            const sale = p.has_sale ? `<span class="tg-price-original">₹${fmtNum(p.original_price)}</span>` : '';
            const img = p.image ? `<img src="${escHtml(p.image)}" alt="${escHtml(p.name)}" loading="lazy">` : `<span style="font-size:1.5rem;opacity:0.3;">👕</span>`;
            
            const card = document.createElement('div');
            card.className = 'tg-trending-card';
            card.onclick = () => window.open(p.url, '_blank');
            card.innerHTML = `
                <div class="tg-trending-img-wrap">${img}</div>
                <div class="tg-trending-info">
                    <div class="tg-trending-name" title="${escHtml(p.name)}">${escHtml(p.name)}</div>
                    <div class="tg-trending-rating-row">${stars}</div>
                    <div class="tg-trending-price-row">
                        <span class="tg-trending-price">₹${fmtNum(p.price)}</span>${sale}
                    </div>
                    <a href="${escHtml(p.url)}" target="_blank" class="tg-trending-btn" onclick="event.stopPropagation()">
                        View Product
                    </a>
                </div>`;
            slider.appendChild(card);
        });
    }

    // ─── Welcome Screen ───────────────────────────────────────────────────────
    function buildWelcomeScreen(config) {
        const welcomeDiv = document.getElementById('tg-chat-welcome');
        if (!welcomeDiv) return;

        welcomeDiv.innerHTML = `
            <div class="tg-welcome-emoji">👋</div>
            <div class="tg-welcome-title">Welcome Gamer!</div>
            <div class="tg-welcome-sub">Need help finding TG Merchandise?</div>
            
            <!-- Trending Questions Section -->
            <div class="tg-trending-questions-section">
                <div class="tg-section-title">⚡ Trending Questions</div>
                <div class="tg-trending-chips-grid">
                    <button class="tg-trending-chip" onclick="sendMessage('Best Selling Jersey')">👕 Best Selling Jersey</button>
                    <button class="tg-trending-chip" onclick="sendMessage('Today\'s Offers')">🔥 Today's Offers</button>
                    <button class="tg-trending-chip" onclick="sendMessage('New Arrivals')">⭐ New Arrivals</button>
                    <button class="tg-trending-chip" onclick="sendMessage('Track Order')">📦 Track My Order</button>
                    <button class="tg-trending-chip" onclick="sendMessage('Size Guide')">📏 Size Guide</button>
                    <button class="tg-trending-chip" onclick="sendMessage('Gaming Gear')">🎮 Gaming Gear</button>
                    <button class="tg-trending-chip" onclick="sendMessage('Coupon Codes')">🎟 Coupon Codes</button>
                    <button class="tg-trending-chip" onclick="sendMessage('Contact Support')">💬 Contact Support</button>
                    <button class="tg-trending-chip" onclick="sendMessage('Shipping Info')">🚚 Shipping Info</button>
                    <button class="tg-trending-chip" onclick="sendMessage('Return Policy')">🔄 Return Policy</button>
                </div>
            </div>

            <!-- 3 Primary Quick Actions -->
            <div class="tg-primary-actions">
                <button class="tg-primary-btn" onclick="tgQuickAction('search', 'jerseys')">
                    <i class="fa-solid fa-shirt"></i> Shop Jerseys
                </button>
                <button class="tg-primary-btn" onclick="tgQuickAction('search', 'accessories')">
                    <i class="fa-solid fa-gamepad"></i> Accessories
                </button>
                <button class="tg-primary-btn" onclick="tgQuickAction('track_order', null)">
                    <i class="fa-solid fa-truck"></i> Track Order
                </button>
            </div>

            <!-- More Actions Expandable Section -->
            <div class="tg-more-actions-wrapper">
                <button id="tg-more-actions-btn" class="tg-more-btn" onclick="tgToggleMoreActions()">
                    More Actions ▾
                </button>
                <div id="tg-more-actions-container" class="tg-more-container collapsed">
                    <div class="tg-more-chips-grid">
                        <button class="tg-compact-chip" onclick="tgQuickAction('search', 'jerseys')">🛍 Jerseys</button>
                        <button class="tg-compact-chip" onclick="tgQuickAction('search', 'hoodies')">👕 Hoodies</button>
                        <button class="tg-compact-chip" onclick="tgQuickAction('search', 'accessories')">🎒 Accessories</button>
                        <button class="tg-compact-chip" onclick="tgQuickAction('search', 'gaming accessories')">🎮 Gaming Gear</button>
                        <button class="tg-compact-chip" onclick="tgQuickAction('track_order', null)">📦 Orders</button>
                        <button class="tg-compact-chip" onclick="sendMessage('Coupons')">🎟 Coupons</button>
                        <button class="tg-compact-chip" onclick="tgQuickAction('search', 'best sellers')">⭐ Best Sellers</button>
                        <button class="tg-compact-chip" onclick="tgQuickAction('search', 'new arrivals')">🔥 New Arrivals</button>
                        <button class="tg-compact-chip" onclick="tgQuickAction('faq', 'contact support')">💬 Support</button>
                    </div>
                </div>
            </div>

            <!-- Trending Products Horizontal Slider -->
            <div class="tg-trending-section">
                <div class="tg-trending-title">🔥 Trending Products</div>
                <div id="tg-trending-slider" class="tg-trending-slider">
                    <div class="tg-slider-loading">Loading products...</div>
                </div>
            </div>

            <!-- Collapsible FAQ Section -->
            <div class="tg-faq-accordion-section">
                <div class="tg-section-title">❓ Frequently Asked Questions</div>
                <div class="tg-faq-accordion">
                    <details class="tg-faq-item">
                        <summary class="tg-faq-summary">What is Total Gaming Esports?</summary>
                        <div class="tg-faq-content">Total Gaming Esports is India's leading esports organization, founded by gaming creator Ajay (Ajjubhai). We field top-tier rosters in games like Free Fire and battle royale titles.</div>
                    </details>
                    <details class="tg-faq-item">
                        <summary class="tg-faq-summary">Do you sell official merchandise?</summary>
                        <div class="tg-faq-content">Yes! This is the official Total Gaming Esports merchandise store. Every item sold here is 100% authentic official gear.</div>
                    </details>
                    <details class="tg-faq-item">
                        <summary class="tg-faq-summary">Can I customize jerseys?</summary>
                        <div class="tg-faq-content">Custom jersey name/number printing options are available on select jerseys during drops! Check individual product detail pages when slot printing is active.</div>
                    </details>
                    <details class="tg-faq-item">
                        <summary class="tg-faq-summary">How long does shipping take?</summary>
                        <div class="tg-faq-content">Shipping typically takes 3-5 business days for major cities, and 5-7 business days for regional areas in India.</div>
                    </details>
                    <details class="tg-faq-item">
                        <summary class="tg-faq-summary">Can I return products?</summary>
                        <div class="tg-faq-content">Yes, we support a 7-day hassle-free return and exchange policy on all unused items in original packaging. Email support@totalgamingesports.com to start.</div>
                    </details>
                    <details class="tg-faq-item">
                        <summary class="tg-faq-summary">Which payment methods are accepted?</summary>
                        <div class="tg-faq-content">We accept major Credit/Debit Cards, UPI (GPay, PhonePe, Paytm), Netbanking, and Cash on Delivery (COD).</div>
                    </details>
                    <details class="tg-faq-item">
                        <summary class="tg-faq-summary">Do you offer discounts?</summary>
                        <div class="tg-faq-content">Yes! Check out our active Coupons or Today's Offers sections to see running promotions and active discounts.</div>
                    </details>
                    <details class="tg-faq-item">
                        <summary class="tg-faq-summary">How do I track my order?</summary>
                        <div class="tg-faq-content">Simply enter your Order Number (e.g. TG2026XXXX) directly in the chat to see real-time logistics status.</div>
                    </details>
                    <details class="tg-faq-item">
                        <summary class="tg-faq-summary">How do I contact support?</summary>
                        <div class="tg-faq-content">Email us at <strong>support@totalgamingesports.com</strong> or follow us on our Discord and Instagram support lines.</div>
                    </details>
                    <details class="tg-faq-item">
                        <summary class="tg-faq-summary">Are products authentic?</summary>
                        <div class="tg-faq-content">Absolutely. All products are officially licensed and designed by Total Gaming Esports.</div>
                    </details>
                </div>
            </div>
        `;

        // Fetch products for slider dynamically
        fetch(CB.apiUrl, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'quick_action', qa_action: 'search', qa_payload: '' })
        })
        .then(r => r.json())
        .then(data => {
            if (data.success && data.products && data.products.length > 0) {
                renderTrendingSlider(data.products);
            } else {
                const slider = document.getElementById('tg-trending-slider');
                if (slider) slider.innerHTML = '<div style="font-size:0.72rem;color:var(--cb-gray);padding:10px;">No trending products found.</div>';
            }
        })
        .catch(err => {
            console.error('[TG Chatbot] Trending fetch failed:', err);
            const slider = document.getElementById('tg-trending-slider');
            if (slider) slider.innerHTML = '<div style="font-size:0.72rem;color:var(--cb-gray);padding:10px;">Failed to load trending products.</div>';
        });
    }

    function renderQuickChips() {
        fetch(CB.apiUrl, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'welcome' }),
        })
        .then(r => r.json())
        .then(data => {
            if (!data.suggestions) return;
            const chipsDiv = document.createElement('div');
            chipsDiv.className = 'tg-quick-actions';
            data.suggestions.slice(0, 5).forEach(s => {
                const chip = document.createElement('button');
                chip.className = 'tg-quick-chip';
                chip.innerHTML = s.icon ? `<i class="fa-solid ${s.icon}"></i> ${escHtml(s.label)}` : escHtml(s.label);
                chip.onclick = () => sendQuickAction(s.action, s.payload);
                chipsDiv.appendChild(chip);
            });
            const row = document.createElement('div');
            row.className = 'tg-msg-row bot';
            row.style.flexDirection = 'column';
            row.innerHTML = `<div style="font-size:0.72rem;color:var(--cb-gray);margin-bottom:6px;padding-left:2px;">Quick Actions:</div>`;
            row.appendChild(chipsDiv);
            messages.appendChild(row);
            scrollBottom();
        })
        .catch(() => {});
    }

    // ─── Toggle Chat Window ───────────────────────────────────────────────────
    function toggleChat() {
        CB.isOpen = !CB.isOpen;
        window_.classList.toggle('is-open', CB.isOpen);
        launcher.classList.toggle('is-open', CB.isOpen);

        const icon = launcher.querySelector('.tg-launcher-icon');
        if (icon) icon.className = `tg-launcher-icon fa-solid ${CB.isOpen ? 'fa-xmark' : 'fa-robot'}`;

        if (CB.isOpen) {
            clearBadge();
            if (popup) popup.classList.add('hidden');
            setTimeout(() => input && input.focus(), 350);
        }
    }

    function minimizeChat() {
        CB.isOpen = false;
        window_.classList.remove('is-open');
        launcher.classList.remove('is-open');
        const icon = launcher.querySelector('.tg-launcher-icon');
        if (icon) icon.className = 'tg-launcher-icon fa-solid fa-robot';
    }

    function refreshChat() {
        if (!confirm('Start a new conversation?')) return;
        CB.history = [];
        localStorage.removeItem(CB.storageKey + '_hist');
        messages.innerHTML = '';
        loadWelcome();
    }

    // ─── Voice Input ──────────────────────────────────────────────────────────
    function initVoice() {
        const SR = window.SpeechRecognition || window.webkitSpeechRecognition;
        if (!SR) {
            if (voiceBtn) voiceBtn.style.display = 'none';
            return;
        }
        CB.recognition = new SR();
        CB.recognition.continuous = false;
        CB.recognition.interimResults = false;
        CB.recognition.lang = 'en-IN';

        CB.recognition.onresult = (e) => {
            const transcript = e.results[0][0].transcript;
            input.value = transcript;
            autoResize();
        };
        CB.recognition.onend = () => {
            CB.voiceActive = false;
            if (voiceBtn) voiceBtn.classList.remove('recording');
        };
        CB.recognition.onerror = () => {
            CB.voiceActive = false;
            if (voiceBtn) voiceBtn.classList.remove('recording');
        };
    }

    function toggleVoice() {
        if (!CB.recognition) return;
        if (CB.voiceActive) {
            CB.recognition.stop();
            CB.voiceActive = false;
            voiceBtn.classList.remove('recording');
        } else {
            CB.recognition.lang = document.documentElement.lang || 'en-IN';
            CB.recognition.start();
            CB.voiceActive = true;
            voiceBtn.classList.add('recording');
        }
    }

    // ─── Auto Resize Textarea ─────────────────────────────────────────────────
    function autoResize() {
        input.style.height = 'auto';
        input.style.height = Math.min(input.scrollHeight, 80) + 'px';
    }

    // ─── Load Welcome from API ────────────────────────────────────────────────
    async function loadWelcome() {
        try {
            const resp = await fetch(CB.apiUrl, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ action: 'welcome' }),
            });
            const data = await resp.json();
            if (data.success) {
                buildWelcomeScreen(data);
                if (data.show_popup && popup) {
                    setTimeout(() => {
                        if (!CB.isOpen && popup) {
                            popup.classList.remove('hidden');
                            incrementBadge();
                        }
                    }, data.popup_delay || 3000);
                }
            }
        } catch (_) {
            buildWelcomeScreen({ suggestions: [] });
        }
    }

    // ─── Build HTML ───────────────────────────────────────────────────────────
    function buildDOM() {
        const root = document.getElementById('tg-chatbot-root');
        if (!root) return;

        root.innerHTML = `
            <!-- Greeting Popup -->
            <div id="tg-chat-popup" class="hidden">
                <button class="tg-popup-close" onclick="document.getElementById('tg-chat-popup').classList.add('hidden')" aria-label="Close">✕</button>
                <div class="tg-popup-text"><span class="tg-popup-emoji">🤖</span> <strong>Hey Gamer!</strong> Need help finding the perfect TG gear? I'm here to help! 👋</div>
            </div>

            <!-- Chat Window -->
            <div id="tg-chatbot-window" role="dialog" aria-label="TG AI Shopping Assistant" aria-modal="true">
                <!-- Header -->
                <div id="tg-chat-header">
                    <div class="tg-chat-avatar">🤖</div>
                    <div class="tg-chat-header-info">
                        <div class="tg-chat-header-name">TG AI Assistant</div>
                        <div class="tg-chat-header-status">
                            <span class="tg-chat-status-dot"></span>
                            Always Online
                        </div>
                    </div>
                    <div class="tg-chat-header-actions">
                        <button class="tg-chat-btn" onclick="tgChatRefresh()" title="New Conversation" aria-label="New Conversation">
                            <i class="fa-solid fa-rotate-right"></i>
                        </button>
                        <button class="tg-chat-btn" onclick="tgChatMinimize()" title="Minimize" aria-label="Minimize">
                            <i class="fa-solid fa-minus"></i>
                        </button>
                        <button class="tg-chat-btn" onclick="tgChatClose()" title="Close" aria-label="Close">
                            <i class="fa-solid fa-xmark"></i>
                        </button>
                    </div>
                </div>

                <!-- Messages -->
                <div id="tg-chat-messages" role="log" aria-live="polite" aria-label="Chat messages">
                    <!-- Welcome Screen -->
                    <div id="tg-chat-welcome" class="tg-welcome-loading">
                        <div class="tg-skeleton" style="height:50px;width:100%;margin-bottom:10px;"></div>
                        <div class="tg-skeleton" style="height:30px;width:80%;margin-bottom:10px;"></div>
                        <div class="tg-skeleton" style="height:80px;width:100%;"></div>
                    </div>
                </div>

                <!-- Input Area -->
                <div id="tg-chat-input-area">
                    <div class="tg-chat-input-row">
                        <textarea id="tg-chat-input"
                            placeholder="Ask about products, orders, jerseys or sizes..."
                            rows="1"
                            aria-label="Chat message input"
                            maxlength="500"></textarea>
                        <button id="tg-voice-btn" class="tg-input-btn" onclick="tgToggleVoice()" title="Voice Input" aria-label="Voice Input">
                            <i class="fa-solid fa-microphone"></i>
                        </button>
                        <button id="tg-send-btn" class="tg-input-btn" disabled aria-label="Send message">
                            <i class="fa-solid fa-paper-plane"></i>
                        </button>
                    </div>
                    <div class="tg-input-hint">Powered by TG AI • Ask about products, orders, sizes & more</div>
                </div>
            </div>

            <!-- Launcher Button -->
            <button id="tg-chatbot-launcher" onclick="tgChatToggle()" aria-label="Open TG AI Shopping Assistant" title="TG AI Shopping Assistant">
                <i class="tg-launcher-icon fa-solid fa-robot"></i>
                <div id="tg-chat-badge" class="hidden">1</div>
                <div id="tg-chat-online-dot"></div>
            </button>`;
    }

    // ─── Global API (exposed for inline onclick) ──────────────────────────────
    window.tgChatToggle   = () => toggleChat();
    window.tgChatClose    = () => { if (CB.isOpen) toggleChat(); };
    window.tgChatMinimize = () => minimizeChat();
    window.tgChatRefresh  = () => refreshChat();
    window.tgToggleVoice  = () => toggleVoice();
    window.tgToggleMoreActions = () => {
        const container = document.getElementById('tg-more-actions-container');
        const btn = document.getElementById('tg-more-actions-btn');
        if (container && btn) {
            const isExpanded = container.classList.toggle('expanded');
            btn.innerHTML = isExpanded ? 'Less Actions ▴' : 'More Actions ▾';
        }
    };
    window.tgToggleSizeCard = (header) => {
        const card = header.closest('.tg-size-card');
        const wrapper = card.querySelector('.tg-size-inputs-wrapper');
        const arrow = card.querySelector('.tg-size-toggle-arrow');
        if (wrapper) {
            const isCollapsed = wrapper.classList.toggle('collapsed');
            arrow.innerHTML = isCollapsed ? 'Show Guide ▾' : 'Hide Guide ▴';
            scrollBottom();
        }
    };
    window.tgSelectFit    = (btn, fit) => {
        CB.selectedFit = fit;
        document.querySelectorAll('.tg-fit-option').forEach(b => b.classList.remove('selected'));
        btn.classList.add('selected');
    };
    window.tgSubmitSize = () => {
        const h = parseInt(document.getElementById('tg-height-input')?.value || 0);
        const w = parseInt(document.getElementById('tg-weight-input')?.value || 0);
        if (!h || !w || h < 100 || h > 250 || w < 20 || w > 250) {
            alert('Please enter valid height (100-250 cm) and weight (20-250 kg)');
            return;
        }
        appendUserMsg(`Height: ${h}cm, Weight: ${w}kg, Fit: ${CB.selectedFit}`);
        showTyping();
        callApi('size_calc', { height: h, weight: w, fit: CB.selectedFit });
    };
    window.tgQuickAction = (action, payload) => sendQuickAction(action, payload);
    window.tgChatAddToCart = (id, name, price, image) => {
        if (!window.addToCart) {
            appendBotMsg(`✅ Please visit the <a href="${CB.baseUrl}/store" style="color:var(--cb-gold)">product page</a> to add it to your cart!`);
            return;
        }
        window.addToCart(id, name, price, image);
        appendBotMsg(`✅ **${escHtml(name)}** added to cart! 🛒 <a href="${CB.baseUrl}/cart.php" style="color:var(--cb-gold)">View Cart →</a>`);
    };

    // ─── Init ─────────────────────────────────────────────────────────────────
    function init() {
        buildDOM();

        launcher = document.getElementById('tg-chatbot-launcher');
        window_  = document.getElementById('tg-chatbot-window');
        messages = document.getElementById('tg-chat-messages');
        input    = document.getElementById('tg-chat-input');
        sendBtn  = document.getElementById('tg-send-btn');
        voiceBtn = document.getElementById('tg-voice-btn');
        badge    = document.getElementById('tg-chat-badge');
        popup    = document.getElementById('tg-chat-popup');

        if (!launcher || !window_ || !messages || !input) return;

        // Input events
        input.addEventListener('input', () => {
            autoResize();
            sendBtn.disabled = !input.value.trim();
        });

        input.addEventListener('keydown', (e) => {
            if (e.key === 'Enter' && !e.shiftKey) {
                e.preventDefault();
                if (input.value.trim()) sendMessage(input.value.trim());
            }
        });

        sendBtn.addEventListener('click', () => {
            if (input.value.trim()) sendMessage(input.value.trim());
        });

        // Popup click → open chat
        if (popup) popup.addEventListener('click', (e) => {
            if (e.target.classList.contains('tg-popup-close')) return;
            popup.classList.add('hidden');
            if (!CB.isOpen) toggleChat();
        });

        // Keyboard: Escape closes chat
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && CB.isOpen) minimizeChat();
        });

        // Init voice
        initVoice();

        // Load history
        loadHistory();

        // Load welcome config
        loadWelcome();
    }

    // ─── Boot ─────────────────────────────────────────────────────────────────
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }

})();
