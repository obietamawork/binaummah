<?php
header('Content-Type: application/json');

try {
    require_once __DIR__ . '/../../libraries/GoogleAuthenticator.php';

    // Get user info from POST data
    $userName = $_POST['user_name'] ?? 'BMT User';
    $userEmail = $_POST['user_email'] ?? 'user@bmtbinaummah.com';

    error_log("2FA GENERATE DEBUG: userName = $userName, userEmail = $userEmail");

    $ga = new GoogleAuthenticator();
    $secret = $ga->generateSecretKey();
    $codes = $ga->generateRecoveryCodes();
    $qrUrl = $ga->getQrCodeUrl($userEmail, $secret, 'BMT Bina Ummah');
    $manualKey = $ga->getManualEntryKey($secret);

    error_log("2FA GENERATE DEBUG: Secret generated = " . substr($secret, 0, 10) . "...");
    error_log("2FA GENERATE DEBUG: Recovery codes = " . json_encode($codes));

    echo json_encode([
        'success' => true,
        'message' => '2FA Generate berhasil!',
        'data' => [
            'secret' => $secret,
            'manual_entry_key' => trim($manualKey),
            'qr_code_url' => $qrUrl,
            'recovery_codes' => $codes,
            'user_name' => $userName,
            'user_email' => $userEmail,
            'issuer' => 'BMT Bina Ummah',
            'generated_at' => date('Y-m-d H:i:s')
        ],
        'instructions' => [
            'step1' => 'Scan QR code dengan Google Authenticator app',
            'step2' => 'Atau masukkan manual key: ' . trim($manualKey),
            'step3' => 'Masukkan 6-digit code untuk verifikasi',
            'step4' => 'Simpan recovery codes di tempat aman'
        ]
    ]);

} catch (Exception $e) {
    error_log("2FA GENERATE ERROR: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Error: ' . $e->getMessage(),
        'file' => $e->getFile(),
        'line' => $e->getLine()
    ]);
}
?>
