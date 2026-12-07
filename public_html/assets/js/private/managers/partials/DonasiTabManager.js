import { formatJakartaDateTimeColon, formatJakartaDate, formatJakartaTime } from '../../utils/time.js';

/**
 * DonasiTabManager - Manages the Donasi tab in the report system
 * Handles data loading, SSE updates, and UI interactions for donation reports
 *
 * @author BMT Bina Ummah Dev Team
 * @version 1.0.0
 * @since 2025
 */

export class DonasiTabManager {
    #parentManager = null;
    #container = null;
    #tableBody = null;
    #pagination = null;
    #currentData = [];
    #currentPage = 1;
    #itemsPerPage = 10;
    #totalItems = 0;
    #filters = {};
    #sortConfig = { field: 'created_at', direction: 'desc' };
    // Guard to ensure event listeners are bound only once per instance
    #listenersBound = false;

    // API endpoints (will be overridden in constructor using dynamic BASE_URL)
    #apiEndpoint = '/api/laporan/donasi.php';
    #exportEndpoint = '/api/export/donasi.php';

    constructor(parentManager) {
        this.#parentManager = parentManager;
        this.#container = document.getElementById('donasi-tab');
        this.#tableBody = document.getElementById('donasiTableBody');
        this.#pagination = document.getElementById('paginationDonasi');

        // Normalize dynamic base URL
        try {
            const B = (window.BASE_URL || '').replace(/\/+$/, '');
            if (B) {
                this.#apiEndpoint = `${B}/api/laporan/donasi.php`;
                this.#exportEndpoint = `${B}/api/export/donasi.php`;
            }
        } catch (_) { /* ignore */ }

        this.log('🔧 DonasiTabManager initialized');
    }

    /**
     * Load donation statistics and update UI cards
     * @private
     */
    async #loadStats() {
        try {
            const globalFilters = this.#parentManager?.getGlobalFilters?.() || {};
            const norm = this.#normalizeFilters({ ...globalFilters, ...this.#filters });
            const params = new URLSearchParams({
                status: norm.status || '',
                method: norm.method || '',
                start_date: norm.start_date || '',
                end_date: norm.end_date || ''
            });
            const B = (window.BASE_URL || '').replace(/\/+$/, '');
            const resp = await fetch(`${B}/api/donasi/stats.php?${params.toString()}`);
            const json = await resp.json();
            if (!json.success) return;
            const s = json.data || {};
            this.#updateStatsUI({
                total: s.total_amount || s.totalDonasi || 0,
                donors: s.total_donors || s.totalDonatur || 0,
                avg: s.avg_amount || s.avgDonasi || 0,
                max: s.max_amount || s.maxDonasi || 0
            });
        } catch (e) {
            this.error('Gagal memuat statistik donasi', e);
        }
    }

    /** @private */
    #updateStatsUI({ total, donors, avg, max }) {
        const elTotal = document.getElementById('totalDonasi');
        const elDonors = document.getElementById('totalDonatur');
        const elAvg = document.getElementById('avgDonasi');
        const elMax = document.getElementById('maxDonasi');
        if (elTotal) elTotal.textContent = this.#formatCurrency(total || 0);
        if (elDonors) elDonors.textContent = this.#formatNumber(donors || 0);
        if (elAvg) elAvg.textContent = this.#formatCurrency(avg || 0);
        if (elMax) elMax.textContent = this.#formatCurrency(max || 0);
    }

    /** @private */
    #formatNumber(n) { try { return new Intl.NumberFormat('id-ID').format(n || 0); } catch { return String(n || 0); } }
    /** @private */
    #formatCurrency(n) {
        try {
            const v = Number(n || 0);
            return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(v);
        } catch {
            return `Rp ${this.#formatNumber(n || 0)}`;
        }
    }


    /**
     * Initialize the donation tab manager
     */
    async initialize() {
        this.log('🚀 Initializing DonasiTabManager...');

        try {
            this.#setupEventListeners();
            this.#setupFilters();
            // Muat opsi metode pembayaran dinamis sebelum load data
            await this.#loadPaymentMethods();
            await this.loadData();

            this.log('✅ DonasiTabManager initialized successfully');
        } catch (error) {
            this.error('❌ Failed to initialize DonasiTabManager:', error);
            throw error;
        }
    }

    /**
     * Setup event listeners for donation tab
     * @private
     */
    #setupEventListeners() {
        if (!this.#container) return;
        // Prevent duplicate bindings if initialize() is called multiple times
        if (this.#listenersBound) {
            this.log('⚠️ Event listeners already bound, skipping');
            return;
        }

        // Table sorting
        const sortButtons = this.#container.querySelectorAll('[data-sort]');
        sortButtons.forEach(button => {
            this.#addEventListenerSafe(button, 'click', () => {
                this.#handleSort(button.dataset.sort);
            });
        });

        // Pagination controls
        const prevBtn = document.getElementById('prevPageDonasi');
        const nextBtn = document.getElementById('nextPageDonasi');

        if (prevBtn) {
            this.#addEventListenerSafe(prevBtn, 'click', () => this.goToPage(this.#currentPage - 1));
        }

        if (nextBtn) {
            this.#addEventListenerSafe(nextBtn, 'click', () => this.goToPage(this.#currentPage + 1));
        }

        // Export buttons (PDF/Excel/CSV)
        const exportPDFBtn = document.getElementById('exportDonasiPDF');
        const exportExcelBtn = document.getElementById('exportDonasiExcel');
        const exportCSVBtn = document.getElementById('exportDonasiCSV');

        if (exportPDFBtn) {
            exportPDFBtn.disabled = false;
            exportPDFBtn.classList.remove('cursor-not-allowed', 'opacity-50', 'text-gray-400', 'bg-gray-100');
            // colorize icon
            const icon = exportPDFBtn.querySelector('i');
            if (icon) {
                icon.classList.remove('text-gray-400');
                icon.classList.add('text-red-600');
            }
            this.#addEventListenerSafe(exportPDFBtn, 'click', () => this.#exportData('pdf'));
        }
        if (exportExcelBtn) {
            exportExcelBtn.disabled = false;
            exportExcelBtn.classList.remove('cursor-not-allowed', 'opacity-50', 'text-gray-400', 'bg-gray-100');
            // colorize icon
            const icon = exportExcelBtn.querySelector('i');
            if (icon) {
                icon.classList.remove('text-gray-400');
                icon.classList.add('text-green-600');
            }
            this.#addEventListenerSafe(exportExcelBtn, 'click', () => this.#exportData('xlsx'));
        }

        if (exportCSVBtn) {
            exportCSVBtn.disabled = false;
            exportCSVBtn.classList.remove('cursor-not-allowed', 'opacity-50', 'text-gray-400', 'bg-gray-100');
            // colorize icon
            const icon = exportCSVBtn.querySelector('i');
            if (icon) {
                icon.classList.remove('text-gray-400');
                icon.classList.add('text-gray-600');
            }
            this.#addEventListenerSafe(exportCSVBtn, 'click', () => this.#exportData('csv'));
        }
        // Mark as bound at the end
        this.#listenersBound = true;
    }

    /**
     * Export donasi data to Excel/CSV/PDF reflecting active filters
     * @private
     */
    async #exportData(format = 'xlsx') {
        try {
            const globalFilters = this.#parentManager?.getGlobalFilters?.() || {};
            const allFilters = this.#normalizeFilters({ ...globalFilters, ...this.#filters });

            const params = new URLSearchParams({
                export: '1',
                status: allFilters.status || 'all',
                method: allFilters.method || 'all',
                search: allFilters.search || '',
                start_date: allFilters.start_date || '',
                end_date: allFilters.end_date || ''
            });

            const B = (window.BASE_URL || '').replace(/\/+$/, '');
            let data = [];
            try {
                const csrf = (document.querySelector('meta[name="csrf-token"]')?.content || '');
                const resNew = await fetch(`${this.#apiEndpoint}?${params.toString()}`, { headers: { 'X-CSRF-Token': csrf } });
                const jsonNew = await resNew.json();
                if (!jsonNew?.success || !Array.isArray(jsonNew?.data?.donations)) throw new Error('fallback');
                data = jsonNew.data.donations;
            } catch (_) {
                const csrf = (document.querySelector('meta[name="csrf-token"]')?.content || '');
                const url = `${B}/api/donasi/list.php?${params.toString()}`;
                const res = await fetch(url, { headers: { 'X-CSRF-Token': csrf } });
                const json = await res.json();
                if (!json.success) throw new Error(json.message || 'Gagal mengekspor data');
                data = Array.isArray(json.data) ? json.data : [];
            }
            if (!data.length) { this.#showError('Tidak ada data untuk diekspor'); return; }

            const rows = data.map(d => ({
                'Referensi': d.ref || '-',
                'Nama Donatur': d.donor_name || 'Anonim',
                'Kontak': d.donor_phone || d.donor_email || '',
                'Nominal': this.#formatIDR(d.amount || 0),
                'Metode': this.#getMethodName(d),
                'Program': this.#getProgramTitle(d.program),
                'Status': this.#getStatusText(d.status),
                'Tanggal': d.created_at || ''
            }));

            const fileName = `laporan-donasi-${new Date().toISOString().slice(0,10)}.${format}`;
            if (format === 'pdf') {
                // Smaller font and tighter table to fit more content
                const doc = new jspdf.jsPDF({ orientation: 'p', unit: 'pt', format: 'a4' });
                doc.setFontSize(11);
                doc.text('Laporan Data Donasi', 40, 30);
                const head = [[
                    'Referensi','Nama Donatur','Kontak','Nominal','Metode','Program','Status','Tanggal'
                ]];
                const body = rows.map(r => [
                    r['Referensi'], r['Nama Donatur'], r['Kontak'], String(r['Nominal']), r['Metode'], r['Program'], r['Status'], r['Tanggal']
                ]);
                doc.autoTable({
                    head,
                    body,
                    startY: 46,
                    margin: { left: 24, right: 24 },
                    styles: { fontSize: 8, cellPadding: 3, overflow: 'linebreak' },
                    headStyles: { fontSize: 9, fillColor: [240, 240, 240], textColor: 20, fontStyle: 'bold' },
                    columnStyles: {
                        3: { halign: 'right' } // Nominal right-aligned
                    }
                });
                doc.save(fileName);
            } else {
                const ws = XLSX.utils.json_to_sheet(rows);
                const wb = XLSX.utils.book_new();
                XLSX.utils.book_append_sheet(wb, ws, 'Data Donasi');
                if (format === 'csv') {
                    const csv = XLSX.utils.sheet_to_csv(ws);
                    const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
                    this.#downloadBlob(blob, fileName);
                } else {
                    XLSX.writeFile(wb, fileName);
                }
            }
        } catch (err) {
            this.error('❌ Export gagal:', err);
            this.#showError('Gagal mengekspor data donasi');
        }
    }

    /** @private */
    #downloadBlob(blob, filename) {
        const url = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = filename;
        document.body.appendChild(a);
        a.click();
        document.body.removeChild(a);
        URL.revokeObjectURL(url);
    }

    /**
     * Format number with Indonesian thousand separators (.) and no decimals
     * @param {number|string} value
     * @returns {string}
     * @private
     */
    #formatIDR(value) {
        const n = Number(value) || 0;
        try {
            return new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 }).format(n);
        } catch {
            // Fallback manual format if Intl not available
            return String(Math.floor(n)).replace(/\B(?=(\d{3})+(?!\d))/g, '.');
        }
    }

    /**
     * Setup filter event listeners
     * @private
     */
    #setupFilters() {
        const statusFilter = document.getElementById('donasiStatusFilter');
        const metodeFilter = document.getElementById('donasiMetodeFilter');

        if (statusFilter) {
            this.#addEventListenerSafe(statusFilter, 'change', () => {
                this.#filters.status = statusFilter.value;
                this.#applyFilters();
            });
        }

        if (metodeFilter) {
            this.#addEventListenerSafe(metodeFilter, 'change', () => {
                this.#filters.metode = metodeFilter.value;
                this.#applyFilters();
            });
        }
    }

    /**
     * Muat daftar metode pembayaran dari API dan populate dropdown
     * @private
     */
    async #loadPaymentMethods() {
        try {
            const select = document.getElementById('donasiMetodeFilter');
            if (!select) return;

            // Kosongkan selain opsi default
            select.innerHTML = '<option value="">Semua Metode</option>';

            const B = (window.BASE_URL || '').replace(/\/+$/, '');
            const resp = await fetch(`${B}/api/metode-pembayaran/list.php?status=aktif`);
            const json = await resp.json();
            if (!json?.success || !Array.isArray(json.data)) return;

            const methods = json.data;
            // Deteksi QRIS statis/dinamis
            const hasQrisStatis = methods.some(m => (m.kode || '').toLowerCase() === 'qris_statis' || m.id === 1);
            const hasQrisDinamis = methods.some(m => (m.kode || '').toLowerCase() === 'qris_dinamis' || m.id === 2);
            if (hasQrisStatis || hasQrisDinamis) {
                const optQrisAll = document.createElement('option');
                optQrisAll.value = 'qris';
                optQrisAll.textContent = 'QRIS (Gabungan)';
                select.appendChild(optQrisAll);
            }

            // Tambahkan semua metode aktif
            methods.forEach(m => {
                const opt = document.createElement('option');
                opt.value = String(m.id ?? m.kode ?? '');
                opt.textContent = m.nama_metode || m.kode || `Metode ${m.id}`;
                select.appendChild(opt);
            });
        } catch (e) {
            this.error('Gagal memuat metode pembayaran dinamis', e);
        }
    }

    /**
     * Load donation data from API
     */
    async loadData() {
        this.log('📊 Loading donation data...');

        try {
            const globalFilters = this.#parentManager?.getGlobalFilters?.() || {};
            const f = this.#normalizeFilters({ ...globalFilters, ...this.#filters });
            const params = new URLSearchParams({
                page: this.#currentPage,
                limit: this.#itemsPerPage,
                status: f.status || 'all',
                method: f.method || 'all',
                search: f.search || '',
                start_date: f.start_date || '',
                end_date: f.end_date || ''
            });

            const B = (window.BASE_URL || '').replace(/\/+$/, '');

            // Prefer hardened laporan endpoint; fallback to legacy list.php for compatibility
            let result;
            try {
                const resNew = await fetch(`${this.#apiEndpoint}?${params}`);
                result = await resNew.json();
                if (!result?.success || !result?.data?.donations) throw new Error('Fallback');
                // Map new structure
                this.#currentData = result.data.donations || [];
                this.#totalItems = result.data.pagination?.total_records || this.#currentData.length || 0;
                // Update summary cards from combined response
                const sum = result.data.summary || {};
                this.#updateStatsUI({
                    total: sum.total_amount || 0,
                    donors: sum.total_donors || 0,
                    avg: sum.avg_amount || 0,
                    max: sum.max_amount || 0
                });
                this.#renderTable();
                this.#renderPagination({
                    current_page: result.data.pagination?.page || this.#currentPage,
                    total_pages: result.data.pagination?.total_pages || 1,
                    per_page: result.data.pagination?.per_page || this.#itemsPerPage,
                    total_records: result.data.pagination?.total_records || this.#totalItems,
                    has_next_page: (result.data.pagination?.page || 1) < (result.data.pagination?.total_pages || 1),
                    has_prev_page: (result.data.pagination?.page || 1) > 1,
                    showing_start: this.#currentData.length ? 1 : 0,
                    showing_end: this.#currentData.length
                });
                this.log('✅ Donation data loaded (laporan endpoint)');
                return;
            } catch (_) {
                // Legacy fallback
                const response = await fetch(`${B}/api/donasi/list.php?${params}`);
                result = await response.json();
                if (result.success) {
                    this.#currentData = result.data || [];
                    this.#totalItems = result.pagination?.total_records || 0;
                    this.#renderTable();
                    this.#renderPagination(result.pagination);
                    await this.#loadStats();
                    this.log('✅ Donation data loaded (legacy endpoint)');
                } else {
                    throw new Error(result.message || 'Failed to load donation data');
                }
            }
        } catch (error) {
            this.error('❌ Failed to load donation data:', error);
            this.#showError('Gagal memuat data donasi');
        }
    }

    /**
     * Refresh donation data
     */
    async refresh() {
        await this.loadData();
    }





    /**
     * Handle data updates from SSE
     */
    handleDataUpdate(data) {
        this.log('📡 Received donation data update via SSE');

        if (data.type === 'new_donation') {
            this.#handleNewDonation(data.donation);
        } else if (data.type === 'donation_updated') {
            this.#handleDonationUpdate(data.donation);
        } else if (data.type === 'bulk_update') {
            this.loadData(); // Reload all data
        }
    }

    /**
     * Handle transaction updates
     */
    handleTransactionUpdate(transaction) {
        if (transaction.type === 'donation') {
            this.#handleNewDonation(transaction);
        }
    }

    /**
     * Update statistics display
     */
    updateStatistics(stats) {
        this.#updateStatistics(stats);
    }

    /**
     * Render donation table
     * @private
     */
    #renderTable() {
        if (!this.#tableBody) return;

        if (this.#currentData.length === 0) {
            this.#tableBody.innerHTML = `
                <tr>
                    <td colspan="6" class="px-6 py-8 text-center text-gray-500">
                        <div class="flex flex-col items-center space-y-2">
                            <i class="fas fa-inbox text-3xl text-gray-300"></i>
                            <p>Tidak ada data donasi ditemukan</p>
                        </div>
                    </td>
                </tr>
            `;
            return;
        }

        const rows = this.#currentData.map(donation => `
            <tr class="hover:bg-gray-50 transition-colors duration-200">
                <td class="px-6 py-4 whitespace-nowrap">
                    <div class="text-sm font-medium text-blue-600">${donation.ref || '-'}</div>
                </td>
                <td class="px-6 py-4 whitespace-nowrap">
                    <div class="text-sm font-medium text-gray-900">${donation.donor_name || 'Anonim'}</div>
                    <div class="text-sm text-gray-500">${donation.donor_phone || donation.donor_email || ''}</div>
                </td>
                <td class="px-6 py-4 whitespace-nowrap">
                    <div class="text-sm font-medium text-gray-900">
                        ${this.#formatCurrency(donation.amount || 0)}
                    </div>
                    <div class="flex items-center text-sm text-gray-500">
                        <i class="${this.#getMethodIcon(donation)} mr-1"></i>
                        ${this.#getMethodName(donation)}
                    </div>
                </td>
                <td class="px-6 py-4 whitespace-nowrap">
                    <div class="text-sm text-gray-900">${this.#getProgramTitle(donation.program) || 'Program Umum'}</div>
                </td>
                <td class="px-6 py-4 whitespace-nowrap">
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium ${this.#getStatusClass(donation.status)}">
                        ${this.#getStatusText(donation.status)}
                    </span>
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                    <div>${this.#formatDate(donation.created_at)}</div>
                    <div class="text-xs">${this.#formatTime(donation.created_at)}</div>
                </td>
            </tr>
        `);

        this.#tableBody.innerHTML = rows.join('');
    }

    /**
     * Render pagination controls
     * @private
     */
    #renderPagination(paginationData = null) {
        // Use provided pagination data or calculate from internal state
        let totalPages, currentPage, startIndex, endIndex, totalRecords;

        if (paginationData) {
            totalPages = paginationData.total_pages;
            currentPage = paginationData.current_page;
            startIndex = paginationData.showing_start;
            endIndex = paginationData.showing_end;
            totalRecords = paginationData.total_records;
        } else {
            totalPages = Math.ceil(this.#totalItems / this.#itemsPerPage);
            currentPage = this.#currentPage;
            startIndex = ((currentPage - 1) * this.#itemsPerPage) + 1;
            endIndex = Math.min(currentPage * this.#itemsPerPage, this.#totalItems);
            totalRecords = this.#totalItems;
        }

        // Update pagination buttons
        const prevBtn = document.getElementById('prevPageDonasi');
        const nextBtn = document.getElementById('nextPageDonasi');

        if (prevBtn) {
            prevBtn.disabled = currentPage <= 1;
        }

        if (nextBtn) {
            nextBtn.disabled = currentPage >= totalPages;
        }

        // Update showing text
        const showingStartEl = document.getElementById('showingStartDonasi');
        const showingEndEl = document.getElementById('showingEndDonasi');
        const totalRowsEl = document.getElementById('totalRowsDonasi');

        if (showingStartEl) showingStartEl.textContent = startIndex || 0;
        if (showingEndEl) showingEndEl.textContent = endIndex || 0;
        if (totalRowsEl) totalRowsEl.textContent = totalRecords || 0;

        if (nextBtn) {
            nextBtn.disabled = this.#currentPage >= totalPages;
        }

        // Update page numbers in pagination container
        if (this.#pagination) {
            const pageButtons = [];
            const maxVisiblePages = 5;

            let startPage = Math.max(1, this.#currentPage - Math.floor(maxVisiblePages / 2));
            let endPage = Math.min(totalPages, startPage + maxVisiblePages - 1);

            if (endPage - startPage + 1 < maxVisiblePages) {
                startPage = Math.max(1, endPage - maxVisiblePages + 1);
            }

            for (let i = startPage; i <= endPage; i++) {
                const isActive = i === this.#currentPage;
                pageButtons.push(`
                    <button
                        class="px-3 py-2 text-sm border rounded-md transition-colors duration-200 ${
                            isActive
                                ? 'bg-blue-600 text-white border-blue-600'
                                : 'bg-white text-gray-700 border-gray-300 hover:bg-gray-50'
                        }"
                        onclick="window.laporanManager?.tabManagers?.donasi?.goToPage?.(${i})"
                        ${isActive ? 'disabled' : ''}
                    >
                        ${i}
                    </button>
                `);
            }

            this.#pagination.innerHTML = pageButtons.join('');
        }

        // Update showing text
        const start = (this.#currentPage - 1) * this.#itemsPerPage + 1;
        const end = Math.min(this.#currentPage * this.#itemsPerPage, this.#totalItems);

        const showingStart = document.getElementById('showingStartDonasi');
        const showingEnd = document.getElementById('showingEndDonasi');
        const totalRows = document.getElementById('totalRowsDonasi');

        if (showingStart) showingStart.textContent = start;
        if (showingEnd) showingEnd.textContent = end;
        if (totalRows) totalRows.textContent = this.#totalItems;
    }

    /**
     * Update statistics cards
     * @private
     */
    #updateStatistics(stats) {
        const elements = {
            totalDonasi: document.getElementById('totalDonasi'),
            totalDonatur: document.getElementById('totalDonatur'),
            avgDonasi: document.getElementById('avgDonasi'),
            maxDonasi: document.getElementById('maxDonasi')
        };

        // Use API field names from donasi/stats.php
        if (elements.totalDonasi && stats.totalDonasi) {
            elements.totalDonasi.textContent = this.#formatCurrency(stats.totalDonasi);
        }

        if (elements.totalDonatur && stats.totalDonatur) {
            elements.totalDonatur.textContent = stats.totalDonatur.toLocaleString('id-ID');
        }

        if (elements.avgDonasi && stats.rataRataDonasi) {
            elements.avgDonasi.textContent = this.#formatCurrency(stats.rataRataDonasi);
        }

        // For max donation, we'll calculate from available data or set a sample value
        if (elements.maxDonasi) {
            const maxAmount = stats.maxDonasi || Math.round(stats.totalDonasi * 0.02); // Sample calculation
            elements.maxDonasi.textContent = this.#formatCurrency(maxAmount);
        }
    }

    /**
     * Handle sorting
     * @private
     */
    #handleSort(field) {
        if (this.#sortConfig.field === field) {
            this.#sortConfig.direction = this.#sortConfig.direction === 'asc' ? 'desc' : 'asc';
        } else {
            this.#sortConfig.field = field;
            this.#sortConfig.direction = 'desc';
        }

        this.#currentPage = 1;
        this.loadData();
    }

    /**
     * Go to specific page
     */
    goToPage(page) {
        const totalPages = Math.ceil(this.#totalItems / this.#itemsPerPage);

        if (page >= 1 && page <= totalPages) {
            this.#currentPage = page;
            this.loadData();
        }
    }

    /**
     * Apply current filters
     * @private
     */
    #applyFilters() {
        this.#currentPage = 1;
        this.loadData();
    }

    /**
     * Handle new donation from SSE
     * @private
     */
    #handleNewDonation(donation) {
        // Add to beginning of current data
        this.#currentData.unshift(donation);
        this.#totalItems++;

        // Keep only current page items
        if (this.#currentData.length > this.#itemsPerPage) {
            this.#currentData.pop();
        }

        this.#renderTable();
        this.#renderPagination();

        // Show notification
        this.#parentManager?.showToast(`Donasi baru diterima: ${this.#formatCurrency(donation.amount)}`, 'success');
    }

    /**
     * Handle donation update from SSE
     * @private
     */
    #handleDonationUpdate(donation) {
        const index = this.#currentData.findIndex(d => d.id === donation.id);
        if (index !== -1) {
            this.#currentData[index] = donation;
            this.#renderTable();
        }
    }

    /**
     * Render status badge
     * @private
     */
    #renderStatusBadge(status) {
        const statusConfig = {
            'Berhasil': { class: 'status-berhasil', text: 'Berhasil' },
            'Pending': { class: 'status-pending', text: 'Pending' },
            'Gagal': { class: 'status-gagal', text: 'Gagal' }
        };

        const config = statusConfig[status] || { class: 'status-pending', text: status || 'Unknown' };
        return `<span class="status-badge ${config.class}">${config.text}</span>`;
    }

    /**
     * Format date time
     * @private
     */
    #formatDateTime(dateString) {
        if (!dateString) return '-';
        return formatJakartaDateTimeColon(dateString);
    }

    /**
     * Show error message
     * @private
     */
    #showError(message) {
        this.#parentManager?.showToast(message, 'error');
    }

    /**
     * Safe event listener addition
     * @private
     */
    #addEventListenerSafe(element, event, handler) {
        if (element && typeof handler === 'function') {
            element.addEventListener(event, handler);
        }
    }

    /**
     * Logging helper
     * @private
     */
    log(...args) {
        console.log('[DonasiTabManager]', ...args);
    }

    /**
     * Error logging helper
     * @private
     */
    error(...args) {
        console.error('[DonasiTabManager]', ...args);
    }

    /**
     * Get payment method icon
     * @private
     */
    #getMethodIcon(donation) {
        // Align with DonasiManager: 1 QRIS Statis (green qrcode), 2 QRIS Dinamis (blue qrcode), 3 Bank Muamalat (blue university)
        const icons = {
            1: 'fas fa-qrcode text-green-500',
            2: 'fas fa-qrcode text-blue-500',
            3: 'fas fa-university text-blue-600',
            '1': 'fas fa-qrcode text-green-500',
            '2': 'fas fa-qrcode text-blue-500',
            '3': 'fas fa-university text-blue-600'
        };
        const id = this.#normalizeMethodId(donation);
        return icons[id] || 'fas fa-credit-card text-gray-500';
    }

    /**
     * Get payment method name
     * @private
     */
    #getMethodName(donation) {
        // Align with DonasiManager labels exactly
        const names = {
            1: 'QRIS Statis',
            2: 'QRIS Dinamis',
            3: 'Bank Muamalat',
            '1': 'QRIS Statis',
            '2': 'QRIS Dinamis',
            '3': 'Bank Muamalat'
        };
        const id = this.#normalizeMethodId(donation);
        return names[id] || 'Metode Lainnya';
    }

    /**
     * Normalize method to an ID matching DonasiManager mapping
     * @private
     */
    #normalizeMethodId(donation) {
        try {
            // 1: QRIS Statis, 2: QRIS Dinamis, 3: Bank Muamalat
            const pmId = donation?.payment_method_id ?? donation?.metode_pembayaran_id;
            if (pmId !== undefined && pmId !== null && pmId !== '') return pmId;

            const pm = donation?.payment_method ?? donation?.metode_pembayaran;
            if (pm === undefined || pm === null) return undefined;

            if (typeof pm === 'number' || typeof pm === 'string') return pm;

            if (typeof pm === 'object') {
                const code = String(pm.code ?? pm.kode ?? '').toLowerCase();
                const name = String(pm.nama_metode ?? pm.name ?? pm.nama ?? '').toLowerCase();
                const combined = `${code} ${name}`.trim();
                if (combined.includes('qris dinamis') || combined.includes('dinamis')) return 2;
                if (combined.includes('qris statis') || (combined.includes('qris') && !combined.includes('dinamis'))) return 1;
                if (combined.includes('muamalat') || combined.includes('bank muamalat')) return 3;
            }

            return undefined;
        } catch {
            return undefined;
        }
    }

    /**
     * Safely get program title from various shapes
     * @private
     */
    #getProgramTitle(program) {
        try {
            if (!program) return 'Program Umum';
            if (typeof program === 'string') return program || 'Program Umum';
            if (typeof program === 'object') {
                return program.judul || program.title || program.nama || program.name || 'Program Umum';
            }
            return String(program) || 'Program Umum';
        } catch {
            return 'Program Umum';
        }
    }

    /**
     * Get status CSS class
     * @private
     */
    #getStatusClass(status) {
        const classes = {
            'verified': 'bg-green-100 text-green-800',
            'pending': 'bg-yellow-100 text-yellow-800',
            'rejected': 'bg-red-100 text-red-800',
            'cancelled': 'bg-gray-100 text-gray-800'
        };
        return classes[status] || classes.pending;
    }

    /**
     * Get status text
     * @private
     */
    #getStatusText(status) {
        const texts = {
            'verified': 'Terverifikasi',
            'pending': 'Menunggu',
            'rejected': 'Ditolak',
            'cancelled': 'Dibatalkan'
        };
        return texts[status] || 'Status Tidak Diketahui';
    }

    /**
     * Normalize UI filter values to API/DB-compatible parameters
     * @private
     */
    #normalizeFilters(filters = {}) {
        const out = { ...filters };
        // status: accept Indonesian labels, map to DB-native
        if (out.status) {
            const s = String(out.status).toLowerCase();
            const map = {
                'berhasil': 'berhasil',
                'menunggu': 'menunggu',
                'gagal': 'gagal',
                'verified': 'berhasil',
                'pending': 'menunggu',
                'rejected': 'gagal',
            };
            out.status = map[s] || out.status;
        }

        // method/metode: map common labels to ids/aliases expected by backend
        const methodRaw = out.metode ?? out.method;
        if (methodRaw) {
            const m = String(methodRaw).toLowerCase();
            let method = '';
            // accept pure numeric ids directly (1,2,3,...)
            if (/^\d+$/.test(m)) method = m;
            else if (m === 'transfer bank' || m === 'transfer' || m === 'bank' || m === 'bank muamalat') method = '3';
            else if (m === 'qris' || m === 'qris all') method = 'qris'; // backend maps to IN (1,2)
            else if (m === 'qris statis') method = '1';
            else if (m === 'qris dinamis') method = '2';
            else method = ''; // e-wallet/cash not supported in DB mapping; ignore to avoid zero results
            out.method = method;
        }

        return out;
    }

    /**
     * Format date only
     * @private
     */
    #formatDate(dateString) {
        if (!dateString) return '-';
        return formatJakartaDate(dateString);
    }

    /**
     * Format time only
     * @private
     */
    #formatTime(dateString) {
        if (!dateString) return '-';
        return formatJakartaTime(dateString, { includeSeconds: false });
    }
}

export default DonasiTabManager;
