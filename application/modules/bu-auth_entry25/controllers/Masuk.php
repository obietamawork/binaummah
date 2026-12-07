<?php
require_once __DIR__ . '/../../../helpers/SessionHelper.php';
class Masuk extends Controller {
    public function index() {
        ensure_session_started();

        error_log("🔍 Masuk->index() CALLED - REQUEST_METHOD: " . $_SERVER['REQUEST_METHOD']);
        error_log("🔍 Session status - logged_in: " . (isset($_SESSION['logged_in']) ? ($_SESSION['logged_in'] ? 'true' : 'false') : 'not_set'));
        error_log("🔍 Session status - pending_2fa: " . (isset($_SESSION['pending_2fa']) ? ($_SESSION['pending_2fa'] ? 'true' : 'false') : 'not_set'));

        // Check if user is already logged in - redirect to dashboard
        if (isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true) {
            error_log("🔄 User already logged in, redirecting to dashboard");
            header('Location: ' . base_url('set'));
            exit();
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            error_log("📝 Processing POST request - handleLogin()");
            $this->handleLogin();
            return;
        }

        error_log("📄 Loading login view");
        // Send CSP & security headers for GET view
        $this->sendSecurityHeaders();
        $this->loadView('masuk', [], 'bu-auth_entry25');
    }

    public function authenticator() {
        ensure_session_started();

        error_log("🔐 Masuk->authenticator() CALLED");
        error_log("🔍 Session check - pending_2fa: " . (isset($_SESSION['pending_2fa']) ? ($_SESSION['pending_2fa'] ? 'true' : 'false') : 'not_set'));
        error_log("🔍 Session check - temp_user_id: " . ($_SESSION['temp_user_id'] ?? 'not_set'));
        error_log("🔍 Session check - logged_in: " . (isset($_SESSION['logged_in']) ? ($_SESSION['logged_in'] ? 'true' : 'false') : 'not_set'));

        // Check if user has pending 2FA
        if (!isset($_SESSION['pending_2fa']) || !isset($_SESSION['temp_user_id'])) {
            error_log("❌ No pending 2FA session, redirecting to login");
            header('Location: ' . base_url('req-init50-login1'));
            exit();
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            error_log("📝 Processing 2FA POST request");
            $this->handle2FA();
            return;
        }

        // Send CSP & security headers for GET view
        $this->sendSecurityHeaders();
        $this->loadView('authenticator', [], 'bu-auth_entry25');
    }

    private function handleLogin() {
        // CSRF Protection
        if (!$this->validateCSRF()) {
            $this->sendErrorResponse('Token keamanan tidak valid');
            return;
        }

        // Rate limiting check
        if (!$this->checkRateLimit()) {
            $attempts = $_SESSION['login_attempts'] ?? 0;
            $remaining = max(0, 5 - $attempts);
            $this->sendErrorResponse("Terlalu banyak percobaan login. Sisa percobaan: $remaining");
            return;
        }

        // Ambil data dari POST form atau JSON body
        $data = $this->getRequestData();
        error_log('[Masuk::handleLogin] CT=' . ($_SERVER['CONTENT_TYPE'] ?? '-') . ' POST_empty=' . (empty($_POST) ? 'yes' : 'no') . ' json_keys=' . implode(',', array_keys($data)));
        $email = $this->sanitizeInput($data['email'] ?? '');
        $password = $this->sanitizeInput($data['password'] ?? '');
        if ($email === '' || $password === '') {
            $rawLen = 0; $rawPreview = '';
            try { $raw = @file_get_contents('php://input'); $rawLen = $raw ? strlen($raw) : 0; $rawPreview = $raw ? substr($raw,0,60) : ''; } catch (\Throwable $e) {}
            error_log('[Masuk::handleLogin] Missing creds. rawLen=' . $rawLen . ' rawPreview=' . $rawPreview);
        }

        // Input validation
        if (!$this->validateLoginInput($email, $password)) {
            $this->incrementLoginAttempts();
            $this->sendErrorResponse('Data login tidak valid');
            return;
        }

        // Simulate authentication delay (prevent timing attacks)
        $this->addRandomDelay();

        // Database authentication
        try {
            require_once __DIR__ . '/../../../config/Database.php';
            $db = Database::getInstance();

            // Get user data with 2FA fields
            $stmt = $db->prepare("
                SELECT id, nama_lengkap, email, password, role, status,
                       google_2fa_enabled, google_2fa_secret
                FROM pengguna
                WHERE email = ? AND status = 'aktif'
            ");
            $stmt->execute([$email]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$user || !password_verify($password, $user['password'])) {
                $this->incrementLoginAttempts();
                $this->sendErrorResponse('Email atau password salah');
                return;
            }

            // Check if 2FA is enabled (only check google_2fa_enabled)
            $requires2FA = (bool) $user['google_2fa_enabled'];

            if ($requires2FA) {
                error_log("🔐 2FA REQUIRED for user ID: " . $user['id'] . " (" . $user['email'] . ")");

                // Set session untuk pending 2FA
                $_SESSION['pending_2fa'] = true;
                $_SESSION['temp_user_id'] = $user['id'];
                $_SESSION['temp_username'] = $user['nama_lengkap']; // Add missing temp_username
                $_SESSION['temp_user_data'] = [
                    'id' => $user['id'],
                    'nama_lengkap' => $user['nama_lengkap'],
                    'email' => $user['email'],
                    'role' => $user['role']
                ];
                $_SESSION['2fa_required'] = true;
                $_SESSION['login_stage'] = '2fa_pending';
                $_SESSION['2fa_session_start'] = time();

                error_log("✅ 2FA session variables set successfully");
                error_log("🔍 pending_2fa = true, temp_user_id = " . $user['id']);

                // Generate CSRF token untuk 2FA
                $_SESSION['csrf_token_2fa'] = bin2hex(random_bytes(32));

                // Clear login attempts
                unset($_SESSION['login_attempts']);
                unset($_SESSION['last_login_attempt']);

                // Send JSON response for AJAX
                if ($this->isAjaxRequest()) {
                    $response = [
                        'status' => 'success',
                        'message' => 'Login berhasil, mengalihkan ke verifikasi 2FA...',
                        'redirect' => base_url('req-init50-auth25')
                    ];
                    error_log("📤 Sending AJAX response: " . json_encode($response));
                    echo json_encode($response);
                } else {
                    error_log("🔄 Non-AJAX redirect to authenticator page");
                    header('Location: ' . base_url('req-init50-auth25'));
                    exit();
                }
            } else {
                error_log("🔓 No 2FA required for user ID: " . $user['id'] . " (" . $user['email'] . ")");
                // Complete login without 2FA
                $this->completeLogin($user);
            }

        } catch (Exception $e) {
            error_log("Login error: " . $e->getMessage());
            $this->sendErrorResponse('Terjadi kesalahan sistem');
        }
    }

    /**
     * Ambil data request baik dari application/x-www-form-urlencoded (POST) maupun application/json
     */
    private function getRequestData() {
        // Jika POST tidak kosong, gunakan langsung
        if (!empty($_POST)) {
            return $_POST;
        }

        // Cek jika JSON
        $contentType = $_SERVER['CONTENT_TYPE'] ?? $_SERVER['HTTP_CONTENT_TYPE'] ?? '';
        $raw = file_get_contents('php://input');
        if ($raw !== false && strlen($raw) > 0) {
            if (stripos($contentType, 'application/json') !== false || (isset($raw[0]) && ($raw[0] === '{' || $raw[0] === '['))) {
                $decoded = json_decode($raw, true);
                if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                    return $decoded;
                }
            }
        }

        return [];
    }

    private function handle2FA() {
        // CSRF Protection untuk 2FA
        if (!$this->validateCSRF('csrf_token_2fa')) {
            $this->sendErrorResponse('Token keamanan 2FA tidak valid');
            return;
        }

        // Check session validity
        if (!isset($_SESSION['pending_2fa']) || !isset($_SESSION['temp_user_id'])) {
            $this->sendErrorResponse('Sesi 2FA tidak valid');
            return;
        }

        // Check session timeout (5 minutes)
        if (isset($_SESSION['2fa_session_start']) && (time() - $_SESSION['2fa_session_start']) > 300) {
            $this->expire2FASession();
            return;
        }

        // Handle backup code
        if (isset($_POST['backup_code'])) {
            $this->handleBackupCode($_POST['backup_code']);
            return;
        }

        // Handle regular verification code
        $verificationCode = $this->sanitizeInput($_POST['verification_code'] ?? '');

        if (!$this->validate2FACode($verificationCode)) {
            $this->increment2FAAttempts();
            $this->sendErrorResponse('Kode verifikasi tidak valid');
            return;
        }

        // Simulate verification delay
        $this->addRandomDelay();

        try {
            // EMERGENCY DEBUG LOGGING
            error_log("🚨 2FA DEBUG START - User ID: " . $_SESSION['temp_user_id'] . ", Code: " . $verificationCode);

            // Direct Google Authenticator verification using real database secret
            require_once __DIR__ . '/../../../libraries/GoogleAuthenticator.php';
            require_once __DIR__ . '/../../../config/Database.php';

            $googleAuth = new GoogleAuthenticator();
            $db = Database::getInstance();

            // Get user's real 2FA secret from database
            $stmt = $db->prepare("SELECT google_2fa_secret FROM pengguna WHERE id = ? AND google_2fa_enabled = 1");
            $stmt->execute([$_SESSION['temp_user_id']]);
            $userRecord = $stmt->fetch(PDO::FETCH_ASSOC);

            error_log("🔍 Secret found: " . (!empty($userRecord['google_2fa_secret']) ? 'YES' : 'NO'));

            if (!$userRecord || empty($userRecord['google_2fa_secret'])) {
                error_log("❌ 2FA secret tidak ditemukan untuk user ID: " . $_SESSION['temp_user_id']);
                $this->sendErrorResponse('2FA secret tidak ditemukan atau tidak aktif');
                return;
            }

            // Verify Google Authenticator code with time tolerance
            $isValid = $googleAuth->verifyCode($userRecord['google_2fa_secret'], $verificationCode, 2);

            error_log("🎯 VERIFICATION RESULT: " . ($isValid ? 'VALID' : 'INVALID') . " for code: " . $verificationCode);
            error_log("🔑 Secret (first 8 chars): " . substr($userRecord['google_2fa_secret'], 0, 8));

            if ($isValid) {
                error_log("✅ Code VALID - Proceeding to complete2FALogin()");
                // Complete login
                $this->complete2FALogin();
            } else {
                error_log("❌ Code INVALID - Sending error response");
                $this->increment2FAAttempts();
                $this->sendErrorResponse('Kode verifikasi salah atau expired');
            }

        } catch (Exception $e) {
            error_log("🚨 2FA Verification EXCEPTION: " . $e->getMessage());
            $this->sendErrorResponse('Terjadi kesalahan verifikasi');
        }
    }

    private function complete2FALogin() {
        error_log("🎉 complete2FALogin() CALLED - Starting login completion");
        ensure_session_started();

        $userId = $_SESSION['temp_user_id'] ?? null;
        $userData = $_SESSION['temp_user_data'] ?? null;

        if (!$userId) {
            error_log('⚠️ complete2FALogin: temp_user_id is missing');
            $this->sendErrorResponse('Sesi 2FA tidak valid');
            return;
        }

        // Fallback: jika temp_user_data tidak tersedia (mis. sesi terputus), ambil dari DB
        if (empty($userData) || !is_array($userData)) {
            try {
                require_once __DIR__ . '/../../../config/Database.php';
                $db = Database::getInstance();
                $stmt = $db->prepare("SELECT id, nama_lengkap, email, role FROM pengguna WHERE id = ?");
                $stmt->execute([$userId]);
                $row = $stmt->fetch(PDO::FETCH_ASSOC);
                if ($row) {
                    $userData = [
                        'id' => $row['id'],
                        'nama_lengkap' => $row['nama_lengkap'] ?? '',
                        'email' => $row['email'] ?? '',
                        'role' => $row['role'] ?? 'admin'
                    ];
                    // Simpan kembali agar konsisten sampai sesi dibersihkan
                    $_SESSION['temp_user_data'] = $userData;
                    error_log('ℹ️ complete2FALogin: temp_user_data rebuilt from DB');
                } else {
                    error_log('❌ complete2FALogin: user not found in DB');
                    $this->sendErrorResponse('Data pengguna tidak ditemukan');
                    return;
                }
            } catch (Exception $e) {
                error_log('❌ complete2FALogin DB error: ' . $e->getMessage());
                $this->sendErrorResponse('Terjadi kesalahan sistem');
                return;
            }
        }

        // Update last login time in database
        $this->updateLastLogin($userId);

        // Set final login session dengan data lengkap
        $_SESSION['logged_in'] = true;
    $_SESSION['user_authenticated'] = true; // compatibility flag for Admin::set
        $_SESSION['admin_authenticated'] = true; // Add for secure-gateway.php
        $_SESSION['user_id'] = $userData['id'] ?? $userId;
        $_SESSION['user_email'] = $userData['email'] ?? '';
        $_SESSION['user_name'] = $userData['nama_lengkap'] ?? '';
        $_SESSION['user_role'] = $userData['role'] ?? 'admin';
        $_SESSION['login_time'] = time();
        $_SESSION['last_activity'] = time(); // Important for session validation
        $_SESSION['login_method'] = '2fa';
        $_SESSION['session_id'] = bin2hex(random_bytes(32));

        error_log("🔐 Session variables set: logged_in=true, user_id=" . ($_SESSION['user_id'] ?? 'unknown'));

        // Clear 2FA temporary data
        unset($_SESSION['pending_2fa']);
        unset($_SESSION['temp_user_id']);
        unset($_SESSION['temp_user_data']);
        unset($_SESSION['2fa_required']);
        unset($_SESSION['login_stage']);
        unset($_SESSION['2fa_session_start']);
        unset($_SESSION['csrf_token_2fa']);
        unset($_SESSION['2fa_attempts']);

        // Regenerate session ID for security
        session_regenerate_id(true);
        // Finalize login with redirect like completeLogin()
        $redirectUrl = base_url('set');

        if ($this->isAjaxRequest()) {
            echo json_encode([
                'status' => 'success',
                'message' => 'Login 2FA berhasil',
                'redirect' => $redirectUrl
            ]);
        } else {
            header('Location: ' . $redirectUrl);
            exit();
        }
    }

    /**
     * Handle verification using 2FA backup (recovery) code
     */
    private function handleBackupCode($backupCode) {
        // Sanitize & normalize backup code
        $backupCode = strtoupper($this->sanitizeInput($backupCode));
        $backupCode = str_replace([' ', '-'], '', $backupCode);

        if (!preg_match('/^[A-Z0-9]{8}$/', $backupCode)) {
            $this->increment2FAAttempts();
            $this->sendErrorResponse('Format kode cadangan tidak valid');
            return;
        }

        try {
            require_once __DIR__ . '/../../BMT-bu-4dM1N_x2025/models/PenggunaModel.php';
            $penggunaModel = new PenggunaModel();

            // Get user data
            $user = $penggunaModel->getById($_SESSION['temp_user_id']);

            if (!$user || empty($user['google_2fa_enabled'])) {
                $this->sendErrorResponse('2FA tidak diaktifkan untuk pengguna ini');
                return;
            }

            // Get recovery codes
            $recoveryCodes = json_decode($user['google_2fa_recovery_codes'], true) ?? [];

            // Use GoogleAuthenticator to verify recovery code
            require_once __DIR__ . '/../../../libraries/GoogleAuthenticator.php';
            $googleAuth = new GoogleAuthenticator();

            $verificationResult = $googleAuth->verifyRecoveryCode($recoveryCodes, $backupCode);

            if (!empty($verificationResult['valid'])) {
                // Update database with remaining codes
                $penggunaModel->update($_SESSION['temp_user_id'], [
                    'google_2fa_recovery_codes' => json_encode($verificationResult['remaining_codes'] ?? [])
                ]);

                // Complete login
                $this->complete2FALogin();
            } else {
                $this->increment2FAAttempts();
                $this->sendErrorResponse('Kode cadangan tidak valid atau sudah digunakan');
            }

        } catch (Exception $e) {
            error_log('Backup code verification error: ' . $e->getMessage());
            $this->sendErrorResponse('Terjadi kesalahan verifikasi kode cadangan');
        }
    }

    private function validateCSRF($tokenField = 'csrf_token') {
        // Pastikan sesi aktif dan token sesi tersedia
        ensure_session_started();
        $provided = $_POST[$tokenField] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
        // Izinkan fallback ke 'csrf_token' default jika field khusus dipakai (misal csrf_token_2fa)
        $sessionToken = $_SESSION[$tokenField] ?? ($_SESSION['csrf_token'] ?? '');
        return !empty($provided) && !empty($sessionToken) && hash_equals($sessionToken, $provided);
    }

    private function checkRateLimit() {
        $attempts = $_SESSION['login_attempts'] ?? 0;
        $lastAttempt = $_SESSION['last_login_attempt'] ?? 0;

        // Reset attempts after 15 minutes
        if (time() - $lastAttempt > 900) {
            unset($_SESSION['login_attempts']);
            unset($_SESSION['last_login_attempt']);
            return true;
        }

        return $attempts < 5;
    }

    private function incrementLoginAttempts() {
        $_SESSION['login_attempts'] = ($_SESSION['login_attempts'] ?? 0) + 1;
        $_SESSION['last_login_attempt'] = time();
    }

    private function increment2FAAttempts() {
        $_SESSION['2fa_attempts'] = ($_SESSION['2fa_attempts'] ?? 0) + 1;

        if ($_SESSION['2fa_attempts'] >= 3) {
            $this->expire2FASession();
        }
    }

    private function expire2FASession() {
        // Clear 2FA session
        unset($_SESSION['pending_2fa']);
        unset($_SESSION['temp_user_id']);
        unset($_SESSION['temp_user_data']);
        unset($_SESSION['2fa_required']);
        unset($_SESSION['login_stage']);
        unset($_SESSION['2fa_session_start']);
        unset($_SESSION['csrf_token_2fa']);
        unset($_SESSION['2fa_attempts']);

        $this->sendErrorResponse('Sesi 2FA berakhir, silakan login ulang');
    }

    private function validateLoginInput($username, $password) {
        // Demo mode: minimal validation
        $demoMode = true; // Set ke false untuk production

        if ($demoMode) {
            // Demo mode: hanya cek tidak kosong
            if (empty($username) || empty($password)) {
                return false;
            }

            // Basic length check yang lebih longgar
            if (strlen($username) > 100 || strlen($password) > 255) {
                return false;
            }

            return true;
        } else {
            // Production mode: strict validation
            // Username validation
            if (empty($username) || strlen($username) < 3 || strlen($username) > 50) {
                return false;
            }

            if (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
                return false;
            }

            // Password validation
            if (empty($password) || strlen($password) < 6 || strlen($password) > 255) {
                return false;
            }

            return true;
        }
    }

    private function validate2FACode($code) {
        return !empty($code) && preg_match('/^[0-9]{6}$/', $code);
    }

    private function sanitizeInput($input) {
        return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
    }

    private function addRandomDelay() {
        usleep(rand(100000, 500000)); // 100-500ms delay
    }

    private function isAjaxRequest() {
        return !empty($_SERVER['HTTP_X_REQUESTED_WITH']) &&
               strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
    }

    private function sendErrorResponse($message) {
        error_log("❌ sendErrorResponse() CALLED with message: " . $message);

        if ($this->isAjaxRequest()) {
            if (!headers_sent()) {
                header('Content-Type: application/json');
            }
            $attempts = $_SESSION['login_attempts'] ?? 0;
            $remaining = max(0, 5 - $attempts);

            $response = [
                'status' => 'error',
                'message' => $message,
                'attempts' => $attempts,
                'remaining' => $remaining
            ];

            error_log("🔴 Sending JSON error response: " . json_encode($response));
            echo json_encode($response);
        } else {
            // For non-AJAX requests, you might want to set an error message in session
            $_SESSION['error_message'] = $message;
            error_log("🔄 Setting session error and redirecting");
            header('Location: ' . $_SERVER['PHP_SELF']);
            exit();
        }
    }

    private function completeLogin($user) {
        // Update last login time in database
        $this->updateLastLogin($user['id']);

        // Set final login session
        $_SESSION['logged_in'] = true;
        $_SESSION['admin_authenticated'] = true; // Add for secure-gateway.php
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_email'] = $user['email'];
        $_SESSION['user_name'] = $user['nama_lengkap'];
        $_SESSION['user_role'] = $user['role'];
        $_SESSION['login_time'] = time();
        $_SESSION['login_method'] = 'password';
        $_SESSION['session_id'] = bin2hex(random_bytes(32));

        // Clear any temporary data
        unset($_SESSION['pending_2fa']);
        unset($_SESSION['temp_user_id']);
        unset($_SESSION['temp_user_data']);
        unset($_SESSION['2fa_required']);
        unset($_SESSION['login_stage']);

        // Regenerate session ID for security
        session_regenerate_id(true);

        // Determine redirect URL - always redirect to /set
        $redirectUrl = base_url('set');

        // Send success response
        if ($this->isAjaxRequest()) {
            echo json_encode([
                'status' => 'success',
                'message' => 'Login berhasil',
                'redirect' => $redirectUrl
            ]);
        } else {
            header('Location: ' . $redirectUrl);
            exit();
        }
    }

    private function updateLastLogin($userId) {
        try {
            $database = Database::getInstance();
            $conn = $database->getConnection();

            $sql = "UPDATE pengguna SET last_login = NOW() WHERE id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->execute([$userId]);

            error_log("Updated last login for user ID: $userId");
        } catch (Exception $e) {
            error_log("Error updating last login: " . $e->getMessage());
        }
    }

    /**
     * Send strict CSP and other security headers for public auth pages
     */
    private function sendSecurityHeaders() {
        // Ensure helper is available
        if (!function_exists('csp_nonce')) {
            require_once __DIR__ . '/../../../helpers/CSPHelper.php';
        }

        $nonce = csp_nonce();

        $csp = [];
        $csp[] = "default-src 'self'";
        $csp[] = "script-src 'self' 'nonce-{$nonce}'";
        $csp[] = "style-src 'self' 'nonce-{$nonce}'";
        $csp[] = "img-src 'self' data:";
        $csp[] = "font-src 'self' data:";
        $csp[] = "connect-src 'self'";
        $csp[] = "base-uri 'self'";
        $csp[] = "frame-ancestors 'none'";
        $csp[] = "upgrade-insecure-requests";

        // Join with semicolons
        $cspHeader = implode('; ', $csp);

        // Avoid duplicate header sending
        if (!headers_sent()) {
            header('Content-Security-Policy: ' . $cspHeader);
            header('X-Frame-Options: DENY');
            header('X-Content-Type-Options: nosniff');
            header('Referrer-Policy: same-origin');
            header('Permissions-Policy: geolocation=(), microphone=(), camera=()');
            // Cache-Control for auth pages
            header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
            header('Pragma: no-cache');
        }
    }
}
