<?php
    // Bootstrap CSP jika halaman ini di-include langsung tanpa melalui Controller
    if (!function_exists('csp_attr')) {
        if (empty($GLOBALS['CSP_NONCE'])) {
            try {
                $GLOBALS['CSP_NONCE'] = rtrim(strtr(base64_encode(random_bytes(16)), '+/', '-_'), '=');
            } catch (Exception $e) {
                $GLOBALS['CSP_NONCE'] = bin2hex(random_bytes(16));
            }
        }
        function csp_attr() { $n = $GLOBALS['CSP_NONCE'] ?? ''; return $n ? ' nonce="' . htmlspecialchars($n, ENT_QUOTES, 'UTF-8') . '"' : ''; }
        if (!headers_sent()) {
            $nonce = $GLOBALS['CSP_NONCE'];
            $ALLOW_CDN = (getenv('ALLOW_CDN') === '1');

            $scriptSrc = ["'self'", "'nonce-{$nonce}'"];
            $styleSrc = ["'self'", "'nonce-{$nonce}'"];
            $styleSrcElem = ["'self'", "'nonce-{$nonce}'"];
            $fontSrc = ["'self'", 'data:'];

            if ($ALLOW_CDN) {
                $scriptSrc = array_merge($scriptSrc, ['https://cdn.jsdelivr.net']);
                $styleSrc = array_merge($styleSrc, ['https://fonts.googleapis.com', 'https://cdn.jsdelivr.net']);
                $styleSrcElem = array_merge($styleSrcElem, ['https://fonts.googleapis.com', 'https://cdn.jsdelivr.net']);
                $fontSrc = array_merge($fontSrc, ['https://fonts.gstatic.com', 'https://cdn.jsdelivr.net']);
            }

            $csp =
                "default-src 'self'; " .
                "script-src " . implode(' ', $scriptSrc) . "; " .
                "style-src " . implode(' ', $styleSrc) . "; " .
                // Izinkan <style nonce> pada mode standalone 404
                "style-src-elem " . implode(' ', $styleSrcElem) . "; " .
                "img-src 'self' data: https:; " .
                "font-src " . implode(' ', $fontSrc) . "; " .
                "object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'self';";
            header('Content-Security-Policy: ' . $csp);
            header('X-Frame-Options: SAMEORIGIN');
            header('X-Content-Type-Options: nosniff');
            header('Referrer-Policy: strict-origin-when-cross-origin');
        }
    }
?>
<?php
    // Pastikan status HTTP 404 dan cegah pengindeksan oleh mesin pencari
    if (!headers_sent()) {
        if (function_exists('http_response_code')) {
            http_response_code(404);
        }
        header('X-Robots-Tag: noindex, nofollow', true);
    }
?>
<?php
    // Gunakan layout publik jika tersedia agar konsisten (asset_url, base_url, CSS, JS)
    $useLayout = function_exists('asset_url');
    if ($useLayout) {
        // Coba muat pengaturan dari database agar footer menampilkan logo & link dinamis
        if (!isset($pengaturan) || !is_array($pengaturan) || empty($pengaturan)) {
            try {
                // Load Database helper
                $dbConfPath = __DIR__ . '/../../config/Database.php';
                if (file_exists($dbConfPath)) {
                    require_once $dbConfPath;
                    if (class_exists('Database')) {
                        $db = Database::getInstance()->getConnection();
                        $stmt = $db->prepare("SELECT id, logo_utama, logo_partner, url_youtube, url_instagram, url_facebook, url_google_maps, nomor_whatsapp, alamat_lengkap, terakhir_diubah FROM pengaturan_website WHERE id = 1");
                        if ($stmt->execute()) {
                            $row = $stmt->fetch(PDO::FETCH_ASSOC);
                            if ($row) { $pengaturan = $row; }
                        }
                    }
                }
            } catch (Exception $e) {
                // Silent fail, footer akan fallback ke default
            }
        }

        // Sertakan header publik
        $headerPath = __DIR__ . '/header.php';
        // Tandai sebagai halaman 404 agar header bisa skip skrip yang tidak relevan
        $IS_404 = true;
        if (file_exists($headerPath)) { include $headerPath; }
    } else {
        // Fallback standalone minimal (tanpa ketergantungan ke CDN ikon)
        echo "<!DOCTYPE html>\n<html lang=\"id\">\n<head>\n<meta charset=\"UTF-8\">\n<meta name=\"viewport\" content=\"width=device-width, initial-scale=1.0\">\n<title>Halaman Tidak Ditemukan - Bina Ummah</title>\n<style" . csp_attr() . ">\n  body { background: linear-gradient(135deg, #10b981 0%, #059669 100%); min-height: 100vh; }\n  .floating { animation: float 3s ease-in-out infinite; }\n  @keyframes float { 0%,100%{transform:translateY(0)} 50%{transform:translateY(-10px)} }\n  .fade-in { animation: fadeIn 1s ease-in; }\n  @keyframes fadeIn { from{opacity:0;transform:translateY(20px)} to{opacity:1;transform:translateY(0)} }\n  .bounce-in { animation: bounceIn 1.5s ease-out; }\n  @keyframes bounceIn { 0%{transform:scale(0.3);opacity:0} 50%{transform:scale(1.05)} 70%{transform:scale(0.9)} 100%{transform:scale(1);opacity:1} }\n</style>\n</head>\n<body>";
    }
?>
<?php if (!$useLayout): ?>
<?php endif; ?>
    <div class="min-h-screen flex items-center justify-center px-4">
        <div class="max-w-4xl w-full">
            <div class="bg-white rounded-2xl shadow-2xl overflow-hidden fade-in">
                <div class="relative px-8 py-12 text-center">
                    <div class="absolute top-0 left-0 w-full h-2 bg-gradient-to-r from-green-400 to-green-600"></div>

                    <div class="bounce-in">
                        <h1 class="text-8xl md:text-9xl font-bold text-green-500 mb-4">404</h1>
                    </div>

                    <div class="floating mb-6 flex items-center justify-center">
                        <svg width="72" height="72" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                            <path d="M15.5 14h-.79l-.28-.27A6.471 6.471 0 0016 9.5 6.5 6.5 0 109.5 16c1.61 0 3.09-.59 4.23-1.57l.27.28v.79l5 4.99L20.49 19l-4.99-5zM10 14a4 4 0 110-8 4 4 0 010 8z" fill="#9CA3AF"/>
                        </svg>
                    </div>

                    <h2 class="text-3xl md:text-4xl font-bold text-gray-800 mb-4">
                        Halaman Tidak Ditemukan
                    </h2>
                    <p class="text-lg text-gray-600 mb-8 max-w-2xl mx-auto">
                        Maaf, halaman yang Anda cari tidak dapat ditemukan atau mungkin telah dipindahkan.
                        Silakan kembali ke halaman utama atau gunakan tautan di bawah ini.
                    </p>

                    <div class="mb-8">
                        <?php
                            // Bangun URL logo utama dari pengaturan database
                            $logoUtamaUrl = '';
                            try {
                                $raw = isset($pengaturan['logo_utama']) ? trim((string)$pengaturan['logo_utama']) : '';
                                if ($raw !== '') {
                                    if (preg_match('/^https?:\/\//i', $raw)) {
                                        $logoUtamaUrl = $raw;
                                    } else {
                                        $normalized = str_replace('\\', '/', $raw);
                                        $basename = basename($normalized);
                                        if ($basename !== '' && $basename !== '.' && $basename !== '..') {
                                            $u = function_exists('asset_url') ? asset_url('uploads/logo/' . $basename) : '';
                                            $logoUtamaUrl = ($u !== '') ? $u : ('assets/uploads/logo/' . $basename);
                                        }
                                    }
                                }
                            } catch (Exception $e) { $logoUtamaUrl = ''; }
                        ?>
                        <div class="inline-flex items-center justify-center w-28 h-28 bg-green-50 rounded-full mb-3 border border-green-200 overflow-hidden">
                            <?php if ($logoUtamaUrl !== ''): ?>
                                <img src="<?= htmlspecialchars($logoUtamaUrl, ENT_QUOTES, 'UTF-8') ?>" alt="Logo BINA UMMAH" class="max-w-[84px] max-h-[84px] object-contain p-2" loading="lazy">
                            <?php else: ?>
                                <svg width="32" height="32" viewBox="0 0 24 24" fill="#16A34A" aria-hidden="true" xmlns="http://www.w3.org/2000/svg">
                                    <path d="M12 2l7 6v12H5V8l7-6zm0 2.5L7 9v9h10V9l-5-4.5z"/>
                                </svg>
                            <?php endif; ?>
                        </div>
                        <h3 class="text-xl font-semibold text-gray-800">BINA UMMAH</h3>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 max-w-3xl mx-auto mb-8">
                        <a href="<?= function_exists('base_url') ? base_url('') : '/' ?>"
                           class="group bg-green-500 hover:bg-green-600 text-white px-6 py-4 rounded-xl transition-all duration-300 transform hover:scale-105 shadow-lg hover:shadow-xl">
                            <span class="inline-flex items-center justify-center w-8 h-8 mb-2">
                                <svg width="22" height="22" viewBox="0 0 24 24" fill="currentColor" class="text-white" aria-hidden="true"><path d="M10 20v-6h4v6h5v-8h3L12 3 2 12h3v8z"/></svg>
                            </span>
                            <div class="font-semibold">Beranda</div>
                            <div class="text-sm opacity-90">Kembali ke halaman utama</div>
                        </a>

                        <a href="<?= function_exists('base_url') ? base_url('tentang') : '/tentang' ?>"
                           class="group bg-blue-500 hover:bg-blue-600 text-white px-6 py-4 rounded-xl transition-all duration-300 transform hover:scale-105 shadow-lg hover:shadow-xl">
                            <span class="inline-flex items-center justify-center w-8 h-8 mb-2">
                                <svg width="22" height="22" viewBox="0 0 24 24" fill="currentColor" class="text-white" aria-hidden="true"><path d="M11 17h2v-6h-2v6zm0-8h2V7h-2v2z"/><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2z"/></svg>
                            </span>
                            <div class="font-semibold">Tentang Kami</div>
                            <div class="text-sm opacity-90">Profil singkat</div>
                        </a>

                        <a href="<?= function_exists('base_url') ? base_url('donasi') : '/donasi' ?>"
                           class="group bg-purple-500 hover:bg-purple-600 text-white px-6 py-4 rounded-xl transition-all duration-300 transform hover:scale-105 shadow-lg hover:shadow-xl">
                            <span class="inline-flex items-center justify-center w-8 h-8 mb-2">
                                <svg width="22" height="22" viewBox="0 0 24 24" fill="currentColor" class="text-white" aria-hidden="true"><path d="M12.1 21.35l-1.1-.99C5.14 15.36 2 12.28 2 8.5 2 6 4 4 6.5 4c1.74 0 3.41.81 4.5 2.09C12.59 4.81 14.26 4 16 4 18.5 4 20.5 6 20.5 8.5c0 3.78-3.14 6.86-8.9 11.86l-.5.45z"/></svg>
                            </span>
                            <div class="font-semibold">Donasi</div>
                            <div class="text-sm opacity-90">Berdonasi sekarang</div>
                        </a>
                    </div>
                    <div class="border-t border-gray-200 pt-8">
                        <div class="flex flex-wrap justify-center gap-4">
                            <a href="<?= function_exists('base_url') ? base_url('dokumentasi') : '/dokumentasi' ?>" class="text-green-600 hover:text-green-800 hover:underline transition-colors">
                                Dokumentasi
                            </a>
                            <a href="#" data-action="history-back" class="text-green-600 hover:text-green-800 hover:underline transition-colors">
                                Kembali
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
<?php if ($useLayout): ?>
    <?php
        // Sertakan footer publik jika layout digunakan
        $footerPath = __DIR__ . '/footer.php';
        if (file_exists($footerPath)) { include $footerPath; }
    ?>
<?php else: ?>
    <script<?= csp_attr(); ?>>
        // Keyboard navigation minimal di mode standalone
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                history.back();
            }
        });
    </script>
    </body></html>
<?php endif; ?>
