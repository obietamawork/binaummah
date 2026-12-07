<!-- Semua JavaScript sudah dipindahkan ke sistem ES6+ modern -->

<style>
    /* Improve table responsiveness */
    .table-responsive {
        min-width: 100%;
        overflow-x: auto;
    }

    @media (max-width: 768px) {
        .table-responsive table {
            font-size: 0.875rem;
        }

        .table-responsive th,
        .table-responsive td {
            padding: 0.5rem 0.75rem;
        }
    }

    /* Tab content transition */
    .tab-content {
        display: block;
    }

    .tab-content.hidden {
        display: none;
    }

    /* Tab button styles */
    .tab-button.active {
        color: #2563eb !important;
        border-bottom-color: #2563eb !important;
    }

    /* Disabled button styles */
    button:disabled {
        cursor: not-allowed !important;
        opacity: 0.5 !important;
        background-color: #f3f4f6 !important;
        color: #9ca3af !important;
    }

    button:disabled:hover {
        background-color: #f3f4f6 !important;
        color: #9ca3af !important;
    }

    /* Custom date range toggle */
    .custom-date-transition {
        transition: all 0.3s ease-in-out;
    }

    /* Status badge styles */
    .status-badge {
        @apply px-2 py-1 text-xs font-semibold rounded-full;
    }

    .status-berhasil {
        @apply bg-green-100 text-green-800;
    }

    .status-pending {
        @apply bg-yellow-100 text-yellow-800;
    }

    .status-gagal {
        @apply bg-red-100 text-red-800;
    }

    .status-aktif {
        @apply bg-blue-100 text-blue-800;
    }

    .status-tidak-aktif {
        @apply bg-gray-100 text-gray-800;
    }

    .status-nonaktif {
        @apply bg-gray-100 text-gray-800;
    }

    .status-selesai {
        @apply bg-green-100 text-green-800;
    }

    /* Progress bar styles */
    .progress-bar {
        width: 100%;
        height: 8px;
        background-color: #e5e7eb;
        border-radius: 4px;
        overflow: hidden;
    }

    .progress-fill {
        height: 100%;
        background: linear-gradient(90deg, #3b82f6, #1d4ed8);
        border-radius: 4px;
        transition: width 0.3s ease;
    }

    /* Status badges */
    .status-badge {
        display: inline-flex;
        align-items: center;
        padding: 0.25rem 0.5rem;
        border-radius: 0.375rem;
        font-size: 0.75rem;
        font-weight: 500;
        text-transform: uppercase;
        letter-spacing: 0.05em;
    }

    .status-verified, .status-success, .status-aktif {
        background-color: #dcfce7;
        color: #166534;
    }

    .status-pending {
        background-color: #fef3c7;
        color: #92400e;
    }

    .status-selesai {
        background-color: #dbeafe;
        color: #1e40af;
    }

    .status-failed, .status-rejected {
        background-color: #fee2e2;
        color: #991b1b;
    }

    /* Category badges */
    .category-badge {
        @apply px-2 py-1 text-xs font-medium rounded-full;
    }

    .category-pendidikan {
        @apply bg-blue-100 text-blue-800;
    }

    .category-kesehatan {
        @apply bg-green-100 text-green-800;
    }

    .category-sosial {
        @apply bg-purple-100 text-purple-800;
    }

    .category-infrastruktur {
        @apply bg-orange-100 text-orange-800;
    }
</style>

<!-- Laporan Admin Page -->
<div class="min-h-screen bg-gray-50" data-module="laporan" data-manager="LaporanManager">
    <!-- Main Content Container -->
    <div class="px-3 sm:px-4 md:px-6 lg:px-8 py-4 sm:py-6">
        <div class="max-w-none space-y-4 sm:space-y-6">
            <!-- Header Section -->
            <div class="bg-white shadow rounded-lg">
                <div class="px-4 py-5 sm:px-6 lg:px-8">
                    <div class="flex flex-col space-y-4">
                        <!-- Title Row -->
                        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between space-y-4 sm:space-y-0">
                            <div class="flex-1 min-w-0">
                                <h1 class="text-xl sm:text-2xl font-bold text-gray-900 truncate">Laporan & Analisis</h1>
                                <p class="mt-1 text-sm text-gray-600">Analisis komprehensif data sistem Bina Ummah</p>
                            </div>
                            <button id="refreshData" class="w-full sm:w-auto inline-flex items-center justify-center px-3 py-2 border border-transparent text-sm leading-4 font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 transition-colors duration-200 min-w-0">
                                <i class="fas fa-sync-alt mr-1 sm:mr-2 text-xs sm:text-sm"></i>
                                <span class="text-xs sm:text-sm">Refresh</span>
                            </button>
                        </div>

                        <!-- Global Date Range Filter -->
                        <div class="border-t pt-4">
                            <form id="reportFilterForm" class="space-y-4">
                                <div class="flex flex-col lg:flex-row items-center justify-center space-y-4 lg:space-y-0 lg:space-x-4">
                                    <div class="flex flex-col sm:flex-row items-center justify-center space-y-3 sm:space-y-0 sm:space-x-3">
                                        <!-- Quick Period Dropdown -->
                                        <div class="relative">
                                            <select id="quickPeriod" name="quick_period" class="w-full sm:w-40 px-3 py-2 border border-gray-300 rounded-md text-sm focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500 bg-white">
                                                <option value="">Pilih Periode</option>
                                                <option value="today">Hari Ini</option>
                                                <option value="week">7 Hari Terakhir</option>
                                                <option value="month">Bulan Ini</option>
                                                <option value="year">Tahun Ini</option>
                                                <option value="custom">Custom Range</option>
                                            </select>
                                        </div>

                                        <!-- Custom Date Range -->
                                        <div id="customDateRange" class="hidden flex flex-col sm:flex-row space-y-2 sm:space-y-0 sm:space-x-2">
                                            <div class="relative">
                                                <input type="date" id="startDate" name="start_date" class="w-full sm:w-40 px-3 py-2 border border-gray-300 rounded-md text-sm focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500" aria-label="Dari Tanggal">
                                            </div>
                                            <span class="flex items-center justify-center mx-1 sm:mx-2 text-gray-400 text-xl leading-none select-none">———</span>
                                            <div class="relative">
                                                <input type="date" id="endDate" name="end_date" class="w-full sm:w-40 px-3 py-2 border border-gray-300 rounded-md text-sm focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500" aria-label="Sampai Tanggal">
                                            </div>
                                        </div>

                                        <!-- Action Buttons (Reset only; filters auto-apply) -->
                                        <div class="flex items-end space-x-2">
                                            <button type="button" class="reset-filters px-4 py-2 bg-gray-500 text-white text-sm font-medium rounded-md hover:bg-gray-600 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-gray-500 transition-colors duration-200">
                                                <i class="fas fa-refresh mr-1"></i>
                                                Reset
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Tab Navigation -->
            <div class="bg-white shadow rounded-lg overflow-hidden">
                <div class="border-b border-gray-200">
                    <nav class="report-tabs -mb-px flex overflow-x-auto tab-nav px-2 sm:px-4 md:px-6" aria-label="Tabs">
                        <button class="tab-button active border-blue-500 text-blue-600 whitespace-nowrap py-2 sm:py-3 md:py-4 px-2 sm:px-3 md:px-4 border-b-2 font-medium text-xs sm:text-sm transition-colors duration-200 flex items-center flex-shrink-0 min-w-max" data-tab="donasi">
                            <i class="fas fa-heart mr-1 sm:mr-2 text-xs sm:text-sm"></i>
                            <span class="block sm:inline">Data Donasi</span>
                        </button>
                        <button class="tab-button border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 whitespace-nowrap py-2 sm:py-3 md:py-4 px-2 sm:px-3 md:px-4 border-b-2 font-medium text-xs sm:text-sm transition-colors duration-200 flex items-center flex-shrink-0 min-w-max" data-tab="qris">
                            <i class="fas fa-qrcode mr-1 sm:mr-2 text-xs sm:text-sm"></i>
                            <span class="block sm:inline">QRIS Dinamis Log</span>
                        </button>
                        <button class="tab-button border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 whitespace-nowrap py-2 sm:py-3 md:py-4 px-2 sm:px-3 md:px-4 border-b-2 font-medium text-xs sm:text-sm transition-colors duration-200 flex items-center flex-shrink-0 min-w-max" data-tab="program">
                            <i class="fas fa-project-diagram mr-1 sm:mr-2 text-xs sm:text-sm"></i>
                            <span class="block sm:inline">Program Donasi</span>
                        </button>
                    </nav>
                </div>

                <!-- Tab Content -->
                <div class="p-3 sm:p-4 md:p-6">

                    <!-- Data Donasi Tab -->
                    <div id="donasi-tab" class="tab-content" data-tab="donasi">
                        <div class="space-y-6">
                            <!-- Tab Header with Filters -->
                            <div class="flex flex-col space-y-4">
                                <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between space-y-4 lg:space-y-0">
                                    <h2 class="text-lg font-semibold text-gray-900">Data Donasi</h2>
                                </div>

                                <!-- Filters Section -->
                                <div class="bg-gray-50 rounded-lg p-4 border border-gray-200">
                                    <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between space-y-3 sm:space-y-0 sm:space-x-4">
                                        <!-- Filter Controls -->
                                        <div class="flex flex-col sm:flex-row space-y-3 sm:space-y-0 sm:space-x-3">
                                            <div class="relative">
                                                <label for="donasiStatusFilter" class="block text-xs text-gray-500 mb-1">Status</label>
                                                <select id="donasiStatusFilter" class="w-full sm:w-40 px-3 py-2 border border-gray-300 rounded-md text-sm focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500 bg-white">
                                                    <option value="">Semua Status</option>
                                                    <option value="berhasil">Berhasil</option>
                                                    <option value="menunggu">Menunggu</option>
                                                    <option value="gagal">Gagal</option>
                                                </select>
                                            </div>
                                            <div class="relative">
                                                <label for="donasiMetodeFilter" class="block text-xs text-gray-500 mb-1">Metode Pembayaran</label>
                                                <select id="donasiMetodeFilter" class="w-full sm:w-44 px-3 py-2 border border-gray-300 rounded-md text-sm focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500 bg-white">
                                                    <option value="">Semua Metode</option>
                                                </select>
                                            </div>
                                        </div>

                                        <!-- Export Buttons: PDF + Excel + CSV -->
                                        <div class="flex flex-col sm:flex-row space-y-2 sm:space-y-0 sm:space-x-2">
                                            <button id="exportDonasiPDF" disabled class="px-3 py-2 border border-gray-300 rounded-md text-sm font-medium text-gray-400 bg-gray-100 cursor-not-allowed opacity-50 flex items-center justify-center">
                                                <i class="fas fa-file-pdf mr-2 text-gray-400"></i>
                                                Export PDF
                                            </button>
                                            <button id="exportDonasiExcel" disabled class="px-3 py-2 border border-gray-300 rounded-md text-sm font-medium text-gray-400 bg-gray-100 cursor-not-allowed opacity-50 flex items-center justify-center">
                                                <i class="fas fa-file-excel mr-2 text-gray-400"></i>
                                                Export Excel
                                            </button>
                                            <button id="exportDonasiCSV" disabled class="px-3 py-2 border border-gray-300 rounded-md text-sm font-medium text-gray-400 bg-gray-100 cursor-not-allowed opacity-50 flex items-center justify-center">
                                                <i class="fas fa-file-alt mr-2 text-gray-400"></i>
                                                Export CSV
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Summary Cards -->
                            <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                                <div class="bg-gradient-to-br from-blue-500 to-blue-600 rounded-lg shadow-lg p-4 text-white relative overflow-hidden">
                                    <div class="absolute top-0 right-0 w-12 h-12 bg-white bg-opacity-10 rounded-full -translate-y-2 translate-x-2"></div>
                                    <div class="relative z-10">
                                        <div class="flex items-center justify-center mb-3">
                                            <div class="w-10 h-10 rounded-full bg-white bg-opacity-20 flex items-center justify-center">
                                                <i class="fas fa-hand-holding-heart text-lg"></i>
                                            </div>
                                        </div>
                                        <p class="text-blue-100 text-xs font-medium mb-1 text-center">Total Donasi</p>
                                        <p class="text-xl font-bold mb-2 text-center" id="totalDonasi">Rp 125.000.000</p>
                                        <p class="text-blue-200 text-xs text-center">
                                            <i class="fas fa-arrow-up mr-1"></i>
                                            Volume tertinggi
                                        </p>
                                    </div>
                                </div>
                                <div class="bg-gradient-to-br from-green-500 to-green-600 rounded-lg shadow-lg p-4 text-white relative overflow-hidden">
                                    <div class="absolute top-0 right-0 w-12 h-12 bg-white bg-opacity-10 rounded-full -translate-y-2 translate-x-2"></div>
                                    <div class="relative z-10">
                                        <div class="flex items-center justify-center mb-3">
                                            <div class="w-10 h-10 rounded-full bg-white bg-opacity-20 flex items-center justify-center">
                                                <i class="fas fa-users text-lg"></i>
                                            </div>
                                        </div>
                                        <p class="text-green-100 text-xs font-medium mb-1 text-center">Total Donatur</p>
                                        <p class="text-xl font-bold mb-2 text-center" id="totalDonatur">1.250</p>
                                        <p class="text-green-200 text-xs text-center">
                                            <i class="fas fa-heart mr-1"></i>
                                            Orang dermawan
                                        </p>
                                    </div>
                                </div>
                                <div class="bg-gradient-to-br from-purple-500 to-purple-600 rounded-lg shadow-lg p-4 text-white relative overflow-hidden">
                                    <div class="absolute top-0 right-0 w-12 h-12 bg-white bg-opacity-10 rounded-full -translate-y-2 translate-x-2"></div>
                                    <div class="relative z-10">
                                        <div class="flex items-center justify-center mb-3">
                                            <div class="w-10 h-10 rounded-full bg-white bg-opacity-20 flex items-center justify-center">
                                                <i class="fas fa-chart-line text-lg"></i>
                                            </div>
                                        </div>
                                        <p class="text-purple-100 text-xs font-medium mb-1 text-center">Rata-rata</p>
                                        <p class="text-xl font-bold mb-2 text-center" id="avgDonasi">Rp 100.000</p>
                                        <p class="text-purple-200 text-xs text-center">
                                            <i class="fas fa-calculator mr-1"></i>
                                            Per donatur
                                        </p>
                                    </div>
                                </div>
                                <div class="bg-gradient-to-br from-orange-500 to-orange-600 rounded-lg shadow-lg p-4 text-white relative overflow-hidden">
                                    <div class="absolute top-0 right-0 w-12 h-12 bg-white bg-opacity-10 rounded-full -translate-y-2 translate-x-2"></div>
                                    <div class="relative z-10">
                                        <div class="flex items-center justify-center mb-3">
                                            <div class="w-10 h-10 rounded-full bg-white bg-opacity-20 flex items-center justify-center">
                                                <i class="fas fa-trophy text-lg"></i>
                                            </div>
                                        </div>
                                        <p class="text-orange-100 text-xs font-medium mb-1 text-center">Tertinggi</p>
                                        <p class="text-xl font-bold mb-2 text-center" id="maxDonasi">Rp 2.500.000</p>
                                        <p class="text-orange-200 text-xs text-center">
                                            <i class="fas fa-star mr-1"></i>
                                            Donasi terbesar
                                        </p>
                                    </div>
                                </div>
                            </div>

                            <!-- Data Table -->
                            <div class="bg-white border border-gray-200 rounded-lg overflow-hidden">
                                <div class="px-4 sm:px-6 py-4 border-b border-gray-200">
                                    <div class="flex items-center justify-between">
                                        <h3 class="text-base sm:text-lg font-medium text-gray-900">Daftar Transaksi Donasi</h3>
                                        <p class="text-sm text-gray-600">Kelola dan verifikasi transaksi donasi</p>
                                    </div>
                                </div>
                                <div class="table-responsive">
                                    <table class="min-w-full divide-y divide-gray-200" id="donasiTable">
                                        <thead class="bg-gray-50">
                                            <tr>
                                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                                    <button class="flex items-center space-x-1 hover:text-gray-700" data-sort="ref">
                                                        <span>No Referensi</span>
                                                        <i class="fas fa-sort text-gray-400"></i>
                                                    </button>
                                                </th>
                                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                                    <button class="flex items-center space-x-1 hover:text-gray-700" data-sort="donor">
                                                        <span>Donatur</span>
                                                        <i class="fas fa-sort text-gray-400"></i>
                                                    </button>
                                                </th>
                                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                                    <button class="flex items-center space-x-1 hover:text-gray-700" data-sort="amount">
                                                        <span>Jumlah</span>
                                                        <i class="fas fa-sort text-gray-400"></i>
                                                    </button>
                                                </th>
                                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                                    <button class="flex items-center space-x-1 hover:text-gray-700" data-sort="program">
                                                        <span>Program</span>
                                                        <i class="fas fa-sort text-gray-400"></i>
                                                    </button>
                                                </th>
                                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                                    <button class="flex items-center space-x-1 hover:text-gray-700" data-sort="status">
                                                        <span>Status</span>
                                                        <i class="fas fa-sort text-gray-400"></i>
                                                    </button>
                                                </th>
                                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                                    <button class="flex items-center space-x-1 hover:text-gray-700" data-sort="created_at">
                                                        <span>Tanggal</span>
                                                        <i class="fas fa-sort text-gray-400"></i>
                                                    </button>
                                                </th>
                                            </tr>
                                        </thead>
                                        <tbody class="bg-white divide-y divide-gray-200" id="donasiTableBody">
                                            <!-- Data akan diload oleh JavaScript -->
                                        </tbody>
                                    </table>
                                </div>

                                <!-- Pagination -->
                                <div class="bg-gray-50 px-6 py-4 border-t border-gray-200">
                                    <div class="flex items-center justify-between">
                                        <div class="flex items-center space-x-2">
                                            <button id="prevPageDonasi" class="px-3 py-2 border border-gray-300 rounded-md text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 disabled:opacity-50 disabled:cursor-not-allowed">
                                                <i class="fas fa-chevron-left mr-1"></i>Sebelumnya
                                            </button>
                                            <div id="paginationDonasi" class="flex space-x-1">
                                                <!-- Pagination buttons akan diload oleh JavaScript -->
                                            </div>
                                            <button id="nextPageDonasi" class="px-3 py-2 border border-gray-300 rounded-md text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 disabled:opacity-50 disabled:cursor-not-allowed">
                                                Selanjutnya<i class="fas fa-chevron-right ml-1"></i>
                                            </button>
                                        </div>
                                        <div class="text-sm text-gray-500">
                                            Menampilkan <span id="showingStartDonasi">1</span>-<span id="showingEndDonasi">10</span> dari <span id="totalRowsDonasi">0</span> data
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- QRIS Log Tab -->
                    <div id="qris-tab" class="tab-content hidden" data-tab="qris">
                        <div class="space-y-6">
                            <!-- Tab Header with Filters -->
                            <div class="flex flex-col space-y-4">
                                <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between space-y-4 lg:space-y-0">
                                    <h2 class="text-lg font-semibold text-gray-900">QRIS Log MIDTRANS</h2>
                                </div>

                                <!-- Filters Section -->
                                <div class="bg-gray-50 rounded-lg p-4 border border-gray-200">
                                    <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between space-y-3 sm:space-y-0 sm:space-x-4">
                                        <!-- Filter Controls -->
                                        <div class="flex flex-col sm:flex-row space-y-3 sm:space-y-0 sm:space-x-3">
                                            <div class="relative">
                                                <label for="qrisStatusFilter" class="block text-xs text-gray-500 mb-1">Status Transaksi</label>
                                                <select id="qrisStatusFilter" class="w-full sm:w-40 px-3 py-2 border border-gray-300 rounded-md text-sm focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500 bg-white">
                                                    <option value="">Semua Status</option>
                                                    <option value="Success">Success</option>
                                                    <option value="Pending">Pending</option>
                                                    <option value="Failed">Failed</option>
                                                </select>
                                            </div>
                                        </div>

                                        <!-- Export Buttons -->
                                        <div class="flex flex-col sm:flex-row space-y-2 sm:space-y-0 sm:space-x-2">
                                            <button id="exportQrisPDF" disabled class="px-3 py-2 border border-gray-300 rounded-md text-sm font-medium text-gray-400 bg-gray-100 cursor-not-allowed opacity-50 flex items-center justify-center">
                                                <i class="fas fa-file-pdf mr-2 text-gray-400"></i>
                                                Export PDF
                                            </button>
                                            <button id="exportQrisExcel" disabled class="px-3 py-2 border border-gray-300 rounded-md text-sm font-medium text-gray-400 bg-gray-100 cursor-not-allowed opacity-50 flex items-center justify-center">
                                                <i class="fas fa-file-excel mr-2 text-gray-400"></i>
                                                Export Excel
                                            </button>
                                            <button id="exportQrisCSV" disabled class="px-3 py-2 border border-gray-300 rounded-md text-sm font-medium text-gray-400 bg-gray-100 cursor-not-allowed opacity-50 flex items-center justify-center">
                                                <i class="fas fa-file-alt mr-2 text-gray-400"></i>
                                                Export CSV
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Summary Cards -->
                            <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                                <div class="bg-gradient-to-br from-green-500 to-green-600 rounded-lg shadow-lg p-4 text-white relative overflow-hidden">
                                    <div class="absolute top-0 right-0 w-12 h-12 bg-white bg-opacity-10 rounded-full -translate-y-2 translate-x-2"></div>
                                    <div class="relative z-10">
                                        <div class="flex items-center justify-center mb-3">
                                            <div class="w-10 h-10 rounded-full bg-white bg-opacity-20 flex items-center justify-center">
                                                <i class="fas fa-check-circle text-lg"></i>
                                            </div>
                                        </div>
                                        <p class="text-green-100 text-xs font-medium mb-1 text-center">Transaksi Berhasil</p>
                                        <p class="text-xl font-bold mb-2 text-center" id="qrisSuccessCount">850</p>
                                        <p class="text-green-200 text-xs text-center">
                                            <i class="fas fa-arrow-up mr-1"></i>
                                            Success rate tinggi
                                        </p>
                                    </div>
                                </div>
                                <div class="bg-gradient-to-br from-blue-500 to-blue-600 rounded-lg shadow-lg p-4 text-white relative overflow-hidden">
                                    <div class="absolute top-0 right-0 w-12 h-12 bg-white bg-opacity-10 rounded-full -translate-y-2 translate-x-2"></div>
                                    <div class="relative z-10">
                                        <div class="flex items-center justify-center mb-3">
                                            <div class="w-10 h-10 rounded-full bg-white bg-opacity-20 flex items-center justify-center">
                                                <i class="fas fa-money-bill-wave text-lg"></i>
                                            </div>
                                        </div>
                                        <p class="text-blue-100 text-xs font-medium mb-1 text-center">Total Volume</p>
                                        <p class="text-xl font-bold mb-2 text-center" id="qrisTotalAmount">Rp 45.750.000</p>
                                        <p class="text-blue-200 text-xs text-center">
                                            <i class="fas fa-qrcode mr-1"></i>
                                            Via QRIS
                                        </p>
                                    </div>
                                </div>
                                <div class="bg-gradient-to-br from-orange-500 to-orange-600 rounded-lg shadow-lg p-4 text-white relative overflow-hidden">
                                    <div class="absolute top-0 right-0 w-12 h-12 bg-white bg-opacity-10 rounded-full -translate-y-2 translate-x-2"></div>
                                    <div class="relative z-10">
                                        <div class="flex items-center justify-center mb-3">
                                            <div class="w-10 h-10 rounded-full bg-white bg-opacity-20 flex items-center justify-center">
                                                <i class="fas fa-clock text-lg"></i>
                                            </div>
                                        </div>
                                        <p class="text-orange-100 text-xs font-medium mb-1 text-center">Pending</p>
                                        <p class="text-xl font-bold mb-2 text-center" id="qrisPendingCount">15</p>
                                        <p class="text-orange-200 text-xs text-center">
                                            <i class="fas fa-hourglass-half mr-1"></i>
                                            Menunggu konfirmasi
                                        </p>
                                    </div>
                                </div>
                                <div class="bg-gradient-to-br from-red-500 to-red-600 rounded-lg shadow-lg p-4 text-white relative overflow-hidden">
                                    <div class="absolute top-0 right-0 w-12 h-12 bg-white bg-opacity-10 rounded-full -translate-y-2 translate-x-2"></div>
                                    <div class="relative z-10">
                                        <div class="flex items-center justify-center mb-3">
                                            <div class="w-10 h-10 rounded-full bg-white bg-opacity-20 flex items-center justify-center">
                                                <i class="fas fa-times-circle text-lg"></i>
                                            </div>
                                        </div>
                                        <p class="text-red-100 text-xs font-medium mb-1 text-center">Gagal</p>
                                        <p class="text-xl font-bold mb-2 text-center" id="qrisFailedCount">8</p>
                                        <p class="text-red-200 text-xs text-center">
                                            <i class="fas fa-exclamation-triangle mr-1"></i>
                                            Transaksi gagal
                                        </p>
                                    </div>
                                </div>
                            </div>

                            <!-- Data Table -->
                            <div class="bg-white border border-gray-200 rounded-lg overflow-hidden">
                                <div class="px-4 sm:px-6 py-4 border-b border-gray-200">
                                    <div class="flex items-center justify-between">
                                        <h3 class="text-base sm:text-lg font-medium text-gray-900">Log Transaksi QRIS</h3>
                                        <div class="flex items-center space-x-2 text-sm text-gray-600">
                                            <span>Total: <span id="totalQRISRecords" class="font-semibold">0</span> transaksi</span>
                                        </div>
                                    </div>
                                </div>
                                <div class="table-responsive">
                                    <table class="min-w-full divide-y divide-gray-200" id="qrisTable">
                                        <thead class="bg-gray-50">
                                            <tr>
                                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider cursor-pointer hover:bg-gray-100" data-sort="transaction_id">
                                                    <div class="flex items-center space-x-1">
                                                        <span>ID Transaksi</span>
                                                        <i class="fas fa-sort text-gray-400"></i>
                                                    </div>
                                                </th>
                                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider cursor-pointer hover:bg-gray-100" data-sort="timestamp">
                                                    <div class="flex items-center space-x-1">
                                                        <span>Waktu</span>
                                                        <i class="fas fa-sort text-gray-400"></i>
                                                    </div>
                                                </th>
                                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Donatur</th>
                                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Program</th>
                                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider cursor-pointer hover:bg-gray-100" data-sort="amount">
                                                    <div class="flex items-center space-x-1">
                                                        <span>Jumlah</span>
                                                        <i class="fas fa-sort text-gray-400"></i>
                                                    </div>
                                                </th>
                                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>

                                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Aksi</th>
                                            </tr>
                                        </thead>
                                        <tbody class="bg-white divide-y divide-gray-200" id="qrisTableBody">
                                            <!-- Data akan dimuat oleh JavaScript -->
                                        </tbody>
                                    </table>
                                </div>

                                <!-- Pagination -->
                                <div class="bg-white px-4 py-3 border-t border-gray-200 sm:px-6">
                                    <div class="flex items-center justify-between">
                                        <div class="flex items-center text-sm text-gray-700">
                                            <span>Menampilkan</span>
                                            <select id="itemsPerPageQRIS" class="mx-2 border border-gray-300 rounded px-2 py-1 text-sm">
                                                <option value="10">10</option>
                                                <option value="25" selected>25</option>
                                                <option value="50">50</option>
                                                <option value="100">100</option>
                                            </select>
                                            <span>dari <span id="totalItemsTextQRIS">0</span> transaksi</span>
                                        </div>
                                        <div class="flex items-center space-x-2">
                                            <button id="prevPageQRIS" class="px-3 py-1 text-sm border border-gray-300 rounded hover:bg-gray-50 disabled:opacity-50 disabled:cursor-not-allowed">
                                                Sebelumnya
                                            </button>
                                            <div id="pageNumbersQRIS" class="flex items-center space-x-1">
                                                <!-- Page numbers akan diisi oleh JavaScript -->
                                            </div>
                                            <button id="nextPageQRIS" class="px-3 py-1 text-sm border border-gray-300 rounded hover:bg-gray-50 disabled:opacity-50 disabled:cursor-not-allowed">
                                                Selanjutnya
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Program Donasi Tab -->
                    <div id="program-tab" class="tab-content hidden" data-tab="program">
                        <div class="space-y-6">
                            <!-- Tab Header with Filters -->
                            <div class="flex flex-col space-y-4">
                                <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between space-y-4 lg:space-y-0">
                                    <h2 class="text-lg font-semibold text-gray-900">Program Donasi</h2>
                                </div>

                                <!-- Filters Section -->
                                <div class="bg-gray-50 rounded-lg p-4 border border-gray-200">
                                    <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between space-y-3 sm:space-y-0 sm:space-x-4">
                                        <!-- Filter Controls -->
                                        <div class="flex flex-col sm:flex-row space-y-3 sm:space-y-0 sm:space-x-3">
                                            <div class="relative">
                                                <label for="programStatusFilter" class="block text-xs text-gray-500 mb-1">Status Program</label>
                                                <select id="programStatusFilter" class="w-full sm:w-40 px-3 py-2 border border-gray-300 rounded-md text-sm focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500 bg-white">
                                                    <option value="all">Semua Status</option>
                                                    <option value="aktif">Aktif</option>
                                                    <option value="nonaktif">Tidak Aktif</option>
                                                    <option value="selesai">Selesai</option>
                                                </select>
                                            </div>
                                            <div class="relative">
                                                <label for="programKategoriFilter" class="block text-xs text-gray-500 mb-1">Kategori Program</label>
                                                <select id="programKategoriFilter" class="w-full sm:w-44 px-3 py-2 border border-gray-300 rounded-md text-sm focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500 bg-white">
                                                    <option value="all">Semua Kategori</option>
                                                    <option value="Pendidikan">Pendidikan</option>
                                                    <option value="Kesehatan">Kesehatan</option>
                                                    <option value="Sosial">Sosial</option>
                                                    <option value="Infrastruktur">Infrastruktur</option>
                                                </select>
                                            </div>
                                        </div>

                                        <!-- Export Buttons: PDF + Excel + CSV -->
                                        <div class="flex flex-col sm:flex-row space-y-2 sm:space-y-0 sm:space-x-2">
                                            <button id="exportProgramPDF" disabled class="px-3 py-2 border border-gray-300 rounded-md text-sm font-medium text-gray-400 bg-gray-100 cursor-not-allowed opacity-50 flex items-center justify-center">
                                                <i class="fas fa-file-pdf mr-2 text-gray-400"></i>
                                                Export PDF
                                            </button>
                                            <button id="exportProgramExcel" disabled class="px-3 py-2 border border-gray-300 rounded-md text-sm font-medium text-gray-400 bg-gray-100 cursor-not-allowed opacity-50 flex items-center justify-center">
                                                <i class="fas fa-file-excel mr-2 text-gray-400"></i>
                                                Export Excel
                                            </button>
                                            <button id="exportProgramCSV" disabled class="px-3 py-2 border border-gray-300 rounded-md text-sm font-medium text-gray-400 bg-gray-100 cursor-not-allowed opacity-50 flex items-center justify-center">
                                                <i class="fas fa-file-alt mr-2 text-gray-400"></i>
                                                Export CSV
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Summary Cards -->
                            <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                                <div class="bg-gradient-to-br from-blue-500 to-blue-600 rounded-lg shadow-lg p-4 text-white relative overflow-hidden">
                                    <div class="absolute top-0 right-0 w-12 h-12 bg-white bg-opacity-10 rounded-full -translate-y-2 translate-x-2"></div>
                                    <div class="relative z-10">
                                        <div class="flex items-center justify-center mb-3">
                                            <div class="w-10 h-10 rounded-full bg-white bg-opacity-20 flex items-center justify-center">
                                                <i class="fas fa-heart text-lg"></i>
                                            </div>
                                        </div>
                                        <p class="text-blue-100 text-xs font-medium mb-1 text-center">Total Program</p>
                                        <p class="text-xl font-bold mb-2 text-center" id="totalPrograms">8</p>
                                        <p class="text-blue-200 text-xs text-center">
                                            <i class="fas fa-plus mr-1"></i>
                                            Program aktif
                                        </p>
                                    </div>
                                </div>
                                <div class="bg-gradient-to-br from-green-500 to-green-600 rounded-lg shadow-lg p-4 text-white relative overflow-hidden">
                                    <div class="absolute top-0 right-0 w-12 h-12 bg-white bg-opacity-10 rounded-full -translate-y-2 translate-x-2"></div>
                                    <div class="relative z-10">
                                        <div class="flex items-center justify-center mb-3">
                                            <div class="w-10 h-10 rounded-full bg-white bg-opacity-20 flex items-center justify-center">
                                                <i class="fas fa-money-bill-wave text-lg"></i>
                                            </div>
                                        </div>
                                        <p class="text-green-100 text-xs font-medium mb-1 text-center">Total Terkumpul</p>
                                        <p class="text-xl font-bold mb-2 text-center" id="programTotalFunds">Rp 89.500.000</p>
                                        <p class="text-green-200 text-xs text-center">
                                            <i class="fas fa-arrow-up mr-1"></i>
                                            Dana terhimpun
                                        </p>
                                    </div>
                                </div>
                                <div class="bg-gradient-to-br from-purple-500 to-purple-600 rounded-lg shadow-lg p-4 text-white relative overflow-hidden">
                                    <div class="absolute top-0 right-0 w-12 h-12 bg-white bg-opacity-10 rounded-full -translate-y-2 translate-x-2"></div>
                                    <div class="relative z-10">
                                        <div class="flex items-center justify-center mb-3">
                                            <div class="w-10 h-10 rounded-full bg-white bg-opacity-20 flex items-center justify-center">
                                                <i class="fas fa-users text-lg"></i>
                                            </div>
                                        </div>
                                        <p class="text-purple-100 text-xs font-medium mb-1 text-center">Total Transaksi Donasi</p>
                                        <p class="text-xl font-bold mb-2 text-center" id="programBeneficiaries">2.150</p>
                                        <p class="text-purple-200 text-xs text-center">
                                            <i class="fas fa-handshake mr-1"></i>
                                            Transaksi tercatat
                                        </p>
                                    </div>
                                </div>
                                <div class="bg-gradient-to-br from-orange-500 to-orange-600 rounded-lg shadow-lg p-4 text-white relative overflow-hidden">
                                    <div class="absolute top-0 right-0 w-12 h-12 bg-white bg-opacity-10 rounded-full -translate-y-2 translate-x-2"></div>
                                    <div class="relative z-10">
                                        <div class="flex items-center justify-center mb-3">
                                            <div class="w-10 h-10 rounded-full bg-white bg-opacity-20 flex items-center justify-center">
                                                <i class="fas fa-chart-pie text-lg"></i>
                                            </div>
                                        </div>
                                        <p class="text-orange-100 text-xs font-medium mb-1 text-center">Progress Rata-rata</p>
                                        <p class="text-xl font-bold mb-2 text-center" id="programAvgProgress">75%</p>
                                        <p class="text-orange-200 text-xs text-center">
                                            <i class="fas fa-percentage mr-1"></i>
                                            Target tercapai
                                        </p>
                                    </div>
                                </div>
                            </div>

                            <!-- Data Table -->
                            <div class="bg-white border border-gray-200 rounded-lg overflow-hidden">
                                <div class="px-4 sm:px-6 py-4 border-b border-gray-200">
                                    <div class="flex items-center justify-between">
                                        <div>
                                            <h3 class="text-base sm:text-lg font-medium text-gray-900">Daftar Program Donasi</h3>
                                            <p class="text-sm text-gray-600 mt-1">Kelola dan pantau program donasi</p>
                                        </div>
                                        <div class="text-sm text-gray-500">
                                            Menampilkan <span id="showingStartProgram" data-info="showing-start">1</span>-<span id="showingEndProgram" data-info="showing-end">10</span> dari <span id="totalRowsProgram" data-info="total-rows">0</span> data
                                        </div>
                                    </div>
                                </div>
                                <div class="table-responsive">
                                    <table class="min-w-full divide-y divide-gray-200" id="programTable">
                                        <thead class="bg-gray-50">
                                            <tr>
                                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider w-80">
                                                    <button class="flex items-center space-x-1 hover:text-gray-700" data-sort="judul">
                                                        <span>Judul</span>
                                                        <i class="fas fa-sort text-gray-400"></i>
                                                    </button>
                                                </th>
                                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                                    <button class="flex items-center space-x-1 hover:text-gray-700" data-sort="donasi_terkumpul">
                                                        <span>Donasi Terkumpul</span>
                                                        <i class="fas fa-sort text-gray-400"></i>
                                                    </button>
                                                </th>
                                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                                    <button class="flex items-center space-x-1 hover:text-gray-700" data-sort="target_donasi">
                                                        <span>Target Donasi</span>
                                                        <i class="fas fa-sort text-gray-400"></i>
                                                    </button>
                                                </th>
                                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                                    <button class="flex items-center space-x-1 hover:text-gray-700" data-sort="persentase">
                                                        <span>Persentase</span>
                                                        <i class="fas fa-sort text-gray-400"></i>
                                                    </button>
                                                </th>
                                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                                    <button class="flex items-center space-x-1 hover:text-gray-700" data-sort="jumlah_donatur">
                                                        <span>Jumlah Donatur</span>
                                                        <i class="fas fa-sort text-gray-400"></i>
                                                    </button>
                                                </th>
                                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                                    <button class="flex items-center space-x-1 hover:text-gray-700" data-sort="tanggal_dibuat">
                                                        <span>Tanggal Dibuat</span>
                                                        <i class="fas fa-sort text-gray-400"></i>
                                                    </button>
                                                </th>
                                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                                    <button class="flex items-center space-x-1 hover:text-gray-700" data-sort="status">
                                                        <span>Status</span>
                                                        <i class="fas fa-sort text-gray-400"></i>
                                                    </button>
                                                </th>
                                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                                    <span>Aksi</span>
                                                </th>
                                            </tr>
                                        </thead>
                                        <tbody class="bg-white divide-y divide-gray-200" id="programTableBody" data-table-body="program">
                                            <!-- Data akan diload oleh JavaScript -->
                                        </tbody>
                                    </table>
                                </div>

                                <!-- Pagination -->
                                <div class="bg-gray-50 px-6 py-4 border-t border-gray-200" data-pagination-container="program">
                                    <div class="flex items-center justify-between">
                                        <div class="flex items-center space-x-2">
                                            <button id="prevPageProgram" data-action="prev-page" class="px-3 py-2 border border-gray-300 rounded-md text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 disabled:opacity-50 disabled:cursor-not-allowed">
                                                <i class="fas fa-chevron-left mr-1"></i>Sebelumnya
                                            </button>
                                            <div id="paginationProgram" class="flex space-x-1" data-pagination="buttons">
                                                <!-- Pagination buttons akan diload oleh JavaScript -->
                                            </div>
                                            <button id="nextPageProgram" data-action="next-page" class="px-3 py-2 border border-gray-300 rounded-md text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 disabled:opacity-50 disabled:cursor-not-allowed">
                                                Selanjutnya<i class="fas fa-chevron-right ml-1"></i>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                </div>
            </div>
        </div>
    </div>
</div>

<?php
    // Prefer local vendor assets, fallback to CDN if not available
    $vendorDir = realpath(__DIR__ . '/../../../../assets/vendor');
    $hasVendor = function(string $path) use ($vendorDir): bool {
        if (!$vendorDir) return false;
        $full = $vendorDir . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $path);
        return file_exists($full);
    };
?>

<!-- SheetJS for Excel/CSV export -->
<?php if ($hasVendor('xlsx.full.min.js')): ?>
    <script src="<?= asset_url('vendor/xlsx.full.min.js') ?>"></script>
<?php else: ?>
    <script src="https://cdn.jsdelivr.net/npm/xlsx@0.18.5/dist/xlsx.full.min.js"></script>
<?php endif; ?>

<!-- jsPDF for PDF export -->
<?php if ($hasVendor('jspdf.umd.min.js')): ?>
    <script src="<?= asset_url('vendor/jspdf.umd.min.js') ?>"></script>
<?php else: ?>
    <script src="https://cdn.jsdelivr.net/npm/jspdf@2.5.1/dist/jspdf.umd.min.js"></script>
<?php endif; ?>

<?php if ($hasVendor('jspdf.plugin.autotable.min.js')): ?>
    <script src="<?= asset_url('vendor/jspdf.plugin.autotable.min.js') ?>"></script>
<?php else: ?>
    <script src="https://cdn.jsdelivr.net/npm/jspdf-autotable@3.8.2/dist/jspdf.plugin.autotable.min.js"></script>
<?php endif; ?>

<!-- Load LaporanManager (Optimized Direct System) -->
<script type="module" <?= csp_attr() ?>>
// Initialize when DOM ready
document.addEventListener('DOMContentLoaded', async () => {
    console.log('🚀 Initializing comprehensive LaporanManager...');

    // Use direct initialization - proven stable approach
    setupLaporanSystem();
});

// Laporan system initialization - optimized direct approach
function setupLaporanSystem() {
    console.log('✅ Initializing comprehensive report system...');

    const tabButtons = document.querySelectorAll('.tab-button');
    const tabContents = document.querySelectorAll('.tab-content');

    tabButtons.forEach(button => {
        button.addEventListener('click', function() {
            const targetTab = this.dataset.tab;

            // Update tabs
            tabButtons.forEach(btn => {
                btn.classList.remove('active', 'border-blue-500', 'text-blue-600');
                btn.classList.add('border-transparent', 'text-gray-500');
            });
            this.classList.add('active', 'border-blue-500', 'text-blue-600');
            this.classList.remove('border-transparent', 'text-gray-500');

            // Update content
            tabContents.forEach(content => content.classList.add('hidden'));
            const targetContent = document.getElementById(targetTab + '-tab');
            if (targetContent) targetContent.classList.remove('hidden');

            console.log(`📊 Basic tab switched to: ${targetTab}`);
        });
    });


}
</script>