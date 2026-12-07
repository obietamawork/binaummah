/**
 * Reusable Documentation Gallery Component
 * Dapat digunakan di halaman dokumentasi dan beranda
 */

class DocumentationGallery {
    constructor(container, options = {}) {
        this.container = document.querySelector(container);
        this.options = {
            showFilters: true,
            maxItems: null,
            layout: 'grid', // 'grid' atau 'carousel'
            showModal: true,
            limit: 20,
            featured: null, // 1 to only show tampil_beranda, 0 for non-featured, null for all
            status: null,   // 'aktif' to only show published items
            ...options
        };

        this.currentSwiper = null;
        this.videoThumbCache = new Map();
        this.lastFilters = { kategori: null };
        this.mediaCache = new Map(); // id -> mapped media list
        // Pagination state
        this.currentPage = 1;
        this.hasMore = true;
        this.lastAppended = [];
        // Data akan diisi dari API
        this.data = [];
        {
            const base = (typeof window.assetUrl === 'function')
                ? window.assetUrl('')
                : (window.BASE_URL || '/');
            this.apiBase = String(base || '/').replace(/\/?$/, '/');
        }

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
     * Validate URL to prevent malicious links
     */
    validateURL(url) {
        if (typeof url !== 'string') return false;
        try {
            const validURL = new URL(url);
            // Only allow https and http protocols
            return validURL.protocol === 'https:' || validURL.protocol === 'http:';
        } catch {
            return false;
        }
    }

    // Determine correct application base prefix (works for subfolder deployments)
    getAppBase() {
        try {
            // Prefer BASE_URL provided by server (reliable app base)
            if (typeof window.BASE_URL === 'string' && window.BASE_URL) {
                const b = window.BASE_URL;
                if (/^https?:\/\//i.test(b)) {
                    try { const u = new URL(b); return String(u.pathname || '').replace(/\/*$/, ''); } catch(_) { /* fallthrough */ }
                }
                return String(b).replace(/\/*$/, '');
            }
            // Next option: server helper assetUrl('') if available
            if (typeof window.assetUrl === 'function') {
                const base = window.assetUrl(''); // may reflect current page when BASE_URL not set
                return String(base || '').replace(/\/*$/, '');
            }
            // Fallback: infer from script tag that loads app.js
            const scripts = Array.from(document.scripts || []);
            const appScript = scripts.find(s => /\/js\/public\/app\.js(\?|$)/.test(s.src || ''));
            if (appScript && appScript.src) {
                try {
                    const u = new URL(appScript.src, window.location.href);
                    // remove trailing '/js/public/app.js...'
                    const path = u.pathname.replace(/\/?js\/public\/app\.js.*$/, '');
                    return path.replace(/\/*$/, '');
                } catch(_) {}
            }
        } catch(_) {}
        return '';
    }

    // Build absolute URL for local asset paths or return original for http(s)
    buildMediaUrl(pathOrUrl) {
        if (!pathOrUrl) return '';
        const raw = String(pathOrUrl).trim();
        if (/^https?:\/\//i.test(raw)) return raw;
        // Normalize and remove any duplicated app subdir prefix
        let clean = raw.replace(/^\/+/, '');
        clean = clean.replace(/^bmtbinaummah\//i, '');
        // Strip duplicated app base like 'binaummah/public_html/' or actual app base path
        try {
            const appBase = String(this.getAppBase() || '').replace(/^\/+/, '').toLowerCase();
            const lower = clean.toLowerCase();
            if (appBase && lower.startsWith(appBase + '/')) {
                clean = clean.substring(appBase.length + 1);
            }
        } catch(_) {}
        // Common dev prefix duplication
        clean = clean.replace(/^binaummah\/public_html\//i, '');
        clean = clean.replace(/^public_html\//i, '');
        // Use assetUrl for assets and uploads so subfolder deployments resolve correctly
        if (/^assets\//i.test(clean)) {
            const sub = clean.replace(/^assets\//i, '');
            if (typeof window.assetUrl === 'function') return window.assetUrl(sub);
            return (String(window.BASE_URL || '').replace(/\/?$/, '/') + 'assets/' + sub);
        }
        if (/^assets\/uploads\//i.test(clean)) {
            const sub = clean; // already under assets/uploads
            if (typeof window.assetUrl === 'function') return window.assetUrl(sub);
            return (String(window.BASE_URL || '').replace(/\/?$/, '/') + sub);
        }
        if (/^uploads\//i.test(clean)) {
            // Normalize to assets/uploads/... as per site structure
            const sub = 'assets/' + clean; // 'uploads/...' -> 'assets/uploads/...'
            if (typeof window.assetUrl === 'function') return window.assetUrl(sub);
            return (String(window.BASE_URL || '').replace(/\/?$/, '/') + sub);
        }
        // Prefer assetUrl when available for any relative path
        if (typeof window.assetUrl === 'function') return window.assetUrl(clean);
        // Fallback: BASE_URL + clean
        return (String(window.BASE_URL || '').replace(/\/?$/, '/') + clean);
    }

    async fetchJson(url) {
        const res = await fetch(url, { credentials: 'same-origin', headers: { 'Accept': 'application/json' } });
        if (!res.ok) throw new Error('HTTP ' + res.status + ' for ' + url);
        const ct = res.headers.get('Content-Type') || '';
        if (!/application\/json/i.test(ct)) {
            const text = await res.text().catch(() => '');
            throw new Error('Non-JSON response for ' + url + ': ' + text.slice(0, 180));
        }
        return res.json();
    }

    async loadData(extraFilters = {}) {
        try {
            // Fetch documentation list; do not force status filter to prevent empty results
            const effLimit = (extraFilters.limit ?? this.options.limit ?? 20);
            const nextPage = parseInt(extraFilters.page ?? this.currentPage ?? 1, 10) || 1;
            const params = new URLSearchParams({ limit: String(effLimit), page: String(nextPage) });
            // support kategori filter (expects query name 'kategori' mapping to kategori_id on backend)
            const kategoriId = extraFilters.kategori ?? this.lastFilters.kategori;
            if (kategoriId && String(kategoriId).trim() !== '') params.set('kategori', String(kategoriId));
            // featured filter (backend expects query name 'featured' with 1/0)
            const featured = (extraFilters.featured !== undefined) ? extraFilters.featured : this.options.featured;
            if (featured !== null && featured !== undefined && featured !== '') {
                params.set('featured', String(featured));
            }
            // status filter (backend expects query name 'status', e.g. 'aktif')
            const status = (extraFilters.status !== undefined) ? extraFilters.status : this.options.status;
            if (status) {
                params.set('status', String(status));
            }
            const fetchDetails = extraFilters.fetchDetails !== false; // default true (kita override di init agar false saat load awal)
            // Build API URL using app base (supports subfolder deployment)
            const base = this.getAppBase();
            const listUrl = base + '/api/dokumentasi/list.php?' + params.toString();
            const list = await this.fetchJson(listUrl);
            // Be flexible with backend response shapes
            let items = [];
            if (Array.isArray(list?.data)) items = list.data;
            else if (Array.isArray(list?.items)) items = list.items;
            else if (Array.isArray(list?.data?.items)) items = list.data.items;
            else if (Array.isArray(list?.result)) items = list.result;
            else if (Array.isArray(list)) items = list;
            // Client-side guardrail: filter only active publications
            const sourceItems = items.filter(row => {
                const raw = (row.status_publikasi ?? row.status ?? row.publikasi_status ?? '').toString().toLowerCase().trim();
                return raw === '' || raw === 'aktif'; // if field missing, don't exclude; otherwise must be 'aktif'
            });
            // Optionally fetch details (media) for each item in parallel
            let details = [];
            if (fetchDetails && sourceItems.length) {
                const detailPromises = sourceItems.map(row => {
                    const base = this.getAppBase();
                    const detailUrl = base + '/api/dokumentasi/detail.php?id=' + encodeURIComponent(row.id);
                    return this.fetchJson(detailUrl).catch(() => ({ success: false }));
                });
                details = await Promise.all(detailPromises);
            }

            // Map to gallery-friendly structure
            const mapped = sourceItems.map((row, idx) => {
                // Prefer freshly fetched details; otherwise use cache
                let mediaList = [];
                if (details.length) {
                    const det = details[idx];
                    mediaList = (det && det.success && det.data && Array.isArray(det.data.media)) ? det.data.media : [];
                } else if (this.mediaCache.has(row.id)) {
                    mediaList = this.mediaCache.get(row.id);
                }
                const media = mediaList.map(m => {
                    const isVideo = (m.tipe || '').toLowerCase() === 'video';
                    // Prefer full/relative file_path; fallback to constructed upload path with filename
                    let raw = '';
                    if (m.file_path) {
                        raw = m.file_path;
                    } else if (m.nama) {
                        const nameOnly = String(m.nama).replace(/^.*[\\\/]/, '');
                        raw = 'assets/uploads/dokumentasi/' + nameOnly;
                    }
                    const src = this.buildMediaUrl(raw);
                    // Read optional metadata from API (width/height or ratio)
                    const w = parseInt(m.width || m.w || m.lebar, 10);
                    const h = parseInt(m.height || m.h || m.tinggi, 10);
                    let ratio = null;
                    if (!isNaN(w) && !isNaN(h) && w > 0 && h > 0) {
                        ratio = { w, h };
                    } else if (typeof m.ratio === 'string' && /^(\d+)\s*[:/]\s*(\d+)$/.test(m.ratio)) {
                        const match = m.ratio.match(/(\d+)\s*[:/]\s*(\d+)/);
                        const rw = parseInt(match[1], 10), rh = parseInt(match[2], 10);
                        if (rw > 0 && rh > 0) ratio = { w: rw, h: rh };
                    }
                    return { type: isVideo ? 'video' : 'image', url: src, caption: '', ratio };
                });

                // Fallback thumbnail if no media
                // Filter out any empty URLs and provide a safe placeholder only if truly empty
                const filtered = media.filter(m => typeof m.url === 'string' && m.url.length > 0);
                const finalMedia = filtered.length ? filtered : [{ type: 'image', url: '', caption: '' }];

                // Category slug (best-effort)
                const catName = row.nama_kategori || '';
                const category = String(catName).toLowerCase().replace(/\s+/g, '-');
                const kategori_id = row.kategori_id ?? null;

                return {
                    id: row.id,
                    title: row.judul || '',
                    category,
                    kategori_id,
                    description: row.deskripsi || '',
                    location: row.lokasi_kegiatan || '',
                    date: row.tanggal_kegiatan || (row.tanggal_dibuat || ''),
                    beneficiaries: row.penerima_donasi || 0,
                    amount: row.donasi_disalurkan || 0,
                    media: finalMedia,
                    // slug opsional dari backend; berbagai kemungkinan nama field
                    slug: (row.slug || row.slug_dokumentasi || row.slug_dok || row.slug_title || '').toString().trim()
                };
            });

            // Pagination bookkeeping and state update
            // Keep hasMore based on raw items length to avoid prematurely hiding Load More
            this.hasMore = items.length >= effLimit;
            this.currentPage = nextPage;
            if (extraFilters.append) {
                this.lastAppended = mapped;
                this.data = this.data.concat(mapped);
            } else {
                this.lastAppended = mapped;
                this.data = mapped;
            }

            // Update cache with any newly fetched details
            if (details.length) {
                sourceItems.forEach((row, idx) => {
                    const det = details[idx];
                    const mediaList = (det && det.success && det.data && Array.isArray(det.data.media)) ? det.data.media : [];
                    if (mediaList.length) this.mediaCache.set(row.id, mediaList);
                });
            }
        } catch (err) {
            console.error('Failed to load documentation data:', err);
            this.data = [];
            this.hasMore = false;
        }
    }

    async prefetchMediaFor(data) {
        const itemsNeeding = data.filter(it => !this.mediaCache.has(it.id));
        if (!itemsNeeding.length) return;
        const promises = itemsNeeding.map(async (it) => {
            const detailUrl = (window.ApiClient && typeof window.ApiClient.api === 'function')
                ? window.ApiClient.api('dokumentasi/detail.php?id=' + encodeURIComponent(it.id))
                : (String(window.BASE_URL || '').replace(/\/+$/, '') + '/api/dokumentasi/detail.php?id=' + encodeURIComponent(it.id));
            try {
                const det = await this.fetchJson(detailUrl);
                const mediaList = (det && det.success && det.data && Array.isArray(det.data.media)) ? det.data.media : [];
                if (mediaList.length) {
                    this.mediaCache.set(it.id, mediaList);
                    // Update card thumbnail; if first media is video, generate first-frame thumbnail
                    const card = this.container.querySelector(`[data-doc-id="${it.id}"]`);
                    if (card) {
                        const thumb = mediaList[0];
                        const isVideo = (thumb?.tipe || thumb?.type || '').toString().toLowerCase() === 'video';
                        const url = this.buildMediaUrl(thumb?.file_path || thumb?.url || '');
                        const imgEl = card.querySelector('img');
                        if (imgEl && url) {
                            if (isVideo) {
                                this.generateVideoThumbnail(url).then((dataUrl) => {
                                    if (dataUrl) imgEl.src = dataUrl; else imgEl.src = url;
                                }).catch(() => { imgEl.src = url; });
                            } else {
                                imgEl.src = url;
                            }
                        }
                        // update media on item for future modal
                        const mapped = mediaList.map(m => {
                            const isVid = (m.tipe || '').toLowerCase() === 'video';
                            let raw = '';
                            if (m.file_path) raw = m.file_path; else if (m.nama) raw = 'assets/uploads/dokumentasi/' + String(m.nama).replace(/^.*[\\\/]/, '');
                            const src = this.buildMediaUrl(raw);
                            return { type: isVid ? 'video' : 'image', url: src, caption: '', ratio: null };
                        });
                        const idx = this.data.findIndex(d => d.id === it.id);
                        if (idx >= 0) this.data[idx].media = mapped;
                    }
                }
            } catch {}
        });
        await Promise.allSettled(promises);
    }

    async loadCategories() {
        try {
            const url = (window.ApiClient && typeof window.ApiClient.api === 'function')
                ? window.ApiClient.api('kategori/list.php')
                : (String(window.BASE_URL || '').replace(/\/+$/, '') + '/api/kategori/list.php');
            const res = await this.fetchJson(url);
            const rows = Array.isArray(res?.data) ? res.data : [];
            // normalize to {id, key, label}
            return rows.map(r => {
                const id = r.id;
                const label = String(r.nama_kategori || '').trim();
                const key = label.toLowerCase().replace(/\s+/g, '-');
                return { id, key, label };
            });
        } catch(e) {
            console.warn('Failed to load categories, fallback to inferred categories from data. Error:', e);
            return null;
        }
    }

    init() {
        this.createModal();
        this.showLoading();
        // Async load then render (prefetch media details agar modal selalu punya media)
        this.loadData({ fetchDetails: true, page: 1 }).then(() => {
            this.render();
            if (this.options.showFilters) {
                this.renderFilters();
            }
        });
    }

    async loadMore() {
        if (!this.hasMore) return false;
        const next = (this.currentPage || 1) + 1;
        await this.loadData({ page: next, fetchDetails: true, append: true });
        this.render(this.data, { append: true });
        return this.hasMore;
    }

    async renderFilters() {
        // Try backend categories first
        let categories = await this.loadCategories();
        if (!categories || categories.length === 0) {
            // Fallback: infer from loaded data
            const map = new Map();
            this.data.forEach(item => {
                const key = (item.category || '').trim();
                const label = (item.category || '')
                    .split('-')
                    .map(s => s.charAt(0).toUpperCase() + s.slice(1))
                    .join(' ');
                if (key) map.set(key, label);
            });
            if (map.size === 0) {
                [
                    ['pendidikan', 'Pendidikan'],
                    ['kemanusiaan', 'Kemanusiaan'],
                    ['kesehatan', 'Kesehatan'],
                    ['sosial', 'Sosial'],
                    ['dakwah', 'Dakwah'],
                    ['umum', 'Umum']
                ].forEach(([k, v], idx) => map.set(k, v));
            }
            categories = Array.from(map.entries()).map(([key, label], idx) => ({ id: null, key, label }));
        }

        const filtersContainer = document.createElement('div');
        filtersContainer.className = 'flex flex-wrap gap-3 justify-center mb-8';

        // First: "Semua"
        const allBtn = document.createElement('button');
        allBtn.className = 'filter-btn px-6 py-2 rounded-full font-medium transition-all bg-green-600 text-white';
        allBtn.textContent = 'Semua';
        allBtn.dataset.filter = 'all';
        allBtn.dataset.id = '';
        allBtn.addEventListener('click', () => this.handleFilter(allBtn));
        filtersContainer.appendChild(allBtn);

        // Then dynamic categories
        categories.forEach(cat => {
            const btn = document.createElement('button');
            btn.className = 'filter-btn px-6 py-2 rounded-full font-medium transition-all bg-white text-gray-700 border border-gray-200 hover:bg-green-50 hover:border-green-300';
            btn.textContent = cat.label;
            btn.dataset.filter = cat.key;
            if (cat.id !== null && cat.id !== undefined) btn.dataset.id = String(cat.id);
            btn.addEventListener('click', () => this.handleFilter(btn));
            filtersContainer.appendChild(btn);
        });

        // Prefer a dedicated placeholder if present
        const placeholder = document.getElementById('gallery-filters');
        if (placeholder) {
            placeholder.innerHTML = '';
            placeholder.appendChild(filtersContainer);
            // Hide any static filters in the DOM to avoid duplicates
            document.querySelectorAll('[data-static-filters]')
                .forEach(el => el.classList.add('hidden'));
        } else if (this.container && this.container.parentNode) {
            this.container.parentNode.insertBefore(filtersContainer, this.container);
        }
    }

// ...
    async handleFilter(activeBtn) {
        // Update button states
        document.querySelectorAll('.filter-btn').forEach(btn => {
            btn.className = 'filter-btn px-6 py-2 rounded-full font-medium transition-all bg-white text-gray-700 border border-gray-200 hover:bg-green-50 hover:border-green-300';
        });

        activeBtn.className = 'filter-btn px-6 py-2 rounded-full font-medium transition-all bg-green-600 text-white';

        // Determine selected kategori id if available
        const filterKey = activeBtn.dataset.filter;
        const kategoriId = (activeBtn.dataset.id ?? '').trim();

        // Guard: avoid redundant reloading for same selection
        const currentKey = (this.lastFilters.kategori ?? '') === '' ? 'all' : String(this.lastFilters.kategori);
        const nextKey = kategoriId === '' ? 'all' : kategoriId;
        if (currentKey === nextKey) {
            // No change; nothing to do
            return;
        }

        // Apply filter
        if (kategoriId !== '') {
            this.lastFilters.kategori = kategoriId;
            await this.loadData({ kategori: kategoriId, fetchDetails: true });
            this.render(this.data);
        } else {
            // 'Semua'
            this.lastFilters.kategori = null;
            await this.loadData({ kategori: null, fetchDetails: true });
            this.render(this.data);
        }
    }

    render(data = this.data, opts = { append: false }) {
        let displayData = data;
        if (this.options.maxItems) {
            displayData = data.slice(0, this.options.maxItems);
        }

        if (this.options.layout === 'carousel') {
            // For carousel we always re-render fully
            this.renderCarousel(displayData);
        } else {
            if (opts && opts.append) {
                this.renderAppend(this.lastAppended);
            } else {
                this.renderGrid(displayData);
            }
        }
    }

    renderGrid(data) {
        this.container.className = 'grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-6';
        this.container.innerHTML = '';

        if (!data || data.length === 0) {
            this.container.innerHTML = `
                <div class="col-span-1 sm:col-span-2 md:col-span-3 lg:col-span-4">
                    <div class="bg-white rounded-xl border border-dashed border-gray-300 p-8 text-center text-gray-600">
                        Belum ada dokumentasi untuk ditampilkan.
                    </div>
                </div>`;
            return;
        }

        data.forEach(item => {
            const card = this.createCard(item);
            card.setAttribute('data-doc-id', String(item.id));
            this.container.appendChild(card);
        });

        // Async prefetch details for items missing media in cache to update thumbnails
        this.prefetchMediaFor(data).catch(() => {});
    }

    renderAppend(newItems) {
        if (!Array.isArray(newItems) || newItems.length === 0) return;
        newItems.forEach(item => {
            const card = this.createCard(item);
            card.setAttribute('data-doc-id', String(item.id));
            this.container.appendChild(card);
        });
        this.prefetchMediaFor(newItems).catch(() => {});
    }

    showLoading() {
        if (!this.container) return;
        this.container.className = 'grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-6';
        const skeleton = (i) => `
            <div class="bg-white rounded-xl overflow-hidden shadow animate-pulse">
                <div class="w-full h-48 bg-gray-200"></div>
                <div class="p-4 space-y-3">
                    <div class="h-4 bg-gray-200 rounded w-3/4"></div>
                    <div class="h-3 bg-gray-200 rounded w-full"></div>
                    <div class="h-3 bg-gray-200 rounded w-5/6"></div>
                </div>
            </div>`;
        this.container.innerHTML = new Array(8).fill(0).map((_, i) => skeleton(i)).join('');
    }

    renderCarousel(data) {
        // Destroy existing swiper if any
        if (this.swiperInstance) {
            this.swiperInstance.destroy(true, true);
        }

        this.container.className = 'swiper docs-carousel';
        this.container.innerHTML = `
            <div class="swiper-wrapper">
                ${data.map(item => `
                    <div class="swiper-slide">
                        ${this.createCard(item).outerHTML}
                    </div>
                `).join('')}
            </div>
            <div class="swiper-button-next"></div>
            <div class="swiper-button-prev"></div>
            <div class="swiper-pagination"></div>
        `;

        // Initialize carousel
        // Loop infinitely when there is more than one card
        const enableLoop = data.length > 1;

        this.swiperInstance = new Swiper('.docs-carousel', {
            slidesPerView: 1,
            spaceBetween: 20,
            loop: false,
            cssMode: true,
            resistance: false,
            resistanceRatio: 0,
            speed: 0,
            watchOverflow: true,
            navigation: {
                nextEl: '.swiper-button-next',
                prevEl: '.swiper-button-prev',
            },
            pagination: {
                el: '.swiper-pagination',
                clickable: true,
            },
            breakpoints: {
                640: {
                    slidesPerView: Math.min(2, data.length),
                    spaceBetween: 20
                },
                768: {
                    slidesPerView: Math.min(3, data.length),
                    spaceBetween: 30
                },
                1024: {
                    slidesPerView: Math.min(4, data.length),
                    spaceBetween: 40
                }
            }
        });

        // Re-bind events
        this.container.querySelectorAll('.gallery-item').forEach((card, index) => {
            card.addEventListener('click', () => this.openModal(data[index]));
        });
    }

    createCard(item) {
        const card = document.createElement('div');
        card.className = 'gallery-item bg-white rounded-xl overflow-hidden shadow-lg hover:shadow-xl transition-all duration-300 cursor-pointer transform hover:-translate-y-1';

        const thumbnail = item.media[0] || {};
        const isVideoThumb = (thumbnail.type === 'video');
        const defaultThumb = (typeof window.assetUrl === 'function')
            ? window.assetUrl('assets/images/default-program.jpg')
            : (String(window.BASE_URL || '/').replace(/\/?$/, '/') + 'assets/images/default-program.jpg');
        const transparentPixel = 'data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///ywAAAAAAQABAAACAUwAOw==';

        // Validate and sanitize data
        const safeTitle = this.sanitizeHTML(item.title || '');
        const safeDescription = this.sanitizeHTML(item.description || '');
        const safeLocation = this.sanitizeHTML(item.location || '');
        const safeDate = this.sanitizeHTML(item.date || '');
        const safeBeneficiaries = parseInt(item.beneficiaries) || 0;
        let thumbnailURL = '';
        if (isVideoThumb) {
            // Jangan pakai logo; gunakan placeholder transparan menunggu frame pertama
            thumbnailURL = transparentPixel;
        } else if (thumbnail && thumbnail.url) {
            thumbnailURL = this.buildMediaUrl(thumbnail.url);
        }
        if (!thumbnailURL) thumbnailURL = transparentPixel;

        const mediaHtml = isVideoThumb && thumbnail && thumbnail.url
            ? `
                <video src="${this.buildMediaUrl(thumbnail.url)}" class="w-full h-48 object-cover" muted playsinline preload="metadata"></video>
                <div class="absolute inset-0 flex items-center justify-center pointer-events-none">
                    <div class="bg-black/50 text-white rounded-full w-12 h-12 flex items-center justify-center">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" viewBox="0 0 24 24" fill="currentColor"><path d="M8 5v14l11-7z"/></svg>
                    </div>
                </div>
            `
            : `
                <img src="${thumbnailURL}" alt="${safeTitle}" class="w-full h-48 object-cover" loading="lazy" decoding="async" fetchpriority="low">
            `;

        card.innerHTML = `
            <div class="relative">
                ${mediaHtml}
                ${item.media.length > 1 ? `
                    <div class="absolute top-2 right-2 bg-black bg-opacity-60 text-white px-2 py-1 rounded-full text-xs">
                        ${item.media.length} media
                    </div>
                ` : ''}
                <div class="absolute inset-0 bg-gradient-to-t from-black/50 to-transparent opacity-0 hover:opacity-100 transition-opacity">
                    <div class="absolute bottom-4 left-4 text-white">
                        <p class="text-sm font-medium">Lihat Detail</p>
                    </div>
                </div>
            </div>
            <div class="p-4">
                <h3 class="font-bold text-gray-900 mb-2 line-clamp-2 word-wrap">${safeTitle}</h3>
                <p class="text-sm text-gray-600 mb-2 line-clamp-3 word-wrap text-responsive">${safeDescription}</p>
                <p class="text-xs text-gray-500 mb-2">${safeLocation}</p>
                <div class="flex justify-between items-center text-sm">
                    ${safeBeneficiaries > 0 ? `<span class=\"text-green-600 font-medium\">${safeBeneficiaries} penerima</span>` : '<span></span>'}
                    <span class="text-gray-500">${safeDate}</span>
                </div>
            </div>
        `;

        if (this.options.showModal) {
            card.addEventListener('click', () => this.openModal(item));
        } else {
            // Navigasi ke halaman detail berbasis slug (fallback ke id)
            card.addEventListener('click', () => {
                try {
                    const base = this.getAppBase();
                    const hasSlug = (item.slug || '').toString().trim().length > 0;
                    const href = hasSlug
                        ? (base + '/artikel/' + encodeURIComponent(item.slug))
                        : (base + '/artikel/index.php?id=' + encodeURIComponent(item.id));
                    window.location.href = href;
                } catch (_) {
                    // Fallback absolut minimal
                    const hasSlug = (item.slug || '').toString().trim().length > 0;
                    const href = hasSlug
                        ? ('/artikel/' + encodeURIComponent(item.slug))
                        : ('/artikel/index.php?id=' + encodeURIComponent(item.id));
                    window.location.href = href;
                }
            });
        }

        // Attach CSP-safe error fallback for image
        const imgEl = card.querySelector('img');
        if (imgEl) {
            imgEl.addEventListener('error', () => {
                if (imgEl.src !== defaultThumb) imgEl.src = defaultThumb;
            }, { once: true });
        }

        // If first media is video, seek to first frame and pause (as thumbnail)
        const vidEl = isVideoThumb ? card.querySelector('video') : null;
        if (vidEl) {
            const showFirstFrame = () => {
                try { vidEl.currentTime = Math.min(0.1, (vidEl.duration || 1) - 0.1); } catch(_) {}
                try { vidEl.pause(); } catch(_) {}
            };
            if (vidEl.readyState >= 1) {
                showFirstFrame();
            } else {
                vidEl.addEventListener('loadedmetadata', showFirstFrame, { once: true, passive: true });
            }
        }

        return card;
    }

    // Generate a thumbnail from the first frame of a video URL (same-origin)
    async generateVideoThumbnail(videoUrl) {
        return new Promise((resolve, reject) => {
            try {
                const video = document.createElement('video');
                // Same-origin video; avoid crossOrigin unless needed
                video.preload = 'auto';
                video.muted = true;
                video.playsInline = true;
                video.src = videoUrl;

                const onError = () => { cleanup(); resolve(''); };
                const onLoaded = () => {
                    // Seek a tiny offset to ensure frame is available
                    const target = Math.min(0.1, (video.duration || 1) - 0.1);
                    const capture = () => {
                        try {
                            const canvas = document.createElement('canvas');
                            const w = video.videoWidth || 640;
                            const h = video.videoHeight || 360;
                            canvas.width = w;
                            canvas.height = h;
                            const ctx = canvas.getContext('2d');
                            ctx.drawImage(video, 0, 0, w, h);
                            const dataUrl = canvas.toDataURL('image/jpeg', 0.8);
                            cleanup();
                            resolve(dataUrl);
                        } catch (e) {
                            cleanup();
                            resolve('');
                        }
                    };
                    // Some browsers need timeupdate event after seeked
                    const onSeeked = () => capture();
                    video.removeEventListener('canplay', onLoaded);
                    video.addEventListener('seeked', onSeeked, { once: true });
                    try { video.currentTime = target > 0 ? target : 0; } catch (_) { capture(); }
                };
                const cleanup = () => {
                    try {
                        video.pause();
                        video.removeAttribute('src');
                        video.load();
                    } catch (_) {}
                };

                video.addEventListener('error', onError, { once: true });
                video.addEventListener('canplay', onLoaded, { once: true });
            } catch (e) {
                resolve('');
            }
        });
    }

    createModal() {
        if (!this.options.showModal || document.getElementById('docs-modal')) return;

        const modal = document.createElement('div');
        modal.id = 'docs-modal';
        // Overlay wrapper; clicking this (outside dialog) will close
        modal.className = 'fixed inset-0 z-50 hidden bg-black/60 flex items-center justify-center p-0 sm:p-6 overflow-auto';

        modal.innerHTML = `
            <div class="bg-white rounded-2xl w-full max-w-3xl md:max-w-4xl h-auto flex flex-col" role="dialog" aria-modal="true">
                <!-- Media first (Instagram-like) -->
                <div class="w-full bg-gray-100 lg:pb-1">
                    <div class="swiper media-swiper">
                        <div class="swiper-wrapper" id="media-container"></div>
                        <div class="swiper-button-next"></div>
                        <div class="swiper-button-prev"></div>
                        <div class="swiper-pagination"></div>
                    </div>
                </div>

                <!-- Content area with header inside (previous behavior) -->
                <div class="w-full flex flex-col min-h-0 relative bg-white rounded-t-2xl md:rounded-none mt-0 shadow-none border-t border-gray-100">
                    <div class="sticky top-0 z-10 bg-white/95 backdrop-blur border-b">
                        <div class="px-4 sm:px-6 py-3 flex items-center justify-between gap-2 min-w-0 w-full max-w-full lg:max-w-3xl mx-auto">
                            <div class="min-w-0">
                                <h3 id="modal-title" class="text-base sm:text-lg font-semibold truncate">Dokumentasi</h3>
                                <div id="modal-meta" class="text-[11px] sm:text-xs text-gray-500 truncate"></div>
                            </div>
                            <div class="flex items-center gap-1 sm:gap-2">
                                <button id="header-share-btn" class="text-gray-600 hover:text-gray-800 p-2.5 sm:p-3 rounded-full hover:bg-gray-50" title="Bagikan" aria-label="Bagikan">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" viewBox="0 0 20 20" fill="currentColor"><path d="M15 8a3 3 0 10-2.977-2.63l-5.06 2.277a3.002 3.002 0 000 4.706l5.06 2.277A3 3 0 1013 14a2.99 2.99 0 00-.977-.223l-5.06-2.277a3.002 3.002 0 010-1.001l5.06-2.277C12.01 8.223 12.493 8 13 8h2z"/></svg>
                                </button>
                                <button id="close-modal" class="text-gray-600 hover:text-gray-800 p-2.5 sm:p-3 rounded-full hover:bg-gray-50" title="Tutup" aria-label="Tutup">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                                    </svg>
                                </button>
                            </div>
                        </div>
                    </div>
                    <div class="px-4 sm:px-6 pt-4 pb-6 pb-safe" id="modal-content-container">
                        <div id="modal-content" class="space-y-5 w-full max-w-full lg:max-w-3xl mx-auto"></div>
                    </div>
                </div>
            </div>
        `;

        document.body.appendChild(modal);

        // Event listeners
        const closeBtn = modal.querySelector('#close-modal');
        if (closeBtn) closeBtn.addEventListener('click', () => this.closeModal());
        modal.addEventListener('click', (e) => {
            if (e.target && e.target.id === 'docs-modal') this.closeModal();
        });
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') this.closeModal();
        });

        // Ensure swiper arrows centered vertically on desktop
        if (!document.getElementById('docs-modal-styles')) {
            const style = document.createElement('style');
            style.id = 'docs-modal-styles';
            try { if (window.cspNonce) style.setAttribute('nonce', window.cspNonce); } catch(_) {}
            style.textContent = `
                @media (min-width: 1024px) {
                  .media-swiper { position: relative; }
                  .media-swiper .swiper-button-next,
                  .media-swiper .swiper-button-prev { top: 68%; transform: translateY(-50%); }
                  .media-swiper .swiper-pagination { bottom: 10px; }
                }
            `;
            document.head.appendChild(style);
        }
    }

    openModal(item) {
        if (!this.options.showModal) return;

        const modal = document.getElementById('docs-modal');
        const modalTitle = document.getElementById('modal-title');
        const modalContent = document.getElementById('modal-content');
        const mediaContainer = document.getElementById('media-container');
        // Default thumbnail used for fallbacks and video posters
        const defaultThumb = (typeof window.assetUrl === 'function')
            ? window.assetUrl('assets/images/default-program.jpg')
            : (String(window.BASE_URL || '/').replace(/\/?$/, '/') + 'assets/images/default-program.jpg');

        // Sanitize title for modal
        const safeTitle = this.sanitizeHTML(item.title || '');
        modalTitle.textContent = safeTitle;

        // Setup media slides
        mediaContainer.innerHTML = '';
        const medias = Array.isArray(item.media) ? item.media : [];
        const safeMedias = medias.length ? medias : [{ type: 'image', url: '' }];
        safeMedias.forEach(media => {
            const slide = document.createElement('div');
            slide.className = 'swiper-slide';

            const setAspect = (el, w, h) => {
                if (!w || !h) return;
                const ratioBox = el.closest('.ratio-box');
                if (ratioBox) {
                    // Heuristic: map to nearest common ratios to avoid inline style
                    const r = w / h;
                    // default 4:5
                    let cls = 'ratio-4-5';
                    // thresholds between ratios
                    if (r > 1.3) cls = 'ratio-16-9';
                    else if (r > 0.85 && r <= 1.3) cls = 'ratio-1-1';
                    // cleanup previous ratio classes
                    ratioBox.classList.remove('ratio-4-5', 'ratio-1-1', 'ratio-16-9');
                    ratioBox.classList.add(cls);
                }
                try { this.currentSwiper && this.currentSwiper.updateAutoHeight(0); } catch(_) {}
            };

            if (media.type === 'image') {
                const mediaURL = this.buildMediaUrl(media.url || '');
                const safeCaption = this.sanitizeHTML(media.caption || '');
                const src = mediaURL || defaultThumb;
                slide.innerHTML = `
                    <div class="ratio-box w-full bg-gray-50 ratio-4-5">
                        <img src="${src}" alt="${safeCaption}" class="w-full h-full object-contain" loading="lazy" decoding="async" fetchpriority="low">
                    </div>
                `;
                // dynamic ratio after load
                const imgEl = slide.querySelector('img');
                // CSP-safe fallback instead of inline onerror
                imgEl.addEventListener('error', () => {
                    if (imgEl.src !== defaultThumb) imgEl.src = defaultThumb;
                }, { once: true });
                imgEl.addEventListener('load', () => {
                    const w = imgEl.naturalWidth || 0;
                    const h = imgEl.naturalHeight || 0;
                    setAspect(imgEl, w, h);
                }, { passive: true });
            } else if (media.type === 'video') {
                const mediaURL = this.buildMediaUrl(media.url || '');
                if (mediaURL) {
                    slide.innerHTML = `
                        <div class="ratio-box w-full bg-gray-50 ratio-4-5">
                            <video src="${mediaURL}" autoplay muted loop controls class="w-full h-full object-contain" playsinline webkit-playsinline preload="auto"></video>
                        </div>
                    `;
                    const v = slide.querySelector('video');
                    v.addEventListener('loadedmetadata', () => {
                        const w = v.videoWidth || 0;
                        const h = v.videoHeight || 0;
                        setAspect(v, w, h);
                        // seek sedikit agar frame tampil
                        try { v.currentTime = Math.min(0.1, (v.duration || 1) - 0.1); } catch(_) {}
                        try { v.play().catch(() => {}); } catch(_) {}
                    }, { passive: true });
                } else {
                    // Fallback to image when video URL is missing
                    slide.innerHTML = `
                        <div class="ratio-box w-full bg-gray-50 ratio-4-5">
                            <img src="${defaultThumb}" alt="Video" class="w-full h-full object-contain">
                        </div>
                    `;
                }
            } else {
                // Unknown type: fallback image
                slide.innerHTML = `
                    <div class="ratio-box w-full bg-gray-50 ratio-4-5">
                        <img src="${defaultThumb}" alt="Media" class="w-full h-full object-contain">
                    </div>
                `;
            }
            mediaContainer.appendChild(slide);
        });

        // Sanitize modal content data
        const safeDescription = this.sanitizeHTML(item.description || '');
        const safeLocation = this.sanitizeHTML(item.location || '');
        const safeDate = this.sanitizeHTML(item.date || '');
        const safeBeneficiaries = parseInt(item.beneficiaries) || 0;
        const safeAmount = parseFloat(item.amount) || 0;
        const rupiah = (n) => {
            try {
                return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(n);
            } catch { return 'Rp ' + (n || 0).toLocaleString('id-ID'); }
        };

        // Setup modal content (modernized) with conditional metrics
        const metrics = [];
        if (safeBeneficiaries > 0) {
            metrics.push(`
                <div class=\"bg-blue-50 p-3 rounded-xl border border-blue-100 text-center min-w-0 h-full\">
                    <div class=\"text-xs text-blue-700 mb-0.5\">Penerima Manfaat</div>
                    <div class=\"text-base md:text-lg font-extrabold text-blue-700 break-words whitespace-normal leading-tight\">${safeBeneficiaries.toLocaleString('id-ID')}</div>
                </div>`);
        }
        if (safeAmount > 0) {
            metrics.push(`
                <div class=\"bg-green-50 p-3 rounded-xl border border-green-100 text-center min-w-0 h-full\">
                    <div class=\"text-xs text-green-700 mb-0.5\">Donasi Tersalurkan</div>
                    <div class=\"text-sm sm:text-base md:text-lg font-extrabold text-green-700 break-words break-all whitespace-normal leading-tight\">${rupiah(safeAmount)}</div>
                </div>`);
        }

        const metricsGrid = metrics.length
            ? (metrics.length >= 2
                ? `<div class=\"grid grid-cols-2 gap-4 items-stretch justify-items-center\">${metrics.join('')}</div>`
                : `<div class=\"grid grid-cols-1 gap-4 items-stretch justify-items-center max-w-sm mx-auto\">${metrics.join('')}</div>`)
            : '';

        modalContent.innerHTML = `
            <div class="space-y-6">
                ${metricsGrid}

                ${safeDescription ? `
                <div class="prose prose-sm max-w-none">
                    <h5 class="text-sm uppercase tracking-wide text-gray-500 mb-2">Deskripsi</h5>
                    <div id=\"desc-block\" class=\"relative\">
                        <p id=\"desc-text\" class=\"text-gray-700 leading-relaxed max-h-40 overflow-hidden\">${safeDescription}</p>
                        <div id=\"desc-fade\" class=\"pointer-events-none absolute bottom-0 left-0 right-0 h-10 bg-gradient-to-t from-white to-transparent\"></div>
                        <button id=\"desc-toggle\" type=\"button\" class=\"mt-2 text-green-700 font-medium\">Baca selengkapnya</button>
                    </div>
                </div>` : ''}
            </div>
        `;

        // Header title + meta (single source of truth)
        const headerTitle = document.querySelector('#modal-title');
        if (headerTitle) headerTitle.textContent = safeTitle;
        const headerMeta = document.querySelector('#modal-meta');
        if (headerMeta) {
            headerMeta.innerHTML = `${safeDate}${safeLocation ? ` • ${safeLocation}` : ''}`;
        }

        // Header share button
        const shareBtnHeader = document.querySelector('#header-share-btn');
        if (shareBtnHeader) {
            // prevent duplicate bindings across multiple opens
            shareBtnHeader.onclick = null;
            shareBtnHeader.onclick = () => this.shareContent(safeTitle);
        }

        // Collapsible description logic
        const descText = modalContent.querySelector('#desc-text');
        const descToggle = modalContent.querySelector('#desc-toggle');
        const descFade = modalContent.querySelector('#desc-fade');
        if (descText && descToggle && descFade) {
            // On desktop, always show full description and hide toggle
            if (window.innerWidth >= 1024) {
                descFade.classList.add('hidden');
                descToggle.classList.add('hidden');
                descText.classList.remove('max-h-40', 'overflow-hidden');
                try { this.currentSwiper && this.currentSwiper.updateAutoHeight(0); } catch(_) {}
            }
            const needsCollapse = descText.scrollHeight > descText.clientHeight + 4;
            if (!needsCollapse) {
                // If content is short, remove fade and toggle
                descFade.classList.add('hidden');
                descToggle.classList.add('hidden');
                descText.classList.remove('max-h-40', 'overflow-hidden');
            } else {
                let expanded = false;
                descToggle.addEventListener('click', () => {
                    expanded = !expanded;
                    if (expanded) {
                        descText.classList.remove('max-h-40', 'overflow-hidden');
                        descFade.classList.add('hidden');
                        descToggle.textContent = 'Tutup';
                    } else {
                        descText.classList.add('max-h-40', 'overflow-hidden');
                        descFade.classList.remove('hidden');
                        descToggle.textContent = 'Baca selengkapnya';
                    }
                    // Recalculate Swiper height after description expands/collapses
                    try {
                        if (this.currentSwiper) {
                            this.currentSwiper.updateAutoHeight(0);
                            this.currentSwiper.update();
                        }
                    } catch(_) {}
                });
            }
        }

        // Show modal
        modal.classList.remove('hidden');
        document.body.classList.add('modal-open');
        document.documentElement.classList.add('modal-open');

        // Initialize/refresh Swiper
        if (this.currentSwiper) {
            try { this.currentSwiper.destroy(true, true); } catch(_) {}
            this.currentSwiper = null;
        }

        const slidesCount = safeMedias.length;
        const nextEl = modal.querySelector('.swiper-button-next');
        const prevEl = modal.querySelector('.swiper-button-prev');
        const pagEl  = modal.querySelector('.swiper-pagination');

        const enableControls = slidesCount > 1;
        // Hide or show controls based on slides
        [nextEl, prevEl, pagEl].forEach(el => {
            if (!el) return;
            if (enableControls) {
                el.classList.remove('hidden');
            } else {
                el.classList.add('hidden');
            }
        });

        // Always init Swiper so layout/autoHeight works even with single slide
        // Optimized config for smooth transitions and lazy loading
        this.currentSwiper = new Swiper('.media-swiper', {
            loop: false,
            observer: true,
            observeParents: true,
            observeSlideChildren: true,
            resizeObserver: true,
            updateOnWindowResize: true,
            autoHeight: true,
            cssMode: false, // Enable smooth transitions
            resistance: true,
            resistanceRatio: 0.85,
            roundLengths: true,
            preloadImages: false,
            lazy: { 
                loadPrevNext: true,
                loadPrevNextAmount: 2,
                loadOnTransitionStart: true,
                elementClass: 'swiper-lazy',
                loadingClass: 'swiper-lazy-loading',
                loadedClass: 'swiper-lazy-loaded',
                preloaderClass: 'swiper-lazy-preloader'
            },
            watchSlidesProgress: true,
            slidesPerView: 1,
            spaceBetween: 0,
            allowTouchMove: enableControls,
            simulateTouch: true,
            keyboard: { enabled: true },
            grabCursor: enableControls,
            touchStartPreventDefault: false,
            passiveListeners: true,
            threshold: 4,
            touchRatio: 1,
            longSwipesMs: 300,
            longSwipesRatio: 0.5,
            shortSwipes: true,
            followFinger: true,
            speed: 300, // Smooth transition speed
            watchOverflow: true,
            navigation: enableControls ? {
                nextEl: '.swiper-button-next',
                prevEl: '.swiper-button-prev',
            } : {},
            pagination: enableControls ? {
                el: '.swiper-pagination',
                clickable: true,
            } : {},
            on: {
                init: () => { this.prepareActiveSlide(); },
                slideChange: () => { this.prepareActiveSlide(); },
            }
        });

        // Hint the browser for smoother transforms
        try {
            const wrapper = modal.querySelector('.media-swiper .swiper-wrapper');
            if (wrapper) wrapper.classList.add('will-change-transform');
        } catch(_) {}

        // (Reverted) Use pure CSS for arrows centering to avoid layout side-effects

        // Force updates to avoid rare cases where Swiper doesn't render fully
        try {
            const forceUpdate = () => {
                try {
                    if (!this.currentSwiper) return;
                    this.currentSwiper.updateSlides();
                    this.currentSwiper.updateSize();
                    this.currentSwiper.updateAutoHeight(0);
                    this.currentSwiper.update();
                } catch(_) {}
            };
            setTimeout(forceUpdate, 0);
            setTimeout(forceUpdate, 120);
            setTimeout(forceUpdate, 360);
            requestAnimationFrame(forceUpdate);
        } catch(_) {}

        // Ensure height recalculates when media finishes loading and on resize
        try {
            const updateHeight = () => {
                try { this.currentSwiper && this.currentSwiper.updateAutoHeight(0); } catch(_) {}
            };
            const mediaContainer = modal.querySelector('#media-container');
            const imgs = mediaContainer.querySelectorAll('img');
            imgs.forEach(img => {
                if (img.complete) {
                    this.currentSwiper && this.currentSwiper.updateAutoHeight(0);
                } else {
                    img.addEventListener('load', () => {
                        try {
                            this.currentSwiper && this.currentSwiper.updateAutoHeight(0);
                        } catch(_) {}
                    }, { once: true });
                }
            });
            const vids = mediaContainer.querySelectorAll('video');
            vids.forEach(v => {
                v.addEventListener('loadedmetadata', () => {
                    try {
                        this.currentSwiper && this.currentSwiper.updateAutoHeight(0);
                    } catch(_) {}
                }, { once: true });
            });
            modal.querySelectorAll('#media-container img').forEach(img => {
                img.addEventListener('load', updateHeight, { passive: true });
            });
            modal.querySelectorAll('#media-container video').forEach(v => {
                v.addEventListener('loadedmetadata', updateHeight, { passive: true });
                v.addEventListener('loadeddata', updateHeight, { passive: true });
            });
            // keep a reference to remove later on close
            this._onResizeUpdateHeight = updateHeight;
            window.addEventListener('resize', this._onResizeUpdateHeight);
            // initial kick
            setTimeout(updateHeight, 0);
            setTimeout(updateHeight, 200);
        } catch(_) {}

        // Tone down arrows on small screens
        try {
            const nextBtn = modal.querySelector('.media-swiper .swiper-button-next');
            const prevBtn = modal.querySelector('.media-swiper .swiper-button-prev');
            [nextBtn, prevBtn].forEach(btn => {
                if (!btn) return;
                btn.classList.add('opacity-60','hover:opacity-100','transition-opacity','hidden','sm:flex');
            });
        } catch(_) {}
    }

    closeModal() {
        const modal = document.getElementById('docs-modal');
        if (!modal) return;
        modal.classList.add('hidden');
        document.body.classList.remove('modal-open');
        document.documentElement.classList.remove('modal-open');

        if (this.currentSwiper) {
            this.currentSwiper.destroy(true, true);
            this.currentSwiper = null;
        }

        // Remove global listeners
        if (this._onResizeUpdateHeight) {
            try { window.removeEventListener('resize', this._onResizeUpdateHeight); } catch(_) {}
            this._onResizeUpdateHeight = null;
        }

        // Pause all videos when closing
        document.querySelectorAll('#docs-modal video').forEach(v => { try { v.pause(); v.currentTime = 0; } catch(_){} });
    }

    pauseNonActiveVideos() {
        const swiperEl = document.querySelector('.media-swiper');
        if (!swiperEl) return;
        const videos = swiperEl.querySelectorAll('video');
        videos.forEach((v, idx) => {
            const slideEl = v.closest('.swiper-slide');
            const isActive = slideEl && slideEl.classList.contains('swiper-slide-active');
            if (!isActive) { try { v.pause(); v.currentTime = 0; } catch(_){} }
        });
    }

    prepareActiveSlide() {
        const swiperEl = document.querySelector('.media-swiper');
        if (!swiperEl || !this.currentSwiper) return;
        try {
            // Pause non-active first
            this.pauseNonActiveVideos();

            const active = swiperEl.querySelector('.swiper-slide.swiper-slide-active');
            if (!active) return;
            const img = active.querySelector('img');
            const vid = active.querySelector('video');
            if (img) {
                // ensure height recalculation when image shows
                img.addEventListener('load', () => {
                    try { this.currentSwiper.updateAutoHeight(0); } catch(_) {}
                }, { once: true, passive: true });
            }
            if (vid) {
                // Ensure a visible frame and start playback
                const ensureFrame = () => {
                    try { vid.currentTime = Math.min(0.1, (vid.duration || 1) - 0.1); } catch(_) {}
                    try { vid.play().catch(() => {}); } catch(_) {}
                    try { this.currentSwiper.updateAutoHeight(0); } catch(_) {}
                };
                if (vid.readyState >= 1) {
                    ensureFrame();
                } else {
                    vid.addEventListener('loadedmetadata', ensureFrame, { once: true, passive: true });
                    vid.addEventListener('loadeddata', () => {
                        try { this.currentSwiper.updateAutoHeight(0); } catch(_) {}
                    }, { once: true, passive: true });
                }
            }
        } catch(_) {}
    }

    shareContent(title) {
        // Sanitize title parameter
        const safeTitle = this.sanitizeHTML(title || 'Dokumentasi Bina Ummah');

        if (navigator.share) {
            navigator.share({
                title: safeTitle,
                url: window.location.href
            }).catch(err => {
                console.warn('Share failed:', err);
            });
        } else {
            Swal.fire({
                title: 'Bagikan',
                text: 'Salin link ini untuk membagikan: ' + window.location.href,
                icon: 'info',
                confirmButtonColor: '#16a34a',
                confirmButtonText: 'OK'
            });
        }
    }
}

// Auto-initialize untuk halaman dokumentasi
document.addEventListener('DOMContentLoaded', () => {
    // Jika ini adalah halaman dokumentasi (listing/detail), jangan auto-init dengan modal
    // Agar halaman ini memakai inisialisasi khusus di pages/dokumentasi.js (showModal: false)
    if (document.body && document.body.dataset && document.body.dataset.page === 'dokumentasi') {
        return;
    }
    // Prevent multiple initialization
    if (window.documentationGalleryInitialized) return;
    window.documentationGalleryInitialized = true;

    const docsContainer = document.getElementById('gallery-grid');
    if (docsContainer && !window.documentationGallery) {
        window.documentationGallery = new DocumentationGallery('#gallery-grid', {
            showFilters: true,
            showModal: true
        });
    }

    // Untuk beranda (carousel)
    const berandaContainer = document.querySelector('[data-component="docs-carousel"]');
    if (berandaContainer && !window.documentationCarousel) {
        window.documentationCarousel = new DocumentationGallery('[data-component="docs-carousel"]', {
            showFilters: false,
            maxItems: 6,
            layout: 'carousel',
            showModal: true
        });
    }

    // Untuk beranda (section grid 4 item unggulan)
    const homepageDocs = document.getElementById('documentation-gallery-homepage');
    if (homepageDocs && !window.documentationHomepage) {
        window.documentationHomepage = new DocumentationGallery('#documentation-gallery-homepage', {
            showFilters: false,
            showModal: true,
            limit: 4,
            maxItems: 4,
            featured: 1,
            status: 'aktif'
        });
    }
});
