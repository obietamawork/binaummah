<?php
// Disable any potential redirects or auto-forwarding
ini_set('auto_prepend_file', '');
ini_set('auto_append_file', '');

// Start output buffering to prevent any accidental output
ob_start();

// Set global application timezone to Asia/Jakarta
date_default_timezone_set('Asia/Jakarta');

// Define project root (parent of public_html) for shared hosting compatibility
if (!defined('PROJECT_ROOT')) {
    define('PROJECT_ROOT', dirname(__DIR__));
}
// Optional: Composer autoload if available
if (file_exists(PROJECT_ROOT . '/vendor/autoload.php')) {
    require_once PROJECT_ROOT . '/vendor/autoload.php';
}

// ================= .env Loader (robust & PHP 7 compatible) =================
// Parses simple KEY=VALUE pairs. Supports optional quotes and ignores comments (# or ;) and blank lines.
// If loader fails, APP_ENV will default to production below.
(function(){
    $envPath = PROJECT_ROOT . '/.env';
    if (!is_readable($envPath)) return; // nothing to do
    $content = file_get_contents($envPath);
    if ($content === false) return;
    // Normalize line endings & strip BOM
    $content = preg_replace('/^\xEF\xBB\xBF/', '', $content);
    $lines = preg_split('/\r\n|\n|\r/', $content);
    foreach ($lines as $rawLine) {
        if ($rawLine === null) continue;
        $line = trim($rawLine);
        if ($line === '' || $line[0] === '#' || $line[0] === ';') continue;
        if (strpos($line, '=') === false) continue;
        list($k,$v) = explode('=', $line, 2);
        $k = trim($k);
        if ($k === '') continue;
        $v = trim($v);
        // Handle inline comment for unquoted values
        $quoted = false;
        if ((substr($v,0,1)==='"' && substr($v,-1)==='"') || (substr($v,0,1)==="'" && substr($v,-1)==="'")) {
            $quoted = true;
            $v = substr($v,1,-1);
        }
        if (!$quoted) {
            // remove inline comment after space or #
            $hashPos = strpos($v, '#');
            if ($hashPos !== false) {
                $v = rtrim(substr($v,0,$hashPos));
            }
        }
        // Trim again after processing
        $v = trim($v);
        // Export
        putenv($k.'='.$v);
        $_ENV[$k] = $v;
        $_SERVER[$k] = $v;
    }
})();

// Quick self-check: if APP_ENV still empty but .env present, optionally log (silent here to avoid noise).

// Define APP_ENV constant early (fallback production)
if (!defined('APP_ENV')) {
    $appEnv = getenv('APP_ENV');
    if ($appEnv === false || $appEnv === '') $appEnv = 'production';
    define('APP_ENV', strtolower($appEnv));
}
// Expose MIDTRANS_ENV constant (optional)
if (!defined('MIDTRANS_ENV_CONST')) {
    $midEnv = getenv('MIDTRANS_ENV');
    if ($midEnv === false || $midEnv === '') $midEnv = 'sandbox'; // safe default
    define('MIDTRANS_ENV_CONST', strtolower($midEnv));
}
// Convenience flag for development
if (!defined('IS_DEVELOPMENT')) {
    define('IS_DEVELOPMENT', APP_ENV === 'development');
}

// ===== Session & Cookie Hardening =====
// Set parameter cookie sesi sebelum session_start
ini_set('session.use_strict_mode', '1');
ini_set('session.cookie_httponly', '1');
ini_set('session.cookie_samesite', 'Lax');
// Terapkan Secure cookie jika HTTPS
if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
    ini_set('session.cookie_secure', '1');
}

// Load SessionHelper lebih awal dan mulai sesi secara aman
require_once PROJECT_ROOT . '/application/helpers/SessionHelper.php';
ensure_session_started();

// Load SEO Helper untuk meta tags dinamis
require_once PROJECT_ROOT . '/application/helpers/SeoHelper.php';

// Enforce HTTPS di production (kecuali localhost/127.0.0.1)
if (!headers_sent()) {
    $host = $_SERVER['HTTP_HOST'] ?? '';
    $isLocal = (stripos($host, 'localhost') !== false) || (stripos($host, '127.0.0.1') !== false);
    $isHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    if (!$isLocal && !$isHttps) {
        $requestUri = $_SERVER['REQUEST_URI'] ?? '/';
        $target = 'https://' . $host . $requestUri;
        header('Location: ' . $target, true, 301);
        exit;
    }
}

// Idle timeout (detik) & absolute lifetime
$idleTimeout = 1800; // 30 menit
$absoluteLifetime = 43200; // 12 jam

// Inisialisasi timestamp sesi
if (!isset($_SESSION['__created_at'])) {
    $_SESSION['__created_at'] = time();
}
if (!isset($_SESSION['__last_activity'])) {
    $_SESSION['__last_activity'] = time();
}

// Cek absolute lifetime
if (time() - (int)$_SESSION['__created_at'] > $absoluteLifetime) {
    // Reset sesi total dengan aman
    secure_session_destroy();
    ensure_session_started();
    $_SESSION['__created_at'] = time();
}

// Cek idle timeout
if (time() - (int)$_SESSION['__last_activity'] > $idleTimeout) {
    secure_session_destroy();
    ensure_session_started();
    $_SESSION['__created_at'] = time();
}
$_SESSION['__last_activity'] = time();

// Debug: uncomment untuk debugging
// echo "REQUEST_URI: " . $_SERVER['REQUEST_URI'] . "<br>";
// echo "After processing: '" . $requestUri . "'<br>";

// Define dynamic BASE_URL and base path so the app works from any folder/subfolder
$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$scriptDir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
define('BASE_URL', $scheme . '://' . $host . ($scriptDir ? $scriptDir : '') . '/');

// Check for page parameter first (fallback for hosting without mod_rewrite)
if (isset($_GET['page']) && !empty($_GET['page'])) {
    $requestUri = $_GET['page'];
} else {
    // Normalize request URI and strip dynamic base path
    $requestUri = $_SERVER['REQUEST_URI'] ?? '/';
    // Remove query string if present
    $requestUri = explode('?', $requestUri)[0];
    // Remove base path (script dir) from URI
    if (!empty($scriptDir) && $scriptDir !== '/') {
        $requestUri = preg_replace('#^' . preg_quote($scriptDir, '#') . '#', '', $requestUri);
    }
    $requestUri = trim($requestUri, '/');

    // Debug: uncomment untuk debugging
    // echo "After base path removal: '" . $requestUri . "'\n";

    // Hapus ekstensi file jika ada
    $requestUri = preg_replace('/\.[^.]+$/', '', $requestUri);

    // Handle empty URI (homepage)
    if (empty($requestUri)) {
        $requestUri = 'beranda';
    }
}

// Pecah URL menjadi segmen
$segments = array_filter(explode('/', $requestUri));

// Debug: uncomment untuk debugging
// echo "Segments: " . print_r($segments, true) . "<br>";

// =====================================================================
// Centralized silent 404 helper (no leakage, unified output)
// =====================================================================
if (!function_exists('send_sanitized_404')) {
    function send_sanitized_404(): void {
        // Bersihkan seluruh buffer output agar tidak ada artefak
        while (ob_get_level() > 0) { @ob_end_clean(); }
        if (!headers_sent()) {
            http_response_code(404);
            // Minimal headers; do NOT add explanatory headers
            header('Content-Type: text/html; charset=UTF-8');
            header('X-Robots-Tag: noindex, nofollow');
        }
        $file = PROJECT_ROOT . '/application/views/public/404.php';
        if (is_file($file)) { include $file; }
        exit; // pastikan berhenti total
    }
}

// =====================================================================
// Early URL sanitization & hard block of sensitive/private entry points
// =====================================================================
$firstSegment = isset($segments[0]) ? strtolower($segments[0]) : '';

// Patterns / conditions yang langsung di-block:
// 1. Traversal attempts (.., encoded dot variants)
// 2. Direct folder probing: bu-auth_entry25, bmt-bu-4dm1n_x2025, admin
// 3. Alternate guesses (masuk, login)
// 4. Root /set (tanpa sub-segmen) untuk mencegah enumerasi dashboard
// 5. Any segment containing percent-encoding yang berbahaya
$rawOriginalUri = $_SERVER['REQUEST_URI'] ?? '';
$lcRaw = strtolower($rawOriginalUri);

$hasTraversal = (strpos($lcRaw, '../') !== false) || preg_match('~%2e%2e|%2f|\.\.~i', $lcRaw);
$forbiddenFirsts = [
    'bu-auth_entry25',
    'bmt-bu-4dm1n_x2025', // normalize private admin folder name
    'bmt-bu-4dM1N_x2025', // just in case mixed case appears
    'admin',
    'masuk', // expose no direct login slug
    'login'
];

// Block conditions
if ($hasTraversal || in_array($firstSegment, array_map('strtolower', $forbiddenFirsts), true)) {
    send_sanitized_404();
}

// Handle /set (root) : sebelumnya diblock 404; sekarang redirect aman ke /set/dashboard setelah auth
if ($firstSegment === 'set' && (!isset($segments[1]) || $segments[1] === '')) {
    // Minimal session check: jika belum login tetap samarkan 404 (tidak bocor)
    ensure_session_started();
    $logged = isset($_SESSION['logged_in']) && ($_SESSION['logged_in'] === true || $_SESSION['logged_in'] === 1 || $_SESSION['logged_in'] === '1');
    if ($logged) {
        // Hindari penggunaan base_url() di front controller (belum terdefinisi di sini)
        $root = defined('BASE_URL') ? rtrim(BASE_URL, '/') . '/' : '/';
        header('Location: ' . $root . 'set/dashboard', true, 302);
        exit;
    } else {
        // Tetap kirim 404 agar struktur admin tidak terekspos ke anonim
        send_sanitized_404();
    }
}

// Prevent direct access to disguised login endpoint enumeration by appending extra path
// Example: /req-init50-login1/anything -> deny uniformly
if ($firstSegment === 'req-init50-login1' && isset($segments[1]) && $segments[1] === '') {
    // (when second segment empty but trailing slash) still allowed; nothing to do
} elseif ($firstSegment === 'req-init50-login1' && isset($segments[1]) && $segments[1] !== '') {
    // Any additional unexpected segment beyond allowed methods -> 404
    $allowedLoginMethods = ['index', 'authenticator', 'verify', 'logout'];
    if (!in_array(strtolower($segments[1]), $allowedLoginMethods, true)) {
        send_sanitized_404();
    }
}

// Tentukan controller dan metode berdasarkan auto-routing

// Define available modules and their default controllers
$availableModules = [
    'beranda' => ['controller' => 'Beranda', 'default_method' => 'index'],
    'tentang' => ['controller' => 'Tentang', 'default_method' => 'index'],
    'donasi' => ['controller' => 'Donasi', 'default_method' => 'index'],
    'dokumentasi' => ['controller' => 'Dokumentasi', 'default_method' => 'index'],
    // Removed direct access to admin and auth modules for security
    // 'BMT-bu-4dM1N_x2025' => ['controller' => 'Admin', 'default_method' => 'dashboard'],
    // 'bu-auth_entry25' => ['controller' => 'Masuk', 'default_method' => 'index']
];

// Initialize routing variables
$controller = 'Beranda';
$method = 'index';
$moduleName = 'beranda';

// Routing khusus agar login hanya bisa diakses via /req-init50-login1
if (!empty($segments[0]) && strtolower($segments[0]) === 'req-init50-login1') {
    $controller = 'Masuk';
    $method = isset($segments[1]) ? $segments[1] : 'index';
    $moduleName = 'bu-auth_entry25';
}
// Routing khusus untuk logout via /req-init50-logout
else if (!empty($segments[0]) && strtolower($segments[0]) === 'req-init50-logout') {
    $controller = 'Logout';
    $method = isset($segments[1]) ? $segments[1] : 'index';
    $moduleName = 'bu-auth_entry25';
}
// Routing khusus untuk API - forward ke API handlers
else if (!empty($segments[0]) && strtolower($segments[0]) === 'api') {
    // Clean output buffer for API response
    ob_end_clean();

    // Start session if not already started (helper)
    ensure_session_started();

    // Forward to API handler based on resource
    if (isset($segments[1])) {
        $apiResource = strtolower($segments[1]);
        $apiMethod = isset($segments[2]) ? strtolower($segments[2]) : 'index';

        // Try specific method file first, then index.php
        $apiHandlers = [
            __DIR__ . '/api/' . $apiResource . '/' . $apiMethod . '.php',
            __DIR__ . '/api/' . $apiResource . '/index.php'
        ];

        foreach ($apiHandlers as $apiHandler) {
            if (file_exists($apiHandler)) {
                include $apiHandler;
                exit;
            }
        }
    }

    // API resource not found
    ob_end_clean();
    header('Content-Type: application/json');
    http_response_code(404);
    echo json_encode(['success' => false, 'message' => 'API endpoint tidak ditemukan']);
    exit;
}
// Routing khusus untuk 2FA authenticator via /req-init50-auth25
else if (!empty($segments[0]) && strtolower($segments[0]) === 'req-init50-auth25') {
    $controller = 'Masuk';
    $method = 'authenticator';
    $moduleName = 'bu-auth_entry25';
}
// Routing khusus untuk admin hanya melalui /set
else if (!empty($segments[0]) && strtolower($segments[0]) === 'set') {
    // Sub-routing untuk dokumentasi & program-donasi: /set/{module}/(create|edit/{id}|detail/{id})
    if (isset($segments[1])) {
        $sub = strtolower($segments[1]);
        if ($sub === 'dokumentasi') {
            $moduleName = 'BMT-bu-4dM1N_x2025';
            $controller = 'DokumentasiController';
            $method = 'index';
            $methodParams = [];
            if (isset($segments[2])) {
                $action = strtolower($segments[2]);
                if ($action === 'create') { $method = 'create'; }
                else if ($action === 'edit' && isset($segments[3]) && ctype_digit($segments[3])) { $method = 'edit'; $methodParams = [(int)$segments[3]]; }
                else if ($action === 'detail' && isset($segments[3]) && ctype_digit($segments[3])) { $method = 'detail'; $methodParams = [(int)$segments[3]]; }
            }
        }
        else if ($sub === 'program-donasi') {
            // New explicit routing for Program Donasi pages
            $moduleName = 'BMT-bu-4dM1N_x2025';
            $controller = 'ProgramDonasiController';
            $method = 'index';
            $methodParams = [];
            if (isset($segments[2])) {
                $action = strtolower($segments[2]);
                if ($action === 'create') { $method = 'create'; }
                else if ($action === 'edit' && isset($segments[3]) && ctype_digit($segments[3])) { $method = 'edit'; $methodParams = [(int)$segments[3]]; }
                else if ($action === 'detail' && isset($segments[3]) && ctype_digit($segments[3])) { $method = 'detail'; $methodParams = [(int)$segments[3]]; }
            }
        }
        else {
            $controller = 'Admin';
            $method = 'set';
            $methodParams = [isset($segments[1]) ? $segments[1] : 'dashboard'];
            $_GET['menu'] = isset($segments[1]) ? $segments[1] : 'dashboard';
            $moduleName = 'BMT-bu-4dM1N_x2025';
        }
    } else {
        $controller = 'Admin';
        $method = 'set';
        $methodParams = [isset($segments[1]) ? $segments[1] : 'dashboard'];
        $_GET['menu'] = isset($segments[1]) ? $segments[1] : 'dashboard';
        $moduleName = 'BMT-bu-4dM1N_x2025';
    }
}
// Auto-routing untuk semua module
else {
    $firstSegment = !empty($segments[0]) ? strtolower($segments[0]) : 'beranda';

    // Tangani URL /404 secara eksplisit untuk mengurangi noise GET /404 404 di console
    if ($firstSegment === '404') {
        send_sanitized_404();
    }

    // Friendly routes for public legal pages (handle hyphenated slugs on case-sensitive hosts)
    $matchedSpecial = false;
    if ($firstSegment === 'syarat-ketentuan') {
        $controller = 'SyaratKetentuan';
        $method = 'index';
        $moduleName = 'beranda'; // any; will fall back to application/controllers
        $matchedSpecial = true;
    } else if ($firstSegment === 'kebijakan-pengembalian') {
        $controller = 'KebijakanPengembalian';
        $method = 'index';
        $moduleName = 'beranda';
        $matchedSpecial = true;
    }

    // Cek apakah segment pertama adalah module yang tersedia
    if (!$matchedSpecial && isset($availableModules[$firstSegment])) {
        $moduleConfig = $availableModules[$firstSegment];
        $controller = $moduleConfig['controller'];
        $method = isset($segments[1]) ? $segments[1] : $moduleConfig['default_method'];
        $moduleName = $firstSegment;
        $methodParams = []; // Initialize untuk routing lainnya
    }
    // Jika tidak ditemukan, coba cari di semua module
    else if (!$matchedSpecial) {
        $moduleFound = false;

        // Cek semua module yang tersedia
        $modulesDir = PROJECT_ROOT . '/application/modules';
        if (is_dir($modulesDir)) {
            $moduleList = array_diff(scandir($modulesDir), ['.', '..']);

            foreach ($moduleList as $module) {
                $modulePath = $modulesDir . '/' . $module . '/controllers';
                if (is_dir($modulePath)) {
                    // Cek apakah ada controller dengan nama segment pertama
                    $controllerFile = $modulePath . '/' . ucfirst($firstSegment) . '.php';
                    if (file_exists($controllerFile)) {
                        $controller = ucfirst($firstSegment);
                        $method = isset($segments[1]) ? $segments[1] : 'index';
                        $moduleName = $module;
                        $methodParams = []; // Initialize untuk routing lainnya
                        $moduleFound = true;
                        break;
                    }
                }
            }
        }

        // Jika masih tidak ditemukan, gunakan default routing berdasarkan segment
        if (!$moduleFound) {
            // Default: coba di module dengan nama yang sama
            $controller = ucfirst($firstSegment);
            $method = isset($segments[1]) ? $segments[1] : 'index';
            $moduleName = $firstSegment;
        }
    }
}

// Validate controller name to prevent directory traversal
$controller = preg_replace('/[^a-zA-Z0-9_]/', '', $controller);
// Konversi dash ke underscore pada method agar /admin/program-donasi -> program_donasi
$method = str_replace('-', '_', $method);

// Debug: uncomment untuk debugging
// echo "<!-- DEBUG INFO -->";
// echo "<!-- BASE_URL: " . BASE_URL . " -->";
// echo "<!-- REQUEST_URI: " . ($_SERVER['REQUEST_URI'] ?? '') . " -->";
// echo "<!-- After base path removal: '" . $requestUri . "' -->";
// echo "<!-- Segments: " . print_r($segments, true) . " -->";
// echo "<!-- Controller: " . $controller . " -->";
// echo "<!-- Method: " . $method . " -->";
// echo "<!-- Module: " . $moduleName . " -->";
// echo "<!-- Module Controller file: " . $moduleControllerFile . " -->";
// echo "<!-- Module file exists: " . (file_exists($moduleControllerFile) ? 'YES' : 'NO') . " -->";
// echo "<!-- -->";

// Path ke controller modul HMVC (prioritas utama)
$moduleControllerFile = PROJECT_ROOT . '/application/modules/' . $moduleName . '/controllers/' . $controller . '.php';

// Path ke controller utama (fallback - untuk backward compatibility)
$controllerFile = PROJECT_ROOT . '/application/controllers/' . $controller . '.php';

// Debug: uncomment untuk debugging
// echo "Module Controller file: " . $moduleControllerFile . "<br>";
// echo "Module file exists: " . (file_exists($moduleControllerFile) ? 'YES' : 'NO') . "<br>";

// Autoload semua file di folder core
$corePath = PROJECT_ROOT . '/application/core';
if (is_dir($corePath)) {
    foreach (glob("$corePath/*.php") as $filename) {
        include_once $filename;
    }
}

// Autoload helper files so helper functions are globally available
$helpersPath = PROJECT_ROOT . '/application/helpers';
if (is_dir($helpersPath)) {
    foreach (glob("$helpersPath/*.php") as $filename) {
        include_once $filename;
    }
}

// Cek apakah controller file exists dan handle accordingly
$controllerLoaded = false;

// Prioritas 1: Cek di module
if (file_exists($moduleControllerFile)) {
    include $moduleControllerFile;
    $controllerLoaded = true;
}
// Prioritas 2: Cek di controller utama (fallback)
elseif (file_exists($controllerFile)) {
    include $controllerFile;
    $controllerLoaded = true;
}

if (!$controllerLoaded) {
    send_sanitized_404();
}

// Cek apakah class exists dan execute
if (class_exists($controller)) {
    $controllerInstance = new $controller();

    // Cek apakah method exists
    if (method_exists($controllerInstance, $method)) {
        // Execute method dengan parameter jika ada
        if (isset($methodParams) && !empty($methodParams)) {
            call_user_func_array([$controllerInstance, $method], $methodParams);
        } else {
            $controllerInstance->$method();
        }
    } else {
        // Method not found - coba method default
        $defaultMethods = ['index', 'dashboard'];
        $methodExecuted = false;

        foreach ($defaultMethods as $defaultMethod) {
            if (method_exists($controllerInstance, $defaultMethod)) {
                $controllerInstance->$defaultMethod();
                $methodExecuted = true;
                break;
            }
        }

        if (!$methodExecuted) {
            send_sanitized_404();
        }
    }
} else {
    send_sanitized_404();
}

// Clean output buffer
ob_end_flush();