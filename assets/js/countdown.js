// assets/js/countdown.js – TG Esports Countdown Timer

'use strict';

/**
 * Initialize a countdown timer
 * @param {string} targetDateStr - ISO date string "YYYY-MM-DD HH:MM:SS"
 * @param {HTMLElement} dayEl
 * @param {HTMLElement} hourEl
 * @param {HTMLElement} minEl
 * @param {HTMLElement} secEl
 * @param {Function} [onComplete] - callback when countdown reaches 0
 */
function initCountdown(targetDateStr, dayEl, hourEl, minEl, secEl, onComplete) {
    const target = new Date(targetDateStr).getTime();

    function pad(n) { return String(n).padStart(2, '0'); }

    function tick() {
        const now = Date.now();
        const diff = target - now;

        if (diff <= 0) {
            if (dayEl)  dayEl.textContent  = '00';
            if (hourEl) hourEl.textContent = '00';
            if (minEl)  minEl.textContent  = '00';
            if (secEl)  secEl.textContent  = '00';
            if (typeof onComplete === 'function') onComplete();
            return;
        }

        const days  = Math.floor(diff / (1000 * 60 * 60 * 24));
        const hours = Math.floor((diff % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
        const mins  = Math.floor((diff % (1000 * 60 * 60)) / (1000 * 60));
        const secs  = Math.floor((diff % (1000 * 60)) / 1000);

        if (dayEl)  dayEl.textContent  = pad(days);
        if (hourEl) hourEl.textContent = pad(hours);
        if (minEl)  minEl.textContent  = pad(mins);
        if (secEl)  secEl.textContent  = pad(secs);

        requestAnimationFrame(() => {
            setTimeout(tick, 1000);
        });
    }

    tick();
}

// Auto-init on pages with #countdown-timer
document.addEventListener('DOMContentLoaded', () => {
    const container = document.getElementById('countdown-timer');
    if (!container) return;

    const targetDate = container.dataset.target;
    if (!targetDate) return;

    const dayEl  = document.getElementById('cd-days');
    const hourEl = document.getElementById('cd-hours');
    const minEl  = document.getElementById('cd-mins');
    const secEl  = document.getElementById('cd-secs');

    const onComplete = () => {
        const msgEl = document.getElementById('countdown-complete-msg');
        if (msgEl) {
            msgEl.style.display = 'block';
            container.style.display = 'none';
        }
    };

    initCountdown(targetDate, dayEl, hourEl, minEl, secEl, onComplete);
});
