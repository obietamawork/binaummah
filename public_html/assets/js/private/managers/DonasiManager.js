/**
 * DonasiManager - Manages donation page functionality
 * Handles donation listing, filtering, CRUD operations, and real-time updates
 * Extends BaseManager for common functionality
 */

import { BaseManager } from './BaseManager.js';
import { formatJakartaTime, formatJakartaDate } from '../utils/time.js';
// NOTE: DonasiSSE akan di-load secara dinamis melalui secure loader

export class DonasiManager extends BaseManager {
    _dataTable = null;
    _filters = new Map();
    _currentPage = 1;
    _totalPages = 1;
    _pageSize = 10;
    _donasiSSE = null;
    _refreshTimer = null;
    _refreshDelayMs = 1200;
    // Sorting state
    _sortBy = 'created_at';
    _sortDir = 'desc';

    constructor() {
        super();

        this.moduleName = 'donasi';

        // DOM helper method
        this.$ = (selector) => document.querySelector(selector);

        // Additional format helper
        this.formatTime = (dateString) => {
            if (!dateString) return '-';
            return formatJakartaTime(dateString, { includeSeconds: false });
        };

        // Override date formatter to force Asia/Jakarta date
        this.formatDate = (dateString) => {
            if (!dateString) return '-';
            return formatJakartaDate(dateString);
        };

        // Make this available globally for debugging
        window.donasiManager = this;

        // Add global debug functions
        window.debugDonasiManager = () => {
            console.log('🔍 Donasi Manager Debug Info:');
            console.log('📍 Module name:', this.moduleName);
            console.log('📍 Elements:', this.elements);
            console.log('📍 Config:', this.config);
            console.log('📍 Filters:', this._filters);
            console.log('📍 Current page:', this._currentPage);
            console.log('📍 Page size:', this._pageSize);
        };

        window.testDonasiTable = () => {
            console.log('🧪 Testing donasi table...');
            this._loadDonations();
        };

        // DonasiSSE akan diinisialisasi di init() setelah dynamic import
        this._donasiSSE = null;

        this.config = {
            ...this.config,
            apiEndpoints: {
                ...( (() => { const B = (this.BASE || '').replace(/\/+$/, ''); return {
                    list: `${B}/api/donasi/list.php`,
                    detail: `${B}/api/donasi/detail.php`,
                    create: `${B}/api/donasi/create.php`,
                    update: `${B}/api/donasi/update.php`,
                    delete: `${B}/api/donasi/delete.php`,
                    export: `${B}/api/donasi/export.php`,
                    verify: `${B}/api/donasi/verify.php`
                }; })() )
            },
            pagination: {
                itemsPerPage: 10,
                maxVisiblePages: 5
            },
            filters: {
                status: 'all',
                dateRange: 'all',
                amount: 'all',
                method: 'all'
            }
        };

        // Initialize filters with default values
        Object.entries(this.config.filters).forEach(([key, value]) => {
            this._filters.set(key, value);
        });

        // Default sorting matches API default (status-aware timestamp DESC)
        this._sortBy = 'created_at';
        this._sortDir = 'desc';
    }

    /**
     * Initialize donation manager
     */
    async init() {
        this.log('🚀 Initializing Donation Manager...');
        console.log('🔍 DonasiManager onInitialize called');

        try {
            // Dynamic import DonasiSSE via secure loader
            try {
                const url = (window.SECURE_MODULES && window.SECURE_MODULES['sse/DonasiSSE.js']) || null;
                let mod;
                if (url) {
                    mod = await import(url);
                } else {
                    // Fallback untuk development
                    mod = await import('../sse/DonasiSSE.js');
                }
                if (mod && (mod.DonasiSSE || mod.default)) {
                    const DonasiSSEClass = mod.DonasiSSE || mod.default;
                    this._donasiSSE = new DonasiSSEClass();
                } else {
                    console.warn('⚠️ DonasiSSE module loaded without expected export');
                }
            } catch (e) {
                console.error('❌ Failed to dynamically import DonasiSSE:', e);
                this._donasiSSE = null;
            }

            // Wait for DOM to be ready
            console.log('⏳ Waiting for DOM ready...');
            await new Promise(resolve => {
                if (document.readyState === 'loading') {
                    document.addEventListener('DOMContentLoaded', resolve);
                } else {
                    resolve();
                }
            });

            // Setup DOM elements
            console.log('🔧 Setting up DOM elements...');
            this._setupDOMElements();

            // Setup event listeners
            console.log('🔧 Setting up event listeners...');
            this._setupEventListeners();

            // Initialize data table
            console.log('🔧 Initializing data table...');
            await this._initializeDataTable();

            // Load initial data
            console.log('🔧 Loading donations data...');
            await this._loadDonations();

            console.log('🔧 Loading stats data...');
            await this._loadStats();

            // Setup real-time updates
            console.log('🔧 Setting up real-time updates...');
            this._setupRealtimeUpdates();

            this.log('✅ Donation Manager initialized successfully');
            console.log('✅ DonasiManager fully initialized');

        } catch (error) {
            this.error('❌ Failed to initialize Donation Manager:', error);
            console.error('❌ DonasiManager initialization failed:', error);
            throw error;
        }
    }

    /**
     * Render donation rows into table body
     */
    _renderDonations(list) {
        const tbody = this.elements?.tableBody;
        if (!tbody) return;
        if (!Array.isArray(list)) list = [];

        const rowsHtml = list.map(item => {
            const statusClass = this._getStatusClass(item.status);
            const amount = this.formatCurrency(item.amount);
            const date = this.formatDate(item.created_at);
            const time = this.formatTime(item.created_at);
            return `
                <tr class="hover:bg-gray-50">
                    <td class="px-6 py-4 whitespace-nowrap font-mono text-sm text-gray-900">${item.ref || '-'}</td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                        <div class="flex flex-col">
                            <span>${item.donor_name || 'Anonim'}</span>
                            ${item.donor_phone ? `<span class="text-xs text-gray-500">${item.donor_phone}</span>` : ''}
                        </div>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm">
                        <div class="flex flex-col">
                            <span class="font-semibold text-green-600">${amount}</span>
                            <span class="text-xs text-gray-500 flex items-center gap-1">
                                <i class="${this._getMethodIcon(item.payment_method_id)}"></i>
                                ${this._getMethodName(item.payment_method_id)}
                            </span>
                        </div>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">${item.program || 'Program Umum'}</td>
                    <td class="px-6 py-4 whitespace-nowrap">
                        <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium ${statusClass}">
                            ${this._getStatusText(item.status)}
                        </span>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-700">${date} <span class="text-gray-400">${time}</span></td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm">
                        <button class="text-blue-600 hover:text-blue-800 mr-3" data-action="view" data-id="${item.id}"><i class="fas fa-eye"></i></button>
                        ${item.status === 'pending' ? `
                            <button class="text-green-600 hover:text-green-800 mr-2" data-action="verify" data-id="${item.id}"><i class="fas fa-check-circle"></i></button>
                            <button class="text-red-600 hover:text-red-800" data-action="reject" data-id="${item.id}"><i class="fas fa-times-circle"></i></button>
                        ` : ''}
                    </td>
                </tr>
            `;
        }).join('');

        tbody.innerHTML = rowsHtml || `<tr><td colspan="7" class="px-6 py-10 text-center text-gray-500">Tidak ada data</td></tr>`;
    }

    /**
     * Update statistics cards
     */
    _updateStats(stats) {
        // Terima berbagai alias dari stats.php; aman bila tidak ada
        if (!stats || typeof stats !== 'object') return;

        const totalDonasi = stats.totalDonasi ?? stats.total_amount ?? null;
        const totalDonatur = stats.totalDonatur ?? stats.total_donors ?? null;
        const totalDonaturBaru = stats.totalDonaturBaru ?? stats.newDonors ?? null;
        const totalTransaksi = stats.totalTransaksi ?? stats.total_transactions ?? null;
        const rata2 = stats.rataRataDonasi ?? stats.avg_amount ?? null;
        const pending = stats.pendingVerifikasi ?? stats.pendingCount ?? stats.pending_verification ?? null;

        if (this.elements?.totalDonasi && totalDonasi !== null) this.elements.totalDonasi.textContent = this.formatCurrency(totalDonasi);
        if (this.elements?.totalDonatur && totalDonatur !== null) this.elements.totalDonatur.textContent = new Intl.NumberFormat('id-ID').format(totalDonatur);
        // Opsional: total donatur baru
        const elNewDonors = document.querySelector('#totalDonaturBaru, #newDonors');
        if (elNewDonors && totalDonaturBaru !== null) elNewDonors.textContent = new Intl.NumberFormat('id-ID').format(totalDonaturBaru);
        if (this.elements?.totalTransaksi && totalTransaksi !== null) this.elements.totalTransaksi.textContent = new Intl.NumberFormat('id-ID').format(totalTransaksi);
        if (this.elements?.rataRataPerDonasi && rata2 !== null) this.elements.rataRataPerDonasi.textContent = this.formatCurrency(rata2);
        // Opsi elemen untuk pending verifikasi jika tersedia di layout
        const elPending = document.querySelector('#pendingVerifikasi, #pendingVerification, #pendingCount');
        if (elPending && pending !== null) elPending.textContent = new Intl.NumberFormat('id-ID').format(pending);
    }

    /**
     * Render pagination controls
     */
    _renderPagination(pagination) {
        const container = this.elements?.pagination;
        if (!container) return;

        const current = Number(pagination.current_page || this._currentPage || 1);
        const total = Number(pagination.total_pages || this._totalPages || 1);
        this._currentPage = current;
        this._totalPages = total;

        const prevDisabled = current <= 1 ? 'opacity-50 pointer-events-none' : '';
        const nextDisabled = current >= total ? 'opacity-50 pointer-events-none' : '';

        const html = `
            <div class="flex items-center justify-between px-4 py-3">
                <button class="px-3 py-1 border rounded ${prevDisabled}" data-action="page" data-page="${current - 1}">Sebelumnya</button>
                <div class="text-sm text-gray-600">Halaman <span class="font-semibold">${current}</span> dari <span class="font-semibold">${total}</span></div>
                <button class="px-3 py-1 border rounded ${nextDisabled}" data-action="page" data-page="${current + 1}">Berikutnya</button>
            </div>
        `;
        container.innerHTML = html;
    }

    /**
     * Update table info (showing range and totals)
     */
    _updateTableInfo(pagination) {
        const showingStart = pagination.showing_start ?? 0;
        const showingEnd = pagination.showing_end ?? 0;
        const total = pagination.total_records ?? 0;
    const totalAll = pagination.total_records_all ?? null;

        if (this.elements?.showingStart) this.elements.showingStart.textContent = showingStart;
        if (this.elements?.showingEnd) this.elements.showingEnd.textContent = showingEnd;
        if (this.elements?.totalRows) this.elements.totalRows.textContent = total;
    const elAll = document.getElementById('totalAllRows');
    if (elAll && totalAll !== null) elAll.textContent = new Intl.NumberFormat('id-ID').format(totalAll);
    }

    /**
     * Handle page change from pagination buttons
     */
    _handlePageChange(page) {
        const total = Number(this._totalPages || 1);
        let target = Number(page);
        if (isNaN(target)) return;
        if (target < 1) target = 1;
        if (target > total) target = total;
        if (target === this._currentPage) return;
        this._currentPage = target;
        this._loadDonations();
    }

    /**
     * Setup real-time updates via DonasiSSE if available
     */
    _setupRealtimeUpdates() {
        try {
            if (this._donasiSSE && typeof this._donasiSSE.start === 'function') {
                // Dengarkan custom events dari DonasiSSE
                document.addEventListener('donasi-sse:donation-received', async () => {
                    await this._loadDonations();
                    await this._loadStats();
                    console.log('🔄 Auto-refresh triggered by donation-received event');
                });
                document.addEventListener('donasi-sse:donation-verified', async () => {
                    await this._loadDonations();
                    await this._loadStats();
                    console.log('🔄 Auto-refresh triggered by donation-verified event');
                });
                document.addEventListener('donasi-sse:stats-update', (e) => {
                    // Update kartu statistik seketika; tabel akan di-refresh saat ada event donasi
                    if (e?.detail) this._updateStats(e.detail);
                    // Tambahkan refresh tabel terjadwal ketika hanya ada stats-update (tanpa event donasi)
                    try {
                        if (this._refreshTimer) clearTimeout(this._refreshTimer);
                        this._refreshTimer = setTimeout(async () => {
                            await this._loadDonations();
                        }, this._refreshDelayMs || 1200);
                    } catch (_) { /* no-op */ }
                });

                // Mulai koneksi SSE
                this._donasiSSE.start();
                this.log('🔌 Realtime DonasiSSE aktif');
            } else {
                this.log('ℹ️ DonasiSSE tidak tersedia, lewati realtime');
            }
        } catch (e) {
            this.warn('Gagal setup realtime:', e);
        }
    }

    /**
     * Table click actions (view/verify/reject)
     */
    _handleTableClick(e) {
        const btn = e.target.closest('[data-action]');
        if (!btn) return;
        const action = btn.getAttribute('data-action');
        const id = parseInt(btn.getAttribute('data-id'));
        if (!id) return;
        if (action === 'view') return this._handleViewDonation(id);
        if (action === 'verify') return this._handleVerifyDonation(id);
        if (action === 'reject') return this._handleRejectDonation(id);
    }

    // ===== Helper mappers =====
    _getStatusClass(status) {
        const s = String(status || '').toLowerCase();
        if (s === 'verified' || s === 'berhasil') return 'bg-green-100 text-green-800';
        if (s === 'rejected' || s === 'gagal') return 'bg-red-100 text-red-800';
        return 'bg-yellow-100 text-yellow-800'; // pending/other
    }

    _getStatusText(status) {
        const s = String(status || '').toLowerCase();
        if (s === 'verified' || s === 'berhasil') return 'Terverifikasi';
        if (s === 'rejected' || s === 'gagal') return 'Ditolak';
        return 'Menunggu';
    }

    _getMethodIcon(methodId) {
        const id = Number(methodId);
        if (id === 1) return 'fas fa-qrcode'; // qris statis
        if (id === 2) return 'fas fa-qrcode'; // qris dinamis
        if (id === 3) return 'fas fa-university'; // bank muamalat
        return 'fas fa-money-bill';
    }

    _getMethodName(methodId) {
        const id = Number(methodId);
        if (id === 1) return 'QRIS Statis';
        if (id === 2) return 'QRIS Dinamis';
        if (id === 3) return 'Bank Muamalat';
        return 'Metode Lain';
    }

    // Ikon dari label metode (versi detail.php)
    _getMethodIconFromLabel(label) {
        const l = String(label || '').toLowerCase();
        if (l.includes('qris')) return 'fas fa-qrcode';
        if (l.includes('wallet') || l.includes('ewallet')) return 'fas fa-mobile-alt';
        if (l.includes('bank') || l.includes('transfer')) return 'fas fa-university';
        return 'fas fa-money-bill';
    }

    /**
     * Wait for DOM to be ready
     */
    waitForDOMReady() {
        return new Promise((resolve) => {
            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', resolve);
            } else {
                // DOM already ready
                setTimeout(resolve, 100); // Small delay to ensure all elements are rendered
            }
        });
    }

    /**
     * Setup DOM element references
     */
    _setupDOMElements() {
        // Main containers - using correct selectors to match actual HTML
        this.elements = {
            container: this.$('#donationsContainer'),
            table: this.$('#donationsTable'),
            tableBody: this.$('#donationsTableBody'),
            pagination: this.$('#pagination'),

            // Filters
            statusFilter: this.$('#statusFilter'),
            searchInput: this.$('#liveSearch'),
            rowsPerPage: this.$('#rowsPerPage'),
            clearFiltersBtn: this.$('#clearFilters'),

            // Action buttons
            refreshBtn: this.$('#refreshBtn'),

            // Stats elements
            totalDonasi: this.$('#totalDonasi'),
            totalDonatur: this.$('#totalDonatur'),
            totalTransaksi: this.$('#totalTransaksi'),
            rataRataPerDonasi: this.$('#rataRataPerDonasi'),

            // Table info
            showingStart: this.$('#showingStart'),
            showingEnd: this.$('#showingEnd'),
            totalRows: this.$('#totalRows'),

            // Pagination buttons
            prevPageBtn: this.$('#prevPage'),
            nextPageBtn: this.$('#nextPage'),

            // Modals
            viewModal: this.$('#viewDonationModal'),
            closeViewModalBtn: this.$('#closeViewModal')
        };

        // Check for missing critical elements
        const critical = ['container', 'table', 'tableBody'];
        critical.forEach(key => {
            if (!this.elements[key]) {
                this.warn(`Critical element missing: ${key}`);
                console.error(`❌ CRITICAL: Element ${key} not found!`);
            } else {
                console.log(`✅ FOUND: Element ${key}:`, this.elements[key]);
            }
        });

        this.log('📍 DOM elements mapped');
        console.log('📍 All DOM elements:', this.elements);
    }

    /**
     * Setup event listeners
     */
    _setupEventListeners() {
        // Status filter
        if (this.elements.statusFilter) {
            this.addEventListener(this.elements.statusFilter, 'change', (e) => {
                this._handleFilterChange('status', e.target.value);
            });
        }

        // Rows per page
        if (this.elements.rowsPerPage) {
            this.addEventListener(this.elements.rowsPerPage, 'change', (e) => {
                this._pageSize = parseInt(e.target.value);
                this._currentPage = 1;
                this._loadDonations();
            });
        }

        // Search input with debouncing
        if (this.elements.searchInput) {
            const debouncedSearch = this.debounce((e) => {
                this._handleSearch(e.target.value);
            }, 500);

            this.addEventListener(this.elements.searchInput, 'input', debouncedSearch);
        }

        // Action buttons
        if (this.elements.refreshBtn) {
            this.addEventListener(this.elements.refreshBtn, 'click', (e) => {
                this._handleRefresh();
            });
        }

        if (this.elements.clearFiltersBtn) {
            this.addEventListener(this.elements.clearFiltersBtn, 'click', (e) => {
                this._handleClearFilters();
            });
        }

        // Table row actions (event delegation)
        if (this.elements.table) {
            this.addEventListener(this.elements.table, 'click', (e) => {
                this._handleTableClick(e);
            });
        }

        // Pagination container (event delegation for numbered buttons)
        if (this.elements.pagination) {
            this.addEventListener(this.elements.pagination, 'click', (e) => {
                const btn = e.target.closest('[data-action="page"]');
                if (!btn) return;
                const page = parseInt(btn.getAttribute('data-page'));
                if (!isNaN(page)) this._handlePageChange(page);
            });
        }

        this.log('📎 Event listeners setup');
    }

    /**
     * Initialize data table
     */
    async _initializeDataTable() {
        if (!this.elements.table) {
            this.warn('Table element not found, skipping table initialization');
            return;
        }

        // Create table headers if not exist; jika sudah ada, pastikan atribut data-sort/ikon terpasang
        const existingThead = this.elements.table.querySelector('thead');
        if (!existingThead) {
            const thead = document.createElement('thead');
            thead.innerHTML = `
                <tr class="bg-gray-50 border-b border-gray-200">
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider cursor-pointer" data-sort="ref">
                        No Referensi <i class="fas fa-sort text-gray-400"></i>
                    </th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider cursor-pointer" data-sort="donor_name">
                        Donatur <i class="fas fa-sort text-gray-400"></i>
                    </th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider cursor-pointer" data-sort="amount">
                        Donasi <i class="fas fa-sort text-gray-400"></i>
                    </th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider cursor-pointer" data-sort="program">
                        Program <i class="fas fa-sort text-gray-400"></i>
                    </th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider cursor-pointer" data-sort="status">
                        Status <i class="fas fa-sort text-gray-400"></i>
                    </th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider cursor-pointer" data-sort="created_at">
                        Tanggal <i class="fas fa-sort text-gray-400"></i>
                    </th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                        Aksi
                    </th>
                </tr>
            `;
            this.elements.table.appendChild(thead);
        } else {
            // Annotate existing headers in order: ref, donor_name, amount, program, status, created_at, actions
            try {
                const ths = existingThead.querySelectorAll('th');
                const mapOrder = ['ref','donor_name','amount','program','status','created_at', null];
                ths.forEach((th, idx) => {
                    const key = mapOrder[idx] ?? null;
                    if (!key) return; // skip actions column
                    if (!th.dataset.sort) th.dataset.sort = key;
                    th.classList.add('cursor-pointer');
                    // Ensure sort icon exists
                    let icon = th.querySelector('i');
                    if (!icon) {
                        icon = document.createElement('i');
                        icon.className = 'fas fa-sort text-gray-400 ml-1';
                        th.appendChild(icon);
                    }
                });
            } catch(_) { /* no-op */ }
        }

        // Setup sorting
        this.addEventListener(this.elements.table, 'click', (e) => {
            const sortHeader = e.target.closest('[data-sort]');
            if (sortHeader) {
                this._handleSort(sortHeader.dataset.sort);
            }
        });

        this.log('📊 Data table initialized');

        // Initialize sort icons based on current state
        this._updateSortIcons();
    }

    /**
     * Load donations data
     */
    async _loadDonations() {
        console.log('📡 Loading donations from API...');
        try {
            const params = new URLSearchParams({
                page: this._currentPage,
                limit: this._pageSize,
                sort_by: this._sortBy,
                sort_dir: this._sortDir,
                ...Object.fromEntries(this._filters)
            });

            const apiUrl = `${this.config.apiEndpoints.list}?${params}`;
            console.log('📡 API URL:', apiUrl);

            const data = await this.makeRequest(apiUrl);

            console.log('📊 API Response received:', data);
            console.log('📋 Donations data:', data.data);

            this.log('📊 API Response:', data);
            this.log('📋 Donations data:', data.data);

            this._renderDonations(data.data || []);
            this._updateStats(data.stats || {});
            this._renderPagination(data.pagination || {});
            this._updateTableInfo(data.pagination || {});

            // Update sort icons after render
            this._updateSortIcons();

        } catch (error) {
            console.error('❌ Failed to load donations:', error);
            this.error('Failed to load donations:', error);
            this.showToast('error', 'Gagal memuat data donasi');
        }
    }

    /**
     * Load donation statistics
     */
    async _loadStats() {
        try {
            const B = (this.BASE || '').replace(/\/+$/, '');
            const data = await this.makeRequest(`${B}/api/donasi/stats.php`);
            this._updateStats(data.data || {});
        } catch (error) {
            this.error('Failed to load stats:', error);
        }
    }

    /**
     * Handle sort
     */
    _handleSort(column) {
        if (!column) return;

        if (this._sortBy === column) {
            // Toggle direction
            this._sortDir = this._sortDir === 'asc' ? 'desc' : 'asc';
        } else {
            // Change column, default to ASC first click (or decide DESC for created_at)
            this._sortBy = column;
            this._sortDir = column === 'created_at' ? 'desc' : 'asc';
        }

        this.log(`🔽 Apply sort: ${this._sortBy} ${this._sortDir}`);
        this._currentPage = 1; // reset to first page on sort change
        this._updateSortIcons();
        this._loadDonations();
    }

    /**
     * Update sort icons on table headers
     */
    _updateSortIcons() {
        try {
            if (!this.elements.table) return;
            const headers = this.elements.table.querySelectorAll('[data-sort]');
            headers.forEach(th => {
                const icon = th.querySelector('i');
                if (!icon) return;
                // Reset classes
                icon.classList.remove('fa-sort', 'fa-sort-up', 'fa-sort-down', 'text-blue-600', 'text-gray-400');
                icon.classList.add('text-gray-400', 'fa-sort');

                const col = th.getAttribute('data-sort');
                if (col === this._sortBy) {
                    icon.classList.remove('fa-sort', 'text-gray-400');
                    icon.classList.add(this._sortDir === 'asc' ? 'fa-sort-up' : 'fa-sort-down', 'text-blue-600');
                }
            });
        } catch (_) { /* no-op */ }
    }

    /**
     * Handle various actions
     */
    _handleExport() {
        this.log('Export clicked');
    }

    _handleRefresh() {
        this._loadDonations();
    }

    _handleClearFilters() {
        this._filters.clear();
        Object.entries(this.config.filters).forEach(([key, value]) => {
            this._filters.set(key, value);
        });

        // Reset form elements
        if (this.elements.statusFilter) this.elements.statusFilter.value = '';
        if (this.elements.searchInput) this.elements.searchInput.value = '';
        if (this.elements.rowsPerPage) this.elements.rowsPerPage.value = '10';

        this._currentPage = 1;
        this._pageSize = 10;
        this._loadDonations();
    }

    // Live search handler (fixes TypeError when typing in search box)
    _handleSearch(query) {
        try {
            const q = String(query || '').trim();
            if (q) this._filters.set('search', q);
            else this._filters.delete('search');
            this._currentPage = 1;
            this._loadDonations();
        } catch (e) {
            this.warn('Search handler failed', e);
        }
    }

    // Generic filter change handler (fixes TypeError on status filter change)
    _handleFilterChange(name, value) {
        try {
            const key = String(name || '').trim();
            if (!key) return;
            const val = String(value ?? '').trim();

            // Treat empty or 'all' as clearing the filter
            if (val === '' || val === 'all') this._filters.delete(key);
            else this._filters.set(key, val);

            this._currentPage = 1;
            this._loadDonations();
        } catch (e) {
            this.warn('Filter change handler failed', e);
        }
    }

    _handleViewDonation(id) {
        this.log('View donation:', id);
        this._showDonationDetailModal(id);
    }

    async _handleVerifyDonation(id) {
        this.log('Verify donation:', id);

        const result = await Swal.fire({
            title: 'Verifikasi Donasi',
            text: 'Apakah Anda yakin ingin memverifikasi donasi ini?',
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#10b981',
            cancelButtonColor: '#6b7280',
            confirmButtonText: 'Ya, Verifikasi',
            cancelButtonText: 'Batal'
        });

        if (result.isConfirmed) {
            this._updateDonationStatus(id, 'verified');
        }
    }

    async _handleRejectDonation(id) {
        this.log('Reject donation:', id);

        const { value: reason, isConfirmed } = await Swal.fire({
            title: 'Tolak Donasi',
            text: 'Masukkan alasan penolakan donasi:',
            input: 'textarea',
            inputPlaceholder: 'Contoh: Bukti transfer tidak valid, nominal tidak sesuai, dll...',
            inputAttributes: {
                'aria-label': 'Alasan penolakan'
            },
            showCancelButton: true,
            confirmButtonColor: '#ef4444',
            cancelButtonColor: '#6b7280',
            confirmButtonText: 'Tolak Donasi',
            cancelButtonText: 'Batal',
            inputValidator: (value) => {
                if (!value || value.trim().length < 10) {
                    return 'Alasan penolakan harus diisi minimal 10 karakter!';
                }
            }
        });

        if (isConfirmed && reason) {
            this._updateDonationStatus(id, 'rejected', reason.trim());
        }
    }

    /**
     * Show donation detail modal
     */
    async _showDonationDetailModal(id) {
        try {
            console.log('📋 Loading donation detail for ID:', id);

            // Get donation detail from API using query parameter
            const response = await this.makeRequest(`${this.config.apiEndpoints.detail}?id=${id}`);
            const donation = response.data;

            console.log('📋 Donation detail loaded:', donation);

            // Create detail modal with SweetAlert2
                        const swalResult = await Swal.fire({
                title: `<i class="fas fa-receipt text-blue-600"></i> Detail Donasi`,
                html: this._buildDonationDetailHTML(donation),
                width: '800px',
                            showCloseButton: true,
                            showConfirmButton: true,
                            confirmButtonText: 'Tutup',
                            confirmButtonColor: '#6b7280',
                customClass: {
                    htmlContainer: 'text-left'
                                },
                            didOpen: () => {
                                try {
                                    const btn = document.getElementById('btnViewProof');
                                    if (btn) {
                                        btn.addEventListener('click', async () => {
                                            // Refresh donation data terlebih dahulu
                                            let current = donation;
                                            try {
                                                console.log('🔄 Refreshing donation data...');
                                                const refreshed = await this.makeRequest(`${this.config.apiEndpoints.detail}?id=${id}`);
                                                if (refreshed && refreshed.data) {
                                                    current = refreshed.data;
                                                    console.log('✅ Data refreshed, bukti_donasi:', current.bukti_donasi);
                                                }
                                            } catch(refreshError) {
                                                console.warn('⚠️ Failed to refresh data:', refreshError);
                                                // Lanjut dengan data yang ada
                                            }

                                            // Cek apakah bukti tersedia setelah refresh
                                            if (!current.bukti_donasi) {
                                                await Swal.fire({
                                                    icon: 'info',
                                                    title: 'Bukti Belum Tersedia',
                                                    text: 'Bukti pembayaran belum ditemukan untuk donasi ini. Mungkin donatur belum mengunggah bukti atau masih dalam proses.',
                                                    confirmButtonColor: '#6b7280',
                                                    confirmButtonText: 'Tutup'
                                                });
                                                return;
                                            }

                                            // Tampilkan bukti pembayaran
                                            const imgUrl = this._resolveAssetUrl(current.bukti_donasi);
                                            const statusNow = String((current.status || donation.status || '')).toLowerCase();
                                            const isFinal = ['verified','rejected','berhasil','gagal'].includes(statusNow);

                                            const result = await Swal.fire({
                                                title: 'Bukti Pembayaran',
                                                html: `
                                                  <div class="text-center">
                                                    <img src="${imgUrl}" alt="Bukti Pembayaran" class="max-h-[70vh] inline-block rounded shadow border" onerror="this.style.display='none'; this.nextElementSibling.style.display='block';">
                                                    <div style="display:none;" class="text-red-500 p-4">
                                                        <i class="fas fa-exclamation-triangle text-3xl mb-2"></i>
                                                        <p>Gagal memuat gambar bukti pembayaran</p>
                                                    </div>
                                                    <p class="text-sm text-gray-500 mt-3">Ref: <span class="font-mono">${current.ref || donation.ref}</span></p>
                                                    ${!isFinal ? '<p class="text-xs text-blue-600 mt-2">💡 Anda dapat langsung memverifikasi atau menolak donasi ini dari sini</p>' : ''}
                                                  </div>
                                                `,
                                                width: '800px',
                                                showConfirmButton: !isFinal,
                                                confirmButtonText: 'Verifikasi ✓',
                                                confirmButtonColor: '#10b981',
                                                showDenyButton: !isFinal,
                                                denyButtonText: 'Tolak ✗',
                                                denyButtonColor: '#ef4444',
                                                showCancelButton: true,
                                                cancelButtonText: 'Tutup',
                                                cancelButtonColor: '#6b7280'
                                            });

                                            // Handle verifikasi
                                            if (result.isConfirmed) {
                                                await this._updateDonationStatus(id, 'verified');
                                                // Refresh modal dengan data terbaru
                                                Swal.close();
                                                setTimeout(() => this._showDonationDetailModal(id), 500);
                                                return;
                                            }

                                            // Handle penolakan
                                            if (result.isDenied) {
                                                const { value: reason, isConfirmed: confirmReject } = await Swal.fire({
                                                    title: 'Tolak Donasi',
                                                    text: 'Masukkan alasan penolakan donasi:',
                                                    input: 'textarea',
                                                    inputPlaceholder: 'Contoh: Bukti transfer tidak valid, nominal tidak sesuai, dll...',
                                                    inputAttributes: { 'aria-label': 'Alasan penolakan' },
                                                    showCancelButton: true,
                                                    confirmButtonColor: '#ef4444',
                                                    cancelButtonColor: '#6b7280',
                                                    confirmButtonText: 'Tolak',
                                                    cancelButtonText: 'Batal',
                                                    inputValidator: (value) => {
                                                        if (!value || String(value).trim().length < 10) {
                                                            return 'Alasan penolakan harus diisi minimal 10 karakter!';
                                                        }
                                                    }
                                                });
                                                if (confirmReject && reason) {
                                                    await this._updateDonationStatus(id, 'rejected', String(reason).trim());
                                                    // Refresh modal dengan data terbaru
                                                    Swal.close();
                                                    setTimeout(() => this._showDonationDetailModal(id), 500);
                                                    return;
                                                }
                                            }
                                        });
                                    }
                                } catch(err) {
                                    console.error('❌ Error in btnViewProof handler:', err);
                                }
                            }
            });

        } catch (error) {
            console.error('❌ Failed to load donation detail:', error);
            this.error('Failed to load donation detail:', error);

            Swal.fire({
                title: 'Error!',
                text: `Gagal memuat detail donasi: ${error.message}`,
                icon: 'error',
                confirmButtonColor: '#ef4444'
            });
        }
    }

    /**
     * Build donation detail HTML
     */
    _buildDonationDetailHTML(donation) {
        const statusClass = this._getStatusClass(donation.status);
        // Gunakan label metode dari API detail.php (payment_method)
        const methodIcon = this._getMethodIconFromLabel(donation.payment_method);

    return `
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 text-sm">
                <!-- Left Column -->
                <div class="space-y-4">
                    <div class="bg-gray-50 p-4 rounded-lg">
                        <h4 class="font-semibold text-gray-900 mb-3 flex items-center">
                            <i class="fas fa-user text-blue-500 mr-2"></i>
                            Informasi Donatur
                        </h4>
                        <div class="space-y-2">
                            <div class="flex justify-between">
                                <span class="text-gray-600">Nama:</span>
                                <span class="font-medium">${donation.donor_name || 'Anonim'}</span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-gray-600">WhatsApp:</span>
                                <span class="font-medium">${donation.donor_phone || 'Tidak tersedia'}</span>
                            </div>
                        </div>
                    </div>

                    <div class="bg-gray-50 p-4 rounded-lg">
                        <h4 class="font-semibold text-gray-900 mb-3 flex items-center">
                            <i class="fas fa-money-bill text-green-500 mr-2"></i>
                            Informasi Donasi
                        </h4>
                        <div class="space-y-2">
                            <div class="flex justify-between">
                                <span class="text-gray-600">No. Referensi:</span>
                                <span class="font-mono font-medium text-blue-600">${donation.ref}</span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-gray-600">Nominal:</span>
                                <span class="font-bold text-green-600 text-lg">${this.formatCurrency(donation.amount)}</span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-gray-600">Metode:</span>
                                <span class="font-medium flex items-center">
                                    <i class="${methodIcon} mr-1"></i>
                                    ${donation.payment_method || 'Metode Tidak Dikenal'}
                                </span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-gray-600">Program:</span>
                                <span class="font-medium">${donation.program || 'Program Umum'}</span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-gray-600">Status:</span>
                                <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium ${statusClass}">
                                    ${this._getStatusText(donation.status)}
                                </span>
                            </div>
                            <div class="pt-2">
                                <button id="btnViewProof" type="button" class="inline-flex items-center px-3 py-2 rounded-md text-white text-sm bg-blue-600 hover:bg-blue-700 transition-colors">
                                    <i class="fas fa-file-image mr-2"></i>
                                    ${donation.bukti_donasi ? 'Lihat Bukti Pembayaran' : 'Cek Bukti Pembayaran'}
                                </button>
                                <div class="mt-2">
                                    <div class="flex items-center text-xs ${donation.bukti_donasi ? 'text-green-600' : 'text-orange-600'}">
                                        <i class="fas ${donation.bukti_donasi ? 'fa-check-circle' : 'fa-clock'} mr-1"></i>
                                        <span>${donation.bukti_donasi ? 'Bukti tersedia' : 'Bukti mungkin belum tersedia'}</span>
                                    </div>
                                </div>
                            </div>
                            ${donation.status === 'rejected' ? `
                            <div class="flex justify-between">
                                <span class="text-gray-600">Alasan Ditolak:</span>
                                <span class="font-medium text-red-600">${donation.alasan_gagal || 'Tidak ada alasan'}</span>
                            </div>` : ''}
                        </div>
                    </div>
                </div>

                <!-- Right Column -->
                <div class="space-y-4">
                    <div class="bg-gray-50 p-4 rounded-lg">
                        <h4 class="font-semibold text-gray-900 mb-3 flex items-center">
                            <i class="fas fa-clock text-purple-500 mr-2"></i>
                            Timeline
                        </h4>
                        <div class="space-y-3">
                            <div class="flex items-start space-x-3">
                                <div class="w-2 h-2 bg-blue-500 rounded-full mt-2"></div>
                                <div>
                                    <div class="font-medium text-gray-900">Donasi Dibuat</div>
                                    <div class="text-gray-600">${this.formatDate(donation.created_at)} ${this.formatTime(donation.created_at)}</div>
                                </div>
                            </div>
                            ${donation.verified_at ? `
                            <div class="flex items-start space-x-3">
                                <div class="w-2 h-2 bg-green-500 rounded-full mt-2"></div>
                                <div>
                                    <div class="font-medium text-gray-900">Terverifikasi</div>
                                    <div class="text-gray-600">${this.formatDate(donation.verified_at)} ${this.formatTime(donation.verified_at)}</div>
                                </div>
                            </div>` : ''}
                            ${donation.rejected_at ? `
                            <div class="flex items-start space-x-3">
                                <div class="w-2 h-2 bg-red-500 rounded-full mt-2"></div>
                                <div>
                                    <div class="font-medium text-gray-900">Ditolak</div>
                                    <div class="text-gray-600">${this.formatDate(donation.rejected_at)} ${this.formatTime(donation.rejected_at)}</div>
                                </div>
                            </div>` : ''}
                        </div>
                    </div>

                    ${donation.notes || donation.pesan_doa ? `
                        <div class="bg-gray-50 p-4 rounded-lg">
                            <h4 class="font-semibold text-gray-900 mb-3 flex items-center">
                                <i class="fas fa-pray text-yellow-500 mr-2"></i>
                                Pesan & Doa
                            </h4>
                            <div class="text-gray-700 italic bg-white p-3 rounded border-l-4 border-yellow-400">
                                "${donation.notes || donation.pesan_doa || 'Tidak ada pesan'}"
                            </div>
                        </div>
                    ` : ''}
                </div>
            </div>
        `;
    }

    // Resolve app-relative asset path to absolute URL under BASE
    _resolveAssetUrl(path) {
        try {
            let p = String(path || '').trim();
            if (/^https?:\/\//i.test(p)) return p;
            p = p.replace(/^\/+/, '');
            const B = (this.BASE || '').replace(/\/+$/, '');
            return `${B}/${p}`;
        } catch(_) { return path; }
    }
    async _updateDonationStatus(id, status, reason = null) {
        try {
            const payload = {
                id: id,
                action: status === 'verified' ? 'verify' : 'reject'
            };

            if (status === 'verified') {
                payload.notes = ''; // Add notes for verification
            } else if (status === 'rejected' && reason) {
                payload.reason = reason;
            }

            console.log('📤 Updating donation status:', { id, status, reason });
            console.log('📤 Payload:', payload);
            console.log('📤 API endpoint:', this.config.apiEndpoints.update);

            const response = await this.makeRequest(this.config.apiEndpoints.update, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify(payload)
            });

            console.log('✅ Update response:', response);

            if (response.success) {
                // Silent success - no popup notification
                console.log('✅ Donation status updated successfully');

                // Add delay to ensure database commit before refresh
                await new Promise(resolve => setTimeout(resolve, 500));
                await this._loadDonations(); // Refresh data
                await this._loadStats(); // Refresh stats

                console.log('🔄 Donasi table and stats refreshed automatically');
            } else {
                throw new Error(response.error || response.message || 'Gagal mengubah status donasi');
            }

        } catch (error) {
            console.error('❌ Failed to update donation status:', error);
            this.error('Failed to update donation status:', error);

            Swal.fire({
                title: 'Error!',
                text: `Gagal mengubah status donasi: ${error.message}`,
                icon: 'error',
                confirmButtonColor: '#ef4444'
            });
        }
    }

    /**
     * Cleanup on destroy
     */
    async onDestroy() {
        this._dataTable = null;
        this._filters.clear();
        this.log('✅ Donation Manager destroyed');
    }
}
