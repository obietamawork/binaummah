import { formatJakartaDateTimeColon } from '../../utils/time.js';

/**
 * QRISTabManager - Manages the QRIS Log tab in the report system
 * Handles QRIS transaction data, real-time updates, and UI interactions
 *
 * @author BMT Bina Ummah Dev Team
 * @version 1.0.0
 * @since 2025
 */

export class QRISTabManager {
    #parentManager = null;
    #container = null;
    #tableBody = null;
    #pagination = null;
    #currentData = [];
    #currentPage = 1;
    #itemsPerPage = 25;
    #totalItems = 0;
    #filters = {};
    #sortConfig = { field: 'timestamp', direction: 'desc' };
    // Guard to prevent duplicate event listener bindings
    #listenersBound = false;

    // API endpoints (dynamic base URL)
    #apiEndpoint = (typeof window !== 'undefined' && typeof window.getBaseUrl === 'function'
        ? window.getBaseUrl()
        : (window.BASE_URL || '/')) + 'api/laporan/qris.php'; // returns summary + recent_transactions
    #exportEndpoint = (typeof window !== 'undefined' && typeof window.getBaseUrl === 'function'
        ? window.getBaseUrl()
        : (window.BASE_URL || '/')) + 'api/export/qris.php';

    constructor(parentManager) {
        this.#parentManager = parentManager;
        this.#container = document.getElementById('qris-tab');
        this.#tableBody = document.getElementById('qrisTableBody');
        this.#pagination = document.getElementById('pageNumbersQRIS');

        this.log('🔧 QRISTabManager initialized');
    }

    /**
     * Initialize the QRIS tab manager
     */
    async initialize() {
        this.log('🚀 Initializing QRISTabManager...');

        try {
            // Initialize listeners and load
            this.#setupEventListeners();
            this.#setupFilters();
            await this.loadData();

            this.log('✅ QRISTabManager initialized successfully');
        } catch (error) {
            this.error('❌ Failed to initialize QRISTabManager:', error);
            throw error;
        }
    }

    /**
     * Setup event listeners for QRIS tab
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
        const prevBtn = document.getElementById('prevPageQRIS');
        const nextBtn = document.getElementById('nextPageQRIS');

        if (prevBtn) {
            this.#addEventListenerSafe(prevBtn, 'click', () => this.goToPage(this.#currentPage - 1));
        }

        if (nextBtn) {
            this.#addEventListenerSafe(nextBtn, 'click', () => this.goToPage(this.#currentPage + 1));
        }

        // Items per page selector
        const itemsPerPageSelect = document.getElementById('itemsPerPageQRIS');
        if (itemsPerPageSelect) {
            this.#addEventListenerSafe(itemsPerPageSelect, 'change', (e) => {
                this.#itemsPerPage = parseInt(e.target.value);
                this.#currentPage = 1;
                this.loadData();
            });
        }

        // Export buttons (enable PDF/Excel/CSV with colored icons)
        const exportPDFBtn = document.getElementById('exportQrisPDF');
        const exportExcelBtn = document.getElementById('exportQrisExcel');
        const exportCSVBtn = document.getElementById('exportQrisCSV');

        if (exportPDFBtn) {
            exportPDFBtn.disabled = false;
            exportPDFBtn.classList.remove('cursor-not-allowed', 'opacity-50', 'text-gray-400', 'bg-gray-100');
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
     * Setup filter event listeners
     * @private
     */
    #setupFilters() {
        const statusFilter = document.getElementById('qrisStatusFilter');

        if (statusFilter) {
            this.#addEventListenerSafe(statusFilter, 'change', () => {
                this.#filters.status = statusFilter.value;
                this.#applyFilters();
            });
        }
    }

    /**
     * Load QRIS data from API
     */
    async loadData() {
        this.log('📊 Loading QRIS data...');

        try {
            // laporan/qris.php returns a combined payload; include filters
            const params = this.#buildFiltersParams(false);

            const url = params.toString() ? `${this.#apiEndpoint}?${params.toString()}` : this.#apiEndpoint;
            const response = await fetch(url, { credentials: 'same-origin' });
            if (!response.ok) {
                const status = response.status;
                throw new Error(`HTTP ${status}`);
            }
            const result = await response.json();

            if (result.success) {
                const data = result.data || {};
                const list = data.recent_transactions || [];
                this.#currentData = Array.isArray(list) ? list : [];
                this.#totalItems = this.#currentData.length;

                // Update stats from summary (accept multiple key styles)
                const s = data.summary || {};
                const compatible = {
                    success_count: s.success_count ?? s.successful_transactions ?? s.success ?? 0,
                    pending_count: s.pending_count ?? s.pending_transactions ?? s.pending ?? 0,
                    failed_count: s.failed_count ?? s.failed_transactions ?? s.failed ?? 0,
                    total_amount: s.total_amount ?? 0,
                    total_records: s.total_records ?? s.total_transactions ?? s.total ?? 0
                };
                this.#updateStatistics(compatible);

                // Render table with client-side pagination
                this.#renderTable();
                this.#renderPagination({
                    total_pages: Math.max(1, Math.ceil(this.#totalItems / this.#itemsPerPage)),
                    current_page: this.#currentPage
                });

                this.log('✅ QRIS data loaded successfully');
            } else {
                throw new Error(result.message || 'Failed to load QRIS data');
            }
        } catch (error) {
            this.error('❌ Failed to load QRIS data:', error);
            this.#showError(error?.message?.includes('403') ? 'Akses ditolak (admin saja)' : 'Gagal memuat data QRIS');
            // Render empty state to stop any loading state in UI
            if (this.#tableBody) {
                    this.#tableBody.innerHTML = `
                        <tr>
                            <td colspan="7" class="px-6 py-8 text-center text-gray-500">
                            <div class="flex flex-col items-center space-y-2">
                                <i class="fas fa-exclamation-triangle text-3xl text-gray-300"></i>
                                <p>Gagal memuat data QRIS${error?.message ? `: ${error.message}` : ''}</p>
                            </div>
                        </td>
                    </tr>
                `;
            }
        }
    }

    /**
     * Load QRIS statistics
     * @private
     */
    async #loadStats() { /* stats are included in laporan/qris.php; handled in loadData */ }

    /**
     * Refresh QRIS data
     */
    async refresh() {
        await this.loadData();
    }

    /**
     * Handle data updates from SSE
     */
    handleDataUpdate(data) {
        this.log('📡 Received QRIS data update via SSE');

        if (data.type === 'new_transaction') {
            this.#handleNewTransaction(data.transaction);
        } else if (data.type === 'transaction_updated') {
            this.#handleTransactionUpdate(data.transaction);
        } else if (data.type === 'bulk_update') {
            this.loadData(); // Reload all data
        }
    }

    /**
     * Handle transaction updates
     */
    handleTransactionUpdate(transaction) {
        if (transaction.type === 'qris') {
            this.#handleNewTransaction(transaction);
        }
    }

    /**
     * Export QRIS data to Excel/CSV reflecting current filters (client-side dataset)
     * @private
     */
    async #exportData(format = 'xlsx') {
        try {
            // Fetch full filtered dataset for export
            const params = this.#buildFiltersParams(true);
            const url = params.toString() ? `${this.#apiEndpoint}?${params.toString()}` : this.#apiEndpoint;
            const resp = await fetch(url, { credentials: 'same-origin' });
            if (!resp.ok) throw new Error(`HTTP ${resp.status}`);
            const json = await resp.json();
            if (!json?.success) throw new Error(json?.message || 'Gagal mengambil data export');
            const list = (json.data?.recent_transactions || []);
            if (!Array.isArray(list) || list.length === 0) {
                this.#showError('Tidak ada data untuk diekspor');
                return;
            }

            const rows = list.map(t => ({
                'ID Transaksi': t.reference || t.id || t.transaction_id || '-',
                'Waktu': this.#formatDateTime(t.waktu || t.created_at),
                'Donatur': t.customer || t.customer_name || 'Anonim',
                'Program': t.program || '-',
                'Jumlah': this.#formatCurrency(t.jumlah || t.amount || 0),
                'Status': t.status || '-',
                'raw_response': (typeof t.raw_response === 'string' ? t.raw_response : (t.raw_response ? JSON.stringify(t.raw_response) : '')) || '',
                'notification_payload': (typeof t.notification_payload === 'string' ? t.notification_payload : (t.notification_payload ? JSON.stringify(t.notification_payload) : '')) || ''
            }));

            const today = new Date().toISOString().slice(0,10);
            const fileName = `log-qris-${today}.${format}`;

            // Build worksheet with title header row
            const title = 'Laporan QRIS Log';
            const headerRow = Object.keys(rows[0]);
            const aoa = [[title], [], headerRow, ...rows.map(r => headerRow.map(k => r[k]))];

            if (format === 'pdf') {
                const { jsPDF } = window.jspdf || {};
                if (!jsPDF || !window.jspdf || !window.jspPDF || !window.jspdf?.autoTable) {
                    // Try even if plugin not detected (autotable augments jsPDF prototype)
                }
                const doc = new jsPDF('l', 'pt');
                doc.setFontSize(13);
                doc.text('Laporan QRIS Log', 40, 30);

                // Build condensed "Ringkasan" column for PDF to avoid wide table
                const truncate = (v, max=400) => {
                    if (!v) return '';
                    const s = String(v);
                    return s.length > max ? s.slice(0, max) + `… (${s.length} chars)` : s;
                };
                const pdfRows = rows.map(r => ({
                    'Ringkasan': [
                        `ID: ${r['ID Transaksi']}`,
                        `Waktu: ${r['Waktu']}`,
                        `Donatur: ${r['Donatur']}`,
                        `Program: ${r['Program']}`
                    ].join('\n'),
                    'Jumlah': r['Jumlah'],
                    'Status': r['Status'],
                    'raw_response': truncate(r['raw_response'], 600),
                    'notification_payload': truncate(r['notification_payload'], 600)
                }));

                const columns = [
                    { header: 'Ringkasan', dataKey: 'Ringkasan' },
                    { header: 'Jumlah', dataKey: 'Jumlah' },
                    { header: 'Status', dataKey: 'Status' },
                    { header: 'raw_response', dataKey: 'raw_response' },
                    { header: 'notification_payload', dataKey: 'notification_payload' }
                ];

                if (doc.autoTable) {
                    // Compute available width & adjust to prevent "width could not fit page" warning
                    const pageWidth = doc.internal.pageSize.getWidth();
                    const marginX = 20;
                    const available = pageWidth - marginX * 2;
                    // Narrow JSON cols more to ensure fit; allow wrapping
                    const colWidths = {
                        'Ringkasan': Math.min(230, available * 0.30),
                        'Jumlah': 60,
                        'Status': 60,
                        'raw_response': Math.min(available * 0.18, 140),
                        'notification_payload': Math.min(available * 0.18, 140)
                    };
                    doc.autoTable({
                        columns,
                        body: pdfRows,
                        startY: 50,
                        margin: { left: 20, right: 20 },
                        styles: { fontSize: 6, cellPadding: 2, overflow: 'linebreak', cellWidth: 'wrap' },
                        headStyles: { fillColor: [41, 98, 255], fontSize: 7 },
                        columnStyles: {
                            'Ringkasan': { cellWidth: colWidths['Ringkasan'] },
                            'Jumlah': { cellWidth: colWidths['Jumlah'] },
                            'Status': { cellWidth: colWidths['Status'] },
                            raw_response: { cellWidth: colWidths['raw_response'] },
                            notification_payload: { cellWidth: colWidths['notification_payload'] }
                        },
                        theme: 'grid',
                        // Let autotable wrap first; it will shrink content to fit margins
                        tableWidth: 'wrap',
                        pageBreak: 'auto',
                        didDrawPage: () => {
                            const pageSize = doc.internal.pageSize;
                            const pageHeight = pageSize.height ? pageSize.height : pageSize.getHeight();
                            doc.setFontSize(8);
                            doc.text(`Generated: ${new Date().toLocaleString('id-ID')}`, 20, pageHeight - 14);
                            const page = doc.internal.getNumberOfPages();
                            doc.text(`Page ${page}`, pageSize.width - 60, pageHeight - 14);
                        }
                    });
                }
                doc.save(fileName.replace('.pdf','') + '.pdf');
            } else {
                const ws = XLSX.utils.aoa_to_sheet(aoa);
                const wb = XLSX.utils.book_new();
                XLSX.utils.book_append_sheet(wb, ws, 'QRIS Log');
                if (format === 'csv') {
                    const csv = XLSX.utils.sheet_to_csv(ws);
                    const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
                    const url = URL.createObjectURL(blob);
                    const a = document.createElement('a');
                    a.href = url;
                    a.download = fileName;
                    document.body.appendChild(a);
                    a.click();
                    document.body.removeChild(a);
                    URL.revokeObjectURL(url);
                } else {
                    XLSX.writeFile(wb, fileName);
                }
            }
        } catch (err) {
            this.error('❌ Export QRIS gagal:', err);
            this.#showError('Gagal mengekspor data QRIS');
        }
    }

    /**
     * Build filters params from tab and global filters
     * @private
     */
    #buildFiltersParams(forExport = false) {
        const params = new URLSearchParams();
        // Tab filters
        const statusRaw = document.getElementById('qrisStatusFilter')?.value || '';
        if (statusRaw) params.set('status', statusRaw.toLowerCase());
        const search = document.getElementById('qrisSearch')?.value || '';
        if (search) params.set('search', search);
        const dateFrom = document.getElementById('qrisDateFrom')?.value || '';
        const dateTo = document.getElementById('qrisDateTo')?.value || '';
        if (dateFrom) params.set('date_from', dateFrom);
        if (dateTo) params.set('date_to', dateTo);
        const minAmount = document.getElementById('qrisMinAmount')?.value || '';
        const maxAmount = document.getElementById('qrisMaxAmount')?.value || '';
        if (minAmount) params.set('min_amount', minAmount);
        if (maxAmount) params.set('max_amount', maxAmount);

        // Global filters from LaporanManager if any
        try {
            const global = this.#parentManager?.getGlobalFilters?.() || {};
            for (const k of Object.keys(global)) {
                const v = global[k];
                if (v === undefined || v === null || v === '') continue;
                // Map global names to API param names
                if (k === 'start_date') params.set('date_from', v);
                else if (k === 'end_date') params.set('date_to', v);
                else params.set(k, v);
            }
        } catch(_) { /* ignore */ }

        // For export, request all and explicit include_all
        if (forExport) {
            params.set('limit', '100000');
            params.set('export', '1');
        }
        return params;
    }

    /**
     * Update statistics display
     */
    updateStatistics(stats) {
        this.#updateStatistics(stats);
    }

    /**
     * Render QRIS table
     * @private
     */
    #renderTable() {
        if (!this.#tableBody) return;

    if (this.#currentData.length === 0) {
    this.#tableBody.innerHTML = `
        <tr>
        <td colspan="7" class="px-6 py-8 text-center text-gray-500">
                        <div class="flex flex-col items-center space-y-2">
                            <i class="fas fa-qrcode text-3xl text-gray-300"></i>
                            <p>Tidak ada data transaksi QRIS ditemukan</p>
                        </div>
                    </td>
                </tr>
            `;
            return;
        }

        // Slice current page
        const start = (this.#currentPage - 1) * this.#itemsPerPage;
        const end = Math.min(start + this.#itemsPerPage, this.#totalItems);
        const pageData = this.#currentData.slice(start, end);

        const esc = (s) => String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;').replace(/'/g,'&#039;');
    const rows = pageData.map(transaction => {
            return `
            <tr class="hover:bg-gray-50 transition-colors duration-200">
                <td class="px-6 py-4 whitespace-nowrap">
                    <div class="text-sm font-mono text-gray-900">${transaction.reference || transaction.id || '-'}</div>
                </td>
                <td class="px-6 py-4 whitespace-nowrap">
                    <div class="text-sm text-gray-900">${this.#formatDateTime(transaction.waktu || transaction.created_at)}</div>
                </td>
                <td class="px-6 py-4 whitespace-nowrap">
            <div class="text-sm text-gray-900">${transaction.customer || transaction.customer_name || 'Hamba Allah'}</div>
                </td>
                <td class="px-6 py-4 whitespace-nowrap">
                    <div class="text-sm text-gray-900">${transaction.program || '-'}</div>
                </td>
                <td class="px-6 py-4 whitespace-nowrap">
                    <div class="text-sm font-semibold text-gray-900">
                        ${this.#formatCurrency(transaction.jumlah || transaction.amount || 0)}
                    </div>
                </td>
                <td class="px-6 py-4 whitespace-nowrap">
                    ${this.#renderStatusBadge(transaction.status)}
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                    <button class="text-blue-600 hover:text-blue-900 transition-colors view-qris-detail" data-id="${transaction.reference || transaction.id}">
                        <i class="fas fa-eye"></i>
                    </button>
                </td>
            </tr>
        `}).join('');

        this.#tableBody.innerHTML = rows;

        // Delegate click for detail buttons
        if (this.#tableBody && !this.#tableBody._qrisDetailBound) {
            this.#tableBody.addEventListener('click', async (e) => {
                const btn = e.target.closest('.view-qris-detail');
                if (!btn) return;
                const id = btn.getAttribute('data-id');
                await this.#showDetailModal(id);
            });
            this.#tableBody._qrisDetailBound = true;
        }
    }

    async #showDetailModal(id) {
        try {
            const base = (window.BASE_URL || '/').replace(/\/+$/, '');
            const url = `${base}/api/qris/detail.php?id=${encodeURIComponent(id)}`;
            const resp = await fetch(url, { credentials: 'same-origin' });
            const json = await resp.json();
            if (!json?.success) throw new Error(json?.message || 'Gagal memuat detail');
            const tx = json.data || {};

            // Helpers
            const esc = (s) => String(s ?? '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;').replace(/'/g,'&#039;');
            const tryPretty = (v) => {
                if (!v) return '';
                try { const o = typeof v === 'string' ? JSON.parse(v) : v; return esc(JSON.stringify(o, null, 2)); } catch { return esc(String(v)); }
            };

            const html = `
                <div class="space-y-4 text-left">
                    <div>
                        <div class="text-xs text-gray-500">ID Transaksi</div>
                        <div class="font-mono text-sm">${esc(tx.reference || tx.id || '-')}</div>
                    </div>
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <div class="text-xs text-gray-500">Waktu</div>
                            <div class="text-sm">${esc(this.#formatDateTime(tx.created_at))}</div>
                        </div>
                        <div>
                            <div class="text-xs text-gray-500">Status</div>
                            <div>${this.#renderStatusBadge(tx.status)}</div>
                        </div>
                    </div>
            <div class="grid grid-cols-2 gap-4">
                        <div>
                            <div class="text-xs text-gray-500">Donatur</div>
                <div class="text-sm">${esc(tx.customer_name || 'Anonim')}</div>
                        </div>
                        <div>
                            <div class="text-xs text-gray-500">Program</div>
                            <div class="text-sm">${esc(tx.program || '-')}</div>
                        </div>
                    </div>
                    <div>
                        <div class="text-xs text-gray-500">Jumlah</div>
                        <div class="text-sm font-semibold">${this.#formatCurrency(tx.amount)}</div>
                    </div>
                    <div>
                        <h4 class="font-semibold text-gray-900 mb-2">Payload Mentah</h4>
                        <div class="mb-3">
                            <div class="text-xs text-gray-500 mb-1">raw_response</div>
                            <pre class="bg-gray-900 text-green-200 text-xs p-3 rounded max-h-64 overflow-auto">${tryPretty(tx.raw_response) || '<span class="text-gray-500">-</span>'}</pre>
                        </div>
                        <div>
                            <div class="text-xs text-gray-500 mb-1">notification_payload</div>
                            <pre class="bg-gray-900 text-blue-200 text-xs p-3 rounded max-h-64 overflow-auto">${tryPretty(tx.notification_payload) || '<span class="text-gray-500">-</span>'}</pre>
                        </div>
                    </div>
                </div>
            `;

            if (window.Swal) {
                await Swal.fire({
                    title: 'Detail Transaksi QRIS',
                    html,
                    width: '60rem',
                    confirmButtonText: 'Tutup',
                    focusConfirm: false
                });
            } else {
                // Fallback
                alert(`Detail Transaksi: ${tx.reference || tx.id}`);
            }
        } catch (e) {
            console.error('Detail modal error', e);
            this.#showError('Gagal memuat detail transaksi');
        }
    }

    /**
     * Render pagination controls
     * @private
     */
    #renderPagination(paginationData = null) {
        // Use provided pagination data or calculate from internal state
        let totalPages = Math.max(1, Math.ceil(this.#totalItems / this.#itemsPerPage));
        let currentPage = this.#currentPage;

        // Update pagination buttons
        const prevBtn = document.getElementById('prevPageQRIS');
        const nextBtn = document.getElementById('nextPageQRIS');

        if (prevBtn) {
            prevBtn.disabled = currentPage <= 1;
        }

        if (nextBtn) {
            nextBtn.disabled = currentPage >= totalPages;
        }

        // Update page numbers in pagination container
        if (this.#pagination) {
            const pageButtons = [];
            const maxVisiblePages = 5;

            let startPage = Math.max(1, currentPage - Math.floor(maxVisiblePages / 2));
            let endPage = Math.min(totalPages, startPage + maxVisiblePages - 1);

            if (endPage - startPage + 1 < maxVisiblePages) {
                startPage = Math.max(1, endPage - maxVisiblePages + 1);
            }

            for (let i = startPage; i <= endPage; i++) {
                const isActive = i === currentPage;
                pageButtons.push(`
                    <button
                        class="px-3 py-1 text-sm border rounded transition-colors duration-200 ${
                            isActive
                                ? 'bg-blue-600 text-white border-blue-600'
                                : 'bg-white text-gray-700 border-gray-300 hover:bg-gray-50'
                        }"
                        onclick="window.laporanManager?.tabManagers?.qris?.goToPage?.(${i})"
                        ${isActive ? 'disabled' : ''}
                    >
                        ${i}
                    </button>
                `);
            }

            this.#pagination.innerHTML = pageButtons.join('');
        }

        // Update total items text
        const totalItemsText = document.getElementById('totalItemsTextQRIS');
        if (totalItemsText) {
            totalItemsText.textContent = this.#totalItems;
        }
    }

    /**
     * Update statistics cards
     * @private
     */
    #updateStatistics(stats) {
        const elements = {
            qrisSuccessCount: document.getElementById('qrisSuccessCount'),
            qrisTotalAmount: document.getElementById('qrisTotalAmount'),
            qrisPendingCount: document.getElementById('qrisPendingCount'),
            qrisFailedCount: document.getElementById('qrisFailedCount'),
            totalQRISRecords: document.getElementById('totalQRISRecords')
        };

        if (elements.qrisSuccessCount && stats.success_count !== undefined) {
            elements.qrisSuccessCount.textContent = stats.success_count.toLocaleString('id-ID');
        }

        if (elements.qrisTotalAmount && stats.total_amount) {
            elements.qrisTotalAmount.textContent = this.#formatCurrency(stats.total_amount);
        }

        if (elements.qrisPendingCount && stats.pending_count !== undefined) {
            elements.qrisPendingCount.textContent = stats.pending_count.toLocaleString('id-ID');
        }

        if (elements.qrisFailedCount && stats.failed_count !== undefined) {
            elements.qrisFailedCount.textContent = stats.failed_count.toLocaleString('id-ID');
        }

        if (elements.totalQRISRecords && stats.total_records !== undefined) {
            elements.totalQRISRecords.textContent = stats.total_records.toLocaleString('id-ID');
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
     * Handle new transaction from SSE
     * @private
     */
    #handleNewTransaction(transaction) {
        // Add to beginning of current data
        this.#currentData.unshift(transaction);
        this.#totalItems++;

        // Keep only current page items
        if (this.#currentData.length > this.#itemsPerPage) {
            this.#currentData.pop();
        }

        this.#renderTable();
        this.#renderPagination();

        // Show notification
        this.#parentManager?.showToast(`Transaksi QRIS baru: ${this.#formatCurrency(transaction.amount)}`, 'info');
    }

    /**
     * Handle transaction update from SSE
     * @private
     */
    #handleTransactionUpdate(transaction) {
        const index = this.#currentData.findIndex(t => t.transaction_id === transaction.transaction_id);
        if (index !== -1) {
            this.#currentData[index] = transaction;
            this.#renderTable();
        }
    }

    /**
     * Render status badge
     * @private
     */
    #renderStatusBadge(status) {
        const s = (status || '').toString().toLowerCase();
        const key = s === 'berhasil' ? 'success' : (s === 'gagal' ? 'failed' : s);
        const statusConfig = {
            'success': { class: 'status-berhasil', text: 'Berhasil' },
            'pending': { class: 'status-pending', text: 'Pending' },
            'failed': { class: 'status-gagal', text: 'Gagal' }
        };

        const config = statusConfig[key] || { class: 'status-pending', text: status || 'Unknown' };
        return `<span class="status-badge ${config.class}">${config.text}</span>`;
    }

    /**
     * Format currency
     * @private
     */
    #formatCurrency(amount) {
        return new Intl.NumberFormat('id-ID', {
            style: 'currency',
            currency: 'IDR',
            minimumFractionDigits: 0
        }).format(amount || 0);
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
        console.log('[QRISTabManager]', ...args);
    }

    /**
     * Error logging helper
     * @private
     */
    error(...args) {
        console.error('[QRISTabManager]', ...args);
    }

}

export default QRISTabManager;
