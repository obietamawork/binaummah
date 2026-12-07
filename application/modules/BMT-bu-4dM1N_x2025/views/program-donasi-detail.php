<?php
  // Assumptions: controller sets $program array with detail including images & stats
  if (!isset($program) || empty($program)) { echo '<div class="p-6 text-center text-sm text-red-600">Program tidak ditemukan.</div>'; return; }
?>
<div class="min-h-screen bg-gray-50" data-module="program-donasi-detail">
  <div class="px-4 sm:px-6 lg:px-8 py-6">
    <div class="max-w-5xl mx-auto space-y-6">
      <div class="flex items-center justify-between">
        <div>
          <h1 class="text-2xl font-bold text-gray-900 mb-1">Detail Program Donasi</h1>
          <p class="text-gray-600 text-sm">Informasi lengkap program yang dipilih.</p>
        </div>
        <div class="flex items-center space-x-2">
          <a href="<?= base_url('set/program-donasi') ?>" class="px-4 py-2 rounded-lg border border-gray-300 bg-white text-gray-700 hover:bg-gray-50 text-sm font-medium"><i class="fas fa-arrow-left mr-2"></i>Kembali</a>
          <a href="<?= base_url('set/program-donasi/edit/'.$program['id']) ?>" class="px-4 py-2 rounded-lg bg-yellow-500 hover:bg-yellow-600 text-white text-sm font-medium"><i class="fas fa-edit mr-2"></i>Edit</a>
        </div>
      </div>

      <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
        <div class="p-6 grid grid-cols-1 lg:grid-cols-3 gap-6">
          <div class="lg:col-span-2 space-y-6">
            <div>
              <h2 class="text-xl font-semibold text-gray-900 mb-2"><?= htmlspecialchars($program['judul']) ?></h2>
              <div class="flex flex-wrap items-center gap-2 text-sm">
                <?php if(!empty($program['nama_kategori'])): ?><span class="px-2 py-1 bg-blue-100 text-blue-700 rounded-full"><?= htmlspecialchars($program['nama_kategori']) ?></span><?php endif; ?>
                <?php if(!empty($program['tampil_beranda'])): ?><span class="px-2 py-1 bg-green-100 text-green-700 rounded-full">Beranda</span><?php endif; ?>
                <span class="px-2 py-1 bg-gray-100 text-gray-600 rounded-full">Status: <?= htmlspecialchars($program['status_program'] ?? $program['status'] ?? 'aktif') ?></span>
              </div>
            </div>
            <div>
              <h3 class="text-sm font-semibold text-gray-700 mb-2">Deskripsi</h3>
              <article class="prose max-w-none prose-p:leading-relaxed prose-headings:mt-5 prose-headings:mb-2 text-gray-800 text-sm break-words">
                <?= nl2br(htmlspecialchars(preg_replace("/(\r\n|\r|\n){3,}/","\n\n", trim($program['deskripsi'])))) ?>
              </article>
            </div>
            <?php if(!empty($program['gambar'])): ?>
            <div>
              <h3 class="text-sm font-semibold text-gray-700 mb-2">Gambar Utama</h3>
              <?php $pimg = $program['gambar']; if(strpos($pimg,'assets/uploads/')===0){ $pimg = base_url($pimg);} else { $pimg = base_url('assets/uploads/program-donasi/'.$pimg);} ?>
              <img src="<?= $pimg ?>" alt="Primary" class="w-full max-h-96 object-cover rounded-lg border" />
            </div>
            <?php endif; ?>
            <?php if(!empty($program['gallery']) && is_array($program['gallery'])): ?>
            <div>
              <h3 class="text-sm font-semibold text-gray-700 mb-3">Galeri</h3>
              <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-3">
                <?php foreach($program['gallery'] as $g):
                    $gsrc = $g;
                    if (strpos($gsrc,'assets/uploads/')===0) { $gsrc = base_url($gsrc); }
                    else { $gsrc = base_url('assets/uploads/program-donasi/gambar_program/'.basename($gsrc)); }
                ?>
                  <div class="relative group border rounded-lg overflow-hidden bg-gray-50">
                    <img src="<?= $gsrc ?>" class="w-full h-32 object-cover" alt="Gallery">
                  </div>
                <?php endforeach; ?>
              </div>
            </div>
            <?php endif; ?>
          </div>
          <div class="space-y-6">
            <div class="bg-gray-50 rounded-lg border p-4">
              <h3 class="text-sm font-semibold text-gray-700 mb-3 flex items-center"><i class="fas fa-chart-line mr-2"></i>Progress Donasi</h3>
              <?php
                $target = (int)($program['target_donasi'] ?? $program['target_nominal'] ?? 0);
                $terkumpul = (int)($program['donasi_terkumpul'] ?? $program['total_terkumpul'] ?? 0);
                $persen = $target > 0 ? min(100, round(($terkumpul / $target) * 100)) : 0;
              ?>
              <div class="mb-2 text-sm text-gray-600">Rp <?= number_format($terkumpul,0,',','.') ?> / Rp <?= number_format($target,0,',','.') ?></div>
              <div class="w-full h-2 bg-gray-200 rounded-full overflow-hidden mb-2">
                <?php $barClass = 'w-p-'. $persen; ?>
                <div class="progress-bar bg-green-500 <?= $barClass ?> h-2"></div>
              </div>
              <p class="text-xs text-gray-500 font-medium">Progress: <?= $persen ?>%</p>
            </div>
            <div class="bg-gray-50 rounded-lg border p-4">
              <h3 class="text-sm font-semibold text-gray-700 mb-3 flex items-center"><i class="fas fa-clock mr-2"></i>Informasi Waktu</h3>
              <ul class="text-xs text-gray-600 space-y-1">
                <li>Dibuat: <?= htmlspecialchars($program['tanggal_dibuat'] ?? $program['created_at'] ?? '-') ?></li>
                <li>Berakhir: <?= !empty($program['tanggal_berakhir']) ? htmlspecialchars(substr($program['tanggal_berakhir'],0,10)) : 'Tidak ditentukan' ?></li>
              </ul>
            </div>
            <div class="bg-gray-50 rounded-lg border p-4">
              <h3 class="text-sm font-semibold text-gray-700 mb-3 flex items-center"><i class="fas fa-database mr-2"></i>Metadata</h3>
              <ul class="text-xs text-gray-600 space-y-1">
                <li>ID Program: <?= (int)$program['id'] ?></li>
                <li>Slug: <?= htmlspecialchars($program['slug'] ?? '-') ?></li>
              </ul>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>