<?php
/**
 * Backend Endpoint JSON AJAX untuk KAMA AI Chatbot & Simulator Admin
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/ai_service.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Metode tidak diizinkan.']);
    exit;
}

$raw = file_get_contents('php://input');
$payload = json_decode($raw ?: '{}', true);
if (!is_array($payload)) {
    $payload = $_POST;
}

$token = $payload['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
if (!verify_csrf(is_string($token) ? $token : '')) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'error' => 'Token keamanan (CSRF) tidak valid. Muat ulang halaman.']);
    exit;
}

$question = trim((string)($payload['question'] ?? ''));
$isSimulator = !empty($payload['simulator']);
if ($isSimulator) {
    require_auth(true);
}

$pdo = db();
$sessionId = session_id() ?: 'api-session';
$result = kama_ai_answer($pdo, $question, $sessionId, !$isSimulator);

if (!$result['ok']) {
    http_response_code(422);
}
echo json_encode($result, JSON_UNESCAPED_UNICODE);
