<?php
/**
 * Sidebar Navigasi Portal Pengelola (Deep Espresso #382314)
 */
$activeNav = $activeNav ?? 'dashboard';
$pendingCount = $pendingCount ?? 0;
$authUser = $authUser ?? current_user();

$navItems = [
    ['key' => 'dashboard',       'label' => 'Overview / Master Hub', 'icon' => 'dashboard',       'url' => 'modules/dashboard/index.php'],
    ['key' => 'menu',            'label' => 'Kelola Menu & Harga',   'icon' => 'restaurant_menu', 'url' => 'modules/menu/index.php'],
    ['key' => 'schedule',        'label' => 'Jam Operasional',       'icon' => 'schedule',        'url' => 'modules/schedule/index.php'],
    ['key' => 'content_studio',  'label' => 'AI Content Studio',     'icon' => 'auto_awesome',    'url' => 'modules/content_studio/index.php'],
    ['key' => 'content_planner', 'label' => 'Content Planner',       'icon' => 'calendar_month',  'url' => 'modules/content_planner/index.php'],
    ['key' => 'approval',        'label' => 'Persetujuan Owner',     'icon' => 'rule',            'url' => 'modules/approval/index.php', 'badge' => $pendingCount],
    ['key' => 'knowledge_base',  'label' => 'Knowledge Base AI',     'icon' => 'menu_book',       'url' => 'modules/knowledge_base/index.php'],
    ['key' => 'qr_code',         'label' => 'Generator QR Meja',     'icon' => 'qr_code_2',       'url' => 'modules/qr_code/index.php'],
    ['key' => 'settings',        'label' => 'Pengaturan Kedai',      'icon' => 'settings',        'url' => 'modules/settings/index.php'],
];
?>
<div id="admin-sidebar-backdrop" onclick="toggleAdminSidebar(true)" class="fixed inset-0 bg-primary/50 z-40 hidden lg:hidden"></div>
<aside id="admin-sidebar" class="fixed left-0 top-0 h-full w-[260px] bg-[#382314] z-50 flex flex-col justify-between shadow-[2px_0_16px_rgba(35,21,10,0.18)] transform -translate-x-full lg:translate-x-0 transition-transform duration-200">
  <div class="flex flex-col overflow-y-auto admin-scroll">
    <div class="px-5 pt-6 pb-4 border-b border-white/10">
      <div class="flex items-baseline justify-between gap-1.5">
        <div class="flex items-baseline gap-1.5">
          <span class="text-2xl font-extrabold text-[#FFF9F6] tracking-tight">kama.yk</span>
          <span class="text-[10px] uppercase font-bold text-[#E3BFA9] tracking-wider px-1.5 py-0.5 rounded bg-white/10">Portal</span>
        </div>
        <button type="button" onclick="toggleAdminSidebar(true)" class="lg:hidden text-[#E3BFA9] hover:text-white">
          <span class="material-symbols-outlined text-[20px]">close</span>
        </button>
      </div>
      <div class="text-[11px] font-medium text-[#E3BFA9]/80 uppercase tracking-widest mt-1">
        Tegalpanggung, Danurejan
      </div>
      <div class="mt-3.5 inline-flex items-center gap-2 px-2.5 py-1 rounded-full bg-white/10 border border-white/15">
        <span class="w-2 h-2 rounded-full bg-[#4ADE80] animate-pulse"></span>
        <span class="text-[11px] text-[#FFF9F6] font-medium truncate"><?= e($authUser['name'] ?? 'Pengelola') ?> • <?= e(strtoupper($authUser['role'] ?? 'admin')) ?></span>
      </div>
    </div>

    <nav class="px-3 space-y-1 mt-4 pb-4">
      <?php foreach ($navItems as $item): ?>
        <?php $isActive = ($activeNav === $item['key']); ?>
        <a <?= $isActive ? 'aria-current="page"' : '' ?>
           href="<?= e(app_url($item['url'])) ?>"
           class="flex items-center justify-between px-3 py-2.5 rounded-xl text-[13px] transition-all <?= $isActive ? 'bg-[#8E3D23] text-white font-semibold shadow-[0_2px_8px_rgba(142,61,35,0.4)]' : 'text-[#E3BFA9] hover:bg-white/10 hover:text-white font-medium' ?>">
          <div class="flex items-center gap-3 min-w-0">
            <span class="material-symbols-outlined text-[19px] shrink-0"><?= e($item['icon']) ?></span>
            <span class="truncate"><?= e($item['label']) ?></span>
          </div>
          <?php if (!empty($item['badge']) && (int)$item['badge'] > 0): ?>
            <span class="px-2 py-0.5 rounded-full bg-[#FE8C5E] text-[#23150A] font-bold text-[11px] shrink-0"><?= (int)$item['badge'] ?></span>
          <?php elseif ($isActive): ?>
            <span class="w-1.5 h-1.5 rounded-full bg-[#FFF9F6] shrink-0"></span>
          <?php endif; ?>
        </a>
      <?php endforeach; ?>
    </nav>
  </div>

  <div class="p-4 border-t border-white/10">
    <div class="p-3 rounded-xl bg-black/30 border border-white/10 mb-3">
      <div class="flex items-center gap-2 text-[#E3BFA9]">
        <span class="material-symbols-outlined text-[16px] text-[#4ADE80]">verified</span>
        <span class="text-xs font-semibold text-white">Data Tervalidasi</span>
      </div>
      <div class="text-[11px] font-mono text-[#E3BFA9]/80 mt-1">
        <?= e(date('H:i')) ?> WIB • Tegalpanggung
      </div>
    </div>
    <form method="post" action="<?= e(app_url('logout.php')) ?>">
      <?= csrf_field() ?>
      <button type="submit" class="w-full flex items-center justify-center gap-2 py-2.5 px-3 rounded-xl bg-white/10 text-white hover:bg-white/20 transition-all text-xs font-semibold cursor-pointer">
        <span class="material-symbols-outlined text-[16px]">logout</span>
        <span>Keluar Portal</span>
      </button>
    </form>
  </div>
</aside>
