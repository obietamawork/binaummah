<?php
/**
 * Server-Sent Events for Donasi Admin
 * BMT Bina Ummah - Real-time donation updates
 */

// Set headers for SSE
header('Content-Type: text/event-stream');
header('Cache-Control: no-cache');
header('Connection: keep-alive');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Headers: Cache-Control');
// Anti-buffering headers for reverse proxies/servers
header('X-Accel-Buffering: no'); // Nginx
header('Content-Encoding: none');

// Prevent timeout
set_time_limit(0);
ini_set('max_execution_time', 0);

// Disable and flush any existing output buffers completely
while (ob_get_level() > 0) {
    @ob_end_flush();
}
// Send initial padding to kick-start SSE stream and bypass buffering
echo ": " . str_repeat(' ', 2048) . "\n\n";
flush();

require_once __DIR__ . '/../_env_bootstrap.php';
require_once __DIR__ . '/../../../application/config/Database.php';

// Function to send SSE event
function sendSSEEvent($eventType, $data) {
    echo "event: $eventType\n";
    echo "data: " . json_encode($data) . "\n\n";
    ob_flush();
    flush();
}

// Function to send heartbeat
function sendHeartbeat() {
    echo "event: heartbeat\n";
    echo "data: " . json_encode(['timestamp' => time()]) . "\n\n";
    ob_flush();
    flush();
}

try {
    $db = Database::getInstance()->getConnection();

    // Store last check time
    $lastCheckTime = date('Y-m-d H:i:s');

    // Send initial connection event
    sendSSEEvent('connection', [
        'status' => 'connected',
        'timestamp' => time(),
        'message' => 'SSE connection established for donation monitoring'
    ]);

    $heartbeatCounter = 0;

    while (true) {
        // Send heartbeat every 30 seconds
        if ($heartbeatCounter % 30 === 0) {
            sendHeartbeat();
        }

        // Check for new donations
        $stmt = $db->prepare("
            SELECT
                d.id,
                d.nomor_referensi,
                d.nama_lengkap,
                d.nominal_donasi,
                COALESCE(pd.judul, 'Program Tidak Dikenal') as program,
                d.status_donasi,
                d.tanggal_dibuat
            FROM donasi d
            LEFT JOIN program_donasi pd ON d.program_donasi_id = pd.id
            WHERE d.tanggal_dibuat > ?
            ORDER BY d.tanggal_dibuat DESC
        ");
        $stmt->execute([$lastCheckTime]);
        $newDonations = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Send new donation events
        foreach ($newDonations as $donation) {
            sendSSEEvent('donation_received', [
                'donation' => [
                    'id' => (int)$donation['id'],
                    'ref' => $donation['nomor_referensi'],
                    'nama' => $donation['nama_lengkap'],
                    'nominal' => (int)$donation['nominal_donasi'],
                    'program' => $donation['program'],
                    'status' => $donation['status_donasi'] === 'berhasil' ? 'verified' :
                              ($donation['status_donasi'] === 'menunggu' ? 'pending' : 'rejected'),
                    'created_at' => $donation['tanggal_dibuat']
                ],
                'timestamp' => time()
            ]);

            $lastCheckTime = $donation['tanggal_dibuat'];
        }

        // Check for status updates
        $stmt = $db->prepare("
            SELECT
                d.id,
                d.nomor_referensi,
                d.status_donasi,
                d.tanggal_verifikasi
            FROM donasi d
            WHERE d.tanggal_verifikasi > ?
            AND d.tanggal_verifikasi IS NOT NULL
            ORDER BY d.tanggal_verifikasi DESC
        ");
        $stmt->execute([$lastCheckTime]);
        $verifiedDonations = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Send verification events
        foreach ($verifiedDonations as $donation) {
            sendSSEEvent('donation_verified', [
                'donation' => [
                    'id' => (int)$donation['id'],
                    'ref' => $donation['nomor_referensi'],
                    'status' => $donation['status_donasi'] === 'berhasil' ? 'verified' : 'rejected',
                    'verified_at' => $donation['tanggal_verifikasi']
                ],
                'timestamp' => time()
            ]);
        }

        // Send stats update every 15 seconds
        if ($heartbeatCounter % 15 === 0) {
            // Get current stats (mengikuti aturan bisnis)
            // Total donasi hanya status 'berhasil'
            $stmt = $db->prepare("SELECT COALESCE(SUM(nominal_donasi), 0) FROM donasi WHERE status_donasi='berhasil'");
            $stmt->execute();
            $totalDonasi = (int)$stmt->fetchColumn();

            // Total donatur unik berdasarkan WA dinormalisasi, hanya dari donasi 'berhasil'
            $stmt = $db->prepare("SELECT COUNT(DISTINCT REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(nomor_whatsapp,'+',''),'-',''),' ',''),'(',''),')',''))
                                   FROM donasi WHERE status_donasi='berhasil' AND nomor_whatsapp IS NOT NULL AND TRIM(nomor_whatsapp)<>''");
            $stmt->execute();
            $totalDonatur = (int)$stmt->fetchColumn();

            // Total transaksi (semua status) dan transaksi berhasil
            $stmt = $db->prepare("SELECT COUNT(*) FROM donasi");
            $stmt->execute();
            $totalTransaksi = (int)$stmt->fetchColumn();

            $stmt = $db->prepare("SELECT COUNT(*) FROM donasi WHERE status_donasi='berhasil'");
            $stmt->execute();
            $totalTransaksiBerhasil = (int)$stmt->fetchColumn();

            // Rata-rata donasi dari transaksi berhasil saja
            $rataRataDonasi = $totalTransaksiBerhasil > 0 ? (int) floor($totalDonasi / $totalTransaksiBerhasil) : 0;

            // Pending verifikasi
            $stmt = $db->prepare("SELECT COUNT(*) FROM donasi WHERE status_donasi='menunggu'");
            $stmt->execute();
            $pendingCount = (int)$stmt->fetchColumn();

            // Total donatur baru (first successful donation = today) by verification time when available
            $sqlNewDonorsToday = "SELECT COUNT(*) FROM (
                    SELECT REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(nomor_whatsapp,'+',''),'-',''),' ',''),'(',''),')','') AS wa_norm,
                           MIN(COALESCE(tanggal_verifikasi, tanggal_dibuat)) AS first_success
                    FROM donasi
                    WHERE status_donasi='berhasil' AND nomor_whatsapp IS NOT NULL AND TRIM(nomor_whatsapp)<>''
                    GROUP BY wa_norm
                ) t WHERE DATE(first_success) = CURDATE()";
            $stmt = $db->prepare($sqlNewDonorsToday);
            $stmt->execute();
            $newDonors = (int)$stmt->fetchColumn();

            sendSSEEvent('donation_stats_update', [
                'stats' => [
                    'totalDonasi' => $totalDonasi,
                    'totalDonatur' => $totalDonatur,
                    'totalTransaksi' => $totalTransaksi,
                    'rataRataDonasi' => $rataRataDonasi,
                    'pendingCount' => $pendingCount,
                    'newDonors' => $newDonors
                ],
                'timestamp' => time()
            ]);
        }

        // Sleep for 1 second
        sleep(1);
        $heartbeatCounter++;

        // Reset heartbeat counter to prevent overflow
        if ($heartbeatCounter > 3600) {
            $heartbeatCounter = 0;
        }

        // Check if client is still connected
        if (connection_aborted()) {
            break;
        }
    }

} catch (Exception $e) {
    sendSSEEvent('error', [
        'message' => 'Server error: ' . $e->getMessage(),
        'timestamp' => time()
    ]);

    error_log('SSE Donasi Error: ' . $e->getMessage());
}
?>
