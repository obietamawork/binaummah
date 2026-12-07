// Secure rebuilt QRISLogManager (feature parity with QRISTabManager minus Program column)
// Added advanced hardening: integrity checksum, encrypted detail cache (XOR obfuscation),
// internal event bus (pageChange, filtersApplied), rate-limited filters, removed global exposure,
// pagination delegation (no inline onclick), optional debug helper auto-removed if not enabled.
// NOTE: XOR obfuscation here is NOT cryptographic security; it's lightweight in‑memory hiding.
// For CSP, apply strict headers server-side (sample snippet provided separately).

import { BaseManager } from './BaseManager.js';
import { formatJakartaDateTimeColon } from '../utils/time.js';

export class QRISLogManager extends BaseManager {
  // Core state
  #container; #tableBody; #pagination; #listenersBound=false;
  #currentData=[]; #filteredData=[]; #currentPage=1; #itemsPerPage=25; #totalItems=0; #activeFilterApplied=false;
  #sortConfig={ field:'waktu', direction:'desc' }; // default sort by waktu (sanitized field)
  #loading=false; #destroyed=false; #filterObserver; // mutation observer for dynamic filter elements
  // Advanced security / UX fields
  #lastFilterTs=0;                // rate-limit marker for rapid filter input
  #detailCache=new Map();         // encrypted (obfuscated) detail cache
  #encKey;                        // per-session XOR key
  #bus=new EventTarget();         // internal event bus

  // Endpoint placeholders (resolved at runtime)
  #laporanEP; // laporan/qris.php
  #detailEP;  // qris/detail.php?id={id}

  constructor(){
    super();
    // Primary container (id fallback to data-module)
    this.#container=document.getElementById('qris-log') || document.querySelector('[data-module="qris-log"],[data-manager="QRISLogManager"]');
    this.#tableBody=document.getElementById('qrisTableBody');
    this.#pagination=document.getElementById('pageNumbersQRIS') || document.getElementById('pageNumbers');
    this.log('QRISLogManager constructed');
    // Generate ephemeral XOR key (best effort; not crypto)
    try{ this.#encKey = crypto.getRandomValues(new Uint8Array(32)); }catch{ this.#encKey = new Uint8Array(32).fill(157); }
    // Debug helper now opt-in (set window.QRIS_DEBUG=true before init to enable)
    if(window.QRIS_DEBUG){
      window.__debugQRIS = () => ({
        activeFilterApplied: this.#activeFilterApplied,
        totalRaw: this.#currentData.length,
        totalFiltered: this.#filteredData.length,
        currentPage: this.#currentPage,
        itemsPerPage: this.#itemsPerPage,
        sort:this.#sortConfig,
        els: Object.fromEntries(Object.entries(this._els||{}).map(([k,v])=>[k, !!v]))
      });
    }
  }

  async init(){
    await this.#ready();
    this.#resolveEndpoints();
    this.#cacheStatsEls();
    this.#injectFiltersIfMissing();
    // Re-cache after injection
    this.#cacheStatsEls();
    this.#setupEventListeners();
    // Force a post-bind verification
    this.#verifyFilterBindings();
    await this.refresh();
    // After first data load, ensure filters still bound (some pages mutate DOM after load)
    setTimeout(()=> this.#verifyFilterBindings('post-load'), 500);
    // Remove debug helper automatically if not in debug mode
    if(!window.QRIS_DEBUG && window.__debugQRIS){ try{ delete window.__debugQRIS; }catch{} }
  }

  async #ready(){ if(document.readyState==='loading') await new Promise(r=>document.addEventListener('DOMContentLoaded',r,{once:true})); }

  #resolveEndpoints(){
    // Read from container data attributes (preferred) else fallback
    const c=this.#container;
    const laporanRaw=c?.dataset?.epLaporan || 'laporan/qris.php';
    const detailRaw=c?.dataset?.epDetail || 'qris/detail.php';
    // Build full API URLs through BaseManager.api() to unify prefix & add base path
    this.#laporanEP = /^(https?:)?\//.test(laporanRaw) ? laporanRaw : this.api(laporanRaw);
    this.#detailEP  = /^(https?:)?\//.test(detailRaw) ? detailRaw : this.api(detailRaw);
    // Obfuscate exposure by not leaving raw paths on the instance enumerable
    Object.defineProperty(this,'endpoints',{ value:{ laporan:'[secured]', detail:'[secured]' }, enumerable:true });
  }

  #cacheStatsEls(){
    const pick=(...ids)=>{ for(const id of ids){ const el=document.getElementById(id); if(el) return el; } return null; };
    this._els={
      succ:pick('successCount','qrisSuccessCount'),
      pend:pick('pendingCount','qrisPendingCount'),
      fail:pick('failedCount','qrisFailedCount'),
      amt:pick('totalAmount','qrisTotalAmount'),
      totalItems:pick('totalItemsText','totalItemsTextQRIS'),
      totalRecords:pick('totalRecords','totalQRISRecords'),
      itemsPerPage:pick('itemsPerPageQRIS','itemsPerPage'),
      prev:pick('prevPageQRIS','prevPage'),
      next:pick('nextPageQRIS','nextPage'),
      // export buttons removed (lean mode)
      statusFilter:pick('qrisStatusFilter','statusFilterQRIS','statusFilter'),
      search:pick('qrisSearch','searchQRIS','searchInput'),
      dateFrom:pick('qrisDateFrom','dateFromQRIS','startDate'),
      dateTo:pick('qrisDateTo','dateToQRIS','endDate'),
      minAmount:pick('qrisMinAmount','minAmountQRIS','minAmount'),
      maxAmount:pick('qrisMaxAmount','maxAmountQRIS','maxAmount'),
      reset:pick('qrisResetFilters','resetQRISFilters','clearFilters'),
      refresh:pick('refreshBtn','refreshQRIS')
    };
    this.log('Cached elements (debug):', Object.keys(this._els).reduce((a,k)=>{a[k]=!!this._els[k];return a;},{}));
    if(!this.#tableBody) console.warn('[QRISLog] qrisTableBody element NOT found');
  }

  #injectFiltersIfMissing(){
    // Recognize existing view IDs to avoid duplicate injection
    const needSearch = !document.getElementById('qrisSearch') && !document.getElementById('searchQRIS') && !document.getElementById('searchInput');
    const needStatus = !document.getElementById('qrisStatusFilter') && !document.getElementById('statusFilterQRIS') && !document.getElementById('statusFilter');
    const needReset  = !document.getElementById('qrisResetFilters') && !document.getElementById('resetQRISFilters') && !document.getElementById('clearFilters');
    if(!needSearch && !needStatus && !needReset) return; // nothing to do

    let host = this.#container;
    if(!host){ host = this.#tableBody?.closest?.('div,section,form') || document.body; }
    if(!host) return;

    const wrap = document.createElement('div');
    wrap.className = 'qris-filters flex flex-wrap items-center gap-3 mb-4';

    if(needSearch){
      const sWrap=document.createElement('div');
      sWrap.className='relative';
      sWrap.innerHTML=`<input id="qrisSearch" type="text" placeholder="Cari (ID / Donatur / Program)" class="border border-gray-300 rounded px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500" />`;
      wrap.appendChild(sWrap);
    }
    if(needStatus){
      const sel=document.createElement('select');
      sel.id='qrisStatusFilter';
      sel.className='border border-gray-300 rounded px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500';
      sel.innerHTML='<option value="">Semua Status</option><option value="berhasil">Berhasil</option><option value="pending">Pending</option><option value="gagal">Gagal</option>';
      wrap.appendChild(sel);
    }
    if(needReset){
      const btn=document.createElement('button');
      btn.id='qrisResetFilters';
      btn.type='button';
      btn.className='px-3 py-2 text-sm rounded bg-gray-200 hover:bg-gray-300 text-gray-700 font-medium';
      btn.textContent='Reset';
      wrap.appendChild(btn);
    }

    if(host.firstChild) host.insertBefore(wrap, host.firstChild); else host.appendChild(wrap);
    console.log('[QRISLog] Injected missing filter UI', { needSearch, needStatus, needReset });
  }

  #setupEventListeners(){
    if(this.#listenersBound) return;
    const E=this._els;
    this.log('Binding listeners...');
    if(E.itemsPerPage){
      this.addEventListener(E.itemsPerPage,'change',e=>{
        const allowed=[10,25,50,100];
        let val=parseInt(e.target.value,10); if(!allowed.includes(val)) val=25;
        console.log('[QRISLog] itemsPerPage change', val);
        this.#itemsPerPage=val; this.#currentPage=1; this.#renderTable(); this.#renderPagination();
      });
    }
    if(E.prev){ this.addEventListener(E.prev,'click',()=>this.goToPage(this.#currentPage-1)); }
    if(E.next){ this.addEventListener(E.next,'click',()=>this.goToPage(this.#currentPage+1)); }
    if(E.refresh){ this.addEventListener(E.refresh,'click',()=>this.refresh()); }
    if(E.statusFilter){ this.addEventListener(E.statusFilter,'change',()=>{ console.log('[QRISLog] status change', E.statusFilter.value); this.#applyFilters(); }); }
    if(E.search){
      this.addEventListener(E.search,'input', this.debounce(()=>{ const cleaned=this.#sanitizeSearch(E.search.value); if(E.search.value!==cleaned) E.search.value=cleaned; console.log('[QRISLog] search input', cleaned); this.#applyFilters(); },380));
    }
    [E.dateFrom,E.dateTo,E.minAmount,E.maxAmount].forEach(el=>{ if(el) this.addEventListener(el,'change',()=>{ console.log('[QRISLog] range filter change'); this.#applyFilters(); }); });
    if(E.reset){
      this.addEventListener(E.reset,'click',()=>{
        console.log('[QRISLog] reset filters clicked');
        ['statusFilter','search','dateFrom','dateTo','minAmount','maxAmount'].forEach(k=>{ const el=this._els[k]; if(el) el.value=''; });
        if(this._debouncedServerReload) clearTimeout(this._debouncedServerReload);
        this.#activeFilterApplied=false;
        if(this.#tableBody){ this.#tableBody.innerHTML='<tr><td colspan="6" class="px-6 py-6 text-center text-sm text-gray-500">Memuat ulang data…</td></tr>'; }
        this.#currentPage=1;
        this.#loadData();
      });
    }
    const sortButtons = (this.#container? this.#container.querySelectorAll('[data-sort]') : []) || [];
    sortButtons.forEach(btn=> this.addEventListener(btn,'click',()=> { console.log('[QRISLog] sort click', btn.dataset.sort); this.#handleSort(btn.dataset.sort); }) );
    // Pagination event delegation (removes inline onclick reliance)
    if(this.#pagination && !this.#pagination._delegated){
      this.addEventListener(this.#pagination,'click',e=>{ const b=e.target.closest('button[data-page]'); if(!b) return; const pg=parseInt(b.getAttribute('data-page'),10); if(!isNaN(pg)) this.goToPage(pg); });
      this.#pagination._delegated=true;
    }
    this.#listenersBound=true;
    this.log('Listeners bound');

    if(this.#container){
      this.addEventListener(this.#container,'input', e=>{
        const id=e.target?.id; if(!id) return;
        if(id==='qrisSearch' || id==='searchQRIS' || id==='searchInput'){
          if(!this._delegatedSearch){
            this._delegatedSearch = this.debounce(()=>{ const cleaned=this.#sanitizeSearch(e.target.value); if(e.target.value!==cleaned) e.target.value=cleaned; console.log('[QRISLog][delegated] search input', cleaned); this.#applyFilters(); },380);
          }
          this._delegatedSearch();
        }
      }, true);
      this.addEventListener(this.#container,'change', e=>{
        const id=e.target?.id; if(!id) return;
        if(['qrisStatusFilter','statusFilterQRIS','statusFilter','qrisDateFrom','dateFromQRIS','startDate','qrisDateTo','dateToQRIS','endDate','qrisMinAmount','minAmountQRIS','minAmount','qrisMaxAmount','maxAmountQRIS','maxAmount'].includes(id)){
          console.log('[QRISLog][delegated] change', id);
          this.#applyFilters();
        }
      }, true);
      console.log('[QRISLog] Delegated filter listeners active');
      this.#observeFilters();
    }
  }

  #verifyFilterBindings(stage='init'){
    try{
      const sf=this._els?.statusFilter; const sch=this._els?.search; let flags={};
      flags.statusEl=!!sf; flags.searchEl=!!sch;
      flags.statusDirect = !!(sf && sf.dataset.bound);
      flags.searchDirect = !!(sch && sch.dataset.bound);
      console.log(`[QRISLog] verifyFilterBindings (${stage})`, flags);
      if(sf && !flags.statusDirect){ sf.addEventListener('change', ()=>{ console.log('[QRISLog][fallback-inline] status change', sf.value); this.#applyFilters(); }, { once:false }); sf.dataset.bound='1'; }
      if(sch && !flags.searchDirect){ sch.addEventListener('input', this.debounce(()=>{ console.log('[QRISLog][fallback-inline] search input', sch.value); this.#applyFilters(); },380), { once:false }); sch.dataset.bound='1'; }
    }catch(e){ console.warn('[QRISLog] verifyFilterBindings failed', e); }
  }

  #observeFilters(){
    if(!this.#container || this.#filterObserver) return;
    this.#filterObserver = new MutationObserver(()=>{ this.#bindDirectFilterElements(); });
    this.#filterObserver.observe(this.#container,{ childList:true, subtree:true });
    this.#bindDirectFilterElements();
  }

  #bindDirectFilterElements(){
    const ids=[['statusFilter','change'],['search','input']];
    ids.forEach(([k,evt])=>{
      const el=this._els[k];
      if(el && !el.dataset.bound){
        if(k==='search'){
          this.addEventListener(el,'input', this.debounce(()=>{ const cleaned=this.#sanitizeSearch(el.value); if(el.value!==cleaned) el.value=cleaned; console.log('[QRISLog][direct] search input', cleaned); this.#applyFilters(); },380));
        } else if(k==='statusFilter'){
          this.addEventListener(el,'change',()=>{ console.log('[QRISLog][direct] status change', el.value); this.#applyFilters(); });
        }
        el.dataset.bound='1';
        console.log('[QRISLog] Bound direct listener for', k);
      }
    });
  }

  async refresh(){ await this.#loadData(); }

  async #loadData(){
    if(this.#loading) return; this.#loading=true;
    try{
      const params=this.#buildParams();
      const url=params? `${this.#laporanEP}?${params}`: this.#laporanEP;
      console.log('[QRISLog] LOAD start', url);
      const json = await this.request(url,{ method:'GET'});
      console.log('[QRISLog] LOAD response success:', !!json?.success, 'dataLen:', json?.data?.recent_transactions?.length);
      if(!json || json.success===false && !Array.isArray(json.data)) throw new Error(json?.message||'Gagal memuat data');
      const data = json.data || {};
      const list = Array.isArray(data.recent_transactions)? data.recent_transactions : [];
      this.#currentData = this.#sanitizeList(list);
      if(!this.#activeFilterApplied){
        this.#filteredData = [...this.#currentData];
        this.#totalItems = this.#filteredData.length;
      } else {
        this.#filteredData = this.#applyInMemoryFilters(this.#currentData);
        this.#totalItems = this.#filteredData.length;
      }
      const s = data.summary || {};
      const stats = {
        success_count: s.success_count ?? s.success ?? 0,
        pending_count: s.pending_count ?? s.pending ?? 0,
        failed_count: s.failed_count ?? s.failed ?? 0,
        total_amount: s.total_amount ?? 0,
        total_records: s.total_records ?? s.total ?? this.#totalItems
      };
      this.#updateStats(stats);
      this.#renderTable();
      this.#renderPagination();
      console.log('[QRISLog] LOAD done. raw:', this.#currentData.length, 'filtered:', this.#filteredData.length, 'activeFilter?', this.#activeFilterApplied);
    }catch(e){
      this.error('Load error',e);
      this.#showErrorRow(e?.message||'Gagal memuat');
      this.showToast('error','Gagal memuat data QRIS');
    }finally{ this.#loading=false; }
  }

  #sanitizeList(list){
    return list.map(o=>{
      const raw=o.raw_response||''; const notif=o.notification_payload||'';
      return {
        id: o.id || o.reference || o.transaction_id || '-',
        reference: o.reference || o.id || '-',
        program: o.program || o.nama_program || '-',
        waktu: o.waktu || o.created_at || o.timestamp || null,
        customer: o.customer || o.customer_name || 'Hamba Allah',
        amount: Number(o.jumlah || o.amount || 0) || 0,
        status: (o.status||'').toString(),
        raw_response: raw,
        notification_payload: notif,
        _checksumRaw: this.#hashString(this.#stringify(raw)),
        _checksumNotif: this.#hashString(this.#stringify(notif))
      };
    });
  }

  #buildParams(){
    const p=new URLSearchParams();
    const E=this._els;
    if(E.statusFilter && E.statusFilter.value) p.set('status', E.statusFilter.value.toLowerCase());
    if(E.search && E.search.value) p.set('search', E.search.value);
    if(E.dateFrom && E.dateFrom.value) p.set('date_from', E.dateFrom.value);
    if(E.dateTo && E.dateTo.value) p.set('date_to', E.dateTo.value);
    if(E.minAmount && E.minAmount.value) p.set('min_amount', E.minAmount.value);
    if(E.maxAmount && E.maxAmount.value) p.set('max_amount', E.maxAmount.value);
    return p.toString();
  }

  #applyFilters(){
    const now=performance.now(); if(now - this.#lastFilterTs < 120){ return; } this.#lastFilterTs=now;
    const before=this.#currentData.length;
    const statusVal=this._els?.statusFilter?.value||'';
    const searchVal=this._els?.search?.value||'';
    this.#activeFilterApplied = !!(statusVal || searchVal);
    this.#filteredData = this.#applyInMemoryFilters(this.#currentData);
    this.#totalItems = this.#filteredData.length;
    this.#currentPage=1;
    console.log('[QRISLog] Filter applied',{status:statusVal||'(none)',search:searchVal||'(empty)',before,after:this.#totalItems});
    this.#renderTable(); this.#renderPagination();
    if(this._els.totalItems) this._els.totalItems.textContent=this.#totalItems.toLocaleString('id-ID');
    const hasRange = !!(this._els.dateFrom?.value || this._els.dateTo?.value || this._els.minAmount?.value || this._els.maxAmount?.value);
    if(hasRange){ clearTimeout(this._debouncedServerReload); this._debouncedServerReload=setTimeout(()=> this.#loadData(), 600); }
    this.#emit('filtersApplied',{ status:statusVal, search:searchVal, total:this.#totalItems });
  }

  #applyInMemoryFilters(source){
    if(!Array.isArray(source) || source.length===0) return [];
    const E=this._els; const search=(E.search?.value||'').trim().toLowerCase(); const status=(E.statusFilter?.value||'').toLowerCase();
    let out=source;
    if(status){
      out=out.filter(r=>{ const st=r.status.toLowerCase(); if(status==='success') return st==='berhasil' || st==='success'; if(status==='failed') return st==='gagal' || st==='failed'; return st===status; });
    }
    if(search){ out=out.filter(r=> (r.reference && r.reference.toLowerCase().includes(search)) || (r.customer && r.customer.toLowerCase().includes(search)) || (r.program && r.program.toLowerCase().includes(search))); }
    if(out.length>10000){ console.warn('[QRISLog] Filter result truncated for performance', out.length); return out.slice(0,10000); }
    return out;
  }

  goToPage(page){ const totalPages=Math.max(1, Math.ceil(this.#totalItems/this.#itemsPerPage)); if(page>=1 && page<=totalPages){ this.#currentPage=page; this.#renderTable(); this.#renderPagination(); this.#emit('pageChange',{page,totalPages}); } }

  #handleSort(field){
    const map={ transaction_id:'reference', timestamp:'waktu', amount:'amount' };
    const whitelist = new Set(['reference','waktu','amount']);
    const realField = map[field] || field;
    if(!whitelist.has(realField)) { console.warn('[QRISLog] Ignored sort for disallowed field', field); return; }
    if(this.#sortConfig.field===realField){
      this.#sortConfig.direction = this.#sortConfig.direction==='asc'?'desc':'asc';
    } else {
      this.#sortConfig.field=realField; this.#sortConfig.direction='desc';
    }
    this.#currentPage=1; this.#renderTable();
  }

  #sanitizeSearch(v){
    if(!v) return '';
    let s=String(v).slice(0,120);
    s=s.replace(/[<>\u0000-\u001F\u007F]/g,' ').replace(/\s+/g,' ').trim();
    return s;
  }

  #sortData(data){ const {field,direction}=this.#sortConfig; const dir= direction==='asc'?1:-1; return [...data].sort((a,b)=>{ const va=a[field]??''; const vb=b[field]??''; if(va<vb) return -1*dir; if(va>vb) return 1*dir; return 0; }); }

  #renderTable(){
    if(!this.#tableBody){ return; }
    const activeData = (this.#activeFilterApplied ? this.#filteredData : this.#currentData);
    console.log('[QRISLog] renderTable activeData', activeData.length, 'page', this.#currentPage);
    if(activeData.length===0){ this.#tableBody.innerHTML=`<tr><td colspan="6" class="px-6 py-8 text-center text-gray-500"><div class="flex flex-col items-center space-y-2"><i class="fas fa-filter text-3xl text-gray-300"></i><p>Tidak ada data sesuai filter</p></div></td></tr>`; return; }
    const sorted=this.#sortData(activeData);
    const start=(this.#currentPage-1)*this.#itemsPerPage;
    const pageData=sorted.slice(start,start+this.#itemsPerPage);
    console.log('[QRISLog] page slice', start, start+this.#itemsPerPage, 'pageDataLen', pageData.length);
    const rows=pageData.map(tx=>`<tr class="hover:bg-gray-50 transition-colors duration-200">
      <td class="px-6 py-4 whitespace-nowrap">
        <div class="text-sm font-mono text-gray-900">${this.#esc(tx.reference)}</div>
        <div class="text-xs text-gray-500 truncate max-w-[180px]">${this.#esc(tx.program)}</div>
      </td>
      <td class="px-6 py-4 whitespace-nowrap"><div class="text-sm text-gray-900">${this.#formatDateTime(tx.waktu)}</div></td>
      <td class="px-6 py-4 whitespace-nowrap"><div class="text-sm text-gray-900">${this.#esc(tx.customer)}</div></td>
      <td class="px-6 py-4 whitespace-nowrap"><div class="text-sm font-semibold text-gray-900">${this.#formatCurrency(tx.amount)}</div></td>
      <td class="px-6 py-4 whitespace-nowrap">${this.#statusBadge(tx.status)}</td>
      <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium"><button class="text-blue-600 hover:text-blue-900 view-qris-detail" data-id="${this.#esc(tx.reference)}" aria-label="Detail transaksi"><i class="fas fa-eye"></i></button></td>
    </tr>`).join('');
    this.#tableBody.innerHTML=rows;
    if(!this.#tableBody._detailBound){
      this.addEventListener(this.#tableBody,'click',e=>{ const btn=e.target.closest?.('.view-qris-detail'); if(!btn) return; this.#showDetail(btn.getAttribute('data-id')); });
      this.#tableBody._detailBound=true;
    }
    if(this._els.totalItems) this._els.totalItems.textContent=this.#totalItems.toLocaleString('id-ID');
  }

  #renderPagination(){
    if(!this.#pagination) return;
    const totalPages=Math.max(1, Math.ceil(this.#totalItems/this.#itemsPerPage));
    const cur=this.#currentPage;
    const max=5; let start=Math.max(1, cur-Math.floor(max/2)); let end=Math.min(totalPages, start+max-1); if(end-start+1<max) start=Math.max(1,end-max+1);
    const btns=[]; for(let i=start;i<=end;i++){ const active=i===cur; btns.push(`<button class="px-3 py-1 text-sm border rounded ${active?'bg-blue-600 text-white border-blue-600':'bg-white text-gray-700 border-gray-300 hover:bg-gray-50'}" ${active?'disabled':''} data-page="${i}">${i}</button>`); }
    this.#pagination.innerHTML=btns.join('');
    if(this._els.prev) this._els.prev.disabled=cur<=1; if(this._els.next) this._els.next.disabled=cur>=totalPages;
  }

  #updateStats(s){ if(this._els.succ) this._els.succ.textContent=(s.success_count||0).toLocaleString('id-ID'); if(this._els.pend) this._els.pend.textContent=(s.pending_count||0).toLocaleString('id-ID'); if(this._els.fail) this._els.fail.textContent=(s.failed_count||0).toLocaleString('id-ID'); if(this._els.amt) this._els.amt.textContent=this.#formatCurrency(s.total_amount||0); if(this._els.totalRecords) this._els.totalRecords.textContent=(s.total_records||this.#totalItems||0).toLocaleString('id-ID'); }

  async #showDetail(id){
    if(!id) return; try {
      const url = `${this.#detailEP}?id=${encodeURIComponent(id)}`;
      const json = await this.request(url,{method:'GET'});
      if(!json?.success) throw new Error(json?.message||'Gagal memuat detail');
      const tx=json.data||{}; const ref=tx.reference||tx.id||id;
      // Integrity comparison against list snapshot
      const listItem=this.#currentData.find(r=> r.reference===ref || r.id===ref);
      let integrity={ raw:true, notif:true };
      if(listItem){
        const rawHash=this.#hashString(this.#stringify(tx.raw_response||''));
        const notifHash=this.#hashString(this.#stringify(tx.notification_payload||''));
        if(listItem._checksumRaw && listItem._checksumRaw!==rawHash) integrity.raw=false;
        if(listItem._checksumNotif && listItem._checksumNotif!==notifHash) integrity.notif=false;
      }
      // Cache encrypted detail (best effort)
      try{ const ser=JSON.stringify(tx); const enc=this.#xorEncrypt(ser); this.#detailCache.set(ref, enc); }catch{}
      const esc=this.#esc; const pretty=(v,max=800)=>{ if(!v) return '<span class="text-gray-500">-</span>'; let raw=v; try{ if(typeof v!=='string') raw=JSON.stringify(v); }catch{} if(raw.length>max) return esc(raw.slice(0,max))+`… (${raw.length} chars)`; return esc(raw); };
      const integrityBanner = (!integrity.raw || !integrity.notif) ? `<div class=\"p-2 rounded bg-red-100 text-red-700 text-xs font-medium\">PERINGATAN: Integritas payload ${!integrity.raw?'raw_response ':''}${!integrity.notif?'notification_payload ':''}berubah!</div>` : '';
      const html=`<div class=\"space-y-5 text-left\">\n                <div class=\"grid grid-cols-3 gap-4\">\n                  <div><div class=\"text-[11px] uppercase tracking-wide text-gray-500\">ID Transaksi</div><div class=\"font-mono text-sm\">${esc(ref)}</div></div>\n                  <div><div class=\"text-[11px] uppercase tracking-wide text-gray-500\">Program</div><div class=\"text-sm\">${esc(tx.program||'-')}</div></div>\n                  <div><div class=\"text-[11px] uppercase tracking-wide text-gray-500\">Status</div><div>${this.#statusBadge(tx.status)}</div></div>\n                </div>\n                <div class=\"grid grid-cols-3 gap-4\">\n                  <div><div class=\"text-[11px] uppercase tracking-wide text-gray-500\">Waktu</div><div class=\"text-sm\">${esc(this.#formatDateTime(tx.created_at))}</div></div>\n                  <div><div class=\"text-[11px] uppercase tracking-wide text-gray-500\">Donatur</div><div class=\"text-sm\">${esc(tx.customer_name||'Anonim')}</div></div>\n                  <div><div class=\"text-[11px] uppercase tracking-wide text-gray-500\">Jumlah</div><div class=\"text-sm font-semibold\">${this.#formatCurrency(tx.amount)}</div></div>\n                </div>\n                ${integrityBanner}\n                <div class=\"space-y-4\">\n                  <h4 class=\"font-semibold text-gray-900\">Payload Mentah</h4>\n                  <div class=\"grid grid-cols-2 gap-4\">\n                    <div class=\"flex flex-col\">\n                      <div class=\"text-[11px] uppercase tracking-wide text-gray-500 mb-1\">raw_response</div>\n                      <pre class=\"bg-gray-900 text-green-200 text-[11px] leading-relaxed p-4 rounded max-h-[520px] overflow-auto whitespace-pre-wrap break-all\">${pretty(tx.raw_response, 2000)}</pre>\n                    </div>\n                    <div class=\"flex flex-col\">\n                      <div class=\"text-[11px] uppercase tracking-wide text-gray-500 mb-1\">notification_payload</div>\n                      <pre class=\"bg-gray-900 text-blue-200 text-[11px] leading-relaxed p-4 rounded max-h-[520px] overflow-auto whitespace-pre-wrap break-all\">${pretty(tx.notification_payload, 2000)}</pre>\n                    </div>\n                  </div>\n                </div>\n            </div>`;
      if(window.Swal){ await Swal.fire({ title:'Detail Transaksi QRIS', html, width:'50rem', confirmButtonText:'Tutup', focusConfirm:false }); } else { alert(`Detail: ${id}`); }
    }catch(e){ this.error('Detail error',e); this.showToast('error','Gagal memuat detail'); }
  }

  #statusBadge(status){
    const s=(status||'').toLowerCase();
    const pal={
      success:{ bg:'bg-green-600', text:'text-white', style:'background:#059669;color:#FFFFFF', label:'Berhasil' },
      berhasil:{ bg:'bg-green-600', text:'text-white', style:'background:#059669;color:#FFFFFF', label:'Berhasil' },
      pending:{ bg:'bg-yellow-500', text:'text-white', style:'background:#D97706;color:#FFFFFF', label:'Pending' },
      failed:{ bg:'bg-red-600', text:'text-white', style:'background:#DC2626;color:#FFFFFF', label:'Gagal' },
      gagal:{ bg:'bg-red-600', text:'text-white', style:'background:#DC2626;color:#FFFFFF', label:'Gagal' }
    };
    const cfg = pal[s] || { bg:'bg-gray-500', text:'text-white', style:'background:#6B7280;color:#FFFFFF', label:(status||'-') };
    return `<span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium ${cfg.bg} ${cfg.text} shadow" style="${cfg.style}">
      <span class="w-2 h-2 rounded-full bg-white/80 mr-1"></span>${this.#esc(cfg.label)}
    </span>`;
  }
  #formatCurrency(v){ return new Intl.NumberFormat('id-ID',{style:'currency',currency:'IDR',minimumFractionDigits:0}).format(v||0); }
  #formatDateTime(d){ if(!d) return '-'; return formatJakartaDateTimeColon(d); }
  #esc(v){ return String(v??'').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;').replace(/'/g,'&#039;'); }
  #stringify(v){ if(!v) return ''; if(typeof v==='string') return v; try{return JSON.stringify(v);}catch{return String(v);} }
  #showErrorRow(msg){ if(this.#tableBody) this.#tableBody.innerHTML=`<tr><td colspan="6" class="px-6 py-8 text-center text-red-500">${this.#esc(msg)}</td></tr>`; }
  #hashString(str){ let h=0x811c9dc5; for(let i=0;i<str.length;i++){ h^=str.charCodeAt(i); h=(h>>>0)*0x01000193; } return ('0000000'+(h>>>0).toString(16)).slice(-8); }
  #xorEncrypt(plain){ const key=this.#encKey||[]; const out=[]; for(let i=0;i<plain.length;i++){ out.push(plain.charCodeAt(i)^key[i%key.length]); } return btoa(String.fromCharCode(...out)); }
  #xorDecrypt(base){ try{ const key=this.#encKey||[]; const bin=atob(base); let s=''; for(let i=0;i<bin.length;i++){ s+=String.fromCharCode(bin.charCodeAt(i)^key[i%key.length]); } return s; }catch{return null;} }
  #emit(name,detail){ try{ this.#bus.dispatchEvent(new CustomEvent(name,{detail})); }catch{} }
  on(evt,handler){ try{ this.#bus.addEventListener(evt,handler); }catch{} }
  off(evt,handler){ try{ this.#bus.removeEventListener(evt,handler); }catch{} }
}

export default QRISLogManager;
