<?php
/**
 * A-02: Operational Master Hub Dashboard (PRD F-04)
 */
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../backend/approval_processor.php';

$authUser = require_auth();
$pdo = db();

// Handler POST aksi cepat
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'toggle_stock') {
        $prodId = (int)($_POST['product_id'] ?? 0);
        $newAvail = (int)($_POST['is_available'] ?? 0) === 1 ? 1 : 0;
        $stmtP = $pdo->prepare('SELECT name FROM products WHERE id = :id LIMIT 1');
        $stmtP->execute([':id' => $prodId]);
        $prod = $stmtP->fetch();
        if ($prod) {
            $pdo->prepare('UPDATE products SET is_available = :av WHERE id = :id')->execute([':av' => $newAvail, ':id' => $prodId]);
            add_audit_log(
                $pdo,
                $authUser['id'],
                $authUser['name'] . ' (' . ucfirst($authUser['role']) . ')',
                'STOCK_TOGGLE',
                'product',
                $prodId,
                'Menandai menu ' . $prod['name'] . ' menjadi ' . ($newAvail ? 'Tersedia' : 'Habis Hari Ini') . '.'
            );
            set_flash('success', 'Status stok "' . $prod['name'] . '" diperbarui menjadi ' . ($newAvail ? 'Tersedia' : 'Habis Hari Ini') . '.');
        }
        redirect_to('modules/dashboard/index.php');
    }

    if ($action === 'emergency_close') {
        $reason = trim((string)($_POST['emergency_reason'] ?? ''));
        $until = trim((string)($_POST['emergency_until'] ?? 'Sisa Hari Ini'));
        if ($reason === '') {
            set_flash('error', 'Alasan penutupan darurat wajib dipilih atau diisi.');
        } else {
            $pdo->prepare('UPDATE store_settings SET emergency_closed = 1, emergency_reason = :r, emergency_until = :u, updated_by = :ub WHERE id = 1')
                ->execute([':r' => $reason, ':u' => $until, ':ub' => $authUser['id']]);
            add_audit_log($pdo, $authUser['id'], $authUser['name'], 'EMERGENCY_CLOSE', 'store_setting', 1, "Mengaktifkan tutup sementara darurat: {$reason} ({$until}).");
            set_flash('success', 'Status kedai diubah ke TUTUP SEMENTARA di Public Hub & KAMA AI.');
        }
        redirect_to('modules/dashboard/index.php');
    }

    if ($action === 'reopen_normal') {
        $pdo->prepare('UPDATE store_settings SET emergency_closed = 0, emergency_reason = NULL, emergency_until = NULL, updated_by = :ub WHERE id = 1')
            ->execute([':ub' => $authUser['id']]);
        add_audit_log($pdo, $authUser['id'], $authUser['name'], 'REOPEN_NORMAL', 'store_setting', 1, 'Mengembalikan status operasional kedai ke jadwal normal.');
        set_flash('success', 'Status kedai kembali NORMAL sesuai jadwal.');
        redirect_to('modules/dashboard/index.php');
    }

    if ($action === 'add_shift_note') {
        $shiftLabel = trim((string)($_POST['shift_label'] ?? 'Shift Pagi → Shift Sore'));
        $note = trim((string)($_POST['note'] ?? ''));
        if ($note === '') {
            set_flash('error', 'Catatan pergantian shift tidak boleh kosong.');
        } else {
            $pdo->prepare('INSERT INTO shift_notes (user_id, shift_label, note) VALUES (:uid, :sl, :n)')
                ->execute([':uid' => $authUser['id'], ':sl' => $shiftLabel, ':n' => $note]);
            set_flash('success', 'Catatan handover shift berhasil disimpan.');
        }
        redirect_to('modules/dashboard/index.php');
    }

    if ($action === 'quick_decision') {
        require_role('owner');
        $reqId = (int)($_POST['request_id'] ?? 0);
        $decision = (string)($_POST['decision'] ?? '');
        $res = process_owner_decision($pdo, $reqId, $decision, $authUser['id'], $authUser['name']);
        set_flash($res['ok'] ? 'success' : 'error', $res['ok'] ? $res['message'] : $res['error']);
        redirect_to('modules/dashboard/index.php');
    }
}

$storeSettings = get_store_settings($pdo);
$opStatus = get_today_operational_status($pdo, $storeSettings);
$pendingCount = get_pending_approval_count($pdo);

// Statistik KPI
$totalActiveMenus = (int)$pdo->query('SELECT COUNT(*) FROM products WHERE is_active = 1')->fetchColumn();
$availMenus = (int)$pdo->query('SELECT COUNT(*) FROM products WHERE is_active = 1 AND is_available = 1')->fetchColumn();
$soldOutMenus = $totalActiveMenus - $availMenus;
$scheduledContentCount = (int)$pdo->query("SELECT COUNT(*) FROM contents WHERE status IN ('draft','ready_to_publish')")->fetchColumn();

// Daftar cepat menu
$qQuick = trim((string)($_GET['q'] ?? ''));
$sqlQuick = "SELECT p.*, c.name AS category_name FROM products p JOIN menu_categories c ON c.id = p.category_id WHERE p.is_active = 1";
$paramsQuick = [];
if ($qQuick !== '') {
    $sqlQuick .= " AND (p.name LIKE :q OR c.name LIKE :q)";
    $paramsQuick[':q'] = '%' . $qQuick . '%';
}
$sqlQuick .= " ORDER BY p.is_available ASC, p.is_best_seller DESC, p.id ASC LIMIT 8";
$stmtQuick = $pdo->prepare($sqlQuick);
$stmtQuick->execute($paramsQuick);
$quickMenus = $stmtQuick->fetchAll();

// Antrean pending (maks 3 terbaru)
$pendingRequests = $pdo->query(
    "SELECT r.*, u.name AS requester_name
     FROM approval_requests r
     LEFT JOIN users u ON u.id = r.requested_by
     WHERE r.status = 'pending'
     ORDER BY r.id DESC LIMIT 3"
)->fetchAll();

// Audit log terbaru
$recentLogs = $pdo->query('SELECT * FROM audit_logs ORDER BY id DESC LIMIT 5')->fetchAll();

// Shift note terbaru
$latestShiftNote = $pdo->query(
    'SELECT s.*, u.name AS author_name FROM shift_notes s LEFT JOIN users u ON u.id = s.user_id ORDER BY s.id DESC LIMIT 1'
)->fetch();

$layoutMode = 'admin';
$activeNav = 'dashboard';
$breadcrumbTitle = 'Master Hub & Operational Dashboard';
$pageTitle = 'Master Hub & Operational Dashboard — kama.yk';
include __DIR__ . '/../../includes/header.php';
?>

<!-- 1. EMERGENCY & LIVE STATUS HEADER BANNER -->
<section class="bg-surface-card rounded-2xl border border-border-sand p-5 shadow-sm space-y-4">
  <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
    <div class="flex items-start sm:items-center gap-3.5">
      <div class="relative flex items-center justify-center mt-1 sm:mt-0">
        <?php $dotCls = $opStatus['state'] === 'open' ? 'bg-status-open-text' : ($opStatus['state'] === 'special' ? 'bg-status-pending-accent' : 'bg-status-closed-text'); ?>
        <span class="w-4 h-4 rounded-full <?= e($dotCls) ?>/30 animate-ping absolute"></span>
        <span class="w-3 h-3 rounded-full <?= e($dotCls) ?> relative"></span>
      </div>
      <div>
        <div class="flex flex-wrap items-center gap-2">
          <span class="text-xs font-mono font-bold tracking-wider uppercase px-2.5 py-0.5 rounded <?= $opStatus['state'] === 'open' ? 'bg-status-open-bg text-status-open-text border border-status-open-border' : ($opStatus['state'] === 'special' ? 'bg-status-special-bg text-status-pending-text border border-status-special-border' : 'bg-status-closed-bg text-status-closed-text border border-status-closed-border') ?>">
            <?= e($opStatus['badge_text']) ?>
          </span>
          <span class="text-xs text-text-muted font-medium">Danurejan Node #01</span>
        </div>
        <p class="text-xs text-on-surface-variant mt-1"><?= e($opStatus['sub_text']) ?></p>
      </div>
    </div>

    <div class="flex flex-wrap items-center gap-2">
      <?php if ((int)$storeSettings['emergency_closed'] === 1): ?>
        <form method="post" action="<?= e(app_url('modules/dashboard/index.php')) ?>">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="reopen_normal">
          <button type="submit" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-status-open-bg text-status-open-text border border-status-open-border hover:bg-emerald-100 transition-colors text-xs font-bold cursor-pointer">
            <span class="material-symbols-outlined text-[16px]">storefront</span>
            <span>Aktifkan Buka Normal Kembali</span>
          </button>
        </form>
      <?php else: ?>
        <button type="button" onclick="document.getElementById('emergency-modal').classList.remove('hidden')" class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-status-closed-bg text-status-closed-text border border-status-closed-border hover:bg-red-100 transition-colors text-xs font-semibold cursor-pointer">
          <span class="material-symbols-outlined text-[16px]">warning</span>
          <span>Tutup Sementara (Darurat)</span>
        </button>
      <?php endif; ?>
      <a href="<?= e(app_url('modules/schedule/index.php')) ?>" class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-surface-canvas text-primary border border-border-sand hover:bg-surface-subtle transition-colors text-xs font-semibold">
        <span class="material-symbols-outlined text-[16px]">more_time</span>
        <span>Atur Jam Khusus</span>
      </a>
      <a href="<?= e(app_url('modules/dashboard/index.php')) ?>" class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-surface-canvas text-secondary border border-border-sand hover:bg-surface-subtle transition-colors text-xs font-semibold">
        <span class="material-symbols-outlined text-[16px]">sync</span>
        <span>Refresh Data</span>
      </a>
    </div>
  </div>
  <div class="bg-surface-container-low border border-border-sand rounded-xl px-3.5 py-2.5 flex items-center justify-between text-xs text-on-surface">
    <div class="flex items-center gap-2">
      <span class="text-secondary font-bold">⚡</span>
      <span>Seluruh perubahan stok &amp; status darurat tersinkron langsung ke <strong>Public Hub</strong> dan <strong>KAMA AI</strong>.</span>
    </div>
    <span class="font-mono text-[11px] text-text-muted hidden md:inline">Single Source of Truth</span>
  </div>
</section>

<!-- 2. KPI GRID (4 CARDS) -->
<section class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
  <div class="bg-surface-card rounded-2xl border border-border-sand p-4 shadow-sm flex flex-col justify-between">
    <div class="flex items-start justify-between">
      <div>
        <span class="text-xs uppercase font-bold text-text-muted tracking-wide">Status Operasional</span>
        <div class="text-2xl font-extrabold text-primary mt-1"><?= $opStatus['state'] === 'open' ? 'Buka' : ($opStatus['state'] === 'special' ? 'Khusus' : 'Tutup') ?></div>
      </div>
      <div class="w-10 h-10 rounded-xl bg-status-open-bg border border-status-open-border flex items-center justify-center text-status-open-text">
        <span class="material-symbols-outlined text-[22px]">storefront</span>
      </div>
    </div>
    <div class="mt-4 pt-3 border-t border-border-sand flex flex-col gap-1">
      <div class="text-xs font-mono font-medium text-text-muted"><?= e($opStatus['hours_label']) ?></div>
      <div class="text-[11px] font-semibold text-status-open-text">Terkoneksi Public Hub (Live)</div>
    </div>
  </div>

  <div class="bg-surface-card rounded-2xl border border-border-sand p-4 shadow-sm flex flex-col justify-between">
    <div class="flex items-start justify-between">
      <div>
        <span class="text-xs uppercase font-bold text-text-muted tracking-wide">Katalog Menu Siap Saji</span>
        <div class="text-2xl font-extrabold text-primary mt-1"><?= $availMenus ?> / <?= $totalActiveMenus ?> <span class="text-sm font-normal text-text-muted">Menu</span></div>
      </div>
      <div class="w-10 h-10 rounded-xl bg-badge-highlight-bg border border-border-sand flex items-center justify-center text-secondary">
        <span class="material-symbols-outlined text-[22px]">coffee</span>
      </div>
    </div>
    <div class="mt-4 pt-3 border-t border-border-sand flex flex-col gap-1">
      <div class="text-xs font-bold <?= $soldOutMenus > 0 ? 'text-status-closed-text' : 'text-status-open-text' ?>"><?= $soldOutMenus ?> Menu Habis Hari Ini</div>
      <div class="text-[11px] text-text-muted">Update instan oleh Barista</div>
    </div>
  </div>

  <div class="bg-surface-card rounded-2xl border border-border-sand p-4 shadow-sm flex flex-col justify-between">
    <div class="flex items-start justify-between">
      <div>
        <span class="text-xs uppercase font-bold text-text-muted tracking-wide">Persetujuan Owner</span>
        <div class="text-2xl font-extrabold text-primary mt-1"><?= $pendingCount ?> <span class="text-sm font-normal text-text-muted">Pengajuan</span></div>
      </div>
      <div class="w-10 h-10 rounded-xl bg-status-pending-bg border border-[#FBE1A8] flex items-center justify-center text-status-pending-text">
        <span class="material-symbols-outlined text-[22px]">hourglass_top</span>
      </div>
    </div>
    <div class="mt-4 pt-3 border-t border-border-sand flex flex-col gap-1">
      <div class="text-xs font-semibold text-status-pending-text"><?= $pendingCount > 0 ? 'Butuh Validasi Owner' : 'Semua Tervalidasi' ?></div>
      <a href="<?= e(app_url('modules/approval/index.php')) ?>" class="text-[11px] text-secondary font-semibold hover:underline">Buka Panel Persetujuan &rarr;</a>
    </div>
  </div>

  <div class="bg-surface-card rounded-2xl border border-border-sand p-4 shadow-sm flex flex-col justify-between">
    <div class="flex items-start justify-between">
      <div>
        <span class="text-xs uppercase font-bold text-text-muted tracking-wide">Content Studio &amp; Planner</span>
        <div class="text-2xl font-extrabold text-primary mt-1"><?= $scheduledContentCount ?> <span class="text-sm font-normal text-text-muted">Konten</span></div>
      </div>
      <div class="w-10 h-10 rounded-xl bg-surface-canvas border border-border-sand flex items-center justify-center text-secondary">
        <span class="material-symbols-outlined text-[22px]">auto_awesome</span>
      </div>
    </div>
    <div class="mt-4 pt-3 border-t border-border-sand flex flex-col gap-1">
      <div class="text-xs font-mono font-medium text-secondary">Draf &amp; Siap Terbit</div>
      <a href="<?= e(app_url('modules/content_planner/index.php')) ?>" class="text-[11px] text-text-muted hover:text-secondary">Buka Kalender Publikasi &rarr;</a>
    </div>
  </div>
</section>

<!-- 3. MAIN SPLIT CONTENT (60% LEFT / 40% RIGHT) -->
<section class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
  <!-- KOLOM KIRI -->
  <div class="lg:col-span-7 space-y-6">
    <!-- Kontrol Ketersediaan Menu Cepat -->
    <div class="bg-surface-card rounded-2xl border border-border-sand shadow-sm overflow-hidden">
      <div class="p-5 border-b border-border-sand flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-surface-canvas/50">
        <div>
          <div class="flex items-center gap-2">
            <h2 class="text-base font-bold text-primary">Kontrol Ketersediaan Menu Cepat</h2>
            <span class="px-2 py-0.5 text-[10px] font-bold uppercase rounded-full bg-secondary/10 text-secondary border border-secondary/20">Quick Barista Toggle</span>
          </div>
          <p class="text-xs text-text-muted mt-0.5">Ubah status ketersediaan harian seketika di Public Hub &amp; KAMA AI.</p>
        </div>
        <form method="get" class="flex items-center gap-2">
          <input type="text" name="q" value="<?= e($qQuick) ?>" placeholder="Cari menu bar..." class="h-8 px-3 text-xs rounded-lg border border-border-sand bg-white text-on-surface focus:outline-none focus:border-secondary w-40">
          <button type="submit" class="h-8 px-2.5 rounded-lg bg-primary-container text-white text-xs font-semibold">Cari</button>
        </form>
      </div>

      <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse">
          <thead>
            <tr class="bg-surface-subtle/50 text-text-muted text-[11px] font-bold uppercase tracking-wider border-b border-border-sand">
              <th class="py-3 px-4">Menu &amp; Kategori</th>
              <th class="py-3 px-4 text-right font-mono">Harga</th>
              <th class="py-3 px-4 text-center">Approval</th>
              <th class="py-3 px-4 text-center">Ketersediaan</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-border-sand text-xs">
            <?php foreach ($quickMenus as $qm): ?>
              <?php
                $isAv = (int)$qm['is_available'] === 1;
                $harga = format_rupiah($qm['price'] !== null ? (int)$qm['price'] : null, (int)$qm['is_price_confirmed'] === 1);
              ?>
              <tr class="<?= !$isAv ? 'bg-red-50/40' : 'hover:bg-surface-canvas/40' ?> transition-colors">
                <td class="py-3 px-4">
                  <div class="flex items-center gap-3">
                    <img alt="<?= e($qm['name']) ?>" class="w-10 h-10 rounded-xl object-cover border border-border-sand shrink-0 <?= !$isAv ? 'grayscale opacity-60' : '' ?>" src="<?= e(app_url($qm['image_url'] ?: 'assets/img/kopi-susu-kama.jpg')) ?>">
                    <div>
                      <div class="font-bold <?= !$isAv ? 'text-text-muted line-through' : 'text-primary' ?>"><?= e($qm['name']) ?></div>
                      <div class="text-[11px] text-text-muted"><?= e($qm['category_name']) ?></div>
                    </div>
                  </div>
                </td>
                <td class="py-3 px-4 text-right font-mono font-bold text-primary"><?= e($harga) ?></td>
                <td class="py-3 px-4 text-center">
                  <?php if ($qm['approval_status'] === 'approved'): ?>
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-status-open-bg text-status-open-text">Tervalidasi</span>
                  <?php else: ?>
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-status-pending-bg text-status-pending-text">Pending</span>
                  <?php endif; ?>
                </td>
                <td class="py-3 px-4 text-center">
                  <form method="post" action="<?= e(app_url('modules/dashboard/index.php')) ?>" class="inline">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="toggle_stock">
                    <input type="hidden" name="product_id" value="<?= (int)$qm['id'] ?>">
                    <input type="hidden" name="is_available" value="<?= $isAv ? '0' : '1' ?>">
                    <button type="submit" class="px-3 py-1 rounded-full text-[11px] font-bold transition-colors cursor-pointer <?= $isAv ? 'bg-status-open-bg text-status-open-text hover:bg-emerald-100' : 'bg-status-closed-bg text-status-closed-text hover:bg-red-100' ?>">
                      <?= $isAv ? 'Tersedia (ON)' : 'Habis (OFF)' ?>
                    </button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <div class="p-3.5 bg-surface-canvas/60 border-t border-border-sand flex items-center justify-between">
        <span class="text-xs text-text-muted">Menampilkan <?= count($quickMenus) ?> item ringkas</span>
        <a class="inline-flex items-center gap-1 text-xs font-bold text-secondary hover:underline" href="<?= e(app_url('modules/menu/index.php')) ?>">
          <span>Kelola Semua Menu &amp; Harga Lengkap</span>
          <span class="material-symbols-outlined text-[15px]">arrow_forward</span>
        </a>
      </div>
    </div>

    <!-- 2 Bento Widgets: Jam Sibuk & Handover Shift -->
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
      <div class="bg-surface-card rounded-2xl border border-border-sand p-4 shadow-sm flex flex-col justify-between">
        <div>
          <div class="flex items-center justify-between">
            <span class="text-[11px] font-bold uppercase tracking-wider text-text-muted">Prakiraan Jam Sibuk</span>
            <span class="material-symbols-outlined text-secondary text-[20px]">trending_up</span>
          </div>
          <div class="text-lg font-bold text-primary mt-1 font-mono">16:30 - 20:00 WIB</div>
          <p class="text-xs text-text-muted mt-0.5">Sore Serambi Danurejan (Nongkrong &amp; Nugas)</p>
        </div>
        <div class="mt-4 pt-2">
          <div class="flex items-end gap-1.5 h-12 w-full">
            <div class="w-full bg-surface-subtle rounded-t h-[20%]"></div>
            <div class="w-full bg-surface-subtle rounded-t h-[35%]"></div>
            <div class="w-full bg-surface-subtle rounded-t h-[45%]"></div>
            <div class="w-full bg-secondary-container rounded-t h-[85%]"></div>
            <div class="w-full bg-secondary rounded-t h-[100%]"></div>
            <div class="w-full bg-secondary rounded-t h-[90%]"></div>
            <div class="w-full bg-surface-subtle rounded-t h-[30%]"></div>
          </div>
          <div class="flex justify-between text-[10px] text-text-muted mt-1 font-mono">
            <span>16:30</span><span>21:00 (Peak)</span><span>01:00</span>
          </div>
        </div>
      </div>

      <div class="bg-surface-card rounded-2xl border border-border-sand p-4 shadow-sm flex flex-col justify-between gap-3">
        <div>
          <div class="flex items-center justify-between">
            <span class="text-[11px] font-bold uppercase tracking-wider text-text-muted">Catatan Pergantian Shift</span>
            <span class="material-symbols-outlined text-secondary text-[20px]">assignment</span>
          </div>
          <?php if ($latestShiftNote): ?>
            <div class="text-xs font-bold text-primary mt-1"><?= e($latestShiftNote['shift_label']) ?></div>
            <div class="mt-2 p-2.5 rounded-xl bg-surface-canvas border border-border-sand text-xs text-on-surface-variant leading-relaxed">
              “<?= e($latestShiftNote['note']) ?>”
            </div>
            <div class="text-[10px] text-text-muted mt-1">Oleh <?= e($latestShiftNote['author_name'] ?? 'Barista') ?> • <?= e(format_tanggal_id($latestShiftNote['created_at'], true)) ?></div>
          <?php endif; ?>
        </div>
        <form method="post" action="<?= e(app_url('modules/dashboard/index.php')) ?>" class="flex gap-1.5">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="add_shift_note">
          <input type="text" name="note" required placeholder="Tulis catatan handover shift..." class="flex-1 h-8 px-2.5 text-xs rounded-lg border border-border-sand bg-surface-canvas">
          <button type="submit" class="h-8 px-3 rounded-lg bg-primary text-white text-xs font-semibold cursor-pointer">Kirim</button>
        </form>
      </div>
    </div>
  </div>

  <!-- KOLOM KANAN -->
  <div class="lg:col-span-5 space-y-6">
    <!-- Antrean Persetujuan Owner -->
    <div class="bg-surface-card rounded-2xl border border-border-sand shadow-sm p-5 space-y-4">
      <div class="flex items-center justify-between pb-3 border-b border-border-sand">
        <div class="flex items-center gap-2">
          <h2 class="text-base font-bold text-primary">Antrean Persetujuan Owner</h2>
          <span class="px-2 py-0.5 text-[10px] font-mono font-bold rounded-full bg-status-pending-bg text-status-pending-text"><?= $pendingCount ?> Menunggu</span>
        </div>
        <span class="text-[11px] text-text-muted font-medium">F-10 Workflow</span>
      </div>

      <?php if (empty($pendingRequests)): ?>
        <div class="p-4 rounded-xl bg-status-open-bg/50 text-status-open-text text-xs text-center font-medium">
          Seluruh pengajuan perubahan telah divalidasi Owner.
        </div>
      <?php else: ?>
        <div class="space-y-3">
          <?php foreach ($pendingRequests as $pr): ?>
            <div class="p-3.5 rounded-xl bg-surface-canvas/70 border border-border-sand space-y-2">
              <div class="flex items-start justify-between gap-2">
                <span class="text-xs font-bold text-primary"><?= e($pr['title']) ?></span>
                <span class="text-[10px] font-mono text-text-muted shrink-0"><?= e($pr['request_code']) ?></span>
              </div>
              <p class="text-[11px] text-text-muted">Diajukan oleh <strong><?= e($pr['requester_name'] ?? 'Admin') ?></strong> • <?= e($pr['summary']) ?></p>
              <?php if (is_owner()): ?>
                <div class="flex justify-end gap-2 pt-1">
                  <form method="post" action="<?= e(app_url('modules/dashboard/index.php')) ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="quick_decision">
                    <input type="hidden" name="request_id" value="<?= (int)$pr['id'] ?>">
                    <input type="hidden" name="decision" value="reject">
                    <button type="submit" class="px-3 py-1 rounded-lg text-xs font-semibold text-status-closed-text hover:bg-status-closed-bg cursor-pointer">Tolak</button>
                  </form>
                  <form method="post" action="<?= e(app_url('modules/dashboard/index.php')) ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="quick_decision">
                    <input type="hidden" name="request_id" value="<?= (int)$pr['id'] ?>">
                    <input type="hidden" name="decision" value="approve">
                    <button type="submit" class="px-3.5 py-1 rounded-lg text-xs font-bold bg-secondary text-white hover:bg-accent-terracotta-hover cursor-pointer">Setujui</button>
                  </form>
                </div>
              <?php else: ?>
                <div class="text-[11px] font-semibold text-status-pending-text pt-1">Menunggu Otorisasi Mas Hendra (Owner)</div>
              <?php endif; ?>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

      <div class="pt-2 text-center border-t border-border-sand">
        <a class="inline-flex items-center gap-1 text-xs font-bold text-secondary hover:underline" href="<?= e(app_url('modules/approval/index.php')) ?>">
          <span>Buka Panel Persetujuan &amp; Audit History</span>
          <span class="material-symbols-outlined text-[15px]">arrow_forward</span>
        </a>
      </div>
    </div>

    <!-- Audit Log Aktivitas Kedai -->
    <div class="bg-surface-card rounded-2xl border border-border-sand shadow-sm p-5 space-y-4">
      <div class="flex items-center justify-between pb-3 border-b border-border-sand">
        <div class="flex items-center gap-2">
          <h2 class="text-base font-bold text-primary">Audit Log Aktivitas Kedai</h2>
          <span class="material-symbols-outlined text-text-muted text-[18px]">history</span>
        </div>
        <a href="<?= e(app_url('backend/export_csv.php?type=audit')) ?>" class="text-xs font-bold text-secondary hover:underline">Unduh CSV</a>
      </div>
      <div class="relative pl-5 space-y-4 before:content-[''] before:absolute before:left-2 before:top-2 before:bottom-2 before:w-[2px] before:bg-border-sand">
        <?php foreach ($recentLogs as $log): ?>
          <div class="relative">
            <div class="absolute -left-[18px] top-1 w-2.5 h-2.5 rounded-full bg-secondary ring-4 ring-white"></div>
            <div class="text-xs">
              <div class="flex items-center gap-1.5 font-mono text-[11px] text-text-muted">
                <span class="font-bold text-on-surface"><?= e(date('d M H:i', strtotime($log['created_at']))) ?></span>
                <span>• <?= e($log['actor_label']) ?></span>
              </div>
              <p class="text-on-surface-variant mt-0.5"><?= e($log['description']) ?></p>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</section>

<!-- Modal Tutup Sementara Darurat -->
<div id="emergency-modal" class="hidden fixed inset-0 bg-primary/70 backdrop-blur-xs z-50 flex items-center justify-center p-4">
  <form method="post" action="<?= e(app_url('modules/dashboard/index.php')) ?>" class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-2xl border border-border-sand space-y-4">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="emergency_close">
    <div class="flex items-center justify-between pb-2 border-b border-border-sand">
      <div class="flex items-center gap-2 text-status-closed-text">
        <span class="material-symbols-outlined text-[24px]">crisis_alert</span>
        <h3 class="text-base font-bold text-primary">Penyesuaian Operasional Darurat</h3>
      </div>
      <button type="button" onclick="document.getElementById('emergency-modal').classList.add('hidden')" class="w-8 h-8 rounded-lg flex items-center justify-center text-text-muted hover:bg-surface-canvas">
        <span class="material-symbols-outlined text-[20px]">close</span>
      </button>
    </div>
    <p class="text-xs text-text-muted">Perubahan ini langsung memperbarui status kedai di Public Hub &amp; KAMA AI.</p>
    <div class="space-y-1.5">
      <label class="text-xs font-bold text-primary uppercase">Alasan Penutupan Darurat:</label>
      <select name="emergency_reason" class="w-full text-xs h-10 px-3 rounded-xl border border-border-sand bg-surface-canvas">
        <option value="Listrik Padam Area Danurejan / Gangguan Genset">Listrik Padam Area Danurejan / Gangguan Genset</option>
        <option value="Maintenance Pipa Air / Mesin Espresso">Maintenance Pipa Air / Mesin Espresso</option>
        <option value="Bahan Baku Utama (Beans &amp; Fresh Milk) Habis Total">Bahan Baku Utama (Beans &amp; Fresh Milk) Habis Total</option>
        <option value="Acara Tertutup / Private Booking Komunitas">Acara Tertutup / Private Booking Komunitas</option>
      </select>
    </div>
    <div class="space-y-1.5">
      <label class="text-xs font-bold text-primary uppercase">Durasi Perkiraan:</label>
      <select name="emergency_until" class="w-full text-xs h-10 px-3 rounded-xl border border-border-sand bg-surface-canvas">
        <option value="1 Jam ke depan">1 Jam ke depan</option>
        <option value="3 Jam ke depan">3 Jam ke depan</option>
        <option value="Sisa Hari Ini" selected>Sisa Hari Ini</option>
      </select>
    </div>
    <div class="flex justify-end gap-2 pt-3 border-t border-border-sand">
      <button type="button" onclick="document.getElementById('emergency-modal').classList.add('hidden')" class="px-4 py-2 rounded-xl text-xs font-semibold text-primary hover:bg-surface-subtle">Batal</button>
      <button type="submit" class="px-4 py-2 rounded-xl text-xs font-bold bg-status-closed-text text-white hover:bg-red-800 shadow-sm cursor-pointer">Tutup Kedai Sementara</button>
    </div>
  </form>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
