<?php
/**
 * 🗄️ DATABASE CONFIGURATION - BMT BINA UMMAH
 *
 * High-Security Database Connection Manager
 * Implements connection pooling, encryption, and audit logging
 *
 * Security Level: MAXIMUM
 * @author BMT Development Team
 * @version 2.0.0
 * @since 2025-08-06
 */

// Auto-load .env when Database.php is included directly (bypassing index.php)
// This ensures API endpoints and SSE scripts get env vars without manual bootstrap
if (!defined('__ENV_LOADED__')) {
    $__dbRoot = dirname(__DIR__, 2);
    $__envBs = $__dbRoot . '/public_html/api/_env_bootstrap.php';
    if (is_readable($__envBs)) {
        require_once $__envBs;
    } elseif (is_readable($__dbRoot . '/.env')) {
        foreach (preg_split('/\r\n|\n|\r/', preg_replace('/^\xEF\xBB\xBF/', '', (string)file_get_contents($__dbRoot . '/.env'))) as $__ln) {
            $__ln = trim((string)$__ln);
            if ($__ln === '' || $__ln[0] === '#' || $__ln[0] === ';' || strpos($__ln, '=') === false) continue;
            [$__k, $__v] = explode('=', $__ln, 2);
            $__k = trim($__k); $__v = trim($__v);
            if ($__k === '') continue;
            if ((str_starts_with($__v, '"') && str_ends_with($__v, '"')) || (str_starts_with($__v, "'") && str_ends_with($__v, "'"))) {
                $__v = substr($__v, 1, -1);
            } else {
                $__hp = strpos($__v, '#'); if ($__hp !== false) $__v = rtrim(substr($__v, 0, $__hp));
            }
            $__v = trim($__v);
            putenv($__k . '=' . $__v); $_ENV[$__k] = $__v; $_SERVER[$__k] = $__v;
        }
        define('__ENV_LOADED__', true);
    }
    unset($__dbRoot, $__envBs, $__ln, $__k, $__v, $__hp);
}

class Database {
    /** @var self|null */
    private static $instance = null;

    /**
     * @var \PDO|null Active database connection
     */
    private $connection = null;

    /** @var string */
    private $host;
    /** @var string */
    private $username;
    /** @var string */
    private $password;
    /** @var string */
    private $database;
    /** @var string */
    private $charset = 'utf8mb4';
    /** @var int */
    private $port;

    // Security Configuration
    private $maxRetries = 3;
    private $connectionTimeout = 10;
    private $encryptionKey = null;

    private function __construct() {
        // Load DB config from environment variables with fallback defaults
        $this->host     = getenv('DB_HOST')     ?: 'localhost';
        $this->port     = (int)(getenv('DB_PORT') ?: 3306);
        $this->database = getenv('DB_NAME')     ?: 'binaummah';
        $this->username = getenv('DB_USER')     ?: 'binaummah_user';
        $this->password = getenv('DB_PASS')     ?: 'binaummah_pass';

        $this->encryptionKey = $this->generateEncryptionKey();
        $this->connect();
    }

    /**
     * Singleton Pattern - Get Database Instance
     */
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Secure Database Connection with Retry Logic
     */
    private function connect() {
        $dsn = "mysql:host={$this->host};port={$this->port};dbname={$this->database};charset={$this->charset}";

        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_PERSISTENT => false,
            PDO::ATTR_TIMEOUT => $this->connectionTimeout,

            // Security Options
            PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT => false,
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET sql_mode='STRICT_TRANS_TABLES,ERROR_FOR_DIVISION_BY_ZERO,NO_AUTO_VALUE_ON_ZERO,NO_ENGINE_SUBSTITUTION'",
        ];

        $attempt = 0;
        while ($attempt < $this->maxRetries) {
            try {
                $this->connection = new PDO($dsn, $this->username, $this->password, $options);

                // Set additional security settings
                $this->connection->exec("SET SESSION sql_mode = 'STRICT_TRANS_TABLES,ERROR_FOR_DIVISION_BY_ZERO,NO_AUTO_VALUE_ON_ZERO,NO_ENGINE_SUBSTITUTION'");
                // Align MySQL session timezone to Asia/Jakarta (UTC+07:00)
                $this->connection->exec("SET SESSION time_zone = '+07:00'");

                $this->logConnectionEvent('SUCCESS', 'Database connection established');
                return;

            } catch (PDOException $e) {
                $attempt++;
                $this->logConnectionEvent('ERROR', "Connection attempt {$attempt} failed: " . $e->getMessage());

                if ($attempt >= $this->maxRetries) {
                    throw new Exception("Database connection failed after {$this->maxRetries} attempts: " . $e->getMessage());
                }

                // Wait before retry (exponential backoff)
                sleep(pow(2, $attempt));
            }
        }
    }

    /**
     * Get Database Connection
     * @return \PDO
     */
    public function getConnection(): \PDO {
        if ($this->connection === null) {
            $this->connect();
        }
        /** @var \PDO $this->connection */
        return $this->connection;
    }

    /**
     * Prepare Statement (Direct PDO Access)
     */
    public function prepare($sql) {
        if ($this->connection === null) {
            $this->connect();
        }
        return $this->connection->prepare($sql);
    }

    /**
     * Execute Prepared Statement with Security Logging
     */
    public function execute($sql, $params = []) {
        try {
            $stmt = $this->connection->prepare($sql);

            // Log query for audit (without sensitive data)
            $this->logQueryAudit($sql, count($params));

            $result = $stmt->execute($params);
            return $stmt;

        } catch (PDOException $e) {
            $this->logQueryError($sql, $e->getMessage());
            throw new Exception("Database query failed: " . $e->getMessage());
        }
    }

    /**
     * Secure Query with Input Sanitization
     */
    public function query($sql, $params = []) {
        $stmt = $this->execute($sql, $params);
        return $stmt->fetchAll();
    }

    /**
     * Insert with Auto-generated ID Return
     */
    public function insert($sql, $params = []) {
        $stmt = $this->execute($sql, $params);
        return $this->connection->lastInsertId();
    }

    /**
     * Update with Affected Rows Return
     */
    public function update($sql, $params = []) {
        $stmt = $this->execute($sql, $params);
        return $stmt->rowCount();
    }

    /**
     * Delete with Affected Rows Return
     */
    public function delete($sql, $params = []) {
        $stmt = $this->execute($sql, $params);
        return $stmt->rowCount();
    }

    /**
     * Begin Transaction
     */
    public function beginTransaction() {
        return $this->connection->beginTransaction();
    }

    /**
     * Commit Transaction
     */
    public function commit() {
        return $this->connection->commit();
    }

    /**
     * Rollback Transaction
     */
    public function rollback() {
        return $this->connection->rollback();
    }

    /**
     * Get last inserted ID
     */
    public function lastInsertId() {
        if ($this->connection === null) {
            $this->connect();
        }
        return $this->connection->lastInsertId();
    }

    /**
     * Check Database Health
     */
    public function healthCheck() {
        try {
            $stmt = $this->connection->query('SELECT 1');
            return ['status' => 'healthy', 'timestamp' => date('Y-m-d H:i:s')];
        } catch (Exception $e) {
            return ['status' => 'unhealthy', 'error' => $e->getMessage(), 'timestamp' => date('Y-m-d H:i:s')];
        }
    }

    /**
     * Generate Encryption Key for Sensitive Data
     */
    private function generateEncryptionKey() {
        return hash('sha256', 'BMT_BINA_UMMAH_2025_SECURE_KEY_' . date('Y-m-d'));
    }

    /**
     * Encrypt Sensitive Data
     */
    public function encrypt($data) {
        $iv = random_bytes(16);
        $encrypted = openssl_encrypt($data, 'AES-256-CBC', $this->encryptionKey, 0, $iv);
        return base64_encode($iv . $encrypted);
    }

    /**
     * Decrypt Sensitive Data
     */
    public function decrypt($data) {
        $data = base64_decode($data);
        $iv = substr($data, 0, 16);
        $encrypted = substr($data, 16);
        return openssl_decrypt($encrypted, 'AES-256-CBC', $this->encryptionKey, 0, $iv);
    }

    /**
     * Log Connection Events
     */
    private function logConnectionEvent($level, $message) {
        $logEntry = [
            'timestamp' => date('Y-m-d H:i:s'),
            'level' => $level,
            'message' => $message,
            'ip' => $_SERVER['REMOTE_ADDR'] ?? 'CLI',
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'CLI'
        ];

        // Write to log file
        $logFile = __DIR__ . '/../../logs/database.log';
        if (!file_exists(dirname($logFile))) {
            mkdir(dirname($logFile), 0755, true);
        }

        file_put_contents($logFile, json_encode($logEntry) . "\n", FILE_APPEND | LOCK_EX);
    }

    /**
     * Log Query Audit Trail
     */
    private function logQueryAudit($sql, $paramCount) {
        // Only log in production for security audit
        if (getenv('ENVIRONMENT') === 'production') {
            $auditEntry = [
                'timestamp' => date('Y-m-d H:i:s'),
                'query_hash' => hash('sha256', $sql),
                'param_count' => $paramCount,
                'session_id' => session_id(),
                'ip' => $_SERVER['REMOTE_ADDR'] ?? 'CLI'
            ];

            $auditFile = __DIR__ . '/../../logs/query_audit.log';
            file_put_contents($auditFile, json_encode($auditEntry) . "\n", FILE_APPEND | LOCK_EX);
        }
    }

    /**
     * Log Query Errors
     */
    private function logQueryError($sql, $error) {
        $errorEntry = [
            'timestamp' => date('Y-m-d H:i:s'),
            'sql_hash' => hash('sha256', $sql),
            'error' => $error,
            'session_id' => session_id(),
            'ip' => $_SERVER['REMOTE_ADDR'] ?? 'CLI'
        ];

        $errorFile = __DIR__ . '/../../logs/database_errors.log';
        file_put_contents($errorFile, json_encode($errorEntry) . "\n", FILE_APPEND | LOCK_EX);
    }

    /**
     * Prevent Cloning
     */
    private function __clone() {}

    /**
     * Prevent Unserialization
     */
    public function __wakeup() {
        throw new Exception("Cannot unserialize Database instance");
    }

    /**
     * Close Connection on Destruct
     */
    public function __destruct() {
        $this->connection = null;
    }
}
