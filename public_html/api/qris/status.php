<?php
/**
 * Get status of QRIS dynamic order
 */
require_once __DIR__ . '/../../../application/config/Database.php';
require_once __DIR__ . '/../../../vendor/autoload.php';
require_once __DIR__ . '/../../../application/pembayaran/midtrans/MidtransConfig.php';

use Pembayaran\Midtrans\MidtransConfig;

header('Content-Type: application/json');

function out($d){ echo json_encode($d); exit; }

function donasi_log($event, $data = []){
    $file = __DIR__ . '/../../../logs/donasi.log';
    $safe = [ 'ts'=>date('Y-m-d H:i:s'), 'event'=>$event ];
    foreach ($data as $k=>$v) {
        if (in_array($k, ['nomor_whatsapp','phone','token','signature','raw','payload'], true)) continue;
        $safe[$k] = $v;
    }
    @file_put_contents($file, json_encode($safe, JSON_UNESCAPED_SLASHES)."\n", FILE_APPEND | LOCK_EX);
}

$orderId = $_GET['order_id'] ?? '';
if(!preg_match('~^[A-Z0-9\-]{10,}$~',$orderId)) out(['success'=>false,'message'=>'order_id invalid']);

try {
    $db = Database::getInstance()->getConnection();
    $st = $db->prepare("SELECT id_transaksi,status,nominal FROM qris_log WHERE id_transaksi=? LIMIT 1");
    $st->execute([$orderId]);
    $row = $st->fetch(PDO::FETCH_ASSOC);
    if(!$row) out(['success'=>false,'message'=>'Not found']);

    $status = $row['status'];

    // If still pending, attempt fetch from Midtrans (but rate limit by simple session counter)
    session_start();
    $_SESSION['qris_status_poll'] = ($_SESSION['qris_status_poll'] ?? 0) + 1;
    $polls = $_SESSION['qris_status_poll'];
    $finalBefore = $status !== 'pending';
    if ($status === 'pending' && $polls <= 30) {
        MidtransConfig::init();
        try {
            $detail = \Midtrans\Transaction::status($orderId);
            $midStatus = $detail->transaction_status ?? '';
            if (in_array($midStatus,['settlement','capture'])) {
                $upd = $db->prepare("UPDATE qris_log SET status='berhasil', waktu=NOW() WHERE id_transaksi=? AND status='pending'");
                $upd->execute([$orderId]);
                $status = 'berhasil';
                $dUpd = $db->prepare("UPDATE donasi SET status_donasi='berhasil', tanggal_verifikasi=NOW(), tanggal_gagal=NULL, alasan_gagal=NULL WHERE nomor_referensi=? AND status_donasi='menunggu'");
                $dUpd->execute([$orderId]);
                donasi_log('status_poll_success', ['order_id'=>$orderId]);
            } elseif (in_array($midStatus,['expire','cancel','deny'])) {
                $upd = $db->prepare("UPDATE qris_log SET status='gagal', waktu=NOW() WHERE id_transaksi=? AND status='pending'");
                $upd->execute([$orderId]);
                $status = 'gagal';
                $dUpd = $db->prepare("UPDATE donasi SET status_donasi='gagal', tanggal_gagal=NOW(), alasan_gagal=COALESCE(alasan_gagal,'Midtrans: status ' ?) WHERE nomor_referensi=? AND status_donasi='menunggu'");
                $dUpd->execute([$midStatus, $orderId]);
                donasi_log('status_poll_fail', ['order_id'=>$orderId,'reason'=>$midStatus]);
            }
        } catch(\Exception $ex) {
            // swallow errors to avoid breaking client; optionally log
        }
    }
    $final = $status !== 'pending';
    // Ambil donor singkat
    $d = $db->prepare("SELECT nama_lengkap, nomor_whatsapp, status_donasi FROM donasi WHERE nomor_referensi=? LIMIT 1");
    $d->execute([$orderId]);
    $don = $d->fetch(PDO::FETCH_ASSOC) ?: [];
    // Mask nomor_whatsapp for public response
    if ($don && isset($don['nomor_whatsapp'])) {
        $wa = preg_replace('/[^0-9]/','', (string)$don['nomor_whatsapp']);
        $len = strlen($wa);
        $don['nomor_whatsapp'] = $len<=6 ? str_repeat('*',$len) : (substr($wa,0,4).str_repeat('*', max(0,$len-7)).substr($wa,-3));
    }
    out(['success'=>true,'data'=>['order_id'=>$orderId,'status'=>$status,'amount'=>(int)$row['nominal'],'final'=>$final,'donor'=>$don]]);
}
catch(\Exception $e){ out(['success'=>false,'message'=>'Server error']); }
