<?php
/**
 * Lightweight public status endpoint by donation reference
 * GET /api/donasi/status.php?ref=REF123
 * Returns minimal fields; safe for public invoice rendering.
 */
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit; }
if ($_SERVER['REQUEST_METHOD'] !== 'GET') { http_response_code(405); echo json_encode(['success'=>false,'error'=>'Method not allowed']); exit; }
$ref = isset($_GET['ref']) ? preg_replace('/[^A-Za-z0-9\-]/','', $_GET['ref']) : '';
if (!$ref || strlen($ref) > 80) { http_response_code(400); echo json_encode(['success'=>false,'error'=>'Invalid reference']); exit; }
try {
    // Robust path resolution (supports different document roots)
    $dbPathCandidates = [
        __DIR__ . '/../../../application/config/Database.php', // expected relative
        __DIR__ . '/../../application/config/Database.php',
        realpath(__DIR__ . '/../../..') . '/application/config/Database.php'
    ];
    $dbIncluded = false;
    foreach ($dbPathCandidates as $p) {
        if ($p && is_readable($p)) { require_once $p; $dbIncluded = true; break; }
    }
    if (!$dbIncluded) { throw new Exception('Database config not found'); }
    $db = Database::getInstance()->getConnection();
    // Ambil data donasi + nama metode pembayaran + log transaksi (qris/va/gopay) terbaru bila ada
    $sql = "SELECT d.id,d.nomor_referensi,d.nama_lengkap,d.nomor_whatsapp,d.nominal_donasi,d.program_donasi_id,d.metode_pembayaran_id,d.status_donasi,d.pesan_doa,d.tanggal_dibuat,d.tanggal_verifikasi,d.tanggal_gagal,d.anonim,d.alasan_gagal,COALESCE(pd.judul,'Program Tidak Dikenal') AS program_nama, mp.nama_metode AS metode_nama, mp.kode AS metode_kode FROM donasi d LEFT JOIN program_donasi pd ON pd.id=d.program_donasi_id LEFT JOIN metode_pembayaran mp ON mp.id=d.metode_pembayaran_id WHERE d.nomor_referensi=? LIMIT 1";
    $st = $db->prepare($sql); $st->execute([$ref]);
    $row = $st->fetch(PDO::FETCH_ASSOC);
    if (!$row) { http_response_code(404); echo json_encode(['success'=>false,'error'=>'Not found']); exit; }
    // Coba dapatkan qris_log (atau log lain) yang terkait referensi ini untuk mengambil expiry_time / fee
    $log = null; $fee = 0; $logStatus=null; $lastStatus=null; $expiryTime=null; $rawExpiry=null;
    try {
        $logStmt = $db->prepare("SELECT id,status,last_status,fee,raw_response FROM qris_log WHERE id_transaksi=? ORDER BY id DESC LIMIT 1");
        $logStmt->execute([$ref]);
        $log = $logStmt->fetch(PDO::FETCH_ASSOC) ?: null;
    } catch (Exception $qe) {
        // table or column might not exist in older schema; ignore gracefully
    }
    if ($log) {
        $fee = isset($log['fee']) && is_numeric($log['fee']) ? (int)$log['fee'] : 0;
        $logStatus = $log['status'] ?? null;
        $lastStatus = $log['last_status'] ?? null;
        if (!empty($log['raw_response'])) {
            $rr = json_decode($log['raw_response'], true);
            if (is_array($rr)) {
                if (!empty($rr['expiry_time'])) { $rawExpiry = $rr['expiry_time']; }
                elseif (!empty($rr['expiry']) && !empty($rr['expiry']['start_time'])) { $rawExpiry = $rr['expiry']['start_time']; }
            }
        }
        // Normalisasi expiry_time (Midtrans mengembalikan format 'YYYY-MM-DD HH:MM:SS')
        if ($rawExpiry) {
            // Jika ada 'T' mungkin sudah RFC, biarkan apa adanya
            $expiryTime = preg_replace('/T/', ' ', $rawExpiry);
        }
    }
    $maskedPhone = $row['nomor_whatsapp'];
    if ($maskedPhone) { $maskedPhone = preg_replace('/[^0-9]/','',$maskedPhone); if (strlen($maskedPhone) > 4) { $maskedPhone = str_repeat('*', max(0, strlen($maskedPhone)-4)) . substr($maskedPhone,-4); } }
    // Penentuan status expired (dibedakan dari gagal) jika: masih menunggu tapi melewati expiry_time, atau status gagal dengan alasan mengandung 'expir'
    $nowTs = time();
    $isExpired = false;
    if ($row['status_donasi'] === 'menunggu' && $expiryTime) {
        $expTs = strtotime($expiryTime);
        if ($expTs && $nowTs > $expTs) { $isExpired = true; }
    }
    if ($row['status_donasi'] === 'gagal' && stripos((string)$row['alasan_gagal'], 'expir') !== false) { $isExpired = true; }
    // Beberapa log mungkin punya status 'pending' sementara last_status / status log menyatakan expired
    if (!$isExpired && $logStatus && stripos($logStatus, 'expire') !== false) { $isExpired = true; }
    if (!$isExpired && $lastStatus && stripos($lastStatus, 'expire') !== false) { $isExpired = true; }

    $statusFinal = $row['status_donasi'];
    if ($isExpired) { $statusFinal = 'expired'; }

    $data = [
        'ref' => $row['nomor_referensi'],
        'status' => $statusFinal,
        'status_asal' => $row['status_donasi'],
        'program' => $row['program_nama'],
        'nominal_donasi' => (int)$row['nominal_donasi'],
        'nama_lengkap' => $row['anonim'] ? 'Anonim' : $row['nama_lengkap'],
        'nomor_whatsapp_masked' => $maskedPhone,
        'nomor_whatsapp' => $row['nomor_whatsapp'],
        'metode_pembayaran_id' => (int)$row['metode_pembayaran_id'],
        'metode_pembayaran' => [
            'id' => (int)$row['metode_pembayaran_id'],
            'nama' => $row['metode_nama'],
            'kode' => $row['metode_kode']
        ],
        'fee' => $fee,
        'expiry_time' => $expiryTime,
        'pesan_doa' => $row['pesan_doa'],
        'tanggal_dibuat' => $row['tanggal_dibuat'],
        'tanggal_verifikasi' => $row['tanggal_verifikasi'],
        'tanggal_gagal' => $row['tanggal_gagal'],
        'alasan_gagal' => $row['alasan_gagal'],
        'anonim' => (bool)$row['anonim']
    ];
    echo json_encode(['success'=>true,'data'=>$data,'timestamp'=>date('Y-m-d H:i:s')]);
} catch (Exception $e) {
    http_response_code(500);
    $dbg = isset($_GET['debug']) ? (int)$_GET['debug'] : 0;
    $pay = ['success'=>false,'error'=>'Server error'];
    if ($dbg===1) { $pay['message'] = $e->getMessage(); }
    echo json_encode($pay);
}
