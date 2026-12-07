<?php
/**
 * 🔐 2FA AUTHENTICATION CONTROLLER - BMT BINA UMMAH
 *
 * Handles Google Authenticator verification process
 *
 * @author BMT Development Team
 * @version 1.0.0
 * @since 2025-08-07
 */

require_once __DIR__ . '/../../core/Controller.php';
require_once __DIR__ . '/../../helpers/UrlHelper.php';
require_once __DIR__ . '/../../../libraries/GoogleAuthenticator.php';

class AuthController extends Controller {

    private $googleAuth;

    public function __construct() {
        $this->googleAuth = new GoogleAuthenticator();

        if (session_status() == PHP_SESSION_NONE) {
            session_start();
        }
    }

    /**
     * Show 2FA verification page
     */
    public function verify2FA() {
        // Debug logging dengan header info
        error_log("2FA DEBUG: verify2FA called");
        error_log("2FA DEBUG: REQUEST_METHOD = " . $_SERVER['REQUEST_METHOD']);
        error_log("2FA DEBUG: REQUEST_URI = " . $_SERVER['REQUEST_URI']);
        error_log("2FA DEBUG: HTTP_X_REQUESTED_WITH = " . ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? 'NOT_SET'));
        error_log("2FA DEBUG: Content-Type header = " . ($_SERVER['CONTENT_TYPE'] ?? 'NOT_SET'));
        error_log("2FA DEBUG: pending_2fa = " . (isset($_SESSION['pending_2fa']) ? 'YES' : 'NO'));
        error_log("2FA DEBUG: temp_user_id = " . (isset($_SESSION['temp_user_id']) ? $_SESSION['temp_user_id'] : 'NO'));
        error_log("2FA DEBUG: user_id = " . (isset($_SESSION['user_id']) ? $_SESSION['user_id'] : 'NO'));

        // Check if user is in pending 2FA state
        if (!isset($_SESSION['pending_2fa']) || !isset($_SESSION['temp_user_id'])) {
            if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && $_SERVER['HTTP_X_REQUESTED_WITH'] === 'XMLHttpRequest') {
                header('Content-Type: application/json');
                http_response_code(400);
                echo json_encode([
                    'success' => false,
                    'message' => '2FA session expired, please login again',
                    'redirect' => base_url('req-init50-login1')
                ]);
                exit();
            }

            header('Location: ' . base_url('req-init50-login1'));
            exit();
        }

        // Handle POST request (2FA verification)
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->handle2FAVerification();
            return;
        }

        // Show 2FA page
        include __DIR__ . '/../views/authenticator.php';
    }

    /**
     * Handle 2FA verification
     */
    private function handle2FAVerification() {
        try {
            // Debug logging
            error_log("2FA DEBUG: handle2FAVerification called");
            error_log("2FA DEBUG: POST data = " . json_encode($_POST));
            error_log("2FA DEBUG: csrf_token_2fa in POST = " . ($_POST['csrf_token_2fa'] ?? 'NONE'));
            error_log("2FA DEBUG: csrf_token_2fa in SESSION = " . ($_SESSION['csrf_token_2fa'] ?? 'NONE'));

            // CSRF Protection
            if (!isset($_POST['csrf_token_2fa']) || $_POST['csrf_token_2fa'] !== $_SESSION['csrf_token_2fa']) {
                throw new Exception('Invalid CSRF token');
            }

            $userId = $_SESSION['temp_user_id'];
            $code = $_POST['verification_code'] ?? '';
            $backupCode = $_POST['backup_code'] ?? '';

            error_log("2FA DEBUG: userId = $userId, code = $code");

            // Get user data
            require_once __DIR__ . '/../../BMT-bu-4dM1N_x2025/models/PenggunaModel.php';
            $penggunaModel = new PenggunaModel();
            $user = $penggunaModel->getById($userId);

            error_log("2FA DEBUG: User data = " . print_r($user, true));

            if (!$user || !$user['google_2fa_enabled']) {
                error_log("2FA DEBUG: 2FA not enabled for user. Enabled status: " . ($user['google_2fa_enabled'] ?? 'NULL'));
                throw new Exception('2FA not enabled for this user');
            }

            if (empty($user['google_2fa_secret'])) {
                error_log("2FA DEBUG: User has no 2FA secret");
                throw new Exception('2FA secret not found for this user');
            }

            error_log("2FA DEBUG: Using user's 2FA secret: " . substr($user['google_2fa_secret'], 0, 10) . "...");

            $isValid = false;

            // Verify regular 2FA code
            if (!empty($code)) {
                $isValid = $this->googleAuth->verifyCode($user['google_2fa_secret'], $code);
            }
            // Verify backup code
            elseif (!empty($backupCode)) {
                $isValid = $this->verifyBackupCode($userId, $backupCode, $penggunaModel);
            }

            if ($isValid) {
                // 2FA verification successful
                $this->complete2FALogin($user);
            } else {
                // Track failed attempts
                $_SESSION['2fa_attempts'] = ($_SESSION['2fa_attempts'] ?? 0) + 1;

                if ($_SESSION['2fa_attempts'] >= 3) {
                    // Too many failed attempts
                    $this->lockoutUser($userId);
                }

                throw new Exception('Invalid verification code');
            }

        } catch (Exception $e) {
            $this->handle2FAError($e->getMessage());
        }
    }

    /**
     * Verify backup recovery code
     */
    private function verifyBackupCode($userId, $inputCode, $penggunaModel) {
        $user = $penggunaModel->getById($userId);
        $recoveryCodes = json_decode($user['google_2fa_recovery_codes'], true) ?? [];

        $inputCode = strtoupper(trim($inputCode));

        if (in_array($inputCode, $recoveryCodes)) {
            // Remove used code
            $recoveryCodes = array_diff($recoveryCodes, [$inputCode]);

            // Update database
            $penggunaModel->update($userId, [
                'google_2fa_recovery_codes' => json_encode(array_values($recoveryCodes))
            ]);

            return true;
        }

        return false;
    }

    /**
     * Complete 2FA login process
     */
    private function complete2FALogin($user) {
        // Clear 2FA session data
        unset($_SESSION['pending_2fa']);
        unset($_SESSION['temp_user_id']);
        unset($_SESSION['temp_username']);
        unset($_SESSION['2fa_attempts']);
        unset($_SESSION['csrf_token_2fa']);

        // Set authenticated session
        $_SESSION['logged_in'] = true;
    $_SESSION['user_authenticated'] = true; // ensure compatibility for Admin::set
        // Ensure admin flag is set so secure-asset.php allows access
        $_SESSION['admin_authenticated'] = true;
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_name'] = $user['nama_lengkap'];
        $_SESSION['user_email'] = $user['email'];
        $_SESSION['user_role'] = $user['role'];
        $_SESSION['login_time'] = time();
        $_SESSION['last_activity'] = time();
        $_SESSION['login_method'] = '2fa';
        // Anti fixation: regenerate a random app session token (in addition to PHP session id)
        $_SESSION['session_id'] = bin2hex(random_bytes(32));

        // Regenerate PHP session id for security
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }

        // Update last login
        require_once __DIR__ . '/../../BMT-bu-4dM1N_x2025/models/PenggunaModel.php';
        $penggunaModel = new PenggunaModel();
        $penggunaModel->update($user['id'], [
            'tanggal_login_terakhir' => date('Y-m-d H:i:s')
        ]);

        // AJAX response
        if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && $_SERVER['HTTP_X_REQUESTED_WITH'] === 'XMLHttpRequest') {
            header('Content-Type: application/json');
            echo json_encode([
                'success' => true,
                'message' => 'Verifikasi berhasil',
                'redirect' => base_url('set')
            ]);
            exit();
        }

        // Regular redirect
        header('Location: ' . base_url('set'));
        exit();
    }

    /**
     * Handle 2FA verification error
     */
    private function handle2FAError($message) {
        if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && $_SERVER['HTTP_X_REQUESTED_WITH'] === 'XMLHttpRequest') {
            header('Content-Type: application/json');
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'message' => $message,
                'attempts' => $_SESSION['2fa_attempts'] ?? 0
            ]);
            exit();
        }

        // For regular form submission, set error message and reload page
        $_SESSION['2fa_error'] = $message;
        header('Location: ' . $_SERVER['REQUEST_URI']);
        exit();
    }

    /**
     * Lockout user after too many failed attempts
     */
    private function lockoutUser($userId) {
        // Clear session
        session_destroy();

        // Log security event
        error_log("2FA: User ID $userId locked out after multiple failed attempts from IP: " . $_SERVER['REMOTE_ADDR']);

        // Redirect to login with lockout message
        header('Location: ' . base_url('req-init50-login1?error=2fa_lockout'));
        exit();
    }
}
?>
