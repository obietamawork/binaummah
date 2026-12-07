<?php
/**
 * SSE for Virtual Account (Midtrans) transactions.
 * Emits events when new VA transactions (order_id starting with VA*) appear or finalize.
 * Reuses qris_log table.
 */
require_once __DIR__ . '/../_env_bootstrap.php';
require_once __DIR__ . '/../../../application/config/Database.php';

header('Content-Type: text/event-stream');
header('Cache-Control: no-cache');
header('Connection: keep-alive');
header('X-Accel-Buffering: no');
while (ob_get_level() > 0) { @ob_end_flush(); }
echo ": " . str_repeat(' ', 2048) . "\n\n"; flush();

function sse_send($event,$data,$id=null){ if($id!==null) echo "id: $id\n"; echo "event: $event\n"; echo "data: ".json_encode($data)."\n\n"; flush(); }

$db = Database::getInstance()->getConnection();
$lastId = (int)($_GET['last_id'] ?? 0);
$start=time(); $eventId=0;

// Initial snapshot
$st = $db->query("SELECT COUNT(*) c, COALESCE(SUM(nominal),0) s FROM qris_log WHERE id_transaksi LIKE 'VA%'");
$row = $st->fetch(PDO::FETCH_ASSOC) ?: ['c'=>0,'s'=>0];
sse_send('va_connected',[ 'message'=>'connected','total_transactions'=>(int)$row['c'],'total_amount'=>(int)$row['s'],'server_time'=>time() ], ++$eventId);

function fetch_new_va($db,$since){
    $st=$db->prepare("SELECT id,id_transaksi,status,nominal,program_donasi_id,waktu FROM qris_log WHERE id>? AND id_transaksi LIKE 'VA%' ORDER BY id ASC LIMIT 50");
    $st->execute([$since]);
    return $st->fetchAll(PDO::FETCH_ASSOC);
}

function va_stats($db){
    $st=$db->query("SELECT COUNT(*) total, SUM(CASE WHEN status='berhasil' THEN 1 END) sukses, SUM(CASE WHEN status='gagal' THEN 1 END) gagal, SUM(CASE WHEN status='pending' THEN 1 END) pending, COALESCE(SUM(nominal),0) amount FROM qris_log WHERE id_transaksi LIKE 'VA%'");
    return $st->fetch(PDO::FETCH_ASSOC);
}

$lastStats=time();
while(true){
    if(connection_aborted()) break;
    $rows=fetch_new_va($db,$lastId);
    foreach($rows as $r){
        $payload=[ 'id'=>(int)$r['id'],'order_id'=>$r['id_transaksi'],'status'=>$r['status'],'amount'=>(int)$r['nominal'],'program_donasi_id'=>(int)$r['program_donasi_id'],'timestamp'=>$r['waktu'] ];
        if($r['status']==='pending') sse_send('va_transaction_new',$payload,++$eventId); else sse_send('va_transaction_final',$payload,++$eventId);
        $lastId=(int)$r['id'];
    }
    if(time()-$lastStats>=30){ sse_send('va_stats_update',va_stats($db),++$eventId); $lastStats=time(); }
    if(time()-$start>600){ sse_send('va_timeout',['message'=>'timeout'],++$eventId); break; }
    sse_send('heartbeat',['t'=>time(),'last_id'=>$lastId],++$eventId);
    sleep(5);
}

sse_send('va_disconnected',['message'=>'stream closed'],++$eventId);
