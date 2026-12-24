<?php
/**
 * Backend AI Service — KAMA AI Chatbot (F-07) & AI Content Generator (F-05)
 * Mengintegrasikan Google Gemini API (server-side cURL) dengan Zero Hallucination Grounding
 * berbasis MySQL & Knowledge Base, serta KAMA Grounded Engine lokal sebagai fallback otomatis (EC-12).
 */

require_once __DIR__ . '/../includes/helpers.php';

/**
 * Mengumpulkan seluruh fakta bisnis tervalidasi ('approved') dari MySQL sebagai Single Source of Truth.
 */
function kama_collect_verified_context(PDO $pdo): array
{
    $settings = get_store_settings($pdo);
    $opStatus = get_today_operational_status($pdo, $settings);

    $regHours = $pdo->query('SELECT * FROM operating_hours ORDER BY day_index ASC')->fetchAll();
    $specSchedules = $pdo->query(
        "SELECT * FROM special_schedules
         WHERE effective_date >= CURDATE() AND approval_status = 'approved'
         ORDER BY effective_date ASC LIMIT 5"
    )->fetchAll();

    $products = $pdo->query(
        "SELECT p.*, c.name AS category_name, c.slug AS category_slug
         FROM products p
         JOIN menu_categories c ON c.id = p.category_id
         WHERE p.is_active = 1 AND p.approval_status = 'approved'
         ORDER BY p.is_best_seller DESC, c.sort_order ASC, p.id ASC"
    )->fetchAll();

    $promos = $pdo->query(
        "SELECT * FROM promotions
         WHERE status = 'active' AND approval_status = 'approved'
           AND (start_date IS NULL OR start_date <= CURDATE())
           AND (end_date IS NULL OR end_date >= CURDATE())
         ORDER BY id DESC"
    )->fetchAll();

    $kbEntries = $pdo->query(
        "SELECT code, title, category, content, keywords, source
         FROM knowledge_base
         WHERE validation_status = 'approved'
         ORDER BY id ASC"
    )->fetchAll();

    return [
        'settings'          => $settings,
        'op_status'         => $opStatus,
        'regular_hours'     => $regHours,
        'special_schedules' => $specSchedules,
        'products'          => $products,
        'promotions'        => $promos,
        'knowledge_base'    => $kbEntries,
    ];
}

/**
 * Mencari produk yang paling relevan untuk disematkan sebagai micro-card pada UI chat.
 */
function kama_match_products(string $qLower, array $products): array
{
    $matched = [];
    $words = preg_split('/\s+/u', preg_replace('/[^\p{L}\p{N}\s-]/u', ' ', $qLower));

    foreach ($products as $prod) {
        $haystack = mb_strtolower($prod['name'] . ' ' . $prod['description'] . ' ' . $prod['category_name'], 'UTF-8');
        $score = 0;
        foreach ($words as $w) {
            if (mb_strlen($w, 'UTF-8') < 3) {
                continue;
            }
            if (str_contains($haystack, $w)) {
                $score += 2;
            }
        }
        if ((str_contains($qLower, 'coklat') || str_contains($qLower, 'cokelat')) && str_contains($haystack, 'soklat')) {
            $score += 3;
        }
        if (str_contains($qLower, 'non-kopi') || str_contains($qLower, 'non kopi') || str_contains($qLower, 'tidak suka kopi')) {
            if ($prod['category_slug'] === 'non-coffee' || $prod['category_slug'] === 'signature') {
                $score += 2;
            }
        }
        if ((str_contains($qLower, 'best seller') || str_contains($qLower, 'favorit') || str_contains($qLower, 'rekomendasi') || str_contains($qLower, 'nugas')) && (int)$prod['is_best_seller'] === 1) {
            $score += 2;
        }
        if ((str_contains($qLower, 'non-asam') || str_contains($qLower, 'tidak asam') || str_contains($qLower, 'manis') || str_contains($qLower, 'creamy')) && (int)$prod['acidity_score'] <= 2 && (int)$prod['sweetness_score'] >= 3) {
            $score += 2;
        }
        if ((str_contains($qLower, 'filter') || str_contains($qLower, 'manual') || str_contains($qLower, 'v60')) && $prod['category_slug'] === 'line-up') {
            $score += 2;
        }
        if ($score > 0) {
            $prod['_score'] = $score;
            $matched[] = $prod;
        }
    }

    usort($matched, fn($a, $b) => $b['_score'] <=> $a['_score']);
    return $matched;
}

/**
 * Menyusun prompt konteks tervalidasi dari database & Knowledge Base untuk dikirim ke Google Gemini API.
 */
function kama_build_gemini_system_prompt(array $ctx): string
{
    $s = $ctx['settings'];
    $op = $ctx['op_status'];

    $waLine = ((int)($s['is_whatsapp_confirmed'] ?? 0) === 1 && !empty($s['whatsapp_official']))
        ? 'WhatsApp Business Resmi: ' . $s['whatsapp_official']
        : 'WhatsApp Resmi: BELUM TERSEDIA (ATURAN OQ-04: JANGAN pernah menyebut nomor HP/WA pribadi siapa pun; arahkan pelanggan hanya ke Instagram ' . $s['instagram_handle'] . ' atau datang langsung ke bar).';

    $promoLines = [];
    if (empty($ctx['promotions'])) {
        $promoLines[] = 'PROMO AKTIF SAAT INI: TIDAK ADA (BELUM TERSEDIA). ATURAN EC-02: Jika ditanya promo/diskon/voucher, nyatakan dengan jujur bahwa belum ada promo aktif saat ini. Dilarang keras mengarang promo atau diskon.';
    } else {
        foreach ($ctx['promotions'] as $p) {
            $period = ($p['start_date'] && $p['end_date']) ? " ({$p['start_date']} s/d {$p['end_date']})" : '';
            $promoLines[] = "- {$p['title']}{$period} [{$p['discount_label']}]: {$p['description']}";
        }
    }

    $menuLines = [];
    foreach ($ctx['products'] as $p) {
        $priceTxt = ($p['price'] !== null && (int)$p['is_price_confirmed'] === 1)
            ? 'Rp ' . number_format((int)$p['price'], 0, ',', '.')
            : 'Konfirmasi di Bar (EC-01: harga belum ditetapkan resmi, dilarang menyebut Rp 0 atau mengarang angka)';
        $availTxt = (int)$p['is_available'] === 1 ? 'Tersedia' : 'HABIS HARI INI';
        $bestTxt = (int)$p['is_best_seller'] === 1 ? ' [Best Seller]' : '';
        $noteTxt = !empty($p['extra_note']) ? ' | Catatan: ' . $p['extra_note'] : '';
        $menuLines[] = "- {$p['name']} ({$p['category_name']}){$bestTxt} | Harga: {$priceTxt} | Stok: {$availTxt} | Komposisi: {$p['description']}{$noteTxt}";
    }

    $hourLines = [];
    foreach ($ctx['regular_hours'] as $h) {
        $jam = (int)$h['is_closed'] === 1 ? 'Tutup' : substr($h['opening_time'], 0, 5) . ' - ' . substr($h['closing_time'], 0, 5) . ' WIB';
        $hourLines[] = "- {$h['day_name']}: {$jam}";
    }

    $specLines = [];
    foreach ($ctx['special_schedules'] as $sp) {
        $jam = $sp['schedule_type'] === 'full_close' ? 'Tutup Seharian' : substr((string)$sp['opening_time'], 0, 5) . ' - ' . substr((string)$sp['closing_time'], 0, 5) . ' WIB';
        $specLines[] = "- {$sp['effective_date']}: {$sp['title']} ({$jam}) — {$sp['reason']}";
    }

    $kbLines = [];
    foreach ($ctx['knowledge_base'] as $kb) {
        $kbLines[] = "- [{$kb['code']}] {$kb['title']}: {$kb['content']}";
    }

    $strictNote = (int)($s['guardrail_strict_grounding'] ?? 1) === 1
        ? 'STRICT GROUNDING AKTIF: Dilarang menjawab menggunakan asumsi atau pengetahuan luar. Jika informasi tidak ada pada data di bawah, nyatakan jujur bahwa informasi tersebut belum tersedia dan arahkan ke barista di bar atau Instagram ' . $s['instagram_handle'] . ' (EC-05).'
        : 'Gunakan data resmi di bawah sebagai rujukan utama.';

    return "Kamu adalah KAMA AI, asisten resmi Kedai Kopi {$s['store_name']} di Tegalpanggung, Danurejan, Yogyakarta.\n"
        . "Gunakan Bahasa Indonesia yang hangat, ramah, santai khas Yogyakarta, dan ringkas.\n\n"
        . "ATURAN WAJIB (GUARDRAILS PRD):\n"
        . "1. {$strictNote}\n"
        . "2. ATURAN EC-01 (HARGA): Hanya sebutkan harga resmi yang tertera di daftar menu di bawah. Jika tertulis 'Konfirmasi di Bar', sampaikan bahwa harga resmi dikonfirmasi langsung ke barista di bar.\n"
        . "3. ATURAN EC-02 (PROMO): Hanya sebutkan promo yang tercantum di bagian PROMO AKTIF. Jika kosong, sampaikan belum ada promo aktif.\n"
        . "4. ATURAN OQ-04 (PRIVASI KONTAK): Jangan pernah memberikan nomor HP/WhatsApp pribadi staf. Arahkan hanya ke Instagram {$s['instagram_handle']} jika belum ada WhatsApp Business resmi.\n"
        . "5. ATURAN NON-GOAL: Kedai melayani pemesanan langsung di bar (walk-in), tidak melayani transaksi/checkout online atau pesan-antar otomatis lewat website.\n"
        . "6. JAM OPERASIONAL: Jam normal kama.yk adalah pukul 16.30–01.00 WIB (tutup 01.00 WIB dini hari pada hari berikutnya). Jam operasional dapat menyesuaikan kebutuhan pelanggan; jika pelanggan ingin berkunjung lebih awal (misalnya siang hari), sarankan untuk konfirmasi terlebih dahulu kepada pihak pengelola kedai.\n"
        . "7. EXTRA SHOT (PENTING, JANGAN TERTUKAR): Kategori Kopi Susu memiliki tambahan Extra Shot Espresso Rp3.000, sedangkan kategori White memiliki tambahan Extra Shot Espresso HB Rp4.000.\n"
        . "8. CHOOSE YOUR LINE-UP: Untuk metode seduh manual (V60 / Japanese Rp22.000, TrueBrew Rp16.000, Viet-Phin Rp16.000), sampaikan bahwa pelanggan dapat bertanya kepada barista apabila rasa kopi yang dihasilkan kurang optimal.\n"
        . "9. LOKASI RESMI: Jika ditanya lokasi/alamat, selalu sertakan alamat lengkap dan tautan Google Maps resmi persis seperti yang tertulis di data identitas kedai.\n\n"
        . "=== IDENTITAS & STATUS LIVE KEDAI ===\n"
        . "Nama: {$s['store_name']}\n"
        . "Tagline: {$s['tagline']}\n"
        . "Alamat: {$s['address']}\n"
        . "Google Maps: {$s['map_url']}\n"
        . "Instagram Resmi: {$s['instagram_handle']}\n"
        . "{$waLine}\n"
        . "Wi-Fi Tamu: SSID '{$s['wifi_ssid']}', Password '{$s['wifi_password']}'\n"
        . "Tim Barista Resmi: {$s['barista_on_duty']}\n"
        . "Sorotan Slow-Bar: {$s['manual_brew_highlight']}\n"
        . "Status Operasional Hari Ini (" . date('Y-m-d') . "): {$op['badge_text']} | Jam: {$op['hours_label']} | Keterangan: {$op['sub_text']}\n\n"
        . "=== JADWAL REGULER ===\n" . implode("\n", $hourLines) . "\n\n"
        . (!empty($specLines) ? "=== JADWAL KHUSUS MENDATANG ===\n" . implode("\n", $specLines) . "\n\n" : '')
        . "=== PROMO RESMI ===\n" . implode("\n", $promoLines) . "\n\n"
        . "=== KATALOG MENU RESMI TERVALIDASI ===\n" . implode("\n", $menuLines) . "\n\n"
        . "=== KNOWLEDGE BASE RESMI ===\n" . implode("\n", $kbLines);
}

/**
 * Memanggil Google Gemini API secara aman dari sisi server (cURL + header x-goog-api-key).
 * Tidak pernah mencatat atau mengembalikan API Key.
 */
function kama_call_gemini_api(string $systemPrompt, string $userQuestion, array $recentHistory = []): array
{
    $apiKey = GEMINI_API_KEY;
    $model = GEMINI_MODEL ?: 'gemini-3.5-flash-lite';

    if ($apiKey === '' || !function_exists('curl_init')) {
        return ['ok' => false, 'error' => 'Gemini API tidak aktif atau ekstensi cURL tidak tersedia.'];
    }

    $contents = [];
    foreach ($recentHistory as $turn) {
        if (!empty($turn['question']) && !empty($turn['answer'])) {
            $contents[] = ['role' => 'user', 'parts' => [['text' => (string)$turn['question']]]];
            $contents[] = ['role' => 'model', 'parts' => [['text' => (string)$turn['answer']]]];
        }
    }
    $contents[] = ['role' => 'user', 'parts' => [['text' => $userQuestion]]];

    $payload = [
        'systemInstruction' => [
            'parts' => [['text' => $systemPrompt]],
        ],
        'contents' => $contents,
        'generationConfig' => [
            'temperature'     => 0.2,
            'topP'            => 0.85,
            'maxOutputTokens' => 500,
        ],
    ];

    $url = 'https://generativelanguage.googleapis.com/v1beta/models/' . rawurlencode($model) . ':generateContent';
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_HTTPHEADER     => [
            'Content-Type: application/json',
            'x-goog-api-key: ' . $apiKey,
        ],
        CURLOPT_POSTFIELDS     => json_encode($payload, JSON_UNESCAPED_UNICODE),
        CURLOPT_CONNECTTIMEOUT => 6,
        CURLOPT_TIMEOUT        => 15,
    ]);

    $rawResponse = curl_exec($ch);
    $curlErrNo = curl_errno($ch);
    $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($curlErrNo !== 0 || $rawResponse === false || $httpCode !== 200) {
        return ['ok' => false, 'error' => 'Gangguan koneksi atau layanan Gemini API (HTTP ' . $httpCode . ').'];
    }

    $decoded = json_decode($rawResponse, true);
    $textParts = $decoded['candidates'][0]['content']['parts'] ?? [];
    $replyText = '';
    foreach ($textParts as $part) {
        if (isset($part['text'])) {
            $replyText .= $part['text'];
        }
    }
    $replyText = trim($replyText);

    if ($replyText === '') {
        return ['ok' => false, 'error' => 'Respons Gemini kosong.'];
    }

    return [
        'ok'    => true,
        'text'  => $replyText,
        'model' => $model,
    ];
}

/**
 * Mesin KAMA Grounded Engine Lokal berbasis MySQL (Fallback otomatis EC-12 jika Gemini gagal/offline).
 */
function kama_local_grounded_answer(PDO $pdo, string $cleanQ, array $ctx): array
{
    $qLower = mb_strtolower($cleanQ, 'UTF-8');
    $settings = $ctx['settings'];
    $opStatus = $ctx['op_status'];

    $refs = [];
    $embeddedProduct = null;
    $isFallback = false;
    $answer = '';

    $maskPhone = (int)($settings['guardrail_mask_phone'] ?? 1) === 1;
    $transparentFallback = (int)($settings['guardrail_transparent_fallback'] ?? 1) === 1;

    // 1. Guardrail OQ-04: Privasi kontak pribadi staf / WhatsApp
    if (preg_match('/(whatsapp|wa\b|nomor|no\.?\s*hp|telepon|telp|kontak|hubungi)/u', $qLower)) {
        if ($maskPhone && (int)($settings['is_whatsapp_confirmed'] ?? 0) === 0) {
            $ig = $settings['instagram_handle'] ?: '@KedaiKopiKama.yk';
            $answer = "Untuk menjaga privasi tim barista, nomor WhatsApp pribadi staf tidak dipublikasikan dan kedai belum mengaktifkan nomor WhatsApp Business resmi.\n\n"
                . "Kakak dapat menghubungi kami melalui kanal resmi Instagram **{$ig}** atau datang langsung menemui barista di serambi **Tegalpanggung, Danurejan**.";
            $refs[] = 'Guardrail OQ-04 (Kontak Resmi)';
        } elseif (!empty($settings['whatsapp_official'])) {
            $answer = "Kontak resmi Kedai Kopi kama.yk tersedia melalui WhatsApp Business: **{$settings['whatsapp_official']}** atau Instagram **{$settings['instagram_handle']}**.";
            $refs[] = 'Profil Kedai Resmi';
        }
    }

    // 2. Guardrail EC-02: Promo & Diskon
    if ($answer === '' && preg_match('/(promo|diskon|potongan|voucher|cashback|gratis|mahasiswa)/u', $qLower)) {
        $promos = $ctx['promotions'];
        if (empty($promos)) {
            $answer = "Saat ini **belum ada promo aktif** yang tersedia di Kedai Kopi kama.yk.\n\n"
                . "Sesuai prinsip keterbukaan informasi kama.yk, kami hanya menyampaikan promo yang telah disetujui secara resmi oleh pemilik kedai. "
                . "Kamu tetap bisa menikmati racikan kopi favorit kami mulai **Rp 15.000**!";
            $refs[] = 'Transparansi Promo (EC-02)';
        } else {
            $lines = ["Berikut promo resmi yang sedang berlaku di **kama.yk**:"];
            foreach ($promos as $p) {
                $periode = ($p['start_date'] && $p['end_date'])
                    ? ' (' . format_tanggal_id($p['start_date']) . ' – ' . format_tanggal_id($p['end_date']) . ')'
                    : '';
                $lines[] = "• **{$p['title']}**{$periode}: {$p['description']}";
            }
            $answer = implode("\n", $lines);
            $refs[] = 'Daftar Promo Resmi';
        }
    }

    // 3. Guardrail Non-Goals: Reservasi / Pesan Antar / Pembayaran Online
    if ($answer === '' && preg_match('/(reservasi|booking|pesan antar|delivery|gofood|grabfood|shopeefood|order online|bayar online|transfer|qris)/u', $qLower)) {
        $answer = "Saat ini Kedai Kopi kama.yk melayani pemesanan **langsung di bar / meja kasir (walk-in)** dan belum membuka layanan pesan-antar online maupun reservasi/transaksi otomatis lewat website.\n\n"
            . "Untuk rombongan atau kebutuhan khusus komunitas, silakan kirim DM ke Instagram resmi **{$settings['instagram_handle']}** atau langsung temui barista bertugas.";
        $refs[] = 'KB-SOP-012 (Layanan Kedai)';
    }

    // 4. Pertanyaan Jam Operasional / Status Buka Sekarang / Libur / Buka Siang
    if ($answer === '' && preg_match('/(jam|buka|tutup|operasional|libur|hari ini|sekarang|last order|siang|lebih awal)/u', $qLower)) {
        $specs = $ctx['special_schedules'];
        $answer = "Kedai Kopi **kama.yk** biasanya beroperasi normal mulai pukul **16.30 – 01.00 WIB** (dini hari pada hari berikutnya).\n"
            . "Namun, jam operasional dapat menyesuaikan kebutuhan pelanggan. Jika ingin berkunjung lebih awal (misalnya pada siang hari), silakan konfirmasi terlebih dahulu kepada pihak pengelola kedai.\n\n"
            . "• **Status Hari Ini (" . format_tanggal_id(date('Y-m-d')) . "):** {$opStatus['badge_text']}\n"
            . "• **Jam Layanan:** {$opStatus['hours_label']}";
        if (!empty($specs)) {
            $answer .= "\n\n**Catatan Jadwal Khusus Terdekat:**";
            foreach (array_slice($specs, 0, 2) as $sp) {
                $jamSp = $sp['schedule_type'] === 'full_close'
                    ? 'Tutup Seharian'
                    : substr((string)$sp['opening_time'], 0, 5) . ' - ' . substr((string)$sp['closing_time'], 0, 5) . ' WIB';
                $answer .= "\n• " . format_tanggal_id($sp['effective_date']) . ": {$sp['title']} ({$jamSp})";
            }
        }
        $refs[] = 'Jadwal Operasional Live (A-04)';
    }

    // 5. Pertanyaan Lokasi, Rute, Google Maps, Parkir, Fasilitas
    if ($answer === '' && preg_match('/(lokasi|alamat|dimana|di mana|rute|arah|maps|google maps|lempuyangan|malioboro|parkir|wifi|wi-fi|password|colokan|stopkontak|nugas|indoor|outdoor|ac\b)/u', $qLower)) {
        $answer = "**Lokasi & Fasilitas Kedai Kopi kama.yk:**\n"
            . "• **Alamat Lengkap:** {$settings['address']}\n"
            . "• **Google Maps:** {$settings['map_url']}\n"
            . "• **Fasilitas:** Area indoor & outdoor, colokan listrik, serta Wi-Fi tamu (`{$settings['wifi_ssid']}` • sandi: `{$settings['wifi_password']}`).";
        foreach ($ctx['knowledge_base'] as $kb) {
            if ($kb['category'] === 'facility') {
                $refs[] = $kb['code'];
            }
        }
        if (empty($refs)) {
            $refs[] = 'Profil & Fasilitas Kedai';
        }
    }

    // 5b. Pertanyaan Tim / Nama Barista kama.yk
    if ($answer === '' && preg_match('/(barista|nama barista|siapa saja|tim kedai|peracik|yang nyeduh|staf|staff)/u', $qLower)) {
        $baristaList = array_filter(array_map('trim', explode(',', (string)($settings['barista_on_duty'] ?? ''))));
        if (!empty($baristaList)) {
            $lines = ["Berikut nama lengkap tim barista resmi di **Kedai Kopi kama.yk**:"];
            foreach (array_values($baristaList) as $idx => $bName) {
                $lines[] = ($idx + 1) . ". **{$bName}**";
            }
            $answer = implode("\n", $lines);
            $refs[] = 'KB-TIM-001 (Tim Barista Resmi)';
        }
    }

    // 5c. Pertanyaan khusus Extra Shot (membedakan Kopi Susu Rp3.000 vs White Rp4.000)
    if ($answer === '' && preg_match('/(extra\s*shot|xtra\s*shot|tambah\s*shot)/u', $qLower)) {
        $answer = "Pilihan tambahan **Extra Shot** di Kedai Kopi kama.yk berbeda sesuai kategori minumannya:\n"
            . "• **Kategori Kopi Susu:** Extra Shot Espresso **Rp3.000**\n"
            . "• **Kategori White:** Extra Shot Espresso HB **Rp4.000**\n\n"
            . "*Pastikan memilih sesuai kategori minumanmu ya kak!*";
        $refs[] = 'KB-MNU-001 (Extra Shot Resmi)';
    }

    // 5c. Pertanyaan daftar menu per kategori (Kopi Susu, Classic, Signature, White, Non-Coffee, Choose Your Line-Up)
    if ($answer === '') {
        $targetCatSlug = null;
        if (preg_match('/(metode penyeduhan|choose your line-up|line-up|lineup|manual brew|seduh manual)/u', $qLower)) {
            $targetCatSlug = 'line-up';
        } elseif (preg_match('/\b(signature)\b/u', $qLower)) {
            $targetCatSlug = 'signature';
        } elseif (preg_match('/\b(white)\b/u', $qLower) && !str_contains($qLower, 'flat white')) {
            $targetCatSlug = 'white';
        } elseif (preg_match('/(menu kopi susu|apa saja kopi susu|daftar kopi susu)/u', $qLower)) {
            $targetCatSlug = 'kopi-susu';
        } elseif (preg_match('/(non-coffee|non coffee|non kopi|non-kopi)/u', $qLower)) {
            $targetCatSlug = 'non-coffee';
        } elseif (preg_match('/(menu classic|apa saja classic)/u', $qLower)) {
            $targetCatSlug = 'classic';
        }

        if ($targetCatSlug !== null) {
            $catItems = array_values(array_filter($ctx['products'], fn($p) => $p['category_slug'] === $targetCatSlug));
            if (!empty($catItems)) {
                $catTitle = $catItems[0]['category_name'];
                $lines = ["Berikut daftar menu kategori **{$catTitle}** di Kedai Kopi kama.yk:"];
                foreach ($catItems as $idx => $ci) {
                    $harga = format_rupiah($ci['price'] !== null ? (int)$ci['price'] : null, (int)$ci['is_price_confirmed'] === 1);
                    $lines[] = ($idx + 1) . ". **{$ci['name']}** — **{$harga}**";
                }
                if ($targetCatSlug === 'kopi-susu') {
                    $lines[] = "\nTambahan opsional: **Extra Shot Espresso Rp3.000** (khusus Kopi Susu).";
                } elseif ($targetCatSlug === 'white') {
                    $lines[] = "\nTambahan opsional: **Extra Shot Espresso HB Rp4.000** (khusus White).";
                } elseif ($targetCatSlug === 'line-up') {
                    $lines[] = "\n*Pelanggan dapat bertanya kepada barista apabila rasa kopi yang dihasilkan kurang optimal.*";
                }
                $answer = implode("\n", $lines);
                $embeddedProduct = $catItems[0];
                $refs[] = 'Katalog Menu Resmi (' . $catTitle . ')';
            }
        }
    }

    // 6. Pencarian Produk Spesifik atau Rekomendasi Menu
    if ($answer === '') {
        $matchedProducts = kama_match_products($qLower, $ctx['products']);
        if (!empty($matchedProducts)) {
            $top = array_slice($matchedProducts, 0, 3);
            $embeddedProduct = $top[0];
            $lines = ["Berikut informasi menu resmi tervalidasi yang sesuai pertanyaanmu:"];
            foreach ($top as $idx => $mp) {
                $harga = format_rupiah($mp['price'] !== null ? (int)$mp['price'] : null, (int)$mp['is_price_confirmed'] === 1);
                $stok = (int)$mp['is_available'] === 1 ? 'Tersedia' : 'Sedang Habis Hari Ini';
                $tag = (int)$mp['is_best_seller'] === 1 ? ' [Best Seller]' : '';
                $lines[] = ($idx + 1) . ". **{$mp['name']}**{$tag} — **{$harga}** ({$stok})\n   {$mp['description']}";
            }
            if ((int)$embeddedProduct['is_price_confirmed'] === 0 || $embeddedProduct['price'] === null) {
                $lines[] = "\n*Catatan: Untuk item berlabel \"Konfirmasi di Bar\", harga resminya dapat ditanyakan langsung ke barista saat memesan.*";
            } else {
                $lines[] = "\n*Semua harga di atas merupakan data resmi tervalidasi oleh pemilik kedai.*";
            }
            $answer = implode("\n", $lines);
            $refs[] = 'Katalog Menu Resmi (C-02)';
        }
    }

    // 7. Pencarian di Knowledge Base
    if ($answer === '') {
        $bestKb = null;
        $bestScore = 0;
        $qTokens = preg_split('/\s+/u', preg_replace('/[^\p{L}\p{N}\s-]/u', ' ', $qLower));
        foreach ($ctx['knowledge_base'] as $kb) {
            $kbText = mb_strtolower($kb['title'] . ' ' . $kb['keywords'] . ' ' . $kb['content'], 'UTF-8');
            $score = 0;
            foreach ($qTokens as $tok) {
                if (mb_strlen($tok, 'UTF-8') < 3) {
                    continue;
                }
                if (str_contains(mb_strtolower($kb['keywords'], 'UTF-8'), $tok)) {
                    $score += 3;
                } elseif (str_contains($kbText, $tok)) {
                    $score += 1;
                }
            }
            if ($score > $bestScore) {
                $bestScore = $score;
                $bestKb = $kb;
            }
        }
        if ($bestKb && $bestScore >= 2) {
            $answer = "**{$bestKb['title']}**\n{$bestKb['content']}";
            $refs[] = $bestKb['code'];
        }
    }

    // 8. Sapaan ringan
    if ($answer === '' && preg_match('/^(halo|hai|hi|pagi|siang|sore|malam|permisi|assalamualaikum|sugeng)/u', $qLower)) {
        $answer = "Halo kak! Selamat datang di **{$settings['store_name']}** ☕\n"
            . "Status kedai hari ini: **{$opStatus['badge_text']}**.\n"
            . "Silakan tanyakan seputar menu, harga resmi, rekomendasi kopi non-asam, fasilitas Wi-Fi/colokan, atau lokasi kami di Tegalpanggung!";
        $refs[] = 'Public Hub Live (C-01)';
    }

    // 9. Fallback Transparan EC-05
    if ($answer === '') {
        $isFallback = true;
        if ($transparentFallback) {
            $answer = "Mohon maaf kak, informasi tersebut **belum tersedia atau belum dikonfirmasi** dalam Knowledge Base resmi Kedai Kopi kama.yk.\n\n"
                . "Sesuai komitmen anti-halusinasi kami, KAMA AI tidak membuat asumsi di luar data tervalidasi. "
                . "Silakan tanyakan langsung kepada barista di serambi bar atau DM Instagram resmi **{$settings['instagram_handle']}** ya kak!";
        } else {
            $answer = "Informasi belum tersedia. Silakan hubungi barista di meja bar.";
        }
        $refs[] = 'Guardrail EC-05 (Transparansi Data)';
    }

    return [
        'answer'           => $answer,
        'refs'             => $refs,
        'embedded_product' => $embeddedProduct,
        'is_fallback'      => $isFallback,
    ];
}

/**
 * Orkestrator Utama KAMA AI:
 * 1) Mengumpulkan fakta resmi MySQL & Knowledge Base.
 * 2) Mengirim request ke Google Gemini API (model dari .env) dengan strict grounding.
 * 3) Melakukan validasi guardrail pasca-generasi (OQ-04, EC-02) agar tidak ada kebocoran/halusinasi.
 * 4) Otomatis fallback ke KAMA Grounded Engine lokal bila Gemini gagal, timeout, atau key kosong.
 */
function kama_ai_answer(PDO $pdo, string $question, string $sessionId, bool $saveHistory = true, bool $forceLocalFallback = false): array
{
    $start = microtime(true);
    $cleanQ = trim($question);
    if ($cleanQ === '') {
        return ['ok' => false, 'error' => 'Pertanyaan tidak boleh kosong.'];
    }

    $ctx = kama_collect_verified_context($pdo);
    $settings = $ctx['settings'];
    $qLower = mb_strtolower($cleanQ, 'UTF-8');

    $answer = '';
    $refs = [];
    $embeddedProduct = null;
    $isFallback = false;
    $engineUsed = 'local_fallback';

    // Cari produk terkait untuk micro-card UI (terlepas dari apakah Gemini atau lokal yang menjawab)
    $matchedProducts = kama_match_products($qLower, $ctx['products']);
    if (!empty($matchedProducts)) {
        $embeddedProduct = $matchedProducts[0];
    }

    // 1. Coba panggil Google Gemini API jika GEMINI_API_KEY tersedia dan tidak dipaksa fallback
    if (!$forceLocalFallback && GEMINI_API_KEY !== '') {
        $stmtRecent = $pdo->prepare('SELECT question, answer FROM chat_history WHERE session_id = :sid ORDER BY id DESC LIMIT 4');
        $stmtRecent->execute([':sid' => $sessionId]);
        $recentHistory = array_reverse($stmtRecent->fetchAll());

        $systemPrompt = kama_build_gemini_system_prompt($ctx);
        $geminiRes = kama_call_gemini_api($systemPrompt, $cleanQ, $recentHistory);

        if ($geminiRes['ok']) {
            $candidateAnswer = $geminiRes['text'];

            // Post-guardrail OQ-04: pastikan tidak ada nomor HP/WA pribadi bocor saat WA resmi belum dikonfirmasi
            $maskPhone = (int)($settings['guardrail_mask_phone'] ?? 1) === 1;
            $waConfirmed = (int)($settings['is_whatsapp_confirmed'] ?? 0) === 1;
            if ($maskPhone && !$waConfirmed && preg_match('/(\+62|08[0-9]{7,})/u', $candidateAnswer)) {
                $candidateAnswer = preg_replace('/(\+62|08)[0-9\-\s]{7,}/u', '[Kontak Pribadi Disembunyikan — Hubungi ' . ($settings['instagram_handle'] ?: '@KedaiKopiKama.yk') . ']', $candidateAnswer);
            }

            // Post-guardrail EC-02: jika tidak ada promo aktif & pertanyaan soal promo, pastikan tidak ada klaim diskon fiktif
            $blockPromo = (int)($settings['guardrail_block_promo'] ?? 1) === 1;
            if ($blockPromo && empty($ctx['promotions']) && preg_match('/(promo|diskon|potongan|voucher|cashback)/u', $qLower)) {
                if (preg_match('/diskon\s+\d+\s*%/ui', $candidateAnswer)) {
                    $candidateAnswer = "Saat ini **belum ada promo aktif** yang tersedia di Kedai Kopi kama.yk. Informasi promo hanya disampaikan setelah disetujui resmi oleh pemilik kedai.";
                }
            }

            $answer = $candidateAnswer;
            $engineUsed = 'gemini';
            $refs[] = 'Gemini (' . $geminiRes['model'] . ') + Database Resmi kama.yk';
            if (preg_match('/(belum tersedia|belum dikonfirmasi|belum ada informasi)/ui', $answer)) {
                $isFallback = true;
            }
        }
    }

    // 2. Fallback otomatis ke KAMA Grounded Engine lokal bila Gemini gagal / timeout / tidak dikonfigurasi
    if ($answer === '') {
        $local = kama_local_grounded_answer($pdo, $cleanQ, $ctx);
        $answer = $local['answer'];
        $refs = $local['refs'];
        if ($local['embedded_product']) {
            $embeddedProduct = $local['embedded_product'];
        }
        $isFallback = $local['is_fallback'];
        $engineUsed = 'local_fallback';
        $refs[] = 'KAMA Grounded Engine (Lokal)';
    }

    $elapsedMs = max(35, (int)round((microtime(true) - $start) * 1000));
    $refText = implode(' • ', array_unique($refs));

    if ($saveHistory) {
        $stmtLog = $pdo->prepare(
            'INSERT INTO chat_history (session_id, question, answer, matched_refs, response_ms, is_fallback)
             VALUES (:sid, :q, :a, :refs, :ms, :fb)'
        );
        $stmtLog->execute([
            ':sid'  => $sessionId,
            ':q'    => $cleanQ,
            ':a'    => $answer,
            ':refs' => $refText,
            ':ms'   => $elapsedMs,
            ':fb'   => $isFallback ? 1 : 0,
        ]);
    }

    return [
        'ok'               => true,
        'question'         => $cleanQ,
        'answer'           => $answer,
        'matched_refs'     => $refText,
        'engine'           => $engineUsed,
        'response_ms'      => $elapsedMs,
        'is_fallback'      => $isFallback,
        'embedded_product' => $embeddedProduct ? [
            'id'        => (int)$embeddedProduct['id'],
            'name'      => $embeddedProduct['name'],
            'price'     => format_rupiah($embeddedProduct['price'] !== null ? (int)$embeddedProduct['price'] : null, (int)$embeddedProduct['is_price_confirmed'] === 1),
            'image_url' => $embeddedProduct['image_url'] ?: 'assets/img/kopi-susu-kama.jpg',
            'badge'     => $embeddedProduct['badge_label'] ?: $embeddedProduct['category_name'],
        ] : null,
        'timestamp'        => date('H:i') . ' WIB',
    ];
}

/**
 * Generator Draf Konten Promosi AI (PRD F-05) menggunakan data tervalidasi dari DB
 * (opsional diperkaya Gemini dengan fallback template lokal otomatis).
 */
function generate_content_draft(
    PDO $pdo,
    string $contentType,
    int $productId,
    string $tone,
    string $audience,
    string $extraNotes
): array {
    $settings = get_store_settings($pdo);
    $opStatus = get_today_operational_status($pdo, $settings);

    $product = null;
    if ($productId > 0) {
        $stmt = $pdo->prepare(
            "SELECT p.*, c.name AS category_name
             FROM products p
             JOIN menu_categories c ON c.id = p.category_id
             WHERE p.id = :id AND p.approval_status = 'approved' LIMIT 1"
        );
        $stmt->execute([':id' => $productId]);
        $product = $stmt->fetch();
    }

    if (!$product) {
        $stmt = $pdo->query(
            "SELECT p.*, c.name AS category_name
             FROM products p
             JOIN menu_categories c ON c.id = p.category_id
             WHERE p.approval_status = 'approved' AND p.is_active = 1
             ORDER BY p.is_best_seller DESC, p.id ASC LIMIT 1"
        );
        $product = $stmt->fetch();
    }

    $prodName = $product['name'] ?? 'Kopi Susu Classic';
    $prodDesc = $product['description'] ?? 'Racikan kopi pilihan di serambi kama.yk.';
    $prodPrice = $product
        ? format_rupiah($product['price'] !== null ? (int)$product['price'] : null, (int)$product['is_price_confirmed'] === 1)
        : 'Konfirmasi di Bar';

    $jamInfo = $opStatus['hours_label'] ?: '16:30 - 01:00 WIB';
    $noteLine = trim($extraNotes) !== '' ? trim($extraNotes) : 'Cocok menemani waktu santai dan fokus berkarya di serambi Tegalpanggung.';

    $openingByTone = match ($tone) {
        'relaxed' => "Lagi cari tempat ngopi santai di sekitaran Danurejan? Mampir yuk ke serambi kama.yk!",
        'informative' => "Info Resmi Kedai Kopi kama.yk — Tegalpanggung, Danurejan, Yogyakarta.",
        default => "Sore di Tegalpanggung selalu punya cerita teduh. {$noteLine}",
    };

    $audienceCallout = match ($audience) {
        'coffee_geeks' => "Untuk para penikmat seduhan jujur dan karakter rasa otentik, nikmati {$prodName} ({$prodDesc}).",
        'neighborhood' => "Pintu serambi kami selalu terbuka hangat bagi warga Danurejan dan komunitas sekitar Yogyakarta.",
        default => "Buat kamu yang sedang mengejar tenggat tugas atau butuh ruang kerja tenang dengan Wi-Fi stabil & colokan melimpah, temani fokusmu bersama {$prodName}.",
    };

    if ($contentType === 'story_pengumuman') {
        $body = "✨ Kabar Hari Ini dari kama.yk!\n\n"
            . "{$openingByTone}\n\n"
            . "☕ Sorotan Bar: {$prodName} — {$prodPrice}\n"
            . "🕒 Jam Operasional Hari Ini: {$jamInfo}\n"
            . "📍 {$settings['address']}\n\n"
            . "Sampai jumpa di meja bar ya!\n\n#kamayk #tegalpanggung #kopijogja";
    } elseif ($contentType === 'deskripsi_menu') {
        $body = "Mengenal Lebih Dekat: {$prodName}\n\n"
            . "{$prodDesc}\n\n"
            . "Diracik langsung oleh tim barista kami di serambi Tegalpanggung dengan standar kualitas rasa terjaga.\n"
            . "• Kategori: " . ($product['category_name'] ?? 'Signature') . "\n"
            . "• Harga Resmi: {$prodPrice}\n"
            . "• Operasional: {$jamInfo}\n\n"
            . "#kamayk #menukamayk #kopisusujogja #danurejan";
    } elseif ($contentType === 'whatsapp_blast') {
        $body = "Sugeng rawuh sobat seduh kama.yk ☕\n\n"
            . "{$openingByTone}\n"
            . "{$audienceCallout}\n\n"
            . "Menu Rekomendasi: *{$prodName}* ({$prodPrice})\n"
            . "Status Kedai: {$opStatus['badge_text']}\n"
            . "Info lanjut & kabar harian via Instagram {$settings['instagram_handle']}.";
    } else {
        $body = "{$openingByTone}\n\n"
            . "{$audienceCallout}\n\n"
            . "📍 Tegalpanggung, Kemantren Danurejan, Yogyakarta\n"
            . "☕ {$prodName}: {$prodPrice}\n"
            . "🌿 Jam Operasional: {$jamInfo}\n"
            . "📲 Info resmi: {$settings['instagram_handle']}\n\n"
            . "#kamayk #ngopididanurejan #kopijogja #slowlivingjogja #MerajutAsa";
    }

    return [
        'title'    => ($contentType === 'story_pengumuman' ? 'Story: ' : 'Konten: ') . $prodName,
        'body'     => $body,
        'hashtags' => '#kamayk #ngopididanurejan #kopijogja #tegalpanggung #MerajutAsa',
        'image'    => $product['image_url'] ?? 'assets/img/serambi-sore.jpg',
    ];
}
