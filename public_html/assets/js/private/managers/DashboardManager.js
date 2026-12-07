import { BaseManager } from './BaseManager.js';
import { DashboardSSE } from './DashboardSSE.js';
import { formatJakartaTime } from '../utils/time.js';

/**
 * DashboardManager - Modern ES6+ dashboard management
 * Handles real-time stats, charts, and dashboard-specific functionality
 * Extends BaseManager for common functionality
 */
export class DashboardManager extends BaseManager {
    /**
     * Lightweight DOM helpers (do not modify BaseManager)
     */
    $ = (selector) => {
        if (!selector) return null;
        // Allow passing raw id like '_currentDate' or full CSS selector
        const sel = /^(#|\.|\[)/.test(selector) ? selector : `#${selector}`;
        return document.querySelector(sel);
    }

    $$ = (selector) => {
        if (!selector) return [];
        const sel = /^(#|\.|\[)/.test(selector) ? selector : `#${selector}`;
        return Array.from(document.querySelectorAll(sel));
    }
    /**
     * Escape HTML untuk mencegah XSS
     */
    escapeHtml(str) {
        if (typeof str !== 'string') return str;
        return str.replace(/[&<>"']/g, function (tag) {
            const charsToReplace = {
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#39;'
            };
            return charsToReplace[tag] || tag;
        });
    }
    _charts = new Map();
    _statsElements = new Map();
    _updateInterval = null;
    _clockInterval = null;
    _dashboardSSE = null;

    constructor() {
        super('dashboard');
        console.log('[DashboardManager] CONSTRUCTOR loaded! (patch test)');
        this.BASE = (typeof window !== 'undefined' && window.BASE_URL) ? window.BASE_URL : '/';
        this.config = {
            ...this.config,
            updateInterval: 30000, // 30 seconds
            clockUpdateInterval: 1000, // 1 second
            chartAnimationDelay: 100,
            statsAnimationDuration: 1000,
            // SSE configuration
            enableRealTimeUpdates: true,
            // Matikan polling fallback di produksi; aktifkan hanya saat debugging
            enablePollingFallback: false
        };
        // Dashboard-specific data cache
        this.cache = {
            stats: {
                totalDonasi: 0,
                totalDonatur: 0,
                programAktif: 0,
                pendingVerifikasi: 0
            },
            charts: new Map(),
            lastUpdate: null
        };
    }

    // Penting! Override init() agar lifecycle manager berjalan normal
    async init() {
        console.log('[DashboardManager] init() dipanggil');
        try {
            await this.onInitialize();
        } catch (e) {
            console.error('[DashboardManager] ERROR di init():', e);
        }
    }

    async onInitialize() {
        console.log('[DashboardManager] onInitialize() dipanggil');
        this.log('🚀 Initializing Dashboard Manager...');

        try {
            // Setup dashboard-specific elements
            this._mapStatsElements();

            // Initialize real-time clock
            this._initializeClock();

            // Initialize Dashboard SSE for real-time updates
            if (this.config.enableRealTimeUpdates) {
                await this._initializeDashboardSSE();
            }

            // Setup dashboard event listeners
            this._setupDashboardEvents();

            // Initialize charts
            await this._initializeCharts();

            // Load initial data
            await this._loadInitialData();

            // Initial fit for total donasi text
            this._fitTotalDonasiText();

            // Handle resize
            window.addEventListener('resize', this._fitTotalDonasiText.bind(this));

            // Setup SSE for real-time updates (tanpa memulai polling otomatis)
            await this._setupRealtimeUpdates();

            // Opsional: mulai polling hanya jika fallback diaktifkan eksplisit
            if (this.config.enablePollingFallback) {
                this._startPeriodicUpdates();
            }

            this.log('✅ Dashboard Manager initialized successfully');

        } catch (error) {
            this.error('❌ Failed to initialize Dashboard Manager:', error);
            throw error;
        }
    }

    /**
     * Map stats elements for easy access
     */
    _mapStatsElements() {
        // Mapping otomatis berdasarkan id stat card di HTML
        const statKeys = [
            // Hanya yang digunakan di dashboard.php saat ini
            'totalDonasi', 'totalDonatur', 'programAktif', 'pendingVerifikasi'
        ];
        statKeys.forEach((key) => {
            const element = document.getElementById(key);
            console.log(`[DashboardManager] Mapping stats: key=${key}, id=${key}, found=`, element);
            if (element) {
                this._statsElements.set(key, element);
            } else {
                this.warn(`Stats element not found: #${key}`);
            }
        });
        this.log(`📊 Mapped ${this._statsElements.size} stats elements`);
    }

    /**
     * Initialize real-time clock
     */
    _initializeClock() {
        const updateClock = () => {
            const now = new Date();

            // Update date
            const dateElement = this.$('currentDate');
            if (dateElement) {
                dateElement.textContent = this.formatDate(now, {
                    weekday: 'long',
                    year: 'numeric',
                    month: 'long',
                    day: 'numeric'
                });
            }

            // Update time
            const timeElement = this.$('currentTime');
            if (timeElement) {
                timeElement.textContent = formatJakartaTime(now.getTime() / 1000);
            }
        };

        // Initial update
        updateClock();

        // Set interval
        this._clockInterval = setInterval(updateClock, this.config.clockUpdateInterval);

        this.log('🕐 Real-time clock initialized');
    }

    /**
     * Initialize Dashboard SSE for real-time updates
     */
    async _initializeDashboardSSE() {
        try {
            this._dashboardSSE = new DashboardSSE();
            await this._dashboardSSE.initialize();

            // Set chart manager reference for chart updates
            this._dashboardSSE.setChartManager(this);

            // Listen to SSE events
            this._setupSSEEventListeners();

            this.log('🌐 Dashboard SSE initialized successfully');

        } catch (error) {
            this.warn('⚠️ Dashboard SSE initialization failed:', error);
            // Dashboard can continue without SSE
        }
    }

    /**
     * Setup SSE event listeners
     */
    _setupSSEEventListeners() {
        // Listen for chart updates from SSE
        document.addEventListener('dashboard-charts-updated', (event) => {
            this._handleSSEChartUpdate(event.detail);
        });

        // Listen for stats updates from SSE
        document.addEventListener('dashboard-stats-updated', (event) => {
            this._handleSSEStatsUpdate(event.detail);
            // Apply DOM updates for growth/progress to ensure real-time UI
            this._applyStatsRealtime(event.detail);
        });

        // Listen for activity updates from SSE
        document.addEventListener('dashboard-activity-updated', (event) => {
            this._handleSSEActivityUpdate(event.detail);
        });

        this.log('🎧 SSE event listeners setup');
    }

    /**
     * Handle SSE chart updates
     */
    _handleSSEChartUpdate(chartData) {
        try {
            // Use existing _updateCharts method
            this._updateCharts(chartData);

            this.log('📈 Charts updated from SSE');

        } catch (error) {
            this.error('Failed to handle SSE chart update:', error);
        }
    }

    /**
     * Handle SSE stats updates
     */
    _handleSSEStatsUpdate(statsData) {
        try {
            // Update cache
            this.cache.stats = {
                ...this.cache.stats,
                totalDonasi: statsData.total_donasi || this.cache.stats.totalDonasi,
                totalDonatur: statsData.total_donatur || this.cache.stats.totalDonatur,
                programAktif: statsData.program_aktif || this.cache.stats.programAktif,
                pendingVerifikasi: statsData.pending_verifikasi || this.cache.stats.pendingVerifikasi
            };

            this.cache.lastUpdate = new Date();

            this.log('📊 Stats cache updated from SSE');

        } catch (error) {
            this.error('Failed to handle SSE stats update:', error);
        }
    }

    /**
     * Ensure real-time growth and progress UI updates
     */
    _applyStatsRealtime(raw) {
        if (!raw || typeof document === 'undefined') return;
        const map = {
            'total-donasi': {
                value: raw.total_donasi,
                growth: raw.growth?.donasi,
                progress: raw.progress?.donasi
            },
            'total-donatur': {
                value: raw.total_donatur,
                growth: raw.growth?.donatur,
                // progress intentionally omitted per request
            },
            'program-aktif': {
                value: raw.program_aktif,
                // Use text from backend: total transaksi pada program aktif
                growth: raw.growth?.program,
                progress: raw.progress?.program_aktif
            },
            'pending-verifikasi': {
                value: raw.pending_verifikasi,
                // keep growth text, but no progress UI for pending verification
                growth: raw.growth?.transaksi,
            }
        };
        Object.entries(map).forEach(([statKey, data]) => {
            const container = document.querySelector(`[data-stat="${statKey}"]`);
            if (!container) return;
            // Value (support case where container itself is [data-value])
            if (data.value !== undefined) {
                let el = container.querySelector('[data-value]');
                if (!el && container.hasAttribute('data-value')) {
                    el = container;
                }
                if (el) {
                    if (statKey === 'total-donasi') {
                        el.textContent = this.formatCurrency(Number(data.value) || 0);
                    } else {
                        el.textContent = (Number(data.value) || 0).toLocaleString('id-ID');
                    }
                }
            }
            // Growth UI removed by request; no-op
            // Progress
            if (data.progress !== undefined && data.progress !== null) {
                const pct = Math.max(0, Math.min(100, Math.round(Number(data.progress) || 0)));
                const card = container.closest('.rounded-lg');
                if (card) {
                    const label = card.querySelector('[data-progress-label]');
                    const bar = card.querySelector('[data-progress-bar]');
                    if (label) label.textContent = pct + '%';
                    if (bar) this._setProgressWidthClass(bar, pct);
                }
            }
        });
    }

    /**
     * Update progress bar width via class utilities instead of inline style
     * Requires CSS utilities: .progress-w-0 .. .progress-w-100
     */
    _setProgressWidthClass(el, pct) {
        if (!el) return;
        const cl = el.classList;
        // Remove existing progress-w-* classes
        Array.from(cl).forEach((c) => {
            if (c.startsWith('progress-w-')) cl.remove(c);
        });
        const n = Math.max(0, Math.min(100, Number(pct) || 0));
        cl.add(`progress-w-${n}`);
    }

    /**
     * Handle SSE activity updates
     */
    _handleSSEActivityUpdate(activityData) {
        try {
            this.log('📰 Activity update received from SSE:', activityData);
            // Activity updates are handled directly by DashboardSSE
            // Additional processing can be added here if needed

        } catch (error) {
            this.error('Failed to handle SSE activity update:', error);
        }
    }

    /**
     * Setup dashboard-specific event listeners
     */
    _setupDashboardEvents() {
        // Refresh dashboard button
        const refreshBtn = document.getElementById('refreshDashboard');
        if (refreshBtn) {
            this.addEventListener(refreshBtn, 'click', () => this._refreshDashboard());
        }

        // Emergency contact button
        const emergencyBtn = document.getElementById('emergencyContact');
        if (emergencyBtn) {
            this.addEventListener(emergencyBtn, 'click', () => this._showEmergencyContact());
        }

        // Public page button
        const publicPageBtn = document.getElementById('publicPage');
        if (publicPageBtn) {
            this.addEventListener(publicPageBtn, 'click', () => this._openPublicPage());
        }

        // Quick action buttons (optional - only if elements exist)
        const quickActionElements = this.$$('[data-quick-action]');
        if (quickActionElements.length > 0) {
            quickActionElements.forEach((el) => {
                this.addEventListener(el, 'click', (e) => {
                    const action = e.currentTarget.dataset.quickAction;
                    this._handleQuickAction(action);
                });
            });
            this.log(`📎 ${quickActionElements.length} quick action buttons found`);
        }

        // Donation period change handler
        const periodSelect = document.getElementById('donasiPeriod');
        if (periodSelect) {
            this.addEventListener(periodSelect, 'change', async (e) => {
                const period = e.currentTarget.value || '1m';
                await this._reloadDonationChart(period);
            });
        }

        this.log('📎 Dashboard event listeners setup');
    }

    /**
     * Open public page in new tab
     */
    _openPublicPage() {
        try {
            const url = (this.BASE || '/');
            window.open(url, '_blank', 'noopener');
        } catch (e) {
            this.warn('Failed to open public page:', e);
            location.href = (this.BASE || '/');
        }
    }

    /**
     * Open emergency contact (WhatsApp) in new tab
     */
    _showEmergencyContact() {
        try {
            window.open('https://wa.me/6282135306592', '_blank', 'noopener');
        } catch (e) {
            this.warn('Failed to open WhatsApp link:', e);
            location.href = 'https://wa.me/6282135306592';
        }
    }

    /**
     * Initialize charts with modern configuration
     */
    async _initializeCharts() {
        try {
            // Check if Chart.js is available
            if (typeof Chart === 'undefined') {
                this.warn('Chart.js not loaded, skipping chart initialization');
                return;
            }

            // Initialize donation trend chart
            await this._initializeDonationChart();

            // Initialize program performance chart
            await this._initializeProgramChart();

            // Initialize monthly comparison chart
            await this._initializeComparisonChart();

            this.log('📈 All charts initialized successfully');

        } catch (error) {
            this.error('❌ Failed to initialize charts:', error);
        }
    }

    /**
     * Initialize donation trend chart
     */
    async _initializeDonationChart() {
        const canvas = this.$('donationChart');
        console.log('[DashboardManager] Donation chart canvas:', canvas);
        if (!canvas) return;

        // Complete chart cleanup
        try {
            // Method 1: Chart.js v3+ way
            const existingChart = Chart.getChart(canvas);
            if (existingChart) {
                existingChart.destroy();
                this.log('🗑️ Destroyed existing donation chart (v3)');
            }

            // Method 2: Clear canvas completely
            const ctx = canvas.getContext('2d');
            ctx.clearRect(0, 0, canvas.width, canvas.height);

            // Method 3: Reset canvas attributes
            canvas.removeAttribute('style');

        } catch (cleanupError) {
            this.warn('⚠️ Chart cleanup warning:', cleanupError);
        }

        // Small delay to ensure cleanup
        await new Promise(resolve => setTimeout(resolve, 50));

        const ctx = canvas.getContext('2d');

        const chart = new Chart(ctx, {
            type: 'line',
            data: {
                labels: [],
                datasets: [{
                    label: 'Donasi Harian',
                    data: [],
                    borderColor: '#10b981',
                    backgroundColor: 'rgba(16, 185, 129, 0.1)',
                    borderWidth: 3,
                    fill: true,
                    tension: 0.4,
                    pointBackgroundColor: '#10b981',
                    pointBorderColor: '#ffffff',
                    pointBorderWidth: 2,
                    pointRadius: 6,
                    pointHoverRadius: 8
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: {
                    intersect: false,
                    mode: 'index'
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: (value) => this._formatCurrencyShort(value)
                        }
                    }
                },
                plugins: {
                    legend: {
                        display: false
                    },
                    tooltip: {
                        backgroundColor: 'rgba(0, 0, 0, 0.8)',
                        titleColor: '#ffffff',
                        bodyColor: '#ffffff',
                        borderColor: '#10b981',
                        borderWidth: 1,
                        callbacks: {
                            label: (context) => {
                                return `Donasi: ${this.formatCurrency(context.parsed.y)}`;
                            }
                        }
                    }
                },
                animation: {
                    duration: this.config.statsAnimationDuration,
                    easing: 'easeInOutQuart'
                }
            }
        });

        this._charts.set('donation', chart);
        this.log('📈 Donation chart initialized');
    }

    /**
     * Initialize program performance chart
     */
    async _initializeProgramChart() {
        const canvas = this.$('programChart');
        console.log('[DashboardManager] Program chart canvas:', canvas);
        if (!canvas) return;

        // Complete chart cleanup
        try {
            // Method 1: Chart.js v3+ way
            const existingChart = Chart.getChart(canvas);
            if (existingChart) {
                existingChart.destroy();
                this.log('🗑️ Destroyed existing program chart (v3)');
            }

            // Method 2: Clear canvas completely
            const ctx = canvas.getContext('2d');
            ctx.clearRect(0, 0, canvas.width, canvas.height);

            // Method 3: Reset canvas attributes
            canvas.removeAttribute('style');

        } catch (cleanupError) {
            this.warn('⚠️ Chart cleanup warning:', cleanupError);
        }

        // Small delay to ensure cleanup
        await new Promise(resolve => setTimeout(resolve, 50));

        const ctx = canvas.getContext('2d');

        const chart = new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: [],
                datasets: [{
                    data: [],
                    backgroundColor: [
                        '#10b981',
                        '#3b82f6',
                        '#f59e0b',
                        '#ef4444',
                        '#8b5cf6'
                    ],
                    borderWidth: 0,
                    hoverBorderWidth: 4,
                    hoverBorderColor: '#ffffff'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '60%',
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            padding: 20,
                            usePointStyle: true,
                            font: {
                                size: 12
                            }
                        }
                    },
                    tooltip: {
                        callbacks: {
                            label: (context) => {
                                const label = context.label;
                                const value = context.parsed;
                                const total = context.dataset.data.reduce((a, b) => a + b, 0);
                                const percentage = ((value / total) * 100).toFixed(1);
                                return `${label}: ${percentage}%`;
                            }
                        }
                    }
                },
                animation: {
                    animateRotate: true,
                    duration: this.config.statsAnimationDuration
                }
            }
        });

        this._charts.set('program', chart);
        this.log('📈 Program chart initialized');
    }

    /**
     * Initialize monthly comparison chart
     */
    async _initializeComparisonChart() {
        const canvas = this.$('comparisonChart');
        console.log('[DashboardManager] Comparison chart canvas:', canvas);
        if (!canvas) return;

        const ctx = canvas.getContext('2d');

        const chart = new Chart(ctx, {
            type: 'bar',
            data: {
                labels: [],
                datasets: [{
                    label: 'Bulan Ini',
                    data: [],
                    backgroundColor: '#10b981',
                    borderColor: '#059669',
                    borderWidth: 1,
                    borderRadius: 4,
                    borderSkipped: false
                }, {
                    label: 'Bulan Lalu',
                    data: [],
                    backgroundColor: '#6b7280',
                    borderColor: '#4b5563',
                    borderWidth: 1,
                    borderRadius: 4,
                    borderSkipped: false
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: (value) => this._formatCurrencyShort(value)
                        }
                    }
                },
                plugins: {
                    legend: {
                        position: 'top',
                        align: 'end'
                    },
                    tooltip: {
                        callbacks: {
                            label: (context) => {
                                return `Donasi: ${this.formatCurrency(context.parsed.y)}`;
                            }
                        }
                    }
                },
                animation: {
                    duration: this.config.statsAnimationDuration,
                    easing: 'easeInOutQuart'
                }
            }
        });

        this._charts.set('comparison', chart);
        this.log('📈 Comparison chart initialized');
    }

    /**
     * Load initial dashboard data
     */
    async _loadInitialData() {
        try {
            // 1. Load stats
            try {
                const statsResponse = await this.makeRequest(this.BASE + 'api/dashboard/stats.php');
                console.log('[Dashboard] Stats API response:', statsResponse);
                if (statsResponse.success && statsResponse.data) {
                    const normalized = this._normalizeStats(statsResponse.data);
                    this._updateStats(normalized);
                    // Apply progress UI from raw API (contains growth/progress fields)
                    this._applyStatsRealtime(statsResponse.data);
                    this.cache.stats = { ...this.cache.stats, ...normalized };
                }
            } catch (e) { this.warn('Gagal load stats:', e); }

            // 2. Load charts
            try {
                const periodSelect = document.getElementById('donasiPeriod');
                const period = periodSelect?.value || '1m';
                const maxPts = this._getMaxPointsForDonationChart();
                const chartsRes = await this.makeRequest(`${this.BASE}api/dashboard/charts.php?period=${encodeURIComponent(period)}&granularity=auto&max_points=${maxPts}`);
                console.log('[Dashboard] Charts API response:', chartsRes);
                if (chartsRes.success && chartsRes.data) {
                    const db = chartsRes.data;
                    const chartData = { donation: { labels: [], data: [] }, program: { labels: [], data: [] }, comparison: { labels: [], thisMonth: [], lastMonth: [] } };
                    if (Array.isArray(db.donasi_bulanan)) {
                        chartData.donation.labels = db.donasi_bulanan.map(r => r.month);
                        chartData.donation.data = db.donasi_bulanan.map(r => r.amount);
                    }
                    if (Array.isArray(db.program_distribusi)) {
                        chartData.program.labels = db.program_distribusi.map(r => r.kategori);
                        chartData.program.data = db.program_distribusi.map(r => r.amount);
                    }
                    if (Array.isArray(db.donasi_bulanan) && db.donasi_bulanan.length >= 2) {
                        const lastTwo = db.donasi_bulanan.slice(-2);
                        chartData.comparison.labels = lastTwo.map(r => r.month);
                        chartData.comparison.lastMonth = [lastTwo[0].amount];
                        chartData.comparison.thisMonth = [lastTwo[1].amount];
                    }
                    this._updateCharts(chartData);
                    this.cache.charts.set('data', chartData);
                }
            } catch (e) { this.warn('Gagal load chart dashboard:', e); }
            // 3. Jangan render daftar awal di sini untuk menghindari duplikasi dengan mockup (DashboardSSE yang handle)

            this.cache.lastUpdate = new Date();
            this.log('📊 Initial dashboard data loaded (API)');
        } catch (error) {
            this.error('❌ Failed to load initial data:', error);
        }
    }


    /**
     * Render donasi terbaru ke dashboard
     */
    _renderDonasiTerbaru(donasiList) {
    const container = this.$('recentDonations');
        if (!container) return;
        if (!Array.isArray(donasiList) || donasiList.length === 0) {
            container.innerHTML = '<div class="text-gray-400 text-center py-6">Belum ada donasi terbaru.</div>';
            return;
        }
        container.innerHTML = donasiList.map(d => `
            <div class="flex items-center justify-between py-2 border-b border-gray-100">
                <div>
                    <div class="font-semibold text-gray-800">${this.escapeHtml(d.nama || d.nama_lengkap || 'Donatur')}</div>
                    <div class="text-xs text-gray-500">${this.formatDateTime(d.time || d.tanggal_dibuat)}</div>
                </div>
                <div class="font-bold text-green-600">${this.formatCurrency(d.amount || d.nominal_donasi || 0)}</div>
            </div>
        `).join('');
    }

    /**
     * Render program terbaru ke dashboard
     */
    _renderProgramTerbaru(programList) {
    const container = this.$('recentPrograms');
        if (!container) return;
        if (!Array.isArray(programList) || programList.length === 0) {
            container.innerHTML = '<div class="text-gray-400 text-center py-6">Belum ada program terbaru.</div>';
            return;
        }
        container.innerHTML = programList.map(p => `
            <div class="flex items-center justify-between py-2 border-b border-gray-100">
                <div>
                    <div class="font-semibold text-gray-800">${this.escapeHtml(p.judul || p.nama || '-')}</div>
                    <div class="text-xs text-gray-500">${this.formatDateTime(p.created_at || p.tanggal_dibuat)}</div>
                </div>
                <div class="font-bold text-blue-600">${this.formatCurrency(p.target || p.target_nominal || 0)}</div>
            </div>
        `).join('');
    }


    /**
     * Setup real-time updates via SSE
     */
    async _setupRealtimeUpdates() {
        try {
            // Legacy placeholder removed: BaseManager does not provide setupSSE.
            // Real-time is handled by DashboardSSE in _initializeDashboardSSE().
            // Polling fallback DINONAKTIFKAN secara default untuk menghindari request berulang.
            this.log('🔌 Realtime oleh DashboardSSE; polling fallback dimatikan (enablePollingFallback=false)');
        } catch (error) {
            this.warn('⚠️ SSE connection failed, falling back to polling:', error);
            // Fallback to polling if SSE fails
            if (this.config.enablePollingFallback) {
                this._startPeriodicUpdates();
            }
        }
    }

    /**
     * Handle stats updates from SSE
     */
    _handleStatsUpdate(data) {
        this.log('📊 Received stats update:', data);
        const normalized = this._normalizeStats(data);
        this._updateStats(normalized, true);
        this.cache.stats = { ...this.cache.stats, ...normalized };
        this.cache.lastUpdate = new Date();
    }

    /**
     * Handle chart updates from SSE
     */
    _handleChartUpdate(data) {
        this.log('📈 Received chart update:', data);
        this._updateCharts(data);
    }

    /**
     * Handle new donation notifications
     */
    _handleNewDonation(data) {
        this.log('💰 New donation received:', data);

        // Update relevant stats
        const currentTotal = this.cache.stats.totalDonasi;
        const newTotal = currentTotal + data.amount;

        this._animateStatUpdate('totalDonasi', newTotal);

        // Update donatur count if new donor
        if (data.isNewDonor) {
            const currentDonatur = this.cache.stats.totalDonatur;
            this._animateStatUpdate('totalDonatur', currentDonatur + 1);
        }
    }

    /**
     * Start periodic updates (polling) as a complement/fallback to SSE
     */
    _startPeriodicUpdates() {
        try {
            if (this._updateInterval) {
                clearInterval(this._updateInterval);
            }
            const interval = Math.max(5000, this.config.updateInterval || 30000);
            this._updateInterval = setInterval(() => {
                this._pollUpdates().catch(err => this.warn('Polling update failed:', err));
            }, interval);
            this.log(`⏲️ Periodic polling started (every ${interval} ms)`);
        } catch (e) {
            this.warn('Failed to start periodic updates:', e);
        }
    }

    /**
     * Stop periodic updates
     */
    _stopPeriodicUpdates() {
        if (this._updateInterval) {
            clearInterval(this._updateInterval);
            this._updateInterval = null;
            this.log('⏹️ Periodic polling stopped');
        }
    }

    /**
     * Perform one polling cycle for stats and charts
     */
    async _pollUpdates() {
        // Fetch stats
        try {
            const statsResponse = await this.makeRequest(`${this.BASE}api/dashboard/stats.php`);
            if (statsResponse && statsResponse.success && statsResponse.data) {
                const normalized = this._normalizeStats(statsResponse.data);
                this._updateStats(normalized);
                // Apply progress from polling
                this._applyStatsRealtime(statsResponse.data);
                this.cache.stats = { ...this.cache.stats, ...normalized };
            }
        } catch (e) {
            this.warn('Polling stats failed:', e);
        }

        // Fetch charts
        try {
            const periodSelect = document.getElementById('donasiPeriod');
            const period = periodSelect?.value || '1m';
            const chartsRes = await this.makeRequest(`${this.BASE}api/dashboard/charts.php?period=${encodeURIComponent(period)}`);
            if (chartsRes && chartsRes.success && chartsRes.data) {
                const db = chartsRes.data;
                const chartData = { donation: { labels: [], data: [] }, program: { labels: [], data: [] }, comparison: { labels: [], thisMonth: [], lastMonth: [] } };
                if (Array.isArray(db.donasi_bulanan)) {
                    chartData.donation.labels = db.donasi_bulanan.map(r => r.month);
                    chartData.donation.data = db.donasi_bulanan.map(r => r.amount);
                    if (db.donasi_bulanan.length >= 2) {
                        const lastTwo = db.donasi_bulanan.slice(-2);
                        chartData.comparison.labels = lastTwo.map(r => r.month);
                        chartData.comparison.lastMonth = [lastTwo[0].amount];
                        chartData.comparison.thisMonth = [lastTwo[1].amount];
                    }
                }
                if (Array.isArray(db.program_distribusi)) {
                    chartData.program.labels = db.program_distribusi.map(r => r.kategori);
                    chartData.program.data = db.program_distribusi.map(r => r.amount);
                }
                this._updateCharts(chartData);
                this.cache.charts.set('data', chartData);
            }
        } catch (e) {
            this.warn('Polling charts failed:', e);
        }
    }

    /**
     * Reload donation chart based on selected period
     */
    async _reloadDonationChart(period) {
        try {
            const maxPts = this._getMaxPointsForDonationChart();
            const endpoint = `${this.BASE}api/dashboard/charts.php?period=${encodeURIComponent(period || '1m')}&granularity=auto&max_points=${maxPts}`;
            const res = await this.makeRequest(endpoint);
            if (res && res.success && res.data && this._charts.has('donation')) {
                const db = res.data;
                const labels = Array.isArray(db.donasi_bulanan) ? db.donasi_bulanan.map(r => r.month) : [];
                const data = Array.isArray(db.donasi_bulanan) ? db.donasi_bulanan.map(r => r.amount) : [];
                const chart = this._charts.get('donation');
                chart.data.labels = labels;
                chart.data.datasets[0].data = data;
                chart.update('active');
            }
        } catch (err) {
            this.warn('Gagal memuat ulang chart donasi:', err);
        }
    }

    /**
     * Compute max points based on donation chart width (adaptive granularity)
     */
    _getMaxPointsForDonationChart() {
        try {
            let width = 0;
            if (this._charts && this._charts.has('donation')) {
                const chart = this._charts.get('donation');
                width = chart?.width || chart?.canvas?.clientWidth || 0;
            }
            if (!width) {
                const canvas = document.querySelector('canvas[data-chart="donation"], #donationChart');
                width = canvas?.clientWidth || canvas?.offsetWidth || 0;
            }
            // Approx 60px per point (label + spacing). Clamp 4..14.
            const est = width ? Math.floor(width / 60) : 12;
            return Math.max(4, Math.min(14, est));
        } catch (_) {
            return 12;
        }
    }

    /**
     * Update stats with optional animation
     */
    _updateStats(stats, animate = false) {
        console.log('[DashboardManager] _updateStats called:', stats, 'animate:', animate);
        // Mapping otomatis semua field yang ada di _statsElements (Map)
        this._statsElements.forEach((_, key) => {
            if (stats[key] !== undefined) {
                if (animate) {
                    this._animateStatUpdate(key, stats[key]);
                } else {
                    this._setStatValue(key, stats[key]);
                }
            }
        });
        // Log warning jika ada field API yang tidak dipakai
        Object.keys(stats).forEach((key) => {
            if (!this._statsElements.has(key)) {
                console.warn('[DashboardManager] API stats field not mapped to card:', key);
            }
        });

        // Refit total donasi text after updates
        this._fitTotalDonasiText();
    }

    /**
     * Animate stat value update
     */
    _animateStatUpdate(statKey, newValue) {
        const element = this._statsElements.get(statKey);
        if (!element) return;

        const currentValue = parseInt(element.textContent.replace(/[^\d]/g, '')) || 0;
        const increment = (newValue - currentValue) / 30; // 30 steps
        let step = 0;

        const animate = () => {
            step++;
            const value = Math.round(currentValue + (increment * step));

            if (statKey === 'totalDonasi') {
                element.textContent = this.formatCurrency(value);
            } else {
                element.textContent = value.toLocaleString('id-ID');
            }

            if (step < 30 && Math.abs(value - newValue) > 1) {
                requestAnimationFrame(animate);
            } else {
                // Final value set
                if (statKey === 'totalDonasi') {
                    element.textContent = this.formatCurrency(newValue);
                    this._fitTotalDonasiText();
                } else {
                    element.textContent = (Number(newValue) || 0).toLocaleString('id-ID');
                }
            }
        };
        requestAnimationFrame(animate);
    }

    /**
     * Reduce font size of Total Donasi when it overflows the card width
     */
    _fitTotalDonasiText() {
        try {
            const el = document.getElementById('totalDonasi');
            if (!el) return;
            // Reset to base size first
            el.style.fontSize = '';

            const container = el.closest('.rounded-lg') || el.parentElement;
            if (!container) return;

            const maxWidth = container.clientWidth - 32; // padding safety
            // Start from computed size and step down to a minimum
            const sizes = ['1.875rem', '1.5rem', '1.25rem']; // approx lg:text-3xl, 2xl, xl
            for (let i = 0; i < sizes.length; i++) {
                el.style.fontSize = sizes[i];
                // Force reflow
                // eslint-disable-next-line no-unused-expressions
                el.offsetWidth;
                if (el.scrollWidth <= maxWidth) break;
            }
        } catch (_) { /* no-op */ }
    }

    /**
     * Set stat value directly
     */
    _setStatValue(statKey, value) {
        const element = this._statsElements.get(statKey);
        if (!element) {
            console.warn('[DashboardManager] _setStatValue: element not found for', statKey);
            return;
        }
        const numeric = typeof value === 'number' ? value : parseInt(String(value).replace(/[^\d]/g, ''), 10) || 0;
        if (statKey === 'totalDonasi') {
            element.textContent = this.formatCurrency(numeric);
        } else {
            element.textContent = numeric.toLocaleString('id-ID');
        }
    }

    _updateCharts(chartData) {
        // Update donation chart
        if (chartData.donation && this._charts.has('donation')) {
            const chart = this._charts.get('donation');
            chart.data.labels = chartData.donation.labels;
            chart.data.datasets[0].data = chartData.donation.data;
            chart.update('smooth');
        }

        // Update program chart
        if (chartData.program && this._charts.has('program')) {
            const chart = this._charts.get('program');
            chart.data.labels = chartData.program.labels;
            chart.data.datasets[0].data = chartData.program.data;
            chart.update('smooth');
        }

        // Update comparison chart
        if (chartData.comparison && this._charts.has('comparison')) {
            const chart = this._charts.get('comparison');
            chart.data.labels = chartData.comparison.labels;
            chart.data.datasets[0].data = chartData.comparison.thisMonth;
            chart.data.datasets[1].data = chartData.comparison.lastMonth;
            chart.update('smooth');
        }
    }

    /**
     * Normalize API stats keys (snake_case) to DOM card ids (camelCase)
     */
    _normalizeStats(api) {
        if (!api) return {};
        // If wrapped as {success, data}, unwrap first (caller ensures data)
        const s = api;
        return {
            totalDonasi: s.total_donasi ?? s.totalDonasi ?? 0,
            totalDonatur: s.total_donatur ?? s.totalDonatur ?? 0,
            programAktif: s.program_aktif ?? s.programAktif ?? 0,
            pendingVerifikasi: s.pending_verifikasi ?? s.pendingVerifikasi ?? 0
        };
    }

    /**
     * Start periodic updates (fallback)
     */
    _startPeriodicUpdates() {
        this._updateInterval = setInterval(() => {
            this._refreshDashboard();
        }, this.config.updateInterval);

        this.log('🔄 Periodic updates started');
    }

    /**
     * Start polling (fallback for SSE)
     */
    _startPolling() {
        this.log('🔄 Starting polling fallback...');
        // Implement polling logic here
    }

    /**
     * Refresh dashboard data
     */
    async _refreshDashboard() {
        try {
            this.log('🔄 Refreshing dashboard...');

            // Show loading state
            this._showLoadingState();

            // Reload data
            await this._loadInitialData();

            // Hide loading state
            this._hideLoadingState();

            // Show success message
            this._showRefreshSuccess();

        } catch (error) {
            this.error('❌ Failed to refresh dashboard:', error);
            this._hideLoadingState();
        }
    }

    /**
     * Show emergency contact (WhatsApp)
     */
    _showEmergencyContact() {
        try {
            window.open('https://wa.me/6282135306592', '_blank', 'noopener');
        } catch (e) {
            this.warn('Failed to open WhatsApp link:', e);
            location.href = 'https://wa.me/6282135306592';
        }
    }

    /**
     * Open public page in new tab
     */
    _openPublicPage() {
        try {
            const url = (this.BASE || '/');
            window.open(url, '_blank', 'noopener');
        } catch (e) {
            this.warn('Failed to open public page:', e);
            location.href = (this.BASE || '/');
        }
    }

    /**
     * Handle quick actions
     */
    _handleQuickAction(action) {
        this.log(`⚡ Quick action: ${action}`);

        switch (action) {
            case 'add-donation':
                // Navigate to donation form
                window.location.href = this.BASE + 'admin/donasi';
                break;
            case 'add-program':
                // Navigate to program form
                window.location.href = this.BASE + 'admin/program-donasi';
                break;
            case 'view-reports':
                // Navigate to reports
                window.location.href = this.BASE + 'admin/laporan';
                break;
            default:
                this.warn(`Unknown quick action: ${action}`);
        }
    }

    /**
     * Show loading state
     */
    _showLoadingState() {
        const refreshBtn = this.$('refreshDashboard');
        if (refreshBtn) {
            refreshBtn.disabled = true;
            refreshBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Loading...';
        }
    }

    /**
     * Hide loading state
     */
    _hideLoadingState() {
        const refreshBtn = this.$('refreshDashboard');
        if (refreshBtn) {
            refreshBtn.disabled = false;
            refreshBtn.innerHTML = '<i class="fas fa-sync-alt mr-2"></i>Refresh';
        }
    }

    /**
     * Show refresh success
     */
    _showRefreshSuccess() {
        // Show subtle success indicator
        const refreshBtn = this.$('refreshDashboard');
        if (refreshBtn) {
            const originalClass = refreshBtn.className;
            refreshBtn.className = refreshBtn.className.replace('bg-gray-500', 'bg-green-500');

            setTimeout(() => {
                refreshBtn.className = originalClass;
            }, 1000);
        }
    }

    /**
     * Format currency for charts (shortened)
     */
    _formatCurrencyShort(amount) {
        if (amount >= 1000000000) {
            return 'Rp ' + (amount / 1000000000).toFixed(1) + 'M';
        } else if (amount >= 1000000) {
            return 'Rp ' + (amount / 1000000).toFixed(1) + 'jt';
        } else if (amount >= 1000) {
            return 'Rp ' + (amount / 1000).toFixed(0) + 'rb';
        } else {
            return 'Rp ' + amount;
        }
    }

    /**
     * Handle SSE errors
     */
    _handleSSEError(error) {
        this.error('SSE Error:', error);
        // Could implement retry logic or fallback here
    }

    /**
     * Cleanup on page hidden
     */
    onPageHidden() {
        // Pause charts animation
        this._charts.forEach(chart => {
            if (chart.options.animation) {
                chart.options.animation.duration = 0;
            }
        });
    }

    /**
     * Resume on page visible
     */
    onPageVisible() {
        // Resume charts animation
        this._charts.forEach(chart => {
            if (chart.options.animation) {
                chart.options.animation.duration = this.config.statsAnimationDuration;
            }
        });

        // Refresh data
        this._refreshDashboard();
    }

    /**
     * Cleanup on destroy
     */
    async onDestroy() {
        // Clear intervals
        if (this._clockInterval) {
            clearInterval(this._clockInterval);
            this._clockInterval = null;
        }

        if (this._updateInterval) {
            clearInterval(this._updateInterval);
            this._updateInterval = null;
        }

        // Destroy Dashboard SSE
        if (this._dashboardSSE) {
            await this._dashboardSSE.destroy();
            this._dashboardSSE = null;
        }

        // Destroy charts
        this._charts.forEach((chart, key) => {
            chart.destroy();
            this.log(`📈 Chart destroyed: ${key}`);
        });
        this._charts.clear();

        // Clear caches
        this._statsElements.clear();
        this.cache.charts.clear();

        this.log('🧹 Dashboard Manager cleanup completed');
    }
}
