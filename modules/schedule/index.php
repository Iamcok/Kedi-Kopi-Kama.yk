<?php
/**
 * A-04: Operational Hours & Special Schedule Manager (PRD F-03, F-10)
 */
require_once __DIR__ . '/../../includes/auth.php';

$authUser = require_auth();
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'submit_special') {
        $type = $_POST['schedule_type'] ?? 'extend';
        $title = trim((string)($_POST['title'] ?? ''));
        $date = trim((string)($_POST['effective_date'] ?? ''));
        $open = trim((string)($_POST['opening_time'] ?? '16:30'));
        $close = trim((string)($_POST['closing_time'] ?? '01:00'));
        $reason = trim((string)($_POST['reason'] ?? ''));

        if ($title === '' || $date === '' || $reason === '') {
            set_flash('error', 'Judul acara, tanggal efektif, dan alasan operasional wajib diisi.');
            redirect_to('modules/schedule/index.php');
        }

        $isOwnerRole = is_owner();
        $openSql = $type === 'full_close' ? null : ($open . ':00');
        $closeSql = $type === 'full_close' ? null : ($close . ':00');

        $ins = $pdo->prepare(
            'INSERT INTO special_schedules (title, schedule_type, effective_date, opening_time, closing_time, reason, broadcast_hub, broadcast_ai, broadcast_studio, approval_status, requested_by, reviewed_by)
             VALUES (:t, :st, :ed, :ot, :ct, :rs, :bh, :ba, :bs, :as, :rq, :rv)'
        );
        $ins->execute([
            ':t'  => $title,
            ':st' => $type,
            ':ed' => $date,
            ':ot' => $openSql,
            ':ct' => $closeSql,
            ':rs' => $reason,
            ':bh' => isset($_POST['broadcast_hub']) ? 1 : 0,
            ':ba' => isset($_POST['broadcast_ai']) ? 1 : 0,
            ':bs' => isset($_POST['broadcast_studio']) ? 1 : 0,
            ':as' => $isOwnerRole ? 'approved' : 'pending',
            ':rq' => $authUser['id'],
            ':rv' => $isOwnerRole ? $authUser['id'] : null,
        ]);
        $specId = (int)$pdo->lastInsertId();

        if (!$isOwnerRole) {
            $jamTxt = $type === 'full_close' ? 'Tutup Seharian' : "{$open} - {$close} WIB";
            $pdo->prepare(
                'INSERT INTO approval_requests (request_code, entity_type, entity_id, title, summary, old_data_json, new_data_json, reason, status, requested_by)
                 VALUES (:rc, "special_schedule", :eid, :tt, :sm, :oldj, :newj, :rs, "pending", :rb)'
            )->execute([
                ':rc'   => generate_request_code('SCH'),
                ':eid'  => $specId,
                ':tt'   => 'Jadwal Khusus: ' . $title,
                ':sm'   => format_tanggal_id($date) . " • {$jamTxt}",
                ':oldj' => json_encode(['hours' => '16:30 - 01:00 WIB (Reguler)'], JSON_UNESCAPED_UNICODE),
                ':newj' => json_encode(['hours' => $jamTxt, 'date' => $date, 'type' => $type], JSON_UNESCAPED_UNICODE),
                ':rs'   => $reason,
                ':rb'   => $authUser['id'],
            ]);
            add_audit_log($pdo, $authUser['id'], $authUser['name'], 'APPROVAL_REQUEST', 'special_schedule', $specId, "Mengajukan jadwal khusus {$title} ({$date}).");
            set_flash('success', 'Pengajuan jadwal khusus berhasil dikirim ke antrean Persetujuan Owner.');
        } else {
            add_audit_log($pdo, $authUser['id'], $authUser['name'], 'CREATE', 'special_schedule', $specId, "Menetapkan jadwal khusus {$title} ({$date}).");
            set_flash('success', 'Jadwal khusus berhasil disimpan dan langsung aktif.');
        }
        redirect_to('modules/schedule/index.php');
    }

    if ($action === 'update_regular') {
        $dayId = (int)($_POST['day_id'] ?? 0);
        $open = trim((string)($_POST['opening_time'] ?? '16:30')) . ':00';
        $close = trim((string)($_POST['closing_time'] ?? '01:00')) . ':00';
        $isClosed = isset($_POST['is_closed']) ? 1 : 0;
        $note = trim((string)($_POST['traffic_note'] ?? ''));

        $st = $pdo->prepare('SELECT * FROM operating_hours WHERE id = :id LIMIT 1');
        $st->execute([':id' => $dayId]);
        $day = $st->fetch();
        if (!$day) {
            set_flash('error', 'Hari operasional tidak ditemukan.');
            redirect_to('modules/schedule/index.php');
        }

        if (is_owner()) {
            $pdo->prepare('UPDATE operating_hours SET opening_time = :ot, closing_time = :ct, is_closed = :ic, traffic_note = :tn WHERE id = :id')
                ->execute([':ot' => $open, ':ct' => $close, ':ic' => $isClosed, ':tn' => $note, ':id' => $dayId]);
            add_audit_log($pdo, $authUser['id'], $authUser['name'], 'UPDATE', 'operating_hours', $dayId, "Memperbarui jadwal reguler hari {$day['day_name']}.");
            set_flash('success', "Jadwal reguler hari {$day['day_name']} diperbarui.");
        } else {
            $oldH = (int)$day['is_closed'] === 1 ? 'Tutup' : substr($day['opening_time'], 0, 5) . ' - ' . substr($day['closing_time'], 0, 5) . ' WIB';
            $newH = $isClosed === 1 ? 'Tutup' : substr($open, 0, 5) . ' - ' . substr($close, 0, 5) . ' WIB';
            $pdo->prepare(
                'INSERT INTO approval_requests (request_code, entity_type, entity_id, title, summary, old_data_json, new_data_json, reason, status, requested_by)
                 VALUES (:rc, "operating_hours", :eid, :tt, :sm, :oldj, :newj, :rs, "pending", :rb)'
            )->execute([
                ':rc'   => generate_request_code('OPR'),
                ':eid'  => $dayId,
                ':tt'   => 'Perubahan Jam Reguler: ' . $day['day_name'],
                ':sm'   => "Dari {$oldH} menjadi {$newH}",
                ':oldj' => json_encode(['hours' => $oldH], JSON_UNESCAPED_UNICODE),
                ':newj' => json_encode(['opening_time' => $open, 'closing_time' => $close, 'is_closed' => $isClosed, 'traffic_note' => $note, 'hours' => $newH], JSON_UNESCAPED_UNICODE),
                ':rs'   => 'Usulan penyesuaian jadwal reguler mingguan oleh admin.',
                ':rb'   => $authUser['id'],
            ]);
            set_flash('success', "Usulan perubahan jadwal reguler hari {$day['day_name']} dikirim ke Owner.");
        }
        redirect_to('modules/schedule/index.php');
    }
}

$storeSettings = get_store_settings($pdo);
$opStatus = get_today_operational_status($pdo, $storeSettings);
$pendingCount = get_pending_approval_count($pdo);

$regularHours = $pdo->query('SELECT * FROM operating_hours ORDER BY day_index ASC')->fetchAll();
$todayDayIndex = (int)date('N');

$statusFilter = $_GET['status'] ?? 'all';
$sqlSpec = "SELECT s.*, u.name AS requester_name FROM special_schedules s LEFT JOIN users u ON u.id = s.requested_by WHERE 1=1";
$paramsSpec = [];
if (in_array($statusFilter, ['pending', 'approved', 'rejected'], true)) {
    $sqlSpec .= ' AND s.approval_status = :st';
    $paramsSpec[':st'] = $statusFilter;
}
$sqlSpec .= ' ORDER BY s.effective_date ASC, s.id DESC';
$stmtSpec = $pdo->prepare($sqlSpec);
$stmtSpec->execute($paramsSpec);
$specialSchedules = $stmtSpec->fetchAll();

$opLogs = $pdo->query("SELECT * FROM audit_logs WHERE entity_type IN ('special_schedule','operating_hours','store_setting') ORDER BY id DESC LIMIT 5")->fetchAll();

$layoutMode = 'admin';
$activeNav = 'schedule';
$breadcrumbTitle = 'Jam Operasional & Jadwal Khusus';
$pageTitle = 'Jam Operasional & Jadwal Khusus - kama.yk';
include __DIR__ . '/../../includes/header.php';
?>

<!-- Status Banner -->
<section class="bg-surface-card rounded-2xl border border-border-sand p-4 shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-3">
  <div>
    <div class="text-xs font-bold text-text-muted uppercase">Status Operasional Hari Ini</div>
    <div class="flex items-center gap-2 mt-1">
      <span class="px-2.5 py-0.5 rounded-full text-xs font-bold <?= $opStatus['state'] === 'open' ? 'bg-status-open-bg text-status-open-text' : ($opStatus['state'] === 'special' ? 'bg-status-special-bg text-status-pending-text' : 'bg-status-closed-bg text-status-closed-text') ?>">
        <?= e($opStatus['badge_text']) ?>
      </span>
      <span class="text-xs text-text-muted font-mono"><?= e($opStatus['hours_label']) ?></span>
    </div>
  </div>
  <a href="<?= e(app_url('modules/dashboard/index.php')) ?>" class="px-3.5 py-2 rounded-xl bg-surface-canvas border border-border-sand text-xs font-semibold text-primary hover:bg-surface-subtle">
    Saklar Darurat di Master Hub &rarr;
  </a>
</section>

<div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
  <!-- LEFT 8 COLS -->
  <div class="lg:col-span-8 space-y-6">
    <!-- Jadwal Reguler Mingguan -->
    <div class="bg-surface-card rounded-2xl p-5 shadow-sm border border-border-sand">
      <div class="mb-4">
        <div class="flex items-center gap-2">
          <span class="material-symbols-outlined text-secondary text-[22px]">date_range</span>
          <h2 class="font-headline-lg text-lg text-primary font-bold">Jadwal Reguler Mingguan (Base)</h2>
        </div>
        <p class="text-xs text-text-muted mt-0.5">Standar operasional mingguan kedai Tegalpanggung. Perubahan permanen divalidasi Owner (F-10).</p>
      </div>
      <div class="overflow-x-auto">
        <table class="w-full text-left text-xs">
          <thead>
            <tr class="bg-surface-canvas text-text-muted uppercase">
              <th class="py-2.5 px-3 rounded-l-lg font-bold">Hari</th>
              <th class="py-2.5 px-3 font-bold">Status</th>
              <th class="py-2.5 px-3 font-bold">Jam Buka</th>
              <th class="py-2.5 px-3 font-bold">Jam Tutup</th>
              <th class="py-2.5 px-3 font-bold">Catatan Trafik</th>
              <th class="py-2.5 px-3 rounded-r-lg text-right font-bold">Aksi</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-surface-subtle">
            <?php foreach ($regularHours as $rh): ?>
              <?php $isToday = ((int)$rh['day_index'] === $todayDayIndex); ?>
              <tr class="<?= $isToday ? 'bg-badge-highlight-bg/60 font-semibold' : 'hover:bg-surface-canvas/60' ?>">
                <td class="py-3 px-3 text-primary">
                  <?= e($rh['day_name']) ?>
                  <?php if ($isToday): ?><span class="ml-1 px-1.5 py-0.5 rounded bg-secondary text-white text-[10px]">Hari Ini</span><?php endif; ?>
                </td>
                <td class="py-3 px-3">
                  <?php if ((int)$rh['is_closed'] === 1): ?>
                    <span class="px-2 py-0.5 rounded-full bg-status-closed-bg text-status-closed-text text-[11px] font-bold">Libur</span>
                  <?php else: ?>
                    <span class="px-2 py-0.5 rounded-full bg-status-open-bg text-status-open-text text-[11px] font-bold">Buka Normal</span>
                  <?php endif; ?>
                </td>
                <td class="py-3 px-3 font-mono"><?= e(substr($rh['opening_time'], 0, 5)) ?> WIB</td>
                <td class="py-3 px-3 font-mono"><?= e(substr($rh['closing_time'], 0, 5)) ?> WIB</td>
                <td class="py-3 px-3 text-text-muted"><?= e($rh['traffic_note']) ?></td>
                <td class="py-3 px-3 text-right">
                  <button type="button" onclick='openEditDayModal(<?= json_encode($rh) ?>)' class="p-1.5 rounded-lg text-secondary hover:bg-surface-subtle cursor-pointer" title="Ubah Jam Reguler">
                    <span class="material-symbols-outlined text-[18px]">tune</span>
                  </button>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>

    <!-- Daftar Jadwal Khusus -->
    <div class="bg-surface-card rounded-2xl p-5 shadow-sm border border-border-sand">
      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-4">
        <div>
          <div class="flex items-center gap-2">
            <span class="material-symbols-outlined text-secondary text-[22px]">event_upcoming</span>
            <h2 class="font-headline-lg text-lg text-primary font-bold">Daftar Jadwal Khusus</h2>
          </div>
          <p class="text-xs text-text-muted">Event komunitas, maintenance mesin, atau hari libur khusus.</p>
        </div>
        <div class="inline-flex rounded-xl bg-surface-canvas p-1 text-xs font-semibold">
          <a href="?status=all" class="px-2.5 py-1 rounded-lg <?= $statusFilter === 'all' ? 'bg-white text-primary shadow-xs' : 'text-text-muted' ?>">Semua</a>
          <a href="?status=pending" class="px-2.5 py-1 rounded-lg <?= $statusFilter === 'pending' ? 'bg-white text-primary shadow-xs' : 'text-text-muted' ?>">Menunggu</a>
          <a href="?status=approved" class="px-2.5 py-1 rounded-lg <?= $statusFilter === 'approved' ? 'bg-white text-primary shadow-xs' : 'text-text-muted' ?>">Disetujui</a>
        </div>
      </div>

      <div class="space-y-3">
        <?php foreach ($specialSchedules as $sp): ?>
          <?php
            $ts = strtotime($sp['effective_date']);
            $jamTxt = $sp['schedule_type'] === 'full_close' ? 'Tutup Seharian' : substr((string)$sp['opening_time'], 0, 5) . ' - ' . substr((string)$sp['closing_time'], 0, 5) . ' WIB';
          ?>
          <div class="rounded-xl p-4 flex flex-col md:flex-row items-start md:items-center justify-between gap-3 <?= $sp['approval_status'] === 'pending' ? 'bg-status-pending-bg/40 border border-status-special-border' : 'bg-surface-canvas border border-surface-dim' ?>">
            <div class="flex items-start gap-3">
              <div class="w-12 h-12 rounded-xl bg-white flex flex-col items-center justify-center text-primary shadow-xs shrink-0">
                <span class="font-mono text-sm font-extrabold leading-none"><?= date('d', $ts) ?></span>
                <span class="text-[10px] uppercase text-secondary font-bold"><?= date('M', $ts) ?></span>
              </div>
              <div>
                <div class="flex items-center gap-2 flex-wrap">
                  <h3 class="text-sm font-bold text-primary"><?= e($sp['title']) ?></h3>
                  <span class="px-2 py-0.5 rounded-full text-[11px] font-bold <?= $sp['approval_status'] === 'approved' ? 'bg-status-open-bg text-status-open-text' : ($sp['approval_status'] === 'pending' ? 'bg-status-pending-bg text-status-pending-text' : 'bg-status-closed-bg text-status-closed-text') ?>">
                    <?= e(ucfirst($sp['approval_status'])) ?>
                  </span>
                </div>
                <p class="text-xs text-text-muted mt-0.5"><?= e($sp['reason']) ?></p>
                <div class="text-[11px] text-on-surface-variant mt-1 font-mono">Jam: <strong><?= e($jamTxt) ?></strong> • Pengaju: <?= e($sp['requester_name'] ?? 'Pengelola') ?></div>
              </div>
            </div>
            <?php if ($sp['approval_status'] === 'pending'): ?>
              <a href="<?= e(app_url('modules/approval/index.php')) ?>" class="px-3 py-1.5 rounded-xl bg-status-pending-accent text-white text-xs font-semibold shrink-0">Review di A-07</a>
            <?php endif; ?>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>

  <!-- RIGHT 4 COLS: Form Ajukan Jadwal Khusus + Audit -->
  <div class="lg:col-span-4 space-y-5">
    <div class="bg-surface-card rounded-2xl p-5 shadow-sm border border-border-sand">
      <div class="flex items-center justify-between mb-3">
        <div class="flex items-center gap-2">
          <span class="material-symbols-outlined text-secondary text-[20px]">post_add</span>
          <h2 class="text-base font-bold text-primary">Ajukan Jadwal Khusus</h2>
        </div>
        <span class="px-2 py-0.5 rounded-full bg-badge-highlight-bg text-secondary text-[10px] font-bold">F-10 Flow</span>
      </div>
      <form method="post" action="<?= e(app_url('modules/schedule/index.php')) ?>" class="space-y-3 text-xs">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="submit_special">
        <div>
          <label class="block font-bold mb-1">Judul Acara / Penyesuaian *</label>
          <input type="text" name="title" required placeholder="mis. Cupping Malam Minggu" class="w-full h-10 px-3 rounded-xl bg-surface-canvas border border-surface-dim">
        </div>
        <div>
          <label class="block font-bold mb-1">Tipe Perubahan *</label>
          <select name="schedule_type" class="w-full h-10 px-3 rounded-xl bg-surface-canvas border border-surface-dim">
            <option value="extend">Perpanjangan Jam (+Event)</option>
            <option value="early_close">Tutup Lebih Awal (Maintenance)</option>
            <option value="late_open">Buka Lebih Lambat</option>
            <option value="full_close">Tutup Penuh / Libur Khusus</option>
          </select>
        </div>
        <div>
          <label class="block font-bold mb-1">Tanggal Efektif *</label>
          <input type="date" name="effective_date" required value="<?= e(date('Y-m-d', strtotime('+1 day'))) ?>" class="w-full h-10 px-3 rounded-xl bg-surface-canvas border border-surface-dim">
        </div>
        <div class="grid grid-cols-2 gap-2">
          <div><label class="block font-bold mb-1">Jam Buka</label><input type="time" name="opening_time" value="16:30" class="w-full h-10 px-3 rounded-xl bg-surface-canvas border border-surface-dim font-mono"></div>
          <div><label class="block font-bold mb-1">Jam Tutup</label><input type="time" name="closing_time" value="23:59" class="w-full h-10 px-3 rounded-xl bg-surface-canvas border border-surface-dim font-mono"></div>
        </div>
        <div>
          <label class="block font-bold mb-1">Alasan Operasional *</label>
          <textarea name="reason" required rows="3" placeholder="Jelaskan kebutuhan jadwal khusus..." class="w-full p-3 rounded-xl bg-surface-canvas border border-surface-dim"></textarea>
        </div>
        <div class="p-3 rounded-xl bg-surface-canvas space-y-1.5">
          <label class="flex items-center gap-2"><input type="checkbox" name="broadcast_hub" checked class="accent-secondary"><span>Tampilkan di Public Hub</span></label>
          <label class="flex items-center gap-2"><input type="checkbox" name="broadcast_ai" checked class="accent-secondary"><span>Sinkron ke KAMA AI</span></label>
        </div>
        <button type="submit" class="w-full py-2.5 rounded-xl bg-secondary text-white font-bold hover:bg-accent-terracotta-hover cursor-pointer">
          <?= is_owner() ? 'Simpan & Aktifkan Jadwal' : 'Kirim Pengajuan ke Owner' ?>
        </button>
      </form>
    </div>

    <div class="bg-surface-card rounded-2xl p-5 shadow-sm border border-border-sand space-y-3">
      <h3 class="text-sm font-bold text-primary">Audit Log Operasional</h3>
      <div class="space-y-2.5 text-[11px]">
        <?php foreach ($opLogs as $ol): ?>
          <div class="border-l-2 border-secondary/40 pl-3">
            <div class="font-semibold text-primary"><?= e(date('d M H:i', strtotime($ol['created_at']))) ?> • <?= e($ol['actor_label']) ?></div>
            <p class="text-text-muted"><?= e($ol['description']) ?></p>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</div>

<!-- Modal Edit Jadwal Reguler -->
<div id="edit-day-modal" class="hidden fixed inset-0 z-50 bg-primary/60 backdrop-blur-xs flex items-center justify-center p-4">
  <form method="post" action="<?= e(app_url('modules/schedule/index.php')) ?>" class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl space-y-3.5 text-xs">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="update_regular">
    <input type="hidden" name="day_id" id="edit-day-id">
    <div class="flex items-center justify-between pb-2 border-b">
      <h3 class="text-base font-bold text-primary">Ubah Jadwal Reguler: <span id="edit-day-name"></span></h3>
      <button type="button" onclick="document.getElementById('edit-day-modal').classList.add('hidden')" class="text-text-muted"><span class="material-symbols-outlined">close</span></button>
    </div>
    <div class="grid grid-cols-2 gap-3">
      <div><label class="block font-bold mb-1">Jam Buka</label><input type="time" name="opening_time" id="edit-day-open" class="w-full h-10 px-3 rounded-xl border font-mono"></div>
      <div><label class="block font-bold mb-1">Jam Tutup</label><input type="time" name="closing_time" id="edit-day-close" class="w-full h-10 px-3 rounded-xl border font-mono"></div>
    </div>
    <label class="flex items-center gap-2 font-semibold"><input type="checkbox" name="is_closed" id="edit-day-closed" value="1" class="accent-secondary"><span>Tandai Hari Libur Reguler</span></label>
    <div>
      <label class="block font-bold mb-1">Catatan Trafik / Shift</label>
      <input type="text" name="traffic_note" id="edit-day-note" class="w-full h-10 px-3 rounded-xl border">
    </div>
    <div class="flex justify-end gap-2 pt-2">
      <button type="button" onclick="document.getElementById('edit-day-modal').classList.add('hidden')" class="px-4 py-2 rounded-xl font-semibold">Batal</button>
      <button type="submit" class="px-4 py-2 rounded-xl bg-secondary text-white font-bold cursor-pointer">
        <?= is_owner() ? 'Simpan Perubahan' : 'Ajukan ke Owner' ?>
      </button>
    </div>
  </form>
</div>
<script>
function openEditDayModal(day) {
  document.getElementById('edit-day-id').value = day.id;
  document.getElementById('edit-day-name').textContent = day.day_name;
  document.getElementById('edit-day-open').value = (day.opening_time || '16:30:00').slice(0, 5);
  document.getElementById('edit-day-close').value = (day.closing_time || '01:00:00').slice(0, 5);
  document.getElementById('edit-day-closed').checked = Number(day.is_closed) === 1;
  document.getElementById('edit-day-note').value = day.traffic_note || '';
  document.getElementById('edit-day-modal').classList.remove('hidden');
}
</script>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
