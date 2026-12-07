<?php
/**
 * API Endpoint untuk Stats Donasi
 * BMT Bina Ummah - Donation Stats API (Real Database)
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Only allow GET requests
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit();
}

require_once '../../../application/config/Database.php';

try {
    // Get database connection
    $db = Database::getInstance()->getConnection();

    // Get period and additional filters
    $period = isset($_GET['period']) ? $_GET['period'] : 'all';
    $status = isset($_GET['status']) ? trim($_GET['status']) : '';
    $method = isset($_GET['method']) ? trim($_GET['method']) : '';
    $startDate = isset($_GET['start_date']) ? trim($_GET['start_date']) : '';
    $endDate = isset($_GET['end_date']) ? trim($_GET['end_date']) : '';

    // Build date filters based on period
    $dateFilter = '';
    $params = [];

    switch ($period) {
        case 'today':
            $dateFilter = ' AND DATE(d.tanggal_dibuat) = CURDATE()';
            break;
        case 'week':
            $dateFilter = ' AND d.tanggal_dibuat >= DATE_SUB(NOW(), INTERVAL 7 DAY)';
            break;
        case 'month':
            $dateFilter = ' AND d.tanggal_dibuat >= DATE_SUB(NOW(), INTERVAL 30 DAY)';
            break;
        case 'all':
        default:
            $dateFilter = '';
    }

    // Build extra filters from query params
    $extraWhere = '';
    // Status mapping: API -> DB native; also accept DB-native directly
    if ($status !== '') {
        $statusLower = strtolower($status);
        $mapApiToDb = [
            'verified' => 'berhasil',
            'pending' => 'menunggu',
            'rejected' => 'gagal',
        ];
        $validDb = ['berhasil','menunggu','gagal'];
        $dbStatus = isset($mapApiToDb[$statusLower]) ? $mapApiToDb[$statusLower]
                   : (in_array($statusLower, $validDb, true) ? $statusLower : '');
        if ($dbStatus !== '') {
            $extraWhere .= " AND d.status_donasi = ?";
            $params[] = $dbStatus;
        }
    }

    // Method mapping (accept id or alias)
    if ($method !== '') {
        $m = strtolower($method);
        $methodId = null; $inIds = null;
        if (ctype_digit($m)) {
            $methodId = (int)$m;
        } else {
            switch ($m) {
                case '1': case 'qris_statis': $methodId = 1; break;
                case '2': case 'qris_dinamis': $methodId = 2; break;
                case '3': case 'bank_muamalat': case 'bank': case 'transfer': case 'transfer bank': $methodId = 3; break;
                case 'qris': case 'qris_all': $inIds = [1,2]; break;
                default: $methodId = null; $inIds = null; // ignore unknown labels
            }
        }
        if ($methodId !== null) {
            $extraWhere .= " AND d.metode_pembayaran_id = ?";
            $params[] = $methodId;
        } elseif (is_array($inIds) && !empty($inIds)) {
            $placeholders = implode(',', array_fill(0, count($inIds), '?'));
            $extraWhere .= " AND d.metode_pembayaran_id IN ($placeholders)";
            $params = array_merge($params, $inIds);
        }
    }

    // Date range override (explicit start/end)
    if ($startDate !== '' && $endDate !== '') {
        $dateFilter = ' AND DATE(d.tanggal_dibuat) BETWEEN ? AND ?';
        $params[] = $startDate;
        $params[] = $endDate;
    } elseif ($startDate !== '') {
        $dateFilter = ' AND DATE(d.tanggal_dibuat) >= ?';
        $params[] = $startDate;
    } elseif ($endDate !== '') {
        $dateFilter = ' AND DATE(d.tanggal_dibuat) <= ?';
        $params[] = $endDate;
    }

    // Get total donasi (hanya yang berhasil)
    $stmt = $db->prepare("SELECT COALESCE(SUM(d.nominal_donasi), 0) as total FROM donasi d WHERE d.status_donasi = 'berhasil'" . $dateFilter . $extraWhere);
    $stmt->execute($params);
    $totalDonasi = (int)$stmt->fetchColumn();

    // Get total donatur (unique by nomor_whatsapp dinormalisasi) dari donasi berhasil
    $stmt = $db->prepare("SELECT COUNT(DISTINCT REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(d.nomor_whatsapp,'+',''),'-',''),' ',''),'(',''),')','')) as total FROM donasi d WHERE d.status_donasi = 'berhasil' AND d.nomor_whatsapp IS NOT NULL AND TRIM(d.nomor_whatsapp)<>''" . $dateFilter . $extraWhere);
    $stmt->execute($params);
    $totalDonatur = (int)$stmt->fetchColumn();

    // Get total transaksi (semua status) dan total transaksi berhasil
    $stmt = $db->prepare("SELECT COUNT(*) as total FROM donasi d WHERE 1=1" . $dateFilter . $extraWhere);
    $stmt->execute($params);
    $totalTransaksi = (int)$stmt->fetchColumn();

    $stmt = $db->prepare("SELECT COUNT(*) as total FROM donasi d WHERE d.status_donasi = 'berhasil'" . $dateFilter . $extraWhere);
    $stmt->execute($params);
    $totalTransaksiBerhasil = (int)$stmt->fetchColumn();

    // Calculate rata-rata donasi (hanya dari transaksi berhasil)
    $rataRataDonasi = $totalTransaksiBerhasil > 0 ? (int) floor($totalDonasi / $totalTransaksiBerhasil) : 0;

    // Get donasi terbesar (max) dari transaksi berhasil sesuai periode dan filter tambahan
    $stmt = $db->prepare("SELECT COALESCE(MAX(d.nominal_donasi), 0) as max_nominal FROM donasi d WHERE d.status_donasi = 'berhasil'" . $dateFilter . $extraWhere);
    $stmt->execute($params);
    $maxDonasi = (int)$stmt->fetchColumn();

    // Get total donatur baru (first successful donation in period)
    $sqlNewDonors = "SELECT COUNT(*) FROM (
            SELECT REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(d.nomor_whatsapp,'+',''),'-',''),' ',''),'(',''),')','') AS wa_norm,
                   MIN(d.tanggal_dibuat) AS first_success
            FROM donasi d
            WHERE d.status_donasi='berhasil' AND d.nomor_whatsapp IS NOT NULL AND TRIM(d.nomor_whatsapp)<>''
            GROUP BY wa_norm
        ) t WHERE 1=1";
    // Terapkan filter periode pada first_success
    if ($period === 'today') {
        $sqlNewDonors .= " AND DATE(first_success) = CURDATE()";
    } elseif ($period === 'week') {
        $sqlNewDonors .= " AND first_success >= DATE_SUB(NOW(), INTERVAL 7 DAY)";
    } elseif ($period === 'month') {
        $sqlNewDonors .= " AND first_success >= DATE_SUB(NOW(), INTERVAL 30 DAY)";
    } else {
        // all time: biarkan tanpa filter tambahan
    }
    $stmt = $db->prepare($sqlNewDonors);
    $stmt->execute();
    $totalDonaturBaru = (int)$stmt->fetchColumn();

    // Get pending verifikasi count (ikutkan filter tambahan jika ada)
    $stmt = $db->prepare("SELECT COUNT(*) as total FROM donasi d WHERE d.status_donasi = 'menunggu'" . $dateFilter . $extraWhere);
    $stmt->execute($params);
    $pendingVerifikasi = (int)$stmt->fetchColumn();

    // Get donasi hari ini
    $stmt = $db->prepare("SELECT COALESCE(SUM(d.nominal_donasi), 0) as total FROM donasi d WHERE DATE(d.tanggal_dibuat) = CURDATE()");
    $stmt->execute();
    $donasiHariIni = (int)$stmt->fetchColumn();

    // Get donasi minggu ini
    $stmt = $db->prepare("SELECT COALESCE(SUM(d.nominal_donasi), 0) as total FROM donasi d WHERE d.tanggal_dibuat >= DATE_SUB(NOW(), INTERVAL 7 DAY)");
    $stmt->execute();
    $donasiMingguIni = (int)$stmt->fetchColumn();

    // Get donasi bulan ini
    $stmt = $db->prepare("SELECT COALESCE(SUM(d.nominal_donasi), 0) as total FROM donasi d WHERE d.tanggal_dibuat >= DATE_SUB(NOW(), INTERVAL 30 DAY)");
    $stmt->execute();
    $donasiBulanIni = (int)$stmt->fetchColumn();

    // Get top programs
    $stmt = $db->prepare("
        SELECT
            COALESCE(pd.judul, 'Program Tidak Dikenal') as name,
            COALESCE(SUM(d.nominal_donasi), 0) as total,
            ROUND((SUM(d.nominal_donasi) / NULLIF(?, 0)) * 100, 1) as percentage
        FROM donasi d
        LEFT JOIN program_donasi pd ON d.program_donasi_id = pd.id
        WHERE 1=1" . $dateFilter . $extraWhere . "
        GROUP BY d.program_donasi_id, pd.judul
        ORDER BY total DESC
        LIMIT 4
    ");
    $stmt->execute(array_merge([$totalDonasi], $params));
    $topPrograms = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Format top programs
    $topPrograms = array_map(function($program) {
        return [
            'name' => $program['name'],
            'total' => (int)$program['total'],
            'percentage' => (float)$program['percentage']
        ];
    }, $topPrograms);

    // Get status breakdown
    $stmt = $db->prepare("
        SELECT
            d.status_donasi,
            COUNT(*) as count
        FROM donasi d
        WHERE 1=1" . $dateFilter . $extraWhere . "
        GROUP BY d.status_donasi
    ");
    $stmt->execute($params);
    $statusData = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $statusBreakdown = [
        'verified' => 0,
        'pending' => 0,
        'rejected' => 0
    ];

    foreach ($statusData as $status) {
        switch ($status['status_donasi']) {
            case 'berhasil':
                $statusBreakdown['verified'] = (int)$status['count'];
                break;
            case 'menunggu':
                $statusBreakdown['pending'] = (int)$status['count'];
                break;
            case 'gagal':
                $statusBreakdown['rejected'] = (int)$status['count'];
                break;
        }
    }

    // Get method breakdown
    $stmt = $db->prepare("
        SELECT
            d.metode_pembayaran_id,
            COUNT(*) as count
        FROM donasi d
        WHERE 1=1" . $dateFilter . $extraWhere . "
        GROUP BY d.metode_pembayaran_id
    ");
    $stmt->execute($params);
    $methodData = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $methodBreakdown = [
        'transfer_bank' => 0,
        'qris' => 0,
        'ewallet' => 0
    ];

    foreach ($methodData as $method) {
        switch ($method['metode_pembayaran_id']) {
            case 1:
                $methodBreakdown['transfer_bank'] = (int)$method['count'];
                break;
            case 2:
                $methodBreakdown['qris'] = (int)$method['count'];
                break;
            case 3:
                $methodBreakdown['ewallet'] = (int)$method['count'];
                break;
        }
    }

    // Calculate growth rate (comparing to previous period)
    $previousPeriodTotal = 0;
    if ($period === 'month') {
        $stmt = $db->prepare("SELECT COALESCE(SUM(d.nominal_donasi), 0) as total FROM donasi d WHERE d.tanggal_dibuat >= DATE_SUB(NOW(), INTERVAL 60 DAY) AND d.tanggal_dibuat < DATE_SUB(NOW(), INTERVAL 30 DAY)");
        $stmt->execute();
        $previousPeriodTotal = (int)$stmt->fetchColumn();
    } else {
        // For other periods, use previous month as comparison
        $stmt = $db->prepare("SELECT COALESCE(SUM(d.nominal_donasi), 0) as total FROM donasi d WHERE d.tanggal_dibuat >= DATE_SUB(NOW(), INTERVAL 60 DAY) AND d.tanggal_dibuat < DATE_SUB(NOW(), INTERVAL 30 DAY)");
        $stmt->execute();
        $previousPeriodTotal = (int)$stmt->fetchColumn();
    }

    $growthRate = $previousPeriodTotal > 0 ? round((($totalDonasi - $previousPeriodTotal) / $previousPeriodTotal) * 100, 1) : 0;

    // Assemble stats
    $stats = [
        'totalDonasi' => $totalDonasi,
        'total_amount' => $totalDonasi,
        'totalDonatur' => $totalDonatur,
        'total_donors' => $totalDonatur,
        'totalDonaturBaru' => $totalDonaturBaru,
        // alias for frontend compatibility
        'newDonors' => $totalDonaturBaru,
        'totalTransaksi' => $totalTransaksi,
        'rataRataDonasi' => $rataRataDonasi,
        'avg_amount' => $rataRataDonasi,
        // provide both canonical and alias keys for frontend compatibility
        'maxDonasi' => $maxDonasi,
        'max_amount' => $maxDonasi,
        'pendingVerifikasi' => $pendingVerifikasi,
        'donasiHariIni' => $donasiHariIni,
        'donasiMingguIni' => $donasiMingguIni,
        'donasiBulanIni' => $donasiBulanIni,
        'growthRate' => $growthRate,
        'topPrograms' => $topPrograms,
        'statusBreakdown' => $statusBreakdown,
        'methodBreakdown' => $methodBreakdown
    ];

    // Format response
    $response = [
        'success' => true,
        'data' => $stats,
        'period' => $period,
        'last_updated' => date('Y-m-d H:i:s'),
        'timestamp' => time()
    ];

    echo json_encode($response);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Internal server error',
        'message' => $e->getMessage(),
        'timestamp' => date('Y-m-d H:i:s')
    ]);
}
?>
