<?php
/**
 * Konfigurasi Aplikasi & Pembaca Environment (.env)
 */

if (!function_exists('load_env_file')) {
    function load_env_file(string $path): void
    {
        if (!is_file($path)) {
            return;
        }
        $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if ($lines === false) {
            return;
        }
        foreach ($lines as $line) {
            $trimmed = trim($line);
            if ($trimmed === '' || str_starts_with($trimmed, '#')) {
                continue;
            }
            $pos = strpos($trimmed, '=');
            if ($pos === false) {
                continue;
            }
            $key = trim(substr($trimmed, 0, $pos));
            $val = trim(substr($trimmed, $pos + 1));
            $val = trim($val, "\"'");
            if ($key !== '' && !array_key_exists($key, $_ENV)) {
                $_ENV[$key] = $val;
            }
        }
    }
}

define('ROOT_PATH', dirname(__DIR__));
load_env_file(ROOT_PATH . '/.env');

date_default_timezone_set($_ENV['APP_TIMEZONE'] ?? 'Asia/Jakarta');

define('APP_NAME', $_ENV['APP_NAME'] ?? 'AI E-Service Terpadu kama.yk');
define('APP_BASE_URL', rtrim($_ENV['APP_BASE_URL'] ?? 'http://localhost/website_kampus', '/'));
define('APP_ENV', $_ENV['APP_ENV'] ?? 'local');
define('GEMINI_API_KEY', $_ENV['GEMINI_API_KEY'] ?? '');
define('GEMINI_MODEL', $_ENV['GEMINI_MODEL'] ?? 'gemini-3.5-flash-lite');
