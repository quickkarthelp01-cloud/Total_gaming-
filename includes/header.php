<?php
// includes/header.php – Master header template
// Required variables: $page, $page_title, $page_description, $page_image (optional)

if (session_status() === PHP_SESSION_NONE) session_start();

require_once __DIR__ . '/../config/site.php';

$page            = $page ?? 'home';
$page_title      = $page_title ?? DEFAULT_META_TITLE;
$page_description = $page_description ?? DEFAULT_META_DESC;
$page_image      = $page_image ?? DEFAULT_OG_IMAGE;
$canonical       = BASE_URL . strtok($_SERVER['REQUEST_URI'] ?? '/', '?');

// Cart count
$cart_count = 0;
if (isset($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $item) {
        $cart_count += ($item['qty'] ?? 1);
    }
}

// Load dynamic website appearance colors
$appearance = get_appearance_settings();
$primary_color = $appearance['primary_color'];
$secondary_color = $appearance['secondary_color'];
$accent_color = $appearance['accent_color'];
$header_background = $appearance['header_background'];
$footer_background = $appearance['footer_background'];

// Load dynamic Favicon path
$favicon_path = get_site_setting('favicon', 'assets/images/logo/favicon.ico');
if (!str_starts_with($favicon_path, 'http') && !str_starts_with($favicon_path, '/')) {
    $favicon_path = BASE_URL . '/' . $favicon_path;
}

// Load dynamic SEO Keywords
$seo_keywords = get_site_setting('seo_keywords', 'Total Gaming Esports, TG, Free Fire MAX, Indian Esports, Ajjubhai94, The Black Fleet, esports India');

// Load dynamic Tracking integration settings
$tracking = get_tracking_settings();
$tracking_enabled = $tracking['tracking_enabled'];
$ga_id = $tracking['google_analytics_id'];
$gtm_id = $tracking['google_tag_manager_id'];
$pixel_id = $tracking['meta_pixel_id'];
?>
<!DOCTYPE html>
<html lang="en" prefix="og: http://ogp.me/ns#">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">

    <?php include __DIR__ . '/seo.php'; ?>

    <!-- Favicon -->
    <link rel="icon" type="image/x-icon" href="<?= htmlspecialchars($favicon_path) ?>">
    <link rel="apple-touch-icon" href="<?= htmlspecialchars($favicon_path) ?>">
    <meta name="theme-color" content="<?= $primary_color ?>">

    <!-- Preconnect -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="preconnect" href="https://cdnjs.cloudflare.com">

    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Teko:wght@300;400;500;600;700&family=Inter:wght@300;400;500;600;700;800;900&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <!-- Tailwind CSS Play CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        'gold':      '<?= $primary_color ?>',
                        'gold-dark': '<?= $secondary_color ?>',
                        'tg-black':  '<?= $header_background ?>',
                        'tg-dark':   '<?= $footer_background ?>',
                        'tg-card':   '#1A1A1A',
                        'tg-red':    '<?= $accent_color ?>',
                    },
                    fontFamily: {
                        'bebas':  ['"Bebas Neue"', 'sans-serif'],
                        'teko':   ['Teko', 'sans-serif'],
                        'inter':  ['Inter', 'sans-serif'],
                        'poppins': ['Poppins', 'sans-serif'],
                    }
                }
            }
        }
    </script>

    <!-- Global Analytics Integration Scripts -->
    <?php if ($tracking_enabled): ?>
        <?php if (!empty($ga_id)): ?>
            <!-- Google Analytics -->
            <script async src="https://www.googletagmanager.com/gtag/js?id=<?= htmlspecialchars($ga_id) ?>"></script>
            <script>
                window.dataLayer = window.dataLayer || [];
                function gtag(){dataLayer.push(arguments);}
                gtag('js', new Date());
                gtag('config', '<?= htmlspecialchars($ga_id) ?>');
            </script>
        <?php endif; ?>
        
        <?php if (!empty($gtm_id)): ?>
            <!-- Google Tag Manager -->
            <script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':
            new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],
            j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src=
            'https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);
            })(window,document,'script','dataLayer','<?= htmlspecialchars($gtm_id) ?>');</script>
        <?php endif; ?>

        <?php if (!empty($pixel_id)): ?>
            <!-- Meta Pixel Code -->
            <script>
            !function(f,b,e,v,n,t,s)
            {if(f.fbq)return;n=f.fbq=function(){n.callMethod?
            n.callMethod.apply(n,arguments):n.queue.push(arguments)};
            if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';
            n.queue=[];t=b.createElement(e);t.async=!0;
            t.src=v;s=b.getElementsByTagName(e)[0];
            s.parentNode.insertBefore(n,s)}(window, document,'script',
            'https://connect.facebook.net/en_US/fbevents.js');
            fbq('init', '<?= htmlspecialchars($pixel_id) ?>');
            fbq('track', 'PageView');
            </script>
            <noscript><img height="1" width="1" style="display:none"
            src="https://www.facebook.com/tr?id=<?= htmlspecialchars($pixel_id) ?>&ev=PageView&noscript=1"
            /></noscript>
        <?php endif; ?>
    <?php endif; ?>

    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" crossorigin="anonymous">

    <!-- AOS -->
    <link rel="stylesheet" href="https://unpkg.com/aos@2.3.1/dist/aos.css">

    <!-- Swiper CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css">

    <!-- Custom Styles -->
    <link rel="stylesheet" href="<?= ASSETS_URL ?>/css/style.css">

    <!-- Dynamic Appearance Colors Override -->
    <style>
        :root {
            --gold: <?= $primary_color ?>;
            --gold-dark: <?= $secondary_color ?>;
            --red: <?= $accent_color ?>;
            --black: <?= $header_background ?>;
            --black-2: <?= $footer_background ?>;
        }
        #navbar {
            background-color: <?= $header_background ?> !important;
        }
        #footer {
            background-color: <?= $footer_background ?> !important;
        }
    </style>

    <!-- Structured Data loaded from seo.php -->

    <?= $extra_head ?? '' ?>
</head>
<body class="bg-tg-black text-white font-inter overflow-x-hidden">
<?php if ($tracking_enabled && !empty($gtm_id)): ?>
<!-- Google Tag Manager (noscript) -->
<noscript><iframe src="https://www.googletagmanager.com/ns.html?id=<?= htmlspecialchars($gtm_id) ?>"
height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>
<!-- End Google Tag Manager (noscript) -->
<?php endif; ?>

<!-- ════════════════ PAGE LOADER ════════════════ -->
<div id="page-loader">
    <div style="display:flex;flex-direction:column;align-items:center;text-align:center;">
        <?= tg_img('images/logo/tg-logo.png', 'TG', 'loader-logo') ?>
        <div class="loader-bar"></div>
        <div style="font-family:'Bebas Neue',sans-serif;letter-spacing:4px;color:#F5C542;margin-top:16px;font-size:0.85rem;opacity:0.6;">THE BLACK FLEET</div>
    </div>
</div>

<?php include __DIR__ . '/navbar.php'; ?>

<!-- ════════════════ MAIN CONTENT ════════════════ -->
<main id="main-content">
