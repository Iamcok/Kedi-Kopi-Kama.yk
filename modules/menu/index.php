<?php
/**
 * A-03: Menu Catalog, Pricing & Promo Manager (PRD F-02, F-03, F-10)
 */
require_once __DIR__ . '/../../includes/auth.php';

$authUser = require_auth();
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'toggle_stock') {
        $pid = (int)($_POST['product_id'] ?? 0);
        $avail = (int)($_POST['is_available'] ?? 0) === 1 ? 1 : 0;
        $st = $pdo->prepare('SELECT name FROM products WHERE id = :id LIMIT 1');
        $st->execute([':id' => $pid]);
        if ($p = $st->fetch()) {
            $pdo->prepare('UPDATE products SET is_available = :av WHERE id = :id')->execute([':av' => $avail, ':id' => $pid]);
            add_audit_log($pdo, $authUser['id'], $authUser['name'], 'STOCK_TOGGLE', 'product', $pid, "Mengubah stok {$p['name']} menjadi " . ($avail ? 'Tersedia' : 'Habis Hari Ini'));
            set_flash('success', "Ketersediaan \"{$p['name']}\" diperbarui.");
        }
        redirect_to('modules/menu/index.php');
    }

    if ($action === 'create_product') {
        $catId = (int)($_POST['category_id'] ?? 0);
        $sku = strtoupper(trim((string)($_POST['sku'] ?? '')));
        $name = trim((string)($_POST['name'] ?? ''));
        $desc = trim((string)($_POST['description'] ?? ''));
        $unconfirmed = isset($_POST['price_unconfirmed']);
        $rawPrice = preg_replace('/[^0-9]/', '', (string)($_POST['price'] ?? ''));
        $price = (!$unconfirmed && $rawPrice !== '') ? (int)$rawPrice : null;
        $extraNote = trim((string)($_POST['extra_note'] ?? ''));
        $isBest = isset($_POST['is_best_seller']) ? 1 : 0;
        $badge = trim((string)($_POST['badge_label'] ?? '')) ?: ($isBest ? 'Best Seller' : null);

        if ($catId <= 0 || $sku === '' || $name === '' || $desc === '') {
            set_flash('error', 'Kategori, SKU, Nama Menu, dan Komposisi wajib diisi.');
            redirect_to('modules/menu/index.php');
        }
        if (!$unconfirmed && ($price === null || $price < 1000)) {
            set_flash('error', 'Harga minimal Rp 1.000 atau centang opsi "Konfirmasi di Bar (EC-01)".');
            redirect_to('modules/menu/index.php');
        }

        // Cek SKU duplikat
        $dup = $pdo->prepare('SELECT id FROM products WHERE sku = :sku LIMIT 1');
        $dup->execute([':sku' => $sku]);
        if ($dup->fetch()) {
            set_flash('error', "Kode SKU {$sku} sudah digunakan oleh produk lain.");
            redirect_to('modules/menu/index.php');
        }

        $upload = handle_image_upload($_FILES['image'] ?? [], 'prod');
        if (!$upload['ok']) {
            set_flash('error', $upload['error']);
            redirect_to('modules/menu/index.php');
        }
        $imgPath = $upload['path'] ?: 'assets/img/kopi-susu-kama.jpg';

        $isOwnerRole = is_owner();
        $approvalStatus = $isOwnerRole ? 'approved' : 'pending';

        $ins = $pdo->prepare(
            'INSERT INTO products (category_id, sku, name, description, price, is_price_confirmed, extra_note, image_url, badge_label, is_best_seller, is_available, is_active, approval_status, acidity_score, sweetness_score, body_score, created_by)
             VALUES (:cid, :sku, :nm, :ds, :pr, :pc, :en, :img, :bd, :bs, 1, 1, :as, :ac, :sw, :bdsc, :cb)'
        );
        $ins->execute([
            ':cid'  => $catId,
            ':sku'  => $sku,
            ':nm'   => $name,
            ':ds'   => $desc,
            ':pr'   => $price,
            ':pc'   => $price !== null ? 1 : 0,
            ':en'   => $extraNote,
            ':img'  => $imgPath,
            ':bd'   => $badge,
            ':bs'   => $isBest,
            ':as'   => $approvalStatus,
            ':ac'   => max(1, min(5, (int)($_POST['acidity_score'] ?? 2))),
            ':sw'   => max(1, min(5, (int)($_POST['sweetness_score'] ?? 3))),
            ':bdsc' => max(1, min(5, (int)($_POST['body_score'] ?? 3))),
            ':cb'   => $authUser['id'],
        ]);
        $newId = (int)$pdo->lastInsertId();

        if (!$isOwnerRole) {
            $reqCode = generate_request_code('MNU');
            $pdo->prepare(
                'INSERT INTO approval_requests (request_code, entity_type, entity_id, title, summary, old_data_json, new_data_json, reason, status, requested_by)
                 VALUES (:rc, "product_new", :eid, :tt, :sm, :oldj, :newj, :rs, "pending", :rb)'
            )->execute([
                ':rc'   => $reqCode,
                ':eid'  => $newId,
                ':tt'   => 'Penambahan Menu Baru: ' . $name,
                ':sm'   => 'Harga usulan: ' . format_rupiah($price, $price !== null),
                ':oldj' => json_encode(['status' => 'Belum ada di katalog'], JSON_UNESCAPED_UNICODE),
                ':newj' => json_encode(['name' => $name, 'price' => $price, 'label' => format_rupiah($price, $price !== null)], JSON_UNESCAPED_UNICODE),
                ':rs'   => 'Pengajuan penambahan menu baru ke katalog resmi kedai.',
                ':rb'   => $authUser['id'],
            ]);
            add_audit_log($pdo, $authUser['id'], $authUser['name'], 'CREATE_PENDING', 'product', $newId, "Mengajukan menu baru {$name} (Menunggu persetujuan Owner).");
            set_flash('success', "Menu \"{$name}\" berhasil disimpan dan diajukan ke antrean Persetujuan Owner (F-10).");
        } else {
            add_audit_log($pdo, $authUser['id'], $authUser['name'], 'CREATE', 'product', $newId, "Menambahkan menu resmi {$name} (" . format_rupiah($price, $price !== null) . ").");
            set_flash('success', "Menu \"{$name}\" berhasil ditambahkan dan langsung tayang di katalog publik.");
        }
        redirect_to('modules/menu/index.php');
    }

    if ($action === 'propose_price') {
        $pid = (int)($_POST['product_id'] ?? 0);
        $rawPrice = preg_replace('/[^0-9]/', '', (string)($_POST['new_price'] ?? ''));
        $newPrice = $rawPrice !== '' ? (int)$rawPrice : 0;
        $reason = trim((string)($_POST['reason'] ?? 'Penyesuaian harga resmi menu kedai'));
        $newName = trim((string)($_POST['new_name'] ?? ''));
        $newDesc = trim((string)($_POST['new_description'] ?? ''));

        $st = $pdo->prepare('SELECT * FROM products WHERE id = :id LIMIT 1');
        $st->execute([':id' => $pid]);
        $prod = $st->fetch();
        if (!$prod || $newPrice < 1000) {
            set_flash('error', 'Produk tidak valid atau harga baru minimal Rp 1.000.');
            redirect_to('modules/menu/index.php');
        }

        if (is_owner()) {
            // Owner langsung simpan & arsipkan versi lama
            $pdo->prepare('INSERT INTO product_versions (product_id, snapshot_json, changed_by, change_reason) VALUES (:pid, :snap, :uid, :rs)')
                ->execute([':pid' => $pid, ':snap' => json_encode($prod, JSON_UNESCAPED_UNICODE), ':uid' => $authUser['id'], ':rs' => $reason]);
            $pdo->prepare("UPDATE products SET price = :pr, is_price_confirmed = 1, name = :nm, description = :ds, approval_status = 'approved' WHERE id = :id")
                ->execute([
                    ':pr' => $newPrice,
                    ':nm' => $newName !== '' ? $newName : $prod['name'],
                    ':ds' => $newDesc !== '' ? $newDesc : $prod['description'],
                    ':id' => $pid,
                ]);
            add_audit_log($pdo, $authUser['id'], $authUser['name'], 'UPDATE', 'product', $pid, "Menetapkan harga {$prod['name']} menjadi " . format_rupiah($newPrice) . ".");
            set_flash('success', "Harga \"{$prod['name']}\" diperbarui dan langsung tayang.");
        } else {
            // Admin mengajukan ke Owner (data lama tetap tayang sesuai EC-09)
            $reqCode = generate_request_code('PRC');
            $oldLabel = format_rupiah($prod['price'] !== null ? (int)$prod['price'] : null, (int)$prod['is_price_confirmed'] === 1);
            $newLabel = format_rupiah($newPrice);
            $pdo->prepare(
                'INSERT INTO approval_requests (request_code, entity_type, entity_id, title, summary, old_data_json, new_data_json, reason, status, requested_by)
                 VALUES (:rc, "product_price", :eid, :tt, :sm, :oldj, :newj, :rs, "pending", :rb)'
            )->execute([
                ':rc'   => $reqCode,
                ':eid'  => $pid,
                ':tt'   => 'Penyesuaian Harga: ' . $prod['name'],
                ':sm'   => "Dari {$oldLabel} menjadi {$newLabel}",
                ':oldj' => json_encode(['price' => $prod['price'], 'label' => $oldLabel, 'name' => $prod['name']], JSON_UNESCAPED_UNICODE),
                ':newj' => json_encode(['price' => $newPrice, 'label' => $newLabel, 'name' => $newName !== '' ? $newName : $prod['name'], 'description' => $newDesc !== '' ? $newDesc : $prod['description']], JSON_UNESCAPED_UNICODE),
                ':rs'   => $reason,
                ':rb'   => $authUser['id'],
            ]);
            add_audit_log($pdo, $authUser['id'], $authUser['name'], 'APPROVAL_REQUEST', 'product', $pid, "Mengajukan harga {$newLabel} untuk {$prod['name']} (Menunggu Owner).");
            set_flash('success', "Usulan harga {$newLabel} untuk \"{$prod['name']}\" telah dikirim ke Owner (EC-09: data lama tetap tampil sampai disetujui).");
        }
        redirect_to('modules/menu/index.php');
    }

    if ($action === 'deactivate_product') {
        $pid = (int)($_POST['product_id'] ?? 0);
        $st = $pdo->prepare('SELECT name FROM products WHERE id = :id LIMIT 1');
        $st->execute([':id' => $pid]);
        if ($p = $st->fetch()) {
            $pdo->prepare('UPDATE products SET is_active = 0 WHERE id = :id')->execute([':id' => $pid]);
            add_audit_log($pdo, $authUser['id'], $authUser['name'], 'DEACTIVATE', 'product', $pid, "Menonaktifkan menu {$p['name']} dari katalog aktif.");
            set_flash('success', "Menu \"{$p['name']}\" telah dinonaktifkan.");
        }
        redirect_to('modules/menu/index.php');
    }

    if ($action === 'create_promo') {
        $title = trim((string)($_POST['promo_title'] ?? ''));
        $desc = trim((string)($_POST['promo_desc'] ?? ''));
        $label = trim((string)($_POST['discount_label'] ?? ''));
        $start = $_POST['start_date'] ?: date('Y-m-d');
        $end = $_POST['end_date'] ?: date('Y-m-d', strtotime('+7 days'));

        if ($title === '' || $desc === '') {
            set_flash('error', 'Judul dan deskripsi promo wajib diisi.');
            redirect_to('modules/menu/index.php');
        }
        $isOwnerRole = is_owner();
        $pdo->prepare(
            'INSERT INTO promotions (title, description, discount_label, start_date, end_date, status, approval_status, created_by, approved_by)
             VALUES (:t, :d, :dl, :sd, :ed, :st, :as, :cb, :ab)'
        )->execute([
            ':t'  => $title,
            ':d'  => $desc,
            ':dl' => $label,
            ':sd' => $start,
            ':ed' => $end,
            ':st' => $isOwnerRole ? 'active' : 'draft',
            ':as' => $isOwnerRole ? 'approved' : 'pending',
            ':cb' => $authUser['id'],
            ':ab' => $isOwnerRole ? $authUser['id'] : null,
        ]);
        $promoId = (int)$pdo->lastInsertId();
        if (!$isOwnerRole) {
            $pdo->prepare(
                'INSERT INTO approval_requests (request_code, entity_type, entity_id, title, summary, old_data_json, new_data_json, reason, status, requested_by)
                 VALUES (:rc, "promotion", :eid, :tt, :sm, :oldj, :newj, :rs, "pending", :rb)'
            )->execute([
                ':rc'   => generate_request_code('PRM'),
                ':eid'  => $promoId,
                ':tt'   => 'Usulan Promo: ' . $title,
                ':sm'   => $label . ' (' . $start . ' s/d ' . $end . ')',
                ':oldj' => json_encode(['status' => 'Tidak ada promo'], JSON_UNESCAPED_UNICODE),
                ':newj' => json_encode(['title' => $title, 'discount' => $label, 'period' => "$start s/d $end"], JSON_UNESCAPED_UNICODE),
                ':rs'   => $desc,
                ':rb'   => $authUser['id'],
            ]);
            set_flash('success', "Usulan promo \"{$title}\" dikirim ke Persetujuan Owner.");
        } else {
            set_flash('success', "Promo \"{$title}\" aktif dan tayang di Public Hub.");
        }
        redirect_to('modules/menu/index.php');
    }
}

$storeSettings = get_store_settings($pdo);
$pendingCount = get_pending_approval_count($pdo);
$categories = $pdo->query('SELECT * FROM menu_categories ORDER BY sort_order ASC')->fetchAll();

// Filter & Pagination
$search = trim((string)($_GET['q'] ?? ''));
$catFilter = trim((string)($_GET['category'] ?? 'all'));
$onlyAvail = isset($_GET['only_available']) && $_GET['only_available'] === '1';
$onlyPending = isset($_GET['only_pending']) && $_GET['only_pending'] === '1';
$page = max(1, (int)($_GET['page'] ?? 1));

$where = ['p.is_active = 1'];
$params = [];
if ($search !== '') {
    $where[] = '(p.name LIKE :q OR p.sku LIKE :q OR p.description LIKE :q)';
    $params[':q'] = '%' . $search . '%';
}
if ($catFilter !== 'all') {
    $where[] = 'c.slug = :cat';
    $params[':cat'] = $catFilter;
}
if ($onlyAvail) {
    $where[] = 'p.is_available = 1';
}
if ($onlyPending) {
    $where[] = "(p.approval_status = 'pending' OR p.is_price_confirmed = 0)";
}
$whereSql = implode(' AND ', $where);

$cntStmt = $pdo->prepare("SELECT COUNT(*) FROM products p JOIN menu_categories c ON c.id = p.category_id WHERE {$whereSql}");
$cntStmt->execute($params);
$totalRows = (int)$cntStmt->fetchColumn();
$pag = build_pagination($totalRows, $page, 8);

$listStmt = $pdo->prepare(
    "SELECT p.*, c.name AS category_name, c.slug AS category_slug
     FROM products p
     JOIN menu_categories c ON c.id = p.category_id
     WHERE {$whereSql}
     ORDER BY c.sort_order ASC, p.id ASC
     LIMIT :lim OFFSET :off"
);
foreach ($params as $k => $v) {
    $listStmt->bindValue($k, $v);
}
$listStmt->bindValue(':lim', $pag['per_page'], PDO::PARAM_INT);
$listStmt->bindValue(':off', $pag['offset'], PDO::PARAM_INT);
$listStmt->execute();
$products = $listStmt->fetchAll();

// Ringkasan KPI
$kpiTotal = (int)$pdo->query('SELECT COUNT(*) FROM products WHERE is_active = 1')->fetchColumn();
$kpiAvail = (int)$pdo->query('SELECT COUNT(*) FROM products WHERE is_active = 1 AND is_available = 1')->fetchColumn();
$kpiSoldOut = $kpiTotal - $kpiAvail;
$kpiCapacity = $kpiTotal > 0 ? round(($kpiAvail / $kpiTotal) * 100, 1) : 100;
$kpiPendingPrice = (int)$pdo->query("SELECT COUNT(*) FROM approval_requests WHERE status = 'pending' AND entity_type IN ('product_price','product_new')")->fetchColumn();

// Produk yang harganya belum dikonfirmasi (EC-01) untuk fast-track
$unconfirmedItem = $pdo->query('SELECT * FROM products WHERE is_active = 1 AND (is_price_confirmed = 0 OR price IS NULL) ORDER BY id ASC LIMIT 1')->fetch();
$pendingPriceReq = $pdo->query("SELECT * FROM approval_requests WHERE status = 'pending' AND entity_type IN ('product_price','product_new') ORDER BY id DESC LIMIT 1")->fetch();
$promos = $pdo->query('SELECT * FROM promotions ORDER BY id DESC LIMIT 5')->fetchAll();
$menuLogs = $pdo->query("SELECT * FROM audit_logs WHERE entity_type = 'product' ORDER BY id DESC LIMIT 4")->fetchAll();

$layoutMode = 'admin';
$activeNav = 'menu';
$breadcrumbTitle = 'Kelola Menu, Harga & Promo';
$pageTitle = 'Kelola Menu & Manajemen Harga - kama.yk';
include __DIR__ . '/../../includes/header.php';
?>

<!-- Banner Aksi -->
<section class="rounded-2xl bg-surface-card border border-surface-dim p-4 shadow-sm flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
  <div class="space-y-1">
    <div class="flex flex-wrap items-center gap-2.5">
      <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-status-open-bg border border-status-open-border text-status-open-text text-[11px] font-bold uppercase">
        <span class="w-2 h-2 rounded-full bg-status-open-text animate-pulse"></span> Katalog Tervalidasi
      </span>
      <span class="text-sm font-bold text-on-surface"><?= $kpiTotal ?> Menu Terdaftar (<?= $kpiAvail ?> Tersedia • <?= $kpiSoldOut ?> Habis)</span>
    </div>
    <p class="text-xs text-text-muted">Perubahan harga &amp; menu baru oleh Admin otomatis masuk antrean Persetujuan Owner (FR-10).</p>
  </div>
  <div class="flex flex-wrap items-center gap-2">
    <a href="<?= e(app_url('backend/export_csv.php?type=menu')) ?>" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl border border-outline-variant bg-surface-card text-on-surface hover:bg-surface-subtle text-xs font-semibold shadow-sm">
      <span class="material-symbols-outlined text-[17px]">download</span>
      <span>Unduh Katalog (CSV)</span>
    </a>
    <button type="button" onclick="document.getElementById('add-product-modal').classList.remove('hidden')" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-secondary text-on-secondary hover:bg-accent-terracotta-hover text-xs font-semibold shadow-sm cursor-pointer">
      <span class="material-symbols-outlined text-[18px]">add_circle</span>
      <span>Tambah Menu Baru</span>
    </button>
  </div>
</section>

<!-- 4 KPI Cards -->
<section class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
  <div class="p-4 rounded-2xl bg-surface-card border border-surface-dim shadow-sm">
    <span class="text-[11px] text-text-muted font-bold uppercase">Total Racikan Menu</span>
    <div class="mt-1 text-2xl font-extrabold text-on-surface"><?= $kpiTotal ?> <span class="text-xs font-normal text-text-muted">Menu</span></div>
    <div class="mt-2 pt-2 border-t border-surface-variant text-[11px] text-primary font-semibold">6 Kategori Resmi</div>
  </div>
  <div class="p-4 rounded-2xl bg-surface-card border border-surface-dim shadow-sm">
    <span class="text-[11px] text-text-muted font-bold uppercase">Kapasitas Bar Seduh</span>
    <div class="mt-1 text-2xl font-extrabold text-status-open-text"><?= $kpiCapacity ?>% <span class="text-xs font-normal">Siap</span></div>
    <div class="mt-2 pt-2 border-t border-surface-variant text-[11px] text-text-muted"><?= $kpiAvail ?> dari <?= $kpiTotal ?> menu tersedia</div>
  </div>
  <div class="p-4 rounded-2xl bg-surface-card border border-surface-dim shadow-sm">
    <span class="text-[11px] text-status-closed-text font-bold uppercase">Stok Habis Hari Ini</span>
    <div class="mt-1 text-2xl font-extrabold text-status-closed-text"><?= $kpiSoldOut ?> <span class="text-xs font-normal">Item</span></div>
    <div class="mt-2 pt-2 border-t border-surface-variant text-[11px] text-text-muted">Ditandai langsung oleh barista</div>
  </div>
  <div class="p-4 rounded-2xl bg-surface-card border border-surface-dim shadow-sm">
    <span class="text-[11px] text-status-pending-text font-bold uppercase">Validasi Harga Owner</span>
    <div class="mt-1 text-2xl font-extrabold text-status-pending-accent"><?= $kpiPendingPrice ?> <span class="text-xs font-normal text-status-pending-text">Pengajuan</span></div>
    <div class="mt-2 pt-2 border-t border-surface-variant text-[11px] text-text-muted">Menunggu otorisasi Mas Hendra</div>
  </div>
</section>

<!-- Main Split Grid -->
<div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
  <!-- LEFT 8 COLS: Filter + Tabel Menu + Promo -->
  <div class="lg:col-span-8 space-y-5">
    <form method="get" class="p-4 rounded-2xl bg-surface-card border border-surface-dim shadow-sm space-y-3">
      <div class="flex flex-col sm:flex-row gap-2.5">
        <div class="relative flex-1">
          <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-text-muted text-[18px]">search</span>
          <input type="text" name="q" value="<?= e($search) ?>" placeholder="Cari racikan menu, kode SKU, atau komposisi..." class="w-full h-10 pl-9 pr-4 rounded-xl bg-background border border-outline-variant text-xs">
        </div>
        <select name="category" class="h-10 px-3 rounded-xl bg-surface-canvas border border-surface-dim text-xs font-semibold">
          <option value="all">Semua Kategori</option>
          <?php foreach ($categories as $c): ?>
            <option value="<?= e($c['slug']) ?>" <?= $catFilter === $c['slug'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
          <?php endforeach; ?>
        </select>
        <label class="inline-flex items-center gap-1.5 px-3 h-10 rounded-xl bg-surface-canvas border border-surface-dim text-xs font-semibold cursor-pointer">
          <input type="checkbox" name="only_available" value="1" <?= $onlyAvail ? 'checked' : '' ?> class="accent-secondary rounded">
          <span>Tersedia</span>
        </label>
        <label class="inline-flex items-center gap-1.5 px-3 h-10 rounded-xl bg-surface-canvas border border-surface-dim text-xs font-semibold cursor-pointer">
          <input type="checkbox" name="only_pending" value="1" <?= $onlyPending ? 'checked' : '' ?> class="accent-secondary rounded">
          <span>Belum Sah</span>
        </label>
        <button type="submit" class="h-10 px-4 rounded-xl bg-primary-container text-white text-xs font-semibold cursor-pointer">Terapkan</button>
      </div>
    </form>

    <!-- Tabel Katalog Menu -->
    <div class="rounded-2xl bg-surface-card border border-surface-dim shadow-sm overflow-hidden">
      <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse">
          <thead>
            <tr class="bg-surface-canvas border-b border-surface-dim text-text-muted text-[11px] uppercase tracking-wider">
              <th class="py-3 px-4 font-bold">Racikan Menu &amp; SKU</th>
              <th class="py-3 px-3 font-bold">Kategori</th>
              <th class="py-3 px-3 font-bold">Harga Resmi</th>
              <th class="py-3 px-3 font-bold text-center">Stok Bar</th>
              <th class="py-3 px-4 text-right font-bold">Aksi</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-surface-variant text-xs">
            <?php if (empty($products)): ?>
              <tr><td colspan="5" class="py-8 text-center text-text-muted">Tidak ada menu yang cocok dengan filter pencarian.</td></tr>
            <?php else: ?>
              <?php foreach ($products as $p): ?>
                <?php
                  $isAv = (int)$p['is_available'] === 1;
                  $isConf = ($p['price'] !== null && (int)$p['is_price_confirmed'] === 1);
                  $hargaStr = format_rupiah($p['price'] !== null ? (int)$p['price'] : null, $isConf);
                ?>
                <tr class="hover:bg-background transition-colors <?= !$isAv ? 'bg-status-closed-bg/20' : '' ?>">
                  <td class="py-3 px-4">
                    <div class="flex items-center gap-3">
                      <img src="<?= e(app_url($p['image_url'] ?: 'assets/img/kopi-susu-kama.jpg')) ?>" alt="<?= e($p['name']) ?>" class="w-11 h-11 rounded-xl object-cover border border-surface-dim shrink-0 <?= !$isAv ? 'grayscale opacity-60' : '' ?>">
                      <div class="min-w-0">
                        <div class="flex items-center gap-1.5 flex-wrap">
                          <span class="font-bold text-sm text-on-surface"><?= e($p['name']) ?></span>
                          <span class="font-mono text-[10px] text-text-muted bg-surface-subtle px-1.5 rounded"><?= e($p['sku']) ?></span>
                          <?php if ($p['approval_status'] === 'pending'): ?>
                            <span class="px-1.5 py-0.5 rounded-full bg-status-pending-bg text-status-pending-text text-[10px] font-bold">Pending Owner</span>
                          <?php endif; ?>
                        </div>
                        <p class="text-[11px] text-text-muted truncate max-w-[260px]"><?= e($p['description']) ?></p>
                      </div>
                    </div>
                  </td>
                  <td class="py-3 px-3">
                    <span class="px-2 py-1 rounded-md bg-surface-canvas border border-surface-dim font-semibold"><?= e($p['category_name']) ?></span>
                  </td>
                  <td class="py-3 px-3">
                    <?php if ($isConf): ?>
                      <span class="font-mono font-bold text-sm text-on-surface"><?= e($hargaStr) ?></span>
                    <?php else: ?>
                      <span class="px-2 py-0.5 rounded-lg bg-status-special-bg border border-status-special-border text-status-pending-text text-[11px] font-bold">Konfirmasi di Bar</span>
                    <?php endif; ?>
                  </td>
                  <td class="py-3 px-3 text-center">
                    <form method="post" action="<?= e(app_url('modules/menu/index.php')) ?>">
                      <?= csrf_field() ?>
                      <input type="hidden" name="action" value="toggle_stock">
                      <input type="hidden" name="product_id" value="<?= (int)$p['id'] ?>">
                      <input type="hidden" name="is_available" value="<?= $isAv ? '0' : '1' ?>">
                      <button type="submit" class="px-2.5 py-1 rounded-full text-[11px] font-bold cursor-pointer <?= $isAv ? 'bg-status-open-bg text-status-open-text' : 'bg-status-closed-bg text-status-closed-text' ?>">
                        <?= $isAv ? 'ON' : 'OFF' ?>
                      </button>
                    </form>
                  </td>
                  <td class="py-3 px-4 text-right">
                    <div class="inline-flex items-center gap-1">
                      <button type="button"
                              onclick='openEditProductModal(<?= json_encode(["id" => (int)$p["id"], "name" => $p["name"], "description" => $p["description"], "price" => $p["price"] ?? ""]) ?>)'
                              class="px-2.5 py-1.5 rounded-lg bg-surface-subtle hover:bg-secondary-fixed text-primary font-semibold cursor-pointer">
                        Ubah / Ajukan
                      </button>
                      <form method="post" action="<?= e(app_url('modules/menu/index.php')) ?>" onsubmit="return confirm('Nonaktifkan menu ini dari katalog?')">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="deactivate_product">
                        <input type="hidden" name="product_id" value="<?= (int)$p['id'] ?>">
                        <button type="submit" title="Nonaktifkan" class="p-1.5 rounded-lg text-status-closed-text hover:bg-status-closed-bg cursor-pointer">
                          <span class="material-symbols-outlined text-[17px]">delete</span>
                        </button>
                      </form>
                    </div>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>

      <!-- Pagination -->
      <div class="p-4 bg-surface-canvas border-t border-surface-dim flex flex-col sm:flex-row items-center justify-between gap-3 text-xs">
        <span class="text-text-muted">Menampilkan halaman <?= $pag['current_page'] ?> dari <?= $pag['total_pages'] ?> (Total <?= $pag['total_items'] ?> menu)</span>
        <div class="flex items-center gap-1.5">
          <?php for ($i = 1; $i <= $pag['total_pages']; $i++): ?>
            <a href="?page=<?= $i ?>&q=<?= urlencode($search) ?>&category=<?= urlencode($catFilter) ?><?= $onlyAvail ? '&only_available=1' : '' ?><?= $onlyPending ? '&only_pending=1' : '' ?>"
               class="w-8 h-8 rounded-lg flex items-center justify-center font-bold <?= $i === $pag['current_page'] ? 'bg-primary-container text-white' : 'bg-surface-card border border-outline-variant text-on-surface hover:bg-surface-subtle' ?>">
              <?= $i ?>
            </a>
          <?php endfor; ?>
        </div>
      </div>
    </div>

    <!-- Manajemen Promo (F-03 & EC-02) -->
    <div class="rounded-2xl bg-surface-card border border-surface-dim p-5 shadow-sm space-y-4">
      <div class="flex items-center justify-between">
        <div>
          <h2 class="text-base font-bold text-primary">Manajemen Promo Kedai (F-03 &amp; EC-02)</h2>
          <p class="text-xs text-text-muted">Promo hanya tayang di Public Hub &amp; KAMA AI setelah disetujui Owner.</p>
        </div>
      </div>
      <form method="post" action="<?= e(app_url('modules/menu/index.php')) ?>" class="grid grid-cols-1 sm:grid-cols-2 gap-3 bg-surface-canvas p-4 rounded-xl border border-surface-dim">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="create_promo">
        <input type="text" name="promo_title" required placeholder="Judul Promo (mis. Paket Nugas Pagi)" class="h-10 px-3 rounded-xl border border-outline-variant bg-white text-xs">
        <input type="text" name="discount_label" placeholder="Label Singkat (mis. Diskon 10% / Bundling)" class="h-10 px-3 rounded-xl border border-outline-variant bg-white text-xs">
        <input type="date" name="start_date" value="<?= e(date('Y-m-d')) ?>" class="h-10 px-3 rounded-xl border border-outline-variant bg-white text-xs">
        <input type="date" name="end_date" value="<?= e(date('Y-m-d', strtotime('+7 days'))) ?>" class="h-10 px-3 rounded-xl border border-outline-variant bg-white text-xs">
        <textarea name="promo_desc" required rows="2" placeholder="Deskripsi ketentuan promo resmi..." class="sm:col-span-2 p-3 rounded-xl border border-outline-variant bg-white text-xs"></textarea>
        <div class="sm:col-span-2 flex justify-end">
          <button type="submit" class="px-4 py-2 rounded-xl bg-secondary text-white text-xs font-bold hover:bg-accent-terracotta-hover cursor-pointer">
            <?= is_owner() ? 'Terbitkan Promo Resmi' : 'Ajukan Promo ke Owner' ?>
          </button>
        </div>
      </form>
      <div class="space-y-2">
        <?php foreach ($promos as $pr): ?>
          <div class="p-3 rounded-xl bg-surface-canvas border border-surface-dim flex items-center justify-between gap-3 text-xs">
            <div>
              <div class="font-bold text-primary"><?= e($pr['title']) ?> <?php if ($pr['discount_label']): ?><span class="text-secondary">(<?= e($pr['discount_label']) ?>)</span><?php endif; ?></div>
              <div class="text-text-muted"><?= e($pr['description']) ?></div>
            </div>
            <span class="px-2.5 py-0.5 rounded-full font-bold shrink-0 <?= $pr['approval_status'] === 'approved' ? 'bg-status-open-bg text-status-open-text' : ($pr['approval_status'] === 'pending' ? 'bg-status-pending-bg text-status-pending-text' : 'bg-status-closed-bg text-status-closed-text') ?>">
              <?= e(ucfirst($pr['approval_status'])) ?>
            </span>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>

  <!-- RIGHT 4 COLS: Diff Review + Fast Track + Audit -->
  <aside class="lg:col-span-4 space-y-4">
    <?php if ($pendingPriceReq): ?>
      <?php $oldJ = json_decode((string)$pendingPriceReq['old_data_json'], true) ?: []; $newJ = json_decode((string)$pendingPriceReq['new_data_json'], true) ?: []; ?>
      <div class="rounded-2xl bg-surface-card border border-surface-dim p-4 shadow-sm space-y-3">
        <div class="flex items-center justify-between pb-2 border-b border-surface-variant">
          <span class="text-xs font-bold text-secondary uppercase">Review Diff Harga (F-10)</span>
          <span class="px-2 py-0.5 rounded-full bg-status-pending-bg text-status-pending-text text-[10px] font-bold">Pending</span>
        </div>
        <div class="text-sm font-bold text-primary"><?= e($pendingPriceReq['title']) ?></div>
        <div class="grid grid-cols-2 gap-2 text-xs">
          <div class="p-2.5 rounded-lg bg-status-closed-bg border border-status-closed-border">
            <span class="text-[10px] text-status-closed-text font-bold uppercase block">Saat Ini</span>
            <div class="font-bold text-status-closed-text line-through mt-0.5"><?= e($oldJ['label'] ?? '-') ?></div>
          </div>
          <div class="p-2.5 rounded-lg bg-status-open-bg border border-status-open-border">
            <span class="text-[10px] text-status-open-text font-bold uppercase block">Pengajuan</span>
            <div class="font-mono font-bold text-status-open-text mt-0.5"><?= e($newJ['label'] ?? '-') ?></div>
          </div>
        </div>
        <p class="text-[11px] text-text-muted"><?= e($pendingPriceReq['reason']) ?></p>
        <a href="<?= e(app_url('modules/approval/index.php')) ?>" class="w-full py-2 rounded-xl bg-secondary text-white text-xs font-bold flex items-center justify-center gap-1">
          <span>Buka Panel Persetujuan Owner</span>
          <span class="material-symbols-outlined text-[15px]">arrow_forward</span>
        </a>
      </div>
    <?php endif; ?>

    <?php if ($unconfirmedItem): ?>
      <div class="rounded-2xl border border-surface-dim bg-surface-card p-4 shadow-sm space-y-3">
        <div class="flex items-center justify-between">
          <span class="text-[11px] font-bold uppercase text-primary flex items-center gap-1">
            <span class="material-symbols-outlined text-[16px] text-status-pending-accent">bolt</span>
            Penetapan Harga Cepat
          </span>
          <span class="px-2 py-0.5 rounded-full bg-status-pending-bg text-status-pending-text text-[10px] font-bold">EC-01</span>
        </div>
        <p class="text-xs text-text-muted">Ajukan harga resmi untuk <strong><?= e($unconfirmedItem['name']) ?></strong> (saat ini <em>Konfirmasi di Bar</em>):</p>
        <form method="post" action="<?= e(app_url('modules/menu/index.php')) ?>" class="flex items-center gap-2">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="propose_price">
          <input type="hidden" name="product_id" value="<?= (int)$unconfirmedItem['id'] ?>">
          <input type="hidden" name="reason" value="Penetapan harga resmi menu <?= e($unconfirmedItem['name']) ?>">
          <div class="relative flex-1">
            <span class="absolute left-2.5 top-1/2 -translate-y-1/2 font-mono text-xs text-text-muted font-bold">Rp</span>
            <input type="number" name="new_price" min="1000" required placeholder="22000" class="w-full h-9 pl-8 pr-2 rounded-xl bg-surface-canvas border border-outline-variant font-mono text-xs font-bold">
          </div>
          <button type="submit" class="h-9 px-3.5 rounded-xl bg-primary-container text-white text-xs font-bold cursor-pointer">
            <?= is_owner() ? 'Tetapkan' : 'Ajukan' ?>
          </button>
        </form>
      </div>
    <?php endif; ?>

    <div class="rounded-2xl border border-surface-dim bg-surface-card p-4 shadow-sm space-y-3">
      <div class="flex items-center justify-between pb-2 border-b border-surface-variant">
        <span class="text-[11px] font-bold text-text-muted uppercase">Audit Log Perubahan Menu</span>
        <span class="text-[10px] font-semibold text-primary">FR-04.7</span>
      </div>
      <div class="space-y-3 text-[11px]">
        <?php foreach ($menuLogs as $ml): ?>
          <div class="border-l-2 border-outline-variant pl-3">
            <div class="font-semibold text-primary"><?= e(date('d M H:i', strtotime($ml['created_at']))) ?> • <?= e($ml['actor_label']) ?></div>
            <p class="text-text-muted"><?= e($ml['description']) ?></p>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </aside>
</div>

<!-- Modal Tambah Menu Baru -->
<div id="add-product-modal" class="hidden fixed inset-0 z-50 bg-primary/60 backdrop-blur-xs flex items-center justify-center p-4">
  <form method="post" action="<?= e(app_url('modules/menu/index.php')) ?>" enctype="multipart/form-data" class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-2xl space-y-3.5 max-h-[92vh] overflow-y-auto">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="create_product">
    <div class="flex items-center justify-between pb-2 border-b border-surface-dim">
      <h3 class="text-base font-bold text-primary">Tambah Menu Baru</h3>
      <button type="button" onclick="document.getElementById('add-product-modal').classList.add('hidden')" class="text-text-muted hover:text-primary"><span class="material-symbols-outlined">close</span></button>
    </div>
    <div class="grid grid-cols-2 gap-3">
      <div>
        <label class="block text-xs font-bold mb-1">Kategori *</label>
        <select name="category_id" required class="w-full h-10 px-3 rounded-xl border border-outline-variant text-xs">
          <?php foreach ($categories as $c): ?>
            <option value="<?= (int)$c['id'] ?>"><?= e($c['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div>
        <label class="block text-xs font-bold mb-1">Kode SKU *</label>
        <input type="text" name="sku" required placeholder="KM-SG-04" class="w-full h-10 px-3 rounded-xl border border-outline-variant text-xs font-mono">
      </div>
    </div>
    <div>
      <label class="block text-xs font-bold mb-1">Nama Menu *</label>
      <input type="text" name="name" required placeholder="Es Kopi Susu Gula Aren..." class="w-full h-10 px-3 rounded-xl border border-outline-variant text-xs">
    </div>
    <div>
      <label class="block text-xs font-bold mb-1">Komposisi / Deskripsi *</label>
      <textarea name="description" required rows="2" placeholder="Espresso blend, fresh milk, sirup..." class="w-full p-3 rounded-xl border border-outline-variant text-xs"></textarea>
    </div>
    <div class="grid grid-cols-2 gap-3 items-end">
      <div>
        <label class="block text-xs font-bold mb-1">Harga Resmi (Rp)</label>
        <input type="number" name="price" min="1000" placeholder="20000" class="w-full h-10 px-3 rounded-xl border border-outline-variant text-xs font-mono">
      </div>
      <label class="inline-flex items-center gap-2 h-10 px-3 rounded-xl bg-surface-canvas border border-surface-dim text-xs font-semibold cursor-pointer">
        <input type="checkbox" name="price_unconfirmed" value="1" class="accent-secondary">
        <span>Konfirmasi di Bar (EC-01)</span>
      </label>
    </div>
    <div class="grid grid-cols-3 gap-2">
      <div><label class="block text-[11px] font-bold mb-1">Acidity (1-5)</label><input type="number" name="acidity_score" min="1" max="5" value="2" class="w-full h-9 px-2 rounded-lg border text-xs"></div>
      <div><label class="block text-[11px] font-bold mb-1">Sweetness (1-5)</label><input type="number" name="sweetness_score" min="1" max="5" value="3" class="w-full h-9 px-2 rounded-lg border text-xs"></div>
      <div><label class="block text-[11px] font-bold mb-1">Body (1-5)</label><input type="number" name="body_score" min="1" max="5" value="3" class="w-full h-9 px-2 rounded-lg border text-xs"></div>
    </div>
    <div class="grid grid-cols-2 gap-3">
      <div>
        <label class="block text-xs font-bold mb-1">Foto Menu (JPG/PNG/WEBP, maks 2MB)</label>
        <input type="file" name="image" accept="image/jpeg,image/png,image/webp" class="w-full text-xs">
      </div>
      <label class="inline-flex items-center gap-2 pt-4 text-xs font-semibold cursor-pointer">
        <input type="checkbox" name="is_best_seller" value="1" class="accent-secondary">
        <span>Tandai Best Seller</span>
      </label>
    </div>
    <input type="text" name="extra_note" placeholder="Catatan tambahan (mis. Opsi Xtra Shot +Rp 3.000)" class="w-full h-10 px-3 rounded-xl border border-outline-variant text-xs">
    <div class="flex justify-end gap-2 pt-2">
      <button type="button" onclick="document.getElementById('add-product-modal').classList.add('hidden')" class="px-4 py-2 rounded-xl text-xs font-semibold">Batal</button>
      <button type="submit" class="px-5 py-2 rounded-xl bg-secondary text-white text-xs font-bold cursor-pointer">
        <?= is_owner() ? 'Simpan & Publikasikan' : 'Simpan & Ajukan ke Owner' ?>
      </button>
    </div>
  </form>
</div>

<!-- Modal Ubah / Ajukan Harga Menu -->
<div id="edit-product-modal" class="hidden fixed inset-0 z-50 bg-primary/60 backdrop-blur-xs flex items-center justify-center p-4">
  <form method="post" action="<?= e(app_url('modules/menu/index.php')) ?>" class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl space-y-3.5">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="propose_price">
    <input type="hidden" name="product_id" id="edit-prod-id">
    <div class="flex items-center justify-between pb-2 border-b border-surface-dim">
      <h3 class="text-base font-bold text-primary"><?= is_owner() ? 'Perbarui Menu & Harga Resmi' : 'Ajukan Perubahan Menu / Harga (F-10)' ?></h3>
      <button type="button" onclick="document.getElementById('edit-product-modal').classList.add('hidden')" class="text-text-muted"><span class="material-symbols-outlined">close</span></button>
    </div>
    <div>
      <label class="block text-xs font-bold mb-1">Nama Menu</label>
      <input type="text" name="new_name" id="edit-prod-name" required class="w-full h-10 px-3 rounded-xl border border-outline-variant text-xs">
    </div>
    <div>
      <label class="block text-xs font-bold mb-1">Komposisi / Deskripsi</label>
      <textarea name="new_description" id="edit-prod-desc" rows="2" required class="w-full p-3 rounded-xl border border-outline-variant text-xs"></textarea>
    </div>
    <div>
      <label class="block text-xs font-bold mb-1">Harga Baru (Rp) *</label>
      <input type="number" name="new_price" id="edit-prod-price" min="1000" required class="w-full h-10 px-3 rounded-xl border border-outline-variant text-xs font-mono font-bold">
    </div>
    <div>
      <label class="block text-xs font-bold mb-1">Alasan Perubahan *</label>
      <input type="text" name="reason" required value="Penyesuaian harga & informasi menu resmi kedai" class="w-full h-10 px-3 rounded-xl border border-outline-variant text-xs">
    </div>
    <div class="flex justify-end gap-2 pt-2">
      <button type="button" onclick="document.getElementById('edit-product-modal').classList.add('hidden')" class="px-4 py-2 rounded-xl text-xs font-semibold">Batal</button>
      <button type="submit" class="px-5 py-2 rounded-xl bg-secondary text-white text-xs font-bold cursor-pointer">
        <?= is_owner() ? 'Simpan & Aktifkan' : 'Kirim Pengajuan ke Owner' ?>
      </button>
    </div>
  </form>
</div>

<script>
function openEditProductModal(item) {
  document.getElementById('edit-prod-id').value = item.id;
  document.getElementById('edit-prod-name').value = item.name;
  document.getElementById('edit-prod-desc').value = item.description;
  document.getElementById('edit-prod-price').value = item.price || '';
  document.getElementById('edit-product-modal').classList.remove('hidden');
}
</script>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
