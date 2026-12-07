// assets/js/public/pages/donasi.js
// Donasi page module - moves inline logic from donasi.php into ES module with minimal globals

import { parseAmount, formatRupiah } from '../core/currency.js';

// Fallback assetUrl definition (mirroring beranda.js) to avoid relative path issues when script loaded standalone
if (typeof window !== 'undefined' && !window.assetUrl) {
  try {
    window.assetUrl = function (p) {
      const path = String(p || '').replace(/^\/+/, '');
      const parts = String(window.location.pathname || '/').split('/').filter(Boolean);
      let root = '/';
      const idx = parts.indexOf('public_html');
      if (idx !== -1) {
        root = '/' + parts.slice(0, idx + 1).join('/') + '/';
      } else if (parts.length) {
        root = '/' + parts[0] + '/';
      }
      return (root + path).replace(/\/+/g, '/');
    };
  } catch (_) { /* noop */ }
}

// Build URLs. Untuk path API, utamakan assetUrl('api/...') agar root-relative sesuai base app
function buildUrl(path) {
  const raw = String(path || '');
  // Route API calls through ApiClient to avoid subfolder-relative paths
  if (/^\/?api\//i.test(raw)) {
    const clean = raw.replace(/^\/?api\//i, '');
    // Prefer assetUrl untuk memastikan base path konsisten (subfolder, non-/www)
    if (typeof window !== 'undefined' && typeof window.assetUrl === 'function') {
      return window.assetUrl('api/' + clean);
    }
    if (typeof window !== 'undefined' && window.ApiClient && typeof window.ApiClient.api === 'function') {
      return window.ApiClient.api(clean);
    }
    const base = (typeof window !== 'undefined' && window.BASE_URL) ? String(window.BASE_URL).replace(/\/+$/, '') : '';
    return `${base}/api/${clean}`;
  }
  // Non-API (assets) keep using assetUrl/BASE_URL
  if (typeof window !== 'undefined' && typeof window.assetUrl === 'function') {
    return window.assetUrl(raw);
  }
  const base = (typeof window !== 'undefined' && typeof window.BASE_URL === 'string' && window.BASE_URL)
    ? window.BASE_URL
    : '/';
  return String(base).replace(/\/?$/, '/') + raw.replace(/^\/+/, '');
}

// Normalize program image URL to be subfolder-safe and tolerant to various shapes
function normalizeProgramImageUrl(raw) {
  try {
    if (!raw) return '';
    let v = String(raw).trim();
    if (/^https?:\/\//i.test(v)) return v; // already absolute
    v = v.replace(/^\.+\/+/, '').replace(/^\/+/, '');
    v = v.replace(/^bmtbinaummah\//i, '').replace(/^binaummah\//i, '');
    v = v.replace(/^public_html\//i, '');
    // unify uploads path
    if (/^uploads\//i.test(v)) v = 'assets/' + v;
    // avoid duplicate assets/assets
    v = v.replace(/^assets\/assets\//i, 'assets/');
    // If only filename
    if (!/\//.test(v)) v = 'assets/uploads/program-donasi/' + v;
    // Ensure final absolute using assetUrl if exists
    if (typeof window !== 'undefined' && typeof window.assetUrl === 'function') {
      const abs = window.assetUrl(v);
      // Guarantee leading scheme-less absolute (add origin if starts without http but with /)
      if (!/^https?:\/\//i.test(abs) && abs.startsWith('/')) return abs; // browser will resolve
      return abs;
    }
    return '/' + v.replace(/^\/+/, '');
  } catch (_) { return ''; }
}

// Inject lightweight skeleton + image fallback styles once
try {
  if (typeof document !== 'undefined' && !document.getElementById('donasi-img-skeleton-styles')) {
  const st = document.createElement('style');
  try { const n = document.documentElement.getAttribute('data-csp-nonce'); if(n) st.setAttribute('nonce', n); } catch(_){}
    st.id = 'donasi-img-skeleton-styles';
    st.textContent = `
      .program-card .img-wrapper{position:relative;overflow:hidden;background:#f1f5f9}
      .program-card .img-wrapper.loading::after{content:"";position:absolute;inset:0;background:linear-gradient(110deg,#f1f5f9 8%,#e2e8f0 18%,#f1f5f9 33%);background-size:200% 100%;animation:donasi-shimmer 1.2s linear infinite}
      @keyframes donasi-shimmer{to{background-position:-200% 0}}
      .program-card img.program-image.blur-up{filter:blur(6px);transition:filter .5s ease}
      .program-card img.program-image[data-loaded="true"].blur-up{filter:blur(0)}
      .program-card .fallback-image{background:linear-gradient(to bottom right,#059669,#10b981);color:#fff;font-size:11px;text-shadow:0 1px 2px rgba(0,0,0,.25)}
    `;
    try { if (window.cspNonce) st.setAttribute('nonce', window.cspNonce); } catch(_){}
    document.head.appendChild(st);
  }
} catch(_){}

// Patch global SweetAlert2 agar tidak menambah padding-right ke <body>
// Penyebab layout "melompat/bergeser" saat modal dibuka berkali-kali.
// Dengan scrollbarPadding: false, Swal tidak akan menyuntik padding kompensasi.
try {
  if (typeof window !== 'undefined' && window.Swal && typeof window.Swal.fire === 'function') {
    const __origFire = window.Swal.fire.bind(window.Swal);
    window.Swal.fire = (options = {}, ...rest) => {
      // Pulihkan kemungkinan residu body style dari modal sebelumnya
      try {
        document.body.style.paddingRight = '';
      } catch (_) {}
      // Inject tiny CSS for spinner if Tailwind missing
      try {
        if (!document.getElementById('swal-inline-anim')) {
          const style = document.createElement('style');
          try { const n = document.documentElement.getAttribute('data-csp-nonce'); if(n) style.setAttribute('nonce', n); } catch(_){}
          style.id = 'swal-inline-anim';
          style.textContent = '@keyframes spin{to{transform:rotate(360deg)}} .animate-spin{animation:spin 1s linear infinite}';
          document.head.appendChild(style);
        }
          // Ensure copy buttons inside Swal content are visible (not transparent)
          if (!document.getElementById('donasi-inline-styles')) {
            const style2 = document.createElement('style');
            try { const n = document.documentElement.getAttribute('data-csp-nonce'); if(n) style2.setAttribute('nonce', n); } catch(_){}
            style2.id = 'donasi-inline-styles';
            style2.textContent = `
            .swal2-html-container button[data-copy-va],
            .swal2-html-container button[data-copy-biller],
            .swal2-html-container button[data-copy-billkey] {
              background-color:#059669 !important;
              color:#fff !important;
              border:1px solid #047857 !important;
              border-radius:0.375rem;
              padding:0.25rem 0.5rem;
              font-size:0.75rem; /* text-xs */
              line-height:1rem;
              display:inline-flex;
              align-items:center;
              justify-content:center;
              cursor:pointer;
            }
            .swal2-html-container button[data-copy-va]:hover,
            .swal2-html-container button[data-copy-biller]:hover,
            .swal2-html-container button[data-copy-billkey]:hover {
              background-color:#047857 !important;
            }
            /* Prevent overly tall modals: make content scroll when long */
            .swal2-html-container { max-height: 68vh; overflow:auto; }
            `;
            document.head.appendChild(style2);
          }
      } catch(_){}
      // Pastikan padding kompensasi scrollbar dimatikan
      const patched = { scrollbarPadding: false, ...options };
      return __origFire(patched, ...rest);
    };
  }
} catch (_) { /* noop */ }

// Read CSRF token from meta (header.php injects it)
function getCsrfToken() {
  const el = document.querySelector('meta[name="csrf-token"]');
  return el ? el.getAttribute('content') : '';
}

class DonationPrograms {
  constructor() {
    this.container = document.getElementById('donation-grid');
    this.noResults = document.getElementById('no-results');
    this.filtersContainer = document.getElementById('category-filters');
    this.loadMoreBtn = document.getElementById('load-more-programs');
    this.loadMoreHint = document.getElementById('load-more-programs-hint');

    if (!this.container || !this.noResults) return;

    this.programs = [];
    this.filteredPrograms = [];
    this.currentFilter = 'all';
    // Pagination state
    this.currentPage = 1;
    this.limit = 9; // default items per page
    this.hasMore = false;
    this.loading = false;
    this.init();
  }

  // ...
  async init() {
    // Buttons rendered after categories loaded
    this.setupLoadMore();
    // Load categories mapping from DB for server-side filter
    await this.loadCategories();
    this.renderCategoryButtons();
    this.setupFilterButtons();
    // Initial load (page=1)
    this.currentPage = 1;
    this.loadPrograms({ append: false });
  }

  setupFilterButtons() {
    const buttons = (this.filtersContainer
      ? this.filtersContainer.querySelectorAll('.filter-btn')
      : document.querySelectorAll('.filter-btn'));
    buttons.forEach(btn => {
      btn.addEventListener('click', () => {
        const allBtns = (this.filtersContainer
          ? this.filtersContainer.querySelectorAll('.filter-btn')
          : document.querySelectorAll('.filter-btn'));
        allBtns.forEach(b => {
          b.classList.remove('active', 'bg-green-600', 'text-white');
          b.classList.add('bg-white', 'text-gray-700', 'border', 'border-gray-200');
        });

        btn.classList.add('active', 'bg-green-600', 'text-white');
        btn.classList.remove('bg-white', 'text-gray-700', 'border', 'border-gray-200');

        this.currentFilter = btn.dataset.filter;
        // Reset pagination and reload from API (still filter client-side for now)
        this.currentPage = 1;
        this.programs = [];
        this.filteredPrograms = [];
        this.toggleLoadMoreVisibility(false);
        this.showLoading();
        this.loadPrograms({ append: false });
      });
    });
  }

  setupLoadMore() {
    if (this.loadMoreBtn) {
      this.loadMoreBtn.addEventListener('click', () => {
        if (this.loading || !this.hasMore) return;
        this.currentPage += 1;
        this.setLoadMoreState(true, true);
        this.loadPrograms({ append: true });
      });
    }
  }

  async loadCategories() {
    // Build bidirectional maps for robust mapping
    this.categoriesMap = {}; // name(lowercase) or slug -> id
    this.categoriesById = {}; // id -> { label, slug }
    try {
      const res = await fetch(buildUrl('api/kategori/list.php'));
      if (!res.ok) throw new Error(`HTTP ${res.status}`);
      const json = await res.json();
      if (json.success && Array.isArray(json.data)) {
        json.data.forEach(row => {
          if (!row) return;
          const id = row.id;
          const label = (typeof row.nama_kategori === 'string') ? row.nama_kategori.trim() : '';
          if (!id || !label) return;
          const slug = label.toLowerCase().replace(/\s+/g, '-');
          // forward maps
          this.categoriesMap[label.toLowerCase()] = id;
          this.categoriesMap[slug] = id;
          // reverse map
          this.categoriesById[id] = { label, slug };
        });
      }
    } catch (e) {
      console.warn('[Donasi] Gagal memuat kategori, fallback ke filter client-side saja:', e.message);
    }
  }

  // Ensure a filter button exists for a given category; create it if missing
  ensureCategoryButton(label, slug, id) {
    try {
      if (!this.filtersContainer) return;
      const s = String(slug || '').trim().toLowerCase();
      const name = String(label || '').trim();
      if (!s && !name) return;
      const key = s || name.toLowerCase().replace(/\s+/g, '-');
      // already exists?
      if (this.filtersContainer.querySelector(`.filter-btn[data-filter="${key}"]`)) return;
      // append a new button
      const btn = document.createElement('button');
      btn.className = 'filter-btn px-4 py-1.5 rounded-full bg-white text-gray-700 border border-gray-200 text-sm sm:text-base font-medium transition-all hover:bg-green-50 hover:border-green-300';
      btn.setAttribute('data-filter', key);
      btn.textContent = name || (slug || 'Kategori');
      this.filtersContainer.appendChild(btn);
      // update maps (id optional)
      this.categoriesMap = this.categoriesMap || {};
      this.categoriesById = this.categoriesById || {};
      if (id != null && id !== '') {
        this.categoriesMap[key] = id;
        if (!this.categoriesById[id]) this.categoriesById[id] = { label: name || key, slug: key };
      }
      // rebind click listeners minimally for just the new button
      btn.addEventListener('click', () => {
        const allBtns = (this.filtersContainer
          ? this.filtersContainer.querySelectorAll('.filter-btn')
          : document.querySelectorAll('.filter-btn'));
        allBtns.forEach(b => {
          b.classList.remove('active', 'bg-green-600', 'text-white');
          b.classList.add('bg-white', 'text-gray-700', 'border', 'border-gray-200');
        });
        btn.classList.add('active', 'bg-green-600', 'text-white');
        btn.classList.remove('bg-white', 'text-gray-700', 'border', 'border-gray-200');
        this.currentFilter = key;
        // reload
        this.currentPage = 1;
        this.programs = [];
        this.filteredPrograms = [];
        this.toggleLoadMoreVisibility(false);
        this.showLoading();
        this.loadPrograms({ append: false });
      });
    } catch(_) {}
  }

  renderCategoryButtons() {
    if (!this.filtersContainer) return;
    // Clear existing (keep minimal skeleton if any)
    this.filtersContainer.innerHTML = '';
    // Always include "Semua Program"
  const allBtn = document.createElement('button');
  allBtn.className = 'filter-btn active px-4 py-1.5 rounded-full bg-green-600 text-white text-sm sm:text-base font-medium transition-all';
    allBtn.setAttribute('data-filter', 'all');
    allBtn.textContent = 'Semua Program';
    this.filtersContainer.appendChild(allBtn);
    // Render categories sorted by label
    const items = Object.entries(this.categoriesById || {}).map(([id, meta]) => ({ id: Number(id), ...meta }));
    items.sort((a, b) => a.label.localeCompare(b.label, 'id'));
    items.forEach(({ label, slug }) => {
  const btn = document.createElement('button');
  btn.className = 'filter-btn px-4 py-1.5 rounded-full bg-white text-gray-700 border border-gray-200 text-sm sm:text-base font-medium transition-all hover:bg-green-50 hover:border-green-300';
      btn.setAttribute('data-filter', slug || (label || '').toLowerCase());
      btn.textContent = label || slug || '';
      this.filtersContainer.appendChild(btn);
    });
  }

  async loadPrograms({ append = false } = {}) {
    try {
      this.loading = true;
      const loadingState = document.getElementById('loading-state');
      if (!append && loadingState) loadingState.classList.remove('hidden');

      const params = new URLSearchParams();
      params.set('page', String(this.currentPage));
      params.set('limit', String(this.limit));
      params.set('status', 'aktif');
      // Apply server-side category filter when possible
      const catId = this.getSelectedCategoryId();
      if (catId != null) {
        params.set('kategori', String(catId));
      }
      // Prioritaskan endpoint publik lebih dulu agar tidak spam 403
      let response;
      let url = buildUrl('api/program/public.php') + '?action=list';
      if (params.get('limit')) url += '&limit=' + encodeURIComponent(params.get('limit'));
      response = await fetch(url);
      if (!response.ok) {
        // fallback ke endpoint admin jika publik gagal (mungkin environment lama)
        const adminUrl = buildUrl('api/program/list.php') + '?' + params.toString();
        const adminResp = await fetch(adminUrl, { credentials: 'include' }).catch(()=>null);
        if (!adminResp || !adminResp.ok) throw new Error(`HTTP ${response.status}`);
        response = adminResp;
      }
      const result = await response.json();
      // public.php returns { success, data: { programs: [...]} }
      const payloadPrograms = Array.isArray(result.data)
        ? result.data
        : (result.data && Array.isArray(result.data.programs) ? result.data.programs : []);
      if (result.success && Array.isArray(payloadPrograms)) {
        const newItems = payloadPrograms.map(p => {
          // Normalize collected amount
          const total_terkumpul = (typeof p.collected === 'number')
            ? p.collected
            : (
                parseFloat(p.total_terkumpul) ||
                parseFloat(p.terkumpul) ||
                parseFloat(p.collected_amount) ||
                parseFloat(p.total_donasi) ||
                0
              );
          // Prefer backend-provided category name/slug, otherwise map from kategori_id
          let kategoriNama = p.kategori_nama || '';
          let kategoriSlug = p.kategori_slug || '';
          if ((!kategoriNama || !kategoriSlug) && (p.kategori_id != null) && this.categoriesById) {
            const meta = this.categoriesById[p.kategori_id];
            if (meta) {
              if (!kategoriNama) kategoriNama = meta.label;
              if (!kategoriSlug) kategoriSlug = meta.slug;
            }
          }
          if (!kategoriNama) kategoriNama = 'Umum';
          if (!kategoriSlug) kategoriSlug = 'umum';
          // Resolve image: prefer image_url, fallback to gambar (filename)
          let gambar = undefined;
          if (p.image_url && typeof p.image_url === 'string' && p.image_url.trim() !== '') {
            gambar = p.image_url.trim().startsWith('http')
              ? p.image_url.trim()
              : String(p.image_url).split('/').pop();
          } else if (p.gambar && typeof p.gambar === 'string') {
            gambar = p.gambar;
          }
          // donor count normalization
          const jumlah_donatur = (typeof p.jumlah_donatur === 'number') ? p.jumlah_donatur : (parseInt(p.donor_count, 10) || 0);
          return {
            ...p,
            total_terkumpul,
            kategori: kategoriNama,
            kategori_slug: kategoriSlug,
            gambar,
            jumlah_donatur
          };
        });
        // Discover categories from payload to ensure corresponding buttons exist
        try {
          const seen = new Set();
          newItems.forEach(it => {
            const kk = `${(it.kategori_slug||'').toLowerCase()}|${(it.kategori||'').trim()}`;
            if (seen.has(kk)) return; seen.add(kk);
            const id = it.kategori_id != null ? it.kategori_id : (it.kategoriId != null ? it.kategoriId : null);
            this.ensureCategoryButton(it.kategori || it.kategori_slug, it.kategori_slug, id);
          });
        } catch(_) {}
        if (append) {
          this.programs = [...this.programs, ...newItems];
        } else {
          this.programs = newItems;
        }
        // Update hasMore from pagination
        const pg = result.pagination || {};
        this.hasMore = !!pg.has_next;
        this.toggleLoadMoreVisibility(this.hasMore);

        // Apply client-side filter and render
        this.filterPrograms();
      } else {
        throw new Error(result.message || 'Failed to load programs');
      }
    } catch (err) {
      console.error('Error loading programs:', err);
      this.showError();
    } finally {
      this.loading = false;
      const loadingState = document.getElementById('loading-state');
      if (loadingState) loadingState.classList.add('hidden');
      this.setLoadMoreState(!this.hasMore, false);
    }
  }

  getSelectedCategoryId() {
    if (!this.currentFilter || this.currentFilter === 'all') return null;
    if (!this.categoriesMap) return null;
    const key = String(this.currentFilter).toLowerCase();
    // allow both name and slug lookups
    const id = this.categoriesMap[key];
    return (typeof id === 'number' || typeof id === 'string') ? id : null;
  }

  filterPrograms() {
    // If showing all, no filtering
    if (this.currentFilter === 'all') {
      this.filteredPrograms = [...this.programs];
    } else {
      const normalize = (s) => String(s || '')
        .toLowerCase()
        .normalize('NFD').replace(/\p{Diacritic}+/gu, '')
        .replace(/[^a-z0-9\s-]/g, ' ')
        .replace(/[\s_]+/g, '-')
        .replace(/-+/g, '-')
        .replace(/^-+|-+$/g, '');

      const cf = normalize(this.currentFilter);
      // If server filtered by kategori_id, client-side filter should be redundant but keep safe match
      this.filteredPrograms = this.programs.filter(program => {
        const catName = program.kategori || '';
        const catSlug = program.kategori_slug || '';
        const n1 = normalize(catName);
        const n2 = normalize(catSlug);
        // match hyphen/space-insensitive
        if (n1 === cf || n2 === cf) return true;
        // also accept substring match on name (space vs hyphen tolerant)
        const nameSp = String(catName || '').toLowerCase().replace(/[\s_]+/g, ' ');
        const cfSp = cf.replace(/-/g, ' ');
        return nameSp.includes(cfSp);
      });
    }
    this.renderPrograms();
  }

  renderPrograms() {
    const loadingState = document.getElementById('loading-state');
    if (loadingState) loadingState.classList.add('hidden');
    this.container.innerHTML = '';
    if (this.filteredPrograms.length === 0) {
      this.showNoResults();
      return;
    }
    this.noResults.classList.add('hidden');
    this.filteredPrograms.forEach(program => {
      const card = this.createProgramCard(program);
      this.container.appendChild(card);
    });
    // Initialize lazy loading after cards appended
    this.initLazyLoadImages();
    // Update Load More button visibility based on hasMore
    this.toggleLoadMoreVisibility(this.hasMore && this.filteredPrograms.length > 0);
  }

  initLazyLoadImages() {
    try {
      const imgs = this.container.querySelectorAll('img.program-image[data-src]');

      const attachHandlers = (img, real) => {
        if (!real) return;
        // Prevent duplicate loads
        if (img.__donasiLoaded || img.dataset.loading === 'true') return;
        img.dataset.loading = 'true';
        const wrap = img.closest('.img-wrapper');
        if (wrap) wrap.classList.add('loading');
        // Show fallback placeholder background until real image displays
        const fb = img.parentElement?.querySelector('.fallback-image');
        if (fb) fb.classList.remove('hidden');

        let settled = false;
        const settle = (ok) => {
          if (settled) return; settled = true; clearTimeout(timeoutId);
          img.__donasiLoaded = true;
          if (ok) {
            img.setAttribute('data-loaded', 'true');
            img.removeAttribute('data-loading');
            img.classList.remove('blur-up');
            if (wrap) wrap.classList.remove('loading');
            if (fb) fb.classList.add('hidden');
          } else {
            // fallback
            if (fb) fb.classList.remove('hidden');
            img.classList.add('hidden');
            img.removeAttribute('data-loading');
            if (wrap) wrap.classList.remove('loading');
          }
        };

        // Timeout fallback (network stalled or load event never fires)
        const timeoutId = setTimeout(() => {
          if (!img.complete || !img.naturalWidth) {
            settle(false);
          }
        }, 5000);

        // Use a separate Image object to detect errors more reliably (avoids some lazy race conditions)
        const test = new Image();
        test.onload = () => {
          // Only swap src when confirmed loaded to avoid white flash
            img.src = real; // assign actual image
            settle(true);
        };
        test.onerror = () => settle(false);
        try { test.referrerPolicy = 'no-referrer'; } catch(_){}
        test.src = real;
        // Remove data-src immediately to avoid re-processing
        img.removeAttribute('data-src');
      };

      if (!('IntersectionObserver' in window)) {
        imgs.forEach(img => {
          const real = img.getAttribute('data-src');
          attachHandlers(img, real);
        });
        return;
      }
      const io = new IntersectionObserver((entries, observer) => {
        entries.forEach(entry => {
          if (!entry.isIntersecting) return;
          const img = entry.target;
          const real = img.getAttribute('data-src');
          attachHandlers(img, real);
          observer.unobserve(img);
        });
      }, { rootMargin: '250px 0px 300px 0px', threshold: 0.01 });
      imgs.forEach(img => io.observe(img));

      // Safety net: after 1.2s force load any still-unobserved images (e.g., first screen above the fold in some browsers)
      setTimeout(() => {
        this.container.querySelectorAll('img.program-image[data-src]').forEach(img => {
          const real = img.getAttribute('data-src');
          attachHandlers(img, real);
        });
      }, 1200);
    } catch (_) {}
  }

  createProgramCard(program) {
    const card = document.createElement('div');
  card.className = 'program-card bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden hover:shadow-lg transition-all duration-300';
    card.dataset.category = program.kategori_slug || 'umum';
    if (program.id != null) card.setAttribute('data-program-id', String(program.id));

    // Build slug and program URL
    const toSlug = (s) => String(s || '')
      .toLowerCase()
      .trim()
      .replace(/[^a-z0-9\s-]/g, '')
      .replace(/\s+/g, '-')
      .replace(/-+/g, '-');
    const slug = program.slug || program.program_slug || program.slug_name || toSlug(program.judul || program.title || 'program');
    const programUrl = (typeof window !== 'undefined' && typeof window.assetUrl === 'function')
      ? window.assetUrl('program/' + slug)
      : (String(window.BASE_URL || '/').replace(/\/?$/, '/') + 'program/' + slug);

    const totalTerkumpul = parseFloat(program.total_terkumpul) || 0;
    const targetNominal = parseFloat(program.target_nominal) || 1;
    const percentage = Math.min(100, Math.max(0, (totalTerkumpul / targetNominal) * 100));
    const pct = Math.round(percentage);
    const collected = this.formatCurrency(totalTerkumpul);
    const target = this.formatCurrency(targetNominal);
    const donorCount = program.jumlah_donatur || 0;

    // Resolve program image similar to beranda.js buildProgramImageUrl with robust fallback
    const defaultProgramImg = (typeof window !== 'undefined' && window.assetUrl)
      ? window.assetUrl('assets/images/default-program.jpg')
      : '/assets/images/default-program.jpg';

    const pickImageField = () => {
      const candidates = [program.image_url, program.gambar, program.thumbnail, program.image];
      for (const c of candidates) {
        if (c && typeof c === 'string' && c.trim()) return c.trim();
      }
      return '';
    };
    let rawImg = pickImageField();
    let resolvedImage = '';
    if (rawImg) {
      try {
        if (/^https?:\/\//i.test(rawImg)) {
          resolvedImage = rawImg;
        } else {
          resolvedImage = normalizeProgramImageUrl(rawImg);
        }
      } catch (_) {
        resolvedImage = '';
      }
    }
    if (!resolvedImage) {
      resolvedImage = defaultProgramImg;
    }
    // Force normalization to absolute (avoid relative resolving under /api/program/)
    if (!/^https?:\/\//i.test(resolvedImage)) {
      resolvedImage = normalizeProgramImageUrl(resolvedImage);
    }
    // Strip accidental api/program/ prefix if any (caused by relative resolution earlier)
    resolvedImage = resolvedImage.replace(/\/api\/program\//i, '/');

    // Low-quality placeholder (transparent 1x1) for progressive reveal
    const placeholder = 'data:image/gif;base64,R0lGODlhAQABAAAAACw=';
    const needsLazy = !!resolvedImage; // always true (default fallback assigned), but keep semantic flag
    const imageHtml = needsLazy ? `
        <a href="${programUrl}" class="block img-wrapper loading" aria-label="Lihat detail program">
          <img data-src="${resolvedImage}" src="${placeholder}" alt="${this.escapeHtml(program.judul)}" loading="lazy" decoding="async" width="640" height="360" class="program-image js-img-fallback blur-up w-full h-40 sm:h-48 object-cover block" data-fallback="${defaultProgramImg}" />
          <div class="w-full h-40 sm:h-48 bg-gradient-to-br from-green-500 to-green-700 items-center justify-center text-white fallback-image absolute inset-0" style="display:none">
            <div class="text-center">
              <i class="fas fa-heart text-4xl mb-2"></i>
              <p class="text-sm font-semibold">Program Donasi</p>
              <p class="text-xs opacity-75">${this.escapeHtml(program.judul)}</p>
            </div>
          </div>
        </a>`
      : `
        <a href="${programUrl}" class="block img-wrapper" aria-label="Lihat detail program">
          <div class="w-full h-40 sm:h-48 bg-gradient-to-br from-green-500 to-green-700 flex items-center justify-center text-white">
            <div class="text-center">
              <i class="fas fa-heart text-4xl mb-2"></i>
              <p class="text-sm font-semibold">Program Donasi</p>
              <p class="text-xs opacity-75">${this.escapeHtml(program.judul)}</p>
            </div>
          </div>
        </a>`;

    card.innerHTML = `
      <div class="relative h-40 sm:h-48 overflow-hidden">${imageHtml}
        <div class="absolute top-3 left-3 max-w-[80%]">
          <span class="program-category-badge inline-flex items-center gap-1 bg-green-700/95 backdrop-blur px-3 py-1.5 rounded-full shadow text-[10px] sm:text-xs font-semibold text-white tracking-wide border border-white/20">
            <i class="fas fa-tag text-[10px] opacity-90"></i>
            <span class="whitespace-nowrap truncate" title="${this.escapeHtml(program.kategori || 'Umum')}">${this.escapeHtml(program.kategori || 'Umum')}</span>
          </span>
        </div>
      </div>
      <div class="card-body p-5 flex flex-col">
        <h3 class="text-base sm:text-lg font-semibold text-gray-900 mb-2 line-clamp-2">
          <a href="${programUrl}" class="hover:text-green-700 transition-colors" aria-label="Lihat detail program">${this.escapeHtml(program.judul)}</a>
        </h3>
        <div class="mb-3">
          <div class="flex justify-between items-center mb-1">
            <span class="text-[11px] sm:text-xs text-gray-500">Terkumpul</span>
            <span class="text-[11px] sm:text-xs font-semibold text-green-600 percentage-display">${pct}%</span>
          </div>
        </div>
        <div class="flex justify-between items-center text-[11px] sm:text-sm mb-1">
          <span class="collected-amount font-semibold text-gray-800">${collected}</span>
          <span class="donor-count text-gray-500">${donorCount} Donatur</span>
        </div>
        <div class="text-[10px] sm:text-xs text-gray-500 mb-4">dari ${target}</div>
        <div class="donate-btn-wrapper">
          <a href="${programUrl}" data-role="donate-btn" class="inline-flex items-center justify-center w-full bg-green-600 hover:bg-green-700 text-white py-2.5 px-4 rounded-lg font-semibold text-sm transition-colors duration-300" data-program-id="${program.id}" aria-label="Donasi sekarang">Donasi Sekarang</a>
        </div>
      </div>`;
    // Wire CSP-safe interactions
    try {
      const imgEl = card.querySelector('.program-image');
      if (imgEl) {
        imgEl.addEventListener('error', () => {
          try {
            // Jika sudah pernah fallback sekali, tampilkan overlay fallback.
            const alreadyTried = imgEl.getAttribute('data-fallback-tried') === '1';
            const fb = imgEl.nextElementSibling;
            if (!alreadyTried) {
              // Coba pakai defaultProgramImg langsung agar thumbnail tidak putih.
              imgEl.setAttribute('data-fallback-tried','1');
              const def = imgEl.getAttribute('data-fallback') || '';
              if (def && imgEl.src !== def) {
                imgEl.src = def;
                imgEl.classList.remove('hidden');
                if (fb) { fb.classList.add('hidden'); fb.classList.remove('flex'); }
                return;
              }
            }
            // Final fallback: sembunyikan img, tampilkan overlay
            imgEl.classList.add('hidden');
            if (fb && fb.classList.contains('fallback-image')) { fb.style.display = 'flex'; }
          } catch (e) { /* noop */ }
        });
      }
      const donateBtn = card.querySelector('[data-action="open-donation"]');
      if (donateBtn) {
        donateBtn.addEventListener('click', (e) => {
          // Biarkan navigasi default ke halaman detail program
          // Jika ingin forced navigation via JS:
          // e.preventDefault(); window.location.href = programUrl;
        });
      }
      // Jadikan seluruh card dapat diklik ke halaman detail (tanpa mengganggu link internal)
      card.addEventListener('click', (e) => {
        const tag = (e.target && e.target.tagName) ? e.target.tagName.toLowerCase() : '';
        if (tag === 'a' || e.target.closest('a')) return; // hormati link yang sudah ada
        // If clicking the category tag button, handle filter instead of navigating
        const tagBtn = e.target.closest('.program-tag');
        if (tagBtn) return; // separate handler below
        window.location.href = programUrl;
      });
      // Category tag click -> apply filter
      const tagBtn = card.querySelector('.program-tag');
      if (tagBtn) {
        tagBtn.addEventListener('click', (ev) => {
          ev.preventDefault(); ev.stopPropagation();
          try {
            const slug = String(tagBtn.getAttribute('data-slug') || '').toLowerCase();
            const label = String(tagBtn.getAttribute('data-label') || '').trim();
            // Ensure button exists and then trigger it
            this.ensureCategoryButton(label, slug, program.kategori_id != null ? program.kategori_id : null);
            const btn = this.filtersContainer ? this.filtersContainer.querySelector(`.filter-btn[data-filter="${slug}"]`) : null;
            if (btn) btn.click();
            else {
              // Fallback: set filter and reload even if no UI button
              this.currentFilter = slug || 'all';
              this.currentPage = 1;
              this.programs = [];
              this.filteredPrograms = [];
              this.toggleLoadMoreVisibility(false);
              this.showLoading();
              this.loadPrograms({ append: false });
            }
          } catch(_) {}
        });
      }
    } catch (_) { /* noop */ }
    return card;
  }

  formatCurrency(amount) {
    return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(amount);
  }

  escapeHtml(text) {
    if (typeof text !== 'string') return text;
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
  }

  showNoResults() { this.noResults.classList.remove('hidden'); }

  showError() {
    const loadingState = document.getElementById('loading-state');
    if (loadingState) loadingState.classList.add('hidden');
    this.container.innerHTML = `
      <div class="col-span-full text-center py-12">
        <div class="max-w-md mx-auto">
          <i class="fas fa-exclamation-triangle text-4xl text-red-400 mb-4"></i>
          <h3 class="text-lg font-medium text-gray-900 mb-2">Gagal Memuat Program</h3>
          <p class="text-gray-500 mb-4">Terjadi kesalahan saat memuat program donasi.</p>
          <button id="retry-load-programs" class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-lg">Coba Lagi</button>
        </div>
      </div>`;
    // Bind retry button
    const retry = this.container.querySelector('#retry-load-programs');
    if (retry) retry.addEventListener('click', () => { this.currentPage = 1; this.loadPrograms({ append: false }); });
  }

  // Helpers for UI state
  toggleLoadMoreVisibility(show) {
    if (!this.loadMoreBtn) return;
    if (show) {
      this.loadMoreBtn.classList.remove('hidden');
      if (this.loadMoreHint) this.loadMoreHint.classList.remove('hidden');
    } else {
      this.loadMoreBtn.classList.add('hidden');
      if (this.loadMoreHint) this.loadMoreHint.classList.add('hidden');
    }
  }

  setLoadMoreState(disabled, loading) {
    if (!this.loadMoreBtn) return;
    this.loadMoreBtn.disabled = !!disabled;
    const spinner = this.loadMoreBtn.querySelector('.loading-icon');
    const text = this.loadMoreBtn.querySelector('.button-text');
    if (spinner) spinner.classList.toggle('hidden', !loading);
    if (text) text.textContent = loading ? 'Memuat...' : 'Muat Lebih Banyak Program';
  }

  showLoading() {
    const loadingState = document.getElementById('loading-state');
    if (loadingState) loadingState.classList.remove('hidden');
  }
}

class DonationModal {
  constructor() {
    this.currentProgram = null;
    this.currentDonation = null;
    this.tempDonationData = null;
    this.paymentMethods = [];
    this.currentStep = 1;
    this.init();
  }

  // Generate 3-digit unique code (100-999)
  generateUniqueSuffix() {
    return Math.floor(100 + Math.random() * 900);
  }

  // Apply unique suffix by replacing last 3 digits
  applyUniqueSuffix(baseAmount, suffix) {
    const base = Math.max(0, parseInt(baseAmount || 0, 10));
    const sfx = Math.min(999, Math.max(100, parseInt(suffix || 0, 10)));
    return Math.floor(base / 1000) * 1000 + sfx;
  }

  init() {
    this.loadPaymentMethods();
  }

  async loadPaymentMethods() {
    const url = buildUrl('api/donation-modal.php?action=get_payment_methods');
    try {
      const response = await fetch(url);
      if (!response.ok) {
        console.error(`[DonationModal] loadPaymentMethods HTTP ${response.status} from ${url}`);
        return;
      }
      const text = await response.text();
      let result;
      try { result = JSON.parse(text); } catch (parseErr) {
        console.error('[DonationModal] loadPaymentMethods invalid JSON:', text.substring(0, 200));
        return;
      }
      if (result.success) {
        const list = Array.isArray(result.data) ? result.data : [];
        list.sort((a,b)=>{
          if (a.type_table==='qris_dinamis' && b.type_table!=='qris_dinamis') return -1;
          if (b.type_table==='qris_dinamis' && a.type_table!=='qris_dinamis') return 1;
          return (a.id||0)-(b.id||0);
        });
        this.paymentMethods = list;
      } else {
        console.error('[DonationModal] loadPaymentMethods failed:', result.message);
      }
    } catch (e) {
      console.error('[DonationModal] loadPaymentMethods network error:', e.message, '| URL:', url);
    }
  }

  // WhatsApp no longer used

  async showModal(programId, programTitle) {
    const url = buildUrl(`api/donation-modal.php?action=get_program_detail&program_id=${programId}`);
    try {
      const response = await fetch(url);
      if (!response.ok) {
        console.error(`[DonationModal] showModal HTTP ${response.status} from ${url}`);
        Swal.fire({ icon: 'error', title: 'Error', text: `Server merespon dengan status ${response.status}. Silakan coba lagi.` });
        return;
      }
      const text = await response.text();
      let result;
      try { result = JSON.parse(text); } catch (parseErr) {
        console.error('[DonationModal] showModal invalid JSON:', text.substring(0, 300));
        Swal.fire({ icon: 'error', title: 'Error', text: 'Respon server tidak valid. Silakan coba lagi nanti.' });
        return;
      }
      if (result.success) {
        this.currentProgram = result.data;
        this.currentStep = 1;
        this.showFormModal();
      } else {
        console.error('[DonationModal] showModal API error:', result.message);
        Swal.fire({ icon: 'error', title: 'Error', text: result.message || 'Gagal memuat detail program' });
      }
    } catch (error) {
      console.error('[DonationModal] showModal network error:', error.message, '| URL:', url);
      const isOffline = !navigator.onLine;
      Swal.fire({
        icon: 'error',
        title: isOffline ? 'Tidak Ada Koneksi' : 'Gagal Memuat',
        text: isOffline
          ? 'Periksa koneksi internet Anda dan coba lagi.'
          : 'Gagal menghubungi server. Silakan coba lagi nanti.',
      });
    }
  }

  showFormModal() {
    const collected = this.formatCurrency(this.currentProgram.total_terkumpul || 0);
    const target = this.formatCurrency(this.currentProgram.target_nominal || 0);
    const progress = this.currentProgram.progress || 0;
    const progressPct = Math.round(Math.min(100, Math.max(0, progress)));

  Swal.fire({
      title: 'Donasi untuk Program',
      html: `
        <div class="text-left">
          <div class="bg-gray-50 rounded-lg p-4 mb-6">
            <h3 class="font-semibold text-gray-900 mb-2">${this.escapeHtml(this.currentProgram.judul)}</h3>
            <div class="text-sm text-gray-600 mb-3">
              <div class="flex justify-between"><span>Terkumpul:</span><span class="font-semibold">${collected}</span></div>
              <div class="flex justify-between"><span>Target:</span><span>${target}</span></div>
            </div>
            <div class="w-full bg-gray-200 rounded-full h-2">
              <div class="bg-green-600 h-2 rounded-full w-p-${progressPct}"></div>
            </div>
          </div>
          <form id="donationForm" class="space-y-4">
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">Nama Lengkap *</nlabel>
              <input type="text" id="nama_lengkap" name="nama_lengkap" required class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-green-500" placeholder="Masukkan nama lengkap">
            </div>
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">Nomor WhatsApp *</label>
              <input type="tel" id="nomor_whatsapp" name="nomor_whatsapp" required class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-green-500" placeholder="08xxxxxxxxxx">
            </div>
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">Nominal Donasi *</label>
              <div class="relative">
                <span class="absolute left-3 top-2 text-gray-500">Rp</span>
                <input type="text" id="nominal_donasi" name="nominal_donasi" required inputmode="numeric" autocomplete="off" class="w-full pl-8 pr-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-green-500" placeholder="10.000">
              </div>
              <p class="text-xs text-gray-500 mt-1">Minimal donasi Rp 10.000. Untuk QRIS Dinamis pesan doa & anonim tidak digunakan.</p>
            </div>
            <div class="grid grid-cols-3 gap-2">
              <button type="button" data-amount="50000" class="quick-amount px-3 py-2 text-sm bg-gray-100 hover:bg-green-100 border border-gray-300 rounded-md">Rp 50.000</button>
              <button type="button" data-amount="100000" class="quick-amount px-3 py-2 text-sm bg-gray-100 hover:bg-green-100 border border-gray-300 rounded-md">Rp 100.000</button>
              <button type="button" data-amount="500000" class="quick-amount px-3 py-2 text-sm bg-gray-100 hover:bg-green-100 border border-gray-300 rounded-md">Rp 500.000</button>
            </div>
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">Pesan Doa (Opsional)</label>
              <textarea id="pesan_doa" name="pesan_doa" rows="3" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-green-500" placeholder="Tulis pesan doa untuk program ini..."></textarea>
            </div>
            <div class="flex items-start space-x-3">
              <input type="checkbox" id="anonim" name="anonim" class="mt-1 h-4 w-4 text-green-600 focus:ring-green-500 border-gray-300 rounded">
              <div>
                <label for="anonim" class="text-sm font-medium text-gray-700">Donasi Anonim</label>
                <p class="text-xs text-gray-500">Centang jika Anda tidak ingin nama ditampilkan di daftar donatur</p>
              </div>
            </div>
            <!-- Terms & Conditions Agreement -->
            <div class="flex items-start space-x-3 pt-2 border-t border-gray-100">
              <input type="checkbox" id="terms-agreement" required class="mt-1 h-4 w-4 text-green-600 focus:ring-green-500 border-gray-300 rounded">
              <div class="text-sm text-gray-700">
                <label for="terms-agreement" class="cursor-pointer">
                  Saya telah membaca dan menyetujui
                  <a href="${buildUrl('syarat-ketentuan')}" target="_blank" class="text-green-600 hover:text-green-700 underline font-medium">Syarat & Ketentuan</a>
                  serta
                  <a href="${buildUrl('kebijakan-pengembalian')}" target="_blank" class="text-green-600 hover:text-green-700 underline font-medium">Kebijakan Pengembalian Dana</a>.
                </label>
                <p class="text-xs text-gray-500 mt-1">Dengan mencentang ini, Anda menyetujui semua ketentuan yang berlaku.</p>
              </div>
            </div>
          </form>
        </div>`,
      width: '500px',
      showCancelButton: true,
      confirmButtonText: 'Lanjut ke Pembayaran',
      cancelButtonText: 'Batal',
      confirmButtonColor: '#059669',
      didOpen: () => {
        const waInput = document.getElementById('nomor_whatsapp');
        if (waInput) {
          waInput.addEventListener('input', () => {
            const digits = waInput.value.replace(/[^0-9]/g, '');
            if (waInput.value !== digits) waInput.value = digits;
          });
        }
        const amountInput = document.getElementById('nominal_donasi');
        if (amountInput) {
          amountInput.addEventListener('input', () => {
            const formatted = formatRupiah(amountInput.value);
            amountInput.value = formatted;
            const len = amountInput.value.length;
            if (amountInput.setSelectionRange) amountInput.setSelectionRange(len, len);
          });
        }
        // Bind quick amount buttons
        document.querySelectorAll('.quick-amount[data-amount]')
          .forEach(btn => btn.addEventListener('click', () => {
            const amt = parseInt(btn.getAttribute('data-amount'), 10);
            if (!isNaN(amt)) this.setAmount(amt);
          }));
      },
      preConfirm: () => this.validateForm()
    }).then((result) => { if (result.isConfirmed) this.showPaymentModal(); });
  }

  setAmount(amount) {
    const input = document.getElementById('nominal_donasi');
    if (input) {
      input.value = formatRupiah(amount);
      const len = input.value.length;
      if (input.setSelectionRange) input.setSelectionRange(len, len);
    }
  }

  validateForm() {
    const nama = document.getElementById('nama_lengkap').value.trim();
    const whatsappRaw = document.getElementById('nomor_whatsapp').value.trim();
    const whatsapp = whatsappRaw.replace(/[^0-9]/g, '');
    const nominal = parseAmount(document.getElementById('nominal_donasi').value);
    const anonim = document.getElementById('anonim').checked ? 1 : 0;
  const termsAgreedEl = document.getElementById('terms-agreement');
    if (!nama) { Swal.showValidationMessage('Nama lengkap harus diisi'); return false; }
    if (!whatsapp) { Swal.showValidationMessage('Nomor WhatsApp harus diisi'); return false; }
    if (whatsapp.length < 8 || whatsapp.length > 15) { Swal.showValidationMessage('Nomor WhatsApp tidak valid'); return false; }
    if (!nominal || nominal < 10000) { Swal.showValidationMessage('Nominal donasi minimal Rp 10.000'); return false; }
  if (termsAgreedEl && !termsAgreedEl.checked) { Swal.showValidationMessage('Anda harus menyetujui Syarat & Ketentuan'); return false; }
    // Generate and apply 3-digit unique code to the last three digits
    const uniqueSuffix = this.generateUniqueSuffix();
    const finalNominal = this.applyUniqueSuffix(nominal, uniqueSuffix);
    this.currentDonation = {
      nama_lengkap: nama,
      nomor_whatsapp: whatsapp,
      nominal_donasi: finalNominal,
      base_nominal: nominal,
      kode_unik: uniqueSuffix,
      anonim: anonim, // honor user choice
      pesan_doa: document.getElementById('pesan_doa') ? document.getElementById('pesan_doa').value.trim() : '',
      program_donasi_id: this.currentProgram.id
    };
    return true;
  }

  showPaymentModal() {
    this.currentStep = 2;
    let methodsHtml = '';
    const logoUrl = (name) => {
      if (!name) return '';
      const path = 'assets/images/logo-pembayaran/' + name;
      return buildUrl(path);
    };
  const isNarrow = window.matchMedia && window.matchMedia('(max-width: 500px)').matches;
  if (isNarrow && !document.getElementById('pm-narrow-styles')) {
    try {
      const st = document.createElement('style');
      st.id = 'pm-narrow-styles';
      st.textContent = `
        #payment-method-grid{--pm-w:140px;display:grid;grid-template-columns:repeat(auto-fill,minmax(var(--pm-w),1fr));gap:14px;padding:4px}
        #payment-method-grid .pm-item-narrow{min-width:var(--pm-w);min-height:165px;border-radius:20px;position:relative;overflow:hidden;display:flex;flex-direction:column;align-items:center;justify-content:center;background:#fff;transition:background .18s,border-color .18s,transform .18s;font-size:14px;padding:12px}
        #payment-method-grid .pm-item-narrow:hover{background:#f0fdfa}
        #payment-method-grid .pm-item-narrow.ring{box-shadow:0 0 0 3px #059669 inset;background:#ecfdf5}
        #payment-method-grid .pm-item-narrow .pm-icon{width:100px;height:78px;display:flex;align-items:center;justify-content:center;margin-bottom:4px}
        #payment-method-grid .pm-item-narrow .pm-icon img{max-height:76px;max-width:100%;object-fit:contain;filter:drop-shadow(0 4px 8px rgba(0,0,0,.20))}
        #payment-method-grid .pm-item-narrow .pm-title{font-size:14px;line-height:1.15;margin-top:4px;text-align:center;font-weight:700;color:#0f172a;max-width:120px;word-break:break-word;letter-spacing:.4px}
        #payment-method-grid .pm-item-narrow.ring .pm-title{color:#065f46}
        @media (max-width:480px){#payment-method-grid{gap:12px}}
        @media (max-width:400px){#payment-method-grid{gap:10px}}
        @media (max-width:380px){#payment-method-grid{grid-template-columns:repeat(2,minmax(0,1fr));--pm-w:150px;gap:10px;padding:2px}}
        @media (prefers-reduced-motion:no-preference){#payment-method-grid .pm-item-narrow:active{transform:scale(.95)}}
      `;
      document.head.appendChild(st);
    } catch(_){}
  }
  this.paymentMethods.forEach(method => {
      let methodInfo = '';
      // Determine icon by method
      let icon = '';
      try {
        if (method.type_table === 'qris_dinamis' || method.type_table === 'qris_statis') {
          icon = logoUrl('qris.png');
        } else if (method.kode === 'gopay') {
          icon = logoUrl('gopay.png');
  } else if (method.kode && method.kode.indexOf('va_') === 0) {
          const bank = String(method.kode.replace('va_','')).toLowerCase();
          const map = { bri:'bri.png', bni:'bni.png', mandiri:'mandiri.png', permata:'permata_bank.png' };
          icon = logoUrl(map[bank] || (bank + '.png'));
        } else if (method.type_table === 'rekening_bank') {
          const bankName = (method.bank_name || '').toString().toLowerCase();
          if (!/muamalat/.test(bankName)) {
            // Try infer filename from bank name
            const guess = bankName.replace(/bank\s+/,'').split(' ')[0];
            const map = { bni:'bni.png', bri:'bri.png', mandiri:'mandiri.png', bca:'bca.png', permata:'permata_bank.png', btn:'btn.png', cimb:'cimb.png', danamon:'danamon.png', maybank:'maybank.png', bsi:'bsi.png', bjb:'bjb.png' };
            icon = logoUrl(map[guess] || (guess ? guess + '.png' : ''));
          }
        }
      } catch(_) { icon = ''; }
    // Customize display title: prefer 'QRIS' for qris_dinamis
  let displayTitle = (method.type_table === 'qris_dinamis') ? 'QRIS' : (this.escapeHtml(method.nama_metode));
  if (isNarrow) {
    displayTitle = displayTitle.replace(/^Bank\s+/i,'');
  if (displayTitle.length > 14) displayTitle = displayTitle.slice(0,14);
  }
  if (/^va_permata$/i.test(method.kode)) displayTitle = 'VA PermataBank';
      if (method.type_table === 'rekening_bank') {
        methodInfo = `<div class="text-xs text-gray-500">${this.escapeHtml(method.bank_name)} - ${this.escapeHtml(method.payment_data)} <span class="text-gray-400">a/n</span> ${this.escapeHtml(method.account_name || '')}</div>`;
      } else if (method.type_table === 'qris_statis') {
        methodInfo = `<div class="text-xs text-gray-500">Scan QR Code untuk pembayaran</div>`;
      } else if (method.type_table === 'qris_dinamis') {
        methodInfo = `<div class="text-xs text-green-600">QRIS</div>`;
      } else if (method.kode === 'gopay') {
        methodInfo = `<div class="text-xs text-emerald-600">GoPay (e-Wallet)</div>`;
      } else if (method.kode && method.kode.indexOf('va_') === 0) {
        // Display short label for VA methods
        const bank = method.kode.replace('va_','').toUpperCase();
        methodInfo = `<div class="text-xs text-blue-600">Virtual Account ${bank}</div>`;
      }
  const iconHtml = icon ? `<div class="pm-icon flex items-center justify-center ${isNarrow ? '' : 'w-28 h-20'}"><img src="${icon}" alt="${displayTitle}" class="max-h-full max-w-full object-contain"></div>` : '';
      if (isNarrow) {
        methodsHtml += `
          <label class="pm-item-narrow border border-gray-200 cursor-pointer" title="${displayTitle}">
            <input type="radio" name="payment_method" value="${method.id}" class="sr-only">
            ${iconHtml}
            <span class="pm-title">${displayTitle}</span>
          </label>`;
      } else {
        methodsHtml += `
        <label class="flex items-center justify-between p-3 border border-gray-200 rounded-lg hover:bg-green-50 cursor-pointer">
              <div class="flex items-center flex-1">
                <input type="radio" name="payment_method" value="${method.id}" class="mr-3">
                <div class="flex-1">
          <div class="font-semibold text-base">${displayTitle}</div>
                  ${methodInfo}
                </div>
              </div>
              ${iconHtml}
            </label>`;
      }
    });

    Swal.fire({
      title: 'Pilih Metode Pembayaran',
      html: `
        <div class="text-left">
          <div class="bg-green-50 border border-green-200 rounded-lg p-4 mb-6">
            <h3 class="font-semibold text-green-900 mb-2">Ringkasan Donasi</h3>
            <div class="space-y-1 text-sm">
              <div class="flex justify-between"><span>Nama:</span><span class="font-medium">${this.escapeHtml(this.currentDonation.nama_lengkap)}</span></div>
              <div class="flex justify-between"><span>Program:</span><span class="font-medium">${this.escapeHtml(this.currentProgram.judul)}</span></div>
              <div class="flex justify-between"><span>Nominal:</span><span class="font-bold text-green-700">${this.formatCurrency(this.currentDonation.nominal_donasi)}</span></div>
              <div class="text-xs text-gray-500">Termasuk kode unik: <span class="font-mono">${String(this.currentDonation.kode_unik).padStart(3, '0')}</span> (dari ${this.formatCurrency(this.currentDonation.base_nominal)})</div>
            </div>
          </div>
          <div class="space-y-3">
            <h4 class="font-medium text-gray-900 mb-2">Pilih Metode Pembayaran:</h4>
            <div class="${isNarrow ? 'grid grid-cols-3 gap-4 pt-1 justify-center' : 'space-y-3'}" id="payment-method-grid">${methodsHtml}</div>
          </div>
          <p class="text-xs text-gray-500 mt-4">Dengan melanjutkan, Anda menyetujui <a href="${buildUrl('syarat-ketentuan')}" target="_blank" class="text-green-600 underline">Syarat & Ketentuan</a> dan <a href="${buildUrl('kebijakan-pengembalian')}" target="_blank" class="text-green-600 underline">Kebijakan Pengembalian Dana</a>.</p>
        </div>`,
  width: '560px',
      showCancelButton: true,
      confirmButtonText: 'Proses Donasi',
      cancelButtonText: 'Kembali',
      confirmButtonColor: '#059669',
      preConfirm: () => {
        const selectedMethod = document.querySelector('input[name="payment_method"]:checked');
        if (!selectedMethod) { Swal.showValidationMessage('Pilih metode pembayaran'); return false; }
        const terms = document.getElementById('terms-agreement');
        if (terms && !terms.checked) { Swal.showValidationMessage('Anda harus menyetujui Syarat & Ketentuan'); return false; }
        this.currentDonation.metode_pembayaran_id = parseInt(selectedMethod.value);
        return true;
      }
  }).then((result) => { if (result.isConfirmed) this.preparePaymentInstructions(); else this.showFormModal(); });
  try {
    // Enhance accessibility + click area for compact logo grid
    const grid = document.getElementById('payment-method-grid');
    if (grid) {
      grid.addEventListener('click', (e)=>{
        const label = e.target.closest('label.pm-item-narrow');
        if (!label) return;
        const inp = label.querySelector('input[type="radio"]');
        if (inp) { inp.checked = true; grid.querySelectorAll('label.pm-item-narrow').forEach(l=> l.classList.remove('ring','ring-emerald-500','bg-emerald-50')); label.classList.add('ring','ring-emerald-500','bg-emerald-50'); }
      });
    }
  } catch(_) {}
  }

  async preparePaymentInstructions() {
    try {
      // Stabilized loading: custom spinner ensures animation spins reliably across themes
      Swal.fire({
        title: 'Memproses Data...',
        html: '<div class="flex items-center justify-center mt-2">\n  <svg class="animate-spin h-8 w-8 text-emerald-600" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">\n    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>\n    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>\n  </svg>\n</div>\n<p class="text-sm text-gray-600 mt-3">Mohon tunggu sebentar…</p>',
        allowOutsideClick: false,
        allowEscapeKey: false,
        showConfirmButton: false,
      });
      const formData = new FormData();
      formData.append('action', 'submit_donation');
      for (const [key, value] of Object.entries(this.currentDonation)) formData.append(key, value);
      formData.append('csrf_token', getCsrfToken());
      try { if (/[?&]debug=1/.test(location.search)) { formData.append('debug', '1'); } } catch(_) {}
      const apiUrl = buildUrl('api/donation-modal.php');
      const response = await fetch(apiUrl, { method: 'POST', body: formData, headers: { 'X-CSRF-Token': getCsrfToken() }, credentials: 'same-origin' });
      const text = await response.text();
      let result; try { result = JSON.parse(text); } catch { throw new Error(text.slice(0, 200)); }
      if (result.success) {
        this.tempDonationData = result.data;
        // If selected metode pembayaran adalah qris_dinamis maka langsung create dynamic QR via Midtrans
        const selected = this.paymentMethods.find(m => m.id == this.tempDonationData.metode_pembayaran_id);
        if (selected && selected.type_table === 'qris_dinamis' && window.QRISDinamis) {
          // Tetap tampilkan loading hingga QR siap ditampilkan (hindari flicker)
          // Ensure modal container for QR exists or build minimal
          if (!document.getElementById('modal-qris')) {
            // Inject minimal CSS for our custom QRIS modals (independent of Tailwind)
            if (!document.getElementById('bu-modal-styles')) {
              const css = document.createElement('style');
              css.id = 'bu-modal-styles';
              css.textContent = `
                .bu-overlay{position:fixed;inset:0;display:flex;align-items:center;justify-content:center;background:rgba(0,0,0,0.6);z-index:1000}
                .bu-overlay.hidden{display:none}
                .bu-panel{background:#fff;border-radius:14px;padding:20px;width:92vw;max-width:480px;box-shadow:0 20px 40px rgba(0,0,0,.25)}
                .bu-header{display:flex;align-items:center;justify-content:center;gap:12px}
                .bu-logo{width:56px;height:56px;object-fit:contain}
                .bu-title{font-size:20px;font-weight:700;margin:6px 0 0;color:#111827;text-align:center}
                .bu-sub{font-size:14px;color:#374151;text-align:center}
                .bu-chip{display:inline-block;padding:6px 10px;border-radius:999px;font-size:12px;color:#fff;background:#6b7280}
                .bu-chip.success{background:#059669}
                .bu-chip.fail{background:#dc2626}
                .bu-btn{margin-top:8px;padding:10px 16px;border-radius:8px;font-size:14px;border:none;color:#fff;background:#059669;cursor:pointer}
                .bu-btn:hover{background:#047857}
                #qris-qr-box{min-height:340px;display:flex;align-items:center;justify-content:center}
              `;
              document.head.appendChild(css);
            }
            const wrap = document.createElement('div');
            wrap.id = 'modal-qris';
            wrap.className = 'bu-overlay hidden';
            const qrisLogo = (typeof window !== 'undefined' && typeof window.assetUrl === 'function')
              ? window.assetUrl('assets/images/logo-pembayaran/qris.png')
              : (String(window.BASE_URL || '/').replace(/\/?$/, '/') + 'assets/images/logo-pembayaran/qris.png');
            // Panel compact, QR area lebih besar agar mudah discan
            wrap.innerHTML = '<div class="bu-panel">\n  <div class="bu-header">\n    <img src="'+qrisLogo+'" alt="QRIS" class="bu-logo">\n    <h3 class="bu-title">Scan QRIS</h3>\n  </div>\n  <div id="qris-qr-box"></div>\n  <div class="bu-sub">Kadaluarsa dalam <span id="qris-countdown" style="font-family:monospace;">--:--</span></div>\n  <div style="text-align:center"><button id="qris-cancel" class="bu-btn" style="background:#e5e7eb;color:#111827">Batal</button></div>\n</div>';
            document.body.appendChild(wrap);
            const finish = document.createElement('div');
            finish.id = 'modal-qris-finish';
            finish.className = 'bu-overlay hidden';
            finish.innerHTML = '<div class="bu-panel" style="text-align:center">\n <div class="bu-header">\n   <img src="'+qrisLogo+'" alt="QRIS" class="bu-logo">\n   <span data-status-chip class="bu-chip">Status</span>\n </div>\n <h3 data-status-text class="bu-title">Status Pembayaran</h3>\n <div style="text-align:center"><button id="qris-done" class="bu-btn">Tutup</button></div>\n</div>';
            document.body.appendChild(finish);
            document.getElementById('qris-done').addEventListener('click', () => { finish.classList.add('hidden'); });
            document.getElementById('qris-cancel').addEventListener('click', () => { wrap.classList.add('hidden'); });
          }
          try {
            // Tetap biarkan loader tampil; tutup setelah QR berhasil digambar
            await window.QRISDinamis.initAndCreate({
              program_donasi_id: this.tempDonationData.program_donasi_id,
              nominal: this.tempDonationData.nominal_donasi,
              nama_lengkap: this.tempDonationData.nama_lengkap,
              nomor_whatsapp: this.tempDonationData.nomor_whatsapp,
              pesan_doa: this.tempDonationData.pesan_doa || '',
              anonim: this.tempDonationData.anonim || 0
            });
            setTimeout(()=>{ try{ Swal.close(); }catch(_){} }, 150);
          } catch(e) {
            console.error('QRISDinamis error', e);
            Swal.fire({ icon:'error', title:'QRIS Gagal', text:'Gagal membuat QR dinamis: '+ e.message });
          }
          return; // stop normal flow
        }
        // Helper: start status polling for Midtrans-based methods (GoPay / VA)
        const startMidtransPolling = (reference, opts={}) => {
          try {
            const maxMs = opts.maxMs || 15*60*1000; // 15 minutes safety
            const intervalMs = opts.intervalMs || 8000;
            const start = Date.now();
            const poll = () => {
              if (Date.now() - start > maxMs) return; // stop silently
              fetch(buildUrl('api/donasi/list.php?search='+ encodeURIComponent(reference)))
                .then(r=>r.json()).then(j=>{
                  if (!j.success || !Array.isArray(j.data)) return;
                  const item = j.data.find(d => (d.ref||d.nomor_referensi) === reference);
                  if (!item) return;
                  const st = item.status_donasi || item.status;
                  if (st === 'berhasil') {
                    window.location.href = (window.assetUrl? window.assetUrl('invoice?ref='+reference): '/invoice?ref='+reference);
                  } else if (st === 'gagal' || st === 'expired') {
                    window.location.href = (window.assetUrl? window.assetUrl('invoice?ref='+reference+'&status='+st): '/invoice?ref='+reference+'&status='+st);
                  } else {
                    setTimeout(poll, intervalMs);
                  }
                }).catch(()=> setTimeout(poll, intervalMs));
            };
            setTimeout(poll, intervalMs);
          } catch(_){ /* noop */ }
        };

        // GoPay dynamic handling
  if (selected && selected.kode === 'gopay') {
          try {
            const payload = {
              program_donasi_id: this.tempDonationData.program_donasi_id,
              nominal: this.tempDonationData.nominal_donasi,
              nama_lengkap: this.tempDonationData.nama_lengkap,
              nomor_whatsapp: this.tempDonationData.nomor_whatsapp
            };
            const gopayResp = await fetch(buildUrl('api/gopay/create.php'), {
              method: 'POST',
              headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': getCsrfToken() },
              body: JSON.stringify(payload),
              credentials: 'same-origin'
            });
            const gText = await gopayResp.text();
            let gJson; try { gJson = JSON.parse(gText); } catch { throw new Error(gText.slice(0,200)); }
            if (!gJson.success) throw new Error(gJson.message || 'Gagal membuat transaksi GoPay');
            Swal.close();
            const d = gJson.data || {};
            // Deteksi device: mobile -> buka deeplink; desktop -> tampilkan QR jika tersedia
      const gLogo = (typeof window !== 'undefined' && typeof window.assetUrl === 'function')
              ? window.assetUrl('assets/images/logo-pembayaran/gopay.png')
              : (String(window.BASE_URL || '/').replace(/\/?$/, '/') + 'assets/images/logo-pembayaran/gopay.png');
            const isMobile = /Android|webOS|iPhone|iPad|iPod|BlackBerry|IEMobile|Opera Mini/i.test(navigator.userAgent);
            if (this.currentDonation && this.currentDonation.nomor_referensi) {
              startMidtransPolling(this.currentDonation.nomor_referensi, { intervalMs: 7000 });
            }
            if (isMobile && d.deeplink) {
              // Redirect langsung ke app
              window.location.href = d.deeplink;
              // Tampilkan instruksi ringkas sebagai fallback bila app tak terbuka
              setTimeout(()=>{
                Swal.fire({
                  title: 'Buka Aplikasi GoPay',
                  html: `<div class="text-left space-y-3"><div class="flex items-center space-x-3 mb-1"><img src="${gLogo}" alt="GoPay" class="w-12 h-12 object-contain"><span class="text-sm text-gray-700">GoPay</span></div>
                  <div><span class="text-gray-600 text-sm">Order ID:</span><div class="font-mono text-xs">${this.escapeHtml(d.order_id||'')}</div></div>
                  <div class="text-sm">Nominal: <span class="font-semibold text-green-700">${this.formatCurrency(d.amount||0)}</span></div>
                  <a href="${this.escapeHtml(d.deeplink)}" class="block bg-emerald-600 hover:bg-emerald-700 text-white px-4 py-2 rounded text-center text-sm" target="_blank" rel="noopener">Buka GoPay</a>
                  <p class="text-xs text-gray-500">Jika aplikasi tidak terbuka otomatis, ketuk tombol di atas.</p></div>`,
                  confirmButtonText: 'Tutup',
                  confirmButtonColor: '#059669'
                });
              }, 600);
            } else {
              if (this.currentDonation && this.currentDonation.nomor_referensi) {
                startMidtransPolling(this.currentDonation.nomor_referensi, { intervalMs: 7000 });
              }
              // Desktop/No deeplink: tampilkan QR jika ada, atau link fallback
              let qrHtml = '';
              const rawActions = Array.isArray(d.raw_actions) ? d.raw_actions : [];
              let midtransQr = '';
              for (const a of rawActions) {
                const nm = (a && a.name) ? String(a.name).toLowerCase() : '';
                if (nm.includes('qr')) { midtransQr = a.url || ''; break; }
              }
              if (!midtransQr && d.qr_url) midtransQr = d.qr_url;
              if (midtransQr) {
                // Some Midtrans URLs directly render PNG, use as-is
                const isImg = /\.(png|jpg|jpeg|gif)(\?|$)/i.test(midtransQr);
                if (isImg) {
                  qrHtml = `<img src="${this.escapeHtml(midtransQr)}" alt="GoPay QR" class="mx-auto" width="240" height="240" referrerpolicy="no-referrer" />`;
                } else {
                  const enc = encodeURIComponent(String(midtransQr));
                  const imgSrc = `https://chart.googleapis.com/chart?chs=240x240&cht=qr&chld=M|0&chl=${enc}`;
                  qrHtml = `<img src="${imgSrc}" alt="GoPay QR" class="mx-auto" width="240" height="240" referrerpolicy="no-referrer" />`;
                }
              } else if (d.deeplink) {
                // Generate QR from deeplink when Midtrans didn't send a QR URL
                const enc = encodeURIComponent(String(d.deeplink));
                const imgSrc = `https://chart.googleapis.com/chart?chs=240x240&cht=qr&chld=M|0&chl=${enc}`;
                qrHtml = `<img src="${imgSrc}" alt="GoPay QR" class="mx-auto" width="240" height="240" referrerpolicy="no-referrer" />`;
              }
        Swal.fire({
                title: 'Bayar dengan GoPay',
                html: `<div class="text-left space-y-3">
                  <div class="flex items-center space-x-3 mb-1"><img src="${gLogo}" alt="GoPay" class="w-12 h-12 object-contain"><span class="text-sm text-gray-700">GoPay</span></div>
                  <div><span class="text-gray-600 text-sm">Order ID:</span><div class="font-mono text-xs">${this.escapeHtml(d.order_id || '')}</div></div>
                  <div class="text-sm">Nominal: <span class="font-semibold text-green-700">${this.formatCurrency(d.amount || 0)}</span></div>
          ${qrHtml || (d.deeplink ? `<a href="${this.escapeHtml(d.deeplink)}" class="block bg-emerald-600 hover:bg-emerald-700 text-white px-4 py-2 rounded text-center text-sm" target="_blank" rel="noopener">Buka Aplikasi GoPay (Tab Baru)</a>` : '<div class="text-xs text-gray-500">QR GoPay tidak tersedia</div>')}
                  <p class="text-xs text-gray-500">Setelah pembayaran berhasil, status akan diperbarui otomatis (maks 15 menit).</p>
                </div>`,
                showConfirmButton: true,
                confirmButtonText: 'Tutup',
                confirmButtonColor: '#059669'
              });
            }
          } catch (e) {
            // Jangan penuhi konsol dengan error: tampilkan info ramah pengguna
            console.warn('GoPay warning', e);
            const msg = String(e?.message||'').toLowerCase();
            if (msg.includes('503')) {
              Swal.fire({ icon:'warning', title:'GoPay Gangguan', text:'Layanan GoPay sedang gangguan di pihak Midtrans. Coba lagi sebentar atau pilih metode lain.' });
            } else if (msg.includes('402') || msg.includes('payment channel is not activated')) {
              Swal.fire({ icon:'info', title:'GoPay Belum Aktif', text:'Channel GoPay belum aktif untuk merchant ini. Silakan pilih metode lain.' });
            } else if (msg.includes('401') || msg.includes('unknown merchant')) {
              Swal.fire({ icon:'info', title:'Kredensial Tidak Cocok', text:'Terjadi kendala konfigurasi merchant. Pilih metode lain sementara.' });
            } else {
              Swal.fire({ icon:'error', title:'GoPay Gagal', text:'Gagal membuat transaksi GoPay: '+ e.message });
            }
          }
          return;
        }
        // VA handling (va_bri, va_bni, va_mandiri, va_permata)
  if (selected && selected.kode && selected.kode.indexOf('va_') === 0) {
          try {
            const bankMap = { 'va_bri':'bri', 'va_bni':'bni', 'va_mandiri':'mandiri', 'va_permata':'permata' };
            const bank = bankMap[selected.kode];
            const payload = {
              program_donasi_id: this.tempDonationData.program_donasi_id,
              nominal: this.tempDonationData.nominal_donasi,
              nama_lengkap: this.tempDonationData.nama_lengkap,
              nomor_whatsapp: this.tempDonationData.nomor_whatsapp,
              bank: bank
            };
            const vaResp = await fetch(buildUrl('api/va/create.php'), {
              method: 'POST',
              headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': getCsrfToken() },
              body: JSON.stringify(payload),
              credentials: 'same-origin'
            });
            const vText = await vaResp.text();
            let vJson; try { vJson = JSON.parse(vText); } catch { throw new Error(vText.slice(0,200)); }
            if (!vJson.success) throw new Error(vJson.message || 'Gagal membuat VA');
            Swal.close();
            if (this.currentDonation && this.currentDonation.nomor_referensi) {
              startMidtransPolling(this.currentDonation.nomor_referensi, { intervalMs: 10000 });
            }
            const d = vJson.data || {};
            const banksym = this.escapeHtml(d.bank || 'VA');
            const amount = this.formatCurrency(d.amount || 0);
            let bodyHtml='';
  if (d.bank === 'MANDIRI') {
              const biller = d.biller_code || d.company_code || '';
              const billKey = d.bill_key || '';
              if (biller && billKey) {
      bodyHtml = `<div class="space-y-3 text-left text-sm">
                <div><span class="text-gray-600">Order ID:</span><div class="font-mono text-xs">${this.escapeHtml(d.order_id||'')}</div></div>
                <div>Nominal: <span class="font-semibold text-green-700">${amount}</span></div>
                <div class="bg-gray-50 p-3 rounded border text-xs leading-relaxed">
                  <p class="font-medium mb-1">Instruksi Mandiri:</p>
                  <ol class="list-decimal ml-4 space-y-1">
                    <li>Masuk ke ATM / Internet Banking Mandiri</li>
                    <li>Pilih Bayar / Multi Payment</li>
    <li>Masukkan Biller Code: <span class="font-mono text-2xl font-extrabold tracking-widest text-gray-900 select-all">${this.escapeHtml(biller)}</span> <button type="button" class="ml-2" data-copy-biller="${this.escapeHtml(biller)}">Salin</button></li>
    <li>Masukkan Bill Key: <span class="font-mono text-2xl font-extrabold tracking-widest text-gray-900 select-all">${this.escapeHtml(billKey)}</span> <button type="button" class="ml-2" data-copy-billkey="${this.escapeHtml(billKey)}">Salin</button></li>
                    <li>Konfirmasi nominal: <span class="font-semibold text-green-700">${amount}</span></li>
                    <li>Selesaikan transaksi sebelum 24 jam</li>
                  </ol>
                </div>
                <p class="text-xs text-gray-500">Status akan diperbarui otomatis setelah pembayaran berhasil.</p>
              </div>`;
              } else {
                bodyHtml = `<div class='text-sm text-red-600'>Gagal memperoleh biller code Mandiri dari Midtrans. Coba ulang beberapa detik lagi atau hubungi admin.</div>`;
              }
            } else {
              const vaArr = (d.va_numbers||[]);
              const vaList = vaArr.map((v,i)=>`<div class='flex items-center justify-center gap-2'>
                  <div class='font-mono text-3xl font-extrabold tracking-widest text-gray-900 select-all'>${this.escapeHtml(v)}</div>
                  <button type='button' class='px-2 py-1 text-xs bg-emerald-600 hover:bg-emerald-700 text-white rounded' data-copy-va='${this.escapeHtml(v)}'>Salin</button>
                </div>`).join('');
              // Bank-specific tutorials
              const bankUp = String(d.bank||'').toUpperCase();
              let tutorial = '';
              if (bankUp === 'BRI') {
                tutorial = `<div class="bg-gray-50 p-3 rounded border text-xs leading-relaxed">
                  <p class="font-medium mb-1">Cara Bayar BRI (BRImo/ATM):</p>
                  <ol class="list-decimal ml-4 space-y-1">
                    <li>Buka BRImo / ATM BRI</li>
                    <li>Pilih Menu Pembayaran > Briva / Virtual Account</li>
                    <li>Masukkan Nomor VA di atas</li>
                    <li>Periksa nominal: <span class="font-semibold text-green-700">${amount}</span></li>
                    <li>Konfirmasi dan selesaikan pembayaran</li>
                  </ol>
                </div>`;
              } else if (bankUp === 'BNI') {
                tutorial = `<div class="bg-gray-50 p-3 rounded border text-xs leading-relaxed">
                  <p class="font-medium mb-1">Cara Bayar BNI (BNI Mobile/ATM):</p>
                  <ol class="list-decimal ml-4 space-y-1">
                    <li>Buka BNI Mobile Banking / ATM BNI</li>
                    <li>Pilih Menu Pembayaran > Virtual Account Billing</li>
                    <li>Masukkan Nomor VA di atas</li>
                    <li>Pastikan nominal: <span class="font-semibold text-green-700">${amount}</span></li>
                    <li>Konfirmasi dan selesaikan transaksi</li>
                  </ol>
                </div>`;
        } else if (bankUp === 'PERMATA') {
                tutorial = `<div class="bg-gray-50 p-3 rounded border text-xs leading-relaxed">
          <p class="font-medium mb-1">Cara Bayar PermataBank (PermataMobile X/ATM):</p>
                  <ol class="list-decimal ml-4 space-y-1">
                    <li>Buka PermataMobile X / ATM Permata</li>
                    <li>Pilih Pembayaran > Virtual Account</li>
                    <li>Masukkan Nomor VA di atas</li>
                    <li>Periksa nominal: <span class="font-semibold text-green-700">${amount}</span></li>
                    <li>Konfirmasi pembayaran</li>
                  </ol>
                </div>`;
              }
              bodyHtml = `<div class="space-y-3 text-left text-sm">
                <div><span class="text-gray-600">Order ID:</span><div class="font-mono text-xs">${this.escapeHtml(d.order_id||'')}</div></div>
                <div>Nominal: <span class="font-semibold text-green-700">${amount}</span></div>
                <div class="bg-yellow-50 p-3 rounded border-2 border-yellow-300 text-center">
                  <div class="text-xs mb-1 text-gray-700">Nomor Virtual Account ${banksym}:</div>
                  ${vaList}
                </div>
                ${tutorial}
                <div class="text-xs text-gray-500">Transfer tepat sebesar nominal. VA berlaku 24 jam.</div>
              </div>`;
            }
            // Bank logo mapping (Permata uses permata_bank.png)
            const bankLower = String(d.bank||'').toLowerCase();
            const logoMap = { 'bri':'bri.png', 'bni':'bni.png', 'mandiri':'mandiri.png', 'permata':'permata_bank.png' };
            const logoFile = logoMap[bankLower] || (bankLower ? bankLower + '.png' : '');
            const bankUpAll = String(d.bank||'').toUpperCase();
            const bankLogo = (typeof window !== 'undefined' && typeof window.assetUrl === 'function')
              ? (logoFile ? window.assetUrl('assets/images/logo-pembayaran/'+ logoFile) : '')
              : (logoFile ? (String(window.BASE_URL || '/').replace(/\/?$/, '/') + 'assets/images/logo-pembayaran/'+ logoFile) : '');
            Swal.fire({
              title: 'Instruksi Pembayaran VA',
              html: (bankLogo ? `<div class="flex items-center justify-center space-x-3 mb-2"><img src="${bankLogo}" alt="Bank" class="w-12 h-12 object-contain"><span class="text-sm text-gray-700">${bankUpAll === 'PERMATA' ? 'PermataBank' : 'Virtual Account'}</span></div>` : '') + bodyHtml,
              showConfirmButton: true,
              confirmButtonText: 'Tutup',
              confirmButtonColor: '#059669'
            }).then(()=>{});
            // Aktifkan tombol salin setelah popup muncul
            setTimeout(()=>{
              try {
                // Copy VA numbers
                document.querySelectorAll('[data-copy-va]').forEach(btn=>{
                  btn.addEventListener('click', ()=>{
                    try { navigator.clipboard.writeText(btn.getAttribute('data-copy-va')||''); } catch(_){}
                    btn.textContent = 'Disalin'; setTimeout(()=>btn.textContent='Salin', 1200);
                  });
                });
                // Copy Mandiri biller & bill key
                const billerBtn = document.querySelector('[data-copy-biller]');
                const billKeyBtn = document.querySelector('[data-copy-billkey]');
                if (billerBtn) billerBtn.addEventListener('click', ()=>{
                  try { navigator.clipboard.writeText(billerBtn.getAttribute('data-copy-biller')||''); } catch(_){}
                  billerBtn.textContent = 'Disalin'; setTimeout(()=>billerBtn.textContent='Salin', 1200);
                });
                if (billKeyBtn) billKeyBtn.addEventListener('click', ()=>{
                  try { navigator.clipboard.writeText(billKeyBtn.getAttribute('data-copy-billkey')||''); } catch(_){}
                  billKeyBtn.textContent = 'Disalin'; setTimeout(()=>billKeyBtn.textContent='Salin', 1200);
                });
              } catch(_){}
            }, 50);
          } catch(e) {
            console.warn('VA warning', e);
            const msg = String(e?.message||'').toLowerCase();
            if (msg.includes('505') || msg.includes('unable to create va_number')) {
              Swal.fire({ icon:'info', title:'VA Belum Dapat Dibuat', text:'Midtrans belum dapat membuat VA untuk bank ini. Pastikan channel aktif & konfigurasi sudah lengkap, atau pilih metode lain.' });
            } else if (msg.includes('401') || msg.includes('unknown merchant')) {
              Swal.fire({ icon:'info', title:'Kredensial Tidak Cocok', text:'Terjadi kendala konfigurasi merchant. Pilih metode lain sementara.' });
            } else if (msg.includes('402') || msg.includes('not activated')) {
              Swal.fire({ icon:'info', title:'Channel Belum Aktif', text:'Metode VA belum aktif untuk merchant ini. Silakan pilih metode lain.' });
            } else {
              Swal.fire({ icon:'error', title:'VA Gagal', text:'Gagal membuat Virtual Account: '+ e.message });
            }
          }
          return;
        }
        this.showInstructionsModal();
      }
      else throw new Error(result.message);
    } catch (error) {
      console.error('Error preparing instructions:', error);
      Swal.fire({ icon: 'error', title: 'Error', text: 'Gagal memproses data: ' + error.message });
    }
  }

  showInstructionsModal() {
    this.currentStep = 3;
    const selectedMethod = this.paymentMethods.find(m => m.id == this.tempDonationData.metode_pembayaran_id);
    let paymentInstructions = '';
    if (selectedMethod.type_table === 'qris_statis') {
      // Backend provides filename in payment_data (gambar_qris). Build asset path safely.
      const filename = (selectedMethod.payment_data || '').toString().trim();
      const src = filename
        ? (window.assetUrl ? window.assetUrl('assets/uploads/qris-statis/' + filename)
                           : (String(window.BASE_URL || '/').replace(/\/?$/, '/') + 'assets/uploads/qris-statis/' + filename))
        : (window.assetUrl ? window.assetUrl('assets/images/qris-statis.jpg')
                           : (String(window.BASE_URL || '/').replace(/\/?$/, '/') + 'assets/images/qris-statis.jpg'));
      const qrisLogo = (typeof window !== 'undefined' && typeof window.assetUrl === 'function')
        ? window.assetUrl('assets/images/logo-pembayaran/qris.png')
        : (String(window.BASE_URL || '/').replace(/\/?$/, '/') + 'assets/images/logo-pembayaran/qris.png');
      paymentInstructions = `
        <div class="text-center py-4">
          <div class="flex items-center justify-center space-x-2 mb-2">
            <img src="${qrisLogo}" alt="QRIS" class="w-8 h-8 object-contain">
            <span class="text-sm text-gray-700">QRIS</span>
          </div>
          <img src="${src}" alt="QR Code" class="mx-auto max-w-48 border border-gray-200 rounded-lg">
          <p class="text-sm text-gray-600 mt-2">Scan QR Code untuk pembayaran</p>
        </div>`;
    } else if (selectedMethod.type_table === 'rekening_bank') {
      const bankNameLc = (selectedMethod.bank_name || '').toString().toLowerCase();
      const isMuamalat = /muamalat/.test(bankNameLc);
      let bankLogo = '';
      if (!isMuamalat) {
        const guess = bankNameLc.replace(/bank\s+/,'').split(' ')[0];
        const map = { bni:'bni.png', bri:'bri.png', mandiri:'mandiri.png', bca:'bca.png', permata:'permata_bank.png', btn:'btn.png', cimb:'cimb.png', danamon:'danamon.png', maybank:'maybank.png', bsi:'bsi.png', bjb:'bjb.png' };
        const file = map[guess] || (guess ? guess + '.png' : '');
        bankLogo = file ? (window.assetUrl ? window.assetUrl('assets/images/logo-pembayaran/' + file) : (String(window.BASE_URL || '/').replace(/\/?$/, '/') + 'assets/images/logo-pembayaran/' + file)) : '';
      }
      paymentInstructions = `
        <div class="bg-gray-50 p-4 rounded-lg">
          ${(bankLogo ? `<div class=\"flex items-center space-x-2 mb-2\"><img src=\"${bankLogo}\" alt=\"Bank\" class=\"w-8 h-8 object-contain\"><span class=\"text-sm text-gray-700\">Transfer Bank</span></div>` : '')}
          <h4 class="font-medium text-gray-900 mb-2">Transfer ke Rekening:</h4>
          <div class="space-y-1 text-sm">
            <div class="flex justify-between"><span>Bank:</span><span class="font-medium">${selectedMethod.bank_name}</span></div>
            <div class="flex justify-between"><span>Nomor Rekening:</span><span class="font-medium font-mono">${selectedMethod.payment_data}</span></div>
            <div class="flex justify-between"><span>Atas Nama:</span><span class="font-medium">${selectedMethod.account_name}</span></div>
            <div class="flex justify-between border-t pt-2 mt-2"><span>Nominal Transfer:</span><span class="font-bold text-green-700">${this.formatCurrency(this.tempDonationData.nominal_donasi)}</span></div>
          </div>
        </div>`;
    }

  Swal.fire({
      title: 'Instruksi Pembayaran',
      html: `
        <div class="text-left">
          <div class="bg-blue-50 border border-blue-200 rounded-lg p-4 mb-4">
            <h3 class="font-semibold text-blue-900 mb-2">📋 Status Donasi</h3>
            <div class="text-sm text-blue-700 space-y-1">
              <p><strong>Nomor Referensi:</strong> ${this.tempDonationData.nomor_referensi}</p>
              <p><strong>Status:</strong> Menunggu Verifikasi Admin</p>
              <p><strong>Estimasi Konfirmasi:</strong> Maksimal 1x24 jam</p>
            </div>
          </div>
          ${paymentInstructions}
          <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-4 mt-4">
            <h4 class="font-medium text-yellow-900 mb-2">📱 Langkah Selanjutnya:</h4>
            <ol class="text-sm text-yellow-700 space-y-1">
              <li>1. ✅ Lakukan pembayaran sesuai instruksi di atas</li>
              <li>2. 📸 Siapkan foto bukti pembayaran (maks 500KB)</li>
              <li>3. 👉 Lanjut ke unggah bukti di langkah berikutnya</li>
              <li>4. ⏳ Tunggu konfirmasi admin (maks 1x24 jam)</li>
            </ol>
          </div>
        </div>`,
      width: '500px',
      showCancelButton: true,
      confirmButtonText: 'Lanjut ke Unggah Bukti',
      cancelButtonText: 'Kembali',
      confirmButtonColor: '#059669',
      preConfirm: () => true
    }).then((result) => {
      if (result.isConfirmed) {
        setTimeout(() => this.showUploadProofModal(), 50);
      } else {
        this.showPaymentModal();
      }
    });
  }

  showUploadProofModal() {
    this.currentStep = 4;
    Swal.fire({
      title: 'Unggah Bukti Pembayaran',
      html: `
        <div class="text-left">
          <p class="text-sm text-gray-600 mb-3">Unggah foto bukti transfer Anda untuk mempercepat verifikasi (JPG/PNG/WebP, maks 500KB).</p>
          <input type="file" id="buktiTransfer" accept="image/jpeg,image/png,image/webp" class="w-full block text-sm text-gray-700" />
          <div id="previewWrap" class="mt-3 hidden">
            <img id="previewImg" alt="Preview Bukti" class="max-h-48 rounded-md border" />
          </div>
        </div>`,
      width: '500px',
      allowOutsideClick: false,
      allowEscapeKey: false,
      showCancelButton: true,
      confirmButtonText: 'Konfirmasi Donasi',
      cancelButtonText: 'Kembali',
      confirmButtonColor: '#059669',
      didOpen: () => {
        const input = Swal.getHtmlContainer().querySelector('#buktiTransfer');
        const previewWrap = Swal.getHtmlContainer().querySelector('#previewWrap');
        const previewImg = Swal.getHtmlContainer().querySelector('#previewImg');
        if (input) {
          input.addEventListener('change', () => {
            const f = input.files && input.files[0];
            if (!f) return;
            const max = 500 * 1024;
            const allowed = ['image/jpeg','image/png','image/webp'];
            if (f.size > max) { Swal.showValidationMessage('Ukuran file maksimal 500KB'); input.value = ''; return; }
            if (!allowed.includes(f.type)) { Swal.showValidationMessage('Hanya JPG/PNG/WebP yang diperbolehkan'); input.value = ''; return; }
            const fr = new FileReader();
            fr.onload = () => { previewImg.src = fr.result; previewWrap.classList.remove('hidden'); };
            fr.readAsDataURL(f);
          });
        }
      },
      preConfirm: async () => {
        const input = Swal.getHtmlContainer().querySelector('#buktiTransfer');
        // Require a file to be selected
        if (!input || !input.files || !input.files[0]) {
          Swal.showValidationMessage('Silakan unggah bukti pembayaran terlebih dahulu');
          return false;
        }
        // Upload it
        try {
          const fd = new FormData();
          fd.append('bukti', input.files[0]);
          fd.append('nomor_referensi', this.tempDonationData.nomor_referensi);
          try { if (/[?&]debug=1/.test(location.search)) fd.append('debug', '1'); } catch(_) {}
          fd.append('csrf_token', getCsrfToken());
          const res = await fetch(buildUrl('api/donasi/upload-bukti.php'), { method: 'POST', body: fd, headers: { 'X-CSRF-Token': getCsrfToken() }, credentials: 'same-origin' });
          const json = await res.json();
          if (!res.ok || !json.success) throw new Error(json.message || 'Gagal mengunggah bukti');
          this.tempDonationData.bukti_donasi = json.data.path;
        } catch (e) {
          Swal.showValidationMessage(e.message || 'Gagal mengunggah bukti');
          return false;
        }
        return true;
      }
    }).then((result) => {
      if (result.isConfirmed) this.finalizeConfirmationNoWA();
      else this.showInstructionsModal();
    });
  }

  async finalizeConfirmationNoWA() {
    try {
      Swal.fire({ title: 'Menyimpan Donasi...', allowOutsideClick: false, allowEscapeKey: false, showConfirmButton: false, didOpen: () => Swal.showLoading() });
      const formData = new FormData();
      formData.append('action', 'confirm_donation');
      for (const [key, value] of Object.entries(this.tempDonationData)) formData.append(key, value);
      formData.append('csrf_token', getCsrfToken());
      const response = await fetch(buildUrl('api/donation-modal.php'), { method: 'POST', body: formData, headers: { 'X-CSRF-Token': getCsrfToken() }, credentials: 'same-origin' });
      const text = await response.text();
      let result; try { result = JSON.parse(text); } catch { throw new Error(text.slice(0, 200)); }
      if (result.success) {
        this.showSuccessModalNoWA();
        if (window.donationPrograms && typeof window.donationPrograms.loadPrograms === 'function') {
          window.donationPrograms.currentPage = 1; // reload from first page to reflect updates
          window.donationPrograms.loadPrograms({ append: false });
        }
      } else throw new Error(result.message);
    } catch (error) {
      console.error('Error finalizing confirmation:', error);
      Swal.fire({ icon: 'error', title: 'Error', text: 'Gagal menyimpan donasi: ' + error.message });
    }
  }

  showSuccessModalNoWA() {
    this.currentStep = 5;
    Swal.fire({
      icon: 'success',
      title: 'Donasi Berhasil Dikonfirmasi!',
      html: `
        <div class="text-center">
          <div class="text-green-600 text-lg mb-4">✅ Terima kasih atas donasi Anda!</div>
          <div class="bg-blue-50 border border-blue-200 rounded-lg p-4 mb-4">
            <h3 class="font-semibold text-blue-900 mb-2">📋 Status Donasi</h3>
            <div class="text-sm text-blue-700 space-y-1">
              <p><strong>Nomor Referensi:</strong> ${this.tempDonationData.nomor_referensi}</p>
              <p><strong>Status:</strong> Menunggu Verifikasi Admin</p>
              <p><strong>Estimasi Konfirmasi:</strong> Maksimal 1x24 jam</p>
            </div>
          </div>
          <div class="text-sm text-gray-600">Anda dapat menutup jendela ini. Kami akan menghubungi jika diperlukan.</div>
        </div>`,
      width: '500px',
      confirmButtonText: 'Selesai',
      confirmButtonColor: '#059669',
      allowOutsideClick: false
    });
  }

  // Removed WhatsApp related steps; replaced with upload flow

  formatCurrency(amount) {
    return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(amount);
  }

  escapeHtml(text) {
    if (typeof text !== 'string') return text; const div = document.createElement('div'); div.textContent = text; return div.innerHTML;
  }
}

function initDonasiModule() {
  if (document.body?.dataset?.page !== 'donasi') return;
  if (window.__DONASI_MODULE_INITIALIZED__) return; // double-init guard
  window.__DONASI_MODULE_INITIALIZED__ = true;

  console.debug('[Donasi] Initializing donasi page module');

  // Signal that the ES module is active (for legacy inline script guard)
  window.__DONASI_MODULE__ = true;

  // Expose currency helpers for back-compat
  window.BMTCurrency = window.BMTCurrency || { parseAmount, formatRupiah };

  // Initialize page components
  window.donationPrograms = new DonationPrograms();
  window.donationModal = new DonationModal();

  // Minimal global for buttons created in DOM
  window.showDonationModal = function(programId, programTitle) {
    if (window.donationModal) window.donationModal.showModal(programId, programTitle);
  };

  // After DonationMessages auto-inits, apply page-specific tweaks and start SSE
  setTimeout(() => {
    if (window.donationMessagesComponent) {
      const slowMarqueeStyleId = 'donasi-slow-marquee';
      if (!document.getElementById(slowMarqueeStyleId)) {
        const style = document.createElement('style');
        style.id = slowMarqueeStyleId;
        try { if (window.cspNonce) style.setAttribute('nonce', window.cspNonce); } catch(_) {}
        style.textContent = `#donation-messages-container .marquee-container { animation-duration: 45s !important; animation-timing-function: linear !important; } @media (max-width: 768px) { #donation-messages-container .marquee-container { animation-duration: 60s !important; } }`;
        document.head.appendChild(style);
      }

      const startSSE = () => {
        try {
          if (window.__PUBLIC_DONATION_SSE_STARTED__) return;
          window.__PUBLIC_DONATION_SSE_STARTED__ = true;
          if (window.publicDonationSSE) {
            // Reuse homepage/global instance
            try { window.publicDonationSSE.setComponents({ donationMessages: window.donationMessagesComponent, donationComponent: window.donationPrograms }); } catch(_){}
            return; // already connected
          }
          window.publicSSE = new PublicDonationSSE();
          window.publicSSE.setComponents({ donationMessages: window.donationMessagesComponent, donationComponent: window.donationPrograms });
          window.publicSSE.start();
        } catch (e) { console.error('[Donasi] Gagal memulai PublicDonationSSE:', e); }
      };

      if (typeof PublicDonationSSE !== 'undefined') {
        startSSE();
      } else {
        // Fallback: muat donation-sse.js secara dinamis bila belum tersedia (CSP-safe)
        const s = document.createElement('script');
        s.src = (window.assetUrl ? window.assetUrl('assets/js/public/donation-sse.js') : '/assets/js/public/donation-sse.js') + '?v=' + Date.now();
        try { if (window.cspNonce) s.setAttribute('nonce', window.cspNonce); } catch(_) {}
        s.onload = startSSE;
        document.head.appendChild(s);
      }
    }
  }, 1000);
}

// Expose DonationModal to global for non-donasi pages that reuse this module (e.g., program detail)
try { if (typeof window !== 'undefined') { window.DonationModal = window.DonationModal || DonationModal; } } catch(_) {}

// Init immediately if DOM is already ready, otherwise wait for DOMContentLoaded
if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', initDonasiModule);
} else {
  initDonasiModule();
}

