<?php include __DIR__ . '/../../../views/public/header.php'; ?>

<script<?= function_exists('csp_attr') ? csp_attr() : '' ?>>
// Tandai halaman agar inisialisasi publik berjalan
try { document.body.dataset.page = 'dokumentasi'; } catch(_) {}
</script>

<main class="min-h-screen bg-gray-50">
    <!-- Hero publik konsisten: mengikuti style tentang/donasi -->
    <section class="bg-gradient-to-r from-green-600 to-green-500 text-white py-8 sm:py-10 lg:py-12 relative overflow-hidden">
        <div class="absolute inset-0 bg-black opacity-10"></div>
        <div class="container mx-auto px-4 text-center relative z-10">
            <h1 class="text-xl sm:text-3xl lg:text-4xl xl:text-5xl font-bold mb-3 sm:mb-4">Dokumentasi Kegiatan</h1>
            <p class="text-sm sm:text-lg lg:text-xl xl:text-2xl opacity-90 max-w-3xl mx-auto leading-relaxed px-2">
                Saksikan dampak nyata program-program Bina Ummah
            </p>
        </div>
        <div class="absolute -top-10 -right-10 w-20 h-20 sm:w-32 sm:h-32 lg:w-40 lg:h-40 bg-white opacity-10 rounded-full"></div>
        <div class="absolute -bottom-10 -left-10 w-16 h-16 sm:w-24 sm:h-24 lg:w-32 lg:h-32 bg-white opacity-10 rounded-full"></div>
    </section>

    <section class="container mx-auto px-4 py-8">
        <div id="gallery-filters"></div>
    </section>

    <section class="container mx-auto px-4 pb-16">
        <div id="gallery-grid" class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-5 sm:gap-6">
        </div>
        <div class="text-center mt-10">
            <button id="docs-load-more"
                class="inline-flex items-center px-6 py-2.5 sm:px-8 sm:py-3 bg-gradient-to-r from-green-600 to-green-700 text-white font-semibold rounded-lg hover:from-green-700 hover:to-green-800 transition-all duration-300 transform hover:-translate-y-1 hover:shadow-lg disabled:opacity-50 disabled:cursor-not-allowed hidden">
                <i class="fas fa-plus mr-2"></i>
                <span class="button-text">Muat Lebih Banyak</span>
                <i class="fas fa-spinner fa-spin ml-2 hidden loading-icon"></i>
            </button>
        </div>
    </section>
</main>

<!-- Inisialisasi halaman Dokumentasi (gallery script sudah dimuat dari header.php) -->
<script src="<?= asset_url('js/public/pages/dokumentasi.js') ?>?v=20250901-1100"<?= function_exists('csp_attr') ? ' ' . trim(csp_attr()) : '' ?>></script>

<style <?= csp_attr(); ?>>
/* Line clamp utilities dengan fallback */
.line\-clamp\-2 {
    display: -webkit-box;
    -webkit-line-clamp: 2;
    line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
    word-wrap: break-word;
    word-break: break-word;
    hyphens: auto;
    /* Fallback for non-webkit browsers */
    max-height: 3rem; /* Approximate height for 2 lines */
    line-height: 1.5;
}

.line-clamp-3 {
    display: -webkit-box;
    -webkit-line-clamp: 3;
    line-clamp: 3;
    -webkit-box-orient: vertical;
    overflow: hidden;
    word-wrap: break-word;
    word-break: break-word;
    hyphens: auto;
    /* Fallback for non-webkit browsers */
    max-height: 4.5rem; /* Approximate height for 3 lines */
    line-height: 1.5;
}

/* Word wrap for long text */
.word-wrap {
    word-wrap: break-word;
    word-break: break-word;
    overflow-wrap: break-word;
    hyphens: auto;
}

/* Responsive text handling */
.text-responsive {
    word-wrap: break-word;
    overflow-wrap: break-word;
    hyphens: auto;
    line-height: 1.5;
}

/* Gallery item responsive styling */
.gallery-item {
    min-width: 0; /* Allow flex items to shrink */
}

.gallery-item h3 {
    word-wrap: break-word;
    overflow-wrap: break-word;
    hyphens: auto;
}

.gallery-item p {
    word-wrap: break-word;
    overflow-wrap: break-word;
    hyphens: auto;
}

/* Modal content responsive */
#modal-content p {
    word-wrap: break-word;
    overflow-wrap: break-word;
    hyphens: auto;
    line-height: 1.6;
    max-width: 100%;
}

#modal-content-container {
    overflow-x: auto;
    overflow-y: auto;
    /* Custom scrollbar styling */
    scrollbar-width: thin;
    scrollbar-color: #cbd5e0 #f7fafc;
}

#modal-content-container::-webkit-scrollbar {
    width: 8px;
    height: 8px;
}

#modal-content-container::-webkit-scrollbar-track {
    background: #f7fafc;
}

#modal-content-container::-webkit-scrollbar-thumb {
    background-color: #cbd5e0;
    border-radius: 4px;
}

#modal-content-container::-webkit-scrollbar-thumb:hover {
    background-color: #a0aec0;
}

/* Media swiper responsive */
.media-swiper {
    width: 100%;
    height: 100%;
}

.media-swiper .swiper-slide {
    display: flex;
    align-items: center;
    justify-content: center;
    background: #000;
}

.media-swiper img,
.media-swiper video {
    max-width: 100%;
    max-height: 100%;
    object-fit: contain;
}

/* Swiper button styling */
.swiper-button-next, .swiper-button-prev {
    color: white;
    background: rgba(0, 0, 0, 0.5);
    width: 40px;
    height: 40px;
    border-radius: 50%;
}

.swiper-pagination-bullet-active {
    background-color: #16a34a;
}

/* Mobile responsive adjustments */
@media (max-width: 640px) {
    .gallery-item h3 {
        font-size: 1rem;
        line-height: 1.4;
    }

    .gallery-item p {
        font-size: 0.875rem;
        line-height: 1.4;
    }

    #modal-content {
        padding: 1rem;
    }

    #modal-content p {
        font-size: 0.875rem;
        line-height: 1.5;
    }

    /* Modal adjustments for mobile */
    #docs-modal .bg-white {
        margin: 0.5rem;
        max-height: calc(100vh - 1rem);
    }

    .media-swiper {
        height: 200px !important;
    }
}

/* Tablet responsive adjustments */
@media (min-width: 641px) and (max-width: 1024px) {
    .gallery-item h3 {
        font-size: 1.125rem;
        line-height: 1.4;
    }
}

/* Desktop adjustments */
@media (min-width: 1025px) {
    .gallery-item h3 {
        font-size: 1.25rem;
        line-height: 1.4;
    }
}
</style>

<?php include __DIR__ . '/../../../views/public/footer.php'; ?>
