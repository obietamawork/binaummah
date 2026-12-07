<?php
/**
 * Midtrans Credential Ping Endpoint
 * Tujuan: Menguji apakah server_key (dan environment) valid tanpa membuat transaksi baru.
 * Metode: GET status atas order_id random -> harus 404 jika kredensial benar.
 * Interpretasi:
 *   404 => VALID (auth sukses, order id tidak ada)
 *   401 => INVALID (server_key/env mismatch / merchant belum live)
 *   403 => Mungkin channel / akses dibatasi (cek dashboard)
 *   200 => VALID (jarang; order kebetulan ada)
 * Token param: ?token=... memakai salah satu: DEBUG_ENDPOINT_TOKEN | TOKEN_OVERRIDE | DEBUG_TOKEN
 */

require_once __DIR__ . '/../_env_bootstrap.php'; // load .env & composer
// Pastikan Database class tersedia sebelum MidtransConfig::init()
$dbFile = PROJECT_ROOT . '/application/config/Database.php';
if (is_readable($dbFile)) require_once $dbFile;
require_once __DIR__ . '/../../../application/pembayaran/midtrans/MidtransConfig.php';

use Pembayaran\Midtrans\MidtransConfig;

header('Content-Type: application/json');

$tokenEnv = getenv('DEBUG_ENDPOINT_TOKEN') ?: (getenv('TOKEN_OVERRIDE') ?: getenv('DEBUG_TOKEN'));
$provided = $_GET['token'] ?? ($_SERVER['HTTP_X_DEBUG_TOKEN'] ?? '');
if (!$tokenEnv || !$provided || !hash_equals($tokenEnv, $provided)) {
    http_response_code(401);
    echo json_encode([
        'success'=>false,
        'message'=>'Unauthorized',
        'hint'=>'Pastikan ?token= cocok dengan DEBUG_ENDPOINT_TOKEN atau TOKEN_OVERRIDE di .env'
    ]);
    exit;
}

try {
    MidtransConfig::init();
} catch (\Exception $e) {
    http_response_code(500);
    echo json_encode(['success'=>false,'message'=>'Init gagal','error'=>$e->getMessage()]);
    exit;
}

$cfg = method_exists('Pembayaran\\Midtrans\\MidtransConfig','debugInfo') ? MidtransConfig::debugInfo() : [];

// Bangun URL status langsung via cURL supaya kita dapat status HTTP mentah.
$base = MidtransConfig::isProduction() ? 'https://api.midtrans.com/v2/' : 'https://api.sandbox.midtrans.com/v2/';
$orderId = 'PINGTEST-' . date('YmdHis') . '-' . substr(bin2hex(random_bytes(6)),0,12);
$url = $base . $orderId . '/status';

$serverKey = MidtransConfig::serverKey();

$ch = curl_init($url);
curl_setopt_array($ch,[
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HEADER => true,
    CURLOPT_HTTPHEADER => [
        'Accept: application/json',
        'Content-Type: application/json'
    ],
    CURLOPT_USERPWD => $serverKey . ':' ,
    CURLOPT_TIMEOUT => 15,
]);
$raw = curl_exec($ch);
$err = curl_error($ch);
$info = curl_getinfo($ch);
curl_close($ch);

$httpCode = $info['http_code'] ?? 0;
$headerSize = $info['header_size'] ?? 0;
$headersRaw = substr($raw,0,$headerSize);
$bodyRaw = substr($raw,$headerSize);

// Potong body kalau terlalu panjang
if (strlen($bodyRaw) > 2000) {
    $bodyDisplay = substr($bodyRaw,0,2000) . '...truncated';
} else {
    $bodyDisplay = $bodyRaw;
}

$credentialStatus = 'unknown';
$explanation = '';
switch ($httpCode) {
    case 404:
        $credentialStatus = 'valid';
        $explanation = 'Kredensial diterima (auth OK), order id memang tidak ditemukan (ini yang kita harapkan untuk test).';
        break;
    case 401:
        $credentialStatus = 'invalid';
        $explanation = 'Midtrans menolak kredensial: periksa server_key cocok environment & channel sudah diaktifkan (Production vs Sandbox).';
        break;
    case 403:
        $credentialStatus = 'maybe';
        $explanation = '403: kemungkinan kredensial benar tetapi akses channel / fitur belum diaktifkan atau ada pembatasan. Cek dashboard Midtrans.';
        break;
    case 200:
        $credentialStatus = 'valid';
        $explanation = 'Order kebetulan ada / sistem mengembalikan data; kredensial valid.';
        break;
    default:
        $credentialStatus = ($httpCode >= 500 ? 'unknown' : 'maybe');
        $explanation = 'HTTP code tidak umum untuk ping ini. Interpretasi manual diperlukan.';
}

echo json_encode([
    'success'=>true,
    'environment'=> MidtransConfig::isProduction() ? 'production' : 'sandbox',
    'order_id_test'=>$orderId,
    'http_code'=>$httpCode,
    'credential_status'=>$credentialStatus,
    'explanation'=>$explanation,
    'curl_error'=>$err ?: null,
    'midtrans_body'=> json_decode($bodyRaw,true) ?: $bodyDisplay,
    'midtrans_headers'=> $headersRaw,
    'config_debug'=>$cfg,
]);
