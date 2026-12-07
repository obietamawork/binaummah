<?php
// Inherit global security headers and CSP from the shared public header
include __DIR__ . '/../../../views/public/header.php';
?>

<section class="relative overflow-hidden">
    <div class="hero-swiper swiper w-full h-[420px] sm:h-[560px] lg:h-[680px]">
        <div class="swiper-wrapper">
            <!-- Ganti nama file di bawah sesuai aset yang Anda miliki di assets/images/ -->
            <?php
            // Ambil hero images dari pengaturan_website
            try {
                $pdo = Database::getInstance()->getConnection();
                $heroStmt = $pdo->query("SELECT hero_1, hero_2, hero_3 FROM pengaturan_website WHERE id = 1 LIMIT 1");
                $heroRow = $heroStmt ? $heroStmt->fetch(PDO::FETCH_ASSOC) : null;
            } catch (Exception $e) { $heroRow = null; }
            $heroes = [
                $heroRow['hero_1'] ?? null,
                $heroRow['hero_2'] ?? null,
                $heroRow['hero_3'] ?? null
            ];
            $fallbacks = [
                asset_url('images/hero-1.png'),
                asset_url('images/hero-2.png'),
                asset_url('images/hero-3.png')
            ];
            foreach ($heroes as $i => $name) {
                $src = $name ? asset_url('uploads/hero-images/' . $name) : $fallbacks[$i];
                $alt = 'Hero ' . ($i+1);
                echo '<div class="swiper-slide">'
                    .'<a href="'.base_url('donasi').'" target="_blank" rel="noopener noreferrer" aria-label="Buka halaman donasi" class="block w-full h-full">'
                    .'<div class="relative w-full h-full">'
                    .'<img src="'.$src.'" alt="'.htmlspecialchars($alt).'" class="w-full h-full object-cover md:object-contain" loading="'.($i===0?'eager':'lazy').'" decoding="async" fetchpriority="'.($i===0?'high':'auto').'">'
                    .'</div>'
                    .'</a>'
                    .'</div>';
            }
            ?>
        </div>

        <!-- Pagination & Navigation -->
        <div class="swiper-pagination !bottom-3"></div>
        <div class="swiper-button-prev" aria-label="Sebelumnya" role="button">
            <!-- Left Arrow SVG -->
            <svg width="28" height="28" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                <path d="M15 6L9 12L15 18" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
        </div>
        <div class="swiper-button-next" aria-label="Berikutnya" role="button">
            <!-- Right Arrow SVG -->
            <svg width="28" height="28" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                <path d="M9 6L15 12L9 18" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
        </div>
    </div>

</section>

<section class="py-16 bg-white">
    <div class="container mx-auto px-4">
        <div class="text-center mb-12">
            <h2 class="text-xl sm:text-3xl lg:text-4xl font-bold text-gray-800 mb-3 sm:mb-4">
                Pilihan Sedekah Terbaik
            </h2>
            <p class="text-gray-600 text-sm sm:text-lg max-w-2xl mx-auto">
                Mari wujudkan kebaikan lewat program sedekah yang paling membutuhkan dukungan Anda
            </p>
        </div>

        <div id="donation-cards-homepage" class="grid grid-cols-1 md:grid-cols-3 gap-6 sm:gap-8 max-w-6xl mx-auto">
            <div class="col-span-full text-center py-8">
                <div class="animate-pulse flex space-x-4 justify-center">
                    <div class="rounded-full bg-gray-300 h-4 w-4"></div>
                    <div class="rounded-full bg-gray-300 h-4 w-4"></div>
                    <div class="rounded-full bg-gray-300 h-4 w-4"></div>
                </div>
                <p class="text-gray-500 mt-4">Memuat program donasi...</p>
            </div>
        </div>

        <div class="text-center mt-12">
            <a href="<?= base_url('donasi') ?>"
               class="bg-green-600 text-white px-8 py-4 rounded-lg font-semibold hover:bg-green-700 transition-colors duration-300 inline-flex items-center">
                Lihat Semua Program Donasi
                <svg class="w-5 h-5 ml-2" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M10.293 3.293a1 1 0 011.414 0l6 6a1 1 0 010 1.414l-6 6a1 1 0 01-1.414-1.414L14.586 11H3a1 1 0 110-2h11.586l-4.293-4.293a1 1 0 010-1.414z" clip-rule="evenodd"></path>
                </svg>
            </a>
        </div>
    </div>
</section>
<!-- Statistik: Pencapaian Bersama (diletakkan DI BAWAH Program Donasi dan DI ATAS Dokumentasi) -->
<section class="py-16 bg-gray-50">
    <div class="container mx-auto px-4">
        <div class="text-center mb-12">
            <h2 class="text-xl sm:text-3xl lg:text-4xl font-bold text-gray-800 mb-3 sm:mb-4">
                Pencapaian Bersama
            </h2>
        </div>
        <div class="grid grid-cols-2 gap-3 sm:gap-5 md:gap-6 lg:gap-8">
            <div class="rounded-2xl p-[1px] bg-gradient-to-br from-emerald-400/60 via-emerald-500/60 to-green-600/60 shadow-sm hover:shadow-md transition-all duration-300 transform hover:-translate-y-0.5">
                <div class="rounded-[1rem] sm:rounded-[1.25rem] bg-white p-3 sm:p-5 md:p-6 flex flex-col items-center text-center gap-2.5 sm:gap-3 md:gap-4 h-full">
                    <a href="<?= base_url('donasi') ?>" class="group" aria-label="Donasi sekarang">
                        <div class="w-12 h-12 sm:w-14 sm:h-14 md:w-16 md:h-16 rounded-full bg-gradient-to-br from-emerald-100 to-green-200 ring-1 ring-emerald-300 flex items-center justify-center transition-transform duration-200 group-hover:scale-105">
                            <svg class="w-6 h-6 sm:w-7 sm:h-7 md:w-8 md:h-8 text-emerald-700" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M12.1 21s-6.6-5.2-8.5-8.1a5.5 5.5 0 118-7l.5.5.5-.5a5.5 5.5 0 118 7c-1.9 2.9-8.5 8.1-8.5 8.1z" fill="currentColor" stroke="none"/>
                            </svg>
                        </div>
                    </a>
                    <div>
                        <p class="text-gray-500 text-[10px] sm:text-xs md:text-sm font-semibold tracking-wide uppercase mb-1 mt-2 sm:mt-3 md:mt-4">Total Donasi Terkumpul</p>
                        <h3 class="mb-0 break-words text-lg sm:text-2xl md:text-3xl lg:text-4xl font-extrabold tracking-tight text-slate-900" id="total-donations" data-realtime="total-donations">Memuat...</h3>
                    </div>
                </div>
            </div>

            <div class="rounded-2xl p-[1px] bg-gradient-to-br from-emerald-400/60 via-emerald-500/60 to-green-600/60 shadow-sm hover:shadow-md transition-all duration-300 transform hover:-translate-y-0.5">
                <div class="rounded-[1rem] sm:rounded-[1.25rem] bg-white p-3 sm:p-5 md:p-6 flex flex-col items-center text-center gap-2.5 sm:gap-3 md:gap-4 h-full">
                    <a href="<?= base_url('donasi') ?>" class="group" aria-label="Donasi sekarang">
                        <div class="w-12 h-12 sm:w-14 sm:h-14 md:w-16 md:h-16 rounded-full bg-gradient-to-br from-emerald-100 to-green-200 ring-1 ring-emerald-300 flex items-center justify-center transition-transform duration-200 group-hover:scale-105">
                            <svg class="w-6 h-6 sm:w-7 sm:h-7 md:w-8 md:h-8 text-emerald-700" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="9" cy="8" r="3"/>
                            <circle cx="17" cy="11" r="3"/>
                            <path d="M2 20c0-3.5 4.5-5.5 7-5.5s7 2 7 5.5"/>
                            </svg>
                        </div>
                    </a>
                    <div>
                        <p class="text-gray-500 text-[10px] sm:text-xs md:text-sm font-semibold tracking-wide uppercase mb-1 mt-2 sm:mt-3 md:mt-4">Donatur Setia</p>
                        <h3 class="mb-0 break-words text-lg sm:text-2xl md:text-3xl lg:text-4xl font-extrabold tracking-tight text-slate-900" id="total-donors" data-realtime="total-donors">Memuat...</h3>
                        <p class="text-gray-400 text-[11px] sm:text-xs md:text-sm leading-tight mt-0.5">
                            <i class="fas fa-arrow-up mr-1"></i>
                            <span id="donors-growth" data-realtime="donors-growth">...</span> donatur baru
                        </p>
                    </div>
                </div>
            </div>
            <!-- merged grid: continue second row in the same grid -->

        <!-- previously a new grid started here; merged to keep consistent gaps -->
            <div class="rounded-2xl p-[1px] bg-gradient-to-br from-emerald-400/60 via-emerald-500/60 to-green-600/60 shadow-sm hover:shadow-md transition-all duration-300 transform hover:-translate-y-0.5">
                <div class="rounded-[1rem] sm:rounded-[1.25rem] bg-white p-3 sm:p-5 md:p-6 flex flex-col items-center text-center gap-2.5 sm:gap-3 md:gap-4 h-full">
                    <a href="<?= base_url('donasi') ?>" class="group" aria-label="Donasi sekarang">
                        <div class="w-12 h-12 sm:w-14 sm:h-14 md:w-16 md:h-16 rounded-full bg-gradient-to-br from-emerald-100 to-green-200 ring-1 ring-emerald-300 flex items-center justify-center transition-transform duration-200 group-hover:scale-105">
                            <svg class="w-6 h-6 sm:w-7 sm:h-7 md:w-8 md:h-8 text-emerald-700" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="12" cy="12" r="7"/>
                            <circle cx="12" cy="12" r="3.5"/>
                            <circle cx="12" cy="12" r="1" fill="currentColor" stroke="none"/>
                            </svg>
                        </div>
                    </a>
                    <div>
                        <p class="text-gray-500 text-[10px] sm:text-xs md:text-sm font-semibold tracking-wide uppercase mb-1 mt-2 sm:mt-3 md:mt-4">Program Donasi Aktif</p>
                        <h3 class="mb-0 text-lg sm:text-2xl md:text-3xl lg:text-4xl font-extrabold tracking-tight text-slate-900" id="active-programs" data-realtime="active-programs">Memuat...</h3>
                        <p class="text-gray-400 text-[11px] sm:text-xs md:text-sm leading-tight mt-0.5">
                            <i class="fas fa-check-circle mr-1"></i>
                            <span id="completed-programs" data-realtime="completed-programs">...</span> selesai
                        </p>
                    </div>
                </div>
            </div>

            <div class="rounded-2xl p-[1px] bg-gradient-to-br from-emerald-400/60 via-emerald-500/60 to-green-600/60 shadow-sm hover:shadow-md transition-all duration-300 transform hover:-translate-y-0.5">
                <div class="rounded-[1rem] sm:rounded-[1.25rem] bg-white p-3 sm:p-5 md:p-6 flex flex-col items-center text-center gap-2.5 sm:gap-3 md:gap-4 h-full">
                    <a href="<?= base_url('donasi') ?>" class="group" aria-label="Donasi sekarang">
                        <div class="w-12 h-12 sm:w-14 sm:h-14 md:w-16 md:h-16 rounded-full bg-gradient-to-br from-emerald-100 to-green-200 ring-1 ring-emerald-300 flex items-center justify-center transition-transform duration-200 group-hover:scale-105">
                            <svg class="w-6 h-6 sm:w-7 sm:h-7 md:w-8 md:h-8 text-emerald-700" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <rect x="3" y="4" width="18" height="17" rx="2"/>
                            <path d="M3 9h18"/>
                            <path d="M8 2v4M16 2v4"/>
                            <path d="M9.5 14.5l2 2 4-4"/>
                            </svg>
                        </div>
                    </a>
                    <div>
                        <p class="text-gray-500 text-[10px] sm:text-xs md:text-sm font-semibold tracking-wide uppercase mb-1 mt-2 sm:mt-3 md:mt-4">Donasi Hari Ini</p>
                        <h3 class="mb-0 break-words text-lg sm:text-2xl md:text-3xl lg:text-4xl font-extrabold tracking-tight text-slate-900" id="today-donations" data-realtime="today-donations">Memuat...</h3>
                        <p class="text-gray-400 text-[11px] sm:text-xs md:text-sm leading-tight mt-0.5">
                            <i class="fas fa-calendar-day mr-1"></i>
                            <span id="today-count" data-realtime="today-count">...</span> transaksi
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
<?php /* Statistik akan ditampilkan di bawah Program Donasi */ ?>
<section class="py-16 bg-gray-50">
    <div class="container mx-auto px-4">
        <div class="text-center mb-12">
            <h2 class="text-xl sm:text-3xl lg:text-4xl font-bold text-gray-800 mb-3 sm:mb-4">
                Dokumentasi Kegiatan
            </h2>
        </div>

        <div id="documentation-gallery-homepage" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
            <div class="col-span-full text-center py-8">
                <div class="animate-pulse flex space-x-4 justify-center">
                    <div class="rounded-full bg-gray-300 h-4 w-4"></div>
                    <div class="rounded-full bg-gray-300 h-4 w-4"></div>
                    <div class="rounded-full bg-gray-300 h-4 w-4"></div>
                </div>
                <p class="text-gray-500 mt-4">Memuat dokumentasi kegiatan...</p>
            </div>
        </div>

        <div class="text-center mt-12">
            <a href="<?= base_url('dokumentasi') ?>"
               class="bg-green-600 text-white px-8 py-4 rounded-lg font-semibold hover:bg-green-700 transition-colors duration-300 inline-flex items-center">
                Lihat Semua Dokumentasi
                <svg class="w-5 h-5 ml-2" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M10.293 3.293a1 1 0 011.414 0l6 6a1 1 0 010 1.414l-6 6a1 1 0 01-1.414-1.414L14.586 11H3a1 1 0 110-2h11.586l-4.293-4.293a1 1 0 010-1.414z" clip-rule="evenodd"></path>
                </svg>
            </a>
        </div>
    </div>
</section>

<section class="py-16 bg-white">
    <div class="container mx-auto px-4">
        <div class="text-center mb-12">
            <h2 class="text-2xl sm:text-3xl lg:text-4xl font-bold text-gray-800 mb-3 sm:mb-4">
                Doa-doa #OrangBaik
            </h2>
        </div>

        <div id="homepage-messages" class="max-w-6xl mx-auto mb-12">
            <div class="text-center py-8">
                <div class="animate-pulse flex space-x-4 justify-center">
                    <div class="rounded-full bg-gray-300 h-4 w-4"></div>
                    <div class="rounded-full bg-gray-300 h-4 w-4"></div>
                    <div class="rounded-full bg-gray-300 h-4 w-4"></div>
                </div>
                <p class="text-gray-500 mt-4">Memuat pesan dan testimoni...</p>
            </div>
        </div>

        <div class="text-center">
            <a href="<?= base_url('donasi') ?>#pesan-doa"
               class="bg-green-600 text-white px-8 py-4 rounded-lg font-semibold hover:bg-green-700 transition-colors duration-300 inline-flex items-center">
                Lihat Semua Doa-doa #OrangBaik
                <svg class="w-5 h-5 ml-2" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M10.293 3.293a1 1 0 011.414 0l6 6a1 1 0 010 1.414l-6 6a1 1 0 01-1.414-1.414L14.586 11H3a1 1 0 110-2h11.586l-4.293-4.293a1 1 0 010-1.414z" clip-rule="evenodd"></path>
                </svg>
            </a>
        </div>
    </div>
</section>


<?php
include __DIR__ . '/../../../views/public/footer.php'; ?>
