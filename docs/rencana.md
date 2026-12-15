# Rencana Implementasi Sistem — AI E-Service Terpadu `kama.yk`

**Lokasi Proyek:** `c:\xampp\htdocs\website_kampus`  
**URL Lokal:** `http://localhost/website_kampus/`  
**Stack:** PHP 8.x Native Terstruktur (PDO) + MySQL/MariaDB (XAMPP) + Tailwind CSS (Lokal/Hybrid) + Vanilla JS.

---

## 1. Daftar Fitur (MVP Lengkap PRD F-01 s/d F-10)
1. **F-01 — Digital Information Hub (`index.php`):** Status operasional kedai live (Buka/Tutup/Jam Khusus/Darurat), alamat & tautan Google Maps, Instagram `@KedaiKopiKama.yk`, fasilitas kedai, promo aktif tervalidasi (atau informasi jujur bila nihil), menu favorit, mode offline cache (`EC-06`).
2. **F-02 — Digital Menu & Product Catalog (`menu.php` & `modules/menu/`):** Katalog 6 kategori (`Kopi-Susu`, `Classic`, `White`, `Non-Coffee`, `Signature`, `Line-Up`), live search, filter kategori/stok/best seller, modal tasting notes, penanganan harga belum dikonfirmasi (`Konfirmasi di Bar`), CRUD menu & toggle stok harian oleh Admin/Barista, serta pengajuan harga/menu ke Owner.
3. **F-03 — Informasi Promo & Operasional (`modules/schedule/` & `modules/menu/`):** Pengelolaan jadwal reguler Senin–Minggu, pengajuan jadwal khusus (event/tutup awal/libur), toggle tutup darurat sementara di dashboard, dan pengelolaan promo tervalidasi.
4. **F-04 — Dashboard Pengelola (`modules/dashboard/`):** Ringkasan metrik real-time (status toko, menu siap saji, antrean approval, jadwal konten), kontrol stok cepat barista, catatan handover shift, prakiraan jam sibuk, dan audit log terkini.
5. **F-05 — AI Content Studio (`modules/content_studio/`):** Generator draf caption IG / Story / Deskripsi Menu / Pengumuman berbasis data resmi kedai tervalidasi (server-side rule-based + dukungan opsional API Gemini jika dikonfigurasi di `.env`), live editor + metrik karakter/kata/tagar, simpan sebagai draf atau ajukan ke Owner.
6. **F-06 — Content Planner (`modules/content_planner/`):** Kalender publikasi mingguan/bulanan dengan status `Idea`, `Draft`, `Ready to Publish`, `Published`, tambah/ubah/hapus rencana konten, salin teks, dan tandai terbit manual.
7. **F-07 — KAMA AI Chatbot & Knowledge Base (`chat.php` & `modules/knowledge_base/`):** Antarmuka percakapan pelanggan dengan Quick Prompts, retrieval cerdas dari database tervalidasi (Produk, Jam Operasional, Promo, Profil Kedai, dan entri `knowledge_base` berstatus `Approved`), kepatuhan strict guardrails (anti-halusinasi, masking nomor pribadi, fallback transparan `EC-05`), riwayat chat per sesi, plus CRUD Knowledge Base & Simulator uji di dashboard.
8. **F-08 — QR Code Access (`qr.php` & `modules/qr_code/`):** Generator QR Code SVG/PNG lokal (tanpa ketergantungan API pihak ke-3) untuk meja/kasir, dynamic routing ke Hub/Menu/Chat, pencatatan hit pemindaian, dan tampilan cetak Standee Akrilik A6.
9. **F-09 — Autentikasi & Otorisasi (`login.php`, `logout.php`, `includes/auth.php`):** Login email + password (`password_hash`/`password_verify`), regenerasi session ID, CSRF token di seluruh form & endpoint POST, proteksi role per endpoint.
10. **F-10 — Validasi, Persetujuan Owner & Audit Trail (`modules/approval/`):** Antrean pengajuan perubahan (Harga, Menu Baru, Promo, Jadwal Khusus, Konten AI, Knowledge Base) dengan tampilan Diff (Nilai Lama vs Usulan Baru), aksi Approve/Reject khusus `Owner`, penyimpanan arsip versi sebelum perubahan, dan riwayat audit lengkap dengan filter & pagination.

---

## 2. Skema Database & ERD Teks (`kama_yk_db`)

```text
[users] 1 ────< * [contents]
   │ 1
   ├────< * [approval_requests] (requested_by, reviewed_by)
   ├────< * [audit_logs] (user_id)
   └────< * [shift_notes] (user_id)

[menu_categories] 1 ────< * [products]
[products]        1 ────< * [product_versions] (arsip versi lama FR-04.8)

[store_settings]  (singleton profil kedai, status darurat, guardrails AI, vault config)
[operating_hours] (jadwal reguler Senin-Minggu)
[special_schedules] (jadwal khusus per tanggal + approval_status)
[promotions]      (promo + approval_status)
[knowledge_base]  (entri KB untuk KAMA AI + approval_status)
[chat_history]    (log percakapan KAMA AI per session_id + referensi KB)
[qr_codes]        (titik meja/kasir, target_route, scan_count)
```

### Rincian Tabel Utama (`utf8mb4_unicode_ci`)
1. `users`: `id`, `name`, `email` (UNIQUE), `password_hash`, `role` (`owner`, `admin`), `job_title` (mis. Owner, Admin On-Duty, Barista Staff), `avatar_initials`, `is_active`, `created_at`, `updated_at`.
2. `store_settings`: `id`, `store_name`, `tagline`, `established_year`, `description`, `address`, `map_url`, `coordinates`, `instagram_handle`, `instagram_url`, `whatsapp_official` (NULL jika belum resmi), `is_whatsapp_confirmed`, `wifi_ssid`, `wifi_password`, `emergency_closed` (TINYINT), `emergency_reason`, `emergency_until`, `guardrail_strict_grounding`, `guardrail_block_promo`, `guardrail_mask_phone`, `guardrail_transparent_fallback`, `updated_by`, `updated_at`.
3. `menu_categories`: `id`, `slug` (UNIQUE), `name`, `icon`, `sort_order`, `is_active`.
4. `products`: `id`, `category_id` (FK), `sku`, `name`, `description`, `price` (INT NULL — NULL artinya *"Konfirmasi di Bar"*), `is_price_confirmed` (TINYINT), `extra_note`, `image_url`, `is_best_seller`, `is_available`, `is_active`, `approval_status` (`approved`, `pending`, `rejected`), `acidity_score`, `sweetness_score`, `body_score`, `created_by`, `updated_at`.
5. `product_versions`: `id`, `product_id` (FK), `snapshot_json`, `changed_by`, `change_reason`, `created_at` (untuk memenuhi `FR-04.8` penelusuran data lama).
6. `promotions`: `id`, `title`, `description`, `discount_label`, `start_date`, `end_date`, `status` (`draft`, `active`, `expired`), `approval_status` (`pending`, `approved`, `rejected`), `created_by`, `approved_by`, `created_at`, `updated_at`.
7. `operating_hours`: `id`, `day_index` (1=Senin..7=Minggu), `day_name`, `opening_time`, `closing_time`, `is_closed`, `traffic_note`, `updated_at`.
8. `special_schedules`: `id`, `title`, `schedule_type` (`extend`, `early_close`, `late_open`, `full_close`), `effective_date`, `opening_time`, `closing_time`, `reason`, `broadcast_hub`, `broadcast_ai`, `broadcast_studio`, `approval_status` (`pending`, `approved`, `rejected`), `requested_by`, `reviewed_by`, `review_notes`, `created_at`, `updated_at`.
9. `contents`: `id`, `code`, `user_id` (FK), `title`, `content_type` (`instagram_feed`, `story_pengumuman`, `deskripsi_menu`, `whatsapp_blast`), `tone`, `target_audience`, `body`, `hashtags`, `image_url`, `publish_date`, `status` (`idea`, `draft`, `ready_to_publish`, `published`), `approval_status` (`pending`, `approved`, `rejected`), `created_at`, `updated_at`.
10. `knowledge_base`: `id`, `code` (UNIQUE, mis. `KB-MNU-001`), `title`, `category` (`menu`, `operational`, `facility`, `sop`), `content`, `keywords`, `source`, `validation_status` (`pending`, `approved`, `rejected`), `effective_date`, `review_date`, `version`, `updated_by`, `updated_at`.
11. `chat_history`: `id`, `session_id`, `question`, `answer`, `matched_refs`, `response_ms`, `is_fallback`, `created_at`.
12. `approval_requests`: `id`, `request_code`, `entity_type` (`product_price`, `product_new`, `promotion`, `special_schedule`, `content`, `knowledge_base`, `store_setting`), `entity_id`, `title`, `summary`, `old_data_json`, `new_data_json`, `reason`, `status` (`pending`, `approved`, `rejected`), `requested_by` (FK), `reviewed_by` (FK), `review_notes`, `created_at`, `reviewed_at`.
13. `audit_logs`: `id`, `user_id` (FK nullable), `actor_label`, `action_type`, `entity_type`, `entity_id`, `description`, `created_at`.
14. `qr_codes`: `id`, `table_code` (UNIQUE), `table_name`, `area_name`, `target_route` (`hub`, `menu`, `chat`), `welcome_message`, `scan_count`, `status` (`active`, `inactive`), `updated_at`.
15. `shift_notes`: `id`, `user_id` (FK), `shift_label`, `note`, `created_at`.

---

## 3. Struktur Folder Proyek (`c:\xampp\htdocs\website_kampus\`)

```text
website_kampus/
├── assets/
│   ├── css/
│   │   ├── app.css              # Design tokens, custom utilities, print styles
│   │   └── tailwind-offline.css # Fallback utility CSS / atau local Tailwind bundle
│   ├── js/
│   │   ├── app.js               # Toast, modal, offline detector, CSRF fetch helper
│   │   ├── qr-svg.js            # Generator QR Code SVG murni lokal (tanpa CDN)
│   │   └── sw.js                # Service Worker ringan untuk snapshot offline EC-06
│   └── img/                     # Aset gambar lokal menu & kedai (zero external 404)
├── config/
│   ├── app.php                  # Konstanta aplikasi, base URL, API key opsional dari .env
│   └── database.php             # Koneksi PDO singleton + pembacaan .env
├── .env.example                 # Template konfigurasi environment
├── .env                         # Konfigurasi lokal XAMPP (tidak diekspos ke klien)
├── database/
│   ├── schema.sql               # DDL lengkap semua tabel + index
│   └── seed.sql                 # Data awal realistis + akun demo Owner & Admin
├── docs/
│   ├── ringkasan-kb.md
│   ├── inventaris-halaman.md
│   ├── rencana.md
│   ├── pertanyaan-terbuka.md
│   └── laporan-pengujian.md     # Diisi pada Fase 3
├── includes/
│   ├── auth.php                 # Session aman, login/logout, cek role, CSRF helper
│   ├── helpers.php              # Format Rupiah, waktu WIB, htmlspecialchars `e()`, pagination, audit log
│   ├── ai_service.php           # Engine KAMA AI (DB + KB grounded + guardrail) & Content Generator
│   ├── header.php               # Header publik & header backoffice
│   ├── sidebar.php              # Sidebar Deep Espresso responsif (desktop + mobile drawer)
│   └── footer.php               # Footer publik & backoffice + toast container
├── modules/
│   ├── dashboard/index.php      # A-02 Master Hub Overview
│   ├── menu/index.php           # A-03 Kelola Menu, Harga & Promo
│   ├── schedule/index.php       # A-04 Jam Operasional & Jadwal Khusus
│   ├── content_studio/index.php # A-05 AI Content Studio
│   ├── content_planner/index.php# A-06 Content Planner & Kalender
│   ├── approval/index.php       # A-07 Persetujuan Owner & Audit History
│   ├── knowledge_base/index.php # A-08 Knowledge Base AI & Simulator
│   ├── qr_code/index.php        # A-09 Generator QR Code Meja & Standee
│   └── settings/index.php       # A-10 Pengaturan Kedai & Manajemen Staf
├── api/
│   └── chat.php                 # Endpoint JSON AJAX untuk KAMA AI & Simulator (CSRF/rate-safe)
├── index.php                    # C-01 Public Hub & Live Status
├── menu.php                     # C-02 Digital Menu & Interactive Catalog
├── chat.php                     # C-03 KAMA AI Conversational Assistant
├── qr.php                       # Redirector QR Code Meja (?table=XX) + increment scan_count
├── login.php                    # A-01 Portal Masuk Pengelola
├── logout.php                   # Handler logout aman
└── README.md                    # Panduan instalasi XAMPP, akun demo, daftar fitur
```

---

## 4. Routing & Matriks Hak Akses per Role

| Rute / Halaman | Publik (Pelanggan) | Admin / Barista (`admin`) | Pemilik (`owner`) | Keterangan Keamanan |
|---|---|---|---|---|
| `index.php`, `menu.php`, `chat.php`, `qr.php` | Ya (Read & Chat) | Ya | Ya | Hanya menampilkan data `approval_status = 'approved'` |
| `api/chat.php` | Ya (Mode Publik) | Ya (Mode Simulator) | Ya (Mode Simulator) | Validasi input + strict guardrails server-side |
| `login.php` | Ya | Redirect Dashboard | Redirect Dashboard | `password_verify` + CSRF + `session_regenerate_id(true)` |
| `modules/dashboard/index.php` | Ditolak (`login.php`) | Ya | Ya | Toggle stok cepat, tutup darurat, handover shift |
| `modules/menu/index.php` | Ditolak | Ya (CRUD + Ajukan Harga/Promo) | Ya (Langsung/Approval) | Admin ubah harga/menu/promo → masuk `approval_requests` |
| `modules/schedule/index.php` | Ditolak | Ya (Ajukan Jadwal Khusus) | Ya | Perubahan jadwal reguler/khusus butuh approval Owner |
| `modules/content_studio/index.php` | Ditolak | Ya | Ya | Generate draf & ajukan ke Owner |
| `modules/content_planner/index.php` | Ditolak | Ya | Ya | Kelola rencana konten (`Idea`..`Published`) |
| `modules/approval/index.php` | Ditolak | Lihat Antrean & Audit (Tombol Approve/Reject disembunyikan + **diblokir di server**) | **Ya (Approve / Reject Penuh)** | Endpoint POST `approve`/`reject` wajib `require_role('owner')` (`403 Forbidden` jika Admin mencoba) |
| `modules/knowledge_base/index.php` | Ditolak | Ya (Ajukan Entri & Uji Simulator) | Ya (Langsung Approved + Kelola Guardrails) | Perubahan guardrail sensitif dibatasi ke Owner |
| `modules/qr_code/index.php` | Ditolak | Ya | Ya | Kelola titik QR meja & standee cetak |
| `modules/settings/index.php` | Ditolak | Lihat Profil & Ajukan Perubahan (CRUD Staf diblokir) | **Ya (Kelola Profil & Akun Staf)** | Endpoint kelola user/staf wajib `require_role('owner')` |

---

## 5. Rencana Pengerjaan Bertahap
1. **Fase 1 & 2A — Database & Fondasi Backend:** Buat `config/database.php`, `config/app.php`, `.env`, `database/schema.sql`, `database/seed.sql`, `includes/auth.php`, `includes/helpers.php`, `includes/ai_service.php`. Import ke MySQL XAMPP dan verifikasi jumlah baris.
2. **Fase 1B — Aset Lokal & Komponen UI Reusable:** Siapkan aset lokal di `assets/img/`, `assets/css/`, `assets/js/` (termasuk library Tailwind lokal/CSS agar jalan tanpa internet, serta generator QR lokal SVG), lalu pecah `includes/header.php`, `includes/sidebar.php`, `includes/footer.php`.
3. **Fase 1C & 2B — Halaman Publik (`index.php`, `menu.php`, `chat.php`, `qr.php`, `api/chat.php`):** Slicing fidelity tinggi sesuai Stitch + koneksi dinamis ke MySQL + dukungan mode offline `EC-06`.
4. **Fase 1D & 2C — Autentikasi & 9 Modul Dashboard Pengelola:** Bangun `login.php`, `logout.php`, dan seluruh modul `modules/*` lengkap dengan CRUD, pencarian, filter, pagination, upload gambar menu lokal, dan alur persetujuan Owner (`F-10`).
5. **Fase 3 — Verifikasi Menyeluruh:** `php -l` pada seluruh file PHP, cek skema & seed MySQL, uji browser penuh di `http://localhost/website_kampus/` untuk role Publik, Admin, dan Owner, uji negatif (akses tanpa login, Admin mencoba endpoint Approve/Staf, input kosong, CSRF), uji responsif desktop & mobile, dan dokumentasikan hasil beserta screenshot ke `docs/laporan-pengujian.md` dan `README.md`.
