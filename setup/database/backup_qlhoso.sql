-- MySQL dump 10.13  Distrib 8.4.13, for Linux (x86_64)
--
-- Host: localhost    Database: qlhoso_nhaphoc_bangqr
-- ------------------------------------------------------
-- Server version	8.4.13

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!50503 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Table structure for table `applicants`
--

DROP TABLE IF EXISTS `applicants`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `applicants` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `applicant_code` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `full_name` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `phone` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `address` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` tinyint unsigned NOT NULL DEFAULT '1',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `applicant_code` (`applicant_code`),
  KEY `idx_applicants_name` (`full_name`),
  KEY `idx_applicants_phone` (`phone`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `applicants`
--

LOCK TABLES `applicants` WRITE;
/*!40000 ALTER TABLE `applicants` DISABLE KEYS */;
INSERT INTO `applicants`
(`id`, `applicant_code`, `full_name`, `phone`, `email`, `address`, `status`, `created_at`, `updated_at`)
VALUES
(1, 'PH20261126081346793', 'Nguyễn Nhơn Thu Uyên', '0932100358', 'thuuyenntdhtv@gmail.com', 'Bí mật', 1, '2026-11-26 15:13:46', '2026-11-26 15:14:46');
/*!40000 ALTER TABLE `applicants` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `attachments`
--

DROP TABLE IF EXISTS `attachments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `attachments` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `case_id` bigint unsigned DEFAULT NULL,
  `submission_id` bigint unsigned DEFAULT NULL,
  `attachment_type` enum('INITIAL','SUPPLEMENT','RESULT') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `original_name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `stored_name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `mime_type` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `size_bytes` bigint unsigned NOT NULL,
  `uploaded_by` int unsigned DEFAULT NULL,
  `uploader_type` enum('USER','APPLICANT','SYSTEM') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `uploaded_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `stored_name` (`stored_name`),
  KEY `fk_attachments_uploader` (`uploaded_by`),
  KEY `idx_attachments_case` (`case_id`),
  KEY `idx_attachments_submission` (`submission_id`),
  KEY `idx_attachments_uploaded_at` (`uploaded_at`),
  CONSTRAINT `fk_attachments_case` FOREIGN KEY (`case_id`) REFERENCES `cases` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_attachments_submission` FOREIGN KEY (`submission_id`) REFERENCES `case_supplement_submissions` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_attachments_uploader` FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `attachments`
--

LOCK TABLES `attachments` WRITE;
/*!40000 ALTER TABLE `attachments` DISABLE KEYS */;
/*!40000 ALTER TABLE `attachments` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `case_history`
--

DROP TABLE IF EXISTS `case_history`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `case_history` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `case_id` bigint unsigned NOT NULL,
  `action_type` enum('INTAKE','STATUS_CHANGE','ASSIGNMENT','DEPARTMENT_TRANSFER','SUPPLEMENT_REQUEST','SUPPLEMENT_RECEIVED','COMPLETE','RETURN_RESULT') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `from_status_id` int unsigned DEFAULT NULL,
  `to_status_id` int unsigned DEFAULT NULL,
  `from_department_id` int unsigned DEFAULT NULL,
  `to_department_id` int unsigned DEFAULT NULL,
  `from_assignee_id` int unsigned DEFAULT NULL,
  `to_assignee_id` int unsigned DEFAULT NULL,
  `actor_id` int unsigned DEFAULT NULL,
  `actor_type` enum('USER','APPLICANT','SYSTEM') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `action_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `note` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  PRIMARY KEY (`id`),
  KEY `fk_case_history_from_status` (`from_status_id`),
  KEY `fk_case_history_to_status` (`to_status_id`),
  KEY `fk_case_history_from_department` (`from_department_id`),
  KEY `fk_case_history_to_department` (`to_department_id`),
  KEY `fk_case_history_from_assignee` (`from_assignee_id`),
  KEY `fk_case_history_to_assignee` (`to_assignee_id`),
  KEY `idx_case_history_case_time` (`case_id`,`action_at`),
  KEY `idx_case_history_actor` (`actor_id`),
  CONSTRAINT `fk_case_history_actor` FOREIGN KEY (`actor_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_case_history_case` FOREIGN KEY (`case_id`) REFERENCES `cases` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_case_history_from_assignee` FOREIGN KEY (`from_assignee_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_case_history_from_department` FOREIGN KEY (`from_department_id`) REFERENCES `departments` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_case_history_from_status` FOREIGN KEY (`from_status_id`) REFERENCES `case_statuses` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_case_history_to_assignee` FOREIGN KEY (`to_assignee_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_case_history_to_department` FOREIGN KEY (`to_department_id`) REFERENCES `departments` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_case_history_to_status` FOREIGN KEY (`to_status_id`) REFERENCES `case_statuses` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `case_history`
--

LOCK TABLES `case_history` WRITE;
/*!40000 ALTER TABLE `case_history` DISABLE KEYS */;
INSERT INTO `case_history` VALUES (1,1,'INTAKE',NULL,1,NULL,1,NULL,1,1,'USER','2026-11-26 08:51:58','Tiếp nhận hồ sơ đăng ký nhập học.'),(2,1,'DEPARTMENT_TRANSFER',NULL,NULL,1,4,1,NULL,1,'USER','2026-11-26 16:10:17','Chuyển hồ sơ sang phòng ban khác'),(3,1,'STATUS_CHANGE',1,2,NULL,NULL,NULL,NULL,1,'USER','2026-11-26 16:10:31','Cập nhật trạng thái hồ sơ'),(4,1,'DEPARTMENT_TRANSFER',NULL,NULL,4,1,NULL,NULL,1,'USER','2026-11-26 16:21:57','Chuyển hồ sơ sang phòng ban khác'),(5,1,'ASSIGNMENT',NULL,NULL,NULL,NULL,NULL,3,1,'USER','2026-11-26 16:22:02','Phân công nhân viên xử lý hồ sơ'),(6,1,'SUPPLEMENT_REQUEST',2,3,NULL,NULL,NULL,NULL,1,'USER','2026-11-26 16:39:45','Bổ sung bệnh\r\nBị huyên suyễn'),(7,1,'ASSIGNMENT',NULL,NULL,NULL,NULL,3,3,1,'USER','2026-12-02 09:37:17','Phân công nhân viên xử lý hồ sơ'),(8,1,'ASSIGNMENT',NULL,NULL,NULL,NULL,3,3,1,'USER','2026-12-02 09:37:27','Phân công nhân viên xử lý hồ sơ'),(9,1,'DEPARTMENT_TRANSFER',NULL,NULL,1,3,3,NULL,1,'USER','2026-12-02 09:48:13','tôi thích'),(10,1,'STATUS_CHANGE',3,2,NULL,NULL,NULL,NULL,1,'USER','2026-12-02 09:48:41','Cập nhật trạng thái hồ sơ'),(11,1,'ASSIGNMENT',NULL,NULL,NULL,NULL,NULL,4,1,'USER','2026-12-02 09:51:12','Phân công nhân viên xử lý hồ sơ'),(12,1,'COMPLETE',2,4,NULL,NULL,NULL,NULL,1,'USER','2026-12-02 10:21:13','Cập nhật trạng thái hồ sơ'),(13,1,'RETURN_RESULT',4,5,NULL,NULL,NULL,NULL,1,'USER','2026-12-02 10:22:36','Cập nhật trạng thái hồ sơ'),(14,1,'ASSIGNMENT',NULL,NULL,NULL,NULL,4,4,1,'USER','2026-12-02 10:24:28','Phân công nhân viên xử lý hồ sơ');
/*!40000 ALTER TABLE `case_history` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `case_statuses`
--

DROP TABLE IF EXISTS `case_statuses`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `case_statuses` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_final` tinyint unsigned NOT NULL DEFAULT '0',
  `is_public` tinyint unsigned NOT NULL DEFAULT '1',
  `sort_order` int NOT NULL DEFAULT '0',
  `status` tinyint unsigned NOT NULL DEFAULT '1',
  PRIMARY KEY (`id`),
  UNIQUE KEY `code` (`code`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `case_statuses`
--

LOCK TABLES `case_statuses` WRITE;
/*!40000 ALTER TABLE `case_statuses` DISABLE KEYS */;
INSERT INTO `case_statuses` VALUES (1,'NEW','Mới tiếp nhận','Hồ sơ vừa được tiếp nhận',0,1,1,1),(2,'PROCESSING','Đang xử lý','Hồ sơ đang được xử lý',0,1,2,1),(3,'SUPPLEMENT_REQUIRED','Yêu cầu bổ sung','Hồ sơ cần được bổ sung thông tin hoặc tài liệu',0,1,3,1),(4,'COMPLETED','Đã hoàn thành','Hồ sơ đã hoàn tất xử lý nhưng chưa xác nhận trả kết quả',0,1,4,1),(5,'RESULT_RETURNED','Đã trả kết quả','Kết quả đã được trả cho người nộp',1,1,5,1);
/*!40000 ALTER TABLE `case_statuses` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `case_supplement_submissions`
--

DROP TABLE IF EXISTS `case_supplement_submissions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `case_supplement_submissions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `supplement_id` int unsigned NOT NULL,
  `submitted_by` int unsigned DEFAULT NULL,
  `submitter_type` enum('USER','APPLICANT') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `submitted_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `submit_note` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  PRIMARY KEY (`id`),
  KEY `idx_submissions_supplement_time` (`supplement_id`,`submitted_at`),
  KEY `idx_submissions_user` (`submitted_by`),
  CONSTRAINT `fk_submissions_supplement` FOREIGN KEY (`supplement_id`) REFERENCES `case_supplements` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_submissions_user` FOREIGN KEY (`submitted_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `case_supplement_submissions`
--

LOCK TABLES `case_supplement_submissions` WRITE;
/*!40000 ALTER TABLE `case_supplement_submissions` DISABLE KEYS */;
/*!40000 ALTER TABLE `case_supplement_submissions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `case_supplements`
--

DROP TABLE IF EXISTS `case_supplements`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `case_supplements` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `case_id` bigint unsigned NOT NULL,
  `requested_by` int unsigned NOT NULL,
  `requested_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `request_note` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` enum('PENDING','SUBMITTED','ACCEPTED','CLOSED') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'PENDING',
  PRIMARY KEY (`id`),
  KEY `fk_case_supplements_requester` (`requested_by`),
  KEY `idx_case_supplements_case` (`case_id`),
  KEY `idx_case_supplements_status` (`status`),
  CONSTRAINT `fk_case_supplements_case` FOREIGN KEY (`case_id`) REFERENCES `cases` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_case_supplements_requester` FOREIGN KEY (`requested_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `case_supplements`
--

LOCK TABLES `case_supplements` WRITE;
/*!40000 ALTER TABLE `case_supplements` DISABLE KEYS */;
INSERT INTO `case_supplements` VALUES (1,1,1,'2026-11-26 16:39:45','Bổ sung bệnh\r\nBị huyên suyễn','PENDING');
/*!40000 ALTER TABLE `case_supplements` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `case_types`
--

DROP TABLE IF EXISTS `case_types`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `case_types` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `expected_days` int unsigned NOT NULL,
  `status` tinyint unsigned NOT NULL DEFAULT '1',
  PRIMARY KEY (`id`),
  UNIQUE KEY `code` (`code`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `case_types`
--

LOCK TABLES `case_types` WRITE;
/*!40000 ALTER TABLE `case_types` DISABLE KEYS */;
INSERT INTO `case_types` VALUES (1,'HS_NHAP_HOC','Hồ sơ đăng ký nhập học','Hồ sơ đăng ký nhập học của trẻ tại trường mầm non',1,1),(2,'HS001','Hồ sơ đăng ký nhập học','Đăng ký học bán trú, ngày 3 bữa.',1,0),(3,'HS_BOSUNG','Hồ sơ bổ sung','Bổ sung lý lịch của trẻ',2,1);
/*!40000 ALTER TABLE `case_types` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cases`
--

DROP TABLE IF EXISTS `cases`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `cases` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `case_code` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `tracking_token` char(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `student_id` int unsigned NOT NULL,
  `case_type_id` int unsigned NOT NULL,
  `content` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `received_at` datetime NOT NULL,
  `due_date` datetime NOT NULL,
  `status_id` int unsigned NOT NULL,
  `current_department_id` int unsigned NOT NULL,
  `current_assignee_id` int unsigned DEFAULT NULL,
  `result_note` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `completed_at` datetime DEFAULT NULL,
  `returned_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `case_code` (`case_code`),
  UNIQUE KEY `tracking_token` (`tracking_token`),
  KEY `idx_cases_type` (`case_type_id`),
  KEY `idx_cases_status` (`status_id`),
  KEY `idx_cases_department` (`current_department_id`),
  KEY `idx_cases_assignee` (`current_assignee_id`),
  KEY `idx_cases_due_date` (`due_date`),
  KEY `idx_cases_received_at` (`received_at`),
  KEY `idx_cases_student` (`student_id`),
  CONSTRAINT `fk_cases_assignee` FOREIGN KEY (`current_assignee_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_cases_department` FOREIGN KEY (`current_department_id`) REFERENCES `departments` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_cases_status` FOREIGN KEY (`status_id`) REFERENCES `case_statuses` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_cases_student` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_cases_type` FOREIGN KEY (`case_type_id`) REFERENCES `case_types` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cases`
--

LOCK TABLES `cases` WRITE;
/*!40000 ALTER TABLE `cases` DISABLE KEYS */;
INSERT INTO `cases` VALUES (1,'HS202611260851587405','7adc943ef5d7c41a7b5317d1d790c187702d40911d22264e571ead884388c732',1,1,'Đăng ký cho trẻ tham gia lớp mầm','2026-11-26 08:51:58','2026-11-27 08:51:58',5,3,4,NULL,'2026-12-02 10:21:13','2026-12-02 10:22:36','2026-11-26 15:51:58','2026-12-02 10:22:36');
/*!40000 ALTER TABLE `cases` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `departments`
--

DROP TABLE IF EXISTS `departments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `departments` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `code` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` tinyint unsigned NOT NULL DEFAULT '1',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `code` (`code`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `departments`
--

LOCK TABLES `departments` WRITE;
/*!40000 ALTER TABLE `departments` DISABLE KEYS */;
INSERT INTO `departments` VALUES (1,'Phòng Tuyển sinh','P_TUYEN_SINH','Tiếp nhận và kiểm tra hồ sơ đăng ký nhập học của trẻ',1,'2026-11-26 09:53:11'),(2,'Phòng Hành chính','P_HANH_CHINH','Quản lý thông tin hành chính và giấy tờ hồ sơ',0,'2026-11-26 09:53:11'),(3,'Phòng Điều hành','P_DIEU_HANH','Theo dõi tiến độ và điều phối xử lý hồ sơ',1,'2026-11-26 09:53:11'),(4,'Phòng hành chính','P_HC','Quản lý hồ sơ, chạy deadline',1,'2026-11-26 10:01:58');
/*!40000 ALTER TABLE `departments` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `password_resets`
--

DROP TABLE IF EXISTS `password_resets`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `password_resets` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int unsigned NOT NULL,
  `token_hash` char(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `expires_at` datetime NOT NULL,
  `used_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `token_hash` (`token_hash`),
  KEY `fk_password_resets_user` (`user_id`),
  CONSTRAINT `fk_password_resets_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `password_resets`
--

LOCK TABLES `password_resets` WRITE;
/*!40000 ALTER TABLE `password_resets` DISABLE KEYS */;
/*!40000 ALTER TABLE `password_resets` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `roles`
--

DROP TABLE IF EXISTS `roles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `roles` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` tinyint unsigned NOT NULL DEFAULT '1',
  PRIMARY KEY (`id`),
  UNIQUE KEY `code` (`code`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `roles`
--

LOCK TABLES `roles` WRITE;
/*!40000 ALTER TABLE `roles` DISABLE KEYS */;
INSERT INTO `roles` VALUES (1,'admin','Quản trị hệ thống','Quản lý toàn bộ hệ thống',1),(2,'manager','Người quản lý','Theo dõi và quản lý hoạt động xử lý hồ sơ',1),(3,'intake_staff','Nhân viên tiếp nhận','Tiếp nhận và lập hồ sơ',1),(4,'processing_staff','Nhân viên xử lý','Phân công và xử lý hồ sơ',1);
/*!40000 ALTER TABLE `roles` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `students`
--

DROP TABLE IF EXISTS `students`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `students` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `applicant_id` int unsigned NOT NULL,
  `full_name` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `date_of_birth` date NOT NULL,
  `gender` enum('Nam','Nữ') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `place_of_birth` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `nationality` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT 'Việt Nam',
  `health_status` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `permanent_address` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `current_address` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `hometown` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_students_applicant` (`applicant_id`),
  CONSTRAINT `fk_students_applicant` FOREIGN KEY (`applicant_id`) REFERENCES `applicants` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `students`
--

LOCK TABLES `students` WRITE;
/*!40000 ALTER TABLE `students` DISABLE KEYS */;
INSERT INTO `students` VALUES (1,1,'Trần Nguyễn Bảo Hân','2023-08-30','Nữ','Trà Vinh','Việt Nam','Tốt','Trà Vinh','Trà Vinh','Bình Định','2026-11-26 15:29:35','2026-11-26 15:29:35');
/*!40000 ALTER TABLE `students` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `users` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `username` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `password_hash` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `full_name` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `role_id` int unsigned NOT NULL,
  `department_id` int unsigned DEFAULT NULL,
  `status` tinyint unsigned NOT NULL DEFAULT '1',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`),
  UNIQUE KEY `email` (`email`),
  KEY `idx_users_role` (`role_id`),
  KEY `idx_users_department` (`department_id`),
  CONSTRAINT `fk_users_department` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_users_role` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (1,'Thảo My',NULL,'$2y$12$EpnTxWf7zONvbVN6YKqfIeYRpeSlAMHWvY4FF.SKxK3ReRaGxeRNO','Thảo My',1,NULL,1,'2026-11-25 09:39:40','2026-11-25 09:39:40'),(2,'Nhân viên 01','tmy7854@gmail.com','$2y$12$Pz9HKlF1nKQzqR4zOLOw6us7wILHFlqMq3fx/4e2Ii.Ge1sICdxq6','Trần Nguyễn Thảo My',3,NULL,1,'2026-11-25 10:37:27','2026-11-25 16:06:10'),(3,'Nhân viên 02','nhuhaotv@gmail.com','$2y$12$5MAcGwuvWbvlnTbJDWUCPe1knEtZCIbcQ/Wck7IL8u5D5dMfwv6xO','Trần Như Hảo',4,1,1,'2026-11-26 16:20:50','2026-11-26 16:21:09'),(4,'Nhân viên 03','nguyenthutv3@gmail.com','$2y$12$XS50fsmwAHbEXPdWPuki3udks66wg1MQrQcPFdTr6uMFJHk8KZ55W','Nguyễn Minh Thư',3,3,1,'2026-12-02 09:50:32','2026-12-02 09:50:32');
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

-- Dump completed on 2026-12-02 13:25:36
