CREATE DATABASE IF NOT EXISTS `lemongrass_ims` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `lemongrass_ims`;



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
DROP TABLE IF EXISTS `branches`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `branches` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `branches_name_unique` (`name`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `branches` WRITE;
/*!40000 ALTER TABLE `branches` DISABLE KEYS */;
INSERT INTO `branches` VALUES (1,'Agdao','2026-12-16 08:48:55','2026-12-16 08:48:55');
INSERT INTO `branches` VALUES (2,'Matina','2026-12-16 08:48:55','2026-12-16 08:48:55');
INSERT INTO `branches` VALUES (3,'Quirino','2026-12-16 08:48:55','2026-12-16 08:48:55');
/*!40000 ALTER TABLE `branches` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `cache`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `cache` (
  `key` varchar(255) NOT NULL,
  `value` mediumtext NOT NULL,
  `expiration` int(11) NOT NULL,
  PRIMARY KEY (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `cache` WRITE;
/*!40000 ALTER TABLE `cache` DISABLE KEYS */;
/*!40000 ALTER TABLE `cache` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `cache_locks`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `cache_locks` (
  `key` varchar(255) NOT NULL,
  `owner` varchar(255) NOT NULL,
  `expiration` int(11) NOT NULL,
  PRIMARY KEY (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `cache_locks` WRITE;
/*!40000 ALTER TABLE `cache_locks` DISABLE KEYS */;
/*!40000 ALTER TABLE `cache_locks` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `categories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `categories` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `categories_name_unique` (`name`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `categories` WRITE;
/*!40000 ALTER TABLE `categories` DISABLE KEYS */;
INSERT INTO `categories` VALUES (1,'Meat','2026-12-16 08:48:55','2026-12-16 08:48:55');
INSERT INTO `categories` VALUES (2,'Seafood','2026-12-16 08:48:55','2026-12-16 08:48:55');
INSERT INTO `categories` VALUES (3,'Beverages','2026-12-16 08:48:55','2026-12-16 08:48:55');
INSERT INTO `categories` VALUES (4,'Dry Goods','2026-12-16 08:48:56','2026-12-16 08:48:56');
INSERT INTO `categories` VALUES (5,'Poultry','2026-12-16 08:48:56','2026-12-16 08:48:56');
INSERT INTO `categories` VALUES (6,'Condiments','2026-12-16 08:48:56','2026-12-16 08:48:56');
INSERT INTO `categories` VALUES (7,'Produce','2026-12-16 08:48:56','2026-12-16 08:48:56');
/*!40000 ALTER TABLE `categories` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `email_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `email_logs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `inventory_request_id` bigint(20) unsigned DEFAULT NULL,
  `event` varchar(255) NOT NULL,
  `to_email` varchar(255) DEFAULT NULL,
  `subject` varchar(255) NOT NULL,
  `dedupe_key` varchar(255) NOT NULL,
  `status` varchar(255) NOT NULL DEFAULT 'pending',
  `attempts` smallint(5) unsigned NOT NULL DEFAULT 0,
  `last_error` text DEFAULT NULL,
  `sent_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `email_logs_dedupe_key_unique` (`dedupe_key`),
  KEY `email_logs_user_id_foreign` (`user_id`),
  KEY `email_logs_inventory_request_id_foreign` (`inventory_request_id`),
  KEY `email_logs_status_index` (`status`),
  CONSTRAINT `email_logs_inventory_request_id_foreign` FOREIGN KEY (`inventory_request_id`) REFERENCES `inventory_requests` (`id`) ON DELETE CASCADE,
  CONSTRAINT `email_logs_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `email_logs` WRITE;
/*!40000 ALTER TABLE `email_logs` DISABLE KEYS */;
/*!40000 ALTER TABLE `email_logs` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `failed_jobs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `failed_jobs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `uuid` varchar(255) NOT NULL,
  `connection` text NOT NULL,
  `queue` text NOT NULL,
  `payload` longtext NOT NULL,
  `exception` longtext NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `failed_jobs` WRITE;
/*!40000 ALTER TABLE `failed_jobs` DISABLE KEYS */;
/*!40000 ALTER TABLE `failed_jobs` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `inventory_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `inventory_items` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `category_id` bigint(20) unsigned NOT NULL,
  `branch_id` bigint(20) unsigned DEFAULT NULL,
  `location` varchar(100) DEFAULT NULL,
  `qty_on_hand` decimal(10,2) NOT NULL DEFAULT 0.00,
  `unit` varchar(20) NOT NULL,
  `unit_price` decimal(10,2) NOT NULL DEFAULT 0.00,
  `reorder_level` decimal(10,2) NOT NULL DEFAULT 0.00,
  `archived_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `inventory_items_category_id_foreign` (`category_id`),
  KEY `inventory_items_archived_at_index` (`archived_at`),
  KEY `inventory_items_branch_id_foreign` (`branch_id`),
  CONSTRAINT `inventory_items_branch_id_foreign` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`),
  CONSTRAINT `inventory_items_category_id_foreign` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `inventory_items` WRITE;
/*!40000 ALTER TABLE `inventory_items` DISABLE KEYS */;
INSERT INTO `inventory_items` VALUES (1,'Jasmine Rice',4,1,'Dry Storage - Shelf A',40.00,'kg',52.00,15.00,NULL,'2026-12-16 08:48:56','2026-12-16 08:48:56');
INSERT INTO `inventory_items` VALUES (2,'Chicken Breast',5,3,'Freezer 1',6.00,'kg',210.00,10.00,NULL,'2026-12-16 08:48:56','2026-12-16 08:48:56');
INSERT INTO `inventory_items` VALUES (3,'Pork',1,3,'Freezer 1',3.00,'kg',320.00,8.00,NULL,'2026-12-16 08:48:56','2026-12-16 08:48:56');
INSERT INTO `inventory_items` VALUES (4,'Cooking Oil',6,1,'Dry Storage - Shelf B',18.00,'L',95.00,8.00,NULL,'2026-12-16 08:48:56','2026-12-16 08:48:56');
INSERT INTO `inventory_items` VALUES (5,'Fresh Lemongrass',7,2,'Chiller 1',0.00,'kg',80.00,5.00,NULL,'2026-12-16 08:48:56','2026-12-16 08:48:56');
INSERT INTO `inventory_items` VALUES (6,'Fresh Tomatoes',7,3,'Chiller 1',4.00,'kg',90.00,6.00,NULL,'2026-12-16 08:48:56','2026-12-16 08:48:56');
INSERT INTO `inventory_items` VALUES (7,'Lettuce',7,2,'Chiller 1',2.00,'kg',180.00,5.00,NULL,'2026-12-16 08:48:56','2026-12-16 08:48:56');
INSERT INTO `inventory_items` VALUES (8,'Coconut Milk',6,1,'Dry Storage - Shelf B',22.00,'cans',48.00,10.00,NULL,'2026-12-16 08:48:56','2026-12-16 08:48:56');
/*!40000 ALTER TABLE `inventory_items` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `inventory_request_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `inventory_request_items` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `inventory_request_id` bigint(20) unsigned NOT NULL,
  `inventory_item_id` bigint(20) unsigned NOT NULL,
  `quantity_requested` decimal(10,2) NOT NULL,
  `quantity_approved` decimal(10,2) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `inventory_request_items_inventory_request_id_foreign` (`inventory_request_id`),
  KEY `inventory_request_items_inventory_item_id_foreign` (`inventory_item_id`),
  CONSTRAINT `inventory_request_items_inventory_item_id_foreign` FOREIGN KEY (`inventory_item_id`) REFERENCES `inventory_items` (`id`),
  CONSTRAINT `inventory_request_items_inventory_request_id_foreign` FOREIGN KEY (`inventory_request_id`) REFERENCES `inventory_requests` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `inventory_request_items` WRITE;
/*!40000 ALTER TABLE `inventory_request_items` DISABLE KEYS */;
INSERT INTO `inventory_request_items` VALUES (1,1,2,10.00,NULL,'2026-12-16 08:48:56','2026-12-16 08:48:56');
INSERT INTO `inventory_request_items` VALUES (2,1,3,8.00,NULL,'2026-12-16 08:48:56','2026-12-16 08:48:56');
INSERT INTO `inventory_request_items` VALUES (3,1,6,6.00,NULL,'2026-12-16 08:48:56','2026-12-16 08:48:56');
INSERT INTO `inventory_request_items` VALUES (4,2,1,25.00,25.00,'2026-12-16 08:48:56','2026-12-16 08:48:56');
INSERT INTO `inventory_request_items` VALUES (5,2,4,10.00,10.00,'2026-12-16 08:48:56','2026-12-16 08:48:56');
INSERT INTO `inventory_request_items` VALUES (6,3,7,6.00,NULL,'2026-12-16 08:48:56','2026-12-16 08:48:56');
INSERT INTO `inventory_request_items` VALUES (7,3,5,8.00,NULL,'2026-12-16 08:48:56','2026-12-16 08:48:56');
INSERT INTO `inventory_request_items` VALUES (8,4,8,30.00,NULL,'2026-12-16 08:48:56','2026-12-16 08:48:56');
INSERT INTO `inventory_request_items` VALUES (9,4,4,20.00,NULL,'2026-12-16 08:48:56','2026-12-16 08:48:56');
INSERT INTO `inventory_request_items` VALUES (10,5,2,15.00,15.00,'2026-12-16 08:48:56','2026-12-16 08:48:56');
INSERT INTO `inventory_request_items` VALUES (11,5,6,10.00,10.00,'2026-12-16 08:48:56','2026-12-16 08:48:56');
INSERT INTO `inventory_request_items` VALUES (12,5,3,12.00,12.00,'2026-12-16 08:48:56','2026-12-16 08:48:56');
/*!40000 ALTER TABLE `inventory_request_items` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `inventory_requests`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `inventory_requests` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `request_code` varchar(255) NOT NULL,
  `requested_by` bigint(20) unsigned NOT NULL,
  `status` varchar(255) NOT NULL DEFAULT 'pending',
  `total_items_count` int(10) unsigned NOT NULL DEFAULT 0,
  `total_qty` decimal(10,2) NOT NULL DEFAULT 0.00,
  `notes` text DEFAULT NULL,
  `rejection_reason` text DEFAULT NULL,
  `controller_remarks` text DEFAULT NULL,
  `reviewed_by` bigint(20) unsigned DEFAULT NULL,
  `reviewed_at` timestamp NULL DEFAULT NULL,
  `received_by` bigint(20) unsigned DEFAULT NULL,
  `received_at` timestamp NULL DEFAULT NULL,
  `resubmitted_from_id` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `inventory_requests_request_code_unique` (`request_code`),
  KEY `inventory_requests_requested_by_foreign` (`requested_by`),
  KEY `inventory_requests_reviewed_by_foreign` (`reviewed_by`),
  KEY `inventory_requests_resubmitted_from_id_index` (`resubmitted_from_id`),
  KEY `inventory_requests_received_by_foreign` (`received_by`),
  CONSTRAINT `inventory_requests_received_by_foreign` FOREIGN KEY (`received_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `inventory_requests_requested_by_foreign` FOREIGN KEY (`requested_by`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `inventory_requests_reviewed_by_foreign` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `inventory_requests` WRITE;
/*!40000 ALTER TABLE `inventory_requests` DISABLE KEYS */;
INSERT INTO `inventory_requests` VALUES (1,'IR-2026-001',1,'pending',3,24.00,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-09-10 01:00:00','2026-09-10 01:00:00');
INSERT INTO `inventory_requests` VALUES (2,'IR-2026-002',1,'received',2,35.00,NULL,NULL,NULL,3,'2026-09-10 04:00:00',2,'2026-09-11 01:00:00',NULL,'2026-09-10 01:00:00','2026-09-10 01:00:00');
INSERT INTO `inventory_requests` VALUES (3,'IR-2026-003',1,'pending',2,14.00,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-09-10 01:00:00','2026-09-10 01:00:00');
INSERT INTO `inventory_requests` VALUES (4,'IR-2026-004',1,'rejected',2,50.00,NULL,'Current stock is still above the reorder level.',NULL,3,'2026-09-10 04:00:00',NULL,NULL,NULL,'2026-09-10 01:00:00','2026-09-10 01:00:00');
INSERT INTO `inventory_requests` VALUES (5,'IR-2026-005',1,'approved',3,37.00,NULL,NULL,NULL,3,'2026-09-10 04:00:00',NULL,NULL,NULL,'2026-09-10 01:00:00','2026-09-10 01:00:00');
/*!40000 ALTER TABLE `inventory_requests` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `job_batches`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `job_batches` (
  `id` varchar(255) NOT NULL,
  `name` varchar(255) NOT NULL,
  `total_jobs` int(11) NOT NULL,
  `pending_jobs` int(11) NOT NULL,
  `failed_jobs` int(11) NOT NULL,
  `failed_job_ids` longtext NOT NULL,
  `options` mediumtext DEFAULT NULL,
  `cancelled_at` int(11) DEFAULT NULL,
  `created_at` int(11) NOT NULL,
  `finished_at` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `job_batches` WRITE;
/*!40000 ALTER TABLE `job_batches` DISABLE KEYS */;
/*!40000 ALTER TABLE `job_batches` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `jobs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `jobs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `queue` varchar(255) NOT NULL,
  `payload` longtext NOT NULL,
  `attempts` tinyint(3) unsigned NOT NULL,
  `reserved_at` int(10) unsigned DEFAULT NULL,
  `available_at` int(10) unsigned NOT NULL,
  `created_at` int(10) unsigned NOT NULL,
  PRIMARY KEY (`id`),
  KEY `jobs_queue_index` (`queue`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `jobs` WRITE;
/*!40000 ALTER TABLE `jobs` DISABLE KEYS */;
/*!40000 ALTER TABLE `jobs` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `migrations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `migrations` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) NOT NULL,
  `batch` int(11) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=20 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `migrations` WRITE;
/*!40000 ALTER TABLE `migrations` DISABLE KEYS */;
INSERT INTO `migrations` VALUES (1,'0001_01_01_000000_create_users_table',1);
INSERT INTO `migrations` VALUES (2,'0001_01_01_000001_create_cache_table',1);
INSERT INTO `migrations` VALUES (3,'0001_01_01_000002_create_jobs_table',1);
INSERT INTO `migrations` VALUES (4,'2026_01_01_000001_create_categories_table',1);
INSERT INTO `migrations` VALUES (5,'2026_01_01_000002_create_inventory_items_table',1);
INSERT INTO `migrations` VALUES (6,'2026_01_01_000003_create_inventory_requests_table',1);
INSERT INTO `migrations` VALUES (7,'2026_01_01_000004_create_stock_transactions_table',1);
INSERT INTO `migrations` VALUES (8,'2026_10_09_000001_add_email_to_users_table',1);
INSERT INTO `migrations` VALUES (9,'2026_10_09_000002_add_review_fields_to_inventory_requests_table',1);
INSERT INTO `migrations` VALUES (10,'2026_10_09_000003_create_request_status_logs_table',1);
INSERT INTO `migrations` VALUES (11,'2026_10_09_000004_create_user_notifications_table',1);
INSERT INTO `migrations` VALUES (12,'2026_10_09_000005_create_email_logs_table',1);
INSERT INTO `migrations` VALUES (13,'2026_12_15_000001_add_price_and_location_to_inventory',1);
INSERT INTO `migrations` VALUES (14,'2026_12_15_000002_add_approved_quantity_to_request_items',1);
INSERT INTO `migrations` VALUES (15,'2026_12_16_000001_add_archived_at_to_inventory_items',1);
INSERT INTO `migrations` VALUES (16,'2026_12_16_000002_create_suppliers_table',1);
INSERT INTO `migrations` VALUES (17,'2026_12_16_000003_create_branches_table',1);
INSERT INTO `migrations` VALUES (18,'2026_12_16_000004_add_more_categories',1);
INSERT INTO `migrations` VALUES (19,'2026_12_17_000001_add_delivery_to_inventory_requests',1);
/*!40000 ALTER TABLE `migrations` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `request_status_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `request_status_logs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `inventory_request_id` bigint(20) unsigned NOT NULL,
  `from_status` varchar(255) DEFAULT NULL,
  `to_status` varchar(255) NOT NULL,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `remarks` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `request_status_logs_user_id_foreign` (`user_id`),
  KEY `request_status_logs_inventory_request_id_created_at_index` (`inventory_request_id`,`created_at`),
  CONSTRAINT `request_status_logs_inventory_request_id_foreign` FOREIGN KEY (`inventory_request_id`) REFERENCES `inventory_requests` (`id`) ON DELETE CASCADE,
  CONSTRAINT `request_status_logs_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `request_status_logs` WRITE;
/*!40000 ALTER TABLE `request_status_logs` DISABLE KEYS */;
INSERT INTO `request_status_logs` VALUES (1,1,NULL,'pending',1,NULL,'2026-09-10 01:00:00');
INSERT INTO `request_status_logs` VALUES (2,2,NULL,'pending',1,NULL,'2026-09-10 01:00:00');
INSERT INTO `request_status_logs` VALUES (3,2,'pending','approved',3,NULL,'2026-09-10 04:00:00');
INSERT INTO `request_status_logs` VALUES (4,2,'approved','received',2,NULL,'2026-09-11 01:00:00');
INSERT INTO `request_status_logs` VALUES (5,3,NULL,'pending',1,NULL,'2026-09-10 01:00:00');
INSERT INTO `request_status_logs` VALUES (6,4,NULL,'pending',1,NULL,'2026-09-10 01:00:00');
INSERT INTO `request_status_logs` VALUES (7,4,'pending','rejected',3,'Current stock is still above the reorder level.','2026-09-10 04:00:00');
INSERT INTO `request_status_logs` VALUES (8,5,NULL,'pending',1,NULL,'2026-09-10 01:00:00');
INSERT INTO `request_status_logs` VALUES (9,5,'pending','approved',3,NULL,'2026-09-10 04:00:00');
/*!40000 ALTER TABLE `request_status_logs` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `sessions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `sessions` (
  `id` varchar(255) NOT NULL,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `payload` longtext NOT NULL,
  `last_activity` int(11) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `sessions_user_id_index` (`user_id`),
  KEY `sessions_last_activity_index` (`last_activity`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `sessions` WRITE;
/*!40000 ALTER TABLE `sessions` DISABLE KEYS */;
/*!40000 ALTER TABLE `sessions` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `stock_transactions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `stock_transactions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `inventory_item_id` bigint(20) unsigned NOT NULL,
  `user_id` bigint(20) unsigned NOT NULL,
  `supplier_id` bigint(20) unsigned DEFAULT NULL,
  `type` varchar(255) NOT NULL,
  `quantity` decimal(10,2) NOT NULL,
  `unit_price` decimal(10,2) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `stock_transactions_inventory_item_id_foreign` (`inventory_item_id`),
  KEY `stock_transactions_user_id_foreign` (`user_id`),
  KEY `stock_transactions_supplier_id_foreign` (`supplier_id`),
  CONSTRAINT `stock_transactions_inventory_item_id_foreign` FOREIGN KEY (`inventory_item_id`) REFERENCES `inventory_items` (`id`) ON DELETE CASCADE,
  CONSTRAINT `stock_transactions_supplier_id_foreign` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`id`) ON DELETE SET NULL,
  CONSTRAINT `stock_transactions_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `stock_transactions` WRITE;
/*!40000 ALTER TABLE `stock_transactions` DISABLE KEYS */;
INSERT INTO `stock_transactions` VALUES (1,1,2,NULL,'request_approval',25.00,52.00,'Received IR-2026-002','2026-11-24 02:30:00','2026-11-24 02:30:00');
INSERT INTO `stock_transactions` VALUES (2,4,2,NULL,'request_approval',10.00,95.00,'Received IR-2026-002','2026-11-24 02:30:00','2026-11-24 02:30:00');
INSERT INTO `stock_transactions` VALUES (3,8,2,1,'stock_in',12.00,48.00,'Supplier delivery','2026-12-11 02:30:00','2026-12-16 08:48:56');
INSERT INTO `stock_transactions` VALUES (4,2,2,NULL,'stock_out',4.00,210.00,'Lunch service','2026-12-13 02:30:00','2026-12-13 02:30:00');
INSERT INTO `stock_transactions` VALUES (5,6,2,NULL,'stock_out',2.00,90.00,'Salad bar','2026-12-14 02:30:00','2026-12-14 02:30:00');
INSERT INTO `stock_transactions` VALUES (6,7,2,NULL,'stock_out',3.00,180.00,'Spoilage','2026-12-15 02:30:00','2026-12-15 02:30:00');
/*!40000 ALTER TABLE `stock_transactions` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `suppliers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `suppliers` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `contact_person` varchar(255) DEFAULT NULL,
  `phone` varchar(30) DEFAULT NULL,
  `email` varchar(255) DEFAULT NULL,
  `address` varchar(255) DEFAULT NULL,
  `archived_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `suppliers_name_unique` (`name`),
  KEY `suppliers_archived_at_index` (`archived_at`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `suppliers` WRITE;
/*!40000 ALTER TABLE `suppliers` DISABLE KEYS */;
INSERT INTO `suppliers` VALUES (1,'Sample Dry Goods Supplier','Sample Contact','0900 000 0000',NULL,'Davao City',NULL,'2026-12-16 08:48:56','2026-12-16 08:48:56');
INSERT INTO `suppliers` VALUES (2,'Sample Meat Supplier','Sample Contact','0900 000 0000',NULL,'Davao City',NULL,'2026-12-16 08:48:56','2026-12-16 08:48:56');
INSERT INTO `suppliers` VALUES (3,'Sample Produce Supplier','Sample Contact','0900 000 0000',NULL,'Davao City',NULL,'2026-12-16 08:48:56','2026-12-16 08:48:56');
/*!40000 ALTER TABLE `suppliers` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `user_notifications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `user_notifications` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned NOT NULL,
  `inventory_request_id` bigint(20) unsigned DEFAULT NULL,
  `type` varchar(255) NOT NULL,
  `title` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `dedupe_key` varchar(255) NOT NULL,
  `read_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `user_notifications_dedupe_key_unique` (`dedupe_key`),
  KEY `user_notifications_inventory_request_id_foreign` (`inventory_request_id`),
  KEY `user_notifications_user_id_read_at_index` (`user_id`,`read_at`),
  CONSTRAINT `user_notifications_inventory_request_id_foreign` FOREIGN KEY (`inventory_request_id`) REFERENCES `inventory_requests` (`id`) ON DELETE CASCADE,
  CONSTRAINT `user_notifications_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `user_notifications` WRITE;
/*!40000 ALTER TABLE `user_notifications` DISABLE KEYS */;
/*!40000 ALTER TABLE `user_notifications` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `users` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `username` varchar(255) NOT NULL,
  `email` varchar(255) DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `role` varchar(255) NOT NULL DEFAULT 'staff',
  `remember_token` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_username_unique` (`username`),
  UNIQUE KEY `users_email_unique` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (1,'Erica','supervisor',NULL,'$2y$12$xNd8vkf1A58j.QL5GKMade2TtC2wMr.lu8n3yWWlgXljZGUliNhv6','supervisor',NULL,'2026-12-16 08:48:55','2026-12-16 08:48:55');
INSERT INTO `users` VALUES (2,'RJ','staff',NULL,'$2y$12$ZxxEW4D3HR7sA108G.xIvO1lwpOgtVnGkGWEDd.9C3bu32OTTarBy','staff',NULL,'2026-12-16 08:48:55','2026-12-16 08:48:55');
INSERT INTO `users` VALUES (3,'Grace','controller',NULL,'$2y$12$pW4ipulVdpeLgF5F3WjTyOoKn3.jfEMqeZ6xFjMtL74Xfvd3D3H96','controller',NULL,'2026-12-16 08:48:56','2026-12-16 08:48:56');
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

