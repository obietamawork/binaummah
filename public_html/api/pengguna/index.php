<?php
/**
 * 👥 PENGGUNA API ROUTER - BMT BINA UMMAH (Hardened)
 * Security Additions:
 *  - CSRF enforcement for mutating methods
 *  - Simple session-based rate limiting
 *  - Security headers (CSP, Referrer-Policy, etc.)
 *  - Auth & RBAC handled in controller, wildcard CORS removed (same-origin only)
 */

require_once __DIR__ . '/../../../application/helpers/SessionHelper.php';
ensure_session_started();

// Dynamic same-origin allow (fallback to exact host)
$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
$host = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https://' : 'http://') . ($_SERVER['HTTP_HOST'] ?? '');
if ($origin && stripos($origin, $host) === 0) {
    header('Access-Control-Allow-Origin: ' . $origin);
    header('Vary: Origin');
} else {
    header('Access-Control-Allow-Origin: ' . $host); // restrict
}
header('Content-Type: application/json; charset=UTF-8');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-CSRF-Token');
header('Referrer-Policy: same-origin');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('X-XSS-Protection: 0');
header("Content-Security-Policy: default-src 'none'; frame-ancestors 'none'; base-uri 'self'; form-action 'self';");
header('Cache-Control: no-store, no-cache, must-revalidate, private');
header('Pragma: no-cache');

// Basic rate limit (session-based) - limit each method+path to 60 hits / 60s per session
$key = 'rl_pengguna';
if (!isset($_SESSION[$key])) { $_SESSION[$key] = []; }
$bucketId = $_SERVER['REQUEST_METHOD'] . '|' . ($_SERVER['REQUEST_URI'] ?? '');
$now = time();
// Purge old
foreach ($_SESSION[$key] as $k => $v) {
    if ($v['window_start'] + 60 < $now) unset($_SESSION[$key][$k]);
}
if (!isset($_SESSION[$key][$bucketId])) {
    $_SESSION[$key][$bucketId] = ['count' => 0, 'window_start' => $now];
}
$bucket =& $_SESSION[$key][$bucketId];
if ($bucket['window_start'] + 60 < $now) {
    $bucket = ['count' => 0, 'window_start' => $now];
}
$bucket['count']++;
if ($bucket['count'] > 60) {
    http_response_code(429);
    echo json_encode(['success' => false, 'message' => 'Too many requests']);
    exit;
}

// CSRF enforcement for mutating methods
function pengguna_require_csrf() {
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    if (in_array($method, ['POST','PUT','DELETE'], true)) {
        $provided = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($_POST['csrf_token'] ?? null);
        if (!validate_csrf_token($provided)) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
            exit;
        }
    }
}
pengguna_require_csrf();

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Include required base classes
require_once __DIR__ . '/../../../application/core/Controller.php';
require_once __DIR__ . '/../../../application/modules/BMT-bu-4dM1N_x2025/controllers/PenggunaController.php';

try {
    // Initialize controller
    $controller = new PenggunaController();

    // Parse request URI
    $requestUri = $_SERVER['REQUEST_URI'];
    // Derive base path dynamically from script location, e.g. '/<app>/api/pengguna'
    $basePath = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/');

    // Remove base path and query string
    $path = parse_url($requestUri, PHP_URL_PATH);
    $path = preg_replace('#^' . preg_quote($basePath, '#') . '#', '', $path);
    $path = trim($path, '/');

    // Route the request
    $method = $_SERVER['REQUEST_METHOD'];
    $segments = array_filter(explode('/', $path));

    switch ($method) {
        case 'GET':
            if (empty($segments)) {
                // GET /api/pengguna - Get all users
                $controller->index();
            } elseif ($segments[0] === 'stats') {
                // GET /api/pengguna/stats - Get user statistics
                $controller->stats();
            } elseif (is_numeric($segments[0])) {
                // GET /api/pengguna/{id} - Get user by ID
                $controller->show($segments[0]);
            } else {
                http_response_code(404);
                echo json_encode(['success' => false, 'message' => 'Endpoint tidak ditemukan']);
            }
            break;

        case 'POST':
            if (empty($segments)) {
                // POST /api/pengguna - Create new user
                $controller->create();
            } elseif (is_numeric($segments[0])) {
                // POST /api/pengguna/{id} - Update user (alternative to PUT)
                $controller->update($segments[0]);
            } else {
                http_response_code(404);
                echo json_encode(['success' => false, 'message' => 'Endpoint tidak ditemukan']);
            }
            break;

        case 'PUT':
            if (!empty($segments) && is_numeric($segments[0])) {
                // PUT /api/pengguna/{id} - Update user
                $controller->update($segments[0]);
            } else {
                http_response_code(404);
                echo json_encode(['success' => false, 'message' => 'Endpoint tidak ditemukan']);
            }
            break;

        case 'DELETE':
            if (!empty($segments) && is_numeric($segments[0])) {
                // DELETE /api/pengguna/{id} - Delete user
                $controller->delete($segments[0]);
            } else {
                http_response_code(404);
                echo json_encode(['success' => false, 'message' => 'Endpoint tidak ditemukan']);
            }
            break;

        default:
            http_response_code(405);
            echo json_encode(['success' => false, 'message' => 'Method tidak diperbolehkan']);
            break;
    }

} catch (Exception $e) {
    error_log("Pengguna API Error: " . $e->getMessage());

    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Terjadi kesalahan server',
        'timestamp' => date('Y-m-d H:i:s')
    ]);
}
?>
