<?php
/**
 * API Beranda Stats
 * Endpoint untuk statistik real-time di beranda
 **/

header('Content-Type: application/json');
header('Cache-Control: no-cache, must-revalidate');
header('Expires: Sat, 26 Jul 1997 05:00:00 GMT');

// CORS Headers
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');
header('Access-Control-Allow-Headers: Content-Type');

try {
    // Include Database config (naik 3 level ke application/)
    require_once __DIR__ . '/../../../application/config/Database.php';

    // Use Database singleton instance
    $database = Database::getInstance();
    $pdo = $database->getConnection();

    // Get current date for today's stats
    $today = date('Y-m-d');
    $thisMonth = date('Y-m');
    $lastMonth = date('Y-m', strtotime('-1 month'));

    // Debug: Check if donasi table has data
    $debugStmt = $pdo->prepare("SELECT COUNT(*) as total FROM donasi");
    $debugStmt->execute();
    $totalDonasi = $debugStmt->fetchColumn();
    error_log("DEBUG STATS: Total donasi records: " . $totalDonasi);
    
    // Debug: Check berhasil donations
    $debugStmt2 = $pdo->prepare("SELECT COUNT(*) as berhasil, SUM(nominal_donasi) as total_nominal FROM donasi WHERE status_donasi = 'berhasil'");
    $debugStmt2->execute();
    $debugResult = $debugStmt2->fetch(PDO::FETCH_ASSOC);
    error_log("DEBUG STATS: Berhasil donations: " . $debugResult['berhasil'] . ", Total nominal: " . $debugResult['total_nominal']);

    // Query total donations
    $totalDonationsQuery = "
        SELECT
            COALESCE(SUM(nominal_donasi), 0) as total_donations
        FROM donasi
        WHERE status_donasi = 'berhasil'
    ";
    $totalDonationsStmt = $pdo->prepare($totalDonationsQuery);
    $totalDonationsStmt->execute();
    $totalDonations = $totalDonationsStmt->fetchColumn() ?: 0;
    error_log("DEBUG STATS: Total donations query result: " . var_export($totalDonations, true));
    error_log("DEBUG STATS: Total donations (int): " . (int)$totalDonations);

    // Query total donors (unique) by normalized nomor_whatsapp
    // Normalize by stripping '+', spaces, dashes, parentheses for accurate distinct counts
    $totalDonorsQuery = "
        SELECT COUNT(DISTINCT
            REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(nomor_whatsapp, '+', ''), '-', ''), ' ', ''), '(', ''), ')', '')
        ) as total_donors
        FROM donasi
        WHERE status_donasi = 'berhasil'
          AND nomor_whatsapp IS NOT NULL AND TRIM(nomor_whatsapp) <> ''
    ";
    $totalDonorsStmt = $pdo->prepare($totalDonorsQuery);
    $totalDonorsStmt->execute();
    $totalDonors = $totalDonorsStmt->fetchColumn() ?: 0;

    // Query active programs
    $activeProgramsQuery = "
        SELECT COUNT(*) as active_programs
        FROM program_donasi
        WHERE status = 'aktif'
    ";
    $activeProgramsStmt = $pdo->prepare($activeProgramsQuery);
    $activeProgramsStmt->execute();
    $activePrograms = $activeProgramsStmt->fetchColumn() ?: 0;

    // Query completed programs
    $completedProgramsQuery = "
        SELECT COUNT(*) as completed_programs
        FROM program_donasi
        WHERE status = 'selesai'
    ";
    $completedProgramsStmt = $pdo->prepare($completedProgramsQuery);
    $completedProgramsStmt->execute();
    $completedPrograms = $completedProgramsStmt->fetchColumn() ?: 0;

    // Query today's donations
    $todayDonationsQuery = "
        SELECT
            COALESCE(SUM(nominal_donasi), 0) as today_donations,
            COUNT(*) as today_count
        FROM donasi
        WHERE status_donasi = 'berhasil'
        AND DATE(tanggal_dibuat) = ?
    ";
    $todayDonationsStmt = $pdo->prepare($todayDonationsQuery);
    $todayDonationsStmt->execute([$today]);
    $todayStats = $todayDonationsStmt->fetch();
    $todayDonations = $todayStats['today_donations'] ?: 0;
    $todayCount = $todayStats['today_count'] ?: 0;

    // Calculate growth for this month vs last month
    $thisMonthDonationsQuery = "
        SELECT COALESCE(SUM(nominal_donasi), 0) as month_donations
        FROM donasi
        WHERE status_donasi = 'berhasil'
        AND DATE_FORMAT(tanggal_dibuat, '%Y-%m') = ?
    ";
    $thisMonthStmt = $pdo->prepare($thisMonthDonationsQuery);
    $thisMonthStmt->execute([$thisMonth]);
    $thisMonthDonations = $thisMonthStmt->fetchColumn() ?: 0;

    $lastMonthStmt = $pdo->prepare($thisMonthDonationsQuery);
    $lastMonthStmt->execute([$lastMonth]);
    $lastMonthDonations = $lastMonthStmt->fetchColumn() ?: 1; // Avoid division by zero

    // Calculate percentage growth
    $donationsGrowth = 0;
    if ($lastMonthDonations > 0) {
        $donationsGrowth = (($thisMonthDonations - $lastMonthDonations) / $lastMonthDonations) * 100;
    }

    // Calculate new donors this month (unique nomor_whatsapp that haven't appeared before this month)
    $newDonorsQuery = "
        SELECT COUNT(DISTINCT
            REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(d1.nomor_whatsapp, '+', ''), '-', ''), ' ', ''), '(', ''), ')', '')
        ) as new_donors
        FROM donasi d1
        WHERE d1.status_donasi = 'berhasil'
          AND d1.nomor_whatsapp IS NOT NULL AND TRIM(d1.nomor_whatsapp) <> ''
          AND DATE_FORMAT(d1.tanggal_dibuat, '%Y-%m') = ?
          AND NOT EXISTS (
              SELECT 1 FROM donasi d2
              WHERE d2.status_donasi = 'berhasil'
                AND d2.nomor_whatsapp IS NOT NULL AND TRIM(d2.nomor_whatsapp) <> ''
                AND DATE_FORMAT(d2.tanggal_dibuat, '%Y-%m') < ?
                AND REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(d2.nomor_whatsapp, '+', ''), '-', ''), ' ', ''), '(', ''), ')', '') =
                    REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(d1.nomor_whatsapp, '+', ''), '-', ''), ' ', ''), '(', ''), ')', '')
          )
    ";
    $newDonorsStmt = $pdo->prepare($newDonorsQuery);
    $newDonorsStmt->execute([$thisMonth, $thisMonth]);
    $newDonors = $newDonorsStmt->fetchColumn() ?: 0;

    // Prepare response
    $response = [
        'success' => true,
        'data' => [
            'total_donations' => (int)$totalDonations,
            'total_donors' => (int)$totalDonors,
            'active_programs' => (int)$activePrograms,
            'completed_programs' => (int)$completedPrograms,
            'today_donations' => (int)$todayDonations,
            'today_count' => (int)$todayCount,
            'donations_growth' => round($donationsGrowth, 1),
            'donors_growth' => (int)$newDonors
        ],
        'timestamp' => date('Y-m-d H:i:s'),
        'debug_info' => [
            'today' => $today,
            'this_month' => $thisMonth,
            'last_month' => $lastMonth,
            'this_month_donations' => (int)$thisMonthDonations,
            'last_month_donations' => (int)$lastMonthDonations,
            'total_donasi_records' => (int)$totalDonasi
        ]
    ];

    echo json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Database connection failed',
        'message' => $e->getMessage(),
        'timestamp' => date('Y-m-d H:i:s')
    ], JSON_PRETTY_PRINT);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Server error',
        'message' => $e->getMessage(),
        'timestamp' => date('Y-m-d H:i:s')
    ], JSON_PRETTY_PRINT);
}
?>
