<?php
/**
 * 🔐 2FA VERIFICATION API - BMT BINA UMMAH
 *
 * Verify 2FA code and complete authentication
 *
 * Security Level: MAXIMUM
 * @author BMT Development Team
 * @version 2.0.0
 * @since 2025-08-06
 */

require_once __DIR__ . '/../middleware/ApiAuth.php';
require_once __DIR__ . '/../../../application/helpers/SessionHelper.php';
require_once __DIR__ . '/../../../application/core/Auth.php';

// Start unified, hardened session (SameSite=Lax, apex domain, etc.)
ensure_session_started();

try {
    // Initialize API authentication
    $apiAuth = new ApiAuth();
    $auth = Auth::getInstance();

    // Handle preflight requests
    $apiAuth->handlePreflight();

    // Only accept POST requests
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        $apiAuth->errorResponse('Method not allowed', 405);
    }

    // CSRF required (header X-CSRF-Token or body csrf_token)
    $auth->requireCSRF();

    // Get JSON input
    $input = $apiAuth->getJsonInput();

    // Validate input
    $validationRules = [
        'verification_code' => [
            'required' => true,
            'type' => 'string',
            'pattern' => '/^[0-9]{6}$/'
        ]
    ];

    $validation = $apiAuth->validateInput($input, $validationRules);
    if ($validation !== true) {
        $apiAuth->errorResponse('Validation failed', 400, $validation);
    }

    // Rate limit: 6 attempts per 10 minutes per IP/session
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    $now = time();
    if (!isset($_SESSION['verify2fa_rl'])) { $_SESSION['verify2fa_rl'] = []; }
    $rlKey = $ip . '|' . (session_id() ?: 'nosess');
    if (!isset($_SESSION['verify2fa_rl'][$rlKey])) {
        $_SESSION['verify2fa_rl'][$rlKey] = ['count' => 0, 'start' => $now];
    }
    $bucket = &$_SESSION['verify2fa_rl'][$rlKey];
    if (($now - $bucket['start']) > 600) { // 10 minutes window
        $bucket = ['count' => 0, 'start' => $now];
    }
    if ($bucket['count'] >= 6) {
        $retryAfter = max(1, 600 - ($now - $bucket['start']));
        header('Retry-After: ' . $retryAfter);
        $apiAuth->errorResponse('Terlalu banyak percobaan verifikasi. Coba lagi nanti.', 429, ['retry_after' => $retryAfter]);
    }

    // Initialize Auth system
    $auth = Auth::getInstance();

    // Verify 2FA
    $result = $auth->verify2FA(
        $input['verification_code'],
        $input['backup_code'] ?? null
    );

    if ($result['success']) {
        // reset bucket on success
        $_SESSION['verify2fa_rl'][$rlKey] = ['count' => 0, 'start' => $now];
        // Regenerate session ID and normalize cookie for apex domain
        if (session_status() === PHP_SESSION_ACTIVE) {
            @session_regenerate_id(true);
            try { _normalize_session_cookie(); } catch (\Throwable $e) { /* noop */ }
        }

        // Set session flags so Admin guard recognizes auth (backward compatible)
        $user = $result['user'] ?? [];
        $_SESSION['logged_in'] = true;
        $_SESSION['admin_authenticated'] = true;
        $_SESSION['user_authenticated'] = true;
        if (!empty($user)) {
            if (isset($user['id'])) { $_SESSION['user_id'] = $user['id']; }
            if (isset($user['email'])) { $_SESSION['user_email'] = $user['email']; }
            if (isset($user['nama_lengkap'])) { $_SESSION['user_name'] = $user['nama_lengkap']; }
            // role may come as 'role' or 'user_role'
            if (isset($user['role'])) { $_SESSION['user_role'] = $user['role']; }
            elseif (isset($user['user_role'])) { $_SESSION['user_role'] = $user['user_role']; }
        }
        $_SESSION['login_time'] = time();
        $_SESSION['last_activity'] = time();
        $_SESSION['login_method'] = '2fa';
        $_SESSION['2fa_verified'] = true;
        $_SESSION['2fa_verified_at'] = time();

        // Debug log: confirm session id and flags after 2FA success
        try {
            $log = [
                'ts' => date('Y-m-d H:i:s'),
                'event' => '2FA_SUCCESS_SESSION_STATE',
                'php_sessid' => session_id(),
                'flags' => [
                    'logged_in' => $_SESSION['logged_in'] ?? null,
                    'user_authenticated' => $_SESSION['user_authenticated'] ?? null,
                    'admin_authenticated' => $_SESSION['admin_authenticated'] ?? null,
                    'user_id' => $_SESSION['user_id'] ?? null,
                    'user_role' => $_SESSION['user_role'] ?? null,
                ],
                'remote_ip' => $_SERVER['REMOTE_ADDR'] ?? null,
                'ua' => $_SERVER['HTTP_USER_AGENT'] ?? null,
                'http_host' => $_SERVER['HTTP_HOST'] ?? null,
            ];
            @file_put_contents(__DIR__ . '/../../../logs/security.log', json_encode($log) . "\n", FILE_APPEND | LOCK_EX);
        } catch (\Throwable $e) { /* noop */ }

        // Flush session to storage before sending response
        if (session_status() === PHP_SESSION_ACTIVE) {
            @session_write_close();
        }

        $apiAuth->successResponse([
            'access_token' => $result['access_token'],
            'refresh_token' => $result['refresh_token'],
            'expires_in' => $result['expires_in'],
            'user' => $result['user']
        ], '2FA verification successful', 200);
    } else {
        if (isset($_SESSION['verify2fa_rl'][$rlKey])) {
            $_SESSION['verify2fa_rl'][$rlKey]['count']++;
            $_SESSION['verify2fa_rl'][$rlKey]['last_fail'] = $now;
        }
        // Pesan generik
        $apiAuth->errorResponse('Kode verifikasi salah atau sudah tidak berlaku', 401);
    }

} catch (Exception $e) {
    // Fallback error response
    header('Content-Type: application/json');
    http_response_code(500);

    echo json_encode([
        'success' => false,
        'message' => '2FA verification error',
        'timestamp' => date('Y-m-d H:i:s')
    ]);
}
?>
