<?php
// setup/install.php – Database Installer & Seeder
// Visit http://localhost/TG/setup to run

error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/site.php';

$host = DB_HOST;
$user = DB_USER;
$pass = DB_PASS;
$dbname = DB_NAME;

// Connect without DB first to create it
try {
    $pdo = new PDO("mysql:host=$host;charset=utf8mb4", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("MySQL connection failed: " . $e->getMessage());
}

$log = [];

function runSQL(PDO $pdo, string $sql, string $label): void {
    global $log;
    try {
        $pdo->exec($sql);
        $log[] = "✅ $label";
    } catch (PDOException $e) {
        $log[] = "❌ $label: " . $e->getMessage();
    }
}

// Create Database
runSQL($pdo, "CREATE DATABASE IF NOT EXISTS `$dbname` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci", "Create database `$dbname`");
runSQL($pdo, "USE `$dbname`", "Select database");

// Disable foreign key checks for clean teardown
runSQL($pdo, "SET FOREIGN_KEY_CHECKS = 0", "Disable foreign key checks");

// Drop existing tables to ensure clean schema update
$tables = [
    'payment_settings',
    'activity_logs',
    'recruitment_applications',
    'seo_settings',
    'news',
    'website_settings',
    'admins',
    'role_permissions',
    'permissions',
    'roles',
    'order_items',
    'reviews',
    'orders',
    'coupons',
    'products',
    'product_categories',
    'gallery',
    'gallery_categories',
    'achievements',
    'player_awards',
    'player_social_links',
    'player_timeline',
    'player_gallery',
    'player_tournaments',
    'player_achievements',
    'player_statistics',
    'players',
    'staff',
    'creators',
    'partners',
    'contact_messages',
    'newsletter',
    'notify_me'
];

foreach ($tables as $table) {
    runSQL($pdo, "DROP TABLE IF EXISTS `$table`", "Drop table `$table` if exists");
}

runSQL($pdo, "SET FOREIGN_KEY_CHECKS = 1", "Enable foreign key checks");

// ===== CREATE TABLES =====

// Roles
runSQL($pdo, "CREATE TABLE `roles` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(100) NOT NULL UNIQUE,
    `description` VARCHAR(255),
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4", "Create `roles` table");

// Permissions
runSQL($pdo, "CREATE TABLE `permissions` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(100) NOT NULL UNIQUE,
    `slug` VARCHAR(100) NOT NULL UNIQUE,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4", "Create `permissions` table");

// Role Permissions
runSQL($pdo, "CREATE TABLE `role_permissions` (
    `role_id` INT NOT NULL,
    `permission_id` INT NOT NULL,
    PRIMARY KEY (`role_id`, `permission_id`),
    FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE,
    FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4", "Create `role_permissions` table");

// Admins
runSQL($pdo, "CREATE TABLE `admins` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `username` VARCHAR(100) NOT NULL UNIQUE,
    `email` VARCHAR(150) NOT NULL UNIQUE,
    `password_hash` VARCHAR(255) NOT NULL,
    `role_id` INT NOT NULL,
    `status` ENUM('Active','Inactive') DEFAULT 'Active',
    `last_login` DATETIME DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4", "Create `admins` table");

// Website Settings (Single Row Structure)
runSQL($pdo, "CREATE TABLE `website_settings` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `website_name` VARCHAR(255) DEFAULT 'Total Gaming Esports',
    `website_short_name` VARCHAR(255) DEFAULT 'TG',
    `website_tagline` VARCHAR(255) DEFAULT 'TG – Mange Kya – Booyah! Booyah! Booyah!',
    `website_description` TEXT,
    `logo` VARCHAR(255) DEFAULT 'assets/images/logo/tg-logo.png',
    `logo_dark` VARCHAR(255) DEFAULT 'assets/images/logo/tg-logo.png',
    `logo_light` VARCHAR(255) DEFAULT 'assets/images/logo/tg-logo.png',
    `favicon` VARCHAR(255) DEFAULT 'assets/images/logo/favicon.ico',
    `business_email` VARCHAR(255) DEFAULT 'business@totalgamingesports.com',
    `support_email` VARCHAR(255) DEFAULT 'contact@totalgamingesports.com',
    `phone` VARCHAR(50) DEFAULT '+91 98765 43210',
    `whatsapp` VARCHAR(50) DEFAULT '+91 98765 43210',
    `address` TEXT,
    `google_maps` TEXT,
    `youtube_url` VARCHAR(255) DEFAULT 'https://www.youtube.com/@AjjuBhai94',
    `instagram_url` VARCHAR(255) DEFAULT 'https://www.instagram.com/totalgamingesports/',
    `facebook_url` VARCHAR(255) DEFAULT 'https://facebook.com/totalgamingesports',
    `twitter_url` VARCHAR(255) DEFAULT 'https://twitter.com/TGEsportsIndia',
    `discord_url` VARCHAR(255) DEFAULT 'https://discord.gg/totalgaming',
    `telegram_url` VARCHAR(255) DEFAULT 'https://t.me/totalgamingesports',
    `linkedin_url` VARCHAR(255) DEFAULT 'https://linkedin.com/company/totalgamingesports',
    `footer_text` TEXT,
    `footer_description` TEXT,
    `seo_title` VARCHAR(255) DEFAULT 'Total Gaming Esports | India\'s Premier Esports Organization',
    `seo_description` TEXT,
    `seo_keywords` TEXT,
    `og_title` VARCHAR(255) DEFAULT 'Total Gaming Esports',
    `og_description` TEXT,
    `og_image` VARCHAR(255) DEFAULT 'assets/images/logo/tg-logo.png',
    `google_analytics_id` VARCHAR(100) DEFAULT '',
    `google_tag_manager_id` VARCHAR(100) DEFAULT '',
    `meta_pixel_id` VARCHAR(100) DEFAULT '',
    `primary_color` VARCHAR(50) DEFAULT '#F5C542',
    `secondary_color` VARCHAR(50) DEFAULT '#141416',
    `accent_color` VARCHAR(50) DEFAULT '#D62828',
    `tracking_enabled` TINYINT(1) DEFAULT 1,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4", "Create `website_settings` table");

// Payment Settings
runSQL($pdo, "CREATE TABLE `payment_settings` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `gateway_name` VARCHAR(100) NOT NULL UNIQUE,
    `key_id` VARCHAR(255) DEFAULT NULL,
    `key_secret` VARCHAR(255) DEFAULT NULL,
    `mode` ENUM('test','live') DEFAULT 'test',
    `is_enabled` TINYINT(1) DEFAULT 1,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4", "Create `payment_settings` table");

// News & Articles
runSQL($pdo, "CREATE TABLE `news` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `title` VARCHAR(255) NOT NULL,
    `slug` VARCHAR(255) NOT NULL UNIQUE,
    `content` LONGTEXT NOT NULL,
    `excerpt` TEXT,
    `image_url` VARCHAR(500),
    `author_id` INT NOT NULL,
    `status` ENUM('Draft','Published') DEFAULT 'Draft',
    `published_at` DATETIME DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`author_id`) REFERENCES `admins` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4", "Create `news` table");

// Recruitment Applications
runSQL($pdo, "CREATE TABLE `recruitment_applications` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(200) NOT NULL,
    `email` VARCHAR(300) NOT NULL,
    `phone` VARCHAR(20) NOT NULL,
    `age` INT NOT NULL,
    `game_tag` VARCHAR(100),
    `discord_handle` VARCHAR(100),
    `role_applied` VARCHAR(100) NOT NULL,
    `experience` TEXT,
    `why_join` TEXT,
    `resume_url` VARCHAR(500),
    `portfolio_url` VARCHAR(500),
    `status` ENUM('Pending','Reviewed','Accepted','Rejected') DEFAULT 'Pending',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4", "Create `recruitment_applications` table");

// SEO Settings per page
runSQL($pdo, "CREATE TABLE `seo_settings` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `page_path` VARCHAR(255) NOT NULL UNIQUE,
    `meta_title` VARCHAR(255),
    `meta_description` TEXT,
    `meta_keywords` TEXT,
    `og_image` VARCHAR(500),
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4", "Create `seo_settings` table");

// Activity Logs
runSQL($pdo, "CREATE TABLE `activity_logs` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `admin_id` INT DEFAULT NULL,
    `action` VARCHAR(255) NOT NULL,
    `details` TEXT,
    `ip_address` VARCHAR(50),
    `user_agent` VARCHAR(255),
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4", "Create `activity_logs` table");

// Players
runSQL($pdo, "CREATE TABLE `players` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `slug` VARCHAR(150) UNIQUE NOT NULL,
    `game_tag` VARCHAR(100) NOT NULL,
    `real_name` VARCHAR(150),
    `role` VARCHAR(100),
    `country` VARCHAR(100) DEFAULT 'India',
    `status` ENUM('Active','Inactive','Substitute','Former') DEFAULT 'Active',
    `division` VARCHAR(50) DEFAULT 'Free Fire MAX',
    `join_date` DATE,
    `achievements` TEXT,
    `description` TEXT,
    `experience` VARCHAR(100) DEFAULT NULL,
    `biography` TEXT DEFAULT NULL,
    `image_url` VARCHAR(500),
    `cover_banner` VARCHAR(500) DEFAULT NULL,
    `liquipedia_url` VARCHAR(500),
    `previous_teams` VARCHAR(300),
    `social_twitter` VARCHAR(200),
    `social_instagram` VARCHAR(200),
    `is_igl` TINYINT(1) DEFAULT 0,
    `sort_order` INT DEFAULT 0,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4", "Create `players` table");

// Player Statistics
runSQL($pdo, "CREATE TABLE `player_statistics` (
    `player_id` INT PRIMARY KEY,
    `total_earnings` DECIMAL(12,2) DEFAULT 0.00,
    `tournament_wins` INT DEFAULT 0,
    `mvp_awards` INT DEFAULT 0,
    `top_3_finishes` INT DEFAULT 0,
    `matches_played` INT DEFAULT 0,
    `kill_record` INT DEFAULT 0,
    `damage_record` INT DEFAULT 0,
    `championship_titles` INT DEFAULT 0,
    FOREIGN KEY (`player_id`) REFERENCES `players` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4", "Create `player_statistics` table");

// Player Achievements (Trophies)
runSQL($pdo, "CREATE TABLE `player_achievements` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `player_id` INT NOT NULL,
    `achievement_name` VARCHAR(255) NOT NULL,
    `description` VARCHAR(255),
    FOREIGN KEY (`player_id`) REFERENCES `players` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4", "Create `player_achievements` table");

// Player Tournament History
runSQL($pdo, "CREATE TABLE `player_tournaments` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `player_id` INT NOT NULL,
    `tournament_name` VARCHAR(255) NOT NULL,
    `tournament_date` DATE NOT NULL,
    `placement` VARCHAR(100) NOT NULL,
    `team_name` VARCHAR(255) NOT NULL,
    `prize_money` DECIMAL(12,2) DEFAULT 0.00,
    FOREIGN KEY (`player_id`) REFERENCES `players` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4", "Create `player_tournaments` table");

// Player Gallery (Lightbox)
runSQL($pdo, "CREATE TABLE `player_gallery` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `player_id` INT NOT NULL,
    `image_url` VARCHAR(500) NOT NULL,
    FOREIGN KEY (`player_id`) REFERENCES `players` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4", "Create `player_gallery` table");

// Player Social Links
runSQL($pdo, "CREATE TABLE `player_social_links` (
    `player_id` INT PRIMARY KEY,
    `youtube` VARCHAR(255),
    `instagram` VARCHAR(255),
    `twitter` VARCHAR(255),
    `facebook` VARCHAR(255),
    `discord` VARCHAR(255),
    FOREIGN KEY (`player_id`) REFERENCES `players` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4", "Create `player_social_links` table");

// Player Timeline Milestones
runSQL($pdo, "CREATE TABLE `player_timeline` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `player_id` INT NOT NULL,
    `milestone_year` VARCHAR(50) NOT NULL,
    `description` TEXT NOT NULL,
    FOREIGN KEY (`player_id`) REFERENCES `players` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4", "Create `player_timeline` table");


// Staff
runSQL($pdo, "CREATE TABLE `staff` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(150) NOT NULL,
    `game_tag` VARCHAR(100),
    `slug` VARCHAR(150) UNIQUE DEFAULT NULL,
    `role` VARCHAR(100),
    `type` ENUM('Founder','Manager','Coach','Analyst','Designer','Editor','Community','Social','Other') DEFAULT 'Other',
    `image_url` VARCHAR(500),
    `bio` TEXT,
    `social_twitter` VARCHAR(200),
    `social_instagram` VARCHAR(200),
    `sort_order` INT DEFAULT 0,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4", "Create `staff` table");

// Creators
runSQL($pdo, "CREATE TABLE `creators` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(150) NOT NULL,
    `game_tag` VARCHAR(100),
    `slug` VARCHAR(150) UNIQUE DEFAULT NULL,
    `role` VARCHAR(100) DEFAULT 'Content Creator',
    `speciality` VARCHAR(200),
    `bio` TEXT,
    `image_url` VARCHAR(500),
    `youtube_url` VARCHAR(300),
    `instagram_url` VARCHAR(300),
    `twitter_url` VARCHAR(300),
    `subscribers` VARCHAR(50),
    `sort_order` INT DEFAULT 0,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4", "Create `creators` table");

// Achievements
runSQL($pdo, "CREATE TABLE `achievements` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `tournament` VARCHAR(300) NOT NULL,
    `placement` VARCHAR(50) DEFAULT '1st Place',
    `year` YEAR,
    `prize_usd` DECIMAL(10,2),
    `category` ENUM('Major','Minor','Online','LAN','International') DEFAULT 'Major',
    `description` TEXT,
    `image_url` VARCHAR(500),
    `sort_order` INT DEFAULT 0,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4", "Create `achievements` table");

// Player Awards
runSQL($pdo, "CREATE TABLE `player_awards` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `player_game_tag` VARCHAR(100) NOT NULL,
    `award_name` VARCHAR(200) NOT NULL,
    `tournament` VARCHAR(300),
    `year` YEAR,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4", "Create `player_awards` table");

// Product Categories
runSQL($pdo, "CREATE TABLE `product_categories` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(100) NOT NULL UNIQUE,
    `slug` VARCHAR(100) NOT NULL UNIQUE,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4", "Create `product_categories` table");

// Products
runSQL($pdo, "CREATE TABLE `products` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(300) NOT NULL,
    `slug` VARCHAR(300) UNIQUE,
    `category` VARCHAR(100) NOT NULL,
    `price` DECIMAL(10,2) NOT NULL,
    `sale_price` DECIMAL(10,2),
    `stock` INT DEFAULT 100,
    `description` TEXT,
    `sizes` VARCHAR(200) DEFAULT 'XS,S,M,L,XL,XXL',
    `images` TEXT,
    `features` TEXT,
    `material` VARCHAR(500),
    `care_instructions` TEXT,
    `is_featured` TINYINT(1) DEFAULT 0,
    `is_active` TINYINT(1) DEFAULT 1,
    `tags` VARCHAR(300),
    `sku` VARCHAR(100),
    `sort_order` INT DEFAULT 0,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4", "Create `products` table");

// Orders
runSQL($pdo, "CREATE TABLE `orders` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `order_number` VARCHAR(50) UNIQUE,
    `customer_name` VARCHAR(200),
    `customer_email` VARCHAR(300),
    `customer_phone` VARCHAR(20),
    `shipping_address` TEXT,
    `items_json` LONGTEXT,
    `subtotal` DECIMAL(10,2),
    `discount` DECIMAL(10,2) DEFAULT 0,
    `shipping` DECIMAL(10,2) DEFAULT 0,
    `total` DECIMAL(10,2),
    `coupon_code` VARCHAR(50),
    `razorpay_order_id` VARCHAR(200),
    `razorpay_payment_id` VARCHAR(200),
    `razorpay_signature` VARCHAR(500),
    `payment_gateway` VARCHAR(100) DEFAULT 'razorpay',
    `payment_status` ENUM('pending','paid','failed','cancelled') DEFAULT 'pending',
    `order_status` ENUM('pending','processing','completed','shipped','delivered','cancelled') DEFAULT 'pending',
    `transaction_date` DATETIME DEFAULT NULL,
    `tracking_id` VARCHAR(200),
    `notes` TEXT,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4", "Create `orders` table");

// Order Items (Normalized representation)
runSQL($pdo, "CREATE TABLE `order_items` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `order_id` INT NOT NULL,
    `product_id` INT DEFAULT NULL,
    `product_name` VARCHAR(300) NOT NULL,
    `price` DECIMAL(10,2) NOT NULL,
    `quantity` INT NOT NULL,
    `size` VARCHAR(50) DEFAULT NULL,
    FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
    FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4", "Create `order_items` table");

// Product Reviews
runSQL($pdo, "CREATE TABLE `reviews` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `product_id` INT,
    `customer_name` VARCHAR(200),
    `customer_email` VARCHAR(300),
    `rating` TINYINT(1),
    `review` TEXT,
    `is_approved` TINYINT(1) DEFAULT 0,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`product_id`) REFERENCES `products`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4", "Create `reviews` table");

// Coupons
runSQL($pdo, "CREATE TABLE `coupons` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `code` VARCHAR(50) UNIQUE NOT NULL,
    `type` ENUM('percentage','fixed') DEFAULT 'percentage',
    `value` DECIMAL(10,2),
    `min_order` DECIMAL(10,2) DEFAULT 0,
    `max_uses` INT DEFAULT 100,
    `used_count` INT DEFAULT 0,
    `expires_at` DATETIME,
    `is_active` TINYINT(1) DEFAULT 1,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4", "Create `coupons` table");

// Gallery Categories
runSQL($pdo, "CREATE TABLE `gallery_categories` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(100) NOT NULL UNIQUE,
    `slug` VARCHAR(100) NOT NULL UNIQUE,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4", "Create `gallery_categories` table");

// Gallery Media
runSQL($pdo, "CREATE TABLE `gallery` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `title` VARCHAR(300),
    `category` VARCHAR(100) NOT NULL,
    `file_url` VARCHAR(500) NOT NULL,
    `thumbnail_url` VARCHAR(500),
    `type` ENUM('image','video') DEFAULT 'image',
    `video_embed` VARCHAR(500),
    `description` TEXT,
    `sort_order` INT DEFAULT 0,
    `is_active` TINYINT(1) DEFAULT 1,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4", "Create `gallery` table");

// Partners
runSQL($pdo, "CREATE TABLE `partners` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(200) NOT NULL,
    `logo_url` VARCHAR(500),
    `website` VARCHAR(300),
    `category` VARCHAR(100) DEFAULT 'Gaming Partner',
    `description` TEXT,
    `is_featured` TINYINT(1) DEFAULT 0,
    `is_active` TINYINT(1) DEFAULT 1,
    `sort_order` INT DEFAULT 0,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4", "Create `partners` table");

// Contact Messages
runSQL($pdo, "CREATE TABLE `contact_messages` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(200) NOT NULL,
    `email` VARCHAR(300) NOT NULL,
    `department` VARCHAR(100) DEFAULT 'General',
    `subject` VARCHAR(300),
    `message` TEXT NOT NULL,
    `ip_address` VARCHAR(50),
    `is_read` TINYINT(1) DEFAULT 0,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4", "Create `contact_messages` table");

// Newsletter
runSQL($pdo, "CREATE TABLE `newsletter` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `email` VARCHAR(300) UNIQUE NOT NULL,
    `name` VARCHAR(200),
    `is_active` TINYINT(1) DEFAULT 1,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4", "Create `newsletter` table");

// Notify Me (BGMI/MOBA)
runSQL($pdo, "CREATE TABLE `notify_me` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `email` VARCHAR(300) NOT NULL,
    `name` VARCHAR(200),
    `division` ENUM('BGMI','MOBA','Other') NOT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4", "Create `notify_me` table");


// ===== SEED DATA =====

// 1. Roles & Permissions Seeding
$roles_data = [
    'Super Admin' => 'Full administrative access to all modules and configurations.',
    'Management' => 'Operational access to rosters, achievements, news, store, and inquiries.',
    'Store Manager' => 'Access to products, orders, categories, coupons, and reviews.',
    'Content Manager' => 'Access to news, roster, staff, achievements, gallery, and partners.',
    'Support Team' => 'Access to contact messages and recruitment applications.'
];

$role_ids = [];
$stmt = $pdo->prepare("INSERT INTO `roles` (name, description) VALUES (?, ?)");
foreach ($roles_data as $name => $desc) {
    $stmt->execute([$name, $desc]);
    $role_ids[$name] = $pdo->lastInsertId();
}
$log[] = "✅ Seeded roles: " . implode(', ', array_keys($role_ids));

$permissions_data = [
    ['Manage System Settings', 'manage_settings'],
    ['Manage Administrative Users', 'manage_admins'],
    ['Manage Fleet Rosters', 'manage_rosters'],
    ['Manage Tournaments & Awards', 'manage_achievements'],
    ['Manage Gallery Media', 'manage_gallery'],
    ['Manage Sponsors & Partners', 'manage_partners'],
    ['Manage E-Commerce Catalog', 'manage_store'],
    ['Manage Customer Orders', 'manage_orders'],
    ['Publish News & Articles', 'manage_news'],
    ['Handle Recruitment & Inquiries', 'manage_applications']
];

$permission_ids = [];
$stmt = $pdo->prepare("INSERT INTO `permissions` (name, slug) VALUES (?, ?)");
foreach ($permissions_data as $p) {
    $stmt->execute($p);
    $permission_ids[$p[1]] = $pdo->lastInsertId();
}
$log[] = "✅ Seeded permissions";

// Role-Permissions Map
$rp_map = [
    'Super Admin' => ['manage_settings', 'manage_admins', 'manage_rosters', 'manage_achievements', 'manage_gallery', 'manage_partners', 'manage_store', 'manage_orders', 'manage_news', 'manage_applications'],
    'Management' => ['manage_rosters', 'manage_achievements', 'manage_gallery', 'manage_partners', 'manage_store', 'manage_orders', 'manage_news', 'manage_applications'],
    'Store Manager' => ['manage_store', 'manage_orders'],
    'Content Manager' => ['manage_rosters', 'manage_achievements', 'manage_gallery', 'manage_partners', 'manage_news'],
    'Support Team' => ['manage_applications']
];

$stmt = $pdo->prepare("INSERT INTO `role_permissions` (role_id, permission_id) VALUES (?, ?)");
foreach ($rp_map as $role_name => $perms) {
    $role_id = $role_ids[$role_name];
    foreach ($perms as $perm_slug) {
        $perm_id = $permission_ids[$perm_slug];
        $stmt->execute([$role_id, $perm_id]);
    }
}
$log[] = "✅ Mapped permissions to roles";

// 2. Default Seed Administrator
$admin_user = 'admin';
$admin_email = 'admin@totalgamingesports.com';
$admin_pass = 'adminpassword';
$admin_hash = password_hash($admin_pass, PASSWORD_DEFAULT);
$super_admin_role_id = $role_ids['Super Admin'];

$stmt = $pdo->prepare("INSERT INTO `admins` (username, email, password_hash, role_id, status) VALUES (?, ?, ?, ?, 'Active')");
$stmt->execute([$admin_user, $admin_email, $admin_hash, $super_admin_role_id]);
$log[] = "✅ Created default administrator: username='admin', password='adminpassword'";

// 3. Website Settings Seeding
$footer_desc_data = json_encode([
    'description' => "India's premier creator-driven esports organization. Founded in 2020, competing at the highest level of Free Fire MAX while building the country's strongest gaming community.",
    'newsletter_title' => "Join The Fleet",
    'newsletter_description' => "Get exclusive updates on tournaments, new roster announcements, store drops, and community events."
]);
$accent_data = json_encode([
    'accent_color' => "#D62828",
    'header_background' => "#0E0E10",
    'footer_background' => "#141416"
]);

$stmt = $pdo->prepare("INSERT INTO `website_settings` (
    `id`, `website_name`, `website_short_name`, `website_tagline`, `website_description`,
    `logo`, `logo_dark`, `logo_light`, `favicon`,
    `business_email`, `support_email`, `phone`, `whatsapp`, `address`, `google_maps`,
    `youtube_url`, `instagram_url`, `facebook_url`, `twitter_url`, `discord_url`, `telegram_url`, `linkedin_url`,
    `footer_text`, `footer_description`,
    `seo_title`, `seo_description`, `seo_keywords`, `og_title`, `og_description`, `og_image`,
    `google_analytics_id`, `google_tag_manager_id`, `meta_pixel_id`,
    `primary_color`, `secondary_color`, `accent_color`, `tracking_enabled`
) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");

$stmt->execute([
    1,
    'Total Gaming Esports',
    'TG',
    'TG – Mange Kya – Booyah! Booyah! Booyah!',
    "India's premier creator-driven esports organization. Founded in 2020, competing at the highest level of Free Fire MAX while building the country's strongest gaming community.",
    'assets/images/logo/tg-logo.png',
    'assets/images/logo/tg-logo.png',
    'assets/images/logo/tg-logo.png',
    'assets/images/logo/favicon.ico',
    'business@totalgamingesports.com',
    'contact@totalgamingesports.com',
    '+91 98765 43210',
    '+91 98765 43210',
    'Total Gaming Command Center, Mumbai, India',
    'https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3771.803858605332!2d72.82583627589926!3d18.995321582191986!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x3be7ce86cff015a9%3A0xe54e3d368e7ea594!2sMumbai%2C%20Maharashtra!5e0!3m2!1sen!2sin!4v1700000000000!5m2!1sen!2sin',
    'https://www.youtube.com/@AjjuBhai94',
    'https://www.instagram.com/totalgamingesports/',
    'https://facebook.com/totalgamingesports',
    'https://twitter.com/TGEsportsIndia',
    'https://discord.gg/totalgaming',
    'https://t.me/totalgamingesports',
    'https://linkedin.com/company/totalgamingesports',
    '© 2026 Total Gaming Esports. All Rights Reserved.',
    $footer_desc_data,
    'Total Gaming Esports – The Black Fleet | India\'s Premier Esports Organization',
    'Total Gaming Esports (TG) – India\'s premier creator-driven esports organization. Compete, Create, Conquer. Free Fire MAX champions.',
    'Total Gaming Esports, TG, Free Fire MAX, Indian Esports, Ajjubhai94, The Black Fleet, esports India',
    'Total Gaming Esports – The Black Fleet',
    'Total Gaming Esports (TG) – India\'s premier creator-driven esports organization.',
    'assets/images/logo/tg-logo.png',
    '',
    '',
    '',
    '#F5C542',
    '#141416',
    $accent_data,
    1
]);
$log[] = "✅ Seeded website settings";

// Seed Payment Settings table
$stmt = $pdo->prepare("INSERT INTO `payment_settings` (gateway_name, key_id, key_secret, mode, is_enabled) VALUES (?, ?, ?, ?, ?)");
$stmt->execute(['razorpay', '', '', 'test', 1]);
$log[] = "✅ Seeded payment settings";

// 4. Product Categories Seeding
$prod_cats = [
    ['Merchandise', 'merchandise']
];
$stmt = $pdo->prepare("INSERT INTO `product_categories` (name, slug) VALUES (?, ?)");
foreach ($prod_cats as $cat) {
    $stmt->execute($cat);
}
$log[] = "✅ Seeded product categories";

// 5. Gallery Categories Seeding
$gal_cats = [
    ['Team Photos', 'team-photos'],
    ['Tournament Photos', 'tournament-photos'],
    ['Creator Photos', 'creator-photos'],
    ['Event Photos', 'event-photos'],
    ['Wallpapers', 'wallpapers'],
    ['Videos', 'videos']
];
$stmt = $pdo->prepare("INSERT INTO `gallery_categories` (name, slug) VALUES (?, ?)");
foreach ($gal_cats as $cat) {
    $stmt->execute($cat);
}
$log[] = "✅ Seeded gallery categories";

// Seed Players
$players = [
    [
        'slug' => 'delete',
        'game_tag' => 'DELETE',
        'real_name' => 'Narai Yadav',
        'role' => 'Professional Player',
        'country' => 'India',
        'status' => 'Inactive',
        'division' => 'Free Fire MAX',
        'join_date' => '2025-03-06',
        'achievements' => 'Sharpshooter, MVP, Booyah Master',
        'description' => 'One of the founding roster members of The Black Fleet.',
        'experience' => '5 Years Pro',
        'biography' => 'Narai Yadav, widely known as DELETE, is a legendary veteran in the Free Fire esports scene. As one of the founding members of Total Gaming Esports, he dominated the 2020-2022 seasons with his pixel-perfect accuracy and high frags, cementing his legacy in Indian Free Fire history.',
        'image_url' => 'assets/images/players/delete.png',
        'cover_banner' => 'assets/images/players/banners/delete-banner.png',
        'liquipedia_url' => 'https://liquipedia.net/freefire/DELETE',
        'previous_teams' => 'GodLike, TSG',
        'is_igl' => 0,
        'sort_order' => 1
    ],
    [
        'slug' => 'fozyajay',
        'game_tag' => 'FOZYAJAY',
        'real_name' => 'Ajay Sharma',
        'role' => 'Professional Player',
        'country' => 'India',
        'status' => 'Active',
        'division' => 'Free Fire MAX',
        'join_date' => '2025-03-06',
        'achievements' => 'Support Master, Team Anchor',
        'description' => 'Reliable support player who anchors the team during high-pressure firefights.',
        'experience' => '4 Years Pro',
        'biography' => 'Ajay "FOZYAJAY" Sharma is the defensive anchor of Total Gaming Esports. Known for his tactical flexibility and selfless playstyle, FOZYAJAY excels in map rotations, utility support, and clutch revives, keeping The Black Fleet afloat during chaotic endgame situations.',
        'image_url' => 'assets/images/players/fozyajay.png',
        'cover_banner' => 'assets/images/players/banners/fozyajay-banner.png',
        'liquipedia_url' => 'https://liquipedia.net/freefire/FOZYAJAY',
        'previous_teams' => 'S8UL, Chemin Esports',
        'is_igl' => 0,
        'sort_order' => 2
    ],
    [
        'slug' => 'mafia',
        'game_tag' => 'Mafia',
        'real_name' => 'Daksh Garg',
        'role' => 'Professional Player',
        'country' => 'India',
        'status' => 'Active',
        'division' => 'Free Fire MAX',
        'join_date' => '2025-03-06',
        'achievements' => 'MVP, Fan Favourite, Damage Dealer',
        'description' => 'Star fragger known for aggressive plays and exceptional aim.',
        'experience' => '3 Years Pro',
        'biography' => 'Daksh "Mafia" Garg is the star fragger of Total Gaming Esports. Renowned for his aggressive pushes, lightning-fast reflex shots, and explosive damage output, Mafia has claimed multiple MVP titles and remains a massive fan favourite across the country.',
        'image_url' => 'assets/images/players/mafia.png',
        'cover_banner' => 'assets/images/players/banners/mafia-banner.png',
        'liquipedia_url' => 'https://liquipedia.net/freefire/Mafia',
        'previous_teams' => 'Orangutan, TSM',
        'is_igl' => 0,
        'sort_order' => 3
    ],
    [
        'slug' => 'aztec',
        'game_tag' => 'AZTEC',
        'real_name' => 'Sohail Alam',
        'role' => 'Captain / IGL',
        'country' => 'India',
        'status' => 'Active',
        'division' => 'Free Fire MAX',
        'join_date' => '2026-01-01',
        'achievements' => 'Best IGL, Champion Captain, Tactician',
        'description' => 'Strategic mastermind and captain of The Black Fleet.',
        'experience' => '5 Years Pro',
        'biography' => 'Sohail "AZTEC" Alam is the captain and strategic mastermind of Total Gaming Esports. Known for his cold, calculated decision-making, zoning control, and flawless shot-calling, AZTEC leads The Black Fleet to glory on the battlefield.',
        'image_url' => 'assets/images/players/aztec.png',
        'cover_banner' => 'assets/images/players/banners/aztec-banner.png',
        'liquipedia_url' => 'https://liquipedia.net/freefire/AZTEC',
        'previous_teams' => 'S8UL, Chemin Esports, Nigma Galaxy',
        'is_igl' => 1,
        'sort_order' => 4
    ],
    [
        'slug' => 'shanky27',
        'game_tag' => 'Shanky27',
        'real_name' => 'Raj Kiran',
        'role' => 'Professional Player',
        'country' => 'India',
        'status' => 'Active',
        'division' => 'Free Fire MAX',
        'join_date' => '2026-01-01',
        'achievements' => 'Flanker, Speed Runner, Clutch Specialist',
        'description' => 'Agile flanker specialized in surprise attacks and backline execution.',
        'experience' => '4 Years Pro',
        'biography' => 'Raj "Shanky27" Kiran is the flanker and clutch specialist for The Black Fleet. Possessing exceptional map awareness and movement speed, Shanky27 excels in split pushes, catching opponents off guard, and winning high-stakes 1v2 or 1v3 duels.',
        'image_url' => 'assets/images/players/shanky27.png',
        'cover_banner' => 'assets/images/players/banners/shanky27-banner.png',
        'liquipedia_url' => 'https://liquipedia.net/freefire/Shanky27',
        'previous_teams' => 'Vlt, Orangutan',
        'is_igl' => 0,
        'sort_order' => 5
    ],
    [
        'slug' => 'tg-wota',
        'game_tag' => 'TG WOTA',
        'real_name' => 'Wota Kumar',
        'role' => 'Secondary Fragger',
        'country' => 'India',
        'status' => 'Active',
        'division' => 'Free Fire MAX',
        'join_date' => '2026-05-24',
        'achievements' => 'S8UL Elite, Secondary Fragger',
        'description' => "One of India's most aggressive and experienced Free Fire players.",
        'experience' => '4 Years Pro',
        'biography' => 'Wota Kumar, playing under the moniker TG WOTA, is one of the most explosive fraggers in Indian Free Fire history. Formerly leading teams, Wota joined The Black Fleet to unleash high-volume damage alongside Mafia, creating a terrifying fragger duo.',
        'image_url' => 'assets/images/players/tg-wota.png',
        'cover_banner' => 'assets/images/players/banners/tg-wota-banner.png',
        'liquipedia_url' => 'https://liquipedia.net/freefire/TG_WOTA',
        'previous_teams' => 'S8UL Elite, GodLike, Chemin',
        'is_igl' => 0,
        'sort_order' => 6
    ]
];

$inserted_players = [];
$stmt = $pdo->prepare("INSERT INTO `players` (slug, game_tag, real_name, role, country, status, division, join_date, achievements, description, experience, biography, image_url, cover_banner, liquipedia_url, previous_teams, is_igl, sort_order) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
foreach ($players as $p) {
    $stmt->execute([
        $p['slug'],
        $p['game_tag'],
        $p['real_name'],
        $p['role'],
        $p['country'],
        $p['status'],
        $p['division'],
        $p['join_date'],
        $p['achievements'],
        $p['description'],
        $p['experience'],
        $p['biography'],
        $p['image_url'],
        $p['cover_banner'],
        $p['liquipedia_url'],
        $p['previous_teams'],
        $p['is_igl'],
        $p['sort_order']
    ]);
    $inserted_players[$p['slug']] = $pdo->lastInsertId();
}
$log[] = "✅ Seeded players: delete, fozyajay, mafia, aztec, shanky27, tg-wota";

// Seed Player Statistics
$stats_stmt = $pdo->prepare("INSERT INTO `player_statistics` (player_id, total_earnings, tournament_wins, mvp_awards, top_3_finishes, matches_played, kill_record, damage_record, championship_titles) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");

$stats_data = [
    'aztec' => [850000.00, 15, 8, 25, 240, 450, 350000, 3],
    'mafia' => [720000.00, 12, 10, 20, 210, 520, 410000, 2],
    'delete' => [900000.00, 14, 12, 32, 280, 600, 480000, 4],
    'fozyajay' => [600000.00, 10, 5, 18, 180, 380, 290000, 2],
    'shanky27' => [520000.00, 8, 4, 15, 160, 310, 250000, 2],
    'tg-wota' => [480000.00, 7, 6, 12, 140, 350, 280000, 1]
];

foreach ($stats_data as $slug => $data) {
    if (isset($inserted_players[$slug])) {
        $stats_stmt->execute(array_merge([$inserted_players[$slug]], $data));
    }
}
$log[] = "✅ Seeded player statistics";

// Seed Player Achievements
$ach_stmt = $pdo->prepare("INSERT INTO `player_achievements` (player_id, achievement_name, description) VALUES (?, ?, ?)");
$ach_data = [
    'aztec' => [
        ['Best IGL', 'Zee Arena of Champions 2021'],
        ['Champion IGL', 'Free Fire MAX India Cup 2025'],
        ['Strategic Mastermind', 'Voted best IGL of India']
    ],
    'mafia' => [
        ['Damage Dealer', 'Free Fire MAX India Cup 2025'],
        ['MVP', 'Free Fire Pro League India Summer 2021'],
        ['Fan Favourite Player', 'Esports Awards India 2021']
    ],
    'delete' => [
        ['Sharpshooter', 'Free Fire India Championship 2020 Fall'],
        ['MVP', 'Free Fire India Championship 2020 Fall'],
        ['Booyah Master', 'Top frags record in 2021']
    ],
    'fozyajay' => [
        ['Best Support Player', 'Chemin Cup 2021'],
        ['Utility Master', 'Flawless grenades usage']
    ],
    'shanky27' => [
        ['Best Flanker', 'Pro League Summer 2021'],
        ['Clutch Specialist', '1v3 clutch against GodLike']
    ],
    'tg-wota' => [
        ['Rising Star', 'S8UL elite division'],
        ['Secondary Fragger', 'Top damage contributor']
    ]
];

foreach ($ach_data as $slug => $achievements_list) {
    if (isset($inserted_players[$slug])) {
        foreach ($achievements_list as $ach) {
            $ach_stmt->execute([$inserted_players[$slug], $ach[0], $ach[1]]);
        }
    }
}
$log[] = "✅ Seeded player achievements";

// Seed Player Tournaments
$t_stmt = $pdo->prepare("INSERT INTO `player_tournaments` (player_id, tournament_name, tournament_date, placement, team_name, prize_money) VALUES (?, ?, ?, ?, ?, ?)");
$t_data = [
    'aztec' => [
        ['Free Fire MAX India Cup 2025', '2025-08-15', '1st', 'Total Gaming Esports', 250000.00],
        ['Free Fire Pro League Summer 2021', '2021-06-20', '1st', 'Total Gaming Esports', 125000.00],
        ['World Esports Cup Grand Finals 2021', '2021-12-10', '1st', 'Total Gaming Esports', 200000.00]
    ],
    'mafia' => [
        ['Free Fire MAX India Cup 2025', '2025-08-15', '1st', 'Total Gaming Esports', 250000.00],
        ['Free Fire Pro League Summer 2021', '2021-06-20', '1st', 'Total Gaming Esports', 125000.00]
    ],
    'delete' => [
        ['Free Fire India Championship 2020 Fall', '2020-10-18', '1st', 'Total Gaming Esports', 150000.00],
        ['Free Fire Pro League Summer 2021', '2021-06-20', '1st', 'Total Gaming Esports', 125000.00]
    ],
    'fozyajay' => [
        ['Free Fire MAX India Cup 2025', '2025-08-15', '1st', 'Total Gaming Esports', 250000.00],
        ['World Esports Cup Grand Finals 2021', '2021-12-10', '1st', 'Total Gaming Esports', 200000.00]
    ],
    'shanky27' => [
        ['Free Fire MAX India Cup 2025', '2025-08-15', '1st', 'Total Gaming Esports', 250000.00]
    ],
    'tg-wota' => [
        ['Free Fire MAX India Cup CS 2025', '2025-08-15', '1st', 'S8UL Elite', 125000.00]
    ]
];

foreach ($t_data as $slug => $tournaments_list) {
    if (isset($inserted_players[$slug])) {
        foreach ($tournaments_list as $t) {
            $t_stmt->execute([$inserted_players[$slug], $t[0], $t[1], $t[2], $t[3], $t[4]]);
        }
    }
}
$log[] = "✅ Seeded player tournaments";

// Seed Player Gallery
$g_stmt = $pdo->prepare("INSERT INTO `player_gallery` (player_id, image_url) VALUES (?, ?)");
foreach ($inserted_players as $slug => $pid) {
    $g_stmt->execute([$pid, "assets/images/players/{$slug}.png"]);
    $g_stmt->execute([$pid, "assets/images/players/banners/{$slug}-banner.png"]);
}
$log[] = "✅ Seeded player gallery images";

// Seed Player Social Links
$soc_stmt = $pdo->prepare("INSERT INTO `player_social_links` (player_id, youtube, instagram, twitter, facebook, discord) VALUES (?, ?, ?, ?, ?, ?)");
foreach ($inserted_players as $slug => $pid) {
    $soc_stmt->execute([
        $pid,
        "https://youtube.com/@{$slug}_gaming",
        "https://instagram.com/{$slug}_tg",
        "https://twitter.com/{$slug}_ff",
        "https://facebook.com/{$slug}",
        "https://discord.gg/totalgaming"
    ]);
}
$log[] = "✅ Seeded player social links";

// Seed Player Timeline
$time_stmt = $pdo->prepare("INSERT INTO `player_timeline` (player_id, milestone_year, description) VALUES (?, ?, ?)");
$time_data = [
    'aztec' => [
        ['2026', 'Competing with The Black Fleet in Free Fire Esports League'],
        ['2025', 'Won Free Fire MAX India Cup'],
        ['2025', 'Joined Total Gaming Esports competitive division']
    ],
    'mafia' => [
        ['2026', 'Aggressive pusher for The Black Fleet in competitive matches'],
        ['2025', 'Won Free Fire MAX India Cup'],
        ['2025', 'Joined Total Gaming Esports competitive division']
    ],
    'delete' => [
        ['2026', 'Transitioned to substitute/inactive roster member'],
        ['2022', 'Won multiple LAN championships during active era'],
        ['2020', 'Joined Total Gaming Esports as founding roster member']
    ],
    'fozyajay' => [
        ['2026', 'Anchor support for The Black Fleet in competitive tournaments'],
        ['2025', 'Won Free Fire MAX India Cup'],
        ['2025', 'Joined Total Gaming Esports competitive division']
    ],
    'shanky27' => [
        ['2026', 'Clutch specialist and flanker in active lineup'],
        ['2026', 'Joined Total Gaming Esports competitive division']
    ],
    'tg-wota' => [
        ['2026', 'Competing with The Black Fleet in national leagues'],
        ['2026', 'Joined Total Gaming Esports as secondary fragger']
    ]
];

foreach ($time_data as $slug => $milestones) {
    if (isset($inserted_players[$slug])) {
        foreach ($milestones as $m) {
            $time_stmt->execute([$inserted_players[$slug], $m[0], $m[1]]);
        }
    }
}
$log[] = "✅ Seeded player timeline milestones";


// Seed Staff
$staff = [
    ['Ajendra Variya', 'Ajjubhai94', 'ajjubhai94', 'Founder & Owner', 'Founder', null, 'Founder of Total Gaming Esports and one of India\'s most influential gaming creators. Leads the organization\'s vision, competitive growth, and long-term strategy.', 1],
    ['Ajay Sharma', 'FOZYAJAY', 'fozyajay', 'Co-Founder', 'Founder', null, 'Co-Founder of Total Gaming Esports and active professional player. Supports organizational development, roster growth, community engagement, and competitive operations.', 2],
    ['Satish Raj', 'Satty', 'satty', 'Manager', 'Manager', null, 'Oversees daily operations, team management, partnerships, and organizational coordination.', 3],
];
$stmt = $pdo->prepare("INSERT IGNORE INTO `staff` (name, game_tag, slug, role, type, image_url, bio, sort_order) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
foreach ($staff as $s) {
    $stmt->execute($s);
}
$log[] = "✅ Seeded " . count($staff) . " staff members";

// Seed Creators
$creators = [
    ['Manish Live', 'Manish Live', 'manish-live', 'Content Creator', 'Live Streaming, Community Engagement, Brand Promotion', 'Official TG content creator known for high-energy Free Fire streams and community-driven content. Representing The Black Fleet across all digital platforms.', null, null, null, null, null, 1],
];
$stmt = $pdo->prepare("INSERT IGNORE INTO `creators` (name, game_tag, slug, role, speciality, bio, image_url, youtube_url, instagram_url, twitter_url, subscribers, sort_order) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
foreach ($creators as $c) {
    $stmt->execute($c);
}
$log[] = "✅ Seeded " . count($creators) . " creators";

// Seed Achievements
$achievements_data = [
    ['Free Fire India Championship 2020 Fall', '1st Place', 2020, 15000.00, 'Major', 'TG\'s breakthrough championship victory that announced their arrival on the Indian esports stage.', 1],
    ['Free Fire Pro League India Summer 2021', '1st Place', 2021, 50000.00, 'Major', 'Dominant performance across the league stage, cementing TG as India\'s top Free Fire organization.', 2],
    ['World Esports Cup Grand Finals', '1st Place', 2021, 80000.00, 'International', 'Historic international title putting Indian Free Fire on the global map.', 3],
    ['Free Fire MAX India Cup 2025', '1st Place', 2025, 50000.00, 'Major', 'Competitive revival with a new roster claiming championship glory.', 4],
    ['Free Fire MAX India Cup Clash Squad', '1st Place', 2025, 25000.00, 'Major', 'Domination in the Clash Squad format showcasing tactical brilliance.', 5],
    ['Zee Media Arena of Champions', '1st Place', 2021, 19000.00, 'Major', 'Premier media-backed tournament win adding to TG\'s growing trophy cabinet.', 6],
];
$stmt = $pdo->prepare("INSERT IGNORE INTO `achievements` (tournament, placement, year, prize_usd, category, description, sort_order) VALUES (?, ?, ?, ?, ?, ?, ?)");
foreach ($achievements_data as $a) {
    $stmt->execute($a);
}
$log[] = "✅ Seeded " . count($achievements_data) . " achievements";

// Seed Player Awards
$awards = [
    ['Mafia', 'MVP', 'Free Fire Pro League India', 2021],
    ['Mafia', 'Fan Favourite', 'Free Fire Pro League India', 2021],
    ['Mafia', 'Damage Dealer', 'Free Fire MAX India Cup', 2025],
    ['DELETE', 'Sharpshooter', 'Free Fire India Championship', 2020],
    ['DELETE', 'Popularity Arena', 'Free Fire Pro League India', 2021],
    ['AZTEC', 'Best IGL', 'Free Fire MAX India Cup', 2025],
];
$stmt = $pdo->prepare("INSERT IGNORE INTO `player_awards` (player_game_tag, award_name, tournament, year) VALUES (?, ?, ?, ?)");
foreach ($awards as $a) {
    $stmt->execute($a);
}
$log[] = "✅ Seeded " . count($awards) . " player awards";

// Seed Partners
$stmt = $pdo->prepare("INSERT IGNORE INTO `partners` (name, logo_url, website, category, description, is_featured, sort_order) VALUES (?, ?, ?, ?, ?, ?, ?)");
$stmt->execute(['iQOO', BASE_URL . '/assets/images/partners/iqoo.png', 'https://www.iqoo.com/in/', 'Title Partner', 'iQOO – Powering India\'s most fearless esports fleet. Official title partner of Total Gaming Esports.', 1, 1]);
$log[] = "✅ Seeded 1 partner (iQOO)";

// Seed Products
$products_data = [
    [
        'Official TG Esports Jersey', 
        'official-jersey', 
        'Merchandise', 
        1499.00, 
        1199.00, 
        'The elite gaming armor of The Black Fleet. The Official TG Esports Jersey features premium breathable performance fabric with gold-embellished detailing, tailored for optimal comfort during intense gaming sessions.',
        'XS,S,M,L,XL,XXL',
        'Pro athletic fit;Moisture-wicking technology;Sublimated high-definition graphics;Gold embroidered TG shield logo;Breathable mesh side panels',
        '100% Premium Polyester',
        'Machine wash cold inside out. Tumble dry low. Do not iron decoration. Do not dry clean.',
        1,
        1,
        'assets/images/store/official-jersey.png,assets/images/store/official-jersey.png,assets/images/store/official-jersey.png'
    ],
    [
        'Official TG Esports Bag', 
        'official-bag', 
        'Merchandise', 
        2499.00, 
        1999.00, 
        'Carry your gear like a champion. The Official TG Esports Bag is an ultra-durable tactical backpack designed specifically for gamers. Equipped with padded compartments for laptop and gear, featuring a weather-resistant gold-accented outer shell.',
        'One Size',
        'Dedicated padded 17-inch laptop sleeve;Weather-resistant matte exterior;Ergonomic padded shoulder straps;Multiple quick-access accessory pockets;Gold-plated custom TG zippers',
        'Waterproof 900D Ballistic Nylon',
        'Wipe clean with a damp cloth. Do not wash. Do not bleach. Air dry only.',
        1,
        2,
        'assets/images/store/official-bag.png,assets/images/store/official-bag.png,assets/images/store/official-bag.png'
    ],
    [
        'Official TG Esports Bandana', 
        'official-bandana', 
        'Merchandise', 
        599.00, 
        499.00, 
        'Complete your gaming look. The Official TG Esports Bandana features a striking dark luxury design with gold motifs representing The Black Fleet. Extremely versatile, it can be worn as a face cover, headband, or neck gaiter.',
        'One Size',
        'Multifunctional wear styles;Ultra-stretch seamless design;Lightweight and breathable;Vibrant fade-resistant gold print;Dust and wind protection',
        'Seamless Polyester Microfiber',
        'Hand wash cold. Lay flat to dry. Do not iron.',
        1,
        3,
        'assets/images/store/official-bandana.png,assets/images/store/official-bandana.png,assets/images/store/official-bandana.png'
    ],
    [
        'Official TG Esports Pant', 
        'official-pant', 
        'Merchandise', 
        1899.00, 
        1499.00, 
        'Casual comfort meets esports style. The Official TG Esports Pant is designed with premium fleece and tailored details to ensure warmth and flexibility, whether you are streaming, gaming, or on the move.',
        'XS,S,M,L,XL,XXL',
        'Tapered modern fit;Gold zipper side pockets;Elastic waistband with custom gold drawstrings;Ribbed cuffs;Gold embroidered TG branding',
        '80% Cotton, 20% Polyester Fleece',
        'Machine wash cold with like colors. Tumble dry low. Cool iron if needed.',
        1,
        4,
        'assets/images/store/official-pant.png,assets/images/store/official-pant.png,assets/images/store/official-pant.png'
    ],
    [
        'Official TG Esports Finger Slips', 
        'official-finger-slips', 
        'Merchandise', 
        399.00, 
        299.00, 
        'Master your mobile gameplay. The Official TG Esports Finger Slips provide zero-latency touch response and high sensitivity on all touchscreens. Crafted with carbon fiber weaving to prevent hand sweat.',
        'One Size',
        '18-pin high-density carbon fiber weave;360-degree responsiveness;Sweat-proof and anti-slip;Ultra-thin 0.3mm profile;Compatible with all mobile devices (Pack of 4)',
        'Superconducting Carbon Fiber & Nylon',
        'Hand wash gently in lukewarm water. Air dry. Do not machine wash.',
        1,
        5,
        'assets/images/store/official-finger-slips.png,assets/images/store/official-finger-slips.png,assets/images/store/official-finger-slips.png'
    ]
];
$stmt = $pdo->prepare("INSERT IGNORE INTO `products` (name, slug, category, price, sale_price, description, sizes, features, material, care_instructions, is_featured, sort_order, images) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
foreach ($products_data as $p) {
    $stmt->execute($p);
}
$log[] = "✅ Seeded " . count($products_data) . " products";

// Seed Gallery Placeholders
$gallery_data = [
    ['TG Team Photo 2025', 'Team Photos', BASE_URL . '/assets/images/gallery/placeholder-team.jpg', null, 'image', null],
    ['Free Fire MAX India Cup Victory', 'Tournament Photos', BASE_URL . '/assets/images/gallery/placeholder-tournament.jpg', null, 'image', null],
    ['Manish Live Stream Highlight', 'Creator Photos', BASE_URL . '/assets/images/gallery/placeholder-creator.jpg', null, 'image', null],
    ['TG Launch Event 2025', 'Event Photos', BASE_URL . '/assets/images/gallery/placeholder-event.jpg', null, 'image', null],
    ['The Black Fleet Wallpaper', 'Wallpapers', BASE_URL . '/assets/images/gallery/placeholder-wallpaper.jpg', null, 'image', null],
];
$stmt = $pdo->prepare("INSERT IGNORE INTO `gallery` (title, category, file_url, thumbnail_url, type, video_embed) VALUES (?, ?, ?, ?, ?, ?)");
foreach ($gallery_data as $g) {
    $stmt->execute($g);
}
$log[] = "✅ Seeded " . count($gallery_data) . " gallery items";

// Seed Coupons
$stmt = $pdo->prepare("INSERT IGNORE INTO `coupons` (code, type, value, min_order, max_uses, expires_at, is_active) VALUES (?, ?, ?, ?, ?, ?, ?)");
$stmt->execute(['FLEET10', 'percentage', 10.00, 500.00, 1000, '2027-12-31 23:59:59', 1]);
$stmt->execute(['WELCOME20', 'percentage', 20.00, 800.00, 500, '2027-12-31 23:59:59', 1]);
$stmt->execute(['CAPTAIN50', 'fixed', 50.00, 299.00, 200, '2027-12-31 23:59:59', 1]);
$log[] = "✅ Seeded 3 coupons (FLEET10, WELCOME20, CAPTAIN50)";

// Seed some Mock News for Dashboard testing
$news_data = [
    ['The Relaunch of The Black Fleet', 'relaunch-black-fleet', 'Today we are proud to announce the return of Total Gaming Esports. With a brand new competitive roster, expanded creator team, and our signature pirate-inspired colors, we are ready to dominate South Asian esports once again. Stay tuned for our upcoming campaigns and match schedules!', 'Total Gaming Esports returns with a new competitive roster and expanded creator crew.', null, 1, 'Published', '2026-06-01 10:00:00']
];
$stmt = $pdo->prepare("INSERT IGNORE INTO `news` (title, slug, content, excerpt, image_url, author_id, status, published_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
foreach ($news_data as $n) {
    $stmt->execute($n);
}
$log[] = "✅ Seeded 1 news post";

// Seed some Mock Orders for Dashboard testing
$orders_data = [
    ['TG-ORD-881273', 'Rahul Sharma', 'rahul@gmail.com', '9876543210', '123 Roster Row, Mumbai, MH - 400001', '[]', 999.00, 100.00, 0.00, 899.00, 'FLEET10', 'pay_fake123', 'pay_fake_payment123', 'fake_sig', 'paid', 'processing', null, 'Standard delivery requested.'],
    ['TG-ORD-928174', 'Sneha Patel', 'sneha@yahoo.com', '9812736450', '456 Captains Deck, Ahmedabad, GJ - 380009', '[]', 1299.00, 0.00, 50.00, 1349.00, null, 'pay_fake456', 'pay_fake_payment456', 'fake_sig', 'paid', 'shipped', 'TRACK-12345', 'Leave at door if not home.'],
    ['TG-ORD-102938', 'Aman Verma', 'aman@outlook.com', '9900112233', '789 Booyah Lane, Bangalore, KA - 560001', '[]', 549.00, 0.00, 80.00, 629.00, null, null, null, null, 'pending', 'pending', null, 'COD requested. Wait, Razorpay only, but marked pending.']
];
$stmt = $pdo->prepare("INSERT IGNORE INTO `orders` (order_number, customer_name, customer_email, customer_phone, shipping_address, items_json, subtotal, discount, shipping, total, coupon_code, razorpay_order_id, razorpay_payment_id, razorpay_signature, payment_status, order_status, tracking_id, notes) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
foreach ($orders_data as $o) {
    $stmt->execute($o);
}
$log[] = "✅ Seeded 3 mock orders";

?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>TG Esports – Database Setup</title>
<style>
    body { font-family: monospace; background: #0a0a0a; color: #F5C542; padding: 40px; }
    h1 { color: #F5C542; border-bottom: 2px solid #F5C542; padding-bottom: 10px; }
    .log-item { padding: 5px 0; border-bottom: 1px solid #222; }
    .success { color: #4ade80; }
    .error { color: #ef4444; }
    .done { margin-top: 30px; padding: 20px; background: #141414; border: 1px solid #F5C542; border-radius: 8px; }
    a { color: #F5C542; }
</style>
</head>
<body>
<h1>⚓ TG Esports – Database Setup & Migration</h1>
<div>
<?php foreach ($log as $entry): ?>
    <div class="log-item <?= str_starts_with($entry, '✅') ? 'success' : 'error' ?>"><?= htmlspecialchars($entry) ?></div>
<?php endforeach; ?>
</div>
<div class="done">
    <strong>Setup &amp; Migration complete!</strong><br><br>
    🌐 <a href="/TG/">Visit Website</a><br>
    🛍️ <a href="/TG/store">Captain's Store</a><br>
    🔐 <a href="/TG/admin/login.php">Admin Panel Login</a> (admin / adminpassword)<br>
    <br>
    <strong style="color:#ef4444">⚠️ Delete or protect /setup/install.php in production!</strong>
</div>
</body>
</html>
