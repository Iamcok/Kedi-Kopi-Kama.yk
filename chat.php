<?php
/**
 * C-03: KAMA AI Conversational Assistant (PRD F-07)
 * Terhubung ke Knowledge Base & Database Resmi Tervalidasi.
 */
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/backend/ai_service.php';

$pdo = db();
$storeSettings = get_store_settings($pdo);
$opStatus = get_today_operational_status($pdo, $storeSettings);

$sessionId = session_id() ?: ('guest-' . substr(md5($_SERVER['REMOTE_ADDR'] ?? 'local'), 0, 12));

// Fallback non-JS POST submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['question'])) {
    require_csrf();
    $q = trim((string)$_POST['question']);
    if ($q !== '') {
        kama_ai_answer($pdo, $q, $sessionId, true);
    }
    redirect_to('chat.php');
}

$stmtHist = $pdo->prepare('SELECT * FROM chat_history WHERE session_id = :sid ORDER BY id ASC LIMIT 30');
$stmtHist->execute([':sid' => $sessionId]);
$chatRows = $stmtHist->fetchAll();

$layoutMode = 'public';
$publicTab = 'chat';
$pageTitle = 'KAMA AI Assistant • kama.yk';
include __DIR__ . '/includes/header.php';
?>
<div class="flex flex-col w-full max-w-2xl mx-auto relative">

  <!-- Context Header -->
  <div class="px-margin pt-3 pb-space-md">
    <div class="bg-surface-card rounded-xl shadow-[0_2px_8px_rgba(56,35,20,0.06)] p-space-md flex flex-col gap-space-sm">
      <div class="flex items-center justify-between gap-space-sm">
        <div class="flex items-center gap-space-sm">
          <div class="w-10 h-10 rounded-xl bg-primary-container flex items-center justify-center flex-shrink-0 shadow-sm">
            <span class="material-symbols-outlined text-secondary-container text-[24px]">smart_toy</span>
          </div>
          <div class="flex flex-col min-w-0">
            <div class="flex items-center gap-1.5">
              <span class="font-headline-lg text-headline-lg text-primary tracking-tight">KAMA AI</span>
              <span class="font-caption text-caption text-text-muted">— Asisten Kedai</span>
            </div>
            <div class="flex items-center gap-1.5 mt-0.5">
              <span class="relative flex h-2 w-2">
                <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-status-open-text opacity-75"></span>
                <span class="relative inline-flex rounded-full h-2 w-2 bg-status-open-text"></span>
              </span>
              <span class="font-caption text-caption text-status-open-text font-semibold">Online • Terhubung Knowledge Base Resmi</span>
            </div>
          </div>
        </div>
        <div class="w-8 h-8 rounded-full bg-surface-subtle flex items-center justify-center shrink-0" title="Guardrails Aktif">
          <span class="material-symbols-outlined text-on-surface-variant text-[18px]">verified_user</span>
        </div>
      </div>
      <div class="flex items-start gap-2 bg-badge-highlight-bg rounded-lg p-2.5">
        <span class="material-symbols-outlined text-secondary text-[16px] mt-0.5 shrink-0">info</span>
        <p class="font-caption text-caption text-on-surface-variant leading-relaxed">
          Menjawab hanya berdasarkan data operasional, menu, harga, promo, dan ketentuan terverifikasi kama.yk Tegalpanggung.
        </p>
      </div>
    </div>
  </div>

  <!-- Chat Stream -->
  <div id="chat-stream" class="flex flex-col px-margin gap-space-md pb-4">
    <!-- Welcome Bubble -->
    <div class="flex items-start gap-2.5 max-w-[92%] self-start">
      <div class="w-7 h-7 rounded-full bg-primary-container flex items-center justify-center shrink-0 mt-1 shadow-sm">
        <span class="material-symbols-outlined text-secondary-container text-[15px]">auto_awesome</span>
      </div>
      <div class="flex flex-col gap-1 min-w-0">
        <div class="bg-surface-card rounded-2xl rounded-tl-sm p-4 shadow-[0_2px_8px_rgba(56,35,20,0.05)]">
          <p class="font-body-md text-body-md text-on-surface leading-relaxed">
            Halo kak! Selamat datang di <strong>kama.yk Tegalpanggung</strong> ☕. Status kedai saat ini: <strong><?= e($opStatus['badge_text']) ?></strong>. Ada yang bisa kubantu seputar menu, harga, promo, fasilitas colokan/Wi-Fi, atau rute ke kedai?
          </p>
        </div>
        <div class="flex items-center gap-1.5 px-2">
          <span class="font-caption text-caption text-text-muted">Live Database •</span>
          <span class="font-caption text-caption text-text-muted flex items-center gap-1">
            <span class="material-symbols-outlined text-[13px] text-status-open-text">verified</span>
            Sumber: Knowledge Base Kedai
          </span>
        </div>
      </div>
    </div>

    <!-- Quick Prompt Pills -->
    <div class="flex flex-col gap-1.5 py-1">
      <span class="font-caption text-caption text-text-muted uppercase tracking-wider font-semibold px-1">Pertanyaan Cepat:</span>
      <div class="flex gap-2 overflow-x-auto pb-1.5 no-scrollbar">
        <?php
        $quickPrompts = [
            'Ada colokan & Wi-Fi kencang?',
            'Menu best seller apa?',
            'Ada promo hari ini?',
            'Harga Soklat Danurejan berapa?',
            'Jam operasional hari ini?',
            'Rute dari Stasiun Lempuyangan',
        ];
        foreach ($quickPrompts as $qp): ?>
          <button type="button" onclick="sendQuickPrompt(<?= htmlspecialchars(json_encode($qp), ENT_QUOTES, 'UTF-8') ?>)"
                  class="flex-shrink-0 px-3.5 py-2 rounded-full bg-surface-card hover:bg-surface-subtle shadow-[0_1px_4px_rgba(56,35,20,0.06)] active:scale-95 transition-all text-xs font-semibold text-primary">
            <?= e($qp) ?>
          </button>
        <?php endforeach; ?>
      </div>
    </div>

    <!-- Persisted Chat History -->
    <?php foreach ($chatRows as $row): ?>
      <div class="flex flex-col items-end gap-1 max-w-[88%] self-end">
        <div class="bg-secondary text-on-secondary rounded-2xl rounded-br-sm p-3.5 shadow-[0_2px_8px_rgba(157,67,27,0.18)]">
          <p class="font-body-sm text-body-sm text-on-secondary leading-relaxed"><?= e($row['question']) ?></p>
        </div>
        <span class="font-price-sm text-[11px] text-text-muted px-2"><?= e(date('H:i', strtotime($row['created_at']))) ?> WIB</span>
      </div>

      <div class="flex items-start gap-2.5 max-w-[94%] self-start">
        <div class="w-7 h-7 rounded-full bg-primary-container flex items-center justify-center shrink-0 mt-1 shadow-sm">
          <span class="material-symbols-outlined text-secondary-container text-[15px]">smart_toy</span>
        </div>
        <div class="flex flex-col gap-1.5 min-w-0">
          <div class="bg-surface-card rounded-2xl rounded-tl-sm p-4 shadow-[0_2px_8px_rgba(56,35,20,0.05)]">
            <div class="font-body-sm text-body-sm text-on-surface leading-relaxed whitespace-pre-line"><?= nl2br(e($row['answer'])) ?></div>
          </div>
          <div class="flex items-center gap-1.5 px-2">
            <span class="material-symbols-outlined text-[13px] <?= (int)$row['is_fallback'] === 1 ? 'text-status-pending-accent' : 'text-status-open-text' ?>">
              <?= (int)$row['is_fallback'] === 1 ? 'info' : 'check_circle' ?>
            </span>
            <span class="font-caption text-caption text-text-muted">Sumber: <?= e($row['matched_refs'] ?: 'Knowledge Base Kedai') ?> • <?= (int)$row['response_ms'] ?>ms</span>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>

  <!-- Typing Indicator -->
  <div id="ai-typing" class="hidden flex items-center gap-2 px-margin py-2">
    <div class="w-6 h-6 rounded-full bg-surface-subtle flex items-center justify-center">
      <span class="material-symbols-outlined text-secondary text-[14px]">psychology</span>
    </div>
    <span class="font-caption text-caption text-text-muted">KAMA AI sedang memeriksa data resmi...</span>
  </div>

  <!-- Sticky Input Bar -->
  <div class="sticky bottom-16 w-full bg-surface-canvas/95 backdrop-blur-md pt-2 pb-3 px-margin flex flex-col gap-1.5">
    <form id="chat-form" method="post" action="<?= e(app_url('chat.php')) ?>" class="flex items-center gap-2 bg-surface-card rounded-2xl p-1.5 shadow-[0_2px_8px_rgba(56,35,20,0.06)]">
      <?= csrf_field() ?>
      <input id="chat-input" name="question" type="text" required autocomplete="off"
             class="flex-1 min-w-0 bg-transparent py-2.5 px-3 font-body-sm text-body-sm text-on-surface placeholder:text-text-muted focus:outline-none"
             placeholder="Tanya menu, harga, promo, rute, atau jam operasional...">
      <button id="chat-send-btn" type="submit" aria-label="Kirim Pesan"
              class="w-11 h-11 rounded-xl bg-secondary hover:bg-accent-terracotta-hover active:scale-95 text-on-secondary flex items-center justify-center shrink-0 shadow-sm transition-all">
        <span class="material-symbols-outlined text-[20px]">send</span>
      </button>
    </form>
    <div class="flex items-center justify-center gap-1.5 px-1">
      <span class="material-symbols-outlined text-text-muted text-[13px]">security</span>
      <p class="font-caption text-caption text-text-muted text-center">
        Menjawab objektif dari data tervalidasi kama.yk. Tidak melayani transaksi otomatis.
      </p>
    </div>
  </div>
</div>

<script>
(function () {
  const form = document.getElementById('chat-form');
  const input = document.getElementById('chat-input');
  const stream = document.getElementById('chat-stream');
  const typing = document.getElementById('ai-typing');
  const csrfToken = form.querySelector('input[name="csrf_token"]').value;

  function escapeHtml(str) {
    const div = document.createElement('div');
    div.textContent = str;
    return div.innerHTML;
  }

  function formatAiText(text) {
    return escapeHtml(text).replace(/\*\*(.+?)\*\*/g, '<strong>$1</strong>').replace(/\n/g, '<br>');
  }

  function appendUserBubble(text, timeStr) {
    const wrap = document.createElement('div');
    wrap.className = 'flex flex-col items-end gap-1 max-w-[88%] self-end';
    wrap.innerHTML = `<div class="bg-secondary text-on-secondary rounded-2xl rounded-br-sm p-3.5 shadow-sm">
        <p class="font-body-sm text-body-sm text-on-secondary leading-relaxed">${escapeHtml(text)}</p>
      </div>
      <span class="font-price-sm text-[11px] text-text-muted px-2">${escapeHtml(timeStr)}</span>`;
    stream.appendChild(wrap);
  }

  function appendAiBubble(data) {
    const wrap = document.createElement('div');
    wrap.className = 'flex items-start gap-2.5 max-w-[94%] self-start';
    let prodCard = '';
    if (data.embedded_product) {
      const p = data.embedded_product;
      prodCard = `<div class="mt-3 bg-surface-canvas rounded-xl p-2.5 flex items-center justify-between gap-3 border border-surface-subtle">
        <div class="flex items-center gap-2.5 min-w-0">
          <img src="<?= e(app_url('')) ?>${escapeHtml(p.image_url)}" alt="${escapeHtml(p.name)}" class="w-11 h-11 rounded-lg object-cover shrink-0">
          <div class="min-w-0">
            <div class="text-xs font-bold text-primary truncate">${escapeHtml(p.name)}</div>
            <div class="font-price-sm text-xs text-secondary font-bold">${escapeHtml(p.price)}</div>
          </div>
        </div>
        <a href="<?= e(app_url('menu.php')) ?>?detail=${p.id}" class="px-2.5 py-1.5 rounded-lg bg-primary-container text-on-primary text-xs font-semibold shrink-0">Lihat</a>
      </div>`;
    }
    wrap.innerHTML = `<div class="w-7 h-7 rounded-full bg-primary-container flex items-center justify-center shrink-0 mt-1 shadow-sm">
        <span class="material-symbols-outlined text-secondary-container text-[15px]">smart_toy</span>
      </div>
      <div class="flex flex-col gap-1.5 min-w-0">
        <div class="bg-surface-card rounded-2xl rounded-tl-sm p-4 shadow-sm">
          <div class="font-body-sm text-body-sm text-on-surface leading-relaxed">${formatAiText(data.answer)}</div>
          ${prodCard}
        </div>
        <div class="flex items-center gap-1.5 px-2">
          <span class="material-symbols-outlined text-[13px] ${data.is_fallback ? 'text-status-pending-accent' : 'text-status-open-text'}">${data.is_fallback ? 'info' : 'check_circle'}</span>
          <span class="font-caption text-caption text-text-muted">Sumber: ${escapeHtml(data.matched_refs)} • ${data.response_ms}ms</span>
        </div>
      </div>`;
    stream.appendChild(wrap);
  }

  async function submitQuestion(qText) {
    if (!navigator.onLine) {
      window.showToast('Koneksi terputus (EC-06). KAMA AI memerlukan koneksi ke server kedai.', false);
      return;
    }
    appendUserBubble(qText, 'Baru saja');
    input.value = '';
    typing.classList.remove('hidden');
    window.scrollTo({ top: document.body.scrollHeight, behavior: 'smooth' });

    try {
      const res = await fetch('<?= e(app_url('backend/chat_api.php')) ?>', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': csrfToken },
        body: JSON.stringify({ question: qText, csrf_token: csrfToken })
      });
      const data = await res.json();
      typing.classList.add('hidden');
      if (!data.ok) {
        window.showToast(data.error || 'Terjadi gangguan pada layanan KAMA AI.', false);
        return;
      }
      appendAiBubble(data);
      window.scrollTo({ top: document.body.scrollHeight, behavior: 'smooth' });
    } catch (err) {
      typing.classList.add('hidden');
      window.showToast('Gagal terhubung ke KAMA AI (EC-12).', false);
    }
  }

  form.addEventListener('submit', (e) => {
    e.preventDefault();
    const q = input.value.trim();
    if (q) submitQuestion(q);
  });

  window.sendQuickPrompt = function (q) {
    submitQuestion(q);
  };
})();
</script>
<?php include __DIR__ . '/includes/footer.php'; ?>
