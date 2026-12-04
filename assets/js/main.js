// assets/js/main.js
// TG Esports – Core JavaScript Module

'use strict';

/* ============================================================
   PAGE LOADER
   ============================================================ */
function initLoader() {
    const loader = document.getElementById('page-loader');
    if (!loader) return;

    const hideLoader = () => {
        loader.classList.add('loaded');
        setTimeout(() => { loader.style.display = 'none'; }, 700);
    };

    if (document.readyState === 'complete') {
        setTimeout(hideLoader, 600);
    } else {
        window.addEventListener('load', () => setTimeout(hideLoader, 600));
    }
}

/* ============================================================
   NAVIGATION
   ============================================================ */
function initNavbar() {
    const navbar = document.getElementById('navbar');
    if (!navbar) return;

    // Scroll effect
    const onScroll = () => {
        if (window.scrollY > 60) {
            navbar.classList.add('scrolled');
        } else {
            navbar.classList.remove('scrolled');
        }
    };
    window.addEventListener('scroll', onScroll, { passive: true });
    onScroll();

    // Mobile menu
    const mobileBtn = document.getElementById('mobile-menu-btn');
    const mobileMenu = document.getElementById('mobile-menu');
    const mobileClose = document.getElementById('mobile-menu-close');

    if (mobileBtn && mobileMenu) {
        mobileBtn.addEventListener('click', () => {
            mobileMenu.classList.toggle('open');
            mobileBtn.classList.toggle('open');
            document.body.style.overflow = mobileMenu.classList.contains('open') ? 'hidden' : '';
        });

        mobileClose?.addEventListener('click', () => {
            mobileMenu.classList.remove('open');
            mobileBtn.classList.remove('open');
            document.body.style.overflow = '';
        });

        // Close on overlay click
        mobileMenu.addEventListener('click', (e) => {
            if (e.target === mobileMenu) {
                mobileMenu.classList.remove('open');
                mobileBtn.classList.remove('open');
                document.body.style.overflow = '';
            }
        });
    }
}

/* ============================================================
   COUNTER ANIMATION
   ============================================================ */
function animateCounter(el, target, duration = 2000, prefix = '', suffix = '') {
    const isDecimal = target % 1 !== 0;
    const start = performance.now();

    const step = (timestamp) => {
        const elapsed = timestamp - start;
        const progress = Math.min(elapsed / duration, 1);
        // Ease out cubic
        const eased = 1 - Math.pow(1 - progress, 3);
        const current = isDecimal
            ? (eased * target).toFixed(1)
            : Math.floor(eased * target);
        el.textContent = prefix + current + suffix;
        if (progress < 1) requestAnimationFrame(step);
    };
    requestAnimationFrame(step);
}

function initCounters() {
    const counters = document.querySelectorAll('[data-counter]');
    if (!counters.length) return;

    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting && !entry.target.dataset.animated) {
                entry.target.dataset.animated = '1';
                const target = parseFloat(entry.target.dataset.counter);
                const prefix = entry.target.dataset.prefix || '';
                const suffix = entry.target.dataset.suffix || '';
                animateCounter(entry.target, target, 2200, prefix, suffix);
            }
        });
    }, { threshold: 0.5 });

    counters.forEach(c => observer.observe(c));
}

/* ============================================================
   MOUSE PARALLAX
   ============================================================ */
function initParallax() {
    const heroLogo = document.querySelector('.hero-logo');
    if (!heroLogo) return;

    let tX = 0, tY = 0, cX = 0, cY = 0;
    const strength = 15;

    document.addEventListener('mousemove', (e) => {
        const cx = window.innerWidth / 2;
        const cy = window.innerHeight / 2;
        tX = (e.clientX - cx) / cx * strength;
        tY = (e.clientY - cy) / cy * strength;
    });

    const raf = () => {
        cX += (tX - cX) * 0.08;
        cY += (tY - cY) * 0.08;
        heroLogo.style.transform = `translate(${cX}px, ${cY}px)`;
        requestAnimationFrame(raf);
    };
    requestAnimationFrame(raf);
}

/* ============================================================
   SCROLL REVEAL (AOS INIT)
   ============================================================ */
function initScrollReveal() {
    if (typeof AOS !== 'undefined') {
        AOS.init({
            duration: 700,
            easing: 'ease-out-cubic',
            once: true,
            offset: 80,
            disable: window.innerWidth < 375
        });
    }
}

/* ============================================================
   GSAP HERO ENTRANCE
   ============================================================ */
function initHeroAnimation() {
    if (typeof gsap === 'undefined') return;
    const heroSection = document.getElementById('hero');
    if (!heroSection) return;

    gsap.set('.hero-logo', { opacity: 0, scale: 0.7, y: 30 });
    gsap.set('.hero-org-name', { opacity: 0, y: 50 });
    gsap.set('.hero-tagline', { opacity: 0, y: 30 });
    gsap.set('.hero-cta-group', { opacity: 0, y: 30 });
    gsap.set('.scroll-indicator', { opacity: 0 });

    const tl = gsap.timeline({ delay: 0.8 });
    tl
        .to('.hero-logo', { opacity: 1, scale: 1, y: 0, duration: 1, ease: 'back.out(1.5)' })
        .to('.hero-org-name', { opacity: 1, y: 0, duration: 0.8, ease: 'power3.out' }, '-=0.4')
        .to('.hero-tagline', { opacity: 1, y: 0, duration: 0.6, ease: 'power2.out' }, '-=0.3')
        .to('.hero-cta-group', { opacity: 1, y: 0, duration: 0.6, ease: 'power2.out' }, '-=0.2')
        .to('.scroll-indicator', { opacity: 1, duration: 0.5 });
}

/* ============================================================
   SMOOTH SCROLL TO ANCHOR
   ============================================================ */
function initSmoothScroll() {
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', (e) => {
            const target = document.querySelector(anchor.getAttribute('href'));
            if (target) {
                e.preventDefault();
                const offset = 90;
                const top = target.getBoundingClientRect().top + window.scrollY - offset;
                window.scrollTo({ top, behavior: 'smooth' });
            }
        });
    });
}

/* ============================================================
   TOAST NOTIFICATIONS
   ============================================================ */
window.TGToast = {
    show(message, type = 'info', duration = 3500) {
        let container = document.getElementById('toast-container');
        if (!container) {
            container = document.createElement('div');
            container.id = 'toast-container';
            document.body.appendChild(container);
        }

        const icons = { success: '✅', error: '❌', info: '⚡', cart: '🛍️' };
        const toast = document.createElement('div');
        toast.className = `toast toast-${type}`;
        toast.innerHTML = `<span>${icons[type] || icons.info}</span><span>${message}</span>`;
        container.appendChild(toast);

        requestAnimationFrame(() => {
            requestAnimationFrame(() => toast.classList.add('show'));
        });

        setTimeout(() => {
            toast.classList.remove('show');
            setTimeout(() => toast.remove(), 400);
        }, duration);
    }
};

/* ============================================================
   FAQ ACCORDION
   ============================================================ */
function initFAQ() {
    document.querySelectorAll('.faq-question').forEach(q => {
        q.addEventListener('click', () => {
            const item = q.closest('.faq-item');
            const isOpen = item.classList.contains('open');

            document.querySelectorAll('.faq-item.open').forEach(i => i.classList.remove('open'));
            if (!isOpen) item.classList.add('open');
        });
    });
}

/* ============================================================
   CART BADGE UPDATER
   ============================================================ */
function updateCartBadge() {
    const cart = JSON.parse(localStorage.getItem('tg_cart') || '[]');
    const count = cart.reduce((sum, i) => sum + (i.qty || 1), 0);
    const badge = document.getElementById('cart-badge');
    if (badge) {
        badge.textContent = count;
        badge.style.display = count > 0 ? 'flex' : 'none';
    }
}

/* ============================================================
   WISHLIST TOGGLE
   ============================================================ */
window.TGWishlist = {
    get() { return JSON.parse(localStorage.getItem('tg_wishlist') || '[]'); },
    has(id) { return this.get().includes(id); },
    toggle(id, btn) {
        let list = this.get();
        if (list.includes(id)) {
            list = list.filter(i => i !== id);
            if (btn) btn.classList.remove('active');
            TGToast.show('Removed from wishlist', 'info');
        } else {
            list.push(id);
            if (btn) btn.classList.add('active');
            TGToast.show('Added to wishlist!', 'success');
        }
        localStorage.setItem('tg_wishlist', JSON.stringify(list));
    }
};

/* ============================================================
   SWIPER PARTNER CAROUSEL INIT
   ============================================================ */
function initPartnerSwiper() {
    if (typeof Swiper === 'undefined') return;
    const el = document.querySelector('.partner-swiper');
    if (!el) return;

    new Swiper('.partner-swiper', {
        slidesPerView: 2,
        spaceBetween: 24,
        loop: true,
        autoplay: { delay: 2500, disableOnInteraction: false, pauseOnMouseEnter: true },
        breakpoints: {
            640:  { slidesPerView: 3 },
            1024: { slidesPerView: 4 },
            1280: { slidesPerView: 5 },
        },
        pagination: { el: '.swiper-pagination', clickable: true }
    });
}

/* ============================================================
   TEAM SWIPER (Home featured)
   ============================================================ */
function initTeamSwiper() {
    if (typeof Swiper === 'undefined') return;
    const el = document.querySelector('.team-swiper');
    if (!el) return;

    new Swiper('.team-swiper', {
        slidesPerView: 1,
        spaceBetween: 24,
        loop: true,
        centeredSlides: true,
        autoplay: { delay: 3500, disableOnInteraction: false },
        pagination: { el: '.team-swiper-pagination', clickable: true },
        navigation: {
            nextEl: '.team-swiper-next',
            prevEl: '.team-swiper-prev',
        },
        breakpoints: {
            640:  { slidesPerView: 2 },
            1024: { slidesPerView: 3 },
        }
    });
}

/* ============================================================
   NEWSLETTER FORM
   ============================================================ */
function initNewsletterForm() {
    document.querySelectorAll('.newsletter-form').forEach(form => {
        form.addEventListener('submit', async (e) => {
            e.preventDefault();
            const email = form.querySelector('input[type="email"]')?.value;
            if (!email) return;

            const btn = form.querySelector('button[type="submit"]');
            const origText = btn?.textContent;
            if (btn) { btn.textContent = '...'; btn.disabled = true; }

            try {
                const basePath = document.querySelector('meta[name="base-url"]')?.content || '';
                const res = await fetch(basePath + '/api/newsletter', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ email })
                });
                const data = await res.json();
                if (data.success) {
                    TGToast.show('You\'re now part of the Fleet!', 'success');
                    form.reset();
                } else {
                    TGToast.show(data.message || 'Something went wrong.', 'error');
                }
            } catch {
                TGToast.show('Connection error. Try again.', 'error');
            } finally {
                if (btn) { btn.textContent = origText; btn.disabled = false; }
            }
        });
    });
}

/* ============================================================
   PAGE TRANSITIONS (GSAP)
   ============================================================ */
function initPageTransitions() {
    if (typeof gsap === 'undefined') return;

    // Fade in on load
    gsap.from('main', { opacity: 0, y: 20, duration: 0.6, ease: 'power2.out', delay: 0.2 });

    // Transition out on link click
    document.querySelectorAll('a[href]').forEach(link => {
        const href = link.getAttribute('href');
        if (!href || href.startsWith('#') || href.startsWith('javascript') || link.target === '_blank') return;
        if (!href.match(/\.(jpg|jpeg|png|gif|pdf|zip)$/i)) {
            link.addEventListener('click', (e) => {
                e.preventDefault();
                gsap.to('main', {
                    opacity: 0, y: -15, duration: 0.3, ease: 'power2.in',
                    onComplete: () => { window.location.href = href; }
                });
            });
        }
    });
}

/* ============================================================
   GOLD HOVER EFFECT ON CARDS
   ============================================================ */
function initCardEffects() {
    document.querySelectorAll('.gold-card, .glass-card, .player-card, .trophy-card').forEach(card => {
        card.addEventListener('mousemove', (e) => {
            const rect = card.getBoundingClientRect();
            const x = ((e.clientX - rect.left) / rect.width) * 100;
            const y = ((e.clientY - rect.top) / rect.height) * 100;
            card.style.setProperty('--mx', x + '%');
            card.style.setProperty('--my', y + '%');
        });
    });
}

/* ============================================================
   SCROLL TO TOP
   ============================================================ */
function initScrollTop() {
    const btn = document.getElementById('scroll-top');
    if (!btn) return;

    window.addEventListener('scroll', () => {
        btn.style.opacity = window.scrollY > 500 ? '1' : '0';
        btn.style.pointerEvents = window.scrollY > 500 ? 'all' : 'none';
    }, { passive: true });

    btn.addEventListener('click', () => window.scrollTo({ top: 0, behavior: 'smooth' }));
}

/* ============================================================
   INIT ALL
   ============================================================ */
document.addEventListener('DOMContentLoaded', () => {
    initLoader();
    initNavbar();
    initCounters();
    initParallax();
    initScrollReveal();
    initHeroAnimation();
    initSmoothScroll();
    initFAQ();
    updateCartBadge();
    initPartnerSwiper();
    initTeamSwiper();
    initNewsletterForm();
    initCardEffects();
    initScrollTop();

    // Init page transitions last (after a tiny delay to avoid intercepting the initial load)
    setTimeout(initPageTransitions, 100);
});
