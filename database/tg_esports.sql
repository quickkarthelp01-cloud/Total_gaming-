-- MariaDB dump 10.19  Distrib 10.4.32-MariaDB, for Win64 (AMD64)
--
-- Host: localhost    Database: tg_esports
-- ------------------------------------------------------
-- Server version	10.4.32-MariaDB

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Table structure for table `achievements`
--

DROP TABLE IF EXISTS `achievements`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `achievements` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tournament` varchar(300) NOT NULL,
  `placement` varchar(50) DEFAULT '1st Place',
  `year` year(4) DEFAULT NULL,
  `prize_usd` decimal(10,2) DEFAULT NULL,
  `category` enum('Major','Minor','Online','LAN','International') DEFAULT 'Major',
  `description` text DEFAULT NULL,
  `image_url` varchar(500) DEFAULT NULL,
  `sort_order` int(11) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `achievements`
--

LOCK TABLES `achievements` WRITE;
/*!40000 ALTER TABLE `achievements` DISABLE KEYS */;
INSERT INTO `achievements` VALUES (1,'Free Fire India Championship 2020 Fall','1st Place',2020,15000.00,'Major','TG\'s breakthrough championship victory that announced their arrival on the Indian esports stage.',NULL,1,'2026-06-02 07:11:27'),(2,'Free Fire Pro League India Summer 2021','1st Place',2021,50000.00,'Major','Dominant performance across the league stage, cementing TG as India\'s top Free Fire organization.',NULL,2,'2026-06-02 07:11:27'),(3,'World Esports Cup Grand Finals','1st Place',2021,80000.00,'International','Historic international title putting Indian Free Fire on the global map.',NULL,3,'2026-06-02 07:11:27'),(4,'Free Fire MAX India Cup 2025','1st Place',2025,50000.00,'Major','Competitive revival with a new roster claiming championship glory.',NULL,4,'2026-06-02 07:11:27'),(5,'Free Fire MAX India Cup Clash Squad','1st Place',2025,25000.00,'Major','Domination in the Clash Squad format showcasing tactical brilliance.',NULL,5,'2026-06-02 07:11:27'),(6,'Zee Media Arena of Champions','1st Place',2021,19000.00,'Major','Premier media-backed tournament win adding to TG\'s growing trophy cabinet.',NULL,6,'2026-06-02 07:11:27');
/*!40000 ALTER TABLE `achievements` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `activity_logs`
--

DROP TABLE IF EXISTS `activity_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `activity_logs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `admin_id` int(11) DEFAULT NULL,
  `action` varchar(255) NOT NULL,
  `details` text DEFAULT NULL,
  `ip_address` varchar(50) DEFAULT NULL,
  `user_agent` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `activity_logs`
--

LOCK TABLES `activity_logs` WRITE;
/*!40000 ALTER TABLE `activity_logs` DISABLE KEYS */;
/*!40000 ALTER TABLE `activity_logs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `admins`
--

DROP TABLE IF EXISTS `admins`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `admins` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(100) NOT NULL,
  `email` varchar(150) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role_id` int(11) NOT NULL,
  `status` enum('Active','Inactive') DEFAULT 'Active',
  `last_login` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`),
  UNIQUE KEY `email` (`email`),
  KEY `role_id` (`role_id`),
  CONSTRAINT `admins_ibfk_1` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `admins`
--

LOCK TABLES `admins` WRITE;
/*!40000 ALTER TABLE `admins` DISABLE KEYS */;
INSERT INTO `admins` VALUES (1,'admin','admin@totalgamingesports.com','$2y$10$7NgJOwAJ.RdkScSYFc/VTeJO6I5RopNLu9vbTCOZg8NQ089AyIOne',1,'Active',NULL,'2026-06-02 07:11:27');
/*!40000 ALTER TABLE `admins` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `contact_messages`
--

DROP TABLE IF EXISTS `contact_messages`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `contact_messages` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(200) NOT NULL,
  `email` varchar(300) NOT NULL,
  `department` varchar(100) DEFAULT 'General',
  `subject` varchar(300) DEFAULT NULL,
  `message` text NOT NULL,
  `ip_address` varchar(50) DEFAULT NULL,
  `is_read` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `contact_messages`
--

LOCK TABLES `contact_messages` WRITE;
/*!40000 ALTER TABLE `contact_messages` DISABLE KEYS */;
/*!40000 ALTER TABLE `contact_messages` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `coupons`
--

DROP TABLE IF EXISTS `coupons`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `coupons` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `code` varchar(50) NOT NULL,
  `type` enum('percentage','fixed') DEFAULT 'percentage',
  `value` decimal(10,2) DEFAULT NULL,
  `min_order` decimal(10,2) DEFAULT 0.00,
  `max_uses` int(11) DEFAULT 100,
  `used_count` int(11) DEFAULT 0,
  `expires_at` datetime DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `code` (`code`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `coupons`
--

LOCK TABLES `coupons` WRITE;
/*!40000 ALTER TABLE `coupons` DISABLE KEYS */;
INSERT INTO `coupons` VALUES (1,'FLEET10','percentage',10.00,500.00,1000,0,'2027-12-31 23:59:59',1,'2026-06-02 07:11:28'),(2,'WELCOME20','percentage',20.00,800.00,500,0,'2027-12-31 23:59:59',1,'2026-06-02 07:11:28'),(3,'CAPTAIN50','fixed',50.00,299.00,200,0,'2027-12-31 23:59:59',1,'2026-06-02 07:11:28');
/*!40000 ALTER TABLE `coupons` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `creators`
--

DROP TABLE IF EXISTS `creators`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `creators` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(150) NOT NULL,
  `game_tag` varchar(100) DEFAULT NULL,
  `slug` varchar(150) DEFAULT NULL,
  `role` varchar(100) DEFAULT 'Content Creator',
  `speciality` varchar(200) DEFAULT NULL,
  `bio` text DEFAULT NULL,
  `image_url` varchar(500) DEFAULT NULL,
  `youtube_url` varchar(300) DEFAULT NULL,
  `instagram_url` varchar(300) DEFAULT NULL,
  `twitter_url` varchar(300) DEFAULT NULL,
  `subscribers` varchar(50) DEFAULT NULL,
  `sort_order` int(11) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `slug` (`slug`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `creators`
--

LOCK TABLES `creators` WRITE;
/*!40000 ALTER TABLE `creators` DISABLE KEYS */;
INSERT INTO `creators` VALUES (1,'Manish Live','Manish Live','manish-live','Content Creator','Live Streaming, Community Engagement, Brand Promotion','Official TG content creator known for high-energy Free Fire streams and community-driven content. Representing The Black Fleet across all digital platforms.',NULL,NULL,NULL,NULL,NULL,1,'2026-06-02 07:11:27');
/*!40000 ALTER TABLE `creators` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `gallery`
--

DROP TABLE IF EXISTS `gallery`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `gallery` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(300) DEFAULT NULL,
  `category` varchar(100) NOT NULL,
  `file_url` varchar(500) NOT NULL,
  `thumbnail_url` varchar(500) DEFAULT NULL,
  `type` enum('image','video') DEFAULT 'image',
  `video_embed` varchar(500) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `sort_order` int(11) DEFAULT 0,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `gallery`
--

LOCK TABLES `gallery` WRITE;
/*!40000 ALTER TABLE `gallery` DISABLE KEYS */;
INSERT INTO `gallery` VALUES (1,'TG Team Photo 2025','Team Photos','http://localhost/assets/images/gallery/placeholder-team.jpg',NULL,'image',NULL,NULL,0,1,'2026-06-02 07:11:28'),(2,'Free Fire MAX India Cup Victory','Tournament Photos','http://localhost/assets/images/gallery/placeholder-tournament.jpg',NULL,'image',NULL,NULL,0,1,'2026-06-02 07:11:28'),(3,'Manish Live Stream Highlight','Creator Photos','http://localhost/assets/images/gallery/placeholder-creator.jpg',NULL,'image',NULL,NULL,0,1,'2026-06-02 07:11:28'),(4,'TG Launch Event 2025','Event Photos','http://localhost/assets/images/gallery/placeholder-event.jpg',NULL,'image',NULL,NULL,0,1,'2026-06-02 07:11:28'),(5,'The Black Fleet Wallpaper','Wallpapers','http://localhost/assets/images/gallery/placeholder-wallpaper.jpg',NULL,'image',NULL,NULL,0,1,'2026-06-02 07:11:28');
/*!40000 ALTER TABLE `gallery` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `gallery_categories`
--

DROP TABLE IF EXISTS `gallery_categories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `gallery_categories` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `slug` varchar(100) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `name` (`name`),
  UNIQUE KEY `slug` (`slug`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `gallery_categories`
--

LOCK TABLES `gallery_categories` WRITE;
/*!40000 ALTER TABLE `gallery_categories` DISABLE KEYS */;
INSERT INTO `gallery_categories` VALUES (1,'Team Photos','team-photos','2026-06-02 07:11:27'),(2,'Tournament Photos','tournament-photos','2026-06-02 07:11:27'),(3,'Creator Photos','creator-photos','2026-06-02 07:11:27'),(4,'Event Photos','event-photos','2026-06-02 07:11:27'),(5,'Wallpapers','wallpapers','2026-06-02 07:11:27'),(6,'Videos','videos','2026-06-02 07:11:27');
/*!40000 ALTER TABLE `gallery_categories` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `news`
--

DROP TABLE IF EXISTS `news`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `news` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `slug` varchar(255) NOT NULL,
  `content` longtext NOT NULL,
  `excerpt` text DEFAULT NULL,
  `image_url` varchar(500) DEFAULT NULL,
  `author_id` int(11) NOT NULL,
  `status` enum('Draft','Published') DEFAULT 'Draft',
  `published_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `slug` (`slug`),
  KEY `author_id` (`author_id`),
  CONSTRAINT `news_ibfk_1` FOREIGN KEY (`author_id`) REFERENCES `admins` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `news`
--

LOCK TABLES `news` WRITE;
/*!40000 ALTER TABLE `news` DISABLE KEYS */;
INSERT INTO `news` VALUES (1,'The Relaunch of The Black Fleet','relaunch-black-fleet','Today we are proud to announce the return of Total Gaming Esports. With a brand new competitive roster, expanded creator team, and our signature pirate-inspired colors, we are ready to dominate South Asian esports once again. Stay tuned for our upcoming campaigns and match schedules!','Total Gaming Esports returns with a new competitive roster and expanded creator crew.',NULL,1,'Published','2026-06-01 10:00:00','2026-06-02 07:11:28','2026-06-02 07:11:28');
/*!40000 ALTER TABLE `news` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `newsletter`
--

DROP TABLE IF EXISTS `newsletter`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `newsletter` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `email` varchar(300) NOT NULL,
  `name` varchar(200) DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `newsletter`
--

LOCK TABLES `newsletter` WRITE;
/*!40000 ALTER TABLE `newsletter` DISABLE KEYS */;
/*!40000 ALTER TABLE `newsletter` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `notify_me`
--

DROP TABLE IF EXISTS `notify_me`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `notify_me` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `email` varchar(300) NOT NULL,
  `name` varchar(200) DEFAULT NULL,
  `division` enum('BGMI','MOBA','Other') NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `notify_me`
--

LOCK TABLES `notify_me` WRITE;
/*!40000 ALTER TABLE `notify_me` DISABLE KEYS */;
/*!40000 ALTER TABLE `notify_me` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `order_items`
--

DROP TABLE IF EXISTS `order_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `order_items` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `order_id` int(11) NOT NULL,
  `product_id` int(11) DEFAULT NULL,
  `product_name` varchar(300) NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `quantity` int(11) NOT NULL,
  `size` varchar(50) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `order_id` (`order_id`),
  KEY `product_id` (`product_id`),
  CONSTRAINT `order_items_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  CONSTRAINT `order_items_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `order_items`
--

LOCK TABLES `order_items` WRITE;
/*!40000 ALTER TABLE `order_items` DISABLE KEYS */;
/*!40000 ALTER TABLE `order_items` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `orders`
--

DROP TABLE IF EXISTS `orders`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `orders` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `order_number` varchar(50) DEFAULT NULL,
  `customer_name` varchar(200) DEFAULT NULL,
  `customer_email` varchar(300) DEFAULT NULL,
  `customer_phone` varchar(20) DEFAULT NULL,
  `shipping_address` text DEFAULT NULL,
  `items_json` longtext DEFAULT NULL,
  `subtotal` decimal(10,2) DEFAULT NULL,
  `discount` decimal(10,2) DEFAULT 0.00,
  `shipping` decimal(10,2) DEFAULT 0.00,
  `total` decimal(10,2) DEFAULT NULL,
  `coupon_code` varchar(50) DEFAULT NULL,
  `razorpay_order_id` varchar(200) DEFAULT NULL,
  `razorpay_payment_id` varchar(200) DEFAULT NULL,
  `razorpay_signature` varchar(500) DEFAULT NULL,
  `payment_gateway` varchar(100) DEFAULT 'razorpay',
  `payment_status` enum('pending','paid','failed','cancelled') DEFAULT 'pending',
  `order_status` enum('pending','processing','completed','shipped','delivered','cancelled') DEFAULT 'pending',
  `transaction_date` datetime DEFAULT NULL,
  `tracking_id` varchar(200) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `order_number` (`order_number`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `orders`
--

LOCK TABLES `orders` WRITE;
/*!40000 ALTER TABLE `orders` DISABLE KEYS */;
INSERT INTO `orders` VALUES (1,'TG-ORD-881273','Rahul Sharma','rahul@gmail.com','9876543210','123 Roster Row, Mumbai, MH - 400001','[]',999.00,100.00,0.00,899.00,'FLEET10','pay_fake123','pay_fake_payment123','fake_sig','razorpay','paid','processing',NULL,NULL,'Standard delivery requested.','2026-06-02 07:11:28','2026-06-02 07:11:28'),(2,'TG-ORD-928174','Sneha Patel','sneha@yahoo.com','9812736450','456 Captains Deck, Ahmedabad, GJ - 380009','[]',1299.00,0.00,50.00,1349.00,NULL,'pay_fake456','pay_fake_payment456','fake_sig','razorpay','paid','shipped',NULL,'TRACK-12345','Leave at door if not home.','2026-06-02 07:11:28','2026-06-02 07:11:28'),(3,'TG-ORD-102938','Aman Verma','aman@outlook.com','9900112233','789 Booyah Lane, Bangalore, KA - 560001','[]',549.00,0.00,80.00,629.00,NULL,NULL,NULL,NULL,'razorpay','pending','pending',NULL,NULL,'COD requested. Wait, Razorpay only, but marked pending.','2026-06-02 07:11:28','2026-06-02 07:11:28');
/*!40000 ALTER TABLE `orders` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `partners`
--

DROP TABLE IF EXISTS `partners`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `partners` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(200) NOT NULL,
  `logo_url` varchar(500) DEFAULT NULL,
  `website` varchar(300) DEFAULT NULL,
  `category` varchar(100) DEFAULT 'Gaming Partner',
  `description` text DEFAULT NULL,
  `is_featured` tinyint(1) DEFAULT 0,
  `is_active` tinyint(1) DEFAULT 1,
  `sort_order` int(11) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `partners`
--

LOCK TABLES `partners` WRITE;
/*!40000 ALTER TABLE `partners` DISABLE KEYS */;
INSERT INTO `partners` VALUES (1,'iQOO','http://localhost/assets/images/partners/iqoo.png','https://www.iqoo.com/in/','Title Partner','iQOO – Powering India\'s most fearless esports fleet. Official title partner of Total Gaming Esports.',1,1,1,'2026-06-02 07:11:27');
/*!40000 ALTER TABLE `partners` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `payment_settings`
--

DROP TABLE IF EXISTS `payment_settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `payment_settings` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `gateway_name` varchar(100) NOT NULL,
  `key_id` varchar(255) DEFAULT NULL,
  `key_secret` varchar(255) DEFAULT NULL,
  `mode` enum('test','live') DEFAULT 'test',
  `is_enabled` tinyint(1) DEFAULT 1,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `gateway_name` (`gateway_name`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `payment_settings`
--

LOCK TABLES `payment_settings` WRITE;
/*!40000 ALTER TABLE `payment_settings` DISABLE KEYS */;
INSERT INTO `payment_settings` VALUES (1,'razorpay','','','test',1,'2026-06-02 07:11:27');
/*!40000 ALTER TABLE `payment_settings` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `permissions`
--

DROP TABLE IF EXISTS `permissions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `permissions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `slug` varchar(100) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `name` (`name`),
  UNIQUE KEY `slug` (`slug`)
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `permissions`
--

LOCK TABLES `permissions` WRITE;
/*!40000 ALTER TABLE `permissions` DISABLE KEYS */;
INSERT INTO `permissions` VALUES (1,'Manage System Settings','manage_settings','2026-06-02 07:11:27'),(2,'Manage Administrative Users','manage_admins','2026-06-02 07:11:27'),(3,'Manage Fleet Rosters','manage_rosters','2026-06-02 07:11:27'),(4,'Manage Tournaments & Awards','manage_achievements','2026-06-02 07:11:27'),(5,'Manage Gallery Media','manage_gallery','2026-06-02 07:11:27'),(6,'Manage Sponsors & Partners','manage_partners','2026-06-02 07:11:27'),(7,'Manage E-Commerce Catalog','manage_store','2026-06-02 07:11:27'),(8,'Manage Customer Orders','manage_orders','2026-06-02 07:11:27'),(9,'Publish News & Articles','manage_news','2026-06-02 07:11:27'),(10,'Handle Recruitment & Inquiries','manage_applications','2026-06-02 07:11:27');
/*!40000 ALTER TABLE `permissions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `player_achievements`
--

DROP TABLE IF EXISTS `player_achievements`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `player_achievements` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `player_id` int(11) NOT NULL,
  `achievement_name` varchar(255) NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `player_id` (`player_id`),
  CONSTRAINT `player_achievements_ibfk_1` FOREIGN KEY (`player_id`) REFERENCES `players` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=16 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `player_achievements`
--

LOCK TABLES `player_achievements` WRITE;
/*!40000 ALTER TABLE `player_achievements` DISABLE KEYS */;
INSERT INTO `player_achievements` VALUES (1,4,'Best IGL','Zee Arena of Champions 2021'),(2,4,'Champion IGL','Free Fire MAX India Cup 2025'),(3,4,'Strategic Mastermind','Voted best IGL of India'),(4,3,'Damage Dealer','Free Fire MAX India Cup 2025'),(5,3,'MVP','Free Fire Pro League India Summer 2021'),(6,3,'Fan Favourite Player','Esports Awards India 2021'),(7,1,'Sharpshooter','Free Fire India Championship 2020 Fall'),(8,1,'MVP','Free Fire India Championship 2020 Fall'),(9,1,'Booyah Master','Top frags record in 2021'),(10,2,'Best Support Player','Chemin Cup 2021'),(11,2,'Utility Master','Flawless grenades usage'),(12,5,'Best Flanker','Pro League Summer 2021'),(13,5,'Clutch Specialist','1v3 clutch against GodLike'),(14,6,'Rising Star','S8UL elite division'),(15,6,'Secondary Fragger','Top damage contributor');
/*!40000 ALTER TABLE `player_achievements` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `player_awards`
--

DROP TABLE IF EXISTS `player_awards`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `player_awards` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `player_game_tag` varchar(100) NOT NULL,
  `award_name` varchar(200) NOT NULL,
  `tournament` varchar(300) DEFAULT NULL,
  `year` year(4) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `player_awards`
--

LOCK TABLES `player_awards` WRITE;
/*!40000 ALTER TABLE `player_awards` DISABLE KEYS */;
INSERT INTO `player_awards` VALUES (1,'Mafia','MVP','Free Fire Pro League India',2021,'2026-06-02 07:11:27'),(2,'Mafia','Fan Favourite','Free Fire Pro League India',2021,'2026-06-02 07:11:27'),(3,'Mafia','Damage Dealer','Free Fire MAX India Cup',2025,'2026-06-02 07:11:27'),(4,'DELETE','Sharpshooter','Free Fire India Championship',2020,'2026-06-02 07:11:27'),(5,'DELETE','Popularity Arena','Free Fire Pro League India',2021,'2026-06-02 07:11:27'),(6,'AZTEC','Best IGL','Free Fire MAX India Cup',2025,'2026-06-02 07:11:27');
/*!40000 ALTER TABLE `player_awards` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `player_gallery`
--

DROP TABLE IF EXISTS `player_gallery`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `player_gallery` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `player_id` int(11) NOT NULL,
  `image_url` varchar(500) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `player_id` (`player_id`),
  CONSTRAINT `player_gallery_ibfk_1` FOREIGN KEY (`player_id`) REFERENCES `players` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `player_gallery`
--

LOCK TABLES `player_gallery` WRITE;
/*!40000 ALTER TABLE `player_gallery` DISABLE KEYS */;
INSERT INTO `player_gallery` VALUES (1,1,'assets/images/players/delete.png'),(2,1,'assets/images/players/banners/delete-banner.png'),(3,2,'assets/images/players/fozyajay.png'),(4,2,'assets/images/players/banners/fozyajay-banner.png'),(5,3,'assets/images/players/mafia.png'),(6,3,'assets/images/players/banners/mafia-banner.png'),(7,4,'assets/images/players/aztec.png'),(8,4,'assets/images/players/banners/aztec-banner.png'),(9,5,'assets/images/players/shanky27.png'),(10,5,'assets/images/players/banners/shanky27-banner.png'),(11,6,'assets/images/players/tg-wota.png'),(12,6,'assets/images/players/banners/tg-wota-banner.png');
/*!40000 ALTER TABLE `player_gallery` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `player_social_links`
--

DROP TABLE IF EXISTS `player_social_links`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `player_social_links` (
  `player_id` int(11) NOT NULL,
  `youtube` varchar(255) DEFAULT NULL,
  `instagram` varchar(255) DEFAULT NULL,
  `twitter` varchar(255) DEFAULT NULL,
  `facebook` varchar(255) DEFAULT NULL,
  `discord` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`player_id`),
  CONSTRAINT `player_social_links_ibfk_1` FOREIGN KEY (`player_id`) REFERENCES `players` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `player_social_links`
--

LOCK TABLES `player_social_links` WRITE;
/*!40000 ALTER TABLE `player_social_links` DISABLE KEYS */;
INSERT INTO `player_social_links` VALUES (1,'https://youtube.com/@delete_gaming','https://instagram.com/delete_tg','https://twitter.com/delete_ff','https://facebook.com/delete','https://discord.gg/totalgaming'),(2,'https://youtube.com/@fozyajay_gaming','https://instagram.com/fozyajay_tg','https://twitter.com/fozyajay_ff','https://facebook.com/fozyajay','https://discord.gg/totalgaming'),(3,'https://youtube.com/@mafia_gaming','https://instagram.com/mafia_tg','https://twitter.com/mafia_ff','https://facebook.com/mafia','https://discord.gg/totalgaming'),(4,'https://youtube.com/@aztec_gaming','https://instagram.com/aztec_tg','https://twitter.com/aztec_ff','https://facebook.com/aztec','https://discord.gg/totalgaming'),(5,'https://youtube.com/@shanky27_gaming','https://instagram.com/shanky27_tg','https://twitter.com/shanky27_ff','https://facebook.com/shanky27','https://discord.gg/totalgaming'),(6,'https://youtube.com/@tg-wota_gaming','https://instagram.com/tg-wota_tg','https://twitter.com/tg-wota_ff','https://facebook.com/tg-wota','https://discord.gg/totalgaming');
/*!40000 ALTER TABLE `player_social_links` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `player_statistics`
--

DROP TABLE IF EXISTS `player_statistics`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `player_statistics` (
  `player_id` int(11) NOT NULL,
  `total_earnings` decimal(12,2) DEFAULT 0.00,
  `tournament_wins` int(11) DEFAULT 0,
  `mvp_awards` int(11) DEFAULT 0,
  `top_3_finishes` int(11) DEFAULT 0,
  `matches_played` int(11) DEFAULT 0,
  `kill_record` int(11) DEFAULT 0,
  `damage_record` int(11) DEFAULT 0,
  `championship_titles` int(11) DEFAULT 0,
  PRIMARY KEY (`player_id`),
  CONSTRAINT `player_statistics_ibfk_1` FOREIGN KEY (`player_id`) REFERENCES `players` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `player_statistics`
--

LOCK TABLES `player_statistics` WRITE;
/*!40000 ALTER TABLE `player_statistics` DISABLE KEYS */;
INSERT INTO `player_statistics` VALUES (1,900000.00,14,12,32,280,600,480000,4),(2,600000.00,10,5,18,180,380,290000,2),(3,720000.00,12,10,20,210,520,410000,2),(4,850000.00,15,8,25,240,450,350000,3),(5,520000.00,8,4,15,160,310,250000,2),(6,480000.00,7,6,12,140,350,280000,1);
/*!40000 ALTER TABLE `player_statistics` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `player_timeline`
--

DROP TABLE IF EXISTS `player_timeline`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `player_timeline` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `player_id` int(11) NOT NULL,
  `milestone_year` varchar(50) NOT NULL,
  `description` text NOT NULL,
  PRIMARY KEY (`id`),
  KEY `player_id` (`player_id`),
  CONSTRAINT `player_timeline_ibfk_1` FOREIGN KEY (`player_id`) REFERENCES `players` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=17 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `player_timeline`
--

LOCK TABLES `player_timeline` WRITE;
/*!40000 ALTER TABLE `player_timeline` DISABLE KEYS */;
INSERT INTO `player_timeline` VALUES (1,4,'2026','Competing with The Black Fleet in Free Fire Esports League'),(2,4,'2025','Won Free Fire MAX India Cup'),(3,4,'2025','Joined Total Gaming Esports competitive division'),(4,3,'2026','Aggressive pusher for The Black Fleet in competitive matches'),(5,3,'2025','Won Free Fire MAX India Cup'),(6,3,'2025','Joined Total Gaming Esports competitive division'),(7,1,'2026','Transitioned to substitute/inactive roster member'),(8,1,'2022','Won multiple LAN championships during active era'),(9,1,'2020','Joined Total Gaming Esports as founding roster member'),(10,2,'2026','Anchor support for The Black Fleet in competitive tournaments'),(11,2,'2025','Won Free Fire MAX India Cup'),(12,2,'2025','Joined Total Gaming Esports competitive division'),(13,5,'2026','Clutch specialist and flanker in active lineup'),(14,5,'2026','Joined Total Gaming Esports competitive division'),(15,6,'2026','Competing with The Black Fleet in national leagues'),(16,6,'2026','Joined Total Gaming Esports as secondary fragger');
/*!40000 ALTER TABLE `player_timeline` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `player_tournaments`
--

DROP TABLE IF EXISTS `player_tournaments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `player_tournaments` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `player_id` int(11) NOT NULL,
  `tournament_name` varchar(255) NOT NULL,
  `tournament_date` date NOT NULL,
  `placement` varchar(100) NOT NULL,
  `team_name` varchar(255) NOT NULL,
  `prize_money` decimal(12,2) DEFAULT 0.00,
  PRIMARY KEY (`id`),
  KEY `player_id` (`player_id`),
  CONSTRAINT `player_tournaments_ibfk_1` FOREIGN KEY (`player_id`) REFERENCES `players` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `player_tournaments`
--

LOCK TABLES `player_tournaments` WRITE;
/*!40000 ALTER TABLE `player_tournaments` DISABLE KEYS */;
INSERT INTO `player_tournaments` VALUES (1,4,'Free Fire MAX India Cup 2025','2025-08-15','1st','Total Gaming Esports',250000.00),(2,4,'Free Fire Pro League Summer 2021','2021-06-20','1st','Total Gaming Esports',125000.00),(3,4,'World Esports Cup Grand Finals 2021','2021-12-10','1st','Total Gaming Esports',200000.00),(4,3,'Free Fire MAX India Cup 2025','2025-08-15','1st','Total Gaming Esports',250000.00),(5,3,'Free Fire Pro League Summer 2021','2021-06-20','1st','Total Gaming Esports',125000.00),(6,1,'Free Fire India Championship 2020 Fall','2020-10-18','1st','Total Gaming Esports',150000.00),(7,1,'Free Fire Pro League Summer 2021','2021-06-20','1st','Total Gaming Esports',125000.00),(8,2,'Free Fire MAX India Cup 2025','2025-08-15','1st','Total Gaming Esports',250000.00),(9,2,'World Esports Cup Grand Finals 2021','2021-12-10','1st','Total Gaming Esports',200000.00),(10,5,'Free Fire MAX India Cup 2025','2025-08-15','1st','Total Gaming Esports',250000.00),(11,6,'Free Fire MAX India Cup CS 2025','2025-08-15','1st','S8UL Elite',125000.00);
/*!40000 ALTER TABLE `player_tournaments` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `players`
--

DROP TABLE IF EXISTS `players`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `players` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `slug` varchar(150) NOT NULL,
  `game_tag` varchar(100) NOT NULL,
  `real_name` varchar(150) DEFAULT NULL,
  `role` varchar(100) DEFAULT NULL,
  `country` varchar(100) DEFAULT 'India',
  `status` enum('Active','Inactive','Substitute','Former') DEFAULT 'Active',
  `division` varchar(50) DEFAULT 'Free Fire MAX',
  `join_date` date DEFAULT NULL,
  `achievements` text DEFAULT NULL,
  `description` text DEFAULT NULL,
  `experience` varchar(100) DEFAULT NULL,
  `biography` text DEFAULT NULL,
  `image_url` varchar(500) DEFAULT NULL,
  `cover_banner` varchar(500) DEFAULT NULL,
  `liquipedia_url` varchar(500) DEFAULT NULL,
  `previous_teams` varchar(300) DEFAULT NULL,
  `social_twitter` varchar(200) DEFAULT NULL,
  `social_instagram` varchar(200) DEFAULT NULL,
  `is_igl` tinyint(1) DEFAULT 0,
  `sort_order` int(11) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `slug` (`slug`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `players`
--

LOCK TABLES `players` WRITE;
/*!40000 ALTER TABLE `players` DISABLE KEYS */;
INSERT INTO `players` VALUES (1,'delete','DELETE','Narai Yadav','Professional Player','India','Inactive','Free Fire MAX','2025-03-06','Sharpshooter, MVP, Booyah Master','One of the founding roster members of The Black Fleet.','5 Years Pro','Narai Yadav, widely known as DELETE, is a legendary veteran in the Free Fire esports scene. As one of the founding members of Total Gaming Esports, he dominated the 2020-2022 seasons with his pixel-perfect accuracy and high frags, cementing his legacy in Indian Free Fire history.','assets/images/players/delete.png','assets/images/players/banners/delete-banner.png','https://liquipedia.net/freefire/DELETE','GodLike, TSG',NULL,NULL,0,1,'2026-06-02 07:11:27'),(2,'fozyajay','FOZYAJAY','Ajay Sharma','Professional Player','India','Active','Free Fire MAX','2025-03-06','Support Master, Team Anchor','Reliable support player who anchors the team during high-pressure firefights.','4 Years Pro','Ajay \"FOZYAJAY\" Sharma is the defensive anchor of Total Gaming Esports. Known for his tactical flexibility and selfless playstyle, FOZYAJAY excels in map rotations, utility support, and clutch revives, keeping The Black Fleet afloat during chaotic endgame situations.','assets/images/players/fozyajay.png','assets/images/players/banners/fozyajay-banner.png','https://liquipedia.net/freefire/FOZYAJAY','S8UL, Chemin Esports',NULL,NULL,0,2,'2026-06-02 07:11:27'),(3,'mafia','Mafia','Daksh Garg','Professional Player','India','Active','Free Fire MAX','2025-03-06','MVP, Fan Favourite, Damage Dealer','Star fragger known for aggressive plays and exceptional aim.','3 Years Pro','Daksh \"Mafia\" Garg is the star fragger of Total Gaming Esports. Renowned for his aggressive pushes, lightning-fast reflex shots, and explosive damage output, Mafia has claimed multiple MVP titles and remains a massive fan favourite across the country.','assets/images/players/mafia.png','assets/images/players/banners/mafia-banner.png','https://liquipedia.net/freefire/Mafia','Orangutan, TSM',NULL,NULL,0,3,'2026-06-02 07:11:27'),(4,'aztec','AZTEC','Sohail Alam','Captain / IGL','India','Active','Free Fire MAX','2026-01-01','Best IGL, Champion Captain, Tactician','Strategic mastermind and captain of The Black Fleet.','5 Years Pro','Sohail \"AZTEC\" Alam is the captain and strategic mastermind of Total Gaming Esports. Known for his cold, calculated decision-making, zoning control, and flawless shot-calling, AZTEC leads The Black Fleet to glory on the battlefield.','assets/images/players/aztec.png','assets/images/players/banners/aztec-banner.png','https://liquipedia.net/freefire/AZTEC','S8UL, Chemin Esports, Nigma Galaxy',NULL,NULL,1,4,'2026-06-02 07:11:27'),(5,'shanky27','Shanky27','Raj Kiran','Professional Player','India','Active','Free Fire MAX','2026-01-01','Flanker, Speed Runner, Clutch Specialist','Agile flanker specialized in surprise attacks and backline execution.','4 Years Pro','Raj \"Shanky27\" Kiran is the flanker and clutch specialist for The Black Fleet. Possessing exceptional map awareness and movement speed, Shanky27 excels in split pushes, catching opponents off guard, and winning high-stakes 1v2 or 1v3 duels.','assets/images/players/shanky27.png','assets/images/players/banners/shanky27-banner.png','https://liquipedia.net/freefire/Shanky27','Vlt, Orangutan',NULL,NULL,0,5,'2026-06-02 07:11:27'),(6,'tg-wota','TG WOTA','Wota Kumar','Secondary Fragger','India','Active','Free Fire MAX','2026-05-24','S8UL Elite, Secondary Fragger','One of India\'s most aggressive and experienced Free Fire players.','4 Years Pro','Wota Kumar, playing under the moniker TG WOTA, is one of the most explosive fraggers in Indian Free Fire history. Formerly leading teams, Wota joined The Black Fleet to unleash high-volume damage alongside Mafia, creating a terrifying fragger duo.','assets/images/players/tg-wota.png','assets/images/players/banners/tg-wota-banner.png','https://liquipedia.net/freefire/TG_WOTA','S8UL Elite, GodLike, Chemin',NULL,NULL,0,6,'2026-06-02 07:11:27');
/*!40000 ALTER TABLE `players` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `product_categories`
--

DROP TABLE IF EXISTS `product_categories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `product_categories` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `slug` varchar(100) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `name` (`name`),
  UNIQUE KEY `slug` (`slug`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `product_categories`
--

LOCK TABLES `product_categories` WRITE;
/*!40000 ALTER TABLE `product_categories` DISABLE KEYS */;
INSERT INTO `product_categories` VALUES (1,'Merchandise','merchandise','2026-06-02 07:11:27');
/*!40000 ALTER TABLE `product_categories` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `products`
--

DROP TABLE IF EXISTS `products`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `products` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(300) NOT NULL,
  `slug` varchar(300) DEFAULT NULL,
  `category` varchar(100) NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `sale_price` decimal(10,2) DEFAULT NULL,
  `stock` int(11) DEFAULT 100,
  `description` text DEFAULT NULL,
  `sizes` varchar(200) DEFAULT 'XS,S,M,L,XL,XXL',
  `images` text DEFAULT NULL,
  `features` text DEFAULT NULL,
  `material` varchar(500) DEFAULT NULL,
  `care_instructions` text DEFAULT NULL,
  `is_featured` tinyint(1) DEFAULT 0,
  `is_active` tinyint(1) DEFAULT 1,
  `tags` varchar(300) DEFAULT NULL,
  `sku` varchar(100) DEFAULT NULL,
  `sort_order` int(11) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `slug` (`slug`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `products`
--

LOCK TABLES `products` WRITE;
/*!40000 ALTER TABLE `products` DISABLE KEYS */;
INSERT INTO `products` VALUES (1,'Official TG Esports Jersey','official-jersey','Merchandise',1499.00,1199.00,100,'The elite gaming armor of The Black Fleet. The Official TG Esports Jersey features premium breathable performance fabric with gold-embellished detailing, tailored for optimal comfort during intense gaming sessions.','XS,S,M,L,XL,XXL','assets/images/store/official-jersey.png,assets/images/store/official-jersey.png,assets/images/store/official-jersey.png','Pro athletic fit;Moisture-wicking technology;Sublimated high-definition graphics;Gold embroidered TG shield logo;Breathable mesh side panels','100% Premium Polyester','Machine wash cold inside out. Tumble dry low. Do not iron decoration. Do not dry clean.',1,1,NULL,NULL,1,'2026-06-02 07:11:27'),(2,'Official TG Esports Bag','official-bag','Merchandise',2499.00,1999.00,100,'Carry your gear like a champion. The Official TG Esports Bag is an ultra-durable tactical backpack designed specifically for gamers. Equipped with padded compartments for laptop and gear, featuring a weather-resistant gold-accented outer shell.','One Size','assets/images/store/official-bag.png,assets/images/store/official-bag.png,assets/images/store/official-bag.png','Dedicated padded 17-inch laptop sleeve;Weather-resistant matte exterior;Ergonomic padded shoulder straps;Multiple quick-access accessory pockets;Gold-plated custom TG zippers','Waterproof 900D Ballistic Nylon','Wipe clean with a damp cloth. Do not wash. Do not bleach. Air dry only.',1,1,NULL,NULL,2,'2026-06-02 07:11:27'),(3,'Official TG Esports Bandana','official-bandana','Merchandise',599.00,499.00,100,'Complete your gaming look. The Official TG Esports Bandana features a striking dark luxury design with gold motifs representing The Black Fleet. Extremely versatile, it can be worn as a face cover, headband, or neck gaiter.','One Size','assets/images/store/official-bandana.png,assets/images/store/official-bandana.png,assets/images/store/official-bandana.png','Multifunctional wear styles;Ultra-stretch seamless design;Lightweight and breathable;Vibrant fade-resistant gold print;Dust and wind protection','Seamless Polyester Microfiber','Hand wash cold. Lay flat to dry. Do not iron.',1,1,NULL,NULL,3,'2026-06-02 07:11:27'),(4,'Official TG Esports Pant','official-pant','Merchandise',1899.00,1499.00,100,'Casual comfort meets esports style. The Official TG Esports Pant is designed with premium fleece and tailored details to ensure warmth and flexibility, whether you are streaming, gaming, or on the move.','XS,S,M,L,XL,XXL','assets/images/store/official-pant.png,assets/images/store/official-pant.png,assets/images/store/official-pant.png','Tapered modern fit;Gold zipper side pockets;Elastic waistband with custom gold drawstrings;Ribbed cuffs;Gold embroidered TG branding','80% Cotton, 20% Polyester Fleece','Machine wash cold with like colors. Tumble dry low. Cool iron if needed.',1,1,NULL,NULL,4,'2026-06-02 07:11:28'),(5,'Official TG Esports Finger Slips','official-finger-slips','Merchandise',399.00,299.00,100,'Master your mobile gameplay. The Official TG Esports Finger Slips provide zero-latency touch response and high sensitivity on all touchscreens. Crafted with carbon fiber weaving to prevent hand sweat.','One Size','assets/images/store/official-finger-slips.png,assets/images/store/official-finger-slips.png,assets/images/store/official-finger-slips.png','18-pin high-density carbon fiber weave;360-degree responsiveness;Sweat-proof and anti-slip;Ultra-thin 0.3mm profile;Compatible with all mobile devices (Pack of 4)','Superconducting Carbon Fiber & Nylon','Hand wash gently in lukewarm water. Air dry. Do not machine wash.',1,1,NULL,NULL,5,'2026-06-02 07:11:28');
/*!40000 ALTER TABLE `products` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `recruitment_applications`
--

DROP TABLE IF EXISTS `recruitment_applications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `recruitment_applications` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(200) NOT NULL,
  `email` varchar(300) NOT NULL,
  `phone` varchar(20) NOT NULL,
  `age` int(11) NOT NULL,
  `game_tag` varchar(100) DEFAULT NULL,
  `discord_handle` varchar(100) DEFAULT NULL,
  `role_applied` varchar(100) NOT NULL,
  `experience` text DEFAULT NULL,
  `why_join` text DEFAULT NULL,
  `resume_url` varchar(500) DEFAULT NULL,
  `portfolio_url` varchar(500) DEFAULT NULL,
  `status` enum('Pending','Reviewed','Accepted','Rejected') DEFAULT 'Pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `recruitment_applications`
--

LOCK TABLES `recruitment_applications` WRITE;
/*!40000 ALTER TABLE `recruitment_applications` DISABLE KEYS */;
/*!40000 ALTER TABLE `recruitment_applications` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `reviews`
--

DROP TABLE IF EXISTS `reviews`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `reviews` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `product_id` int(11) DEFAULT NULL,
  `customer_name` varchar(200) DEFAULT NULL,
  `customer_email` varchar(300) DEFAULT NULL,
  `rating` tinyint(1) DEFAULT NULL,
  `review` text DEFAULT NULL,
  `is_approved` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `product_id` (`product_id`),
  CONSTRAINT `reviews_ibfk_1` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `reviews`
--

LOCK TABLES `reviews` WRITE;
/*!40000 ALTER TABLE `reviews` DISABLE KEYS */;
/*!40000 ALTER TABLE `reviews` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `role_permissions`
--

DROP TABLE IF EXISTS `role_permissions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `role_permissions` (
  `role_id` int(11) NOT NULL,
  `permission_id` int(11) NOT NULL,
  PRIMARY KEY (`role_id`,`permission_id`),
  KEY `permission_id` (`permission_id`),
  CONSTRAINT `role_permissions_ibfk_1` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE,
  CONSTRAINT `role_permissions_ibfk_2` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `role_permissions`
--

LOCK TABLES `role_permissions` WRITE;
/*!40000 ALTER TABLE `role_permissions` DISABLE KEYS */;
INSERT INTO `role_permissions` VALUES (1,1),(1,2),(1,3),(1,4),(1,5),(1,6),(1,7),(1,8),(1,9),(1,10),(2,3),(2,4),(2,5),(2,6),(2,7),(2,8),(2,9),(2,10),(3,7),(3,8),(4,3),(4,4),(4,5),(4,6),(4,9),(5,10);
/*!40000 ALTER TABLE `role_permissions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `roles`
--

DROP TABLE IF EXISTS `roles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `roles` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `name` (`name`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `roles`
--

LOCK TABLES `roles` WRITE;
/*!40000 ALTER TABLE `roles` DISABLE KEYS */;
INSERT INTO `roles` VALUES (1,'Super Admin','Full administrative access to all modules and configurations.','2026-06-02 07:11:27'),(2,'Management','Operational access to rosters, achievements, news, store, and inquiries.','2026-06-02 07:11:27'),(3,'Store Manager','Access to products, orders, categories, coupons, and reviews.','2026-06-02 07:11:27'),(4,'Content Manager','Access to news, roster, staff, achievements, gallery, and partners.','2026-06-02 07:11:27'),(5,'Support Team','Access to contact messages and recruitment applications.','2026-06-02 07:11:27');
/*!40000 ALTER TABLE `roles` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `seo_settings`
--

DROP TABLE IF EXISTS `seo_settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `seo_settings` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `page_path` varchar(255) NOT NULL,
  `meta_title` varchar(255) DEFAULT NULL,
  `meta_description` text DEFAULT NULL,
  `meta_keywords` text DEFAULT NULL,
  `og_image` varchar(500) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `page_path` (`page_path`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `seo_settings`
--

LOCK TABLES `seo_settings` WRITE;
/*!40000 ALTER TABLE `seo_settings` DISABLE KEYS */;
/*!40000 ALTER TABLE `seo_settings` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `staff`
--

DROP TABLE IF EXISTS `staff`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `staff` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(150) NOT NULL,
  `game_tag` varchar(100) DEFAULT NULL,
  `slug` varchar(150) DEFAULT NULL,
  `role` varchar(100) DEFAULT NULL,
  `type` enum('Founder','Manager','Coach','Analyst','Designer','Editor','Community','Social','Other') DEFAULT 'Other',
  `image_url` varchar(500) DEFAULT NULL,
  `bio` text DEFAULT NULL,
  `social_twitter` varchar(200) DEFAULT NULL,
  `social_instagram` varchar(200) DEFAULT NULL,
  `sort_order` int(11) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `slug` (`slug`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `staff`
--

LOCK TABLES `staff` WRITE;
/*!40000 ALTER TABLE `staff` DISABLE KEYS */;
INSERT INTO `staff` VALUES (1,'Ajendra Variya','Ajjubhai94','ajjubhai94','Founder & Owner','Founder',NULL,'Founder of Total Gaming Esports and one of India\'s most influential gaming creators. Leads the organization\'s vision, competitive growth, and long-term strategy.',NULL,NULL,1,'2026-06-02 07:11:27'),(2,'Ajay Sharma','FOZYAJAY','fozyajay','Co-Founder','Founder',NULL,'Co-Founder of Total Gaming Esports and active professional player. Supports organizational development, roster growth, community engagement, and competitive operations.',NULL,NULL,2,'2026-06-02 07:11:27'),(3,'Satish Raj','Satty','satty','Manager','Manager',NULL,'Oversees daily operations, team management, partnerships, and organizational coordination.',NULL,NULL,3,'2026-06-02 07:11:27');
/*!40000 ALTER TABLE `staff` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `website_settings`
--

DROP TABLE IF EXISTS `website_settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `website_settings` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `website_name` varchar(255) DEFAULT 'Total Gaming Esports',
  `website_short_name` varchar(255) DEFAULT 'TG',
  `website_tagline` varchar(255) DEFAULT 'TG – Mange Kya – Booyah! Booyah! Booyah!',
  `website_description` text DEFAULT NULL,
  `logo` varchar(255) DEFAULT 'assets/images/logo/tg-logo.png',
  `logo_dark` varchar(255) DEFAULT 'assets/images/logo/tg-logo.png',
  `logo_light` varchar(255) DEFAULT 'assets/images/logo/tg-logo.png',
  `favicon` varchar(255) DEFAULT 'assets/images/logo/favicon.ico',
  `business_email` varchar(255) DEFAULT 'business@totalgamingesports.com',
  `support_email` varchar(255) DEFAULT 'contact@totalgamingesports.com',
  `phone` varchar(50) DEFAULT '+91 98765 43210',
  `whatsapp` varchar(50) DEFAULT '+91 98765 43210',
  `address` text DEFAULT NULL,
  `google_maps` text DEFAULT NULL,
  `youtube_url` varchar(255) DEFAULT 'https://www.youtube.com/@AjjuBhai94',
  `instagram_url` varchar(255) DEFAULT 'https://www.instagram.com/totalgamingesports/',
  `facebook_url` varchar(255) DEFAULT 'https://facebook.com/totalgamingesports',
  `twitter_url` varchar(255) DEFAULT 'https://twitter.com/TGEsportsIndia',
  `discord_url` varchar(255) DEFAULT 'https://discord.gg/totalgaming',
  `telegram_url` varchar(255) DEFAULT 'https://t.me/totalgamingesports',
  `linkedin_url` varchar(255) DEFAULT 'https://linkedin.com/company/totalgamingesports',
  `footer_text` text DEFAULT NULL,
  `footer_description` text DEFAULT NULL,
  `seo_title` varchar(255) DEFAULT 'Total Gaming Esports | India''s Premier Esports Organization',
  `seo_description` text DEFAULT NULL,
  `seo_keywords` text DEFAULT NULL,
  `og_title` varchar(255) DEFAULT 'Total Gaming Esports',
  `og_description` text DEFAULT NULL,
  `og_image` varchar(255) DEFAULT 'assets/images/logo/tg-logo.png',
  `google_analytics_id` varchar(100) DEFAULT '',
  `google_tag_manager_id` varchar(100) DEFAULT '',
  `meta_pixel_id` varchar(100) DEFAULT '',
  `primary_color` varchar(50) DEFAULT '#F5C542',
  `secondary_color` varchar(50) DEFAULT '#141416',
  `accent_color` varchar(50) DEFAULT '#D62828',
  `tracking_enabled` tinyint(1) DEFAULT 1,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `website_settings`
--

LOCK TABLES `website_settings` WRITE;
/*!40000 ALTER TABLE `website_settings` DISABLE KEYS */;
INSERT INTO `website_settings` VALUES (1,'Total Gaming Esports','TG','TG – Mange Kya – Booyah! Booyah! Booyah!','India\'s premier creator-driven esports organization. Founded in 2020, competing at the highest level of Free Fire MAX while building the country\'s strongest gaming community.','assets/images/logo/tg-logo.png','assets/images/logo/tg-logo.png','assets/images/logo/tg-logo.png','assets/images/logo/favicon.ico','business@totalgamingesports.com','contact@totalgamingesports.com','+91 98765 43210','+91 98765 43210','Total Gaming Command Center, Mumbai, India','https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3771.803858605332!2d72.82583627589926!3d18.995321582191986!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x3be7ce86cff015a9%3A0xe54e3d368e7ea594!2sMumbai%2C%20Maharashtra!5e0!3m2!1sen!2sin!4v1700000000000!5m2!1sen!2sin','https://www.youtube.com/@AjjuBhai94','https://www.instagram.com/totalgamingesports/','https://facebook.com/totalgamingesports','https://twitter.com/TGEsportsIndia','https://discord.gg/totalgaming','https://t.me/totalgamingesports','https://linkedin.com/company/totalgamingesports','© 2026 Total Gaming Esports. All Rights Reserved.','{\"description\":\"India\'s premier creator-driven esports organization. Founded in 2020, competing at the highest level of Free Fire MAX while building the country\'s strongest gaming community.\",\"newsletter_title\":\"Join The Fleet\",\"newsletter_description\":\"Get exclusive updates on tournaments, new roster announcements, store drops, and community events.\"}','Total Gaming Esports – The Black Fleet | India\'s Premier Esports Organization','Total Gaming Esports (TG) – India\'s premier creator-driven esports organization. Compete, Create, Conquer. Free Fire MAX champions.','Total Gaming Esports, TG, Free Fire MAX, Indian Esports, Ajjubhai94, The Black Fleet, esports India','Total Gaming Esports – The Black Fleet','Total Gaming Esports (TG) – India\'s premier creator-driven esports organization.','assets/images/logo/tg-logo.png','','','','#F5C542','#141416','{\"accent_color\":\"#D62828\",\"header_background\":\"#0E',1,'2026-06-02 07:11:27');
/*!40000 ALTER TABLE `website_settings` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-06-02 12:48:25
