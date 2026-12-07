<?php
// Define project root (parent of public_html)
if (!defined('PROJECT_ROOT')) {
    define('PROJECT_ROOT', dirname(__DIR__));
}
require_once PROJECT_ROOT . '/application/helpers/SessionHelper.php';
require_once PROJECT_ROOT . '/application/helpers/UrlHelper.php';
require_once PROJECT_ROOT . '/application/helpers/SecureAssetHelper.php';
/**
 * Secure Asset Delivery System
 * - Memvalidasi URL bertanda tangan (asset|exp|sig)
 * - Melindungi CSS/JS private dari akses langsung
 * - Menyediakan endpoint SSE (action=sse)
 */

// Start session untuk validasi (DRY)
ensure_session_started();

// Check autentikasi admin - Skip untuk development
$bypassAuth = true; // Set false untuk production
if (!$bypassAuth) {
    enforce_admin_authenticated();
}

// Handle SSE endpoint lebih dulu
if (isset($_GET['action']) && $_GET['action'] === 'sse') {
    handleSSE();
    exit;
}

// ============================================================================
// 1) Validasi permintaan asset bertanda tangan
// ============================================================================
// Parameter baru: asset (relative path), exp, sig
$assetParam = isset($_GET['asset']) ? (string)$_GET['asset'] : '';
$expParam   = isset($_GET['exp'])   ? (int)$_GET['exp']   : 0;
$sigParam   = isset($_GET['sig'])   ? (string)$_GET['sig'] : '';

// Sanitasi ringan terhadap asset path: hanya karakter aman dan '/'
$asset = preg_replace('/[^a-zA-Z0-9\-_.\/]/', '', $assetParam);
$asset = ltrim($asset, '/');
while (strpos($asset, '..') !== false) { $asset = str_replace('..', '', $asset); }

if ($asset === '' || $expParam <= time() || $sigParam === '') {
    header('HTTP/1.1 403 Forbidden');
    exit('Access Denied');
}

// Rekonstruksi HMAC yang digunakan pada SecureAssetHelper: data = "asset|exp|session_id"
$secret = csrf_token();
$data   = $asset . '|' . $expParam . '|' . session_id();
$raw    = hash_hmac('sha256', $data, $secret, true);
$calcSig = rtrim(strtr(base64_encode($raw), '+/', '-_'), '=');

if (!hash_equals($calcSig, $sigParam)) {
    header('HTTP/1.1 403 Forbidden');
    exit('Invalid Signature');
}

// ============================================================================
// 2) Resolusi path file fisik
// ============================================================================
// Semua asset pribadi disajikan dari assets/js/private/ (mendukung subdirektori)
$privateBase = __DIR__ . '/assets/js/private/';
$filePath = realpath($privateBase . str_replace(['\\'], ['/' ], $asset));

// Pastikan path final tetap berada di dalam base directory (anti traversal)
if ($filePath === false || strpos($filePath, realpath($privateBase)) !== 0) {
    header('HTTP/1.1 404 Not Found');
    exit('File Not Found');
}

if (!file_exists($filePath) || !is_readable($filePath)) {
    header('HTTP/1.1 404 Not Found');
    exit('File Not Found');
}

// ============================================================================
// 3) Tentukan Content-Type berdasarkan ekstensi file
// ============================================================================
$ext = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
$contentType = 'application/octet-stream';
switch ($ext) {
    case 'js':
        $contentType = 'application/javascript';
        break;
    case 'css':
        $contentType = 'text/css';
        break;
    case 'map':
        $contentType = 'application/json';
        break;
}

// ============================================================================
// 4) Security headers & Caching
// ============================================================================
header('Content-Type: ' . $contentType);
header('Cache-Control: private, max-age=3600'); // Cache 1 jam untuk admin
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('X-XSS-Protection: 1; mode=block');
header('Referrer-Policy: strict-origin-when-cross-origin');

header('Last-Modified: ' . gmdate('D, d M Y H:i:s', filemtime($filePath)) . ' GMT');
header('ETag: "' . md5_file($filePath) . '"');

if (isset($_SERVER['HTTP_IF_NONE_MATCH'])) {
    $etag = trim($_SERVER['HTTP_IF_NONE_MATCH'], '"');
    if ($etag === md5_file($filePath)) {
        header('HTTP/1.1 304 Not Modified');
        exit();
    }
}

// ============================================================================
// 5) Logging akses (opsional)
// ============================================================================
$logEntry = date('Y-m-d H:i:s') . ' - Admin: ' . ($_SESSION['admin_username'] ?? 'unknown') .
           ' - Accessed: ' . $asset . ' - IP: ' . ($_SERVER['REMOTE_ADDR'] ?? 'unknown') . "\n";
@file_put_contents(PROJECT_ROOT . '/logs/asset-access.log', $logEntry, FILE_APPEND | LOCK_EX);

// ============================================================================
// 6) Output konten file (dengan watermark ringan untuk JS/CSS)
// ============================================================================
$content = file_get_contents($filePath);
if ($ext === 'css') {
    $content = "/* PROTECTED ADMIN CSS - BMT BINA UMMAH */\n" . $content;
} elseif ($ext === 'js') {
    $content = "/* PROTECTED ADMIN JS - BMT BINA UMMAH - Session: " . session_id() . " */\n" . $content;
}

if (strpos($_SERVER['HTTP_ACCEPT_ENCODING'] ?? '', 'gzip') !== false) {
    header('Content-Encoding: gzip');
    echo gzencode($content, 6);
} else {
    echo $content;
}

if (ob_get_level()) {
    ob_end_flush();
}

// ============================================================================
// SSE helpers (tetap di bagian bawah file)
// ============================================================================
/**
 * Handle SSE (Server-Sent Events) for real-time notifications
 */
function handleSSE() {
    header('Content-Type: text/event-stream');
    header('Cache-Control: no-cache');
    header('Connection: keep-alive');
    header('X-Accel-Buffering: no');

    set_time_limit(0);
    ignore_user_abort(true);

    $type = $_GET['type'] ?? 'default';

    while (true) {
        if (connection_aborted()) { break; }

        switch ($type) {
            case 'documentation':
                sendDocumentationData();
                break;
            case 'donation':
                sendDonationData();
                break;
            case 'qris':
                sendQrisData();
                break;
            default:
                sendDefaultData();
                break;
        }

        if (ob_get_level()) { ob_flush(); }
        flush();
        sleep(5);
    }
}

function sendDocumentationData() {
    $data = [
        'type' => 'documentation_stats',
        'totalDocumentations' => rand(10, 20),
        'publishedCount' => rand(5, 15),
        'timestamp' => date('Y-m-d H:i:s'),
    ];
    echo 'data: ' . json_encode($data) . "\n\n";
}

function sendDonationData() {
    $data = [
        'type' => 'donation_update',
        'totalAmount' => rand(1000000, 5000000),
        'donorCount' => rand(50, 200),
        'timestamp' => date('Y-m-d H:i:s'),
    ];
    echo 'data: ' . json_encode($data) . "\n\n";
}

function sendQrisData() {
    $data = [
        'type' => 'qris_transaction',
        'transactionCount' => rand(10, 50),
        'totalAmount' => rand(100000, 1000000),
        'timestamp' => date('Y-m-d H:i:s'),
    ];
    echo 'data: ' . json_encode($data) . "\n\n";
}

function sendDefaultData() {
    $data = [
        'type' => 'general_update',
        'timestamp' => date('Y-m-d H:i:s'),
        'message' => 'System running normally',
    ];
    echo 'data: ' . json_encode($data) . "\n\n";
}
?>
