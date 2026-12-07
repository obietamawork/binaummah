<?php
require_once __DIR__ . '/../../../application/config/Database.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, X-Requested-With');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit; }

try {
    $db = Database::getInstance()->getConnection();
    $today = date('Y-m-d');

    $total = (int)$db->query("SELECT COUNT(*) FROM qris_log")->fetchColumn();
    $success = (int)$db->query("SELECT COUNT(*) FROM qris_log WHERE status='berhasil'")->fetchColumn();
    $failed = (int)$db->query("SELECT COUNT(*) FROM qris_log WHERE status='gagal'")->fetchColumn();
    $pending = (int)$db->query("SELECT COUNT(*) FROM qris_log WHERE status='pending'")->fetchColumn();
    $sumAll = (int)$db->query("SELECT COALESCE(SUM(nominal),0) FROM qris_log")->fetchColumn();
    $sumToday = (int)$db->query("SELECT COALESCE(SUM(nominal),0) FROM qris_log WHERE DATE(waktu)=DATE(NOW())")->fetchColumn();
    $todayCount = (int)$db->query("SELECT COUNT(*) FROM qris_log WHERE DATE(waktu)=DATE(NOW())")->fetchColumn();

    $stats = [
        'total_transactions' => $total,
        'total_amount' => $sumAll,
        'successful_transactions' => $success,
        'failed_transactions' => $failed,
        'pending_transactions' => $pending,
        'today_transactions' => $todayCount,
        'today_amount' => $sumToday,
        'success_rate' => $total ? round(($success/$total)*100, 1) : 0,
        'avg_transaction_amount' => $total ? (int)round($sumAll/$total) : 0,
        'last_updated' => date('Y-m-d H:i:s')
    ];

    echo json_encode(['success'=>true,'data'=>$stats]);
} catch(Exception $e){
    http_response_code(500);
    echo json_encode(['success'=>false,'message'=>'Server error']);
}
?>
