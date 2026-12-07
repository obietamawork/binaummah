/**
 * QRIS SSE Manager - Server-Sent Events for Real-time QRIS transaction updates
 * Provides real-time updates for QRIS transaction logs
 */

import { SSEManager } from '../core/SSEManager.js';

export class QRISSSEManager {
    #listeners = new Map();
    #isConnected = false;
    #sse = null; // SSEManager instance
    #endpoint = 'qris.php'; // relative to api/sse

    constructor() {
        this.#sse = new SSEManager('QRIS');
        this.log('🔧 QRISSSEManager initialized with SSEManager');
    }

    /**
     * Connect to QRIS SSE stream
     */
    async connect() {
        if (this.#isConnected) {
            this.warn('Already connected to QRIS SSE');
            return;
        }

        try {
            this.log('🔌 Connecting to QRIS SSE stream via SSEManager...');

            await this.#sse.connect(this.#endpoint, {
                onOpen: () => {
                    this.#isConnected = true;
                    this.log('✅ Connected to QRIS SSE stream');
                    this.#triggerEvent('connected', { timestamp: Date.now() });
                },
                onError: (error) => {
                    this.error('❌ QRIS SSE connection error:', error);
                    this.#isConnected = false;
                },
                // Map backend custom events to internal events
                onQris_transaction_new: (data) => {
                    this.log('📊 New QRIS transaction:', data);
                    this.#triggerEvent('transaction_new', data);
                },
                onQris_transaction_updated: (data) => {
                    this.log('🔄 QRIS transaction updated:', data);
                    this.#triggerEvent('transaction_updated', data);
                },
                onQris_payment_confirmed: (data) => {
                    this.log('✅ QRIS payment confirmed:', data);
                    this.#triggerEvent('payment_confirmed', data);
                },
                onQris_payment_failed: (data) => {
                    this.log('❌ QRIS payment failed:', data);
                    this.#triggerEvent('payment_failed', data);
                },
                onQris_stats_update: (data) => {
                    this.log('📈 QRIS stats updated:', data);
                    this.#triggerEvent('stats_updated', data);
                },
                onQris_notification: (data) => {
                    this.log('🔔 QRIS notification:', data);
                    this.#triggerEvent('notification', data);
                },
                onHeartbeat: (data) => {
                    this.log('💓 Heartbeat received:', data);
                }
            });

        } catch (error) {
            this.error('❌ Failed to connect to QRIS SSE:', error);
        }
    }

    /**
     * Setup message handlers for different event types
     */
    #setupMessageHandlers() {
        // No-op: handlers are registered through SSEManager in connect()
    }

    /**
     * Subscribe to QRIS events
     */
    subscribe(eventType, callback) {
        if (!this.#listeners.has(eventType)) {
            this.#listeners.set(eventType, new Set());
        }
        this.#listeners.get(eventType).add(callback);
        this.log(`📡 Subscribed to QRIS event: ${eventType}`);
    }

    /**
     * Unsubscribe from QRIS events
     */
    unsubscribe(eventType, callback) {
        if (this.#listeners.has(eventType)) {
            this.#listeners.get(eventType).delete(callback);
        }
    }

    /**
     * Trigger event to all listeners
     */
    #triggerEvent(eventType, data) {
        if (this.#listeners.has(eventType)) {
            this.#listeners.get(eventType).forEach(callback => {
                try {
                    callback(data);
                } catch (error) {
                    this.error(`Error in QRIS event callback for ${eventType}:`, error);
                }
            });
        }
    }

    /**
     * Parse event data
     */
    #parseEventData(data) {
        try {
            return JSON.parse(data);
        } catch (error) {
            this.error('Failed to parse QRIS event data:', error);
            return { raw: data };
        }
    }

    /**
     * Handle reconnection logic
     */
    #handleReconnect() {
        // Reconnection is handled by SSEManager
    }

    /**
     * Disconnect from QRIS SSE
     */
    disconnect() {
        try {
            this.#sse?.disconnect(this.#endpoint);
        } finally {
            this.#isConnected = false;
            this.#listeners.clear();
            this.log('🔌 Disconnected from QRIS SSE');
        }
    }

    /**
     * Get connection status
     */
    get isConnected() {
        return this.#isConnected;
    }

    /**
     * Logging utilities
     */
    log(...args) {
        console.log('[QRISSSEManager]', ...args);
    }

    warn(...args) {
        console.warn('[QRISSSEManager]', ...args);
    }

    error(...args) {
        console.error('[QRISSSEManager]', ...args);
    }
}

export default QRISSSEManager;
