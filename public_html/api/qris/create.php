<?php
/**
 * Create Dynamic QRIS (GoPay Acquirer) via Midtrans Core API
 * Security:
 *  - CSRF (reuse session token approach)
 *  - Rate limiting by session
 *  - Input validation
 *  - Prevent open redirect / injection
 */
require_once __DIR__ . '/../_env_bootstrap.php';
require_once __DIR__ . '/../../../application/config/Database.php';
require_once __DIR__ . '/../../../application/helpers/SessionHelper.php';
require_once __DIR__ . '/../../../vendor/autoload.php';
require_once __DIR__ . '/../../../application/pembayaran/midtrans/MidtransConfig.php';

use Pembayaran\Midtrans\MidtransConfig;

header('Content-Type: application/json');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, X-CSRF-Token');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { exit(0); }

function json_error($code, $msg, $extra=[]) {
    http_response_code($code);
    $out = ['success'=>false,'message'=>$msg];
    if ($extra) $out['meta']=$extra;
    echo json_encode($out);
    exit;
}

function sec_log_qris($m){
    @error_log('['.date('Y-m-d H:i:s').'] QRIS_CREATE '.$m."\n",3,__DIR__.'/../../../logs/security.log');
}

function donasi_log($event, $data = []){
    $file = __DIR__ . '/../../../logs/donasi.log';
    $safe = [
        'ts' => date('Y-m-d H:i:s'),
        'event' => $event
    ];
    foreach ($data as $k=>$v) {
        // avoid sensitive fields
        if (in_array($k, ['nomor_whatsapp','wa','phone','token','signature','raw','payload'], true)) continue;
        $safe[$k] = $v;
    }
    @file_put_contents($file, json_encode($safe, JSON_UNESCAPED_SLASHES)."\n", FILE_APPEND | LOCK_EX);
}

if (strcasecmp($_SERVER['REQUEST_METHOD'],'POST')!==0) json_error(405,'Method Not Allowed');
$token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($_POST['csrf_token'] ?? '');
ensure_session_started();
// CSRF validation with graceful seeding fallback (mirrors donation-modal logic)
if (!validate_csrf_token($token)) {
    $cookieToken = $_COOKIE['XSRF-TOKEN'] ?? '';
    // Fallback 1: seed if session empty & token provided
    if (empty($_SESSION['csrf_token']) && !empty($token)) {
        $_SESSION['csrf_token'] = $token;
    } elseif (!empty($token) && !empty($cookieToken) && hash_equals($token, $cookieToken)) {
        // Fallback 2: double-submit cookie pattern
        $_SESSION['csrf_token'] = $cookieToken;
    } elseif (!empty($_SESSION['csrf_token']) && !empty($cookieToken) && hash_equals($cookieToken, $_SESSION['csrf_token'])) {
        // Fallback 3: cookie matches existing session token
        // accept silently
    } else {
        // Log diagnostic (masked) and fail
        $mask = function($s){ $s=(string)$s; $l=strlen($s); if($l<=8) return $l?str_repeat('*',$l):'empty'; return substr($s,0,4).str_repeat('*',max(0,$l-8)).substr($s,-4); };
        sec_log_qris('CSRF fail create.php ip='.( $_SERVER['REMOTE_ADDR'] ?? 'na').' provided='.$mask($token).' sess='.$mask($_SESSION['csrf_token']??'').' cookie='.$mask($cookieToken));
        json_error(403,'CSRF invalid');
    }
}

// Session rate limit bucket: 10 per 120s
function rl($key,$limit,$window){
    $now=time();
    if(!isset($_SESSION['rl'])) $_SESSION['rl']=[];
    if(!isset($_SESSION['rl'][$key])) $_SESSION['rl'][$key]=['s'=>$now,'c'=>0];
    $b=&$_SESSION['rl'][$key];
    if(($now-$b['s'])>$window){ $b=['s'=>$now,'c'=>0]; }
    if(++$b['c']>$limit){ json_error(429,'Terlalu banyak permintaan',['retry_after'=>$b['s']+$window-$now]); }
}
rl('qris_create',10,120);

$raw = file_get_contents('php://input');
$data = json_decode($raw,true) ?: $_POST;

$required = ['program_donasi_id','nominal','nama_lengkap','nomor_whatsapp'];
foreach($required as $r){ if(!isset($data[$r])) json_error(400,"Field $r diperlukan"); }
$programId = (int)$data['program_donasi_id'];
$nominal   = (int)$data['nominal'];
$namaRaw   = (string)$data['nama_lengkap'];
$nama      = trim($namaRaw);
$waRaw     = preg_replace('/[^0-9]/','',(string)$data['nomor_whatsapp']);
// Optional fields (for pesan dan doa + anonim)
$pesanDoa  = isset($data['pesan_doa']) ? trim((string)$data['pesan_doa']) : '';
if (mb_strlen($pesanDoa) > 500) { $pesanDoa = mb_substr($pesanDoa, 0, 500); }
$anonim    = isset($data['anonim']) ? (int)$data['anonim'] : 0;
$anonim    = ($anonim === 1) ? 1 : 0;
// Name validation (similar to donation-modal)
if (mb_strlen($nama) < 2 || mb_strlen($nama) > 50) json_error(400,'Nama tidak valid');
if (!preg_match('/^[\p{L}0-9 .\'"\-]{2,50}$/u',$nama)) json_error(400,'Nama mengandung karakter tidak valid');
// WA validation
if (strlen($waRaw) < 10 || strlen($waRaw) > 15) json_error(400,'Nomor WA tidak valid');
if (!(strpos($waRaw,'62')===0 || strpos($waRaw,'08')===0)) json_error(400,'Nomor WA harus diawali 62 atau 08');
if ($nominal < 1000) json_error(400,'Nominal terlalu kecil');

try {
    $db = Database::getInstance()->getConnection();
    // Pastikan program aktif
    $st = $db->prepare("SELECT id FROM program_donasi WHERE id=? AND status='aktif'");
    $st->execute([$programId]);
    if(!$st->fetch()) json_error(404,'Program tidak ditemukan / nonaktif');

    // Pastikan metode qris_dinamis (id=2) aktif + relasi qris_dinamis aktif
    $m = $db->prepare("SELECT mp.id, mp.status mp_status, qd.status qd_status FROM metode_pembayaran mp LEFT JOIN qris_dinamis qd ON mp.type_table='qris_dinamis' AND mp.type_id=qd.id WHERE mp.id=2 LIMIT 1");
    $m->execute();
    $mr = $m->fetch(PDO::FETCH_ASSOC);
    if(!$mr || $mr['mp_status']!=='aktif' || $mr['qd_status']!=='aktif') json_error(400,'Metode QRIS dinamis nonaktif');

    MidtransConfig::init();
    if (!MidtransConfig::isProduction() && (getenv('MIDTRANS_ENV')==='production')) {
        sec_log_qris('WARNING qris create env mismatch isProduction=false MIDTRANS_ENV='.getenv('MIDTRANS_ENV'));
    }
    // Quick sanity: block if dummy keys still present
    if (strpos(MidtransConfig::serverKey(), 'CHANGE_SERVER_KEY') === 0) {
        json_error(500,'Midtrans server key belum dikonfigurasi');
    }

    $orderId = 'QRIS-' . date('YmdHis') . '-' . strtoupper(bin2hex(random_bytes(4)));
    donasi_log('qris_create_init', ['order_id'=>$orderId,'program_id'=>$programId,'amount'=>$nominal]);

    $payload = [
        'payment_type' => 'qris',
        'transaction_details' => [
            'order_id' => $orderId,
            'gross_amount' => $nominal,
        ],
        'qris' => [ 'acquirer' => 'gopay' ],
        'custom_expiry' => [
            'order_time' => date('Y-m-d H:i:s O'),
            'expiry_duration' => 15,
            'unit' => 'minute'
        ]
    ];

    try {
        $resp = \Midtrans\CoreApi::charge($payload);
    } catch (\Exception $midEx) {
        $dbg = method_exists('Pembayaran\\Midtrans\\MidtransConfig','debugInfo') ? MidtransConfig::debugInfo() : [];
        $errMsg = $midEx->getMessage();
        sec_log_qris('Midtrans charge exception: '.$errMsg.' cfg='.json_encode($dbg));
        // Channel belum aktif (402)
        if (stripos($errMsg,'402')!==false || stripos($errMsg,'Payment channel is not activated')!==false) {
            json_error(400,'Channel QRIS / GoPay QR belum diaktifkan di Midtrans Production. Aktifkan channel (QRIS Dynamic) di dashboard kemudian coba lagi.', ['midtrans'=>'channel_inactive']);
        }
        $isLocal = in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1','::1']);
        $hint = '';
        if (stripos($errMsg,'401') !== false || stripos($errMsg,'Unknown Merchant') !== false) {
            $hint = ' (cek apakah kunci sandbox dipakai & isProduction=false)';
        }
        if ($isLocal && (isset($_GET['debug']) || isset($_POST['debug']))) {
            json_error(500,'Midtrans error: '.$errMsg.$hint, ['midtrans_debug'=>$dbg]);
        }
        json_error(500,'Server error');
    }
    $respJson = json_encode($resp, JSON_UNESCAPED_SLASHES);

    // Midtrans responses have evolved:
    // 1) Older:  resp->qris->qr_string / qr_image_url
    // 2) Current: top-level qr_string, actions[ generate-qr-code | generate-qr-code-v2 ] provide URL
    // 3) Some variants: qr_url or qr_image_url nested or top-level
    $qrString = null; $qrImage = null; $qrActionUrl = null;
    if (isset($resp->qris) && (isset($resp->qris->qr_string) || isset($resp->qris->qr_url) || isset($resp->qris->qr_image_url))) {
        $qrString = $resp->qris->qr_string ?? ($resp->qris->qr_url ?? null);
        $qrImage  = $resp->qris->qr_image_url ?? ($resp->qris->qr_url ?? null);
    }
    // Top-level fallbacks
    if (!$qrString && isset($resp->qr_string)) $qrString = $resp->qr_string;
    if (!$qrImage && isset($resp->qr_image_url)) $qrImage = $resp->qr_image_url;
    if (!$qrImage && isset($resp->qr_url)) $qrImage = $resp->qr_url;
    // Actions array fallback
    if (isset($resp->actions) && is_array($resp->actions)) {
        foreach ($resp->actions as $a) {
            if (!isset($a->name)) continue;
            $n = (string)$a->name;
            if (($n === 'generate-qr-code' || $n === 'generate-qr-code-v2') && isset($a->url)) {
                $qrActionUrl = $a->url; // keep last generate-qr-code-v2 priority
            }
        }
    }
    if (!$qrImage && $qrActionUrl) $qrImage = $qrActionUrl;
    // Accept if at least we have qrString or an action URL (client can render via external <img src> or convert string to image)
    if (!$qrString && !$qrImage) {
        sec_log_qris('Midtrans response missing usable QR fields: '. $respJson);
        json_error(502,'Gagal memperoleh QR (Midtrans tidak mengembalikan qr_string)');
    }

    // Catat log awal (pending)
    // Deteksi apakah kolom raw_response sudah ada (future-proof)
    $hasRaw = false;
    try { $c = $db->query("SHOW COLUMNS FROM qris_log LIKE 'raw_response'"); if($c && $c->fetch()) $hasRaw=true; } catch(\Exception $e) {}
    if ($hasRaw) {
        $ins = $db->prepare("INSERT INTO qris_log (id_transaksi,waktu,program_donasi_id,nominal,fee,status,tanggal_dibuat, raw_response) VALUES (?,?,?,?,0,'pending',NOW(),?)");
    $ins->execute([$orderId, date('Y-m-d H:i:s'), $programId, $nominal, $respJson]);
    donasi_log('qris_log_inserted', ['order_id'=>$orderId,'status'=>'pending']);
    } else {
        $ins = $db->prepare("INSERT INTO qris_log (id_transaksi,waktu,program_donasi_id,nominal,fee,status,tanggal_dibuat) VALUES (?,?,?,?,0,'pending',NOW())");
    $ins->execute([$orderId, date('Y-m-d H:i:s'), $programId, $nominal]);
    donasi_log('qris_log_inserted', ['order_id'=>$orderId,'status'=>'pending']);
    }

    // Buat entri donasi pending (minimal info); donor detail akan bisa di-attach jika flow diperluas nanti.
    // Hanya jika belum ada (hindari duplikasi jika client retry create).
    $check = $db->prepare("SELECT id FROM donasi WHERE nomor_referensi=? LIMIT 1");
    $check->execute([$orderId]);
    if(!$check->fetch()) {
        $metodeId = 2; // ID metode_pembayaran untuk QRIS Dinamis sesuai dump
        // Cek apakah kolom pesan_doa tersedia (kompatibilitas skema lama)
        $hasPesan = false;
        try { $c = $db->query("SHOW COLUMNS FROM donasi LIKE 'pesan_doa'"); if($c && $c->fetch()) $hasPesan=true; } catch(\Exception $e) { $hasPesan=false; }
        if ($hasPesan) {
            $dIns = $db->prepare("INSERT INTO donasi (nomor_referensi, nama_lengkap, nomor_whatsapp, nominal_donasi, metode_pembayaran_id, program_donasi_id, pesan_doa, status_donasi, anonim, tanggal_dibuat) VALUES (?,?,?,?,?,?,?, 'menunggu', ?, NOW())");
            $dIns->execute([$orderId, $nama, $waRaw, $nominal, $metodeId, $programId, $pesanDoa, $anonim]);
            donasi_log('donasi_inserted', ['order_id'=>$orderId,'status'=>'menunggu','amount'=>$nominal,'program_id'=>$programId]);
        } else {
            $dIns = $db->prepare("INSERT INTO donasi (nomor_referensi, nama_lengkap, nomor_whatsapp, nominal_donasi, metode_pembayaran_id, program_donasi_id, status_donasi, anonim, tanggal_dibuat) VALUES (?,?,?,?,?,?, 'menunggu', ?, NOW())");
            $dIns->execute([$orderId, $nama, $waRaw, $nominal, $metodeId, $programId, $anonim]);
            donasi_log('donasi_inserted', ['order_id'=>$orderId,'status'=>'menunggu','amount'=>$nominal,'program_id'=>$programId]);
        }
    }

    // Mask WA for response to avoid leaking in logs/network captures
    $maskPhone = function($wa){ $wa = preg_replace('/[^0-9]/','', (string)$wa); $len = strlen($wa); if($len <= 6) return $len? str_repeat('*',$len):''; return substr($wa,0,4).str_repeat('*', max(0,$len-7)).substr($wa,-3); };

    echo json_encode([
        'success'=>true,
        'data'=>[
            'order_id'=>$orderId,
            'qr_string'=>$qrString,
            'qr_image_url'=>$qrImage,
            'amount'=>$nominal,
            'expires_at'=> date('c', time()+ (15*60)),
            'donor'=>[
                'nama_lengkap'=>$nama,
                'nomor_whatsapp'=>$maskPhone($waRaw)
            ]
        ]
    ]);
    donasi_log('qris_create_ok', ['order_id'=>$orderId,'amount'=>$nominal]);
}
catch(\Exception $e){
    sec_log_qris('Exception: '.$e->getMessage());
    donasi_log('qris_create_error', ['error'=>$e->getMessage()]);
    $isLocal = in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1','::1']);
    if ($isLocal && (isset($_GET['debug']) || isset($_POST['debug']))) {
        $dbg = method_exists('Pembayaran\\Midtrans\\MidtransConfig','debugInfo') ? MidtransConfig::debugInfo() : [];
        json_error(500,'Server error (Midtrans)', ['exception'=>$e->getMessage(),'config'=>$dbg]);
    }
    json_error(500,'Server error');
}
