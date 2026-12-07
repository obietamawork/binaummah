<?php
// Debug session state at the start of authenticator page
error_log("🎯 AUTHENTICATOR VIEW START - Session State:");
error_log("   - pending_2fa: " . (isset($_SESSION['pending_2fa']) ? 'true' : 'false'));
error_log("   - temp_user_id: " . (isset($_SESSION['temp_user_id']) ? $_SESSION['temp_user_id'] : 'not set'));
error_log("   - 2fa_session_start: " . (isset($_SESSION['2fa_session_start']) ? $_SESSION['2fa_session_start'] : 'not set'));
error_log("   - session_id: " . session_id());

// Security Check - Pastikan user sudah login (session sudah dimulai di controller)
if (!isset($_SESSION['pending_2fa']) || !isset($_SESSION['temp_user_id'])) {
    error_log("❌ AUTHENTICATOR: Missing session data, redirecting to login");
    error_log("   - pending_2fa exists: " . (isset($_SESSION['pending_2fa']) ? 'YES' : 'NO'));
    error_log("   - temp_user_id exists: " . (isset($_SESSION['temp_user_id']) ? 'YES' : 'NO'));
    header('Location: ' . base_url('req-init50-login1'));
    exit();
}

// Ambil CSRF Token 2FA dari session yang sudah dibuat saat login
require_once __DIR__ . '/../../../helpers/SessionHelper.php';
$csrf_token_2fa = isset($_SESSION['csrf_token_2fa']) ? $_SESSION['csrf_token_2fa'] : ($_SESSION['csrf_token'] ?? '');

// Set 2FA session start time jika belum ada
if (!isset($_SESSION['2fa_session_start'])) {
    $_SESSION['2fa_session_start'] = time();
    error_log("🔄 AUTHENTICATOR: Set new 2fa_session_start: " . $_SESSION['2fa_session_start']);
} else {
    error_log("✅ AUTHENTICATOR: Using existing 2fa_session_start: " . $_SESSION['2fa_session_start']);
}
$session_start_time = $_SESSION['2fa_session_start'];

// Debug headers yang akan dikirim
error_log("🔍 AUTHENTICATOR: Headers yang akan dikirim:");
error_log("   - CSP: default-src 'self'; ...");
error_log("   - X-Frame-Options: DENY");
error_log("   - Cache-Control: akan diset manual");

// Security headers (CSP, etc.) dipusatkan di Controller. Hindari duplikasi di view.
// Cache control tetap dapat diatur di Controller sesuai kebijakan global.

include __DIR__ . '/../../../views/public/header.php';
?>

<!-- CSRF Token untuk ApiClient (gunakan token 2FA yang ada di session) -->
<meta name="csrf-token" content="<?php echo htmlspecialchars($csrf_token_2fa, ENT_QUOTES, 'UTF-8'); ?>">

<main class="min-h-screen flex items-center justify-center bg-gray-50 py-12 px-4">
    <div class="w-full max-w-md mx-auto">
        <!-- 2FA Verification Card -->
        <div class="bg-white rounded-xl shadow-md p-8 border border-gray-200 relative">
            <!-- Header sederhana -->
            <div class="text-center mb-8">
                <div class="w-14 h-14 bg-blue-600 rounded-lg mx-auto mb-4 flex items-center justify-center text-white">
                    <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                    </svg>
                </div>
                <h1 class="text-2xl font-bold text-gray-900">Verifikasi 2FA</h1>
                <p class="text-gray-500 text-sm">Masukkan kode 6 digit dari aplikasi authenticator</p>
                <?php
                    $displayName = $_SESSION['temp_username']
                        ?? $_SESSION['username']
                        ?? $_SESSION['user_email']
                        ?? 'Unknown';
                ?>
                <p class="text-xs text-gray-500 mt-2">User: <?php echo htmlspecialchars($displayName, ENT_QUOTES, 'UTF-8'); ?></p>
            </div>

            <!-- Alert Messages -->
            <div id="alert-container" class="mb-6 hidden">
                <div id="alert-message" class="px-4 py-3 rounded-lg text-sm font-medium"></div>
            </div>

            <!-- Rate Limit Warning untuk 2FA -->
            <div id="rate-limit-warning-2fa" class="mb-6 hidden">
                <div class="px-4 py-3 rounded-lg text-sm font-medium bg-red-100 text-red-800 border border-red-200">
                    <div class="flex items-center">
                        <svg class="w-4 h-4 mr-2" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"/>
                        </svg>
                        <span id="rate-limit-message-2fa">Terlalu banyak percobaan verifikasi. Tunggu <span id="rate-limit-countdown-2fa">0</span> detik.</span>
                    </div>
                </div>
            </div>

            <!-- 2FA Form -->
            <form id="twoFactorForm" action="" method="post" class="space-y-6" autocomplete="off" novalidate>
                <!-- CSRF Token -->
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token_2fa, ENT_QUOTES, 'UTF-8'); ?>" id="csrf_token">
                <!-- CSRF Token khusus 2FA untuk konsistensi dengan controller -->
                <input type="hidden" name="csrf_token_2fa" value="<?php echo htmlspecialchars($csrf_token_2fa, ENT_QUOTES, 'UTF-8'); ?>" id="csrf_token_2fa">
                <!-- Server session start (ms) for twofa.js countdown -->
                <input type="hidden" id="server_session_start" value="<?php echo (int)$session_start_time * 1000; ?>">

                <!-- 2FA Code Input -->
                <div class="space-y-2">
                    <label for="verification_code" class="block text-sm font-semibold text-gray-700">Kode Verifikasi</label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                            <svg class="w-5 h-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                        </div>
                        <input type="text"
                               id="verification_code"
                               name="verification_code"
                               required
                               maxlength="6"
                               pattern="^[0-9]{6}$"
                               inputmode="numeric"
                               class="w-full pl-10 pr-4 py-3 rounded-lg border-2 border-gray-200 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all duration-200 bg-gray-50 focus:bg-white text-center text-xl font-mono tracking-widest"
                               placeholder="6 digit"
                               autocomplete="off"
                               spellcheck="false"
                               data-lpignore="true">
                        <div class="absolute inset-y-0 right-0 pr-3 flex items-center">
                            <div id="code-check" class="hidden">
                                <svg class="w-5 h-5 text-green-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                                </svg>
                            </div>
                            <div id="code-error" class="hidden">
                                <svg class="w-5 h-5 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                                </svg>
                            </div>
                        </div>
                    </div>
                    <div id="code-feedback" class="text-xs text-red-600 hidden"></div>
                    <div class="text-xs text-gray-500">
                        Kode berubah setiap 30 detik
                    </div>
                </div>

                <!-- Countdown Timer -->
                <div class="text-center">
                    <div id="countdown-container" class="inline-flex items-center space-x-2 px-3 py-2 bg-blue-50 rounded-lg">
                        <svg class="w-4 h-4 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        <span class="text-sm text-blue-700">Sesi berakhir dalam: <span id="session-countdown" class="font-mono font-bold">05:00</span></span>
                    </div>
                </div>

                <!-- Submit Button -->
                <button type="submit"
                        id="verifyButton"
                        class="w-full bg-blue-600 hover:bg-blue-700 text-white font-semibold py-3 rounded-lg shadow transition-colors focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 disabled:opacity-50 disabled:cursor-not-allowed disabled:bg-gray-400"
                        disabled>
                    <span id="verifyButtonText">Verifikasi</span>
                    <svg id="verifyLoadingIcon" class="hidden animate-spin -ml-1 mr-3 h-5 w-5 text-white inline" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                    </svg>
                </button>

                <!-- Alternative Actions -->
                <div class="flex items-center justify-between text-sm">
                    <button type="button" id="backupCodeBtn" class="text-blue-600 hover:text-blue-800 font-medium">
                        Gunakan kode cadangan
                    </button>
                    <button type="button" id="logoutBtn" class="text-gray-500 hover:text-gray-700 font-medium">
                        Keluar
                    </button>
                </div>

                <!-- Security Notice -->
                <div class="text-xs text-gray-500 text-center mt-4">
                    <div class="flex items-center justify-center space-x-2">
                        <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M5 9V7a5 5 0 0110 0v2a2 2 0 012 2v5a2 2 0 01-2 2H5a2 2 0 01-2-2v-5a2 2 0 012-2zm8-2v2H7V7a3 3 0 016 0z" clip-rule="evenodd"/>
                        </svg>
                        <span>Autentikasi Dua Faktor Aktif</span>
                    </div>
                    <p class="mt-1">Maksimal 3 percobaan verifikasi per sesi</p>
                </div>
            </form>

            <!-- Footer kecil -->
            <div class="mt-6 text-center text-xs text-gray-400">
                <p>&copy; 2025 Bina Ummah</p>
            </div>
        </div>
    </div>
</main>

<!-- Load page script (SweetAlert2 sudah dimuat dari public header) -->
<script src="<?= asset_url('js/public/ApiClient.js') ?>" defer></script>
<script src="<?= asset_url('js/public/auth/twofa.js') ?>" defer></script>

<?php include __DIR__ . '/../../../views/public/footer.php'; ?>
