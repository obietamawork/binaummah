/**
 * Base Manager Class
 * Provides common functionality for all page managers
 */
import { formatIndoDateTime } from '../utils/time.js';
export class BaseManager {
    constructor() {
        this.isInitialized = false;
        this.eventListeners = [];
        this.intervals = [];
        this.timeouts = [];

        // Dynamic BASE URL available to all managers
        this.BASE = (typeof window !== 'undefined' && window.BASE_URL) ? window.BASE_URL : '/';
        // If BASE seems root ('/'), try to auto-detect the app folder from current path.
        // Support projects served as '/project/public_html/...'
        if (typeof window !== 'undefined') {
            try {
                if (!this.BASE || this.BASE === '/') {
                    const path = (window.location && window.location.pathname ? window.location.pathname : '/');
                    const parts = path.split('/').filter(Boolean);
                    if (parts.length > 0) {
                        const idxPublic = parts.indexOf('public_html');
                        if (idxPublic >= 0) {
                            // Include up to and including 'public_html'
                            this.BASE = `/${parts.slice(0, idxPublic + 1).join('/')}/`;
                        } else {
                            this.BASE = `/${parts[0]}/`;
                        }
                    } else {
                        this.BASE = '/';
                    }
                }
                // Ensure trailing slash
                if (!this.BASE.endsWith('/')) this.BASE += '/';
            } catch (e) {
                // Fallback to root on any error
                this.BASE = '/';
            }
        }
        // DOM helpers (compat with managers using this.$ / this.$all)
        try {
            this.$ = (selector, context = null) => {
                try {
                    const ctx = context && context.querySelector ? context : (typeof document !== 'undefined' ? document : null);
                    if (!ctx) return null;
                    return ctx.querySelector(selector);
                } catch (_) { return null; }
            };
            this.$all = (selector, context = null) => {
                try {
                    const ctx = context && context.querySelectorAll ? context : (typeof document !== 'undefined' ? document : null);
                    if (!ctx) return [];
                    return Array.from(ctx.querySelectorAll(selector));
                } catch (_) { return []; }
            };
        } catch (_) {}

        // Debug: log resolved BASE once per instance
        try {
            console.log(`[${this.constructor.name}] Resolved BASE:`, this.BASE);
        } catch (_) {}
    }

    /**
     * Initialize the manager
     */
    async initialize() {
        if (this.isInitialized) {
            console.warn('Manager already initialized');
            return;
        }



        try {
            // Wait for dependencies to be loaded
            await this.waitForDependencies();

            await this.init();
            this.isInitialized = true;
            console.log(`✅ ${this.constructor.name} initialized successfully`);
        } catch (error) {
            console.error(`❌ Error initializing ${this.constructor.name}:`, error);
            throw error;
        }
    }

    /**
     * Wait for required dependencies
     */
    async waitForDependencies() {
        // Wait for SweetAlert2
        while (!window.Swal) {
            await new Promise(resolve => setTimeout(resolve, 100));
        }

        // Add small delay to ensure everything is ready
        await new Promise(resolve => setTimeout(resolve, 200));
    }

    /**
     * Override this method in child classes
     */
    async init() {
        // To be overridden by child classes
    }

    /**
     * Make HTTP request with error handling
     */
    async makeRequest(url, options = {}) {
        try {
            const defaultOptions = {
                method: 'GET',
                credentials: 'same-origin',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            };

            const finalOptions = { ...defaultOptions, ...options };

            // Merge headers properly (default + provided)
            finalOptions.headers = { ...defaultOptions.headers, ...(options.headers || {}) };

            // Authorization header injection (optional, if token exists)
            try {
                const token = this.getAuthToken();
                if (token && !finalOptions.headers['Authorization']) {
                    finalOptions.headers['Authorization'] = `Bearer ${token}`;
                }
            } catch (_) { /* silent */ }

            // CSRF token injection for non-GET methods
            try {
                const method = (finalOptions.method || 'GET').toUpperCase();
                if (method !== 'GET') {
                    // Resolve CSRF token from meta or global
                    const csrfToken = this.getCsrfToken();
                    if (csrfToken && !finalOptions.headers['X-CSRF-Token']) {
                        finalOptions.headers['X-CSRF-Token'] = csrfToken;
                    }
                    // If body is FormData, also append csrf_token field if not present
                    if (typeof FormData !== 'undefined' && finalOptions.body instanceof FormData) {
                        if (csrfToken && !finalOptions.body.has('csrf_token')) {
                            finalOptions.body.append('csrf_token', csrfToken);
                        }
                    }
                }
            } catch (_) { /* silent */ }

            // Detect FormData body: do NOT set Content-Type (let browser set multipart boundary)
            const isFormData = typeof FormData !== 'undefined' && finalOptions.body instanceof FormData;
            if (!isFormData) {
                // Only set default Content-Type for JSON requests when not provided
                if (!finalOptions.headers['Content-Type']) {
                    finalOptions.headers['Content-Type'] = 'application/json';
                }
            } else {
                // Ensure Content-Type is not manually set for FormData
                if (finalOptions.headers['Content-Type']) {
                    delete finalOptions.headers['Content-Type'];
                }
            }

            // Add cache busting for GET requests to prevent stale data
            let finalUrl = url;
            if ((finalOptions.method || 'GET').toUpperCase() === 'GET') {
                const separator = url.includes('?') ? '&' : '?';
                finalUrl += `${separator}_t=${Date.now()}`;
            }

            const response = await fetch(finalUrl, finalOptions);

            const contentType = response.headers.get('content-type') || '';
            const isJson = contentType.includes('application/json');
            const payload = isJson ? await response.json().catch(() => null) : await response.text().catch(() => null);

            if (!response.ok) {
                const err = {
                    status: response.status,
                    code: (payload && (payload.code || payload.error)) || 'HTTP_ERROR',
                    message: (payload && (payload.message || payload.error_description || payload.error)) || `HTTP error ${response.status}`,
                    details: payload || null
                };
                const expected = Array.isArray(options.expectedStatuses) && options.expectedStatuses.includes(response.status);
                if (!expected) {
                    if (response.status >= 500) {
                        this.error('Server error:', err);
                    } else {
                        this.warn('Client error:', err);
                    }
                }
                // If expected error (e.g., 409), don't throw; return payload with markers
                if (expected) {
                    const out = (payload && typeof payload === 'object') ? { ...payload } : { success: false, message: err.message };
                    out.__httpStatus = response.status;
                    out.__expectedError = true;
                    return out;
                }
                throw err;
            }

            return payload;
        } catch (error) {
            const expected = Array.isArray(options.expectedStatuses) && options.expectedStatuses.includes(error?.status);
            if (!expected) {
                this.error('Request failed:', error);
                throw error;
            }
            // For expected errors thrown due to fetch/read issues, return structured object
            return {
                success: false,
                message: error?.message || 'Request failed',
                __httpStatus: error?.status || null,
                __expectedError: true,
                details: error?.details || null
            };
        }
    }

    /**
     * Shorthand alias for makeRequest
     */
    async request(url, options = {}) {
        return await this.makeRequest(url, options);
    }

    /**
     * Convenience helpers around makeRequest
     */
    async get(path, options = {}) {
        const url = /^(https?:)?\//.test(path) ? path : this.api(path);
        return this.makeRequest(url, { ...options, method: 'GET' });
    }

    async postJson(path, body = {}, options = {}) {
        const url = /^(https?:)?\//.test(path) ? path : this.api(path);
        return this.makeRequest(url, { ...options, method: 'POST', body: JSON.stringify(body) });
    }

    async putJson(path, body = {}, options = {}) {
        const url = /^(https?:)?\//.test(path) ? path : this.api(path);
        return this.makeRequest(url, { ...options, method: 'PUT', body: JSON.stringify(body) });
    }

    async postForm(path, formData, options = {}) {
        const url = /^(https?:)?\//.test(path) ? path : this.api(path);
        return this.makeRequest(url, { ...options, method: 'POST', body: formData });
    }

    async del(path, options = {}) {
        const url = /^(https?:)?\//.test(path) ? path : this.api(path);
        return this.makeRequest(url, { ...options, method: 'DELETE' });
    }

    /**
     * Token and CSRF helpers
     */
    getAuthToken() {
        try {
            if (typeof window !== 'undefined') {
                // Try common storages/keys
                const fromLocal = window.localStorage ? (localStorage.getItem('auth_token') || localStorage.getItem('jwt') || localStorage.getItem('token')) : null;
                if (fromLocal) return fromLocal;
                // Try cookie 'token' or 'auth_token'
                if (document && document.cookie) {
                    const m = document.cookie.match(/(?:^|; )(?:auth_token|token)=([^;]+)/);
                    if (m) return decodeURIComponent(m[1]);
                }
            }
        } catch (_) { /* silent */ }
        return null;
    }

    getCsrfToken() {
        try {
            if (typeof document !== 'undefined') {
                const meta = document.querySelector('meta[name="csrf-token"]');
                if (meta) return meta.getAttribute('content') || null;
            }
            if (typeof window !== 'undefined' && window.CSRF_TOKEN) {
                return window.CSRF_TOKEN;
            }
        } catch (_) { /* silent */ }
        return null;
    }

    /**
     * Build root-safe URL from BASE or global assetUrl()
     */
    url(path = '') {
        try {
            const cleanPath = String(path).replace(/^\/+/, '');
            if (typeof window !== 'undefined' && typeof window.assetUrl === 'function') {
                return window.assetUrl(cleanPath);
            }
            const base = (this.BASE || '/').replace(/\/+$/, '');
            return `${base}/${cleanPath}`;
        } catch (_) {
            return `/${String(path).replace(/^\/+/, '')}`;
        }
    }

    /**
     * Build API URL (prefix with 'api/')
     */
    api(path = '') {
        const clean = String(path).replace(/^\/+/, '');
        return this.url(`api/${clean}`);
    }

    /**
     * Add event listener with tracking for cleanup
     */
    addEventListener(element, event, handler, options = {}) {
        if (!element) return;

        element.addEventListener(event, handler, options);
        this.eventListeners.push({ element, event, handler, options });
    }

    /**
     * Set timeout with tracking for cleanup
     */
    setTimeout(callback, delay) {
        const timeoutId = setTimeout(callback, delay);
        this.timeouts.push(timeoutId);
        return timeoutId;
    }

    /**
     * Set interval with tracking for cleanup
     */
    setInterval(callback, delay) {
        const intervalId = setInterval(callback, delay);
        this.intervals.push(intervalId);
        return intervalId;
    }

    /**
     * Show loading state
     */
    showLoading(message = 'Loading...') {
        if (!window.Swal) {
            console.log('⏳', message);
            return;
        }

        Swal.fire({
            title: message,
            allowOutsideClick: false,
            allowEscapeKey: false,
            showConfirmButton: false,
            didOpen: () => {
                Swal.showLoading();
            }
        });
    }

    /**
     * Hide loading state
     */
    hideLoading() {
        if (!window.Swal) {
            console.log('✅ Loading finished');
            return;
        }

        Swal.close();
    }

    /**
     * Show success message
     */
    showSuccess(message, title = 'Berhasil!') {
        if (!window.Swal) {
            console.log('✅', title, message);
            return;
        }

        Swal.fire({
            icon: 'success',
            title: title,
            text: message,
            showConfirmButton: false,
            timer: 3000,
            timerProgressBar: true
        });
    }

    /**
     * Show error message
     */
    showError(message, title = 'Error!') {
        if (!window.Swal) {
            console.error('❌', title, message);
            return;
        }

        Swal.fire({
            icon: 'error',
            title: title,
            text: message,
            confirmButtonColor: '#EF4444'
        });
    }

    /**
     * Show warning message
     */
    showWarning(message, title = 'Peringatan!') {
        if (!window.Swal) {
            console.warn('⚠️', title, message);
            return;
        }

        Swal.fire({
            icon: 'warning',
            title: title,
            text: message,
            confirmButtonColor: '#F59E0B'
        });
    }

    /**
     * Show info message
     */
    showInfo(message, title = 'Info') {
        if (!window.Swal) {
            console.info('ℹ️', title, message);
            return;
        }

        Swal.fire({
            icon: 'info',
            title: title,
            text: message,
            confirmButtonColor: '#3B82F6'
        });
    }

    /**
     * Format date to Indonesian format
     */
    formatDate(dateString) {
        if (!dateString) return '-';

        const date = new Date(dateString);
        return date.toLocaleDateString('id-ID', {
            day: '2-digit',
            month: 'long',
            year: 'numeric'
        });
    }

    /**
     * Format datetime to Indonesian format
     */
    formatDateTime(dateString) {
        if (!dateString) return '-';
        // Normalize common non-ISO formats
        let normalized = String(dateString);
        normalized = normalized.replace(/\b(\d{1,2})\.(\d{2})(?=\D|$)/g, '$1:$2');
        normalized = normalized.replace(/\b(\d{1,2})\.(\d{2})\.(\d{2})\b/g, '$1:$2:$3');

        let date = new Date(normalized);
        if (isNaN(date.getTime())) {
            const isoish = normalized.replace(' ', 'T');
            date = new Date(isoish);
        }
        if (isNaN(date.getTime())) return '-';
        return formatIndoDateTime(date);
    }

    /**
     * Format time HH:mm:ss (Indonesian locale-friendly)
     */
    formatTime(dateString) {
        if (!dateString) return '-';
        let normalized = String(dateString);
        normalized = normalized.replace(/\b(\d{1,2})\.(\d{2})(?=\D|$)/g, '$1:$2');
        normalized = normalized.replace(/\b(\d{1,2})\.(\d{2})\.(\d{2})\b/g, '$1:$2:$3');
        let date = new Date(normalized);
        if (isNaN(date.getTime())) {
            const isoish = normalized.replace(' ', 'T');
            date = new Date(isoish);
        }
        if (isNaN(date.getTime())) return '-';
        return date.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit', second: '2-digit' });
    }

    /**
     * Format currency to Indonesian Rupiah
     */
    formatCurrency(amount) {
        if (!amount && amount !== 0) return 'Rp 0';

        return new Intl.NumberFormat('id-ID', {
            style: 'currency',
            currency: 'IDR',
            minimumFractionDigits: 0,
            maximumFractionDigits: 0
        }).format(amount);
    }

    /**
     * Format file size
     */
    formatFileSize(bytes) {
        if (!bytes) return '0 Bytes';

        const k = 1024;
        const sizes = ['Bytes', 'KB', 'MB', 'GB'];
        const i = Math.floor(Math.log(bytes) / Math.log(k));

        return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
    }

    /**
     * Debounce function
     */
    debounce(func, wait) {
        let timeout;
        return function executedFunction(...args) {
            const later = () => {
                clearTimeout(timeout);
                func(...args);
            };
            clearTimeout(timeout);
            timeout = setTimeout(later, wait);
        };
    }

    /**
     * Throttle function
     */
    throttle(func, limit) {
        let inThrottle;
        return function(...args) {
            if (!inThrottle) {
                func.apply(this, args);
                inThrottle = true;
                setTimeout(() => inThrottle = false, limit);
            }
        };
    }

    /**
     * Clean up resources
     */
    destroy() {
        // Remove event listeners
        this.eventListeners.forEach(({ element, event, handler, options }) => {
            element.removeEventListener(event, handler, options);
        });

        // Clear timeouts
        this.timeouts.forEach(timeoutId => clearTimeout(timeoutId));

        // Clear intervals
        this.intervals.forEach(intervalId => clearInterval(intervalId));

        // Reset arrays
        this.eventListeners = [];
        this.timeouts = [];
        this.intervals = [];

        this.isInitialized = false;
        console.log(`🧹 ${this.constructor.name} cleaned up`);
    }

    /**
     * Show toast notification
     */
    showToast(type, message, title = null, duration = 5000) {
        if (window.toastManager && typeof window.toastManager.show === 'function') {
            window.toastManager.show(type, message, duration, { title });
        } else {
            // Fallback to console if toastManager not available
            const prefix = type === 'error' ? '❌' : type === 'success' ? '✅' : 'ℹ️';
            console.log(`${prefix} ${title ? `${title}: ` : ''}${message}`);
        }
    }

    /**
     * Log with class name prefix
     */
    log(...args) {
        console.log(`[${this.constructor.name}]`, ...args);
    }

    /**
     * Error log with class name prefix
     */
    error(...args) {
        console.error(`[${this.constructor.name}]`, ...args);
    }

    /**
     * Warn log with class name prefix
     */
    warn(...args) {
        console.warn(`[${this.constructor.name}]`, ...args);
    }
}
