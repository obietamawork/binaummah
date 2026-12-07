/**
 * Reusable Donation Component
 * Dapat digunakan di halaman donasi dan beranda
 */

class DonationComponent {
    constructor(container, options) {
        this.container = document.querySelector(container);
        this.options = {
            showModal: true,
            maxItems: null,
            layout: 'grid', // 'grid' atau 'carousel'
            berandaOnly: false, // New option for homepage vs all programs
            ...options
        };

        this.currentStep = 1;
        this.selectedProgram = null;
        this.donationData = {};
        this.data = []; // Will be loaded async

        // Rate limiting untuk security
        this.lastSubmission = 0;
        this.RATE_LIMIT = 5000; // 5 detik minimum between submissions

        if (this.container) {
            this.init();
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
     * Build absolute URL respecting deployment base
     */
    buildUrl(path) {
        const clean = String(path || '').replace(/^\/+/, '');
        if (typeof window !== 'undefined' && typeof window.assetUrl === 'function') {
            return window.assetUrl(clean);
        }
        const origin = (typeof window !== 'undefined' && window.location && window.location.origin) ? window.location.origin : '';
        return `${origin}/${clean}`;
    }

    /**
     * Retrieve CSRF token similarly to other modules
     */
    getCsrfToken() {
        try {
            if (window.ApiClient && typeof window.ApiClient.getCsrfToken === 'function') {
                return window.ApiClient.getCsrfToken();
            }
        } catch (_) {}
        try {
            if (typeof window.getCsrfToken === 'function') return window.getCsrfToken();
        } catch (_) {}
        if (window.csrfToken) return window.csrfToken;
        // Try cookie XSRF-TOKEN
        try {
            const m = document.cookie.match(/(?:^|; )XSRF-TOKEN=([^;]+)/);
            if (m) return decodeURIComponent(m[1]);
        } catch (_) {}
        return '';
    }

    /**
     * Validate input data
     */
    validateInput(value, type) {
        switch (type) {
            case 'name':
                return typeof value === 'string' && value.trim().length >= 2 && value.trim().length <= 50;
            case 'phone':
                // Enhanced phone validation - more strict
                const cleanPhone = value.replace(/[\s\-+()]/g, '');
                return /^(62|0)8[0-9]{8,11}$/.test(cleanPhone);
            case 'amount':
                const num = parseInt(value);
                return !isNaN(num) && num >= 10000 && num <= 100000000; // Max 100M
            case 'message':
                return typeof value === 'string' && value.length <= 500;
            default:
                return true;
        }
    }

    /**
     * Validate image URL for security
     */
    validateImageUrl(url) {
        if (typeof url !== 'string') return false;

        try {
            const urlObj = new URL(url);
            const allowedDomains = [
                'images.unsplash.com',
                'cdn.pixabay.com',
                'your-cdn.com',
                location.hostname // Allow same domain
            ];

            return allowedDomains.includes(urlObj.hostname) &&
                   ['https:', 'data:'].includes(urlObj.protocol);
        } catch (e) {
            return false;
        }
    }

    /**
     * Setup safe image loading with error handling
     */
    setupSafeImageLoading(card) {
        const img = card.querySelector('.donation-card-image');
        if (!img) return;

        // Safe fallback image as data URL
        const fallbackImage = 'data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iODAwIiBoZWlnaHQ9IjYwMCIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj48cmVjdCB3aWR0aD0iMTAwJSIgaGVpZ2h0PSIxMDAlIiBmaWxsPSIjZjNmNGY2Ii8+PHRleHQgeD0iNTAlIiB5PSI1MCUiIGZvbnQtZmFtaWx5PSJBcmlhbCIgZm9udC1zaXplPSIxOCIgZmlsbD0iIzllYTNhZiIgdGV4dC1hbmNob3I9Im1pZGRsZSIgZHk9Ii4zZW0iPkltYWdlIFRpZGFrIERpdGVtdWthbjwvdGV4dD48L3N2Zz4=';

        // Add safe error handler
        img.addEventListener('error', function() {
            if (this.dataset.fallback === 'true') {
                this.src = fallbackImage;
                this.dataset.fallback = 'false'; // Prevent infinite loop
            }
        });

        // Validate URL before loading
        if (!this.validateImageUrl(img.src)) {
            img.src = fallbackImage;
            img.dataset.fallback = 'false';
        }
    }

    /**
     * Generate reference code
     */
    generateReferenceCode(paymentMethod) {
        const date = new Date().toISOString().slice(0, 10).replace(/-/g, '');
        const randomCode = Math.random().toString(36).substr(2, 8).toUpperCase();
        const prefix = paymentMethod === 'qris' ? 'QR' : 'BM';
        return `${prefix}-${date}-${randomCode}`;
    }

    /**
     * Generate random 3 digits for amount
     */
    generateRandomAmount(baseAmount) {
        const randomDigits = Math.floor(Math.random() * 900) + 100; // 100-999
        return baseAmount + randomDigits;
    }

    async getDonationData() {
        try {
            // Determine API endpoint based on options
            const apiUrl = this.options.berandaOnly
                ? this.buildUrl('api/program/list.php?beranda=only&status=aktif')
                : this.buildUrl('api/program/list.php?status=aktif');

            // Try to fetch real donation programs from API
            const response = await fetch(apiUrl);
            if (response.ok) {
                const result = await response.json();
                if (result.success && result.data && result.data.length > 0) {
                    console.log('✅ DONATION: Real programs loaded from API:', result.data.length);
                    return result.data.map(program => {
                        const resolvedImage = (program.image_url && String(program.image_url).trim() !== '')
                            ? program.image_url
                            : (program.gambar ? this.buildUrl(`assets/uploads/program-donasi/${program.gambar}`) : null);
                        const target = parseInt(program.target_nominal || program.target_donasi || program.target || 0);
                        const collected = parseInt(
                            program.total_terkumpul ||
                            program.terkumpul ||
                            program.collected_amount ||
                            program.total_donasi ||
                            program.collected ||
                            0
                        );
                        return ({
                            id: program.id || program.program_id,
                            title: program.judul || program.title,
                            description: program.deskripsi || program.description,
                            image: resolvedImage,
                            target: target,
                            collected: collected,
                            donorCount: parseInt(program.jumlah_donatur || program.donor_count || 0),
                            category: program.kategori || "donasi",
                            priority: parseInt(program.id) || 1,
                            status: program.status || 'aktif',
                            tanggal_berakhir: program.tanggal_berakhir || null,
                            progress: program.progress || 0
                        });
                    });
                }
            }
            console.log('⚠️ DONATION: API not available, using fallback data');
        } catch (error) {
            console.log('⚠️ DONATION: API error, using fallback data:', error.message);
        }

        // Fallback to hardcoded data if API fails
        return [
            {
                id: 1,
                title: "Infaq Umum",
                description: "Infaq untuk berbagai kebutuhan operasional dan program sosial Bina Ummah. Dana akan disalurkan sesuai prioritas kebutuhan masyarakat.",
                image: "https://images.unsplash.com/photo-1559027615-cd4628902d4a?w=800&h=600&fit=crop",
                target: 100000000,
                collected: 45230000,
                donorCount: 156,
                category: "infaq",
                priority: 1
            },
            {
                id: 2,
                title: "Donasi Palestina",
                description: "Bantuan kemanusiaan untuk saudara-saudara kita di Palestina. Dana akan disalurkan melalui lembaga terpercaya untuk kebutuhan darurat dan pembangunan.",
                image: "https://images.unsplash.com/photo-1578662996442-48f60103fc96?w=800&h=600&fit=crop",
                target: 200000000,
                collected: 128450000,
                donorCount: 342,
                category: "kemanusiaan",
                priority: 2
            },
            {
                id: 3,
                title: "Donasi Pendidikan",
                description: "Program beasiswa dan bantuan pendidikan untuk anak-anak kurang mampu. Investasi terbaik untuk masa depan bangsa melalui pendidikan berkualitas.",
                image: "https://images.unsplash.com/photo-1503676260728-1c00da094a0b?w=800&h=600&fit=crop",
                target: 150000000,
                collected: 67800000,
                donorCount: 89,
                category: "pendidikan",
                priority: 3
            }
        ];
    }

    /**
     * Load active payment methods from API and map IDs per type
     */
    async loadPaymentMethods() {
        if (this.paymentMethodIds) return this.paymentMethodIds;
        try {
            const url = this.buildUrl('api/donation-modal.php?action=get_payment_methods');
            const res = await fetch(url);
            if (!res.ok) throw new Error('Failed to load payment methods');
            const json = await res.json();
            const list = Array.isArray(json.data) ? json.data : [];
            const ids = {};
            for (const m of list) {
                const type = (m.type_table || '').toLowerCase();
                if (type === 'qris_statis' && !ids.qris) ids.qris = m.id;
                if (type === 'rekening_bank' && !ids.bank) ids.bank = m.id;
            }
            this.paymentMethodIds = ids;
            return ids;
        } catch (_) {
            this.paymentMethodIds = { qris: 1, bank: 2 }; // fallback guess
            return this.paymentMethodIds;
        }
    }

    async init() {
        this.createModal();

        // Load data and render
        this.data = await this.getDonationData();
        this.render();
    }

    render(data = this.data) {
        let displayData = data;
        if (this.options.maxItems) {
            displayData = data.slice(0, this.options.maxItems);
        }

        this.renderGrid(displayData);
    }

    renderGrid(data) {
        this.container.className = 'grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8';
        this.container.innerHTML = '';

        data.forEach(item => {
            const card = this.createCard(item);
            this.container.appendChild(card);
        });
    }

    createCard(item) {
        const card = document.createElement('div');
        card.className = 'donation-card bg-white rounded-xl overflow-hidden shadow-lg hover:shadow-xl transition-all duration-300 cursor-pointer';
        if (item && (item.id != null)) {
            card.setAttribute('data-program-id', String(item.id));
        }

        // Sanitize data
        const safeTitle = this.sanitizeHTML(item.title || '');
        const safeDescription = this.sanitizeHTML(item.description || '');
        const safeTarget = parseInt(item.target) || 0;
        const safeCollected = parseInt(item.collected) || 0;
        const safeDonorCount = parseInt(item.donorCount) || 0;

        // Calculate progress
        const progressPercentage = Math.min((safeCollected / safeTarget) * 100, 100);

        // Build slug and URL to program detail
        const toSlug = (s) => String(s || '')
          .toLowerCase()
          .trim()
          .replace(/[^a-z0-9\s-]/g, '')
          .replace(/\s+/g, '-')
          .replace(/-+/g, '-');
        const slug = item.slug || item.program_slug || item.slug_name || toSlug(item.title || item.judul || 'program');
        const programUrl = this.buildUrl(`program/${slug}`);

        card.innerHTML = `
            <div class="relative">
                <a href="${programUrl}" aria-label="Lihat detail program" class="block">
                    <img src="${item.image}" alt="${safeTitle}" class="w-full h-48 object-cover donation-card-image" loading="lazy" decoding="async" fetchpriority="low"
                         data-fallback="${item.image}">
                </a>
                <div class="absolute inset-0 bg-gradient-to-t from-black/50 to-transparent opacity-0 hover:opacity-100 transition-opacity pointer-events-none">
                    <div class="absolute bottom-4 left-4 text-white">
                        <p class="text-sm font-medium">Klik untuk Donasi</p>
                    </div>
                </div>
            </div>
            <div class="p-6">
                <h3 class="text-xl font-bold text-gray-900 mb-3">
                    <a href="${programUrl}" class="hover:text-green-700 transition-colors" aria-label="Lihat detail program">${safeTitle}</a>
                </h3>
                <p class="text-gray-600 text-sm mb-4 line-clamp-3">${safeDescription}</p>

                <!-- Progress Section -->
                <div class="mb-4">
                    <div class="flex justify-between text-sm mb-2">
                        <span class="text-gray-600">Terkumpul</span>
                        <span class="percentage-display font-semibold text-green-600">${progressPercentage.toFixed(1)}%</span>
                    </div>
                    <div class="w-full bg-gray-200 rounded-full h-3 mb-3">
                        <div class="progress-bar h-3 rounded-full bg-green-500 ${'w-p-' + Math.round(progressPercentage)}"></div>
                    </div>
                    <div class="flex justify-between items-center text-sm">
                        <div>
                            <p class="collected-amount font-bold text-green-600">Rp ${this.formatNumber(safeCollected)}</p>
                            <p class="text-gray-500">dari Rp ${this.formatNumber(safeTarget)}</p>
                        </div>
                        <div class="text-right">
                            <p class="donor-count font-bold text-blue-600">${safeDonorCount}</p>
                            <p class="text-gray-500">Donatur</p>
                        </div>
                    </div>
                </div>

                <a href="${programUrl}" class="w-full inline-block text-center bg-green-600 hover:bg-green-700 text-white font-semibold py-3 px-4 rounded-lg transition-colors duration-300" aria-label="Donasi sekarang">
                    Donasi Sekarang
                </a>
            </div>
        `;

        // Navigasi pada klik area kosong kartu (hormati klik pada <a>)
        card.addEventListener('click', (e) => {
            const target = e.target;
            if (target.closest && target.closest('a')) return; // biarkan link bekerja
            window.location.href = programUrl;
        });

        // Setup safe image loading
        this.setupSafeImageLoading(card);

        return card;
    }

    formatNumber(num) {
        return new Intl.NumberFormat('id-ID').format(num);
    }

    /**
     * Parse formatted amount string (e.g., "1.250.000") into integer 1250000
     */
    parseAmount(str) {
        if (typeof str === 'number') return Math.floor(str);
        if (!str) return 0;
        const digits = String(str).replace(/[^0-9]/g, '');
        return digits ? parseInt(digits, 10) : 0;
    }

    /**
     * Format integer as Indonesian Rupiah-style thousand separators (.)
     */
    formatRupiah(value) {
        const n = this.parseAmount(value);
        if (!n) return '';
        return n.toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
    }

    createModal() {
        if (!this.options.showModal || document.getElementById('donation-modal')) return;

        const modal = document.createElement('div');
        modal.id = 'donation-modal';
        modal.className = 'fixed inset-0 bg-black bg-opacity-75 z-50 hidden flex items-center justify-center p-4';
        modal.innerHTML = `
            <div class="bg-white rounded-2xl w-full max-w-2xl modal-content">
                <div class="flex items-center justify-between p-6 border-b">
                    <h3 id="modal-title" class="text-xl font-bold">Donasi</h3>
                    <button id="close-modal" class="text-gray-500 hover:text-gray-700 p-2">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                        </svg>
                    </button>
                </div>

                <div id="modal-content" class="p-6">
                    <!-- Content will be injected here -->
                </div>
            </div>
        `;

        document.body.appendChild(modal);

        // Event listeners
        document.getElementById('close-modal').addEventListener('click', () => this.closeModal());
        modal.addEventListener('click', (e) => {
            if (e.target.id === 'donation-modal') this.closeModal();
        });

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') this.closeModal();
        });
    }

    openModal(program) {
        if (!this.options.showModal) return;

        this.selectedProgram = program;
        this.currentStep = 1;

        const modal = document.getElementById('donation-modal');
        const modalTitle = document.getElementById('modal-title');
        const modalContent = document.getElementById('modal-content');

        const safeTitle = this.sanitizeHTML(program.title || '');
        modalTitle.textContent = `Donasi - ${safeTitle}`;

        this.renderDonationForm();

        modal.classList.remove('hidden');
        try { document.body.classList.add('overflow-hidden'); } catch (_) {}
    }

    renderDonationForm() {
        const modalContent = document.getElementById('modal-content');
        const safeTitle = this.sanitizeHTML(this.selectedProgram.title || '');

        modalContent.innerHTML = `
            <form id="donation-form">
                <div class="space-y-6">
                    <!-- Program Info -->
                    <div class="bg-green-50 p-4 rounded-lg">
                        <h4 class="font-semibold text-green-800 mb-2">Program Donasi Terpilih</h4>
                        <input type="text" value="${safeTitle}" disabled
                               class="w-full p-3 border border-green-200 rounded-lg bg-green-100 text-green-800 font-medium">
                    </div>

                    <!-- Donor Information -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Nama Lengkap *</label>
                            <input type="text" id="donor-name" required
                                   class="w-full p-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-green-500"
                                   placeholder="Masukkan nama lengkap">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Nomor WhatsApp *</label>
                            <input type="tel" id="donor-phone" required
                                   class="w-full p-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-green-500"
                                   placeholder="08xxxxxxxxxx">
                        </div>
                    </div>

                    <!-- Donation Amount -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Nominal Donasi *</label>
                        <div class="relative">
                            <span class="absolute left-3 top-3 text-gray-500">Rp</span>
                            <input type="text" id="donation-amount" required inputmode="numeric" autocomplete="off"
                                   class="w-full pl-12 pr-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-green-500"
                                   placeholder="10.000">
                        </div>
                        <p class="text-sm text-gray-500 mt-1">Minimal donasi Rp 10.000</p>
                    </div>

                    <!-- Quick Amount Buttons -->
                    <div class="grid grid-cols-3 gap-3">
                        <button type="button" class="quick-amount p-3 border border-gray-300 rounded-lg hover:border-green-500 hover:bg-green-50 transition-colors" data-amount="20000">
                            Rp 20.000
                        </button>
                        <button type="button" class="quick-amount p-3 border border-gray-300 rounded-lg hover:border-green-500 hover:bg-green-50 transition-colors" data-amount="50000">
                            Rp 50.000
                        </button>
                        <button type="button" class="quick-amount p-3 border border-gray-300 rounded-lg hover:border-green-500 hover:bg-green-50 transition-colors" data-amount="100000">
                            Rp 100.000
                        </button>
                    </div>

                    <!-- Payment Method -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-3">Pilih Metode Pembayaran *</label>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div class="payment-method p-4 rounded-lg cursor-pointer" data-method="qris">
                                <div class="flex items-center space-x-3">
                                    <div class="w-12 h-12 bg-blue-100 rounded-lg flex items-center justify-center">
                                        <svg class="w-6 h-6 text-blue-600" fill="currentColor" viewBox="0 0 24 24">
                                            <path d="M3 5h2v2H3V5zm0 4h2v2H3V9zm0 4h2v2H3v-2zm4-8h2v2H7V5zm0 4h2v2H7V9zm0 4h2v2H7v-2zm4-8h2v2h-2V5zm0 4h2v2h-2V9zm0 4h2v2h-2v-2zm4-8h2v2h-2V5zm0 4h2v2h-2V9zm0 4h2v2h-2v-2zm4-8h2v2h-2V5zm0 4h2v2h-2V9zm0 4h2v2h-2v-2z"/>
                                        </svg>
                                    </div>
                                    <div>
                                        <h5 class="font-semibold">QRIS</h5>
                                        <p class="text-sm text-gray-600">Scan QR Code</p>
                                    </div>
                                </div>
                            </div>
                            <div class="payment-method p-4 rounded-lg cursor-pointer" data-method="bank">
                                <div class="flex items-center space-x-3">
                                    <div class="w-12 h-12 bg-green-100 rounded-lg flex items-center justify-center">
                                        <svg class="w-6 h-6 text-green-600" fill="currentColor" viewBox="0 0 24 24">
                                            <path d="M12 2l8 4v2H4V6l8-4zM4 10h16v10H4V10zm2 2v6h2v-6H6zm4 0v6h2v-6h-2zm4 0v6h2v-6h-2zm4 0v6h2v-6h-2z"/>
                                        </svg>
                                    </div>
                                    <div>
                                        <h5 class="font-semibold">Bank Transfer</h5>
                                        <p class="text-sm text-gray-600">Bank Muamalat</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Message/Prayer -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Pesan/Doa (Opsional)</label>
                        <textarea id="donor-message" rows="3"
                                  class="w-full p-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-green-500"
                                  placeholder="Tuliskan pesan atau doa Anda..."></textarea>
                    </div>

                    <!-- Anonymous Option -->
                    <div class="flex items-center space-x-3">
                        <input type="checkbox" id="anonymous-donation"
                               class="w-4 h-4 text-green-600 focus:ring-green-500 border-gray-300 rounded">
                        <label for="anonymous-donation" class="text-sm text-gray-700">
                            Sembunyikan nama saya (donasi anonim)
                        </label>
                    </div>

                    <!-- Terms & Conditions Agreement -->
                    <div class="bg-gray-50 p-4 rounded-lg border border-gray-200">
                        <div class="flex items-start space-x-3">
                            <input type="checkbox" id="terms-agreement" required
                                   class="w-4 h-4 text-green-600 focus:ring-green-500 border-gray-300 rounded mt-1">
                            <div class="text-sm text-gray-700">
                                <label for="terms-agreement" class="cursor-pointer">
                                    Saya telah membaca dan menyetujui
                                    <a href="${this.buildUrl('syarat-ketentuan')}" target="_blank" class="text-green-600 hover:text-green-700 underline font-medium">
                                        Syarat & Ketentuan
                                    </a>
                                    serta
                                    <a href="${this.buildUrl('kebijakan-pengembalian')}" target="_blank" class="text-green-600 hover:text-green-700 underline font-medium">
                                        Kebijakan Pengembalian Dana
                                    </a>
                                </label>
                                <p class="text-xs text-gray-500 mt-1">
                                    <i class="fas fa-info-circle text-blue-500 mr-1"></i>
                                    Dengan mencentang ini, Anda menyetujui semua ketentuan yang berlaku.
                                </p>
                            </div>
                        </div>
                    </div>

                    <!-- Submit Button -->
                    <button type="submit" id="proceed-payment" disabled
                            class="w-full bg-gray-400 text-white font-semibold py-3 px-4 rounded-lg transition-colors duration-300">
                        Lanjutkan Pembayaran
                    </button>
                </div>
            </form>
        `;

        this.setupFormListeners();
    }

    setupFormListeners() {
        const form = document.getElementById('donation-form');
        const proceedBtn = document.getElementById('proceed-payment');
        const quickAmountBtns = document.querySelectorAll('.quick-amount');
        const paymentMethods = document.querySelectorAll('.payment-method');
        const amountInput = document.getElementById('donation-amount');

        // Quick amount buttons
        quickAmountBtns.forEach(btn => {
            btn.addEventListener('click', () => {
                const amount = btn.dataset.amount;
                amountInput.value = this.formatRupiah(amount);
                this.validateForm();
            });
        });

        // Payment method selection
        paymentMethods.forEach(method => {
            method.addEventListener('click', () => {
                paymentMethods.forEach(m => m.classList.remove('selected'));
                method.classList.add('selected');
                this.validateForm();
            });
        });

        // Live formatting for amount input
        if (amountInput) {
            amountInput.addEventListener('input', (e) => {
                const cursorToEnd = document.activeElement === amountInput;
                const raw = amountInput.value;
                const formatted = this.formatRupiah(raw);
                amountInput.value = formatted;
                // Keep cursor at end for simplicity
                if (cursorToEnd) {
                    const len = amountInput.value.length;
                    amountInput.setSelectionRange(len, len);
                }
                this.validateForm();
            });
        }

        // Form validation (other fields)
        form.addEventListener('input', (e) => {
            if (e.target && e.target.id !== 'donation-amount') {
                this.validateForm();
            }
        });

        // Checkbox change events
        form.addEventListener('change', (e) => {
            if (e.target && (e.target.id === 'terms-agreement' || e.target.id === 'anonymous-donation')) {
                this.validateForm();
            }
        });

        // Form submission
        form.addEventListener('submit', (e) => {
            e.preventDefault();
            this.processDonation();
        });
    }

    validateForm() {
        const name = document.getElementById('donor-name').value.trim();
        const phone = document.getElementById('donor-phone').value.trim();
        const amount = this.parseAmount(document.getElementById('donation-amount').value);
        const selectedPayment = document.querySelector('.payment-method.selected');
        const termsAgreed = document.getElementById('terms-agreement').checked;
        const proceedBtn = document.getElementById('proceed-payment');

        const isValid = this.validateInput(name, 'name') &&
                       this.validateInput(phone, 'phone') &&
                       this.validateInput(amount, 'amount') &&
                       selectedPayment &&
                       termsAgreed;

        if (isValid) {
            proceedBtn.disabled = false;
            proceedBtn.className = 'w-full bg-green-600 hover:bg-green-700 text-white font-semibold py-3 px-4 rounded-lg transition-colors duration-300';
        } else {
            proceedBtn.disabled = true;
            proceedBtn.className = 'w-full bg-gray-400 text-white font-semibold py-3 px-4 rounded-lg transition-colors duration-300';
        }
    }

    processDonation() {
        // Rate limiting check
        const now = Date.now();
        if (now - this.lastSubmission < this.RATE_LIMIT) {
            const remainingTime = Math.ceil((this.RATE_LIMIT - (now - this.lastSubmission)) / 1000);
            Swal.fire({
                title: 'Mohon Tunggu',
                text: `Silakan tunggu ${remainingTime} detik sebelum mengirim lagi.`,
                icon: 'warning',
                confirmButtonColor: '#16a34a'
            });
            return;
        }

        const name = this.sanitizeHTML(document.getElementById('donor-name').value.trim());
        const phone = this.sanitizeHTML(document.getElementById('donor-phone').value.trim());
        const amount = this.parseAmount(document.getElementById('donation-amount').value);
        const message = this.sanitizeHTML(document.getElementById('donor-message').value.trim());
        const isAnonymous = document.getElementById('anonymous-donation').checked;
        const paymentMethod = document.querySelector('.payment-method.selected').dataset.method;

        // Additional validation
        if (!this.validateInput(name, 'name')) {
            this.showValidationError('Nama harus 2-50 karakter');
            return;
        }

        if (!this.validateInput(phone, 'phone')) {
            this.showValidationError('Format nomor WhatsApp tidak valid');
            return;
        }

        if (!this.validateInput(amount, 'amount')) {
            this.showValidationError('Nominal donasi harus Rp 10.000 - Rp 100.000.000');
            return;
        }

        if (message && !this.validateInput(message, 'message')) {
            this.showValidationError('Pesan maksimal 500 karakter');
            return;
        }

        // Update last submission time
        this.lastSubmission = now;

        // Generate final amount with random 3 digits
        const finalAmount = this.generateRandomAmount(amount);
        const referenceCode = this.generateReferenceCode(paymentMethod);

        // Store donation data
        this.donationData = {
            program: this.selectedProgram,
            name: name,
            phone: phone,
            amount: amount,
            finalAmount: finalAmount,
            message: message,
            isAnonymous: isAnonymous,
            paymentMethod: paymentMethod,
            referenceCode: referenceCode
        };

        this.showPaymentInstructions();
    }

    /**
     * Show validation error message
     */
    showValidationError(message) {
        Swal.fire({
            title: 'Validasi Error',
            text: message,
            icon: 'error',
            confirmButtonColor: '#16a34a'
        });
    }

    showPaymentInstructions() {
        const modalContent = document.getElementById('modal-content');
        const { paymentMethod, finalAmount, referenceCode, name, phone, message } = this.donationData;

        let paymentInfo = '';
        if (paymentMethod === 'qris') {
            paymentInfo = `
                <div class="text-center mb-6">
                    <img src="${this.buildUrl('assets/images/qris-statis.jpg')}" alt="QRIS Code" class="mx-auto max-w-xs rounded-lg shadow-lg">
                    <p class="text-sm text-gray-600 mt-3">Scan QR Code di atas dengan aplikasi e-wallet atau mobile banking Anda</p>
                </div>
            `;
        } else {
            paymentInfo = `
                <div class="bg-blue-50 p-6 rounded-lg mb-6">
                    <h4 class="font-semibold text-blue-800 mb-4">Informasi Rekening Transfer</h4>
                    <div class="space-y-2">
                        <div class="flex justify-between">
                            <span class="text-gray-600">Bank:</span>
                            <span class="font-semibold">Bank Muamalat</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-600">No. Rekening:</span>
                            <span class="font-semibold">5310084418</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-600">Atas Nama:</span>
                            <span class="font-semibold">Baitul Maal Bina Ummah</span>
                        </div>
                    </div>
                </div>
            `;
        }

    modalContent.innerHTML = `
            <div class="text-center mb-6">
                <div class="w-16 h-16 bg-green-100 rounded-full flex items-center justify-center mx-auto mb-4">
                    <svg class="w-8 h-8 text-green-600" fill="currentColor" viewBox="0 0 24 24">
                        <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-2 15l-5-5 1.41-1.41L10 14.17l7.59-7.59L19 8l-9 9z"/>
                    </svg>
                </div>
                <h3 class="text-xl font-bold text-gray-900 mb-2">Instruksi Pembayaran</h3>
                <p class="text-gray-600">Silakan lakukan pembayaran sesuai instruksi berikut</p>
            </div>

            <!-- Donation Details -->
            <div class="bg-gray-50 p-6 rounded-lg mb-6">
                <h4 class="font-semibold text-gray-800 mb-4">Detail Donasi</h4>
                <div class="space-y-3">
                    <div class="flex justify-between">
                        <span class="text-gray-600">Nama:</span>
                        <span class="font-semibold">${name}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-600">No. WhatsApp:</span>
                        <span class="font-semibold">${phone}</span>
                    </div>
                    ${message ? `
                    <div class="flex justify-between">
                        <span class="text-gray-600">Pesan/Doa:</span>
                        <span class="font-semibold italic">"${message}"</span>
                    </div>
                    ` : ''}
                    <div class="flex justify-between text-lg">
                        <span class="text-gray-600">Nominal:</span>
                        <span class="font-bold text-green-600">Rp ${this.formatNumber(finalAmount)}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-600">Kode Referensi:</span>
                        <span class="font-bold text-blue-600">${referenceCode}</span>
                    </div>
                </div>
            </div>

            ${paymentInfo}

            <!-- Upload Bukti Transfer -->
            <div class="bg-white p-4 rounded-lg border mb-6">
                <h4 class="font-semibold text-gray-800 mb-2">Unggah Bukti Transfer (Maks 500KB, JPG/PNG/WebP)</h4>
                <input type="file" id="bukti-file" accept="image/jpeg,image/png,image/webp" class="block w-full text-sm text-gray-700">
                <p id="bukti-hint" class="text-xs text-gray-500 mt-1">Unggah foto struk/transfer Anda untuk mempercepat verifikasi.</p>
                <div id="bukti-preview" class="mt-3 hidden">
                    <img src="#" alt="Preview Bukti" class="max-h-48 rounded-md border">
                </div>
            </div>

            <div class="bg-yellow-50 p-4 rounded-lg mb-6">
                <div class="flex items-start space-x-3">
                    <svg class="w-5 h-5 text-yellow-600 mt-0.5" fill="currentColor" viewBox="0 0 24 24">
                        <path d="M1 21h22L12 2 1 21zm12-3h-2v-2h2v2zm0-4h-2v-4h2v4z"/>
                    </svg>
                    <div class="text-sm text-yellow-800">
                        <p class="font-semibold mb-1">Penting:</p>
                        <ul class="list-disc list-inside space-y-1">
                            <li>Transfer sesuai nominal yang tertera (termasuk 3 digit terakhir)</li>
                            <li>Simpan kode referensi untuk konfirmasi</li>
                            <li>Konfirmasi pembayaran akan diproses maksimal 1x24 jam</li>
                        </ul>
                    </div>
                </div>
            </div>

            <!-- Terms & Conditions Reminder -->
            <div class="bg-blue-50 border-l-4 border-blue-400 p-4 rounded-r-lg mb-6">
                <div class="flex items-start space-x-3">
                    <svg class="w-5 h-5 text-blue-600 mt-0.5" fill="currentColor" viewBox="0 0 24 24">
                        <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-2 15l-5-5 1.41-1.41L10 14.17l7.59-7.59L19 8l-9 9z"/>
                    </svg>
                    <div class="text-sm text-blue-800">
                        <p class="font-medium">
                            <i class="fas fa-info-circle mr-1"></i>
                            Dengan melanjutkan pembayaran, Anda dianggap telah menyetujui
                            <a href="${this.buildUrl('syarat-ketentuan')}" target="_blank" class="text-blue-600 hover:text-blue-700 underline font-semibold">
                                Syarat & Ketentuan
                            </a>
                            serta
                            <a href="${this.buildUrl('kebijakan-pengembalian')}" target="_blank" class="text-blue-600 hover:text-blue-700 underline font-semibold">
                                Kebijakan Pengembalian Dana
                            </a>.
                        </p>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-3">
                <button id="confirm-donation" class="w-full bg-green-600 hover:bg-green-700 text-white font-semibold py-3 px-4 rounded-lg transition-colors duration-300">
                    Konfirmasi Donasi
                </button>
            </div>
        `;

        // Handle upload validation + preview
    const buktiInput = document.getElementById('bukti-file');
        const buktiPreview = document.querySelector('#bukti-preview img');
        const buktiPreviewWrap = document.getElementById('bukti-preview');
        if (buktiInput) {
            buktiInput.addEventListener('change', () => {
                const f = buktiInput.files && buktiInput.files[0];
                if (!f) return;
                const max = 500 * 1024; // 500KB
                const allowed = ['image/jpeg','image/png','image/webp'];
                if (f.size > max) {
                    Swal.fire({title:'File Terlalu Besar', text:'Maksimal 500KB', icon:'warning', confirmButtonColor:'#16a34a'});
                    buktiInput.value = '';
                    return;
                }
                if (!allowed.includes(f.type)) {
                    Swal.fire({title:'Tipe File Tidak Didukung', text:'Hanya JPG/PNG/WebP', icon:'warning', confirmButtonColor:'#16a34a'});
                    buktiInput.value = '';
                    return;
                }
                const reader = new FileReader();
                reader.onload = (e) => {
                    buktiPreview.src = e.target.result;
                    buktiPreviewWrap.classList.remove('hidden');
                };
                reader.readAsDataURL(f);
            });
        }

        // Upload to server then open WA + final modal
    const handleConfirm = async () => {
            try {
                let proofPath = '';
                const f = buktiInput && buktiInput.files ? buktiInput.files[0] : null;
                if (!f) {
                    await Swal.fire({ title:'Unggah Bukti Diperlukan', text:'Silakan unggah foto bukti pembayaran (maks 500KB) sebelum konfirmasi.', icon:'warning', confirmButtonColor:'#16a34a' });
                    return;
                }
                if (f) {
                    // Build form data
                    const fd = new FormData();
                    fd.append('bukti', f);
                    fd.append('nomor_referensi', referenceCode);
                    try { if (/[?&]debug=1/.test(location.search)) fd.append('debug','1'); } catch(_) {}
                    // Include CSRF if available
                    const csrf = this.getCsrfToken();
                    if (csrf) fd.append('csrf_token', csrf);
                    const uploadUrl = this.buildUrl('api/donasi/upload-bukti.php');
                    const res = await fetch(uploadUrl, { method: 'POST', body: fd, headers: { 'X-CSRF-Token': csrf || '' }, credentials: 'same-origin' });
                    const json = await res.json();
                    if (!res.ok || !json.success) {
                        throw new Error(json.message || 'Gagal mengunggah bukti');
                    }
                    proofPath = json.data && json.data.path ? json.data.path : '';
                    this.donationData.proofPath = proofPath;
                }

                // Call confirmDonation API to save record with optional bukti_donasi
                const confirmUrl = this.buildUrl('api/donation-modal.php?action=confirm_donation');
                const payload = new URLSearchParams();
                payload.set('nomor_referensi', referenceCode);
                payload.set('nama_lengkap', name);
                payload.set('nomor_whatsapp', phone);
                payload.set('nominal_donasi', String(finalAmount));
                const pmIds = await this.loadPaymentMethods();
                const metodeId = this.donationData.paymentMethod === 'qris' ? (pmIds.qris || 1) : (pmIds.bank || 2);
                payload.set('metode_pembayaran_id', String(metodeId));
                const programId = this.donationData.program && (this.donationData.program.id || this.donationData.program.program_id);
                payload.set('program_donasi_id', String(programId || ''));
                payload.set('pesan_doa', message || '');
                payload.set('anonim', this.donationData.isAnonymous ? '1' : '0');
                if (this.donationData.proofPath) payload.set('bukti_donasi', this.donationData.proofPath);

                const csrf2 = this.getCsrfToken();
                if (csrf2) payload.set('csrf_token', csrf2);
                const res2 = await fetch(confirmUrl, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-CSRF-Token': csrf2 || '' },
                    body: payload.toString(),
                    credentials: 'same-origin'
                });
                const json2 = await res2.json();
                if (!res2.ok || !json2.success) {
                    throw new Error(json2.message || 'Gagal menyimpan konfirmasi donasi');
                }

        // Show final confirmation modal only
        this.showFinalConfirmation(referenceCode, finalAmount);
            } catch (err) {
                Swal.fire({ title: 'Gagal', text: err.message, icon: 'error', confirmButtonColor: '#16a34a' });
            }
        };

    document.getElementById('confirm-donation').addEventListener('click', handleConfirm);
    }

    finishDonation() {
        this.closeModal();
        // Reset state
        this.donationData = {};
        this.selectedProgram = null;
        this.currentStep = 1;
    }

    showFinalConfirmation(referenceCode, finalAmount) {
        // Replace modal content with final confirmation step
        const modalContent = document.getElementById('modal-content');
        const modal = document.getElementById('donation-modal');
        if (!modal || !modalContent) return;

        modalContent.innerHTML = `
            <div class="text-center mb-6">
                <div class="w-16 h-16 bg-green-100 rounded-full flex items-center justify-center mx-auto mb-4">
                    <svg class="w-8 h-8 text-green-600" fill="currentColor" viewBox="0 0 24 24">
                        <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-2 15l-5-5 1.41-1.41L10 14.17l7.59-7.59L19 8l-9 9z"/>
                    </svg>
                </div>
                <h3 class="text-xl font-bold text-gray-900 mb-2">Donasi Berhasil Dikonfirmasi!</h3>
                <p class="text-gray-600">Terima kasih, donasi Anda telah kami terima. Verifikasi akan diproses maksimal 1x24 jam.</p>
            </div>
            <div class="bg-gray-50 p-6 rounded-lg mb-6">
                <div class="space-y-3">
                    <div class="flex justify-between">
                        <span class="text-gray-600">Kode Referensi:</span>
                        <span class="font-bold text-blue-600">${referenceCode}</span>
                    </div>
                    <div class="flex justify-between text-lg">
                        <span class="text-gray-600">Nominal:</span>
                        <span class="font-bold text-green-600">Rp ${this.formatNumber(finalAmount)}</span>
                    </div>
                </div>
            </div>
            <button id="close-final" class="w-full bg-green-600 hover:bg-green-700 text-white font-semibold py-3 px-4 rounded-lg transition-colors duration-300">
                Tutup
            </button>
        `;

        document.getElementById('close-final').addEventListener('click', () => {
            this.finishDonation();
        });
    }

    closeModal() {
        const modal = document.getElementById('donation-modal');
        modal.classList.add('hidden');
        try { document.body.classList.remove('overflow-hidden'); } catch (_) {}

        // Reset form data if needed
        this.donationData = {};
        this.selectedProgram = null;
        this.currentStep = 1;
    }
}

// Auto-initialize untuk halaman donasi
document.addEventListener('DOMContentLoaded', () => {
    // Prevent multiple initialization
    if (window.donationComponentInitialized) return;
    window.donationComponentInitialized = true;

    // Skip auto-init on donation page to avoid conflict with DonationPrograms class
    const isDonasiPage = window.location.pathname.includes('donasi');

    const donationContainer = document.getElementById('donation-grid');
    if (donationContainer && !window.donationComponent && !isDonasiPage) {
        console.log('🚀 DONATION-COMPONENT: Auto-initializing on non-donasi page');
        window.donationComponent = new DonationComponent('#donation-grid', {
            showModal: true,
            layout: 'grid'
        });
    } else if (isDonasiPage) {
        console.log('🚫 DONATION-COMPONENT: Skipping auto-init on donasi page to avoid conflict');
    }

    // Untuk beranda (carousel/grid)
    const berandaContainer = document.querySelector('[data-component="donation-cards"]');
    if (berandaContainer && !window.donationCarousel) {
        console.log('🚀 DONATION-COMPONENT: Auto-initializing beranda carousel');
        window.donationCarousel = new DonationComponent('[data-component="donation-cards"]', {
            showModal: true,
            maxItems: 3,
            layout: 'grid'
        });
    }
});
