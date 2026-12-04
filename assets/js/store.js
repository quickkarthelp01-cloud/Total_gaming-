// assets/js/store.js – TG Captain's Store Filter & Search Logic

'use strict';

const TGStore = {
    products: [],
    filtered: [],
    activePriceRange: 'all',
    sortBy: 'default',
    searchQuery: '',

    init() {
        this.products = Array.from(document.querySelectorAll('.product-card'));
        this.filtered = [...this.products];
        this.bindEvents();
        this.applyFilters();
    },

    bindEvents() {
        // Price range filter change
        const priceFilter = document.getElementById('price-filter');
        if (priceFilter) {
            priceFilter.addEventListener('change', () => {
                this.activePriceRange = priceFilter.value;
                this.applyFilters();
            });
        }

        // Sort By change
        const sortFilter = document.getElementById('store-sort');
        if (sortFilter) {
            sortFilter.addEventListener('change', () => {
                this.sortBy = sortFilter.value;
                this.applyFilters();
            });
        }

        // Search input
        const searchInput = document.getElementById('store-search');
        if (searchInput) {
            let searchTimer;
            searchInput.addEventListener('input', () => {
                clearTimeout(searchTimer);
                searchTimer = setTimeout(() => {
                    this.searchQuery = searchInput.value.toLowerCase().trim();
                    this.applyFilters();
                }, 200);
            });
        }
    },

    applyFilters() {
        this.filtered = this.products.filter(card => {
            const price = parseFloat(card.dataset.price || '0');
            const name = (card.dataset.name || '').toLowerCase();

            // Price filter
            if (this.activePriceRange !== 'all') {
                const [min, max] = this.getPriceRange(this.activePriceRange);
                if (price < min || (max !== null && price > max)) return false;
            }

            // Search filter
            if (this.searchQuery && !name.includes(this.searchQuery)) return false;

            return true;
        });

        // Sort filtering
        this.filtered.sort((a, b) => {
            const pa = parseFloat(a.dataset.price || '0');
            const pb = parseFloat(b.dataset.price || '0');
            
            if (this.sortBy === 'price-low')  return pa - pb;
            if (this.sortBy === 'price-high') return pb - pa;
            
            // Default sort order (based on data-order)
            const oa = parseInt(a.dataset.order || '0');
            const ob = parseInt(b.dataset.order || '0');
            return oa - ob;
        });

        this.render();
    },

    getPriceRange(range) {
        switch (range) {
            case 'under-500':  return [0, 499.99];
            case '500-1000':   return [500, 1000];
            case '1000-2000':  return [1000.01, 2000];
            case 'above-2000': return [2000.01, 999999];
            default:           return [0, null];
        }
    },

    render() {
        // Hide all cards, then show filtered ones
        this.products.forEach(card => card.style.display = 'none');
        this.filtered.forEach(card => card.style.display = 'flex');

        // Update product count
        const countEl = document.getElementById('product-count');
        if (countEl) countEl.textContent = this.filtered.length;

        // Display empty state message if no items are found
        const emptyMsg = document.getElementById('no-products-msg');
        if (emptyMsg) {
            emptyMsg.style.display = this.filtered.length === 0 ? 'block' : 'none';
        }
    }
};

// Initialize store logic on load
document.addEventListener('DOMContentLoaded', () => {
    if (document.getElementById('products-grid')) {
        TGStore.init();
    }
});
