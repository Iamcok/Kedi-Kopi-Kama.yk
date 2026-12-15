<?php
/**
 * Footer Reusable untuk Publik (Bottom Navigation Bar) dan Backoffice / Auth
 */
$layoutMode = $layoutMode ?? 'public';
$publicTab = $publicTab ?? 'hub';
?>
<?php if ($layoutMode === 'public'): ?>
</main>
<nav class="fixed bottom-0 w-full z-50 pb-safe bg-surface-canvas/90 backdrop-blur-xl shadow-[0_-2px_12px_rgba(56,35,20,0.05)]">
  <div class="flex items-center justify-around h-16 px-space-sm max-w-md mx-auto">
    <a <?= $publicTab === 'hub' ? 'aria-current="page"' : '' ?> href="<?= e(app_url('index.php')) ?>"
       class="flex flex-col items-center justify-center flex-1 h-full gap-0.5 transition-colors <?= $publicTab === 'hub' ? 'text-secondary font-body-sm-semibold' : 'text-on-surface-variant font-body-sm text-body-sm hover:text-secondary' ?>">
      <span class="material-symbols-outlined text-[22px]">coffee</span>
      <span class="font-caption text-caption">Kedai</span>
    </a>
    <a <?= $publicTab === 'menu' ? 'aria-current="page"' : '' ?> href="<?= e(app_url('menu.php')) ?>"
       class="flex flex-col items-center justify-center flex-1 h-full gap-0.5 transition-colors <?= $publicTab === 'menu' ? 'text-secondary font-body-sm-semibold' : 'text-on-surface-variant font-body-sm text-body-sm hover:text-secondary' ?>">
      <span class="material-symbols-outlined text-[22px]">menu_book</span>
      <span class="font-caption text-caption">Menu</span>
    </a>
    <a <?= $publicTab === 'chat' ? 'aria-current="page"' : '' ?> href="<?= e(app_url('chat.php')) ?>"
       class="flex flex-col items-center justify-center flex-1 h-full gap-0.5 transition-colors <?= $publicTab === 'chat' ? 'text-secondary font-body-sm-semibold' : 'text-on-surface-variant font-body-sm text-body-sm hover:text-secondary' ?>">
      <span class="material-symbols-outlined text-[22px]">auto_awesome</span>
      <span class="font-caption text-caption">KAMA AI</span>
    </a>
  </div>
</nav>
<?php elseif ($layoutMode === 'auth'): ?>
</main>
<footer class="w-full bg-surface/80 backdrop-blur-xl shadow-[0_1px_8px_rgba(56,35,20,0.04)] py-space-md px-margin md:px-margin-desktop">
  <div class="max-w-7xl mx-auto flex flex-col sm:flex-row items-center justify-between gap-space-sm font-caption text-caption text-text-muted">
    <div class="flex items-center gap-space-sm">
      <span>&copy; <?= date('Y') ?> Kedai Kopi kama.yk</span>
      <span>•</span>
      <span>Sistem Autentikasi Internal</span>
    </div>
    <div class="flex items-center gap-space-md">
      <span class="flex items-center gap-1"><span class="w-2 h-2 rounded-full bg-status-open-text"></span><span>Operasional Normal</span></span>
      <span class="font-price-sm text-price-sm text-text-muted">TPS-YK-02</span>
    </div>
  </div>
</footer>
<?php else: ?>
  </main>
  <footer class="px-6 py-4 text-xs text-text-muted border-t border-border-sand bg-white/70 flex flex-col sm:flex-row items-center justify-between gap-2 no-print">
    <span>AI E-Service Terpadu Kedai Kopi <strong>kama.yk</strong> • Tegalpanggung, Danurejan, Yogyakarta</span>
    <span class="font-mono">Single Source of Truth • FR-10 Active</span>
  </footer>
</div>
<?php endif; ?>

<!-- Toast Global -->
<div id="global-toast" class="fixed bottom-20 lg:bottom-8 left-1/2 -translate-x-1/2 z-50 hidden items-center gap-2.5 px-4 py-2.5 rounded-xl bg-primary text-white shadow-xl border border-white/10 transition-all duration-300 opacity-0 translate-y-24 no-print">
  <span id="global-toast-icon" class="material-symbols-outlined text-[#4ADE80] text-[20px]">check_circle</span>
  <span id="global-toast-msg" class="text-xs font-medium">Berhasil diperbarui.</span>
</div>

<script src="<?= e(app_url('assets/js/app.js')) ?>"></script>
</body>
</html>
