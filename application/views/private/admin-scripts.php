/* Admin Private JavaScript - Embedded in Layout */
/* Tidak akan pernah terekspos sebagai file terpisah */

/* 🎆 STANDALONE ADMIN FRAMEWORK - NO EXTERNAL DEPENDENCIES 🎆 */
console.log('🎆 Admin Framework: Standalone mode enabled');

// SweetAlert2 dan stylesheet dimuat dari layout.php. Hindari pemuatan ulang di sini untuk patuh CSP dan mencegah duplikasi.

// Swiper dimuat dari layout.php. Hindari pemuatan ulang via DOM injection di sini.

// Enhanced Documentation System Styles: CSS/JS eksternal sudah disediakan oleh layout.php.

// Mark framework as "ready" for backward compatibility
window.adminFrameworkReady = true;
window.sseFrameworkReady = true;
// Development flags
if (typeof window.isDevelopment === 'undefined') {
    window.isDevelopment = true; // default fallback saja; layout.php menentukan nilai final
}

console.log('✅ Admin Framework: Ready for use (Standalone mode)');

// Dispatch ready events immediately
const event = new CustomEvent('adminFrameworkReady', {
    detail: {
        standalone: true,
        timestamp: new Date().toISOString()
    }
});
window.dispatchEvent(event);
window.dispatchEvent(new CustomEvent('sseFrameworkReady'));

// Fallback for scripts waiting for framework
if (window.onAdminFrameworkReady) {
    window.onAdminFrameworkReady();
}

class AdminDashboardModules {
    constructor() {
        this.charts = {};
        this.tables = {};
        this.modals = {};
        this.apiBase = (window.BASE_URL || '/') + 'api/';
        this.init();
    }

    init() {
        this.initializeCharts();
        this.initializeDataTables();
        this.initializeModals();
        this.setupEventListeners();
        this.fetchAndRenderDashboardStats();
    }

    // Chart Management
    initializeCharts() {
        this.createDonationChart();
        this.createProgramChart();
        this.createQRISChart();
    }

    createDonationChart() {
        const ctx = document.getElementById('donationChart');
        if (!ctx) return;

        this.charts.donation = new Chart(ctx, {
            type: 'line',
            data: {
                labels: ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun'],
                datasets: [{
                    label: 'Donasi (Juta Rupiah)',
                    data: [12, 19, 15, 25, 22, 30],
                    borderColor: '#10b981',
                    backgroundColor: 'rgba(16, 185, 129, 0.1)',
                    borderWidth: 3,
                    fill: true,
                    tension: 0.4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: {
                            color: '#f3f4f6'
                        }
                    },
                    x: {
                        grid: {
                            display: false
                        }
                    }
                }
            }
        });
    }

    createProgramChart() {
        const ctx = document.getElementById('programChart');
        if (!ctx) return;

        this.charts.program = new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: ['Aktif', 'Selesai', 'Tunda'],
                datasets: [{
                    data: [8, 12, 3],
                    backgroundColor: ['#10b981', '#3b82f6', '#f59e0b'],
                    borderWidth: 0
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            padding: 20,
                            usePointStyle: true
                        }
                    }
                }
            }
        });
    }

    createQRISChart() {
        const ctx = document.getElementById('qrisChart');
        if (!ctx) return;

        this.charts.qris = new Chart(ctx, {
            type: 'bar',
            data: {
                labels: ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'],
                datasets: [{
                    label: 'Transaksi QRIS',
                    data: [45, 52, 38, 67, 89, 23, 12],
                    backgroundColor: '#8b5cf6',
                    borderRadius: 6,
                    borderSkipped: false
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: {
                            color: '#f3f4f6'
                        }
                    },
                    x: {
                        grid: {
                            display: false
                        }
                    }
                }
            }
        });
    }

    // Data Table Management
    initializeDataTables() {
        this.initializeDonationTable();
        this.initializeProgramTable();
        this.initializeQRISTable();
    }

    initializeDonationTable() {
        const tableEl = document.getElementById('donationTable');
        if (!tableEl) return;

        this.tables.donation = new Tabulator(tableEl, {
            data: this.getDonationData(),
            layout: "fitColumns",
            pagination: "local",
            paginationSize: 10,
            movableColumns: true,
            resizableRows: true,
            columns: [
                {title: "ID", field: "id", width: 70},
                {title: "Donatur", field: "donatur", minWidth: 150},
                {title: "Program", field: "program", minWidth: 150},
                {title: "Jumlah", field: "amount", formatter: "money", formatterParams: {symbol: "Rp ", precision: 0}},
                {title: "Tanggal", field: "date", formatter: "datetime", formatterParams: {outputFormat: "DD/MM/YYYY"}},
                {title: "Status", field: "status", formatter: this.statusFormatter},
                {title: "Aksi", formatter: this.actionFormatter, width: 120, hozAlign: "center"}
            ]
        });
    }

    initializeProgramTable() {
        const tableEl = document.getElementById('programTable');
        if (!tableEl) return;
        // Skip Tabulator for laporan page (custom program tab uses plain HTML table)
        try {
            if (document.querySelector('[data-manager="LaporanManager"] #program-tab')) {
                if (window.isDevelopment) console.log('[Tabulator][Skip] LaporanManager detected -> tidak inisialisasi Tabulator programTable');
                return; // prevent Tabulator wrapping
            }
        } catch(_) {}

        this.tables.program = new Tabulator(tableEl, {
            data: this.getProgramData(),
            layout: "fitColumns",
            pagination: "local",
            paginationSize: 10,
            columns: [
                {title: "ID", field: "id", width: 70},
                {title: "Nama Program", field: "name", minWidth: 200},
                {title: "Target", field: "target", formatter: "money", formatterParams: {symbol: "Rp ", precision: 0}},
                {title: "Terkumpul", field: "collected", formatter: "money", formatterParams: {symbol: "Rp ", precision: 0}},
                {title: "Progress", field: "progress", formatter: "progress", width: 120},
                {title: "Status", field: "status", formatter: this.statusFormatter},
                {title: "Aksi", formatter: this.actionFormatter, width: 120, hozAlign: "center"}
            ]
        });
    }

    initializeQRISTable() {
        // Skip on dedicated QRIS Log page to avoid DOM conflicts with native table rendering
        try {
            if (document.querySelector('[data-manager="QRISLogManager"]') || document.getElementById('qrisTableBody')) {
                console.log('ℹ️ Skipping Tabulator QRIS table init on QRIS Log page');
                return;
            }
        } catch (_) { /* noop */ }

        const tableEl = document.getElementById('qrisTable');
        if (!tableEl) return;

        this.tables.qris = new Tabulator(tableEl, {
            data: this.getQRISData(),
            layout: "fitColumns",
            pagination: "local",
            paginationSize: 10,
            columns: [
                {title: "TXN ID", field: "txn_id", width: 100},
                {title: "Donatur", field: "donatur", minWidth: 150},
                {title: "Jumlah", field: "amount", formatter: "money", formatterParams: {symbol: "Rp ", precision: 0}},
                {title: "Waktu", field: "timestamp", formatter: "datetime", formatterParams: {outputFormat: "DD/MM/YYYY HH:mm"}},
                {title: "Status", field: "status", formatter: this.statusFormatter},
                {title: "Detail", formatter: this.detailFormatter, width: 80, hozAlign: "center"}
            ]
        });
    }

    // Table Data (Demo Data)
    getDonationData() {
        return [
            {id: 1, donatur: "Ahmad Slamet", program: "Bantuan Pendidikan", amount: 500000, date: "2025-01-30", status: "success"},
            {id: 2, donatur: "Siti Aminah", program: "Program Kesehatan", amount: 750000, date: "2025-01-30", status: "success"},
            {id: 3, donatur: "Budi Santoso", program: "Bantuan Yatim", amount: 1000000, date: "2025-01-29", status: "pending"},
            {id: 4, donatur: "Dewi Sartika", program: "Pembangunan Masjid", amount: 2000000, date: "2025-01-29", status: "success"},
            {id: 5, donatur: "Hasan Ali", program: "Bantuan Bencana", amount: 300000, date: "2025-01-28", status: "success"}
        ];
    }

    getProgramData() {
        return [
            {id: 1, name: "Bantuan Pendidikan Anak Yatim", target: 50000000, collected: 35000000, progress: 70, status: "active"},
            {id: 2, name: "Program Kesehatan Masyarakat", target: 30000000, collected: 25000000, progress: 83, status: "active"},
            {id: 3, name: "Pembangunan Masjid Al-Ikhlas", target: 100000000, collected: 45000000, progress: 45, status: "active"},
            {id: 4, name: "Bantuan Korban Bencana", target: 20000000, collected: 20000000, progress: 100, status: "completed"},
            {id: 5, name: "Santunan Hari Raya", target: 15000000, collected: 8000000, progress: 53, status: "paused"}
        ];
    }

    getQRISData() {
        return [
            {txn_id: "QR001", donatur: "Ahmad S.", amount: 250000, timestamp: "2025-01-31 09:15:30", status: "success"},
            {txn_id: "QR002", donatur: "Siti A.", amount: 500000, timestamp: "2025-01-31 08:45:12", status: "success"},
            {txn_id: "QR003", donatur: "Budi S.", amount: 100000, timestamp: "2025-01-31 07:30:45", status: "pending"},
            {txn_id: "QR004", donatur: "Dewi S.", amount: 750000, timestamp: "2025-01-30 16:20:18", status: "success"},
            {txn_id: "QR005", donatur: "Hasan A.", amount: 300000, timestamp: "2025-01-30 14:10:33", status: "failed"}
        ];
    }

    // Table Formatters
    statusFormatter(cell, formatterParams, onRendered) {
        const value = cell.getValue();
        const statusClasses = {
            'success': 'bg-green-100 text-green-800',
            'pending': 'bg-yellow-100 text-yellow-800',
            'failed': 'bg-red-100 text-red-800',
            'active': 'bg-blue-100 text-blue-800',
            'completed': 'bg-green-100 text-green-800',
            'paused': 'bg-gray-100 text-gray-800'
        };

        const statusLabels = {
            'success': 'Berhasil',
            'pending': 'Pending',
            'failed': 'Gagal',
            'active': 'Aktif',
            'completed': 'Selesai',
            'paused': 'Ditunda'
        };

        const className = statusClasses[value] || 'bg-gray-100 text-gray-800';
        const label = statusLabels[value] || value;

        return `<span class="px-2 py-1 text-xs font-medium rounded-full ${className}">${label}</span>`;
    }

    actionFormatter(cell, formatterParams, onRendered) {
        return `
            <div class="flex space-x-1">
                <button data-action="edit-item" data-row="${cell.getRow().getIndex()}"
                        class="text-blue-600 hover:text-blue-800 p-1" title="Edit">
                    <i class="fas fa-edit"></i>
                </button>
                <button data-action="delete-item" data-row="${cell.getRow().getIndex()}"
                        class="text-red-600 hover:text-red-800 p-1" title="Hapus">
                    <i class="fas fa-trash"></i>
                </button>
            </div>
        `;
    }

    detailFormatter(cell, formatterParams, onRendered) {
        return `
            <button data-action="detail-item" data-row="${cell.getRow().getIndex()}"
                    class="text-green-600 hover:text-green-800 p-1" title="Detail">
                <i class="fas fa-eye"></i>
            </button>
        `;
    }

    // Modal Management
    initializeModals() {
        this.setupModalEvents();
    }

    setupModalEvents() {
        // Close modal when clicking overlay
        document.addEventListener('click', (e) => {
            if (e.target.classList.contains('modal-overlay')) {
                this.closeModal();
            }
        });

        // Close modal with Escape key
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                this.closeModal();
            }
        });
    }

    showModal(content, title = 'Modal') {
        const modal = document.createElement('div');
        modal.className = 'modal-overlay';
        modal.innerHTML = `
            <div class="modal-content">
                <div class="modal-header">
                    <h3 class="modal-title">${title}</h3>
                    <button class="modal-close" data-action="close-modal">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
                <div class="modal-body">
                    ${content}
                </div>
            </div>
        `;
        document.body.appendChild(modal);
        this.currentModal = modal;
    }

    closeModal() {
        if (this.currentModal) {
            this.currentModal.remove();
            this.currentModal = null;
        }
    }

    // Event Listeners
    setupEventListeners() {
        // Search functionality
        this.setupSearchListeners();

        // Export functionality
        this.setupExportListeners();

        // Filter functionality
        this.setupFilterListeners();

        // Refresh Dashboard button
        const refreshBtn = document.getElementById('refreshDashboard');
        if (refreshBtn) {
            refreshBtn.addEventListener('click', () => this.fetchAndRenderDashboardStats(true));
        }
    }

    setupSearchListeners() {
        const searchInputs = document.querySelectorAll('.search-input');
        searchInputs.forEach(input => {
            input.addEventListener('input', (e) => {
                const tableName = e.target.dataset.table;
                if (this.tables[tableName]) {
                    this.tables[tableName].setFilter("donatur", "like", e.target.value);
                }
            });
        });
    }

    setupExportListeners() {
        const exportBtns = document.querySelectorAll('.export-btn');
        exportBtns.forEach(btn => {
            btn.addEventListener('click', (e) => {
                const format = e.target.dataset.format;
                const tableName = e.target.dataset.table;
                this.exportData(tableName, format);
            });
        });
    }

    setupFilterListeners() {
        const filterSelects = document.querySelectorAll('.filter-select');
        filterSelects.forEach(select => {
            select.addEventListener('change', (e) => {
                const tableName = e.target.dataset.table;
                const field = e.target.dataset.field;
                const value = e.target.value;

                if (this.tables[tableName]) {
                    if (value === 'all') {
                        this.tables[tableName].clearFilter(field);
                    } else {
                        this.tables[tableName].setFilter(field, "=", value);
                    }
                }
            });
        });
    }

    // CRUD Operations
    editItem(index) {
        Swal.fire({
            title: 'Edit Item',
            text: 'Fitur edit akan segera tersedia',
            icon: 'info',
            confirmButtonColor: '#10b981'
        });
    }

    deleteItem(index) {
        Swal.fire({
            title: 'Hapus Item',
            text: 'Apakah Anda yakin ingin menghapus item ini?',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#ef4444',
            cancelButtonColor: '#6b7280',
            confirmButtonText: 'Ya, Hapus',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) {
                Swal.fire({
                    title: 'Terhapus!',
                    text: 'Item berhasil dihapus.',
                    icon: 'success',
                    confirmButtonColor: '#10b981'
                });
            }
        });
    }

    showDetail(index) {
        const content = `
            <div class="space-y-4">
                <div>
                    <h4 class="font-semibold text-gray-800">Detail Transaksi</h4>
                    <p class="text-gray-600">Informasi lengkap tentang transaksi ini.</p>
                </div>
                <div class="grid grid-cols-2 gap-4 text-sm">
                    <div>
                        <span class="text-gray-500">ID Transaksi:</span>
                        <span class="font-medium">QR001</span>
                    </div>
                    <div>
                        <span class="text-gray-500">Status:</span>
                        <span class="font-medium text-green-600">Berhasil</span>
                    </div>
                    <div>
                        <span class="text-gray-500">Jumlah:</span>
                        <span class="font-medium">Rp 250.000</span>
                    </div>
                    <div>
                        <span class="text-gray-500">Waktu:</span>
                        <span class="font-medium">31/01/2025 09:15</span>
                    </div>
                </div>
            </div>
        `;
        this.showModal(content, 'Detail Transaksi');
    }

    // Export functionality
    exportData(tableName, format) {
        if (!this.tables[tableName]) return;

        switch(format) {
            case 'excel':
                this.tables[tableName].download("xlsx", `${tableName}_export.xlsx`);
                break;
            case 'csv':
                this.tables[tableName].download("csv", `${tableName}_export.csv`);
                break;
            case 'pdf':
                this.tables[tableName].download("pdf", `${tableName}_export.pdf`, {
                    orientation: "landscape",
                    title: `Laporan ${tableName}`
                });
                break;
        }
    }

    // Refresh data
    refreshData(tableName) {
        if (!this.tables[tableName]) return;

        // Show loading state
        Swal.fire({
            title: 'Memuat data...',
            allowOutsideClick: false,
            didOpen: () => {
                Swal.showLoading();
            }
        });

        // Simulate API call
        setTimeout(() => {
            // Refresh table data here
            Swal.close();

            Swal.fire({
                title: 'Berhasil!',
                text: 'Data berhasil diperbarui',
                icon: 'success',
                timer: 1500,
                showConfirmButton: false
            });
        }, 1000);
    }

    // ===== Dashboard Live Stats =====
    async fetchAndRenderDashboardStats(showToast = false) {
        const url = this.apiBase + 'beranda/stats.php';
        try {
            const resp = await fetch(url, { credentials: 'same-origin' });
            if (!resp.ok) throw new Error('HTTP ' + resp.status);
            const json = await resp.json();
            if (!json.success || !json.data) throw new Error('Invalid payload');

            this.updateStatsCards(json.data);
            this.updateLastUpdate(json.timestamp || new Date().toISOString());

            if (showToast && window.Swal) {
                Swal.fire({
                    title: 'Tersinkron!',
                    text: 'Data dashboard telah diperbarui',
                    icon: 'success',
                    timer: 1200,
                    showConfirmButton: false
                });
            }
        } catch (err) {
            console.error('Gagal memuat stats:', err);
            if (showToast && window.Swal) {
                Swal.fire({
                    title: 'Gagal memuat',
                    text: 'Tidak dapat mengambil data dashboard',
                    icon: 'error'
                });
            }
        }
    }

    updateStatsCards(data) {
        // total_donations -> #totalDonasi
        const elTotalDonasi = document.getElementById('totalDonasi');
        if (elTotalDonasi && typeof data.total_donations !== 'undefined') {
            elTotalDonasi.textContent = 'Rp ' + this.formatNumberID(data.total_donations);
        }

        // total_donors -> #totalDonatur
        const elTotalDonatur = document.getElementById('totalDonatur');
        if (elTotalDonatur && typeof data.total_donors !== 'undefined') {
            elTotalDonatur.textContent = this.formatNumberID(data.total_donors);
        }

        // active_programs -> #programAktif
        const elProgramAktif = document.getElementById('programAktif');
        if (elProgramAktif && typeof data.active_programs !== 'undefined') {
            elProgramAktif.textContent = this.formatNumberID(data.active_programs);
        }

        // completed_programs or today_count can be mapped to pendingVerifikasi if needed
        const elPending = document.getElementById('pendingVerifikasi');
        if (elPending) {
            const val = (typeof data.today_count !== 'undefined') ? data.today_count : (data.completed_programs || 0);
            elPending.textContent = this.formatNumberID(val);
        }
    }

    updateLastUpdate(ts) {
        const el = document.getElementById('lastUpdate');
        if (!el) return;
        const d = new Date(ts);
        const pad = (n) => (n < 10 ? '0' + n : '' + n);
        const human = `${pad(d.getDate())}/${pad(d.getMonth()+1)}/${d.getFullYear()} ${pad(d.getHours())}:${pad(d.getMinutes())}:${pad(d.getSeconds())}`;
        el.textContent = `Terakhir diperbarui: ${human}`;
    }

    formatNumberID(x) {
        try { return (x ?? 0).toLocaleString('id-ID'); } catch (e) { return String(x ?? 0); }
    }
}

// Initialize when DOM is ready
let adminModules;
document.addEventListener('DOMContentLoaded', function() {
    adminModules = new AdminDashboardModules();
    // Prevent Tabulator duplication on laporan program tab (custom table) by removing Tabulator instances if present
    try {
        if (document.querySelector('#program-tab #programTableBody')) {
            if (adminModules && adminModules.tables && adminModules.tables.program) {
                if (window.isDevelopment) console.log('[Tabulator] Removing default program table to avoid duplication in laporan');
                try { adminModules.tables.program.destroy?.(); } catch(_){}
                delete adminModules.tables.program;
            }
        }
    } catch(_){}
    if (window.isDevelopment) {
        console.log('%c[DELEGATION] AdminDashboardModules initialized', 'color:#10b981');
        console.log('%c[DELEGATION] Cek fungsi global tersedia?', 'color:#10b981', {
            logout: typeof window.logout,
            openProfileModal: typeof window.openProfileModal,
            changeProfilePhoto: typeof window.changeProfilePhoto,
            editProfile: typeof window.editProfile,
            changePassword: typeof window.changePassword
        });
    }

    // Global delegation for newly converted data-action elements (CSP compliant)
    document.addEventListener('click', function(e){
        const btn = e.target.closest('[data-action]');
        if(!btn) return;
        const action = btn.getAttribute('data-action');
        if (window.isDevelopment) {
            console.log('%c[DELEGATION] Click action=' + action, 'color:#2563eb', {
                time: new Date().toISOString(),
                target: e.target,
                btn: btn,
                globalFns: {
                    logout: typeof window.logout,
                    openProfileModal: typeof window.openProfileModal
                }
            });
        }
        switch(action){
            case 'open-profile-modal':
                if (typeof openProfileModal === 'function') {
                    if (window.isDevelopment) console.log('[DELEGATION] Menjalankan openProfileModal langsung');
                    openProfileModal();
                } else {
                    let attempts = 0;
                    const retry = () => {
                        attempts++;
                        if (window.isDevelopment) console.log('[DELEGATION][retry openProfileModal] attempt', attempts, 'tipe=', typeof openProfileModal);
                        if (typeof openProfileModal === 'function') { if(window.isDevelopment) console.log('[DELEGATION] openProfileModal tersedia pada attempt', attempts); openProfileModal(); return; }
                        if (attempts < 10) setTimeout(retry, 120);
                        else if (window.isDevelopment) console.warn('[DELEGATION] Gagal mendapatkan openProfileModal setelah retry');
                    };
                    retry();
                }
                break;
            case 'logout':
                if (typeof logout === 'function') {
                    if (window.isDevelopment) console.log('[DELEGATION] Menjalankan logout langsung');
                    logout();
                } else {
                    let tries = 0;
                    const retryL = () => {
                        tries++;
                        if (window.isDevelopment) console.log('[DELEGATION][retry logout] attempt', tries, 'tipe=', typeof logout);
                        if (typeof logout === 'function') { if(window.isDevelopment) console.log('[DELEGATION] logout tersedia pada attempt', tries); logout(); return; }
                        if (tries < 10) setTimeout(retryL, 120);
                        else if (window.isDevelopment) console.warn('[DELEGATION] Gagal mendapatkan logout setelah retry');
                    };
                    retryL();
                }
                break;
            case 'change-profile-photo':
                if (typeof changeProfilePhoto === 'function') changeProfilePhoto();
                break;
            case 'edit-profile':
                if (typeof editProfile === 'function') editProfile();
                break;
            case 'change-password':
                if (typeof changePassword === 'function') changePassword();
                break;
            case 'toggle-password': {
                const targetId = btn.getAttribute('data-target');
                if (targetId) {
                    const input = document.getElementById(targetId);
                    if (input) {
                        const icon = document.getElementById(targetId + '-icon');
                        if (input.type === 'password') { input.type = 'text'; if(icon) icon.classList.replace('fa-eye','fa-eye-slash'); }
                        else { input.type = 'password'; if(icon) icon.classList.replace('fa-eye-slash','fa-eye'); }
                    }
                }
                break; }
            case 'toggle-faq': {
                const idx = btn.getAttribute('data-faq-index');
                if (typeof toggleFAQ === 'function' && idx) toggleFAQ(parseInt(idx,10));
                break; }
            case 'history-back':
                history.back();
                e.preventDefault();
                break;
            case 'edit-item': {
                const row = btn.getAttribute('data-row');
                if (adminModules) adminModules.editItem(row);
                break; }
            case 'delete-item': {
                const row = btn.getAttribute('data-row');
                if (adminModules) adminModules.deleteItem(row);
                break; }
            case 'detail-item': {
                const row = btn.getAttribute('data-row');
                if (adminModules) adminModules.showDetail(row);
                break; }
            case 'close-modal':
                if (adminModules) adminModules.closeModal();
                break;
        }
    });

    // Image fallback handler (replaces inline onerror)
    function attachImgFallback(img){
        if(!img || img.dataset._fallbackBound) return;
        img.dataset._fallbackBound = '1';
        const fallback = img.getAttribute('data-fallback');
        if(!fallback) return;
        img.addEventListener('error', function(){
            if (img.src.endsWith(fallback)) return; // avoid loops
            img.src = fallback;
        });
    }
    document.querySelectorAll('img.js-img-fallback').forEach(attachImgFallback);
    const mo = new MutationObserver(muts => {
        muts.forEach(m => m.addedNodes.forEach(n => {
            if (n.nodeType === 1) {
                if (n.matches && n.matches('img.js-img-fallback')) attachImgFallback(n);
                n.querySelectorAll && n.querySelectorAll('img.js-img-fallback').forEach(attachImgFallback);
            }
        }));
    });
    mo.observe(document.documentElement, {subtree:true, childList:true});
});
