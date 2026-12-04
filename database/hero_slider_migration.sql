-- ============================================================
-- Hero Slider Migration
-- Total Gaming Esports – The Black Fleet
-- Run this in phpMyAdmin or via MySQL CLI on: tg_esports
-- ============================================================

CREATE TABLE IF NOT EXISTS `hero_sliders` (
  `id`               INT(11) NOT NULL AUTO_INCREMENT,
  `title`            VARCHAR(255) NOT NULL,
  `subtitle`         VARCHAR(255) DEFAULT NULL,
  `description`      TEXT DEFAULT NULL,
  `desktop_image`    VARCHAR(500) NOT NULL,
  `mobile_image`     VARCHAR(500) DEFAULT NULL,
  `player_image`     VARCHAR(500) DEFAULT NULL,
  `player_position`  ENUM('left','center','right') DEFAULT 'right',
  `badge`            ENUM('','NEW','LIVE','CHAMPION','TOURNAMENT','MERCH','EVENT') DEFAULT '',
  `button1_text`     VARCHAR(100) DEFAULT NULL,
  `button1_link`     VARCHAR(500) DEFAULT NULL,
  `button2_text`     VARCHAR(100) DEFAULT NULL,
  `button2_link`     VARCHAR(500) DEFAULT NULL,
  `overlay_opacity`  DECIMAL(3,2) DEFAULT 0.55,
  `text_position`    ENUM('left','center','right') DEFAULT 'left',
  `animation_type`   ENUM('fade-up','slide-left','slide-right','zoom','typewriter') DEFAULT 'fade-up',
  `sort_order`       INT(11) DEFAULT 0,
  `status`           ENUM('active','inactive','scheduled') DEFAULT 'active',
  `publish_date`     DATETIME DEFAULT NULL,
  `expiry_date`      DATETIME DEFAULT NULL,
  `alt_text`         VARCHAR(255) DEFAULT NULL,
  `image_title`      VARCHAR(255) DEFAULT NULL,
  `meta_description` TEXT DEFAULT NULL,
  `created_at`       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_status_sort` (`status`, `sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ============================================================
-- Seed: 4 example slides matching the requested brief
-- (Desktop images will show a gradient placeholder until 
--  real banners are uploaded via the Admin Panel)
-- ============================================================

INSERT INTO `hero_sliders`
  (`title`, `subtitle`, `description`, `desktop_image`, `mobile_image`,
   `badge`, `button1_text`, `button1_link`, `button2_text`, `button2_link`,
   `overlay_opacity`, `text_position`, `animation_type`, `sort_order`, `status`,
   `alt_text`, `image_title`)
VALUES
(
  'TOTAL GAMING ESPORTS',
  'The Black Fleet',
  'India\'s Premium Esports Organization – Dominate, Create, Conquer.',
  'uploads/hero-slider/slide1-desktop.jpg',
  'uploads/hero-slider/slide1-mobile.jpg',
  'CHAMPION',
  'View Team', '/team',
  'Achievements', '/achievements',
  0.55, 'left', 'fade-up', 1, 'active',
  'Total Gaming Esports – The Black Fleet Team Banner',
  'TG Esports – Home Hero'
),
(
  'WE PLAY TO WIN',
  'Every Match Matters',
  'Tournament Champions. Elite Roster. Relentless Competitors.',
  'uploads/hero-slider/slide2-desktop.jpg',
  'uploads/hero-slider/slide2-mobile.jpg',
  'TOURNAMENT',
  'View Championships', '/achievements',
  NULL, NULL,
  0.60, 'center', 'slide-left', 2, 'active',
  'TG Esports Tournament Champions Banner',
  'TG – We Play To Win'
),
(
  'CAPTAIN\'S STORE',
  NULL,
  'Official TG Merchandise – Rep the Black Fleet.',
  'uploads/hero-slider/slide3-desktop.jpg',
  'uploads/hero-slider/slide3-mobile.jpg',
  'MERCH',
  'Shop Now', '/store',
  NULL, NULL,
  0.50, 'right', 'slide-right', 3, 'active',
  'TG Esports Official Merchandise Store',
  'Captain\'s Store – Shop Now'
),
(
  'BECOME A TOP FAN',
  NULL,
  'Join the TG community and climb the leaderboards.',
  'uploads/hero-slider/slide4-desktop.jpg',
  'uploads/hero-slider/slide4-mobile.jpg',
  'EVENT',
  'Play Games', '/top-fans',
  NULL, NULL,
  0.55, 'center', 'zoom', 4, 'active',
  'TG Esports Top Fan Community Challenge',
  'Become a Top Fan'
);
