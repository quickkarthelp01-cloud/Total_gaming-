<?php
// partners.php – ALLIANCES

require_once __DIR__ . '/config/site.php';
require_once __DIR__ . '/config/database.php';

$page = 'partners';
$page_title = 'Our Partners – Total Gaming Esports';
$page_description = 'Powering the Black Fleet. Strategic alliances that drive esports forward.';

include __DIR__ . '/includes/header.php';
?>

<?php
$banner_title = "OUR PARTNERS";
$banner_tag = "ALLIANCES";
$banner_desc = "Powering the Black Fleet. Strategic alliances that drive esports forward.";
$breadcrumbs = ["Partners" => ""];
include __DIR__ . '/includes/banner.php';
?>

<!-- FEATURED PARTNER -->
<section class="section">
    <div class="container">
        <div class="text-center mb-12" data-aos="fade-up">
            <div class="section-label">TITLE PARTNER</div>
        </div>

        <?php
        $pdo = db();
        $stmt = $pdo->query("SELECT * FROM partners WHERE is_featured=1 ORDER BY sort_order LIMIT 1");
        $featured = $stmt->fetch();
        if ($featured):
        ?>
        <div class="gold-card p-12 text-center" data-aos="fade-up" data-aos-delay="100">
            <div style="font-size: 5rem; font-family: var(--font-heading); color: var(--gold); letter-spacing: 4px; margin-bottom: 1rem;">
                <?= htmlspecialchars($featured['name']) ?>
            </div>
            <div class="badge badge-gold mb-6 mx-auto">TITLE PARTNER</div>
            <p class="text-gray-mid max-w-2xl mx-auto mb-8 text-lg">
                <?= htmlspecialchars($featured['description']) ?>
            </p>
            <?php if (!empty($featured['website_url'])): ?>
            <a href="<?= htmlspecialchars($featured['website_url']) ?>" target="_blank" rel="noopener" class="btn btn-outline">
                Visit Partner <i class="fas fa-external-link-alt ml-2"></i>
            </a>
            <?php endif; ?>
        </div>
        <?php else: ?>
        <div class="gold-card p-12 text-center" data-aos="fade-up" data-aos-delay="100">
            <div style="font-size: 5rem; font-family: var(--font-heading); color: var(--gold); letter-spacing: 4px; margin-bottom: 1rem;">
                iQOO
            </div>
            <div class="badge badge-gold mb-6 mx-auto">TITLE PARTNER</div>
            <p class="text-gray-mid max-w-2xl mx-auto mb-8 text-lg">
                Empowering the next generation of esports champions with ultimate performance and gaming-first innovation. The official smartphone partner of Total Gaming Esports.
            </p>
            <a href="#" class="btn btn-outline">
                Visit iQOO <i class="fas fa-external-link-alt ml-2"></i>
            </a>
        </div>
        <?php endif; ?>
    </div>
</section>

<!-- PARTNERSHIP TIERS -->
<section class="section bg-tg-dark">
    <div class="container">
        <div class="text-center mb-12" data-aos="fade-up">
            <div class="section-label">COLLABORATION</div>
            <h2 class="section-title">PARTNERSHIP <span>TIERS</span></h2>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
            <!-- Tier 1 -->
            <div class="glass-card text-center p-8" style="border-color: rgba(245, 197, 66, 0.5);" data-aos="fade-up" data-aos-delay="100">
                <i class="fas fa-crown text-4xl text-gold mb-4"></i>
                <h3 class="text-2xl font-bebas tracking-wide mb-2">TITLE PARTNER</h3>
                <p class="text-gray-mid text-sm mb-6">Exclusive naming rights and premium jersey placement.</p>
                <ul class="text-left text-sm text-gray-mid space-y-2">
                    <li><i class="fas fa-check text-gold mr-2"></i> Naming Rights</li>
                    <li><i class="fas fa-check text-gold mr-2"></i> Center Jersey Logo</li>
                    <li><i class="fas fa-check text-gold mr-2"></i> Custom Content Series</li>
                </ul>
            </div>

            <!-- Tier 2 -->
            <div class="glass-card text-center p-8" style="border-color: rgba(192, 192, 192, 0.3);" data-aos="fade-up" data-aos-delay="200">
                <i class="fas fa-gamepad text-4xl text-gray-300 mb-4"></i>
                <h3 class="text-2xl font-bebas tracking-wide mb-2 text-gray-300">GAMING PARTNER</h3>
                <p class="text-gray-mid text-sm mb-6">Strategic alignment with our competitive rosters.</p>
                <ul class="text-left text-sm text-gray-mid space-y-2">
                    <li><i class="fas fa-check text-gray-300 mr-2"></i> Sleeve Logo</li>
                    <li><i class="fas fa-check text-gray-300 mr-2"></i> Stream Integration</li>
                    <li><i class="fas fa-check text-gray-300 mr-2"></i> Roster Activation</li>
                </ul>
            </div>

            <!-- Tier 3 -->
            <div class="glass-card text-center p-8" style="border-color: rgba(205, 127, 50, 0.3);" data-aos="fade-up" data-aos-delay="300">
                <i class="fas fa-desktop text-4xl text-amber-600 mb-4"></i>
                <h3 class="text-2xl font-bebas tracking-wide mb-2 text-amber-600">HARDWARE PARTNER</h3>
                <p class="text-gray-mid text-sm mb-6">Powering our players with top-tier equipment.</p>
                <ul class="text-left text-sm text-gray-mid space-y-2">
                    <li><i class="fas fa-check text-amber-600 mr-2"></i> Product Placement</li>
                    <li><i class="fas fa-check text-amber-600 mr-2"></i> Review Content</li>
                    <li><i class="fas fa-check text-amber-600 mr-2"></i> Setup Tours</li>
                </ul>
            </div>

            <!-- Tier 4 -->
            <div class="glass-card text-center p-8" data-aos="fade-up" data-aos-delay="400">
                <i class="fas fa-bullhorn text-4xl text-gray-mid mb-4"></i>
                <h3 class="text-2xl font-bebas tracking-wide mb-2">MEDIA PARTNER</h3>
                <p class="text-gray-mid text-sm mb-6">Amplifying the Black Fleet's voice and reach.</p>
                <ul class="text-left text-sm text-gray-mid space-y-2">
                    <li><i class="fas fa-check text-gray-mid mr-2"></i> Cross-Promotion</li>
                    <li><i class="fas fa-check text-gray-mid mr-2"></i> Event Coverage</li>
                    <li><i class="fas fa-check text-gray-mid mr-2"></i> Exclusive Interviews</li>
                </ul>
            </div>
        </div>
    </div>
</section>

<!-- BENEFITS SHOWCASE -->
<section class="section">
    <div class="container">
        <div class="text-center mb-12" data-aos="fade-up">
            <div class="section-label">VALUE DELIVERED</div>
            <h2 class="section-title">WHY PARTNER <span>WITH US</span></h2>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
            <div class="glass-card-sm flex items-start gap-4 p-6" data-aos="fade-up" data-aos-delay="100">
                <div class="text-3xl">👕</div>
                <div>
                    <h4 class="font-bold text-lg mb-2">Jersey Branding</h4>
                    <p class="text-sm text-gray-mid">Premium visibility during major broadcasts and LAN events.</p>
                </div>
            </div>
            
            <div class="glass-card-sm flex items-start gap-4 p-6" data-aos="fade-up" data-aos-delay="200">
                <div class="text-3xl">📱</div>
                <div>
                    <h4 class="font-bold text-lg mb-2">Social Visibility</h4>
                    <p class="text-sm text-gray-mid">Access to millions of engaged fans across all platforms.</p>
                </div>
            </div>

            <div class="glass-card-sm flex items-start gap-4 p-6" data-aos="fade-up" data-aos-delay="300">
                <div class="text-3xl">🎬</div>
                <div>
                    <h4 class="font-bold text-lg mb-2">Creator Collaborations</h4>
                    <p class="text-sm text-gray-mid">Authentic integration with top gaming influencers.</p>
                </div>
            </div>

            <div class="glass-card-sm flex items-start gap-4 p-6" data-aos="fade-up" data-aos-delay="400">
                <div class="text-3xl">🏆</div>
                <div>
                    <h4 class="font-bold text-lg mb-2">Tournament Exposure</h4>
                    <p class="text-sm text-gray-mid">Brand presence in high-stakes competitive environments.</p>
                </div>
            </div>

            <div class="glass-card-sm flex items-start gap-4 p-6" data-aos="fade-up" data-aos-delay="500">
                <div class="text-3xl">🎪</div>
                <div>
                    <h4 class="font-bold text-lg mb-2">Event Promotions</h4>
                    <p class="text-sm text-gray-mid">On-ground activations and fan meet-and-greets.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- PARTNERSHIP STATS -->
<section class="section py-16 bg-tg-dark border-y border-black-5">
    <div class="container">
        <div class="grid grid-cols-1 md:grid-cols-3 gap-8 text-center">
            <div data-aos="fade-up" data-aos-delay="100">
                <div class="text-4xl font-bebas text-gold mb-2" data-counter="5" data-suffix="+">0</div>
                <div class="text-sm text-gray-mid tracking-widest uppercase">Active Partners</div>
            </div>
            <div data-aos="fade-up" data-aos-delay="200">
                <div class="text-4xl font-bebas text-gold mb-2" data-counter="50" data-suffix="M+">0</div>
                <div class="text-sm text-gray-mid tracking-widest uppercase">Combined Reach</div>
            </div>
            <div data-aos="fade-up" data-aos-delay="300">
                <div class="text-4xl font-bebas text-gold mb-2" data-counter="20" data-suffix="+">0</div>
                <div class="text-sm text-gray-mid tracking-widest uppercase">Events Powered</div>
            </div>
        </div>
    </div>
</section>

<!-- BECOME AN ALLY CTA -->
<section class="section text-center">
    <div class="container max-w-3xl">
        <h2 class="text-5xl font-bebas tracking-wider mb-6" data-aos="fade-up">BECOME AN <span>ALLY</span></h2>
        <p class="text-gray-mid mb-8 text-lg" data-aos="fade-up" data-aos-delay="100">
            We are open to strategic partnerships with brands that share our vision for the future of Indian esports. Let's build something legendary together.
        </p>
        
        <div class="flex flex-col sm:flex-row justify-center gap-4" data-aos="fade-up" data-aos-delay="200">
            <a href="mailto:<?= SITE_BUSINESS_EMAIL ?>" class="btn btn-outline">
                <i class="fas fa-envelope mr-2"></i> <?= SITE_BUSINESS_EMAIL ?>
            </a>
            <a href="<?= BASE_URL ?>/contact?dept=Sponsorship" class="btn btn-gold">
                Send Proposal <i class="fas fa-arrow-right ml-2"></i>
            </a>
        </div>
    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
