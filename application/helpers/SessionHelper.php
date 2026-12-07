<?php
/**
 * SessionHelper
 * Helper kecil untuk memastikan sesi dimulai dengan aman dan konsisten.
 */

if (!function_exists('ensure_session_started')) {
    /**
     * Pastikan session sudah aktif sebelum digunakan.
     */
    function ensure_session_started(): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            // Samakan parameter cookie sesi di semua entry point (index.php, secure-asset.php, API)
            @ini_set('session.use_strict_mode', '1');
            @ini_set('session.cookie_httponly', '1');
            // Gunakan Lax agar cookie terkirim pada top-level redirect (Google OAuth/2FA redirect)
            @ini_set('session.cookie_samesite', 'Lax');
            // Pastikan cookie tersedia di seluruh path aplikasi
            @ini_set('session.cookie_path', '/');
            // Set session timeout ke 8 jam (28800 detik)
            @ini_set('session.gc_maxlifetime', '28800');
            @ini_set('session.cookie_lifetime', '28800');
            if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
                @ini_set('session.cookie_secure', '1');
            }

            // Set cookie domain agar berlaku di www dan non-www (skip localhost/IP)
            $host = $_SERVER['HTTP_HOST'] ?? '';
            if ($host) {
                // buang port jika ada
                $host = preg_replace('~:\\d+$~', '', strtolower($host));
                // skip jika localhost atau IPv4/IPv6
                $isLocal = ($host === 'localhost') || filter_var($host, FILTER_VALIDATE_IP);
                if (!$isLocal) {
                    // ambil domain apex (contoh binaummah.com)
                    if (preg_match('~([a-z0-9-]+\.[a-z]{2,})$~i', $host, $m)) {
                        $apex = $m[1];
                        if ($apex) {
                            @ini_set('session.cookie_domain', '.' . $apex);
                        }
                    }
                }
            }

            if (!headers_sent()) {
                session_start();
            }

            // Normalisasi cookie sesi apabila browser mengirim beberapa PHPSESSID
            try {
                _normalize_session_cookie();
            } catch (\Throwable $e) { /* noop */ }
        }
    }
}

if (!function_exists('_normalize_session_cookie')) {
    /**
     * Hapus duplikasi cookie sesi (host-only vs domain apex) dan pastikan hanya 1 cookie aktif.
     * Menargetkan kasus di mana header Cookie mengandung beberapa PHPSESSID sehingga PHP bisa membaca sesi yang salah.
     */
    function _normalize_session_cookie(): void
    {
        // Pastikan sesi aktif
        if (session_status() !== PHP_SESSION_ACTIVE) return;

        $sid = session_id();
        if ($sid === '') return;

        $cookieHeader = (string)($_SERVER['HTTP_COOKIE'] ?? '');
        $name = session_name();
        // Hitung berapa kali nama cookie sesi muncul
        $occurrences = 0;
        if ($cookieHeader !== '' && $name !== '') {
            // Cari semua kemunculan nama cookie sesi
            $pattern = '/(?:^|;\s*)' . preg_quote($name, '/') . '=/i';
            if (preg_match_all($pattern, $cookieHeader, $m)) {
                $occurrences = (int)count($m[0]);
            }
        }

        // Dapatkan domain apex jika ada
        $host = $_SERVER['HTTP_HOST'] ?? '';
        $apex = '';
        if ($host) {
            $host = preg_replace('~:\\d+$~', '', strtolower($host));
            $isLocal = ($host === 'localhost') || filter_var($host, FILTER_VALIDATE_IP);
            if (!$isLocal && preg_match('~([a-z0-9-]+\.[a-z]{2,})$~i', $host, $mm)) {
                $apex = $mm[1];
            }
        }

        $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
        $cookieParams = session_get_cookie_params();
        $path = $cookieParams['path'] ?: '/';

        // Jika ada lebih dari 1, lakukan pembersihan terhadap kedua varian host-only dan domain apex
        if ($occurrences > 1) {
            // Hapus host-only
            @setcookie($name, '', time() - 3600, $path, '', $secure, true);
            // Hapus domain apex (jika tersedia)
            if ($apex) {
                @setcookie($name, '', time() - 3600, $path, '.' . $apex, $secure, true);
            }
        }

        // Set cookie sesi yang benar di domain apex (jika tersedia), agar konsisten lintas subdomain
        if ($apex) {
            @setcookie($name, $sid, time() + (int)($cookieParams['lifetime'] ?: 0), $path, '.' . $apex, $secure, true);
        } else {
            // fallback host-only untuk localhost/IP
            @setcookie($name, $sid, time() + (int)($cookieParams['lifetime'] ?: 0), $path, '', $secure, true);
        }
    }
}

if (!function_exists('session_regenerate_secure')) {
    /**
     * Regenerasi session ID secara aman (menghapus session lama).
     */
    function session_regenerate_secure(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
    }
}

if (!function_exists('csrf_token')) {
    /**
     * Dapatkan/generate CSRF token dan simpan di session.
     *
     * @param string $fieldName
     * @return string
     */
    function csrf_token(string $fieldName = 'csrf_token'): string
    {
        ensure_session_started();
        if (empty($_SESSION[$fieldName])) {
            $_SESSION[$fieldName] = bin2hex(random_bytes(32));
        }
        return $_SESSION[$fieldName];
    }
}

if (!function_exists('validate_csrf_token')) {
    /**
     * Validasi token CSRF dari input (POST/header) terhadap token di session.
     *
     * @param string|null $providedToken
     * @param string $fieldName
     * @return bool
     */
    function validate_csrf_token(?string $providedToken, string $fieldName = 'csrf_token'): bool
    {
        ensure_session_started();
        $sessionToken = $_SESSION[$fieldName] ?? '';
        return !empty($providedToken) && !empty($sessionToken) && hash_equals($sessionToken, $providedToken);
    }
}

if (!function_exists('is_admin_authenticated')) {
    /**
     * Cek autentikasi admin dan peran yang diizinkan.
     *
     * @param array $allowedRoles
     * @return bool
     */
    function is_admin_authenticated(array $allowedRoles = ['admin', 'super_admin', 'superadmin']): bool
    {
        ensure_session_started();
        // Terima nilai truthy (true, 1, '1') untuk kompatibilitas serialisasi session
        $loggedIn = isset($_SESSION['logged_in']) && (($_SESSION['logged_in'] === true) || ($_SESSION['logged_in'] === 1) || ($_SESSION['logged_in'] === '1'));
        if (!$loggedIn) { return false; }

        $role = (string)($_SESSION['user_role'] ?? 'guest');
        // Normalize comparisons to be case-insensitive and tolerant to underscore/dash
        $normalize = function($v) {
            $v = strtolower((string)$v);
            return str_replace(['-', ' '], ['_', ''], $v);
        };
        $normalizedAllowed = array_map($normalize, $allowedRoles);
        $normalizedRole = $normalize($role);
        $roleAllowed = in_array($normalizedRole, $normalizedAllowed, true);
        if (!$roleAllowed) { return false; }

        // Jika flag admin_authenticated tidak ada/false, tetap izinkan jika logged_in dan roleAllowed (fallback aman)
        $adminAuth = isset($_SESSION['admin_authenticated']) && (($_SESSION['admin_authenticated'] === true) || ($_SESSION['admin_authenticated'] === 1) || ($_SESSION['admin_authenticated'] === '1'));
        return $adminAuth || ($loggedIn && $roleAllowed);
    }
}

if (!function_exists('enforce_admin_authenticated')) {
    /**
     * Enforce admin authentication; kirim 403 dan exit jika tidak valid.
     *
     * @param array $allowedRoles
     * @return void
     */
    function enforce_admin_authenticated(array $allowedRoles = ['admin', 'super_admin']): void
    {
        if (!is_admin_authenticated($allowedRoles)) {
            // Samakan respon agar tidak bocor (gunakan 404)
            if (function_exists('send_sanitized_404')) {
                send_sanitized_404();
            } else {
                http_response_code(404);
                // Minimal: tampilkan halaman 404 publik jika tersedia tanpa pesan sensitif
                $file = dirname(__DIR__) . '/views/public/404.php';
                if (is_file($file)) { include $file; }
                exit;
            }
        }
    }
}

if (!function_exists('secure_session_destroy')) {
    /**
     * Hancurkan sesi secara aman dan hapus cookie terkait.
     */
    function secure_session_destroy(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            // Hapus semua data session
            $_SESSION = [];

            // Hapus cookie sesi jika ada
            if (ini_get('session.use_cookies')) {
                $params = session_get_cookie_params();
                setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
            }

            session_destroy();
        }
    }
}
