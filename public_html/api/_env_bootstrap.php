<?php
// Lightweight bootstrap to ensure .env loaded for direct API script hits (bypassing index.php)
if (!defined('PROJECT_ROOT')) {
    // Start from /public_html/api => /public_html
    $rootCandidate = dirname(__DIR__, 1);
    // If we landed in public_html, back up one more to real project root
    if (basename($rootCandidate) === 'public_html') {
        $rootCandidate = dirname($rootCandidate);
    }
    define('PROJECT_ROOT', $rootCandidate);
}

// Ensure Composer autoload (for Midtrans SDK and other libs) when hitting API directly
if (!defined('__VENDOR_AUTOLOADED__')) {
    $autoloadPath = PROJECT_ROOT . '/vendor/autoload.php';
    if (is_readable($autoloadPath)) {
        require_once $autoloadPath;
        define('__VENDOR_AUTOLOADED__', true);
    }
}

// Simple .env loader (duplicates logic from index.php to keep endpoints in sync)
if (!defined('__ENV_LOADED__')) {
    $envPath = PROJECT_ROOT . '/.env';
    if (is_readable($envPath)) {
        $content = file_get_contents($envPath);
        if ($content !== false) {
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
                $quoted = false;
                if ((substr($v,0,1)==='"' && substr($v,-1)==='"') || (substr($v,0,1)==="'" && substr($v,-1)==="'")) { $quoted = true; $v = substr($v,1,-1); }
                if (!$quoted) { $hashPos = strpos($v, '#'); if ($hashPos !== false) { $v = rtrim(substr($v,0,$hashPos)); } }
                $v = trim($v);
                putenv($k.'='.$v); $_ENV[$k]=$v; $_SERVER[$k]=$v;
            }
        }
    }
    define('__ENV_LOADED__', true);
}

if (!defined('APP_ENV')) {
    $appEnv = getenv('APP_ENV');
    if ($appEnv === false || $appEnv === '' ) { $appEnv = 'production'; }
    define('APP_ENV', strtolower($appEnv));
}
if (!defined('MIDTRANS_ENV_CONST')) {
    $midEnv = getenv('MIDTRANS_ENV');
    if ($midEnv === false || $midEnv === '' ) { $midEnv = 'sandbox'; }
    define('MIDTRANS_ENV_CONST', strtolower($midEnv));
}
if (!defined('IS_DEVELOPMENT')) {
    define('IS_DEVELOPMENT', APP_ENV === 'development');
}
