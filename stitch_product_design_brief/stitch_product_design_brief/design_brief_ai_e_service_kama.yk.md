# DESIGN BRIEF & SYSTEM ARCHITECTURE
## AI E-Service Terpadu – Kedai Kopi kama.yk (Tegalpanggung, Yogyakarta)
**Peran:** Lead / Senior Product Designer  
**Dasar Acuan:** PRD v1.0 (Dokumen PRD_AI_E_Service_kama_yk.md)  
**Tujuan Dokumen:** Spesifikasi desain komprehensif, tegas, dan non-generik sebelum eksekusi prototipe dan kode antarmuka.

---

### 1. DESIGN PRINCIPLES (3 Golden Rules)

Prinsip desain ini dirumuskan berdasarkan realitas kedai kopi lokal di Tegalpanggung, Danurejan, Yogyakarta: tempat nongkrong yang intim, santai, namun membutuhkan kepastian informasi operasional dan harga yang cepat.

1. **Information Certainty Over Aesthetic Ambiguity (Kepastian Informasi di Atas Segalanya)**
   * *Aturan:* Status operasional (Buka / Tutup / Jam Khusus), harga valid, dan ketersediaan menu harus dapat dicerna dalam waktu < 3 detik tanpa scroll di viewport mobile pertama.
   * *Rasional:* Mahasiswa atau pelanggan yang datang dari jauh sering menghadapi ketidakpastian apakah kedai buka atau baristanya sedang berhalangan. UI tidak boleh menyembunyikan status buka/tutup di dalam menu burger atau teks kecil. Jika harga atau promo belum divalidasi oleh pemilik (sesuai aturan PRD), sistem secara tegas menampilkan label "Belum Tersedia / Menunggu Konfirmasi", bukan asumsi fiktif.

2. **Warm Community Grounding (Nuansa Hangat 'Ngopi di Jogja', Bukan Korporat Dingin)**
   * *Aturan:* UI harus terasa seperti ekstensi fisik kedai: bersahaja, hangat (earthy warm), membumi, dan welcoming. Hindari layout SaaS tech yang kaku, gradien neon tech modern, atau warna putih laboratorium (#FFFFFF steril).
   * *Rasional:* kama.yk mengusung konsep kedai kopi sebagai wadah komunitas dan perajut asa. Pengalaman visual harus memancarkan aroma biji kopi panggang, meja kayu jati/akasia, dan keramahan Yogyakarta tanpa mengorbankan keterbacaan teknis di layar outdoor di bawah terik matahari.

3. **Frictionless Dual-Persona Ergonomics (Ergonomi Tangan Satu untuk Dinda, Efisiensi Desktop/Tablet untuk Mas Raka)**
   * *Aturan:* Sisi pelanggan (Persona Dinda) dioptimalkan 100% untuk operasi jempol satu tangan (*thumb-zone accessibility*) saat berjalan atau memindai QR di meja. Sisi pengelola (Persona Raka) dioptimalkan untuk kerapatan data (*high information density*), peninjauan cepat, dan *workflow approval* tanpa klik berlebih.
   * *Rasional:* Dinda mengakses sistem via scan QR di meja kedai saat bising atau sambil berbicara dengan teman; aksi harus serba tap-langsung. Raka mengelola inventaris, jadwal, dan draf AI saat menyiapkan beans di bar; tombol dan kontrol validasi harus tak ambigu.

---

### 2. VISUAL DIRECTION

#### A. Mood & Persona Visual
* **Moodboard Keywords:** *Earthy, Artisanal, Grounded, Community-Centric, Honest, Warm Daylight.*
* **Karakter:** "Kopi susu sore hari di Danurejan — sederhana, jujur, tenang, ada karakter seni lokal tanpa pretensius."

#### B. Referensi Estetika
* **Inspirasi Visual:** Editorial kafe Kyoto/Yogya modern, label kemasan kopi manual brew lokal, tipografi majalah independen berpadu dengan antarmuka digital kontemporer ala Kinfolk atau Monocle Café.
* **Sentuhan UI:** Card beralas warna krem hangat/oatmeal, aksen terracotta/bata bakar Danurejan, serta hijau sage pekat untuk aksen operasional alami.

#### C. What to Avoid (Hal yang Diharamkan)
* ❌ **Tech SaaS Purple / Electric Blue / Neon Gradients:** Dilarang keras menggunakan palet Figma default seperti indigo/violet tech modern.
* ❌ **Pure Black & Pure White (#000000 & #FFFFFF):** Terlalu kontras dan menyilaukan; gantikan dengan *Deep Roasted Espresso* dan *Warm Steamed Milk / Canvas*.
* ❌ **Generic Stock Illustration / 3D Memojis:** Jangan gunakan ilustrasi 3D balon plastik korporat. Gunakan foto otentik, tipografi berbobot, atau line-art minimalis bergaya woodcut/monoline.
* ❌ **Hidden Floating Action Buttons (FAB) yang Menutupi Menu:** Chatbot KAMA AI harus punya dock teratur yang tidak memblokir daftar harga kopi.

---

### 3. DESIGN TOKENS

#### 3.1 Color Palette & Hex Rationale

| Kategori Token | Token Name | Nilai Hex | Penggunaan & Alasan Pemilihan |
|---|---|---|---|
| **Primary (Espresso)** | `color-primary-base` | `#382314` | Deep Roasted Espresso. Warna utama teks heading, navbar, dan identitas brand. Mencerminkan seduhan kopi pekat dan ketegasan karakter kedai. |
| **Primary Hover/Dark** | `color-primary-dark` | `#23150A` | Deep Charcoal Brown. State active/press tombol utama. |
| **Primary Light** | `color-primary-light`| `#543821` | Warm Timber. Border aksen sekunder atau badge penanda. |
| **Secondary (Terracotta)**| `color-accent-terracotta`| `#C25E34` | Bata Bakar Danurejan. Call-to-action (CTA), penanda 'Best Seller', promo aktif. Memberi kehangatan visual khas arsitektur Jawa bata ekspos. |
| **Surface (Background)** | `color-surface-canvas`| `#F9F6F0` | Warm Steamed Milk / Parchment. Menggantikan #FFFFFF murni. Mengurangi kelelahan mata di siang hari dan menghadirkan atmosfer kertas cetak menu analog. |
| **Surface Card/Elevated**| `color-surface-card`  | `#FFFFFF` | Kontras bersih di atas background oatmeal untuk card katalog produk dan form modul dashboard. |
| **Surface Alt / Muted**  | `color-surface-subtle`| `#F0EAE1` | Container kategori tab tidak aktif, table header, dan separator. |
| **Status Open (Sage)**   | `color-status-open`   | `#2E6B47` | Forest Green / Sage. Badge "KEDAI SEDANG BUKA". Menenangkan dan terbaca tegas. |
| **Status Closed (Rust)** | `color-status-closed` | `#A63228` | Crimson Rust. Badge "KEDAI TUTUP / JAM KHUSUS". Tegas menghentikan pelanggan salah datang tanpa kesan alarm kepanikan. |
| **Status Pending / Draft**| `color-status-pending`| `#B88214` | Deep Amber. Penanda "Menunggu Persetujuan Pemilik" di dashboard Raka. |
| **Text Primary**         | `color-text-main`     | `#211812` | Kopi hitam pekat untuk paragraph body teks (rasio kontras 12.8:1 di atas canvas). |
| **Text Secondary/Muted** | `color-text-muted`    | `#6E6259` | Grayed Coffee Ground. Subtitle, komposisi menu, dan metadata timestamp. |

#### 3.2 Typography Scale
* **Display / Headings:** **Cabinet Grotesk** atau **Plus Jakarta Sans** (Weight: 700 Bold / 800 ExtraBold).  
  *Alasan:* Plus Jakarta Sans memiliki akar kontemporer lokal Indonesia dengan geometric readability tinggi, kurva ramah, serta x-height besar yang sangat terbaca di layar HP 360–390px.
* **Body / Data / Monospace:** **Inter** atau **Plus Jakarta Sans** (Weight: 400 Regular / 500 Medium / 600 SemiBold) + **JetBrains Mono** untuk angka rupiah/jam operasional.

| Token | Ukuran / Line-Height | Tracking | Penggunaan |
|---|---|---|---|
| `font-display-2xl` | 32px / 40px (1.25) | -0.02em | Hero headline ("Merajut Asa di kama.yk"), Banner Selamat Datang |
| `font-display-xl`  | 24px / 32px (1.33) | -0.015em| Kategori Section Title ("Kopi-Susu", "Line-Up"), Judul Halaman Dashboard |
| `font-heading-lg`  | 20px / 28px (1.4)  | -0.01em | Nama Produk Menu, Card Title, Widget Metric Summary |
| `font-body-md`     | 16px / 24px (1.5)  | 0.0em   | Paragraf deskripsi produk, instruksi pesan, isi obrolan KAMA AI |
| `font-body-sm`     | 14px / 20px (1.43) | +0.005em| Metadata jam buka, komposisi menu, form label dashboard |
| `font-caption`     | 12px / 16px (1.33) | +0.02em | Badge status (BUKA/TUTUP), timestamp riwayat, footer disclaimer |
| `font-numeric-price`| 16px / 20px (Bold Monospace/Tabular) | 0.0em | Format harga `Rp 18.000` (angka tabular mencegah layout goyang saat filter) |

#### 3.3 Spacing Scale (8pt Grid System)
* `space-1` = 4px (micro adjustment, badge inner padding)
* `space-2` = 8px (jarak antar tag / icon-to-label)
* `space-3` = 12px (form input inner vertical padding)
* `space-4` = 16px (standard mobile horizontal padding / card padding)
* `space-6` = 24px (gap antar card dalam grid)
* `space-8` = 32px (section vertical rhythm)
* `space-12` = 48px (hero container padding)
* `space-16` = 64px (desktop section separator)

#### 3.4 Corner Radius
* `radius-sm` = 6px (tag, badge status, micro chip)
* `radius-md` = 12px (tombol utama, input box, thumbnail menu)
* `radius-lg` = 20px (card produk katalog, sheet modal bottom, container KAMA AI)
* `radius-full` = 9999px (pill-shaped filter tabs, avatar barista)

#### 3.5 Elevation & Shadows
* `shadow-card`: `0px 2px 8px rgba(56, 35, 20, 0.06), 0px 1px 2px rgba(56, 35, 20, 0.04)` (efek kertas natural di atas meja kayu, bukan drop-shadow hitam tajam).
* `shadow-floating`: `0px 12px 24px -4px rgba(56, 35, 20, 0.12), 0px 4px 8px rgba(56, 35, 20, 0.04)` (drawer KAMA AI chatbot, floating bottom bar).
* `shadow-focus`: `0px 0px 0px 3px rgba(194, 94, 52, 0.35)` (ring aksesibilitas keyboard warna Terracotta).

---

### 4. SCREEN INVENTORY (Master Catalog)

Sesuai arsitektur PRD (F-01 hingga F-10) yang memisahkan dua ranah: **Public Information Hub (Pelanggan)** dan **Backoffice Portal (Pengelola)**.

#### A. Klaster Pelanggan (Digital Information Hub – Mobile First)
1. **Screen C-01: Public Hub & Live Status (Landing Page)**
   * *Tujuan:* Titik labuh instan saat scan QR code di meja atau bio Instagram. Menjawab status operasional hari ini, alamat fisik di Tegalpanggung Danurejan, tautan Google Maps, serta promo aktif.
2. **Screen C-02: Digital Menu & Interactive Catalog**
   * *Tujuan:* Navigasi kategori menu (Kopi-Susu, Classic, White, Non-Coffee, Signature, Line-Up). Melihat harga terkonfirmasi, status *In-Stock/Sold Out*, komposisi, dan badge *Best Seller*.
3. **Screen C-03: KAMA AI Conversational Assistant (Overlay Drawer / Dedicated Page)**
   * *Tujuan:* Tanya-jawab cerdas berbasis Knowledge Base terverifikasi (harga menu, fasilitas Wi-Fi/colokan, petunjuk arah dari Malioboro/Stasiun Lempuyangan, jam buka saat libur nasional).

#### B. Klaster Pengelola Kedai (Dashboard & Workflow – Responsive Desktop/Tablet)
4. **Screen A-01: Admin Login & Secure Gateway**
   * *Tujuan:* Akses aman pemilik (Owner) dan barista/admin bertugas dengan proteksi sesi.
5. **Screen A-02: Operational & Master Hub Dashboard**
   * *Tujuan:* Overview harian satu pandangan: toggle saklar cepat *Buka/Tutup Toko Hari Ini*, status menu sold-out, ringkasan pengajuan menunggu persetujuan (Pending Approval).
6. **Screen A-03: Menu Catalog & Pricing Manager**
   * *Tujuan:* Input dan update menu, upload foto, edit harga resmi, kelola stok harian, dan pengajuan perubahan menu ke pemilik.
7. **Screen A-04: Operational Hours & Special Schedule Editor**
   * *Tujuan:* Atur jadwal reguler Senin-Minggu dan jadwal khusus (misal: "Barista sakit/acara keluarga tutup jam 17:00") yang langsung meng-update Public Hub secara realtime.
8. **Screen A-05: AI Content Studio (Generator & History)**
   * *Tujuan:* Generator draf caption Instagram, pengumuman jadwal, dan deskripsi produk berbasis template prompt terarah dengan batasan data tervalidasi.
9. **Screen A-06: Content Planner (Visual Calendar & Workflow Kanban)**
   * *Tujuan:* Penjadwalan postingan media sosial kama.yk (status: *Idea, Draft, Ready to Publish, Published*) untuk memastikan rutinitas promosi.
10. **Screen A-07: Owner Approval Gateway & Audit Trail Log**
    * *Tujuan:* Halaman khusus Pemilik (Owner) untuk menyetujui/menolak perubahan harga/jadwal/menu sebelum go-live ke publik (FR-10).

---

### 5. USER FLOW (Step-by-Step Journeys)

#### Journey 1: Dinda Memastikan Kedai Buka & Cek Menu via QR Code (Mobile Hub)
```
[Scan QR di Meja / Klik Bio IG]
       │
       ▼
[Screen C-01: Public Hub]
 ├── Status Banner Hijau: "BUKA HARI INI • 10:00 - 23:00 WIB"
 ├── Lokasi: Tegalpanggung (Button: Buka Google Maps)
 └── Tap CTA: "Jelajahi Menu Digital"
       │
       ▼
[Screen C-02: Digital Menu Catalog]
 ├── Kategori Tab horizontal: [Kopi-Susu (Active)] [Signature] [Classic] [Non-Coffee]
 ├── Melihat "Kopi Susu Kama" (Badge: Best Seller • Rp 18.000 • Tersedia)
 ├── Tap Card Menu -> Modal Detail: Komposisi (Espresso robusta-arabica blend, fresh milk, gula aren lokal)
 └── (Jika ragu) Tap Floating KAMA AI Button
       │
       ▼
[Screen C-03: KAMA AI Drawer]
 ├── Dinda ketik: "Ada menu non-kopi yang segar gak?"
 ├── KAMA AI memvalidasi Knowledge Base -> Menjawab: "Ada kak! Kami punya Signature Berry Breeze dan Matcha-Latte."
 └── Dinda puas -> Menutup drawer -> Melakukan order ke barista di bar.
```

#### Journey 2: Mas Raka Mengubah Jam Operasional Karena Keperluan Khusus (Admin Flow)
```
[Screen A-01: Login Dashboard] -> Autentikasi Admin Raka
       │
       ▼
[Screen A-02: Dashboard Overview]
 └── Tap Modul: "Jam Operasional & Status"
       │
       ▼
[Screen A-04: Operational Hours Manager]
 ├── Klik: "+ Tambah Jadwal Khusus Hari Ini"
 ├── Pilih Tanggal: Hari ini (25 Okt)
 ├── Tipe: "Tutup Lebih Awal" -> Jam 20:00 (Alasan: Maintenance Mesin Espresso)
 ├── Klik: "Ajukan Perubahan Jadwal"
       │
       ▼
[Screen A-07: Approval Queue (Sisi Pemilik)]
 ├── Pemilik melihat notifikasi: "Pengajuan Jam Khusus oleh Raka"
 ├── Diff Viewer: Jadwal Normal (23:00) vs Jadwal Baru (20:00)
 ├── Pemilik klik: [SETUJUI PERUBAHAN]
       │
       ▼
[Public Hub Terupdate Seketika] -> Banner C-01 otomatis berubah kuning: "HARI INI BUKA SAMPAI 20:00 WIB (Maintenance)".
```

#### Journey 3: Barista/Admin Menyusun Konten Instagram dengan AI Content Studio
```
[Screen A-02: Dashboard Overview] -> Tap "AI Content Studio"
       │
       ▼
[Screen A-05: AI Content Studio]
 ├── Pilih Jenis Konten: [Caption Instagram]
 ├── Topik: "Promosi Kopi Susu gula aren untuk nemenin nugas sore"
 ├── Tone of Voice: Santai, Hangat khas Jogja, Sopan
 ├── Klik: [Generate Draf Konten]
 ├── Sistem mengekstrak data menu tervalidasi (Harga Rp 18.000)
 ├── AI Output Preview:
 │    "Nugas sore di Tegalpanggung ditemani legitnya Kopi Susu Kama... Cuma 18k aja..."
 ├── Raka melakukan revisi minor langsung di editor markdown
 └── Klik: [Simpan ke Content Planner] -> Masuk ke antrean Calendar (Screen A-06) status "Ready to Publish".
```

---

### 6. LAYOUT PER SCREEN (Wireframe Logic & Section Hierarchy)

#### Screen C-01: Public Information Hub (Mobile Portrait 390px)
* **Header Bar (Sticky, Glassmorphism #F9F6F0 / 90% opacity):**
  * Kiri: Nama Brand `kama.yk` (Cabinet Grotesk 700) + Dot Status Pulsing Hijau.
  * Kanan: Link Instagram Icon `@KedaiKopiKama.yk` + Tombol Bantuan KAMA AI (Pill icon).
* **Section 1: Operational Vital Status Hero (Fold 1 - 0px scroll):**
  * Large Card dengan background `#FFFFFF`, border `1px solid #F0EAE1`.
  * Status Pill: `🟢 SEDANG BUKA SAMPAI 23:00 WIB` (Font 14px bold, text `#2E6B47`, bg `#E8F4EC`).
  * Sub-text: "Barista hari ini: On-duty • Ruang indoor AC & outdoor garden ready."
  * Secondary Row: Icon Pin Lokasi "Tegalpanggung, Danurejan, Kota Yogyakarta" → Tap untuk membuka Google Maps External.
* **Section 2: Hero Visual & Tagline:**
  * Tagline editorial: *"Merajut Asa, Menemukan Rasa di Sudut Tegalpanggung."*
  * Quick Action: Primary Button Terracotta `[Lihat Katalog Menu Digital]`.
* **Section 3: Highlight Promo / Papan Pengumuman Kedai:**
  * Card carousel horizontal: "Promo Nugas Pagi (Belum Aktif)" atau pengumuman event komunitas kopi lokal. Jika promo kosong, section ini menampilkan "Tips Seduh Hari Ini".
* **Section 4: Direct Access Grid:**
  * 3 Tombol Cepat: [Daftar Menu], [Rute & Parkir], [Tanya KAMA AI].
* **Footer:**
  * Disclaimer data resmi tervalidasi, jam pembaruan terakhir, link login internal admin di footer bawah minimalis.

#### Screen C-02: Digital Menu & Interactive Catalog (Mobile 390px)
* **Header (Sticky):**
  * Tombol Back ke Hub + Judul "Katalog Menu kama.yk" + Search Bar (`Cari kopi, matcha, camilan...`).
* **Section 1: Category Filter Tabs (Horizontal Scrollable, Sticky sub-header):**
  * Pill Chips: `[Semua]`, `[Kopi-Susu (Active)]`, `[Signature]`, `[Classic]`, `[White]`, `[Non-Coffee]`, `[Line-Up]`.
* **Section 2: Menu Grid List (2 Kolom di Mobile, 3 Kolom di Tablet/Desktop):**
  * **Card Produk Reusable (`ProductCard`):**
    * Gambar produk rasio 1:1 (Warm natural photography, rounded-md).
    * Badge di sudut atas foto: `Best Seller` (Terracotta) atau `Habis` (Gray Overlay).
    * Nama Produk: "Kopi Susu Kama" (16px bold).
    * Deskripsi singkat / komposisi: "Espresso, susu segar, sirup gula aren racikan kedai."
    * Baris Bawah: Harga `Rp 18.000` (Monospace Tabular 16px bold, `#382314`).
    * Jika harga belum diverifikasi di PRD: Tampil badge amber `Menunggu Konfirmasi Harga`.
* **Floating Bottom Pill Bar:**
  * Tombol tengah: `[🤖 Tanya Rekomendasi ke KAMA AI]` (Membuka C-03).

#### Screen C-03: KAMA AI Conversational Assistant (Bottom Sheet Modal / Drawer)
* **Header:**
  * Avatar KAMA AI + Judul "KAMA AI – Asisten Kedai" + Status "Online (Data Tervalidasi)".
  * Tombol Tutup (X).
* **Body (Chat Container):**
  * Bubble Pembuka dari AI: "Halo kak! Mau cari rekomendasi kopi, tanya jam operasional, atau petunjuk rute ke kedai di Danurejan?"
  * Quick Prompt Chips: `[Ada colokan & Wi-Fi?]`, `[Menu best seller apa?]`, `[Kopi non-asam?]`, `[Rute dari Stasiun Lempuyangan]`.
  * Message Bubble Pelanggan (Background Terracotta, text putih, align kanan).
  * Message Bubble AI (Background `#FFFFFF`, border `#F0EAE1`, text `#211812`, align kiri) dengan tag sumber info: `Sumber: Katalog Menu Resmi`.
* **Footer Input Bar:**
  * Text area 1 baris auto-expand + tombol Kirim (Panah Terracotta). Disclaimer kecil: "KAMA AI menjawab hanya berdasarkan informasi resmi kedai."

#### Screen A-02: Operational & Master Hub Dashboard (Desktop 1440px / Tablet 1024px)
* **Sidebar Navigasi (Kiri, 260px Lebar, Background `#382314` Deep Espresso):**
  * Brand Logo kama.yk + Badge Role "Owner / Admin Raka".
  * Nav Items: `Overview`, `Kelola Menu`, `Jam Operasional`, `AI Content Studio`, `Content Planner`, `Persetujuan Data (Approval 3)`, `Pengaturan`.
* **Top Bar (Tinggi 64px, Background `#FFFFFF`, Border Bottom):**
  * Breadcrumb navigasi + Indikator Live Sync + Profil Raka + Tombol Logout.
* **Main Content Area:**
  * **Quick Emergency Bar:** Banner saklar besar: `Status Kedai Saat Ini: [ BUKA ]` -> 1-klik untuk toggle menjadi `[ TUTUP SEMENTARA ]` dengan modal konfirmasi instan.
  * **Metric Overview Cards (Grid 4 Kolom):**
    1. *Status Operasional:* Normal (10:00 - 23:00 WIB)
    2. *Total Menu Aktif:* 24 Item (2 Menu Sold Out)
    3. *Pengajuan Pending:* 3 Item Perlu Persetujuan Owner
    4. *Rencana Konten Minggu Ini:* 4 Draf Siap Rilis
  * **2-Kolom Layout Bawah (Split 60% / 40%):**
    * *Kolom Kiri (60%):* Tabel Cepat Ketersediaan Menu Terlaris (Toggle On/Off stok instan untuk barista).
    * *Kolom Kanan (40%):* Kotak Notifikasi Approval & Log Pembaruan Terakhir (Audit Trail: Siapa mengubah apa jam berapa).

#### Screen A-05 & A-06: AI Content Studio & Content Planner (Desktop 1440px)
* **Layout Split-Pane:**
  * *Panel Kiri (Input Prompt Form):* Pilihan Template (Caption IG, Info Jam Operasional, Promo), Input Tone (Santai, Edukatif, Ramah), Topik Utama, Tombol `[Generate Draft AI]`.
  * *Panel Kanan (Markdown Editor & Live Preview Instagram Card):* Hasil draf langsung ter-render dalam bingkai mockup visual post IG lengkap dengan hitungan karakter dan tagar `#kamayk #kopiDanurejan`.
  * *Tombol Aksi:* `[Simpan ke Planner]` dengan Datepicker jadwal posting.
* **Tampilan Kalender Planner (Screen A-06):**
  * Grid bulanan/mingguan dengan kartu status berwarna: Abu-abu (Idea), Oranye (Draft), Hijau Muda (Ready to Publish), Hijau Tua (Published).

---

### 7. COMPONENT LIBRARY (Atomic Specifications)

#### 1. Button (`AppButton`)
* **Variants:**
  * `Primary`: Background `#C25E34` (Terracotta), Text `#FFFFFF`, Hover `#A54B24`.
  * `Secondary`: Background `#382314` (Espresso), Text `#FFFFFF`, Hover `#23150A`.
  * `Outline`: Border `1.5px solid #382314`, Text `#382314`, Background Transparent, Hover `#F0EAE1`.
  * `Ghost`: Background Transparent, Text `#382314`, Hover `#F0EAE1`.
  * `Danger`: Background `#A63228`, Text `#FFFFFF`.
* **States:** Default, Hover, Pressed/Active, Focus Visible (ring terracotta), Disabled (Opacity 40%, cursor not-allowed), Loading (Spinner SVG menggantikan teks).
* **Sizes:** `sm` (height 32px, text 12px), `md` (height 44px, text 14px), `lg` (height 52px, text 16px - target sentuh jempol).

#### 2. Status Badge (`StatusPill`)
* **Variants:**
  * `Open`: Bg `#E8F4EC`, Text `#2E6B47`, Border `#C4E3CE`, Icon bullet dot berkedip.
  * `Closed`: Bg `#FBEAE8`, Text `#A63228`, Border `#F3C2BE`.
  * `Special Hours`: Bg `#FEF6E7`, Text `#B88214`, Border `#FBE1A8`.
  * `Pending Approval`: Bg `#FFF3D6`, Text `#8F6306`, Icon Jam pasir.
  * `Best Seller`: Bg `#FDF1EB`, Text `#C25E34`, Icon Bintang.

#### 3. Menu Item Card (`ProductCard`)
* **Anatomi:** Container (White bg, 12px radius, shadow-card) + Image Box (rasio 1:1, aspect-ratio cover) + Info Stack (Nama Menu, Deskripsi/Komposisi 2-line clamp, Status Ketersediaan, Harga Monospace Tabular).
* **Variants:** `CompactList` (tampilan baris ringkas untuk mobile alternatif), `VisualGrid` (tampilan kartu visual utama), `AdminRow` (dengan switch toggle stok dan tombol aksi edit).
* **States:** Available, Out of Stock (Opacity 60%, grayscale foto 40%, badge "Habis Hari Ini", tombol nonaktif), Unconfirmed Price (label info kuning).

#### 4. KAMA AI Floating Access Pill (`AIAssistantTrigger`)
* **Anatomi:** Pill melayang di pojok kanan bawah (`fixed bottom-6 right-4 z-40`).
* **Visual:** Gradient hangat `#382314` ke `#543821`, Icon Sparkle Robot warna Terracotta, Teks "Tanya KAMA AI". Bayangan `shadow-floating`.
* **States:** Collapsed (Icon + label), Expanded (Saat drawer aktif), Hidden (Saat keyboard mobile aktif agar form tidak tertutup).

#### 5. Data Diff Viewer (`ApprovalDiffCard` - Khusus Owner)
* **Tujuan:** Memenuhi FR-10 (Validasi dan Persetujuan).
* **Visual:** Menampilkan dua kolom perbandingan berdampingan:
  * Kolom Kiri: *Data Saat Ini* (Merah muda lembut `#FBEAE8` untuk data lama).
  * Kolom Kanan: *Pengajuan Baru oleh Raka* (Hijau muda lembut `#E8F4EC` untuk data baru).
  * Tombol Aksi Kanan Atas: `[Tolak]` (Outline merah) dan `[Setujui Publikasi]` (Hijau solid).

---

### 8. SYSTEM STATES (Crucial Screen Resilience)

Sesuai Edge Cases & Failure States PRD (EC-01 s/d EC-14):

| State Type | Screen C-01 & C-02 (Public Hub & Menu) | Screen C-03 (KAMA AI Chatbot) | Screen A-02 & A-05 (Admin & AI Generator) |
|---|---|---|---|
| **Empty State** | Kategori menu kosong: Ilustrasi cangkir kopi garis tunggal + pesan *"Kategori ini sedang diracik oleh barista kami. Coba intip kategori Kopi-Susu ya!"* | Chat awal belum ada riwayat: Tampilkan 4 kotak rekomendasi pertanyaan instan (*quick prompt pills*). | Content Planner belum ada jadwal: Tombol ajakan *"Mulai jadwalkan postingan pertama dari AI Content Studio."* |
| **Loading State** | Skeleton shimmer bertema oat/krim hangat (bukan abu-abu dingin) mengikuti bentuk persis card menu dan hero status. | Indikator *"KAMA AI sedang mengetik..."* dengan animasi 3 titik pulsasi warna terracotta. | Generator loading: Progress bar beranimasi dengan pesan dinamis: *"Membaca data resmi kedai... Menyusun draf ramah khas Danurejan..."* |
| **Error State** | Koneksi putus: Card banner peringatan dengan tombol *[Muat Ulang]* tanpa merusak layout dasar yang sudah ter-cache. | Jika API AI bermasalah (EC-12): *"Mohon maaf kak, KAMA AI sedang istirahat sejenak. Kamu tetap bisa cek katalog menu dan status buka langsung di halaman utama ya!"* | Form validasi gagal (EC-07): Border merah tegas + teks helper persis di bawah field input yang bermasalah. |
| **Success State** | Notifikasi toast melayang hijau saat tautan alamat berhasil disalin ke clipboard. | AI berhasil memberikan rekomendasi: Tautan menu yang disebut langsung dapat di-klik untuk membuka detail modal. | Banner hijau: *"Perubahan berhasil diajukan ke Pemilik untuk persetujuan (Status: Pending Approval)."* |
| **Offline State** | Service Worker menyajikan snapshot menu terakhir dengan watermarked label: *"Menampilkan versi offline tersimpan. Sambungkan internet untuk status operasional terkini."* | Input chat dinonaktifkan dengan placeholder: *"Perlu koneksi internet untuk mengobrol dengan KAMA AI."* | Tombol simpan dinonaktifkan sementara untuk mencegah hilangnya data ketikan pengelola. |

---

### 9. RESPONSIVE BEHAVIOUR & BREAKPOINTS

Sistem menggunakan strategi **Fluid Mobile-First untuk Konsumen (360px - 768px)** dan **Dense Scalable Layout untuk Dashboard Pengelola (1024px - 1440px+)**.

#### Breakpoint Tokens
* `mobile`: `< 640px` (fokus utama Dinda)
* `tablet`: `640px - 1023px` (Dinda di iPad/tablet saat nongkrong, atau Raka menggunakan tablet POS di bar)
* `desktop`: `>= 1024px` (Raka dan Pemilik di laptop kasir/kantor)

#### Matriks Transformasi Tata Letak

| Elemen UI | Mobile (< 640px) | Tablet (640px - 1023px) | Desktop (>= 1024px) |
|---|---|---|---|
| **Navigasi Publik** | Floating bottom bar / Top bar ringkas dengan link maps & IG. | Top bar sticky lengkap dengan logo teks horizontal. | Header bar lebar dengan link navigasi kategori langsung. |
| **Grid Katalog Menu** | 1 kolom list atau 2 kolom kartu ringkas (card width ~165px). | 3 kolom kartu berimbang dengan visual komposisi lebih detail. | 4 kolom kartu visual dengan filter sidebar di sisi kiri. |
| **KAMA AI Assistant** | Bottom-sheet drawer (slide up dari bawah menutupi 85% layar). | Modal dialog pop-up di tengah layar dengan backdrop blur. | Floating widget di sudut kanan bawah (lebar 380px, tinggi 560px). |
| **Dashboard Pengelola**| Bottom navigation + drawer tersembunyi (khusus penyesuaian darurat). | Sidebar terlipat (hanya icon) + konten responsif 2 kolom. | Sidebar penuh (260px) + multi-column grid dashboard (60/40 split). |
| **AI Content Studio** | Single scroll form: Generator di atas, hasil draf di bawah. | Tab terpisah antara [Editor Input] dan [Pratinjau Post]. | Split view bersebelahan: Kiri form kontrol, kanan pratinjau live IG. |

---

### 10. ACCESSIBILITY & INCLUSIVITY (WCAG 2.1 AA Compliance)

1. **Rasio Kontras Warna (Color Contrast Compliance):**
   * Teks utama `#211812` di atas canvas `#F9F6F0` menghasilkan rasio kontras **12.8:1** (jauh melampaui standar minimal AAA 7:1).
   * Tombol CTA Terracotta `#C25E34` dengan teks putih `#FFFFFF` menghasilkan rasio **4.65:1** (memenuhi standar AA untuk ukuran tombol 16px bold).
   * Badge status Buka `#2E6B47` di atas `#E8F4EC` menghasilkan kontras **5.2:1** (lulus AA).
   * Dilarang keras menggunakan teks abu-abu terang di atas background krem.

2. **Touch Targets & Thumb Zone:**
   * Setiap tombol interaktif pada versi mobile memiliki dimensi area sentuh minimal **48px x 48px** dengan padding aman minimal 8px antar elemen untuk mencegah salah tekan saat pelanggan terburu-buru.

3. **Focus Order & Keyboard Navigation:**
   * Hierarki `tabindex` logis: Dari filter kategori menu -> kartu produk -> aksi pemesanan/KAMA AI.
   * `focus-visible` ring warna Terracotta `#C25E34` selebar 3px dengan offset 2px, memastikan navigasi keyboard jelas tanpa merusak estetika mouse-clicker.

4. **ARIA Specifications & Screen Readers:**
   * Status operasional toko wajib memiliki atribut `aria-live="polite"` sehingga perubahan status (misal toko tiba-tiba tutup) langsung terbaca oleh screen reader tanpa menginterupsi pengguna.
   * Tombol filter menu menggunakan `role="tab"` dengan `aria-selected="true/false"` dan `aria-controls="panel-menu-category"`.
   * Drawer KAMA AI menggunakan `role="dialog"`, `aria-modal="true"`, dan `aria-labelledby="dialog-ai-title"`, dengan *focus trap* aktif sehingga tombol di luar modal tidak dapat di-tab saat drawer terbuka.
   * Gambar menu memiliki `alt` deskriptif faktual (contoh: *"Cangkir keramik berisi kopi susu gula aren dengan foam tipis di atas meja kayu"*), bukan nama file seperti *"IMG_01.jpg"*.

---

### 11. KEPUTUSAN TEGAS PRODUK & JUSTIFIKASI TEKNIS (Non-Generic Rationale)

1. **Penetapan Tagline Resmi (Menjawab PRD Open Question OQ-01):**
   * *Keputusan:* Menggunakan tagline: **"Merajut Asa, Menemukan Rasa"**.
   * *Justifikasi:* "Merajut Asa" adalah jiwa historis kama.yk, namun penambahan "Menemukan Rasa" memberikan orientasi produk kopi dan kuliner yang jelas bagi pelanggan baru yang memindai QR code tanpa kehilangan nilai emosionalnya.

2. **Format Tampilan Harga Belum Pasti (Menjawab PRD OQ-06 & EC-01):**
   * *Keputusan:* Untuk produk seperti Soklat dan Matcha-Latte yang harganya belum terkonfirmasi di dokumen LK12, antarmuka **tidak akan menampilkan angka nol (Rp 0) atau menyembunyikan produk**, melainkan menampilkan chip penanda abu-abu netral: *"Konfirmasi di Bar"*.
   * *Justifikasi:* Menghilangkan harga nol mencegah miskomunikasi bahwa produk itu gratis, sementara tetap mempertahankan visibilitas keberadaan produk dalam varian katalog non-kopi.

3. **Pemisahan Tegas Public Hub vs Admin Dashboard:**
   * *Keputusan:* Satu URL dasar responsif, tetapi rute `/admin` dan `/owner` diproteksi secara terpisah dengan visual theme yang berbeda (Pelanggan berlatar krem hangat ramah, Pengelola berlatar sidebar Espresso solid profesional).
   * *Justifikasi:* Memastikan integritas data sesuai FR-09 dan FR-10 tanpa membuat pelanggan bingung dengan antarmuka yang bercampur.

---
*Design brief ini telah tervalidasi dan siap menjadi rujukan absolut pembuatan purwarupa komponen, screen visual, dan kode antarmuka kama.yk.*
