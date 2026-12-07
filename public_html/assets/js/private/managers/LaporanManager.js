/**
 * LaporanManager - Comprehensive Report Management System
 * Manages financial reports, analytics, data visualization, and real-time updates
 *
 * @author BMT Bina Ummah Dev Team
 * @version 3.0.1
 * @since 2025
 */

import { BaseManager } from './BaseManager.js';
import { SSEManager } from '../core/SSEManager.js';
import { DonasiTabManager } from './partials/DonasiTabManager.js';
import { QRISTabManager } from './partials/QRISTabManager.js';
import { ProgramTabManager } from './partials/ProgramTabManager.js';

export default class LaporanManager extends BaseManager {
    constructor() {
        super('laporan');

        // Initialize private properties (compatibility approach)
        this._reportTabs = null;
        this._chartContainers = {};
        this._charts = {};
        this._currentTab = 'donasi';
        this._reportData = {
            donasi: {},
            qris: {},
            program: {}
        };
        this._filterForm = null;
        this._exportModal = null;
        this._tabManagers = {
            donasi: null,
            qris: null,
            program: null
        };
        this._sseConnections = new Map();
        this._lastUpdate = null;
        this._refreshInterval = null;
        this._sse = null; // SSEManager instance (optional)
        this._sseEnabled = false; // Feature flag: SSE untuk Laporan dimatikan by default

        // Determine dynamic base URL from window
        const base = (typeof window !== 'undefined' && window.BASE_URL) ? window.BASE_URL : '/';

        // API endpoints (dynamic, no hardcoded subdir)
        this._apiEndpoints = {
            donasi: base + 'api/laporan/donasi.php',
            qris: base + 'api/laporan/qris.php',
            program: base + 'api/laporan/program.php',
            export: {
                donasi: base + 'api/export/donasi.php',
                qris: base + 'api/export/qris.php',
                program: base + 'api/export/program.php'
            }
        };

        // SSE endpoints (relatif - dinormalisasi oleh SSEManager ke BASE_URL + 'api/sse/')
        this._sseEndpoints = {
            donasi: 'donasi-updates.php',
            qris: 'qris-updates.php',
            program: 'program-updates.php'
        };
    }

    /**
     * BaseManager lifecycle entry.
     * Ensure global reference and delegate to onInitialize().
     */
    async init() {
        try {
            // Align global helpers that reference window.laporanManager
            try { window.laporanManager = this; } catch (_) { /* ignore */ }
            this.log('🚀 init() -> calling onInitialize()');
            return await this.onInitialize();
        } catch (e) {
            this.error('❌ init() failed in LaporanManager', e);
            throw e;
        }
    }

    // Public getters for tab managers and filters (used by tab managers and view inline handlers)
    get tabManagers() {
        return this._tabManagers;
    }

    getGlobalFilters() {
        // If a header/global filter form exists, collect values here. Fallback to empty.
        const form = document.getElementById('reportFilterForm');
        if (!form) return {};

        const data = new FormData(form);
        const obj = {};
        for (const [k, v] of data.entries()) {
            obj[k] = v;
        }
        return obj;
    }

    /**
     * Initialize report management system (BaseManager pattern)
     */
    async onInitialize() {
        this.log('🚀 Initializing comprehensive report management system...');
        console.log('🔍 LaporanManager onInitialize called');

        try {
            // Initialize core components
            console.log('🔧 Setting up report tabs...');
            await this._setupReportTabs();

            console.log('🔧 Setting up filter form...');
            await this._setupFilterForm();

            console.log('🔧 Setting up tab managers...');
            await this._setupTabManagers();

            console.log('🔧 Setting up SSE connections...');
            await this._setupSSEConnections();

            console.log('🔧 Setting up real-time indicators...');
            await this._setupRealTimeIndicators();

            // Load initial data
            console.log('📊 Loading initial data...');
            await this._loadInitialData();

            // Setup refresh mechanism
            console.log('🔄 Setting up auto refresh...');
            this._setupAutoRefresh();

            // Setup global event listeners
            console.log('📎 Setting up global event listeners...');
            this._setupGlobalEventListeners();

            this.log('✅ Report system initialized successfully');
            console.log('✅ LaporanManager fully initialized');
        } catch (error) {
            this.error('❌ Failed to initialize report system:', error);
            console.error('❌ LaporanManager initialization failed:', error);
            throw error;
        }
    }

    /**
     * Create and initialize per-tab managers
     * @private
     */
    async _setupTabManagers() {
        try {
            // Instantiate managers
            if (!this._tabManagers.donasi) this._tabManagers.donasi = new DonasiTabManager(this);
            if (!this._tabManagers.qris) this._tabManagers.qris = new QRISTabManager(this);
            if (!this._tabManagers.program) this._tabManagers.program = new ProgramTabManager(this);

            // Initialize those whose containers exist
            const inits = [];
            const safeInit = (mgr, selector) => {
                try {
                    if (document.querySelector(selector) && typeof mgr.initialize === 'function') {
                        inits.push(mgr.initialize());
                    }
                } catch (e) { this.warn('Tab manager init skipped for', selector, e); }
            };

            safeInit(this._tabManagers.donasi, '#donasi-tab');
            safeInit(this._tabManagers.qris, '#qris-tab');
            safeInit(this._tabManagers.program, '#program-tab');

            await Promise.allSettled(inits);
        } catch (e) {
            this.error('Failed setting up tab managers', e);
        }
    }

    /**
     * Apply tab UI switching (buttons and contents)
     * @private
     */
    _applyTabUI(tabName) {
        // Buttons
        const tabButtons = document.querySelectorAll('.report-tabs .tab-button');
        tabButtons.forEach(btn => {
            btn.classList.remove('active', 'border-blue-500', 'text-blue-600');
            btn.classList.add('border-transparent', 'text-gray-500');
            if (btn.dataset.tab === tabName) {
                btn.classList.add('active', 'border-blue-500', 'text-blue-600');
                btn.classList.remove('border-transparent', 'text-gray-500');
            }
        });

        // Contents
        document.querySelectorAll('.tab-content').forEach(content => {
            if (content.dataset.tab === tabName) content.classList.remove('hidden');
            else content.classList.add('hidden');
        });
    }

    /**
     * Setup global filter form listeners
     * @private
     */
    async _setupFilterForm() {
        try {
            this._filterForm = document.getElementById('reportFilterForm') || this._filterForm;
            if (!this._filterForm) return;

            this.addEventListener(this._filterForm, 'change', () => {
                if (!this._validateDateRange()) return;
                this._loadTabData(this._currentTab);
            });

            // Apply button
            const applyBtn = this._filterForm.querySelector('[data-action="apply-filters"]');
            if (applyBtn) this.addEventListener(applyBtn, 'click', (e) => { e.preventDefault(); if (this._validateDateRange()) this._loadTabData(this._currentTab); });

            // Reset button
            const resetBtn = this._filterForm.querySelector('[data-action="reset-filters"]');
            if (resetBtn) this.addEventListener(resetBtn, 'click', (e) => { e.preventDefault(); this._resetFilters(); });
        } catch (e) {
            this.warn('Filter form setup skipped', e);
        }
    }

    /**
     * Minimal SSE connections setup (no-op if endpoints missing)
     * @private
     */
    async _setupSSEConnectionsDeprecated() {
        // If SSE is not required here, safely skip to avoid runtime errors
        try {
            // Placeholder to avoid undefined method errors in lifecycle
            return;
        } catch (e) {
            this.warn('SSE setup skipped', e);
        }
    }

    /**
     * Real-time indicator setup (last update time badge)
     * @private
     */
    async _setupRealTimeIndicators() {
        try {
            this._updateLastUpdateTime();
        } catch (e) {
            this.warn('Real-time indicators setup skipped', e);
        }
    }

    /**
     * Update last update time UI if present
     * @private
     */
    _updateLastUpdateTime() {
        this._lastUpdate = new Date();
        const el = document.getElementById('lastUpdateTime');
        if (!el) return;
        try {
            el.textContent = this.formatDateTime(this._lastUpdate);
        } catch {
            el.textContent = this._lastUpdate.toLocaleString('id-ID');
        }
    }

    /**
     * Load initial data for the currently active tab
     * Ensures UI reflects the active tab before loading
     * @private
     */
    async _loadInitialData() {
        try {
            // Determine current tab from existing active button or fallback
            const activeBtn = document.querySelector('.report-tabs .tab-button.active');
            if (activeBtn && activeBtn.dataset.tab) {
                this._currentTab = activeBtn.dataset.tab;
            }

            // Apply UI immediately to avoid flicker
            this._applyTabUI(this._currentTab || 'donasi');

            // Load data for the active tab
            await this._loadTabData(this._currentTab || 'donasi');
        } catch (e) {
            this.error('Failed to load initial data:', e);
        }
    }

    /**
     * Setup report tabs with enhanced functionality
     * @private
     */
    async _setupReportTabs() {
        this._reportTabs = document.querySelector('.report-tabs');
        if (!this._reportTabs) {
            this.warn('Report tabs container not found');
            return;
        }

        // Tab click handlers with loading states
        this.addEventListener(this._reportTabs, 'click', async (e) => {
            if (e.target.matches('.tab-button') || e.target.closest('.tab-button')) {
                const tabButton = e.target.matches('.tab-button') ? e.target : e.target.closest('.tab-button');
                const tabName = tabButton.dataset.tab;

                if (tabName && tabName !== this._currentTab) {
                    e.preventDefault();
                    e.stopPropagation();
                    // Immediate UI update
                    this._applyTabUI(tabName);
                    // Defer data load
                    setTimeout(() => { this._switchTab(tabName); }, 0);
                }
            }
        });

        // Helper to extract tab button from event (robust across shadow/root)
        const findTabButton = (e) => {
            if (e.composedPath) {
                const path = e.composedPath();
                for (const node of path) {
                    if (node && node.classList && node.classList.contains('tab-button')) return node;
                }
            }
            return (e.target.closest && e.target.closest('.report-tabs .tab-button')) || null;
        };

        // Global capture fallback to ensure clicks are caught in all cases
        document.addEventListener('click', async (e) => {
            const btn = findTabButton(e);
            if (!btn) return;
            const tabName = btn.dataset.tab;
            if (tabName && tabName !== this._currentTab) {
                e.preventDefault();
                e.stopPropagation();
                e.stopImmediatePropagation?.();
                try { console.debug('[LAPORAN] doc click -> switch tab:', tabName); } catch(_){ }
                this._applyTabUI(tabName);
                setTimeout(() => { this._switchTab(tabName); }, 0);
            }
        }, { capture: true });

        // Additional fallback: pointerup to handle cases where click is prevented or shadowed
        const earlyHandlers = ['pointerdown', 'pointerup', 'mousedown', 'touchstart'];
        earlyHandlers.forEach(type => {
            document.addEventListener(type, async (e) => {
                const btn = findTabButton(e);
                if (!btn) return;
                const tabName = btn.dataset.tab;
                if (tabName && tabName !== this._currentTab) {
                    e.preventDefault();
                    e.stopPropagation();
                    e.stopImmediatePropagation?.();
                    try { console.debug(`[LAPORAN] doc ${type} -> switch tab:`, tabName); } catch(_){ }
                    this._applyTabUI(tabName);
                    setTimeout(() => { this._switchTab(tabName); }, 0);
                }
            }, { capture: true, passive: false });
        });

        // Observe tab container for dynamic changes and rebind listeners
        try {
            const observer = new MutationObserver(() => {
                const btns = this._reportTabs.querySelectorAll('.tab-button');
                btns.forEach((btn) => {
                    if (btn.__laporanTabBound__) return;
                    btn.__laporanTabBound__ = true;
                    btn.addEventListener('click', async (e) => {
                        const tabName = btn.dataset.tab;
                        if (tabName && tabName !== this._currentTab) {
                            e.preventDefault();
                            e.stopPropagation();
                            this._applyTabUI(tabName);
                            setTimeout(() => { this._switchTab(tabName); }, 0);
                        }
                    }, { capture: true });
                });
            });
            observer.observe(this._reportTabs, { childList: true, subtree: true });
            this._tabsObserver = observer;
        } catch (_) { /* ignore */ }

        // Fallback: direct listeners on each tab button (some environments block delegated handlers)
        const directButtons = this._reportTabs.querySelectorAll('.tab-button');
        directButtons.forEach((btn) => {
            if (btn.__laporanTabBound__) return;
            btn.__laporanTabBound__ = true;

            // If it's an anchor, neutralize navigation
            if (btn.tagName === 'A' && btn.hasAttribute('href')) {
                const originalHref = btn.getAttribute('href');
                if (originalHref && originalHref !== '#' && !originalHref.startsWith('javascript:')) {
                    btn.setAttribute('data-original-href', originalHref);
                }
                btn.setAttribute('href', 'javascript:void(0)');
                btn.setAttribute('role', 'button');
            }

            // Strong default prevention on both capture and bubble
            btn.addEventListener('click', (e) => {
                e.preventDefault?.();
                e.stopPropagation?.();
                e.stopImmediatePropagation?.();
                return false;
            }, true);
            btn.addEventListener('click', (e) => {
                e.preventDefault?.();
                e.stopPropagation?.();
                e.stopImmediatePropagation?.();
                return false;
            }, false);

            // Ensure non-submit behavior and accessibility
            if (!btn.getAttribute('type')) btn.setAttribute('type', 'button');
            btn.setAttribute('role', 'tab');
            btn.setAttribute('aria-selected', btn.classList.contains('active') ? 'true' : 'false');
            btn.setAttribute('tabindex', '0');

            // Keyboard activation
            btn.addEventListener('keydown', (e) => {
                if (e.key === 'Enter' || e.key === ' ') {
                    e.preventDefault();
                    e.stopPropagation();
                    const tabName = btn.dataset.tab;
                    if (tabName && tabName !== this._currentTab) {
                        this._applyTabUI(tabName);
                        setTimeout(() => { this._switchTab(tabName); }, 0);
                    }
                }
            }, true);

            btn.addEventListener('click', async (e) => {
                const tabName = btn.dataset.tab;
                if (tabName && tabName !== this._currentTab) {
                    e.preventDefault();
                    e.stopPropagation();
                    e.stopImmediatePropagation?.();
                    this._applyTabUI(tabName);
                    setTimeout(() => { this._switchTab(tabName); }, 0);
                }
            }, { capture: true });
        });

        // Initialize first tab
        const firstTab = this._reportTabs.querySelector('.tab-button.active');
        if (firstTab) {
            this._currentTab = firstTab.dataset.tab;
        }

        // Restore last selected tab from sessionStorage if available
        try {
            const savedTab = sessionStorage.getItem('laporan:lastTab');
            if (savedTab) this._currentTab = savedTab;
        } catch (e) { /* ignore */ }

        // Ensure correct initial visibility based on currentTab
        const tabButtons = this._reportTabs.querySelectorAll('.tab-button');
        tabButtons.forEach(btn => {
            btn.classList.remove('active', 'border-blue-500', 'text-blue-600');
            btn.classList.add('border-transparent', 'text-gray-500');
            if (btn.dataset.tab === this._currentTab) {
                btn.classList.add('active', 'border-blue-500', 'text-blue-600');
                btn.classList.remove('border-transparent', 'text-gray-500');
            }
        });

        this._applyTabUI(this._currentTab);

        this.log('📊 Report tabs initialized');
    }

    /**
     * Apply UI changes for active tab without data loading
     * @private
     */
    _applyTabUI(tabName) {
        // Sync internal state immediately
        this._currentTab = tabName;
        try { sessionStorage.setItem('laporan:lastTab', tabName); } catch (e) { /* ignore */ }

        // Update tab buttons
        const btns = (this._reportTabs?.querySelectorAll('.tab-button')) || document.querySelectorAll('.report-tabs .tab-button');
        btns && btns.forEach(btn => {
            btn.classList.remove('active', 'border-blue-500', 'text-blue-600');
            btn.classList.add('border-transparent', 'text-gray-500');
            if (btn.dataset.tab === tabName) {
                btn.classList.add('active', 'border-blue-500', 'text-blue-600');
                btn.classList.remove('border-transparent', 'text-gray-500');
            }
        });

        // Toggle content visibility (support multiple markup patterns)
        const containers = [
            ...document.querySelectorAll('.tab-content'),
            ...document.querySelectorAll('.tab-pane'),
        ];
        const matchers = [
            (el) => el.dataset && el.dataset.tab === tabName,
            (el) => el.id && el.id.toLowerCase() === `tab-${tabName}`,
            (el) => el.getAttribute && el.getAttribute('data-target') === tabName,
        ];

        containers.forEach(el => {
            const isMatch = matchers.some(fn => fn(el));
            if (isMatch) {
                el.classList.remove('hidden');
                el.style.display = '';
                el.hidden = false;
            } else {
                el.classList.add('hidden');
                el.style.display = 'none';
                el.hidden = true;
            }
        });

        // As a safety net, also toggle by id selector if present
        const byId = document.getElementById(`tab-${tabName}`);
        if (byId) {
            byId.classList.remove('hidden');
            byId.style.display = '';
            byId.hidden = false;
        }
    }

    /**
     * Setup individual tab managers
     * @private
     */
    async _setupTabManagers() {
        this.log('🔧 Setting up tab managers...');

        try {
            // Initialize tab-specific managers with error handling
            console.log('🔧 Initializing DonasiTabManager...');
            this._tabManagers.donasi = new DonasiTabManager(this);

            console.log('🔧 Initializing QRISTabManager...');
            this._tabManagers.qris = new QRISTabManager(this);

            console.log('🔧 Initializing ProgramTabManager...');
            this._tabManagers.program = new ProgramTabManager(this);

            // Initialize each manager
            for (const [tabName, manager] of Object.entries(this._tabManagers)) {
                if (manager) {
                    console.log(`🔧 Initializing ${tabName} tab manager...`);
                    await manager.initialize();
                    this.log(`✅ ${tabName} tab manager initialized`);
                } else {
                    console.warn(`⚠️ ${tabName} tab manager is null`);
                }
            }

            console.log('✅ All tab managers initialized successfully');
        } catch (error) {
            console.error('❌ Error setting up tab managers:', error);
            throw error;
        }
    }

    /**
     * Setup SSE connections for real-time updates
     * @private
     */
    async _setupSSEConnections() {
        // Feature flag: SSE dinonaktifkan untuk halaman Laporan
        if (!this._sseEnabled) {
            this.log('🔧 SSE dimatikan khusus halaman Laporan');
            return;
        }

        try {
            this.log('🔌 Setting up SSE connections via SSEManager...');
            this._sse = new SSEManager('Laporan');

            for (const [tabName, endpoint] of Object.entries(this._sseEndpoints)) {
                await this._sse.connect(endpoint, {
                    onOpen: () => {
                        this.log(`✅ SSE connected for ${tabName}`);
                        try { this._updateConnectionStatus?.(tabName, 'connected'); } catch(_) {}
                    },
                    onError: (err) => {
                        console.warn(`⚠️ SSE error for ${tabName}:`, err);
                        try { this._updateConnectionStatus?.(tabName, 'error'); } catch(_) {}
                    },
                    onMessage: (data) => {
                        const payload = data?.payload || data;
                        this._dispatchTabSSE(tabName, payload);
                    },
                    // Named events (opsional, normalisasi ke handler umum)
                    onStats_update: (data) => this._dispatchTabSSE(tabName, data?.payload || data),
                    onPrograms_progress: (data) => this._dispatchTabSSE(tabName, data?.payload || data),
                    onDonation_received: (data) => this._dispatchTabSSE(tabName, data?.payload || data),
                    onHeartbeat: () => { /* ignore */ },
                });
            }

            this.log('🔌 SSE setup completed (SSEManager)');
        } catch (e) {
            this.warn('SSE setup failed, continuing without SSE', e);
        }
    }

    // Route payload SSE ke TabManager terkait secara aman
    _dispatchTabSSE(tabName, payload) {
        try {
            const mgr = this._tabManagers?.[tabName];
            if (!mgr) return;
            if (typeof mgr.handleSSE === 'function') return mgr.handleSSE(payload);
            if (typeof mgr.refresh === 'function') return mgr.refresh();
            if (typeof mgr.refreshData === 'function') return mgr.refreshData();
            if (typeof mgr.loadData === 'function') return mgr.loadData();
        } catch (e) {
            this.warn('Failed to dispatch SSE to tab manager', tabName, e);
        }
    }

    /**
     * Setup real-time indicators
     * @private
     */
    async _setupRealTimeIndicators() {
        const liveIndicator = document.getElementById('liveIndicator');
        const connectionStatus = document.getElementById('connectionStatus');
        const lastUpdate = document.getElementById('lastUpdate');

        if (liveIndicator) {
            liveIndicator.classList.add('animate-pulse', 'bg-green-500');
        }

        if (connectionStatus) {
            connectionStatus.innerHTML = '<i class="fas fa-circle mr-1"></i>Terhubung';
            connectionStatus.className = 'text-xs text-green-600 font-medium';
        }

        this._updateLastUpdateTime();
    }

    /**
     * Setup auto refresh mechanism
     * @private
     */
    _setupAutoRefresh() {
        // Update timestamp every 30 seconds
        this._refreshInterval = setInterval(() => {
            this._updateLastUpdateTime();
        }, 30000);
    }

    /**
     * Setup global event listeners
     * @private
     */
    _setupGlobalEventListeners() {
        // Refresh button
        const refreshBtn = document.getElementById('refreshData');
        if (refreshBtn) {
            this.addEventListener(refreshBtn, 'click', () => this._refreshCurrentTab());
        }

        // Window visibility change
        this.addEventListener(document, 'visibilitychange', () => {
            if (!document.hidden) {
                this._refreshCurrentTab();
            }
        });

        // Window focus
        this.addEventListener(window, 'focus', () => {
            this._refreshCurrentTab();
        });
    }

    /**
     * Refresh current tab data
     * @private
     */
    _refreshCurrentTab() {
        const tab = this._currentTab;
        const mgr = this._tabManagers?.[tab];
        try {
            if (mgr) {
                if (typeof mgr.refresh === 'function') return mgr.refresh();
                if (typeof mgr.refreshData === 'function') return mgr.refreshData();
                if (typeof mgr.loadData === 'function') return mgr.loadData();
            }
            // Fallback: reload via manager
            return this._loadTabData?.(tab);
        } catch (e) {
            this.warn('Failed to refresh current tab', e);
        }
    }

    /**
     * Setup filter form
     * @private
     */
    _setupFilterForm() {
        this._filterForm = document.getElementById('reportFilterForm');
        if (!this._filterForm) return;

        // Filter submission
        this.addEventListener(this._filterForm, 'submit', (e) => {
            e.preventDefault();
            this._applyFilters();
        });

        // Elements for quick period and custom range
        const quickSelect = this._filterForm.querySelector('#quickPeriod');
        const customRangeEl = this._filterForm.querySelector('#customDateRange');

        // Date inputs: when manually changed, force dropdown to 'custom' and validate, then auto-apply if valid
        const dateInputs = this._filterForm.querySelectorAll('input[type="date"]');
        dateInputs.forEach(input => {
            this.addEventListener(input, 'change', () => {
                if (quickSelect) quickSelect.value = 'custom';
                if (customRangeEl) customRangeEl.classList.remove('hidden');
                const ok = this._validateDateRange();
                if (ok) {
                    this._loadTabData(this._currentTab);
                }
            });
        });

        // Quick date filters (button-based, if any present)
        const quickFilters = this._filterForm.querySelectorAll('.quick-date-filter');
        quickFilters.forEach(btn => {
            this.addEventListener(btn, 'click', () => {
                this._applyQuickDateFilter(btn.dataset.period);
            });
        });

        // Quick Period select (dropdown)
        if (quickSelect) {
            this.addEventListener(quickSelect, 'change', (e) => {
                const val = e.target.value;
                if (customRangeEl) {
                    if (val === 'custom') customRangeEl.classList.remove('hidden');
                    else customRangeEl.classList.add('hidden');
                }
                // Auto-apply when not custom
                if (val && val !== 'custom') {
                    this._applyQuickDateFilter(val);
                }
            });

            // Initialize visibility on load
            const initialVal = quickSelect.value;
            if (customRangeEl) {
                if (initialVal === 'custom') customRangeEl.classList.remove('hidden');
                else customRangeEl.classList.add('hidden');
            }
        }

        // Reset filters
        const resetBtn = this._filterForm.querySelector('.reset-filters');
        if (resetBtn) {
            this.addEventListener(resetBtn, 'click', () => this._resetFilters());
        }

        // Auto-refresh toggle
        const autoRefreshToggle = this._filterForm.querySelector('_autoRefresh');
        if (autoRefreshToggle) {
            this.addEventListener(autoRefreshToggle, 'change', (e) => {
                this._toggleAutoRefresh(e.target.checked);
            });
        }
    }

    /**
     * Setup export modal
     * @private
     */
    _setupExportModal() {
        this._exportModal = document.getElementById('exportModal');
        if (!this._exportModal) return;

        const closeBtn = this._exportModal.querySelector('.close-modal');
        const exportBtn = this._exportModal.querySelector('.export-report');
        const exportForm = this._exportModal.querySelector('_exportForm');

        if (closeBtn) {
            this.addEventListener(closeBtn, 'click', () => this._closeExportModal());
        }

        if (exportBtn) {
            this.addEventListener(exportBtn, 'click', () => this._executeExport());
        }

        if (exportForm) {
            this.addEventListener(exportForm, 'submit', (e) => {
                e.preventDefault();
                this._executeExport();
            });
        }

        // Close on outside click
        this.addEventListener(this._exportModal, 'click', (e) => {
            if (e.target === this._exportModal) {
                this._closeExportModal();
            }
        });
    }

    /**
     * Setup chart containers
     * @private
     */
    _setupChartContainers() {
        this._chartContainers = {
            donationTrend: document.getElementById('donationTrendChart'),
            programComparison: document.getElementById('programComparisonChart'),
            monthlyReport: document.getElementById('monthlyReportChart'),
            categoryBreakdown: document.getElementById('categoryBreakdownChart'),
            transactionVolume: document.getElementById('transactionVolumeChart')
        };

        // Initialize charts if Chart.js is available
        if (typeof Chart !== 'undefined') {
            this._initializeCharts();
        }
    }

    /**
     * Initialize charts
     * @private
     */
    _initializeCharts() {
        // Donation trend chart
        if (this._chartContainers.donationTrend) {
            this._charts.donationTrend = new Chart(this._chartContainers.donationTrend.getContext('2d'), {
                type: 'line',
                data: {
                    labels: [],
                    datasets: [{
                        label: 'Total Donasi',
                        data: [],
                        borderColor: 'rgba(34, 197, 94, 1)',
                        backgroundColor: 'rgba(34, 197, 94, 0.1)',
                        tension: 0.4
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        title: {
                            display: true,
                            text: 'Tren Donasi Harian'
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                callback: function(value) {
                                    return 'Rp ' + value.toLocaleString('id-ID');
                                }
                            }
                        }
                    }
                }
            });
        }

        // Program comparison chart
        if (this._chartContainers.programComparison) {
            this._charts.programComparison = new Chart(this._chartContainers.programComparison.getContext('2d'), {
                type: 'bar',
                data: {
                    labels: [],
                    datasets: [{
                        label: 'Dana Terkumpul',
                        data: [],
                        backgroundColor: [
                            'rgba(59, 130, 246, 0.8)',
                            'rgba(16, 185, 129, 0.8)',
                            'rgba(245, 158, 11, 0.8)',
                            'rgba(239, 68, 68, 0.8)',
                            'rgba(139, 92, 246, 0.8)'
                        ]
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        title: {
                            display: true,
                            text: 'Perbandingan Program Donasi'
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                callback: function(value) {
                                    return 'Rp ' + value.toLocaleString('id-ID');
                                }
                            }
                        }
                    }
                }
            });
        }

        // Monthly report chart
        if (this._chartContainers.monthlyReport) {
            this._charts.monthlyReport = new Chart(this._chartContainers.monthlyReport.getContext('2d'), {
                type: 'bar',
                data: {
                    labels: [],
                    datasets: [
                        {
                            label: 'Donasi Masuk',
                            data: [],
                            backgroundColor: 'rgba(34, 197, 94, 0.8)'
                        },
                        {
                            label: 'Dana Tersalurkan',
                            data: [],
                            backgroundColor: 'rgba(59, 130, 246, 0.8)'
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        title: {
                            display: true,
                            text: 'Laporan Bulanan'
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                callback: function(value) {
                                    return 'Rp ' + value.toLocaleString('id-ID');
                                }
                            }
                        }
                    }
                }
            });
        }

        // Category breakdown chart
        if (this._chartContainers.categoryBreakdown) {
            this._charts.categoryBreakdown = new Chart(this._chartContainers.categoryBreakdown.getContext('2d'), {
                type: 'doughnut',
                data: {
                    labels: [],
                    datasets: [{
                        data: [],
                        backgroundColor: [
                            'rgba(59, 130, 246, 0.8)',
                            'rgba(16, 185, 129, 0.8)',
                            'rgba(245, 158, 11, 0.8)',
                            'rgba(239, 68, 68, 0.8)',
                            'rgba(139, 92, 246, 0.8)',
                            'rgba(236, 72, 153, 0.8)'
                        ]
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        title: {
                            display: true,
                            text: 'Kategori Donasi'
                        },
                        legend: {
                            position: 'bottom'
                        }
                    }
                }
            });
        }

        // Transaction volume chart
        if (this._chartContainers.transactionVolume) {
            this._charts.transactionVolume = new Chart(this._chartContainers.transactionVolume.getContext('2d'), {
                type: 'line',
                data: {
                    labels: [],
                    datasets: [{
                        label: 'Jumlah Transaksi',
                        data: [],
                        borderColor: 'rgba(139, 92, 246, 1)',
                        backgroundColor: 'rgba(139, 92, 246, 0.1)',
                        tension: 0.4
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        title: {
                            display: true,
                            text: 'Volume Transaksi'
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true
                        }
                    }
                }
            });
        }
    }

    /**
     * Setup SSE handlers for real-time updates
     * @private
     */
    _setupSSEHandlers() {
        if (!this.sseManager) return;

        this.sseManager.subscribe('donation_received', (data) => {
            this._handleDonationReceived(data);
        });

        this.sseManager.subscribe('report_data_updated', (data) => {
            this._handleReportDataUpdate(data);
        });
    }

    /**
     * Switch between report tabs
     * @private
     */
    async _switchTab(tabName) {
        console.log(`🔄 Switching to tab: ${tabName}`);

        // Ensure container reference
        if (!this._reportTabs) {
            this._reportTabs = document.querySelector('.report-tabs') || null;
        }

        // Update tab buttons (fallback to document if container not available)
        const tabButtons = (this._reportTabs?.querySelectorAll('.tab-button')) || document.querySelectorAll('.report-tabs .tab-button');
        tabButtons && tabButtons.forEach(btn => {
            btn.classList.remove('active', 'border-blue-500', 'text-blue-600');
            btn.classList.add('border-transparent', 'text-gray-500');

            if (btn.dataset.tab === tabName) {
                btn.classList.add('active', 'border-blue-500', 'text-blue-600');
                btn.classList.remove('border-transparent', 'text-gray-500');
            }
        });

        // Update tab content
        const tabContents = document.querySelectorAll('.tab-content');
        tabContents.forEach(content => {
            content.classList.add('hidden');
            if (content.dataset.tab === tabName) {
                content.classList.remove('hidden');
            }
        });

        this._currentTab = tabName;
        console.log(`✅ Tab switched to: ${tabName}`);

        // Load data using tab manager
        await this._loadTabData(tabName);
    }

    /**
     * Delegate data loading to the appropriate tab manager
     * @param {('donasi'|'qris'|'program')} tabName
     * @private
     */
    async _loadTabData(tabName) {
        try {
            const managers = this._tabManagers || {};
            const manager = managers[tabName];
            if (manager && typeof manager.loadData === 'function') {
                await manager.loadData();
                // Update last update timestamp after successful load
                this._updateLastUpdateTime?.();
                return;
            }
            console.warn(`[LaporanManager] No manager or loadData for tab: ${tabName}`);
        } catch (e) {
            this.error(`Failed loading data for tab: ${tabName}`, e);
        }
    }

    /**
     * Update program report
     * @private
     */
    _updateProgramReport(data) {
        // Update program comparison chart
        if (this._charts.programComparison && data.comparison) {
            this._charts.programComparison.data.labels = data.comparison.labels;
            this._charts.programComparison.data.datasets[0].data = data.comparison.values;
            this._charts.programComparison.update();
        }

        // Update program table
        this._updateProgramTable(data.programs);
    }

    /**
     * Update financial report
     * @private
     */
    _updateFinancialReport(data) {
        // Update monthly report chart
        if (this._charts.monthlyReport && data.monthly) {
            this._charts.monthlyReport.data.labels = data.monthly.labels;
            this._charts.monthlyReport.data.datasets[0].data = data.monthly.income;
            this._charts.monthlyReport.data.datasets[1].data = data.monthly.distributed;
            this._charts.monthlyReport.update();
        }

        // Update financial summary
        this._updateFinancialSummary(data.summary);
    }

    /**
     * Update transaction report
     * @private
     */
    _updateTransactionReport(data) {
        // Update transaction volume chart
        if (this._charts.transactionVolume && data.volume) {
            this._charts.transactionVolume.data.labels = data.volume.labels;
            this._charts.transactionVolume.data.datasets[0].data = data.volume.values;
            this._charts.transactionVolume.update();
        }

        // Update transaction table
        this._updateTransactionTable(data.transactions);
    }

    /**
     * Update summary table
     * @private
     */
    _updateSummaryTable(type, summaryData) {
        const tableContainer = document.querySelector(`#${type}SummaryTable`);
        if (!tableContainer || !summaryData) return;

        const tbody = tableContainer.querySelector('tbody');
        if (!tbody) return;

        tbody.innerHTML = summaryData.map(item => `
            <tr class="border-b hover:bg-gray-50">
                <td class="px-4 py-3">${item.label}</td>
                <td class="px-4 py-3 text-right font-medium">${this.formatCurrency(item.value)}</td>
                <td class="px-4 py-3 text-right">
                    <span class="text-sm ${item.change >= 0 ? 'text-green-600' : 'text-red-600'}">
                        ${item.change >= 0 ? '+' : ''}${item.change}%
                    </span>
                </td>
            </tr>
        `).join('');
    }

    /**
     * Update program table
     * @private
     */
    _updateProgramTable(programs) {
        const tableContainer = document.querySelector('_programTable');
        if (!tableContainer || !programs) return;

        const tbody = tableContainer.querySelector('tbody');
        if (!tbody) return;

        tbody.innerHTML = programs.map(program => `
            <tr class="border-b hover:bg-gray-50">
                <td class="px-4 py-3">
                    <div class="font-medium">${program.name}</div>
                    <div class="text-sm text-gray-500">${program.category}</div>
                </td>
                <td class="px-4 py-3 text-right">${this.formatCurrency(program.target)}</td>
                <td class="px-4 py-3 text-right">${this.formatCurrency(program.collected)}</td>
                <td class="px-4 py-3 text-right">
                    <div class="w-full bg-gray-200 rounded-full h-2">
                        <div class="bg-blue-600 h-2 rounded-full" style="width: ${program.percentage}%"></div>
                    </div>
                    <span class="text-sm text-gray-600">${program.percentage}%</span>
                </td>
                <td class="px-4 py-3">
                    <span class="status-badge status-${program.status}">${program.status_text}</span>
                </td>
            </tr>
        `).join('');
    }

    /**
     * Update financial summary
     * @private
     */
    _updateFinancialSummary(summary) {
        const summaryContainer = document.querySelector('_financialSummary');
        if (!summaryContainer || !summary) return;

        summaryContainer.innerHTML = `
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div class="bg-white p-6 rounded-lg shadow">
                    <h3 class="text-lg font-semibold text-gray-800">Total Pemasukan</h3>
                    <p class="text-2xl font-bold text-green-600">${this.formatCurrency(summary.total_income)}</p>
                    <p class="text-sm text-gray-500">Bulan ini</p>
                </div>
                <div class="bg-white p-6 rounded-lg shadow">
                    <h3 class="text-lg font-semibold text-gray-800">Total Penyaluran</h3>
                    <p class="text-2xl font-bold text-blue-600">${this.formatCurrency(summary.total_distributed)}</p>
                    <p class="text-sm text-gray-500">Bulan ini</p>
                </div>
                <div class="bg-white p-6 rounded-lg shadow">
                    <h3 class="text-lg font-semibold text-gray-800">Saldo</h3>
                    <p class="text-2xl font-bold text-gray-800">${this.formatCurrency(summary.balance)}</p>
                    <p class="text-sm text-gray-500">Per hari ini</p>
                </div>
            </div>
        `;
    }

    /**
     * Update transaction table
     * @private
     */
    _updateTransactionTable(transactions) {
        const tableContainer = document.querySelector('_transactionTable');
        if (!tableContainer || !transactions) return;

        const tbody = tableContainer.querySelector('tbody');
        if (!tbody) return;

        tbody.innerHTML = transactions.map(transaction => `
            <tr class="border-b hover:bg-gray-50">
                <td class="px-4 py-3">
                    <div class="text-sm font-medium">${transaction.id}</div>
                    <div class="text-xs text-gray-500">${this.formatDateTime(transaction.created_at)}</div>
                </td>
                <td class="px-4 py-3">${transaction.donor_name || 'Anonim'}</td>
                <td class="px-4 py-3">${transaction.program_name}</td>
                <td class="px-4 py-3 text-right font-medium">${this.formatCurrency(transaction.amount)}</td>
                <td class="px-4 py-3">
                    <span class="status-badge status-${transaction.status}">${transaction.status_text}</span>
                </td>
            </tr>
        `).join('');
    }

    /**
     * Apply filters to current report
     * @private
     */
    _applyFilters() {
        this._loadTabData(this._currentTab);
    }

    /**
     * Apply quick date filter
     * @private
     */
    _applyQuickDateFilter(period) {
        const today = new Date();
        let startDate, endDate = today;

        switch (period) {
            case 'today':
                startDate = today;
                break;
            case 'week':
                startDate = new Date(today.getTime() - 7 * 24 * 60 * 60 * 1000);
                break;
            case 'month':
                startDate = new Date(today.getFullYear(), today.getMonth(), 1);
                break;
            case 'quarter':
                const quarter = Math.floor(today.getMonth() / 3);
                startDate = new Date(today.getFullYear(), quarter * 3, 1);
                break;
            case 'year':
                startDate = new Date(today.getFullYear(), 0, 1);
                break;
        }

        // Update form fields
        if (this._filterForm) {
            const startInput = this._filterForm.querySelector('input[name="start_date"]');
            const endInput = this._filterForm.querySelector('input[name="end_date"]');

            if (startInput) startInput.value = this._formatDateForInput(startDate);
            if (endInput) endInput.value = this._formatDateForInput(endDate);
        }

        this._applyFilters();
    }

    /**
     * Format date for input field
     * @private
     */
    _formatDateForInput(date) {
        return date.toISOString().split('T')[0];
    }

    /**
     * Validate date range
     * @private
     */
    _validateDateRange() {
        const startDate = this._filterForm?.querySelector('input[name="start_date"]')?.value;
        const endDate = this._filterForm?.querySelector('input[name="end_date"]')?.value;

        if (!startDate || !endDate) return true;

        const start = new Date(startDate);
        const end = new Date(endDate);

        if (start > end) {
            this.showToast('Tanggal akhir harus setelah tanggal awal', 'error');
            return false;
        }

        return true;
    }

    /**
     * Reset all filters
     * @private
     */
    _resetFilters() {
        if (!this._filterForm) return;

        this._filterForm.reset();
        this._applyFilters();
    }

    /**
     * Get current filter values
     * @private
     */
    _getCurrentFilters() {
        if (!this._filterForm) return {};

        const formData = new FormData(this._filterForm);
        return Object.fromEntries(formData.entries());
    }

    /**
     * Toggle auto refresh
     * @private
     */
    _toggleAutoRefresh(enabled) {
        if (enabled) {
            this.autoRefreshInterval = setInterval(() => {
                this._loadTabData(this._currentTab);
            }, 60000); // Refresh every minute
        } else {
            if (this.autoRefreshInterval) {
                clearInterval(this.autoRefreshInterval);
                this.autoRefreshInterval = null;
            }
        }
    }

    /**
     * Handle donation received
     * @private
     */
    _handleDonationReceived(data) {
        this.log('Donation received for reports:', data);
        // Reload current tab data
        this._loadTabData(this._currentTab);
    }

    /**
     * Handle report data update
     * @private
     */
    _handleReportDataUpdate(data) {
        this.log('Report data updated:', data);
        this._loadTabData(this._currentTab);
    }

    /**
     * Show export modal
     * @private
     */
    _showExportModal() {
        if (!this._exportModal) return;

        // Set current tab in export form
        const tabInput = this._exportModal.querySelector('input[name="report_type"]');
        if (tabInput) {
            tabInput.value = this._currentTab;
        }

        this._exportModal.classList.remove('hidden');
        document.body.style.overflow = 'hidden';
    }

    /**
     * Close export modal
     * @private
     */
    _closeExportModal() {
        if (!this._exportModal) return;

        this._exportModal.classList.add('hidden');
        document.body.style.overflow = '';
    }

    /**
     * Execute export
     * @private
     */
    async _executeExport() {
        try {
            const tab = this._currentTab || 'donasi';
            const endpoint = this._apiEndpoints?.export?.[tab];
            if (!endpoint) throw new Error('Export endpoint not configured');

            const params = this.getGlobalFilters();
            const url = new URL(endpoint, window.location.origin);
            Object.entries(params).forEach(([k, v]) => {
                if (v !== undefined && v !== null && v !== '') url.searchParams.set(k, v);
            });
            window.open(url.toString(), '_blank');
            this.showToast('Menyiapkan unduhan laporan...', 'info');
            this._closeExportModal();
        } catch (error) {
            this.error('Export failed:', error);
            this.showToast('Gagal mengekspor laporan', 'error');
        }
    }

    /**
     * Update connection status indicators
     * @private
     */
    _updateConnectionStatus(tabName, status) {
        const connectionStatus = document.getElementById('connectionStatus');
        const liveIndicator = document.getElementById('liveIndicator');

        if (status === 'connected') {
            if (connectionStatus) {
                connectionStatus.innerHTML = '<i class="fas fa-circle mr-1"></i>Terhubung';
                connectionStatus.className = 'text-xs text-green-600 font-medium';
            }
            if (liveIndicator) {
                liveIndicator.className = 'w-3 h-3 bg-green-500 rounded-full animate-pulse flex-shrink-0';
            }
        } else {
            if (connectionStatus) {
                connectionStatus.innerHTML = '<i class="fas fa-exclamation-circle mr-1"></i>Terputus';
                connectionStatus.className = 'text-xs text-red-600 font-medium';
            }
            if (liveIndicator) {
                liveIndicator.className = 'w-3 h-3 bg-red-500 rounded-full flex-shrink-0';
            }
        }
    }

    /**
     * Handle SSE reconnection
     * @private
     */
    _handleSSEReconnection(tabName) {
        // Dengan SSEManager, reconnect dihandle internal. Kita cukup log.
        try { this.log(`🔄 Reconnect requested for ${tabName} (handled by SSEManager)`); } catch(_) {}
        return;
    }

    /**
     * Setup single SSE connection for specific tab
     * @private
     */
    async _setupSingleSSEConnection(tabName) {
        if (!this._sseEnabled) return; // respect feature flag
        const endpoint = this._sseEndpoints[tabName];
        if (!endpoint) return;
        try {
            if (!this._sse) this._sse = new SSEManager('Laporan');
            await this._sse.connect(endpoint, {
                onOpen: () => {
                    this.log(`✅ SSE connected for ${tabName}`);
                    try { this._updateConnectionStatus?.(tabName, 'connected'); } catch(_) {}
                },
                onError: (err) => {
                    console.warn(`⚠️ SSE error for ${tabName}:`, err);
                    try { this._updateConnectionStatus?.(tabName, 'error'); } catch(_) {}
                },
                onMessage: (data) => this._dispatchTabSSE(tabName, data?.payload || data),
                onStats_update: (data) => this._dispatchTabSSE(tabName, data?.payload || data),
                onDonation_received: (data) => this._dispatchTabSSE(tabName, data?.payload || data),
                onHeartbeat: () => {},
            });
        } catch (error) {
            console.warn(`⚠️ Failed to setup SSE for ${tabName} via SSEManager:`, error);
        }
    }

    /**
     * Setup SSE message handlers for specific tab
     * @private
     */
    _setupSSEMessageHandlersDeprecated() { /* no-op: migrated to SSEManager with on<Event> callbacks */ }

    /**
     * Update last update timestamp
     * @private
     */
    _updateLastUpdateTime() {
        const lastUpdate = document.getElementById('lastUpdate');
        if (lastUpdate) {
            // Use Jakarta timezone with colon separators
            const { formatJakartaTime } = window.__timeUtils__ || {};
            if (formatJakartaTime) {
                lastUpdate.textContent = `Terakhir update: ${formatJakartaTime(Date.now() / 1000)}`;
            } else {
                // fallback without import; still ensure colon separators
                const d = new Date();
                const pad = (v) => String(v).padStart(2, '0');
                lastUpdate.textContent = `Terakhir update: ${pad(d.getHours())}:${pad(d.getMinutes())}:${pad(d.getSeconds())}`;
            }
            lastUpdate.classList.remove('hidden');
        }
        this._lastUpdate = Date.now();
    }

    /**
     * Update tab statistics
     * @private
     */
    _updateTabStatistics(tabName, stats) {
        if (this._tabManagers[tabName]) {
            this._tabManagers[tabName].updateStatistics(stats);
        }
    }

    /**
     * Handle transaction updates
     * @private
     */
    _handleTransactionUpdate(tabName, transaction) {
        if (this._tabManagers[tabName]) {
            this._tabManagers[tabName].handleTransactionUpdate(transaction);
        }
        this._updateLastUpdateTime();
    }

    /**
     * Load data for a specific tab via its manager
     * @private
     */
    async _loadTabData(tabName) {
        const manager = this._tabManagers[tabName];
        if (!manager) return;
        try {
            await manager.loadData();
        } finally {
            this._updateLastUpdateTime();
        }
    }

    /**
     * Apply filters from the filter form and reload current tab
     * @private
     */
    async _applyFilters() {
        if (!this._validateDateRange()) return;
        await this._loadTabData(this._currentTab);
    }

    /**
     * Validate date range inputs in the filter form
     * @private
     */
    _validateDateRange() {
        if (!this._filterForm) return true;
        const start = this._filterForm.querySelector('input[name="start_date"]')?.value;
        const end = this._filterForm.querySelector('input[name="end_date"]')?.value;
        if (!start || !end) return true;
        const ok = new Date(start) <= new Date(end);
        const errEl = this._filterForm.querySelector('.date-range-error');
        if (!ok) {
            if (errEl) {
                errEl.textContent = 'Rentang tanggal tidak valid';
                errEl.classList.remove('hidden');
            }
        } else if (errEl) {
            errEl.classList.add('hidden');
        }
        return ok;
    }

    /**
     * Quick date range helpers (e.g. today, week, month)
     * @private
     */
    _applyQuickDateFilter(period) {
        if (!this._filterForm) return;
        const startEl = this._filterForm.querySelector('input[name="start_date"]');
        const endEl = this._filterForm.querySelector('input[name="end_date"]');
        if (!startEl || !endEl) return;

        const now = new Date();
        const end = new Date(now.getFullYear(), now.getMonth(), now.getDate());
        let start = new Date(end);

        switch (period) {
            case 'today':
                break;
            case '7d':
            case 'week':
                start.setDate(start.getDate() - 6);
                break;
            case '30d':
            case 'month':
                start.setDate(start.getDate() - 29);
                break;
            case 'year':
                // Tahun ini: dari 1 Januari tahun berjalan sampai hari ini
                start = new Date(end.getFullYear(), 0, 1);
                break;
            default:
                return;
        }

        const fmt = (d) => {
            const y = d.getFullYear();
            const m = String(d.getMonth() + 1).padStart(2, '0');
            const da = String(d.getDate()).padStart(2, '0');
            return `${y}-${m}-${da}`;
        };
        startEl.value = fmt(start);
        endEl.value = fmt(end);

        if (this._validateDateRange()) {
            this._applyFilters();
        }
    }

    /**
     * Reset all filters and reload current tab
     * @private
     */
    _resetFilters() {
        if (!this._filterForm) return;
        this._filterForm.reset();

        // Hide custom range and clear quick period selection on reset
        const customRangeEl = this._filterForm.querySelector('#customDateRange');
        const quickSelect = this._filterForm.querySelector('#quickPeriod');
        if (customRangeEl) customRangeEl.classList.add('hidden');
        if (quickSelect) quickSelect.value = '';

        this._applyFilters();
    }

    /**
     * Toggle auto-refresh for data (separate from timestamp updater)
     * @private
     */
    _toggleAutoRefresh(enabled) {
        if (this._dataRefreshInterval) {
            clearInterval(this._dataRefreshInterval);
            this._dataRefreshInterval = null;
        }
        if (enabled) {
            this._dataRefreshInterval = setInterval(() => this._refreshCurrentTab(), 60000);
        }
    }

    /**
     * Cleanup report manager
     */
    cleanup() {
        this.log('Cleaning up report manager...');

        // Destroy all charts
        Object.values(this._charts).forEach(chart => {
            if (chart) {
                chart.destroy();
            }
        });
        this._charts = {};

        // Clear auto refresh
        if (this.autoRefreshInterval) {
            clearInterval(this.autoRefreshInterval);
            this.autoRefreshInterval = null;
        }

        // Close modal if open
        if (this._exportModal && !this._exportModal.classList.contains('hidden')) {
            this._closeExportModal();
        }

        // Call parent cleanup
        super.cleanup();
    }

    /**
     * Get current report data
     * @returns {Object} Current report data
     */
    getReportData() {
        return { ...this._reportData };
    }

    /**
     * Show toast notification
     * @param {string} message - Toast message
     * @param {string} type - Toast type
     * @param {number} duration - Display duration
     */
    showToast(message, type = 'info', duration = 5000) {
        if (this.globalSSE) {
            this.globalSSE.showToast(message, type, duration);
        } else {
            console.log(`Toast: ${message} (${type})`);
        }
    }

    /**
     * Format date and time
     * @param {string} dateString - Date string
     * @returns {string} Formatted date time
     */
    formatDateTime(dateString) {
        try {
            const { formatJakartaDateTimeColon } = window.__timeUtils__ || {};
            if (formatJakartaDateTimeColon) return formatJakartaDateTimeColon(dateString);
        } catch (e) {}
        const d = new Date(dateString);
        const pad = (v) => String(v).padStart(2, '0');
        return d.toLocaleDateString('id-ID') + ' ' + `${pad(d.getHours())}:${pad(d.getMinutes())}:${pad(d.getSeconds())}`;
    }

    /**
     * Export current report
     */
    exportReport() {
        this._showExportModal();
    }
}

// Global safety net: ensure tab switching works even if class binding is missed
(() => {
  try {
    if (window.__laporanGlobalTabGuard__) return; // avoid double-binding
    window.__laporanGlobalTabGuard__ = true;

    const applyUI = (tab) => {
      const buttons = document.querySelectorAll('.report-tabs .tab-button');
      buttons.forEach(b => {
        b.classList.remove('active','border-blue-500','text-blue-600');
        b.classList.add('border-transparent','text-gray-500');
        if (b.dataset.tab === tab) {
          b.classList.add('active','border-blue-500','text-blue-600');
          b.classList.remove('border-transparent','text-gray-500');
        }
      });
      const panels = document.querySelectorAll('.tab-content');
      panels.forEach(p => {
        const match = (p.dataset && p.dataset.tab === tab) || (p.id && p.id.toLowerCase() === `tab-${tab}`);
        if (match) { p.classList.remove('hidden'); p.style.display = ''; p.hidden = false; }
        else { p.classList.add('hidden'); p.style.display = 'none'; p.hidden = true; }
      });
      try { sessionStorage.setItem('laporan:lastTab', tab); } catch(_) { }
    };

    const handle = (e) => {
      const btn = e.target && (e.target.closest ? e.target.closest('.report-tabs .tab-button') : null);
      if (!btn) return;
      const tab = btn.dataset.tab;
      if (!tab) return;
      e.preventDefault(); e.stopPropagation(); if (e.stopImmediatePropagation) e.stopImmediatePropagation();
      applyUI(tab);
      if (window.laporanManager && typeof window.laporanManager._switchTab === 'function') {
        setTimeout(() => window.laporanManager._switchTab(tab), 0);
      }
    };

    document.addEventListener('click', handle, { capture: true });
    document.addEventListener('pointerdown', handle, { capture: true });
  } catch (_) { /* no-op */ }
})();
