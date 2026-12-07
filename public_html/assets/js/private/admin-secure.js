/**
 * ADMIN PRIVATE JAVASCRIPT - PROTECTED
 * File ini hanya bisa diakses melalui sistem autentikasi admin
 * Mengandung logika bisnis sensitif untuk dashboard admin
 */

class SecureAdminSystem {
    constructor() {
        const getBase = (typeof window !== 'undefined' && typeof window.getBaseUrl === 'function') ? window.getBaseUrl : () => (window.BASE_URL || '/');
        this.apiEndpoint = getBase() + 'api/admin/';
        this.csrfToken = null;
        this.sessionTimeout = 1800000; // 30 menit
        this.sessionInterval = null; // Make it accessible
        this.init();
    }

    init() {
        this.setupCSRF();
        this.setupSessionManager();
        this.setupSecurityListeners();
        this.initComponents();
        this.preventDebugging();

        // Make instance globally accessible for logout
        window.secureAdmin = this;
    }

    // Protected CSRF Setup
    setupCSRF() {
        const token = document.querySelector('meta[name="csrf-token"]');
        if (token) {
            this.csrfToken = token.getAttribute('content');
        }
    }

    // Protected Session Management
    setupSessionManager() {
        this.sessionInterval = setInterval(() => {
            this.checkSession();
        }, 60000); // Check setiap menit

        // Reset timer pada aktivitas user
        document.addEventListener('click', () => this.resetSessionTimer());
        document.addEventListener('keypress', () => this.resetSessionTimer());
    }

    checkSession() {
        // Gunakan ApiClient jika tersedia untuk standar header & kredensial
        const doCheck = async () => {
            try {
                if (window.ApiClient) {
                    const data = await window.ApiClient.postJson('admin/check-session', {});
                    if (!data.valid) {
                        const loginTime = sessionStorage.getItem('recent_login_time');
                        const now = Date.now();
                        if (loginTime && (now - parseInt(loginTime)) < 30000) {
                            console.log('Grace period for recent login');
                            return;
                        }
                        this.forceLogout();
                    }
                } else {
                    // Fallback fetch lama
                    const res = await fetch(this.apiEndpoint + 'check-session', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': this.csrfToken },
                        credentials: 'same-origin'
                    });
                    const data = await res.json();
                    if (!data.valid) {
                        const loginTime = sessionStorage.getItem('recent_login_time');
                        const now = Date.now();
                        if (loginTime && (now - parseInt(loginTime)) < 30000) {
                            console.log('Grace period for recent login');
                            return;
                        }
                        this.forceLogout();
                    }
                }
            } catch (error) {
                console.error('Session check error:', error);
            }
        };
        doCheck();
    }

    resetSessionTimer() {
        clearInterval(this.sessionInterval);
        this.setupSessionManager();
    }

    forceLogout() {
        Swal.fire({
            title: 'Sesi Berakhir',
            text: 'Sesi Anda telah berakhir. Silakan login kembali.',
            icon: 'warning',
            confirmButtonText: 'Login Kembali',
            allowOutsideClick: false
        }).then(() => {
            const getBase = (typeof window !== 'undefined' && typeof window.getBaseUrl === 'function') ? window.getBaseUrl : () => (window.BASE_URL || '/');
            window.location.href = getBase() + 'req-init50-login1';
        });
    }

    // Protected Security Listeners
    setupSecurityListeners() {
        // In development mode, relax security to allow debugging
        if (window.isDevelopment) {
            try { console.warn('Admin Secure: development mode detected. Security listeners are relaxed (right-click and DevTools allowed).'); } catch (_) {}
            return; // Skip attaching blocking listeners in dev
        }
        // Disable right click
        document.addEventListener('contextmenu', (e) => {
            e.preventDefault();
            return false;
        });

        // Disable F12, Ctrl+Shift+I, etc.
        document.addEventListener('keydown', (e) => {
            if (e.key === 'F12' ||
                (e.ctrlKey && e.shiftKey && e.key === 'I') ||
                (e.ctrlKey && e.shiftKey && e.key === 'C') ||
                (e.ctrlKey && e.key === 'u')) {
                e.preventDefault();
                return false;
            }
        });

        // Detect dev tools
        let devtools = false;
        setInterval(() => {
            if (window.outerHeight - window.innerHeight > 200 ||
                window.outerWidth - window.innerWidth > 200) {
                if (!devtools) {
                    devtools = true;
                    this.handleDevToolsDetection();
                }
            } else {
                devtools = false;
            }
        }, 500);
    }

    handleDevToolsDetection() {
        // Do nothing in development mode
        if (window.isDevelopment) {
            try { console.warn('Admin Secure: DevTools detected but allowed in development mode.'); } catch (_) {}
            return;
        }
        document.body.innerHTML = '<div style="text-align:center;padding:50px;"><h1>Access Denied</h1><p>Developer tools detected. Please close and refresh.</p></div>';
        setTimeout(() => {
            const getBase = (typeof window !== 'undefined' && typeof window.getBaseUrl === 'function') ? window.getBaseUrl : () => (window.BASE_URL || '/');
            window.location.href = getBase() + 'req-init50-login1';
        }, 3000);
    }

    // Protected Anti-debugging
    preventDebugging() {
        // Hindari penggunaan 'debugger' di production untuk mencegah break tak disengaja
        // Jika butuh, aktifkan hanya saat development melalui window.isDevelopment
        if (window.isDevelopment) {
            // Peringatan ramah saat dev
            try { console.warn('Mode development aktif: fitur anti-debug minimal.'); } catch (_) {}
        }
    }

    // Protected Components Initialization
    initComponents() {
        this.initCharts();
        this.initDataTables();
        this.initModals();
        this.initForms();
        this.initDocumentationManager();
    }

    // Protected Chart Management
    initCharts() {
        if (typeof Chart !== 'undefined') {
            this.charts = {};

            // Revenue Chart
            const revenueCtx = document.getElementById('revenueChart');
            if (revenueCtx) {
                this.charts.revenue = new Chart(revenueCtx, {
                    type: 'line',
                    data: {
                        labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun'],
                        datasets: [{
                            label: 'Revenue',
                            data: [12, 19, 3, 5, 2, 3],
                            borderColor: '#4CAF50',
                            backgroundColor: 'rgba(76, 175, 80, 0.1)',
                            borderWidth: 3,
                            fill: true,
                            tension: 0.4
                        }]
                    },
                    options: {
                        responsive: true,
                        plugins: {
                            legend: {
                                display: false
                            }
                        },
                        scales: {
                            y: {
                                beginAtZero: true,
                                grid: {
                                    color: 'rgba(0,0,0,0.1)'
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

            // Donation Chart
            const donationCtx = document.getElementById('donationChart');
            if (donationCtx) {
                this.charts.donation = new Chart(donationCtx, {
                    type: 'doughnut',
                    data: {
                        labels: ['Program A', 'Program B', 'Program C'],
                        datasets: [{
                            data: [300, 150, 100],
                            backgroundColor: [
                                '#4CAF50',
                                '#2196F3',
                                '#FF9800'
                            ],
                            borderWidth: 0
                        }]
                    },
                    options: {
                        responsive: true,
                        plugins: {
                            legend: {
                                position: 'bottom'
                            }
                        }
                    }
                });
            }
        }
    }

    // Protected Data Tables
    initDataTables() {
        if (typeof Tabulator !== 'undefined') {
            this.tables = {};

            // Users Table
            const usersTable = document.getElementById('usersTable');
            const authHeader = (window.ApiClient && window.ApiClient.getAuthToken && window.ApiClient.getAuthToken()) ? { 'Authorization': `Bearer ${window.ApiClient.getAuthToken()}` } : {};
            if (usersTable) {
                this.tables.users = new Tabulator('#usersTable', {
                    ajaxURL: this.apiEndpoint + 'users',
                    ajaxConfig: {
                        headers: {
                            'X-CSRF-Token': this.csrfToken,
                            ...authHeader
                        }
                    },
                    pagination: 'local',
                    paginationSize: 10,
                    layout: 'fitColumns',
                    responsiveLayout: 'hide',
                    columns: [
                        {title: 'ID', field: 'id', width: 80},
                        {title: 'Nama', field: 'nama', editor: 'input'},
                        {title: 'Email', field: 'email', editor: 'input'},
                        {title: 'Role', field: 'role', editor: 'select', editorParams: {values: ['admin', 'user']}},
                        {title: 'Status', field: 'status', formatter: 'tickCross', editor: 'tickCross'},
                        {title: 'Aksi', formatter: this.actionFormatter.bind(this), width: 120}
                    ]
                });
            }

            // Donations Table
            const donationsTable = document.getElementById('donationsTable');
            if (donationsTable) {
                this.tables.donations = new Tabulator('#donationsTable', {
                    ajaxURL: this.apiEndpoint + 'donations',
                    ajaxConfig: {
                        headers: {
                            'X-CSRF-Token': this.csrfToken,
                            ...authHeader
                        }
                    },
                    pagination: 'local',
                    paginationSize: 15,
                    layout: 'fitColumns',
                    columns: [
                        {title: 'ID', field: 'id', width: 80},
                        {title: 'Donatur', field: 'donatur'},
                        {title: 'Program', field: 'program'},
                        {title: 'Jumlah', field: 'jumlah', formatter: 'money', formatterParams: {symbol: 'Rp '}},
                        {title: 'Tanggal', field: 'tanggal', formatter: 'datetime'},
                        {title: 'Status', field: 'status', formatter: this.statusFormatter},
                        {title: 'Aksi', formatter: this.actionFormatter.bind(this), width: 120}
                    ]
                });
            }
        }
    }

    actionFormatter(cell) {
        return `
            <button class="secure-btn-edit" onclick="secureAdmin.editRecord('${cell.getData().id}')">
                <i class="fas fa-edit"></i>
            </button>
            <button class="secure-btn-delete" onclick="secureAdmin.deleteRecord('${cell.getData().id}')">
                <i class="fas fa-trash"></i>
            </button>
        `;
    }

    statusFormatter(cell) {
        const status = cell.getValue();
        const color = status === 'active' ? '#4CAF50' : '#f44336';
        return `<span style="color: ${color}; font-weight: bold;">${status}</span>`;
    }

    // Protected CRUD Operations
    editRecord(id) {
        this.openModal('editModal');
        this.loadRecordData(id);
    }

    deleteRecord(id) {
        Swal.fire({
            title: 'Konfirmasi Hapus',
            text: 'Apakah Anda yakin ingin menghapus data ini?',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Ya, Hapus!',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) {
                this.performDelete(id);
            }
        });
    }

    performDelete(id) {
        const run = async () => {
            try {
                if (window.ApiClient) {
                    const data = await window.ApiClient.del('admin/delete/' + id);
                    if (data && data.success) {
                        this.showNotification('Data berhasil dihapus', 'success');
                        this.refreshTables();
                    } else {
                        this.showNotification('Gagal menghapus data', 'error');
                    }
                } else {
                    const res = await fetch(this.apiEndpoint + 'delete/' + id, { method: 'DELETE', headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': this.csrfToken }, credentials: 'same-origin' });
                    const data = await res.json();
                    if (data.success) { this.showNotification('Data berhasil dihapus', 'success'); this.refreshTables(); }
                    else { this.showNotification('Gagal menghapus data', 'error'); }
                }
            } catch (_) {
                this.showNotification('Error sistem', 'error');
            }
        };
        run();
    }

    // Protected Modal Management
    initModals() {
        document.querySelectorAll('[data-modal]').forEach(trigger => {
            trigger.addEventListener('click', (e) => {
                e.preventDefault();
                const modalId = trigger.getAttribute('data-modal');
                this.openModal(modalId);
            });
        });

        document.querySelectorAll('.modal-close').forEach(closeBtn => {
            closeBtn.addEventListener('click', (e) => {
                e.preventDefault();
                this.closeModal(closeBtn.closest('.secure-modal').id);
            });
        });
    }

    openModal(modalId) {
        const modal = document.getElementById(modalId);
        if (modal) {
            modal.style.display = 'flex';
            document.body.style.overflow = 'hidden';
            modal.querySelector('.secure-modal-content').classList.add('secure-fade-in');
        }
    }

    closeModal(modalId) {
        const modal = document.getElementById(modalId);
        if (modal) {
            modal.style.display = 'none';
            document.body.style.overflow = 'auto';
        }
    }

    // Protected Form Management
    initForms() {
        document.querySelectorAll('.secure-form').forEach(form => {
            form.addEventListener('submit', (e) => {
                e.preventDefault();
                this.handleFormSubmit(form);
            });
        });

        // Animated labels
        document.querySelectorAll('.secure-form-input').forEach(input => {
            input.addEventListener('focus', () => {
                input.parentElement.classList.add('focused');
            });

            input.addEventListener('blur', () => {
                if (!input.value) {
                    input.parentElement.classList.remove('focused');
                }
            });
        });
    }

    handleFormSubmit(form) {
        const formData = new FormData(form);
        formData.append('csrf_token', this.csrfToken);

        const submitBtn = form.querySelector('button[type="submit"]');
        const originalText = submitBtn.innerHTML;
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing...';
        submitBtn.disabled = true;

        const run = async () => {
            try {
                let data;
                if (window.ApiClient) {
                    data = await window.ApiClient.postForm(form.action, formData);
                } else {
                    const res = await fetch(form.action, { method: 'POST', body: formData, credentials: 'same-origin' });
                    data = await res.json();
                }
                if (data && data.success) {
                    this.showNotification(data.message || 'Data berhasil disimpan', 'success');
                    form.reset();
                    this.closeModal(form.closest('.secure-modal').id);
                    this.refreshTables();
                } else {
                    this.showNotification((data && data.message) || 'Gagal menyimpan data', 'error');
                }
            } catch (_) {
                this.showNotification('Error sistem', 'error');
            } finally {
                submitBtn.innerHTML = originalText;
                submitBtn.disabled = false;
            }
        };
        run();
    }

    // Protected Notification System
    showNotification(message, type = 'info') {
        const notification = document.createElement('div');
        notification.className = `secure-notification ${type}`;
        notification.innerHTML = `
            <i class="fas fa-${this.getNotificationIcon(type)}"></i>
            ${message}
        `;

        document.body.appendChild(notification);

        setTimeout(() => {
            notification.classList.add('show');
        }, 100);

        setTimeout(() => {
            notification.classList.remove('show');
            setTimeout(() => {
                document.body.removeChild(notification);
            }, 400);
        }, 3000);
    }

    getNotificationIcon(type) {
        const icons = {
            success: 'check-circle',
            error: 'exclamation-circle',
            warning: 'exclamation-triangle',
            info: 'info-circle'
        };
        return icons[type] || 'info-circle';
    }

    // Protected Utility Methods
    refreshTables() {
        Object.values(this.tables).forEach(table => {
            table.setData();
        });
    }

    loadRecordData(id) {
        const run = async () => {
            try {
                let data;
                if (window.ApiClient) {
                    data = await window.ApiClient.get('admin/get/' + id);
                } else {
                    const res = await fetch(this.apiEndpoint + 'get/' + id, { headers: { 'X-CSRF-Token': this.csrfToken }, credentials: 'same-origin' });
                    data = await res.json();
                }
                this.populateForm(data);
            } catch (_) {
                this.showNotification('Gagal memuat data', 'error');
            }
        };
        run();
    }

    populateForm(data) {
        Object.keys(data).forEach(key => {
            const input = document.querySelector(`[name="${key}"]`);
            if (input) {
                input.value = data[key];
                if (input.classList.contains('secure-form-input')) {
                    input.parentElement.classList.add('focused');
                }
            }
        });
    }

    // Protected Export Functions
    exportData(format = 'excel') {
        const table = this.tables.donations || this.tables.users;
        if (table) {
            if (format === 'excel') {
                table.download('xlsx', 'data-export.xlsx');
            } else if (format === 'pdf') {
                table.download('pdf', 'data-export.pdf', {
                    orientation: 'landscape',
                    title: 'Data Export'
                });
            }
        }
    }

    // Initialize Documentation Manager for dokumentasi page
    initDocumentationManager() {
        // Check if we're on the dokumentasi page
        const currentPage = window.location.pathname;
        const documentationTable = document.getElementById('documentationTableBody');

        console.log('🔍 Checking for documentation page...');
        console.log('📍 Current page:', currentPage);
        console.log('📋 Table element found:', !!documentationTable);

        if (currentPage.includes('dokumentasi') || documentationTable) {
            console.log('🚀 Initializing Documentation Manager...');

            // Import and initialize DokumentasiManager
            import('./managers/DokumentasiManager.js')
                .then(({ DokumentasiManager }) => {
                    console.log('📦 DokumentasiManager module imported successfully');
                    this.documentationManager = new DokumentasiManager();
                    this.documentationManager.initialize();
                    console.log('✅ Documentation Manager initialized successfully');

                    // Make it globally accessible for debugging
                    window.docManager = this.documentationManager;
                })
                .catch(error => {
                    console.error('❌ Failed to initialize Documentation Manager:', error);
                    console.error('💥 Error details:', error.message);
                    console.error('📚 Stack trace:', error.stack);
                });
        } else {
            console.log('ℹ️ Not on documentation page, skipping Documentation Manager initialization');
        }
    }
}

// Initialize secure admin system when DOM is ready
document.addEventListener('DOMContentLoaded', () => {
    window.secureAdmin = new SecureAdminSystem();
});

// Protected cleanup on page unload
window.addEventListener('beforeunload', () => {
    if (window.secureAdmin && window.secureAdmin.sessionInterval) {
        clearInterval(window.secureAdmin.sessionInterval);
    }
});
