<?php
/**
 * 🔐 SESSION CHECK API - BMT BINA UMMAH
 *
 * Endpoint untuk memeriksa validitas session admin
 * Digunakan oleh admin-secure.js untuk session monitoring
 */

// Disable error output untuk API
ini_set('display_errors', 0);
ini_set('html_errors', 0);
error_reporting(0);

// Clean any output buffer
if (ob_get_length()) {
    ob_clean();
}

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, X-CSRF-Token');

// Handle preflight
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Only allow POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['valid' => false, 'message' => 'Method not allowed']);
    exit;
}

try {
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }

    // Check if session exists and user is properly logged in
    $isValid = false;
    $message = 'Session not valid';

    if (isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true) {
        // Additional checks
        if (isset($_SESSION['user_id']) &&
            isset($_SESSION['user_role']) &&
            isset($_SESSION['login_time'])) {

            // Check session timeout (30 minutes = 1800 seconds)
            $sessionTimeout = 1800;
            $lastActivity = $_SESSION['last_activity'] ?? $_SESSION['login_time'] ?? 0;

            if ((time() - $lastActivity) <= $sessionTimeout) {
                // Update last activity
                $_SESSION['last_activity'] = time();

                $isValid = true;
                $message = 'Session valid';
            } else {
                $message = 'Session expired';
                // Clear expired session
                session_destroy();
            }
        } else {
            $message = 'Incomplete session data';
        }
    } else {
        $message = 'User not logged in';
    }

    echo json_encode([
        'valid' => $isValid,
        'message' => $message,
        'timestamp' => time(),
        'debug' => [
            'logged_in' => $_SESSION['logged_in'] ?? false,
            'user_id' => $_SESSION['user_id'] ?? null,
            'last_activity' => $_SESSION['last_activity'] ?? null,
            'login_time' => $_SESSION['login_time'] ?? null
        ]
    ]);

} catch (Exception $e) {
    error_log("Session check error: " . $e->getMessage());

    echo json_encode([
        'valid' => false,
        'message' => 'Session check failed',
        'error' => $e->getMessage()
    ]);
}
?>
