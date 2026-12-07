<?php
/** Admin Dokumentasi Form Page (Create/Edit) */
// $docMode: 'create' | 'edit'
// $docId: int|null
if (session_status() !== PHP_SESSION_ACTIVE) { session_start(); }
if (empty($_SESSION['csrf_token'])) { $_SESSION['csrf_token'] = bin2hex(random_bytes(16)); }
?>
<meta name="csrf-token" content="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
<div class="min-h-screen bg-gray-50">
  <div class="px-4 sm:px-6 lg:px-8 py-6">
    <div class="max-w-5xl mx-auto space-y-6">
      <div class="flex items-center justify-between">
        <div>
          <h1 class="text-3xl font-bold text-gray-900 mb-1"><?php echo $docMode === 'edit' ? 'Edit Dokumentasi' : 'Tambah Dokumentasi'; ?></h1>
          <p class="text-gray-600 text-sm"><?php echo $docMode === 'edit' ? 'Perbarui data dokumentasi.' : 'Buat dokumentasi baru.'; ?></p>
        </div>
        <div class="flex gap-3">
          <a href="<?= base_url('set/dokumentasi') ?>" class="px-4 py-2 bg-gray-200 hover:bg-gray-300 text-gray-700 rounded-lg text-sm font-medium"><i class="fas fa-arrow-left mr-2"></i>Kembali</a>
          <button id="saveDocBtn" class="px-4 py-2 bg-green-600 hover:bg-green-700 text-white rounded-lg text-sm font-medium"><i class="fas fa-save mr-2"></i>Simpan</button>
        </div>
      </div>

      <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
        <form id="dokumentasiForm" class="space-y-6" onsubmit="return false;" data-mode="<?= htmlspecialchars($docMode) ?>" data-id="<?= $docId ? (int)$docId : '' ?>">
          <div class="grid grid-cols-1 xl:grid-cols-12 gap-6">
            <div class="xl:col-span-7 space-y-6">
              <!-- LEFT MAIN FORM FIELDS (2-column compact layout) -->
              <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="md:col-span-2">
                  <label class="block text-sm font-medium text-gray-700 mb-1">Judul <span class="text-red-500">*</span></label>
                  <input type="text" id="docTitle" maxlength="150" class="w-full border-gray-300 rounded-lg focus:ring-green-500 focus:border-green-500" placeholder="Judul dokumentasi">
                </div>
                <div>
                  <label class="block text-sm font-medium text-gray-700 mb-1">Kategori <span class="text-red-500">*</span></label>
                  <select id="docCategory" class="w-full border-gray-300 rounded-lg focus:ring-green-500 focus:border-green-500"><option value="">Pilih Kategori</option></select>
                </div>
                <div>
                  <label class="block text-sm font-medium text-gray-700 mb-1">Program Donasi (Opsional)</label>
                  <select id="docProgramDonasi" class="w-full border-gray-300 rounded-lg focus:ring-green-500 focus:border-green-500"><option value="">Tanpa Program</option></select>
                </div>
                <div>
                  <label class="block text-sm font-medium text-gray-700 mb-1">Lokasi <span class="text-red-500">*</span></label>
                  <input type="text" id="docLocation" class="w-full border-gray-300 rounded-lg focus:ring-green-500 focus:border-green-500" placeholder="Lokasi kegiatan">
                </div>
                <div>
                  <label class="block text-sm font-medium text-gray-700 mb-1">Tanggal Kegiatan <span class="text-red-500">*</span></label>
                  <input type="date" id="docDate" class="w-full border-gray-300 rounded-lg focus:ring-green-500 focus:border-green-500">
                </div>
                <div>
                  <label class="block text-sm font-medium text-gray-700 mb-1">Penerima Manfaat</label>
                  <input type="number" id="docBeneficiaries" class="w-full border-gray-300 rounded-lg focus:ring-green-500 focus:border-green-500" placeholder="0">
                </div>
                <div>
                  <label class="block text-sm font-medium text-gray-700 mb-1">Dana Disalurkan (Rp)</label>
                  <input type="text" id="docDonation" class="w-full border-gray-300 rounded-lg focus:ring-green-500 focus:border-green-500" placeholder="0">
                </div>
              </div>
            </div>
            <div class="xl:col-span-5 space-y-6">
              <!-- RIGHT MEDIA & STATUS COLUMN -->
              <div class="bg-white rounded-lg border border-gray-200 p-4 space-y-4">
                <!-- Deskripsi dipindah ke kolom kanan -->
                <div>
                  <label class="block text-sm font-medium text-gray-700 mb-1">Deskripsi</label>
                  <textarea id="docDescription" rows="10" class="w-full border-gray-300 rounded-lg focus:ring-green-500 focus:border-green-500" placeholder="Isi deskripsi kegiatan"></textarea>
                  <p class="text-xs text-gray-500 mt-1">Maks 5000 karakter.</p>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                  <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Status Publikasi</label>
                    <select id="docStatus" class="w-full border-gray-300 rounded-lg focus:ring-green-500 focus:border-green-500">
                      <option value="draft">Draft</option>
                      <option value="aktif">Aktif</option>
                      <option value="nonaktif">Nonaktif</option>
                    </select>
                  </div>
                  <div class="flex items-end pt-1">
                    <label class="inline-flex items-center space-x-2">
                      <input type="checkbox" id="docShowOnHome" class="h-4 w-4 text-green-600 border-gray-300 rounded">
                      <span class="text-sm text-gray-700">Tampil di Beranda</span>
                    </label>
                  </div>
                </div>
                <!-- IMAGE AREA -->
                <div class="pt-2 border-t border-gray-100">
                  <label class="block text-sm font-medium text-gray-700 mb-2">Gambar (maks 500KB / file)</label>
                  <p class="text-xs text-gray-500 mb-2">Total media (gambar + YouTube) maks 8. <span class="font-medium text-green-600" data-media-info></span></p>
                  <div id="existingImages" class="mb-4 hidden">
                    <div class="flex items-center justify-between mb-2">
                      <p class="text-xs font-semibold text-gray-600">Gambar Saat Ini</p>
                      <button type="button" id="btnClearExistingImages" class="hidden text-[11px] px-2 py-1 bg-red-50 hover:bg-red-100 text-red-600 rounded border border-red-200 transition">Hapus Semua</button>
                    </div>
                    <div id="existingImagesGrid" class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-4 pb-6 relative"></div>
                  </div>
                  <div id="imageDrop" class="border-2 border-dashed border-gray-300 rounded-lg p-4 flex flex-col items-center justify-center text-gray-500 cursor-pointer hover:border-green-500 hover:text-green-600 transition">
                    <i class="fas fa-cloud-upload-alt text-3xl mb-2"></i>
                    <span class="text-sm">Klik atau tarik & lepas gambar</span>
                    <input type="file" id="imageInput" accept="image/*" multiple class="hidden">
                  </div>
                  <!-- Upload Progress -->
                  <div id="uploadProgressWrap" class="mt-3 hidden">
                    <div class="flex items-center justify-between mb-1 text-xs text-gray-600">
                      <span>Uploading...</span>
                      <span id="uploadProgressPercent" class="font-semibold">0%</span>
                    </div>
                    <div class="w-full h-2 bg-gray-200 rounded overflow-hidden">
                      <div id="uploadProgressBar" class="h-full bg-green-600 transition-all duration-200" style="width:0%"></div>
                    </div>
                  </div>
                  <div class="mt-4">
                    <div class="flex items-center justify-between mb-2">
                      <p class="text-sm font-medium text-gray-700">Gambar yang Dipilih</p>
                      <div class="flex items-center gap-2">
                        <span class="text-xs text-gray-500" data-media-info></span>
                        <button type="button" id="btnClearPendingImages" class="hidden text-[11px] px-2 py-1 bg-gray-100 hover:bg-gray-200 text-gray-700 rounded border border-gray-300 transition">Hapus Semua</button>
                      </div>
                    </div>
                    <div id="imagePreview" class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-4 pb-6 relative"></div>
                  </div>
                </div>
                <!-- YOUTUBE PREVIEW FRAMES (just preview if user fills URL) -->
                <div id="youtubePreviewSide" class="space-y-3">
                  <p class="text-sm font-medium text-gray-700 flex items-center gap-2"><i class="fab fa-youtube text-red-600"></i>Pratinjau YouTube</p>
                  <div id="youtubePreviewFrames" class="grid grid-cols-2 sm:grid-cols-3 xl:grid-cols-4 gap-3"></div>
                </div>
              </div>
              <!-- URL INPUT SECTION (kept below image section as requested) -->
              <div class="bg-white rounded-lg border border-gray-200 p-4">
                <div class="flex items-center justify-between mb-1">
                  <label class="block text-sm font-medium text-gray-700">YouTube URL (Maks 4)</label>
                  <button type="button" id="addYoutubeBtn" class="text-xs px-2 py-1 bg-blue-600 hover:bg-blue-700 text-white rounded"><i class="fas fa-plus mr-1"></i>Tambah</button>
                </div>
                <p class="text-xs text-gray-500 mb-2">Masukkan hingga 4 tautan YouTube. Setiap 1 YouTube mengurangi kuota gambar. <span class="font-medium text-green-600" data-media-info></span></p>
                <div id="youtubeList" class="space-y-2"></div>
                <template id="ytRowTpl">
                  <div class="yt-row flex items-start gap-2 border border-gray-200 rounded-lg p-2 bg-gray-50">
                    <input type="url" class="yt-input flex-1 border-gray-300 rounded-lg focus:ring-green-500 focus:border-green-500 text-sm" placeholder="https://www.youtube.com/watch?v=...">
                    <button type="button" class="yt-remove text-red-500 hover:text-red-600" title="Hapus"><i class="fas fa-times"></i></button>
                  </div>
                </template>
              </div>
            </div>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>
<script type="module" src="<?= asset_url('js/private/pages/dokumentasi-form.js') ?>"<?= function_exists('csp_attr') ? ' ' . trim(csp_attr()) : '' ?>></script>
