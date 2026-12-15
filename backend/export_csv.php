<?php
/**
 * Ekspor CSV Katalog Menu & Audit Log (terproteksi autentikasi)
 */
require_once __DIR__ . '/../includes/auth.php';

require_auth();
$pdo = db();
$type = $_GET['type'] ?? 'menu';

if ($type === 'audit') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="kama_yk_audit_log_' . date('Ymd_His') . '.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['ID', 'Waktu', 'Aktor', 'Aksi', 'Entitas', 'Deskripsi']);
    $rows = $pdo->query('SELECT id, created_at, actor_label, action_type, entity_type, description FROM audit_logs ORDER BY id DESC LIMIT 500')->fetchAll();
    foreach ($rows as $r) {
        fputcsv($out, [$r['id'], $r['created_at'], $r['actor_label'], $r['action_type'], $r['entity_type'], $r['description']]);
    }
    fclose($out);
    exit;
}

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="kama_yk_katalog_menu_' . date('Ymd_His') . '.csv"');
$out = fopen('php://output', 'w');
fputcsv($out, ['SKU', 'Nama Menu', 'Kategori', 'Harga (Rp)', 'Tersedia', 'Status Approval', 'Komposisi']);
$rows = $pdo->query(
    "SELECT p.sku, p.name, c.name AS category_name, p.price, p.is_price_confirmed, p.is_available, p.approval_status, p.description
     FROM products p JOIN menu_categories c ON c.id = p.category_id
     WHERE p.is_active = 1 ORDER BY c.sort_order ASC, p.id ASC"
)->fetchAll();
foreach ($rows as $r) {
    $harga = ($r['price'] !== null && (int)$r['is_price_confirmed'] === 1) ? $r['price'] : 'Konfirmasi di Bar';
    fputcsv($out, [$r['sku'], $r['name'], $r['category_name'], $harga, $r['is_available'] ? 'Tersedia' : 'Habis', $r['approval_status'], $r['description']]);
}
fclose($out);
exit;
