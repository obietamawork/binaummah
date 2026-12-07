<?php
/**
 * 🔐 AUTHENTICATION API - BMT BINA UMMAH
 *
 * Handle user login and JWT token generation
 * Supports 2FA and secure session management
 *
 * Security Level: MAXIMUM
 * @author BMT Development Team
 * @version 2.0.0
 * @since 2025-08-06
 */

require_once __DIR__ . '/../middleware/ApiAuth.php';
require_once __DIR__ . '/../../../application/core/Auth.php';
require_once __DIR__ . '/../../../application/helpers/SessionHelper.php';

// Pastikan sesi aktif untuk keamanan dengan parameter cookie yang konsisten (path '/')
ensure_session_started();

try {
    // Initialize API authentication
    $apiAuth = new ApiAuth();
    // Initialize core Auth
    $auth = Auth::getInstance();

    // Handle preflight requests
    $apiAuth->handlePreflight();

    // Only accept POST requests for login
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        $apiAuth->errorResponse('Method not allowed', 405);
    }

    // CSRF validation dengan fallback untuk production
    $csrfFromHeader = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    $csrfFromPost = $_POST['csrf_token'] ?? '';
    $csrfFromJson = '';
    
    // Extract CSRF from JSON body if present
    $rawInput = file_get_contents('php://input');
    if ($rawInput) {
        $jsonData = json_decode($rawInput, true);
        if (is_array($jsonData) && isset($jsonData['csrf_token'])) {
            $csrfFromJson = $jsonData['csrf_token'];
        }
    }
    
    $providedToken = $csrfFromHeader ?: $csrfFromPost ?: $csrfFromJson;
    
    // Ensure session has CSRF token
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    
    // Validate CSRF token
    if (empty($providedToken) || !hash_equals($_SESSION['csrf_token'], $providedToken)) {
        $apiAuth->errorResponse('CSRF token mismatch', 403, [
            'message' => 'Invalid or missing CSRF token',
            'debug_info' => [
                'has_header_token' => !empty($csrfFromHeader),
                'has_post_token' => !empty($csrfFromPost),
                'has_json_token' => !empty($csrfFromJson),
                'session_token_exists' => !empty($_SESSION['csrf_token'])
            ]
        ]);
    }

    // Get JSON input
    $input = $apiAuth->getJsonInput();

    // Validate input
    $validationRules = [
        'email' => [
            'required' => true,
            'type' => 'email'
        ],
        'password' => [
            'required' => true,
            'type' => 'string',
            'min_length' => 6
        ]
    ];

    $validation = $apiAuth->validateInput($input, $validationRules);
    if ($validation !== true) {
        $apiAuth->errorResponse('Validation failed', 400, $validation);
    }

    // Initialize Auth system
    $jwt = $auth->getJWTManager();

    // Simple per-IP/email rate limiting (5 attempts per 15 minutes)
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    $emailKey = strtolower(trim($input['email']));
    $now = time();
    if (!isset($_SESSION['login_rl'])) { $_SESSION['login_rl'] = []; }
    $rlKey = $ip . '|' . $emailKey;
    if (!isset($_SESSION['login_rl'][$rlKey])) {
        $_SESSION['login_rl'][$rlKey] = ['count' => 0, 'start' => $now];
    }
    $bucket = &$_SESSION['login_rl'][$rlKey];
    if (($now - $bucket['start']) > 900) { // reset after 15 minutes
        $bucket = ['count' => 0, 'start' => $now];
    }
    if ($bucket['count'] >= 5) {
        $retryAfter = max(1, 900 - ($now - $bucket['start']));
        header('Retry-After: ' . $retryAfter);
        $apiAuth->errorResponse('Terlalu banyak percobaan. Coba lagi nanti.', 429, ['retry_after' => $retryAfter]);
    }

    // CAPTCHA gate: if required for this identity, enforce verification first
    if ($jwt && $jwt->requiresCaptcha($input['email'])) {
        $captchaId = $input['captcha_id'] ?? null;
        $captchaAnswer = $input['captcha_answer'] ?? null;

        if (!$captchaId || !$captchaAnswer || !$jwt->verifyCaptcha($captchaId, $captchaAnswer)) {
            // Provide a fresh challenge to the client
            $challenge = $jwt->createCaptchaChallenge();
            $apiAuth->errorResponse('Verifikasi tambahan diperlukan', 423, [
                'captcha_required' => true,
                'challenge' => $challenge
            ]);
        }
    }

    // Attempt login (will still be subject to server-side rate limiting)
    $result = $auth->login(
        $input['email'],
        $input['password'],
        $input['remember_me'] ?? false
    );

    if ($result['success']) {
        // reset bucket on success
        $_SESSION['login_rl'][$rlKey] = ['count' => 0, 'start' => $now];
        // Regenerasi session ID pada keberhasilan autentikasi awal
        if (function_exists('session_regenerate_id')) {
            @session_regenerate_id(true);
        }
        if (isset($result['requires_2fa']) && $result['requires_2fa']) {
            // 2FA required
            $apiAuth->successResponse([
                'requires_2fa' => true,
                'session_id' => $result['session_id'],
                'message' => 'Please enter your 2FA code'
            ], 'Two-factor authentication required', 200);
        } else {
            // Login successful
            $apiAuth->successResponse([
                'access_token' => $result['access_token'],
                'refresh_token' => $result['refresh_token'],
                'expires_in' => $result['expires_in'],
                'user' => $result['user']
            ], 'Login successful', 200);
        }
    } else {
        // Login failed - gunakan pesan generik (hindari enumerasi)
        // increment failure count
        if (isset($_SESSION['login_rl'][$rlKey])) {
            $_SESSION['login_rl'][$rlKey]['count']++;
            $_SESSION['login_rl'][$rlKey]['last_fail'] = $now;
        }
        $apiAuth->errorResponse('Email atau kata sandi salah', 401);
    }

} catch (Exception $e) {
    // Fallback error response
    header('Content-Type: application/json');
    http_response_code(500);

    echo json_encode([
        'success' => false,
        'message' => 'Authentication system error',
        'timestamp' => date('Y-m-d H:i:s')
    ]);
}
?>
