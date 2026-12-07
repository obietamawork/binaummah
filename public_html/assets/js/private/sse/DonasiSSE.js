/**
 * DonasiSSE - Server-Sent Events for Donasi real-time updates
 * Di-refactor untuk menggunakan SSEManager dengan endpoint relatif
 */

import { SSEManager } from '../core/SSEManager.js';

export class DonasiSSE {
    #sse = null;
    #isDevelopment = false; // Set ke true hanya untuk demo lokal
    #demoInterval = null;
    #isConnected = false;
    #eventCache = new Map(); // Cache untuk deduplikasi event
    #endpoint = null; // absolute endpoint used for SSE

    constructor() {
        this.moduleName = 'DonasiSSE';
        this.#sse = new SSEManager(this.moduleName);
        this.log('🔧 DonasiSSE initialized');
    }

    /**
     * Mulai koneksi SSE
     */
    start() {
        // Guard: prevent multiple connections
        if (this.#isConnected) {
            this.log('⚠️ DonasiSSE already connected, skipping start()');
            return;
        }

        if (this.#isDevelopment) {
            this.log('🎭 Starting DonasiSSE in DEVELOPMENT mode (demo data)');
            this.#startDemoMode();
            return;
        }

        this.log('🚀 Starting DonasiSSE in PRODUCTION mode');
        this.#isConnected = true;

        // Bangun endpoint absolut yang sadar BASE_URL/assetUrl agar tidak 404 di subfolder
        let absoluteEndpoint = '/api/sse/donasi.php';
        try {
            if (typeof window !== 'undefined' && typeof window.assetUrl === 'function') {
                absoluteEndpoint = window.assetUrl('api/sse/donasi.php');
            } else if (typeof window !== 'undefined' && window.BASE_URL) {
                const b = String(window.BASE_URL).replace(/\/+$/, '');
                absoluteEndpoint = b + '/api/sse/donasi.php';
            }
        } catch (_) { /* ignore */ }
        this.#endpoint = absoluteEndpoint;

        // Setup handlers untuk SSEManager - diberikan saat connect()
        const handlers = {
            onOpen: (event) => {
                this.log('🔌 SSE Connected:', event);
            },
            onError: (event) => {
                this.log('❌ SSE Error:', event);
            },
            onMessage: (data, event) => {
                this.log('📨 SSE Message received:', data);
                this.#handleSSEMessage(data);
            },
            // Event-specific handlers
            connection: (data) => {
                this.log('🔌 SSE Connected:', data);
            },
            heartbeat: (data) => {
                this.log('💓 Heartbeat received:', data.timestamp);
            },
            donation_received: (data) => {
                this.log('💰 New donation received:', data);
                this.#handleDonationReceived(data);
            },
            donation_verified: (data) => {
                this.log('✅ Donation verified:', data);
                this.#handleDonationVerified(data);
            },
            donation_stats_update: (data) => {
                this.log('📊 Stats update:', data);
                this.#handleStatsUpdate(data);
            }
        };

        // Mulai koneksi ke endpoint donasi SSE dengan handlers
        this.#sse.connect(this.#endpoint, handlers);
    }

    /**
     * Start demo mode for development
     */
    #startDemoMode() {
        this.log('🎭 Starting demo mode...');
        this.#isConnected = true;
        this.#startDemoEvents();
    }

    /**
     * Start demo events for development
     */
    #startDemoEvents() {
        this.log('🎭 Demo events started, updating every 15s');

        // Generate demo events every 15 seconds
        this.#demoInterval = setInterval(() => {
            this.#generateDemoEvent();
        }, 15000);

        // Generate initial event after 2 seconds
        setTimeout(() => {
            this.#generateDemoEvent();
        }, 2000);
    }

    /**
     * Generate demo SSE events
     */
    #generateDemoEvent() {
        const eventTypes = [
            'donation_stats_update',
            'donation_received',
            'donation_verified'
        ];

        const randomType = eventTypes[Math.floor(Math.random() * eventTypes.length)];
        let demoData;

        switch (randomType) {
            case 'donation_stats_update':
                demoData = this.#generateDemoStatsUpdate();
                break;
            case 'donation_received':
                demoData = this.#generateDemoDonationReceived();
                break;
            case 'donation_verified':
                demoData = this.#generateDemoDonationVerified();
                break;
        }

        this.log(`🎭 Demo SSE event: ${randomType}`, demoData);
        this.#handleSSEEvent({ type: randomType, data: demoData });
    }

    /**
     * Generate demo stats update
     */
    #generateDemoStatsUpdate() {
        return {
            timestamp: Date.now(),
            stats: {
                totalDonasi: Math.floor(Math.random() * 500000000) + 100000000, // 100M - 600M
                totalDonatur: Math.floor(Math.random() * 5000) + 1000, // 1K - 6K
                totalTransaksi: Math.floor(Math.random() * 10000) + 2000, // 2K - 12K
                rataRataDonasi: Math.floor(Math.random() * 500000) + 50000, // 50K - 550K
                donasiHariIni: Math.floor(Math.random() * 50000000) + 1000000, // 1M - 51M
                donaturBaru: Math.floor(Math.random() * 100) + 10 // 10 - 110
            }
        };
    }

    /**
     * Generate demo donation received
     */
    #generateDemoDonationReceived() {
        const names = ['Ahmad Rizki', 'Siti Nurhaliza', 'Budi Santoso', 'Fatimah Az-Zahra', 'Muhammad Fadil'];
        const programs = ['Infaq Umum', 'Bantuan Pendidikan', 'Bantuan Kesehatan', 'Program Ramadhan', 'Wakaf Produktif'];

        return {
            timestamp: Date.now(),
            donation: {
                id: Math.floor(Math.random() * 10000) + 1000,
                nama: names[Math.floor(Math.random() * names.length)],
                nominal: Math.floor(Math.random() * 5000000) + 100000, // 100K - 5.1M
                program: programs[Math.floor(Math.random() * programs.length)],
                metode_pembayaran: ['Transfer Bank', 'QRIS', 'Tunai'][Math.floor(Math.random() * 3)],
                status: 'pending'
            }
        };
    }

    /**
     * Generate demo donation verified
     */
    #generateDemoDonationVerified() {
        return {
            timestamp: Date.now(),
            donation: {
                id: Math.floor(Math.random() * 10000) + 1000,
                status: 'verified',
                verified_at: new Date().toISOString(),
                verified_by: 'Admin'
            }
        };
    }

    /**
     * Handle SSE message from SSEManager
     */
    #handleSSEMessage(data) {
        // Handle different message formats
        if (data.type) {
            // Handle typed messages
            this.#handleSSEEvent(data);
        } else {
            // Handle direct data
            this.log('📨 Direct SSE data received:', data);
        }
    }

    /**
     * Handle SSE event
     */
    #handleSSEEvent(eventData) {
        const { type, data } = eventData;

        switch (type) {
            case 'donation_stats_update':
                this.#handleStatsUpdate(data);
                break;
            case 'donation_received':
                this.#handleDonationReceived(data);
                break;
            case 'donation_verified':
                this.#handleDonationVerified(data);
                break;
            default:
                this.log('Unknown SSE event type:', type);
        }
    }

    /**
     * Handle stats update
     */
    #handleStatsUpdate(data) {
        this.log('📊 Stats update received:', data);

        // Dispatch custom event for DonasiManager to handle
        document.dispatchEvent(new CustomEvent('donasi-sse:stats-update', {
            detail: data.stats
        }));
    }

    /**
     * Check if event is duplicate (within 30 seconds)
     */
    #isDuplicateEvent(eventType, donationId) {
        const eventKey = `${eventType}_${donationId}`;
        const now = Date.now();
        const lastSeen = this.#eventCache.get(eventKey);
        
        if (lastSeen && (now - lastSeen) < 30000) { // 30 seconds window
            return true;
        }
        
        this.#eventCache.set(eventKey, now);
        
        // Clean old entries (older than 5 minutes)
        for (const [key, timestamp] of this.#eventCache.entries()) {
            if (now - timestamp > 300000) {
                this.#eventCache.delete(key);
            }
        }
        
        return false;
    }

    /**
     * Handle new donation
     */
    #handleDonationReceived(data) {
        this.log('💰 New donation received:', data);

        const donation = data.donation;
        const donationId = donation.id || donation.ref || 'unknown';
        
        // Check for duplicate events
        if (this.#isDuplicateEvent('donation_received', donationId)) {
            this.log('⚠️ Duplicate donation_received event ignored for ID:', donationId);
            return;
        }

        // Dispatch custom event for DonasiManager to handle
        document.dispatchEvent(new CustomEvent('donasi-sse:donation-received', {
            detail: donation
        }));

        // Show toast notification
        const formattedAmount = new Intl.NumberFormat('id-ID', {
            style: 'currency',
            currency: 'IDR',
            minimumFractionDigits: 0
        }).format(donation.nominal);

        if (window.toastManager) {
            window.toastManager.show(
                'success',
                `💰 Donasi baru dari <strong>${donation.nama}</strong> sebesar <strong>${formattedAmount}</strong> untuk program <em>${donation.program}</em>`,
                { duration: 6000 }
            );
        }
    }

    /**
     * Handle donation verification
     */
    #handleDonationVerified(data) {
        this.log('✅ Donation verified:', data);

        const donation = data.donation;
        const donationId = donation.id || donation.ref || 'unknown';
        
        // Check for duplicate events
        if (this.#isDuplicateEvent('donation_verified', donationId)) {
            this.log('⚠️ Duplicate donation_verified event ignored for ID:', donationId);
            return;
        }

        // Dispatch custom event for DonasiManager to handle
        document.dispatchEvent(new CustomEvent('donasi-sse:donation-verified', {
            detail: donation
        }));

        // Show toast notification
        if (window.toastManager) {
            window.toastManager.show(
                'info',
                `✅ Donasi ID #${donationId} telah diverifikasi`,
                { duration: 4000 }
            );
        }
    }

    /**
     * Stop SSE connection
     */
    stop() {
        this.log('🛑 Stopping DonasiSSE...');

        if (this.#demoInterval) {
            clearInterval(this.#demoInterval);
            this.#demoInterval = null;
        }

        try {
            const key = this.#endpoint || 'donasi.php';
            this.#sse?.disconnect(key);
        } catch (_) { /* ignore */ }

        this.#isConnected = false;
        this.#eventCache.clear();
        this.log('🛑 DonasiSSE stopped');
    }

    /**
     * Cek status koneksi (opsional)
     */
    isConnected() {
        const key = this.#endpoint || 'donasi.php';
        const st = this.#sse?.getConnectionStatus(key);
        return st?.connected === true;
    }

    /**
     * Log with prefix
     */
    log(...args) {
        console.log('[DonasiSSE]', ...args);
    }

    /**
     * Error log with prefix
     */
    error(...args) {
        console.error('[DonasiSSE]', ...args);
    }
}
