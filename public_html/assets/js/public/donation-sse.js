/**
 * Public Donation Polling Manager (formerly SSE)
 * Uses short polling (fetch every 30s) instead of EventSource.
 * Each request completes immediately — no persistent PHP process.
 *
 * - Stats cards updates
 * - Progress bar updates
 * - New donation messages
 *
 * Catatan penting:
 * File ini dimuat sebagai script biasa (bukan type="module").
 */

if (typeof window !== 'undefined' && window.__PUBLIC_DONATION_SSE_DEFINED) {
    // Skip redefining the class if already loaded
} else { if (typeof window !== 'undefined') { window.__PUBLIC_DONATION_SSE_DEFINED = true; }
class PublicDonationSSE {
    constructor() {
        this.moduleName = 'PublicDonationSSE';
        this._pollTimer = null;
        this._lastDonationId = 0;
        this._pollInterval = 30000; // 30 seconds
        this._isRunning = false;

        // Component references
        this.donationMessages = null;
        this.donationComponent = null;

        this.config = {
            endpoint: 'public-donations.php',
            autoReconnect: true,
            developmentMode: false
        };

        this.log('🔧 PublicDonationSSE initialized (polling mode)');
    }

    /**
     * Set component references for real-time updates
     */
    setComponents(options = {}) {
        if (options.donationMessages && typeof options.donationMessages.handleNewMessage === 'function') {
            this.donationMessages = options.donationMessages;
            this.log('✅ DonationMessages component connected');
        }

        if (options.donationComponent && typeof options.donationComponent.updateProgress === 'function') {
            this.donationComponent = options.donationComponent;
            this.log('✅ DonationComponent connected');
        }
    }

    /**
     * Build the polling URL
     */
    _buildUrl(extraParams = {}) {
        let base;
        try {
            if (typeof window !== 'undefined' && typeof window.assetUrl === 'function') {
                base = window.assetUrl('api/sse/' + String(this.config.endpoint).replace(/^\/+/, ''));
            } else if (typeof window !== 'undefined' && window.BASE_URL) {
                const b = String(window.BASE_URL).replace(/\/+$/, '');
                base = b + '/api/sse/' + String(this.config.endpoint).replace(/^\/+/, '');
            }
        } catch(_) {}
        if (!base) base = '/api/sse/' + this.config.endpoint;

        const params = new URLSearchParams(extraParams);
        const qs = params.toString();
        return qs ? base + '?' + qs : base;
    }

    /**
     * Start polling
     */
    async start() {
        if (this._isRunning) {
            this.warn('PublicDonationSSE already running');
            return;
        }
        this._isRunning = true;
        this.log('🚀 Starting PublicDonationSSE in polling mode (interval: ' + (this._pollInterval/1000) + 's)');
        this.updateConnectionStatus(true);

        // First poll immediately
        await this._poll();

        // Then poll on interval
        this._pollTimer = setInterval(() => this._poll(), this._pollInterval);
    }

    /**
     * Single poll request — fetches all data, processes, exits
     */
    async _poll() {
        try {
            const params = { action: 'all' };
            if (this._lastDonationId > 0) {
                params.since = this._lastDonationId;
            }
            const url = this._buildUrl(params);

            const controller = new AbortController();
            const timeout = setTimeout(() => controller.abort(), 15000); // 15s timeout

            const res = await fetch(url, {
                signal: controller.signal,
                credentials: 'same-origin',
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            });
            clearTimeout(timeout);

            if (!res.ok) {
                this.warn('Poll response not OK:', res.status);
                return;
            }

            const data = await res.json();

            // Update last donation ID baseline
            if (data.last_donation_id) {
                this._lastDonationId = data.last_donation_id;
            }

            // Process stats
            if (data.stats) {
                this.updateStats(data.stats);
            }

            // Process programs progress
            if (data.programs && Array.isArray(data.programs)) {
                data.programs.forEach(p => this.updateProgramProgress(p));
            }

            // Process new donations
            if (data.donations && Array.isArray(data.donations)) {
                data.donations.forEach(d => this.handleNewDonation(d));
            }

            // Process messages
            if (data.message) {
                this.handleNewMessage(data.message);
            }

            this.updateConnectionStatus(true);

        } catch (e) {
            if (e.name === 'AbortError') {
                this.warn('Poll request timed out');
            } else {
                this.error('Poll error:', e);
            }
            this.updateConnectionStatus(false);
        }
    }

    /**
     * Update statistics cards
     */
    updateStats(stats, attempt = 0) {
        this.log('📊 Updating stats:', stats);

        const animations = [];

        // Update total donations
        if (stats.total_donations !== undefined) {
            const element = document.getElementById('total-donations');
            if (element) {
                animations.push(this.animateNumber(element, stats.total_donations, true));
            } else {
                if (attempt < 4) setTimeout(() => this.updateStats(stats, attempt + 1), 250);
            }
        }

        // Update total donors
        if (stats.total_donors !== undefined) {
            const element = document.getElementById('total-donors');
            if (element) {
                animations.push(this.animateNumber(element, stats.total_donors));
            } else {
                if (attempt < 4) setTimeout(() => this.updateStats(stats, attempt + 1), 250);
            }
        }

        // Update active programs
        if (stats.active_programs !== undefined) {
            const element = document.getElementById('active-programs');
            if (element) {
                animations.push(this.animateNumber(element, stats.active_programs));
            } else {
                if (attempt < 4) setTimeout(() => this.updateStats(stats, attempt + 1), 250);
            }
        }

        // Update today donations
        if (stats.today_donations !== undefined) {
            const element = document.getElementById('today-donations');
            if (element) {
                animations.push(this.animateNumber(element, stats.today_donations, true));
            } else {
                if (attempt < 4) setTimeout(() => this.updateStats(stats, attempt + 1), 250);
            }
        }

        // Update growth indicators
        if (stats.donations_growth !== undefined) {
            const element = document.getElementById('donations-growth');
            if (element) {
                const g = stats.donations_growth;
                if (typeof g === 'number') {
                    const signed = (g > 0 ? '+' : (g < 0 ? '' : '+')) + Math.abs(Math.round(g));
                    element.textContent = `${signed}%`;
                } else {
                    // Assume backend formatted string like "+10%" or "0%"; avoid double signs
                    element.textContent = String(g).replace(/^\++/, '+');
                }
            } else {
                if (attempt < 4) setTimeout(() => this.updateStats(stats, attempt + 1), 250);
            }
        }

        if (stats.donors_growth !== undefined) {
            const element = document.getElementById('donors-growth');
            if (element) {
                const raw = String(stats.donors_growth || '').trim();
                // If backend sends label like "+6 donatur baru", strip duplicate '+' and optional trailing label
                const cleaned = raw
                    .replace(/^\++/, '+')
                    .replace(/\s*donatur\s*baru\s*$/i, '');
                element.textContent = cleaned; // Let template provide any suffix/label
            } else {
                if (attempt < 4) setTimeout(() => this.updateStats(stats, attempt + 1), 250);
            }
        }

        if (stats.completed_programs !== undefined) {
            const element = document.getElementById('completed-programs');
            if (element) {
                element.textContent = stats.completed_programs;
            } else {
                if (attempt < 4) setTimeout(() => this.updateStats(stats, attempt + 1), 250);
            }
        }

        if (stats.today_count !== undefined) {
            const element = document.getElementById('today-count');
            if (element) {
                element.textContent = stats.today_count;
            } else {
                if (attempt < 4) setTimeout(() => this.updateStats(stats, attempt + 1), 250);
            }
        }

        // Wait for all animations to complete
        Promise.all(animations).then(() => {
            this.log('✅ Stats update completed');
            try {
                if (typeof window !== 'undefined' && typeof window.autoFitStatValues === 'function') {
                    // Re-fit after content changes to keep typography pleasant
                    window.autoFitStatValues();
                }
            } catch (_) { /* noop */ }
        });
    }

    /**
     * Handle new donation notification
     */
    handleNewDonation(donation) {
        this.log('💝 New donation received:', donation);
        try {
            // Deduplicate based on donation id or composed signature
            const id = donation && (donation.id || donation.donation_id || donation.transaction_id || donation.order_id);
            const sig = id ? 'id:'+id : ('amt:'+donation.amount+'@'+donation.timestamp);
            window.__LAST_DONATION_TOASTS = window.__LAST_DONATION_TOASTS || new Set();
            if (id && window.__LAST_DONATION_TOASTS.has(id)) {
                return; // already shown
            }
            if (!id && window.__LAST_DONATION_TOASTS.has(sig)) {
                return; // duplicate signature
            }
            // Keep size bounded (avoid unbounded growth)
            if (window.__LAST_DONATION_TOASTS.size > 100) {
                // simple reset strategy
                window.__LAST_DONATION_TOASTS.clear();
            }
            window.__LAST_DONATION_TOASTS.add(id || sig);
            if (window.PublicDonationToast) window.PublicDonationToast.maybe(donation);
        } catch(_) { /* ignore */ }
        // Hanya update program yang relevan, tanpa animasi global yang mengganggu
        // Update relevant program progress if program ID matches
        if (donation.program_id) {
            // Prefer aggregates if backend included them
            const hasAggregates = (
                donation.collected != null &&
                donation.percentage != null &&
                donation.donor_count != null
            );

            if (hasAggregates) {
                this.updateProgramProgress({
                    program_id: donation.program_id,
                    new_collected: donation.collected,
                    new_percentage: donation.percentage,
                    new_donor_count: donation.donor_count
                });
            } else {
                // Skip to avoid undefined values; regular program_progress events will update shortly
                this.log('ℹ️ Skipping immediate progress update (no aggregates in donation payload)');
            }
        }

        // Also refresh top-level stats as a robust fallback
        // Dinonaktifkan untuk menghindari polling; server akan mengirim event stats_update/program_progress
    }

    /**
     * Update program progress bars
     */
    updateProgramProgress(progress, attempt = 0) {
        this.log('📈 Updating program progress:', progress);

        // Normalize and validate id
        const programId = progress.program_id != null ? String(progress.program_id) : null;
        if (!programId) return;

        // Find program card
        let programCard = document.querySelector(`[data-program-id="${programId}"]`);
        if (!programCard) {
            // Fallback selector without quotes variations
            programCard = document.querySelector(`[data-program-id='${progress.program_id}']`);
        }
        if (!programCard) {
            // Global guard: if the target program id is not present in any rendered card, do only one quick retry then skip silently
            const allIds = Array.from(document.querySelectorAll('[data-program-id]')).map(el => String(el.getAttribute('data-program-id')));
            const targetVisibleAnywhere = allIds.includes(programId);
            if (!targetVisibleAnywhere) {
                if (attempt < 1) {
                    const next = attempt + 1;
                    const delay = 300;
                    this.log(`Program card not present in DOM for program_id=${programId}. Quick retry ${next}/1 in ${delay}ms`);
                    setTimeout(() => this.updateProgramProgress(progress, next), delay);
                }
                return;
            }

            // Reduce noise on Beranda where only a subset of programs is rendered
            const homepageContainer = document.getElementById('donation-cards-homepage');
            if (homepageContainer) {
                const visibleIds = Array.from(homepageContainer.querySelectorAll('[data-program-id]'))
                    .map(el => String(el.getAttribute('data-program-id')));
                const isVisibleTarget = visibleIds.includes(programId);

                // If target id is not visible on homepage, allow only one quick retry then skip silently
                if (!isVisibleTarget) {
                    if (attempt < 1) {
                        const next = attempt + 1;
                        const delay = 300;
                        this.log(`Program card not visible on homepage for program_id=${programId}. Retrying ${next}/1 in ${delay}ms`);
                        setTimeout(() => this.updateProgramProgress(progress, next), delay);
                    }
                    return; // Do not escalate to error for non-visible cards
                }
            }

            // Default behavior (e.g., on Donasi page or before render): limited retries
            if (attempt < 3) {
                const next = attempt + 1;
                const delay = 300 + attempt * 200;
                this.log(`Program card not found for program_id=${programId}. Retrying ${next}/3 in ${delay}ms`);
                setTimeout(() => this.updateProgramProgress(progress, next), delay);
            } else {
                this.warn(`Program card not found after retries for program_id=${programId}`);
            }
            return;
        }

        // Update progress bar via width utility classes matching homepage cards (progress-w-0..100)
        const progressBar = programCard.querySelector('.progress-bar');
        if (progressBar) {
            const pct = Math.max(0, Math.min(100, Math.round(Number(progress.new_percentage) || 0)));
            // Remove any previous progress-w-* or legacy w-p-* class, then add the new one
            progressBar.className = progressBar.className
                .replace(/\bprogress-w-\d+\b/g, '')
                .replace(/\bw-p-\d+\b/g, '')
                .trim();
            progressBar.classList.add(`progress-w-${pct}`);
        }

        // Update collected amount (subtle effect)
        const collectedElement = programCard.querySelector('.collected-amount');
        if (collectedElement) {
            const currentValue = collectedElement.textContent;
            const newValue = this.formatCurrency(progress.new_collected);
            if (currentValue !== newValue) {
                collectedElement.textContent = newValue;
                collectedElement.classList.add('opacity-70');
                setTimeout(() => { collectedElement.classList.remove('opacity-70'); }, 300);
            }
        }

        // Update donor count (subtle effect)
        const donorCountElement = programCard.querySelector('.donor-count');
        if (donorCountElement) {
            const newCount = `${(progress.new_donor_count || 0).toLocaleString('id-ID')} Donatur`;
            const currentCount = donorCountElement.textContent;
            if (currentCount !== newCount) {
                donorCountElement.textContent = newCount;
                donorCountElement.classList.add('opacity-70');
                setTimeout(() => { donorCountElement.classList.remove('opacity-70'); }, 300);
            }
        }

        // Update percentage display badge
        const percentageElement = programCard.querySelector('.percentage-display');
        if (percentageElement) {
            const newPercentage = `${Math.round(progress.new_percentage)}%`;
            if (percentageElement.textContent !== newPercentage) {
                percentageElement.textContent = newPercentage;
            }
        }

        // Subtle left border if any change happened
        const isChanged = (
            (collectedElement && collectedElement.classList.contains('opacity-70')) ||
            (donorCountElement && donorCountElement.classList.contains('opacity-70'))
        );
        if (isChanged) {
            programCard.classList.add('border-l-4', 'border-emerald-500');
            setTimeout(() => { programCard.classList.remove('border-l-4', 'border-emerald-500'); }, 2000);
        }
    }

    /**
     * Handle new donation message
     */
    handleNewMessage(message) {
        this.log('💬 New message received:', message);
        const normalized = {
            donor_name: message.donor_name || message.display_name || message.donor || 'Hamba Allah',
            message: message.message || message.pesan_doa || '',
            program_title: message.program_title || message.program_name || message.program || '',
            amount: message.amount || message.nominal_donasi || message.rawAmount || 0,
            timestamp: message.timestamp || message.date || Date.now(),
        };

        if (this.donationMessages && typeof this.donationMessages.handleNewMessage === 'function') {
            this.donationMessages.handleNewMessage(normalized);
        } else {
            const messagesContainer = document.getElementById('donation-messages');
            if (messagesContainer && typeof window.DonationMessages !== 'undefined' && window.donationMessages) {
                window.donationMessages.addNewMessage(normalized);
            }
        }

        // Toast notification removed per user request to avoid covering headers
        // Only update UI components, no popup notifications
    }

    /**
     * Update connection status indicator
     */
    updateConnectionStatus(isConnected) {
        this.isConnected = !!isConnected;
        const indicators = document.querySelectorAll('[data-status="real-time"]');
        indicators.forEach(indicator => {
            if (isConnected) {
                indicator.innerHTML = '<i class="fas fa-circle animate-pulse mr-2 text-green-500"></i>Real-time aktif';
                indicator.className = indicator.className.replace('text-red-600', 'text-green-600');
            } else {
                indicator.innerHTML = '<i class="fas fa-circle mr-2 text-red-500"></i>Koneksi terputus';
                indicator.className = indicator.className.replace('text-green-600', 'text-red-600');
            }
        });
    }

    /**
     * Animate number changes for stats cards
     * Safely handles currency and non-numeric existing text
     * Returns a Promise that resolves when animation completes
     */
    animateNumber(element, targetValue, isCurrency = false, duration = 600) {
        return new Promise(resolve => {
            if (!element) return resolve();

            // Extract numeric from current text; fallback to 0
            const currentText = (element.textContent || '').replace(/[^0-9,.-]/g, '');
            let start = parseFloat(currentText.replace(/\./g, '').replace(/,/g, '.'));
            if (!isFinite(start)) start = 0;

            // Ensure numeric target
            const end = Number(targetValue) || 0;
            if (start === end) {
                // Still ensure proper formatting
                element.textContent = isCurrency ? this.formatCurrency(end) : end.toLocaleString('id-ID');
                return resolve();
            }

            const startTime = performance.now();

            const step = (now) => {
                const elapsed = now - startTime;
                const progress = Math.min(1, elapsed / duration);
                // Ease-out cubic
                const eased = 1 - Math.pow(1 - progress, 3);
                const value = Math.round(start + (end - start) * eased);
                element.textContent = isCurrency ? this.formatCurrency(value) : value.toLocaleString('id-ID');
                if (progress < 1) {
                    requestAnimationFrame(step);
                } else {
                    resolve();
                }
            };

            requestAnimationFrame(step);
        });
    }

    /**
     * Format currency
     */
    formatCurrency(amount) {
        return new Intl.NumberFormat('id-ID', {
            style: 'currency',
            currency: 'IDR',
            minimumFractionDigits: 0
        }).format(amount);
    }

    /**
     * Stop polling
     */
    stop() {
        if (this._pollTimer) {
            clearInterval(this._pollTimer);
            this._pollTimer = null;
        }
        this._isRunning = false;
        this.updateConnectionStatus(false);
        this.log('🔌 PublicDonationSSE polling stopped');
    }

    /**
     * Logging utilities
     */
    log(message, ...args) {
    // Silenced in production: no-op to prevent console noise
    // If you need debugging, temporarily add console.debug here.
    return;
    }

    warn(message, ...args) {
        console.warn(`[${this.moduleName}] ${message}`, ...args);
    }

    error(message, ...args) {
        console.error(`[${this.moduleName}] ${message}`, ...args);
    }
}

// Auto-initialize di-nonaktifkan: inisialisasi SSE kini dilakukan oleh modul halaman (mis. donasi.js)

// Ekspor ke global agar dapat digunakan tanpa module import
if (typeof window !== 'undefined') {
    window.PublicDonationSSE = window.PublicDonationSSE || PublicDonationSSE;
}
} // end guard wrapper
