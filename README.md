# Kedi-Kopi-Kama.yk

AI E-Service Terpadu — **Kedai Kopi kama.yk** (Tegalpanggung, Kemantren Danurejan, Kota Yogyakarta).  
Platform web responsif berbasis **PHP Native (PDO)** dan **MySQL/MariaDB (XAMPP)** yang menggabungkan *Public Information Hub*, *Digital Menu Catalog*, *KAMA AI Assistant* (terintegrasi Google Gemini API + *KAMA Grounded Engine* lokal), serta *Dashboard Pengelola* dengan alur persetujuan Pemilik (*Owner Approval F-10*).

---

## Cara Instalasi di XAMPP
1. Pastikan **Apache** dan **MySQL** di XAMPP Control Panel dalam status **Running**.
2. Letakkan proyek ini pada direktori `C:\xampp\htdocs\website_kampus\`.
3. Import struktur database dan data awal via phpMyAdmin atau MySQL CLI:
   - Import `database/schema.sql`
   - Import `database/seed.sql`
4. Salin `.env.example` menjadi `.env`, sesuaikan konfigurasi database (`DB_HOST=localhost`, `DB_NAME=kama_yk_db`, `DB_USER=root`, `DB_PASS=`) dan isi `GEMINI_API_KEY` apabila ingin mengaktifkan Google Gemini API (`GEMINI_MODEL=gemini-3.5-flash-lite`).
5. Buka di browser: `http://localhost/website_kampus/`.

---

## Akun Demo Pengelola (`login.php`)
| Role | Nama | Email | Password Demo |
|---|---|---|---|
| **Owner** | Mas Hendra | `hendra@kama.yk` | `kamaDanurejan2025!` |
| **Admin On-Duty** | Raka Dananjaya | `raka@kama.yk` | `barista2025!` |
| **Barista Staff (Admin)** | Bayu Pratama | `bayu@kama.yk` | `barista2025!` |

---

## Daftar Fitur Utama (MVP PRD F-01 s/d F-10)
- **Public Hub (`index.php`):** Status operasional live (Buka / Tutup / Jam Khusus / Darurat), alamat & Maps, promo aktif tervalidasi, menu favorit, fasilitas, serta dukungan mode offline (`EC-06`).
- **Digital Menu (`menu.php`):** 6 kategori menu resmi, pencarian & filter real-time, modal *Tasting Notes*, serta penanganan harga belum dikonfirmasi (`Konfirmasi di Bar` / `EC-01`).
- **KAMA AI Assistant (`chat.php` & `backend/chat_api.php`):** Asisten percakapan berbasis Google Gemini API + data MySQL & Knowledge Base tervalidasi dengan *strict guardrails* (`EC-01`, `EC-02`, `OQ-04`) dan fallback otomatis ke mesin lokal (`EC-12`).
- **Dynamic QR Code (`qr.php` & `modules/qr_code/`):** Generator QR SVG lokal per meja & tampilan cetak Standee Akrilik A6.
- **Dashboard Pengelola (`modules/`):** Master Hub (`A-02`), Kelola Menu/Harga/Promo (`A-03`), Jam Operasional & Jadwal Khusus (`A-04`), AI Content Studio (`A-05`), Content Planner (`A-06`), Gerbang Persetujuan Owner & Audit Trail (`A-07`), Knowledge Base AI & Simulator (`A-08`), Generator QR Meja (`A-09`), dan Pengaturan Kedai & Manajemen Staf (`A-10`).
