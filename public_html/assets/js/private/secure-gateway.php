<?php
require_once __DIR__ . '/../../../../application/helpers/SessionHelper.php';
/**
 * 🔒 PRIVATE ASSET SECURITY GATEWAY 🔒
 *
 * Ultra-secure delivery system untuk private JavaScript files
 * Prevents direct access dan ensures proper authentication
 *
 * Security Level: MAXIMUM
 */

ensure_session_started();

// Security Headers - Maximum Protection
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('X-XSS-Protection: 1; mode=block');
header('Referrer-Policy: strict-origin-when-cross-origin');
header("Content-Security-Policy: "
    . "default-src 'self'; "
    . "script-src 'self' 'unsafe-inline'; "
    . "style-src 'self' 'unsafe-inline'; "
    . "img-src 'self' data:; "
    . "font-src 'self' data:; "
    . "connect-src 'self'");

// CSRF Protection (DRY via helper)
if (!validate_csrf_token($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) {
    http_response_code(403);
    exit('CSRF Token Mismatch');
}

// Authentication & Role-based Access Control (DRY via helper)
enforce_admin_authenticated(['admin', 'super_admin']);

// IP Whitelist (Optional - uncomment for extra security)
/*
$allowedIPs = ['127.0.0.1', '::1', '192.168.1.0/24'];
$clientIP = $_SERVER['REMOTE_ADDR'];

if (!isIPAllowed($clientIP, $allowedIPs)) {
    http_response_code(403);
    exit('IP Not Allowed');
}
*/

// File Request Validation
$file = $_GET['file'] ?? '';
$file = basename($file); // Remove any directory traversal attempts

// Whitelist of allowed private JS files
$allowedFiles = [
    'sse-framework.js',
    'sse-specialized.js',
    'ui-components.js',
    'qris-log-refactored.js',
    'admin-secure.js'
];

if (!in_array($file, $allowedFiles)) {
    http_response_code(404);
    exit('File Not Found');
}

// Security: Prevent path traversal
if (strpos($file, '..') !== false || strpos($file, '/') !== false || strpos($file, '\\') !== false) {
    http_response_code(403);
    exit('Invalid File Path');
}

// File path construction
$filePath = __DIR__ . '/' . $file;

// Verify file exists and is readable
if (!file_exists($filePath) || !is_readable($filePath)) {
    http_response_code(404);
    exit('File Not Found');
}

// Get file info
$fileSize = filesize($filePath);
$lastModified = filemtime($filePath);
$etag = md5_file($filePath);

// Cache headers
header('Last-Modified: ' . gmdate('D, d M Y H:i:s', $lastModified) . ' GMT');
header('ETag: "' . $etag . '"');
header('Cache-Control: private, max-age=3600'); // 1 hour cache for authenticated users

// Check if client has cached version
if (isset($_SERVER['HTTP_IF_NONE_MATCH']) && $_SERVER['HTTP_IF_NONE_MATCH'] === '"' . $etag . '"') {
    http_response_code(304);
    exit();
}

if (isset($_SERVER['HTTP_IF_MODIFIED_SINCE']) &&
    strtotime($_SERVER['HTTP_IF_MODIFIED_SINCE']) >= $lastModified) {
    http_response_code(304);
    exit();
}

// Content headers
header('Content-Type: application/javascript; charset=utf-8');
header('Content-Length: ' . $fileSize);
header('Content-Disposition: inline; filename="' . $file . '"');

// Security: Add integrity check
$fileHash = hash('sha256', file_get_contents($filePath));
header('X-File-Integrity: sha256-' . base64_encode(hex2bin($fileHash)));

// Rate limiting (simple implementation)
$rateLimitKey = 'rate_limit_' . session_id() . '_' . $file;
$requestCount = $_SESSION[$rateLimitKey] ?? 0;
$resetTime = $_SESSION[$rateLimitKey . '_reset'] ?? time();

if (time() > $resetTime) {
    $_SESSION[$rateLimitKey] = 0;
    $_SESSION[$rateLimitKey . '_reset'] = time() + 60; // Reset every minute
    $requestCount = 0;
}

if ($requestCount > 30) { // Max 30 requests per minute per file
    http_response_code(429);
    exit('Rate Limit Exceeded');
}

$_SESSION[$rateLimitKey] = $requestCount + 1;

// Logging
$logEntry = date('Y-m-d H:i:s') . " - User: " . ($_SESSION['username'] ?? 'unknown') .
           " - File: " . $file . " - IP: " . $_SERVER['REMOTE_ADDR'] .
           " - User-Agent: " . ($_SERVER['HTTP_USER_AGENT'] ?? 'unknown') . "\n";

file_put_contents(__DIR__ . '/../../../../logs/private-access.log', $logEntry, FILE_APPEND | LOCK_EX);

// Deliver file with security wrapper
echo "/* 🔒 SECURE PRIVATE ASSET - Authenticated Access Only */\n";
echo "/* User: " . ($_SESSION['username'] ?? 'unknown') . " */\n";
echo "/* File: " . $file . " */\n";
echo "/* Loaded: " . date('Y-m-d H:i:s') . " */\n\n";

// Security check injection
echo "if (typeof window.isSecureContext === 'undefined') {\n";
echo "    console.error('🔒 Security Error: Unauthorized context detected');\n";
echo "    throw new Error('Security validation failed');\n";
echo "}\n\n";

// Deliver actual file content
readfile($filePath);

// Helper function for IP validation (if needed)
function isIPAllowed($ip, $allowedRanges) {
    foreach ($allowedRanges as $range) {
        if (strpos($range, '/') !== false) {
            // CIDR notation
            list($subnet, $mask) = explode('/', $range);
            if ((ip2long($ip) & ~((1 << (32 - $mask)) - 1)) == ip2long($subnet)) {
                return true;
            }
        } else {
            // Direct IP match
            if ($ip === $range) {
                return true;
            }
        }
    }
    return false;
}
?>
