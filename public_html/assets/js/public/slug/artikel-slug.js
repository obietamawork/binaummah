// Artikel detail (by slug or id) - secure client script
// Requirements: window.assetUrl and window.BASE_URL are defined globally in header.php
(function(){
  'use strict';

  // Helpers
  function qs(sel){ return document.querySelector(sel); }
  function qid(id){ return document.getElementById(id); }
  function textOnly(v){ const d=document.createElement('div'); d.innerHTML=String(v||''); return (d.textContent||d.innerText||'').trim(); }
  function asset(path){ if (typeof window.assetUrl==='function') return window.assetUrl(path||''); const base=(window.BASE_URL||'/').replace(/\/?$/,'/'); return base+String(path||'').replace(/^\/+/, ''); }

  function parseSlugOrId(){
    try {
      const url = new URL(window.location.href);
      const sp = url.searchParams;
      const gotSlug = sp.get('slug');
      const gotId = sp.get('id');
      // Pretty URL support: /artikel/{slug}
      let slug = gotSlug || '';
      if (!slug) {
        const parts = url.pathname.replace(/\/+/g,'/').split('/').filter(Boolean);
        const idx = parts.indexOf('artikel');
        if (idx>=0 && parts[idx+1]) slug = parts[idx+1].replace(/[^a-z0-9-]+/ig,'');
      }
      const id = gotId ? String(gotId).replace(/[^0-9]+/g,'') : '';
      return { slug, id };
    } catch { return { slug:'', id:'' }; }
  }

  function normalizeMediaUrl(raw){
    if (!raw) return '';
    let v = String(raw).trim();
    if (/^https?:\/\//i.test(v)) return v;
    v = v.replace(/^\/+/, '');
    v = v.replace(/^public_html\//i,'');
    v = v.replace(/^binaummah\/(public_html\/)?/i,'');
    if (/^uploads\//i.test(v)) v = 'assets/' + v; // uploads -> assets/uploads
    // default to assets path if already assets/
    if (/^assets\//i.test(v)) return asset(v);
    return asset(v);
  }

  function setMetaBasic(title, description, image){
    try {
      document.title = (title ? (title + ' - BINA UMMAH') : 'Dokumentasi - BINA UMMAH');
      const desc = textOnly(description||'').slice(0,160);
      const setMeta = (name, content)=>{ if(!content) return; let m=document.querySelector(`meta[name="${name}"]`); if(!m){ m=document.createElement('meta'); m.setAttribute('name',name); document.head.appendChild(m);} m.setAttribute('content',content); };
      const setOG = (prop, content)=>{ if(!content) return; let m=document.querySelector(`meta[property="${prop}"]`); if(!m){ m=document.createElement('meta'); m.setAttribute('property',prop); document.head.appendChild(m);} m.setAttribute('content',content); };
      setMeta('description', desc);
      setOG('og:title', document.title);
      setOG('og:description', desc);
      if (image) setOG('og:image', image);
    } catch {}
  }

  // DOM refs
  const el = {
    title: qid('doc-title'),
    desc: qid('doc-description'),
    date: qid('doc-date'),
    location: qid('doc-location'),
    beneficiaries: qid('doc-beneficiaries'),
    amount: qid('doc-amount'),
    gallery: qid('media-gallery'),
    skeleton: qid('media-skeleton')
  };

  function showSkeleton(show){ if (!el.skeleton||!el.gallery) return; if(show){ el.skeleton.classList.remove('hidden'); el.gallery.classList.add('hidden'); } else { el.skeleton.classList.add('hidden'); el.gallery.classList.remove('hidden'); } }

  function renderMedia(list){
    if (!el.gallery) return;
    el.gallery.innerHTML = '';
    if (!Array.isArray(list) || list.length === 0) {
      const empty = document.createElement('div');
      empty.className = 'aspect-video bg-gray-100 flex items-center justify-center text-gray-500';
      empty.textContent = 'Tidak ada media';
      el.gallery.appendChild(empty);
      return;
    }
    // Split videos and images, render videos first then images
    const vids = list.filter(m=>String(m.type||'').toLowerCase()==='video');
    const imgs = list.filter(m=>String(m.type||'').toLowerCase()!=='video');
    if (vids.length){
      const vgrid = document.createElement('div');
      // Center container and adapt columns for small counts
      const vCount = vids.length;
      let vCols = 'grid-cols-1 sm:grid-cols-2 lg:grid-cols-3';
      if (vCount === 1) vCols = 'grid-cols-1';
      else if (vCount === 2) vCols = 'grid-cols-1 sm:grid-cols-2 lg:grid-cols-2';
      vgrid.className = 'grid ' + vCols + ' place-items-center gap-5 w-full max-w-6xl mx-auto';
      vids.forEach((m)=>{
        const src = normalizeMediaUrl(m.url||m.file_path||m.nama||'');
        const item = document.createElement('div');
        item.className = 'w-full rounded-xl overflow-hidden border border-gray-200 shadow-md bg-white';
        const v = document.createElement('video');
        v.src = src; v.controls = true; v.playsInline = true; v.className = 'w-full h-auto aspect-video bg-black';
        item.appendChild(v);
        vgrid.appendChild(item);
      });
      el.gallery.appendChild(vgrid);
    }
    if (imgs.length){
      const igrid = document.createElement('div');
      // Center container and adapt columns for small counts
      const iCount = imgs.length;
      let iCols = 'grid-cols-1 sm:grid-cols-2 lg:grid-cols-3';
      if (iCount === 1) iCols = 'grid-cols-1';
      else if (iCount === 2) iCols = 'grid-cols-1 sm:grid-cols-2 lg:grid-cols-2';
      igrid.className = 'grid ' + iCols + ' place-items-center gap-5 w-full max-w-6xl mx-auto mt-4';
      imgs.forEach((m)=>{
        const src = normalizeMediaUrl(m.url||m.file_path||m.nama||'');
        const item = document.createElement('div');
        item.className = 'w-full rounded-xl overflow-hidden border border-gray-200 shadow-md bg-white';
        const img = document.createElement('img');
        img.alt = 'Media'; img.loading='lazy'; img.referrerPolicy='no-referrer';
        img.className = 'w-full h-full object-cover aspect-video bg-gray-50';
        img.onerror = function(){ this.className = 'w-full h-full object-contain aspect-video bg-gray-50'; };
        img.src = src || asset('assets/images/default-program.jpg');
        item.appendChild(img);
        igrid.appendChild(item);
      });
      el.gallery.appendChild(igrid);
    }

    // Do not append metadata containers here; they will be created below the gallery in setDetail()
    el._primaryMeta = null;
    el._metaContainer = null;
  }

  function setDetail(d){
    const title = d.judul || 'Dokumentasi';
    const desc = d.deskripsi || d.description || '';
    const tanggal = d.tanggal_kegiatan || d.tanggal || d.date || '';
    const lokasi = d.lokasi || d.location || '';
    const penerima = Number(d.penerima_donasi || d.beneficiaries || 0) || 0;
    const disalurkan = Number(d.donasi_disalurkan || d.amount || 0) || 0;

    if (el.title) {
      el.title.textContent = title;
      try { el.title.classList.add('text-center','text-xl','md:text-2xl','font-bold','text-gray-900'); } catch {}
    }
    // Helper to format date with fallback
    function fmtID(val){ try { const dt = new Date(val); if (!isNaN(dt.getTime())) return dt.toLocaleDateString('id-ID',{year:'numeric',month:'long',day:'numeric'}); } catch {} return String(val||''); }
    // Date under title (robustly place right after title)
    if (tanggal && el.title && el.title.parentElement) {
      const dateEl = document.createElement('div');
      dateEl.textContent = fmtID(tanggal);
      dateEl.className = 'text-center text-sm text-gray-600 mt-1';
      if (dateEl.textContent) {
        const parent = el.title.parentElement;
        parent.insertBefore(dateEl, el.title.nextSibling);
      }
    }
    if (el.desc) {
      el.desc.innerHTML = '<p>'+ (textOnly(desc).replace(/\n/g,'<br>') || '—') +'</p>';
      try { el.desc.classList.add('prose','max-w-none','text-gray-800','text-base','md:text-lg','leading-relaxed'); } catch {}
    }

    // Hide legacy meta rows to avoid duplication (we render unified pills below gallery)
    if (el.date) { try { el.date.classList.add('hidden'); } catch {} }
    if (el.location) { try { el.location.classList.add('hidden'); } catch {} }
    if (el.beneficiaries) { try { el.beneficiaries.classList.add('hidden'); } catch {} }
    if (el.amount) { try { el.amount.classList.add('hidden'); } catch {} }
    // Also hide the wrapper <div> that holds these spans (the flex row under title)
    try {
      const candidates = [el.date, el.location, el.beneficiaries, el.amount].filter(Boolean);
      const parent = candidates.length ? candidates[0].parentElement : null;
      if (parent) parent.classList.add('hidden');
    } catch {}

    let ogImage = '';
    if (Array.isArray(d.media) && d.media.length>0) {
      const first = d.media[0];
      ogImage = normalizeMediaUrl(first.url||first.file_path||first.nama||'');
    }
    setMetaBasic(title, desc, ogImage);

    const mediaMapped = Array.isArray(d.media) ? d.media.map((m)=>{
      const isVid = /video/i.test(String(m.tipe||m.type||''));
      const raw = m.file_path || m.url || (m.nama ? ('assets/uploads/dokumentasi/' + String(m.nama).replace(/^.*[\\/]/,'')) : '');
      return { type: isVid ? 'video' : 'image', url: normalizeMediaUrl(raw) };
    }) : [];
    renderMedia(mediaMapped);

    // Create metadata containers as siblings below the gallery
    if (el.gallery && el.gallery.parentElement){
      const parent = el.gallery.parentElement;
      // Primary row
      let primary = parent.querySelector('[data-meta-primary]');
      if (!primary){
        primary = document.createElement('div');
        primary.setAttribute('data-meta-primary','');
        primary.className = 'mt-4 flex justify-center';
        parent.insertBefore(primary, el.gallery.nextSibling);
      }
      primary.innerHTML = '';
      let penyaluran = String(d.penyaluran || d.tipe || '').trim();
      if (!penyaluran) { penyaluran = 'Umum'; }
      const prim = document.createElement('div');
      prim.className = 'inline-flex items-center justify-center px-4 py-2 rounded-full text-sm font-semibold border border-gray-300 shadow-sm text-gray-800';
      prim.textContent = penyaluran.toUpperCase();
      primary.appendChild(prim);

      // Secondary grid
      let meta = parent.querySelector('[data-meta-secondary]');
      if (!meta){
        meta = document.createElement('div');
        meta.setAttribute('data-meta-secondary','');
        meta.className = 'mt-2 grid grid-cols-1 sm:grid-cols-2 gap-3 place-items-center';
        parent.insertBefore(meta, primary.nextSibling);
      }
      meta.innerHTML = '';
      if (disalurkan>0) {
        let amt = 'Rp' + disalurkan.toLocaleString('id-ID');
        try { amt = new Intl.NumberFormat('id-ID',{style:'currency',currency:'IDR',maximumFractionDigits:0}).format(disalurkan); } catch {}
        const it1 = document.createElement('div');
        it1.className = 'inline-flex items-center justify-center px-4 py-2 rounded-full text-sm font-semibold border border-gray-300 shadow-sm text-gray-800';
        it1.textContent = 'Donasi Disalurkan: ' + amt;
        meta.appendChild(it1);
      }
      if (penerima>0) {
        const it2 = document.createElement('div');
        it2.className = 'inline-flex items-center justify-center px-4 py-2 rounded-full text-sm font-semibold border border-gray-300 shadow-sm text-gray-800';
        it2.textContent = 'Jumlah Penerima Donasi: ' + penerima.toLocaleString('id-ID') + ' orang';
        meta.appendChild(it2);
      }
    }
  }

  async function loadDokumentasi(){
    const { slug, id } = parseSlugOrId();
    if (!slug && !id) {
      if (el.title) el.title.textContent = 'Dokumentasi tidak ditemukan';
      if (el.desc) el.desc.innerHTML = '<p>Mohon maaf, dokumentasi yang Anda cari tidak ditemukan atau telah diarsipkan.</p>';
      if (el.gallery) el.gallery.innerHTML = '<div class="aspect-video bg-gray-100 flex items-center justify-center text-gray-500">Tidak ada media</div>';
      return;
    }
    try {
      showSkeleton(true);
      const base = asset('');
      const url = base + 'api/dokumentasi/detail.php' + (slug ? ('?slug=' + encodeURIComponent(slug)) : ('?id=' + encodeURIComponent(id)));
      const res = await fetch(url, { credentials:'same-origin', headers: { 'Accept':'application/json' } });
      if (!res.ok) throw new Error('HTTP '+res.status);
      const json = await res.json();
      if (!json || json.success!==true || !json.data) throw new Error(json && json.message || 'Data tidak ditemukan');
      setDetail(json.data);
    } catch (e) {
      if (window.isDevelopment) console.error('[artikel] load error:', e);
      if (el.title) el.title.textContent = 'Dokumentasi tidak ditemukan';
      if (el.desc) el.desc.innerHTML = '<p>Mohon maaf, dokumentasi yang Anda cari tidak ditemukan atau telah diarsipkan.</p>';
      if (el.gallery) el.gallery.innerHTML = '<div class="aspect-video bg-gray-100 flex items-center justify-center text-gray-500">Tidak ada media</div>';
    } finally {
      showSkeleton(false);
    }
  }

  // Run
  if (qid('doc-detail-root')) loadDokumentasi();
})();