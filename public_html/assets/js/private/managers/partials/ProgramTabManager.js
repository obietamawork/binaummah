/**
 * ProgramTabManager - Manages the Program Donasi tab in the report system
 * Handles donation program data, progress tracking, and UI interactions
 *
 * @author BMT Bina Ummah Dev Team
 * @version 1.0.0
 * @since 2025
 */

export class ProgramTabManager {
    _parentManager = null;
    _container = null;
    _tableBody = null;
    _pagination = null;
    _currentData = [];
    _currentPage = 1;
    _itemsPerPage = 10;
    _totalItems = 0;
    _filters = {};
    _sortConfig = { field: 'tanggal_dibuat', direction: 'desc' };
    // guard flags to avoid duplicate event bindings
    _tableClickBound = false;
    _exportButtonsBound = false;

    // API endpoints (will be overridden in constructor using dynamic BASE_URL)
    _apiEndpoint = '/api/laporan/program.php';
    _exportEndpoint = '/api/export/program.php';

    constructor(parentManager) {
        this._parentManager = parentManager;
        this._container = document.getElementById('program-tab');
        this._tableBody = document.getElementById('programTableBody');
        this._pagination = document.querySelector('[data-pagination-container="program"]');

        // Normalize dynamic base URL
        try {
            const B = (window.BASE_URL || '').replace(/\/+$/, '');
            if (B) {
                this._apiEndpoint = `${B}/api/laporan/program.php`;
                this._exportEndpoint = `${B}/api/export/program.php`;
            }
        } catch (_) { /* ignore */ }

        this.log('🔧 ProgramTabManager initialized');
    }




    /**
     * Initialize the program tab manager
     */
    async initialize() {
        this.log('🚀 Initializing ProgramTabManager...');

        try {
            this._setupEventListeners();
            this._setupFilters();
            this._setupTable();
            await this.loadData();

            this.log('✅ ProgramTabManager initialized successfully');
        } catch (error) {
            this.error('❌ Failed to initialize ProgramTabManager:', error);
            throw error;
        }
    }

    /**
     * Setup the table structure
     * @private
     */
    _setupTable() {
        const table = document.getElementById('programTable');
        if (!table) return;

        // Create table structure if not exists
        let thead = table.querySelector('thead');
        if (!thead) {
            thead = document.createElement('thead');
            table.appendChild(thead);
        }

        // If header already exists in markup (laporan.php), don't overwrite it
        if (!thead.innerHTML || thead.innerHTML.trim() === '') {
            thead.innerHTML = `
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider" data-sort="judul">
                        <div class="flex items-center space-x-1">
                            <span>Judul</span>
                            <i class="fas fa-sort text-gray-400"></i>
                        </div>
                    </th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider" data-sort="progress">
                        <div class="flex items-center space-x-1">
                            <span>Donasi Terkumpul</span>
                            <i class="fas fa-sort text-gray-400"></i>
                        </div>
                    </th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider" data-sort="target_nominal">
                        <div class="flex items-center space-x-1">
                            <span>Target Donasi</span>
                            <i class="fas fa-sort text-gray-400"></i>
                        </div>
                    </th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider" data-sort="progress">
                        <span>Persentase</span>
                    </th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                        <span>Jumlah Donatur</span>
                    </th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider" data-sort="tanggal_dibuat">
                        <div class="flex items-center space-x-1">
                            <span>Tanggal Dibuat</span>
                            <i class="fas fa-sort text-gray-400"></i>
                        </div>
                    </th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider" data-sort="status">
                        <span>Status</span>
                    </th>
                </tr>
            `;
        }

        // Create table body
        let tbody = table.querySelector('tbody');
        if (!tbody) {
            tbody = document.createElement('tbody');
            tbody.id = 'programTableBody';
            tbody.className = 'bg-white divide-y divide-gray-200';
            table.appendChild(tbody);
        }

        this._tableBody = tbody;
    }

    /**
     * Setup event listeners for program tab
     * @private
     */
    _setupEventListeners() {
        if (!this._container) return;

        // Table sorting
        const sortButtons = this._container.querySelectorAll('[data-sort]');
        sortButtons.forEach(button => {
            // use once option to prevent re-attach stacking
            button?.addEventListener?.('click', () => this.handleSort(button.dataset.sort), { once: true });
        });

        // Export buttons (PDF/Excel/CSV)
        if (!this._exportButtonsBound) {
            const exportPDFBtn = document.getElementById('exportProgramPDF');
            const exportExcelBtn = document.getElementById('exportProgramExcel');
            const exportCSVBtn = document.getElementById('exportProgramCSV');

            if (exportPDFBtn) {
                exportPDFBtn.disabled = false;
                exportPDFBtn.classList.remove('cursor-not-allowed', 'opacity-50', 'text-gray-400', 'bg-gray-100');
                const icon = exportPDFBtn.querySelector('i');
                if (icon) {
                    icon.classList.remove('text-gray-400');
                    icon.classList.add('text-red-600');
                }
                exportPDFBtn.addEventListener('click', () => this._exportData('pdf'));
            }

            if (exportExcelBtn) {
                exportExcelBtn.disabled = false;
                exportExcelBtn.classList.remove('cursor-not-allowed', 'opacity-50', 'text-gray-400', 'bg-gray-100');
                const icon = exportExcelBtn.querySelector('i');
                if (icon) {
                    icon.classList.remove('text-gray-400');
                    icon.classList.add('text-green-600');
                }
                exportExcelBtn.addEventListener('click', () => this._exportData('xlsx'));
            }

            if (exportCSVBtn) {
                exportCSVBtn.disabled = false;
                exportCSVBtn.classList.remove('cursor-not-allowed', 'opacity-50', 'text-gray-400', 'bg-gray-100');
                const icon = exportCSVBtn.querySelector('i');
                if (icon) {
                    icon.classList.remove('text-gray-400');
                    icon.classList.add('text-gray-600');
                }
                exportCSVBtn.addEventListener('click', () => this._exportData('csv'));
            }

            this._exportButtonsBound = true;
        }
    }

    /**
     * Setup filter event listeners
     * @private
     */
    _setupFilters() {
        const statusFilter = document.getElementById('programStatusFilter');
        const kategoriFilter = document.getElementById('programKategoriFilter');

        if (statusFilter) {
            this.addEventListenerSafe(statusFilter, 'change', () => {
                this._filters.status = statusFilter.value;
                this.loadData();
            });
        }

        if (kategoriFilter) {
            this.addEventListenerSafe(kategoriFilter, 'change', () => {
                this._filters.kategori = kategoriFilter.value;
                this.loadData();
            });
            // Populate kategori from API with numeric IDs
            this._populateKategoriOptions(kategoriFilter).catch(() => {/* ignore */});
        }
    }

    /** @private */
    async _populateKategoriOptions(selectEl) {
        try {
            const B = (window.BASE_URL || '').replace(/\/+$/, '');
            const res = await fetch(`${B}/api/kategori/list.php`);
            const json = await res.json();
            if (!json.success || !Array.isArray(json.data)) return;
            const current = selectEl.value;
            const opts = ['<option value="all">Semua Kategori</option>'].concat(
                json.data.map(k => `<option value="${k.id}">${k.nama_kategori}</option>`)
            );
            selectEl.innerHTML = opts.join('');
            if (current && current !== 'all') {
                // Try to preserve previous selection by id or name
                const foundById = selectEl.querySelector(`option[value="${current}"]`);
                if (foundById) selectEl.value = current; else selectEl.value = 'all';
            } else {
                selectEl.value = 'all';
            }
        } catch (_) { /* noop */ }
    }

    /**
     * Load program data from API
     */
    async loadData() {
        this.log('📊 Loading program data...');

        try {
            // Merge global + local filters then normalize for backend
            const globalFilters = this._parentManager?.getGlobalFilters?.() || {};
            const merged = { ...globalFilters, ...this._filters };
            const f = this.#normalizeFilters(merged);

            const params = new URLSearchParams({
                page: this._currentPage,
                limit: this._itemsPerPage,
                status: f.status || 'all',
                kategori: f.kategori || 'all',
                search: f.search || '',
                beranda: f.beranda || 'all',
                start_date: f.start_date || '',
                end_date: f.end_date || '',
                sort: this._sortConfig.field || 'tanggal_dibuat',
                direction: this._sortConfig.direction === 'asc' ? 'asc' : 'desc'
            });

            // Use existing program API with dynamic base
            const B = (window.BASE_URL || '').replace(/\/+$/, '');
            let result;
            // Prefer hardened laporan endpoint
            try {
                const resNew = await fetch(`${this._apiEndpoint}?${params}`);
                result = await resNew.json();
                if (!result?.success || !result?.data?.programs) throw new Error('Fallback');
                this._currentData = result.data.programs || [];
                this._totalItems = result.data.pagination?.total_records || this._currentData.length || 0;
                // Summary direct
                this.updateStatistics(result.data.summary || {});
                this._renderTable();
                this._renderPagination({
                    current_page: result.data.pagination?.page || this._currentPage,
                    total_pages: result.data.pagination?.total_pages || 1,
                    per_page: result.data.pagination?.per_page || this._itemsPerPage,
                    total_records: result.data.pagination?.total_records || this._totalItems,
                    has_next_page: (result.data.pagination?.page || 1) < (result.data.pagination?.total_pages || 1),
                    has_prev_page: (result.data.pagination?.page || 1) > 1,
                    showing_start: this._currentData.length ? 1 : 0,
                    showing_end: this._currentData.length
                });
                this.log('✅ Program data loaded (laporan endpoint)');
                return;
            } catch (_) {
                // Fallback to legacy
                const response = await fetch(`${B}/api/program/list.php?${params}`);
                result = await response.json();
                if (result.success) {
                    this._currentData = result.data || [];
                    this._totalItems = result.pagination?.total_records || result.data?.length || 0;
                    this._renderTable();
                    this._renderPagination(result.pagination);
                    await this._loadStats();
                    this.log('✅ Program data loaded (legacy endpoint)');
                } else {
                    throw new Error(result.message || 'Failed to load program data');
                }
            }
        } catch (error) {
            this.error('❌ Failed to load program data:', error);
            this.showError('Gagal memuat data program donasi');
        }
    }

    /**
     * Normalize filters to match backend expectations
     * @private
     */
    #normalizeFilters(filters = {}) {
        const out = { ...filters };

        // Normalize status to backend-friendly values
        const sRaw = (out.status ?? '').toString().trim();
        const s = sRaw.toLowerCase();
        if (!sRaw || s === 'all' || s === 'semua' || s === 'semua status') {
            out.status = 'all';
        } else if (['aktif'].includes(s)) {
            out.status = 'aktif';
        } else if (['selesai', 'completed', 'complete'].includes(s)) {
            out.status = 'selesai';
        } else if (['nonaktif', 'non-active', 'non active', 'tidak aktif', 'draft'].includes(s)) {
            out.status = 'nonaktif';
        } else {
            // fallback leave as-is if backend can handle
            out.status = sRaw;
        }

        // Normalize kategori: allow numeric id or name string; empty => 'all'
        const kRaw = (out.kategori ?? '').toString().trim();
        if (!kRaw || kRaw.toLowerCase() === 'all' || kRaw.toLowerCase() === 'semua' || kRaw.toLowerCase() === 'semua kategori') {
            out.kategori = 'all';
        } else if (/^\d+$/.test(kRaw)) {
            out.kategori = kRaw; // numeric id
        } else {
            out.kategori = kRaw; // name as provided
        }

        // Normalize beranda filter
        const bRaw = (out.beranda ?? '').toString().trim().toLowerCase();
        if (!bRaw || bRaw === 'all' || bRaw === 'semua') out.beranda = 'all';

        // Pass through search
        if (out.search == null) out.search = '';
        // Pass through dates if present (do not coerce)
        if (out.start_date == null) out.start_date = '';
        if (out.end_date == null) out.end_date = '';

        return out;
    }

    /**
     * Load program statistics
     * @private
     */
    async _loadStats() {
        try {
            const globalFilters = this._parentManager?.getGlobalFilters?.() || {};
            const merged = { ...globalFilters, ...this._filters };
            const f = this.#normalizeFilters(merged);
            const params = new URLSearchParams({
                status: f.status || 'all',
                kategori: f.kategori || 'all',
                search: f.search || '',
                beranda: f.beranda || 'all'
            });
            const B = (window.BASE_URL || '').replace(/\/+$/, '');
            const response = await fetch(`${B}/api/program/stats.php?${params.toString()}`);
            const result = await response.json();

            if (result.success) {
                this.updateStatistics(result.data);
            }
        } catch (error) {
            this.error('❌ Failed to load program stats:', error);
        }
    }

    /**
     * Refresh program data
     */
    async refresh() {
        await this.loadData();
    }

    /**
     * Export program data to Excel/CSV reflecting active filters
     * @private
     */
    async _exportData(format = 'xlsx') {
        try {
            const globalFilters = this._parentManager?.getGlobalFilters?.() || {};
            const merged = { ...globalFilters, ...this._filters };
            const f = this.#normalizeFilters(merged);

            const params = new URLSearchParams({
                export: '1',
                status: f.status || 'all',
                kategori: f.kategori || 'all',
                search: f.search || '',
                beranda: f.beranda || 'all',
                start_date: f.start_date || '',
                end_date: f.end_date || '',
                sort: this._sortConfig.field || 'tanggal_dibuat',
                direction: this._sortConfig.direction === 'asc' ? 'asc' : 'desc'
            });

            const B = (window.BASE_URL || '').replace(/\/+$/, '');
            let data = [];
            try {
                const csrf = (document.querySelector('meta[name="csrf-token"]')?.content || '');
                const resNew = await fetch(`${this._apiEndpoint}?${params.toString()}`, { headers: { 'X-CSRF-Token': csrf } });
                const jsonNew = await resNew.json();
                if (!jsonNew?.success || !Array.isArray(jsonNew?.data?.programs)) throw new Error('fallback');
                data = jsonNew.data.programs;
            } catch (_) {
                const csrf = (document.querySelector('meta[name="csrf-token"]')?.content || '');
                const url = `${B}/api/program/list.php?${params.toString()}`;
                const res = await fetch(url, { headers: { 'X-CSRF-Token': csrf } });
                const json = await res.json();
                if (!json.success) throw new Error(json.message || 'Gagal mengekspor data');
                data = Array.isArray(json.data) ? json.data : [];
            }
            if (!data.length) { this.showError('Tidak ada data untuk diekspor'); return; }

            const rows = data.map(p => ({
                'Judul Program': this._getProgramTitle(p),
                'Kategori': this._getCategoryName(p) || '-',
                'Terkumpul': p.terkumpul || p.collected_amount || 0,
                'Target': p.target_donasi || p.target_amount || 0,
                'Donatur': p.jumlah_donatur || p.donor_count || 0,
                'Status': p.status || '-',
                'Tanggal Dibuat': p.tanggal_dibuat || p.created_at || ''
            }));

            const fileName = `laporan-program-${new Date().toISOString().slice(0,10)}.${format}`;
            if (format === 'pdf') {
                const doc = new jspdf.jsPDF('p', 'pt');
                doc.text('Laporan Program Donasi', 40, 30);
                const head = [[
                    'Judul Program','Kategori','Terkumpul','Target','Donatur','Status','Tanggal Dibuat'
                ]];
                const body = rows.map(r => [
                    r['Judul Program'], r['Kategori'], String(r['Terkumpul']), String(r['Target']), String(r['Donatur']), r['Status'], r['Tanggal Dibuat']
                ]);
                doc.autoTable({ head, body, startY: 50 });
                doc.save(fileName);
            } else {
                const ws = XLSX.utils.json_to_sheet(rows);
                const wb = XLSX.utils.book_new();
                XLSX.utils.book_append_sheet(wb, ws, 'Program Donasi');
                if (format === 'csv') {
                    const csv = XLSX.utils.sheet_to_csv(ws);
                    const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
                    this._downloadBlob(blob, fileName);
                } else {
                    XLSX.writeFile(wb, fileName);
                }
            }
        } catch (err) {
            this.error('❌ Export gagal:', err);
            this.showError('Gagal mengekspor data program');
        }
    }

    /**
     * Export seluruh data donasi untuk 1 program (tanpa paginasi, abaikan filter lain)
     * @private
     */
    async _exportDonasiPerProgram(programId, format = 'xlsx') {
        try {
            const B = (window.BASE_URL || '').replace(/\/+$/, '');
            const params = new URLSearchParams({ export: '1', program_id: String(programId) });
            const url = `${B}/api/donasi/list.php?${params.toString()}`;
            const res = await fetch(url);
            const json = await res.json();
            if (!json?.success) throw new Error(json?.message || 'Gagal mengambil data donasi program');

            const data = Array.isArray(json.data) ? json.data : [];
            if (data.length === 0) {
                this.showError('Tidak ada data donasi untuk program ini');
                return;
            }

            const rows = data.map(d => ({
                'Referensi': d.ref || '-',
                'Nama Donatur': d.donor_name || 'Anonim',
                'Kontak': d.donor_phone || d.donor_email || '',
                'Nominal': this._formatCurrency(d.amount || 0),
                'Metode': this._normalizeMethodName(d),
                'Program': d.program || '-',
                'Status': this._normalizeStatusText(d.status),
                'Tanggal': d.created_at || ''
            }));

            const today = new Date().toISOString().slice(0,10);
            // Determine program name for headers and filename
            const programFromList = (this._currentData || []).find(p => String(p.id) === String(programId));
            const programName = programFromList ? this._getProgramTitle(programFromList) : (rows[0]?.['Program'] || `Program ${programId}`);
            const programSlug = String(programName).toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/(^-|-$)/g, '');
            const fileName = `donasi-${programSlug}-${today}.${format}`;

            if (format === 'pdf') {
                const doc = new jspdf.jsPDF({ orientation: 'p', unit: 'pt', format: 'a4' });
                doc.setFontSize(11);
                doc.text(`Laporan Donasi - ${programName}`, 40, 30);
                const head = [[ 'Referensi','Nama Donatur','Kontak','Nominal','Metode','Program','Status','Tanggal' ]];
                const body = rows.map(r => [ r['Referensi'], r['Nama Donatur'], r['Kontak'], String(r['Nominal']), r['Metode'], r['Program'], r['Status'], r['Tanggal'] ]);
                doc.autoTable({ head, body, startY: 46, margin: { left: 24, right: 24 }, styles: { fontSize: 8, cellPadding: 3 }, headStyles: { fontSize: 9, fillColor: [240,240,240], textColor: 20, fontStyle: 'bold' }, columnStyles: { 3: { halign: 'right' } } });
                doc.save(fileName);
            } else {
                // Build worksheet using AOA to include title row with program name
                const headerRow = Object.keys(rows[0]);
                const aoa = [[`Laporan Donasi - ${programName}`], [], headerRow, ...rows.map(r => headerRow.map(k => r[k]))];
                const ws = XLSX.utils.aoa_to_sheet(aoa);
                const wb = XLSX.utils.book_new();
                XLSX.utils.book_append_sheet(wb, ws, 'Donasi Program');
                if (format === 'csv') {
                    const csv = XLSX.utils.sheet_to_csv(ws);
                    const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
                    this._downloadBlob(blob, fileName);
                } else {
                    XLSX.writeFile(wb, fileName);
                }
            }
        } catch (err) {
            this.error('❌ Export donasi per program gagal:', err);
            this.showError('Gagal mengekspor donasi program');
        }
    }

    /** @private */
    _normalizeMethodName(donation) {
        try {
            const id = donation?.payment_method_id ?? donation?.metode_pembayaran_id ?? donation?.payment_method ?? donation?.metode_pembayaran;
            const m = typeof id === 'string' ? id.toLowerCase() : id;
            const map = { 1: 'QRIS Statis', 2: 'QRIS Dinamis', 3: 'Bank Muamalat', '1': 'QRIS Statis', '2': 'QRIS Dinamis', '3': 'Bank Muamalat', 'qris': 'QRIS' };
            if (map[m]) return map[m];
            if (typeof donation?.payment_method === 'object') {
                return donation.payment_method?.nama_metode || donation.payment_method?.name || donation.payment_method?.kode || 'Metode Lainnya';
            }
            if (typeof donation?.metode_pembayaran === 'object') {
                return donation.metode_pembayaran?.nama_metode || donation.metode_pembayaran?.name || donation.metode_pembayaran?.kode || 'Metode Lainnya';
            }
            return 'Metode Lainnya';
        } catch { return 'Metode Lainnya'; }
    }

    /** @private */
    _normalizeStatusText(status) {
        const s = String(status || '').toLowerCase();
        if (s === 'verified' || s === 'berhasil' || s === 'success') return 'Berhasil';
        if (s === 'pending' || s === 'menunggu') return 'Menunggu';
        if (s === 'rejected' || s === 'gagal' || s === 'failed') return 'Gagal';
        return 'Status Tidak Diketahui';
    }

    /**
     * Update statistics UI
     * @private
     */
    _updateStatisticsCompat(stats = {}) {
        // Support various backend key names; prioritize real DB-backed program stats
        // Program stats API (api/program/stats.php) returns:
        // - totalPrograms, totalCollected, totalDonors, collectionPercentage
        const totalPrograms = Number(
            stats.totalPrograms ?? stats.total_programs ?? stats.total ?? 0
        );
        const totalFunds = Number(
            stats.totalCollected ?? stats.total_funds ?? stats.totalDana ?? stats.total_terkumpul ?? 0
        );
        // For this page, "beneficiaries" card displays total donors of programs (no dedicated beneficiaries metric)
        const beneficiaries = Number(
            stats.totalDonors ?? stats.total_beneficiaries ?? stats.penerima ?? 0
        );
        const avgProgress = Number(
            stats.collectionPercentage ?? stats.avg_progress ?? stats.avgProgress ?? 0
        );

        const elTotal = document.getElementById('totalPrograms');
        const elFunds = document.getElementById('programTotalFunds');
        const elBeneficiaries = document.getElementById('programBeneficiaries');
        const elAvg = document.getElementById('programAvgProgress');

        if (elTotal) elTotal.textContent = this._formatNumber(totalPrograms);
        if (elFunds) elFunds.textContent = this._formatCurrency(totalFunds);
        if (elBeneficiaries) elBeneficiaries.textContent = this._formatNumber(beneficiaries);
        if (elAvg) elAvg.textContent = `${avgProgress}%`;
    }

    /** @private */
    _downloadBlob(blob, filename) {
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
     * Handle data updates from SSE
     */
    handleDataUpdate(data) {
        this.log('📡 Received program data update via SSE');

        if (data.type === 'program_updated') {
            this._handleProgramUpdate(data.program);
        } else if (data.type === 'new_donation') {
            this._handleNewDonation(data.donation);
        } else if (data.type === 'bulk_update') {
            this.loadData(); // Reload all data
        }
    }

    /**
     * Handle transaction updates
     */
    handleTransactionUpdate(transaction) {
        if (transaction.program_id) {
            this._handleProgramDonationUpdate(transaction);
        }
    }

    /**
     * Update statistics display
     */
    updateStatistics(stats) {
        this._updateStatisticsCompat(stats);
    }

    /**
     * Render program table
     * @private
     */
    _renderTable() {
        if (!this._tableBody) return;

        if (this._currentData.length === 0) {
            this._tableBody.innerHTML = `
                <tr>
                    <td colspan="8" class="px-6 py-8 text-center text-gray-500">
                        <div class="flex flex-col items-center space-y-2">
                            <i class="fas fa-project-diagram text-3xl text-gray-300"></i>
                            <p>Tidak ada data program donasi ditemukan</p>
                        </div>
                    </td>
                </tr>
            `;
            return;
        }

        const rows = this._currentData.map(program => {
            const percentage = program.target_donasi > 0 ?
                Math.min(100, (program.terkumpul / program.target_donasi * 100)) : 0;

            return `
                <tr class="hover:bg-gray-50 transition-colors duration-200">
                    <td class="px-6 py-4">
                        <div class="text-sm font-medium text-gray-900">
                            ${this._getProgramTitle(program)}
                        </div>
                        <div class="text-xs text-gray-500 mt-1">
                            ${this._renderCategoryBadge(program)}
                        </div>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap">
                        <div class="text-sm font-semibold text-green-600">
                            ${this._formatCurrency(program.terkumpul || 0)}
                        </div>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap">
                        <div class="text-sm text-gray-900">
                            ${this._formatCurrency(program.target_donasi || 0)}
                        </div>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap">
                        <div class="flex items-center space-x-2">
                            <div class="flex-1">
                                <div class="progress-bar">
                                    <div class="progress-fill" style="width: ${percentage}%"></div>
                                </div>
                            </div>
                            <div class="text-sm font-medium text-gray-900 min-w-[3rem]">
                                ${percentage.toFixed(1)}%
                            </div>
                        </div>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap">
                        <div class="text-sm text-gray-900">
                            ${(program.jumlah_donatur || 0).toLocaleString('id-ID')} orang
                        </div>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                        ${this._formatDate(program.tanggal_dibuat)}
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap">
                        ${this._renderStatusBadge(program.status)}
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap">
                        <div class="flex items-center space-x-2" role="group" aria-label="Aksi ekspor">
                            <button class="text-red-600 hover:text-red-700" title="Export PDF" data-action="export-program" data-format="pdf" data-program-id="${program.id}">
                                <i class="fas fa-file-pdf"></i>
                            </button>
                            <button class="text-green-600 hover:text-green-700" title="Export Excel" data-action="export-program" data-format="xlsx" data-program-id="${program.id}">
                                <i class="fas fa-file-excel"></i>
                            </button>
                            <button class="text-gray-600 hover:text-gray-700" title="Export CSV" data-action="export-program" data-format="csv" data-program-id="${program.id}">
                                <i class="fas fa-file-alt"></i>
                            </button>
                        </div>
                    </td>
                </tr>
            `;
        }).join('');

        this._tableBody.innerHTML = rows;

        // Delegate click for export actions (bind once)
        if (!this._tableClickBound) {
            this._tableBody.addEventListener('click', (ev) => {
                const btn = ev.target.closest('[data-action="export-program"]');
                if (!btn) return;
                const programId = btn.getAttribute('data-program-id');
                const format = btn.getAttribute('data-format') || 'xlsx';
                if (!programId) return;
                this._exportDonasiPerProgram(programId, format);
            });
            this._tableClickBound = true;
        }
    }

    /**
     * Render pagination controls
     * @private
     */
    _renderPagination() {
        if (!this._pagination) return;

        const totalPages = Math.ceil(this._totalItems / this._itemsPerPage);

        const paginationHTML = `
            <div class="flex items-center justify-between">
                <div class="flex items-center space-x-2">
                    <button id="prevPageProgram" class="px-3 py-2 border border-gray-300 rounded-md text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 disabled:opacity-50 disabled:cursor-not-allowed" ${this._currentPage <= 1 ? 'disabled' : ''}>
                        <i class="fas fa-chevron-left mr-1"></i>Sebelumnya
                    </button>
                    <div id="paginationProgram" class="flex space-x-1">
                        ${this._generatePageButtons(totalPages)}
                    </div>
                    <button id="nextPageProgram" class="px-3 py-2 border border-gray-300 rounded-md text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 disabled:opacity-50 disabled:cursor-not-allowed" ${this._currentPage >= totalPages ? 'disabled' : ''}>
                        Selanjutnya<i class="fas fa-chevron-right ml-1"></i>
                    </button>
                </div>
                <div class="text-sm text-gray-500">
                    Menampilkan <span id="showingStartProgram">${(this._currentPage - 1) * this._itemsPerPage + 1}</span>-<span id="showingEndProgram">${Math.min(this._currentPage * this._itemsPerPage, this._totalItems)}</span> dari <span id="totalRowsProgram">${this._totalItems}</span> program
                </div>
            </div>
        `;

        this._pagination.innerHTML = paginationHTML;

        // Add event listeners for pagination buttons
        const prevBtn = document.getElementById('prevPageProgram');
        const nextBtn = document.getElementById('nextPageProgram');

        if (prevBtn) {
            this.addEventListenerSafe(prevBtn, 'click', () => this.goToPage(this._currentPage - 1));
        }

        if (nextBtn) {
            this.addEventListenerSafe(nextBtn, 'click', () => this.goToPage(this._currentPage + 1));
        }
    }

    /**
     * Generate page buttons for pagination
     * @private
     */
    _generatePageButtons(totalPages) {
        const maxVisiblePages = 5;
        let startPage = Math.max(1, this._currentPage - Math.floor(maxVisiblePages / 2));
        let endPage = Math.min(totalPages, startPage + maxVisiblePages - 1);

        if (endPage - startPage + 1 < maxVisiblePages) {
            startPage = Math.max(1, endPage - maxVisiblePages + 1);
        }

        const buttons = [];
        for (let i = startPage; i <= endPage; i++) {
            const isActive = i === this._currentPage;
            buttons.push(`
                <button
                    class="px-3 py-2 text-sm border rounded-md transition-colors duration-200 ${
                        isActive
                            ? 'bg-blue-600 text-white border-blue-600'
                            : 'bg-white text-gray-700 border-gray-300 hover:bg-gray-50'
                    }"
                    onclick="window.laporanManager?.tabManagers?.program?.goToPage?.(${i})"
                    ${isActive ? 'disabled' : ''}
                >
                    ${i}
                </button>
            `);
        }

        return buttons.join('');
    }

    /**
     * Get plain category name from various shapes
     * @private
     */
    _getCategoryName(program) {
        try {
            const kat = program?.kategori ?? program?.category;
            if (typeof kat === 'string') return kat;
            if (kat && typeof kat === 'object') return kat.nama || kat.name || kat.nama_kategori || kat.title || '';
            if (program?.nama_kategori) return program.nama_kategori;
            return '';
        } catch { return ''; }
    }

    /**
     * Render category badge using normalized name
     * @private
     */
    _renderCategoryBadge(program) {
        try {
            const name = this._getCategoryName(program);
            if (!name) return '<span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-gray-100 text-gray-600">Tidak ada kategori</span>';
            return `<span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-blue-50 text-blue-700 border border-blue-200">
                <i class="fas fa-tag mr-1"></i>${name}
            </span>`;
        } catch (_) {
            return '<span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-gray-100 text-gray-600">-</span>';
        }
    }

    /**
     * Render status badge with color mapping
     * @private
     */
    _renderStatusBadge(status) {
        const s = String(status || '').toLowerCase();
        let cls = 'bg-gray-100 text-gray-700 border border-gray-200';
        let label = status || '-';
        if (s === 'aktif') { cls = 'bg-green-50 text-green-700 border border-green-200'; label = 'Aktif'; }
        else if (s === 'selesai' || s === 'completed') { cls = 'bg-blue-50 text-blue-700 border border-blue-200'; label = 'Selesai'; }
        else if (s === 'nonaktif' || s === 'non-active' || s === 'draft') { cls = 'bg-yellow-50 text-yellow-700 border border-yellow-200'; label = 'Nonaktif'; }

        return `<span class="inline-flex items-center px-2.5 py-0.5 rounded text-xs font-medium ${cls}"><i class="fas fa-circle mr-1 text-[8px]"></i>${label}</span>`;
    }

    /**
     * Update statistics cards
     * @private
     */
    #updateStatistics(stats) {
        const elements = {
            totalPrograms: document.getElementById('totalPrograms'),
            programTotalFunds: document.getElementById('programTotalFunds'),
            programBeneficiaries: document.getElementById('programBeneficiaries'),
            programAvgProgress: document.getElementById('programAvgProgress')
        };

        if (elements.totalPrograms && stats.total_programs !== undefined) {
            elements.totalPrograms.textContent = stats.total_programs.toLocaleString('id-ID');
        }

        if (elements.programTotalFunds && stats.total_funds) {
            elements.programTotalFunds.textContent = this._formatCurrency(stats.total_funds);
        }

        if (elements.programBeneficiaries && stats.total_beneficiaries !== undefined) {
            elements.programBeneficiaries.textContent = stats.total_beneficiaries.toLocaleString('id-ID');
        }

        if (elements.programAvgProgress && stats.average_progress !== undefined) {
            elements.programAvgProgress.textContent = `${stats.average_progress.toFixed(1)}%`;
        }
    }

    /**
     * Handle sorting
     * @private
     */
    handleSort(field) {
        const mapped = this._mapSortField(field);
        if (this._sortConfig.field === mapped) {
            this._sortConfig.direction = this._sortConfig.direction === 'asc' ? 'desc' : 'asc';
        } else {
            this._sortConfig.field = mapped;
            this._sortConfig.direction = 'desc';
        }

        this._currentPage = 1;
        this.loadData();
    }

    /** @private */
    _mapSortField(field) {
        switch (field) {
            case 'judul': return 'judul';
            case 'donasi_terkumpul': return 'progress';
            case 'target_donasi': return 'target_nominal';
            case 'persentase': return 'progress';
            case 'jumlah_donatur': return 'tanggal_dibuat'; // fallback (not supported)
            case 'tanggal_dibuat': return 'tanggal_dibuat';
            case 'status': return 'status';
            default: return 'tanggal_dibuat';
        }
    }

    /**
     * Go to specific page
     */
    goToPage(page) {
        const totalPages = Math.ceil(this._totalItems / this._itemsPerPage);

        if (page >= 1 && page <= totalPages) {
            this._currentPage = page;
            this.loadData();
        }
    }

    /**
     * Apply current filters
     * @private
     */
    _applyFilters() {
        this._currentPage = 1;
        this.loadData();
    }

    /**
     * Handle program update from SSE
     * @private
     */
    _handleProgramUpdate(program) {
        const index = this._currentData.findIndex(p => p.id === program.id);
        if (index !== -1) {
            this._currentData[index] = program;
            this._renderTable();
        }
    }

    /**
     * Handle new donation affecting program
     * @private
     */
    _handleNewDonation(donation) {
        if (donation.program_id) {
            // Update program collected amount
            const program = this._currentData.find(p => p.id === donation.program_id);
            if (program) {
                program.collected_amount = (program.collected_amount || 0) + (donation.amount || 0);
                program.donor_count = (program.donor_count || 0) + 1;
                this._renderTable();
            }
        }
    }

    /**
     * Handle program donation update
     * @private
     */
    _handleProgramDonationUpdate(transaction) {
        const program = this._currentData.find(p => p.id === transaction.program_id);
        if (program && transaction.status === 'success') {
            program.collected_amount = (program.collected_amount || 0) + (transaction.amount || 0);
            this._renderTable();
        }
    }

    // Removed duplicate older badge helpers to avoid conflicts

    /**
     * Format currency
     * @private
     */
    _formatCurrency(amount) {
        return new Intl.NumberFormat('id-ID', {
            style: 'currency',
            currency: 'IDR',
            minimumFractionDigits: 0
        }).format(amount || 0);
    }

    /**
     * Format number with Indonesian locale
     * @private
     */
    _formatNumber(n) {
        try { return new Intl.NumberFormat('id-ID').format(n || 0); }
        catch { return String(n || 0); }
    }

    /**
     * Safely get program title from various shapes
     * @private
     */
    _getProgramTitle(program) {
        try {
            if (!program) return 'Untitled Program';
            if (typeof program === 'string') return program || 'Untitled Program';
            if (typeof program === 'object') {
                return program.judul || program.title || program.nama || program.name || 'Untitled Program';
            }
            return String(program) || 'Untitled Program';
        } catch {
            return 'Untitled Program';
        }
    }

    /**
     * Format date
     * @private
     */
    _formatDate(dateString) {
        if (!dateString) return '-';
        const date = new Date(dateString);
        return date.toLocaleDateString('id-ID');
    }

    /**
     * Show error message
     * @private
     */
    // Deprecated private error method replaced by public showError()
    _noopShowError(message) { this.showError(message); }

    /**
     * Safe event listener addition
     * @private
     */
    addEventListenerSafe(element, event, handler) {
        if (element && typeof handler === 'function') {
            element.addEventListener(event, handler);
        }
    }

    /**
     * Logging helper
     * @private
     */
    log(...args) {
        console.log('[ProgramTabManager]', ...args);
    }

    /**
     * Error logging helper
     * @private
     */
    error(...args) {
        console.error('[ProgramTabManager]', ...args);
    }

    /**
     * Show error message (public)
     */
    showError(message) {
        try {
            // Prefer parent manager toast if available
            this._parentManager?.showToast?.(message, 'error');
        } catch (_) {
            // ignore
        }
        // Fallbacks
        if (window?.ToastManager?.show) {
            window.ToastManager.show(message, 'error');
        } else {
            console.error('[ProgramTabManager] ', message);
        }
    }
}

export default ProgramTabManager;
