<?php
/**
 * Real-time QRIS Dinamis SSE (Production Data)
 * Events:
 *  - qris_connected
 *  - qris_transaction_new (status=pending)
 *  - qris_transaction_final (status=berhasil|gagal)
 *  - qris_stats_update (aggregat periodik)
 *  - heartbeat
 */
require_once __DIR__ . '/../_env_bootstrap.php';
require_once __DIR__ . '/../../../application/config/Database.php';

header('Content-Type: text/event-stream');
header('Cache-Control: no-cache');
header('Connection: keep-alive');
header('X-Accel-Buffering: no');
while (ob_get_level() > 0) { @ob_end_flush(); }
echo ": " . str_repeat(' ', 2048) . "\n\n"; flush();

function sse_send($event, $data, $id=null){
    if($id!==null) echo "id: $id\n";
    echo "event: $event\n";
    echo "data: " . json_encode($data) . "\n\n"; flush();
}

$db = Database::getInstance()->getConnection();
$lastId = (int)($_GET['last_id'] ?? 0);
$start = time();
$eventId = 0;

// Initial stats
$st = $db->query("SELECT COUNT(*) c, COALESCE(SUM(nominal),0) s FROM qris_log");
$row = $st->fetch(PDO::FETCH_ASSOC) ?: ['c'=>0,'s'=>0];
sse_send('qris_connected',[ 'message'=>'connected','total_transactions'=>(int)$row['c'],'total_amount'=>(int)$row['s'],'server_time'=>time() ], ++$eventId);

function fetch_new($db,$sinceId){
    $st = $db->prepare("SELECT id,id_transaksi,status,nominal,program_donasi_id,waktu FROM qris_log WHERE id>? ORDER BY id ASC LIMIT 50");
    $st->execute([$sinceId]);
    return $st->fetchAll(PDO::FETCH_ASSOC);
}

function stats($db){
    $st = $db->query("SELECT
        COUNT(*) total,
        SUM(CASE WHEN status='berhasil' THEN 1 END) sukses,
        SUM(CASE WHEN status='gagal' THEN 1 END) gagal,
        SUM(CASE WHEN status='pending' THEN 1 END) pending,
        COALESCE(SUM(nominal),0) amount
      FROM qris_log");
    return $st->fetch(PDO::FETCH_ASSOC);
}

$lastStats = time();
while(true){
    if (connection_aborted()) break;
    $rows = fetch_new($db,$lastId);
    foreach($rows as $r){
        $payload = [
            'id'=>(int)$r['id'],
            'order_id'=>$r['id_transaksi'],
            'status'=>$r['status'],
            'amount'=>(int)$r['nominal'],
            'program_donasi_id'=>(int)$r['program_donasi_id'],
            'timestamp'=>$r['waktu'],
        ];
        if ($r['status']==='pending') {
            sse_send('qris_transaction_new',$payload, ++$eventId);
        } else {
            sse_send('qris_transaction_final',$payload, ++$eventId);
        }
        $lastId = (int)$r['id'];
    }

    if (time()-$lastStats >= 25){
        $stx = stats($db);
        sse_send('qris_stats_update',$stx, ++$eventId);
        $lastStats = time();
    }

    if (time()-$start > 600){
        sse_send('qris_timeout',['message'=>'timeout'], ++$eventId); break; }

    sse_send('heartbeat',['t'=>time(),'last_id'=>$lastId], ++$eventId);
    sleep(5);
}

sse_send('qris_disconnected',['message'=>'stream closed'], ++$eventId);
?>
