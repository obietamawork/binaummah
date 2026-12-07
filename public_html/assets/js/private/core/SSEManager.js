/**
 * SSEManager - Modern Server-Sent Events manager with ES6+ features
 * Handles connection management, retry logic, and error handling
 * Provides automatic reconnection and proper cleanup
 */

export class SSEManager {
    #connections = new Map();
    #reconnectAttempts = new Map();
    #isOnline = navigator.onLine;

    constructor(moduleName = 'SSE') {
        this.moduleName = moduleName;
        const base = (typeof window !== 'undefined' && window.BASE_URL) ? window.BASE_URL : '/';
        this.config = {
            baseUrl: base + 'api/sse',
            maxRetries: 3,
            retryDelay: 2000,
            retryMultiplier: 1.5,
            timeout: 30000,
            heartbeatInterval: 25000
        };

        this.#setupNetworkListeners();
        this.log('🔧 SSEManager initialized');
    }

    /**
     * Connect to SSE endpoint with handlers
     */
    async connect(endpoint, handlers = {}) {
        const fullEndpoint = this.#normalizeEndpoint(endpoint);

        if (this.#connections.has(fullEndpoint)) {
            this.warn(`Already connected to ${fullEndpoint}`);
            return this.#connections.get(fullEndpoint);
        }

        if (!this.#isOnline) {
            this.warn('Device is offline, connection will be attempted when online');
            return null;
        }

        try {
            this.log(`🔌 Connecting to SSE endpoint: ${fullEndpoint}`);

            const connection = await this.#createConnection(fullEndpoint, handlers);
            this.#connections.set(fullEndpoint, connection);
            this.#reconnectAttempts.set(fullEndpoint, 0);

            this.log(`✅ Connected to ${fullEndpoint}`);
            return connection;

        } catch (error) {
            this.error(`❌ Failed to connect to ${fullEndpoint}:`, error);
            throw error;
        }
    }

    /**
     * Disconnect from specific endpoint
     */
    disconnect(endpoint) {
        const fullEndpoint = this.#normalizeEndpoint(endpoint);
        const connection = this.#connections.get(fullEndpoint);

        if (!connection) {
            this.warn(`No connection found for ${fullEndpoint}`);
            return;
        }

        this.log(`🔌 Disconnecting from ${fullEndpoint}`);

        // Clear heartbeat
        if (connection.heartbeatTimer) {
            clearInterval(connection.heartbeatTimer);
        }

        // Close EventSource
        if (connection.eventSource && connection.eventSource.readyState !== EventSource.CLOSED) {
            connection.eventSource.close();
        }

        // Cleanup
        this.#connections.delete(fullEndpoint);
        this.#reconnectAttempts.delete(fullEndpoint);

        this.log(`✅ Disconnected from ${fullEndpoint}`);
    }

    /**
     * Disconnect all connections
     */
    disconnectAll() {
        this.log('🔌 Disconnecting all SSE connections...');

        for (const endpoint of this.#connections.keys()) {
            this.disconnect(endpoint);
        }

        this.log('✅ All SSE connections disconnected');
    }

    /**
     * Get connection status
     */
    getConnectionStatus(endpoint) {
        const fullEndpoint = this.#normalizeEndpoint(endpoint);
        const connection = this.#connections.get(fullEndpoint);

        if (!connection) {
            return { connected: false, state: 'disconnected' };
        }

        return {
            connected: connection.eventSource.readyState === EventSource.OPEN,
            state: this.#getReadyStateText(connection.eventSource.readyState),
            attempts: this.#reconnectAttempts.get(fullEndpoint) || 0,
            endpoint: fullEndpoint
        };
    }

    /**
     * Create SSE connection with proper error handling
     */
    async #createConnection(endpoint, handlers) {
        return new Promise((resolve, reject) => {
            const eventSource = new EventSource(endpoint, {
                withCredentials: true
            });

            const connection = {
                eventSource,
                handlers: new Map(),
                heartbeatTimer: null,
                endpoint
            };

            // Prepare timeout guard
            const timeoutId = setTimeout(() => {
                if (eventSource.readyState === EventSource.CONNECTING) {
                    try { eventSource.close(); } catch(_) {}
                    reject(new Error(`SSE connection timeout: ${endpoint}`));
                }
            }, this.config.timeout);

            // Setup event handlers (custom and base)
            this.#setupConnectionHandlers(connection, handlers);

            // Base connection events (single assignment)
            eventSource.onopen = (event) => {
                clearTimeout(timeoutId);
                this.log(`🟢 SSE connection opened: ${endpoint}`);
                this.#resetReconnectAttempts(endpoint);
                this.#startHeartbeat(connection);

                // Support both onOpen and open callbacks
                if (typeof handlers.onOpen === 'function') handlers.onOpen(event);
                if (typeof handlers.open === 'function') handlers.open(event);

                resolve(connection);
            };

            eventSource.onerror = (event) => {
                this.error(`🔴 SSE connection error: ${endpoint}`, event);

                // Support both onError and error callbacks
                if (typeof handlers.onError === 'function') handlers.onError(event);
                if (typeof handlers.error === 'function') handlers.error(event);

                // Attempt reconnection if not manually closed
                if (eventSource.readyState === EventSource.CLOSED) {
                    this.#attemptReconnection(endpoint, handlers);
                }
            };
        });
    }

    /**
     * Setup connection-specific event handlers
     */
    #setupConnectionHandlers(connection, handlers) {
        const { eventSource } = connection;

        // Default message handler (unnamed events)
        eventSource.onmessage = (event) => {
            try {
                const data = JSON.parse(event.data);
                // Route if typed payload else pass to callbacks
                this.#routeMessage(connection, data, handlers);
                if (typeof handlers.onMessage === 'function') handlers.onMessage(data, event);
                if (typeof handlers.message === 'function') handlers.message(event);
            } catch (error) {
                this.error('Failed to parse SSE message:', error, event.data);
            }
        };

        // Register custom event handlers
        Object.entries(handlers).forEach(([key, fn]) => {
            if (typeof fn !== 'function') return;

            // Skip base callbacks handled elsewhere
            const lower = key.toLowerCase();
            if (['onopen','open','onerror','error','onmessage','message'].includes(lower)) return;

            // Accept both on<Event> and raw event name
            const eventName = key.startsWith('on') ? key.slice(2).toLowerCase() : key.toLowerCase();
            eventSource.addEventListener(eventName, (event) => {
                try {
                    const data = JSON.parse(event.data);
                    fn(data, event);
                } catch (error) {
                    this.error(`Failed to parse ${eventName} event:`, error);
                }
            });

            connection.handlers.set(eventName, fn);
        });
    }

    /**
     * Route incoming messages to appropriate handlers
     */
    #routeMessage(connection, data, handlers) {
        const { type, payload, target } = data;

        // Handle different message types
        switch (type) {
            case 'stats_update':
                handlers.onStatsUpdate?.(payload);
                break;
            case 'toast':
                handlers.onToast?.(payload);
                break;
            case 'table_update':
                handlers.onTableUpdate?.(payload);
                break;
            case 'chart_update':
                handlers.onChartUpdate?.(payload);
                break;
            case 'heartbeat':
                this.log('💓 Heartbeat received');
                break;
            default:
                // Try to find specific handler
                const handler = connection.handlers.get(type);
                if (handler) {
                    handler(payload, data);
                } else if (handlers.onMessage) {
                    handlers.onMessage(data);
                } else {
                    this.warn(`No handler found for message type: ${type}`);
                }
        }
    }

    /**
     * Attempt reconnection with exponential backoff
     */
    async #attemptReconnection(endpoint, handlers) {
        const attempts = this.#reconnectAttempts.get(endpoint) || 0;

        if (attempts >= this.config.maxRetries) {
            this.error(`Max reconnection attempts reached for ${endpoint}`);
            return;
        }

        const delay = this.config.retryDelay * Math.pow(this.config.retryMultiplier, attempts);

        this.log(`🔄 Attempting reconnection ${attempts + 1}/${this.config.maxRetries} to ${endpoint} in ${delay}ms`);

        this.#reconnectAttempts.set(endpoint, attempts + 1);

        setTimeout(async () => {
            try {
                // Remove failed connection
                this.#connections.delete(endpoint);

                // Attempt new connection
                await this.connect(endpoint, handlers);
            } catch (error) {
                this.error(`Reconnection failed for ${endpoint}:`, error);
            }
        }, delay);
    }

    /**
     * Start heartbeat monitoring
     */
    #startHeartbeat(connection) {
        if (connection.heartbeatTimer) {
            clearInterval(connection.heartbeatTimer);
        }

        connection.heartbeatTimer = setInterval(() => {
            if (connection.eventSource.readyState !== EventSource.OPEN) {
                this.warn(`Heartbeat failed - connection not open: ${connection.endpoint}`);
                clearInterval(connection.heartbeatTimer);
            }
        }, this.config.heartbeatInterval);
    }

    /**
     * Setup network status listeners
     */
    #setupNetworkListeners() {
        window.addEventListener('online', () => {
            this.#isOnline = true;
            this.log('🌐 Network connection restored');

            // Attempt to reconnect all disconnected endpoints
            this.#reconnectAll();
        });

        window.addEventListener('offline', () => {
            this.#isOnline = false;
            this.warn('🌐 Network connection lost');
        });
    }

    /**
     * Reconnect all connections when network is restored
     */
    #reconnectAll() {
        for (const [endpoint, connection] of this.#connections.entries()) {
            if (connection.eventSource.readyState === EventSource.CLOSED) {
                this.log(`🔄 Reconnecting to ${endpoint} after network restoration`);
                // Note: Would need to store original handlers for full reconnection
            }
        }
    }

    /**
     * Reset reconnection attempts counter
     */
    #resetReconnectAttempts(endpoint) {
        this.#reconnectAttempts.set(endpoint, 0);
    }

    /**
     * Normalize endpoint URL
     */
    #normalizeEndpoint(endpoint) {
        if (endpoint.startsWith('http')) {
            return endpoint;
        }

        if (endpoint.startsWith('/')) {
            return endpoint;
        }

        return `${this.config.baseUrl}/${endpoint}`;
    }

    /**
     * Get readable state text
     */
    #getReadyStateText(state) {
        switch (state) {
            case EventSource.CONNECTING: return 'connecting';
            case EventSource.OPEN: return 'open';
            case EventSource.CLOSED: return 'closed';
            default: return 'unknown';
        }
    }

    /**
     * Logging methods
     */
    log(...args) {
        console.log(`[${this.moduleName}:SSE]`, ...args);
    }

    warn(...args) {
        console.warn(`[${this.moduleName}:SSE]`, ...args);
    }

    error(...args) {
        console.error(`[${this.moduleName}:SSE]`, ...args);
    }

    /**
     * Get all connection statuses
     */
    getAllStatuses() {
        const statuses = {};

        for (const endpoint of this.#connections.keys()) {
            statuses[endpoint] = this.getConnectionStatus(endpoint);
        }

        return statuses;
    }

    /**
     * Cleanup and destroy manager
     */
    destroy() {
        this.log('🧹 Destroying SSE Manager...');
        this.disconnectAll();
        this.log('✅ SSE Manager destroyed');
    }
}
