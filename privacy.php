<?php
require_once __DIR__ . '/config/site.php';

$page = 'privacy';
$page_title = 'Privacy Policy – ' . SITE_NAME;
$page_description = 'Learn how Total Gaming Esports collects, uses, and protects your personal information on our website and Captain\'s Store.';

include __DIR__ . '/includes/header.php';
?>

<?php
$banner_title = "PRIVACY POLICY";
$banner_tag = "LEGAL CORE";
$banner_desc = "Last Updated: June 2026";
$breadcrumbs = ["Privacy Policy" => ""];
include __DIR__ . '/includes/banner.php';
?>

<section class="section" style="background:var(--black-2);">
    <div class="container max-w-4xl">
        <div class="glass-card" style="padding:48px;line-height:1.8;color:var(--gray-mid);" data-aos="fade-up">
            <h2 class="text-white font-bebas text-2xl tracking-wider mb-4">1. INTRODUCTION</h2>
            <p class="mb-8">
                Welcome to Total Gaming Esports ("TG", "we", "us", "our"). We respect your privacy and are committed to protecting the personal data we collect from you or that you provide to us through our website (<?= SITE_URL ?>) and Captain's Store.
            </p>

            <h2 class="text-white font-bebas text-2xl tracking-wider mb-4">2. DATA WE COLLECT</h2>
            <p class="mb-4">
                We may collect several types of information from and about users of our website, including:
            </p>
            <ul class="list-disc pl-6 mb-8 flex flex-col gap-2">
                <li><strong>Personal Identity Details:</strong> Name, email address, phone number, and shipping/billing address when you purchase merch, contact us, or sign up for newsletters.</li>
                <li><strong>Payment Information:</strong> Transaction identifiers, order details. All payment processing is done securely through our payment provider (Razorpay), and we do not store your credit card or net banking details on our servers.</li>
                <li><strong>Technical Data:</strong> IP address, browser type, operating system, and usage statistics collected via cookies.</li>
            </ul>

            <h2 class="text-white font-bebas text-2xl tracking-wider mb-4">3. HOW WE USE YOUR DATA</h2>
            <p class="mb-4">
                We use information that we collect about you or that you provide to us:
            </p>
            <ul class="list-disc pl-6 mb-8 flex flex-col gap-2">
                <li>To process and deliver your merchandise orders from the Captain's Store.</li>
                <li>To send you updates regarding team divisions, roster announcements, and promotions (if subscribed).</li>
                <li>To respond to your inquiries submitted via our contact forms.</li>
                <li>To monitor, analyze, and improve the performance and security of our website.</li>
            </ul>

            <h2 class="text-white font-bebas text-2xl tracking-wider mb-4">4. COOKIES AND TRACKING</h2>
            <p class="mb-8">
                We use cookies and similar tracking technologies to track the activity on our website and hold certain information. Cookies are files with a small amount of data which may include an anonymous unique identifier. You can instruct your browser to refuse all cookies or to indicate when a cookie is being sent.
            </p>

            <h2 class="text-white font-bebas text-2xl tracking-wider mb-4">5. THIRD-PARTY DISCLOSURE</h2>
            <p class="mb-8">
                We do not sell, trade, or otherwise transfer your personally identifiable information to outside parties except to trusted third parties who assist us in operating our website, conducting our business, or servicing you (such as shipping companies for delivery and Razorpay for payment verification), so long as those parties agree to keep this information confidential.
            </p>

            <h2 class="text-white font-bebas text-2xl tracking-wider mb-4">6. SECURITY OF YOUR DATA</h2>
            <p class="mb-8">
                The security of your personal data is important to us. We implement a variety of security measures, including SSL encryption, to maintain the safety of your personal information when you place an order or submit your data. However, please remember that no method of transmission over the Internet, or method of electronic storage, is 100% secure.
            </p>

            <h2 class="text-white font-bebas text-2xl tracking-wider mb-4">7. CONTACT INFORMATION</h2>
            <p class="mb-0">
                If you have any questions or concerns about this Privacy Policy, please contact our command center via email at <a href="mailto:<?= SITE_EMAIL ?>" class="text-gold hover:underline"><?= SITE_EMAIL ?></a>.
            </p>
        </div>
    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
