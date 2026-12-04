<!-- ════════════════ NAVBAR ════════════════ -->
<nav id="navbar">
    <div class="nav-inner">

        <!-- Logo -->
        <a href="<?= BASE_URL ?>/" class="nav-logo" aria-label="Total Gaming Esports Home">
            <?= tg_logo() ?>
            <div class="nav-logo-text">
                <div class="brand">TOTAL GAMING</div>
                <div class="sub">Esports</div>
            </div>
        </a>

        <!-- Desktop Nav -->
        <div class="nav-links" role="navigation" aria-label="Main navigation">

            <a href="<?= BASE_URL ?>/"
               class="nav-link <?= $page === 'home' ? 'active' : '' ?>">Home</a>

            <a href="<?= BASE_URL ?>/about"
               class="nav-link <?= $page === 'about' ? 'active' : '' ?>">About</a>

            <a href="<?= BASE_URL ?>/team"
               class="nav-link <?= $page === 'team' ? 'active' : '' ?>">Roster</a>

            <a href="<?= BASE_URL ?>/achievements"
               class="nav-link <?= $page === 'achievements' ? 'active' : '' ?>">Achievements</a>

            <a href="<?= BASE_URL ?>/gallery"
               class="nav-link <?= $page === 'gallery' ? 'active' : '' ?>">Gallery</a>

            <a href="<?= BASE_URL ?>/store"
               class="nav-link <?= $page === 'store' ? 'active' : '' ?>"
               style="<?= $page === 'store' ? '' : '' ?>">
                Store
            </a>

            <a href="<?= BASE_URL ?>/partners"
               class="nav-link <?= $page === 'partners' ? 'active' : '' ?>">Partners</a>

            <a href="<?= BASE_URL ?>/contact"
               class="nav-link <?= $page === 'contact' ? 'active' : '' ?>">Contact</a>
        </div>

        <!-- Right Side -->
        <div class="nav-right">
            <!-- Top Fans Game Link -->
            <a href="<?= BASE_URL ?>/top-fans" class="nav-cart-btn" aria-label="Top Fans Hub" style="<?= $page === 'top-fans' ? 'color: var(--gold);' : '' ?>">
                <i class="fas fa-gamepad"></i>
            </a>

            <!-- Cart Icon -->
            <a href="<?= BASE_URL ?>/cart" class="nav-cart-btn" aria-label="Shopping Cart">
                <i class="fas fa-shopping-bag"></i>
                <span id="cart-badge" class="cart-badge" style="display:<?= $cart_count > 0 ? 'flex' : 'none' ?>;">
                    <?= $cart_count ?>
                </span>
            </a>

            <!-- Hamburger -->
            <button id="mobile-menu-btn" class="hamburger-btn" aria-label="Open menu" aria-expanded="false">
                <span></span>
                <span></span>
                <span></span>
            </button>
        </div>
    </div>
</nav>

<!-- ════════════════ MOBILE MENU ════════════════ -->
<div id="mobile-menu" role="dialog" aria-modal="true" aria-label="Navigation menu">
    <div style="display:flex;justify-content:space-between;align-items:center;padding:16px 24px;border-bottom:1px solid var(--black-5);">
        <?= tg_img('images/logo/tg-logo.png', 'TG Logo', '', 'style="height:36px;"') ?>
        <button id="mobile-menu-close" aria-label="Close menu"
                style="width:40px;height:40px;border-radius:50%;background:var(--black-3);border:1px solid var(--black-5);color:var(--white);font-size:1rem;display:flex;align-items:center;justify-content:center;cursor:pointer;">
            <i class="fas fa-times"></i>
        </button>
    </div>

    <nav class="mobile-nav-links" aria-label="Mobile navigation">
        <a href="<?= BASE_URL ?>/" class="mobile-nav-link <?= $page === 'home' ? 'active' : '' ?>">
            Home <i class="fas fa-chevron-right"></i>
        </a>
        <a href="<?= BASE_URL ?>/about" class="mobile-nav-link <?= $page === 'about' ? 'active' : '' ?>">
            About <i class="fas fa-chevron-right"></i>
        </a>
        <a href="<?= BASE_URL ?>/team" class="mobile-nav-link <?= $page === 'team' ? 'active' : '' ?>">
            Roster <i class="fas fa-chevron-right"></i>
        </a>
        <a href="<?= BASE_URL ?>/achievements" class="mobile-nav-link <?= $page === 'achievements' ? 'active' : '' ?>">
            Achievements <i class="fas fa-chevron-right"></i>
        </a>
        <a href="<?= BASE_URL ?>/gallery" class="mobile-nav-link <?= $page === 'gallery' ? 'active' : '' ?>">
            Gallery <i class="fas fa-chevron-right"></i>
        </a>
        <a href="<?= BASE_URL ?>/store" class="mobile-nav-link <?= $page === 'store' ? 'active' : '' ?>">
            Captain's Store <i class="fas fa-chevron-right"></i>
        </a>
        <a href="<?= BASE_URL ?>/partners" class="mobile-nav-link <?= $page === 'partners' ? 'active' : '' ?>">
            Partners <i class="fas fa-chevron-right"></i>
        </a>
        <a href="<?= BASE_URL ?>/contact" class="mobile-nav-link <?= $page === 'contact' ? 'active' : '' ?>">
            Contact <i class="fas fa-chevron-right"></i>
        </a>
    </nav>

    <div style="padding:20px 24px 24px;border-top:1px solid var(--black-5);">
        <div class="mobile-social-links">
            <a href="<?= SOCIAL_YOUTUBE ?>" target="_blank" rel="noopener" class="mobile-social-link" aria-label="YouTube">
                <i class="fab fa-youtube"></i>
            </a>
            <a href="<?= SOCIAL_INSTAGRAM ?>" target="_blank" rel="noopener" class="mobile-social-link" aria-label="Instagram">
                <i class="fab fa-instagram"></i>
            </a>
            <a href="<?= SOCIAL_TWITTER ?>" target="_blank" rel="noopener" class="mobile-social-link" aria-label="Twitter/X">
                <i class="fab fa-x-twitter"></i>
            </a>
            <a href="<?= SOCIAL_DISCORD ?>" target="_blank" rel="noopener" class="mobile-social-link" aria-label="Discord">
                <i class="fab fa-discord"></i>
            </a>
        </div>
        <a href="<?= BASE_URL ?>/store" class="btn mobile-store-btn">
            <i class="fas fa-shopping-bag"></i> Captain's Store
        </a>
    </div>
</div>
