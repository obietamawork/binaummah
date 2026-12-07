<!-- Program Donasi Form Page (Create/Edit) -->
<?php
  // Determine mode
  $mode = isset($mode) ? $mode : (isset($_GET['id']) ? 'edit' : 'create');
  $isEdit = $mode === 'edit' && !empty($program);
  $pageTitle = $isEdit ? 'Edit Program Donasi' : 'Tambah Program Donasi';

  // Primary image detection mirrored with detail view logic + fallbacks
  $primaryImageUrl = '';
  if ($isEdit) {
    $primaryCandidate = '';
    // Prefer explicit keys first
    foreach (['gambar','gambar_utama','primary_image','foto','image'] as $k) {
      if (!empty($program[$k])) { $primaryCandidate = $program[$k]; break; }
    }
    // If still empty, fallback: use first gallery image as temporary primary preview (read only)
    if (!$primaryCandidate && !empty($program['gallery']) && is_array($program['gallery'])) {
      $primaryCandidate = $program['gallery'][0];
    }
    if ($primaryCandidate) {
      if (preg_match('~^https?://~i', $primaryCandidate)) {
        $primaryImageUrl = $primaryCandidate;
      } elseif (strpos($primaryCandidate,'assets/uploads/') === 0) {
        $primaryImageUrl = base_url($primaryCandidate);
      } else {
        $primaryImageUrl = base_url('assets/uploads/program-donasi/'.$primaryCandidate);
      }
    }
  }
  $hasPrimary = (bool)$primaryImageUrl;
?>
<div class="min-h-screen bg-gray-50" data-module="program-donasi-form" data-mode="<?= $isEdit ? 'edit' : 'create' ?>">
  <div class="px-4 sm:px-6 lg:px-8 py-6">
    <div class="max-w-7xl mx-auto">
      <!-- Header -->
  <div class="mb-6 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div class="space-y-1">
          <h1 class="text-2xl font-bold tracking-tight text-gray-900 flex items-center gap-2">
            <i class="fas fa-hand-holding-heart text-blue-600"></i>
            <span><?= htmlspecialchars($pageTitle) ?></span>
          </h1>
          <p class="text-sm text-gray-600">Pastikan data valid. Gambar utama & galeri maksimal 500KB per file.</p>
        </div>
        <div class="flex gap-2">
          <a href="<?= base_url('set/program-donasi') ?>" class="inline-flex items-center gap-2 px-4 py-2 rounded-lg border border-gray-300 bg-white text-gray-700 hover:bg-gray-50 text-sm font-medium shadow-sm">
            <i class="fas fa-arrow-left"></i><span>Kembali</span>
          </a>
        </div>
      </div>

      <form id="programDonasiForm" class="space-y-6" enctype="multipart/form-data" data-program-id="<?= $isEdit ? (int)$program['id'] : '' ?>">
        <div class="space-y-6">
          <!-- Card: Informasi Dasar -->
          <div class="bg-white rounded-lg border border-gray-200 overflow-hidden">
            <div class="px-5 py-3 border-b bg-gray-100">
              <h2 class="text-sm font-semibold text-gray-700">Informasi Dasar</h2>
            </div>
            <div class="p-5 space-y-6">
              <div class="grid md:grid-cols-2 gap-6">
                <div>
                  <label class="flex items-center justify-between text-sm font-medium text-gray-700 mb-1">
                    <span>Judul Program <span class="text-red-500">*</span></span>
                    <span class="text-xs text-gray-400" id="judulCounter">0/150</span>
                  </label>
                  <input type="text" name="judul" id="judul" maxlength="150" required value="<?= $isEdit ? htmlspecialchars($program['judul'] ?? '') : '' ?>" class="w-full rounded-lg border-gray-300 focus:ring-blue-500 focus:border-blue-500 text-sm px-4 py-2.5" placeholder="Contoh: Bantu Renovasi Masjid">
                </div>
                <div>
                  <label class="block text-sm font-medium text-gray-700 mb-1">Kategori <span class="text-red-500">*</span></label>
                  <?php $selectedKategori = $isEdit ? ($program['kategori_id'] ?? $program['kategori'] ?? '') : ''; ?>
                  <select name="kategori" id="kategori" data-current="<?= htmlspecialchars($selectedKategori) ?>" required class="w-full rounded-lg border-gray-300 focus:ring-blue-500 focus:border-blue-500 text-sm px-4 py-2.5">
                    <option value="">Memuat...</option>
                  </select>
                </div>
              </div>
              <div>
                <label class="flex items-center justify-between text-sm font-medium text-gray-700 mb-1">
                  <span>Deskripsi <span class="text-red-500">*</span></span>
                  <span class="flex items-center gap-2">
                    <span class="text-[11px] text-gray-400">Maks 3000 karakter</span>
                    <span class="text-xs text-gray-500 font-mono" id="deskripsiCounter">0/3000</span>
                  </span>
                </label>
                <textarea name="deskripsi" id="deskripsi" rows="6" maxlength="3000" required class="w-full rounded-lg border-gray-300 focus:ring-blue-500 focus:border-blue-500 text-sm px-4 py-3 leading-relaxed resize-y" placeholder="Tuliskan narasi program secara jelas..."><?= $isEdit ? htmlspecialchars($program['deskripsi'] ?? '') : '' ?></textarea>
              </div>
            </div>
          </div>

          <!-- Card: Target & Waktu -->
          <div class="bg-white rounded-lg border border-gray-200 overflow-hidden">
            <div class="px-5 py-3 border-b bg-gray-100">
              <h2 class="text-sm font-semibold text-gray-700">Target & Waktu</h2>
            </div>
            <div class="p-5 grid md:grid-cols-3 gap-6">
              <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Target Donasi (Rp) <span class="text-red-500">*</span></label>
                <input type="text" name="target_donasi" id="target_donasi" required value="<?= $isEdit ? htmlspecialchars($program['target_donasi'] ?? $program['target_nominal'] ?? '') : '' ?>" placeholder="1.000.000" class="w-full rounded-lg border-gray-300 focus:ring-green-500 focus:border-green-500 text-sm px-4 py-2.5">
                <p class="text-xs text-gray-500 mt-1">Minimal 100.000</p>
              </div>
              <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Tanggal Berakhir</label>
                <input type="date" name="tanggal_berakhir" id="tanggal_berakhir" value="<?= $isEdit && !empty($program['tanggal_berakhir']) ? htmlspecialchars(substr($program['tanggal_berakhir'],0,10)) : '' ?>" class="w-full rounded-lg border-gray-300 focus:ring-green-500 focus:border-green-500 text-sm px-4 py-2.5">
                <p class="text-xs text-gray-500 mt-1">Kosongkan jika berkelanjutan</p>
              </div>
              <div class="flex items-start pt-1">
                <label class="flex items-start gap-3 cursor-pointer select-none">
                  <input type="checkbox" name="tampil_beranda" id="tampil_beranda" class="mt-1 h-5 w-5 text-green-600 border-gray-300 rounded focus:ring-green-500" <?= $isEdit && !empty($program['tampil_beranda']) ? 'checked' : '' ?>>
                  <span class="text-sm">
                    <span class="font-medium text-gray-700">Tampilkan di Beranda</span>
                    <span class="block text-xs text-gray-500 mt-1">Maksimal 3 program tampil</span>
                  </span>
                </label>
              </div>
            </div>
          </div>

          <!-- Card: Gambar Program -->
          <div class="bg-white rounded-lg border border-gray-200 overflow-hidden">
            <div class="px-5 py-3 border-b bg-gray-100">
              <h2 class="text-sm font-semibold text-gray-700">Media Program</h2>
            </div>
            <div class="p-5 space-y-8">
              <!-- Primary (Landscape full width) -->
              <div class="space-y-3">
                <div class="flex items-center justify-between">
                  <label class="text-sm font-medium text-gray-700">Gambar Utama <span class="text-red-500">*</span></label>
                  <p class="text-xs text-gray-500 flex items-center gap-3">
                    <span>Maks 500KB • JPG/PNG</span>
                    <span id="primaryImageSize" class="px-1.5 py-0.5 bg-gray-200 text-gray-700 rounded hidden"></span>
                  </p>
                </div>
                <div class="text-[11px] text-gray-500 leading-relaxed bg-gray-100 border border-dashed border-gray-300 rounded-md p-3">
                  Gunakan rasio landscape (16:9). Format diizinkan: JPG/PNG. Maks 500KB. Hindari teks berlebihan pada gambar.
                </div>
                <div id="primaryImageContainer" class="relative w-full aspect-video rounded-lg border-2 border-dashed border-gray-300 bg-gray-50 flex items-center justify-center overflow-hidden">
                  <img id="primaryImagePreview" src="<?= htmlspecialchars($primaryImageUrl) ?>" data-existing="<?= $hasPrimary ? '1':'0' ?>" class="absolute inset-0 w-full h-full object-cover <?= $hasPrimary ? '' : 'hidden' ?>" alt="Primary">
                  <div id="primaryImagePlaceholder" class="flex flex-col items-center text-xs text-gray-400 gap-1 <?= $hasPrimary ? 'hidden' : '' ?>">
                    <i class="fas fa-upload text-lg"></i>
                    <span>Belum ada gambar</span>
                  </div>
                  <div class="absolute inset-x-0 bottom-0 bg-black/50 backdrop-blur-sm flex flex-wrap items-center justify-center gap-2 py-2 px-3">
                    <button type="button" id="choosePrimaryBtn" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-[11px] font-medium rounded-md bg-blue-600 hover:bg-blue-700 text-white shadow focus:outline-none focus:ring-2 focus:ring-blue-400/50">
                      <i class="fas"></i>
                      <span>Pilih</span>
                    </button>
                    <button type="button" id="removePrimaryBtn" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-[11px] font-medium rounded-md bg-red-600 hover:bg-red-700 text-white shadow hidden focus:outline-none focus:ring-2 focus:ring-red-400/50">
                      <i class="fas"></i>
                      <span>Hapus</span>
                    </button>
                  </div>
                </div>
                <input type="file" id="primaryImageInput" accept="image/jpeg,image/png" class="hidden" />
              </div>
              <!-- Gallery -->
              <div class="space-y-3">
                <?php
                  $rawGallery = [];
                  if ($isEdit && !empty($program['gallery'])) {
                    if (is_string($program['gallery'])) {
                      $decoded = json_decode($program['gallery'], true);
                      if (is_array($decoded)) $rawGallery = $decoded; else $rawGallery = [];
                    } elseif (is_array($program['gallery'])) {
                      $rawGallery = $program['gallery'];
                    }
                  }
                  $hasExistingGallery = !empty($rawGallery);
                ?>
                <?php if($hasExistingGallery): ?>
                <div class="space-y-2" id="existingGalleryWrapper">
                  <div class="flex items-center justify-between">
                    <h3 class="text-sm font-medium text-gray-700">Galeri Saat Ini</h3>
                    <span class="text-xs text-gray-500">Klik hapus untuk menghapus dari program</span>
                  </div>
                  <div id="existingGalleryList" class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-3" data-existing-gallery>
                    <?php foreach($rawGallery as $g):
                      $orig = $g;
                      $gsrc = $g;
                      if (strpos($gsrc,'assets/uploads/')===0) { $gsrcFull = base_url($gsrc); } else { $gsrcFull = base_url('assets/uploads/program-donasi/gambar_program/'.basename($gsrc)); }
                    ?>
                      <div class="relative group border rounded-lg overflow-hidden bg-gray-50" data-existing-item data-name="<?= htmlspecialchars($orig) ?>">
                        <img src="<?= $gsrcFull ?>" class="w-full h-28 object-cover" alt="Existing Gallery">
                        <button type="button" data-existing-gallery-del data-name="<?= htmlspecialchars($orig) ?>" class="absolute top-1 right-1 bg-red-600/80 hover:bg-red-700 text-white rounded px-1.5 py-0.5 text-[10px] font-medium shadow">
                          Hapus
                        </button>
                      </div>
                    <?php endforeach; ?>
                  </div>
                  <p class="text-[11px] text-gray-500">Perubahan disimpan setelah klik Simpan. Gambar yang dihapus tidak langsung hilang dari server sampai proses update berhasil.</p>
                  <div class="border-t pt-3 mt-3"></div>
                </div>
                <?php endif; ?>
                <div class="flex items-center justify-between">
                  <label class="text-sm font-medium text-gray-700">Galeri Gambar</label>
                  <span id="galleryCount" class="text-xs text-gray-500">0/8</span>
                </div>
                <p id="galleryStatus" class="hidden text-[11px] text-gray-500"></p>
                <div id="galleryDropZone" class="border-2 border-dashed border-gray-300 rounded-lg p-4 bg-gray-50">
                  <div id="galleryGrid" class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-3"></div>
                  <div class="mt-4 flex justify-center">
                    <label class="cursor-pointer inline-flex items-center gap-2 px-4 py-2 bg-blue-500 hover:bg-blue-600 text-white text-sm font-medium rounded-lg shadow">
                      <i class="fas fa-images"></i><span>Tambah</span>
                      <input type="file" id="galleryInput" accept="image/jpeg,image/png" multiple class="hidden">
                    </label>
                  </div>
                  <p class="mt-2 text-xs text-gray-500">Maksimal 8 gambar galeri. Akan muncul tombol hapus di bawah setiap gambar.</p>
                </div>
                <div id="uploadFeedback" class="hidden text-sm"></div>
                <div id="overallProgress" class="hidden">
                  <div class="w-full bg-gray-200 rounded-full h-2 overflow-hidden">
                    <div class="progress-bar w-p-0" id="overallProgressBar"></div>
                  </div>
                  <p id="overallProgressText" class="mt-1 text-xs text-gray-600">0%</p>
                </div>
              </div>
            </div>
          </div>
          <!-- Actions -->
          <div class="flex items-center justify-end gap-3 pt-8 mt-8 border-t border-gray-200">
            <a href="<?= base_url('set/program-donasi') ?>" class="inline-flex items-center gap-2 px-5 py-3 text-sm font-medium rounded-lg border border-gray-300 bg-white text-gray-700 hover:bg-gray-50">
              <i class="fas fa-arrow-left"></i>
              <span>Batal</span>
            </a>
            <button type="submit" id="submitProgramBtn" class="relative inline-flex items-center gap-4 px-12 py-3 text-sm font-semibold rounded-lg border border-green-600 bg-white text-green-700 hover:bg-green-50 focus:ring-2 focus:ring-green-400 focus:outline-none disabled:opacity-60 disabled:cursor-not-allowed">
              <span class="flex items-center gap-2" data-btn-label>
                <span><?= $isEdit ? 'Simpan Perubahan' : 'Simpan Program' ?></span>
              </span>
              <span class="hidden items-center gap-2" data-btn-loading>
                <svg class="animate-spin h-4 w-4 text-green-700" viewBox="0 0 24 24">
                  <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                  <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                </svg>
                <span>Menyimpan...</span>
              </span>
            </button>
          </div>
        </div>
      </form>
    </div>
  </div>
</div>

<?php if($isEdit && !empty($program['gallery']) && is_array($program['gallery'])): ?>
<script <?= function_exists('csp_attr') ? csp_attr() : '' ?>>window.existingProgramGallery = <?= json_encode(array_values($program['gallery'])) ?>;</script>
<?php endif; ?>
<script type="module" src="<?= asset_url('js/private/pages/program-donasi-form.js') ?>"<?= function_exists('csp_attr') ? ' ' . trim(csp_attr()) : '' ?>></script>