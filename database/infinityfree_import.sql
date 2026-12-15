-- InfinityFree Ready SQL Import (tanpa CREATE DATABASE / USE)
-- Import file ini di phpMyAdmin setelah memilih database Anda.

-- Schema Database: AI E-Service Terpadu Kedai Kopi kama.yk
-- Kompatibel dengan MySQL / MariaDB (XAMPP)
-- Charset: utf8mb4_unicode_ci

CREATE DATABASE IF NOT EXISTS `kama_yk_db`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;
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

-- Seed Data Awal — AI E-Service Terpadu Kedai Kopi kama.yk
SET NAMES utf8mb4;

-- 1. Users (Akun Demo Owner & Admin/Barista)
-- Password Owner (hendra@kama.yk): kamaDanurejan2025!
-- Password Admin/Barista (raka@kama.yk, bayu@kama.yk): barista2025!
INSERT INTO `users` (`id`, `name`, `email`, `password_hash`, `role`, `job_title`, `avatar_initials`, `is_active`) VALUES
(1, 'Mas Hendra', 'hendra@kama.yk', '$2y$12$ay3BxkE2Rph4JznoEIlezerI.PXniNLVSs0GS2QGcIL0eWlbuVNPa', 'owner', 'Owner Kedai', 'MH', 1),
(2, 'Raka Dananjaya', 'raka@kama.yk', '$2y$12$rSFX6kUAYlEZVJDKR1ojduFQzezR.VR7Kde9qhJoLJTF0I/4qhHAq', 'admin', 'Admin On-Duty', 'RD', 1),
(3, 'Bayu Pratama', 'bayu@kama.yk', '$2y$12$rSFX6kUAYlEZVJDKR1ojduFQzezR.VR7Kde9qhJoLJTF0I/4qhHAq', 'admin', 'Barista Staff', 'BP', 1);

-- 2. Store Settings (Profil Resmi Kedai & Guardrails AI)
INSERT INTO `store_settings` (
  `id`, `store_name`, `tagline`, `established_year`, `description`, `address`, `map_url`, `coordinates`,
  `instagram_handle`, `instagram_url`, `whatsapp_official`, `is_whatsapp_confirmed`,
  `wifi_ssid`, `wifi_password`, `manual_brew_highlight`, `barista_on_duty`,
  `emergency_closed`, `emergency_reason`, `emergency_until`,
  `guardrail_strict_grounding`, `guardrail_block_promo`, `guardrail_mask_phone`, `guardrail_transparent_fallback`, `updated_by`
) VALUES (
  1,
  'Kedai Kopi kama.yk',
  'Merajut Asa, Menemukan Rasa di Sudut Tegalpanggung.',
  '2023',
  'Ruang temu hangat nan bersahaja di pusat Yogyakarta. Menyeduh kopi pilihan, racikan kopi susu gula aren otentik, dan ruang diskusi santai yang ramah pejalan santai & komunitas.',
  'Jl. Tegalpanggung No. 41, Kemantren Danurejan, Kota Yogyakarta, D.I. Yogyakarta 55212',
  'https://maps.google.com/?q=Tegalpanggung+Danurejan+Yogyakarta',
  '-7.7942, 110.3734',
  '@KedaiKopiKama.yk',
  'https://instagram.com/KedaiKopiKama.yk',
  NULL,
  0,
  'kama_yk_guest',
  'serambidanurejan',
  'Manual Brew Beans: Gayo Wine & Flores Bajawa ready on slow-bar. Karakter fruity floral segar.',
  'Raka Dananjaya & Bayu Pratama',
  0,
  NULL,
  NULL,
  1, 1, 1, 1, 1
);

-- 3. Menu Categories (6 Kategori Resmi PRD F-02)
INSERT INTO `menu_categories` (`id`, `slug`, `name`, `icon`, `description`, `sort_order`, `is_active`) VALUES
(1, 'kopi-susu', 'Kopi-Susu', 'coffee', 'Racikan kopi susu gula aren dan kreasi susu favorit pelanggan.', 1, 1),
(2, 'signature', 'Signature', 'local_bar', 'Minuman signature dan cold brew infusi racikan khas kedai.', 2, 1),
(3, 'classic', 'Classic', 'coffee_maker', 'Seduhan espresso klasik dan Americano.', 3, 1),
(4, 'white', 'White', 'water_drop', 'Espresso dengan susu steamed lembut (Latte, Flat White, Cappuccino).', 4, 1),
(5, 'non-coffee', 'Non-Coffee', 'emoji_food_beverage', 'Pilihan cokelat, matcha, dan minuman bebas kafein.', 5, 1),
(6, 'line-up', 'Line-Up', 'bakery_dining', 'Manual brew single origin (V60, Viet-Phin) dan camilan serambi.', 6, 1);

-- 4. Products (Mengacu pada Menu Cetak Resmi LK12 & Stitch Catalog)
INSERT INTO `products` (
  `id`, `category_id`, `sku`, `name`, `description`, `price`, `is_price_confirmed`,
  `extra_note`, `image_url`, `badge_label`, `is_best_seller`, `is_available`, `is_active`,
  `approval_status`, `acidity_score`, `sweetness_score`, `body_score`, `created_by`
) VALUES
(1, 1, 'KM-KS-01', 'Kopi Susu Classic', 'Espresso house blend robusta-arabica, fresh milk, sirup gula aren racikan kedai Danurejan.', 18000, 1, 'Opsi Xtra Shot +Rp 3.000 / 4.000 • Less Sugar tersedia', 'assets/img/kopi-susu-kama.jpg', 'Best Seller', 1, 1, 1, 'approved', 2, 4, 5, 1),
(2, 1, 'KM-KS-02', 'Kopi Kama Special', 'Double espresso blend pilihan dengan krim susu lembut dan karamel gula aren organik.', 24000, 1, 'Tersedia Dingin / Panas • Best Seller Komunitas', 'assets/img/kopi-susu-kama.jpg', 'Best Seller', 1, 1, 1, 'approved', 2, 4, 5, 1),
(3, 1, 'KM-KS-03', 'Kopi Susu Pandan Wangi', 'Espresso shot, infused daun pandan suji alami tanpa perisa sintetis, susu segar gurih aromatik.', 19000, 1, 'Aromatik & lembut di lambung', 'assets/img/pandan-wangi.jpg', NULL, 0, 1, 1, 'approved', 1, 3, 4, 2),
(4, 2, 'KM-SG-01', 'Signature Berry Breeze', 'Cold brew infusion, reduksi buah beri asli, sparkling water, dan garnish rosemary segar.', 22000, 1, 'Segar & ringan untuk siang/sore hari', 'assets/img/berry-breeze.jpg', 'Signature', 0, 1, 1, 'approved', 4, 3, 2, 1),
(5, 2, 'KM-SG-02', 'Signature Shinpaku', 'Racikan signature cold-shaken espresso dengan sentuhan citrus yuzu & madu kelengkeng.', 21000, 1, 'Menu Signature resmi kedai', 'assets/img/berry-breeze.jpg', 'Signature', 0, 1, 1, 'approved', 3, 3, 3, 1),
(6, 2, 'KM-SG-03', 'Cold Drip Ethiopia', 'Ekstraksi tetes lambat 12 jam, karakter bright jasmine, citrus & peach.', 25000, 1, 'Batch terbatas harian', 'assets/img/cold-drip.jpg', 'Limited', 0, 0, 1, 'approved', 5, 2, 2, 2),
(7, 3, 'KM-CL-01', 'Americano Double Shot', 'Double ristretto espresso dengan air mineral suhu seimbang. Karakter clean & nutty.', 15000, 1, 'Hot / Iced • Xtra Shot +Rp 3.000', 'assets/img/americano.jpg', NULL, 0, 1, 1, 'approved', 2, 1, 3, 1),
(8, 3, 'KM-CL-02', 'TrueBrew Black', 'Seduhan kopi hitam tubruk/filter harian tanpa ampas berlebih dengan body mantap.', 15000, 1, 'Tersedia gula terpisah', 'assets/img/americano.jpg', NULL, 0, 1, 1, 'approved', 2, 1, 4, 1),
(9, 4, 'KM-WH-01', 'Caffe Latte / Flat White', 'Espresso arabica blend, silky steamed fresh milk, microfoam lembut bertingkat.', 20000, 1, 'Opsi Susu Oat +Rp 5.000', 'assets/img/caffe-latte.jpg', NULL, 0, 1, 1, 'approved', 1, 2, 4, 1),
(10, 4, 'KM-WH-02', 'Yubikiri Creamy White', 'Ristretto ganda dengan steamed milk suhu 60°C, manis alami tanpa gula tambahan.', 21000, 1, 'Cocok bagi penikmat kopi non-asam', 'assets/img/caffe-latte.jpg', NULL, 0, 1, 1, 'approved', 1, 3, 4, 1),
(11, 5, 'KM-NC-01', 'Matcha-Latte Uji', 'Pure ceremonial grade Uji matcha, steamed fresh milk halus & umami seimbang.', NULL, 0, 'Harga dikonfirmasi langsung di bar (EC-01 / OQ-06)', 'assets/img/matcha-latte.jpg', 'Non-Coffee', 0, 1, 1, 'approved', 1, 2, 4, 1),
(12, 5, 'KM-NC-02', 'Soklat Danurejan', 'Dark chocolate artisan lokal Yogyakarta, susu segar, sentuhan brown sugar legit.', NULL, 0, 'Pengajuan harga Rp 20.000 sedang menunggu persetujuan Owner (F-10)', 'assets/img/soklat-danurejan.jpg', 'Non-Coffee', 0, 1, 1, 'approved', 1, 4, 4, 2),
(13, 6, 'KM-LU-01', 'Manual Brew V60 (Gayo Wine)', 'Single origin Gayo Wine process. Notes: fermented grape, floral, sweet finish. Garansi rasa bila kurang optimal.', 22000, 1, 'Choose Your Line-Up: ask to barista', 'assets/img/v60-gayo.jpg', 'Line-Up', 0, 1, 1, 'approved', 5, 3, 2, 1),
(14, 6, 'KM-LU-02', 'Pisang Bakar Aren Keju', 'Pisang kepok bakar mentega, serutan keju cheddar melimpah, sirup aren legit.', 16000, 1, 'Camilan pendamping seduhan sore', 'assets/img/pisang-bakar.jpg', 'Best Seller', 1, 0, 1, 'approved', 1, 5, 4, 2);

-- 5. Product Versions (Arsip Versi Sebelumnya FR-04.8)
INSERT INTO `product_versions` (`product_id`, `snapshot_json`, `changed_by`, `change_reason`) VALUES
(4, '{"name":"Signature Berry Breeze","price":20000,"is_price_confirmed":1}', 1, 'Penyesuaian harga bahan baku sirup cranberry oleh Mas Hendra');

-- 6. Promotions (EC-02: Belum ada promo aktif yang disetujui; 1 draft pengajuan pending)
INSERT INTO `promotions` (`id`, `title`, `description`, `discount_label`, `start_date`, `end_date`, `status`, `approval_status`, `created_by`, `approved_by`) VALUES
(1, 'Paket Nugas Sore Komunitas', 'Usulan bundling Kopi Susu Classic + Pisang Bakar Aren Keju untuk pelanggan sore hari.', 'Bundling Rp 30.000', CURDATE(), DATE_ADD(CURDATE(), INTERVAL 14 DAY), 'draft', 'pending', 2, NULL);

-- 7. Operating Hours (Jadwal Reguler Senin-Minggu)
INSERT INTO `operating_hours` (`day_index`, `day_name`, `opening_time`, `closing_time`, `is_closed`, `traffic_note`) VALUES
(1, 'Senin', '10:00:00', '23:00:00', 0, 'Sedang • Shift Siang Nugas'),
(2, 'Selasa', '10:00:00', '23:00:00', 0, 'Sedang • Dominan Remote Worker'),
(3, 'Rabu', '10:00:00', '23:00:00', 0, 'Sedang • Sore Teduh Serambi'),
(4, 'Kamis', '10:00:00', '23:00:00', 0, 'Ramai • Komunitas Seduh Danurejan'),
(5, 'Jumat', '10:00:00', '23:00:00', 0, 'Sangat Ramai • Puncak Sore & Malam'),
(6, 'Sabtu', '10:00:00', '23:00:00', 0, 'Kapasitas Penuh • Slow Living Night'),
(7, 'Minggu', '10:00:00', '23:00:00', 0, 'Ramai • Pagi Gowes & Cupping Santai');

-- 8. Special Schedules (Jadwal Khusus Mendatang)
INSERT INTO `special_schedules` (
  `id`, `title`, `schedule_type`, `effective_date`, `opening_time`, `closing_time`, `reason`,
  `broadcast_hub`, `broadcast_ai`, `broadcast_studio`, `approval_status`, `requested_by`, `reviewed_by`, `review_notes`
) VALUES
(1, 'Maintenance Rutin & Descaling Mesin Espresso', 'early_close', DATE_ADD(CURDATE(), INTERVAL 3 DAY), '10:00:00', '21:00:00', 'Tutup 2 jam lebih awal untuk backflush boiler dan kalibrasi grinder.', 1, 1, 1, 'approved', 2, 1, 'Disetujui Mas Hendra untuk perawatan mesin berkala.'),
(2, 'Kama Saturday Acoustic & Manual Brew Cupping', 'extend', DATE_ADD(CURDATE(), INTERVAL 7 DAY), '10:00:00', '23:59:00', 'Sesi temu komunitas seduh manual dan open bar akustik Danurejan.', 1, 1, 1, 'pending', 2, NULL, NULL),
(3, 'Libur Hari Raya (Kedai Tutup Penuh)', 'full_close', DATE_ADD(CURDATE(), INTERVAL 11 DAY), NULL, NULL, 'Seluruh tim barista libur merayakan hari raya bersama keluarga.', 1, 1, 0, 'approved', 1, 1, 'Diumumkan resmi di Public Hub.');

-- 9. Contents (AI Studio & Content Planner F-05, F-06)
INSERT INTO `contents` (`id`, `code`, `user_id`, `title`, `content_type`, `tone`, `target_audience`, `body`, `hashtags`, `image_url`, `publish_date`, `status`, `approval_status`) VALUES
(1, 'CR-101', 2, 'Brief Cupping Manual Brew', 'instagram_feed', 'informative', 'coffee_geeks', 'Terima kasih untuk teman-teman yang sudah hadir di sesi cupping akhir pekan kemarin di serambi Tegalpanggung!', '#kamayk #cuppingjogja', 'assets/img/v60-gayo.jpg', DATE_SUB(NOW(), INTERVAL 2 DAY), 'published', 'approved'),
(2, 'CR-102', 2, 'Suasana Nugas Sore Danurejan', 'instagram_feed', 'poetic', 'remote_workers', 'Sore di Tegalpanggung selalu punya cerita teduh. Aroma seduhan Kopi Susu Classic (Rp 18.000) menemani meja fokusmu hingga pukul 23:00 WIB.', '#kamayk #ngopididanurejan #slowlivingjogja #nugasjogja', 'assets/img/serambi-sore.jpg', CONCAT(CURDATE(), ' 16:30:00'), 'ready_to_publish', 'approved'),
(3, 'CR-103', 2, 'Buka Kedai & Seduhan Pagi', 'story_pengumuman', 'relaxed', 'neighborhood', 'Selamat pagi Danurejan! Bar sudah siap menyeduh Kopi Susu Classic (Rp 18.000) dan V60 Gayo Wine (Rp 22.000).', '#kamayk #tegalpanggung', 'assets/img/hero-kedai.jpg', CONCAT(DATE_ADD(CURDATE(), INTERVAL 1 DAY), ' 09:45:00'), 'draft', 'pending'),
(4, 'CR-104', 2, 'Eksplorasi V60 Gayo Wine', 'deskripsi_menu', 'informative', 'coffee_geeks', 'Ide konten mengulas notes fermented grape & floral pada lini Manual Brew V60 Gayo Wine.', '#kamayk #manualbrewjogja', 'assets/img/v60-gayo.jpg', CONCAT(DATE_ADD(CURDATE(), INTERVAL 4 DAY), ' 15:00:00'), 'idea', 'approved');

-- 10. Knowledge Base AI (PRD F-07, LK12 B1-B2)
INSERT INTO `knowledge_base` (`id`, `code`, `title`, `category`, `content`, `keywords`, `source`, `validation_status`, `effective_date`, `review_date`, `version`, `updated_by`) VALUES
(1, 'KB-MNU-001', 'Harga & Racikan Kopi Susu Classic & Kopi Kama', 'menu', 'Kopi Susu Classic (Rp 18.000) dan Kopi Kama Special (Rp 24.000) merupakan menu best seller di kama.yk menggunakan house blend robusta-arabika, susu segar, dan gula aren alami. Tersedia opsi Xtra Shot (+Rp 3.000 / Rp 4.000).', 'kopi susu, kopi kama, best seller, aren, harga kopi susu, xtra shot', 'Menu Cetak Resmi (KM-03, KM-04)', 'approved', CURDATE(), DATE_ADD(CURDATE(), INTERVAL 90 DAY), 3, 1),
(2, 'KB-MNU-002', 'Garansi Rasa & Line-Up Manual Brew', 'menu', 'Kategori Line-Up menghadirkan seduhan manual seperti V60 Gayo Wine (Rp 22.000) dan TrueBrew Black (Rp 15.000). Berlaku ketentuan Choose Your Line-Up: ask to barista serta garansi seduhan bila rasa kurang optimal.', 'v60, manual brew, filter, garansi rasa, line-up, truebrew', 'Menu Cetak Resmi (KM-03)', 'approved', CURDATE(), DATE_ADD(CURDATE(), INTERVAL 90 DAY), 1, 1),
(3, 'KB-OPS-004', 'Jam Buka Reguler & Perubahan Jadwal Barista', 'operational', 'Kedai buka reguler setiap hari pukul 10:00 - 23:00 WIB. Jam operasional dapat berubah sewaktu-waktu by request atau mengikuti ketersediaan barista dan diumumkan real-time di Public Hub.', 'jam buka, tutup jam berapa, operasional, jadwal, barista, hari libur', 'Wawancara Pemilik (KM-02)', 'approved', CURDATE(), DATE_ADD(CURDATE(), INTERVAL 30 DAY), 2, 1),
(4, 'KB-FAC-008', 'Lokasi Tegalpanggung, Rute & Fasilitas Wi-Fi / Colokan', 'facility', 'Alamat: Jl. Tegalpanggung No. 41, Kemantren Danurejan, Kota Yogyakarta (±200m barat Stasiun Lempuyangan). Tersedia area indoor ber-AC, serambi outdoor sejuk, colokan listrik di hampir setiap meja, serta Wi-Fi tamu (SSID: kama_yk_guest, sandi: serambidanurejan).', 'lokasi, alamat, rute, lempuyangan, malioboro, wifi, colokan, stopkontak, parkir, ac', 'Profil Lokus & SOP Barista (KM-05)', 'approved', CURDATE(), DATE_ADD(CURDATE(), INTERVAL 90 DAY), 1, 1),
(5, 'KB-SOP-012', 'Kebijakan Pemesanan, Pembayaran & Privasi Kontak', 'sop', 'Pemesanan dilakukan langsung di bar/kasir (walk-in). Belum melayani pesan-antar online atau transaksi digital di website. Nomor WhatsApp pribadi staf dilarang disebarkan; komunikasi publik diarahkan ke Instagram @KedaiKopiKama.yk.', 'reservasi, booking, delivery, gofood, grabfood, whatsapp, kontak, pembayaran', 'PRD Non-Goals & OQ-04/05', 'approved', CURDATE(), DATE_ADD(CURDATE(), INTERVAL 90 DAY), 1, 1),
(6, 'KB-MNU-019', 'Penetapan Harga Resmi Soklat Danurejan', 'menu', 'Usulan penetapan harga resmi Soklat Danurejan menjadi Rp 20.000. Selama status masih Pending Approval Owner, KAMA AI wajib menyatakan harga sedang dikonfirmasi di bar.', 'coklat, cokelat, soklat danurejan, harga coklat', 'Usulan Barista Raka (Menunggu F-10)', 'pending', CURDATE(), DATE_ADD(CURDATE(), INTERVAL 30 DAY), 1, 2);

-- 11. Approval Requests (Antrean Persetujuan Owner F-10)
INSERT INTO `approval_requests` (`id`, `request_code`, `entity_type`, `entity_id`, `title`, `summary`, `old_data_json`, `new_data_json`, `reason`, `status`, `requested_by`) VALUES
(1, 'PRC-2501', 'product_price', 12, 'Penyesuaian Harga: Soklat Danurejan', 'Penetapan harga resmi cokelat artisan lokal.', '{"price":null,"label":"Konfirmasi di Bar"}', '{"price":20000,"label":"Rp 20.000"}', 'Penetapan harga resmi bubuk cokelat artisan lokal kemitraan Danurejan Jogja Timur dengan margin HPP terhitung.', 'pending', 2),
(2, 'SCH-2502', 'special_schedule', 2, 'Jadwal Khusus: Kama Saturday Acoustic & Cupping', 'Perpanjangan jam buka hingga 23:59 WIB.', '{"hours":"10:00 - 23:00 WIB"}', '{"hours":"10:00 - 23:59 WIB","type":"extend"}', 'Sesi temu komunitas seduh manual dan open bar akustik Danurejan.', 'pending', 2),
(3, 'CNT-2503', 'content', 3, 'Draf Story AI: Buka Kedai & Seduhan Pagi', 'Persetujuan publikasi Story & info pagi.', '{"status":"draft"}', '{"status":"ready_to_publish","publish_date":"Besok 09:45 WIB"}', 'Draf dihasilkan AI Content Studio memakai harga resmi tervalidasi.', 'pending', 2);

-- 12. Audit Logs (FR-04.7)
INSERT INTO `audit_logs` (`user_id`, `actor_label`, `action_type`, `entity_type`, `entity_id`, `description`) VALUES
(2, 'Raka Dananjaya (Admin)', 'STOCK_TOGGLE', 'product', 6, 'Menandai menu Cold Drip Ethiopia menjadi Habis Hari Ini.'),
(2, 'Raka Dananjaya (Admin)', 'APPROVAL_REQUEST', 'product', 12, 'Mengajukan penetapan harga resmi Soklat Danurejan sebesar Rp 20.000 (Menunggu Owner).'),
(1, 'Mas Hendra (Owner)', 'APPROVE', 'special_schedule', 1, 'Menyetujui jadwal khusus Maintenance Rutin & Descaling Mesin Espresso.'),
(1, 'Mas Hendra (Owner)', 'APPROVE', 'product', 4, 'Menyetujui harga resmi Signature Berry Breeze menjadi Rp 22.000.');

-- 13. QR Codes Meja & Standee Akrilik (F-08)
INSERT INTO `qr_codes` (`table_code`, `table_name`, `area_name`, `target_route`, `welcome_message`, `scan_count`, `status`) VALUES
('01', 'Meja 01', 'Serambi Depan (Outdoor)', 'hub', 'Sugeng rawuh di Meja 01 Serambi Depan! Cek menu segar & status bar hari ini.', 24, 'active'),
('04', 'Meja 04', 'Indoor AC Sejuk', 'hub', 'Selamat datang di Meja 04 Indoor AC. Colokan tersedia di sisi dinding.', 19, 'active'),
('07', 'Meja 07', 'Serambi Teduh / Stopkontak', 'hub', 'Sugeng rawuh di Meja 07 Serambi Teduh! Barista siap menyeduh pesananmu dengan santai.', 42, 'active'),
('bar01', 'Meja Bar #01', 'Slow Bar Seduh Manual', 'menu', 'Halo penikmat manual brew! Tanya barista untuk line-up beans hari ini.', 31, 'active'),
('cashier', 'Standee Kasir', 'Meja Kasir & Takeaway', 'hub', 'Pindai QR untuk melihat katalog menu lengkap dan tanya KAMA AI.', 55, 'active');

-- 14. Shift Notes (Handover Barista)
INSERT INTO `shift_notes` (`user_id`, `shift_label`, `note`) VALUES
(2, 'Shift Pagi → Shift Sore', 'Susu segar batch Danurejan sisa 6 kotak di chiller bar. Beans Ethiopia perlu restok sebelum jam 17:00.');

-- 15. Chat History Contoh
INSERT INTO `chat_history` (`session_id`, `question`, `answer`, `matched_refs`, `response_ms`, `is_fallback`) VALUES
('demo-session-01', 'Menu best seller apa dan harganya berapa?', 'Berikut informasi menu resmi tervalidasi yang sesuai pertanyaanmu:\n1. **Kopi Susu Classic** [Best Seller] — **Rp 18.000** (Tersedia)\n2. **Kopi Kama Special** [Best Seller] — **Rp 24.000** (Tersedia)', 'Katalog Menu Resmi (C-02)', 95, 0),
('demo-session-01', 'Ada promo khusus mahasiswa hari ini?', 'Saat ini **belum ada promo aktif** yang tersedia di Kedai Kopi kama.yk.', 'Transparansi Promo (EC-02)', 65, 0);
