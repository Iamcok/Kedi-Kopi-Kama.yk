<?php
/**
 * A-01: Portal Masuk Autentikasi Pengelola (Owner vs Admin/Barista)
 * PRD F-09, EC-11
 */
require_once __DIR__ . '/includes/auth.php';

if (is_logged_in()) {
    redirect_to('modules/dashboard/index.php');
}

$pdo = db();
$errorMsg = '';
$submittedEmail = 'hendra@kama.yk';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $submittedEmail = trim((string)($_POST['email'] ?? ''));
    $password = (string)($_POST['password'] ?? '');

    $result = attempt_login($pdo, $submittedEmail, $password);
    if ($result['ok']) {
        set_flash('success', 'Selamat bertugas, ' . $result['user']['name'] . '!');
        redirect_to('modules/dashboard/index.php');
    }
    $errorMsg = $result['error'];
}

$layoutMode = 'auth';
$pageTitle = 'kama.yk | Portal Keamanan & Autentikasi';
include __DIR__ . '/includes/header.php';
?>
<div class="w-full max-w-6xl mx-auto flex flex-col gap-space-lg">
  <!-- Top Minimal Status Bar -->
  <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-space-sm pb-space-sm px-space-xs">
    <div class="flex items-center gap-space-sm">
      <span class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-primary-container text-surface-bright shadow-sm">
        <span class="material-symbols-outlined text-[18px]">security</span>
      </span>
      <div>
        <span class="font-headline-lg text-headline-lg tracking-tight text-primary">Portal Operasional kama<span class="text-secondary">.yk</span></span>
        <span class="font-caption text-caption text-text-muted ml-2 hidden sm:inline">Node Tegalpanggung • Autentikasi Server-Side</span>
      </div>
    </div>
    <div class="flex items-center gap-space-md font-caption text-caption text-text-muted">
      <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-status-open-bg text-status-open-text font-semibold">
        <span class="w-1.5 h-1.5 rounded-full bg-status-open-text animate-ping"></span>
        Portal Pengelola Aktif
      </span>
      <span class="font-price-sm text-price-sm text-text-muted" id="realtime-clock">WIB --:--:--</span>
    </div>
  </div>

  <!-- Split Authentication Architecture -->
  <div class="grid grid-cols-1 lg:grid-cols-12 gap-space-xl items-stretch">
    <!-- Left Column: Separation of Duties -->
    <div class="lg:col-span-6 flex flex-col justify-between p-space-xl sm:p-space-2xl rounded-2xl bg-surface-container-low shadow-sm relative overflow-hidden">
      <div class="absolute -right-16 -bottom-16 w-80 h-80 rounded-full bg-surface-container opacity-60 blur-3xl pointer-events-none"></div>
      <div class="flex flex-col gap-space-lg relative z-10">
        <div>
          <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-badge-highlight-bg text-secondary font-caption text-caption mb-space-sm">
            <span class="material-symbols-outlined text-[14px]">nest_eco_leaf</span>
            <span>Merajut Asa di Danurejan</span>
          </div>
          <h1 class="font-headline-2xl text-headline-2xl text-primary tracking-tight">
            Akses Kendali Kedai, <br>
            <span class="text-secondary">Kenyamanan &amp; Ketepatan Rasa.</span>
          </h1>
          <p class="font-body-md text-body-md text-text-muted mt-space-sm">
            Sistem manajemen internal untuk kesinambungan operasional bar, pembaruan katalog &amp; jadwal, serta tata kelola persetujuan pemilik.
          </p>
        </div>

        <div class="flex flex-col gap-space-sm">
          <!-- Owner Card -->
          <div class="p-space-md rounded-xl bg-surface-card shadow-sm flex flex-col gap-space-xs">
            <div class="flex items-center justify-between">
              <div class="flex items-center gap-2">
                <span class="w-8 h-8 rounded-lg bg-primary-container text-surface-bright flex items-center justify-center">
                  <span class="material-symbols-outlined text-[18px]">verified</span>
                </span>
                <div>
                  <h2 class="font-bold text-primary text-sm sm:text-base">Owner (Mas Hendra)</h2>
                  <span class="font-caption text-caption text-text-muted">Hak Akses Utama &amp; Penentu Kebijakan</span>
                </div>
              </div>
              <span class="px-2 py-0.5 rounded-full bg-badge-highlight-bg text-secondary font-caption text-caption">Full Authority</span>
            </div>
            <ul class="font-body-sm text-body-sm text-on-surface-variant flex flex-col gap-1 pl-10 mt-1">
              <li class="flex items-center gap-1.5"><span class="material-symbols-outlined text-[15px] text-secondary">check_circle</span><span>Otoritas Final Penetapan Harga &amp; Promo (F-02, F-03)</span></li>
              <li class="flex items-center gap-1.5"><span class="material-symbols-outlined text-[15px] text-secondary">check_circle</span><span>Persetujuan Jadwal, Konten &amp; Audit History (F-10)</span></li>
            </ul>
          </div>

          <!-- Admin / Barista Card -->
          <div class="p-space-md rounded-xl bg-surface-card shadow-sm flex flex-col gap-space-xs">
            <div class="flex items-center justify-between">
              <div class="flex items-center gap-2">
                <span class="w-8 h-8 rounded-lg bg-surface-container text-primary flex items-center justify-center">
                  <span class="material-symbols-outlined text-[18px]">badge</span>
                </span>
                <div>
                  <h2 class="font-bold text-primary text-sm sm:text-base">Admin / Barista (Raka &amp; Bayu)</h2>
                  <span class="font-caption text-caption text-text-muted">Aktivitas Meja Bar &amp; Konten Harian</span>
                </div>
              </div>
              <span class="px-2 py-0.5 rounded-full bg-surface-container-high text-on-surface-variant font-caption text-caption">Shift Operator</span>
            </div>
            <ul class="font-body-sm text-body-sm text-on-surface-variant flex flex-col gap-1 pl-10 mt-1">
              <li class="flex items-center gap-1.5"><span class="material-symbols-outlined text-[15px] text-text-muted">sync</span><span>Toggle Stok Habis &amp; Status Operasional Harian</span></li>
              <li class="flex items-center gap-1.5"><span class="material-symbols-outlined text-[15px] text-text-muted">edit_note</span><span>Usulan Harga, Jadwal Khusus &amp; AI Content Studio</span></li>
            </ul>
          </div>
        </div>
      </div>

      <div class="mt-space-lg pt-space-md flex items-start gap-3 text-text-muted relative z-10">
        <span class="material-symbols-outlined text-[20px] text-secondary shrink-0 mt-0.5">shield_lock</span>
        <p class="font-caption text-caption">
          <strong class="text-primary">Protokol Keamanan Kedai:</strong> Kunci API dan autentikasi diamankan di sisi server menggunakan hash Bcrypt dan token CSRF.
        </p>
      </div>
    </div>

    <!-- Right Column: Login Form -->
    <div class="lg:col-span-6 flex flex-col justify-center">
      <div class="p-space-xl sm:p-space-2xl rounded-2xl bg-surface-card shadow-md flex flex-col gap-space-lg">
        <div class="flex flex-col gap-1">
          <div class="flex items-center justify-between">
            <span class="font-body-sm-semibold text-secondary tracking-wider uppercase">Gerbang Masuk</span>
            <span class="inline-flex items-center gap-1 font-caption text-caption text-status-open-text px-2 py-0.5 rounded-full bg-status-open-bg">
              <span class="w-1.5 h-1.5 rounded-full bg-status-open-text"></span> Session Guard
            </span>
          </div>
          <h2 class="font-headline-xl text-headline-xl text-primary">Verifikasi Identitas Pengelola</h2>
          <p class="font-body-sm text-body-sm text-text-muted">Pilih profil shift atau masukkan akun terdaftar Anda.</p>
        </div>

        <!-- Quick Role Switcher -->
        <div class="p-1 rounded-xl bg-surface-container flex gap-1">
          <button type="button" id="tab-owner" onclick="switchRole('owner')" class="flex-1 py-2 px-3 rounded-lg font-body-sm-semibold text-sm text-center transition-all bg-surface-card text-primary shadow-sm flex items-center justify-center gap-1.5">
            <span class="material-symbols-outlined text-[18px] text-secondary">workspace_premium</span>
            <span>Mas Hendra (Owner)</span>
          </button>
          <button type="button" id="tab-barista" onclick="switchRole('barista')" class="flex-1 py-2 px-3 rounded-lg font-body-sm-semibold text-sm text-center transition-all text-text-muted hover:text-primary flex items-center justify-center gap-1.5">
            <span class="material-symbols-outlined text-[18px]">coffee_maker</span>
            <span>Raka / Bayu (Admin)</span>
          </button>
        </div>

        <?php if ($errorMsg !== ''): ?>
        <div class="p-space-md rounded-xl bg-status-closed-bg text-status-closed-text border border-status-closed-border flex flex-col gap-1" role="alert">
          <div class="flex items-center gap-2">
            <span class="material-symbols-outlined text-[20px]">error</span>
            <span class="font-body-sm-semibold text-sm">Autentikasi Ditolak</span>
          </div>
          <p class="font-caption text-caption ml-7 text-on-surface"><?= e($errorMsg) ?></p>
        </div>
        <?php endif; ?>

        <form method="post" action="<?= e(app_url('login.php')) ?>" class="flex flex-col gap-space-md">
          <?= csrf_field() ?>
          <div class="flex flex-col gap-1.5">
            <label for="user-email" class="font-body-sm-semibold text-body-sm-semibold text-primary flex justify-between items-center">
              <span>Email Pengelola</span>
              <span class="font-caption text-caption text-text-muted">Domain: @kama.yk</span>
            </label>
            <div class="relative flex items-center">
              <span class="material-symbols-outlined text-[20px] text-text-muted absolute left-3.5 pointer-events-none">alternate_email</span>
              <input id="user-email" name="email" type="email" required value="<?= e($submittedEmail) ?>" placeholder="nama@kama.yk"
                     class="w-full h-12 pl-11 pr-4 rounded-xl bg-surface-canvas border border-outline-variant text-on-surface font-body-md text-body-md outline-none focus:border-secondary focus:ring-2 focus:ring-secondary/20">
            </div>
          </div>

          <div class="flex flex-col gap-1.5">
            <label for="password" class="font-body-sm-semibold text-body-sm-semibold text-primary">Kata Sandi</label>
            <div class="relative flex items-center">
              <span class="material-symbols-outlined text-[20px] text-text-muted absolute left-3.5 pointer-events-none">key</span>
              <input id="password" name="password" type="password" required placeholder="Masukkan kata sandi"
                     class="w-full h-12 pl-11 pr-12 rounded-xl bg-surface-canvas border border-outline-variant text-on-surface font-body-md text-body-md outline-none focus:border-secondary focus:ring-2 focus:ring-secondary/20">
              <button type="button" onclick="togglePasswordVisibility()" aria-label="Toggle sandi" class="absolute right-3.5 text-text-muted hover:text-primary p-1">
                <span class="material-symbols-outlined text-[20px]" id="eye-icon">visibility</span>
              </button>
            </div>
          </div>

          <button type="submit" class="w-full h-12 mt-1 rounded-xl bg-primary text-surface-bright font-body-sm-semibold text-body-sm-semibold flex items-center justify-center gap-2 shadow-md hover:bg-primary-light active:scale-[0.99] transition-all cursor-pointer">
            <span id="btn-text">Masuk ke Dashboard Operasional</span>
            <span class="material-symbols-outlined text-[18px]">arrow_forward</span>
          </button>
        </form>

        <!-- Akun Demo Info Box -->
        <div class="p-3.5 rounded-xl bg-surface-container-low border border-outline-variant/40 text-xs space-y-1.5">
          <div class="font-bold text-primary flex items-center gap-1.5">
            <span class="material-symbols-outlined text-[16px] text-secondary">info</span>
            <span>Akun Demo Pengujian (XAMPP Lokal):</span>
          </div>
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 font-mono text-[11px] text-on-surface-variant">
            <div class="bg-white/80 p-2 rounded-lg">
              <div class="font-bold text-secondary">Owner (Full Authority)</div>
              <div>Email: hendra@kama.yk</div>
              <div>Pass: kamaDanurejan2025!</div>
            </div>
            <div class="bg-white/80 p-2 rounded-lg">
              <div class="font-bold text-primary">Admin / Barista</div>
              <div>Email: raka@kama.yk</div>
              <div>Pass: barista2025!</div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
function updateLiveClock() {
  const el = document.getElementById('realtime-clock');
  if (!el) return;
  const now = new Date();
  el.textContent = 'WIB ' + String(now.getHours()).padStart(2, '0') + ':' + String(now.getMinutes()).padStart(2, '0') + ':' + String(now.getSeconds()).padStart(2, '0');
}
setInterval(updateLiveClock, 1000);
updateLiveClock();

function switchRole(role) {
  const tabOwner = document.getElementById('tab-owner');
  const tabBarista = document.getElementById('tab-barista');
  const emailInput = document.getElementById('user-email');
  const activeCls = 'flex-1 py-2 px-3 rounded-lg font-body-sm-semibold text-sm text-center transition-all bg-surface-card text-primary shadow-sm flex items-center justify-center gap-1.5';
  const idleCls = 'flex-1 py-2 px-3 rounded-lg font-body-sm-semibold text-sm text-center transition-all text-text-muted hover:text-primary flex items-center justify-center gap-1.5';
  if (role === 'owner') {
    tabOwner.className = activeCls;
    tabBarista.className = idleCls;
    emailInput.value = 'hendra@kama.yk';
  } else {
    tabBarista.className = activeCls;
    tabOwner.className = idleCls;
    emailInput.value = 'raka@kama.yk';
  }
}

function togglePasswordVisibility() {
  const field = document.getElementById('password');
  const icon = document.getElementById('eye-icon');
  if (field.type === 'password') {
    field.type = 'text';
    icon.textContent = 'visibility_off';
  } else {
    field.type = 'password';
    icon.textContent = 'visibility';
  }
}
</script>
<?php include __DIR__ . '/includes/footer.php'; ?>
