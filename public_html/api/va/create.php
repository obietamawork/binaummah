<?php
/**
 * Create Virtual Account (BRI, BNI, Mandiri, Permata) via Midtrans Core API
 * Supported request field: bank = bri|bni|mandiri|permata
 * Maps to Midtrans payment_type 'bank_transfer' with 'bank' parameter, except Mandiri uses 'echannel'.
 * Security mirrors qris/gopay endpoints: CSRF, rate limit, validation.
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
if ($_SERVER['REQUEST_METHOD']==='OPTIONS') exit(0);

function jerr($c,$m,$x=[]) { http_response_code($c); $o=['success'=>false,'message'=>$m]; if($x)$o['meta']=$x; echo json_encode($o); exit; }
function valog($m){ @error_log('['.date('Y-m-d H:i:s').'] VA_CREATE '.$m."\n",3,__DIR__.'/../../../logs/security.log'); }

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

// Simple rate limit (per session)
if(!isset($_SESSION['rl_va'])) $_SESSION['rl_va']=['s'=>time(),'c'=>0];
$b=&$_SESSION['rl_va']; $now=time(); if(($now-$b['s'])>180){$b=['s'=>$now,'c'=>0];} if(++$b['c']>12) jerr(429,'Terlalu banyak permintaan',['retry_after'=>$b['s']+180-$now]);

$raw=file_get_contents('php://input'); $data=json_decode($raw,true) ?: $_POST;
foreach(['program_donasi_id','nominal','nama_lengkap','nomor_whatsapp','bank'] as $r){ if(!isset($data[$r])) jerr(400,"Field $r diperlukan"); }
$programId=(int)$data['program_donasi_id']; $nominal=(int)$data['nominal'];
$nama=trim((string)$data['nama_lengkap']); $wa=preg_replace('/[^0-9]/','',(string)$data['nomor_whatsapp']);
$bank=strtolower(trim($data['bank']));
$allowed=['bri','bni','mandiri','permata'];
if(!in_array($bank,$allowed,true)) jerr(400,'Bank VA tidak didukung');
if(mb_strlen($nama)<2||mb_strlen($nama)>50) jerr(400,'Nama tidak valid');
if(!preg_match('/^[\p{L}0-9 .\'"\-]{2,50}$/u',$nama)) jerr(400,'Nama mengandung karakter tidak valid');
if(strlen($wa)<10||strlen($wa)>15) jerr(400,'Nomor WA tidak valid');
if(!((strpos($wa,'62')===0)||(strpos($wa,'08')===0))) jerr(400,'Nomor WA harus diawali 62 atau 08');
if($nominal<1000) jerr(400,'Nominal terlalu kecil');

try {
    $db=Database::getInstance()->getConnection();
    $st=$db->prepare("SELECT id FROM program_donasi WHERE id=? AND status='aktif'"); $st->execute([$programId]); if(!$st->fetch()) jerr(404,'Program tidak ditemukan / nonaktif');

    // Ensure payment method active (lookup by kode mapping)
    $kodeMap=[
        'bri'=>'va_bri',
        'bni'=>'va_bni',
        'mandiri'=>'va_mandiri',
        'permata'=>'va_permata'
    ];
    $kode=$kodeMap[$bank];
    $m=$db->prepare("SELECT id,status FROM metode_pembayaran WHERE kode=? LIMIT 1"); $m->execute([$kode]); $mr=$m->fetch(PDO::FETCH_ASSOC);
    if(!$mr || $mr['status']!=='aktif') jerr(400,'Metode VA '.strtoupper($bank).' nonaktif');

    MidtransConfig::init();
    if(strpos(MidtransConfig::serverKey(),'CHANGE_SERVER_KEY')===0) jerr(500,'Midtrans server key belum dikonfigurasi');
    // Log mismatch jika key production tapi env sandbox atau sebaliknya (heuristik sederhana)
    $srvLower = strtolower(MidtransConfig::serverKey());
    $isProdKeyHeuristic = (strpos($srvLower,'sb-mid-server-')===false); // lama sandbox punya prefix sb-mid-server-
    if ($isProdKeyHeuristic && !MidtransConfig::isProduction()) {
        valog('WARNING kemungkinan pakai PRODUCTION key tapi environment sandbox (MIDTRANS_ENV) -> bisa sebabkan 401');
    }

    $orderId='VA'.strtoupper($bank).'-'.date('YmdHis').'-'.strtoupper(bin2hex(random_bytes(4)));

    // Build payload
    if($bank==='mandiri') {
        // Mandiri (echannel) tidak mengembalikan object echannel dalam SDK, field ada di root: bill_key, biller_code
        // bill_key digenerate otomatis oleh Midtrans (tidak perlu kita buat manual). Jangan pakai random lokal.
        $payload=[
            'payment_type'=>'echannel',
            'transaction_details'=>[
                'order_id'=>$orderId,
                'gross_amount'=>$nominal
            ],
            'echannel'=>[
                // bill_info1 & 2 tampil di channel Mandiri
                'bill_info1'=>'Donasi',
                'bill_info2'=>$nama
            ],
            'custom_expiry'=>[
                'order_time'=>date('Y-m-d H:i:s O'),
                'expiry_duration'=>24,
                'unit'=>'hour'
            ]
        ];
    } else {
        $payload=[
            'payment_type'=>'bank_transfer',
            'transaction_details'=>[
                'order_id'=>$orderId,
                'gross_amount'=>$nominal
            ],
            'bank_transfer'=>[
                'bank'=>$bank
            ],
            'custom_expiry'=>[
                'order_time'=>date('Y-m-d H:i:s O'),
                'expiry_duration'=>24,
                'unit'=>'hour'
            ]
        ];
    }

    try { $resp=\Midtrans\CoreApi::charge($payload); }
    catch(\Exception $ex){
        $msg=$ex->getMessage(); $dbg=MidtransConfig::debugInfo();
        valog('Midtrans VA exception bank='.$bank.' msg='.$msg.' cfg='.json_encode($dbg));
        if(stripos($msg,'402')!==false || stripos($msg,'Payment channel is not activated')!==false) jerr(400,'Channel VA '.strtoupper($bank).' belum diaktifkan di Midtrans.', ['midtrans'=>'channel_inactive']);
        if(stripos($msg,'505')!==false || stripos($msg,'Unable to create va_number')!==false) jerr(400,'Midtrans belum dapat membuat VA untuk bank '.strtoupper($bank).' (505). Pastikan channel aktif & konfigurasi VA sudah lengkap di dashboard.', ['midtrans'=>'va_number_creation_failed']);
        if(stripos($msg,'401')!==false) jerr(500,'Konfigurasi Midtrans tidak valid (401)');
        jerr(500,'Server error');
    }

    // Extract VA number(s)
    $vaNumbers=[]; $billerCode=null; $billKey=null; $expiry=null;
    if($bank==='mandiri') {
        // Response echannel: bill_key & biller_code di root object
        $billKey    = $resp->bill_key ?? null;
        $billerCode = $resp->biller_code ?? ($resp->company_code ?? null);
        $expiry     = $resp->transaction_time ?? null;
    } else {
        if(isset($resp->va_numbers) && is_array($resp->va_numbers)) {
            foreach($resp->va_numbers as $vn){ if(isset($vn->va_number)) $vaNumbers[]=$vn->va_number; }
        } elseif(isset($resp->permata_va_number)) { $vaNumbers[]=$resp->permata_va_number; }
        $expiry=$resp->transaction_time ?? null;
    }

    $respJson=json_encode($resp,JSON_UNESCAPED_SLASHES);
    $hasRaw=false; try{$c=$db->query("SHOW COLUMNS FROM qris_log LIKE 'raw_response'"); if($c && $c->fetch()) $hasRaw=true;}catch(\Exception $e){}
    if($hasRaw){
        $ins=$db->prepare("INSERT INTO qris_log (id_transaksi,waktu,program_donasi_id,nominal,fee,status,tanggal_dibuat, raw_response) VALUES (?,?,?,?,0,'pending',NOW(),?)");
        $ins->execute([$orderId,date('Y-m-d H:i:s'),$programId,$nominal,$respJson]);
    } else {
        $ins=$db->prepare("INSERT INTO qris_log (id_transaksi,waktu,program_donasi_id,nominal,fee,status,tanggal_dibuat) VALUES (?,?,?,?,0,'pending',NOW())");
        $ins->execute([$orderId,date('Y-m-d H:i:s'),$programId,$nominal]);
    }

    // Donasi entry
    $chk=$db->prepare("SELECT id FROM donasi WHERE nomor_referensi=? LIMIT 1"); $chk->execute([$orderId]);
    if(!$chk->fetch()) {
        $metodeId=(int)$mr['id'];
        $dIns=$db->prepare("INSERT INTO donasi (nomor_referensi,nama_lengkap,nomor_whatsapp,nominal_donasi,metode_pembayaran_id,program_donasi_id,status_donasi,anonim,tanggal_dibuat) VALUES (?,?,?,?,?,?,'menunggu',0,NOW())");
        $dIns->execute([$orderId,$nama,$wa,$nominal,$metodeId,$programId]);
    }

    $out=[
        'order_id'=>$orderId,
        'bank'=>strtoupper($bank),
        'amount'=>$nominal,
        'expires_at'=>date('c', time()+24*3600),
    ];
    if($bank==='mandiri') {
        $out['biller_code']=$billerCode;
        $out['company_code']=$billerCode; // backward compatibility for existing frontend logic
        $out['bill_key']=$billKey;
        $out['payment_instructions']="Masukkan Biller Code ${billerCode} dan Bill Key ${billKey} di ATM/Internet / Livin Mandiri.";
    } else {
        $out['va_numbers']=$vaNumbers; $va=$vaNumbers[0]??''; $out['payment_instructions']="Transfer tepat sebesar nominal ke Virtual Account ${out['bank']} ${va} sebelum 24 jam.";
    }

    echo json_encode(['success'=>true,'data'=>$out]);
}
catch(\Exception $e){
    valog('Exception: '.$e->getMessage());
    jerr(500,'Server error');
}
