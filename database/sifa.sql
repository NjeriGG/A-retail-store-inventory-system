-- MySQL dump 10.13  Distrib 8.0.42, for Win64 (x86_64)
--
-- Host: localhost    Database: sifa_inventory
-- ------------------------------------------------------
-- Server version	8.0.42

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!50503 SET NAMES utf8 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Table structure for table `activity_logs`
--

DROP TABLE IF EXISTS `activity_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `activity_logs` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int DEFAULT NULL,
  `action` varchar(100) NOT NULL,
  `description` text NOT NULL,
  `details` json DEFAULT NULL,
  `timestamp` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_user_action` (`user_id`,`action`),
  KEY `idx_action_timestamp` (`action`,`timestamp`),
  CONSTRAINT `fk_activity_logs_user_id` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=87 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `activity_logs`
--

LOCK TABLES `activity_logs` WRITE;
/*!40000 ALTER TABLE `activity_logs` DISABLE KEYS */;
INSERT INTO `activity_logs` VALUES (2,4,'login_success','User \'robert\' logged in successfully','{\"success\": true, \"username\": \"robert\"}','2025-08-11 07:45:56'),(3,4,'login_success','User \'robert\' logged in successfully','{\"success\": true, \"username\": \"robert\"}','2025-08-11 08:16:10'),(4,4,'login_success','User \'robert\' logged in successfully','{\"success\": true, \"username\": \"robert\"}','2025-08-13 07:06:26'),(5,10,'login_success','User \'alex\' logged in successfully','{\"success\": true, \"username\": \"alex\"}','2025-08-13 07:16:22'),(6,4,'login_success','User \'robert\' logged in successfully','{\"success\": true, \"username\": \"robert\"}','2025-08-13 07:17:54'),(7,4,'login_success','User \'robert\' logged in successfully','{\"success\": true, \"username\": \"robert\"}','2025-08-13 08:23:37'),(8,4,'login_success','User \'robert\' logged in successfully','{\"success\": true, \"username\": \"robert\"}','2025-08-13 10:41:35'),(9,15,'login_success','User \'abi\' logged in successfully','{\"success\": true, \"username\": \"abi\"}','2025-08-15 07:32:29'),(10,4,'login_success','User \'robert\' logged in successfully','{\"success\": true, \"username\": \"robert\"}','2025-08-15 07:34:16'),(11,4,'login_success','User \'robert\' logged in successfully','{\"success\": true, \"username\": \"robert\"}','2025-08-15 08:07:16'),(12,4,'login_success','User \'robert\' logged in successfully','{\"success\": true, \"username\": \"robert\"}','2025-08-15 08:24:01'),(13,4,'login_success','User \'robert\' logged in successfully','{\"success\": true, \"username\": \"robert\"}','2025-08-15 13:06:08'),(14,4,'login_success','User \'robert\' logged in successfully','{\"success\": true, \"username\": \"robert\"}','2025-08-15 14:37:39'),(15,4,'login_success','User \'robert\' logged in successfully','{\"success\": true, \"username\": \"robert\"}','2025-08-18 20:51:00'),(16,4,'login_success','User \'robert\' logged in successfully','{\"success\": true, \"username\": \"robert\"}','2025-08-19 00:04:58'),(17,4,'login_success','User \'robert\' logged in successfully','{\"success\": true, \"username\": \"robert\"}','2025-08-19 11:36:18'),(18,4,'record_sale','Sale recorded for product \'handbrush\'','{\"sale_id\": 7, \"quantity\": 3, \"product_name\": \"handbrush\", \"total_amount\": 900, \"selling_price\": 300}','2025-08-19 12:17:00'),(19,4,'record_sale','Sale recorded for product \'handbag\'','{\"sale_id\": 8, \"quantity\": 1, \"product_name\": \"handbag\", \"total_amount\": 500, \"selling_price\": 500}','2025-08-19 12:21:03'),(20,4,'record_sale','Sale recorded for product \'schoolbag\'','{\"sale_id\": 9, \"quantity\": 4, \"product_name\": \"schoolbag\", \"total_amount\": 2000, \"selling_price\": 500}','2025-08-19 12:24:30'),(21,4,'record_sale','Sale recorded for product \'spring matress\'','{\"sale_id\": 10, \"quantity\": 3, \"product_name\": \"spring matress\", \"total_amount\": 13500, \"selling_price\": 4500}','2025-08-19 12:30:25'),(22,4,'record_sale','Sale recorded for product \'slippers\'','{\"sale_id\": 11, \"quantity\": 3, \"product_name\": \"slippers\", \"total_amount\": 900, \"selling_price\": 300}','2025-08-19 12:38:17'),(23,4,'login_success','User \'robert\' logged in successfully','{\"success\": true, \"username\": \"robert\"}','2025-08-20 14:41:04'),(24,4,'login_success','User \'robert\' logged in successfully','{\"success\": true, \"username\": \"robert\"}','2025-08-21 11:30:29'),(25,10,'login_success','User \'alex\' logged in successfully','{\"success\": true, \"username\": \"alex\"}','2025-08-21 11:32:11'),(26,15,'login_success','User \'abi\' logged in successfully','{\"success\": true, \"username\": \"abi\"}','2025-08-21 11:33:47'),(27,4,'login_success','User \'robert\' logged in successfully','{\"success\": true, \"username\": \"robert\"}','2025-08-21 13:49:58'),(28,4,'record_sale','Sale recorded for product \'blankets\'','{\"sale_id\": 12, \"quantity\": 1, \"product_name\": \"blankets\", \"total_amount\": 700, \"selling_price\": 700}','2025-08-21 14:12:36'),(29,17,'login_success','User \'simon\' logged in successfully','{\"success\": true, \"username\": \"simon\"}','2025-08-21 14:17:46'),(30,4,'login_success','User \'robert\' logged in successfully','{\"success\": true, \"username\": \"robert\"}','2025-08-21 14:54:43'),(31,1,'system_startup','Sifa Varieties Inventory System started','{\"version\": \"1.0\", \"startup_time\": \"2024-01-01 00:00:00\"}','2025-08-21 18:50:10'),(32,1,'test','Simple test log',NULL,'2025-08-21 18:52:28'),(33,1,'test_action','Testing logging system functionality','{\"test\": true, \"timestamp\": \"2025-08-21 19:21:44\"}','2025-08-21 22:21:44'),(34,4,'login_success','User \'robert\' logged in successfully','{\"success\": true, \"username\": \"robert\"}','2025-08-21 22:25:59'),(35,4,'delete_product','Product \'3445\' deleted from inventory','{\"product_id\": 24, \"product_name\": \"3445\"}','2025-08-21 22:45:03'),(36,10,'login_success','User \'alex\' logged in successfully','{\"success\": true, \"username\": \"alex\"}','2025-08-21 22:58:21'),(37,10,'login_success','User \'alex\' logged in successfully','{\"success\": true, \"username\": \"alex\"}','2025-08-21 22:58:41'),(38,10,'login_success','User \'alex\' logged in successfully','{\"success\": true, \"username\": \"alex\"}','2025-08-21 22:58:42'),(39,4,'login_success','User \'robert\' logged in successfully','{\"success\": true, \"username\": \"robert\"}','2025-08-21 23:01:24'),(40,10,'login_success','User \'alex\' logged in successfully','{\"success\": true, \"username\": \"alex\"}','2025-08-21 23:02:58'),(41,4,'login_success','User \'robert\' logged in successfully','{\"success\": true, \"username\": \"robert\"}','2025-08-22 07:37:49'),(42,4,'login_success','User \'robert\' logged in successfully','{\"success\": true, \"username\": \"robert\"}','2025-08-22 08:29:04'),(43,4,'login_success','User \'robert\' logged in successfully','{\"success\": true, \"username\": \"robert\"}','2025-08-22 09:46:13'),(44,10,'login_success','User \'alex\' logged in successfully','{\"success\": true, \"username\": \"alex\"}','2025-08-22 09:47:03'),(45,4,'login_success','User \'robert\' logged in successfully','{\"success\": true, \"username\": \"robert\"}','2025-08-22 11:55:36'),(46,10,'login_success','User \'alex\' logged in successfully','{\"success\": true, \"username\": \"alex\"}','2025-08-22 11:57:11'),(47,4,'login_success','User \'robert\' logged in successfully','{\"success\": true, \"username\": \"robert\"}','2025-08-22 11:58:53'),(48,10,'login_success','User \'alex\' logged in successfully','{\"success\": true, \"username\": \"alex\"}','2025-08-22 12:15:48'),(49,4,'login_success','User \'robert\' logged in successfully','{\"success\": true, \"username\": \"robert\"}','2025-08-24 16:48:04'),(50,10,'login_success','User \'alex\' logged in successfully','{\"success\": true, \"username\": \"alex\"}','2025-08-24 16:50:28'),(51,10,'record_sale','Sale recorded for product \'paddlock\'','{\"sale_id\": 15, \"quantity\": 3, \"product_name\": \"paddlock\", \"total_amount\": 600, \"selling_price\": 200}','2025-08-25 10:46:25'),(52,4,'login_success','User \'robert\' logged in successfully','{\"success\": true, \"username\": \"robert\"}','2025-08-25 10:46:56'),(53,4,'add_product','Product \'456\' added to inventory','{\"price\": 600, \"quantity\": 4, \"product_id\": 25, \"product_name\": \"456\"}','2025-08-25 10:55:14'),(54,4,'delete_product','Product \'456\' deleted from inventory','{\"product_id\": 25, \"product_name\": \"456\"}','2025-08-25 10:55:27'),(55,4,'login_success','User \'robert\' logged in successfully','{\"success\": true, \"username\": \"robert\"}','2025-08-25 11:20:32'),(56,10,'login_success','User \'alex\' logged in successfully','{\"success\": true, \"username\": \"alex\"}','2025-08-25 11:29:50'),(57,4,'login_success','User \'robert\' logged in successfully','{\"success\": true, \"username\": \"robert\"}','2025-08-25 12:05:45'),(58,10,'login_success','User \'alex\' logged in successfully','{\"success\": true, \"username\": \"alex\"}','2025-08-25 12:29:20'),(59,4,'login_success','User \'robert\' logged in successfully','{\"success\": true, \"username\": \"robert\"}','2025-08-25 19:00:15'),(60,4,'login_success','User \'robert\' logged in successfully','{\"success\": true, \"username\": \"robert\"}','2025-08-26 10:47:06'),(61,10,'login_success','User \'alex\' logged in successfully','{\"success\": true, \"username\": \"alex\"}','2025-08-26 10:47:55'),(62,4,'login_success','User \'robert\' logged in successfully','{\"success\": true, \"username\": \"robert\"}','2025-08-26 11:00:42'),(63,4,'login_success','User \'robert\' logged in successfully','{\"success\": true, \"username\": \"robert\"}','2025-08-26 11:23:54'),(64,4,'record_purchase','Purchase recorded for product \'blueband\'','{\"price\": 500, \"quantity\": 5, \"purchase_id\": 10, \"product_name\": \"blueband\", \"total_amount\": 2500}','2025-08-26 11:29:24'),(65,4,'add_product','Product \'blueband\' added to inventory','{\"price\": 500, \"quantity\": 5, \"product_id\": 26, \"product_name\": \"blueband\"}','2025-08-26 11:29:24'),(66,10,'login_success','User \'alex\' logged in successfully','{\"success\": true, \"username\": \"alex\"}','2025-08-26 11:29:59'),(67,10,'update_product','Product \'blueband\' updated','{\"changes\": {\"price\": {\"new\": 600, \"old\": \"500.00\"}, \"description\": {\"new\": \"1kg\", \"old\": null}}, \"product_id\": 26, \"product_name\": \"blueband\"}','2025-08-26 11:31:49'),(68,10,'record_sale','Sale recorded for product \'blueband\'','{\"sale_id\": 16, \"quantity\": 3, \"product_name\": \"blueband\", \"total_amount\": 1764, \"selling_price\": 588}','2025-08-26 11:33:24'),(69,4,'login_success','User \'robert\' logged in successfully','{\"success\": true, \"username\": \"robert\"}','2025-08-26 11:35:23'),(70,4,'login_success','User \'robert\' logged in successfully','{\"success\": true, \"username\": \"robert\"}','2025-08-26 13:02:54'),(71,4,'login_success','User \'robert\' logged in successfully','{\"success\": true, \"username\": \"robert\"}','2025-08-27 17:32:43'),(72,4,'delete_product','Product \'blueband\' deleted from inventory','{\"product_id\": 26, \"product_name\": \"blueband\"}','2025-08-27 17:33:46'),(73,4,'login_success','User \'robert\' logged in successfully','{\"success\": true, \"username\": \"robert\"}','2025-08-27 17:36:39'),(74,4,'login_success','User \'robert\' logged in successfully','{\"success\": true, \"username\": \"robert\"}','2025-08-28 09:14:18'),(75,10,'login_success','User \'alex\' logged in successfully','{\"success\": true, \"username\": \"alex\"}','2025-08-28 11:50:01'),(76,4,'login_success','User \'robert\' logged in successfully','{\"success\": true, \"username\": \"robert\"}','2025-08-28 12:06:30'),(77,10,'login_success','User \'alex\' logged in successfully','{\"success\": true, \"username\": \"alex\"}','2025-08-28 12:18:56'),(78,10,'login_success','User \'alex\' logged in successfully','{\"success\": true, \"username\": \"alex\"}','2025-08-28 12:19:22'),(79,4,'login_success','User \'robert\' logged in successfully','{\"success\": true, \"username\": \"robert\"}','2025-08-28 21:29:10'),(80,4,'delete_product','Product \'paddlock\' deleted from inventory','{\"product_id\": 27, \"product_name\": \"paddlock\"}','2025-08-28 21:57:14'),(81,4,'record_purchase','Purchase recorded for product \'paddlock\'','{\"price\": 500, \"quantity\": 5, \"purchase_id\": 11, \"product_name\": \"paddlock\", \"total_amount\": 2500}','2025-08-28 22:13:48'),(82,4,'delete_product','Product \'paddlock\' deleted from inventory','{\"product_id\": 28, \"product_name\": \"paddlock\"}','2025-08-28 22:14:34'),(83,4,'record_sale','Sale recorded for product \'spring matress\'','{\"sale_id\": 17, \"quantity\": 4, \"product_name\": \"spring matress\", \"total_amount\": 18000, \"selling_price\": 4500}','2025-08-28 22:15:42'),(84,4,'login_success','User \'robert\' logged in successfully','{\"success\": true, \"username\": \"robert\"}','2025-08-29 12:02:18'),(85,18,'login_success','User \'mark\' logged in successfully','{\"success\": true, \"username\": \"mark\"}','2025-08-29 13:01:33'),(86,18,'update_product','Product \'bucket\' updated','{\"changes\": {\"quantity\": {\"new\": 15, \"old\": 18}, \"buying_price\": {\"new\": 160, \"old\": \"175.00\"}}, \"product_id\": 8, \"product_name\": \"bucket\"}','2025-08-29 13:02:52');
/*!40000 ALTER TABLE `activity_logs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cart`
--

DROP TABLE IF EXISTS `cart`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `cart` (
  `id` int NOT NULL AUTO_INCREMENT,
  `session_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `product_id` int NOT NULL,
  `quantity` int NOT NULL,
  `added_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_session_id` (`session_id`),
  KEY `idx_product_id` (`product_id`),
  CONSTRAINT `cart_ibfk_1` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cart`
--

LOCK TABLES `cart` WRITE;
/*!40000 ALTER TABLE `cart` DISABLE KEYS */;
INSERT INTO `cart` VALUES (1,'cart_6899a5b0e7ac79.12105269',15,1,'2025-08-11 08:12:24'),(2,'cart_6899be0bcdcc81.86123649',7,1,'2025-08-11 10:11:11'),(3,'cart_689b42e663b011.81622749',9,1,'2025-08-12 17:14:35'),(4,'cart_689ee041b86bf1.67080527',7,1,'2025-08-15 07:29:42'),(5,'cart_68a3683811b4d9.20116421',7,1,'2025-08-18 19:47:30'),(6,'cart_68a439810932b9.46170952',9,1,'2025-08-19 08:45:23'),(7,'cart_68a812a976ad01.17438315',9,1,'2025-08-22 06:48:44');
/*!40000 ALTER TABLE `cart` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `categories`
--

DROP TABLE IF EXISTS `categories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `categories` (
  `category_id` int NOT NULL AUTO_INCREMENT,
  `category_name` varchar(100) NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`category_id`),
  UNIQUE KEY `category_name` (`category_name`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `categories`
--

LOCK TABLES `categories` WRITE;
/*!40000 ALTER TABLE `categories` DISABLE KEYS */;
INSERT INTO `categories` VALUES (1,'bedding',NULL),(2,'plasticware',NULL),(3,'hardware',NULL),(4,'brushes',NULL),(5,'bags',NULL),(6,'shoes',NULL);
/*!40000 ALTER TABLE `categories` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `customers`
--

DROP TABLE IF EXISTS `customers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `customers` (
  `id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `username` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `phone` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `address` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `customers`
--

LOCK TABLES `customers` WRITE;
/*!40000 ALTER TABLE `customers` DISABLE KEYS */;
INSERT INTO `customers` VALUES (1,'denis muthoni','customer_1','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','denis2@gmail.com','072410347','bahati road','2025-08-11 08:11:26'),(4,'Dorcas wangari','dorcas','$2y$12$bJFrYGjHFRMlSikYUHaa8es8XfaZXeONFJI0nykKFLcnrVJh5VYsy','dorcas3@gmail.com','0798765432','nm road','2025-08-11 08:53:52'),(5,'Tracy chebet','tracy','$2y$12$R8.G/r2K.ITnTHOLQAVcROyoAjslcf0sS8pBuieywJHvQSa.xFmya','tracy5@gmail.com','0798990000','maasailodge road','2025-08-15 08:02:22');
/*!40000 ALTER TABLE `customers` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `order_items`
--

DROP TABLE IF EXISTS `order_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `order_items` (
  `id` int NOT NULL AUTO_INCREMENT,
  `order_id` int NOT NULL,
  `product_id` int NOT NULL,
  `quantity` int NOT NULL,
  `unit_price` decimal(10,2) NOT NULL,
  `total_price` decimal(10,2) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_order_id` (`order_id`),
  KEY `idx_product_id` (`product_id`),
  CONSTRAINT `order_items_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  CONSTRAINT `order_items_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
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
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `orders` (
  `id` int NOT NULL AUTO_INCREMENT,
  `customer_id` int NOT NULL,
  `order_number` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `total_amount` decimal(10,2) NOT NULL,
  `status` enum('pending','confirmed','processing','shipped','delivered','cancelled') COLLATE utf8mb4_unicode_ci DEFAULT 'pending',
  `order_date` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `notes` text COLLATE utf8mb4_unicode_ci,
  `payment_method` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  PRIMARY KEY (`id`),
  UNIQUE KEY `order_number` (`order_number`),
  KEY `idx_customer_id` (`customer_id`),
  KEY `idx_status` (`status`),
  KEY `idx_order_date` (`order_date`),
  CONSTRAINT `orders_ibfk_1` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `orders`
--

LOCK TABLES `orders` WRITE;
/*!40000 ALTER TABLE `orders` DISABLE KEYS */;
/*!40000 ALTER TABLE `orders` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `products`
--

DROP TABLE IF EXISTS `products`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `products` (
  `id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `price` decimal(10,2) DEFAULT NULL,
  `buying_price` decimal(10,2) DEFAULT NULL,
  `quantity` int DEFAULT NULL,
  `size` varchar(50) DEFAULT NULL,
  `description` text,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `category_id` int DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `fk_category` (`category_id`),
  CONSTRAINT `fk_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`category_id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=29 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `products`
--

LOCK TABLES `products` WRITE;
/*!40000 ALTER TABLE `products` DISABLE KEYS */;
INSERT INTO `products` VALUES (4,'schoolbag',600.00,420.00,24,NULL,'kings collection brand medium sized','2025-06-30 12:18:49',5,'schoolbags.jpg'),(5,'matress',3900.00,2730.00,1,NULL,'42x6 medium density','2025-06-30 12:35:14',1,'mattress.jpg'),(6,'suitcase',1800.00,1260.00,10,NULL,'large in size','2025-06-30 12:57:16',5,'suitcase.jpeg'),(7,'bedsheets',350.00,245.00,19,NULL,'different colours','2025-06-30 15:42:41',1,'bedsheets.jpeg'),(8,'bucket',250.00,160.00,15,NULL,'20 litres,different colours','2025-06-30 15:44:28',2,'buckets.jpeg'),(9,'blankets',650.00,455.00,29,NULL,'medium size','2025-07-03 12:44:04',1,'blankets .jpeg'),(10,'handbag',500.00,350.00,14,NULL,'small','2025-07-03 12:56:07',5,'handbags.jpg'),(11,'paddlock',200.00,140.00,16,NULL,'medium size','2025-07-06 18:24:39',3,'Padlock .jpeg'),(12,'slippers',250.00,175.00,17,NULL,'red and blue colours','2025-07-16 11:15:39',6,'slippers.jpg'),(13,'spring matress',4000.00,3000.00,2,NULL,'42x6 medium density','2025-07-16 15:26:35',1,'springg mattress .jpeg'),(14,'duvet',2000.00,1400.00,10,NULL,'4x6 size','2025-07-16 15:39:24',1,'duvet.jpg'),(15,'basin',300.00,210.00,20,NULL,'large,different size','2025-07-18 06:34:38',2,'basin.jpeg'),(18,'handbrush',300.00,210.00,7,NULL,'wooden handle,standard size','2025-07-30 21:10:56',4,'68a440d6b50e5.jpeg'),(23,'mettalic box',1500.00,1200.00,6,NULL,'medium size','2025-08-21 13:56:40',3,'68a725981a286.png');
/*!40000 ALTER TABLE `products` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `purchases`
--

DROP TABLE IF EXISTS `purchases`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `purchases` (
  `id` int NOT NULL AUTO_INCREMENT,
  `purchase_date` date NOT NULL,
  `product_id` int NOT NULL,
  `quantity` int NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `supplier` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `total_amount` decimal(10,2) NOT NULL DEFAULT '0.00',
  `size` varchar(255) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `product_id` (`product_id`),
  CONSTRAINT `purchases_ibfk_1` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `purchases`
--

LOCK TABLES `purchases` WRITE;
/*!40000 ALTER TABLE `purchases` DISABLE KEYS */;
INSERT INTO `purchases` VALUES (1,'2025-07-06',11,16,150.00,'rose hardware','2025-07-06 18:25:51',2400.00,''),(2,'2025-07-16',10,5,500.00,'yuvi bags','2025-07-16 11:28:51',2500.00,''),(3,'2025-07-16',6,2,1800.00,'abdi collection','2025-07-16 15:33:31',3600.00,''),(4,'2025-07-24',14,5,2000.00,'abdi collection','2025-07-24 12:40:37',10000.00,''),(5,'2025-08-06',11,1,200.00,'rg hardware','2025-08-06 10:19:17',200.00,''),(8,'2025-08-21',13,4,3000.00,'kerugoya suppliers','2025-08-21 13:46:43',12000.00,''),(9,'2025-08-21',24,1,100.00,'rg hardware','2025-08-21 18:57:45',100.00,''),(10,'2025-08-26',26,5,500.00,'rg hardware','2025-08-26 08:29:24',2500.00,''),(11,'2025-08-28',28,5,500.00,'rg hardware','2025-08-28 19:13:48',2500.00,'medium');
/*!40000 ALTER TABLE `purchases` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `sales`
--

DROP TABLE IF EXISTS `sales`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sales` (
  `id` int NOT NULL AUTO_INCREMENT,
  `product_id` int DEFAULT NULL,
  `quantity_sold` int DEFAULT NULL,
  `selling_price` decimal(10,2) DEFAULT NULL,
  `sale_date` date DEFAULT NULL,
  `total_amount` decimal(10,2) NOT NULL DEFAULT '0.00',
  PRIMARY KEY (`id`),
  KEY `product_id` (`product_id`),
  CONSTRAINT `sales_ibfk_1` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=18 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `sales`
--

LOCK TABLES `sales` WRITE;
/*!40000 ALTER TABLE `sales` DISABLE KEYS */;
INSERT INTO `sales` VALUES (1,6,2,2000.00,'2025-07-06',4000.00),(2,11,1,250.00,'2025-07-16',250.00),(3,8,2,500.00,'2025-07-23',1000.00),(4,11,1,300.00,'2025-08-01',300.00),(6,7,1,350.00,'2025-08-05',350.00),(7,18,3,300.00,'2025-08-19',900.00),(8,10,1,500.00,'2025-08-19',500.00),(9,4,4,500.00,'2025-08-19',2000.00),(10,13,3,4500.00,'2025-08-19',13500.00),(11,12,3,300.00,'2025-08-19',900.00),(12,9,1,700.00,'2025-08-21',700.00),(13,23,4,1600.00,'2025-08-21',6400.00),(14,4,2,600.00,'2025-08-21',1200.00),(15,11,3,200.00,'2025-08-25',600.00),(16,26,3,588.00,'2025-08-26',1764.00),(17,13,4,4500.00,'2025-08-28',18000.00);
/*!40000 ALTER TABLE `sales` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `users` (
  `id` int NOT NULL AUTO_INCREMENT,
  `username` varchar(50) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role` enum('owner','employee') NOT NULL DEFAULT 'employee',
  `is_validated` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `email` varchar(100) NOT NULL,
  `first_name` varchar(100) NOT NULL DEFAULT 'Unknown',
  `last_name` varchar(100) NOT NULL DEFAULT 'Unknown',
  `phone_number` varchar(20) DEFAULT NULL,
  `gender` enum('male','female','other') NOT NULL DEFAULT 'other',
  `address` varchar(255) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`),
  UNIQUE KEY `email` (`email`),
  UNIQUE KEY `email_2` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=19 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (1,'admin','$2y$12$HIWUGbCig.CUzw.918tC2.mCZvYBqgaisEfM2KJZUBLzmpR6o/MI6','owner',0,'2025-06-30 17:02:27','admin@example.com','Unknown','Unknown',NULL,'other',''),(3,'adminn','$2y$12$kCIn5IoIUbItp1db.7IGh.7S75RLII0RFxpgNYFnHr52xQ1MTU0Lm','owner',0,'2025-07-04 07:27:39','adminn@example.com','Unknown','Unknown',NULL,'other',''),(4,'robert','$2y$12$o6WhjH6zPB0O1tu5VKzefu5L6CL2lwn5G5uvjKY92OVg2VOzQ/KX2','owner',0,'2025-07-06 12:15:11','robert@example.com','Unknown','Unknown',NULL,'other',''),(6,'grace','$2y$12$6zk2vAN/.HZM7VqyjAg7O.fxSV6UqspcImnBRO53wZBFkvPgTodGe','owner',0,'2025-07-14 13:38:15','grace333@gmail.com','Unknown','Unknown',NULL,'other',''),(10,'alex','$2y$12$35Rqb7sq.B/xwRZSZddeveLrqFEMa2FNTSAJ6AiYZhzf1Ge/7l.XC','employee',0,'2025-07-14 14:02:43','alex22@gmail.com','Unknown','Unknown',NULL,'other',''),(11,'cyn','$2y$12$ETRosmYCEdi8NfT5qq5PWejnVHKrsVGZwtaZ6UzNV4R3Qe8FiozAK','employee',0,'2025-07-23 17:31:55','cyn11@gmail.com','cynthia','wangeshi','0799094370','male',''),(12,'faith','$2y$12$q9fgZADY5sisTyAj0YQrO.pxgCQ/umFOMZRM3Ty6TM893GM.BbMtK','employee',0,'2025-08-05 12:18:11','faith2@gmail.com','faith','muthoni','0727814719','female',''),(15,'abi','$2y$12$5w4tzQ/VFkRa5H6x320oneyYlRRyMLPU4ng2sqEAWbPZG4tOFGD1C','employee',0,'2025-08-05 12:19:44','abigail9@gmail.com','abigail','njambi','0762049187','female',''),(16,'deno','$2y$12$4W0NEaTw.LfYN5IvHUpK1urzOL2X81OB3C8AQvFhsn4coKoz9a0P2','employee',0,'2025-08-19 10:13:05','denis3@gmail.com','denis','kk','0724103347','male','wendani road'),(17,'simon','$2y$12$cEem8Jt.Mdn71iRwW0TqGuv95DL.MUHn7n0/7U1yWRUHpTW3iQagq','employee',0,'2025-08-21 11:17:22','simon23@gmail.com','simon','wagura','0793344556','male','Ruiru 123'),(18,'mark','$2y$12$rvouEZMFbqUuQTj28CP2rO1GRSyjt30pEioT5uyFo7wAFFQzRvIDe','employee',0,'2025-08-29 10:01:16','mark2@gmail.com','mark','mwangi','073567898','male','bahati road');
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2025-09-15 11:21:34
