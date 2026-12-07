<?php
// Global security middleware: headers, CSRF, rate limiting helpers
if (session_status() !== PHP_SESSION_ACTIVE) { session_start(); }
if (empty($_SESSION['csrf_token'])) { $_SESSION['csrf_token'] = bin2hex(random_bytes(16)); }

// Standard security headers (idempotent)
@header('X-Content-Type-Options: nosniff');
@header('X-Frame-Options: SAMEORIGIN');
@header('Referrer-Policy: no-referrer-when-downgrade');
@header('X-XSS-Protection: 1; mode=block');
@header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
if (!headers_sent()) {
    @header("Content-Security-Policy: default-src 'none'; script-src 'self'; connect-src 'self'; img-src 'self' data: blob:; style-src 'self' 'unsafe-inline'; frame-src 'self' https://www.youtube.com https://www.youtube-nocookie.com; base-uri 'none'; form-action 'self'; frame-ancestors 'self';");
}

function csrf_validate_or_fail($body = null) {
    $provided = '';
    if (!empty($_SERVER['HTTP_X_CSRF_TOKEN'])) $provided = $_SERVER['HTTP_X_CSRF_TOKEN'];
    if (!$provided && isset($_POST['csrf_token'])) $provided = $_POST['csrf_token'];
    if (!$provided && is_array($body) && isset($body['csrf_token'])) $provided = $body['csrf_token'];
    if (!$provided || !hash_equals($_SESSION['csrf_token'], $provided)) {
        http_response_code(419);
        echo json_encode(['success'=>false,'message'=>'CSRF token tidak valid']);
        exit;
    }
}

function rate_limit_check($key, $limit = 30, $windowSeconds = 60) {
    $now = time();
    if (!isset($_SESSION['__rate'])) $_SESSION['__rate'] = [];
    if (!isset($_SESSION['__rate'][$key])) {
        $_SESSION['__rate'][$key] = ['count'=>1,'start'=>$now];
        return true;
    }
    $bucket = &$_SESSION['__rate'][$key];
    if (($now - $bucket['start']) > $windowSeconds) {
        $bucket = ['count'=>1,'start'=>$now];
        return true;
    }
    if ($bucket['count'] >= $limit) {
        http_response_code(429);
        echo json_encode(['success'=>false,'message'=>'Terlalu banyak request, coba lagi nanti']);
        exit;
    }
    $bucket['count']++;
    return true;
}
