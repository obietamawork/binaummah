/**
 * Donation Messages Component - Komponen Reusable untuk Pesan/Doa Donatur
 * Menampilkan pesan dan doa dari donatur dengan keamanan frontend
 */

class DonationMessages {
    constructor(container, options = {}) {
        this.container = document.querySelector(container);

        // Deteksi halaman untuk layout berbeda
        this.isDonasiPage = window.location.pathname.includes('/donasi');
        this.isBeranda = window.location.pathname === '/' || window.location.pathname.includes('/beranda');

        this.options = {
            maxItems: this.isDonasiPage ? 30 : 6,  // Donasi: 30, Beranda: 6
            itemsPerLoad: 12,       // Load 12 item per batch
            showLoadMore: true,     // Tampilkan tombol load more
            autoRefresh: true,      // Enable auto refresh setiap X detik
            refreshInterval: 30000, // 30 detik
            realTimeUpdates: true,  // Enable real-time SSE updates
            showNewMessageAnimation: true,
            rows: this.isDonasiPage ? 6 : 1,  // Donasi: 6 baris, Beranda: 1 baris
            // Konfigurasi kecepatan marquee (tanpa CSS override). Default lebih lambat di Beranda.
            marqueeDurationSecondsDesktop: this.isDonasiPage ? 20 : 45,
            marqueeDurationSecondsMobile: this.isDonasiPage ? 30 : 60,
            ...options
        };

        this.currentPage = 1;
        this.totalItems = 0;
        this.isLoading = false;
        this.data = []; // Will be loaded async
        this.newMessagesQueue = [];
        this.isScrolledToBottom = true;

        if (this.container) {
            this.init();
        }
    }

    /**
     * Terapkan CSS variable untuk durasi marquee tanpa inline style.
     * Membuat <style> bernonce yang ter-scope ke elemen target via ID unik.
     */
    applyScopedMarqueeVars(targetEl, { desktopSeconds, mobileSeconds }) {
        if (!targetEl) return;
        // Pastikan elemen punya ID unik
        if (!targetEl.id) {
            const uid = `marquee-scope-${Date.now()}-${Math.floor(Math.random()*100000)}`;
            targetEl.id = uid;
        }
        const styleId = `${targetEl.id}-vars`;
        let styleTag = document.getElementById(styleId);
        const css = `#${CSS.escape(targetEl.id)} { --marquee-duration: ${desktopSeconds}s; --marquee-duration-mobile: ${mobileSeconds}s; }`;
        if (!styleTag) {
            styleTag = document.createElement('style');
            styleTag.id = styleId;
            try { if (window.cspNonce) styleTag.setAttribute('nonce', window.cspNonce); } catch (_) {}
            styleTag.textContent = css;
            document.head.appendChild(styleTag);
        } else {
            styleTag.textContent = css;
        }
    }

    /**
     * Sanitize HTML to prevent XSS attacks
     */
    sanitizeHTML(str) {
        if (typeof str !== 'string') return str;
        return str
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#x27;')
            .replace(/\//g, '&#x2F;');
    }

    /**
     * Validate message data for security
     */
    validateMessageData(data) {
        if (!data || typeof data !== 'object') return false;

        // For API data format, these fields might be named differently
        const hasValidName = data.author || data.name || data.donor || data.nama_lengkap || data.donor_name;
        const hasValidAmount = data.amount || data.rawAmount || data.nominal_donasi || (typeof data.amount === 'number');
        const hasValidProgram = data.program || data.program_title || data.program_name;

        // More flexible validation for API response format
        if (!hasValidName) {
            console.warn('❌ PESAN-DOA: Missing name field in data:', data);
            return false;
        }

        if (!hasValidProgram) {
            console.warn('❌ PESAN-DOA: Missing program field in data:', data);
            return false;
        }

        // Amount can be 0, so just check if it exists
        if (hasValidAmount === undefined && !data.amount && !data.rawAmount && !data.nominal_donasi) {
            console.warn('❌ PESAN-DOA: Missing amount field in data:', data);
            return false;
        }

        return true;
    }

    /**
     * Public method to load messages (called from external code)
     */
    async loadMessages() {
        try {
            this.data = await this.getDonationMessages();
            await this.render();
        } catch (error) {
            console.error('❌ PESAN-DOA: Error in loadMessages():', error);
        }
    }

    /**
     * Initialize the component
     */
    async init() {
        await this.loadMessages();
    }

    /**
     * Format currency to Indonesian Rupiah
     */
    formatCurrency(amount) {
        return new Intl.NumberFormat('id-ID', {
            style: 'currency',
            currency: 'IDR',
            minimumFractionDigits: 0
        }).format(amount);
    }

    /**
     * Format relative time (e.g., "2 jam yang lalu")
     */
    formatRelativeTime(date) {
        const now = new Date();
        const diff = now - new Date(date);
        const minutes = Math.floor(diff / 60000);
        const hours = Math.floor(diff / 3600000);
        const days = Math.floor(diff / 86400000);

        if (days > 0) return `${days} hari yang lalu`;
        if (hours > 0) return `${hours} jam yang lalu`;
        if (minutes > 0) return `${minutes} menit yang lalu`;
        return 'Baru saja';
    }

    /**
     * Get donation messages data from real database
     * Fetches prayer messages from successful donations
     */
    async getDonationMessages() {
        // Force use sample data for testing if option enabled
        if (this.options.useFallbackData) {
            return this.getSampleMessages();
        }

        try {

            const url = (window.ApiClient && typeof window.ApiClient.api === 'function')
                ? window.ApiClient.api(`pesan-doa.php?limit=${this.options.maxItems}&offset=0`)
                : (String(window.BASE_URL || '').replace(/\/+$/, '') + `/api/pesan-doa.php?limit=${this.options.maxItems}&offset=0`);
            const response = await fetch(url);

            if (!response.ok) {
                throw new Error(`HTTP ${response.status}`);
            }

            const result = await response.json();

            if (result.success && result.data) {
                return result.data.map((msg, index) => ({
                    id: msg.id || index + 1,
                    author: msg.display_name, // Frontend handles "Hamba Allah" vs real name
                    originalName: msg.original_name, // Keep original for reference
                    anonymous: msg.anonim == 1,
                    message: msg.pesan_doa,
                    program: msg.program_title || 'Infaq Umum',
                    programId: msg.program_id,
                    amount: msg.nominal_formatted || 'Rp 0',
                    rawAmount: msg.nominal_donasi || 0,
                    status: msg.status_donasi,
                    date: msg.tanggal_verifikasi_formatted || msg.tanggal_dibuat_formatted,
                    timestamp: msg.tanggal_verifikasi || msg.tanggal_dibuat,
                    verified: msg.status_donasi === 'berhasil'
                }));
            } else {
                throw new Error(result.message || 'Failed to load prayer messages');
            }

        } catch (error) {
            console.error('❌ PESAN-DOA: Error loading prayer messages:', error);

            // Fallback ke sample data jika API error
            return this.getSampleMessages();
        }
    }

    /**
     * Fallback sample messages (hanya jika API error)
     */
    getSampleMessages() {
        const programs = ['Infaq Umum', 'Donasi Palestina', 'Donasi Pendidikan'];
        const messages = [
            'Semoga berkah dan bermanfaat untuk saudara-saudara yang membutuhkan',
            'Barakallahu fiikum, semoga menjadi amal jariyah',
            'Doa terbaik untuk kesuksesan program ini',
            'Semoga Allah membalas kebaikan kalian berlipat ganda',
            'Mudah-mudahan bisa membantu meringankan beban saudara kita',
            'Bismillah, semoga berkah dan bermanfaat',
            'Allahumma barik, semoga menjadi ladang pahala',
            'Semoga program ini sukses dan membawa manfaat',
            'Doa terbaik untuk semua yang terlibat',
            'Mudah-mudahan Allah mudahkan segala urusan',
            'Barakallahu lakum, semoga berkah selalu',
            'Semoga menjadi amal yang diterima Allah SWT',
            'Doa untuk kesuksesan dan keberkahan program',
            'Semoga Allah memberikan yang terbaik',
            'Mudah-mudahan bermanfaat untuk umat',
            'Bismillah untuk kebaikan bersama',
            'Semoga Allah ridho dengan amal ini',
            'Doa terbaik untuk semua donatur',
            'Mudah-mudahan menjadi berkah dunia akhirat',
            'Allahumma barik wa ahsin',
            'Semoga program ini terus berlanjut',
            'Doa untuk kemudahan dan keberkahan',
            'Mudah-mudahan Allah terima amal kita',
            'Barakallahu fiikum wa barakallahu lakum',
            'Semoga menjadi investasi akhirat terbaik',
            'Doa untuk kesuksesan dan manfaat yang luas',
            'Mudah-mudahan Allah lipat gandakan pahala',
            'Bismillah, semoga berkah dan manfaat',
            'Allahumma taqqabal minna wa minkum',
            'Semoga Allah mudahkan dan berkahi'
        ];

        const names = [
            'Ahmad Fauzi', 'Siti Nurhaliza', 'Muhammad Rizki', 'Fatimah Zahra',
            'Abdul Rahman', 'Hamba Allah', 'Khadijah binti Ali', 'Umar bin Khattab',
            'Aisyah Ramadhani', 'Hamba Allah', 'Ali bin Talib', 'Zainab Azzahra',
            'Hasan Basri', 'Hamba Allah', 'Hussain Mubarak', 'Maryam Suci',
            'Ibrahim Khalil', 'Hamba Allah', 'Yusuf Qardhawi', 'Hafsah Ummu',
            'Hamba Allah', 'Ruqayyah Solehah', 'Hamba Allah', 'Ummu Salamah',
            'Saad bin Abi', 'Hamba Allah', 'Bilal bin Rabah', 'Hamba Allah',
            'Salman Farisi', 'Hamba Allah'
        ];

        const data = [];
        for (let i = 0; i < 45; i++) {
            const randomHours = Math.floor(Math.random() * 72); // Random dalam 3 hari
            const date = new Date();
            date.setHours(date.getHours() - randomHours);

            data.push({
                id: i + 1,
                author: names[i % names.length], // Use 'author' field like API
                name: names[i % names.length],   // Keep backward compatibility
                isAnonymous: names[i % names.length] === 'Hamba Allah',
                amount: this.formatCurrency([25000, 50000, 100000, 200000, 500000][Math.floor(Math.random() * 5)]),
                rawAmount: [25000, 50000, 100000, 200000, 500000][Math.floor(Math.random() * 5)],
                program: programs[Math.floor(Math.random() * programs.length)],
                message: messages[i % messages.length],
                timestamp: date.toISOString(),
                date: this.formatRelativeTime(date),
                verified: true,
                status: 'berhasil'
            });
        }

        // Sort by timestamp (newest first)
        return data.sort((a, b) => new Date(b.timestamp) - new Date(a.timestamp));
    }

    async init() {
        this.showLoading();

        // Load real data from API
        try {
            this.data = await this.getDonationMessages();
            this.totalItems = this.data.length;
        } catch (error) {
            console.error('❌ PESAN-DOA: Failed to initialize:', error);
            this.data = this.getSampleMessages(); // Fallback
        }

        this.render();
        this.setupEventListeners();
        this.setupScrollTracking();

        if (this.options.autoRefresh) {
            this.startAutoRefresh();
        }
    }

    /**
     * Setup scroll tracking for new message notifications
     */
    setupScrollTracking() {
        const messagesList = this.container.querySelector('.messages-list');
        if (messagesList) {
            messagesList.addEventListener('scroll', () => {
                const isAtBottom = messagesList.scrollTop + messagesList.clientHeight >=
                                  messagesList.scrollHeight - 20;
                this.isScrolledToBottom = isAtBottom;

                // Hide new message indicator if scrolled to bottom
                if (isAtBottom) {
                    this.hideNewMessageIndicator();
                }
            });
        }
    }

    /**
     * Handle new message from SSE
     */
    handleNewMessage(messageData) {
        if (!this.validateMessageData(messageData)) {
            console.warn('Invalid message data received:', messageData);
            return;
        }

        const newMessage = {
            id: Date.now() + Math.random(),
            name: this.sanitizeHTML(messageData.donor_name),
            message: this.sanitizeHTML(messageData.message),
            program: this.sanitizeHTML(messageData.program_name),
            amount: messageData.amount,
            date: messageData.date || new Date().toISOString(),
            timestamp: new Date().toISOString(),
            isNew: true
        };

        if (this.isScrolledToBottom) {
            // Add directly if user is at bottom
            this.addMessageToDOM(newMessage, true);
            this.data.unshift(newMessage);

            // Remove oldest if exceeding limit
            if (this.data.length > this.options.maxItems) {
                this.data.pop();
                this.removeOldestMessageFromDOM();
            }
        } else {
            // Queue message and show indicator
            this.newMessagesQueue.push(newMessage);
            this.showNewMessageIndicator();
        }
    }

    /**
     * Add message to DOM with animation
     */
    addMessageToDOM(messageData, animate = false) {
        const messagesList = this.container.querySelector('.messages-list');
        if (!messagesList) return;

        const messageElement = this.createMessageElement(messageData);

        if (animate && this.options.showNewMessageAnimation) {
            // Gunakan kelas utilitas agar bebas inline style (CSP)
            messageElement.classList.add('enter-from');
        }

        messagesList.insertBefore(messageElement, messagesList.firstChild);

        if (animate) {
            setTimeout(() => {
                // Tambahkan kelas target; transisi didefinisikan pada .enter-from
                messageElement.classList.add('enter-to');
            }, 50);
        }

        // Auto scroll to show new message if user is at bottom
        if (this.isScrolledToBottom) {
            setTimeout(() => {
                messagesList.scrollTop = 0;
            }, 100);
        }
    }

    /**
     * Remove oldest message from DOM
     */
    removeOldestMessageFromDOM() {
        const messagesList = this.container.querySelector('.messages-list');
        if (messagesList && messagesList.lastChild) {
            messagesList.removeChild(messagesList.lastChild);
        }
    }

    /**
     * Show new message indicator
     */
    showNewMessageIndicator() {
        let indicator = this.container.querySelector('.new-messages-indicator');

        if (!indicator) {
            indicator = document.createElement('div');
            indicator.className = 'new-messages-indicator fixed top-4 right-4 bg-blue-500 text-white px-4 py-2 rounded-lg shadow-lg cursor-pointer z-50 transition-all duration-300';
            indicator.innerHTML = `
                <i class="fas fa-comment mr-2"></i>
                <span class="message-count">${this.newMessagesQueue.length}</span> pesan baru
            `;

            indicator.addEventListener('click', () => {
                this.loadQueuedMessages();
                this.hideNewMessageIndicator();
            });

            document.body.appendChild(indicator);
        } else {
            indicator.querySelector('.message-count').textContent = this.newMessagesQueue.length;
        }
    }

    /**
     * Hide new message indicator
     */
    hideNewMessageIndicator() {
        const indicator = document.querySelector('.new-messages-indicator');
        if (indicator) {
            indicator.remove();
        }
    }

    /**
     * Load queued messages
     */
    loadQueuedMessages() {
        const messagesList = this.container.querySelector('.messages-list');
        if (!messagesList) return;

        // Add all queued messages
        this.newMessagesQueue.reverse().forEach(message => {
            this.addMessageToDOM(message, true);
            this.data.unshift(message);
        });

        // Remove excess messages
        while (this.data.length > this.options.maxItems) {
            this.data.pop();
            this.removeOldestMessageFromDOM();
        }

        // Clear queue
        this.newMessagesQueue = [];

        // Scroll to top to show new messages
        messagesList.scrollTop = 0;
        this.isScrolledToBottom = true;
    }

    render() {
        this.renderGrid();
        this.updateLoadMoreButton();
    }

    renderGrid() {
        if (!this.container) return;



        // Clear skeleton loading
        this.container.innerHTML = '';

        // Create main container
        const mainContainer = document.createElement('div');
        mainContainer.className = 'w-full bg-gray-50 rounded-lg p-4';

        // Filter hanya yang berhasil dan ada pesan
        const successfulMessages = this.data.filter(item =>
            item.status === 'berhasil' &&
            item.message &&
            item.message.trim() !== ''
        );

        // Get items for display
        const displayItems = successfulMessages.slice(0, Math.min(this.options.maxItems, successfulMessages.length));


        // Add CSS styles for marquee
        this.addMarqueeStyles();

        if (this.options.rows === 1) {
            // BERANDA: 1 baris horizontal
            this.renderSingleRow(mainContainer, displayItems);
        } else {
            // DONASI: 6 baris horizontal
            this.renderMultipleRows(mainContainer, displayItems, this.options.rows);
        }

        this.container.appendChild(mainContainer);
        this.totalItems = displayItems.length;
    }

    addMarqueeStyles() {
        if (!document.getElementById('marquee-styles')) {
            const style = document.createElement('style');
            style.id = 'marquee-styles';
            try { if (window.cspNonce) style.setAttribute('nonce', window.cspNonce); } catch(_) {}
            style.textContent = `
                /* Ultra smooth seamless marquee - zero gaps, always flowing */
                @keyframes smoothMarqueeLeft {
                    0% { transform: translateX(0%); }
                    100% { transform: translateX(-50%); }
                }

                @keyframes smoothMarqueeRight {
                    0% { transform: translateX(-50%); }
                    100% { transform: translateX(0%); }
                }

                .marquee-row {
                    width: 100%;
                    overflow: hidden;
                    position: relative;
                    margin-bottom: 16px;
                    background: rgba(255,255,255,0.05);
                    min-height: 140px;
                    border-radius: 12px;
                    padding: 12px 0;
                    /* Ensure smooth rendering */
                    backface-visibility: hidden;
                    perspective: 1000px;
                    /* Add extra space to prevent clipping */
                    padding-left: 50px;
                    padding-right: 50px;
                }

                .marquee-container {
                    display: flex;
                    gap: 16px;
                    /* Ultra-smooth animation settings - configurable via CSS variables */
                    animation-duration: var(--marquee-duration, 20s) !important;
                    animation-timing-function: linear !important;
                    animation-iteration-count: infinite !important;
                    animation-fill-mode: none !important;
                    /* GPU acceleration for smoothness */
                    will-change: transform;
                    transform: translateZ(0);
                    backface-visibility: hidden;
                    /* Prevent flicker */
                    animation-play-state: running !important;
                    /* Prevent clipping at edges */
                    white-space: nowrap;
                    position: relative;
                    width: max-content;
                }

                .marquee-left {
                    animation-name: smoothMarqueeLeft !important;
                }

                .marquee-right {
                    animation-name: smoothMarqueeRight !important;
                }

                /* Override reduced motion for marquee - essential for functionality */
                @media (prefers-reduced-motion: reduce) {
                    .marquee-container {
                        animation-duration: var(--marquee-duration, 20s) !important;
                        animation-timing-function: linear !important;
                        animation-iteration-count: infinite !important;
                        animation-play-state: running !important;
                    }
                }

                /* Pause on hover for better UX */
                .marquee-container:hover {
                    animation-play-state: paused;
                }

                .message-card-simple {
                    min-width: 350px;
                    max-width: 350px;
                    flex-shrink: 0;
                    white-space: normal;
                    display: block;
                    background: rgba(255,255,255,0.95);
                    border-radius: 12px;
                    padding: 18px;
                    box-shadow: 0 4px 12px rgba(0,0,0,0.1);
                    border: 1px solid rgba(255,255,255,0.2);
                    backdrop-filter: blur(10px);
                    /* Smooth card rendering */
                    transform: translateZ(0);
                    backface-visibility: hidden;
                    transition: transform 0.2s ease;
                    /* Prevent clipping - add margin and ensure visibility */
                    margin: 8px 12px;
                    position: relative;
                    z-index: 1;
                }

                .message-card-simple:hover {
                    transform: translateZ(0) scale(1.02);
                }

                /* Responsive adjustments */
                @media (max-width: 768px) {
                    .message-card-simple {
                        min-width: 280px;
                        max-width: 280px;
                        padding: 14px;
                    }

                    .marquee-container {
                        gap: 20px;
                        animation-duration: var(--marquee-duration-mobile, var(--marquee-duration, 30s));
                    }
                }
            `;
            document.head.appendChild(style);
        } else {

        }
    }

    renderSingleRow(container, items) {


        const rowContainer = document.createElement('div');
        rowContainer.className = 'marquee-row';

        const marqueeContainer = document.createElement('div');
        marqueeContainer.className = 'marquee-container marquee-left';
        // Terapkan durasi via class utilitas; fallback ke CSS var jika nilai custom
        const d = Number(this.options.marqueeDurationSecondsDesktop);
        const m = Number(this.options.marqueeDurationSecondsMobile);
        const desktopClassMap = {20: 'marquee-duration-20', 30: 'marquee-duration-30', 45: 'marquee-duration-45'};
        const mobileClassMap = {30: 'marquee-mobile-30', 60: 'marquee-mobile-60'};
        if (desktopClassMap[d]) {
            marqueeContainer.classList.add(desktopClassMap[d]);
        }
        if (mobileClassMap[m]) {
            marqueeContainer.classList.add(mobileClassMap[m]);
        }
        // Jika ada nilai non-standar, terapkan via scoped <style> (CSP-safe)
        if (!desktopClassMap[d] || !mobileClassMap[m]) {
            this.applyScopedMarqueeVars(marqueeContainer, { desktopSeconds: d || 20, mobileSeconds: m || d || 20 });
        }

        // Create cards function
        const createCards = (itemsArray) => {
            const fragment = document.createDocumentFragment();
            itemsArray.forEach((item) => {
                const card = this.createSimpleMessageCard(item);
                fragment.appendChild(card);
            });
            return fragment;
        };

        // Add exactly 2 sets for ultra-smooth seamless scrolling (zero gaps)
        // Perfect 50% animation creates seamless loop when combined with 2 duplicates
        for (let i = 0; i < 2; i++) {
            marqueeContainer.appendChild(createCards(items));
        }

        rowContainer.appendChild(marqueeContainer);
        container.appendChild(rowContainer);
    }
    renderMultipleRows(container, items, rowCount) {


        const itemsPerRow = Math.ceil(items.length / rowCount);

        // Helper function to create cards
        const createCards = (itemsArray) => {
            const fragment = document.createDocumentFragment();
            itemsArray.forEach((item) => {
                const card = this.createSimpleMessageCard(item);
                fragment.appendChild(card);
            });
            return fragment;
        };

        for (let row = 0; row < rowCount; row++) {
            const startIndex = row * itemsPerRow;
            const endIndex = Math.min(startIndex + itemsPerRow, items.length);
            const rowItems = items.slice(startIndex, endIndex);

            if (rowItems.length === 0) continue;

            const rowContainer = document.createElement('div');
            rowContainer.className = 'marquee-row';

            const marqueeContainer = document.createElement('div');
            // Alternate direction setiap baris
            const direction = row % 2 === 0 ? 'marquee-left' : 'marquee-right';
            marqueeContainer.className = `marquee-container ${direction}`;
            // Terapkan durasi via class utilitas; fallback ke CSS var jika nilai custom
            const d2 = Number(this.options.marqueeDurationSecondsDesktop);
            const m2 = Number(this.options.marqueeDurationSecondsMobile);
            const desktopClassMap2 = {20: 'marquee-duration-20', 30: 'marquee-duration-30', 45: 'marquee-duration-45'};
            const mobileClassMap2 = {30: 'marquee-mobile-30', 60: 'marquee-mobile-60'};
            if (desktopClassMap2[d2]) {
                marqueeContainer.classList.add(desktopClassMap2[d2]);
            }
            if (mobileClassMap2[m2]) {
                marqueeContainer.classList.add(mobileClassMap2[m2]);
            }
            // Jika tidak ada kelas utilitas yang cocok, pakai scoped vars
            if (!desktopClassMap2[d2] || !mobileClassMap2[m2]) {
                this.applyScopedMarqueeVars(marqueeContainer, { desktopSeconds: d2 || 20, mobileSeconds: m2 || d2 || 20 });
            }

            // Staggered delay via kelas utilitas .delay-Ns
            const delaySec = Math.max(0, Math.min(5, row * 1));
            marqueeContainer.classList.add(`delay-${delaySec}s`);

            // Add exactly 2 sets for perfect seamless scrolling
            for (let i = 0; i < 2; i++) {
                marqueeContainer.appendChild(createCards(rowItems));
            }

            rowContainer.appendChild(marqueeContainer);
            container.appendChild(rowContainer);
        }

    }

    createSimpleMessageCard(item) {
        const card = document.createElement('div');
        card.className = 'message-card-simple bg-gray-100 rounded-lg p-4 border';

        // Validate data before processing
        if (!this.validateMessageData(item)) {
            console.warn('Invalid message data:', item);
            return card;
        }

        // Sanitize data - using real database fields
        const safeMessage = this.sanitizeHTML(item.message || '');
        const safeProgram = this.sanitizeHTML(item.program || '');
        const safeName = this.sanitizeHTML(item.author || 'Hamba Allah');
        const safeAmount = this.sanitizeHTML(item.amount || 'Rp 0');
        const safeDate = this.sanitizeHTML(item.date || '');
        const safeStatus = this.sanitizeHTML(item.status || '');

        // Create simple card tanpa icon profil
        card.innerHTML = `
            <div class="space-y-3">
                <!-- Header dengan nama dan waktu -->
                <div class="flex justify-between items-start">
                    <h4 class="font-semibold text-gray-900 text-sm">${safeName}</h4>
                    <span class="text-xs text-gray-500">${safeDate}</span>
                </div>

                <!-- Message -->
                <p class="text-gray-700 text-sm leading-relaxed">${safeMessage}</p>

                <!-- Footer info -->
                <div class="flex justify-between items-center text-xs">
                    <span class="text-green-600 font-medium">${safeProgram}</span>
                    <div class="flex items-center space-x-2">
                        <span class="text-green-700 font-medium">${safeAmount}</span>
                        <span class="px-2 py-1 rounded text-xs ${safeStatus === 'berhasil' ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-600'}">${safeStatus}</span>
                    </div>
                </div>
            </div>
        `;

        return card;
    }

    createMessageCard(item) {
        const card = document.createElement('div');
        card.className = 'message-card bg-white rounded-lg p-4 shadow-md hover:shadow-lg border-l-4 border-green-600';

        // Validate data before processing
        if (!this.validateMessageData(item)) {
            console.warn('Invalid message data:', item);
            return card; // Return empty card if invalid
        }

        // Sanitize data - using real database fields
        const safeMessage = this.sanitizeHTML(item.message || '');
        const safeProgram = this.sanitizeHTML(item.program || '');
        const safeName = this.sanitizeHTML(item.author || 'Hamba Allah'); // Already handled by API
        const safeAmount = this.sanitizeHTML(item.amount || 'Rp 0');
        const safeDate = this.sanitizeHTML(item.date || '');
        const safeStatus = this.sanitizeHTML(item.status || '');

        // Create card content - NO PROFILE ICONS
        const cardHeader = document.createElement('div');
        cardHeader.className = 'flex justify-between items-start mb-3';

        const userInfo = document.createElement('div');
        userInfo.className = 'flex flex-col space-y-1';

        // User name and amount (no avatar icon)
        const nameElement = document.createElement('h4');
        nameElement.className = 'font-semibold text-gray-900';
        nameElement.textContent = safeName; // API already handles "Hamba Allah" logic

        const amountElement = document.createElement('span');
        amountElement.className = 'text-sm text-green-600 font-medium';
        amountElement.textContent = safeAmount;

        userInfo.appendChild(nameElement);
        userInfo.appendChild(amountElement);

        // Status and date info
        const statusInfo = document.createElement('div');
        statusInfo.className = 'text-right text-xs text-gray-500';

        const statusElement = document.createElement('div');
        statusElement.className = `px-2 py-1 rounded-full text-xs font-medium ${
            safeStatus === 'berhasil' ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-600'
        }`;
        statusElement.textContent = safeStatus === 'berhasil' ? '✅ Terverifikasi' : safeStatus;

        const dateElement = document.createElement('div');
        dateElement.className = 'mt-1';
        dateElement.textContent = safeDate;

        statusInfo.appendChild(statusElement);
        statusInfo.appendChild(dateElement);

        cardHeader.appendChild(userInfo);
        cardHeader.appendChild(statusInfo);

        // Message content
        const messageContent = document.createElement('div');
        messageContent.className = 'mb-3';

        const messageText = document.createElement('p');
        messageText.className = 'text-gray-700 text-sm leading-relaxed';
        messageText.textContent = safeMessage;

        messageContent.appendChild(messageText);

        // Program info
        const programInfo = document.createElement('div');
        programInfo.className = 'flex items-center justify-between pt-3 border-t border-gray-100';

        const programName = document.createElement('span');
        programName.className = 'text-xs text-green-600 font-medium';
        programName.textContent = `📍 ${safeProgram}`;

        const verificationBadge = document.createElement('span');
        verificationBadge.className = 'text-xs text-gray-500';
        verificationBadge.textContent = item.verified ? '🔒 Data Terverifikasi' : '⏳ Menunggu Verifikasi';

        programInfo.appendChild(programName);
        programInfo.appendChild(verificationBadge);

        // Assemble card
        card.appendChild(cardHeader);
        card.appendChild(messageContent);
        card.appendChild(programInfo);

        return card;
    }

    /**
     * Show loading state sederhana
     */
    showLoading() {
        if (this.container) {
            this.container.innerHTML = `
                <div class="text-center py-6">
                    <div class="animate-pulse flex space-x-2 justify-center mb-4">
                        <div class="rounded-full bg-gray-300 h-3 w-3"></div>
                        <div class="rounded-full bg-gray-300 h-3 w-3"></div>
                        <div class="rounded-full bg-gray-300 h-3 w-3"></div>
                    </div>
                    <p class="text-gray-500 text-sm">Memuat pesan dan doa...</p>
                </div>
            `;
        }
    }

    setupEventListeners() {
        const loadMoreBtn = document.getElementById('load-more-messages');
        if (loadMoreBtn) {
            loadMoreBtn.addEventListener('click', () => this.loadMore());
        }
    }

    loadMore() {
        if (this.isLoading) return;

        this.isLoading = true;
        const loadMoreBtn = document.getElementById('load-more-messages');

        if (loadMoreBtn) {
            loadMoreBtn.textContent = 'Memuat...';
            loadMoreBtn.disabled = true;
        }

        // Simulate loading delay
        setTimeout(() => {
            this.currentPage++;
            this.renderGrid();
            this.updateLoadMoreButton();

            this.isLoading = false;
            if (loadMoreBtn) {
                loadMoreBtn.textContent = 'Muat Lebih Banyak';
                loadMoreBtn.disabled = false;
            }
        }, 500);
    }

    updateLoadMoreButton() {
        const loadMoreBtn = document.getElementById('load-more-messages');
        if (!loadMoreBtn) return;

        const hasMoreItems = this.totalItems < Math.min(this.data.length, this.options.maxItems);
        const buttonText = loadMoreBtn.querySelector('.button-text');
        const loadingIcon = loadMoreBtn.querySelector('.loading-icon');

        if (!hasMoreItems || !this.options.showLoadMore) {
            loadMoreBtn.classList.add('hidden');
        } else {
            loadMoreBtn.classList.remove('hidden');
            // Pastikan tampilan sesuai utilitas Tailwind
            loadMoreBtn.classList.add('inline-flex');

            if (this.isLoading) {
                loadMoreBtn.disabled = true;
                if (buttonText) buttonText.textContent = 'Memuat...';
                if (loadingIcon) loadingIcon.classList.remove('hidden');
            } else {
                loadMoreBtn.disabled = false;
                if (buttonText) buttonText.textContent = 'Muat Lebih Banyak Pesan';
                if (loadingIcon) loadingIcon.classList.add('hidden');
            }
        }
    }

    startAutoRefresh() {
        setInterval(() => {
            if (!this.isLoading) {
                // Simulate new messages (in production, fetch from API)
                this.refreshMessages();
            }
        }, this.options.refreshInterval);
    }

    async refreshMessages() {
        // Fetch latest messages from API for real-time updates


        try {
            const newData = await this.getDonationMessages();

            // Check if there are new messages
            const currentIds = this.data.map(item => item.id);
            const newMessages = newData.filter(item => !currentIds.includes(item.id));

            if (newMessages.length > 0) {

                // Add new messages to beginning of array
                this.data = [...newMessages, ...this.data];

                // Limit total items
                if (this.data.length > this.options.maxItems) {
                    this.data = this.data.slice(0, this.options.maxItems);
                }

                // Re-render with animation for new messages
                this.render();

                // Notification removed per user request - no toast for new messages
            } else {

            }
        } catch (error) {
            console.error('❌ PESAN-DOA: Error refreshing messages:', error);
        }
    }

    // Public method to add new message (called from donation component)
    addMessage(messageData) {
        // Validate incoming data
        if (!this.validateMessageData(messageData)) {
            console.warn('Invalid message data received:', messageData);
            return false;
        }

        const newMessage = {
            id: Date.now(),
            name: messageData.isAnonymous ? 'Hamba Allah' : this.sanitizeHTML(messageData.name),
            isAnonymous: Boolean(messageData.isAnonymous),
            amount: parseInt(messageData.amount) || 0,
            program: this.sanitizeHTML(messageData.program?.title || messageData.program || ''),
            message: this.sanitizeHTML(messageData.message || 'Semoga berkah dan bermanfaat'),
            timestamp: new Date().toISOString(),
            verified: false // Will be verified by admin
        };

        // Additional validation for the constructed message
        if (!this.validateMessageData(newMessage)) {
            console.warn('Constructed message data is invalid:', newMessage);
            return false;
        }

        // Add to beginning of array
        this.data.unshift(newMessage);

        // Limit total items for performance
        if (this.data.length > this.options.maxItems + 10) {
            this.data = this.data.slice(0, this.options.maxItems);
        }

        // Re-render to show new message
        this.render();

        // Highlight new message
        setTimeout(() => {
            const newCard = this.container.querySelector('.message-card.new');
            if (newCard) {
                newCard.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
        }, 100);

        return true;
    }

    /**
     * Add new message from SSE (real-time update)
     */
    addNewMessage(messageData) {
        // Validate and format the message
        const formattedMessage = {
            id: messageData.id || Date.now(),
            donor: messageData.donor_name || messageData.donor || 'Hamba Allah',
            message: messageData.message || messageData.pesan_doa,
            program: messageData.program || messageData.program_title,
            amount: messageData.amount || messageData.nominal || 0,
            rawAmount: messageData.rawAmount || messageData.nominal || 0,
            status: messageData.status || 'berhasil',
            date: messageData.date || this.formatRelativeTime(new Date()),
            timestamp: messageData.timestamp || new Date().toISOString(),
            verified: true,
            isNew: true // Mark as new for highlighting
        };

        // Add to beginning of array
        this.data.unshift(formattedMessage);

        // Limit total items for performance
        if (this.data.length > this.options.maxItems + 10) {
            this.data = this.data.slice(0, this.options.maxItems);
        }

        // Re-render to show new message
    this.render();
    }
}

// Auto-initialize untuk halaman donasi dan beranda
document.addEventListener('DOMContentLoaded', () => {
    // Page guard: only run on beranda or donasi pages
    const page = document.body && document.body.dataset ? document.body.dataset.page : '';
    const path = window.location.pathname || '';
    const isBeranda = page === 'beranda' || path === '/' || path.includes('/beranda');
    const isDonasi = page === 'donasi' || path.includes('/donasi');
    if (!isBeranda && !isDonasi) {
        return; // Do not auto-init on other pages
    }

    // Prevent multiple initialization
    if (window.donationMessagesInitialized) return;
    window.donationMessagesInitialized = true;

    // Retry helper to wait for container rendering
    const tryInit = (attempt = 1) => {
        // Try all possible container IDs
        const messagesContainer = document.getElementById('donation-messages-container') ||
                                  document.getElementById('donation-messages') ||
                                  document.getElementById('homepage-messages');

        if (messagesContainer && !window.donationMessagesComponent) {
            let containerId = `#${messagesContainer.id}`;
            const options = isBeranda ? {
                // Homepage config: lebih ringan dan tanpa load more
                maxItems: 6,
                itemsPerLoad: 6,
                showLoadMore: false,
                autoRefresh: false,
                realTimeUpdates: true,
                marqueeDurationSecondsDesktop: 45,
                marqueeDurationSecondsMobile: 60,
                useFallbackData: false
            } : {
                // Donasi page config (existing behavior)
                maxItems: 30,
                itemsPerLoad: 12,
                showLoadMore: true,
                autoRefresh: true,
                refreshInterval: 30000,
                realTimeUpdates: true,
                marqueeDurationSecondsDesktop: 20,
                marqueeDurationSecondsMobile: 30,
                useFallbackData: false
            };
            try {
                window.donationMessagesComponent = new DonationMessages(containerId, options);
            } catch (e) {
                console.error('❌ PESAN-DOA: Failed to initialize DonationMessages:', e);
            }
            return;
        }

        if (attempt < 8) { // retry up to ~2.5s total
            const delay = Math.min(150 + attempt * 200, 600);
            setTimeout(() => tryInit(attempt + 1), delay);
        } else {
            console.warn('❌ PESAN-DOA: Auto-initialization failed - container not found or already initialized');
        }
    };

    tryInit();
});
