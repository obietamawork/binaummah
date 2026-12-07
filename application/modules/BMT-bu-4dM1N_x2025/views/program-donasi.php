<!-- Semua JavaScript sudah dipindahkan ke sistem ES6+ modern -->

<!-- Program Donasi Admin Page -->
<div class="min-h-screen bg-gray-50" data-module="program-donasi" data-manager="ProgramManager">
    <!-- Main Content Container -->
    <div class="px-4 sm:px-6 lg:px-8 py-6">
        <div class="max-w-none space-y-6">

            <!-- Header Section -->
            <div class="bg-white rounded-lg p-6 border border-gray-200">
                <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between">
                    <div>
                        <h1 class="text-3xl font-bold text-gray-900 mb-2">Program Donasi</h1>
                        <p class="text-gray-600">Kelola dan pantau program donasi secara real-time</p>
                        <div class="flex items-center mt-3 space-x-4">
                            <div class="flex items-center text-sm text-gray-500">
                                <i class="fas fa-calendar mr-2"></i>
                                <span id="lastUpdate" data-info="last-update">Terakhir diperbarui: <?= indo_datetime() ?></span>
                            </div>
                        </div>
                    </div>
                    <div class="mt-4 lg:mt-0 flex flex-wrap gap-3">
                        <button id="refreshBtn" data-action="refresh-data" class="bg-gray-500 hover:bg-gray-600 text-white px-4 py-2 rounded-lg transition-all duration-200 flex items-center">
                            <i class="fas fa-sync-alt mr-2"></i>Refresh
                        </button>
                        <a id="addProgramLink" href="<?= base_url('set/program-donasi/create') ?>" class="bg-blue-500 hover:bg-blue-600 text-white px-4 py-2 rounded-lg transition-all duration-200 flex items-center">
                            <i class="fas fa-plus mr-2"></i>Tambah Program Donasi
                        </a>
                    </div>
                </div>
            </div>

            <!-- Stats Cards (match Dokumentasi gradient style) -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-5 gap-4" data-stats-container="program">
                <!-- Total Program -->
                <div class="bg-gradient-to-br from-blue-500 to-blue-600 rounded-lg shadow-lg p-4 text-white relative overflow-hidden" data-stat="total-programs">
                    <div class="absolute top-0 right-0 w-12 h-12 bg-white bg-opacity-10 rounded-full -translate-y-2 translate-x-2"></div>
                    <div class="relative z-10 text-center">
                        <div class="flex items-center justify-center mb-3">
                            <div class="w-10 h-10 rounded-full bg-white bg-opacity-20 flex items-center justify-center">
                                <i class="fas fa-heart text-lg"></i>
                            </div>
                        </div>
                        <p class="text-blue-100 text-xs font-medium mb-1">Total Program</p>
                        <p class="text-xl font-bold mb-2" id="totalProgramsCount" data-count="total-programs">0</p>
                        <p class="text-blue-200 text-[11px] flex items-center justify-center gap-1"><i class="fas fa-plus"></i><span data-info="new-programs">Loading...</span></p>
                    </div>
                </div>
                <!-- Program Aktif -->
                <div class="bg-gradient-to-br from-green-500 to-green-600 rounded-lg shadow-lg p-4 text-white relative overflow-hidden" data-stat="active-programs">
                    <div class="absolute top-0 right-0 w-12 h-12 bg-white bg-opacity-10 rounded-full -translate-y-2 translate-x-2"></div>
                    <div class="relative z-10 text-center">
                        <div class="flex items-center justify-center mb-3">
                            <div class="w-10 h-10 rounded-full bg-white bg-opacity-20 flex items-center justify-center">
                                <i class="fas fa-check-circle text-lg"></i>
                            </div>
                        </div>
                        <p class="text-green-100 text-xs font-medium mb-1">Program Aktif</p>
                        <p class="text-xl font-bold mb-2" id="activeProgramsCount" data-count="active-programs">0</p>
                        <p class="text-green-200 text-[11px] flex items-center justify-center gap-1"><i class="fas fa-arrow-up"></i><span data-status="program-health">Loading...</span></p>
                    </div>
                </div>
                <!-- Total Target -->
                <div class="bg-gradient-to-br from-purple-500 to-purple-600 rounded-lg shadow-lg p-4 text-white relative overflow-hidden" data-stat="total-target">
                    <div class="absolute top-0 right-0 w-12 h-12 bg-white bg-opacity-10 rounded-full -translate-y-2 translate-x-2"></div>
                    <div class="relative z-10 text-center">
                        <div class="flex items-center justify-center mb-3">
                            <div class="w-10 h-10 rounded-full bg-white bg-opacity-20 flex items-center justify-center">
                                <i class="fas fa-bullseye text-lg"></i>
                            </div>
                        </div>
                        <p class="text-purple-100 text-xs font-medium mb-1">Total Target</p>
                        <p class="text-xl font-bold mb-2" id="totalTarget" data-amount="total-target">Rp 0</p>
                        <p class="text-purple-200 text-[11px] flex items-center justify-center gap-1"><i class="fas fa-chart-line"></i><span data-info="target-desc">Loading...</span></p>
                    </div>
                </div>
                <!-- Terkumpul -->
                <div class="bg-gradient-to-br from-orange-500 to-orange-600 rounded-lg shadow-lg p-4 text-white relative overflow-hidden" data-stat="collected-amount">
                    <div class="absolute top-0 right-0 w-12 h-12 bg-white bg-opacity-10 rounded-full -translate-y-2 translate-x-2"></div>
                    <div class="relative z-10 text-center">
                        <div class="flex items-center justify-center mb-3">
                            <div class="w-10 h-10 rounded-full bg-white bg-opacity-20 flex items-center justify-center">
                                <i class="fas fa-coins text-lg"></i>
                            </div>
                        </div>
                        <p class="text-orange-100 text-xs font-medium mb-1">Terkumpul</p>
                        <p class="text-xl font-bold mb-2" id="totalCollectedAmount" data-amount="total-collected">Rp 0</p>
                        <p class="text-orange-200 text-[11px] flex items-center justify-center gap-1"><i class="fas fa-percentage"></i><span data-percentage="collection-rate">Loading...</span></p>
                    </div>
                </div>
                <!-- Program Selesai -->
                <div class="bg-gradient-to-br from-red-500 to-red-600 rounded-lg shadow-lg p-4 text-white relative overflow-hidden" data-stat="completed-programs">
                    <div class="absolute top-0 right-0 w-12 h-12 bg-white bg-opacity-10 rounded-full -translate-y-2 translate-x-2"></div>
                    <div class="relative z-10 text-center">
                        <div class="flex items-center justify-center mb-3">
                            <div class="w-10 h-10 rounded-full bg-white bg-opacity-20 flex items-center justify-center">
                                <i class="fas fa-check-double text-lg"></i>
                            </div>
                        </div>
                        <p class="text-red-100 text-xs font-medium mb-1">Program Selesai</p>
                        <p class="text-xl font-bold mb-2" id="completedProgramsCount" data-count="completed-programs">0</p>
                        <p class="text-red-200 text-[11px] flex items-center justify-center gap-1"><i class="fas fa-trophy"></i><span data-status="completion-status">Loading...</span></p>
                    </div>
                </div>
            </div>

            <!-- Filter & Search Section -->
            <div class="bg-white rounded-lg p-6 border border-gray-200" data-filter-container="program">
                <div class="flex flex-col lg:flex-row gap-4">
                    <!-- Live Search -->
                    <div class="flex-1">
                        <div class="relative">
                            <input type="text" id="liveSearch" data-filter="search"
                                   placeholder="Live search: judul program, target, status, dll..."
                                   class="w-full pl-10 pr-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all duration-200">
                            <i class="fas fa-search absolute left-3 top-1/2 transform -translate-y-1/2 text-gray-400"></i>
                        </div>
                    </div>

                    <!-- Status Filter -->
                    <div class="lg:w-48">
                        <select id="statusFilter" data-filter="status" class="w-full p-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                            <option value="">Semua Status</option>
                            <option value="Aktif">Aktif</option>
                            <option value="Nonaktif">Nonaktif</option>
                            <option value="Selesai">Selesai</option>
                        </select>
                    </div>

                    <!-- Beranda Filter -->
                    <div class="lg:w-48">
                        <select id="berandaFilter" data-filter="beranda" class="w-full p-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                            <option value="">Semua Program</option>
                            <option value="true">Tampil di Beranda</option>
                            <option value="false">Tidak Tampil</option>
                        </select>
                    </div>

                    <!-- Rows Per Page -->
                    <div class="lg:w-32">
                        <select id="rowsPerPage" data-setting="rows-per-page" class="w-full p-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                            <option value="5">5 baris</option>
                            <option value="10" selected>10 baris</option>
                            <option value="25">25 baris</option>
                            <option value="50">50 baris</option>
                        </select>
                    </div>

                    <!-- Clear Filter -->
                    <button id="clearFilters" data-action="clear-filters" class="px-4 py-3 border border-gray-300 rounded-lg hover:bg-gray-50 transition-colors">
                        <i class="fas fa-times mr-2"></i>Clear
                    </button>
                </div>
            </div>

            <!-- Data Table Section -->
            <div class="bg-white rounded-lg border border-gray-200 overflow-hidden" data-table-container="program">
                <div class="px-6 py-4 border-b border-gray-200">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="text-lg font-semibold text-gray-900">Daftar Program Donasi</h3>
                            <p class="text-sm text-gray-600 mt-1">Kelola dan pantau program donasi</p>
                        </div>
                        <div class="text-sm text-gray-500">
                            Menampilkan <span id="showingStart" data-info="showing-start">1</span>-<span id="showingEnd" data-info="showing-end">10</span> dari <span id="totalRows" data-info="total-rows">0</span> data
                        </div>
                    </div>
                </div>

                <!-- Table -->
                <div class="overflow-x-auto">
                    <table class="w-full" data-table="program">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-4 text-left text-xs font-medium text-gray-500 uppercase tracking-wider w-80">
                                    <button class="flex items-center space-x-1 hover:text-gray-700" data-sort="judul">
                                        <span>Judul</span>
                                        <i class="fas fa-sort text-gray-400"></i>
                                    </button>
                                </th>
                                <th class="px-6 py-4 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    <button class="flex items-center space-x-1 hover:text-gray-700" data-sort="donasi_terkumpul">
                                        <span>Donasi Terkumpul</span>
                                        <i class="fas fa-sort text-gray-400"></i>
                                    </button>
                                </th>
                                <th class="px-6 py-4 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    <button class="flex items-center space-x-1 hover:text-gray-700" data-sort="target_donasi">
                                        <span>Target Donasi</span>
                                        <i class="fas fa-sort text-gray-400"></i>
                                    </button>
                                </th>
                                <th class="px-6 py-4 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    <button class="flex items-center space-x-1 hover:text-gray-700" data-sort="persentase">
                                        <span>Persentase</span>
                                        <i class="fas fa-sort text-gray-400"></i>
                                    </button>
                                </th>
                                <th class="px-6 py-4 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    <button class="flex items-center space-x-1 hover:text-gray-700" data-sort="jumlah_donatur">
                                        <span>Jumlah Donatur</span>
                                        <i class="fas fa-sort text-gray-400"></i>
                                    </button>
                                </th>
                                <th class="px-6 py-4 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    <button class="flex items-center space-x-1 hover:text-gray-700" data-sort="tanggal_dibuat">
                                        <span>Tanggal Dibuat</span>
                                        <i class="fas fa-sort text-gray-400"></i>
                                    </button>
                                </th>
                                <th class="px-6 py-4 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    <button class="flex items-center space-x-1 hover:text-gray-700" data-sort="status">
                                        <span>Status</span>
                                        <i class="fas fa-sort text-gray-400"></i>
                                    </button>
                                </th>
                                <th class="px-6 py-4 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="programTableBody" class="bg-white divide-y divide-gray-200" data-table-body="program">
                            <!-- Data akan diload oleh JavaScript -->
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <div class="bg-gray-50 px-6 py-4 border-t border-gray-200" data-pagination-container="program">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center space-x-2">
                            <button id="prevPage" data-action="prev-page" class="px-3 py-2 border border-gray-300 rounded-md text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 disabled:opacity-50 disabled:cursor-not-allowed">
                                <i class="fas fa-chevron-left mr-1"></i>Previous
                            </button>
                            <div id="pagination" class="flex space-x-1" data-pagination="buttons">
                                <!-- Pagination buttons akan diload oleh JavaScript -->
                            </div>
                            <button id="nextPage" data-action="next-page" class="px-3 py-2 border border-gray-300 rounded-md text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 disabled:opacity-50 disabled:cursor-not-allowed">
                                Next<i class="fas fa-chevron-right ml-1"></i>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Inline style block removed for CSP compliance & simplified design -->

<!-- Modal CRUD dihapus: gunakan halaman terpisah (create/edit/detail) -->

