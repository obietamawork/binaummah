<!-- Enhanced Dashboard Admin Page -->
<div class="min-h-screen bg-gray-50" data-module="dashboard" data-manager="DashboardManager">
    <!-- Main Content Container dengan proper spacing untuk sidebar -->
    <div class="px-4 sm:px-6 lg:px-8 py-6">
        <div class="max-w-none space-y-6">
            <!-- Dashboard Header -->
            <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between bg-white rounded-lg shadow-sm p-4 sm:p-6 border border-gray-200">
                <div>
                    <h1 class="text-2xl sm:text-3xl font-bold text-gray-900 mb-2">Dashboard Admin</h1>
                    <p class="text-gray-600 text-sm sm:text-base">Selamat datang di panel administrasi
                        Bina Ummah</p>
                    <div class="flex items-center mt-3 space-x-4">
                        <div class="flex items-center text-sm text-gray-500">
                            <i class="fas fa-calendar-alt mr-2"></i>
                            <span id="currentDate" data-action="display-date"></span>
                        </div>
                        <div class="flex items-center text-sm text-gray-500">
                            <i class="fas fa-clock mr-2"></i>
                            <span id="currentTime" data-action="display-time"></span>
                        </div>
                    </div>
                </div>
                <div class="mt-4 lg:mt-0 flex flex-wrap gap-2 sm:gap-3">
                    <button id="refreshDashboard" data-action="refresh-dashboard" class="bg-gray-500 hover:bg-gray-600 text-white px-3 sm:px-4 py-2 rounded-lg transition-all duration-200 flex items-center text-sm">
                        <i class="fas fa-sync-alt mr-2"></i>Refresh
                    </button>
                    <button id="emergencyContact" data-action="emergency-contact" class="bg-red-500 hover:bg-red-600 text-white px-3 sm:px-4 py-2 rounded-lg transition-all duration-200 flex items-center text-sm">
                        <i class="fas fa-phone mr-2"></i>Kontak Darurat
                    </button>
                    <button id="publicPage" data-action="open-public-page" class="bg-blue-500 hover:bg-blue-600 text-white px-3 sm:px-4 py-2 rounded-lg transition-all duration-200 flex items-center text-sm">
                        <i class="fas fa-home mr-2"></i>Halaman Publik
                    </button>
                </div>
            </div>

            <!-- Enhanced Stats Cards dengan Layout Vertikal -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-2 xl:grid-cols-4 gap-4 sm:gap-6">
                <!-- Total Donasi -->
                <div class="bg-gradient-to-br from-green-500 to-green-600 rounded-lg shadow-lg p-4 sm:p-6 text-white relative overflow-hidden min-h-[180px] lg:min-h-[200px]">
                    <div class="absolute top-0 right-0 w-12 h-12 bg-white bg-opacity-10 rounded-full -translate-y-2 translate-x-2"></div>
                    <div class="relative z-10 h-full flex flex-col">
                        <!-- Icon dan Title Section -->
                        <div class="flex items-center justify-center mb-4">
                            <div class="w-16 h-16 lg:w-20 lg:h-20 rounded-full bg-white bg-opacity-20 flex items-center justify-center">
                                <i class="fas fa-hand-holding-heart text-2xl lg:text-3xl"></i>
                            </div>
                        </div>

                        <!-- Content Section -->
                        <div class="text-center flex-1 flex flex-col justify-center">
                            <p class="text-green-100 text-sm font-medium mb-2">Total Donasi</p>
                            <p class="text-xl sm:text-2xl lg:text-3xl font-bold mb-3" id="totalDonasi" data-stat="total-donasi" data-value>
                                Rp <?= isset($stats['totalDonasi']) ? number_format($stats['totalDonasi'], 0, ',', '.') : '0' ?>
                            </p>

                        </div>

                        <!-- Progress Section -->
                        <div class="mt-auto">
                            <div class="flex justify-between text-xs text-green-200 mb-2">
                                <span>Progress</span>
                                <span data-progress-label>0%</span>
                            </div>
                            <div class="h-2 bg-white bg-opacity-20 rounded-full overflow-hidden">
                                <div class="h-full bg-white bg-opacity-40 rounded-full transition-all duration-500 w-p-0" data-progress-bar></div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Total Donatur -->
                <div class="bg-gradient-to-br from-blue-500 to-blue-600 rounded-lg shadow-lg p-4 sm:p-6 text-white relative overflow-hidden min-h-[180px] lg:min-h-[200px]">
                    <div class="absolute top-0 right-0 w-12 h-12 bg-white bg-opacity-10 rounded-full -translate-y-2 translate-x-2"></div>
                    <div class="relative z-10 h-full flex flex-col">
                        <!-- Icon dan Title Section -->
                        <div class="flex items-center justify-center mb-4">
                            <div class="w-16 h-16 lg:w-20 lg:h-20 rounded-full bg-white bg-opacity-20 flex items-center justify-center">
                                <i class="fas fa-users text-2xl lg:text-3xl"></i>
                            </div>
                        </div>

                        <!-- Content Section -->
                        <div class="text-center flex-1 flex flex-col justify-center">
                            <p class="text-blue-100 text-sm font-medium mb-2">Total Donatur</p>
                            <p class="text-xl sm:text-2xl lg:text-3xl font-bold mb-3" id="totalDonatur" data-stat="total-donatur" data-value>
                                <?= isset($stats['totalDonatur']) ? number_format($stats['totalDonatur'], 0, ',', '.') : '0' ?>
                            </p>

                        </div>
                    </div>
                </div>

                <!-- Program Aktif -->
                <div class="bg-gradient-to-br from-purple-500 to-purple-600 rounded-lg shadow-lg p-4 sm:p-6 text-white relative overflow-hidden min-h-[180px] lg:min-h-[200px]">
                    <div class="absolute top-0 right-0 w-12 h-12 bg-white bg-opacity-10 rounded-full -translate-y-2 translate-x-2"></div>
                    <div class="relative z-10 h-full flex flex-col">
                        <!-- Icon dan Title Section -->
                        <div class="flex items-center justify-center mb-4">
                            <div class="w-16 h-16 lg:w-20 lg:h-20 rounded-full bg-white bg-opacity-20 flex items-center justify-center">
                                <i class="fas fa-clipboard-list text-2xl lg:text-3xl"></i>
                            </div>
                        </div>

                        <!-- Content Section -->
                        <div class="text-center flex-1 flex flex-col justify-center">
                            <p class="text-purple-100 text-sm font-medium mb-2">Program Aktif</p>
                            <p class="text-xl sm:text-2xl lg:text-3xl font-bold mb-3" id="programAktif" data-stat="program-aktif" data-value>
                                <?= isset($stats['programAktif']) ? number_format($stats['programAktif'], 0, ',', '.') : '0' ?>
                            </p>

                        </div>

                        <!-- Progress Section -->
                        <div class="mt-auto">
                            <div class="flex justify-between text-xs text-purple-200 mb-2">
                                <span>Completion rate</span>
                                <span data-progress-label>0%</span>
                            </div>
                            <div class="h-2 bg-white bg-opacity-20 rounded-full overflow-hidden">
                                <div class="h-full bg-white bg-opacity-40 rounded-full transition-all duration-500" data-progress-bar style="width: 0%"></div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Pending Verifikasi -->
                <div class="bg-gradient-to-br from-orange-500 to-orange-600 rounded-lg shadow-lg p-4 sm:p-6 text-white relative overflow-hidden min-h-[180px] lg:min-h-[200px]">
                    <div class="absolute top-0 right-0 w-12 h-12 bg-white bg-opacity-10 rounded-full -translate-y-2 translate-x-2"></div>
                    <div class="relative z-10 h-full flex flex-col">
                        <!-- Icon dan Title Section -->
                        <div class="flex items-center justify-center mb-4">
                            <div class="w-16 h-16 lg:w-20 lg:h-20 rounded-full bg-white bg-opacity-20 flex items-center justify-center">
                                <i class="fas fa-clock text-2xl lg:text-3xl"></i>
                            </div>
                        </div>

                        <!-- Content Section -->
                        <div class="text-center flex-1 flex flex-col justify-center">
                            <p class="text-orange-100 text-sm font-medium mb-2">Pending Verifikasi</p>
                            <p class="text-xl sm:text-2xl lg:text-3xl font-bold mb-3" id="pendingVerifikasi" data-stat="pending-verifikasi" data-value>
                                <?= isset($stats['pendingVerifikasi']) ? number_format($stats['pendingVerifikasi'], 0, ',', '.') : '0' ?>
                            </p>
                            <p class="text-white text-xs lg:text-sm mb-4">
                                <i class="fas fa-exclamation-triangle mr-1"></i>
                                <span>Perlu ditindaklanjuti</span>
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Enhanced Analytics Dashboard -->
            <div class="grid grid-cols-1 xl:grid-cols-2 gap-6">
                <!-- Donasi Bulanan Chart -->
                <div class="bg-white rounded-lg shadow-sm border border-gray-200" data-chart-container="donation">
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between p-4 sm:p-6 border-b border-gray-200 gap-3">
                        <div>
                            <h3 class="text-lg font-semibold text-gray-900">Donasi Bulanan</h3>
                            <p class="text-sm text-gray-600 mt-1">Trend perkembangan donasi per bulan</p>
                        </div>
                        <select id="donasiPeriod" data-action="change-period" data-chart="donation" class="text-sm border border-gray-300 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-green-500 bg-white">
                            <option value="1d">1 Hari</option>
                            <option value="1w">1 Minggu</option>
                            <option value="1m" selected>1 Bulan</option>
                            <option value="3m">3 Bulan</option>
                            <option value="6m">6 Bulan</option>
                            <option value="12m">12 Bulan</option>
                        </select>
                    </div>
                    <div class="p-4 sm:p-6">
                        <div class="h-48 sm:h-56 lg:h-64">
                            <canvas id="donationChart" data-chart="donation" data-chart-type="line"></canvas>
                        </div>
                    </div>
                </div>

                <!-- Program Distribution Chart -->
                <div class="bg-white rounded-lg shadow-sm border border-gray-200" data-chart-container="program">
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between p-4 sm:p-6 border-b border-gray-200 gap-3">
                        <div>
                            <h3 class="text-lg font-semibold text-gray-900">Distribusi Program</h3>
                            <p class="text-sm text-gray-600 mt-1">Pembagian donasi per kategori program</p>
                        </div>
                        <button class="text-sm text-green-600 hover:text-green-700 transition-colors flex items-center" id="refreshProgramChart" data-action="refresh-chart" data-chart="program">
                            <i class="fas fa-sync-alt mr-2"></i>Refresh Data
                        </button>
                    </div>
                    <div class="p-4 sm:p-6">
                        <div class="h-48 sm:h-56 lg:h-64">
                            <canvas id="programChart" data-chart="program" data-chart-type="doughnut"></canvas>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Recent Activities Dashboard -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <!-- Recent Donations -->
                <div class="bg-white rounded-lg shadow-sm border border-gray-200">
                    <div class="flex items-center justify-between p-4 sm:p-6 border-b border-gray-200">
                        <div>
                            <h3 class="text-lg font-semibold text-gray-900">Donasi Terbaru</h3>
                            <p class="text-sm text-gray-600 mt-1">Aktivitas donasi terkini</p>
                        </div>
                        <div class="flex items-center space-x-3">
                            <div class="flex items-center space-x-1">
                                <div class="w-2 h-2 bg-green-400 rounded-full animate-pulse" title="Live updates aktif"></div>
                                <span class="text-xs text-gray-500">Live</span>
                            </div>
                            <a href="<?= base_url('set/donasi') ?>" target="_blank" class="text-sm text-green-600 hover:text-green-700 transition-colors">Lihat Semua</a>
                        </div>
                    </div>
                    <div class="p-4 sm:p-6">
                        <div class="space-y-4" id="recentDonations">
                            <!-- Will be populated by JavaScript -->
                        </div>
                        <div class="mt-4 text-xs text-gray-500" id="lastUpdate">
                            <!-- Update timestamp -->
                        </div>
                    </div>
                </div>

                <!-- Recent Programs & Quick Actions -->
                <div class="bg-white rounded-lg shadow-sm border border-gray-200">
                    <div class="flex items-center justify-between p-4 sm:p-6 border-b border-gray-200">
                        <div>
                            <h3 class="text-lg font-semibold text-gray-900">Program Terbaru</h3>
                            <p class="text-sm text-gray-600 mt-1">Program donasi yang sedang aktif</p>
                        </div>
                        <div class="flex items-center space-x-3">
                            <div class="flex items-center space-x-1">
                                <div class="w-2 h-2 bg-blue-400 rounded-full animate-pulse" title="Live updates aktif"></div>
                                <span class="text-xs text-gray-500">Live</span>
                            </div>
                            <a href="<?= base_url('set/program-donasi') ?>" target="_blank" class="text-sm text-green-600 hover:text-green-700 transition-colors">Kelola Program</a>
                        </div>
                    </div>
                    <div class="p-4 sm:p-6">
                        <div class="space-y-4 mb-6" id="recentPrograms">
                            <!-- Will be populated by JavaScript -->
                        </div>

                        <!-- Quick Actions Grid -->
                        <div class="border-t border-gray-200 pt-6">
                            <h4 class="text-sm font-medium text-gray-900 mb-4">Aksi Cepat</h4>
                            <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
                                <a href="<?= base_url('set/program-donasi') ?>" target="_blank"
                                   class="flex flex-col items-center justify-center p-4 bg-gradient-to-r from-green-500 to-green-600 text-white rounded-lg hover:from-green-600 hover:to-green-700 transition-all duration-200 transform hover:scale-105">
                                    <i class="fas fa-plus text-lg mb-2"></i>
                                    <span class="text-xs font-medium text-center">Tambah Program</span>
                                </a>
                                <a href="<?= base_url('set/laporan') ?>" target="_blank"
                                   class="flex flex-col items-center justify-center p-4 bg-gradient-to-r from-blue-500 to-blue-600 text-white rounded-lg hover:from-blue-600 hover:to-blue-700 transition-all duration-200 transform hover:scale-105">
                                    <i class="fas fa-file-export text-lg mb-2"></i>
                                    <span class="text-xs font-medium text-center">Laporan</span>
                                </a>
                                <a href="<?= base_url('set/pengguna') ?>" target="_blank"
                                   class="flex flex-col items-center justify-center p-4 bg-gradient-to-r from-purple-500 to-purple-600 text-white rounded-lg hover:from-purple-600 hover:to-purple-700 transition-all duration-200 transform hover:scale-105">
                                    <i class="fas fa-users text-lg mb-2"></i>
                                    <span class="text-xs font-medium text-center">Kelola Pengguna</span>
                                </a>
                                <a href="<?= base_url('set/pengaturan') ?>" target="_blank"
                                   class="flex flex-col items-center justify-center p-4 bg-gradient-to-r from-orange-500 to-orange-600 text-white rounded-lg hover:from-orange-600 hover:to-orange-700 transition-all duration-200 transform hover:scale-105">
                                    <i class="fas fa-cog text-lg mb-2"></i>
                                    <span class="text-xs font-medium text-center">Pengaturan</span>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Additional CSS for animations -->
<style <?= function_exists('csp_attr') ? csp_attr() : '' ?>>
@keyframes fade-in {
    from {
        opacity: 0;
        transform: translateY(10px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.animate-fade-in {
    animation: fade-in 0.3s ease-out;
}
</style>

<!-- Charts Scripts akan dihandle oleh sistem ES6+ modern -->