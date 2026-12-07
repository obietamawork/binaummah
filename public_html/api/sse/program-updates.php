<?php
/**
 * SSE Endpoint untuk Real-time Program Updates
 * BMT Bina Ummah - Program Real-time Streaming
 */

// Set SSE headers
header('Content-Type: text/event-stream');
header('Cache-Control: no-cache');
header('Connection: keep-alive');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Headers: Cache-Control');
// Anti-buffering headers for reverse proxies/servers
header('X-Accel-Buffering: no'); // Nginx
header('Content-Encoding: none');

// Prevent timeout
ignore_user_abort(false);
set_time_limit(0);

// Disable and flush any existing output buffers completely
while (ob_get_level() > 0) {
    @ob_end_flush();
}
// Send initial padding to kick-start SSE stream and bypass buffering
echo ": " . str_repeat(' ', 2048) . "\n\n";
flush();

/**
 * Send SSE data
 */
function sendSSEData($data) {
    echo "data: " . json_encode($data) . "\n\n";

    if (ob_get_level()) {
        ob_end_flush();
    }
    flush();
}

/**
 * Generate program donation update
 */
function generateProgramUpdate() {
    $programs = [
        [
            'id' => 1,
            'judul' => 'Bantuan Pendidikan Anak Yatim',
            'target_donasi' => 100000000,
            'kategori' => 'Pendidikan'
        ],
        [
            'id' => 2,
            'judul' => 'Bantuan Kesehatan Masyarakat',
            'target_donasi' => 50000000,
            'kategori' => 'Kesehatan'
        ],
        [
            'id' => 3,
            'judul' => 'Bantuan Korban Bencana',
            'target_donasi' => 200000000,
            'kategori' => 'Bencana'
        ],
        [
            'id' => 4,
            'judul' => 'Operasional Masjid Al-Ikhlas',
            'target_donasi' => 80000000,
            'kategori' => 'Masjid'
        ],
        [
            'id' => 5,
            'judul' => 'Program Pemberdayaan Ekonomi',
            'target_donasi' => 150000000,
            'kategori' => 'Ekonomi'
        ]
    ];

    $program = $programs[array_rand($programs)];
    $donationAmount = rand(50000, 1000000);
    $newTotal = rand($program['target_donasi'] * 0.3, $program['target_donasi'] * 0.9);
    $progress = round(($newTotal / $program['target_donasi']) * 100, 1);

    return [
        'type' => 'program_donation',
        'program_id' => $program['id'],
        'program_judul' => $program['judul'],
        'program_kategori' => $program['kategori'],
        'donation_amount' => $donationAmount,
        'new_total' => $newTotal,
        'target_donasi' => $program['target_donasi'],
        'progress_percentage' => $progress,
        'donor_name' => 'Donatur ' . rand(100, 999),
        'timestamp' => date('Y-m-d H:i:s'),
        'donation_id' => 'DON-' . date('Ymd') . '-' . rand(1000, 9999)
    ];
}

/**
 * Generate program statistics update
 */
function generateProgramStats() {
    static $lastTotalPrograms = 8;
    static $lastTotalFunds = 89500000;
    static $lastBeneficiaries = 2150;
    static $lastActivePrograms = 6;

    // Simulate gradual changes
    $lastTotalFunds += rand(100000, 500000);
    $lastBeneficiaries += rand(5, 25);
    $lastActivePrograms = max(4, min($lastTotalPrograms, $lastActivePrograms + rand(-1, 1)));

    $avgProgress = rand(70, 85);

    return [
        'type' => 'program_stats_update',
        'stats' => [
            'total_programs' => $lastTotalPrograms,
            'total_funds' => $lastTotalFunds,
            'total_beneficiaries' => $lastBeneficiaries,
            'active_programs' => $lastActivePrograms,
            'completed_programs' => $lastTotalPrograms - $lastActivePrograms,
            'avg_progress' => $avgProgress,
            'monthly_donations' => rand(5000000, 15000000),
            'top_category' => ['Pendidikan', 'Kesehatan', 'Sosial'][array_rand(['Pendidikan', 'Kesehatan', 'Sosial'])],
            'donor_retention' => rand(75, 90) . '%'
        ],
        'timestamp' => date('Y-m-d H:i:s')
    ];
}

/**
 * Generate program milestone notification
 */
function generateProgramNotification() {
    $programs = [
        'Bantuan Pendidikan Anak Yatim',
        'Bantuan Kesehatan Masyarakat',
        'Bantuan Korban Bencana',
        'Operasional Masjid Al-Ikhlas',
        'Program Pemberdayaan Ekonomi'
    ];

    $notifications = [
        [
            'type' => 'program_notification',
            'level' => 'success',
            'title' => '🎯 Target Tercapai',
            'message' => 'Program "' . $programs[array_rand($programs)] . '" mencapai ' . rand(75, 100) . '% dari target donasi',
            'action' => 'milestone_reached'
        ],
        [
            'type' => 'program_notification',
            'level' => 'info',
            'title' => '💝 Donasi Baru',
            'message' => 'Donasi sebesar Rp ' . number_format(rand(100000, 1000000), 0, ',', '.') . ' diterima untuk program ' . $programs[array_rand($programs)],
            'action' => 'new_donation'
        ],
        [
            'type' => 'program_notification',
            'level' => 'warning',
            'title' => '⚠️ Program Mendekati Deadline',
            'message' => 'Program "' . $programs[array_rand($programs)] . '" akan berakhir dalam ' . rand(7, 30) . ' hari',
            'action' => 'deadline_warning'
        ],
        [
            'type' => 'program_notification',
            'level' => 'success',
            'title' => '✅ Program Selesai',
            'message' => 'Program "' . $programs[array_rand($programs)] . '" telah mencapai target dan selesai dilaksanakan',
            'action' => 'program_completed'
        ],
        [
            'type' => 'program_notification',
            'level' => 'info',
            'title' => '📈 Update Progress',
            'message' => rand(50, 100) . ' penerima manfaat telah terbantu melalui program aktif bulan ini',
            'action' => 'beneficiary_update'
        ]
    ];

    $notification = $notifications[array_rand($notifications)];
    $notification['timestamp'] = time();
    $notification['duration'] = rand(4000, 10000);

    return $notification;
}

/**
 * Generate program status change
 */
function generateProgramStatusChange() {
    $programs = [
        'Bantuan Pendidikan Anak Yatim',
        'Bantuan Kesehatan Masyarakat',
        'Program Pemberdayaan Ekonomi'
    ];

    $statusChanges = ['aktif', 'nonaktif', 'selesai'];
    $program = $programs[array_rand($programs)];
    $newStatus = $statusChanges[array_rand($statusChanges)];

    return [
        'type' => 'program_status_change',
        'program_id' => rand(1, 8),
        'program_judul' => $program,
        'old_status' => 'aktif',
        'new_status' => $newStatus,
        'reason' => $newStatus === 'selesai' ? 'Target tercapai' : 'Update admin',
        'timestamp' => date('Y-m-d H:i:s'),
        'updated_by' => 'Admin'
    ];
}

try {
    // Send initial connection confirmation
    sendSSEData([
        'type' => 'connection_established',
        'endpoint' => 'program-updates',
        'timestamp' => date('Y-m-d H:i:s'),
        'message' => 'Program real-time updates connected'
    ]);

    $lastDonationTime = time();
    $lastStatsTime = time();
    $lastNotificationTime = time();
    $lastStatusTime = time();

    // Main SSE loop
    while (true) {
        $currentTime = time();

        // Send new program donation every 10-20 seconds
        if ($currentTime - $lastDonationTime >= rand(10, 20)) {
            sendSSEData(generateProgramUpdate());
            $lastDonationTime = $currentTime;
        }

        // Send stats update every 25-35 seconds
        if ($currentTime - $lastStatsTime >= rand(25, 35)) {
            sendSSEData(generateProgramStats());
            $lastStatsTime = $currentTime;
        }

        // Send notification every 30-50 seconds
        if ($currentTime - $lastNotificationTime >= rand(30, 50)) {
            sendSSEData(generateProgramNotification());
            $lastNotificationTime = $currentTime;
        }

        // Send status change every 60-90 seconds
        if ($currentTime - $lastStatusTime >= rand(60, 90)) {
            sendSSEData(generateProgramStatusChange());
            $lastStatusTime = $currentTime;
        }

        // Send heartbeat every 15 seconds
        if ($currentTime % 15 === 0) {
            sendSSEData([
                'type' => 'heartbeat',
                'timestamp' => date('Y-m-d H:i:s'),
                'active_programs' => rand(6, 8),
                'active_connections' => rand(3, 15)
            ]);
        }

        // Check connection
        if (connection_aborted()) {
            break;
        }

        sleep(1);
    }

} catch (Exception $e) {
    sendSSEData([
        'type' => 'error',
        'message' => $e->getMessage(),
        'timestamp' => date('Y-m-d H:i:s')
    ]);
}
?>
