<?php include __DIR__ . '/../../../views/public/header.php'; ?>

<main class="min-h-screen bg-gray-50">
    <section class="bg-gradient-to-r from-green-600 to-green-500 text-white py-8 sm:py-10 lg:py-12 relative overflow-hidden">
        <div class="absolute inset-0 bg-black opacity-10"></div>
        <div class="container mx-auto px-4 text-center relative z-10">
            <h1 class="text-xl sm:text-3xl lg:text-4xl xl:text-5xl font-bold mb-3 sm:mb-4">MARI BANTU MEREKA</h1>
            <p class="text-sm sm:text-lg lg:text-xl xl:text-2xl opacity-90 max-w-3xl mx-auto leading-relaxed px-2">
                Karena kebaikanmu, menghadirkan kebahagiaan.
            </p>
        </div>
        <div class="absolute -top-10 -right-10 w-20 h-20 sm:w-32 sm:h-32 lg:w-40 lg:h-40 bg-white opacity-10 rounded-full"></div>
        <div class="absolute -bottom-10 -left-10 w-16 h-16 sm:w-24 sm:h-24 lg:w-32 lg:h-32 bg-white opacity-10 rounded-full"></div>
    </section>

    <section class="container mx-auto px-4 py-12 sm:py-16">
        <div class="text-center mb-12">
            <h2 class="text-xl sm:text-3xl lg:text-4xl font-bold text-gray-900 mb-4">Program Donasi</h2>
            <p class="text-gray-600 text-sm sm:text-lg max-w-2xl mx-auto">
                Pilih program donasi yang ingin Anda dukung. Setiap donasi akan disalurkan dengan transparan dan amanah.
            </p>
        </div>

        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 mb-8">
            <div class="text-center mb-6">
                <h3 class="text-lg font-semibold text-gray-900 mb-2">Filter Program Donasi</h3>
                <p class="text-gray-600 text-sm">Pilih kategori untuk melihat program donasi spesifik</p>
            </div>
            <div id="category-filters" class="flex flex-wrap gap-3 justify-center">
                <!-- Tombol filter akan dimuat dinamis oleh assets/js/public/pages/donasi.js -->
                <button class="filter-btn active px-6 py-2 rounded-full bg-green-600 text-white font-medium transition-all" data-filter="all">
                    Semua Program
                </button>
            </div>
        </div>

    <div id="donation-grid" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 md:gap-8 auto-rows-fr">
            <div class="col-span-full text-center py-12" id="loading-state">
                <div class="max-w-md mx-auto">
                    <div class="animate-spin rounded-full h-12 w-12 border-4 border-green-200 border-t-green-600 mx-auto mb-4"></div>
                    <h3 class="text-lg font-medium text-gray-900 mb-2">Memuat Program Donasi...</h3>
                    <p class="text-gray-500">Silakan tunggu sebentar</p>
                </div>
            </div>
        </div>

        <div class="text-center mt-8">
            <button id="load-more-programs"
                class="inline-flex items-center px-6 py-2.5 sm:px-8 sm:py-3 bg-gradient-to-r from-green-600 to-green-700 text-white font-semibold rounded-lg hover:from-green-700 hover:to-green-800 transition-all duration-300 transform hover:-translate-y-1 hover:shadow-lg disabled:opacity-50 disabled:cursor-not-allowed hidden">
                <i class="fas fa-plus mr-2"></i>
                <span class="button-text">Muat Lebih Banyak Program</span>
                <i class="fas fa-spinner fa-spin ml-2 hidden loading-icon"></i>
            </button>
            <p id="load-more-programs-hint" class="text-gray-500 text-sm mt-3 hidden">Menampilkan lebih banyak program donasi</p>
        </div>

        <div id="no-results" class="hidden text-center py-12">
            <div class="max-w-md mx-auto">
                <i class="fas fa-search text-4xl text-gray-400 mb-4"></i>
                <h3 class="text-lg font-medium text-gray-900 mb-2">Tidak Ada Program Ditemukan</h3>
                <p class="text-gray-500">Coba ubah filter atau kata kunci pencarian Anda.</p>
            </div>
        </div>
    </section>

    <section id="pesan-doa" class="py-12 sm:py-16 bg-gradient-to-br from-blue-50 to-indigo-50">
        <div class="container mx-auto px-4">
            <div class="text-center mb-12">
                <h2 class="text-xl sm:text-3xl lg:text-4xl font-bold text-gray-800 mb-4">
                    Doa-doa dari #OrangBaik
                </h2>
                <p class="text-gray-600 text-sm sm:text-lg max-w-2xl mx-auto">
                    Bacaan penuh berkah dari doa-doa tulus para #OrangBaik yang telah berbagi kebaikan
                </p>
            </div>

            <div id="donation-messages-container" class="w-full">
                <div class="text-center py-8">
                    <div class="animate-pulse flex space-x-4 justify-center">
                        <div class="rounded-full bg-gray-300 h-4 w-4"></div>
                        <div class="rounded-full bg-gray-300 h-4 w-4"></div>
                        <div class="rounded-full bg-gray-300 h-4 w-4"></div>
                    </div>
                    <p class="text-gray-500 mt-4">Memuat pesan doa...</p>
                </div>
            </div>

            <div class="text-center mt-12">
                <button id="load-more-messages"
                   class="inline-flex items-center px-6 py-2.5 sm:px-8 sm:py-3 bg-gradient-to-r from-green-600 to-green-700 text-white font-semibold rounded-lg hover:from-green-700 hover:to-green-800 transition-all duration-300 transform hover:-translate-y-1 hover:shadow-lg disabled:opacity-50 disabled:cursor-not-allowed">
                    <i class="fas fa-plus mr-2"></i>
                    <span class="button-text">Muat Lebih Banyak Pesan</span>
                    <i class="fas fa-spinner fa-spin ml-2 hidden loading-icon"></i>
                </button>
            </div>
        </div>
    </section>
    <!-- Externalized inline styles to satisfy CSP -->
    <link rel="stylesheet" href="<?= asset_url('css/public/donasi-inline.css') ?>?v=20250929">

    <script src="<?= asset_url('js/public/qris-dinamis.js') ?>?v=1"></script>
    <!-- Removed duplicate donation-sse.js include; now loaded via header.php condition -->
    <script type="module" src="<?= asset_url('js/public/pages/donasi.js') ?>"></script>

</main>

 <?php include __DIR__ . '/../../../views/public/footer.php'; ?>
