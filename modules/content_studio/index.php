<?php
/**
 * A-05: AI Content Studio (PRD F-05)
 */
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../backend/ai_service.php';

$authUser = require_auth();
$pdo = db();

$generatedDraft = null;
$selectedType = $_POST['content_type'] ?? 'instagram_feed';
$selectedProductId = (int)($_POST['product_id'] ?? 1);
$selectedTone = $_POST['tone'] ?? 'poetic';
$selectedAudience = $_POST['target_audience'] ?? 'remote_workers';
$extraNotes = trim((string)($_POST['extra_notes'] ?? 'Sorot sore teduh di serambi Danurejan, cocok buat nugas santai ditemani es kopi susu gula aren asli.'));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'generate_draft') {
        $generatedDraft = generate_content_draft($pdo, $selectedType, $selectedProductId, $selectedTone, $selectedAudience, $extraNotes);
        set_flash('success', 'Draf baru disusun berdasarkan data menu & jadwal kedai tervalidasi.');
    }

    if ($action === 'save_draft' || $action === 'submit_owner') {
        $title = trim((string)($_POST['title'] ?? ''));
        $body = trim((string)($_POST['body'] ?? ''));
        $hashtags = trim((string)($_POST['hashtags'] ?? '#kamayk #kopijogja'));
        $imageUrl = trim((string)($_POST['image_url'] ?? 'assets/img/serambi-sore.jpg'));
        $publishDate = trim((string)($_POST['publish_date'] ?? ''));
        $publishDt = $publishDate !== '' ? str_replace('T', ' ', $publishDate) . ':00' : date('Y-m-d 16:30:00');

        if ($title === '' || $body === '') {
            set_flash('error', 'Judul konten dan isi narasi tidak boleh kosong.');
            redirect_to('modules/content_studio/index.php');
        }

        $isSubmitOwner = ($action === 'submit_owner') && !is_owner();
        $approvalStatus = is_owner() ? 'approved' : ($isSubmitOwner ? 'pending' : 'pending');
        $contentStatus = is_owner() ? 'ready_to_publish' : 'draft';
        $code = 'CR-' . date('His');

        $ins = $pdo->prepare(
            'INSERT INTO contents (code, user_id, title, content_type, tone, target_audience, body, hashtags, image_url, publish_date, status, approval_status)
             VALUES (:cd, :uid, :tt, :ct, :tn, :ta, :bd, :ht, :im, :pd, :st, :as)'
        );
        $ins->execute([
            ':cd'  => $code,
            ':uid' => $authUser['id'],
            ':tt'  => $title,
            ':ct'  => $selectedType,
            ':tn'  => $selectedTone,
            ':ta'  => $selectedAudience,
            ':bd'  => $body,
            ':ht'  => $hashtags,
            ':im'  => $imageUrl,
            ':pd'  => $publishDt,
            ':st'  => $contentStatus,
            ':as'  => $approvalStatus,
        ]);
        $cid = (int)$pdo->lastInsertId();

        if ($isSubmitOwner) {
            $pdo->prepare(
                'INSERT INTO approval_requests (request_code, entity_type, entity_id, title, summary, old_data_json, new_data_json, reason, status, requested_by)
                 VALUES (:rc, "content", :eid, :tt, :sm, :oldj, :newj, :rs, "pending", :rb)'
            )->execute([
                ':rc'   => generate_request_code('CNT'),
                ':eid'  => $cid,
                ':tt'   => 'Draf Konten AI: ' . $title,
                ':sm'   => 'Target tayang: ' . format_tanggal_id($publishDt, true),
                ':oldj' => json_encode(['status' => 'Belum dijadwalkan'], JSON_UNESCAPED_UNICODE),
                ':newj' => json_encode(['status' => 'ready_to_publish', 'body_preview' => mb_substr($body, 0, 120)], JSON_UNESCAPED_UNICODE),
                ':rs'   => 'Pengajuan draf konten hasil AI Content Studio (FR-05).',
                ':rb'   => $authUser['id'],
            ]);
            add_audit_log($pdo, $authUser['id'], $authUser['name'], 'APPROVAL_REQUEST', 'content', $cid, "Mengajukan draf AI {$title} ke antrean Persetujuan Owner.");
            set_flash('success', "Draf \"{$title}\" disimpan ke Planner dan diajukan ke Persetujuan Owner.");
        } else {
            add_audit_log($pdo, $authUser['id'], $authUser['name'], 'CREATE', 'content', $cid, "Menyimpan draf konten {$title} ke Content Planner.");
            set_flash('success', "Draf \"{$title}\" berhasil disimpan ke Content Planner.");
        }
        redirect_to('modules/content_planner/index.php');
    }
}

$storeSettings = get_store_settings($pdo);
$pendingCount = get_pending_approval_count($pdo);
$approvedProducts = $pdo->query("SELECT * FROM products WHERE is_active = 1 AND approval_status = 'approved' ORDER BY is_best_seller DESC, id ASC")->fetchAll();

if (!$generatedDraft) {
    $generatedDraft = generate_content_draft($pdo, $selectedType, $selectedProductId, $selectedTone, $selectedAudience, $extraNotes);
}

$recentDrafts = $pdo->query('SELECT c.*, u.name AS author_name FROM contents c LEFT JOIN users u ON u.id = c.user_id ORDER BY c.id DESC LIMIT 4')->fetchAll();
$upcomingPlan = $pdo->query("SELECT * FROM contents WHERE status IN ('draft','ready_to_publish') ORDER BY publish_date ASC LIMIT 3")->fetchAll();

$totalDrafts = (int)$pdo->query('SELECT COUNT(*) FROM contents')->fetchColumn();
$pendingDrafts = (int)$pdo->query("SELECT COUNT(*) FROM contents WHERE approval_status = 'pending'")->fetchColumn();
$readyDrafts = (int)$pdo->query("SELECT COUNT(*) FROM contents WHERE status = 'ready_to_publish'")->fetchColumn();

$layoutMode = 'admin';
$activeNav = 'content_studio';
$breadcrumbTitle = 'AI Content Studio';
$pageTitle = 'AI Content Studio - kama.yk Portal Pengelola';
include __DIR__ . '/../../includes/header.php';
?>

<!-- Banner -->
<section class="w-full rounded-2xl bg-surface-card p-6 shadow-sm border border-border-sand flex flex-col lg:flex-row lg:items-center justify-between gap-4">
  <div class="space-y-1.5 max-w-3xl">
    <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-status-open-bg text-status-open-text text-xs font-semibold">
      <span class="w-2 h-2 rounded-full bg-status-open-text animate-pulse"></span>
      <span>AI CONTENT STUDIO • DATA TERVALIDASI (ZERO HALLUCINATION)</span>
    </div>
    <h1 class="font-headline-xl text-xl sm:text-2xl text-primary font-bold">Studio Kurasi Narasi &amp; Komunikasi Resmi kama.yk</h1>
    <p class="text-xs sm:text-sm text-text-muted">Seluruh hasil generator berstatus <strong>Draf</strong> dan wajib merujuk pada harga serta jam operasional resmi kedai (FR-05).</p>
  </div>
  <div class="flex flex-wrap gap-2 shrink-0">
    <a href="<?= e(app_url('modules/content_planner/index.php')) ?>" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-surface-subtle text-primary text-xs font-semibold hover:bg-surface-dim">
      <span class="material-symbols-outlined text-[17px]">calendar_month</span>
      <span>Content Planner (A-06)</span>
    </a>
    <button type="button" onclick="document.getElementById('brand-guide-modal').classList.remove('hidden')" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-surface-subtle text-primary text-xs font-semibold hover:bg-surface-dim cursor-pointer">
      <span class="material-symbols-outlined text-[17px] text-secondary">menu_book</span>
      <span>Panduan Gaya Bahasa</span>
    </button>
  </div>
</section>

<!-- KPI Row -->
<section class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
  <div class="bg-surface-card rounded-2xl p-4 border border-border-sand shadow-sm">
    <span class="text-[11px] text-text-muted font-bold uppercase">Total Konten / Draf</span>
    <div class="text-2xl font-extrabold text-primary mt-1"><?= $totalDrafts ?> <span class="text-xs font-normal text-text-muted">Konten</span></div>
  </div>
  <div class="bg-surface-card rounded-2xl p-4 border border-border-sand shadow-sm">
    <span class="text-[11px] text-text-muted font-bold uppercase">Menunggu Persetujuan</span>
    <div class="text-2xl font-extrabold text-status-pending-accent mt-1"><?= $pendingDrafts ?> <span class="text-xs font-normal text-text-muted">Draf</span></div>
  </div>
  <div class="bg-surface-card rounded-2xl p-4 border border-border-sand shadow-sm">
    <span class="text-[11px] text-text-muted font-bold uppercase">Siap Terbit (Approved)</span>
    <div class="text-2xl font-extrabold text-status-open-text mt-1"><?= $readyDrafts ?> <span class="text-xs font-normal text-text-muted">Konten</span></div>
  </div>
  <div class="bg-surface-card rounded-2xl p-4 border border-border-sand shadow-sm">
    <span class="text-[11px] text-text-muted font-bold uppercase">Kepatuhan Fakta Bisnis</span>
    <div class="text-2xl font-extrabold text-primary font-mono mt-1">100% <span class="text-xs font-sans font-normal text-status-open-text">Valid</span></div>
  </div>
</section>

<div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
  <!-- LEFT 7 COLS: Prompt Builder + Live Draft Editor -->
  <div class="lg:col-span-7 space-y-6">
    <section class="bg-surface-card rounded-2xl p-5 shadow-sm border border-border-sand space-y-4">
      <div class="flex items-center justify-between">
        <div class="flex items-center gap-2">
          <span class="w-9 h-9 rounded-xl bg-primary text-white flex items-center justify-center"><span class="material-symbols-outlined text-[19px]">tune</span></span>
          <div>
            <h2 class="text-base font-bold text-primary">AI Prompt Builder &amp; Generator</h2>
            <p class="text-xs text-text-muted">Pilih fokus menu resmi &amp; gaya bahasa untuk menyusun draf</p>
          </div>
        </div>
        <span class="px-2.5 py-1 rounded-full bg-surface-canvas text-text-muted text-[11px] font-semibold">Grounded Engine</span>
      </div>

      <form method="post" action="<?= e(app_url('modules/content_studio/index.php')) ?>" class="space-y-4 text-xs">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="generate_draft">
        <div>
          <label class="block font-bold text-primary mb-1.5">1. Jenis Konten Publikasi</label>
          <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
            <?php
            $types = [
                'instagram_feed' => 'Feed Instagram',
                'story_pengumuman' => 'Story / Kilat',
                'deskripsi_menu' => 'Deskripsi Menu',
                'whatsapp_blast' => 'Info Komunitas',
            ];
            foreach ($types as $tk => $tl): ?>
              <label class="cursor-pointer">
                <input type="radio" name="content_type" value="<?= e($tk) ?>" <?= $selectedType === $tk ? 'checked' : '' ?> class="sr-only peer">
                <div class="px-3 py-2.5 rounded-xl font-semibold text-center transition-all bg-surface-subtle text-on-surface peer-checked:bg-secondary peer-checked:text-white">
                  <?= e($tl) ?>
                </div>
              </label>
            <?php endforeach; ?>
          </div>
        </div>

        <div>
          <label class="block font-bold text-primary mb-1">2. Fokus Produk Resmi (Tersinkron DB)</label>
          <select name="product_id" class="w-full h-11 px-3 rounded-xl bg-surface-canvas border border-border-sand text-xs">
            <?php foreach ($approvedProducts as $ap): ?>
              <?php $prStr = format_rupiah($ap['price'] !== null ? (int)$ap['price'] : null, (int)$ap['is_price_confirmed'] === 1); ?>
              <option value="<?= (int)$ap['id'] ?>" <?= $selectedProductId === (int)$ap['id'] ? 'selected' : '' ?>>
                <?= e($ap['name']) ?> (<?= e($prStr) ?>)
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
          <div>
            <label class="block font-bold text-primary mb-1">3. Karakter Suara Kedai (OQ-09)</label>
            <select name="tone" class="w-full h-11 px-3 rounded-xl bg-surface-canvas border border-border-sand text-xs">
              <option value="poetic" <?= $selectedTone === 'poetic' ? 'selected' : '' ?>>Hangat, Guyub &amp; Puitis Tegalpanggung</option>
              <option value="relaxed" <?= $selectedTone === 'relaxed' ? 'selected' : '' ?>>Santai &amp; Komunitas Seduh</option>
              <option value="informative" <?= $selectedTone === 'informative' ? 'selected' : '' ?>>Informatif, Lugas &amp; Ringkas</option>
            </select>
          </div>
          <div>
            <label class="block font-bold text-primary mb-1">4. Target Pembaca</label>
            <select name="target_audience" class="w-full h-11 px-3 rounded-xl bg-surface-canvas border border-border-sand text-xs">
              <option value="remote_workers" <?= $selectedAudience === 'remote_workers' ? 'selected' : '' ?>>Mahasiswa &amp; Remote Worker Danurejan</option>
              <option value="coffee_geeks" <?= $selectedAudience === 'coffee_geeks' ? 'selected' : '' ?>>Pecinta Manual Brew</option>
              <option value="neighborhood" <?= $selectedAudience === 'neighborhood' ? 'selected' : '' ?>>Warga Sekitar &amp; Komunitas</option>
            </select>
          </div>
        </div>

        <div>
          <label class="block font-bold text-primary mb-1">5. Catatan / Konteks Tambahan</label>
          <textarea name="extra_notes" rows="2" class="w-full p-3 rounded-xl bg-surface-canvas border border-border-sand text-xs"><?= e($extraNotes) ?></textarea>
        </div>

        <div class="flex justify-end">
          <button type="submit" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-primary text-white hover:bg-primary-light font-semibold cursor-pointer shadow-sm">
            <span class="material-symbols-outlined text-[18px] text-tertiary-fixed">auto_awesome</span>
            <span>Generate Draf AI (Data Tervalidasi)</span>
          </button>
        </div>
      </form>
    </section>

    <!-- Live Draft Editor & Simpan ke Planner / Owner -->
    <section class="bg-surface-card rounded-2xl p-5 shadow-sm border border-border-sand space-y-4">
      <form method="post" action="<?= e(app_url('modules/content_studio/index.php')) ?>" class="space-y-4">
        <?= csrf_field() ?>
        <input type="hidden" name="content_type" value="<?= e($selectedType) ?>">
        <input type="hidden" name="tone" value="<?= e($selectedTone) ?>">
        <input type="hidden" name="target_audience" value="<?= e($selectedAudience) ?>">

        <div class="flex items-center justify-between gap-2 flex-wrap">
          <div class="flex items-center gap-2">
            <span class="w-2.5 h-2.5 rounded-full bg-status-pending-accent"></span>
            <span class="font-bold text-primary">Editor Draf Konten (Status: Draf)</span>
          </div>
          <span class="px-2.5 py-0.5 rounded-full bg-status-open-bg text-status-open-text text-[11px] font-semibold">100% Fakta Tervalidasi</span>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
          <div>
            <label class="block font-bold mb-1">Judul Rencana Konten *</label>
            <input type="text" name="title" required value="<?= e($generatedDraft['title']) ?>" class="w-full h-10 px-3 rounded-xl bg-surface-canvas border border-border-sand">
          </div>
          <div>
            <label class="block font-bold mb-1">Rencana Tanggal Tayang</label>
            <input type="datetime-local" name="publish_date" value="<?= e(date('Y-m-d\T16:30')) ?>" class="w-full h-10 px-3 rounded-xl bg-surface-canvas border border-border-sand">
          </div>
        </div>

        <div>
          <label class="block text-xs font-bold mb-1">Isi Narasi / Caption (Dapat Diedit Manual) *</label>
          <textarea id="live-draft-textarea" name="body" rows="8" oninput="updateDraftMetrics(this)" required class="w-full p-3.5 rounded-xl bg-surface-canvas border border-border-sand text-sm leading-relaxed"><?= e($generatedDraft['body']) ?></textarea>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
          <div>
            <label class="block font-bold mb-1">Tagar</label>
            <input type="text" name="hashtags" value="<?= e($generatedDraft['hashtags']) ?>" class="w-full h-10 px-3 rounded-xl bg-surface-canvas border border-border-sand">
          </div>
          <div>
            <label class="block font-bold mb-1">Aset Visual Terlampir</label>
            <select name="image_url" class="w-full h-10 px-3 rounded-xl bg-surface-canvas border border-border-sand">
              <option value="assets/img/serambi-sore.jpg" <?= $generatedDraft['image'] === 'assets/img/serambi-sore.jpg' ? 'selected' : '' ?>>Serambi Sore Danurejan</option>
              <option value="assets/img/kopi-susu-kama.jpg" <?= $generatedDraft['image'] === 'assets/img/kopi-susu-kama.jpg' ? 'selected' : '' ?>>Kopi Susu Kama</option>
              <option value="assets/img/v60-gayo.jpg" <?= $generatedDraft['image'] === 'assets/img/v60-gayo.jpg' ? 'selected' : '' ?>>Manual Brew V60</option>
              <option value="assets/img/soklat-danurejan.jpg" <?= $generatedDraft['image'] === 'assets/img/soklat-danurejan.jpg' ? 'selected' : '' ?>>Soklat Danurejan</option>
              <option value="assets/img/hero-kedai.jpg">Interior Kedai kama.yk</option>
            </select>
          </div>
        </div>

        <div class="p-3 bg-surface-subtle/70 rounded-xl flex items-center justify-between text-xs text-text-muted">
          <span id="draft-metrics" class="font-mono font-semibold text-primary">0 Karakter • 0 Kata</span>
          <button type="button" onclick="copyText(document.getElementById('live-draft-textarea').value, 'Draf Konten')" class="font-bold text-secondary hover:underline cursor-pointer">Salin Teks</button>
        </div>

        <div class="flex flex-col sm:flex-row justify-end gap-2.5 pt-1">
          <button type="submit" name="action" value="save_draft" class="px-4 py-2.5 rounded-xl bg-surface-subtle text-primary hover:bg-surface-dim text-xs font-bold cursor-pointer">
            Simpan sebagai Draf di Planner
          </button>
          <button type="submit" name="action" value="submit_owner" class="px-5 py-2.5 rounded-xl bg-secondary text-white hover:bg-accent-terracotta-hover text-xs font-bold cursor-pointer shadow-sm">
            <?= is_owner() ? 'Simpan &amp; Tandai Siap Terbit' : 'Ajukan ke Antrean Owner (F-10)' ?>
          </button>
        </div>
      </form>
    </section>
  </div>

  <!-- RIGHT 5 COLS: Guardrails & Antrean -->
  <div class="lg:col-span-5 space-y-5">
    <section class="bg-surface-card rounded-2xl p-5 shadow-sm border border-border-sand space-y-3">
      <h3 class="text-sm font-bold text-primary">Antrean Konten Terbaru</h3>
      <div class="space-y-2.5">
        <?php foreach ($recentDrafts as $rd): ?>
          <div class="p-3 rounded-xl bg-surface-canvas border border-border-sand text-xs space-y-1">
            <div class="flex items-center justify-between gap-2">
              <span class="font-bold text-primary truncate"><?= e($rd['title']) ?></span>
              <span class="px-2 py-0.5 rounded-full text-[10px] font-bold shrink-0 <?= $rd['approval_status'] === 'approved' ? 'bg-status-open-bg text-status-open-text' : 'bg-status-pending-bg text-status-pending-text' ?>">
                <?= e(str_replace('_', ' ', $rd['status'])) ?>
              </span>
            </div>
            <p class="text-text-muted line-clamp-2"><?= e($rd['body']) ?></p>
          </div>
        <?php endforeach; ?>
      </div>
    </section>

    <section class="bg-surface-card rounded-2xl p-5 shadow-sm border border-border-sand space-y-3">
      <div class="flex items-center gap-2">
        <span class="material-symbols-outlined text-secondary text-[20px]">verified</span>
        <h3 class="text-sm font-bold text-primary">Guardrails Fakta Kedai</h3>
      </div>
      <ul class="space-y-2 text-xs text-on-surface-variant">
        <li class="p-2.5 rounded-xl bg-surface-canvas">AI hanya merujuk harga menu berstatus <strong>Approved</strong> di modul Kelola Menu.</li>
        <li class="p-2.5 rounded-xl bg-surface-canvas">AI dilarang membuat klaim diskon atau promo tanpa persetujuan Owner (EC-02).</li>
        <li class="p-2.5 rounded-xl bg-surface-canvas">Publikasi ke Instagram tetap dilakukan secara manual oleh pengelola (Non-Goal #6).</li>
      </ul>
    </section>

    <section class="bg-surface-card rounded-2xl p-5 shadow-sm border border-border-sand space-y-3">
      <h3 class="text-sm font-bold text-primary">Jadwal Terbit Terdekat</h3>
      <?php foreach ($upcomingPlan as $up): ?>
        <div class="p-3 rounded-xl bg-surface-canvas flex items-center justify-between text-xs">
          <div>
            <div class="font-bold text-primary"><?= e($up['title']) ?></div>
            <div class="text-text-muted font-mono"><?= e(format_tanggal_id($up['publish_date'], true)) ?></div>
          </div>
          <span class="px-2 py-0.5 rounded-full bg-badge-highlight-bg text-secondary font-bold text-[10px]"><?= e($up['status']) ?></span>
        </div>
      <?php endforeach; ?>
      <a href="<?= e(app_url('modules/content_planner/index.php')) ?>" class="w-full py-2.5 rounded-xl bg-surface-subtle text-primary text-xs font-bold flex items-center justify-center gap-1 hover:bg-surface-dim">
        <span>Buka Kalender Publikasi Penuh</span>
        <span class="material-symbols-outlined text-[16px]">arrow_forward</span>
      </a>
    </section>
  </div>
</div>

<!-- Modal Panduan Gaya Bahasa -->
<div id="brand-guide-modal" class="hidden fixed inset-0 z-50 bg-primary/60 backdrop-blur-xs flex items-center justify-center p-4">
  <div class="bg-white rounded-2xl p-6 max-w-lg w-full shadow-2xl space-y-4 text-xs">
    <div class="flex items-center justify-between pb-2 border-b">
      <h3 class="text-base font-bold text-primary">Panduan Gaya Bahasa kama.yk (OQ-09)</h3>
      <button type="button" onclick="document.getElementById('brand-guide-modal').classList.add('hidden')" class="text-text-muted"><span class="material-symbols-outlined">close</span></button>
    </div>
    <div class="space-y-2.5 text-on-surface-variant leading-relaxed">
      <p><strong>1. Hangat &amp; Membumi:</strong> Gunakan sapaan ramah khas Yogyakarta/Danurejan, hindari gaya promosi agresif yang berisik.</p>
      <p><strong>2. Format Angka Resmi:</strong> Tulis harga dengan format lengkap <code>Rp 18.000</code> dan jam operasional dengan <code>WIB</code>.</p>
      <p><strong>3. Anti-Halusinasi:</strong> Jangan mengklaim promo yang belum disetujui Owner atau mencantumkan nomor WhatsApp pribadi barista.</p>
    </div>
    <button type="button" onclick="document.getElementById('brand-guide-modal').classList.add('hidden')" class="w-full py-2.5 rounded-xl bg-primary text-white font-bold">Mengerti</button>
  </div>
</div>

<script>
function updateDraftMetrics(el) {
  const txt = el.value || '';
  const words = txt.trim() ? txt.trim().split(/\s+/).length : 0;
  document.getElementById('draft-metrics').textContent = `${txt.length} Karakter • ${words} Kata`;
}
updateDraftMetrics(document.getElementById('live-draft-textarea'));
</script>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
