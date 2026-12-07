<?php
/** Admin Detail Dokumentasi Page */
// Expect $docId (int)
if (session_status() !== PHP_SESSION_ACTIVE) { session_start(); }
if (empty($_SESSION['csrf_token'])) { $_SESSION['csrf_token'] = bin2hex(random_bytes(16)); }
?>
<meta name="csrf-token" content="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
<div class="min-h-screen bg-gray-50">
  <div class="px-4 sm:px-6 lg:px-8 py-6">
    <div class="max-w-5xl mx-auto space-y-6" id="dokDetailRoot" data-id="<?php echo (int)$docId; ?>">
      <div class="flex items-center justify-between">
        <div>
          <h1 id="detailTitle" class="text-3xl font-bold text-gray-900 mb-1">Memuat…</h1>
          <p id="detailMeta" class="text-gray-600 text-sm">&nbsp;</p>
        </div>
        <div class="flex gap-3">
          <a href="<?= base_url('set/dokumentasi') ?>" class="px-4 py-2 bg-gray-200 hover:bg-gray-300 text-gray-700 rounded-lg text-sm font-medium"><i class="fas fa-arrow-left mr-2"></i>Kembali</a>
          <a id="editLink" href="#" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-sm font-medium hidden"><i class="fas fa-edit mr-2"></i>Edit</a>
        </div>
      </div>

  <div class="grid grid-cols-1 xl:grid-cols-12 gap-6">
    <div class="xl:col-span-7 space-y-4">
      <div class="bg-white rounded-lg shadow-sm border border-gray-200 overflow-hidden p-4">
        <div id="mediaContainer" class="w-full space-y-6">
          <!-- enlarged gallery -->
          <div id="mediaGallery" class="hidden"></div>
          <div id="youtubeEmbeds" class="space-y-6 max-w-4xl"></div>
        </div>
      </div>
    </div>
    <div class="xl:col-span-5 space-y-6">
      <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6 max-w-xl">
            <dl class="divide-y divide-gray-100 text-sm">
              <div class="py-3 flex justify-between"><dt class="text-gray-600">Lokasi</dt><dd id="detailLocation" class="font-medium text-gray-900">-</dd></div>
              <div class="py-3 flex justify-between"><dt class="text-gray-600">Tanggal</dt><dd id="detailDate" class="font-medium text-gray-900">-</dd></div>
              <div class="py-3 flex justify-between"><dt class="text-gray-600">Kategori</dt><dd id="detailCategory" class="font-medium text-gray-900">-</dd></div>
              <div class="py-3 flex justify-between"><dt class="text-gray-600">Status</dt><dd id="detailStatus" class="font-medium text-gray-900">-</dd></div>
              <div class="py-3 flex justify-between"><dt class="text-gray-600">Penerima</dt><dd id="detailBeneficiaries" class="font-medium text-gray-900">-</dd></div>
              <div class="py-3 flex justify-between"><dt class="text-gray-600">Dana</dt><dd id="detailDonation" class="font-medium text-gray-900">-</dd></div>
            </dl>
          </div>
      <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6 max-w-xl">
            <h2 class="text-lg font-semibold text-gray-900 mb-3">Deskripsi</h2>
            <div id="detailDescription" class="prose max-w-none text-sm leading-relaxed text-gray-800">Memuat deskripsi…</div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<script type="module" src="<?= asset_url('js/private/pages/dokumentasi-detail.js') ?>"<?= function_exists('csp_attr') ? ' ' . trim(csp_attr()) : '' ?>></script>
<?php if (function_exists('csp_nonce')): ?><script<?= csp_attr(); ?>>window.__DOK_DETAIL_ID__ = <?php echo (int)$docId; ?>;</script><?php else: ?><script>window.__DOK_DETAIL_ID__ = <?php echo (int)$docId; ?>;</script><?php endif; ?>
