<?php
/**
 * Handler Logout Aman (POST dengan CSRF; fallback redirect aman jika GET)
 */
require_once __DIR__ . '/includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    logout_user(db());
    session_start();
    set_flash('success', 'Anda telah keluar dari Portal Pengelola kama.yk.');
}
redirect_to('login.php');
