/**
 * ============================================================
 * TOTAL GAMING ESPORTS – Gallery JavaScript
 * assets/js/gallery.js
 * ============================================================
 * Features:
 *  1. Category filter (hide/show .gallery-item by data-category)
 *  2. Lightbox open/close/prev/next
 *  3. Masonry reflow on filter change
 *  4. Load More (show 8 more items)
 *  5. Video popup with iframe embed
 * ============================================================
 */

const TGGallery = (function () {
    'use strict';

    /* ──────────────────────────────────────────────
       STATE
    ────────────────────────────────────────────── */
    const ITEMS_PER_PAGE = 8;
    let currentFilter    = 'all';
    let currentIndex     = 0;
    let allItems         = [];
    let visibleItems     = [];
    let shownCount       = ITEMS_PER_PAGE;

    /* ──────────────────────────────────────────────
       INIT
    ────────────────────────────────────────────── */
    function init() {
        allItems = Array.from(document.querySelectorAll('#gallery-grid .gallery-item'));

        if (allItems.length === 0) return;

        // Attach click to real image items
        allItems.forEach((item, idx) => {
            item.dataset.index = idx;
            item.addEventListener('click', function () {
                const src = this.dataset.src;
                if (src && src.length > 0) {
                    openLightbox(parseInt(this.dataset.index));
                }
            });
        });

        // Filter buttons
        document.querySelectorAll('.gallery-filter-btn').forEach(btn => {
            btn.addEventListener('click', function () {
                const filter = this.dataset.filter;
                setFilter(filter);
                // Update active
                document.querySelectorAll('.gallery-filter-btn').forEach(b => b.classList.remove('active'));
                this.classList.add('active');
            });
        });

        // Close lightbox on backdrop click
        const lb = document.getElementById('lightbox');
        if (lb) {
            lb.addEventListener('click', function (e) {
                if (e.target === lb) closeLightbox();
            });
        }

        // Keyboard events
        document.addEventListener('keydown', handleKeyboard);

        // Initial render
        applyFilter();
        updateLoadMoreBtn();
        updateCountText();
    }

    /* ──────────────────────────────────────────────
       FILTER
    ────────────────────────────────────────────── */
    function setFilter(filter) {
        currentFilter = filter;
        shownCount    = ITEMS_PER_PAGE;
        applyFilter();
        updateLoadMoreBtn();
        updateCountText();
    }

    function applyFilter() {
        // Determine which items match
        if (currentFilter === 'all') {
            visibleItems = [...allItems];
        } else {
            visibleItems = allItems.filter(item =>
                item.dataset.category === currentFilter
            );
        }

        // Hide all first
        allItems.forEach(item => {
            item.classList.add('hidden');
            item.style.animation = '';
        });

        // Show matched items up to shownCount
        const toShow = visibleItems.slice(0, shownCount);
        toShow.forEach((item, i) => {
            item.classList.remove('hidden');
            // Stagger fade-in
            item.style.animation = `none`;
            void item.offsetHeight; // reflow
            item.style.transition = `opacity 0.35s ease ${i * 0.04}s, transform 0.35s ease ${i * 0.04}s`;
            item.style.opacity    = '0';
            item.style.transform  = 'translateY(12px)';
            requestAnimationFrame(() => {
                requestAnimationFrame(() => {
                    item.style.opacity   = '1';
                    item.style.transform = 'translateY(0)';
                });
            });
        });

        // Rebuild index mapping
        visibleItems.forEach((item, i) => {
            item.dataset.visibleIndex = i;
        });
    }

    /* ──────────────────────────────────────────────
       LOAD MORE
    ────────────────────────────────────────────── */
    function loadMore() {
        shownCount += ITEMS_PER_PAGE;
        applyFilter();
        updateLoadMoreBtn();
        updateCountText();
    }

    function updateLoadMoreBtn() {
        const btn  = document.getElementById('load-more-btn');
        const wrap = document.getElementById('load-more-wrap');
        if (!btn || !wrap) return;

        if (visibleItems.length <= shownCount) {
            wrap.style.display = 'none';
        } else {
            wrap.style.display = 'block';
            const remaining = visibleItems.length - shownCount;
            btn.innerHTML = `<i class="fas fa-plus"></i> Load ${Math.min(remaining, ITEMS_PER_PAGE)} More Photos`;
        }
    }

    function updateCountText() {
        const el = document.getElementById('gallery-count-text');
        if (!el) return;
        const shown = Math.min(shownCount, visibleItems.length);
        const total = visibleItems.length;
        if (total === 0) {
            el.textContent = 'No photos in this category yet.';
        } else {
            el.textContent = `Showing ${shown} of ${total} photos`;
        }
    }

    /* ──────────────────────────────────────────────
       LIGHTBOX
    ────────────────────────────────────────────── */
    function openLightbox(idx) {
        // Find position in visibleItems
        const item = allItems[idx];
        const visIdx = visibleItems.indexOf(item);
        currentIndex = visIdx >= 0 ? visIdx : 0;

        renderLightboxImage();

        const lb = document.getElementById('lightbox');
        if (lb) {
            lb.classList.add('open');
            document.body.style.overflow = 'hidden';
        }
    }

    function openPlaceholder(el) {
        // For placeholder cards – show info-only lightbox
        const lb = document.getElementById('lightbox');
        if (!lb) return;

        const imgEl   = document.getElementById('lightbox-img');
        const titleEl = document.getElementById('lightbox-title');
        const catEl   = document.getElementById('lightbox-cat');
        const counter = document.getElementById('lightbox-counter');

        if (imgEl) {
            imgEl.src = '';
            imgEl.style.display = 'none';
        }

        // Show a "coming soon" message in the lightbox
        let placeholder = lb.querySelector('.lb-placeholder-msg');
        if (!placeholder) {
            placeholder = document.createElement('div');
            placeholder.className = 'lb-placeholder-msg';
            placeholder.style.cssText = `
                text-align: center;
                padding: 60px 40px;
                background: rgba(255,255,255,0.03);
                border: 1px solid rgba(245,197,66,0.2);
                border-radius: 16px;
                min-width: 280px;
            `;
            lb.querySelector('.lightbox-img-wrap').appendChild(placeholder);
        }
        placeholder.innerHTML = `
            <div style="font-size:4rem;margin-bottom:16px;">📸</div>
            <div style="font-family:'Bebas Neue',sans-serif;font-size:1.8rem;letter-spacing:3px;color:#F5C542;margin-bottom:8px;">
                PHOTO COMING SOON
            </div>
            <div style="font-size:0.85rem;color:#888;line-height:1.6;">
                ${el.dataset.title || 'Official content will be added soon.'}
            </div>
        `;
        placeholder.style.display = 'block';

        if (titleEl) titleEl.textContent = el.dataset.title || '';
        if (catEl)   catEl.textContent   = el.dataset.category || '';
        if (counter) counter.textContent  = '';

        lb.classList.add('open');
        document.body.style.overflow = 'hidden';
    }

    function closeLightbox() {
        const lb = document.getElementById('lightbox');
        if (lb) {
            lb.classList.remove('open');
            document.body.style.overflow = '';

            // Reset placeholder
            const ph = lb.querySelector('.lb-placeholder-msg');
            if (ph) ph.style.display = 'none';

            const imgEl = document.getElementById('lightbox-img');
            if (imgEl) imgEl.style.display = '';
        }
    }

    function renderLightboxImage() {
        const item = visibleItems[currentIndex];
        if (!item) return;

        const src     = item.dataset.src     || '';
        const title   = item.dataset.title   || '';
        const cat     = item.dataset.category || '';
        const imgEl   = document.getElementById('lightbox-img');
        const titleEl = document.getElementById('lightbox-title');
        const catEl   = document.getElementById('lightbox-cat');
        const counter = document.getElementById('lightbox-counter');

        if (imgEl) {
            imgEl.style.display = '';
            imgEl.src    = src;
            imgEl.alt    = title;
        }
        if (titleEl) titleEl.textContent = title;
        if (catEl)   catEl.textContent   = cat;
        if (counter) counter.textContent = `${currentIndex + 1} / ${visibleItems.length}`;
    }

    function prevImage() {
        if (visibleItems.length === 0) return;
        currentIndex = (currentIndex - 1 + visibleItems.length) % visibleItems.length;
        renderLightboxImage();
    }

    function nextImage() {
        if (visibleItems.length === 0) return;
        currentIndex = (currentIndex + 1) % visibleItems.length;
        renderLightboxImage();
    }

    /* ──────────────────────────────────────────────
       VIDEO POPUP
    ────────────────────────────────────────────── */
    function openVideo(videoId, title) {
        const popup   = document.getElementById('video-popup');
        const iframe  = document.getElementById('video-iframe');

        if (!popup || !iframe) return;

        // Build YouTube embed URL (videoId could be the channel handle or real video ID)
        // For real usage replace with actual YouTube video IDs
        let embedUrl = '';
        if (videoId.startsWith('@') || videoId.length > 11) {
            // Placeholder: link to channel
            embedUrl = `https://www.youtube.com/embed?listType=user_uploads&list=${encodeURIComponent(videoId)}&autoplay=1`;
        } else {
            embedUrl = `https://www.youtube.com/embed/${encodeURIComponent(videoId)}?autoplay=1&rel=0`;
        }

        iframe.src = embedUrl;
        popup.classList.add('open');
        document.body.style.overflow = 'hidden';
    }

    function closeVideo() {
        const popup  = document.getElementById('video-popup');
        const iframe = document.getElementById('video-iframe');
        if (popup)  popup.classList.remove('open');
        if (iframe) iframe.src = '';
        document.body.style.overflow = '';
    }

    /* ──────────────────────────────────────────────
       KEYBOARD HANDLER
    ────────────────────────────────────────────── */
    function handleKeyboard(e) {
        const lbOpen    = document.getElementById('lightbox')?.classList.contains('open');
        const vidOpen   = document.getElementById('video-popup')?.classList.contains('open');

        if (lbOpen) {
            if (e.key === 'ArrowLeft')  prevImage();
            if (e.key === 'ArrowRight') nextImage();
            if (e.key === 'Escape')     closeLightbox();
        }
        if (vidOpen && e.key === 'Escape') {
            closeVideo();
        }
    }

    /* ──────────────────────────────────────────────
       DOM READY
    ────────────────────────────────────────────── */
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        // DOM already loaded (deferred)
        init();
    }

    /* ──────────────────────────────────────────────
       PUBLIC API
    ────────────────────────────────────────────── */
    return {
        openLightbox,
        openPlaceholder,
        closeLightbox,
        prevImage,
        nextImage,
        openVideo,
        closeVideo,
        loadMore,
        setFilter,
    };

})();
