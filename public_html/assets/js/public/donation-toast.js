/*
 * Public Donation Toast Notifications
 * Menampilkan notifikasi real-time donasi berhasil.
 * Format teks: "<Nama/Anonim> berdonasi Rp xxx.xxx"
 * - Hanya donasi dengan status berhasil (status_donasi == 'berhasil', transaction_status settlement/capture/success)
 * - Maksimal 3 toast tampil bersamaan (lainnya antre)
 * - Auto dismiss 6 detik, bisa di-close manual
 * - Menggunakan logo utama situs (favicon) jika tersedia
 */
(function(){
  const GLOBAL_KEY = 'PublicDonationToast';
  if (window[GLOBAL_KEY]) return; // prevent duplicate

  const TOAST_LIMIT = 3;           // maksimum visible bersamaan
  const DURATION = 6000;           // durasi per toast
  const RATE_LIMIT_MAX = 10;       // maksimum toast per menit
  const RATE_LIMIT_WINDOW = 60000; // 60 detik
  const MIN_INTERVAL_MS = 1000;    // jeda minimal antar toast tampil

  function formatAmount(amount) {
    if (amount == null) return '';
    const n = Number(String(amount).replace(/[^0-9]/g,'')) || 0;
    return new Intl.NumberFormat('id-ID',{style:'currency',currency:'IDR',minimumFractionDigits:0}).format(n);
  }

  function deriveName(d){
    if(!d || typeof d !== 'object') return 'Hamba Allah';
    const anonFlags = ['anonim','anonymous','anonym','is_anonymous','hide_name'];
    for (const k of anonFlags){
      if (d[k] === true || d[k] === 1 || d[k] === '1') return 'Hamba Allah';
    }
    const raw = d.display_name || d.nama_lengkap || d.name || d.donor_name || d.donor || d.author || d.original_name;
    const cleaned = (raw||'').toString().trim();
    if (!cleaned) return 'Hamba Allah';
    // Basic sanitize & truncate
    const safe = cleaned.replace(/[<>\n\r\t]/g,' ').slice(0,40);
    return safe || 'Hamba Allah';
  }

  function isSuccess(d){
    if(!d || typeof d !== 'object') return false;
    const status = (d.status || d.status_donasi || d.transaction_status || '').toString().toLowerCase();
    if(['berhasil','success','settlement','capture'].includes(status)) return true;
    // Midtrans success flag maybe
    if (d.success === true) return true;
    return false;
  }

  class ToastManager {
    constructor(){
      this.queue = [];
      this.active = new Set();
      this.container = null;
      this.logoUrl = null;
  this._init();
  this._rateTimestamps = []; // array timestamp (ms) untuk rate limit
  this._lastShowTime = 0;    // timestamp terakhir toast dimount
    }
    _init(){
      // Container
      this.container = document.createElement('div');
      this.container.setAttribute('aria-live','polite');
      this.container.setAttribute('role','region');
      this.container.id = 'donation-toast-container';
      this.container.style.position='fixed';
  // sementara top akan di-set oleh positioner dinamis
      this.container.style.right='1rem';
      this.container.style.display='flex';
      this.container.style.flexDirection='column';
      this.container.style.gap='0.75rem';
      this.container.style.zIndex='9998';
      try { const nonce=document.documentElement.getAttribute('data-csp-nonce'); if(nonce) this.container.setAttribute('nonce',nonce);} catch(_){ }
      document.addEventListener('DOMContentLoaded', ()=> {
        document.body.appendChild(this.container);
      });
      if (document.readyState === 'interactive' || document.readyState === 'complete') {
        if(!this.container.parentNode) document.body.appendChild(this.container);
      }
      // Style (scoped minimal)
      const style = document.createElement('style');
  style.textContent = `#donation-toast-container .donation-toast{background:#ffffffdd;backdrop-filter:blur(6px);border:1px solid #e5e7eb;border-radius:14px;padding:10px 14px;display:flex;align-items:center;gap:12px;box-shadow:0 4px 14px -2px rgba(0,0,0,.15);font-family:system-ui,-apple-system,Segoe UI,Roboto,Ubuntu,'Helvetica Neue',Arial,sans-serif;max-width:320px;transform:translateX(20px);opacity:0;animation:toast-in .5s cubic-bezier(.4,0,.2,1) forwards}#donation-toast-container .donation-toast.removing{animation:toast-out .35s ease forwards}#donation-toast-container .donation-toast .dt-logo{width:40px;height:40px;flex:0 0 auto;display:flex;align-items:center;justify-content:center;border-radius:10px;overflow:hidden;background:#fff;border:1px solid #f1f5f9}#donation-toast-container .donation-toast .dt-logo img{width:100%;height:100%;object-fit:contain}#donation-toast-container .donation-toast .dt-body{flex:1 1 auto;font-size:13px;line-height:1.35;color:#111827;font-weight:500}#donation-toast-container .donation-toast .dt-amount{display:block;font-size:12px;font-weight:600;color:#047857;margin-top:2px}#donation-toast-container .donation-toast button.dt-close{background:transparent;border:0;color:#6b7280;cursor:pointer;padding:4px;border-radius:6px;line-height:0;font-size:14px}#donation-toast-container .donation-toast button.dt-close:hover{background:#f3f4f6;color:#374151}@keyframes toast-in{0%{transform:translateX(30px);opacity:0}100%{transform:translateX(0);opacity:1}}@keyframes toast-out{0%{transform:translateX(0);opacity:1}100%{transform:translateX(25px);opacity:0}}@media (max-width:640px){#donation-toast-container{right:.75rem;top:.75rem}#donation-toast-container .donation-toast{max-width:calc(100vw - 1.5rem);width:100%;padding:9px 12px;border-radius:12px}#donation-toast-container .donation-toast .dt-logo{width:34px;height:34px;border-radius:8px}#donation-toast-container .donation-toast .dt-body{font-size:12px}#donation-toast-container .donation-toast .dt-amount{font-size:11px}}@media (max-width:380px){#donation-toast-container .donation-toast{padding:8px 10px;gap:10px}#donation-toast-container .donation-toast .dt-logo{width:30px;height:30px}#donation-toast-container .donation-toast .dt-body{font-size:11.5px}#donation-toast-container .donation-toast .dt-amount{font-size:10.5px}}`;
      try { const nonce=document.documentElement.getAttribute('data-csp-nonce'); if(nonce) style.setAttribute('nonce',nonce);} catch(_){ }
      document.head.appendChild(style);
      // Determine logo
      this.logoUrl = this._detectLogo();
      this._setupPositionWatcher();
    }
    _setupPositionWatcher(){
      const reposition = () => {
        try {
          // Cari elemen header/nav sticky paling atas
          const nav = document.querySelector('nav.sticky') || document.querySelector('nav');
          let base = 0;
            if (nav) {
              const rect = nav.getBoundingClientRect();
              base = (rect.height || 0);
            }
          // Offset tambahan 8px
          this.container.style.top = Math.max(0, base + 8) + 'px';
        } catch(_) {}
      };
      if (document.readyState === 'complete' || document.readyState === 'interactive') {
        setTimeout(reposition, 50);
      } else {
        document.addEventListener('DOMContentLoaded', () => setTimeout(reposition, 50));
      }
      window.addEventListener('resize', () => reposition());
      window.addEventListener('orientationchange', () => reposition());
      // Re-run setelah 1s untuk kasus font swap
      setTimeout(reposition, 1000);
    }
    _rateAllowed(){
      const now = Date.now();
      // buang timestamp di luar window
      this._rateTimestamps = this._rateTimestamps.filter(t => now - t < RATE_LIMIT_WINDOW);
      if (this._rateTimestamps.length >= RATE_LIMIT_MAX) return false;
      this._rateTimestamps.push(now);
      return true;
    }
    _enqueueOrDelayShow(donation){
      const now = Date.now();
      const since = now - this._lastShowTime;
      if (since >= MIN_INTERVAL_MS && this.active.size < TOAST_LIMIT){
        this._doShow(donation);
      } else {
        this.queue.push({ donation, delayed:true });
        this._drain();
      }
    }
    _detectLogo(){
      // Try favicon or an existing header/nav logo image
      const fav = document.querySelector('link[rel~="icon"], link[rel="shortcut icon"]');
      if (fav && fav.href) return fav.href;
      const img = document.querySelector('img[src*="logo" i]');
      if (img && img.src) return img.src;
      return (window.BASE_URL ? window.BASE_URL.replace(/\/$/,'') : '') + '/assets/images/favico.png';
    }
    show(donation){
      if(!isSuccess(donation)) return; // only success
      if(!this._rateAllowed()) return; // rate limit tercapai
      return this._enqueueOrDelayShow(donation);
    }
    _doShow(donation){
      const name = deriveName(donation);
      const amount = formatAmount(donation.amount || donation.raw_amount || donation.rawAmount || donation.nominal_donasi || donation.nominal || donation.total || donation.gross_amount);
      if(!amount) return;
      const text = name + ' berdonasi';
      const el = document.createElement('div');
      el.className='donation-toast';
      el.innerHTML = '<div class="dt-logo">'+(this.logoUrl?('<img alt="Logo" decoding="async" src="'+this.logoUrl+'" loading="lazy" />'):'')+'</div>'+
        '<div class="dt-body"><span class="dt-text"></span><span class="dt-amount"></span></div>'+
        '<button type="button" class="dt-close" aria-label="Tutup">✕</button>';
      const textSpan = el.querySelector('.dt-text');
      const amountSpan = el.querySelector('.dt-amount');
      textSpan.textContent = text;
      amountSpan.textContent = amount;
      // Close logic
      const closeBtn = el.querySelector('button.dt-close');
      closeBtn.addEventListener('click', () => this._remove(el));
      // Hover pause
      let timer = setTimeout(()=>this._remove(el), DURATION);
      el.addEventListener('mouseenter', ()=>{ if(timer){clearTimeout(timer); timer=null;} });
      el.addEventListener('mouseleave', ()=>{ if(!timer){ timer=setTimeout(()=>this._remove(el), 1800); } });
      // Insert
      if (this.active.size >= TOAST_LIMIT){
        this.queue.push({ donation });
        return;
      }
      this._mount(el);
    }
    _mount(el){
      const now = Date.now();
      this._lastShowTime = now;
      this.container.appendChild(el);
      this.active.add(el);
    }
    _remove(el){
      if(!el || !this.active.has(el)) return;
      el.classList.add('removing');
      setTimeout(()=>{
        this.active.delete(el);
        if(el.parentNode) el.parentNode.removeChild(el);
        this._drain();
      }, 340);
    }
    _drain(){
      if (this._drainScheduled) return;
      const attempt = () => {
        this._drainScheduled = false;
        if (!this.queue.length) return;
        if (this.active.size >= TOAST_LIMIT) return; // tunggu slot
        const gap = Date.now() - this._lastShowTime;
        if (gap < MIN_INTERVAL_MS) {
          this._drainScheduled = true;
          return setTimeout(attempt, MIN_INTERVAL_MS - gap);
        }
        const item = this.queue.shift();
        if (item) this._doShow(item.donation);
        if (this.queue.length) {
          this._drainScheduled = true;
          setTimeout(attempt, MIN_INTERVAL_MS);
        }
      };
      this._drainScheduled = true;
      setTimeout(attempt, 50);
    }
    // API that ignores non-success silently
    maybe(donation){ this.show(donation); }
  }

  window[GLOBAL_KEY] = new ToastManager();

  // Fallback auto-initialize SSE jika halaman Donasi / Beranda dan SSE belum jalan
  (function(){
    let started = false;
    function startSSE(){
      if (started) return;
      if (window.__PUBLIC_DONATION_SSE_STARTED__) { started = true; return; }
      if (window.publicDonationSSE || window.publicSSE) { // already created elsewhere
        window.__PUBLIC_DONATION_SSE_STARTED__ = true; started = true; return;
      }
      if (typeof window.PublicDonationSSE === 'function') {
        try {
          const inst = new window.PublicDonationSSE();
          window.publicDonationSSE = inst;
          window.__PUBLIC_DONATION_SSE_STARTED__ = true;
          inst.start();
          started = true;
        } catch(e){ /* ignore */ }
      }
    }
    // Immediate early start for beranda & donasi (UX prioritas)
    function earlyIfPriority(){
      const page = document.body ? document.body.getAttribute('data-page') : '';
      if (['donasi','beranda'].includes(page)) {
        setTimeout(startSSE, 300);
      }
    }
    // Lazy start: user interaction OR 5s idle visible
    function setupLazy(){
      const fire = () => { startSSE(); remove(); };
      function remove(){ ['click','scroll','keydown','touchstart','mousemove'].forEach(ev=>window.removeEventListener(ev, fire,{passive:true})); }
      ['click','scroll','keydown','touchstart','mousemove'].forEach(ev=>window.addEventListener(ev, fire,{passive:true, once:true}));
      setTimeout(()=>{ if (!started && document.visibilityState==='visible') startSSE(); }, 5000);
      document.addEventListener('visibilitychange', ()=>{ if(!started && document.visibilityState==='visible') startSSE(); }, { once:true });
    }
    if (document.readyState === 'complete' || document.readyState === 'interactive') { earlyIfPriority(); setupLazy(); }
    else document.addEventListener('DOMContentLoaded', ()=>{ earlyIfPriority(); setupLazy(); });
  })();

  // Dev helper: trigger manual toast (only if debug flag)
  try {
    const dbg = (document.body && document.body.getAttribute('data-debug') === '1');
    if (dbg && !window.triggerDonationToastDebug) {
      window.triggerDonationToastDebug = function(name, amount){
        window[GLOBAL_KEY].show({ display_name: name || 'Tester', amount: amount || 10000, status: 'berhasil' });
      };
    }
  } catch(_){}
})();
