<?php
/**
 * 🛡️ API AUTHENTICATION MIDDLEWARE - BMT BINA UMMAH
 *
 * Secure API request validation and authentication
 * Handles JWT validation, rate limiting, and security headers
 *
 * Security Level: MAXIMUM
 * @author BMT Development Team
 * @version 2.0.0
 * @since 2025-08-06
 */

require_once __DIR__ . '/../../../application/core/Auth.php';

class ApiAuth {
    private $auth;
    private $rateLimitStore = [];

    // Security Configuration
    private $maxRequestsPerMinute = 60;
    private $maxRequestsPerHour = 1000;
    private $allowedOrigins = [];

    public function __construct() {
        // Ensure session started for rate limiting persistence
        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }
        $this->auth = Auth::getInstance();
        $this->setupSecurityHeaders();
        // Initialize in-memory mirror from session bucket if available
        if (isset($_SESSION['__api_rate_limit']) && is_array($_SESSION['__api_rate_limit'])) {
            $this->rateLimitStore = $_SESSION['__api_rate_limit'];
        }
    }

    /**
     * Setup Security Headers
     */
    private function setupSecurityHeaders() {
        // Build dynamic allowed origins (root-safe)
        $this->allowedOrigins = $this->getAllowedOrigins();
        // CORS Headers
        $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
        if ($origin && in_array($origin, $this->allowedOrigins, true)) {
            header("Access-Control-Allow-Origin: $origin");
            header('Vary: Origin');
        }

        header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With, X-CSRF-Token');
        header('Access-Control-Allow-Credentials: true');

        // Security Headers
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: DENY');
        header('X-XSS-Protection: 1; mode=block');
        header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
        header('Content-Security-Policy: default-src \'self\'');

        // API Response Headers
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-cache, no-store, must-revalidate');
        header('Pragma: no-cache');
        header('Expires: 0');
    }

    /**
     * Determine allowed CORS origins based on current host and optional env override
     */
    private function getAllowedOrigins() {
        $origins = [];
        // Allow localhost for development
        $origins[] = 'http://localhost';
        $origins[] = 'http://127.0.0.1';

        // Respect reverse proxy headers
        $proto = (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']))
            ? $_SERVER['HTTP_X_FORWARDED_PROTO']
            : ((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http');
        $host = $_SERVER['HTTP_X_FORWARDED_HOST'] ?? ($_SERVER['HTTP_HOST'] ?? '');
        if ($host) {
            $current = $proto . '://' . $host;
            $origins[] = $current;
            // Also add bare host without port for safety if a port is present
            if (strpos($host, ':') !== false) {
                $origins[] = $proto . '://' . explode(':', $host)[0];
            }
        }

        // Optional environment override: comma-separated list
        $env = getenv('ALLOWED_ORIGINS');
        if ($env) {
            foreach (explode(',', $env) as $o) {
                $o = trim($o);
                if ($o) $origins[] = $o;
            }
        }

        // Unique and return
        return array_values(array_unique($origins));
    }

    /**
     * Handle Preflight OPTIONS Request
     */
    public function handlePreflight() {
        if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
            http_response_code(204);
            exit();
        }
    }

    /**
     * Validate API Request
     */
    public function validateRequest($requiredAuth = true, $requiredRole = null) {
        try {
            // Handle preflight
            $this->handlePreflight();

            // Rate limiting
            if (!$this->checkRateLimit()) {
                return $this->errorResponse('Rate limit exceeded', 429);
            }

            // Validate request method
            if (!in_array($_SERVER['REQUEST_METHOD'], ['GET', 'POST', 'PUT', 'DELETE', 'PATCH'])) {
                return $this->errorResponse('Method not allowed', 405);
            }

            // Check if authentication is required
            if (!$requiredAuth) {
                // Only validate, do not emit a response to avoid terminating downstream handlers
                return true;
            }

            // Validate JWT token
            $tokenValidation = $this->auth->validateApiToken();

            if (!$tokenValidation['valid']) {
                return $this->errorResponse($tokenValidation['message'], 401);
            }

            // Check required role
            if ($requiredRole && !$this->auth->hasRole($requiredRole)) {
                return $this->errorResponse('Insufficient permissions', 403);
            }

            // Log API access
            $this->logApiAccess();

            // Validation passed successfully; do not send a response here
            // so the caller can continue processing (e.g., DB inserts)
            return true;

        } catch (Exception $e) {
            $this->logApiError('REQUEST_VALIDATION_ERROR', $e->getMessage());
            return $this->errorResponse('Validation error', 500);
        }
    }

    /**
     * Rate Limiting Check
     */
    private function checkRateLimit() {
        $clientId = $this->getClientId();
        $currentTime = time();

        // Use session-backed storage to persist counters per client
        if (!isset($_SESSION['__api_rate_limit'])) {
            $_SESSION['__api_rate_limit'] = [];
        }
        if (!isset($_SESSION['__api_rate_limit'][$clientId])) {
            $_SESSION['__api_rate_limit'][$clientId] = [
                'requests_per_minute' => [],
                'requests_per_hour' => []
            ];
        }

        // Reference session bucket
        $clientData = &$_SESSION['__api_rate_limit'][$clientId];

        // Clean old entries
        $clientData['requests_per_minute'] = array_values(array_filter(
            $clientData['requests_per_minute'],
            function($timestamp) use ($currentTime) { return ($currentTime - $timestamp) < 60; }
        ));
        $clientData['requests_per_hour'] = array_values(array_filter(
            $clientData['requests_per_hour'],
            function($timestamp) use ($currentTime) { return ($currentTime - $timestamp) < 3600; }
        ));

        // Check limits
        if (count($clientData['requests_per_minute']) >= $this->maxRequestsPerMinute) {
            return false;
        }
        if (count($clientData['requests_per_hour']) >= $this->maxRequestsPerHour) {
            return false;
        }

        // Add current request
        $clientData['requests_per_minute'][] = $currentTime;
        $clientData['requests_per_hour'][] = $currentTime;

        // Mirror back to in-memory store (optional)
        $this->rateLimitStore[$clientId] = $clientData;

        return true;
    }

    /**
     * Get Client ID for rate limiting
     */
    private function getClientId() {
        $factors = [
            $_SERVER['REMOTE_ADDR'] ?? 'unknown',
            $_SERVER['HTTP_USER_AGENT'] ?? 'unknown',
            $this->auth->id() ?? 'guest'
        ];

        return hash('sha256', implode('|', $factors));
    }

    /**
     * Validate Input Data
     */
    public function validateInput($data, $rules) {
        $errors = [];

        foreach ($rules as $field => $rule) {
            $value = $data[$field] ?? null;

            // Required validation
            if (isset($rule['required']) && $rule['required'] && empty($value)) {
                $errors[$field] = "Field {$field} is required";
                continue;
            }

            // Skip further validation if field is empty and not required
            if (empty($value)) {
                continue;
            }

            // Type validation
            if (isset($rule['type'])) {
                switch ($rule['type']) {
                    case 'email':
                        if (!filter_var($value, FILTER_VALIDATE_EMAIL)) {
                            $errors[$field] = "Field {$field} must be a valid email";
                        }
                        break;

                    case 'int':
                        if (!filter_var($value, FILTER_VALIDATE_INT)) {
                            $errors[$field] = "Field {$field} must be an integer";
                        }
                        break;

                    case 'float':
                        if (!filter_var($value, FILTER_VALIDATE_FLOAT)) {
                            $errors[$field] = "Field {$field} must be a number";
                        }
                        break;

                    case 'string':
                        if (!is_string($value)) {
                            $errors[$field] = "Field {$field} must be a string";
                        }
                        break;
                }
            }

            // Length validation
            if (isset($rule['min_length']) && strlen($value) < $rule['min_length']) {
                $errors[$field] = "Field {$field} must be at least {$rule['min_length']} characters";
            }

            if (isset($rule['max_length']) && strlen($value) > $rule['max_length']) {
                $errors[$field] = "Field {$field} must not exceed {$rule['max_length']} characters";
            }

            // Range validation for numbers
            if (isset($rule['min']) && is_numeric($value) && $value < $rule['min']) {
                $errors[$field] = "Field {$field} must be at least {$rule['min']}";
            }

            if (isset($rule['max']) && is_numeric($value) && $value > $rule['max']) {
                $errors[$field] = "Field {$field} must not exceed {$rule['max']}";
            }

            // Pattern validation
            if (isset($rule['pattern']) && !preg_match($rule['pattern'], $value)) {
                $errors[$field] = "Field {$field} format is invalid";
            }

            // Custom validation
            if (isset($rule['custom']) && is_callable($rule['custom'])) {
                $customResult = $rule['custom']($value);
                if ($customResult !== true) {
                    $errors[$field] = $customResult;
                }
            }
        }

        return empty($errors) ? true : $errors;
    }

    /**
     * Sanitize Input Data
     */
    public function sanitizeInput($data) {
        if (is_array($data)) {
            return array_map([$this, 'sanitizeInput'], $data);
        }

        if (is_string($data)) {
            return trim(htmlspecialchars($data, ENT_QUOTES, 'UTF-8'));
        }

        return $data;
    }

    /**
     * Get JSON Input
     */
    public function getJsonInput() {
        $input = file_get_contents('php://input');
        $data = json_decode($input, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new Exception('Invalid JSON input');
        }

        return $this->sanitizeInput($data);
    }

    /**
     * Success Response
     */
    public function successResponse($data = [], $message = 'Success', $statusCode = 200) {
        http_response_code($statusCode);

        $response = [
            'success' => true,
            'message' => $message,
            'data' => $data,
            'timestamp' => date('Y-m-d H:i:s'),
            'request_id' => $this->generateRequestId()
        ];

        echo json_encode($response, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        exit();
    }

    /**
     * Error Response
     */
    public function errorResponse($message = 'Error', $statusCode = 400, $errors = []) {
        http_response_code($statusCode);

        $response = [
            'success' => false,
            'message' => $message,
            'errors' => $errors,
            'timestamp' => date('Y-m-d H:i:s'),
            'request_id' => $this->generateRequestId()
        ];

        echo json_encode($response, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        exit();
    }

    /**
     * Paginated Response
     */
    public function paginatedResponse($data, $total, $page, $perPage, $message = 'Success') {
        $lastPage = ceil($total / $perPage);

        $response = [
            'success' => true,
            'message' => $message,
            'data' => $data,
            'pagination' => [
                'current_page' => (int)$page,
                'per_page' => (int)$perPage,
                'total' => (int)$total,
                'last_page' => (int)$lastPage,
                'from' => (($page - 1) * $perPage) + 1,
                'to' => min($page * $perPage, $total)
            ],
            'timestamp' => date('Y-m-d H:i:s'),
            'request_id' => $this->generateRequestId()
        ];

        echo json_encode($response, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        exit();
    }

    /**
     * Generate unique request ID
     */
    private function generateRequestId() {
        return substr(hash('sha256', uniqid() . microtime()), 0, 16);
    }

    /**
     * Log API Access
     */
    private function logApiAccess() {
        $logEntry = [
            'timestamp' => date('Y-m-d H:i:s'),
            'method' => $_SERVER['REQUEST_METHOD'],
            'endpoint' => $_SERVER['REQUEST_URI'],
            'user_id' => $this->auth->id(),
            'ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown',
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'unknown',
            'request_size' => $_SERVER['CONTENT_LENGTH'] ?? 0
        ];

        $this->writeLog('api_access.log', $logEntry);
    }

    /**
     * Log API Errors
     */
    private function logApiError($type, $message) {
        $logEntry = [
            'timestamp' => date('Y-m-d H:i:s'),
            'type' => $type,
            'message' => $message,
            'method' => $_SERVER['REQUEST_METHOD'],
            'endpoint' => $_SERVER['REQUEST_URI'],
            'user_id' => $this->auth->id(),
            'ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown'
        ];

        $this->writeLog('api_errors.log', $logEntry);
    }

    /**
     * Write Log Entry
     */
    private function writeLog($filename, $data) {
        $logFile = __DIR__ . '/../logs/' . $filename;

        if (!file_exists(dirname($logFile))) {
            mkdir(dirname($logFile), 0755, true);
        }

        file_put_contents($logFile, json_encode($data) . "\n", FILE_APPEND | LOCK_EX);
    }

    /**
     * Get current user info for API response
     */
    public function getCurrentUser() {
        $user = $this->auth->user();

        if (!$user) {
            return null;
        }

        // Remove sensitive information
        unset($user['password']);

        return $user;
    }
}
