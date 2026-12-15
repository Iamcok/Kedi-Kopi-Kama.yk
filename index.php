<?php
/**
 * C-01: Public Information Hub & Live Status (PRD F-01)
 */
require_once __DIR__ . '/includes/auth.php';

$pdo = db();
$storeSettings = get_store_settings($pdo);
$opStatus = get_today_operational_status($pdo, $storeSettings);

// Cek apakah datang dari QR Code meja
$tableCode = trim((string)($_GET['table'] ?? ($_SESSION['qr_table']['table_code'] ?? '')));
$tableContext = null;
if ($tableCode !== '') {
    $stmtQr = $pdo->prepare("SELECT * FROM qr_codes WHERE table_code = :code AND status = 'active' LIMIT 1");
    $stmtQr->execute([':code' => $tableCode]);
    $tableContext = $stmtQr->fetch() ?: null;
}

// Hitung jumlah menu aktif & disetujui
$totalApprovedMenus = (int)$pdo->query("SELECT COUNT(*) FROM products WHERE is_active = 1 AND approval_status = 'approved'")->fetchColumn();

// Promo aktif yang disetujui Owner (EC-02: jangan tampilkan jika belum disetujui)
$activePromos = $pdo->query(
    "SELECT * FROM promotions
     WHERE status = 'active' AND approval_status = 'approved'
       AND (start_date IS NULL OR start_date <= CURDATE())
       AND (end_date IS NULL OR end_date >= CURDATE())
     ORDER BY id DESC LIMIT 3"
)->fetchAll();

// 2-4 Menu Favorit / Best Seller yang disetujui
$featuredProducts = $pdo->query(
    "SELECT p.*, c.name AS category_name
     FROM products p
     JOIN menu_categories c ON c.id = p.category_id
     WHERE p.is_active = 1 AND p.approval_status = 'approved'
     ORDER BY p.is_best_seller DESC, p.is_available DESC, p.id ASC
     LIMIT 4"
)->fetchAll();

$layoutMode = 'public';
$publicTab = 'hub';
$pageTitle = 'kama.yk • Public Information Hub & Live Status';
include __DIR__ . '/includes/header.php';
?>
<div class="flex flex-col w-full max-w-3xl mx-auto px-margin pt-3 space-y-space-md">

  <!-- Banner Offline EC-06 (Tampil otomatis jika koneksi terputus) -->
  <div id="ec06-offline-banner" class="hidden bg-status-pending-bg rounded-xl p-space-md shadow-sm border border-status-special-border">
    <div class="flex items-start gap-3">
      <div class="w-9 h-9 rounded-full bg-status-pending-accent/15 flex items-center justify-center flex-shrink-0 text-status-pending-text mt-0.5">
        <span class="material-symbols-outlined text-[20px]">wifi_off</span>
      </div>
      <div class="flex-1 min-w-0">
        <div class="flex items-center justify-between gap-2">
          <span class="font-body-sm-semibold text-body-sm-semibold text-status-pending-text">Koneksi Internet Terputus (EC-06)</span>
          <span class="px-2 py-0.5 rounded-full bg-surface-card text-status-pending-text font-caption text-caption">Mode Cache</span>
        </div>
        <p class="font-body-sm text-body-sm text-on-surface-variant mt-1">
          Menampilkan informasi tersimpan terakhir. Sambungkan ke jaringan untuk memastikan status operasional terkini.
        </p>
        <div class="flex flex-wrap gap-2 mt-2.5">
          <button type="button" onclick="window.location.reload()" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-primary text-on-primary text-xs font-semibold">
            <span class="material-symbols-outlined text-[15px]">sync</span>
            <span>Muat Ulang</span>
          </button>
          <button type="button" onclick="document.getElementById('wifi-info-modal').classList.remove('hidden')" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-surface-card text-secondary text-xs font-semibold">
            <span class="material-symbols-outlined text-[15px]">wifi_find</span>
            <span>Cek Wi-Fi Kedai</span>
          </button>
        </div>
      </div>
    </div>
  </div>

  <!-- Banner Reconnected EC-06 -->
  <div id="ec06-reconnected-banner" class="hidden bg-status-open-bg text-status-open-text rounded-xl p-3 shadow-sm border border-status-open-border">
    <div class="flex items-center gap-2.5 text-xs font-semibold">
      <span class="material-symbols-outlined text-[18px]">cloud_done</span>
      <span>Terhubung Kembali • Data menu &amp; status operasional tersinkronisasi live.</span>
    </div>
  </div>

  <?php if ($tableContext): ?>
  <!-- Sapaan Khusus QR Code Meja -->
  <div class="bg-badge-highlight-bg border border-secondary/20 rounded-xl p-3 flex items-center gap-3">
    <div class="w-9 h-9 rounded-lg bg-secondary text-on-secondary flex items-center justify-center shrink-0">
      <span class="material-symbols-outlined text-[18px]">qr_code_scanner</span>
    </div>
    <div class="min-w-0">
      <div class="text-xs font-bold text-secondary"><?= e($tableContext['table_name']) ?> • <?= e($tableContext['area_name']) ?></div>
      <div class="text-xs text-on-surface-variant truncate"><?= e($tableContext['welcome_message']) ?></div>
    </div>
  </div>
  <?php endif; ?>

  <!-- 1. Operational Vital Status Card (Fold 1) -->
  <?php
    $pillBg = $opStatus['state'] === 'open' ? 'bg-status-open-bg text-status-open-text' : ($opStatus['state'] === 'special' ? 'bg-status-special-bg text-status-pending-text' : 'bg-status-closed-bg text-status-closed-text');
    $dotColor = $opStatus['state'] === 'open' ? 'bg-status-open-text' : ($opStatus['state'] === 'special' ? 'bg-status-pending-accent' : 'bg-status-closed-text');
  ?>
  <section aria-live="polite" class="bg-surface-card rounded-xl p-space-md shadow-[0_2px_8px_rgba(56,35,20,0.06),0_1px_2px_rgba(56,35,20,0.04)] relative overflow-hidden">
    <div class="absolute -right-12 -top-12 w-36 h-36 rounded-full bg-status-open-bg/60 blur-2xl pointer-events-none"></div>
    <div class="flex flex-col gap-space-sm relative">
      <div class="flex items-center justify-between gap-space-xs flex-wrap">
        <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full <?= e($pillBg) ?> font-caption text-caption font-semibold">
          <span class="relative flex h-2 w-2">
            <?php if ($opStatus['state'] === 'open'): ?>
            <span class="animate-ping absolute inline-flex h-full w-full rounded-full <?= e($dotColor) ?> opacity-75"></span>
            <?php endif; ?>
            <span class="relative inline-flex rounded-full h-2 w-2 <?= e($dotColor) ?>"></span>
          </span>
          <span><?= e($opStatus['badge_text']) ?></span>
        </div>
        <div class="flex items-center gap-1.5 text-text-muted">
          <span class="material-symbols-outlined text-[16px] text-secondary">schedule</span>
          <span class="font-price-sm text-price-sm text-primary tracking-tight"><?= e($opStatus['hours_label']) ?></span>
        </div>
      </div>

      <div class="flex items-start gap-2 pt-1">
        <span class="material-symbols-outlined text-[18px] text-secondary flex-shrink-0 mt-0.5">sentiment_satisfied</span>
        <p class="font-body-sm text-body-sm text-text-muted leading-relaxed">
          <?= e($opStatus['sub_text']) ?>
        </p>
      </div>

      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 pt-2 bg-surface-subtle/50 rounded-lg p-2.5">
        <div class="flex items-start gap-2 min-w-0">
          <span class="material-symbols-outlined text-[20px] text-secondary flex-shrink-0 mt-0.5">location_on</span>
          <span class="font-body-sm text-body-sm text-on-surface line-clamp-2">
            <?= e($storeSettings['address']) ?>
          </span>
        </div>
        <a class="inline-flex items-center justify-center gap-1 px-3 py-2 h-9 rounded-lg bg-surface-card text-secondary font-body-sm-semibold text-body-sm-semibold shadow-sm hover:bg-surface-subtle transition-colors flex-shrink-0 self-start sm:self-auto" href="<?= e($storeSettings['map_url']) ?>" rel="noopener noreferrer" target="_blank">
          <span class="font-caption text-caption font-semibold">Buka Maps</span>
          <span class="material-symbols-outlined text-[16px]">arrow_outward</span>
        </a>
      </div>
    </div>
  </section>

  <!-- 2. Hero Visual & Editorial Tagline -->
  <section class="bg-surface-card rounded-xl p-space-md shadow-[0_2px_8px_rgba(56,35,20,0.06),0_1px_2px_rgba(56,35,20,0.04)] flex flex-col gap-space-sm relative overflow-hidden">
    <div class="relative w-full h-48 sm:h-56 rounded-lg overflow-hidden bg-primary-container">
      <img alt="Suasana hangat Kedai Kopi kama.yk di Tegalpanggung Yogyakarta" class="w-full h-full object-cover" src="<?= e(app_url('assets/img/hero-kedai.jpg')) ?>">
      <div class="absolute inset-0 bg-gradient-to-t from-primary-dark/80 via-primary-dark/20 to-transparent"></div>
      <div class="absolute bottom-3 left-3 right-3 flex items-center justify-between text-on-primary">
        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-primary-dark/70 backdrop-blur-md text-secondary-fixed font-caption text-caption">
          <span class="material-symbols-outlined text-[14px]">local_cafe</span>
          <span>Kedai Tenang Danurejan</span>
        </span>
        <span class="font-caption text-caption text-secondary-fixed/90 font-mono">EST. <?= e($storeSettings['established_year']) ?></span>
      </div>
    </div>

    <div class="flex flex-col gap-1.5 pt-1">
      <h1 class="font-headline-2xl-mobile text-headline-2xl-mobile text-primary tracking-tight leading-snug">
        <?= e($storeSettings['tagline']) ?>
      </h1>
      <p class="font-body-sm text-body-sm text-text-muted leading-relaxed">
        <?= e($storeSettings['description']) ?>
      </p>
    </div>

    <a class="w-full h-[52px] rounded-xl bg-secondary hover:bg-accent-terracotta-hover text-on-secondary font-body-sm-semibold text-body-sm-semibold flex items-center justify-center gap-2 px-space-md shadow-[0_4px_14px_rgba(157,67,27,0.3)] transition-all active:scale-[0.99]" href="<?= e(app_url('menu.php')) ?>">
      <span class="material-symbols-outlined text-[20px]">coffee</span>
      <span>Jelajahi Menu Digital</span>
      <span class="material-symbols-outlined text-[18px]">arrow_forward</span>
    </a>
  </section>

  <!-- 3. Akses Cepat -->
  <section class="flex flex-col gap-2.5">
    <div class="flex items-center justify-between px-1">
      <h2 class="font-headline-lg text-headline-lg text-primary tracking-tight">Akses Cepat</h2>
      <span class="font-caption text-caption text-text-muted">Layanan Mandiri</span>
    </div>
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
      <a class="group bg-surface-card rounded-xl p-space-md shadow-[0_2px_8px_rgba(56,35,20,0.06)] flex items-center justify-between gap-space-sm hover:bg-surface-subtle/40 transition-all min-h-[64px]" href="<?= e(app_url('menu.php')) ?>">
        <div class="flex items-center gap-3 min-w-0">
          <div class="w-11 h-11 rounded-xl bg-secondary-fixed/40 text-secondary flex items-center justify-center flex-shrink-0">
            <span class="material-symbols-outlined text-[22px]">menu_book</span>
          </div>
          <div class="flex flex-col min-w-0">
            <span class="font-body-sm-semibold text-body-sm-semibold text-primary truncate">Katalog Menu</span>
            <span class="font-caption text-caption text-text-muted truncate"><?= $totalApprovedMenus ?> menu terverifikasi</span>
          </div>
        </div>
        <span class="material-symbols-outlined text-[20px] text-text-muted group-hover:text-secondary">chevron_right</span>
      </a>

      <a class="group bg-surface-card rounded-xl p-space-md shadow-[0_2px_8px_rgba(56,35,20,0.06)] flex items-center justify-between gap-space-sm hover:bg-surface-subtle/40 transition-all min-h-[64px]" href="<?= e($storeSettings['map_url']) ?>" rel="noopener noreferrer" target="_blank">
        <div class="flex items-center gap-3 min-w-0">
          <div class="w-11 h-11 rounded-xl bg-surface-container-high text-primary flex items-center justify-center flex-shrink-0">
            <span class="material-symbols-outlined text-[22px]">local_parking</span>
          </div>
          <div class="flex flex-col min-w-0">
            <span class="font-body-sm-semibold text-body-sm-semibold text-primary truncate">Rute &amp; Lokasi</span>
            <span class="font-caption text-caption text-text-muted truncate">±200m St. Lempuyangan</span>
          </div>
        </div>
        <span class="material-symbols-outlined text-[20px] text-text-muted group-hover:text-secondary">chevron_right</span>
      </a>

      <a class="group bg-surface-card rounded-xl p-space-md shadow-[0_2px_8px_rgba(56,35,20,0.06)] flex items-center justify-between gap-space-sm hover:bg-surface-subtle/40 transition-all min-h-[64px]" href="<?= e(app_url('chat.php')) ?>">
        <div class="flex items-center gap-3 min-w-0">
          <div class="w-11 h-11 rounded-xl bg-primary-container text-secondary-container flex items-center justify-center flex-shrink-0">
            <span class="material-symbols-outlined text-[22px]">smart_toy</span>
          </div>
          <div class="flex flex-col min-w-0">
            <span class="font-body-sm-semibold text-body-sm-semibold text-primary truncate">Tanya KAMA AI</span>
            <span class="font-caption text-caption text-text-muted truncate">Info menu, Wi-Fi &amp; jam</span>
          </div>
        </div>
        <span class="material-symbols-outlined text-[20px] text-text-muted group-hover:text-secondary">chevron_right</span>
      </a>
    </div>
  </section>

  <!-- 4. Kabar Kedai, Promo Resmi & Fasilitas -->
  <section class="bg-surface-card rounded-xl p-space-md shadow-[0_2px_8px_rgba(56,35,20,0.06)] flex flex-col gap-space-sm">
    <div class="flex items-center justify-between">
      <div class="flex items-center gap-2">
        <span class="material-symbols-outlined text-[18px] text-secondary">campaign</span>
        <h2 class="font-headline-lg text-headline-lg text-primary tracking-tight">Kabar &amp; Promo Kedai</h2>
      </div>
      <span class="font-caption text-caption px-2 py-0.5 rounded-full bg-status-special-bg text-status-pending-text font-semibold">Tervalidasi</span>
    </div>

    <?php if (!empty($activePromos)): ?>
      <?php foreach ($activePromos as $pr): ?>
        <div class="p-3 rounded-lg bg-badge-highlight-bg border border-secondary/20 flex flex-col gap-1">
          <div class="flex items-center justify-between gap-2">
            <span class="font-body-sm-semibold text-secondary"><?= e($pr['title']) ?></span>
            <?php if ($pr['discount_label']): ?>
              <span class="px-2 py-0.5 rounded-full bg-secondary text-on-secondary text-[11px] font-bold"><?= e($pr['discount_label']) ?></span>
            <?php endif; ?>
          </div>
          <p class="font-body-sm text-body-sm text-on-surface"><?= e($pr['description']) ?></p>
          <?php if ($pr['end_date']): ?>
            <span class="font-caption text-caption text-text-muted">Berlaku s/d <?= e(format_tanggal_id($pr['end_date'])) ?></span>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
    <?php else: ?>
      <!-- EC-02: Transparan jika belum ada promo aktif -->
      <div class="p-3 rounded-lg bg-surface-subtle/60 flex items-center gap-2.5 text-xs text-text-muted">
        <span class="material-symbols-outlined text-[18px] text-secondary">info</span>
        <span>Saat ini belum ada promo aktif resmi. Pantau terus Instagram <strong><?= e($storeSettings['instagram_handle']) ?></strong> untuk kabar terbaru.</span>
      </div>
    <?php endif; ?>

    <!-- Highlight Seduhan Manual -->
    <div class="p-3 rounded-lg bg-surface-container-low flex flex-col gap-1">
      <div class="flex items-center gap-1.5 text-secondary font-body-sm-semibold text-body-sm-semibold">
        <span class="material-symbols-outlined text-[16px]">coffee_maker</span>
        <span>Seduhan Manual Hari Ini</span>
      </div>
      <p class="font-body-sm text-body-sm text-on-surface">
        <?= e($storeSettings['manual_brew_highlight']) ?>
      </p>
    </div>

    <!-- Fasilitas Ruang -->
    <div class="pt-1 flex flex-col gap-2">
      <span class="font-caption text-caption text-text-muted uppercase tracking-wider font-semibold">Fasilitas Ruang</span>
      <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
        <div class="flex items-center gap-2 p-2.5 rounded-lg bg-surface-subtle/70 text-on-surface">
          <span class="material-symbols-outlined text-[18px] text-secondary">power</span>
          <span class="font-caption text-caption font-semibold">Colokan Melimpah</span>
        </div>
        <button type="button" onclick="document.getElementById('wifi-info-modal').classList.remove('hidden')" class="flex items-center gap-2 p-2.5 rounded-lg bg-surface-subtle/70 hover:bg-surface-subtle text-on-surface text-left transition-colors">
          <span class="material-symbols-outlined text-[18px] text-secondary">wifi</span>
          <span class="font-caption text-caption font-semibold">Wi-Fi Tamu</span>
        </button>
        <div class="flex items-center gap-2 p-2.5 rounded-lg bg-surface-subtle/70 text-on-surface">
          <span class="material-symbols-outlined text-[18px] text-secondary">park</span>
          <span class="font-caption text-caption font-semibold">Outdoor Sejuk</span>
        </div>
        <div class="flex items-center gap-2 p-2.5 rounded-lg bg-surface-subtle/70 text-on-surface">
          <span class="material-symbols-outlined text-[18px] text-secondary">ac_unit</span>
          <span class="font-caption text-caption font-semibold">Indoor AC Adem</span>
        </div>
      </div>
    </div>
  </section>

  <!-- 5. Menu Favorit Tamu -->
  <section class="flex flex-col gap-space-sm">
    <div class="flex items-center justify-between px-1">
      <div>
        <h2 class="font-headline-lg text-headline-lg text-primary tracking-tight">Menu Favorit Tamu</h2>
        <p class="font-caption text-caption text-text-muted">Racikan resmi tervalidasi pemilik kedai</p>
      </div>
      <a class="font-body-sm-semibold text-body-sm-semibold text-secondary hover:text-accent-terracotta-hover flex items-center gap-0.5" href="<?= e(app_url('menu.php')) ?>">
        <span>Semua</span>
        <span class="material-symbols-outlined text-[18px]">chevron_right</span>
      </a>
    </div>

    <div class="grid grid-cols-1 xs:grid-cols-2 sm:grid-cols-2 gap-space-sm">
      <?php foreach ($featuredProducts as $fp): ?>
        <?php
          $priceText = format_rupiah($fp['price'] !== null ? (int)$fp['price'] : null, (int)$fp['is_price_confirmed'] === 1);
          $imgUrl = $fp['image_url'] ? app_url($fp['image_url']) : app_url('assets/img/kopi-susu-kama.jpg');
        ?>
        <a href="<?= e(app_url('menu.php?detail=' . (int)$fp['id'])) ?>" class="bg-surface-card rounded-xl p-3.5 shadow-[0_2px_8px_rgba(56,35,20,0.06)] flex flex-col justify-between gap-3 hover:shadow-md transition-all <?= (int)$fp['is_available'] === 0 ? 'opacity-65' : '' ?>">
          <div class="relative w-full aspect-square rounded-lg overflow-hidden bg-surface-subtle">
            <img alt="<?= e($fp['name']) ?>" class="w-full h-full object-cover <?= (int)$fp['is_available'] === 0 ? 'grayscale' : '' ?>" src="<?= e($imgUrl) ?>">
            <?php if ($fp['badge_label']): ?>
              <span class="absolute top-2 left-2 px-2 py-0.5 rounded-full bg-badge-highlight-bg text-secondary font-caption text-caption font-semibold">
                <?= e($fp['badge_label']) ?>
              </span>
            <?php endif; ?>
            <?php if ((int)$fp['is_available'] === 0): ?>
              <div class="absolute inset-0 bg-primary/40 flex items-center justify-center">
                <span class="px-2.5 py-1 rounded-full bg-status-closed-bg text-status-closed-text text-xs font-bold">Habis Hari Ini</span>
              </div>
            <?php endif; ?>
          </div>
          <div class="flex flex-col gap-1">
            <h3 class="font-body-sm-semibold text-body-sm-semibold text-primary truncate"><?= e($fp['name']) ?></h3>
            <p class="font-caption text-caption text-text-muted line-clamp-2 leading-relaxed"><?= e($fp['description']) ?></p>
          </div>
          <div class="flex items-center justify-between pt-1">
            <span class="<?= $fp['price'] !== null && (int)$fp['is_price_confirmed'] === 1 ? 'font-price-md text-price-md text-primary' : 'px-2 py-0.5 rounded-full bg-status-special-bg text-status-pending-text text-xs font-semibold' ?>">
              <?= e($priceText) ?>
            </span>
            <span class="w-8 h-8 rounded-full bg-surface-subtle text-primary flex items-center justify-center">
              <span class="material-symbols-outlined text-[18px]">arrow_forward</span>
            </span>
          </div>
        </a>
      <?php endforeach; ?>
    </div>

    <a class="w-full py-3 rounded-xl bg-surface-subtle hover:bg-surface-container text-primary font-body-sm-semibold text-body-sm-semibold flex items-center justify-center gap-1.5 transition-colors min-h-[44px]" href="<?= e(app_url('menu.php')) ?>">
      <span>Lihat Semua Menu (6 Kategori)</span>
      <span class="material-symbols-outlined text-[18px]">arrow_forward</span>
    </a>
  </section>

  <!-- 6. Footer Transparansi & Link Portal Pengelola -->
  <footer class="pt-space-sm pb-space-lg flex flex-col items-center text-center gap-space-sm">
    <div class="w-10 h-0.5 rounded-full bg-outline-variant/60"></div>
    <div class="flex flex-col items-center gap-1 max-w-sm">
      <span class="font-body-sm-semibold text-body-sm-semibold text-primary"><?= e($storeSettings['store_name']) ?></span>
      <p class="font-caption text-caption text-text-muted leading-relaxed"><?= e($storeSettings['address']) ?></p>
    </div>
    <div class="flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-surface-subtle/80 text-text-muted font-caption text-caption">
      <span class="material-symbols-outlined text-[14px] text-status-open-text">verified</span>
      <span>Informasi resmi tervalidasi pemilik • Pemesanan langsung di bar</span>
    </div>
    <div class="pt-1">
      <a class="inline-flex items-center gap-1.5 text-text-muted hover:text-primary font-caption text-caption transition-colors py-1 px-2.5 rounded-md hover:bg-surface-subtle" href="<?= e(app_url(is_logged_in() ? 'modules/dashboard/index.php' : 'login.php')) ?>">
        <span class="material-symbols-outlined text-[14px]">admin_panel_settings</span>
        <span>Portal Pengelola Kedai (Admin/Owner)</span>
      </a>
    </div>
  </footer>
</div>

<!-- Modal Info Wi-Fi Kedai -->
<div id="wifi-info-modal" class="hidden fixed inset-0 z-50 bg-primary/40 backdrop-blur-sm flex items-center justify-center p-4">
  <div class="bg-surface-card rounded-2xl max-w-sm w-full p-5 shadow-xl space-y-4">
    <div class="flex items-center justify-between">
      <div class="flex items-center gap-2 text-primary font-bold">
        <span class="material-symbols-outlined text-secondary">wifi</span>
        <span>Wi-Fi Tamu kama.yk</span>
      </div>
      <button type="button" onclick="document.getElementById('wifi-info-modal').classList.add('hidden')" class="text-text-muted hover:text-primary">
        <span class="material-symbols-outlined">close</span>
      </button>
    </div>
    <div class="p-3.5 rounded-xl bg-surface-canvas space-y-2 text-sm">
      <div class="flex justify-between">
        <span class="text-text-muted">SSID:</span>
        <span class="font-mono font-bold text-primary"><?= e($storeSettings['wifi_ssid']) ?></span>
      </div>
      <div class="flex justify-between">
        <span class="text-text-muted">Password:</span>
        <span class="font-mono font-bold text-secondary"><?= e($storeSettings['wifi_password']) ?></span>
      </div>
    </div>
    <button type="button" onclick="copyText('<?= e($storeSettings['wifi_password']) ?>', 'Password Wi-Fi')" class="w-full py-2.5 rounded-xl bg-secondary text-on-secondary font-semibold text-sm">
      Salin Password Wi-Fi
    </button>
  </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
