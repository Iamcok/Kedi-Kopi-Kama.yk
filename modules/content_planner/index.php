<?php
/**
 * A-06: Content Planner & Kalender Publikasi (PRD F-06)
 * Status resmi: idea, draft, ready_to_publish, published. Publikasi manual.
 */
require_once __DIR__ . '/../../includes/auth.php';

$authUser = require_auth();
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'create_plan') {
        $title = trim((string)($_POST['title'] ?? ''));
        $type = $_POST['content_type'] ?? 'instagram_feed';
        $body = trim((string)($_POST['body'] ?? ''));
        $hashtags = trim((string)($_POST['hashtags'] ?? '#kamayk'));
        $pubDate = trim((string)($_POST['publish_date'] ?? ''));
        $status = $_POST['status'] ?? 'idea';

        if ($title === '' || $body === '' || $pubDate === '') {
            set_flash('error', 'Judul, isi rencana, dan tanggal publikasi wajib diisi.');
            redirect_to('modules/content_planner/index.php');
        }
        if (!in_array($status, ['idea', 'draft', 'ready_to_publish', 'published'], true)) {
            $status = 'idea';
        }
        $approval = is_owner() ? 'approved' : ($status === 'published' ? 'pending' : 'approved');
        if (!is_owner() && $status === 'ready_to_publish') {
            $status = 'draft';
        }

        $pdo->prepare(
            'INSERT INTO contents (code, user_id, title, content_type, body, hashtags, image_url, publish_date, status, approval_status)
             VALUES (:cd, :uid, :tt, :ct, :bd, :ht, :im, :pd, :st, :as)'
        )->execute([
            ':cd'  => 'CP-' . date('His'),
            ':uid' => $authUser['id'],
            ':tt'  => $title,
            ':ct'  => $type,
            ':bd'  => $body,
            ':ht'  => $hashtags,
            ':im'  => 'assets/img/serambi-sore.jpg',
            ':pd'  => str_replace('T', ' ', $pubDate) . ':00',
            ':st'  => $status,
            ':as'  => $approval,
        ]);
        add_audit_log($pdo, $authUser['id'], $authUser['name'], 'CREATE', 'content', (int)$pdo->lastInsertId(), "Menambahkan rencana konten \"{$title}\" ke Content Planner.");
        set_flash('success', "Rencana konten \"{$title}\" berhasil disimpan.");
        redirect_to('modules/content_planner/index.php');
    }

    if ($action === 'update_status') {
        $cid = (int)($_POST['content_id'] ?? 0);
        $newStatus = $_POST['new_status'] ?? 'draft';
        if (in_array($newStatus, ['idea', 'draft', 'ready_to_publish', 'published'], true)) {
            $pdo->prepare('UPDATE contents SET status = :st WHERE id = :id')->execute([':st' => $newStatus, ':id' => $cid]);
            add_audit_log($pdo, $authUser['id'], $authUser['name'], 'STATUS_UPDATE', 'content', $cid, "Mengubah status konten #{$cid} menjadi {$newStatus}.");
            set_flash('success', 'Status konten diperbarui menjadi ' . str_replace('_', ' ', $newStatus) . '.');
        }
        redirect_to('modules/content_planner/index.php');
    }

    if ($action === 'delete_plan') {
        $cid = (int)($_POST['content_id'] ?? 0);
        $pdo->prepare('DELETE FROM contents WHERE id = :id')->execute([':id' => $cid]);
        add_audit_log($pdo, $authUser['id'], $authUser['name'], 'DELETE', 'content', $cid, "Menghapus rencana konten #{$cid}.");
        set_flash('success', 'Rencana konten dihapus.');
        redirect_to('modules/content_planner/index.php');
    }
}

$storeSettings = get_store_settings($pdo);
$pendingCount = get_pending_approval_count($pdo);

$statusFilter = $_GET['status'] ?? 'all';
$search = trim((string)($_GET['q'] ?? ''));
$selectedId = (int)($_GET['view'] ?? 0);

$where = ['1=1'];
$params = [];
if (in_array($statusFilter, ['idea', 'draft', 'ready_to_publish', 'published'], true)) {
    $where[] = 'c.status = :st';
    $params[':st'] = $statusFilter;
}
if ($search !== '') {
    $where[] = '(c.title LIKE :q OR c.body LIKE :q)';
    $params[':q'] = '%' . $search . '%';
}

$stmt = $pdo->prepare(
    'SELECT c.*, u.name AS author_name FROM contents c LEFT JOIN users u ON u.id = c.user_id WHERE ' . implode(' AND ', $where) . ' ORDER BY c.publish_date ASC, c.id DESC'
);
$stmt->execute($params);
$contents = $stmt->fetchAll();

$activePost = null;
foreach ($contents as $item) {
    if ((int)$item['id'] === $selectedId) {
        $activePost = $item;
        break;
    }
}
if (!$activePost && !empty($contents)) {
    $activePost = $contents[0];
}

$layoutMode = 'admin';
$activeNav = 'content_planner';
$breadcrumbTitle = 'Content Planner & Kalender Publikasi';
$pageTitle = 'Content Planner & Kalender Publikasi - kama.yk';
include __DIR__ . '/../../includes/header.php';
?>

<!-- Filter & Action Header -->
<section class="bg-surface-card rounded-2xl p-4 border border-border-sand shadow-sm flex flex-col lg:flex-row lg:items-center justify-between gap-3">
  <div class="flex flex-wrap items-center gap-1.5 text-xs font-semibold">
    <?php
    $tabs = ['all' => 'Semua', 'idea' => '1. Idea', 'draft' => '2. Draft', 'ready_to_publish' => '3. Ready to Publish', 'published' => '4. Published'];
    foreach ($tabs as $tk => $tl): ?>
      <a href="?status=<?= e($tk) ?>&q=<?= urlencode($search) ?>" class="px-3 py-1.5 rounded-full transition-colors <?= $statusFilter === $tk ? 'bg-primary-container text-white' : 'bg-surface-canvas text-on-surface hover:bg-surface-subtle' ?>">
        <?= e($tl) ?>
      </a>
    <?php endforeach; ?>
  </div>
  <div class="flex flex-wrap items-center gap-2">
    <form method="get" class="flex items-center gap-1.5">
      <input type="hidden" name="status" value="<?= e($statusFilter) ?>">
      <input type="text" name="q" value="<?= e($search) ?>" placeholder="Cari rencana konten..." class="h-9 px-3 rounded-xl border border-border-sand bg-surface-canvas text-xs">
      <button type="submit" class="h-9 px-3 rounded-xl bg-surface-subtle text-primary text-xs font-semibold">Cari</button>
    </form>
    <button type="button" onclick="document.getElementById('add-plan-modal').classList.remove('hidden')" class="h-9 px-4 rounded-xl bg-secondary text-white text-xs font-bold cursor-pointer inline-flex items-center gap-1">
      <span class="material-symbols-outlined text-[16px]">add</span>
      <span>Tambah Rencana</span>
    </button>
  </div>
</section>

<div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
  <!-- LEFT 8 COLS: Kalender / Daftar Terjadwal -->
  <div class="lg:col-span-8 space-y-4">
    <div class="bg-surface-card rounded-2xl p-5 border border-border-sand shadow-sm space-y-4">
      <div class="flex items-center justify-between">
        <div>
          <h2 class="text-base font-bold text-primary">Kalender Perencanaan Publikasi (F-06)</h2>
          <p class="text-xs text-text-muted">Klik kartu konten untuk melihat pratinjau lengkap dan menandai status publikasi.</p>
        </div>
        <a href="<?= e(app_url('modules/content_studio/index.php')) ?>" class="text-xs font-bold text-secondary hover:underline">+ Buat via AI Studio</a>
      </div>

      <?php if (empty($contents)): ?>
        <div class="p-8 text-center text-xs text-text-muted bg-surface-canvas rounded-xl">
          Belum ada rencana konten pada filter ini. Mulai buat draf dari AI Content Studio atau tombol Tambah Rencana.
        </div>
      <?php else: ?>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
          <?php foreach ($contents as $ct): ?>
            <?php
              $badgeCls = match ($ct['status']) {
                  'idea' => 'bg-surface-subtle text-on-surface',
                  'draft' => 'bg-status-pending-bg text-status-pending-text',
                  'ready_to_publish' => 'bg-status-open-bg text-status-open-text',
                  'published' => 'bg-primary-container text-white',
                  default => 'bg-surface-subtle text-on-surface',
              };
              $isSelected = $activePost && (int)$activePost['id'] === (int)$ct['id'];
            ?>
            <a href="?status=<?= e($statusFilter) ?>&q=<?= urlencode($search) ?>&view=<?= (int)$ct['id'] ?>"
               class="block p-4 rounded-xl border transition-all <?= $isSelected ? 'bg-badge-highlight-bg/60 border-secondary ring-1 ring-secondary' : 'bg-surface-canvas border-border-sand hover:border-secondary/50' ?>">
              <div class="flex items-center justify-between gap-2 mb-2">
                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase <?= $badgeCls ?>"><?= e(str_replace('_', ' ', $ct['status'])) ?></span>
                <span class="font-mono text-[11px] text-secondary font-bold"><?= e(format_tanggal_id($ct['publish_date'], true)) ?></span>
              </div>
              <h3 class="text-sm font-bold text-primary truncate"><?= e($ct['title']) ?></h3>
              <p class="text-xs text-text-muted line-clamp-2 mt-1"><?= e($ct['body']) ?></p>
              <div class="flex items-center justify-between mt-3 pt-2 border-t border-border-sand/60 text-[11px] text-text-muted">
                <span><?= e($ct['content_type']) ?></span>
                <span><?= e($ct['author_name'] ?? 'Pengelola') ?></span>
              </div>
            </a>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </div>

  <!-- RIGHT 4 COLS: Panel Eksekusi Manual -->
  <div class="lg:col-span-4 space-y-4">
    <?php if ($activePost): ?>
      <div class="bg-surface-card rounded-2xl p-5 border border-border-sand shadow-sm space-y-4">
        <div class="flex items-center justify-between">
          <span class="text-xs font-bold uppercase text-secondary">Detail Konten Terpilih</span>
          <span class="font-mono text-xs font-bold text-primary"><?= e($activePost['code']) ?></span>
        </div>
        <h3 class="text-lg font-bold text-primary leading-snug"><?= e($activePost['title']) ?></h3>
        <div class="text-xs text-text-muted font-mono">Jadwal: <?= e(format_tanggal_id($activePost['publish_date'], true)) ?></div>
        <?php if ($activePost['image_url']): ?>
          <img src="<?= e(app_url($activePost['image_url'])) ?>" alt="<?= e($activePost['title']) ?>" class="w-full h-40 object-cover rounded-xl border border-border-sand">
        <?php endif; ?>
        <div class="p-3 rounded-xl bg-surface-canvas text-xs text-on-surface leading-relaxed max-h-44 overflow-y-auto whitespace-pre-line">
          <?= e($activePost['body']) ?>
          <?php if ($activePost['hashtags']): ?>
            <div class="mt-2 text-secondary font-semibold"><?= e($activePost['hashtags']) ?></div>
          <?php endif; ?>
        </div>

        <div class="p-3 rounded-xl bg-status-special-bg border-l-4 border-l-status-pending-accent text-[11px] text-on-surface-variant">
          <strong>Kepatuhan PRD F-06:</strong> Sistem tidak mempublikasikan otomatis ke Instagram. Salin teks di bawah lalu unggah manual ke <strong><?= e($storeSettings['instagram_handle']) ?></strong>.
        </div>

        <button type="button" onclick="copyText(<?= htmlspecialchars(json_encode($activePost['body'] . "\n\n" . $activePost['hashtags']), ENT_QUOTES, 'UTF-8') ?>, 'Teks & Tagar')" class="w-full py-2 rounded-xl bg-surface-subtle hover:bg-surface-dim text-primary text-xs font-bold cursor-pointer">
          Salin Teks &amp; Tagar
        </button>

        <form method="post" action="<?= e(app_url('modules/content_planner/index.php')) ?>" class="space-y-2 pt-2 border-t border-border-sand">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="update_status">
          <input type="hidden" name="content_id" value="<?= (int)$activePost['id'] ?>">
          <label class="block text-xs font-bold text-primary">Ubah Status Rencana:</label>
          <div class="flex gap-2">
            <select name="new_status" class="flex-1 h-9 px-2.5 rounded-xl border border-border-sand bg-surface-canvas text-xs">
              <option value="idea" <?= $activePost['status'] === 'idea' ? 'selected' : '' ?>>Idea</option>
              <option value="draft" <?= $activePost['status'] === 'draft' ? 'selected' : '' ?>>Draft</option>
              <option value="ready_to_publish" <?= $activePost['status'] === 'ready_to_publish' ? 'selected' : '' ?>>Ready to Publish</option>
              <option value="published" <?= $activePost['status'] === 'published' ? 'selected' : '' ?>>Published</option>
            </select>
            <button type="submit" class="h-9 px-3.5 rounded-xl bg-secondary text-white text-xs font-bold cursor-pointer">Simpan</button>
          </div>
        </form>

        <form method="post" action="<?= e(app_url('modules/content_planner/index.php')) ?>" onsubmit="return confirm('Hapus rencana konten ini?')">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="delete_plan">
          <input type="hidden" name="content_id" value="<?= (int)$activePost['id'] ?>">
          <button type="submit" class="w-full py-2 rounded-xl text-status-closed-text hover:bg-status-closed-bg text-xs font-semibold cursor-pointer">Hapus Rencana Konten</button>
        </form>
      </div>
    <?php endif; ?>
  </div>
</div>

<!-- Modal Tambah Rencana -->
<div id="add-plan-modal" class="hidden fixed inset-0 z-50 bg-primary/60 backdrop-blur-xs flex items-center justify-center p-4">
  <form method="post" action="<?= e(app_url('modules/content_planner/index.php')) ?>" class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl space-y-3.5 text-xs">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="create_plan">
    <div class="flex items-center justify-between pb-2 border-b">
      <h3 class="text-base font-bold text-primary">Tambah Rencana Konten</h3>
      <button type="button" onclick="document.getElementById('add-plan-modal').classList.add('hidden')" class="text-text-muted"><span class="material-symbols-outlined">close</span></button>
    </div>
    <div><label class="block font-bold mb-1">Judul Konten *</label><input type="text" name="title" required class="w-full h-10 px-3 rounded-xl border"></div>
    <div class="grid grid-cols-2 gap-3">
      <div>
        <label class="block font-bold mb-1">Jenis</label>
        <select name="content_type" class="w-full h-10 px-3 rounded-xl border">
          <option value="instagram_feed">Instagram Feed</option>
          <option value="story_pengumuman">Story Pengumuman</option>
          <option value="deskripsi_menu">Deskripsi Menu</option>
          <option value="whatsapp_blast">Info Komunitas</option>
        </select>
      </div>
      <div>
        <label class="block font-bold mb-1">Status Awal</label>
        <select name="status" class="w-full h-10 px-3 rounded-xl border">
          <option value="idea">Idea</option>
          <option value="draft">Draft</option>
          <?php if (is_owner()): ?><option value="ready_to_publish">Ready to Publish</option><?php endif; ?>
        </select>
      </div>
    </div>
    <div><label class="block font-bold mb-1">Jadwal Publikasi *</label><input type="datetime-local" name="publish_date" required value="<?= e(date('Y-m-d\T16:30')) ?>" class="w-full h-10 px-3 rounded-xl border"></div>
    <div><label class="block font-bold mb-1">Isi Rencana / Caption *</label><textarea name="body" required rows="3" class="w-full p-3 rounded-xl border"></textarea></div>
    <div><label class="block font-bold mb-1">Tagar</label><input type="text" name="hashtags" value="#kamayk #ngopididanurejan" class="w-full h-10 px-3 rounded-xl border"></div>
    <div class="flex justify-end gap-2 pt-2">
      <button type="button" onclick="document.getElementById('add-plan-modal').classList.add('hidden')" class="px-4 py-2 rounded-xl font-semibold">Batal</button>
      <button type="submit" class="px-5 py-2 rounded-xl bg-secondary text-white font-bold cursor-pointer">Simpan Rencana</button>
    </div>
  </form>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
