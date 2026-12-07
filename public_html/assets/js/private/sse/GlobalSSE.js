/**
 * GlobalSSE - Handles global toast notifications across all pages
 * Shows donation notifications and system-wide alerts
 * Automatically initialized in layout.php
 */

import { SSEManager } from '../core/SSEManager.js';
import { ToastManager } from '../components/ToastManager.js';

export class GlobalSSE {
    #sse = null;
    #toast = null;
    #isActive = false;
    #wasDisconnected = false;
    #reconnectAttempts = 0;
    #lastHeartbeat = 0;
    #nextSoundPlayableAt = 0;
    #audioPrimed = false;

    constructor() {
        this.moduleName = 'GlobalSSE';
        const base = (typeof window !== 'undefined' && window.BASE_URL) ? window.BASE_URL : '/';
        this.config = {
            endpoint: 'global.php',
            toastDuration: 6000,
            maxToasts: 3,
            soundEnabled: true,
            soundIntervalMs: 1000,
            sounds: {
                success: base + 'assets/sounds/success-notification.mp3',
                pending: base + 'assets/sounds/pending-notification.mp3'
            },
            // Development mode: disable SSE to prevent 404 errors
            developmentMode: false, // Set to false for production
            // Production mode: enable SSE with proper endpoints
            productionMode: true, // Set to true for production
            // Auto reconnect settings
            autoReconnect: true,
            reconnectDelay: 5000,
            maxReconnectAttempts: 3
        };

        this.log('🔧 GlobalSSE initialized');
    }

    /**
     * Initialize global SSE connection
     */
    async initialize() {
        if (this.#isActive) {
            this.warn('GlobalSSE already initialized');
            return;
        }

        try {
            this.log('🚀 Initializing GlobalSSE...');

            // Initialize toast manager
            this.#toast = new ToastManager();
            // Prime audio after a user gesture to satisfy autoplay policies
            this.#setupAudioUnlock();

            // Skip SSE in development mode
            if (this.config.developmentMode) {
                this.log('🔧 Development mode: SSE disabled');
                this.#isActive = true;
                this.log('✅ GlobalSSE initialized successfully (dev mode)');
                return;
            }

            // Connect SSE using SSEManager handlers API
            this.#sse = new SSEManager('Global');
            await this.#sse.connect(this.config.endpoint, {
                onOpen: () => this.#handleConnectionOpen(),
                onError: (error) => this.#handleError(error),
                onMessage: (data) => this.#handleGenericMessage(data),
                // Custom server-sent event names
                onConnected: (data) => {
                    this.log('🌐 Global SSE connected:', data);
                    this.#reconnectAttempts = 0;
                    // Suppress connection toasts per requirement
                },
                onDebug: (data) => {
                    // Surface server debug info in console to help diagnose verification updates
                    this.log('🧪 Debug event:', data);
                },
                onToast_notification: (data) => this.#handleToastNotification(data),
                onHeartbeat: (data) => this.#handleHeartbeat(data),
                // Only allow donation notifications through the unified toast channel
                // Other custom events are ignored to reduce noise
            });

            this.#isActive = true;
            this.log('✅ GlobalSSE initialized successfully');

        } catch (error) {
            this.error('❌ Failed to initialize GlobalSSE:', error);
            throw error;
        }
    }

    /**
     * Initialize SSE connection for production
     */
    // Removed obsolete #initializeSSEConnection. Connection is established in initialize() using handlers.

    /**
     * Handle toast notification from SSE
     */
    #handleToastNotification(data) {
        try {
            const { type, level, title, message, duration, sound, persistent, action, status } = data;

            // Filter: only donation success or pending verification
            const isDonation = type === 'donation';
            const isSuccess = status === 'berhasil' || level === 'success';
            const isPending = status === 'menunggu' || level === 'warning';
            if (!isDonation || !(isSuccess || isPending)) {
                this.log('🔇 Suppressed toast:', data);
                return;
            }

            this.#toast.show(message, level, duration || this.config.toastDuration, {
                title,
                action,
                persistent,
                sound: false, // we'll handle sound manually with throttling
                dismissible: !persistent
            });

            this.log(`📢 Toast notification (${type}):`, message);

            // Play appropriate sound with throttling (1s spacing)
            if (this.config.soundEnabled) {
                const soundType = isSuccess ? 'success' : 'pending';
                this.#playDonationSound(soundType);
            }

            // Dispatch custom event for other components
            this.#dispatchCustomEvent('global-notification', data);

        } catch (error) {
            this.error('Failed to handle toast notification:', error);
        }
    }

    /**
     * Handle heartbeat
     */
    #handleHeartbeat(data) {
        // Update connection status if needed
        this.#lastHeartbeat = Date.now();
    }

    /**
     * Handle SSE error
     */
    #handleSSEError(error) {
        this.error('SSE Error:', error);

        if (this.config.autoReconnect && this.#reconnectAttempts < this.config.maxReconnectAttempts) {
            this.#reconnectAttempts++;
            this.log(`🔄 Attempting reconnection ${this.#reconnectAttempts}/${this.config.maxReconnectAttempts}...`);

            setTimeout(() => {
                this.#sse?.reconnect();
            }, this.config.reconnectDelay);
        } else {
            this.#showConnectionToast('error');
        }
    }

    /**
     * Handle SSE disconnect
     */
    #handleSSEDisconnect() {
        this.#showConnectionToast('warning');
    }

    /**
     * Show connection status toast
     */
    #showConnectionToast(status) {
        const messages = {
            'success': {
                title: '🌐 Terhubung',
                message: 'Koneksi real-time aktif. Anda akan menerima notifikasi terbaru.',
                level: 'success'
            },
            'warning': {
                title: '⚠️ Koneksi Terputus',
                message: 'Koneksi real-time terputus. Mencoba menyambung kembali...',
                level: 'warning'
            },
            'error': {
                title: '❌ Gagal Terhubung',
                message: 'Tidak dapat terhubung ke server notifikasi. Silakan refresh halaman.',
                level: 'error'
            }
        };

        const notification = messages[status];
        if (notification) {
            this.#toast.show(notification.message, notification.level, 4000, {
                title: notification.title,
                dismissible: true
            });
        }
    }

    /**
     * Handle new donation notification
     */
    #handleDonasiMasuk(data) {
        const { nama, nominal, program, metode, waktu } = data;

        // Create notification message
        const message = this.#createDonasiMessage(nama, nominal, program);

        // Show toast notification
        this.#toast.show(message, 'donation', this.config.toastDuration);

        // Play donation sound (success by default, pending if status provided)
        if (this.config.soundEnabled) {
            const kind = (data && data.status === 'menunggu') ? 'pending' : 'success';
            this.#playDonationSound(kind);
        }

        // Log for debugging
        this.log('💰 New donation notification:', { nama, nominal, program });

        // Trigger custom event for other components
        this.#dispatchCustomEvent('donation-received', data);
    }

    /**
     * Create formatted donation message
     */
    #createDonasiMessage(nama, nominal, program) {
        const formattedAmount = this.#formatCurrency(nominal);
        const shortName = this.#shortenName(nama);

        if (program) {
            return `💰 Donasi baru dari <strong>${shortName}</strong> sebesar <strong>${formattedAmount}</strong> untuk program <em>${program}</em>`;
        } else {
            return `💰 Donasi baru dari <strong>${shortName}</strong> sebesar <strong>${formattedAmount}</strong>`;
        }
    }

    /**
     * Handle system alerts
     */
    #handleSystemAlert(data) {
        const { level, message, title, action } = data;

        this.#toast.show(message, level, 8000, {
            title,
            action,
            dismissible: true,
            icon: this.#getAlertIcon(level)
        });

        this.log(`📢 System alert (${level}):`, message);
        this.#dispatchCustomEvent('system-alert', data);
    }

    /**
     * Handle maintenance mode notifications
     */
    #handleMaintenanceMode(data) {
        const { scheduled, duration, message } = data;

        const maintenanceMessage = scheduled
            ? `🔧 Maintenance dijadwalkan dalam ${duration}. ${message}`
            : `🔧 Sistem sedang dalam maintenance. ${message}`;

        this.#toast.show(maintenanceMessage, 'warning', 10000, {
            persistent: !scheduled,
            title: 'Maintenance Notice'
        });

        this.log('🔧 Maintenance notification:', data);
        this.#dispatchCustomEvent('maintenance-mode', data);
    }

    /**
     * Handle emergency alerts
     */
    #handleEmergencyAlert(data) {
        const { message, level, requireAck } = data;

        this.#toast.show(message, 'error', requireAck ? 0 : 15000, {
            persistent: requireAck,
            title: '🚨 Emergency Alert',
            requireConfirmation: requireAck,
            sound: true
        });

        this.error('🚨 Emergency alert:', message);
        this.#dispatchCustomEvent('emergency-alert', data);
    }

    /**
     * Handle connection established
     */
    #handleConnectionOpen() {
        this.log('🟢 Global SSE connection established');

        // Show subtle connection restored notification if reconnecting
        // Suppressed per requirement
        this.#wasDisconnected = false;
    }

    /**
     * Handle connection errors
     */
    #handleError(error) {
        this.error('🔴 Global SSE error:', error);
        this.#wasDisconnected = true;
        // Suppress connection error toasts per requirement
    }

    /**
     * Handle generic messages
     */
    #handleGenericMessage(data) {
        this.log('📨 Generic message received:', data);
        // Suppress generic message toasts
    }

    /**
     * Play notification sound
     */
    #playDonationSound(kind) {
        try {
            if (typeof Audio === 'undefined') return;

            const src = this.config.sounds[kind];
            if (!src) return;

            const now = Date.now();
            const earliest = this.#nextSoundPlayableAt || 0;
            const delay = Math.max(0, earliest - now);

            setTimeout(() => {
                try {
                    const audio = new Audio(src);
                    audio.volume = 0.6;
                    audio.play().catch(e => this.log('Audio play blocked:', e.message));
                } catch (err) {
                    this.log('Failed to init audio:', err);
                }
            }, delay);

            // Schedule next playable time 1s after this scheduled play
            this.#nextSoundPlayableAt = now + delay + this.config.soundIntervalMs;
        } catch (error) {
            this.log('Failed to play donation sound:', error);
        }
    }

    /**
     * Attempt to unlock audio on first user interaction
     */
    #setupAudioUnlock() {
        const unlock = () => {
            try {
                if (this.#audioPrimed || typeof Audio === 'undefined') return;
                const a = new Audio();
                a.muted = true;
                const p = a.play();
                if (p && typeof p.then === 'function') {
                    p.then(() => {
                        a.pause();
                        this.#audioPrimed = true;
                        this.log('🔊 Audio unlocked');
                    }).catch(() => {
                        // Ignore; will try again on next interaction
                    });
                }
            } catch (_) { /* noop */ }
        };

        window.addEventListener('click', unlock, { once: true, capture: true });
        window.addEventListener('keydown', unlock, { once: true, capture: true });
        window.addEventListener('touchstart', unlock, { once: true, capture: true });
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
     * Shorten name for display
     */
    #shortenName(name, maxLength = 20) {
        if (name.length <= maxLength) return name;

        const words = name.split(' ');
        if (words.length > 1) {
            return words[0] + ' ' + words[words.length - 1].charAt(0) + '.';
        }

        return name.substring(0, maxLength - 3) + '...';
    }

    /**
     * Get alert icon based on level
     */
    #getAlertIcon(level) {
        const icons = {
            info: 'ℹ️',
            success: '✅',
            warning: '⚠️',
            error: '❌',
            emergency: '🚨'
        };

        return icons[level] || icons.info;
    }

    /**
     * Dispatch custom events
     */
    #dispatchCustomEvent(type, data) {
        const event = new CustomEvent(`global-sse:${type}`, {
            detail: data,
            bubbles: true
        });

        document.dispatchEvent(event);
    }

    /**
     * Public method to manually show toast
     */
    showToast(message, type = 'info', duration = 5000, options = {}) {
        if (this.#toast) {
            this.#toast.show(message, type, duration, options);
        }
    }

    /**
     * Public method to test notifications
     */
    testNotification() {
        this.#handleDonasiMasuk({
            nama: 'Test User',
            nominal: 500000,
            program: 'Test Program',
            metode: 'Transfer Bank',
            waktu: new Date().toISOString()
        });
    }

    /**
     * Enable/disable sound
     */
    toggleSound(enabled = null) {
        if (enabled !== null) {
            this.config.soundEnabled = enabled;
        } else {
            this.config.soundEnabled = !this.config.soundEnabled;
        }

        this.log(`🔊 Sound notifications ${this.config.soundEnabled ? 'enabled' : 'disabled'}`);
        return this.config.soundEnabled;
    }

    /**
     * Get connection status
     */
    getStatus() {
        if (!this.#sse) {
            return { connected: false, active: false };
        }

        return {
            connected: this.#sse.getConnectionStatus(this.config.endpoint).connected,
            active: this.#isActive,
            soundEnabled: this.config.soundEnabled
        };
    }

    /**
     * Destroy and cleanup
     */
    destroy() {
        this.log('🧹 Destroying GlobalSSE...');

        if (this.#sse) {
            this.#sse.destroy();
            this.#sse = null;
        }

        if (this.#toast) {
            this.#toast.destroy();
            this.#toast = null;
        }

        this.#isActive = false;
        this.log('✅ GlobalSSE destroyed');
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
