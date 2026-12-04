/**
 * hero-slider.js – Total Gaming Esports Cinematic Hero Slider
 * Vanilla JS | No Dependencies | Full Featured
 * Features: Auto-slide, Infinite Loop, Touch Swipe, Keyboard, Pause on Hover, Lazy Load
 */
(function () {
    'use strict';

    /* ── Config (overridden by data-* attributes on #hero-slider) ── */
    const DEFAULT_INTERVAL = 5000; // ms between slides
    const TRANSITION_MS    = 850;  // must match CSS transition duration

    /* ── State ── */
    let slider, track, slides, dots, progressBar, counterEl;
    let current      = 0;
    let total        = 0;
    let autoTimer    = null;
    let interval     = DEFAULT_INTERVAL;
    let isAnimating  = false;
    let isPaused     = false;
    let touchStartX  = 0;
    let touchStartY  = 0;

    /* ─────────────────────────────────────────────
       INIT
    ───────────────────────────────────────────── */
    function init() {
        slider = document.getElementById('hero-slider');
        if (!slider) return;

        track    = slider.querySelector('.hs-track');
        slides   = Array.from(slider.querySelectorAll('.hs-slide'));
        dots     = Array.from(slider.querySelectorAll('.hs-dot'));
        progressBar = slider.querySelector('.hs-progress');
        counterEl   = slider.querySelector('.hs-counter-current');
        total    = slides.length;

        if (total === 0) return;

        // Read config from data attributes
        interval = parseInt(slider.dataset.interval || DEFAULT_INTERVAL, 10);

        // Activate first slide immediately
        activateSlide(0, false);

        // Arrows
        const prevBtn = slider.querySelector('.hs-arrow-prev');
        const nextBtn = slider.querySelector('.hs-arrow-next');
        if (prevBtn) prevBtn.addEventListener('click', goPrev);
        if (nextBtn) nextBtn.addEventListener('click', goNext);

        // Dots
        dots.forEach(function (dot, i) {
            dot.addEventListener('click', function () { goTo(i); });
        });

        // Keyboard
        document.addEventListener('keydown', onKeyDown);

        // Pause on hover/focus
        slider.addEventListener('mouseenter', pause);
        slider.addEventListener('mouseleave', resume);
        slider.addEventListener('focusin',    pause);
        slider.addEventListener('focusout',   resume);

        // Touch/Swipe
        slider.addEventListener('touchstart',  onTouchStart, { passive: true });
        slider.addEventListener('touchend',    onTouchEnd,   { passive: true });
        slider.addEventListener('pointerdown', onPointerDown, { passive: true });
        slider.addEventListener('pointerup',   onPointerUp,  { passive: true });

        // Scroll indicator
        const scrollBtn = slider.querySelector('.hs-scroll');
        if (scrollBtn) {
            scrollBtn.addEventListener('click', function () {
                window.scrollTo({ top: window.innerHeight, behavior: 'smooth' });
            });
        }

        // Start auto
        startAuto();

        // Lazy load subsequent slides
        lazyLoadSlides();

        // Visibility API – pause when tab hidden
        document.addEventListener('visibilitychange', function () {
            if (document.hidden) pause();
            else if (!isPaused) resume();
        });
    }

    /* ─────────────────────────────────────────────
       SLIDE NAVIGATION
    ───────────────────────────────────────────── */
    function activateSlide(index, animate) {
        if (isAnimating && animate) return;
        if (animate) isAnimating = true;

        const prev = slides[current];
        const next = slides[index];

        // Remove active from old slide
        if (prev && prev !== next) {
            prev.classList.add('hs-prev');
            prev.classList.remove('hs-active');

            setTimeout(function () {
                prev.classList.remove('hs-prev');
            }, TRANSITION_MS);
        }

        // Activate new slide
        next.classList.add('hs-active');

        // Lazy load this slide's image
        loadSlideImage(next);

        // Update dots
        dots.forEach(function (d, i) {
            d.classList.toggle('hs-dot-active', i === index);
        });

        // Update counter
        if (counterEl) counterEl.textContent = String(index + 1).padStart(2, '0');

        current = index;

        // Restart progress bar
        if (progressBar) {
            progressBar.classList.remove('hs-running');
            progressBar.style.setProperty('--hs-duration', interval + 'ms');
            void progressBar.offsetWidth; // force reflow
            progressBar.classList.add('hs-running');
        }

        if (animate) {
            setTimeout(function () { isAnimating = false; }, TRANSITION_MS);
        } else {
            isAnimating = false;
        }
    }

    function goTo(index) {
        if (index === current || isAnimating) return;
        const normalised = ((index % total) + total) % total;
        stopAuto();
        activateSlide(normalised, true);
        startAuto();
    }

    function goNext() { goTo(current + 1 >= total ? 0 : current + 1); }
    function goPrev() { goTo(current - 1 < 0 ? total - 1 : current - 1); }

    /* ─────────────────────────────────────────────
       AUTO-PLAY
    ───────────────────────────────────────────── */
    function startAuto() {
        stopAuto();
        if (total <= 1) return;
        autoTimer = setInterval(function () {
            if (!isPaused) goNext();
        }, interval);
    }

    function stopAuto() {
        if (autoTimer) { clearInterval(autoTimer); autoTimer = null; }
        if (progressBar) progressBar.classList.remove('hs-running');
    }

    function pause() {
        isPaused = true;
        if (progressBar) progressBar.style.animationPlayState = 'paused';
    }

    function resume() {
        isPaused = false;
        if (progressBar) progressBar.style.animationPlayState = 'running';
    }

    /* ─────────────────────────────────────────────
       INPUT HANDLERS
    ───────────────────────────────────────────── */
    function onKeyDown(e) {
        if (!isSliderVisible()) return;
        if (e.key === 'ArrowLeft'  || e.key === 'ArrowUp')   { e.preventDefault(); goPrev(); }
        if (e.key === 'ArrowRight' || e.key === 'ArrowDown')  { e.preventDefault(); goNext(); }
    }

    function isSliderVisible() {
        const rect = slider.getBoundingClientRect();
        return rect.top < window.innerHeight && rect.bottom > 0;
    }

    /* Touch */
    function onTouchStart(e) { touchStartX = e.touches[0].clientX; touchStartY = e.touches[0].clientY; }
    function onTouchEnd(e) {
        const dx = e.changedTouches[0].clientX - touchStartX;
        const dy = Math.abs(e.changedTouches[0].clientY - touchStartY);
        if (Math.abs(dx) > 50 && dy < 80) {
            if (dx < 0) goNext(); else goPrev();
        }
    }

    /* Pointer (mouse drag) */
    function onPointerDown(e) { touchStartX = e.clientX; }
    function onPointerUp(e) {
        const dx = e.clientX - touchStartX;
        if (Math.abs(dx) > 80) {
            if (dx < 0) goNext(); else goPrev();
        }
    }

    /* ─────────────────────────────────────────────
       LAZY LOADING
    ───────────────────────────────────────────── */
    function lazyLoadSlides() {
        // Preload the first two slides immediately
        slides.slice(0, 2).forEach(loadSlideImage);

        // Observe the rest
        if ('IntersectionObserver' in window) {
            const observer = new IntersectionObserver(function (entries) {
                entries.forEach(function (entry) {
                    if (entry.isIntersecting) {
                        loadSlideImage(entry.target);
                        observer.unobserve(entry.target);
                    }
                });
            }, { rootMargin: '200px' });

            slides.slice(2).forEach(function (s) { observer.observe(s); });
        } else {
            // Fallback: load all
            slides.forEach(loadSlideImage);
        }
    }

    function loadSlideImage(slide) {
        const img = slide.querySelector('img.hs-bg[data-src]');
        if (img && img.dataset.src) {
            img.src = img.dataset.src;
            img.removeAttribute('data-src');
        }
        const sources = Array.from(slide.querySelectorAll('source[data-srcset]'));
        sources.forEach(function (source) {
            source.srcset = source.dataset.srcset;
            source.removeAttribute('data-srcset');
        });
    }

    /* ─────────────────────────────────────────────
       TYPEWRITER SPECIAL CASE
    ───────────────────────────────────────────── */
    // The typewriter CSS animation is triggered by .hs-active on the slide.
    // When switching back to a typewriter slide, we need to re-trigger by
    // cloning the element briefly.
    function resetTypewriter(slide) {
        const tw = slide.querySelector('.hs-typewriter');
        if (!tw) return;
        const clone = tw.cloneNode(true);
        tw.parentNode.replaceChild(clone, tw);
    }

    /* ─────────────────────────────────────────────
       OBSERVER: Re-trigger animations on re-visit
    ───────────────────────────────────────────── */
    // Mutation observer watches class changes on slides
    function watchSlideChanges() {
        const obs = new MutationObserver(function (mutations) {
            mutations.forEach(function (m) {
                if (m.attributeName === 'class') {
                    const slide = m.target;
                    if (slide.classList.contains('hs-active')) {
                        resetTypewriter(slide);
                    }
                }
            });
        });
        slides.forEach(function (s) {
            obs.observe(s, { attributes: true, attributeFilter: ['class'] });
        });
    }

    /* ─────────────────────────────────────────────
       BOOT
    ───────────────────────────────────────────── */
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () { init(); watchSlideChanges(); });
    } else {
        init();
        watchSlideChanges();
    }

})();
