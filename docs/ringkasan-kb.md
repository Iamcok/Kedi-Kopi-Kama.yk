# Ringkasan Knowledge Base — AI E-Service Terpadu Kedai Kopi `kama.yk`

Dokumen ini merangkum seluruh sumber kebenaran bisnis dari folder Knowledge Base:
- [PRD_AI_E_Service_kama_yk.md](file:///c:/xampp/htdocs/website_kampus/PRD_AI_E_Service_kama_yk.md)
- [LK12_KELOMPOK1.pdf](file:///c:/xampp/htdocs/website_kampus/LK12_KELOMPOK1.pdf)
- [design_brief_ai_e_service_kama.yk.md](file:///c:/xampp/htdocs/website_kampus/stitch_product_design_brief/stitch_product_design_brief/design_brief_ai_e_service_kama.yk.md)
- [DESIGN.md](file:///c:/xampp/htdocs/website_kampus/stitch_product_design_brief/stitch_product_design_brief/kama.yk_e_service_system/DESIGN.md)

---

## 1. Profil & Identitas Sistem
- **Nama Sistem:** AI E-Service Terpadu Kedai Kopi `kama.yk`
- **Nama Asisten AI:** KAMA AI
- **Lokus UMKM:** Kedai Kopi `kama.yk`, Tegalpanggung, Kemantren Danurejan, Kota Yogyakarta, D.I. Yogyakarta.
- **Konsep Usaha:** Kedai kopi lokal berbasis komunitas (*"Coffee, Community"* / tempat berkumpul yang tenang dan hangat di Yogyakarta).
- **Kanal Resmi:** Instagram `@KedaiKopiKama.yk`. Nomor WhatsApp pribadi pengelola **tidak boleh** ditampilkan sebelum WhatsApp Business resmi terkonfirmasi.

---

## 2. Pengguna & Hak Akses (Role)
1. **Pelanggan (Publik / Tanpa Login)**
   - Mengakses *Digital Information Hub*, *Digital Menu & Product Catalog*, informasi promo & jam operasional aktif, lokasi/peta, dan chatbot pendukung **KAMA AI** (termasuk lewat scan QR Code meja/kasir).
   - Tidak memiliki akses ke dashboard pengelola dan tidak melakukan transaksi pembayaran/checkout di website (Non-Goal MVP).
2. **Admin / Barista (Pengelola Operasional Harian, mis. Raka & Bayu)**
   - Ditunjuk oleh Pemilik untuk memperbarui ketersediaan stok harian (*In-Stock / Habis Hari Ini*), status operasional harian darurat/harian, mengajukan penambahan/perubahan produk/harga/promo/jadwal khusus, mengelola *AI Content Studio*, *Content Planner*, *Knowledge Base AI*, dan *QR Code Meja*.
   - **Batasan keras:** Perubahan harga, promo, jadwal reguler/khusus yang berdampak publik wajib berstatus `Pending Approval` dan tidak tayang ke publik sebelum disetujui Pemilik (`FR-10`).
3. **Owner / Pemilik (Penanggung Jawab Akhir, mis. Mas Hendra)**
   - Memiliki seluruh hak Admin ditambah kewenangan tunggal melakukan **validasi, persetujuan (Approve), atau penolakan (Reject)** di modul **Persetujuan Owner (F-10)** terhadap usulan harga, menu, promo, jadwal khusus, konten AI, dan entri Knowledge Base, serta pengelolaan akun staf dan pengaturan kedai.

*(Catatan PRD: Mahasiswa pengembang tidak memiliki kewenangan mengubah data bisnis setelah sistem diserahkan.)*

---

## 3. Aturan Bisnis Utama (Business Rules)
1. **Single Source of Truth & Persetujuan Pemilik (F-10 / FR-10):**
   - Tidak ada informasi harga, promo, menu baru, atau perubahan jadwal resmi yang boleh tampil di halaman publik maupun dipakai KAMA AI sebelum berstatus `Approved`.
   - Saat Admin mengajukan perubahan pada data yang sudah tayang, **data lama tetap tampil** di sisi publik (`EC-09`) sampai Owner menyetujui pengajuan tersebut.
   - Setiap pengajuan dan keputusan wajib mencatat **siapa yang mengubah/menyetujui, waktu perubahan, catatan, dan arsip versi data sebelumnya** (`FR-04.7`, `FR-04.8`, `FR-10.4`–`FR-10.6`).
2. **Aturan Harga & Katalog Menu (F-02 / EC-01 / OQ-06):**
   - Kategori resmi: `Kopi-Susu`, `Classic`, `White`, `Non-Coffee`, `Signature`, `Line-Up`.
   - Harga yang belum terbaca/terkonfirmasi resmi (seperti *Soklat* dan *Matcha-Latte* di LK12) **dilarang ditampilkan sebagai `Rp 0`** dan **dilarang dikarang**. UI wajib menampilkan label netral **"Konfirmasi di Bar"**.
   - *Kopi Susu* ditandai sebagai *Best Seller*, dan produk kopi filter (*Line-Up / V60*) diperkenalkan ke pelanggan.
   - Biaya tambahan (*Xtra Shot* 3K/4K) dan opsi kustomisasi dicatat sebagai keterangan resmi menu.
   - Toggle ketersediaan harian (*Tersedia / Habis Hari Ini*) oleh Barista aktif seketika agar pelanggan tidak memesan item yang habis (`FR-02.5`).
3. **Aturan Promo & Operasional (F-03 / EC-02 / EC-03):**
   - Data promo saat observasi awal belum ada; sistem/AI **dilarang mengarang promo fiktif** (`EC-02`). Jika belum ada promo aktif yang disetujui, halaman publik dan KAMA AI wajib menyatakan bahwa belum ada promo aktif.
   - Jam operasional dapat berubah mengikuti permintaan dan ketersediaan barista (`KM-02`). Jika ada jadwal khusus atau status tutup sementara/darurat, status harian harus memperbarui banner utama di *Public Hub* secara tegas.
4. **Aturan AI Content Generator & Content Planner (F-05 & F-06):**
   - Seluruh hasil generasi AI berstatus **Draf**, bukan publikasi otomatis (`FR-05.7`).
   - AI wajib menggunakan data menu, harga, promo, dan jam operasional yang telah divalidasi (`Approved`) dan mematuhi pedoman gaya bahasa kedai.
   - *Content Planner* memiliki 4 status resmi: `Idea`, `Draft`, `Ready to Publish`, `Published`. Penjadwalan bersifat perencanaan; publikasi ke Instagram tetap dilakukan secara **manual** oleh pengelola (`Non-Goal #6`).
5. **Aturan KAMA AI Chatbot & Guardrails (F-07 / EC-05 / EC-12 / EC-13):**
   - Chatbot bersifat fitur pendukung (*secondary*), **hanya menjawab dari data tervalidasi (`Approved`)** di database dan Knowledge Base (`FR-07.3`).
   - Jika informasi tidak ditemukan atau belum disetujui (mis. promo kosong, harga belum dikonfirmasi, reservasi online, WhatsApp pribadi), AI harus jujur menyatakan informasi belum tersedia dan mengarahkan ke barista/Instagram resmi (`FR-07.8`, `EC-05`).
   - Nomor pribadi pemilik/barista dan data sensitif internal (omzet, foto wajah, percakapan internal) dilarang keras masuk ke database AI (`Bagian B2 LK12` & `PRD 8.1`).
   - API Key layanan AI (jika terhubung LLM eksternal) wajib disimpan di sisi server, tidak pernah di frontend (`FR-09`, `PRD 8.1`).
6. **Aturan QR Code Akses Cepat (F-08):**
   - QR Code mengarah ke URL permanen *Public Hub* (dapat disertai parameter meja `?table=XX` untuk pelacakan titik duduk), sehingga pembaruan menu/harga/jam tidak mengharuskan cetak ulang QR fisik (`FR-08.4`).
7. **Non-Goals MVP:**
   - Tidak ada pembayaran digital, checkout transaksi/keranjang belanja, POS/kasir penuh, manajemen stok bahan baku/inventaris menyeluruh, integrasi kurir/delivery, atau auto-posting ke API Instagram.

---

## 4. Entitas Data Utama (dari PRD Bagian 7)
1. `User` (pengelola: Owner / Admin)
2. `Store_Information` (profil kedai, tagline, alamat, peta, IG, WA resmi bila dikonfirmasi)
3. `Menu_Category` (6 kategori menu + status aktif)
4. `Product` (produk, komposisi, harga, best seller, ketersediaan, status approval)
5. `Promotion` (promo, masa berlaku, status aktif & approval)
6. `Operating_Hours` (jadwal reguler mingguan + jadwal khusus/override harian)
7. `Content` (draf AI & rencana Content Planner: `Idea`, `Draft`, `Ready to Publish`, `Published`)
8. `Knowledge_Base` (entri pengetahuan terkurasi untuk KAMA AI + status validasi + tanggal tinjau)
9. `Chat_History` (riwayat pertanyaan & jawaban KAMA AI per sesi)
10. `Approval_History` (antrean pengajuan perubahan + arsip versi lama + log keputusan Owner)
11. `QR_Code` (daftar QR meja/kasir, rute tujuan, jumlah scan, status aktif)

---

## 5. Istilah & Kode Penting
- **EC-01:** Harga belum dikonfirmasi → tampilkan *"Konfirmasi di Bar"*, bukan `Rp 0`.
- **EC-02:** Promo belum tersedia → AI dilarang mengarang promo.
- **EC-06:** Koneksi terputus / mode offline → banner peringatan & fallback snapshot lokal (`Service Worker / localStorage`).
- **EC-11:** Kegagalan autentikasi admin → penolakan akses yang jelas & aman.
- **EC-12:** Gangguan layanan AI eksternal → fallback berbasis database/KB lokal tanpa memutus informasi utama kedai.
- **F-01 s/d F-10:** Kode fitur MVP pada PRD.
- **OQ-01 s/d OQ-17:** Daftar pertanyaan terbuka pada PRD & LK12.
