<?php
// Enforce PHP timezone for this endpoint
date_default_timezone_set('Asia/Jakarta');
/**
 * Global SSE Endpoint for Toast Notifications
 * Streams real-time notifications across all admin pages
 * URL: /api/sse/global.php
 */

// Disable time limit for long-running SSE
set_time_limit(0);

// SSE Headers
header('Content-Type: text/event-stream');
header('Cache-Control: no-cache');
header('Connection: keep-alive');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Headers: Cache-Control');
// Anti-buffering headers for reverse proxies/servers
header('X-Accel-Buffering: no'); // Nginx
header('Content-Encoding: none');

// Disable and flush any existing output buffers completely
while (ob_get_level() > 0) {
    @ob_end_flush();
}
// Send initial padding to kick-start SSE stream and bypass buffering
echo ": " . str_repeat(' ', 2048) . "\n\n";
flush();

// Include database connection
require_once __DIR__ . '/../_env_bootstrap.php';
require_once __DIR__ . '/../../../application/config/Database.php';
require_once __DIR__ . '/../../../application/helpers/UrlHelper.php';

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

/**
 * Generate donation notification
 */
// Fetch new donation rows since last ID
function fetchNewDonations(PDO $db, $sinceId) {
    $sql = "SELECT d.id,
                   COALESCE(NULLIF(TRIM(d.nama_lengkap), ''), 'Donatur') AS nama,
                   d.nominal_donasi,
                   d.status_donasi,
                   d.tanggal_dibuat,
                   pd.judul AS program
            FROM donasi d
            LEFT JOIN program_donasi pd ON pd.id = d.program_donasi_id
            WHERE d.status_donasi IN ('berhasil','menunggu')
              AND d.id > :sinceId
            ORDER BY d.id ASC
            LIMIT 100";
    $stmt = $db->prepare($sql);
    $stmt->execute([':sinceId' => (int)$sinceId]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Generate system notification
 */
function generateSystemNotification() {
    $notifications = [
        [
            'type' => 'system',
            'level' => 'info',
            'title' => '📊 Laporan Siap',
            'message' => 'Laporan donasi bulanan telah selesai diproses dan siap diunduh.',
            'action' => [
                'text' => 'Unduh Laporan',
                'url' => base_url('set/laporan')
            ]
        ],
        [
            'type' => 'system',
            'level' => 'warning',
            'title' => '⚠️ Maintenance Terjadwal',
            'message' => 'Sistem akan menjalani maintenance pada pukul 02:00 WIB selama 30 menit.',
            'persistent' => true
        ],
        [
            'type' => 'system',
            'level' => 'success',
            'title' => '✅ Verifikasi Selesai',
            'message' => '5 donasi baru telah berhasil diverifikasi dan dana telah disalurkan.',
        ],
        [
            'type' => 'system',
            'level' => 'info',
            'title' => '🎯 Target Tercapai',
            'message' => 'Program "Bantuan Pendidikan" telah mencapai 100% dari target donasi!',
            'celebration' => true
        ]
    ];

    $notification = $notifications[array_rand($notifications)];
    $notification['timestamp'] = time();
    $notification['duration'] = $notification['duration'] ?? 6000;

    return $notification;
}

/**
 * Generate program update notification
 */
function generateProgramNotification() {
    $programs = [
        ['name' => 'Bantuan Pendidikan', 'progress' => rand(70, 95)],
        ['name' => 'Bantuan Kesehatan', 'progress' => rand(60, 85)],
        ['name' => 'Bantuan Pangan', 'progress' => rand(80, 98)],
        ['name' => 'Infrastruktur Masjid', 'progress' => rand(45, 75)]
    ];

    $program = $programs[array_rand($programs)];

    return [
        'type' => 'program',
        'level' => 'info',
        'title' => '📈 Update Program',
        'message' => "Program <strong>{$program['name']}</strong> mencapai <strong>{$program['progress']}%</strong> dari target donasi.",
        'program' => $program['name'],
        'progress' => $program['progress'],
        'timestamp' => time(),
        'duration' => 5000
    ];
}

/**
 * Generate QRIS notification
 */
function generateQRISNotification() {
    $statuses = ['success', 'pending', 'failed'];
    $status = $statuses[array_rand($statuses)];
    $amount = rand(25000, 500000);

    $messages = [
        'success' => [
            'level' => 'success',
            'title' => '📱 QRIS Berhasil',
            'message' => "Pembayaran QRIS sebesar <strong>Rp " . number_format($amount, 0, ',', '.') . "</strong> berhasil diproses."
        ],
        'pending' => [
            'level' => 'warning',
            'title' => '⏳ QRIS Pending',
            'message' => "Pembayaran QRIS sebesar <strong>Rp " . number_format($amount, 0, ',', '.') . "</strong> sedang diproses."
        ],
        'failed' => [
            'level' => 'error',
            'title' => '❌ QRIS Gagal',
            'message' => "Pembayaran QRIS sebesar <strong>Rp " . number_format($amount, 0, ',', '.') . "</strong> gagal diproses."
        ]
    ];

    $notification = $messages[$status];
    $notification['type'] = 'qris';
    $notification['status'] = $status;
    $notification['amount'] = $amount;
    $notification['timestamp'] = time();
    $notification['duration'] = 6000;

    return $notification;
}

/**
 * Generate user activity notification
 */
function generateUserNotification() {
    $activities = [
        [
            'level' => 'info',
            'title' => '👤 Pengguna Baru',
            'message' => 'Pengguna baru <strong>Andi Setiawan</strong> telah mendaftar sebagai donatur.',
            'user' => 'Andi Setiawan',
            'activity' => 'register'
        ],
        [
            'level' => 'success',
            'title' => '🔐 Login Admin',
            'message' => 'Administrator <strong>Super Admin</strong> telah login ke sistem.',
            'user' => 'Super Admin',
            'activity' => 'login'
        ],
        [
            'level' => 'warning',
            'title' => '🚪 Session Expired',
            'message' => 'Sesi pengguna <strong>Ahmad Rizki</strong> telah berakhir karena tidak aktif.',
            'user' => 'Ahmad Rizki',
            'activity' => 'logout'
        ]
    ];

    $notification = $activities[array_rand($activities)];
    $notification['type'] = 'user';
    $notification['timestamp'] = time();
    $notification['duration'] = 4000;

    return $notification;
}

// Main SSE loop
try {
    // DB connection
    $db = Database::getInstance()->getConnection();

    // Send initial connection event
    sendSSE('connected', [
        'message' => 'Global SSE connected',
        'server_time' => date('Y-m-d H:i:s'),
        'timezone' => 'Asia/Jakarta'
    ], 'global_conn_' . time());

    $eventId = 1;
    // Initialize last seen donation id to current max to avoid flooding old rows
    $lastId = (int)$db->query("SELECT COALESCE(MAX(id),0) FROM donasi")->fetchColumn();
    // Remember startup id to distinguish pre-connection rows vs new rows
    $startupLastId = $lastId;
    // Track donation IDs that have already been emitted as success to avoid duplicate toasts
    $emittedSuccessIds = [];
    // Track last verification checkpoint using timestamp and id to handle same-second events
    // Start watching from now to emit only post-connection verifications
    $lastSuccessCheckTs = (int)$db->query("SELECT UNIX_TIMESTAMP(NOW())")->fetchColumn();
    $lastSuccessCheckId = 0;

    while (true) {
        $currentTime = time();

        // Stream new donations in real-time (status: berhasil|menunggu)
        $newRows = fetchNewDonations($db, $lastId);
        if (!empty($newRows)) {
            foreach ($newRows as $row) {
                $lastId = max($lastId, (int)$row['id']);
                $status = $row['status_donasi'];
                $level = $status === 'berhasil' ? 'success' : 'warning';
                $title = $status === 'berhasil' ? '💰 Donasi Berhasil' : '⏳ Donasi Menunggu Verifikasi';
                $message = $row['program']
                    ? 'Donasi dari <strong>' . htmlspecialchars($row['nama']) . '</strong> sebesar <strong>Rp ' . number_format((int)$row['nominal_donasi'], 0, ',', '.') . '</strong> untuk program <em>' . htmlspecialchars($row['program']) . '</em>'
                    : 'Donasi dari <strong>' . htmlspecialchars($row['nama']) . '</strong> sebesar <strong>Rp ' . number_format((int)$row['nominal_donasi'], 0, ',', '.') . '</strong>';

                $payload = [
                    'type' => 'donation',
                    'status' => $status,
                    'level' => $level,
                    'title' => $title,
                    'message' => $message,
                    'donor' => $row['nama'],
                    'amount' => (int)$row['nominal_donasi'],
                    'program' => $row['program'],
                    'timestamp' => strtotime($row['tanggal_dibuat']),
                    'duration' => 8000,
                    'sound' => true,
                    'persistent' => false
                ];
                sendSSE('toast_notification', $payload, 'donation_' . $eventId++);
                // Mark success emission to suppress later duplicates from update stream
                if ($status === 'berhasil') {
                    $emittedSuccessIds[(int)$row['id']] = true;
                    // Keep memory bounded
                    if (count($emittedSuccessIds) > 1000) {
                        array_shift($emittedSuccessIds);
                    }
                }
            }
        }

        // Stream updates: donations transitioned to 'berhasil' after initial insert
        // Use (ts > lastTs) OR (ts = lastTs AND id > lastId) to avoid missing same-second updates
        $sqlUpdated = "SELECT d.id,
                              COALESCE(NULLIF(TRIM(d.nama_lengkap), ''), 'Donatur') AS nama,
                              d.nominal_donasi,
                              d.status_donasi,
                              d.tanggal_dibuat,
                              d.tanggal_verifikasi,
                              pd.judul AS program,
                              UNIX_TIMESTAMP(d.tanggal_verifikasi) AS ts_upd
                       FROM donasi d
                       LEFT JOIN program_donasi pd ON pd.id = d.program_donasi_id
                       WHERE d.status_donasi = 'berhasil'
                         AND d.tanggal_verifikasi IS NOT NULL
                         AND (
                              d.id <= :startup_id
                              OR UNIX_TIMESTAMP(d.tanggal_verifikasi) > UNIX_TIMESTAMP(d.tanggal_dibuat)
                         )
                         AND (
                              UNIX_TIMESTAMP(d.tanggal_verifikasi) > :since_ts1
                              OR (
                                  UNIX_TIMESTAMP(d.tanggal_verifikasi) = :since_ts2
                                  AND d.id > :since_id
                              )
                         )
                         ORDER BY d.tanggal_verifikasi ASC, d.id ASC
                         LIMIT 100";
        $stmtUpd = $db->prepare($sqlUpdated);
        $stmtUpd->execute([
            ':since_ts1' => (int)$lastSuccessCheckTs,
            ':since_ts2' => (int)$lastSuccessCheckTs,
            ':since_id'  => (int)$lastSuccessCheckId,
            ':startup_id' => (int)$startupLastId
        ]);
        $updatedRows = $stmtUpd->fetchAll(PDO::FETCH_ASSOC);
        if (!empty($updatedRows)) {
            $maxSeenTs = $lastSuccessCheckTs;
            $maxSeenId = $lastSuccessCheckId;
            // Debug information to help verify detection works (non-intrusive)
            sendSSE('debug', [
                'event' => 'verification_updates_detected',
                'count' => count($updatedRows),
                'first_id' => (int)$updatedRows[0]['id'],
                'last_id' => (int)end($updatedRows)['id'],
                'since_ts' => $lastSuccessCheckTs,
                'since_id' => $lastSuccessCheckId
            ], 'debug_' . $eventId++);
            foreach ($updatedRows as $row) {
                $ts = (int)$row['ts_upd'];
                $id = (int)$row['id'];
                if ($ts > $maxSeenTs || ($ts === $maxSeenTs && $id > $maxSeenId)) {
                    $maxSeenTs = $ts;
                    $maxSeenId = $id;
                }
                // Skip if this donation success was already emitted from new stream
                if (isset($emittedSuccessIds[$id])) {
                    continue;
                }
                // Emit success toast for transition/late-success cases
                $message = $row['program']
                    ? 'Donasi dari <strong>' . htmlspecialchars($row['nama']) . '</strong> sebesar <strong>Rp ' . number_format((int)$row['nominal_donasi'], 0, ',', '.') . '</strong> untuk program <em>' . htmlspecialchars($row['program']) . '</em>'
                    : 'Donasi dari <strong>' . htmlspecialchars($row['nama']) . '</strong> sebesar <strong>Rp ' . number_format((int)$row['nominal_donasi'], 0, ',', '.') . '</strong>';

                $payload = [
                    'type' => 'donation',
                    'status' => 'berhasil',
                    'level' => 'success',
                    'title' => '💰 Donasi Berhasil',
                    'message' => $message,
                    'donor' => $row['nama'],
                    'amount' => (int)$row['nominal_donasi'],
                    'program' => $row['program'],
                    'timestamp' => strtotime($row['tanggal_verifikasi'] ?: $row['tanggal_dibuat']),
                    'duration' => 8000,
                    'sound' => true,
                    'persistent' => false
                ];
                sendSSE('toast_notification', $payload, 'donation_success_' . $eventId++);
                $emittedSuccessIds[$id] = true;
                if (count($emittedSuccessIds) > 1000) {
                    array_shift($emittedSuccessIds);
                }
            }
            // Advance checkpoint to newest seen (timestamp, id)
            $lastSuccessCheckTs = $maxSeenTs;
            $lastSuccessCheckId = $maxSeenId;
        }

        // Send heartbeat every 30 seconds
        if ($currentTime % 30 === 0) {
            sendSSE('heartbeat', [
                'timestamp' => $currentTime,
                'status' => 'active',
                'uptime' => $currentTime - ($currentTime % 86400) // Seconds since midnight
            ], 'global_heartbeat_' . $eventId++);
        }

        // Sleep briefly to reduce DB load while keeping near real-time
        usleep(500000); // 0.5 second

        // Check if client disconnected
        if (connection_aborted()) {
            break;
        }
    }

} catch (Exception $e) {
    sendSSE('error', [
        'message' => 'Global SSE error: ' . $e->getMessage(),
        'code' => $e->getCode(),
        'timestamp' => time()
    ], 'global_error_' . time());
}
?>
