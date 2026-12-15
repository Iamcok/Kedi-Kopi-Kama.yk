# PRODUCT REQUIREMENTS DOCUMENT (PRD)
## AI E-Service Terpadu – Kedai Kopi kama.yk

| Informasi | Keterangan |
|---|---|
| Nama Produk | AI E-Service Terpadu kama.yk |
| Nama Asisten AI | KAMA AI |
| Nama Usaha | Kedai Kopi kama.yk |
| Lokasi | Tegalpanggung, Kemantren Danurejan, Kota Yogyakarta |
| Domain | E-Commerce |
| Platform | Website responsif dan dashboard pengelola |
| Target Pengguna | Pelanggan dan pengelola kedai |
| Versi Dokumen | 1.0 |
| Status | Draft PRD |
| Dasar Pengembangan | LK12 Kelompok 1 – Pertemuan 12 |

---

# 1. Problem Statement

## 1.1 Latar Belakang Masalah

Kedai Kopi kama.yk merupakan UMKM yang mengusung konsep kedai kopi sebagai tempat berkumpul dan membangun komunitas. Saat ini, informasi kedai disampaikan melalui beberapa kanal, seperti Instagram, WhatsApp, menu cetak, dan komunikasi langsung.

Kondisi tersebut membuat pelanggan perlu mencari informasi melalui beberapa kanal berbeda untuk mengetahui menu, harga, promo, jam operasional, dan lokasi. Di sisi pengelola, pembaruan informasi masih membutuhkan koordinasi, sementara konten produk belum dipublikasikan secara rutin.

Permasalahan utama:
1. Informasi menu dan harga belum tersedia dalam satu platform digital terpadu.
2. Jam operasional dapat berubah berdasarkan permintaan dan ketersediaan barista.
3. Informasi promo belum tersedia secara konsisten.
4. WhatsApp yang digunakan masih merupakan nomor pribadi dan belum dapat ditampilkan sebagai kontak resmi.
5. Konten produk dan informasi kedai belum dipublikasikan secara rutin.
6. Pengelola membutuhkan sarana untuk memperbarui informasi secara mandiri.

## 1.2 Pihak yang Terdampak

| Pihak | Permasalahan | Dampak |
|---|---|---|
| Pelanggan | Informasi tersebar di beberapa kanal | Membutuhkan waktu lebih lama untuk menemukan informasi |
| Pelanggan | Jam operasional dapat berubah | Berisiko datang ketika kedai tutup |
| Pelanggan | Belum tersedia katalog digital terpadu | Kesulitan melihat pilihan menu dan harga |
| Pemilik kedai | Pengelolaan informasi belum terpusat | Pembaruan informasi membutuhkan koordinasi |
| Admin/barista | Perubahan informasi disampaikan secara manual | Berpotensi terjadi ketidaksesuaian informasi |
| Pengelola konten | Konten belum dipublikasikan secara rutin | Promosi dan informasi produk belum tersampaikan optimal |

## 1.3 Problem Statement Utama

Pelanggan Kedai Kopi kama.yk membutuhkan akses informasi yang cepat, terpusat, dan akurat mengenai produk serta layanan kedai. Pengelola membutuhkan sistem yang memudahkan pembaruan informasi dan penyusunan konten promosi.

Dibutuhkan platform AI E-Service Terpadu yang mengintegrasikan informasi kedai melalui website responsif, menyediakan dashboard pengelola, serta memanfaatkan AI untuk membantu penyusunan konten dan menjawab pertanyaan pelanggan berdasarkan informasi yang telah divalidasi.

## 1.4 Solusi yang Diusulkan

Mengembangkan **AI E-Service Terpadu kama.yk**, yang mencakup:
- Digital Information Hub.
- Digital Menu & Product Catalog.
- Informasi Promo dan Operasional.
- Dashboard Pengelola.
- AI Content Generator.
- Content Planner.
- KAMA AI (chatbot pendukung).
- QR Code sebagai akses langsung menuju halaman informasi kedai.

---

# 2. Target User dan User Personas

## 2.1 Target User

1. **Pelanggan kedai:** Individu yang membutuhkan informasi mengenai menu, harga, promo, jam operasional, dan lokasi Kedai Kopi kama.yk.
2. **Pengelola kedai:** Pemilik, admin, atau barista yang bertanggung jawab mengelola informasi kedai, memperbarui data, serta membuat konten promosi.

## 2.2 User Persona 1 – Pelanggan

| Aspek | Deskripsi |
|---|---|
| Nama | Dinda |
| Usia | 21 tahun |
| Pekerjaan | Mahasiswa |
| Tujuan | Mengetahui informasi kedai sebelum berkunjung |
| Kebutuhan | Menu digital, harga, promo, jam operasional, dan lokasi |
| Kebiasaan | Mengakses informasi melalui smartphone dan media sosial |
| Pain Points | Harus membuka beberapa kanal untuk mendapatkan informasi kedai |

**Goals:**
- Menemukan informasi kedai dalam satu halaman.
- Melihat menu dan harga tanpa harus bertanya langsung.
- Memastikan kedai beroperasi sebelum berkunjung.
- Menemukan lokasi kedai dengan mudah.

**Needs:**
- Website yang mudah diakses melalui QR Code.
- Tampilan informasi sederhana dan mudah dipahami.
- Informasi yang akurat dan diperbarui.

## 2.3 User Persona 2 – Pengelola Kedai

| Aspek | Deskripsi |
|---|---|
| Nama | Raka |
| Usia | 28 tahun |
| Pekerjaan | Pengelola kedai |
| Tujuan | Mengelola informasi dan promosi kedai secara terpusat |
| Kebutuhan | Dashboard, pengelolaan menu, harga, jam operasional, dan pembuatan konten |
| Kebiasaan | Mengelola informasi kedai melalui perangkat digital |
| Pain Points | Pembaruan informasi membutuhkan koordinasi dan konten belum dibuat rutin |

**Goals:**
- Memperbarui informasi kedai secara mandiri.
- Memastikan informasi sesuai kondisi terbaru.
- Membuat konten promosi lebih efisien.
- Mengelola perencanaan publikasi konten.

**Needs:**
- Dashboard pengelola.
- Fitur pengelolaan informasi.
- AI Content Generator.
- Content Planner.
- Sistem validasi dan persetujuan informasi.

---

# 3. Goals dan Non-Goals

## 3.1 Product Goals

1. Menyediakan satu platform terpusat untuk informasi Kedai Kopi kama.yk.
2. Mempermudah pelanggan mengakses menu, harga, promo, jam operasional, dan lokasi.
3. Mempermudah pengelola memperbarui informasi melalui dashboard.
4. Membantu pengelola menghasilkan draf konten promosi menggunakan AI.
5. Membantu pengelola merencanakan publikasi melalui Content Planner.
6. Menyediakan chatbot KAMA AI untuk menjawab pertanyaan berdasarkan informasi tervalidasi.
7. Mempermudah akses pelanggan melalui QR Code.
8. Menjaga keakuratan informasi dan keamanan data usaha.

## 3.2 Non-Goals

Hal-hal berikut tidak menjadi tujuan pengembangan MVP:
1. Menyediakan sistem pembayaran digital.
2. Menyediakan transaksi pembelian langsung melalui website.
3. Menyediakan sistem kasir atau Point of Sale (POS).
4. Menyediakan manajemen stok dan inventaris secara menyeluruh.
5. Menyediakan layanan pengiriman atau integrasi kurir.
6. Melakukan publikasi konten Instagram secara otomatis.
7. Menggunakan AI untuk menentukan harga, promo, atau kebijakan usaha.
8. Mengumpulkan data pribadi pelanggan yang tidak diperlukan.
9. Menggantikan peran pemilik atau pengelola dalam menyetujui informasi bisnis.

---

# 4. User Stories

| ID | Sebagai | Saya ingin | Supaya |
|---|---|---|---|
| US-01 | Pelanggan | Mengakses informasi kedai melalui satu halaman digital | Saya tidak perlu mencari informasi dari banyak kanal |
| US-02 | Pelanggan | Melihat daftar menu dan kategorinya | Saya dapat mengetahui pilihan produk |
| US-03 | Pelanggan | Melihat harga setiap menu | Saya dapat mempertimbangkan pilihan sebelum membeli |
| US-04 | Pelanggan | Melihat informasi promo | Saya mengetahui penawaran yang sedang berlaku |
| US-05 | Pelanggan | Mengetahui jam operasional dan status kedai | Saya dapat memastikan waktu kunjungan |
| US-06 | Pelanggan | Melihat alamat dan peta lokasi | Saya dapat menemukan lokasi kedai |
| US-07 | Pelanggan | Bertanya kepada KAMA AI | Saya memperoleh jawaban mengenai informasi kedai |
| US-08 | Pelanggan | Mengakses halaman melalui QR Code | Saya dapat membuka informasi tanpa mengetik alamat website |
| US-09 | Pengelola | Menambahkan dan memperbarui informasi menu | Informasi produk sesuai kondisi kedai |
| US-10 | Pengelola | Memperbarui harga dan promo | Pelanggan memperoleh informasi terbaru |
| US-11 | Pengelola | Memperbarui jam operasional | Pelanggan mengetahui perubahan jadwal |
| US-12 | Pengelola | Menggunakan AI Content Generator | Saya dapat membuat draf konten lebih cepat |
| US-13 | Pengelola | Mengatur jadwal konten melalui Content Planner | Saya dapat merencanakan publikasi |
| US-14 | Pemilik | Menyetujui perubahan informasi | Informasi yang dipublikasikan tetap akurat |
| US-15 | Admin | Melihat riwayat pembaruan informasi | Saya dapat mengetahui perubahan data sebelumnya |

---

# 5. Daftar Fitur

## 5.1 MVP

| ID | Fitur | Deskripsi | Prioritas |
|---|---|---|---|
| F-01 | Digital Information Hub | Menyediakan informasi utama kedai dalam satu halaman | Must Have |
| F-02 | Digital Menu & Product Catalog | Menampilkan kategori, produk, komposisi, dan harga | Must Have |
| F-03 | Informasi Promo dan Operasional | Menampilkan promo, jam operasional, dan status kedai | Must Have |
| F-04 | Dashboard Pengelola | Mengelola informasi kedai melalui satu platform | Must Have |
| F-05 | AI Content Generator | Membantu menghasilkan draf konten promosi | Must Have |
| F-06 | Content Planner | Membantu menyusun rencana dan jadwal konten | Must Have |
| F-07 | KAMA AI Chatbot | Menjawab pertanyaan berdasarkan data tervalidasi | Must Have |
| F-08 | QR Code Access | Mengarahkan pelanggan ke halaman informasi | Must Have |
| F-09 | Autentikasi Admin | Membatasi akses dashboard pengelola | Must Have |
| F-10 | Validasi dan Persetujuan Informasi | Memastikan data yang ditampilkan telah disetujui | Must Have |

## 5.2 V2

| ID | Fitur | Deskripsi | Prioritas |
|---|---|---|---|
| F-11 | Analitik Pengunjung | Menampilkan jumlah pengunjung halaman informasi | Nice to Have |
| F-12 | Analitik Pertanyaan AI | Menampilkan pertanyaan pelanggan yang sering diajukan | Nice to Have |
| F-13 | Pengelolaan Konten Lanjutan | Menambahkan pengelompokan dan filter konten | Nice to Have |
| F-14 | Notifikasi Perubahan Informasi | Memberikan pemberitahuan ketika informasi diperbarui | Nice to Have |
| F-15 | Rekomendasi Menu | Memberikan rekomendasi berdasarkan kategori atau preferensi pelanggan | Nice to Have |

## 5.3 Nanti (Future Development)

| ID | Fitur | Deskripsi |
|---|---|---|
| F-16 | Integrasi Pemesanan Online | Memungkinkan pelanggan melakukan pemesanan melalui platform |
| F-17 | Integrasi WhatsApp Business | Menghubungkan platform dengan kontak bisnis resmi |
| F-18 | Integrasi Pembayaran Digital | Mendukung pembayaran melalui metode digital |
| F-19 | Integrasi Media Sosial | Mendukung pengelolaan dan publikasi konten melalui media sosial |
| F-20 | Sistem Loyalitas Pelanggan | Menyediakan program poin atau reward pelanggan |

**Catatan:** Fitur V2 dan Nanti bukan bagian dari kriteria penyelesaian MVP.

---

# 6. Functional Requirements Detail per Fitur MVP

## 6.1 F-01: Digital Information Hub

**Deskripsi:** Halaman utama yang menjadi pusat informasi digital Kedai Kopi kama.yk.

| ID | Requirement | Kriteria Penerimaan |
|---|---|---|
| FR-01.1 | Sistem menampilkan nama dan identitas kedai | Nama kedai terlihat pada halaman utama |
| FR-01.2 | Sistem menampilkan informasi singkat kedai | Pelanggan dapat membaca profil |
| FR-01.3 | Sistem menyediakan akses menuju menu digital | Pelanggan dapat membuka halaman menu |
| FR-01.4 | Sistem menampilkan informasi operasional | Jam operasional dan status dapat dilihat |
| FR-01.5 | Sistem menyediakan informasi lokasi | Alamat dan tautan peta dapat diakses |
| FR-01.6 | Sistem menyediakan akses Instagram resmi | Pelanggan dapat membuka @KedaiKopiKama.yk |

**Business Rules:**
- Informasi hanya ditampilkan setelah divalidasi.
- Status buka/tutup mengikuti pembaruan pengelola.
- Informasi yang belum dikonfirmasi tidak boleh ditampilkan sebagai informasi resmi.

## 6.2 F-02: Digital Menu & Product Catalog

**Deskripsi:** Katalog digital untuk menampilkan produk dan harga kedai.

| ID | Requirement | Kriteria Penerimaan |
|---|---|---|
| FR-02.1 | Sistem menampilkan kategori menu | Kategori dapat dibuka pelanggan |
| FR-02.2 | Sistem menampilkan nama produk | Setiap produk memiliki nama |
| FR-02.3 | Sistem menampilkan komposisi singkat jika tersedia | Komposisi dapat dibaca |
| FR-02.4 | Sistem menampilkan harga yang telah dikonfirmasi | Harga sesuai data resmi |
| FR-02.5 | Sistem menampilkan status ketersediaan | Produk dapat ditandai tersedia/tidak tersedia |
| FR-02.6 | Admin dapat menambahkan produk | Produk baru dapat disimpan |
| FR-02.7 | Admin dapat mengubah informasi produk | Perubahan dapat diajukan untuk persetujuan |
| FR-02.8 | Admin dapat menonaktifkan produk | Produk tidak ditampilkan sebagai menu aktif |

**Kategori menu berdasarkan dokumen:**
- Kopi-Susu.
- Classic.
- White.
- Non-Coffee.
- Signature.
- Line-Up.

**Business Rules:**
- Nama, komposisi, dan harga mengacu pada menu cetak resmi.
- Harga yang belum terbaca atau belum dikonfirmasi tidak boleh ditampilkan.
- Kopi susu dapat ditampilkan sebagai produk best seller berdasarkan informasi wawancara.
- Perubahan menu harus melalui persetujuan pemilik.

## 6.3 F-03: Informasi Promo dan Operasional

**Deskripsi:** Fitur untuk menampilkan promo dan informasi operasional kedai.

| ID | Requirement | Kriteria Penerimaan |
|---|---|---|
| FR-03.1 | Sistem menampilkan promo aktif | Promo yang berlaku dapat dilihat |
| FR-03.2 | Sistem menampilkan masa berlaku promo | Tanggal mulai dan berakhir terlihat jika tersedia |
| FR-03.3 | Admin dapat menambahkan promo | Data promo dapat disimpan |
| FR-03.4 | Admin dapat mengubah promo | Perubahan dapat diajukan untuk persetujuan |
| FR-03.5 | Sistem menampilkan jam operasional | Pelanggan dapat melihat jadwal |
| FR-03.6 | Admin dapat memperbarui jam operasional | Perubahan jadwal dapat disimpan |
| FR-03.7 | Sistem menyediakan status operasional harian | Status buka, tutup, atau jam khusus dapat ditampilkan |

**Business Rules:**
- Promo yang belum tersedia tidak boleh dibuat oleh AI.
- Promo hanya ditampilkan setelah dikonfirmasi pengelola.
- Perubahan jam operasional harus diperbarui admin.
- Sistem tidak boleh mengasumsikan kedai sedang buka jika terdapat perubahan jadwal khusus.

## 6.4 F-04: Dashboard Pengelola

**Deskripsi:** Dashboard untuk pemilik atau admin dalam mengelola informasi kedai.

| ID | Requirement | Kriteria Penerimaan |
|---|---|---|
| FR-04.1 | Sistem menyediakan halaman login | Pengelola dapat masuk menggunakan akun terdaftar |
| FR-04.2 | Sistem membatasi akses dashboard | Pengguna tanpa autentikasi tidak dapat membuka dashboard |
| FR-04.3 | Sistem menyediakan pengelolaan menu | Admin dapat menambah, mengubah, dan menonaktifkan menu |
| FR-04.4 | Sistem menyediakan pengelolaan promo | Admin dapat mengelola informasi promo |
| FR-04.5 | Sistem menyediakan pengelolaan jam operasional | Admin dapat mengubah jadwal dan status harian |
| FR-04.6 | Sistem menyediakan mekanisme persetujuan | Pemilik dapat menyetujui atau menolak perubahan |
| FR-04.7 | Sistem menyimpan riwayat perubahan | Perubahan memiliki catatan waktu dan sumber |
| FR-04.8 | Sistem menyimpan versi data sebelumnya | Data lama dapat ditelusuri |

**Business Rules:**
- Pemilik merupakan penanggung jawab akhir informasi usaha.
- Admin yang ditunjuk pemilik dapat melakukan pembaruan.
- Mahasiswa pengembang tidak memiliki kewenangan mengubah data bisnis setelah sistem diserahkan.
- Perubahan yang belum disetujui tidak boleh dipublikasikan.

## 6.5 F-05: AI Content Generator

**Deskripsi:** Fitur AI untuk membantu pengelola membuat draf konten promosi dan informasi kedai.

| ID | Requirement | Kriteria Penerimaan |
|---|---|---|
| FR-05.1 | Sistem menyediakan input topik konten | Pengelola dapat memasukkan topik |
| FR-05.2 | Sistem menyediakan pilihan jenis konten | Pengelola dapat memilih caption, pengumuman, atau deskripsi produk |
| FR-05.3 | AI menghasilkan draf konten | Draf ditampilkan berdasarkan input |
| FR-05.4 | AI menggunakan data usaha tervalidasi | Konten sesuai informasi resmi |
| FR-05.5 | Pengelola dapat mengedit draf | Draf dapat diubah manual |
| FR-05.6 | Pengelola dapat menyimpan draf | Draf dapat disimpan |
| FR-05.7 | Sistem memberikan status draf | Konten tidak otomatis dipublikasikan |

**Business Rules:**
- AI tidak boleh mengarang harga, promo, alamat, atau informasi produk.
- Gaya bahasa mengikuti arahan pemilik kedai.
- Seluruh hasil AI merupakan draf.
- Konten harus diperiksa dan disetujui sebelum dipublikasikan.

## 6.6 F-06: Content Planner

**Deskripsi:** Fitur untuk membantu pengelola merencanakan konten yang akan dipublikasikan.

| ID | Requirement | Kriteria Penerimaan |
|---|---|---|
| FR-06.1 | Sistem menampilkan daftar rencana konten | Pengelola dapat melihat konten |
| FR-06.2 | Pengelola dapat membuat rencana konten | Data rencana dapat disimpan |
| FR-06.3 | Pengelola dapat menentukan tanggal publikasi | Tanggal dapat dipilih |
| FR-06.4 | Sistem menyediakan status konten | Status dapat diubah |
| FR-06.5 | Sistem menampilkan kalender konten | Rencana dapat dilihat berdasarkan tanggal |

**Status konten:**
1. Idea.
2. Draft.
3. Ready to Publish.
4. Published.

**Business Rules:**
- Penjadwalan berfungsi sebagai alat perencanaan.
- Sistem tidak melakukan publikasi otomatis.
- Publikasi tetap dilakukan secara manual oleh pengelola.

## 6.7 F-07: KAMA AI Chatbot

**Deskripsi:** Chatbot pendukung untuk menjawab pertanyaan pelanggan mengenai informasi Kedai Kopi kama.yk.

| ID | Requirement | Kriteria Penerimaan |
|---|---|---|
| FR-07.1 | Sistem menyediakan antarmuka percakapan | Pelanggan dapat mengirim pertanyaan |
| FR-07.2 | AI memahami pertanyaan terkait kedai | Pertanyaan dapat diproses |
| FR-07.3 | AI mengambil jawaban dari data tervalidasi | Jawaban sesuai database |
| FR-07.4 | AI menjawab pertanyaan menu | Jawaban berdasarkan katalog |
| FR-07.5 | AI menjawab pertanyaan harga | Jawaban berdasarkan harga resmi |
| FR-07.6 | AI menjawab pertanyaan operasional | Jawaban berdasarkan jadwal terbaru |
| FR-07.7 | AI memberikan informasi lokasi | Jawaban berdasarkan alamat resmi |
| FR-07.8 | AI tidak membuat informasi yang tidak tersedia | Sistem menyampaikan bahwa informasi belum tersedia |

**Contoh perilaku AI:**
- Pertanyaan harga dijawab berdasarkan katalog yang telah divalidasi.
- Jika promo belum tersedia, AI menyampaikan bahwa informasi promo belum tersedia.
- Jika nomor WhatsApp resmi belum dikonfirmasi, AI tidak memberikan nomor pribadi.
- Jika jam operasional belum diperbarui, AI menyampaikan bahwa jadwal perlu dikonfirmasi kepada pengelola.

**Business Rules:**
- Chatbot merupakan fitur pendukung.
- AI hanya menjawab berdasarkan informasi tervalidasi.
- AI tidak boleh membuat asumsi mengenai informasi bisnis.
- Informasi yang tidak tersedia harus dinyatakan secara transparan.

## 6.8 F-08: QR Code Access

**Deskripsi:** QR Code menjadi akses langsung menuju halaman informasi digital dan menu kedai.

| ID | Requirement | Kriteria Penerimaan |
|---|---|---|
| FR-08.1 | Sistem menyediakan QR Code | QR Code dapat dibuat berdasarkan tautan halaman |
| FR-08.2 | QR Code mengarah ke halaman informasi | Pemindaian membuka halaman yang benar |
| FR-08.3 | Halaman dapat dibuka melalui smartphone | Tampilan responsif |
| FR-08.4 | QR Code tetap berfungsi ketika informasi diperbarui | Tautan tujuan tidak berubah |

**Business Rules:**
- QR Code dibuat setelah tautan resmi halaman ditetapkan.
- QR Code diuji sebelum dicetak.
- Perubahan informasi tidak mengharuskan pencetakan ulang selama tautan tujuan tetap sama.

## 6.9 F-09: Autentikasi Admin

**Deskripsi:** Fitur untuk memastikan hanya pengguna berwenang yang dapat mengakses dashboard.

| ID | Requirement | Kriteria Penerimaan |
|---|---|---|
| FR-09.1 | Sistem menyediakan login | Pengguna dapat masuk dengan akun terdaftar |
| FR-09.2 | Sistem memverifikasi identitas pengguna | Akun tidak valid ditolak |
| FR-09.3 | Sistem membatasi akses halaman pengelolaan | Pengunjung umum tidak dapat mengakses dashboard |
| FR-09.4 | Sistem menyediakan logout | Pengguna dapat mengakhiri sesi |

**Business Rules:**
- Akun pengelola hanya diberikan kepada pihak yang ditunjuk.
- Kredensial tidak boleh dibagikan secara publik.
- Kunci API AI harus disimpan di sisi server.

## 6.10 F-10: Validasi dan Persetujuan Informasi

**Deskripsi:** Mekanisme untuk memastikan informasi bisnis yang dipublikasikan telah diperiksa dan disetujui.

| ID | Requirement | Kriteria Penerimaan |
|---|---|---|
| FR-10.1 | Sistem menyediakan status pengajuan perubahan | Perubahan ditandai menunggu persetujuan |
| FR-10.2 | Pemilik dapat menyetujui perubahan | Data berstatus disetujui |
| FR-10.3 | Pemilik dapat menolak perubahan | Data tidak dipublikasikan |
| FR-10.4 | Sistem mencatat pihak yang melakukan perubahan | Identitas pengelola tercatat |
| FR-10.5 | Sistem mencatat waktu perubahan | Tanggal dan waktu tersimpan |
| FR-10.6 | Sistem menyimpan versi sebelumnya | Riwayat data dapat ditelusuri |

**Alur validasi:**
1. Admin mengajukan perubahan informasi.
2. Sistem menyimpan perubahan dengan status `Pending Approval`.
3. Pemilik memeriksa informasi.
4. Pemilik menyetujui atau menolak perubahan.
5. Jika disetujui, informasi terbaru ditampilkan kepada pelanggan.
6. Sistem menyimpan versi data sebelumnya sebagai arsip.

---

# 7. Sketsa Data Model

Data model dirancang untuk mendukung pengelolaan informasi usaha, akses pelanggan, dan penggunaan AI.

## 7.1 Entitas dan Field Kunci

### A. User

| Field | Tipe Data | Keterangan |
|---|---|---|
| user_id | UUID | Primary Key |
| name | VARCHAR | Nama pengguna |
| email | VARCHAR | Email akun |
| password_hash | VARCHAR | Password dalam bentuk hash |
| role | ENUM | Owner / Admin |
| created_at | DATETIME | Waktu pembuatan akun |
| updated_at | DATETIME | Waktu pembaruan |

### B. Store_Information

| Field | Tipe Data | Keterangan |
|---|---|---|
| store_id | UUID | Primary Key |
| store_name | VARCHAR | Nama kedai |
| description | TEXT | Deskripsi kedai |
| tagline | VARCHAR | Tagline kedai |
| address | TEXT | Alamat kedai |
| map_url | TEXT | Tautan peta |
| instagram_url | TEXT | Akun Instagram resmi |
| whatsapp_url | TEXT | Kontak resmi jika dikonfirmasi |
| updated_at | DATETIME | Waktu pembaruan |

### C. Menu_Category

| Field | Tipe Data | Keterangan |
|---|---|---|
| category_id | UUID | Primary Key |
| category_name | VARCHAR | Nama kategori |
| description | TEXT | Deskripsi kategori |
| is_active | BOOLEAN | Status kategori |

### D. Product

| Field | Tipe Data | Keterangan |
|---|---|---|
| product_id | UUID | Primary Key |
| category_id | UUID | Foreign Key |
| product_name | VARCHAR | Nama produk |
| description | TEXT | Komposisi/deskripsi |
| price | DECIMAL | Harga produk |
| availability_status | BOOLEAN | Ketersediaan produk |
| approval_status | ENUM | Pending / Approved / Rejected |
| updated_at | DATETIME | Waktu pembaruan |

### E. Promotion

| Field | Tipe Data | Keterangan |
|---|---|---|
| promotion_id | UUID | Primary Key |
| promotion_name | VARCHAR | Nama promo |
| description | TEXT | Deskripsi promo |
| start_date | DATE | Tanggal mulai |
| end_date | DATE | Tanggal berakhir |
| status | ENUM | Draft / Active / Expired |
| approval_status | ENUM | Pending / Approved / Rejected |

### F. Operating_Hours

| Field | Tipe Data | Keterangan |
|---|---|---|
| schedule_id | UUID | Primary Key |
| day | VARCHAR | Hari operasional |
| opening_time | TIME | Jam buka |
| closing_time | TIME | Jam tutup |
| special_status | ENUM | Normal / Closed / Special Hours |
| effective_date | DATE | Tanggal berlaku |
| updated_at | DATETIME | Waktu pembaruan |

### G. Content

| Field | Tipe Data | Keterangan |
|---|---|---|
| content_id | UUID | Primary Key |
| user_id | UUID | Foreign Key |
| title | VARCHAR | Judul konten |
| content_type | ENUM | Caption / Announcement / Product Description |
| content_body | TEXT | Isi konten |
| publish_date | DATETIME | Rencana publikasi |
| status | ENUM | Idea / Draft / Ready to Publish / Published |
| created_at | DATETIME | Waktu pembuatan |

### H. Chat_History

| Field | Tipe Data | Keterangan |
|---|---|---|
| chat_id | UUID | Primary Key |
| session_id | UUID | Identitas sesi percakapan |
| question | TEXT | Pertanyaan pelanggan |
| answer | TEXT | Jawaban AI |
| created_at | DATETIME | Waktu percakapan |

### I. Knowledge_Base

| Field | Tipe Data | Keterangan |
|---|---|---|
| knowledge_id | UUID | Primary Key |
| title | VARCHAR | Judul informasi |
| category | VARCHAR | Kategori pengetahuan |
| content | TEXT | Isi informasi |
| source | VARCHAR | Sumber informasi |
| validation_status | ENUM | Pending / Approved / Rejected |
| effective_date | DATE | Tanggal mulai berlaku |
| review_date | DATE | Tanggal peninjauan |
| updated_at | DATETIME | Waktu pembaruan |

### J. Approval_History

| Field | Tipe Data | Keterangan |
|---|---|---|
| approval_id | UUID | Primary Key |
| user_id | UUID | Foreign Key |
| entity_type | VARCHAR | Jenis data yang diubah |
| entity_id | UUID | ID data yang diubah |
| approval_status | ENUM | Pending / Approved / Rejected |
| approved_by | UUID | Pemilik yang menyetujui |
| notes | TEXT | Catatan persetujuan |
| created_at | DATETIME | Waktu pengajuan |
| updated_at | DATETIME | Waktu keputusan |

### K. QR_Code

| Field | Tipe Data | Keterangan |
|---|---|---|
| qr_id | UUID | Primary Key |
| destination_url | TEXT | Tautan halaman tujuan |
| qr_image_url | TEXT | Lokasi file QR Code |
| status | ENUM | Active / Inactive |
| created_at | DATETIME | Waktu pembuatan |

## 7.2 Relasi Antarentitas

| Relasi | Hubungan |
|---|---|
| User – Content | One to Many |
| Menu_Category – Product | One to Many |
| User – Approval_History | One to Many |
| Store_Information – Operating_Hours | One to Many |
| Product – Approval_History | One to Many secara konseptual |
| Promotion – Approval_History | One to Many secara konseptual |
| Knowledge_Base – Chatbot | Knowledge Base menjadi sumber jawaban AI |
| QR_Code – Store_Information | QR Code mengarahkan ke halaman informasi kedai |

**Catatan:** Struktur data merupakan rancangan awal. Relasi, penyimpanan versi data, dan persetujuan lintas entitas perlu disesuaikan dengan arsitektur teknis yang dipilih.

---

# 8. Edge Cases and Failure States

| ID | Kondisi | Potensi Masalah | Expected System Behavior |
|---|---|---|---|
| EC-01 | Harga belum dikonfirmasi | Harga tidak akurat | Sistem tidak menampilkan harga sebelum disetujui |
| EC-02 | Promo belum tersedia | AI mengarang promo | Sistem menyampaikan bahwa promo belum tersedia |
| EC-03 | Jam operasional berubah mendadak | Jadwal salah | Admin memperbarui status operasional harian |
| EC-04 | Informasi menu belum lengkap | Informasi produk tidak utuh | Sistem hanya menampilkan informasi yang tersedia |
| EC-05 | AI tidak menemukan jawaban | Jawaban tidak relevan | AI menyampaikan informasi belum tersedia |
| EC-06 | Koneksi internet terputus | Halaman tidak dapat dimuat | Sistem menampilkan pesan koneksi bermasalah |
| EC-07 | Admin memasukkan data kosong | Data tidak lengkap | Sistem memvalidasi kolom wajib |
| EC-08 | Admin salah memasukkan harga | Harga tidak akurat | Sistem meminta pemeriksaan sebelum persetujuan |
| EC-09 | Pemilik belum menyetujui perubahan | Data baru belum tervalidasi | Data lama tetap ditampilkan |
| EC-10 | QR Code tidak dapat dipindai | Halaman tidak dapat diakses | QR Code diperiksa dan dibuat ulang jika diperlukan |
| EC-11 | Login admin gagal | Dashboard tidak dapat diakses | Sistem menampilkan pesan kesalahan |
| EC-12 | API AI mengalami gangguan | Chatbot dan generator tidak berfungsi | Sistem menampilkan pesan gangguan; informasi non-AI tetap tersedia |
| EC-13 | AI menggunakan data lama | Jawaban tidak sesuai | Sistem hanya menggunakan data yang disetujui dan masih berlaku |
| EC-14 | Tautan Instagram tidak dapat dibuka | Pelanggan gagal mengakses media sosial | Informasi lain tetap tersedia |

## 8.1 Failure State Prioritas

### 1. Kesalahan Informasi Bisnis
Informasi harga, promo, dan jam operasional yang salah dapat menimbulkan ketidaknyamanan bagi pelanggan.

Penanganan:
- Menggunakan mekanisme persetujuan.
- Menyimpan riwayat perubahan.
- Menampilkan informasi yang telah divalidasi.

### 2. AI Menghasilkan Informasi yang Tidak Sesuai
AI berpotensi memberikan informasi yang tidak tersedia dalam database.

Penanganan:
- Menggunakan sumber pengetahuan tervalidasi.
- Memberikan batasan jawaban AI.
- Menyediakan respons ketika informasi tidak ditemukan.

### 3. Gangguan Sistem
Website atau layanan AI dapat mengalami gangguan.

Penanganan:
- Menampilkan pesan kesalahan.
- Memisahkan fungsi informasi utama dari layanan AI.
- Menyediakan mekanisme pemulihan layanan.

### 4. Kebocoran Data
Dokumen yang mengandung informasi pribadi dapat masuk ke sistem.

Penanganan:
- Hanya menggunakan informasi publik usaha.
- Menghapus data pribadi sebelum dokumen diunggah.
- Membatasi akses dashboard.
- Menyimpan API Key di sisi server.
- Meminta persetujuan tertulis pemilik untuk penggunaan data usaha.

---

# 9. Success Metrics

Target berikut merupakan usulan awal untuk pengujian MVP, bukan hasil implementasi.

## 9.1 Product Metrics

| ID | Metric | Indikator Keberhasilan | Target Awal |
|---|---|---|---|
| SM-01 | Keberhasilan akses informasi | Pelanggan berhasil membuka halaman | Minimal 95% pengujian berhasil |
| SM-02 | Kelengkapan informasi menu | Menu yang disetujui tampil sesuai data resmi | 100% |
| SM-03 | Akurasi informasi harga | Harga sesuai data resmi | 100% |
| SM-04 | Akurasi informasi operasional | Jadwal sesuai pembaruan pengelola | 100% |
| SM-05 | Keberhasilan akses QR Code | QR Code mengarah ke halaman informasi | Minimal 95% pengujian berhasil |
| SM-06 | Keberhasilan autentikasi | Akun valid dapat login dan akses tidak sah ditolak | 100% skenario pengujian |
| SM-07 | Keberhasilan AI Content Generator | AI menghasilkan draf berdasarkan input | Minimal 90% pengujian berhasil |
| SM-08 | Akurasi jawaban KAMA AI | Jawaban sesuai informasi tervalidasi | Minimal 90% pengujian |
| SM-09 | Penanganan informasi tidak tersedia | AI tidak mengarang informasi | 100% skenario pengujian |
| SM-10 | Pengelolaan konten | Pengelola dapat membuat dan mengubah status konten | 100% skenario pengujian |

## 9.2 User Experience Metrics

| Metric | Cara Pengukuran | Target Awal |
|---|---|---|
| Kemudahan penggunaan | Pengujian tugas kepada pengguna | Minimal 80% pengguna menyelesaikan tugas tanpa bantuan |
| Kecepatan akses | Pengujian waktu pemuatan halaman | Maksimal 3 detik pada kondisi pengujian yang ditetapkan |
| Kepuasan pelanggan | Kuesioner setelah pengujian | Minimal 80% responden memberikan penilaian positif |
| Kemudahan pengelolaan | Pengujian dashboard kepada admin | Seluruh tugas utama dapat diselesaikan |

## 9.3 Business Metrics

| Metric | Tujuan Pengukuran |
|---|---|
| Jumlah akses halaman informasi | Mengukur penggunaan Digital Information Hub |
| Jumlah pemindaian QR Code | Mengukur pemanfaatan akses digital |
| Jumlah penggunaan KAMA AI | Mengukur penggunaan chatbot |
| Jumlah draf konten yang dibuat | Mengukur pemanfaatan AI Content Generator |
| Jumlah konten yang direncanakan | Mengukur penggunaan Content Planner |
| Frekuensi pembaruan informasi | Mengukur aktivitas pengelolaan informasi |

**Catatan pengukuran:**
- Target persentase perlu diuji menggunakan skenario dan jumlah sampel yang ditentukan.
- Akurasi informasi bisnis wajib mencapai 100% pada data yang telah disetujui.
- AI diuji menggunakan pertanyaan yang memiliki jawaban resmi dan pertanyaan yang jawabannya tidak tersedia.
- Business metrics digunakan untuk evaluasi setelah sistem mulai digunakan, bukan sebagai satu-satunya syarat kelulusan MVP.

---

# 10. Open Questions

Pertanyaan berikut belum dapat dipastikan berdasarkan hasil observasi dan perlu dijawab sebelum implementasi fitur terkait.

| ID | Area | Pertanyaan Terbuka | Dampak Jika Belum Terjawab |
|---|---|---|---|
| OQ-01 | Tagline | Apakah tagline resmi kedai adalah "Merajut Asa", "Merajut Juta Asa", atau versi lainnya? | Identitas usaha berpotensi tidak konsisten |
| OQ-02 | Operasional | Apakah jam operasional dimulai pukul 06.30 atau 18.30? | Jadwal website belum dapat dipastikan |
| OQ-03 | Operasional | Bagaimana jadwal operasional reguler untuk setiap hari? | Jadwal mingguan belum dapat dikonfigurasi |
| OQ-04 | Kontak | Apakah pemilik sudah memiliki nomor WhatsApp Business resmi? | Kontak WhatsApp belum dapat diaktifkan |
| OQ-05 | Pemesanan | Apakah kedai menerima reservasi, takeaway, dan delivery? Jika iya, bagaimana prosedurnya? | Informasi pemesanan belum dapat ditentukan |
| OQ-06 | Menu | Berapa harga resmi produk Soklat dan Matcha-Latte? | Harga kedua produk belum dapat ditampilkan |
| OQ-07 | Menu | Bagaimana daftar lengkap produk beserta komposisi dan harga terbaru? | Katalog belum dapat diisi lengkap |
| OQ-08 | Promo | Apakah kedai memiliki promo aktif atau program promosi tertentu? | Informasi promo belum dapat ditampilkan |
| OQ-09 | Branding | Bagaimana pedoman gaya bahasa dan klaim yang boleh digunakan AI? | AI belum memiliki pedoman konten final |
| OQ-10 | Persetujuan | Siapa admin yang ditunjuk pemilik untuk memperbarui data? | Hak akses pengelola belum dapat ditetapkan |
| OQ-11 | Persetujuan | Apakah pemilik harus menyetujui seluruh perubahan atau hanya perubahan tertentu? | Alur persetujuan belum dapat dikonfigurasi final |
| OQ-12 | Teknologi | Framework, database, dan layanan AI apa yang akan digunakan? | Arsitektur teknis belum dapat ditetapkan |
| OQ-13 | AI | Apakah chatbot dan Content Generator menggunakan layanan AI yang sama? | Integrasi AI belum dapat ditentukan |
| OQ-14 | Data | Berapa lama riwayat percakapan pelanggan akan disimpan? | Kebijakan retensi data belum dapat ditetapkan |
| OQ-15 | QR Code | Apa tautan permanen website yang akan digunakan untuk QR Code? | QR Code belum dapat dibuat dan diuji final |
| OQ-16 | Deployment | Di mana website dan dashboard akan dihosting? | Lingkungan produksi belum dapat ditetapkan |
| OQ-17 | Pengujian | Berapa jumlah pelanggan dan pengelola yang akan dilibatkan dalam uji coba? | Sampel pengujian belum dapat ditentukan |

## 10.1 Prioritas Penyelesaian Open Questions

**Prioritas Tinggi:**
- OQ-01: Konfirmasi tagline.
- OQ-02 dan OQ-03: Konfirmasi jam operasional.
- OQ-04 dan OQ-05: Konfirmasi kontak dan layanan pemesanan.
- OQ-06 dan OQ-07: Konfirmasi data menu dan harga.
- OQ-09: Penetapan pedoman konten AI.
- OQ-10 dan OQ-11: Penetapan pengelola dan mekanisme persetujuan.
- OQ-12 dan OQ-13: Penetapan teknologi dan layanan AI.
- OQ-15: Penetapan tautan resmi QR Code.
- Persetujuan tertulis pemilik untuk penggunaan data usaha.

**Prioritas Menengah:**
- OQ-08: Konfirmasi informasi promo.
- OQ-14: Kebijakan penyimpanan riwayat percakapan.
- OQ-16: Penentuan hosting.
- OQ-17: Penentuan jumlah peserta pengujian.

---

# Penutup

AI E-Service Terpadu Kedai Kopi kama.yk dirancang sebagai platform digital yang mengintegrasikan informasi usaha dan membantu pengelolaan konten melalui teknologi AI.

Fokus utama pengembangan produk adalah menyediakan akses informasi terpusat bagi pelanggan serta memberikan kemudahan bagi pengelola dalam memperbarui informasi dan merencanakan konten.

KAMA AI berperan sebagai fitur pendukung yang menjawab pertanyaan pelanggan berdasarkan informasi tervalidasi. Sementara itu, AI Content Generator dan Content Planner mendukung pengelola dalam menghasilkan serta merencanakan konten promosi.

Keberhasilan MVP ditentukan oleh kemampuan sistem dalam menyajikan informasi yang akurat, menyediakan pengelolaan data terstruktur, mempermudah akses pelanggan melalui QR Code, serta memastikan penggunaan AI tetap berada dalam batas informasi resmi Kedai Kopi kama.yk.

**Dokumen PRD ini menjadi acuan kebutuhan produk, pengembangan purwarupa, implementasi fitur, dan pengujian sistem.**

---

## Referensi

LK12 Kelompok 1 – *Persiapan Pembuatan Purwarupa AI E-Service Terpadu*, Pertemuan 12, khususnya:
- Bagian B: Manajemen Pengetahuan.
- Bagian C: Arsitektur Informasi dan Taksonomi.
- Bagian C1: Taksonomi dan Metadata Dokumen.
- Bagian C2: Struktur Navigasi dan Peta Situs.
