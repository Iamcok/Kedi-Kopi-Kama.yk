/**
 * Script Interaksi Global kama.yk (Toast, Sidebar Mobile, Offline EC-06, QR Renderer)
 */
(function () {
  window.showToast = function (message, isSuccess = true) {
    const toast = document.getElementById('global-toast');
    const msgEl = document.getElementById('global-toast-msg');
    const iconEl = document.getElementById('global-toast-icon');
    if (!toast || !msgEl) return;

    msgEl.textContent = message;
    if (iconEl) {
      iconEl.textContent = isSuccess ? 'check_circle' : 'info';
      iconEl.className = 'material-symbols-outlined text-[20px] ' + (isSuccess ? 'text-[#4ADE80]' : 'text-secondary-container');
    }
    toast.classList.remove('hidden', 'translate-y-24', 'opacity-0');
    toast.classList.add('flex', 'translate-y-0', 'opacity-100');

    clearTimeout(window._kamaToastTimer);
    window._kamaToastTimer = setTimeout(() => {
      toast.classList.add('opacity-0', 'translate-y-24');
      setTimeout(() => {
        toast.classList.add('hidden');
      }, 250);
    }, 3200);
  };

  window.toggleAdminSidebar = function (forceClose = false) {
    const sidebar = document.getElementById('admin-sidebar');
    const backdrop = document.getElementById('admin-sidebar-backdrop');
    if (!sidebar) return;
    if (forceClose) {
      sidebar.classList.add('-translate-x-full');
      if (backdrop) backdrop.classList.add('hidden');
      return;
    }
    const isClosed = sidebar.classList.contains('-translate-x-full');
    if (isClosed) {
      sidebar.classList.remove('-translate-x-full');
      if (backdrop) backdrop.classList.remove('hidden');
    } else {
      sidebar.classList.add('-translate-x-full');
      if (backdrop) backdrop.classList.add('hidden');
    }
  };

  window.copyText = function (text, label = 'Teks') {
    if (!navigator.clipboard) {
      window.showToast(label + ' siap digunakan.');
      return;
    }
    navigator.clipboard.writeText(text).then(() => {
      window.showToast(label + ' berhasil disalin ke clipboard.');
    }).catch(() => {
      window.showToast('Gagal menyalin otomatis. Silakan salin manual.', false);
    });
  };

  /**
   * Render QR Code SVG nyata menggunakan library lokal qrcode.min.js
   */
  window.renderQrSvg = function (containerEl, targetUrl, sizePx = 176) {
    if (!containerEl || typeof window.qrcode !== 'function') return;
    const qr = window.qrcode(0, 'H');
    qr.addData(targetUrl);
    qr.make();
    const count = qr.getModuleCount();
    const cell = sizePx / (count + 4);
    let rects = '';
    for (let r = 0; r < count; r++) {
      for (let c = 0; c < count; c++) {
        if (qr.isDark(r, c)) {
          const x = ((c + 2) * cell).toFixed(2);
          const y = ((r + 2) * cell).toFixed(2);
          const w = (cell + 0.15).toFixed(2);
          rects += `<rect x="${x}" y="${y}" width="${w}" height="${w}" fill="#200f03"/>`;
        }
      }
    }
    const cx = sizePx / 2;
    const badgeR = Math.round(sizePx * 0.105);
    const svg = `<svg xmlns="http://www.w3.org/2000/svg" width="${sizePx}" height="${sizePx}" viewBox="0 0 ${sizePx} ${sizePx}" class="mx-auto">
      <rect width="${sizePx}" height="${sizePx}" rx="10" fill="#FFFFFF"/>
      ${rects}
      <circle cx="${cx}" cy="${cx}" r="${badgeR + 3}" fill="#FFFFFF" stroke="#382314" stroke-width="2"/>
      <circle cx="${cx}" cy="${cx}" r="${badgeR}" fill="#9D431B"/>
      <text x="${cx}" y="${cx + 4}" text-anchor="middle" fill="#FFFFFF" font-family="Plus Jakarta Sans, sans-serif" font-size="${Math.round(badgeR * 0.72)}" font-weight="800">k</text>
    </svg>`;
    containerEl.innerHTML = svg;
  };

  // Deteksi status koneksi offline/online untuk halaman publik (EC-06)
  document.addEventListener('DOMContentLoaded', () => {
    const offlineBanner = document.getElementById('ec06-offline-banner');
    const onlineBanner = document.getElementById('ec06-reconnected-banner');
    if (offlineBanner) {
      const updateNetUI = (wasOffline) => {
        if (!navigator.onLine) {
          offlineBanner.classList.remove('hidden');
          if (onlineBanner) onlineBanner.classList.add('hidden');
        } else {
          offlineBanner.classList.add('hidden');
          if (wasOffline && onlineBanner) {
            onlineBanner.classList.remove('hidden');
            setTimeout(() => onlineBanner.classList.add('hidden'), 6000);
          }
        }
      };
      window.addEventListener('offline', () => updateNetUI(false));
      window.addEventListener('online', () => updateNetUI(true));
      updateNetUI(false);
    }
  });
})();
