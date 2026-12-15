<?php
/**
 * C-02: Digital Menu & Interactive Catalog (PRD F-02, EC-01)
 * Hanya menampilkan menu yang is_active=1 dan approval_status='approved'.
 */
require_once __DIR__ . '/includes/auth.php';

$pdo = db();
$storeSettings = get_store_settings($pdo);
$opStatus = get_today_operational_status($pdo, $storeSettings);

$categories = $pdo->query("SELECT * FROM menu_categories WHERE is_active = 1 ORDER BY sort_order ASC, id ASC")->fetchAll();
$products = $pdo->query(
    "SELECT p.*, c.name AS category_name, c.slug AS category_slug
     FROM products p
     JOIN menu_categories c ON c.id = p.category_id
     WHERE p.is_active = 1 AND p.approval_status = 'approved'
     ORDER BY p.is_best_seller DESC, p.is_available DESC, c.sort_order ASC, p.id ASC"
)->fetchAll();

$initialCat = trim((string)($_GET['category'] ?? 'all'));
$initialSearch = trim((string)($_GET['q'] ?? ''));
$openDetailId = (int)($_GET['detail'] ?? 0);

// Metadata untuk Bottom Sheet Modal
$menuMeta = [];
foreach ($products as $p) {
    $menuMeta[(string)$p['id']] = [
        'category'   => $p['category_name'],
        'title'      => $p['name'],
        'price'      => format_rupiah($p['price'] !== null ? (int)$p['price'] : null, (int)$p['is_price_confirmed'] === 1),
        'desc'       => $p['description'],
        'extra_note' => $p['extra_note'] ?: 'Sampaikan preferensi rasa atau tingkat gula langsung ke Barista saat memesan.',
        'acidity'    => (int)$p['acidity_score'],
        'sweetness'  => (int)$p['sweetness_score'],
        'body'       => (int)$p['body_score'],
        'available'  => (int)$p['is_available'] === 1,
    ];
}

$layoutMode = 'public';
$publicTab = 'menu';
$pageTitle = 'Katalog Menu Digital • kama.yk';
include __DIR__ . '/includes/header.php';
?>
<div class="flex flex-col w-full max-w-4xl mx-auto relative">

  <!-- Sticky Sub-Header with Breadcrumb, Title & Live Search -->
  <div class="sticky top-16 z-30 bg-surface-canvas/95 backdrop-blur-md px-margin pt-3 pb-3 space-y-3">
    <div class="flex items-center justify-between">
      <a class="inline-flex items-center gap-1.5 text-on-surface-variant hover:text-secondary transition-colors font-body-sm-semibold text-body-sm-semibold py-1" href="<?= e(app_url('index.php')) ?>">
        <span class="material-symbols-outlined text-[18px]">arrow_back</span>
        <span>Kembali ke Public Hub</span>
      </a>
      <span class="font-caption text-caption text-text-muted bg-surface-subtle px-2.5 py-0.5 rounded-full">Kedai #01 • Danurejan</span>
    </div>

    <div class="flex flex-col">
      <h1 class="font-headline-2xl-mobile text-headline-2xl-mobile text-primary tracking-tight">Katalog Menu kama.yk</h1>
      <p class="font-caption text-caption text-text-muted mt-0.5">
        <?= count($products) ?> Racikan Pilihan Tervalidasi • Harga &amp; Ketersediaan Live
      </p>
    </div>

    <div class="relative flex items-center">
      <span class="material-symbols-outlined absolute left-3.5 text-text-muted text-[20px] pointer-events-none">search</span>
      <input id="menu-search-input" type="search" value="<?= e($initialSearch) ?>"
             class="w-full h-11 pl-10 pr-9 rounded-xl bg-surface-card text-on-surface placeholder:text-text-muted/70 font-body-sm text-body-sm focus:outline-none focus:ring-2 focus:ring-secondary/30 shadow-sm transition-all"
             placeholder="Cari kopi, matcha, artisan tea, atau camilan...">
      <button id="clear-search-btn" type="button" aria-label="Bersihkan pencarian" class="absolute right-3 w-6 h-6 rounded-full flex items-center justify-center text-text-muted hover:text-primary <?= $initialSearch === '' ? 'hidden' : '' ?>">
        <span class="material-symbols-outlined text-[16px]">close</span>
      </button>
    </div>
  </div>

  <!-- Operational Notice Banner -->
  <div class="px-margin pt-1 pb-2">
    <div class="<?= $opStatus['state'] === 'open' ? 'bg-status-open-bg text-status-open-text' : ($opStatus['state'] === 'special' ? 'bg-status-special-bg text-status-pending-text' : 'bg-status-closed-bg text-status-closed-text') ?> rounded-xl p-3 flex items-center justify-between gap-2 shadow-sm">
      <div class="flex items-center gap-2 min-w-0">
        <span class="material-symbols-outlined text-[18px] shrink-0">storefront</span>
        <span class="font-caption text-caption font-semibold truncate">
          <?= e($opStatus['badge_text']) ?> • Pesan langsung di meja kasir/barista
        </span>
      </div>
      <span class="font-price-sm text-[11px] shrink-0"><?= e($opStatus['hours_label']) ?></span>
    </div>
  </div>

  <!-- Category Filter Pills -->
  <div class="relative w-full pt-1 pb-2">
    <div class="flex items-center gap-2 overflow-x-auto px-margin no-scrollbar scroll-smooth" id="category-pill-container">
      <button type="button" data-category="all"
              class="category-pill flex-shrink-0 flex items-center gap-1.5 px-3.5 py-2 rounded-full font-body-sm-semibold text-body-sm-semibold transition-colors <?= $initialCat === 'all' ? 'active bg-secondary text-on-secondary shadow-sm' : 'bg-surface-subtle text-on-surface hover:bg-secondary-fixed' ?>">
        <span>Semua</span>
        <span class="font-price-sm text-price-sm px-1.5 rounded-full bg-surface-canvas/90 text-primary"><?= count($products) ?></span>
      </button>
      <?php foreach ($categories as $cat): ?>
        <button type="button" data-category="<?= e($cat['slug']) ?>"
                class="category-pill flex-shrink-0 flex items-center gap-1.5 px-3.5 py-2 rounded-full font-body-sm-semibold text-body-sm-semibold transition-colors <?= $initialCat === $cat['slug'] ? 'active bg-secondary text-on-secondary shadow-sm' : 'bg-surface-subtle text-on-surface hover:bg-secondary-fixed' ?>">
          <span class="material-symbols-outlined text-[16px]"><?= e($cat['icon']) ?></span>
          <span><?= e($cat['name']) ?></span>
        </button>
      <?php endforeach; ?>
    </div>
  </div>

  <!-- Secondary Filter Chips -->
  <div class="flex items-center justify-between px-margin py-2">
    <div class="flex items-center gap-2 overflow-x-auto no-scrollbar">
      <button type="button" id="toggle-stock" class="flex items-center gap-1 px-3 py-1.5 rounded-full text-xs font-medium bg-surface-card text-on-surface-variant hover:bg-surface-subtle transition-colors shadow-sm">
        <span class="material-symbols-outlined text-[14px] text-status-open-text">check_circle</span>
        <span>Hanya Tersedia</span>
      </button>
      <button type="button" id="toggle-bestseller" class="flex items-center gap-1 px-3 py-1.5 rounded-full text-xs font-medium bg-surface-card text-on-surface-variant hover:bg-surface-subtle transition-colors shadow-sm">
        <span class="material-symbols-outlined text-[14px] text-secondary">local_fire_department</span>
        <span>Best Seller</span>
      </button>
    </div>
    <span id="visible-count-label" class="font-caption text-caption text-text-muted whitespace-nowrap"><?= count($products) ?> menu ditampilkan</span>
  </div>

  <!-- Product Grid -->
  <div class="grid grid-cols-1 md:grid-cols-2 gap-3 px-margin pt-2 pb-16" id="product-list-container">
    <?php foreach ($products as $p): ?>
      <?php
        $isAvail = (int)$p['is_available'] === 1;
        $isConfirmed = ($p['price'] !== null && (int)$p['is_price_confirmed'] === 1);
        $priceText = format_rupiah($p['price'] !== null ? (int)$p['price'] : null, $isConfirmed);
        $imgUrl = $p['image_url'] ? app_url($p['image_url']) : app_url('assets/img/kopi-susu-kama.jpg');
      ?>
      <article class="product-item bg-surface-card rounded-2xl p-3.5 shadow-sm flex flex-col gap-3 transition-all <?= !$isAvail ? 'opacity-65' : '' ?>"
               data-category="<?= e($p['category_slug']) ?>"
               data-stock="<?= $isAvail ? 'true' : 'false' ?>"
               data-bestseller="<?= (int)$p['is_best_seller'] === 1 ? 'true' : 'false' ?>">
        <div class="flex gap-3">
          <div class="relative w-24 h-24 flex-shrink-0 rounded-xl overflow-hidden bg-surface-subtle">
            <img alt="<?= e($p['name']) ?>" class="w-full h-full object-cover <?= !$isAvail ? 'grayscale' : '' ?>" src="<?= e($imgUrl) ?>">
            <?php if (!$isAvail): ?>
              <div class="absolute inset-0 bg-primary/45 flex items-center justify-center p-1">
                <span class="bg-status-closed-bg text-status-closed-text font-caption text-[10px] font-bold px-2 py-0.5 rounded-full text-center">Habis Terjual</span>
              </div>
            <?php elseif ($p['badge_label']): ?>
              <span class="absolute top-1.5 left-1.5 bg-secondary text-on-secondary font-caption text-[10px] font-bold px-1.5 py-0.5 rounded-full shadow-sm">
                <?= e($p['badge_label']) ?>
              </span>
            <?php endif; ?>
          </div>

          <div class="flex flex-col justify-between flex-1 min-w-0">
            <div>
              <div class="flex items-center justify-between gap-1">
                <span class="font-caption text-caption text-secondary font-semibold uppercase tracking-wider"><?= e($p['category_name']) ?></span>
                <?php if ($isAvail): ?>
                  <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-status-open-bg text-status-open-text font-caption text-[11px] font-medium">
                    <span class="h-1.5 w-1.5 rounded-full bg-status-open-text"></span> Tersedia
                  </span>
                <?php else: ?>
                  <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-status-closed-bg text-status-closed-text font-caption text-[11px] font-medium">
                    Habis Hari Ini
                  </span>
                <?php endif; ?>
              </div>
              <h2 class="font-headline-lg text-headline-lg text-primary tracking-tight leading-snug mt-0.5 truncate"><?= e($p['name']) ?></h2>
              <p class="font-body-sm text-body-sm text-text-muted line-clamp-2 mt-1"><?= e($p['description']) ?></p>
            </div>

            <div class="flex items-center justify-between pt-2 gap-2">
              <?php if ($isConfirmed): ?>
                <span class="font-price-md text-price-md text-primary tracking-tight <?= !$isAvail ? 'line-through text-text-muted' : '' ?>"><?= e($priceText) ?></span>
              <?php else: ?>
                <span class="font-caption text-caption font-semibold px-2.5 py-1 rounded-full bg-status-special-bg text-status-pending-text">
                  Konfirmasi di Bar
                </span>
              <?php endif; ?>

              <button type="button" data-id="<?= (int)$p['id'] ?>"
                      class="open-detail-btn flex items-center gap-1 px-3 py-1.5 rounded-xl bg-surface-subtle hover:bg-secondary-fixed text-primary font-body-sm-semibold text-xs transition-colors">
                <span>Detail</span>
                <span class="material-symbols-outlined text-[16px]">tune</span>
              </button>
            </div>
          </div>
        </div>
      </article>
    <?php endforeach; ?>
  </div>

  <!-- Empty State -->
  <div class="hidden flex-col items-center justify-center text-center px-margin py-12 space-y-3" id="empty-state">
    <div class="w-16 h-16 rounded-full bg-surface-subtle flex items-center justify-center text-secondary">
      <span class="material-symbols-outlined text-[32px]">coffee_maker</span>
    </div>
    <div class="space-y-1">
      <h3 class="font-headline-lg text-headline-lg text-primary">Menu tidak ditemukan</h3>
      <p class="font-body-sm text-body-sm text-text-muted max-w-xs">
        Coba kata kunci lain atau reset filter untuk melihat seluruh racikan resmi kedai.
      </p>
    </div>
    <button type="button" id="reset-search-btn" class="px-4 py-2 rounded-xl bg-secondary text-on-secondary font-body-sm-semibold text-body-sm transition-colors">
      Tampilkan Semua Menu
    </button>
  </div>

  <!-- Bottom Sheet Detail Modal -->
  <div id="detail-bottom-sheet" class="fixed inset-0 z-50 bg-primary/40 backdrop-blur-sm transition-opacity duration-300 opacity-0 pointer-events-none flex items-end sm:items-center justify-center">
    <div id="sheet-content" class="w-full max-w-md bg-surface-card rounded-t-3xl sm:rounded-3xl p-5 space-y-4 shadow-xl transform translate-y-full transition-transform duration-300 ease-out">
      <div class="w-12 h-1.5 rounded-full bg-surface-subtle mx-auto sm:hidden"></div>
      <div class="flex items-start justify-between gap-3">
        <div>
          <span id="modal-category" class="inline-flex items-center text-[11px] font-semibold text-secondary uppercase tracking-wider bg-badge-highlight-bg px-2 py-0.5 rounded-full">Kopi-Susu</span>
          <h3 id="modal-title" class="font-headline-xl text-headline-xl text-primary mt-1">Menu</h3>
          <p id="modal-price" class="font-price-md text-price-md text-secondary mt-0.5">Rp 0</p>
        </div>
        <button type="button" id="close-modal-btn" aria-label="Tutup" class="w-9 h-9 rounded-full bg-surface-subtle flex items-center justify-center text-on-surface-variant hover:text-primary">
          <span class="material-symbols-outlined text-[20px]">close</span>
        </button>
      </div>
      <p id="modal-desc" class="font-body-md text-body-md text-on-surface-variant leading-relaxed"></p>
      <div class="bg-surface-canvas rounded-2xl p-3.5 space-y-2.5">
        <h4 class="font-caption text-caption text-text-muted font-bold uppercase tracking-wider">Karakter Rasa (Tasting Notes)</h4>
        <div class="flex items-center justify-between">
          <span class="font-body-sm text-body-sm text-on-surface">Keasaman (Acidity)</span>
          <div class="flex items-center gap-1.5" id="dots-acidity"></div>
        </div>
        <div class="flex items-center justify-between">
          <span class="font-body-sm text-body-sm text-on-surface">Kemanisan (Sweetness)</span>
          <div class="flex items-center gap-1.5" id="dots-sweetness"></div>
        </div>
        <div class="flex items-center justify-between">
          <span class="font-body-sm text-body-sm text-on-surface">Ketebalan (Body)</span>
          <div class="flex items-center gap-1.5" id="dots-body"></div>
        </div>
      </div>
      <div class="p-3 bg-secondary-fixed/50 rounded-xl flex items-start gap-2.5">
        <span class="material-symbols-outlined text-secondary text-[20px] shrink-0 mt-0.5">room_service</span>
        <div class="text-[13px] text-on-secondary-fixed leading-snug">
          <strong class="font-semibold block mb-0.5">Info Barista &amp; Kustomisasi</strong>
          <span id="modal-extra-note"></span>
        </div>
      </div>
      <button type="button" id="modal-done-btn" class="w-full py-3 rounded-xl bg-secondary text-on-secondary font-body-sm-semibold text-body-sm flex items-center justify-center gap-2 hover:bg-accent-terracotta-hover transition-colors">
        <span class="material-symbols-outlined text-[18px]">check</span>
        <span>Mengerti, Saya Pesan di Kasir</span>
      </button>
    </div>
  </div>

  <!-- Floating KAMA AI Dock -->
  <div class="fixed bottom-20 right-4 z-40">
    <a href="<?= e(app_url('chat.php')) ?>" class="flex items-center gap-2 pl-3 pr-4 py-2.5 rounded-full bg-primary text-on-primary shadow-xl hover:bg-primary-dark transition-all active:scale-95">
      <span class="flex items-center justify-center w-7 h-7 rounded-full bg-secondary text-on-secondary">
        <span class="material-symbols-outlined text-[17px]">smart_toy</span>
      </span>
      <div class="flex flex-col text-left">
        <span class="font-caption text-[11px] text-secondary-fixed leading-tight font-medium">Bingung pilih?</span>
        <span class="font-body-sm-semibold text-[13px] leading-tight text-surface-canvas">Tanya KAMA AI</span>
      </div>
    </a>
  </div>
</div>

<script>
(function () {
  const menuMetadata = <?= json_encode($menuMeta, JSON_UNESCAPED_UNICODE) ?>;
  const pills = document.querySelectorAll('.category-pill');
  const items = document.querySelectorAll('.product-item');
  const searchInput = document.getElementById('menu-search-input');
  const clearSearchBtn = document.getElementById('clear-search-btn');
  const emptyState = document.getElementById('empty-state');
  const resetSearchBtn = document.getElementById('reset-search-btn');
  const toggleStockBtn = document.getElementById('toggle-stock');
  const toggleBestSellerBtn = document.getElementById('toggle-bestseller');
  const visibleCountLabel = document.getElementById('visible-count-label');

  let currentCategory = <?= json_encode($initialCat) ?>;
  let onlyStock = false;
  let onlyBestSeller = false;

  function applyFilters() {
    const searchTerm = (searchInput.value || '').toLowerCase().trim();
    let visibleCount = 0;

    items.forEach(item => {
      const itemCategory = item.getAttribute('data-category');
      const itemStock = item.getAttribute('data-stock') === 'true';
      const itemBestSeller = item.getAttribute('data-bestseller') === 'true';
      const title = (item.querySelector('h2')?.textContent || '').toLowerCase();
      const desc = (item.querySelector('p')?.textContent || '').toLowerCase();

      const matchCat = (currentCategory === 'all') || (itemCategory === currentCategory);
      const matchSearch = (!searchTerm) || title.includes(searchTerm) || desc.includes(searchTerm);
      const matchStock = (!onlyStock) || itemStock;
      const matchBest = (!onlyBestSeller) || itemBestSeller;

      if (matchCat && matchSearch && matchStock && matchBest) {
        item.style.display = 'flex';
        visibleCount++;
      } else {
        item.style.display = 'none';
      }
    });

    visibleCountLabel.textContent = `${visibleCount} menu ditampilkan`;
    emptyState.classList.toggle('hidden', visibleCount > 0);
    emptyState.classList.toggle('flex', visibleCount === 0);
    clearSearchBtn.classList.toggle('hidden', searchTerm.length === 0);
  }

  pills.forEach(pill => {
    pill.addEventListener('click', () => {
      pills.forEach(p => {
        p.classList.remove('active', 'bg-secondary', 'text-on-secondary', 'shadow-sm');
        p.classList.add('bg-surface-subtle', 'text-on-surface');
      });
      pill.classList.remove('bg-surface-subtle', 'text-on-surface');
      pill.classList.add('active', 'bg-secondary', 'text-on-secondary', 'shadow-sm');
      currentCategory = pill.getAttribute('data-category');
      applyFilters();
    });
  });

  toggleStockBtn.addEventListener('click', () => {
    onlyStock = !onlyStock;
    toggleStockBtn.classList.toggle('bg-secondary', onlyStock);
    toggleStockBtn.classList.toggle('text-on-secondary', onlyStock);
    toggleStockBtn.classList.toggle('bg-surface-card', !onlyStock);
    applyFilters();
  });

  toggleBestSellerBtn.addEventListener('click', () => {
    onlyBestSeller = !onlyBestSeller;
    toggleBestSellerBtn.classList.toggle('bg-secondary', onlyBestSeller);
    toggleBestSellerBtn.classList.toggle('text-on-secondary', onlyBestSeller);
    toggleBestSellerBtn.classList.toggle('bg-surface-card', !onlyBestSeller);
    applyFilters();
  });

  searchInput.addEventListener('input', applyFilters);
  clearSearchBtn.addEventListener('click', () => {
    searchInput.value = '';
    applyFilters();
    searchInput.focus();
  });

  resetSearchBtn.addEventListener('click', () => {
    searchInput.value = '';
    currentCategory = 'all';
    onlyStock = false;
    onlyBestSeller = false;
    toggleStockBtn.classList.remove('bg-secondary', 'text-on-secondary');
    toggleStockBtn.classList.add('bg-surface-card');
    toggleBestSellerBtn.classList.remove('bg-secondary', 'text-on-secondary');
    toggleBestSellerBtn.classList.add('bg-surface-card');
    pills.forEach((p, idx) => {
      p.classList.toggle('active', idx === 0);
      p.classList.toggle('bg-secondary', idx === 0);
      p.classList.toggle('text-on-secondary', idx === 0);
      p.classList.toggle('bg-surface-subtle', idx !== 0);
      p.classList.toggle('text-on-surface', idx !== 0);
    });
    applyFilters();
  });

  const bottomSheet = document.getElementById('detail-bottom-sheet');
  const sheetContent = document.getElementById('sheet-content');

  function renderDots(containerId, score) {
    const container = document.getElementById(containerId);
    container.innerHTML = '';
    for (let i = 1; i <= 5; i++) {
      const dot = document.createElement('span');
      dot.className = `w-2.5 h-2.5 rounded-full ${i <= score ? 'bg-secondary' : 'bg-surface-subtle'}`;
      container.appendChild(dot);
    }
  }

  function openModal(id) {
    const data = menuMetadata[id];
    if (!data) return;
    document.getElementById('modal-category').textContent = data.category;
    document.getElementById('modal-title').textContent = data.title;
    document.getElementById('modal-price').textContent = data.price;
    document.getElementById('modal-desc').textContent = data.desc;
    document.getElementById('modal-extra-note').textContent = data.extra_note;
    renderDots('dots-acidity', data.acidity);
    renderDots('dots-sweetness', data.sweetness);
    renderDots('dots-body', data.body);

    bottomSheet.classList.remove('pointer-events-none', 'opacity-0');
    bottomSheet.classList.add('opacity-100');
    sheetContent.classList.remove('translate-y-full');
    sheetContent.classList.add('translate-y-0');
  }

  function closeModal() {
    sheetContent.classList.add('translate-y-full');
    sheetContent.classList.remove('translate-y-0');
    bottomSheet.classList.add('opacity-0');
    setTimeout(() => bottomSheet.classList.add('pointer-events-none'), 250);
  }

  document.querySelectorAll('.open-detail-btn').forEach(btn => {
    btn.addEventListener('click', () => openModal(btn.getAttribute('data-id')));
  });
  document.getElementById('close-modal-btn').addEventListener('click', closeModal);
  document.getElementById('modal-done-btn').addEventListener('click', closeModal);
  bottomSheet.addEventListener('click', (e) => { if (e.target === bottomSheet) closeModal(); });

  applyFilters();
  <?php if ($openDetailId > 0): ?>
  openModal('<?= $openDetailId ?>');
  <?php endif; ?>
})();
</script>
<?php include __DIR__ . '/includes/footer.php'; ?>
