<?php
/**
 * F-08: Dynamic QR Code Redirector & Scan Counter
 */
require_once __DIR__ . '/includes/auth.php';

$pdo = db();
$tableCode = trim((string)($_GET['table'] ?? ''));

if ($tableCode !== '') {
    $stmt = $pdo->prepare("SELECT * FROM qr_codes WHERE table_code = :code AND status = 'active' LIMIT 1");
    $stmt->execute([':code' => $tableCode]);
    $qr = $stmt->fetch();

    if ($qr) {
        $upd = $pdo->prepare('UPDATE qr_codes SET scan_count = scan_count + 1 WHERE id = :id');
        $upd->execute([':id' => $qr['id']]);
        $_SESSION['qr_table'] = $qr;

        $target = match ($qr['target_route']) {
            'menu' => 'menu.php?table=' . urlencode($qr['table_code']),
            'chat' => 'chat.php?table=' . urlencode($qr['table_code']),
            default => 'index.php?table=' . urlencode($qr['table_code']),
        };
        redirect_to($target);
    }
}

redirect_to('index.php');
