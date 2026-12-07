<?php
/**
 * Admin-only QRIS/Donasi integrity audit
 * - Find mismatches between qris_log.id_transaksi and donasi.nomor_referensi
 * - Summaries per status
 */
require_once __DIR__ . '/../../../application/config/Database.php';
require_once __DIR__ . '/../../../application/helpers/SessionHelper.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, X-Requested-With');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit; }

enforce_admin_authenticated(['admin','super_admin','superadmin']);

try {
    $db = Database::getInstance()->getConnection();

    // Totals
    $totQris = (int)$db->query("SELECT COUNT(*) FROM qris_log")->fetchColumn();
    $totDonasiQris = (int)$db->query("SELECT COUNT(*) FROM donasi WHERE metode_pembayaran_id=2")->fetchColumn();

    // Status summaries
    $sumQris = $db->query("SELECT status, COUNT(*) cnt FROM qris_log GROUP BY status")->fetchAll(PDO::FETCH_KEY_PAIR);
    $sumDonasi = $db->query("SELECT status_donasi, COUNT(*) cnt FROM donasi WHERE metode_pembayaran_id=2 GROUP BY status_donasi")->fetchAll(PDO::FETCH_KEY_PAIR);

    // Orphans
    $orphanInLogStmt = $db->query("SELECT ql.id_transaksi AS order_id, ql.waktu, ql.status, ql.nominal\n                                  FROM qris_log ql\n                                  LEFT JOIN donasi d ON d.nomor_referensi = ql.id_transaksi\n                                  WHERE d.id IS NULL\n                                  ORDER BY ql.waktu DESC LIMIT 50");
    $orphanInLog = $orphanInLogStmt->fetchAll(PDO::FETCH_ASSOC);

    $orphanInDonasiStmt = $db->query("SELECT d.nomor_referensi AS order_id, d.tanggal_dibuat AS waktu, d.status_donasi AS status, d.nominal_donasi AS nominal\n                                     FROM donasi d\n                                     WHERE d.metode_pembayaran_id=2\n                                       AND NOT EXISTS (SELECT 1 FROM qris_log ql WHERE ql.id_transaksi = d.nomor_referensi)\n                                     ORDER BY d.tanggal_dibuat DESC LIMIT 50");
    $orphanInDonasi = $orphanInDonasiStmt->fetchAll(PDO::FETCH_ASSOC);

    // Recent pairs cross-check (last 30 QRIS)
    $pairsStmt = $db->query("SELECT ql.id_transaksi AS order_id, ql.status AS qris_status, d.status_donasi AS donasi_status, ql.waktu, d.tanggal_dibuat\n                             FROM qris_log ql\n                             LEFT JOIN donasi d ON d.nomor_referensi = ql.id_transaksi\n                             ORDER BY ql.waktu DESC\n                             LIMIT 30");
    $pairs = $pairsStmt->fetchAll(PDO::FETCH_ASSOC);

    // Any pending stuck > 24h
    $stuckStmt = $db->query("SELECT ql.id_transaksi AS order_id, ql.waktu, TIMESTAMPDIFF(HOUR, ql.waktu, NOW()) AS hours\n                             FROM qris_log ql\n                             WHERE ql.status='pending' AND ql.waktu IS NOT NULL AND TIMESTAMPDIFF(HOUR, ql.waktu, NOW()) > 24\n                             ORDER BY ql.waktu ASC LIMIT 50");
    $stuck = $stuckStmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'success' => true,
        'data' => [
            'totals' => [ 'qris_log' => $totQris, 'donasi_qris' => $totDonasiQris ],
            'summary' => [ 'qris_log' => $sumQris, 'donasi_qris' => $sumDonasi ],
            'orphans' => [ 'in_qris_log' => $orphanInLog, 'in_donasi' => $orphanInDonasi ],
            'recent_pairs' => $pairs,
            'pending_stuck_over_24h' => $stuck
        ]
    ]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success'=>false,'message'=>'Server error']);
}
