<?php
/**
 * Get CSRF Token Endpoint
 * Provides fresh CSRF token for authentication
 */

require_once __DIR__ . '/../../../application/helpers/SessionHelper.php';

// Start session
ensure_session_started();

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

try {
    // Generate or get existing CSRF token
    $token = csrf_token();
    
    echo json_encode([
        'success' => true,
        'data' => [
            'csrf_token' => $token,
            'session_id' => session_id()
        ],
        'message' => 'CSRF token generated',
        'timestamp' => date('Y-m-d H:i:s')
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Failed to generate CSRF token: ' . $e->getMessage(),
        'timestamp' => date('Y-m-d H:i:s')
    ]);
}
?>
