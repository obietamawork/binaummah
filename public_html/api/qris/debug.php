<?php
require_once dirname(__DIR__).'/_env_bootstrap.php';
// QRIS / Midtrans debug endpoint – ONLY for development.
// Auto-disabled when APP_ENV != development unless a signed override is added later.
header('Content-Type: application/json; charset=utf-8');

// Basic guard
$appEnv = getenv('APP_ENV') ?: 'production';
$lowerEnv = strtolower($appEnv);
$tokenEnv = getenv('DEBUG_ENDPOINT_TOKEN') ?: '';
$providedToken = $_GET['debug_token'] ?? ($_SERVER['HTTP_X_DEBUG_TOKEN'] ?? '');
$allow = ($lowerEnv === 'development');
if (!$allow && $tokenEnv && hash_equals($tokenEnv, $providedToken)) {
    $allow = true; // token override
}
if (!$allow) {
    http_response_code(403);
    echo json_encode([
        'success' => false,
        'message' => 'Disabled outside development',
        'hint' => $tokenEnv ? 'Provide correct debug_token parameter' : 'Set APP_ENV=development or define DEBUG_ENDPOINT_TOKEN',
        'app_env' => $appEnv
    ]);
    exit;
}

// Minimal helper to mask sensitive values
$mask = function($v){
    $v = (string)$v; $l=strlen($v); if($l<=8) return $l?str_repeat('*',$l):''; return substr($v,0,4).str_repeat('*',$l-8).substr($v,-4);
};

$resp = [
    'success' => true,
    'app_env' => $appEnv,
    'env' => [
        'APP_ENV' => getenv('APP_ENV'),
        'DEBUG_LOG' => getenv('DEBUG_LOG'),
        'MIDTRANS_FORCE_SANDBOX' => getenv('MIDTRANS_FORCE_SANDBOX'),
        'MIDTRANS_PRODUCTION' => getenv('MIDTRANS_PRODUCTION'),
        'MIDTRANS_CLIENT_KEY_mask' => $mask(getenv('MIDTRANS_CLIENT_KEY')),
        'MIDTRANS_SERVER_KEY_mask' => $mask(getenv('MIDTRANS_SERVER_KEY')),
        'MIDTRANS_MERCHANT_ID' => getenv('MIDTRANS_MERCHANT_ID'),
        'TOKEN_OVERRIDE' => $tokenEnv ? 'configured' : 'not_set'
    ],
    'database_override_row' => null,
    'midtrans_config' => null,
    'warnings' => []
];

// Try fetch qris_dinamis row to show if DB overrides env
try {
    if (class_exists('Database')) {
        $db = \Database::getInstance()->getConnection();
    } else {
        // load core Database if not loaded
        $dbFile = PROJECT_ROOT . '/application/config/Database.php';
        if (file_exists($dbFile)) require_once $dbFile;
        if (class_exists('Database')) {
            $db = \Database::getInstance()->getConnection();
        }
    }
    if (isset($db)) {
        $stmt = $db->query("SELECT id, merchant_id, status,
            LEFT(client_key,8) as client_key_prefix,
            LEFT(REPLACE(server_key,'\t',''),8) as server_key_prefix,
            ASCII(SUBSTRING(server_key,1,1)) as server_key_first_ord_raw
            FROM qris_dinamis WHERE status='aktif' ORDER BY id ASC LIMIT 1");
        if ($row = $stmt->fetch(\PDO::FETCH_ASSOC)) {
            $resp['database_override_row'] = $row;
        }
    } else {
        $resp['warnings'][] = 'Database class not available.';
    }
} catch (\Throwable $e) {
    $resp['warnings'][] = 'DB error: '.$e->getMessage();
}

// Load MidtransConfig
try {
    $cfgFile = PROJECT_ROOT . '/application/pembayaran/midtrans/MidtransConfig.php';
    if (file_exists($cfgFile)) require_once $cfgFile; else $resp['warnings'][] = 'MidtransConfig file missing';
    if (class_exists('Pembayaran\\Midtrans\\MidtransConfig')) {
        \Pembayaran\Midtrans\MidtransConfig::init();
        $resp['midtrans_config'] = \Pembayaran\Midtrans\MidtransConfig::debugInfo();
    } else {
        $resp['warnings'][] = 'MidtransConfig class not found after include.';
    }
} catch (\Throwable $e) {
    $resp['warnings'][] = 'MidtransConfig init error: '.$e->getMessage();
}

// Environment summary (new unified key format; no legacy SB checks needed)
$resp['env']['MIDTRANS_ENV'] = getenv('MIDTRANS_ENV') ?: '(unset)';

echo json_encode($resp, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
exit;
