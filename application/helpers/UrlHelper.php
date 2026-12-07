<?php
// URL helper functions for folder-independent deployment
// These rely on BASE_URL defined in index.php

if (!defined('BASE_URL')) {
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $scriptDir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');

    // If app is served with public_html as the web root, avoid exposing it in URL paths
    // Example: SCRIPT_NAME = /binaummah/public_html/index.php -> base should be /binaummah/
    if ($scriptDir !== '' && substr($scriptDir, -12) === '/public_html') {
        $scriptDir = rtrim(substr($scriptDir, 0, -12), '/');
    }

    $basePath = $scriptDir ? $scriptDir : '';
    define('BASE_URL', $scheme . '://' . $host . $basePath . '/');
}

if (!function_exists('base_url')) {
    function base_url(string $path = ''): string {
        $base = rtrim(BASE_URL, '/') . '/';
        return $base . ltrim($path, '/');
    }
}

if (!function_exists('asset_url')) {
    function asset_url(string $path = ''): string {
        return base_url('assets/' . ltrim($path, '/'));
    }
}

if (!function_exists('api_url')) {
    function api_url(string $path = ''): string {
        return base_url('api/' . ltrim($path, '/'));
    }
}
