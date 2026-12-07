<?php
/**
 * 🔐 Google Authenticator (2FA) Library untuk BMT Bina Ummah
 *
 * Menggunakan spomky-labs/otphp library untuk TOTP implementation
 * Recovery codes diimplementasikan secara custom (bukan bagian dari OTPHP)
 *
 * Features:
 * - TOTP Code Generation & Verification (via OTPHP)
 * - QR Code Generation untuk Google Authenticator
 * - Recovery Codes Generation (8-digit numeric format)
 * - Recovery Codes Verification dengan one-time usage
 *
 * @package BMT Bina Ummah
 * @author BMT Development Team
 * @version 2.1.0
 * @since 2025-08-07
 * @requires spomky-labs/otphp ^10.0
 */

// Cari path vendor yang benar
$vendorPaths = [
    __DIR__ . '/../../vendor/autoload.php',        // dari application/libraries/
    __DIR__ . '/../../../vendor/autoload.php',     // alternatif path
    dirname(__DIR__, 3) . '/vendor/autoload.php'   // menggunakan dirname
];

$autoloadPath = null;
foreach ($vendorPaths as $path) {
    if (file_exists($path)) {
        $autoloadPath = $path;
        break;
    }
}

if ($autoloadPath) {
    require_once $autoloadPath;
} else {
    throw new Exception('Vendor autoload tidak ditemukan. Pastikan composer install sudah dijalankan.');
}

// Conditional uses: only valid after composer install
if (class_exists('OTPHP\\TOTP')) { class_exists('OTPHP\\TOTP'); }
// Endroid QR library not installed; skip conditional
// Bacon QR classes will be referenced conditionally via fully-qualified names

class GoogleAuthenticator {

    /**
     * Generate secret key untuk 2FA
     */
    public function generateSecretKey() {
    if (!class_exists('OTPHP\\TOTP')) {
            throw new Exception('Library OTPHP belum terpasang');
        }
    $totp = \OTPHP\TOTP::create();
        return $totp->getSecret();
    }

    /**
     * Generate QR code URL untuk Google Authenticator
     */
    public function getQrCodeUrl($accountName, $secret, $issuer = 'BMT Bina Ummah') {
    if (!class_exists('OTPHP\\TOTP')) {
            throw new Exception('Library OTPHP belum tersedia');
        }
    $totp = \OTPHP\TOTP::create($secret);
        $totp->setLabel($accountName);
        $totp->setIssuer($issuer);

        $provisioningUri = $totp->getProvisioningUri();

        // First preference: BaconQrCode with SVG backend (no GD/Imagick dependency)
        try {
            if (class_exists('BaconQrCode\\Writer') && class_exists('BaconQrCode\\Renderer\\Image\\SvgImageBackEnd')) {
                error_log('2FA QR: trying Bacon SVG backend');
                $renderer = new \BaconQrCode\Renderer\ImageRenderer(
                    new \BaconQrCode\Renderer\RendererStyle\RendererStyle(200),
                    new \BaconQrCode\Renderer\Image\SvgImageBackEnd()
                );
                $writer = new \BaconQrCode\Writer($renderer);
                $svgData = $writer->writeString($provisioningUri);
                error_log('2FA QR: using Bacon SVG (data URI)');
                return 'data:image/svg+xml;base64,' . base64_encode($svgData);
            }
        } catch (\Throwable $e) {
            error_log('2FA QR: Bacon SVG failed - ' . $e->getMessage());
        }

    // Endroid QR removed (not installed) – rely on Bacon or final external fallback

        // Fallback 2: Use BaconQrCode (if available) to generate local data URI (prefer PNG, then SVG)
        try {
            if (class_exists('BaconQrCode\\Writer')) {
                // Try Imagick backend first, fallback to GD if Imagick not available
                $backend = null;
                if (class_exists('BaconQrCode\\Renderer\\Image\\ImagickImageBackEnd')) {
                    error_log('2FA QR: trying Bacon Imagick backend');
                    $backend = new \BaconQrCode\Renderer\Image\ImagickImageBackEnd();
                } elseif (class_exists('BaconQrCode\\Renderer\\Image\\GdImageBackEnd')) {
                    error_log('2FA QR: trying Bacon GD backend');
                    $backend = new \BaconQrCode\Renderer\Image\GdImageBackEnd();
                } elseif (class_exists('BaconQrCode\\Renderer\\Image\\SvgImageBackEnd')) {
                    // SVG tidak butuh ekstensi GD/Imagick; aman untuk lingkungan minimal
                    error_log('2FA QR: falling back to Bacon SVG backend');
                    $backend = new \BaconQrCode\Renderer\Image\SvgImageBackEnd();
                }

                if ($backend) {
                    $renderer = new \BaconQrCode\Renderer\ImageRenderer(
                        new \BaconQrCode\Renderer\RendererStyle\RendererStyle(200),
                        $backend
                    );
                    $writer = new \BaconQrCode\Writer($renderer);
                    $imgData = $writer->writeString($provisioningUri);

                    // Deteksi tipe backend untuk menentukan MIME type yang tepat
                    if ($backend instanceof \BaconQrCode\Renderer\Image\SvgImageBackEnd) {
                        // Pastikan prefix data URI sesuai SVG
                        error_log('2FA QR: using Bacon SVG (data URI) [fallback block]');
                        return 'data:image/svg+xml;base64,' . base64_encode($imgData);
                    }

                    // Default: anggap PNG (Imagick/GD backends)
                    error_log('2FA QR: using Bacon PNG (data URI)');
                    return 'data:image/png;base64,' . base64_encode($imgData);
                }
            }
        } catch (\Throwable $e) {
            error_log('2FA QR: Bacon fallback failed - ' . $e->getMessage());
        }

        // Final fallback: Use Google Charts URL (note: may be blocked by CSP if external domains are disallowed)
        $encoded = rawurlencode($provisioningUri);
        error_log('2FA QR: using Google Charts (external URL)');
        return "https://chart.googleapis.com/chart?chs=200x200&cht=qr&chl={$encoded}";
    }

    /**
     * Generate recovery codes (Custom Implementation)
     *
     * NOTE: Recovery codes BUKAN bagian dari OTPHP library atau standar TOTP.
     * Ini adalah implementasi custom untuk backup access ketika device hilang.
     *
     * Format: 8-digit angka untuk kemudahan manual input
     * Example: ["12345678", "87654321", ...]
     *
     * @param int $count Jumlah recovery codes yang di-generate (default: 8)
     * @return array Array berisi recovery codes dalam format 8-digit numeric
     */
    public function generateRecoveryCodes($count = 8) {
        $codes = [];
        for ($i = 0; $i < $count; $i++) {
            // Generate 8-digit numeric recovery code
            $codes[] = str_pad(mt_rand(0, 99999999), 8, '0', STR_PAD_LEFT);
        }
        return $codes;
    }

    /**
     * Verify 2FA code
     */
    public function verifyCode($secret, $code, $window = 1) {
    if (!class_exists('OTPHP\\TOTP')) return false;
    $totp = \OTPHP\TOTP::create($secret);
    return $totp->verify($code, null, $window);
    }

    /**
     * Verify recovery code (Custom Implementation)
     *
     * NOTE: Recovery code verification bukan bagian dari OTPHP/TOTP standard.
     * Implementasi custom dengan one-time usage pattern.
     *
     * @param array $storedCodes Array recovery codes yang tersimpan di database
     * @param string $inputCode User input recovery code (akan dinormalisasi)
     * @return array ['valid' => bool, 'remaining_codes' => array]
     */
    public function verifyRecoveryCode($storedCodes, $inputCode) {
        // Normalize input - remove spaces and ensure 8 digits
        $inputCode = preg_replace('/[^0-9]/', '', $inputCode);
        $inputCode = str_pad($inputCode, 8, '0', STR_PAD_LEFT);

        // Check if code exists in stored codes
        $codeIndex = array_search($inputCode, $storedCodes);

        if ($codeIndex !== false) {
            // Remove used code from array
            unset($storedCodes[$codeIndex]);
            $remainingCodes = array_values($storedCodes); // Reindex array

            return [
                'valid' => true,
                'remaining_codes' => $remainingCodes
            ];
        }

        return [
            'valid' => false,
            'remaining_codes' => $storedCodes
        ];
    }

    /**
     * Generate current code (untuk testing)
     */
    public function getCode($secret) {
    if (!class_exists('OTPHP\\TOTP')) {
            throw new Exception('OTPHP tidak tersedia');
        }
    $totp = \OTPHP\TOTP::create($secret);
        return $totp->now();
    }

    /**
     * Create TOTP object dari secret
     */
    public function createTOTP($secret) {
    if (!class_exists('OTPHP\\TOTP')) {
            throw new Exception('OTPHP tidak tersedia');
        }
    return \OTPHP\TOTP::create($secret);
    }

    /**
     * Get QR code image URL dengan Google Charts
     */
    public function getQrCodeImage($accountName, $secret, $issuer = 'BMT Bina Ummah', $size = 200) {
    if (!class_exists('OTPHP\\TOTP')) {
            throw new Exception('OTPHP tidak tersedia');
        }
    $totp = \OTPHP\TOTP::create($secret);
        $totp->setLabel($accountName);
        $totp->setIssuer($issuer);

        $provisioningUri = $totp->getProvisioningUri();

        // Generate QR code locally (data URI) with requested size
    // Without Endroid library, delegate to getQrCodeUrl() which already handles Bacon + fallback
    return $this->getQrCodeUrl($accountName, $secret, $issuer);
    }

    /**
     * Validate secret key format
     */
    public function isValidSecret($secret) {
        try {
            if (!class_exists('OTPHP\\TOTP')) return false;
            $totp = \OTPHP\TOTP::create($secret);
            return true;
        } catch (Exception $e) {
            return false;
        }
    }

    /**
     * Get periode waktu saat ini (untuk debugging)
     */
    public function getCurrentTimeSlice() {
        return floor(time() / 30);
    }

    /**
     * Generate manual setup key (formatted untuk user)
     */
    public function getManualEntryKey($secret) {
        // Format secret dalam grup 4 karakter untuk kemudahan entry
        return chunk_split($secret, 4, ' ');
    }
}
?>
