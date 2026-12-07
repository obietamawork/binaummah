<!-- Data Donasi Admin Page -->
<div class="min-h-screen bg-gray-50" data-module="donasi" data-manager="DonasiManager">
    <!-- Main Content Container -->
    <div class="px-4 sm:px-6 lg:px-8 py-6">
        <div class="max-w-none space-y-6">

            <!-- Header Section -->
            <div class="bg-white rounded-lg shadow-sm p-6 border border-gray-200">
                <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between">
                    <div>
                        <h1 class="text-3xl font-bold text-gray-900 mb-2">Data Donasi</h1>
                        <p class="text-gray-600">Kelola dan pantau transaksi donasi secara real-time</p>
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
                    </div>
                </div>
            </div>

            <!-- Stats Cards -->
            <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-6">
                <!-- Total Donasi -->
                <div class="bg-gradient-to-br from-blue-500 to-blue-600 rounded-lg shadow-lg p-6 text-white relative overflow-hidden">
                    <div class="absolute top-0 right-0 w-16 h-16 bg-white bg-opacity-10 rounded-full -translate-y-4 translate-x-4"></div>
                    <div class="relative z-10">
                        <div class="flex items-center justify-between mb-4">
                            <div class="w-12 h-12 rounded-full bg-white bg-opacity-20 flex items-center justify-center">
                                <i class="fas fa-coins text-xl"></i>
                            </div>
                        </div>
                        <p class="text-blue-100 text-sm font-medium mb-2">Total Donasi</p>
                        <p class="text-2xl font-bold mb-2" id="totalDonasi" data-stat="total-donasi">Memuat...</p>
                    </div>
                </div>

                <!-- Total Donatur -->
                <div class="bg-gradient-to-br from-green-500 to-green-600 rounded-lg shadow-lg p-6 text-white relative overflow-hidden">
                    <div class="absolute top-0 right-0 w-16 h-16 bg-white bg-opacity-10 rounded-full -translate-y-4 translate-x-4"></div>
                    <div class="relative z-10">
                        <div class="flex items-center justify-between mb-4">
                            <div class="w-12 h-12 rounded-full bg-white bg-opacity-20 flex items-center justify-center">
                                <i class="fas fa-users text-xl"></i>
                            </div>
                        </div>
                        <p class="text-green-100 text-sm font-medium mb-2">Total Donatur</p>
                        <p class="text-2xl font-bold mb-2" id="totalDonatur" data-stat="total-donatur">Memuat...</p>
                        <p class="text-green-200 text-xs">
                            <i class="fas fa-user-plus mr-1"></i>
                            <span id="newDonors" data-stat="new-donors">+0</span> donatur baru
                        </p>
                    </div>
                </div>

                <!-- Donasi Hari Ini -->
                <div class="bg-gradient-to-br from-purple-500 to-purple-600 rounded-lg shadow-lg p-6 text-white relative overflow-hidden">
                    <div class="absolute top-0 right-0 w-16 h-16 bg-white bg-opacity-10 rounded-full -translate-y-4 translate-x-4"></div>
                    <div class="relative z-10">
                        <div class="flex items-center justify-between mb-4">
                            <div class="w-12 h-12 rounded-full bg-white bg-opacity-20 flex items-center justify-center">
                                <i class="fas fa-calendar-day text-xl"></i>
                            </div>
                        </div>
                        <p class="text-purple-100 text-sm font-medium mb-2">Total Transaksi</p>
                        <p class="text-2xl font-bold mb-2" id="totalTransaksi" data-stat="total-transaksi">Memuat...</p>
                    </div>
                </div>

                <!-- Menunggu Verifikasi -->
                <div class="bg-gradient-to-br from-orange-500 to-orange-600 rounded-lg shadow-lg p-6 text-white relative overflow-hidden">
                    <div class="absolute top-0 right-0 w-16 h-16 bg-white bg-opacity-10 rounded-full -translate-y-4 translate-x-4"></div>
                    <div class="relative z-10">
                        <div class="flex items-center justify-between mb-4">
                            <div class="w-12 h-12 rounded-full bg-white bg-opacity-20 flex items-center justify-center">
                                <i class="fas fa-clock text-xl"></i>
                            </div>
                        </div>
                        <p class="text-orange-100 text-sm font-medium mb-2">Rata-rata/Donasi</p>
                        <p class="text-2xl font-bold mb-2" id="rataRataPerDonasi" data-stat="rata-rata-donasi">Memuat...</p>
                        <p class="text-orange-200 text-xs">
                            <i class="fas fa-exclamation-circle mr-1"></i>
                            <span id="pendingCount" data-stat="pending-count">0</span> menunggu verifikasi
                        </p>
                    </div>
                </div>
            </div>

            <!-- Filter & Search Section -->
            <div class="bg-white rounded-lg shadow-sm p-6 border border-gray-200" data-filter-container="donasi">
                <div class="flex flex-col lg:flex-row gap-4">
                    <!-- Live Search -->
                    <div class="flex-1">
                        <div class="relative">
                            <input type="text" id="liveSearch" data-filter="search"
                                   placeholder="No Referensi, Nama, WhatsApp, Program, dll..."
                                   class="w-full pl-10 pr-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all duration-200">
                            <i class="fas fa-search absolute left-3 top-1/2 transform -translate-y-1/2 text-gray-400"></i>
                        </div>
                    </div>

                    <!-- Status Filter -->
                    <div class="lg:w-56">
                        <select id="statusFilter" class="w-full p-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                            <option value="">Semua Status</option>
                            <option value="verified">Terverifikasi</option>
                            <option value="pending">Menunggu Verifikasi</option>
                            <option value="rejected">Ditolak</option>
                        </select>
                    </div>

                    <!-- Rows Per Page -->
                    <div class="lg:w-40">
                        <select id="rowsPerPage" class="w-full p-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                            <option value="5">5 baris</option>
                            <option value="10" selected>10 baris</option>
                            <option value="25">25 baris</option>
                            <option value="50">50 baris</option>
                        </select>
                    </div>

                    <!-- Clear Filter -->
                    <button id="clearFilters" class="px-4 py-3 border border-gray-300 rounded-lg hover:bg-gray-50 transition-colors">
                        <i class="fas fa-times mr-2"></i>Reset
                    </button>
                </div>
            </div>

            <!-- Data Table Section -->
            <div id="donationsContainer" class="bg-white rounded-lg shadow-sm border border-gray-200 overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-200">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="text-lg font-semibold text-gray-900">Daftar Transaksi Donasi</h3>
                            <p class="text-sm text-gray-600 mt-1">Kelola dan verifikasi transaksi donasi</p>
                        </div>
                        <div class="text-sm text-gray-500 flex items-center gap-3">
                            <span>Menampilkan <span id="showingStart">1</span>-<span id="showingEnd">10</span> dari <span id="totalRows">0</span> data</span>
                            <span class="inline-flex items-center px-2 py-0.5 rounded bg-gray-100 text-gray-600 border border-gray-200">Total semua: <span id="totalAllRows" class="ml-1">0</span></span>
                        </div>
                    </div>
                </div>

                <!-- Table -->
                <div class="overflow-x-auto">
                    <table id="donationsTable" class="w-full">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-4 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    <button class="flex items-center space-x-1 hover:text-gray-700" data-sort="ref">
                                        <span>No Referensi</span>
                                        <i class="fas fa-sort text-gray-400"></i>
                                    </button>
                                </th>
                                <th class="px-6 py-4 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    <button class="flex items-center space-x-1 hover:text-gray-700" data-sort="donor">
                                        <span>Donatur</span>
                                        <i class="fas fa-sort text-gray-400"></i>
                                    </button>
                                </th>
                                <th class="px-6 py-4 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    <button class="flex items-center space-x-1 hover:text-gray-700" data-sort="donation">
                                        <span>Donasi</span>
                                        <i class="fas fa-sort text-gray-400"></i>
                                    </button>
                                </th>
                                <th class="px-6 py-4 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    <button class="flex items-center space-x-1 hover:text-gray-700" data-sort="program">
                                        <span>Program</span>
                                        <i class="fas fa-sort text-gray-400"></i>
                                    </button>
                                </th>
                                <th class="px-6 py-4 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    <button class="flex items-center space-x-1 hover:text-gray-700" data-sort="status">
                                        <span>Status</span>
                                        <i class="fas fa-sort text-gray-400"></i>
                                    </button>
                                </th>
                                <th class="px-6 py-4 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    <button class="flex items-center space-x-1 hover:text-gray-700" data-sort="created_at">
                                        <span>Tanggal</span>
                                        <i class="fas fa-sort text-gray-400"></i>
                                    </button>
                                </th>
                                <th class="px-6 py-4 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Aksi
                                </th>
                            </tr>
                        </thead>
                        <tbody id="donationsTableBody" class="bg-white divide-y divide-gray-200">
                            <!-- Data akan diload oleh JavaScript -->
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <div class="bg-gray-50 px-6 py-4 border-t border-gray-200">
                    <div class="flex items-center justify-between">
                        <div id="pagination" class="flex items-center space-x-1 w-full">
                            <!-- Pagination buttons akan diload oleh JavaScript -->
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Lihat Detail Donasi -->
<div id="viewDonationModal" class="fixed inset-0 z-50 overflow-y-auto hidden">
    <div class="flex items-center justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
        <div class="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity"></div>
        <div class="inline-block align-bottom bg-white rounded-lg text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full">
            <div class="bg-white px-4 pt-5 pb-4 sm:p-6 sm:pb-4">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-lg font-medium text-gray-900">Detail Donasi</h3>
                    <button id="closeViewModal" class="text-gray-400 hover:text-gray-600">
                        <i class="fas fa-times"></i>
                    </button>
                </div>

                <div id="donationDetailContent" class="space-y-4">
                    <!-- Content will be filled by JavaScript -->
                </div>
            </div>
            <div class="bg-gray-50 px-4 py-3 sm:px-6 sm:flex sm:flex-row-reverse">
                <button type="button" id="closeDetailModal" class="w-full inline-flex justify-center rounded-md border border-gray-300 shadow-sm px-4 py-2 bg-white text-base font-medium text-gray-700 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 sm:w-auto sm:text-sm">
                    Tutup
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Konfirmasi Tolak Pembayaran -->
<div id="rejectDonationModal" class="fixed inset-0 z-50 overflow-y-auto hidden">
    <div class="flex items-center justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
        <div class="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity"></div>

        <span class="hidden sm:inline-block sm:align-middle sm:h-screen">&#8203;</span>

        <div class="inline-block align-bottom bg-white rounded-lg text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full">
            <div class="bg-white px-4 pt-5 pb-4 sm:p-6 sm:pb-4">
                <div class="sm:flex sm:items-start">
                    <div class="mx-auto flex-shrink-0 flex items-center justify-center h-12 w-12 rounded-full bg-red-100 sm:mx-0 sm:h-10 sm:w-10">
                        <i class="fas fa-exclamation-triangle text-red-600"></i>
                    </div>
                    <div class="mt-3 text-center sm:mt-0 sm:ml-4 sm:text-left w-full">
                        <h3 class="text-lg leading-6 font-medium text-gray-900" id="rejectModalTitle">
                            Tolak Pembayaran Donasi
                        </h3>
                        <div class="mt-4">
                            <div class="bg-yellow-50 rounded-lg p-3 border border-yellow-200 mb-4">
                                <div class="flex items-start">
                                    <i class="fas fa-info-circle text-yellow-600 mt-0.5 mr-2"></i>
                                    <div class="text-sm text-yellow-800">
                                        <p class="font-medium">Informasi Donasi yang akan ditolak:</p>
                                        <div id="rejectDonationInfo" class="mt-2 space-y-1">
                                            <!-- Content filled by JavaScript -->
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="space-y-4">
                                <div>
                                    <label for="rejectReason" class="block text-sm font-medium text-gray-700 mb-2">
                                        Alasan Penolakan <span class="text-red-500">*</span>
                                    </label>
                                    <textarea
                                        id="rejectReason"
                                        rows="4"
                                        class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-red-500 focus:border-red-500 sm:text-sm"
                                        placeholder="Masukkan alasan penolakan pembayaran (minimal 10 karakter)..."></textarea>
                                    <p class="mt-1 text-xs text-gray-500">Alasan ini akan disimpan untuk dokumentasi dan transparansi</p>
                                </div>

                                <div class="bg-red-50 rounded-lg p-3 border border-red-200">
                                    <div class="flex items-start">
                                        <i class="fas fa-exclamation-triangle text-red-600 mt-0.5 mr-2"></i>
                                        <div class="text-sm text-red-800">
                                            <p class="font-medium">Peringatan:</p>
                                            <p>Setelah ditolak, status donasi akan berubah menjadi "Ditolak" dan tidak dapat diubah kembali. Pastikan keputusan Anda sudah tepat.</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="bg-gray-50 px-4 py-3 sm:px-6 sm:flex sm:flex-row-reverse">
                <button type="button" id="confirmRejectBtn" class="w-full inline-flex justify-center rounded-md border border-transparent shadow-sm px-4 py-2 bg-red-600 text-base font-medium text-white hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-red-500 sm:ml-3 sm:w-auto sm:text-sm">
                    <i class="fas fa-times mr-2"></i>
                    Ya, Tolak Pembayaran
                </button>
                <button type="button" id="cancelRejectBtn" class="mt-3 w-full inline-flex justify-center rounded-md border border-gray-300 shadow-sm px-4 py-2 bg-white text-base font-medium text-gray-700 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 sm:mt-0 sm:ml-3 sm:w-auto sm:text-sm">
                    <i class="fas fa-arrow-left mr-2"></i>
                    Batal
                </button>
            </div>
        </div>
    </div>
</div>


<!-- Semua JavaScript sudah dipindahkan ke sistem ES6+ modern -->
