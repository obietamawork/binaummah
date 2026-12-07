<?php
// Load user data from database
$currentUser = null;
$userPhoto = '';
$userName = 'Admin';

if (isset($_SESSION['user_id'])) {
    try {
        // Use the singleton Database class instead of hardcoded credentials
        require_once PROJECT_ROOT . '/application/config/Database.php';
        $pdo = Database::getInstance()->getConnection();

        // Get user data
        $stmt = $pdo->prepare("SELECT nama_lengkap as nama, email, nomor_whatsapp as whatsapp, alamat, foto_profil FROM pengguna WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $currentUser = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($currentUser) {
            $userName = $currentUser['nama'] ?: 'Admin';
            $userPhoto = '';
            if (!empty($currentUser['foto_profil'])) {
                $candidate = $currentUser['foto_profil'];
                $candidate = preg_replace('/[^a-zA-Z0-9._-]/','', $candidate); // sanitize
                $fsPath = PROJECT_ROOT . '/public_html/assets/uploads/profil/' . $candidate;
                if (is_file($fsPath)) {
                    $userPhoto = base_url('assets/uploads/profil/' . $candidate);
                }
            }
        }
    } catch (Exception $e) {
        // If database error, use defaults
        error_log("Error loading user data: " . $e->getMessage());
    }
}
// Include Indonesian date helper globally for all admin views
require_once __DIR__ . '/../../helpers/DateHelper.php';
?>
<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Dashboard Admin Bina Ummah">
    <meta name="author" content="Bina Ummah">
    <meta name="robots" content="noindex, nofollow">
    <!-- CSP Nonce meta (digunakan JS untuk attach nonce ke elemen dinamis seperti ToastManager) -->
    <meta name="csp-nonce" content="<?= htmlspecialchars(csp_nonce(), ENT_QUOTES, 'UTF-8') ?>">

    <title><?= $pageTitle ?? 'Dashboard Admin' ?> - Bina Ummah</title>

    <!-- Development flag; console remains enabled on admin pages for debugging -->
    <script <?= csp_attr() ?>>
        (function(){
            // Default to production=false here so admin keeps console active
            if (typeof window.isDevelopment === 'undefined') {
                window.isDevelopment = false;
            }
            // Do NOT silence console on admin
        })();
    </script>

    <!-- Favicon -->
    <link rel="icon" href="<?= asset_url('images/favico.png') ?>" type="image/png">

    <!-- CSS Libraries (auto-detect local vendors with fallback to CDN) -->
    <?php
    // Perbaiki path: assets berada di public_html/assets bukan root/assets
    $vendorDir = realpath(__DIR__ . '/../../../public_html/assets/vendor');
        $hasVendor = function(string $path) use ($vendorDir): bool {
            if (!$vendorDir) return false;
            $full = $vendorDir . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $path);
            return file_exists($full);
        };
        // Optional additional assets dir (e.g., compiled Tailwind CSS)
    $assetsDir = realpath(__DIR__ . '/../../../public_html/assets');
        $hasAsset = function(string $path) use ($assetsDir): bool {
            if (!$assetsDir) return false;
            $full = $assetsDir . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $path);
            return file_exists($full);
        };
        // Flag to enforce local-only vendors (default: true unless explicitly disabled via env)
        $envForce = getenv('ENFORCE_LOCAL_VENDORS');
        if ($envForce === false) {
            $ENFORCE_LOCAL_VENDORS = true; // default kuat: hanya lokal
        } else {
            $ENFORCE_LOCAL_VENDORS = ($envForce === '1' || strtolower($envForce) === 'true');
        }
        // Asset version for cache-busting
        $ASSET_VER = time();
        // Conditional load for Tabulator (default true for backward compatibility)
        if (!isset($LOAD_TABULATOR)) { $LOAD_TABULATOR = true; }
        // Auto-detect: disable Tabulator on Program Donasi page (ProgramManager doesn't use Tabulator)
        if (!isset($LOAD_TABULATOR_AUTO_DONE)) {
            if (!isset($LOAD_TABULATOR) || $LOAD_TABULATOR === true) {
                if (isset($content) && strpos($content, 'data-manager="ProgramManager"') !== false) {
                    $LOAD_TABULATOR = false;
                }
            }
            $LOAD_TABULATOR_AUTO_DONE = true;
        }
    ?>
    <?php // Tailwind CSS ?>
    <?php if ($hasVendor('tailwind.min.css')): ?>
        <link href="<?= asset_url('vendor/tailwind.min.css') ?>?v=<?= $ASSET_VER ?>" rel="stylesheet">
    <?php elseif ($hasAsset('css/tailwind-compiled.css')): ?>
        <link href="<?= asset_url('css/tailwind-compiled.css') ?>?v=<?= $ASSET_VER ?>" rel="stylesheet">
    <?php else: ?>
        <?php if (!$ENFORCE_LOCAL_VENDORS): ?>
            <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
        <?php else: ?>
        <script <?= csp_attr() ?>>console.error('Missing local Tailwind CSS (vendor/tailwind.min.css or css/tailwind-compiled.css)');</script>
        <?php endif; ?>
    <?php endif; ?>

    <?php // CSP-safe progress bar utility classes (avoid inline style attributes) ?>
    <style id="progress-width-classes" <?= csp_attr() ?>>
        .progress-bar{height:0.5rem;background-color:#22c55e;border-radius:9999px;transition:width .3s ease;display:block}
        <?php for($i=0;$i<=100;$i++): ?>.w-p-<?= $i ?>{width:<?= $i ?>%!important}<?php endfor; ?>
        /* Fallback aspect-video utility if Tailwind plugin not present */
        .aspect-video{position:relative;padding-top:56.25%;}
        .aspect-video>img,.aspect-video>video,.aspect-video>canvas,.aspect-video>iframe,.aspect-video>div{position:absolute;inset:0;width:100%;height:100%;}
    </style>
    <?php // Font Awesome ?>
    <?php if ($hasVendor('fontawesome/css/all.min.css')): ?>
        <link href="<?= asset_url('vendor/fontawesome/css/all.min.css') ?>?v=<?= $ASSET_VER ?>" rel="stylesheet">
    <?php else: ?>
        <?php if (!$ENFORCE_LOCAL_VENDORS): ?>
            <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
        <?php else: ?>
            <script <?= csp_attr() ?>>console.error('Missing local Font Awesome (vendor/fontawesome/css/all.min.css)');</script>
        <?php endif; ?>
    <?php endif; ?>

    <?php // Swiper CSS ?>
    <?php if ($hasVendor('swiper-bundle.min.css')): ?>
        <link href="<?= asset_url('vendor/swiper-bundle.min.css') ?>" rel="stylesheet">
    <?php else: ?>
        <?php if (!$ENFORCE_LOCAL_VENDORS): ?>
            <link href="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css" rel="stylesheet">
        <?php else: ?>
            <script <?= csp_attr() ?>>console.error('Missing local Swiper CSS (vendor/swiper-bundle.min.css)');</script>
        <?php endif; ?>
    <?php endif; ?>

    <?php // SweetAlert2 CSS ?>
    <?php if ($hasVendor('sweetalert2.min.css')): ?>
        <link href="<?= asset_url('vendor/sweetalert2.min.css') ?>" rel="stylesheet">
    <?php else: ?>
        <?php if (!$ENFORCE_LOCAL_VENDORS): ?>
            <link href="https://cdn.jsdelivr.net/npm/sweetalert2@11.7.20/dist/sweetalert2.min.css" rel="stylesheet">
        <?php else: ?>
            <script <?= csp_attr() ?>>console.error('Missing local SweetAlert2 CSS (vendor/sweetalert2.min.css)');</script>
        <?php endif; ?>
    <?php endif; ?>

    <?php // Tabulator CSS (conditional) ?>
    <?php if (!empty($LOAD_TABULATOR)): ?>
        <?php if ($hasVendor('tabulator/css/tabulator_bootstrap4.min.css')): ?>
            <link href="<?= asset_url('vendor/tabulator/css/tabulator_bootstrap4.min.css') ?>?v=<?= $ASSET_VER ?>" rel="stylesheet">
        <?php else: ?>
            <?php if (!$ENFORCE_LOCAL_VENDORS): ?>
                <link href="https://unpkg.com/tabulator-tables@5.5.2/dist/css/tabulator_bootstrap4.min.css" rel="stylesheet">
            <?php else: ?>
                <script <?= csp_attr() ?>>console.warn('Tabulator CSS not loaded: feature disabled or vendor missing');</script>
            <?php endif; ?>
        <?php endif; ?>
    <?php endif; ?>

    <!-- JavaScript Libraries (auto-detect local vendors with fallback to CDN) -->
    <?php // jQuery ?>
    <?php if ($hasVendor('jquery.min.js')): ?>
    <script src="<?= asset_url('vendor/jquery.min.js') ?>" <?= csp_attr() ?>></script>
    <?php else: ?>
        <?php if (!$ENFORCE_LOCAL_VENDORS): ?>
            <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
        <?php else: ?>
            <script <?= csp_attr() ?>>console.error('Missing local jQuery (vendor/jquery.min.js)');</script>
        <?php endif; ?>
    <?php endif; ?>

    <?php // Chart.js ?>
    <?php if ($hasVendor('chart.umd.min.js')): ?>
    <script src="<?= asset_url('vendor/chart.umd.min.js') ?>" <?= csp_attr() ?>></script>
    <?php else: ?>
        <?php if (!$ENFORCE_LOCAL_VENDORS): ?>
            <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
        <?php else: ?>
            <script <?= csp_attr() ?>>console.error('Missing local Chart.js (vendor/chart.umd.min.js)');</script>
        <?php endif; ?>
    <?php endif; ?>

    <?php // Swiper JS ?>
    <?php if ($hasVendor('swiper-bundle.min.js')): ?>
    <script src="<?= asset_url('vendor/swiper-bundle.min.js') ?>" <?= csp_attr() ?>></script>
    <?php else: ?>
        <?php if (!$ENFORCE_LOCAL_VENDORS): ?>
            <script src="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.js"></script>
        <?php else: ?>
            <script <?= csp_attr() ?>>console.error('Missing local Swiper JS (vendor/swiper-bundle.min.js)');</script>
        <?php endif; ?>
    <?php endif; ?>

    <?php // SweetAlert2 JS ?>
    <?php if ($hasVendor('sweetalert2.all.min.js')): ?>
        <script <?= csp_attr() ?>>
            // Early hook for SweetAlert2 style tag nonce
            (function(){
                try {
                    const nonce = document.querySelector('meta[name="csp-nonce"]')?.getAttribute('content');
                    if(!nonce) return;
                    // --- CSP HARDENING: ensure any <style> created BEFORE insertion already has nonce ---
                    if(!window.__CSP_STYLE_PATCHED__){
                        const OrigCreate = Document.prototype.createElement;
                        Document.prototype.createElement = function(tagName){
                            const el = OrigCreate.call(this, tagName);
                            if (tagName && tagName.toLowerCase()==='style' && nonce && !el.getAttribute('nonce')) {
                                try { el.setAttribute('nonce', nonce); } catch(_){ }
                            }
                            return el;
                        };
                        const OrigAppend = Element.prototype.appendChild;
                        Element.prototype.appendChild = function(child){
                            if(child && child.tagName === 'STYLE' && nonce && !child.getAttribute('nonce')){
                                try { child.setAttribute('nonce', nonce); } catch(_){ }
                            }
                            return OrigAppend.call(this, child);
                        };
                        window.__CSP_STYLE_PATCHED__ = true;
                    }
                    // Precreate style tag for SweetAlert2 to reuse to avoid new inline style elements
                    if(!document.getElementById('swal-inline-style')){
                        const st = document.createElement('style');
                        st.id='swal-inline-style';
                        st.setAttribute('nonce', nonce);
                        document.head.appendChild(st);
                    }
                    const head = document.head;
                    const observer = new MutationObserver((muts)=>{
                        muts.forEach(m=>{
                            m.addedNodes.forEach(n=>{
                                if(n.tagName==='STYLE' && /sweetalert2/i.test(n.textContent||'') && !n.getAttribute('nonce')){
                                    n.setAttribute('nonce', nonce);
                                    if(window.isDevelopment) console.log('[CSP] SweetAlert2 style nonce attached');
                                }
                            });
                        });
                    });
                    observer.observe(head,{childList:true});
                    window.__SWAL_CSP_OBSERVER__ = observer;
                } catch(e){ if(window.isDevelopment) console.warn('SWAL CSP hook error', e); }
            })();
        </script>
    <script src="<?= asset_url('vendor/sweetalert2.all.min.js') ?>" <?= csp_attr() ?>></script>
    <?php else: ?>
        <?php if (!$ENFORCE_LOCAL_VENDORS): ?>
            <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
        <?php else: ?>
            <script <?= csp_attr() ?>>console.error('Missing local SweetAlert2 JS (vendor/sweetalert2.all.min.js)');</script>
        <?php endif; ?>
    <?php endif; ?>

    <?php // Tabulator JS (conditional) ?>
    <?php if (!empty($LOAD_TABULATOR)): ?>
        <?php if ($hasVendor('tabulator/js/tabulator.min.js')): ?>
            <script src="<?= asset_url('vendor/tabulator/js/tabulator.min.js') ?>" <?= csp_attr() ?>></script>
        <?php else: ?>
            <?php if (!$ENFORCE_LOCAL_VENDORS): ?>
                <script src="https://unpkg.com/tabulator-tables@5.5.2/dist/js/tabulator.min.js"></script>
            <?php else: ?>
                <script <?= csp_attr() ?>>console.warn('Tabulator JS not loaded: feature disabled or vendor missing');</script>
            <?php endif; ?>
        <?php endif; ?>
    <?php endif; ?>

    <?php // Luxon JS ?>
    <?php if ($hasVendor('luxon.min.js')): ?>
    <script src="<?= asset_url('vendor/luxon.min.js') ?>" <?= csp_attr() ?>></script>
    <?php else: ?>
        <?php if (!$ENFORCE_LOCAL_VENDORS): ?>
            <script src="https://cdn.jsdelivr.net/npm/luxon@3.4.4/build/global/luxon.min.js"></script>
        <?php else: ?>
            <script <?= csp_attr() ?>>console.error('Missing local Luxon (vendor/luxon.min.js)');</script>
        <?php endif; ?>
    <?php endif; ?>

    <!-- CSRF Token for secure requests -->
    <meta name="csrf-token" content="<?php echo $_SESSION['csrf_token'] ?? ''; ?>">

    <!-- Expose dynamic BASE_URL for client-side scripts -->
    <script<?= csp_attr(); ?>>
      window.BASE_URL = "<?= htmlspecialchars(BASE_URL, ENT_QUOTES) ?>";
    </script>
    <!-- Ekspor nonce ke window agar modul bisa akses jika perlu -->
    <script <?= csp_attr() ?>>window.__CSP_NONCE__ = "<?= htmlspecialchars(csp_nonce(), ENT_QUOTES) ?>";</script>
    <!-- Auto-attach nonce ke <style> dinamis (SweetAlert2, library lain) -->
    <script <?= csp_attr() ?>>
    (function(){
        try {
            const nonce = (document.querySelector('meta[name="csp-nonce"]')?.getAttribute('content')) || window.__CSP_NONCE__;
            if(!nonce) return;
            // Patch appendChild & insertBefore agar STYLE selalu diberi nonce sebelum dievaluasi
            const EG = Element.prototype;
            const origAppend = EG.appendChild;
            const origInsert = EG.insertBefore;
            function ensureNonce(node){
                try {
                    if(node && node.tagName === 'STYLE' && !node.getAttribute('nonce')){
                        node.setAttribute('nonce', nonce);
                    }
                } catch(_){}
            }
            EG.appendChild = function(child){ ensureNonce(child); return origAppend.call(this, child); };
            EG.insertBefore = function(newNode, ref){ ensureNonce(newNode); return origInsert.call(this, newNode, ref); };
            // Patch document.createElement untuk STYLE (optional safeguard)
            const origCreate = Document.prototype.createElement;
            Document.prototype.createElement = function(tagName, options){
                const el = origCreate.call(this, tagName, options);
                if(String(tagName).toLowerCase()==='style'){ try { if(!el.getAttribute('nonce')) el.setAttribute('nonce', nonce); } catch(_){} }
                return el;
            };
            // Tambahkan nonce ke STYLE yang sudah ada (jika belum)
            document.querySelectorAll('head style:not([nonce])').forEach(s=>{ try { s.setAttribute('nonce', nonce); } catch(_){} });
            if(window.isDevelopment) console.log('[CSP] Auto-nonce injector active');
        } catch(e){ if(window.isDevelopment) console.warn('[CSP] Auto-nonce injector error', e); }
    })();
    </script>

    <!-- Development Mode Toggle -->
    <?php
    // Force development mode untuk mengaktifkan inspect element
    // Otomatis: true di localhost/127.0.0.1, false di hosting produksi
    $host = $_SERVER['HTTP_HOST'] ?? '';
    $isDevelopment = false; // FORCED TRUE - ubah ke false untuk production
    // $isDevelopment = (strpos($host, 'localhost') !== false || strpos($host, '127.0.0.1') !== false);
    ?>
    <script <?= csp_attr() ?>>
        window.isDevelopment = <?= $isDevelopment ? 'true' : 'false' ?>;
    </script>

    <!-- Custom CSS -->
    <style <?= csp_attr() ?>>
        /* Loading spinner animation */
        .loading-spinner {
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }

        /* Sidebar gradient */
        .sidebar-gradient {
            background: linear-gradient(180deg, #1f2937 0%, #111827 100%);
        }

        /* Fallback gradients for cards - jika Tailwind gagal load */
        .bg-gradient-to-br.from-green-500.to-green-600 {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%) !important;
        }

        .bg-gradient-to-br.from-blue-500.to-blue-600 {
            background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%) !important;
        }

        .bg-gradient-to-br.from-purple-500.to-purple-600 {
            background: linear-gradient(135deg, #8b5cf6 0%, #7c3aed 100%) !important;
        }

        .bg-gradient-to-br.from-yellow-500.to-yellow-600 {
            background: linear-gradient(135deg, #eab308 0%, #ca8a04 100%) !important;
        }

        .bg-gradient-to-br.from-red-500.to-red-600 {
            background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%) !important;
        }

        .bg-gradient-to-br.from-orange-500.to-orange-600 {
            background: linear-gradient(135deg, #f97316 0%, #ea580c 100%) !important;
        }

        .bg-gradient-to-br.from-indigo-500.to-indigo-600 {
            background: linear-gradient(135deg, #6366f1 0%, #4f46e5 100%) !important;
        }

        /* Fallback gradients untuk Aksi Cepat - horizontal gradients */
        .bg-gradient-to-r.from-green-500.to-green-600 {
            background: linear-gradient(90deg, #10b981 0%, #059669 100%) !important;
        }

        .bg-gradient-to-r.from-blue-500.to-blue-600 {
            background: linear-gradient(90deg, #3b82f6 0%, #2563eb 100%) !important;
        }

        .bg-gradient-to-r.from-purple-500.to-purple-600 {
            background: linear-gradient(90deg, #8b5cf6 0%, #7c3aed 100%) !important;
        }

        .bg-gradient-to-r.from-orange-500.to-orange-600 {
            background: linear-gradient(90deg, #f97316 0%, #ea580c 100%) !important;
        }

        /* Hover states untuk Aksi Cepat */
        .bg-gradient-to-r.from-green-500.to-green-600:hover,
        .hover\:from-green-600.hover\:to-green-700:hover {
            background: linear-gradient(90deg, #059669 0%, #047857 100%) !important;
        }

        .bg-gradient-to-r.from-blue-500.to-blue-600:hover,
        .hover\:from-blue-600.hover\:to-blue-700:hover {
            background: linear-gradient(90deg, #2563eb 0%, #1d4ed8 100%) !important;
        }

        .bg-gradient-to-r.from-purple-500.to-purple-600:hover,
        .hover\:from-purple-600.hover\:to-purple-700:hover {
            background: linear-gradient(90deg, #7c3aed 0%, #6d28d9 100%) !important;
        }

        .bg-gradient-to-r.from-orange-500.to-orange-600:hover,
        .hover\:from-orange-600.hover\:to-orange-700:hover {
            background: linear-gradient(90deg, #ea580c 0%, #c2410c 100%) !important;
        }        /* Anti-debugging and security styles */
        .no-select {
            -webkit-user-select: none;
            -moz-user-select: none;
            -ms-user-select: none;
            user-select: none;
            -webkit-touch-callout: none;
            -webkit-tap-highlight-color: transparent;
        }

        /* Upload Preview Fix - ULTIMATE SPECIFICITY FORCE */
    /* Removed aggressive #imagePreview overrides to prevent layout overlap */

        /* Sidebar open state for desktop without inline styles */
        @media (min-width: 1024px) {
            .main-content-shift {
                margin-left: 16rem; /* equals w-64 */
            }
        }

        /* Development-only device size helpers (used via class toggling, not inline styles) */
        .dev-device { border: 2px solid #FF6B6B; margin: 0 auto; }
        .dev-mobile { width: 375px; height: 667px; }
        .dev-tablet { width: 768px; height: 1024px; }
        .dev-desktop { width: 1200px; height: 800px; }
        /* Discrete width helpers for breakpoint testing */
        .dev-width-320 { width: 320px; }
        .dev-width-375 { width: 375px; }
        .dev-width-768 { width: 768px; }
        .dev-width-1024 { width: 1024px; }
        .dev-width-1200 { width: 1200px; }
        .dev-width-1920 { width: 1920px; }
    </style>
</head>
<body class="bg-gray-100 font-sans antialiased h-full">
    <!-- Loading Screen -->
    <div id="loading-screen" class="fixed inset-0 bg-white z-50 flex items-center justify-center">
        <div class="text-center">
            <div class="loading-spinner w-12 h-12 border-4 border-green-200 border-t-green-600 rounded-full mx-auto mb-4"></div>
            <p class="text-gray-600">Memuat Dashboard...</p>
        </div>
    </div>

    <!-- Mobile Menu Overlay - DIHAPUS untuk UX yang lebih baik -->
    <!-- <div id="mobile-overlay" class="fixed inset-0 bg-black bg-opacity-50 z-40 hidden lg:hidden"></div> -->

    <!-- Sidebar dengan Toggle yang Benar -->
    <div id="sidebar" class="fixed inset-y-0 left-0 z-30 w-64 sidebar-gradient transform transition-transform duration-300 lg:shadow-2xl flex flex-col">
        <!-- Sidebar Header - Fixed -->
        <div class="flex items-center justify-center h-16 bg-gray-900 border-b border-gray-700 flex-shrink-0">
            <div class="flex items-center space-x-3">
                <img src="<?= asset_url('images/favico.png') ?>" alt="Logo" class="w-8 h-8">
                <h1 class="text-white text-lg font-bold">Admin</h1>
            </div>
        </div>

        <!-- Navigation Menu - Scrollable (Footer dihapus) -->
        <nav class="flex-1 overflow-y-auto px-3 py-6 scrollbar-thin scrollbar-thumb-gray-600 scrollbar-track-gray-800">
            <?php include __DIR__ . '/navigation-layout-new.php'; ?>
        </nav>
    </div>

    <!-- Main Content dengan Proper Margin -->
    <div id="main-content" class="min-h-screen transition-all duration-300">
        <!-- Header -->
        <header class="bg-white shadow-sm border-b border-gray-200">
            <div class="flex justify-between items-center px-6 py-4">
                <!-- Sidebar Toggle Button untuk Semua Device -->
                <button id="sidebar-toggle" class="p-2 rounded-md text-gray-400 hover:text-gray-500 hover:bg-gray-100 focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <i class="fas fa-bars text-xl"></i>
                </button>

                <!-- Page title -->
                <div class="flex-1 lg:flex-none">
                    <h2 class="text-xl font-semibold text-gray-900"><?= $pageTitle ?? 'Dashboard' ?></h2>
                </div>

                <!-- Header actions -->
                <div class="flex items-center space-x-4">
                    <!-- User Profile Dropdown -->
                    <div class="relative">
                        <button id="user-menu-button" class="flex items-center space-x-3 p-2 rounded-lg hover:bg-gray-100 transition-colors duration-200">
                            <?php $defaultUserImg = asset_url('images/default-user.svg'); ?>
                            <?php if (!empty($currentUser['foto_profil'])): ?>
                                <?php $rawName = preg_replace('/[^a-zA-Z0-9._-]/','', $currentUser['foto_profil']);
                                      $directUrl = base_url('assets/uploads/profil/' . $rawName); ?>
                                <img id="header-user-photo" src="<?= htmlspecialchars($userPhoto ?: $directUrl) ?>" alt="User" class="w-8 h-8 rounded-full object-cover border-2 border-green-200 js-img-fallback" data-fallback="<?= $defaultUserImg ?>">
                            <?php else: ?>
                                <img id="header-user-photo" src="<?= $defaultUserImg ?>" alt="User" class="w-8 h-8 rounded-full object-cover border-2 border-green-200 js-img-fallback" data-fallback="<?= $defaultUserImg ?>">
                            <?php endif; ?>
                            <span id="header-user-name" class="text-sm font-medium text-gray-700"><?= htmlspecialchars($userName) ?></span>
                            <i class="fas fa-chevron-down text-xs text-gray-400 transform transition-transform duration-200" id="dropdown-arrow"></i>
                        </button>

                        <!-- Dropdown Menu -->
                        <div id="user-dropdown" class="hidden absolute right-0 mt-2 w-48 bg-white rounded-md shadow-lg border border-gray-200 z-50">
                            <div class="py-1">
                                <!-- Profile Option -->
                                <button data-action="open-profile-modal" class="flex items-center w-full px-4 py-2 text-sm text-gray-700 hover:bg-gray-100 transition-colors duration-200">
                                    <?php if (!empty($currentUser['foto_profil'])): ?>
                                        <?php $rawName = preg_replace('/[^a-zA-Z0-9._-]/','', $currentUser['foto_profil']);
                                              $directUrl = base_url('assets/uploads/profil/' . $rawName); ?>
                                        <img id="dropdown-user-photo" src="<?= htmlspecialchars($userPhoto ?: $directUrl) ?>" alt="User" class="w-4 h-4 rounded-full object-cover mr-3 border border-gray-300 js-img-fallback" data-fallback="<?= $defaultUserImg ?>">
                                    <?php else: ?>
                                        <img id="dropdown-user-photo" src="<?= $defaultUserImg ?>" alt="User" class="w-4 h-4 rounded-full object-cover mr-3 border border-gray-300 js-img-fallback" data-fallback="<?= $defaultUserImg ?>">
                                    <?php endif; ?>
                                    Profil
                                </button>

                                <!-- Divider -->
                                <div class="border-t border-gray-100"></div>

                                <!-- Logout Option -->
                                <button data-action="logout" class="flex items-center w-full px-4 py-2 text-sm text-red-600 hover:bg-red-50 transition-colors duration-200">
                                    <i class="fas fa-sign-out-alt w-4 h-4 mr-3 text-red-500"></i>
                                    Logout
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </header>

        <!-- Page Content -->
        <main class="p-6">
            <?= $content ?? '' ?>
        </main>
    </div>

    <!-- Scripts (migrated to block above with toggle) -->

    <!-- Program Upload Handler - direct access untuk development -->
    <script src="<?= base_url('assets/js/private/program-upload-fixed.js') ?>?v=<?= time() ?>" defer <?= csp_attr() ?>></script>

    <!-- Password helpers - direct access untuk development -->
    <script src="<?= base_url('assets/js/private/password-helpers.js') ?>?v=<?= time() ?>" defer <?= csp_attr() ?>></script>

    <!-- Modern ES6+ Module System - BYPASS secure asset untuk development -->
    <!-- Direct access ke JS private untuk debugging -->
    <script <?= csp_attr() ?>>
        <?php $v = time(); ?>
        <?php $jsBase = base_url('assets/js/private/'); ?>
        window.SECURE_MODULES = Object.assign({}, window.SECURE_MODULES || {}, {
            GlobalSSE: "<?= $jsBase ?>sse/GlobalSSE.js?v=<?= $v ?>",
            // Page managers
            'managers/DashboardManager.js': "<?= $jsBase ?>managers/DashboardManager.js?v=<?= $v ?>",
            'managers/DonasiManager.js': "<?= $jsBase ?>managers/DonasiManager.js?v=<?= $v ?>",
            'managers/ProgramManager.js': "<?= $jsBase ?>managers/ProgramManager.js?v=<?= $v ?>",
            'managers/DokumentasiManager.js': "<?= $jsBase ?>managers/DokumentasiManager.js?v=<?= $v ?>",
            'managers/PenggunaManager.js': "<?= $jsBase ?>managers/PenggunaManager.js?v=<?= $v ?>",
            'managers/QRISLogManager.js': "<?= $jsBase ?>managers/QRISLogManager.js?v=<?= $v ?>",
            'managers/LaporanManager.js': "<?= $jsBase ?>managers/LaporanManager.js?v=<?= $v ?>",
            'managers/PengaturanManager.js': "<?= $jsBase ?>managers/PengaturanManager.js?v=<?= $v ?>",
            // Base/core/components/utils
            'managers/BaseManager.js': "<?= $jsBase ?>managers/BaseManager.js?v=<?= $v ?>",
            'core/SSEManager.js': "<?= $jsBase ?>core/SSEManager.js?v=<?= $v ?>",
            'components/ToastManager.js': "<?= $jsBase ?>components/ToastManager.js?v=<?= $v ?>",
            'utils/time.js': "<?= $jsBase ?>utils/time.js?v=<?= $v ?>",
            // SSE modules
            'sse/DashboardSSE.js': "<?= $jsBase ?>sse/DashboardSSE.js?v=<?= $v ?>",
            'sse/DonasiSSE.js': "<?= $jsBase ?>sse/DonasiSSE.js?v=<?= $v ?>",
            'sse/ProgramSSE.js': "<?= $jsBase ?>sse/ProgramSSE.js?v=<?= $v ?>",
            'sse/QRISSSEManager.js': "<?= $jsBase ?>sse/QRISSSEManager.js?v=<?= $v ?>",
            // Partials for laporan
            'managers/partials/DonasiTabManager.js': "<?= $jsBase ?>managers/partials/DonasiTabManager.js?v=<?= $v ?>",
            'managers/partials/QRISTabManager.js': "<?= $jsBase ?>managers/partials/QRISTabManager.js?v=<?= $v ?>",
            'managers/partials/ProgramTabManager.js': "<?= $jsBase ?>managers/partials/ProgramTabManager.js?v=<?= $v ?>"
        });
    </script>
    <script type="module" <?= csp_attr() ?>>
        import { main } from "<?= $jsBase ?>main.js?v=<?= $v ?>";
        main();
    </script>

    <!-- Basic functionality -->
    <script <?= csp_attr() ?>>
    if (window.isDevelopment) { console.log('%c[INIT] Memulai basic functionality block (layout)', 'color:#2563eb'); }
        // Base URL helper (folder-independent)
        window.getBaseUrl = function() {
            return (window.BASE_URL || '/');
        };

        // CSRF Token helper
        window.getCSRFToken = function() {
            try {
                const meta = document.querySelector('meta[name="csrf-token"]');
                if (meta) return meta.getAttribute('content') || '';
                if (window.CSRF_TOKEN) return window.CSRF_TOKEN;
            } catch (_) {}
            return '';
        };

        // Global variables
        let dashboardCharts = {};

        // Development Tools (hanya tersedia di development mode)
        if (window.isDevelopment) {
            window.devTools = {
                // Toggle responsive design testing
                toggleResponsive: function(device = 'mobile') {
                    const map = { mobile: 'dev-mobile', tablet: 'dev-tablet', desktop: 'dev-desktop' };
                    const cls = map[device] || map.mobile;
                    document.body.classList.remove('dev-mobile', 'dev-tablet', 'dev-desktop');
                    document.body.classList.add('dev-device', cls);
                    console.log(`📱 Mode ${device} aktif`);
                },

                // Reset responsive view
                resetView: function() {
                    document.body.classList.remove('dev-device', 'dev-mobile', 'dev-tablet', 'dev-desktop');
                    console.log('🖥️ View reset ke normal');
                },

                // Debug charts dengan lebih detail
                debugCharts: function() {
                    console.log('📊 Charts yang tersedia:', dashboardCharts);
                    console.log('📊 Total charts:', Object.keys(dashboardCharts).length);

                    Object.keys(dashboardCharts).forEach(chartId => {
                        const chart = dashboardCharts[chartId];
                        console.log(`📈 ${chartId}:`, {
                            type: chart.config.type,
                            data: chart.data,
                            canvas: chart.canvas,
                            active: chart.active !== undefined ? chart.active : 'unknown'
                        });
                    });

                    // Check for canvas-based Chart instances
                    ['donasiChart', 'programChart'].forEach(canvasId => {
                        const canvas = document.getElementById(canvasId);
                        if (canvas && window.Chart && window.Chart.getChart) {
                            const canvasChart = window.Chart.getChart(canvas);
                            if (canvasChart) {
                                console.log(`📈 Canvas ${canvasId} has Chart:`, canvasChart);
                            } else {
                                console.log(`➖ Canvas ${canvasId} has no Chart`);
                            }
                        }
                    });

                    // Chart.js version info
                    if (window.Chart) {
                        console.log('📦 Chart.js version:', window.Chart.version || 'unknown');
                        console.log('🔧 Chart.js methods available:', {
                            getChart: !!window.Chart.getChart,
                            register: !!window.Chart.register,
                            unregister: !!window.Chart.unregister
                        });
                    }
                },

                // Force refresh charts
                refreshCharts: function() {
                    console.log('🔄 Refreshing all charts...');
                    Object.keys(dashboardCharts).forEach(chartId => {
                        if (dashboardCharts[chartId]) {
                            dashboardCharts[chartId].update();
                            console.log(`✅ Chart ${chartId} updated`);
                        }
                    });
                },

                // Clean all charts
                cleanCharts: function() {
                    console.log('🧹 Cleaning all charts...');
                    cleanupCharts();
                },

                // Emergency chart reset
                emergencyReset: function() {
                    console.log('🚨 Emergency chart reset...');
                    emergencyChartReset();
                },

                // Force reload charts (nuclear option)
                forceReload: function() {
                    console.log('💥 Force reloading charts...');
                    emergencyChartReset();
                    setTimeout(() => {
                        if (typeof initDashboardCharts === 'function') {
                            initDashboardCharts();
                            console.log('🔄 Charts force reloaded');
                        } else {
                            console.log('🔄 Reloading page to recreate charts...');
                            window.location.reload();
                        }
                    }, 500);
                },

                // Test sidebar functionality (responsive behavior)
                testSidebar: function() {
                    const sidebar = document.getElementById('sidebar');
                    const mainContent = document.getElementById('main-content');

                    console.log('🧪 Testing responsive sidebar functionality...');
                    console.log('Screen width:', window.innerWidth);
                    console.log('Sidebar element:', sidebar);
                    console.log('Main content element:', mainContent);

                    // Test toggle berdasarkan ukuran layar
                    const isSidebarHidden = sidebar.classList.contains('-translate-x-full');

                    if (window.innerWidth >= 1024) {
                        // Desktop behavior test
                        console.log('🖥️ Testing desktop behavior');
                        if (isSidebarHidden) {
                            sidebar.classList.remove('-translate-x-full');
                            mainContent.classList.add('main-content-shift');
                            console.log('📖 Desktop sidebar opened with content shift');
                        } else {
                            sidebar.classList.add('-translate-x-full');
                            mainContent.classList.remove('main-content-shift');
                            console.log('📕 Desktop sidebar closed with content reset');
                        }
                    } else {
                        // Mobile behavior test
                        console.log('📱 Testing mobile behavior');
                        if (isSidebarHidden) {
                            sidebar.classList.remove('-translate-x-full');
                            mainContent.classList.remove('main-content-shift');
                            console.log('📖 Mobile sidebar opened as overlay');
                        } else {
                            sidebar.classList.add('-translate-x-full');
                            mainContent.classList.remove('main-content-shift');
                            console.log('📕 Mobile sidebar closed');
                        }
                    }

                    setTimeout(() => {
                        // Reset ke posisi semula
                        if (window.innerWidth >= 1024) {
                            if (isSidebarHidden) {
                                sidebar.classList.add('-translate-x-full');
                                mainContent.classList.remove('main-content-shift');
                            } else {
                                sidebar.classList.remove('-translate-x-full');
                                mainContent.classList.add('main-content-shift');
                            }
                        } else {
                            if (isSidebarHidden) {
                                sidebar.classList.add('-translate-x-full');
                            } else {
                                sidebar.classList.remove('-translate-x-full');
                            }
                            mainContent.classList.remove('main-content-shift');
                        }
                        console.log(' Responsive sidebar test completed');
                    }, 2000);
                },
                // Test responsive breakpoints
                testBreakpoints: function() {
                    const breakpoints = [320, 375, 768, 1024, 1200, 1920];
                    breakpoints.forEach(width => {
                        setTimeout(() => {
                            // remove all dev-width-* classes first
                            document.body.classList.remove('dev-width-320','dev-width-375','dev-width-768','dev-width-1024','dev-width-1200','dev-width-1920');
                            document.body.classList.add('dev-device', `dev-width-${width}`);
                            console.log(`📏 Testing width via class: ${width}px`);
                        }, breakpoints.indexOf(width) * 1000);
                    });
                },

                // Show page info
                pageInfo: function() {
                    console.group('📋 Page Information');
                    console.log('URL:', window.location.href);
                    console.log('User Agent:', navigator.userAgent);
                    console.log('Screen Size:', screen.width + 'x' + screen.height);
                    console.log('Viewport Size:', window.innerWidth + 'x' + window.innerHeight);
                    console.log('Charts:', Object.keys(dashboardCharts));
                    console.groupEnd();
                }
            };

            if (window.isDevelopment) {
                console.log('%c🛠️ Development Tools tersedia!', 'color: #4ECDC4; font-size: 14px; font-weight: bold;');
                console.log('%cGunakan: devTools.toggleResponsive("mobile"), devTools.debugCharts(), devTools.emergencyReset()', 'color: #95E1D3; font-size: 12px;');
                console.log('%cKetik "devTools" untuk melihat semua fungsi yang tersedia', 'color: #95E1D3; font-size: 12px;');
            }
        }

        // Initialize page
        document.addEventListener('DOMContentLoaded', function() {
            if (window.isDevelopment) {
                console.log('%cBINA UMMAH ADMIN PANEL', 'color: #4CAF50; font-size: 20px; font-weight: bold;');
                console.log('%cSistem keamanan aktif - Dashboard loaded', 'color: #2196F3; font-size: 14px;');
            }

            // Sidebar Toggle yang Diperbaiki - Sidebar Menggeser, Bukan Menutupi
            const sidebarToggleButton = document.getElementById('sidebar-toggle');
            const sidebar = document.getElementById('sidebar');
            const mainContent = document.getElementById('main-content');

            // State management - sidebar status
            let isSidebarOpen = window.innerWidth >= 1024; // Default terbuka di desktop

            function toggleSidebar() {
                isSidebarOpen = !isSidebarOpen;

                if (window.innerWidth >= 1024) {
                    // Desktop: Sidebar menggeser halaman
                    if (isSidebarOpen) {
                        // Buka sidebar - geser sidebar masuk dan main content ke kanan
                        sidebar.classList.remove('-translate-x-full');
                        mainContent.classList.add('main-content-shift'); // tanpa inline style
                    } else {
                        // Tutup sidebar - geser sidebar keluar dan main content ke kiri
                        sidebar.classList.add('-translate-x-full');
                        mainContent.classList.remove('main-content-shift');
                    }
                } else {
                    // Mobile/Tablet: Sidebar overlay, halaman TIDAK bergeser
                    if (isSidebarOpen) {
                        // Buka sidebar - overlay di atas halaman
                        sidebar.classList.remove('-translate-x-full');
                        // Halaman tetap di tempatnya, tidak bergeser
                        mainContent.classList.remove('main-content-shift');
                    } else {
                        // Tutup sidebar - sembunyikan sidebar
                        sidebar.classList.add('-translate-x-full');
                        mainContent.classList.remove('main-content-shift');
                    }
                }
            }

            // Event listener untuk toggle button
            if (sidebarToggleButton) {
                sidebarToggleButton.addEventListener('click', function(e) {
                    e.preventDefault();
                    e.stopPropagation();
                    toggleSidebar();
                });
            }

            // Tutup sidebar ketika klik di luar area (hanya mobile)
            document.addEventListener('click', function(e) {
                if (window.innerWidth < 1024 && isSidebarOpen) {
                    const isClickInsideSidebar = sidebar.contains(e.target);
                    const isClickOnToggle = sidebarToggleButton && sidebarToggleButton.contains(e.target);

                    if (!isClickInsideSidebar && !isClickOnToggle) {
                        isSidebarOpen = false;
                        sidebar.classList.add('-translate-x-full');
                        // Mobile: halaman tetap tidak bergeser
                        mainContent.classList.remove('main-content-shift');
                    }
                }
            });

            // Handle window resize dengan responsive yang benar
            window.addEventListener('resize', function() {
                if (window.innerWidth >= 1024) {
                    // Desktop: sidebar default terbuka dengan halaman bergeser
                    if (!isSidebarOpen) {
                        isSidebarOpen = true;
                        sidebar.classList.remove('-translate-x-full');
                        mainContent.classList.add('main-content-shift');
                    } else {
                        // Pastikan layout konsisten
                        sidebar.classList.remove('-translate-x-full');
                        mainContent.classList.add('main-content-shift');
                    }
                } else {
                    // Mobile: sidebar bisa overlay, halaman TIDAK bergeser
                    if (isSidebarOpen) {
                        sidebar.classList.remove('-translate-x-full');
                    } else {
                        sidebar.classList.add('-translate-x-full');
                    }
                    // Halaman selalu full width di mobile
                    mainContent.classList.remove('main-content-shift');
                }
            });

            // Inisialisasi berdasarkan ukuran layar
            if (window.innerWidth >= 1024) {
                // Desktop: sidebar terbuka, main content tergeser
                isSidebarOpen = true;
                sidebar.classList.remove('-translate-x-full');
                mainContent.classList.add('main-content-shift');
            } else {
                // Mobile: sidebar tertutup, halaman full width
                isSidebarOpen = false;
                sidebar.classList.add('-translate-x-full');
                mainContent.classList.remove('main-content-shift');
            }

            // Hide loading screen
            setTimeout(function() {
                const loadingScreen = document.getElementById('loading-screen');
                if (loadingScreen) {
                    loadingScreen.classList.add('transition-opacity', 'duration-300', 'opacity-0');
                    setTimeout(function() {
                        loadingScreen.classList.add('hidden');
                    }, 300);
                }
            }, 500);

            // Security measures (hanya aktif di production)
            if (!window.isDevelopment) {
                document.addEventListener('contextmenu', function(e) {
                    e.preventDefault();
                    return false;
                });

                document.addEventListener('keydown', function(e) {
                    if (e.key === 'F12' ||
                        (e.ctrlKey && e.shiftKey && e.key === 'I') ||
                        (e.ctrlKey && e.shiftKey && e.key === 'C') ||
                        (e.ctrlKey && e.key === 'u')) {
                        e.preventDefault();
                        return false;
                    }
                });
            } else {
                // Development mode messages - only show if development is true
                if (window.isDevelopment) {
                    console.log('%c🚀 DEVELOPMENT MODE AKTIF', 'color: #FF6B6B; font-size: 16px; font-weight: bold;');
                    console.log('%c✅ F12, Inspect Element, dan Right Click diizinkan', 'color: #4ECDC4; font-size: 12px;');
                    console.log('%c⚠️  Jangan lupa set isDevelopment = false untuk production!', 'color: #FFE66D; font-size: 12px;');
                }
            }
        });

        // Chart helper functions with better Chart.js compatibility
        window.destroyExistingChart = function(chartId) {
            try {
                // Destroy our tracked chart
                if (dashboardCharts[chartId]) {
                    dashboardCharts[chartId].destroy();
                    delete dashboardCharts[chartId];
                    console.log(`🗑️ Chart ${chartId} destroyed from dashboardCharts`);
                }

                // Destroy global Chart instances (Chart.js v3+ compatible)
                if (window.Chart && window.Chart.getChart) {
                    const existingChart = window.Chart.getChart(chartId);
                    if (existingChart) {
                        existingChart.destroy();
                        console.log(`🗑️ Global Chart ${chartId} destroyed`);
                    }
                }

                // Alternative: Get chart by canvas element
                const canvas = document.getElementById(chartId);
                if (canvas) {
                    // Try to get chart instance from canvas
                    const chartFromCanvas = window.Chart && window.Chart.getChart ? window.Chart.getChart(canvas) : null;
                    if (chartFromCanvas) {
                        chartFromCanvas.destroy();
                        console.log(`🗑️ Canvas Chart ${chartId} destroyed`);
                    }

                    // Clear canvas completely
                    const ctx = canvas.getContext('2d');
                    ctx.clearRect(0, 0, canvas.width, canvas.height);

                    // Reset canvas properties
                    canvas.removeAttribute('style');
                }
            } catch (error) {
                console.warn(`⚠️ Error destroying chart ${chartId}:`, error);
            }
        };

        window.createChart = function(canvasId, config) {
            try {
                // Always destroy existing chart first
                destroyExistingChart(canvasId);

                const canvas = document.getElementById(canvasId);
                if (canvas) {
                    // Final canvas preparation
                    const ctx = canvas.getContext('2d');
                    ctx.clearRect(0, 0, canvas.width, canvas.height);

                    // Ensure canvas is ready
                    canvas.removeAttribute('style');

                    // Create new chart immediately (synchronous)
                    try {
                        dashboardCharts[canvasId] = new Chart(canvas, config);
                        console.log(`📊 Chart ${canvasId} created successfully`);
                        return dashboardCharts[canvasId];
                    } catch (chartError) {
                        console.warn(`⚠️ Chart creation failed for ${canvasId}, attempting cleanup and retry...`);

                        // More aggressive cleanup for retry
                        if (window.Chart && window.Chart.getChart) {
                            const existingChart = window.Chart.getChart(canvas);
                            if (existingChart) {
                                existingChart.destroy();
                                console.log(`🗑️ Destroyed existing chart on canvas ${canvasId}`);
                            }
                        }

                        // Clear canvas again
                        ctx.clearRect(0, 0, canvas.width, canvas.height);

                        // Retry chart creation
                        try {
                            dashboardCharts[canvasId] = new Chart(canvas, config);
                            console.log(`📊 Chart ${canvasId} created on retry`);
                            return dashboardCharts[canvasId];
                        } catch (retryError) {
                            console.error(`❌ Retry failed for chart ${canvasId}:`, retryError);
                            return null;
                        }
                    }
                } else {
                    console.warn(`⚠️ Canvas ${canvasId} not found`);
                    return null;
                }

            } catch (error) {
                console.error(`❌ Error in createChart for ${canvasId}:`, error);
                return null;
            }
        };

        // Cleanup function for page navigation
        window.cleanupCharts = function() {
            console.log('🧹 Starting complete chart cleanup...');

            // Destroy our tracked charts
            Object.keys(dashboardCharts).forEach(chartId => {
                try {
                    if (dashboardCharts[chartId]) {
                        dashboardCharts[chartId].destroy();
                        console.log(`🗑️ Destroyed tracked chart: ${chartId}`);
                    }
                } catch (e) {
                    console.warn(`⚠️ Error destroying tracked chart ${chartId}:`, e);
                }
            });

            // Clear our tracking object
            dashboardCharts = {};

            // Clean up canvas elements
            ['donasiChart', 'programChart'].forEach(canvasId => {
                const canvas = document.getElementById(canvasId);
                if (canvas) {
                    // Try to destroy chart by canvas
                    if (window.Chart && window.Chart.getChart) {
                        const chart = window.Chart.getChart(canvas);
                        if (chart) {
                            chart.destroy();
                            console.log(`🗑️ Destroyed canvas chart: ${canvasId}`);
                        }
                    }

                    // Clear canvas
                    const ctx = canvas.getContext('2d');
                    ctx.clearRect(0, 0, canvas.width, canvas.height);
                }
            });

            console.log('✅ Complete chart cleanup finished');
        };

        // Emergency chart reset function
        window.emergencyChartReset = function() {
            console.log('🚨 Emergency chart reset initiated...');

            try {
                // Clear our tracking first
                dashboardCharts = {};

                // Clear all known canvas elements
                ['donasiChart', 'programChart'].forEach(canvasId => {
                    const canvas = document.getElementById(canvasId);
                    if (canvas) {
                        // Multiple approaches to destroy chart

                        // Method 1: Chart.getChart
                        if (window.Chart && window.Chart.getChart) {
                            const chart = window.Chart.getChart(canvas);
                            if (chart) {
                                try {
                                    chart.destroy();
                                    console.log(`🗑️ Destroyed chart via getChart: ${canvasId}`);
                                } catch (e) {
                                    console.warn(`⚠️ getChart destroy failed for ${canvasId}:`, e);
                                }
                            }
                        }

                        // Method 2: Direct canvas cleanup
                        const ctx = canvas.getContext('2d');
                        ctx.clearRect(0, 0, canvas.width, canvas.height);

                        // Method 3: Reset canvas attributes only (no inline styles)
                        canvas.removeAttribute('style');

                        // Method 4: Remove Chart.js properties
                        if (canvas.chart) {
                            canvas.chart = null;
                        }

                        console.log(`🧹 Canvas ${canvasId} completely reset`);
                    }
                });

                console.log('✅ Emergency reset completed - safe to recreate charts');

            } catch (error) {
                console.error('❌ Emergency reset error:', error);
            }
        };

        // Auto cleanup on page unload
        window.addEventListener('beforeunload', function() {
            cleanupCharts();
        });

        // Profile Dropdown Functionality
        document.addEventListener('DOMContentLoaded', function() {
            const userMenuButton = document.getElementById('user-menu-button');
            const userDropdown = document.getElementById('user-dropdown');
            const dropdownArrow = document.getElementById('dropdown-arrow');

            if (userMenuButton && userDropdown) {
                // Toggle dropdown
                userMenuButton.addEventListener('click', function(e) {
                    e.preventDefault();
                    e.stopPropagation();

                    const isHidden = userDropdown.classList.contains('hidden');

                    if (isHidden) {
                        userDropdown.classList.remove('hidden');
                        dropdownArrow.classList.add('rotate-180');
                    } else {
                        userDropdown.classList.add('hidden');
                        dropdownArrow.classList.remove('rotate-180');
                    }
                });

                // Close dropdown when clicking outside
                document.addEventListener('click', function(e) {
                    if (!userMenuButton.contains(e.target)) {
                        userDropdown.classList.add('hidden');
                        dropdownArrow.classList.remove('rotate-180');
                    }
                });
            }

            // Load and update header user data
            loadHeaderUserData();
        });

        // Function to load and update header user data
        async function loadHeaderUserData() {
            try {
                const response = await fetch(window.getBaseUrl() + 'api/profile/', {
                    method: 'GET',
                    headers: {
                        'Content-Type': 'application/json'
                    }
                });

                const result = await response.json();

                if (result.success && result.data) {
                    const userData = result.data;
                    const headerName = document.getElementById('header-user-name');

                    // Update name
                    if (headerName && userData.nama) {
                        headerName.textContent = userData.nama;
                    }

                    // Update photo
                    if (userData.photo_profile) {
                        const photoUrl = window.getBaseUrl() + 'assets/uploads/profil/' + userData.photo_profile;
                        updateHeaderPhoto(photoUrl, userData.photo_profile);
                    }
                }
            } catch (error) {
                console.log('Could not load header user data:', error.message);
                // Fail silently for header updates
            }
        }

    // Logout function
    function logout() {
            Swal.fire({
                title: 'Logout Konfirmasi',
                text: 'Apakah Anda yakin ingin keluar dari sistem?',
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#ef4444',
                cancelButtonColor: '#6b7280',
                confirmButtonText: 'Ya, Logout',
                cancelButtonText: 'Batal'
            }).then((result) => {
                if (result.isConfirmed) {
                    // STOP session checking to prevent interference
                    if (window.secureAdmin && window.secureAdmin.sessionInterval) {
                        clearInterval(window.secureAdmin.sessionInterval);
                    }

                    // Show loading
                    Swal.fire({
                        title: 'Logging out...',
                        text: 'Menghapus sesi dan mengalihkan...',
                        allowOutsideClick: false,
                        allowEscapeKey: false,
                        showConfirmButton: false,
                        willOpen: () => {
                            Swal.showLoading();
                        }
                    });

                    // Redirect to dedicated logout endpoint after short delay
                    setTimeout(() => {
                        window.location.href = window.getBaseUrl() + 'req-init50-logout?cache_bust=' + Date.now();
                    }, 1500);
                }
            });
        }

        // Open Profile Modal function
    async function openProfileModal() {
            try {
                // Load current user data
                const response = await fetch(window.getBaseUrl() + 'api/profile/', {
                    method: 'GET',
                    headers: {
                        'Content-Type': 'application/json'
                    }
                });

                const result = await response.json();

                if (!result.success) {
                    throw new Error(result.message || 'Gagal memuat data profil');
                }

                const userData = result.data;
                const photoUrl = userData.photo_profile
                    ? (window.getBaseUrl() + 'assets/uploads/profil/' + userData.photo_profile)
                    : (window.getBaseUrl() + 'assets/images/default-user.svg');

                Swal.fire({
                    title: 'Profil Pengguna',
                    html: `
                        <div class="space-y-6 text-left">
                            <!-- Profile Photo Section -->
                            <div class="text-center">
                                <div class="relative inline-block">
                                    <img id="profile-modal-photo" src="${photoUrl}"
                                         alt="Profile Photo"
                                         class="w-24 h-24 rounded-full object-cover border-4 border-green-200 mx-auto">
                                    <button data-action="change-profile-photo"
                                            class="absolute bottom-0 right-0 bg-green-500 text-white rounded-full p-2 hover:bg-green-600 transition-colors">
                                        <i class="fas fa-camera text-sm"></i>
                                    </button>
                                </div>
                                <p class="text-xs text-gray-500 mt-2">Klik ikon kamera untuk mengubah foto</p>
                            </div>

                            <!-- Profile Information -->
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">Nama Lengkap</label>
                                    <div class="p-3 bg-gray-50 rounded-lg border">
                                        <span class="text-gray-900">${userData.nama || 'Belum diisi'}</span>
                                    </div>
                                </div>

                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">Email</label>
                                    <div class="p-3 bg-gray-50 rounded-lg border">
                                        <span class="text-gray-900">${userData.email || 'Belum diisi'}</span>
                                    </div>
                                </div>

                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">No. WhatsApp</label>
                                    <div class="p-3 bg-gray-50 rounded-lg border">
                                        <span class="text-gray-900">${userData.whatsapp || 'Belum diisi'}</span>
                                    </div>
                                </div>

                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">Alamat</label>
                                    <div class="p-3 bg-gray-50 rounded-lg border">
                                        <span class="text-gray-900">${userData.alamat || 'Belum diisi'}</span>
                                    </div>
                                </div>
                            </div>

                            <!-- Security Section -->
                            <div>
                                <h3 class="text-lg font-semibold text-gray-900 mb-3 flex items-center">
                                    <i class="fas fa-shield-alt mr-2 text-green-600"></i>
                                    Keamanan
                                </h3>

                                <div class="space-y-3">
                                    <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg border">
                                        <div class="flex items-center">
                                            <i class="fas fa-mobile-alt text-blue-500 mr-3"></i>
                                            <div>
                                                <span class="font-medium text-gray-900">Autentikasi 2 Faktor</span>
                                                <p class="text-sm text-gray-600">Keamanan tambahan untuk login</p>
                                            </div>
                                        </div>
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium ${userData.is_2fa_enabled ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-800'}">
                                            <i class="fas ${userData.is_2fa_enabled ? 'fa-check-circle' : 'fa-times-circle'} mr-1"></i>
                                            ${userData.is_2fa_enabled ? 'Aktif' : 'Nonaktif'}
                                        </span>
                                    </div>
                                </div>
                            </div>

                            <!-- Action Buttons -->
                            <div class="flex space-x-3 pt-4 border-t">
                                <button data-action="edit-profile"
                                        class="flex-1 bg-green-500 text-white px-4 py-2 rounded-lg hover:bg-green-600 transition-colors">
                                    <i class="fas fa-edit mr-2"></i>
                                    Edit Profil
                                </button>
                                <button data-action="change-password"
                                        class="flex-1 bg-blue-500 text-white px-4 py-2 rounded-lg hover:bg-blue-600 transition-colors">
                                    <i class="fas fa-lock mr-2"></i>
                                    Ganti Password
                                </button>
                            </div>
                        </div>
                    `,
                    showConfirmButton: true,
                    confirmButtonText: 'Tutup',
                    confirmButtonColor: '#10b981',
                    width: '800px',
                    customClass: {
                        popup: 'rounded-xl',
                        title: 'text-xl font-semibold text-gray-900'
                    }
                });

            } catch (error) {
                console.error('Error loading profile:', error);
                Swal.fire({
                    icon: 'error',
                    title: 'Gagal Memuat Profil',
                    text: error.message || 'Terjadi kesalahan saat memuat data profil',
                    confirmButtonColor: '#ef4444'
                });
            }
        }

        // Profile related functions
    function changeProfilePhoto() {
            const input = document.createElement('input');
            input.type = 'file';
            input.accept = 'image/*';
            input.classList.add('hidden');

            input.addEventListener('change', async function(e) {
                const file = e.target.files[0];
                if (!file) return;

                // Validate file size (2MB max)
                if (file.size > 2 * 1024 * 1024) {
                    Swal.fire({
                        icon: 'error',
                        title: 'File Terlalu Besar',
                        text: 'Ukuran file maksimal 2MB',
                        confirmButtonColor: '#ef4444'
                    });
                    return;
                }

                // Validate file type
                const allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
                if (!allowedTypes.includes(file.type)) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Format File Tidak Valid',
                        text: 'Hanya file JPG, PNG, dan GIF yang diperbolehkan',
                        confirmButtonColor: '#ef4444'
                    });
                    return;
                }

                // Show loading
                Swal.fire({
                    title: 'Mengupload Foto...',
                    allowOutsideClick: false,
                    allowEscapeKey: false,
                    showConfirmButton: false,
                    didOpen: () => {
                        Swal.showLoading();
                    }
                });

                try {
                    const formData = new FormData();
                    formData.append('photo', file);
                    const csrf = window.getCSRFToken();
                    if (csrf) formData.append('csrf_token', csrf);

                    const response = await fetch(window.getBaseUrl() + 'api/profile/upload-photo.php', {
                        method: 'POST',
                        headers: csrf ? { 'X-CSRF-Token': csrf } : {},
                        body: formData
                    });

                    const result = await response.json();

                    if (result.success) {
                        // Update modal photo if exists
                        const modalPhoto = document.getElementById('profile-modal-photo');
                        if (modalPhoto) {
                            const cbUrl = result.data.url + (result.data.url.includes('?') ? '&' : '?') + 'cb=' + Date.now();
                            const temp = new Image();
                            temp.onload = () => { modalPhoto.src = cbUrl; };
                            temp.onerror = () => { modalPhoto.src = window.getBaseUrl() + 'assets/images/default-user.svg'; };
                            temp.src = cbUrl;
                        }

                        // Update header photo
                        updateHeaderPhoto(result.data.url, result.data.filename);

                        // Sync header from server to ensure consistency
                        if (typeof loadHeaderUserData === 'function') {
                            setTimeout(() => loadHeaderUserData(), 50);
                        }

                        Swal.fire({
                            icon: 'success',
                            title: 'Foto Berhasil Diperbarui',
                            text: result.message,
                            confirmButtonColor: '#10b981'
                        });
                    } else {
                        throw new Error(result.message || 'Gagal mengupload foto');
                    }
                } catch (error) {
                    console.error('Upload error:', error);
                    Swal.fire({
                        icon: 'error',
                        title: 'Gagal Upload Foto',
                        text: error.message || 'Terjadi kesalahan saat upload foto',
                        confirmButtonColor: '#ef4444'
                    });
                }
            });

            document.body.appendChild(input);
            input.click();
            document.body.removeChild(input);
        }

        // Function to update header photo
        function updateHeaderPhoto(photoUrl, filename) {
            const headerContainer = document.querySelector('#user-menu-button');
            if (!headerContainer) return;

            const existingPhoto = headerContainer.querySelector('#header-user-photo');
            const existingIcon = headerContainer.querySelector('#header-user-icon');

            const defaultImg = window.getBaseUrl() + 'assets/images/default-user.svg';

            // Update header photo/icon with preload to avoid broken preview
            if (photoUrl && filename) {
                const urlWithCB = photoUrl + (photoUrl.includes('?') ? '&' : '?') + 'cb=' + Date.now();
                const pre = new Image();
                pre.onload = function() {
                    if (existingIcon) {
                        existingIcon.outerHTML = `<img id="header-user-photo" src="${urlWithCB}" alt="User" class="w-8 h-8 rounded-full object-cover border-2 border-green-200 js-img-fallback" data-fallback="${defaultImg}">`;
                    } else if (existingPhoto) {
                        existingPhoto.src = urlWithCB;
                        existingPhoto.classList.add('js-img-fallback');
                        existingPhoto.setAttribute('data-fallback', defaultImg);
                    }
                };
                pre.onerror = function(){
                    if (existingIcon) {
                        // keep icon; no change
                    } else if (existingPhoto) {
                        existingPhoto.src = defaultImg;
                    }
                };
                pre.src = urlWithCB;
            }

            // Update dropdown photo/icon
            const dropdownPhoto = document.querySelector('#dropdown-user-photo');
            const dropdownIcon = document.querySelector('#dropdown-user-icon');

            if (photoUrl && filename) {
                const urlWithCB = photoUrl + (photoUrl.includes('?') ? '&' : '?') + 'cb=' + Date.now();
                const pre2 = new Image();
                pre2.onload = function(){
                    if (dropdownIcon) {
                        dropdownIcon.outerHTML = `<img id=\"dropdown-user-photo\" src=\"${urlWithCB}\" alt=\"User\" class=\"w-4 h-4 rounded-full object-cover mr-3 border border-gray-300 js-img-fallback\" data-fallback=\"${defaultImg}\">`;
                    } else if (dropdownPhoto) {
                        dropdownPhoto.src = urlWithCB;
                        dropdownPhoto.classList.add('js-img-fallback');
                        dropdownPhoto.setAttribute('data-fallback', defaultImg);
                    }
                };
                pre2.onerror = function(){
                    if (!dropdownIcon && dropdownPhoto) {
                        dropdownPhoto.src = defaultImg;
                    }
                };
                pre2.src = urlWithCB;
            }
        }

    async function editProfile() {
            try {
                // Load current user data
                const response = await fetch(window.getBaseUrl() + 'api/profile/', {
                    method: 'GET',
                    headers: {
                        'Content-Type': 'application/json'
                    }
                });

                const result = await response.json();

                if (!result.success) {
                    throw new Error(result.message || 'Gagal memuat data profil');
                }

                const userData = result.data;

                Swal.fire({
                    title: 'Edit Profil',
                    html: `
                        <form id="editProfileForm" class="space-y-4 text-left">
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <!-- Nama Lengkap -->
                                <div class="md:col-span-2">
                                    <label class="block text-sm font-medium text-gray-700 mb-2">
                                        <i class="fas fa-user mr-1"></i>
                                        Nama Lengkap *
                                    </label>
                                    <input type="text"
                                           id="fullName"
                                           value="${userData.nama || ''}"
                                           class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-green-500"
                                           required>
                                </div>

                                <!-- Email -->
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">
                                        <i class="fas fa-envelope mr-1"></i>
                                        Email *
                                    </label>
                                    <input type="email"
                                           id="email"
                                           value="${userData.email || ''}"
                                           class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-green-500"
                                           required>
                                </div>

                                <!-- No. WhatsApp -->
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">
                                        <i class="fab fa-whatsapp mr-1"></i>
                                        No. WhatsApp *
                                    </label>
                                    <input type="tel"
                                           id="phone"
                                           value="${userData.whatsapp || ''}"
                                           class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-green-500"
                                           required>
                                </div>

                                <!-- Alamat -->
                                <div class="md:col-span-2">
                                    <label class="block text-sm font-medium text-gray-700 mb-2">
                                        <i class="fas fa-map-marker-alt mr-1"></i>
                                        Alamat
                                    </label>
                                    <textarea id="address"
                                              rows="3"
                                              placeholder="Masukkan alamat lengkap..."
                                              class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-green-500">${userData.alamat || ''}</textarea>
                                </div>
                            </div>

                            <p class="text-xs text-gray-500 mt-4">
                                <i class="fas fa-info-circle mr-1"></i>
                                Fields bertanda * wajib diisi
                            </p>
                        </form>
                    `,
                    showCancelButton: true,
                    confirmButtonText: '<i class="fas fa-save mr-2"></i>Simpan Perubahan',
                    cancelButtonText: '<i class="fas fa-times mr-2"></i>Batal',
                    confirmButtonColor: '#10b981',
                    cancelButtonColor: '#6b7280',
                    width: '700px',
                    customClass: {
                        popup: 'rounded-xl',
                        title: 'text-xl font-semibold text-gray-900'
                    },
                    preConfirm: async () => {
                        // Validasi form
                        const fullName = document.getElementById('fullName').value.trim();
                        const email = document.getElementById('email').value.trim();
                        const phone = document.getElementById('phone').value.trim();
                        const address = document.getElementById('address').value.trim();

                        if (!fullName || !email || !phone) {
                            Swal.showValidationMessage('Mohon lengkapi semua field yang wajib diisi');
                            return false;
                        }

                        // Validasi email
                        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                        if (!emailRegex.test(email)) {
                            Swal.showValidationMessage('Format email tidak valid');
                            return false;
                        }

                        // Validasi phone
                        const phoneRegex = /^[\+]?[0-9\s\-\(\)]{10,}$/;
                        if (!phoneRegex.test(phone)) {
                            Swal.showValidationMessage('Format nomor WhatsApp tidak valid');
                            return false;
                        }

                        // Save data
                        try {
                            const saveResponse = await fetch(window.getBaseUrl() + 'api/profile/', {
                                method: 'POST',
                                headers: {
                                    'Content-Type': 'application/json',
                                    'X-CSRF-Token': window.getCSRFToken()
                                },
                                body: JSON.stringify({
                                    nama: fullName,
                                    email: email,
                                    whatsapp: phone,
                                    alamat: address
                                })
                            });

                            const saveResult = await saveResponse.json();

                            if (!saveResult.success) {
                                throw new Error(saveResult.message || 'Gagal menyimpan data');
                            }

                            // Update header name if changed
                            const headerName = document.getElementById('header-user-name');
                            if (headerName && fullName !== userData.nama) {
                                headerName.textContent = fullName;
                            }

                            return true;
                        } catch (error) {
                            console.error('Save error:', error);
                            Swal.showValidationMessage(error.message || 'Gagal menyimpan data profil');
                            return false;
                        }
                    }
                }).then((result) => {
                    if (result.isConfirmed) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Profil Berhasil Diperbarui',
                            text: 'Data profil Anda telah berhasil disimpan',
                            confirmButtonColor: '#10b981'
                        });
                    }
                });

            } catch (error) {
                console.error('Error loading profile for edit:', error);
                Swal.fire({
                    icon: 'error',
                    title: 'Gagal Memuat Data',
                    text: error.message || 'Terjadi kesalahan saat memuat data profil',
                    confirmButtonColor: '#ef4444'
                });
            }
        }

    function changePassword() {
            Swal.fire({
                title: 'Ganti Password',
                html: `
                    <form id="changePasswordForm" class="space-y-4 text-left">
                        <!-- Password Lama -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                <i class="fas fa-lock mr-1"></i>
                                Password Lama *
                            </label>
                            <div class="relative">
                                <input type="password"
                                       id="currentPassword"
                                       placeholder="Masukkan password saat ini"
                                       class="w-full px-3 py-2 pr-10 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-green-500"
                                       required>
                <button type="button"
                    data-action="toggle-password" data-target="currentPassword"
                    class="absolute inset-y-0 right-0 pr-3 flex items-center">
                                    <i class="fas fa-eye text-gray-400 hover:text-gray-600" id="currentPassword-icon"></i>
                                </button>
                            </div>
                        </div>

                        <!-- Password Baru -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                <i class="fas fa-key mr-1"></i>
                                Password Baru *
                            </label>
                            <div class="relative">
                                <input type="password"
                                       id="newPassword"
                                       placeholder="Masukkan password baru"
                                       class="w-full px-3 py-2 pr-10 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-green-500"
                                       oninput="checkPasswordStrength(this.value)"
                                       required>
                <button type="button"
                    data-action="toggle-password" data-target="newPassword"
                    class="absolute inset-y-0 right-0 pr-3 flex items-center">
                                    <i class="fas fa-eye text-gray-400 hover:text-gray-600" id="newPassword-icon"></i>
                                </button>
                            </div>

                            <!-- Password Strength Indicator -->
                            <div class="mt-2">
                                <div class="flex justify-between text-xs text-gray-600 mb-1">
                                    <span>Kekuatan Password</span>
                                    <span id="passwordStrengthText">Lemah</span>
                                </div>
                                <div class="w-full bg-gray-200 rounded-full h-2">
                                    <div id="passwordStrengthBar" class="bg-red-500 h-2 rounded-full transition-all duration-300" style="width: 0%"></div>
                                </div>
                            </div>
                        </div>

                        <!-- Konfirmasi Password Baru -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                <i class="fas fa-shield-alt mr-1"></i>
                                Konfirmasi Password Baru *
                            </label>
                            <div class="relative">
                                <input type="password"
                                       id="confirmPassword"
                                       placeholder="Konfirmasi password baru"
                                       class="w-full px-3 py-2 pr-10 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-green-500"
                                       oninput="checkPasswordMatch()"
                                       required>
                <button type="button"
                    data-action="toggle-password" data-target="confirmPassword"
                    class="absolute inset-y-0 right-0 pr-3 flex items-center">
                                    <i class="fas fa-eye text-gray-400 hover:text-gray-600" id="confirmPassword-icon"></i>
                                </button>
                            </div>
                            <div id="passwordMatchMessage" class="mt-1 text-sm"></div>
                        </div>

                        <!-- Password Requirements -->
                        <div class="bg-blue-50 border border-blue-200 rounded-lg p-3">
                            <h4 class="text-sm font-medium text-blue-900 mb-2">
                                <i class="fas fa-info-circle mr-1"></i>
                                Syarat Password:
                            </h4>
                            <ul class="text-xs text-blue-800 space-y-1">
                                <li id="req-length" class="flex items-center">
                                    <i class="fas fa-times text-red-500 mr-2 w-3"></i>
                                    Minimal 8 karakter
                                </li>
                                <li id="req-uppercase" class="flex items-center">
                                    <i class="fas fa-times text-red-500 mr-2 w-3"></i>
                                    Mengandung huruf besar (A-Z)
                                </li>
                                <li id="req-lowercase" class="flex items-center">
                                    <i class="fas fa-times text-red-500 mr-2 w-3"></i>
                                    Mengandung huruf kecil (a-z)
                                </li>
                                <li id="req-number" class="flex items-center">
                                    <i class="fas fa-times text-red-500 mr-2 w-3"></i>
                                    Mengandung angka (0-9)
                                </li>
                            </ul>
                        </div>

                        <p class="text-xs text-gray-500 mt-4">
                            <i class="fas fa-info-circle mr-1"></i>
                            Password Anda akan disimpan dengan aman
                        </p>
                    </form>
                `,
                showCancelButton: true,
                confirmButtonText: '<i class="fas fa-save mr-2"></i>Ganti Password',
                cancelButtonText: '<i class="fas fa-times mr-2"></i>Batal',
                confirmButtonColor: '#10b981',
                cancelButtonColor: '#6b7280',
                width: '600px',
                customClass: {
                    popup: 'rounded-xl',
                    title: 'text-xl font-semibold text-gray-900'
                },
                preConfirm: async () => {
                    const currentPassword = document.getElementById('currentPassword').value.trim();
                    const newPassword = document.getElementById('newPassword').value.trim();
                    const confirmPassword = document.getElementById('confirmPassword').value.trim();

                    // Validation
                    if (!currentPassword || !newPassword || !confirmPassword) {
                        Swal.showValidationMessage('Mohon lengkapi semua field password');
                        return false;
                    }

                    if (newPassword !== confirmPassword) {
                        Swal.showValidationMessage('Konfirmasi password tidak cocok');
                        return false;
                    }

                    if (newPassword.length < 8) {
                        Swal.showValidationMessage('Password baru minimal 8 karakter');
                        return false;
                    }

                    // Check password complexity
                    const hasUpper = /[A-Z]/.test(newPassword);
                    const hasLower = /[a-z]/.test(newPassword);
                    const hasNumber = /[0-9]/.test(newPassword);

                    if (!hasUpper || !hasLower || !hasNumber) {
                        Swal.showValidationMessage('Password harus mengandung huruf besar, kecil, dan angka');
                        return false;
                    }

                    // Send to API
                    try {
                        const response = await fetch(window.getBaseUrl() + 'api/profile/change-password.php', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-Token': window.getCSRFToken()
                            },
                            body: JSON.stringify({
                                current_password: currentPassword,
                                new_password: newPassword,
                                confirm_password: confirmPassword
                            })
                        });

                        const result = await response.json();

                        if (!result.success) {
                            throw new Error(result.message || 'Gagal mengubah password');
                        }

                        return true;
                    } catch (error) {
                        console.error('Password change error:', error);
                        Swal.showValidationMessage(error.message || 'Gagal mengubah password');
                        return false;
                    }
                }
            }).then((result) => {
                if (result.isConfirmed) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Password Berhasil Diubah',
                        text: 'Password Anda telah berhasil diperbarui',
                        confirmButtonColor: '#10b981'
                    });
                }
            });
        }
    </script>
    <!-- Admin Core (delegation & dashboard helpers) -->
    <script <?= csp_attr() ?>>
        try {
            if (window.isDevelopment) console.log('%c[LOAD] Menyertakan admin-scripts (delegation)', 'color:#059669');
        } catch(_){}
        <?php if (file_exists(__DIR__ . '/admin-scripts.php')): ?>
            <?php include __DIR__ . '/admin-scripts.php'; ?>
        <?php else: ?>
            console.error('[ADMIN] admin-scripts.php tidak ditemukan di <?= addslashes(__DIR__) ?>');
        <?php endif; ?>
    </script>
    <script <?= csp_attr() ?>>
        // Ensure functions are exposed globally for delegated handlers
        window.logout = window.logout || logout;
        window.openProfileModal = window.openProfileModal || openProfileModal;
        window.changeProfilePhoto = window.changeProfilePhoto || changeProfilePhoto;
        window.editProfile = window.editProfile || editProfile;
        window.changePassword = window.changePassword || changePassword;
    </script>

    <!-- Modern ES6+ Module System -->
    <script type="module" <?= csp_attr() ?>>
        // Main application already initialized above via main()
        // This section is kept for potential future enhancements
        console.log('🚀 Modern ES6+ Admin System loaded successfully');
    </script>

    <!-- Legacy Support Script -->
    <?php if (!$ENFORCE_LOCAL_VENDORS): ?>
    <script <?= csp_attr() ?>>
        (function(){
            // Ensure modern features are available (development/non-strict mode only)
            if (!window.fetch) {
                console.warn('⚠️ Modern fetch API not available, loading polyfill...');
                const script = document.createElement('script');
                script.src = 'https://cdn.jsdelivr.net/npm/whatwg-fetch@3.6.2/dist/fetch.umd.js';
                document.head.appendChild(script);
            }

            // EventSource polyfill for older browsers
            if (!window.EventSource) {
                console.warn('⚠️ EventSource not available, loading polyfill...');
                const script = document.createElement('script');
                script.src = 'https://cdn.jsdelivr.net/npm/event-source-polyfill@1.0.31/src/eventsource.min.js';
                document.head.appendChild(script);
            }

            // Modern browser feature detection
            const modernFeatures = {
                esModules: 'noModule' in HTMLScriptElement.prototype,
                fetch: 'fetch' in window,
                eventSource: 'EventSource' in window,
                customElements: 'customElements' in window,
                shadowDOM: 'attachShadow' in Element.prototype
            };

            console.log('🔍 Browser capability check:', modernFeatures);
            window.showToast = function(message, type = 'info', duration = 5000) {
                if (window.AdminApp && window.AdminApp.getGlobalSSE()) {
                    window.AdminApp.getGlobalSSE().showToast(message, type, duration);
                } else {
                    console.log('Toast: ' + message + ' (' + type + ')');
                }
            };

            window.testNotification = function() {
                if (window.AdminApp && window.AdminApp.getGlobalSSE()) {
                    window.AdminApp.getGlobalSSE().testNotification();
                } else {
                    console.log('Test notification triggered (fallback)');
                }
            };
        })();
    </script>
    <?php else: ?>
    <script <?= csp_attr() ?>>
        (function(){
            // Strict local-only mode: do not load external polyfills
            console.log('Strict local-only mode active: skipping CDN polyfills');
            const modernFeatures = {
                esModules: 'noModule' in HTMLScriptElement.prototype,
                fetch: 'fetch' in window,
                eventSource: 'EventSource' in window,
                customElements: 'customElements' in window,
                shadowDOM: 'attachShadow' in Element.prototype
            };
            console.log('🔍 Browser capability check:', modernFeatures);
            window.showToast = function(message, type = 'info', duration = 5000) {
                if (window.AdminApp && window.AdminApp.getGlobalSSE()) {
                    window.AdminApp.getGlobalSSE().showToast(message, type, duration);
                } else {
                    console.log('Toast: ' + message + ' (' + type + ')');
                }
            };
            window.testNotification = function() {
                if (window.AdminApp && window.AdminApp.getGlobalSSE()) {
                    window.AdminApp.getGlobalSSE().testNotification();
                } else {
                    console.log('Test notification triggered (fallback)');
                }
            };
        })();
    </script>
    <?php endif; ?>
</body>
</html>
