<!-- QRIS Log Admin Page -->
<div class="min-h-screen bg-gray-50" data-module="qris-log" data-manager="QRISLogManager">
    <!-- Main Content Container -->
    <div class="px-4 sm:px-6 lg:px-8 py-6">
        <div class="max-w-none space-y-6">

            <!-- Header Section -->
            <div class="bg-white rounded-lg shadow-sm p-6 border border-gray-200">
                <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between">
                    <div>
                        <h1 class="text-2xl font-bold text-gray-900">Log Transaksi QRIS MIDTRANS</h1>
                        <p class="mt-1 text-sm text-gray-600">Kelola dan pantau semua transaksi QRIS Dinamis secara real-time</p>
                    </div>
                    <div class="flex items-center space-x-3 mt-4 lg:mt-0">
                        <button id="refreshBtn" data-action="refresh-data" class="inline-flex items-center px-4 py-2 bg-green-600 text-white rounded-lg text-sm font-medium hover:bg-green-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-green-500 transition-colors">
                            <svg class="h-4 w-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                            </svg>
                            Refresh
                        </button>
                    </div>
            </div>
        </div>

        <!-- Statistics Cards -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6" data-stats-container="qris">
            <!-- Transaksi Berhasil -->
            <div class="bg-gradient-to-br from-green-500 to-green-600 rounded-lg shadow-lg p-4 text-white relative overflow-hidden" data-stat="success-transactions">
                <div class="absolute top-0 right-0 w-12 h-12 bg-white bg-opacity-10 rounded-full -translate-y-2 translate-x-2"></div>
                <div class="relative z-10">
                    <div class="flex items-center justify-center mb-3">
                        <div class="w-10 h-10 rounded-full bg-white bg-opacity-20 flex items-center justify-center">
                            <i class="fas fa-check-circle text-lg"></i>
                        </div>
                    </div>
                    <p class="text-green-100 text-xs font-medium mb-1 text-center">Transaksi Berhasil</p>
                    <p class="text-xl font-bold mb-2 text-center" id="successCount">0</p>
                    <p class="text-green-200 text-xs text-center">
                        <i class="fas fa-arrow-up mr-1"></i>
                        Sukses rate tinggi
                    </p>
                </div>
            </div>

            <!-- Pending -->
            <div class="bg-gradient-to-br from-yellow-500 to-yellow-600 rounded-lg shadow-lg p-4 text-white relative overflow-hidden">
                <div class="absolute top-0 right-0 w-12 h-12 bg-white bg-opacity-10 rounded-full -translate-y-2 translate-x-2"></div>
                <div class="relative z-10">
                    <div class="flex items-center justify-center mb-3">
                        <div class="w-10 h-10 rounded-full bg-white bg-opacity-20 flex items-center justify-center">
                            <i class="fas fa-clock text-lg"></i>
                        </div>
                    </div>
                    <p class="text-yellow-100 text-xs font-medium mb-1 text-center">Pending</p>
                    <p class="text-xl font-bold mb-2 text-center" id="pendingCount">0</p>
                    <p class="text-yellow-200 text-xs text-center">
                        <i class="fas fa-hourglass-half mr-1"></i>
                        Menunggu proses
                    </p>
                </div>
            </div>

            <!-- Gagal -->
            <div class="bg-gradient-to-br from-red-500 to-red-600 rounded-lg shadow-lg p-4 text-white relative overflow-hidden">
                <div class="absolute top-0 right-0 w-12 h-12 bg-white bg-opacity-10 rounded-full -translate-y-2 translate-x-2"></div>
                <div class="relative z-10">
                    <div class="flex items-center justify-center mb-3">
                        <div class="w-10 h-10 rounded-full bg-white bg-opacity-20 flex items-center justify-center">
                            <i class="fas fa-times-circle text-lg"></i>
                        </div>
                    </div>
                    <p class="text-red-100 text-xs font-medium mb-1 text-center">Gagal</p>
                    <p class="text-xl font-bold mb-2 text-center" id="failedCount">0</p>
                    <p class="text-red-200 text-xs text-center">
                        <i class="fas fa-exclamation-triangle mr-1"></i>
                        Perlu review
                    </p>
                </div>
            </div>

            <!-- Total Nilai -->
            <div class="bg-gradient-to-br from-blue-500 to-blue-600 rounded-lg shadow-lg p-4 text-white relative overflow-hidden">
                <div class="absolute top-0 right-0 w-12 h-12 bg-white bg-opacity-10 rounded-full -translate-y-2 translate-x-2"></div>
                <div class="relative z-10">
                    <div class="flex items-center justify-center mb-3">
                        <div class="w-10 h-10 rounded-full bg-white bg-opacity-20 flex items-center justify-center">
                            <i class="fas fa-money-bill-wave text-lg"></i>
                        </div>
                    </div>
                    <p class="text-blue-100 text-xs font-medium mb-1 text-center">Total Nilai</p>
                    <p class="text-xl font-bold mb-2 text-center" id="totalAmount">Rp 0</p>
                    <p class="text-blue-200 text-xs text-center">
                        <i class="fas fa-chart-line mr-1"></i>
                        Volume transaksi
                    </p>
                </div>
            </div>
        </div>

        <!-- Filter Section (2-row layout for clean UX) -->
        <div class="bg-white rounded-xl shadow-sm p-6 border border-gray-200 mb-6">
            <div class="space-y-4">
                <!-- Row 1: Search + Status -->
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div class="md:col-span-2">
                        <label for="searchInput" class="block text-xs text-gray-500 mb-1">Pencarian Cepat</label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                <svg class="h-5 w-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                                </svg>
                            </div>
                            <input type="text" id="searchInput" placeholder="Cari nomor transaksi, nama donatur, atau program..."
                                   class="w-full pl-10 pr-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-green-500 transition-colors">
                        </div>
                    </div>
                    <div>
                        <label for="statusFilter" class="block text-xs text-gray-500 mb-1">Status</label>
                        <select id="statusFilter" class="w-full px-3 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-green-500 bg-white">
                            <option value="">Semua Status</option>
                            <option value="success">Berhasil</option>
                            <option value="pending">Pending</option>
                            <option value="failed">Gagal</option>
                        </select>
                    </div>
                </div>

                <!-- Row 2: Date range + Amount + Reset -->
                <div class="grid grid-cols-1 md:grid-cols-5 gap-4">
                    <div>
                        <label for="startDate" class="block text-xs text-gray-500 mb-1">Dari Tanggal</label>
                        <input type="date" id="startDate" class="w-full px-3 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-green-500">
                    </div>
                    <div>
                        <label for="endDate" class="block text-xs text-gray-500 mb-1">Sampai Tanggal</label>
                        <input type="date" id="endDate" class="w-full px-3 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-green-500">
                    </div>
                    <div>
                        <label for="minAmount" class="block text-xs text-gray-500 mb-1">Jumlah Min (Rp)</label>
                        <input type="number" id="minAmount" placeholder="0" class="w-full px-3 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-green-500">
                    </div>
                    <div>
                        <label for="maxAmount" class="block text-xs text-gray-500 mb-1">Jumlah Max (Rp)</label>
                        <input type="number" id="maxAmount" placeholder="0" class="w-full px-3 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-green-500">
                    </div>
                    <div class="flex items-end">
                        <button type="button" id="clearFilters" class="w-full px-4 py-2.5 bg-gray-500 hover:bg-gray-600 text-white font-medium rounded-lg transition-colors duration-200">
                            <svg class="h-5 w-5 inline-block mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                            </svg>
                            Reset
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Data Table -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-200 bg-gray-50">
                <div class="flex items-center justify-between">
                    <h3 class="text-lg font-semibold text-gray-900">Log Transaksi QRIS Dinamis</h3>
                    <div class="flex items-center space-x-2 text-sm text-gray-600">
                        <span>Total: <span id="totalRecords" class="font-semibold">0</span> transaksi</span>
                    </div>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table id="qrisTable" class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider cursor-pointer hover:bg-gray-100" data-sort="transaction_id">
                                <div class="flex items-center space-x-1">
                                    <span>ID Transaksi</span>
                                    <svg class="h-4 w-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16V4m0 0L3 8m4-4l4 4m6 0v12m0 0l4-4m-4 4l-4-4"/>
                                    </svg>
                                </div>
                            </th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider cursor-pointer hover:bg-gray-100" data-sort="timestamp">
                                <div class="flex items-center space-x-1">
                                    <span>Waktu</span>
                                    <svg class="h-4 w-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16V4m0 0L3 8m4-4l4 4m6 0v12m0 0l4-4m-4 4l-4-4"/>
                                    </svg>
                                </div>
                            </th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Donatur</th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider cursor-pointer hover:bg-gray-100" data-sort="amount">
                                <div class="flex items-center space-x-1">
                                    <span>Jumlah</span>
                                    <svg class="h-4 w-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16V4m0 0L3 8m4-4l4 4m6 0v12m0 0l4-4m-4 4l-4-4"/>
                                    </svg>
                                </div>
                            </th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>

                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="qrisTableBody" class="bg-white divide-y divide-gray-200">
                        <!-- Data akan dimuat oleh JavaScript -->
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <div class="bg-white px-4 py-3 border-t border-gray-200 sm:px-6">
                <div class="flex items-center justify-between">
                    <div class="flex items-center text-sm text-gray-700">
                        <span>Menampilkan</span>
                        <select id="itemsPerPage" class="mx-2 border border-gray-300 rounded px-2 py-1 text-sm">
                            <option value="10">10</option>
                            <option value="25" selected>25</option>
                            <option value="50">50</option>
                            <option value="100">100</option>
                        </select>
                        <span>dari <span id="totalItemsText">0</span> transaksi</span>
                    </div>
                    <div class="flex items-center space-x-2">
                        <button id="prevPage" class="px-3 py-1 text-sm border border-gray-300 rounded hover:bg-gray-50 disabled:opacity-50 disabled:cursor-not-allowed">
                            Previous
                        </button>
                        <div id="pageNumbers" class="flex items-center space-x-1">
                            <!-- Page numbers akan diisi oleh JavaScript -->
                        </div>
                        <button id="nextPage" class="px-3 py-1 text-sm border border-gray-300 rounded hover:bg-gray-50 disabled:opacity-50 disabled:cursor-not-allowed">
                            Next
                        </button>
                    </div>
                </div>
            </div>

            <!-- No Results Message -->
            <div id="no-results" class="hidden bg-white rounded-xl shadow-sm border border-gray-200 p-12 text-center">
                <div class="max-w-md mx-auto">
                    <svg class="mx-auto h-12 w-12 text-gray-400 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                    </svg>
                    <h3 class="text-lg font-medium text-gray-900 mb-2">Tidak ada transaksi ditemukan</h3>
                    <p class="text-gray-500">Coba ubah filter pencarian atau periode waktu.</p>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Detail Transaction Modal -->
<div id="transactionModal" class="fixed inset-0 z-50 hidden overflow-y-auto">
    <div class="flex items-center justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
        <div class="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity"></div>

        <div class="inline-block align-bottom bg-white rounded-xl text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-2xl sm:w-full">
            <div class="bg-white px-4 pt-5 pb-4 sm:p-6 sm:pb-4">
                <div class="flex items-start">
                    <div class="mt-3 text-center sm:mt-0 sm:text-left w-full">
                        <h3 class="text-lg leading-6 font-medium text-gray-900 mb-4" id="modal-title">
                            Detail Transaksi QRIS Dinamis
                        </h3>
                        <div id="transactionDetails" class="mt-2">
                            <!-- Detail akan diisi oleh JavaScript -->
                        </div>
                    </div>
                </div>
            </div>
            <div class="bg-gray-50 px-4 py-3 sm:px-6 sm:flex sm:flex-row-reverse">
                <button type="button" id="closeModal" class="w-full inline-flex justify-center rounded-lg border border-transparent shadow-sm px-4 py-2 bg-gray-600 text-base font-medium text-white hover:bg-gray-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-gray-500 sm:ml-3 sm:w-auto sm:text-sm">
                    Tutup
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Semua JavaScript sudah dipindahkan ke sistem ES6+ modern -->
