<?php
require_once __DIR__ . '/../../application/helpers/SessionHelper.php';
/**
 * Secure Asset Delivery System
 * Melinduti CSS/JS private dari akses langsung
 */

class SecureAssetDelivery {
    private $assetPath = '';
    private $contentType = '';
    private $debugContext = [];

    public function __construct() {
        $this->validateRequest();
        $this->serveAsset();
    }

    private function validateRequest() {
        // Check if user is authenticated (via helper)
        ensure_session_started();
        $this->debugContext['session_id_len'] = strlen(session_id());
        $this->debugContext['logged_in'] = $_SESSION['logged_in'] ?? null;
        $this->debugContext['admin_authenticated'] = $_SESSION['admin_authenticated'] ?? null;
        $this->debugContext['user_role'] = $_SESSION['user_role'] ?? null;
        if (!is_admin_authenticated()) {
            $this->denyAccess('Authentication required');
        }

        // Validate signed query: asset, exp (unix ts), sig (base64url)
        $asset = $_GET['asset'] ?? '';
        $exp = isset($_GET['exp']) ? (int)$_GET['exp'] : 0;
        $sig = $_GET['sig'] ?? '';

        // Basic checks
        if (!$asset || !$exp || !$sig) {
            $this->denyAccess('Missing parameters');
        }

        // Expiry check with small clock skew tolerance (60s)
        if ($exp + 60 < time()) {
            $this->debugContext['now'] = time();
            $this->debugContext['exp'] = $exp;
            $this->denyAccess('URL expired');
        }

        // Sanitize asset name (allow subdirectories). Realpath + whitelist below mitigates traversal.
        $asset = preg_replace('/[^a-zA-Z0-9\-_.\/]/', '', $asset);
        if (empty($asset)) {
            $this->denyAccess('Invalid asset');
        }

        // Recompute signature using session-bound secret (csrf token) + session_id binding
        $secret = csrf_token();
        $data = $asset . '|' . $exp . '|' . session_id();
        $expected = rtrim(strtr(base64_encode(hash_hmac('sha256', $data, $secret, true)), '+/', '-_'), '=');
        $this->debugContext['asset'] = $asset;
        $this->debugContext['exp'] = $exp;
        $this->debugContext['sig_len'] = strlen($sig);
        if (!hash_equals($expected, $sig)) {
            $this->debugContext['expected_prefix'] = substr($expected, 0, 8);
            $this->debugContext['sig_prefix'] = substr($sig, 0, 8);
            $this->denyAccess('Invalid signature');
        }

        // Determine asset type and path
        $extension = pathinfo($asset, PATHINFO_EXTENSION);

        switch ($extension) {
            case 'css':
                $this->assetPath = __DIR__ . '/css/private/' . $asset;
                $this->contentType = 'text/css';
                break;
            case 'js':
                // Handle nested paths for managers and components
                $this->assetPath = __DIR__ . '/js/private/' . $asset;
                $this->contentType = 'application/javascript';
                break;
            default:
                $this->denyAccess('Invalid asset type');
        }

        // Check if file exists and is readable
        if (!file_exists($this->assetPath) || !is_readable($this->assetPath)) {
            $this->debugContext['path'] = $this->assetPath;
            $this->denyAccess('Asset not found');
        }

        // Whitelist directory using realpath to mitigate traversal attempts
        $real = realpath($this->assetPath);
        $allowedDirs = [
            realpath(__DIR__ . '/css/private'),
            realpath(__DIR__ . '/js/private'),
            realpath(__DIR__ . '/js/private/managers'),
            realpath(__DIR__ . '/js/private/managers/partials'),
            realpath(__DIR__ . '/js/private/core'),
            realpath(__DIR__ . '/js/private/components'),
            realpath(__DIR__ . '/js/private/sse'),
        ];
        $ok = false;
        if ($real !== false) {
            foreach ($allowedDirs as $dir) {
                if ($dir && strpos($real, $dir) === 0) { $ok = true; break; }
            }
        }
        if (!$ok) {
            $this->debugContext['realpath'] = $real;
            $this->denyAccess('Path not allowed');
        }
    }

    private function serveAsset() {
        // Set appropriate headers
        header('Content-Type: ' . $this->contentType);
        header('Cache-Control: private, max-age=3600');
        header('Expires: ' . gmdate('D, d M Y H:i:s', time() + 3600) . ' GMT');

        // Add security headers
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: SAMEORIGIN');

        // Serve the file
        readfile($this->assetPath);
        exit;
    }

    private function denyAccess($reason = 'Access denied') {
        // Log to security.log with timestamp and context
        $this->logSecurityEvent($reason);
        http_response_code(403);
        header('Content-Type: text/plain; charset=UTF-8');
        // Expose reason in header for easier debugging in Network tab
        @header('X-Debug-Reason: ' . str_replace(["\r","\n"], ' ', (string)$reason));
        // Expose key session flags to quickly see what server reads
        try {
            @header('X-Debug-Logged-In: ' . (isset($_SESSION['logged_in']) && $_SESSION['logged_in'] ? '1' : '0'));
            @header('X-Debug-Admin-Auth: ' . (isset($_SESSION['admin_authenticated']) && $_SESSION['admin_authenticated'] ? '1' : '0'));
            @header('X-Debug-Role: ' . (string)($_SESSION['user_role'] ?? 'null'));
            @header('X-Debug-SessionID: ' . substr(session_id(), 0, 16));
            if (!empty($this->debugContext['path'])) {
                @header('X-Debug-Path: ' . $this->debugContext['path']);
            }
            if (!empty($this->debugContext['realpath'])) {
                @header('X-Debug-Realpath: ' . $this->debugContext['realpath']);
            }
        } catch (\Throwable $e) {
            // ignore
        }
        // Best-effort small body
        echo 'Access denied: ' . $reason;
        exit;
    }

    private function logSecurityEvent(string $reason): void
    {
        try {
            $logDir = realpath(__DIR__ . '/../..') . DIRECTORY_SEPARATOR . 'logs';
            if ($logDir && is_dir($logDir)) {
                $file = $logDir . DIRECTORY_SEPARATOR . 'security.log';
                $entry = sprintf(
                    "[%s] secure-asset 403 - %s | ip=%s | ua=%s | ctx=%s\n",
                    date('c'),
                    $reason,
                    $_SERVER['REMOTE_ADDR'] ?? '-',
                    substr($_SERVER['HTTP_USER_AGENT'] ?? '-', 0, 200),
                    json_encode($this->debugContext, JSON_UNESCAPED_SLASHES)
                );
                @file_put_contents($file, $entry, FILE_APPEND);
            }
        } catch (\Throwable $e) {
            // ignore logging failures
        }
    }
}

// Initialize secure asset delivery
new SecureAssetDelivery();
