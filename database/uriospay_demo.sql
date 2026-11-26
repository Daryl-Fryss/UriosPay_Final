-- MariaDB dump 10.19  Distrib 10.4.32-MariaDB, for Win64 (AMD64)
--
-- Host: localhost    Database: uriospay_demo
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
-- Current Database: `uriospay_demo`
--

CREATE DATABASE /*!32312 IF NOT EXISTS*/ `uriospay_demo` /*!40100 DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci */;

USE `uriospay_demo`;

--
-- Table structure for table `activity_logs`
--

DROP TABLE IF EXISTS `activity_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `activity_logs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `event_type` varchar(40) NOT NULL,
  `username_typed` varchar(255) DEFAULT NULL,
  `user_id` char(9) DEFAULT NULL,
  `ip_address` varchar(45) NOT NULL,
  `user_agent` varchar(255) DEFAULT NULL,
  `details` varchar(500) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_log_time` (`created_at`),
  KEY `idx_log_event_time` (`event_type`,`created_at`),
  KEY `idx_log_ip_event` (`ip_address`,`event_type`,`created_at`),
  KEY `idx_log_user_time` (`user_id`,`created_at`)
) ENGINE=InnoDB AUTO_INCREMENT=23 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `activity_logs`
--

LOCK TABLES `activity_logs` WRITE;
/*!40000 ALTER TABLE `activity_logs` DISABLE KEYS */;
INSERT INTO `activity_logs` VALUES (1,'REGISTERED','demoteacher1','9001-0002','203.0.113.10','Mozilla/5.0','Registration submitted','2026-11-03 08:00:00'),(2,'ACCOUNT_VERIFIED','demoteacher1','9001-0002','203.0.113.10','Mozilla/5.0','Registration OTP accepted','2026-11-03 08:05:00'),(3,'REGISTERED','demoteacher2','9001-0003','198.51.100.22','Mozilla/5.0','Registration submitted','2026-11-04 08:00:00'),(4,'ACCOUNT_VERIFIED','demoteacher2','9001-0003','198.51.100.22','Mozilla/5.0','Registration OTP accepted','2026-11-04 08:05:00'),(5,'LOGIN_SUCCESS','demoadmin','9001-0001','203.0.113.10','Mozilla/5.0','Password and e-mail OTP verified; session created','2026-11-20 07:00:00'),(6,'LOGIN_SUCCESS','demoteacher1','9001-0002','203.0.113.10','Mozilla/5.0','Password and e-mail OTP verified; session created','2026-11-20 08:00:00'),(7,'LOGIN_FAILED','demoteacher1','9001-0002','203.0.113.10','Mozilla/5.0','Invalid username or password','2026-11-20 09:00:00'),(8,'LOGIN_FAILED','demoteacher1','9001-0002','203.0.113.10','Mozilla/5.0','Invalid username or password','2026-11-20 09:00:10'),(9,'LOGIN_FAILED','demoteacher1','9001-0002','203.0.113.10','Mozilla/5.0','Invalid username or password','2026-11-20 09:00:20'),(10,'LOCKOUT_TIER_1','demoteacher1','9001-0002','203.0.113.10','Mozilla/5.0','Lockout tier 1 applied for 15 seconds','2026-11-20 09:00:20'),(11,'OTP_SENT','demoteacher1','9001-0002','203.0.113.10','Mozilla/5.0','Log-in OTP e-mailed','2026-11-20 08:00:00'),(12,'OTP_FAILED','demoteacher2','9001-0003','198.51.100.22','Mozilla/5.0','Wrong OTP entered (attempt 1 of 3)','2026-11-20 09:02:00'),(13,'IP_BLOCKED',NULL,NULL,'203.0.113.10','system','10 failures in 10 minutes','2026-11-20 09:05:00'),(14,'ALERT_EMAIL_SENT','demoteacher1','9001-0002','203.0.113.10','system','Lockout tier 1 alert emailed','2026-11-20 09:00:20'),(15,'RESET_REQUESTED','demoteacher2','9001-0003','198.51.100.22','Mozilla/5.0','Password reset requested','2026-11-17 10:00:00'),(16,'PASSWORD_CHANGED','demoteacher2','9001-0003','198.51.100.22','Mozilla/5.0','Password changed after reset','2026-11-17 10:10:00'),(17,'CAPTCHA_FAILED','demoteacher2',NULL,'198.51.100.22','Mozilla/5.0','CAPTCHA verification failed for log-in','2026-11-17 09:59:00'),(18,'CSRF_REJECTED','demoteacher1','9001-0002','203.0.113.10','Mozilla/5.0','Missing or invalid CSRF token','2026-11-18 11:00:00'),(19,'ADMIN_VIEWED_DASHBOARD','demoadmin','9001-0001','203.0.113.10','Mozilla/5.0','Administrator opened monitoring','2026-11-20 07:05:00'),(20,'ADMIN_ACCESS_DENIED','demoteacher1','9001-0002','203.0.113.10','Mozilla/5.0','Teacher attempted to open the admin dashboard','2026-11-19 12:00:00'),(21,'SALARY_CREDITED','demoteacher1','9001-0002','203.0.113.10','system','Salary credited for November 2026','2026-11-15 09:00:00'),(22,'WITHDRAWAL_REQUESTED','demoteacher1','9001-0002','203.0.113.10','Mozilla/5.0','Withdrawal UP-WDR-DEMO001 requested','2026-11-20 14:30:00');
/*!40000 ALTER TABLE `activity_logs` ENABLE KEYS */;
UNLOCK TABLES;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = cp850 */ ;
/*!50003 SET character_set_results = cp850 */ ;
/*!50003 SET collation_connection  = cp850_general_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'NO_ZERO_IN_DATE,NO_ZERO_DATE,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER trg_activity_logs_no_update
BEFORE UPDATE ON activity_logs
FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'activity_logs is append-only: UPDATE is not allowed';
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = cp850 */ ;
/*!50003 SET character_set_results = cp850 */ ;
/*!50003 SET collation_connection  = cp850_general_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'NO_ZERO_IN_DATE,NO_ZERO_DATE,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER trg_activity_logs_no_delete
BEFORE DELETE ON activity_logs
FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'activity_logs is append-only: DELETE is not allowed';
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;

--
-- Table structure for table `ip_blocks`
--

DROP TABLE IF EXISTS `ip_blocks`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ip_blocks` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `ip_address` varchar(45) NOT NULL,
  `failure_count` smallint(5) unsigned NOT NULL,
  `reason` varchar(255) DEFAULT NULL,
  `blocked_at` datetime NOT NULL DEFAULT current_timestamp(),
  `blocked_until` datetime NOT NULL,
  `released_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_ipblocks_active` (`ip_address`,`blocked_until`),
  KEY `idx_ipblocks_time` (`blocked_at`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `ip_blocks`
--

LOCK TABLES `ip_blocks` WRITE;
/*!40000 ALTER TABLE `ip_blocks` DISABLE KEYS */;
INSERT INTO `ip_blocks` VALUES (1,'203.0.113.10',10,'10 failures in 10 minutes','2026-11-20 09:05:00','2026-11-20 09:15:00',NULL),(2,'198.51.100.22',10,'10 failures in 10 minutes','2026-11-19 22:00:00','2026-11-19 22:10:00','2026-11-19 22:10:00');
/*!40000 ALTER TABLE `ip_blocks` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `linked_accounts`
--

DROP TABLE IF EXISTS `linked_accounts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `linked_accounts` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `id_number` char(9) NOT NULL,
  `provider` enum('gcash') NOT NULL DEFAULT 'gcash',
  `account_number_encrypted` varchar(255) NOT NULL,
  `account_number_last4` char(4) NOT NULL,
  `account_name` varchar(100) NOT NULL,
  `status` enum('active','unlinked') NOT NULL DEFAULT 'active',
  `linked_at` datetime NOT NULL DEFAULT current_timestamp(),
  `unlinked_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_linked_user_provider` (`id_number`,`provider`),
  CONSTRAINT `fk_linked_user` FOREIGN KEY (`id_number`) REFERENCES `users` (`id_number`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `linked_accounts`
--

LOCK TABLES `linked_accounts` WRITE;
/*!40000 ALTER TABLE `linked_accounts` DISABLE KEYS */;
INSERT INTO `linked_accounts` VALUES (1,'9001-0002','gcash','J+8OCkGuonhG4QTUioWK0Yy3KNly3GrSXnTA1YOgEqRZIK7nCAPE','4567','Maria Clara Santos','active','2026-11-16 08:00:00',NULL),(2,'9001-0003','gcash','VcIN3spP5VIhddsoPKovuKhFfzZpFbRtP/XYVz+FFIuRjl20bvCj','4568','Jose Rizal Mercado','unlinked','2026-11-10 08:00:00','2026-11-12 08:00:00');
/*!40000 ALTER TABLE `linked_accounts` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `login_attempts`
--

DROP TABLE IF EXISTS `login_attempts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `login_attempts` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `username_typed` varchar(255) NOT NULL,
  `user_id` char(9) DEFAULT NULL,
  `ip_address` varchar(45) NOT NULL,
  `user_agent` varchar(255) DEFAULT NULL,
  `successful` tinyint(1) NOT NULL DEFAULT 0,
  `failure_reason` varchar(40) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_attempt_ip_time` (`ip_address`,`successful`,`created_at`),
  KEY `idx_attempt_user_time` (`username_typed`,`created_at`),
  KEY `idx_attempt_time` (`created_at`)
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `login_attempts`
--

LOCK TABLES `login_attempts` WRITE;
/*!40000 ALTER TABLE `login_attempts` DISABLE KEYS */;
INSERT INTO `login_attempts` VALUES (1,'demoadmin','9001-0001','203.0.113.10','Mozilla/5.0 (Windows NT 10.0; Win64; x64)',1,NULL,'2026-11-20 07:00:00'),(2,'demoteacher1','9001-0002','203.0.113.10','Mozilla/5.0 (Windows NT 10.0; Win64; x64)',1,NULL,'2026-11-20 08:00:00'),(3,'demoteacher2','9001-0003','198.51.100.22','Mozilla/5.0 (Windows NT 10.0; Win64; x64)',1,NULL,'2026-11-20 08:10:00'),(4,'demoteacher1','9001-0002','203.0.113.10','Mozilla/5.0 (Windows NT 10.0; Win64; x64)',0,'bad_password','2026-11-20 09:00:00'),(5,'demoteacher1','9001-0002','203.0.113.10','Mozilla/5.0 (Windows NT 10.0; Win64; x64)',0,'bad_password','2026-11-20 09:00:10'),(6,'demoteacher1','9001-0002','203.0.113.10','Mozilla/5.0 (Windows NT 10.0; Win64; x64)',0,'bad_password','2026-11-20 09:00:20'),(7,'unknown.user',NULL,'203.0.113.10','curl/8.0',0,'bad_username','2026-11-20 09:01:00'),(8,'unknown.user',NULL,'203.0.113.10','curl/8.0',0,'bad_username','2026-11-20 09:01:10'),(9,'demoteacher2','9001-0003','198.51.100.22','Mozilla/5.0 (X11; Linux x86_64)',0,'bad_password','2026-11-20 09:02:00'),(10,'demoteacher2','9001-0003','198.51.100.22','Mozilla/5.0 (X11; Linux x86_64)',0,'bad_password','2026-11-20 09:02:10');
/*!40000 ALTER TABLE `login_attempts` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `login_lockouts`
--

DROP TABLE IF EXISTS `login_lockouts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `login_lockouts` (
  `username_key` varchar(64) NOT NULL,
  `consecutive_failures` smallint(5) unsigned NOT NULL DEFAULT 0,
  `locked_until` datetime DEFAULT NULL,
  `last_tier_alerted` tinyint(3) unsigned NOT NULL DEFAULT 0,
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`username_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `login_lockouts`
--

LOCK TABLES `login_lockouts` WRITE;
/*!40000 ALTER TABLE `login_lockouts` DISABLE KEYS */;
INSERT INTO `login_lockouts` VALUES ('demoteacher1',3,'2026-11-20 09:05:00',1,'2026-11-20 09:00:20'),('unknown.user',6,'2026-11-20 09:10:00',2,'2026-11-20 09:01:10');
/*!40000 ALTER TABLE `login_lockouts` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `notifications`
--

DROP TABLE IF EXISTS `notifications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `notifications` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `id_number` char(9) NOT NULL,
  `title` varchar(120) NOT NULL,
  `message` varchar(500) NOT NULL,
  `type` enum('transaction','security','system') NOT NULL DEFAULT 'system',
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `link` varchar(150) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_notification_user` (`id_number`,`is_read`,`created_at`),
  CONSTRAINT `fk_notification_user` FOREIGN KEY (`id_number`) REFERENCES `users` (`id_number`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `notifications`
--

LOCK TABLES `notifications` WRITE;
/*!40000 ALTER TABLE `notifications` DISABLE KEYS */;
INSERT INTO `notifications` VALUES (1,'9001-0002','Salary credited','Your salary of ₱28,000.00 for November 2026 was credited.','transaction',1,'salary.php','2026-11-15 09:00:00'),(2,'9001-0002','Transfer completed','A transfer of ₱500.00 to GCash 09171234567 was completed.','transaction',1,'history.php','2026-11-18 10:15:00'),(3,'9001-0002','Withdrawal request submitted','Your withdrawal of ₱2,500.00 is pending.','transaction',0,'history.php','2026-11-20 14:30:00'),(4,'9001-0002','Welcome to UriosPay','Your account is verified. You can now access your wallet.','system',1,'dashboard.php','2026-11-03 08:05:00'),(5,'9001-0002','Account questions updated','Your account questions were changed.','security',1,'settings.php','2026-11-19 09:00:00'),(6,'9001-0003','Salary credited','Your salary of ₱26,500.00 for November 2026 was credited.','transaction',1,'salary.php','2026-11-15 09:05:00'),(7,'9001-0003','Welcome to UriosPay','Your account is verified. You can now access your wallet.','system',1,'dashboard.php','2026-11-04 08:05:00');
/*!40000 ALTER TABLE `notifications` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `otp_codes`
--

DROP TABLE IF EXISTS `otp_codes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `otp_codes` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `id_number` char(9) NOT NULL,
  `purpose` enum('register','login','reset','change_email') NOT NULL,
  `code_hash` varchar(255) NOT NULL,
  `expires_at` datetime NOT NULL,
  `attempts` tinyint(3) unsigned NOT NULL DEFAULT 0,
  `status` enum('active','used','cancelled') NOT NULL DEFAULT 'active',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `used_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_otp_lookup` (`id_number`,`purpose`,`status`,`created_at`),
  KEY `idx_otp_created` (`created_at`),
  CONSTRAINT `fk_otp_user` FOREIGN KEY (`id_number`) REFERENCES `users` (`id_number`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `otp_codes`
--

LOCK TABLES `otp_codes` WRITE;
/*!40000 ALTER TABLE `otp_codes` DISABLE KEYS */;
INSERT INTO `otp_codes` VALUES (1,'9001-0002','register','$2y$10$7HR8Zb339E9Bi25J578ZHeqqUqZhN5ZvSIA4jZdTWMt.X4jDiAZ3C','2026-11-03 08:05:00',0,'used','2026-11-03 08:00:00','2026-11-03 08:05:00'),(2,'9001-0002','login','$2y$10$FjjqSZxfwwRb4MBGAN9Xru7UPnvubOCPfGuFhea0xZlRRYHBMeaaS','2026-11-15 09:00:00',0,'used','2026-11-15 08:55:00','2026-11-15 09:00:00'),(3,'9001-0003','login','$2y$10$oZOVWPWib8GA3fKTvHKbe.J9SNtuJlsGUHpW75MjKmmrVr5vJmBmy','2026-11-15 09:05:00',0,'used','2026-11-15 09:00:00','2026-11-15 09:05:00'),(4,'9001-0003','reset','$2y$10$ocbG50XWwNXrHMJjJubfz.orQ1UfTebU765gJPcHpkWWXrZHc3/UK','2026-11-17 10:05:00',3,'cancelled','2026-11-17 10:00:00',NULL),(5,'9001-0001','login','$2y$10$Csp4J.min9blO/MW1zvOu.znUZKI6GVIldpZPZQEy04rS.iKZjoSS','2026-11-20 07:05:00',0,'active','2026-11-20 07:00:00',NULL);
/*!40000 ALTER TABLE `otp_codes` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `password_history`
--

DROP TABLE IF EXISTS `password_history`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `password_history` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `id_number` char(9) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_history_user_time` (`id_number`,`created_at`),
  CONSTRAINT `fk_history_user` FOREIGN KEY (`id_number`) REFERENCES `users` (`id_number`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `password_history`
--

LOCK TABLES `password_history` WRITE;
/*!40000 ALTER TABLE `password_history` DISABLE KEYS */;
INSERT INTO `password_history` VALUES (1,'9001-0001','$2y$12$PWVg7RJptmhGBMf/Xi/tq.bJ/I4GFhDAFJXe5giq4T2ZUVlqxnEcm','2026-11-25 04:53:16'),(2,'9001-0001','$2y$12$lCAkh9.aZ0l8u04w.Ew9du8UKO9Z2H3n5TZ36ZAF3m1cO/8hiAtcy','2026-10-26 04:53:17'),(3,'9001-0001','$2y$12$ax2/HXGBqALUuLrTPuZ3COlRr1VZV8Xj8n6LwG7Os/lbhAEAwi/F.','2026-09-26 04:53:17'),(4,'9001-0002','$2y$12$TxMFAeW8GtPr3XWzpihXb.ml2/PnVdkq1y1oDACsDR7Wu01C//x7K','2026-11-25 04:53:17'),(5,'9001-0002','$2y$12$SZQsXIgRHRkAawG1ykrUzORO7qQ5HsY7hXF.7VdwBbvpQebAS79/S','2026-10-26 04:53:18'),(6,'9001-0002','$2y$12$J0RgOLQn3gjiViqf.KXAsOPj7vKif8ZrGDwoWIH1nnzIg.tS5WPQe','2026-09-26 04:53:18'),(7,'9001-0003','$2y$12$Pb87r0bDLkVrlIHbAulROeS0Jp7Qio5A1DCywWzcP0ESqJ41nKuEa','2026-11-25 04:53:18'),(8,'9001-0003','$2y$12$ok0fft4XtWy9BAX759CwuehOmBOC7ByiCyPhQCqKl5uQkqMgbIQae','2026-10-26 04:53:19'),(9,'9001-0003','$2y$12$SdUlnuRGhPGZey/WOnuu6.hyKM4STOwI39OgxwPuDMdywOEVln.j6','2026-09-26 04:53:19');
/*!40000 ALTER TABLE `password_history` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `salary_history`
--

DROP TABLE IF EXISTS `salary_history`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `salary_history` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `id_number` char(9) NOT NULL,
  `reference_no` varchar(30) NOT NULL,
  `period_start` date NOT NULL,
  `period_end` date NOT NULL,
  `amount` decimal(12,2) NOT NULL,
  `credited_at` datetime DEFAULT NULL,
  `status` enum('credited','pending') NOT NULL DEFAULT 'credited',
  `transaction_id` bigint(20) unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_salary_reference` (`reference_no`),
  KEY `idx_salary_user_time` (`id_number`,`credited_at`),
  KEY `fk_salary_transaction` (`transaction_id`),
  CONSTRAINT `fk_salary_transaction` FOREIGN KEY (`transaction_id`) REFERENCES `transactions` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_salary_user` FOREIGN KEY (`id_number`) REFERENCES `users` (`id_number`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `ck_salary_amount` CHECK (`amount` > 0)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `salary_history`
--

LOCK TABLES `salary_history` WRITE;
/*!40000 ALTER TABLE `salary_history` DISABLE KEYS */;
INSERT INTO `salary_history` VALUES (1,'9001-0002','UP-SAL-DEMO001','2026-11-01','2026-11-30',28000.00,'2026-11-15 09:00:00','credited',1,'2026-11-15 09:00:00'),(2,'9001-0003','UP-SAL-DEMO002','2026-11-01','2026-11-30',26500.00,'2026-11-15 09:05:00','credited',2,'2026-11-15 09:05:00');
/*!40000 ALTER TABLE `salary_history` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `security_answers`
--

DROP TABLE IF EXISTS `security_answers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `security_answers` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `id_number` char(9) NOT NULL,
  `question_id` tinyint(3) unsigned NOT NULL,
  `answer_hash` varchar(255) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_answer_user_question` (`id_number`,`question_id`),
  KEY `idx_answers_user` (`id_number`),
  KEY `fk_answers_question` (`question_id`),
  CONSTRAINT `fk_answers_question` FOREIGN KEY (`question_id`) REFERENCES `security_questions` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_answers_user` FOREIGN KEY (`id_number`) REFERENCES `users` (`id_number`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `ck_answers_question` CHECK (`question_id` between 1 and 8)
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `security_answers`
--

LOCK TABLES `security_answers` WRITE;
/*!40000 ALTER TABLE `security_answers` DISABLE KEYS */;
INSERT INTO `security_answers` VALUES (1,'9001-0001',2,'$2y$12$l4uL1/75q4n2zZrDMT2.FOuqxZ0R59NCO6X8CQXCPyGu0Knc8dS8O','2026-11-25 04:53:14'),(2,'9001-0002',2,'$2y$12$bJI2HTTc0MVf4kHLpizGVeZ7urBvZORctKi.Tt/BAphsmzaY8NI.i','2026-11-25 04:53:14'),(3,'9001-0003',2,'$2y$12$CGuPfePANezRbKY1AHatFeqETxVB8o19IxoUB9gVm0wl.N0fqaOeq','2026-11-25 04:53:14'),(4,'9001-0001',5,'$2y$12$7GAtWMcnJsCkUk9lo2z7DOrQH5fPhCkg0lEjJLA7V9z60T1GhyLB.','2026-11-25 04:53:15'),(5,'9001-0002',5,'$2y$12$FEvktzMGtVqpKB16R7KlK.ogiTWfqbtkjj1Qa0TtPhWx./cMxgNuy','2026-11-25 04:53:15'),(6,'9001-0003',5,'$2y$12$vOdDjSTPuU/BBxs.3pz34emo88SIeSDlWNMQecpI0dDRmww6hvY2W','2026-11-25 04:53:15'),(7,'9001-0001',7,'$2y$12$/tqjrcNkr1BEMFTlnjewn.BudBMrSX/KZ/GzGGTjOCGHSJKA1pj4q','2026-11-25 04:53:16'),(8,'9001-0002',7,'$2y$12$39S19ma5Za5bckxNoKemNu9NyWL2PDXh0XbLDDuQ5wuAj0YPQaElK','2026-11-25 04:53:16'),(9,'9001-0003',7,'$2y$12$0oUsNqjT823YjlXItU.VkeT3P5tUOhb/sXFaKv0CpRjUiXl2qS9XK','2026-11-25 04:53:16');
/*!40000 ALTER TABLE `security_answers` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `security_flags`
--

DROP TABLE IF EXISTS `security_flags`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `security_flags` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `pattern_code` tinyint(3) unsigned NOT NULL,
  `pattern_name` varchar(40) NOT NULL,
  `severity` enum('low','medium','high') NOT NULL DEFAULT 'medium',
  `target` varchar(255) NOT NULL,
  `details` varchar(500) DEFAULT NULL,
  `event_refs` varchar(255) DEFAULT NULL,
  `flag_date` date NOT NULL,
  `status` enum('open','reviewed','dismissed') NOT NULL DEFAULT 'open',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_flag_once_per_day` (`pattern_code`,`target`,`flag_date`),
  KEY `idx_flags_date` (`flag_date`),
  CONSTRAINT `ck_flags_pattern` CHECK (`pattern_code` between 1 and 4)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `security_flags`
--

LOCK TABLES `security_flags` WRITE;
/*!40000 ALTER TABLE `security_flags` DISABLE KEYS */;
INSERT INTO `security_flags` VALUES (1,1,'Repeated failures from one IP','high','203.0.113.10','10 failures in 10 minutes across accounts',NULL,'2026-11-20','open','2026-11-20 09:05:00'),(2,2,'One account from multiple IPs','medium','demoteacher1','Account seen from 2 IP addresses',NULL,'2026-11-20','reviewed','2026-11-20 09:10:00'),(3,3,'OTP guessing','medium','demoteacher2','5 OTP failures in 10 minutes',NULL,'2026-11-20','open','2026-11-20 09:15:00'),(4,4,'Off-hours sign-in','low','198.51.100.22','Successful sign-in between 12 AM and 5 AM',NULL,'2026-11-19','dismissed','2026-11-19 22:10:00');
/*!40000 ALTER TABLE `security_flags` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `security_questions`
--

DROP TABLE IF EXISTS `security_questions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `security_questions` (
  `id` tinyint(3) unsigned NOT NULL,
  `question_text` varchar(160) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_question_text` (`question_text`),
  CONSTRAINT `ck_question_id` CHECK (`id` between 1 and 8)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `security_questions`
--

LOCK TABLES `security_questions` WRITE;
/*!40000 ALTER TABLE `security_questions` DISABLE KEYS */;
INSERT INTO `security_questions` VALUES (1,'What was the name of your first pet?',1),(2,'Who was your best friend in high school?',1),(3,'Who was your favorite teacher in high school?',1),(4,'What is your mother├óÔé¼Ôäós maiden first name?',1),(5,'What street did you live on in Grade 7?',1),(6,'What was the first song you learned by heart?',1),(7,'What was the name of your high school?',1),(8,'What dish did you cook for the first time?',1);
/*!40000 ALTER TABLE `security_questions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `transactions`
--

DROP TABLE IF EXISTS `transactions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `transactions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `wallet_id` int(10) unsigned NOT NULL,
  `id_number` char(9) NOT NULL,
  `type` enum('salary','transfer','withdrawal','adjustment') NOT NULL,
  `direction` enum('credit','debit') NOT NULL,
  `amount` decimal(12,2) NOT NULL,
  `balance_after` decimal(12,2) NOT NULL,
  `reference_no` varchar(30) NOT NULL,
  `status` enum('completed','pending','failed','cancelled') NOT NULL DEFAULT 'completed',
  `description` varchar(255) NOT NULL,
  `recipient` varchar(120) DEFAULT NULL,
  `client_token` char(64) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_transaction_reference` (`reference_no`),
  UNIQUE KEY `uq_transaction_client_token` (`client_token`),
  KEY `idx_transaction_user_time` (`id_number`,`created_at`),
  KEY `idx_transaction_wallet` (`wallet_id`,`created_at`),
  CONSTRAINT `fk_transaction_user` FOREIGN KEY (`id_number`) REFERENCES `users` (`id_number`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_transaction_wallet` FOREIGN KEY (`wallet_id`) REFERENCES `wallet_accounts` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `ck_transaction_amount` CHECK (`amount` > 0)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `transactions`
--

LOCK TABLES `transactions` WRITE;
/*!40000 ALTER TABLE `transactions` DISABLE KEYS */;
INSERT INTO `transactions` VALUES (1,2,'9001-0002','salary','credit',28000.00,28000.00,'UP-SAL-DEMO001','completed','Salary credit for November 2026',NULL,NULL,'2026-11-15 09:00:00'),(2,3,'9001-0003','salary','credit',26500.00,26500.00,'UP-SAL-DEMO002','completed','Salary credit for November 2026',NULL,NULL,'2026-11-15 09:05:00'),(3,2,'9001-0002','transfer','debit',500.00,27500.00,'UP-TRF-DEMO001','completed','Transfer to GCash 09171234567','GCash 09171234567',NULL,'2026-11-18 10:15:00'),(4,3,'9001-0003','transfer','debit',1000.00,25500.00,'UP-TRF-DEMO002','completed','Transfer to GCash 09171234568','GCash 09171234568',NULL,'2026-11-18 10:20:00'),(5,2,'9001-0002','withdrawal','debit',2500.00,25000.00,'UP-WDR-DEMO001','pending','Withdrawal request to bank','BDO Savings 1234',NULL,'2026-11-20 14:30:00');
/*!40000 ALTER TABLE `transactions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `users` (
  `id_number` char(9) NOT NULL,
  `first_name` varchar(50) NOT NULL,
  `middle_name` varchar(50) DEFAULT NULL,
  `family_name` varchar(50) NOT NULL,
  `name_extension` varchar(50) DEFAULT NULL,
  `birthdate` date NOT NULL,
  `street` varchar(50) NOT NULL,
  `barangay` varchar(50) NOT NULL,
  `city` varchar(50) NOT NULL,
  `province` varchar(50) NOT NULL,
  `country` varchar(60) NOT NULL,
  `zip_code` char(4) NOT NULL,
  `email` varchar(100) NOT NULL,
  `username` varchar(20) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role` enum('teacher','staff','admin') NOT NULL DEFAULT 'teacher',
  `status` enum('pending','active','suspended') NOT NULL DEFAULT 'pending',
  `email_verified_at` datetime DEFAULT NULL,
  `privacy_consent_at` datetime NOT NULL,
  `notify_security_email` tinyint(1) NOT NULL DEFAULT 1,
  `notify_transaction_email` tinyint(1) NOT NULL DEFAULT 1,
  `session_timeout_seconds` int(10) unsigned DEFAULT NULL,
  `contact_number` char(11) NOT NULL,
  `employee_type` enum('teacher','faculty','non_teaching') NOT NULL,
  `date_hired` date NOT NULL,
  `job_position` varchar(50) NOT NULL,
  `monthly_salary_encrypted` varchar(255) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id_number`),
  UNIQUE KEY `uq_users_email` (`email`),
  UNIQUE KEY `uq_users_username` (`username`),
  KEY `idx_users_status` (`status`),
  CONSTRAINT `ck_users_id_format` CHECK (`id_number` regexp '^[0-9]{4}-[0-9]{4}$'),
  CONSTRAINT `ck_users_email_lc` CHECK (cast(`email` as char charset binary) = cast(lcase(`email`) as char charset binary)),
  CONSTRAINT `ck_users_zip` CHECK (`zip_code` regexp '^[0-9]{4}$'),
  CONSTRAINT `ck_users_contact` CHECK (`contact_number` regexp '^09[0-9]{9}$'),
  CONSTRAINT `ck_users_salary_enc` CHECK (char_length(`monthly_salary_encrypted`) >= 40)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES ('9001-0001','Demo',NULL,'Administrator',NULL,'1985-01-10','Admin Street','Poblacion','Magallanes','Agusan del Norte','Philippines','1234','daryl.pusa11+demo.admin@gmail.com','demoadmin','$2y$12$PWVg7RJptmhGBMf/Xi/tq.bJ/I4GFhDAFJXe5giq4T2ZUVlqxnEcm','admin','active','2026-11-25 04:53:13','2026-11-25 04:53:13',1,1,NULL,'09171234561','non_teaching','2015-06-01','Payroll Administrator','48tzQEkoD8SBsPkkv8Vt8bvFAN/jxhpo5Gco2LaSIH8=','2026-11-02 08:00:00','2026-11-02 08:00:00'),('9001-0002','Maria','Clara','Santos',NULL,'1992-03-15','Purok 2','Poblacion','Magallanes','Agusan del Norte','Philippines','1234','daryl.pusa11+demo.teacher1@gmail.com','demoteacher1','$2y$12$TxMFAeW8GtPr3XWzpihXb.ml2/PnVdkq1y1oDACsDR7Wu01C//x7K','teacher','active','2026-11-25 04:53:13','2026-11-25 04:53:13',1,1,NULL,'09171234562','teacher','2019-06-03','Grade 9 Adviser','CjqGBQAuCowmxv/Cd+zaSE4DLPzdx/ZdfjFak6apjSLUkJ+W','2026-11-03 08:00:00','2026-11-03 08:00:00'),('9001-0003','Jose','Rizal','Mercado',NULL,'1988-07-20','Purok 3','Poblacion','Magallanes','Agusan del Norte','Philippines','1234','daryl.pusa11+demo.teacher2@gmail.com','demoteacher2','$2y$12$Pb87r0bDLkVrlIHbAulROeS0Jp7Qio5A1DCywWzcP0ESqJ41nKuEa','teacher','active','2026-11-25 04:53:13','2026-11-25 04:53:13',1,1,NULL,'09171234563','teacher','2018-06-04','Grade 10 Adviser','DEnNgLUT6wU9YXZvbszf+qltkqkIylkknJQRY1XRPhkNxrjf','2026-11-04 08:00:00','2026-11-04 08:00:00');
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `wallet_accounts`
--

DROP TABLE IF EXISTS `wallet_accounts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `wallet_accounts` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `id_number` char(9) NOT NULL,
  `balance` decimal(12,2) NOT NULL DEFAULT 0.00,
  `currency` char(3) NOT NULL DEFAULT 'PHP',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_wallet_user` (`id_number`),
  CONSTRAINT `fk_wallet_user` FOREIGN KEY (`id_number`) REFERENCES `users` (`id_number`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `ck_wallet_non_negative` CHECK (`balance` >= 0)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `wallet_accounts`
--

LOCK TABLES `wallet_accounts` WRITE;
/*!40000 ALTER TABLE `wallet_accounts` DISABLE KEYS */;
INSERT INTO `wallet_accounts` VALUES (1,'9001-0001',0.00,'PHP','2026-11-05 04:53:19','2026-11-25 04:53:19'),(2,'9001-0002',25000.00,'PHP','2026-11-05 04:53:19','2026-11-25 04:53:19'),(3,'9001-0003',25500.00,'PHP','2026-11-05 04:53:19','2026-11-25 04:53:19');
/*!40000 ALTER TABLE `wallet_accounts` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `withdrawal_requests`
--

DROP TABLE IF EXISTS `withdrawal_requests`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `withdrawal_requests` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `id_number` char(9) NOT NULL,
  `reference_no` varchar(30) NOT NULL,
  `amount` decimal(12,2) NOT NULL,
  `method` enum('bank','cash_pickup') NOT NULL,
  `account_details_encrypted` varchar(255) NOT NULL,
  `status` enum('pending','approved','completed','rejected','cancelled') NOT NULL DEFAULT 'pending',
  `remarks` varchar(255) DEFAULT NULL,
  `requested_at` datetime NOT NULL DEFAULT current_timestamp(),
  `reviewed_at` datetime DEFAULT NULL,
  `reviewed_by` char(9) DEFAULT NULL,
  `transaction_id` bigint(20) unsigned DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_withdrawal_reference` (`reference_no`),
  KEY `idx_withdrawal_user_time` (`id_number`,`requested_at`),
  KEY `idx_withdrawal_status` (`status`),
  KEY `fk_withdrawal_transaction` (`transaction_id`),
  CONSTRAINT `fk_withdrawal_transaction` FOREIGN KEY (`transaction_id`) REFERENCES `transactions` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_withdrawal_user` FOREIGN KEY (`id_number`) REFERENCES `users` (`id_number`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `ck_withdrawal_amount` CHECK (`amount` > 0)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `withdrawal_requests`
--

LOCK TABLES `withdrawal_requests` WRITE;
/*!40000 ALTER TABLE `withdrawal_requests` DISABLE KEYS */;
INSERT INTO `withdrawal_requests` VALUES (1,'9001-0002','UP-WDR-DEMO001',2500.00,'bank','mfbyOP4aoiXw5oIpR3re5zd4eSvqb7sqfChFs+/yx/fRVJCOEt09VIqlOEg=','pending',NULL,'2026-11-20 14:30:00',NULL,NULL,5),(2,'9001-0003','UP-WDR-DEMO002',1500.00,'cash_pickup','RsLX2117I+Vvxr5vC4F39JAA0MD7Cxo8yVAomhkKCmPtG6B56o7bLv3IB0jA0qNTmTid9CPVCw==','rejected','Details incomplete','2026-11-17 11:00:00','2026-11-17 15:00:00','9001-0001',NULL);
/*!40000 ALTER TABLE `withdrawal_requests` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping routines for database 'uriospay_demo'
--
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-11-26 17:43:29
