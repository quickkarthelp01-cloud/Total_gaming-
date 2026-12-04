<!-- Primary Meta Tags -->
<title><?= htmlspecialchars($page_title) ?></title>
<meta name="description" content="<?= htmlspecialchars($page_description) ?>">
<meta name="keywords" content="<?= htmlspecialchars($seo_keywords) ?>">
<meta name="author" content="Total Gaming Esports">
<meta name="robots" content="index, follow">
<meta name="base-url" content="<?= BASE_URL ?>">

<!-- Open Graph -->
<meta property="og:type" content="website">
<meta property="og:url" content="<?= htmlspecialchars($canonical) ?>">
<meta property="og:title" content="<?= htmlspecialchars($page_title) ?>">
<meta property="og:description" content="<?= htmlspecialchars($page_description) ?>">
<meta property="og:image" content="<?= htmlspecialchars($page_image) ?>">
<meta property="og:image:width" content="1200">
<meta property="og:image:height" content="630">
<meta property="og:site_name" content="Total Gaming Esports">
<meta property="og:locale" content="en_IN">

<!-- Twitter Card -->
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:site" content="@TGEsportsIndia">
<meta name="twitter:creator" content="@TGEsportsIndia">
<meta name="twitter:title" content="<?= htmlspecialchars($page_title) ?>">
<meta name="twitter:description" content="<?= htmlspecialchars($page_description) ?>">
<meta name="twitter:image" content="<?= htmlspecialchars($page_image) ?>">

<!-- Canonical -->
<link rel="canonical" href="<?= htmlspecialchars($canonical) ?>">

<!-- Structured Data -->
<script type="application/ld+json">
{
    "@context": "https://schema.org",
    "@type": "SportsOrganization",
    "name": "Total Gaming Esports",
    "alternateName": "TG",
    "url": "<?= SITE_URL ?>",
    "logo": "<?= LOGO_FALLBACK ?>",
    "foundingDate": "2020-08-20",
    "founder": { "@type": "Person", "name": "Ajendra Variya", "alternateName": "Ajjubhai94" },
    "areaServed": "India",
    "sport": "Esports",
    "sameAs": [
        "<?= SOCIAL_YOUTUBE ?>",
        "<?= SOCIAL_INSTAGRAM ?>",
        "<?= SOCIAL_TWITTER ?>"
    ]
}
</script>
