<?php
/**
 * Secure Profile Photo Delivery
 * - Requires authenticated session & admin role
 * - Prevents direct enumeration of /assets/uploads/profil
 * - Falls back to 404 public view when unauthorized or missing
 */
require_once __DIR__ . '/../../../application/helpers/SessionHelper.php';
require_once __DIR__ . '/../../../application/core/Auth.php';

ensure_session_started();
$auth = Auth::getInstance();
$basePath = realpath(__DIR__ . '/../../../');
$uploadDir = realpath($basePath . '/public_html/assets/uploads/profil');
$notFoundView = $basePath . '/application/views/public/404.php';

// Always send security headers
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: no-referrer');
header('Cache-Control: private, no-store, max-age=0');
header('Pragma: no-cache');

function deny($code = 404, $view = null) {
    http_response_code($code);
    if ($view && file_exists($view)) {
        include $view;
    } else {
        header('Content-Type: text/plain; charset=UTF-8');
        echo 'Not Found';
    }
    exit;
}

// Auth check
if (!$auth->isAuthenticated() || !$auth->hasRole('superadmin')) {
    deny(404, $notFoundView); // pretend not found
}

$filename = $_GET['f'] ?? '';
$filename = preg_replace('/[^a-zA-Z0-9._-]/', '', $filename);
if (!$filename) {
    deny(404, $notFoundView);
}

$fullPath = realpath($uploadDir . DIRECTORY_SEPARATOR . $filename);
if (!$fullPath || strpos($fullPath, $uploadDir) !== 0 || !is_file($fullPath)) {
    deny(404, $notFoundView);
}

$ext = strtolower(pathinfo($fullPath, PATHINFO_EXTENSION));
$allowed = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'];
if (!isset($allowed[$ext])) {
    deny(404, $notFoundView);
}

// Output
header('Content-Type: ' . $allowed[$ext]);
header('Content-Length: ' . filesize($fullPath));
readfile($fullPath);
exit;
