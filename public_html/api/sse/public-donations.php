<?php
/**
 * Public Donations Polling Endpoint (formerly SSE)
 * Returns JSON data for public donation pages via short polling.
 * Each request returns data once and exits — no persistent connection.
 *
 * Query params:
 *   action  = stats | programs | donations | messages | all (default: all)
 *   since   = last donation ID seen (for incremental donation_received)
 *
 * Integrated with Database.php and binaummah.sql
 */

// Enforce timezone to align DATE() filters with local day
date_default_timezone_set('Asia/Jakarta');

// Load .env for direct API access (bypassing index.php)
require_once dirname(dirname(__DIR__)) . '/api/_env_bootstrap.php';

// Include required files with absolute paths (three levels up from public_html/api/sse -> project root)
$projectRoot = dirname(dirname(dirname(__DIR__)));
$configPath = $projectRoot . '/application/config/Database.php';
$modelPath = $projectRoot . '/application/models/PublicDonationModel.php';

if (!file_exists($configPath)) {
    http_response_code(500);
    die(json_encode(['error' => 'Database config not found']));
}
if (!file_exists($modelPath)) {
    http_response_code(500);
    die(json_encode(['error' => 'PublicDonationModel not found']));
}

require_once $configPath;
require_once $modelPath;

// JSON response headers (NOT SSE — request completes immediately)
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Headers: Cache-Control, X-Requested-With');

/**
 * Get real-time donation statistics from database
 * @return array|null
 */
function getDonationStatsFromDB() {
    try {
        // Use the same logic as the working stats API
        $db = Database::getInstance()->getConnection();

        // Get current date for today's stats
        $today = date('Y-m-d');
        $thisMonth = date('Y-m');

        // Query total donations
        $totalDonationsStmt = $db->prepare("
            SELECT COALESCE(SUM(nominal_donasi), 0) as total_donations
            FROM donasi WHERE status_donasi = 'berhasil'
        ");
        $totalDonationsStmt->execute();
        $totalDonations = $totalDonationsStmt->fetchColumn() ?: 0;

        // Total donors (admin/private logic): distinct normalized nomor_whatsapp from successful donations
        $totalDonorsStmt = $db->prepare("
            SELECT COUNT(DISTINCT REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(nomor_whatsapp,'+',''),'-',''),' ',''),'(',''),')','')) AS total_donors
            FROM donasi
            WHERE status_donasi = 'berhasil'
              AND nomor_whatsapp IS NOT NULL AND TRIM(nomor_whatsapp) <> ''
        ");
        $totalDonorsStmt->execute();
        $totalDonors = $totalDonorsStmt->fetchColumn() ?: 0;

        // Query active programs
        $activeProgramsStmt = $db->prepare("
            SELECT COUNT(*) as active_programs
            FROM program_donasi WHERE status = 'aktif'
        ");
        $activeProgramsStmt->execute();
        $activePrograms = $activeProgramsStmt->fetchColumn() ?: 0;

        // Query completed programs
        $completedProgramsStmt = $db->prepare("
            SELECT COUNT(*) as completed_programs
            FROM program_donasi WHERE status = 'selesai'
        ");
        $completedProgramsStmt->execute();
        $completedPrograms = $completedProgramsStmt->fetchColumn() ?: 0;

        // Query today's donations
        $todayDonationsStmt = $db->prepare("
            SELECT
                   COALESCE(SUM(nominal_donasi),0) as today_donations,
                   COUNT(*) as today_count
            FROM donasi
            WHERE status_donasi = 'berhasil'
            AND DATE(COALESCE(tanggal_verifikasi, tanggal_dibuat)) = ?
        ");
        $todayDonationsStmt->execute([$today]);
        $todayData = $todayDonationsStmt->fetch(PDO::FETCH_ASSOC);
        $todayDonations = $todayData['today_donations'] ?: 0;
        $todayCount = $todayData['today_count'] ?: 0;

        // Donatur baru bulan ini: first successful donation month (by verification time if available)
        $sqlNewDonors = "SELECT COUNT(*) FROM (
                            SELECT REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(nomor_whatsapp,'+',''),'-',''),' ',''),'(',''),')','') AS wa_norm,
                                   MIN(COALESCE(tanggal_verifikasi, tanggal_dibuat)) AS first_success
                            FROM donasi
                            WHERE status_donasi='berhasil' AND nomor_whatsapp IS NOT NULL AND TRIM(nomor_whatsapp)<>''
                            GROUP BY wa_norm
                         ) t
                         WHERE DATE_FORMAT(first_success, '%Y-%m') = ?";
        $stmtNew = $db->prepare($sqlNewDonors);
        $stmtNew->execute([$thisMonth]);
        $newDonorsThisMonth = (int)$stmtNew->fetchColumn();
        $donorsGrowthLabel = '+' . number_format($newDonorsThisMonth, 0, ',', '.') . ' donatur baru';

        return [
            'total_donations' => (int)$totalDonations,
            'total_donors' => (int)$totalDonors,
            'active_programs' => (int)$activePrograms,
            'completed_programs' => (int)$completedPrograms,
            'today_donations' => (int)$todayDonations,
            'today_count' => (int)$todayCount,
            'donations_growth' => 0, // keep simple for now
            'donors_growth' => $donorsGrowthLabel
        ];

    } catch (Exception $e) {
        error_log("Error getting donation stats from DB: " . $e->getMessage());
        return null;
    }
}

/**
 * Get recent donation messages from database
 */
function getRecentMessagesFromDB() {
    try {
        $model = new PublicDonationModel();
        $messages = $model->getRecentDonationMessages(1);

        if (!empty($messages)) {
            return $messages[0];
        }

        // Return null jika tidak ada data real
        return null;

    } catch (Exception $e) {
        error_log("Error getting messages from DB: " . $e->getMessage());
        return null;
    }
}

/**
 * Get latest successful donation (ONLY from donasi table - no qris_log)
 */
function getLatestSuccessfulDonationProgramId() {
    try {
        $db = Database::getInstance()->getConnection();
        // Get last successful donation from donasi table only
        $sql = "SELECT program_donasi_id AS program_id, COALESCE(tanggal_verifikasi, tanggal_dibuat) AS waktu
                FROM donasi
                WHERE status_donasi = 'berhasil' AND program_donasi_id IS NOT NULL
                ORDER BY COALESCE(tanggal_verifikasi, tanggal_dibuat) DESC
                LIMIT 1";
        $stmt = $db->query($sql);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ? (int)$row['program_id'] : null;
    } catch (Exception $e) {
        error_log('SSE getLatestSuccessfulDonationProgramId error: ' . $e->getMessage());
        return null;
    }
}

/**
 * Get program aggregates (collected amount and donor count) from donasi table only
 */
function getProgramAggregates($programId) {
    try {
        $db = Database::getInstance()->getConnection();
        // Aggregate ONLY from donasi table - no qris_log
        $stmt = $db->prepare("SELECT
            COALESCE(SUM(nominal_donasi),0) AS collected,
            COUNT(*) AS donors
            FROM donasi
            WHERE status_donasi='berhasil' AND program_donasi_id = ?");
        $stmt->execute([$programId]);
        $a = $stmt->fetch(PDO::FETCH_ASSOC) ?: ['collected'=>0,'donors'=>0];

        $collected = (int)$a['collected'];
        $donors = (int)$a['donors'];

        // Target & name
        $stmt = $db->prepare("SELECT judul, target_nominal FROM program_donasi WHERE id = ?");
        $stmt->execute([$programId]);
        $p = $stmt->fetch(PDO::FETCH_ASSOC);
        $target = (int)($p['target_nominal'] ?? 0);
        $percentage = $target > 0 ? min(100, ($collected / $target) * 100) : 0;

        return [
            'program_id' => (int)$programId,
            'program_name' => $p['judul'] ?? '',
            'new_collected' => $collected,
            'new_percentage' => round($percentage, 1),
            'new_donor_count' => $donors
        ];
    } catch (Exception $e) {
        error_log('SSE getProgramAggregates error: ' . $e->getMessage());
        return null;
    }
}

/**
 * Get all active programs with their current aggregated data
 */
function getAllActiveProgramsWithAggregates() {
    try {
        $db = Database::getInstance()->getConnection();
        $sql = "SELECT
            pd.id as program_id,
            pd.judul as program_name,
            pd.target_nominal,
            COALESCE(SUM(d.nominal_donasi), 0) as collected,
            COUNT(d.id) as donors
            FROM program_donasi pd
            LEFT JOIN donasi d ON pd.id = d.program_donasi_id AND d.status_donasi = 'berhasil'
            WHERE pd.status = 'aktif'
            GROUP BY pd.id, pd.judul, pd.target_nominal
            ORDER BY pd.id";

        $stmt = $db->query($sql);
        $results = [];

        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $target = (int)$row['target_nominal'];
            $collected = (int)$row['collected'];
            $percentage = $target > 0 ? min(100, ($collected / $target) * 100) : 0;

            $results[] = [
                'program_id' => (int)$row['program_id'],
                'program_name' => $row['program_name'],
                'new_collected' => $collected,
                'new_percentage' => round($percentage, 1),
                'new_donor_count' => (int)$row['donors']
            ];
        }

        return $results;
    } catch (Exception $e) {
        error_log('SSE getAllActiveProgramsWithAggregates error: ' . $e->getMessage());
        return [];
    }
}

/**
 * Main polling handler — returns JSON once and exits
 */
try {
    $action = isset($_GET['action']) ? $_GET['action'] : 'all';
    $sinceId = isset($_GET['since']) ? (int)$_GET['since'] : 0;

    $response = ['timestamp' => time()];

    // Stats
    if ($action === 'all' || $action === 'stats') {
        $stats = getDonationStatsFromDB();
        if ($stats) {
            $response['stats'] = $stats;
        }
    }

    // Programs progress
    if ($action === 'all' || $action === 'programs') {
        $programs = getAllActiveProgramsWithAggregates();
        $response['programs'] = $programs;
    }

    // New donations since last seen ID
    if ($action === 'all' || $action === 'donations') {
        $donations = [];
        try {
            $db = Database::getInstance()->getConnection();

            // If no since param, just return the max ID so the client knows the baseline
            if ($sinceId <= 0) {
                $stmtMax = $db->query("SELECT MAX(id) FROM donasi WHERE status_donasi='berhasil'");
                $maxId = $stmtMax->fetchColumn();
                $response['last_donation_id'] = $maxId ? (int)$maxId : 0;
            } else {
                $stmt = $db->prepare("SELECT id, anonim, nama_lengkap, nominal_donasi, program_donasi_id AS program_id, COALESCE(tanggal_verifikasi, tanggal_dibuat) AS ts
                                       FROM donasi
                                       WHERE status_donasi='berhasil' AND id > ?
                                       ORDER BY id ASC
                                       LIMIT 10");
                $stmt->execute([$sinceId]);
                $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
                foreach ($rows as $row) {
                    $displayName = ((int)$row['anonim'] === 1) ? 'Hamba Allah' : (trim($row['nama_lengkap']) ?: 'Hamba Allah');
                    $donations[] = [
                        'id' => (int)$row['id'],
                        'display_name' => $displayName,
                        'anonim' => (int)$row['anonim'],
                        'amount' => (int)$row['nominal_donasi'],
                        'program_id' => $row['program_id'] !== null ? (int)$row['program_id'] : null,
                        'status' => 'berhasil',
                        'timestamp' => strtotime($row['ts']) ?: time()
                    ];
                }
                $response['donations'] = $donations;
                // Return the latest ID so the client can use it for the next poll
                $response['last_donation_id'] = !empty($donations) ? $donations[count($donations) - 1]['id'] : $sinceId;
            }
        } catch (Exception $e) {
            error_log('Polling donation check error: ' . $e->getMessage());
            $response['last_donation_id'] = $sinceId;
        }
    }

    // Recent messages
    if ($action === 'all' || $action === 'messages') {
        $message = getRecentMessagesFromDB();
        if ($message !== null) {
            $response['message'] = $message;
        }
    }

    echo json_encode($response);

} catch (Exception $e) {
    error_log("Polling Error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Internal server error']);
}
?>
