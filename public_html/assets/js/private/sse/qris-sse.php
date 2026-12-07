<?php
/**
 * QRIS SSE Endpoint - Server-Sent Events for real-time QRIS transaction data
 * Provides live updates for QRIS transaction logs and statistics
 */

// Set headers for SSE
header('Content-Type: text/event-stream');
header('Cache-Control: no-cache');
header('Connection: keep-alive');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Headers: Cache-Control');

// Disable output buffering for real-time streaming
if (ob_get_level()) ob_end_clean();

// SSE Helper function
function send_sse_event($event_type, $data, $id = null) {
    if ($id !== null) {
        echo "id: $id\n";
    }
    echo "event: $event_type\n";
    echo "data: " . json_encode($data) . "\n\n";
    flush();
}

// Mock QRIS transaction generator for demo
function generate_mock_qris_transaction() {
    $transaction_types = ['donation', 'payment', 'transfer'];
    $statuses = ['pending', 'success', 'failed'];
    $merchants = ['Bina Ummah', 'Masjid Al-Ikhlas', 'Yayasan Pendidikan'];

    return [
        'id' => 'TXN' . time() . rand(100, 999),
        'merchant' => $merchants[array_rand($merchants)],
        'amount' => rand(10000, 500000),
        'type' => $transaction_types[array_rand($transaction_types)],
        'status' => $statuses[array_rand($statuses)],
        'timestamp' => date('Y-m-d H:i:s'),
        'qr_code' => 'QR' . strtoupper(bin2hex(random_bytes(8))),
        'customer_name' => 'Customer ' . rand(1, 100),
        'reference' => 'REF' . time(),
        'fee' => rand(500, 2500),
        'description' => 'QRIS Payment Transaction'
    ];
}

// Generate mock statistics
function generate_mock_stats() {
    return [
        'total_transactions' => rand(1500, 2500),
        'total_amount' => rand(50000000, 100000000),
        'successful_transactions' => rand(1200, 2000),
        'failed_transactions' => rand(50, 200),
        'today_transactions' => rand(50, 150),
        'pending_transactions' => rand(5, 25),
        'hourly_volume' => rand(10, 50),
        'success_rate' => rand(85, 98) . '%',
        'avg_transaction_amount' => rand(25000, 75000)
    ];
}

// Main SSE loop
try {
    $start_time = time();
    $last_transaction_time = 0;
    $last_stats_time = 0;
    $event_counter = 0;

    // Send initial connection confirmation
    send_sse_event('qris_connected', [
        'message' => 'Connected to QRIS SSE stream',
        'timestamp' => date('Y-m-d H:i:s'),
        'server_time' => time()
    ], ++$event_counter);

    // Send initial statistics
    send_sse_event('qris_stats_update', generate_mock_stats(), ++$event_counter);
    $last_stats_time = time();

    while (true) {
        $current_time = time();

        // Check if client disconnected
        if (connection_aborted()) {
            break;
        }

        // Send new transaction every 5-15 seconds (randomized)
        if ($current_time - $last_transaction_time >= rand(5, 15)) {
            $transaction = generate_mock_qris_transaction();

            // Send new transaction event
            send_sse_event('qris_transaction_new', $transaction, ++$event_counter);

            // Sometimes send transaction updates
            if (rand(1, 3) === 1) {
                sleep(2);
                $transaction['status'] = $transaction['status'] === 'pending' ?
                    (rand(1, 5) === 1 ? 'failed' : 'success') : $transaction['status'];
                $transaction['updated_at'] = date('Y-m-d H:i:s');

                if ($transaction['status'] === 'success') {
                    send_sse_event('qris_payment_confirmed', $transaction, ++$event_counter);
                } else if ($transaction['status'] === 'failed') {
                    send_sse_event('qris_payment_failed', $transaction, ++$event_counter);
                } else {
                    send_sse_event('qris_transaction_updated', $transaction, ++$event_counter);
                }
            }

            $last_transaction_time = $current_time;
        }

        // Update statistics every 30 seconds
        if ($current_time - $last_stats_time >= 30) {
            send_sse_event('qris_stats_update', generate_mock_stats(), ++$event_counter);
            $last_stats_time = $current_time;
        }

        // Send occasional notifications
        if (rand(1, 100) === 1) {
            $notifications = [
                'High transaction volume detected',
                'System performance optimal',
                'New merchant registered',
                'Daily backup completed',
                'Security scan completed'
            ];

            send_sse_event('qris_notification', [
                'type' => 'info',
                'message' => $notifications[array_rand($notifications)],
                'timestamp' => date('Y-m-d H:i:s')
            ], ++$event_counter);
        }

        // Send heartbeat every 25 seconds
        if ($current_time % 25 === 0) {
            send_sse_event('heartbeat', [
                'timestamp' => date('Y-m-d H:i:s'),
                'uptime' => $current_time - $start_time,
                'events_sent' => $event_counter
            ], ++$event_counter);
        }

        // Prevent infinite loops - disconnect after 10 minutes
        if ($current_time - $start_time > 600) {
            send_sse_event('qris_timeout', [
                'message' => 'SSE timeout reached, please reconnect',
                'uptime' => $current_time - $start_time
            ], ++$event_counter);
            break;
        }

        sleep(1); // Check every second
    }

} catch (Exception $e) {
    send_sse_event('qris_error', [
        'error' => 'SSE stream error: ' . $e->getMessage(),
        'timestamp' => date('Y-m-d H:i:s')
    ], ++$event_counter);
}

// Clean shutdown
send_sse_event('qris_disconnected', [
    'message' => 'SSE stream disconnected',
    'timestamp' => date('Y-m-d H:i:s')
], ++$event_counter);
?>
