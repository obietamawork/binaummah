<?php /* CSP & header keamanan dikirim dari application/core/Controller.php */ ?>
<?php
    // Pastikan halaman publik yang menyisipkan meta CSRF tidak di-cache
    if (!headers_sent()) {
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        header('Pragma: no-cache');
        header('Expires: 0');
    }
?>
<?php
    // Tentukan slug dan judul halaman lebih awal agar <title> dinamis
    $uriForTitle = $_SERVER['REQUEST_URI'] ?? '';
    $pageSlugEarly = 'beranda';
    if (strpos($uriForTitle, '/donasi') !== false) {
        $pageSlugEarly = 'donasi';
    } elseif (strpos($uriForTitle, '/dokumentasi') !== false) {
        $pageSlugEarly = 'dokumentasi';
    } elseif (strpos($uriForTitle, '/tentang') !== false) {
        $pageSlugEarly = 'tentang';
    }
    if (isset($IS_404) && $IS_404) {
        $pageSlugEarly = '404';
    }

    $buildPageTitle = function($slug) {
        switch ($slug) {
            case 'donasi':
                return 'Donasi - BINA UMMAH';
            case 'dokumentasi':
                return 'Dokumentasi - BINA UMMAH';
            case 'tentang':
                return 'Tentang - BINA UMMAH';
            case '404':
                return 'Halaman Tidak Ditemukan - BINA UMMAH';
            case 'beranda':
            default:
                return 'Beranda - BINA UMMAH';
        }
    };
    // Hormati $pageTitle jika sudah diset oleh halaman pemanggil; jika tidak, gunakan default builder
    if (!isset($pageTitle) || trim($pageTitle) === '') {
        $pageTitle = $buildPageTitle($pageSlugEarly);
    }
?>
<!DOCTYPE html>
<html lang="id" data-csp-nonce="<?= htmlspecialchars(csp_nonce(), ENT_QUOTES, 'UTF-8') ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <!-- Primary Meta Tags -->
    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></title>
    <?php
    // SEO Meta Tags - Dynamic per halaman
    $metaDescription = '';
    $metaKeywords = '';
    $canonicalUrl = 'https://binaummah.com' . ($_SERVER['REQUEST_URI'] ?? '/');

    // Set meta description based on page
    switch ($pageSlugEarly) {
        case 'beranda':
            $metaDescription = 'BINA UMMAH - Baitul Maal wat Tamwil yang berkomitmen membangun ekonomi umat melalui program donasi, wakaf, dan pemberdayaan masyarakat. Mari bersama wujudkan kesejahteraan umat.';
            $metaKeywords = 'bina ummah, baitul maal, BMT, donasi online, wakaf, sedekah, zakat, pemberdayaan umat, charity Indonesia, muslim charity';
            break;
        case 'donasi':
            $metaDescription = 'Salurkan donasi Anda untuk program-program kemanusiaan BINA UMMAH. Bantu saudara di Palestina, wakaf sumur, beasiswa pendidikan, dan program pemberdayaan dhuafa lainnya.';
            $metaKeywords = 'donasi online, sedekah online, donasi palestina, wakaf sumur, beasiswa pendidikan, bantuan dhuafa, charity islam';
            break;
        case 'dokumentasi':
            $metaDescription = 'Dokumentasi kegiatan penyaluran donasi dan program pemberdayaan masyarakat BINA UMMAH. Transparansi dan akuntabilitas dalam setiap langkah kebaikan.';
            $metaKeywords = 'dokumentasi kegiatan, laporan donasi, transparansi donasi, penyaluran bantuan, program kemanusiaan';
            break;
        case 'tentang':
            $metaDescription = 'Tentang BINA UMMAH - Baitul Maal wat Tamwil yang berfokus pada pemberdayaan ekonomi umat melalui program donasi, wakaf, dan pengembangan masyarakat sejak tahun 2010.';
            $metaKeywords = 'tentang bina ummah, profil BMT, lembaga amil zakat, organisasi charity, visi misi bina ummah';
            break;
        default:
            $metaDescription = 'BINA UMMAH - Baitul Maal wat Tamwil yang berkomitmen membangun ekonomi umat melalui program donasi dan pemberdayaan masyarakat.';
            $metaKeywords = 'bina ummah, BMT, donasi, charity, pemberdayaan umat';
    }

    // Override jika sudah diset dari controller (untuk halaman detail program/dokumentasi)
    if (isset($seoDescription) && !empty($seoDescription)) {
        $metaDescription = $seoDescription;
    }
    if (isset($seoKeywords) && !empty($seoKeywords)) {
        $metaKeywords = $seoKeywords;
    }
    if (isset($seoCanonical) && !empty($seoCanonical)) {
        $canonicalUrl = $seoCanonical;
    }
    ?>
    <meta name="description" content="<?= htmlspecialchars($metaDescription, ENT_QUOTES, 'UTF-8') ?>">
    <meta name="keywords" content="<?= htmlspecialchars($metaKeywords, ENT_QUOTES, 'UTF-8') ?>">
    <meta name="author" content="BINA UMMAH">
    <link rel="canonical" href="<?= htmlspecialchars($canonicalUrl, ENT_QUOTES, 'UTF-8') ?>">

    <!-- Open Graph / Facebook -->
    <meta property="og:type" content="website">
    <meta property="og:url" content="<?= htmlspecialchars($canonicalUrl, ENT_QUOTES, 'UTF-8') ?>">
    <meta property="og:title" content="<?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?>">
    <meta property="og:description" content="<?= htmlspecialchars($metaDescription, ENT_QUOTES, 'UTF-8') ?>">
    <meta property="og:image" content="<?= asset_url('images/og-image.jpg') ?>">
    <meta property="og:site_name" content="BINA UMMAH">
    <meta property="og:locale" content="id_ID">

    <!-- Twitter -->
    <meta property="twitter:card" content="summary_large_image">
    <meta property="twitter:url" content="<?= htmlspecialchars($canonicalUrl, ENT_QUOTES, 'UTF-8') ?>">
    <meta property="twitter:title" content="<?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?>">
    <meta property="twitter:description" content="<?= htmlspecialchars($metaDescription, ENT_QUOTES, 'UTF-8') ?>">
    <meta property="twitter:image" content="<?= asset_url('images/og-image.jpg') ?>">

    <!-- Structured Data / JSON-LD for Google -->
    <?php
    // Load SEO helper if not already loaded
    if (!function_exists('get_default_social_media')) {
        // Use __DIR__ for path resolution (works from any entry point)
        require_once __DIR__ . '/../../helpers/SeoHelper.php';
    }

    // Get social media and contact info
    $socialMedia = isset($socialMedia) ? $socialMedia : get_default_social_media();
    $contactInfo = isset($contactInfo) ? $contactInfo : get_default_contact_info();
    ?>
    <script type="application/ld+json"<?= csp_attr(); ?>>
    {
      "@context": "https://schema.org",
      "@type": "Organization",
      "name": "BINA UMMAH",
      "alternateName": "Baitul Maal wat Tamwil BINA UMMAH",
      "url": "https://binaummah.com",
      "logo": "<?= asset_url('images/logo-utama.png') ?>",
      "description": "Baitul Maal wat Tamwil yang berkomitmen membangun ekonomi umat melalui program donasi, wakaf, dan pemberdayaan masyarakat",
      "sameAs": [
        "<?= htmlspecialchars($socialMedia['instagram'] ?? '', ENT_QUOTES) ?>",
        "<?= htmlspecialchars($socialMedia['facebook'] ?? '', ENT_QUOTES) ?>",
        "<?= htmlspecialchars($socialMedia['youtube'] ?? '', ENT_QUOTES) ?>"
      ],
      "contactPoint": {
        "@type": "ContactPoint",
        "telephone": "<?= htmlspecialchars($contactInfo['whatsapp'] ?? '+62-812-2766-9277', ENT_QUOTES) ?>",
        "contactType": "Customer Service",
        "areaServed": "ID",
        "availableLanguage": ["Indonesian"]
      }
    }
    </script>

    <link rel="icon" href="<?= asset_url('images/favico.png') ?>" type="image/png">
    <link rel="stylesheet" href="<?= asset_url('css/public/fonts.css') ?>">

    <link rel="stylesheet" href="<?= asset_url('css/tailwind-compiled.css') ?>">

    <link rel="stylesheet" href="<?= asset_url('vendor/sweetalert2.min.css') ?>">
    <link rel="stylesheet" href="<?= asset_url('vendor/swiper-bundle.min.css') ?>" />

    <link rel="stylesheet" href="<?= asset_url('css/public/style.css') ?>?v=20250828-2135">
    <script<?= csp_attr(); ?>>
      window.BASE_URL = "<?= htmlspecialchars(BASE_URL, ENT_QUOTES) ?>";
    </script>

    <?php /* No global cspNonce exposure; nonce obtained from <html data-csp-nonce> */ ?>

    <script<?= csp_attr(); ?>>
      (function(){
        try {
          var getNonce = function(){
            var el = document.documentElement; // <html>
            return el ? (el.getAttribute('data-csp-nonce') || '') : '';
          };
          var _create = Document.prototype.createElement;
          Document.prototype.createElement = function(tagName){
            var el = _create.apply(this, arguments);
            try {
              if (String(tagName).toLowerCase() === 'style') {
                var n = getNonce(); if (n && !el.nonce) el.setAttribute('nonce', n);
              }
            } catch(e) {}
            return el;
          };
          var ensureNonce = function(node){
            try {
              if (node && node.tagName === 'STYLE') {
                var n = getNonce(); if (n && !node.nonce) node.setAttribute('nonce', n);
              }
            } catch(e) {}
          };
          var patchInsert = function(proto, method){
            if (!proto || !proto[method]) return;
            var orig = proto[method];
            proto[method] = function(){
              ensureNonce(arguments[0]);
              return orig.apply(this, arguments);
            };
          };
          patchInsert(Node.prototype, 'appendChild');
          patchInsert(Node.prototype, 'insertBefore');
          patchInsert(Element.prototype, 'append');
          patchInsert(Element.prototype, 'prepend');
        } catch(e) {}
      })();
    </script>

</head>
<?php
    // Determine current public page for modular JS router
    $uri = $_SERVER['REQUEST_URI'] ?? '';
    $pageSlug = 'beranda';
    if (strpos($uri, '/donasi') !== false) {
        $pageSlug = 'donasi';
    } elseif (strpos($uri, '/dokumentasi') !== false) {
        $pageSlug = 'dokumentasi';
    } elseif (strpos($uri, '/artikel') !== false) {
        $pageSlug = 'artikel';
    } elseif (strpos($uri, '/tentang') !== false) {
        $pageSlug = 'tentang';
    } elseif (strpos($uri, '/program/') !== false || preg_match('~/(?:program)(?:/|$)~', $uri)) {
        $pageSlug = 'program';
    } elseif (strpos($uri, '/req-init50-login1') !== false || strpos($uri, '/req-init50-auth25') !== false) {
        // Auth-specific pages (login & 2FA)
        $pageSlug = 'auth';
    }
    // Override for 404 page when included by 404.php
    if (isset($IS_404) && $IS_404) {
        $pageSlug = '404';
    }

    // Global footer logos wiring
    // If a controller/view has not set $logos yet, prepare it here so footer can render logos site-wide
    if (!isset($logos)) {
        if (isset($companyLogos) && is_array($companyLogos)) {
            $logos = [];
            foreach ($companyLogos as $item) {
                if (count($logos) >= 2) break;
                $logos[] = [
                    'url' => $item['url'] ?? ($item['image_url'] ?? ''),
                    'name' => $item['name'] ?? ($item['title'] ?? 'Logo')
                ];
            }
        } else {
            // Default placeholders (footer will show placeholders when url is empty)
            $logos = [ ['url' => '', 'name' => ''], ['url' => '', 'name' => ''] ];
        }
    }
?>
<?php
  $appEnv = defined('APP_ENV') ? APP_ENV : (getenv('APP_ENV') ?: 'production');
  $DEBUG_ENABLED = (getenv('DEBUG_LOG') === '1') || ($appEnv === 'development');
?>
<body class="bg-gray-50" data-page="<?= htmlspecialchars($pageSlug) ?>" data-debug="<?= $DEBUG_ENABLED ? '1' : '0' ?>" data-env="<?= htmlspecialchars($appEnv, ENT_QUOTES, 'UTF-8') ?>">
<?php if ($appEnv === 'development'): ?>
  <div class="fixed top-0 right-0 z-[9999] bg-red-600 text-white px-2.5 py-1 text-[11px] font-sans rounded-bl-md opacity-90 tracking-wider">DEV MODE (Sandbox)</div>
<?php endif; ?>
    <nav class="bg-white/80 backdrop-blur shadow-xl sticky top-0 z-50 border-b border-gray-200/60">
        <div class="container mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-center py-3 sm:py-4">
                <div class="flex justify-center w-full">
                    <ul class="flex items-center justify-between lg:justify-center gap-1 lg:gap-3 px-1 flex-nowrap w-full lg:w-auto">
                        <li class="flex-1 basis-1/4 lg:flex-none lg:basis-auto">
                            <a href="<?= base_url('') ?>"
                               class="block text-xs sm:text-sm md:text-base text-center font-semibold px-2 py-1.5 sm:px-3 sm:py-2 lg:px-2.5 lg:py-1.5 rounded-md transition-all hover:bg-gray-100/70 hover:text-primary-600 <?= $pageSlug==='beranda' ? 'text-primary-700 bg-primary-50 ring-1 ring-primary-200' : 'text-gray-800' ?>">Beranda</a>
                        </li>
                        <li class="flex-1 basis-1/4 lg:flex-none lg:basis-auto">
                            <a href="<?= base_url('tentang') ?>"
                               class="block text-xs sm:text-sm md:text-base text-center font-semibold px-2 py-1.5 sm:px-3 sm:py-2 lg:px-2.5 lg:py-1.5 rounded-md transition-all hover:bg-gray-100/70 hover:text-primary-600 <?= $pageSlug==='tentang' ? 'text-primary-700 bg-primary-50 ring-1 ring-primary-200' : 'text-gray-800' ?>">Tentang</a>
                        </li>
                        <li class="flex-1 basis-1/4 lg:flex-none lg:basis-auto">
                            <a href="<?= base_url('donasi') ?>"
                               class="block text-xs sm:text-sm md:text-base text-center font-semibold px-2 py-1.5 sm:px-3 sm:py-2 lg:px-2.5 lg:py-1.5 rounded-md transition-all hover:bg-gray-100/70 hover:text-primary-600 <?= $pageSlug==='donasi' ? 'text-primary-700 bg-primary-50 ring-1 ring-primary-200' : 'text-gray-800' ?>">Donasi</a>
                        </li>
                        <li class="flex-1 basis-1/4 lg:flex-none lg:basis-auto">
                            <a href="<?= base_url('dokumentasi') ?>"
                               class="block text-xs sm:text-sm md:text-base text-center font-semibold px-2 py-1.5 sm:px-3 sm:py-2 lg:px-2.5 lg:py-1.5 rounded-md transition-all hover:bg-gray-100/70 hover:text-primary-600 <?= $pageSlug==='dokumentasi' ? 'text-primary-700 bg-primary-50 ring-1 ring-primary-200' : 'text-gray-800' ?>">Dokumentasi</a>
                        </li>
                    </ul>
                </div>
            </div>

        </div>
    </nav>

    <script src="<?= asset_url('vendor/jquery.min.js') ?>"></script>
    <script defer src="<?= asset_url('vendor/sweetalert2.all.min.js') ?>"></script>
    <script defer src="<?= asset_url('vendor/swiper-bundle.min.js') ?>"></script>

    <?php if ($DEBUG_ENABLED): ?>
    <script defer src="<?= asset_url('js/public/debug.js') ?>"></script>
    <?php endif; ?>
    <script defer src="<?= asset_url('js/public/app.js') ?>"></script>
    <script defer src="<?= asset_url('js/public/header.js') ?>"></script>

    <?php // Donation-heavy components only where needed (donasi & beranda) ?>
    <?php if (in_array($pageSlug, ['donasi','beranda'])): ?>
      <script defer src="<?= asset_url('js/public/donation-component.js') ?>?v=20250828-2128"></script>
      <script defer src="<?= asset_url('js/public/donation-messages.js') ?>?v=20250819-2322"></script>
    <?php endif; ?>
    <!-- Toast & SSE global for all public pages -->
    <script defer src="<?= asset_url('js/public/donation-toast.js') ?>?v=20250930-2"></script>
    <script defer src="<?= asset_url('js/public/donation-sse.js') ?>?v=20250930-2"></script>
    <?php if ($pageSlug === 'beranda'): ?>
      <script defer src="<?= asset_url('js/public/pages/beranda.js') ?>?v=20250831-1200"></script>
    <?php endif; ?>

    <script type="module" src="<?= asset_url('js/public/main.js') ?>"></script>

    <?php
      // Build hero image mapping (option 2) to replace legacy hero-1.png references
      $heroMap = [];
      try {
        $heroDir = dirname(__DIR__, 2) . '/public_html/assets/uploads/hero-images';
        if (is_dir($heroDir)) {
          for ($i=1;$i<=3;$i++) {
            $pattern = $heroDir . '/hero_' . $i . '_*.*';
            $files = glob($pattern, GLOB_NOSORT);
            if ($files) {
              // Pick latest modified
              usort($files, function($a,$b){ return filemtime($b) <=> filemtime($a); });
              $chosen = basename($files[0]);
              $heroMap[(string)$i] = asset_url('uploads/hero-images/' . $chosen);
            }
          }
        }
      } catch (\Throwable $e) { /* ignore */ }
    ?>
    <?php if (!empty($heroMap)): ?>
    <script<?= csp_attr(); ?>>
      // Export hero image map for external script
      window.HERO_IMAGE_MAP = <?= json_encode($heroMap, JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE) ?>;
    </script>
    <script src="<?= asset_url('js/public/hero-image-mapper.js') ?>?v=20251013"<?= csp_attr(); ?>></script>
    <?php endif; ?>





    <meta name="csrf-token" content="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
    <?php
      // Set cookie non-HttpOnly agar frontend dapat mengirim ulang token jika sesi berganti tiba-tiba (SameSite=Strict, Secure pada HTTPS)
      if (!headers_sent()) {
        try {
          $token = csrf_token();
          $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
          $host = $_SERVER['HTTP_HOST'] ?? '';
          $apex = '';
          if ($host && preg_match('~([a-z0-9-]+\.[a-z]{2,})$~i', $host, $m)) { $apex = $m[1]; }
          $cookieDomain = $apex ? ('.' . $apex) : '';
          setcookie('XSRF-TOKEN', $token, [
            'expires' => 0,
            'path' => '/',
            'domain' => $cookieDomain,
            'secure' => $secure,
            'httponly' => false,
            'samesite' => 'Strict'
          ]);
        } catch (\Throwable $e) { /* noop */ }
      }
    ?>


    <?php if (strpos($_SERVER['REQUEST_URI'], '/donasi') !== false): ?>
    <?php endif; ?>
