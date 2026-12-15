<?php
/**
 * A-09: Generator QR Code Meja & Standee Akrilik (PRD F-08)
 */
require_once __DIR__ . '/../../includes/auth.php';

$authUser = require_auth();
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'save_qr') {
        $tableCode = preg_replace('/[^a-zA-Z0-9_-]/', '', trim((string)($_POST['table_code'] ?? '')));
        $tableName = trim((string)($_POST['table_name'] ?? ''));
        $areaName = trim((string)($_POST['area_name'] ?? ''));
        $targetRoute = $_POST['target_route'] ?? 'hub';
        $welcomeMsg = trim((string)($_POST['welcome_message'] ?? 'Sugeng rawuh di kama.yk Tegalpanggung!'));
        $status = ($_POST['status'] ?? 'active') === 'inactive' ? 'inactive' : 'active';

        if ($tableCode === '' || $tableName === '' || $areaName === '') {
            set_flash('error', 'Kode meja, nama titik meja, dan area wajib diisi.');
            redirect_to('modules/qr_code/index.php');
        }
        if (!in_array($targetRoute, ['hub', 'menu', 'chat'], true)) {
            $targetRoute = 'hub';
        }

        $exists = $pdo->prepare('SELECT id FROM qr_codes WHERE table_code = :tc LIMIT 1');
        $exists->execute([':tc' => $tableCode]);
        if ($row = $exists->fetch()) {
            $pdo->prepare(
                'UPDATE qr_codes SET table_name = :tn, area_name = :an, target_route = :tr, welcome_message = :wm, status = :st WHERE id = :id'
            )->execute([
                ':tn' => $tableName, ':an' => $areaName, ':tr' => $targetRoute, ':wm' => $welcomeMsg, ':st' => $status, ':id' => $row['id'],
            ]);
            add_audit_log($pdo, $authUser['id'], $authUser['name'], 'UPDATE_QR', 'qr_code', (int)$row['id'], "Memperbarui konfigurasi QR {$tableName} -> {$targetRoute}.");
            set_flash('success', "Konfigurasi QR \"{$tableName}\" berhasil diperbarui.");
        } else {
            $pdo->prepare(
                'INSERT INTO qr_codes (table_code, table_name, area_name, target_route, welcome_message, status) VALUES (:tc, :tn, :an, :tr, :wm, :st)'
            )->execute([
                ':tc' => $tableCode, ':tn' => $tableName, ':an' => $areaName, ':tr' => $targetRoute, ':wm' => $welcomeMsg, ':st' => $status,
            ]);
            add_audit_log($pdo, $authUser['id'], $authUser['name'], 'CREATE_QR', 'qr_code', (int)$pdo->lastInsertId(), "Menambahkan QR Meja {$tableName}.");
            set_flash('success', "Titik QR baru \"{$tableName}\" berhasil dibuat.");
        }
        redirect_to('modules/qr_code/index.php?table=' . urlencode($tableCode));
    }
}

$storeSettings = get_store_settings($pdo);
$pendingCount = get_pending_approval_count($pdo);
$qrList = $pdo->query('SELECT * FROM qr_codes ORDER BY id ASC')->fetchAll();

$selectedCode = trim((string)($_GET['table'] ?? ($qrList[2]['table_code'] ?? '07')));
$activeQr = $qrList[0] ?? null;
foreach ($qrList as $q) {
    if ($q['table_code'] === $selectedCode) {
        $activeQr = $q;
        break;
    }
}

$qrTargetUrl = app_url('qr.php?table=' . urlencode($activeQr['table_code'] ?? '07'));
// URL penuh dengan host jika diakses via HTTP
$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$fullQrUrl = $scheme . '://' . $host . $qrTargetUrl;

$layoutMode = 'admin';
$activeNav = 'qr_code';
$breadcrumbTitle = 'Generator QR Code Meja & Standee Akrilik';
$pageTitle = 'Generator QR Code Meja & Standee — kama.yk';
include __DIR__ . '/../../includes/header.php';
?>
<script src="<?= e(app_url('assets/js/qrcode.min.js')) ?>"></script>

<div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
  <!-- LEFT 7 COLS: Form + Daftar QR Meja -->
  <div class="lg:col-span-7 space-y-6">
    <div class="bg-surface-card rounded-2xl p-6 shadow-sm border border-border-sand space-y-4">
      <div class="flex items-center justify-between">
        <div>
          <h1 class="text-lg font-bold text-primary">Konfigurasi Dynamic QR Meja (F-08)</h1>
          <p class="text-xs text-text-muted">Ubah tujuan landing page tanpa perlu mencetak ulang standee akrilik meja.</p>
        </div>
        <span class="px-2.5 py-1 rounded-full bg-status-open-bg text-status-open-text text-[11px] font-bold">Dynamic Redirect</span>
      </div>

      <form method="post" action="<?= e(app_url('modules/qr_code/index.php')) ?>" class="space-y-4 text-xs">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="save_qr">
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
          <div>
            <label class="block font-bold mb-1">Kode Meja *</label>
            <input type="text" name="table_code" id="qr-table-code" required value="<?= e($activeQr['table_code'] ?? '07') ?>" class="w-full h-10 px-3 rounded-xl bg-surface-canvas border border-border-sand font-mono">
          </div>
          <div>
            <label class="block font-bold mb-1">Label Meja *</label>
            <input type="text" name="table_name" id="qr-table-name" required value="<?= e($activeQr['table_name'] ?? 'Meja 07') ?>" class="w-full h-10 px-3 rounded-xl bg-surface-canvas border border-border-sand">
          </div>
          <div>
            <label class="block font-bold mb-1">Area Duduk *</label>
            <input type="text" name="area_name" id="qr-area-name" required value="<?= e($activeQr['area_name'] ?? 'Serambi Teduh') ?>" class="w-full h-10 px-3 rounded-xl bg-surface-canvas border border-border-sand">
          </div>
        </div>

        <div>
          <label class="block font-bold mb-1.5">Opsi Destinasi Landing Page (Dynamic Route)</label>
          <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
            <?php
            $routes = [
                'hub'  => ['Public Hub', 'Status kedai, rekomendasi & menu'],
                'menu' => ['Digital Menu', 'Langsung ke katalog menu'],
                'chat' => ['KAMA AI Bot', 'Langsung asisten chat kedai'],
            ];
            foreach ($routes as $rk => $rv): ?>
              <label class="cursor-pointer">
                <input type="radio" name="target_route" value="<?= e($rk) ?>" <?= ($activeQr['target_route'] ?? 'hub') === $rk ? 'checked' : '' ?> class="sr-only peer">
                <div class="p-3 rounded-xl border border-border-sand bg-surface-canvas peer-checked:border-secondary peer-checked:bg-badge-highlight-bg transition-all">
                  <div class="font-bold text-primary"><?= e($rv[0]) ?></div>
                  <div class="text-[11px] text-text-muted mt-0.5"><?= e($rv[1]) ?></div>
                </div>
              </label>
            <?php endforeach; ?>
          </div>
        </div>

        <div>
          <label class="block font-bold mb-1">Tautan QR Permanen</label>
          <div class="flex items-center gap-2 bg-surface-canvas px-3 py-2.5 rounded-xl border border-border-sand font-mono text-xs">
            <span id="qr-url-text" class="truncate flex-1"><?= e($fullQrUrl) ?></span>
            <button type="button" onclick="copyText(document.getElementById('qr-url-text').textContent, 'Tautan QR')" class="text-secondary font-bold cursor-pointer">Salin</button>
            <a href="<?= e($qrTargetUrl) ?>" target="_blank" class="text-primary font-bold underline">Uji Buka</a>
          </div>
        </div>

        <div>
          <label class="block font-bold mb-1">Personalisasi Sapaan Meja</label>
          <textarea name="welcome_message" rows="2" class="w-full p-3 rounded-xl bg-surface-canvas border border-border-sand"><?= e($activeQr['welcome_message'] ?? '') ?></textarea>
        </div>

        <div class="flex justify-end gap-2">
          <button type="submit" class="px-5 py-2.5 rounded-xl bg-secondary text-white font-bold hover:bg-accent-terracotta-hover cursor-pointer shadow-sm">
            Simpan Konfigurasi QR
          </button>
        </div>
      </form>
    </div>

    <!-- Daftar QR Meja -->
    <div class="bg-surface-card rounded-2xl p-6 shadow-sm border border-border-sand space-y-4">
      <h2 class="text-base font-bold text-primary">Daftar Titik QR Meja &amp; Metrik Pemindaian</h2>
      <div class="overflow-x-auto">
        <table class="w-full text-left text-xs">
          <thead>
            <tr class="text-text-muted uppercase border-b border-border-sand">
              <th class="pb-2.5">Titik Meja</th>
              <th class="pb-2.5">Target Route</th>
              <th class="pb-2.5 text-right">Total Scan</th>
              <th class="pb-2.5 text-right">Aksi</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-surface-subtle">
            <?php foreach ($qrList as $ql): ?>
              <tr class="<?= ($activeQr && $ql['id'] === $activeQr['id']) ? 'bg-badge-highlight-bg/40' : '' ?>">
                <td class="py-3">
                  <div class="font-bold text-primary"><?= e($ql['table_name']) ?></div>
                  <div class="text-[11px] text-text-muted"><?= e($ql['area_name']) ?></div>
                </td>
                <td class="py-3 font-mono text-secondary"><?= e($ql['target_route']) ?> (?table=<?= e($ql['table_code']) ?>)</td>
                <td class="py-3 text-right font-mono font-bold"><?= (int)$ql['scan_count'] ?></td>
                <td class="py-3 text-right">
                  <a href="?table=<?= urlencode($ql['table_code']) ?>" class="px-2.5 py-1 rounded-lg bg-surface-subtle text-primary font-semibold hover:bg-secondary-fixed">Pratinjau / Edit</a>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <!-- RIGHT 5 COLS: Live Acrylic Standee Mockup -->
  <div class="lg:col-span-5 space-y-4 lg:sticky lg:top-20">
    <div class="bg-surface-card rounded-2xl p-6 shadow-md border border-border-sand space-y-4 print-only-card">
      <div class="flex items-center justify-between pb-2 border-b border-surface-subtle no-print">
        <span class="text-xs font-bold text-primary">Pratinjau Fisik Standee Akrilik</span>
        <span class="text-xs text-text-muted">Format A6 Tegak</span>
      </div>

      <div class="flex flex-col items-center justify-center p-4 bg-surface-canvas rounded-2xl">
        <div class="w-full max-w-[290px] bg-surface rounded-2xl p-5 shadow-xl border border-surface-subtle text-center flex flex-col items-center">
          <div class="w-8 h-8 rounded-xl bg-primary-container text-white flex items-center justify-center mb-1.5">
            <span class="material-symbols-outlined text-base">local_cafe</span>
          </div>
          <h2 class="text-xl font-extrabold text-primary leading-none">kama.yk</h2>
          <p class="text-[10px] text-text-muted mt-1 tracking-wider uppercase font-semibold">Tegalpanggung • Danurejan</p>
          <div class="mt-3 px-3 py-1 bg-badge-highlight-bg rounded-full border border-secondary/20">
            <p class="text-[11px] font-semibold text-secondary">Menu Segar • Live Status • KAMA AI</p>
          </div>

          <div id="standee-qr-container" class="mt-4 p-3 bg-white rounded-2xl shadow-sm border border-surface-subtle"></div>
          <div class="mt-1 text-[10px] font-mono text-text-muted">ECC Level H • High Tolerance</div>

          <div class="mt-3">
            <span class="text-lg font-extrabold text-primary block uppercase"><?= e($activeQr['table_name'] ?? 'MEJA 07') ?></span>
            <span class="text-xs text-text-muted font-medium uppercase"><?= e($activeQr['area_name'] ?? 'SERAMBI') ?></span>
          </div>

          <div class="mt-3.5 w-full bg-surface-container-low px-3 py-2 rounded-xl border border-surface-subtle flex items-center justify-between text-[11px]">
            <span class="font-semibold text-primary flex items-center gap-1"><span class="material-symbols-outlined text-sm">wifi</span> <?= e($storeSettings['wifi_ssid']) ?></span>
            <span class="font-mono text-secondary font-bold"><?= e($storeSettings['wifi_password']) ?></span>
          </div>
        </div>
        <div class="w-64 h-4 bg-gradient-to-r from-[#3a2012] via-[#543821] to-[#2e180b] rounded-md shadow-md -mt-1"></div>
      </div>

      <div class="grid grid-cols-2 gap-2 no-print">
        <button type="button" onclick="downloadQrSvg()" class="py-2.5 rounded-xl bg-surface-canvas border border-border-sand text-primary text-xs font-bold hover:bg-surface-subtle cursor-pointer">Unduh SVG</button>
        <button type="button" onclick="window.print()" class="py-2.5 rounded-xl bg-secondary text-white text-xs font-bold hover:bg-accent-terracotta-hover cursor-pointer">Cetak Standee A6</button>
      </div>
    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
  const container = document.getElementById('standee-qr-container');
  const url = <?= json_encode($fullQrUrl) ?>;
  window.renderQrSvg(container, url, 168);
});

function downloadQrSvg() {
  const svgEl = document.querySelector('#standee-qr-container svg');
  if (!svgEl) return;
  const blob = new Blob([svgEl.outerHTML], { type: 'image/svg+xml;charset=utf-8' });
  const link = document.createElement('a');
  link.href = URL.createObjectURL(blob);
  link.download = 'qr-kamayk-meja-<?= e($activeQr['table_code'] ?? '07') ?>.svg';
  link.click();
}
</script>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
