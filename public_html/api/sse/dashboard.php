<?php
// Enforce PHP timezone for this endpoint
date_default_timezone_set('Asia/Jakarta');
/**
 * Dashboard SSE Endpoint
 * Streams real-time dashboard statistics and updates
 * URL: /api/sse/dashboard.php
 */

// Disable time limit for long-running SSE
set_time_limit(0);
ignore_user_abort(true);
@ini_set('output_buffering', 'off');
@ini_set('zlib.output_compression', 0);
@ini_set('implicit_flush', 1);
ob_implicit_flush(true);

// SSE Headers
header('Content-Type: text/event-stream');
header('Cache-Control: no-cache');
header('Connection: keep-alive');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Headers: Cache-Control');
// Anti-buffering headers for proxies/servers
header('X-Accel-Buffering: no'); // Nginx
header('Content-Encoding: none');

// Disable and flush any existing PHP output buffers completely
while (ob_get_level() > 0) {
    @ob_end_flush();
}

// Send initial padding to kick-start SSE stream and bypass buffering
echo ": " . str_repeat(' ', 2048) . "\n\n";
flush();

/**
 * Send SSE event
 */
function sendSSE($event, $data, $id = null) {
    if ($id) {
        echo "id: $id\n";
    }
    echo "event: $event\n";
    echo "data: " . json_encode($data) . "\n\n";

    // Force output to browser
    if (ob_get_level()) {
        ob_flush();
    }
    flush();
}

// Include Database and any models if needed
require_once __DIR__ . '/../_env_bootstrap.php';
require_once __DIR__ . '/../../../application/config/Database.php';

/**
 * Get dashboard statistics from DB
 */
function getDashboardStatsFromDB() {
    try {
        $db = Database::getInstance()->getConnection();

        // Total donasi (berhasil)
        $stmt = $db->query("SELECT COALESCE(SUM(nominal_donasi),0) FROM donasi WHERE status_donasi='berhasil'");
        $totalDonasi = (int)$stmt->fetchColumn();

        // Total donatur unik by normalized nomor_whatsapp
        $stmt = $db->query("SELECT COUNT(DISTINCT REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(nomor_whatsapp,'+',''),'-',''),' ',''),'(',''),')',''))
                           FROM donasi WHERE status_donasi='berhasil' AND nomor_whatsapp IS NOT NULL AND TRIM(nomor_whatsapp)<>''");
        $totalDonatur = (int)$stmt->fetchColumn();

        // Program aktif
        $stmt = $db->query("SELECT COUNT(*) FROM program_donasi WHERE status='aktif'");
        $programAktif = (int)$stmt->fetchColumn();

        // Total program (untuk progress program aktif)
        $stmt = $db->query("SELECT COUNT(*) FROM program_donasi");
        $totalProgram = (int)$stmt->fetchColumn();

        // Total transaksi berhasil (semua waktu)
        $stmt = $db->query("SELECT COUNT(*) FROM donasi WHERE status_donasi='berhasil'");
        $totalTransaksi = (int)$stmt->fetchColumn();

        // Total transaksi pada program donasi aktif (semua waktu)
        $sqlActiveTx = "SELECT COUNT(*)
                        FROM donasi d
                        INNER JOIN program_donasi pd ON pd.id = d.program_donasi_id
                        WHERE d.status_donasi='berhasil' AND pd.status='aktif'";
        $stmt = $db->query($sqlActiveTx);
        $activeProgramTransactions = (int)$stmt->fetchColumn();

        // Growth donasi: bulan ini vs bulan lalu (persen)
        $thisMonth = date('Y-m');
        $lastMonth = date('Y-m', strtotime('-1 month'));
        $stmt = $db->prepare("SELECT COALESCE(SUM(nominal_donasi),0) FROM donasi WHERE status_donasi='berhasil' AND DATE_FORMAT(tanggal_dibuat,'%Y-%m')=?");
        $stmt->execute([$thisMonth]);
        $thisMonthAmt = (int)$stmt->fetchColumn();
        $stmt->execute([$lastMonth]);
        $lastMonthAmt = (int)$stmt->fetchColumn();
        $donasiGrowth = ($lastMonthAmt > 0) ? sprintf('%+d%%', (int)round((($thisMonthAmt - $lastMonthAmt) / $lastMonthAmt) * 100)) : '+0%';

        // Donatur baru: jumlah donor unik (by WA dinormalisasi) yang FIRST successful donation-nya terjadi bulan ini
        $sqlNewDonors = "SELECT COUNT(*) FROM (
                            SELECT REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(nomor_whatsapp,'+',''),'-',''),' ',''),'(',''),')','') AS wa_norm,
                                   MIN(tanggal_dibuat) AS first_success
                            FROM donasi
                            WHERE status_donasi='berhasil' AND nomor_whatsapp IS NOT NULL AND TRIM(nomor_whatsapp)<>''
                            GROUP BY wa_norm
                         ) t
                         WHERE DATE_FORMAT(first_success, '%Y-%m') = ?";
        $stmt = $db->prepare($sqlNewDonors);
        $stmt->execute([$thisMonth]);
        $newDonorsThisMonth = (int)$stmt->fetchColumn();
        $donaturGrowth = '+' . number_format($newDonorsThisMonth, 0, ',', '.') . ' donatur baru';

        // Growth transaksi: count berhasil bulan ini vs bulan lalu
        $stmt = $db->prepare("SELECT COUNT(*) FROM donasi WHERE status_donasi='berhasil' AND DATE_FORMAT(tanggal_dibuat,'%Y-%m')=?");
        $stmt->execute([$thisMonth]);
        $thisTx = (int)$stmt->fetchColumn();
        $stmt->execute([$lastMonth]);
        $lastTx = (int)$stmt->fetchColumn();
        $transaksiGrowth = ($lastTx > 0) ? sprintf('%+d%%', (int)round((($thisTx - $lastTx) / $lastTx) * 100)) : '+0%';

        // Progress metrics (0..100)
        // - donasi (progress bulanan): total donasi BERHASIL bulan ini vs total target nominal dari program aktif
        $stmt = $db->query("SELECT COALESCE(SUM(target_nominal),0) FROM program_donasi WHERE status='aktif'");
        $sumTargetAktif = (int)$stmt->fetchColumn();
        $progressDonasi = ($sumTargetAktif > 0) ? min(100, (int)round(($thisMonthAmt / $sumTargetAktif) * 100)) : 0;
        // - transaksi: transaksi berhasil bulan ini dibanding bulan lalu
        $progressTransaksi = ($lastTx > 0) ? min(100, (int)round(($thisTx / max(1, $lastTx)) * 100)) : 0;
        // - program_aktif: completion rate = program aktif selesai / total program aktif
        $sqlCompleted = "SELECT COUNT(*)
                         FROM program_donasi pd
                         LEFT JOIN (
                            SELECT program_donasi_id, COALESCE(SUM(nominal_donasi),0) AS terkumpul
                            FROM donasi WHERE status_donasi='berhasil'
                            GROUP BY program_donasi_id
                         ) s ON s.program_donasi_id = pd.id
                         WHERE pd.status='aktif' AND COALESCE(s.terkumpul,0) >= COALESCE(pd.target_nominal,0) AND COALESCE(pd.target_nominal,0) > 0";
        $stmt = $db->query($sqlCompleted);
        $completedActive = (int)$stmt->fetchColumn();
        $progressProgramAktif = ($programAktif > 0) ? min(100, (int)round(($completedActive / $programAktif) * 100)) : 0;

        return [
            'total_donasi' => $totalDonasi,
            'total_donatur' => $totalDonatur,
            'program_aktif' => $programAktif,
            'total_transaksi' => $totalTransaksi,
            'growth' => [
                'donasi' => $donasiGrowth,
                'donatur' => $donaturGrowth,
                'transaksi' => $transaksiGrowth,
                // Untuk kartu Program Aktif, tampilkan total transaksi pada program aktif
                'program' => $activeProgramTransactions . ' transaksi',
            ],
            'progress' => [
                'donasi' => $progressDonasi,
                'transaksi' => $progressTransaksi,
                'program_aktif' => $progressProgramAktif
            ],
            'timestamp' => time()
        ];
    } catch (Exception $e) {
        error_log('Dashboard SSE getDashboardStatsFromDB error: ' . $e->getMessage());
        return null;
    }
}

/**
 * Get recent activity from DB (donations and latest programs)
 */
function getRecentActivityFromDB() {
    try {
        $db = Database::getInstance()->getConnection();

        // Latest successful donation
        $stmt = $db->query("SELECT nama_lengkap AS nama, nominal_donasi AS amount, COALESCE(tanggal_verifikasi, tanggal_dibuat) AS waktu,
                                    pd.judul AS program
                             FROM donasi d
                             LEFT JOIN program_donasi pd ON pd.id = d.program_donasi_id
                             WHERE d.status_donasi='berhasil'
                             ORDER BY COALESCE(d.tanggal_verifikasi, d.tanggal_dibuat) DESC
                             LIMIT 1");
        $donasi = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($donasi) {
            return [
                'type' => 'donasi',
                'message' => 'Donasi baru dari ' . ($donasi['nama'] ?: 'Donatur'),
                'amount' => (int)$donasi['amount'],
                'time' => date('H:i:s', strtotime($donasi['waktu'])),
                'program' => $donasi['program'],
                'icon' => '💰'
            ];
        }

        // Latest program created (by created timestamp)
        $stmt = $db->query("SELECT judul, COALESCE(tanggal_dibuat, NOW()) AS dibuat_pada
                             FROM program_donasi
                             ORDER BY COALESCE(tanggal_dibuat, NOW()) DESC
                             LIMIT 1");
        $program = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($program) {
            return [
                'type' => 'program',
                'message' => 'Program baru: ' . $program['judul'],
                'time' => date('H:i:s', strtotime($program['dibuat_pada'])),
                'icon' => '🆕'
            ];
        }

        return null;
    } catch (Exception $e) {
        error_log('Dashboard SSE getRecentActivityFromDB error: ' . $e->getMessage());
        return null;
    }
}

/**
 * Get chart data from DB
 */
function getChartDataFromDB() {
    try {
        $db = Database::getInstance()->getConnection();
        $data = [
            'donasi_bulanan' => [],
            'program_distribusi' => []
        ];

        // Monthly donations last 12 months
        $stmt = $db->query("SELECT DATE_FORMAT(tanggal_dibuat, '%Y-%m') AS ym,
                                    COALESCE(SUM(nominal_donasi),0) AS amount,
                                    COUNT(*) AS count
                             FROM donasi
                             WHERE status_donasi='berhasil'
                             GROUP BY ym
                             ORDER BY ym DESC
                             LIMIT 12");
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        // Reverse to chronological ascending
        $rows = array_reverse($rows);
        foreach ($rows as $r) {
            $data['donasi_bulanan'][] = [
                'month' => $r['ym'],
                'amount' => (int)$r['amount'],
                'count' => (int)$r['count']
            ];
        }

        // Program distribution by kategori with collected totals
        $sql = "SELECT COALESCE(k.nama_kategori, 'Lainnya') AS kategori, COALESCE(SUM(d.nominal_donasi),0) AS amount
                FROM program_donasi pd
                LEFT JOIN kategori k ON pd.kategori_id = k.id
                LEFT JOIN donasi d ON d.program_donasi_id = pd.id AND d.status_donasi='berhasil'
                GROUP BY k.nama_kategori
                ORDER BY amount DESC";
        $stmt = $db->query($sql);
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $data['program_distribusi'][] = [
                'kategori' => $row['kategori'] ?: 'Lainnya',
                'amount' => (int)$row['amount']
            ];
        }

        return $data;
    } catch (Exception $e) {
        error_log('Dashboard SSE getChartDataFromDB error: ' . $e->getMessage());
        return null;
    }
}

// Main SSE loop
try {
    $db = Database::getInstance()->getConnection();
    // Send initial connection event
    sendSSE('connected', [
        'message' => 'Dashboard SSE connected',
        'server_time' => date('Y-m-d H:i:s')
    ], 'conn_' . time());

    $eventId = 1;
    $lastStatsUpdate = 0;
    $lastChartUpdate = 0;
    $lastHeartbeat = 0;
    // Initialize last seen IDs to current max to avoid flooding on first connect
    $lastDonationId = (int)$db->query("SELECT COALESCE(MAX(id),0) FROM donasi")->fetchColumn();
    $lastProgramId  = (int)$db->query("SELECT COALESCE(MAX(id),0) FROM program_donasi")->fetchColumn();

    // Emit initial snapshot for recent lists (SSE-only, no polling)
    try {
        // Last 5 donations (berhasil/menunggu) by latest activity time
        $sqlInitDon = "SELECT d.id,
                              COALESCE(NULLIF(TRIM(d.nama_lengkap), ''), 'Donatur') AS nama,
                              d.nominal_donasi AS amount,
                              COALESCE(d.tanggal_verifikasi, d.tanggal_dibuat) AS waktu,
                              d.status_donasi,
                              pd.judul AS program
                       FROM donasi d
                       LEFT JOIN program_donasi pd ON pd.id = d.program_donasi_id
                       WHERE d.status_donasi IN ('berhasil','menunggu')
                       ORDER BY COALESCE(d.tanggal_verifikasi, d.tanggal_dibuat) DESC
                       LIMIT 5";
        $initDonations = $db->query($sqlInitDon, PDO::FETCH_ASSOC)->fetchAll();
        // Loop from oldest to newest so final order in DOM is newest on top without reordering
        for ($i = count($initDonations) - 1; $i >= 0; $i--) {
            $row = $initDonations[$i];
            $payload = [
                'type' => 'donasi',
                'message' => 'Donasi ' . ($row['status_donasi'] === 'berhasil' ? 'berhasil' : 'menunggu') . ' dari ' . ($row['nama'] ?: 'Donatur'),
                'amount' => (int)$row['amount'],
                'time' => date('H:i:s', strtotime($row['waktu'])),
                'program' => $row['program'],
                'icon' => '💰'
            ];
            sendSSE('activity_update', $payload, 'init_activity_donasi_' . $eventId++);
        }

        // Last 3 programs by latest created timestamp, include progress (terkumpul/target)
        $sqlInitProg = "SELECT pd.id,
                               pd.judul,
                               COALESCE(pd.tanggal_dibuat, NOW()) AS dibuat_pada,
                               COALESCE(pd.target_nominal, 0) AS target,
                               COALESCE(SUM(CASE WHEN d.status_donasi='berhasil' THEN d.nominal_donasi ELSE 0 END), 0) AS terkumpul
                        FROM program_donasi pd
                        LEFT JOIN donasi d ON d.program_donasi_id = pd.id
                        GROUP BY pd.id, pd.judul, pd.tanggal_dibuat, pd.target_nominal
                        ORDER BY COALESCE(pd.tanggal_dibuat, NOW()) DESC
                        LIMIT 3";
        $initPrograms = $db->query($sqlInitProg, PDO::FETCH_ASSOC)->fetchAll();
        for ($i = count($initPrograms) - 1; $i >= 0; $i--) {
            $pr = $initPrograms[$i];
            $target = (int)$pr['target'];
            $terkumpul = (int)$pr['terkumpul'];
            $progress = ($target > 0) ? min(100, (int)round(($terkumpul / $target) * 100)) : 0;
            $payload = [
                'type' => 'program',
                'message' => 'Program baru: ' . $pr['judul'],
                'time' => date('H:i:s', strtotime($pr['dibuat_pada'])),
                'terkumpul' => $terkumpul,
                'progress' => $progress,
                'icon' => '🆕'
            ];
            sendSSE('activity_update', $payload, 'init_activity_program_' . $eventId++);
        }
    } catch (Exception $e) {
        // Non-fatal, continue streaming
        error_log('Dashboard SSE initial snapshot error: ' . $e->getMessage());
    }

    while (true) {
        // If client disconnected, stop immediately to avoid buffering/CPU usage
        if (connection_aborted()) {
            break;
        }

        $currentTime = time();

        // Stream new donations (berhasil/menunggu) since last ID
        $stmt = $db->prepare("SELECT d.id,
                                     COALESCE(NULLIF(TRIM(d.nama_lengkap), ''), 'Donatur') AS nama,
                                     d.nominal_donasi AS amount,
                                     COALESCE(d.tanggal_verifikasi, d.tanggal_dibuat) AS waktu,
                                     d.status_donasi,
                                     pd.judul AS program
                              FROM donasi d
                              LEFT JOIN program_donasi pd ON pd.id = d.program_donasi_id
                              WHERE d.id > :lastId AND d.status_donasi IN ('berhasil','menunggu')
                              ORDER BY d.id ASC
                              LIMIT 100");
        $stmt->execute([':lastId' => $lastDonationId]);
        $newDonations = $stmt->fetchAll(PDO::FETCH_ASSOC);
        if (!empty($newDonations)) {
            foreach ($newDonations as $row) {
                $lastDonationId = max($lastDonationId, (int)$row['id']);
                $payload = [
                    'type' => 'donasi',
                    'message' => 'Donasi ' . ($row['status_donasi'] === 'berhasil' ? 'berhasil' : 'menunggu') . ' dari ' . ($row['nama'] ?: 'Donatur'),
                    'amount' => (int)$row['amount'],
                    'time' => date('H:i:s', strtotime($row['waktu'])),
                    'program' => $row['program'],
                    'icon' => '💰'
                ];
                sendSSE('activity_update', $payload, 'activity_donasi_' . $eventId++);
            }
            // Also push fresh stats immediately when new donations arrive
            $stats = getDashboardStatsFromDB();
            if ($stats) {
                sendSSE('stats_update', $stats, 'stats_' . $eventId++);
            }
            $lastStatsUpdate = $currentTime;
        }

        // Stream new programs since last ID, include progress (terkumpul/target)
        $stmtP = $db->prepare("SELECT pd.id,
                                      pd.judul,
                                      COALESCE(pd.tanggal_dibuat, NOW()) AS dibuat_pada,
                                      COALESCE(pd.target_nominal, 0) AS target,
                                      COALESCE(SUM(CASE WHEN d.status_donasi='berhasil' THEN d.nominal_donasi ELSE 0 END), 0) AS terkumpul
                               FROM program_donasi pd
                               LEFT JOIN donasi d ON d.program_donasi_id = pd.id
                               WHERE pd.id > :lastId
                               GROUP BY pd.id, pd.judul, pd.tanggal_dibuat, pd.target_nominal
                               ORDER BY pd.id ASC
                               LIMIT 3");
        $stmtP->execute([':lastId' => $lastProgramId]);
        $newPrograms = $stmtP->fetchAll(PDO::FETCH_ASSOC);
        if (!empty($newPrograms)) {
            foreach ($newPrograms as $pr) {
                $lastProgramId = max($lastProgramId, (int)$pr['id']);
                $target = (int)$pr['target'];
                $terkumpul = (int)$pr['terkumpul'];
                $progress = ($target > 0) ? min(100, (int)round(($terkumpul / $target) * 100)) : 0;
                $payload = [
                    'type' => 'program',
                    'message' => 'Program baru: ' . $pr['judul'],
                    'time' => date('H:i:s', strtotime($pr['dibuat_pada'])),
                    'terkumpul' => $terkumpul,
                    'progress' => $progress,
                    'icon' => '🆕'
                ];
                sendSSE('activity_update', $payload, 'activity_program_' . $eventId++);
            }
        }

        // Update chart data every 30 seconds (fallback aggregation)
        if ($currentTime - $lastChartUpdate >= 30) {
            $chartData = getChartDataFromDB();
            if ($chartData) {
                sendSSE('chart_update', $chartData, 'chart_' . $eventId++);
            }
            $lastChartUpdate = $currentTime;
        }

        // Send heartbeat every 5 seconds (throttled)
        if ($currentTime - $lastHeartbeat >= 5) {
            sendSSE('heartbeat', [
                'timestamp' => $currentTime,
                'status' => 'active'
            ], 'heartbeat_' . $eventId++);
            $lastHeartbeat = $currentTime;
        }

        // Short sleep to keep near real-time without high DB load
        usleep(500000); // 0.5s

        // Final disconnect check before next iteration
        if (connection_aborted()) {
            break;
        }
    }

} catch (Exception $e) {
    sendSSE('error', [
        'message' => 'SSE error: ' . $e->getMessage(),
        'code' => $e->getCode()
    ], 'error_' . time());
}
?>
