<?php
class Controller {
    public function __construct() {
        // Siapkan CSP Nonce per-request
        if (empty($GLOBALS['CSP_NONCE'])) {
            try {
                $GLOBALS['CSP_NONCE'] = rtrim(strtr(base64_encode(random_bytes(16)), '+/', '-_'), '=');
            } catch (\Exception $e) {
                $GLOBALS['CSP_NONCE'] = bin2hex(random_bytes(16));
            }
        }

        // Header keamanan global (hindari duplikasi jika sudah terkirim)
        if (!headers_sent()) {
            $nonce = $GLOBALS['CSP_NONCE'];

            // Content Security Policy ketat dengan nonce (minim CDN)
            $ALLOW_CDN = (getenv('ALLOW_CDN') === '1');

            $scriptSrc = ["'self'", "'nonce-{$nonce}'", 'https://maps.googleapis.com', 'https://maps.gstatic.com'];
            $styleSrc = ["'self'", "'unsafe-inline'"];
            $styleSrcElem = ["'self'", "'unsafe-inline'"];
            $fontSrc = ["'self'", 'data:'];

            if ($ALLOW_CDN) {
                // Izinkan CDN hanya bila diaktifkan eksplisit via env
                $cdnHosts = ['https://cdn.jsdelivr.net', 'https://cdnjs.cloudflare.com', 'https://unpkg.com', 'https://code.jquery.com'];
                $scriptSrc = array_merge($scriptSrc, $cdnHosts);
                $styleSrc = array_merge($styleSrc, ['https://fonts.googleapis.com'], $cdnHosts);
                $styleSrcElem = array_merge($styleSrcElem, ['https://fonts.googleapis.com'], $cdnHosts);
                $fontSrc = array_merge($fontSrc, ['https://fonts.gstatic.com']);
            }

            // TIGHTER CSP: Hilangkan wildcard https: di connect-src, tambahkan domain spesifik Midtrans & peta
            $csp =
                "default-src 'self'; " .
                "script-src " . implode(' ', $scriptSrc) . "; " .
                "style-src " . implode(' ', $styleSrc) . "; " .
                "style-src-elem " . implode(' ', $styleSrcElem) . "; " .
                "font-src " . implode(' ', $fontSrc) . "; " .
                // Gambar dari sumber terpercaya saja (hilangkan wildcard https:)
                "img-src 'self' data: blob: https://maps.googleapis.com https://maps.gstatic.com https://openstreetmap.org; " .
                "media-src 'self'; " .
                // AJAX / SSE / fetch endpoints (tambahkan Midtrans production & sandbox jika diperlukan)
                "connect-src 'self' https://api.midtrans.com https://api.sandbox.midtrans.com https://maps.googleapis.com; " .
                // Iframe sumber peta (tidak perlu Midtrans iframe)
                "frame-src 'self' https://www.google.com https://maps.google.com https://www.google.com/maps/ https://www.openstreetmap.org/ https://www.youtube.com https://www.youtube-nocookie.com; " .
                "object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'self'; upgrade-insecure-requests;";
            header('Content-Security-Policy: ' . $csp);

            // Frame, MIME, Referrer
            header('X-Frame-Options: SAMEORIGIN');
            header('X-Content-Type-Options: nosniff');
            header('Referrer-Policy: strict-origin-when-cross-origin');

            // Permissions-Policy membatasi fitur browser (hapus fitur yang tidak dikenali agar tidak muncul warning)
            header("Permissions-Policy: accelerometer=(), autoplay=(), camera=(), geolocation=(), microphone=(), payment=(), usb=()");

            // Tambahan header hardening
            header('X-Permitted-Cross-Domain-Policies: none');
            header('X-Download-Options: noopen');

            // Terapkan HSTS hanya jika HTTPS aktif
            if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
                header('Strict-Transport-Security: max-age=15552000; includeSubDomains'); // 180 hari
            }
        }
    }
    public function loadView($view, $data = [], $module = null) {
        extract($data);
        // Ensure common helpers are available for all views
        require_once __DIR__ . '/../helpers/DateHelper.php';
        require_once __DIR__ . '/../helpers/UrlHelper.php';
        // Ekspos nonce ke view
        $csp_nonce = $GLOBALS['CSP_NONCE'] ?? '';
        if (!function_exists('csp_nonce')) {
            function csp_nonce() { return $GLOBALS['CSP_NONCE'] ?? ''; }
        }
        if (!function_exists('csp_attr')) {
            function csp_attr() { $n = $GLOBALS['CSP_NONCE'] ?? ''; return $n ? ' nonce="' . htmlspecialchars($n, ENT_QUOTES, 'UTF-8') . '"' : ''; }
        }

        // Muat pengaturan website secara global untuk semua view publik (tanpa membocorkan data sensitif)
        if (!isset($pengaturan)) {
            if (!isset($GLOBALS['__SITE_SETTINGS'])) {
                require_once __DIR__ . '/../config/Database.php';
                try {
                    $db = \Database::getInstance()->getConnection();
                    $stmt = $db->prepare("SELECT logo_utama, logo_partner, url_youtube, url_instagram, url_facebook, url_google_maps, nomor_whatsapp, alamat_lengkap FROM pengaturan_website WHERE id = 1");
                    $stmt->execute();
                    $GLOBALS['__SITE_SETTINGS'] = $stmt->fetch(\PDO::FETCH_ASSOC) ?: [];
                } catch (\Throwable $e) {
                    $GLOBALS['__SITE_SETTINGS'] = [];
                }
            }
            $pengaturan = $GLOBALS['__SITE_SETTINGS'];
        }
        // Hilangkan .php dari akhir jika ada
        $view = preg_replace('/\.php$/', '', $view);

        if ($module) {
            $viewPath = __DIR__ . "/../modules/$module/views/$view.php";
        } else {
            $viewPath = __DIR__ . '/../views/' . $view . '.php';
        }

        if (file_exists($viewPath)) {
            include $viewPath;
        } else {
            // AMAN: Tidak tampilkan path, hanya nama view + modul (jika ada) - tanpa inline style (patuh CSP)
            echo '<div class="p-8 text-red-600">';
            echo 'View file not found: ';
            echo htmlspecialchars(($module ? "$module/" : '') . $view . '.php');
            echo '</div>';
        }
    }

    public function loadLayout($view, $data = [], $module = null, $layout = 'layout') {
        // Extract data for use in view
        extract($data);

        // Load the specific view content
        ob_start();
        $this->loadView($view, $data, $module);
        $content = ob_get_clean();

        // Add content to data for layout
        $data['content'] = $content;

        // Determine layout path
        if ($module) {
            // Private layout for admin modules
            $layoutPath = __DIR__ . "/../views/private/$layout.php";
        } else {
            // Public layout for public modules
            $layoutPath = __DIR__ . "/../views/public/$layout.php";
        }

        if (file_exists($layoutPath)) {
            extract($data);
            include $layoutPath;
        } else {
            // Fallback: just show content without layout
            echo $content;
        }
    }
}
