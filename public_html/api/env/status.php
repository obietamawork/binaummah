<?php
require_once dirname(__DIR__).'/_env_bootstrap.php';
header('Content-Type: application/json; charset=utf-8');
$appEnv = getenv('APP_ENV') ?: 'production';
$midEnv = getenv('MIDTRANS_ENV') ?: '(unset)';
$debug = (getenv('DEBUG_LOG') === '1');
$src = [];
// Derive Midtrans effective mode by reusing MidtransConfig debug if available
try {
  $cfgPath = dirname(__DIR__,2) . '/pembayaran/midtrans/MidtransConfig.php'; // relative adjust if needed
  $root = dirname(__DIR__,3); // project root
  $cfgFull = $root . '/application/pembayaran/midtrans/MidtransConfig.php';
  if (file_exists($cfgFull)) require_once $cfgFull;
  if (class_exists('Pembayaran\\Midtrans\\MidtransConfig')) {
    \Pembayaran\Midtrans\MidtransConfig::init();
    $src = \Pembayaran\Midtrans\MidtransConfig::debugInfo();
  }
} catch (\Throwable $e) {
  $src = ['error' => $e->getMessage()];
}
echo json_encode([
  'app_env' => $appEnv,
  'midtrans_env_var' => $midEnv,
  'debug_assets' => $debug,
  'midtrans_effective' => $src['is_production'] ?? null,
  'midtrans_source' => $src['source'] ?? null
], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
exit;