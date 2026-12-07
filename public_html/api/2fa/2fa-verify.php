<?php
/**
 * 🔐 2FA VERIFICATION API - BMT BINA UMMAH
 *
 * API untuk verifikasi kode 2FA saat login
 * Compatible dengan halaman authenticator.php yang sudah ada
 *
 * @author BMT Development Team
 * @version 1.0.0
 * @since 2025-08-07
 */

// Start session with unified parameters
require_once __DIR__ . '/../../../application/helpers/SessionHelper.php';
ensure_session_started();

header('Content-Type: application/json');
// CORS: reflect origin and allow credentials so Set-Cookie is accepted when needed
$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
if (!empty($origin)) {
    header('Access-Control-Allow-Origin: ' . $origin);
    header('Vary: Origin');
    header('Access-Control-Allow-Credentials: true');
} else {
    // Same-origin requests won't use CORS, but keep methods/headers for OPTIONS
    header('Access-Control-Allow-Origin: *');
}
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// Disable HTML error output for API
ini_set('display_errors', 0);
ini_set('html_errors', 0);
error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING);

// Clean any output buffer to prevent HTML pollution
if (ob_get_length()) {
    ob_clean();
}

// Ensure URL helpers are available (define BASE_URL and base_url())
require_once __DIR__ . '/../../../application/helpers/UrlHelper.php';

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

try {
    // Check if user is in pending 2FA state
    if (!isset($_SESSION['pending_2fa']) || !isset($_SESSION['temp_user_id'])) {
        throw new Exception('Session 2FA tidak valid');
    }

    require_once __DIR__ . '/../../../application/libraries/GoogleAuthenticator.php';

    $input = json_decode(file_get_contents('php://input'), true);

    // Required fields
    $code = $input['code'] ?? '';
    $csrf_token = $input['csrf_token'] ?? '';

    // Verify CSRF token
    if (!hash_equals($_SESSION['csrf_token_2fa'] ?? '', $csrf_token)) {
        throw new Exception('Invalid CSRF token');
    }

    if (empty($code)) {
        throw new Exception('Kode 2FA wajib diisi');
    }

    // Validate code format
    if (!preg_match('/^[0-9]{6}$/', $code)) {
        throw new Exception('Format kode tidak valid');
    }

    // Get user's 2FA secret from database based on temp_user_id
    $temp_user_id = $_SESSION['temp_user_id'];

    // Query database untuk mendapatkan secret yang benar
    require_once __DIR__ . '/../../../application/config/Database.php';
    $db = Database::getInstance();

    $stmt = $db->prepare("SELECT google_2fa_secret FROM pengguna WHERE id = ? AND google_2fa_enabled = 1");
    $stmt->execute([$temp_user_id]);
    $userRecord = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$userRecord || empty($userRecord['google_2fa_secret'])) {
        throw new Exception('2FA secret tidak ditemukan atau tidak aktif');
    }

    $user_secret = $userRecord['google_2fa_secret'];

    // Initialize GoogleAuthenticator
    $ga = new GoogleAuthenticator();

    // Verify the 2FA code
    $isValid = $ga->verifyCode($user_secret, $code, 2); // Allow 2 time windows (60 seconds tolerance)

    if ($isValid) {
        // Get complete user data for session (require active status)
        $stmt = $db->prepare("SELECT id, email, nama_lengkap, role, status FROM pengguna WHERE id = ?");
        $stmt->execute([$temp_user_id]);
        $userData = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$userData) {
            throw new Exception('User data tidak ditemukan');
        }

        // Enforce only active users can complete 2FA
        if (!isset($userData['status']) || strtolower((string)$userData['status']) !== 'aktif') {
            throw new Exception('Akun tidak aktif. Silakan hubungi administrator.');
        }

        // Clear pending 2FA state and complete login
        unset($_SESSION['pending_2fa']);
        unset($_SESSION['temp_user_id']);
        unset($_SESSION['temp_username']);
        unset($_SESSION['csrf_token_2fa']);
        unset($_SESSION['temp_user_data']);
        unset($_SESSION['2fa_required']);
        unset($_SESSION['login_stage']);
        unset($_SESSION['2fa_session_start']);

        // Regenerate session ID to bind new authenticated context
        if (session_status() === PHP_SESSION_ACTIVE) {
            @session_regenerate_id(true);
            // Re-normalize session cookie for apex domain with the new SID
            try { _normalize_session_cookie(); } catch (\Throwable $e) { /* noop */ }
        }

        // Set complete authenticated session (same as successful login)
        $_SESSION['logged_in'] = true;
        // Compatibility flags for legacy checks
        $_SESSION['logged_in'] = true;
        $_SESSION['admin_authenticated'] = true;
        $_SESSION['user_authenticated'] = true;
        $_SESSION['user_id'] = $userData['id'];
        $_SESSION['user_email'] = $userData['email'];
        $_SESSION['user_name'] = $userData['nama_lengkap'];
        $_SESSION['user_role'] = $userData['role'];
        $_SESSION['login_time'] = time();
        $_SESSION['last_activity'] = time();
        $_SESSION['login_method'] = '2fa';
        $_SESSION['2fa_verified'] = true;
        $_SESSION['2fa_verified_at'] = time();
        $_SESSION['session_id'] = bin2hex(random_bytes(32));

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
            ];
            @file_put_contents(__DIR__ . '/../../../logs/security.log', json_encode($log) . "\n", FILE_APPEND | LOCK_EX);
        } catch (\Throwable $e) { /* noop */ }

        // Ensure session data is flushed before client navigates
        if (session_status() === PHP_SESSION_ACTIVE) {
            @session_write_close();
        }

        // Update last_login in database
        try {
            $updateStmt = $db->prepare("UPDATE pengguna SET last_login = NOW() WHERE id = ?");
            $updateStmt->execute([$userData['id']]);
        } catch (Exception $e) {
            // Log but do not block login flow
            error_log('Failed to update last_login after 2FA: ' . $e->getMessage());
        }

        echo json_encode([
            'success' => true,
            'message' => 'Verifikasi 2FA berhasil',
            'data' => [
                'verified' => true,
                'user_id' => $userData['id'],
                'verified_at' => date('Y-m-d H:i:s'),
                // Use dynamic BASE_URL to support localhost and hosting subfolders
                'redirect_url' => base_url('set')
            ]
        ]);
    } else {
        // Log failed attempt
        error_log("2FA Verification failed for email: {$email}, code: {$code}");

        echo json_encode([
            'success' => false,
            'message' => 'Kode 2FA tidak valid atau sudah kedaluwarsa',
            'error_code' => 'INVALID_2FA_CODE',
            'data' => [
                'verified' => false,
                'remaining_time' => 30 - (time() % 30) // Time remaining for current code
            ]
        ]);
    }

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Error: ' . $e->getMessage(),
        'error_code' => 'SERVER_ERROR'
    ]);
}
?>
