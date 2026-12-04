-- ============================================================
-- TG Esports AI Shopping Assistant – Database Setup Script
-- Run once to initialize all chatbot tables
-- ============================================================

-- 1. Chatbot Settings (key/value store for all configuration)
CREATE TABLE IF NOT EXISTS `chatbot_settings` (
    `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `setting_key` VARCHAR(100) NOT NULL UNIQUE,
    `setting_value` TEXT DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_key` (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Chatbot FAQ
CREATE TABLE IF NOT EXISTS `chatbot_faq` (
    `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `question`   VARCHAR(500) NOT NULL,
    `answer`     TEXT NOT NULL,
    `category`   VARCHAR(100) DEFAULT 'general',
    `is_active`  TINYINT(1) DEFAULT 1,
    `sort_order` INT DEFAULT 0,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_category` (`category`),
    INDEX `idx_active`   (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Chatbot Conversation Logs
CREATE TABLE IF NOT EXISTS `chatbot_logs` (
    `id`          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `session_id`  VARCHAR(128) NOT NULL,
    `user_id`     INT UNSIGNED DEFAULT NULL,
    `role`        ENUM('user','assistant') NOT NULL,
    `message`     TEXT NOT NULL,
    `metadata`    JSON DEFAULT NULL,
    `created_at`  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_session` (`session_id`),
    INDEX `idx_user`    (`user_id`),
    INDEX `idx_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Chatbot Suggested Quick Actions
CREATE TABLE IF NOT EXISTS `chatbot_suggestions` (
    `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `label`      VARCHAR(200) NOT NULL,
    `action`     VARCHAR(100) NOT NULL,
    `payload`    VARCHAR(500) DEFAULT NULL,
    `icon`       VARCHAR(50) DEFAULT NULL,
    `is_active`  TINYINT(1) DEFAULT 1,
    `sort_order` INT DEFAULT 0,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_active` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Default Settings
-- ============================================================
INSERT IGNORE INTO `chatbot_settings` (`setting_key`, `setting_value`) VALUES
('chatbot_enabled',       '1'),
('welcome_message',       'Hi Gamer 👋 Welcome to Total Gaming Esports Store! I''m your AI Shopping Assistant. How can I help you today?'),
('ai_provider',           'none'),
('openai_api_key',        ''),
('gemini_api_key',        ''),
('max_tokens',            '500'),
('temperature',           '0.7'),
('primary_color',         '#F5C542'),
('chat_position',         'bottom-right'),
('greeting_popup',        '1'),
('typing_speed',          'normal'),
('shipping_rules',        'Free shipping on orders above ₹999. Standard delivery in 5-7 business days. Express delivery available in select cities.'),
('return_policy',         '7-day hassle-free returns. Product must be unused and in original packaging. Refund processed within 5-7 business days.'),
('show_greeting_popup',   '1'),
('greeting_popup_delay',  '3000');

-- ============================================================
-- Default FAQs
-- ============================================================
INSERT IGNORE INTO `chatbot_faq` (`question`, `answer`, `category`, `sort_order`) VALUES
('What is the shipping policy?',          'We offer FREE shipping on all orders above ₹999. Standard delivery takes 5-7 business days across India. Express delivery is available in metro cities.',                                      'shipping',  1),
('How do I track my order?',              'You can track your order by asking me your Order Number, or visit the Order Tracking page. Just type "Track Order #TG123456" to get started.',                                             'tracking',  2),
('What is the return policy?',            'We have a 7-day hassle-free return policy. The product must be unused and in its original packaging. Contact us within 7 days of delivery to initiate a return.',                         'returns',   3),
('How do I get a refund?',                'Once we receive your return item, refunds are processed within 5-7 business days to your original payment method.',                                                                       'refund',    4),
('Can I exchange my product?',            'Yes! You can exchange products within 7 days of delivery for a different size or colour (subject to availability). Contact our support team to initiate an exchange.',                    'exchange',  5),
('Do you accept Cash on Delivery?',       'Yes, we accept Cash on Delivery (COD) on eligible orders. COD is available for orders below ₹5000 in select pin codes.',                                                               'payment',   6),
('What payment methods do you accept?',   'We accept UPI, Credit/Debit Cards, Net Banking, Wallets, and Cash on Delivery. All transactions are secured with 256-bit SSL encryption.',                                               'payment',   7),
('Is there a warranty on products?',      'All TG Official Merchandise comes with a 30-day manufacturing defect warranty. Contact our support team with your order details for warranty claims.',                                    'warranty',  8),
('How long does delivery take?',          'Standard delivery: 5-7 business days. Express delivery: 2-3 business days (metro cities). Remote areas may take 7-10 business days.',                                                   'shipping',  9),
('How can I contact support?',            'You can reach our support team via email at support@totalgamingesports.com or through the Contact page on our website. Support hours: Mon-Sat, 10AM-6PM IST.',                           'contact',  10),
('Are these products authentic?',         'Yes! All products in the TG Store are 100% official Total Gaming Esports merchandise. Every item is quality-checked and comes with an authenticity guarantee.',                           'general',  11),
('What sizes are available?',             'Our products are available in XS, S, M, L, XL, and XXL. Use our Size Guide or ask me your height and weight for a personalised size recommendation.',                                   'size',     12);

-- ============================================================
-- Default Quick Action Suggestions
-- ============================================================
INSERT IGNORE INTO `chatbot_suggestions` (`label`, `action`, `payload`, `icon`, `sort_order`) VALUES
('View Jerseys',     'search',      'jerseys',          'fa-shirt',            1),
('View Hoodies',     'search',      'hoodies',          'fa-vest',             2),
('Track Order',      'track_order', NULL,               'fa-truck',            3),
('Today''s Offers',  'search',      'sale',             'fa-tag',              4),
('Best Sellers',     'search',      'best sellers',     'fa-fire',             5),
('New Arrivals',     'search',      'new arrivals',     'fa-sparkles',         6),
('Size Guide',       'size_guide',  NULL,               'fa-ruler',            7),
('Contact Support',  'faq',         'contact support',  'fa-headset',          8);
