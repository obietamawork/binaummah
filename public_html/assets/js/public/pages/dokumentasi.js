// assets/js/public/pages/dokumentasi.js
// Page module: Dokumentasi (no dependency on DocumentationGallery)

(function initDokumentasi() {
  if (document.body?.dataset?.page !== 'dokumentasi') return;

  const state = {
    page: 1,
    limit: 12,
    hasMore: true,
    kategoriId: '',
    loading: false,
  };

  const qs = (s) => document.querySelector(s);
  const grid = () => qs('#gallery-grid');
  const loadMoreBtn = () => qs('#docs-load-more');
  const filtersWrap = () => qs('#gallery-filters');
  const isDev = Boolean(window.isDevelopment);

  // Robust asset/base URL: prefer window.assetUrl, else BASE_URL, else '/'
  const assetUrl = (p) => {
    const clean = String(p || '').replace(/^\/+/, '');
    try {
      if (typeof window !== 'undefined' && typeof window.assetUrl === 'function') {
        return window.assetUrl(clean);
      }
    } catch(_) {}
    const base = (typeof window !== 'undefined' && typeof window.BASE_URL === 'string' && window.BASE_URL)
      ? String(window.BASE_URL).replace(/\/?$/, '/')
      : '/';
    return base + clean;
  };
  const defaultThumb = assetUrl('assets/images/default-program.jpg');

  // Ensure a filter button exists (create if missing) and wire click to reload
  function ensureFilterButton(label, id) {
    const wrap = filtersWrap();
    if (!wrap) return;
    const sLabel = String(label || '').trim();
    const key = String(id || sLabel.toLowerCase().replace(/\s+/g,'-'));
    const container = wrap.querySelector('div');
    if (!container) return;
    if (container.querySelector(`.filter-btn[data-id="${key}"]`)) return;
    const b = document.createElement('button');
    b.className = 'filter-btn px-4 py-1.5 rounded-full font-medium text-sm sm:text-base transition-all bg-white text-gray-700 border border-gray-200 hover:bg-green-50 hover:border-green-300';
    b.textContent = sLabel || 'Kategori';
    b.dataset.id = String(id || '');
    b.addEventListener('click', async () => {
      container.querySelectorAll('.filter-btn').forEach((x) => {
        x.className = 'filter-btn px-4 py-1.5 rounded-full font-medium text-sm sm:text-base transition-all bg-white text-gray-700 border border-gray-200 hover:bg-green-50 hover:border-green-300';
      });
      b.className = 'filter-btn px-4 py-1.5 rounded-full font-medium text-sm sm:text-base transition-all bg-green-600 text-white';
      state.kategoriId = b.dataset.id || '';
      state.page = 1; state.hasMore = true;
      await renderPage({ append: false });
    });
    container.appendChild(b);
  }

  // Render skeleton cards while thumbnails are being prefetched
  function renderSkeletons(container, count = 8) {
    const frag = document.createDocumentFragment();
    for (let i = 0; i < count; i++) {
      const sk = document.createElement('div');
      sk.className = 'bg-white rounded-xl overflow-hidden shadow-sm';
      sk.innerHTML = `
        <div class="h-48 bg-gray-200 animate-pulse"></div>
        <div class="p-4 space-y-2">
          <div class="h-5 bg-gray-200 rounded w-3/4 animate-pulse"></div>
          <div class="h-4 bg-gray-200 rounded w-full animate-pulse"></div>
          <div class="h-4 bg-gray-200 rounded w-2/3 animate-pulse"></div>
        </div>`;
      frag.appendChild(sk);
    }
    container.appendChild(frag);
  }

  const escapeHtml = (text) => {
    if (typeof text !== 'string') return text;
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
  };

  const toSlug = (row) => {
    const raw = row.slug || row.slug_dokumentasi || row.slug_dok || row.slug_title || '';
    const s = String(raw).trim();
    if (s) return s;
    const title = String(row.judul || row.title || row.id || '').trim();
    try {
      return title.toLowerCase().normalize('NFD').replace(/\p{Diacritic}+/gu,'').replace(/[^a-z0-9\s-]/g,'').trim().replace(/\s+/g,'-').replace(/-+/g,'-').replace(/^-+|-+$/g,'');
    } catch { return title.toLowerCase().replace(/\s+/g,'-'); }
  };

  const normalizeImgUrl = (raw) => {
    if (!raw) return defaultThumb;
    let v = String(raw).trim();
    if (/^https?:\/\//i.test(v)) return v;
    // strip ./ and leading slashes
    v = v.replace(/^\.\/+/, '').replace(/^\/+/, '');
    // strip public_html/ root prefix
    v = v.replace(/^public_html\//i, '');
    // map uploads/ -> assets/uploads/
    if (/^uploads\//i.test(v)) v = 'assets/' + v;
    // fix accidental duplicate prefix
    v = v.replace(/^assets\/assets\//i, 'assets/');
    return assetUrl(v);
  };

  // Generate a thumbnail (data URL) from the first frame(s) of a video, with retries to avoid black frames
  async function generateVideoThumbnail(src) {
    return new Promise((resolve, reject) => {
      try {
        const video = document.createElement('video');
        video.preload = 'auto';
        video.muted = true;
        video.playsInline = true;
        const attempts = [0.1, 0.5, 1.0];
        const canvas = document.createElement('canvas');
        const ctx = canvas.getContext('2d');

        const tryDraw = (timeIdx = 0) => {
          if (timeIdx >= attempts.length) {
            try {
              const dataUrl = canvas.toDataURL('image/jpeg', 0.8);
              return resolve(dataUrl);
            } catch (e) { return reject(e); }
          }
          const dur = isFinite(video.duration) && video.duration > 0 ? video.duration : 1;
          const t = Math.min(attempts[timeIdx], Math.max(0, dur - 0.1));
          const onSeeked = () => {
            try {
              const w = video.videoWidth || 640;
              const h = video.videoHeight || 360;
              if (!w || !h) { video.removeEventListener('seeked', onSeeked); return tryDraw(timeIdx + 1); }
              canvas.width = w; canvas.height = h;
              ctx.drawImage(video, 0, 0, w, h);
              const px = ctx.getImageData(0, 0, 1, 1).data;
              const sum = (px[0] || 0) + (px[1] || 0) + (px[2] || 0);
              if (sum < 5 && timeIdx + 1 < attempts.length) {
                video.removeEventListener('seeked', onSeeked);
                return tryDraw(timeIdx + 1);
              }
              const dataUrl = canvas.toDataURL('image/jpeg', 0.8);
              video.removeEventListener('seeked', onSeeked);
              resolve(dataUrl);
            } catch (e) {
              video.removeEventListener('seeked', onSeeked);
              tryDraw(timeIdx + 1);
            }
          };
          video.addEventListener('seeked', onSeeked, { once: true });
          try { video.currentTime = t; } catch (_) { tryDraw(timeIdx + 1); }
        };

        video.addEventListener('loadedmetadata', () => tryDraw(0), { once: true });
        video.addEventListener('error', () => reject(new Error('Video load error')));
        video.src = src;
      } catch (e) { reject(e); }
    });
  }

  async function fetchList({ page = 1, limit = 12, kategori = '' } = {}) {
    const base = assetUrl('');
    const buildUrl = (withStatus = true) => {
      const p = new URLSearchParams({ limit: String(limit), page: String(page) });
      if (withStatus) p.set('status', 'aktif');
      if (kategori) p.set('kategori', String(kategori));
      return `${base}api/dokumentasi/list.php?${p.toString()}`;
    };

    const extract = (json) => {
      // Try a variety of common shapes
      if (Array.isArray(json)) return json;
      if (Array.isArray(json?.data)) return json.data;
      if (Array.isArray(json?.items)) return json.items;
      if (Array.isArray(json?.data?.items)) return json.data.items;
      if (Array.isArray(json?.data?.list)) return json.data.list;
      if (Array.isArray(json?.list)) return json.list;
      if (Array.isArray(json?.records)) return json.records;
      if (Array.isArray(json?.data?.records)) return json.data.records;
      // Laravel-style paginator: { data: { data: [...] } }
      if (Array.isArray(json?.data?.data)) return json.data.data;
      return [];
    };

    // First attempt: with status filter
    try {
      const res1 = await fetch(buildUrl(true), { headers: { 'Accept': 'application/json' } });
      const j1 = await res1.json().catch(() => ({}));
      let items = extract(j1);
      if (items.length) return items;
      // Retry without status filter
      const res2 = await fetch(buildUrl(false), { headers: { 'Accept': 'application/json' } });
      const j2 = await res2.json().catch(() => ({}));
      items = extract(j2);
      return items;
    } catch (_) {
      return [];
    }
  }

  async function fetchDetailMediaFirstUrl(id) {
    try {
      const base = assetUrl('');
      const url = `${base}api/dokumentasi/detail.php?id=${encodeURIComponent(id)}`;
      const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
      const json = await res.json();
      const media = Array.isArray(json?.data?.media) ? json.data.media : [];
      if (!media.length) return '';
      const first = media[0];
      const raw = first.file_path || first.url || first.nama || '';
      const tipe = (first.tipe || first.type || '').toString().toLowerCase();
      const resolved = normalizeImgUrl(raw);
      if (!resolved) return '';
      if (tipe === 'video') {
        try { return await generateVideoThumbnail(resolved); } catch { return ''; }
      }
      return resolved;
    } catch { return ''; }
  }

  function createCard(row, thumbUrl) {
    const title = String(row.judul || row.title || '').trim();
    const desc = String(row.deskripsi || row.description || '').trim();
    const date = String(row.tanggal_kegiatan || row.tanggal_dibuat || '').trim();
    const slug = toSlug(row);
    const href = assetUrl('') + 'artikel/' + encodeURIComponent(slug || String(row.id || ''));

    const div = document.createElement('div');
    div.className = 'bg-white rounded-xl overflow-hidden shadow-lg hover:shadow-xl transition-all duration-300 transform hover:-translate-y-1';
    const kat = String(row.nama_kategori || '').trim();
    const catBtn = kat ? `<button type="button" class="doc-tag absolute top-3 left-3 z-10 bg-green-600 text-white px-3 py-1 rounded-full text-xs font-medium" data-id="${String(row.kategori_id || '')}" data-label="${escapeHtml(kat)}">${escapeHtml(kat)}</button>` : '';
    div.innerHTML = `
      <a href="${href}" class="block relative h-48">
        ${catBtn}
        <img src="${escapeHtml(thumbUrl || defaultThumb)}" alt="${escapeHtml(title)}" class="w-full h-full object-cover" loading="lazy" decoding="async" fetchpriority="low">
        <div class="absolute inset-0 bg-gradient-to-t from-black/50 to-transparent opacity-0 hover:opacity-100 transition-opacity"></div>
      </a>
      <div class="p-4">
        <h3 class="text-base font-semibold text-gray-900 mb-2 line-clamp-2">${escapeHtml(title)}</h3>
        <p class="text-xs sm:text-sm text-gray-600 mb-2 line-clamp-3">${escapeHtml(desc)}</p>
        <div class="text-[11px] sm:text-xs text-gray-500">${escapeHtml(date)}</div>
      </div>`;
    // Make card clickable
    div.addEventListener('click', (e) => {
      if (e.target && typeof e.target.closest === 'function' && (e.target.closest('a') || e.target.closest('.doc-tag'))) return;
      window.location.href = href;
    });
    // Tag button click -> apply filter
    try {
      const tagBtn = div.querySelector('.doc-tag');
      if (tagBtn) {
        tagBtn.addEventListener('click', async (ev) => {
          ev.preventDefault(); ev.stopPropagation();
          const id = tagBtn.getAttribute('data-id') || '';
          const label = tagBtn.getAttribute('data-label') || '';
          ensureFilterButton(label, id);
          const wrap = filtersWrap();
          const container = wrap ? wrap.querySelector('div') : null;
          const target = container ? container.querySelector(`.filter-btn[data-id="${String(id)}"]`) : null;
          if (target) target.click();
          else {
            state.kategoriId = String(id || '');
            state.page = 1; state.hasMore = true;
            await renderPage({ append: false });
          }
        });
      }
    } catch(_) {}
    return div;
  }

  function setLoading(on) {
    const btn = loadMoreBtn();
    if (!btn) return;
    const icon = btn.querySelector('.loading-icon');
    if (on) { icon && icon.classList.remove('hidden'); btn.disabled = true; }
    else { icon && icon.classList.add('hidden'); btn.disabled = false; }
  }

  function refreshLoadMore() {
    const btn = loadMoreBtn();
    if (!btn) return;
    if (state.hasMore) { btn.classList.remove('hidden'); btn.disabled = false; }
    else { btn.classList.add('hidden'); btn.disabled = true; }
  }

  async function renderPage({ append = false } = {}) {
    if (state.loading) return;
    state.loading = true;
    if (!append) state.page = 1;
    try {
      const items = await fetchList({ page: state.page, limit: state.limit, kategori: state.kategoriId });
      state.hasMore = items.length >= state.limit;
      const container = grid();
      if (!container) return;
      if (!append) container.innerHTML = '';
      if (!items.length && !append) {
        container.innerHTML = `
          <div class="col-span-full text-center py-8">
            <div class="bg-white rounded-xl border border-dashed border-gray-300 p-8 text-gray-600">Belum ada dokumentasi untuk ditampilkan.</div>
          </div>`;
      } else {
        // Show skeletons while prefetching
        if (!append) renderSkeletons(container, Math.min(items.length || state.limit, state.limit));
        // Prefetch thumbnails (image or generated video frame) to avoid flicker
        const thumbs = await Promise.all(items.map(async (row) => {
          const u = await fetchDetailMediaFirstUrl(row.id).catch(() => '');
          return { row, thumb: u || '' };
        }));
        if (!append) container.innerHTML = '';
        thumbs.forEach(({ row, thumb }) => container.appendChild(createCard(row, thumb || defaultThumb)));
      }
      refreshLoadMore();
    } catch (e) {
      if (isDev) console.warn('[Dokumentasi] Failed to load items:', e);
    } finally {
      state.loading = false;
    }
  }

  async function renderFilters() {
    const wrap = filtersWrap();
    if (!wrap) return;
    try {
      const base = assetUrl('');
      const res = await fetch(base + 'api/kategori/list.php', { headers: { 'Accept': 'application/json' } });
      const json = await res.json();
      const rows = Array.isArray(json?.data) ? json.data : [];
      const categories = rows.map(r => ({ id: r.id, label: String(r.nama_kategori || '').trim() })).filter(c => c.label);

      const container = document.createElement('div');
      container.className = 'flex flex-wrap gap-3 justify-center mb-8';

      const makeBtn = (label, id) => {
        const b = document.createElement('button');
        b.className = id === ''
          ? 'filter-btn px-4 py-1.5 rounded-full font-medium text-sm sm:text-base transition-all bg-green-600 text-white'
          : 'filter-btn px-4 py-1.5 rounded-full font-medium text-sm sm:text-base transition-all bg-white text-gray-700 border border-gray-200 hover:bg-green-50 hover:border-green-300';
        b.textContent = label;
        b.dataset.id = String(id);
        b.addEventListener('click', async () => {
          // update active states
          container.querySelectorAll('.filter-btn').forEach((x) => {
            x.className = 'filter-btn px-4 py-1.5 rounded-full font-medium text-sm sm:text-base transition-all bg-white text-gray-700 border border-gray-200 hover:bg-green-50 hover:border-green-300';
          });
          b.className = 'filter-btn px-4 py-1.5 rounded-full font-medium text-sm sm:text-base transition-all bg-green-600 text-white';
          state.kategoriId = b.dataset.id || '';
          state.page = 1; state.hasMore = true;
          await renderPage({ append: false });
        });
        return b;
      };

      container.appendChild(makeBtn('Semua', ''));
      categories.forEach(c => container.appendChild(makeBtn(c.label, c.id)));
      wrap.innerHTML = '';
      wrap.appendChild(container);
    } catch (e) {
      if (isDev) console.warn('[Dokumentasi] Failed to load categories:', e);
    }
  }

  function onReady() {
    // Initial render
    renderFilters();
    renderPage({ append: false });
    const btn = loadMoreBtn();
    if (btn) {
      btn.addEventListener('click', async () => {
        if (!state.hasMore || state.loading) return;
        setLoading(true);
        try {
          state.page += 1;
          await renderPage({ append: true });
        } finally {
          setLoading(false);
        }
      });
    }
  }

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', onReady);
  else onReady();
})();
