<?php
// Halaman Detail Program Donasi by Slug

// Start output buffering to prevent premature header output (session cookies, CSP, etc.)
ob_start();

// Pastikan BASE_URL menunjuk ke root situs (bukan /program)
if (!defined('BASE_URL')) {
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $dir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
    if (substr($dir, -8) === '/program') { // hapus segmen /program agar BASE_URL = root app
        $dir = substr($dir, 0, -8);
    }
    define('BASE_URL', $scheme . '://' . $host . ($dir ? $dir : '') . '/');
}

// Muat helper yang dibutuhkan header/footer agar tidak fatal error
require_once __DIR__ . '/../../application/helpers/UrlHelper.php';          // base_url(), asset_url()
require_once __DIR__ . '/../../application/helpers/CSPHelper.php';         // csp_attr()
require_once __DIR__ . '/../../application/helpers/SessionHelper.php';     // csrf_token()
require_once __DIR__ . '/../../application/helpers/SecureAssetHelper.php'; // keamanan asset jika dipakai

// Start session early so CSRF token is persisted and session cookie is sent
ensure_session_started();

// Ambil slug dari query (hasil rewrite /program/{slug} -> index.php?slug=...)
$slug = isset($_GET['slug']) ? preg_replace('~[^a-z0-9-]+~i', '', $_GET['slug']) : '';

// Set judul awal (akan diperbarui via JS setelah data dimuat)
$pageTitle = 'Program Donasi - BINA UMMAH';

// Opsi: kirimkan placeholder logos ke header/footer bila diperlukan
$companyLogos = $companyLogos ?? [];

// Sertakan header publik (Tailwind, assetUrl, BASE_URL, dsb.)
require_once __DIR__ . '/../../application/views/public/header.php';
?>

<main class="min-h-screen">
  <section class="bg-white">
    <div class="container mx-auto px-4 py-8 md:py-10">
      <div id="program-detail-root" class="grid grid-cols-1 gap-8">

        <div class="lg:col-span-2">
          <div class="bg-white rounded-xl border border-gray-200 overflow-hidden shadow">
            <div class="w-full aspect-video bg-gray-100 flex items-center justify-center">
              <img id="program-image"
                   src=""
                   alt="Gambar Program"
                   class="w-full h-auto object-cover hidden">
              <div id="image-skeleton" class="animate-pulse w-full h-full bg-gray-200"></div>
            </div>
            <div class="p-5 md:p-6">
              <h1 id="program-title" class="text-2xl md:text-3xl font-bold text-gray-900 mb-4">Memuat judul…</h1>
              <div class="space-y-4">
                <div>
                  <div class="flex items-center justify-between text-sm mb-1">
                    <span class="text-gray-600">Terkumpul</span>
                    <span id="progress-text" class="font-semibold text-gray-800">Rp0 / Rp0</span>
                  </div>
                  <div class="flex justify-center mb-2">
                    <span id="donor-count" class="items-center px-3 py-1.5 rounded-full text-sm font-semibold bg-green-50 text-green-700 border border-green-200" style="display:none">0 Donatur</span>
                  </div>
                  <div class="w-full bg-gray-200 rounded-full h-3 overflow-hidden">
                    <div id="progress-bar" class="progress-bar bg-green-600 h-3 rounded-full"></div>
                  </div>
                </div>

                <div>
                  <div class="mt-6 mb-3 flex items-center justify-center gap-3">
                    <button id="donate-btn" class="inline-flex items-center px-6 py-3 bg-green-600 hover:bg-green-700 text-white rounded-xl shadow-lg focus:outline-none focus:ring-2 focus:ring-green-500 focus:ring-offset-2">
                      <i class="fas fa-heart mr-2"></i> Donasi Sekarang
                    </button>
                  </div>
                  <div class="mb-6 flex justify-center">
                    <div id="deadline" class="hidden">
                      <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full text-xs font-medium bg-gray-100 text-gray-700 border border-gray-200">
                        <i class="far fa-calendar"></i>
                        Berakhir: <span id="deadline-date">-</span>
                      </span>
                    </div>
                  </div>

                  <div id="program-tabs" class="mt-8">
                    <div id="prog-tabs" class="flex justify-center gap-2 overflow-x-auto bg-gray-50 rounded-xl p-1 border border-gray-200">
                    </div>
                    <div id="prog-tabpanels" class="mt-4">
                      <div id="tab-desc" class="prog-panel hidden">
                        <div id="image-thumbs" class="mb-4 hidden">
                          <div class="thumbs-wrapper flex flex-wrap items-center justify-center gap-2">
                            <!-- Thumbnails injected by JS -->
                          </div>
                        </div>
                        <div id="program-description" class="prose max-w-none text-gray-800"></div>
                      </div>
                    </div>
                  </div>
                </div>


              </div>
            </div>
          </div>
        </div>

      </div>
    </div>
  </section>
</main>

<style<?= csp_attr(); ?>>
  /* Responsive gallery tweaks */
  #image-thumbs .thumbs-wrapper{row-gap:.75rem}
  #image-thumbs .thumb-cell{flex:0 0 22%;max-width:22%;display:flex;justify-content:center}
  #image-thumbs .thumb-cell button{width:100%;transition:transform .18s, box-shadow .18s;}
  #image-thumbs .thumb-cell button:hover{transform:scale(1.035);}
  /* Medium screens: 3 per row */
  @media (max-width:860px){
    #image-thumbs .thumb-cell{flex:0 0 30%;max-width:30%;}
  }
  /* Small screens: 2 per row */
  @media (max-width:640px){
    #image-thumbs .thumb-cell{flex:0 0 48%;max-width:48%;}
  }
  /* Very small: full width */
  @media (max-width:430px){
    #image-thumbs .thumb-cell{flex:0 0 100%;max-width:100%;}
  }
  #image-thumbs .thumb-cell button.aspect-square{aspect-ratio:4/3;}
  @supports not (aspect-ratio: 4/3){
    #image-thumbs .thumb-cell button.aspect-square{position:relative;padding-top:75%;}
    #image-thumbs .thumb-cell button.aspect-square > div{position:absolute;inset:0;}
  }
  /* Enlarged main image on small devices */
  @media (max-width:560px){
    #program-image{object-fit:cover;}
  }
  .lightbox-overlay{position:fixed;inset:0;background:rgba(0,0,0,.85);display:flex;align-items:center;justify-content:center;z-index:1000;padding:18px;}
  .lightbox-overlay.hidden{display:none;}
  .lightbox-overlay img{max-width:100%;max-height:100%;border-radius:16px;box-shadow:0 10px 40px rgba(0,0,0,.5);}
  .lightbox-close{position:absolute;top:14px;right:14px;background:#fff;color:#111827;border:none;border-radius:999px;width:42px;height:42px;font-size:20px;font-weight:600;cursor:pointer;box-shadow:0 2px 6px rgba(0,0,0,.3);}
</style>

<div id="lightbox" class="lightbox-overlay hidden" aria-hidden="true" role="dialog">
  <button class="lightbox-close" aria-label="Tutup">×</button>
  <img id="lightbox-img" src="" alt="Pratinjau Gambar Program" loading="lazy"/>
</div>

<!-- Pakai modal donasi yang sama dengan halaman donasi publik (ES Module) -->
<script<?= function_exists('csp_attr') ? csp_attr() : '' ?> src="<?= asset_url('js/public/qris-dinamis.js') ?>?v=1" defer></script>
<script<?= function_exists('csp_attr') ? csp_attr() : '' ?> type="module" src="<?= asset_url('js/public/pages/donasi.js') ?>?v=20250828-1745" defer></script>
<script<?= function_exists('csp_attr') ? csp_attr() : '' ?> src="<?= asset_url('js/public/donation-messages.js') ?>?v=20250819-2322" defer></script>

<!-- SSE manager for real-time program updates -->
<script<?= function_exists('csp_attr') ? ' ' . trim(csp_attr()) : '' ?> src="<?= asset_url('js/public/donation-sse.js') ?>?v=20250901-0235" defer></script>

<!-- Program slug logic -->
<script src="<?= asset_url('js/public/slug/program-slug.js') ?>"<?= function_exists('csp_attr') ? ' ' . trim(csp_attr()) : '' ?> defer></script>

<?php
// Siapkan $pengaturan dan $logos agar footer dapat menampilkan logo dengan benar
if (!isset($pengaturan) || !is_array($pengaturan)) {
    $pengaturan = [];
}
if (!isset($logos) || !is_array($logos) || count($logos) === 0) {
    // Coba ambil dari database (row tunggal pengaturan_website)
    try {
        require_once __DIR__ . '/../../application/config/Database.php';
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare("SELECT logo_utama, logo_partner FROM pengaturan_website WHERE id = 1 LIMIT 1");
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
        $logoUtama = isset($row['logo_utama']) ? $row['logo_utama'] : '';
        $logoMitra = isset($row['logo_partner']) ? $row['logo_partner'] : '';
        $mk = function($v){
            if (!is_string($v) || trim($v) === '') return '';
            $v = trim(str_replace('\\\\','/', $v));
            if (preg_match('~^https?://~i', $v)) return $v;
            $basename = basename($v);
            return asset_url('uploads/logo/' . $basename);
        };
        $logos = [
            ['url' => $mk($logoUtama), 'name' => 'Logo Utama'],
            ['url' => $mk($logoMitra), 'name' => 'Logo Mitra']
        ];
    } catch (Exception $e) {
        // Biarkan footer pakai fallback default
        $logos = $logos ?? [];
    }
}

// Sertakan footer publik
require_once __DIR__ . '/../../application/views/public/footer.php';

// Flush output buffer
ob_end_flush();