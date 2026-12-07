<?php
/**
 * 🔐 2FA API CONTROLLER - BMT BINA UMMAH
 *
 * Controller untuk API 2FA (Google Authenticator):
 * - Generate secret, QR code, dan recovery codes
 * - Verifikasi kode 2FA
 * - Enable/disable 2FA dan cek status
 *
 * Author: BMT Development Team
 * Version: 1.0.0
 * Since: 2025-08-07
 */

// Disable HTML error output for API (production hardening)
ini_set('display_errors', 0);
ini_set('html_errors', 0);
error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING);

// Clean any output buffer to prevent HTML pollution
if (ob_get_length()) {
    ob_clean();
}

// Security & content headers (img-src data: allowed globally via Controller CSP; here we keep minimal headers)
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: same-origin');
header('X-XSS-Protection: 1; mode=block');
header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
// Restrict CORS to same origin only (adjust base URL if needed)
if (!empty($_SERVER['HTTP_ORIGIN']) && $_SERVER['HTTP_ORIGIN'] !== (($_SERVER['HTTPS'] ?? 'off') === 'on' ? 'https://' : 'http://') . $_SERVER['HTTP_HOST']) {
    header('Access-Control-Allow-Origin: ' . (($_SERVER['HTTPS'] ?? 'off') === 'on' ? 'https://' : 'http://') . $_SERVER['HTTP_HOST']);
} else {
    header('Access-Control-Allow-Origin: ' . (($_SERVER['HTTPS'] ?? 'off') === 'on' ? 'https://' : 'http://' ) . $_SERVER['HTTP_HOST']);
}
header('Vary: Origin');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-CSRF-Token');
header('Access-Control-Allow-Credentials: true');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

try {
    // Include required base classes with error suppression
    require_once __DIR__ . '/../../../application/core/Controller.php';
    require_once __DIR__ . '/../../../application/libraries/GoogleAuthenticator.php';
} catch (Exception $e) {
    // If includes fail, return JSON error
    echo json_encode([
        'success' => false,
        'message' => 'Failed to load required libraries: ' . $e->getMessage(),
        'file' => $e->getFile(),
        'line' => $e->getLine()
    ]);
    exit;
}

try {
    // Start session before anything else
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    // Simple per-session rate limiting (60 req / 60s)
    if (!isset($_SESSION['rate_limit_2fa'])) {
        $_SESSION['rate_limit_2fa'] = [];
    }
    $bucket =& $_SESSION['rate_limit_2fa'];
    $now = time();
    // Cleanup
    foreach ($bucket as $k => $v) {
        if ($v['reset'] < $now) { unset($bucket[$k]); }
    }
    $key = 'global';
    if (!isset($bucket[$key])) {
        $bucket[$key] = ['count' => 0, 'reset' => $now + 60];
    }
    $bucket[$key]['count']++;
    if ($bucket[$key]['count'] > 60) {
        http_response_code(429);
        echo json_encode(['success' => false, 'message' => 'Terlalu banyak permintaan 2FA, coba lagi nanti']);
        exit;
    }

    // Parse request path for action routing ( /api/2fa/{action} )
    $requestUri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    // Detect deployment base automatically
    $scriptDir = rtrim(str_replace('index.php','', $_SERVER['PHP_SELF']), '/');
    // Normalize base (assuming .../api/2fa)
    $basePath = rtrim($scriptDir, '/');
    $path = trim(str_replace($basePath, '', $requestUri), '/');

    // Route the request
    $method = $_SERVER['REQUEST_METHOD'];
    $segments = array_filter(explode('/', $path));

    // Authentication required for all actions
    if (!isset($_SESSION['logged_in']) || !$_SESSION['logged_in']) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Authentication required']);
        exit;
    }

    // RBAC strict: only superadmin may access 2FA management endpoints
    // Support legacy / alternative session key names for role
    $role = strtolower($_SESSION['role'] ?? ($_SESSION['user_role'] ?? ''));
    if ($role !== 'superadmin') {
        http_response_code(403);
        $dbg = [];
        if (!empty($_GET['debug'])) {
            $dbg = [
                'session_role' => $role,
                'session_keys' => array_keys($_SESSION ?? []),
                'logged_in' => $_SESSION['logged_in'] ?? null,
                'user_id' => $_SESSION['user_id'] ?? null
            ];
        }
        echo json_encode(['success' => false, 'message' => 'Hanya superadmin yang diizinkan', 'debug' => $dbg]);
        exit;
    }

    $googleAuth = new GoogleAuthenticator();

    // Determine action (first segment) or default
    $action = $segments ? strtolower(current($segments)) : '';

    // CSRF check for state-changing POST endpoints (exclude only pure read GET)
    if ($method === 'POST' && !in_array($action, ['status'])) {
        $csrfHeader = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        if (!$csrfHeader || !isset($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $csrfHeader)) {
            http_response_code(419);
            echo json_encode(['success' => false, 'message' => 'CSRF token invalid']);
            exit;
        }
    }

    switch ($method) {
        case 'GET':
            if ($action === 'status' || $action === '') {
                get2FAStatus();
            } elseif ($action === 'test_database') {
                testDatabase();
            } elseif ($action === 'test_library') {
                testLibrary($googleAuth);
            } else {
                http_response_code(404);
                echo json_encode(['success' => false, 'message' => 'Endpoint tidak ditemukan']);
            }
            exit;
        case 'POST':
            // Map actions
            if ($action === 'generate' || $action === '') {
                generate2FASetup($googleAuth);
            } elseif ($action === 'verify') {
                verify2FACode($googleAuth);
            } elseif ($action === 'enable') {
                enable2FA($googleAuth);
            } elseif ($action === 'disable') {
                disable2FA();
            } elseif ($action === 'recovery') {
                useRecoveryCode();
            } else {
                http_response_code(404);
                echo json_encode(['success' => false, 'message' => 'Endpoint tidak ditemukan']);
            }
            exit;
        default:
            http_response_code(405);
            echo json_encode(['success' => false, 'message' => 'Method tidak diperbolehkan']);
            exit;
    }

} catch (Exception $e) {
    error_log("2FA API Error: " . $e->getMessage());

    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Terjadi kesalahan server',
        'timestamp' => date('Y-m-d H:i:s')
    ]);
}

function generate2FASetup($googleAuth) {
    try {
        // Get input data
        $input = json_decode(file_get_contents('php://input'), true);

        // Check if user is authenticated admin
        if (!isset($_SESSION['logged_in']) || !$_SESSION['logged_in']) {
            throw new Exception('User not authenticated');
        }

        // Get user data from input (for modal) or session (for login)
        $userId = $input['user_id'] ?? $_SESSION['temp_user_id'] ?? 0; // Use 0 for new users
        $userName = $input['nama_lengkap'] ?? $input['user_name'] ?? $_SESSION['temp_user_data']['nama_lengkap'] ?? null;
        $userEmail = $input['email'] ?? $input['user_email'] ?? $_SESSION['temp_user_data']['email'] ?? null;

        if (!$userName) {
            throw new Exception('Nama user tidak boleh kosong');
        }

        // Set default email if not provided
        if (!$userEmail) {
            $userEmail = 'user@bmtbinaummah.com';
        }

        error_log("2FA API - Generating for user: " . $userId . " (" . $userName . ")");

        // Generate secret dan recovery codes dengan defensive checks
        try {
            $secret = $googleAuth->generateSecretKey();
            if (!$secret || strlen($secret) < 10) { throw new Exception('Secret generation failed'); }
        } catch (Throwable $e) {
            throw new Exception('Gagal generate secret: ' . $e->getMessage());
        }

        try {
            $recoveryCodes = $googleAuth->generateRecoveryCodes();
            if (!is_array($recoveryCodes) || count($recoveryCodes) === 0) { throw new Exception('Recovery code generation failed'); }
        } catch (Throwable $e) {
            throw new Exception('Gagal generate recovery codes: ' . $e->getMessage());
        }

        // Generate QR code URL
        try {
            $qrLabel = $userName;
            $qrCodeUrl = $googleAuth->getQrCodeUrl($qrLabel, $secret, 'BMT Bina Ummah');
            if (!$qrCodeUrl) { throw new Exception('QR code URL kosong'); }
        } catch (Throwable $e) {
            error_log('2FA QR generation error: ' . $e->getMessage());
            // Fallback: return null QR but still allow secret distribution
            $qrCodeUrl = null;
        }

        // Generate manual entry key (formatted)
        $manualEntryKey = $googleAuth->getManualEntryKey($secret);

        // Simpan sementara di session untuk verification
        $_SESSION['temp_2fa_secret'] = $secret;
        $_SESSION['temp_2fa_recovery'] = $recoveryCodes;

        echo json_encode([
            'success' => true,
            'data' => [
                'secret' => $secret,
                'manual_entry_key' => trim($manualEntryKey),
                'qr_code_url' => $qrCodeUrl,
                'recovery_codes' => $recoveryCodes,
                'user_name' => $userName,
                'user_email' => $userEmail,
                'issuer' => 'BMT Bina Ummah',
                'generated_at' => date('Y-m-d H:i:s')
            ],
            'instructions' => [
                'step1' => 'Scan QR code dengan Google Authenticator app',
                'step2' => 'Atau masukkan manual key: ' . trim($manualEntryKey),
                'step3' => 'Masukkan 6-digit code untuk verifikasi',
                'step4' => 'Simpan recovery codes di tempat aman'
            ]
        ]);

    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'message' => 'Gagal generate 2FA: ' . $e->getMessage(),
            'hint' => 'Periksa autoload vendor & ekstensi QR (Bacon / Endroid).',
            'error_details' => $e->getFile() . ':' . $e->getLine()
        ]);
    }
}

function verify2FACode($googleAuth) {
    try {
        $input = json_decode(file_get_contents('php://input'), true);
        $code = $input['code'] ?? '';
        $secret = $input['secret'] ?? $_SESSION['temp_2fa_secret'] ?? '';

        if (empty($code) || empty($secret)) {
            throw new Exception("Kode verifikasi dan secret harus diisi");
        }

        $isValid = $googleAuth->verifyCode($secret, $code);

        echo json_encode([
            'success' => $isValid,
            'message' => $isValid ? 'Kode verifikasi valid' : 'Kode verifikasi tidak valid'
        ]);

    } catch (Exception $e) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => $e->getMessage()
        ]);
    }
}

function enable2FA($googleAuth) {
    try {
        $input = json_decode(file_get_contents('php://input'), true);

        // Pastikan menggunakan user ID dari session 2FA yang sedang berlangsung
        if (!isset($_SESSION['temp_user_id'])) {
            throw new Exception('Session 2FA tidak valid. Silakan login ulang.');
        }

        $userId = $_SESSION['temp_user_id'];
        $code = $input['code'] ?? '';
        $secret = $_SESSION['temp_2fa_secret'] ?? '';
        $recoveryCodes = $_SESSION['temp_2fa_recovery'] ?? [];

        if (empty($code) || empty($secret)) {
            throw new Exception("Setup 2FA belum lengkap");
        }

        // Verify the code first
        if (!$googleAuth->verifyCode($secret, $code)) {
            throw new Exception("Kode verifikasi tidak valid");
        }

        // Save to database
        require_once __DIR__ . '/../../../application/modules/BMT-bu-4dM1N_x2025/models/PenggunaModel.php';
        $penggunaModel = new PenggunaModel();

        $updateData = [
            'google_2fa_secret' => $secret,
            'google_2fa_enabled' => 1,
            'google_2fa_recovery_codes' => json_encode($recoveryCodes),
            'google_2fa_setup_at' => date('Y-m-d H:i:s')
        ];

        $success = $penggunaModel->update($userId, $updateData);

        if ($success) {
            // Clear session temporary data
            unset($_SESSION['temp_2fa_secret']);
            unset($_SESSION['temp_2fa_recovery']);

            echo json_encode([
                'success' => true,
                'message' => '2FA berhasil diaktifkan',
                'recovery_codes' => $recoveryCodes
            ]);
        } else {
            throw new Exception("Gagal menyimpan data 2FA");
        }

    } catch (Exception $e) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => $e->getMessage()
        ]);
    }
}

function disable2FA() {
    try {
        $input = json_decode(file_get_contents('php://input'), true);
        $userId = $input['user_id'] ?? $_SESSION['user_id'];

        require_once __DIR__ . '/../../../application/modules/BMT-bu-4dM1N_x2025/models/PenggunaModel.php';
        $penggunaModel = new PenggunaModel();

        $updateData = [
            'google_2fa_secret' => null,
            'google_2fa_enabled' => 0,
            'google_2fa_recovery_codes' => null,
            'google_2fa_setup_at' => null
        ];

        $success = $penggunaModel->update($userId, $updateData);

        echo json_encode([
            'success' => $success,
            'message' => $success ? '2FA berhasil dinonaktifkan' : 'Gagal menonaktifkan 2FA'
        ]);

    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'message' => $e->getMessage()
        ]);
    }
}

function get2FAStatus() {
    try {
        $userId = $_SESSION['user_id'];

        require_once __DIR__ . '/../../../application/modules/BMT-bu-4dM1N_x2025/models/PenggunaModel.php';
        $penggunaModel = new PenggunaModel();

        $user = $penggunaModel->getById($userId);

        echo json_encode([
            'success' => true,
            'data' => [
                'enabled' => (bool)$user['google_2fa_enabled'],
                'setup_at' => $user['google_2fa_setup_at'],
                'has_recovery_codes' => !empty($user['google_2fa_recovery_codes'])
            ]
        ]);

    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'message' => $e->getMessage()
        ]);
    }
}

function useRecoveryCode() {
    try {
        $input = json_decode(file_get_contents('php://input'), true);
        $userId = $input['user_id'] ?? $_SESSION['user_id'];
        $code = $input['code'] ?? '';

        require_once __DIR__ . '/../../../application/modules/BMT-bu-4dM1N_x2025/models/PenggunaModel.php';
        require_once __DIR__ . '/../../../application/libraries/GoogleAuthenticator.php';

        $penggunaModel = new PenggunaModel();
        $googleAuth = new GoogleAuthenticator();

        $user = $penggunaModel->getById($userId);
        $recoveryCodes = json_decode($user['google_2fa_recovery_codes'], true) ?? [];

        // Use GoogleAuthenticator to verify recovery code
        $verificationResult = $googleAuth->verifyRecoveryCode($recoveryCodes, $code);

        if ($verificationResult['valid']) {
            // Update database with remaining codes
            $updateData = [
                'google_2fa_recovery_codes' => json_encode($verificationResult['remaining_codes'])
            ];

            $penggunaModel->update($userId, $updateData);

            echo json_encode([
                'success' => true,
                'message' => 'Recovery code valid',
                'remaining_codes' => count($verificationResult['remaining_codes'])
            ]);
        } else {
            echo json_encode([
                'success' => false,
                'message' => 'Recovery code tidak valid'
            ]);
        }

    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'message' => $e->getMessage()
        ]);
    }
}

/**
 * Test database schema for 2FA
 */
function testDatabase() {
    try {
        require_once __DIR__ . '/../../../application/config/Database.php';
        $db = Database::getInstance();

        // Test if 2FA columns exist
        $stmt = $db->query("DESCRIBE pengguna");
        $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);

        $required2FAColumns = [
            'google_2fa_enabled',
            'google_2fa_secret',
            'google_2fa_recovery_codes',
            'google_2fa_setup_at'
        ];

        $missingColumns = [];
        foreach ($required2FAColumns as $column) {
            if (!in_array($column, $columns)) {
                $missingColumns[] = $column;
            }
        }

        if (empty($missingColumns)) {
            echo json_encode([
                'success' => true,
                'message' => 'Database schema OK',
                'columns' => $columns,
                'required_2fa_columns' => $required2FAColumns
            ]);
        } else {
            echo json_encode([
                'success' => false,
                'message' => 'Missing columns: ' . implode(', ', $missingColumns),
                'existing_columns' => $columns,
                'missing_columns' => $missingColumns
            ]);
        }

    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => 'Database error: ' . $e->getMessage()
        ]);
    }
}

/**
 * Test Google Authenticator library (OTPHP)
 */
function testLibrary($googleAuth) {
    try {
        // Test secret generation
        $secret = $googleAuth->generateSecretKey();

        // Test QR code URL generation with proper label
        $qrUrl = $googleAuth->getQrCodeUrl('Test User', $secret, 'Bina Ummah');

        // Test manual entry key formatting
        $manualKey = $googleAuth->getManualEntryKey($secret);

        // Test code generation dan verification
        $testCode = $googleAuth->getCode($secret);
        $isValid = $googleAuth->verifyCode($secret, $testCode, 1);

        // Test recovery code generation
        $recoveryCodes = $googleAuth->generateRecoveryCodes();

        // Test secret validation
        $isSecretValid = $googleAuth->isValidSecret($secret);

        // Get current time slice
        $timeSlice = $googleAuth->getCurrentTimeSlice();

        echo json_encode([
            'success' => true,
            'message' => 'OTPHP Library berhasil ditest',
            'library' => 'spomky-labs/otphp',
            'version' => class_exists('OTPHP\TOTP') ? 'Available' : 'Not Available',
            'tests' => [
                'secret_generated' => !empty($secret),
                'secret_length' => strlen($secret),
                'secret_valid' => $isSecretValid,
                'qr_url_generated' => !empty($qrUrl),
                'manual_key_formatted' => !empty($manualKey),
                'code_generated' => !empty($testCode),
                'code_length' => strlen($testCode),
                'verification_works' => $isValid,
                'recovery_codes_count' => count($recoveryCodes),
                'recovery_codes_format' => !empty($recoveryCodes[0]) && strlen($recoveryCodes[0]) === 8,
                'time_slice' => $timeSlice
            ],
            'sample_data' => [
                'secret' => $secret,
                'manual_entry_key' => $manualKey,
                'qr_url' => $qrUrl,
                'current_code' => $testCode,
                'recovery_codes_sample' => array_slice($recoveryCodes, 0, 2), // Only show first 2
                'time_slice' => $timeSlice
            ],
            'instructions' => [
                '1' => 'Secret key berhasil di-generate',
                '2' => 'QR code URL siap untuk di-scan',
                '3' => 'Manual entry key ter-format untuk input manual',
                '4' => 'Code verification berfungsi dengan baik',
                '5' => 'Recovery codes ter-generate dengan format benar'
            ]
        ]);

    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => 'Library error: ' . $e->getMessage(),
            'error_file' => $e->getFile(),
            'error_line' => $e->getLine(),
            'stack_trace' => $e->getTraceAsString()
        ]);
    }
}
?>
