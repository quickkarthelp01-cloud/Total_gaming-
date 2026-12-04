<?php
require_once __DIR__ . '/config/site.php';

$page = 'terms';
$page_title = 'Terms of Service – ' . SITE_NAME;
$page_description = 'Review the Terms of Service governing the use of the Total Gaming Esports website and the purchase of merchandise from the Captain\'s Store.';

include __DIR__ . '/includes/header.php';
?>

<?php
$banner_title = "TERMS OF SERVICE";
$banner_tag = "RULES OF THE SEA";
$banner_desc = "Last Updated: June 2026";
$breadcrumbs = ["Terms of Service" => ""];
include __DIR__ . '/includes/banner.php';
?>

<section class="section" style="background:var(--black-2);">
    <div class="container max-w-4xl">
        <div class="glass-card" style="padding:48px;line-height:1.8;color:var(--gray-mid);" data-aos="fade-up">
            <h2 class="text-white font-bebas text-2xl tracking-wider mb-4">1. AGREEMENT TO TERMS</h2>
            <p class="mb-8">
                By accessing or using the website of Total Gaming Esports ("TG", "we", "us", "our") at <?= SITE_URL ?>, you agree to be bound by these Terms of Service. If you disagree with any part of these terms, you may not access the website or purchase products from our store.
            </p>

            <h2 class="text-white font-bebas text-2xl tracking-wider mb-4">2. USE OF THE WEBSITE</h2>
            <p class="mb-8">
                You agree to use our website only for lawful purposes. You are prohibited from using the site to post or transmit any material that is defamatory, offensive, or otherwise infringes on intellectual property rights. Unauthorized use or hacking of this site is strictly prohibited and subject to legal action.
            </p>

            <h2 class="text-white font-bebas text-2xl tracking-wider mb-4">3. INTELLECTUAL PROPERTY</h2>
            <p class="mb-8">
                All content on this website, including but not limited to the Total Gaming Esports logo, text, graphics, designs, audio clips, digital downloads, and roster details, is the exclusive property of Total Gaming Esports or its content creators and is protected by copyright, trademark, and other laws. You may not reproduce, distribute, or modify any content without explicit written permission.
            </p>

            <h2 class="text-white font-bebas text-2xl tracking-wider mb-4">4. CAPTAIN'S STORE & PURCHASES</h2>
            <p class="mb-4">
                When placing an order in the Captain's Store, you agree to:
            </p>
            <ul class="list-disc pl-6 mb-8 flex flex-col gap-2">
                <li>Provide accurate shipping addresses, payment details, and email addresses.</li>
                <li>Pay the prices listed for products, including any applicable shipping taxes.</li>
                <li>Understand that we reserve the right to refuse or cancel any order due to stock limitations, pricing errors, or suspected fraudulent activity.</li>
            </ul>

            <h2 class="text-white font-bebas text-2xl tracking-wider mb-4">5. PAYMENTS & RAZORPAY</h2>
            <p class="mb-8">
                Payments on our store are securely processed using Razorpay. By initiating a purchase, you agree to comply with Razorpay's terms of service and acknowledge that we do not store, process, or have access to your raw credit/debit card numbers or passwords.
            </p>

            <h2 class="text-white font-bebas text-2xl tracking-wider mb-4">6. LIMITATION OF LIABILITY</h2>
            <p class="mb-8">
                In no event shall Total Gaming Esports, its founders, players, staff, or sponsors be liable for any direct, indirect, incidental, or consequential damages resulting from the use or inability to use this website, including products purchased through the Captain's Store.
            </p>

            <h2 class="text-white font-bebas text-2xl tracking-wider mb-4">7. GOVERNING LAW</h2>
            <p class="mb-8">
                These Terms of Service shall be governed by and construed in accordance with the laws of India, without regard to its conflict of law provisions. Any disputes arising under these terms shall be subject to the exclusive jurisdiction of the courts located in Gujarat, India.
            </p>

            <h2 class="text-white font-bebas text-2xl tracking-wider mb-4">8. AMENDMENTS</h2>
            <p class="mb-0">
                We reserve the right to modify these terms at any time. Any changes will be posted on this page with an updated "Last Updated" date. Continued use of the website following changes constitutes acceptance of the new terms.
            </p>
        </div>
    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
