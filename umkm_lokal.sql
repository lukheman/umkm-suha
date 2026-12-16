/*M!999999\- enable the sandbox mode */ 
-- MariaDB dump 10.20-13.1.2-MariaDB, for Linux (x86_64)
--
-- Host: 127.0.0.1    Database: umkm_lokal
-- ------------------------------------------------------
-- Server version	13.1.2-MariaDB

SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT;
SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS;
SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION;
SET NAMES utf8mb4;
SET @OLD_TIME_ZONE=@@TIME_ZONE;
SET TIME_ZONE='+00:00';
SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0;
SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0;
SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO';
/*M!100616 SET @OLD_NOTE_VERBOSITY=@@NOTE_VERBOSITY, NOTE_VERBOSITY=0 */;

--
-- Table structure for table `categories`
--

DROP TABLE IF EXISTS `categories`;
SET @saved_cs_client     = @@character_set_client;
SET character_set_client = utf8mb4;
CREATE TABLE `categories` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `slug` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SET character_set_client = @saved_cs_client;

--
-- Dumping data for table `categories`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `categories` WRITE;
ALTER TABLE `categories` DISABLE KEYS;
INSERT INTO `categories` VALUES
(1,'Makanan Berat','makanan-berat','2026-12-12 03:31:35','2026-12-12 03:31:35','https://images.unsplash.com/photo-1512058564366-18510be2db19?w=200&q=60&auto=format&fit=crop'),
(2,'Camilan','camilan','2026-12-12 03:31:35','2026-12-12 03:31:35','https://images.unsplash.com/photo-1565299624946-b28f40a0ae38?w=200&q=60&auto=format&fit=crop'),
(3,'Minuman','minuman','2026-12-12 03:31:35','2026-12-12 03:31:35','https://images.unsplash.com/photo-1551024709-8f23befc6f87?w=200&q=60&auto=format&fit=crop'),
(4,'Fashion & Aksesoris','fashion-&-aksesoris','2026-12-12 03:31:35','2026-12-12 03:31:35','https://images.unsplash.com/photo-1445205170230-053b83016050?w=200&q=60&auto=format&fit=crop'),
(5,'Kecantikan','kecantikan','2026-12-12 03:31:35','2026-12-12 03:31:35','https://images.unsplash.com/photo-1596462502278-27bfdc403348?w=200&q=60&auto=format&fit=crop');
ALTER TABLE `categories` ENABLE KEYS;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `order_items`
--

DROP TABLE IF EXISTS `order_items`;
SET @saved_cs_client     = @@character_set_client;
SET character_set_client = utf8mb4;
CREATE TABLE `order_items` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `order_id` int(10) unsigned NOT NULL,
  `product_id` int(10) unsigned NOT NULL,
  `quantity` int(11) NOT NULL,
  `price` decimal(12,2) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SET character_set_client = @saved_cs_client;

--
-- Dumping data for table `order_items`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `order_items` WRITE;
ALTER TABLE `order_items` DISABLE KEYS;
INSERT INTO `order_items` VALUES
(1,1,1,2,10000.00,'2026-12-12 03:39:04','2026-12-12 03:39:04'),
(2,2,1,3,10000.00,'2026-12-12 03:39:04','2026-12-12 03:39:04'),
(3,3,1,1,10000.00,'2026-12-12 03:59:17','2026-12-12 03:59:17'),
(4,4,1,1,10000.00,'2026-12-12 04:06:47','2026-12-12 04:06:47');
ALTER TABLE `order_items` ENABLE KEYS;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `orders`
--

DROP TABLE IF EXISTS `orders`;
SET @saved_cs_client     = @@character_set_client;
SET character_set_client = utf8mb4;
CREATE TABLE `orders` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned DEFAULT NULL,
  `customer_name` varchar(255) NOT NULL,
  `address` text NOT NULL,
  `payment_method` varchar(255) NOT NULL,
  `total` decimal(12,2) NOT NULL,
  `status` varchar(255) NOT NULL DEFAULT 'Menunggu',
  `note` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `store_id` int(10) unsigned DEFAULT NULL,
  `group_code` varchar(255) DEFAULT NULL,
  `pickup_code` varchar(255) DEFAULT NULL,
  `buyer_phone` varchar(255) DEFAULT NULL,
  `fulfillment` varchar(255) NOT NULL DEFAULT 'pickup',
  `payment_status` varchar(255) NOT NULL DEFAULT 'Belum bayar',
  `shipping_cost` decimal(12,2) NOT NULL DEFAULT 0.00,
  `payment_proof` varchar(255) DEFAULT NULL,
  `payment_proof_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SET character_set_client = @saved_cs_client;

--
-- Dumping data for table `orders`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `orders` WRITE;
ALTER TABLE `orders` DISABLE KEYS;
INSERT INTO `orders` VALUES
(1,NULL,'TestSatu','Ambil di toko','Tunai',20000.00,'Selesai',NULL,'2026-12-12 03:39:04','2026-12-12 03:39:16',1,'GB-20261212113904-4F14','T1-001',NULL,'pickup','Belum bayar',0.00,NULL,NULL),
(2,NULL,'TestDua','Ambil di toko','Tunai',30000.00,'Dibatalkan',NULL,'2026-12-12 03:39:04','2026-12-12 03:39:16',1,'GB-20261212113904-6065','T1-002',NULL,'pickup','Belum bayar',0.00,NULL,NULL),
(3,NULL,'fdafda','Ambil di toko','QRIS',10000.00,'Menunggu',NULL,'2026-12-12 03:59:17','2026-12-16 04:45:14',1,'GB-20261212115917-E26D','T1-003',NULL,'pickup','Belum bayar',0.00,NULL,NULL),
(4,NULL,'sd','Ambil di toko','QRIS',10000.00,'Menunggu',NULL,'2026-12-12 04:06:47','2026-12-12 04:06:47',1,'GB-20261212120647-FBDD','T1-004','02200202','pickup','Belum bayar',0.00,NULL,NULL);
ALTER TABLE `orders` ENABLE KEYS;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `products`
--

DROP TABLE IF EXISTS `products`;
SET @saved_cs_client     = @@character_set_client;
SET character_set_client = utf8mb4;
CREATE TABLE `products` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `store_id` int(10) unsigned NOT NULL,
  `category_id` int(10) unsigned DEFAULT NULL,
  `name` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `price` decimal(12,2) NOT NULL,
  `stock` int(11) NOT NULL DEFAULT 0,
  `image` varchar(255) DEFAULT NULL,
  `active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SET character_set_client = @saved_cs_client;

--
-- Dumping data for table `products`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `products` WRITE;
ALTER TABLE `products` DISABLE KEYS;
INSERT INTO `products` VALUES
(1,1,2,'Bakwan Jagung','Bakwan jagung renyah',10000.00,16,'https://images.unsplash.com/photo-1565299624946-b28f40a0ae38?w=400&q=60',1,'2026-12-12 03:31:36','2026-12-12 04:06:47');
ALTER TABLE `products` ENABLE KEYS;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `stores`
--

DROP TABLE IF EXISTS `stores`;
SET @saved_cs_client     = @@character_set_client;
SET character_set_client = utf8mb4;
CREATE TABLE `stores` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned NOT NULL,
  `name` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `approved` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `booth_number` varchar(255) DEFAULT NULL,
  `qris_image` varchar(255) DEFAULT NULL,
  `photo` varchar(255) DEFAULT NULL,
  `delivery_fee` int(10) unsigned DEFAULT NULL,
  `address` varchar(255) DEFAULT NULL,
  `opening_hours` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SET character_set_client = @saved_cs_client;

--
-- Dumping data for table `stores`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `stores` WRITE;
ALTER TABLE `stores` DISABLE KEYS;
INSERT INTO `stores` VALUES
(1,2,'Toko Gorengan Bu Sari','Gorengan hangat setiap hari',1,'2026-12-12 03:31:36','2026-12-12 03:49:56',NULL,NULL,NULL,5000,NULL,NULL);
ALTER TABLE `stores` ENABLE KEYS;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
SET @saved_cs_client     = @@character_set_client;
SET character_set_client = utf8mb4;
CREATE TABLE `users` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `username` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) DEFAULT NULL,
  `role` varchar(255) NOT NULL DEFAULT 'buyer',
  `phone` varchar(20) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SET character_set_client = @saved_cs_client;

--
-- Dumping data for table `users`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `users` WRITE;
ALTER TABLE `users` DISABLE KEYS;
INSERT INTO `users` VALUES
(1,'Admin','admin','2026-12-12 03:31:35','2026-12-12 03:31:35','$2y$12$sjE.AXpVA9C848BbDGf/J.WqBI5x9XEtJiNvOunokW/SLkKqchHKy','admin',NULL),
(2,'Bu Sari','sari','2026-12-12 03:31:36','2026-12-12 03:50:15','$2y$12$S0TAtPQGdG.Q9OqI/WdiP.1YAZueE.bOCNkBwsgdW7Kpl7Z5f45Du','seller','081234567890');
ALTER TABLE `users` ENABLE KEYS;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Dumping events for database 'umkm_lokal'
--

--
-- Dumping routines for database 'umkm_lokal'
--
SET TIME_ZONE=@OLD_TIME_ZONE;

SET SQL_MODE=@OLD_SQL_MODE;
SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS;
SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS;
SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT;
SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS;
SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION;
/*M!100616 SET NOTE_VERBOSITY=@OLD_NOTE_VERBOSITY */;

-- Dump completed on 2026-12-16 20:45:25
