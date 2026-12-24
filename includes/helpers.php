<?php
/**
 * Helper Umum Aplikasi kama.yk
 * Escaping HTML, format Rupiah/WIB, flash message, pagination, status operasional, & upload aman.
 */

require_once __DIR__ . '/../config/database.php';

/**
 * Escape output HTML untuk mencegah XSS.
 */
function e(?string $value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Menghasilkan URL absolut relatif terhadap root aplikasi.
 */
function app_url(string $path = ''): string
{
    $configuredHost = parse_url(APP_BASE_URL, PHP_URL_HOST);
    $requestHost = $_SERVER['HTTP_HOST'] ?? '';
    $requestHostOnly = strtolower(explode(':', $requestHost)[0]);

    if ($requestHostOnly !== '' && $configuredHost !== null && $requestHostOnly !== strtolower($configuredHost)) {
        $scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/index.php'));
        $basePath = preg_match('#^/(website_kampus)(?:/|$)#', $scriptDir, $m) ? '/' . $m[1] : '';
    } elseif ($configuredHost !== null) {
        $basePath = (string) (parse_url(APP_BASE_URL, PHP_URL_PATH) ?? '');
    } else {
        $basePath = '/website_kampus';
    }

    $basePath = rtrim($basePath, '/');
    $cleanPath = ltrim($path, '/');
    return $cleanPath === '' ? ($basePath . '/') : ($basePath . '/' . $cleanPath);
}

/**
 * Redirect aman lalu hentikan eksekusi.
 */
function redirect_to(string $path): never
{
    $target = str_starts_with($path, 'http') || str_starts_with($path, '/')
        ? $path
        : app_url($path);
    header('Location: ' . $target);
    exit;
}

/**
 * Format harga Rupiah dengan aturan EC-01 (jika NULL tampilkan "Konfirmasi di Bar").
 */
function format_rupiah(?int $price, bool $isConfirmed = true): string
{
    if ($price === null || !$isConfirmed) {
        return 'Konfirmasi di Bar';
    }
    return 'Rp ' . number_format($price, 0, ',', '.');
}

/**
 * Format tanggal Indonesia ringkas.
 */
function format_tanggal_id(?string $dateStr, bool $withTime = false): string
{
    if (!$dateStr) {
        return '-';
    }
    $ts = strtotime($dateStr);
    if ($ts === false) {
        return $dateStr;
    }
    $bulan = [
        1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun',
        7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
    ];
    $d = date('d', $ts);
    $m = $bulan[(int)date('n', $ts)] ?? date('M', $ts);
    $y = date('Y', $ts);
    if ($withTime) {
        return sprintf('%s %s %s • %s WIB', $d, $m, $y, date('H:i', $ts));
    }
    return sprintf('%s %s %s', $d, $m, $y);
}

/**
 * Flash message di session.
 */
function set_flash(string $type, string $message): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        $_SESSION['_flash'] = ['type' => $type, 'message' => $message];
    }
}

function get_flash(): ?array
{
    if (session_status() === PHP_SESSION_ACTIVE && isset($_SESSION['_flash'])) {
        $flash = $_SESSION['_flash'];
        unset($_SESSION['_flash']);
        return $flash;
    }
    return null;
}

/**
 * Catat aktivitas ke tabel audit_logs (FR-04.7).
 */
function add_audit_log(
    PDO $pdo,
    ?int $userId,
    string $actorLabel,
    string $actionType,
    string $entityType,
    ?int $entityId,
    string $description
): void {
    $stmt = $pdo->prepare(
        'INSERT INTO audit_logs (user_id, actor_label, action_type, entity_type, entity_id, description)
         VALUES (:uid, :actor, :act, :etype, :eid, :desc)'
    );
    $stmt->execute([
        ':uid'   => $userId,
        ':actor' => $actorLabel,
        ':act'   => $actionType,
        ':etype' => $entityType,
        ':eid'   => $entityId,
        ':desc'  => $description,
    ]);
}

/**
 * Ambil pengaturan kedai singleton.
 */
function get_store_settings(PDO $pdo): array
{
    $stmt = $pdo->query('SELECT * FROM store_settings WHERE id = 1 LIMIT 1');
    $row = $stmt->fetch();
    if ($row) {
        return $row;
    }
    return [
        'store_name' => 'Kedai Kopi kama.yk',
        'tagline' => 'Merajut Asa, Menemukan Rasa di Sudut Tegalpanggung.',
        'established_year' => '2023',
        'description' => 'Ruang temu hangat nan bersahaja di pusat Yogyakarta.',
        'address' => 'Jl. Mas Suharto No.31, Tegal Panggung, Kec. Danurejan, Kota Yogyakarta, Daerah Istimewa Yogyakarta 55212',
        'map_url' => 'https://www.google.com/maps/place/Kedai+Kopi+Kama.yk/@-7.7934093,110.3711483,17z/data=!4m15!1m8!3m7!1s0x2e7a5989c8a4e74f:0x6cd523537d4cd7fb!2sKedai+Kopi+Kama.yk!8m2!3d-7.7934093!4d110.3711483!10e9!16s%2Fg%2F11zkbzyjsn!3m5!1s0x2e7a5989c8a4e74f:0x6cd523537d4cd7fb!8m2!3d-7.7934093!4d110.3711483!16s%2Fg%2F11zkbzyjsn?entry=ttu&g_ep=EgoyMDI2MTIxNi4wIKXMDSoASAFQAw%3D%3D',
        'coordinates' => '-7.7934093, 110.3711483',
        'instagram_handle' => '@KedaiKopiKama.yk',
        'instagram_url' => 'https://instagram.com/KedaiKopiKama.yk',
        'whatsapp_official' => null,
        'is_whatsapp_confirmed' => 0,
        'wifi_ssid' => 'kama_yk_guest',
        'wifi_password' => 'serambidanurejan',
        'manual_brew_highlight' => 'Gayo Wine & Flores Bajawa ready on slow-bar',
        'barista_on_duty' => 'Athooyaa Mughnii Ananta, Azizan Fuad Fathoni, R. Radite Evandra Putra, Isnaini Juli Arianti',
        'emergency_closed' => 0,
        'emergency_reason' => null,
        'emergency_until' => null,
        'guardrail_strict_grounding' => 1,
        'guardrail_block_promo' => 1,
        'guardrail_mask_phone' => 1,
        'guardrail_transparent_fallback' => 1,
    ];
}

/**
 * Hitung status operasional kedai hari ini secara real-time berdasarkan:
 * 1) Mode darurat (store_settings.emergency_closed)
 * 2) Jadwal khusus hari ini yang sudah disetujui Owner (special_schedules)
 * 3) Jadwal reguler hari ini (operating_hours)
 */
function get_today_operational_status(PDO $pdo, ?array $settings = null): array
{
    $settings = $settings ?? get_store_settings($pdo);
    $today = date('Y-m-d');
    $dayIndex = (int)date('N'); // 1 (Senin) .. 7 (Minggu)
    $nowTime = date('H:i:s');

    // 1. Cek mode darurat
    if ((int)($settings['emergency_closed'] ?? 0) === 1) {
        $reason = $settings['emergency_reason'] ?: 'Penyesuaian operasional sementara oleh tim bar';
        $until = $settings['emergency_until'] ?: 'Hari ini';
        return [
            'state'       => 'closed',
            'badge_text'  => 'TUTUP SEMENTARA (DARURAT)',
            'hours_label' => 'Tutup Sementara',
            'sub_text'    => $reason . ' (Perkiraan: ' . $until . ')',
            'is_open_now' => false,
            'source'      => 'emergency',
        ];
    }

    // 2. Cek jadwal khusus hari ini yang sudah disetujui
    $stmtSpec = $pdo->prepare(
        "SELECT * FROM special_schedules
         WHERE effective_date = :today AND approval_status = 'approved'
         ORDER BY id DESC LIMIT 1"
    );
    $stmtSpec->execute([':today' => $today]);
    $special = $stmtSpec->fetch();

    if ($special) {
        if ($special['schedule_type'] === 'full_close') {
            return [
                'state'       => 'closed',
                'badge_text'  => 'KEDAI TUTUP HARI INI (JADWAL KHUSUS)',
                'hours_label' => 'Libur / Tutup Penuh',
                'sub_text'    => $special['title'] . ' — ' . $special['reason'],
                'is_open_now' => false,
                'source'      => 'special',
                'special'     => $special,
            ];
        }
        $openStr = substr((string)$special['opening_time'], 0, 5);
        $closeStr = substr((string)$special['closing_time'], 0, 5);
        $openTime = (string)$special['opening_time'];
        $closeTime = (string)$special['closing_time'];
        $isOpenNow = ($closeTime <= $openTime)
            ? ($nowTime >= $openTime || $nowTime <= $closeTime)
            : ($nowTime >= $openTime && $nowTime <= $closeTime);
        return [
            'state'       => 'special',
            'badge_text'  => 'JAM KHUSUS HARI INI • ' . $openStr . ' - ' . $closeStr . ' WIB',
            'hours_label' => $openStr . ' - ' . $closeStr . ' WIB',
            'sub_text'    => $special['title'] . ' • ' . $special['reason'],
            'is_open_now' => $isOpenNow,
            'source'      => 'special',
            'special'     => $special,
        ];
    }

    // 3. Jadwal reguler hari ini
    $stmtReg = $pdo->prepare('SELECT * FROM operating_hours WHERE day_index = :d LIMIT 1');
    $stmtReg->execute([':d' => $dayIndex]);
    $reg = $stmtReg->fetch();

    if (!$reg || (int)$reg['is_closed'] === 1) {
        return [
            'state'       => 'closed',
            'badge_text'  => 'KEDAI TUTUP HARI INI',
            'hours_label' => 'Tutup',
            'sub_text'    => 'Jadwal reguler hari ini libur.',
            'is_open_now' => false,
            'source'      => 'regular',
        ];
    }

    $openStr = substr((string)$reg['opening_time'], 0, 5);
    $closeStr = substr((string)$reg['closing_time'], 0, 5);
    $openTime = (string)$reg['opening_time'];
    $closeTime = (string)$reg['closing_time'];
    $isWithinHours = ($closeTime <= $openTime)
        ? ($nowTime >= $openTime || $nowTime <= $closeTime)
        : ($nowTime >= $openTime && $nowTime <= $closeTime);

    return [
        'state'       => $isWithinHours ? 'open' : 'closed',
        'badge_text'  => $isWithinHours
            ? 'SEDANG BUKA SAMPAI ' . $closeStr . ' WIB'
            : 'DI LUAR JAM BUKA (' . $openStr . ' - ' . $closeStr . ' WIB)',
        'hours_label' => $openStr . ' - ' . $closeStr . ' WIB',
        'sub_text'    => 'Barista hari ini: ' . ($settings['barista_on_duty'] ?? 'On-duty') . ' • Buka lebih awal (mis. siang) by request dengan konfirmasi pengelola',
        'is_open_now' => $isWithinHours,
        'source'      => 'regular',
        'regular'     => $reg,
    ];
}

/**
 * Hitung jumlah pengajuan pending untuk badge sidebar & notifikasi.
 */
function get_pending_approval_count(PDO $pdo): int
{
    return (int)$pdo->query("SELECT COUNT(*) FROM approval_requests WHERE status = 'pending'")->fetchColumn();
}

/**
 * Helper pagination standar.
 */
function build_pagination(int $totalItems, int $currentPage, int $perPage = 8): array
{
    $totalPages = max(1, (int)ceil($totalItems / $perPage));
    $currentPage = max(1, min($currentPage, $totalPages));
    $offset = ($currentPage - 1) * $perPage;
    return [
        'total_items'  => $totalItems,
        'per_page'     => $perPage,
        'current_page' => $currentPage,
        'total_pages'  => $totalPages,
        'offset'       => $offset,
    ];
}

/**
 * Upload foto produk aman (validasi MIME, ekstensi, dan ukuran maks 2MB).
 */
function handle_image_upload(array $file, string $prefix = 'menu'): array
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return ['ok' => true, 'path' => null, 'error' => ''];
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'path' => null, 'error' => 'Gagal mengunggah gambar (kode error ' . (int)$file['error'] . ').'];
    }
    if (($file['size'] ?? 0) > 2 * 1024 * 1024) {
        return ['ok' => false, 'path' => null, 'error' => 'Ukuran gambar maksimal 2 MB.'];
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];
    if (!isset($allowed[$mime])) {
        return ['ok' => false, 'path' => null, 'error' => 'Format gambar harus JPG, PNG, atau WEBP.'];
    }

    $uploadDir = ROOT_PATH . '/assets/uploads';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    $filename = sprintf('%s_%s.%s', $prefix, bin2hex(random_bytes(6)), $allowed[$mime]);
    $destPath = $uploadDir . '/' . $filename;
    if (!move_uploaded_file($file['tmp_name'], $destPath)) {
        return ['ok' => false, 'path' => null, 'error' => 'Tidak dapat menyimpan file gambar ke server.'];
    }

    return ['ok' => true, 'path' => 'assets/uploads/' . $filename, 'error' => ''];
}

/**
 * Generate kode pengajuan unik.
 */
function generate_request_code(string $prefix = 'REQ'): string
{
    return strtoupper($prefix) . '-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(2)));
}
