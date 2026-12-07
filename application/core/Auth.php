<?php
/**
 * 🔐 AUTHENTICATION CORE - BMT BINA UMMAH
 *
 * Centralized Authentication System with Multi-Layer Security
 * Integrates with JWT, Session Management, and Role-Based Access Control
 *
 * Security Level: MAXIMUM
 * @author BMT Development Team
 * @version 2.0.0
 * @since 2025-08-06
 */

require_once __DIR__ . '/JWTAuth.php';
require_once __DIR__ . '/../config/Database.php';

class Auth {
    private static $instance = null;
    private $jwtAuth;
    private $db;
    private $currentUser = null;

    // Security Configuration
    private $sessionTimeout = 28800; // 8 hours (8 * 60 * 60)
    private $maxSessions = 3; // Max concurrent sessions per user
    private $requireHttps = false; // Set true for production

    private function __construct() {
        $this->jwtAuth = new JWTAuth();
        $this->db = Database::getInstance();

        // Start secure session
        $this->initializeSession();

        // Check session validity
        $this->validateSession();
    }

    /**
     * Singleton Pattern
     */
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Get underlying JWT manager instance
     */
    public function getJWTManager() {
        return $this->jwtAuth;
    }

    /**
     * Initialize Secure Session
     */
    private function initializeSession() {
        if (session_status() === PHP_SESSION_NONE) {
            // Configure secure session settings BEFORE starting session
            ini_set('session.cookie_httponly', 1);
            ini_set('session.cookie_secure', $this->requireHttps ? 1 : 0);
            ini_set('session.use_strict_mode', 1);
            ini_set('session.cookie_samesite', 'Lax');

            ini_set('session.gc_maxlifetime', $this->sessionTimeout);

            session_start();
        }

        // Regenerate session ID periodically for security
        if (!isset($_SESSION['last_regeneration'])) {
            $_SESSION['last_regeneration'] = time();
        } elseif (time() - $_SESSION['last_regeneration'] > 300) { // 5 minutes
            session_regenerate_id(true);
            $_SESSION['last_regeneration'] = time();
        }
    }

    /**
     * Validate Current Session
     */
    private function validateSession() {
        // Check session timeout
        if (isset($_SESSION['last_activity']) &&
            (time() - $_SESSION['last_activity']) > $this->sessionTimeout) {
            $this->destroySession();
            return;
        }

        // Update last activity
        $_SESSION['last_activity'] = time();

        // Load current user if logged in
        if (isset($_SESSION['user_id'])) {
            $this->currentUser = $this->getUserById($_SESSION['user_id']);

            // Validate user still exists and is active
            if (!$this->currentUser || $this->currentUser['status'] !== 'aktif') {
                $this->destroySession();
            }
        }
    }

    /**
     * Authenticate User (Login)
     */
    public function login($email, $password, $rememberMe = false) {
        return $this->jwtAuth->authenticate($email, $password, $rememberMe);
    }

    /**
     * Verify 2FA Code
     */
    public function verify2FA($code, $backupCode = null) {
        return $this->jwtAuth->verify2FA($code, $backupCode);
    }

    /**
     * Logout Current User
     */
    public function logout($refreshToken = null) {
        $result = $this->jwtAuth->logout($refreshToken);
        $this->destroySession();
        return $result;
    }

    /**
     * Check if user is authenticated
     */
    public function isAuthenticated() {
        return isset($_SESSION['user_id']) && $this->currentUser !== null;
    }

    /**
     * Check if user is guest (not authenticated)
     */
    public function isGuest() {
        return !$this->isAuthenticated();
    }

    /**
     * Get current authenticated user
     */
    public function user() {
        return $this->currentUser;
    }

    /**
     * Get current user ID
     */
    public function id() {
        return $this->currentUser ? $this->currentUser['id'] : null;
    }

    /**
     * Check if current user has specific role
     */
    public function hasRole($role) {
        if (!$this->currentUser) {
            return false;
        }

        if (is_array($role)) {
            return in_array($this->currentUser['role'], $role);
        }

        return $this->currentUser['role'] === $role;
    }

    /**
     * Check if current user is admin
     */
    public function isAdmin() {
        return $this->hasRole('admin');
    }

    /**
     * Check if current user is editor
     */
    public function isEditor() {
        return $this->hasRole(['admin', 'editor']);
    }

    /**
     * Require authentication - redirect if not authenticated
     */
    public function requireAuth($redirectUrl = '/req-init50-login1') {
        if ($this->isGuest()) {
            if ($this->isAjaxRequest()) {
                http_response_code(401);
                echo json_encode(['error' => 'Authentication required', 'redirect' => $redirectUrl]);
                exit();
            } else {
                header("Location: {$redirectUrl}");
                exit();
            }
        }
    }

    /**
     * Require specific role - return error if unauthorized
     */
    public function requireRole($role, $errorMessage = 'Access denied') {
        $this->requireAuth();

        if (!$this->hasRole($role)) {
            if ($this->isAjaxRequest()) {
                http_response_code(403);
                echo json_encode(['error' => $errorMessage]);
                exit();
            } else {
                http_response_code(403);
                die($errorMessage);
            }
        }
    }

    /**
     * Require admin access
     */
    public function requireAdmin() {
        $this->requireRole('admin', 'Administrator access required');
    }

    /**
     * Require editor access (admin or editor)
     */
    public function requireEditor() {
        $this->requireRole(['admin', 'editor'], 'Editor access required');
    }

    /**
     * Validate JWT Token from API requests
     */
    public function validateApiToken() {
        $token = $this->extractBearerToken();

        if (!$token) {
            return ['valid' => false, 'message' => 'Token not provided'];
        }

        $validation = $this->jwtAuth->validateToken($token);

        if ($validation['valid']) {
            // Load user from token payload
            $this->currentUser = $this->getUserById($validation['payload']['sub']);

            if (!$this->currentUser || $this->currentUser['status'] !== 'aktif') {
                return ['valid' => false, 'message' => 'User not found or inactive'];
            }
        }

        return $validation;
    }

    /**
     * Refresh JWT Token
     */
    public function refreshToken($refreshToken) {
        return $this->jwtAuth->refreshToken($refreshToken);
    }

    /**
     * Generate CSRF Token
     */
    public function generateCSRFToken() {
        if (!isset($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    /**
     * Validate CSRF Token
     */
    public function validateCSRFToken($token) {
        if (!isset($_SESSION['csrf_token'])) {
            return false;
        }

        return hash_equals($_SESSION['csrf_token'], $token);
    }

    /**
     * Require CSRF Token validation
     */
    public function requireCSRF() {
        $token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';

        if (!$this->validateCSRFToken($token)) {
            if ($this->isAjaxRequest()) {
                http_response_code(403);
                echo json_encode(['error' => 'CSRF token mismatch']);
                exit();
            } else {
                http_response_code(403);
                die('CSRF token mismatch');
            }
        }
    }

    /**
     * Check password strength
     */
    public function isStrongPassword($password) {
        // Minimum 8 characters, at least 1 letter, 1 number, 1 special character
        return preg_match('/^(?=.*[A-Za-z])(?=.*\d)(?=.*[@$!%*#?&])[A-Za-z\d@$!%*#?&]{8,}$/', $password);
    }

    /**
     * Hash password securely
     */
    public function hashPassword($password) {
        return password_hash($password, PASSWORD_ARGON2ID, [
            'memory_cost' => 65536, // 64 MB
            'time_cost' => 4,
            'threads' => 3
        ]);
    }

    /**
     * Verify password
     */
    public function verifyPassword($password, $hash) {
        return password_verify($password, $hash);
    }

    /**
     * Create new user account
     */
    public function register($userData) {
        try {
            // Validate required fields
            if (empty($userData['email']) || empty($userData['password']) || empty($userData['nama_lengkap'])) {
                return ['success' => false, 'message' => 'Data tidak lengkap'];
            }

            // Validate email format
            if (!filter_var($userData['email'], FILTER_VALIDATE_EMAIL)) {
                return ['success' => false, 'message' => 'Format email tidak valid'];
            }

            // Check password strength
            if (!$this->isStrongPassword($userData['password'])) {
                return ['success' => false, 'message' => 'Password tidak memenuhi kriteria keamanan'];
            }

            // Check if email already exists
            if ($this->getUserByEmail($userData['email'])) {
                return ['success' => false, 'message' => 'Email sudah terdaftar'];
            }

            // Hash password
            $userData['password'] = $this->hashPassword($userData['password']);

            // Set default values
            $userData['role'] = $userData['role'] ?? 'donatur';
            $userData['status'] = 'aktif';
            $userData['tanggal_dibuat'] = date('Y-m-d H:i:s');

            // Insert user
            $sql = "INSERT INTO pengguna (nama_lengkap, email, password, role, status, tanggal_dibuat) VALUES (?, ?, ?, ?, ?, ?)";
            $userId = $this->db->insert($sql, [
                $userData['nama_lengkap'],
                $userData['email'],
                $userData['password'],
                $userData['role'],
                $userData['status'],
                $userData['tanggal_dibuat']
            ]);

            if ($userId) {
                $this->logSecurityEvent('USER_REGISTERED', $userData['email']);
                return ['success' => true, 'message' => 'Registrasi berhasil', 'user_id' => $userId];
            } else {
                return ['success' => false, 'message' => 'Gagal membuat akun'];
            }

        } catch (Exception $e) {
            $this->logSecurityEvent('REGISTRATION_ERROR', $userData['email'] ?? '', $e->getMessage());
            return ['success' => false, 'message' => 'Terjadi kesalahan sistem'];
        }
    }

    /**
     * Update user profile
     */
    public function updateProfile($userData) {
        $this->requireAuth();

        try {
            $userId = $this->id();
            $allowedFields = ['nama_lengkap', 'alamat', 'nomor_whatsapp', 'foto_profil'];
            $updateData = [];

            // Filter allowed fields only
            foreach ($allowedFields as $field) {
                if (isset($userData[$field])) {
                    $updateData[$field] = $userData[$field];
                }
            }

            if (empty($updateData)) {
                return ['success' => false, 'message' => 'Tidak ada data yang diupdate'];
            }

            // Add timestamp
            $updateData['tanggal_diperbarui'] = date('Y-m-d H:i:s');

            // Build UPDATE query
            $setClause = [];
            $params = [];
            foreach ($updateData as $field => $value) {
                $setClause[] = "{$field} = ?";
                $params[] = $value;
            }
            $params[] = $userId;

            $sql = "UPDATE pengguna SET " . implode(', ', $setClause) . " WHERE id = ?";
            $affectedRows = $this->db->update($sql, $params);

            if ($affectedRows > 0) {
                // Refresh current user data
                $this->currentUser = $this->getUserById($userId);
                $this->logSecurityEvent('PROFILE_UPDATED', $this->currentUser['email']);
                return ['success' => true, 'message' => 'Profil berhasil diupdate'];
            } else {
                return ['success' => false, 'message' => 'Tidak ada perubahan data'];
            }

        } catch (Exception $e) {
            $this->logSecurityEvent('PROFILE_UPDATE_ERROR', $this->currentUser['email'] ?? '', $e->getMessage());
            return ['success' => false, 'message' => 'Gagal mengupdate profil'];
        }
    }

    /**
     * Change password
     */
    public function changePassword($oldPassword, $newPassword) {
        $this->requireAuth();

        try {
            $user = $this->currentUser;

            // Verify old password
            if (!$this->verifyPassword($oldPassword, $user['password'])) {
                return ['success' => false, 'message' => 'Password lama salah'];
            }

            // Check new password strength
            if (!$this->isStrongPassword($newPassword)) {
                return ['success' => false, 'message' => 'Password baru tidak memenuhi kriteria keamanan'];
            }

            // Hash new password
            $hashedPassword = $this->hashPassword($newPassword);

            // Update password
            $sql = "UPDATE pengguna SET password = ?, tanggal_diperbarui = ? WHERE id = ?";
            $affectedRows = $this->db->update($sql, [$hashedPassword, date('Y-m-d H:i:s'), $user['id']]);

            if ($affectedRows > 0) {
                $this->logSecurityEvent('PASSWORD_CHANGED', $user['email']);
                return ['success' => true, 'message' => 'Password berhasil diubah'];
            } else {
                return ['success' => false, 'message' => 'Gagal mengubah password'];
            }

        } catch (Exception $e) {
            $this->logSecurityEvent('PASSWORD_CHANGE_ERROR', $this->currentUser['email'] ?? '', $e->getMessage());
            return ['success' => false, 'message' => 'Terjadi kesalahan sistem'];
        }
    }

    /**
     * Get User by Email
     */
    private function getUserByEmail($email) {
        $sql = "SELECT * FROM pengguna WHERE email = ? LIMIT 1";
        $result = $this->db->query($sql, [$email]);
        return $result ? $result[0] : null;
    }

    /**
     * Get User by ID
     */
    private function getUserById($id) {
        $sql = "SELECT * FROM pengguna WHERE id = ? LIMIT 1";
        $result = $this->db->query($sql, [$id]);
        return $result ? $result[0] : null;
    }

    /**
     * Extract Bearer Token from Authorization header
     */
    private function extractBearerToken() {
        // Safely get headers (not always available depending on SAPI)
        $headers = function_exists('getallheaders') ? getallheaders() : [];

        // 1) Try standard Authorization header (case-insensitive)
        $authHeader = null;
        if (isset($headers['Authorization'])) {
            $authHeader = $headers['Authorization'];
        } elseif (isset($headers['authorization'])) {
            $authHeader = $headers['authorization'];
        }

        if ($authHeader && preg_match('/Bearer\s+(\S+)/i', $authHeader, $matches)) {
            return $matches[1];
        }

        // 2) Fallback for environments where Authorization is in $_SERVER
        if (!empty($_SERVER['HTTP_AUTHORIZATION']) && preg_match('/Bearer\s+(\S+)/i', $_SERVER['HTTP_AUTHORIZATION'], $m2)) {
            return $m2[1];
        }
        if (!empty($_SERVER['REDIRECT_HTTP_AUTHORIZATION']) && preg_match('/Bearer\s+(\S+)/i', $_SERVER['REDIRECT_HTTP_AUTHORIZATION'], $m3)) {
            return $m3[1];
        }

        // 3) Fallback: token in URL parameter (less secure; kept for compatibility)
        if (isset($_GET['token']) && is_string($_GET['token']) && $_GET['token'] !== '') {
            return $_GET['token'];
        }

        // 4) Optional fallback: token in cookie (aligns with frontend storing auth_token)
        if (!empty($_COOKIE['auth_token'])) {
            return $_COOKIE['auth_token'];
        }

        return null;
    }

    /**
     * Check if request is AJAX
     */
    private function isAjaxRequest() {
        return isset($_SERVER['HTTP_X_REQUESTED_WITH']) &&
               strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
    }

    /**
     * Destroy current session
     */
    private function destroySession() {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_unset();
            session_destroy();
        }
        $this->currentUser = null;
    }

    /**
     * Log Security Events
     */
    private function logSecurityEvent($event, $email, $details = '') {
        $logEntry = [
            'timestamp' => date('Y-m-d H:i:s'),
            'event' => $event,
            'email' => $email,
            'ip' => $_SERVER['REMOTE_ADDR'] ?? 'CLI',
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'CLI',
            'session_id' => session_id(),
            'details' => $details
        ];

        $logFile = __DIR__ . '/../../logs/auth.log';
        if (!file_exists(dirname($logFile))) {
            mkdir(dirname($logFile), 0755, true);
        }

        file_put_contents($logFile, json_encode($logEntry) . "\n", FILE_APPEND | LOCK_EX);
    }
}