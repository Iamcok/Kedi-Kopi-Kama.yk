<?php
/**
 * A-10: Pengaturan Kedai, Profil Bisnis, Privasi OQ-04 & Manajemen Staf (PRD F-01, F-09, OQ-04)
 */
require_once __DIR__ . '/../../includes/auth.php';

$authUser = require_auth();
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'update_profile') {
        $storeName = trim((string)($_POST['store_name'] ?? ''));
        $tagline = trim((string)($_POST['tagline'] ?? ''));
        $desc = trim((string)($_POST['description'] ?? ''));
        $address = trim((string)($_POST['address'] ?? ''));
        $mapUrl = trim((string)($_POST['map_url'] ?? ''));
        $mbHighlight = trim((string)($_POST['manual_brew_highlight'] ?? ''));
        $barista = trim((string)($_POST['barista_on_duty'] ?? ''));
        $wifiSsid = trim((string)($_POST['wifi_ssid'] ?? ''));
        $wifiPass = trim((string)($_POST['wifi_password'] ?? ''));
        $igHandle = trim((string)($_POST['instagram_handle'] ?? '@KedaiKopiKama.yk'));
        $waOfficial = trim((string)($_POST['whatsapp_official'] ?? ''));
        $waConfirmed = isset($_POST['is_whatsapp_confirmed']) && $waOfficial !== '' ? 1 : 0;

        if ($storeName === '' || $tagline === '' || $address === '') {
            set_flash('error', 'Nama kedai, tagline, dan alamat wajib diisi.');
            redirect_to('modules/settings/index.php');
        }

        $old = get_store_settings($pdo);
        if (is_owner()) {
            $pdo->prepare(
                'UPDATE store_settings
                 SET store_name = :sn, tagline = :tg, description = :ds, address = :ad, map_url = :mu,
                     manual_brew_highlight = :mb, barista_on_duty = :bo, wifi_ssid = :ws, wifi_password = :wp,
                     instagram_handle = :ig, whatsapp_official = :wa, is_whatsapp_confirmed = :wc, updated_by = :ub
                 WHERE id = 1'
            )->execute([
                ':sn' => $storeName, ':tg' => $tagline, ':ds' => $desc, ':ad' => $address, ':mu' => $mapUrl,
                ':mb' => $mbHighlight, ':bo' => $barista, ':ws' => $wifiSsid, ':wp' => $wifiPass,
                ':ig' => $igHandle, ':wa' => $waOfficial !== '' ? $waOfficial : null, ':wc' => $waConfirmed, ':ub' => $authUser['id'],
            ]);
            add_audit_log($pdo, $authUser['id'], $authUser['name'], 'UPDATE_PROFILE', 'store_setting', 1, 'Memperbarui profil resmi kedai kama.yk.');
            set_flash('success', 'Profil & pengaturan kedai berhasil disimpan dan langsung aktif.');
        } else {
            // Admin mengajukan perubahan profil utama ke Owner (F-10)
            $pdo->prepare(
                'INSERT INTO approval_requests (request_code, entity_type, entity_id, title, summary, old_data_json, new_data_json, reason, status, requested_by)
                 VALUES (:rc, "store_setting", 1, :tt, :sm, :oldj, :newj, :rs, "pending", :rb)'
            )->execute([
                ':rc'   => generate_request_code('SET'),
                ':tt'   => 'Perubahan Profil & Identitas Kedai',
                ':sm'   => 'Pembaruan tagline / alamat / highlight slow-bar',
                ':oldj' => json_encode(['tagline' => $old['tagline'], 'address' => $old['address']], JSON_UNESCAPED_UNICODE),
                ':newj' => json_encode(['store_name' => $storeName, 'tagline' => $tagline, 'description' => $desc, 'address' => $address, 'map_url' => $mapUrl, 'manual_brew_highlight' => $mbHighlight], JSON_UNESCAPED_UNICODE),
                ':rs'   => 'Usulan pembaruan informasi profil resmi kedai oleh Admin.',
                ':rb'   => $authUser['id'],
            ]);
            set_flash('success', 'Usulan pembaruan profil kedai dikirim ke antrean Persetujuan Owner (F-10).');
        }
        redirect_to('modules/settings/index.php');
    }

    if ($action === 'create_staff') {
        require_role('owner');
        $name = trim((string)($_POST['name'] ?? ''));
        $email = trim(strtolower((string)($_POST['email'] ?? '')));
        $password = (string)($_POST['password'] ?? '');
        $role = ($_POST['role'] ?? 'admin') === 'owner' ? 'owner' : 'admin';
        $jobTitle = trim((string)($_POST['job_title'] ?? 'Barista Staff'));

        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 6) {
            set_flash('error', 'Nama, email valid, dan kata sandi (minimal 6 karakter) wajib diisi.');
            redirect_to('modules/settings/index.php');
        }
        $dup = $pdo->prepare('SELECT id FROM users WHERE LOWER(email) = :e LIMIT 1');
        $dup->execute([':e' => $email]);
        if ($dup->fetch()) {
            set_flash('error', 'Email sudah terdaftar di sistem.');
            redirect_to('modules/settings/index.php');
        }

        $parts = preg_split('/\s+/', $name);
        $initials = strtoupper(substr($parts[0] ?? 'K', 0, 1) . substr($parts[1] ?? '', 0, 1));
        $pdo->prepare(
            'INSERT INTO users (name, email, password_hash, role, job_title, avatar_initials, is_active) VALUES (:n, :e, :ph, :r, :jt, :ai, 1)'
        )->execute([
            ':n' => $name, ':e' => $email, ':ph' => password_hash($password, PASSWORD_BCRYPT), ':r' => $role, ':jt' => $jobTitle, ':ai' => $initials,
        ]);
        add_audit_log($pdo, $authUser['id'], $authUser['name'], 'CREATE_STAFF', 'user', (int)$pdo->lastInsertId(), "Menambahkan akun pengelola {$name} ({$role}).");
        set_flash('success', "Akun pengelola \"{$name}\" berhasil ditambahkan.");
        redirect_to('modules/settings/index.php');
    }

    if ($action === 'toggle_staff') {
        require_role('owner');
        $uid = (int)($_POST['user_id'] ?? 0);
        if ($uid === (int)$authUser['id']) {
            set_flash('error', 'Anda tidak dapat menonaktifkan akun Anda sendiri.');
            redirect_to('modules/settings/index.php');
        }
        $newState = (int)($_POST['is_active'] ?? 0) === 1 ? 1 : 0;
        $pdo->prepare('UPDATE users SET is_active = :st WHERE id = :id')->execute([':st' => $newState, ':id' => $uid]);
        add_audit_log($pdo, $authUser['id'], $authUser['name'], 'TOGGLE_STAFF', 'user', $uid, ($newState ? 'Mengaktifkan' : 'Menonaktifkan') . " akun staf #{$uid}.");
        set_flash('success', 'Status akun staf diperbarui.');
        redirect_to('modules/settings/index.php');
    }
}

$storeSettings = get_store_settings($pdo);
$pendingCount = get_pending_approval_count($pdo);
$staffList = $pdo->query('SELECT id, name, email, role, job_title, avatar_initials, is_active, created_at FROM users ORDER BY FIELD(role, "owner", "admin"), id ASC')->fetchAll();
$settingLogs = $pdo->query("SELECT * FROM audit_logs WHERE entity_type IN ('store_setting','user') ORDER BY id DESC LIMIT 5")->fetchAll();

$layoutMode = 'admin';
$activeNav = 'settings';
$breadcrumbTitle = 'Pengaturan Kedai & Profil Bisnis';
$pageTitle = 'Pengaturan Kedai & Profil Bisnis — kama.yk';
include __DIR__ . '/../../includes/header.php';
?>

<div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
  <!-- LEFT 7 COLS: Form Profil Bisnis & Privasi OQ-04 -->
  <div class="lg:col-span-7 space-y-6">
    <form method="post" action="<?= e(app_url('modules/settings/index.php')) ?>" class="bg-surface-card rounded-2xl p-6 shadow-sm border border-border-sand space-y-4 text-xs">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="update_profile">
      <div class="flex items-center justify-between pb-3 border-b border-surface-subtle">
        <div>
          <h1 class="text-lg font-bold text-primary">Profil &amp; Identitas Bisnis Kedai</h1>
          <p class="text-xs text-text-muted">Sumber kebenaran untuk Public Hub (C-01) dan KAMA AI (C-03).</p>
        </div>
        <span class="px-2.5 py-1 rounded-full bg-status-open-bg text-status-open-text font-bold">F-01 Profile</span>
      </div>

      <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
        <div><label class="block font-bold mb-1">Nama Kedai *</label><input type="text" name="store_name" required value="<?= e($storeSettings['store_name']) ?>" class="w-full h-10 px-3 rounded-xl bg-surface-canvas border border-border-sand"></div>
        <div><label class="block font-bold mb-1">Tagline Resmi (OQ-01) *</label><input type="text" name="tagline" required value="<?= e($storeSettings['tagline']) ?>" class="w-full h-10 px-3 rounded-xl bg-surface-canvas border border-border-sand"></div>
      </div>

      <div><label class="block font-bold mb-1">Deskripsi Singkat Kedai</label><textarea name="description" rows="2" class="w-full p-3 rounded-xl bg-surface-canvas border border-border-sand"><?= e($storeSettings['description']) ?></textarea></div>
      <div><label class="block font-bold mb-1">Alamat Lengkap *</label><textarea name="address" rows="2" required class="w-full p-3 rounded-xl bg-surface-canvas border border-border-sand"><?= e($storeSettings['address']) ?></textarea></div>

      <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
        <div><label class="block font-bold mb-1">Tautan Google Maps</label><input type="url" name="map_url" value="<?= e($storeSettings['map_url']) ?>" class="w-full h-10 px-3 rounded-xl bg-surface-canvas border border-border-sand font-mono"></div>
        <div><label class="block font-bold mb-1">Barista On-Duty Hari Ini</label><input type="text" name="barista_on_duty" value="<?= e($storeSettings['barista_on_duty']) ?>" class="w-full h-10 px-3 rounded-xl bg-surface-canvas border border-border-sand"></div>
      </div>

      <div><label class="block font-bold mb-1">Highlight Seduhan Manual Hari Ini</label><input type="text" name="manual_brew_highlight" value="<?= e($storeSettings['manual_brew_highlight']) ?>" class="w-full h-10 px-3 rounded-xl bg-surface-canvas border border-border-sand"></div>

      <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
        <div><label class="block font-bold mb-1">Instagram Resmi</label><input type="text" name="instagram_handle" value="<?= e($storeSettings['instagram_handle']) ?>" class="w-full h-10 px-3 rounded-xl bg-surface-canvas border border-border-sand"></div>
        <div><label class="block font-bold mb-1">Wi-Fi Tamu SSID</label><input type="text" name="wifi_ssid" value="<?= e($storeSettings['wifi_ssid']) ?>" class="w-full h-10 px-3 rounded-xl bg-surface-canvas border border-border-sand font-mono"></div>
        <div><label class="block font-bold mb-1">Password Wi-Fi</label><input type="text" name="wifi_password" value="<?= e($storeSettings['wifi_password']) ?>" class="w-full h-10 px-3 rounded-xl bg-surface-canvas border border-border-sand font-mono"></div>
      </div>

      <!-- Privasi WhatsApp OQ-04 -->
      <div class="p-4 rounded-xl bg-status-special-bg border border-status-special-border space-y-2.5">
        <div class="flex items-center justify-between">
          <strong class="text-primary">Kanal WhatsApp Business Resmi (Aturan OQ-04)</strong>
          <span class="px-2 py-0.5 rounded bg-status-pending-bg text-status-pending-text font-bold"><?= (int)$storeSettings['is_whatsapp_confirmed'] === 1 ? 'Aktif' : 'Belum Dikonfirmasi' ?></span>
        </div>
        <p class="text-[11px] text-on-surface-variant">Nomor pribadi pengelola dilarang dicantumkan. Hanya aktifkan jika nomor WhatsApp Business resmi kedai sudah siap.</p>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 items-center">
          <input type="text" name="whatsapp_official" value="<?= e($storeSettings['whatsapp_official'] ?? '') ?>" placeholder="Kosongkan jika belum ada WA Business" class="h-10 px-3 rounded-xl bg-white border border-border-sand font-mono">
          <label class="flex items-center gap-2 font-semibold cursor-pointer">
            <input type="checkbox" name="is_whatsapp_confirmed" value="1" <?= (int)$storeSettings['is_whatsapp_confirmed'] === 1 ? 'checked' : '' ?> class="accent-secondary">
            <span>Konfirmasi WA Business Resmi</span>
          </label>
        </div>
      </div>

      <div class="flex justify-end pt-2">
        <button type="submit" class="px-5 py-2.5 rounded-xl bg-secondary text-white font-bold hover:bg-accent-terracotta-hover cursor-pointer shadow-sm">
          <?= is_owner() ? 'Simpan Pengaturan Resmi' : 'Ajukan Perubahan Profil ke Owner' ?>
        </button>
      </div>
    </form>

    <!-- Audit Settings -->
    <div class="bg-surface-card rounded-2xl p-6 shadow-sm border border-border-sand space-y-3">
      <h2 class="text-base font-bold text-primary">Audit Trail Pengaturan &amp; Staf</h2>
      <div class="space-y-2.5 text-xs">
        <?php foreach ($settingLogs as $sl): ?>
          <div class="p-3 rounded-xl bg-surface-canvas flex items-center justify-between gap-3">
            <div>
              <div class="font-bold text-primary"><?= e($sl['actor_label']) ?> • <?= e($sl['action_type']) ?></div>
              <div class="text-text-muted"><?= e($sl['description']) ?></div>
            </div>
            <span class="font-mono text-[11px] text-text-muted shrink-0"><?= e(format_tanggal_id($sl['created_at'], true)) ?></span>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>

  <!-- RIGHT 5 COLS: Manajemen Staf & API Vault -->
  <div class="lg:col-span-5 space-y-6">
    <div class="bg-surface-card rounded-2xl p-6 shadow-sm border border-border-sand space-y-4">
      <div class="flex items-center justify-between pb-2 border-b border-surface-subtle">
        <div class="flex items-center gap-2">
          <span class="material-symbols-outlined text-secondary text-[22px]">group</span>
          <h2 class="text-base font-bold text-primary">Staf &amp; Pengelola (F-09)</h2>
        </div>
        <span class="text-xs text-text-muted">Role Matrix</span>
      </div>

      <div class="space-y-2.5 text-xs">
        <?php foreach ($staffList as $st): ?>
          <div class="p-3 rounded-xl <?= $st['role'] === 'owner' ? 'bg-badge-highlight-bg border border-secondary/20' : 'bg-surface-canvas' ?> flex items-center justify-between gap-2">
            <div class="flex items-center gap-2.5 min-w-0">
              <div class="w-8 h-8 rounded-full bg-primary-container text-white flex items-center justify-center font-bold shrink-0"><?= e($st['avatar_initials']) ?></div>
              <div class="min-w-0">
                <div class="font-bold text-primary truncate"><?= e($st['name']) ?></div>
                <div class="text-[11px] text-text-muted truncate"><?= e($st['email']) ?> • <?= e($st['job_title']) ?></div>
              </div>
            </div>
            <div class="flex items-center gap-1.5 shrink-0">
              <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase <?= $st['role'] === 'owner' ? 'bg-secondary text-white' : 'bg-surface-subtle text-primary' ?>"><?= e($st['role']) ?></span>
              <?php if (is_owner() && (int)$st['id'] !== (int)$authUser['id']): ?>
                <form method="post" action="<?= e(app_url('modules/settings/index.php')) ?>">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="toggle_staff">
                  <input type="hidden" name="user_id" value="<?= (int)$st['id'] ?>">
                  <input type="hidden" name="is_active" value="<?= (int)$st['is_active'] === 1 ? '0' : '1' ?>">
                  <button type="submit" class="px-2 py-0.5 rounded text-[10px] font-bold cursor-pointer <?= (int)$st['is_active'] === 1 ? 'bg-status-open-bg text-status-open-text' : 'bg-status-closed-bg text-status-closed-text' ?>">
                    <?= (int)$st['is_active'] === 1 ? 'Aktif' : 'Nonaktif' ?>
                  </button>
                </form>
              <?php endif; ?>
            </div>
          </div>
        <?php endforeach; ?>
      </div>

      <?php if (is_owner()): ?>
        <form method="post" action="<?= e(app_url('modules/settings/index.php')) ?>" class="pt-3 border-t border-surface-subtle space-y-2.5 text-xs">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="create_staff">
          <div class="font-bold text-primary">Tambah Akun Pengelola Baru (Khusus Owner)</div>
          <div class="grid grid-cols-2 gap-2">
            <input type="text" name="name" required placeholder="Nama Lengkap" class="h-9 px-3 rounded-xl border bg-surface-canvas">
            <input type="email" name="email" required placeholder="email@kama.yk" class="h-9 px-3 rounded-xl border bg-surface-canvas">
          </div>
          <div class="grid grid-cols-3 gap-2">
            <input type="password" name="password" required minlength="6" placeholder="Sandi (min 6)" class="h-9 px-3 rounded-xl border bg-surface-canvas">
            <input type="text" name="job_title" required value="Barista Staff" class="h-9 px-3 rounded-xl border bg-surface-canvas">
            <select name="role" class="h-9 px-2 rounded-xl border bg-surface-canvas">
              <option value="admin">Admin</option>
              <option value="owner">Owner</option>
            </select>
          </div>
          <button type="submit" class="w-full py-2 rounded-xl bg-primary-container text-white font-bold cursor-pointer">+ Tambah Akun Staf</button>
        </form>
      <?php else: ?>
        <div class="p-2.5 rounded-xl bg-surface-canvas text-[11px] text-text-muted">Penambahan atau penonaktifan akun staf hanya dapat dilakukan oleh Owner (Mas Hendra).</div>
      <?php endif; ?>
    </div>

    <!-- Server-Side API Vault -->
    <div class="bg-primary text-on-primary rounded-2xl p-6 shadow-md space-y-3 text-xs">
      <div class="flex items-center justify-between pb-2 border-b border-primary-light">
        <div class="flex items-center gap-2">
          <span class="material-symbols-outlined text-tertiary-fixed text-[20px]">key</span>
          <h3 class="text-base font-bold">Server-Side AI Config</h3>
        </div>
        <span class="px-2 py-0.5 rounded bg-tertiary-container text-tertiary-fixed font-bold">Server Isolated</span>
      </div>
      <p class="text-surface-dim leading-relaxed">
        Kunci API eksternal (jika dikonfigurasi) disimpan eksklusif di file <code>.env</code> sisi server dan tidak pernah terekspos ke browser klien.
      </p>
      <div class="p-3 rounded-xl bg-primary-dark/80 space-y-1.5 font-mono text-[11px]">
        <div class="flex justify-between"><span>Engine Aktif:</span><span class="text-tertiary-fixed"><?= GEMINI_API_KEY !== '' ? 'Gemini + Grounded DB' : 'Grounded Local DB Engine' ?></span></div>
        <div class="flex justify-between"><span>Zero Hallucination:</span><span class="text-tertiary-fixed">Enforced</span></div>
      </div>
    </div>
  </div>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
