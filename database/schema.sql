-- Schema Database: AI E-Service Terpadu Kedai Kopi kama.yk
-- Kompatibel dengan MySQL / MariaDB (XAMPP)
-- Charset: utf8mb4_unicode_ci

CREATE DATABASE IF NOT EXISTS `kama_yk_db`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `kama_yk_db`;

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- 1. Tabel Pengguna / Pengelola (PRD F-09, F-10)
DROP TABLE IF EXISTS `shift_notes`;
DROP TABLE IF EXISTS `qr_codes`;
DROP TABLE IF EXISTS `audit_logs`;
DROP TABLE IF EXISTS `approval_requests`;
DROP TABLE IF EXISTS `chat_history`;
DROP TABLE IF EXISTS `knowledge_base`;
DROP TABLE IF EXISTS `contents`;
DROP TABLE IF EXISTS `special_schedules`;
DROP TABLE IF EXISTS `operating_hours`;
DROP TABLE IF EXISTS `promotions`;
DROP TABLE IF EXISTS `product_versions`;
DROP TABLE IF EXISTS `products`;
DROP TABLE IF EXISTS `menu_categories`;
DROP TABLE IF EXISTS `store_settings`;
DROP TABLE IF EXISTS `users`;

CREATE TABLE `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(120) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `role` ENUM('owner', 'admin') NOT NULL DEFAULT 'admin',
  `job_title` VARCHAR(60) NOT NULL DEFAULT 'Admin / Barista',
  `avatar_initials` VARCHAR(4) NOT NULL DEFAULT 'KM',
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_email` (`email`),
  KEY `idx_users_role` (`role`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Tabel Profil & Pengaturan Kedai (PRD F-01, OQ-01, OQ-04, F-07 Guardrails)
CREATE TABLE `store_settings` (
  `id` TINYINT UNSIGNED NOT NULL DEFAULT 1,
  `store_name` VARCHAR(120) NOT NULL,
  `tagline` VARCHAR(180) NOT NULL,
  `established_year` VARCHAR(10) NOT NULL DEFAULT '2023',
  `description` TEXT NOT NULL,
  `address` TEXT NOT NULL,
  `map_url` TEXT NOT NULL,
  `coordinates` VARCHAR(60) DEFAULT NULL,
  `instagram_handle` VARCHAR(80) NOT NULL DEFAULT '@KedaiKopiKama.yk',
  `instagram_url` VARCHAR(255) NOT NULL DEFAULT 'https://instagram.com/KedaiKopiKama.yk',
  `whatsapp_official` VARCHAR(40) DEFAULT NULL,
  `is_whatsapp_confirmed` TINYINT(1) NOT NULL DEFAULT 0,
  `wifi_ssid` VARCHAR(80) NOT NULL DEFAULT 'kama_yk_guest',
  `wifi_password` VARCHAR(80) NOT NULL DEFAULT 'serambidanurejan',
  `manual_brew_highlight` VARCHAR(255) NOT NULL DEFAULT 'Gayo Wine & Flores Bajawa ready on slow-bar',
  `barista_on_duty` VARCHAR(150) NOT NULL DEFAULT 'Raka Dananjaya & Bayu Pratama',
  `emergency_closed` TINYINT(1) NOT NULL DEFAULT 0,
  `emergency_reason` VARCHAR(255) DEFAULT NULL,
  `emergency_until` VARCHAR(60) DEFAULT NULL,
  `guardrail_strict_grounding` TINYINT(1) NOT NULL DEFAULT 1,
  `guardrail_block_promo` TINYINT(1) NOT NULL DEFAULT 1,
  `guardrail_mask_phone` TINYINT(1) NOT NULL DEFAULT 1,
  `guardrail_transparent_fallback` TINYINT(1) NOT NULL DEFAULT 1,
  `updated_by` INT UNSIGNED DEFAULT NULL,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `fk_store_updated_by` (`updated_by`),
  CONSTRAINT `fk_store_updated_by` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Tabel Kategori Menu (PRD F-02: 6 Kategori)
CREATE TABLE `menu_categories` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `slug` VARCHAR(50) NOT NULL,
  `name` VARCHAR(80) NOT NULL,
  `icon` VARCHAR(50) NOT NULL DEFAULT 'coffee',
  `description` TEXT DEFAULT NULL,
  `sort_order` INT NOT NULL DEFAULT 0,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_category_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Tabel Produk / Menu Digital (PRD F-02, EC-01, FR-10)
CREATE TABLE `products` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `category_id` INT UNSIGNED NOT NULL,
  `sku` VARCHAR(30) NOT NULL,
  `name` VARCHAR(120) NOT NULL,
  `description` TEXT NOT NULL,
  `price` INT UNSIGNED DEFAULT NULL COMMENT 'NULL berarti Konfirmasi di Bar (EC-01)',
  `is_price_confirmed` TINYINT(1) NOT NULL DEFAULT 1,
  `extra_note` VARCHAR(255) DEFAULT NULL,
  `image_url` VARCHAR(255) DEFAULT NULL,
  `badge_label` VARCHAR(50) DEFAULT NULL,
  `is_best_seller` TINYINT(1) NOT NULL DEFAULT 0,
  `is_available` TINYINT(1) NOT NULL DEFAULT 1,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `approval_status` ENUM('approved', 'pending', 'rejected') NOT NULL DEFAULT 'pending',
  `acidity_score` TINYINT UNSIGNED NOT NULL DEFAULT 2,
  `sweetness_score` TINYINT UNSIGNED NOT NULL DEFAULT 3,
  `body_score` TINYINT UNSIGNED NOT NULL DEFAULT 3,
  `created_by` INT UNSIGNED DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_product_sku` (`sku`),
  KEY `idx_products_cat` (`category_id`),
  KEY `idx_products_status` (`approval_status`, `is_active`, `is_available`),
  CONSTRAINT `fk_products_category` FOREIGN KEY (`category_id`) REFERENCES `menu_categories` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_products_creator` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Tabel Arsip Versi Produk (PRD FR-04.8 & FR-10.6)
CREATE TABLE `product_versions` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `product_id` INT UNSIGNED NOT NULL,
  `snapshot_json` JSON NOT NULL,
  `changed_by` INT UNSIGNED DEFAULT NULL,
  `change_reason` VARCHAR(255) DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_pv_product` (`product_id`),
  CONSTRAINT `fk_pv_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_pv_user` FOREIGN KEY (`changed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Tabel Promo (PRD F-03, EC-02)
CREATE TABLE `promotions` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `title` VARCHAR(140) NOT NULL,
  `description` TEXT NOT NULL,
  `discount_label` VARCHAR(60) DEFAULT NULL,
  `start_date` DATE DEFAULT NULL,
  `end_date` DATE DEFAULT NULL,
  `status` ENUM('draft', 'active', 'expired') NOT NULL DEFAULT 'draft',
  `approval_status` ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending',
  `created_by` INT UNSIGNED DEFAULT NULL,
  `approved_by` INT UNSIGNED DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_promo_status` (`status`, `approval_status`),
  CONSTRAINT `fk_promo_creator` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_promo_approver` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. Tabel Jam Operasional Reguler Senin-Minggu (PRD F-03)
CREATE TABLE `operating_hours` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `day_index` TINYINT UNSIGNED NOT NULL COMMENT '1=Senin .. 7=Minggu',
  `day_name` VARCHAR(20) NOT NULL,
  `opening_time` TIME NOT NULL DEFAULT '10:00:00',
  `closing_time` TIME NOT NULL DEFAULT '23:00:00',
  `is_closed` TINYINT(1) NOT NULL DEFAULT 0,
  `traffic_note` VARCHAR(140) DEFAULT NULL,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_day_index` (`day_index`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. Tabel Jadwal Khusus & Event Operasional (PRD FR-03.7, F-10)
CREATE TABLE `special_schedules` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `title` VARCHAR(160) NOT NULL,
  `schedule_type` ENUM('extend', 'early_close', 'late_open', 'full_close') NOT NULL DEFAULT 'extend',
  `effective_date` DATE NOT NULL,
  `opening_time` TIME DEFAULT NULL,
  `closing_time` TIME DEFAULT NULL,
  `reason` TEXT NOT NULL,
  `broadcast_hub` TINYINT(1) NOT NULL DEFAULT 1,
  `broadcast_ai` TINYINT(1) NOT NULL DEFAULT 1,
  `broadcast_studio` TINYINT(1) NOT NULL DEFAULT 0,
  `approval_status` ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending',
  `requested_by` INT UNSIGNED DEFAULT NULL,
  `reviewed_by` INT UNSIGNED DEFAULT NULL,
  `review_notes` TEXT DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_spec_date` (`effective_date`, `approval_status`),
  CONSTRAINT `fk_spec_requester` FOREIGN KEY (`requested_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_spec_reviewer` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 9. Tabel Konten AI Studio & Content Planner (PRD F-05 & F-06)
CREATE TABLE `contents` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `code` VARCHAR(30) NOT NULL,
  `user_id` INT UNSIGNED DEFAULT NULL,
  `title` VARCHAR(160) NOT NULL,
  `content_type` ENUM('instagram_feed', 'story_pengumuman', 'deskripsi_menu', 'whatsapp_blast') NOT NULL DEFAULT 'instagram_feed',
  `tone` VARCHAR(60) NOT NULL DEFAULT 'poetic',
  `target_audience` VARCHAR(80) NOT NULL DEFAULT 'remote_workers',
  `body` TEXT NOT NULL,
  `hashtags` VARCHAR(255) DEFAULT NULL,
  `image_url` VARCHAR(255) DEFAULT NULL,
  `publish_date` DATETIME DEFAULT NULL,
  `status` ENUM('idea', 'draft', 'ready_to_publish', 'published') NOT NULL DEFAULT 'draft',
  `approval_status` ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_content_code` (`code`),
  KEY `idx_content_status` (`status`, `publish_date`),
  CONSTRAINT `fk_content_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 10. Tabel Knowledge Base AI (PRD F-07, LK12 Bagian B)
CREATE TABLE `knowledge_base` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `code` VARCHAR(30) NOT NULL,
  `title` VARCHAR(160) NOT NULL,
  `category` ENUM('menu', 'operational', 'facility', 'sop') NOT NULL DEFAULT 'sop',
  `content` TEXT NOT NULL,
  `keywords` VARCHAR(255) NOT NULL,
  `source` VARCHAR(120) NOT NULL DEFAULT 'Dokumen Resmi Kedai',
  `validation_status` ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending',
  `effective_date` DATE DEFAULT NULL,
  `review_date` DATE DEFAULT NULL,
  `version` INT UNSIGNED NOT NULL DEFAULT 1,
  `updated_by` INT UNSIGNED DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_kb_code` (`code`),
  KEY `idx_kb_cat_status` (`category`, `validation_status`),
  CONSTRAINT `fk_kb_user` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 11. Tabel Riwayat Percakapan KAMA AI (PRD F-07)
CREATE TABLE `chat_history` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `session_id` VARCHAR(64) NOT NULL,
  `question` TEXT NOT NULL,
  `answer` TEXT NOT NULL,
  `matched_refs` VARCHAR(255) DEFAULT NULL,
  `response_ms` INT UNSIGNED NOT NULL DEFAULT 120,
  `is_fallback` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_chat_session` (`session_id`, `created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 12. Tabel Antrean Persetujuan Owner & Diff (PRD F-10)
CREATE TABLE `approval_requests` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `request_code` VARCHAR(30) NOT NULL,
  `entity_type` ENUM('product_price', 'product_new', 'promotion', 'special_schedule', 'operating_hours', 'content', 'knowledge_base', 'store_setting') NOT NULL,
  `entity_id` INT UNSIGNED NOT NULL,
  `title` VARCHAR(180) NOT NULL,
  `summary` VARCHAR(255) DEFAULT NULL,
  `old_data_json` JSON DEFAULT NULL,
  `new_data_json` JSON NOT NULL,
  `reason` TEXT NOT NULL,
  `status` ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending',
  `requested_by` INT UNSIGNED DEFAULT NULL,
  `reviewed_by` INT UNSIGNED DEFAULT NULL,
  `review_notes` TEXT DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `reviewed_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_req_code` (`request_code`),
  KEY `idx_approval_status` (`status`, `entity_type`),
  CONSTRAINT `fk_app_requester` FOREIGN KEY (`requested_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_app_reviewer` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 13. Tabel Audit Log Aktivitas Kedai (PRD FR-04.7 & FR-10.4)
CREATE TABLE `audit_logs` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED DEFAULT NULL,
  `actor_label` VARCHAR(100) NOT NULL,
  `action_type` VARCHAR(40) NOT NULL,
  `entity_type` VARCHAR(40) NOT NULL,
  `entity_id` INT UNSIGNED DEFAULT NULL,
  `description` TEXT NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_audit_created` (`created_at`),
  CONSTRAINT `fk_audit_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 14. Tabel QR Code Meja & Standee Akrilik (PRD F-08)
CREATE TABLE `qr_codes` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `table_code` VARCHAR(30) NOT NULL,
  `table_name` VARCHAR(80) NOT NULL,
  `area_name` VARCHAR(100) NOT NULL,
  `target_route` ENUM('hub', 'menu', 'chat') NOT NULL DEFAULT 'hub',
  `welcome_message` VARCHAR(255) NOT NULL DEFAULT 'Sugeng rawuh di kama.yk Tegalpanggung!',
  `scan_count` INT UNSIGNED NOT NULL DEFAULT 0,
  `status` ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_qr_table` (`table_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 15. Tabel Catatan Handover Shift Barista
CREATE TABLE `shift_notes` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED DEFAULT NULL,
  `shift_label` VARCHAR(80) NOT NULL DEFAULT 'Shift Pagi → Shift Sore',
  `note` TEXT NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_shift_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;
