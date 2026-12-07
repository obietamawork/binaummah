<!-- Main Navigation Menu -->
<div class="space-y-2">
    <!-- Dashboard -->
    <a href="<?= base_url('set/dashboard') ?>"
       class="nav-item group flex items-center px-3 py-2 rounded-lg text-gray-300 hover:bg-white hover:bg-opacity-10 hover:text-white transition-all duration-200">
        <i class="fas fa-tachometer-alt w-5 h-5 mr-3 group-hover:scale-110 transition-transform"></i>
        <span>Dashboard</span>
    </a>

    <!-- Donasi Menu -->
    <div class="nav-group">
        <div class="nav-header text-xs font-semibold text-gray-400 uppercase tracking-wider px-3 py-2 mt-6 mb-2">
            Program Donasi
        </div>

        <a href="<?= base_url('set/donasi') ?>"
           class="nav-item group flex items-center px-3 py-2 rounded-lg text-gray-300 hover:bg-white hover:bg-opacity-10 hover:text-white transition-all duration-200">
            <i class="fas fa-heart w-5 h-5 mr-3 group-hover:scale-110 transition-transform"></i>
            <span>Data Donasi</span>
        </a>

        <a href="<?= base_url('set/program-donasi') ?>"
           class="nav-item group flex items-center px-3 py-2 rounded-lg text-gray-300 hover:bg-white hover:bg-opacity-10 hover:text-white transition-all duration-200">
            <i class="fas fa-plus-circle w-5 h-5 mr-3 group-hover:scale-110 transition-transform"></i>
            <span>Program Donasi</span>
        </a>

        <a href="<?= base_url('set/qris-log') ?>"
           class="nav-item group flex items-center px-3 py-2 rounded-lg text-gray-300 hover:bg-white hover:bg-opacity-10 hover:text-white transition-all duration-200">
            <i class="fas fa-qrcode w-5 h-5 mr-3 group-hover:scale-110 transition-transform"></i>
            <span>QRIS Log MIDTRANS</span>
        </a>
    </div>

    <!-- Dokumentasi Menu -->
    <div class="nav-group">
        <div class="nav-header text-xs font-semibold text-gray-400 uppercase tracking-wider px-3 py-2 mt-6 mb-2">
            Dokumentasi
        </div>

        <a href="<?= base_url('set/dokumentasi') ?>"
           class="nav-item group flex items-center px-3 py-2 rounded-lg text-gray-300 hover:bg-white hover:bg-opacity-10 hover:text-white transition-all duration-200">
            <i class="fas fa-camera w-5 h-5 mr-3 group-hover:scale-110 transition-transform"></i>
            <span>Dokumentasi</span>
        </a>
    </div>

    <!-- Laporan Menu -->
    <div class="nav-group">
        <div class="nav-header text-xs font-semibold text-gray-400 uppercase tracking-wider px-3 py-2 mt-6 mb-2">
            Laporan & Analisis
        </div>

        <a href="<?= base_url('set/laporan') ?>"
           class="nav-item group flex items-center px-3 py-2 rounded-lg text-gray-300 hover:bg-white hover:bg-opacity-10 hover:text-white transition-all duration-200">
            <i class="fas fa-chart-bar w-5 h-5 mr-3 group-hover:scale-110 transition-transform"></i>
            <span>Laporan</span>
        </a>
    </div>

    <!-- Manajemen Menu (hanya untuk superadmin) -->
    <?php
        // Pastikan Auth tersedia
        if (!class_exists('Auth')) {
            require_once __DIR__ . '/../../core/Auth.php';
        }
        $auth = Auth::getInstance();
        if ($auth && $auth->hasRole('superadmin')):
    ?>
    <div class="nav-group">
        <div class="nav-header text-xs font-semibold text-gray-400 uppercase tracking-wider px-3 py-2 mt-6 mb-2">
            Manajemen Sistem
        </div>

        <a href="<?= base_url('set/pengguna') ?>"
           class="nav-item group flex items-center px-3 py-2 rounded-lg text-gray-300 hover:bg-white hover:bg-opacity-10 hover:text-white transition-all duration-200">
            <i class="fas fa-users w-5 h-5 mr-3 group-hover:scale-110 transition-transform"></i>
            <span>Pengguna</span>
        </a>

        <a href="<?= base_url('set/pengaturan') ?>"
           class="nav-item group flex items-center px-3 py-2 rounded-lg text-gray-300 hover:bg-white hover:bg-opacity-10 hover:text-white transition-all duration-200">
            <i class="fas fa-cog w-5 h-5 mr-3 group-hover:scale-110 transition-transform"></i>
            <span>Pengaturan</span>
        </a>
    </div>
    <?php endif; ?>

    <!-- Logout -->
    <div class="nav-group mt-8">
        <div class="border-t border-gray-600 pt-4">
            <button data-action="logout"
                    class="nav-item group flex items-center w-full px-3 py-2 rounded-lg text-red-300 hover:bg-red-500 hover:bg-opacity-20 hover:text-red-200 transition-all duration-200">
                <i class="fas fa-sign-out-alt w-5 h-5 mr-3 group-hover:scale-110 transition-transform"></i>
                <span>Logout</span>
                <span class="ml-auto text-xs opacity-50">Ctrl+L</span>
            </button>
        </div>
    </div>
</div>


<script <?= csp_attr() ?>>
// Navigation Active State
document.addEventListener('DOMContentLoaded', function() {
    // Base URLs for routing
    const DASHBOARD_URL = '<?= base_url('set/dashboard') ?>';
    const DONASI_URL = '<?= base_url('set/donasi') ?>';
    const PROGRAM_DONASI_URL = '<?= base_url('set/program-donasi') ?>';
    const QRIS_LOG_URL = '<?= base_url('set/qris-log') ?>';
    const DOKUMENTASI_URL = '<?= base_url('set/dokumentasi') ?>';
    const LAPORAN_URL = '<?= base_url('set/laporan') ?>';
    const PENGGUNA_URL = '<?= base_url('set/pengguna') ?>';
    const PENGATURAN_URL = '<?= base_url('set/pengaturan') ?>';

    // Get current full path
    const currentPath = window.location.pathname + window.location.search;

    // Add active class to current nav item
    const navItems = document.querySelectorAll('.nav-item');
    navItems.forEach(item => {
        const href = item.getAttribute('href');
        if (currentPath === href || (href !== DASHBOARD_URL && currentPath.indexOf(href) !== -1)) {
            item.classList.add('bg-white', 'bg-opacity-20', 'text-white');
            item.classList.remove('text-gray-300');

            // Add active indicator
            if (!item.querySelector('.active-indicator')) {
                const indicator = document.createElement('div');
                indicator.className = 'active-indicator absolute left-0 top-0 bottom-0 w-1 bg-green-400 rounded-r';
                item.style.position = 'relative';
                item.appendChild(indicator);
            }
        }
    });
});

// Helper functions
function showHelp() {
    Swal.fire({
        title: 'Bantuan Sistem',
        html: `
            <div class="text-left space-y-4">
                <div>
                    <h3 class="font-semibold text-green-600 mb-2">Panduan Navigasi:</h3>
                    <ul class="text-sm space-y-1">
                        <li>• <strong>Dashboard:</strong> Ringkasan data dan statistik</li>
                        <li>• <strong>Data Donasi:</strong> Kelola donasi masuk</li>
                        <li>• <strong>Program Donasi:</strong> Buat dan kelola program</li>
                        <li>• <strong>QRIS Dinamis Log:</strong> Riwayat pembayaran QRIS Dinamis</li>
                        <li>• <strong>Dokumentasi:</strong> Dokumentasi kegiatan</li>
                        <li>• <strong>Laporan:</strong> Analisis dan ekspor data</li>
                        <li>• <strong>Pengguna:</strong> Manajemen user admin</li>
                        <li>• <strong>Pengaturan:</strong> Konfigurasi sistem</li>
                    </ul>
                </div>
                <div>
                    <h3 class="font-semibold text-blue-600 mb-2">Shortcut Keyboard:</h3>
                    <ul class="text-sm space-y-1">
                        <li>• <kbd class="bg-gray-100 px-2 py-1 rounded">Ctrl + D</kbd> Dashboard</li>
                        <li>• <kbd class="bg-gray-100 px-2 py-1 rounded">Ctrl + L</kbd> Logout</li>
                        <li>• <kbd class="bg-gray-100 px-2 py-1 rounded">Ctrl + H</kbd> Bantuan ini</li>
                    </ul>
                </div>
            </div>
        `,
        showConfirmButton: true,
        confirmButtonText: 'Mengerti',
        confirmButtonColor: '#10b981',
        width: '600px'
    });
}

function toggleTheme() {
    // Theme toggle functionality
    Swal.fire({
        title: 'Ganti Tema',
        text: 'Fitur tema akan tersedia di update mendatang',
        icon: 'info',
        confirmButtonText: 'OK',
        confirmButtonColor: '#10b981'
    });
}

// Navigation click feedback
document.querySelectorAll('.nav-item').forEach(function(item) {
    item.addEventListener('click', function(e) {
        // Add visual feedback
        this.style.transform = 'scale(0.95)';
        this.style.transition = 'transform 0.1s ease';

        setTimeout(() => {
            this.style.transform = '';
        }, 100);

        // Add loading state (optional visual feedback)
        const icon = this.querySelector('i');
        if (icon) {
            icon.classList.add('fa-spin');
            setTimeout(() => {
                icon.classList.remove('fa-spin');
            }, 500);
        }
    });
});

// Logout function
function logout() {
    if (confirm('Yakin ingin logout?')) {
        // STOP session checking to prevent interference
        if (window.secureAdmin && window.secureAdmin.sessionInterval) {
            clearInterval(window.secureAdmin.sessionInterval);
        }

        // Clear cache and session
        if ('caches' in window) {
            caches.keys().then(names => {
                names.forEach(name => caches.delete(name));
            });
        }

        // Redirect to dedicated logout endpoint
        window.location.href = '<?= base_url('req-init50-logout') ?>' + '?cache_bust=' + Date.now();
    }
}

// Keyboard shortcuts
document.addEventListener('keydown', function(e) {
    if (e.ctrlKey) {
        switch(e.key) {
            case 'd':
                e.preventDefault();
                window.location.href = '<?= base_url('set/dashboard') ?>';
                break;
            case 'l':
                e.preventDefault();
                logout();
                break;
            case 'h':
                e.preventDefault();
                showHelp();
                break;
        }
    }
});
</script>
