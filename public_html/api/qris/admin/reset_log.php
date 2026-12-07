<?php
// Secure QRIS log reset endpoint
// Purpose: Truncate all data in qris_log so UI starts from zero
// Protections:
//  - POST only
//  - Superadmin role required
//  - CSRF token required (header X-CSRF-Token or POST csrf_token)
//  - Double confirmation string 'RESET_QRIS_LOG' in JSON/body or form data
//  - Rate limit: 1 use per 60s per session
//  - Audit log write to security.log

require_once __DIR__ . '/../../../../application/config/Database.php';
require_once __DIR__ . '/../../../../application/helpers/SessionHelper.php';

ensure_session_started();
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store, no-cache, must-revalidate');
header('Pragma: no-cache');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success'=>false,'message'=>'Method not allowed']);
    exit;
}

// AuthZ
$role = strtolower($_SESSION['user_role'] ?? '');
if (!in_array($role, ['superadmin','super_admin'], true)) {
    http_response_code(403);
    echo json_encode(['success'=>false,'message'=>'Forbidden']);
    exit;
}

// Rate limit simple
$k='__qris_reset_last';
if (isset($_SESSION[$k]) && (time() - (int)$_SESSION[$k]) < 60) {
    http_response_code(429);
    echo json_encode(['success'=>false,'message'=>'Terlalu sering. Coba lagi nanti']);
    exit;
}

// Parse input (JSON or form)
$raw = file_get_contents('php://input');
$data = [];
if ($raw) {
    $tmp = json_decode($raw, true);
    if (is_array($tmp)) { $data = $tmp; }
}
// Merge with POST fallback
foreach ($_POST as $kPost=>$vPost) { if ($vPost !== '' && !isset($data[$kPost])) $data[$kPost]=$vPost; }

$providedCsrf = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($data['csrf_token'] ?? '');
if (!validate_csrf_token($providedCsrf)) {
    http_response_code(400);
    echo json_encode(['success'=>false,'message'=>'CSRF token invalid']);
    exit;
}

$confirm = $data['confirm'] ?? '';
if ($confirm !== 'RESET_QRIS_LOG') {
    http_response_code(400);
    echo json_encode(['success'=>false,'message'=>'Konfirmasi salah. Kirim {"confirm":"RESET_QRIS_LOG"}']);
    exit;
}

try {
    $db = Database::getInstance()->getConnection();
    $count = (int)$db->query('SELECT COUNT(*) FROM qris_log')->fetchColumn();
    $db->exec('TRUNCATE TABLE qris_log');
    $_SESSION[$k] = time();

    // Audit log
    $logLine = sprintf("[%s] QRIS_LOG_RESET by user_id=%s role=%s removed=%d\n", date('Y-m-d H:i:s'), $_SESSION['user_id'] ?? 'unknown', $role, $count);
    $secLog = __DIR__ . '/../../../../logs/security.log';
    @file_put_contents($secLog, $logLine, FILE_APPEND);

    echo json_encode(['success'=>true,'message'=>'QRIS log dikosongkan','removed'=>$count]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success'=>false,'message'=>'Gagal mengosongkan log']);
}
