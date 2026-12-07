<?php
/**
 * Donasi SSE Handler - Server-Sent Events for Real-time Donation Updates
 * Provides real-time updates for donation transactions and statistics
 *
 * @author BMT Bina Ummah Dev Team
 * @version 1.0.0
 * @since 2025
 */

// Set headers for SSE
header('Content-Type: text/event-stream');
header('Cache-Control: no-cache');
header('Connection: keep-alive');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Headers: Content-Type');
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

// Include necessary files
require_once __DIR__ . '/../../../application/core/Controller.php';
require_once __DIR__ . '/../../../application/core/Model.php';

/**
 * Donation SSE Manager Class
 */
class DonasiSSEManager {
    private $lastCheck = 0;
    private $checkInterval = 5; // seconds
    private $connectionTimeout = 300; // 5 minutes
    private $startTime;

    public function __construct() {
        $this->startTime = time();
        $this->lastCheck = time();
    }

    /**
     * Start SSE stream
     */
    public function start() {
        // Send initial connection event
        $this->sendEvent('connected', [
            'message' => 'Donasi SSE connected',
            'timestamp' => date('c')
        ]);

        // Main SSE loop
        while (true) {
            // Check connection timeout
            if ((time() - $this->startTime) > $this->connectionTimeout) {
                $this->sendEvent('timeout', ['message' => 'Connection timeout']);
                break;
            }

            // Check if client is still connected
            if (connection_aborted()) {
                break;
            }

            // Check for updates
            $this->checkForUpdates();

            // Sleep before next check
            sleep($this->checkInterval);
        }
    }

    /**
     * Check for donation updates
     */
    private function checkForUpdates() {
        try {
            // Check for new donations
            $newDonations = $this->getNewDonations();
            if (!empty($newDonations)) {
                foreach ($newDonations as $donation) {
                    $this->sendEvent('data_update', [
                        'type' => 'new_donation',
                        'donation' => $donation
                    ]);
                }
            }

            // Check for updated donations
            $updatedDonations = $this->getUpdatedDonations();
            if (!empty($updatedDonations)) {
                foreach ($updatedDonations as $donation) {
                    $this->sendEvent('data_update', [
                        'type' => 'donation_updated',
                        'donation' => $donation
                    ]);
                }
            }

            // Send statistics update every minute
            if ((time() - $this->lastCheck) >= 60) {
                $stats = $this->getDonationStatistics();
                $this->sendEvent('stats_update', $stats);
                $this->lastCheck = time();
            }

        } catch (Exception $e) {
            error_log("Donasi SSE Error: " . $e->getMessage());
            $this->sendEvent('error', [
                'message' => 'Failed to check for updates',
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Get new donations since last check
     */
    private function getNewDonations() {
        // Mock data - replace with actual database query
        return [
            [
                'id' => 'DON-' . time(),
                'no_referensi' => 'REF-' . date('Ymd') . '-' . rand(1000, 9999),
                'donatur_name' => 'Ahmad Setiawan',
                'donatur_email' => 'ahmad@example.com',
                'amount' => 500000,
                'payment_method' => 'Transfer Bank',
                'program_title' => 'Bantuan Pendidikan Anak Yatim',
                'status' => 'Berhasil',
                'created_at' => date('c')
            ]
        ];
    }

    /**
     * Get updated donations since last check
     */
    private function getUpdatedDonations() {
        // Mock data - replace with actual database query
        return [];
    }

    /**
     * Get current donation statistics
     */
    private function getDonationStatistics() {
        // Mock data - replace with actual database query
        return [
            'total_amount' => 125500000,
            'total_donors' => 1251,
            'average_amount' => 100400,
            'max_amount' => 2500000,
            'today_count' => 45,
            'today_amount' => 4750000
        ];
    }

    /**
     * Send SSE event
     */
    private function sendEvent($event, $data) {
        echo "event: $event\n";
        echo "data: " . json_encode($data) . "\n\n";

        // Flush output immediately
        if (ob_get_level()) {
            ob_flush();
        }
        flush();
    }
}

// Start the SSE manager
try {
    $sseManager = new DonasiSSEManager();
    $sseManager->start();
} catch (Exception $e) {
    error_log("Fatal SSE Error: " . $e->getMessage());
    echo "event: error\n";
    echo "data: " . json_encode(['message' => 'SSE connection failed']) . "\n\n";
    flush();
}
?>
