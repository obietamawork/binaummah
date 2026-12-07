// Program detail (by slug) - secure client script
// Requirements: window.assetUrl and window.BASE_URL are defined globally in header.php
(function(){
  'use strict';

  // Helpers
  function qid(id){ return document.getElementById(id); }
  function textOnly(v){ const d=document.createElement('div'); d.innerHTML=String(v||''); return (d.textContent||d.innerText||'').trim(); }
  function asset(path){ if (typeof window.assetUrl==='function') return window.assetUrl(path||''); const base=(window.BASE_URL||'/').replace(/\/?$/,'/'); return base+String(path||'').replace(/^\/+/, ''); }
  const clamp=(v,min,max)=>Math.max(min,Math.min(max,v));

  function parseSlug(){
    try {
      const url = new URL(window.location.href);
      const qs = url.searchParams.get('slug');
      if (qs) return String(qs).replace(/[^a-z0-9-]+/ig,'');
      const parts = url.pathname.replace(/\/+/g,'/').split('/').filter(Boolean);
      const idx = parts.indexOf('program');
      if (idx>=0 && parts[idx+1]) return parts[idx+1].replace(/[^a-z0-9-]+/ig,'');
    } catch {}
    return '';
  }

  function normalizeImageUrl(raw){
    try {
      if (!raw) return asset('assets/images/default-program.jpg');
      let v = String(raw).trim();
      if (/^https?:\/\//i.test(v)) return v; // absolute
      v = v.replace(/^\/+/, '');
      v = v.replace(/^public_html\//i,'');
      v = v.replace(/^binaummah\/(public_html\/)?/i,'');
      if (/^uploads\//i.test(v)) v = 'assets/' + v; // uploads -> assets/uploads
      if (!/^assets\//i.test(v)) v = v; // leave as-is; asset() will prefix base
      return asset(v);
    } catch { return asset('assets/images/default-program.jpg'); }
  }

  function rupiah(n){
    try { n=Number(n||0); return n.toLocaleString('id-ID',{style:'currency',currency:'IDR',maximumFractionDigits:0}); }
    catch { return 'Rp' + String(n||0); }
  }

  function setMetaBasic(title, description, image){
    try {
      document.title = (title ? (title + ' - BINA UMMAH') : 'Program Donasi - BINA UMMAH');
      const desc = textOnly(description||'').slice(0,160);
      const setMeta = (name, content)=>{ if(!content) return; let m=document.querySelector(`meta[name="${name}"]`); if(!m){ m=document.createElement('meta'); m.setAttribute('name',name); document.head.appendChild(m);} m.setAttribute('content',content); };
      const setOG = (prop, content)=>{ if(!content) return; let m=document.querySelector(`meta[property="${prop}"]`); if(!m){ m=document.createElement('meta'); m.setAttribute('property',prop); document.head.appendChild(m);} m.setAttribute('content',content); };
      setMeta('description', desc);
      setOG('og:title', document.title);
      setOG('og:description', desc);
      if (image) setOG('og:image', image);
    } catch {}
  }

  // DOM
  const el = {
    img: qid('program-image'),
    imgSkeleton: qid('image-skeleton'),
    title: qid('program-title'),
    desc: qid('program-description'),
    thumbsWrap: qid('image-thumbs'),
    progressText: qid('progress-text'),
    progressBar: qid('progress-bar'),
    targetAmount: qid('target-amount'),
    donorCount: qid('donor-count'),
    donateBtn: qid('donate-btn'),
    deadlineWrap: qid('deadline'),
    deadlineDate: qid('deadline-date'),
    tabsWrap: qid('program-tabs'),
    tabs: qid('prog-tabs'),
    tabpanels: qid('prog-tabpanels'),
    tabDesc: qid('tab-desc'),
    relatedWrap: qid('related-programs'),
    relatedGrid: qid('related-grid')
  };

  function setImage(url){
    if (!el.img || !el.imgSkeleton) return;
    if (!url) { el.imgSkeleton.classList.remove('hidden'); el.img.classList.add('hidden'); return; }
    el.img.onload = function(){ el.imgSkeleton.classList.add('hidden'); el.img.classList.remove('hidden'); };
    el.img.onerror = function(){ el.imgSkeleton.classList.remove('hidden'); el.img.classList.add('hidden'); };
    el.img.src = url;
  }

  function setDescription(text){
    if (!el.desc) return;
    const t = textOnly(text) || '—';
    el.desc.innerHTML = '<p>' + t.replace(/\n/g,'<br>') + '</p>';
  }

  // Thumbnails renderer (only on slug page)
  function renderThumbnails(images, primaryUrl){
    try {
      if (!el.thumbsWrap) return;
  const row = el.thumbsWrap.querySelector('.thumbs-wrapper');
      row.innerHTML = '';
      const list = Array.isArray(images) ? images : [];
      if (!list.length) { el.thumbsWrap.classList.add('hidden'); return; }
      // Normalize and unique by filename to avoid duplicates
      const seen = new Set();
      const normalized = [];
      list.forEach(u=>{
        const url = normalizeImageUrl(u);
        try { const key = url.split('?')[0]; if (!seen.has(key)) { seen.add(key); normalized.push(url); } } catch { normalized.push(url); }
      });
      if (!normalized.length) { el.thumbsWrap.classList.add('hidden'); return; }
      // Determine active (primary) image and EXCLUDE it from thumbnails by filename (robust across domains)
      const filenameOf = (u) => {
        try { const s = String(u||'').split('?')[0]; return s.substring(s.lastIndexOf('/')+1); } catch { return ''; }
      };
      const activeUrl = normalizeImageUrl(primaryUrl || normalized[0]);
      const activeName = filenameOf(activeUrl);
      const thumbs = normalized.filter(u => filenameOf(u) !== activeName).slice(0, 8);
      if (!thumbs.length) { el.thumbsWrap.classList.add('hidden'); return; }

      // Use flexible row with wrapping, centered, very tight gaps (no grid)
      // Always max 4 per row on all devices
  row.className = 'thumbs-wrapper flex flex-wrap items-center justify-center gap-2';

      el.thumbsWrap.classList.remove('hidden');
      thumbs.forEach((u)=>{
        // Cell wraps button and ENFORCES exactly 4 per row via inline flex sizing
        const cell = document.createElement('div');
  cell.className = 'thumb-cell p-0.5';
  // Base flex (desktop) handled by CSS; inline sizes removed for better responsiveness
  cell.style.flex = '';
  cell.style.maxWidth = '';

        const btn = document.createElement('button');
        btn.type = 'button';
        // Full-width square inside cell; smaller radius and border for compact look
  btn.className = 'aspect-square rounded-xl overflow-hidden border border-gray-200 bg-white focus:outline-none focus:ring-2 focus:ring-green-500 shadow-sm';
        const box = document.createElement('div');
        box.className = 'w-full h-full bg-gray-100';
        const img = document.createElement('img');
        img.loading = 'lazy';
        img.alt = 'Gambar Program';
        img.className = 'w-full h-full object-cover';
        img.src = u;
        box.appendChild(img);
        btn.appendChild(box);
        if (u === activeUrl) {
          btn.classList.add('ring-2','ring-green-500','border-green-500');
        }
        btn.addEventListener('click', ()=>{
          try {
            const lb = document.getElementById('lightbox');
            const lbImg = document.getElementById('lightbox-img');
            if (lb && lbImg) {
              lbImg.src = u;
              lb.classList.remove('hidden');
              lb.setAttribute('aria-hidden','false');
            } else {
              setImage(u); // fallback
            }
          } catch { setImage(u); }
          row.querySelectorAll('button').forEach(b=> b.classList.remove('ring-2','ring-green-500','border-green-500'));
          btn.classList.add('ring-2','ring-green-500','border-green-500');
        });
        cell.appendChild(btn);
        row.appendChild(cell);
      });
    } catch { /* noop */ }
  }
  // Lightbox events
  (function(){
    try {
      const lb = document.getElementById('lightbox');
      if (!lb) return;
      const closer = lb.querySelector('.lightbox-close');
      closer && closer.addEventListener('click', ()=>{ lb.classList.add('hidden'); lb.setAttribute('aria-hidden','true'); });
      lb.addEventListener('click', (e)=>{ if (e.target===lb) { lb.classList.add('hidden'); lb.setAttribute('aria-hidden','true'); } });
      document.addEventListener('keydown', (e)=>{ if (e.key==='Escape' && !lb.classList.contains('hidden')) { lb.classList.add('hidden'); lb.setAttribute('aria-hidden','true'); } });
    } catch {}
  })();

  // Tabs Utilities
  function buildTabButton(id, label, isActive){
    const btn = document.createElement('button');
    btn.type = 'button';
    btn.className = 'px-4 py-2 text-sm whitespace-nowrap rounded-lg transition shadow-sm ' + (isActive ? 'bg-green-600 text-white font-semibold' : 'bg-white text-gray-700 hover:bg-gray-100');
    btn.setAttribute('role','tab');
    btn.setAttribute('aria-selected', isActive ? 'true' : 'false');
    btn.setAttribute('aria-controls', id);
    btn.id = 'tab-btn-' + id;
    btn.tabIndex = isActive ? 0 : -1;
    btn.textContent = label;
    return btn;
  }

  function buildPanel(id, isActive){
    const panel = document.createElement('div');
    panel.id = id;
    panel.className = 'prog-panel' + (isActive ? '' : ' hidden');
    panel.setAttribute('role','tabpanel');
    panel.setAttribute('aria-labelledby','tab-btn-' + id);
    return panel;
  }

  function activateTab(targetId){
    if (!el.tabs || !el.tabpanels) return;
    const buttons = el.tabs.querySelectorAll('[role="tab"]');
    const panels = el.tabpanels.querySelectorAll('[role="tabpanel"]');
    buttons.forEach(b=>{
      const active = b.getAttribute('aria-controls') === targetId;
      b.setAttribute('aria-selected', active ? 'true' : 'false');
      b.tabIndex = active ? 0 : -1;
      b.classList.toggle('bg-green-600', active);
      b.classList.toggle('text-white', active);
      b.classList.toggle('font-semibold', active);
      b.classList.toggle('bg-white', !active);
      b.classList.toggle('text-gray-700', !active);
    });
    panels.forEach(p=>{
      if (p.id === targetId) p.classList.remove('hidden'); else p.classList.add('hidden');
    });
  }

  function attachTabKeyboard(){
    if (!el.tabs) return;
    el.tabs.setAttribute('role','tablist');
    el.tabs.addEventListener('keydown', (e)=>{
      const keys = ['ArrowLeft','ArrowRight','Home','End'];
      if (!keys.includes(e.key)) return;
      const tabs = Array.from(el.tabs.querySelectorAll('[role="tab"]'));
      const current = document.activeElement;
      const idx = tabs.indexOf(current);
      if (idx === -1) return;
      e.preventDefault();
      let nextIdx = idx;
      if (e.key==='ArrowRight') nextIdx = (idx+1)%tabs.length;
      if (e.key==='ArrowLeft') nextIdx = (idx-1+tabs.length)%tabs.length;
      if (e.key==='Home') nextIdx = 0;
      if (e.key==='End') nextIdx = tabs.length-1;
      const next = tabs[nextIdx];
      if (next){ next.focus(); const targetId = next.getAttribute('aria-controls'); activateTab(targetId); el.tabs.dispatchEvent(new CustomEvent('tabchange',{detail:{id:targetId}})); }
    });
  }

  async function fetchDokumentasiList(programId){
    try {
      const url = asset('api/dokumentasi/list.php') + '?status=aktif&limit=10&page=1&program_donasi_id=' + encodeURIComponent(String(programId||''));
      const res = await fetch(url, { credentials:'same-origin' });
      if (!res.ok) throw new Error('HTTP '+res.status);
      const json = await res.json();
      if (!json || json.success!==true) return [];
      return Array.isArray(json.data) ? json.data : [];
    } catch { return []; }
  }

  async function fetchDokDetail(id){
    try {
      const url = asset('api/dokumentasi/detail.php') + '?id=' + encodeURIComponent(String(id));
      const res = await fetch(url, { credentials:'same-origin' });
      if (!res.ok) throw new Error('HTTP '+res.status);
      const json = await res.json();
      if (!json || json.success!==true || !json.data) throw new Error('no data');
      return json.data;
    } catch { return null; }
  }

  function renderDokPanelContent(panel, data){
    // data: {judul, deskripsi, media:[{file_path, tipe}]}
    panel.innerHTML = '';
    const wrap = document.createElement('div');
    wrap.className = 'space-y-4';
    const title = document.createElement('h3');
    title.className = 'text-xl md:text-2xl font-bold text-gray-900 text-center';
    title.textContent = data.judul || 'Dokumentasi';
    const tanggal = data.tanggal_kegiatan || data.tanggal || data.date || '';
    const dateEl = document.createElement('div');
    dateEl.className = 'text-center text-sm text-gray-600';
    if (tanggal) {
      try { const dt=new Date(tanggal); if(!isNaN(dt.getTime())) { dateEl.textContent = dt.toLocaleDateString('id-ID',{year:'numeric',month:'long',day:'numeric'}); } } catch {}
    }
    const desc = document.createElement('div');
    desc.className = 'prose prose-lg max-w-none text-gray-800';
    const dtext = textOnly(data.deskripsi || '');
    desc.innerHTML = dtext ? ('<p>' + dtext.replace(/\n/g,'<br>') + '</p>') : '<p>—</p>';

    wrap.appendChild(title);
    if (dateEl.textContent) wrap.appendChild(dateEl);

    let hasMedia = Array.isArray(data.media) && data.media.length>0;
    if (hasMedia){
      const vids = data.media.filter(m=>String(m.tipe||'').toLowerCase()==='video');
      const imgs = data.media.filter(m=>String(m.tipe||'').toLowerCase()!=='video');
      if (vids.length){
        const vgal = document.createElement('div');
        vgal.className = 'grid grid-cols-1 md:grid-cols-2 place-items-center gap-6';
        vids.forEach(m=>{
          const src = m.file_path ? asset(String(m.file_path).replace(/^\/+/,'')) : '';
          const frame = document.createElement('div');
          frame.className = 'w-full rounded-xl overflow-hidden border border-gray-200 shadow-md bg-white';
          const v = document.createElement('video');
          v.controls = true; v.className = 'w-full h-auto aspect-video'; v.src = src; frame.appendChild(v);
          vgal.appendChild(frame);
        });
        wrap.appendChild(vgal);
      }
      if (imgs.length){
        const igal = document.createElement('div');
        igal.className = 'grid grid-cols-1 md:grid-cols-2 place-items-center gap-6';
        imgs.forEach(m=>{
          const src = m.file_path ? asset(String(m.file_path).replace(/^\/+/,'')) : '';
          const frame = document.createElement('div');
          frame.className = 'w-full rounded-xl overflow-hidden border border-gray-200 shadow-md bg-white';
          const box = document.createElement('div'); box.className = 'w-full aspect-video bg-gray-50';
          const img = document.createElement('img');
          img.loading='lazy'; img.alt=textOnly(data.judul || 'Dokumentasi'); img.className='w-full h-full object-cover'; img.src = src || normalizeImageUrl('');
          box.appendChild(img); frame.appendChild(box); igal.appendChild(frame);
        });
        wrap.appendChild(igal);
      }
    }

    // Primary pill row (PENYALURAN/UMUM) below media
    const primaryMeta = document.createElement('div');
    primaryMeta.className = 'mt-3 flex justify-center';
    let penyaluran = textOnly(data.penyaluran || data.tipe || '');
    if (!penyaluran) penyaluran = 'Umum';
    const prim = document.createElement('div');
    prim.className = 'inline-flex items-center justify-center px-4 py-2 rounded-full text-sm font-semibold border border-gray-300 shadow-sm text-gray-800';
    prim.textContent = penyaluran.toUpperCase();
    primaryMeta.appendChild(prim);
    wrap.appendChild(primaryMeta);

    // Secondary pills row below primary
    const meta = document.createElement('div');
    meta.className = 'mt-2 grid grid-cols-1 sm:grid-cols-2 gap-3';
    const disalurkan = Number(data.donasi_disalurkan || data.amount || 0) || 0;
    if (disalurkan>0) {
      const it1 = document.createElement('div');
      it1.className = 'inline-flex items-center justify-center px-4 py-2 rounded-full text-sm font-semibold border border-gray-300 shadow-sm text-gray-800';
      it1.textContent = 'Donasi Disalurkan: ' + (typeof rupiah==='function' ? rupiah(disalurkan) : ('Rp' + disalurkan.toLocaleString('id-ID')));
      meta.appendChild(it1);
    }
    const penerima = Number(data.penerima_donasi || data.beneficiaries || 0) || 0;
    if (penerima>0) {
      const it2 = document.createElement('div');
      it2.className = 'inline-flex items-center justify-center px-4 py-2 rounded-full text-sm font-semibold border border-gray-300 shadow-sm text-gray-800';
      it2.textContent = 'Jumlah Penerima Donasi: ' + penerima.toLocaleString('id-ID') + ' orang';
      meta.appendChild(it2);
    }
    if (meta.children.length) wrap.appendChild(meta);

    wrap.appendChild(desc);
    panel.appendChild(wrap);
  }

  function initTabsSkeleton(){
    if (!el.tabs || !el.tabpanels) return;
    // Ensure desc panel has role
    if (el.tabDesc) {
      el.tabDesc.setAttribute('role','tabpanel');
      el.tabDesc.setAttribute('aria-labelledby','tab-btn-tab-desc');
    }
  }

  async function initProgramTabs(programId){
    if (!el.tabs || !el.tabpanels) return;
    initTabsSkeleton();
    el.tabs.innerHTML = '';

    // Always add Deskripsi tab first
    const btnDesc = buildTabButton('tab-desc', 'Deskripsi', true);
    el.tabs.appendChild(btnDesc);

    // Ensure desc panel exists and visible initially
    if (el.tabDesc) el.tabDesc.classList.remove('hidden');

    // Fetch related dokumentasi
    const list = await fetchDokumentasiList(programId);
    const panelsToAdd = [];
    list.forEach((item, idx)=>{
      const id = 'tab-dok-' + String(item.id || ('idx'+idx));
      const label = 'Dokumentasi ' + (idx+1);
      const btn = buildTabButton(id, label, false);
      btn.dataset.docId = String(item.id||'');
      el.tabs.appendChild(btn);
      const panel = buildPanel(id, false);
      // skeleton loading placeholder
      panel.innerHTML = '<div class="animate-pulse h-24 bg-gray-100 rounded-md"></div>';
      panelsToAdd.push(panel);
    });

    // Insert new panels after desc panel
    panelsToAdd.forEach(p=> el.tabpanels.appendChild(p));

    // Click handling
    el.tabs.addEventListener('click', async (e)=>{
      const btn = e.target.closest('[role="tab"]');
      if (!btn) return;
      const targetId = btn.getAttribute('aria-controls');
      activateTab(targetId);
      el.tabs.dispatchEvent(new CustomEvent('tabchange',{detail:{id:targetId}}));
    });

    // On tab change, lazy load dokumentasi if needed
    el.tabs.addEventListener('tabchange', async (ev)=>{
      const id = ev.detail && ev.detail.id;
      if (!id || id === 'tab-desc') return;
      const panel = el.tabpanels.querySelector('#'+CSS.escape(id));
      const btn = el.tabs.querySelector('#tab-btn-'+CSS.escape(id));
      if (!panel || !btn) return;
      if (panel.dataset.loaded === '1') return;
      const docId = btn.dataset.docId;
      if (!docId) { panel.innerHTML = '<p class="text-sm text-gray-600">Tidak ada data.</p>'; panel.dataset.loaded='1'; return; }
      const data = await fetchDokDetail(docId);
      if (!data) { panel.innerHTML = '<p class="text-sm text-red-600">Gagal memuat dokumentasi.</p>'; panel.dataset.loaded='1'; return; }
      renderDokPanelContent(panel, data);
      panel.dataset.loaded = '1';
    });

    // Activate default tab (Deskripsi)
    activateTab('tab-desc');
    attachTabKeyboard();
  }

  function ensureDonationModal(){
    try {
      if (window.donationModal && typeof window.donationModal.showModal === 'function') return true;
      if (typeof window.DonationModal === 'function') {
        try { window.donationModal = new window.DonationModal(); return true; } catch { return false; }
      }
    } catch {}
    return false;
  }

  async function loadProgram(){
    const slug = parseSlug();
    if (!slug) {
      if (el.title) el.title.textContent = 'Program tidak ditemukan';
      setDescription('Mohon maaf, program yang Anda cari tidak ditemukan atau telah diarsipkan.');
      if (el.progressBar) {
        el.progressBar.className = el.progressBar.className.replace(/\bprogress-w-\d+\b/g, '').trim();
        el.progressBar.classList.add('progress-w-0');
        el.progressBar.dataset.pct = '0';
        el.progressBar.style.width = '';
      }
      if (el.progressText) el.progressText.textContent = 'Rp0 / Rp0';
      if (el.targetAmount) el.targetAmount.textContent = 'Rp0';
      return;
    }
    try {
      const url = asset('api/program/detail.php') + '?slug=' + encodeURIComponent(slug);
      const res = await fetch(url, { credentials:'same-origin' });
      if (!res.ok) throw new Error('HTTP '+res.status);
      const json = await res.json();
      if (!json || json.success!==true || !json.data) throw new Error(json && json.message || 'Data tidak ditemukan');

      const d = json.data || {};
      const title = d.judul || 'Program Donasi';
      const desc = d.deskripsi || '';
      const target = Number(d.target_nominal || d.target || 0);
      const terkumpul = Number(d.terkumpul || d.collected || 0);
      const image = normalizeImageUrl(d.image_url || d.gambar || '');
      const tglAkhir = d.tanggal_berakhir || d.berakhir || null;
      const programId = d.id || d.program_id || d.programDonasiId || null;
      const kategoriSlug = (d.kategori_slug || d.kategori || '').toString().toLowerCase();
      const donors = Number(d.jumlah_donatur || d.donor_count || 0);

      setMetaBasic(title, desc, image);
      if (el.title) el.title.textContent = title;
      setDescription(desc);
      setImage(image);

      // Render thumbnails using images[] from API if available
      try {
        const imgs = Array.isArray(d.images) ? d.images : [];
        if (imgs && imgs.length && el.thumbsWrap) {
          renderThumbnails(imgs, image);
        } else if (el.thumbsWrap) {
          el.thumbsWrap.classList.add('hidden');
        }
      } catch { /* ignore */ }

      const pct = target>0 ? clamp((terkumpul/target)*100,0,100) : 0;
      if (el.progressBar) {
        try {
          const p = Math.round(pct);
          // Replace any existing progress-w-* class then add the new one
          el.progressBar.className = el.progressBar.className.replace(/\bprogress-w-\d+\b/g, '').trim();
          el.progressBar.classList.add('progress-w-' + p);
          el.progressBar.dataset.pct = String(p);
          // Ensure inline width does not override class-based width
          el.progressBar.style.width = '';
        } catch(_) { /* fallback ignored */ }
      }
      if (el.progressText) el.progressText.textContent = rupiah(terkumpul) + ' / ' + rupiah(target);
      if (el.targetAmount) el.targetAmount.textContent = rupiah(target);
      if (el.donorCount) {
        el.donorCount.textContent = (donors||0) + ' Donatur';
        el.donorCount.style.display = 'inline-flex';
      }

      if (tglAkhir && el.deadlineDate && el.deadlineWrap) {
        try { const dt = new Date(tglAkhir); if (!isNaN(dt.getTime())) { const opts={year:'numeric',month:'long',day:'numeric'}; el.deadlineDate.textContent = dt.toLocaleDateString('id-ID',opts); el.deadlineWrap.classList.remove('hidden'); } } catch {}
      }

      if (el.donateBtn) {
        el.donateBtn.onclick = function(){
          let tries = 0;
          const tryOpen = function(){
            ensureDonationModal();
            if (window.donationModal && typeof window.donationModal.showModal === 'function') {
              try { window.donationModal.showModal(d.id, title); return true; } catch { /* noop */ }
            }
            return false;
          };
          if (!tryOpen()) {
            const iv = setInterval(function(){ tries++; if (tryOpen() || tries>=10) clearInterval(iv); }, 200);
            if (window.showWarning) window.showWarning('Memuat komponen donasi…', 'Sebentar, kami sedang menyiapkan formulir donasi.');
            setTimeout(function(){ if (!(window.donationModal && typeof window.donationModal.showModal === 'function')) { const msg='Komponen donasi gagal dimuat. Coba refresh halaman.'; if (window.Swal && typeof window.Swal.fire==='function') { window.Swal.fire({ title:'Gagal Memuat', text:msg, icon:'error', confirmButtonColor:'#16a34a' }); } else { alert(msg); } } }, 2500);
          }
        };
      }

      // Initialize tabs for dokumentasi related to this program
      if (programId) {
        initProgramTabs(programId);
      } else {
        // Ensure at least desc tab exists for keyboard nav
        initProgramTabs('');
      }

      // Load related programs (exclude current, prefer same category when possible)
      try { await loadRelatedPrograms({ currentId: programId, currentSlug: slug, kategoriSlug }); } catch(_) {}

      // Start polling for real-time updates on this program detail page
      try {
        if (typeof window !== 'undefined' && typeof window.PublicDonationSSE === 'function' && programId) {
          const sse = new window.PublicDonationSSE();
          // Mirror homepage behavior but also target detail DOM when id matches
          const originalUpdate = sse.updateProgramProgress.bind(sse);
          let __updTimer = null; let __pending = null;
          sse.updateProgramProgress = function(progress){
            try { originalUpdate(progress); } catch(_) {}
            try {
              const pid = String(progress && progress.program_id);
              if (!pid || String(programId) !== pid) return;
              __pending = progress;
              if (__updTimer) return;
              __updTimer = setTimeout(() => {
                try {
                  const p = __pending || progress;
                  __pending = null; __updTimer = null;
                  const pct = Math.max(0, Math.min(100, Math.round(Number(p.new_percentage) || 0)));
                  if (el.progressBar) {
                    const prev = Number(el.progressBar.dataset.pct || '');
                    if (prev !== pct) {
                      el.progressBar.className = el.progressBar.className.replace(/\bprogress-w-\d+\b/g, '').trim();
                      el.progressBar.classList.add('progress-w-' + pct);
                      el.progressBar.dataset.pct = String(pct);
                    }
                  }
                  // Update collected/target text if changed
                  if (el.progressText) {
                    const newText = (typeof rupiah==='function' ? rupiah(p.new_collected||0) : ('Rp'+(Number(p.new_collected||0)).toLocaleString('id-ID'))) + ' / ' + (typeof rupiah==='function' ? rupiah(target) : ('Rp'+target.toLocaleString('id-ID')));
                    if (el.progressText.textContent !== newText) {
                      el.progressText.textContent = newText;
                    }
                  }
                  // Update donor count if changed
                  if (el.donorCount) {
                    const newDonor = (Number(p.new_donor_count||0)).toLocaleString('id-ID') + ' Donatur';
                    if (el.donorCount.textContent !== newDonor) {
                      el.donorCount.textContent = newDonor;
                    }
                    el.donorCount.style.display = 'inline-flex';
                  }
                } catch(_) { /* noop */ }
              }, 120);
            } catch(_) { /* silent */ }
          };
          // Less noise on detail page
          sse.config.developmentMode = false;
          sse.start();
        }
      } catch(_) { /* ignore SSE init errors */ }
    } catch (e) {
      if (window.isDevelopment) console.error('[program] load error:', e);
      if (el.title) el.title.textContent = 'Program tidak ditemukan';
      setDescription('Mohon maaf, program yang Anda cari tidak ditemukan atau telah diarsipkan.');
      if (el.progressBar) {
        try {
          el.progressBar.className = el.progressBar.className.replace(/\bprogress-w-\d+\b/g, '').trim();
          el.progressBar.classList.add('progress-w-0');
          el.progressBar.dataset.pct = '0';
          el.progressBar.style.width = '';
        } catch(_) {}
      }
      if (el.progressText) el.progressText.textContent = 'Rp0 / Rp0';
      if (el.targetAmount) el.targetAmount.textContent = 'Rp0';
    }
  }

  if (qid('program-detail-root')) loadProgram();

  // ---------------- Related Programs ----------------
  async function fetchRelated(limit){
    try {
      const url = new URL(asset('api/program/public.php'), window.location.origin);
      url.searchParams.set('action','list');
      if (limit) url.searchParams.set('limit', String(limit));
      const res = await fetch(url.toString(), { credentials:'same-origin' });
      if (!res.ok) throw new Error('HTTP '+res.status);
      const json = await res.json();
      if (!json || json.success!==true) return [];
      const list = (json.data && json.data.programs) || [];
      return Array.isArray(list) ? list : [];
    } catch { return []; }
  }

  function buildRelatedCard(p){
    const a = document.createElement('a');
    const href = '/program/' + encodeURIComponent(p.slug || '');
    a.href = href;
    a.className = 'block rounded-xl overflow-hidden border border-gray-200 shadow hover:shadow-md transition bg-white';
    const imgBox = document.createElement('div');
    imgBox.className = 'w-full aspect-video bg-gray-100';
    const img = document.createElement('img');
    img.loading = 'lazy';
    img.alt = textOnly(p.judul || 'Program');
    img.className = 'w-full h-full object-cover';
    img.src = normalizeImageUrl(p.image_url || p.gambar || '');
    imgBox.appendChild(img);
    const body = document.createElement('div');
    body.className = 'p-4';
    const h = document.createElement('h3');
    h.className = 'text-base font-semibold text-gray-900 line-clamp-2';
    h.textContent = p.judul || 'Program';
    const progressWrap = document.createElement('div');
    progressWrap.className = 'mt-3';
    const progressText = document.createElement('div');
    progressText.className = 'text-sm text-gray-700 mb-1';
    const collected = Number(p.collected || p.total_terkumpul || 0) || 0;
    const target = Number(p.target_nominal || p.target || 0) || 0;
    progressText.textContent = (typeof rupiah==='function'? rupiah(collected):('Rp'+collected.toLocaleString('id-ID'))) + ' / ' + (typeof rupiah==='function'? rupiah(target):('Rp'+target.toLocaleString('id-ID')));
    const barBox = document.createElement('div');
    barBox.className = 'w-full bg-gray-200 rounded-full h-2 overflow-hidden';
    const bar = document.createElement('div');
    const pct = target>0 ? Math.max(0, Math.min(100, Math.round((collected/target)*100))) : 0;
    bar.className = 'bg-green-600 h-2 rounded-full';
    bar.style.width = pct + '%';
    barBox.appendChild(bar);
    progressWrap.appendChild(progressText);
    progressWrap.appendChild(barBox);
    body.appendChild(h);
    body.appendChild(progressWrap);
    a.appendChild(imgBox);
    a.appendChild(body);
    return a;
  }

  async function loadRelatedPrograms({ currentId, currentSlug, kategoriSlug }){
    if (!el.relatedWrap || !el.relatedGrid) return;
    const programs = await fetchRelated(9);
    if (!programs.length) return;
    const filtered = programs.filter(p=> String(p.id) !== String(currentId) && String(p.slug||'') !== String(currentSlug||''));
    // Prefer same category first
    const sameCat = kategoriSlug ? filtered.filter(p=> String((p.kategori_slug||p.kategori||'')).toLowerCase()===String(kategoriSlug).toLowerCase()) : [];
    const rest = filtered.filter(p=> !sameCat.includes(p));
    const pick = [...sameCat, ...rest].slice(0, 3);
    if (!pick.length) return;
    el.relatedGrid.innerHTML = '';
    pick.forEach(p=> el.relatedGrid.appendChild(buildRelatedCard(p)));
    el.relatedWrap.classList.remove('hidden');
  }
})();