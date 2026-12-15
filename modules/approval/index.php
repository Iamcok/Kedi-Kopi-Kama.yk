<?php
/**
 * A-07: Persetujuan Owner & Audit History (PRD F-10 / FR-10)
 * Eksekusi Setujui/Tolak hanya diizinkan untuk role 'owner' di server!
 */
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../backend/approval_processor.php';

$authUser = require_auth();
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    // Pengecekan otorisasi server-side ketat: hanya Owner yang boleh menyetujui/menolak
    require_role('owner');

    $reqId = (int)($_POST['request_id'] ?? 0);
    $decision = (string)($_POST['decision'] ?? '');
    $notes = trim((string)($_POST['review_notes'] ?? ''));

    $res = process_owner_decision($pdo, $reqId, $decision, $authUser['id'], $authUser['name'], $notes);
    set_flash($res['ok'] ? 'success' : 'error', $res['ok'] ? $res['message'] : $res['error']);
    redirect_to('modules/approval/index.php');
}

$storeSettings = get_store_settings($pdo);
$pendingCount = get_pending_approval_count($pdo);

$statusFilter = $_GET['status'] ?? 'pending';
$where = '1=1';
$params = [];
if (in_array($statusFilter, ['pending', 'approved', 'rejected'], true)) {
    $where = 'r.status = :st';
    $params[':st'] = $statusFilter;
}

$stmt = $pdo->prepare(
    "SELECT r.*, req.name AS requester_name, rev.name AS reviewer_name
     FROM approval_requests r
     LEFT JOIN users req ON req.id = r.requested_by
     LEFT JOIN users rev ON rev.id = r.reviewed_by
     WHERE {$where}
     ORDER BY FIELD(r.status, 'pending', 'approved', 'rejected'), r.id DESC"
);
$stmt->execute($params);
$requests = $stmt->fetchAll();

// Audit History & Arsip Versi Produk
$auditPage = max(1, (int)($_GET['audit_page'] ?? 1));
$totalAudit = (int)$pdo->query('SELECT COUNT(*) FROM audit_logs')->fetchColumn();
$pagAudit = build_pagination($totalAudit, $auditPage, 8);
$stmtAudit = $pdo->prepare('SELECT * FROM audit_logs ORDER BY id DESC LIMIT :lim OFFSET :off');
$stmtAudit->bindValue(':lim', $pagAudit['per_page'], PDO::PARAM_INT);
$stmtAudit->bindValue(':off', $pagAudit['offset'], PDO::PARAM_INT);
$stmtAudit->execute();
$auditLogs = $stmtAudit->fetchAll();

$productVersions = $pdo->query(
    'SELECT v.*, p.name AS product_name, u.name AS changed_by_name
     FROM product_versions v
     JOIN products p ON p.id = v.product_id
     LEFT JOIN users u ON u.id = v.changed_by
     ORDER BY v.id DESC LIMIT 5'
)->fetchAll();

$layoutMode = 'admin';
$activeNav = 'approval';
$breadcrumbTitle = 'Persetujuan Owner & Audit History';
$pageTitle = 'Persetujuan Owner & Audit History — kama.yk';
include __DIR__ . '/../../includes/header.php';
?>

<section class="bg-surface-card rounded-2xl p-5 border border-border-sand shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-3">
  <div>
    <h1 class="font-headline-xl text-xl font-bold text-primary">Gerbang Persetujuan Owner &amp; Audit Trail (FR-10)</h1>
    <p class="text-xs text-text-muted mt-0.5">
      <?= is_owner()
          ? 'Anda masuk sebagai Owner (Mas Hendra) — berwenang menyetujui atau menolak pengajuan perubahan.'
          : 'Anda masuk sebagai Admin/Barista — hanya dapat memantau status pengajuan. Keputusan final di tangan Owner.' ?>
    </p>
  </div>
  <div class="inline-flex rounded-xl bg-surface-canvas p-1 text-xs font-semibold shrink-0">
    <a href="?status=pending" class="px-3 py-1.5 rounded-lg <?= $statusFilter === 'pending' ? 'bg-white text-primary shadow-xs' : 'text-text-muted' ?>">Pending (<?= $pendingCount ?>)</a>
    <a href="?status=approved" class="px-3 py-1.5 rounded-lg <?= $statusFilter === 'approved' ? 'bg-white text-primary shadow-xs' : 'text-text-muted' ?>">Disetujui</a>
    <a href="?status=rejected" class="px-3 py-1.5 rounded-lg <?= $statusFilter === 'rejected' ? 'bg-white text-primary shadow-xs' : 'text-text-muted' ?>">Ditolak</a>
    <a href="?status=all" class="px-3 py-1.5 rounded-lg <?= $statusFilter === 'all' ? 'bg-white text-primary shadow-xs' : 'text-text-muted' ?>">Semua</a>
  </div>
</section>

<div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
  <!-- LEFT 8 COLS: Antrean Diff Viewer -->
  <div class="lg:col-span-8 space-y-5">
    <?php if (empty($requests)): ?>
      <div class="bg-surface-card rounded-2xl p-8 border border-border-sand text-center text-sm text-text-muted">
        Tidak ada pengajuan pada kategori status ini.
      </div>
    <?php else: ?>
      <?php foreach ($requests as $req): ?>
        <?php
          $oldData = json_decode((string)$req['old_data_json'], true) ?: [];
          $newData = json_decode((string)$req['new_data_json'], true) ?: [];
        ?>
        <article class="bg-surface-card rounded-2xl p-6 shadow-sm border border-border-sand space-y-4">
          <div class="flex flex-wrap items-center justify-between gap-2">
            <div class="flex items-center gap-2 flex-wrap">
              <span class="px-2.5 py-1 rounded-md bg-badge-highlight-bg text-secondary text-xs font-bold"><?= e(strtoupper($req['entity_type'])) ?></span>
              <span class="font-mono text-xs text-text-muted px-2 py-0.5 rounded bg-surface-subtle"><?= e($req['request_code']) ?></span>
              <span class="px-2.5 py-0.5 rounded-full text-xs font-bold <?= $req['status'] === 'pending' ? 'bg-status-pending-bg text-status-pending-text' : ($req['status'] === 'approved' ? 'bg-status-open-bg text-status-open-text' : 'bg-status-closed-bg text-status-closed-text') ?>">
                <?= e(ucfirst($req['status'])) ?>
              </span>
            </div>
            <span class="text-xs text-text-muted"><?= e(format_tanggal_id($req['created_at'], true)) ?> • Oleh <strong><?= e($req['requester_name'] ?? 'Admin') ?></strong></span>
          </div>

          <div>
            <h2 class="text-lg font-bold text-primary"><?= e($req['title']) ?></h2>
            <?php if ($req['summary']): ?><p class="text-xs text-text-muted mt-0.5"><?= e($req['summary']) ?></p><?php endif; ?>
          </div>

          <!-- Diff Viewer: Nilai Lama vs Usulan Baru -->
          <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
            <div class="bg-status-closed-bg/60 border border-status-closed-border rounded-xl p-3.5">
              <span class="text-[10px] font-bold uppercase text-status-closed-text block mb-1">Data Saat Ini (Baseline)</span>
              <?php foreach ($oldData as $ok => $ov): ?>
                <div class="text-status-closed-text"><strong class="capitalize"><?= e((string)$ok) ?>:</strong> <span class="line-through"><?= e(is_scalar($ov) ? (string)$ov : json_encode($ov)) ?></span></div>
              <?php endforeach; ?>
            </div>
            <div class="bg-status-open-bg/60 border border-status-open-border rounded-xl p-3.5">
              <span class="text-[10px] font-bold uppercase text-status-open-text block mb-1">Usulan Perubahan Baru</span>
              <?php foreach ($newData as $nk => $nv): ?>
                <div class="text-status-open-text"><strong class="capitalize"><?= e((string)$nk) ?>:</strong> <span class="font-bold"><?= e(is_scalar($nv) ? (string)$nv : json_encode($nv)) ?></span></div>
              <?php endforeach; ?>
            </div>
          </div>

          <div class="bg-surface-subtle/70 rounded-xl p-3.5 text-xs text-on-surface-variant">
            <strong class="text-primary">Alasan Pengajuan:</strong> “<?= e($req['reason']) ?>”
          </div>

          <?php if ($req['status'] === 'pending'): ?>
            <?php if (is_owner()): ?>
              <form method="post" action="<?= e(app_url('modules/approval/index.php')) ?>" class="flex flex-col sm:flex-row sm:items-center gap-2.5 pt-2 border-t border-border-sand">
                <?= csrf_field() ?>
                <input type="hidden" name="request_id" value="<?= (int)$req['id'] ?>">
                <input type="text" name="review_notes" placeholder="Catatan Owner (opsional)..." class="flex-1 h-10 px-3 rounded-xl border border-border-sand bg-surface-canvas text-xs">
                <div class="flex gap-2 justify-end">
                  <button type="submit" name="decision" value="reject" class="px-4 py-2 rounded-xl bg-surface-subtle hover:bg-status-closed-bg text-status-closed-text text-xs font-bold cursor-pointer">Tolak</button>
                  <button type="submit" name="decision" value="approve" class="px-5 py-2 rounded-xl bg-secondary hover:bg-accent-terracotta-hover text-white text-xs font-bold cursor-pointer shadow-sm">Setujui &amp; Publikasikan</button>
                </div>
              </form>
            <?php else: ?>
              <div class="p-2.5 rounded-xl bg-status-pending-bg/50 text-status-pending-text text-xs font-semibold flex items-center gap-2">
                <span class="material-symbols-outlined text-[17px]">lock</span>
                <span>Menunggu verifikasi Owner (Mas Hendra). Admin tidak memiliki otoritas menyetujui pengajuan sendiri.</span>
              </div>
            <?php endif; ?>
          <?php else: ?>
            <div class="text-xs text-text-muted pt-2 border-t border-border-sand">
              Diputuskan oleh <strong><?= e($req['reviewer_name'] ?? 'Owner') ?></strong> pada <?= e(format_tanggal_id($req['reviewed_at'], true)) ?>
              <?php if ($req['review_notes']): ?> • Catatan: “<?= e($req['review_notes']) ?>”<?php endif; ?>
            </div>
          <?php endif; ?>
        </article>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>

  <!-- RIGHT 4 COLS: Riwayat Audit & Arsip Versi -->
  <div class="lg:col-span-4 space-y-5">
    <div class="bg-surface-card rounded-2xl p-5 border border-border-sand shadow-sm space-y-4">
      <div class="flex items-center justify-between">
        <div class="flex items-center gap-2">
          <span class="material-symbols-outlined text-secondary text-[20px]">history</span>
          <h3 class="text-base font-bold text-primary">Riwayat Audit Sah</h3>
        </div>
        <a href="<?= e(app_url('backend/export_csv.php?type=audit')) ?>" class="text-xs font-bold text-secondary hover:underline">CSV</a>
      </div>
      <div class="relative pl-5 space-y-4 before:content-[''] before:absolute before:left-2 before:top-2 before:bottom-2 before:w-[2px] before:bg-surface-subtle">
        <?php foreach ($auditLogs as $al): ?>
          <div class="relative text-xs">
            <span class="absolute -left-[18px] top-1 w-2.5 h-2.5 rounded-full bg-secondary ring-4 ring-white"></span>
            <div class="font-mono text-[11px] text-text-muted"><?= e(format_tanggal_id($al['created_at'], true)) ?></div>
            <div class="font-bold text-primary"><?= e($al['actor_label']) ?> • <?= e($al['action_type']) ?></div>
            <p class="text-on-surface-variant"><?= e($al['description']) ?></p>
          </div>
        <?php endforeach; ?>
      </div>
      <div class="flex justify-center gap-1 pt-2">
        <?php for ($i = 1; $i <= $pagAudit['total_pages']; $i++): ?>
          <a href="?status=<?= e($statusFilter) ?>&audit_page=<?= $i ?>" class="w-7 h-7 rounded-lg flex items-center justify-center text-xs font-bold <?= $i === $pagAudit['current_page'] ? 'bg-primary-container text-white' : 'bg-surface-subtle text-primary' ?>"><?= $i ?></a>
        <?php endfor; ?>
      </div>
    </div>

    <!-- Arsip Versi Produk FR-04.8 -->
    <div class="bg-surface-card rounded-2xl p-5 border border-border-sand shadow-sm space-y-3">
      <h3 class="text-sm font-bold text-primary">Arsip Versi Sebelumnya (FR-04.8)</h3>
      <?php foreach ($productVersions as $pv): ?>
        <?php $snap = json_decode((string)$pv['snapshot_json'], true) ?: []; ?>
        <div class="p-3 rounded-xl bg-surface-canvas text-xs space-y-1">
          <div class="font-bold text-primary"><?= e($pv['product_name']) ?></div>
          <div class="text-text-muted">Harga lama: <span class="font-mono"><?= e(format_rupiah(isset($snap['price']) ? (int)$snap['price'] : null, (int)($snap['is_price_confirmed'] ?? 1) === 1)) ?></span></div>
          <div class="text-[11px] text-text-muted"><?= e($pv['change_reason']) ?> • <?= e(format_tanggal_id($pv['created_at'], true)) ?></div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
