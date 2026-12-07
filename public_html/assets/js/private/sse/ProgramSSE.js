/**
 * ProgramSSE - Server-Sent Events handler untuk halaman Program Donasi (admin)
 * Menangani update real-time untuk:
 * - Stats cards (total programs, active, dll)
 * - Data tabel program
 * - Notifikasi program baru/perubahan
 */

import { SSEManager } from '../core/SSEManager.js';

export class ProgramSSE {
    #sse = null;
    #isConnected = false;
    #programManager = null;
    #lastUpdate = 0;

    constructor(programManager) {
        this.moduleName = 'ProgramSSE';
        this.#programManager = programManager;

        this.config = {
            endpoint: 'admin-program.php',
            autoReconnect: true,
            reconnectDelay: 3000,
            maxReconnectAttempts: 5,
            developmentMode: false
        };

        this.log('🔧 ProgramSSE initialized');
    }

    /**
     * Start SSE connection for program updates
     */
    async start() {
        if (this.#isConnected) {
            this.warn('ProgramSSE already connected');
            return;
        }

        try {
            this.log('🚀 Starting ProgramSSE connection...');

            this.log('🔌 Production mode: Connecting to SSE endpoint');
            await this.#connectToSSE();

            this.#isConnected = true;
            this.log('✅ ProgramSSE started successfully');

        } catch (error) {
            this.error('❌ Failed to start ProgramSSE:', error);
            throw error;
        }
    }

    /**
     * Stop SSE connection
     */
    stop() {
        if (!this.#isConnected) {
            this.warn('ProgramSSE not connected');
            return;
        }

        this.log('🛑 Stopping ProgramSSE...');

        if (this.#sse) {
            this.#sse.disconnectAll();
            this.#sse = null;
        }

        this.#isConnected = false;
        this.log('✅ ProgramSSE stopped');
    }

    /**
     * Connect to real SSE endpoint (production mode)
     */
    async #connectToSSE() {
        try {
            this.#sse = new SSEManager('ProgramSSE');

            const handlers = {
                // Connection events (SSEManager expects 'onX')
                onOpen: () => this.log('🔌 SSE connection opened'),
                onError: (error) => this.error('❌ SSE error:', error),
                onMessage: (data) => this.log('📨 Generic message:', data),

                // Database SSE events (match admin-program.php) - custom named events
                onStats_update: (data) => this.#handleStatsUpdate(data),
                onActivity_update: (data) => this.#handleActivityUpdate(data),
                onPrograms_update: (data) => this.#handleProgramsUpdate(data),
                onDonation_update: (data) => this.#handleDonationReceived(data),
                onHeartbeat: (data) => this.#handleHeartbeat(data),

                // Legacy support for old events
                onProgram_stats_update: (data) => this.#handleStatsUpdate(data),
                onProgram_created: (data) => this.#handleProgramCreated(data),
                onProgram_updated: (data) => this.#handleProgramUpdated(data),
                onProgram_deleted: (data) => this.#handleProgramDeleted(data),
                onProgram_status_changed: (data) => this.#handleProgramStatusChanged(data),
                onDonation_received: (data) => this.#handleDonationReceived(data)
            };

            await this.#sse.connect(this.config.endpoint, handlers);
        } catch (error) {
            this.error('❌ SSE connection failed:', error);
        }
    }

    /**
     * Handle activity updates dari database
     */
    #handleActivityUpdate(data) {
        this.log('📋 Activity update:', data);

        if (data.activities && Array.isArray(data.activities)) {
            // Update activity log if exists
            const activityContainer = document.querySelector('[data-activity-log]');
            if (activityContainer) {
                // Show recent activities in UI
                this.#updateActivityLog(data.activities);
            }
        }
    }

    /**
     * Handle programs update dari database
     */
    #handleProgramsUpdate(data) {
        this.log('📋 Programs update:', data);

        // Refresh program table
        if (this.#programManager && this.#programManager.loadPrograms) {
            this.#programManager.loadPrograms();
        }
    }

    /**
     * Handle heartbeat dari SSE
     */
    #handleHeartbeat(data) {
        // Silent heartbeat - just update connection status
        this.#lastUpdate = Date.now();

        // Update connection indicator if exists
        const connectionIndicator = document.querySelector('[data-status="real-time"]');
        if (connectionIndicator) {
            connectionIndicator.textContent = 'Real-time monitoring';
            connectionIndicator.className = connectionIndicator.className.replace(/text-\w+-\d+/, 'text-green-600');
        }
    }

    /**
     * Update activity log in UI
     */
    #updateActivityLog(activities) {
        const activityContainer = document.querySelector('[data-activity-log]');
        if (!activityContainer) return;

        const activityHtml = activities.slice(0, 5).map(activity => `
            <div class="flex items-center space-x-3 p-2 bg-gray-50 rounded">
                <div class="w-2 h-2 bg-blue-500 rounded-full"></div>
                <div class="flex-1 text-sm">
                    <span class="font-medium">${activity.formatted_amount}</span>
                    <span class="text-gray-600">untuk ${activity.program_title}</span>
                    <div class="text-xs text-gray-500">${activity.time_ago}</div>
                </div>
            </div>
        `).join('');

        activityContainer.innerHTML = activityHtml;
    }

    /**
     * Handle stats update from SSE
     */
    #handleStatsUpdate(data) {
        this.log('📊 Stats update received:', data);

        if (this.#programManager) {
            if (typeof this.#programManager.updateStatsFromDatabase === 'function') {
                // Prefer the canonical updater used by initial load
                this.#programManager.updateStatsFromDatabase(data?.stats || data || {});
            } else if (typeof this.#programManager.updateStatsCards === 'function') {
                // Fallback for older interface
                this.#programManager.updateStatsCards(data?.stats || data || {});
            }
        }

        // Show notification
        if (window.toastManager) {
            window.toastManager.show('info', '📊 Statistics updated', 2000);
        }
    }

    /**
     * Handle new program created
     */
    #handleProgramCreated(data) {
        this.log('🆕 New program created:', data);

        if (this.#programManager && this.#programManager.loadPrograms) {
            this.#programManager.loadPrograms();
        }

        // Show notification
        if (window.toastManager && data.program) {
            window.toastManager.show('success',
                `🎉 Program baru "${data.program.judul}" telah ditambahkan!`
            );
        }
    }

    /**
     * Handle program updated
     */
    #handleProgramUpdated(data) {
        this.log('📝 Program updated:', data);

        if (this.#programManager && this.#programManager.loadPrograms) {
            this.#programManager.loadPrograms();
        }
    }

    /**
     * Handle program deleted
     */
    #handleProgramDeleted(data) {
        this.log('🗑️ Program deleted:', data);

        if (this.#programManager && this.#programManager.loadPrograms) {
            this.#programManager.loadPrograms();
        }

        // Show notification
        if (window.toastManager) {
            window.toastManager.show('warning', '🗑️ Program telah dihapus');
        }
    }

    /**
     * Handle program status changed
     */
    #handleProgramStatusChanged(data) {
        this.log('🔄 Program status changed:', data);

        if (this.#programManager && this.#programManager.loadPrograms) {
            this.#programManager.loadPrograms();
        }

        // Show notification
        if (window.toastManager) {
            window.toastManager.show('info',
                `📋 Status program diubah ke "${data.new_status}"`
            );
        }
    }

    /**
     * Handle donation received
     */
    #handleDonationReceived(data) {
        this.log('💰 Donation received:', data);

        // Update table data
        if (this.#programManager && this.#programManager.loadPrograms) {
            this.#programManager.loadPrograms();
        }

        // Also refresh stats immediately so cards stay up-to-date
        if (this.#programManager && typeof this.#programManager.loadStats === 'function') {
            this.#programManager.loadStats();
        }

        // Show donation notification
        if (window.toastManager && data.donation) {
            const { amount, donor_name, program_name } = data.donation;
            const formattedAmount = new Intl.NumberFormat('id-ID', {
                style: 'currency',
                currency: 'IDR',
                minimumFractionDigits: 0
            }).format(amount);

            window.toastManager.show('success',
                `💰 Donasi dari <strong>${donor_name}</strong> sebesar <strong>${formattedAmount}</strong> untuk program <em>${program_name}</em>`,
                8000 // Show longer for donations
            );
        }
    }

    /**
     * Get connection status
     */
    isConnected() {
        return this.#isConnected;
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

// Export for use in ProgramManager
export default ProgramSSE;
