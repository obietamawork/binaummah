<?php
/**
 * 🔄 ADMIN PROGRAM DONASI SSE - BMT BINA UMMAH
 *
 * Server-Sent Events untuk real-time admin program donasi
 * Mengirim updates statistics, program list, donation updates
 *
 * @author BMT Development Team
 * @version 1.0.0
 * @since 2025-08-08
 */

header('Content-Type: text/event-stream');
header('Cache-Control: no-cache');
header('Connection: keep-alive');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Headers: Cache-Control');
// Anti-buffering headers for reverse proxies/servers
header('X-Accel-Buffering: no'); // Nginx
header('Content-Encoding: none');

require_once __DIR__ . '/../_env_bootstrap.php';
require_once __DIR__ . '/../../../application/config/Database.php';
require_once __DIR__ . '/../../../application/modules/BMT-bu-4dM1N_x2025/models/ProgramDonasiModel.php';

// Prevent script timeout
set_time_limit(0);
ini_set('max_execution_time', 0);

// Disable and flush any existing output buffers completely
while (ob_get_level() > 0) {
    @ob_end_flush();
}
// Send initial padding to kick-start SSE stream and bypass buffering
echo ": " . str_repeat(' ', 2048) . "\n\n";
flush();

try {
    $model = new ProgramDonasiModel();
    $lastUpdateId = 0;
    $eventId = 0;

    // Send initial connection event
    sendSSEData('connected', [
        'message' => 'Admin Program SSE Connected',
        'server_time' => date('Y-m-d H:i:s'),
        'timezone' => date_default_timezone_get()
    ]);

    // Main SSE loop
    while (true) {
        $eventId++;

        try {
            // Get current statistics
            $statsResult = $model->getStatistics();
            if ($statsResult['success']) {
                sendSSEData('stats_update', [
                    'stats' => $statsResult['data'],
                    'last_update' => date('Y-m-d H:i:s')
                ]);
            }

            // Get recent program activities (last 5 minutes)
            $recentActivities = getRecentActivities($model);
            if (!empty($recentActivities)) {
                sendSSEData('activity_update', [
                    'activities' => $recentActivities,
                    'count' => count($recentActivities)
                ]);
            }

            // Get program list updates (if needed)
            if ($eventId % 3 === 0) { // Every 3rd iteration
                $programsResult = $model->getAllPrograms([], 1, 10);
                if ($programsResult['success']) {
                    sendSSEData('programs_update', [
                        'programs' => $programsResult['data'],
                        'pagination' => $programsResult['pagination']
                    ]);
                }
            }

            // Send heartbeat every 10 iterations
            if ($eventId % 10 === 0) {
                sendSSEData('heartbeat', [
                    'timestamp' => time(),
                    'event_count' => $eventId,
                    'memory_usage' => memory_get_usage(true),
                    'uptime_seconds' => $eventId * 3 // Approximate uptime
                ]);
            }

            // Check for new donations
            $newDonations = getNewDonations($lastUpdateId);
            if (!empty($newDonations)) {
                sendSSEData('donation_update', [
                    'donations' => $newDonations,
                    'count' => count($newDonations)
                ]);

                // Update last ID
                if (!empty($newDonations)) {
                    $lastUpdateId = max(array_column($newDonations, 'id'));
                }
            }

        } catch (Exception $e) {
            sendSSEData('error', [
                'message' => 'Error getting updates: ' . $e->getMessage(),
                'timestamp' => date('Y-m-d H:i:s')
            ]);
        }

        // Flush output
        if (connection_aborted()) {
            break;
        }

        // Wait 3 seconds before next update
        sleep(3);
    }

} catch (Exception $e) {
    sendSSEData('error', [
        'message' => 'SSE Connection Error: ' . $e->getMessage(),
        'timestamp' => date('Y-m-d H:i:s')
    ]);
}

/**
 * Send SSE data with proper formatting
 */
function sendSSEData($event, $data) {
    echo "event: {$event}\n";
    echo "data: " . json_encode($data, JSON_UNESCAPED_UNICODE) . "\n\n";

    if (ob_get_level()) {
        ob_flush();
    }
    flush();
}

/**
 * Get recent activities for admin dashboard
 */
function getRecentActivities($model) {
    try {
        // Get recent donations with program info
        $db = Database::getInstance()->getConnection();

        $sql = "SELECT
                    q.id,
                    q.nominal AS amount,
                    q.id_transaksi AS payment_method,
                    q.tanggal_dibuat AS created_at,
                    q.status,
                    p.judul as program_title,
                    p.id as program_id
                FROM qris_log q
                JOIN program_donasi p ON q.program_donasi_id = p.id
                WHERE q.tanggal_dibuat >= DATE_SUB(NOW(), INTERVAL 5 MINUTE)
                ORDER BY q.tanggal_dibuat DESC
                LIMIT 10";

        $stmt = $db->prepare($sql);
        $stmt->execute();
        $activities = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Format activities
        foreach ($activities as &$activity) {
            $activity['formatted_amount'] = 'Rp ' . number_format($activity['amount'], 0, ',', '.');
            $activity['time_ago'] = timeAgo($activity['created_at']);
            $activity['type'] = 'donation';
        }

        return $activities;

    } catch (Exception $e) {
        error_log("getRecentActivities Error: " . $e->getMessage());
        return [];
    }
}

/**
 * Get new donations since last check
 */
function getNewDonations($lastId) {
    try {
        $db = Database::getInstance()->getConnection();

        $sql = "SELECT
                    q.id,
                    q.nominal AS amount,
                    q.id_transaksi AS payment_method,
                    q.tanggal_dibuat AS created_at,
                    q.status,
                    p.judul as program_title,
                    p.id as program_id
                FROM qris_log q
                JOIN program_donasi p ON q.program_donasi_id = p.id
                WHERE q.id > ? AND q.status = 'berhasil'
                ORDER BY q.tanggal_dibuat DESC
                LIMIT 5";

        $stmt = $db->prepare($sql);
        $stmt->execute([$lastId]);
        $donations = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Format donations
        foreach ($donations as &$donation) {
            $donation['formatted_amount'] = 'Rp ' . number_format($donation['amount'], 0, ',', '.');
            $donation['time_ago'] = timeAgo($donation['created_at']);
        }

        return $donations;

    } catch (Exception $e) {
        error_log("getNewDonations Error: " . $e->getMessage());
        return [];
    }
}

/**
 * Calculate time ago helper
 */
function timeAgo($datetime) {
    $time = time() - strtotime($datetime);

    if ($time < 60) {
        return $time . ' detik yang lalu';
    } elseif ($time < 3600) {
        return floor($time / 60) . ' menit yang lalu';
    } elseif ($time < 86400) {
        return floor($time / 3600) . ' jam yang lalu';
    } else {
        return floor($time / 86400) . ' hari yang lalu';
    }
}

/**
 * Get system health info
 */
function getSystemHealth() {
    return [
        'memory_usage' => memory_get_usage(true),
        'memory_peak' => memory_get_peak_usage(true),
        'load_average' => sys_getloadavg(),
        'disk_free' => disk_free_space('.'),
        'disk_total' => disk_total_space('.'),
        'timestamp' => time()
    ];
}
?>
