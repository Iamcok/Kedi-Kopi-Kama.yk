<?php
/**
 * A-08: Knowledge Base AI Manager, Simulator & Guardrails (PRD F-07, LK12 Bagian B)
 */
require_once __DIR__ . '/../../includes/auth.php';

$authUser = require_auth();
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'create_kb') {
        $code = strtoupper(trim((string)($_POST['code'] ?? '')));
        $title = trim((string)($_POST['title'] ?? ''));
        $cat = $_POST['category'] ?? 'sop';
        $content = trim((string)($_POST['content'] ?? ''));
        $keywords = trim((string)($_POST['keywords'] ?? ''));
        $source = trim((string)($_POST['source'] ?? 'Dokumen Resmi Kedai'));

        if ($code === '' || $title === '' || $content === '' || $keywords === '') {
            set_flash('error', 'Kode dokumen, judul, isi pengetahuan, dan kata kunci wajib diisi.');
            redirect_to('modules/knowledge_base/index.php');
        }
        $dup = $pdo->prepare('SELECT id FROM knowledge_base WHERE code = :c LIMIT 1');
        $dup->execute([':c' => $code]);
        if ($dup->fetch()) {
            set_flash('error', "Kode Knowledge Base {$code} sudah ada.");
            redirect_to('modules/knowledge_base/index.php');
        }

        $valStatus = is_owner() ? 'approved' : 'pending';
        $pdo->prepare(
            'INSERT INTO knowledge_base (code, title, category, content, keywords, source, validation_status, effective_date, review_date, version, updated_by)
             VALUES (:cd, :tt, :ct, :cn, :kw, :sr, :vs, CURDATE(), DATE_ADD(CURDATE(), INTERVAL 90 DAY), 1, :ub)'
        )->execute([
            ':cd' => $code, ':tt' => $title, ':ct' => $cat, ':cn' => $content, ':kw' => $keywords, ':sr' => $source, ':vs' => $valStatus, ':ub' => $authUser['id'],
        ]);
        $kbId = (int)$pdo->lastInsertId();

        if (!is_owner()) {
            $pdo->prepare(
                'INSERT INTO approval_requests (request_code, entity_type, entity_id, title, summary, old_data_json, new_data_json, reason, status, requested_by)
                 VALUES (:rc, "knowledge_base", :eid, :tt, :sm, :oldj, :newj, :rs, "pending", :rb)'
            )->execute([
                ':rc'   => generate_request_code('KB'),
                ':eid'  => $kbId,
                ':tt'   => 'Entri Knowledge Base Baru: ' . $title,
                ':sm'   => "Kode {$code} ({$cat})",
                ':oldj' => json_encode(['status' => 'Belum ada'], JSON_UNESCAPED_UNICODE),
                ':newj' => json_encode(['content' => $content, 'keywords' => $keywords], JSON_UNESCAPED_UNICODE),
                ':rs'   => "Sumber: {$source}",
                ':rb'   => $authUser['id'],
            ]);
            set_flash('success', "Entri KB \"{$code}\" disimpan dan diajukan ke Persetujuan Owner.");
        } else {
            add_audit_log($pdo, $authUser['id'], $authUser['name'], 'CREATE', 'knowledge_base', $kbId, "Menambahkan entri KB tervalidasi [{$code}] {$title}.");
            set_flash('success', "Entri KB \"{$code}\" aktif digunakan oleh KAMA AI.");
        }
        redirect_to('modules/knowledge_base/index.php');
    }

    if ($action === 'edit_kb') {
        $kbId = (int)($_POST['kb_id'] ?? 0);
        $content = trim((string)($_POST['content'] ?? ''));
        $keywords = trim((string)($_POST['keywords'] ?? ''));
        $st = $pdo->prepare('SELECT * FROM knowledge_base WHERE id = :id LIMIT 1');
        $st->execute([':id' => $kbId]);
        $kb = $st->fetch();
        if (!$kb || $content === '') {
            set_flash('error', 'Data entri KB tidak valid.');
            redirect_to('modules/knowledge_base/index.php');
        }

        if (is_owner()) {
            $pdo->prepare("UPDATE knowledge_base SET content = :cn, keywords = :kw, validation_status = 'approved', version = version + 1, updated_by = :ub WHERE id = :id")
                ->execute([':cn' => $content, ':kw' => $keywords, ':ub' => $authUser['id'], ':id' => $kbId]);
            add_audit_log($pdo, $authUser['id'], $authUser['name'], 'UPDATE', 'knowledge_base', $kbId, "Memperbarui entri KB [{$kb['code']}].");
            set_flash('success', "Entri KB [{$kb['code']}] diperbarui.");
        } else {
            $pdo->prepare(
                'INSERT INTO approval_requests (request_code, entity_type, entity_id, title, summary, old_data_json, new_data_json, reason, status, requested_by)
                 VALUES (:rc, "knowledge_base", :eid, :tt, :sm, :oldj, :newj, :rs, "pending", :rb)'
            )->execute([
                ':rc'   => generate_request_code('KB'),
                ':eid'  => $kbId,
                ':tt'   => 'Revisi Knowledge Base: ' . $kb['code'],
                ':sm'   => $kb['title'],
                ':oldj' => json_encode(['content' => $kb['content']], JSON_UNESCAPED_UNICODE),
                ':newj' => json_encode(['content' => $content, 'keywords' => $keywords], JSON_UNESCAPED_UNICODE),
                ':rs'   => 'Pembaruan fakta Knowledge Base oleh Admin.',
                ':rb'   => $authUser['id'],
            ]);
            set_flash('success', "Usulan revisi [{$kb['code']}] dikirim ke Owner.");
        }
        redirect_to('modules/knowledge_base/index.php');
    }

    if ($action === 'save_guardrails') {
        require_role('owner');
        $pdo->prepare(
            'UPDATE store_settings
             SET guardrail_strict_grounding = :g1,
                 guardrail_block_promo = :g2,
                 guardrail_mask_phone = :g3,
                 guardrail_transparent_fallback = :g4,
                 updated_by = :ub
             WHERE id = 1'
        )->execute([
            ':g1' => isset($_POST['guardrail_strict_grounding']) ? 1 : 0,
            ':g2' => isset($_POST['guardrail_block_promo']) ? 1 : 0,
            ':g3' => isset($_POST['guardrail_mask_phone']) ? 1 : 0,
            ':g4' => isset($_POST['guardrail_transparent_fallback']) ? 1 : 0,
            ':ub' => $authUser['id'],
        ]);
        add_audit_log($pdo, $authUser['id'], $authUser['name'], 'UPDATE_GUARDRAILS', 'store_setting', 1, 'Memperbarui konfigurasi Guardrails Anti-Halusinasi KAMA AI.');
        set_flash('success', 'Konfigurasi Guardrails Inti KAMA AI berhasil diperbarui.');
        redirect_to('modules/knowledge_base/index.php');
    }
}

$storeSettings = get_store_settings($pdo);
$pendingCount = get_pending_approval_count($pdo);

$catFilter = $_GET['category'] ?? 'all';
$search = trim((string)($_GET['q'] ?? ''));

$where = ['1=1'];
$params = [];
if (in_array($catFilter, ['menu', 'operational', 'facility', 'sop'], true)) {
    $where[] = 'category = :ct';
    $params[':ct'] = $catFilter;
}
if ($search !== '') {
    $where[] = '(code LIKE :q OR title LIKE :q OR content LIKE :q OR keywords LIKE :q)';
    $params[':q'] = '%' . $search . '%';
}

$stmt = $pdo->prepare('SELECT k.*, u.name AS updater_name FROM knowledge_base k LEFT JOIN users u ON u.id = k.updated_by WHERE ' . implode(' AND ', $where) . ' ORDER BY k.id ASC');
$stmt->execute($params);
$kbList = $stmt->fetchAll();

$totalValidKb = (int)$pdo->query("SELECT COUNT(*) FROM knowledge_base WHERE validation_status = 'approved'")->fetchColumn();
$fallbackQueries = (int)$pdo->query('SELECT COUNT(*) FROM chat_history WHERE is_fallback = 1')->fetchColumn();

$layoutMode = 'admin';
$activeNav = 'knowledge_base';
$breadcrumbTitle = 'Knowledge Base AI & Guardrails';
$pageTitle = 'Knowledge Base AI Manager — kama.yk';
include __DIR__ . '/../../includes/header.php';
?>

<!-- KPI Header -->
<section class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
  <div class="bg-surface-card rounded-2xl p-4 border border-border-sand shadow-sm">
    <span class="text-[11px] font-bold uppercase text-text-muted">Entri KB Tervalidasi</span>
    <div class="text-2xl font-extrabold text-primary mt-1"><?= $totalValidKb ?> <span class="text-xs font-normal text-status-open-text">Aktif</span></div>
  </div>
  <div class="bg-surface-card rounded-2xl p-4 border border-border-sand shadow-sm">
    <span class="text-[11px] font-bold uppercase text-text-muted">Pertanyaan Fallback (EC-05)</span>
    <div class="text-2xl font-extrabold text-status-pending-accent mt-1"><?= $fallbackQueries ?> <span class="text-xs font-normal text-text-muted">Log</span></div>
  </div>
  <div class="bg-surface-card rounded-2xl p-4 border border-border-sand shadow-sm">
    <span class="text-[11px] font-bold uppercase text-text-muted">Privasi Kontak (OQ-04)</span>
    <div class="text-lg font-extrabold text-status-open-text mt-1"><?= (int)$storeSettings['guardrail_mask_phone'] === 1 ? 'Terkunci Aktif' : 'Nonaktif' ?></div>
  </div>
  <div class="bg-surface-card rounded-2xl p-4 border border-border-sand shadow-sm flex items-center justify-between">
    <div>
      <span class="text-[11px] font-bold uppercase text-text-muted">Engine KAMA AI</span>
      <div class="text-lg font-extrabold text-primary font-mono mt-1">Grounded DB</div>
    </div>
    <button type="button" onclick="document.getElementById('add-kb-modal').classList.remove('hidden')" class="px-3 py-2 rounded-xl bg-secondary text-white text-xs font-bold cursor-pointer">+ Entri KB</button>
  </div>
</section>

<div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
  <!-- LEFT 8 COLS: Filter + Daftar Entri KB -->
  <div class="lg:col-span-8 space-y-4">
    <form method="get" class="bg-surface-card p-4 rounded-2xl border border-border-sand shadow-sm space-y-3">
      <div class="flex flex-col sm:flex-row gap-2.5">
        <div class="relative flex-1">
          <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-text-muted text-[18px]">search</span>
          <input type="text" name="q" value="<?= e($search) ?>" placeholder="Cari entri pengetahuan, keyword, atau kode KB..." class="w-full h-10 pl-9 pr-4 rounded-xl bg-surface-canvas border border-border-sand text-xs">
        </div>
        <button type="submit" class="h-10 px-4 rounded-xl bg-primary-container text-white text-xs font-semibold cursor-pointer">Cari</button>
      </div>
      <div class="flex items-center gap-2 overflow-x-auto text-xs font-semibold">
        <?php
        $kbCats = ['all' => 'Semua', 'menu' => 'Menu & Racikan', 'operational' => 'Jam & Operasional', 'facility' => 'Fasilitas & Lokasi', 'sop' => 'Kebijakan & SOP'];
        foreach ($kbCats as $ck => $cl): ?>
          <a href="?category=<?= e($ck) ?>&q=<?= urlencode($search) ?>" class="px-3.5 py-1.5 rounded-full shrink-0 <?= $catFilter === $ck ? 'bg-primary-container text-white' : 'bg-surface-container text-on-surface-variant' ?>">
            <?= e($cl) ?>
          </a>
        <?php endforeach; ?>
      </div>
    </form>

    <div class="space-y-3.5">
      <?php foreach ($kbList as $kb): ?>
        <div class="bg-surface-card rounded-2xl p-5 border <?= $kb['validation_status'] === 'pending' ? 'border-status-pending-accent/50 bg-status-pending-bg/20' : 'border-border-sand' ?> shadow-sm space-y-3">
          <div class="flex flex-wrap items-center justify-between gap-2">
            <div class="flex items-center gap-2">
              <span class="font-mono text-xs text-secondary bg-badge-highlight-bg px-2 py-0.5 rounded font-bold"><?= e($kb['code']) ?></span>
              <span class="px-2 py-0.5 rounded bg-surface-container-high text-xs font-medium"><?= e($kbCats[$kb['category']] ?? $kb['category']) ?></span>
            </div>
            <span class="px-2.5 py-0.5 rounded-full text-xs font-bold <?= $kb['validation_status'] === 'approved' ? 'bg-status-open-bg text-status-open-text' : 'bg-status-pending-bg text-status-pending-text' ?>">
              <?= $kb['validation_status'] === 'approved' ? 'Tervalidasi (v' . (int)$kb['version'] . ')' : 'Menunggu Owner' ?>
            </span>
          </div>
          <h2 class="text-base font-bold text-primary"><?= e($kb['title']) ?></h2>
          <p class="text-xs sm:text-sm text-on-surface-variant bg-surface-canvas p-3 rounded-xl border border-border-sand leading-relaxed">“<?= e($kb['content']) ?>”</p>
          <div class="flex flex-wrap items-center gap-1.5 text-[11px]">
            <span class="text-text-muted">Kata Kunci:</span>
            <?php foreach (array_filter(array_map('trim', explode(',', $kb['keywords']))) as $kw): ?>
              <span class="px-2 py-0.5 rounded bg-surface-container font-mono"><?= e($kw) ?></span>
            <?php endforeach; ?>
          </div>
          <div class="flex items-center justify-between pt-2 border-t border-surface-subtle text-xs text-text-muted">
            <span>Sumber: <strong><?= e($kb['source']) ?></strong></span>
            <button type="button" onclick='openEditKbModal(<?= json_encode($kb) ?>)' class="font-bold text-secondary hover:underline cursor-pointer">Sunting Entri</button>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>

  <!-- RIGHT 4 COLS: Simulator KAMA AI & Guardrails -->
  <div class="lg:col-span-4 space-y-5">
    <!-- Simulator KAMA AI -->
    <div class="bg-surface-card rounded-2xl border border-border-sand shadow-md overflow-hidden flex flex-col">
      <div class="p-4 bg-primary-dark text-white flex items-center justify-between">
        <div class="flex items-center gap-2">
          <span class="w-7 h-7 rounded-lg bg-secondary flex items-center justify-center"><span class="material-symbols-outlined text-[16px]">terminal</span></span>
          <div>
            <h3 class="text-sm font-bold leading-tight">Simulator KAMA AI</h3>
            <p class="text-[11px] text-surface-dim">Uji Validitas Jawaban Real-Time</p>
          </div>
        </div>
        <span class="px-2 py-0.5 rounded-full bg-white/10 text-tertiary-fixed font-mono text-[10px]">SANDBOX</span>
      </div>

      <div id="sim-chat-box" class="p-4 space-y-3 bg-surface-canvas/50 max-h-[320px] overflow-y-auto text-xs">
        <div class="bg-white border border-border-sand p-3 rounded-xl">
          <div class="font-bold text-secondary mb-1">KAMA AI Simulator</div>
          <p class="text-on-surface-variant">Ketik pertanyaan uji di bawah untuk memverifikasi apakah KAMA AI menjawab akurat sesuai data terbaru &amp; tidak berhalusinasi.</p>
        </div>
      </div>

      <form id="sim-form" class="p-3 bg-white border-t border-border-sand flex gap-2">
        <?= csrf_field() ?>
        <input id="sim-input" type="text" required placeholder="Uji tanya: Harga Soklat? / Ada promo?" class="flex-1 bg-surface-canvas border border-border-sand rounded-xl px-3 py-2 text-xs">
        <button type="submit" class="w-9 h-9 rounded-xl bg-secondary text-white flex items-center justify-center cursor-pointer">
          <span class="material-symbols-outlined text-[18px]">send</span>
        </button>
      </form>
    </div>

    <!-- Guardrails Inti -->
    <form method="post" action="<?= e(app_url('modules/knowledge_base/index.php')) ?>" class="bg-surface-card rounded-2xl p-5 border border-border-sand shadow-sm space-y-4 text-xs">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="save_guardrails">
      <div class="flex items-center justify-between pb-2 border-b border-surface-subtle">
        <div class="flex items-center gap-2">
          <span class="material-symbols-outlined text-[20px] text-secondary">security</span>
          <h3 class="text-sm font-bold text-primary">Guardrails Inti</h3>
        </div>
        <span class="font-mono text-text-muted">FR-07.8</span>
      </div>

      <label class="flex items-start justify-between gap-3 cursor-pointer">
        <div><strong class="block text-primary">Strict Grounding Only</strong><span class="text-text-muted">Hanya jawab berdasarkan data tervalidasi.</span></div>
        <input type="checkbox" name="guardrail_strict_grounding" value="1" <?= (int)$storeSettings['guardrail_strict_grounding'] === 1 ? 'checked' : '' ?> class="accent-secondary w-4 h-4 mt-1">
      </label>
      <label class="flex items-start justify-between gap-3 cursor-pointer">
        <div><strong class="block text-primary">Blokir Klaim Promo Liar (EC-02)</strong><span class="text-text-muted">Cegah AI menjanjikan promo sebelum disetujui Owner.</span></div>
        <input type="checkbox" name="guardrail_block_promo" value="1" <?= (int)$storeSettings['guardrail_block_promo'] === 1 ? 'checked' : '' ?> class="accent-secondary w-4 h-4 mt-1">
      </label>
      <label class="flex items-start justify-between gap-3 cursor-pointer">
        <div><strong class="block text-primary">Privasi Kontak Barista (OQ-04)</strong><span class="text-text-muted">Sembunyikan nomor WA pribadi sebelum nomor resmi aktif.</span></div>
        <input type="checkbox" name="guardrail_mask_phone" value="1" <?= (int)$storeSettings['guardrail_mask_phone'] === 1 ? 'checked' : '' ?> class="accent-secondary w-4 h-4 mt-1">
      </label>
      <label class="flex items-start justify-between gap-3 cursor-pointer">
        <div><strong class="block text-primary">Fallback Transparan (EC-05)</strong><span class="text-text-muted">Sampaikan jujur jika informasi belum tersedia.</span></div>
        <input type="checkbox" name="guardrail_transparent_fallback" value="1" <?= (int)$storeSettings['guardrail_transparent_fallback'] === 1 ? 'checked' : '' ?> class="accent-secondary w-4 h-4 mt-1">
      </label>

      <?php if (is_owner()): ?>
        <button type="submit" class="w-full py-2.5 rounded-xl bg-primary-container text-white font-bold cursor-pointer">Simpan Guardrails</button>
      <?php else: ?>
        <div class="p-2 rounded-lg bg-surface-canvas text-[11px] text-text-muted">Pengubahan kebijakan Guardrails khusus Owner (Mas Hendra).</div>
      <?php endif; ?>
    </form>
  </div>
</div>

<!-- Modal Tambah KB -->
<div id="add-kb-modal" class="hidden fixed inset-0 z-50 bg-primary/60 backdrop-blur-xs flex items-center justify-center p-4">
  <form method="post" action="<?= e(app_url('modules/knowledge_base/index.php')) ?>" class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl space-y-3 text-xs">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="create_kb">
    <div class="flex items-center justify-between pb-2 border-b">
      <h3 class="text-base font-bold text-primary">Tambah Entri Knowledge Base</h3>
      <button type="button" onclick="document.getElementById('add-kb-modal').classList.add('hidden')" class="text-text-muted"><span class="material-symbols-outlined">close</span></button>
    </div>
    <div class="grid grid-cols-2 gap-3">
      <div><label class="block font-bold mb-1">Kode KB *</label><input type="text" name="code" required placeholder="KB-FAC-009" class="w-full h-10 px-3 rounded-xl border font-mono"></div>
      <div>
        <label class="block font-bold mb-1">Kategori</label>
        <select name="category" class="w-full h-10 px-3 rounded-xl border">
          <option value="menu">Menu &amp; Racikan</option>
          <option value="operational">Jam &amp; Operasional</option>
          <option value="facility">Fasilitas &amp; Lokasi</option>
          <option value="sop">Kebijakan &amp; SOP</option>
        </select>
      </div>
    </div>
    <div><label class="block font-bold mb-1">Judul Pengetahuan *</label><input type="text" name="title" required class="w-full h-10 px-3 rounded-xl border"></div>
    <div><label class="block font-bold mb-1">Isi Jawaban Tervalidasi *</label><textarea name="content" required rows="3" class="w-full p-3 rounded-xl border"></textarea></div>
    <div><label class="block font-bold mb-1">Kata Kunci (pisah koma) *</label><input type="text" name="keywords" required placeholder="parkir, motor, mobil" class="w-full h-10 px-3 rounded-xl border"></div>
    <div><label class="block font-bold mb-1">Sumber Informasi</label><input type="text" name="source" value="Dokumen Resmi Kedai" class="w-full h-10 px-3 rounded-xl border"></div>
    <div class="flex justify-end gap-2 pt-2">
      <button type="button" onclick="document.getElementById('add-kb-modal').classList.add('hidden')" class="px-4 py-2 rounded-xl font-semibold">Batal</button>
      <button type="submit" class="px-4 py-2 rounded-xl bg-secondary text-white font-bold cursor-pointer"><?= is_owner() ? 'Simpan &amp; Aktifkan' : 'Ajukan ke Owner' ?></button>
    </div>
  </form>
</div>

<!-- Modal Edit KB -->
<div id="edit-kb-modal" class="hidden fixed inset-0 z-50 bg-primary/60 backdrop-blur-xs flex items-center justify-center p-4">
  <form method="post" action="<?= e(app_url('modules/knowledge_base/index.php')) ?>" class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl space-y-3 text-xs">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="edit_kb">
    <input type="hidden" name="kb_id" id="edit-kb-id">
    <div class="flex items-center justify-between pb-2 border-b">
      <h3 class="text-base font-bold text-primary">Sunting Entri <span id="edit-kb-code"></span></h3>
      <button type="button" onclick="document.getElementById('edit-kb-modal').classList.add('hidden')" class="text-text-muted"><span class="material-symbols-outlined">close</span></button>
    </div>
    <div><label class="block font-bold mb-1">Isi Pengetahuan *</label><textarea name="content" id="edit-kb-content" required rows="4" class="w-full p-3 rounded-xl border"></textarea></div>
    <div><label class="block font-bold mb-1">Kata Kunci *</label><input type="text" name="keywords" id="edit-kb-keywords" required class="w-full h-10 px-3 rounded-xl border"></div>
    <div class="flex justify-end gap-2 pt-2">
      <button type="button" onclick="document.getElementById('edit-kb-modal').classList.add('hidden')" class="px-4 py-2 rounded-xl font-semibold">Batal</button>
      <button type="submit" class="px-4 py-2 rounded-xl bg-secondary text-white font-bold cursor-pointer"><?= is_owner() ? 'Simpan Perubahan' : 'Ajukan ke Owner' ?></button>
    </div>
  </form>
</div>

<script>
function openEditKbModal(kb) {
  document.getElementById('edit-kb-id').value = kb.id;
  document.getElementById('edit-kb-code').textContent = kb.code;
  document.getElementById('edit-kb-content').value = kb.content;
  document.getElementById('edit-kb-keywords').value = kb.keywords;
  document.getElementById('edit-kb-modal').classList.remove('hidden');
}

document.getElementById('sim-form').addEventListener('submit', async (e) => {
  e.preventDefault();
  const input = document.getElementById('sim-input');
  const box = document.getElementById('sim-chat-box');
  const csrf = e.target.querySelector('input[name="csrf_token"]').value;
  const q = input.value.trim();
  if (!q) return;

  const uDiv = document.createElement('div');
  uDiv.className = 'bg-primary-container text-white p-2.5 rounded-xl ml-8 text-right';
  uDiv.textContent = q;
  box.appendChild(uDiv);
  input.value = '';

  try {
    const res = await fetch('<?= e(app_url('backend/chat_api.php')) ?>', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': csrf },
      body: JSON.stringify({ question: q, simulator: true, csrf_token: csrf })
    });
    const data = await res.json();
    const aDiv = document.createElement('div');
    aDiv.className = 'bg-white border border-border-sand p-3 rounded-xl space-y-1.5';
    const ans = document.createElement('div');
    ans.className = 'whitespace-pre-line text-on-surface';
    ans.textContent = data.answer || data.error;
    const ref = document.createElement('div');
    ref.className = 'text-[10px] font-mono text-secondary pt-1 border-t border-surface-subtle';
    ref.textContent = `Ref: ${data.matched_refs || '-'} • ${data.response_ms || 0}ms`;
    aDiv.appendChild(ans);
    aDiv.appendChild(ref);
    box.appendChild(aDiv);
    box.scrollTop = box.scrollHeight;
  } catch (err) {
    window.showToast('Gagal menjalankan simulator.', false);
  }
});
</script>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
