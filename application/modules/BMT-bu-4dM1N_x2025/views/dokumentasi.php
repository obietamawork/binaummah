<!-- Semua JavaScript sudah dipindahkan ke sistem ES6+ modern -->

<style <?= function_exists('csp_attr') ? csp_attr() : '' ?>>
    .documentation-modal-popup::-webkit-scrollbar-track,
    .documentation-view-popup::-webkit-scrollbar-track {
        background: #f1f1f1;
        border-radius: 3px;
    }

    .documentation-modal-popup::-webkit-scrollbar-thumb,
    .documentation-view-popup::-webkit-scrollbar-thumb {
        background: #c1c1c1;
        border-radius: 3px;
    }

    .documentation-modal-popup::-webkit-scrollbar-thumb:hover,
    .documentation-view-popup::-webkit-scrollbar-thumb:hover {
        background: #a8a8a8;
    }

    /* Line clamp utility classes */
    .line-clamp-1 {
        display: -webkit-box;
        -webkit-line-clamp: 1;
        -webkit-box-orient: vertical;
        overflow: hidden;
    }

    .line-clamp-2 {
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
    }

    .line-clamp-3 {
        display: -webkit-box;
        -webkit-line-clamp: 3;
        -webkit-box-orient: vertical;
        overflow: hidden;
    }
</style>

<!-- Dokumentasi Admin Page -->
<div class="min-h-screen bg-gray-50">
    <!-- Main Content Container -->
    <div class="px-4 sm:px-6 lg:px-8 py-6">
        <div class="max-w-none space-y-6">

            <!-- Header Section -->
            <div class="bg-white rounded-lg shadow-sm p-6 border border-gray-200">
                <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between">
                    <div>
                        <h1 class="text-3xl font-bold text-gray-900 mb-2">Dokumentasi Kegiatan</h1>
                        <p class="text-gray-600">Kelola dokumentasi kegiatan Bina Ummah</p>
                        <div class="flex items-center mt-3 space-x-4">
                            <div class="flex items-center text-sm text-gray-500">
                                <i class="fas fa-calendar mr-2"></i>
                                <span id="lastUpdate">Terakhir diperbarui: <?= indo_datetime() ?></span>
                            </div>
                        </div>
                    </div>
                    <div class="mt-4 lg:mt-0 flex flex-wrap gap-3">
                        <button id="refreshBtn" class="bg-gray-500 hover:bg-gray-600 text-white px-4 py-2 rounded-lg transition-all duration-200 flex items-center">
                            <i class="fas fa-sync-alt mr-2"></i>Refresh
                        </button>
                        <a href="<?= base_url('set/dokumentasi/create') ?>" class="bg-blue-500 hover:bg-blue-600 text-white px-4 py-2 rounded-lg transition-all duration-200 flex items-center">
                            <i class="fas fa-plus mr-2"></i>Tambah Dokumentasi
                        </a>
                    </div>
                </div>
            </div>

            <!-- Stats Cards -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-5 gap-4">
                <!-- Total Dokumentasi -->
                <div class="bg-gradient-to-br from-blue-500 to-blue-600 rounded-lg shadow-lg p-4 text-white relative overflow-hidden">
                    <div class="absolute top-0 right-0 w-12 h-12 bg-white bg-opacity-10 rounded-full -translate-y-2 translate-x-2"></div>
                    <div class="relative z-10">
                        <div class="flex items-center justify-center mb-3">
                            <div class="w-10 h-10 rounded-full bg-white bg-opacity-20 flex items-center justify-center">
                                <i class="fas fa-images text-lg"></i>
                            </div>
                        </div>
                        <p class="text-blue-100 text-xs font-medium mb-1 text-center">Total Dokumentasi</p>
                        <p class="text-xl font-bold mb-2 text-center" id="totalDocumentationCount">0</p>
                        <p class="text-blue-200 text-xs text-center"></p>
                    </div>
                </div>

                <!-- Dokumentasi Published -->
                <div class="bg-gradient-to-br from-green-500 to-green-600 rounded-lg shadow-lg p-4 text-white relative overflow-hidden">
                    <div class="absolute top-0 right-0 w-12 h-12 bg-white bg-opacity-10 rounded-full -translate-y-2 translate-x-2"></div>
                    <div class="relative z-10">
                        <div class="flex items-center justify-center mb-3">
                            <div class="w-10 h-10 rounded-full bg-white bg-opacity-20 flex items-center justify-center">
                                <i class="fas fa-check-circle text-lg"></i>
                            </div>
                        </div>
                        <p class="text-green-100 text-xs font-medium mb-1 text-center">Published</p>
                        <p class="text-xl font-bold mb-2 text-center" id="publishedCount">0</p>
                        <p class="text-green-200 text-xs text-center"></p>
                    </div>
                </div>

                <!-- Total Penerima Manfaat -->
                <div class="bg-gradient-to-br from-purple-500 to-purple-600 rounded-lg shadow-lg p-4 text-white relative overflow-hidden">
                    <div class="absolute top-0 right-0 w-12 h-12 bg-white bg-opacity-10 rounded-full -translate-y-2 translate-x-2"></div>
                    <div class="relative z-10">
                        <div class="flex items-center justify-center mb-3">
                            <div class="w-10 h-10 rounded-full bg-white bg-opacity-20 flex items-center justify-center">
                                <i class="fas fa-users text-lg"></i>
                            </div>
                        </div>
                        <p class="text-purple-100 text-xs font-medium mb-1 text-center">Penerima Manfaat</p>
                        <p class="text-xl font-bold mb-2 text-center" id="totalBeneficiaries">0</p>
                        <p class="text-purple-200 text-xs text-center"></p>
                    </div>
                </div>

                <!-- Total Media -->
                <div class="bg-gradient-to-br from-orange-500 to-orange-600 rounded-lg shadow-lg p-4 text-white relative overflow-hidden">
                    <div class="absolute top-0 right-0 w-12 h-12 bg-white bg-opacity-10 rounded-full -translate-y-2 translate-x-2"></div>
                    <div class="relative z-10">
                        <div class="flex items-center justify-center mb-3">
                            <div class="w-10 h-10 rounded-full bg-white bg-opacity-20 flex items-center justify-center">
                                <i class="fas fa-photo-video text-lg"></i>
                            </div>
                        </div>
                        <p class="text-orange-100 text-xs font-medium mb-1 text-center">Total Media</p>
                        <p class="text-xl font-bold mb-2 text-center" id="totalMedia">0</p>
                        <p class="text-orange-200 text-xs text-center"></p>
                    </div>
                </div>

                <!-- Total Dana -->
                <div class="bg-gradient-to-br from-red-500 to-red-600 rounded-lg shadow-lg p-4 text-white relative overflow-hidden">
                    <div class="absolute top-0 right-0 w-12 h-12 bg-white bg-opacity-10 rounded-full -translate-y-2 translate-x-2"></div>
                    <div class="relative z-10">
                        <div class="flex items-center justify-center mb-3">
                            <div class="w-10 h-10 rounded-full bg-white bg-opacity-20 flex items-center justify-center">
                                <i class="fas fa-money-bill-wave text-lg"></i>
                            </div>
                        </div>
                        <p class="text-red-100 text-xs font-medium mb-1 text-center">Total Dana</p>
                        <p class="text-xl font-bold mb-2 text-center" id="totalAmount">Rp 0</p>
                        <p class="text-red-200 text-xs text-center"></p>
                    </div>
                </div>
            </div>

            <!-- Filter Section -->
            <div class="bg-white rounded-lg shadow-sm p-6 border border-gray-200">
                <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between space-y-4 lg:space-y-0">
                    <div class="flex flex-wrap gap-3">
                        <select id="filterCategory" class="px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                            <option value="">Semua Kategori</option>
                            <option value="Bantuan Pendidikan">Bantuan Pendidikan</option>
                            <option value="Bantuan Kesehatan">Bantuan Kesehatan</option>
                            <option value="Program Ramadhan">Program Ramadhan</option>
                            <option value="Wakaf Produktif">Wakaf Produktif</option>
                            <option value="Bantuan Palestina">Bantuan Palestina</option>
                            <option value="Donasi Bencana Alam">Donasi Bencana Alam</option>
                        </select>
                        <select id="filterStatus" class="px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                            <option value="">Semua Status</option>
                            <option value="published">Aktif</option>
                            <option value="draft">Draft</option>
                            <option value="archived">Nonaktif</option>
                        </select>
                        <select id="filterFeatured" class="px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                            <option value="">Semua Dokumentasi</option>
                            <option value="featured">Dokumentasi Unggulan</option>
                            <option value="regular">Dokumentasi Biasa</option>
                        </select>
                    </div>
                    <div class="flex gap-3">
                        <input type="text" id="searchDocumentation" placeholder="Cari dokumentasi..." class="px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                        <button id="clearFiltersBtn" class="px-4 py-2 bg-gray-500 text-white rounded-lg hover:bg-gray-600 transition-colors">
                            <i class="fas fa-times mr-2"></i>Clear
                        </button>
                    </div>
                </div>

                <!-- Filter Results Info -->
                <div class="mt-4 pt-4 border-t border-gray-100">
                    <div class="flex items-center justify-between">
                        <span id="filterResultsCount" class="text-sm text-gray-600">Menampilkan semua dokumentasi</span>
                    </div>
                </div>
            </div>

            <!-- Documentation Table -->
            <div class="bg-white rounded-lg shadow-sm border border-gray-200 overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Dokumentasi
                                </th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Kategori & Tipe
                                </th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Lokasi & Tanggal
                                </th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Penerima & Dana
                                </th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Status
                                </th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Media
                                </th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Actions
                                </th>
                            </tr>
                        </thead>
                        <tbody id="documentationTableBody" class="bg-white divide-y divide-gray-200">
                            <!-- Data akan di-load oleh JavaScript -->
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Pagination -->
            <div class="bg-white rounded-lg shadow-sm p-6 border border-gray-200">
                <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                    <div class="flex items-center gap-3">
                        <label for="rowsPerPage" class="text-sm text-gray-700">Baris per halaman:</label>
                        <select id="rowsPerPage" class="px-3 py-1.5 border border-gray-300 rounded-md text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                            <option value="5">5</option>
                            <option value="10" selected>10</option>
                            <option value="25">25</option>
                            <option value="50">50</option>
                        </select>
                    </div>
                    <div class="text-sm text-gray-700">
                        Menampilkan <span id="showingStart">0</span>
                        hingga <span id="showingEnd">0</span>
                        dari <span id="totalRecords">0</span> data
                    </div>
                    <div class="flex flex-wrap gap-2" id="pagination">
                        <!-- Tombol pagination akan di-render oleh JavaScript -->
                    </div>
                </div>
            </div>

        </div>
    </div>
</div>
<!-- Semua JavaScript sudah dipindahkan ke sistem ES6+ modern -->
