<?php
// Integrasi header & footer publik + perbaikan error csp_attr undefined
// 1. Pastikan BASE_URL dan helper fungsi tersedia (karena file ini dipanggil langsung, tidak lewat front controller)
if (!defined('BASE_URL')) {
  $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
  $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
  $scriptDir = rtrim(str_replace('\\','/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
  // Hilangkan segmen /invoice jika menjadi bagian path akhir saat menentukan root
  if (substr($scriptDir, -8) === '/invoice') {
    $scriptDir = substr($scriptDir, 0, -8);
  }
  define('BASE_URL', $scheme.'://'.$host.($scriptDir? $scriptDir : '').'/');
}

// 2. Muat helper jika belum ada (UrlHelper terlebih dahulu karena dipakai header/footer)
$helperRoot = __DIR__.'/../../application/helpers';
if (is_dir($helperRoot)) {
  if (!function_exists('asset_url') && is_readable($helperRoot.'/UrlHelper.php')) {
    require_once $helperRoot.'/UrlHelper.php';
  }
  if (!function_exists('csp_attr') && is_readable($helperRoot.'/CSPHelper.php')) {
    require_once $helperRoot.'/CSPHelper.php';
  }
  if (!function_exists('csrf_token') && is_readable($helperRoot.'/SessionHelper.php')) {
    require_once $helperRoot.'/SessionHelper.php';
  }
  if (!function_exists('secure_asset') && is_readable($helperRoot.'/SecureAssetHelper.php')) {
    require_once $helperRoot.'/SecureAssetHelper.php';
  }
}

// Fallback aman jika CSP helper tidak tersedia
if (!function_exists('csp_attr')) { function csp_attr(){ return ''; } }
if (!function_exists('csp_nonce')) { function csp_nonce(){ return ''; } }

// 3. Baca referensi
$ref = isset($_GET['ref']) ? preg_replace('/[^A-Za-z0-9\-]/','',$_GET['ref']) : '';
if(!$ref){
  $path = trim(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), '/');
  $parts = explode('/', $path);
  // Cari segmen 'invoice' lalu ambil berikutnya sebagai ref
  if ($parts[0] === 'invoice' && isset($parts[1])) {
    $ref = preg_replace('/[^A-Za-z0-9\-]/','', $parts[1]);
  } else {
    // Jika aplikasi berada dalam subfolder (misal /binaummah/public_html/invoice/REF)
    $idx = array_search('invoice', $parts, true);
    if ($idx !== false && isset($parts[$idx+1])) {
      $ref = preg_replace('/[^A-Za-z0-9\-]/','', $parts[$idx+1]);
    }
  }
}

$pageTitle = 'Invoice Donasi'.($ref? ' - '.htmlspecialchars($ref,ENT_QUOTES,'UTF-8'):'');

// 4. Sertakan header publik jika ada
$headerPath = __DIR__.'/../../application/views/public/header.php';
if (is_readable($headerPath)) { include $headerPath; }
?>
<style<?= csp_attr(); ?>>
  .invoice-shell{max-width:860px;margin:40px auto;background:#fff;border-radius:22px;box-shadow:0 12px 40px -8px rgba(15,23,42,.15);overflow:hidden;border:1px solid #e2e8f0}
  .invoice-head{padding:30px 36px 18px;background:linear-gradient(140deg,#059669 0%,#10b981 80%);color:#fff;position:relative}
  .invoice-head h1{margin:0;font-size:26px;letter-spacing:-.5px;font-weight:600}
  .invoice-head small{opacity:.95}
  .invoice-body{padding:34px 36px 40px}
  @media(max-width:680px){.invoice-body{padding:26px 22px 34px}.invoice-head{padding:26px 26px 16px}.invoice-head h1{font-size:22px}}
  .inv-grid{display:grid;gap:18px;margin:26px 0 8px;grid-template-columns:repeat(auto-fit,minmax(240px,1fr))}
  .inv-card{background:#f8fafc;border:1px solid #e2e8f0;border-radius:16px;padding:16px 18px}
  .inv-card h3{margin:0 0 8px;font-size:13px;letter-spacing:.6px;font-weight:600;color:#475569;text-transform:uppercase}
  .inv-val{font-size:15px;font-weight:600;color:#0f172a;word-break:break-all}
  .mono{font-family:"IBM Plex Mono",ui-monospace,monospace;letter-spacing:.5px;font-size:13px}
  .badge{display:inline-flex;align-items:center;gap:6px;padding:5px 12px;font-size:12px;border-radius:999px;font-weight:600;letter-spacing:.5px;line-height:1}
  .badge.pending{background:#fef9c3;color:#854d0e}
  .badge.verified{background:#dcfce7;color:#166534}
  .badge.rejected{background:#fee2e2;color:#991b1b}
  .badge.expired{background:#f1f5f9;color:#475569;border:1px solid #cbd5e1}
  .note{font-size:13px;line-height:1.55;color:#475569;background:#f1f5f9;padding:14px 16px;border-radius:14px;border:1px solid #e2e8f0;margin-top:14px}
  .actions{margin-top:30px;display:flex;gap:14px;flex-wrap:wrap}
  .actions a{text-decoration:none;font-weight:600;padding:11px 18px;border-radius:11px;font-size:14px;display:inline-flex;align-items:center;gap:8px}
  .actions a.primary{background:#059669;color:#fff;box-shadow:0 4px 12px -3px rgba(4,120,87,.35)}
  .actions a.primary:hover{background:#047857}
  .actions a.secondary{background:#f1f5f9;color:#0f172a}
  .proof{margin-top:28px}
  .proof img{max-width:100%;border-radius:16px;border:1px solid #e2e8f0;box-shadow:0 4px 20px -5px rgba(15,23,42,.18)}
  .loading{padding:80px 10px;text-align:center;font-size:15px;color:#475569}
  .error{text-align:center;padding:46px 24px}
  .error h2{margin:0 0 14px;font-size:22px}
  .pill-timer{display:inline-block;background:#0f172a;color:#fff;font-size:11px;padding:4px 10px;border-radius:999px;font-weight:600;letter-spacing:.5px}
  .refresh-hint{font-size:11px;color:#64748b;margin-top:4px}
  .status-updated{margin-top:10px;font-size:12px;color:#475569}
</style>
<style<?= csp_attr(); ?>>
  /* Print optimizations */
  @media print {
    body { background:#fff !important; }
    nav, header, footer, .actions a.primary, .actions a.secondary, .actions, .dev-badge, [data-page] > .fixed, .refresh-hint { display:none !important; }
    .invoice-shell { box-shadow:none !important; border:none !important; margin:0 !important; border-radius:0 !important; }
    .invoice-head { background:#fff !important; color:#0f172a !important; padding:12px 0 4px !important; }
    .invoice-head h1 { font-size:20px !important; color:#0f172a !important; }
    .invoice-body { padding:10px 0 0 !important; }
    .inv-card { background:#ffffff !important; border:1px solid #cbd5e1 !important; }
    .badge { filter:grayscale(.1); box-shadow:none !important; }
    .status-updated { margin-top:18px !important; font-size:11px !important; }
    @page { margin:14mm 14mm 16mm; }
  }
</style>
<main class="py-6">
  <div class="invoice-shell" id="invoice-shell" data-ref="<?= htmlspecialchars($ref,ENT_QUOTES,'UTF-8')?>">
    <div class="invoice-head">
      <h1>Invoice Donasi</h1>
      <small id="invRef">Memuat...</small>
      <div id="invTimer" style="position:absolute;right:20px;top:20px;"></div>
    </div>
    <div class="invoice-body" id="invoiceBody">
      <div class="loading">Mengambil detail donasi...</div>
    </div>
  </div>
</main>
<script<?= csp_attr(); ?>>
(function(){
  const bodyEl = document.getElementById('invoiceBody');
  const refLabel = document.getElementById('invRef');
  const timerBox = document.getElementById('invTimer');
  const container = document.getElementById('invoice-shell');
  let ref = container.getAttribute('data-ref') || '';
  if(!ref){
    const p = new URLSearchParams(location.search); ref = p.get('ref')||'';
  }
  ref = ref.trim();
  if(!ref){ bodyEl.innerHTML = '<div class="error"><h2>Referensi Tidak Valid</h2><p>Parameter ref wajib diisi.</p></div>'; return; }
  refLabel.textContent = 'Ref: '+ref;

  // Canonical URL pushState dengan mempertahankan base path (misal /binaummah/public_html/invoice/REF)
  if(location.search.includes('ref=')){
    const parts = location.pathname.split('/').filter(Boolean); // ['binaummah','public_html','invoice']
    const idx = parts.indexOf('invoice');
    let prefix = '/invoice/';
    if(idx > -1){
      prefix = '/' + parts.slice(0, idx+1).join('/') + '/'; // '/binaummah/public_html/invoice/'
    }
    const canonical = prefix + encodeURIComponent(ref);
    if((location.pathname + (location.pathname.endsWith('/')?'':'/')) !== canonical + '/'){
      window.history.replaceState({}, '', canonical);
    }
  }

  // Dynamic base resolution to handle subfolder (e.g. /binaummah/public_html/)
  function detectBasePrefix(){
    const parts = location.pathname.split('/').filter(Boolean); // e.g. ['binaummah','public_html','invoice','REF']
    const idx = parts.indexOf('invoice');
    if (idx > -1) {
      const baseParts = parts.slice(0, idx); // segments before 'invoice'
      return '/' + (baseParts.length? baseParts.join('/') + '/' : '');
    }
    return '/';
  }
  const basePrefix = detectBasePrefix();
  const refQ = encodeURIComponent(ref);
  const statusCandidates = [
    '../api/donasi/status.php?ref='+refQ,                // relative from /invoice/
    basePrefix + 'api/donasi/status.php?ref='+refQ,       // computed base
    '/api/donasi/status.php?ref='+refQ                    // absolute root (last resort)
  ];
  const listCandidates = [
    '../api/donasi/list.php?search='+refQ,
    basePrefix + 'api/donasi/list.php?search='+refQ,
    '/api/donasi/list.php?search='+refQ
  ];
  function tryFetchSequential(urls){
    return new Promise((resolve,reject)=>{
      let i=0; const next=()=>{ if(i>=urls.length) return reject(new Error('Semua endpoint gagal')); fetch(urls[i], {cache:'no-store'}).then(r=>{ if(!r.ok) { i++; return next(); } return r.text().then(t=>resolve({text:t,url:urls[i]})); }).catch(()=>{ i++; next(); }); }; next();
    });
  }
  let polling = false; let pollTimer = null; let lastData = null; let backoff = 4000; const maxBack=20000;

  function fetchStatus(){
    return tryFetchSequential(statusCandidates).then(({text})=>{ let j; try { j = JSON.parse(text); } catch(e){ throw new Error('Format tidak valid'); } if(!j.success) throw new Error(j.error||'Gagal memuat'); return j.data; });
  }
  function fetchFallback(){
    return tryFetchSequential(listCandidates).then(({text})=>{ let j; try { j = JSON.parse(text); } catch(e){ throw new Error('Format tidak valid'); } if(!j.success||!Array.isArray(j.data)) throw new Error('Data tidak ditemukan'); const it=j.data.find(d=> (d.ref||'')===ref || (d.nomor_referensi||'')===ref); if(!it) throw new Error('Referensi tidak ditemukan'); return it; });
  }

  function startAutoRefresh(data){
    if(polling) return; // already started
    const st = normalizeStatus(data);
    if(['pending','menunggu'].includes(st)){ polling = true; schedule(); }
  }
  function schedule(){ pollTimer = setTimeout(runPoll, backoff); }
  function runPoll(){ fetchStatus().then(d=>{ render(d); const st=normalizeStatus(d); if(['pending','menunggu'].includes(st)) { backoff = Math.min(backoff*1.4, maxBack); schedule(); } else { clearTimeout(pollTimer); polling=false; } }).catch(()=>{ backoff=Math.min(backoff*1.6,maxBack); schedule(); }); }

  function normalizeStatus(d){ return (d.status||d.status_donasi||'').toLowerCase(); }
  function isExpired(d){ return normalizeStatus(d)==='expired'; }
  function statusBadge(d){
    const raw = normalizeStatus(d);
    let cls='pending', label='MENUNGGU';
    if(raw==='berhasil'||raw==='verified') { cls='verified'; label='BERHASIL'; }
    else if(raw==='gagal'||raw==='rejected') { cls='rejected'; label='GAGAL'; }
    else if(raw==='expired') { cls='expired'; label='EXPIRED'; }
    return '<span class="badge '+cls+'">'+label+'</span>';
  }
  function fmtIDR(v){ return new Intl.NumberFormat('id-ID',{style:'currency',currency:'IDR',minimumFractionDigits:0}).format(parseInt(v||0,10)); }
  function dateTime(s){ if(!s) return '-'; const dt=(s.includes('T')?s:s.replace(' ','T')); const d=new Date(dt); if(isNaN(d.getTime())) return s; return d.toLocaleString('id-ID',{dateStyle:'medium',timeStyle:'short'}); }
  function escapeHtml(t){ const div=document.createElement('div'); div.textContent=t==null?'':t; return div.innerHTML; }
  function computeCountdown(exp){ if(!exp) return null; const ts=Date.parse(exp.includes('T')?exp:exp.replace(' ','T')); if(!ts) return null; const diff=ts-Date.now(); if(diff<=0) return {expired:true, text:'00:00'}; const m=Math.floor(diff/60000); const s=Math.floor((diff%60000)/1000); return {expired:false,text:String(m).padStart(2,'0')+':'+String(s).padStart(2,'0')}; }
  let countdownTimer=null;
  function updateCountdown(d){
    if(countdownTimer){ clearTimeout(countdownTimer); countdownTimer=null; }
    const exp = d.expiry_time || d.expiryTime; if(!exp) { timerBox.innerHTML=''; return; }
    function tick(){ const c = computeCountdown(exp); if(!c){ timerBox.innerHTML=''; return; } if(c.expired){ timerBox.innerHTML='<span class="pill-timer">Kedaluwarsa</span>'; return; } timerBox.innerHTML='<span class="pill-timer" title="Waktu kedaluwarsa">Sisa '+c.text+'</span>'; countdownTimer=setTimeout(tick,1000); }
    tick();
  }

  function render(d){
    lastData=d; updateCountdown(d);
    const badge=statusBadge(d);
    const metode = d.metode_pembayaran?.nama || d.metode_pembayaran?.kode || d.metode_pembayaran || d.payment_method || '-';
    const refShow = d.nomor_referensi || d.ref || ref;
    const noteFail = (['gagal','rejected'].includes(normalizeStatus(d)) && d.alasan_gagal)? '<div class="note">Alasan: '+escapeHtml(d.alasan_gagal)+'</div>' : '';
    const expiredInfo = isExpired(d)? '<div class="note">Pembayaran melewati batas waktu. Silakan membuat donasi baru.</div>' : '';
    const doa = d.pesan_doa? '<div class="note"><strong>Pesan Doa:</strong><br>'+escapeHtml(d.pesan_doa)+'</div>' : '';
    const fee = (d.fee && d.fee>0)? '<div class="inv-card"><h3>Biaya</h3><div class="inv-val">'+fmtIDR(d.fee)+'</div></div>' : '';
    const expiryCard = d.expiry_time? '<div class="inv-card"><h3>Kedaluwarsa</h3><div class="inv-val">'+dateTime(d.expiry_time)+'</div></div>' : '';
  // Conditional renew action (only for expired QRIS dynamic - metode id 2)
  const canRenew = normalizeStatus(d)==='expired' && parseInt(d.metode_pembayaran_id|| (d.metode_pembayaran?.id),10) === 2;
  const renewBtn = canRenew ? '<a class="primary" href="#" id="btnRenewInvoice" aria-label="Buat ulang invoice" style="background:#0f172a" onclick="return false;">🔄 Buat Ulang Invoice</a>' : '';

  bodyEl.innerHTML = `
      <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;">
        <div style="font-size:18px;font-weight:600;letter-spacing:-.3px;">${escapeHtml(d.program||d.program_nama||'Program Donasi')}</div>
        <div>${badge}</div>
      </div>
      <div class="inv-grid">
        <div class="inv-card"><h3>Nominal</h3><div class="inv-val">${fmtIDR(d.nominal_donasi||d.amount)}</div></div>
        <div class="inv-card"><h3>Donatur</h3><div class="inv-val">${escapeHtml(d.nama_lengkap||d.donor_name|| (d.anonim? 'Anonim':'-'))}</div></div>
        <div class="inv-card"><h3>Whatsapp</h3><div class="inv-val mono">${escapeHtml(d.nomor_whatsapp_masked || d.nomor_whatsapp || d.donor_phone || '-')}</div></div>
        <div class="inv-card"><h3>Tanggal</h3><div class="inv-val">${dateTime(d.tanggal_dibuat||d.created_at)}</div></div>
        <div class="inv-card"><h3>Metode</h3><div class="inv-val">${escapeHtml(metode||'-')}</div></div>
        <div class="inv-card"><h3>Referensi</h3><div class="inv-val mono" style="line-height:1.3">${escapeHtml(refShow)}</div></div>
        ${fee}
        ${expiryCard}
      </div>
      ${doa}
      ${noteFail}
      ${expiredInfo}
      <div class="actions">
        <a class="primary" href="/donasi" aria-label="Kembali ke program"><span>⬅️</span> Kembali ke Program</a>
        <a class="secondary" href="?print=1" onclick="window.print();return false;">🖨 Cetak / Simpan PDF</a>
        ${renewBtn}
      </div>
      <div class="status-updated">Status terakhir diperbarui: <strong>${dateTime(d.tanggal_verifikasi||d.verified_at||d.tanggal_gagal||d.rejected_at||d.tanggal_dibuat)}</strong></div>
      <div class="refresh-hint" id="autoRefreshHint"></div>
    `;
    if (canRenew) { attachRenewHandler(); }
    const st=normalizeStatus(d);
    const hint = document.getElementById('autoRefreshHint');
    if(['pending','menunggu'].includes(st)){
      hint.textContent = 'Memperbarui otomatis...';
    } else if(st==='expired') { hint.textContent = 'Transaksi telah kedaluwarsa.'; }
    else { hint.textContent=''; }
  }

  function getCsrfToken(){
    const meta = document.querySelector('meta[name="csrf-token"]');
    return meta ? meta.getAttribute('content') : (window.csrf_token||'');
  }

  function attachRenewHandler(){
    const btn = document.getElementById('btnRenewInvoice');
    if(!btn) return;
    btn.addEventListener('click', function(){
      if(!lastData) return;
      if(btn.dataset.loading==='1') return;
      btn.dataset.loading='1';
      const originalTxt = btn.textContent;
      btn.textContent='Memproses...';
      const payload = {
        program_donasi_id: lastData.program_donasi_id || lastData.program_id || lastData.program,
        nominal: lastData.nominal_donasi || lastData.amount || 0,
        nama_lengkap: (lastData.anonim ? 'Donatur' : (lastData.nama_lengkap || 'Donatur')),
        nomor_whatsapp: lastData.nomor_whatsapp || '',
        pesan_doa: lastData.pesan_doa || '',
        anonim: lastData.anonim ? 1 : 0
      };
      if(!payload.program_donasi_id || !payload.nominal || !payload.nomor_whatsapp){
        alert('Data tidak lengkap untuk membuat ulang invoice');
        btn.textContent=originalTxt; btn.dataset.loading='0'; return;
      }
      fetch(basePrefix + 'api/qris/create.php', {
        method:'POST',
        headers:{ 'Content-Type':'application/json','X-CSRF-Token': getCsrfToken() },
        body: JSON.stringify(payload)
      }).then(r=>r.json().catch(()=>({success:false,message:'Format tidak valid'}))).then(j=>{
        if(!j.success){
          alert('Gagal membuat ulang: '+(j.message||'Server error'));
          btn.textContent=originalTxt; btn.dataset.loading='0';
          return;
        }
        // Redirect ke invoice baru
        const newRef = j.data && j.data.order_id ? j.data.order_id : null;
        if(newRef){ window.location.href = basePrefix + 'invoice/' + encodeURIComponent(newRef) + '?print=1'; }
        else { alert('Tidak mendapat referensi baru'); btn.textContent=originalTxt; btn.dataset.loading='0'; }
      }).catch(()=>{
        alert('Gagal memproses permintaan.');
        btn.textContent=originalTxt; btn.dataset.loading='0';
      });
    });
  }

  function initial(){
    // Seed default redirect config for QRIS Dinamis if not provided globally
    try {
      if (!window.QRISDinamisRedirects) {
        const parts = location.pathname.split('/').filter(Boolean);
        const idx = parts.indexOf('invoice');
        let invoiceBase = '/invoice/';
        if (idx > -1) invoiceBase = '/' + parts.slice(0, idx+1).join('/') + '/';
        window.QRISDinamisRedirects = {
          finish_url: invoiceBase + '?ref={{REF}}&status=success',
          error_url: invoiceBase + '?ref={{REF}}&status=failed',
          expired_url: invoiceBase + '?ref={{REF}}&status=expired'
        };
      }
    } catch(_){ }
    fetchStatus().then(d=>{ render(d); startAutoRefresh(d); }).catch(err=>{
      fetchFallback().then(d=>{ render(d); startAutoRefresh(d); }).catch(e=>{
        bodyEl.innerHTML = '<div class="error"><h2>Tidak Ditemukan</h2><p>'+(e.message||err.message||'Data tidak ditemukan')+'</p></div>';
      });
    });
  }
  initial();
  try {
    var usp = new URLSearchParams(location.search);
    if (usp.has('print') || usp.get('mode')==='print') {
      setTimeout(function(){ window.print(); }, 650);
    }
  } catch(e){}
})();
</script>
<?php
$footerPath = dirname(__DIR__,1).'/application/views/public/footer.php';
if(is_readable($footerPath)) { include $footerPath; }
?>
</body></html>
