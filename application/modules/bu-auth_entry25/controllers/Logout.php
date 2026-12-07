<?php
/**
 * 🚪 LOGOUT CONTROLLER - BMT BINA UMMAH
 *
 * Centralized logout system for all authentication methods
 * Handles session cleanup, security logging, and proper redirects
 *
 * @author BMT Development Team
 * @version 1.0.0
 * @since 2025-08-08
 */

require_once __DIR__ . '/../../../core/Controller.php';
require_once __DIR__ . '/../../../helpers/SessionHelper.php';

class Logout extends Controller {

    public function index() {
        // Start session if not already started (DRY)
        ensure_session_started();

        // Log logout attempt for security
        $this->logLogoutAttempt();

        // Perform comprehensive logout
        $this->performLogout();

        // Redirect to login with success message
        $this->redirectToLogin();
    }

    /**
     * Log logout attempt for security monitoring
     */
    private function logLogoutAttempt() {
        $userId = $_SESSION['user_id'] ?? 'unknown';
        $userEmail = $_SESSION['user_email'] ?? 'unknown';
        $loginMethod = $_SESSION['login_method'] ?? 'unknown';
        $sessionId = $_SESSION['session_id'] ?? 'unknown';
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? 'unknown';

        $logMessage = sprintf(
            "[LOGOUT] User ID: %s | Email: %s | Method: %s | Session: %s | IP: %s | User-Agent: %s",
            $userId,
            $userEmail,
            $loginMethod,
            substr($sessionId, 0, 8) . '...',
            $ip,
            substr($userAgent, 0, 100)
        );

        error_log($logMessage);
    }

    /**
     * Perform comprehensive logout cleanup
     */
    private function performLogout() {
        // Store user info for final cleanup
        $userId = $_SESSION['user_id'] ?? null;

        // Destroy the session completely (DRY via helper)
        secure_session_destroy();

        // Update last logout time in database (optional)
        if ($userId) {
            $this->updateLastLogout($userId);
        }

        // Clear any authentication tokens/cookies
        $this->clearAuthenticationTokens();
    }

    /**
     * Update last logout time in database
     */
    private function updateLastLogout($userId) {
        try {
            require_once __DIR__ . '/../../../config/Database.php';
            $db = Database::getInstance();

            $stmt = $db->prepare("UPDATE pengguna SET last_logout = NOW() WHERE id = ?");
            $stmt->execute([$userId]);

            error_log("Updated last logout for user ID: $userId");
        } catch (Exception $e) {
            error_log("Error updating last logout: " . $e->getMessage());
        }
    }

    /**
     * Clear any authentication tokens or cookies
     */
    private function clearAuthenticationTokens() {
        // Clear remember me cookies if they exist
        $cookiesToClear = [
            'remember_token',
            'auth_token',
            'admin_token',
            'bmtbina_remember',
            'PHPSESSID'
        ];

        foreach ($cookiesToClear as $cookieName) {
            if (isset($_COOKIE[$cookieName])) {
                setcookie($cookieName, '', time() - 3600, '/');
                setcookie($cookieName, '', time() - 3600, '/', $_SERVER['HTTP_HOST']);
            }
        }
    }

    /**
     * Redirect to login page with success message
     */
    private function redirectToLogin() {
        // Start fresh session for success message
        ensure_session_started();
        session_regenerate_secure();

        // Set logout success message
        $_SESSION['success_message'] = 'Anda telah berhasil logout dari sistem';
        $_SESSION['logout_success'] = true;

        // Set security headers
        header('Cache-Control: no-cache, no-store, must-revalidate');
        header('Pragma: no-cache');
        header('Expires: 0');
        header('X-Frame-Options: DENY');
        header('X-Content-Type-Options: nosniff');

        // Handle AJAX requests
        if ($this->isAjaxRequest()) {
            header('Content-Type: application/json');
            echo json_encode([
                'success' => true,
                'message' => 'Logout berhasil',
                'redirect' => base_url('req-init50-login1')
            ]);
            exit();
        }

        // Regular redirect with cache buster
        $redirectUrl = base_url('req-init50-login1') . '?t=' . time();
        header('Location: ' . $redirectUrl);
        exit();
    }

    /**
     * Check if request is AJAX
     */
    private function isAjaxRequest() {
        return !empty($_SERVER['HTTP_X_REQUESTED_WITH']) &&
               strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
    }

    /**
     * Force logout for security purposes (called from external)
     */
    public function forceLogout($reason = 'Security violation') {
        ensure_session_started();

        // Log security event
        $userId = $_SESSION['user_id'] ?? 'unknown';
        error_log("FORCE LOGOUT - User ID: $userId | Reason: $reason | IP: " . ($_SERVER['REMOTE_ADDR'] ?? 'unknown'));

        // Clear session
        $this->performLogout();

        // Redirect with security message
        ensure_session_started();
        $_SESSION['security_message'] = 'Sesi Anda telah berakhir karena alasan keamanan';

        header('Location: ' . base_url('req-init50-login1?security=1'));
        exit();
    }

    /**
     * Session timeout logout
     */
    public function timeoutLogout() {
        ensure_session_started();

        $this->logLogoutAttempt();
        $this->performLogout();

        // Start fresh session for timeout message
        ensure_session_started();
        $_SESSION['timeout_message'] = 'Sesi Anda telah berakhir karena tidak aktif';

        header('Location: ' . base_url('req-init50-login1?timeout=1'));
        exit();
    }
}
?>
