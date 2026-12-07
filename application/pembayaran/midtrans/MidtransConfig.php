<?php
/**
 * MidtransConfig Loader
 * - Loads server_key & client_key securely (future: from secure storage)
 * - Wraps \Midtrans\Config setup
 */
namespace Pembayaran\Midtrans;

use Database; // existing singleton

class MidtransConfig
{
    private static $initialized = false;
    private static $serverKey;
    private static $clientKey;
    private static $merchantId;
    private static $isProduction = false; // default sandbox (ubah ke true di deployment production)
    private static $source = 'unknown';
    private static $fallbackReason = '';

    /**
     * Inisialisasi konfigurasi Midtrans.
     * Prioritas sumber credential:
     *  1. Tabel qris_dinamis (kolom: client_key, server_key)
     *  2. Environment variable MIDTRANS_CLIENT_KEY & MIDTRANS_SERVER_KEY
     *  3. Dummy fallback (harus diganti)
     */
    public static function init(): void
    {
        if (self::$initialized) return;

        $db = Database::getInstance()->getConnection();
        $client = getenv('MIDTRANS_CLIENT_KEY') ?: '';
        $server = getenv('MIDTRANS_SERVER_KEY') ?: '';
        $merchant = '';

    try {
            // Ambil baris aktif pertama (diasumsikan id=1)
                $stmt = $db->prepare("SELECT merchant_id, client_key, server_key, status FROM qris_dinamis WHERE status='aktif' ORDER BY id ASC LIMIT 1");
            $stmt->execute();
            if ($row = $stmt->fetch(\PDO::FETCH_ASSOC)) {
                // Override env jika ada nilai di DB
                if (!empty($row['client_key'])) $client = $row['client_key'];
                if (!empty($row['server_key'])) $server = $row['server_key'];
                $merchant = $row['merchant_id'] ?? '';
        self::$source = 'database';
            }
        } catch (\Exception $e) {
            // Silent fail -> fallback ke env
        if ($client || $server) self::$source = 'env';
        }

        if ($server === '' || $client === '') {
            $missing = [];
            if ($server === '') $missing[] = 'server_key';
            if ($client === '') $missing[] = 'client_key';
            self::$fallbackReason = 'Missing: '.implode(',', $missing).'; src='.self::$source.' envLenSrv='.strlen(getenv('MIDTRANS_SERVER_KEY')?:'').' envLenCli='.strlen(getenv('MIDTRANS_CLIENT_KEY')?:'');
            // Fallback development dummy (WAJIB diganti di server)
            if ($server === '') $server = 'CHANGE_SERVER_KEY';
            if ($client === '') $client = 'CHANGE_CLIENT_KEY';
            if (self::$source === 'unknown') self::$source = 'fallback'; else self::$source .= '|fallback';
        }

        // Sanitize credentials (remove hidden whitespace / control chars that can break auth)
        $sanitize = function($v){
            $v = (string)$v;
            // Remove common leading/trailing whitespace & control characters (tab, CR, LF)
            $v = trim($v);
            $v = preg_replace('/[\r\n\t\v\f]/','',$v);
            // Remove zero-width & non-printable unicode (basic)
            $v = preg_replace('/[\x{200B}-\x{200D}\x{2060}\x{FEFF}]/u','',$v);
            return $v;
        };
        $server = $sanitize($server);
        $client = $sanitize($client);

        self::$serverKey  = $server;
        self::$clientKey  = $client;
        self::$merchantId = $merchant;

        // Environment resolution (updated for unified key format without SB- prefix):
        // Priority:
        //  1. MIDTRANS_ENV=sandbox|production (or dev/development/test -> sandbox)
        //  2. MIDTRANS_FORCE_SANDBOX=1 (backward compatibility)
        //  3. MIDTRANS_PRODUCTION=1 (legacy flag)
        //  4. Legacy prefix auto-detect (only to support older keys with sb-mid-server-)
        //  5. Default: sandbox (safer)
        $explicitEnv = getenv('MIDTRANS_ENV');
        $forceSandbox = getenv('MIDTRANS_FORCE_SANDBOX');
        $legacyProd   = getenv('MIDTRANS_PRODUCTION');

    $normalized = $explicitEnv ? strtolower(trim($explicitEnv)) : '';
    $explicitSet = $normalized !== '';
        if ($normalized !== '') {
            if (in_array($normalized, ['sandbox','dev','development','test','staging'], true)) {
                self::$isProduction = false; self::$source .= '|MIDTRANS_ENV';
            } elseif (in_array($normalized, ['prod','production','live'], true)) {
                self::$isProduction = true; self::$source .= '|MIDTRANS_ENV';
            } else {
                // Unknown value -> fallback sandbox
                self::$isProduction = false; self::$source .= '|MIDTRANS_ENV_unknown';
            }
        } elseif ($forceSandbox !== false && in_array(strtolower($forceSandbox), ['1','true','yes'], true)) {
            self::$isProduction = false; self::$source .= '|forceSandbox';
        } elseif ($legacyProd !== false) {
            self::$isProduction = in_array(strtolower($legacyProd), ['1','true','yes','prod','production'], true); self::$source .= '|legacyFlag';
        } else {
            // Legacy auto-detect retained only for old prefixed sandbox keys
            $srvLower = strtolower(self::$serverKey);
            if (strpos($srvLower, 'sb-mid-server-') === 0) {
                self::$isProduction = false; self::$source .= '|legacyPrefixSandbox';
            } else {
                // Default tentative: sandbox first
                self::$isProduction = false; self::$source .= '|defaultSandbox';
            }
        }

        // Heuristic: jika tidak ada MIDTRANS_ENV eksplisit & tidak force sandbox & key tidak punya prefix sandbox
        // dan pola key tampak production (misal mulai dengan 'Mid-' atau panjang > 30 tanpa 'sb-'), set production.
        // Optional heuristic (disabled by default). Only enabled if MIDTRANS_ENABLE_HEURISTIC=1
        if (!self::$isProduction) {
            $enableHeuristic = getenv('MIDTRANS_ENABLE_HEURISTIC');
            if ($enableHeuristic && in_array(strtolower($enableHeuristic), ['1','true','yes'], true)) {
                $srv = self::$serverKey;
                $lower = strtolower($srv);
                $looksSandbox = (strpos($lower,'sb-mid-server-') === 0) || (strpos($lower,'sb-') === 0);
                if (!$explicitSet && $forceSandbox === false && !$looksSandbox) {
                    // Avoid flipping if dummy placeholder
                    if (strpos($srv,'CHANGE_SERVER_KEY') === false && strlen($srv) > 25) {
                        self::$isProduction = true;
                        self::$source .= '|heuristicProdKey';
                    }
                }
            }
        }

        // Hard safety: local development host should never run production mode unless explicitly forced via MIDTRANS_ENV
        $isLocalHost = isset($_SERVER['SERVER_NAME']) && in_array($_SERVER['SERVER_NAME'], ['localhost','127.0.0.1']);
        $isLocalIp   = isset($_SERVER['REMOTE_ADDR']) && in_array($_SERVER['REMOTE_ADDR'], ['127.0.0.1','::1']);
        if (!$explicitSet && ($isLocalHost || $isLocalIp)) {
            if (self::$isProduction) {
                self::$source .= '|forceLocalSandbox';
            }
            self::$isProduction = false; // force sandbox locally when not explicitly overridden
        }

        \Midtrans\Config::$isProduction = self::$isProduction;
        \Midtrans\Config::$serverKey    = self::$serverKey;
        \Midtrans\Config::$clientKey    = self::$clientKey;
        \Midtrans\Config::$isSanitized  = true;
        \Midtrans\Config::$is3ds        = true;

        self::$initialized = true;
    }

    public static function merchantId(): ?string { return self::$merchantId; }
    public static function clientKey(): ?string { return self::$clientKey; }
    public static function serverKey(): ?string { return self::$serverKey; }
    public static function source(): string { return self::$source; }
    public static function debugInfo(): array {
        return [
            'initialized' => self::$initialized,
            'source' => self::$source,
            'server_key_len' => strlen((string)self::$serverKey),
            'client_key_len' => strlen((string)self::$clientKey),
            'is_production' => self::$isProduction,
            'server_key_mask' => self::mask(self::$serverKey),
            'client_key_mask' => self::mask(self::$clientKey),
            'server_key_first_ord' => strlen(self::$serverKey)? ord(self::$serverKey[0]) : null,
            'client_key_first_ord' => strlen(self::$clientKey)? ord(self::$clientKey[0]) : null,
            'fallback_reason' => self::$fallbackReason ?: null
        ];
    }
    private static function mask($v){
        $v = (string)$v; $l=strlen($v); if($l<=8) return $l?str_repeat('*',$l):''; return substr($v,0,4).str_repeat('*',$l-8).substr($v,-4);
    }
    /**
     * Helper publik untuk mengetahui environment aktif.
     */
    public static function isProduction(): bool { return self::$isProduction; }
}
