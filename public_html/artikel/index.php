<?php
// Halaman Detail Dokumentasi by Slug (route: /artikel/{slug})

// Start output buffering to prevent premature header output (session cookies, CSP, etc.)
ob_start();

// Pastikan BASE_URL menunjuk ke root situs (bukan /artikel)
if (!defined('BASE_URL')) {
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $dir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
    if (substr($dir, -8) === '/artikel') { // hapus segmen /artikel agar BASE_URL = root app
        $dir = substr($dir, 0, -8);
    }
    define('BASE_URL', $scheme . '://' . $host . ($dir ? $dir : '') . '/');
}

// Muat helper yang dibutuhkan header/footer
require_once __DIR__ . '/../../application/helpers/UrlHelper.php';          // base_url(), asset_url()
require_once __DIR__ . '/../../application/helpers/CSPHelper.php';         // csp_attr()
require_once __DIR__ . '/../../application/helpers/SessionHelper.php';     // csrf_token()
require_once __DIR__ . '/../../application/helpers/SecureAssetHelper.php'; // jika dipakai

// Start session early so CSRF token is persisted and session cookie is sent
ensure_session_started();

// Ambil slug dari query (rewrite /artikel/{slug} -> index.php?slug=...)
$slug = isset($_GET['slug']) ? preg_replace('~[^a-z0-9-]+~i', '', $_GET['slug']) : '';
// Fallback: dukung akses menggunakan id langsung (index.php?id=123)
$docId = isset($_GET['id']) ? preg_replace('~[^0-9]+~', '', $_GET['id']) : '';

// Judul awal (akan diperbarui via JS)
$pageTitle = 'Dokumentasi - BINA UMMAH';

// Header publik
require_once __DIR__ . '/../../application/views/public/header.php';
?>

<?php if (!empty($slug) || !empty($docId)): ?>

<main class="min-h-screen">
  <section class="bg-white">
    <div class="container mx-auto px-4 py-8 md:py-10">
      <div id="doc-detail-root" class="grid grid-cols-1 lg:grid-cols-12 gap-8">

        <div class="lg:col-span-7">
          <div class="bg-white rounded-xl border border-gray-200 overflow-hidden shadow">
            <div id="media-wrapper" class="w-full">
              <div id="media-skeleton" class="w-full aspect-video bg-gray-200 animate-pulse"></div>
              <div id="media-gallery" class="hidden">
              </div>
            </div>
          </div>
        </div>

        <div class="lg:col-span-5">
          <div class="bg-white rounded-xl border border-gray-200 overflow-hidden shadow p-5 md:p-6">
            <h1 id="doc-title" class="text-2xl md:text-3xl font-bold text-gray-900 mb-3">Memuat judul…</h1>
            <div class="flex flex-wrap items-center gap-3 text-sm text-gray-600 mb-4">
              <span id="doc-date" class="hidden"></span>
              <span id="doc-location" class="hidden"></span>
              <span id="doc-beneficiaries" class="hidden"></span>
              <span id="doc-amount" class="hidden"></span>
            </div>
            <article id="doc-description" class="prose max-w-none prose-p:leading-relaxed prose-headings:mt-6 prose-headings:mb-3 text-gray-800">
              <p>Memuat deskripsi…</p>
            </article>
            <div class="mt-6">
              <a id="back-link" href="<?= base_url('dokumentasi') ?>" class="inline-flex items-center gap-2 text-green-700 hover:text-green-800 font-medium">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                </svg>
                Kembali ke halaman dokumentasi
              </a>
            </div>
          </div>
        </div>

      </div>
    </div>
  </section>
</main>

<script src="<?= asset_url('js/public/slug/artikel-slug.js') ?>"<?= function_exists('csp_attr') ? ' ' . trim(csp_attr()) : '' ?> defer></script>

<?php else: // LISTING PAGE ?>

<script<?= function_exists('csp_attr') ? csp_attr() : '' ?>>try { document.body.dataset.page = 'dokumentasi'; } catch(_) {}</script>

<main class="min-h-screen">
  <section class="bg-white border-b border-gray-100">
    <div class="container mx-auto px-4 py-8 md:py-12">
      <h1 class="text-2xl md:text-3xl font-bold text-gray-900">Dokumentasi Kegiatan</h1>
      <p class="text-gray-600 mt-2">Kumpulan kegiatan dan penyaluran donasi.</p>
    </div>
  </section>

  <section class="bg-white">
    <div class="container mx-auto px-4 py-4">
      <div id="gallery-filters"></div>
    </div>
  </section>

  <section class="bg-white">
    <div class="container mx-auto px-4 pb-10">
      <div id="gallery-grid" class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-6"></div>
      <div class="mt-8 flex justify-center">
        <button id="docs-load-more" class="hidden bg-green-600 text-white px-6 py-2 rounded-lg font-semibold hover:bg-green-700 transition-colors duration-300">
          Muat Lebih Banyak
          <span class="loading-icon hidden ml-2">…</span>
        </button>
      </div>
    </div>
  </section>
</main>

<script src="<?= asset_url('js/public/pages/dokumentasi.js') ?>?v=20250901-1100"<?= function_exists('csp_attr') ? ' ' . trim(csp_attr()) : '' ?>></script>

<?php endif; ?>

<?php
// Siapkan $pengaturan dan $logos agar footer dapat menampilkan logo
if (!isset($pengaturan) || !is_array($pengaturan)) { $pengaturan = []; }
if (!isset($logos) || !is_array($logos) || count($logos) === 0) {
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
        $logos = $logos ?? [];
    }
}

// Footer publik
require_once __DIR__ . '/../../application/views/public/footer.php';

// Flush output buffer
ob_end_flush();