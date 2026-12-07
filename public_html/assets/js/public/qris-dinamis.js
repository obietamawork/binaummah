/*
 * QRIS Dinamis Integration Script
 * Features:
 *  - Create QR (POST /api/qris/create.php)
 *  - Render dynamic QR from qr_string
 *  - SSE real-time status (/api/sse/qris.php) + fallback polling
 *  - Auto switch modal state (pending -> success/failed)
 *  - Graceful timeout & retry
 */
(function(){
  const API_CREATE = baseUrl('api/qris/create.php');
  const API_STATUS = baseUrl('api/qris/status.php');
  const SSE_URL    = baseUrl('api/sse/qris.php');

  // Dynamic QRCode loader and renderer
  function renderQR(el, text){
    if (window.QRCode) {
      el.innerHTML = '';
      new QRCode(el, { text, width: 320, height: 320, correctLevel: (window.QRCode && window.QRCode.CorrectLevel ? window.QRCode.CorrectLevel.M : 1) });
      return;
    }
    // Render via Google Charts as static image; if blocked, fallback to raw text
    try {
      const enc = encodeURIComponent(String(text||''));
      const img = new Image();
      img.width = 320; img.height = 320; img.alt = 'QR';
      img.referrerPolicy = 'no-referrer';
      img.onload = function(){ /* ok */ };
      img.onerror = function(){
        el.textContent = String(text||'');
        el.style.whiteSpace = 'pre-wrap';
        el.style.fontSize = '10px';
      };
      img.src = 'https://chart.googleapis.com/chart?chs=320x320&cht=qr&chld=M|0&chl='+enc;
      el.innerHTML = ''; el.appendChild(img);
    } catch(_) {
      el.textContent = String(text||'');
      el.style.whiteSpace = 'pre-wrap';
      el.style.fontSize = '10px';
    }
  }

  function csrfToken(){
    const meta = document.querySelector('meta[name="csrf-token"]');
    return meta ? meta.getAttribute('content') : (window.CSRF_TOKEN || '');
  }

  async function createQRIS(payload){
    let token = csrfToken();
    // If token empty, try to read from cookie (XSRF-TOKEN) or meta refresh
    if(!token){
      try {
        const m = document.cookie.match(/(?:^|; )XSRF-TOKEN=([^;]+)/); if(m) token = decodeURIComponent(m[1]);
      } catch(_){}
    }
    const headers = {'Content-Type':'application/json'};
    if (token) headers['X-CSRF-Token']=token;
  const res = await fetch(API_CREATE,{
      method:'POST',
      headers:headers,
      credentials:'same-origin',
      body:JSON.stringify(payload)
    });
    if(!res.ok) throw new Error('Create failed '+res.status);
    const j = await res.json();
    if(!j.success) throw new Error(j.message||'Create error');
    return j.data;
  }

  async function fetchStatus(orderId){
    const res = await fetch(API_STATUS+'?order_id='+encodeURIComponent(orderId), {cache:'no-store'});
    if(!res.ok) throw new Error('Status fetch failed');
    const j = await res.json();
    if(!j.success) throw new Error(j.message||'Status error');
    return j.data;
  }

  function baseUrl(path){
    // Expect global BASE_URL defined in template; fallback
    if (window.BASE_URL) return window.BASE_URL + path;
    const loc = window.location;
    const base = loc.origin + (loc.pathname.split('/program/')[0] || '/');
    return base.replace(/\/$/,'/') + path.replace(/^\//,'');
  }

  // Modal state controller (integrate with existing modal system)
  const qrState = {
    currentOrder:null,
    expiresAt:null,
    pollTimer:null,
    sse:null,
  attempts:0,
  countdownTimer:null,
  finished:false
  };

  function drawQR(container, text, data){
    // 1) Try in-page library
    if (window.QRCode) {
      container.innerHTML = '';
      try { new QRCode(container, { text: String(text||''), width: 320, height: 320, correctLevel: (window.QRCode && window.QRCode.CorrectLevel ? window.QRCode.CorrectLevel.M : 1) }); return; } catch(_){}
    }
    // 2) Try Google Charts image
    const img = new Image();
    img.width = 320; img.height = 320; img.alt = 'QR'; img.referrerPolicy = 'no-referrer';
    img.onload = function(){ /* rendered */ };
    img.onerror = function(){
      // 3) Fallback to Midtrans-provided QR image URLs if available
      const urls = [];
      if (data && data.qr_image_url) urls.push(String(data.qr_image_url));
      if (data && data.qr_url) urls.push(String(data.qr_url));
      try {
        if (data && Array.isArray(data.actions)) {
          const a1 = data.actions.find(a => a && /generate-qr-code-v2/i.test(a.name||''));
          const a0 = data.actions.find(a => a && /generate-qr-code(?!-v2)/i.test(a.name||''));
          if (a1 && a1.url) urls.push(String(a1.url));
          if (a0 && a0.url) urls.push(String(a0.url));
        }
      } catch(_){ }
      if (urls.length) {
        let tried = 0;
        const tryNext = ()=>{
          if (tried >= urls.length) { container.textContent = String(text||''); container.style.whiteSpace='pre-wrap'; container.style.fontSize='10px'; return; }
          const u = urls[tried++];
          img.onerror = tryNext; img.onload = function(){ /* ok */ };
          img.src = u;
          container.innerHTML = ''; container.appendChild(img);
        };
        tryNext();
        return;
      }
      // 4) Last resort: raw string
      container.textContent = String(text||''); container.style.whiteSpace='pre-wrap'; container.style.fontSize='10px';
    };
    const enc = encodeURIComponent(String(text||''));
  img.src = 'https://chart.googleapis.com/chart?chs=320x320&cht=qr&chld=M|0&chl='+enc;
    container.innerHTML = '';
    container.appendChild(img);
  }

  function openQRModal(data){
    // Prevent double-open when already processing another order
    if (qrState.currentOrder && qrState.currentOrder === data.order_id) {
      return;
    }
    qrState.finished = false;
    qrState.currentOrder = data.order_id;
    qrState.expiresAt = new Date(data.expires_at);
    // Assume modal elements exist
    const modal = document.getElementById('modal-qris');
    if (modal) modal.classList.remove('hidden');
    const qrBox = document.getElementById('qris-qr-box');
    if (qrBox) {
      const text = data.qr_string || data.qrString || '';
      qrBox.innerHTML = '';
      if (text) {
        drawQR(qrBox, text, data);
      } else {
        const msg = document.createElement('div');
        msg.className = 'text-sm text-red-600';
        msg.textContent = 'QRIS tidak tersedia. Coba beberapa saat lagi.';
        qrBox.appendChild(msg);
      }
    }
  updateCountdown();
  startCountdown();
    attachSSE();
    startPollingFallback();
  }

  function showFinal(status){
  if (qrState.finished) return; // avoid duplicate popups
    clearTimers();
    const success = (status==='berhasil');
    const modalQR = document.getElementById('modal-qris');
    if (modalQR) modalQR.classList.add('hidden');
    const modalDone = document.getElementById('modal-qris-finish');
    if (modalDone) {
  qrState.finished = true;
  modalDone.classList.remove('hidden');
  const textEl = modalDone.querySelector('[data-status-text]');
  const chipEl = modalDone.querySelector('[data-status-chip]');
  if (textEl) textEl.textContent = success ? 'Pembayaran Berhasil' : 'Pembayaran Gagal / Expired';
  if (chipEl) chipEl.className = success ? 'bu-chip success' : 'bu-chip fail';
    }
  // Redirect logic (Finish / Error URL). Allow global override via window.QRISDinamisRedirects
    try {
  const redirects = window.QRISDinamisRedirects || {};
      const ref = qrState.currentOrder;
      const invoiceUrl = (pathRef, extra='') => {
        // Determine base path preserving subfolder (e.g. /binaummah/public_html/invoice/)
        const locParts = location.pathname.split('/').filter(Boolean);
        const idx = locParts.indexOf('invoice');
        let prefix = '/invoice/';
        if (idx > -1) {
          prefix = '/' + locParts.slice(0, idx+1).join('/') + '/';
        }
        const base = prefix + '?ref=' + encodeURIComponent(pathRef);
        return extra ? base + (base.includes('?') ? '&' : '?') + extra : base;
      };
      let target = '';
      if (success) {
        target = redirects.finish_url || invoiceUrl(ref, 'status=success');
      } else {
        const isExpired = /expir|expired/i.test(String(status));
        target = (isExpired ? (redirects.expired_url || invoiceUrl(ref, 'status=expired')) : (redirects.error_url || invoiceUrl(ref, 'status=failed')));
      }
      // Placeholder substitution {{REF}} or REF_PLACEHOLDER
      if (target && /REF_PLACEHOLDER|\{\{REF\}\}/.test(target)) {
        target = target.replace(/REF_PLACEHOLDER|\{\{REF\}\}/g, encodeURIComponent(ref));
      }
      if (target) {
        // Delay a bit so user sees final state modal
        setTimeout(()=>{ window.location.href = target; }, 1400);
      }
    } catch(_){}
  }

  function clearTimers(){
    if (qrState.pollTimer) clearInterval(qrState.pollTimer);
    if (qrState.sse) { qrState.sse.close(); }
  if (qrState.countdownTimer) clearInterval(qrState.countdownTimer);
  qrState.pollTimer = null;
  qrState.sse = null;
  qrState.countdownTimer = null;
  }

  function startPollingFallback(){
    qrState.pollTimer = setInterval(async ()=>{
      if(!qrState.currentOrder) return;
      try {
        const d = await fetchStatus(qrState.currentOrder);
        if (d.final) showFinal(d.status);
      } catch(e) {
        // ignore transient errors
      }
    }, 10000);
  }

  function attachSSE(){
    if (!window.EventSource) return; // fallback to polling only
    try {
      const sse = new EventSource(SSE_URL + '?last_id=0');
      qrState.sse = sse;
      sse.addEventListener('qris_transaction_final', ev => {
        try {
          const data = JSON.parse(ev.data);
          if (data.order_id === qrState.currentOrder) {
            showFinal(data.status);
          }
        } catch(_){/* */}
      });
      // Optionally handle new events for optimistic UI
    } catch(e){ /* SSE not available */ }
  }

  function updateCountdown(){
    const el = document.getElementById('qris-countdown');
    if(!el || !qrState.expiresAt) return;
    const now = new Date();
    const diff = qrState.expiresAt - now;
    if (diff <= 0) { el.textContent='Expired'; if(!qrState.finished){ showFinal('gagal'); } return; }
    const m = Math.floor(diff/60000);
    const s = Math.floor((diff%60000)/1000);
    el.textContent = (m.toString().padStart(2,'0'))+':'+(s.toString().padStart(2,'0'));
  }
  function startCountdown(){
    if (qrState.countdownTimer) clearInterval(qrState.countdownTimer);
    qrState.countdownTimer = setInterval(updateCountdown, 1000);
  }

  // Public API attach
  window.QRISDinamis = {
    initAndCreate: async function({program_donasi_id, nominal, nama_lengkap, nomor_whatsapp, pesan_doa, anonim}){
      const data = await createQRIS({program_donasi_id, nominal, nama_lengkap, nomor_whatsapp, pesan_doa: (pesan_doa||''), anonim: (anonim?1:0)});
      openQRModal(data);
      return data;
    },
  checkStatus: fetchStatus,
  // Allow runtime update of redirect URLs
  setRedirects: function(cfg){ try { window.QRISDinamisRedirects = Object.assign({}, window.QRISDinamisRedirects||{}, cfg||{}); } catch(_){} }
  };
})();
