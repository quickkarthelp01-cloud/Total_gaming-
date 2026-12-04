<?php
// admin/includes/header.php – Shared Admin Panel Header

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/../../config/site.php';

// Enforce authentication
check_auth();

$current_uri = $_SERVER['SCRIPT_NAME'];
function is_active_admin_page(string $path): bool {
    global $current_uri;
    return str_contains($current_uri, $path);
}
?>
<!DOCTYPE html>
<html lang="en" class="h-full bg-black">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= SITE_NAME ?> | Admin Console</title>
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <!-- FontAwesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Tailwind CSS Play CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- DataTables CSS -->
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.4/css/jquery.dataTables.min.css">
    <!-- DataTables Tailwind Theme -->
    <style>
        body {
            font-family: 'Outfit', sans-serif;
            background-color: #0E0E10;
        }
        .dataTables_wrapper .dataTables_length, 
        .dataTables_wrapper .dataTables_filter, 
        .dataTables_wrapper .dataTables_info, 
        .dataTables_wrapper .dataTables_processing, 
        .dataTables_wrapper .dataTables_paginate {
            color: #9ca3af !important;
        }
        .dataTables_wrapper .dataTables_paginate .paginate_button.current, 
        .dataTables_wrapper .dataTables_paginate .paginate_button.current:hover {
            background: #F5C542 !important;
            border-color: #F5C542 !important;
            color: black !important;
            border-radius: 0.5rem;
        }
        .dataTables_wrapper .dataTables_paginate .paginate_button {
            color: #9ca3af !important;
            border-radius: 0.5rem;
        }
        .dataTables_wrapper .dataTables_paginate .paginate_button:hover {
            background: rgba(245, 197, 66, 0.15) !important;
            color: #F5C542 !important;
            border-color: #F5C542 !important;
        }
        table.dataTable tbody tr {
            background-color: #141416 !important;
            color: #e5e7eb;
        }
        table.dataTable tbody tr:hover {
            background-color: #1c1c20 !important;
        }
        table.dataTable thead th {
            border-bottom: 2px solid rgba(245, 197, 66, 0.2) !important;
            color: #F5C542;
        }
        table.dataTable.no-footer {
            border-bottom: 1px solid rgba(245, 197, 66, 0.1) !important;
        }
        .dataTables_filter input {
            background-color: #0E0E10 !important;
            border: 1px solid #374151 !important;
            color: white !important;
            border-radius: 0.5rem !important;
            padding: 0.375rem 0.75rem !important;
        }
        .dataTables_length select {
            background-color: #0E0E10 !important;
            border: 1px solid #374151 !important;
            color: white !important;
            border-radius: 0.375rem !important;
            padding: 0.25rem 0.5rem !important;
        }
        /* Custom scrollbar */
        ::-webkit-scrollbar {
            width: 6px;
            height: 6px;
        }
        ::-webkit-scrollbar-track {
            background: #0E0E10;
        }
        ::-webkit-scrollbar-thumb {
            background: #27272a;
            border-radius: 3px;
        }
        ::-webkit-scrollbar-thumb:hover {
            background: #3f3f46;
        }
    </style>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        gold: {
                            400: '#FAD05A',
                            500: '#F5C542',
                            600: '#D5A72B'
                        },
                        charcoal: {
                            950: '#0A0A0C',
                            900: '#0E0E10',
                            800: '#141416',
                            700: '#1A1A1E',
                            600: '#27272A'
                        }
                    },
                    fontFamily: {
                        heading: ['Bebas Neue', 'sans-serif'],
                        body: ['Outfit', 'sans-serif']
                    }
                }
            }
        }
    </script>
</head>
<body class="h-full flex overflow-hidden">
    <!-- Mobile Sidebar Backdrop -->
    <div id="sidebar-backdrop" class="fixed inset-0 z-40 bg-black/60 backdrop-blur-sm hidden lg:hidden" onclick="toggleSidebar()"></div>

    <!-- Navigation Sidebar -->
    <aside id="admin-sidebar" class="fixed inset-y-0 left-0 z-50 flex flex-col w-64 bg-charcoal-900 border-r border-gold-500/10 transform -translate-x-full lg:translate-x-0 transition-transform duration-300 ease-in-out lg:static">
        <!-- Logo -->
        <div class="flex items-center gap-3 px-6 py-5 border-b border-gold-500/10">
            <?= tg_logo('h-9 w-9 object-contain') ?>
            <div>
                <h2 class="text-xl font-heading text-white tracking-widest leading-none">THE BLACK FLEET</h2>
                <span class="text-[10px] text-gold-500 tracking-wider font-semibold uppercase leading-none">Command Deck</span>
            </div>
        </div>

        <!-- Ranks / Current Admin Profile -->
        <div class="px-6 py-4 border-b border-gold-500/10 bg-charcoal-950/40">
            <div class="flex items-center gap-3">
                <div class="h-9 w-9 rounded-full bg-charcoal-700 flex items-center justify-center border border-gold-500/20 text-gold-500 font-bold">
                    <?= strtoupper(substr($_SESSION['admin_username'], 0, 2)) ?>
                </div>
                <div class="overflow-hidden">
                    <p class="text-xs font-semibold text-white truncate"><?= htmlspecialchars($_SESSION['admin_username']) ?></p>
                    <span class="inline-block px-2 py-0.5 mt-0.5 text-[9px] font-bold text-black bg-gold-500 rounded uppercase tracking-wider scale-90 origin-left">
                        <?= htmlspecialchars($_SESSION['admin_role_name']) ?>
                    </span>
                </div>
            </div>
        </div>

        <!-- Navigation Menus -->
        <nav class="flex-1 overflow-y-auto px-4 py-4 space-y-1">
            <a href="<?= BASE_URL ?>/admin/dashboard.php" class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors <?= is_active_admin_page('/dashboard.php') ? 'bg-gold-500 text-black font-semibold' : 'text-gray-400 hover:text-white hover:bg-charcoal-800' ?>">
                <i class="fa-solid fa-chart-pie w-5 text-center"></i>
                <span>Dashboard</span>
            </a>

            <?php if (has_permission('manage_settings')): ?>
                <div class="pt-2">
                    <span class="px-3 text-[10px] font-semibold text-gray-500 uppercase tracking-widest">Home Page</span>
                </div>
                <a href="<?= BASE_URL ?>/admin/hero-slider/" class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors <?= is_active_admin_page('/hero-slider/') ? 'bg-gold-500 text-black font-semibold' : 'text-gray-400 hover:text-white hover:bg-charcoal-800' ?>">
                    <i class="fa-solid fa-film w-5 text-center"></i>
                    <span>Hero Slider</span>
                </a>
            <?php endif; ?>

            <?php if (has_permission('manage_rosters')): ?>
                <div class="pt-2">
                    <span class="px-3 text-[10px] font-semibold text-gray-500 uppercase tracking-widest">Roster Management</span>
                </div>
                <a href="<?= BASE_URL ?>/admin/game_titles/" class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors <?= is_active_admin_page('/game_titles/') ? 'bg-gold-500 text-black font-semibold' : 'text-gray-400 hover:text-white hover:bg-charcoal-800' ?>">
                    <i class="fa-solid fa-tags w-5 text-center"></i>
                    <span>Game Titles</span>
                </a>
                <a href="<?= BASE_URL ?>/admin/players/" class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors <?= is_active_admin_page('/players/') ? 'bg-gold-500 text-black font-semibold' : 'text-gray-400 hover:text-white hover:bg-charcoal-800' ?>">
                    <i class="fa-solid fa-gamepad w-5 text-center"></i>
                    <span>Players</span>
                </a>
                <a href="<?= BASE_URL ?>/admin/creators/" class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors <?= is_active_admin_page('/creators/') ? 'bg-gold-500 text-black font-semibold' : 'text-gray-400 hover:text-white hover:bg-charcoal-800' ?>">
                    <i class="fa-solid fa-video w-5 text-center"></i>
                    <span>Content Crew</span>
                </a>
                <a href="<?= BASE_URL ?>/admin/staff/" class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors <?= is_active_admin_page('/staff/') ? 'bg-gold-500 text-black font-semibold' : 'text-gray-400 hover:text-white hover:bg-charcoal-800' ?>">
                    <i class="fa-solid fa-user-tie w-5 text-center"></i>
                    <span>Command Center</span>
                </a>
            <?php endif; ?>

            <?php if (has_permission('manage_achievements')): ?>
                <a href="<?= BASE_URL ?>/admin/achievements/" class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors <?= is_active_admin_page('/achievements/') ? 'bg-gold-500 text-black font-semibold' : 'text-gray-400 hover:text-white hover:bg-charcoal-800' ?>">
                    <i class="fa-solid fa-trophy w-5 text-center"></i>
                    <span>Achievements</span>
                </a>
            <?php endif; ?>

            <?php if (has_permission('manage_gallery')): ?>
                <a href="<?= BASE_URL ?>/admin/gallery/" class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors <?= is_active_admin_page('/gallery/') ? 'bg-gold-500 text-black font-semibold' : 'text-gray-400 hover:text-white hover:bg-charcoal-800' ?>">
                    <i class="fa-solid fa-images w-5 text-center"></i>
                    <span>Gallery</span>
                </a>
            <?php endif; ?>

            <?php if (has_permission('manage_partners')): ?>
                <a href="<?= BASE_URL ?>/admin/partners/" class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors <?= is_active_admin_page('/partners/') ? 'bg-gold-500 text-black font-semibold' : 'text-gray-400 hover:text-white hover:bg-charcoal-800' ?>">
                    <i class="fa-solid fa-handshake w-5 text-center"></i>
                    <span>Partners</span>
                </a>
            <?php endif; ?>

            <?php if (has_permission('manage_news')): ?>
                <a href="<?= BASE_URL ?>/admin/news.php" class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors <?= is_active_admin_page('/news.php') ? 'bg-gold-500 text-black font-semibold' : 'text-gray-400 hover:text-white hover:bg-charcoal-800' ?>">
                    <i class="fa-solid fa-newspaper w-5 text-center"></i>
                    <span>News &amp; Blog</span>
                </a>
            <?php endif; ?>

            <?php if (has_permission('manage_store') || has_permission('manage_orders')): ?>
                <div class="pt-2">
                    <span class="px-3 text-[10px] font-semibold text-gray-500 uppercase tracking-widest">E-Commerce</span>
                </div>
                <?php if (has_permission('manage_store')): ?>
                    <a href="<?= BASE_URL ?>/admin/products/" class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors <?= is_active_admin_page('/products/') ? 'bg-gold-500 text-black font-semibold' : 'text-gray-400 hover:text-white hover:bg-charcoal-800' ?>">
                        <i class="fa-solid fa-shirt w-5 text-center"></i>
                        <span>Products</span>
                    </a>
                    <a href="<?= BASE_URL ?>/admin/coupons.php" class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors <?= is_active_admin_page('/coupons.php') ? 'bg-gold-500 text-black font-semibold' : 'text-gray-400 hover:text-white hover:bg-charcoal-800' ?>">
                        <i class="fa-solid fa-ticket w-5 text-center"></i>
                        <span>Coupons</span>
                    </a>
                    <a href="<?= BASE_URL ?>/admin/chatbot/" class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors <?= is_active_admin_page('/chatbot/') ? 'bg-gold-500 text-black font-semibold' : 'text-gray-400 hover:text-white hover:bg-charcoal-800' ?>">
                        <i class="fa-solid fa-robot w-5 text-center"></i>
                        <span>Store AI Assistant</span>
                    </a>
                <?php endif; ?>
                <?php if (has_permission('manage_orders')): ?>
                    <a href="<?= BASE_URL ?>/admin/orders/" class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors <?= is_active_admin_page('/orders/') ? 'bg-gold-500 text-black font-semibold' : 'text-gray-400 hover:text-white hover:bg-charcoal-800' ?>">
                        <i class="fa-solid fa-truck-ramp-box w-5 text-center"></i>
                        <span>Orders</span>
                    </a>
                <?php endif; ?>
            <?php endif; ?>

            <?php if (has_permission('manage_applications')): ?>
                <div class="pt-2">
                    <span class="px-3 text-[10px] font-semibold text-gray-500 uppercase tracking-widest">Inquiries</span>
                </div>
                <a href="<?= BASE_URL ?>/admin/contacts.php" class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors <?= is_active_admin_page('/contacts.php') ? 'bg-gold-500 text-black font-semibold' : 'text-gray-400 hover:text-white hover:bg-charcoal-800' ?>">
                    <i class="fa-solid fa-envelope w-5 text-center"></i>
                    <span>Contact Messages</span>
                </a>
                <a href="<?= BASE_URL ?>/admin/recruitment.php" class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors <?= is_active_admin_page('/recruitment.php') ? 'bg-gold-500 text-black font-semibold' : 'text-gray-400 hover:text-white hover:bg-charcoal-800' ?>">
                    <i class="fa-solid fa-user-plus w-5 text-center"></i>
                    <span>Recruitment</span>
                </a>
            <?php endif; ?>

            <?php if (has_permission('manage_top_fans')): ?>
                <div class="pt-2">
                    <span class="px-3 text-[10px] font-semibold text-gray-500 uppercase tracking-widest">Fan Zone</span>
                </div>
                <a href="<?= BASE_URL ?>/admin/top-fans/dashboard.php" class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors <?= is_active_admin_page('/top-fans/dashboard.php') ? 'bg-gold-500 text-black font-semibold' : 'text-gray-400 hover:text-white hover:bg-charcoal-800' ?>">
                    <i class="fa-solid fa-chart-line w-5 text-center"></i>
                    <span>Dashboard</span>
                </a>
                <a href="<?= BASE_URL ?>/admin/top-fans/games.php" class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors <?= is_active_admin_page('/top-fans/games.php') ? 'bg-gold-500 text-black font-semibold' : 'text-gray-400 hover:text-white hover:bg-charcoal-800' ?>">
                    <i class="fa-solid fa-gamepad w-5 text-center"></i>
                    <span>Games</span>
                </a>
                <a href="<?= BASE_URL ?>/admin/top-fans/leaderboards.php" class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors <?= is_active_admin_page('/top-fans/leaderboards.php') ? 'bg-gold-500 text-black font-semibold' : 'text-gray-400 hover:text-white hover:bg-charcoal-800' ?>">
                    <i class="fa-solid fa-ranking-star w-5 text-center"></i>
                    <span>Leaderboards</span>
                </a>
                <a href="<?= BASE_URL ?>/admin/top-fans/users.php" class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors <?= is_active_admin_page('/top-fans/users.php') ? 'bg-gold-500 text-black font-semibold' : 'text-gray-400 hover:text-white hover:bg-charcoal-800' ?>">
                    <i class="fa-solid fa-users w-5 text-center"></i>
                    <span>Users</span>
                </a>
                <a href="<?= BASE_URL ?>/admin/top-fans/achievements.php" class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors <?= is_active_admin_page('/top-fans/achievements.php') ? 'bg-gold-500 text-black font-semibold' : 'text-gray-400 hover:text-white hover:bg-charcoal-800' ?>">
                    <i class="fa-solid fa-trophy w-5 text-center"></i>
                    <span>Achievements</span>
                </a>
                <a href="<?= BASE_URL ?>/admin/top-fans/settings.php" class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors <?= is_active_admin_page('/top-fans/settings.php') ? 'bg-gold-500 text-black font-semibold' : 'text-gray-400 hover:text-white hover:bg-charcoal-800' ?>">
                    <i class="fa-solid fa-sliders w-5 text-center"></i>
                    <span>Settings</span>
                </a>
            <?php endif; ?>

            <?php if (has_permission('manage_settings')): ?>
                <div class="pt-2">
                    <span class="px-3 text-[10px] font-semibold text-gray-500 uppercase tracking-widest">Settings</span>
                </div>
                <a href="<?= BASE_URL ?>/admin/settings/" class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors <?= is_active_admin_page('/settings/') ? 'bg-gold-500 text-black font-semibold' : 'text-gray-400 hover:text-white hover:bg-charcoal-800' ?>">
                    <i class="fa-solid fa-sliders w-5 text-center"></i>
                    <span>Website Settings</span>
                </a>
                <a href="<?= BASE_URL ?>/admin/payments/" class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors <?= is_active_admin_page('/payments/') ? 'bg-gold-500 text-black font-semibold' : 'text-gray-400 hover:text-white hover:bg-charcoal-800' ?>">
                    <i class="fa-solid fa-credit-card w-5 text-center"></i>
                    <span>Payment Gateway</span>
                </a>
                <a href="<?= BASE_URL ?>/admin/seo.php" class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors <?= is_active_admin_page('/seo.php') ? 'bg-gold-500 text-black font-semibold' : 'text-gray-400 hover:text-white hover:bg-charcoal-800' ?>">
                    <i class="fa-solid fa-magnifying-glass w-5 text-center"></i>
                    <span>SEO Management</span>
                </a>
                <div class="pt-2">
                    <span class="px-3 text-[10px] font-semibold text-gray-500 uppercase tracking-widest">System</span>
                </div>
                <a href="<?= BASE_URL ?>/admin/logs.php" class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors <?= is_active_admin_page('/logs.php') ? 'bg-gold-500 text-black font-semibold' : 'text-gray-400 hover:text-white hover:bg-charcoal-800' ?>">
                    <i class="fa-solid fa-list-check w-5 text-center"></i>
                    <span>Audit Logs</span>
                </a>
            <?php endif; ?>
        </nav>

        <!-- Exit Deck -->
        <div class="p-4 border-t border-gold-500/10">
            <a href="<?= BASE_URL ?>/admin/logout.php" class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium text-red-400 hover:text-white hover:bg-red-500/10 transition-colors">
                <i class="fa-solid fa-power-off w-5 text-center"></i>
                <span>Leave Command Deck</span>
            </a>
        </div>
    </aside>

    <!-- Main Workspace -->
    <div class="flex-1 flex flex-col min-w-0 overflow-hidden">
        <!-- Top Toolbar -->
        <header class="bg-charcoal-800 border-b border-gold-500/10 h-16 flex items-center justify-between px-6 shrink-0">
            <div class="flex items-center gap-4">
                <button onclick="toggleSidebar()" class="lg:hidden text-gray-400 hover:text-white focus:outline-none">
                    <i class="fa-solid fa-bars text-xl"></i>
                </button>
                <div class="flex items-center gap-2">
                    <span class="text-xs text-gray-400 font-semibold uppercase tracking-widest hidden sm:inline">Current Fleet:</span>
                    <a href="<?= BASE_URL ?>/" target="_blank" class="text-xs text-gold-500 font-bold hover:underline tracking-wider uppercase flex items-center gap-1.5 bg-gold-500/10 border border-gold-500/20 px-2.5 py-1 rounded">
                        <i class="fa-solid fa-arrow-up-right-from-square"></i>Public Portal
                    </a>
                </div>
            </div>
            <div class="flex items-center gap-3">
                <span class="text-gray-500 text-xs hidden md:inline">Server Time: <?= date('Y-m-d H:i') ?> (UTC)</span>
            </div>
        </header>

        <!-- Content Area -->
        <main class="flex-1 overflow-y-auto bg-charcoal-950 p-6">
