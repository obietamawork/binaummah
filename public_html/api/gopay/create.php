<?php
/**
 * Create GoPay e-wallet charge via Midtrans Core API (NOT QRIS, direct e-wallet)
 * Purpose: Credential/channel test alternative to QRIS dynamic.
 * Notes:
 *  - Requires GoPay channel active in Midtrans dashboard (Production or Sandbox)
 *  - Returns actions (deeplink/qr) depending on device & Midtrans response
 */
// Bootstrap env & autoload (ensures MIDTRANS_ENV loaded)
require_once __DIR__ . '/../_env_bootstrap.php';
require_once __DIR__ . '/../../../application/config/Database.php';
require_once __DIR__ . '/../../../application/helpers/SessionHelper.php';
require_once __DIR__ . '/../../../vendor/autoload.php';
require_once __DIR__ . '/../../../application/pembayaran/midtrans/MidtransConfig.php';

use Pembayaran\Midtrans\MidtransConfig;

header('Content-Type: application/json');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, X-CSRF-Token');
if ($_SERVER['REQUEST_METHOD']==='OPTIONS') exit(0);

function jerr($c,$m,$x=[]) { http_response_code($c); $o=['success'=>false,'message'=>$m]; if($x)$o['meta']=$x; echo json_encode($o); exit; }
function golog($m){ @error_log('['.date('Y-m-d H:i:s').'] GOPAY_CREATE '.$m."\n",3,__DIR__.'/../../../logs/security.log'); }
function midtrans_http_status_from_msg($msg){
    // Try to extract HTTP status code from Midtrans SDK exception message
    if (preg_match('/HTTP status code:\s*(\d{3})/i', $msg, $m)) return (int)$m[1];
    if (preg_match('/\"status_code\":\"(\d{3})\"/', $msg, $m)) return (int)$m[1];
    return null;
}

if (strcasecmp($_SERVER['REQUEST_METHOD'],'POST')!==0) jerr(405,'Method Not Allowed');
ensure_session_started();
$token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($_POST['csrf_token'] ?? '');
if (!validate_csrf_token($token)) {
    $cookieToken = $_COOKIE['XSRF-TOKEN'] ?? '';
    if (empty($_SESSION['csrf_token']) && !empty($token)) {
        $_SESSION['csrf_token']=$token; // seed
    } elseif (!empty($token) && !empty($cookieToken) && hash_equals($token,$cookieToken)) {
        $_SESSION['csrf_token']=$cookieToken;
    } elseif (!empty($_SESSION['csrf_token']) && !empty($cookieToken) && hash_equals($_SESSION['csrf_token'],$cookieToken)) {
        // ok
    } else {
        jerr(403,'CSRF invalid');
    }
}

// Rate limit
if(!isset($_SESSION['rl_gopay'])) $_SESSION['rl_gopay']=['s'=>time(),'c'=>0];
$b=&$_SESSION['rl_gopay']; $now=time(); if(($now-$b['s'])>120){$b=['s'=>$now,'c'=>0];} if(++$b['c']>8) jerr(429,'Terlalu banyak permintaan',['retry_after'=>$b['s']+120-$now]);

$raw=file_get_contents('php://input'); $data=json_decode($raw,true) ?: $_POST;
foreach(['program_donasi_id','nominal','nama_lengkap','nomor_whatsapp'] as $r){ if(!isset($data[$r])) jerr(400,"Field $r diperlukan"); }
$programId=(int)$data['program_donasi_id']; $nominal=(int)$data['nominal'];
$nama=trim((string)$data['nama_lengkap']); $wa=preg_replace('/[^0-9]/','',(string)$data['nomor_whatsapp']);
if(mb_strlen($nama)<2||mb_strlen($nama)>50) jerr(400,'Nama tidak valid');
if(!preg_match('/^[\p{L}0-9 .\'"\-]{2,50}$/u',$nama)) jerr(400,'Nama mengandung karakter tidak valid');
if(strlen($wa)<10||strlen($wa)>15) jerr(400,'Nomor WA tidak valid');
if(!((strpos($wa,'62')===0)||(strpos($wa,'08')===0))) jerr(400,'Nomor WA harus diawali 62 atau 08');
if($nominal<1000) jerr(400,'Nominal terlalu kecil');

try {
    $db=Database::getInstance()->getConnection();
    $st=$db->prepare("SELECT id FROM program_donasi WHERE id=? AND status='aktif'"); $st->execute([$programId]); if(!$st->fetch()) jerr(404,'Program tidak ditemukan / nonaktif');
    // Ensure GoPay method active (id=6 per migration) OR kode='gopay'
    $m=$db->query("SELECT id,status FROM metode_pembayaran WHERE kode='gopay' LIMIT 1"); $mr=$m->fetch(PDO::FETCH_ASSOC);
    if(!$mr || $mr['status']!=='aktif') jerr(400,'Metode GoPay nonaktif');

    MidtransConfig::init();
    if (!MidtransConfig::isProduction()) {
        golog('WARNING gopay create using non-production env='.(MidtransConfig::isProduction()?'production':'sandbox').' while MIDTRANS_ENV='.getenv('MIDTRANS_ENV'));
    }
    if(strpos(MidtransConfig::serverKey(),'CHANGE_SERVER_KEY')===0) jerr(500,'Midtrans server key belum dikonfigurasi');

    $orderId='GPAY-'.date('YmdHis').'-'.strtoupper(bin2hex(random_bytes(4)));

    $payload=[
        'payment_type'=>'gopay',
        'transaction_details'=>[
            'order_id'=>$orderId,
            'gross_amount'=>$nominal
        ],
        'gopay'=>[
            'enable_callback'=> false,
            'callback_url'=> ''
        ],
        'custom_expiry'=>[
            'order_time'=>date('Y-m-d H:i:s O'),
            'expiry_duration'=>15,
            'unit'=>'minute'
        ]
    ];

    try {
        $resp=\Midtrans\CoreApi::charge($payload);
    } catch(\Exception $ex) {
        $dbg=MidtransConfig::debugInfo();
        $msg=$ex->getMessage();
        golog('Midtrans gopay exception: '.$msg.' cfg='.json_encode($dbg));
        $status = midtrans_http_status_from_msg($msg);
        // 402: channel belum aktif
        if ($status===402 || stripos($msg,'Payment channel is not activated')!==false) {
            jerr(400,'Channel GoPay belum diaktifkan di Midtrans. Aktifkan dulu di Dashboard (Settings > Payment Channels) lalu coba lagi.', ['midtrans'=>'channel_inactive','status_code'=>$status]);
        }
        // 401: credentials/env mismatch
        if ($status===401 || stripos($msg,'Unknown Merchant')!==false) {
            jerr(400,'Kredensial Midtrans tidak valid untuk GoPay (server_key/id). Pastikan MIDTRANS_ENV sesuai dengan jenis key dan coba lagi.', ['midtrans'=>'invalid_credentials','status_code'=>$status]);
        }
        // 500: Midtrans sementara bermasalah -> coba sekali lagi lalu balas 503 jika masih gagal
        if ($status===500) {
            // one-off quick retry
            usleep(250000); // 250ms
            try { $resp=\Midtrans\CoreApi::charge($payload); }
            catch(\Exception $ex2){
                $msg2=$ex2->getMessage();
                golog('Midtrans gopay retry failed: '.$msg2);
                jerr(503,'Layanan GoPay sedang gangguan di pihak Midtrans. Silakan coba lagi sebentar atau pilih metode lain.', ['midtrans'=>'temporary_down','status_code'=>500,'retry_after'=>15]);
            }
        } else {
            $isLocal=in_array($_SERVER['REMOTE_ADDR']??'', ['127.0.0.1','::1']);
            if($isLocal && (isset($_GET['debug'])||isset($_POST['debug']))) {
                jerr(500,'Midtrans error: '.$msg,['debug'=>$dbg,'status_code'=>$status]);
            }
            jerr(502,'Tidak dapat memproses GoPay saat ini. Silakan coba lagi atau pilih metode lain.', ['midtrans'=>'unknown_error','status_code'=>$status]);
        }
    }

    $respJson=json_encode($resp,JSON_UNESCAPED_SLASHES);
    // Insert log (reuse qris_log table? Better to keep separate -> for test we reuse with flag)
    $hasRaw=false; try{$c=$db->query("SHOW COLUMNS FROM qris_log LIKE 'raw_response'"); if($c && $c->fetch()) $hasRaw=true;}catch(\Exception $e){}
    $status='pending';
    if($hasRaw){
        $ins=$db->prepare("INSERT INTO qris_log (id_transaksi,waktu,program_donasi_id,nominal,fee,status,tanggal_dibuat, raw_response) VALUES (?,?,?,?,0,?,NOW(),?)");
        $ins->execute([$orderId,date('Y-m-d H:i:s'),$programId,$nominal,$status,$respJson]);
    } else {
        $ins=$db->prepare("INSERT INTO qris_log (id_transaksi,waktu,program_donasi_id,nominal,fee,status,tanggal_dibuat) VALUES (?,?,?,?,0,?,NOW())");
        $ins->execute([$orderId,date('Y-m-d H:i:s'),$programId,$nominal,$status]);
    }

    // Donasi entry
    $chk=$db->prepare("SELECT id FROM donasi WHERE nomor_referensi=? LIMIT 1"); $chk->execute([$orderId]);
    if(!$chk->fetch()) {
        $metodeId=(int)$mr['id'];
        $dIns=$db->prepare("INSERT INTO donasi (nomor_referensi,nama_lengkap,nomor_whatsapp,nominal_donasi,metode_pembayaran_id,program_donasi_id,status_donasi,anonim,tanggal_dibuat) VALUES (?,?,?,?,?,?,'menunggu',0,NOW())");
        $dIns->execute([$orderId,$nama,$wa,$nominal,$metodeId,$programId]);
    }

    // Extract actions (deeplink / qr code) typical fields: actions array with name='deeplink-redirect' or 'generate-qr-code'
    $actions = isset($resp->actions)? $resp->actions : [];
    $deeplink = null; $qr_url=null;
    if(is_array($actions)){
        foreach($actions as $a){
            if(isset($a->name) && $a->name==='deeplink-redirect') $deeplink=$a->url ?? null;
            if(isset($a->name) && (strpos($a->name,'qr')!==false || $a->name==='generate-qr-code')) $qr_url=$a->url ?? null;
        }
    }

    echo json_encode([
        'success'=>true,
        'data'=>[
            'order_id'=>$orderId,
            'amount'=>$nominal,
            'deeplink'=>$deeplink,
            'qr_url'=>$qr_url,
            'raw_actions'=>$actions,
            'expires_at'=>date('c', time()+15*60)
        ]
    ]);
} catch(\Exception $e){
    golog('Exception: '.$e->getMessage());
    jerr(500,'Server error');
}
