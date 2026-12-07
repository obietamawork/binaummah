/**
 * DashboardSSE - Handles real-time dashboard updates
 * Manages statistics, activity feed, and chart data streaming
 * Connected to /api/sse/dashboard.php endpoint
 */

import { SSEManager } from '../core/SSEManager.js';
import { formatIndoDateTime, formatJakartaTime } from '../utils/time.js';

export class DashboardSSE {
    #sse = null;
    #isActive = false;
    #statsContainer = null;
    #activityContainer = null;
    #chartManager = null;
    #reconnectAttempts = 0;
    #maxReconnectAttempts = 5;
    // throttle for list refresh
    _lastListFetchAt = 0;
    _listFetchCooldownMs = 30000; // 30s

    constructor() {
        this.moduleName = 'DashboardSSE';
        const base = (typeof window !== 'undefined' && window.BASE_URL) ? window.BASE_URL : '/';
        this.config = {
            endpoint: 'dashboard.php',
            autoReconnect: true,
            reconnectDelay: 3000,
            maxReconnectAttempts: 5,
            // Development mode: use mock data instead of SSE
            developmentMode: false // force off to avoid polling flicker
        };

        this.log('🔧 DashboardSSE initialized');
    }

    /**
     * Initialize dashboard SSE connection
     */
    async initialize() {
        if (this.#isActive) {
            this.warn('DashboardSSE already initialized');
            return;
        }

        try {
            this.log('🚀 Initializing DashboardSSE...');

            // Get DOM containers
            this.#setupDOMReferences();

            // Dev mode disabled to prevent polling flicker

            // Connect SSE using SSEManager handlers API
            this.#sse = new SSEManager('Dashboard');
            await this.#sse.connect(this.config.endpoint, {
                onOpen: () => {
                    this.log('🟢 Dashboard SSE connection opened');
                    this.#reconnectAttempts = 0;
                },
                onError: (error) => this.#handleSSEError(error),
                onMessage: (data) => {
                    // fallback generic router if server sends untyped payloads
                    this.log('📨 Dashboard generic message:', data);
                },
                // Custom event names (event: ...)
                onConnected: () => {
                    this.log('🌐 Dashboard SSE connected');
                    this.#reconnectAttempts = 0;
                },
                // Router by message type via SSEManager.#routeMessage
                onStatsUpdate: (payload) => this.#handleStatsUpdate(payload),
                onStats_update: (payload) => this.#handleStatsUpdate(payload),
                onActivityUpdate: (payload) => this.#handleActivityUpdate(payload),
                onActivity_update: (payload) => this.#handleActivityUpdate(payload),
                onChartUpdate: (payload) => this.#handleChartUpdate(payload),
                onChart_update: (payload) => this.#handleChartUpdate(payload),
                onHeartbeat: () => this.#handleHeartbeat()
            });
            this.#isActive = true;

            this.log('✅ DashboardSSE initialized successfully');

            // Populate initial lists from DB once (production too)
            await this.#fetchAndRenderListsOnce();

        } catch (error) {
            console.error('❌ Failed to initialize DashboardSSE:', error);
            throw error;
        }
    }

    /**
     * Setup DOM references for updates
     */
    #setupDOMReferences() {
        // Stats cards containers
        this.#statsContainer = {
            totalDonasi: document.querySelector('[data-stat="total-donasi"]'),
            totalDonatur: document.querySelector('[data-stat="total-donatur"]'),
            programAktif: document.querySelector('[data-stat="program-aktif"]'),
            totalTransaksi: document.querySelector('[data-stat="total-transaksi"]')
        };

        // Activity containers - use existing ones from dashboard
        this.#activityContainer = {
            recentDonations: document.querySelector('#recentDonations'),
            recentPrograms: document.querySelector('#recentPrograms'),
            lastUpdate: document.querySelector('#lastUpdate')
        };

        this.log('📍 DOM references setup');
    }

    /**
     * Initialize SSE connection for production
     */
    // Removed obsolete #initializeSSEConnection. Connection is established in initialize() using handlers.

    /**
     * Start mock data updates for development
     */
    #startMockUpdates() {
        // Development mode: use REAL data from API, but render with mock UI cards (no random overrides)

        const base = (typeof window !== 'undefined' && window.BASE_URL) ? window.BASE_URL : '/';
        const fetchAndUpdateStats = async () => {
            try {
                const res = await fetch(`${base}api/dashboard/stats.php`, { cache: 'no-store' });
                const json = await res.json();
                if (json && json.success && json.data) {
                    this.#handleStatsUpdate(json.data);
                }
            } catch (err) {
                this.warn('Failed to fetch stats (dev mode):', err);
            }
        };

        const fetchAndUpdateLists = () => this.#fetchAndRenderListsOnce();

        // Initial fetch
        fetchAndUpdateStats();
        fetchAndUpdateLists();

        // Polling intervals in dev mode
        this._devStatsInterval = setInterval(fetchAndUpdateStats, 10000);
        this._devListsInterval = setInterval(fetchAndUpdateLists, 15000);
    }

    /**
     * Fetch lists once from API and render to containers (production-safe)
     */
    async #fetchAndRenderListsOnce() {
        try {
            const base = (typeof window !== 'undefined' && window.BASE_URL) ? window.BASE_URL : '/';
            const res = await fetch(`${base}api/dashboard/list.php`, { cache: 'no-store' });
            const json = await res.json();
            if (json && json.success && json.data) {
                const { recent_donations = [], recent_programs = [], last_update = null } = json.data;

                // Replace donations list with DB data
                const donationsContainer = this.#activityContainer.recentDonations;
                if (donationsContainer) {
                    donationsContainer.innerHTML = '';
                    recent_donations.slice(0, 5).forEach(d => {
                        // Pilih waktu berdasarkan status: berhasil -> verified_at, menunggu -> created_at, gagal -> rejected_at
                        const selectedTime = (d.status === 'berhasil')
                            ? (d.verified_at || d.created_at)
                            : (d.status === 'gagal')
                                ? (d.rejected_at || d.created_at)
                                : (d.created_at || d.verified_at);
                        const t = this.#normalizeToEpochSeconds(selectedTime);
                        const payload = {
                            type: 'donasi',
                            message: `Donasi ${d.status === 'berhasil' ? 'berhasil' : (d.status === 'gagal' ? 'ditolak' : 'menunggu')} dari ${d.nama}${d.program ? ' ke ' + d.program : ''}${d.metode ? ' (' + d.metode + ')' : ''}`,
                            amount: d.amount,
                            time: t,
                            icon: '💰'
                        };
                        this.#updateRecentDonations(payload);
                    });
                }

                // Replace programs list with DB data
                const programsContainer = this.#activityContainer.recentPrograms;
                if (programsContainer) {
                    programsContainer.innerHTML = '';
                    recent_programs.slice(0, 3).forEach(p => {
                        const t = this.#normalizeToEpochSeconds(p.created_at || p.dibuat_pada || p.time);
                        const payload = {
                            type: 'program',
                            message: `Program "${p.judul}" (${p.kategori})`,
                            progress: p.progress || 0,
                            // penting: sertakan nilai terkumpul dari API agar tidak selalu 0
                            terkumpul: typeof p.terkumpul === 'number' ? p.terkumpul : 0,
                            time: t,
                            icon: '📋'
                        };
                        this.#updateRecentPrograms(payload);
                    });
                }

                // Update timestamp UI using backend-provided last_update when available
                this.#updateLastUpdateTime(last_update);
            }
        } catch (err) {
            this.warn('Failed to fetch lists (once):', err);
        }
    }

    /**
     * Populate initial data for containers
     */
    #populateInitialData() {
        // In dev mode, initial data is fetched from DB (handled in #startMockUpdates)
        // This method is kept for compatibility but does nothing now.
        return;
    }

    /**
     * Generate mock statistics
     */
    #generateMockStats() {
        return {
            total_donasi: 45280000 + Math.floor(Math.random() * 100000),
            total_donatur: 1247 + Math.floor(Math.random() * 5),
            program_aktif: 12 + Math.floor(Math.random() * 3),
            total_transaksi: 3456 + Math.floor(Math.random() * 10),
            growth: {
                donasi: '+' + (Math.random() * 20 + 5).toFixed(1) + '%',
                donatur: '+' + Math.floor(Math.random() * 8 + 2) + '%',
                program: Math.floor(Math.random() * 25 - 10) + '%',
                transaksi: '+' + Math.floor(Math.random() * 15 + 8) + '%'
            },
            timestamp: Date.now()
        };
    }

    /**
     * Generate mock activity
     */
    #generateMockActivity() {
        const activities = [
            {
                type: 'donasi',
                message: 'Donasi baru dari Ahmad Rizki',
                amount: Math.floor(Math.random() * 450000 + 50000),
                time: formatJakartaTime(Date.now() / 1000),
                icon: '💰'
            },
            {
                type: 'program',
                message: 'Program "Bantuan Pendidikan" mencapai 75%',
                progress: 75,
                time: formatJakartaTime(Date.now() / 1000),
                icon: '🎓'
            },
            {
                type: 'qris',
                message: 'Pembayaran QRIS berhasil',
                amount: Math.floor(Math.random() * 175000 + 25000),
                time: formatJakartaTime(Date.now() / 1000),
                icon: '📱'
            }
        ];

        return activities[Math.floor(Math.random() * activities.length)];
    }

    /**
     * Handle statistics update
     */
    #handleStatsUpdate(data) {
        try {
            // Update stats cards
            if (this.#statsContainer.totalDonasi) {
                this.#updateStatCard('total-donasi', this.#formatCurrency(data.total_donasi), data.growth?.donasi, data.progress?.donasi ?? null);
            }

            if (this.#statsContainer.totalDonatur) {
                this.#updateStatCard('total-donatur', this.#formatNumber(data.total_donatur), data.growth?.donatur, data.progress?.donatur ?? null);
            }

            if (this.#statsContainer.programAktif) {
                this.#updateStatCard('program-aktif', data.program_aktif, data.growth?.program ?? null, data.progress?.program_aktif ?? null);
            }

            if (this.#statsContainer.totalTransaksi) {
                this.#updateStatCard('total-transaksi', this.#formatNumber(data.total_transaksi), data.growth?.transaksi ?? null, data.progress?.transaksi ?? null);
            }

            this.log('📊 Stats updated:', data);

            // Dispatch custom event for other components
            this.#dispatchCustomEvent('dashboard-stats-updated', data);

        } catch (error) {
            this.error('Failed to handle stats update:', error);
        }
    }

    /**
     * Update individual stat card
     */
    #updateStatCard(statType, value, growth = null, progress = null) {
        const container = document.querySelector(`[data-stat="${statType}"]`);
        if (!container) return;

        // Update main value (support when container itself is the value element)
        let valueElement = container.querySelector('[data-value]');
        if (!valueElement && container.hasAttribute('data-value')) {
            valueElement = container;
        }
        if (valueElement) {
            valueElement.textContent = value;
        }

        // Growth UI disabled by request; do nothing

        // Update progress UI if available
        if (typeof progress === 'number') {
            const card = container.closest('.rounded-lg');
            if (card) {
                const progressLabel = card.querySelector('[data-progress-label]');
                const progressBar = card.querySelector('[data-progress-bar]');
                const pct = Math.max(0, Math.min(100, Math.round(progress)));
                if (progressLabel) progressLabel.textContent = pct + '%';
                if (progressBar) progressBar.style.width = pct + '%';
            }
        }
    }

    /**
     * Handle activity update
     */
    #handleActivityUpdate(data) {
        try {
            const hasFullDateTime = (val) => {
                if (typeof val === 'number') return true;
                if (typeof val !== 'string') return false;
                return /\d{4}-\d{2}-\d{2}[ T]\d{2}:\d{2}(:\d{2})?/.test(val);
            };

            const canInsertDirect = hasFullDateTime(data?.time || data?.created_at);

            if (canInsertDirect) {
                // Route activity by type with reliable timestamp
                if (data.type === 'donasi' || data.type === 'qris') {
                    this.#updateRecentDonations(data);
                    this.#updateLastUpdateTime(data.time);
                } else if (data.type === 'program') {
                    this.#updateRecentPrograms(data);
                    this.#updateLastUpdateTime(data.created_at || data.time);
                }
            } else {
                // Ketika SSE hanya memberikan HH:mm atau tanpa tanggal lengkap, lakukan refresh daftar
                // namun dibatasi (throttle) agar tidak memanggil API terlalu sering.
                this.#refreshListsThrottled();
            }

            this.log('📰 Activity updated:', data);

            // Dispatch custom event
            this.#dispatchCustomEvent('dashboard-activity-updated', data);

        } catch (error) {
            this.error('Failed to handle activity update:', error);
        }
    }

    /**
     * Throttled refresh for lists to avoid excessive API calls
     */
    #refreshListsThrottled() {
        const now = Date.now();
        if (now - (this._lastListFetchAt || 0) >= this._listFetchCooldownMs) {
            this._lastListFetchAt = now;
            this.#fetchAndRenderListsOnce();
        } else {
            this.log('⏳ Skip lists refresh (cooldown active)');
        }
    }

    /**
     * Update recent donations container
     */
    #updateRecentDonations(data) {
        const container = this.#activityContainer.recentDonations;
        if (!container) return;

        // Create donation item
        const donationItem = this.#createDonationItem(data);

        // Add to top of donations list
        container.insertAdjacentHTML('afterbegin', donationItem);

        // Keep only latest 5 donations
        const items = container.children;
        if (items.length > 5) {
            for (let i = items.length - 1; i >= 5; i--) {
                items[i].remove();
            }
        }
    }

    /**
     * Update recent programs container
     */
    #updateRecentPrograms(data) {
        const container = this.#activityContainer.recentPrograms;
        if (!container) return;

        // Create program item
        const programItem = this.#createProgramItem(data);

        // Add to top of programs list
        container.insertAdjacentHTML('afterbegin', programItem);

        // Keep only latest 3 programs
        const items = container.children;
        if (items.length > 3) {
            for (let i = items.length - 1; i >= 3; i--) {
                items[i].remove();
            }
        }
    }

    /**
     * Update last update timestamp
     */
    #updateLastUpdateTime(input = null) {
        const lastUpdateElement = this.#activityContainer.lastUpdate;
        if (!lastUpdateElement) return;
        const epoch = (input != null) ? this.#normalizeToEpochSeconds(input) : Math.floor(Date.now() / 1000);
        const timeString = formatIndoDateTime(epoch);
        lastUpdateElement.innerHTML = `
            <i class="fas fa-clock mr-1"></i>
            Update terakhir: ${timeString}
        `;
    }

    /**
     * Create donation item HTML
     */
    #createDonationItem(donation) {
        const amountFormatted = this.#formatCurrency(donation.amount);
        const epoch = this.#normalizeToEpochSeconds(donation.time);
        const timeString = formatIndoDateTime(epoch);

        return `
            <div class="flex items-start space-x-3 p-3 bg-green-50 rounded-lg border border-green-100">
                <div class="flex-shrink-0 w-10 h-10 bg-green-100 rounded-full flex items-center justify-center">
                    <i class="fas fa-hand-holding-heart text-green-600"></i>
                </div>
                <div class="flex-1 min-w-0">
                    <p class="text-sm font-medium text-gray-900">${donation.message}</p>
                    <div class="flex items-center justify-between mt-1">
                        <p class="text-xs text-gray-500">${timeString}</p>
                        <span class="text-sm font-medium text-green-600">${amountFormatted}</span>
                    </div>
                </div>
            </div>
        `;
    }

    /**
     * Create program item HTML
     */
    #createProgramItem(program) {
        const terkumpul = typeof program.terkumpul === 'number' ? program.terkumpul : 0;
        const terkumpulFormatted = this.#formatCurrency(terkumpul);
        const epoch = this.#normalizeToEpochSeconds(program.time || program.created_at);
        const timeString = formatIndoDateTime(epoch);

        return `
            <div class="flex items-start space-x-3 p-3 bg-blue-50 rounded-lg border border-blue-100">
                <div class="flex-shrink-0 w-10 h-10 bg-blue-100 rounded-full flex items-center justify-center">
                    <i class="fas fa-clipboard-list text-blue-600"></i>
                </div>
                <div class="flex-1 min-w-0">
                    <p class="text-sm font-medium text-gray-900">${program.message}</p>
                    <p class="text-sm text-blue-700 mt-2"><span class="font-medium">Terkumpul:</span> ${terkumpulFormatted}</p>
                    <p class="text-xs text-gray-500 mt-1">${timeString}</p>
                </div>
            </div>
        `;
    }

    /**
     * Normalize various time inputs to epoch seconds (Asia/Jakarta context)
     */
    #normalizeToEpochSeconds(input) {
        // If already a number (epoch seconds or ms)
        if (typeof input === 'number') {
            return input > 1e12 ? Math.floor(input / 1000) : Math.floor(input);
        }
        // Handle time-only strings like 'HH:mm' or 'HH:mm:ss' from SSE
        if (typeof input === 'string') {
            const timeOnly = /^(\d{1,2}):(\d{2})(?::(\d{2}))?$/;
            const m = input.match(timeOnly);
            if (m) {
                // Combine with today's date in local time
                const now = new Date();
                const year = now.getFullYear();
                const month = String(now.getMonth() + 1).padStart(2, '0');
                const day = String(now.getDate()).padStart(2, '0');
                const hh = String(parseInt(m[1], 10)).padStart(2, '0');
                const mm = String(parseInt(m[2], 10)).padStart(2, '0');
                const ss = String(m[3] ? parseInt(m[3], 10) : 0).padStart(2, '0');
                const iso = `${year}-${month}-${day}T${hh}:${mm}:${ss}`;
                const d2 = new Date(iso);
                if (!isNaN(d2.getTime())) return Math.floor(d2.getTime() / 1000);
                return Math.floor(Date.now() / 1000);
            }
            // Fallback parse for full datetime strings
            const d = new Date(input.replace(' ', 'T'));
            if (!isNaN(d.getTime())) return Math.floor(d.getTime() / 1000);
        }
        // Default to now
        return Math.floor(Date.now() / 1000);
    }

    

    /**
     * Handle chart update
     */
    #handleChartUpdate(data) {
        try {
            this.log('📈 Chart data updated:', data);

            // Dispatch event for DashboardManager to handle chart updates
            this.#dispatchCustomEvent('dashboard-charts-updated', data);

        } catch (error) {
            this.error('Failed to handle chart update:', error);
        }
    }

    /**
     * Handle heartbeat
     */
    #handleHeartbeat(data) {
        // Update connection status indicator if exists
        const statusIndicator = document.querySelector('[data-connection-status]');
        if (statusIndicator) {
            statusIndicator.classList.remove('bg-red-500');
            statusIndicator.classList.add('bg-green-500');
            statusIndicator.title = 'Koneksi aktif';
        }
    }

    /**
     * Handle SSE error
     */
    #handleSSEError(error) {
        this.error('SSE Error:', error);

        // Show connection status
        const statusIndicator = document.querySelector('[data-connection-status]');
        if (statusIndicator) {
            statusIndicator.classList.remove('bg-green-500');
            statusIndicator.classList.add('bg-red-500');
            statusIndicator.title = 'Koneksi bermasalah';
        }

        // Attempt reconnection
        if (this.config.autoReconnect && this.#reconnectAttempts < this.#maxReconnectAttempts) {
            this.#reconnectAttempts++;
            this.log(`🔄 Attempting reconnection ${this.#reconnectAttempts}/${this.#maxReconnectAttempts}...`);

            setTimeout(() => {
                // Reconnection is handled by SSEManager's internal retry logic
                // Avoid calling non-existent reconnect() to prevent errors
            }, this.config.reconnectDelay);
        }
    }

    /**
     * Handle SSE disconnect
     */
    #handleSSEDisconnect() {
        const statusIndicator = document.querySelector('[data-connection-status]');
        if (statusIndicator) {
            statusIndicator.classList.remove('bg-green-500');
            statusIndicator.classList.add('bg-yellow-500');
            statusIndicator.title = 'Koneksi terputus';
        }
    }

    /**
     * Format currency
     */
    #formatCurrency(amount) {
        return new Intl.NumberFormat('id-ID', {
            style: 'currency',
            currency: 'IDR',
            minimumFractionDigits: 0,
            maximumFractionDigits: 0
        }).format(amount);
    }

    /**
     * Format number
     */
    #formatNumber(number) {
        return new Intl.NumberFormat('id-ID').format(number);
    }

    /**
     * Dispatch custom event
     */
    #dispatchCustomEvent(eventName, data) {
        const event = new CustomEvent(eventName, {
            detail: data,
            bubbles: true
        });
        document.dispatchEvent(event);
    }

    /**
     * Set chart manager reference
     */
    setChartManager(chartManager) {
        this.#chartManager = chartManager;
        this.log('📈 Chart manager reference set');
    }

    /**
     * Destroy dashboard SSE
     */
    async destroy() {
        this.log('🧹 Destroying DashboardSSE...');

        if (this.#sse) {
            this.#sse.disconnect();
            this.#sse = null;
        }

        this.#isActive = false;
        this.#statsContainer = null;
        this.#activityContainer = null;
        this.#chartManager = null;

        this.log('✅ DashboardSSE destroyed');
    }

    /**
     * Logging methods
     */
    log(...args) {
        console.log(`[${this.moduleName}]`, ...args);
    }

    warn(...args) {
        console.warn(`[${this.moduleName}]`, ...args);
    }

    error(...args) {
        console.error(`[${this.moduleName}]`, ...args);
    }
}
