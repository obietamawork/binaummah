<?php
/**
 * Secure upload endpoint for donation proof images (bukti_donasi)
 * - Max size: 500 KB
 * - Allowed types: jpg, jpeg, png, webp
 * - Stores files in assets/uploads/bukti-donasi
 */

require_once __DIR__ . '/../../../application/config/Database.php';
require_once __DIR__ . '/../../../application/helpers/SessionHelper.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, X-CSRF-Token');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

if (strcasecmp($_SERVER['REQUEST_METHOD'] ?? 'GET', 'POST') !== 0) {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

// CSRF protection (mirror flexible logic from donation-modal.php)
ensure_session_started();
$token = (string)($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($_POST['csrf_token'] ?? ''));
if (!validate_csrf_token($token)) {
    // Fallback 1: if session token empty but provided token exists, seed it
    $sessionTokenCurrent = (string)($_SESSION['csrf_token'] ?? '');
    if (empty($sessionTokenCurrent) && !empty($token)) {
        $_SESSION['csrf_token'] = $token;
    } else {
        // Fallback 2a: double-submit cookie strict
        $cookieToken = (string)($_COOKIE['XSRF-TOKEN'] ?? '');
        if (!empty($token) && !empty($cookieToken) && hash_equals($token, $cookieToken)) {
            $_SESSION['csrf_token'] = $cookieToken;
        } else {
            // Fallback 2b: cookie == session token
            $sessionTokenCurrent = (string)($_SESSION['csrf_token'] ?? '');
            if (!empty($sessionTokenCurrent) && !empty($cookieToken) && hash_equals($cookieToken, $sessionTokenCurrent)) {
                // accept
            } else {
                $debug = (isset($_GET['debug']) && $_GET['debug'] == '1') || (isset($_POST['debug']) && $_POST['debug'] == '1');
                http_response_code(403);
                if ($debug) {
                    $suffix = function($s){ $s=(string)$s; $l=strlen($s); if($l===0) return ''; return substr($s,0,min(6,$l)).'...'.substr($s,-min(6,$l));};
                    echo json_encode([
                        'success' => false,
                        'message' => 'Invalid CSRF token',
                        'debug' => [
                            'provided_token_len' => strlen($token),
                            'session_token_len' => strlen((string)($_SESSION['csrf_token'] ?? '')),
                            'provided_token_suffix' => $suffix($token),
                            'session_token_suffix' => $suffix((string)($_SESSION['csrf_token'] ?? '')),
                            'xsrf_cookie_present' => isset($_COOKIE['XSRF-TOKEN']) && $_COOKIE['XSRF-TOKEN'] !== '',
                            'xsrf_cookie_suffix' => isset($_COOKIE['XSRF-TOKEN']) ? $suffix($_COOKIE['XSRF-TOKEN']) : '',
                        ]
                    ]);
                } else {
                    echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
                }
                exit;
            }
        }
    }
}

// Rate limit (simple session bucket)
ensure_session_started();
$_SESSION['rate_upload'] = $_SESSION['rate_upload'] ?? ['count' => 0, 'start' => time()];
$bucket = &$_SESSION['rate_upload'];
if (time() - $bucket['start'] > 60) { $bucket = ['count' => 0, 'start' => time()]; }
if (++$bucket['count'] > 10) {
    http_response_code(429);
    echo json_encode(['success' => false, 'message' => 'Terlalu banyak unggahan, coba lagi nanti.']);
    exit;
}

if (!isset($_FILES['bukti']) || !is_uploaded_file($_FILES['bukti']['tmp_name'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'File bukti tidak ditemukan']);
    exit;
}

$file = $_FILES['bukti'];
// Basic upload error validation
if (!isset($file['error']) || $file['error'] !== UPLOAD_ERR_OK) {
    http_response_code(400);
    $err = (int)($file['error'] ?? -1);
    $map = [
        UPLOAD_ERR_INI_SIZE => 'Ukuran file melebihi batas server',
        UPLOAD_ERR_FORM_SIZE => 'Ukuran file melebihi batas form',
        UPLOAD_ERR_PARTIAL => 'Upload tidak lengkap',
        UPLOAD_ERR_NO_FILE => 'Tidak ada file yang diupload',
        UPLOAD_ERR_NO_TMP_DIR => 'Folder tmp tidak tersedia',
        UPLOAD_ERR_CANT_WRITE => 'Gagal menulis ke disk',
        UPLOAD_ERR_EXTENSION => 'Upload dibatalkan ekstensi PHP'
    ];
    $msg = $map[$err] ?? 'Terjadi kesalahan upload';
    echo json_encode(['success' => false, 'message' => $msg]);
    exit;
}

// Validate size (<= 500 KB)
$maxBytes = 500 * 1024; // 500 KB
if ($file['size'] > $maxBytes) {
    http_response_code(413);
    echo json_encode(['success' => false, 'message' => 'Ukuran file melebihi 500KB']);
    exit;
}

// Validate MIME using finfo
$finfo = finfo_open(FILEINFO_MIME_TYPE);
$mime = finfo_file($finfo, $file['tmp_name']);
finfo_close($finfo);

$allowed = [
    'image/jpeg' => 'jpg',
    'image/png'  => 'png',
    'image/webp' => 'webp'
];

if (!isset($allowed[$mime])) {
    http_response_code(415);
    echo json_encode(['success' => false, 'message' => 'Tipe file tidak diperbolehkan']);
    exit;
}

// Extra: validate real image and dimensions using getimagesize/exif_imagetype
$imgInfo = @getimagesize($file['tmp_name']);
if ($imgInfo === false) {
    http_response_code(415);
    echo json_encode(['success' => false, 'message' => 'File bukan gambar yang valid']);
    exit;
}
$width = (int)($imgInfo[0] ?? 0);
$height = (int)($imgInfo[1] ?? 0);
$typeConst = (int)($imgInfo[2] ?? 0);
$allowedTypes = [IMAGETYPE_JPEG => 'image/jpeg', IMAGETYPE_PNG => 'image/png', IMAGETYPE_WEBP => 'image/webp'];
if (!isset($allowedTypes[$typeConst])) {
    http_response_code(415);
    echo json_encode(['success' => false, 'message' => 'Format gambar tidak didukung']);
    exit;
}
// Cross-check MIME from getimagesize with finfo
if ($allowedTypes[$typeConst] !== $mime) {
    http_response_code(415);
    echo json_encode(['success' => false, 'message' => 'Mismatch tipe file']);
    exit;
}
// Dimension limits (avoid decompression bombs)
$maxDim = 6000; // max width/height
$maxPixels = 20_000_000; // 20 MP
if ($width <= 0 || $height <= 0 || $width > $maxDim || $height > $maxDim || ($width * $height) > $maxPixels) {
    http_response_code(413);
    echo json_encode(['success' => false, 'message' => 'Dimensi gambar terlalu besar']);
    exit;
}

// Prepare destination
$baseDir = realpath(__DIR__ . '/../../'); // public_html
$uploadDir = $baseDir . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'bukti-donasi';
if (!is_dir($uploadDir)) {
    @mkdir($uploadDir, 0755, true);
}

// Ensure .htaccess protections exist to prevent script execution
$uploadsHtaccess = $baseDir . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . '.htaccess';
$buktiHtaccess = $uploadDir . DIRECTORY_SEPARATOR . '.htaccess';
$htContent = "<IfModule mod_php.c>\n  php_flag engine off\n</IfModule>\n# Block PHP/PHAR and similar from running\n<FilesMatch \\\"\\\\.(php|phtml|php[0-9]|phar)$\\\">\n  Require all denied\n</FilesMatch>\nOptions -ExecCGI\n";
if (!file_exists($uploadsHtaccess)) { @file_put_contents($uploadsHtaccess, $htContent, LOCK_EX); }
if (!file_exists($buktiHtaccess)) { @file_put_contents($buktiHtaccess, $htContent, LOCK_EX); }

// Generate safe filename
$ext = $allowed[$mime];
$ref = preg_replace('/[^A-Za-z0-9\-]/', '', (string)($_POST['nomor_referensi'] ?? 'REF'));
if ($ref === '') $ref = 'REF';
$filename = sprintf('%s_%s.%s', $ref, bin2hex(random_bytes(8)), $ext);

$dest = $uploadDir . DIRECTORY_SEPARATOR . $filename;
if (!move_uploaded_file($file['tmp_name'], $dest)) {
    http_response_code(500);
    $debug = (isset($_GET['debug']) && $_GET['debug'] == '1') || (isset($_POST['debug']) && $_POST['debug'] == '1');
    if ($debug) {
        echo json_encode([
            'success' => false,
            'message' => 'Gagal menyimpan file',
            'debug' => [
                'upload_dir' => $uploadDir,
                'dir_exists' => is_dir($uploadDir),
                'dir_writable' => is_writable($uploadDir),
                'tmp_exists' => file_exists($file['tmp_name'])
            ]
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Gagal menyimpan file']);
    }
    exit;
}

// Strip metadata by re-encoding (best-effort) if GD available
try {
    if ($mime === 'image/jpeg' && function_exists('imagecreatefromjpeg')) {
        $im = @imagecreatefromjpeg($dest);
        if ($im) { @imagejpeg($im, $dest, 85); @imagedestroy($im); }
    } elseif ($mime === 'image/png' && function_exists('imagecreatefrompng')) {
        $im = @imagecreatefrompng($dest);
        if ($im) { @imagesavealpha($im, true); @imagepng($im, $dest, 6); @imagedestroy($im); }
    } elseif ($mime === 'image/webp' && function_exists('imagecreatefromwebp') && function_exists('imagewebp')) {
        $im = @imagecreatefromwebp($dest);
        if ($im) { @imagewebp($im, $dest, 85); @imagedestroy($im); }
    }
} catch (Throwable $e) { /* ignore */ }

@chmod($dest, 0644);

// Build public path relative to public_html
$publicPath = 'assets/uploads/bukti-donasi/' . $filename;
$publicUrl = '/' . ltrim((isset($_SERVER['BASE_URI']) ? $_SERVER['BASE_URI'] : '') . $publicPath, '/');

echo json_encode([
    'success' => true,
    'data' => [
        'filename' => $filename,
        'path' => $publicPath,
        'url' => $publicUrl,
        'size' => (int)$file['size'],
        'mime' => $mime
    ]
]);

?>