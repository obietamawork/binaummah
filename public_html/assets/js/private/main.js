/**
 * Main Entry Point - Modern ES6+ Module System
 * Manages global SSE and page-specific managers
 * Handles routing and lifecycle management
 */

class AdminApp {
    #globalSSE = null;
    #pageManager = null;
    #currentPage = null;

    constructor() {
        this.log('🚀 AdminApp initializing...');
        this.#detectCurrentPage();
    }

    /**
     * Initialize the application
     */
    async initialize() {
        try {
            // Initialize global SSE for toast notifications
            await this.#initializeGlobalSSE();

            // Initialize page-specific manager
            await this.#initializePageManager();

            // Setup app-level event listeners
            this.#setupAppEvents();

            this.log('✅ AdminApp initialized successfully');

        } catch (error) {
            console.error('❌ Failed to initialize AdminApp:', error);
            throw error;
        }
    }

    /**
     * Detect current page from URL or body class
     */
    #detectCurrentPage() {
        // Get page from URL path
        const path = window.location.pathname;
        const urlParams = new URLSearchParams(window.location.search);
        const action = urlParams.get('action');

        // Split path untuk deteksi /set/{menu} format
        const pathSegments = path.split('/').filter(segment => segment.length > 0);

        // Better detection using action parameter first
        if (action) {
            this.#currentPage = action;
        }
        // Deteksi format /set/{menu}
        else if (pathSegments.length >= 2 && pathSegments[pathSegments.length - 2] === 'set') {
            const menu = pathSegments[pathSegments.length - 1];
            this.#currentPage = menu; // set 'program-donasi' dari /set/program-donasi
        }
        // Jika path berakhir di '/set' tanpa segmen menu, default ke dashboard
        else if (pathSegments.length >= 1 && pathSegments[pathSegments.length - 1] === 'set') {
            this.#currentPage = 'dashboard';
        }
        // Fallback ke deteksi path lama
        else if (path.includes('dashboard')) {
            this.#currentPage = 'dashboard';
        } else if (path.includes('program-donasi')) {
            this.#currentPage = 'program-donasi';
        } else if (path.includes('donasi')) {
            this.#currentPage = 'donasi';
        } else if (path.includes('qris-log')) {
            this.#currentPage = 'qris';
        } else if (path.includes('laporan')) {
            this.#currentPage = 'laporan';
        } else if (path.includes('dokumentasi')) {
            this.#currentPage = 'dokumentasi';
        } else if (path.includes('pengguna')) {
            this.#currentPage = 'pengguna';
        } else if (path.includes('pengaturan')) {
            this.#currentPage = 'pengaturan';
        } else {
            this.#currentPage = 'unknown';
        }

        this.log(`📍 Current page detected: ${this.#currentPage}`);
        this.log(`🔍 URL path: ${path}`);
        this.log(`🔍 Action param: ${action}`);
        this.log(`🔍 Path segments:`, pathSegments);
        console.log(`🎯 MAIN.JS: Current page detected: ${this.#currentPage}`);
        console.log(`🎯 MAIN.JS: URL path: ${path}`);
        console.log(`🎯 MAIN.JS: Path segments:`, pathSegments);
    }

    /**
     * Initialize Global SSE for toast notifications
     */
    async #initializeGlobalSSE() {
        try {
            // Prefer secure loader URL provided by server to avoid 404 on relative import from query URL
            let GlobalSSEClass = null;
            if (typeof window !== 'undefined' && window.SECURE_MODULES && window.SECURE_MODULES.GlobalSSE) {
                const mod = await import(/* @vite-ignore */ window.SECURE_MODULES.GlobalSSE);
                GlobalSSEClass = mod.GlobalSSE || mod.default;
            } else {
                // Fallback for local dev: use relative path
                const mod = await import('./sse/GlobalSSE.js');
                GlobalSSEClass = mod.GlobalSSE || mod.default;
            }

            this.#globalSSE = new GlobalSSEClass();
            await this.#globalSSE.initialize();

            this.log('🌐 Global SSE initialized');

        } catch (error) {
            console.warn('⚠️ Global SSE initialization failed:', error);
            // App can continue without global SSE
        }
    }

    /**
     * Initialize page-specific manager
     */
    async #initializePageManager() {
        try {
            const ManagerClass = await this.#getPageManagerClass();

            if (ManagerClass) {
                this.#pageManager = new ManagerClass();
                await this.#pageManager.initialize();

                this.log(`📄 Page manager initialized: ${this.#currentPage}`);
            } else {
                this.log(`📄 No specific manager for page: ${this.#currentPage}`);
            }

        } catch (error) {
            console.warn(`⚠️ Failed to initialize page manager for ${this.#currentPage}:`, error);
            // App can continue without page-specific manager
        }
    }

    /**
     * Import module via secure mapping if available
     */
    async #importModule(modulePath, { cacheBust = false } = {}) {
        const mapping = (typeof window !== 'undefined' && window.SECURE_MODULES) ? window.SECURE_MODULES : null;
        // Normalize key variants for lookup
        const variants = [modulePath];
        if (modulePath.startsWith('./')) variants.push(modulePath.slice(2));
        if (modulePath.startsWith('/')) variants.push(modulePath.slice(1));
        // Common dev prefix if ever used
        const devPrefix = 'assets/js/private/';
        if (modulePath.startsWith(devPrefix)) variants.push(modulePath.slice(devPrefix.length));

        let mappedUrl = null;
        if (mapping) {
            for (const key of variants) {
                if (mapping[key]) { mappedUrl = mapping[key]; break; }
            }
        }

        if (mappedUrl) {
            let url = mappedUrl;
            if (cacheBust) {
                const sep = url.includes('?') ? '&' : '?';
                url = `${url}${sep}v=${Date.now()}`;
            }
            const mod = await import(/* @vite-ignore */ url);
            return mod;
        }
        // Fallback to relative path for development
        const relPath = cacheBust ? `${modulePath}?v=${Date.now()}` : modulePath;
        const mod = await import(relPath);
        return mod;
    }

    /**
     * Get page manager class dynamically
     */
    async #getPageManagerClass() {
        switch (this.#currentPage) {
            case 'qris-log':
                // Support /set/qris-log route name
                const QRISLogManagerModule1 = await this.#importModule('./managers/QRISLogManager.js');
                return QRISLogManagerModule1.default;
            case 'dashboard':
                const { DashboardManager } = await this.#importModule('./managers/DashboardManager.js');
                return DashboardManager;

            case 'donasi':
                const { DonasiManager } = await this.#importModule('./managers/DonasiManager.js');
                return DonasiManager;

            case 'program-donasi':
                // Detect sub-route (create/edit/detail) to avoid loading ProgramManager table logic
                try {
                    const segs = window.location.pathname.split('/').filter(s=>s);
                    const idx = segs.lastIndexOf('program-donasi');
                    const next = segs[idx+1] || '';
                    if(['create','edit','detail'].includes(next)) {
                        // On form/detail pages the page-specific JS is loaded separately; skip ProgramManager
                        return null;
                    }
                } catch(_){}
                // Add version to bust browser cache when deploying updates
                const { ProgramManager } = await this.#importModule('./managers/ProgramManager.js', { cacheBust: true });
                return ProgramManager;

            case 'dokumentasi':
                // Add version to bust browser cache when deploying updates
                const { DokumentasiManager } = await this.#importModule('./managers/DokumentasiManager.js', { cacheBust: true });
                return DokumentasiManager;

            case 'pengguna':
                const { PenggunaManager } = await this.#importModule('./managers/PenggunaManager.js', { cacheBust: true });
                return PenggunaManager;

            case 'qris':
                const QRISLogManagerModule = await this.#importModule('./managers/QRISLogManager.js');
                return QRISLogManagerModule.default;

            case 'laporan':
                const LaporanManagerModule = await this.#importModule('./managers/LaporanManager.js');
                return LaporanManagerModule.default;

            case 'pengaturan':
                const { PengaturanManager } = await this.#importModule('./managers/PengaturanManager.js', { cacheBust: true });
                return PengaturanManager;

            default:
                return null;
        }
    }

    /**
     * Setup application-level events
     */
    #setupAppEvents() {
        // Handle page visibility
        document.addEventListener('visibilitychange', () => {
            if (document.hidden) {
                this.#handlePageHidden();
            } else {
                this.#handlePageVisible();
            }
        });

        // Handle before unload
        window.addEventListener('beforeunload', () => {
            this.#cleanup();
        });

        // Handle navigation (for SPA behavior if needed)
        window.addEventListener('popstate', () => {
            this.#handleNavigation();
        });

        // Global error handler
        window.addEventListener('error', (event) => {
            this.#handleGlobalError(event.error);
        });

        // Unhandled promise rejection
        window.addEventListener('unhandledrejection', (event) => {
            this.#handleGlobalError(event.reason);
        });

        this.log('📎 App-level event listeners setup');
    }

    /**
     * Handle page hidden
     */
    #handlePageHidden() {
        this.log('👁️ Page hidden');

        if (this.#pageManager && typeof this.#pageManager.onPageHidden === 'function') {
            this.#pageManager.onPageHidden();
        }
    }

    /**
     * Handle page visible
     */
    #handlePageVisible() {
        this.log('👁️ Page visible');

        if (this.#pageManager && typeof this.#pageManager.onPageVisible === 'function') {
            this.#pageManager.onPageVisible();
        }
    }

    /**
     * Handle navigation changes
     */
    async #handleNavigation() {
        this.log('🧭 Navigation detected');

        // Cleanup current page manager
        if (this.#pageManager) {
            await this.#pageManager.destroy();
            this.#pageManager = null;
        }

        // Re-detect page and initialize new manager
        this.#detectCurrentPage();
        await this.#initializePageManager();
    }

    /**
     * Handle global errors
     */
    #handleGlobalError(error) {
        console.error('🚨 Global error:', error);

        // Show error notification if global SSE is available
        if (this.#globalSSE) {
            this.#globalSSE.showToast(
                'Terjadi kesalahan pada sistem. Tim teknis telah diberitahu.',
                'error',
                8000
            );
        }
    }

    /**
     * Get global SSE instance
     */
    getGlobalSSE() {
        return this.#globalSSE;
    }

    /**
     * Get current page manager
     */
    getPageManager() {
        return this.#pageManager;
    }

    /**
     * Get current page
     */
    getCurrentPage() {
        return this.#currentPage;
    }

    /**
     * Cleanup and destroy
     */
    async #cleanup() {
        this.log('🧹 Cleaning up AdminApp...');

        if (this.#pageManager) {
            await this.#pageManager.destroy();
            this.#pageManager = null;
        }

        if (this.#globalSSE) {
            this.#globalSSE.destroy();
            this.#globalSSE = null;
        }

        this.log('✅ AdminApp cleanup completed');
    }

    /**
     * Logging method
     */
    log(...args) {
        console.log('[AdminApp]', ...args);
    }
}

// Initialize app when DOM is ready - ONLY when called via main()
let appInstance = null;
let isInitialized = false;

async function initializeApp() {
    // Prevent double initialization
    if (isInitialized) {
        console.log('[AdminApp] ⚠️ Already initialized, skipping...');
        return appInstance;
    }

    try {
        isInitialized = true;
        appInstance = new AdminApp();
        await appInstance.initialize();

        // Make app instance globally available for debugging
        if (typeof window !== 'undefined') {
            window.AdminApp = appInstance;
        }

        return appInstance;

    } catch (error) {
        isInitialized = false; // Reset on error
        console.error('💥 Failed to initialize admin application:', error);
        throw error;
    }
}

// Export for module usage
export { AdminApp };

// Export main function for layout.php compatibility
export async function main() {
    if (document.readyState === 'loading') {
        return new Promise((resolve) => {
            document.addEventListener('DOMContentLoaded', async () => {
                resolve(await initializeApp());
            });
        });
    } else {
        return await initializeApp();
    }
}
