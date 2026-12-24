-- SQL Update Non-Destruktif untuk Database InfinityFree (if0_43700314_db_kama)
-- Aman: TIDAK menggunakan DROP, TRUNCATE, atau DELETE.
-- Data lain (users, audit_logs, chat_history, contents, promotions, qr_codes, shift_notes, special_schedules) tetap utuh.

SET NAMES utf8mb4;
START TRANSACTION;

-- 1. Perbarui Alamat, Google Maps & Koordinat Resmi pada store_settings
UPDATE `store_settings`
SET
  `address` = 'Jl. Mas Suharto No.31, Tegal Panggung, Kec. Danurejan, Kota Yogyakarta, Daerah Istimewa Yogyakarta 55212',
  `map_url` = 'https://www.google.com/maps/place/Kedai+Kopi+Kama.yk/@-7.7934093,110.3711483,17z/data=!4m15!1m8!3m7!1s0x2e7a5989c8a4e74f:0x6cd523537d4cd7fb!2sKedai+Kopi+Kama.yk!8m2!3d-7.7934093!4d110.3711483!10e9!16s%2Fg%2F11zkbzyjsn!3m5!1s0x2e7a5989c8a4e74f:0x6cd523537d4cd7fb!8m2!3d-7.7934093!4d110.3711483!16s%2Fg%2F11zkbzyjsn?entry=ttu&g_ep=EgoyMDI2MTIxNi4wIKXMDSoASAFQAw%3D%3D',
  `coordinates` = '-7.7934093, 110.3711483',
  `barista_on_duty` = 'Athooyaa Mughnii Ananta, Azizan Fuad Fathoni, R. Radite Evandra Putra, Isnaini Juli Arianti'
WHERE `id` = 1;

-- 2. Perbarui Jam Operasional Normal (16.30 - 01.00 WIB dini hari)
UPDATE `operating_hours`
SET
  `opening_time` = '16:30:00',
  `closing_time` = '01:00:00',
  `is_closed` = 0,
  `traffic_note` = 'Operasional normal 16.30–01.00 WIB (dapat menyesuaikan kebutuhan pelanggan atas konfirmasi pengelola)';

-- 3. Perbarui Kategori Menu Resmi
UPDATE `menu_categories` SET `name` = 'Kopi Susu', `description` = 'Racikan kopi susu pilihan. Tambahan opsional: Extra Shot Espresso (+Rp3.000 khusus kategori Kopi Susu).', `sort_order` = 1, `is_active` = 1 WHERE `id` = 1;
UPDATE `menu_categories` SET `name` = 'Classic', `description` = 'Varian Americano klasik dan buah segar.', `sort_order` = 2, `is_active` = 1 WHERE `id` = 3;
UPDATE `menu_categories` SET `name` = 'Signature', `description` = 'Menu signature racikan khas Kedai Kopi kama.yk.', `sort_order` = 3, `is_active` = 1 WHERE `id` = 2;
UPDATE `menu_categories` SET `name` = 'White', `description` = 'Espresso dengan susu steamed. Tambahan opsional: Extra Shot Espresso HB (+Rp4.000 khusus kategori White).', `sort_order` = 4, `is_active` = 1 WHERE `id` = 4;
UPDATE `menu_categories` SET `name` = 'Non-Coffee', `description` = 'Pilihan minuman bebas kopi: Soklat dan Matcha-Latte.', `sort_order` = 5, `is_active` = 1 WHERE `id` = 5;
UPDATE `menu_categories` SET `name` = 'Choose Your Line-Up', `description` = 'Metode seduh manual (V60 / Japanese, TrueBrew, Viet-Phin). Pelanggan dapat bertanya kepada barista bila rasa kopi kurang optimal.', `sort_order` = 6, `is_active` = 1 WHERE `id` = 6;

-- 4. Nonaktifkan 8 item dummy awal secara lembut (tanpa DELETE agar FK product_versions aman)
UPDATE `products` SET `is_active` = 0, `is_available` = 0 WHERE `id` IN (3, 4, 6, 7, 8, 9, 10, 14);

-- 5. Perbarui 6 item existing yang dipertahankan
UPDATE `products` SET `category_id` = 1, `name` = 'Kopi Susu Classic', `description` = 'House blend kopi susu klasik khas kama.yk.', `price` = 18000, `is_price_confirmed` = 1, `extra_note` = 'Tambahan opsional: Extra Shot Espresso Rp3.000 (khusus kategori Kopi Susu).', `is_best_seller` = 1, `badge_label` = 'Best Seller', `image_url` = 'assets/img/kopi-susu-kama.jpg', `is_available` = 1, `is_active` = 1, `approval_status` = 'approved' WHERE `id` = 1;
UPDATE `products` SET `category_id` = 1, `name` = 'Kopi Kama', `description` = 'Racikan kopi susu signature spesial Kedai Kopi kama.yk.', `price` = 24000, `is_price_confirmed` = 1, `extra_note` = 'Tambahan opsional: Extra Shot Espresso Rp3.000 (khusus kategori Kopi Susu).', `is_best_seller` = 1, `badge_label` = 'Signature Kopi Susu', `image_url` = 'assets/img/kopi-susu-kama.jpg', `is_available` = 1, `is_active` = 1, `approval_status` = 'approved' WHERE `id` = 2;
UPDATE `products` SET `category_id` = 2, `name` = 'Shinpaku', `description` = 'Minuman signature khas kama.yk dengan karakter rasa seimbang.', `price` = 21000, `is_price_confirmed` = 1, `extra_note` = NULL, `is_best_seller` = 1, `badge_label` = 'Signature', `image_url` = 'assets/img/kopi-susu-kama.jpg', `is_available` = 1, `is_active` = 1, `approval_status` = 'approved' WHERE `id` = 5;
UPDATE `products` SET `category_id` = 5, `name` = 'Matcha-Latte', `description` = 'Matcha latte creamy dan lembut dalam kategori Non-Coffee.', `price` = 22000, `is_price_confirmed` = 1, `extra_note` = NULL, `is_best_seller` = 0, `badge_label` = 'Non-Coffee', `image_url` = 'assets/img/matcha-latte.jpg', `is_available` = 1, `is_active` = 1, `approval_status` = 'approved' WHERE `id` = 11;
UPDATE `products` SET `category_id` = 5, `name` = 'Soklat', `description` = 'Minuman cokelat pekat dan hangat/dingin dalam kategori Non-Coffee.', `price` = 20000, `is_price_confirmed` = 1, `extra_note` = NULL, `is_best_seller` = 1, `badge_label` = 'Non-Coffee Favorit', `image_url` = 'assets/img/soklat-danurejan.jpg', `is_available` = 1, `is_active` = 1, `approval_status` = 'approved' WHERE `id` = 12;
UPDATE `products` SET `category_id` = 6, `name` = 'V60 / Japanese', `description` = 'Seduhan manual pour-over panas (V60) atau dingin (Japanese). Pelanggan dapat bertanya kepada barista apabila rasa kopi yang dihasilkan kurang optimal.', `price` = 22000, `is_price_confirmed` = 1, `extra_note` = 'Choose Your Line-Up: dapat bertanya kepada barista apabila rasa kopi kurang optimal.', `is_best_seller` = 0, `badge_label` = 'Manual Brew', `image_url` = 'assets/img/manual-brew.jpg', `is_available` = 1, `is_active` = 1, `approval_status` = 'approved' WHERE `id` = 13;

-- 6. Tambahkan 18 item menu resmi (aman jika dijalankan ulang dengan ON DUPLICATE KEY UPDATE)
INSERT INTO `products`
(`category_id`, `sku`, `name`, `description`, `price`, `is_price_confirmed`, `extra_note`, `image_url`, `badge_label`, `is_best_seller`, `is_available`, `is_active`, `approval_status`, `acidity_score`, `sweetness_score`, `body_score`, `created_by`)
VALUES
(1, 'KMS-KS-02', 'Palm Sugar', 'Kopi susu dengan manis alami gula aren pilihan.', 18000, 1, 'Tambahan opsional: Extra Shot Espresso Rp3.000 (khusus kategori Kopi Susu).', 'assets/img/kopi-susu-kama.jpg', 'Best Seller', 1, 1, 1, 'approved', 2, 4, 4, 1),
(1, 'KMS-KS-03', 'Butterscotch', 'Kopi susu dengan sentuhan rasa butterscotch yang gurih manis.', 19000, 1, 'Tambahan opsional: Extra Shot Espresso Rp3.000 (khusus kategori Kopi Susu).', 'assets/img/kopi-susu-kama.jpg', 'Kopi Susu', 0, 1, 1, 'approved', 2, 4, 4, 1),
(1, 'KMS-KS-04', 'Cinnamon', 'Kopi susu beraroma kayu manis hangat yang khas.', 19000, 1, 'Tambahan opsional: Extra Shot Espresso Rp3.000 (khusus kategori Kopi Susu).', 'assets/img/kopi-susu-kama.jpg', 'Kopi Susu', 0, 1, 1, 'approved', 2, 3, 4, 1),
(1, 'KMS-KS-05', 'Hazelnut', 'Kopi susu dengan perpaduan rasa kacang hazelnut yang lembut.', 19000, 1, 'Tambahan opsional: Extra Shot Espresso Rp3.000 (khusus kategori Kopi Susu).', 'assets/img/kopi-susu-kama.jpg', 'Kopi Susu', 0, 1, 1, 'approved', 2, 4, 4, 1),
(1, 'KMS-KS-06', 'Irish Cream', 'Kopi susu creamy dengan aroma irish cream non-alkohol.', 19000, 1, 'Tambahan opsional: Extra Shot Espresso Rp3.000 (khusus kategori Kopi Susu).', 'assets/img/kopi-susu-kama.jpg', 'Kopi Susu', 0, 1, 1, 'approved', 2, 4, 4, 1),
(1, 'KMS-KS-07', 'Salted Caramel', 'Kopi susu perpaduan karamel manis dan gurih garam laut.', 19000, 1, 'Tambahan opsional: Extra Shot Espresso Rp3.000 (khusus kategori Kopi Susu).', 'assets/img/kopi-susu-kama.jpg', 'Kopi Susu', 0, 1, 1, 'approved', 2, 4, 4, 1),
(1, 'KMS-KS-08', 'KopSU Dabl!', 'Kopi susu dengan karakter espresso lebih kuat.', 20000, 1, 'Tambahan opsional: Extra Shot Espresso Rp3.000 (khusus kategori Kopi Susu).', 'assets/img/kopi-susu-kama.jpg', 'Kopi Susu', 0, 1, 1, 'approved', 2, 3, 5, 1),
(3, 'KMS-CL-01', 'Amer', 'Americano klasik dari espresso house blend pilihan.', 15000, 1, NULL, 'assets/img/manual-brew.jpg', 'Classic', 0, 1, 1, 'approved', 3, 1, 3, 1),
(3, 'KMS-CL-02', 'Amer-Lychee', 'Americano segar dengan paduan rasa leci.', 17000, 1, NULL, 'assets/img/manual-brew.jpg', 'Classic', 0, 1, 1, 'approved', 3, 3, 2, 1),
(3, 'KMS-CL-03', 'Amer-PassionFruit', 'Americano segar dengan paduan rasa markisa.', 17000, 1, NULL, 'assets/img/manual-brew.jpg', 'Classic', 0, 1, 1, 'approved', 4, 3, 2, 1),
(2, 'KMS-SG-02', 'Yubikiri', 'Minuman signature khas Kedai Kopi kama.yk.', 21000, 1, NULL, 'assets/img/kopi-susu-kama.jpg', 'Signature', 0, 1, 1, 'approved', 2, 3, 4, 1),
(2, 'KMS-SG-03', 'Wakaremichi', 'Minuman signature khas Kedai Kopi kama.yk.', 21000, 1, NULL, 'assets/img/kopi-susu-kama.jpg', 'Signature', 0, 1, 1, 'approved', 2, 3, 4, 1),
(4, 'KMS-WH-01', 'Flat White', 'Espresso dengan tekstur microfoam susu yang halus.', 19000, 1, 'Tambahan opsional: Extra Shot Espresso HB Rp4.000 (khusus kategori White).', 'assets/img/kopi-susu-kama.jpg', 'White', 0, 1, 1, 'approved', 2, 2, 4, 1),
(4, 'KMS-WH-02', 'Caffelatte', 'Espresso lembut berpadu susu steamed yang creamy.', 19000, 1, 'Tambahan opsional: Extra Shot Espresso HB Rp4.000 (khusus kategori White).', 'assets/img/kopi-susu-kama.jpg', 'White', 0, 1, 1, 'approved', 2, 3, 3, 1),
(4, 'KMS-WH-03', 'Cappuccino', 'Espresso seimbang dengan susu steamed dan foam tebal.', 19000, 1, 'Tambahan opsional: Extra Shot Espresso HB Rp4.000 (khusus kategori White).', 'assets/img/kopi-susu-kama.jpg', 'White', 0, 1, 1, 'approved', 2, 2, 4, 1),
(4, 'KMS-WH-04', 'Moccachino', 'Perpaduan espresso, cokelat, dan susu steamed lembut.', 21000, 1, 'Tambahan opsional: Extra Shot Espresso HB Rp4.000 (khusus kategori White).', 'assets/img/kopi-susu-kama.jpg', 'White', 0, 1, 1, 'approved', 2, 4, 4, 1),
(6, 'KMS-LU-02', 'TrueBrew', 'Seduhan kopi filter bersih dalam kategori Choose Your Line-Up. Pelanggan dapat bertanya kepada barista apabila rasa kopi kurang optimal.', 16000, 1, 'Choose Your Line-Up: dapat bertanya kepada barista apabila rasa kopi kurang optimal.', 'assets/img/manual-brew.jpg', 'Line-Up', 0, 1, 1, 'approved', 3, 1, 3, 1),
(6, 'KMS-LU-03', 'Viet-Phin', 'Seduhan kopi menggunakan saringan drip Vietnam khas. Pelanggan dapat bertanya kepada barista apabila rasa kopi kurang optimal.', 16000, 1, 'Choose Your Line-Up: dapat bertanya kepada barista apabila rasa kopi kurang optimal.', 'assets/img/manual-brew.jpg', 'Line-Up', 0, 1, 1, 'approved', 2, 2, 5, 1)
ON DUPLICATE KEY UPDATE
  `category_id` = VALUES(`category_id`),
  `name` = VALUES(`name`),
  `description` = VALUES(`description`),
  `price` = VALUES(`price`),
  `is_price_confirmed` = 1,
  `extra_note` = VALUES(`extra_note`),
  `is_available` = 1,
  `is_active` = 1,
  `approval_status` = 'approved';

-- 7. Sinkronisasi Knowledge Base resmi
UPDATE `knowledge_base` SET
  `title` = 'Daftar Harga Resmi Kopi Susu, Classic, Signature, White & Extra Shot',
  `content` = 'Kopi Susu: Kopi Susu Classic (Rp18.000), Palm Sugar (Rp18.000), Butterscotch (Rp19.000), Cinnamon (Rp19.000), Hazelnut (Rp19.000), Irish Cream (Rp19.000), Salted Caramel (Rp19.000), KopSU Dabl! (Rp20.000), Kopi Kama (Rp24.000). Pilihan tambahan khusus Kopi Susu: Extra Shot Espresso Rp3.000.\nClassic: Amer (Rp15.000), Amer-Lychee (Rp17.000), Amer-PassionFruit (Rp17.000).\nSignature: Shinpaku (Rp21.000), Yubikiri (Rp21.000), Wakaremichi (Rp21.000).\nWhite: Flat White (Rp19.000), Caffelatte (Rp19.000), Cappuccino (Rp19.000), Moccachino (Rp21.000). Pilihan tambahan khusus White: Extra Shot Espresso HB Rp4.000 (berbeda dengan Extra Shot Espresso Kopi Susu Rp3.000).',
  `keywords` = 'kopi susu, extra shot, extra shot espresso, extra shot espresso hb, white, classic, signature, kopsu dabl, wakaremichi, shinpaku, yubikiri, kopi kama',
  `validation_status` = 'approved',
  `updated_by` = 1,
  `version` = `version` + 1
WHERE `id` = 1;

UPDATE `knowledge_base` SET
  `title` = 'Choose Your Line-Up (Metode Penyeduhan Manual) & Konsultasi Rasa',
  `content` = 'Kategori Choose Your Line-Up terdiri dari: V60 / Japanese (Rp22.000), TrueBrew (Rp16.000), dan Viet-Phin (Rp16.000). Pelanggan dapat bertanya langsung kepada barista apabila rasa kopi yang dihasilkan kurang optimal.',
  `keywords` = 'choose your line-up, line-up, v60, japanese, truebrew, viet-phin, metode penyeduhan, manual brew, barista',
  `validation_status` = 'approved',
  `updated_by` = 1,
  `version` = `version` + 1
WHERE `id` = 2;

UPDATE `knowledge_base` SET
  `title` = 'Jam Operasional Normal (16.30–01.00 WIB) & Fleksibilitas Buka Lebih Awal',
  `content` = 'Kedai Kopi kama.yk beroperasi normal mulai pukul 16.30 WIB hingga 01.00 WIB (dini hari pada hari berikutnya). Jam operasional dapat menyesuaikan kebutuhan pelanggan; apabila ingin berkunjung lebih awal (misalnya pada siang hari), silakan konfirmasi terlebih dahulu kepada pihak pengelola kedai.',
  `keywords` = 'jam buka, jam tutup, operasional, 16.30, 01.00, dini hari, siang, buka lebih awal, konfirmasi',
  `validation_status` = 'approved',
  `updated_by` = 1,
  `version` = `version` + 1
WHERE `id` = 3;

UPDATE `knowledge_base` SET
  `title` = 'Alamat Resmi, Google Maps & Fasilitas Wi-Fi / Colokan',
  `content` = 'Alamat resmi Kedai Kopi kama.yk: Jl. Mas Suharto No.31, Tegal Panggung, Kec. Danurejan, Kota Yogyakarta, Daerah Istimewa Yogyakarta 55212. Tautan Google Maps resmi: https://www.google.com/maps/place/Kedai+Kopi+Kama.yk/@-7.7934093,110.3711483,17z/data=!4m15!1m8!3m7!1s0x2e7a5989c8a4e74f:0x6cd523537d4cd7fb!2sKedai+Kopi+Kama.yk!8m2!3d-7.7934093!4d110.3711483!10e9!16s%2Fg%2F11zkbzyjsn!3m5!1s0x2e7a5989c8a4e74f:0x6cd523537d4cd7fb!8m2!3d-7.7934093!4d110.3711483!16s%2Fg%2F11zkbzyjsn?entry=ttu&g_ep=EgoyMDI2MTIxNi4wIKXMDSoASAFQAw%3D%3D. Tersedia area indoor dan outdoor, colokan listrik, serta Wi-Fi tamu (SSID: kama_yk_guest, sandi: serambidanurejan).',
  `keywords` = 'lokasi, alamat, maps, google maps, mas suharto, tegal panggung, danurejan, wifi, colokan',
  `validation_status` = 'approved',
  `updated_by` = 1,
  `version` = `version` + 1
WHERE `id` = 4;

UPDATE `knowledge_base` SET
  `title` = 'Daftar Menu & Harga Resmi Non-Coffee (Soklat & Matcha-Latte)',
  `content` = 'Kategori Non-Coffee di Kedai Kopi kama.yk menyediakan: Soklat (Rp20.000) dan Matcha-Latte (Rp22.000). Kedua harga telah resmi ditetapkan.',
  `keywords` = 'non-coffee, non kopi, soklat, coklat, cokelat, matcha, matcha-latte',
  `validation_status` = 'approved',
  `updated_by` = 1,
  `version` = `version` + 1
WHERE `id` = 6;

INSERT INTO `knowledge_base`
(`code`, `title`, `category`, `content`, `keywords`, `source`, `validation_status`, `effective_date`, `review_date`, `version`, `updated_by`)
VALUES
('KB-TIM-001', 'Tim Barista Resmi Kedai Kopi kama.yk', 'operational', 'Tim barista resmi Kedai Kopi kama.yk terdiri dari:\n1. Athooyaa Mughnii Ananta\n2. Azizan Fuad Fathoni\n3. R. Radite Evandra Putra\n4. Isnaini Juli Arianti', 'barista, nama barista, tim barista, peracik kopi, staf, athooyaa, azizan, radite, isnaini', 'Data Resmi Tim kama.yk', 'approved', CURDATE(), DATE_ADD(CURDATE(), INTERVAL 90 DAY), 1, 1)
ON DUPLICATE KEY UPDATE
  `title` = VALUES(`title`),
  `category` = VALUES(`category`),
  `content` = VALUES(`content`),
  `keywords` = VALUES(`keywords`),
  `validation_status` = 'approved',
  `version` = `version` + 1;

COMMIT;
