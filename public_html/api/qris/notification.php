<?php
/**
 * Midtrans Webhook Notification Handler (Unified for QRIS / GoPay / VA)
 * This endpoint validates signature and updates qris_log + donasi tables.
 * Reuses qris_log for all Midtrans-origin transactions (improvement: split tables later if needed).
 */
require_once __DIR__ . '/../../../application/config/Database.php';
require_once __DIR__ . '/../../../vendor/autoload.php';
require_once __DIR__ . '/../../../application/pembayaran/midtrans/MidtransConfig.php';

use Pembayaran\Midtrans\MidtransConfig;

header('Content-Type: application/json');
if ($_SERVER['REQUEST_METHOD']!=='POST') { http_response_code(405); echo 'Method Not Allowed'; exit; }

// Basic IP allowlist (Midtrans documented outbound IPs). Adjust as needed if Midtrans updates.
// Source: https://docs.midtrans.com/ (ensure to keep updated).
// TODO: Replace with official Midtrans notification IPs; current placeholders are broad.
$allowedIps = [
    '103.208.23.0/24',
    '35.240.0.0/13',
];

/**
 * Check if an IP is in allowed CIDR list.
 */
function ip_in_cidrs($ip, array $cidrs){
    if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) === false) return false;
    $longIp = ip2long($ip);
    foreach($cidrs as $cidr){
        if (strpos($cidr,'/') === false) { if ($ip === $cidr) return true; continue; }
        list($subnet,$mask) = explode('/', $cidr, 2);
        if (filter_var($subnet, FILTER_VALIDATE_IP) === false) continue;
        $mask = (int)$mask;
        $subnetLong = ip2long($subnet);
        $maskLong = -1 << (32 - $mask);
        if (($longIp & $maskLong) === ($subnetLong & $maskLong)) return true;
    }
    return false;
}

// Resolve client IP (consider proxy headers) and apply allowlist only in production
$remoteIp = $_SERVER['REMOTE_ADDR'] ?? '';
// If behind proxy (e.g., ngrok), trust first IP in X-Forwarded-For for logging only
$xff = isset($_SERVER['HTTP_X_FORWARDED_FOR']) ? explode(',', $_SERVER['HTTP_X_FORWARDED_FOR']) : [];
$xffIp = $xff ? trim($xff[0]) : '';
// Apply IP allowlist strictly in production only if explicitly enabled by env flag; skip otherwise
MidtransConfig::init();
$isProd = MidtransConfig::isProduction();
$host = $_SERVER['HTTP_HOST'] ?? '';
$isDevHost = preg_match('/(localhost|ngrok)/i', $host) === 1;
// Enable strict IP blocking only if MIDTRANS_NOTIFY_IP_STRICT=1|true|yes
$enforceIp = false;
$envStrict = getenv('MIDTRANS_NOTIFY_IP_STRICT');
if ($envStrict !== false) { $enforceIp = in_array(strtolower($envStrict), ['1','true','yes'], true); }
if ($isProd && !$isDevHost && $enforceIp) {
    $ipToCheck = filter_var($xffIp, FILTER_VALIDATE_IP) ? $xffIp : $remoteIp;
    if ($ipToCheck && !ip_in_cidrs($ipToCheck, $allowedIps)) {
        @error_log('['.date('Y-m-d H:i:s').'] MIDTRANS_NOTIFY blocked IP '.$ipToCheck."\n",3,__DIR__.'/../../../logs/security.log');
        http_response_code(403);
        echo json_encode(['success'=>false]);
        exit;
    }
} else if ($isProd && !$isDevHost) {
    // Log-only in production by default to avoid missing legit Midtrans IPs
    $ipToCheck = filter_var($xffIp, FILTER_VALIDATE_IP) ? $xffIp : $remoteIp;
    if ($ipToCheck && !ip_in_cidrs($ipToCheck, $allowedIps)) {
        @error_log('['.date('Y-m-d H:i:s').'] MIDTRANS_NOTIFY ip_not_in_allowlist (log-only) '.$ipToCheck."\n",3,__DIR__.'/../../../logs/security.log');
    }
}

$raw = file_get_contents('php://input');
$body = json_decode($raw,true);
if(!$body){
    sec_log_notify('Invalid JSON payload');
    // Always 200 to avoid Midtrans retry storm
    echo json_encode(['success'=>false,'message'=>'invalid_json']);
    exit;
}

function sec_log_notify($m){ @error_log('['.date('Y-m-d H:i:s').'] MIDTRANS_NOTIFY '.$m."\n",3,__DIR__.'/../../../logs/security.log'); }

function donasi_log($event, $data = []){
    $file = __DIR__ . '/../../../logs/donasi.log';
    $safe = [ 'ts'=>date('Y-m-d H:i:s'), 'event'=>$event ];
    foreach ($data as $k=>$v) {
        if (in_array($k, ['nomor_whatsapp','phone','token','signature','raw','payload'], true)) continue;
        $safe[$k] = $v;
    }
    @file_put_contents($file, json_encode($safe, JSON_UNESCAPED_SLASHES)."\n", FILE_APPEND | LOCK_EX);
}

// Midtrans config already initialized above

$orderId = $body['order_id'] ?? '';
$statusCode = $body['status_code'] ?? '';
$grossAmount = $body['gross_amount'] ?? '';
$signature = $body['signature_key'] ?? '';

// Validate signature
$expected = hash('sha512', $orderId.$statusCode.$grossAmount.\Midtrans\Config::$serverKey);
if (!hash_equals($expected,$signature)) {
    sec_log_notify('Invalid signature for order '.$orderId.' status_code='.$statusCode.' amount='.$grossAmount);
    donasi_log('notify_invalid_signature', ['order_id'=>$orderId,'status_code'=>$statusCode]);
    echo json_encode(['success'=>false,'message'=>'invalid_signature']);
    exit;
}

$transactionStatus = $body['transaction_status'] ?? '';
// Prepare raw payload JSON for storage
$rawPayload = $raw;

try {
    $db = Database::getInstance()->getConnection();
    $st = $db->prepare("SELECT id_transaksi,status,nominal,program_donasi_id FROM qris_log WHERE id_transaksi=? LIMIT 1");
    $st->execute([$orderId]);
    $row = $st->fetch(PDO::FETCH_ASSOC);
    if(!$row){
        sec_log_notify('Order not found in qris_log: '.$orderId);
        donasi_log('notify_order_missing', ['order_id'=>$orderId]);
        echo json_encode(['success'=>false,'message'=>'order_not_found']);
        exit;
    }
    $current = $row['status'];
    if ($current !== 'pending') {
    echo json_encode(['success'=>true,'message'=>'already_final']);
        exit;
    }

    $finalized = false;
    // Try to store raw notification payload if column exists
    try {
        $hasNotif = false; $hasLast = false;
        $c1 = $db->query("SHOW COLUMNS FROM qris_log LIKE 'notification_payload'"); if($c1 && $c1->fetch()) $hasNotif=true;
        $c2 = $db->query("SHOW COLUMNS FROM qris_log LIKE 'last_status'"); if($c2 && $c2->fetch()) $hasLast=true;
        if ($hasNotif || $hasLast) {
            $upd = [];
            $params = [];
            if ($hasNotif) { $upd[] = 'notification_payload=?'; $params[] = $rawPayload; }
            if ($hasLast) { $upd[] = 'last_status=?'; $params[] = $transactionStatus; }
            if ($upd) {
                $sql = 'UPDATE qris_log SET '.implode(',', $upd).' WHERE id_transaksi=?';
                $params[] = $orderId;
                $u = $db->prepare($sql); $u->execute($params);
            }
        }
    } catch(\Exception $e) { /* ignore */ }
    if (in_array($transactionStatus,['settlement','capture'])) {
    $upd = $db->prepare("UPDATE qris_log SET status='berhasil', waktu=NOW() WHERE id_transaksi=? AND status='pending'");
        $upd->execute([$orderId]);
        $finalized = true;
        // Sinkron ke donasi (nomor_referensi = orderId) jika ada
        $dUpd = $db->prepare("UPDATE donasi SET status_donasi='berhasil', tanggal_verifikasi=NOW(), tanggal_gagal=NULL, alasan_gagal=NULL WHERE nomor_referensi=? AND status_donasi='menunggu'");
        $dUpd->execute([$orderId]);
        sec_log_notify('Finalized SUCCESS order='.$orderId);
        donasi_log('donasi_final_success', ['order_id'=>$orderId]);
    } elseif (in_array($transactionStatus,['expire','cancel','deny','failure'])) {
    $upd = $db->prepare("UPDATE qris_log SET status='gagal', waktu=NOW() WHERE id_transaksi=? AND status='pending'");
        $upd->execute([$orderId]);
        $finalized = true;
        $dUpd = $db->prepare("UPDATE donasi SET status_donasi='gagal', tanggal_gagal=NOW(), alasan_gagal=COALESCE(alasan_gagal, CONCAT('Midtrans: ', ?)) WHERE nomor_referensi=? AND status_donasi='menunggu'");
        $dUpd->execute([$transactionStatus, $orderId]);
        sec_log_notify('Finalized FAIL('.$transactionStatus.') order='.$orderId);
        donasi_log('donasi_final_fail', ['order_id'=>$orderId,'reason'=>$transactionStatus]);
    }

    echo json_encode(['success'=>true,'finalized'=>$finalized]);
}
catch(\Exception $e){
    sec_log_notify('Exception: '.$e->getMessage());
    http_response_code(500);
    echo json_encode(['success'=>false]);
}
