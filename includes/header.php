<?php
/**
 * Header Reusable untuk Klaster Publik (Mobile-First) dan Backoffice Pengelola (Desktop/Tablet)
 * Variabel yang dapat diset sebelum include:
 * - $pageTitle (string)
 * - $layoutMode ('public' | 'admin' | 'auth')
 * - $breadcrumbTitle (string)
 * - $storeSettings (array)
 * - $opStatus (array)
 * - $pendingCount (int)
 * - $authUser (array)
 */
require_once __DIR__ . '/auth.php';

$layoutMode = $layoutMode ?? 'public';
$pageTitle = $pageTitle ?? 'kama.yk • AI E-Service Terpadu';
$storeSettings = $storeSettings ?? get_store_settings(db());
$flash = get_flash();
?>
<!DOCTYPE html>
<html class="<?= $layoutMode === 'auth' ? 'h-full' : '' ?>" lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
  <title><?= e($pageTitle) ?></title>
  <link rel="stylesheet" href="<?= e(app_url('assets/css/jakarta-jetbrains.css')) ?>">
  <link rel="stylesheet" href="<?= e(app_url('assets/css/material-symbols.css')) ?>">
  <link rel="stylesheet" href="<?= e(app_url('assets/css/app.css')) ?>">
  <script src="<?= e(app_url('assets/js/tailwind.min.js')) ?>"></script>
  <script src="<?= e(app_url('assets/js/tailwind-config.js')) ?>"></script>
</head>
<?php if ($layoutMode === 'public'): ?>
<?php
  $opStatus = $opStatus ?? get_today_operational_status(db(), $storeSettings);
  $isOpen = $opStatus['state'] === 'open';
  $dotClass = $isOpen ? 'bg-status-open-text' : ($opStatus['state'] === 'special' ? 'bg-status-pending-accent' : 'bg-status-closed-text');
?>
<body class="bg-surface-canvas font-body-md text-body-md text-on-surface flex flex-col min-h-screen selection:bg-secondary-fixed selection:text-on-secondary-fixed">
<header class="fixed top-0 w-full z-50 bg-surface-canvas/90 backdrop-blur-xl pt-safe shadow-[0_1px_8px_rgba(56,35,20,0.04)]">
  <div class="h-16 px-margin max-w-5xl mx-auto flex items-center justify-between gap-space-sm">
    <a href="<?= e(app_url('index.php')) ?>" class="flex items-center gap-space-sm min-w-0">
      <img alt="kama.yk Brand Logo" class="h-8 w-8 rounded-lg object-contain flex-shrink-0 bg-primary-container p-1" src="<?= e(app_url('assets/img/logo-kama.png')) ?>">
      <div class="flex flex-col min-w-0">
        <div class="flex items-center gap-space-xs">
          <span class="font-headline-lg text-headline-lg tracking-tight text-primary leading-none truncate">kama.yk</span>
          <span class="relative flex h-2 w-2 ml-1">
            <?php if ($isOpen): ?>
            <span class="animate-ping absolute inline-flex h-full w-full rounded-full <?= e($dotClass) ?> opacity-75"></span>
            <?php endif; ?>
            <span class="relative inline-flex rounded-full h-2 w-2 <?= e($dotClass) ?>"></span>
          </span>
        </div>
        <span class="font-caption text-caption text-text-muted leading-tight truncate">Tegalpanggung • Public Hub</span>
      </div>
    </a>
    <div class="flex items-center gap-space-xs flex-shrink-0">
      <a aria-label="Instagram <?= e($storeSettings['instagram_handle']) ?>" class="w-10 h-10 flex items-center justify-center rounded-full text-on-surface-variant hover:text-secondary hover:bg-surface-subtle transition-colors" href="<?= e($storeSettings['instagram_url']) ?>" rel="noreferrer" target="_blank">
        <span class="material-symbols-outlined text-[20px]">photo_camera</span>
      </a>
      <a class="flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-primary-container text-on-primary font-body-sm-semibold text-body-sm-semibold shadow-[0_2px_8px_rgba(56,35,20,0.08)] hover:bg-primary-dark transition-all" href="<?= e(app_url('chat.php')) ?>">
        <span class="material-symbols-outlined text-secondary-container text-[18px]">smart_toy</span>
        <span class="hidden sm:inline">AI Helper</span>
      </a>
      <a title="Portal Pengelola" href="<?= e(app_url(is_logged_in() ? 'modules/dashboard/index.php' : 'login.php')) ?>" class="w-8 h-8 rounded-full bg-primary flex items-center justify-center ml-0.5 text-on-primary hover:bg-primary-light transition-colors">
        <span class="material-symbols-outlined text-[18px]">person</span>
      </a>
    </div>
  </div>
</header>
<main class="flex flex-col relative w-full pt-16 pb-24 bg-surface-canvas min-h-screen">
<?php if ($flash): ?>
  <div class="max-w-5xl w-full mx-auto px-margin pt-3">
    <div class="p-3 rounded-xl text-sm font-medium <?= $flash['type'] === 'error' ? 'bg-status-closed-bg text-status-closed-text border border-status-closed-border' : 'bg-status-open-bg text-status-open-text border border-status-open-border' ?>">
      <?= e($flash['message']) ?>
    </div>
  </div>
<?php endif; ?>

<?php elseif ($layoutMode === 'auth'): ?>
<body class="min-h-full bg-surface-canvas font-body-md text-on-surface antialiased flex flex-col justify-between selection:bg-secondary-fixed selection:text-on-secondary-fixed">
<header class="w-full bg-surface/80 backdrop-blur-xl shadow-[0_1px_8px_rgba(56,35,20,0.04)] py-space-md px-margin md:px-margin-desktop">
  <div class="max-w-7xl mx-auto flex flex-col md:flex-row items-center justify-between gap-space-sm">
    <a href="<?= e(app_url('index.php')) ?>" class="flex items-center gap-space-sm">
      <div class="w-8 h-8 rounded-lg bg-primary flex items-center justify-center text-surface shadow-[0_2px_8px_rgba(56,35,20,0.12)]">
        <span class="material-symbols-outlined text-[20px]">local_cafe</span>
      </div>
      <div>
        <span class="font-headline-lg text-headline-lg tracking-tight text-primary">kama<span class="text-secondary">.yk</span></span>
        <span class="hidden sm:inline-block ml-space-sm font-caption text-caption text-text-muted">Tegalpanggung • Danurejan</span>
      </div>
    </a>
    <div class="flex flex-wrap items-center justify-center gap-space-xs sm:gap-space-sm">
      <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-status-open-bg text-status-open-text font-caption text-caption">
        <span class="w-1.5 h-1.5 rounded-full bg-status-open-text animate-pulse"></span>
        <span>Encrypted Session</span>
      </div>
      <a href="<?= e(app_url('index.php')) ?>" class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-surface-container-high text-on-surface-variant hover:text-secondary font-caption text-caption transition-colors">
        <span class="material-symbols-outlined text-[14px]">storefront</span>
        <span>Kembali ke Public Hub</span>
      </a>
    </div>
  </div>
</header>
<main class="flex-1 w-full max-w-7xl mx-auto px-margin md:px-margin-desktop py-space-xl flex items-center justify-center">

<?php else: ?>
<?php
  $authUser = $authUser ?? require_auth();
  $pendingCount = $pendingCount ?? get_pending_approval_count(db());
  $breadcrumbTitle = $breadcrumbTitle ?? 'Master Hub & Operational Dashboard';
?>
<body class="bg-surface font-sans text-on-surface antialiased min-h-screen">
<?php include __DIR__ . '/sidebar.php'; ?>
<div class="lg:pl-[260px] min-h-screen flex flex-col">
  <header class="h-16 bg-white border-b border-border-sand sticky top-0 z-40 px-4 sm:px-6 flex items-center justify-between shadow-sm">
    <div class="flex items-center gap-3 text-sm min-w-0">
      <button type="button" onclick="toggleAdminSidebar()" class="lg:hidden w-9 h-9 rounded-xl border border-border-sand flex items-center justify-center text-primary hover:bg-surface-canvas" aria-label="Buka Menu Navigasi">
        <span class="material-symbols-outlined text-[20px]">menu</span>
      </button>
      <div class="flex items-center gap-2 min-w-0 truncate">
        <span class="text-text-muted hidden sm:inline">Portal Pengelola</span>
        <span class="text-border-sand hidden sm:inline">/</span>
        <span class="font-bold text-primary truncate"><?= e($breadcrumbTitle) ?></span>
      </div>
    </div>
    <div class="flex items-center gap-3">
      <a class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-surface-canvas text-secondary hover:bg-surface-subtle font-semibold text-xs border border-border-sand transition-colors" href="<?= e(app_url('index.php')) ?>" target="_blank">
        <span class="hidden sm:inline">Lihat Public Hub</span>
        <span class="sm:hidden">Public</span>
        <span class="material-symbols-outlined text-[15px]">open_in_new</span>
      </a>
      <a href="<?= e(app_url('modules/approval/index.php')) ?>" class="relative w-9 h-9 rounded-xl flex items-center justify-center bg-surface-canvas text-on-surface hover:bg-surface-subtle border border-border-sand transition-colors" title="Antrean Persetujuan Owner">
        <span class="material-symbols-outlined text-[20px]">notifications</span>
        <?php if ($pendingCount > 0): ?>
        <span class="absolute -top-1 -right-1 w-4 h-4 rounded-full bg-secondary text-white font-mono text-[10px] font-bold flex items-center justify-center"><?= (int)$pendingCount ?></span>
        <?php endif; ?>
      </a>
      <div class="flex items-center gap-2.5 pl-2 border-l border-border-sand">
        <div class="w-8 h-8 rounded-full bg-[#382314] text-[#E3BFA9] flex items-center justify-center font-bold text-xs">
          <?= e($authUser['avatar_initials']) ?>
        </div>
        <div class="hidden sm:flex flex-col text-left">
          <span class="text-xs font-bold text-primary leading-tight"><?= e($authUser['name']) ?></span>
          <span class="text-[10px] font-medium text-text-muted"><?= e($authUser['job_title']) ?> (<?= e(strtoupper($authUser['role'])) ?>)</span>
        </div>
      </div>
    </div>
  </header>
  <main class="flex-1 p-4 sm:p-6 md:p-8 max-w-[1440px] w-full mx-auto space-y-6">
    <?php if ($flash): ?>
      <div class="p-3.5 rounded-xl text-xs sm:text-sm font-medium flex items-center gap-2 <?= $flash['type'] === 'error' ? 'bg-status-closed-bg text-status-closed-text border border-status-closed-border' : 'bg-status-open-bg text-status-open-text border border-status-open-border' ?>">
        <span class="material-symbols-outlined text-[18px]"><?= $flash['type'] === 'error' ? 'error' : 'check_circle' ?></span>
        <span><?= e($flash['message']) ?></span>
      </div>
    <?php endif; ?>
<?php endif; ?>
