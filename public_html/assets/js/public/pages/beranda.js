// assets/js/public/pages/beranda.js
// Homepage module: initializes donation cards, documentation gallery, donation messages, and SSE
// Guards against double-initialization and legacy script conflicts.

(function () {
  // Ensure a subfolder-safe assetUrl helper exists globally
  if (!window.assetUrl) {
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
  const STATE = {
    initialized: false,
  };

  // Map legacy hero filenames (hero-1.png etc.) to uploaded variants if 404
  function legacyHeroAlias(url){
    try {
      if(!url) return url;
      if(/\/assets\/images\/hero-(\d+)\.png$/i.test(url)){
        // We now store hero images in assets/uploads/hero-images/hero_#_* pattern.
        // Provide a lightweight HEAD probe once; if 404, swap to first matching uploaded hero.
        const cached = sessionStorage.getItem('hero-alias:'+url);
        if(cached) return cached;
        const num = url.match(/hero-(\d+)\.png$/i)[1];
        // Build a guess list
        const base = (window.assetUrl? window.assetUrl('assets/uploads/hero-images/') : '/assets/uploads/hero-images/');
        const list = [1,2,3].map(n=>({n, prefix:'hero_'+n+'_'})).filter(o=>String(o.n)===String(num));
        if(list.length){
          // We can't know exact hash; fallback to wildcard fetch list endpoint if exists in future.
          // For now just try to find any element in DOM preload hints
          const cand = Array.from(document.querySelectorAll('link[rel="preload"], img[data-hero]')).map(e=>e.getAttribute('data-src')||e.src||'').find(s=> s.includes('hero_'+num+'_'));
          if(cand){ sessionStorage.setItem('hero-alias:'+url, cand); return cand; }
        }
      }
    }catch(_){ }
    return url;
  }

  // Normalize documentation/media URL (subfolder-safe)
  const normalizeDocMediaUrl = (raw) => {
    if (!raw) return '';
    try {
      let v = String(raw).trim();
      if (/^https?:\/\//i.test(v)) return v; // absolute
      v = v.replace(/^\.\/+/, '').replace(/^\/+/, '');
      // remove common build roots
      v = v.replace(/^binaummah\/public_html\//i, '').replace(/^public_html\//i, '');
      // map uploads/ -> assets/uploads/
      if (/^uploads\//i.test(v)) v = 'assets/' + v;
      // fix duplicate assets/assets
      v = v.replace(/^assets\/assets\//i, 'assets/');
  let out = window.assetUrl ? window.assetUrl(v) : ('/' + v);
  out = legacyHeroAlias(out);
  return out;
    } catch (_) {
      return '';
    }
  };

  // Normalize image URL for program cards (subfolder-safe)
  const buildProgramImageUrl = (raw) => {
    const fallback = window.assetUrl ? window.assetUrl('assets/images/default-program.jpg') : '/assets/images/default-program.jpg';
    if (!raw) return fallback;
    try {
      let v = String(raw).trim();
      if (/^https?:\/\//i.test(v)) return v;
      v = v.replace(/^\.\/+/, '').replace(/^\/+/, '');
      v = v.replace(/^bmtbinaummah\//i, '').replace(/^binaummah\//i, '');
      v = v.replace(/^public_html\//i, '');
      if (/^uploads\//i.test(v)) v = 'assets/' + v;
      v = v.replace(/^assets\/assets\//i, 'assets/');
      // If only a filename (no slash), assume primary program-donasi folder
      if (!/\//.test(v)) v = 'assets/uploads/program-donasi/' + v;
      // Guarantee gambar_program subfolder preserved (no extra stripping needed)
      // Force root-relative via assetUrl
  const abs = window.assetUrl ? window.assetUrl(v) : '/' + v.replace(/^\/+/, '');
  return legacyHeroAlias(abs);
    } catch(_) { return fallback; }
  };

  // Environment flag (injected in header.php)
  const isDev = Boolean(window.isDevelopment);

  // Utils
  const once = (id) => {
    const key = `__bmthome_once_${id}`;
    if (window[key]) return false;
    window[key] = true;
    return true;
  };

  const qs = (sel) => document.querySelector(sel);
  const qsa = (sel) => Array.from(document.querySelectorAll(sel));

  const escapeHtml = (text) => {
    if (typeof text !== 'string') return text;
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
  };

  // Build slug and program URL helpers
  const toSlug = (str) => {
    try {
      return String(str || '')
        .toLowerCase()
        .normalize('NFD').replace(/\p{Diacritic}+/gu, '')
        .replace(/[^a-z0-9\s-]/g, '')
        .trim()
        .replace(/\s+/g, '-')
        .replace(/-+/g, '-')
        .replace(/^-+|-+$/g, '');
    } catch (_) { return String(str || '').toLowerCase().replace(/\s+/g, '-'); }
  };
  const buildProgramUrl = (program) => {
    const slug = program?.slug || program?.seo_slug || program?.program_slug || toSlug(program?.judul || program?.title || String(program?.id || ''));
    const base = window.assetUrl ? window.assetUrl('') : '/';
    return `${base}program/${slug}`;
  };

  const formatCurrencyCompact = (amount) => {
    if (typeof amount !== 'number') return amount;
    if (amount >= 1_000_000_000) return 'Rp ' + (amount / 1_000_000_000).toFixed(1) + 'M+';
    if (amount >= 1_000_000) return 'Rp ' + (amount / 1_000_000).toFixed(1) + 'Jt+';
    if (amount >= 1_000) return 'Rp ' + (amount / 1_000).toFixed(0) + 'K+';
    return 'Rp ' + amount.toLocaleString('id-ID');
  };

  // Donation Cards (3 items)
  function initHeroNativeSlider() {
    try {
      const container = qs('.hero-swiper');
      if (!container) return;
      if (window.__hero_native_inited) return;

      const wrapper = container.querySelector('.swiper-wrapper');
      if (!wrapper) return;
      const slides = Array.from(wrapper.children || []);
      if (!slides.length) return;

      // Ensure proper layout using Tailwind utility classes (no inline styles)
      container.classList.add('relative');
      wrapper.classList.add('relative', 'w-full', 'h-full');
      slides.forEach((s) => {
        s.classList.add('absolute', 'inset-0', 'opacity-0', 'transition', 'ease-out', 'transform', 'scale-95');
        // Set transition duration to 2000ms for smoother animation
        try { s.style.transitionDuration = '2000ms'; } catch(_) {}
      });

      // Pagination bullets
      const pag = container.querySelector('.swiper-pagination');
      const nextBtn = container.querySelector('.swiper-button-next');
      const prevBtn = container.querySelector('.swiper-button-prev');

      let idx = 0;
      const show = (i) => {
        slides.forEach((s, k) => {
          if (k === i) {
            s.classList.add('opacity-100', 'scale-100');
            s.classList.remove('opacity-0', 'scale-95');
          } else {
            s.classList.add('opacity-0', 'scale-95');
            s.classList.remove('opacity-100', 'scale-100');
          }
        });
        if (pag && pag.children.length === slides.length) {
          Array.from(pag.children).forEach((b, k) => {
            if (k === i) b.classList.add('!bg-white'); else b.classList.remove('!bg-white');
          });
        }
        idx = i;
      };

      // Build pagination dots if container exists
      if (pag) {
        pag.classList.add('flex', 'items-center', 'justify-center', 'gap-2');
        pag.innerHTML = '';
        slides.forEach((_, k) => {
          const dot = document.createElement('button');
          dot.setAttribute('type', 'button');
          dot.className = 'w-2.5 h-2.5 rounded-full bg-white/60 hover:bg-white/80 focus:outline-none focus:ring-2 focus:ring-white/60';
          dot.addEventListener('click', () => { stopAuto(); show(k); startAuto(); });
          pag.appendChild(dot);
        });
      }

      const next = () => show((idx + 1) % slides.length);
      const prev = () => show((idx - 1 + slides.length) % slides.length);
      if (nextBtn) nextBtn.addEventListener('click', () => { stopAuto(); next(); startAuto(); });
      if (prevBtn) prevBtn.addEventListener('click', () => { stopAuto(); prev(); startAuto(); });

      let timer = null;
      // Autoplay interval 2000ms
      const startAuto = () => { timer = setInterval(next, 2000); };
      const stopAuto = () => { if (timer) { clearInterval(timer); timer = null; } };

      container.addEventListener('mouseenter', stopAuto);
      container.addEventListener('mouseleave', startAuto);

      show(0);
      startAuto();
      // Mark as ready to reveal container (CSS hides until .is-ready)
      try { container.classList.add('is-ready'); } catch(_) {}
      window.__hero_native_inited = true;
      if (isDev) console.log('[Beranda] Hero Native Slider initialized');
    } catch (e) {
      if (isDev) console.warn('[Beranda] Failed to init native slider:', e);
    }
  }

  function initHeroSwiper() {
    try {
      const el = qs('.hero-swiper');
      if (!el) return;
      // Jika sudah pernah dibuat, musnahkan terlebih dahulu untuk mencegah duplikasi bullet/pagination
      if (window.heroSwiper && typeof window.heroSwiper.destroy === 'function') {
        try { window.heroSwiper.destroy(true, true); } catch (_) {}
        window.heroSwiper = null;
        window.__hero_swiper_inited = false;
      }
      if (window.__hero_swiper_inited) return;
      // TUNGGU Swiper siap sebelum init untuk hindari fallback prematur di desktop
      if (typeof window.Swiper !== 'function') {
        window.__hero_swiper_retry = (window.__hero_swiper_retry || 0) + 1;
        if (window.__hero_swiper_retry <= 20) { // ~3s total jika 150ms interval
          return setTimeout(initHeroSwiper, 150);
        }
        // Terakhir: benar-benar fallback ke native bila Swiper tak tersedia
        return initHeroNativeSlider();
      }

      // Bersihkan pagination lama (jika ada) agar Swiper tidak menduplikasi bullet
      try {
        const pagEl = el.querySelector('.swiper-pagination');
        if (pagEl) pagEl.innerHTML = '';
      } catch (_) {}

      // Init Swiper (minimal, stable config)
      const swiper = new window.Swiper(el, {
        loop: false, // disable native loop
        rewind: true, // let Swiper wrap around on boundaries
        preloadImages: true,
        lazy: false,
        speed: 600,
        // Autoplay aktif di semua perangkat (mobile & desktop)
        autoplay: { delay: 2000, disableOnInteraction: true, pauseOnMouseEnter: false, stopOnLastSlide: false, waitForTransition: true },
        pagination: { el: el.querySelector('.swiper-pagination'), type: 'bullets', clickable: true },
        navigation: { nextEl: el.querySelector('.swiper-button-next'), prevEl: el.querySelector('.swiper-button-prev') },
        effect: 'slide',
        slidesPerView: 1,
        allowTouchMove: true,
        preventClicks: true,
        preventClicksPropagation: true,
        watchSlidesProgress: true,
        updateOnWindowResize: true,
        a11y: false,
        resistanceRatio: 0,
        on: {
          imagesReady() { try { el.classList.add('is-ready'); } catch (_) {} },
          slideChangeTransitionEnd(sw) { try { if (sw.autoplay && sw.autoplay.running === false) sw.autoplay.start(); } catch (_) {} },
          touchEnd(sw) { try { if (sw.autoplay && sw.autoplay.running === false) sw.autoplay.start(); } catch (_) {} },
        },
      });

      // Pastikan autoplay berjalan setelah init (semua perangkat)
      try { if (swiper.autoplay && !swiper.autoplay.running) swiper.autoplay.start(); } catch (_) {}

      // Resume autoplay saat tab kembali terlihat
      try {
        document.addEventListener('visibilitychange', () => {
          try {
            if (document.visibilityState === 'visible' && swiper?.autoplay && !swiper.autoplay.running) {
              swiper.autoplay.start();
            }
          } catch (_) {}
        });
      } catch (_) {}

      // Hapus handler nav kustom: biarkan Swiper navigation + rewind yang menangani

      // Pause on hover handled by autoplay.pauseOnMouseEnter to avoid double listeners

      // Catatan: Handler klik/touch kustom dihapus agar tidak mengganggu Swiper

      window.__hero_swiper_inited = true;
      window.heroSwiper = swiper;
      // Safety: if init failed, allow retry next time
      if (!swiper) { window.__hero_swiper_inited = false; }
      // Fallback: if imagesReady didn't fire quickly (cached assets), ensure reveal
      setTimeout(() => { try { el.classList.add('is-ready'); } catch (_) {} }, 1200);
      if (isDev) console.log('[Beranda] Hero Swiper initialized');
    } catch (e) {
      if (isDev) console.warn('[Beranda] Failed to init hero swiper:', e);
    }
  }

  async function loadHomepagePrograms() {
    const container = qs('#donation-cards-homepage');
    if (!container) return;

    // Prevent duplicate rendering
    if (container.dataset.initialized === '1') return;

    try {
      const baseUrl = window.assetUrl ? window.assetUrl('') : '/';
      // Gunakan endpoint publik terlebih dahulu untuk menghindari 403 anonim
      let json = null;
      let res = await fetch(`${baseUrl}api/program/public.php?action=beranda&limit=3`, { headers: { 'Accept': 'application/json' } }).catch(()=>null);
      if (res && res.ok) {
        try { json = await res.json(); } catch(_) { json = null; }
      }
      // Fallback ke endpoint lama admin jika publik gagal
      if (!json || !json.success) {
        res = await fetch(`${baseUrl}api/program/list.php?status=aktif&beranda=1&limit=3`, { headers: { 'Accept': 'application/json' }, credentials: 'include' }).catch(()=>null);
        if (res && res.ok) {
          try { json = await res.json(); } catch(_) { json = null; }
        }
      }
      if (!json) throw new Error('Gagal memuat program');
      // Fleksibel terhadap variasi struktur respons
      let programs = [];
      if (json && json.success) {
        if (Array.isArray(json?.data?.programs)) {
          programs = json.data.programs;
        } else if (Array.isArray(json?.data)) {
          programs = json.data;
        } else if (Array.isArray(json?.programs)) {
          programs = json.programs;
        }
      }
      programs = programs.slice(0, 3);

      // Clear placeholder
      container.innerHTML = '';

      if (programs.length === 0) {
        container.innerHTML = `
          <div class="col-span-full text-center py-8">
            <p class="text-gray-500">Belum ada program donasi aktif.</p>
          </div>
        `;
        container.dataset.initialized = '1';
        return;
      }

      for (const program of programs) {
        container.appendChild(createProgramCard(program));
      }
      container.dataset.initialized = '1';
    } catch (e) {
      console.error('[Beranda] Failed to load programs:', e);
      container.innerHTML = `
        <div class="col-span-full text-center py-8">
          <div class="text-red-500 mb-2 flex items-center justify-center">
            <!-- Inline SVG to avoid external icon dependency -->
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true" class="w-7 h-7">
              <path fill-rule="evenodd" d="M9.401 1.592a1.75 1.75 0 0 1 3.198 0l6.851 13.702A1.75 1.75 0 0 1 17.851 18H4.149a1.75 1.75 0 0 1-1.599-2.706L9.401 1.592zM10 7.25a.75.75 0 0 0-.75.75v3.5a.75.75 0 0 0 1.5 0V8a.75.75 0 0 0-.75-.75zm0 7a1 1 0 1 0 0-2 1 1 0 0 0 0 2z" clip-rule="evenodd" />
            </svg>
          </div>
          <p class="text-gray-500">Gagal memuat program donasi. Silakan coba lagi nanti.</p>
        </div>
      `;
    }
  }

  function createProgramCard(program) {
    const div = document.createElement('div');
    div.className = 'bg-white rounded-xl shadow-lg overflow-hidden hover:shadow-xl transition-all duration-300 transform hover:-translate-y-2';

    // For SSE targeting
    if (program?.id !== undefined) div.setAttribute('data-program-id', program.id);

    let rawImgCandidate = program.image_url || program.gambar || '';
    if (rawImgCandidate && typeof rawImgCandidate === 'string') {
      // If already has assets/uploads/program-donasi or uploads/ prefix keep it; else treat as plain filename
      if (!/^https?:\/\//i.test(rawImgCandidate) && !/^(?:assets\/uploads\/program-donasi|uploads\/)/i.test(rawImgCandidate)) {
        rawImgCandidate = 'assets/uploads/program-donasi/' + rawImgCandidate.replace(/^\/+/, '');
      }
    }
    let imageUrl = buildProgramImageUrl(rawImgCandidate);
    imageUrl = imageUrl.replace(/\/api\/program\//i, '/');
    const collectedNum = Number(
      program.total_terkumpul ??
      program.collected ??
      program.collected_amount ??
      program.terkumpul ??
      0
    );
    const collected = formatCurrencyCompact(collectedNum);
    const targetNum = Number(program.target_nominal ?? program.target_donasi ?? program.target ?? 0);
    const target = formatCurrencyCompact(targetNum);
    const percentageRaw = Number(program.percentage ?? program.progress ?? (targetNum > 0 ? (collectedNum / targetNum) * 100 : 0)) || 0;
    const percentage = Math.min(Math.max(Math.round(percentageRaw), 0), 100);
    const titleText = escapeHtml(program.judul || program.title || '');
    const programUrl = buildProgramUrl(program);

    div.innerHTML = `
      <div class="relative h-48 overflow-hidden">
        <a href="${programUrl}" aria-label="Lihat program ${titleText}">
          <img src="${escapeHtml(imageUrl)}" alt="${titleText}" class="w-full h-full object-cover transition-transform duration-300 hover:scale-105" loading="lazy" decoding="async" fetchpriority="low">
        </a>
        <div class="absolute top-4 right-4">
          <span class="percentage-display bg-green-500 text-white px-3 py-1 rounded-full text-sm font-semibold">${percentage}%</span>
        </div>
      </div>
      <div class="p-6">
        <h3 class="text-lg font-semibold text-gray-800 mb-2 line-clamp-2">
          <a href="${programUrl}" class="hover:text-green-700 focus:underline outline-none">${titleText}</a>
        </h3>
        <div class="mb-4">
          <div class="flex justify-between text-xs sm:text-sm text-gray-600 mb-2">
            <span class="collected-amount">Terkumpul: ${collected}</span>
            <span class="donor-count">${Number(program.jumlah_donatur ?? program.donor_count ?? program.donorCount ?? 0)} donatur</span>
          </div>
          <div class="w-full bg-gray-200 rounded-full h-3 overflow-hidden">
            <div class="progress-bar bg-gradient-to-r from-green-500 to-green-600 h-3 rounded-full transition-all duration-500 progress-w-${percentage}"></div>
          </div>
          <div class="text-xs sm:text-sm text-gray-500 mt-1">Target: ${target}</div>
        </div>
        <div class="flex justify-center items-center">
          <a href="${programUrl}" class="inline-flex items-center justify-center mx-auto w-full md:w-auto min-w-[180px] sm:min-w-[200px] md:min-w-[240px] lg:min-w-[260px] bg-green-600 text-white px-5 sm:px-6 md:px-7 py-2.5 md:py-3 rounded-lg font-semibold text-sm sm:text-base hover:bg-green-700 transition-colors duration-300" aria-label="Donasi sekarang untuk ${titleText}">Donasi Sekarang</a>
        </div>
      </div>
    `;

    // Make empty area of the card clickable to program detail
    div.addEventListener('click', (e) => {
      const target = e.target;
      if (target && typeof target.closest === 'function') {
        if (target.closest('a, button')) return; // respect existing links/buttons
      }
      window.location.href = programUrl;
    });
    return div;
  }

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
              // Check if frame is likely black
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

  // Documentation gallery (homepage): direct fetch (4 featured, aktif), link to artikel/{slug}
  async function initDocumentationGallery() {
    const el = qs('#documentation-gallery-homepage');
    if (!el) return;
    if (!once('doc_gallery')) return;

    try {
      const base = window.assetUrl ? window.assetUrl('') : '/';
      const url = `${base}api/dokumentasi/list.php?status=aktif&featured=1&limit=4`;
      const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
      const json = await res.json().catch(() => ({}));
      let items = [];
      if (Array.isArray(json?.data)) items = json.data;
      else if (Array.isArray(json?.items)) items = json.items;
      else if (Array.isArray(json?.data?.items)) items = json.data.items;
      else if (Array.isArray(json)) items = json;

      el.innerHTML = '';
      if (!items.length) {
        el.innerHTML = `
          <div class="col-span-full text-center py-8">
            <p class="text-gray-500">Belum ada dokumentasi unggulan.</p>
          </div>`;
        return;
      }

      const toSlugSafe = (row) => {
        const raw = row.slug || row.slug_dokumentasi || row.slug_dok || row.slug_title || '';
        const s = String(raw).trim();
        if (s) return s;
        const title = row.judul || row.title || '';
        return (title || '').toString().toLowerCase().normalize('NFD').replace(/\p{Diacritic}+/gu,'').replace(/[^a-z0-9\s-]/g,'').trim().replace(/\s+/g,'-').replace(/-+/g,'-').replace(/^-+|-+$/g,'');
      };
      // Prefetch helper: get image url or generate video thumbnail for a dokumentasi item by id
      const fetchDetailMediaFirstUrl = async (docId) => {
        const base2 = window.assetUrl ? window.assetUrl('') : '/';
        const url2 = `${base2}api/dokumentasi/detail.php?id=${encodeURIComponent(docId)}`;
        try {
          const res2 = await fetch(url2, { headers: { 'Accept': 'application/json' } });
          const json2 = await res2.json().catch(() => ({}));
          const media = (json2 && json2.success && json2.data && Array.isArray(json2.data.media)) ? json2.data.media : [];
          if (!media.length) return '';
          const first = media[0] || {};
          const raw = first.file_path || first.url || first.nama || '';
          const tipe = (first.tipe || first.type || '').toString().toLowerCase();
          const resolved = normalizeDocMediaUrl(raw);
          if (!resolved) return '';
          if (tipe === 'video') {
            try { return await generateVideoThumbnail(resolved); } catch { return ''; }
          }
          return resolved;
        } catch { return ''; }
      };

      const slice = items.slice(0, 4);
      // Render skeletons while prefetching
      const renderDocSkeletons = (container, count = 4) => {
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
      };

      renderDocSkeletons(el, slice.length || 4);
      // Prefetch thumbnails to avoid flicker
      const defaultThumb = window.assetUrl ? window.assetUrl('assets/images/default-program.jpg') : '/assets/images/default-program.jpg';
      const withThumbs = await Promise.all(slice.map(async (row) => {
        const u = row?.id != null ? await fetchDetailMediaFirstUrl(row.id) : '';
        return { row, thumb: u || defaultThumb };
      }));

      // Replace skeletons with final cards
      el.innerHTML = '';
      withThumbs.forEach(({ row, thumb }) => {
        const title = String(row.judul || row.title || '').trim();
        const desc = String(row.deskripsi || row.description || '').trim();
        const date = String(row.tanggal_kegiatan || row.tanggal_dibuat || '').trim();
        const slug = toSlugSafe(row);
        const href = (window.assetUrl ? window.assetUrl('') : '/') + 'artikel/' + encodeURIComponent(slug || String(row.id || ''));

        const card = document.createElement('div');
        card.className = 'bg-white rounded-xl overflow-hidden shadow-lg hover:shadow-xl transition-all duration-300 transform hover:-translate-y-1';
        if (row.id !== undefined) card.setAttribute('data-doc-id', String(row.id));
        card.innerHTML = `
          <a href="${href}" class="block relative h-48">
            <img src="${escapeHtml(thumb)}" alt="${escapeHtml(title)}" class="w-full h-full object-cover" loading="lazy" decoding="async" fetchpriority="low">
            <div class="absolute inset-0 bg-gradient-to-t from-black/50 to-transparent opacity-0 hover:opacity-100 transition-opacity"></div>
          </a>
          <div class="p-4">
            <h3 class="text-base font-semibold text-gray-900 mb-2 line-clamp-2">${escapeHtml(title)}</h3>
            <p class="text-xs sm:text-sm text-gray-600 mb-2 line-clamp-3">${escapeHtml(desc)}</p>
            <div class="text-[11px] sm:text-xs text-gray-500">${escapeHtml(date)}</div>
          </div>`;
        card.addEventListener('click', (e) => {
          if (e.target && typeof e.target.closest === 'function' && e.target.closest('a')) return;
          window.location.href = href;
        });
        el.appendChild(card);
      });
    } catch (e) {
      if (isDev) console.warn('[Beranda] Failed to load dokumentasi homepage:', e);
    }
  }

  // Fetch dokumentasi detail for each item and update thumbnail images
  async function fetchAndUpdateDocThumbs(containerEl, items) {
    if (!Array.isArray(items) || !items.length) return;
    const base = window.assetUrl ? window.assetUrl('') : '/';
    const tasks = items.map(async (row) => {
      if (!row || row.id === undefined || row.id === null) return;
      const url = `${base}api/dokumentasi/detail.php?id=${encodeURIComponent(row.id)}`;
      try {
        const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
        const json = await res.json().catch(() => ({}));
        const media = (json && json.success && json.data && Array.isArray(json.data.media)) ? json.data.media : [];
        if (!media.length) return;
        const m = media[0] || {};
        const path = m.file_path || m.url || m.nama || '';
        const tipe = (m.tipe || m.type || '').toString().toLowerCase();
        const imgEl = containerEl.querySelector(`[data-doc-id="${row.id}"] img`);
        if (!imgEl) return;
        const resolved = normalizeDocMediaUrl(path);
        if (!resolved) return;
        if (tipe === 'video') {
          try {
            const thumb = await generateVideoThumbnail(resolved);
            if (thumb) imgEl.src = thumb;
          } catch (_) { /* fall back: keep default */ }
        } else {
          imgEl.src = resolved;
        }
      } catch (_) { /* ignore per-item errors */ }
    });
    await Promise.allSettled(tasks);
  }

  // Donation messages (legacy component)
  function initDonationMessages() {
    const tryInit = (attempt = 1) => {
      const wrap = qs('#homepage-messages');
      if (!wrap) {
        if (attempt <= 8) {
          setTimeout(() => tryInit(attempt + 1), Math.min(150 + attempt * 200, 600));
        } else {
          if (isDev) console.warn('[Beranda] DonationMessages container not found after retries');
        }
        return;
      }

      // If auto-initialized by legacy script, don't create another instance
      if (wrap.dataset.initialized === '1' || wrap.querySelector('.marquee-container')) {
        // Attach global reference if legacy created it under a different name
        if (!window.donationMessages && window.donationMessagesComponent) {
          window.donationMessages = window.donationMessagesComponent;
        }
        return;
      }

      if (typeof DonationMessages !== 'undefined') {
        const instance = new DonationMessages('#homepage-messages', {
          maxItems: 6,
          itemsPerLoad: 6,
          showLoadMore: false,
          autoRefresh: false,
        });
        window.donationMessages = instance;
        window.donationMessagesComponent = window.donationMessagesComponent || instance;
        wrap.dataset.initialized = '1';
      } else {
        if (attempt <= 8) {
          setTimeout(() => tryInit(attempt + 1), Math.min(150 + attempt * 200, 600));
        } else {
          if (isDev) console.warn('[Beranda] DonationMessages class not found after retries');
        }
      }
    };

    tryInit();
  }

  // SSE for realtime stats/messages (legacy class)
  function initPublicDonationSSE() {
  if (window.publicDonationSSE || window.__PUBLIC_DONATION_SSE_STARTED__) return; // already exists

    const startIfReady = () => {
      try {
        if (typeof PublicDonationSSE === 'function') {
          window.__PUBLIC_DONATION_SSE_STARTED__ = true;
          window.publicDonationSSE = new PublicDonationSSE();
          // Enable verbose logs to debug stats updates on homepage
          try { window.publicDonationSSE.config.developmentMode = true; } catch(_) {}
          // If legacy auto-init created DonationMessages earlier, pick it up
          if (!window.donationMessages && qs('#homepage-messages .marquee-container') && typeof window.DonationMessages === 'function') {
            // Create a lightweight reference by querying an existing instance if exposed
            try { window.donationMessages = window.donationMessages || new DonationMessages('#homepage-messages', { maxItems: 6, itemsPerLoad: 6, showLoadMore: false, autoRefresh: false }); } catch (_) {}
          }

          // Fallback to auto-init global component if present
          if (!window.donationMessages && window.donationMessagesComponent) {
            window.donationMessages = window.donationMessagesComponent;
          }

          if ((window.donationMessages || window.donationMessagesComponent) && typeof window.publicDonationSSE.setComponents === 'function') {
            window.publicDonationSSE.setComponents({ donationMessages: window.donationMessages || window.donationMessagesComponent });
          }
          window.publicDonationSSE.start();
          if (isDev) console.log('[Beranda] PublicDonationSSE started');

          // If connection not established shortly, refresh stats once via API
          setTimeout(() => {
            if (!window.publicDonationSSE || !window.publicDonationSSE.isConnected) {
              if (typeof window.publicDonationSSE?.fetchAndUpdateStats === 'function') {
                window.publicDonationSSE.fetchAndUpdateStats();
              } else {
                loadHomepageStats();
              }
            }
          }, 3000);
        }
      } catch (e) {
        console.error('[Beranda] Failed starting PublicDonationSSE:', e);
      }
    };

    if (typeof PublicDonationSSE === 'function') {
      startIfReady();
    } else {
      // Dynamically load if not present (kept to match previous behavior)
      const s = document.createElement('script');
      s.src = (window.assetUrl ? window.assetUrl('assets/js/public/donation-sse.js') : '/assets/js/public/donation-sse.js') + '?v=' + Date.now();
      s.onload = startIfReady;
      document.head.appendChild(s);
    }
  }

  // Initial DB-driven stats (one-shot fetch)
  async function loadHomepageStats() {
    try {
      const response = await fetch((window.assetUrl ? window.assetUrl('api/beranda/stats.php') : '/api/beranda/stats.php'));
      const result = await response.json();
      if (!result?.success || !result?.data) return;
      const stats = result.data;

      const setText = (id, val) => { const el = document.getElementById(id); if (el) el.textContent = val; };

      setText('total-donations', new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0, maximumFractionDigits: 0 }).format(stats.total_donations));
      setText('donations-growth', `${stats.donations_growth >= 0 ? '+' : ''}${stats.donations_growth}%`);
      setText('total-donors', Number(stats.total_donors).toLocaleString('id-ID'));
      setText('donors-growth', `${stats.donors_growth >= 0 ? '+' : ''}${stats.donors_growth}`);
      setText('active-programs', String(stats.active_programs));
      setText('completed-programs', String(stats.completed_programs));
      setText('today-donations', new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0, maximumFractionDigits: 0 }).format(stats.today_donations));
      setText('today-count', String(stats.today_count));

      // After stats set, ensure big numbers fit nicely in their cards
      requestAnimationFrame(autoFitStatValues);
    } catch (e) {
      if (isDev) console.warn('[Beranda] Failed to load homepage stats:', e);
    }
  }

  // Minor UX: smooth anchors within page
  function initSmoothAnchors() {
    qsa('a[href^="#"]').forEach((a) => {
      a.addEventListener('click', (e) => {
        const href = a.getAttribute('href');
        if (!href || !href.startsWith('#')) return;
        const id = href.slice(1);
        if (!/^[a-zA-Z0-9_-]+$/.test(id)) return;
        const target = document.getElementById(id);
        if (target) {
          e.preventDefault();
          target.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
      });
    });
  }

  // Removed inline style mutations to comply with strict CSP

  // Auto-fit routine for statistic numbers to prevent overflow when digits are long
  function autoFitStatValues() {
    const ids = ['total-donations', 'total-donors', 'active-programs', 'today-donations'];
    ids.forEach((id) => {
      const el = document.getElementById(id);
      if (!el) return;
      try {
        // Remember baseline font size (first run) and always reset to it before fitting
        const computed = getComputedStyle(el);
        if (!el.dataset.initialFontSizePx) {
          const basePx = parseFloat(computed.fontSize) || 24;
          el.dataset.initialFontSizePx = String(basePx);
        }
        const base = parseFloat(el.dataset.initialFontSizePx) || 24;
        el.style.fontSize = base + 'px';
        const container = el.closest('.stat-card') || el.parentElement;
        if (!container) return;
        // If content is wider than container padding box, step down font-size until it fits (min 1rem)
        const maxWidth = container.clientWidth - 24; // a bit of padding buffer
        let size = parseFloat(getComputedStyle(el).fontSize) || base;
        const min = Math.max(base, 24); // never go below baseline, keep big
        // Guard to avoid too many loops
        let attempts = 0;
        while (el.scrollWidth > maxWidth && size > min && attempts < 8) {
          size -= 2;
          el.style.fontSize = size + 'px';
          attempts++;
        }
      } catch (_) { /* noop */ }
    });
  }

  // Expose for SSE to call after animations
  try { window.autoFitStatValues = autoFitStatValues; } catch (_) {}

  async function init() {
    if (STATE.initialized) return; // module guard
    STATE.initialized = true;

    // Sequence: render cards -> gallery -> messages -> stats -> sse
    initHeroSwiper();
    await loadHomepagePrograms();
    initDocumentationGallery();
    initDonationMessages();
    await loadHomepageStats();
    initPublicDonationSSE();
    initSmoothAnchors();

    // Re-fit stat numbers on viewport changes
    try {
      let __fitTimer = null;
      window.addEventListener('resize', () => {
        if (__fitTimer) clearTimeout(__fitTimer);
        __fitTimer = setTimeout(autoFitStatValues, 150);
      });
    } catch (_) {}

    if (isDev) console.log('[Beranda] Module initialized');
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }
})();
