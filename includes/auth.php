<?php
/**
 * Sistem Autentikasi, Session Aman, CSRF, dan Otorisasi Role (PRD F-09 & F-10)
 */

require_once __DIR__ . '/helpers.php';

if (session_status() === PHP_SESSION_NONE) {
    session_name('kamayk_sid');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
    ]);
    session_start();
}

/**
 * Mengambil atau membuat token CSRF pada sesi aktif.
 */
function csrf_token(): string
{
    if (empty($_SESSION['_csrf_token'])) {
        $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['_csrf_token'];
}

/**
 * Input hidden CSRF untuk disisipkan di semua form POST.
 */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

/**
 * Validasi token CSRF.
 */
function verify_csrf(?string $token = null): bool
{
    $submitted = $token ?? ($_POST['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ''));
    $expected = $_SESSION['_csrf_token'] ?? '';
    return is_string($submitted) && $expected !== '' && hash_equals($expected, $submitted);
}

/**
 * Wajibkan CSRF valid pada setiap request POST.
 */
function require_csrf(bool $isApi = false): void
{
    if (!verify_csrf()) {
        if ($isApi) {
            http_response_code(403);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['ok' => false, 'error' => 'Token keamanan (CSRF) tidak valid atau kedaluwarsa. Muat ulang halaman.']);
            exit;
        }
        set_flash('error', 'Sesi formulir tidak valid (CSRF). Silakan muat ulang dan coba lagi.');
        redirect_to($_SERVER['REQUEST_URI'] ?? 'index.php');
    }
}

/**
 * Ambil data user yang sedang login.
 */
function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function is_logged_in(): bool
{
    return !empty($_SESSION['user']['id']);
}

function is_owner(): bool
{
    return ($_SESSION['user']['role'] ?? '') === 'owner';
}

function is_admin(): bool
{
    return ($_SESSION['user']['role'] ?? '') === 'admin';
}

/**
 * Pastikan user sudah login; jika belum, arahkan ke login.php.
 */
function require_auth(bool $isApi = false): array
{
    if (!is_logged_in()) {
        if ($isApi) {
            http_response_code(401);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['ok' => false, 'error' => 'Autentikasi diperlukan.']);
            exit;
        }
        set_flash('error', 'Silakan masuk terlebih dahulu untuk mengakses Portal Pengelola.');
        redirect_to('login.php');
    }
    return current_user();
}

/**
 * Pastikan user memiliki role tertentu (mis. 'owner') di sisi server.
 */
function require_role(string $requiredRole, bool $isApi = false): array
{
    $user = require_auth($isApi);
    if (($user['role'] ?? '') !== $requiredRole) {
        if ($isApi) {
            http_response_code(403);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['ok' => false, 'error' => 'Akses ditolak: tindakan ini khusus Pemilik Kedai (Owner).']);
            exit;
        }
        http_response_code(403);
        set_flash('error', 'Akses ditolak: hanya Pemilik Kedai (Owner) yang berwenang melakukan tindakan ini.');
        redirect_to('modules/dashboard/index.php');
    }
    return $user;
}

/**
 * Proses login menggunakan password_verify() & regenerasi session ID.
 */
function attempt_login(PDO $pdo, string $email, string $password): array
{
    $email = trim(strtolower($email));
    if ($email === '' || $password === '') {
        return ['ok' => false, 'error' => 'Email pengguna dan kata sandi wajib diisi.'];
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return ['ok' => false, 'error' => 'Format email tidak valid.'];
    }

    $stmt = $pdo->prepare('SELECT * FROM users WHERE LOWER(email) = :email LIMIT 1');
    $stmt->execute([':email' => $email]);
    $user = $stmt->fetch();

    if (!$user || (int)$user['is_active'] !== 1 || !password_verify($password, $user['password_hash'])) {
        return ['ok' => false, 'error' => 'EC-11: Kredensial shift atau kata sandi tidak sesuai. Pastikan akun aktif dan periksa kembali input Anda.'];
    }

    session_regenerate_id(true);
    $_SESSION['user'] = [
        'id'              => (int)$user['id'],
        'name'            => $user['name'],
        'email'           => $user['email'],
        'role'            => $user['role'],
        'job_title'       => $user['job_title'],
        'avatar_initials' => $user['avatar_initials'],
        'login_at'        => date('Y-m-d H:i:s'),
    ];
    // Perbarui CSRF token setelah login
    $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));

    add_audit_log(
        $pdo,
        (int)$user['id'],
        $user['name'] . ' (' . ucfirst($user['role']) . ')',
        'LOGIN',
        'user',
        (int)$user['id'],
        'Berhasil masuk ke Portal Pengelola kama.yk.'
    );

    return ['ok' => true, 'user' => $_SESSION['user']];
}

/**
 * Proses logout aman.
 */
function logout_user(PDO $pdo): void
{
    $user = current_user();
    if ($user) {
        add_audit_log(
            $pdo,
            (int)$user['id'],
            $user['name'],
            'LOGOUT',
            'user',
            (int)$user['id'],
            'Keluar dari sesi Portal Pengelola.'
        );
    }
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }
    session_destroy();
}
