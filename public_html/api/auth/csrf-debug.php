<?php
/**
 * CSRF Debug Endpoint - Temporary diagnostic tool
 * Helps diagnose CSRF token issues in production
 */

require_once __DIR__ . '/../../../application/helpers/SessionHelper.php';

// Start session
ensure_session_started();

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, X-CSRF-Token');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

try {
    // Generate or get existing CSRF token
    $sessionToken = csrf_token();
    
    // Get token from various sources
    $headerToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    $postToken = $_POST['csrf_token'] ?? '';
    $getToken = $_GET['csrf_token'] ?? '';
    
    // Check if tokens match
    $headerMatch = !empty($headerToken) && hash_equals($sessionToken, $headerToken);
    $postMatch = !empty($postToken) && hash_equals($sessionToken, $postToken);
    $getMatch = !empty($getToken) && hash_equals($sessionToken, $getToken);
    
    $response = [
        'success' => true,
        'message' => 'CSRF Debug Information',
        'data' => [
            'session_id' => session_id(),
            'session_token' => [
                'exists' => !empty($sessionToken),
                'preview' => $sessionToken ? substr($sessionToken, 0, 8) . '...' : 'empty',
                'length' => strlen($sessionToken)
            ],
            'provided_tokens' => [
                'header' => [
                    'exists' => !empty($headerToken),
                    'preview' => $headerToken ? substr($headerToken, 0, 8) . '...' : 'empty',
                    'matches' => $headerMatch
                ],
                'post' => [
                    'exists' => !empty($postToken),
                    'preview' => $postToken ? substr($postToken, 0, 8) . '...' : 'empty',
                    'matches' => $postMatch
                ],
                'get' => [
                    'exists' => !empty($getToken),
                    'preview' => $getToken ? substr($getToken, 0, 8) . '...' : 'empty',
                    'matches' => $getMatch
                ]
            ],
            'validation' => [
                'any_match' => $headerMatch || $postMatch || $getMatch,
                'header_validation' => $headerMatch,
                'post_validation' => $postMatch,
                'get_validation' => $getMatch
            ],
            'request_info' => [
                'method' => $_SERVER['REQUEST_METHOD'],
                'content_type' => $_SERVER['CONTENT_TYPE'] ?? 'not set',
                'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'not set'
            ]
        ],
        'timestamp' => date('Y-m-d H:i:s')
    ];
    
    // If this is a POST request, try to validate like the real API
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $testToken = $headerToken ?: $postToken;
        if (!empty($testToken) && hash_equals($sessionToken, $testToken)) {
            $response['data']['test_validation'] = 'PASS - Token would be accepted';
        } else {
            $response['data']['test_validation'] = 'FAIL - Token would be rejected';
            $response['data']['recommendation'] = 'Check if meta tag exists and ApiClient is sending token correctly';
        }
    }
    
    echo json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Debug error: ' . $e->getMessage(),
        'timestamp' => date('Y-m-d H:i:s')
    ]);
}
?>
